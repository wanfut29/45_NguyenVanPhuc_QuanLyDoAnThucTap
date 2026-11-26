<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Infrastructure;

use DomainException;
use SmartThesis\Modules\Registration\Domain\InternshipOnboardingRepositoryInterface;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

final class SqlInternshipOnboardingRepository implements InternshipOnboardingRepositoryInterface
{
    private DatabaseConnection $db;

    public function __construct(?DatabaseConnection $db = null)
    {
        $this->db = $db ?? DatabaseConnection::getInstance();
    }

    public function beginTransaction(): bool
    {
        return $this->db->beginTransaction();
    }

    public function commit(): bool
    {
        return $this->db->commit();
    }

    public function rollBack(): void
    {
        $this->db->rollBack();
    }

    public function inTransaction(): bool
    {
        return $this->db->inTransaction();
    }

    public function findLetterByQrTokenForUpdate(string $token): ?array
    {
        return $this->db->fetchOne(
            'SELECT id, qr_token, student_id, enterprise_id, registration_id, topic_application_id, status, onboarded_status, onboarded_at
             FROM introduction_letters
             WHERE qr_token = ?
             LIMIT 1 FOR UPDATE',
            [$token]
        ) ?: null;
    }

    public function findTopicApplicationForUpdate(int $applicationId): ?array
    {
        return $this->db->fetchOne(
            'SELECT ta.id, ta.student_id, ta.topic_id, ta.lecturer_id, ta.status, et.enterprise_id
             FROM topic_applications ta
             JOIN enterprise_topics et ON et.id = ta.topic_id
             WHERE ta.id = ?
             LIMIT 1 FOR UPDATE',
            [$applicationId]
        ) ?: null;
    }

    public function findEnterpriseInternshipByApplicationIdForUpdate(int $applicationId): ?array
    {
        $rows = $this->db->fetchAll(
            'SELECT id, enterprise_id, student_id, topic_id, registration_id, application_id, status
             FROM enterprise_internships
             WHERE application_id = ?
             ORDER BY id DESC FOR UPDATE',
            [$applicationId]
        );
        if (count($rows) > 1) {
            throw new DomainException('INTERNSHIP_LINK_AMBIGUOUS');
        }
        return $rows[0] ?? null;
    }

    public function findUnlinkedEnterpriseInternshipCandidatesForUpdate(
        int $studentId,
        int $topicId,
        int $enterpriseId,
        ?int $registrationId = null
    ): array {
        $sql = 'SELECT id, enterprise_id, student_id, topic_id, registration_id, application_id, status
                FROM enterprise_internships
                WHERE application_id IS NULL
                  AND student_id = ?
                  AND topic_id = ?
                  AND enterprise_id = ?';
        $params = [$studentId, $topicId, $enterpriseId];
        if ($registrationId !== null && $registrationId > 0) {
            $sql .= ' AND registration_id = ?';
            $params[] = $registrationId;
        }
        $sql .= ' ORDER BY id DESC FOR UPDATE';

        return $this->db->fetchAll($sql, $params);
    }

    public function findEnterpriseInternshipsByRegistrationIdForUpdate(int $registrationId): array
    {
        return $this->db->fetchAll(
            'SELECT id, enterprise_id, student_id, topic_id, registration_id, application_id, status
             FROM enterprise_internships
             WHERE registration_id = ?
             ORDER BY id DESC FOR UPDATE',
            [$registrationId]
        );
    }

    public function findInternshipPlacementEnterpriseIdForUpdate(int $registrationId): ?int
    {
        $row = $this->db->fetchOne(
            'SELECT enterprise_id FROM internship_placements WHERE registration_id = ? LIMIT 1 FOR UPDATE',
            [$registrationId]
        );
        return $row ? (int)$row['enterprise_id'] : null;
    }

    public function findRegistrationWithTopicTypeForUpdate(int $registrationId): ?array
    {
        return $this->db->fetchOne(
            'SELECT r.id, r.student_id, r.topic_id, r.lecturer_id, r.status, t.type AS topic_type
             FROM registrations r
             JOIN topics t ON t.id = r.topic_id
             WHERE r.id = ?
             LIMIT 1 FOR UPDATE',
            [$registrationId]
        ) ?: null;
    }

    public function isEnterpriseActiveAndVerified(int $enterpriseId): bool
    {
        $row = $this->db->fetchOne(
            "SELECT id FROM enterprises WHERE id = ? AND status = 'active' AND is_verified = 1 LIMIT 1 FOR UPDATE",
            [$enterpriseId]
        );
        return $row !== null;
    }

    public function markLetterOnboarded(int $letterId): int
    {
        return $this->db->execute(
            "UPDATE introduction_letters
             SET onboarded_status = 'onboarded', onboarded_at = NOW()
             WHERE id = ? AND status = 'issued' AND onboarded_status = 'pending'",
            [$letterId]
        );
    }

    public function transitionEnterpriseInternshipToOngoing(int $internshipId, int $studentId, int $enterpriseId): int
    {
        return $this->db->execute(
            "UPDATE enterprise_internships
             SET status = 'ongoing'
             WHERE id = ? AND student_id = ? AND enterprise_id = ? AND status = 'approved'",
            [$internshipId, $studentId, $enterpriseId]
        );
    }

    public function transitionRegistrationToInProgress(int $registrationId, int $studentId): int
    {
        return $this->db->execute(
            "UPDATE registrations
             SET status = 'in_progress'
             WHERE id = ? AND student_id = ? AND status = 'approved'",
            [$registrationId, $studentId]
        );
    }
}
