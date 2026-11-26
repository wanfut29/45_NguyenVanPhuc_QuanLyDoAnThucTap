<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Application;

use SmartThesis\Modules\Evaluation\Domain\AppealStatus;
use SmartThesis\Modules\Evaluation\Domain\EvaluationTransactionInterface;
use SmartThesis\Modules\Evaluation\Domain\GradeAppealRepositoryInterface;
use SmartThesis\Modules\Evaluation\Domain\GradeRepositoryInterface;
use SmartThesis\Shared\Domain\Result;

/**
 * ResolveGradeAppeal — Trưởng khoa giải quyết đơn khiếu nại (Chấp thuận hoặc Từ chối).
 */
class ResolveGradeAppeal
{
    private GradeAppealRepositoryInterface $appealRepo;
    private GradeRepositoryInterface $gradeRepo;
    private EvaluationTransactionInterface $tx;

    public function __construct(
        GradeAppealRepositoryInterface $appealRepo,
        GradeRepositoryInterface $gradeRepo,
        EvaluationTransactionInterface $tx
    ) {
        $this->appealRepo = $appealRepo;
        $this->gradeRepo = $gradeRepo;
        $this->tx = $tx;
    }

    public function execute(
        int $appealId,
        int $actorId,
        array $actorRoles,
        string $status,
        string $deanComment
    ): Result {
        if ($appealId <= 0 || $actorId <= 0) {
            return Result::failure('Dữ liệu yêu cầu không hợp lệ.');
        }

        if (!$this->gradeRepo instanceof \SmartThesis\Modules\Evaluation\Domain\AssessmentAppealUnlockAuditInterface
            || !$this->gradeRepo->canResolveAppeal($actorId,$actorRoles)) {
            return Result::failure('Chỉ tài khoản Trưởng khoa/Quản trị học vụ đang hoạt động mới được giải quyết đơn.');
        }

        // Approved under CTUT QĐ 369/QĐ-ĐHKTCN & BM 2.5 official grading policy.
        $deanComment=trim($deanComment);
        if ($deanComment==='' || strlen($deanComment)>20000) return Result::failure('Cần lý do xử lý không rỗng, tối đa 20.000 byte.');

        $normalizedStatus = strtolower(trim($status));
        if (!in_array($normalizedStatus, ['approved', 'rejected'], true)) {
            return Result::failure("Trạng thái xử lý không hợp lệ: '{$status}'. Phải là 'approved' hoặc 'rejected'.");
        }

        $this->tx->beginTransaction();
        try {
            if (!$this->gradeRepo->canResolveAppeal($actorId,$actorRoles)) throw new \DomainException('Thẩm quyền xử lý đã thay đổi.');
            $appeal = $this->appealRepo->findByIdForUpdate($appealId);
            if (!$appeal) {
                $this->tx->rollBack();
                return Result::failure('Không tìm thấy đơn khiếu nại.');
            }

            $appeal->resolve($deanComment, new AppealStatus($normalizedStatus));
            $this->appealRepo->save($appeal);

            // Nếu chấp nhận phúc khảo, tự động mở khóa bảng điểm để hội đồng/GVHD chấm lại
            if ($normalizedStatus === 'approved') {
                $grade = $this->gradeRepo->findByRegistrationIdForUpdate($appeal->getRegistrationId());
                if (!$grade) throw new \DomainException('Không có bảng điểm để mở khóa.');
                $this->gradeRepo->recordAppealUnlock($appeal, $actorId, $deanComment, $grade);
                if ($grade->getGradingStatus()->isFinalized()) {
                    $grade->unlock();
                    $this->gradeRepo->save($grade);
                }
            }

            $this->tx->commit();

            return Result::success([
                'appeal_id' => $appeal->getId(),
                'status' => $normalizedStatus,
                'dean_comment' => $appeal->getDeanComment(),
                'student_id' => $appeal->getStudentId(),
                'registration_id' => $appeal->getRegistrationId(),
                'message' => 'Đã lưu kết quả giải quyết khiếu nại thành công.',
            ]);
        } catch (\Throwable $e) {
            $this->tx->rollBack();
            return Result::failure('Không thể giải quyết đơn khiếu nại: ' . $e->getMessage());
        }
    }
}
