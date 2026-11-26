<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Application;

use SmartThesis\Modules\Registration\Domain\CancellationRequestRepositoryInterface;
use SmartThesis\Modules\Registration\Domain\RegistrationRepositoryInterface;
use SmartThesis\Shared\Domain\Result;

/**
 * GetStudentRegistration — Use Case: Tra cứu thông tin đề tài và tiến trình đăng ký của sinh viên.
 *
 * TUÂN THỦ NGHIÊM NGẶT RANH GIỚI M5:
 * - Kiểm tra phân quyền: Sinh viên chỉ được tra cứu hồ sơ của chính mình, trừ khi tác nhân là Quản trị/Giáo vụ/Giảng viên (IDOR Protection).
 * - Trả về: Đề tài active hiện tại, lịch sử đăng ký, và đơn xin hủy pending (nếu có).
 * - Read-only operation: Không mở transaction write.
 */
class GetStudentRegistration
{
    private RegistrationRepositoryInterface $registrationRepo;
    private CancellationRequestRepositoryInterface $cancellationRepo;

    public function __construct(
        RegistrationRepositoryInterface $registrationRepo,
        CancellationRequestRepositoryInterface $cancellationRepo
    ) {
        $this->registrationRepo = $registrationRepo;
        $this->cancellationRepo = $cancellationRepo;
    }

    /**
     * @param int $studentId
     * @param int $actorId
     * @param array|string $actorRoles
     */
    public function execute(int $studentId, int $actorId, array|string $actorRoles = []): Result
    {
        if ($studentId <= 0 || $actorId <= 0) {
            return Result::failure("Tham số không hợp lệ.");
        }

        // Kiểm tra phân quyền: Sinh viên chỉ xem được của chính mình; Quản trị/Giáo vụ/Giảng viên được xem
        $roles = is_array($actorRoles) ? $actorRoles : (array)$actorRoles;
        $isPrivileged = !empty(array_intersect($roles, ['admin', 'dean', 'secretary', 'lecturer']));

        if ($studentId !== $actorId && !$isPrivileged) {
            return Result::failure("Không có quyền truy cập hồ sơ đăng ký của sinh viên khác.");
        }

        $active = $this->registrationRepo->findActiveByStudentId($studentId);
        $activeAll = $this->registrationRepo->findAllActiveByStudentId($studentId);
        $history = $this->registrationRepo->findByStudentId($studentId);

        $pendingCancellation = null;
        if ($active && $active->isApproved()) {
            $pendingCancellation = $this->cancellationRepo->findPendingByRegistrationId($active->getId());
        }

        return Result::success([
            'student_id'           => $studentId,
            'active_registration'  => $active,
            'active_registrations' => $activeAll,
            'history'              => $history,
            'pending_cancellation' => $pendingCancellation,
        ]);
    }
}
