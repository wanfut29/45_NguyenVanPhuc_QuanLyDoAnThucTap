<?php
declare(strict_types=1);

namespace SmartThesis\Modules\Defense\Domain;

interface DefenseArtifactRepositoryInterface
{
    /**
     * Finds the resolution artifact row by the file identifier.
     * @param string $fileIdentifier
     * @return array|null Returns associative array with keys 'id', 'student_id', 'lecturer_id', or null if not found.
     */
    public function findResolutionArtifact(string $fileIdentifier): ?array;

    /**
     * Checks if a lecturer is a member of the defense council for a given registration.
     * @param int $registrationId
     * @param int $lecturerId
     * @return bool
     */
    public function isCouncilMember(int $registrationId, int $lecturerId): bool;
}
