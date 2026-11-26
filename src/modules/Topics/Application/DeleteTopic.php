<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Topics\Application;

use SmartThesis\Modules\Topics\Domain\TopicRepositoryInterface;
use SmartThesis\Shared\Domain\Result;

/**
 * DeleteTopic — Use Case: Giảng viên xóa mềm đề tài của mình (Milestone 4.1).
 *
 * Ràng buộc nghiệp vụ:
 * - Đề tài phải tồn tại và chưa bị xóa mềm.
 * - Giảng viên phải là người sở hữu đề tài (lecturer_id === $lecturerId).
 * - Đề tài không có sinh viên đang đăng ký hoặc đang thực hiện (status IN 'pending', 'approved').
 */
class DeleteTopic
{
    private TopicRepositoryInterface $topicRepository;

    public function __construct(TopicRepositoryInterface $topicRepository)
    {
        $this->topicRepository = $topicRepository;
    }

    public function execute(int $topicId, int $lecturerId): Result
    {
        if ($topicId <= 0 || $lecturerId <= 0) {
            return Result::failure("Thông tin đề tài hoặc giảng viên không hợp lệ.");
        }

        $topic = $this->topicRepository->findById($topicId);
        if (!$topic) {
            return Result::failure("Không tìm thấy đề tài ID: {$topicId}");
        }

        // Kiểm tra quyền sở hữu của giảng viên (Authorization / Ownership)
        if ($topic->getLecturerId() !== $lecturerId) {
            return Result::failure("Bạn không có quyền thao tác trên đề tài này.");
        }

        // Kiểm tra xem đề tài có sinh viên đang đăng ký hoặc đang thực hiện không
        $activeCount = $this->topicRepository->countActiveStudentsOnTopic($topicId);
        if ($activeCount > 0) {
            return Result::failure("Không thể xóa! Đề tài này đang có {$activeCount} sinh viên đang đăng ký hoặc thực hiện.");
        }

        try {
            // Cập nhật Domain entity state
            $topic->softDelete();

            // Thực thi xóa mềm thông qua Repository
            $deleted = $this->topicRepository->softDelete($topicId, $lecturerId);
            if (!$deleted) {
                return Result::failure("Không thể xóa đề tài khỏi hệ thống.");
            }

            // Ghi nhận Audit Log nếu class AuditService tồn tại
            if (class_exists(\AuditService::class)) {
                \AuditService::log(
                    'SOFT_DELETE_TOPIC',
                    'topics',
                    $topicId,
                    ['is_deleted' => 0],
                    ['is_deleted' => 1, 'lecturer_id' => $lecturerId]
                );
            }

            return Result::success([
                'topic_id'    => $topicId,
                'lecturer_id' => $lecturerId,
                'topic'       => $topic,
            ]);
        } catch (\Throwable $e) {
            return Result::failure("Lỗi hệ thống khi xóa đề tài: " . $e->getMessage());
        }
    }
}
