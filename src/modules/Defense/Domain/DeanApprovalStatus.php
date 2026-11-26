<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Defense\Domain;

/**
 * Trạng thái phê duyệt và Ký số của Trưởng khoa (Dean).
 * Cột CSDL: defenses.dean_approval_status enum('pending','approved','rejected')
 */
enum DeanApprovalStatus: string
{
    case PENDING = 'pending';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';

    public function isPending(): bool
    {
        return $this === self::PENDING;
    }

    public function isApproved(): bool
    {
        return $this === self::APPROVED;
    }

    public function isRejected(): bool
    {
        return $this === self::REJECTED;
    }
}
