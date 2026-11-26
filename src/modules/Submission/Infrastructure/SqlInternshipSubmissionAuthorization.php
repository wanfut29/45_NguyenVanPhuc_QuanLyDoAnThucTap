<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Submission\Infrastructure;
use PDO;
use DomainException;
use SmartThesis\Modules\Submission\Domain\InternshipSubmissionAuthorizationInterface;
final class SqlInternshipSubmissionAuthorization implements InternshipSubmissionAuthorizationInterface
{
    public function __construct(private readonly PDO $db) {}
    public function assertCanSubmit(int $studentId,?int $internshipId,?int $registrationId,bool $lock=false): void
    {
        if (($internshipId===null)===($registrationId===null)) throw new DomainException('EXACTLY_ONE_SUBMISSION_TARGET_REQUIRED');
        $s=$this->db->prepare("SELECT id FROM users WHERE id=? AND role='student' AND is_active=1 AND account_status='active' AND deleted_at IS NULL AND is_deleted=0".($lock?' FOR UPDATE':''));$s->execute([$studentId]);
        if (!$s->fetchColumn()) throw new DomainException('SUBMISSION_OWNER_DENIED');
        if ($internshipId !== null) {
            $sql = "SELECT i.id
                    FROM enterprise_internships i
                    LEFT JOIN registrations r ON r.id = i.registration_id
                    WHERE i.id = ?
                      AND i.student_id = ?
                      AND i.status = 'ongoing'
                      AND i.is_locked = 0
                      AND COALESCE(i.grading_status, 'pending') <> 'finalized'
                      AND NOT EXISTS (
                          SELECT 1 FROM submissions s_app WHERE s_app.internship_id = i.id AND s_app.status = 'approved'
                      )
                      AND (
                          i.registration_id IS NULL
                          OR (
                              r.student_id = i.student_id
                              AND r.section_id IS NULL
                              AND r.status IN ('approved', 'in_progress')
                              AND COALESCE(r.grading_status, 'pending') <> 'finalized'
                              AND COALESCE(r.final_submission_status, 'none') <> 'approved'
                          )
                      )";
            $params = [$internshipId, $studentId];
        } else {
            $sql = "SELECT r.id
                    FROM registrations r
                    JOIN topics t ON t.id = r.topic_id
                    WHERE r.id = ?
                      AND r.student_id = ?
                      AND t.type = 'internship'
                      AND r.section_id IS NULL
                      AND r.status IN ('approved', 'in_progress')
                      AND COALESCE(r.grading_status, 'pending') <> 'finalized'
                      AND COALESCE(r.final_submission_status, 'none') <> 'approved'
                      AND NOT EXISTS (
                          SELECT 1 FROM submissions s_app WHERE s_app.registration_id = r.id AND s_app.status = 'approved'
                      )";
            $params = [$registrationId, $studentId];
        }
        $s=$this->db->prepare($sql.($lock?' FOR UPDATE':''));$s->execute($params);
        if (!$s->fetchColumn()) throw new DomainException('SUBMISSION_OWNER_OR_STAGE_DENIED');
    }
}
