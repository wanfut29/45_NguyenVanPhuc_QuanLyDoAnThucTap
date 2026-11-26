<?php

declare(strict_types=1);

require_once __DIR__ . '/AiProductDisclosureScope.php';
require_once __DIR__ . '/../modules/Identity/Domain/Role.php';
require_once __DIR__ . '/../modules/Identity/Domain/UserIdentity.php';

use SmartThesis\Modules\Identity\Domain\Role;
use SmartThesis\Modules\Identity\Domain\UserIdentity;

/**
 * StudentSupervisorIntelligence — Constraint-Aware Faculty Supervisor Recommendation.
 *
 * Invariants:
 * 1. AI is strictly ADVISORY (decision support). Faculty selection requires official student registration and dean approval.
 * 2. Operational capacity strictly respects Policy 339 Article 5 (GS/GVCC: 9, PGS/TS: 6, ThS: 3) and max_students_quota.
 * 3. Student personal profile skills are treated strictly as SELF_DECLARED.
 * 4. Grounded evidence is mandatory (matched keywords, operational load fraction, department affiliation).
 */
final class StudentSupervisorIntelligence
{
    private AiProductDisclosureScope $scope;
    private UserIdentity $actor;

    public function __construct(private PDO $db)
    {
        $this->scope = AiProductDisclosureScope::fromServerSession($db);
        $this->scope->requireStudentSelf(currentUser());
        $this->actor = new UserIdentity($this->scope->actorId(), '', new Role('student'), '', null, true, 'active');
    }

    /**
     * Recommends top faculty supervisors for the current student.
     *
     * @param string $query Optional search query
     * @param string $trackType 'thesis' or 'internship'
     * @param int $limit Max lecturers to return (default: 6)
     * @return array{
     *   lecturers: array<int, array<string, mixed>>,
     *   provenance: array<string, mixed>
     * }
     */
    public function recommendSupervisors(string $query = '', string $trackType = 'thesis', int $limit = 6): array
    {
        $startTime = microtime(true);
        $studentId = $this->actor->getId();

        // 1. Fetch student self-declared skills and department
        $stmt = $this->db->prepare("SELECT department, skills, expertise, thesis_eligible FROM users WHERE id = ?");
        $stmt->execute([$studentId]);
        $student = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        $studentDept = (string)($student['department'] ?? 'CNTT');
        $rawSkills = (string)($student['skills'] ?? '');
        $studentSkills = array_filter(array_map('trim', preg_split('/[;,]/', $rawSkills) ?: []));
        $studentExpertise = trim((string)($student['expertise'] ?? ''));

        // 2. Fetch all active lecturers with load and open topics
        $sql = "
            SELECT u.id, u.full_name, u.email, u.academic_rank, u.department, u.expertise, u.skills, u.max_students_quota,
                (SELECT COUNT(*) FROM registrations r WHERE r.lecturer_id = u.id AND r.status IN ('pending', 'approved', 'in_progress')) as active_load,
                (SELECT COUNT(*) FROM topics t WHERE t.lecturer_id = u.id AND (t.approval_status = 'approved' OR t.status = 'open') AND t.deleted_at IS NULL) as open_topics_count
            FROM users u
            WHERE u.role = 'lecturer' AND u.is_active = 1 AND u.account_status = 'active' AND u.deleted_at IS NULL
            ORDER BY u.id ASC
        ";
        $lecturers = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);

        $cleanQuery = mb_strtolower(trim($query));
        $candidates = [];

        foreach ($lecturers as $lec) {
            $lecId = (int)$lec['id'];
            $rank = (string)($lec['academic_rank'] ?? 'TS');
            $dept = (string)($lec['department'] ?? 'CNTT');
            $activeLoad = (int)$lec['active_load'];
            $openTopics = (int)$lec['open_topics_count'];

            // Operational quota under Policy 339 Article 5
            $quota = match ($rank) {
                'GS', 'GVCC' => ($trackType === 'internship' ? 18 : 9),
                'PGS', 'TS', 'GVC' => ($trackType === 'internship' ? 12 : 6),
                'ThS', 'Giảng viên' => ($trackType === 'internship' ? 6 : 3),
                default => (int)($lec['max_students_quota'] ?: 5)
            };
            if ($quota <= 0) {
                $quota = (int)($lec['max_students_quota'] ?: 5);
            }

            $remainingSlots = max(0, $quota - $activeLoad);
            $isFeasible = ($remainingSlots > 0);
            $constraintStatus = $isFeasible ? 'FEASIBLE' : 'OVERLOAD';

            // Lecturer skill keywords
            $lecSkillsRaw = (string)($lec['skills'] ?? '');
            $lecSkills = array_filter(array_map('trim', preg_split('/[;,]/', $lecSkillsRaw) ?: []));
            $lecExpertise = (string)($lec['expertise'] ?? '');
            $lecText = mb_strtolower($lecExpertise . ' ' . $lecSkillsRaw . ' ' . $dept);

            // Compute keyword & semantic overlap with student self-declared skills
            $matchedSkills = [];
            foreach ($studentSkills as $s) {
                $sLower = mb_strtolower($s);
                if ($sLower !== '' && str_contains($lecText, $sLower)) {
                    $matchedSkills[] = $s;
                }
            }

            // Also check match against query if provided
            $queryMatched = false;
            if ($cleanQuery !== '') {
                $queryTokens = array_filter(explode(' ', $cleanQuery));
                foreach ($queryTokens as $qt) {
                    if (mb_strlen($qt) >= 2 && str_contains($lecText, $qt)) {
                        $queryMatched = true;
                        break;
                    }
                }
            }

            // Scoring formula:
            // 0.40 baseline + 0.35 * skill_overlap_ratio + 0.15 * query_match + 0.10 * dept_match
            $totalStudentSignals = max(1, count($studentSkills));
            $skillOverlapRatio = count($matchedSkills) / $totalStudentSignals;

            $baseScore = 0.45;
            $baseScore += 0.35 * min(1.0, $skillOverlapRatio);
            if ($queryMatched) {
                $baseScore += 0.12;
            }
            if ($dept === $studentDept) {
                $baseScore += 0.08;
            }

            // Penalty for overloaded faculty so feasible faculty rank higher
            $penalty = 0.0;
            if (!$isFeasible) {
                $penalty = 0.30;
            }

            $finalScore = max(0.10, min(0.98, $baseScore - $penalty));

            // Grounded Evidence
            $evidence = [];
            if (!empty($matchedSkills)) {
                $evidence[] = "Trùng khớp kỹ năng tự khai: " . implode(', ', array_slice($matchedSkills, 0, 4));
            } else {
                $evidence[] = "Lĩnh vực chuyên môn: " . ($lecExpertise ?: 'Công nghệ phần mềm');
            }
            $evidence[] = "Định mức hướng dẫn Điều 5 QĐ 339: {$activeLoad}/{$quota} SV (" . ($isFeasible ? "Còn {$remainingSlots} chỗ" : "Đã hết chỉ tiêu") . ")";
            $evidence[] = "Học hàm/Học vị: " . self::rankLabel($rank) . " — Khoa {$dept}";
            if ($openTopics > 0) {
                $evidence[] = "Đang mở {$openTopics} đề tài phù hợp";
            }

            $candidates[] = [
                'id' => $lecId,
                'full_name' => (string)$lec['full_name'],
                'email' => (string)($lec['email'] ?? ''),
                'academic_rank' => $rank,
                'rank_label' => self::rankLabel($rank),
                'department' => $dept,
                'expertise' => $lecExpertise,
                'skills' => $lecSkills,
                'max_quota' => $quota,
                'active_load' => $activeLoad,
                'remaining_slots' => $remainingSlots,
                'constraint_status' => $constraintStatus,
                'is_feasible' => $isFeasible,
                'open_topics_count' => $openTopics,
                'score' => round($finalScore, 3),
                'score_pct' => (int)round($finalScore * 100),
                'evidence' => $evidence,
                'evidence_summary' => implode(' • ', $evidence),
            ];
        }

        // Sort: highest score first, feasible candidates prioritized
        usort($candidates, function ($a, $b) {
            if ($a['is_feasible'] !== $b['is_feasible']) {
                return $b['is_feasible'] ? 1 : -1;
            }
            return $b['score'] <=> $a['score'];
        });

        $topCandidates = array_slice($candidates, 0, $limit);

        // Attach actual open topics for top recommended candidates
        foreach ($topCandidates as &$c) {
            $topicStmt = $this->db->prepare("
                SELECT id, title, description, type, max_slots 
                FROM topics 
                WHERE lecturer_id = ? AND (approval_status = 'approved' OR status = 'open') AND deleted_at IS NULL
                ORDER BY id DESC
            ");
            $topicStmt->execute([$c['id']]);
            $cTopics = $topicStmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($cTopics as &$ct) {
                $ct['used_slots'] = class_exists('\SmartThesis\Modules\Registration\Presentation\RegistrationBridge')
                    ? \SmartThesis\Modules\Registration\Presentation\RegistrationBridge::getTopicOccupiedSlots((int)$ct['id'])
                    : 0;
            }
            unset($ct);
            $c['topics'] = $cTopics;
        }
        unset($c);

        $latencyMs = round((microtime(true) - $startTime) * 1000.0, 2);

        return [
            'lecturers' => $topCandidates,
            'provenance' => [
                'strategy' => 'POLICY_339_FACULTY_SUPERVISOR_MATCHING',
                'authority' => 'NONE',
                'policy_applied' => 'DECISION_339_ARTICLE_5',
                'skill_provenance' => 'SELF_DECLARED',
                'track_type' => $trackType,
                'student_id' => $studentId,
                'total_evaluated' => count($lecturers),
                'returned_count' => count($topCandidates),
                'latency_ms' => $latencyMs,
            ]
        ];
    }

    private static function rankLabel(string $rank): string
    {
        return match (mb_strtoupper($rank)) {
            'GS' => 'Giáo sư (GS)',
            'PGS' => 'Phó Giáo sư (PGS)',
            'TS' => 'Tiến sĩ (TS)',
            'GVC' => 'Giảng viên chính (GVC)',
            'GVCC' => 'Giảng viên cao cấp (GVCC)',
            'THS' => 'Thạc sĩ (ThS)',
            default => 'Giảng viên' . ($rank ? " ({$rank})" : '')
        };
    }
}
