<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Topics\Application;

use SmartThesis\Modules\Topics\Domain\TopicChangeRequestRepositoryInterface;
use SmartThesis\Modules\Topics\Domain\TopicRepositoryInterface;
use SmartThesis\Modules\Topics\Domain\TopicWorkflowRepositoryInterface;
use SmartThesis\Shared\Domain\Result;

/**
 * ApproveTopicChange — Use Case: Giảng viên duyệt đơn điều chỉnh và thực thi Clone Branching.
 *
 * Nghiệp vụ cốt lõi:
 * - Tách một nhánh đề tài mới ('closed') kế thừa mô tả và loại từ đề tài gốc.
 * - Trỏ registration của sinh viên sang đề tài nhánh mới.
 * - Bảo tồn đề tài mẫu gốc không bị ghi đè.
 */
class ApproveTopicChange
{
    public function __construct(
        private readonly TopicRepositoryInterface $topicRepository,
        private readonly TopicChangeRequestRepositoryInterface $changeRepository,
        private readonly TopicWorkflowRepositoryInterface $workflowRepository
    ) {
    }

    public function execute(int $requestId, int $lecturerId): Result
    {
        $request = $this->changeRepository->findById($requestId);
        if (!$request) {
            return Result::failure("Không tìm thấy đơn yêu cầu điều chỉnh ID: {$requestId}");
        }

        if (!$request->isPending()) {
            return Result::failure("Yêu cầu này đã được xử lý (trạng thái: {$request->getStatus()}).");
        }

        // Kiểm tra quyền hạn của giảng viên trên registration
        $reg = $this->workflowRepository->findRegistration($request->getRegistrationId());
        if (!$reg || (int)$reg['lecturer_id'] !== $lecturerId) {
            return Result::failure("Bạn không có quyền quản lý đơn yêu cầu này.");
        }
        if (!in_array((string)($reg['status'] ?? ''), ['approved', 'in_progress'], true)) {
            return Result::failure("Đăng ký không ở trạng thái cho phép điều chỉnh đề tài.");
        }
        if ((string)($reg['grading_status'] ?? '') === 'finalized') {
            return Result::failure("Đăng ký đã chốt điểm; không thể phê duyệt điều chỉnh đề tài.");
        }
        if (!empty($reg['has_active_defense'])) {
            return Result::failure("Đã có lịch bảo vệ hoặc hội đồng đang hoạt động; không thể phê duyệt điều chỉnh đề tài.");
        }

        $oldTopic = $this->topicRepository->findById((int)$reg['topic_id']);
        if (!$oldTopic) {
            return Result::failure("Không tìm thấy đề tài gốc.");
        }

        try {
            // 1. Thực thi Clone Branch từ đề tài gốc
            $branchTopic = $oldTopic->branch($request->getNewTitle(), (int)$reg['student_id']);
            $newTopicId = $this->workflowRepository->approveTopicChange($request, $branchTopic);

            // 4. Ghi nhận vết kiểm toán
            if (class_exists(\AuditService::class)) {
                \AuditService::log(
                    'APPROVE_TOPIC_CHANGE',
                    'topic_change_requests',
                    $requestId,
                    ['status' => 'pending'],
                    ['status' => 'approved', 'new_topic_id' => $newTopicId, 'lecturer_id' => $lecturerId]
                );
            }

            return Result::success([
                'request_id'   => $requestId,
                'new_topic_id' => $newTopicId,
                'request'      => $request,
                'branch_topic' => $this->topicRepository->findById($newTopicId) ?? $branchTopic,
            ]);
        } catch (\Throwable $e) {
            return Result::failure("Lỗi hệ thống khi duyệt điều chỉnh đề tài: " . $e->getMessage());
        }
    }
}
