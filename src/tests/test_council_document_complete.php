<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('DOMAIN_TEST_DB_OWNER')!=='TEST_DISPOSABLE'||getenv('DB_NAME')!=='domain_capability_fixture')exit(77);
require __DIR__.'/../config/db.php';require __DIR__.'/fixtures/regulation_assessment_fixture.php';require __DIR__.'/fixtures/assessment_http_client.php';
use SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge;
use SmartThesis\Modules\Evaluation\Domain\RegulationAssessmentPolicy;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
$db=DatabaseConnection::getInstance();$results=[];$actors=[];$cookies=[];$tokens=[];$regs=[];$topics=[];$rounds=[];$council=null;$artifacts='/tmp/council-complete-02';
function t(bool $ok,string $id):void{ahAssert($ok,$id);}
function getDoc(int $actor,int $reg,string $extra=''):array{global $cookies;return ahRequest('lecturer/assessment_document.php?reg_id='.$reg.$extra,$cookies[$actor]);}
try{
 $dean=ahActor('dean');$staff=ahActor('secretary');$sup=ahActor('lecturer');$bad=ahActor('lecturer');$studentA=ahActor('student');$studentB=ahActor('student');
 foreach(['SYN-CD02-HK1','SYN-CD02-HK2']as$semester){$db->execute("INSERT INTO registration_rounds(semester,academic_year,start_date,end_date,status) VALUES(?,'SYN-2026-2027','2026-09-01','2026-12-31','closed')",[$semester]);$rounds[]=$db->lastInsertId();}
 $db->execute("INSERT INTO defense_councils(council_name,program_type,defense_date,session,time_slot,room,status) VALUES('SYN-CD02 Hội đồng','standard','2026-10-07','morning','08:00-12:00','SYN-CD02 Phòng','scheduled')");$council=$db->lastInsertId();
 foreach([$studentA,$studentB]as$i=>$sid){
  $db->execute("INSERT INTO topics(lecturer_id,title,description,type,status,approval_status) VALUES(?,?, 'SYN deterministic academic topic','thesis','open','approved')",[$sup,'SYN-CD02 '.($i?'B':'A').' — Đề tài tiếng Việt '.str_repeat('nghiên cứu dữ liệu ',8)]);$topics[]=$topic=$db->lastInsertId();
  $db->execute("INSERT INTO registrations(student_id,topic_id,lecturer_id,status,outline_status,final_submission_status) VALUES(?,?,?,'approved','approved','approved')",[$sid,$topic,$sup]);$regs[]=$reg=$db->lastInsertId();
  $db->execute("INSERT INTO defenses(council_id,registration_id,defense_date,location,status,dean_approval_status) VALUES(?,?,'2026-10-07 08:00:00','SYN-CD02 Phòng','scheduled','approved')",[$council,$reg]);
  $prepared=prepareRegulationAssessmentFixture($reg,$dean,$staff,8.0);if(!$prepared->isSuccess())throw new RuntimeException($prepared->getError());
  $db->execute("UPDATE defenses SET defense_date='2026-10-07 08:00:00' WHERE registration_id=?",[$reg]);
  $db->execute("UPDATE academic_assessment_records SET approved_at='2026-10-01 01:00:00' WHERE registration_id=? AND kind IN ('TP1','TP2') AND state='APPROVED'",[$reg]);
  $view=EvaluationBridge::assessmentView($reg,$dean,['dean']);foreach($view['assigned']as$role=>$uid)if($uid!==$sup&&!isset($cookies[$uid]))ahLoginExistingFixture($uid);
  $db->execute("DELETE FROM academic_assessment_records WHERE registration_id=? AND kind IN ('ASSESSOR','MINUTES','FACULTY_APPROVAL')",[$reg]);$db->execute('DELETE FROM grades WHERE registration_id=?',[$reg]);
  [$s,$j]=ahPost($sup,$reg,'bind_period',['round_id'=>$rounds[0],'remark'=>'SYN unauthorized period']);t($s===422,'PERIOD:lecturer cannot establish authority');
  [$s,$j]=ahPost($dean,$reg,'bind_period',['round_id'=>$rounds[0],'remark'=>'SYN-CD02 authorized period source']);t($s===200,'PERIOD:authoritative FK binding '.$i);
  [$s,$j]=ahPost($dean,$reg,'bind_period',['round_id'=>$rounds[1],'remark'=>'SYN cross-period']);t($s===422,'PERIOD:cross-period binding rejected '.$i);
  try{$db->execute('UPDATE defenses SET round_id=? WHERE registration_id=?',[$rounds[1],$reg]);t(false,'PERIOD:FK rejects schedule from another period '.$i);}catch(PDOException $error){t($error->getCode()==='23000','PERIOD:FK rejects schedule from another period '.$i);}
  $before=(int)$db->fetchOne('SELECT COUNT(*) AS c FROM topic_offerings WHERE topic_id=?',[$topic])['c'];t($before===1,'PERIOD:rejected binding rolled back offering '.$i);
  if($i===1){[$s,$j]=ahPost($staff,$regs[0],'finalize');t($s===422,'PERIOD:publication waits for last student minutes');}
  $secretary=$view['assigned']['secretary'];$chair=$view['assigned']['chair'];
  [$s,$j]=ahPost($secretary,$reg,'save_minutes_draft',['expected_draft_id'=>0,'remark'=>'SYN-CD02 draft '.$i.' <script>alert(1)</script>']);t($s===200,'DRAFT:before complete scoring '.$i);$draft=$j['data']['record']['id'];
  [$s,$j]=ahPost($secretary,$reg,'save_minutes_draft',['expected_draft_id'=>0,'remark'=>'SYN stale']);t($s===422,'DRAFT:stale concurrent revision rejected '.$i);
  [$s,$j]=ahPost($sup,$reg,'save_minutes_draft',['expected_draft_id'=>$draft,'remark'=>'SYN wrong role']);t($s===422,'AUTH:supervisor cannot autosave minutes '.$i);
  [$s,$html]=ahRequest('lecturer/grading_form.php?reg_id='.$reg,$cookies[$secretary]);if(!is_dir($artifacts))mkdir($artifacts,0700,true);file_put_contents($artifacts.'/draft-editor.html',$html);t($s===200&&str_contains($html,'&lt;script&gt;')&&!str_contains($html,'<script>alert(1)'),'XSS:draft edit escaped '.$i);
  if(isset($bm25Probe))$draft=$bm25Probe('DRAFT',$reg,$view,$draft);
  [$s,$j]=ahPost($staff,$reg,'finalize');t($s===422,'HERO:DEF02 missing evaluator never finalized '.$i);
  foreach($view['assigned']as$role=>$uid){[$s,$j]=ahPost($uid,$reg,'assessor',['score'=>8,'remark'=>'SYN-CD02 own '.$role.' '.$i,'declaration'=>'1','form_fields'=>['appearance'=>'SYN appearance <svg onload=alert(1)>','drawings'=>'Không áp dụng','achieved'=>'SYN objective '.$i.' '.str_repeat('Diễn giải phương pháp và kết quả tiếng Việt. ',70),'limitations'=>'SYN limitations','conclusion'=>'SYN reasoned conclusion','question1'=>'SYN question one','question2'=>'SYN question two','question3'=>'SYN question three']]);t($s===200,'ACTOR:evaluate '.$role.' '.$i);}
  [$s,$j]=ahPost($secretary,$reg,'minutes',['remark'=>'SYN stale draft','quorum_confirmed'=>'1','expected_draft_id'=>0]);t($s===422,'DRAFT:stale submit rejected '.$i);
  [$s,$j]=ahPost($secretary,$reg,'minutes',['remark'=>'SYN-CD02 Conclusion '.($i?'B':'A').' '.str_repeat('Tiếng Việt — kiểm chứng dữ liệu. ',80), 'quorum_confirmed'=>'1','expected_draft_id'=>$draft]);t($s===200,'ACTOR:submit minutes '.$i);$mid=$j['data']['record']['id'];
  if(isset($bm25Probe))$bm25Probe('MINUTES',$reg,$view,$mid);
  [$s,$j]=ahPost($chair,$reg,'approve_minutes',['record_id'=>$mid,'remark'=>'SYN-CD02 actual chair approval']);t($s===200,'ACTOR:chair approves '.$i);
  [$s,$j]=ahPost($dean,$reg,'faculty_approval',['decision_reference'=>'SYN-CD02-FACULTY-'.$i,'faculty_approval_confirmed'=>'1','remark'=>'SYN-CD02 confirmed existing faculty basis']);t($s===200,'ACTOR:faculty basis '.$i);
 }
 [$a,$b]=$regs;
 foreach($regs as$i=>$reg){[$s,$j]=ahPost($staff,$reg,'finalize');t($s===200,'HERO:DEF04 finalized after entire period reviewed '.$i);if(isset($bm25Probe))$bm25Probe('FINALIZED',$reg,EvaluationBridge::assessmentView($reg,$dean,['dean']),0);}
 [$s,$html]=getDoc($dean,$a);t($s===200&&str_contains($html,'SYN-CD02-HK1')&&str_contains($html,'SYN-2026-2027')&&str_contains($html,'FINALIZED_AND_LOCKED'),'PERIOD:HTML mapped authority');
 t(!str_contains($html,'Conclusion B'),'AUTH:multi-student document isolation');
 $old=$db->fetchOne('SELECT full_name FROM users WHERE id=?',[$studentA])['full_name'];$db->execute("UPDATE users SET full_name='SYN ALTERED PROFILE SHOULD NOT CHANGE HISTORY' WHERE id=?",[$studentA]);
 [$s,$html]=getDoc($dean,$a);t($s===200&&str_contains($html,htmlspecialchars($old,ENT_QUOTES,'UTF-8'))&&!str_contains($html,'SYN ALTERED PROFILE'),'SNAPSHOT:profile edit cannot alter finalized document');
 $db->execute('UPDATE users SET full_name=? WHERE id=?',[$old,$studentA]);
 foreach($regs as$i=>$reg){[$s,$pdf]=getDoc($dean,$reg,'&format=pdf');t($s===200&&str_starts_with($pdf,'%PDF-'),'EXPORT:real frozen PDF '.$i);if(!is_dir($artifacts))mkdir($artifacts,0700,true);file_put_contents($artifacts.'/final-'.$i.'.pdf',$pdf);}
 foreach(['supervisor'=>'BM22','examiner'=>'BM23A','chair'=>'BM24']as$role=>$form){
  $assigned=EvaluationBridge::assessmentView($a,$dean,['dean'])['assigned'];$row=$db->fetchOne("SELECT id FROM academic_assessment_records WHERE registration_id=? AND actor_id=? AND kind='ASSESSOR' ORDER BY id DESC LIMIT 1",[$a,$assigned[$role]]);
  [$s,$html]=getDoc($dean,$a,'&kind=ASSESSOR&record_id='.$row['id'].'&form='.$form);t($s===200&&str_contains($html,'SYN-CD02-HK1')&&!str_contains($html,'<svg onload'),'FORM:source HTML safe '.$form);
  [$s,$pdf]=getDoc($dean,$a,'&kind=ASSESSOR&record_id='.$row['id'].'&form='.$form.'&format=pdf');t($s===200&&str_starts_with($pdf,'%PDF-'),'EXPORT:source PDF '.$form);file_put_contents($artifacts.'/'.$form.'.pdf',$pdf);
  [$s,$html]=getDoc($studentA,$a,'&kind=ASSESSOR&record_id='.$row['id'].'&form='.$form);t($s===403,'AUTH:source form private '.$form);
 }
 [$s,$html]=getDoc($dean,$a,'&kind=ASSESSOR&form=BM25');t($s===403,'FORM:BM25 cannot be used as an assessor sheet');
 $view=EvaluationBridge::assessmentView($a,$dean,['dean']);$secretary=$view['assigned']['secretary'];$chair=$view['assigned']['chair'];
 [$s,$j]=ahPost($secretary,$a,'save_minutes_draft',['expected_draft_id'=>0,'remark'=>'SYN locked autosave']);t($s===422,'LOCK:autosave after finalization denied');
 [$s,$j]=ahPost($sup,$a,'request_unlock',['remark'=>'']);t($s===422,'UNLOCK:empty reason denied');
 [$s,$j]=ahPost($sup,$a,'request_unlock',['remark'=>'SYN-CD02 documented input correction']);t($s===200,'HERO:DEF09 owned lecturer unlock request');$request=$j['data']['record']['id'];
 [$s,$j]=ahPost($staff,$a,'approve_unlock',['record_id'=>$request,'remark'=>'SYN wrong role']);t($s===422,'UNLOCK:staff cannot approve');
 [$s,$j]=ahPost($dean,$b,'approve_unlock',['record_id'=>$request,'remark'=>'SYN cross document']);t($s===422,'UNLOCK:cross-result request rejected');
 [$s,$html]=ahRequest('admin/unlock_requests.php',$cookies[$dean]);t($s===200&&str_contains($html,'SYN-CD02 documented input correction'),'UNLOCK:actual pending queue wired');
 [$s,$j]=ahPost($dean,$a,'approve_unlock',['record_id'=>$request,'remark'=>'SYN-CD02 Dean correction authority']);t($s===200,'UNLOCK:approved audited reopening');
 [$s,$j]=ahPost($staff,$a,'finalize');t($s===422,'UNLOCK:old approval cannot refinalize');
 [$s,$j]=ahPost($sup,$a,'assessor',['score'=>9,'remark'=>'SYN-CD02 corrected own score','declaration'=>'1']);t($s===200,'UNLOCK:authorized edit after approval');
 $draft=$db->fetchOne("SELECT MAX(id) AS id FROM academic_assessment_records WHERE registration_id=? AND kind='MINUTES_DRAFT'",[$a])['id'];
 [$s,$j]=ahPost($secretary,$a,'minutes',['expected_draft_id'=>$draft,'remark'=>'SYN-CD02 revised conclusion A','quorum_confirmed'=>'1']);t($s===200,'UNLOCK:new minutes revision');$mid=$j['data']['record']['id'];
 [$s,$j]=ahPost($chair,$a,'approve_minutes',['record_id'=>$mid,'remark'=>'SYN-CD02 revised chair approval']);t($s===200,'UNLOCK:new chair approval');
 [$s,$j]=ahPost($dean,$a,'faculty_approval',['decision_reference'=>'SYN-CD02-FACULTY-REV2','faculty_approval_confirmed'=>'1','remark'=>'SYN-CD02 renewed faculty basis']);t($s===200,'UNLOCK:renewed faculty basis');
 [$s,$j]=ahPost($staff,$a,'finalize');t($s===200,'UNLOCK:refinalized after audit sequence');
 $audits=$db->fetchAll("SELECT action,user_id,new_value FROM audit_logs WHERE entity_type='academic_assessment' AND entity_id=? ORDER BY id",[$a]);
 t(count($audits)===4&&array_column($audits,'action')===['finalize_assessment','request_unlock','approve_unlock','refinalize_assessment'],'UNLOCK:full durable audit sequence');
 t((int)$audits[1]['user_id']===$sup&&(int)$audits[2]['user_id']===$dean&&str_contains($audits[2]['new_value'],'SYN-CD02 Dean correction authority'),'UNLOCK:actual identity reason and previous result captured');
 $record=$db->fetchOne("SELECT content FROM academic_assessment_records WHERE registration_id=? AND kind='FINAL_RESULT' ORDER BY id DESC LIMIT 1",[$a]);$content=json_decode($record['content'],true);t($content['document_snapshot']['template']['version']===2&&strlen($content['document_snapshot']['template']['definition_sha256'])===64,'TEMPLATE:instance pinned to version and definition');
 $score=RegulationAssessmentPolicy::calculate(false,8,7.5,['supervisor'=>9,'chair'=>8,'secretary'=>8,'examiner'=>8]);t((float)$content['summary']['score']['final']===$score['final'],'FORMULA:route result equals single Article9 domain');
 t(RegulationAssessmentPolicy::finalScore(8,7.5,8,2)===6.0,'FORMULA:penalty before one-decimal rounding');
 foreach([NAN,INF,-1,11]as$invalid){try{RegulationAssessmentPolicy::score($invalid);t(false,'FORMULA:invalid score rejected');}catch(DomainException $e){t(true,'FORMULA:invalid score rejected');}}
}catch(Throwable $e){$results[]=['id'=>'exception','status'=>'FAIL','reason'=>$e->getMessage()];}
finally{
 foreach($regs as$reg){$db->execute("DELETE FROM audit_logs WHERE entity_id=? AND entity_type IN ('academic_assessment','registration')",[$reg]);$db->execute('DELETE FROM academic_assessment_records WHERE registration_id=?',[$reg]);$db->execute('DELETE FROM research_achievements WHERE registration_id=?',[$reg]);$db->execute('DELETE FROM grades WHERE registration_id=?',[$reg]);$db->execute('DELETE FROM defense_council_members WHERE defense_id IN(SELECT id FROM defenses WHERE registration_id=?)',[$reg]);$db->execute('DELETE FROM defenses WHERE registration_id=?',[$reg]);$db->execute('DELETE FROM registrations WHERE id=?',[$reg]);}
 foreach($topics as$id){$db->execute('DELETE FROM topic_offerings WHERE topic_id=?',[$id]);$db->execute('DELETE FROM topics WHERE id=?',[$id]);}if($council)$db->execute('DELETE FROM defense_councils WHERE id=?',[$council]);foreach($rounds as$id)$db->execute('DELETE FROM registration_rounds WHERE id=?',[$id]);
 foreach(array_keys($actors)as$id)$db->execute('DELETE FROM users WHERE id=?',[$id]);foreach($GLOBALS['regulationFixtureActors']??[]as$id)$db->execute('DELETE FROM users WHERE id=?',[$id]);foreach($cookies as$file)if(is_file($file))unlink($file);
}
$report=['passed'=>count(array_filter($results,fn($r)=>$r['status']==='PASS')),'total'=>count($results),'results'=>$results,'external_requests'=>0,'fixture'=>'OWNED_SYNTHETIC_NOT_OPERATIONAL_RESTORE'];echo json_encode($report,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT)."\n";exit($report['passed']===$report['total']?0:1);
