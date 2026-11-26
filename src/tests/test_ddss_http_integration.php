<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli' || getenv('APP_ENV')!=='test' || getenv('DB_HOST')!=='st04f-mysql' || getenv('DB_NAME')!=='st_cert_grading_20261017_defense01') { exit(78); }
require __DIR__.'/fixtures/ddss_fixture.php';
require __DIR__.'/../config/db.php';
$identity=$conn->query('SELECT DATABASE() AS db,@@hostname AS host')->fetch(PDO::FETCH_ASSOC);
if ($identity['host']!=='st04f-mysql') { throw new RuntimeException('WRONG_TEST_HOST'); }
$accounts=json_decode(file_get_contents('/task-evidence/accounts.json'),true,32,JSON_THROW_ON_ERROR);
$records=[];$cookies=[];
function httpDdss(string $path,?string $cookie=null,?array $body=null,?string $csrf=null,string $method='GET',?string $raw=null): array {
 global $records;
 $ch=curl_init('http://127.0.0.1'.$path);$headers=[];
 curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_TIMEOUT=>15]);
 if ($cookie) { curl_setopt($ch,CURLOPT_COOKIEFILE,$cookie);curl_setopt($ch,CURLOPT_COOKIEJAR,$cookie); }
 if ($method==='POST') { curl_setopt($ch,CURLOPT_POST,true);$headers[]='Content-Type: application/json';curl_setopt($ch,CURLOPT_POSTFIELDS,$raw??json_encode($body,JSON_THROW_ON_ERROR)); }
 if ($csrf!==null) { $headers[]='X-CSRF-Token: '.$csrf; }curl_setopt($ch,CURLOPT_HTTPHEADER,$headers);
 $result=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);$size=(int)curl_getinfo($ch,CURLINFO_HEADER_SIZE);curl_close($ch);
 if (!is_string($result)) { throw new RuntimeException('HTTP_TRANSPORT_FAILURE'); }
 $head=substr($result,0,$size);$payload=substr($result,$size);$json=json_decode($payload,true);
 $records[]=['path'=>$path,'method'=>$method,'status'=>$status,'code'=>$json['code']??null,'response_sha256'=>hash('sha256',$payload)];
 return [$status,$json,$head,$payload];
}
function loginDdss(string $username,string $password): string {
 global $cookies;
 $cookie=tempnam(sys_get_temp_dir(),'ddss-http-');$cookies[]=$cookie;$ch=curl_init('http://127.0.0.1/login.php');
 curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEJAR=>$cookie,CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query(['username'=>$username,'password'=>$password]),CURLOPT_FOLLOWLOCATION=>false]);curl_exec($ch);$status=curl_getinfo($ch,CURLINFO_RESPONSE_CODE);curl_close($ch);
 if ($status!==302) { throw new RuntimeException('SYNTHETIC_LOGIN_FAILED'); }return $cookie;
}
require __DIR__.'/fixtures/ddss_content_digest.php';
$registry='/task-evidence/registry.json';$original=file_get_contents($registry);
try {
 $dean=loginDdss($accounts['dean1'],$accounts['password']);$other=loginDdss($accounts['dean2'],$accounts['password']);$student=loginDdss($accounts['student'],$accounts['password']);$lecturer=loginDdss($accounts['lecturer'],$accounts['password']);
 [$code,,,$html]=httpDdss('/dean/dashboard.php',$dean);ddssCheck('Dean dashboard authenticated',$code===200);
 preg_match('/const csrfToken = "([a-f0-9]{64})"/',$html,$match);$token=$match[1]??'';ddssCheck('CSRF generated in real session',strlen($token)===64);
 $before=ddssContentDigest($conn);
 foreach (['contexts','funnel','workload','skill_gap','council','export'] as $ep) {
  [$code]=httpDdss('/api/dean/ddss_'.$ep.'.php');ddssCheck('anonymous '.$ep,$code===401);
  [$code]=httpDdss('/api/dean/ddss_'.$ep.'.php',$student);ddssCheck('student denied '.$ep,$code===403);
 }
 [$code]=httpDdss('/api/dean/ddss_funnel.php?faculty_id=1&round_id=1',$lecturer);ddssCheck('lecturer denied',$code===403);
 [$code,$contexts]=httpDdss('/api/dean/ddss_contexts.php',$dean);ddssCheck('authorized periods only',$code===200 && array_column($contexts['contexts'],'round_id')===[1,2]);
 [$code,$funnel,$head]=httpDdss('/api/dean/ddss_funnel.php?faculty_id=1&round_id=1',$dean);
 ddssCheck('funnel canonical DTO',$code===200 && $funnel['contract_version']==='1.0' && count($funnel['data']['gates'])===6);
 ddssCheck('SQL cohort matches API',$funnel['data']['gates']['student_topic_matching']['eligible']===2);
 ddssCheck('synthetic SQL source labelled',$funnel['snapshot']['data_class']==='VERIFIED_SYNTHETIC' && $funnel['policy_status']==='TEST_ONLY');
 ddssCheck('snapshot identity present',strlen($funnel['snapshot']['id'])===64);
 ddssCheck('no cached private response',str_contains(strtolower($head),'no-store'));
 [$code,$w]=httpDdss('/api/dean/ddss_workload.php?faculty_id=1&round_id=1',$dean);ddssCheck('workload canonical SQL',$code===200 && count($w['data']['lecturers'])===3 && $w['data']['aggregate']['thesis']===1);
 [$code,$skills]=httpDdss('/api/dean/ddss_skill_gap.php?faculty_id=1&round_id=1',$dean);ddssCheck('selfdeclared skills retained',$code===200 && $skills['data']['alignments'][0]['source']==='SELF_DECLARED');
 [$code,$c]=httpDdss('/api/dean/ddss_council.php?faculty_id=1&round_id=1&registration_ids[]=1',$dean);ddssCheck('real council recommendation',$code===200 && $c['data']['feasible']===true && !in_array(201,$c['data']['recommendations'][0]['assignments'],true));
 [$code]=httpDdss('/api/dean/ddss_council.php?faculty_id=1&round_id=1&registration_ids[]=4',$dean);ddssCheck('council IDOR denied',$code===403);
 [$code]=httpDdss('/api/dean/ddss_funnel.php?faculty_id=2&round_id=1',$dean);ddssCheck('cross faculty denied',$code===403);
 [$code,$foreign]=httpDdss('/api/dean/ddss_funnel.php?faculty_id=2&round_id=1',$other);ddssCheck('other faculty independently scoped',$code===200 && $foreign['data']['gates']['student_topic_matching']['eligible']===1);
 foreach (['','?faculty_id=1','?faculty_id=1%20OR%201=1&round_id=1','?faculty_id[]=1&round_id=1','?faculty_id=1&round_id=1&actor_id=2','?faculty_id=1&round_id=1&DDSS_USE_FIXTURES=1'] as $query) {
  [$code]=httpDdss('/api/dean/ddss_funnel.php'.$query,$dean);ddssCheck('invalid scope rejected '.$query,$code===422);
 }
 [$code,$round2]=httpDdss('/api/dean/ddss_funnel.php?faculty_id=1&round_id=2',$dean);ddssCheck('round isolation',$code===200 && $round2['data']['gates']['student_topic_matching']['eligible']===1 && $round2['status']==='PARTIAL');
 [$code]=httpDdss('/api/dean/ddss_skill_gap.php?faculty_id=1&round_id=2',$dean);ddssCheck('missing policy explicit',$code===503);
 $body=['faculty_id'=>1,'round_id'=>1,'scenario_type'=>'eligibility','parameters'=>['minimum_gpa'=>2.5]];
 [$code]=httpDdss('/api/dean/ddss_simulate.php',null,$body,null,'POST');ddssCheck('anonymous simulation',$code===401);
 [$code]=httpDdss('/api/dean/ddss_simulate.php',$dean,$body,null,'POST');ddssCheck('missing CSRF denied',$code===403);
 [$code]=httpDdss('/api/dean/ddss_simulate.php',$dean,$body,'forged','POST');ddssCheck('forged CSRF denied',$code===403);
 [$code]=httpDdss('/api/dean/ddss_simulate.php',$dean);ddssCheck('GET simulation forbidden',$code===405);
 [$code,$sim]=httpDdss('/api/dean/ddss_simulate.php',$dean,$body,$token,'POST');ddssCheck('authenticated real simulation',$code===200 && $sim['data']['simulated']['gpa_condition_met']===1 && $sim['official_data_modified']===false && $sim['is_simulation']===true);

 $q=['201'=>['thesis'=>0,'internship'=>2,'council'=>3],'202'=>['thesis'=>2,'internship'=>2,'council'=>3],'203'=>['thesis'=>2,'internship'=>2,'council'=>3]];
 foreach ([['quota',['quotas'=>$q]],['council_structure',['registration_ids'=>[1]]],['redistribution',['from_lecturer_id'=>201,'quotas'=>['201'=>0,'202'=>2,'203'=>2]]]] as [$kind,$params]) {
  [$sc,$sr]=httpDdss('/api/dean/ddss_simulate.php',$dean,['faculty_id'=>1,'round_id'=>1,'scenario_type'=>$kind,'parameters'=>$params],$token,'POST');ddssCheck('canonical '.$kind.' scenario',$sc===200 && isset($sr['data']['baseline'],$sr['data']['simulated'],$sr['data']['delta']));
 }
 [$code,$again]=httpDdss('/api/dean/ddss_simulate.php',$dean,$body,$token,'POST');$firstData=$sim['data'];$repeatData=$again['data'];unset($firstData['scenario_id'],$repeatData['scenario_id']);ddssCheck('deterministic outcomes across fresh snapshots',$firstData===$repeatData);
 foreach ([[],['faculty_id'=>1,'round_id'=>1,'scenario_type'=>'unknown','parameters'=>['x'=>1]],$body+['actor_id'=>2],array_replace($body,['parameters'=>['minimum_gpa'=>5]]),array_replace($body,['parameters'=>['minimum_gpa'=>'2 OR 1=1']]),array_replace($body,['parameters'=>['minimum_gpa'=>2.5,'reviewed_gpa'=>[101=>4]]])] as $bad) {
  [$code]=httpDdss('/api/dean/ddss_simulate.php',$dean,$bad,$token,'POST');ddssCheck('invalid simulation rejected',$code===422);
 }
 [$code]=httpDdss('/api/dean/ddss_simulate.php',$dean,null,$token,'POST','{invalid');ddssCheck('malformed JSON',$code===422);
 [$code]=httpDdss('/api/dean/ddss_simulate.php',$dean,null,$token,'POST',str_repeat(' ',17000));ddssCheck('oversized input',$code===413);
 [$code]=httpDdss('/api/dean/ddss_simulate.php',$dean,array_replace($body,['round_id'=>2]),$token,'POST');ddssCheck('unconfigured simulation policy',$code===503);
 [$code,$export,$head]=httpDdss('/api/dean/ddss_export.php?faculty_id=1&round_id=1',$dean);ddssCheck('accurate export provenance',$code===200 && $export['report']['blockchain']==='NOT_ASSERTED' && $export['report']['certification']==='NOT_CLAIMED' && !isset($export['data']['sla_warnings']));
 ddssCheck('safe report download',str_contains($head,'ddss-scoped-report.json'));
 [$code]=httpDdss('/api/dean/ddss_export.php?faculty_id=1&round_id=1&format=csv',$dean);ddssCheck('unsupported export rejected',$code===422);
 rename($registry,$registry.'.missing');
 try { [$code,$missing]=httpDdss('/api/dean/ddss_funnel.php?faculty_id=1&round_id=1',$dean);ddssCheck('missing registry fails closed',$code===503 && $missing['code']==='SCOPE_NOT_CONFIGURED'); }
 finally { rename($registry.'.missing',$registry); }
 $bad=json_decode($original,true);unset($bad['grants'][0]['policy']);file_put_contents($registry,json_encode($bad));
 [$code,$partial]=httpDdss('/api/dean/ddss_workload.php?faculty_id=1&round_id=1',$dean);ddssCheck('counts survive absent quota policy',$code===200 && $partial['status']==='PARTIAL' && $partial['data']['lecturers'][0]['weighted_load']===null);
 file_put_contents($registry,$original);
 // RC1.1 versioned governance through actual authenticated HTTP, not just direct Core.
 require __DIR__.'/fixtures/ddss_versioned_policy.php';
 $versioned=json_decode($original,true);$versioned['grants'][0]['policy']['academic_policy']=rc11Policy()->record;
 file_put_contents($registry,json_encode($versioned));
 [$code,$v]=httpDdss('/api/dean/ddss_workload.php?faculty_id=1&round_id=1',$dean);
 ddssCheck('HTTP versioned workload',$code===200 && $v['data']['policy_provenance']['version']==='1.0.0');
 ddssCheck('HTTP unknown employment no inferred quota',$v['data']['quota_resolutions'][201]['thesis']['quota']===null);
 foreach ([['status','MISSING','POLICY_REQUIRED'],['status','CONFLICTING','POLICY_CONFLICTING'],['effective_to','2026-01-01','POLICY_EXPIRED'],['status','PROJECT_APPROVED','INSTITUTIONAL_VERIFICATION_REQUIRED']] as [$field,$value,$reason]) {
  $versioned['grants'][0]['policy']['academic_policy']=array_replace(rc11Policy()->record,[$field=>$value]);file_put_contents($registry,json_encode($versioned));
  [$code,$denied]=httpDdss('/api/dean/ddss_workload.php?faculty_id=1&round_id=1',$dean);
  ddssCheck('HTTP gate '.$reason,$code===503 && $denied['code']===$reason);
 }
 $versioned['grants'][0]['policy']['academic_policy']=json_decode(file_get_contents('/var/www/docs/ddss/policies/policy_v1.1.0_official.json'),true);file_put_contents($registry,json_encode($versioned));
 [$code,$actualPolicy]=httpDdss('/api/dean/ddss_workload.php?faculty_id=1&round_id=1',$dean);
 ddssCheck('actual reconciled historical official record stays quarantined',$code===503 && $actualPolicy['code']==='POLICY_CONFLICTING');
 $versioned['grants'][0]['policy']['academic_policy']=rc11Policy(['status'=>'PROJECT_APPROVED','source_state'=>'DRAFT_CONFIRMED','approval_scope'=>'SIMULATION_ONLY'])->record;
 file_put_contents($registry,json_encode($versioned));[$code,$hypothesis]=httpDdss('/api/dean/ddss_simulate.php',$dean,$body,$token,'POST');
 ddssCheck('HTTP project approval hypothetical only',$code===200 && $hypothesis['data']['authority']==='HYPOTHETICAL_ONLY' && $hypothesis['official_data_modified']===false);
 ddssCheck('HTTP missing eligibility evidence not promoted',$hypothesis['data']['necessary_conditions'][101]['official_eligible']===null);
 file_put_contents($registry,$original);
 ddssCheck('all authoritative contents unchanged',hash_equals($before,ddssContentDigest($conn)));
 file_put_contents('/task-evidence/http-evidence.json',json_encode(['classification'=>'REAL_HTTP_SYNTHETIC_MYSQL','passed'=>$ddssPassed,'records'=>$records,'before_digest'=>$before,'after_digest'=>ddssContentDigest($conn)],JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));
} finally { if (file_exists($registry.'.missing')) { rename($registry.'.missing',$registry); }file_put_contents($registry,$original);foreach($cookies as $cookie){unlink($cookie);} }
echo json_encode(['classification'=>'HTTP_SQL_BACKED_SYNTHETIC','passed'=>$ddssPassed,'failed'=>0],JSON_THROW_ON_ERROR)."\n";
