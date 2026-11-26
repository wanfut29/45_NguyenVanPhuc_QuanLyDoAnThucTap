<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Defense\Domain;

use InvalidArgumentException;

/**
 * Vai trò của thành viên trong Hội đồng bảo vệ.
 * Cột CSDL: defense_council_members.council_role enum('Chủ tịch','Thư ký','Phản biện','Ủy viên')
 */
enum CouncilRole: string
{
    case CHAIR = 'Chủ tịch';
    case SECRETARY = 'Thư ký';
    case REVIEWER = 'Phản biện';
    case MEMBER = 'Ủy viên';

    /**
     * Chuẩn hóa chuỗi vai trò, ánh xạ an toàn các tên gọi legacy về enum CSDL hợp lệ.
     */
    public static function fromLegacy(string $role): self
    {
        return self::fromLegacyVietnamese($role);
    }

    /**
     * Chuẩn hóa chuỗi vai trò tiếng Việt từ hệ thống cũ (LOW-02).
     */
    public static function fromLegacyVietnamese(string $role): self
    {
        $trimmed = trim($role);
        return match ($trimmed) {
            'Chủ tịch', 'chair', 'CHAIR' => self::CHAIR,
            'Thư ký', 'secretary', 'SECRETARY' => self::SECRETARY,
            'Phản biện', 'Ủy viên phản biện', 'GVPB', 'reviewer', 'REVIEWER' => self::REVIEWER,
            'Ủy viên', 'Thành viên', 'Phó chủ tịch', 'Phó Chủ tịch', 'member', 'MEMBER' => self::MEMBER,
            default => throw new InvalidArgumentException("Vai trò hội đồng không hợp lệ: '{$role}'")
        };
    }
}
