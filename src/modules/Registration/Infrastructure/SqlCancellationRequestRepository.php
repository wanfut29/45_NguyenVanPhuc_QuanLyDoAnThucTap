<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Infrastructure;

use DateTimeImmutable;
use SmartThesis\Modules\Registration\Domain\CancellationRequest;
use SmartThesis\Modules\Registration\Domain\CancellationRequestRepositoryInterface;
use SmartThesis\Modules\Registration\Domain\CancellationRequestStatus;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

/**
 * SqlCancellationRequestRepository — Triển khai CancellationRequestRepositoryInterface trên bảng `cancel_requests`.
 */
class SqlCancellationRequestRepository implements CancellationRequestRepositoryInterface
{
    private DatabaseConnection $db;

    public function __construct(?DatabaseConnection $db = null)
    {
        $this->db = $db ?? DatabaseConnection::getInstance();
    }

    private function mapRowToCancellationRequest(array $row): CancellationRequest
    {
        $createdAt = !empty($row['created_at']) ? new DateTimeImmutable((string)$row['created_at']) : null;

        return new CancellationRequest(
            (int)$row['id'],
            (int)$row['registration_id'],
            (string)$row['reason'],
            new CancellationRequestStatus((string)$row['status']),
            $createdAt
        );
    }

    public function findById(int $id): ?CancellationRequest
    {
        $sql = "SELECT * FROM cancel_requests WHERE id = ?";
        $row = $this->db->fetchOne($sql, [$id]);
        if (!$row) {
            return null;
        }

        return $this->mapRowToCancellationRequest($row);
    }

    public function findPendingByRegistrationId(int $registrationId): ?CancellationRequest
    {
        $sql = "SELECT * FROM cancel_requests WHERE registration_id = ? AND status = 'pending' LIMIT 1";
        $row = $this->db->fetchOne($sql, [$registrationId]);
        if (!$row) {
            return null;
        }

        return $this->mapRowToCancellationRequest($row);
    }

    public function findAllPending(): array
    {
        $sql = "SELECT * FROM cancel_requests WHERE status = 'pending' ORDER BY created_at DESC";
        $rows = $this->db->fetchAll($sql);

        return array_map([$this, 'mapRowToCancellationRequest'], $rows);
    }

    public function save(CancellationRequest $request): int
    {
        if ($request->getId() === null) {
            $sql = "INSERT INTO cancel_requests (registration_id, reason, status, created_at) 
                    VALUES (?, ?, ?, NOW())";

            $this->db->execute($sql, [
                $request->getRegistrationId(),
                $request->getReason(),
                $request->getStatus()->getValue(),
            ]);

            $newId = (int)$this->db->getPdo()->lastInsertId();
            $request->setId($newId);
            return $newId;
        }

        $sql = "UPDATE cancel_requests 
                SET registration_id = ?, 
                    reason = ?, 
                    status = ? 
                WHERE id = ?";

        $this->db->execute($sql, [
            $request->getRegistrationId(),
            $request->getReason(),
            $request->getStatus()->getValue(),
            $request->getId(),
        ]);

        return $request->getId();
    }
}
