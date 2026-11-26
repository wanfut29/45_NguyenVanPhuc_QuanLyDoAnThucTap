<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Identity\Domain;

/**
 * Target-aware account policy. A general USER_MANAGE grant is not a grant to
 * create privileged identities or modify another administrator's account.
 */
final class UserManagementPolicy
{
    private const BASIC_ROLES = ['student', 'lecturer', 'enterprise'];
    private const PROTECTED_ROLES = ['admin', 'it_admin'];

    public function canManage(string $actorRole): bool
    {
        return in_array($actorRole, ['secretary', 'admin', 'it_admin'], true);
    }

    public function canAssignRole(string $actorRole, string $newRole): bool
    {
        if (!in_array($newRole, Role::all(), true)) {
            return false;
        }
        return match ($actorRole) {
            'secretary' => in_array($newRole, self::BASIC_ROLES, true),
            'admin' => !in_array($newRole, self::PROTECTED_ROLES, true),
            'it_admin' => true,
            default => false,
        };
    }

    public function canManageTarget(string $actorRole, string $targetRole): bool
    {
        return $this->canAssignRole($actorRole, $targetRole);
    }

    public function canEdit(int $actorId, string $actorRole, int $targetId, string $targetRole, string $newRole): bool
    {
        return $targetId > 0
            && $this->canManageTarget($actorRole, $targetRole)
            && $this->canAssignRole($actorRole, $newRole)
            && ($actorId !== $targetId || $targetRole === $newRole);
    }

    public function canDisableOrDelete(int $actorId, string $actorRole, int $targetId, string $targetRole, int $activePrivilegedCount): bool
    {
        return $targetId > 0
            && $actorId !== $targetId
            && $this->canManageTarget($actorRole, $targetRole)
            && (!$this->isPrivileged($targetRole) || $activePrivilegedCount > 1);
    }

    public function canResetPassword(int $actorId, string $actorRole, int $targetId, string $targetRole): bool
    {
        return $targetId > 0
            && $actorId !== $targetId
            && $this->canManageTarget($actorRole, $targetRole);
    }

    public function isPrivileged(string $role): bool
    {
        return in_array($role, self::PROTECTED_ROLES, true);
    }

    public function wouldRemovePrivilegedAccess(string $oldRole, string $newRole): bool
    {
        return $this->isPrivileged($oldRole) && !$this->isPrivileged($newRole);
    }
}