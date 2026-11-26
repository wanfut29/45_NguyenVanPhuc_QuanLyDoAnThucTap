<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Academic\Infrastructure;

use SmartThesis\Modules\Academic\Domain\StudentProfile;
use SmartThesis\Modules\Academic\Domain\StudentProfileRepositoryInterface;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

/**
 * SqlStudentProfileRepository — Triển khai lưu trữ và truy vấn hồ sơ học vụ sinh viên từ bảng `users`.
 *
 * Chỉ truy xuất và cập nhật các cột nghiệp vụ học vụ (GPA, tín chỉ, lớp, điều kiện đồ án),
 * tuyệt đối không can thiệp vào mật khẩu, vai trò hoặc phiên đăng nhập.
 */
class SqlStudentProfileRepository implements StudentProfileRepositoryInterface
{
    private DatabaseConnection $db;

    public function __construct(?DatabaseConnection $db = null)
    {
        $this->db = $db ?? DatabaseConnection::getInstance();
    }

    private function mapRowToProfile(array $row): StudentProfile
    {
        return new StudentProfile(
            (int)$row['id'],
            $row['class_name'] ?? null,
            (int)($row['credits_accumulated'] ?? 0),
            (int)($row['total_credits_required'] ?? 150),
            (float)($row['gpa'] ?? 0.0),
            (bool)($row['thesis_eligible'] ?? false),
            isset($row['conduct_points']) ? (int)$row['conduct_points'] : 0,
            (int)($row['training_points'] ?? 0),
            $row['department'] ?? null
        );
    }

    public function findByUserId(int $userId): ?StudentProfile
    {
        $sql = "SELECT id, class_name, credits_accumulated, total_credits_required, gpa, 
                       thesis_eligible, conduct_points, training_points, department 
                FROM users 
                WHERE id = ? AND deleted_at IS NULL";

        $row = $this->db->fetchOne($sql, [$userId]);
        if (!$row) {
            return null;
        }

        return $this->mapRowToProfile($row);
    }

    public function save(StudentProfile $profile): bool
    {
        $sql = "UPDATE users 
                SET class_name = ?, 
                    credits_accumulated = ?, 
                    total_credits_required = ?, 
                    gpa = ?, 
                    thesis_eligible = ?, 
                    conduct_points = ?, 
                    training_points = ?, 
                    department = ? 
                WHERE id = ?";

        return $this->db->execute($sql, [
            $profile->getClassName(),
            $profile->getCreditsAccumulated(),
            $profile->getTotalCreditsRequired(),
            $profile->getGpa(),
            $profile->isThesisEligibleFlag() ? 1 : 0,
            $profile->getConductPoints(),
            $profile->getTrainingPoints(),
            $profile->getDepartment(),
            $profile->getUserId(),
        ]) >= 0;
    }

    public function updateThesisEligibility(int $userId, bool $eligible): bool
    {
        $sql = "UPDATE users SET thesis_eligible = ? WHERE id = ? AND deleted_at IS NULL";
        return $this->db->execute($sql, [$eligible ? 1 : 0, $userId]) >= 0;
    }

    public function countEligibleStudents(): int
    {
        $sql = "SELECT COUNT(*) as count FROM users WHERE role = 'student' AND deleted_at IS NULL AND thesis_eligible = 1";
        $row = $this->db->fetchOne($sql);
        return (int)($row['count'] ?? 0);
    }

    public function countTotalStudents(): int
    {
        $sql = "SELECT COUNT(*) as count FROM users WHERE role = 'student' AND deleted_at IS NULL";
        $row = $this->db->fetchOne($sql);
        return (int)($row['count'] ?? 0);
    }

    public function findEligibleStudentIds(): array
    {
        $sql = "SELECT id FROM users WHERE role = 'student' AND deleted_at IS NULL AND thesis_eligible = 1";
        $rows = $this->db->fetchAll($sql);

        $ids = [];
        foreach ($rows as $row) {
            $ids[] = (int)$row['id'];
        }

        return $ids;
    }

    public function hasApprovedException(int $userId): bool
    {
        $row = $this->db->fetchOne(
            "SELECT id FROM exception_requests WHERE student_id = ? AND status = 'approved' LIMIT 1",
            [$userId]
        );
        return $row !== null;
    }
}
