<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Application;

use SmartThesis\Modules\Evaluation\Domain\EvaluationTransactionInterface;
use SmartThesis\Modules\Evaluation\Domain\GradeRepositoryInterface;
use SmartThesis\Shared\Domain\Result;

/**
 * ApproveGradeUnlock — Trưởng khoa phê duyệt mở khóa bảng điểm để cho phép chỉnh sửa lại (INV-EVA-04).
 */
class ApproveGradeUnlock
{
    private GradeRepositoryInterface $gradeRepo;
    private EvaluationTransactionInterface $tx;
    private GradeAuthorization $authorization;

    public function __construct(
        GradeRepositoryInterface $gradeRepo,
        EvaluationTransactionInterface $tx,
        GradeAuthorization $authorization
    ) {
        $this->gradeRepo = $gradeRepo;
        $this->tx = $tx;
        $this->authorization = $authorization;
    }

    public function execute(int $registrationId, int $actorId, array $actorRoles): Result
    {
        if ($registrationId <= 0 || $actorId <= 0) {
            return Result::failure('Dữ liệu yêu cầu không hợp lệ.');
        }

        $isDeanOrAdmin = $this->authorization->canApproveUnlock($actorId, $actorRoles);

        if (!$isDeanOrAdmin) {
            return Result::failure('Chỉ Trưởng khoa mới có thẩm quyền phê duyệt mở khóa bảng điểm.');
        }

        $this->tx->beginTransaction();
        try {
            $grade = $this->gradeRepo->findByRegistrationIdForUpdate($registrationId);
            if (!$grade) {
                $this->tx->rollBack();
                return Result::failure('Không tìm thấy bảng điểm để mở khóa.');
            }
            if (method_exists($this->gradeRepo, 'hasActiveCredential') && $this->gradeRepo->hasActiveCredential($registrationId)) {
                $this->tx->rollBack();
                return Result::failure('Hồ sơ đã có chứng chỉ số (ISSUED/ACTIVE); cần thu hồi chứng chỉ trước khi mở khóa.');
            }
            if (!$grade->getGradingStatus()->isFinalized()) {
                $this->tx->rollBack();
                return Result::failure('Chỉ có thể mở khóa bảng điểm đang ở trạng thái đã chốt (finalized).');
            }

            if (method_exists($this->gradeRepo, 'recordDirectUnlock')) {
                $this->gradeRepo->recordDirectUnlock($registrationId, $actorId, 'Trưởng khoa/Quản trị phê duyệt mở khóa bảng điểm', $grade);
            }
            $grade->unlock();
            $this->gradeRepo->save($grade);
            if (method_exists($this->gradeRepo, 'reopenRegistration')) {
                $this->gradeRepo->reopenRegistration($registrationId);
            } elseif (method_exists($this->gradeRepo, 'reopenCourseProjectRegistration')) {
                $this->gradeRepo->reopenCourseProjectRegistration($registrationId);
            }

            $this->tx->commit();
            return Result::success([
                'registration_id' => $registrationId,
                'grading_status' => $grade->getGradingStatus()->getValue(),
                'message' => 'Bảng điểm đã được mở khóa thành công.',
            ]);
        } catch (\Throwable $e) {
            $this->tx->rollBack();
            return Result::failure('Không thể mở khóa bảng điểm: ' . $e->getMessage());
        }
    }
}
