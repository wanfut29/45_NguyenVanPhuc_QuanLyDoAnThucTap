<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Defense\Infrastructure;

use SmartThesis\Modules\Defense\Domain\AdministrativeEligibility;
use SmartThesis\Modules\Defense\Domain\AdministrativeEligibilityRepositoryInterface;
use SmartThesis\Modules\Defense\Domain\AdministrativeSoftCopyStatus;
use SmartThesis\Modules\Defense\Domain\SecretaryReviewStatus;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

/**
 * SqlAdministrativeEligibilityRepository — Thao tác lưu trữ và truy xuất 5 cột điều kiện bảo vệ trên bảng registrations.
 */
class SqlAdministrativeEligibilityRepository implements AdministrativeEligibilityRepositoryInterface
{
    private DatabaseConnection $db;

    public function __construct(?DatabaseConnection $db = null)
    {
        $this->db = $db ?? DatabaseConnection::getInstance();
    }

    public function findByRegistrationId(int $registrationId, bool $forUpdate = false): ?AdministrativeEligibility
    {
        $sql = "
            SELECT 
                id, 
                student_id,
                final_soft_copy_status, 
                final_hard_copy_count, 
                eligible_for_defense, 
                secretary_review_status, 
                resolution_file
            FROM registrations 
            WHERE id = ?
        ";

        if ($forUpdate) {
            $sql .= " FOR UPDATE";
        }

        $row = $this->db->fetchOne($sql, [$registrationId]);
        if (!$row) {
            return null;
        }

        return new AdministrativeEligibility(
            (int)$row['id'],
            AdministrativeSoftCopyStatus::tryFrom($row['final_soft_copy_status'] ?? '') ?? AdministrativeSoftCopyStatus::PENDING,
            (int)($row['final_hard_copy_count'] ?? 0),
            (bool)($row['eligible_for_defense'] ?? 0),
            SecretaryReviewStatus::tryFrom($row['secretary_review_status'] ?? '') ?? SecretaryReviewStatus::PENDING,
            $row['resolution_file'] ?? null,
            isset($row['student_id']) ? (int)$row['student_id'] : null
        );
    }

    public function save(AdministrativeEligibility $eligibility): void
    {
        $sql = "
            UPDATE registrations SET 
                final_soft_copy_status = ?,
                final_hard_copy_count = ?,
                eligible_for_defense = ?,
                secretary_review_status = ?,
                resolution_file = ?
            WHERE id = ?
        ";

        $this->db->execute($sql, [
            $eligibility->getSoftCopyStatus()->value,
            $eligibility->getHardCopyCount(),
            $eligibility->isEligibleForDefense() ? 1 : 0,
            $eligibility->getSecretaryReviewStatus()->value,
            $eligibility->getResolutionFile(),
            $eligibility->getRegistrationId(),
        ]);
    }

    public function updateSoftCopyStatusBatch(array $registrationIds, AdministrativeSoftCopyStatus $status): int
    {
        if (empty($registrationIds)) {
            return 0;
        }

        $cleanIds = array_values(array_map('intval', $registrationIds));
        $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
        $sql = "UPDATE registrations SET final_soft_copy_status = ? WHERE id IN ({$placeholders})";

        $params = array_merge([$status->value], $cleanIds);
        return $this->db->execute($sql, $params);
    }

    public function getSupervisorId(int $registrationId): ?int
    {
        $row = $this->db->fetchOne("SELECT lecturer_id FROM registrations WHERE id = ?", [$registrationId]);
        return $row && isset($row['lecturer_id']) ? (int)$row['lecturer_id'] : null;
    }

    public function getStudentId(int $registrationId): ?int
    {
        $row = $this->db->fetchOne("SELECT student_id FROM registrations WHERE id = ?", [$registrationId]);
        return $row && isset($row['student_id']) ? (int)$row['student_id'] : null;
    }
}
