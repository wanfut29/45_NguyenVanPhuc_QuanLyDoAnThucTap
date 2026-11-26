<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Submission\Domain;

/**
 * Value Object representing a minimal registration context required by Submission workflows.
 */
class RegistrationSummary
{
    public function __construct(
        private readonly int $id,
        private readonly int $studentId,
        private readonly int $topicId,
        private readonly int $lecturerId,
        private readonly string $status,
        private readonly ?string $topicType = null,
        private readonly ?int $sectionId = null,
        private readonly ?int $groupId = null,
        private readonly bool $requireOutline = true,
        private readonly string $gradingStatus = 'pending'
    ) {
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getStudentId(): int
    {
        return $this->studentId;
    }

    public function getTopicId(): int
    {
        return $this->topicId;
    }

    public function getLecturerId(): int
    {
        return $this->lecturerId;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getTopicType(): ?string
    {
        return $this->topicType;
    }

    public function getSectionId(): ?int
    {
        return $this->sectionId;
    }

    public function getGroupId(): ?int
    {
        return $this->groupId;
    }

    public function requiresOutline(): bool
    {
        return $this->requireOutline;
    }

    public function getGradingStatus(): string
    {
        return $this->gradingStatus;
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isFinalized(): bool
    {
        return $this->gradingStatus === 'finalized' || $this->status === 'completed';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isInProgress(): bool
    {
        return $this->status === 'in_progress';
    }

    public function isActiveInternship(): bool
    {
        return $this->status === 'in_progress' && $this->topicType === 'internship';
    }

    public function isEligibleForActiveSubmissionWork(): bool
    {
        return $this->isApproved() || $this->isActiveInternship();
    }
}
