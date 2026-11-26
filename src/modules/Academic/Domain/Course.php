<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Academic\Domain;

use DateTimeImmutable;
use InvalidArgumentException;
use SmartThesis\Shared\Domain\BaseEntity;

/**
 * Course — Danh mục học phần Đồ án theo tín chỉ (VD: KTPM3101 Đồ án 1).
 */
class Course extends BaseEntity
{
    public const MODE_SUPERVISOR_ONLY = 'SUPERVISOR_ONLY';
    public const MODE_DUAL_EXAMINER = 'DUAL_EXAMINER';

    private string $courseCode;
    private string $courseName;
    private ?string $department;
    private int $credits;
    private int $sequenceOrder;
    private ?int $prerequisiteCourseId;
    private string $defaultGradingMode;
    private int $defaultMinTeamSize;
    private int $defaultMaxTeamSize;
    private ?string $description;
    private bool $isActive;
    private ?int $createdBy;
    private ?DateTimeImmutable $deletedAt;

    public function __construct(
        ?int $id,
        string $courseCode,
        string $courseName,
        ?string $department = null,
        int $credits = 3,
        int $sequenceOrder = 1,
        ?int $prerequisiteCourseId = null,
        string $defaultGradingMode = self::MODE_SUPERVISOR_ONLY,
        int $defaultMinTeamSize = 1,
        int $defaultMaxTeamSize = 4,
        ?string $description = null,
        bool $isActive = true,
        ?int $createdBy = null,
        ?DateTimeImmutable $createdAt = null,
        ?DateTimeImmutable $deletedAt = null
    ) {
        parent::__construct($id, $createdAt);

        $code = strtoupper(trim($courseCode));
        $name = trim($courseName);
        if ($code === '' || mb_strlen($code) > 32) {
            throw new InvalidArgumentException('Mã học phần không hợp lệ (1–32 ký tự).');
        }
        if ($name === '' || mb_strlen($name) > 255) {
            throw new InvalidArgumentException('Tên học phần không hợp lệ (1–255 ký tự).');
        }
        if ($credits < 1 || $credits > 15) {
            throw new InvalidArgumentException('Số tín chỉ phải nằm trong khoảng 1–15.');
        }
        if ($sequenceOrder < 1) {
            throw new InvalidArgumentException('Thứ tự học phần phải lớn hơn hoặc bằng 1.');
        }
        if (!in_array($defaultGradingMode, [self::MODE_SUPERVISOR_ONLY, self::MODE_DUAL_EXAMINER], true)) {
            throw new InvalidArgumentException('Chế độ chấm điểm mặc định không hợp lệ.');
        }
        if ($defaultMinTeamSize < 1 || $defaultMaxTeamSize > 4 || $defaultMinTeamSize > $defaultMaxTeamSize) {
            throw new InvalidArgumentException('Kích thước nhóm mặc định phải nằm trong khoảng 1–4 sinh viên.');
        }
        if ($id !== null && $prerequisiteCourseId !== null && $prerequisiteCourseId === $id) {
            throw new InvalidArgumentException('Học phần không thể làm tiên quyết cho chính nó.');
        }

        $this->courseCode = $code;
        $this->courseName = $name;
        $this->department = $department !== null && trim($department) !== '' ? trim($department) : null;
        $this->credits = $credits;
        $this->sequenceOrder = $sequenceOrder;
        $this->prerequisiteCourseId = ($prerequisiteCourseId !== null && $prerequisiteCourseId > 0) ? $prerequisiteCourseId : null;
        $this->defaultGradingMode = $defaultGradingMode;
        $this->defaultMinTeamSize = $defaultMinTeamSize;
        $this->defaultMaxTeamSize = $defaultMaxTeamSize;
        $this->description = $description;
        $this->isActive = $isActive;
        $this->createdBy = $createdBy;
        $this->deletedAt = $deletedAt;
    }

    public function getCourseCode(): string
    {
        return $this->courseCode;
    }

    public function getCourseName(): string
    {
        return $this->courseName;
    }

    public function getDepartment(): ?string
    {
        return $this->department;
    }

    public function getCredits(): int
    {
        return $this->credits;
    }

    public function getSequenceOrder(): int
    {
        return $this->sequenceOrder;
    }

    public function getPrerequisiteCourseId(): ?int
    {
        return $this->prerequisiteCourseId;
    }

    public function getDefaultGradingMode(): string
    {
        return $this->defaultGradingMode;
    }

    public function getDefaultMinTeamSize(): int
    {
        return $this->defaultMinTeamSize;
    }

    public function getDefaultMaxTeamSize(): int
    {
        return $this->defaultMaxTeamSize;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function isActive(): bool
    {
        return $this->isActive && $this->deletedAt === null;
    }

    public function getCreatedBy(): ?int
    {
        return $this->createdBy;
    }

    public function getDeletedAt(): ?DateTimeImmutable
    {
        return $this->deletedAt;
    }

    public function toArray(): array
    {
        return array_merge(parent::toArray(), [
            'course_code' => $this->courseCode,
            'course_name' => $this->courseName,
            'department' => $this->department,
            'credits' => $this->credits,
            'sequence_order' => $this->sequenceOrder,
            'prerequisite_course_id' => $this->prerequisiteCourseId,
            'default_grading_mode' => $this->defaultGradingMode,
            'default_min_team_size' => $this->defaultMinTeamSize,
            'default_max_team_size' => $this->defaultMaxTeamSize,
            'description' => $this->description,
            'is_active' => $this->isActive,
            'created_by' => $this->createdBy,
            'deleted_at' => $this->deletedAt?->format('Y-m-d H:i:s'),
        ]);
    }
}
