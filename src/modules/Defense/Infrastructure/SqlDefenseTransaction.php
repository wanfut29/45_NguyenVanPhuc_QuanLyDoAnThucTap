<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Defense\Infrastructure;

use SmartThesis\Modules\Defense\Domain\DefenseTransactionInterface;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

/**
 * SqlDefenseTransaction — Hiện thực quản lý giao dịch CSDL và khóa tương tranh cho phân hệ Defense.
 */
class SqlDefenseTransaction implements DefenseTransactionInterface
{
    private DatabaseConnection $db;

    public function __construct(?DatabaseConnection $db = null)
    {
        $this->db = $db ?? DatabaseConnection::getInstance();
    }

    public function begin(): void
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

    public function acquireLock(string $lockName, int $timeoutSeconds = 10): bool
    {
        $stmt = $this->db->query("SELECT GET_LOCK(?, ?)", [$lockName, $timeoutSeconds]);
        $res = $stmt->fetchColumn();
        return $res === 1 || $res === '1';
    }

    public function releaseLock(string $lockName): bool
    {
        $stmt = $this->db->query("SELECT RELEASE_LOCK(?)", [$lockName]);
        $res = $stmt->fetchColumn();
        return $res === 1 || $res === '1';
    }
}
