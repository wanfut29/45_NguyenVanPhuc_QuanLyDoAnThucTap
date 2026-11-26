<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Application;

use SmartThesis\Modules\Evaluation\Domain\EvaluationTransactionInterface;
use SmartThesis\Modules\Evaluation\Domain\GradeRepositoryInterface;
use SmartThesis\Shared\Domain\Result;

/**
 * @internal Historical grading model. Product mutations use AcademicAssessmentWorkflow via EvaluationBridge.
 * FinalizeGrade — Chốt sổ bảng điểm, đưa vào chế độ bất biến (INV-EVA-04).
 */
class FinalizeGrade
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

        $canFinalize = $this->authorization->canFinalize($actorId, $actorRoles);

        if (!$canFinalize) {
            return Result::failure('Chỉ Trưởng khoa, Giáo vụ hoặc Thư ký hội đồng mới có quyền chốt sổ điểm số.');
        }

        $this->tx->beginTransaction();
        try {
            $grade = $this->gradeRepo->findByRegistrationIdForUpdate($registrationId);
            if (!$grade) {
                $this->tx->rollBack();
                return Result::failure('Chưa có thông tin điểm số để chốt sổ.');
            }

            $grade->finalize();
            $this->gradeRepo->save($grade);

            $this->tx->commit();
            return Result::success([
                'registration_id' => $registrationId,
                'final_score' => $grade->getFinalScore(),
                'grading_status' => $grade->getGradingStatus()->getValue(),
            ]);
        } catch (\Throwable $e) {
            $this->tx->rollBack();
            return Result::failure('Không thể chốt sổ bảng điểm: ' . $e->getMessage());
        }
    }
}
