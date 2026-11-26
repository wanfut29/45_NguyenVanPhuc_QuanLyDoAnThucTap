<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Topics\Domain;

use InvalidArgumentException;
use SmartThesis\Shared\Domain\ValueObject;

/**
 * TopicType — Value Object biểu diễn loại đề tài (Đồ án tốt nghiệp hoặc Thực tập tốt nghiệp).
 */
final class TopicType extends ValueObject
{
    public const THESIS = 'thesis';
    public const INTERNSHIP = 'internship';
    public const COURSE_PROJECT = 'course_project';

    private const VALID_TYPES = [
        self::THESIS,
        self::INTERNSHIP,
        self::COURSE_PROJECT,
    ];

    private string $value;

    public function __construct(string $value)
    {
        $normalized = strtolower(trim($value));
        if (!in_array($normalized, self::VALID_TYPES, true)) {
            throw new InvalidArgumentException("Loại đề tài không hợp lệ: '{$value}'. Hợp lệ: thesis, internship, course_project.");
        }
        $this->value = $normalized;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function isThesis(): bool
    {
        return $this->value === self::THESIS;
    }

    public function isInternship(): bool
    {
        return $this->value === self::INTERNSHIP;
    }

    public function isCourseProject(): bool
    {
        return $this->value === self::COURSE_PROJECT;
    }

    public function isGraduationCapstone(): bool
    {
        return in_array($this->value, [self::THESIS, self::INTERNSHIP], true);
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
        return ['type' => $this->value];
    }
}
