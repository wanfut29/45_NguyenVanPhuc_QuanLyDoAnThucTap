<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Domain;

interface SupervisorTransferRepositoryInterface
{
    public function begin(): bool;
    public function commit(): bool;
    public function rollBack(): bool;
    public function inTransaction(): bool;
    public function lockRegistration(int $registrationId): ?Registration;
    public function canAccept(int $lecturerId, bool $includePending = true): bool;
    public function cloneTopicForLecturer(int $topicId, int $lecturerId): int;
    public function save(Registration $registration): void;
    public function recordAudit(int $actorId, int $registrationId, int $oldLecturerId, int $newLecturerId, bool $forced): void;
}
