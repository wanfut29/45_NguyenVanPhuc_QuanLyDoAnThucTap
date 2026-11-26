<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Application;

use SmartThesis\Modules\Evaluation\Domain\DefenseCouncilGatewayInterface;
use SmartThesis\Modules\Evaluation\Domain\GradeRepositoryInterface;
use SmartThesis\Shared\Domain\Result;

/**
 * AuthorizeEvaluationFileDownload — Kiểm soát truy cập tệp hậu bảo vệ và tài liệu đánh giá (Fail-Closed RBAC).
 */
class AuthorizeEvaluationFileDownload
{
    private GradeRepositoryInterface $gradeRepo;

    public function __construct(
        GradeRepositoryInterface $gradeRepo,
        private readonly DefenseCouncilGatewayInterface $defenseCouncilGateway
    ) {
        $this->gradeRepo = $gradeRepo;
    }

    public function execute(
        int $registrationId,
        int $actorId,
        array $actorRoles,
        string $fileType = 'post_defense'
    ): Result {
        if ($registrationId <= 0 || $actorId <= 0) {
            return Result::failure('Tham số xác thực tệp không hợp lệ.');
        }

        $meta = $this->gradeRepo->getRegistrationEvaluationMetadata($registrationId);
        if (!$meta) {
            return Result::failure('Không tìm thấy hồ sơ đăng ký tương ứng với tệp.');
        }

        $isAdminOrDean = in_array('admin', $actorRoles, true) 
                      || in_array('dean', $actorRoles, true) 
                      || in_array('secretary', $actorRoles, true)
                      || in_array('academic_staff', $actorRoles, true)
                      || in_array('it_admin', $actorRoles, true);

        if ($isAdminOrDean) {
            return Result::success(['authorized' => true, 'role' => 'admin_or_dean']);
        }

        // 1. Sinh viên sở hữu
        if ((int)$meta['student_id'] === $actorId) {
            return Result::success(['authorized' => true, 'role' => 'student_owner']);
        }

        // 2. Cán bộ hướng dẫn
        if ((int)$meta['lecturer_id'] === $actorId) {
            return Result::success(['authorized' => true, 'role' => 'supervisor']);
        }

        // 3. Thành viên hội đồng
        if ($this->defenseCouncilGateway->isLecturerInCouncil($registrationId, $actorId)) {
            return Result::success(['authorized' => true, 'role' => 'council_member']);
        }

        // Fail-Closed
        return Result::failure('Từ chối truy cập: Bạn không có quyền truy cập hoặc tải tệp này.');
    }
}
