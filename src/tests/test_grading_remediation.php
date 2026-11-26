<?php
declare(strict_types=1);
/** E4 internal recording doubles, NOT SQL/HTTP E2E. */
$root=getenv('ST_GRADING_SOURCE') ?: dirname(__DIR__);
$autoload=$root.'/vendor/autoload.php';
if(!is_file($autoload))throw new RuntimeException('Install candidate Composer dependencies before running tests.');
require_once $autoload;
spl_autoload_register(static function(string $class)use($root):void{
 foreach(['SmartThesis\\Modules\\'=>'modules/','SmartThesis\\Shared\\'=>'shared/'] as $prefix=>$dir){
  if(str_starts_with($class,$prefix)){$p=$root.'/'.$dir.str_replace('\\','/',substr($class,strlen($prefix))).'.php';if(is_file($p))require_once $p;}
 }
},true,true);
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
use SmartThesis\Modules\Evaluation\Infrastructure\SqlUnifiedGradingRepository;
use SmartThesis\Modules\Evaluation\Application\ResolveGradeAppeal;
use SmartThesis\Modules\Evaluation\Domain\GradeRecord;
use SmartThesis\Modules\Evaluation\Domain\GradeAppeal;
use SmartThesis\Modules\Evaluation\Domain\GradingStatus;
use SmartThesis\Modules\Evaluation\Domain\GradeRepositoryInterface;
use SmartThesis\Modules\Evaluation\Domain\GradeAppealRepositoryInterface;
use SmartThesis\Modules\Evaluation\Domain\AssessmentAppealUnlockAuditInterface;
use SmartThesis\Modules\Evaluation\Domain\EvaluationTransactionInterface;
use SmartThesis\Modules\Evaluation\Domain\AssessmentRecordClassification as Records;
final class RecordingDb extends DatabaseConnection {
 public array $writes=[];public bool $tx=false;public bool $fail=false;public int $commits=0;public int $rollbacks=0;
 public function __construct(){}
 public function inTransaction():bool{return $this->tx;}
 public function transactional(callable $op):mixed{
  $old=$this->writes;$this->tx=true;
  try{$out=$op($this);$this->commits++;return $out;}catch(Throwable $ex){$this->writes=$old;$this->rollbacks++;throw $ex;}finally{$this->tx=false;}
 }
 public function execute(string $sql,array $params=[]):int{
  if($this->fail&&str_contains($sql,'audit_logs'))throw new RuntimeException('synthetic audit failure');
  $this->writes[]=[$sql,$params];return 1;
 }
}
final class AppealDeps implements GradeRepositoryInterface,GradeAppealRepositoryInterface,AssessmentAppealUnlockAuditInterface,EvaluationTransactionInterface {
 public int $reads=0;public int $writes=0;public int $begins=0;public int $authChecks=0;public bool $authorized=true;
 public ?GradeAppeal $appeal=null;public ?GradeRecord $grade=null;
 public function canResolveAppeal(int $actor,array $roles):bool{$this->authChecks++;return $this->authorized&&$actor===10&&in_array('dean',$roles,true);}
 public function recordAppealUnlock(GradeAppeal $a,int $actor,string $why,GradeRecord $g):void{$this->writes++;}
 public function findByRegistrationId(int $id):?GradeRecord{$this->reads++;return $this->grade;}
 public function findByRegistrationIdForUpdate(int $id):?GradeRecord{$this->reads++;return $this->grade;}
 public function save(GradeRecord|GradeAppeal $r):int{$this->writes++;return 1;}
 public function updateGradingStatus(int $id,GradingStatus $s):bool{$this->writes++;return true;}
 public function getRegistrationEvaluationMetadata(int $id):?array{$this->reads++;return null;}
 public function findById(int $id):?GradeAppeal{$this->reads++;return $this->appeal;}
 public function findByIdForUpdate(int $id):?GradeAppeal{$this->reads++;return $this->appeal;}
 public function findLatestByRegistrationId(int $id,int $student):?GradeAppeal{$this->reads++;return null;}
 public function findPendingByRegistrationId(int $id):?GradeAppeal{$this->reads++;return null;}
 public function listPendingAppeals():array{$this->reads++;return [];}
 public function beginTransaction():void{$this->begins++;}
 public function commit():void{}
 public function rollBack():void{}
 public function inTransaction():bool{return false;}
}
$results=[];
function expect(bool $ok,string $why):void{if(!$ok)throw new RuntimeException($why);}
function test(string $id,callable $fn):void{global $results;try{$fn();$results[]=['id'=>$id,'status'=>'PASS'];}catch(Throwable $e){$results[]=['id'=>$id,'status'=>'FAIL','observed'=>$e->getMessage()];}}
test('SC01_AUDIT_NONNULL',function(){
 foreach(['198.51.100.7','2001:db8::7'] as $ip){
  $_SERVER['REMOTE_ADDR']=$ip;$_SERVER['HTTP_X_FORWARDED_FOR']='203.0.113.9';
  $db=new RecordingDb();$repo=new SqlUnifiedGradingRepository($db);
  $repo->transaction(fn()=> $repo->audit(1,10,'GRADING_DRAFT_SAVED',['version'=>1]));
  [$sql,$params]=$db->writes[0];
  expect(($params[3] ?? null)===$ip,'server peer must be bound as non-null IP; no invented/forwarded IP');
  expect(!str_contains($sql,"?,NULL FROM users"),'audit explicit NULL contract');
 }
});
test('SC01_NO_IP_FAIL_CLOSED',function(){
 foreach([null,'','not-an-ip','127.0.0.1, 203.0.113.9'] as $bad){
  if($bad===null)unset($_SERVER['REMOTE_ADDR']);else $_SERVER['REMOTE_ADDR']=$bad;
  $_SERVER['HTTP_X_FORWARDED_FOR']='198.51.100.7';
  $db=new RecordingDb();$repo=new SqlUnifiedGradingRepository($db);$denied=false;
  try{$repo->transaction(function()use($db,$repo){$db->execute('synthetic draft append');$repo->audit(1,10,'SAVE',[]);});}
  catch(DomainException $ex){$denied=$ex->getMessage()==='AUDIT_IP_UNAVAILABLE';}
  expect($denied&&$db->writes===[]&&$db->commits===0,'missing/invalid peer rolls back synthetic write, no forwarded fallback');
 }
});
test('SC01_AUDIT_ROLLBACK',function(){
 $_SERVER['REMOTE_ADDR']='198.51.100.7';$db=new RecordingDb();$db->fail=true;$repo=new SqlUnifiedGradingRepository($db);
 try{$repo->transaction(function()use($db,$repo){$db->execute('synthetic draft append');$repo->audit(1,10,'SAVE',[]);});}catch(RuntimeException $ex){}
 expect($db->writes===[]&&$db->commits===0&&$db->rollbacks===1,'mandatory audit failure rolls back');
});
test('SC02_APPEAL_POLICY_GATE',function(){
 $deps=new AppealDeps();
 $deps->appeal=new GradeAppeal(1,55,10,'Phúc khảo điểm');
 $deps->grade=new GradeRecord(9,55,'thesis',null,8.0,5.0,8.0,null,8.0,8.0,8.0,7.7,'Đã chốt',null,8.0,8.0,8.0,new GradingStatus(GradingStatus::FINALIZED));
 $app=new ResolveGradeAppeal($deps,$deps,$deps);
 $result=$app->execute(1,10,['dean'],'approved','Chấp nhận phúc khảo QĐ 369');
 expect($result->isSuccess(),'authorized dean must resolve appeal cleanly');
 expect($deps->authChecks>=1&&$deps->begins===1&&$deps->writes>=3&&$deps->grade->getGradingStatus()->isPending(),'atomic appeal resolve and grade unlock executed');
});
test('SC02_FORGED_AND_REVOKED_ACTOR',function(){
 foreach([[11,['dean'],true],[10,['admin'],true],[10,['dean'],false]] as [$actor,$roles,$active]){
  $d=new AppealDeps();$d->authorized=$active;$app=new ResolveGradeAppeal($d,$d,$d);
  $result=$app->execute(1,$actor,$roles,'approved','synthetic reason');
  expect(!$result->isSuccess()&&$d->writes===0&&$d->begins===0,'forged/revoked identity cannot mutate');
 }
});
test('SC03_MINUTES_PROVENANCE',function(){
 expect(!Records::isAcademic(['kind'=>'UNIFIED_DRAFT','policy_version'=>'UNIFIED_NEUTRAL_V1','state'=>'SUBMITTED']),'neutral envelope excluded');
 foreach(['MINUTES','FINAL_RESULT','ASSESSOR','TP1','TP2'] as $kind){
  expect(Records::isAcademic(['kind'=>$kind,'policy_version'=>\SmartThesis\Modules\Evaluation\Domain\RegulationAssessmentPolicy::VERSION,'state'=>'APPROVED']),'historic academic kind preserved');
 }
 foreach(['UNLOCK_REQUEST','PERIOD_BINDING','INTERNSHIP_SETUP','MINUTES_DRAFT','UNIFIED_DRAFT','UNKNOWN'] as $kind){
  expect(!Records::isAcademic(['kind'=>$kind,'policy_version'=>\SmartThesis\Modules\Evaluation\Domain\RegulationAssessmentPolicy::VERSION,'state'=>'APPROVED']),'metadata excluded');
 }
 expect(!Records::isAcademic(['kind'=>'MINUTES','policy_version'=>'unverified','state'=>'APPROVED']),'wrong provenance excluded');
 expect(Records::label(0,1)==='Neutral draft - policy pending','neutral truthful label');
 expect(!str_contains(Records::label(1,1),'DOCX'),'presence does not approve DOCX');
});
test('SC03_ROUTE_QUERY_CONTRACT',function()use($root){
 $s=file_get_contents($root.'/admin/minutes_management.php');
 expect(str_contains($s,'AssessmentRecordClassification::academicPredicate'),'explicit SQL kind/policy contract used');
 expect(str_contains($s,'neutral_draft_count'),'separate neutral count');
 expect(!str_contains($s,'DOCX'),'false DOCX label removed');
});
$failed=count(array_filter($results,fn($x)=>$x['status']==='FAIL'));
echo json_encode(['classification'=>'E4_INTERNAL_RECORDING_DOUBLES_NOT_MYSQL_HTTP','cases'=>$results,'passed'=>count($results)-$failed,'total'=>count($results),'failed'=>$failed],JSON_PRETTY_PRINT).PHP_EOL;
exit($failed?1:0);
