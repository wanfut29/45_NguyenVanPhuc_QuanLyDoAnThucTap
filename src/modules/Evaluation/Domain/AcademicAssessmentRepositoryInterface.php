<?php

declare(strict_types=1);
namespace SmartThesis\Modules\Evaluation\Domain;

interface AcademicAssessmentRepositoryInterface
{
    public function transaction(callable $operation): mixed;
    public function registration(int $id, bool $lock = false): ?array;
    public function activeRole(int $actor): ?string;
    public function council(int $registration): array;
    public function records(int $registration): array;
    public function assignedInternships(int $actor): array;
    public function achievements(int $registration, int $student): array;
    public function append(int $registration, int $author, string $kind, ?string $role, array $content, ?int $approver = null): array;
    public function now(): int;
    public function saveGrade(GradeRecord $grade): void;
    public function grade(int $registration): ?GradeRecord;
}
