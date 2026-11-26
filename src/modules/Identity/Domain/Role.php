<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Identity\Domain;

use InvalidArgumentException;
use SmartThesis\Shared\Domain\ValueObject;

/**
 * Role — Value Object biểu diễn vai trò người dùng và ma trận phân quyền (RBAC).
 *
 * Bảo toàn 100% các vai trò và quyền hạn hiện tại của hệ thống Smart-Thesis.
 */
final class Role extends ValueObject
{
    public const IT_ADMIN   = 'it_admin';
    public const ADMIN      = 'admin';
    public const SECRETARY  = 'secretary';
    public const DEAN       = 'dean';
    public const LECTURER   = 'lecturer';
    public const STUDENT    = 'student';
    public const ENTERPRISE = 'enterprise';

    public const ROLES_MAP = [
        self::IT_ADMIN   => 'Quản trị hệ thống',
        self::ADMIN      => 'Quản trị viên',
        self::SECRETARY  => 'Giáo vụ khoa',
        self::DEAN       => 'Trưởng khoa',
        self::LECTURER   => 'Giảng viên',
        self::STUDENT    => 'Sinh viên',
        self::ENTERPRISE => 'Đối tác Doanh nghiệp',
    ];

    public const PERMISSIONS_MAP = [
        self::IT_ADMIN   => ['*'],
        self::ADMIN      => ['*'],
        self::SECRETARY  => [
            'USER_VIEW',
            'USER_MANAGE',
            'TOPIC_VIEW',
            'TOPIC_MANAGE',
            'REPORT_EXPORT',
            'INTEGRITY_CHECK',
            'COUNCIL_MANAGE',
        ],
        self::DEAN       => [
            'TOPIC_VIEW',
            'TOPIC_APPROVE',
            'REPORT_EXPORT',
            'STATISTICS_VIEW',
        ],
        self::LECTURER   => [
            'TOPIC_CREATE',
            'TOPIC_OWN_MANAGE',
            'GRADE_SUBMIT',
            'REVIEW_COMMITTEE',
        ],
        self::STUDENT    => [
            'TOPIC_REGISTER',
            'SUBMISSION_UPLOAD',
            'GRADE_VIEW',
        ],
        self::ENTERPRISE => [
            'B2B_TOPIC_MANAGE',
            'TALENT_SEARCH',
            'INTERN_EVALUATE',
        ],
    ];

    private string $name;

    public function __construct(string $name)
    {
        $normalized = strtolower(trim($name));
        if (!array_key_exists($normalized, self::ROLES_MAP)) {
            throw new InvalidArgumentException("Vai trò không hợp lệ: '{$name}'");
        }
        $this->name = $normalized;
    }

    public static function fromString(string $name): self
    {
        return new self($name);
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getDisplayName(): string
    {
        return self::ROLES_MAP[$this->name] ?? $this->name;
    }

    public function getPermissions(): array
    {
        return self::PERMISSIONS_MAP[$this->name] ?? [];
    }

    public function hasPermission(string $permission): bool
    {
        $perms = $this->getPermissions();
        if (in_array('*', $perms, true)) {
            return true;
        }
        return in_array($permission, $perms, true);
    }

    public function equals(ValueObject $other): bool
    {
        if (!$other instanceof self) {
            return false;
        }
        return $this->name === $other->name;
    }

    public function toArray(): array
    {
        return [
            'name'         => $this->name,
            'display_name' => $this->getDisplayName(),
            'permissions'  => $this->getPermissions(),
        ];
    }

    public function __toString(): string
    {
        return $this->name;
    }

    public static function all(): array
    {
        return array_keys(self::ROLES_MAP);
    }
}
