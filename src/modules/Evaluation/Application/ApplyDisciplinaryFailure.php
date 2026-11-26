<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Application;

use SmartThesis\Modules\Evaluation\Domain\EvaluationTransactionInterface;
use SmartThesis\Modules\Evaluation\Domain\GradeRecord;
use SmartThesis\Modules\Evaluation\Domain\GradeRepositoryInterface;
use SmartThesis\Shared\Domain\Result;

/**
 * ApplyDisciplinaryFailure — Ghi nhận điểm 0 do kỷ luật cho sinh viên (MED-04).
 */
class ApplyDisciplinaryFailure
{
    private GradeRepositoryInterface $gradeRepo;
    private EvaluationTransactionInterface $tx;

    public function __construct(
        GradeRepositoryInterface $gradeRepo,
        EvaluationTransactionInterface $tx
    ) {
        $this->gradeRepo = $gradeRepo;
        $this->tx = $tx;
    }

    public function execute(
        int $registrationId,
        int $actorId,
        array $actorRoles,
        string $reason
    ): Result {
        if ($registrationId <= 0 || $actorId <= 0) {
            return Result::failure('Dữ liệu yêu cầu không hợp lệ.');
        }

        $isAuthorized = in_array('admin', $actorRoles, true) 
                     || in_array('dean', $actorRoles, true);

        if (!$isAuthorized) {
            return Result::failure('Chỉ Quản trị viên hoặc Trưởng khoa mới có quyền áp dụng hình thức kỷ luật.');
        }

        $this->tx->beginTransaction();
        try {
            $meta = $this->gradeRepo->getRegistrationEvaluationMetadata($registrationId);
            if (!$meta) {
                $this->tx->rollBack();
                return Result::failure('Không tìm thấy bản đăng ký.');
            }
            $grade = $this->gradeRepo->findByRegistrationIdForUpdate($registrationId);

            // Nếu bảng điểm chưa tồn tại, tạo mới đúng theo track của đề tài
            if (!$grade) {
                $topicType = (string)($meta['topic_type'] ?? 'thesis');
                $track = in_array($topicType, ['thesis', 'internship', 'b2b', 'course_project'], true)
                    ? $topicType
                    : 'thesis';
                $grade = new GradeRecord(null, $registrationId, $track);
            }

            // Gọi setDisciplinaryFailure (Sẽ throw DomainException nếu đã finalized)
            $grade->setDisciplinaryFailure($reason);

            $this->gradeRepo->save($grade);

            $this->tx->commit();

            return Result::success([
                'registration_id' => $registrationId,
                'message' => 'Đã ghi nhận điểm kỷ luật thành công.'
            ]);
        } catch (\DomainException $e) {
            $this->tx->rollBack();
            return Result::failure($e->getMessage());
        } catch (\Throwable $e) {
            $this->tx->rollBack();
            return Result::failure('Không thể ghi nhận kỷ luật: ' . $e->getMessage());
        }
    }
}
