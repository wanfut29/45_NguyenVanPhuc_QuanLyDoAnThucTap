<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Infrastructure;

use SmartThesis\Modules\Evaluation\Domain\GradeRecord;
use SmartThesis\Modules\Evaluation\Domain\GradeRepositoryInterface;
use SmartThesis\Modules\Evaluation\Domain\GradingStatus;
use SmartThesis\Modules\Evaluation\Domain\OfficialGradingPolicyQd369;
use SmartThesis\Modules\Evaluation\Domain\RegulationAssessmentPolicy;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

/**
 * SqlGradeRepository — Triển khai GradeRepositoryInterface bằng MySQL trên bảng `grades` và `registrations`.
 */
class SqlGradeRepository implements GradeRepositoryInterface, \SmartThesis\Modules\Evaluation\Domain\AssessmentAppealUnlockAuditInterface
{
    private DatabaseConnection $db;

    public function __construct(?DatabaseConnection $db = null)
    {
        $this->db = $db ?? DatabaseConnection::getInstance();
    }

    public function findByRegistrationId(int $registrationId): ?GradeRecord
    {
        $sql = "
            SELECT g.*, r.grading_status 
            FROM grades g
            JOIN registrations r ON g.registration_id = r.id
            WHERE g.registration_id = ?
            LIMIT 1
        ";
        $row = $this->db->fetchOne($sql, [$registrationId]);
        if (!$row) {
            return null;
        }

        return $this->mapRowToGradeRecord($row);
    }

    public function findByRegistrationIdForUpdate(int $registrationId): ?GradeRecord
    {
        $sql = "
            SELECT g.*, r.grading_status 
            FROM grades g
            JOIN registrations r ON g.registration_id = r.id
            WHERE g.registration_id = ?
            LIMIT 1
            FOR UPDATE
        ";
        $row = $this->db->fetchOne($sql, [$registrationId]);
        if (!$row) {
            return null;
        }

        return $this->mapRowToGradeRecord($row);
    }

    public function save(GradeRecord $gradeRecord): int
    {
        $assessmentRepo = new SqlAcademicAssessmentRepository($this->db);
        if ($assessmentRepo->hasActiveCredential($gradeRecord->getRegistrationId())) {
            throw new \DomainException('Hồ sơ đã có chứng chỉ số (ISSUED/ACTIVE); cấm sửa đổi điểm hoặc trạng thái bảng điểm khi chưa thu hồi.');
        }

        // 1. Lưu hoặc cập nhật bảng grades
        $sql = "
            INSERT INTO grades (
                registration_id, type, tp1_score, tp2_score, tp3_score, tp4_score,
                pre_defense_score, supervisor_score, examiner_score, council_score,
                final_score, council_remark, tp3_proof_url, score_1, score_2, score_3
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                type = VALUES(type),
                tp1_score = VALUES(tp1_score),
                tp2_score = VALUES(tp2_score),
                tp3_score = VALUES(tp3_score),
                tp4_score = VALUES(tp4_score),
                pre_defense_score = VALUES(pre_defense_score),
                supervisor_score = VALUES(supervisor_score),
                examiner_score = VALUES(examiner_score),
                council_score = VALUES(council_score),
                final_score = VALUES(final_score),
                council_remark = VALUES(council_remark),
                tp3_proof_url = VALUES(tp3_proof_url),
                score_1 = VALUES(score_1),
                score_2 = VALUES(score_2),
                score_3 = VALUES(score_3)
        ";

        $this->db->execute($sql, [
            $gradeRecord->getRegistrationId(),
            $gradeRecord->getType(),
            $gradeRecord->getTp1Score(),
            $gradeRecord->getTp2Score(),
            $gradeRecord->getTp3Score(),
            $gradeRecord->getTp4Score(),
            $gradeRecord->getPreDefenseScore(),
            $gradeRecord->getSupervisorScore(),
            $gradeRecord->getExaminerScore(),
            $gradeRecord->getCouncilScore(),
            $gradeRecord->getFinalScore(),
            $gradeRecord->getCouncilRemark(),
            $gradeRecord->getTp3ProofUrl(),
            $gradeRecord->getScore1(),
            $gradeRecord->getScore2(),
            $gradeRecord->getScore3(),
        ]);

        $id = $gradeRecord->getId();
        if ($id === null || $id <= 0) {
            $lastInsertId = (int)$this->db->getPdo()->lastInsertId();
            if ($lastInsertId > 0) {
                $id = $lastInsertId;
            } else {
                $existing = $this->db->fetchOne("SELECT id FROM grades WHERE registration_id = ?", [$gradeRecord->getRegistrationId()]);
                $id = (int)($existing['id'] ?? 0);
            }
            $gradeRecord->setId($id);
        }

        // 2. Đồng bộ cờ grading_status lên registrations
        $this->updateGradingStatus($gradeRecord->getRegistrationId(), $gradeRecord->getGradingStatus());

        return (int)$id;
    }

    public function updateGradingStatus(int $registrationId, GradingStatus $status): bool
    {
        $sql = "UPDATE registrations SET grading_status = ? WHERE id = ?";
        return $this->db->execute($sql, [$status->getValue(), $registrationId]) >= 0;
    }

    public function getRegistrationEvaluationMetadata(int $registrationId): ?array
    {
        $sql = "
            SELECT r.id, r.student_id, r.topic_id, r.lecturer_id, r.status, r.penalty_level,
                   r.grading_status, r.tp3_proof_url, r.tp3_status,
                   r.post_defense_status, r.post_defense_file, r.final_submission_status,
                   t.type as topic_type, t.title as topic_title
            FROM registrations r
            JOIN topics t ON r.topic_id = t.id
            WHERE r.id = ?
            LIMIT 1
        ";
        return $this->db->fetchOne($sql, [$registrationId]) ?: null;
    }

    public function canResolveAppeal(int $actor, array $claimedRoles): bool
    {
        $role=(new SqlAcademicAssessmentRepository($this->db))->activeRole($actor);
        return in_array($role,['dean','admin'],true) && in_array($role,$claimedRoles,true);
    }

    public function hasPublishedResult(int $registrationId): bool
    {
        $row = $this->db->fetchOne(
            "SELECT id FROM academic_assessment_records WHERE registration_id = ? AND kind = 'FINAL_RESULT' AND policy_version IN (?, ?) LIMIT 1",
            [$registrationId, RegulationAssessmentPolicy::VERSION, OfficialGradingPolicyQd369::VERSION]
        );
        return $row !== null;
    }

    public function hasActiveCredential(int $registrationId): bool
    {
        return (new SqlAcademicAssessmentRepository($this->db))->hasActiveCredential($registrationId);
    }

    public function reopenRegistration(int $registrationId): void
    {
        (new SqlAcademicAssessmentRepository($this->db))->reopenRegistration($registrationId);
    }

    public function reopenCourseProjectRegistration(int $registrationId): void
    {
        (new SqlAcademicAssessmentRepository($this->db))->reopenCourseProjectRegistration($registrationId);
    }

    public function recordDirectUnlock(int $registrationId, int $actorId, string $reason, GradeRecord $grade): void
    {
        $repo = new SqlAcademicAssessmentRepository($this->db);
        if ($repo->hasActiveCredential($registrationId)) {
            throw new \DomainException('Hồ sơ đã có chứng chỉ số (ISSUED/ACTIVE); cần thu hồi chứng chỉ trước khi mở khóa.');
        }
        $final = null;
        foreach ($repo->records($registrationId) as $record) {
            if (($record['kind'] ?? '') === 'FINAL_RESULT') {
                $final = $record;
            }
        }
        $before = $grade->toArray();
        if ($final !== null) {
            $approval = [
                'request_id' => 0,
                'direct_unlock' => true,
                'approval_reason' => $reason,
                'final_result_id' => (int)$final['id'],
                'minutes_id' => (int)($final['content']['minutes_id'] ?? 0),
                'previous_state' => $before,
            ];
            $record = $repo->append($registrationId, $actorId, 'UNLOCK_APPROVAL', null, $approval, $actorId);
            $repo->audit($registrationId, $actorId, 'approve_unlock', $before, ['record_id' => $record['id'], 'content' => $approval]);
        } else {
            $repo->audit($registrationId, $actorId, 'approve_unlock', $before, ['direct_unlock' => true, 'approval_reason' => $reason]);
        }
    }

    public function hasAppealForCurrentFinalization(int $registrationId): bool
    {
        $latestAppeal = $this->db->fetchOne(
            'SELECT id, status, created_at FROM grade_appeals WHERE registration_id = ? ORDER BY id DESC LIMIT 1',
            [$registrationId]
        );
        if (!$latestAppeal) {
            return false;
        }
        $status = (string)($latestAppeal['status'] ?? '');
        if ($status === 'pending') {
            return true;
        }
        $appealId = (int)$latestAppeal['id'];

        if ($status === 'approved') {
            $unlockRec = $this->db->fetchOne(
                "SELECT id FROM academic_assessment_records WHERE registration_id = ? AND kind = 'UNLOCK_APPROVAL' AND CAST(JSON_UNQUOTE(JSON_EXTRACT(content, '$.appeal_id')) AS UNSIGNED) = ? ORDER BY id DESC LIMIT 1",
                [$registrationId, $appealId]
            );
            if ($unlockRec) {
                $newFinal = $this->db->fetchOne(
                    "SELECT id FROM academic_assessment_records WHERE registration_id = ? AND kind = 'FINAL_RESULT' AND id > ? LIMIT 1",
                    [$registrationId, (int)$unlockRec['id']]
                );
                if ($newFinal) {
                    return false;
                }
            }
            $unlockAudit = $this->db->fetchOne(
                "SELECT id FROM audit_logs WHERE entity_type IN ('academic_assessment', 'unified_grading') AND entity_id = ? AND action IN ('approve_unlock', 'GRADING_UNLOCKED') AND created_at >= ? ORDER BY id DESC LIMIT 1",
                [$registrationId, $latestAppeal['created_at']]
            );
            if ($unlockAudit) {
                $refinalAudit = $this->db->fetchOne(
                    "SELECT id FROM audit_logs WHERE entity_type IN ('academic_assessment', 'unified_grading') AND entity_id = ? AND action IN ('finalize_assessment', 'refinalize_assessment', 'GRADING_FINALIZED') AND id > ? LIMIT 1",
                    [$registrationId, (int)$unlockAudit['id']]
                );
                if ($refinalAudit) {
                    return false;
                }
            }
            return true;
        }

        // Rejected (or terminal) appeal: only allow another appeal after a subsequent unlock + re-finalization cycle.
        $unlockAfterReject = $this->db->fetchOne(
            "SELECT id, created_at FROM audit_logs WHERE entity_type IN ('academic_assessment', 'unified_grading') AND entity_id = ? AND action IN ('approve_unlock', 'GRADING_UNLOCKED') AND created_at >= ? ORDER BY id DESC LIMIT 1",
            [$registrationId, $latestAppeal['created_at']]
        );
        if (!$unlockAfterReject) {
            return true;
        }
        $refinalizedAfterUnlock = $this->db->fetchOne(
            "SELECT id FROM audit_logs WHERE entity_type IN ('academic_assessment', 'unified_grading') AND entity_id = ? AND action IN ('finalize_assessment', 'refinalize_assessment', 'GRADING_FINALIZED') AND id > ? LIMIT 1",
            [$registrationId, (int)$unlockAfterReject['id']]
        );
        if ($refinalizedAfterUnlock) {
            return false;
        }
        $unlockRecAfterReject = $this->db->fetchOne(
            "SELECT id FROM academic_assessment_records WHERE registration_id = ? AND kind = 'UNLOCK_APPROVAL' ORDER BY id DESC LIMIT 1",
            [$registrationId]
        );
        if ($unlockRecAfterReject) {
            $newFinal = $this->db->fetchOne(
                "SELECT id FROM academic_assessment_records WHERE registration_id = ? AND kind = 'FINAL_RESULT' AND id > ? LIMIT 1",
                [$registrationId, (int)$unlockRecAfterReject['id']]
            );
            if ($newFinal) {
                return false;
            }
        }
        return true;
    }

    public function recordAppealUnlock(\SmartThesis\Modules\Evaluation\Domain\GradeAppeal $appeal, int $actor, string $approvalReason, GradeRecord $grade): void
    {
        $repo=new SqlAcademicAssessmentRepository($this->db);
        $id=$appeal->getRegistrationId();$reg=$repo->registration($id,true);
        if (!$reg) throw new \DomainException('Không tìm thấy hồ sơ đăng ký.');
        if ($repo->hasActiveCredential($id)) {
            throw new \DomainException('Hồ sơ đã có chứng chỉ số (ISSUED/ACTIVE); cần thu hồi chứng chỉ trước khi mở khóa phúc khảo.');
        }
        $isCourseProject = ($reg['topic_type'] ?? '') === 'course_project';
        if ((int)$reg['student_id'] !== $appeal->getStudentId()) {
            throw new \DomainException('Sai chủ đơn phúc khảo.');
        }

        $final=null;foreach($repo->records($id) as $record)if($record['kind']==='FINAL_RESULT')$final=$record;
        $canUnlockCompleted = $reg['grading_status'] === 'finalized';
        $canRecordPostUnlockAppeal = $final !== null && $reg['status'] !== 'completed' && $reg['grading_status'] === 'pending';

        if (!$canUnlockCompleted && !$canRecordPostUnlockAppeal && $reg['grading_status'] !== 'finalized') {
            throw new \DomainException('Chỉ mở lại hồ sơ đã chốt (chưa có chứng chỉ hiệu lực).');
        }
        if (!$isCourseProject && !$final) {
            throw new \DomainException('Thiếu kết quả có phiên bản hoặc sai chủ đơn.');
        }

        $before=$grade->toArray();
        if ($final !== null) {
            $body=['appeal_id'=>$appeal->getId(),'appeal_requested_at'=>$appeal->toArray()['created_at'],'final_result_id'=>(int)$final['id'],'minutes_id'=>(int)($final['content']['minutes_id'] ?? 0),'previous_state'=>$before,'reason'=>$appeal->getReason()];
            $request=$repo->append($id,$appeal->getStudentId(),'UNLOCK_REQUEST',null,$body);
            $repo->audit($id,$appeal->getStudentId(),'request_unlock',$before,['record_id'=>$request['id'],'content'=>$body]);
            $approval=['appeal_id'=>$appeal->getId(),'request_id'=>(int)$request['id'],'request_actor_id'=>$appeal->getStudentId(),'request_reason'=>$appeal->getReason(),'approval_reason'=>$approvalReason,'final_result_id'=>(int)$final['id'],'minutes_id'=>(int)($final['content']['minutes_id'] ?? 0),'previous_state'=>$before];
            $record=$repo->append($id,$actor,'UNLOCK_APPROVAL',null,$approval,$actor);
            $repo->audit($id,$actor,'approve_unlock',$before,['record_id'=>$record['id'],'content'=>$approval]);
        } else {
            $repo->audit($id,$appeal->getStudentId(),'request_unlock',$before,['appeal_id'=>$appeal->getId(),'topic_type'=>$reg['topic_type'],'reason'=>$appeal->getReason()]);
            $repo->audit($id,$actor,'approve_unlock',$before,['appeal_id'=>$appeal->getId(),'topic_type'=>$reg['topic_type'],'approval_reason'=>$approvalReason]);
        }

        $repo->reopenRegistration($id);
    }

    private function mapRowToGradeRecord(array $row): GradeRecord
    {
        return new GradeRecord(
            isset($row['id']) ? (int)$row['id'] : null,
            (int)$row['registration_id'],
            $row['type'] ?? 'thesis',
            isset($row['tp1_score']) ? (float)$row['tp1_score'] : null,
            isset($row['tp2_score']) ? (float)$row['tp2_score'] : null,
            isset($row['tp3_score']) ? (float)$row['tp3_score'] : null,
            isset($row['tp4_score']) ? (float)$row['tp4_score'] : null,
            isset($row['pre_defense_score']) ? (float)$row['pre_defense_score'] : null,
            isset($row['supervisor_score']) ? (float)$row['supervisor_score'] : null,
            isset($row['examiner_score']) ? (float)$row['examiner_score'] : null,
            isset($row['council_score']) ? (float)$row['council_score'] : null,
            isset($row['final_score']) ? (float)$row['final_score'] : null,
            $row['council_remark'] ?? null,
            $row['tp3_proof_url'] ?? null,
            isset($row['score_1']) ? (float)$row['score_1'] : null,
            isset($row['score_2']) ? (float)$row['score_2'] : null,
            isset($row['score_3']) ? (float)$row['score_3'] : null,
            new GradingStatus($row['grading_status'] ?? GradingStatus::PENDING)
        );
    }
}
