<?php
declare(strict_types=1);
// Explicit fixture-only entropy replay, frozen outside Git. Never loaded by HTTP/application runtime.
namespace SmartThesis\Modules\Profile\Infrastructure {
 function random_bytes(int $size):string {
  if (PHP_SAPI!=='cli' || getenv('DB_NAME')!=='st_cert_domain_r31' || $size!==32 || empty($GLOBALS['R31_CREDENTIAL_TOKEN'])) throw new \RuntimeException('FROZEN_TEST_ENTROPY_REQUIRED');
  return hex2bin($GLOBALS['R31_CREDENTIAL_TOKEN']);
 }
}
namespace {
require '/var/www/html/bootstrap.php';
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
use SmartThesis\Modules\Identity\Infrastructure\SqlEnterpriseAuthority;
use SmartThesis\Modules\Registration\Infrastructure\SqlEnterpriseInternshipWorkflow;
use SmartThesis\Modules\Submission\Infrastructure\SqlSubmissionRepository;
use SmartThesis\Modules\Submission\Infrastructure\SqlInternshipSubmissionAuthorization;
use SmartThesis\Modules\Submission\Infrastructure\ZipSubmissionValidator;
use SmartThesis\Modules\Submission\Presentation\SubmissionBridge;
use SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge;
use SmartThesis\Modules\Registration\Presentation\RegistrationBridge;
use SmartThesis\Modules\Profile\Infrastructure\SqlAcademicCredentialRepository;
use SmartThesis\Modules\Trust\Infrastructure\Canonicalization\Rfc8785Canonicalizer;
use SmartThesis\Modules\Trust\Infrastructure\Signing\ConfiguredEd25519CredentialSigner;
try {
if (PHP_SAPI!=='cli'||getenv('DB_NAME')!=='st_cert_domain_r31'||getenv('APP_ENV')!=='local')exit(79);
$db=DatabaseConnection::getInstance();$pdo=$db->getPdo();
if ($pdo->query('SELECT DATABASE()')->fetchColumn()!=='st_cert_domain_r31')exit(79);
if(class_exists('NotificationService',false)||class_exists('DefenseService',false))throw new RuntimeException('EXTERNAL_DISPATCH_LOADED');
$pdo->exec("SET time_zone='+00:00'");$pdo->exec('SET timestamp=1791244800');
$in=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
$auth=new SqlEnterpriseAuthority($pdo);$flow=new SqlEnterpriseInternshipWorkflow($pdo);$repo=new SqlSubmissionRepository($db);$out=[];
function r31ok($r,string $operation):void {if (!$r->isSuccess())throw new RuntimeException($operation.': '.$r->getMessage());}
function r31complete(int $rid):void {
 $db=DatabaseConnection::getInstance();
 $uc=new \SmartThesis\Modules\Evaluation\Application\CompleteProjectEvaluation(
 new \SmartThesis\Modules\Evaluation\Infrastructure\SqlGradeRepository($db),new \SmartThesis\Modules\Evaluation\Infrastructure\SqlPostDefenseRepository($db),new \SmartThesis\Modules\Evaluation\Infrastructure\SqlGradeAppealRepository($db),new \SmartThesis\Modules\Evaluation\Infrastructure\SqlEvaluationTransaction($db),new \SmartThesis\Modules\Evaluation\Infrastructure\DefenseCouncilGateway(),new \SmartThesis\Modules\Evaluation\Infrastructure\RegistrationCompletionGateway());
 r31ok($uc->execute($rid,3,['secretary']),'COMPLETE');
}
if ($in['phase']==='before') {
 foreach($in['bindings'] as $b){$auth->bind(1,(int)$b['account_id'],(int)$b['enterprise_id']);$auth->verifyEnterprise(1,(int)$b['enterprise_id'],true);}
 foreach($in['stories'] as $s) {
  $n=(int)$s['ordinal'];$rid=$s['registration_id'];$record=$s+['application_id'=>null,'internship_id'=>null];
  if ($n===1||$n===12) {$out[]=$record;continue;}
  if ($n===2){$out[]=$record;continue;}
  $app=$flow->apply((int)$s['student_id'],(int)$rid,(int)$s['offer_id']);$record['application_id']=$app;
  if ($n===2){$out[]=$record;continue;}
  $flow->decide((int)$s['enterprise_actor_id'],$app,'approved','Synthetic enterprise acceptance');
  $iid=$flow->confirm((int)$s['lecturer_id'],$app,(int)$rid,'2026-07-01','2026-10-06');$record['internship_id']=$iid;
  if ($n===3){$out[]=$record;continue;}
  $flow->start((int)$s['student_id'],$iid,'2026-10-06');
  if($n>=5){
   $flow->log((int)$s['student_id'],$iid,1,'Synthetic work with scoped resources','Synthetic reproducible deliverable','2026-10-06');
   if($n!==6)$flow->log((int)$s['student_id'],$iid,2,'Synthetic validation and testing','Synthetic test report','2026-10-06');
   $report=(int)$pdo->query('SELECT MIN(id) FROM enterprise_weekly_reports WHERE internship_id='.$iid)->fetchColumn();
   $flow->feedback((int)$s['enterprise_actor_id'],$report,'Synthetic enterprise feedback on assigned work');
  }
  if($n>=7){
   $path='/tmp/td01-r3-artifacts/'.basename($s['final_path']);
   if(!is_file($path)||(new ZipSubmissionValidator())->validateInternship($path)->isFailure())throw new RuntimeException('FINAL_ARTIFACT_INVALID');
   (new SqlInternshipSubmissionAuthorization($pdo))->assertCanSubmit((int)$s['student_id'],$iid,null);
   // Existing R3 Tier-A document snapshot imported through production persistence after actor/state checks.
   // External TSA and plagiarism analysis are NOT_EXECUTED and no proof/score is stored.
   $pdo->beginTransaction();
   (new SqlInternshipSubmissionAuthorization($pdo))->assertCanSubmit((int)$s['student_id'],$iid,null,true);
   $repo->saveInternshipSubmission($iid,null,$s['final_path'],basename($s['final_path']),'Synthetic document snapshot; TSA NOT_EXECUTED');$repo->updateInternshipStatus($iid,null);$pdo->commit();
  }
  if($n>=8)$flow->evaluate((int)$s['enterprise_actor_id'],$iid,array_fill(1,13,8),'Synthetic authorized enterprise evaluation');
  if($n>=9){
   r31ok(SubmissionBridge::reviewFinalThesis((int)$rid,(int)$s['lecturer_id'],'approve'),'FINAL_REVIEW');
   r31ok(EvaluationBridge::recordGrade((int)$rid,(int)$s['lecturer_id'],['lecturer'],8,8,8,8,8,8,8,'Synthetic academic assessment'),'GRADE');
  }
  if($n===11){r31ok(EvaluationBridge::finalizeGrade((int)$rid,3,['secretary']),'FINALIZE');r31complete((int)$rid);$flow->syncCompletion(3,$iid);}
  $out[]=$record;
 }
 echo json_encode(['bindings'=>count($in['bindings']),'stories'=>$out,'external_requests'=>0,'final_document_mode'=>'R3_SYNTHETIC_SNAPSHOT_PRODUCTION_PERSISTENCE','external_tsa'=>'NOT_EXECUTED'],JSON_THROW_ON_ERROR);exit;
}
if($in['phase']==='after') {
 foreach($in['stories'] as $s) if((int)$s['ordinal']===2) {
  $uc=new \SmartThesis\Modules\Registration\Application\ApproveRegistration(
   new \SmartThesis\Modules\Registration\Infrastructure\SqlRegistrationRepository(),
   new \SmartThesis\Modules\Registration\Infrastructure\SqlRegistrationTransaction($db),
   new \SmartThesis\Modules\Registration\Infrastructure\AcademicGateway(),
   new \SmartThesis\Modules\Registration\Infrastructure\TopicGateway(),
   new \DateTimeImmutable('2026-10-06 00:00:00'));
  r31ok($uc->execute((int)$s['registration_id'],(int)$s['lecturer_id']),'APPROVE_PENDING_HERO');
  $flow->apply((int)$s['student_id'],(int)$s['registration_id'],(int)$s['offer_id']);
 }
 $cr=new SqlAcademicCredentialRepository($pdo,new Rfc8785Canonicalizer());
 $pair=sodium_crypto_sign_seed_keypair(hex2bin($in['test_signing_seed']));
 $signer=new ConfiguredEd25519CredentialSigner(bin2hex(sodium_crypto_sign_secretkey($pair)),bin2hex(sodium_crypto_sign_publickey($pair)));
 $used=[];$k=0;
 foreach(['thesis','internship'] as $track) {
  foreach(['NOT_ELIGIBLE','BUILDING','GRADUATION_CONFIRMED','ISSUED','ACTIVE'] as $stage) {
   $filter=$stage==='NOT_ELIGIBLE'?"r.status IN ('pending','cancelled','rejected')":($stage==='BUILDING'?"r.status='approved' AND r.grading_status<>'finalized'":"r.status='completed' AND r.grading_status='finalized' AND g.final_score>=5 AND r.final_submission_status='approved' AND r.post_defense_status IN ('not_required','verified')");
   $stmt=$pdo->prepare('SELECT r.id FROM registrations r JOIN topics t ON t.id=r.topic_id LEFT JOIN grades g ON g.registration_id=r.id WHERE t.type=? AND '.$filter.' ORDER BY r.id');$stmt->execute([$track]);$rid=0;
   $eligibleIds=$stmt->fetchAll(PDO::FETCH_COLUMN);
   $preferred=null;if($track==='internship' && $stage==='ACTIVE')foreach($in['stories'] as $hero)if((int)$hero['ordinal']===11)$preferred=(int)$hero['registration_id'];
   foreach($eligibleIds as $id){if(!in_array((int)$id,$used,true) && ($preferred===null || (int)$id===$preferred)){$rid=(int)$id;break;}}
   if(!$rid)throw new RuntimeException('CREDENTIAL_STORY_PREREQUISITES_MISSING_'.$track.'_'.$stage);$used[]=$rid;
   if($stage==='NOT_ELIGIBLE')$c=$cr->change(3,$rid,'initialize');
   else {$c=$cr->change(3,$rid,'build');if($stage!=='BUILDING')$c=$cr->change(3,$rid,'confirm');
    if(in_array($stage,['ISSUED','ACTIVE'],true)){$GLOBALS['R31_CREDENTIAL_TOKEN']=$in['credential_tokens'][$k];$c=$cr->change(3,$rid,'issue',$signer);unset($GLOBALS['R31_CREDENTIAL_TOKEN']);}
    if($stage==='ACTIVE')$c=$cr->change(3,$rid,'activate');}
   if($c['status']!==$stage)throw new RuntimeException('CREDENTIAL_STAGE_MISMATCH');
   $out[]=['scenario_id'=>'CRD-DEMO-'.strtoupper($track).'-'.str_pad((string)(($k%5)+1),2,'0',STR_PAD_LEFT),'registration_id'=>$rid,'track'=>$track,'status'=>$stage,'snapshot_hash'=>$c['snapshot_hash']??null];$k++;
  }
 }
 echo json_encode(['stories'=>$out,'external_requests'=>0,'crypto'=>'PRODUCTION_ED25519_SYNTHETIC_FROZEN_KEY','blockchain'=>'NOT_ASSERTED'],JSON_THROW_ON_ERROR);exit;
}
throw new RuntimeException('UNKNOWN_PHASE');
} catch (\Throwable $e) {fwrite(STDERR,get_class($e).': '.$e->getMessage().' at '.$e->getLine()."\n");exit(1);}
}
