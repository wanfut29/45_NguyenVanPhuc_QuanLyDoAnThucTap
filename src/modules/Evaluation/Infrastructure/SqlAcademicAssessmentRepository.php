<?php

declare(strict_types=1);
namespace SmartThesis\Modules\Evaluation\Infrastructure;

use SmartThesis\Modules\Evaluation\Domain\AcademicAssessmentRepositoryInterface;
use SmartThesis\Modules\Evaluation\Domain\GradeRecord;
use SmartThesis\Modules\Evaluation\Domain\OfficialGradingPolicyQd369;
use SmartThesis\Modules\Evaluation\Domain\RegulationAssessmentPolicy;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

final class SqlAcademicAssessmentRepository implements AcademicAssessmentRepositoryInterface, \SmartThesis\Modules\Evaluation\Domain\AssessmentAuditRepositoryInterface
{
    public function __construct(private readonly DatabaseConnection $db) {}
    public function transaction(callable $operation): mixed
    {
        if ($this->db->inTransaction()) throw new \LogicException('Assessment workflow owns its transaction; nested commit is forbidden.');
        return $this->db->transactional($operation);
    }
    public function registration(int $id, bool $lock = false): ?array
    {
        return $this->db->fetchOne('SELECT r.*, t.type AS topic_type, t.title AS topic_title FROM registrations r JOIN topics t ON t.id=r.topic_id WHERE r.id=?'.($lock?' FOR UPDATE':''),[$id]);
    }

    public function hasActiveCredential(int $registrationId): bool
    {
        $rows = $this->db->fetchAll(
            "SELECT id FROM academic_credentials WHERE registration_id = ? AND status IN ('ISSUED', 'ACTIVE')",
            [$registrationId]
        );
        foreach ($rows as $row) {
            $credId = (int)($row['id'] ?? 0);
            if ($credId <= 0) {
                continue;
            }
            $revoked = $this->db->fetchOne(
                "SELECT id FROM system_settings WHERE setting_key = ? LIMIT 1",
                ['cred_revoked_' . $credId]
            );
            if (!$revoked) {
                return true;
            }
        }
        return false;
    }

    public function reopenRegistration(int $registrationId): void
    {
        $reg = $this->db->fetchOne(
            'SELECT r.status, r.student_id, r.section_id, r.group_id, t.type AS topic_type FROM registrations r JOIN topics t ON t.id = r.topic_id WHERE r.id = ? FOR UPDATE',
            [$registrationId]
        );
        if (!$reg) {
            return;
        }
        $topicType = (string)($reg['topic_type'] ?? '');
        if ($topicType === 'course_project') {
            $this->db->execute(
                "UPDATE registrations SET status = CASE WHEN status = 'completed' THEN 'approved' ELSE status END, grading_status = 'pending' WHERE id = ?",
                [$registrationId]
            );
            if (!empty($reg['section_id']) && !empty($reg['student_id'])) {
                $this->db->execute(
                    "UPDATE course_section_enrollments SET status = 'enrolled' WHERE section_id = ? AND student_id = ? AND status = 'completed'",
                    [(int)$reg['section_id'], (int)$reg['student_id']]
                );
            }
            if (!empty($reg['group_id'])) {
                $this->db->execute(
                    "UPDATE project_groups SET status = 'registered' WHERE id = ? AND status = 'completed'",
                    [(int)$reg['group_id']]
                );
            }
            return;
        }

        if (in_array($topicType, ['internship', 'b2b'], true)) {
            $onboardedLetter = $this->db->fetchOne(
                "SELECT id FROM introduction_letters WHERE registration_id = ? AND status = 'onboarded' LIMIT 1",
                [$registrationId]
            );
            $entRow = $this->db->fetchOne(
                'SELECT id FROM enterprise_internships WHERE registration_id = ? LIMIT 1',
                [$registrationId]
            );
            $reopenedStatus = ($onboardedLetter || $entRow) ? 'in_progress' : 'approved';
            $this->db->execute(
                "UPDATE registrations SET status = CASE WHEN status = 'completed' THEN ? ELSE status END, grading_status = 'pending' WHERE id = ?",
                [$reopenedStatus, $registrationId]
            );
            $this->db->execute(
                "UPDATE enterprise_internships SET status = CASE WHEN status = 'completed' THEN 'ongoing' ELSE status END, grading_status = 'pending' WHERE registration_id = ?",
                [$registrationId]
            );
            return;
        }

        $this->db->execute(
            "UPDATE registrations SET status = CASE WHEN status = 'completed' THEN 'approved' ELSE status END, grading_status = 'pending' WHERE id = ?",
            [$registrationId]
        );
    }

    public function reopenCourseProjectRegistration(int $registrationId): void
    {
        $reg = $this->db->fetchOne(
            'SELECT t.type AS topic_type FROM registrations r JOIN topics t ON t.id = r.topic_id WHERE r.id = ?',
            [$registrationId]
        );
        if (!$reg || ($reg['topic_type'] ?? '') !== 'course_project') {
            return;
        }
        $this->reopenRegistration($registrationId);
    }
    public function activeRole(int $actor): ?string
    {
        $row=$this->db->fetchOne("SELECT role FROM users WHERE id=? AND is_active=1 AND is_deleted=0 AND deleted_at IS NULL AND account_status='active'".($this->db->inTransaction()?' FOR SHARE':''),[$actor]);
        return $row ? $row['role'] : null;
    }
    public function council(int $registration): array
    {
        return $this->db->fetchAll("SELECT d.id AS defense_id, (TIMESTAMPDIFF(SECOND,'1970-01-01 00:00:00',d.defense_date)-25200) AS evaluation_at, d.status, d.dean_approval_status, m.lecturer_id, m.council_role FROM defenses d LEFT JOIN defense_council_members m ON m.defense_id=d.id WHERE d.registration_id=? AND d.deleted_at IS NULL AND d.status<>'cancelled' ORDER BY d.id,m.lecturer_id".($this->db->inTransaction()?' FOR SHARE':''),[$registration]);
    }
    public function assignedInternships(int $actor): array
    {
        return $this->db->fetchAll("SELECT r.id AS registration_id, r.grading_status, t.title, u.full_name AS student_name, JSON_UNQUOTE(JSON_EXTRACT(a.content,'$.evaluation_at')) AS evaluation_at FROM academic_assessment_records a JOIN registrations r ON r.id=a.registration_id JOIN topics t ON t.id=r.topic_id JOIN users u ON u.id=r.student_id WHERE a.kind='INTERNSHIP_SETUP' AND a.state='APPROVED' AND a.policy_version=? AND a.id=(SELECT MAX(b.id) FROM academic_assessment_records b WHERE b.registration_id=a.registration_id AND b.kind='INTERNSHIP_SETUP' AND b.policy_version=a.policy_version) AND t.type='internship' AND r.status IN ('approved','in_progress','completed') AND CAST(JSON_UNQUOTE(JSON_EXTRACT(a.content,'$.examiner_id')) AS UNSIGNED)=? ORDER BY r.id DESC",[RegulationAssessmentPolicy::VERSION,$actor]);
    }
    public function records(int $registration): array
    {
        $rows=$this->db->fetchAll('SELECT *, TIMESTAMPDIFF(SECOND,\'1970-01-01 00:00:00\',submitted_at) AS submitted_ts, TIMESTAMPDIFF(SECOND,\'1970-01-01 00:00:00\',approved_at) AS approved_ts FROM academic_assessment_records WHERE registration_id=? AND policy_version IN (?,?) ORDER BY id',[$registration,RegulationAssessmentPolicy::VERSION,OfficialGradingPolicyQd369::VERSION]);
        foreach ($rows as &$row) {
            $row['content']=json_decode($row['content'],true,512,JSON_THROW_ON_ERROR);
            $encoded=json_encode(self::canonical($row['content']),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRESERVE_ZERO_FRACTION|JSON_THROW_ON_ERROR);
            if (!hash_equals($row['content_hash'],hash('sha256',$encoded))) throw new \DomainException('Hồ sơ chấm không khớp dấu vết nội dung.');
        }
        return $rows;
    }
    public function achievements(int $registration, int $student): array
    {
        return $this->db->fetchAll('SELECT id,type_id,title,evidence_url,status FROM research_achievements WHERE registration_id=? AND student_id=? ORDER BY id'.($this->db->inTransaction()?' FOR SHARE':''),[$registration,$student]);
    }
    public function append(int $registration, int $author, string $kind, ?string $role, array $content, ?int $approver = null, string $policyVersion = RegulationAssessmentPolicy::VERSION): array
    {
        if (!$this->db->inTransaction()) throw new \LogicException('Assessment append requires registration lock/transaction.');
        if (!in_array($policyVersion, [RegulationAssessmentPolicy::VERSION, OfficialGradingPolicyQd369::VERSION], true)) {
            throw new \InvalidArgumentException('Unsupported assessment policy version.');
        }
        $row=$this->db->fetchOne('SELECT COALESCE(MAX(version),0)+1 AS v FROM academic_assessment_records WHERE registration_id=? AND kind=? AND actor_id=?',[$registration,$kind,$author]);
        $json=json_encode(self::canonical($content),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRESERVE_ZERO_FRACTION|JSON_THROW_ON_ERROR);
        $this->db->execute('INSERT INTO academic_assessment_records (registration_id,actor_id,kind,assessor_role,policy_version,version,state,content,content_hash,submitted_at,approved_by,approved_at) VALUES (?,?,?,?,?,?,?,?,?,UTC_TIMESTAMP(),?,IF(? IS NULL,NULL,UTC_TIMESTAMP()))',[$registration,$author,$kind,$role,$policyVersion,(int)$row['v'],$approver?'APPROVED':'SUBMITTED',$json,hash('sha256',$json),$approver,$approver]);
        return ['id'=>$this->db->lastInsertId(),'version'=>(int)$row['v'],'content'=>$content,'policy_version'=>$policyVersion];
    }
    private static function canonical(array $value): array
    {
        if (!array_is_list($value)) ksort($value);
        foreach ($value as &$item) if (is_array($item)) $item=self::canonical($item);
        return $value;
    }
    public function now(): int { return (int)$this->db->fetchOne('SELECT UNIX_TIMESTAMP(NOW()) AS t')['t']; }
    public function saveGrade(GradeRecord $grade): void { (new SqlGradeRepository($this->db))->save($grade); }
    public function grade(int $registration): ?GradeRecord { return (new SqlGradeRepository($this->db))->findByRegistrationIdForUpdate($registration); }
    public function audit(int $registration,int $actor,string $action,array $before,array $after): void
    {
        if (!$this->db->inTransaction()) throw new \LogicException('Audit must share assessment transaction.');
        $ip=filter_var($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',FILTER_VALIDATE_IP) ?: null;
        $this->db->execute("INSERT INTO audit_logs(user_id,action,entity_type,entity_id,old_value,new_value,ip_address) VALUES(?,?,'academic_assessment',?,?,?,?)",[$actor,$action,$registration,json_encode($before,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),json_encode($after,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$ip]);
    }

    public function unlockRequests(bool $history=false): array
    {
        $kinds = $history ? ['UNLOCK_APPROVAL', 'UNLOCK_REJECTION'] : ['UNLOCK_REQUEST'];
        $placeholders = implode(',', array_fill(0, count($kinds), '?'));
        $rows=$this->db->fetchAll("SELECT a.id,a.registration_id,a.actor_id,a.kind,a.content,a.submitted_at AS created_at,a.approved_at AS updated_at,l.full_name AS lecturer_name,u.full_name AS student_name,u.username AS student_code,t.title AS topic_title,r.grading_status FROM academic_assessment_records a JOIN registrations r ON r.id=a.registration_id JOIN users l ON l.id=a.actor_id JOIN users u ON u.id=r.student_id JOIN topics t ON t.id=r.topic_id WHERE a.kind IN ($placeholders) AND a.policy_version IN (?,?) ORDER BY a.id DESC LIMIT 200",[...$kinds, RegulationAssessmentPolicy::VERSION, OfficialGradingPolicyQd369::VERSION]);
        $out=[];$seen=[];
        foreach($rows as$row){
            $body=json_decode($row['content'],true,512,JSON_THROW_ON_ERROR);
            if(!$history){
                if(isset($seen[$row['registration_id']]))continue;$seen[$row['registration_id']]=true;
                $final=$this->db->fetchOne("SELECT MAX(id) AS id FROM academic_assessment_records WHERE registration_id=? AND kind='FINAL_RESULT' AND policy_version IN (?,?)",[$row['registration_id'],RegulationAssessmentPolicy::VERSION,OfficialGradingPolicyQd369::VERSION]);
                $reqFinalId = (int)($body['final_result_id'] ?? 0);
                if ($row['grading_status'] !== 'finalized' || ($reqFinalId > 0 && $reqFinalId !== (int)($final['id'] ?? 0))) continue;
                $decision = $this->db->fetchOne(
                    "SELECT id FROM academic_assessment_records WHERE registration_id=? AND policy_version IN (?,?) AND kind IN ('UNLOCK_APPROVAL','UNLOCK_REJECTION') AND CAST(JSON_UNQUOTE(JSON_EXTRACT(content,'$.request_id')) AS UNSIGNED)=? LIMIT 1",
                    [$row['registration_id'], RegulationAssessmentPolicy::VERSION, OfficialGradingPolicyQd369::VERSION, $row['id']]
                );
                if ($decision) continue;
            }
            $row['reason'] = $body['reason'] ?? $body['approval_reason'] ?? $body['rejection_reason'] ?? '';
            $row['status'] = $history ? ($row['kind'] === 'UNLOCK_REJECTION' ? 'rejected' : 'approved') : 'pending';
            $out[] = $row;
        }
        return $history?array_slice($out,0,20):$out;
    }

}
