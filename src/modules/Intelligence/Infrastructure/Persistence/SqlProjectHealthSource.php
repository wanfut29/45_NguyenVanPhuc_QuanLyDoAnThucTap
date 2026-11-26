<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Infrastructure\Persistence;

use PDO;
use SmartThesis\Modules\Intelligence\Domain\Model\ProjectHealthAssessment;
use SmartThesis\Modules\Intelligence\Domain\Port\ProjectHealthSourceInterface;
use SmartThesis\Modules\Intelligence\Domain\ReadModel\ProjectActivityReadModel;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

/**
 * Minimal read-only SQL projection for AI04 project-health analysis.
 */
class SqlProjectHealthSource implements ProjectHealthSourceInterface
{
    /** @var PDO|object */
    private object $pdo;

    public function __construct(?object $pdo = null)
    {
        $this->pdo = $pdo ?? DatabaseConnection::getInstance()->getPdo();
    }

    public function findAvailableTracks(int $studentId): ?array
    {
        $student = $this->pdo->prepare(
            "SELECT 1 FROM users
             WHERE id = :id AND role = 'student' AND is_active = 1
               AND deleted_at IS NULL AND is_deleted = 0
             LIMIT 1"
        );
        $student->execute([':id' => $studentId]);
        if ($student->fetchColumn() === false) {
            return null;
        }

        $tracks = $this->pdo->prepare(
            "SELECT
                EXISTS(
                    SELECT 1 FROM registrations
                    WHERE student_id = :thesis_student
                      AND section_id IS NULL
                      AND status NOT IN ('rejected', 'cancelled')
                ) AS has_thesis,
                EXISTS(
                    SELECT 1 FROM enterprise_internships
                    WHERE student_id = :internship_student AND status <> 'revoked'
                ) AS has_internship,
                EXISTS(
                    SELECT 1 FROM registrations
                    WHERE student_id = :course_project_student
                      AND section_id IS NOT NULL
                      AND status NOT IN ('rejected', 'cancelled')
                ) AS has_course_project"
        );
        $tracks->execute([
            ':thesis_student' => $studentId,
            ':internship_student' => $studentId,
            ':course_project_student' => $studentId,
        ]);
        $row = $tracks->fetch(PDO::FETCH_ASSOC) ?: [];

        if (!empty($row['has_thesis']) || !empty($row['has_internship']) || !empty($row['has_course_project'])) {
            return [
                ProjectHealthAssessment::TRACK_THESIS => !empty($row['has_thesis']),
                ProjectHealthAssessment::TRACK_INTERNSHIP => !empty($row['has_internship']),
                ProjectHealthAssessment::TRACK_COURSE_PROJECT => !empty($row['has_course_project']),
            ];
        }
        return [
            ProjectHealthAssessment::TRACK_THESIS => false,
            ProjectHealthAssessment::TRACK_INTERNSHIP => false,
            ProjectHealthAssessment::TRACK_COURSE_PROJECT => false,
        ];
    }

    public function findStudentActivity(int $studentId, string $track): ?ProjectActivityReadModel
    {
        if ($track === ProjectHealthAssessment::TRACK_THESIS) {
            return $this->findThesisActivity($studentId);
        }
        if ($track === ProjectHealthAssessment::TRACK_INTERNSHIP) {
            return $this->findInternshipActivity($studentId);
        }
        if ($track === ProjectHealthAssessment::TRACK_COURSE_PROJECT) {
            return $this->findCourseProjectActivity($studentId);
        }
        return null;
    }

    private function findThesisActivity(int $studentId): ?ProjectActivityReadModel
    {
        $registration = $this->pdo->prepare(
            "SELECT id AS registration_id, status AS registration_status, outline_status,
                    start_date, eligible_for_defense, final_submission_status
             FROM registrations
             WHERE student_id = :student_id
               AND section_id IS NULL
               AND status NOT IN ('rejected', 'cancelled')
             ORDER BY registration_date DESC, id DESC
             LIMIT 1"
        );
        $registration->execute([':student_id' => $studentId]);
        $row = $registration->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        $registrationId = (int)$row['registration_id'];
        $reports = $this->pdo->prepare(
            "SELECT status,
                    CASE WHEN lecturer_comment IS NOT NULL AND TRIM(lecturer_comment) <> '' THEN 1 ELSE 0 END
                        AS has_lecturer_feedback
             FROM weekly_reports
             WHERE registration_id = :registration_id
             ORDER BY week_number ASC, id ASC"
        );
        $reports->execute([':registration_id' => $registrationId]);

        $milestones = $this->pdo->prepare(
            "SELECT deadline_date, status, submitted_at,
                    CASE WHEN lecturer_comment IS NOT NULL AND TRIM(lecturer_comment) <> '' THEN 1 ELSE 0 END
                        AS has_lecturer_feedback
             FROM thesis_milestones
             WHERE reg_id = :registration_id
             ORDER BY phase_order ASC, id ASC"
        );
        $milestones->execute([':registration_id' => $registrationId]);

        $submissions = $this->pdo->prepare(
            "SELECT status FROM submissions
             WHERE registration_id = :registration_id
             ORDER BY submitted_at ASC, id ASC"
        );
        $submissions->execute([':registration_id' => $registrationId]);

        return new ProjectActivityReadModel(
            $studentId,
            [
                'registration_id' => $registrationId,
                'registration_status' => (string)($row['registration_status'] ?? 'pending'),
                'outline_status' => (string)($row['outline_status'] ?? 'none'),
                'start_date' => $row['start_date'] ? (string)$row['start_date'] : null,
                'eligible_for_defense' => !empty($row['eligible_for_defense']),
                'final_submission_status' => (string)($row['final_submission_status'] ?? 'none'),
                'weekly_reports' => $reports->fetchAll(PDO::FETCH_ASSOC) ?: [],
                'milestones' => $milestones->fetchAll(PDO::FETCH_ASSOC) ?: [],
                'submissions' => $submissions->fetchAll(PDO::FETCH_ASSOC) ?: [],
            ],
            null
        );
    }

    private function findCourseProjectActivity(int $studentId): ?ProjectActivityReadModel
    {
        $registration = $this->pdo->prepare(
            "SELECT r.id AS registration_id, r.status AS registration_status, r.outline_status,
                    r.start_date, r.approved_at, r.eligible_for_defense, r.final_submission_status,
                    r.section_id, r.group_id, COALESCE(cs.require_outline, 0) AS require_outline
             FROM registrations r
             LEFT JOIN course_sections cs ON cs.id = r.section_id
             WHERE r.student_id = :student_id
               AND r.section_id IS NOT NULL
               AND r.status NOT IN ('rejected', 'cancelled')
             ORDER BY r.registration_date DESC, r.id DESC
             LIMIT 1"
        );
        $registration->execute([':student_id' => $studentId]);
        $row = $registration->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        $registrationId = (int)$row['registration_id'];
        $groupId = isset($row['group_id']) && $row['group_id'] !== null && (int)$row['group_id'] > 0
            ? (int)$row['group_id']
            : null;

        $groupRegIds = [$registrationId];
        if ($groupId !== null) {
            $groupStmt = $this->pdo->prepare(
                "SELECT id FROM registrations
                 WHERE group_id = :group_id AND status NOT IN ('rejected', 'cancelled')
                 ORDER BY id ASC"
            );
            $groupStmt->execute([':group_id' => $groupId]);
            $siblingIds = array_map('intval', $groupStmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
            $groupRegIds = array_values(array_unique(array_merge([$registrationId], array_filter($siblingIds, static fn(int $id): bool => $id > 0))));
        }

        $inPlaceholders = implode(',', array_fill(0, count($groupRegIds), '?'));

        $reportsStmt = $this->pdo->prepare(
            "SELECT week_number, status,
                    CASE WHEN lecturer_comment IS NOT NULL AND TRIM(lecturer_comment) <> '' THEN 1 ELSE 0 END
                        AS has_lecturer_feedback
             FROM weekly_reports
             WHERE registration_id IN ({$inPlaceholders})
             ORDER BY week_number ASC, id ASC"
        );
        $reportsStmt->execute($groupRegIds);
        $rawReports = $reportsStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        // Deduplicate group weekly reports by week_number so teammate reports count once per week
        $byWeek = [];
        $statusPriority = ['approved' => 3, 'revision_required' => 2, 'pending' => 1];
        foreach ($rawReports as $rep) {
            $wk = (int)($rep['week_number'] ?? 0);
            $st = (string)($rep['status'] ?? 'pending');
            $fb = !empty($rep['has_lecturer_feedback']) ? 1 : 0;
            if (!isset($byWeek[$wk])) {
                $byWeek[$wk] = ['status' => $st, 'has_lecturer_feedback' => $fb];
            } else {
                $existingRank = $statusPriority[$byWeek[$wk]['status']] ?? 0;
                $newRank = $statusPriority[$st] ?? 0;
                if ($newRank > $existingRank) {
                    $byWeek[$wk]['status'] = $st;
                }
                if ($fb === 1) {
                    $byWeek[$wk]['has_lecturer_feedback'] = 1;
                }
            }
        }
        ksort($byWeek, SORT_NUMERIC);
        $weeklyReports = array_values($byWeek);

        $milestonesStmt = $this->pdo->prepare(
            "SELECT deadline_date, status, submitted_at,
                    CASE WHEN lecturer_comment IS NOT NULL AND TRIM(lecturer_comment) <> '' THEN 1 ELSE 0 END
                        AS has_lecturer_feedback
             FROM thesis_milestones
             WHERE reg_id IN ({$inPlaceholders})
             ORDER BY phase_order ASC, id ASC"
        );
        $milestonesStmt->execute($groupRegIds);

        $submissionsStmt = $this->pdo->prepare(
            "SELECT status FROM submissions
             WHERE registration_id IN ({$inPlaceholders})
             ORDER BY submitted_at ASC, id ASC"
        );
        $submissionsStmt->execute($groupRegIds);

        $startDate = !empty($row['start_date'])
            ? (string)$row['start_date']
            : (!empty($row['approved_at']) ? substr((string)$row['approved_at'], 0, 10) : null);

        return new ProjectActivityReadModel(
            $studentId,
            [
                'registration_id' => $registrationId,
                'section_id' => (int)$row['section_id'],
                'group_id' => $groupId,
                'require_outline' => !empty($row['require_outline']),
                'registration_status' => (string)($row['registration_status'] ?? 'pending'),
                'outline_status' => (string)($row['outline_status'] ?? 'none'),
                'start_date' => $startDate,
                'eligible_for_defense' => !empty($row['eligible_for_defense']),
                'final_submission_status' => (string)($row['final_submission_status'] ?? 'none'),
                'weekly_reports' => $weeklyReports,
                'milestones' => $milestonesStmt->fetchAll(PDO::FETCH_ASSOC) ?: [],
                'submissions' => $submissionsStmt->fetchAll(PDO::FETCH_ASSOC) ?: [],
            ],
            null
        );
    }

    private function findInternshipActivity(int $studentId): ?ProjectActivityReadModel
    {
        $internship = $this->pdo->prepare(
            "SELECT id AS internship_id, status AS internship_status, created_at
             FROM enterprise_internships
             WHERE student_id = :student_id AND status <> 'revoked'
             ORDER BY created_at DESC, id DESC
             LIMIT 1"
        );
        $internship->execute([':student_id' => $studentId]);
        $row = $internship->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        $internshipId = (int)$row['internship_id'];
        $reports = $this->pdo->prepare(
            "SELECT enterprise_verified_status,
                    CASE WHEN lecturer_comment IS NOT NULL AND TRIM(lecturer_comment) <> '' THEN 1 ELSE 0 END
                        AS has_lecturer_feedback,
                    CASE WHEN company_comment IS NOT NULL AND TRIM(company_comment) <> '' THEN 1 ELSE 0 END
                        AS has_company_feedback,
                    CASE WHEN enterprise_comment IS NOT NULL AND TRIM(enterprise_comment) <> '' THEN 1 ELSE 0 END
                        AS has_enterprise_feedback
             FROM enterprise_weekly_reports
             WHERE internship_id = :internship_id
             ORDER BY week_number ASC, id ASC"
        );
        $reports->execute([':internship_id' => $internshipId]);

        $submissionCount = $this->pdo->prepare(
            "SELECT COUNT(*) FROM submissions WHERE internship_id = :internship_id"
        );
        $submissionCount->execute([':internship_id' => $internshipId]);

        $evaluation = $this->pdo->prepare(
            "SELECT 1 FROM enterprise_evaluations
             WHERE internship_id = :internship_id
             LIMIT 1"
        );
        $evaluation->execute([':internship_id' => $internshipId]);

        return new ProjectActivityReadModel(
            $studentId,
            null,
            [
                'internship_id' => $internshipId,
                'internship_status' => (string)($row['internship_status'] ?? 'ongoing'),
                'created_at' => $row['created_at'] ? (string)$row['created_at'] : null,
                'enterprise_reports' => $reports->fetchAll(PDO::FETCH_ASSOC) ?: [],
                'submission_count' => (int)$submissionCount->fetchColumn(),
                'evaluation_present' => $evaluation->fetchColumn() !== false,
            ]
        );
    }

    public function isStudentSupervisedByLecturerForTrack(
        int $studentId,
        int $lecturerId,
        string $track
    ): bool {
        if ($track === ProjectHealthAssessment::TRACK_THESIS) {
            $statement = $this->pdo->prepare(
                "SELECT 1 FROM registrations
                 WHERE student_id = :student_id AND lecturer_id = :lecturer_id
                   AND section_id IS NULL
                   AND status NOT IN ('rejected', 'cancelled')
                 LIMIT 1"
            );
            $statement->execute([':student_id' => $studentId, ':lecturer_id' => $lecturerId]);
            return $statement->fetchColumn() !== false;
        }
        if ($track === ProjectHealthAssessment::TRACK_COURSE_PROJECT) {
            $statement = $this->pdo->prepare(
                "SELECT 1 FROM registrations r
                 LEFT JOIN course_sections cs ON cs.id = r.section_id
                 WHERE r.student_id = :student_id
                   AND r.section_id IS NOT NULL
                   AND r.status NOT IN ('rejected', 'cancelled')
                   AND (r.lecturer_id = :lecturer_id OR cs.lecturer_id = :cs_lecturer_id OR cs.examiner_id = :cs_examiner_id)
                 LIMIT 1"
            );
            $statement->execute([
                ':student_id' => $studentId,
                ':lecturer_id' => $lecturerId,
                ':cs_lecturer_id' => $lecturerId,
                ':cs_examiner_id' => $lecturerId,
            ]);
            return $statement->fetchColumn() !== false;
        }
        if ($track === ProjectHealthAssessment::TRACK_INTERNSHIP) {
            $statement = $this->pdo->prepare(
                "SELECT 1 FROM enterprise_internships ei
                 JOIN topic_applications ta
                   ON ta.topic_id = ei.topic_id AND ta.student_id = ei.student_id
                 WHERE ei.student_id = :student_id AND ta.lecturer_id = :lecturer_id
                   AND ta.status = 'accepted' AND ei.status <> 'revoked'
                 LIMIT 1"
            );
            $statement->execute([':student_id' => $studentId, ':lecturer_id' => $lecturerId]);
            return $statement->fetchColumn() !== false;
        }
        return false;
    }

    public function isStudentAssignedToEnterprise(int $studentId, int $enterpriseId): bool
    {
        $statement = $this->pdo->prepare(
            "SELECT 1 FROM enterprise_internships
             WHERE student_id = :student_id AND enterprise_id = :enterprise_id
               AND status <> 'revoked'
             LIMIT 1"
        );
        $statement->execute([':student_id' => $studentId, ':enterprise_id' => $enterpriseId]);
        return $statement->fetchColumn() !== false;
    }

    public function findEnterpriseIdByUserId(int $userId): ?int
    {
        $statement = $this->pdo->prepare(
            "SELECT e.id
             FROM users u
             JOIN enterprises e ON (e.id = u.id OR e.email = u.email)
             WHERE u.id = :user_id AND u.role = 'enterprise' AND u.is_active = 1
               AND u.deleted_at IS NULL AND u.is_deleted = 0 AND e.status = 'active'
             ORDER BY (e.id = u.id) DESC
             LIMIT 1"
        );
        $statement->execute([':user_id' => $userId]);
        $enterpriseId = $statement->fetchColumn();
        return $enterpriseId !== false ? (int)$enterpriseId : null;
    }
}
