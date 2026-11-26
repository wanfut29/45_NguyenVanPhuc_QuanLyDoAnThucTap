<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli' || getenv('APP_ENV')!=='test' || !in_array(getenv('DB_NAME'), ['domain_capability_fixture', 'st_cert_faculty_twin_demo_20261102'], true)) exit(77);
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/fixtures/regulation_assessment_fixture.php';
use SmartThesis\Modules\Identity\Infrastructure\SqlEnterpriseAuthority;
use SmartThesis\Modules\Registration\Infrastructure\SqlEnterpriseInternshipWorkflow;
use SmartThesis\Modules\Profile\Infrastructure\SqlAcademicCredentialRepository;
use SmartThesis\Modules\Trust\Infrastructure\Canonicalization\Rfc8785Canonicalizer;
use SmartThesis\Modules\Trust\Infrastructure\Signing\ConfiguredEd25519CredentialSigner;
if (!in_array($conn->query('SELECT DATABASE()')->fetchColumn(), ['domain_capability_fixture', 'st_cert_faculty_twin_demo_20261102'], true)) exit(77);
$results=[];
function dcAssert(bool $ok): void {if (!$ok) throw new RuntimeException('assertion failed');}
function dcDeny(callable $f): void {try {$f();} catch (DomainException $e) {return;} throw new RuntimeException('expected denial');}
function dcTest(string $id,callable $f): void {global $results;try {$f();$results[]=['id'=>$id,'status'=>'PASS'];} catch (Throwable $e) {$results[]=['id'=>$id,'status'=>'FAIL','reason'=>$e->getMessage()];}}
// Exact disposable fixture cleanup before and after execution.
$cleanupDomainRepair = static function () use ($conn): void {
 foreach ([
  "DELETE FROM academic_assessment_records WHERE registration_id IN (880011,880012)",
  "DELETE FROM research_achievements WHERE registration_id IN (880011,880012)",
  "DELETE FROM academic_credentials WHERE registration_id IN (880011,880012)",
  "DELETE FROM enterprise_weekly_reports WHERE internship_id IN (SELECT id FROM enterprise_internships WHERE registration_id=880011)",
  "DELETE FROM enterprise_evaluations WHERE internship_id IN (SELECT id FROM enterprise_internships WHERE registration_id=880011)",
  "DELETE FROM submissions WHERE internship_id IN (SELECT id FROM enterprise_internships WHERE registration_id=880011) OR registration_id IN (880011,880012)",
  "DELETE FROM enterprise_internships WHERE registration_id=880011",
  "DELETE FROM grades WHERE registration_id IN (880011,880012)",
  "DELETE FROM registrations WHERE id IN (880011,880012)",
  "DELETE FROM topic_applications WHERE id IN (880021,880022)",
  "DELETE FROM enterprise_topics WHERE id IN (880031,880032)",
  "DELETE FROM topic_offerings WHERE topic_id IN (880041,880042)",
  "DELETE FROM topics WHERE id IN (880041,880042)",
  "DELETE FROM enterprise_memberships WHERE account_id IN (880003,880004)",
  "DELETE FROM enterprises WHERE id IN (880003,880051,880052)",
  "DELETE FROM notifications WHERE user_id BETWEEN 880001 AND 880009",
  "DELETE FROM audit_logs WHERE user_id IN (880001,880008,880009) OR entity_id IN (880011,880012)",
  "DELETE FROM users WHERE id BETWEEN 880001 AND 880009 OR username LIKE 'test_eval_assessor_%'"
 ] as $sql) { try { $conn->exec($sql); } catch (\Throwable) {} }
};
$cleanupDomainRepair();
register_shutdown_function($cleanupDomainRepair);
$roles=[1=>'admin',2=>'lecturer',3=>'enterprise',4=>'enterprise',5=>'student',6=>'student',7=>'it_admin',8=>'secretary',9=>'dean'];
$s=$conn->prepare("INSERT INTO users(id,username,password,full_name,email,role,is_active,account_status) VALUES(?,?,?,?,?,?,1,'active')");
foreach ($roles as $n=>$role) $s->execute([880000+$n,'DC_SYN_'.$n,password_hash('DISPOSABLE_TEST_ONLY',PASSWORD_DEFAULT),'SYNTHETIC '.$role,'dc'.$n.'@example.test',$role]);
$conn->exec("INSERT INTO enterprises(id,name,tax_code,email,is_verified) VALUES (880003,'Coincidence not ownership','DC_COINCIDE','dc3@example.test',1),(880051,'DC_COMPANY_A','DC_A','dc_a@example.test',1),(880052,'DC_COMPANY_B','DC_B','dc_b@example.test',1)");
$conn->exec("INSERT INTO topics(id,lecturer_id,title,description,type,status,approval_status) VALUES (880041,880002,'Synthetic internship','Synthetic academic content','internship','open','approved'),(880042,880002,'Synthetic thesis','Synthetic academic content','thesis','open','approved')");
$conn->exec("INSERT INTO registrations(id,student_id,topic_id,lecturer_id,status,outline_status,start_date) VALUES (880011,880005,880041,880002,'approved','approved','2026-09-01'),(880012,880006,880042,880002,'pending','none',NULL)");
$conn->exec("INSERT INTO enterprise_topics(id,enterprise_id,title,status,audit_status) VALUES(880031,880051,'Synthetic opportunity A','active','approved'),(880032,880052,'Synthetic opportunity B','active','approved')");
$conn->exec("INSERT INTO topic_applications(id,student_id,topic_id,lecturer_id) VALUES(880021,880005,880031,880002),(880022,880006,880032,880002)");
$auth=new SqlEnterpriseAuthority($conn);$flow=new SqlEnterpriseInternshipWorkflow($conn);
dcTest('APPLICATION production student applies own registration',function()use($conn,$flow){
 $conn->exec('DELETE FROM topic_applications WHERE id=880021');
 $app=$flow->apply(880005,880011,880031);
 $conn->prepare('UPDATE topic_applications SET id=880021 WHERE id=?')->execute([$app]);
});
dcTest('APPLICATION another student cannot use own registration',fn()=>dcDeny(fn()=>$flow->apply(880006,880011,880031)));

$canonical=new Rfc8785Canonicalizer();$cr=new SqlAcademicCredentialRepository($conn,$canonical);
$pair=sodium_crypto_sign_seed_keypair(hash('sha256','DOMAIN_REPAIR_TEST_KEY_ONLY',true));
$signer=new ConfiguredEd25519CredentialSigner(bin2hex(sodium_crypto_sign_secretkey($pair)),bin2hex(sodium_crypto_sign_publickey($pair)));
dcTest('B2B-02 ID coincidence denied',fn()=>dcDeny(fn()=>$auth->resolve(880003)));
dcTest('B2B-03 email coincidence denied',fn()=>dcDeny(fn()=>$auth->ownEnterprise(880003,880003)));
dcTest('B2B-08 missing membership denied',fn()=>dcDeny(fn()=>$auth->resolve(880004)));
dcTest('BIND student cannot self bind',fn()=>dcDeny(fn()=>$auth->bind(880005,880003,880051)));
dcTest('BIND academic binds explicit accounts',function()use($auth){$auth->bind(880001,880003,880051);$auth->bind(880001,880004,880052);});
dcTest('VERIFY student cannot verify company',fn()=>dcDeny(fn()=>$auth->verifyEnterprise(880005,880051,true)));
dcTest('VERIFY revoked company denies fresh context',function()use($auth){$auth->verifyEnterprise(880001,880051,false);dcDeny(fn()=>$auth->resolve(880003));$auth->verifyEnterprise(880001,880051,true);});
dcTest('B2B-01 valid own profile',fn()=>dcAssert($auth->ownEnterprise(880003,880051)->enterpriseId===880051));
dcTest('B2B-04 caller enterprise ID cannot grant access',fn()=>dcDeny(fn()=>$auth->ownEnterprise(880003,880052)));
dcTest('B2B-05 another enterprise application denied',fn()=>dcDeny(fn()=>$auth->ownApplication(880003,880022)));
dcTest('B2B-07 inactive mapping denied',function()use($conn,$auth){$conn->exec("UPDATE enterprise_memberships SET status='inactive' WHERE account_id=880003");dcDeny(fn()=>$auth->resolve(880003));$conn->exec("UPDATE enterprise_memberships SET status='active' WHERE account_id=880003");});
dcTest('BIND ambiguous membership denied',fn()=>dcDeny(fn()=>$auth->bind(880001,880003,880052)));
dcTest('B2B-12 fresh server identity rejects forged role',fn()=>dcDeny(fn()=>$auth->resolve(880005)));
dcTest('FLOW enterprise accepts only own application',fn()=>$flow->decide(880003,880021,'approved','Synthetic acceptance'));
dcTest('FLOW enterprise cannot academic-confirm',fn()=>dcDeny(fn()=>$flow->confirm(880003,880021,880011,'2026-09-01','2026-11-30')));
$id=0;
dcTest('FLOW academic confirmation links same story',function()use($flow,&$id){$id=$flow->confirm(880002,880021,880011,'2026-09-01','2026-11-30');dcAssert($id>0);});
dcTest('B2B-09 assigned own internship visible',fn()=>dcAssert((int)$auth->ownInternship(880003,$id)['student_id']===880005));
dcTest('B2B-11 unassigned student denied',fn()=>dcDeny(fn()=>$flow->start(880006,$id,'2026-10-06')));
dcTest('FLOW cannot start before period',fn()=>dcDeny(fn()=>$flow->start(880005,$id,'2026-08-01')));
dcTest('FLOW assigned student starts',fn()=>$flow->start(880005,$id,'2026-10-06'));
dcTest('LOG assigned student own log',fn()=>$flow->log(880005,$id,1,'Synthetic work','Synthetic outcome','2026-10-06'));
dcTest('LOG another student denied',fn()=>dcDeny(fn()=>$flow->log(880006,$id,2,'Synthetic','Synthetic','2026-10-06')));
dcTest('LOG future week denied',fn()=>dcDeny(fn()=>$flow->log(880005,$id,99,'Synthetic','Synthetic','2026-10-06')));
dcTest('LOG duplicate week denied',fn()=>dcDeny(fn()=>$flow->log(880005,$id,1,'Synthetic','Synthetic','2026-10-06')));
$scores=array_fill(1,13,8);
dcTest('B2B-06 other enterprise evaluation denied',fn()=>dcDeny(fn()=>$flow->evaluate(880004,$id,$scores,'PRIVATE B')));
dcTest('EVALUATION before final report denied',fn()=>dcDeny(fn()=>$flow->evaluate(880003,$id,$scores,'Synthetic')));
dcTest('SUBMISSION production repository keeps academic link',function()use($conn,$id){
 $db=\SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance();
 $guard=new \SmartThesis\Modules\Submission\Infrastructure\SqlInternshipSubmissionAuthorization($conn);
 $guard->assertCanSubmit(880005,$id,null);
 $repo=new \SmartThesis\Modules\Submission\Infrastructure\SqlSubmissionRepository($db);
 $sub=$repo->saveInternshipSubmission($id,null,'synthetic-only.zip','synthetic.zip','Engineering fixture; external notarization NOT_EXECUTED');
 $repo->updateInternshipStatus($id,null);
 dcAssert((int)$conn->query('SELECT registration_id FROM submissions WHERE id='.(int)$sub)->fetchColumn()===880011);
});
dcTest('SUBMISSION different student denied',fn()=>dcDeny(fn()=>(new \SmartThesis\Modules\Submission\Infrastructure\SqlInternshipSubmissionAuthorization($conn))->assertCanSubmit(880006,$id,null)));
dcTest('B2B-10 valid enterprise eligible evaluation',fn()=>dcAssert($flow->evaluate(880003,$id,$scores,'DC_PRIVATE_EVALUATION_A')===8.0));
dcTest('EVALUATION not academic finalization',fn()=>dcAssert($conn->query('SELECT grading_status FROM registrations WHERE id=880011')->fetchColumn()==='pending'));
dcTest('EVALUATION repeat denied',fn()=>dcDeny(fn()=>$flow->evaluate(880003,$id,$scores,'Repeated')));
dcTest('COMPLETION before academic finalization denied',fn()=>dcDeny(fn()=>$flow->syncCompletion(880008,$id)));
dcTest('CRD-01 pending academic record cannot issue',fn()=>dcDeny(fn()=>$cr->change(880008,880012,'issue',$signer)));
dcTest('CRD NOT_ELIGIBLE persists',fn()=>dcAssert($cr->change(880008,880012,'initialize')['status']==='NOT_ELIGIBLE'));
dcTest('CRD-02 BUILDING not public',function()use($cr){$c=$cr->change(880008,880011,'build');dcAssert($c['status']==='BUILDING' && $cr->publicVerify(str_repeat('a',64))===null);});
dcTest('CRD-03 student cannot self confirm',fn()=>dcDeny(fn()=>$cr->change(880005,880011,'confirm')));
dcTest('CRD incomplete grade cannot confirm',fn()=>dcDeny(fn()=>$cr->change(880008,880011,'confirm')));
dcTest('FINAL REVIEW production lecturer approves linked B2B report',function(){
 $r=\SmartThesis\Modules\Submission\Presentation\SubmissionBridge::reviewFinalThesis(880011,880002,'approve');dcAssert($r->isSuccess());
});
$conn->exec("UPDATE registrations SET post_defense_status='not_required' WHERE id=880011");
dcTest('GRADE production academic lecturer records',function(){
    $r=prepareRegulationAssessmentFixture(880011,880009,880008,8.0);
    dcAssert($r->isSuccess());
});
dcTest('GRADE enterprise cannot finalize',function(){
    $r=\SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge::finalizeGrade(880011,880003,['secretary']);dcAssert($r->isFailure());
});
dcTest('GRADE production secretary finalizes',function(){
    $r=\SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge::finalizeGrade(880011,880008,['secretary']);dcAssert($r->isSuccess());
});
dcTest('GRADE finalized is immutable',function(){
    $r=\SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge::recordGrade(880011,880002,['lecturer'],9,9,9,9,9,9,9,'Forbidden overwrite');dcAssert($r->isFailure());
});
dcTest('ACADEMIC complete production use case without external Trust',function(){
    $db=\SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance();
    $useCase=new \SmartThesis\Modules\Evaluation\Application\CompleteProjectEvaluation(
        new \SmartThesis\Modules\Evaluation\Infrastructure\SqlGradeRepository($db),
        new \SmartThesis\Modules\Evaluation\Infrastructure\SqlPostDefenseRepository($db),
        new \SmartThesis\Modules\Evaluation\Infrastructure\SqlGradeAppealRepository($db),
        new \SmartThesis\Modules\Evaluation\Infrastructure\SqlEvaluationTransaction($db),
        new \SmartThesis\Modules\Evaluation\Infrastructure\DefenseCouncilGateway(),
        new \SmartThesis\Modules\Evaluation\Infrastructure\RegistrationCompletionGateway());
    dcAssert($useCase->execute(880011,880008,['secretary'])->isSuccess());
});
dcTest('COMPLETION product gateway synchronizes linked internship',fn()=>dcAssert($conn->query('SELECT status FROM enterprise_internships WHERE registration_id=880011')->fetchColumn()==='completed'));
dcTest('COMPLETION sync requires fresh academic authority',fn()=>dcDeny(fn()=>$flow->syncCompletion(880005,$id)));
dcTest('COMPLETION sync finalized academic facts',fn()=>$flow->syncCompletion(880008,$id));
dcTest('LOG completed student cannot append',fn()=>dcDeny(fn()=>$flow->log(880005,$id,2,'Synthetic','Synthetic','2026-10-06')));
dcTest('CRD-04 academic confirmation',fn()=>dcAssert($cr->change(880008,880011,'confirm')['status']==='GRADUATION_CONFIRMED'));
dcTest('CRD signer missing fails without state loss',function()use($cr){dcDeny(fn()=>$cr->change(880008,880011,'issue'));dcAssert($cr->view(880008,880011)['status']==='GRADUATION_CONFIRMED');});
$issued=[];
dcTest('CRD-05 issue freezes snapshot version',function()use($cr,$signer,&$issued){$issued=$cr->change(880008,880011,'issue',$signer);dcAssert($issued['status']==='ISSUED' && (int)$issued['version']===1);});
dcTest('CRD issued before active not public',fn()=>dcAssert($cr->publicVerify($issued['verification_id'])===null));
dcTest('CRD-06 issued becomes active',fn()=>dcAssert($cr->change(880008,880011,'activate')['status']==='ACTIVE'));
dcTest('CRD-07 personal edits cannot rewrite snapshot',function()use($conn,$cr,$issued){$conn->exec("UPDATE users SET full_name='EDITED PERSONAL ONLY',skills='SELF_DECLARED PHP' WHERE id=880005");dcAssert($cr->view(880005,880011)['snapshot_hash']===$issued['snapshot_hash']);});
dcTest('CRD-08 public projection excludes private fields',function()use($cr,$issued){$p=$cr->publicVerify($issued['verification_id']);dcAssert($p!==null && $p['track']==='INTERNSHIP');foreach(['snapshot','student_id','full_name','final_score','topic_title','registration_ref','skills'] as $key)dcAssert(!array_key_exists($key,$p));});
dcTest('CRD-09 invalid token not found',fn()=>dcAssert($cr->publicVerify('880005')===null));
dcTest('CRD cross-student private access denied',fn()=>dcDeny(fn()=>$cr->view(880006,880011)));
dcTest('CRD student self issuance denied',fn()=>dcDeny(fn()=>$cr->change(880005,880011,'issue',$signer)));
dcTest('CRD-10 no blockchain dependency',fn()=>dcAssert($cr->publicVerify($issued['verification_id'])['blockchain']==='NOT_ASSERTED'));
$db=\SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance();
$reader=new \SmartThesis\Modules\Trust\Infrastructure\Persistence\SqlFinalizedAcademicFactReader($db,str_repeat('t',32));
dcTest('TRUST internship must never issue as thesis',fn()=>dcAssert($reader->findEligibleFact('THESIS_COMPLETION','880011')===null));
dcTest('TRUST finalized internship distinct type',fn()=>dcAssert($reader->findEligibleFact('INTERNSHIP_COMPLETION','880011')->academicFactType==='INTERNSHIP_COMPLETION'));
dcTest('TRUST unfinalized thesis denied',fn()=>dcAssert($reader->findEligibleFact('THESIS_COMPLETION','880012')===null));
dcTest('TRUST frozen credential projection',fn()=>dcAssert($reader->findEligibleFact('ACADEMIC_CREDENTIAL',(string)$issued['id'])->academicFactType==='ACADEMIC_CREDENTIAL'));
dcTest('TRUST typed issuance signature and Merkle',function()use($reader,$canonical,$signer,$issued){
    $issuer=new \SmartThesis\Modules\Trust\Application\IssueCredential($reader,$canonical,$signer,'urn:smart-thesis:issuer:synthetic-domain-test');
    $verify=new \SmartThesis\Modules\Trust\Application\VerifyCredential($canonical,$signer,'urn:smart-thesis:issuer:synthetic-domain-test');
    $leaves=[];
    foreach (['INTERNSHIP_COMPLETION'=>'880011','ACADEMIC_CREDENTIAL'=>(string)$issued['id']] as $type=>$ref) {
        $c=$issuer->issue($type,$ref,'2026-10-06T12:00:00Z');dcAssert($c['success']);dcAssert($verify->verify($c['credential'])['valid']);$leaves[]=$c['credential']['envelope']['payload_hash'];
    }
    $tree=new \SmartThesis\Modules\Trust\Domain\Model\MerkleTree($leaves);
    foreach ($leaves as $n=>$leaf) dcAssert($tree->getProof($n)->verify());
});
dcTest('PROFILE linked B2B and academic registration are one story',function(){
 $r=\SmartThesis\Modules\Profile\Presentation\ProfileBridge::getElectronicAcademicProfile(880005,'student',880005);dcAssert($r->isSuccess());
 $s=$r->getData()->sections();dcAssert($s['graduation_path']['value']==='INTERNSHIP' && $s['internship']['grading_status']==='finalized');
});
dcTest('PROFILE existing view renders persisted lifecycle truthfully',function(){
 $r=\SmartThesis\Modules\Profile\Presentation\ProfileBridge::getElectronicAcademicProfile(880005,'student',880005);
 $html=\SmartThesis\Modules\Profile\Presentation\ElectronicProfileView::render($r->getData(),false,\SmartThesis\Modules\Profile\Presentation\AcademicCredentialBridge::ownerCredentials(880005));
 dcAssert(str_contains($html,'data-lifecycle="ACTIVE"') && !str_contains($html,'Chưa có nguồn xác nhận vòng đời'));
});
$passed=count(array_filter($results,fn($r)=>$r['status']==='PASS'));
echo json_encode(['classification'=>'SQL_BACKED','passed'=>$passed,'total'=>count($results),'results'=>$results,'external_requests'=>0,'grading_flow'=>'PRODUCTION_RECORD_FINALIZE_COMPLETE_USE_CASES'],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)."\n";
exit($passed===count($results)?0:1);
