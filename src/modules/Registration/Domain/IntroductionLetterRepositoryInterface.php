<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Domain;

interface IntroductionLetterRepositoryInterface
{
    public function begin(): bool;
    public function commit(): bool;
    public function rollBack(): bool;
    public function inTransaction(): bool;
    public function findActiveForStudent(int $studentId, bool $forUpdate = false): ?array;
    public function isStudentEligible(int $studentId, ?int $registrationId, ?int $topicApplicationId): bool;
    public function enterpriseCapacity(int $enterpriseId, bool $forUpdate = false): ?array;
    public function hasCompleteStudentProfile(int $studentId): bool;
    public function createRequest(int $studentId, int $enterpriseId, ?int $registrationId, ?int $topicApplicationId): int;
    public function transition(int $letterId, string $fromStatus, string $toStatus, ?string $reason = null, ?string $batch = null, ?string $token = null): bool;
    public function findByBatch(string $batch): array;
    public function auditStats(): array;
    public function search(array $params, int $limit, int $offset): array;
    public function findDetail(int $letterId): ?array;
}
