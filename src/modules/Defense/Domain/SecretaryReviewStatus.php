<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Defense\Domain;

/**
 * Trạng thái duyệt hồ sơ hành chính của Thư ký giáo vụ.
 * Cột CSDL: registrations.secretary_review_status enum('pending','approved','rejected')
 */
enum SecretaryReviewStatus: string
{
    case PENDING = 'pending';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';

    public function isApproved(): bool
    {
        return $this === self::APPROVED;
    }
}
