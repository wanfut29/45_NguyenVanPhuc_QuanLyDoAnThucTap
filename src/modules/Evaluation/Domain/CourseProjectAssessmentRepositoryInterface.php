<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Domain;

/**
 * CourseProjectAssessmentRepositoryInterface — Port dữ liệu cho quy trình chấm điểm Đồ án học phần.
 */
interface CourseProjectAssessmentRepositoryInterface
{
    public function getActiveActorRole(int $actorId): ?string;

    /** @return array<string, mixed>|null */
    public function findSectionContext(int $sectionId): ?array;

    /** @return array<string, mixed>|null */
    public function findRegistrationAssessmentContext(int $registrationId, bool $lockRow = false): ?array;

    /** @return array<int, array<string, mixed>> */
    public function listSectionRosterRows(int $sectionId): array;

    /** @return array<int, array<string, mixed>> */
    public function findGroupMemberRegistrations(int $groupId, int $sectionId, bool $lockRow = false): array;

    /** @param array<string, mixed> $gradeData */
    public function upsertCourseProjectGrade(int $registrationId, array $gradeData, string $gradingStatus): int;

    public function finalizeRegistrationAndProgression(
        int $registrationId,
        int $sectionId,
        int $studentId,
        ?int $groupId
    ): void;

    /**
     * @param array<string, mixed>|null $oldValue
     * @param array<string, mixed>|null $newValue
     */
    public function recordAudit(
        int $actorId,
        string $action,
        int $registrationId,
        ?array $oldValue,
        ?array $newValue
    ): void;

    public function beginTransaction(): void;

    public function commit(): void;

    public function rollBack(): void;

    public function inTransaction(): bool;
}
