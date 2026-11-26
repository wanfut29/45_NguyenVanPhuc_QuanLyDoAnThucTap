<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Submission\Application;

use Exception;
use SmartThesis\Modules\Submission\Domain\OutlineStatus;
use SmartThesis\Modules\Submission\Domain\RegistrationGatewayInterface;
use SmartThesis\Modules\Submission\Domain\SubmissionRepositoryInterface;
use SmartThesis\Shared\Domain\Result;
use SmartThesis\Modules\Submission\Domain\SubmissionTransactionInterface;

/**
 * ReviewOutline — Use Case: Giảng viên hướng dẫn hoặc Trưởng khoa phê duyệt / từ chối đề cương.
 *
 * TUÂN THỦ CÁC BẤT BIẾN NGHIỆP VỤ:
 * - IDOR Protection: Chỉ giảng viên được phân công hướng dẫn đề tài hoặc Trưởng khoa/Admin mới được thao tác.
 * - Khi phê duyệt (approve):
 *   + Cập nhật outline_status = 'approved'
 *   + Cập nhật start_date = CURRENT_DATE() (Khởi động chu kỳ 10-15 tuần thực hiện đồ án).
 * - Khi từ chối (reject):
 *   + Bắt buộc phải cung cấp lý do từ chối (rejection_reason).
 *   + Cập nhật outline_status = 'rejected'.
 */
class ReviewOutline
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
     * @param int    $registrationId   ID của hồ sơ đăng ký đề tài
     * @param int    $actorLecturerId  ID của giảng viên / tác nhân thực hiện
     * @param string $action           Hành động: 'approve' hoặc 'reject'
     * @param string $reason           Lý do từ chối (bắt buộc nếu action là 'reject')
     * @param bool   $isAdminOrDean    Cho phép quyền vượt cấp (Dean/Admin)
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
            return Result::failure("Hành động không hợp lệ: '{$action}'. Chỉ chấp nhận 'approve' hoặc 'reject'.");
        }

        // 1. Kiểm tra tồn tại và phân quyền thông qua Registration M5 Contract
        $registration = $this->registrationGateway->getRegistrationById($registrationId);
        if (!$registration) {
            return Result::failure("Không tìm thấy hồ sơ đăng ký đề tài.");
        }

        // Kiểm tra quyền sở hữu (IDOR Protection)
        $isSupervisor = ($registration->getLecturerId() === $actorLecturerId);
        if (!$isSupervisor && !$isAdminOrDean) {
            return Result::failure("Hành vi bị từ chối: Bạn không có thẩm quyền phê duyệt đề cương của hồ sơ này (IDOR Protection).");
        }

        if (!$registration->isApproved() || $registration->isFinalized()) return Result::failure('Đăng ký không còn được duyệt hoặc đã hoàn tất/chốt điểm.');
        if (!$registration->requiresOutline()) return Result::failure('Hồ sơ thuộc học phần/loại hình không yêu cầu phê duyệt đề cương.');
        // 2. Tra cứu đề cương hiện tại
        $outline = $this->submissionRepo->findOutlineByRegistrationId($registrationId);
        if (!$outline) {
            return Result::failure("Hồ sơ này chưa có đề cương nào được nộp.");
        }

        if ($action === 'approve') {
            if ($outline->isApproved()) {
                return Result::failure("Đề cương đã ở trạng thái được phê duyệt từ trước.");
            }

            try {
                $this->db->beginTransaction();
                $this->db->lockRegistration($registrationId);
                $freshRegistration = $this->registrationGateway->getRegistrationById($registrationId);
                if (!$freshRegistration || !$freshRegistration->isApproved() || $freshRegistration->isFinalized() || !$freshRegistration->requiresOutline() || (!$isAdminOrDean && $freshRegistration->getLecturerId() !== $actorLecturerId)) throw new \DomainException('Registration changed.');
                $outline = $this->submissionRepo->findOutlineByRegistrationId($registrationId);
                if (!$outline) throw new \DomainException('Outline missing.');
                if ($outline->isApproved()) throw new \DomainException('Outline already approved.');

                if ($this->submissionRepo instanceof \SmartThesis\Modules\Submission\Domain\OutlineCheckStateRepositoryInterface
                    && !$this->submissionRepo->hasPassedOutlineCheck($registrationId)) {
                    $this->db->rollBack();
                    return Result::failure('Integrity not passed; approval and project start blocked.', 'INTEGRITY_PENDING');
                }
                $outline->approve();
                $this->submissionRepo->approveOutline($registrationId);
                $ownerResult = $this->registrationGateway->recordProjectStart($registrationId, $actorLecturerId, $isAdminOrDean);
                if ($ownerResult->isFailure()) throw new \RuntimeException($ownerResult->getMessage());
                $this->db->commit();
            } catch (\Throwable $e) {
                $this->db->rollBack();
                return Result::failure("Lỗi CSDL khi phê duyệt đề cương: " . $e->getMessage());
            }

            if (class_exists('\AuditService')) {
                \AuditService::log('APPROVE_OUTLINE', 'registrations', $registrationId, [
                    'outline_status' => OutlineStatus::SUBMITTED
                ], [
                    'outline_status' => OutlineStatus::APPROVED,
                    'actor_id'       => $actorLecturerId
                ]);
            }

            if (class_exists('\NotificationService')) {
                \NotificationService::send(
                    $registration->getStudentId(),
                    'success',
                    'Đề cương đã được duyệt',
                    'Giảng viên đã phê duyệt đề cương của bạn. Bạn có thể bắt đầu thực hiện dự án.',
                    'student/my-registration.php'
                );
            }

            return Result::success([
                'registration_id' => $registrationId,
                'status'          => OutlineStatus::APPROVED,
                'message'         => 'Đã phê duyệt đề cương thành công! Chu kỳ thực hiện đồ án chính thức bắt đầu.'
            ]);
        }

        // action === 'reject'
        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            return Result::failure("Vui lòng cung cấp lý do từ chối đề cương.");
        }

        try {
            $this->db->beginTransaction();
            $this->db->lockRegistration($registrationId);
            $freshRegistration = $this->registrationGateway->getRegistrationById($registrationId);
            if (!$freshRegistration || !$freshRegistration->isApproved() || $freshRegistration->isFinalized() || !$freshRegistration->requiresOutline() ||
                (!$isAdminOrDean && $freshRegistration->getLecturerId() !== $actorLecturerId)) throw new \DomainException('Registration state or actor relationship changed.');

            $outline = $this->submissionRepo->findOutlineByRegistrationId($registrationId);
            if (!$outline) throw new \DomainException('Outline missing.');
            $outline->reject($trimmedReason);
            $this->submissionRepo->rejectOutline($registrationId, $trimmedReason);
            $ownerResult = $this->registrationGateway->recordGuidanceFeedback($registrationId, $actorLecturerId, $trimmedReason, $isAdminOrDean);
            if ($ownerResult->isFailure()) throw new \RuntimeException($ownerResult->getMessage());
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            return Result::failure("Lỗi CSDL khi từ chối đề cương: " . $e->getMessage());
        }

        if (class_exists('\AuditService')) {
            \AuditService::log('REJECT_OUTLINE', 'registrations', $registrationId, [
                'outline_status' => OutlineStatus::SUBMITTED
            ], [
                'outline_status' => OutlineStatus::REJECTED,
                'reason'         => $trimmedReason,
                'actor_id'       => $actorLecturerId
            ]);
        }

        if (class_exists('\NotificationService')) {
            \NotificationService::send(
                $registration->getStudentId(),
                'error',
                'Đề cương cần chỉnh sửa',
                "Giảng viên yêu cầu chỉnh sửa đề cương: {$trimmedReason}",
                'student/my-registration.php'
            );
        }

        return Result::success([
            'registration_id' => $registrationId,
            'status'          => OutlineStatus::REJECTED,
            'reason'          => $trimmedReason,
            'message'         => 'Đã từ chối đề cương và yêu cầu sinh viên chỉnh sửa nộp lại.'
        ]);
    }
}
