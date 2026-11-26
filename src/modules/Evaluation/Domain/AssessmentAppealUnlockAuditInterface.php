<?php

declare(strict_types=1);
namespace SmartThesis\Modules\Evaluation\Domain;

/** Appeal resolution must use live identity and record unlock within its transaction. */
interface AssessmentAppealUnlockAuditInterface
{
    public function canResolveAppeal(int $actor, array $claimedRoles): bool;
    public function recordAppealUnlock(GradeAppeal $appeal, int $actor, string $approvalReason, GradeRecord $grade): void;
}
