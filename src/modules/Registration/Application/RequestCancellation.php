<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Application;

use SmartThesis\Modules\Registration\Domain\CancellationRequest;
use SmartThesis\Modules\Registration\Domain\CancellationRequestRepositoryInterface;
use SmartThesis\Modules\Registration\Domain\RegistrationRepositoryInterface;
use SmartThesis\Modules\Registration\Domain\RegistrationTransactionInterface;
use SmartThesis\Shared\Domain\Result;
use Throwable;

/**
 * RequestCancellation — Use Case: Sinh viên gửi đơn xin rút / hủy đề tài đã được duyệt.
 *
 * TUÂN THỦ NGHIÊM NGẶT RANH GIỚI M5:
 * - Kiểm tra phân quyền: Sinh viên chỉ được gửi yêu cầu cho đề tài của chính mình (IDOR Protection).
 * - Chỉ cho phép hủy đề tài đang ở trạng thái 'approved'.
 * - Kiểm tra trùng lặp (Idempotency): Chặn gửi đơn hủy mới nếu đã có đơn xin hủy đang pending.
 * - Tuyệt đối không xóa vật lý bản ghi và không tự ý chuyển status = 'cancelled' (cần phê duyệt của Quản trị).
 * - Tạo bản ghi trong bảng `cancel_requests`.
 */
class RequestCancellation
{
    private RegistrationRepositoryInterface $registrationRepo;
    private CancellationRequestRepositoryInterface $cancellationRepo;
    private RegistrationTransactionInterface $transaction;

    public function __construct(
        RegistrationRepositoryInterface $registrationRepo,
        CancellationRequestRepositoryInterface $cancellationRepo,
        RegistrationTransactionInterface $transaction
    ) {
        $this->registrationRepo = $registrationRepo;
        $this->cancellationRepo = $cancellationRepo;
        $this->transaction = $transaction;
    }

    public function execute(int $registrationId, int $actorStudentId, string $reason): Result
    {
        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            return Result::failure("Lý do xin rút đề tài không được để trống.");
        }
        if ($registrationId <= 0) {
            return Result::failure("Mã đơn đăng ký không hợp lệ.");
        }
        if ($actorStudentId <= 0) {
            return Result::failure("Mã sinh viên không hợp lệ.");
        }

        $registration = $this->registrationRepo->findById($registrationId);
        if (!$registration) {
            return Result::failure("Không tìm thấy đơn đăng ký với ID: {$registrationId}.");
        }

        // Kiểm tra quyền sở hữu của sinh viên (IDOR Protection)
        if ($registration->getStudentId() !== $actorStudentId) {
            return Result::failure("Sinh viên không có quyền yêu cầu hủy đơn đăng ký của người khác.");
        }

        // Chỉ được nộp đơn xin hủy đối với đề tài đã được duyệt hoặc đang thực hiện (chưa hoàn tất/chốt điểm)
        if (!$registration->isApproved() && !$registration->isInProgress()) {
            return Result::failure("Chỉ có thể nộp đơn xin hủy đối với đề tài đã được phê duyệt chính thức hoặc đang thực hiện.");
        }
        if ($this->registrationRepo->isGradingFinalized($registrationId)) {
            return Result::failure("Hồ sơ đã chốt điểm (finalized); không thể nộp đơn xin hủy.");
        }

        // Kiểm tra trùng lặp đơn hủy đang pending (Idempotency)
        $existingPending = $this->cancellationRepo->findPendingByRegistrationId($registrationId);
        if ($existingPending !== null) {
            return Result::failure("Đã tồn tại đơn xin hủy đang chờ xử lý cho đề tài này.");
        }

        $this->transaction->beginTransaction();
        try {
            $cancelRequest = CancellationRequest::create($registrationId, $trimmedReason);
            $newRequestId = $this->cancellationRepo->save($cancelRequest);

            $this->transaction->commit();

            return Result::success([
                'cancellation_request_id' => $newRequestId,
                'registration_id'         => $registrationId,
                'status'                  => 'pending',
                'reason'                  => $trimmedReason,
            ]);
        } catch (Throwable $e) {
            $this->transaction->rollBack();
            return Result::failure("Gửi yêu cầu hủy đề tài thất bại: " . $e->getMessage());
        }
    }
}
