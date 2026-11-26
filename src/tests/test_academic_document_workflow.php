<?php
declare(strict_types=1);
require __DIR__.'/../config/db.php';
require __DIR__.'/fixtures/unified_grading_test_fixture.php';
use SmartThesis\Modules\Academic\Presentation\AcademicDocumentBridge;
use SmartThesis\Modules\Academic\Infrastructure\SqlAcademicDocumentRepository;
use SmartThesis\Modules\Academic\Application\AcademicDocumentWorkflow;
use SmartThesis\Modules\Academic\Presentation\AcademicDocumentRenderer;
use SmartThesis\Modules\Trust\Infrastructure\Canonicalization\Rfc8785Canonicalizer;
use SmartThesis\Modules\Trust\Infrastructure\Signing\ConfiguredEd25519CredentialSigner;
UnifiedGradingTestFixture::environmentGuard();
$fixture=new UnifiedGradingTestFixture();$passed=0;$failed=0;$testRoundId=0;$doc=null;$teacherDoc=null;$extraDocIds=[];$extraDefenseId=0;$extraCouncilId=0;
function verifyCase(bool $ok,string $label):void{global $passed,$failed;$ok?$passed++:$failed++;echo ($ok?'PASS ':'FAIL ').$label.PHP_EOL;}
function rejectCase(string $code,callable $fn):void{try{$fn();verifyCase(false,$code);}catch(DomainException|InvalidArgumentException $e){verifyCase($e->getMessage()===$code,$code);}}
try {
$student=$fixture->actor('student');$other=$fixture->actor('student');$lecturer=$fixture->actor('lecturer');
execute("INSERT INTO registration_rounds(semester,academic_year,start_date,end_date,status) VALUES('HK1','2026-2027','2026-10-01','2026-12-31','open')");
$testRoundId=(int)$conn->lastInsertId();
$reg=$fixture->registration($student['id'],$lecturer['id']);
$keypair=sodium_crypto_sign_keypair();$signer=new ConfiguredEd25519CredentialSigner(bin2hex(sodium_crypto_sign_secretkey($keypair)),bin2hex(sodium_crypto_sign_publickey($keypair)));
$keys=static fn(int $actor,string $code,array $scope,string $slot):array=>['signer'=>$signer,'classification'=>'SYNTHETIC_TEST_ONLY','delegation_ref'=>''];
$workflow=new AcademicDocumentWorkflow(new SqlAcademicDocumentRepository($conn),new Rfc8785Canonicalizer(),$keys,AcademicDocumentRenderer::pdf(...));
$fields=['request_type'=>'Điều chỉnh đề tài','reason'=>'Nội dung tổng hợp thử nghiệm','requested_change'=>'Đề nghị xem xét, chưa phê duyệt'];$token=bin2hex(random_bytes(16));
$gradeBefore=fetchOne('SELECT COUNT(*) AS n FROM grades')['n'];
$doc=$workflow->create($student['id'],'BM17',['registration_id'=>$reg],$fields,$token);
verifyCase($doc['status']==='DRAFT' && $doc['revision']===1,'Create real draft');
verifyCase($workflow->view($student['id'],$doc['id'])['payload']['fields']===$doc['payload']['fields'],'Readback identical');
verifyCase($workflow->create($student['id'],'BM17',['registration_id'=>$reg],$fields,$token)['id']===$doc['id'],'Create replay same document');
rejectCase('OBJECT_SCOPE_DENIED',fn()=>$workflow->view($other['id'],$doc['id']));
rejectCase('INVALID_SCOPE',fn()=>$workflow->create($student['id'],'BM17',['registration_id'=>'1x'],$fields,bin2hex(random_bytes(16))));
rejectCase('VERSION_CONFLICT',fn()=>$workflow->edit($student['id'],$doc['id'],2,$fields,bin2hex(random_bytes(16))));
$editToken=bin2hex(random_bytes(16));$doc=$workflow->edit($student['id'],$doc['id'],1,$fields,$editToken);
verifyCase($doc['revision']===2,'Edit increments revision');
verifyCase($workflow->edit($student['id'],$doc['id'],1,$fields,$editToken)['revision']===2,'Edit replay no append');
$pdf=$workflow->download($student['id'],$doc['id']);verifyCase(str_starts_with($pdf,'%PDF-') && strlen($pdf)>2000,'Actual Dompdf PDF');
$signed=$workflow->sign($student['id'],$doc['id'],2,'student',bin2hex(random_bytes(16)));
verifyCase($signed['status']==='SIGNED_APP_DOCUMENT','Demo application signature');
verifyCase($workflow->verify($student['id'],$doc['id'])['status']==='LOCAL_APPLICATION_SIGNATURE_VALID','Ed25519 verify');
rejectCase('SIGNED_DOCUMENT_IMMUTABLE',fn()=>$workflow->edit($student['id'],$doc['id'],3,$fields,bin2hex(random_bytes(16))));
verifyCase(hash('sha256',$workflow->download($student['id'],$doc['id']))===$signed['frozen']['pdf_hash'],'Frozen signed PDF hash');
$teacherDoc=$workflow->create($lecturer['id'],'BM22',['registration_id'=>$reg],[],bin2hex(random_bytes(16)));
rejectCase('OBJECT_SCOPE_DENIED',fn()=>$workflow->view($student['id'],$teacherDoc['id']));
verifyCase(fetchOne('SELECT COUNT(*) AS n FROM grades')['n']===$gradeBefore,'No academic grade writes');

// Force a real MySQL audit INSERT failure (varchar45 overflow), after the
// document INSERT has run. This exercises the production transaction boundary.
$docsBefore=fetchOne('SELECT COUNT(*) AS n FROM documents')['n'];
$auditBefore=fetchOne('SELECT COUNT(*) AS n FROM audit_logs')['n'];
$ipBefore=$_SERVER['REMOTE_ADDR'] ?? null;$_SERVER['REMOTE_ADDR']=str_repeat('x',46);
try{$workflow->create($student['id'],'BM17',['registration_id'=>$reg],$fields,bin2hex(random_bytes(16)));verifyCase(false,'Audit SQL failure raised');}
catch(PDOException $e){verifyCase($e->getCode()==='22001','Real MySQL audit overflow raised');}
finally{if($ipBefore===null)unset($_SERVER['REMOTE_ADDR']);else $_SERVER['REMOTE_ADDR']=$ipBefore;}
verifyCase(fetchOne('SELECT COUNT(*) AS n FROM documents')['n']===$docsBefore,'Audit failure rolls back document INSERT');
verifyCase(fetchOne('SELECT COUNT(*) AS n FROM audit_logs')['n']===$auditBefore,'Audit failure leaves no partial event');
verifyCase(!$conn->inTransaction(),'Rollback ends transaction');
$original=fetchOne('SELECT content FROM documents WHERE id=?',[$doc['id']])['content'];
execute("UPDATE documents SET content=JSON_SET(content,'$.frozen.pdf_base64',?) WHERE id=?",[base64_encode('tampered'),$doc['id']]);
verifyCase($workflow->verify($student['id'],$doc['id'])['status']==='NOT_VERIFIED','Frozen PDF tamper rejected');
rejectCase('SIGNATURE_INVALID',fn()=>$workflow->download($student['id'],$doc['id']));
execute('UPDATE documents SET content=? WHERE id=?',[$original,$doc['id']]);
verifyCase($workflow->verify($student['id'],$doc['id'])['status']==='LOCAL_APPLICATION_SIGNATURE_VALID','Restored exact signed envelope verifies');

// Student read-only visibility: signed BM11 & finalized signed BM25 only (strictly fail-closed for drafts/unfinalized/other students)
$adminActor=$fixture->actor('admin');
$chairActor=$fixture->actor('lecturer');
$secActor=$fixture->actor('lecturer');
$keysWithDeleg=static fn(int $actor,string $code,array $scope,string $slot):array=>['signer'=>$signer,'classification'=>'SYNTHETIC_TEST_ONLY','delegation_ref'=>$slot==='delegated'?'TEST-DELEG-01':''];
$wfRead=new AcademicDocumentWorkflow(new SqlAcademicDocumentRepository($conn),new Rfc8785Canonicalizer(),$keysWithDeleg,AcademicDocumentRenderer::pdf(...));

// 1. BM11: draft hidden from student, signed visible read-only to own student, hidden from other student
$bm11Fields=['purpose'=>'Liên hệ thực tập','recipient'=>'Công ty đối tác','valid_until'=>'2026-12-31'];
$bm11=$wfRead->create($adminActor['id'],'BM11',['registration_id'=>$reg],$bm11Fields,bin2hex(random_bytes(16)));
$extraDocIds[]=(int)$bm11['id'];
rejectCase('OBJECT_SCOPE_DENIED',fn()=>$wfRead->view($student['id'],$bm11['id']));
$bm11Signed=$wfRead->sign($adminActor['id'],$bm11['id'],1,'delegated',bin2hex(random_bytes(16)));
verifyCase($bm11Signed['status']==='SIGNED_APP_DOCUMENT','BM11 signed by delegated manager');
verifyCase($wfRead->view($student['id'],$bm11['id'])['id']===$bm11['id'],'Own student can view signed BM11');
verifyCase(str_starts_with($wfRead->download($student['id'],$bm11['id']),'%PDF-'),'Own student can download signed BM11 PDF');
rejectCase('OBJECT_SCOPE_DENIED',fn()=>$wfRead->view($other['id'],$bm11['id']));
rejectCase('ACTOR_DENIED',fn()=>$wfRead->revise($student['id'],$bm11['id'],bin2hex(random_bytes(16))));

// 2. BM25: signed BM25 hidden before grading_status='finalized', visible read-only after finalized
$regRoundId=(int)(fetchOne('SELECT round_id FROM registrations WHERE id=?',[$reg])['round_id'] ?? $testRoundId);
execute("INSERT INTO defense_councils(council_name,program_type,defense_date,time_slot,room,round_id) VALUES('SYN_COUNCIL_BM25','standard','2026-11-30','07:30 - 11:30','P101',?)",[$regRoundId]);
$extraCouncilId=(int)$conn->lastInsertId();
execute("INSERT INTO defenses(registration_id,council_id,defense_date,location,status,round_id) VALUES(?,?,'2026-11-30 08:00:00','P101','scheduled',?)",[$reg,$extraCouncilId,$regRoundId]);
$extraDefenseId=(int)$conn->lastInsertId();
execute("INSERT INTO defense_council_members(defense_id,lecturer_id,council_role) VALUES(?,?,'Chủ tịch'),(?,?,'Thư ký')",[$extraDefenseId,$chairActor['id'],$extraDefenseId,$secActor['id']]);
$bm25Fields=[
    'opening_time'=>'08:00','attendance'=>'Đủ thành phần','presentation'=>'Sinh viên trình bày tốt',
    'questions_answers'=>'Trả lời đúng trọng tâm','limitations'=>'Cần bổ sung mục lục hình',
    'required_changes'=>'Hoàn thiện định dạng trước khi nộp lưu chiểu','resolution'=>'Đề nghị đạt','closing_time'=>'08:45'
];
$bm25=$wfRead->create($secActor['id'],'BM25',['registration_id'=>$reg],$bm25Fields,bin2hex(random_bytes(16)));
$extraDocIds[]=(int)$bm25['id'];
$bm25Part=$wfRead->sign($chairActor['id'],$bm25['id'],1,'chair',bin2hex(random_bytes(16)));
$bm25Signed=$wfRead->sign($secActor['id'],$bm25['id'],2,'secretary',bin2hex(random_bytes(16)));
verifyCase($bm25Signed['status']==='SIGNED_APP_DOCUMENT','BM25 signed by chair and secretary');
execute("UPDATE registrations SET grading_status='pending' WHERE id=?",[$reg]);
rejectCase('OBJECT_SCOPE_DENIED',fn()=>$wfRead->view($student['id'],$bm25['id']));
execute("UPDATE registrations SET grading_status='finalized' WHERE id=?",[$reg]);
verifyCase($wfRead->view($student['id'],$bm25['id'])['id']===$bm25['id'],'Own student can view signed BM25 after grading finalized');
verifyCase(str_starts_with($wfRead->download($student['id'],$bm25['id']),'%PDF-'),'Own student can download signed BM25 PDF after grading finalized');
$stuListIds=array_column($wfRead->listing($student['id'],['registration_id'=>$reg]),'id');
verifyCase(in_array($bm11['id'],$stuListIds,true) && in_array($bm25['id'],$stuListIds,true) && !in_array($teacherDoc['id'],$stuListIds,true),'Student listing includes signed BM11 & finalized BM25 while excluding BM22');
rejectCase('OBJECT_SCOPE_DENIED',fn()=>$wfRead->view($other['id'],$bm25['id']));
rejectCase('ACTOR_DENIED',fn()=>$wfRead->revise($student['id'],$bm25['id'],bin2hex(random_bytes(16))));
rejectCase('OBJECT_SCOPE_DENIED',fn()=>$wfRead->view($student['id'],$teacherDoc['id']));
} finally {
    if ($extraDefenseId > 0) {
        execute("DELETE FROM defense_council_members WHERE defense_id = ?", [$extraDefenseId]);
        execute("DELETE FROM defenses WHERE id = ?", [$extraDefenseId]);
    }
    if ($extraCouncilId > 0) {
        execute("DELETE FROM defense_councils WHERE id = ?", [$extraCouncilId]);
    }
    foreach ($extraDocIds as $edid) {
        execute("DELETE FROM audit_logs WHERE entity_type='ACADEMIC_DOCUMENT' AND entity_id = ?", [$edid]);
        execute("DELETE FROM documents WHERE id = ?", [$edid]);
    }
    if (isset($doc['id'])) {
        execute("DELETE FROM documents WHERE id = ?", [$doc['id']]);
    }
    if (isset($teacherDoc['id'])) {
        execute("DELETE FROM documents WHERE id = ?", [$teacherDoc['id']]);
    }
    if ($testRoundId > 0) {
        execute("DELETE FROM registration_rounds WHERE id = ?", [$testRoundId]);
    }
    $fixture->cleanup();
}
echo "TOTAL $passed/".($passed+$failed).PHP_EOL;exit($failed?1:0);
