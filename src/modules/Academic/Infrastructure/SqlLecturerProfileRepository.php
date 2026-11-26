<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Academic\Infrastructure;

use SmartThesis\Modules\Academic\Domain\LecturerProfile;
use SmartThesis\Modules\Academic\Domain\LecturerProfileRepositoryInterface;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

/**
 * SqlLecturerProfileRepository — Triển khai lưu trữ và truy vấn hồ sơ giảng viên & định mức từ bảng `users`.
 */
class SqlLecturerProfileRepository implements LecturerProfileRepositoryInterface
{
    private DatabaseConnection $db;

    public function __construct(?DatabaseConnection $db = null)
    {
        $this->db = $db ?? DatabaseConnection::getInstance();
    }

    private function mapRowToProfile(array $row): LecturerProfile
    {
        return new LecturerProfile(
            (int)$row['id'],
            $row['academic_rank'] ?? null,
            $row['department'] ?? null,
            $row['expertise'] ?? null,
            $row['skills'] ?? null,
            (int)($row['max_students_quota'] ?? 5)
        );
    }

    public function findByUserId(int $userId): ?LecturerProfile
    {
        $sql = "SELECT id, academic_rank, department, expertise, skills, max_students_quota 
                FROM users 
                WHERE id = ?
                  AND role = 'lecturer'
                  AND is_active = 1
                  AND account_status = 'active'
                  AND is_deleted = 0
                  AND deleted_at IS NULL";

        $row = $this->db->fetchOne($sql, [$userId]);
        if (!$row) {
            return null;
        }

        return $this->mapRowToProfile($row);
    }

    public function save(LecturerProfile $profile): bool
    {
        $sql = "UPDATE users 
                SET academic_rank = ?, 
                    department = ?, 
                    expertise = ?, 
                    skills = ?, 
                    max_students_quota = ? 
                WHERE id = ?";

        return $this->db->execute($sql, [
            $profile->getAcademicRank(),
            $profile->getDepartment(),
            $profile->getExpertise(),
            $profile->getSkills(),
            $profile->getMaxStudentsQuota(),
            $profile->getUserId(),
        ]) >= 0;
    }

    public function updateQuota(int $userId, int $newQuota): bool
    {
        $sql = "UPDATE users SET max_students_quota = ? WHERE id = ? AND deleted_at IS NULL";
        return $this->db->execute($sql, [max(0, $newQuota), $userId]) >= 0;
    }

    public function countCurrentSupervisedStudents(int $lecturerId, ?string $track = null, ?int $roundId = null): int
    {
        $sql = "SELECT COUNT(*) as count
                FROM registrations r
                JOIN topics t ON t.id = r.topic_id
                WHERE r.lecturer_id = ?
                  AND r.section_id IS NULL
                  AND r.status IN ('approved', 'in_progress')";
        $params = [$lecturerId];
        if ($track !== null && in_array($track, ['thesis', 'internship'], true)) {
            $sql .= " AND t.type = ?";
            $params[] = $track;
        } else {
            $sql .= " AND t.type IN ('thesis', 'internship')";
        }
        if ($roundId !== null && $roundId > 0) {
            $sql .= " AND r.round_id = ?";
            $params[] = $roundId;
        }
        $row = $this->db->fetchOne($sql, $params);
        return (int)($row['count'] ?? 0);
    }

    public function findAllWithSupervisionStats(int $limit = 10, int $offset = 0, ?int $roundId = null): array
    {
        // Parameterized limit & offset
        $limit = max(1, $limit);
        $offset = max(0, $offset);

        $roundFilter = ($roundId !== null && $roundId > 0) ? " AND r.round_id = ?" : "";
        $params = ($roundId !== null && $roundId > 0) ? [$roundId, $roundId, $roundId] : [];

        $sql = "SELECT u.id, u.full_name, u.academic_rank, u.department, u.max_students_quota,
                (SELECT COUNT(*)
                 FROM registrations r
                 JOIN topics t ON t.id = r.topic_id
                 WHERE r.lecturer_id = u.id
                   AND r.section_id IS NULL
                   AND r.status IN ('approved', 'in_progress')
                   AND t.type IN ('thesis', 'internship'){$roundFilter}) as current_students,
                (SELECT COUNT(*)
                 FROM registrations r
                 JOIN topics t ON t.id = r.topic_id
                 WHERE r.lecturer_id = u.id
                   AND r.section_id IS NULL
                   AND r.status IN ('approved', 'in_progress')
                   AND t.type = 'thesis'{$roundFilter}) as thesis_students,
                (SELECT COUNT(*)
                 FROM registrations r
                 JOIN topics t ON t.id = r.topic_id
                 WHERE r.lecturer_id = u.id
                   AND r.section_id IS NULL
                   AND r.status IN ('approved', 'in_progress')
                   AND t.type = 'internship'{$roundFilter}) as internship_students,
                (SELECT COUNT(*)
                 FROM course_sections cs
                 WHERE cs.lecturer_id = u.id
                   AND cs.deleted_at IS NULL
                   AND cs.status IN ('open', 'in_progress')) as active_course_sections
                FROM users u
                WHERE u.role = 'lecturer' AND u.deleted_at IS NULL
                ORDER BY u.full_name ASC
                LIMIT {$limit} OFFSET {$offset}";

        return $this->db->fetchAll($sql, $params);
    }

    public function countTotalLecturers(): int
    {
        $sql = "SELECT COUNT(*) as total FROM users WHERE role = 'lecturer' AND deleted_at IS NULL";
        $row = $this->db->fetchOne($sql);
        return (int)($row['total'] ?? 0);
    }
}
