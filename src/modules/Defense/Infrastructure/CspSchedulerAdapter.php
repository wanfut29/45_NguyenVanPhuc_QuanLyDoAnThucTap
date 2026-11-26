<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Defense\Infrastructure;

use SmartThesis\Modules\Defense\Domain\CspSchedulePlanner;
use SmartThesis\Modules\Defense\Domain\CspSchedulerInterface;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

/** Database input adapter for the canonical Defense CSP planner. */
final class CspSchedulerAdapter implements CspSchedulerInterface
{
    public function __construct(
        private ?DatabaseConnection $db = null,
        private ?CspSchedulePlanner $planner = null
    ) {
        $this->db ??= DatabaseConnection::getInstance();
        $this->planner ??= new CspSchedulePlanner();
    }

    public function autoSchedule(array $registrationIds = [], array $lecturerIds = [], array $rooms = [], array $config = []): array
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $registrationIds), static fn (int $id): bool => $id > 0)));
        if ($cleanIds === []) {
            $rows = $this->db->fetchAll("
                SELECT r.id, r.lecturer_id
                FROM registrations r
                JOIN topics t ON r.topic_id = t.id
                WHERE r.eligible_for_defense = 1
                  AND r.section_id IS NULL
                  AND r.status IN ('approved', 'in_progress')
                  AND t.type = 'thesis'
                  AND t.deleted_at IS NULL
                  AND r.id NOT IN (
                      SELECT registration_id
                      FROM defenses
                      WHERE deleted_at IS NULL
                        AND status != 'cancelled'
                        AND COALESCE(dean_approval_status, 'pending') != 'rejected'
                  )
                ORDER BY r.id ASC
            ");
        } else {
            $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
            $rows = $this->db->fetchAll("
                SELECT r.id, r.lecturer_id
                FROM registrations r
                JOIN topics t ON r.topic_id = t.id
                WHERE r.id IN ({$placeholders})
                  AND r.eligible_for_defense = 1
                  AND r.section_id IS NULL
                  AND r.status IN ('approved', 'in_progress')
                  AND t.type = 'thesis'
                  AND t.deleted_at IS NULL
                  AND r.id NOT IN (
                      SELECT registration_id
                      FROM defenses
                      WHERE deleted_at IS NULL
                        AND status != 'cancelled'
                        AND COALESCE(dean_approval_status, 'pending') = 'approved'
                  )
                ORDER BY r.id ASC
            ", $cleanIds);
        }

        if ($rows === []) {
            return [];
        }

        $eligibleIds = [];
        $supervisors = [];
        foreach ($rows as $row) {
            $regId = (int)$row['id'];
            $eligibleIds[] = $regId;
            $supervisors[$regId] = (int)($row['lecturer_id'] ?? 0);
        }

        $cleanLecturers = array_values(array_unique(array_filter(array_map('intval', $lecturerIds), static fn (int $id): bool => $id > 0)));
        if ($cleanLecturers === []) {
            $lecRows = $this->db->fetchAll("
                SELECT id
                FROM users
                WHERE role = 'lecturer'
                  AND is_active = 1
                  AND is_deleted = 0
                  AND deleted_at IS NULL
                  AND account_status = 'active'
                ORDER BY id ASC
            ");
        } else {
            $lecPlaceholders = implode(',', array_fill(0, count($cleanLecturers), '?'));
            $lecRows = $this->db->fetchAll("
                SELECT id
                FROM users
                WHERE id IN ({$lecPlaceholders})
                  AND role = 'lecturer'
                  AND is_active = 1
                  AND is_deleted = 0
                  AND deleted_at IS NULL
                  AND account_status = 'active'
                ORDER BY id ASC
            ", $cleanLecturers);
        }
        $activeLecturerIds = array_map('intval', array_column($lecRows, 'id'));

        $existingRows = $this->db->fetchAll("
            SELECT d.id, d.registration_id, d.defense_date, d.start_time, d.end_time, d.location, d.dean_approval_status, dcm.lecturer_id
            FROM defenses d
            LEFT JOIN defense_council_members dcm ON d.id = dcm.defense_id
            WHERE d.deleted_at IS NULL
              AND d.status != 'cancelled'
            ORDER BY d.id ASC
        ");

        $occupiedByDefense = [];
        foreach ($existingRows as $er) {
            $defId = (int)$er['id'];
            $regId = (int)$er['registration_id'];
            $approval = (string)($er['dean_approval_status'] ?? 'pending');
            if ($approval !== 'approved' && in_array($regId, $eligibleIds, true)) {
                continue;
            }
            if (!isset($occupiedByDefense[$defId])) {
                $occupiedByDefense[$defId] = [
                    'defense_date' => (string)$er['defense_date'],
                    'start_time'   => $er['start_time'] !== null ? (string)$er['start_time'] : null,
                    'end_time'     => $er['end_time'] !== null ? (string)$er['end_time'] : null,
                    'room'         => (string)$er['location'],
                    'lecturer_ids' => [],
                ];
            }
            if (!empty($er['lecturer_id'])) {
                $occupiedByDefense[$defId]['lecturer_ids'][] = (int)$er['lecturer_id'];
            }
        }

        $callerOccupied = is_array($config['occupiedDefenses'] ?? null) ? $config['occupiedDefenses'] : [];
        $config['occupiedDefenses'] = array_merge($callerOccupied, array_values($occupiedByDefense));

        return $this->planner->plan($eligibleIds, $activeLecturerIds, $rooms, $supervisors, $config);
    }
}
