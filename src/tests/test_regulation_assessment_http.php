<?php
/** Actual local login -> own form -> persisted minutes -> approval -> publication -> student UI. */
declare(strict_types=1);
if (PHP_SAPI!=='cli' || getenv('DOMAIN_TEST_DB_OWNER')!=='TEST_DISPOSABLE' || getenv('DB_NAME')!=='domain_capability_fixture') exit(77);
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/fixtures/regulation_assessment_fixture.php';
use SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
$db=DatabaseConnection::getInstance();$results=[];$actors=[];$cookies=[];$registrations=[];$topics=[];$tokens=[];
function ahAssert(bool $ok,string $label):void{global $results;$results[]=['id'=>$label,'status'=>$ok?'PASS':'FAIL'];}
function ahRequest(string $path, string $cookie, ?array $post=null):array {
 $c=curl_init('http://127.0.0.1/'.$path);curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_TIMEOUT=>10,CURLOPT_COOKIEJAR=>$cookie,CURLOPT_COOKIEFILE=>$cookie]);
 if($post!==null)curl_setopt_array($c,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query($post)]);
 $body=curl_exec($c);$status=(int)curl_getinfo($c,CURLINFO_HTTP_CODE);curl_close($c);return [$status,is_string($body)?$body:''];
}
function ahToken(string $page):string{if(!preg_match('/name="csrf_token"[^>]*value="([^"]+)"/',$page,$m))throw new RuntimeException('No form CSRF');return html_entity_decode($m[1],ENT_QUOTES);}
function ahActor(string $role):int {
 global $db,$actors,$cookies;
 $name=($role==='student'?'test_eval_student_':'test_eval_http_').bin2hex(random_bytes(5));$password=bin2hex(random_bytes(18));
 $db->execute("INSERT INTO users(username,password,full_name,email,role,account_status) VALUES(?,?, 'SYNTHETIC HTTP assessment',?,?,'active')",[$name,password_hash($password,PASSWORD_DEFAULT),$name.'@example.test',$role]);
 $id=$db->lastInsertId();$actors[$id]=['name'=>$name,'role'=>$role,'password'=>$password];$cookies[$id]=tempnam(sys_get_temp_dir(),'assessment_http_');
 [$status,$body]=ahRequest('login.php',$cookies[$id],['username'=>$name,'password'=>$password]);ahAssert($status===302,'LOGIN '.$role);return $id;
}
function ahLoginExistingFixture(int $id):void {
 global $db,$actors,$cookies;
 $r=$db->fetchOne('SELECT username,role FROM users WHERE id=?',[$id]);$password=bin2hex(random_bytes(18));
 // Only synthetic actors created by this test/helper. No pre-existing account credentials touched.
 if(!str_starts_with($r['username'],'test_eval_assessor_'))throw new RuntimeException('Not own synthetic helper actor');
 $db->execute('UPDATE users SET password=? WHERE id=?',[password_hash($password,PASSWORD_DEFAULT),$id]);
 $actors[$id]=['name'=>$r['username'],'role'=>$r['role'],'password'=>$password];$cookies[$id]=tempnam(sys_get_temp_dir(),'assessment_http_');
 [$status,$body]=ahRequest('login.php',$cookies[$id],['username'=>$r['username'],'password'=>$password]);ahAssert($status===302,'LOGIN helper assessor');
}
function ahPost(int $actor,int $reg,string $action,array $data=[]):array {
 global $cookies,$tokens;
 [$status,$body]=ahRequest('lecturer/grading_form.php?reg_id='.$reg,$cookies[$actor]);
 if($status!==200)throw new RuntimeException('Form unavailable to authorized actor '.$actor.': '.$status);
 try {$tokens[$actor]=ahToken($body);}catch(RuntimeException $e){if(!isset($tokens[$actor]))throw $e;}
 [$status,$body]=ahRequest('lecturer/save_grading.php',$cookies[$actor],array_merge(['reg_id'=>$reg,'action'=>$action,'csrf_token'=>$tokens[$actor]],$data));
 return [$status,json_decode($body,true),$body];
}
try{
 $dean=ahActor('dean');$staff=ahActor('secretary');$supervisor=ahActor('lecturer');$unassigned=ahActor('lecturer');$student=ahActor('student');$otherStudent=ahActor('student');$itAdmin=ahActor('it_admin');
 [$status,$body]=ahRequest('admin/minutes_management.php',$cookies[$itAdmin]);ahAssert($status===403,'MANAGEMENT IT admin has no academic visibility');
 foreach(['thesis','internship']as$type){
  $db->execute("INSERT INTO topics(lecturer_id,title,description,type,status,approval_status)VALUES(?,'SYNTHETIC HTTP assessment topic','Non-sensitive test',?,'open','approved')",[$supervisor,$type]);$topic=$db->lastInsertId();$topics[]=$topic;
  $db->execute("INSERT INTO registrations(student_id,topic_id,lecturer_id,status,outline_status,final_submission_status)VALUES(?,?,?,'approved','approved','approved')",[$student,$topic,$supervisor]);$reg=$db->lastInsertId();$registrations[]=$reg;
  if($type==='thesis')$db->execute("INSERT INTO defenses(registration_id,defense_date,location,status,dean_approval_status)VALUES(?,NOW()-INTERVAL 1 HOUR,'SYNTHETIC HTTP room','scheduled','approved')",[$reg]);
  $prepared=prepareRegulationAssessmentFixture($reg,$dean,$staff,8.0);if(!$prepared->isSuccess())throw new RuntimeException($prepared->getError());
  $view=EvaluationBridge::assessmentView($reg,$dean,['dean']);
  // Reset only this synthetic test's generated draft forms, retaining seeded early component approvals.
  $db->execute("DELETE FROM academic_assessment_records WHERE registration_id=? AND kind IN ('ASSESSOR','MINUTES','FACULTY_APPROVAL')",[$reg]);$db->execute('DELETE FROM grades WHERE registration_id=?',[$reg]);
  foreach($view['assigned']as$role=>$uid)if($uid!==$supervisor&&!isset($cookies[$uid]))ahLoginExistingFixture($uid);
  if($type==='internship'){[$status,$body]=ahRequest('lecturer/council.php',$cookies[$view['assigned']['examiner']]);ahAssert($status===200&&str_contains($body,'data-internship-assessment="'.$reg.'"'),'UI internship examiner assignment reachable');[$status,$body]=ahRequest('lecturer/council.php',$cookies[$unassigned]);ahAssert($status===200&&!str_contains($body,'data-internship-assessment="'.$reg.'"'),'UI unassigned lecturer receives no internship record');}
  [$status,$body]=ahRequest('lecturer/grading_form.php?reg_id='.$reg,$cookies[$unassigned]);ahAssert($status===403,'GET unassigned denial '.$type);
  [$status,$body]=ahRequest('lecturer/grading_form.php?reg_id='.$reg,$cookies[$student]);ahAssert($status===403,'GET student cannot inspect private forms '.$type);
  [$status,$body]=ahRequest('lecturer/grading_form.php?reg_id='.$reg,$cookies[$supervisor]);$token=ahToken($body);
  [$status,$body]=ahRequest('lecturer/save_grading.php',$cookies[$supervisor],['reg_id'=>$reg,'action'=>'assessor','score'=>'8','remark'=>'test','declaration'=>'1','csrf_token'=>'invalid']);ahAssert($status===403,'POST bad CSRF '.$type);
  [$status,$body]=ahRequest('lecturer/save_grading.php',$cookies[$unassigned],['reg_id'=>$reg,'action'=>'assessor','score'=>'10','remark'=>'test','declaration'=>'1','csrf_token'=>$token]);ahAssert($status===403,'POST unassigned even caller IDs '.$type);
  [$status,$j]=ahPost($staff,$reg,'finalize');ahAssert($status===422&&$j['status']==='error','PUBLICATION missing private forms blocked '.$type);
  foreach($view['assigned']as$role=>$uid){
   [$status,$j]=ahPost($uid,$reg,'assessor',['score'=>'8','remark'=>'SYNTHETIC individual assessment <script>alert(1)</script>','declaration'=>'1','actor_id'=>$unassigned,'score_supervisor'=>'10']);ahAssert($status===200&&$j['status']==='success','POST own assessor '.$type.' '.$role);
  }
  $secretary=$type==='thesis'?$view['assigned']['secretary']:$staff;$chair=$type==='thesis'?$view['assigned']['chair']:$dean;
  [$status,$j]=ahPost($secretary,$reg,'minutes',['remark'=>'SYNTHETIC recorded evaluation proceedings and conclusions','quorum_confirmed'=>'1']);ahAssert($status===200&&$j['status']==='success','POST persisted minutes '.$type);$minutesId=$j['data']['record']['id'];
  [$status,$body]=ahRequest('lecturer/grading_form.php?reg_id='.$reg,$cookies[$chair]);ahAssert($status===200&&str_contains($body,'recorded evaluation proceedings')&&!str_contains($body,'<script>alert(1)</script>')&&str_contains($body,'&lt;script&gt;'),'GET minutes persisted and XSS escaped '.$type);
  [$status,$j]=ahPost($supervisor,$reg,'approve_minutes',['record_id'=>$minutesId,'remark'=>'unauthorized']);ahAssert($status===422&&$j['status']==='error','POST supervisor cannot approve minutes '.$type);
  [$status,$j]=ahPost($chair,$reg,'approve_minutes',['record_id'=>$minutesId,'remark'=>'SYNTHETIC approved complete recorded assessment']);ahAssert($status===200&&$j['status']==='success','POST authorized approval '.$type);
  [$status,$j]=ahPost($staff,$reg,'finalize');ahAssert($status===422&&$j['status']==='error','POST no publication from panel approval alone '.$type);
  [$status,$j]=ahPost($dean,$reg,'faculty_approval',['decision_reference'=>'SYNTHETIC-FACULTY-HTTP-APPROVAL','remark'=>'Verified supplied faculty council approval of this current result','faculty_approval_confirmed'=>'1']);ahAssert($status===200&&$j['status']==='success','POST scoped faculty approval evidence '.$type);
  [$status,$j]=ahPost($staff,$reg,'finalize');ahAssert($status===200&&$j['status']==='success','POST publication '.$type);
  [$status,$body]=ahRequest('admin/minutes_management.php',$cookies[$staff]);ahAssert($status===200&&str_contains($body,'Đã Chốt Điểm')&&!str_contains($body,'Đã Ký Số'),'MANAGEMENT published state is not a signature '.$type);
  $grade=EvaluationBridge::getFinalGrade($reg);ahAssert($grade['final_score']===8.0&&($type!=='internship'||$grade['council_score']===null),'SQL score from approved components '.$type);
  [$status,$body]=ahRequest('student/results.php',$cookies[$student]);ahAssert($status===200&&str_contains($body,'data-assessment-published="true"')&&str_contains($body,'30% TP1')&&!str_contains($body,'<script>alert(1)</script>'),'STUDENT actual published component UI '.$type);
  ahAssert(str_contains($body,'ĐÃ CHỐT ĐIỂM')&&!str_contains($body,'XEM CHỨNG NHẬN'),'STUDENT publication is not graduation '.$type);
  [$status,$body]=ahRequest('student/results.php',$cookies[$otherStudent]);ahAssert($status===302,'STUDENT another account no result '.$type);
  [$status,$j]=ahPost($supervisor,$reg,'assessor',['score'=>'10','remark'=>'forbidden','declaration'=>'1']);ahAssert($status===422&&$j['status']==='error','POST immutable after publication '.$type);
 }
}catch(Throwable $e){$results[]=['id'=>'HTTP workflow exception','status'=>'FAIL','reason'=>$e->getMessage()];}
finally{
 foreach($registrations as$reg){$db->execute('DELETE FROM audit_logs WHERE entity_id=?',[$reg]);$db->execute('DELETE FROM academic_assessment_records WHERE registration_id=?',[$reg]);$db->execute('DELETE FROM research_achievements WHERE registration_id=?',[$reg]);$db->execute('DELETE FROM grades WHERE registration_id=?',[$reg]);$db->execute('DELETE FROM defense_council_members WHERE defense_id IN (SELECT id FROM defenses WHERE registration_id=?)',[$reg]);$db->execute('DELETE FROM defenses WHERE registration_id=?',[$reg]);$db->execute('DELETE FROM registrations WHERE id=?',[$reg]);}
 foreach($topics as$id){$db->execute('DELETE FROM topic_offerings WHERE topic_id=?',[$id]);$db->execute('DELETE FROM topics WHERE id=?',[$id]);}
 foreach($GLOBALS['regulationFixtureActors']??[] as $fid)$db->execute('DELETE FROM users WHERE id=?',[$fid]);
 foreach(array_keys($actors)as$id)$db->execute('DELETE FROM users WHERE id=?',[$id]);
 foreach($cookies as$file)if(is_file($file))unlink($file);
}
$report=['passed'=>count(array_filter($results,fn($r)=>$r['status']==='PASS')),'total'=>count($results),'results'=>$results,'external_requests'=>0,'fixture'=>'TEST_DISPOSABLE'];echo json_encode($report,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT)."\n";exit($report['passed']===$report['total']?0:1);
