<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Defense\Domain;

/**
 * Trạng thái phiên bảo vệ đồ án tốt nghiệp.
 * Cột CSDL: defenses.status enum('scheduled','completed','cancelled')
 */
enum DefenseStatus: string
{
    case SCHEDULED = 'scheduled';
    case COMPLETED = 'completed';
    case CANCELLED = 'cancelled';

    public function isScheduled(): bool
    {
        return $this === self::SCHEDULED;
    }

    public function isCompleted(): bool
    {
        return $this === self::COMPLETED;
    }

    public function isCancelled(): bool
    {
        return $this === self::CANCELLED;
    }
}
