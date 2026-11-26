<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli' || getenv('APP_ENV')!=='test' || getenv('AI_SEC_DB_OWNER')!=='TEST_DISPOSABLE'
    || getenv('DB_NAME')!=='ai_up_sec01_fixture' || getenv('DB_HOST')!=='localhost') { exit(77); }
require __DIR__.'/../includes/auth.php';
if ($conn->query('SELECT DATABASE()')->fetchColumn()!=='ai_up_sec01_fixture') { exit(77); }
$results=[];
function checkFlow(bool $value): void { if (!$value) { throw new RuntimeException('assertion'); } }
function flowCase(string $id,callable $f): void {global $results;try{$f();$results[]=['id'=>$id,'status'=>'PASS'];}catch(Throwable $e){$results[]=['id'=>$id,'status'=>'FAIL','error'=>$e->getMessage()];}}
function flowCookie(): string {
    $sid=bin2hex(random_bytes(16));$data=['user_id'=>9101,'role'=>'student','username'=>'flow_fixture_student',
        'full_name'=>'SYNTHETIC_STUDENT_PRIVATE','account_status_checked'=>time(),'_csrf'=>['csrf_token'=>str_repeat('d',64)],'csrf_token'=>str_repeat('d',64)];
    $raw='';foreach($data as $k=>$v){$raw.=$k.'|'.serialize($v);}checkFlow(file_put_contents(session_save_path().'/sess_'.$sid,$raw)!==false);chmod(session_save_path().'/sess_'.$sid,0666);return 'PHPSESSID='.$sid;
}
function flowHttp(string $path,?array $data=null,bool $validCsrf=true): array {
    $c=curl_init('http://127.0.0.1'.$path);$options=[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>10,
        CURLOPT_HTTPHEADER=>['Cookie: '.flowCookie(),'X-Requested-With: XMLHttpRequest','Content-Type: application/json','X-CSRF-Token: '.str_repeat($validCsrf ? 'd' : 'x',64)],CURLOPT_FOLLOWLOCATION=>false];
    if($data!==null){$options[CURLOPT_POST]=true;$options[CURLOPT_POSTFIELDS]=json_encode($data);}curl_setopt_array($c,$options);$body=curl_exec($c);$status=curl_getinfo($c,CURLINFO_HTTP_CODE);checkFlow($body!==false);curl_close($c);return [$status,$body];
}
function suggest(string $mode='HYBRID'): array {[$status,$body]=flowHttp('/api/ai_suggest.php',['text'=>'PHP','mode'=>$mode,'student_id'=>9102,'enterprise_id'=>2702,'role'=>'admin']);checkFlow($status===200);$r=json_decode($body,true,512,JSON_THROW_ON_ERROR);checkFlow($r['status']==='success');return $r;}
$conn->exec("INSERT INTO users (id,username,password,full_name,email,role,skills,gpa,conduct_points,credits_accumulated,total_credits_required,thesis_eligible,is_active,account_status) VALUES (9101,'flow_fixture_student','synthetic','SYNTHETIC_STUDENT_PRIVATE','flow9101@example.invalid','student','PHP',3.8,95,140,140,1,1,'active'),(9102,'flow_fixture_other','synthetic','OTHER_STUDENT_PRIVATE','flow9102@example.invalid','student','Java',2.5,90,140,140,1,1,'active'),(9201,'flow_fixture_lecturer','synthetic','SYNTHETIC_LECTURER','flow9201@example.invalid','lecturer','',0,0,0,140,0,1,'active')");
$conn->exec("INSERT INTO topics (id,lecturer_id,title,description,type,status,approval_status,max_slots,description_vector) VALUES (9301,9201,'Databases','SQL storage','thesis','open','approved',3,'[1,0]'),(9302,9201,'PHP systems','PHP architecture','thesis','open','approved',3,'[1,0]'),(9303,9201,'PRIVATE_PENDING_SENTINEL','PRIVATE_PENDING_TEXT','thesis','open','pending',3,NULL),(9304,9201,'PRIVATE_DELETED_SENTINEL','PRIVATE_DELETED_TEXT','thesis','open','approved',3,NULL)");
$conn->exec("UPDATE topics SET deleted_at=NOW(),is_deleted=1 WHERE id=9304");
$before=$conn->query('SELECT id,lecturer_id,status,approval_status FROM topics WHERE id BETWEEN 9301 AND 9304 ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
$registrations=(int)$conn->query('SELECT COUNT(*) FROM registrations WHERE student_id IN (9101,9102)')->fetchColumn();
try {
    flowCase('R01_PRODUCT_ROUTE_AI03',function(){ $r=suggest();checkFlow(count($r['data'])===2 && $r['provenance']['actual_mode']==='HYBRID');foreach($r['data'] as $i)checkFlow(isset($i['recommendation_score'],$i['signals']['hybrid_score'])); });
    flowCase('R02_AUTHORIZED_ONLY',function(){ $r=suggest();checkFlow(array_diff(array_column($r['data'],'topic_id'),[9301,9302])===[]);$trace=file_get_contents('/tmp/ai-product-port.log');foreach(['PRIVATE_PENDING','PRIVATE_DELETED','OTHER_STUDENT_PRIVATE','SYNTHETIC_STUDENT_PRIVATE','flow9101@example.invalid'] as $s)checkFlow(!str_contains($trace,$s)); });
    flowCase('R03_NO_FAKE_CLAMP',function(){ $r=suggest('LEXICAL');foreach($r['data'] as $i)checkFlow($i['score']>=0 && $i['score']<=1);checkFlow($r['data'][0]['score']<0.85); });
    flowCase('R04_NO_ID_SCORE',function(){ $a=suggest();$b=suggest();checkFlow(array_column($a['data'],'score')===array_column($b['data'],'score'));foreach($a['data'] as $i)checkFlow(abs($i['score']-(.5*$i['signals']['retrieval_score']+.35*$i['signals']['skill_match_score']+.15*$i['signals']['expertise_match_score']))<.0002); });
    flowCase('R05_GPA_NOT_SEMANTIC',function()use($conn){ $a=suggest();$conn->exec('UPDATE users SET gpa=1.0 WHERE id=9101');try{$b=suggest();checkFlow(array_column($a['data'],'score')===array_column($b['data'],'score'));}finally{$conn->exec('UPDATE users SET gpa=3.8 WHERE id=9101');} });
    flowCase('R06_SELF_DECLARED',function(){foreach(suggest()['data'] as $i)checkFlow($i['skill_provenance']==='SELF_DECLARED' && $i['signals']['skill_provenance']==='SELF_DECLARED');});
    flowCase('R07_EXPLANATION_DETERMINISTIC',function(){ $a=suggest();$b=suggest();checkFlow(array_column($a['data'],'explanations')===array_column($b['data'],'explanations'));foreach($a['data'] as $i)checkFlow(str_contains($i['reason'],'kỹ năng') && isset($i['signals']['semantic_similarity'])); });
    flowCase('R08_NO_APPROVAL_SIDE_EFFECT',function()use($conn,$before){suggest();checkFlow($before===$conn->query('SELECT id,lecturer_id,status,approval_status FROM topics WHERE id BETWEEN 9301 AND 9304 ORDER BY id')->fetchAll(PDO::FETCH_ASSOC));});
    flowCase('R09_NO_ASSIGNMENT_SIDE_EFFECT',function()use($conn,$registrations){suggest();checkFlow((int)$conn->query('SELECT COUNT(*) FROM registrations WHERE student_id IN (9101,9102)')->fetchColumn()===$registrations);});
    flowCase('R10_PROVIDER_FAILURE',function(){file_put_contents('/tmp/ai-product-force-failure','synthetic');try{$r=suggest();checkFlow($r['provenance']['actual_mode']==='LEXICAL' && $r['provenance']['requested_mode']==='HYBRID' && $r['provenance']['fallback_reason']==='GEMINI_UNAVAILABLE');[$s,$body]=flowHttp('/api/ai_suggest.php',['text'=>'PHP','mode'=>'SEMANTIC']);checkFlow($s===503 && json_decode($body,true)['status']==='unavailable');}finally{unlink('/tmp/ai-product-force-failure');}});
    flowCase('R11_CSRF_DENIED',function(){[$s,$body]=flowHttp('/api/ai_suggest.php',['text'=>'PHP','mode'=>'HYBRID'],false);checkFlow($s===403);});
    flowCase('R12_NO_PROFILE_IN_DEFAULT_QUERY',function(){[$s,$body]=flowHttp('/api/ai_suggest.php',['text'=>'','mode'=>'HYBRID']);checkFlow($s===200);$rows=explode("\n",trim(file_get_contents('/tmp/ai-product-port.log')));$last=json_decode(end($rows),true);checkFlow($last['test_requests'][0][1]['content']['parts'][0]['text']==='task: search result | query: Academic thesis topic');});
    flowCase('E05_EXISTING_RECOMMENDATIONS_UI',function(){[$s,$body]=flowHttp('/student/recommendations.php');checkFlow($s===200 && str_contains($body,'Điểm liên quan'));file_put_contents('/tmp/ai-product-rendered-recommendations.html',$body);});
    flowCase('E01_EXISTING_UI_SEARCH',function(){ [$s,$body]=flowHttp('/student/topics.php?q=PHP&mode=HYBRID');checkFlow($s===200 && str_contains($body,'PHP systems'));checkFlow(!str_contains($body,'PRIVATE_PENDING_SENTINEL') && !str_contains($body,'PRIVATE_DELETED_SENTINEL'));file_put_contents('/tmp/ai-product-rendered-topics.html',$body); });
    flowCase('E02_EXISTING_UI_RECOMMENDATION',function(){ [$s,$body]=flowHttp('/student/topics.php?source=ai&q=PHP&mode=HYBRID');checkFlow($s===200 && str_contains($body,'Điểm liên quan') && str_contains($body,'Databases')); });
    flowCase('E03_AJAX_NEW_PATH',function(){ [$s,$body]=flowHttp('/ajax/get_ai_suggestions.php?q=PHP&student_id=9102');$r=json_decode($body,true);checkFlow($s===200 && $r['source']==='AI03_PRODUCT' && count($r['data'])===2); });
    flowCase('E04_NO_ALTERNATE_PROVIDER',function(){ $trace=file_get_contents('/tmp/ai-product-port.log');$calls=0;foreach(explode("\n",trim($trace)) as $line){$r=json_decode($line,true);checkFlow($r['external_requests']===0);foreach($r['test_requests'] as $q){checkFlow($q[0]==='https://generativelanguage.googleapis.com/v1beta/models/gemini-embedding-2:embedContent');checkFlow($q[1]['model']==='models/gemini-embedding-2');checkFlow(!isset($q[1]['taskType']));$calls++;}}checkFlow($calls>0); });
} finally {
    $conn->exec('DELETE FROM topics WHERE id BETWEEN 9301 AND 9304');$conn->exec('DELETE FROM users WHERE id IN (9101,9102,9201)');
}
$passed=count(array_filter($results,fn($r)=>$r['status']==='PASS'));echo json_encode(['evidence'=>'HTTP_SQL_SYNTHETIC_TEST_DOUBLE','passed'=>$passed,'total'=>count($results),'external_requests'=>0,'results'=>$results],JSON_PRETTY_PRINT)."\n";exit($passed===count($results)?0:1);
