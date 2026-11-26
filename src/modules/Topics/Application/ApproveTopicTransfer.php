<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Topics\Application;

use SmartThesis\Modules\Topics\Domain\TopicTransferRequestRepositoryInterface;
use SmartThesis\Modules\Topics\Domain\TopicWorkflowRepositoryInterface;
use SmartThesis\Shared\Domain\Result;

/**
 * ApproveTopicTransfer — Use Case: Điều phối quy trình duyệt 2 bước chuyển nhóm / đổi GVHD.
 *
 * - Bước 1 (leave): GV cũ đồng ý hoặc từ chối nhả nhóm.
 * - Bước 2 (join): Sau khi bước 1 thông qua, GV mới đồng ý tiếp nhận hoặc từ chối kết nạp.
 */
class ApproveTopicTransfer
{
    public function __construct(
        private readonly TopicTransferRequestRepositoryInterface $transferRepository,
        private readonly TopicWorkflowRepositoryInterface $workflowRepository
    ) {
    }

    public function execute(int $requestId, int $lecturerId, string $phase, string $action): Result
    {
        $request = $this->transferRepository->findById($requestId);
        if (!$request) {
            return Result::failure("Không tìm thấy đơn chuyển đổi ID: {$requestId}");
        }

        try {
            $moveRegistration = false;
            if ($phase === 'leave') {
                if ($request->getOldLecturerId() !== $lecturerId || $request->getOldLecturerStatus() !== 'pending') {
                    return Result::failure("Bạn không có quyền hoặc đơn này đã qua bước xử lý nhả nhóm.");
                }

                if ($action === 'approve') {
                    $request->approveLeave();
                    $msg = "Đã đồng ý nhả nhóm. Đơn đã được chuyển sang Giảng viên đích phê duyệt tiếp nhận.";
                } else {
                    $request->rejectLeave();
                    $msg = "Đã từ chối cho sinh viên chuyển nhóm.";
                }
            } elseif ($phase === 'join') {
                if ($request->getNewLecturerId() !== $lecturerId || $request->getOldLecturerStatus() !== 'approved' || $request->getNewLecturerStatus() !== 'pending') {
                    return Result::failure("Không hợp lệ hoặc đơn chưa được giảng viên cũ phê duyệt nhả nhóm.");
                }

                if ($action === 'approve') {
                    $request->approveJoin();
                    $moveRegistration = true;
                    $msg = "Đã kết nạp sinh viên thành công vào đề tài mới.";
                } else {
                    $request->rejectJoin();
                    $msg = "Đã từ chối kết nạp sinh viên vào đề tài.";
                }
            } else {
                return Result::failure("Giai đoạn phê duyệt không hợp lệ: {$phase}");
            }

            $this->workflowRepository->saveTransferDecision($request, $moveRegistration);

            if (class_exists(\AuditService::class)) {
                \AuditService::log(
                    'TRANSFER_TOPIC_DECISION',
                    'topic_transfer_requests',
                    $requestId,
                    ['phase' => $phase],
                    ['action' => $action, 'final_status' => $request->getFinalStatus(), 'lecturer_id' => $lecturerId]
                );
            }

            return Result::success([
                'request_id'   => $requestId,
                'phase'        => $phase,
                'action'       => $action,
                'final_status' => $request->getFinalStatus(),
                'message'      => $msg,
                'request'      => $request,
            ]);
        } catch (\Throwable $e) {
            return Result::failure("Lỗi xử lý duyệt chuyển đề tài: " . $e->getMessage());
        }
    }
}
