<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Ddss\Application;
use SmartThesis\Modules\Ddss\Domain\{Snapshot,VersionedAcademicPolicy,DdssException,WarningPolicy,FunnelCalculator,WorkloadCalculator,CouncilPolicy,CouncilOptimizer,SimulationRequest,WhatIfSimulator,AcademicEligibilityPolicy,SkillSimilarityPort};
final class ExecuteVersionedPolicy
{
    public function execute(Snapshot $s,string $kind,array $configuration,array $request=[],?SkillSimilarityPort $similarity=null): ResultDto
    {
        $p=new VersionedAcademicPolicy($configuration['academic_policy']);
        $purpose=$kind==='simulate'?'SIMULATION':'OPERATIONAL_ADVISORY';
        $gate=$p->admission($purpose,$s->asOf);
        if (!$gate['allowed']) { throw new DdssException($gate['reason']); }
        $work=(new ResolveWorkloadPolicy())->execute($s,$p,$purpose,$configuration['employment']??[],$configuration['overrides']??[],$configuration['legacy_evidence']??[],$configuration['scope_evidence']??[]);
        $council=function(array $d) use($p,$s,$configuration,$purpose): CouncilPolicy {
            return CouncilPolicy::fromVersioned(
                $p,$s,$d['track']??'thesis',$d['roles'],$d['max_additional'],
                $configuration['faculty_membership']??[],$configuration['relationship_evidence']??[],$purpose,
                $configuration['expertise_scores']??[],$configuration['registration_slots']??[],$configuration['lecturer_busy_slots']??[]
            );
        };
        $status='READY';$warnings=[];
        switch($kind) {
            case 'funnel':
                try { $warning=WarningPolicy::fromVersioned($p,$s->asOf,$purpose); }
                catch(DdssException) { $warning=null;$status='PARTIAL';$warnings[]='EARLY_WARNING_POLICY_NOT_VERIFIABLE'; }
                $data=(new FunnelCalculator())->calculate($s,$warning);break;
            case 'workload':
                $data=(new WorkloadCalculator())->calculate($s,$work['policy']);
                $data['quota_resolutions']=$work['quota_resolutions'];
                if (!$work['admission']['allowed'] || !$data['policy_complete']) { $status='PARTIAL';$warnings[]=$work['admission']['reason']; }break;
            case 'council':
                if (!isset($configuration['council'])) { throw new DdssException('POLICY_REQUIRED'); }
                $data=(new CouncilOptimizer())->recommend($s,$council($configuration['council']),$request['registration_ids'],($configuration['optimize_council_balance']??null)===true);
                if (($data['coi_status']??null)!=='CONFIGURED_CHECKS_PASSED') { $status='PARTIAL';$warnings[]='COI_RELATION_NOT_VERIFIABLE'; }
                if ($data['feasible']===false) { $status='INFEASIBLE'; }break;
            case 'skill_gap':
                $map=$configuration['skill_map']??throw new DdssException('POLICY_REQUIRED');
                $reviewed=new \SmartThesis\Modules\Ddss\Domain\ReviewedSkillMap($s->scope->facultyId,$s->scope->roundId,$map['aliases'],$map['topic_requirements'],$map['enterprise_requirements'],$p->record['source_reference']);
                $data=(new \SmartThesis\Modules\Ddss\Domain\SkillGapCalculator())->calculate($s,$reviewed,$similarity);
                $status='PARTIAL';
                $warnings=$similarity===null?['SELF_DECLARED_ONLY','SEMANTIC_PROVIDER_NOT_CONFIGURED']:['SELF_DECLARED_ONLY','ADVISORY_SEMANTIC_SIMILARITY_UNVERIFIED'];
                break;
            case 'eligibility':
                $data=(new AcademicEligibilityPolicy())->assess($p,$request['track'],$configuration['eligibility_evidence'][$request['student_id']]??[],$s->asOf,$purpose);$status='PARTIAL';break;
            case 'simulate':
                $scenario=$request['scenario_type'];$params=$request['parameters'];
                if ($scenario==='redistribution') { $params['eligible_ids']=$configuration['replacement_candidates']??throw new DdssException('POLICY_REQUIRED'); }
                $base=$scenario==='council_structure' && isset($configuration['council'])?$council($configuration['council']):null;
                $alt=$scenario==='council_structure' && isset($configuration['council_alternative'])?$council($configuration['council_alternative']):null;
                $data=(new WhatIfSimulator())->simulate($s,new SimulationRequest($scenario,$params,'HYPOTHETICAL: '.$p->record['source_reference'],$work['policy'],$base,$alt,$configuration['reviewed_gpa']??[],$p));
                if ($scenario==='eligibility') {
                    $data['necessary_conditions']=[];
                    foreach($s->rows['registrations'] as $registration) {
                        $id=(int)$registration['student_id'];
                        $data['necessary_conditions'][$id]=(new AcademicEligibilityPolicy())->assess($p,$registration['type'],$configuration['eligibility_evidence'][$id]??[],$s->asOf,$purpose);
                    }
                }
                $status=$data['feasible']===false?'INFEASIBLE':($data['feasible']===true?'READY':'INSUFFICIENT_DATA');$warnings=$data['warnings'];break;
            case 'export':$data=(new FunnelCalculator())->calculate($s);unset($data['sla_warnings']);break;
            default:throw new DdssException('POLICY_REQUIRED');
        }
        $data['policy_provenance']=$p->metadata();$data['policy_admission']=$gate;
        return new ResultDto($kind,$status,$s,$data,$warnings);
    }
}
