<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Topics\Domain;

use DateTimeImmutable;
use InvalidArgumentException;
use SmartThesis\Shared\Domain\BaseEntity;

/**
 * TopicChangeRequest — Thực thể Đơn xin điều chỉnh tên đề tài tốt nghiệp của sinh viên.
 */
class TopicChangeRequest extends BaseEntity
{
    private int $registrationId;
    private string $newTitle;
    private string $reason;
    private string $status; // 'pending', 'approved', 'rejected'

    public function __construct(
        ?int $id,
        int $registrationId,
        string $newTitle,
        string $reason,
        string $status = 'pending',
        ?DateTimeImmutable $createdAt = null
    ) {
        parent::__construct($id, $createdAt);

        if ($registrationId <= 0) {
            throw new InvalidArgumentException("ID đăng ký đề tài không hợp lệ.");
        }

        $trimmedTitle = trim($newTitle);
        if ($trimmedTitle === '') {
            throw new InvalidArgumentException("Tiêu đề đề tài mới không được để trống.");
        }

        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw new InvalidArgumentException("Lý do xin điều chỉnh đề tài không được để trống.");
        }

        $normalizedStatus = strtolower(trim($status));
        if (!in_array($normalizedStatus, ['pending', 'approved', 'rejected'], true)) {
            throw new InvalidArgumentException("Trạng thái đơn điều chỉnh không hợp lệ: '{$status}'.");
        }

        $this->registrationId = $registrationId;
        $this->newTitle = $trimmedTitle;
        $this->reason = $trimmedReason;
        $this->status = $normalizedStatus;
    }

    public function getRegistrationId(): int
    {
        return $this->registrationId;
    }

    public function getNewTitle(): string
    {
        return $this->newTitle;
    }

    public function getReason(): string
    {
        return $this->reason;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function approve(): self
    {
        $this->status = 'approved';
        $this->markAsUpdated();
        return $this;
    }

    public function reject(): self
    {
        $this->status = 'rejected';
        $this->markAsUpdated();
        return $this;
    }

    public function toArray(): array
    {
        return array_merge(parent::toArray(), [
            'registration_id' => $this->registrationId,
            'new_title'       => $this->newTitle,
            'reason'          => $this->reason,
            'status'          => $this->status,
        ]);
    }
}
