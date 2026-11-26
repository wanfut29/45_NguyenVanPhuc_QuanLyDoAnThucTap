<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Defense\Domain;

/**
 * DefenseTransactionInterface — Quản lý ranh giới giao dịch CSDL và cơ chế khóa lập lịch cho phân hệ Defense.
 */
interface DefenseTransactionInterface
{
    public const DEFENSE_SCHEDULE_LOCK = 'smart_thesis_defense_schedule_lock';

    public function begin(): void;

    public function commit(): void;

    public function rollBack(): void;

    public function inTransaction(): bool;

    /**
     * Chiếm khóa điều phối lập lịch độc quyền để chống tương tranh.
     */
    public function acquireLock(string $lockName, int $timeoutSeconds = 10): bool;

    /**
     * Giải phóng khóa điều phối lập lịch độc quyền.
     */
    public function releaseLock(string $lockName): bool;
}
