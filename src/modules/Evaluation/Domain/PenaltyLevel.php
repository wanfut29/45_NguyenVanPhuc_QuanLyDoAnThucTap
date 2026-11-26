<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Domain;

use InvalidArgumentException;
use SmartThesis\Shared\Domain\ValueObject;

/**
 * PenaltyLevel — Value Object biểu diễn mức độ chế tài vi phạm học thuật (INV-EVA-02).
 *
 * CSDL (registrations.penalty_level):
 * - 0: Không có vi phạm (None).
 * - 1: Nhắc nhở (Reminder - không trừ điểm).
 * - 2: Khấu trừ 25% điểm tổng kết (FinalScore * 0.75).
 * - 3: Khấu trừ 50% điểm tổng kết (FinalScore * 0.50).
 */
final class PenaltyLevel extends ValueObject
{
    public const NONE = 0;
    public const REMINDER = 1;
    public const DEDUCT_25 = 2;
    public const DEDUCT_50 = 3;

    private const VALID_LEVELS = [
        self::NONE,
        self::REMINDER,
        self::DEDUCT_25,
        self::DEDUCT_50,
    ];

    private int $value;

    public function __construct(int $value)
    {
        if (!in_array($value, self::VALID_LEVELS, true)) {
            throw new InvalidArgumentException(
                "Mức độ chế tài không hợp lệ: '{$value}'. Hợp lệ: 0, 1, 2, 3."
            );
        }
        $this->value = $value;
    }

    public static function none(): self
    {
        return new self(self::NONE);
    }

    public static function reminder(): self
    {
        return new self(self::REMINDER);
    }

    public static function deduct25(): self
    {
        return new self(self::DEDUCT_25);
    }

    public static function deduct50(): self
    {
        return new self(self::DEDUCT_50);
    }

    public function getValue(): int
    {
        return $this->value;
    }

    public function isNone(): bool
    {
        return $this->value === self::NONE;
    }

    public function isReminder(): bool
    {
        return $this->value === self::REMINDER;
    }

    public function isDeduct25(): bool
    {
        return $this->value === self::DEDUCT_25;
    }

    public function isDeduct50(): bool
    {
        return $this->value >= self::DEDUCT_50;
    }

    /**
     * Khấu trừ điểm tổng kết theo mức chế tài (INV-EVA-02).
     */
    public function applyPenalty(float $rawScore): float
    {
        if ($this->value === self::DEDUCT_25) {
            return round($rawScore * 0.75, 1);
        }
        if ($this->value >= self::DEDUCT_50) {
            return round($rawScore * 0.50, 1);
        }
        return round($rawScore, 1);
    }

    public function equals(ValueObject $other): bool
    {
        return $other instanceof self && $this->value === $other->value;
    }

    public function toArray(): array
    {
        return ['penalty_level' => $this->value];
    }

    public function __toString(): string
    {
        return (string)$this->value;
    }
}
