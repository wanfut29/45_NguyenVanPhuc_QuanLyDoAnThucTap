<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Domain;

use InvalidArgumentException;
use SmartThesis\Shared\Domain\ValueObject;

/**
 * PostDefenseStatus — Value Object biểu diễn trạng thái chỉnh sửa khóa luận hậu bảo vệ.
 *
 * CSDL (registrations.post_defense_status):
 * - not_required: Hội đồng không yêu cầu chỉnh sửa, hoặc đề tài chưa đến giai đoạn này.
 * - pending: Hội đồng yêu cầu chỉnh sửa, sinh viên đang thực hiện chỉnh sửa khóa luận.
 * - submitted: Sinh viên đã nộp bản báo cáo/khóa luận đã chỉnh sửa theo góp ý của hội đồng.
 * - verified: Giáo vụ / Thư ký đã thẩm định bản chỉnh sửa đạt yêu cầu -> Đủ điều kiện hoàn tất (INV-EVA-05).
 */
final class PostDefenseStatus extends ValueObject
{
    public const NOT_REQUIRED = 'not_required';
    public const PENDING = 'pending';
    public const SUBMITTED = 'submitted';
    public const VERIFIED = 'verified';

    private const VALID_STATUSES = [
        self::NOT_REQUIRED,
        self::PENDING,
        self::SUBMITTED,
        self::VERIFIED,
    ];

    private string $value;

    public function __construct(string $value)
    {
        $normalized = strtolower(trim($value));
        if (!in_array($normalized, self::VALID_STATUSES, true)) {
            throw new InvalidArgumentException(
                "Trạng thái hậu bảo vệ không hợp lệ: '{$value}'. Hợp lệ: " . implode(', ', self::VALID_STATUSES) . "."
            );
        }
        $this->value = $normalized;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function isNotRequired(): bool
    {
        return $this->value === self::NOT_REQUIRED;
    }

    public function isPending(): bool
    {
        return $this->value === self::PENDING;
    }

    public function isSubmitted(): bool
    {
        return $this->value === self::SUBMITTED;
    }

    public function isVerified(): bool
    {
        return $this->value === self::VERIFIED;
    }

    public function canTransitionTo(self $target): bool
    {
        if ($this->value === self::NOT_REQUIRED) {
            return $target->isPending() || $target->isSubmitted() || $target->isVerified();
        }
        if ($this->value === self::PENDING) {
            return $target->isSubmitted() || $target->isNotRequired();
        }
        if ($this->value === self::SUBMITTED) {
            return $target->isVerified() || $target->isPending();
        }
        if ($this->value === self::VERIFIED) {
            return $target->isSubmitted(); // Admin có thể toggle trở lại submitted nếu cần yêu cầu nộp lại
        }
        return false;
    }

    public function equals(ValueObject $other): bool
    {
        return $other instanceof self && $this->value === $other->value;
    }

    public function toArray(): array
    {
        return ['post_defense_status' => $this->value];
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
