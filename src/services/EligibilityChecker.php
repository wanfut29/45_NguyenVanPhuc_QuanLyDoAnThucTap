<?php

declare(strict_types=1);

namespace App\Services;

/**
 * EligibilityChecker
 * 
 * Kiểm tra điều kiện tiên quyết của sinh viên dựa trên Quyết định 339/QĐ-ĐHKTCN (Điều 3).
 */
class EligibilityChecker
{
    // Ngưỡng điểm GPA (Điều 3)
    public const GPA_THESIS_MIN = 2.8;
    public const GPA_INTERN_MIN = 2.2;

    // Ngưỡng điểm rèn luyện (Điều 3)
    public const CONDUCT_GOOD = 80; // Tốt
    public const CONDUCT_FAIR = 65; // Khá

    public const TYPE_THESIS = 'thesis';
    public const TYPE_INTERN = 'internship';
    public const TYPE_NONE   = 'none';

    /**
     * Xác định loại hình đồ án sinh viên được phép đăng ký (Phân luồng)
     * 
     * @param float $gpa Điểm trung bình tích lũy
     * @param int $conductPoints Điểm rèn luyện
     * @return string Loại hình được phép
     */
    public function checkRegistrationType(float $gpa, int $conductPoints): string
    {
        // 1. Kiểm tra điều kiện làm Khóa luận/Đồ án tốt nghiệp (ĐATN)
        if ($gpa >= self::GPA_THESIS_MIN && $conductPoints >= self::CONDUCT_GOOD) {
            return self::TYPE_THESIS;
        }

        // 2. Kiểm tra điều kiện làm Thực tập tốt nghiệp (TTTN)
        if ($gpa >= self::GPA_INTERN_MIN && $conductPoints >= self::CONDUCT_FAIR) {
            return self::TYPE_INTERN;
        }

        // 3. Không đủ điều kiện
        return self::TYPE_NONE;
    }

    /**
     * Kiểm tra xem sinh viên có đủ điều kiện đăng ký một loại cụ thể không
     */
    public function isEligible(float $gpa, int $conductPoints, string $requestedType): bool
    {
        $allowedType = $this->checkRegistrationType($gpa, $conductPoints);
        
        if ($requestedType === self::TYPE_THESIS) {
            return $allowedType === self::TYPE_THESIS;
        }

        if ($requestedType === self::TYPE_INTERN) {
            return ($allowedType === self::TYPE_THESIS || $allowedType === self::TYPE_INTERN);
        }

        return false;
    }
}
