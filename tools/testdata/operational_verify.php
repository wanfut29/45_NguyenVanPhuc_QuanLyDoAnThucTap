<?php
declare(strict_types=1);
require '/var/www/html/bootstrap.php';
if(SmartThesis\Shared\Infrastructure\Configuration\Env::isProduction()||SmartThesis\Shared\Infrastructure\Configuration\Env::getString('DB_HOST','')!=='mysql'||SmartThesis\Shared\Infrastructure\Configuration\Env::getString('DB_NAME','')!=='smart_thesis')exit(79);
use SmartThesis\Modules\Profile\Presentation\ProfileBridge;
use SmartThesis\Modules\Submission\Infrastructure\ZipSubmissionValidator;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
$r=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);$db=DatabaseConnection::getInstance();$checks=[];
function testResult(string $id,bool $value):void {global $checks;$checks[]=['check'=>$id,'pass'=>$value];}
foreach($r['heroes'] as $s){
 $id=(int)$s['student_id'];$own=ProfileBridge::getElectronicAcademicProfile($id,'student',$id);testResult($s['scenario_id'].'-owner',$own->isSuccess());
 $other=$id===1465?1466:1465;testResult($s['scenario_id'].'-cross-student-denied',!ProfileBridge::getElectronicAcademicProfile($other,'student',$id)->isSuccess());
 if($s['registration_id'])testResult($s['scenario_id'].'-supervisor-policy',ProfileBridge::getElectronicAcademicProfile((int)$s['supervisor_id'],'lecturer',$id)->isSuccess()===($s['stage']!=='CANCELLED'));
 foreach([1=>'admin',2=>'dean',3=>'secretary'] as $actor=>$role)testResult($s['scenario_id'].'-'.$role,ProfileBridge::getElectronicAcademicProfile($actor,$role,$id)->isSuccess());
 testResult($s['scenario_id'].'-claimed-dean-denied',!ProfileBridge::getElectronicAcademicProfile($id,'dean',$id)->isSuccess());
 testResult($s['scenario_id'].'-it-admin-denied',!ProfileBridge::getElectronicAcademicProfile(4,'it_admin',$id)->isSuccess());
 testResult($s['scenario_id'].'-enterprise-denied',!ProfileBridge::getElectronicAcademicProfile(2875,'enterprise',$id)->isSuccess());
}
$v=new ZipSubmissionValidator();foreach($r['documents'] as $d){$path=$d['path'];testResult('FILE-'.$path,is_file($path)&&is_readable($path)&&filesize($path)>0);if(str_ends_with($path,'.zip'))testResult('ZIP-'.$path,$v->validate($path)->isSuccess());else testResult('PDF-'.$path,file_get_contents($path,false,null,0,5)==='%PDF-');}
foreach($db->fetchAll("SELECT id,outline_file,outline_content_hash FROM registrations WHERE outline_file IS NOT NULL") as $reg)testResult('OUTLINE-HASH-'.$reg['id'],hash_equals($reg['outline_content_hash'],hash_file('sha256',$reg['outline_file'])));
// Read-only lock verification through the actual domain object; no mutation is persisted.
$row=$db->fetchOne("SELECT g.* FROM grades g JOIN registrations r ON r.id=g.registration_id WHERE r.grading_status='finalized' LIMIT 1");testResult('finalized-grade-present',$row!==false&&$row!==null);
if($row){$grade=(new SmartThesis\Modules\Evaluation\Infrastructure\SqlGradeRepository($db))->findByRegistrationId((int)$row['registration_id']);try{$grade->assertMutable();testResult('finalized-grade-immutable',false);}catch(DomainException){testResult('finalized-grade-immutable',true);}}
 echo json_encode(['passed'=>count(array_filter($checks,fn($v)=>$v['pass'])),'total'=>count($checks),'checks'=>$checks,'db_writes'=>0,'external_requests'=>0],JSON_THROW_ON_ERROR);
