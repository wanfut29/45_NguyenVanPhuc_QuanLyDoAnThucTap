<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Domain;

use DateTimeImmutable;
use DomainException;

final class InternshipTransitionPolicy
{
    public const MAX_CHANGE_DAYS = 21;
    public const ALLOWED_REASON_TYPES = [
        'NOT_MATCH_MAJOR',
        'TOXIC_ENVIRONMENT',
        'PERSONAL',
    ];

    public static function normalizeReasonType(string $reasonType): string
    {
        $normalized = strtoupper(trim($reasonType));
        if (!in_array($normalized, self::ALLOWED_REASON_TYPES, true)) {
            throw new DomainException('Loại lý do chuyển doanh nghiệp không nằm trong danh mục cho phép: ' . $reasonType);
        }
        return $normalized;
    }

    public static function assertChangeAllowed(DateTimeImmutable $createdAt, ?DateTimeImmutable $now = null): void
    {
        $now ??= new DateTimeImmutable();
        $days = (int)$createdAt->diff($now)->format('%a');
        if ($createdAt > $now || $days > self::MAX_CHANGE_DAYS) {
            throw new DomainException('Đã quá hạn ' . self::MAX_CHANGE_DAYS . " ngày, không thể đổi công ty (Ngày đã trôi qua: {$days}).");
        }
    }
}
