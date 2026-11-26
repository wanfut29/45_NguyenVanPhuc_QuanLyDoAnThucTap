<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Domain;

use InvalidArgumentException;
use SmartThesis\Shared\Domain\ValueObject;

/**
 * RegistrationStatus — Value Object biểu diễn trạng thái của bản đăng ký đề tài.
 *
 * Trạng thái hợp lệ theo lược đồ học vụ:
 * - pending: Chờ duyệt (khi sinh viên nộp đơn hoặc đề xuất)
 * - approved: Đã được phê duyệt (bởi giảng viên hoặc phân bổ tự động)
 * - in_progress: Đang thực tập / thực hiện sau khi doanh nghiệp xác nhận tiếp nhận qua QR
 * - rejected: Bị từ chối (bởi giảng viên hoặc do triệt tiêu khi đơn khác trúng tuyển)
 * - cancelled: Đã hủy (khi sinh viên rút đơn được duyệt hoặc giảng viên dừng hướng dẫn)
 * - completed: Đã hoàn tất học vụ
 */
final class RegistrationStatus extends ValueObject
{
    public const PENDING = 'pending';
    public const APPROVED = 'approved';
    public const IN_PROGRESS = 'in_progress';
    public const REJECTED = 'rejected';
    public const CANCELLED = 'cancelled';
    public const COMPLETED = 'completed';

    private const VALID_STATUSES = [
        self::PENDING,
        self::APPROVED,
        self::IN_PROGRESS,
        self::REJECTED,
        self::CANCELLED,
        self::COMPLETED,
    ];

    private string $value;

    public function __construct(string $value)
    {
        $normalized = strtolower(trim($value));
        if (!in_array($normalized, self::VALID_STATUSES, true)) {
            throw new InvalidArgumentException(
                "Trạng thái đăng ký không hợp lệ: '{$value}'. Hợp lệ: " . implode(', ', self::VALID_STATUSES) . "."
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

    public function isInProgress(): bool
    {
        return $this->value === self::IN_PROGRESS;
    }

    public function isRejected(): bool
    {
        return $this->value === self::REJECTED;
    }

    public function isCancelled(): bool
    {
        return $this->value === self::CANCELLED;
    }

    public function isCompleted(): bool
    {
        return $this->value === self::COMPLETED;
    }

    /**
     * Kiểm tra tính hợp lệ của việc chuyển đổi trạng thái trong Domain.
     *
     * Quy tắc chuyển dịch:
     * - pending     -> approved, rejected
     * - approved    -> in_progress, cancelled, completed
     * - in_progress -> cancelled, completed
     * - rejected    -> (Terminal - không thể chuyển)
     * - cancelled   -> (Terminal - không thể chuyển)
     * - completed   -> (Terminal - không thể chuyển)
     */
    public function canTransitionTo(self $newStatus): bool
    {
        if ($this->value === self::PENDING) {
            return in_array($newStatus->getValue(), [self::APPROVED, self::REJECTED], true);
        }

        if ($this->value === self::APPROVED) {
            return in_array($newStatus->getValue(), [self::IN_PROGRESS, self::CANCELLED, self::COMPLETED], true);
        }

        if ($this->value === self::IN_PROGRESS) {
            return in_array($newStatus->getValue(), [self::CANCELLED, self::COMPLETED], true);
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
