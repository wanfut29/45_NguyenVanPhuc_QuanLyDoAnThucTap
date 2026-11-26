<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Application;

use SmartThesis\Modules\Evaluation\Domain\AppealStatus;
use SmartThesis\Modules\Evaluation\Domain\EvaluationTransactionInterface;
use SmartThesis\Modules\Evaluation\Domain\GradeAppeal;
use SmartThesis\Modules\Evaluation\Domain\GradeAppealRepositoryInterface;
use SmartThesis\Modules\Evaluation\Domain\GradeRepositoryInterface;
use SmartThesis\Shared\Domain\Result;

/**
 * SubmitGradeAppeal — Sinh viên nộp đơn khiếu nại / phúc khảo điểm số.
 */
class SubmitGradeAppeal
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

    public function execute(int $registrationId, int $actorStudentId, string $reason): Result
    {
        if ($registrationId <= 0 || $actorStudentId <= 0) {
            return Result::failure('Dữ liệu yêu cầu không hợp lệ.');
        }

        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            return Result::failure('Lý do khiếu nại không được để trống.');
        }

        // 1. Kiểm tra IDOR — Sinh viên chỉ được khiếu nại đề tài của chính mình
        $meta = $this->gradeRepo->getRegistrationEvaluationMetadata($registrationId);
        if (!$meta) {
            return Result::failure('Không tìm thấy bản đăng ký.');
        }

        if ((int)$meta['student_id'] !== $actorStudentId) {
            return Result::failure('Từ chối truy cập: Bạn không có quyền nộp đơn khiếu nại cho đề tài của sinh viên khác (IDOR).');
        }

        // 2. Kiểm tra tồn tại điểm số chính thức đã chốt sổ hiện hành
        $grade = $this->gradeRepo->findByRegistrationId($registrationId);
        $hasPublished = method_exists($this->gradeRepo, 'hasPublishedResult') && $this->gradeRepo->hasPublishedResult($registrationId);
        if (!$grade || $grade->getFinalScore() === null || !$grade->getGradingStatus()->isFinalized()) {
            if ($hasPublished && $grade && !$grade->getGradingStatus()->isFinalized()) {
                return Result::failure('Bảng điểm hiện đang được mở khóa chấm lại; chỉ có thể gửi khiếu nại sau khi chốt điểm mới.');
            }
            return Result::failure('Bạn chưa có kết quả điểm số chính thức để khiếu nại.');
        }

        // 3. Kiểm tra đơn pending hiện hữu hoặc đã khiếu nại cho phiên bản chốt điểm hiện hành (M02)
        $this->tx->beginTransaction();
        try {
            $existing = $this->appealRepo->findPendingByRegistrationId($registrationId);
            if ($existing !== null) {
                $this->tx->rollBack();
                return Result::failure('Bạn đã có một đơn khiếu nại đang chờ xử lý.');
            }
            if (method_exists($this->gradeRepo, 'hasAppealForCurrentFinalization') && $this->gradeRepo->hasAppealForCurrentFinalization($registrationId)) {
                $this->tx->rollBack();
                return Result::failure('Bạn đã gửi đơn khiếu nại cho phiên bản điểm hiện hành; chỉ được khiếu nại lại sau khi bảng điểm được mở khóa và chốt lại.');
            }

            $appeal = new GradeAppeal(
                null,
                $registrationId,
                $actorStudentId,
                $trimmedReason,
                null,
                new AppealStatus(AppealStatus::PENDING)
            );

            $id = $this->appealRepo->save($appeal);
            $this->tx->commit();

            return Result::success([
                'appeal_id' => $id,
                'registration_id' => $registrationId,
                'status' => 'pending',
                'message' => 'Đã nộp đơn khiếu nại thành công. Vui lòng chờ Trưởng khoa xem xét.',
            ]);
        } catch (\Throwable $e) {
            $this->tx->rollBack();
            return Result::failure('Không thể nộp đơn khiếu nại: ' . $e->getMessage());
        }
    }
}
