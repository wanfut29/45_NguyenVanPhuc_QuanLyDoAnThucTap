<?php
declare(strict_types=1);
require __DIR__.'/fixtures/ddss_fixture.php';require __DIR__.'/fixtures/ddss_benchmark_fixture.php';
use SmartThesis\Modules\Ddss\Domain\{FunnelCalculator,WorkloadCalculator,WorkloadPolicy,CouncilOptimizer,CouncilPolicy,ReviewedSkillMap,SkillGapCalculator,WhatIfSimulator,SimulationRequest,AssignmentMetrics};
$s=ddssSnapshot();$f=new FunnelCalculator();$before=serialize($s);$result=$f->calculate($s);
ddssCheck('all six stages traceable',count($result['stage_evidence'])===6);
ddssCheck('duration is not fabricated',$result['stage_evidence']['topic_approval']['duration_seconds']===null);
ddssCheck('duration has missing event explanation',$result['stage_evidence']['defense_completion']['duration_status']==='START_END_EVENT_HISTORY_UNAVAILABLE');
ddssCheck('funnel descriptive bottleneck',$result['stage_evidence']['proposal_submission']['bottleneck_indicator']===0.5);
ddssCheck('milestone evidence exact row',$result['stage_evidence']['proposal_submission']['milestones'][0]['evidence_ref']==='thesis_milestones:1');
ddssCheck('warning is not ML prediction',$result['warning_method']==='TRANSPARENT_DEADLINE_RULES_NOT_ML_PREDICTION');
$edge=$s->rows;$edge['registrations'][1]['student_id']=101;
ddssCheck('unique students not confused with registration rows',$f->calculate(ddssSnapshot($edge))['observed_unique_students']===1);
$edge=$s->rows;$edge['registrations'][0]['eligible_for_defense']=null;
ddssCheck('missing Core flag counted',$f->calculate(ddssSnapshot($edge))['gates']['pre_defense_eligibility']['missing']===1);
$edge=$s->rows;$edge['milestones'][0]['deadline_date']=null;$m=$f->calculate(ddssSnapshot($edge));
ddssCheck('no deadline remains unavailable',$m['stage_evidence']['proposal_submission']['deadline_status']==='UNAVAILABLE');
ddssCheck('no deadline cannot be overdue',$m['stage_evidence']['proposal_submission']['milestones'][0]['overdue']===null);
$edge=$s->rows;$edge['milestones'][0]['deadline_date']='2026-10-01';$edge['milestones'][0]['status']='approved';
ddssCheck('missing submission timestamp not invented overdue',$f->calculate(ddssSnapshot($edge))['stage_evidence']['proposal_submission']['milestones'][0]['overdue']===null);
$edge=$s->rows;$edge['milestones'][0]['submitted_at']='tomorrow';
ddssThrows('relative timestamp cannot use wall clock',fn()=>$f->calculate(ddssSnapshot($edge)),'DATA_UNAVAILABLE');
$edge['milestones'][0]['submitted_at']='2026-02-30 10:00:00';ddssThrows('normalized invalid date rejected',fn()=>$f->calculate(ddssSnapshot($edge)),'DATA_UNAVAILABLE');
$edge['milestones'][0]['submitted_at']='2026-10-29 10:00:00.123';ddssCheck('SQL fractional timestamp accepted',isset($f->calculate(ddssSnapshot($edge))['gates']));
ddssThrows('count overflow rejected',fn()=>AssignmentMetrics::summarize([PHP_INT_MAX]),'INVALID_INPUT');
$metrics=AssignmentMetrics::summarize([0,2]);ddssCheck('population variance independently known',$metrics['population_variance']===1.0 || $metrics['population_variance']===1);
ddssCheck('empty load variance is unavailable',AssignmentMetrics::summarize([])['population_variance']===null);
ddssThrows('negative count invalid',fn()=>AssignmentMetrics::summarize([-1]),'INVALID_INPUT');
$q=[];foreach([201,202,203,204] as $id){$q[$id]=['council'=>2,'thesis'=>2,'internship'=>2];}
$wp=new WorkloadPolicy($q,['thesis'=>0.5,'internship'=>0.3,'council'=>0.2],'SYNTHETIC');$calc=new WorkloadCalculator();$w=$calc->calculate($s,$wp);
ddssCheck('capacity delta keyed not positional',$w['lecturers'][0]['capacity_delta']===['thesis'=>1,'internship'=>2,'council'=>1]);
ddssCheck('underutilization scoped and descriptive',$w['lecturers'][0]['underutilized']===true);
$full=$q;$full[201]=['thesis'=>1,'internship'=>0,'council'=>1];
$almost=new WorkloadPolicy($full,['thesis'=>0.6,'internship'=>0.0,'council'=>0.3999999995],'SYNTHETIC_FLOATING_POINT_BOUNDARY');
ddssCheck('full capacities not falsely underutilized by rounding',$calc->calculate($s,$almost)['lecturers'][0]['underutilized']===false);
ddssCheck('unknown quota no underutilization claim',$calc->calculate($s)['lecturers'][0]['underutilized']===null);
$map=new ReviewedSkillMap(1,1,['hypertext preprocessor'=>'php','sql'=>'sql'],[11=>['PHP','SQL'],12=>['sql']],['sql'],'SYNTHETIC_TAXONOMY');
ddssCheck('canonical target without redundant self alias',$map->canonical(' PHP ')==='php');
ddssThrows('ambiguous alias chains rejected',fn()=>new ReviewedSkillMap(1,1,['a'=>'b','b'=>'c'],[],[],'SYNTHETIC'),'INVALID_INPUT');
$gap=(new SkillGapCalculator())->calculate($s,$map);ddssCheck('canonical coverage retained',$gap['alignments'][0]['topic_coverage']===0.5);
$edge=$s->rows;$edge['skills']=[];$gap=(new SkillGapCalculator())->calculate(ddssSnapshot($edge),$map);
ddssCheck('missing skill evidence not zero competence',$gap['alignments'][0]['topic_coverage']===null && $gap['alignments'][0]['evidence_status']==='NO_DECLARATIONS_AVAILABLE');
ddssCheck('missing skill evidence excluded from gaps',$gap['aggregate_missing_self_declarations']===[]);
ddssCheck('verified competence not fabricated',$gap['alignments'][0]['verified_skill_evidence']==='NOT_AVAILABLE');
$groupMap=new ReviewedSkillMap(1,1,['php'=>'php','sql'=>'sql'],[11=>['php','sql'],12=>['SQL','PHP','PHP']],[],'SYNTHETIC');
$group=(new SkillGapCalculator())->calculate($s,$groupMap);ddssCheck('exact taxonomy grouping order invariant',count($group['taxonomy_groups'])===1 && $group['taxonomy_groups'][0]['topic_ids']===[11,12]);
ddssCheck('semantics remains not configured',$group['semantic_similarity']==='NOT_CONFIGURED');
$sim=new WhatIfSimulator();$partial=new WorkloadPolicy([201=>['thesis'=>null,'internship'=>2,'council'=>2]],$wp->weights,'SYNTHETIC');
$scenario=new SimulationRequest('quota',['quotas'=>$q],'SYNTHETIC_HYPOTHESIS',$partial);$simulation=$sim->simulate($s,$scenario);
ddssCheck('unknown baseline cannot claim improvement',$simulation['delta']['overloaded_lecturers']===null);
ddssCheck('unknown baseline comparison warning',in_array('BASELINE_OVERLOAD_NOT_VERIFIABLE',$simulation['warnings'],true));
ddssCheck('relative delta without denominator unknown',$simulation['relative_delta']===null);
ddssCheck('same snapshot policy parameters exact repeat',$simulation===$sim->simulate($s,$scenario));
ddssCheck('hypothetical params and authority exposed',$simulation['parameters']===$scenario->parameters && $simulation['advisory_only']===true);
$zero=$q;$zero[201]['thesis']=0;$shortage=$sim->simulate($s,new SimulationRequest('quota',['quotas'=>$zero],'SYNTHETIC_RESOURCE_SHORTAGE',$wp));
ddssCheck('resource shortage is real quota scenario',$shortage['feasible']===false && count($shortage['constraint_violations'])===1);
$duplicateCase=ddssBenchmarkCase('small');$alternative=new CouncilPolicy(['member'=>['eligible_ids'=>$duplicateCase['snapshot']->scope->lecturerIds,'ranks'=>['TS']]],['member'],array_fill_keys($duplicateCase['snapshot']->scope->lecturerIds,10),'SYNTHETIC_ALTERNATIVE');
$duplicate=$sim->simulate($duplicateCase['snapshot'],new SimulationRequest('council_structure',['registration_ids'=>[1,1]],'SYNTHETIC_DUPLICATE_REQUEST',baselineCouncil:$duplicateCase['policy'],simulatedCouncil:$alternative));
ddssCheck('relative council delta uses unique request slots',abs($duplicate['relative_delta']-(-2/3))<1e-9);
$none=$sim->simulate($s,new SimulationRequest('redistribution',['from_lecturer_id'=>201,'quotas'=>[],'eligible_ids'=>[]],'SYNTHETIC_NO_RESOURCE'));
ddssCheck('no replacement has explicit constraint violation',$none['feasible']===false && $none['constraint_violations'][0]['code']==='NO_REVIEWED_REPLACEMENT_CANDIDATE');
$engine=new CouncilOptimizer();$improved=0;
foreach(['small','medium','constrained','infeasible','truncated','large'] as $name){
 $case=ddssBenchmarkCase($name);$same=ddssBenchmarkCase($name);ddssCheck('fixture reproducible '.$name,$case['dataset_hash']===$same['dataset_hash']);
 $base=$engine->recommend($case['snapshot'],$case['policy'],$case['registration_ids']);$proposed=$engine->recommend($case['snapshot'],$case['policy'],$case['registration_ids'],true);
 ddssCheck('baseline hard constraints '.$name,ddssCheckAssignment($case,$base)===0);
 ddssCheck('proposed hard constraints '.$name,ddssCheckAssignment($case,$proposed)===0);
 ddssCheck('feasibility preserved '.$name,$base['feasible']===$proposed['feasible']);
 ddssCheck('algorithm deterministic '.$name,$proposed===$engine->recommend($case['snapshot'],$case['policy'],array_reverse($case['registration_ids']),true));
 if($base['feasible']===true){$b=$base['balance_evaluation']['proposed']['sum_squared_load'];$v=$proposed['balance_evaluation']['proposed']['sum_squared_load'];ddssCheck('objective never worsens '.$name,$v<=$b);$improved+=(int)($v<$b);}
 if($name==='small'){$oracle=ddssSmallOracle($case);ddssCheck('independent exhaustive objective lower bound',$oracle<=$proposed['balance_evaluation']['proposed']['sum_squared_load']);}
 if($name==='infeasible'){ddssCheck('known infeasible distinguished',$proposed['feasible']===false && $proposed['search_complete']);ddssCheck('capacity deficit certificate',in_array('SHARED_CAPACITY_DEFICIT',array_column($proposed['violations'],'code'),true));}
 if($name==='truncated'){ddssCheck('truncation not infeasibility',$proposed['feasible']===null && !$proposed['search_complete']);}
 $fun=$f->calculate($case['snapshot']);ddssCheck('generated ground truth counts '.$name,$fun['gates']['student_topic_matching']['completed']===$case['expected']['matching'] && $fun['gates']['proposal_submission']['completed']===$case['expected']['proposal'] && $fun['gates']['pre_defense_eligibility']['completed']===$case['expected']['defense_flag']);
 ddssCheck('generated warning oracle '.$name,count(array_filter($fun['sla_warnings'],fn($w)=>$w['code']==='OVERDUE'))===$case['expected']['overdue']);
}
ddssCheck('demonstrated strict synthetic improvement at least one case',$improved>0);
$small=ddssBenchmarkCase('small');$limited=new CouncilPolicy($small['policy']->roles,$small['policy']->forbiddenSupervisorRoles,$small['policy']->maxAdditional,'SYNTHETIC',7);
$bounded=$engine->recommend($small['snapshot'],$limited,$small['registration_ids'],true);ddssCheck('optimization budget cannot lose feasible baseline',$bounded['feasible']===true);
$conflict=$small['policy']->relationshipEvidence;$conflict[1]['status']='CONFLICT';$cp=new CouncilPolicy($small['policy']->roles,$small['policy']->forbiddenSupervisorRoles,$small['policy']->maxAdditional,'SYNTHETIC',relationshipEvidence:$conflict);
ddssCheck('confirmed relation still blocks optimized proposal',$engine->recommend($small['snapshot'],$cp,[1],true)['coi_status']==='CONFLICT');
$unknown=new CouncilPolicy($small['policy']->roles,$small['policy']->forbiddenSupervisorRoles,$small['policy']->maxAdditional,'SYNTHETIC');
ddssCheck('unknown relation not cleared by optimization',$engine->recommend($small['snapshot'],$unknown,[1],true)['coi_status']==='NOT_VERIFIABLE');
ddssThrows('invalid optimization track',fn()=>$engine->recommend($small['snapshot'],$small['policy'],[1],true,'hours'),'INVALID_INPUT');
ddssCheck('all pure operations preserve original input',serialize($s)===$before);
echo json_encode(['classification'=>'SYNTHETIC_ALGORITHM_CORRECTNESS_NOT_INSTITUTIONAL_EFFECTIVENESS','passed'=>$ddssPassed,'failed'=>0])."\n";
