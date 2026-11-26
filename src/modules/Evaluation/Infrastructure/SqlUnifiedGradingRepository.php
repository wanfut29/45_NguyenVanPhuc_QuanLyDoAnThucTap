<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Evaluation\Infrastructure;
use SmartThesis\Modules\Evaluation\Domain\OfficialGradePersistenceInterface;
use SmartThesis\Modules\Evaluation\Domain\OfficialGradingPolicyQd369;
use SmartThesis\Modules\Evaluation\Domain\UnifiedGradingRepository;
use SmartThesis\Modules\Evaluation\Domain\UnifiedGradingContract as Contract;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

final class SqlUnifiedGradingRepository implements UnifiedGradingRepository, OfficialGradePersistenceInterface
{
    public function __construct(private readonly DatabaseConnection $db) {}
    public function transaction(callable $operation): mixed
    {
        if ($this->db->inTransaction()) throw new \LogicException('Unified grading owns its transaction.');
        return $this->db->transactional($operation);
    }
    public function context(int $registration, int $actor, bool $lock = false): ?array
    {
        $reg = $this->db->fetchOne('SELECT r.*,t.type AS topic_type,t.title AS topic_title FROM registrations r JOIN topics t ON t.id=r.topic_id WHERE r.id=?'.($lock ? ' FOR UPDATE' : ''), [$registration]);
        $assessmentRepo = new SqlAcademicAssessmentRepository($this->db);
        $role = $assessmentRepo->activeRole($actor);
        if (!$reg || $reg['section_id'] !== null || $role !== 'lecturer' || !in_array($reg['status'], ['approved','in_progress','completed'], true)) return null;
        $share = $lock ? ' FOR SHARE' : '';
        $period = $reg['round_id'] === null ? null : $this->db->fetchOne('SELECT id,semester,academic_year FROM registration_rounds WHERE id=?'.$share, [(int)$reg['round_id']]);
        if ($reg['round_id'] !== null && !$period) throw new \DomainException('SCOPE_INVALID');
        $assignments = [];
        $assessorRole = null;
        if ((int)$reg['lecturer_id'] === $actor) {
            $assignments[] = 'registration:'.$registration.':supervisor:'.$actor;
            $assessorRole = 'supervisor';
        }
        $hasApprovedDefense = false;
        $hasApprovedInternshipSetup = false;
        $records = $assessmentRepo->records($registration);
        if ($reg['topic_type'] === 'thesis') {
            $defenses = $this->db->fetchAll("SELECT d.id,d.council_id,d.round_id,c.round_id AS council_round_id,d.dean_approval_status FROM defenses d LEFT JOIN defense_councils c ON c.id=d.council_id WHERE d.registration_id=? AND d.deleted_at IS NULL AND d.status<>'cancelled' ORDER BY d.id".$share, [$registration]);
            if (count($defenses) > 1) throw new \DomainException('ASSIGNMENT_AMBIGUOUS');
            $councilRoleMap = [
                'Chủ tịch' => 'chair',
                'Thư ký' => 'secretary',
                'Phản biện' => 'examiner',
                'Ủy viên' => 'member',
            ];
            foreach ($defenses as $d) {
                $defenseRoundId = $d['round_id'] !== null ? (int)$d['round_id'] : ($reg['round_id'] !== null ? (int)$reg['round_id'] : null);
                $councilRoundId = $d['council_round_id'] !== null ? (int)$d['council_round_id'] : ($reg['round_id'] !== null ? (int)$reg['round_id'] : null);
                // Unmapped/mismatching council never grants membership authority; fallback COALESCE(c.round_id, r.round_id) when council_id IS NULL.
                if ($defenseRoundId === null || $councilRoundId === null ||
                    $reg['round_id'] === null || $defenseRoundId !== (int)$reg['round_id'] ||
                    $councilRoundId !== (int)$reg['round_id']) throw new \DomainException('SCOPE_INVALID');
                $members = $this->db->fetchAll('SELECT lecturer_id,council_role FROM defense_council_members WHERE defense_id=? ORDER BY lecturer_id'.$share, [(int)$d['id']]);
                foreach ($members as $m) {
                    if ((int)$m['lecturer_id'] === (int)$reg['lecturer_id']) {
                        throw new \DomainException('COI_SUPERVISOR_IN_COUNCIL');
                    }
                }
                if ($d['dean_approval_status'] === 'approved') {
                    $hasApprovedDefense = true;
                    foreach ($members as $m) {
                        if ((int)$m['lecturer_id'] === $actor) {
                            // Use exact stored role identity, without inventing a voting or approval power.
                            $assignments[] = 'defense:'.$d['id'].':member:'.$actor.':'.hash('sha256', $m['council_role']);
                            $assessorRole = $councilRoleMap[$m['council_role']] ?? 'member';
                        }
                    }
                }
            }
        } elseif ($reg['topic_type'] === 'internship') {
            $setups = array_values(array_filter($records, static fn(array $r): bool => $r['kind'] === 'INTERNSHIP_SETUP'));
            $setup = $setups ? $setups[array_key_last($setups)] : null;
            if ($setup && $setup['state'] === 'APPROVED') {
                $hasApprovedInternshipSetup = true;
                if ((int)($setup['content']['examiner_id'] ?? 0) === $actor) {
                    $assignments[] = 'internship_setup:'.$setup['id'].':examiner:'.$actor;
                    $assessorRole = 'examiner';
                }
            }
        } else throw new \DomainException('ASSESSMENT_TYPE_UNRESOLVED');
        if (count($assignments) !== 1) return null;

        $latestDiscrepancy = null;
        foreach ($records as $rec) {
            if (($rec['kind'] ?? '') === 'DISCREPANCY') {
                $latestDiscrepancy = $rec;
            }
        }
        $hasApprovedDiscrepancy = $latestDiscrepancy !== null && ($latestDiscrepancy['state'] ?? '') === 'APPROVED';

        $lockedEntTp1 = null;
        $entRow = $this->db->fetchOne(
            'SELECT id, score, is_locked FROM enterprise_internships WHERE registration_id = ? AND is_locked = 1 ORDER BY id DESC LIMIT 1'.$share,
            [$registration]
        );
        if ($entRow) {
            $evalRow = $this->db->fetchOne(
                'SELECT total_score FROM enterprise_evaluations WHERE internship_id = ? ORDER BY id DESC LIMIT 1'.$share,
                [(int)$entRow['id']]
            );
            $rawEntScore = ($evalRow && $evalRow['total_score'] !== null) ? $evalRow['total_score'] : $entRow['score'];
            if ($rawEntScore !== null && $rawEntScore !== '') {
                $lockedEntTp1 = (float)$rawEntScore;
            }
        }

        $finalSubmissionOk = ($reg['final_submission_status'] ?? '') === 'approved';
        $officialReady = $reg['topic_type'] === 'thesis'
            ? ($finalSubmissionOk && !empty($reg['eligible_for_defense']) && $hasApprovedDefense)
            : ($finalSubmissionOk && $hasApprovedInternshipSetup);
        $locked = $reg['grading_status'] === 'finalized' || $reg['status'] === 'completed';
        $canRequestUnlock = ($reg['grading_status'] ?? '') === 'finalized' && !$assessmentRepo->hasActiveCredential($registration);

        return ['role' => $role, 'assignment' => $assignments[0], 'title' => $reg['topic_title'],
            'locked' => $locked,
            'can_request_unlock' => $canRequestUnlock,
            'db_enforced' => true,
            'assessor_role' => $assessorRole,
            'official_ready' => $officialReady,
            'discrepancy_approved' => $hasApprovedDiscrepancy,
            'locked_enterprise_tp1' => $lockedEntTp1,
            'scope' => ['assessment_type' => $reg['topic_type'] === 'internship' ? 'TTTN' : null,
                'source_type' => $reg['topic_type'], 'topic_id' => (int)$reg['topic_id'], 'student_id' => (int)$reg['student_id'], 'faculty' => null, 'program' => null,
                'cohort' => null, 'term' => $period['semester'] ?? null,
                'academic_year' => $period['academic_year'] ?? null, 'round' => $period['id'] ?? null,
                'effective_period' => null]];
    }
    public function history(int $registration, int $actor): array
    {
        $rows = $this->db->fetchAll('SELECT id,version,content,content_hash FROM academic_assessment_records WHERE registration_id=? AND actor_id=? AND kind=? AND policy_version=? ORDER BY version',
            [$registration,$actor,Contract::KIND,Contract::VERSION]);
        foreach ($rows as &$row) {
            $row['version'] = (int)$row['version'];
            $row['content'] = json_decode($row['content'], true, 512, JSON_THROW_ON_ERROR);
            if (!hash_equals($row['content_hash'], Contract::fingerprint($row['content']))) throw new \DomainException('DRAFT_INTEGRITY_FAILED');
        }
        return $rows;
    }
    public function append(int $registration, int $actor, string $assignment, array $content): array
    {
        if (!$this->db->inTransaction()) throw new \LogicException('Append requires a locked transaction.');
        $next = $this->db->fetchOne('SELECT COALESCE(MAX(version),0)+1 AS v FROM academic_assessment_records WHERE registration_id=? AND actor_id=? AND kind=?',
            [$registration,$actor,Contract::KIND]);
        $version = (int)$next['v'];
        $json = Contract::canonical($content);
        // SUBMITTED is the existing ledger envelope. Workflow remains DRAFT, never a score submission.
        $this->db->execute("INSERT INTO academic_assessment_records(registration_id,actor_id,kind,assessor_role,policy_version,version,state,content,content_hash,submitted_at) VALUES(?,?,?,NULL,?,?,'SUBMITTED',?,?,UTC_TIMESTAMP())",
            [$registration,$actor,Contract::KIND,Contract::VERSION,$version,$json,hash('sha256',$json)]);
        return ['id' => $this->db->lastInsertId(), 'version' => $version, 'content' => $content];
    }
    public function audit(int $registration, int $actor, string $code, array $metadata): void
    {
        if (!$this->db->inTransaction()) throw new \LogicException('Audit requires the same transaction.');
        // The socket peer is server metadata. Never trust forwarded/client headers
        // or invent an address for CLI/missing-request contexts.
        $peer = $_SERVER['REMOTE_ADDR'] ?? null;
        if (!is_string($peer) || filter_var($peer, FILTER_VALIDATE_IP) === false) {
            throw new \DomainException('AUDIT_IP_UNAVAILABLE');
        }
        $rows = $this->db->execute("INSERT INTO audit_logs(user_id,action,entity_type,entity_id,old_value,new_value,ip_address) SELECT id,?,'unified_grading',?,NULL,?,? FROM users WHERE id=?",
            [$code,max(0,$registration),Contract::canonical($metadata),$peer,$actor]);
        if ($rows !== 1) throw new \DomainException('AUDIT_ACTOR_UNAVAILABLE');
    }

    public function persistOfficialGrade(int $registration, array $calculation, string $remark, bool $finalize): void
    {
        if (!$this->db->inTransaction()) {
            throw new \LogicException('Persist requires an active transaction.');
        }

        $meta = $this->db->fetchOne('SELECT t.type AS topic_type FROM registrations r JOIN topics t ON t.id=r.topic_id WHERE r.id=?', [$registration]);
        $type = in_array($meta['topic_type'] ?? '', ['thesis', 'internship', 'b2b'], true)
            ? (string) $meta['topic_type']
            : (!empty($calculation['is_internship']) ? 'internship' : 'thesis');

        $this->db->execute(
            'INSERT INTO grades (registration_id, type, tp1_score, tp2_score, tp3_score, tp4_score, supervisor_score, examiner_score, council_score, final_score, council_remark, score_1, score_2, score_3)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                type = VALUES(type),
                tp1_score = VALUES(tp1_score),
                tp2_score = VALUES(tp2_score),
                tp3_score = VALUES(tp3_score),
                tp4_score = VALUES(tp4_score),
                supervisor_score = VALUES(supervisor_score),
                examiner_score = VALUES(examiner_score),
                council_score = VALUES(council_score),
                final_score = VALUES(final_score),
                council_remark = VALUES(council_remark),
                score_1 = VALUES(score_1),
                score_2 = VALUES(score_2),
                score_3 = VALUES(score_3)',
            [
                $registration,
                $type,
                $calculation['tp1'] ?? null,
                $calculation['tp2'] ?? null,
                $calculation['tp3'] ?? null,
                $calculation['tp4'] ?? null,
                $calculation['supervisor'] ?? null,
                $calculation['examiner'] ?? null,
                $calculation['council'] ?? null,
                $calculation['final'] ?? null,
                trim($remark),
                $calculation['chair'] ?? null,
                $calculation['secretary'] ?? null,
                $calculation['examiner'] ?? null,
            ]
        );

        $gradingStatus = $finalize
            ? 'finalized'
            : (!empty($calculation['discrepancy']) ? 'flagged' : 'pending');
        $this->db->execute('UPDATE registrations SET grading_status=? WHERE id=?', [$gradingStatus, $registration]);

        if ($finalize) {
            $regRow = $this->db->fetchOne('SELECT r.lecturer_id, t.type AS topic_type FROM registrations r JOIN topics t ON t.id=r.topic_id WHERE r.id=?', [$registration]);
            $draftRow = $this->db->fetchOne(
                'SELECT id, actor_id FROM academic_assessment_records WHERE registration_id=? AND kind=? ORDER BY id DESC LIMIT 1',
                [$registration, Contract::KIND]
            );
            $actorId = (int)($draftRow['actor_id'] ?? ($regRow['lecturer_id'] ?? 0));
            if ($actorId > 0) {
                $assessmentRepo = new SqlAcademicAssessmentRepository($this->db);
                $existingRecords = $assessmentRepo->records($registration);
                $latestUnlock = null;
                $assigned = ['supervisor' => (int)($regRow['lecturer_id'] ?? 0)];
                $inputs = [];
                if (($regRow['topic_type'] ?? '') === 'thesis') {
                    $councilMembers = $this->db->fetchAll(
                        "SELECT m.lecturer_id, m.council_role FROM defenses d JOIN defense_council_members m ON m.defense_id=d.id WHERE d.registration_id=? AND d.deleted_at IS NULL AND d.status<>'cancelled' ORDER BY d.id DESC, m.lecturer_id",
                        [$registration]
                    );
                    $roleMap = ['Chủ tịch' => 'chair', 'Thư ký' => 'secretary', 'Phản biện' => 'examiner'];
                    foreach ($councilMembers as $cm) {
                        $mappedRole = $roleMap[$cm['council_role'] ?? ''] ?? null;
                        if ($mappedRole !== null) {
                            $assigned[$mappedRole] = (int)$cm['lecturer_id'];
                        }
                    }
                }
                foreach ($existingRecords as $rec) {
                    $recKind = (string)($rec['kind'] ?? '');
                    if ($recKind === 'UNLOCK_APPROVAL') {
                        $latestUnlock = $rec;
                    } elseif ($recKind === 'INTERNSHIP_SETUP' && ($rec['state'] ?? '') === 'APPROVED' && !empty($rec['content']['examiner_id'])) {
                        $assigned['examiner'] = (int)$rec['content']['examiner_id'];
                    } elseif ($recKind === 'ASSESSOR' && !empty($rec['assessor_role'])) {
                        $inputs[(string)$rec['assessor_role']] = (int)$rec['id'];
                    } elseif (in_array($recKind, ['TP1', 'TP2', 'DISCIPLINE', 'DISCREPANCY'], true)) {
                        $inputs[strtolower($recKind)] = (int)$rec['id'];
                    }
                }
                if ($draftRow && !empty($draftRow['id'])) {
                    $inputs['unified_draft'] = (int)$draftRow['id'];
                }
                $calcSummary = [
                    'policy_version' => OfficialGradingPolicyQd369::VERSION,
                    'source' => 'UNIFIED_QD369',
                    'assigned' => $assigned,
                    'inputs' => $inputs,
                    'score' => $calculation,
                ];
                $minutes = $assessmentRepo->append(
                    $registration,
                    $actorId,
                    'MINUTES',
                    'secretary',
                    [
                        'source' => 'UNIFIED_QD369',
                        'policy_version' => OfficialGradingPolicyQd369::VERSION,
                        'summary' => $calcSummary,
                        'summary_hash' => Contract::fingerprint($calcSummary),
                        'remark' => trim($remark),
                    ],
                    $actorId,
                    OfficialGradingPolicyQd369::VERSION
                );
                $assessmentRepo->append(
                    $registration,
                    $actorId,
                    'FINAL_RESULT',
                    null,
                    [
                        'source' => 'UNIFIED_QD369',
                        'policy_version' => OfficialGradingPolicyQd369::VERSION,
                        'minutes_id' => (int)$minutes['id'],
                        'summary' => $calcSummary,
                        'unlock_approval_id' => $latestUnlock ? (int)$latestUnlock['id'] : null,
                    ],
                    $actorId,
                    OfficialGradingPolicyQd369::VERSION
                );
            }
        }
    }

    public function unlockOfficialGrade(int $registration): void
    {
        if (!$this->db->inTransaction()) {
            throw new \LogicException('Unlock requires an active transaction.');
        }
        $assessmentRepo = new SqlAcademicAssessmentRepository($this->db);
        if ($assessmentRepo->hasActiveCredential($registration)) {
            throw new \DomainException('CREDENTIAL_LOCKED_REVOKE_REQUIRED');
        }
        $reg = $this->db->fetchOne(
            'SELECT r.status, r.student_id, r.section_id, r.group_id, t.type AS topic_type FROM registrations r JOIN topics t ON t.id = r.topic_id WHERE r.id = ? FOR UPDATE',
            [$registration]
        );
        if (!$reg) {
            throw new \DomainException('OBJECT_SCOPE_DENIED');
        }
        $assessmentRepo->reopenRegistration($registration);
    }

    public function unlockContext(int $registration, int $actor): ?array
    {
        $assessmentRepo = new SqlAcademicAssessmentRepository($this->db);
        $role = $assessmentRepo->activeRole($actor);
        if (!in_array($role, ['dean', 'admin'], true)) {
            return null;
        }
        $reg = $this->db->fetchOne(
            'SELECT r.*, t.type AS topic_type, t.title AS topic_title FROM registrations r JOIN topics t ON t.id=r.topic_id WHERE r.id=? FOR UPDATE',
            [$registration]
        );
        if (!$reg) {
            return null;
        }
        if ($assessmentRepo->hasActiveCredential($registration)) {
            throw new \DomainException('CREDENTIAL_LOCKED_REVOKE_REQUIRED');
        }
        if (($reg['grading_status'] ?? '') !== 'finalized') {
            throw new \DomainException('RECORD_NOT_LOCKED');
        }
        $period = $reg['round_id'] === null ? null : $this->db->fetchOne('SELECT id,semester,academic_year FROM registration_rounds WHERE id=? FOR SHARE', [(int)$reg['round_id']]);
        return [
            'role' => $role,
            'assignment' => 'unlock_authority:' . $role . ':' . $actor,
            'title' => $reg['topic_title'],
            'locked' => true,
            'scope' => [
                'assessment_type' => $reg['topic_type'] === 'internship' ? 'TTTN' : null,
                'source_type' => $reg['topic_type'],
                'topic_id' => (int)$reg['topic_id'],
                'student_id' => (int)$reg['student_id'],
                'faculty' => null,
                'program' => null,
                'cohort' => null,
                'term' => $period['semester'] ?? null,
                'academic_year' => $period['academic_year'] ?? null,
                'round' => $period['id'] ?? null,
                'effective_period' => null,
            ],
        ];
    }
}
