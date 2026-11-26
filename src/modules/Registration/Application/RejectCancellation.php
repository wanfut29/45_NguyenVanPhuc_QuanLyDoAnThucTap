<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Application;

use SmartThesis\Modules\Registration\Domain\CancellationRequestRepositoryInterface;
use SmartThesis\Modules\Registration\Domain\RegistrationTransactionInterface;
use SmartThesis\Shared\Domain\Result;
use Throwable;

/**
 * RejectCancellation — Use Case: Quản trị viên / Giáo vụ từ chối đơn xin hủy đề tài của sinh viên.
 *
 * TUÂN THỦ NGHIÊM NGẶT RANH GIỚI M5:
 * - Kiểm tra phân quyền: Chỉ người dùng có vai trò 'admin', 'secretary', hoặc 'dean' mới được từ chối.
 * - CancellationRequest chuyển sang 'rejected'.
 * - Bản ghi Registration vẫn giữ nguyên trạng thái 'approved'.
 */
class RejectCancellation
{
    private CancellationRequestRepositoryInterface $cancellationRepo;
    private RegistrationTransactionInterface $transaction;

    public function __construct(
        CancellationRequestRepositoryInterface $cancellationRepo,
        RegistrationTransactionInterface $transaction
    ) {
        $this->cancellationRepo = $cancellationRepo;
        $this->transaction = $transaction;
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
            return Result::failure("Bạn không có quyền quản trị/giáo vụ để từ chối đơn xin hủy đề tài.");
        }

        $cancelRequest = $this->cancellationRepo->findById($cancellationRequestId);
        if (!$cancelRequest) {
            return Result::failure("Không tìm thấy yêu cầu hủy đề tài với ID: {$cancellationRequestId}.");
        }

        if (!$cancelRequest->isPending()) {
            return Result::failure("Yêu cầu hủy không ở trạng thái chờ duyệt (pending). Trạng thái hiện tại: {$cancelRequest->getStatus()->getValue()}.");
        }

        $this->transaction->beginTransaction();
        try {
            $cancelRequest->reject();
            $this->cancellationRepo->save($cancelRequest);
            $this->transaction->commit();

            return Result::success([
                'cancellation_request_id' => $cancelRequest->getId(),
                'registration_id'         => $cancelRequest->getRegistrationId(),
                'status'                  => 'rejected',
            ]);
        } catch (Throwable $e) {
            $this->transaction->rollBack();
            return Result::failure("Từ chối đơn hủy thất bại: " . $e->getMessage());
        }
    }
}
