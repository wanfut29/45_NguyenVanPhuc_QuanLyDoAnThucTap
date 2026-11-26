<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Application;

use SmartThesis\Modules\Evaluation\Domain\DefenseCouncilGatewayInterface;
use SmartThesis\Modules\Evaluation\Domain\GradeRepositoryInterface;
use SmartThesis\Shared\Domain\Result;

/**
 * RequestGradeUnlock — Giảng viên gửi yêu cầu mở khóa bảng điểm đã chốt sổ.
 */
class RequestGradeUnlock
{
    private GradeRepositoryInterface $gradeRepo;

    public function __construct(
        GradeRepositoryInterface $gradeRepo,
        private readonly DefenseCouncilGatewayInterface $defenseCouncilGateway
    ) {
        $this->gradeRepo = $gradeRepo;
    }

    public function execute(int $registrationId, int $actorLecturerId, string $reason): Result
    {
        if ($registrationId <= 0 || $actorLecturerId <= 0) {
            return Result::failure('Dữ liệu yêu cầu không hợp lệ.');
        }

        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            return Result::failure('Lý do yêu cầu mở khóa không được để trống.');
        }

        $meta = $this->gradeRepo->getRegistrationEvaluationMetadata($registrationId);
        if (!$meta) {
            return Result::failure('Không tìm thấy bản đăng ký.');
        }

        $isSupervisor = ((int)$meta['lecturer_id'] === $actorLecturerId);
        $isCouncil = $this->defenseCouncilGateway->isLecturerInCouncil($registrationId, $actorLecturerId);

        if (!$isSupervisor && !$isCouncil) {
            return Result::failure('Bạn không có quyền yêu cầu mở khóa cho đề tài này.');
        }

        $grade = $this->gradeRepo->findByRegistrationId($registrationId);
        if (!$grade || !$grade->getGradingStatus()->isFinalized()) {
            return Result::failure('Bảng điểm hiện không ở trạng thái chốt sổ (không cần mở khóa).');
        }

        return Result::success([
            'registration_id' => $registrationId,
            'lecturer_id' => $actorLecturerId,
            'reason' => $trimmedReason,
            'message' => 'Yêu cầu mở khóa đã được ghi nhận và gửi tới Trưởng khoa.',
        ]);
    }
}
