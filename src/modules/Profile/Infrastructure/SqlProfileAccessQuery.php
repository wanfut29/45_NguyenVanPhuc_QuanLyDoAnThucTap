<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Profile\Infrastructure;
use SmartThesis\Modules\Profile\Domain\ProfileAccessQueryInterface;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
final class SqlProfileAccessQuery implements ProfileAccessQueryInterface {
    public function __construct(private ?DatabaseConnection $database=null) {}
    private function db(): DatabaseConnection { return $this->database??=DatabaseConnection::getInstance(); }
    public function findActiveActor(int $actorId): ?array {
        return $this->db()->fetchOne("SELECT id,role FROM users WHERE id=? AND is_active=1 AND account_status='active' AND deleted_at IS NULL",[$actorId]);
    }
    public function getSupervisedScopes(int $lecturerId,int $studentId): array {
        $db = $this->db();
        $regs = $db->fetchAll(
            "SELECT DISTINCT r.id
             FROM registrations r
             LEFT JOIN course_sections cs ON cs.id = r.section_id
             WHERE r.student_id = ?
               AND r.status NOT IN ('rejected','cancelled')
               AND (r.lecturer_id = ? OR cs.lecturer_id = ? OR cs.examiner_id = ?)",
            [$studentId, $lecturerId, $lecturerId, $lecturerId]
        );
        $apps = $db->fetchAll("SELECT ei.id FROM topic_applications ta JOIN enterprise_internships ei ON ei.application_id=ta.id AND ei.student_id=ta.student_id JOIN registrations r ON r.id=ei.registration_id AND r.student_id=ei.student_id WHERE r.lecturer_id=? AND r.student_id=? AND ta.status='accepted'", [$lecturerId, $studentId]);
        return [
            'registrations' => array_column($regs, 'id'),
            'internships' => array_column($apps, 'id'),
        ];
    }
}
