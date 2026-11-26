<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Infrastructure;

use SmartThesis\Modules\Evaluation\Domain\Tp3RepositoryInterface;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

/**
 * SqlTp3Repository — Triển khai Tp3RepositoryInterface trên CSDL MySQL.
 *
 * Quản trị trạng thái và URL minh chứng TP3 cho cả 2 loại hình đề tài:
 * - traditional: bảng `registrations`
 * - b2b: bảng `enterprise_internships`
 */
class SqlTp3Repository implements Tp3RepositoryInterface
{
    private DatabaseConnection $db;

    public function __construct(?DatabaseConnection $db = null)
    {
        $this->db = $db ?? DatabaseConnection::getInstance();
    }

    public function activeRole(int $actorId): ?string
    {
        $row = $this->db->fetchOne(
            "SELECT role FROM users WHERE id = ? AND is_active = 1 AND account_status = 'active' AND deleted_at IS NULL AND is_deleted = 0",
            [$actorId]
        );
        return $row ? (string)$row['role'] : null;
    }

    public function updateTp3Status(int $id, string $status, ?string $proofUrl, string $type = 'traditional'): bool
    {
        if (!in_array($type, ['traditional', 'b2b'], true)) {
            throw new \InvalidArgumentException('Loại hình đăng ký TP3 không hợp lệ.');
        }
        if (!in_array($status, ['pending', 'approved', 'rejected'], true)) {
            throw new \InvalidArgumentException('Trạng thái TP3 không hợp lệ.');
        }
        $table = ($type === 'b2b') ? 'enterprise_internships' : 'registrations';
        $sql = "UPDATE {$table} SET tp3_status = ?, tp3_proof_url = ? WHERE id = ?";
        return $this->db->execute($sql, [$status, $proofUrl, $id]) >= 0;
    }

    public function getTp3Metadata(int $id, string $type = 'traditional'): ?array
    {
        $lockClause = $this->db->inTransaction() ? ' FOR UPDATE' : '';
        if ($type === 'b2b') {
            $sql = "
                SELECT 
                    i.id,
                    i.student_id,
                    i.topic_id,
                    COALESCE(r.lecturer_id, ta.lecturer_id) AS lecturer_id,
                    i.status,
                    COALESCE(i.grading_status, r.grading_status) AS grading_status,
                    i.is_locked,
                    COALESCE(r.status, '') AS registration_status,
                    COALESCE(r.grading_status, '') AS registration_grading_status,
                    i.tp3_status,
                    i.tp3_proof_url,
                    'b2b' as type
                FROM enterprise_internships i
                LEFT JOIN registrations r ON r.id = i.registration_id
                LEFT JOIN topic_applications ta ON (i.application_id IS NOT NULL AND ta.id = i.application_id)
                    OR (i.application_id IS NULL AND ta.student_id = i.student_id AND ta.topic_id = i.topic_id)
                WHERE i.id = ?
                ORDER BY ta.id DESC
                LIMIT 1{$lockClause}
            ";
            return $this->db->fetchOne($sql, [$id]);
        }

        $sql = "
            SELECT 
                r.id,
                r.student_id,
                r.topic_id,
                r.lecturer_id,
                r.status,
                r.grading_status,
                r.tp3_status,
                r.tp3_proof_url,
                'traditional' as type
            FROM registrations r
            WHERE r.id = ?{$lockClause}
        ";
        return $this->db->fetchOne($sql, [$id]);
    }
}
