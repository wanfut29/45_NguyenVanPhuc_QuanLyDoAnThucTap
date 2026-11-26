<?php
/** Bounded council-document SQL/HTTP regression; owned synthetic records only. */
declare(strict_types=1);
if (PHP_SAPI!=='cli' || getenv('DOMAIN_TEST_DB_OWNER')!=='TEST_DISPOSABLE' || getenv('DB_NAME')!=='domain_capability_fixture') exit(77);
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/fixtures/regulation_assessment_fixture.php';
use SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
$db=DatabaseConnection::getInstance();$results=[];$actors=[];$cookies=[];$registrations=[];$topics=[];$tokens=[];
require_once __DIR__.'/fixtures/assessment_http_client.php';
$council=null;$round=null;$artifacts='/tmp/council-document-audit';
function docGet(int $actor,int $reg,string $args=''):array {global $cookies;return ahRequest('lecturer/assessment_document.php?reg_id='.$reg.$args,$cookies[$actor]);}
function docAssert(bool $ok,string $group,string $id):void { ahAssert($ok,$group.':'.$id); }
function docSave(string $name,string $bytes):void {global $artifacts;if(!is_dir($artifacts))mkdir($artifacts,0700,true);file_put_contents($artifacts.'/'.$name,$bytes);chmod($artifacts.'/'.$name,0600);}
try {
 $dean=ahActor('dean');$staff=ahActor('secretary');$supervisor=ahActor('lecturer');$unassigned=ahActor('lecturer');$student=ahActor('student');$otherStudent=ahActor('student');
 $db->execute("INSERT INTO registration_rounds(semester,academic_year,start_date,end_date,status) VALUES('SYN-HK2','2025-2026',NOW()-INTERVAL 3 MONTH,NOW()-INTERVAL 2 MONTH,'closed')");$round=$db->lastInsertId();
 $repo=new \SmartThesis\Modules\Defense\Infrastructure\SqlDefenseCouncilRepository($db);
 $council=$repo->saveCouncil(new \SmartThesis\Modules\Defense\Domain\DefenseCouncil(null,'SYN Hội đồng tài liệu','standard',date('Y-m-d'),'morning','08:00-12:00','SYN Phòng bảo vệ'));
 docAssert($repo->findCouncilById($council)!==null,'HERO','Council created through repository');
 foreach ([$student,$otherStudent] as $i=>$sid) {
  $title='SYN Đề tài '.($i?'B':'A').' — Hệ thống dữ liệu tiếng Việt '.str_repeat('nghiên cứu ',12);
  $db->execute("INSERT INTO topics(lecturer_id,title,description,type,status,approval_status) VALUES(?,?, 'Synthetic non-sensitive test','thesis','open','approved')",[$supervisor,$title]);$topic=$db->lastInsertId();$topics[]=$topic;
  $db->execute("INSERT INTO registrations(student_id,topic_id,lecturer_id,status,outline_status,final_submission_status) VALUES(?,?,?,'approved','approved','approved')",[$sid,$topic,$supervisor]);$reg=$db->lastInsertId();$registrations[]=$reg;
  $db->execute("INSERT INTO defenses(council_id,registration_id,defense_date,location,status,dean_approval_status) VALUES(?,?,NOW()-INTERVAL 1 HOUR,'SYN Phòng bảo vệ','scheduled','approved')",[$council,$reg]);
  $prepared=prepareRegulationAssessmentFixture($reg,$dean,$staff,8.0);if(!$prepared->isSuccess())throw new RuntimeException($prepared->getError());
  $view=EvaluationBridge::assessmentView($reg,$dean,['dean']);
  foreach($view['assigned']as$role=>$uid)if($uid!==$supervisor&&!isset($cookies[$uid]))ahLoginExistingFixture($uid);
  $db->execute("DELETE FROM academic_assessment_records WHERE registration_id=? AND kind IN ('ASSESSOR','MINUTES','FACULTY_APPROVAL')",[$reg]);$db->execute('DELETE FROM grades WHERE registration_id=?',[$reg]);
  if($i===1)continue;
  [$s,$html]=docGet($dean,$reg);docAssert($s===200&&str_contains($html,'data-document-state="NOT_READY"')&&!str_contains($html,'Điểm công bố đã'),'HERO','CASE-DEF-01 awaiting evaluation');
  foreach([$student,$otherStudent,$unassigned]as$bad){[$s,$html]=docGet($bad,$reg);docAssert($s===403&&!str_contains($html,$title),'AUTH','GET private document denied '.$bad);[$s,$html]=docGet($bad,$reg,'&format=pdf');docAssert($s===403&&!str_starts_with($html,'%PDF-'),'AUTH','PDF private document denied '.$bad);}
  [$s,$html]=docGet($supervisor,$reg,'&format=docx');docAssert($s===400,'EXPORT','unsupported DOCX is explicit');
  [$s,$html]=docGet($supervisor,$reg,'&kind=unknown');docAssert($s===400,'AUTH','unknown document kind');
  [$s,$j]=ahPost($supervisor,$reg,'assessor',['score'=>'8','remark'=>'SYN assessor A <script>alert(1)</script><img src=x onerror=alert(1)><a href="javascript:alert(1)">x</a><broken','declaration'=>'1']);docAssert($s===200,'ACTOR','supervisor submits own sheet');
  [$s,$html]=docGet($supervisor,$reg,'&kind=ASSESSOR');docAssert($s===200&&str_contains($html,'&lt;script&gt;')&&!str_contains($html,'<script>alert(1)')&&!str_contains($html,'<img src=x'),'SECURITY','stored XSS escaped in document');
  [$s,$html]=docGet($dean,$reg);docAssert($s===200&&str_contains($html,'NOT_READY'),'HERO','CASE-DEF-02 incomplete scoring is not final');
  [$s,$j]=ahPost($staff,$reg,'finalize');docAssert($s===422,'AUTH','incomplete finalization rejected');
  foreach($view['assigned']as$role=>$uid)if($uid!==$supervisor){[$s,$j]=ahPost($uid,$reg,'assessor',['score'=>'8','remark'=>'SYN own '.$role.' A','declaration'=>'1']);docAssert($s===200,'ACTOR','member submits '.$role);}
  $secretary=$view['assigned']['secretary'];$chair=$view['assigned']['chair'];
  [$s,$j]=ahPost($chair,$reg,'assessor',['score'=>'4','remark'=>'SYN flagged difference','declaration'=>'1']);
  [$s,$j]=ahPost($secretary,$reg,'minutes',['remark'=>'SYN premature flagged conclusion','quorum_confirmed'=>'1']);docAssert($s===422,'HERO','CASE-DEF-05 flagged scores block minutes');
  [$s,$j]=ahPost($chair,$reg,'assessor',['score'=>'8','remark'=>'SYN revised own assessment','declaration'=>'1']);docAssert($s===200,'ACTOR','member submits replacement version');
  [$s,$html]=docGet($dean,$reg);docAssert($s===200&&str_contains($html,'NOT_READY'),'HERO','CASE-DEF-03 fully scored still not finalized');
  [$s,$j]=ahPost($staff,$reg,'minutes',['remark'=>'SYN unauthorized staff minutes','quorum_confirmed'=>'1']);docAssert($s===422,'AUTH','global secretary not assigned council secretary');
  $remark='SYN MINUTES A — Kết luận giữ nguyên theo phiếu. '.str_repeat('Câu hỏi: kiểm chứng dữ liệu? Trả lời: đối chiếu nguồn và giới hạn. ',60).'<script>alert(1)</script><img src=x onerror=alert(1)><a href="javascript:alert(1)">x</a><broken';
  [$s,$j]=ahPost($secretary,$reg,'minutes',['remark'=>$remark,'quorum_confirmed'=>'1']);docAssert($s===200,'ACTOR','assigned secretary records long minutes');$first=$j['data']['record']['id'];
  [$s,$html]=docGet($chair,$reg);docAssert($s===200&&str_contains($html,'SUBMITTED')&&str_contains($html,'&lt;script&gt;'),'EXPORT','submitted preview truthful and safe');docSave('submitted.html',$html);
  [$s,$j]=ahPost($supervisor,$reg,'minutes',['remark'=>'SYN forged','quorum_confirmed'=>'1']);docAssert($s===422,'AUTH','supervisor cannot write minutes');
  [$s,$j]=ahPost($chair,$reg,'approve_minutes',['record_id'=>$first,'remark'=>'SYN chair approved A']);docAssert($s===200,'ACTOR','chair approval');
  [$s,$html]=docGet($dean,$reg);docAssert($s===200&&str_contains($html,'APPROVED_NOT_FINALIZED'),'EXPORT','approved preview not falsely final');
  [$s,$j]=ahPost($dean,$reg,'faculty_approval',['decision_reference'=>'SYN-FACULTY-A','remark'=>'SYN verified actual local faculty approval fixture','faculty_approval_confirmed'=>'1']);docAssert($s===200,'ACTOR','faculty approval');
  [$s,$j]=ahPost($staff,$reg,'finalize');docAssert($s===200,'ACTOR','academic secretary publication');
  [$s,$html]=docGet($dean,$reg);docAssert($s===200&&str_contains($html,'FINALIZED_AND_LOCKED')&&str_contains($html,'Điểm công bố đã đối chiếu với grades.'),'HERO','CASE-DEF-04 finalized and locked');docSave('finalized.html',$html);
  docAssert(!str_contains($html,'SYN-HK2')&&!str_contains($html,'2025-2026')&&str_contains($html,'SYN Hội đồng tài liệu')&&str_contains($html,htmlspecialchars($title,ENT_QUOTES,'UTF-8')),'EXPORT','identity council topic mapped; unrepresentable academic period never inferred');
  foreach(['8','7.5']as$score)docAssert(str_contains($html,'>'.$score.'</td>'),'EXPORT','published grade component '.$score);
  [$s,$pdf]=docGet($dean,$reg,'&format=pdf');docAssert($s===200&&str_starts_with($pdf,'%PDF-'),'EXPORT','real PDF generated');docSave('finalized.pdf',$pdf);
  [$s,$pdf]=ahRequest('api/export_bm22.php?reg_id='.$reg,$cookies[$supervisor]);docAssert($s===200&&str_starts_with($pdf,'%PDF-'),'EXPORT','legacy BM22 URL uses persisted supervisor form');docSave('supervisor.pdf',$pdf);
  [$s,$old]=docGet($dean,$reg,'&record_id='.$first);docAssert($s===200&&str_contains($old,'HISTORICAL_RECORD')&&!str_contains($old,'Điểm công bố đã đối chiếu'),'EXPORT','old minutes version not labelled current publication');
  foreach(['assessor','minutes']as$action){[$s,$j]=ahPost($secretary,$reg,$action,['score'=>'10','remark'=>'SYN lock attack','declaration'=>'1','quorum_confirmed'=>'1']);docAssert($s===422,'AUTH','direct POST locked '.$action);}
  $db->execute('UPDATE grades SET final_score=9 WHERE registration_id=?',[$reg]);try{[$s,$html]=docGet($dean,$reg);docAssert($s===403,'SECURITY','grade snapshot mismatch stops export');}finally{$db->execute('UPDATE grades SET final_score=8 WHERE registration_id=?',[$reg]);}
  $db->execute('UPDATE grades SET tp1_score=9 WHERE registration_id=?',[$reg]);try{[$s,$html]=docGet($dean,$reg);docAssert($s===403,'SECURITY','component snapshot mismatch stops export');}finally{$db->execute('UPDATE grades SET tp1_score=8 WHERE registration_id=?',[$reg]);}
  [$s,$html]=docGet($student,$reg,'&council_id='.$council.'&student_id='.$otherStudent.'&role=dean');docAssert($s===403,'AUTH','caller council student and role cannot grant authority');
 }
 [$a,$b]=$registrations;
 // An unfinalized cached result must not become an official XLSX result.
 $db->execute('INSERT INTO grades(registration_id,supervisor_score,final_score) VALUES(?,9,9)',[$b]);
 [$s,$xlsx]=ahRequest('admin/export_results.php',$cookies[$dean]);
 docAssert($s===200&&str_starts_with($xlsx,'PK'),'EXPORT','real aggregate XLSX generated');
 $file=tempnam(sys_get_temp_dir(),'council_xlsx_');file_put_contents($file,$xlsx);
 try {
  $book=\PhpOffice\PhpSpreadsheet\IOFactory::load($file);$foundA=false;$foundB=false;
  foreach($book->getAllSheets()as$sheet)foreach($sheet->toArray()as$row){
   if(($row[1]??null)===$actors[$student]['name']){$foundA=true;docAssert(in_array('ĐẠT',$row,true)&&(float)$row[$sheet->getTitle()==='Tổng hợp Toàn khoa'?5:11]===8.0,'EXPORT','XLSX published result '.$sheet->getTitle());}
   if(($row[1]??null)===$actors[$otherStudent]['name']){$foundB=true;docAssert(in_array('Chưa chốt điểm',$row,true)&&!in_array('9.00',$row,true),'EXPORT','XLSX cached incomplete result not published '.$sheet->getTitle());}
  }
  docAssert($foundA&&$foundB,'EXPORT','XLSX both owned students represented');$book->disconnectWorksheets();
 } finally {unlink($file);}

 [$s,$html]=docGet($dean,$b);docAssert($s===200&&!str_contains($html,'SYN MINUTES A')&&!str_contains($html,'SYN assessor A')&&str_contains($html,'SYN Đề tài B'),'HERO','CASE-DEF-06 same council isolates students');
 $record=$db->fetchOne("SELECT id FROM academic_assessment_records WHERE registration_id=? AND kind='MINUTES' LIMIT 1",[$a]);
 [$s,$html]=docGet($dean,$b,'&record_id='.$record['id']);docAssert($s===403,'AUTH','cross-registration record ID rejected');
 $aSecretary=EvaluationBridge::assessmentView($a,$dean,['dean'])['assigned']['secretary'];[$s,$html]=docGet($aSecretary,$b);docAssert($s===403,'AUTH','other council-assigned student remains private');
 [$s,$body]=ahRequest('lecturer/save_grading.php',$cookies[$aSecretary],['reg_id'=>$b,'action'=>'minutes','remark'=>'SYN cross student write','quorum_confirmed'=>'1','csrf_token'=>$tokens[$aSecretary]]);docAssert($s===403,'AUTH','cross student POST with actor valid CSRF rejected');
 [$s,$body]=ahRequest('api/export_bulk.php',$cookies[$staff],['type'=>'councils','round_id'=>$round,'csrf_token'=>$tokens[$staff]]);docAssert($s===200&&str_starts_with($body,'%PDF-'),'EXPORT','unlocked BM21 generates valid PDF');
 [$s,$body]=ahRequest('admin/export_center.php',$cookies[$staff]);docAssert($s===200&&str_contains($body,'BM 1.1')&&str_contains($body,'name="type" value="councils"'),'EXPORT','BM21 export form unlocked alongside BM 1.1');
 $pages=(int)ceil((int)$db->fetchOne('SELECT COUNT(*) AS c FROM defenses WHERE deleted_at IS NULL')['c']/10);$links=[];$linked=false;for($page=1;$page<=$pages;$page++){[$s,$body]=ahRequest('admin/defense.php?page='.$page,$cookies[$staff]);preg_match_all('/assessment_document.php\?reg_id=(\d+)/',$body,$lm);$links=array_merge($links,$lm[1]);if($s===200&&str_contains($body,'assessment_document.php?reg_id='.$a))$linked=true;}if(!$linked){docSave('defense-list-failure.html',$body);docSave('defense-link-debug.json',json_encode(['expected'=>$a,'pages'=>$pages,'actual'=>$links]));}docAssert($linked,'EXPORT','defense list links actual minutes route HTTP '.$s);
 $db->execute("UPDATE defenses SET dean_approval_status='pending' WHERE registration_id=?",[$a]);try{[$s,$html]=docGet($dean,$a);docAssert($s===200&&str_contains($html,'FINALIZED_AND_LOCKED')&&str_contains($html,'>8</td>'),'EXPORT','final grade uses published snapshot after current schedule changes');}finally{$db->execute("UPDATE defenses SET dean_approval_status='approved' WHERE registration_id=?",[$a]);}
 require_once __DIR__.'/../services/DocumentGeneratorService.php';try{(new \App\Services\DocumentGeneratorService($conn))->generateCouncilMinutes($council);docAssert(false,'EXPORT','placeholder disabled');}catch(LogicException $e){docAssert(str_contains($e->getMessage(),'NOT_IMPLEMENTED'),'EXPORT','placeholder council session generator disabled');}
 docAssert((int)$db->fetchOne('SELECT COUNT(*) AS c FROM defenses WHERE council_id=?',[$council])['c']===2,'EXPORT','multi-student membership exactly two');
} catch(Throwable $e) { $results[]=['id'=>'exception','status'=>'FAIL','reason'=>$e->getMessage()]; }
finally {
 foreach($registrations as$reg){$db->execute('DELETE FROM academic_assessment_records WHERE registration_id=?',[$reg]);$db->execute('DELETE FROM research_achievements WHERE registration_id=?',[$reg]);$db->execute('DELETE FROM grades WHERE registration_id=?',[$reg]);$db->execute('DELETE FROM defense_council_members WHERE defense_id IN (SELECT id FROM defenses WHERE registration_id=?)',[$reg]);$db->execute('DELETE FROM defenses WHERE registration_id=?',[$reg]);$db->execute('DELETE FROM registrations WHERE id=?',[$reg]);}
 foreach($topics as$id)$db->execute('DELETE FROM topics WHERE id=?',[$id]);if($council)$db->execute('DELETE FROM defense_councils WHERE id=?',[$council]);if($round)$db->execute('DELETE FROM registration_rounds WHERE id=?',[$round]);
 foreach(array_keys($actors)as$id)$db->execute('DELETE FROM users WHERE id=?',[$id]);foreach($GLOBALS['regulationFixtureActors']??[]as$id)$db->execute('DELETE FROM users WHERE id=?',[$id]);foreach($cookies as$file)if(is_file($file))unlink($file);
}
$report=['passed'=>count(array_filter($results,fn($r)=>$r['status']==='PASS')),'total'=>count($results),'results'=>$results,'external_requests'=>0,'fixture'=>'OWNED_SYNTHETIC_SQL_HTTP_NOT_OPERATIONAL_DATASET_RESTORE'];echo json_encode($report,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT)."\n";exit($report['passed']===$report['total']?0:1);
