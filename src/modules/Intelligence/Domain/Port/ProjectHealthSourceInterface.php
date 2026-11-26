<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Domain\Port;

use SmartThesis\Modules\Intelligence\Domain\ReadModel\ProjectActivityReadModel;

/**
 * ProjectHealthSourceInterface — Read-only port for Academic Core project facts.
 */
interface ProjectHealthSourceInterface
{
    /**
     * Returns null when the student does not exist or is inactive.
     *
     * @return array{THESIS_TRACK: bool, INTERNSHIP_TRACK: bool}|null
     */
    public function findAvailableTracks(int $studentId): ?array;

    /**
     * Retrieves only the selected track projection after authorization.
     */
    public function findStudentActivity(int $studentId, string $track): ?ProjectActivityReadModel;

    /**
     * Verifies lecturer supervision for the exact selected track.
     */
    public function isStudentSupervisedByLecturerForTrack(
        int $studentId,
        int $lecturerId,
        string $track
    ): bool;

    /**
     * Verifies an exact enterprise-to-internship student assignment.
     */
    public function isStudentAssignedToEnterprise(int $studentId, int $enterpriseId): bool;

    /**
     * Resolves an active enterprise account without exposing enterprise PII.
     */
    public function findEnterpriseIdByUserId(int $userId): ?int;
}
