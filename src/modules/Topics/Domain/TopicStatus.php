<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Topics\Domain;

use InvalidArgumentException;
use SmartThesis\Shared\Domain\ValueObject;

/**
 * TopicStatus — Value Object biểu diễn trạng thái mở/đóng nhận đăng ký của đề tài.
 */
final class TopicStatus extends ValueObject
{
    public const OPEN = 'open';
    public const CLOSED = 'closed';

    private const VALID_STATUSES = [
        self::OPEN,
        self::CLOSED,
    ];

    private string $value;

    public function __construct(string $value)
    {
        $normalized = strtolower(trim($value));
        if (!in_array($normalized, self::VALID_STATUSES, true)) {
            throw new InvalidArgumentException("Trạng thái đề tài không hợp lệ: '{$value}'. Hợp lệ: open, closed.");
        }
        $this->value = $normalized;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function isOpen(): bool
    {
        return $this->value === self::OPEN;
    }

    public function isClosed(): bool
    {
        return $this->value === self::CLOSED;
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
}
