<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Topics\Infrastructure;

use DateTimeImmutable;
use SmartThesis\Modules\Topics\Domain\TopicChangeRequest;
use SmartThesis\Modules\Topics\Domain\TopicChangeRequestRepositoryInterface;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

/**
 * SqlTopicChangeRequestRepository — Triển khai TopicChangeRequestRepositoryInterface trên bảng `topic_change_requests`.
 */
class SqlTopicChangeRequestRepository implements TopicChangeRequestRepositoryInterface
{
    private DatabaseConnection $db;

    public function __construct(?DatabaseConnection $db = null)
    {
        $this->db = $db ?? DatabaseConnection::getInstance();
    }

    private function mapRowToEntity(array $row): TopicChangeRequest
    {
        $createdAt = !empty($row['created_at']) ? new DateTimeImmutable((string)$row['created_at']) : null;

        return new TopicChangeRequest(
            (int)$row['id'],
            (int)$row['registration_id'],
            (string)$row['new_title'],
            (string)$row['reason'],
            (string)($row['status'] ?? 'pending'),
            $createdAt
        );
    }

    public function findById(int $id): ?TopicChangeRequest
    {
        $sql = "SELECT * FROM topic_change_requests WHERE id = ?";
        $row = $this->db->fetchOne($sql, [$id]);
        if (!$row) {
            return null;
        }

        return $this->mapRowToEntity($row);
    }

    public function findPendingByRegistrationId(int $registrationId): ?TopicChangeRequest
    {
        $sql = "SELECT * FROM topic_change_requests WHERE registration_id = ? AND status = 'pending' LIMIT 1";
        $row = $this->db->fetchOne($sql, [$registrationId]);
        if (!$row) {
            return null;
        }

        return $this->mapRowToEntity($row);
    }

    public function findByLecturerId(int $lecturerId, string $status = 'pending'): array
    {
        $sql = "SELECT tcr.* 
                FROM topic_change_requests tcr
                JOIN registrations r ON tcr.registration_id = r.id
                WHERE r.lecturer_id = ? AND tcr.status = ?
                ORDER BY tcr.created_at DESC";
        $rows = $this->db->fetchAll($sql, [$lecturerId, $status]);

        $result = [];
        foreach ($rows as $row) {
            $result[] = $this->mapRowToEntity($row);
        }

        return $result;
    }

    public function save(TopicChangeRequest $request): int
    {
        if ($request->getId() === null) {
            $sql = "INSERT INTO topic_change_requests (registration_id, new_title, reason, status, created_at) 
                    VALUES (?, ?, ?, ?, NOW())";
            $this->db->execute($sql, [
                $request->getRegistrationId(),
                $request->getNewTitle(),
                $request->getReason(),
                $request->getStatus(),
            ]);

            return (int)$this->db->getPdo()->lastInsertId();
        }

        $sql = "UPDATE topic_change_requests SET new_title = ?, reason = ?, status = ? WHERE id = ?";
        $this->db->execute($sql, [
            $request->getNewTitle(),
            $request->getReason(),
            $request->getStatus(),
            $request->getId(),
        ]);

        return $request->getId();
    }

    public function updateStatus(int $id, string $status): bool
    {
        $sql = "UPDATE topic_change_requests SET status = ? WHERE id = ?";
        return $this->db->execute($sql, [$status, $id]) > 0;
    }

    public function findHistoryByRegistrationId(int $registrationId): array
    {
        $sql = "SELECT * FROM topic_change_requests WHERE registration_id = ? ORDER BY created_at DESC";
        $rows = $this->db->fetchAll($sql, [$registrationId]);

        $result = [];
        foreach ($rows as $row) {
            $result[] = $this->mapRowToEntity($row);
        }

        return $result;
    }
}
