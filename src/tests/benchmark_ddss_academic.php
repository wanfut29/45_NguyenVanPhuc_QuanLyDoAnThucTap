<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli' || getenv('APP_ENV')!=='test'){fwrite(STDERR,"TEST_ENV_REQUIRED\n");exit(78);}
require __DIR__.'/fixtures/ddss_fixture.php';require __DIR__.'/fixtures/ddss_benchmark_fixture.php';
use SmartThesis\Modules\Ddss\Domain\{CouncilOptimizer,CouncilPolicy,FunnelCalculator,WorkloadCalculator,WorkloadPolicy,ReviewedSkillMap,SkillGapCalculator,WhatIfSimulator,SimulationRequest,Input};
$path=$argv[1]??null;if(!$path){throw new RuntimeException('OUTPUT_PATH_REQUIRED');}
function quantile(array $values,float $p): float{sort($values,SORT_NUMERIC);$at=(count($values)-1)*$p;$lo=(int)floor($at);$hi=(int)ceil($at);return $values[$lo]+($values[$hi]-$values[$lo])*($at-$lo);}
function independentLoads(array $case,array $result,string $track): array{
 $counts=array_fill_keys(array_column($case['snapshot']->rows['lecturers'],'id'),0);$seen=[];
 if($track==='council'){foreach($case['snapshot']->rows['councils'] as $m){$key=$m['id'].':'.$m['lecturer_id'];if(!isset($seen[$key])){$counts[$m['lecturer_id']]++;$seen[$key]=true;}}}
 else{foreach($case['snapshot']->rows['registrations'] as $r){if(!in_array($r['id'],$case['registration_ids'],true) && in_array($r['status'],['approved','in_progress'],true))$counts[$r['lecturer_id']]++;}}
 foreach($result['recommendations'] as $rec){foreach($rec['assignments'] as $lid){$counts[$lid]++;}}return $counts;
}
function independentStats(array $values): array{$n=count($values);$mean=$n?array_sum($values)/$n:0;$variance=0;$objective=0;foreach($values as $v){$variance+=($v-$mean)**2;$objective+=$v*$v;}return ['variance'=>$n?$variance/$n:null,'objective'=>$objective,'maximum'=>$n?max($values):null];}
$engine=new CouncilOptimizer();$records=[];$hashes=[];$repetitions=7;$seeds=[1729,1730,1731];
foreach(['small','medium','constrained','infeasible','truncated','large'] as $name){foreach($seeds as $seed){
 $case=ddssBenchmarkCase($name,$seed);$s=$case['snapshot'];$before=serialize($s);$hashes[$name.':'.$seed]=$case['dataset_hash'];
 if(ddssBenchmarkCase($name,$seed)['dataset_hash']!==$case['dataset_hash'])throw new RuntimeException('DATASET_NONDETERMINISTIC');
 $f=(new FunnelCalculator())->calculate($s);$e=$case['expected'];
 $rq1=$f['gates']['student_topic_matching']['completed']===$e['matching'] && $f['gates']['proposal_submission']['completed']===$e['proposal'] && $f['gates']['pre_defense_eligibility']['completed']===$e['defense_flag'] && $f['gates']['enterprise_internship']['completed']===$e['internship_completed'] && count(array_filter($f['sla_warnings'],fn($w)=>$w['code']==='OVERDUE'))===$e['overdue'];
 if(!$rq1)throw new RuntimeException('GROUND_TRUTH_MISMATCH');
 $stageTimes=[];$skillTimes=[];$quotas=[];$requirements=[];
 foreach($s->rows['lecturers'] as $l){$quotas[$l['id']]=['thesis'=>100,'internship'=>100,'council'=>100];}
 foreach($s->rows['topics'] as $t){$requirements[$t['id']]=$t['id']%2?['php','sql']:['sql'];}
 $workPolicy=new WorkloadPolicy($quotas,['thesis'=>0.5,'internship'=>0.3,'council'=>0.2],'SYNTHETIC_TIMING_SCENARIO_NOT_REGULATION');
 $work=(new WorkloadCalculator())->calculate($s,$workPolicy);
 foreach($work['lecturers'] as $load){if($load['thesis']+$load['internship']!==($e['supervision_by_lecturer'][$load['lecturer_id']]??0))throw new RuntimeException('WORKLOAD_GROUND_TRUTH_MISMATCH');}
 if($work['aggregate']['council']!==count($s->rows['councils']))throw new RuntimeException('COUNCIL_COUNT_GROUND_TRUTH_MISMATCH');
 $map=new ReviewedSkillMap(1,1,['php'=>'php','sql'=>'sql'],$requirements,['sql'],'SYNTHETIC_TAXONOMY');
 $scenario=new SimulationRequest('eligibility',['minimum_gpa'=>2.5],'SYNTHETIC_REPEAT',reviewedGpa:array_fill_keys(array_column($s->rows['registrations'],'student_id'),3.0));
 $simulator=new WhatIfSimulator();if($simulator->simulate($s,$scenario)!==$simulator->simulate($s,$scenario))throw new RuntimeException('SCENARIO_NONDETERMINISTIC');
 for($i=0;$i<$repetitions;$i++){$t=hrtime(true);(new FunnelCalculator())->calculate($s);(new WorkloadCalculator())->calculate($s,$workPolicy);$stageTimes[]=(hrtime(true)-$t)/1e6;$t=hrtime(true);(new SkillGapCalculator())->calculate($s,$map);$skillTimes[]=(hrtime(true)-$t)/1e6;}
 foreach(['council','supervision'] as $track){
  $policy=$case['policy'];
  if($track==='supervision'){
   $eligible=array_values(array_diff(array_column($s->rows['lecturers'],'id'),[201]));$baseCounts=array_fill_keys(array_column($s->rows['lecturers'],'id'),0);
   foreach($s->rows['registrations'] as $r){if(!in_array($r['id'],$case['registration_ids'],true))$baseCounts[$r['lecturer_id']]++;}
   $capacity=[];foreach($eligible as $lid){$capacity[$lid]=$name==='infeasible'?0:(int)ceil(count($case['registration_ids'])/count($eligible))+1;}
   $policy=new CouncilPolicy(['replacement'=>['eligible_ids'=>$eligible,'ranks'=>['TS']]],[], $capacity,'SYNTHETIC_SUPERVISION_REALLOCATION',$name==='truncated'?1:10000,$case['policy']->relationshipEvidence);
  }
  $testCase=array_replace($case,['policy'=>$policy]);
  $methods=[];
  foreach(['feasible_baseline'=>false,'balanced_recommendation'=>true] as $method=>$optimize){
   // One untimed warm-up per method, then paired repetitions on identical immutable input.
   $engine->recommend($s,$policy,$case['registration_ids'],$optimize,$track);$times=[];$logical=null;$result=[];
   for($i=0;$i<$repetitions;$i++){$t=hrtime(true);$result=$engine->recommend($s,$policy,$case['registration_ids'],$optimize,$track);$times[]=(hrtime(true)-$t)/1e6;$hash=Input::hash($result);if($logical!==null && $logical!==$hash)throw new RuntimeException('ALGORITHM_NONDETERMINISTIC');$logical=$hash;}
   $violations=ddssCheckAssignment($testCase,$result);if($violations)throw new RuntimeException('HARD_CONSTRAINT_VIOLATION');
   $stats=$result['feasible']===true?independentStats(independentLoads($case,$result,$track)):null;
   if($stats && $stats['objective']!==$result['balance_evaluation']['proposed']['sum_squared_load'])throw new RuntimeException('OBJECTIVE_MISMATCH');
   if($stats && abs($stats['variance']-$result['balance_evaluation']['proposed']['population_variance'])>1e-8)throw new RuntimeException('VARIANCE_MISMATCH');
   $overload=null;
   if($result['feasible']===true){$used=[];foreach($result['recommendations'] as $rec){foreach($rec['assignments'] as $lid){$used[$lid]=($used[$lid]??0)+1;}}$overload=0;foreach($used as $lid=>$n){$overload=max($overload,$n-($policy->maxAdditional[$lid]??0));}}
   $methods[$method]=['feasible'=>$result['feasible'],'unassigned_proposal_requests'=>count($case['registration_ids'])-count($result['recommendations']),
    'hard_constraint_violations'=>$violations,'max_additional_capacity_excess'=>$overload,'objective'=>$stats['objective']??null,'variance'=>$stats['variance']??null,'maximum_final_count'=>$stats['maximum']??null,
    'timing_ms'=>['samples'=>$times,'median'=>quantile($times,0.5),'q1'=>quantile($times,0.25),'q3'=>quantile($times,0.75)],
    'searched_nodes'=>$result['searched_nodes']??0,'balance_evaluation'=>$result['balance_evaluation']??null,'logical_result_hash'=>$logical];
  }
  $baseline=$methods['feasible_baseline'];$proposed=$methods['balanced_recommendation'];
  if($baseline['feasible']!==$proposed['feasible'] || ($baseline['objective']!==null && $proposed['objective']>$baseline['objective']))throw new RuntimeException('OBJECTIVE_REGRESSION');
  $oracle=$track==='council'?ddssSmallOracle($case):null;
  $existing=independentLoads($case,['recommendations'=>[]],$track);
  if($track==='supervision'){foreach($s->rows['registrations'] as $reg){if(in_array($reg['id'],$case['registration_ids'],true))$existing[$reg['lecturer_id']]++;}}
  $records[]=['case'=>$name,'seed'=>$seed,'track'=>$track,'dataset_hash'=>$case['dataset_hash'],'registrations'=>count($s->rows['registrations']),'target_registrations'=>count($case['registration_ids']),'candidates'=>count($s->rows['lecturers']),
    'current_observed_distribution'=>independentStats($existing),'methods'=>$methods,'oracle_objective'=>$oracle,'oracle_gap'=>$oracle!==null && $proposed['objective']!==null?$proposed['objective']-$oracle:null,
    'rq1_ground_truth_passed'=>$rq1,'scenario_repeat_passed'=>true,'calculator_timing_ms'=>['funnel_and_workload'=>['median'=>quantile($stageTimes,0.5),'q1'=>quantile($stageTimes,0.25),'q3'=>quantile($stageTimes,0.75)],'skill_gap'=>['median'=>quantile($skillTimes,0.5),'q1'=>quantile($skillTimes,0.25),'q3'=>quantile($skillTimes,0.75)]]];
 }
 if(serialize($s)!==$before)throw new RuntimeException('SNAPSHOT_MUTATED');
}}
$scaling=[];
foreach([200,1000,5000] as $size){
 $case=ddssBenchmarkCase('large',1729,$size);$s=$case['snapshot'];$requirements=[];$quotas=[];
 foreach($s->rows['topics'] as $t){$requirements[$t['id']]=['php','sql'];}
 foreach($s->rows['lecturers'] as $l){$quotas[$l['id']]=['thesis'=>1000,'internship'=>1000,'council'=>1000];}
 $map=new ReviewedSkillMap(1,1,['php'=>'php','sql'=>'sql'],$requirements,['sql'],'SYNTHETIC_SCALING');$wp=new WorkloadPolicy($quotas,['thesis'=>0.5,'internship'=>0.3,'council'=>0.2],'SYNTHETIC_SCALING');
 $times=['funnel'=>[],'workload'=>[],'skill_gap'=>[]];
 for($i=0;$i<$repetitions;$i++){
  $t=hrtime(true);$f=(new FunnelCalculator())->calculate($s);$times['funnel'][]=(hrtime(true)-$t)/1e6;
  $t=hrtime(true);$w=(new WorkloadCalculator())->calculate($s,$wp);$times['workload'][]=(hrtime(true)-$t)/1e6;
  $t=hrtime(true);$g=(new SkillGapCalculator())->calculate($s,$map);$times['skill_gap'][]=(hrtime(true)-$t)/1e6;
 }
 if($f['gates']['student_topic_matching']['completed']!==$size || $w['aggregate']['thesis']+$w['aggregate']['internship']!==$size || count($g['alignments'])!==$size)throw new RuntimeException('SCALE_GROUND_TRUTH_MISMATCH');
 $summary=[];foreach($times as $name=>$values){$summary[$name]=['samples'=>$values,'median'=>quantile($values,0.5),'q1'=>quantile($values,0.25),'q3'=>quantile($values,0.75)];}
 $scaling[]=['registrations'=>$size,'dataset_hash'=>$case['dataset_hash'],'timing_ms'=>$summary,'ground_truth_passed'=>true];
}
$report=['classification'=>'MEASURED_ON_SYNTHETIC_IN_MEMORY_DATA_NOT_REAL_POPULATION_EFFECTIVENESS','generator_version'=>'ddss-benchmark-v1','seeds'=>$seeds,'repetitions'=>$repetitions,'clock'=>'hrtime_monotonic_ns','as_of'=>'2026-10-30T12:00:00+07:00','environment'=>['php'=>PHP_VERSION,'os'=>PHP_OS_FAMILY,'architecture'=>php_uname('m'),'cpu'=>trim((string)preg_replace('/.*model name\s*:\s*([^\n]+).*/s','$1',(string)file_get_contents('/proc/cpuinfo'))),'memory_limit'=>ini_get('memory_limit'),'peak_php_bytes'=>memory_get_peak_usage(true)],'calculator_scaling'=>$scaling,'fixture_hashes'=>$hashes,'records'=>$records];
file_put_contents($path,json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)."\n");echo json_encode(['cases'=>count($hashes),'paired_comparisons'=>count($records),'repetitions'=>$repetitions,'output'=>$path])."\n";
