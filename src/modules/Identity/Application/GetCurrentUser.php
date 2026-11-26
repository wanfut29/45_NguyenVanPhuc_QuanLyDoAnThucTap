<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Identity\Application;

use SmartThesis\Modules\Identity\Domain\Role;
use SmartThesis\Modules\Identity\Domain\UserIdentity;
use SmartThesis\Modules\Identity\Domain\UserRepositoryInterface;
use SmartThesis\Modules\Identity\Domain\SessionPortInterface;

/**
 * GetCurrentUser — Use Case truy xuất thông tin định danh của người dùng trong phiên làm việc hiện tại.
 */
class GetCurrentUser
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepo,
        private readonly SessionPortInterface $session
    ) {}

    public function execute(): ?UserIdentity
    {
        if (!$this->session->isLoggedIn()) {
            return null;
        }

        $userId = $this->session->getUserId();
        if ($userId === null) {
            return null;
        }

        // Live status verification against primary key on every protected request
        // so suspension, deactivation, or soft-deletion takes effect immediately.
        $identity = $this->userRepo->findIdentityById($userId);
        if ($identity === null || !$identity->isEligibleForLogin()) {
            $this->session->logout();
            return null;
        }

        // Enterprise verification is a live authorization invariant. Re-check it on
        // every protected request so revocation also terminates existing sessions.
        $sessionRoleName = $this->session->getRole() ?? $identity->getRoleName();
        if (
            ($sessionRoleName === Role::ENTERPRISE || $identity->getRoleName() === Role::ENTERPRISE)
            && !$this->userRepo->isEnterpriseVerified($userId)
        ) {
            $this->session->logout();
            return null;
        }

        return $identity;
    }

    public function getUserId(): ?int
    {
        return $this->session->getUserId();
    }

    public function getRole(): ?string
    {
        return $this->session->getRole();
    }

    public function isLoggedIn(): bool
    {
        return $this->session->isLoggedIn();
    }
}
