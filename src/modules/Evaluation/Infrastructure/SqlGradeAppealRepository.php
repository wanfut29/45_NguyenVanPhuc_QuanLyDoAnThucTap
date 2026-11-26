<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Infrastructure;

use SmartThesis\Modules\Evaluation\Domain\AppealStatus;
use SmartThesis\Modules\Evaluation\Domain\GradeAppeal;
use SmartThesis\Modules\Evaluation\Domain\GradeAppealRepositoryInterface;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

/**
 * SqlGradeAppealRepository — Triển khai GradeAppealRepositoryInterface bằng MySQL trên bảng `grade_appeals`.
 */
class SqlGradeAppealRepository implements GradeAppealRepositoryInterface
{
    private DatabaseConnection $db;

    public function __construct(?DatabaseConnection $db = null)
    {
        $this->db = $db ?? DatabaseConnection::getInstance();
    }

    public function findById(int $id): ?GradeAppeal
    {
        $sql = "SELECT * FROM grade_appeals WHERE id = ? LIMIT 1";
        $row = $this->db->fetchOne($sql, [$id]);
        return $row ? $this->mapRowToGradeAppeal($row) : null;
    }

    public function findByIdForUpdate(int $id): ?GradeAppeal
    {
        $sql = "SELECT * FROM grade_appeals WHERE id = ? LIMIT 1 FOR UPDATE";
        $row = $this->db->fetchOne($sql, [$id]);
        return $row ? $this->mapRowToGradeAppeal($row) : null;
    }

    public function findLatestByRegistrationId(int $registrationId, int $studentId): ?GradeAppeal
    {
        $sql = "
            SELECT * FROM grade_appeals 
            WHERE registration_id = ? AND student_id = ? 
            ORDER BY id DESC LIMIT 1
        ";
        $row = $this->db->fetchOne($sql, [$registrationId, $studentId]);
        return $row ? $this->mapRowToGradeAppeal($row) : null;
    }

    public function findPendingByRegistrationId(int $registrationId): ?GradeAppeal
    {
        $sql = "
            SELECT * FROM grade_appeals 
            WHERE registration_id = ? AND status = 'pending' 
            ORDER BY id DESC LIMIT 1
        ";
        $row = $this->db->fetchOne($sql, [$registrationId]);
        return $row ? $this->mapRowToGradeAppeal($row) : null;
    }

    public function save(GradeAppeal $appeal): int
    {
        if ($appeal->getId() !== null && $appeal->getId() > 0) {
            $sql = "UPDATE grade_appeals SET status = ?, dean_comment = ? WHERE id = ?";
            $this->db->execute($sql, [
                $appeal->getStatus()->getValue(),
                $appeal->getDeanComment(),
                $appeal->getId(),
            ]);
            return $appeal->getId();
        }

        $sql = "INSERT INTO grade_appeals (registration_id, student_id, reason, dean_comment, status) VALUES (?, ?, ?, ?, ?)";
        $this->db->execute($sql, [
            $appeal->getRegistrationId(),
            $appeal->getStudentId(),
            $appeal->getReason(),
            $appeal->getDeanComment(),
            $appeal->getStatus()->getValue(),
        ]);

        $newId = (int)$this->db->getPdo()->lastInsertId();
        $appeal->setId($newId);
        return $newId;
    }

    public function listPendingAppeals(): array
    {
        $sql = "
            SELECT a.*, u.full_name as student_name, u.username as student_code, t.title as topic_title,
                   g.supervisor_score, g.examiner_score, g.council_score, g.final_score
            FROM grade_appeals a
            JOIN users u ON a.student_id = u.id
            JOIN registrations r ON a.registration_id = r.id
            JOIN topics t ON r.topic_id = t.id
            LEFT JOIN grades g ON r.id = g.registration_id
            WHERE a.status = 'pending'
            ORDER BY a.created_at ASC
        ";
        return $this->db->fetchAll($sql);
    }

    private function mapRowToGradeAppeal(array $row): GradeAppeal
    {
        $createdAt = !empty($row['created_at']) ? new \DateTimeImmutable((string)$row['created_at']) : null;
        return new GradeAppeal(
            (int)$row['id'],
            (int)$row['registration_id'],
            (int)$row['student_id'],
            $row['reason'],
            $row['dean_comment'] ?? null,
            new AppealStatus($row['status'] ?? AppealStatus::PENDING),
            $createdAt
        );
    }
}
