<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Application;

use SmartThesis\Modules\Evaluation\Domain\DefenseCouncilGatewayInterface;
use SmartThesis\Modules\Evaluation\Domain\GradeActorGatewayInterface;
use SmartThesis\Modules\Evaluation\Domain\EvaluationTransactionInterface;
use SmartThesis\Modules\Evaluation\Domain\GradeRecord;
use SmartThesis\Modules\Evaluation\Domain\GradeRepositoryInterface;
use SmartThesis\Modules\Evaluation\Domain\GradingStatus;
use SmartThesis\Modules\Evaluation\Domain\PenaltyLevel;
use SmartThesis\Shared\Domain\Result;

/**
 * @internal Historical grading model. Product mutations use AcademicAssessmentWorkflow via EvaluationBridge.
 * RecordGrade — Use Case ghi nhận kết quả chấm điểm của Hội đồng và CBHD (DEBT-M6-02, INV-EVA-01..04).
 */
class RecordGrade
{
    private GradeRepositoryInterface $gradeRepo;
    private EvaluationTransactionInterface $tx;

    public function __construct(
        GradeRepositoryInterface $gradeRepo,
        EvaluationTransactionInterface $tx,
        private readonly DefenseCouncilGatewayInterface $defenseCouncilGateway,
        private readonly GradeActorGatewayInterface $actorGateway
    ) {
        $this->gradeRepo = $gradeRepo;
        $this->tx = $tx;
    }

    public function execute(
        int $registrationId,
        int $actorLecturerId,
        array $actorRoles,
        float $tp1,
        float $tp2,
        float $tp3,
        float $supervisor,
        float $s1,
        float $s2,
        float $s3,
        string $remark = ''
    ): Result {
        if ($registrationId <= 0) {
            return Result::failure('Mã số đăng ký không hợp lệ.');
        }
        if ($actorLecturerId <= 0) {
            return Result::failure('Tác tử chấm điểm không hợp lệ.');
        }

        // 1. Kiểm tra tồn tại hồ sơ đăng ký
        $meta = $this->gradeRepo->getRegistrationEvaluationMetadata($registrationId);
        if (!$meta) {
            return Result::failure("Không tìm thấy hồ sơ đăng ký #{$registrationId}.");
        }

        // Only a supervisor or assigned council lecturer can write a grade.
        // The same record-scoped policy is used by the GET presentation bridge.
        if (!(new GradeAuthorization($this->gradeRepo, $this->defenseCouncilGateway, $this->actorGateway))
            ->canRecord($registrationId, $actorLecturerId, $actorRoles, $meta)) {
            return Result::failure('Từ chối truy cập: Bạn không thuộc Hội đồng chấm điểm hoặc Cán bộ hướng dẫn của đề tài này.');
        }

        // 3. Kiểm tra điều kiện bảo vệ của Defense Module
        $defenseSession = $this->defenseCouncilGateway->getDefenseSessionByRegistration($registrationId);
        if (!$defenseSession && ($meta['topic_type']??'thesis')!=='internship') {
            return Result::failure('Đề tài chưa được sắp xếp lịch bảo vệ trong hệ thống.');
        }

        if (($meta['topic_type']??'thesis')==='internship' && ($meta['final_submission_status']??'none')!=='approved') {
            return Result::failure('Báo cáo thực tập cuối kỳ phải được duyệt trước khi ghi điểm học thuật.');
        }

        // 4. Giao dịch nguyên tử kèm Row Lock
        $this->tx->beginTransaction();
        try {
            $grade = $this->gradeRepo->findByRegistrationIdForUpdate($registrationId);
            if (!$grade) {
                $type = $meta['topic_type'] ?? 'thesis';
                $grade = new GradeRecord(null, $registrationId, $type);
            }

            $penalty = isset($meta['penalty_level']) ? new PenaltyLevel((int)$meta['penalty_level']) : PenaltyLevel::none();
            $grade->updateScores($tp1, $tp2, $tp3, $supervisor, $s1, $s2, $s3, $remark, $penalty);

            // Lưu bảng điểm
            $this->gradeRepo->save($grade);
            $this->tx->commit();

            return Result::success([
                'registration_id' => $registrationId,
                'final_score' => $grade->getFinalScore(),
                'status' => $grade->getGradingStatus()->getValue(),
                'is_passed' => $grade->isPassed(),
            ]);
        } catch (\DomainException $e) {
            $this->tx->rollBack();
            return Result::failure($e->getMessage());
        } catch (\Throwable $e) {
            $this->tx->rollBack();
            return Result::failure('Lỗi hệ thống khi lưu kết quả chấm điểm: ' . $e->getMessage());
        }
    }
}
