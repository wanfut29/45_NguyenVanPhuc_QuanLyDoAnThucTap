<?php
declare(strict_types=1);
if(getenv('APP_ENV')!=='test'){exit(78);}
require __DIR__.'/fixtures/ddss_fixture.php';require __DIR__.'/fixtures/ddss_benchmark_fixture.php';require __DIR__.'/fixtures/ddss_versioned_policy.php';require __DIR__.'/../config/db.php';require __DIR__.'/fixtures/ddss_content_digest.php';
use SmartThesis\Modules\Ddss\Domain\{CouncilPolicy,WorkloadPolicy,WarningPolicy,SimulationRequest};
use SmartThesis\Modules\Ddss\Infrastructure\{JsonScopeProvider,SqlSnapshotRepository};
use SmartThesis\Modules\Ddss\Application\{DdssService,ExecuteVersionedPolicy};
$case=ddssBenchmarkCase('small');$p=rc11Policy()->record;
$p['parameters']['council']=['thesis_roles'=>['chair','reviewer','secretary'],'thesis_member_count'=>3,'secretary_faculty_membership_required'=>true,'supervisor_excluded_from_all_roles'=>true,'internship_board_required'=>false];
$roles=$case['policy']->roles;foreach($roles as &$role){$role['source_reference']='SYNTHETIC_ROLE_REVIEW';}unset($role);
$config=['academic_policy'=>$p,'council'=>['roles'=>$roles,'max_additional'=>$case['policy']->maxAdditional],
 'faculty_membership'=>array_fill_keys($case['snapshot']->scope->lecturerIds,['verified'=>true,'faculty_id'=>1,'source_reference'=>'SYNTHETIC_MEMBERSHIP']),
 'relationship_evidence'=>$case['policy']->relationshipEvidence];
$app=new ExecuteVersionedPolicy();$base=$app->execute($case['snapshot'],'council',$config,['registration_ids'=>$case['registration_ids']]);$config['optimize_council_balance']=true;
$opt=$app->execute($case['snapshot'],'council',$config,['registration_ids'=>$case['registration_ids']]);
ddssCheck('Application opts into existing optimizer',$opt->data['balance_evaluation']['enabled']===true && $base->data['balance_evaluation']['enabled']===false);
ddssCheck('Application optimized objective improves',$opt->data['balance_evaluation']['proposed']['sum_squared_load']<$base->data['balance_evaluation']['proposed']['sum_squared_load']);
ddssCheck('Application keeps contract and advisory invariant',$opt->jsonSerialize()['contract_version']==='1.0' && $opt->jsonSerialize()['advisory_only']);
$accounts=json_decode(file_get_contents('/task-evidence/accounts.json'),true);$cookie=tempnam(sys_get_temp_dir(),'academic-http-');
function academicHttp(string $path,string $cookie,?array $body=null,?string $csrf=null): array{
 $ch=curl_init('http://127.0.0.1'.$path);curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEFILE=>$cookie,CURLOPT_COOKIEJAR=>$cookie,CURLOPT_TIMEOUT=>20]);
 if($body!==null){curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($body),CURLOPT_HTTPHEADER=>['Content-Type: application/json','X-CSRF-Token: '.$csrf]]);}
 $raw=curl_exec($ch);$code=curl_getinfo($ch,CURLINFO_RESPONSE_CODE);curl_close($ch);return [$code,json_decode((string)$raw,true),$raw];
}
try{
 $ch=curl_init('http://127.0.0.1/login.php');curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query(['username'=>$accounts['dean1'],'password'=>$accounts['password']]),CURLOPT_COOKIEJAR=>$cookie]);curl_exec($ch);$code=curl_getinfo($ch,CURLINFO_RESPONSE_CODE);curl_close($ch);unset($ch);ddssCheck('actual synthetic login',$code===302);
 $before=ddssContentDigest($conn);[$code,,$html]=academicHttp('/dean/dashboard.php',$cookie);preg_match('/const csrfToken = "([a-f0-9]{64})"/',$html,$match);$csrf=$match[1]??'';ddssCheck('actual CSRF for comparison',strlen($csrf)===64);
 $provider=new JsonScopeProvider(getenv('DDSS_REGISTRY_PATH'),__DIR__.'/..');$policy=$provider->configuration(1,1,1);$service=new DdssService(new SqlSnapshotRepository($conn,$provider));
 [$code,$f]=academicHttp('/api/dean/ddss_funnel.php?faculty_id=1&round_id=1',$cookie);
 $direct=$service->funnel(1,1,1,new DateTimeImmutable('now'),new WarningPolicy($policy['warning_days'],$policy['source_ref']));
 ddssCheck('Core and real HTTP all funnel data agree',$code===200 && $f['data']===json_decode(json_encode($direct->data,JSON_THROW_ON_ERROR),true));
 ddssCheck('HTTP observed stages expose unknown duration',$f['data']['stage_evidence']['topic_approval']['duration_seconds']===null);
 $w=new WorkloadPolicy($policy['workload']['quotas'],$policy['workload']['weights'],$policy['source_ref']);
 [$code,$httpWork]=academicHttp('/api/dean/ddss_workload.php?faculty_id=1&round_id=1',$cookie);$direct=$service->workload(1,1,1,new DateTimeImmutable('now'),$w);
 ddssCheck('Core and real HTTP workload data agree',$code===200 && $httpWork['data']===json_decode(json_encode($direct->data,JSON_THROW_ON_ERROR),true));
 $makeCouncil=fn(array $d):CouncilPolicy=>new CouncilPolicy($d['roles'],$d['forbidden_supervisor_roles'],$d['max_additional'],$policy['source_ref']);
 $request=new SimulationRequest('eligibility',['minimum_gpa'=>2.5],'HYPOTHETICAL: '.$policy['source_ref'],$w,$makeCouncil($policy['council']),isset($policy['council_alternative'])?$makeCouncil($policy['council_alternative']):null,$policy['reviewed_gpa']);
 [$code,$httpSim]=academicHttp('/api/dean/ddss_simulate.php',$cookie,['faculty_id'=>1,'round_id'=>1,'scenario_type'=>'eligibility','parameters'=>['minimum_gpa'=>2.5]],$csrf);
 $direct=$service->simulate(1,1,1,new DateTimeImmutable('now'),$request);$logical=json_decode(json_encode($direct->data,JSON_THROW_ON_ERROR),true);$httpLogical=$httpSim['data'];unset($logical['scenario_id'],$httpLogical['scenario_id']);
 ddssCheck('Core and real HTTP simulation logical data agree',$code===200 && $logical===$httpLogical);
 ddssCheck('HTTP simulation explicit parameters and algorithm',$httpSim['data']['parameters']===['minimum_gpa'=>2.5] && $httpSim['data']['algorithm_version']==='1.1.0');
 ddssCheck('HTTP retains identity at envelope',strlen($httpSim['snapshot']['id'])===64 && $httpSim['is_simulation']===true && $httpSim['official_data_modified']===false);
 ddssCheck('DDSS calls preserve all canonical table contents after login',$before===ddssContentDigest($conn));
}finally{unlink($cookie);}
echo json_encode(['classification'=>'ACADEMIC_APPLICATION_REAL_HTTP_SYNTHETIC_MYSQL','passed'=>$ddssPassed,'failed'=>0])."\n";
