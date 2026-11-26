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
 * RejectRegistration — Use Case: Giảng viên từ chối đơn đăng ký đề tài của sinh viên kèm lý do.
 *
 * TUÂN THỦ NGHIÊM NGẶT RANH GIỚI M5:
 * - Kiểm tra quyền sở hữu của Giảng viên.
 * - Chỉ từ chối đơn 'pending'.
 * - Lưu lý do từ chối rõ ràng trong CSDL.
 * - Thực thi trong Database Transaction.
 */
class RejectRegistration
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

    public function execute(int $registrationId, int $actorLecturerId, string $reason, bool $isAdmin = false): Result
    {
        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            return Result::failure("Lý do từ chối không được để trống.");
        }
        if ($registrationId <= 0) {
            return Result::failure("Mã đơn đăng ký không hợp lệ.");
        }
        if ($actorLecturerId <= 0) {
            return Result::failure("Mã người thực hiện không hợp lệ.");
        }

        $registration = $this->registrationRepo->findById($registrationId);
        if (!$registration) {
            return Result::failure("Không tìm thấy đơn đăng ký với ID: {$registrationId}.");
        }

        // Kiểm tra phân quyền sở hữu của Giảng viên (IDOR Protection, trừ khi là Admin)
        if (!$isAdmin && $registration->getLecturerId() !== $actorLecturerId) {
            return Result::failure("Giảng viên không có quyền từ chối đơn đăng ký của giảng viên khác.");
        }

        // Kiểm tra trạng thái đơn
        if (!$registration->isPending()) {
            return Result::failure("Chỉ có thể từ chối đơn đăng ký đang ở trạng thái chờ duyệt (pending). Trạng thái hiện tại: {$registration->getStatus()->getValue()}.");
        }

        $this->transaction->beginTransaction();
        try {
            $lockedReg = $this->registrationRepo->lockProjectRegistration($registrationId) ?? $registration;
            if (!$lockedReg->isPending()) {
                $this->transaction->rollBack();
                return Result::failure("Chỉ có thể từ chối đơn đăng ký đang ở trạng thái chờ duyệt (pending). Trạng thái hiện tại: {$lockedReg->getStatus()->getValue()}.");
            }

            $lockedReg->reject($trimmedReason);
            $this->registrationRepo->save($lockedReg);

            $groupId = $lockedReg->getGroupId();
            if ($groupId !== null && $groupId > 0) {
                $group = $this->groupRepo !== null ? $this->groupRepo->findGroupByIdForUpdate($groupId) : null;
                $siblings = $this->registrationRepo->findGroupMemberRegistrations($groupId);
                foreach ($siblings as $sibling) {
                    if ($sibling->getId() === $lockedReg->getId()) {
                        continue;
                    }
                    if ($sibling->isPending()) {
                        $sibling->reject("Nhóm đồ án bị từ chối đồng bộ: {$trimmedReason}");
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
                'registration_id'  => $lockedReg->getId(),
                'status'           => 'rejected',
                'rejection_reason' => $trimmedReason,
            ]);
        } catch (Throwable $e) {
            $this->transaction->rollBack();
            return Result::failure("Từ chối đơn đăng ký thất bại: " . $e->getMessage());
        }
    }
}
