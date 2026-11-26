<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Ddss\Domain;
final class WhatIfSimulator
{
    public const ALGORITHM_VERSION='1.1.0';
    public function simulate(Snapshot $s, SimulationRequest $request): array
    {
        $p=$request->parameters;
        if ($request->academicPolicy) {
            $gate=$request->academicPolicy->admission('SIMULATION',$s->asOf);
            if (!$gate['allowed']) { throw new DdssException($gate['reason']); }
        }
        $fingerprint=['algorithm_version'=>self::ALGORITHM_VERSION,'snapshot'=>$s->id,'scenario'=>$request->kind,'parameters'=>$p,'source'=>$request->sourceRef,
            'policy'=>$request->academicPolicy?->record,
            'workload'=>$request->baselineWorkload?['quotas'=>$request->baselineWorkload->quotas,'weights'=>$request->baselineWorkload->weights,'policy'=>$request->baselineWorkload->versionedPolicy?->record]:null,
            'council'=>$request->baselineCouncil?get_object_vars($request->baselineCouncil):null,
            'alternative_council'=>$request->simulatedCouncil?get_object_vars($request->simulatedCouncil):null,'reviewed_gpa'=>$request->reviewedGpa];
        $result=match($request->kind) {
            'quota'=>$this->quota($s,$request), 'eligibility'=>$this->eligibility($s,$request),
            'council_structure'=>$this->council($s,$request), 'redistribution'=>$this->redistribute($s,$request),
        };
        $constraintViolations=$result['simulated']['violations']??[];
        if($request->kind==='quota') {
            foreach($result['simulated']['lecturers'] as $lecturer){if($lecturer['overloaded']===true){$constraintViolations[]=['lecturer_id'=>$lecturer['lecturer_id'],'code'=>'HYPOTHETICAL_CAPACITY_EXCEEDED'];}}
        }
        $relative=match($request->kind) {
            'quota'=>isset($result['delta']['overloaded_lecturers']) && $this->overloadCount($result['baseline'])>0?$result['delta']['overloaded_lecturers']/$this->overloadCount($result['baseline']):null,
            'council_structure'=>count(Input::ids($p['registration_ids']))*count($request->baselineCouncil->roles)>0?$result['delta']['member_slots']/(count(Input::ids($p['registration_ids']))*count($request->baselineCouncil->roles)):null,
            default=>null,
        };
        return ['algorithm_version'=>self::ALGORITHM_VERSION,'policy_version'=>$request->academicPolicy?->record['version']??null,'parameters'=>$p,'advisory_only'=>true,
            'relative_delta'=>$relative,'relative_delta_basis'=>$request->kind==='quota'?'OVERLOADED_LECTURERS':($request->kind==='council_structure'?'MEMBER_SLOTS':'NOT_COMPARABLE_OR_ZERO_BASELINE'),
            'constraint_violations'=>$constraintViolations,
            'scenario'=>$request->kind,'scenario_id'=>Input::hash($fingerprint),'source_ref'=>$request->sourceRef,'hypothetical'=>true,
            'policy_provenance'=>$request->academicPolicy?->metadata(),'authority'=>'HYPOTHETICAL_ONLY']+$result;
    }
    private function overloadCount(array $w): ?int
    {
        foreach($w['lecturers'] as $l){if($l['overloaded']===null)return null;}
        return count(array_filter($w['lecturers'],static fn(array $l):bool=>$l['overloaded']===true));
    }
    private function quota(Snapshot $s, SimulationRequest $r): array
    {
        if (!$r->baselineWorkload || !is_array($r->parameters['quotas'])) { throw new DdssException('POLICY_NOT_CONFIGURED'); }
        $policy=new WorkloadPolicy($r->parameters['quotas'],$r->baselineWorkload->weights,$r->sourceRef);
        $calc=new WorkloadCalculator();$base=$calc->calculate($s,$r->baselineWorkload);$sim=$calc->calculate($s,$policy);
        $before=$this->overloadCount($base);$after=$this->overloadCount($sim);
        return ['baseline'=>$base,'simulated'=>$sim,'delta'=>['overloaded_lecturers'=>$before!==null && $after!==null?$after-$before:null],
            'feasible'=>$sim['policy_complete'] && $after===0,'warnings'=>[...($sim['policy_complete']?[]:['INCOMPLETE_QUOTAS']),...($before===null?['BASELINE_OVERLOAD_NOT_VERIFIABLE']:[])],
            'explanation'=>'Only hypothetical capacity changes; current assignments and official quotas are untouched.'];
    }
    private function eligibility(Snapshot $s, SimulationRequest $r): array
    {
        $minimum=Input::number($r->parameters['minimum_gpa']);if ($minimum>4) { throw new DdssException('INVALID_INPUT'); }
        $base=0;$pass=0;$missing=0;$total=0;
        foreach ($s->rows['registrations'] as $reg) {
            if (in_array($reg['status'],['cancelled','rejected'],true)) { continue; }
            $total++;$base+=(int)$reg['eligible_for_defense']===1?1:0;$gpa=$r->reviewedGpa[(int)$reg['student_id']]??null;
            if ($gpa===null) { $missing++; } elseif ($gpa>=$minimum) { $pass++; }
        }
        return ['baseline'=>['recorded_core_eligible'=>$base],'simulated'=>['gpa_condition_met'=>$pass,'missing_gpa'=>$missing,'cohort'=>$total],
            'delta'=>['gpa_condition_met_minus_core_flag'=>$missing===0?$pass-$base:null],
            'feasible'=>$missing===0?true:null,'warnings'=>['GPA_CONDITION_ONLY_NOT_DEFENSE_ELIGIBILITY',...($missing?['INSUFFICIENT_DATA']:[])],
            'explanation'=>'Reviewed server-supplied GPA only; other academic conditions remain unassessed. No legal threshold is assumed.'];
    }
    private function council(Snapshot $s, SimulationRequest $r): array
    {
        if (!$r->baselineCouncil || !$r->simulatedCouncil || !is_array($r->parameters['registration_ids'])) { throw new DdssException('POLICY_NOT_CONFIGURED'); }
        $ids=Input::ids($r->parameters['registration_ids']);$engine=new CouncilOptimizer();
        $base=$engine->recommend($s,$r->baselineCouncil,$ids);$sim=$engine->recommend($s,$r->simulatedCouncil,$ids);
        return ['baseline'=>$base,'simulated'=>$sim,'delta'=>['member_slots'=>count($ids)*(count($r->simulatedCouncil->roles)-count($r->baselineCouncil->roles))],
            'feasible'=>$sim['feasible'],'warnings'=>[],'explanation'=>'Compares hypothetical member slots and constraint feasibility; session duration and remuneration are not inferred.'];
    }
    private function redistribute(Snapshot $s, SimulationRequest $r): array
    {
        $from=$r->parameters['from_lecturer_id'];$quotas=$r->parameters['quotas'];$eligible=$r->parameters['eligible_ids'];
        if (!is_int($from) || !is_array($quotas) || !is_array($eligible)) { throw new DdssException('INVALID_INPUT'); }Input::id($from);Input::ids($eligible);
        if (!in_array($from,array_map(static fn(array $l):int=>(int)$l['id'],$s->rows['lecturers']),true)) { throw new DdssException('ACCESS_DENIED'); }
        foreach ($quotas as $lid=>$q) { if (!is_int($lid) || $lid<1 || !is_int($q) || $q<0) { throw new DdssException('INVALID_INPUT'); } }
        $load=[];$targets=[];
        foreach ($s->rows['registrations'] as $reg) {
            if (!in_array($reg['status'],['approved','in_progress'],true)) { continue; }
            $lid=(int)$reg['lecturer_id'];if ($lid===$from) { $targets[]=(int)$reg['id']; } else { $load[$lid]=($load[$lid]??0)+1; }
        }
        $limits=[];$ranks=[];$candidates=[];
        foreach ($s->rows['lecturers'] as $lecturer) {
            $lid=(int)$lecturer['id'];if ($lid===$from || !in_array($lid,$eligible,true) || !isset($quotas[$lid])) { continue; }
            $limits[$lid]=max(0,$quotas[$lid]-($load[$lid]??0));$ranks[]=$lecturer['academic_rank'];$candidates[]=$lid;
        }
        $ranks=array_values(array_unique(array_filter($ranks,static fn(mixed $v):bool=>is_string($v)&&$v!=='')));
        if (!$ranks || !$candidates) { return ['baseline'=>['unassigned'=>0],'simulated'=>['unassigned'=>count($targets),'violations'=>$targets?[['code'=>'NO_REVIEWED_REPLACEMENT_CANDIDATE']]:[]],'delta'=>['unassigned'=>count($targets)],'feasible'=>!$targets,'warnings'=>['NO_ELIGIBLE_CANDIDATE'],'explanation'=>'No reviewed active replacement candidates with capacity.']; }
        $policy=new CouncilPolicy(['replacement'=>['eligible_ids'=>$candidates,'ranks'=>$ranks]],[],$limits,$r->sourceRef);
        $sim=(new CouncilOptimizer())->recommend($s,$policy,$targets,true,'supervision');
        return ['baseline'=>['affected_registrations'=>count($targets)],'simulated'=>$sim,
            'delta'=>['unassigned'=>$sim['feasible']===true?0:count($targets)],'feasible'=>$sim['feasible'],
            'warnings'=>['SCOPED_CAPACITY_ONLY','EXPERTISE_ELIGIBILITY_REQUIRES_REVIEWED_CANDIDATE_LIST'],
            'explanation'=>'Deterministic reassignment proposal using reviewed candidate IDs and total scoped supervision capacities. No assignment is persisted.'];
    }
}
