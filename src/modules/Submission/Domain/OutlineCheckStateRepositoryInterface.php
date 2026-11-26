<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Submission\Domain;
interface OutlineCheckStateRepositoryInterface
{
    public function recordPendingOutlineCheck(int $registrationId, string $report): void;
    public function hasPassedOutlineCheck(int $registrationId): bool;
    public function markManualIntegrityCleared(int $registrationId, string $report): void;
    public function getOutlineIntegrityState(int $registrationId): ?array;
}
