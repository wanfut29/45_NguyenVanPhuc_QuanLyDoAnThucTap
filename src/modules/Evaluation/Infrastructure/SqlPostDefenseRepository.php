<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Infrastructure;

use SmartThesis\Modules\Evaluation\Domain\PostDefenseRepositoryInterface;
use SmartThesis\Modules\Evaluation\Domain\PostDefenseRevision;
use SmartThesis\Modules\Evaluation\Domain\PostDefenseStatus;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

/**
 * SqlPostDefenseRepository — Triển khai PostDefenseRepositoryInterface bằng MySQL trên bảng `registrations`.
 */
class SqlPostDefenseRepository implements PostDefenseRepositoryInterface
{
    private DatabaseConnection $db;

    public function __construct(?DatabaseConnection $db = null)
    {
        $this->db = $db ?? DatabaseConnection::getInstance();
    }

    public function findByRegistrationId(int $registrationId): ?PostDefenseRevision
    {
        return $this->fetchRevision($registrationId, false);
    }

    public function findByRegistrationIdForUpdate(int $registrationId): ?PostDefenseRevision
    {
        return $this->fetchRevision($registrationId, true);
    }

    private function fetchRevision(int $registrationId, bool $forUpdate): ?PostDefenseRevision
    {
        $sql = "SELECT id, post_defense_file, post_defense_status FROM registrations WHERE id = ? LIMIT 1" . ($forUpdate ? " FOR UPDATE" : "");
        $row = $this->db->fetchOne($sql, [$registrationId]);
        if (!$row) {
            return null;
        }

        return new PostDefenseRevision(
            (int)$row['id'],
            $row['post_defense_file'] ?? null,
            new PostDefenseStatus($row['post_defense_status'] ?? PostDefenseStatus::NOT_REQUIRED)
        );
    }

    public function save(PostDefenseRevision $revision): bool
    {
        $sql = "UPDATE registrations SET post_defense_file = ?, post_defense_status = ? WHERE id = ?";
        return $this->db->execute($sql, [
            $revision->getFilePath(),
            $revision->getStatus()->getValue(),
            $revision->getRegistrationId(),
        ]) >= 0;
    }

    public function updateStatus(int $registrationId, PostDefenseStatus $status): bool
    {
        $sql = "UPDATE registrations SET post_defense_status = ? WHERE id = ?";
        return $this->db->execute($sql, [$status->getValue(), $registrationId]) >= 0;
    }
}
