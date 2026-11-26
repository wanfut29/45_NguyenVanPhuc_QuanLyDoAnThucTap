<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Academic\Application;

use SmartThesis\Modules\Academic\Domain\AcademicSettingsRepositoryInterface;
use SmartThesis\Modules\Academic\Domain\StudentProfileRepositoryInterface;
use SmartThesis\Shared\Domain\Result;

/**
 * CheckStudentEligibility — Use Case: Thẩm định điều kiện nhận đồ án tốt nghiệp của sinh viên.
 *
 * Áp dụng ngưỡng GPA và rèn luyện Điều 3 của dự thảo 339 đã được dự án thông qua.
 */
class CheckStudentEligibility
{
    private const MIN_THESIS_GPA = 2.8;
    private const GOOD_CONDUCT_MIN = 80;

    private StudentProfileRepositoryInterface $studentRepository;
    private AcademicSettingsRepositoryInterface $settingsRepository;

    public function __construct(
        StudentProfileRepositoryInterface $studentRepository,
        AcademicSettingsRepositoryInterface $settingsRepository
    ) {
        $this->studentRepository = $studentRepository;
        $this->settingsRepository = $settingsRepository;
    }

    public function execute(int $userId): Result
    {
        $profile = $this->studentRepository->findByUserId($userId);
        if (!$profile) {
            return Result::failure("Không tìm thấy hồ sơ học vụ cho người dùng ID: {$userId}");
        }

        $settings = $this->settingsRepository->getSettings();
        $minGpa = max(self::MIN_THESIS_GPA, $settings->getThesisMinGpa());
        $minCredits = $settings->getThesisMinCredits();

        $gpaOk = $profile->getGpa() >= $minGpa;
        $creditsOk = $profile->getCreditsAccumulated() >= $minCredits;

        $conduct = $profile->getConductPoints();
        $conductOk = $conduct >= self::GOOD_CONDUCT_MIN && $conduct <= 100;

        if ($gpaOk && $creditsOk && $conductOk) {
            if (!$profile->isThesisEligibleFlag()) {
                $this->studentRepository->updateThesisEligibility($userId, true);
            }
            return Result::success([
                'eligible' => true,
                'reason'   => "Đạt yêu cầu GPA, tín chỉ và rèn luyện từ loại Tốt.",
                'profile'  => $profile,
            ]);
        }

        if ($this->studentRepository->hasApprovedException($userId)) {
            if (!$profile->isThesisEligibleFlag()) {
                $this->studentRepository->updateThesisEligibility($userId, true);
            }
            return Result::success([
                'eligible'     => true,
                'reason'       => "Đủ điều kiện làm đồ án theo quyết định đặc cách học vụ đã được Khoa phê duyệt.",
                'profile'      => $profile,
                'is_exception' => true,
            ]);
        }

        if ($profile->isThesisEligibleFlag()) {
            $this->studentRepository->updateThesisEligibility($userId, false);
        }

        $reasons = [];
        if (!$gpaOk) {
            $reasons[] = "GPA chưa đạt ({$profile->getGpa()} < {$minGpa})";
        }
        if (!$conductOk) {
            $reasons[] = "Điểm rèn luyện chưa đạt loại Tốt hoặc không hợp lệ ({$conduct})";
        }
        if (!$creditsOk) {
            $reasons[] = "Số tín chỉ tích lũy chưa đủ ({$profile->getCreditsAccumulated()} < {$minCredits})";
        }

        return Result::success([
            'eligible' => false,
            'reason'   => 'Không đủ điều kiện: ' . implode(', ', $reasons),
            'profile'  => $profile,
        ]);
    }
}
