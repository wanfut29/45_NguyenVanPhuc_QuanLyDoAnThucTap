<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Submission\Application;

use Exception;
use SmartThesis\Modules\Submission\Domain\RegistrationGatewayInterface;
use SmartThesis\Modules\Submission\Domain\WeeklyReportRepositoryInterface;
use SmartThesis\Modules\Submission\Domain\WeeklyReportStatus;
use SmartThesis\Shared\Domain\Result;

/**
 * ReviewWeeklyReport — Use Case: Giảng viên hướng dẫn đánh giá và nhận xét báo cáo tiến độ tuần.
 *
 * TUÂN THỦ CÁC BẤT BIẾN NGHIỆP VỤ:
 * - IDOR Protection: Chỉ giảng viên hướng dẫn của đề tài mới được quyền đánh giá báo cáo.
 * - Trạng thái đánh giá hợp lệ: 'approved' hoặc 'revision_required'.
 */
class ReviewWeeklyReport
{
    private WeeklyReportRepositoryInterface $reportRepo;

    public function __construct(
        WeeklyReportRepositoryInterface $reportRepo,
        private readonly RegistrationGatewayInterface $registrationGateway
    ) {
        $this->reportRepo = $reportRepo;
    }

    /**
     * @param int         $reportId         ID của bản ghi báo cáo tuần
     * @param int         $actorLecturerId  ID của giảng viên hướng dẫn (Tác nhân)
     * @param string      $status           Trạng thái đánh giá: 'approved' hoặc 'revision_required'
     * @param string|null $comment          Nhận xét / phản hồi của giảng viên
     */
    public function execute(
        int $reportId,
        int $actorLecturerId,
        string $status,
        ?string $comment = null
    ): Result {
        if ($reportId <= 0 || $actorLecturerId <= 0) {
            return Result::failure("Mã báo cáo hoặc mã giảng viên không hợp lệ.");
        }

        $normalizedStatus = strtolower(trim($status));
        if (!in_array($normalizedStatus, [WeeklyReportStatus::APPROVED, WeeklyReportStatus::REVISION_REQUIRED], true)) {
            return Result::failure("Trạng thái đánh giá không hợp lệ. Chỉ chấp nhận 'approved' hoặc 'revision_required'.");
        }

        // 1. Tra cứu báo cáo tuần
        $report = $this->reportRepo->findById($reportId);
        if (!$report) {
            return Result::failure("Không tìm thấy báo cáo tiến độ tuần.");
        }

        // 2. Tra cứu hồ sơ đăng ký tương ứng để kiểm tra quyền sở hữu (IDOR Protection)
        $registration = $this->registrationGateway->getRegistrationById($report->getRegistrationId());
        if (!$registration) {
            return Result::failure("Không tìm thấy hồ sơ đăng ký đề tài tương ứng.");
        }

        if ($registration->getLecturerId() !== $actorLecturerId) {
            return Result::failure("Hành vi bị từ chối: Bạn không có thẩm quyền đánh giá báo cáo tuần này (IDOR Protection).");
        }
        if (!$registration->isEligibleForActiveSubmissionWork()) {
            return Result::failure("Hồ sơ đăng ký không ở trạng thái hoạt động cho phép đánh giá báo cáo tuần.");
        }
        if ($registration->isFinalized()) {
            return Result::failure("Hồ sơ đã hoàn tất hoặc chốt điểm; không thể cập nhật đánh giá báo cáo tuần.");
        }

        // 3. Cập nhật trạng thái và nhận xét
        try {
            $report->review($normalizedStatus, $comment);
            $this->reportRepo->reviewReport($reportId, $normalizedStatus, $comment);
        } catch (\Throwable $e) {
            return Result::failure("Lỗi CSDL khi đánh giá báo cáo: " . $e->getMessage());
        }

        if (class_exists('\AuditService')) {
            try {
                \AuditService::log(
                    'REVIEW_WEEKLY_REPORT',
                    'weekly_report',
                    $reportId,
                    null,
                    [
                        'registration_id' => $report->getRegistrationId(),
                        'week_number'     => $report->getWeekNumber(),
                        'status'          => $normalizedStatus,
                        'comment'         => $comment,
                    ],
                    $actorLecturerId
                );
            } catch (\Throwable $auditErr) {
                // Non-fatal
            }
        }

        // 4. Thông báo cho sinh viên
        if (class_exists('\NotificationService')) {
            $notifType = ($normalizedStatus === WeeklyReportStatus::APPROVED) ? 'success' : 'warning';
            $msg = ($normalizedStatus === WeeklyReportStatus::APPROVED)
                ? "Báo cáo tuần {$report->getWeekNumber()} của bạn ĐÃ ĐƯỢC DUYỆT."
                : "Báo cáo tuần {$report->getWeekNumber()} CẦN CHỈNH SỬA: " . ($comment ?? '');

            \NotificationService::send(
                $registration->getStudentId(),
                $notifType,
                'Phản hồi từ Giảng viên',
                $msg,
                'student/submissions.php',
                true
            );
        }

        return Result::success([
            'report_id'   => $reportId,
            'week_number' => $report->getWeekNumber(),
            'status'      => $normalizedStatus,
            'message'     => 'Đã gửi phản hồi báo cáo tiến độ thành công.'
        ]);
    }
}
