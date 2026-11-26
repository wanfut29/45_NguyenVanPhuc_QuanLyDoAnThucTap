<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Submission\Domain;

use InvalidArgumentException;

/**
 * WeeklyReportStatus — Value Object biểu diễn trạng thái của Báo cáo tiến độ tuần (Weekly Report / Logbook).
 *
 * Khớp enum schema `weekly_reports`:
 * - pending: Chờ giảng viên nhận xét và duyệt
 * - approved: Đã được giảng viên duyệt
 * - revision_required: Giảng viên yêu cầu bổ sung/chỉnh sửa
 */
class WeeklyReportStatus
{
    public const PENDING           = 'pending';
    public const APPROVED          = 'approved';
    public const REVISION_REQUIRED = 'revision_required';

    private const VALID_STATUSES = [
        self::PENDING,
        self::APPROVED,
        self::REVISION_REQUIRED,
    ];

    private string $value;

    public function __construct(string $value)
    {
        $normalized = strtolower(trim($value));
        if (!in_array($normalized, self::VALID_STATUSES, true)) {
            throw new InvalidArgumentException("Trạng thái báo cáo tuần không hợp lệ: '{$value}'");
        }
        $this->value = $normalized;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function isPending(): bool
    {
        return $this->value === self::PENDING;
    }

    public function isApproved(): bool
    {
        return $this->value === self::APPROVED;
    }

    public function isRevisionRequired(): bool
    {
        return $this->value === self::REVISION_REQUIRED;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
