<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Submission\Domain;

use InvalidArgumentException;

/**
 * OutlineStatus — Value Object biểu diễn trạng thái vòng đời của Đề cương (Proposal/Outline).
 *
 * Các trạng thái hợp lệ (khớp schema thực tế):
 * - none: Chưa nộp đề cương
 * - pending: Đang chờ xử lý
 * - submitted: Đã nộp đề cương, chờ giảng viên/khoa phê duyệt
 * - approved: Đã được phê duyệt chính thức
 * - rejected: Bị từ chối, yêu cầu nộp lại
 */
class OutlineStatus
{
    public const NONE      = 'none';
    public const PENDING   = 'pending';
    public const SUBMITTED = 'submitted';
    public const APPROVED  = 'approved';
    public const REJECTED  = 'rejected';

    private const VALID_STATUSES = [
        self::NONE,
        self::PENDING,
        self::SUBMITTED,
        self::APPROVED,
        self::REJECTED,
    ];

    private string $value;

    public function __construct(string $value)
    {
        $normalized = strtolower(trim($value));
        if (!in_array($normalized, self::VALID_STATUSES, true)) {
            throw new InvalidArgumentException("Trạng thái đề cương không hợp lệ: '{$value}'");
        }
        $this->value = $normalized;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function isNone(): bool
    {
        return $this->value === self::NONE;
    }

    public function isPending(): bool
    {
        return $this->value === self::PENDING;
    }

    public function isSubmitted(): bool
    {
        return $this->value === self::SUBMITTED;
    }

    public function isApproved(): bool
    {
        return $this->value === self::APPROVED;
    }

    public function isRejected(): bool
    {
        return $this->value === self::REJECTED;
    }

    public function canSubmit(): bool
    {
        return in_array($this->value, [self::NONE, self::PENDING, self::REJECTED], true);
    }

    public function canApprove(): bool
    {
        return in_array($this->value, [self::SUBMITTED, self::PENDING], true);
    }

    public function canReject(): bool
    {
        return in_array($this->value, [self::SUBMITTED, self::PENDING], true);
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
