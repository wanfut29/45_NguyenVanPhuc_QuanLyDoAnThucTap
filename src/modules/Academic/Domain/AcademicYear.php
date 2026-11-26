<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Academic\Domain;

use InvalidArgumentException;
use SmartThesis\Shared\Domain\ValueObject;

/**
 * AcademicYear — Value Object biểu diễn năm học (ví dụ: 2025-2026).
 */
final class AcademicYear extends ValueObject
{
    private string $value;

    public function __construct(string $value)
    {
        $cleaned = trim($value);
        if ($cleaned === '') {
            throw new InvalidArgumentException("Năm học không được để trống.");
        }

        // Định dạng hợp lệ: YYYY-YYYY (ví dụ: 2025-2026)
        if (!preg_match('/^(\d{4})\s*[-–]\s*(\d{4})$/', $cleaned, $matches)) {
            throw new InvalidArgumentException("Năm học không hợp lệ ('{$cleaned}'). Định dạng yêu cầu: YYYY-YYYY (ví dụ: 2025-2026).");
        }

        $startYear = (int)$matches[1];
        $endYear = (int)$matches[2];
        if ($endYear <= $startYear) {
            throw new InvalidArgumentException("Năm kết thúc ({$endYear}) phải lớn hơn năm bắt đầu ({$startYear}).");
        }

        $this->value = "{$startYear}-{$endYear}";
    }

    public function getValue(): string
    {
        return $this->value;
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
        return ['academic_year' => $this->value];
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
