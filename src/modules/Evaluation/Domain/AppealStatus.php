<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Domain;

use InvalidArgumentException;
use SmartThesis\Shared\Domain\ValueObject;

/**
 * AppealStatus — Value Object biểu diễn trạng thái của đơn phúc khảo điểm số.
 *
 * CSDL (grade_appeals.status):
 * - pending: Đơn mới nộp, đang chờ Trưởng khoa xem xét.
 * - approved: Đơn được Trưởng khoa phê duyệt (cho phép chấm lại / mở khóa).
 * - rejected: Đơn bị Trưởng khoa từ chối (giữ nguyên kết quả).
 */
final class AppealStatus extends ValueObject
{
    public const PENDING = 'pending';
    public const APPROVED = 'approved';
    public const REJECTED = 'rejected';

    private const VALID_STATUSES = [
        self::PENDING,
        self::APPROVED,
        self::REJECTED,
    ];

    private string $value;

    public function __construct(string $value)
    {
        $normalized = strtolower(trim($value));
        if (!in_array($normalized, self::VALID_STATUSES, true)) {
            throw new InvalidArgumentException(
                "Trạng thái phúc khảo không hợp lệ: '{$value}'. Hợp lệ: " . implode(', ', self::VALID_STATUSES) . "."
            );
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

    public function isRejected(): bool
    {
        return $this->value === self::REJECTED;
    }

    public function canTransitionTo(self $target): bool
    {
        if ($this->value === self::PENDING) {
            return $target->isApproved() || $target->isRejected();
        }
        // Terminal states
        return false;
    }

    public function equals(ValueObject $other): bool
    {
        return $other instanceof self && $this->value === $other->value;
    }

    public function toArray(): array
    {
        return ['status' => $this->value];
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
