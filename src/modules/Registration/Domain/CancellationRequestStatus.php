<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Domain;

use InvalidArgumentException;
use SmartThesis\Shared\Domain\ValueObject;

/**
 * CancellationRequestStatus — Value Object biểu diễn trạng thái của yêu cầu xin rút/hủy đề tài.
 *
 * Khớp 100% với schema MySQL enum('pending','approved','rejected') của bảng `cancel_requests`.
 */
final class CancellationRequestStatus extends ValueObject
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
                "Trạng thái yêu cầu hủy không hợp lệ: '{$value}'. Hợp lệ: " . implode(', ', self::VALID_STATUSES) . "."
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

    public function canTransitionTo(self $newStatus): bool
    {
        if ($this->value === self::PENDING) {
            return in_array($newStatus->getValue(), [self::APPROVED, self::REJECTED], true);
        }

        return false;
    }

    public function equals(ValueObject $other): bool
    {
        if (!$other instanceof self) {
            return false;
        }
        return $this->value === $other->value;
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
