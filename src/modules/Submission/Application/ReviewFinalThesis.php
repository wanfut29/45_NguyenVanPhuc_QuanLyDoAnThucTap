<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Submission\Application;

use Exception;
use SmartThesis\Modules\Submission\Domain\FinalSubmissionStatus;
use SmartThesis\Modules\Submission\Domain\RegistrationGatewayInterface;
use SmartThesis\Modules\Submission\Domain\SubmissionRepositoryInterface;
use SmartThesis\Shared\Domain\Result;
use SmartThesis\Modules\Submission\Domain\SubmissionTransactionInterface;

/**
 * ReviewFinalThesis — Use Case: Giảng viên hướng dẫn hoặc Khoa đánh giá, phê duyệt sản phẩm đồ án cuối kỳ.
 *
 * TUÂN THỦ CÁC BẤT BIẾN NGHIỆP VỤ:
 * - IDOR Protection: Chỉ giảng viên hướng dẫn của đề tài hoặc Quản trị/Trưởng khoa mới được thực hiện.
 * - Cập nhật đồng thời trạng thái trên bảng `registrations` (final_submission_status) và `submissions`.
 */
class ReviewFinalThesis
{
    private SubmissionRepositoryInterface $submissionRepo;
    private SubmissionTransactionInterface $db;

    public function __construct(
        SubmissionRepositoryInterface $submissionRepo,
        SubmissionTransactionInterface $db,
        private readonly RegistrationGatewayInterface $registrationGateway
    ) {
        $this->submissionRepo = $submissionRepo;
        $this->db             = $db;
    }

    /**
     * @param int    $registrationId   ID của hồ sơ đăng ký
     * @param int    $actorLecturerId  ID của giảng viên hướng dẫn (Tác nhân)
     * @param string $action           'approve' hoặc 'reject'
     * @param string $reason           Lý do nếu từ chối
     * @param bool   $isAdminOrDean    Quyền hạn đặc biệt của Admin hoặc Trưởng khoa
     */
    public function execute(
        int $registrationId,
        int $actorLecturerId,
        string $action,
        string $reason = '',
        bool $isAdminOrDean = false
    ): Result {
        if ($registrationId <= 0 || $actorLecturerId <= 0) {
            return Result::failure("Tham số ID không hợp lệ.");
        }

        $action = strtolower(trim($action));
        if (!in_array($action, ['approve', 'reject'], true)) {
            return Result::failure("Hành động không hợp lệ. Chỉ chấp nhận 'approve' hoặc 'reject'.");
        }

        // 1. Kiểm tra tồn tại và quyền sở hữu (IDOR Protection)
        $registration = $this->registrationGateway->getRegistrationById($registrationId);
        if (!$registration) {
            return Result::failure("Không tìm thấy hồ sơ đăng ký đề tài.");
        }

        $isSupervisor = ($registration->getLecturerId() === $actorLecturerId);
        if (!$isSupervisor && !$isAdminOrDean) {
            return Result::failure("Hành vi bị từ chối: Bạn không có thẩm quyền phê duyệt sản phẩm của hồ sơ này (IDOR Protection).");
        }

        $targetStatus = ($action === 'approve')
            ? new FinalSubmissionStatus(FinalSubmissionStatus::APPROVED)
            : new FinalSubmissionStatus(FinalSubmissionStatus::REJECTED);

        $trimmedReason = trim($reason);
        if ($action === 'reject' && $trimmedReason === '') {
            return Result::failure("Vui lòng cung cấp lý do từ chối sản phẩm đồ án.");
        }

        // 2. Cập nhật trạng thái CSDL
        try {
            $this->db->beginTransaction();
            $this->db->lockRegistration($registrationId);
            $freshRegistration = $this->registrationGateway->getRegistrationById($registrationId);
            if (!$freshRegistration || !$freshRegistration->isEligibleForActiveSubmissionWork() ||
                (!$isAdminOrDean && $freshRegistration->getLecturerId() !== $actorLecturerId)) throw new \DomainException('Registration state or actor relationship changed.');

            $submission = $this->submissionRepo->findLatestFinalSubmissionByRegistrationId($registrationId);
            if (!$submission) throw new \DomainException('Chưa có bản nộp cuối kỳ.');
            if (!$registration->isEligibleForActiveSubmissionWork()) throw new \DomainException('Đăng ký không ở trạng thái cho phép thẩm định cuối kỳ.');
            $requireVerifiedPlagiarism = ($freshRegistration->getTopicType() !== 'internship');
            $submission->review($targetStatus->getValue(), $trimmedReason, $requireVerifiedPlagiarism);
            $this->submissionRepo->updateFinalSubmissionStatus($registrationId, $targetStatus, $trimmedReason);
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            return Result::failure("Lỗi CSDL khi đánh giá sản phẩm đồ án: " . $e->getMessage());
        }

        // 3. Ghi Audit Log & Gửi thông báo
        if (class_exists('\AuditService')) {
            $logAction = ($action === 'approve') ? 'APPROVE_FINAL' : 'REJECT_FINAL';
            \AuditService::log($logAction, 'registrations', $registrationId, [
                'final_status' => FinalSubmissionStatus::SUBMITTED
            ], [
                'final_status' => $targetStatus->getValue(),
                'reason'       => $trimmedReason,
                'actor_id'     => $actorLecturerId
            ]);
        }

        if (class_exists('\NotificationService')) {
            $notifType = ($action === 'approve') ? 'success' : 'error';
            $msg = ($action === 'approve')
                ? 'Giảng viên đã phê duyệt sản phẩm cuối kỳ của bạn.'
                : "Giảng viên yêu cầu nộp lại sản phẩm: {$trimmedReason}";

            \NotificationService::send(
                $registration->getStudentId(),
                $notifType,
                'Kết quả duyệt sản phẩm cuối kỳ',
                $msg,
                'student/final-submission.php',
                true
            );
        }

        return Result::success([
            'registration_id' => $registrationId,
            'status'          => $targetStatus->getValue(),
            'message'         => ($action === 'approve')
                ? 'Đã phê duyệt sản phẩm cuối kỳ thành công!'
                : 'Đã gửi yêu cầu nộp lại sản phẩm cho sinh viên.'
        ]);
    }
}
