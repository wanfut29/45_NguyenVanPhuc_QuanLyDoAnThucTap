<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Topics\Domain;

use DateTimeImmutable;
use InvalidArgumentException;
use SmartThesis\Shared\Domain\BaseEntity;

/**
 * TopicTransferRequest — Thực thể Đơn xin chuyển nhóm đề tài / đổi Giảng viên hướng dẫn.
 */
class TopicTransferRequest extends BaseEntity
{
    private int $registrationId;
    private int $oldTopicId;
    private int $newTopicId;
    private int $oldLecturerId;
    private int $newLecturerId;
    private string $reason;
    private string $oldLecturerStatus; // 'pending', 'approved', 'rejected'
    private string $newLecturerStatus; // 'pending', 'approved', 'rejected'
    private string $finalStatus;       // 'pending', 'approved', 'rejected'

    public function __construct(
        ?int $id,
        int $registrationId,
        int $oldTopicId,
        int $newTopicId,
        int $oldLecturerId,
        int $newLecturerId,
        string $reason,
        string $oldLecturerStatus = 'pending',
        string $newLecturerStatus = 'pending',
        string $finalStatus = 'pending',
        ?DateTimeImmutable $createdAt = null
    ) {
        parent::__construct($id, $createdAt);

        if ($registrationId <= 0 || $oldTopicId <= 0 || $newTopicId <= 0 || $oldLecturerId <= 0 || $newLecturerId <= 0) {
            throw new InvalidArgumentException("Thông tin ID tham chiếu trong đơn chuyển đổi không hợp lệ.");
        }

        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw new InvalidArgumentException("Lý do xin chuyển đề tài không được để trống.");
        }

        $this->registrationId = $registrationId;
        $this->oldTopicId = $oldTopicId;
        $this->newTopicId = $newTopicId;
        $this->oldLecturerId = $oldLecturerId;
        $this->newLecturerId = $newLecturerId;
        $this->reason = $trimmedReason;
        $this->oldLecturerStatus = strtolower(trim($oldLecturerStatus));
        $this->newLecturerStatus = strtolower(trim($newLecturerStatus));
        $this->finalStatus = strtolower(trim($finalStatus));
    }

    public function getRegistrationId(): int
    {
        return $this->registrationId;
    }

    public function getOldTopicId(): int
    {
        return $this->oldTopicId;
    }

    public function getNewTopicId(): int
    {
        return $this->newTopicId;
    }

    public function getOldLecturerId(): int
    {
        return $this->oldLecturerId;
    }

    public function getNewLecturerId(): int
    {
        return $this->newLecturerId;
    }

    public function getReason(): string
    {
        return $this->reason;
    }

    public function getOldLecturerStatus(): string
    {
        return $this->oldLecturerStatus;
    }

    public function getNewLecturerStatus(): string
    {
        return $this->newLecturerStatus;
    }

    public function getFinalStatus(): string
    {
        return $this->finalStatus;
    }

    public function isPending(): bool
    {
        return $this->finalStatus === 'pending';
    }

    public function isFullyApproved(): bool
    {
        return $this->finalStatus === 'approved';
    }

    public function isRejected(): bool
    {
        return $this->finalStatus === 'rejected';
    }

    /**
     * Giảng viên cũ đồng ý nhả nhóm (Bước 1).
     */
    public function approveLeave(): self
    {
        $this->oldLecturerStatus = 'approved';
        $this->markAsUpdated();
        return $this;
    }

    /**
     * Giảng viên cũ từ chối cho chuyển (Đơn bị hủy ngay lập tức).
     */
    public function rejectLeave(): self
    {
        $this->oldLecturerStatus = 'rejected';
        $this->finalStatus = 'rejected';
        $this->markAsUpdated();
        return $this;
    }

    /**
     * Giảng viên mới đồng ý tiếp nhận (Bước 2 hoàn tất).
     */
    public function approveJoin(): self
    {
        if ($this->oldLecturerStatus !== 'approved') {
            throw new \DomainException("Giảng viên cũ chưa phê duyệt nhả nhóm.");
        }
        $this->newLecturerStatus = 'approved';
        $this->finalStatus = 'approved';
        $this->markAsUpdated();
        return $this;
    }

    /**
     * Giảng viên mới từ chối tiếp nhận.
     */
    public function rejectJoin(): self
    {
        $this->newLecturerStatus = 'rejected';
        $this->finalStatus = 'rejected';
        $this->markAsUpdated();
        return $this;
    }

    public function toArray(): array
    {
        return array_merge(parent::toArray(), [
            'registration_id'     => $this->registrationId,
            'old_topic_id'        => $this->oldTopicId,
            'new_topic_id'        => $this->newTopicId,
            'old_lecturer_id'     => $this->oldLecturerId,
            'new_lecturer_id'     => $this->newLecturerId,
            'reason'              => $this->reason,
            'old_lecturer_status' => $this->oldLecturerStatus,
            'new_lecturer_status' => $this->newLecturerStatus,
            'final_status'        => $this->finalStatus,
        ]);
    }
}
