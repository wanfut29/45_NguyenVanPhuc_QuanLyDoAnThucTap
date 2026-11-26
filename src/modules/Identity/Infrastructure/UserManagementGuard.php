<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Identity\Infrastructure;

use DomainException;
use PDO;
use SmartThesis\Modules\Identity\Domain\UserManagementPolicy;

/**
 * Locks privileged identities before any target mutation so concurrent
 * demotions/deactivations cannot both remove the last active administrator.
 * Caller owns the transaction and must commit or roll back.
 */
final class UserManagementGuard
{
    public function __construct(private readonly UserManagementPolicy $policy = new UserManagementPolicy()) {}

    public function lockTarget(PDO $pdo, int $actorId, string $actorRole, int $targetId, string $action, ?string $newRole = null): array
    {
        if (!$pdo->inTransaction()) {
            throw new \LogicException('User mutation requires a transaction.');
        }
        if (!$this->policy->canManage($actorRole) || $actorId <= 0 || $targetId <= 0) {
            throw new DomainException('Không có quyền quản lý tài khoản.');
        }

        $privileged = $pdo->query(
            "SELECT id FROM users WHERE role IN ('admin', 'it_admin') AND is_active = 1 "
            . "AND is_deleted = 0 AND account_status = 'active' ORDER BY id FOR UPDATE"
        )->fetchAll(PDO::FETCH_COLUMN);
        $actorStmt = $pdo->prepare('SELECT role, is_active, is_deleted, account_status FROM users WHERE id = ? FOR UPDATE');
        $actorStmt->execute([$actorId]);
        $actor = $actorStmt->fetch(PDO::FETCH_ASSOC);
        if (!$actor || $actor['role'] !== $actorRole || (int)$actor['is_active'] !== 1
            || (int)$actor['is_deleted'] !== 0 || $actor['account_status'] !== 'active') {
            throw new DomainException('Tài khoản quản lý không còn hợp lệ.');
        }
        $stmt = $pdo->prepare('SELECT id, role, is_active, is_deleted, account_status FROM users WHERE id = ? FOR UPDATE');
        $stmt->execute([$targetId]);
        $target = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$target || (int)$target['is_deleted'] !== 0) {
            throw new DomainException('Không tìm thấy tài khoản đang hoạt động.');
        }

        $role = (string)$target['role'];
        $activeCount = count($privileged);
        $activeTarget = (int)$target['is_active'] === 1 && $target['account_status'] === 'active';

        if ($action === 'edit') {
            if ($newRole === null || !$this->policy->canEdit($actorId, $actorRole, $targetId, $role, $newRole)) {
                throw new DomainException('Không có quyền thay đổi vai trò hoặc tài khoản này.');
            }
            if ($activeTarget && $this->policy->wouldRemovePrivilegedAccess($role, $newRole) && $activeCount <= 1) {
                throw new DomainException('Không thể hạ quyền quản trị viên cuối cùng.');
            }
        } elseif ($action === 'delete' || $action === 'deactivate') {
            if (!$this->policy->canDisableOrDelete($actorId, $actorRole, $targetId, $role, $activeCount)) {
                throw new DomainException('Không thể tự vô hiệu hóa hoặc thay đổi tài khoản được bảo vệ.');
            }
        } elseif ($action === 'toggle') {
            $willDeactivate = (int)$target['is_active'] === 1;
            if ($willDeactivate) {
                if (!$this->policy->canDisableOrDelete($actorId, $actorRole, $targetId, $role, $activeCount)) {
                    throw new DomainException('Không thể tự khóa hoặc khóa quản trị viên cuối cùng.');
                }
            } elseif (!$this->policy->canManageTarget($actorRole, $role)) {
                throw new DomainException('Không có quyền mở khóa tài khoản này.');
            }
        } elseif ($action === 'reset') {
            if (!$this->policy->canResetPassword($actorId, $actorRole, $targetId, $role)) {
                throw new DomainException('Không có quyền đặt lại mật khẩu tài khoản này.');
            }
        } else {
            throw new \InvalidArgumentException('Unknown user-management action.');
        }
        return $target;
    }
}