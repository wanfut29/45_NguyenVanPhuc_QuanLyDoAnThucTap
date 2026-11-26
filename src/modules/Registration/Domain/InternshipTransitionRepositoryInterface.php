<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Domain;

interface InternshipTransitionRepositoryInterface
{
    public function begin(): bool;
    public function commit(): bool;
    public function rollBack(): bool;
    public function inTransaction(): bool;
    public function lockInternship(int $internshipId): ?array;
    public function revokeInternship(int $internshipId): void;
    public function recordExitInterview(array $internship, int $internshipId, string $reasonType, string $comment): void;
    public function reduceEnterpriseTrustScore(int $enterpriseId, float $points): void;
    public function createInternship(array $source, int $newEnterpriseId): int;
    public function findApprovedInternshipRegistration(int $studentId): ?int;
    public function suspendOngoing(int $studentId): int;
}
