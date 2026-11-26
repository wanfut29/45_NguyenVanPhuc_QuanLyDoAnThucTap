<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Topics\Application;

use DateTime;
use InvalidArgumentException;
use SmartThesis\Modules\Topics\Domain\TopicRepositoryInterface;
use SmartThesis\Modules\Topics\Domain\TopicTransferRequest;
use SmartThesis\Modules\Topics\Domain\TopicTransferRequestRepositoryInterface;
use SmartThesis\Modules\Topics\Domain\TopicWorkflowRepositoryInterface;
use SmartThesis\Shared\Domain\Result;

/**
 * RequestTopicTransfer — Use Case: Sinh viên xin chuyển nhóm đề tài / đổi Giảng viên hướng dẫn.
 *
 * Ràng buộc nghiệp vụ:
 * - Cửa sổ thời hạn 28 ngày kể từ ngày bắt đầu đợt đồ án (start_date).
 * - Không cho phép tạo đơn mới nếu đang có đơn chờ duyệt.
 * - Đề tài mới phải tồn tại và đang mở ('open').
 */
class RequestTopicTransfer
{
    public function __construct(
        private readonly TopicRepositoryInterface $topicRepository,
        private readonly TopicTransferRequestRepositoryInterface $transferRepository,
        private readonly TopicWorkflowRepositoryInterface $workflowRepository
    ) {
    }

    public function execute(int $registrationId, int $newTopicId, string $reason): Result
    {
        if ($registrationId <= 0 || $newTopicId <= 0) {
            return Result::failure("Thông tin đề tài hoặc đăng ký không hợp lệ.");
        }

        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            return Result::failure("Vui lòng nhập lý do xin chuyển đề tài.");
        }

        // 1. Kiểm tra registration hiện hành
        $reg = $this->workflowRepository->findRegistration($registrationId);
        if (!$reg || !in_array((string)($reg['status'] ?? ''), ['approved', 'in_progress'], true)) {
            return Result::failure("Bạn chưa có đăng ký đề tài được duyệt chính thức để chuyển.");
        }
        if ((string)($reg['grading_status'] ?? '') === 'finalized') {
            return Result::failure("Hồ sơ đã chốt điểm; không thể xin chuyển đề tài.");
        }
        if (!empty($reg['has_active_defense'])) {
            return Result::failure("Đã có lịch bảo vệ hoặc hội đồng đang hoạt động; không thể xin chuyển đề tài.");
        }

        // 2. Kiểm tra giới hạn 28 ngày
        if (!empty($reg['start_date'])) {
            $startDate = new DateTime((string)$reg['start_date']);
            $now = new DateTime();
            if ($now >= $startDate) {
                $days = $startDate->diff($now)->days;
                if ($days > 28) {
                    return Result::failure("Đã quá thời hạn cho phép chuyển đổi đề tài (tối đa 28 ngày từ ngày bắt đầu).");
                }
            }
        }

        // 3. Kiểm tra đơn pending
        $pending = $this->transferRepository->findPendingByRegistrationId($registrationId);
        if ($pending !== null) {
            return Result::failure("Bạn đã có 1 đơn xin đổi đề tài đang chờ duyệt. Không thể tạo thêm!");
        }

        // 4. Kiểm tra đề tài mới
        $oldTopic = $this->topicRepository->findById((int)$reg['topic_id']);
        $newTopic = $this->topicRepository->findById($newTopicId);
        if (!$newTopic || !$newTopic->isOpen()) {
            return Result::failure("Đề tài mới không khả dụng hoặc đã đóng.");
        }

        if ($newTopic->getId() === (int)$reg['topic_id']) {
            return Result::failure("Đề tài mới không được trùng với đề tài hiện tại bạn đang làm.");
        }

        if ($oldTopic && $newTopic->getType()->getValue() !== $oldTopic->getType()->getValue()) {
            return Result::failure("Đề tài mới phải thuộc cùng phân hệ (Khóa luận / Thực tập / Đồ án học phần) với đề tài hiện tại.");
        }

        $oldSectionId = isset($reg['section_id']) && $reg['section_id'] !== null ? (int)$reg['section_id'] : null;
        $newSectionId = $newTopic->getSectionId();
        if ($oldSectionId !== $newSectionId) {
            return Result::failure("Không thể chuyển đổi chéo giữa đề tài tốt nghiệp và lớp học phần.");
        }

        $roundId = isset($reg['round_id']) && (int)$reg['round_id'] > 0 ? (int)$reg['round_id'] : null;
        if ($oldSectionId === null
            && $roundId !== null
            && method_exists($this->workflowRepository, 'hasTopicOfferingForRound')
            && !$this->workflowRepository->hasTopicOfferingForRound($newTopicId, $roundId)) {
            $hasAny = !method_exists($this->workflowRepository, 'topicHasAnyOffering')
                || $this->workflowRepository->topicHasAnyOffering($newTopicId);
            if ($hasAny) {
                return Result::failure("Đề tài mới không thuộc đợt đăng ký hiện tại của bạn.");
            }
        }

        try {
            $transferRequest = new TopicTransferRequest(
                null,
                $registrationId,
                (int)$reg['topic_id'],
                $newTopicId,
                (int)$reg['lecturer_id'],
                $newTopic->getLecturerId(),
                $trimmedReason,
                'pending',
                'pending',
                'pending'
            );

            $id = $this->transferRepository->save($transferRequest);

            return Result::success([
                'id'      => $id,
                'request' => $this->transferRepository->findById($id) ?? $transferRequest,
            ]);
        } catch (InvalidArgumentException $e) {
            return Result::failure($e->getMessage());
        } catch (\Throwable $e) {
            return Result::failure("Lỗi tạo đơn chuyển đề tài: " . $e->getMessage());
        }
    }
}
