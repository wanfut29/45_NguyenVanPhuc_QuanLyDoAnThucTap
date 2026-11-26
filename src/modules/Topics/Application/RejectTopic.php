<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Topics\Application;

use SmartThesis\Modules\Topics\Domain\TopicRepositoryInterface;
use SmartThesis\Modules\Topics\Domain\TopicWorkflowRepositoryInterface;
use SmartThesis\Shared\Domain\Result;

/**
 * RejectTopic — Use Case: Khoa / Quản trị viên từ chối đề tài sinh viên đề xuất kèm lý do.
 */
class RejectTopic
{
    public function __construct(
        private readonly TopicRepositoryInterface $topicRepository,
        private readonly TopicWorkflowRepositoryInterface $workflowRepository
    ) {
    }

    public function execute(int $topicId, string $reason, int $reviewerId): Result
    {
        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            return Result::failure("Vui lòng cung cấp lý do từ chối đề tài.");
        }

        $topic = $this->topicRepository->findById($topicId);
        if (!$topic) {
            return Result::failure("Không tìm thấy đề tài ID: {$topicId}");
        }

        try {
            $topic->reject($trimmedReason);
            $this->workflowRepository->rejectTopic($topic);

            // Ghi nhận Audit Log
            if (class_exists(\AuditService::class)) {
                \AuditService::log(
                    'REJECT_PROPOSED_TOPIC',
                    'topics',
                    $topicId,
                    ['approval_status' => 'pending'],
                    ['approval_status' => 'rejected', 'reason' => $trimmedReason, 'reviewer_id' => $reviewerId]
                );
            }

            return Result::success([
                'topic_id' => $topicId,
                'reason'   => $trimmedReason,
                'topic'    => $this->topicRepository->findById($topicId) ?? $topic,
            ]);
        } catch (\Throwable $e) {
            return Result::failure("Lỗi khi từ chối đề tài: " . $e->getMessage());
        }
    }
}
