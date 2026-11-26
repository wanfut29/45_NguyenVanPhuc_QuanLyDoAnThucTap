<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Submission\Domain;

use InvalidArgumentException;

/**
 * FinalSubmissionStatus — Value Object biểu diễn trạng thái của Sản phẩm Đồ án tốt nghiệp cuối kỳ (Final Submission).
 *
 * Khớp enum schema `submissions.status`:
 * - pending: Chờ giảng viên hướng dẫn đánh giá
 * - approved: Đã được giảng viên hướng dẫn chấp thuận
 * - rejected: Bị từ chối, yêu cầu nộp lại
 */
class FinalSubmissionStatus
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
            throw new InvalidArgumentException("Trạng thái nộp đồ án cuối kỳ không hợp lệ: '{$value}'");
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

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
