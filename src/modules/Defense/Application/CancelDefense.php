<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Defense\Application;

use SmartThesis\Modules\Defense\Domain\DefenseRepositoryInterface;
use SmartThesis\Modules\Defense\Domain\DefenseTransactionInterface;
use SmartThesis\Shared\Domain\Result;

/**
 * CancelDefense — Hủy / Xóa mềm một phiên bảo vệ đồ án.
 */
class CancelDefense
{
    private DefenseRepositoryInterface $defenseRepo;
    private DefenseTransactionInterface $transaction;

    public function __construct(
        DefenseRepositoryInterface $defenseRepo,
        DefenseTransactionInterface $transaction
    ) {
        $this->defenseRepo = $defenseRepo;
        $this->transaction = $transaction;
    }

    public function execute(int $defenseId, int $actorId, array $roles): Result
    {
        $allowedRoles = ['secretary', 'admin'];
        $hasPermission = false;
        foreach ($roles as $r) {
            if (in_array(strtolower((string)$r), $allowedRoles, true)) {
                $hasPermission = true;
                break;
            }
        }
        if (!$hasPermission) {
            return Result::failure("Quyền hạn bị từ chối: Chỉ Giáo vụ hoặc Admin mới có quyền hủy lịch bảo vệ.");
        }

        if ($defenseId <= 0) {
            return Result::failure("ID phiên bảo vệ không hợp lệ: {$defenseId}");
        }

        $this->transaction->begin();
        try {
            $session = $this->defenseRepo->findSessionById($defenseId);
            if (!$session) {
                $this->transaction->rollBack();
                return Result::failure("Không tìm thấy phiên bảo vệ với ID {$defenseId}.");
            }

            $oldState = [
                'status'               => $session->getStatus()->value,
                'dean_approval_status' => $session->getDeanApprovalStatus()->value,
                'deleted_at'           => $session->getDeletedAt(),
            ];
            $session->cancel();
            if (!$this->defenseRepo->softDeleteSession($defenseId)) {
                $this->transaction->rollBack();
                return Result::failure('Lịch bảo vệ đã được duyệt, hoàn tất hoặc bị hủy bởi thao tác đồng thời.');
            }
            $this->defenseRepo->recordAudit($actorId, 'DEFENSE_CANCELLED', $defenseId, $oldState, [
                'status'     => 'cancelled',
                'deleted_at' => $session->getDeletedAt(),
            ]);
            $this->transaction->commit();

            return Result::success([
                'defense_id' => $defenseId,
                'status'     => 'cancelled',
            ]);
        } catch (\Throwable $e) {
            if ($this->transaction->inTransaction()) {
                $this->transaction->rollBack();
            }
            return Result::failure("Lỗi hủy lịch bảo vệ: " . $e->getMessage());
        }
    }
}
