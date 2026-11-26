<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Defense\Infrastructure;

use SmartThesis\Modules\Defense\Domain\DefenseCouncil;
use SmartThesis\Modules\Defense\Domain\DefenseCouncilRepositoryInterface;
use SmartThesis\Modules\Defense\Domain\DefenseStatus;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

/**
 * SqlDefenseCouncilRepository — Thao tác lưu trữ và truy xuất bảng defense_councils.
 */
class SqlDefenseCouncilRepository implements DefenseCouncilRepositoryInterface
{
    private DatabaseConnection $db;

    public function __construct(?DatabaseConnection $db = null)
    {
        $this->db = $db ?? DatabaseConnection::getInstance();
    }

    public function findCouncilById(int $id): ?DefenseCouncil
    {
        $row = $this->db->fetchOne("SELECT * FROM defense_councils WHERE id = ?", [$id]);
        if (!$row) {
            return null;
        }

        return new DefenseCouncil(
            (int)$row['id'],
            $row['council_name'] ?? '',
            $row['program_type'] ?? 'standard',
            $row['defense_date'] ?? date('Y-m-d'),
            $row['session'] ?? null,
            $row['time_slot'] ?? '',
            $row['room'] ?? '',
            DefenseStatus::tryFrom($row['status'] ?? '') ?? DefenseStatus::SCHEDULED
        );
    }

    public function saveCouncil(DefenseCouncil $council): int
    {
        if ($council->getId() === null) {
            $sql = "
                INSERT INTO defense_councils (council_name, program_type, defense_date, session, time_slot, room, status)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ";
            $this->db->execute($sql, [
                $council->getCouncilName(),
                $council->getProgramType(),
                $council->getDefenseDate(),
                $council->getSession(),
                $council->getTimeSlot(),
                $council->getRoom(),
                $council->getStatus()->value,
            ]);
            $id = $this->db->lastInsertId();
            $council->setId($id);
            return $id;
        }

        $sql = "
            UPDATE defense_councils SET 
                council_name = ?,
                program_type = ?,
                defense_date = ?,
                session = ?,
                time_slot = ?,
                room = ?,
                status = ?
            WHERE id = ?
        ";
        $this->db->execute($sql, [
            $council->getCouncilName(),
            $council->getProgramType(),
            $council->getDefenseDate(),
            $council->getSession(),
            $council->getTimeSlot(),
            $council->getRoom(),
            $council->getStatus()->value,
            $council->getId(),
        ]);
        return $council->getId();
    }

    public function findActiveCouncils(): array
    {
        return $this->db->fetchAll("
            SELECT * FROM defense_councils 
            WHERE status != 'cancelled'
            ORDER BY defense_date DESC
        ");
    }
}
