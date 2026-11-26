<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Topics\Domain;

use DateTimeImmutable;
use InvalidArgumentException;
use SmartThesis\Shared\Domain\BaseEntity;

/**
 * Topic — Thực thể Đề tài tốt nghiệp (Khóa luận / Đồ án / Thực tập tốt nghiệp).
 */
class Topic extends BaseEntity
{
    private string $title;
    private string $description;
    private int $maxSlots;
    private int $lecturerId;
    private ?int $creatorId;
    private TopicSource $source;
    private TopicStatus $status;
    private TopicApprovalStatus $approvalStatus;
    private TopicType $type;
    private ?string $rejectionReason;
    private ?string $descriptionVector;
    private ?DateTimeImmutable $deletedAt;
    private bool $isDeleted;
    private ?int $courseId;
    private ?int $sectionId;

    public function __construct(
        ?int $id,
        string $title,
        string $description,
        int $lecturerId,
        int $maxSlots = 1,
        ?int $creatorId = null,
        ?TopicSource $source = null,
        ?TopicStatus $status = null,
        ?TopicApprovalStatus $approvalStatus = null,
        ?TopicType $type = null,
        ?string $rejectionReason = null,
        ?string $descriptionVector = null,
        ?DateTimeImmutable $createdAt = null,
        ?DateTimeImmutable $deletedAt = null,
        bool $isDeleted = false,
        ?int $courseId = null,
        ?int $sectionId = null
    ) {
        parent::__construct($id, $createdAt);

        $trimmedTitle = trim($title);
        if ($trimmedTitle === '') {
            throw new InvalidArgumentException("Tiêu đề đề tài không được để trống.");
        }
        if (mb_strlen($trimmedTitle) > 255) {
            throw new InvalidArgumentException("Tiêu đề đề tài không được vượt quá 255 ký tự.");
        }

        $trimmedDesc = trim($description);
        if ($trimmedDesc === '') {
            throw new InvalidArgumentException("Mô tả đề tài không được để trống.");
        }

        if ($maxSlots < 1) {
            throw new InvalidArgumentException("Số lượng slot sinh viên tối đa phải lớn hơn hoặc bằng 1.");
        }

        if ($lecturerId <= 0) {
            throw new InvalidArgumentException("ID giảng viên hướng dẫn không hợp lệ.");
        }

        $this->title = $trimmedTitle;
        $this->description = $trimmedDesc;
        $this->lecturerId = $lecturerId;
        $this->maxSlots = $maxSlots;
        $this->creatorId = $creatorId;
        $this->source = $source ?? new TopicSource(TopicSource::LECTURER);
        $this->status = $status ?? new TopicStatus(TopicStatus::OPEN);
        $this->approvalStatus = $approvalStatus ?? new TopicApprovalStatus(TopicApprovalStatus::APPROVED);
        $this->type = $type ?? new TopicType(TopicType::THESIS);
        $this->rejectionReason = $rejectionReason;
        $this->descriptionVector = $descriptionVector;
        $this->deletedAt = $deletedAt;
        $this->isDeleted = $isDeleted || ($deletedAt !== null);
        $this->courseId = ($courseId !== null && $courseId > 0) ? $courseId : null;
        $this->sectionId = ($sectionId !== null && $sectionId > 0) ? $sectionId : null;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): self
    {
        $trimmed = trim($title);
        if ($trimmed === '') {
            throw new InvalidArgumentException("Tiêu đề đề tài không được để trống.");
        }
        $this->title = $trimmed;
        $this->markAsUpdated();
        return $this;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): self
    {
        $trimmed = trim($description);
        if ($trimmed === '') {
            throw new InvalidArgumentException("Mô tả đề tài không được để trống.");
        }
        $this->description = $trimmed;
        $this->markAsUpdated();
        return $this;
    }

    public function getMaxSlots(): int
    {
        return $this->maxSlots;
    }

    public function setMaxSlots(int $slots): self
    {
        if ($slots < 1) {
            throw new InvalidArgumentException("Số lượng slot phải lớn hơn hoặc bằng 1.");
        }
        $this->maxSlots = $slots;
        $this->markAsUpdated();
        return $this;
    }

    public function getLecturerId(): int
    {
        return $this->lecturerId;
    }

    public function setLecturerId(int $lecturerId): self
    {
        if ($lecturerId <= 0) {
            throw new InvalidArgumentException("ID giảng viên không hợp lệ.");
        }
        $this->lecturerId = $lecturerId;
        $this->markAsUpdated();
        return $this;
    }

    public function getCreatorId(): ?int
    {
        return $this->creatorId;
    }

    public function getSource(): TopicSource
    {
        return $this->source;
    }

    public function getStatus(): TopicStatus
    {
        return $this->status;
    }

    public function getApprovalStatus(): TopicApprovalStatus
    {
        return $this->approvalStatus;
    }

    public function getType(): TopicType
    {
        return $this->type;
    }

    public function setType(TopicType $type): self
    {
        $this->type = $type;
        $this->markAsUpdated();
        return $this;
    }

    public function getRejectionReason(): ?string
    {
        return $this->rejectionReason;
    }

    public function getDescriptionVector(): ?string
    {
        return $this->descriptionVector;
    }

    public function setDescriptionVector(?string $vector): self
    {
        $this->descriptionVector = $vector;
        $this->markAsUpdated();
        return $this;
    }

    public function getDeletedAt(): ?DateTimeImmutable
    {
        return $this->deletedAt;
    }

    public function isDeleted(): bool
    {
        return $this->isDeleted;
    }

    public function isOpen(): bool
    {
        return $this->status->isOpen() && $this->approvalStatus->isApproved() && !$this->isDeleted;
    }

    public function isApproved(): bool
    {
        return $this->approvalStatus->isApproved();
    }

    public function isPending(): bool
    {
        return $this->approvalStatus->isPending();
    }

    public function isRejected(): bool
    {
        return $this->approvalStatus->isRejected();
    }

    public function isThesis(): bool
    {
        return $this->type->isThesis();
    }

    public function isInternship(): bool
    {
        return $this->type->isInternship();
    }

    public function isCourseProject(): bool
    {
        return $this->type->isCourseProject();
    }

    public function isGraduationCapstone(): bool
    {
        return $this->type->isGraduationCapstone();
    }

    public function getCourseId(): ?int
    {
        return $this->courseId;
    }

    public function setCourseId(?int $courseId): self
    {
        $this->courseId = ($courseId !== null && $courseId > 0) ? $courseId : null;
        $this->markAsUpdated();
        return $this;
    }

    public function getSectionId(): ?int
    {
        return $this->sectionId;
    }

    public function setSectionId(?int $sectionId): self
    {
        $this->sectionId = ($sectionId !== null && $sectionId > 0) ? $sectionId : null;
        $this->markAsUpdated();
        return $this;
    }

    public function open(): self
    {
        $this->status = new TopicStatus(TopicStatus::OPEN);
        $this->markAsUpdated();
        return $this;
    }

    public function close(): self
    {
        $this->status = new TopicStatus(TopicStatus::CLOSED);
        $this->markAsUpdated();
        return $this;
    }

    public function approve(): self
    {
        $this->approvalStatus = new TopicApprovalStatus(TopicApprovalStatus::APPROVED);
        $this->rejectionReason = null;
        $this->markAsUpdated();
        return $this;
    }

    public function reject(string $reason): self
    {
        $this->approvalStatus = new TopicApprovalStatus(TopicApprovalStatus::REJECTED);
        $this->rejectionReason = trim($reason);
        $this->markAsUpdated();
        return $this;
    }

    public function softDelete(): self
    {
        $this->deletedAt = new DateTimeImmutable();
        $this->isDeleted = true;
        $this->markAsUpdated();
        return $this;
    }

    /**
     * Nghiệp vụ tách nhánh đề tài (Clone Branching).
     * Tạo một đề tài nhánh mới đóng ('closed') với tiêu đề cá nhân hóa cho sinh viên.
     */
    public function branch(string $newTitle, ?int $studentId = null): self
    {
        return new self(
            null,
            $newTitle,
            $this->description,
            $this->lecturerId,
            1,
            $studentId ?? $this->creatorId,
            $this->source,
            new TopicStatus(TopicStatus::CLOSED),
            new TopicApprovalStatus(TopicApprovalStatus::APPROVED),
            $this->type,
            null,
            $this->descriptionVector,
            null,
            null,
            false,
            $this->courseId,
            $this->sectionId
        );
    }

    public function toArray(): array
    {
        return array_merge(parent::toArray(), [
            'title'              => $this->title,
            'description'        => $this->description,
            'max_slots'          => $this->maxSlots,
            'lecturer_id'        => $this->lecturerId,
            'creator_id'         => $this->creatorId,
            'source'             => $this->source->getValue(),
            'status'             => $this->status->getValue(),
            'approval_status'    => $this->approvalStatus->getValue(),
            'rejection_reason'   => $this->rejectionReason,
            'type'               => $this->type->getValue(),
            'course_id'          => $this->courseId,
            'section_id'         => $this->sectionId,
            'description_vector' => $this->descriptionVector,
            'deleted_at'         => $this->deletedAt?->format('Y-m-d H:i:s'),
            'is_deleted'         => $this->isDeleted,
            'is_open'            => $this->isOpen(),
        ]);
    }
}
