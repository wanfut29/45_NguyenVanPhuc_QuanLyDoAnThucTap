<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Infrastructure;

use SmartThesis\Modules\Registration\Domain\InternshipTransitionRepositoryInterface;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

final class SqlInternshipTransitionRepository implements InternshipTransitionRepositoryInterface
{
    public function __construct(private ?DatabaseConnection $db = null) { $this->db ??= DatabaseConnection::getInstance(); }
    public function begin(): bool { return $this->db->beginTransaction(); }
    public function commit(): bool { return $this->db->commit(); }
    public function rollBack(): bool { return $this->db->rollBack(); }
    public function inTransaction(): bool { return $this->db->inTransaction(); }
    public function lockInternship(int $internshipId): ?array
    {
        return $this->db->fetchOne(
            'SELECT ei.id, ei.student_id, ei.enterprise_id, ei.topic_id, ei.registration_id, ei.application_id,
                    ei.start_date, ei.end_date, ei.status, ei.is_locked, ei.grading_status, ei.created_at,
                    r.grading_status AS registration_grading_status,
                    (
                        SELECT il.onboarded_at
                        FROM introduction_letters il
                        WHERE il.student_id = ei.student_id
                          AND il.enterprise_id = ei.enterprise_id
                          AND (il.registration_id = ei.registration_id OR il.topic_application_id = ei.application_id)
                          AND il.onboarded_at IS NOT NULL
                        ORDER BY il.id DESC LIMIT 1
                    ) AS onboarded_at
             FROM enterprise_internships ei
             LEFT JOIN registrations r ON r.id = ei.registration_id
             WHERE ei.id = ? FOR UPDATE',
            [$internshipId]
        );
    }
    public function isEnterpriseActiveAndVerifiedForUpdate(int $enterpriseId): bool
    {
        $row = $this->db->fetchOne(
            "SELECT id FROM enterprises WHERE id = ? AND status = 'active' AND is_verified = 1 LIMIT 1 FOR UPDATE",
            [$enterpriseId]
        );
        return $row !== null;
    }
    public function cancelActiveLettersForInternship(
        int $studentId,
        int $enterpriseId,
        ?int $registrationId = null,
        ?int $applicationId = null,
        string $reason = 'Sinh viên đã chuyển sang doanh nghiệp thực tập khác.'
    ): void {
        $conds = ['student_id = ?', 'enterprise_id = ?', "status IN ('pending', 'issued')"];
        $params = [$reason, $studentId, $enterpriseId];
        if ($registrationId !== null && $registrationId > 0 && $applicationId !== null && $applicationId > 0) {
            $conds[] = '(registration_id = ? OR topic_application_id = ?)';
            $params[] = $registrationId;
            $params[] = $applicationId;
        } elseif ($registrationId !== null && $registrationId > 0) {
            $conds[] = 'registration_id = ?';
            $params[] = $registrationId;
        } elseif ($applicationId !== null && $applicationId > 0) {
            $conds[] = 'topic_application_id = ?';
            $params[] = $applicationId;
        }
        $this->db->execute(
            "UPDATE introduction_letters SET status = 'canceled', reason_for_status = ? WHERE " . implode(' AND ', $conds),
            $params
        );
    }
    public function revokeInternship(int $internshipId): void
    {
        $this->db->execute(
            "UPDATE enterprise_internships SET status = 'revoked', registration_id = NULL, application_id = NULL WHERE id = ?",
            [$internshipId]
        );
    }
    public function recordExitInterview(array $internship, int $internshipId, string $reasonType, string $comment): void
    {
        $this->db->execute('INSERT INTO exit_interviews (student_id, enterprise_id, internship_id, reason_type, detail_comment) VALUES (?, ?, ?, ?, ?)', [(int)$internship['student_id'], (int)$internship['enterprise_id'], $internshipId, $reasonType, $comment]);
    }
    public function reduceEnterpriseTrustScore(int $enterpriseId, float $points): void { $this->db->execute('UPDATE enterprises SET trust_score=GREATEST(0.00, trust_score-?) WHERE id=?', [$points, $enterpriseId]); }
    public function createInternship(array $source, int $newEnterpriseId): int
    {
        $studentId = (int)$source['student_id'];
        $registrationId = !empty($source['registration_id'])
            ? (int)$source['registration_id']
            : $this->findApprovedInternshipRegistration($studentId);
        $startDate = !empty($source['start_date']) ? (string)$source['start_date'] : date('Y-m-d');
        $endDate = !empty($source['end_date']) ? (string)$source['end_date'] : date('Y-m-d', strtotime('+90 days'));

        $this->db->execute(
            "INSERT INTO enterprise_internships (student_id, enterprise_id, topic_id, registration_id, application_id, start_date, end_date, status) VALUES (?, ?, NULL, ?, NULL, ?, ?, 'ongoing')",
            [$studentId, $newEnterpriseId, $registrationId, $startDate, $endDate]
        );
        return $this->db->lastInsertId();
    }
    public function findApprovedInternshipRegistration(int $studentId): ?int
    {
        $sql = "SELECT r.id FROM registrations r JOIN topics t ON r.topic_id=t.id WHERE r.student_id=? AND r.section_id IS NULL AND r.status IN ('approved', 'in_progress') AND t.type='internship' ORDER BY r.id DESC LIMIT 1";
        if ($this->db->inTransaction()) {
            $sql .= ' FOR UPDATE';
        }
        $row = $this->db->fetchOne($sql, [$studentId]);
        return $row ? (int)$row['id'] : null;
    }
    public function assertActorAuthorizedForSuspension(int $studentId, int $actorId): void
    {
        $actor = $this->db->fetchOne(
            "SELECT role FROM users WHERE id = ? AND is_active = 1 AND account_status = 'active' AND deleted_at IS NULL AND is_deleted = 0 LIMIT 1 FOR UPDATE",
            [$actorId]
        );
        if (!$actor) {
            throw new \DomainException('Tài khoản người thực hiện không tồn tại hoặc đang bị khóa.');
        }
        $role = (string)$actor['role'];
        if (in_array($role, ['admin', 'dean', 'secretary'], true)) {
            return;
        }
        if ($role !== 'lecturer') {
            throw new \DomainException('Bạn không có quyền đình chỉ thực tập sinh viên.');
        }
        $supervised = $this->db->fetchOne(
            "SELECT r.id FROM registrations r
             JOIN topics t ON t.id = r.topic_id
             WHERE r.student_id = ? AND r.lecturer_id = ? AND r.section_id IS NULL
               AND r.status IN ('approved', 'in_progress') AND t.type = 'internship'
             UNION
             SELECT i.id FROM enterprise_internships i
             JOIN topic_applications ta ON i.application_id = ta.id
             WHERE i.student_id = ? AND ta.lecturer_id = ? AND ta.status = 'accepted'
               AND i.status IN ('approved', 'ongoing')
             LIMIT 1 FOR UPDATE",
            [$studentId, $actorId, $studentId, $actorId]
        );
        if (!$supervised) {
            throw new \DomainException('Bạn không có quyền can thiệp vào hồ sơ thực tập của sinh viên này.');
        }
    }
    public function suspendOngoing(int $studentId): int
    {
        return $this->db->execute(
            "UPDATE enterprise_internships SET status='suspended' WHERE student_id=? AND status IN ('approved', 'ongoing')",
            [$studentId]
        );
    }
    public function cancelInternshipRegistrationAndArtifacts(int $studentId, ?int $registrationId): void
    {
        if ($registrationId !== null && $registrationId > 0) {
            $this->db->execute(
                "UPDATE registrations SET status = 'cancelled', grading_status = 'finalized'
                 WHERE id = ? AND student_id = ? AND section_id IS NULL AND status IN ('approved', 'in_progress')",
                [$registrationId, $studentId]
            );
        }
        $this->db->execute(
            "UPDATE introduction_letters SET status = 'canceled', reason_for_status = 'Đình chỉ thực tập theo quyết định học vụ.'
             WHERE student_id = ? AND status IN ('pending', 'issued')",
            [$studentId]
        );
        $this->db->execute(
            "UPDATE topic_applications SET status = 'rejected', mentor_status = 'rejected'
             WHERE student_id = ? AND status IN ('pending', 'accepted')",
            [$studentId]
        );
    }
}
