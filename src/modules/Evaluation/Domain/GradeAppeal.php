<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Domain;

use DateTimeImmutable;
use DomainException;
use InvalidArgumentException;
use SmartThesis\Shared\Domain\BaseEntity;

/**
 * GradeAppeal — Thực thể Đơn phúc khảo điểm số của Sinh viên.
 *
 * CSDL: `grade_appeals`
 */
class GradeAppeal extends BaseEntity
{
    private int $registrationId;
    private int $studentId;
    private string $reason;
    private ?string $deanComment;
    private AppealStatus $status;

    public function __construct(
        ?int $id,
        int $registrationId,
        int $studentId,
        string $reason,
        ?string $deanComment = null,
        ?AppealStatus $status = null,
        ?DateTimeImmutable $createdAt = null
    ) {
        parent::__construct($id, $createdAt);

        if ($registrationId <= 0) {
            throw new InvalidArgumentException("Registration ID phải là số nguyên dương hợp lệ.");
        }
        if ($studentId <= 0) {
            throw new InvalidArgumentException("Student ID phải là số nguyên dương hợp lệ.");
        }

        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw new InvalidArgumentException("Lý do khiếu nại không được để trống.");
        }

        $this->registrationId = $registrationId;
        $this->studentId = $studentId;
        $this->reason = $trimmedReason;
        $this->deanComment = $deanComment !== null ? trim($deanComment) : null;
        $this->status = $status ?? new AppealStatus(AppealStatus::PENDING);
    }

    /**
     * Trưởng khoa giải quyết đơn khiếu nại (Approve hoặc Reject).
     */
    public function resolve(string $deanComment, AppealStatus $targetStatus): void
    {
        if (!$this->status->canTransitionTo($targetStatus)) {
            throw new DomainException(
                "Không thể chuyển đổi trạng thái đơn khiếu nại từ '{$this->status->getValue()}' sang '{$targetStatus->getValue()}'."
            );
        }

        $this->deanComment = trim($deanComment);
        $this->status = $targetStatus;
    }

    public function getRegistrationId(): int
    {
        return $this->registrationId;
    }

    public function getStudentId(): int
    {
        return $this->studentId;
    }

    public function getReason(): string
    {
        return $this->reason;
    }

    public function getDeanComment(): ?string
    {
        return $this->deanComment;
    }

    public function getStatus(): AppealStatus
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
            'id' => $this->id,
            'registration_id' => $this->registrationId,
            'student_id' => $this->studentId,
            'reason' => $this->reason,
            'dean_comment' => $this->deanComment,
            'status' => $this->status->getValue(),
            'created_at' => $this->createdAt?->format('Y-m-d H:i:s'),
        ];
    }
}
