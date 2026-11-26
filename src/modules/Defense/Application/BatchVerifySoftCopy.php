<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Defense\Application;

use SmartThesis\Modules\Defense\Domain\AdministrativeEligibilityRepositoryInterface;
use SmartThesis\Modules\Defense\Domain\AdministrativeSoftCopyStatus;
use SmartThesis\Modules\Defense\Domain\DefenseTransactionInterface;
use SmartThesis\Modules\Defense\Domain\SubmissionStatusGatewayInterface;
use SmartThesis\Shared\Domain\Result;

/**
 * BatchVerifySoftCopy — Giáo vụ xác nhận hợp lệ bản mềm hàng loạt cho danh sách hồ sơ.
 */
class BatchVerifySoftCopy
{
    private AdministrativeEligibilityRepositoryInterface $repository;
    private DefenseTransactionInterface $transaction;

    public function __construct(
        AdministrativeEligibilityRepositoryInterface $repository,
        DefenseTransactionInterface $transaction,
        private readonly SubmissionStatusGatewayInterface $submissionStatusGateway
    ) {
        $this->repository = $repository;
        $this->transaction = $transaction;
    }

    /**
     * @param int[] $registrationIds Danh sách ID hồ sơ
     * @param int $actorId ID người thực hiện
     * @param array $roles Vai trò của người thực hiện
     */
    public function execute(array $registrationIds, int $actorId, array $roles): Result
    {
        $allowedRoles = ['secretary', 'admin', 'dean', 'it_admin'];
        $hasPermission = false;
        foreach ($roles as $r) {
            if (in_array(strtolower((string)$r), $allowedRoles, true)) {
                $hasPermission = true;
                break;
            }
        }
        if (!$hasPermission) {
            return Result::failure("Quyền hạn không hợp lệ: Chỉ Giáo vụ hoặc Admin mới có quyền duyệt bản mềm hàng loạt.");
        }

        if (empty($registrationIds)) {
            return Result::success(['verified_count' => 0]);
        }

        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $registrationIds), fn($id) => $id > 0)));
        if (empty($cleanIds)) {
            return Result::failure("Không có ID hồ sơ hợp lệ.");
        }

        $this->transaction->begin();
        try {
            $updatedCount = 0;
            foreach ($cleanIds as $regId) {
                $eligibility = $this->repository->findByRegistrationId($regId, true);
                if (!$eligibility) {
                    continue;
                }

                $isFinalSubmissionApproved = $this->submissionStatusGateway->isFinalSubmissionApproved($regId);
                $eligibility->updateSoftCopyStatus(AdministrativeSoftCopyStatus::VERIFIED, $isFinalSubmissionApproved);
                $this->repository->save($eligibility);
                $updatedCount++;
            }

            $this->transaction->commit();
            return Result::success(['verified_count' => $updatedCount]);
        } catch (\Throwable $e) {
            $this->transaction->rollBack();
            return Result::failure("Lỗi xác thực bản mềm hàng loạt: " . $e->getMessage());
        }
    }
}
