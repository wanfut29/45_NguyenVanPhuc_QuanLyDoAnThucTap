<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Submission\Domain;

use InvalidArgumentException;

/**
 * PlagiarismStatus — Value Object biểu diễn trạng thái kiểm tra tính liêm chính / đạo văn (Plagiarism & Code Similarity).
 *
 * Khớp schema `submissions.plagiarism_status` và `registrations.plagiarism_status`:
 * - pending: Chờ quét
 * - scanning: Đang quét
 * - completed: Đã hoàn tất quét
 * - passed: Đạt chuẩn liêm chính (tỷ lệ tương đồng < 30%)
 * - failed: Vi phạm ngưỡng liêm chính (tỷ lệ tương đồng >= 30%)
 */
class PlagiarismStatus
{
    public const PENDING   = 'pending';
    public const SCANNING  = 'scanning';
    public const COMPLETED = 'completed';
    public const PASSED    = 'passed';
    public const FAILED    = 'failed';

    private const VALID_STATUSES = [
        self::PENDING,
        self::SCANNING,
        self::COMPLETED,
        self::PASSED,
        self::FAILED,
    ];

    private string $value;

    public function __construct(string $value)
    {
        $normalized = strtolower(trim($value));
        if (!in_array($normalized, self::VALID_STATUSES, true)) {
            throw new InvalidArgumentException("Trạng thái đạo văn không hợp lệ: '{$value}'");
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

    public function isScanning(): bool
    {
        return $this->value === self::SCANNING;
    }

    public function isCompleted(): bool
    {
        return $this->value === self::COMPLETED;
    }

    public function isPassed(): bool
    {
        return $this->value === self::PASSED;
    }

    public function isFailed(): bool
    {
        return $this->value === self::FAILED;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
