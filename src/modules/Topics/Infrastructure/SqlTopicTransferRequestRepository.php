<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Topics\Infrastructure;

use DateTimeImmutable;
use SmartThesis\Modules\Topics\Domain\TopicTransferRequest;
use SmartThesis\Modules\Topics\Domain\TopicTransferRequestRepositoryInterface;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

/**
 * SqlTopicTransferRequestRepository — Triển khai TopicTransferRequestRepositoryInterface trên bảng `topic_transfer_requests`.
 */
class SqlTopicTransferRequestRepository implements TopicTransferRequestRepositoryInterface
{
    private DatabaseConnection $db;

    public function __construct(?DatabaseConnection $db = null)
    {
        $this->db = $db ?? DatabaseConnection::getInstance();
    }

    private function mapRowToEntity(array $row): TopicTransferRequest
    {
        $createdAt = !empty($row['created_at']) ? new DateTimeImmutable((string)$row['created_at']) : null;

        return new TopicTransferRequest(
            (int)$row['id'],
            (int)$row['registration_id'],
            (int)$row['old_topic_id'],
            (int)$row['new_topic_id'],
            (int)$row['old_lecturer_id'],
            (int)$row['new_lecturer_id'],
            (string)$row['reason'],
            (string)($row['old_lecturer_status'] ?? 'pending'),
            (string)($row['new_lecturer_status'] ?? 'pending'),
            (string)($row['final_status'] ?? 'pending'),
            $createdAt
        );
    }

    public function findById(int $id): ?TopicTransferRequest
    {
        $sql = "SELECT * FROM topic_transfer_requests WHERE id = ?";
        $row = $this->db->fetchOne($sql, [$id]);
        if (!$row) {
            return null;
        }

        return $this->mapRowToEntity($row);
    }

    public function findPendingByRegistrationId(int $registrationId): ?TopicTransferRequest
    {
        $sql = "SELECT * FROM topic_transfer_requests WHERE registration_id = ? AND final_status = 'pending' LIMIT 1";
        $row = $this->db->fetchOne($sql, [$registrationId]);
        if (!$row) {
            return null;
        }

        return $this->mapRowToEntity($row);
    }

    public function findPendingForOldLecturer(int $lecturerId): array
    {
        $sql = "SELECT * FROM topic_transfer_requests 
                WHERE old_lecturer_id = ? AND old_lecturer_status = 'pending' 
                ORDER BY created_at DESC";
        $rows = $this->db->fetchAll($sql, [$lecturerId]);

        $result = [];
        foreach ($rows as $row) {
            $result[] = $this->mapRowToEntity($row);
        }

        return $result;
    }

    public function findPendingForNewLecturer(int $lecturerId): array
    {
        $sql = "SELECT * FROM topic_transfer_requests 
                WHERE new_lecturer_id = ? AND old_lecturer_status = 'approved' AND new_lecturer_status = 'pending' 
                ORDER BY created_at DESC";
        $rows = $this->db->fetchAll($sql, [$lecturerId]);

        $result = [];
        foreach ($rows as $row) {
            $result[] = $this->mapRowToEntity($row);
        }

        return $result;
    }

    public function save(TopicTransferRequest $request): int
    {
        if ($request->getId() === null) {
            $sql = "INSERT INTO topic_transfer_requests 
                    (registration_id, old_topic_id, new_topic_id, old_lecturer_id, new_lecturer_id, reason, old_lecturer_status, new_lecturer_status, final_status, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
            $this->db->execute($sql, [
                $request->getRegistrationId(),
                $request->getOldTopicId(),
                $request->getNewTopicId(),
                $request->getOldLecturerId(),
                $request->getNewLecturerId(),
                $request->getReason(),
                $request->getOldLecturerStatus(),
                $request->getNewLecturerStatus(),
                $request->getFinalStatus(),
            ]);

            return (int)$this->db->getPdo()->lastInsertId();
        }

        $sql = "UPDATE topic_transfer_requests 
                SET old_lecturer_status = ?, new_lecturer_status = ?, final_status = ?, reason = ? 
                WHERE id = ?";
        $this->db->execute($sql, [
            $request->getOldLecturerStatus(),
            $request->getNewLecturerStatus(),
            $request->getFinalStatus(),
            $request->getReason(),
            $request->getId(),
        ]);

        return $request->getId();
    }

    public function updateStatuses(int $id, string $oldStatus, string $newStatus, string $finalStatus): bool
    {
        $sql = "UPDATE topic_transfer_requests 
                SET old_lecturer_status = ?, new_lecturer_status = ?, final_status = ? 
                WHERE id = ?";
        return $this->db->execute($sql, [$oldStatus, $newStatus, $finalStatus, $id]) > 0;
    }
}
