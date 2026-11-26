<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Application;

use SmartThesis\Modules\Evaluation\Domain\DefenseCouncilGatewayInterface;
use SmartThesis\Modules\Evaluation\Domain\GradeActorGatewayInterface;
use SmartThesis\Modules\Evaluation\Domain\GradeRepositoryInterface;

/**
 * One record-scoped policy for grading presentation and grade mutations.
 * Dean, secretary, and admin may inspect a grading form, but only an assigned
 * lecturer may submit a grade. IT administrators have no academic grant.
 */
final class GradeAuthorization
{
    public function __construct(
        private readonly GradeRepositoryInterface $grades,
        private readonly DefenseCouncilGatewayInterface $councils,
        private readonly GradeActorGatewayInterface $actors
    ) {}

    public function canView(int $registrationId, int $actorId, array $roles): bool
    {
        if ($registrationId <= 0 || $actorId <= 0) {
            return false;
        }
        $role = $this->actors->getActiveRole($actorId);
        if ($role === null || !in_array($role, $roles, true)) {
            return false;
        }
        $meta = $this->grades->getRegistrationEvaluationMetadata($registrationId);
        if ($meta === null) {
            return false;
        }
        if (in_array($role, ['dean', 'secretary', 'admin'], true)) {
            return true;
        }
        return $this->isAssignedLecturer($registrationId, $actorId, $role, $meta);
    }

    public function canRecord(int $registrationId, int $actorId, array $roles, ?array $meta = null): bool
    {
        if ($registrationId <= 0 || $actorId <= 0) {
            return false;
        }
        $role = $this->actors->getActiveRole($actorId);
        if ($role === null || !in_array($role, $roles, true)) {
            return false;
        }
        $meta ??= $this->grades->getRegistrationEvaluationMetadata($registrationId);
        return $meta !== null && $this->isAssignedLecturer($registrationId, $actorId, $role, $meta);
    }

    public function canFinalize(int $actorId, array $roles): bool
    {
        return $this->hasActiveRole($actorId, $roles, ['dean', 'admin', 'secretary']);
    }

    public function canApproveUnlock(int $actorId, array $roles): bool
    {
        return $this->hasActiveRole($actorId, $roles, ['dean', 'admin']);
    }

    private function hasActiveRole(int $actorId, array $roles, array $allowed): bool
    {
        if ($actorId <= 0) {
            return false;
        }
        $role = $this->actors->getActiveRole($actorId);
        return $role !== null && in_array($role, $roles, true) && in_array($role, $allowed, true);
    }

    private function isAssignedLecturer(int $registrationId, int $actorId, string $role, array $meta): bool
    {
        if ($role !== 'lecturer') {
            return false;
        }
        return (int)($meta['lecturer_id'] ?? 0) === $actorId
            || $this->councils->isLecturerInCouncil($registrationId, $actorId);
    }
}