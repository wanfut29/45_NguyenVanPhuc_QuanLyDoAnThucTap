<?php
declare(strict_types=1);
require_once __DIR__.'/../vendor/autoload.php';
require_once __DIR__.'/../config/env.php';

use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
use SmartThesis\Modules\Evaluation\Application\CompleteProjectEvaluation;
use SmartThesis\Modules\Evaluation\Application\VerifyPostDefenseRevision;
use SmartThesis\Modules\Evaluation\Domain\PostFinalizationTrustPortInterface;
use SmartThesis\Modules\Evaluation\Infrastructure\SqlGradeRepository;
use SmartThesis\Modules\Evaluation\Infrastructure\SqlPostDefenseRepository;
use SmartThesis\Modules\Evaluation\Infrastructure\SqlGradeAppealRepository;
use SmartThesis\Modules\Evaluation\Infrastructure\SqlEvaluationTransaction;
use SmartThesis\Modules\Evaluation\Infrastructure\DefenseCouncilGateway;
use SmartThesis\Modules\Evaluation\Infrastructure\RegistrationCompletionGateway;
use SmartThesis\Modules\Trust\Infrastructure\Integration\PostFinalizationTrustAdapter;
use SmartThesis\Modules\Evaluation\Domain\PostDefenseStatus;

if (getenv('BASELINE_ISOLATED_RUNTIME') !== '1' || getenv('DB_HOST') !== 'baseline01_mysql'
    || !str_starts_with(getenv('DB_DATABASE') ?: '', 'baseline_integrate_')) {
    fwrite(STDERR, "BLOCKED: disposable baseline DB required\n"); exit(78);
}
$passed=0; $failed=0; $ids=[]; $students=[];
function h1assert(bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); }
function h1test(string $name, callable $test): void {
    global $passed,$failed;
    try { $test(); $passed++; echo "[PASS] $name\n"; }
    catch (Throwable $error) { $failed++; echo "[FAIL] $name: {$error->getMessage()}\n"; }
}
$db=DatabaseConnection::getInstance();
$observer=new PDO('mysql:host='.getenv('DB_HOST').';dbname='.getenv('DB_DATABASE').';charset=utf8mb4',getenv('DB_USERNAME'),getenv('DB_PASSWORD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$topic=(int)$db->fetchOne('SELECT id FROM topics ORDER BY id LIMIT 1')['id'];
$grade=new SqlGradeRepository($db); $post=new SqlPostDefenseRepository($db); $appeal=new SqlGradeAppealRepository($db);
$tx=new SqlEvaluationTransaction($db); $defense=new DefenseCouncilGateway(); $completion=new RegistrationCompletionGateway();
function h1fixture(string $grading='finalized',string $revision='not_required'): int {
    global $db,$topic,$ids,$students;
    $name='h1_synthetic_'.bin2hex(random_bytes(6));
    $db->execute("INSERT INTO users (username,password,full_name,email,role,account_status) VALUES (?,'test-only','Synthetic H1',?,'student','active')",[$name,$name.'@test.invalid']);
    $student=$db->lastInsertId();$students[]=$student;
    $db->execute("INSERT INTO registrations (student_id,topic_id,lecturer_id,status,grading_status,post_defense_status) VALUES (?,?,1900002,'approved',?,?)",[$student,$topic,$grading,$revision]);
    $id=$db->lastInsertId();$ids[]=$id;
    $db->execute("INSERT INTO grades (registration_id,type,final_score) VALUES (?,'thesis',8.0)",[$id]);return $id;
}
final class H1TrustSpy implements PostFinalizationTrustPortInterface {
    public int $calls=0; public bool $committed=false;
    public function __construct(private PDO $observer,private DatabaseConnection $db,private string $mode='throw') {}
    public function finalize(int $id): array {
        $this->calls++;
        $s=$this->observer->prepare('SELECT status,grading_status FROM registrations WHERE id=?');$s->execute([$id]);$r=$s->fetch(PDO::FETCH_ASSOC);
        $this->committed=!$this->db->inTransaction() && $r['status']==='completed' && $r['grading_status']==='finalized';
        if (!$this->committed) throw new LogicException('Trust observed uncommitted Core');
        if ($this->mode==='throw') throw new Error('Deliberate Trust provider failure');
        return ['success'=>false,'status'=>'DB_PERSISTENCE_FAILED'];
    }
}
function h1complete(PostFinalizationTrustPortInterface $port): CompleteProjectEvaluation {
    global $grade,$post,$appeal,$tx,$defense,$completion;
    return new CompleteProjectEvaluation($grade,$post,$appeal,$tx,$defense,$completion,$port);
}
try {
    h1test('Core commit visible on independent SQL connection before Trust; Throwable isolated',function()use($observer,$db){
        $id=h1fixture();$spy=new H1TrustSpy($observer,$db);
        $result=h1complete($spy)->execute($id,1,['admin']);
        h1assert($result->isSuccess()&&$spy->calls===1&&$spy->committed,'Core/Trust ordering or failure isolation broken');
        h1assert($db->fetchOne('SELECT status FROM registrations WHERE id=?',[$id])['status']==='completed','Core rolled back');
    });
    h1test('Trust unsuccessful result cannot undo Core',function()use($observer,$db){
        $id=h1fixture();$spy=new H1TrustSpy($observer,$db,'result');
        h1assert(h1complete($spy)->execute($id,1,['secretary'])->isSuccess()&&$spy->committed,'Trust result became authoritative');
    });
    h1test('Unauthorized actor causes zero Trust calls and no Core transition',function()use($observer,$db){
        $id=h1fixture();$spy=new H1TrustSpy($observer,$db);
        h1assert(!h1complete($spy)->execute($id,1900001,['student'])->isSuccess()&&$spy->calls===0,'Unauthorized Trust call');
        h1assert($db->fetchOne('SELECT status FROM registrations WHERE id=?',[$id])['status']==='approved','Unauthorized Core mutation');
    });
    h1test('Unfinalized grade causes zero Trust calls',function()use($observer,$db){
        $id=h1fixture('pending');$spy=new H1TrustSpy($observer,$db);
        h1assert(!h1complete($spy)->execute($id,1,['admin'])->isSuccess()&&$spy->calls===0,'Unfinalized fact issued');
    });
    h1test('Nested post-defense workflow invokes Trust once after outer completion',function()use($observer,$db,$grade,$post,$appeal,$tx,$defense,$completion){
        $id=h1fixture('finalized','submitted');$spy=new H1TrustSpy($observer,$db);
        $result=(new VerifyPostDefenseRevision($post,$grade,$appeal,$tx,$defense,$completion,$spy))->execute($id,1,['admin'],PostDefenseStatus::VERIFIED);
        h1assert($result->isSuccess()&&$spy->calls===1&&$spy->committed,'Nested workflow hook lost or invoked before commit');
        h1assert($db->fetchOne('SELECT post_defense_status FROM registrations WHERE id=?',[$id])['post_defense_status']==='verified','Revision fact lost');
    });
    h1test('Production Trust adapter rejects active Core transaction',function()use($db){
        $id=h1fixture();$db->beginTransaction();$caught=false;
        try {(new PostFinalizationTrustAdapter())->finalize($id);} catch(LogicException $e){$caught=str_contains($e->getMessage(),'committed academic fact');}
        finally {$db->rollBack();}
        h1assert($caught,'Adapter accepted an uncommitted fact');
    });
    h1test('Actual successor adapter preserves stored unavailable evidence and idempotency',function()use($db){
        $id=h1fixture();$db->execute("UPDATE registrations SET status='completed' WHERE id=?",[$id]);
        // Ephemeral synthetic test keys only, never persisted or printed.
        $pair=sodium_crypto_sign_keypair();
        putenv('TRUST_ED25519_SECRET_KEY_HEX='.bin2hex(sodium_crypto_sign_secretkey($pair)));
        putenv('TRUST_ED25519_PUBLIC_KEY_HEX='.bin2hex(sodium_crypto_sign_publickey($pair)));
        putenv('TRUST_CREDENTIAL_REFERENCE_KEY='.bin2hex(random_bytes(32)));
        putenv('TSA_URL=https://127.0.0.1:9/tsr');
        putenv('TSA_TRUST_ANCHORS=/etc/ssl/certs/ca-certificates.crt');
        $adapter=new PostFinalizationTrustAdapter();$first=$adapter->finalize($id);
        h1assert(($first['status']??'')==='ISSUED_TIMESTAMP_UNAVAILABLE','Unavailable TSA evidence not persisted: '.json_encode($first));
        $before=$db->fetchOne('SELECT file_hash,timestamp_token,proof_signature FROM tsa_records WHERE registration_id=?',[$id]);
        h1assert(json_decode($before['timestamp_token'],true)['status']==='UNAVAILABLE','False VERIFIED evidence');
        $second=$adapter->finalize($id);$after=$db->fetchOne('SELECT file_hash,timestamp_token,proof_signature FROM tsa_records WHERE registration_id=?',[$id]);
        h1assert(($second['status']??'')==='ALREADY_ISSUED'&&$before===$after,'Stored evidence changed on retry');
    });
    h1test('Missing signing/reference configuration stays unavailable with no fabricated evidence',function()use($db){
        $id=h1fixture();$db->execute("UPDATE registrations SET status='completed' WHERE id=?",[$id]);
        putenv('TRUST_ED25519_SECRET_KEY_HEX');putenv('TRUST_ED25519_PUBLIC_KEY_HEX');putenv('TRUST_CREDENTIAL_REFERENCE_KEY');
        $result=(new PostFinalizationTrustAdapter())->finalize($id);
        h1assert(($result['status']??'')==='ISSUANCE_UNAVAILABLE','Unconfigured issuer did not fail closed');
        h1assert($db->fetchOne('SELECT id FROM tsa_records WHERE registration_id=?',[$id])===null,'Unconfigured issuer fabricated stored evidence');
        h1assert($db->fetchOne('SELECT status FROM registrations WHERE id=?',[$id])['status']==='completed','Missing Trust config changed Core');
    });
    h1test('Presentation wires successor port in every production completion entry',function(){
        $s=file_get_contents(__DIR__.'/../modules/Evaluation/Presentation/EvaluationBridge.php');
        h1assert(substr_count($s,'new PostFinalizationTrustAdapter()')===3,'Production completion/verification/toggle port wiring missing');
    });
} finally {
    if($db->inTransaction())$db->rollBack();
    foreach($ids as $id){$db->execute('DELETE FROM tsa_records WHERE registration_id=?',[$id]);$db->execute('DELETE FROM grades WHERE registration_id=?',[$id]);$db->execute('DELETE FROM registrations WHERE id=?',[$id]);}
    foreach($students as $id)$db->execute('DELETE FROM users WHERE id=?',[$id]);
}
echo "SUCCESSOR_SUMMARY passed=$passed failed=$failed\n";
exit($failed===0?0:1);
