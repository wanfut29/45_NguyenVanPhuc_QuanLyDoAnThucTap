<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Domain;

use DateTimeImmutable;
use InvalidArgumentException;
use SmartThesis\Shared\Domain\BaseEntity;

/**
 * ProjectGroupMember — Thực thể Thành viên nhóm đồ án học phần.
 *
 * Ánh xạ trực tiếp tới bảng `project_group_members`.
 */
class ProjectGroupMember extends BaseEntity
{
    public const ROLE_LEADER = 'leader';
    public const ROLE_MEMBER = 'member';
    public const VALID_ROLES = [self::ROLE_LEADER, self::ROLE_MEMBER];

    public const STATUS_ACTIVE = 'active';
    public const STATUS_LEFT = 'left';
    public const STATUS_REMOVED = 'removed';
    public const VALID_STATUSES = [self::STATUS_ACTIVE, self::STATUS_LEFT, self::STATUS_REMOVED];

    private int $groupId;
    private int $sectionId;
    private int $studentId;
    private string $role;
    private float $contributionWeight;
    private string $status;
    private DateTimeImmutable $joinedAt;
    private ?DateTimeImmutable $leftAt;

    public function __construct(
        ?int $id,
        int $groupId,
        int $sectionId,
        int $studentId,
        string $role = self::ROLE_MEMBER,
        float $contributionWeight = 100.00,
        string $status = self::STATUS_ACTIVE,
        ?DateTimeImmutable $joinedAt = null,
        ?DateTimeImmutable $leftAt = null
    ) {
        $resolvedJoinedAt = $joinedAt ?? new DateTimeImmutable();
        parent::__construct($id, $resolvedJoinedAt, $leftAt ?? $resolvedJoinedAt);

        if ($groupId <= 0) {
            throw new InvalidArgumentException('Mã nhóm (group_id) phải là số nguyên dương hợp lệ.');
        }
        if ($sectionId <= 0) {
            throw new InvalidArgumentException('Mã lớp học phần (section_id) phải là số nguyên dương hợp lệ.');
        }
        if ($studentId <= 0) {
            throw new InvalidArgumentException('Mã sinh viên (student_id) phải là số nguyên dương hợp lệ.');
        }

        $normalizedRole = strtolower(trim($role));
        if (!in_array($normalizedRole, self::VALID_ROLES, true)) {
            throw new InvalidArgumentException("Vai trò thành viên nhóm không hợp lệ: '{$role}'.");
        }

        if ($contributionWeight < 0.00 || $contributionWeight > 150.00) {
            throw new InvalidArgumentException('Hệ số đóng góp cá nhân phải nằm trong khoảng 0.00–150.00.');
        }

        $normalizedStatus = strtolower(trim($status));
        if (!in_array($normalizedStatus, self::VALID_STATUSES, true)) {
            throw new InvalidArgumentException("Trạng thái thành viên nhóm không hợp lệ: '{$status}'.");
        }

        $this->groupId = $groupId;
        $this->sectionId = $sectionId;
        $this->studentId = $studentId;
        $this->role = $normalizedRole;
        $this->contributionWeight = round($contributionWeight, 2);
        $this->status = $normalizedStatus;
        $this->joinedAt = $resolvedJoinedAt;
        $this->leftAt = $leftAt;
    }

    public function getGroupId(): int
    {
        return $this->groupId;
    }

    public function getSectionId(): int
    {
        return $this->sectionId;
    }

    public function getStudentId(): int
    {
        return $this->studentId;
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function getContributionWeight(): float
    {
        return $this->contributionWeight;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getJoinedAt(): DateTimeImmutable
    {
        return $this->joinedAt;
    }

    public function getLeftAt(): ?DateTimeImmutable
    {
        return $this->leftAt;
    }

    public function isLeader(): bool
    {
        return $this->role === self::ROLE_LEADER;
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'group_id' => $this->groupId,
            'section_id' => $this->sectionId,
            'student_id' => $this->studentId,
            'role' => $this->role,
            'contribution_weight' => $this->contributionWeight,
            'status' => $this->status,
            'joined_at' => $this->joinedAt->format('Y-m-d H:i:s'),
            'left_at' => $this->leftAt?->format('Y-m-d H:i:s'),
        ];
    }
}
