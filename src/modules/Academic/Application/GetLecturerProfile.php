<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Academic\Application;

use SmartThesis\Modules\Academic\Domain\LecturerProfile;
use SmartThesis\Modules\Academic\Domain\LecturerProfileRepositoryInterface;
use SmartThesis\Shared\Domain\Result;

/**
 * GetLecturerProfile — Use Case: Lấy hồ sơ học hàm, chuyên môn và tình trạng hạn mức của giảng viên.
 */
class GetLecturerProfile
{
    private LecturerProfileRepositoryInterface $repository;

    public function __construct(LecturerProfileRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function execute(int $userId): Result
    {
        $profile = $this->repository->findByUserId($userId);
        if (!$profile) {
            return Result::failure("Không tìm thấy hồ sơ giảng viên với ID: {$userId}");
        }

        $currentStudents = $this->repository->countCurrentSupervisedStudents($userId);
        $maxQuota = $profile->getMaxStudentsQuota();
        $hasAvailable = $profile->hasAvailableQuota($currentStudents);
        $remainingQuota = $profile->getRemainingQuota($currentStudents);
        $usagePercentage = $profile->getUsagePercentage($currentStudents);

        return Result::success([
            'profile'          => $profile,
            'current_students' => $currentStudents,
            'max_quota'        => $maxQuota,
            'has_available'    => $hasAvailable,
            'remaining_quota'  => $remainingQuota,
            'usage_percentage' => $usagePercentage,
        ]);
    }
}
