<?php
/** Local synthetic SQL integration. Time is controlled only by a test repository decorator. */
declare(strict_types=1);
if (PHP_SAPI!=='cli' || getenv('APP_ENV')!=='test' || !in_array(getenv('DB_NAME'), ['domain_capability_fixture', 'st_cert_faculty_twin_demo_20261102'], true)) exit(77);
require_once __DIR__.'/../config/db.php';
use SmartThesis\Modules\Evaluation\Application\AcademicAssessmentWorkflow;
use SmartThesis\Modules\Evaluation\Domain\AcademicAssessmentRepositoryInterface;
use SmartThesis\Modules\Evaluation\Domain\GradeRecord;
use SmartThesis\Modules\Evaluation\Domain\RegulationAssessmentPolicy as Policy;
use SmartThesis\Modules\Evaluation\Infrastructure\SqlAcademicAssessmentRepository;
use SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
if (!in_array($conn->query('SELECT DATABASE()')->fetchColumn(), ['domain_capability_fixture', 'st_cert_faculty_twin_demo_20261102'], true)) exit(77);
final class AssessmentTestClock implements AcademicAssessmentRepositoryInterface {
 public int $offset=0;
 public function __construct(private AcademicAssessmentRepositoryInterface $inner){}
 public function transaction(callable $f):mixed{return $this->inner->transaction($f);}
 public function registration(int $id,bool $lock=false):?array{return $this->inner->registration($id,$lock);}
 public function activeRole(int $id):?string{return $this->inner->activeRole($id);}
 public function council(int $id):array{return $this->inner->council($id);}
 public function records(int $id):array{return $this->inner->records($id);}
 public function assignedInternships(int $actor):array{return $this->inner->assignedInternships($actor);}
 public function achievements(int $id,int $s):array{return $this->inner->achievements($id,$s);}
 public function append(int $r,int $a,string $k,?string $role,array $body,?int $approver=null):array{return $this->inner->append($r,$a,$k,$role,$body,$approver);}
 public function now():int{return $this->inner->now()+$this->offset;}
 public function saveGrade(GradeRecord $g):void{$this->inner->saveGrade($g);}
 public function grade(int $r):?GradeRecord{return $this->inner->grade($r);}
}
$results=[];
function raAssert(bool $ok,string $message='assertion failed'):void {if(!$ok)throw new RuntimeException($message);}
function raTest(string $id,callable $f):void {global $results;try{$f();$results[]=['id'=>$id,'status'=>'PASS'];}catch(Throwable $e){$results[]=['id'=>$id,'status'=>'FAIL','reason'=>$e->getMessage()];}}
function raDeny(callable $f):void {try{$f();}catch(DomainException $e){return;}throw new RuntimeException('expected denial');}
// Only this test's reserved synthetic records in the pinned disposable database.
$cleanupRegulation = static function () use ($conn): void {
    foreach ([
        'DELETE FROM audit_logs WHERE entity_id IN (981011,981012,981013) OR user_id BETWEEN 981001 AND 981010',
        'DELETE FROM notifications WHERE user_id BETWEEN 981001 AND 981010',
        'DELETE FROM academic_assessment_records WHERE registration_id IN (981011,981012,981013)',
        'DELETE FROM grades WHERE registration_id IN (981011,981012,981013)',
        'DELETE FROM defense_council_members WHERE defense_id=981031',
        'DELETE FROM defenses WHERE id=981031',
        'DELETE FROM research_achievements WHERE id IN (981041,981042,981043)',
        'DELETE FROM registrations WHERE id IN (981011,981012,981013)',
        'DELETE FROM topic_offerings WHERE topic_id IN (981021,981022)',
        'DELETE FROM topics WHERE id IN (981021,981022)',
        'DELETE FROM users WHERE id BETWEEN 981001 AND 981010',
    ] as $sql) {
        try { $conn->exec($sql); } catch (\Throwable) {}
    }
};
$cleanupRegulation();
register_shutdown_function($cleanupRegulation);
$roles=[1=>'dean',2=>'secretary',3=>'lecturer',4=>'lecturer',5=>'lecturer',6=>'lecturer',7=>'student',8=>'student',9=>'lecturer',10=>'admin'];
$stmt=$conn->prepare("INSERT INTO users(id,username,password,full_name,email,role,is_active,account_status) VALUES(?,?,?,?,?,?,1,'active')");
foreach($roles as $n=>$role)$stmt->execute([981000+$n,'ASSESSMENT_SYN_'.$n,password_hash('DISPOSABLE_TEST_ONLY',PASSWORD_DEFAULT),'SYNTHETIC assessment '.$n,'assessment'.$n.'@example.test',$role]);
$conn->exec("INSERT INTO topics(id,lecturer_id,title,description,type,status,approval_status) VALUES (981021,981003,'SYNTHETIC regulation thesis','Non-sensitive fixture','thesis','open','approved'),(981022,981003,'SYNTHETIC regulation internship','Non-sensitive fixture','internship','open','approved')");
$conn->exec("INSERT INTO registrations(id,student_id,topic_id,lecturer_id,status,outline_status,final_submission_status) VALUES(981011,981007,981021,981003,'approved','approved','approved'),(981012,981008,981022,981003,'approved','approved','approved')");
$conn->exec("INSERT INTO defenses(id,registration_id,defense_date,location,status,dean_approval_status) VALUES(981031,981011,UTC_TIMESTAMP()+INTERVAL 7 HOUR+INTERVAL 4 DAY,'SYNTHETIC TEST ROOM','scheduled','approved')");
$conn->exec("INSERT INTO defense_council_members(defense_id,lecturer_id,council_role) VALUES(981031,981004,'Chủ tịch'),(981031,981005,'Thư ký'),(981031,981006,'Phản biện')");
$conn->exec("INSERT INTO research_achievements(id,student_id,registration_id,type_id,title,evidence_url,status) VALUES(981041,981007,981011,1,'SYNTHETIC tier10','/synthetic/tier10.pdf','approved'),(981042,981007,981011,2,'SYNTHETIC tier7.5','/synthetic/tier75.pdf','approved'),(981043,981008,981012,1,'SYNTHETIC foreign proof','/synthetic/foreign.pdf','approved')");
$clock=new AssessmentTestClock(new SqlAcademicAssessmentRepository(DatabaseConnection::getInstance()));
$flow=new AcademicAssessmentWorkflow($clock);
$call=fn(int $reg,int $actor,string $action,array $data=[],$claim=null)=>$flow->execute($reg,$actor,$claim??[$roles[$actor-981000]],$action,$data);
$ok=function($result):void{raAssert($result->isSuccess(),$result->getError()??'failure');};
raTest('FORMULA thesis includes actual supervisor zero',function(){ $s=Policy::calculate(false,8,10,['supervisor'=>0,'chair'=>7,'secretary'=>8,'examiner'=>9]);raAssert($s['tp3']===6.0&&$s['tp4']===null&&$s['final']===7.0&&$s['council']===8.0&&!$s['discrepancy']);});
raTest('FORMULA internship has no council',function(){ $s=Policy::calculate(true,8,0,['supervisor'=>8,'examiner'=>6]);raAssert($s['tp4']===7.0&&$s['tp3']===null&&$s['council']===null&&$s['final']===6.6);});
raTest('FORMULA all zero legitimate',fn()=>raAssert(Policy::calculate(true,0,0,['supervisor'=>0,'examiner'=>0])['final']===0.0));
foreach([null,'',NAN,INF,-1,10.01] as $i=>$value)raTest('SCORE invalid '.$i,fn()=>raDeny(fn()=>Policy::score($value)));
raTest('FORMULA missing assessor denied',fn()=>raDeny(fn()=>Policy::calculate(false,8,0,['supervisor'=>8])));
raTest('ACL student cannot see assessor records',fn()=>raDeny(fn()=>$flow->view(981011,981007,['student'])));
raTest('ACL unassigned lecturer denied',fn()=>raAssert($call(981011,981009,'assessor',['score'=>9,'remark'=>'test','declaration'=>true])->isFailure()));
raTest('ACL caller role cannot override identity',fn()=>raAssert($call(981011,981007,'propose_tp1',['score'=>8,'remark'=>'test'],['lecturer'])->isFailure()));
raTest('LEGACY bulk score product API denied',fn()=>raAssert(EvaluationBridge::recordGrade(981011,981003,['lecturer'],8,8,8,8,8,8,8,'test')->isFailure()));
raTest('TIME existing defense follows application Saigon calendar',function()use($conn,$clock){$date=$conn->query('SELECT defense_date FROM defenses WHERE id=981031')->fetchColumn();$expected=(new DateTimeImmutable($date,new DateTimeZone('Asia/Ho_Chi_Minh')))->getTimestamp();raAssert((int)$clock->council(981011)[0]['evaluation_at']===$expected);});
raTest('SETUP internship independent examiner required',fn()=>raAssert($call(981012,981001,'internship_setup',['examiner_id'=>981003,'evaluation_at'=>$clock->now()+4*86400,'remark'=>'assignment'])->isFailure()));
raTest('SETUP no backdated schedule',fn()=>raAssert($call(981012,981001,'internship_setup',['examiner_id'=>981009,'evaluation_at'=>$clock->now()-1,'remark'=>'assignment'])->isFailure()));
raTest('SETUP student cannot appoint examiner',fn()=>raAssert($call(981012,981008,'internship_setup',['examiner_id'=>981009,'evaluation_at'=>$clock->now()+4*86400,'remark'=>'assignment'])->isFailure()));
raTest('SETUP dean appoints independent internship examiner',fn()=>$ok($call(981012,981001,'internship_setup',['examiner_id'=>981009,'evaluation_at'=>$clock->now()+4*86400,'remark'=>'Synthetic authorized assignment'])));
raTest('LIST examiner sees own internship assignment',fn()=>raAssert(in_array(981012,array_map(fn($r)=>(int)$r['registration_id'],$flow->assignedInternships(981009,['lecturer'])),true)));
raTest('LIST unassigned lecturer cannot see foreign internship',fn()=>raAssert($flow->assignedInternships(981004,['lecturer'])===[]));
raTest('LIST forged lecturer role rejected',fn()=>raDeny(fn()=>$flow->assignedInternships(981008,['lecturer'])));
foreach([981011,981012] as $reg){
 raTest('TP1 supervisor proposal '.$reg,fn()=>$ok($call($reg,981003,'propose_tp1',['score'=>8,'remark'=>'Attendance and attitude reviewed'])));
 raTest('TP2 foreign evidence denied '.$reg,fn()=>raAssert($call($reg,$reg===981011?981004:981009,'propose_tp2',['tp2_review_confirmed'=>true,'evidence_ids'=>[$reg===981011?981043:981041],'remark'=>'test'])->isFailure()));
 raTest('TP2 correct proposer and highest tier not summed '.$reg,fn()=>$ok($call($reg,$reg===981011?981004:981009,'propose_tp2',['tp2_review_confirmed'=>true,'evidence_ids'=>$reg===981011?[981041,981042]:[],'remark'=>'Relevant evidence reviewed; no achievement if empty'])));
 foreach(['TP1','TP2']as$kind){
  $r=null;foreach($clock->records($reg)as$row)if($row['kind']===$kind)$r=$row;
  $data=['record_id'=>(int)$r['id'],'remark'=>'Academic review of evidence and relevance'];
  raTest('APPROVAL own supervisor cannot approve '.$kind.' '.$reg,fn()=>raAssert($call($reg,981003,'approve_'.strtolower($kind),$data)->isFailure()));
  raTest('APPROVAL stale version denied '.$kind.' '.$reg,fn()=>raAssert($call($reg,981001,'approve_'.strtolower($kind),['record_id'=>-1,'remark'=>'review'])->isFailure()));
  raTest('APPROVAL late review rejected '.$kind.' '.$reg,function()use($clock,$call,$reg,$kind,$data){$clock->offset=3*86400;raAssert($call($reg,981001,'approve_'.strtolower($kind),$data)->isFailure());$clock->offset=0;});
  raTest('APPROVAL dean early '.$kind.' '.$reg,fn()=>$ok($call($reg,981001,'approve_'.strtolower($kind),$data)));
 }
}
foreach([981003=>0,981004=>7,981005=>8,981006=>9]as$actor=>$score)raTest('OWN thesis assessor '.$actor,fn()=>$ok($call(981011,$actor,'assessor',['score'=>$score,'remark'=>'Independent own academic assessment','declaration'=>true,'score_supervisor'=>10])));
foreach([981003=>8,981009=>6]as$actor=>$score)raTest('OWN internship assessor '.$actor,fn()=>$ok($call(981012,$actor,'assessor',['score'=>$score,'remark'=>'Own internship assessment','declaration'=>true])));
raTest('TP2 supervisor cannot replace panel or examiner proposal',fn()=>raAssert($call(981011,981003,'propose_tp2',['remark'=>'wrong proposer','evidence_ids'=>[],'tp2_review_confirmed'=>true])->isFailure()));
raTest('TP2 panel review attestation required',fn()=>raAssert($call(981011,981004,'propose_tp2',['remark'=>'missing Ban review','evidence_ids'=>[]])->isFailure()));
raTest('OWN missing declaration denied',fn()=>raAssert($call(981011,981003,'assessor',['score'=>8,'remark'=>'test'])->isFailure()));
raTest('PUBLICATION incomplete minutes denied',fn()=>raAssert($call(981011,981002,'finalize')->isFailure()));
raTest('TIMING minutes before scheduled evaluation denied',fn()=>raAssert($call(981011,981005,'minutes',['remark'=>'premature','quorum_confirmed'=>true])->isFailure()));
$clock->offset=5*86400; // Simulates passage of time, no production time override.
raTest('THESIS complete preview',fn()=>raAssert($flow->view(981011,981005,['lecturer'])['summary']['score']['final']===7.0));
raTest('INT complete preview and no panel',fn()=>raAssert(($v=$flow->view(981012,981002,['secretary']))['summary']!==null && $v['summary']['score']['council']===null));
raTest('DISCREPANCY panel spread over two blocks minutes',function()use($call,$ok,$flow){$ok($call(981011,981006,'assessor',['score'=>9.5,'remark'=>'Own assessment producing panel discrepancy','declaration'=>true]));$v=$flow->view(981011,981005,['lecturer']);raAssert($v['summary']===null&&str_contains($v['pending'],'Chênh lệch'));raAssert($call(981011,981005,'minutes',['remark'=>'must not publish unresolved gap','quorum_confirmed'=>true])->isFailure());});
raTest('DISCREPANCY chair explanation not self approval',function()use($call,$ok,$clock){$ok($call(981011,981004,'discrepancy',['remark'=>'Chair explanation of independent scores and decision to retain assessments']));$rows=$clock->records(981011);$r=end($rows);raAssert($call(981011,981004,'approve_discrepancy',['record_id'=>(int)$r['id'],'remark'=>'self approval forbidden'])->isFailure());});
raTest('DISCREPANCY dean approves scoped chair explanation',function()use($call,$ok,$clock,$flow){$rows=$clock->records(981011);$r=end($rows);$ok($call(981011,981001,'approve_discrepancy',['record_id'=>(int)$r['id'],'remark'=>'Institutional review accepts explained retained original scores']));raAssert($flow->view(981011,981005,['lecturer'])['summary']!==null);});
raTest('DISCREPANCY changed panel score invalidates resolution',function()use($call,$ok,$flow){$ok($call(981011,981006,'assessor',['score'=>9.7,'remark'=>'Changed own panel assessment','declaration'=>true]));$v=$flow->view(981011,981005,['lecturer']);raAssert($v['summary']===null&&str_contains($v['pending'],'Chênh lệch'));$ok($call(981011,981006,'assessor',['score'=>9,'remark'=>'Corrected own assessment to initial score','declaration'=>true]));});
raTest('MINUTES quorum required for thesis',fn()=>raAssert($call(981011,981005,'minutes',['remark'=>'test'])->isFailure()));
raTest('MINUTES thesis scoped secretary persists',fn()=>$ok($call(981011,981005,'minutes',['remark'=>'Synthetic panel proceedings and conclusion','quorum_confirmed'=>true])));
raTest('MINUTES internship academic secretary persists',fn()=>$ok($call(981012,981002,'minutes',['remark'=>'Synthetic internship proceedings; no council'])));
raTest('PUBLICATION rejects unapproved minutes',fn()=>raAssert($call(981011,981002,'finalize')->isFailure()));
raTest('VERSION new assessor invalidates prior minutes',function()use($call,$ok,$clock){$ok($call(981011,981006,'assessor',['score'=>8.5,'remark'=>'Own corrected assessment','declaration'=>true]));$rows=$clock->records(981011);$r=end($rows);raAssert($r['kind']==='ASSESSOR'&&(int)$r['version']>1);$old=null;foreach($rows as$row)if($row['kind']==='MINUTES')$old=$row;raAssert($call(981011,981004,'approve_minutes',['record_id'=>(int)$old['id'],'remark'=>'approve stale'])->isFailure());});
raTest('MINUTES regenerate complete current snapshot',fn()=>$ok($call(981011,981005,'minutes',['remark'=>'Synthetic corrected panel proceedings','quorum_confirmed'=>true])));
foreach([981011=>981004,981012=>981001]as$reg=>$approver){
 $r=null;foreach($clock->records($reg)as$row)if($row['kind']==='MINUTES')$r=$row;
 raTest('APPROVAL wrong actor cannot approve minutes '.$reg,fn()=>raAssert($call($reg,981003,'approve_minutes',['record_id'=>(int)$r['id'],'remark'=>'test'])->isFailure()));
 raTest('APPROVAL correct institutional actor '.$reg,fn()=>$ok($call($reg,$approver,'approve_minutes',['record_id'=>(int)$r['id'],'remark'=>'Reviewed current proceedings and score components'])));
 raTest('PUBLICATION panel minutes alone not sufficient '.$reg,fn()=>raAssert($call($reg,981002,'finalize')->isFailure()));
 raTest('FACULTY referenced institutional approval '.$reg,fn()=>$ok($call($reg,981001,'faculty_approval',['decision_reference'=>'SYNTHETIC-FACULTY-APPROVAL','remark'=>'Existing faculty council approval checked','faculty_approval_confirmed'=>true])));
 raTest('PUBLICATION student cannot finalize '.$reg,fn()=>raAssert($call($reg,$reg===981011?981007:981008,'finalize')->isFailure()));
 raTest('PUBLICATION academic secretary finalizes '.$reg,fn()=>$ok($call($reg,981002,'finalize')));
 raTest('IMMUTABLE assessor cannot overwrite '.$reg,fn()=>raAssert($call($reg,981003,'assessor',['score'=>10,'remark'=>'forbidden','declaration'=>true])->isFailure()));
 raTest('IMMUTABLE repeat finalize denied '.$reg,fn()=>raAssert($call($reg,981002,'finalize')->isFailure()));
}
// A separate synthetic record proves documented penalties, stale-minutes invalidation and real final zero.
$clock->offset=0;
$conn->exec("INSERT INTO registrations(id,student_id,topic_id,lecturer_id,status,outline_status,final_submission_status)VALUES(981013,981008,981022,981003,'approved','approved','approved')");
raTest('ZERO story approved internship setup',fn()=>$ok($call(981013,981001,'internship_setup',['examiner_id'=>981009,'evaluation_at'=>$clock->now()+4*86400,'remark'=>'Synthetic zero-outcome study'])));
foreach(['TP1','TP2']as$kind){
 raTest('ZERO story proposal '.$kind,fn()=>$ok($call(981013,$kind==='TP1'?981003:981009,'propose_'.strtolower($kind),['score'=>8,'evidence_ids'=>[],'remark'=>'Synthetic component review'])));
 $rows=$clock->records(981013);$r=end($rows);
 raTest('ZERO story component approval '.$kind,fn()=>$ok($call(981013,981001,'approve_'.strtolower($kind),['record_id'=>(int)$r['id'],'remark'=>'Academic early approval'])));
}
foreach([981003=>8,981009=>6]as$actor=>$score)raTest('ZERO story own assessor '.$actor,fn()=>$ok($call(981013,$actor,'assessor',['score'=>$score,'declaration'=>true,'remark'=>'Own component before disciplinary decision'])));
$clock->offset=5*86400;
$conn->exec('UPDATE registrations SET penalty_level=2 WHERE id=981013');
raTest('PENALTY metadata alone cannot silently reduce/publish',fn()=>raAssert($flow->view(981013,981002,['secretary'])['summary']===null));
raTest('PENALTY lecturer cannot issue decision',fn()=>raAssert($call(981013,981003,'discipline',['outcome'=>'confirm_penalty','decision_reference'=>'SYNTHETIC-DECISION-25','remark'=>'not authorized'])->isFailure()));
raTest('PENALTY missing decision reference denied',fn()=>raAssert($call(981013,981001,'discipline',['outcome'=>'confirm_penalty','remark'=>'no referenced authority'])->isFailure()));
raTest('PENALTY dean references existing 25 percent sanction',fn()=>$ok($call(981013,981001,'discipline',['outcome'=>'confirm_penalty','decision_reference'=>'SYNTHETIC-DECISION-25','remark'=>'Institutional confirmation of existing disciplinary level'])));
raTest('PENALTY applied once to unrounded weighted score',fn()=>raAssert($flow->view(981013,981002,['secretary'])['summary']['score']['final']===5.0));
raTest('PENALTY initial minutes persist',fn()=>$ok($call(981013,981002,'minutes',['remark'=>'Synthetic penalty proceedings'])));
$rows=$clock->records(981013);$r=end($rows);
raTest('PENALTY initial minutes approved',fn()=>$ok($call(981013,981001,'approve_minutes',['record_id'=>(int)$r['id'],'remark'=>'Academic reviewed initial decision'])));
raTest('ZERO explicit institutional failure decision persists',fn()=>$ok($call(981013,981001,'discipline',['outcome'=>'failure','decision_reference'=>'SYNTHETIC-FAILURE-DECISION','remark'=>'Documented academic failure, not missing score'])));
raTest('ZERO new decision invalidates approved minutes',fn()=>raAssert($call(981013,981002,'finalize')->isFailure()));
raTest('ZERO current decision minutes persist',fn()=>$ok($call(981013,981002,'minutes',['remark'=>'Synthetic revised institutional failure proceedings'])));
$rows=$clock->records(981013);$r=end($rows);
raTest('ZERO current decision minutes approved',fn()=>$ok($call(981013,981001,'approve_minutes',['record_id'=>(int)$r['id'],'remark'=>'Reviewed documented failure and component snapshot'])));
raTest('ZERO referenced faculty approval persists',fn()=>$ok($call(981013,981001,'faculty_approval',['decision_reference'=>'SYNTHETIC-FACULTY-FAILURE-APPROVAL','remark'=>'Existing faculty decision checked against failure minutes','faculty_approval_confirmed'=>true])));
raTest('ZERO actual service finalizes legitimate final zero',fn()=>$ok($call(981013,981002,'finalize')));
raTest('ZERO SQL persisted final zero',function()use($conn){$r=$conn->query('SELECT g.final_score,r.grading_status FROM grades g JOIN registrations r ON r.id=g.registration_id WHERE r.id=981013')->fetch(PDO::FETCH_ASSOC);raAssert((float)$r['final_score']===0.0&&$r['grading_status']==='finalized');});
raTest('SQL forged bulk input never overrides supervisor zero',function()use($conn){$r=$conn->query('SELECT supervisor_score FROM grades WHERE registration_id=981011')->fetchColumn();raAssert((float)$r===0.0);});
raTest('SQL persisted complete components match approved source' ,function()use($conn){$r=$conn->query('SELECT * FROM grades WHERE registration_id=981012')->fetch(PDO::FETCH_ASSOC);raAssert((float)$r['final_score']===6.6&&(float)$r['examiner_score']===6.0&&$r['council_score']===null&&$r['tp3_score']===null&&(float)$r['tp4_score']===7.0);});
raTest('PUBLICATION student sees only own final components',function()use($flow){$r=$flow->publishedForStudent(981012,981008);raAssert($r!==null&&$r['score']['final']===6.6&&!isset($r['remark']));});
raTest('PUBLICATION student cross-record denied',fn()=>raDeny(fn()=>$flow->publishedForStudent(981012,981007)));
raTest('ZERO final domain value legitimate',function(){$g=new GradeRecord(null,1,'internship');$g->applyRegulationAssessment(Policy::calculate(true,0,0,['supervisor'=>0,'examiner'=>0]),'Synthetic zero assessed');$g->finalize();raAssert($g->getFinalScore()===0.0&&$g->getGradingStatus()->isFinalized());});
raTest('HASH corrupted record rejected',function()use($conn,$clock){$rows=$clock->records(981012);$r=end($rows);$q=$conn->prepare('UPDATE academic_assessment_records SET content_hash=? WHERE id=?');$q->execute([str_repeat('0',64),$r['id']]);try{raDeny(fn()=>$clock->records(981012));}finally{$q->execute([$r['content_hash'],$r['id']]);}});
raTest('TRANSACTION nested workflow cannot commit caller transaction',function(){$db=DatabaseConnection::getInstance();$repo=new SqlAcademicAssessmentRepository($db);$db->beginTransaction();try{$denied=false;try{$repo->transaction(fn()=>null);}catch(LogicException $e){$denied=true;}raAssert($denied&&$db->inTransaction());}finally{$db->rollBack();}});
raTest('SQL historical old frozen grade unchanged' ,function()use($conn){$r=$conn->query('SELECT final_score FROM grades WHERE registration_id=880011')->fetchColumn();raAssert($r===false||(float)$r===8.0);});
$report=['passed'=>count(array_filter($results,fn($r)=>$r['status']==='PASS')),'total'=>count($results),'results'=>$results,'external_requests'=>0,'database'=>'domain_capability_fixture','clock'=>'TEST_ONLY repository decorator','policy'=>Policy::VERSION];
echo json_encode($report,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT)."\n";
exit($report['passed']===$report['total']?0:1);
