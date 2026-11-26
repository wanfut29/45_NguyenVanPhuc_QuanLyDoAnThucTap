<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Application;

use SmartThesis\Modules\Evaluation\Domain\EvaluationTransactionInterface;
use SmartThesis\Modules\Evaluation\Domain\GradeRepositoryInterface;
use SmartThesis\Modules\Evaluation\Domain\PostDefenseRepositoryInterface;
use SmartThesis\Shared\Domain\Result;

/**
 * SubmitPostDefenseRevision — Sinh viên nộp bản khóa luận chỉnh sửa hậu bảo vệ.
 */
class SubmitPostDefenseRevision
{
    private PostDefenseRepositoryInterface $postDefenseRepo;
    private GradeRepositoryInterface $gradeRepo;
    private EvaluationTransactionInterface $tx;

    public function __construct(
        PostDefenseRepositoryInterface $postDefenseRepo,
        GradeRepositoryInterface $gradeRepo,
        EvaluationTransactionInterface $tx
    ) {
        $this->postDefenseRepo = $postDefenseRepo;
        $this->gradeRepo = $gradeRepo;
        $this->tx = $tx;
    }

    public function execute(int $registrationId, int $actorStudentId, string $filePath): Result
    {
        if ($registrationId <= 0 || $actorStudentId <= 0) {
            return Result::failure('Dữ liệu yêu cầu không hợp lệ.');
        }

        $trimmedPath = trim($filePath);
        if ($trimmedPath === '') {
            return Result::failure('Đường dẫn tệp khóa luận chỉnh sửa không được để trống.');
        }

        // 1. Kiểm tra IDOR — Sinh viên chỉ được nộp bản chỉnh sửa cho đề tài của chính mình
        $meta = $this->gradeRepo->getRegistrationEvaluationMetadata($registrationId);
        if (!$meta) {
            return Result::failure('Không tìm thấy bản đăng ký.');
        }

        if ((int)$meta['student_id'] !== $actorStudentId) {
            return Result::failure('Từ chối truy cập: Bạn không có quyền nộp tệp chỉnh sửa cho sinh viên khác (IDOR).');
        }

        if (($meta['grading_status'] ?? '') !== 'finalized' && ($meta['post_defense_status'] ?? 'not_required') === 'not_required') {
            return Result::failure('Chỉ có thể nộp bản chỉnh sửa hậu bảo vệ sau khi bảng điểm đã chốt hoặc có yêu cầu chỉnh sửa.');
        }

        $this->tx->beginTransaction();
        try {
            $revision = $this->postDefenseRepo->findByRegistrationIdForUpdate($registrationId);
            if (!$revision) {
                $this->tx->rollBack();
                return Result::failure('Không tìm thấy hồ sơ hậu bảo vệ.');
            }

            $revision->submitRevision($trimmedPath);
            $this->postDefenseRepo->save($revision);

            $this->tx->commit();

            return Result::success([
                'registration_id' => $registrationId,
                'post_defense_file' => $revision->getFilePath(),
                'post_defense_status' => $revision->getStatus()->getValue(),
                'message' => 'Nộp bản chỉnh sửa khóa luận thành công. Đang chờ Giáo vụ xác nhận.',
            ]);
        } catch (\Throwable $e) {
            $this->tx->rollBack();
            return Result::failure('Không thể nộp bản chỉnh sửa: ' . $e->getMessage());
        }
    }
}
