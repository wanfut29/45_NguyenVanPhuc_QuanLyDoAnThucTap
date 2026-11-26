<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Defense\Domain;

/**
 * Trạng thái thẩm định bản mềm đồ án tốt nghiệp của giáo vụ.
 * Cột CSDL: registrations.final_soft_copy_status enum('pending','submitted','verified')
 */
enum AdministrativeSoftCopyStatus: string
{
    case PENDING = 'pending';
    case SUBMITTED = 'submitted';
    case VERIFIED = 'verified';

    public function isVerified(): bool
    {
        return $this === self::VERIFIED;
    }
}
