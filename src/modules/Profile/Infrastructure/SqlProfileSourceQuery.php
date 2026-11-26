<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Profile\Infrastructure;
use SmartThesis\Modules\Profile\Domain\ProfileSourceQueryInterface;
use SmartThesis\Modules\Profile\Domain\AuthorizedProfileScope;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
final class SqlProfileSourceQuery implements ProfileSourceQueryInterface {
    public function __construct(private ?DatabaseConnection $database=null) {}
    private function db(): DatabaseConnection { return $this->database??=DatabaseConnection::getInstance(); }
    public function findStudent(int $studentId): ?array {
        return $this->db()->fetchOne("SELECT username,full_name,class_name,department,credits_accumulated,total_credits_required,gpa,thesis_eligible FROM users WHERE id=? AND role='student' AND deleted_at IS NULL",[$studentId]);
    }
    public function loadAcademicEvidence(int $studentId, AuthorizedProfileScope $scope): array {
        $db=$this->db();
        $traditionalQuery = "SELECT r.id registration_id,r.status registration_status,r.outline_status,r.registration_date,r.start_date,r.approved_at,r.eligible_for_defense,r.final_submission_status,r.grading_status,t.type topic_type,t.title topic_title,u.full_name supervisor_name FROM registrations r JOIN topics t ON t.id=r.topic_id JOIN users u ON u.id=r.lecturer_id WHERE r.student_id=? AND r.status NOT IN ('rejected','cancelled') AND r.section_id IS NULL AND t.type IN ('thesis', 'internship')";
        $traditionalArgs = [$studentId];
        if (!$scope->isUnrestricted) {
            if (empty($scope->allowedRegistrationIds)) {
                $traditionalQuery .= " AND 1=0";
            } else {
                $placeholders = implode(',', array_fill(0, count($scope->allowedRegistrationIds), '?'));
                $traditionalQuery .= " AND r.id IN ($placeholders)";
                $traditionalArgs = array_merge($traditionalArgs, $scope->allowedRegistrationIds);
            }
        }
        $traditionalQuery .= " ORDER BY r.registration_date DESC,r.id DESC LIMIT 1";
        $traditional = $db->fetchOne($traditionalQuery, $traditionalArgs);

        $courseProjectsQuery = "SELECT r.id AS registration_id, r.registration_date, r.approved_at, r.section_id, r.group_id,
                t.title AS topic_title,
                cs.section_code, cs.grading_mode AS section_grading_mode,
                c.course_code, c.course_name, c.credits, c.sequence_order,
                rr.semester, rr.academic_year, rr.start_date AS round_start_date,
                u.full_name AS supervisor_name,
                ex.full_name AS examiner_name,
                COALESCE(g.grading_mode, cs.grading_mode) AS grading_mode,
                g.group_base_score, g.individual_adjustment, g.final_score,
                pg.group_code, pg.group_name,
                pgm.role AS team_role,
                (SELECT COUNT(*) FROM project_group_members pgm2 WHERE pgm2.group_id = r.group_id AND pgm2.status = 'active') AS team_member_count,
                pt.title AS lineage_parent_title,
                pc.course_code AS lineage_parent_course_code,
                (SELECT COUNT(*) FROM tsa_records tr WHERE tr.registration_id = r.id) AS tsa_record_count,
                (SELECT MAX(tr.created_at) FROM tsa_records tr WHERE tr.registration_id = r.id) AS tsa_latest_at,
                (SELECT MAX(sub2.submitted_at) FROM submissions sub2 JOIN registrations sub_r2 ON sub_r2.id = sub2.registration_id WHERE sub2.registration_id = r.id OR (r.group_id IS NOT NULL AND sub_r2.group_id = r.group_id)) AS completed_at,
                (SELECT COUNT(*) FROM submissions sub JOIN registrations sub_r ON sub_r.id = sub.registration_id WHERE sub.registration_id = r.id OR (r.group_id IS NOT NULL AND sub_r.group_id = r.group_id)) AS submission_count
            FROM registrations r
            JOIN topics t ON t.id = r.topic_id
            JOIN course_sections cs ON cs.id = r.section_id
            JOIN courses c ON c.id = cs.course_id
            JOIN registration_rounds rr ON rr.id = COALESCE(cs.round_id, r.round_id)
            JOIN users u ON u.id = r.lecturer_id
            LEFT JOIN users ex ON ex.id = cs.examiner_id
            LEFT JOIN grades g ON g.registration_id = r.id
            LEFT JOIN project_groups pg ON pg.id = r.group_id
            LEFT JOIN project_group_members pgm ON pgm.group_id = r.group_id AND pgm.student_id = r.student_id AND pgm.status = 'active'
            LEFT JOIN registrations pr ON pr.id = r.parent_registration_id
            LEFT JOIN topics pt ON pt.id = pr.topic_id
            LEFT JOIN course_sections pcs ON pcs.id = pr.section_id
            LEFT JOIN courses pc ON pc.id = pcs.course_id
            WHERE r.student_id = ?
              AND r.status = 'completed'
              AND r.grading_status = 'finalized'
              AND r.section_id IS NOT NULL
              AND t.type = 'course_project'";
        $courseProjectsArgs = [$studentId];
        if (!$scope->isUnrestricted) {
            if (empty($scope->allowedRegistrationIds)) {
                $courseProjectsQuery .= " AND 1=0";
            } else {
                $placeholders = implode(',', array_fill(0, count($scope->allowedRegistrationIds), '?'));
                $courseProjectsQuery .= " AND r.id IN ($placeholders)";
                $courseProjectsArgs = array_merge($courseProjectsArgs, $scope->allowedRegistrationIds);
            }
        }
        $courseProjectsQuery .= " ORDER BY COALESCE((SELECT MAX(sub3.submitted_at) FROM submissions sub3 JOIN registrations sub_r3 ON sub_r3.id = sub3.registration_id WHERE sub3.registration_id = r.id OR (r.group_id IS NOT NULL AND sub_r3.group_id = r.group_id)), r.approved_at, r.registration_date) ASC, c.sequence_order ASC, r.id ASC";
        $courseProjects = $db->fetchAll($courseProjectsQuery, $courseProjectsArgs);

        $enterpriseQuery = "SELECT ei.id internship_id,ei.registration_id,ei.status internship_status,ei.is_locked,ei.score AS internship_score,ei.grading_status AS internship_grading_status,COALESCE(r.grading_status,ei.grading_status) AS grading_status,r.registration_date,COALESCE(r.start_date,ei.start_date) AS start_date,r.approved_at,ei.created_at,ei.signed_at,COALESCE(et.title,t_reg.title) AS topic_title,en.name enterprise_name,ta.lecturer_id,COALESCE(u.full_name,u_ta.full_name) AS supervisor_name FROM enterprise_internships ei JOIN enterprises en ON en.id=ei.enterprise_id LEFT JOIN enterprise_topics et ON et.id=ei.topic_id LEFT JOIN registrations r ON r.id=ei.registration_id AND r.student_id=ei.student_id LEFT JOIN topics t_reg ON t_reg.id=r.topic_id LEFT JOIN topic_applications ta ON ta.id=ei.application_id AND ta.student_id=ei.student_id AND ta.status='accepted' LEFT JOIN users u ON u.id=r.lecturer_id LEFT JOIN users u_ta ON u_ta.id=ta.lecturer_id WHERE ei.student_id=? AND ei.status NOT IN ('revoked')";
        $enterpriseArgs = [$studentId];
        if (!$scope->isUnrestricted) {
            if (empty($scope->allowedInternshipIds)) {
                $enterpriseQuery .= " AND 1=0";
            } else {
                $placeholders = implode(',', array_fill(0, count($scope->allowedInternshipIds), '?'));
                $enterpriseQuery .= " AND ei.id IN ($placeholders)";
                $enterpriseArgs = array_merge($enterpriseArgs, $scope->allowedInternshipIds);
            }
        }
        $enterpriseQuery .= " ORDER BY (ei.status IN ('completed','ongoing','approved')) DESC,ei.created_at DESC,ei.id DESC LIMIT 1";
        $enterprise = $db->fetchOne($enterpriseQuery, $enterpriseArgs);
        
        $registrationId=$traditional?(int)$traditional['registration_id']:($enterprise?(int)($enterprise['registration_id']??0):0);
        $internshipId=$enterprise?(int)$enterprise['internship_id']:0;
        $milestones=$registrationId?$db->fetchAll("SELECT phase_name,phase_order,deadline_date,status,submitted_at,reviewed_at FROM thesis_milestones WHERE reg_id=? ORDER BY phase_order,id",[$registrationId]):[];
        $reports=$registrationId?$db->fetchAll("SELECT week_number,status,created_at,plagiarism_score FROM weekly_reports WHERE registration_id=? ORDER BY week_number,id",[$registrationId]):[];
        $enterpriseReports=$internshipId?$db->fetchAll("SELECT week_number,status,created_at,enterprise_verified_status,verified_at,company_comment FROM enterprise_weekly_reports WHERE internship_id=? ORDER BY week_number,id",[$internshipId]):[];
        $submissions=$db->fetchAll("SELECT id,status,plagiarism_status,submitted_at FROM submissions WHERE registration_id=? OR internship_id=? ORDER BY submitted_at,id",[$registrationId,$internshipId]);
        $defense=$registrationId?$db->fetchOne("SELECT defense_date,status,dean_approval_status,approved_at FROM defenses WHERE registration_id=? AND deleted_at IS NULL ORDER BY defense_date DESC,id DESC LIMIT 1",[$registrationId]):null;
        $grade=$registrationId?$db->fetchOne("SELECT type,final_score FROM grades WHERE registration_id=? LIMIT 1",[$registrationId]):null;
        $evaluation=$internshipId?$db->fetchOne("SELECT total_score,created_at FROM enterprise_evaluations WHERE internship_id=? ORDER BY created_at DESC,id DESC LIMIT 1",[$internshipId]):null;
        return ['traditional'=>$traditional,'enterprise'=>$enterprise,'course_projects'=>$courseProjects,'milestones'=>$milestones,'weekly_reports'=>$reports,
            'enterprise_reports'=>$enterpriseReports,'submissions'=>$submissions,'defense'=>$defense,'grade'=>$grade,
            'enterprise_evaluation'=>$evaluation];
    }
}
