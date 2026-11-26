<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Defense\Infrastructure;

use SmartThesis\Modules\Defense\Domain\CouncilMember;
use SmartThesis\Modules\Defense\Domain\CouncilRole;
use SmartThesis\Modules\Defense\Domain\DeanApprovalStatus;
use SmartThesis\Modules\Defense\Domain\DefenseRepositoryInterface;
use SmartThesis\Modules\Defense\Domain\DefenseSession;
use SmartThesis\Modules\Defense\Domain\DefenseStatus;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

/**
 * SqlDefenseRepository — Thao tác lưu trữ và truy xuất bảng defenses và defense_council_members.
 */
class SqlDefenseRepository implements DefenseRepositoryInterface
{
    private DatabaseConnection $db;

    public function __construct(?DatabaseConnection $db = null)
    {
        $this->db = $db ?? DatabaseConnection::getInstance();
    }

    public function findSessionById(int $id): ?DefenseSession
    {
        $sql = "SELECT * FROM defenses WHERE id = ?";
        if ($this->db->inTransaction()) {
            $sql .= " FOR UPDATE";
        }
        $row = $this->db->fetchOne($sql, [$id]);
        if (!$row) {
            return null;
        }

        $members = $this->fetchMembersByDefenseId($id);

        return new DefenseSession(
            (int)$row['id'],
            isset($row['council_id']) ? (int)$row['council_id'] : null,
            (int)$row['registration_id'],
            $row['defense_date'],
            $row['location'],
            DefenseStatus::tryFrom($row['status'] ?? '') ?? DefenseStatus::SCHEDULED,
            $row['deleted_at'] ?? null,
            DeanApprovalStatus::tryFrom($row['dean_approval_status'] ?? '') ?? DeanApprovalStatus::PENDING,
            $row['dean_signature_token'] ?? null,
            $row['approved_at'] ?? null,
            $row['start_time'] ?? null,
            $row['end_time'] ?? null,
            $members
        );
    }

    public function findSessionByRegistrationId(int $registrationId): ?DefenseSession
    {
        $row = $this->db->fetchOne(
            "SELECT * FROM defenses
             WHERE registration_id = ?
               AND deleted_at IS NULL
               AND status != 'cancelled'
             ORDER BY CASE WHEN dean_approval_status = 'approved' THEN 0 ELSE 1 END, id DESC
             LIMIT 1",
            [$registrationId]
        );
        if (!$row) {
            return null;
        }

        $members = $this->fetchMembersByDefenseId((int)$row['id']);

        return new DefenseSession(
            (int)$row['id'],
            isset($row['council_id']) ? (int)$row['council_id'] : null,
            (int)$row['registration_id'],
            $row['defense_date'],
            $row['location'],
            DefenseStatus::tryFrom($row['status'] ?? '') ?? DefenseStatus::SCHEDULED,
            $row['deleted_at'] ?? null,
            DeanApprovalStatus::tryFrom($row['dean_approval_status'] ?? '') ?? DeanApprovalStatus::PENDING,
            $row['dean_signature_token'] ?? null,
            $row['approved_at'] ?? null,
            $row['start_time'] ?? null,
            $row['end_time'] ?? null,
            $members
        );
    }

    public function saveSession(DefenseSession $session): int
    {
        $memberIds = array_values(array_unique(array_map(
            static fn (CouncilMember $m): int => $m->getLecturerId(),
            $session->getMembers()
        )));
        if ($memberIds !== []) {
            $memPh = implode(',', array_fill(0, count($memberIds), '?'));
            $activeUsers = $this->db->fetchAll(
                "SELECT id FROM users
                 WHERE id IN ({$memPh})
                   AND is_active = 1
                   AND is_deleted = 0
                   AND deleted_at IS NULL
                   AND account_status = 'active'",
                $memberIds
            );
            if (count($activeUsers) !== count($memberIds)) {
                throw new \DomainException('Thành viên hội đồng chứa giảng viên không tồn tại hoặc đã bị vô hiệu hóa.');
            }
        }

        if ($session->getId() === null) {
            $regSql = "
                SELECT r.id, r.round_id, r.status, r.section_id, r.eligible_for_defense, t.type AS topic_type, t.deleted_at AS topic_deleted_at
                FROM registrations r
                JOIN topics t ON r.topic_id = t.id
                WHERE r.id = ?
            ";
            if ($this->db->inTransaction()) {
                $regSql .= " FOR UPDATE";
            }
            $regRow = $this->db->fetchOne($regSql, [$session->getRegistrationId()]);
            if (
                !$regRow
                || !empty($regRow['section_id'])
                || !in_array((string)($regRow['status'] ?? ''), ['approved', 'in_progress'], true)
                || (string)($regRow['topic_type'] ?? '') !== 'thesis'
                || !empty($regRow['topic_deleted_at'])
                || (int)($regRow['eligible_for_defense'] ?? 0) !== 1
            ) {
                throw new \DomainException('Hồ sơ đăng ký không hợp lệ hoặc chưa đủ điều kiện bảo vệ khóa luận tốt nghiệp.');
            }

            $existingActive = $this->db->fetchOne(
                "SELECT id, dean_approval_status FROM defenses
                 WHERE registration_id = ? AND deleted_at IS NULL AND status != 'cancelled'
                 LIMIT 1" . ($this->db->inTransaction() ? " FOR UPDATE" : ""),
                [$session->getRegistrationId()]
            );
            if ($existingActive) {
                throw new \DomainException(
                    'ASSIGNMENT_AMBIGUOUS: Hồ sơ đăng ký đã có phiên bảo vệ hiệu lực (ID ' . (int)$existingActive['id'] . ').'
                );
            }

            $roundId = !empty($regRow['round_id']) ? (int)$regRow['round_id'] : null;

            $councilId = $session->getCouncilId();
            if ($councilId !== null) {
                $councilRow = $this->db->fetchOne(
                    "SELECT id, round_id, status FROM defense_councils WHERE id = ?",
                    [$councilId]
                );
                if (!$councilRow || ($councilRow['status'] ?? '') === 'cancelled') {
                    throw new \DomainException('Hội đồng bảo vệ không tồn tại hoặc đã bị hủy.');
                }
                if (!empty($councilRow['round_id'])) {
                    $cRoundId = (int)$councilRow['round_id'];
                    if ($roundId !== null && $roundId !== $cRoundId) {
                        throw new \DomainException('Hội đồng bảo vệ không thuộc cùng đợt đăng ký với hồ sơ.');
                    }
                    if ($roundId === null) {
                        $roundId = $cRoundId;
                    }
                }
            }

            $sql = "
                INSERT INTO defenses (
                    council_id, round_id, registration_id, defense_date, location, 
                    status, deleted_at, dean_approval_status, dean_signature_token, 
                    approved_at, start_time, end_time
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ";
            $this->db->execute($sql, [
                $session->getCouncilId(),
                $roundId,
                $session->getRegistrationId(),
                $session->getDefenseDate(),
                $session->getLocation(),
                $session->getStatus()->value,
                $session->getDeletedAt(),
                $session->getDeanApprovalStatus()->value,
                $session->getDeanSignatureToken(),
                $session->getApprovedAt(),
                $session->getStartTime(),
                $session->getEndTime(),
            ]);

            $defenseId = $this->db->lastInsertId();
            $session->setId($defenseId);

            $this->saveMembers($defenseId, $session->getMembers());
            return $defenseId;
        }

        $sql = "
            UPDATE defenses SET 
                council_id = ?,
                registration_id = ?,
                defense_date = ?,
                location = ?,
                status = ?,
                deleted_at = ?,
                dean_approval_status = ?,
                dean_signature_token = ?,
                approved_at = ?,
                start_time = ?,
                end_time = ?
            WHERE id = ?
        ";
        $this->db->execute($sql, [
            $session->getCouncilId(),
            $session->getRegistrationId(),
            $session->getDefenseDate(),
            $session->getLocation(),
            $session->getStatus()->value,
            $session->getDeletedAt(),
            $session->getDeanApprovalStatus()->value,
            $session->getDeanSignatureToken(),
            $session->getApprovedAt(),
            $session->getStartTime(),
            $session->getEndTime(),
            $session->getId(),
        ]);

        $this->saveMembers($session->getId(), $session->getMembers());
        return $session->getId();
    }

    public function softDeleteSession(int $id): bool
    {
        return $this->db->execute(
            "UPDATE defenses SET deleted_at = CURRENT_TIMESTAMP, status = 'cancelled'
             WHERE id = ? AND deleted_at IS NULL
               AND status NOT IN ('completed', 'cancelled')
               AND COALESCE(dean_approval_status, 'pending') <> 'approved'",
            [$id]
        ) > 0;
    }

    public function deletePendingSessionsByRegistrationIds(array $registrationIds): int
    {
        if (empty($registrationIds)) {
            return 0;
        }

        $cleanIds = array_values(array_map('intval', $registrationIds));
        $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));

        // Lấy danh sách ID defenses pending chưa hủy
        $rows = $this->db->fetchAll(
            "SELECT id FROM defenses WHERE registration_id IN ({$placeholders}) AND dean_approval_status = 'pending' AND deleted_at IS NULL AND status != 'cancelled'",
            $cleanIds
        );
        if (empty($rows)) {
            return 0;
        }

        $defenseIds = array_column($rows, 'id');
        $defPlaceholders = implode(',', array_fill(0, count($defenseIds), '?'));

        $this->db->execute("DELETE FROM defense_council_members WHERE defense_id IN ({$defPlaceholders})", $defenseIds);
        return $this->db->execute("DELETE FROM defenses WHERE id IN ({$defPlaceholders})", $defenseIds);
    }

    public function hasRoomTimeConflict(
        string $location,
        string $defenseDate,
        ?int $excludeDefenseId = null,
        ?string $startTime = null,
        ?string $endTime = null
    ): bool {
        [$candStart, $candEnd] = $this->resolveTimeWindow($defenseDate, $startTime, $endTime);

        $sql = "
            SELECT COUNT(*) as count 
            FROM defenses d
            WHERE LOWER(TRIM(d.location)) = LOWER(TRIM(?))
              AND d.deleted_at IS NULL 
              AND d.status != 'cancelled'
              AND COALESCE(TIMESTAMP(DATE(d.defense_date), d.start_time), d.defense_date) < ?
              AND COALESCE(
                    TIMESTAMP(DATE(d.defense_date), d.end_time),
                    DATE_ADD(COALESCE(TIMESTAMP(DATE(d.defense_date), d.start_time), d.defense_date), INTERVAL 60 MINUTE)
                  ) > ?
        ";
        $params = [$location, $candEnd, $candStart];

        if ($excludeDefenseId !== null) {
            $sql .= " AND d.id != ?";
            $params[] = $excludeDefenseId;
        }

        $row = $this->db->fetchOne($sql, $params);
        return ((int)($row['count'] ?? 0)) > 0;
    }

    public function hasLecturerConflict(
        int $lecturerId,
        string $defenseDate,
        ?int $excludeDefenseId = null,
        ?string $startTime = null,
        ?string $endTime = null
    ): bool {
        [$candStart, $candEnd] = $this->resolveTimeWindow($defenseDate, $startTime, $endTime);

        $sql = "
            SELECT COUNT(*) as count 
            FROM defense_council_members dcm
            JOIN defenses d ON dcm.defense_id = d.id
            WHERE dcm.lecturer_id = ? 
              AND d.deleted_at IS NULL 
              AND d.status != 'cancelled'
              AND COALESCE(TIMESTAMP(DATE(d.defense_date), d.start_time), d.defense_date) < ?
              AND COALESCE(
                    TIMESTAMP(DATE(d.defense_date), d.end_time),
                    DATE_ADD(COALESCE(TIMESTAMP(DATE(d.defense_date), d.start_time), d.defense_date), INTERVAL 60 MINUTE)
                  ) > ?
        ";
        $params = [$lecturerId, $candEnd, $candStart];

        if ($excludeDefenseId !== null) {
            $sql .= " AND d.id != ?";
            $params[] = $excludeDefenseId;
        }

        $row = $this->db->fetchOne($sql, $params);
        return ((int)($row['count'] ?? 0)) > 0;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function resolveTimeWindow(string $defenseDate, ?string $startTime = null, ?string $endTime = null): array
    {
        $trimmed = trim($defenseDate);
        if ($trimmed === '') {
            throw new \InvalidArgumentException('Thời điểm bảo vệ không được để trống.');
        }

        $baseDt = new \DateTimeImmutable($trimmed);
        $dateOnly = $baseDt->format('Y-m-d');

        if ($startTime !== null && trim($startTime) !== '') {
            $normStart = self::normalizeTimeString($startTime);
            $startDt = new \DateTimeImmutable($dateOnly . ' ' . $normStart);
        } else {
            $startDt = $baseDt;
        }

        if ($endTime !== null && trim($endTime) !== '') {
            $normEnd = self::normalizeTimeString($endTime);
            $endDt = new \DateTimeImmutable($dateOnly . ' ' . $normEnd);
        } else {
            $endDt = $startDt->modify('+60 minutes');
        }

        if ($endDt <= $startDt) {
            throw new \DomainException('Giờ kết thúc bảo vệ phải sau giờ bắt đầu.');
        }

        return [$startDt->format('Y-m-d H:i:s'), $endDt->format('Y-m-d H:i:s')];
    }

    private static function normalizeTimeString(string $time): string
    {
        $trimmed = trim($time);
        if (preg_match('/^\d{2}:\d{2}$/', $trimmed) === 1) {
            return $trimmed . ':00';
        }
        return $trimmed;
    }

    public function findSessionsByLecturerId(int $lecturerId, bool $onlyApproved = true): array
    {
        $sql = "
            SELECT 
                d.id as defense_id,
                d.defense_date,
                d.location as room,
                d.status as defense_status,
                d.dean_approval_status,
                r.id as reg_id,
                r.status as reg_status,
                r.grading_status,
                s.full_name as student_name,
                s.username as student_code,
                t.title as topic_title,
                t.type,
                dcm.council_role as role,
                (
                    (SELECT COUNT(*) FROM grades g WHERE g.registration_id = r.id)
                    + (SELECT COUNT(*) FROM academic_assessment_records aar WHERE aar.registration_id = r.id)
                ) as has_draft_grade,
                CASE WHEN r.grading_status = 'finalized' THEN 1 ELSE 0 END as is_signed,
                (SELECT g.final_score FROM grades g WHERE g.registration_id = r.id ORDER BY g.id DESC LIMIT 1) as final_score
            FROM defense_council_members dcm
            JOIN defenses d ON dcm.defense_id = d.id
            JOIN registrations r ON d.registration_id = r.id
            JOIN users s ON r.student_id = s.id
            JOIN topics t ON r.topic_id = t.id
            WHERE dcm.lecturer_id = ? AND d.deleted_at IS NULL AND d.status != 'cancelled'
        ";
        $params = [$lecturerId];

        if ($onlyApproved) {
            $sql .= " AND d.dean_approval_status = 'approved'";
        }

        $sql .= " ORDER BY d.defense_date ASC";

        return $this->db->fetchAll($sql, $params);
    }

    public function getSchedulesForAdmin(int $limit = 10, int $offset = 0): array
    {
        $sql = "
            SELECT 
                d.*, 
                s.full_name as student_name, 
                s.username as student_code, 
                t.title as topic_title
            FROM defenses d
            JOIN registrations r ON d.registration_id = r.id
            JOIN users s ON r.student_id = s.id
            JOIN topics t ON r.topic_id = t.id
            WHERE d.deleted_at IS NULL
            ORDER BY d.defense_date ASC
            LIMIT ? OFFSET ?
        ";
        $schedules = $this->db->fetchAll($sql, [$limit, $offset]);

        if (empty($schedules)) {
            return [];
        }

        $defenseIds = array_column($schedules, 'id');
        $placeholders = implode(',', array_fill(0, count($defenseIds), '?'));
        $members = $this->db->fetchAll("
            SELECT u.full_name, u.academic_rank, dcm.council_role, dcm.defense_id, dcm.lecturer_id
            FROM defense_council_members dcm 
            JOIN users u ON dcm.lecturer_id = u.id 
            WHERE dcm.defense_id IN ({$placeholders})
            ORDER BY FIELD(dcm.council_role, 'Chủ tịch', 'Thư ký', 'Phản biện', 'Ủy viên')
        ", $defenseIds);

        $membersByDefense = [];
        foreach ($members as $m) {
            $membersByDefense[$m['defense_id']][] = $m;
        }

        foreach ($schedules as &$s) {
            $s['members'] = $membersByDefense[$s['id']] ?? [];
        }

        return $schedules;
    }

    public function countActiveSchedules(): int
    {
        $row = $this->db->fetchOne("SELECT COUNT(*) as total FROM defenses WHERE deleted_at IS NULL");
        return (int)($row['total'] ?? 0);
    }

    public function hasGradesForRegistration(int $registrationId): bool
    {
        $row = $this->db->fetchOne(
            "SELECT COUNT(*) as total FROM grades WHERE registration_id = ?",
            [$registrationId]
        );
        return ((int)($row['total'] ?? 0)) > 0;
    }

    /**
     * @return CouncilMember[]
     */
    private function fetchMembersByDefenseId(int $defenseId): array
    {
        $rows = $this->db->fetchAll(
            "SELECT * FROM defense_council_members WHERE defense_id = ? ORDER BY FIELD(council_role, 'Chủ tịch', 'Thư ký', 'Phản biện', 'Ủy viên')",
            [$defenseId]
        );

        $members = [];
        foreach ($rows as $row) {
            $role = CouncilRole::fromLegacy($row['council_role']);
            $members[] = new CouncilMember((int)$row['defense_id'], (int)$row['lecturer_id'], $role);
        }
        return $members;
    }

    /**
     * @param CouncilMember[] $members
     */
    private function saveMembers(int $defenseId, array $members): void
    {
        $this->db->execute("DELETE FROM defense_council_members WHERE defense_id = ?", [$defenseId]);

        foreach ($members as $member) {
            $this->db->execute(
                "INSERT INTO defense_council_members (defense_id, lecturer_id, council_role) VALUES (?, ?, ?)",
                [$defenseId, $member->getLecturerId(), $member->getRole()->value]
            );
        }
    }

    public function recordAudit(int $actorId, string $action, int $defenseId, array $oldValue, array $newValue): void
    {
        try {
            $uid = $actorId > 0 ? $actorId : null;
            if ($uid !== null && !$this->db->fetchOne('SELECT id FROM users WHERE id = ? LIMIT 1', [$uid])) {
                $uid = null;
            }
            $this->db->execute(
                'INSERT INTO audit_logs (user_id, action, entity_type, entity_id, old_value, new_value, ip_address) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [
                    $uid,
                    $action,
                    'defenses',
                    $defenseId,
                    json_encode($oldValue, JSON_UNESCAPED_UNICODE),
                    json_encode($newValue, JSON_UNESCAPED_UNICODE),
                    $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
                ]
            );
        } catch (\Throwable) {
        }
    }
}
