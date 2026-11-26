<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Topics\Application;

use InvalidArgumentException;
use SmartThesis\Modules\Topics\Domain\TopicChangeRequest;
use SmartThesis\Modules\Topics\Domain\TopicChangeRequestRepositoryInterface;
use SmartThesis\Modules\Topics\Domain\TopicWorkflowRepositoryInterface;
use SmartThesis\Shared\Domain\Result;

/**
 * RequestTopicChange — Use Case: Sinh viên gửi đơn xin điều chỉnh tên / phạm vi đề tài.
 */
class RequestTopicChange
{
    public function __construct(
        private readonly TopicChangeRequestRepositoryInterface $changeRepository,
        private readonly TopicWorkflowRepositoryInterface $workflowRepository
    ) {
    }

    public function execute(int $registrationId, string $newTitle, string $reason): Result
    {
        if ($registrationId <= 0) {
            return Result::failure("ID đăng ký không hợp lệ.");
        }

        $trimmedTitle = trim($newTitle);
        if ($trimmedTitle === '') {
            return Result::failure("Tiêu đề đề tài mới không được để trống.");
        }

        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            return Result::failure("Lý do điều chỉnh không được để trống.");
        }

        // Kiểm tra đăng ký hợp lệ
        $reg = $this->workflowRepository->findRegistration($registrationId);
        if (!$reg || !in_array((string)($reg['status'] ?? ''), ['approved', 'in_progress'], true)) {
            return Result::failure("Bạn chưa có đề tài được phê duyệt chính thức để điều chỉnh.");
        }
        if ((string)($reg['grading_status'] ?? '') === 'finalized') {
            return Result::failure("Hồ sơ đã chốt điểm; không thể xin điều chỉnh đề tài.");
        }
        if (!empty($reg['has_active_defense'])) {
            return Result::failure("Đã có lịch bảo vệ hoặc hội đồng đang hoạt động; không thể xin điều chỉnh đề tài.");
        }

        // RULE-ACA-03: Chỉ được xin điều chỉnh tên đề tài trong vòng 21 ngày kể từ ngày bắt đầu/phê duyệt
        $anchorDate = $reg['start_date'] ?? ($reg['approved_at'] ?? null);
        if (!empty($anchorDate)) {
            $start = new \DateTimeImmutable((string)$anchorDate);
            $now = new \DateTimeImmutable();
            if ($now >= $start && (int)$start->diff($now)->days > 21) {
                return Result::failure("Đã quá thời hạn 21 ngày kể từ ngày bắt đầu thực hiện (RULE-ACA-03); không thể xin điều chỉnh đề tài.");
            }
        }

        // Kiểm tra đơn pending chống spam
        $pending = $this->changeRepository->findPendingByRegistrationId($registrationId);
        if ($pending !== null) {
            return Result::failure("Bạn đã có 1 đơn đang chờ duyệt. Vui lòng không gửi liên tục!");
        }

        try {
            $request = new TopicChangeRequest(
                null,
                $registrationId,
                $trimmedTitle,
                $trimmedReason,
                'pending'
            );

            $id = $this->changeRepository->save($request);

            return Result::success([
                'id'      => $id,
                'request' => $this->changeRepository->findById($id) ?? $request,
            ]);
        } catch (InvalidArgumentException $e) {
            return Result::failure($e->getMessage());
        } catch (\Throwable $e) {
            return Result::failure("Lỗi gửi đơn điều chỉnh: " . $e->getMessage());
        }
    }
}
