<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Application;

use SmartThesis\Modules\Registration\Domain\CancellationRequestRepositoryInterface;
use SmartThesis\Modules\Registration\Domain\ProjectGroup;
use SmartThesis\Modules\Registration\Domain\ProjectGroupRepositoryInterface;
use SmartThesis\Modules\Registration\Domain\RegistrationRepositoryInterface;
use SmartThesis\Modules\Registration\Domain\RegistrationTransactionInterface;
use SmartThesis\Shared\Domain\Result;
use Throwable;

/**
 * ApproveCancellation — Use Case: Quản trị viên / Giáo vụ phê duyệt đơn xin hủy đề tài của sinh viên.
 *
 * TUÂN THỦ NGHIÊM NGẶT RANH GIỚI M5:
 * - Kiểm tra phân quyền: Chỉ người dùng có vai trò 'admin', 'secretary', hoặc 'dean' mới được duyệt.
 * - Cập nhật nguyên tử (Atomic Mutation): Trong 1 Transaction, CancellationRequest chuyển sang 'approved'
 *   và Registration chuyển sang 'cancelled'.
 * - Tuyệt đối không xóa vật lý bản ghi. Bảo toàn dữ liệu lịch sử.
 */
class ApproveCancellation
{
    private RegistrationRepositoryInterface $registrationRepo;
    private CancellationRequestRepositoryInterface $cancellationRepo;
    private RegistrationTransactionInterface $transaction;
    private ?ProjectGroupRepositoryInterface $groupRepo;

    public function __construct(
        RegistrationRepositoryInterface $registrationRepo,
        CancellationRequestRepositoryInterface $cancellationRepo,
        RegistrationTransactionInterface $transaction,
        ?ProjectGroupRepositoryInterface $groupRepo = null
    ) {
        $this->registrationRepo = $registrationRepo;
        $this->cancellationRepo = $cancellationRepo;
        $this->transaction = $transaction;
        $this->groupRepo = $groupRepo;
    }

    /**
     * @param int $cancellationRequestId
     * @param int $actorId
     * @param array|string $actorRoles
     */
    public function execute(int $cancellationRequestId, int $actorId, array|string $actorRoles): Result
    {
        if ($cancellationRequestId <= 0 || $actorId <= 0) {
            return Result::failure("Tham số không hợp lệ.");
        }

        // Kiểm tra phân quyền quản trị/giáo vụ
        $roles = is_array($actorRoles) ? $actorRoles : [$actorRoles];
        $allowedRoles = ['admin', 'secretary', 'dean'];
        if (empty(array_intersect($roles, $allowedRoles))) {
            return Result::failure("Bạn không có quyền quản trị/giáo vụ để phê duyệt đơn xin hủy đề tài.");
        }

        // Tải yêu cầu xin hủy
        $cancelRequest = $this->cancellationRepo->findById($cancellationRequestId);
        if (!$cancelRequest) {
            return Result::failure("Không tìm thấy yêu cầu hủy đề tài với ID: {$cancellationRequestId}.");
        }

        if (!$cancelRequest->isPending()) {
            return Result::failure("Yêu cầu hủy không ở trạng thái chờ duyệt (pending). Trạng thái hiện tại: {$cancelRequest->getStatus()->getValue()}.");
        }

        // Tải đơn đăng ký tương ứng
        $registration = $this->registrationRepo->findById($cancelRequest->getRegistrationId());
        if (!$registration) {
            return Result::failure("Không tìm thấy đơn đăng ký tương ứng với yêu cầu hủy.");
        }

        if (!$registration->isApproved() && !$registration->isInProgress()) {
            return Result::failure("Chỉ có thể hủy đăng ký khi đề tài đang ở trạng thái đã duyệt (approved) hoặc đang thực hiện (in_progress). Trạng thái hiện tại: {$registration->getStatus()->getValue()}.");
        }
        if ($this->registrationRepo->isGradingFinalized($registration->getId() ?? $cancelRequest->getRegistrationId())) {
            return Result::failure("Hồ sơ đã chốt điểm (finalized); không thể phê duyệt hủy đăng ký.");
        }

        // Transaction: Cập nhật nguyên tử cả 2 thực thể (và đồng bộ nhóm ĐAHP + bản ghi liên quan nếu có)
        $this->transaction->beginTransaction();
        try {
            $lockedReg = $this->registrationRepo->lockProjectRegistration($cancelRequest->getRegistrationId()) ?? $registration;
            if (!$lockedReg->isApproved() && !$lockedReg->isInProgress()) {
                $this->transaction->rollBack();
                return Result::failure("Chỉ có thể hủy đăng ký khi đề tài đang ở trạng thái đã duyệt (approved) hoặc đang thực hiện (in_progress). Trạng thái hiện tại: {$lockedReg->getStatus()->getValue()}.");
            }
            $lockedRegId = (int)($lockedReg->getId() ?? $cancelRequest->getRegistrationId());
            if ($this->registrationRepo->isGradingFinalized($lockedRegId)) {
                $this->transaction->rollBack();
                return Result::failure("Hồ sơ đã chốt điểm (finalized); không thể phê duyệt hủy đăng ký.");
            }

            $cancelRequest->approve();
            $this->cancellationRepo->save($cancelRequest);

            $cancelReason = "Đơn xin hủy đã được phê duyệt bởi Quản trị/Giáo vụ (Mã yêu cầu: {$cancelRequest->getId()}). Lý do: " . $cancelRequest->getReason();
            $lockedReg->cancel($cancelReason);
            $this->registrationRepo->save($lockedReg);
            $this->registrationRepo->cancelDownstreamArtifacts($lockedRegId, $cancelReason, $cancelRequest->getId());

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
                        $sibCancelReason = "Hủy đồng bộ theo yêu cầu hủy của nhóm #{$groupId} (Mã yêu cầu: {$cancelRequest->getId()}).";
                        $sibling->cancel($sibCancelReason);
                        $this->registrationRepo->save($sibling);
                        $this->registrationRepo->cancelDownstreamArtifacts($siblingId, $sibCancelReason, $cancelRequest->getId());
                    } elseif ($sibling->isPending()) {
                        $sibling->reject("Từ chối đồng bộ theo yêu cầu hủy của nhóm #{$groupId}.");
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
                'cancellation_request_id' => $cancelRequest->getId(),
                'registration_id'         => $lockedReg->getId(),
                'status'                  => 'cancelled',
            ]);
        } catch (Throwable $e) {
            $this->transaction->rollBack();
            return Result::failure("Phê duyệt đơn hủy thất bại: " . $e->getMessage());
        }
    }
}
