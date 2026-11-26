<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Ddss\Presentation;
use SmartThesis\Modules\Ddss\Application\{DdssService,ResultDto};
use SmartThesis\Modules\Ddss\Domain\{CourseSectionRiskPolicy,DdssException,Input,WarningPolicy,WorkloadPolicy,CouncilPolicy,ReviewedSkillMap,SimulationRequest};
use SmartThesis\Modules\Ddss\Infrastructure\{JsonScopeProvider,SqlSnapshotRepository};
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
/** Composition and DTO serialization only. All calculations and SQL belong to Core A. */
final class DdssPresentationBridge
{
    public static function isFixtureActive(): bool { return false; }
    private static function provider(): JsonScopeProvider
    {
        if (in_array(getenv('DDSS_USE_FIXTURES'),['1','true'],true) || (defined('DDSS_FIXTURE_MODE') && DDSS_FIXTURE_MODE)) { throw new DdssException('FIXTURE_FORBIDDEN'); }
        return new JsonScopeProvider((string)getenv('DDSS_REGISTRY_PATH'),dirname(__DIR__,3));
    }
    private static function service(JsonScopeProvider $provider): DdssService
    { return new DdssService(new SqlSnapshotRepository(DatabaseConnection::getInstance()->getPdo(),$provider)); }
    private static function envelope(ResultDto $dto): array
    { return ['success'=>true]+$dto->jsonSerialize(); }
    public static function contexts(int $actorId): array
    {
        $provider=self::provider();$service=self::service($provider);$out=[];$now=new \DateTimeImmutable('now');$unavailable=false;
        foreach ($provider->availableContexts($actorId) as $context) {
            try {
                $service->provenance($actorId,$context['faculty_id'],$context['round_id'],$now);
                $out[]=$context;
            } catch (DdssException $e) {
                if ($e->errorCode === 'DATA_UNAVAILABLE') {
                    $unavailable=true;
                    continue;
                }
                throw $e;
            }
        }
        if (empty($out) && $unavailable) {
            throw new DdssException('DATA_UNAVAILABLE');
        }
        return ['success'=>true,'contexts'=>$out,'advisory_only'=>true];
    }
    private static function workloadPolicy(?array $p): ?WorkloadPolicy
    {
        if (!isset($p['workload'])) { return null; }
        return new WorkloadPolicy($p['workload']['quotas'],$p['workload']['weights'],$p['source_ref']);
    }
    private static function councilPolicy(array $p,array $definition): CouncilPolicy
    { return new CouncilPolicy($definition['roles'],$definition['forbidden_supervisor_roles'],$definition['max_additional'],$p['source_ref']); }
    public static function execute(int $actorId,string $kind,array $scope,array $parameters=[]): array
    {
        $provider=self::provider();$service=self::service($provider);$faculty=$scope['faculty_id'];$round=$scope['round_id'];$now=new \DateTimeImmutable('now');
        // Authorize first, including paths that subsequently require unavailable policy.
        $service->provenance($actorId,$faculty,$round,$now);
        $policy=$provider->configuration($actorId,$faculty,$round);
        try {
            if (isset($policy['academic_policy'])) {
                $snapshot=(new SqlSnapshotRepository(DatabaseConnection::getInstance()->getPdo(),$provider))->read($actorId,$faculty,$round,$now);
                if ($kind==='council' || ($kind==='simulate' && ($parameters['scenario_type']??null)==='council_structure')) {
                    $selected=$kind==='council'?($parameters['registration_ids']??[]):($parameters['parameters']['registration_ids']??[]);
                    self::bindCouncilTrack($snapshot,$selected,$policy);
                }
                $similarity=($kind==='skill_gap' && (($policy['semantic_similarity_enabled']??false)===true || getenv('DDSS_ENABLE_SEMANTIC_SKILLS')==='1'))
                    ? new \SmartThesis\Modules\Ddss\Infrastructure\LocalEmbeddingSkillSimilarityAdapter()
                    : null;
                $dto=(new \SmartThesis\Modules\Ddss\Application\ExecuteVersionedPolicy())->execute($snapshot,$kind,$policy,$parameters,$similarity);
            } else {
            $dto=match($kind) {
                'funnel'=>$service->funnel($actorId,$faculty,$round,$now,isset($policy['warning_days'])?new WarningPolicy($policy['warning_days'],$policy['source_ref']):null),
                'workload'=>$service->workload($actorId,$faculty,$round,$now,self::workloadPolicy($policy)),
                'council'=>isset($policy['council'])?$service->council($actorId,$faculty,$round,$now,self::councilPolicy($policy,$policy['council']),$parameters['registration_ids']):throw new DdssException('POLICY_REQUIRED'),
                'skill_gap'=>isset($policy['skill_map'])?$service->skillGap($actorId,$faculty,$round,$now,new ReviewedSkillMap($faculty,$round,$policy['skill_map']['aliases'],$policy['skill_map']['topic_requirements'],$policy['skill_map']['enterprise_requirements'],$policy['source_ref'])):throw new DdssException('POLICY_REQUIRED'),
                'simulate'=>self::simulation($service,$actorId,$faculty,$round,$now,$policy,$parameters),
                'export'=>$service->funnel($actorId,$faculty,$round,$now),
                default=>throw new DdssException('INVALID_INPUT'),
            };
            }
        } catch (\TypeError|\OutOfBoundsException $e) { throw new DdssException('POLICY_REQUIRED'); }
        $result=self::envelope($dto);
        $result['policy_status']=$policy['academic_policy']['status']??$policy['status']??'POLICY_REQUIRED';
        if ($kind==='export') {
            unset($result['data']['sla_warnings']);
            $result['report']=['certification'=>'NOT_CLAIMED','trust_verification'=>'NOT_PERFORMED','blockchain'=>'NOT_ASSERTED','scope'=>'AUTHORIZED_AGGREGATES_ONLY'];
        }
        if ($kind==='simulate') { $result['is_simulation']=true;$result['official_data_modified']=false; }
        return $result;
    }
    /** Compose factual track from scoped rows; applicability/qualification decisions remain in Domain. */
    private static function bindCouncilTrack(\SmartThesis\Modules\Ddss\Domain\Snapshot $snapshot,array $ids,array &$configuration): void
    {
        $ids=Input::ids($ids);if (!$ids || count($ids)>50) { throw new DdssException('INVALID_INPUT'); }
        $rows=array_column($snapshot->rows['registrations'],null,'id');$tracks=[];
        foreach($ids as $id){if(!isset($rows[$id])){throw new DdssException('ACCESS_DENIED');}$tracks[$rows[$id]['type']]=true;}
        if(count($tracks)!==1){throw new DdssException('POLICY_REQUIRED');}$track=array_key_first($tracks);
        foreach(['council','council_alternative'] as $key){
            if(!isset($configuration[$key]))continue;
            if(isset($configuration[$key]['track']) && $configuration[$key]['track']!==$track){throw new DdssException('POLICY_REQUIRED');}
            $configuration[$key]['track']=$track;
        }
    }
    private static function simulation(DdssService $service,int $actor,int $faculty,int $round,\DateTimeImmutable $now,?array $policy,array $request): ResultDto
    {
        if (!$policy) { throw new DdssException('POLICY_REQUIRED'); }
        $kind=$request['scenario_type'];$params=$request['parameters'];
        $baseWork=self::workloadPolicy($policy);
        $baseCouncil=isset($policy['council'])?self::councilPolicy($policy,$policy['council']):null;
        $altCouncil=isset($policy['council_alternative'])?self::councilPolicy($policy,$policy['council_alternative']):null;
        if ($kind==='eligibility' && !isset($policy['reviewed_gpa'])) { throw new DdssException('POLICY_REQUIRED'); }
        if ($kind==='redistribution') {
            if (!isset($policy['replacement_candidates'])) { throw new DdssException('POLICY_REQUIRED'); }
            // Expertise eligibility is server-reviewed, never promoted from user-supplied IDs.
            $params['eligible_ids']=$policy['replacement_candidates'];
        }
        return $service->simulate($actor,$faculty,$round,$now,new SimulationRequest($kind,$params,'HYPOTHETICAL: '.$policy['source_ref'],$baseWork,$baseCouncil,$altCouncil,$policy['reviewed_gpa']??[]));
    }

    /**
     * Read-only advisory risk report across credit-based course project sections.
     *
     * @return array<string, mixed>
     */
    public static function courseSectionHealthReport(int $actorId, ?int $roundId = null): array
    {
        if ($actorId <= 0 || ($roundId !== null && $roundId <= 0)) {
            throw new DdssException('INVALID_INPUT');
        }

        $pdo = DatabaseConnection::getInstance()->getPdo();
        $actorStmt = $pdo->prepare(
            "SELECT role, is_active, account_status, deleted_at, is_deleted
             FROM users
             WHERE id = ?
             LIMIT 1"
        );
        $actorStmt->execute([$actorId]);
        $actor = $actorStmt->fetch(\PDO::FETCH_ASSOC);
        if (
            !$actor
            || !in_array((string)($actor['role'] ?? ''), ['dean', 'secretary', 'admin'], true)
            || (int)($actor['is_active'] ?? 0) !== 1
            || (string)($actor['account_status'] ?? '') !== 'active'
            || $actor['deleted_at'] !== null
            || (int)($actor['is_deleted'] ?? 0) !== 0
        ) {
            throw new DdssException('ACCESS_DENIED');
        }

        $params = [];
        $roundSql = '';
        if ($roundId !== null) {
            $roundSql = ' AND cs.round_id = ?';
            $params[] = $roundId;
        }

        $secStmt = $pdo->prepare(
            "SELECT cs.id AS section_id, cs.round_id, cs.section_code, cs.grading_mode,
                    cs.max_students, cs.max_groups, cs.status AS section_status,
                    c.course_code, c.course_name,
                    rr.semester, rr.academic_year,
                    COALESCE(u.full_name, '') AS lecturer_name
             FROM course_sections cs
             JOIN courses c ON c.id = cs.course_id AND c.deleted_at IS NULL
             JOIN registration_rounds rr ON rr.id = cs.round_id
             LEFT JOIN users u ON u.id = cs.lecturer_id
             WHERE cs.deleted_at IS NULL{$roundSql}
             ORDER BY cs.round_id DESC, cs.id DESC
             LIMIT 500"
        );
        $secStmt->execute($params);
        $sectionRows = $secStmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];

        if ($sectionRows === []) {
            return [
                'success' => true,
                'advisory_only' => true,
                'authority' => 'ADVISORY_SIGNAL_ONLY',
                'round_id' => $roundId,
                'sections' => [],
                'summary' => CourseSectionRiskPolicy::summarize([]),
            ];
        }

        $sectionIds = array_map(static fn(array $r): int => (int)$r['section_id'], $sectionRows);
        $placeholders = implode(',', array_fill(0, count($sectionIds), '?'));

        $enrollMap = [];
        $enrollStmt = $pdo->prepare(
            "SELECT section_id, COUNT(*) AS cnt
             FROM course_section_enrollments
             WHERE section_id IN ({$placeholders}) AND status IN ('enrolled', 'completed')
             GROUP BY section_id"
        );
        $enrollStmt->execute($sectionIds);
        foreach ($enrollStmt->fetchAll(\PDO::FETCH_ASSOC) ?: [] as $er) {
            $enrollMap[(int)$er['section_id']] = (int)$er['cnt'];
        }

        $groupMap = [];
        $groupStmt = $pdo->prepare(
            "SELECT section_id, COUNT(*) AS cnt
             FROM project_groups
             WHERE section_id IN ({$placeholders}) AND status <> 'dissolved'
             GROUP BY section_id"
        );
        $groupStmt->execute($sectionIds);
        foreach ($groupStmt->fetchAll(\PDO::FETCH_ASSOC) ?: [] as $gr) {
            $groupMap[(int)$gr['section_id']] = (int)$gr['cnt'];
        }

        $regMap = [];
        $regStmt = $pdo->prepare(
            "SELECT section_id,
                    COUNT(*) AS total_registrations,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_registrations,
                    SUM(CASE WHEN status IN ('approved', 'in_progress', 'completed') THEN 1 ELSE 0 END) AS approved_registrations
             FROM registrations
             WHERE section_id IN ({$placeholders}) AND status NOT IN ('rejected', 'cancelled')
             GROUP BY section_id"
        );
        $regStmt->execute($sectionIds);
        foreach ($regStmt->fetchAll(\PDO::FETCH_ASSOC) ?: [] as $rr) {
            $regMap[(int)$rr['section_id']] = [
                'total' => (int)($rr['total_registrations'] ?? 0),
                'pending' => (int)($rr['pending_registrations'] ?? 0),
                'approved' => (int)($rr['approved_registrations'] ?? 0),
            ];
        }

        $noReportMap = [];
        $inactive14dMap = [];
        $cutoffTimestamp = time() - (14 * 86400);
        $unitStmt = $pdo->prepare(
            "SELECT r.section_id,
                    COALESCE(r.group_id, -r.id) AS unit_key,
                    MIN(COALESCE(r.approved_at, r.registration_date)) AS unit_started_at,
                    COUNT(wr.id) AS report_count,
                    MAX(wr.created_at) AS last_report_at
             FROM registrations r
             LEFT JOIN weekly_reports wr ON wr.registration_id = r.id
             WHERE r.section_id IN ({$placeholders})
               AND r.status IN ('approved', 'in_progress')
             GROUP BY r.section_id, COALESCE(r.group_id, -r.id)"
        );
        $unitStmt->execute($sectionIds);
        foreach ($unitStmt->fetchAll(\PDO::FETCH_ASSOC) ?: [] as $ur) {
            $sid = (int)$ur['section_id'];
            $repCount = (int)($ur['report_count'] ?? 0);
            if ($repCount === 0) {
                $noReportMap[$sid] = ($noReportMap[$sid] ?? 0) + 1;
                $startedTs = !empty($ur['unit_started_at']) ? strtotime((string)$ur['unit_started_at']) : false;
                if ($startedTs !== false && $startedTs < $cutoffTimestamp) {
                    $inactive14dMap[$sid] = ($inactive14dMap[$sid] ?? 0) + 1;
                }
            } else {
                $lastTs = !empty($ur['last_report_at']) ? strtotime((string)$ur['last_report_at']) : false;
                if ($lastTs !== false && $lastTs < $cutoffTimestamp) {
                    $inactive14dMap[$sid] = ($inactive14dMap[$sid] ?? 0) + 1;
                }
            }
        }

        $ungradedMap = [];
        $ungradedStmt = $pdo->prepare(
            "SELECT r.section_id, COUNT(DISTINCT r.student_id) AS cnt
             FROM registrations r
             LEFT JOIN grades g ON g.registration_id = r.id
             WHERE r.section_id IN ({$placeholders})
               AND r.status IN ('approved', 'in_progress', 'completed')
               AND g.final_score IS NULL
             GROUP BY r.section_id"
        );
        $ungradedStmt->execute($sectionIds);
        foreach ($ungradedStmt->fetchAll(\PDO::FETCH_ASSOC) ?: [] as $ugr) {
            $ungradedMap[(int)$ugr['section_id']] = (int)($ugr['cnt'] ?? 0);
        }

        $evaluated = [];
        foreach ($sectionRows as $sr) {
            $sid = (int)$sr['section_id'];
            $regInfo = $regMap[$sid] ?? ['total' => 0, 'pending' => 0, 'approved' => 0];
            $roundLabel = trim((string)($sr['semester'] ?? '') . ' ' . (string)($sr['academic_year'] ?? ''));

            $evaluated[] = CourseSectionRiskPolicy::evaluateSection([
                'section_id' => $sid,
                'round_id' => (int)$sr['round_id'],
                'section_code' => (string)$sr['section_code'],
                'course_code' => (string)$sr['course_code'],
                'course_name' => (string)$sr['course_name'],
                'round_label' => $roundLabel,
                'section_status' => (string)$sr['section_status'],
                'grading_mode' => (string)$sr['grading_mode'],
                'lecturer_name' => (string)$sr['lecturer_name'],
                'enrolled_count' => $enrollMap[$sid] ?? 0,
                'max_students' => (int)$sr['max_students'],
                'active_group_count' => $groupMap[$sid] ?? 0,
                'max_groups' => (int)$sr['max_groups'],
                'total_registrations' => $regInfo['total'],
                'pending_registrations' => $regInfo['pending'],
                'approved_registrations' => $regInfo['approved'],
                'groups_without_reports' => $noReportMap[$sid] ?? 0,
                'inactive_14d_groups' => $inactive14dMap[$sid] ?? 0,
                'ungraded_students' => $ungradedMap[$sid] ?? 0,
            ]);
        }

        $severityRank = [
            CourseSectionRiskPolicy::LEVEL_HIGH_RISK => 3,
            CourseSectionRiskPolicy::LEVEL_NEEDS_ATTENTION => 2,
            CourseSectionRiskPolicy::LEVEL_ON_TRACK => 1,
        ];
        usort($evaluated, static function (array $a, array $b) use ($severityRank): int {
            $ra = $severityRank[$a['risk_level']] ?? 0;
            $rb = $severityRank[$b['risk_level']] ?? 0;
            if ($ra !== $rb) {
                return $rb <=> $ra;
            }
            return (int)$b['section_id'] <=> (int)$a['section_id'];
        });

        return [
            'success' => true,
            'advisory_only' => true,
            'authority' => 'ADVISORY_SIGNAL_ONLY',
            'round_id' => $roundId,
            'sections' => $evaluated,
            'summary' => CourseSectionRiskPolicy::summarize($evaluated),
        ];
    }
}
