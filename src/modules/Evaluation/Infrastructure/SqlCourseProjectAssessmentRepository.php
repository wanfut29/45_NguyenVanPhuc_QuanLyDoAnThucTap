<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Infrastructure;

use SmartThesis\Modules\Evaluation\Domain\CourseProjectAssessmentRepositoryInterface;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

/**
 * SqlCourseProjectAssessmentRepository — Triển khai lưu trữ điểm Đồ án học phần trên MySQL 8.4.
 */
final class SqlCourseProjectAssessmentRepository implements CourseProjectAssessmentRepositoryInterface
{
    private DatabaseConnection $db;

    public function __construct(?DatabaseConnection $db = null)
    {
        $this->db = $db ?? DatabaseConnection::getInstance();
    }

    public function getActiveActorRole(int $actorId): ?string
    {
        if ($actorId <= 0) {
            return null;
        }
        $row = $this->db->fetchOne(
            "SELECT role FROM users WHERE id = ? AND is_active = 1 AND is_deleted = 0 AND deleted_at IS NULL AND account_status = 'active' LIMIT 1",
            [$actorId]
        );
        return $row ? (string)$row['role'] : null;
    }

    public function findSectionContext(int $sectionId): ?array
    {
        $row = $this->db->fetchOne(
            "SELECT cs.*, c.course_code, c.course_name, c.credits, c.sequence_order,
                    rr.semester, rr.academic_year,
                    lu.full_name AS lecturer_name, lu.username AS lecturer_code,
                    eu.full_name AS examiner_name, eu.username AS examiner_code
             FROM course_sections cs
             JOIN courses c ON c.id = cs.course_id
             JOIN registration_rounds rr ON rr.id = cs.round_id
             JOIN users lu ON lu.id = cs.lecturer_id
             LEFT JOIN users eu ON eu.id = cs.examiner_id
             WHERE cs.id = ? AND cs.deleted_at IS NULL
             LIMIT 1",
            [$sectionId]
        );
        return $row ?: null;
    }

    public function findRegistrationAssessmentContext(int $registrationId, bool $lockRow = false): ?array
    {
        if ($lockRow && $this->db->inTransaction()) {
            $locked = $this->db->fetchOne(
                'SELECT id FROM registrations WHERE id = ? LIMIT 1 FOR UPDATE',
                [$registrationId]
            );
            if (!$locked) {
                return null;
            }
        }

        $row = $this->db->fetchOne(
            "SELECT r.id AS registration_id, r.student_id, r.topic_id, r.lecturer_id AS reg_lecturer_id,
                    r.status AS reg_status, r.grading_status, r.section_id, r.group_id,
                    r.parent_registration_id, r.outline_status, r.final_submission_status,
                    t.title AS topic_title, t.type AS topic_type,
                    u.username AS student_code, u.full_name AS student_name, u.class_name, u.email AS student_email,
                    cs.course_id, cs.round_id, cs.section_code, cs.lecturer_id AS section_lecturer_id,
                    cs.examiner_id AS section_examiner_id, cs.grading_mode AS section_grading_mode,
                    cs.supervisor_weight, cs.examiner_weight, cs.require_outline, cs.status AS section_status,
                    c.course_code, c.course_name, c.credits,
                    rr.semester, rr.academic_year,
                    pg.group_code, pg.group_name, pg.status AS group_status,
                    lu.full_name AS lecturer_name, eu.full_name AS examiner_name,
                    g.id AS grade_id, g.type AS grade_type, g.supervisor_score, g.examiner_score,
                    g.group_base_score, g.individual_adjustment, g.grading_mode AS grade_grading_mode,
                    g.final_score, g.council_remark
             FROM registrations r
             JOIN topics t ON t.id = r.topic_id
             JOIN users u ON u.id = r.student_id
             LEFT JOIN course_sections cs ON cs.id = r.section_id
             LEFT JOIN courses c ON c.id = cs.course_id
             LEFT JOIN registration_rounds rr ON rr.id = COALESCE(cs.round_id, r.round_id)
             LEFT JOIN project_groups pg ON pg.id = r.group_id
             LEFT JOIN users lu ON lu.id = COALESCE(cs.lecturer_id, r.lecturer_id)
             LEFT JOIN users eu ON eu.id = cs.examiner_id
             LEFT JOIN grades g ON g.registration_id = r.id
             WHERE r.id = ?
             LIMIT 1",
            [$registrationId]
        );

        return $row ?: null;
    }

    public function listSectionRosterRows(int $sectionId): array
    {
        return $this->db->fetchAll(
            "SELECT r.id AS registration_id, r.student_id, r.topic_id, r.lecturer_id,
                    r.status AS reg_status, r.grading_status, r.outline_status, r.final_submission_status,
                    r.group_id, r.parent_registration_id,
                    u.username AS student_code, u.full_name AS student_name, u.class_name, u.email AS student_email,
                    t.title AS topic_title, t.type AS topic_type,
                    pg.group_code, pg.group_name, pg.status AS group_status,
                    pgm.role AS group_role, pgm.contribution_weight,
                    g.id AS grade_id, g.supervisor_score, g.examiner_score,
                    g.group_base_score, g.individual_adjustment, g.grading_mode AS grade_grading_mode,
                    g.final_score, g.council_remark
             FROM registrations r
             JOIN users u ON u.id = r.student_id
             JOIN topics t ON t.id = r.topic_id
             LEFT JOIN project_groups pg ON pg.id = r.group_id
             LEFT JOIN project_group_members pgm ON pgm.group_id = r.group_id AND pgm.student_id = r.student_id AND pgm.status = 'active'
             LEFT JOIN grades g ON g.registration_id = r.id
             WHERE r.section_id = ?
               AND r.status IN ('approved', 'in_progress', 'completed')
             ORDER BY COALESCE(pg.group_code, 'ZZZ') ASC, FIELD(COALESCE(pgm.role, 'member'), 'leader', 'member'), u.username ASC",
            [$sectionId]
        );
    }

    public function findGroupMemberRegistrations(int $groupId, int $sectionId, bool $lockRow = false): array
    {
        if ($lockRow && $this->db->inTransaction()) {
            $this->db->fetchAll(
                "SELECT id FROM registrations WHERE group_id = ? AND section_id = ? AND status IN ('approved', 'in_progress', 'completed') FOR UPDATE",
                [$groupId, $sectionId]
            );
        }

        return $this->db->fetchAll(
            "SELECT r.id AS registration_id, r.student_id, r.topic_id, r.status AS reg_status, r.grading_status,
                    r.group_id, r.section_id,
                    u.username AS student_code, u.full_name AS student_name,
                    pgm.role AS group_role, pgm.contribution_weight,
                    g.id AS grade_id, g.supervisor_score, g.examiner_score,
                    g.group_base_score, g.individual_adjustment, g.grading_mode AS grade_grading_mode,
                    g.final_score, g.council_remark
             FROM registrations r
             JOIN users u ON u.id = r.student_id
             LEFT JOIN project_group_members pgm ON pgm.group_id = r.group_id AND pgm.student_id = r.student_id AND pgm.status = 'active'
             LEFT JOIN grades g ON g.registration_id = r.id
             WHERE r.group_id = ? AND r.section_id = ?
               AND r.status IN ('approved', 'in_progress', 'completed')
             ORDER BY FIELD(COALESCE(pgm.role, 'member'), 'leader', 'member'), u.username ASC",
            [$groupId, $sectionId]
        );
    }

    public function upsertCourseProjectGrade(int $registrationId, array $gradeData, string $gradingStatus): int
    {
        $existing = $this->db->fetchOne(
            'SELECT id FROM grades WHERE registration_id = ? LIMIT 1' . ($this->db->inTransaction() ? ' FOR UPDATE' : ''),
            [$registrationId]
        );

        $supervisorScore = $gradeData['supervisor_score'] ?? null;
        $examinerScore = $gradeData['examiner_score'] ?? null;
        $groupBaseScore = $gradeData['group_base_score'] ?? null;
        $individualAdjustment = $gradeData['individual_adjustment'] ?? 0.0;
        $gradingMode = $gradeData['grading_mode'] ?? 'SUPERVISOR_ONLY';
        $finalScore = $gradeData['final_score'] ?? null;
        $remark = $gradeData['council_remark'] ?? null;

        foreach ([
            'supervisor_score' => $supervisorScore,
            'examiner_score' => $examinerScore,
            'group_base_score' => $groupBaseScore,
            'final_score' => $finalScore,
        ] as $field => $val) {
            if ($val !== null && (!is_numeric($val) || !is_finite((float)$val) || (float)$val < 0.0 || (float)$val > 10.0)) {
                throw new \DomainException("Điểm '{$field}' phải nằm trong miền [0, 10].");
            }
        }
        if ($individualAdjustment !== null) {
            if (!is_numeric($individualAdjustment)) {
                throw new \DomainException('Điều chỉnh điểm cá nhân phải là số hợp lệ.');
            }
            \SmartThesis\Modules\Evaluation\Domain\CourseProjectGradingPolicy::validateAdjustment((float)$individualAdjustment);
        }

        if ($existing) {
            $gradeId = (int)$existing['id'];
            $this->db->execute(
                "UPDATE grades
                 SET type = 'course_project',
                     supervisor_score = ?,
                     examiner_score = ?,
                     group_base_score = ?,
                     individual_adjustment = ?,
                     grading_mode = ?,
                     final_score = ?,
                     council_remark = ?
                 WHERE id = ?",
                [
                    $supervisorScore,
                    $examinerScore,
                    $groupBaseScore,
                    $individualAdjustment,
                    $gradingMode,
                    $finalScore,
                    $remark,
                    $gradeId,
                ]
            );
        } else {
            $this->db->execute(
                "INSERT INTO grades (
                    registration_id, type, supervisor_score, examiner_score,
                    group_base_score, individual_adjustment, grading_mode, final_score, council_remark
                 ) VALUES (?, 'course_project', ?, ?, ?, ?, ?, ?, ?)",
                [
                    $registrationId,
                    $supervisorScore,
                    $examinerScore,
                    $groupBaseScore,
                    $individualAdjustment,
                    $gradingMode,
                    $finalScore,
                    $remark,
                ]
            );
            $gradeId = $this->db->lastInsertId();
        }

        $this->db->execute(
            'UPDATE registrations SET grading_status = ? WHERE id = ?',
            [$gradingStatus, $registrationId]
        );

        return $gradeId;
    }

    public function finalizeRegistrationAndProgression(
        int $registrationId,
        int $sectionId,
        int $studentId,
        ?int $groupId
    ): void {
        $this->db->execute(
            "UPDATE registrations SET grading_status = 'finalized', status = 'completed' WHERE id = ?",
            [$registrationId]
        );

        $this->db->execute(
            "UPDATE course_section_enrollments
             SET status = 'completed'
             WHERE section_id = ? AND student_id = ? AND status IN ('enrolled', 'completed')",
            [$sectionId, $studentId]
        );

        if ($groupId !== null && $groupId > 0) {
            $pendingRegs = $this->db->fetchOne(
                "SELECT COUNT(*) AS cnt
                 FROM registrations
                 WHERE group_id = ? AND section_id = ? AND status IN ('pending', 'approved', 'in_progress')",
                [$groupId, $sectionId]
            );
            $uncompletedMembers = $this->db->fetchOne(
                "SELECT COUNT(*) AS cnt
                 FROM project_group_members pgm
                 WHERE pgm.group_id = ? AND pgm.status = 'active'
                   AND NOT EXISTS (
                       SELECT 1 FROM registrations r2
                       WHERE r2.group_id = pgm.group_id
                         AND r2.section_id = pgm.section_id
                         AND r2.student_id = pgm.student_id
                         AND r2.status = 'completed'
                         AND r2.grading_status = 'finalized'
                   )",
                [$groupId]
            );
            if ((int)($pendingRegs['cnt'] ?? 0) === 0 && (int)($uncompletedMembers['cnt'] ?? 0) === 0) {
                $this->db->execute(
                    "UPDATE project_groups SET status = 'completed' WHERE id = ? AND status != 'dissolved'",
                    [$groupId]
                );
            }
        }
    }

    public function recordAudit(
        int $actorId,
        string $action,
        int $registrationId,
        ?array $oldValue,
        ?array $newValue
    ): void {
        $ip = filter_var($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1', FILTER_VALIDATE_IP) ?: '127.0.0.1';
        $this->db->execute(
            "INSERT INTO audit_logs (user_id, action, entity_type, entity_id, old_value, new_value, ip_address)
             VALUES (?, ?, 'course_project_grading', ?, ?, ?, ?)",
            [
                $actorId > 0 ? $actorId : null,
                $action,
                $registrationId,
                $oldValue !== null ? json_encode($oldValue, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : null,
                $newValue !== null ? json_encode($newValue, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : null,
                $ip,
            ]
        );
    }

    public function beginTransaction(): void
    {
        $this->db->beginTransaction();
    }

    public function commit(): void
    {
        $this->db->commit();
    }

    public function rollBack(): void
    {
        $this->db->rollBack();
    }

    public function inTransaction(): bool
    {
        return $this->db->inTransaction();
    }
}
