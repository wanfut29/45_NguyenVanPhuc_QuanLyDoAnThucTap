<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Academic\Application;

use DateTimeImmutable;
use SmartThesis\Modules\Academic\Domain\AcademicRound;
use SmartThesis\Modules\Academic\Domain\AcademicRoundRepositoryInterface;
use SmartThesis\Modules\Academic\Domain\AcademicSettingsRepositoryInterface;
use SmartThesis\Modules\Academic\Domain\AcademicYear;
use SmartThesis\Modules\Academic\Domain\Semester;
use SmartThesis\Shared\Domain\Result;

/**
 * ManageAcademicRound — Use Case: Khởi tạo, cập nhật, kích hoạt mở/đóng đợt đăng ký đồ án.
 */
class ManageAcademicRound
{
    private AcademicRoundRepositoryInterface $roundRepository;
    private AcademicSettingsRepositoryInterface $settingsRepository;

    public function __construct(
        AcademicRoundRepositoryInterface $roundRepository,
        AcademicSettingsRepositoryInterface $settingsRepository
    ) {
        $this->roundRepository = $roundRepository;
        $this->settingsRepository = $settingsRepository;
    }

    /**
     * Lưu (tạo mới hoặc cập nhật) đợt đăng ký.
     */
    public function saveRound(
        ?int $id,
        string $semester,
        string $academicYear,
        string $startDate,
        string $endDate,
        string $status = 'open',
        ?string $researchDirections = null,
        ?string $quotas = null,
        ?string $supervisors = null,
        ?string $supplementalInfo = null,
        bool $syncDeadlines = true
    ): Result {
        try {
            $semesterVo = new Semester($semester);
            $academicYearVo = new AcademicYear($academicYear);
            $startDateDt = new DateTimeImmutable($startDate);
            $endDateDt = new DateTimeImmutable($endDate);

            if ($endDateDt <= $startDateDt) {
                return Result::failure('Thời hạn kết thúc đợt đăng ký phải sau thời điểm bắt đầu.');
            }

            $round = new AcademicRound(
                $id,
                $semesterVo,
                $academicYearVo,
                $startDateDt,
                $endDateDt,
                $status,
                $researchDirections,
                $quotas,
                $supervisors,
                $supplementalInfo
            );

            $savedId = $this->roundRepository->save($round);

            // Đồng bộ hạn nộp đồ án và thực tập vào system_settings (+14 ngày sau hạn đăng ký)
            if ($syncDeadlines) {
                $calculatedDeadline = date('Y-m-d 23:59:59', strtotime($endDate . ' + 14 days'));
                $this->settingsRepository->setSetting('deadline_thesis', $calculatedDeadline);
                $this->settingsRepository->setSetting('deadline_internship', $calculatedDeadline);
            }

            return Result::success([
                'id'    => $savedId,
                'round' => $this->roundRepository->findById($savedId),
            ]);
        } catch (\Throwable $e) {
            return Result::failure('Lỗi khi lưu đợt đăng ký: ' . $e->getMessage());
        }
    }

    /**
     * Đóng đợt đăng ký.
     */
    public function closeRound(int $id): Result
    {
        $round = $this->roundRepository->findById($id);
        if (!$round) {
            return Result::failure('Không tìm thấy đợt đăng ký với ID: ' . $id);
        }

        $success = $this->roundRepository->close($id);
        return $success ? Result::success(true) : Result::failure('Không thể đóng đợt đăng ký.');
    }

    /**
     * Mở đợt đăng ký.
     */
    public function openRound(int $id): Result
    {
        $round = $this->roundRepository->findById($id);
        if (!$round) {
            return Result::failure('Không tìm thấy đợt đăng ký với ID: ' . $id);
        }

        $success = $this->roundRepository->open($id);
        return $success ? Result::success(true) : Result::failure('Không thể mở đợt đăng ký.');
    }

    /**
     * Xóa đợt đăng ký (hoặc đóng đợt nếu đã có sinh viên đăng ký để bảo toàn lịch sử).
     */
    public function deleteRound(int $id): Result
    {
        $round = $this->roundRepository->findById($id);
        if (!$round) {
            return Result::failure('Không tìm thấy đợt đăng ký với ID: ' . $id);
        }

        $regCount = method_exists($this->roundRepository, 'countRegistrationsByRound')
            ? $this->roundRepository->countRegistrationsByRound($id)
            : $this->roundRepository->countRegistrationsBetween(
                $round->getStartDate(),
                $round->getEndDate()
            );

        if ($regCount > 0) {
            // Bảo tồn lịch sử học thuật: đóng đợt thay vì xóa vật lý
            $this->roundRepository->close($id);
            return Result::success(['action' => 'closed', 'message' => 'Đợt đăng ký đã phát sinh dữ liệu đăng ký; hệ thống đã tự động đóng đợt để bảo toàn lịch sử học thuật.']);
        }

        $success = $this->roundRepository->delete($id);
        if (!$success) {
            $this->roundRepository->close($id);
            return Result::success(['action' => 'closed', 'message' => 'Đợt đăng ký đang có dữ liệu liên kết; hệ thống đã tự động đóng đợt thay vì xóa vật lý.']);
        }
        return Result::success(['action' => 'deleted']);
    }
}
