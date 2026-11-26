<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Academic\Application;

use SmartThesis\Modules\Academic\Domain\AcademicSettingsRepositoryInterface;
use SmartThesis\Modules\Academic\Domain\LecturerProfile;
use SmartThesis\Modules\Academic\Domain\LecturerProfileRepositoryInterface;
use SmartThesis\Shared\Domain\Result;

/**
 * UpdateLecturerQuota — Use Case: Điều chỉnh hạn mức sinh viên tối đa cho giảng viên (Dành cho Trưởng khoa / Quản trị viên).
 */
class UpdateLecturerQuota
{
    private LecturerProfileRepositoryInterface $repository;
    private ?AcademicSettingsRepositoryInterface $settingsRepository;

    public function __construct(
        LecturerProfileRepositoryInterface $repository,
        ?AcademicSettingsRepositoryInterface $settingsRepository = null
    ) {
        $this->repository = $repository;
        $this->settingsRepository = $settingsRepository;
    }

    public function execute(
        int $lecturerId,
        int $newQuota,
        ?string $track = null,
        ?int $roundId = null,
        bool $enforceRankCap = false,
        bool $persistGlobalColumn = true
    ): Result {
        if ($newQuota < 0) {
            return Result::failure('Hạn mức sinh viên hướng dẫn không được là số âm.');
        }

        if ($newQuota > 50) {
            return Result::failure('Hạn mức sinh viên vượt quá trần tối đa cho phép của Khoa (tối đa 50).');
        }

        $profile = $this->repository->findByUserId($lecturerId);
        if (!$profile) {
            return Result::failure("Không tìm thấy thông tin giảng viên với ID: {$lecturerId}");
        }

        $effectiveTrack = in_array($track, ['thesis', 'internship'], true) ? $track : 'thesis';
        if ($enforceRankCap || $track !== null) {
            $rankCap = LecturerProfile::quotaForRank($profile->getAcademicRank(), $effectiveTrack);
            if ($rankCap !== null && $newQuota > $rankCap) {
                $trackLabel = $effectiveTrack === 'thesis' ? 'Đồ án tốt nghiệp' : 'Thực tập tốt nghiệp';
                return Result::failure(
                    "Chỉ tiêu ({$newQuota}) vượt quá trần quy chế Điều 5 cho học hàm/học vị {$profile->getAcademicRank()} ({$trackLabel}: tối đa {$rankCap} sinh viên)."
                );
            }
        }

        if ($persistGlobalColumn) {
            if ($track === null || $track === 'general') {
                $success = $this->repository->updateQuota($lecturerId, $newQuota);
                if (!$success) {
                    return Result::failure('Không thể cập nhật hạn mức giảng viên vào cơ sở dữ liệu.');
                }
            }
            if ($this->settingsRepository !== null) {
                $trackKey = in_array($track, ['thesis', 'internship'], true) ? $track : 'general';
                $this->settingsRepository->setSetting(
                    "lecturer_quota_global_{$trackKey}_{$lecturerId}",
                    (string)$newQuota
                );
            }
        } elseif ($this->settingsRepository !== null && $roundId !== null && $roundId > 0) {
            $trackKey = in_array($track, ['thesis', 'internship'], true) ? $track : 'general';
            $this->settingsRepository->setSetting(
                "lecturer_quota_r{$roundId}_{$trackKey}_{$lecturerId}",
                (string)$newQuota
            );
        }

        return Result::success([
            'lecturer_id' => $lecturerId,
            'old_quota'   => $profile->getMaxStudentsQuota(),
            'new_quota'   => $newQuota,
            'track'       => $track,
            'round_id'    => $roundId,
            'persisted_global' => $persistGlobalColumn,
        ]);
    }
}
