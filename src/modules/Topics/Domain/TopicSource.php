<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Topics\Domain;

use InvalidArgumentException;
use SmartThesis\Shared\Domain\ValueObject;

/**
 * TopicSource — Value Object biểu diễn nguồn gốc đề xuất đề tài (Giảng viên hoặc Sinh viên).
 */
final class TopicSource extends ValueObject
{
    public const LECTURER = 'lecturer';
    public const STUDENT = 'student';

    private const VALID_SOURCES = [
        self::LECTURER,
        self::STUDENT,
    ];

    private string $value;

    public function __construct(string $value)
    {
        $normalized = strtolower(trim($value));
        if (!in_array($normalized, self::VALID_SOURCES, true)) {
            throw new InvalidArgumentException("Nguồn gốc đề tài không hợp lệ: '{$value}'. Hợp lệ: lecturer, student.");
        }
        $this->value = $normalized;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function isLecturer(): bool
    {
        return $this->value === self::LECTURER;
    }

    public function isStudent(): bool
    {
        return $this->value === self::STUDENT;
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
        return ['source' => $this->value];
    }
}
