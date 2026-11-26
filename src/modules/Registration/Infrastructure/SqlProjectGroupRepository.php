<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Infrastructure;

use DateTimeImmutable;
use InvalidArgumentException;
use SmartThesis\Modules\Registration\Domain\ProjectGroup;
use SmartThesis\Modules\Registration\Domain\ProjectGroupMember;
use SmartThesis\Modules\Registration\Domain\ProjectGroupRepositoryInterface;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

/**
 * SqlProjectGroupRepository — Triển khai lưu trữ Nhóm đồ án học phần & truy vấn Workspace sinh viên trên MySQL.
 */
final class SqlProjectGroupRepository implements ProjectGroupRepositoryInterface
{
    private DatabaseConnection $db;

    public function __construct(?DatabaseConnection $db = null)
    {
        $this->db = $db ?? DatabaseConnection::getInstance();
    }

    /**
     * @param array<string, mixed> $row
     */
    private function mapGroup(array $row): ProjectGroup
    {
        return new ProjectGroup(
            (int)$row['id'],
            (int)$row['section_id'],
            (string)$row['group_code'],
            (string)$row['group_name'],
            (string)$row['join_code'],
            (int)$row['leader_student_id'],
            !empty($row['topic_id']) ? (int)$row['topic_id'] : null,
            (int)$row['max_members'],
            (string)$row['status'],
            !empty($row['created_at']) ? new DateTimeImmutable((string)$row['created_at']) : null,
            !empty($row['updated_at']) ? new DateTimeImmutable((string)$row['updated_at']) : null
        );
    }

    /**
     * @param array<string, mixed> $row
     */
    private function mapMember(array $row): ProjectGroupMember
    {
        return new ProjectGroupMember(
            (int)$row['id'],
            (int)$row['group_id'],
            (int)$row['section_id'],
            (int)$row['student_id'],
            (string)$row['role'],
            (float)$row['contribution_weight'],
            (string)$row['status'],
            !empty($row['joined_at']) ? new DateTimeImmutable((string)$row['joined_at']) : null,
            !empty($row['left_at']) ? new DateTimeImmutable((string)$row['left_at']) : null
        );
    }

    public function findGroupById(int $groupId): ?ProjectGroup
    {
        $row = $this->db->fetchOne('SELECT * FROM project_groups WHERE id = ? LIMIT 1', [$groupId]);
        return $row ? $this->mapGroup($row) : null;
    }

    public function findGroupByIdForUpdate(int $groupId): ?ProjectGroup
    {
        $row = $this->db->fetchOne('SELECT * FROM project_groups WHERE id = ? LIMIT 1 FOR UPDATE', [$groupId]);
        return $row ? $this->mapGroup($row) : null;
    }

    public function findGroupByJoinCode(int $sectionId, string $joinCode): ?ProjectGroup
    {
        $row = $this->db->fetchOne(
            'SELECT * FROM project_groups WHERE section_id = ? AND join_code = ? LIMIT 1',
            [$sectionId, strtoupper(trim($joinCode))]
        );
        return $row ? $this->mapGroup($row) : null;
    }

    public function findGroupByJoinCodeForUpdate(int $sectionId, string $joinCode): ?ProjectGroup
    {
        $row = $this->db->fetchOne(
            'SELECT * FROM project_groups WHERE section_id = ? AND join_code = ? LIMIT 1 FOR UPDATE',
            [$sectionId, strtoupper(trim($joinCode))]
        );
        return $row ? $this->mapGroup($row) : null;
    }

    public function findActiveGroupForStudentInSection(int $studentId, int $sectionId): ?ProjectGroup
    {
        $sql = "SELECT pg.*
                FROM project_group_members pgm
                JOIN project_groups pg ON pg.id = pgm.group_id
                WHERE pgm.student_id = ?
                  AND pgm.section_id = ?
                  AND pgm.status = 'active'
                  AND pg.status != 'dissolved'
                LIMIT 1";
        if ($this->db->inTransaction()) {
            $sql .= ' FOR UPDATE';
        }
        $row = $this->db->fetchOne($sql, [$studentId, $sectionId]);
        return $row ? $this->mapGroup($row) : null;
    }

    /**
     * @return ProjectGroupMember[]
     */
    public function findActiveMembers(int $groupId): array
    {
        $rows = $this->db->fetchAll(
            "SELECT *
             FROM project_group_members
             WHERE group_id = ? AND status = 'active'
             ORDER BY FIELD(role, 'leader', 'member'), joined_at ASC, id ASC",
            [$groupId]
        );
        return array_map([$this, 'mapMember'], $rows);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getActiveMemberDetails(int $groupId): array
    {
        $rows = $this->db->fetchAll(
            "SELECT pgm.student_id, u.username, u.full_name, pgm.role, pgm.contribution_weight, pgm.status, pgm.joined_at
             FROM project_group_members pgm
             JOIN users u ON u.id = pgm.student_id
             WHERE pgm.group_id = ? AND pgm.status = 'active'
             ORDER BY FIELD(pgm.role, 'leader', 'member'), pgm.joined_at ASC, pgm.id ASC",
            [$groupId]
        );

        return array_map(static function (array $row): array {
            return [
                'student_id' => (int)$row['student_id'],
                'username' => (string)$row['username'],
                'full_name' => (string)$row['full_name'],
                'role' => (string)$row['role'],
                'contribution_weight' => (float)$row['contribution_weight'],
                'status' => (string)$row['status'],
                'joined_at' => $row['joined_at'] ?? null,
            ];
        }, $rows);
    }

    public function countActiveMembers(int $groupId): int
    {
        $row = $this->db->fetchOne(
            "SELECT COUNT(*) AS cnt FROM project_group_members WHERE group_id = ? AND status = 'active'",
            [$groupId]
        );
        return (int)($row['cnt'] ?? 0);
    }

    public function countActiveMembersForUpdate(int $groupId): int
    {
        $row = $this->db->fetchOne(
            "SELECT COUNT(*) AS cnt FROM project_group_members WHERE group_id = ? AND status = 'active' FOR UPDATE",
            [$groupId]
        );
        return (int)($row['cnt'] ?? 0);
    }

    public function countGroupsInSectionForUpdate(int $sectionId): int
    {
        // Lock section row to serialize concurrent group creation & group_code allocation
        $this->db->fetchOne('SELECT id FROM course_sections WHERE id = ? FOR UPDATE', [$sectionId]);
        $row = $this->db->fetchOne(
            "SELECT COUNT(*) AS cnt FROM project_groups WHERE section_id = ? AND status != 'dissolved' FOR UPDATE",
            [$sectionId]
        );
        return (int)($row['cnt'] ?? 0);
    }

    public function nextGroupCodeForSection(int $sectionId): string
    {
        $sql = 'SELECT group_code FROM project_groups WHERE section_id = ?';
        if ($this->db->inTransaction()) {
            $sql .= ' FOR UPDATE';
        }
        $rows = $this->db->fetchAll($sql, [$sectionId]);

        $maxNumber = 0;
        foreach ($rows as $row) {
            $code = strtoupper(trim((string)($row['group_code'] ?? '')));
            if (preg_match('/^G(\d+)$/', $code, $matches) === 1) {
                $num = (int)$matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        $next = $maxNumber + 1;
        return 'G' . str_pad((string)$next, 2, '0', STR_PAD_LEFT);
    }

    public function saveGroup(ProjectGroup $group): int
    {
        if ($group->getId() === null) {
            $this->db->execute(
                'INSERT INTO project_groups (section_id, group_code, group_name, join_code, leader_student_id, topic_id, max_members, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $group->getSectionId(),
                    $group->getGroupCode(),
                    $group->getGroupName(),
                    $group->getJoinCode(),
                    $group->getLeaderStudentId(),
                    $group->getTopicId(),
                    $group->getMaxMembers(),
                    $group->getStatus(),
                ]
            );
            $newId = $this->db->lastInsertId();
            $group->setId($newId);
            return $newId;
        }

        $this->db->execute(
            'UPDATE project_groups
             SET group_name = ?, join_code = ?, leader_student_id = ?, topic_id = ?, max_members = ?, status = ?
             WHERE id = ?',
            [
                $group->getGroupName(),
                $group->getJoinCode(),
                $group->getLeaderStudentId(),
                $group->getTopicId(),
                $group->getMaxMembers(),
                $group->getStatus(),
                $group->getId(),
            ]
        );

        return (int)$group->getId();
    }

    public function addOrReactivateMember(int $groupId, int $sectionId, int $studentId, string $role = 'member'): void
    {
        $normalizedRole = strtolower(trim($role));
        if (!in_array($normalizedRole, ProjectGroupMember::VALID_ROLES, true)) {
            throw new InvalidArgumentException("Vai trò thành viên nhóm không hợp lệ: '{$role}'.");
        }

        $selectSql = 'SELECT id, status FROM project_group_members WHERE group_id = ? AND student_id = ? LIMIT 1';
        if ($this->db->inTransaction()) {
            $selectSql .= ' FOR UPDATE';
        }
        $existing = $this->db->fetchOne($selectSql, [$groupId, $studentId]);

        if ($existing !== null) {
            $this->db->execute(
                "UPDATE project_group_members
                 SET section_id = ?, role = ?, contribution_weight = 100.00, status = 'active', joined_at = CURRENT_TIMESTAMP, left_at = NULL
                 WHERE id = ?",
                [$sectionId, $normalizedRole, (int)$existing['id']]
            );
            return;
        }

        $this->db->execute(
            "INSERT INTO project_group_members (group_id, section_id, student_id, role, contribution_weight, status)
             VALUES (?, ?, ?, ?, 100.00, 'active')",
            [$groupId, $sectionId, $studentId, $normalizedRole]
        );
    }

    public function markMemberLeft(int $groupId, int $studentId): void
    {
        $this->db->execute(
            "UPDATE project_group_members
             SET status = 'left', left_at = CURRENT_TIMESTAMP
             WHERE group_id = ? AND student_id = ? AND status = 'active'",
            [$groupId, $studentId]
        );
    }

    public function updateGroupStatusAndTopic(int $groupId, string $status, ?int $topicId): void
    {
        $normalizedStatus = strtolower(trim($status));
        if (!in_array($normalizedStatus, ProjectGroup::VALID_STATUSES, true)) {
            throw new InvalidArgumentException("Trạng thái nhóm không hợp lệ: '{$status}'.");
        }

        $this->db->execute(
            'UPDATE project_groups SET status = ?, topic_id = ? WHERE id = ?',
            [$normalizedStatus, $topicId, $groupId]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listSectionGroups(int $sectionId): array
    {
        $groups = $this->db->fetchAll(
            "SELECT pg.*, u.full_name AS leader_name, u.username AS leader_code,
                    t.title AS topic_title
             FROM project_groups pg
             JOIN users u ON u.id = pg.leader_student_id
             LEFT JOIN topics t ON t.id = pg.topic_id
             WHERE pg.section_id = ? AND pg.status != 'dissolved'
             ORDER BY pg.group_code ASC, pg.id ASC",
            [$sectionId]
        );

        if ($groups === []) {
            return [];
        }

        $groupIds = array_map(static fn (array $g): int => (int)$g['id'], $groups);
        $placeholders = implode(',', array_fill(0, count($groupIds), '?'));
        $memberRows = $this->db->fetchAll(
            "SELECT pgm.group_id, pgm.student_id, u.username, u.full_name, pgm.role, pgm.contribution_weight, pgm.status, pgm.joined_at
             FROM project_group_members pgm
             JOIN users u ON u.id = pgm.student_id
             WHERE pgm.group_id IN ({$placeholders}) AND pgm.status = 'active'
             ORDER BY FIELD(pgm.role, 'leader', 'member'), pgm.joined_at ASC, pgm.id ASC",
            $groupIds
        );

        $membersByGroup = [];
        foreach ($memberRows as $mRow) {
            $gid = (int)$mRow['group_id'];
            $membersByGroup[$gid][] = [
                'student_id' => (int)$mRow['student_id'],
                'username' => (string)$mRow['username'],
                'full_name' => (string)$mRow['full_name'],
                'role' => (string)$mRow['role'],
                'contribution_weight' => (float)$mRow['contribution_weight'],
                'status' => (string)$mRow['status'],
                'joined_at' => $mRow['joined_at'] ?? null,
            ];
        }

        return array_map(static function (array $row) use ($membersByGroup): array {
            $gid = (int)$row['id'];
            $members = $membersByGroup[$gid] ?? [];

            return [
                'id' => $gid,
                'section_id' => (int)$row['section_id'],
                'group_code' => (string)$row['group_code'],
                'group_name' => (string)$row['group_name'],
                'join_code' => (string)$row['join_code'],
                'leader_student_id' => (int)$row['leader_student_id'],
                'leader_name' => (string)$row['leader_name'],
                'leader_code' => (string)$row['leader_code'],
                'topic_id' => !empty($row['topic_id']) ? (int)$row['topic_id'] : null,
                'topic_title' => $row['topic_title'] ?? null,
                'max_members' => (int)$row['max_members'],
                'member_count' => count($members),
                'members' => $members,
                'status' => (string)$row['status'],
                'created_at' => $row['created_at'] ?? null,
                'updated_at' => $row['updated_at'] ?? null,
            ];
        }, $groups);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listStudentWorkspaces(int $studentId): array
    {
        $workspaces = [];
        $seenSectionIds = [];
        $seenRegistrationIds = [];
        $hasInternalCapstoneOrInternship = false;

        // Query 1: Active/existing registrations (excluding cancelled)
        $regRows = $this->db->fetchAll(
            "SELECT r.id AS registration_id, r.section_id, r.group_id, r.parent_registration_id,
                    r.topic_id, r.lecturer_id, r.status, r.round_id, r.outline_status,
                    r.final_submission_status, r.grading_status,
                    t.title AS topic_title, t.type AS track_type,
                    rr.semester, rr.academic_year,
                    c.course_code, c.course_name,
                    cs.section_code, cs.require_outline, cs.grading_mode, cs.max_team_size,
                    COALESCE(r.group_id, pgm.group_id) AS resolved_group_id,
                    pg.group_code, pg.group_name, pg.leader_student_id, pg.join_code
             FROM registrations r
             JOIN topics t ON r.topic_id = t.id
             LEFT JOIN registration_rounds rr ON r.round_id = rr.id
             LEFT JOIN course_sections cs ON r.section_id = cs.id
             LEFT JOIN courses c ON cs.course_id = c.id
             LEFT JOIN project_group_members pgm ON pgm.section_id = r.section_id AND pgm.student_id = r.student_id AND pgm.status = 'active'
             LEFT JOIN project_groups pg ON pg.id = COALESCE(r.group_id, pgm.group_id) AND pg.status != 'dissolved'
             WHERE r.student_id = ? AND r.status != 'cancelled'
             ORDER BY CASE WHEN r.status IN ('approved','in_progress','pending') THEN 0 ELSE 1 END,
                      (r.section_id IS NULL) DESC,
                      r.id DESC",
            [$studentId]
        );

        foreach ($regRows as $row) {
            $regId = (int)$row['registration_id'];
            $sectionId = !empty($row['section_id']) ? (int)$row['section_id'] : null;

            // If multiple non-cancelled rows exist for the same section (e.g. an older rejected + a newer active),
            // keep only the highest-priority row per section.
            if ($sectionId !== null) {
                if (isset($seenSectionIds[$sectionId])) {
                    continue;
                }
                $seenSectionIds[$sectionId] = true;
            }
            $seenRegistrationIds[$regId] = true;

            $trackType = (string)$row['track_type'];
            if (in_array($trackType, ['thesis', 'internship'], true) && (string)$row['status'] !== 'rejected') {
                $hasInternalCapstoneOrInternship = true;
            }

            $topicTitle = (string)($row['topic_title'] ?? '');
            if ($trackType === 'course_project' || $sectionId !== null) {
                $courseCode = trim((string)($row['course_code'] ?? ''));
                $courseName = trim((string)($row['course_name'] ?? ''));
                $label = $courseCode !== ''
                    ? trim($courseCode . ($courseName !== '' ? ' — ' . $courseName : ''))
                    : ($topicTitle !== '' ? $topicTitle : 'Đồ án học phần');
                $sectionCode = trim((string)($row['section_code'] ?? ''));
                $subtitle = trim($sectionCode . ($topicTitle !== '' ? ' · ' . $topicTitle : ''), ' ·');
                $requireOutline = (bool)($row['require_outline'] ?? false);
            } elseif ($trackType === 'internship') {
                $label = 'Thực tập tốt nghiệp';
                $subtitle = $topicTitle;
                $requireOutline = false;
            } else {
                $label = 'Khóa luận tốt nghiệp';
                $subtitle = $topicTitle;
                $requireOutline = true;
            }

            $workspaces[] = [
                'workspace_key' => 'reg:' . $regId,
                'registration_id' => $regId,
                'section_id' => $sectionId,
                'track_type' => $trackType,
                'label' => $label,
                'subtitle' => $subtitle,
                'semester_label' => $this->formatSemesterLabel($row['semester'] ?? null, $row['academic_year'] ?? null),
                'status' => (string)$row['status'],
                'group_id' => !empty($row['resolved_group_id']) ? (int)$row['resolved_group_id'] : null,
                'group_code' => !empty($row['group_code']) ? (string)$row['group_code'] : null,
                'join_code' => !empty($row['join_code']) ? (string)$row['join_code'] : null,
                'is_leader' => !empty($row['leader_student_id']) && (int)$row['leader_student_id'] === $studentId,
                'require_outline' => $requireOutline,
                'grading_status' => (string)($row['grading_status'] ?? 'pending'),
            ];
        }

        // Query 2: Enrolled course sections without a non-cancelled registration in that section
        $enrolledRows = $this->db->fetchAll(
            "SELECT cse.section_id, cse.status AS enrollment_status,
                    cs.section_code, cs.require_outline, cs.grading_mode, cs.max_team_size,
                    c.course_code, c.course_name,
                    rr.semester, rr.academic_year,
                    pg.id AS group_id, pg.group_code, pg.group_name, pg.leader_student_id, pg.join_code
             FROM course_section_enrollments cse
             JOIN course_sections cs ON cs.id = cse.section_id AND cs.deleted_at IS NULL
             JOIN courses c ON c.id = cs.course_id AND c.deleted_at IS NULL
             LEFT JOIN registration_rounds rr ON rr.id = cs.round_id
             LEFT JOIN project_group_members pgm ON pgm.section_id = cse.section_id AND pgm.student_id = cse.student_id AND pgm.status = 'active'
             LEFT JOIN project_groups pg ON pg.id = pgm.group_id AND pg.status != 'dissolved'
             WHERE cse.student_id = ?
               AND cse.status = 'enrolled'
               AND NOT EXISTS (
                   SELECT 1
                   FROM registrations r2
                   WHERE r2.student_id = cse.student_id
                     AND r2.section_id = cse.section_id
                     AND r2.status != 'cancelled'
               )
             ORDER BY rr.academic_year DESC, rr.semester DESC, c.sequence_order ASC, cs.id DESC",
            [$studentId]
        );

        foreach ($enrolledRows as $row) {
            $sectionId = (int)$row['section_id'];
            if (isset($seenSectionIds[$sectionId])) {
                continue;
            }
            $seenSectionIds[$sectionId] = true;

            $courseCode = trim((string)($row['course_code'] ?? ''));
            $courseName = trim((string)($row['course_name'] ?? ''));
            $sectionCode = trim((string)($row['section_code'] ?? ''));
            $groupCode = !empty($row['group_code']) ? (string)$row['group_code'] : null;

            $workspaces[] = [
                'workspace_key' => 'section:' . $sectionId,
                'registration_id' => null,
                'section_id' => $sectionId,
                'track_type' => 'course_project',
                'label' => trim($courseCode . ($courseName !== '' ? ' — ' . $courseName : '')),
                'subtitle' => $sectionCode . ($groupCode !== null ? ' · Nhóm ' . $groupCode : ' · Chưa đăng ký đề tài'),
                'semester_label' => $this->formatSemesterLabel($row['semester'] ?? null, $row['academic_year'] ?? null),
                'status' => (string)$row['enrollment_status'],
                'group_id' => !empty($row['group_id']) ? (int)$row['group_id'] : null,
                'group_code' => $groupCode,
                'join_code' => !empty($row['join_code']) ? (string)$row['join_code'] : null,
                'is_leader' => !empty($row['leader_student_id']) && (int)$row['leader_student_id'] === $studentId,
                'require_outline' => (bool)($row['require_outline'] ?? false),
                'grading_status' => 'pending',
            ];
        }

        // Query 3: Surface approved/ongoing/completed enterprise internships not already represented by a registration workspace
        $b2bRows = $this->db->fetchAll(
            "SELECT ei.id AS enterprise_internship_id, ei.registration_id, ei.status, ei.grading_status,
                    e.name AS enterprise_name, et.title AS topic_title
             FROM enterprise_internships ei
             JOIN enterprises e ON e.id = ei.enterprise_id
             LEFT JOIN enterprise_topics et ON et.id = ei.topic_id
             WHERE ei.student_id = ? AND ei.status IN ('approved', 'ongoing', 'completed')
             ORDER BY ei.id DESC",
            [$studentId]
        );

        foreach ($b2bRows as $row) {
            $linkedRegId = !empty($row['registration_id']) ? (int)$row['registration_id'] : null;
            if ($linkedRegId !== null && isset($seenRegistrationIds[$linkedRegId])) {
                continue;
            }

            $eiId = (int)$row['enterprise_internship_id'];
            $entName = trim((string)($row['enterprise_name'] ?? ''));
            $topicTitle = trim((string)($row['topic_title'] ?? ''));

            $workspaces[] = [
                'workspace_key' => 'b2b:' . $eiId,
                'registration_id' => $linkedRegId,
                'section_id' => null,
                'track_type' => 'b2b',
                'label' => 'Thực tập doanh nghiệp (B2B)',
                'subtitle' => trim($entName . ($topicTitle !== '' ? ' · ' . $topicTitle : ''), ' ·'),
                'semester_label' => '',
                'status' => (string)$row['status'],
                'group_id' => null,
                'group_code' => null,
                'join_code' => null,
                'is_leader' => false,
                'require_outline' => false,
                'grading_status' => (string)($row['grading_status'] ?? 'pending'),
            ];
        }

        return $workspaces;
    }

    private function formatSemesterLabel(?string $semester, ?string $academicYear): string
    {
        $sem = trim((string)($semester ?? ''));
        $year = trim((string)($academicYear ?? ''));
        if ($sem === '' && $year === '') {
            return '';
        }
        return trim($sem . ($year !== '' ? ' · ' . $year : ''), ' ·');
    }
}
