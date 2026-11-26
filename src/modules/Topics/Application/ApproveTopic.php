<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Topics\Application;

use SmartThesis\Modules\Topics\Domain\TopicRepositoryInterface;
use SmartThesis\Modules\Topics\Domain\TopicWorkflowRepositoryInterface;
use SmartThesis\Shared\Domain\Result;

/**
 * ApproveTopic — Use Case: Khoa / Quản trị viên phê duyệt đề tài do sinh viên đề xuất.
 */
class ApproveTopic
{
    public function __construct(
        private readonly TopicRepositoryInterface $topicRepository,
        private readonly TopicWorkflowRepositoryInterface $workflowRepository
    ) {
    }

    public function execute(int $topicId, int $reviewerId, ?int $studentId = null, ?int $lecturerId = null): Result
    {
        $topic = $this->topicRepository->findById($topicId);
        if (!$topic) {
            return Result::failure("Không tìm thấy đề tài ID: {$topicId}");
        }

        if (!$topic->isPending()) {
            return Result::failure("Đề tài này đã được xử lý (trạng thái: {$topic->getApprovalStatus()->getValue()}).");
        }

        try {
            $topic->approve();
            $topic->close(); // Đề tài sinh viên đề xuất giữ ở trạng thái đóng khỏi kho chung
            $this->workflowRepository->approveTopic($topic, $studentId, $lecturerId);

            // Ghi nhận Audit Log nếu class AuditService tồn tại
            if (class_exists(\AuditService::class)) {
                \AuditService::log(
                    'APPROVE_PROPOSED_TOPIC',
                    'topics',
                    $topicId,
                    ['approval_status' => 'pending'],
                    ['approval_status' => 'approved', 'reviewer_id' => $reviewerId]
                );
            }

            return Result::success([
                'topic_id' => $topicId,
                'topic'    => $this->topicRepository->findById($topicId) ?? $topic,
            ]);
        } catch (\DomainException $e) {
            return Result::failure($e->getMessage());
        } catch (\Throwable $e) {
            return Result::failure("Lỗi khi phê duyệt đề tài: " . $e->getMessage());
        }
    }
}
