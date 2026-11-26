<?php
declare(strict_types=1);
require __DIR__.'/fixtures/ddss_fixture.php';
use SmartThesis\Modules\Ddss\Domain\{VersionedAcademicPolicy,QuotaPrecedenceResolver,AcademicEligibilityPolicy,WorkloadPolicy,WorkloadCalculator,WarningPolicy,CouncilPolicy,CouncilOptimizer,SimulationRequest,WhatIfSimulator,SnapshotRepository,Snapshot};
use SmartThesis\Modules\Ddss\Application\{ResolveWorkloadPolicy,DdssService};
/** Synthetic metadata fixtures model gate states; they are NOT institutional approvals or signatures. */
function syntheticPolicy(array $changes=[]): VersionedAcademicPolicy
{
 $record=['schema_version'=>'2.0.0','policy_id'=>'POLICY-SYNTHETIC-TEST','version'=>'1.0.0','status'=>'INSTITUTIONALLY_APPROVED',
  'effective_from'=>'2026-01-01','effective_to'=>'2026-12-31','document_number'=>'SYNTHETIC-TEST-001','document_date'=>'2026-01-01',
  'source_reference'=>'SYNTHETIC_TEST_SOURCE_NOT_REGULATION','source_document_hash'=>hash('sha256','SYNTHETIC_TEST_SOURCE_NOT_REGULATION'),
  'approval_reference'=>'SYNTHETIC_TEST_APPROVAL','approval_scope'=>'OPERATIONAL_ADVISORY','conflict_status'=>'NONE','source_state'=>'SIGNED_SOURCE_VERIFIED',
  'source_verification_reference'=>'SYNTHETIC_TEST_VERIFICATION','institutional_verification_reference'=>'SYNTHETIC_TEST_ATTESTATION',
  'parameters'=>['workload'=>['quota_scope'=>'PER_ACADEMIC_COUNCIL','quotas_by_employment'=>[
   'FULL_TIME'=>['TS'=>['thesis'=>6,'internship'=>12],'GS'=>['thesis'=>9,'internship'=>18],'ThS'=>['thesis'=>3,'internship'=>6]],
   'PART_TIME'=>['TS'=>['thesis'=>4,'internship'=>8]]],
   'exception_authorities'=>['RECTOR'],'legacy_fallback_limits'=>[],'council_quotas'=>null,
   'weights'=>['thesis'=>0.5,'internship'=>0.2,'council'=>0.3],'weights_approval_reference'=>'SYNTHETIC_TECHNICAL_POLICY'],
   'eligibility'=>['thesis'=>['min_gpa'=>2.8,'min_conduct_category'=>'TOT','research_aptitude_required'=>true],
    'internship'=>['min_gpa'=>2.2,'min_conduct_category'=>'KHA'],'conduct_order'=>['YEU','TRUNG_BINH','KHA','TOT','XUAT_SAC']],
   'warning'=>['near_deadline_days'=>3,'basis'=>'INTERNAL_EARLY_WARNING','unit'=>'CALENDAR_DAYS','approval_reference'=>'SYNTHETIC_WARNING_POLICY'],
   'academic_timeline'=>['extension_max_working_days'=>7]]];
 return new VersionedAcademicPolicy(array_replace($record,$changes));
}
$at=new DateTimeImmutable('2026-10-30T12:00:00+07:00');$policy=syntheticPolicy();
ddssCheck('approved gate metadata sufficient',$policy->admission('OPERATIONAL_ADVISORY',$at)['allowed']);
$project=syntheticPolicy(['status'=>'PROJECT_APPROVED','source_state'=>'DRAFT_CONFIRMED','approval_scope'=>'SIMULATION_ONLY','institutional_verification_reference'=>null]);
ddssCheck('project approval permits simulation',$project->admission('SIMULATION',$at)['allowed']);
ddssCheck('project approval not institutional',$project->admission('OPERATIONAL_ADVISORY',$at)['reason']==='INSTITUTIONAL_VERIFICATION_REQUIRED');
$draft=syntheticPolicy(['status'=>'SOURCE_VERIFIED','source_state'=>'DRAFT_CONFIRMED','approval_scope'=>'SIMULATION_ONLY']);
ddssCheck('verified draft bytes not law',!$draft->admission('OPERATIONAL_ADVISORY',$at)['allowed']);
ddssCheck('verified draft may inform explicit simulation',$draft->admission('SIMULATION',$at)['allowed']);
$proposed=syntheticPolicy(['status'=>'PROPOSED','approval_scope'=>'SIMULATION_ONLY','approval_reference'=>null,'source_state'=>'UNVERIFIED']);
ddssCheck('proposed is hypothetical only',$proposed->admission('SIMULATION',$at)['allowed'] && !$proposed->admission('OPERATIONAL_ADVISORY',$at)['allowed']);
ddssCheck('missing policy safe',syntheticPolicy(['status'=>'MISSING'])->admission('SIMULATION',$at)['reason']==='POLICY_REQUIRED');
ddssCheck('expired policy safe',syntheticPolicy(['effective_to'=>'2026-10-29'])->admission('SIMULATION',$at)['reason']==='POLICY_EXPIRED');
ddssCheck('expiry end date inclusive',syntheticPolicy(['effective_to'=>'2026-10-30'])->admission('SIMULATION',$at)['allowed']);
ddssCheck('future policy inactive',syntheticPolicy(['effective_from'=>'2026-11-01'])->admission('SIMULATION',$at)['reason']==='POLICY_NOT_EFFECTIVE');
ddssCheck('conflict cannot activate',syntheticPolicy(['conflict_status'=>'UNRESOLVED'])->admission('SIMULATION',$at)['reason']==='POLICY_CONFLICTING');
ddssCheck('conflicting status denied',syntheticPolicy(['status'=>'CONFLICTING'])->admission('OPERATIONAL_ADVISORY',$at)['reason']==='POLICY_CONFLICTING');
ddssCheck('unattributed project approval denied',syntheticPolicy(['status'=>'PROJECT_APPROVED','approval_reference'=>null])->admission('SIMULATION',$at)['reason']==='APPROVAL_EVIDENCE_REQUIRED');
ddssCheck('claimed approved draft denied',syntheticPolicy(['source_state'=>'DRAFT_CONFIRMED'])->admission('OPERATIONAL_ADVISORY',$at)['reason']==='INSTITUTIONAL_VERIFICATION_REQUIRED');
ddssCheck('missing institutional evidence denied',syntheticPolicy(['institutional_verification_reference'=>null])->admission('OPERATIONAL_ADVISORY',$at)['reason']==='INSTITUTIONAL_VERIFICATION_REQUIRED');
ddssCheck('missing source verification denied',syntheticPolicy(['status'=>'SOURCE_VERIFIED','source_verification_reference'=>null])->admission('SIMULATION',$at)['reason']==='SOURCE_EVIDENCE_REQUIRED');
ddssThrows('legacy APPROVED string cannot grant institution',fn()=>syntheticPolicy(['status'=>'APPROVED']),'POLICY_INVALID');
ddssThrows('invalid calendar date',fn()=>syntheticPolicy(['effective_from'=>'2026-02-30']),'POLICY_INVALID');
ddssThrows('inverted validity interval',fn()=>syntheticPolicy(['effective_from'=>'2027-01-01']),'POLICY_INVALID');
ddssThrows('malformed document hash',fn()=>syntheticPolicy(['source_document_hash'=>'not-a-hash']),'POLICY_INVALID');
$q=new QuotaPrecedenceResolver();
$resolve=fn(string $rank='TS',?string $employment='FULL_TIME',string $track='thesis',?array $override=null,?array $legacy=null)=>$q->resolve($policy,201,$rank,$employment,$track,$at,'OPERATIONAL_ADVISORY',$override,$legacy);
ddssCheck('rank tier TS fulltime thesis',$resolve()['quota']===6);
ddssCheck('rank tier GS internship',$resolve('GS','FULL_TIME','internship')['quota']===18);
ddssCheck('rank tier ThS thesis',$resolve('ThS')['quota']===3);
ddssCheck('parttime separate table',$resolve('TS','PART_TIME')['quota']===4);
ddssCheck('visiting lecturer not inferred',$resolve('TS','VISITING')['status']==='UNKNOWN_QUOTA');
ddssCheck('missing employment blocks inference',$resolve('TS',null)['quota']===null);
ddssCheck('unknown rank no legacy default',$resolve('UNKNOWN',legacy:['quota'=>5])['quota']===null);
ddssCheck('council capacity not invented',$resolve(track:'council')['quota']===null);
$legacy=['quota'=>5,'track'=>'thesis','lecturer_id'=>201,'policy_id'=>$policy->record['policy_id'],'policy_version'=>'1.0.0','verified'=>true,'source_reference'=>'SYNTHETIC_TRACK_DB_REVIEW','effective_from'=>'2026-01-01','effective_to'=>'2026-12-31'];
$conflict=$resolve(legacy:$legacy);ddssCheck('legacy conflict visible',$conflict['quota']===6 && $conflict['conflicts']===['LEGACY_DB_DIFFERS_FROM_RANK_LIMIT']);
ddssCheck('provenance includes version',$conflict['policy']['version']==='1.0.0' && $conflict['tier']==='RANK_POLICY');
$e=['quota'=>7,'maximum'=>7,'allows_exceedance'=>true,'verified'=>true,'lecturer_id'=>201,'track'=>'thesis',
 'policy_id'=>$policy->record['policy_id'],'policy_version'=>'1.0.0','authority'=>'RECTOR','approval_scope'=>'QUOTA_EXCEPTION',
 'approval_reference'=>'SYNTHETIC_EXCEPTION_NOT_REAL_APPROVAL','effective_from'=>'2026-10-01','effective_to'=>'2026-11-01'];
ddssCheck('bounded authorized exception',$resolve(override:$e)['quota']===7);
ddssCheck('exception provenance explicit',$resolve(override:$e)['tier']==='INDIVIDUAL_AUTHORIZED_OVERRIDE');
ddssCheck('unverified override blocked',$resolve(override:array_replace($e,['verified'=>false]))['status']==='OVERRIDE_UNAUTHORIZED');
ddssCheck('wrong authority blocked',$resolve(override:array_replace($e,['authority'=>'DEAN']))['status']==='OVERRIDE_UNAUTHORIZED');
ddssCheck('wrong lecturer exception blocked',$resolve(override:array_replace($e,['lecturer_id'=>202]))['status']==='OVERRIDE_UNAUTHORIZED');
ddssCheck('wrong track exception blocked',$resolve(override:array_replace($e,['track'=>'internship']))['status']==='OVERRIDE_UNAUTHORIZED');
ddssCheck('wrong version exception blocked',$resolve(override:array_replace($e,['policy_version'=>'0.0.1']))['status']==='OVERRIDE_UNAUTHORIZED');
ddssCheck('expired exception blocked',$resolve(override:array_replace($e,['effective_to'=>'2026-10-29']))['status']==='OVERRIDE_UNAUTHORIZED');
ddssCheck('exceedance not silently allowed',$resolve(override:array_replace($e,['allows_exceedance'=>false]))['status']==='CONFLICTING');
ddssCheck('bounded exception maximum enforced',$resolve(override:array_replace($e,['maximum'=>6]))['quota']===null);
ddssCheck('string exception maximum rejected',$resolve(override:array_replace($e,['maximum'=>'7']))['quota']===null);
ddssCheck('lower override still needs authority',$resolve(override:['quota'=>2])['quota']===null);
ddssThrows('negative override invalid',fn()=>$resolve(override:['quota'=>-1]),'INVALID_INPUT');
$fallbackRecord=$policy->record;$fallbackRecord['parameters']['workload']['legacy_fallback_limits']['thesis']=4;$fallback=new VersionedAcademicPolicy($fallbackRecord);
$legacy3=array_replace($legacy,['quota'=>3]);
ddssCheck('bounded reviewed legacy admitted',$q->resolve($fallback,201,'UNKNOWN','FULL_TIME','thesis',$at,'OPERATIONAL_ADVISORY',legacy:$legacy3)['quota']===3);
ddssCheck('legacy exceeds fallback rejected',$q->resolve($fallback,201,'UNKNOWN','FULL_TIME','thesis',$at,'OPERATIONAL_ADVISORY',legacy:$legacy)['status']==='CONFLICTING');
ddssCheck('bare DB value not verified legacy',$q->resolve($fallback,201,'UNKNOWN','FULL_TIME','thesis',$at,'OPERATIONAL_ADVISORY',legacy:['quota'=>3])['quota']===null);
ddssCheck('legacy identity bound',$q->resolve($fallback,201,'UNKNOWN','FULL_TIME','thesis',$at,'OPERATIONAL_ADVISORY',legacy:array_replace($legacy3,['lecturer_id'=>202]))['quota']===null);
ddssCheck('stale legacy evidence not admitted',$q->resolve($fallback,201,'UNKNOWN','FULL_TIME','thesis',$at,'OPERATIONAL_ADVISORY',legacy:array_replace($legacy3,['effective_to'=>'2026-10-29']))['quota']===null);
$eligibility=new AcademicEligibilityPolicy();
$student=['student_mode'=>'REGULAR','gpa'=>['value'=>2.8,'verified'=>true,'source_reference'=>'SYNTHETIC_GPA'],
 'conduct'=>['category'=>'TOT','verified'=>true,'source_reference'=>'SYNTHETIC_CONDUCT'],
 'research_aptitude'=>['meets'=>true,'verified'=>true,'source_reference'=>'SYNTHETIC_RESEARCH_REVIEW'],'thesis_eligible'=>true];
$assessment=$eligibility->assess($policy,'thesis',$student,$at,'OPERATIONAL_ADVISORY');
ddssCheck('necessary thesis conditions assessed',$assessment['necessary_conditions_met']===true);
ddssCheck('official eligibility never assigned',$assessment['official_eligible']===null && $assessment['recorded_core_flag_used']===false);
$missing=$student;unset($missing['gpa']);ddssCheck('missing GPA evidence not zero',$eligibility->assess($policy,'thesis',$missing,$at,'OPERATIONAL_ADVISORY')['necessary_conditions_met']===null);
$missing['thesis_eligible']=true;ddssCheck('thesis flag not evidence',$eligibility->assess($policy,'thesis',$missing,$at,'OPERATIONAL_ADVISORY')['missing']==='VERIFIED_GPA_EVIDENCE');
$bad=$student;$bad['gpa']['verified']=false;ddssCheck('unverified GPA excluded',$eligibility->assess($policy,'thesis',$bad,$at,'OPERATIONAL_ADVISORY')['status']==='NOT_VERIFIABLE');
$bad=$student;$bad['gpa']['value']=2.7;ddssCheck('below threshold not official rejection',$eligibility->assess($policy,'thesis',$bad,$at,'OPERATIONAL_ADVISORY')['necessary_conditions_met']===false && $eligibility->assess($policy,'thesis',$bad,$at,'OPERATIONAL_ADVISORY')['official_eligible']===null);
$bad=$student;$bad['conduct']['category']='KHA';ddssCheck('conduct category enforced',$eligibility->assess($policy,'thesis',$bad,$at,'OPERATIONAL_ADVISORY')['necessary_conditions_met']===false);
$bad=$student;unset($bad['research_aptitude']);ddssCheck('research aptitude missing explicit',$eligibility->assess($policy,'thesis',$bad,$at,'OPERATIONAL_ADVISORY')['missing']==='VERIFIED_RESEARCH_APTITUDE');
$bad=$student;$bad['student_mode']='WORK_STUDY';ddssCheck('mode-specific rules not inferred',$eligibility->assess($policy,'thesis',$bad,$at,'OPERATIONAL_ADVISORY')['status']==='NOT_VERIFIABLE');
$intern=$student;$intern['gpa']['value']=2.2;$intern['conduct']['category']='KHA';ddssCheck('internship separate threshold',$eligibility->assess($policy,'internship',$intern,$at,'OPERATIONAL_ADVISORY')['necessary_conditions_met']===true);
ddssCheck('project policy cannot official-assess',$eligibility->assess($project,'thesis',$student,$at,'OPERATIONAL_ADVISORY')['status']==='INSTITUTIONAL_VERIFICATION_REQUIRED');
$s=ddssSnapshot();$before=$s->rows;$builder=new ResolveWorkloadPolicy();
$built=$builder->execute($s,$policy,'OPERATIONAL_ADVISORY',[201=>'FULL_TIME',202=>'FULL_TIME',203=>'FULL_TIME',204=>'FULL_TIME']);
ddssCheck('unverified period/council scope not compared',$built['quota_resolutions'][201]['thesis']['comparable']===false);
$calc=(new WorkloadCalculator())->calculate($s,$built['policy']);ddssCheck('unknown council quota preserves null score',$calc['lecturers'][0]['weighted_load']===null);
ddssCheck('incomparable scope no overload claim',$calc['lecturers'][0]['overloaded']===null && $calc['lecturers'][0]['comparison_status']==='NOT_VERIFIABLE');
ddssCheck('quota source version carried',$calc['policy_provenance']['version']==='1.0.0');
$scope=['verified'=>true,'scope_type'=>'PER_ACADEMIC_COUNCIL','faculty_id'=>1,'round_id'=>1,'source_reference'=>'SYNTHETIC_SCOPE_EQUIVALENCE'];
$built=$builder->execute($s,$policy,'OPERATIONAL_ADVISORY',[201=>'FULL_TIME',202=>'FULL_TIME',203=>'FULL_TIME',204=>'FULL_TIME'],scopeEvidence:$scope);
ddssCheck('explicit scope binding supported',$built['quota_resolutions'][201]['thesis']['comparable']===true);
ddssCheck('council capacity remains unknown',$built['quota_resolutions'][201]['council']['quota']===null);
ddssCheck('blocked policy not activated',$builder->execute($s,$project,'OPERATIONAL_ADVISORY')['policy']===null);
$noWeights=$policy->record;$noWeights['parameters']['workload']['weights']=null;ddssCheck('technical weights need independent policy',$builder->execute($s,new VersionedAcademicPolicy($noWeights),'OPERATIONAL_ADVISORY')['admission']['reason']==='WEIGHT_POLICY_REQUIRED');
$expired=syntheticPolicy(['effective_to'=>'2026-10-29']);$wp=new WorkloadPolicy([201=>['thesis'=>6,'internship'=>12,'council'=>1]],['thesis'=>0.5,'internship'=>0.2,'council'=>0.3],'synthetic',$expired,[],'OPERATIONAL_ADVISORY');
ddssCheck('expiry rechecked at calculation',(new WorkloadCalculator())->calculate($s,$wp)['policy_admission']['reason']==='POLICY_EXPIRED');
ddssCheck('expired quota not compared',(new WorkloadCalculator())->calculate($s,$wp)['lecturers'][0]['overloaded']===null);
ddssCheck('SLA is internal warning',WarningPolicy::fromVersioned($policy,$at,'OPERATIONAL_ADVISORY')->nearDeadlineDays===3);
$extensionOnly=$policy->record;$extensionOnly['parameters']['warning']['near_deadline_days']=null;
ddssThrows('seven extension days do not create warning',fn()=>WarningPolicy::fromVersioned(new VersionedAcademicPolicy($extensionOnly),$at,'OPERATIONAL_ADVISORY'),'POLICY_REQUIRED');
$wrongBasis=$policy->record;$wrongBasis['parameters']['warning']['basis']='EXTENSION';
ddssThrows('extension basis rejected as early warning',fn()=>WarningPolicy::fromVersioned(new VersionedAcademicPolicy($wrongBasis),$at,'OPERATIONAL_ADVISORY'),'POLICY_INVALID');
ddssThrows('negative warning invalid',fn()=>new WarningPolicy(-1,'x'),'INVALID_INPUT');
ddssThrows('oversized warning invalid',fn()=>new WarningPolicy(366,'x'),'INVALID_INPUT');

$councilRecord=$policy->record;$councilRecord['parameters']['council']=['thesis_roles'=>['president','secretary','reviewer'],'thesis_member_count'=>3,'supervisor_excluded_from_all_roles'=>true,'secretary_faculty_membership_required'=>true,'internship_board_required'=>false];
$councilAuthority=new VersionedAcademicPolicy($councilRecord);
$reviewedRoles=['president'=>['eligible_ids'=>[201,202,203,204],'ranks'=>['TS'],'source_reference'=>'SYNTHETIC_ROLE_REVIEW'],
 'secretary'=>['eligible_ids'=>[202],'ranks'=>['TS'],'source_reference'=>'SYNTHETIC_ROLE_REVIEW'],
 'reviewer'=>['eligible_ids'=>[203],'ranks'=>['TS'],'source_reference'=>'SYNTHETIC_ROLE_REVIEW']];
$membership=[202=>['verified'=>true,'faculty_id'=>1,'source_reference'=>'SYNTHETIC_FACULTY_REVIEW']];$capacity=[201=>2,202=>2,203=>2,204=>2];
$derived=CouncilPolicy::fromVersioned($councilAuthority,$s,'thesis',$reviewedRoles,$capacity,$membership);
ddssCheck('versioned supervisor excluded from every role',count($derived->forbiddenSupervisorRoles)===3);
ddssCheck('council policy version and cohort bound',$derived->policyProvenance['policy']['version']==='1.0.0' && $derived->policyProvenance['snapshot_id']===$s->id);
$changedRows=$s->rows;$changedRows['registrations'][0]['status']='completed';
ddssThrows('council policy must be revalidated for changed snapshot',fn()=>(new CouncilOptimizer())->recommend(ddssSnapshot($changedRows),$derived,[1]),'POLICY_REVALIDATION_REQUIRED');
ddssThrows('TTTN does not invent a board',fn()=>CouncilPolicy::fromVersioned($councilAuthority,$s,'internship',$reviewedRoles,$capacity,$membership),'COUNCIL_NOT_APPLICABLE');
ddssThrows('secretary membership requires evidence',fn()=>CouncilPolicy::fromVersioned($councilAuthority,$s,'thesis',$reviewedRoles,$capacity),'COUNCIL_MEMBERSHIP_NOT_VERIFIABLE');
ddssThrows('council role set must match approved rule',fn()=>CouncilPolicy::fromVersioned($councilAuthority,$s,'thesis',array_diff_key($reviewedRoles,['reviewer'=>true]),$capacity,$membership),'POLICY_REQUIRED');
$unreviewedRoles=$reviewedRoles;unset($unreviewedRoles['president']['source_reference']);
ddssThrows('chair eligibility not guessed from title',fn()=>CouncilPolicy::fromVersioned($councilAuthority,$s,'thesis',$unreviewedRoles,$capacity,$membership),'CANDIDATE_ELIGIBILITY_NOT_VERIFIABLE');
$roles=['president'=>['eligible_ids'=>[201,202,203,204],'ranks'=>['TS']],'secretary'=>['eligible_ids'=>[201,202,203,204],'ranks'=>['TS']]];
$cp=new CouncilPolicy($roles,['president','secretary'],[201=>2,202=>2,203=>2,204=>2],'SYNTHETIC_COUNCIL');$optimizer=new CouncilOptimizer();$c=$optimizer->recommend($s,$cp,[1]);
ddssCheck('missing relation never COI_FREE',$c['feasible']===true && $c['coi_status']==='NOT_VERIFIABLE');
$relation=[1=>['student_id'=>101,'supervisor_id'=>201,'verified'=>true,'source_reference'=>'SYNTHETIC_RELATION_REVIEW','status'=>'CONFLICT']];
$conflictCouncil=new CouncilPolicy($roles,['president','secretary'],[201=>2,202=>2,203=>2,204=>2],'SYNTHETIC_COUNCIL',relationshipEvidence:$relation);
ddssCheck('known relationship conflict blocks recommendation',$optimizer->recommend($s,$conflictCouncil,[1])['feasible']===false);
$relation[1]['status']='CLEAR';$clearCouncil=new CouncilPolicy($roles,['president','secretary'],[201=>2,202=>2,203=>2,204=>2],'SYNTHETIC_COUNCIL',relationshipEvidence:$relation);
ddssCheck('reviewed relation scoped to configured checks',$optimizer->recommend($s,$clearCouncil,[1])['coi_status']==='CONFIGURED_CHECKS_PASSED');
$relation[1]['student_id']=999;$wrongRelation=new CouncilPolicy($roles,['president','secretary'],[201=>2,202=>2,203=>2,204=>2],'SYNTHETIC_COUNCIL',relationshipEvidence:$relation);
ddssCheck('wrong student relation not reused',$optimizer->recommend($s,$wrongRelation,[1])['coi_status']==='NOT_VERIFIABLE');
$repo=new class($s) implements SnapshotRepository { public function __construct(private Snapshot $s){} public function read(int $a,int $f,int $r,DateTimeImmutable $at):Snapshot{return $this->s;} };
ddssCheck('application signals incomplete COI',(new DdssService($repo))->council(1,1,1,$at,$cp,[1])->status==='PARTIAL');
$sim=new WhatIfSimulator();$request=new SimulationRequest('eligibility',['minimum_gpa'=>2.5],'SYNTHETIC_SCENARIO',reviewedGpa:[101=>2.0,102=>3.0],academicPolicy:$project);
$one=$sim->simulate($s,$request);$two=$sim->simulate($s,$request);
ddssCheck('same snapshot policy parameters deterministic',$one===$two && strlen($one['scenario_id'])===64);
ddssCheck('simulation authority explicit',$one['authority']==='HYPOTHETICAL_ONLY' && $one['policy_provenance']['status']==='PROJECT_APPROVED');
$next=syntheticPolicy(array_replace($project->record,['version'=>'1.0.1']));$otherRequest=new SimulationRequest('eligibility',['minimum_gpa'=>2.5],'SYNTHETIC_SCENARIO',reviewedGpa:[101=>2.0,102=>3.0],academicPolicy:$next);
ddssCheck('policy version changes scenario identity',$one['scenario_id']!==$sim->simulate($s,$otherRequest)['scenario_id']);
ddssThrows('expired policy cannot simulate',fn()=>$sim->simulate($s,new SimulationRequest('eligibility',['minimum_gpa'=>2.5],'x',academicPolicy:$expired)),'POLICY_EXPIRED');
ddssCheck('all domain operations preserve source snapshot',$s->rows===$before && $s->id===ddssSnapshot()->id);
$path=__DIR__.'/../../docs/ddss/policies/';$official=json_decode(file_get_contents($path.'policy_v1.1.0_official.json'),true,64,JSON_THROW_ON_ERROR);
ddssCheck('historical official filename quarantined',$official['status']==='CONFLICTING' && $official['approval_reference']===null);
ddssCheck('source hash matches actual DOCX',hash_file('sha256',__DIR__.'/../Quy định thực hiện ĐA-KL-TT_lấy ý kiến (1).docx')===$official['source_document_hash']);
ddssCheck('actual policy cannot activate',!(new VersionedAcademicPolicy($official))->admission('OPERATIONAL_ADVISORY',$at)['allowed']);
ddssCheck('unfounded council quotas removed',$official['parameters']['workload']['council_quotas']===null);
ddssCheck('internal weights not called statutory',$official['parameters']['workload']['weights']===null);
ddssCheck('extension not repurposed as warning',$official['parameters']['warning']['near_deadline_days']===null);
echo json_encode(['classification'=>'UNIT_SYNTHETIC_POLICY_STATES_NOT_LEGAL_APPROVAL','passed'=>$ddssPassed,'failed'=>0],JSON_THROW_ON_ERROR)."\n";
