<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Domain;

use DateTimeImmutable;
use DomainException;
use InvalidArgumentException;
use SmartThesis\Shared\Domain\BaseEntity;

/**
 * CancellationRequest — Thực thể Yêu cầu xin rút/hủy đề tài của Sinh viên.
 *
 * Ánh xạ trực tiếp tới bảng `cancel_requests`.
 */
class CancellationRequest extends BaseEntity
{
    private int $registrationId;
    private string $reason;
    private CancellationRequestStatus $status;

    public function __construct(
        ?int $id,
        int $registrationId,
        string $reason,
        CancellationRequestStatus $status,
        ?DateTimeImmutable $createdAt = null
    ) {
        parent::__construct($id, $createdAt);

        if ($registrationId <= 0) {
            throw new InvalidArgumentException("Mã đơn đăng ký (registration_id) phải là số nguyên dương hợp lệ.");
        }

        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw new InvalidArgumentException("Lý do xin rút đề tài không được để trống.");
        }

        $this->registrationId = $registrationId;
        $this->reason = $trimmedReason;
        $this->status = $status;
    }

    /**
     * Tạo mới một yêu cầu xin rút đề tài ở trạng thái pending.
     */
    public static function create(int $registrationId, string $reason): self
    {
        return new self(
            null,
            $registrationId,
            $reason,
            new CancellationRequestStatus(CancellationRequestStatus::PENDING),
            new DateTimeImmutable()
        );
    }

    /**
     * Giáo vụ / Admin phê duyệt đơn xin rút.
     */
    public function approve(): void
    {
        $targetStatus = new CancellationRequestStatus(CancellationRequestStatus::APPROVED);
        if (!$this->status->canTransitionTo($targetStatus)) {
            throw new DomainException(
                "Không thể phê duyệt yêu cầu hủy đang ở trạng thái '{$this->status->getValue()}'. Chỉ yêu cầu 'pending' mới có thể duyệt."
            );
        }
        $this->status = $targetStatus;
    }

    /**
     * Giáo vụ / Admin bác bỏ đơn xin rút.
     */
    public function reject(): void
    {
        $targetStatus = new CancellationRequestStatus(CancellationRequestStatus::REJECTED);
        if (!$this->status->canTransitionTo($targetStatus)) {
            throw new DomainException(
                "Không thể từ chối yêu cầu hủy đang ở trạng thái '{$this->status->getValue()}'. Chỉ yêu cầu 'pending' mới có thể từ chối."
            );
        }
        $this->status = $targetStatus;
    }

    public function getRegistrationId(): int
    {
        return $this->registrationId;
    }

    public function getReason(): string
    {
        return $this->reason;
    }

    public function getStatus(): CancellationRequestStatus
    {
        return $this->status;
    }

    public function isPending(): bool
    {
        return $this->status->isPending();
    }

    public function isApproved(): bool
    {
        return $this->status->isApproved();
    }

    public function isRejected(): bool
    {
        return $this->status->isRejected();
    }

    public function toArray(): array
    {
        return [
            'id'              => $this->id,
            'registration_id' => $this->registrationId,
            'reason'          => $this->reason,
            'status'          => $this->status->getValue(),
            'created_at'      => $this->createdAt?->format('Y-m-d H:i:s'),
        ];
    }
}
