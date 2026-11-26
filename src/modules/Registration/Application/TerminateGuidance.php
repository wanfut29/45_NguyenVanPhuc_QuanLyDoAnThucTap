<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Application;

use SmartThesis\Modules\Registration\Domain\ProjectGroup;
use SmartThesis\Modules\Registration\Domain\ProjectGroupRepositoryInterface;
use SmartThesis\Modules\Registration\Domain\RegistrationRepositoryInterface;
use SmartThesis\Modules\Registration\Domain\RegistrationTransactionInterface;
use SmartThesis\Shared\Domain\Result;
use Throwable;

/**
 * TerminateGuidance — Use Case: Giảng viên chấm dứt quyền hướng dẫn đề tài của sinh viên.
 *
 * TUÂN THỦ NGHIÊM NGẶT RANH GIỚI M5:
 * * Thay thế hoàn toàn lệnh xóa vật lý tại lecturer/students.php:77.
 * - Kiểm tra phân quyền: Chỉ giảng viên sở hữu đề tài mới được phép (IDOR Protection).
 * - Chỉ cho phép hủy đề tài đang ở trạng thái 'approved' hoặc 'in_progress' (chưa chốt điểm).
 * - Sử dụng Soft Cancellation: ghi `status = 'cancelled'` — không xóa vật lý.
 * - Bảo toàn toàn bộ lịch sử học thuật của sinh viên.
 */
class TerminateGuidance
{
    private RegistrationRepositoryInterface $registrationRepo;
    private RegistrationTransactionInterface $transaction;
    private ?ProjectGroupRepositoryInterface $groupRepo;

    public function __construct(
        RegistrationRepositoryInterface $registrationRepo,
        RegistrationTransactionInterface $transaction,
        ?ProjectGroupRepositoryInterface $groupRepo = null
    ) {
        $this->registrationRepo = $registrationRepo;
        $this->transaction = $transaction;
        $this->groupRepo = $groupRepo;
    }

    public function execute(int $registrationId, int $actorLecturerId, string $reason = ''): Result
    {
        if ($registrationId <= 0) {
            return Result::failure("Mã đơn đăng ký không hợp lệ.");
        }
        if ($actorLecturerId <= 0) {
            return Result::failure("Mã giảng viên không hợp lệ.");
        }

        // 1. Tải bản ghi đăng ký
        $registration = $this->registrationRepo->findById($registrationId);
        if (!$registration) {
            return Result::failure("Không tìm thấy đơn đăng ký với ID: {$registrationId}.");
        }

        // 2. IDOR Protection: Chỉ giảng viên hướng dẫn chính thức mới được phép hủy
        if ($registration->getLecturerId() !== $actorLecturerId) {
            return Result::failure("Giảng viên không có quyền hủy quyền hướng dẫn đề tài của giảng viên khác.");
        }

        // 3. Kiểm tra trạng thái: Chỉ được phép hủy đề tài đang 'approved' hoặc 'in_progress' (chưa chốt điểm)
        if (!$registration->isApproved() && !$registration->isInProgress()) {
            return Result::failure(
                "Chỉ có thể hủy quyền hướng dẫn đối với đề tài đang ở trạng thái đã phê duyệt hoặc đang thực hiện. " .
                "Trạng thái hiện tại: {$registration->getStatus()->getValue()}."
            );
        }
        if ($this->registrationRepo->isGradingFinalized($registrationId)) {
            return Result::failure("Hồ sơ đã chốt điểm (finalized); không thể hủy quyền hướng dẫn.");
        }

        $terminationReason = trim($reason) !== ''
            ? trim($reason)
            : "Giảng viên hủy quyền hướng dẫn.";

        // 4. Soft Cancellation trong Transaction (khóa FOR UPDATE + giải phóng nhóm + đóng bản ghi liên quan)
        $this->transaction->beginTransaction();
        try {
            $lockedReg = method_exists($this->registrationRepo, 'lockProjectRegistration')
                ? ($this->registrationRepo->lockProjectRegistration($registrationId) ?? $registration)
                : $registration;

            if ($lockedReg->getLecturerId() !== $actorLecturerId) {
                $this->transaction->rollBack();
                return Result::failure("Giảng viên không có quyền hủy quyền hướng dẫn đề tài của giảng viên khác.");
            }
            if (!$lockedReg->isApproved() && !$lockedReg->isInProgress()) {
                $this->transaction->rollBack();
                return Result::failure(
                    "Chỉ có thể hủy quyền hướng dẫn đối với đề tài đang ở trạng thái đã phê duyệt hoặc đang thực hiện. " .
                    "Trạng thái hiện tại: {$lockedReg->getStatus()->getValue()}."
                );
            }
            $lockedRegId = (int)($lockedReg->getId() ?? $registrationId);
            if ($this->registrationRepo->isGradingFinalized($lockedRegId)) {
                $this->transaction->rollBack();
                return Result::failure("Hồ sơ đã chốt điểm (finalized); không thể hủy quyền hướng dẫn.");
            }

            $lockedReg->cancel($terminationReason);
            $this->registrationRepo->save($lockedReg);
            $this->registrationRepo->cancelDownstreamArtifacts($lockedRegId, $terminationReason);

            $groupId = $lockedReg->getGroupId();
            if ($groupId !== null && $groupId > 0) {
                $group = $this->groupRepo !== null ? $this->groupRepo->findGroupByIdForUpdate($groupId) : null;
                $siblings = $this->registrationRepo->findGroupMemberRegistrations($groupId);
                foreach ($siblings as $sibling) {
                    $siblingId = (int)$sibling->getId();
                    if ($siblingId === $lockedRegId) {
                        continue;
                    }
                    if ($sibling->isApproved() || $sibling->isInProgress()) {
                        $sibReason = "Hủy đồng bộ theo quyết định chấm dứt hướng dẫn của nhóm #{$groupId}. Lý do: {$terminationReason}";
                        $sibling->cancel($sibReason);
                        $this->registrationRepo->save($sibling);
                        $this->registrationRepo->cancelDownstreamArtifacts($siblingId, $sibReason);
                    } elseif ($sibling->isPending()) {
                        $sibling->reject("Từ chối đồng bộ theo quyết định chấm dứt hướng dẫn của nhóm #{$groupId}.");
                        $this->registrationRepo->save($sibling);
                    }
                }
                if ($this->groupRepo !== null) {
                    if ($group !== null && !$group->isDissolved()) {
                        $this->groupRepo->updateGroupStatusAndTopic($groupId, ProjectGroup::STATUS_FORMING, null);
                    }
                } else {
                    $this->registrationRepo->releaseProjectGroupIfNotDissolved($groupId);
                }
            }

            $this->transaction->commit();

            return Result::success([
                'registration_id' => $lockedRegId,
                'student_id'      => $lockedReg->getStudentId(),
                'status'          => 'cancelled',
                'reason'          => $terminationReason,
            ]);
        } catch (Throwable $e) {
            $this->transaction->rollBack();
            return Result::failure("Hủy quyền hướng dẫn thất bại: " . $e->getMessage());
        }
    }
}
