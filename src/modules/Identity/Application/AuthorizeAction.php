<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Identity\Application;

use SmartThesis\Modules\Identity\Domain\Role;
use SmartThesis\Modules\Identity\Domain\SessionPortInterface;

/**
 * AuthorizeAction — Use Case kiểm tra quyền hạn (RBAC) và vai trò người dùng.
 *
 * Độc lập hoàn toàn với quá trình đăng nhập (Authentication != Authorization).
 */
class AuthorizeAction
{
    public function __construct(private readonly SessionPortInterface $session) {}
    /**
     * Kiểm tra người dùng hiện tại có sở hữu một trong các vai trò chỉ định hay không.
     *
     * @param string|array $roles Tên vai trò hoặc danh sách vai trò
     */
    public function hasRole(string|array $roles): bool
    {
        if (!$this->session->isLoggedIn()) {
            return false;
        }

        $currentRoleName = $this->session->getRole();
        if ($currentRoleName === null) {
            return false;
        }

        $rolesList = is_array($roles) ? $roles : [$roles];

        return in_array($currentRoleName, $rolesList, true);
    }

    /**
     * Kiểm tra người dùng hiện tại có quyền thực hiện hành động cụ thể hay không.
     *
     * @param string $permission Mã quyền (VD: 'TOPIC_CREATE', 'TOPIC_APPROVE')
     */
    public function can(string $permission): bool
    {
        if (!$this->session->isLoggedIn()) {
            return false;
        }

        $currentRoleName = $this->session->getRole();
        if ($currentRoleName === null) {
            return false;
        }

        try {
            $role = new Role($currentRoleName);
            return $role->hasPermission($permission);
        } catch (\InvalidArgumentException $e) {
            return false;
        }
    }
}
