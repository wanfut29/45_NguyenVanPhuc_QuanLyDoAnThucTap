<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Infrastructure;

use SmartThesis\Modules\Evaluation\Domain\GradeActorGatewayInterface;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

final class SqlGradeActorGateway implements GradeActorGatewayInterface
{
    public function __construct(private readonly DatabaseConnection $db) {}

    public function getActiveRole(int $actorId): ?string
    {
        if ($actorId <= 0) {
            return null;
        }
        $row = $this->db->fetchOne(
            "SELECT role FROM users WHERE id = ? AND is_active = 1 AND is_deleted = 0 "
            . "AND deleted_at IS NULL AND account_status = 'active' LIMIT 1",
            [$actorId]
        );
        return $row ? (string)$row['role'] : null;
    }
}