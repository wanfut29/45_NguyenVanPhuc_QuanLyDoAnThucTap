<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Defense\Domain;

use InvalidArgumentException;

/**
 * CouncilMember — Thành viên được phân công vào Hội đồng chấm bảo vệ.
 *
 * Đại diện cho 1 bản ghi trong bảng defense_council_members.
 */
class CouncilMember
{
    private ?int $defenseId;
    private int $lecturerId;
    private CouncilRole $role;

    public function __construct(?int $defenseId, int $lecturerId, CouncilRole $role)
    {
        if ($lecturerId <= 0) {
            throw new InvalidArgumentException("ID giảng viên không hợp lệ: {$lecturerId}");
        }

        $this->defenseId = $defenseId;
        $this->lecturerId = $lecturerId;
        $this->role = $role;
    }

    public function getDefenseId(): ?int
    {
        return $this->defenseId;
    }

    public function setDefenseId(int $defenseId): void
    {
        $this->defenseId = $defenseId;
    }

    public function getLecturerId(): int
    {
        return $this->lecturerId;
    }

    public function getRole(): CouncilRole
    {
        return $this->role;
    }
}
