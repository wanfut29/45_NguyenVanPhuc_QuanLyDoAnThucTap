<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Domain;

use InvalidArgumentException;
use SmartThesis\Shared\Domain\ValueObject;

/**
 * GradingStatus — Value Object biểu diễn trạng thái của bảng điểm đồ án / khóa luận.
 *
 * Các trạng thái hợp lệ trong CSDL (registrations.grading_status):
 * - pending: Đang trong quá trình nhập điểm hoặc chờ hoàn thiện.
 * - finalized: Bảng điểm đã được ký chốt chính thức, không thể sửa đổi (INV-EVA-04).
 * - flagged: Phát hiện chênh lệch điểm bất thường > 2.0 cần hội đồng hội ý / xem xét (INV-EVA-03).
 */
final class GradingStatus extends ValueObject
{
    public const PENDING = 'pending';
    public const FINALIZED = 'finalized';
    public const FLAGGED = 'flagged';

    private const VALID_STATUSES = [
        self::PENDING,
        self::FINALIZED,
        self::FLAGGED,
    ];

    private string $value;

    public function __construct(string $value)
    {
        $normalized = strtolower(trim($value));
        if (!in_array($normalized, self::VALID_STATUSES, true)) {
            throw new InvalidArgumentException(
                "Trạng thái chấm điểm không hợp lệ: '{$value}'. Hợp lệ: " . implode(', ', self::VALID_STATUSES) . "."
            );
        }
        $this->value = $normalized;
    }

    public static function draft(): self
    {
        return new self(self::PENDING);
    }

    public static function pending(): self
    {
        return new self(self::PENDING);
    }

    public static function finalized(): self
    {
        return new self(self::FINALIZED);
    }

    public static function flagged(): self
    {
        return new self(self::FLAGGED);
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function isPending(): bool
    {
        return $this->value === self::PENDING;
    }

    public function isFinalized(): bool
    {
        return $this->value === self::FINALIZED;
    }

    public function isFlagged(): bool
    {
        return $this->value === self::FLAGGED;
    }

    public function equals(ValueObject $other): bool
    {
        return $other instanceof self && $this->value === $other->value;
    }

    public function toArray(): array
    {
        return ['grading_status' => $this->value];
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
