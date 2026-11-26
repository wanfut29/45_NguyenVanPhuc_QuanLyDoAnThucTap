<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Ddss\Application;
use SmartThesis\Modules\Ddss\Domain\{SnapshotRepository,Snapshot,DdssException,FunnelCalculator,WarningPolicy,WorkloadCalculator,WorkloadPolicy,CouncilOptimizer,CouncilPolicy,SkillGapCalculator,ReviewedSkillMap,SimulationRequest,WhatIfSimulator,TrustProofPort};
final class DdssService
{
    public function __construct(private readonly SnapshotRepository $repository, private readonly ?TrustProofPort $proofs=null) {}
    public function overview(int $actorId,int $facultyId,int $roundId,\DateTimeImmutable $asOf): ResultDto
    {
        $s=$this->repository->read($actorId,$facultyId,$roundId,$asOf);$tracks=['thesis'=>0,'internship'=>0];
        foreach ($s->rows['registrations'] as $r) { $tracks[$r['type']]++; }
        return new ResultDto('overview','READY',$s,['registration_count'=>count($s->rows['registrations']),'topic_count'=>count($s->rows['topics']),'lecturer_count'=>count($s->rows['lecturers']),'track_counts'=>$tracks]);
    }
    public function funnel(int $actorId,int $facultyId,int $roundId,\DateTimeImmutable $asOf,?WarningPolicy $policy=null): ResultDto
    { $s=$this->repository->read($actorId,$facultyId,$roundId,$asOf);return new ResultDto('funnel',$policy?'READY':'PARTIAL',$s,(new FunnelCalculator())->calculate($s,$policy),$policy?[]:['NEAR_DEADLINE_POLICY_NOT_CONFIGURED']); }
    public function workload(int $actorId,int $facultyId,int $roundId,\DateTimeImmutable $asOf,?WorkloadPolicy $policy=null): ResultDto
    { $s=$this->repository->read($actorId,$facultyId,$roundId,$asOf);$d=(new WorkloadCalculator())->calculate($s,$policy);return new ResultDto('workload',$d['policy_complete']?'READY':'PARTIAL',$s,$d,$d['policy_complete']?[]:['WORKLOAD_POLICY_NOT_CONFIGURED']); }
    public function council(int $actorId,int $facultyId,int $roundId,\DateTimeImmutable $asOf,CouncilPolicy $policy,array $registrationIds,bool $optimizeBalance=false): ResultDto
    { $s=$this->repository->read($actorId,$facultyId,$roundId,$asOf);$d=(new CouncilOptimizer())->recommend($s,$policy,$registrationIds,$optimizeBalance);return new ResultDto('council',$d['feasible']===true?($d['coi_status']==='NOT_VERIFIABLE'?'PARTIAL':'READY'):($d['search_complete']?'INFEASIBLE':'PARTIAL'),$s,$d,$d['coi_status']==='NOT_VERIFIABLE'?['COI_RELATION_NOT_VERIFIABLE']:[]); }
    public function skillGap(int $actorId,int $facultyId,int $roundId,\DateTimeImmutable $asOf,ReviewedSkillMap $map): ResultDto
    { $s=$this->repository->read($actorId,$facultyId,$roundId,$asOf);return new ResultDto('skill_gap','PARTIAL',$s,(new SkillGapCalculator())->calculate($s,$map),['SELF_DECLARED_ONLY','SEMANTIC_PROVIDER_NOT_CONFIGURED']); }
    public function simulate(int $actorId,int $facultyId,int $roundId,\DateTimeImmutable $asOf,SimulationRequest $request): ResultDto
    { $s=$this->repository->read($actorId,$facultyId,$roundId,$asOf);$d=(new WhatIfSimulator())->simulate($s,$request);return new ResultDto('simulation',$d['feasible']===true?'READY':($d['feasible']===false?'INFEASIBLE':'INSUFFICIENT_DATA'),$s,$d,$d['warnings']); }
    public function provenance(int $actorId,int $facultyId,int $roundId,\DateTimeImmutable $asOf): ResultDto
    {
        $s=$this->repository->read($actorId,$facultyId,$roundId,$asOf);$counts=['IN_PROGRESS'=>0,'FINALIZED'=>0];
        foreach ($s->rows['registrations'] as $r) { $counts[$r['grading_status']==='finalized'?'FINALIZED':'IN_PROGRESS']++; }
        return new ResultDto('provenance','READY',$s,['source'=>$s->scope->dataClass,'academic'=>$counts,'trust'=>'NOT_CHECKED','self_declared_skills'=>true]);
    }
    public function trust(int $actorId,int $facultyId,int $roundId,\DateTimeImmutable $asOf,int $registrationId,string $credentialRef): ResultDto
    {
        $s=$this->repository->read($actorId,$facultyId,$roundId,$asOf);$found=null;
        foreach ($s->rows['credentials'] as $c) { if ((int)$c['registration_id']===$registrationId && (string)$c['id']===$credentialRef) { $found=$c;break; } }
        if (!$found) { throw new DdssException('ACCESS_DENIED'); }
        if (!in_array($found['status'],['ISSUED','ACTIVE'],true)) { return new ResultDto('trust','UNAVAILABLE',$s,['local'=>'TRUST_FACT_NOT_FINALIZED','chain'=>'NOT_ANCHORED']); }
        if (!$this->proofs) { return new ResultDto('trust','UNAVAILABLE',$s,['local'=>'UNAVAILABLE','chain'=>'NOT_CHECKED']); }
        try { $d=$this->proofs->verify($credentialRef); } catch (\Throwable) { $d=['local'=>'UNAVAILABLE','chain'=>'UNAVAILABLE']; }
        return new ResultDto('trust',($d['local']??null)==='LOCAL_PROOF_VALID'?'READY':'UNAVAILABLE',$s,$d);
    }
}
