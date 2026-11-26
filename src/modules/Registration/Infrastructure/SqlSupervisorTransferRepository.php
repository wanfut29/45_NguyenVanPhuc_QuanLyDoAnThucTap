<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Infrastructure;

use SmartThesis\Modules\Academic\Presentation\AcademicBridge;
use SmartThesis\Modules\Registration\Domain\Registration;
use SmartThesis\Modules\Registration\Domain\SupervisorTransferRepositoryInterface;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

final class SqlSupervisorTransferRepository implements SupervisorTransferRepositoryInterface
{
    private SqlRegistrationRepository $registrations;

    public function __construct(private ?DatabaseConnection $db = null)
    {
        $this->db ??= DatabaseConnection::getInstance();
        $this->registrations = new SqlRegistrationRepository($this->db);
    }

    public function begin(): bool { return $this->db->beginTransaction(); }
    public function commit(): bool { return $this->db->commit(); }
    public function rollBack(): bool { return $this->db->rollBack(); }
    public function inTransaction(): bool { return $this->db->inTransaction(); }
    public function lockRegistration(int $registrationId): ?Registration { return $this->registrations->lockProjectRegistration($registrationId); }

    public function canAccept(int $lecturerId, bool $includePending = true, string $track = 'thesis', ?int $roundId = null): bool
    {
        $lecturer = $this->db->fetchOne(
            "SELECT academic_rank, max_students_quota
             FROM users
             WHERE id = ?
               AND role = 'lecturer'
               AND is_active = 1
               AND account_status = 'active'
               AND is_deleted = 0
               AND deleted_at IS NULL
             FOR UPDATE",
            [$lecturerId]
        );
        if ($lecturer === null) return false;
        $effectiveTrack = in_array($track, ['thesis', 'internship'], true) ? $track : 'thesis';
        $quota = AcademicBridge::getLecturerQuotaForRound($lecturerId, $effectiveTrack, $roundId);
        if ($quota === null) {
            $quota = max(0, (int)($lecturer['max_students_quota'] ?? 0));
        }
        $statuses = $includePending ? "'pending','approved','in_progress'" : "'approved','in_progress'";
        $sql = "SELECT COUNT(*) AS total
                FROM registrations r
                JOIN topics t ON r.topic_id = t.id
                WHERE r.lecturer_id = ?
                  AND r.section_id IS NULL
                  AND r.status IN ({$statuses})
                  AND t.type = ?";
        $params = [$lecturerId, $effectiveTrack];
        if ($roundId !== null && $roundId > 0) {
            $sql .= " AND r.round_id = ?";
            $params[] = $roundId;
        }
        $row = $this->db->fetchOne($sql, $params);
        return (int)($row['total'] ?? 0) < $quota;
    }

    public function isActiveLecturer(int $lecturerId): bool
    {
        $row = $this->db->fetchOne(
            "SELECT id FROM users WHERE id = ? AND role = 'lecturer' AND is_active = 1 AND account_status = 'active' AND is_deleted = 0 AND deleted_at IS NULL FOR UPDATE",
            [$lecturerId]
        );
        return $row !== null;
    }

    public function cloneTopicForLecturer(int $topicId, int $lecturerId): int
    {
        $topic = $this->db->fetchOne('SELECT title, description, type, max_slots FROM topics WHERE id = ? FOR UPDATE', [$topicId]);
        if ($topic === null) throw new \DomainException('Đề tài gốc không tồn tại.');
        $topicType = in_array((string)($topic['type'] ?? ''), ['thesis', 'internship', 'course_project'], true)
            ? (string)$topic['type']
            : 'thesis';
        $maxSlots = max(1, (int)($topic['max_slots'] ?? 1));
        $this->db->execute(
            "INSERT INTO topics (title, description, lecturer_id, max_slots, type, status, approval_status) VALUES (?, ?, ?, ?, ?, 'open', 'approved')",
            [(string)$topic['title'] . ' (Đã điều chuyển nhân sự)', $topic['description'] ?? '', $lecturerId, $maxSlots, $topicType]
        );
        $newTopicId = $this->db->lastInsertId();

        $offering = $this->db->fetchOne(
            'SELECT round_id FROM topic_offerings WHERE topic_id = ? ORDER BY round_id DESC LIMIT 1',
            [$topicId]
        );
        $roundId = ($offering && !empty($offering['round_id'])) ? (int)$offering['round_id'] : null;
        if ($roundId === null) {
            $openRound = $this->db->fetchOne(
                "SELECT id FROM registration_rounds
                 WHERE status = 'open'
                   AND (start_date IS NULL OR start_date <= NOW())
                   AND (end_date IS NULL OR end_date >= NOW())
                 ORDER BY id DESC LIMIT 1"
            );
            $roundId = ($openRound && !empty($openRound['id'])) ? (int)$openRound['id'] : null;
        }
        if ($roundId !== null) {
            $this->db->execute(
                'INSERT IGNORE INTO topic_offerings (topic_id, round_id) VALUES (?, ?)',
                [$newTopicId, $roundId]
            );
        }

        return $newTopicId;
    }

    public function save(Registration $registration): void { $this->registrations->save($registration); }

    public function recordAudit(int $actorId, int $registrationId, int $oldLecturerId, int $newLecturerId, bool $forced): void
    {
        $this->db->execute("INSERT INTO audit_logs (user_id, action, entity_type, entity_id, old_value, new_value, ip_address) VALUES (?, 'TRANSFER_REGISTRATION', 'registrations', ?, ?, ?, ?)", [
            max(0, $actorId), $registrationId, 'GV cũ: ' . $oldLecturerId,
            'Tân GV: ' . $newLecturerId . ' | Force Quota: ' . ($forced ? 'Có' : 'Không'), '127.0.0.1'
        ]);
    }
}
