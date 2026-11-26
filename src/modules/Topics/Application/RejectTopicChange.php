<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Topics\Application;

use SmartThesis\Modules\Topics\Domain\TopicChangeRequestRepositoryInterface;
use SmartThesis\Modules\Topics\Domain\TopicWorkflowRepositoryInterface;
use SmartThesis\Shared\Domain\Result;

/**
 * RejectTopicChange — Use Case: Giảng viên từ chối đơn xin điều chỉnh tên đề tài của sinh viên.
 */
class RejectTopicChange
{
    public function __construct(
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

        $reg = $this->workflowRepository->findRegistration($request->getRegistrationId());
        if (!$reg || (int)$reg['lecturer_id'] !== $lecturerId) {
            return Result::failure("Bạn không có quyền quản lý đơn yêu cầu này.");
        }

        try {
            $request->reject();
            $this->changeRepository->save($request);

            if (class_exists(\AuditService::class)) {
                \AuditService::log(
                    'REJECT_TOPIC_CHANGE',
                    'topic_change_requests',
                    $requestId,
                    ['status' => 'pending'],
                    ['status' => 'rejected', 'lecturer_id' => $lecturerId]
                );
            }

            return Result::success([
                'request_id' => $requestId,
                'request'    => $request,
            ]);
        } catch (\Throwable $e) {
            return Result::failure("Lỗi hệ thống khi từ chối điều chỉnh: " . $e->getMessage());
        }
    }
}
