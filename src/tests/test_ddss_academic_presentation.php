<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
if(getenv('APP_ENV')!=='test'){exit(78);}
require __DIR__.'/fixtures/ddss_fixture.php';require __DIR__.'/../config/db.php';require __DIR__.'/fixtures/ddss_content_digest.php';
use SmartThesis\Modules\Ddss\Infrastructure\{JsonScopeProvider,SqlSnapshotRepository};
use SmartThesis\Modules\Ddss\Application\ExecuteVersionedPolicy;
function presentationProfile(string $name):void{$cmd=escapeshellarg(PHP_BINARY).' '.escapeshellarg(__DIR__.'/ddss_academic_demo.php').' '.escapeshellarg($name);exec($cmd,$out,$status);if($status!==0)throw new RuntimeException('SYNTHETIC_PROFILE_FAILED');}
function presentationHttp(string $path,string $cookie,?array $body=null,?string $csrf=null):array{
 $ch=curl_init('http://127.0.0.1'.$path);curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEFILE=>$cookie,CURLOPT_COOKIEJAR=>$cookie,CURLOPT_TIMEOUT=>15]);
 if($body!==null)curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($body),CURLOPT_HTTPHEADER=>['Content-Type: application/json','X-CSRF-Token: '.$csrf]]);
 $raw=curl_exec($ch);$status=curl_getinfo($ch,CURLINFO_RESPONSE_CODE);curl_close($ch);return [$status,json_decode((string)$raw,true),$raw];
}
$cookie=tempnam(sys_get_temp_dir(),'presentation-http-');$accounts=json_decode(file_get_contents('/task-evidence/accounts.json'),true);
try{
 presentationProfile('balanced');$ch=curl_init('http://127.0.0.1/login.php');curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query(['username'=>$accounts['dean1'],'password'=>$accounts['password']]),CURLOPT_COOKIEJAR=>$cookie]);curl_exec($ch);$status=curl_getinfo($ch,CURLINFO_RESPONSE_CODE);curl_close($ch);unset($ch);ddssCheck('real synthetic Dean login',$status===302);
 foreach(['/tests/ddss_academic_demo.php','/tests/build_ddss_academic_artifact.php'] as $entry){[$code]=presentationHttp($entry,$cookie);ddssCheck('CLI fixture tooling forbidden over HTTP: '.$entry,$code===403);}
 $registryHash=hash_file('sha256',getenv('DDSS_REGISTRY_PATH'));$disabled=[];exec('APP_ENV=production '.escapeshellarg(PHP_BINARY).' '.escapeshellarg(__DIR__.'/ddss_academic_demo.php').' balanced',$disabled,$disabledCode);ddssCheck('production CLI cannot activate synthetic profile',$disabledCode===78&&hash_file('sha256',getenv('DDSS_REGISTRY_PATH'))===$registryHash);
 $before=ddssContentDigest($conn);[$status,,$html]=presentationHttp('/dean/dashboard.php',$cookie);preg_match('/const csrfToken = "([a-f0-9]{64})"/',$html,$m);$csrf=$m[1]??'';ddssCheck('real CSRF obtained',strlen($csrf)===64);
 $provider=new JsonScopeProvider(getenv('DDSS_REGISTRY_PATH'),__DIR__.'/..');$snapshot=(new SqlSnapshotRepository($conn,$provider))->read(1,1,1,new DateTimeImmutable('now'));$configuration=$provider->configuration(1,1,1);$app=new ExecuteVersionedPolicy();
 foreach(['funnel','workload','skill_gap','council'] as $kind){$q=$kind==='council'?'&registration_ids[]=1':'';$request=$kind==='council'?['registration_ids'=>[1]]:[];[$code,$http]=presentationHttp('/api/dean/ddss_'.$kind.'.php?faculty_id=1&round_id=1'.$q,$cookie);$direct=json_decode(json_encode($app->execute($snapshot,$kind,$configuration,$request)->data,JSON_THROW_ON_ERROR),true);ddssCheck('versioned Core and HTTP agree: '.$kind,$code===200&&$http['data']===$direct);}
 [$code,$r]=presentationHttp('/api/dean/ddss_council.php?faculty_id=1&round_id=1&registration_ids[]=2',$cookie);ddssCheck('actual internship track delegates applicability',$code===503&&$r['code']==='COUNCIL_NOT_APPLICABLE');
 [$code,$r]=presentationHttp('/api/dean/ddss_council.php?faculty_id=1&round_id=1&registration_ids[]=1&registration_ids[]=2',$cookie);ddssCheck('mixed actual tracks require separate policy',$code===503&&$r['code']==='POLICY_REQUIRED');
 [$code,$r]=presentationHttp('/api/dean/ddss_council.php?faculty_id=1&round_id=1&registration_ids[]=4',$cookie);ddssCheck('foreign registration denied without data',$code===403&&$r['code']==='ACCESS_DENIED'&&!isset($r['data']));
 foreach(['optimize_council_balance=true','search_limit=1','actor_id=2'] as $extra){[$code,$r]=presentationHttp('/api/dean/ddss_council.php?faculty_id=1&round_id=1&registration_ids[]=1&'.$extra,$cookie);ddssCheck('client extra key refused: '.$extra,$code===422&&$r['code']==='INVALID_INPUT');}
 [$code,$r]=presentationHttp('/api/dean/ddss_simulate.php',$cookie,['faculty_id'=>1,'round_id'=>1,'scenario_type'=>'council_structure','parameters'=>['registration_ids'=>[]]],$csrf);ddssCheck('empty council simulation rejected',$code===422&&$r['code']==='INVALID_INPUT');
 [$code,$r]=presentationHttp('/api/dean/ddss_simulate.php',$cookie,['faculty_id'=>1,'round_id'=>1,'scenario_type'=>'council_structure','parameters'=>['registration_ids'=>[2]]],$csrf);ddssCheck('internship simulation cannot invent board',$code===503&&$r['code']==='COUNCIL_NOT_APPLICABLE');
 $path=getenv('DDSS_REGISTRY_PATH');$raw=json_decode(file_get_contents($path),true);$raw['grants'][0]['policy']['council']['track']='internship';file_put_contents($path,json_encode($raw));[$code,$r]=presentationHttp('/api/dean/ddss_council.php?faculty_id=1&round_id=1&registration_ids[]=1',$cookie);ddssCheck('explicit policy track conflict fails closed',$code===503&&$r['code']==='POLICY_REQUIRED');
 foreach(['infeasible'=>['feasible',false],'unknown_coi'=>['coi_status','NOT_VERIFIABLE'],'conflict_coi'=>['coi_status','CONFLICT']] as $profile=>[$field,$expected]){presentationProfile($profile);[$code,$r]=presentationHttp('/api/dean/ddss_council.php?faculty_id=1&round_id=1&registration_ids[]=1',$cookie);ddssCheck('canonical state for '.$profile,$code===200&&$r['data'][$field]===$expected);}
 foreach(['missing_policy'=>'POLICY_REQUIRED','expired_policy'=>'POLICY_EXPIRED','conflicting_policy'=>'POLICY_CONFLICTING'] as $profile=>$expected){presentationProfile($profile);[$code,$r]=presentationHttp('/api/dean/ddss_workload.php?faculty_id=1&round_id=1',$cookie);ddssCheck('policy state '.$profile,$code===503&&$r['code']===$expected&&!isset($r['data']));}
 ddssCheck('all DDSS and profile reads preserve academic tables after setup/login',$before===ddssContentDigest($conn));
}finally{presentationProfile('baseline');@unlink($cookie);}
echo json_encode(['classification'=>'ACADEMIC_PRESENTATION_REAL_HTTP_SYNTHETIC','passed'=>$ddssPassed,'failed'=>0])."\n";
