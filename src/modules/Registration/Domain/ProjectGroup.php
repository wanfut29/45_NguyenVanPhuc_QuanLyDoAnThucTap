<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Domain;

use DateTimeImmutable;
use DomainException;
use InvalidArgumentException;
use SmartThesis\Shared\Domain\BaseEntity;

/**
 * ProjectGroup — Thực thể Nhóm thực hiện đồ án học phần (1–4 sinh viên).
 *
 * Ánh xạ trực tiếp tới bảng `project_groups`.
 */
class ProjectGroup extends BaseEntity
{
    public const STATUS_FORMING = 'forming';
    public const STATUS_LOCKED = 'locked';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_DISSOLVED = 'dissolved';

    public const VALID_STATUSES = [
        self::STATUS_FORMING,
        self::STATUS_LOCKED,
        self::STATUS_COMPLETED,
        self::STATUS_DISSOLVED,
    ];

    private int $sectionId;
    private string $groupCode;
    private string $groupName;
    private string $joinCode;
    private int $leaderStudentId;
    private ?int $topicId;
    private int $maxMembers;
    private string $status;

    public function __construct(
        ?int $id,
        int $sectionId,
        string $groupCode,
        string $groupName,
        string $joinCode,
        int $leaderStudentId,
        ?int $topicId = null,
        int $maxMembers = 4,
        string $status = self::STATUS_FORMING,
        ?DateTimeImmutable $createdAt = null,
        ?DateTimeImmutable $updatedAt = null
    ) {
        parent::__construct($id, $createdAt, $updatedAt);

        if ($sectionId <= 0) {
            throw new InvalidArgumentException('Mã lớp học phần (section_id) phải là số nguyên dương hợp lệ.');
        }
        if ($leaderStudentId <= 0) {
            throw new InvalidArgumentException('Mã nhóm trưởng (leader_student_id) phải là số nguyên dương hợp lệ.');
        }

        $normalizedGroupCode = strtoupper(trim($groupCode));
        if ($normalizedGroupCode === '' || mb_strlen($normalizedGroupCode) > 32) {
            throw new InvalidArgumentException('Mã nhóm không hợp lệ (1–32 ký tự).');
        }

        $trimmedName = trim($groupName);
        if ($trimmedName === '' || mb_strlen($trimmedName) > 150) {
            throw new InvalidArgumentException('Tên nhóm không hợp lệ (1–150 ký tự).');
        }

        $normalizedJoinCode = strtoupper(trim($joinCode));
        if ($normalizedJoinCode === '' || mb_strlen($normalizedJoinCode) > 16) {
            throw new InvalidArgumentException('Mã tham gia nhóm không hợp lệ (1–16 ký tự).');
        }

        if ($topicId !== null && $topicId <= 0) {
            throw new InvalidArgumentException('Mã đề tài (topic_id) phải là số nguyên dương hợp lệ.');
        }

        if ($maxMembers < 1 || $maxMembers > 4) {
            throw new InvalidArgumentException('Số thành viên tối đa của nhóm phải nằm trong khoảng 1–4.');
        }

        $normalizedStatus = strtolower(trim($status));
        if (!in_array($normalizedStatus, self::VALID_STATUSES, true)) {
            throw new InvalidArgumentException("Trạng thái nhóm không hợp lệ: '{$status}'.");
        }

        $this->sectionId = $sectionId;
        $this->groupCode = $normalizedGroupCode;
        $this->groupName = $trimmedName;
        $this->joinCode = $normalizedJoinCode;
        $this->leaderStudentId = $leaderStudentId;
        $this->topicId = $topicId;
        $this->maxMembers = $maxMembers;
        $this->status = $normalizedStatus;
    }

    public static function createForming(
        int $sectionId,
        string $groupCode,
        string $groupName,
        string $joinCode,
        int $leaderStudentId,
        int $maxMembers = 4
    ): self {
        $now = new DateTimeImmutable();

        return new self(
            null,
            $sectionId,
            $groupCode,
            $groupName,
            $joinCode,
            $leaderStudentId,
            null,
            $maxMembers,
            self::STATUS_FORMING,
            $now,
            $now
        );
    }

    public function lockWithTopic(int $topicId): void
    {
        if ($topicId <= 0) {
            throw new InvalidArgumentException('Mã đề tài (topic_id) phải là số nguyên dương hợp lệ.');
        }
        if (!$this->isForming()) {
            throw new DomainException(
                "Không thể khóa nhóm với đề tài khi nhóm đang ở trạng thái '{$this->status}'."
            );
        }

        $this->topicId = $topicId;
        $this->status = self::STATUS_LOCKED;
        $this->markAsUpdated();
    }

    public function dissolve(): void
    {
        if ($this->status === self::STATUS_COMPLETED) {
            throw new DomainException('Không thể giải tán nhóm đã hoàn tất đồ án.');
        }

        $this->status = self::STATUS_DISSOLVED;
        $this->topicId = null;
        $this->markAsUpdated();
    }

    public function getSectionId(): int
    {
        return $this->sectionId;
    }

    public function getGroupCode(): string
    {
        return $this->groupCode;
    }

    public function getGroupName(): string
    {
        return $this->groupName;
    }

    public function getJoinCode(): string
    {
        return $this->joinCode;
    }

    public function getLeaderStudentId(): int
    {
        return $this->leaderStudentId;
    }

    public function getTopicId(): ?int
    {
        return $this->topicId;
    }

    public function getMaxMembers(): int
    {
        return $this->maxMembers;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function isForming(): bool
    {
        return $this->status === self::STATUS_FORMING;
    }

    public function isLocked(): bool
    {
        return $this->status === self::STATUS_LOCKED;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isDissolved(): bool
    {
        return $this->status === self::STATUS_DISSOLVED;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'section_id' => $this->sectionId,
            'group_code' => $this->groupCode,
            'group_name' => $this->groupName,
            'join_code' => $this->joinCode,
            'leader_student_id' => $this->leaderStudentId,
            'topic_id' => $this->topicId,
            'max_members' => $this->maxMembers,
            'status' => $this->status,
            'created_at' => $this->createdAt?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updatedAt?->format('Y-m-d H:i:s'),
        ];
    }
}
