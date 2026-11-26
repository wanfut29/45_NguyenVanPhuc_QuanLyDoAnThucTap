<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Domain;

use DomainException;

final class IntroductionLetterPolicy
{
    public static function assertRequestAllowed(?array $active, bool $eligible, ?array $capacity, bool $profileComplete): void
    {
        if ($active !== null) throw new DomainException('Sinh viên đang có một thư giới thiệu hiệu lực. Hãy báo hủy hoặc báo mất trước khi xin thư mới.');
        if (!$eligible) throw new DomainException('Hồ sơ thực tập chưa được chấp nhận hoặc phê duyệt.');
        if ($capacity === null) throw new DomainException('Doanh nghiệp không tồn tại.');
        $maximum = $capacity['maximum'] ?? null;
        if ($maximum !== null && (int)$capacity['issued'] >= (int)$maximum) throw new DomainException('Doanh nghiệp đã đạt hạn mức cấp giấy.');
        if (!$profileComplete) throw new DomainException('Thông tin sinh viên chưa đầy đủ để tạo giấy giới thiệu.');
    }

    public static function assertReason(string $reason): string
    {
        $reason = trim($reason);
        if ($reason === '') throw new DomainException('Lý do thay đổi trạng thái thư không được để trống.');
        return $reason;
    }

    public static function assertNotOnboarded(?array $letter, string $actionLabel = 'thay đổi trạng thái'): void
    {
        if ($letter !== null && ($letter['onboarded_status'] ?? null) === 'onboarded') {
            throw new DomainException("Giấy giới thiệu đã được doanh nghiệp xác nhận tiếp nhận, không thể {$actionLabel}.");
        }
    }
}
