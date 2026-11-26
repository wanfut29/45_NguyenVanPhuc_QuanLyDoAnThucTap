<?php
declare(strict_types=1);
// Explicit test-only clock seam; production business methods and authorization remain unchanged.
namespace SmartThesis\Modules\Defense\Domain {
 function date(string $format,?int $timestamp=null):string {return \date($format,$timestamp??\strtotime($GLOBALS['TD01_TEST_CLOCK']));}
}
namespace SmartThesis\Modules\Defense\Infrastructure {
 function date(string $format,?int $timestamp=null):string {return \date($format,$timestamp??\strtotime($GLOBALS['TD01_TEST_CLOCK']));}
}
namespace SmartThesis\Modules\Registration\Application {
 // Explicit fixture-only entropy replay: values are frozen real random bytes, not signatures.
 function random_bytes(int $length):string {if(isset($GLOBALS['TD01_LETTER_QR'])){if($length!==16)throw new \RuntimeException('QR_LENGTH_CHANGED');return hex2bin($GLOBALS['TD01_LETTER_QR']);}return \random_bytes($length);}
}
namespace {
 require '/var/www/html/bootstrap.php';
 use SmartThesis\Modules\Evaluation\Domain\ScoreCalculationRule;
 use SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge;
 use SmartThesis\Modules\Registration\Presentation\RegistrationBridge;
 use SmartThesis\Modules\Defense\Presentation\DefenseBridge;
 use SmartThesis\Modules\Defense\Infrastructure\SqlDefenseRepository;
 use SmartThesis\Modules\Defense\Infrastructure\OpaqueApprovalTokenAdapter;
 use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
 if(class_exists('NotificationService',false)||class_exists('DefenseService',false))throw new RuntimeException('EXTERNAL_DISPATCH_CLASS_LOADED');
 $request=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
 $GLOBALS['TD01_TEST_CLOCK']='2026-10-06 00:00:00';
 $env=SmartThesis\Shared\Infrastructure\Configuration\Env::class;
 if($env::isProduction()||$env::getString('DB_HOST','')!=='mysql'||$env::getString('DB_NAME',$env::getString('DB_DATABASE',''))!=='st_cert_domain_r31')exit(79);
 if($request['action']==='derive') {
  $o=[];foreach($request['grades'] as $g){
   if($g['tp2_score']===null){$o[$g['registration_id']]=['tp4'=>null,'final'=>null,'flagged'=>false];continue;}
   $tp4=ScoreCalculationRule::calculateTP4($g['type']==='internship',(float)$g['supervisor_score'],(float)$g['score_1'],(float)$g['score_2'],(float)$g['score_3']);
   $o[$g['registration_id']]=['tp4'=>$tp4,'final'=>ScoreCalculationRule::calculateFinalScore((float)$g['tp1_score'],(float)$g['tp2_score'],(float)$g['tp3_score'],$tp4,$g['type']==='internship'),'flagged'=>ScoreCalculationRule::hasScoreDiscrepancy((float)$g['tp1_score'],$tp4,[(float)$g['score_1'],(float)$g['score_2'],(float)$g['score_3']])];
  }echo json_encode(['scores'=>$o],JSON_THROW_ON_ERROR);exit;
 }
 if($request['action']==='freeze_tokens') {
  $o=[];foreach($request['plans'] as $p){if(!$p['approve'])continue;$GLOBALS['TD01_TEST_CLOCK']=$p['clock'];$o[$p['registration_id']]=(new OpaqueApprovalTokenAdapter())->generateDeanApprovalToken($p['registration_id'],2);}
  echo json_encode(['tokens'=>$o],JSON_THROW_ON_ERROR);exit;
 }
 if($request['action']==='apply') {
  $db=DatabaseConnection::getInstance();$repo=new SqlDefenseRepository($db);$counts=['scheduled'=>0,'approved'=>0,'completed_defense'=>0,'finalized'=>0,'completed_registration'=>0,'rejected_defense'=>0,'cancelled_defense'=>0,'introduction_letters'=>0];
  // Session timestamp controls DB-generated notification/audit timestamps only.
  $db->getPdo()->exec("SET time_zone='+00:00'");$db->getPdo()->exec('SET timestamp=1791244800');
  foreach($request['plans'] as $p) {
   $GLOBALS['TD01_TEST_CLOCK']=$p['clock'];
   $a=DefenseBridge::reviewAdministrativeEligibility($p['registration_id'],3,['secretary'],'verified',2);
   if(!$a->isSuccess())throw new RuntimeException('ADMINISTRATIVE_GATE_FAILED');
   $s=DefenseBridge::scheduleDefense($p,3,['secretary']);if(!$s->isSuccess())throw new RuntimeException('SCHEDULE_GATE_FAILED: '.$p['registration_id']);$id=$s->getData()['defense_id'];$counts['scheduled']++;
   if(($p['decision']??'')==='reject') {
    $approval=new SmartThesis\Modules\Defense\Application\ApproveDefenseResolution($repo,new OpaqueApprovalTokenAdapter(),new SmartThesis\Modules\Defense\Infrastructure\SqlDefenseTransaction($db));
    if(!$approval->execute($id,2,['dean'],'reject')->isSuccess())throw new RuntimeException('REJECTION_FAILED');$counts['rejected_defense']++;
   }
   if(($p['decision']??'')==='cancel') {if(!DefenseBridge::cancelDefense($id,3,['secretary'])->isSuccess())throw new RuntimeException('CANCELLATION_FAILED');$counts['cancelled_defense']++;}
   if($p['approve']) {
    // Frozen tokens were produced once by production adapter; never fabricated signature/PKI.
    $tokenPort=new class($request['tokens'][$p['registration_id']]) implements SmartThesis\Modules\Defense\Domain\ApprovalTokenGeneratorInterface {
     public function __construct(private string $frozen){} public function generateDeanApprovalToken(int $defenseId,int $deanId):string{return $this->frozen;}
    };
    $approval=new SmartThesis\Modules\Defense\Application\ApproveDefenseResolution($repo,$tokenPort,new SmartThesis\Modules\Defense\Infrastructure\SqlDefenseTransaction($db));
    $res=$approval->execute($id,2,['dean'],'approve');if(!$res->isSuccess())throw new RuntimeException('DEAN_APPROVAL_FAILED');$session=$repo->findSessionById($id);$counts['approved']++;
    if($p['complete']){$session->complete();$repo->saveSession($session);$counts['completed_defense']++;}
   }
  }
  foreach($request['finalize'] as $id) {
   $result=EvaluationBridge::finalizeGrade($id,2,['dean']);if(!$result->isSuccess())throw new RuntimeException('FINALIZATION_GATE_FAILED');$counts['finalized']++;
   if(!RegistrationBridge::completeRegistration($id))throw new RuntimeException('COMPLETION_FAILED');$counts['completed_registration']++;
  }
  foreach($request['letters'] as $k=>$letter) {
   $res=RegistrationBridge::requestIntroductionLetter($letter['student_id'],$k+1,$letter['registration_id'],null);if(!$res->isSuccess())throw new RuntimeException('LETTER_REQUEST_FAILED');$id=$res->getData()['letter_id'];
   if(in_array($letter['target'],['issued','lost'],true)) {$GLOBALS['TD01_LETTER_QR']=$request['letter_qr'][(string)$k];if(!RegistrationBridge::issueIntroductionLetter($id,'SYN-R3-2026')->isSuccess())throw new RuntimeException('LETTER_ISSUE_FAILED');unset($GLOBALS['TD01_LETTER_QR']);}
   if($letter['target']==='lost'&&!RegistrationBridge::reportIntroductionLetterLost($id,'Thất lạc bản in tổng hợp; yêu cầu kiểm thử cấp lại.')->isSuccess())throw new RuntimeException('LETTER_LOST_FAILED');
   if($letter['target']==='canceled'&&!RegistrationBridge::cancelIntroductionLetter($id,'Điều chỉnh kế hoạch thực tập tổng hợp.')->isSuccess())throw new RuntimeException('LETTER_CANCEL_FAILED');
   $counts['introduction_letters']++;
  }
  require '/var/www/html/services/AuditService.php';
  AuditService::log('SYNTHETIC_DATASET_BUILD','TD01-R3',1,null,['evidence_class'=>'E3_SYNTHETIC_OPERATIONAL']);
  echo json_encode($counts,JSON_THROW_ON_ERROR);exit;
 }
 throw new RuntimeException('INVALID_OFFLINE_ACTION');
}
