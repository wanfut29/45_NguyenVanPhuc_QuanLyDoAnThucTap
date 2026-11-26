<?php
declare(strict_types=1);

namespace SmartThesis\Modules\Defense\Infrastructure;

use SmartThesis\Modules\Defense\Domain\DefenseArtifactRepositoryInterface;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

class SqlDefenseArtifactRepository implements DefenseArtifactRepositoryInterface
{
    private DatabaseConnection $db;

    public function __construct(DatabaseConnection $db)
    {
        $this->db = $db;
    }

    public function findResolutionArtifact(string $fileIdentifier): ?array
    {
        $row = $this->db->fetchOne(
            "SELECT id, student_id, lecturer_id FROM registrations WHERE resolution_file = ? LIMIT 1",
            [$fileIdentifier]
        );
        return $row ?: null;
    }

    public function isCouncilMember(int $registrationId, int $lecturerId): bool
    {
        $row = $this->db->fetchOne("
            SELECT dcm.lecturer_id 
            FROM defense_council_members dcm
            JOIN defenses d ON dcm.defense_id = d.id
            WHERE d.registration_id = ? 
              AND dcm.lecturer_id = ? 
              AND d.dean_approval_status = 'approved'
              AND d.deleted_at IS NULL
            LIMIT 1
        ", [$registrationId, $lecturerId]);

        return (bool)$row;
    }
}
