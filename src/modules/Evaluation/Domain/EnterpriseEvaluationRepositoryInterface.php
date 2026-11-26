<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Domain;

interface EnterpriseEvaluationRepositoryInterface
{
    public function begin(): bool;
    public function commit(): bool;
    public function rollBack(): bool;
    public function inTransaction(): bool;
    public function lockInternship(int $internshipId): ?array;
    public function saveEvaluation(int $internshipId, array $scores, float $total): void;
    public function lockWithSignature(int $internshipId, string $signature, string $signedAt, float $total): void;
    public function findSigned(int $internshipId): ?array;
    public function getOwnerId(int $internshipId): ?int;
}
