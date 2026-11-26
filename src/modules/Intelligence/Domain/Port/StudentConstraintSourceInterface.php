<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Domain\Port;

use SmartThesis\Modules\Intelligence\Domain\ReadModel\StudentAcademicProfileView;

/**
 * StudentConstraintSourceInterface — Domain Port defining student profile signals and academic constraints.
 * 
 * Strict Invariants:
 * - Read-only access to academic source records (users, registrations, topics).
 * - Distinguishes between SCHOOL_AUTHORITATIVE facts (GPA, thesis_eligible, slots) and SELF_DECLARED skills.
 */
interface StudentConstraintSourceInterface
{
    /**
     * Retrieves academic profile, self-declared skills, and eligibility status for a student.
     */
    public function getStudentProfile(int $studentId): ?StudentAcademicProfileView;

    /**
     * Checks if actor has an authoritative relationship to access target student's recommendation scope.
     */
    public function hasAuthoritativeRelationship(int $actorId, string $roleName, int $studentId): bool;

    /**
     * Retrieves slot quota and current registration load for a topic.
     * 
     * @return array{
     *   max_slots: int,
     *   registered_slots: int,
     *   available_slots: int
     * }
     */
    public function getTopicSlotAvailability(int $topicId): array;
}
