<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Academic\Domain;

use InvalidArgumentException;
use SmartThesis\Shared\Domain\ValueObject;

/**
 * Semester — Value Object biểu diễn học kỳ trong năm học (HK1, HK2, HK3/Hè).
 */
final class Semester extends ValueObject
{
    private string $value;

    public function __construct(string $value)
    {
        $cleaned = trim($value);
        if ($cleaned === '') {
            throw new InvalidArgumentException("Tên học kỳ không được để trống.");
        }

        // Chấp nhận các định dạng chuẩn: HK1, HK2, HK3, HK_HE, 1, 2, 3, Học kỳ 1, 2, 3, Hè
        if (!preg_match('/^(HK[1-3]|HK_HE|[1-3]|Học kỳ [1-3]|Hè|HE)$/iu', $cleaned)) {
            throw new InvalidArgumentException("Học kỳ không hợp lệ ('{$cleaned}'). Chấp nhận: HK1, HK2, HK3, HK_HE.");
        }

        $this->value = strtoupper($cleaned);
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
        return strcasecmp($this->value, $other->value) === 0;
    }

    public function toArray(): array
    {
        return ['semester' => $this->value];
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
