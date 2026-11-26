<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Infrastructure\Persistence;

use PDO;
use SmartThesis\Modules\Intelligence\Domain\Port\StudentConstraintSourceInterface;
use SmartThesis\Modules\Intelligence\Domain\ReadModel\StudentAcademicProfileView;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

/**
 * SqlStudentConstraintSource — Concrete SQL adapter for student recommendation signals and constraints.
 */
class SqlStudentConstraintSource implements StudentConstraintSourceInterface
{
    /** @var PDO|object */
    private object $pdo;

    public function __construct(?object $pdo = null)
    {
        $this->pdo = $pdo ?? DatabaseConnection::getInstance()->getPdo();
    }

    public function getStudentProfile(int $studentId): ?StudentAcademicProfileView
    {
        $stmt = $this->pdo->prepare(
            "SELECT id, full_name, department, skills, expertise, gpa, thesis_eligible 
             FROM users 
             WHERE id = :id AND role = 'student' AND (deleted_at IS NULL OR is_deleted = 0)
             LIMIT 1"
        );
        $stmt->execute([':id' => $studentId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        // Parse self-declared skills from comma/semicolon separated text
        $rawSkills = (string)($row['skills'] ?? '');
        $skillList = [];
        if (trim($rawSkills) !== '') {
            $parts = preg_split('/[,;\n]+/', $rawSkills) ?: [];
            foreach ($parts as $p) {
                $cleaned = trim($p);
                if ($cleaned !== '' && !in_array($cleaned, $skillList, true)) {
                    $skillList[] = $cleaned;
                }
            }
        }

        // Query active registration if any (Core rule: prioritize capstone section_id IS NULL first)
        $regStmt = $this->pdo->prepare(
            "SELECT id, status 
             FROM registrations 
             WHERE student_id = :student_id AND status IN ('pending', 'approved') 
             ORDER BY (section_id IS NULL) DESC, id DESC 
             LIMIT 1"
        );
        $regStmt->execute([':student_id' => $studentId]);
        $regRow = $regStmt->fetch(PDO::FETCH_ASSOC);

        $activeRegId = $regRow ? (int)$regRow['id'] : null;
        $activeRegStatus = $regRow ? (string)$regRow['status'] : null;

        return new StudentAcademicProfileView(
            (int)$row['id'],
            (string)$row['full_name'],
            (string)($row['department'] ?? 'Công nghệ Thông tin'),
            $skillList,
            (string)($row['expertise'] ?? ''),
            (float)($row['gpa'] ?? 0.0),
            (int)($row['thesis_eligible'] ?? 0) === 1,
            $activeRegId,
            $activeRegStatus
        );
    }

    public function getTopicSlotAvailability(int $topicId): array
    {
        $topicStmt = $this->pdo->prepare("SELECT max_slots FROM topics WHERE id = :id LIMIT 1");
        $topicStmt->execute([':id' => $topicId]);
        $topicRow = $topicStmt->fetch(PDO::FETCH_ASSOC);

        $maxSlots = $topicRow ? max(1, (int)$topicRow['max_slots']) : 1;

        // Core rule: count distinct group/individual occupied slots where status IN ('approved', 'in_progress')
        $regStmt = $this->pdo->prepare(
            "SELECT COUNT(DISTINCT COALESCE(group_id, id)) as cnt 
             FROM registrations 
             WHERE topic_id = :topic_id AND status IN ('approved', 'in_progress')"
        );
        $regStmt->execute([':topic_id' => $topicId]);
        $regRow = $regStmt->fetch(PDO::FETCH_ASSOC);

        $registeredSlots = $regRow ? (int)$regRow['cnt'] : 0;
        $availableSlots = max(0, $maxSlots - $registeredSlots);

        return [
            'max_slots'        => $maxSlots,
            'registered_slots' => $registeredSlots,
            'available_slots'  => $availableSlots,
        ];
    }

    public function hasAuthoritativeRelationship(int $actorId, string $roleName, int $studentId): bool
    {
        if ($roleName === 'student') {
            return $actorId === $studentId;
        }
        if (in_array($roleName, ['dean', 'secretary', 'admin'], true)) {
            return true;
        }
        if ($roleName === 'lecturer') {
            $stmt = $this->pdo->prepare(
                "SELECT 1 FROM registrations 
                 WHERE lecturer_id = :lecturer_id AND student_id = :student_id 
                   AND status IN ('pending', 'approved') 
                 LIMIT 1"
            );
            $stmt->execute([':lecturer_id' => $actorId, ':student_id' => $studentId]);
            return (bool)$stmt->fetchColumn();
        }
        return false;
    }
}
