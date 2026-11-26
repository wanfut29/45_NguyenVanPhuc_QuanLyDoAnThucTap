<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Submission\Infrastructure;
use SmartThesis\Modules\Submission\Domain\ArtifactReference;
use SmartThesis\Modules\Submission\Domain\ArtifactRepositoryInterface;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

final class SqlArtifactRepository implements ArtifactRepositoryInterface
{
    public function __construct(private DatabaseConnection $db) {}
    public function findArtifacts(string $canonical): array
    {
        // Mixed legacy pointer formats have no indexed canonical column. Stream
        // DB-backed candidates per table (avoiding cross-table UNION collation mismatches)
        // and compare canonical references exactly; never use LIKE or basename.
        $queries = [
            "SELECT 'outline' AS type, id AS resource_id, student_id, lecturer_id, group_id, outline_file AS pointer FROM registrations WHERE outline_file IS NOT NULL",
            "SELECT 'weekly_report' AS type, w.id AS resource_id, r.student_id, r.lecturer_id, r.group_id, w.file_path AS pointer FROM weekly_reports w JOIN registrations r ON r.id=w.registration_id WHERE w.file_path IS NOT NULL",
            "SELECT 'final_submission' AS type, s.id AS resource_id, r.student_id, r.lecturer_id, r.group_id, s.file_path AS pointer FROM submissions s JOIN registrations r ON r.id=s.registration_id WHERE s.file_path IS NOT NULL",
            "SELECT 'tp3_proof' AS type, id AS resource_id, student_id, lecturer_id, group_id, tp3_proof_url AS pointer FROM registrations WHERE tp3_proof_url IS NOT NULL",
            "SELECT 'post_defense_revision' AS type, id AS resource_id, student_id, lecturer_id, group_id, post_defense_file AS pointer FROM registrations WHERE post_defense_file IS NOT NULL",
            "SELECT 'b2b_tp3_proof' AS type, ei.id AS resource_id, ei.student_id, COALESCE(r.lecturer_id, ta.lecturer_id, 0) AS lecturer_id, ei.tp3_proof_url AS pointer FROM enterprise_internships ei LEFT JOIN registrations r ON r.id=ei.registration_id LEFT JOIN topic_applications ta ON ta.id=ei.application_id WHERE ei.tp3_proof_url IS NOT NULL",
            "SELECT 'b2b_weekly_report' AS type, ewr.id AS resource_id, ei.student_id, COALESCE(r.lecturer_id, ta.lecturer_id, 0) AS lecturer_id, ewr.file_path AS pointer FROM enterprise_weekly_reports ewr JOIN enterprise_internships ei ON ei.id=ewr.internship_id LEFT JOIN registrations r ON r.id=ei.registration_id LEFT JOIN topic_applications ta ON ta.id=ei.application_id WHERE ewr.file_path IS NOT NULL",
            "SELECT 'research_achievement' AS type, ra.id AS resource_id, ra.student_id, COALESCE(r.lecturer_id, 0) AS lecturer_id, ra.evidence_url AS pointer FROM research_achievements ra LEFT JOIN registrations r ON r.id=ra.registration_id WHERE ra.evidence_url IS NOT NULL",
        ];

        $matches = [];
        $groupMembersCache = [];
        foreach ($queries as $sql) {
            $stmt = $this->db->query($sql);
            while ($row = $stmt->fetch()) {
                if (is_string($row['pointer'] ?? null) && ArtifactReference::canonical($row['pointer']) === $canonical) {
                    $groupId = isset($row['group_id']) && $row['group_id'] !== null ? (int)$row['group_id'] : 0;
                    if ($groupId > 0) {
                        if (!array_key_exists($groupId, $groupMembersCache)) {
                            $memberIds = [];
                            foreach ($this->db->fetchAll('SELECT student_id FROM registrations WHERE group_id = ?', [$groupId]) as $regMember) {
                                $memberIds[(int)$regMember['student_id']] = (int)$regMember['student_id'];
                            }
                            foreach ($this->db->fetchAll("SELECT student_id FROM project_group_members WHERE group_id = ? AND status = 'active'", [$groupId]) as $groupMember) {
                                $memberIds[(int)$groupMember['student_id']] = (int)$groupMember['student_id'];
                            }
                            $groupMembersCache[$groupId] = array_values($memberIds);
                        }
                        $row['group_member_ids'] = $groupMembersCache[$groupId];
                    }
                    $matches[] = $row;
                }
            }
        }
        return $matches;
    }
}
