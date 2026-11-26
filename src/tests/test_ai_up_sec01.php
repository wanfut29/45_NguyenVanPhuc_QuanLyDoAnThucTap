<?php
declare(strict_types=1);
/** CLI-only disposable MySQL + owned localhost Apache security harness. No real AI. */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('RESOURCE_ACCESS_DENIED'); }
if (getenv('AI_SEC_DB_OWNER') !== 'TEST_DISPOSABLE'
    || getenv('DB_NAME') !== 'ai_up_sec01_fixture' || getenv('DB_HOST') !== 'localhost') {
    fwrite(STDERR, "TEST_DATABASE_UNAVAILABLE_FOR_MANDATORY_SECURITY_CHECK\n"); exit(77);
}
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../services/AiProductDisclosureScope.php';
require_once __DIR__ . '/../services/AiPayloadProjection.php';
require_once __DIR__ . '/../services/AITalentHunterService.php';
require_once __DIR__ . '/../controllers/EnterpriseTopicController.php';
require_once __DIR__ . '/../includes/AiService.php';
use SmartThesis\Modules\Identity\Domain\UserIdentity;
use SmartThesis\Modules\Identity\Domain\Role;
use SmartThesis\Modules\Intelligence\Domain\Port\EmbeddingPortInterface;
use SmartThesis\Modules\Intelligence\Domain\Model\EmbeddingVector;
use SmartThesis\Modules\Intelligence\Presentation\IntelligenceBridge;
use SmartThesis\Modules\Intelligence\Infrastructure\Persistence\SqlAuthorizedTopicCandidateSource;
use SmartThesis\Modules\Intelligence\Infrastructure\Lexical\Bm25TopicSearchIndex;
use SmartThesis\Modules\Intelligence\Infrastructure\Lexical\TfIdfTopicSearchIndex;
use SmartThesis\Modules\Intelligence\Application\RetrieveRelevantTopics;

if ($conn->query('SELECT DATABASE()')->fetchColumn() !== 'ai_up_sec01_fixture') {
    fwrite(STDERR, "DB_OWNER_MISMATCH\n"); exit(77);
}
$results = [];
$httpTrace = [];
$activeCase = null;
function secAssert(bool $ok, string $message = 'assertion failed'): void {
    if (!$ok) { throw new RuntimeException($message); }
}
function secTest(string $group, string $id, callable $test): void {
    global $results, $activeCase;
    $activeCase = $id;
    try { $test(); $results[] = ['group'=>$group,'id'=>$id,'status'=>'PASS']; }
    catch (Throwable $e) { $results[] = ['group'=>$group,'id'=>$id,'status'=>'FAIL','error'=>$e->getMessage()]; }
}
function secDenied(callable $call, ?string $code = null): void {
    try { $call(); } catch (DomainException $e) {
        if ($code !== null) { secAssert($e->getMessage() === $code, 'wrong safe denial'); }
        return;
    }
    throw new RuntimeException('expected denial');
}
function secActor(int $id, string $role): void {
    $_SESSION = ['user_id'=>$id,'username'=>'sec_fixture_'.$id,'role'=>$role,
        'full_name'=>'SecName'.$id,'account_status_checked'=>time(), 'csrf_token'=>str_repeat('a',64), '_csrf'=>['csrf_token'=>str_repeat('a',64)]];
}
function secScope(int $id = 101, string $role = 'student'): AiProductDisclosureScope {
    global $conn; secActor($id,$role); return AiProductDisclosureScope::fromServerSession($conn);
}
final class SecRecordingEmbeddingPort implements EmbeddingPortInterface {
    public int $invocations = 0;
    public function generateEmbedding(string $text, int $dimension = 768): EmbeddingVector {
        $this->invocations++; throw new LogicException('UNEXPECTED_PORT_INVOCATION');
    }
    public function generateBatchEmbeddings(array $texts, int $dimension = 768): array {
        $this->invocations++; throw new LogicException('UNEXPECTED_PORT_INVOCATION');
    }
    public function getModelCode(): string { return 'SEC_TEST_SPY_NOT_A_MODEL'; }
    public function getProviderName(): string { return 'TEST_SPY'; }
    public function getProviderMetadata(): array { return ['evidence_type'=>'SIMULATION']; }
}
$spy = new SecRecordingEmbeddingPort();

// Refuse to reuse a populated fixture; fresh isolated databases need no FK bypass.
if ((int)$conn->query('SELECT @@FOREIGN_KEY_CHECKS')->fetchColumn() !== 1) {
    fwrite(STDERR,"FOREIGN_KEYS_REQUIRED\n"); exit(78);
}
foreach (['audit_logs','ai_feedbacks','ai_suggestions','topic_applications','enterprise_internships','registrations','enterprise_topics','topics','enterprises','users'] as $table) {
    if ((int)$conn->query('SELECT COUNT(*) FROM '.$table)->fetchColumn() !== 0) {
        fwrite(STDERR,"EMPTY_OWNED_SECURITY_FIXTURE_REQUIRED\n"); exit(78);
    }
}
$stmt=$conn->prepare('INSERT INTO users (id,username,password,full_name,email,phone,role,skills,expertise_vector,gpa,thesis_eligible) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
foreach ([101=>'student',102=>'student',201=>'lecturer',202=>'lecturer',301=>'admin',302=>'dean',303=>'secretary',304=>'it_admin',701=>'enterprise',702=>'enterprise'] as $id=>$role) {
    $stmt->execute([$id,'sec_fixture_'.$id,password_hash('test-only-not-a-real-login',PASSWORD_DEFAULT),
        'SecName'.$id,'sec'.$id.'@example.invalid','0000000000',$role,'php, sql','[1,0]',3.7,1]);
}
$stmt=$conn->prepare('INSERT INTO enterprises (id,name,tax_code,email,is_verified) VALUES (?,?,?,?,1)');
foreach ([701,702] as $id) { $stmt->execute([$id,'SecEnterprise'.$id,'SEC-TAX-'.$id,'enterprise'.$id.'@example.invalid']); }
$stmt=$conn->prepare('INSERT INTO topics (id,title,description,lecturer_id,status,approval_status,deleted_at) VALUES (?,?,?,?,?,?,?)');
foreach ([[1001,'SQL systems','Relational SQL query optimization',201,'open','approved',null],
 [1002,'Hidden SQL','Private SQL noise',201,'open','pending',null],
 [1003,'Deleted SQL','Deleted private SQL',201,'open','approved','2026-01-01 00:00:00'],
 [1004,'Closed SQL','Closed private SQL',201,'closed','approved',null],
 [1006,'Architecture','Distributed patterns',202,'open','approved',null]] as $row) { $stmt->execute($row); }
$stmt=$conn->prepare('INSERT INTO enterprise_topics (id,enterprise_id,title,description,skill_requirements,skills_vector) VALUES (?,?,?,?,?,?)');
foreach ([2001=>701,2002=>702] as $id=>$owner) { $stmt->execute([$id,$owner,'SecPosition'.$id,'Fixture only','sql','[1,0]']); }
$conn->exec('INSERT INTO topic_applications (id,topic_id,student_id,lecturer_id) VALUES (9001,2001,101,201)');

// Mandatory IDOR matrix; real queries and live relationship revocation.
secTest('IDOR','IDOR-01',function(){ $s=secScope(); $s->requireStudentSelf(101); secAssert($s->visibleTopic(1001)['id']==1001); });
secTest('IDOR','IDOR-02',fn()=>secDenied(fn()=>secScope()->requireStudentSelf(102)));
secTest('IDOR','IDOR-03',function()use($conn){ secActor(701,'enterprise'); secDenied(fn()=>(new AITalentHunterService($conn))->findMatchingStudents(2002)); });
secTest('IDOR','IDOR-04',fn()=>secDenied(fn()=>secScope(201,'lecturer')->ownedTopic(1006)));
secTest('IDOR','IDOR-05',function(){ $_POST['enterprise_id']=702; secDenied(fn()=>secScope(701,'enterprise')->requireEnterpriseContext()); unset($_POST['enterprise_id']); });
secTest('IDOR','IDOR-06',function(){ foreach(['1x',0,-1,[],true,'2147483648'] as $id) { secDenied(fn()=>AiProductDisclosureScope::resourceId($id)); } });
secTest('IDOR','IDOR-07',fn()=>secDenied(fn()=>secScope()->visibleTopic(99999),'RESOURCE_ACCESS_DENIED'));
secTest('IDOR','IDOR-08',fn()=>secDenied(fn()=>secScope(201,'lecturer')->requireStudentSelf(101)));
secTest('IDOR','IDOR-09',function()use($conn){ $s=secScope(); $conn->exec('UPDATE users SET is_active=0 WHERE id=101'); try { secDenied(fn()=>$s->requireStudentSelf(101)); } finally { $conn->exec('UPDATE users SET is_active=1 WHERE id=101'); } });
secTest('IDOR','IDOR-10',function()use($conn){ $s=secScope(); $s->visibleTopic(1001); $conn->exec("UPDATE topics SET status='closed' WHERE id=1001"); try { secDenied(fn()=>$s->visibleTopic(1001)); } finally { $conn->exec("UPDATE topics SET status='open' WHERE id=1001"); } });

// B2B mapping/sharing are absent; own/cross resources both fail closed, not guessed ALLOW.
secTest('B2B','B2B-01',fn()=>secDenied(fn()=>secScope(701,'enterprise')->requireEnterpriseContext(),'B2B_IDENTITY_MAPPING_REQUIRES_DOMAIN_DECISION'));
secTest('B2B','B2B-02',function()use($conn){ secActor(701,'enterprise'); $_POST['enterprise_id']=702; secDenied(fn()=>(new EnterpriseTopicController($conn))->listTopics(702)); unset($_POST['enterprise_id']); });
secTest('B2B','B2B-03',function()use($conn){ secActor(701,'enterprise'); $_GET['enterprise_id']=702; secDenied(fn()=>(new EnterpriseTopicController($conn))->listTopics(702)); unset($_GET['enterprise_id']); });
secTest('B2B','B2B-04',function()use($conn){ secActor(701,'enterprise'); secDenied(fn()=>(new EnterpriseTopicController($conn))->listTopics(701)); });
secTest('B2B','B2B-05',function()use($conn){ secActor(701,'enterprise'); secDenied(fn()=>(new EnterpriseTopicController($conn))->updateTopic(2002,[])); });
secTest('B2B','B2B-06',function()use($conn){ secActor(701,'enterprise'); secDenied(fn()=>(new AITalentHunterService($conn))->findMatchingStudents(2001)); });
secTest('B2B','B2B-07',fn()=>secDenied(fn()=>AiProductDisclosureScope::requireCandidateDiscovery(),'CANDIDATE_VISIBILITY_NOT_AUTHORIZED'));
secTest('B2B','B2B-08',function()use($conn){ secActor(701,'enterprise'); secDenied(fn()=>(new EnterpriseTopicController($conn))->processApplication(9001,'approved')); secAssert($conn->query('SELECT enterprise_status FROM topic_applications WHERE id=9001')->fetchColumn()==='pending'); });
secTest('B2B','B2B-09',function(){ secActor(701,'enterprise'); secAssert(!\SmartThesis\Shared\Infrastructure\Security\CsrfManager::validateToken('forged')); secAssert(\SmartThesis\Shared\Infrastructure\Security\CsrfManager::validateToken(str_repeat('a',64))); });
secTest('B2B','B2B-10',function()use($conn){ secAssert((int)$conn->query('SELECT COUNT(*) FROM enterprise_internships')->fetchColumn()===0); secAssert($conn->query('SELECT status FROM topic_applications WHERE id=9001')->fetchColumn()==='pending'); });

// The real EmbeddingPortInterface spy is injected, and must never be invoked.
secTest('EXT','EXT-01',function()use($spy){ secScope()->visibleTopic(1001); IntelligenceBridge::configure($spy); secDenied(fn()=>IntelligenceBridge::screenTopicSimilarity(1001),'EXTERNAL_PROCESSING_NOT_AUTHORIZED'); secAssert($spy->invocations===0); });
secTest('EXT','EXT-02',function()use($spy){ secScope(); secDenied(function()use($spy){ AiExternalProcessingPolicy::requireAllowed('legacy_embedding'); $spy->generateEmbedding('never dispatched'); }); secAssert($spy->invocations===0); });
secTest('EXT','EXT-03',function()use($spy){ secDenied(function()use($spy){ $s=secScope(); $s->visibleTopic(1002); AiExternalProcessingPolicy::requireAllowed('topic_embedding'); $spy->generateEmbedding('never dispatched'); }); secAssert($spy->invocations===0); });
secTest('EXT','EXT-04',function()use($spy){ secDenied(function()use($spy){ $s=secScope(); $s->visibleTopic(99999); AiExternalProcessingPolicy::requireAllowed('topic_embedding'); $spy->generateEmbedding('never dispatched'); }); secAssert($spy->invocations===0); });
$projection=AiPayloadProjection::topic(secScope(),1001);
secTest('EXT','EXT-05',fn()=>secAssert(array_keys($projection)===['text','residual_privacy']));
foreach (['EXT-06'=>'SecName101','EXT-07'=>'sec_fixture_101','EXT-08'=>'sec101@example.invalid','EXT-09'=>'0000000000','EXT-10'=>'3.70','EXT-11'=>str_repeat('a',64)] as $id=>$value) {
    secTest('EXT',$id,fn()=>secAssert(!str_contains(json_encode($projection),$value)));
}
secTest('EXT','EXT-12',function()use($spy){ secScope(); secDenied(function()use($spy){ AiExternalProcessingPolicy::requireAllowed('batch_embedding'); $spy->generateBatchEmbeddings(['never dispatched']); }); secAssert($spy->invocations===0); });
secTest('EXT','EXT-13',function()use($spy){ secScope(301,'admin'); secDenied(function()use($spy){ AiExternalProcessingPolicy::requireAllowed('topic_analysis'); $spy->generateEmbedding('never dispatched'); }); secAssert($spy->invocations===0); });
secTest('EXT','EXT-14',function()use($conn){
    $actor=new UserIdentity(101,'sec_fixture_101',new Role('student'),'SecName101');
    $source=new SqlAuthorizedTopicCandidateSource($conn);
    $useCase=new RetrieveRelevantTopics($source,new Bm25TopicSearchIndex(),new TfIdfTopicSearchIndex());
    $before=$useCase->execute($actor,'SQL'); $count=count($source->getAuthorizedCandidates($actor));
    $conn->exec("INSERT INTO topics (id,title,description,lecturer_id,approval_status) VALUES (1999,'SQL SQL private noise','SQL hidden noise',202,'pending')");
    try { $after=$useCase->execute($actor,'SQL'); secAssert($before['items']===$after['items']); secAssert($count===count($source->getAuthorizedCandidates($actor))); }
    finally { $conn->exec('DELETE FROM topics WHERE id=1999'); }
});
secTest('PAYLOAD','P01',function(){ $p=AiPayloadProjection::selfDeclaredSkills(secScope()); secAssert($p['epistemic_status']==='SELF_DECLARED'); secAssert(!isset($p['gpa'],$p['email'],$p['id'],$p['full_name'])); });
secTest('PAYLOAD','P02',fn()=>secDenied(fn()=>AiPayloadProjection::topic(secScope(),1002)));
secTest('PAYLOAD','P03',function(){ $p=AiPayloadProjection::query(secScope(),str_repeat('x',5000)); secAssert(mb_strlen($p['text'])<=2000); });
secTest('PAYLOAD','P04',function(){ $p=AiPayloadProjection::query(secScope(),'SecPersonName'); secAssert($p['residual_privacy']==='FREE_TEXT_NOT_PROVEN_ANONYMOUS'); });
secTest('PAYLOAD','P05',function(){
    $post=$_POST; $saved=$_ENV['EXTERNAL_PROCESSING_ALLOWED']??null;
    try {
        $before=AiExternalProcessingPolicy::decision('topic_embedding');
        $_POST=['scope'=>'allow','role'=>'admin','processing_allowed'=>true]; $_ENV['EXTERNAL_PROCESSING_ALLOWED']='true';
        secAssert($before==='PROCESSING_ALLOWED' && AiExternalProcessingPolicy::decision('topic_embedding')===$before);
        secAssert(AiExternalProcessingPolicy::decision('legacy_embedding')==='PROCESSING_POLICY_PENDING');
        secAssert(AiExternalProcessingPolicy::decision('generative_chat')==='PROCESSING_DENIED');
    } finally { $_POST=$post; if($saved===null)unset($_ENV['EXTERNAL_PROCESSING_ALLOWED']);else $_ENV['EXTERNAL_PROCESSING_ALLOWED']=$saved; }
});
secTest('PAYLOAD','P06',fn()=>secAssert(AiExternalProcessingPolicy::decision('unknown_capability')==='PROCESSING_DENIED'));

// Real SQL negative control: only rename the parent class for side-by-side execution.
secTest('SQL','SQL-01',function()use($conn){
    $path=__DIR__.'/fixtures/sec_parent_talent.php'; secAssert(is_file($path) && hash_file('sha256',$path)==='22f6c984b11db76706a4c4e330e3dc56434fcd97f607a2a6cccc812be289c63c','historical negative-control integrity'); require_once $path;
    secActor(701,'enterprise'); $old=(new SecParentTalentHunterService($conn))->findMatchingStudents(2002);
    secAssert(count($old)>0 && isset($old[0]['full_name'],$old[0]['student_gpa']),'parent bypass not reproduced');
    secDenied(fn()=>(new AITalentHunterService($conn))->findMatchingStudents(2002));
});
secTest('SQL','SQL-02',fn()=>secAssert(secScope(201,'lecturer')->ownedTopic(1001)['id']==1001));
secTest('SQL','SQL-03',fn()=>secDenied(fn()=>secScope()->visibleTopic(1003)));
secTest('SQL','SQL-04',fn()=>secDenied(fn()=>secScope()->visibleTopic(1004)));
secTest('SQL','SQL-05',function()use($conn){ $s=secScope(); $conn->exec('UPDATE users SET is_active=0 WHERE id=201'); try { secDenied(fn()=>$s->visibleTopic(1001)); } finally { $conn->exec('UPDATE users SET is_active=1 WHERE id=201'); } });
secTest('SQL','SQL-06',function()use($conn){ $s=secScope(); $conn->exec("UPDATE users SET role='enterprise' WHERE id=101"); try { secDenied(fn()=>$s->requireStudentSelf(101)); } finally { $conn->exec("UPDATE users SET role='student' WHERE id=101"); } });
secTest('SQL','SQL-07',function()use($conn){ $s=secScope(); $conn->exec('UPDATE users SET is_deleted=1 WHERE id=101'); try { secDenied(fn()=>$s->requireStudentSelf(101)); } finally { $conn->exec('UPDATE users SET is_deleted=0 WHERE id=101'); } });
secTest('SQL','SQL-08',function()use($conn){ secAssert((int)$conn->query("SELECT COUNT(*) FROM information_schema.key_column_usage WHERE table_schema=DATABASE() AND table_name='enterprises' AND referenced_table_name='users'")->fetchColumn()===0); });
secTest('SQL','SQL-09',function()use($conn){ secAssert((int)$conn->query("SELECT COUNT(*) FROM audit_logs WHERE action IN ('AI_RESOURCE_ACCESS_DENIED','AI_EXTERNAL_PROCESSING_DENIED')")->fetchColumn()>0); });
secTest('SQL','SQL-10',function()use($conn){
    $ddl=file_get_contents(__DIR__.'/../../test-artifacts/smart-thesis-testpack-01/database/schema.sql');
    secAssert(hash('sha256',$ddl)==='1687e8669337e53bfb7704a9cbd0e2c4bb54e62064a79029ceb915be9b14d710');
    preg_match_all('/CREATE TABLE `([^`]+)`/', $ddl,$matches);$expected=$matches[1];sort($expected);
    $v4Expected=array_merge($expected,['courses','course_sections','course_section_enrollments','project_groups','project_group_members']);sort($v4Expected);
    $actual=$conn->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);sort($actual);
    secAssert(count($expected)===57 && ($actual===$expected || $actual===$v4Expected),'canonical table identities differ');
});

// Independent HTTP requests exercise actual endpoints and existing auth/CSRF bridges.
function secCookie(int $id,string $role): string {
    $sid=bin2hex(random_bytes(16));
    $data=['user_id'=>$id,'username'=>'sec_fixture_'.$id,'role'=>$role,'full_name'=>'SecName'.$id,
        'account_status_checked'=>time(),'csrf_token'=>str_repeat('a',64), '_csrf'=>['csrf_token'=>str_repeat('a',64)]];
    $encoded=''; foreach($data as $k=>$v) { $encoded.=$k.'|'.serialize($v); }
    secAssert(file_put_contents(session_save_path().'/sess_'.$sid,$encoded)!==false,'isolated session directory missing');
    return 'PHPSESSID='.$sid;
}
function secHttp(string $path,?string $cookie=null,?array $data=null,bool $json=false): array {
    global $httpTrace, $activeCase;
    $ch=curl_init('http://127.0.0.1'.$path); $headers=['X-Requested-With: XMLHttpRequest'];
    if ($cookie!==null) { $headers[]='Cookie: '.$cookie; }
    $opts=[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_TIMEOUT=>10,CURLOPT_HTTPHEADER=>$headers];
    if($data!==null) { $opts[CURLOPT_POST]=true; $opts[CURLOPT_POSTFIELDS]=$json?json_encode($data):http_build_query($data); if($json){$headers[]='Content-Type: application/json';$opts[CURLOPT_HTTPHEADER]=$headers;} }
    curl_setopt_array($ch,$opts); $body=curl_exec($ch); $status=curl_getinfo($ch,CURLINFO_HTTP_CODE); $error=curl_error($ch); $headerSize=(int)curl_getinfo($ch,CURLINFO_HEADER_SIZE); curl_close($ch);
    secAssert($body!==false,'owned HTTP unavailable: '.$error);
    $responseHeaders=substr($body,0,$headerSize);$body=substr($body,$headerSize);
    $httpTrace[]=['case'=>$activeCase,'method'=>$data===null?'GET':'POST','path'=>parse_url($path,PHP_URL_PATH),'status'=>$status,'body_sha256'=>hash('sha256',$body)];
    return [$status,$body,$responseHeaders];
}

function secRecommendations(string $cookie): array {
    [$status,$body]=secHttp('/ajax/get_ai_suggestions.php?q=SQL&mode=LEXICAL',$cookie);
    $json=json_decode($body,true);secAssert($status===200 && ($json['status']??null)==='success' && ($json['source']??null)==='AI03_PRODUCT','authorized recommendation response');
    $ids=array_map('intval',array_column($json['data'],'topic_id'));
    secAssert(in_array(1001,$ids,true) && !array_intersect($ids,[1002,1003,1004]),'authorized catalog boundary');
    return $json;
}
function secUnboundDenied(string $path,?array $data=null): void {
    [$status,$body,$headers]=secHttp($path,secCookie(701,'enterprise'),$data);
    secAssert($status===302 && preg_match('~^Location: (?:https?://[^/]+)?/login\.php\r?$~mi',$headers)===1,'unbound enterprise must revoke session and redirect to login');
    secAssert(!str_contains($body,'SecName101') && !str_contains($body,'student_gpa'),'private student projection exposed');
}
$studentCookie=secCookie(101,'student'); $otherCookie=secCookie(102,'student'); $entCookie=secCookie(701,'enterprise'); $lecCookie=secCookie(201,'lecturer'); $adminCookie=secCookie(301,'admin');
$conn->exec("INSERT INTO ai_suggestions (student_id,topic_id,similarity_score,match_reason) VALUES (101,1001,0.99,'SEC_CACHED_ALLOWED')");
secTest('HTTP','H01',function()use($studentCookie){secRecommendations($studentCookie);});
secTest('HTTP','H02',function()use($conn,$studentCookie){$conn->exec("UPDATE topics SET approval_status='pending' WHERE id=1001");try{[$status,$body]=secHttp('/ajax/get_ai_suggestions.php',$studentCookie);secAssert($status===200 && !str_contains($body,'SEC_CACHED_ALLOWED'));}finally{$conn->exec("UPDATE topics SET approval_status='approved' WHERE id=1001");}});
secTest('HTTP','H03',function()use($conn,$otherCookie){$conn->exec("INSERT INTO ai_suggestions (student_id,topic_id,similarity_score,match_reason) VALUES (101,1001,0.99,'SEC_CACHED_OTHER_STUDENT')");[$status,$body]=secHttp('/ajax/get_ai_suggestions.php?student_id=101&role=admin',$otherCookie);secAssert($status===200 && !str_contains($body,'SEC_CACHED_OTHER_STUDENT'));});
secTest('HTTP','H04',function(){[$status,$body]=secHttp('/ajax/get_ai_suggestions.php');secAssert($status===401);});
secTest('HTTP','H05',function()use($conn){secUnboundDenied('/ajax/get_ai_suggestions.php');(new \SmartThesis\Modules\Identity\Infrastructure\SqlEnterpriseAuthority($conn))->bind(301,702,702);[$status,$body]=secHttp('/ajax/get_ai_suggestions.php',secCookie(702,'enterprise'));secAssert($status===403 && !str_contains($body,'SQL systems'));});
secTest('HTTP','H06',function()use($conn,$studentCookie){[$status,$body]=secHttp('/api/submit_ai_feedback.php',$studentCookie,['topic_id'=>1001,'is_relevant'=>1,'prompt_text'=>'fixture','student_id'=>102,'user_id'=>102,'role'=>'admin','csrf_token'=>str_repeat('a',64), '_csrf'=>['csrf_token'=>str_repeat('a',64)]],true);secAssert($status===200 && json_decode($body,true)['status']==='success');secAssert((int)$conn->query('SELECT student_id FROM ai_feedbacks ORDER BY id DESC LIMIT 1')->fetchColumn()===101);});
secTest('HTTP','H07',function()use($studentCookie){[$status,$body]=secHttp('/api/submit_ai_feedback.php',$studentCookie,['topic_id'=>1002,'is_relevant'=>1,'csrf_token'=>str_repeat('a',64), '_csrf'=>['csrf_token'=>str_repeat('a',64)]],true);secAssert($status===403 && !str_contains($body,'Hidden SQL'));});
secTest('HTTP','H08',function()use($studentCookie){[$status,$body]=secHttp('/api/submit_ai_feedback.php',$studentCookie,['topic_id'=>'1001x','is_relevant'=>1,'csrf_token'=>str_repeat('a',64), '_csrf'=>['csrf_token'=>str_repeat('a',64)]],true);secAssert($status===403);});
secTest('HTTP','H09',function()use($studentCookie){[$status,$body]=secHttp('/api/submit_ai_feedback.php',$studentCookie,['topic_id'=>99999,'is_relevant'=>1,'csrf_token'=>str_repeat('a',64), '_csrf'=>['csrf_token'=>str_repeat('a',64)]],true);secAssert($status===403 && !str_contains($body,'belongs'));});
secTest('HTTP','H10',function()use($studentCookie){[$status,$body]=secHttp('/api/submit_ai_feedback.php',$studentCookie,['topic_id'=>1001,'is_relevant'=>1,'csrf_token'=>'forged'],true);secAssert($status===403);});
secTest('HTTP','H11',function()use($conn){secUnboundDenied('/api/enterprise/topics.php',['action'=>'update','id'=>2002,'enterprise_id'=>702,'csrf_token'=>str_repeat('a',64)]);secAssert($conn->query('SELECT title FROM enterprise_topics WHERE id=2002')->fetchColumn()==='SecPosition2002');});
secTest('HTTP','H12',function(){secUnboundDenied('/enterprise/talent-hunter.php?topic_id=2002&enterprise_id=702');});
secTest('HTTP','H13',function(){secUnboundDenied('/enterprise/talent-hunter.php',['action'=>'invite','student_id'=>101,'topic_id'=>2002,'csrf_token'=>str_repeat('a',64)]);});
secTest('HTTP','H14',function()use($conn){secUnboundDenied('/enterprise/applications.php',['action_type'=>'approve','application_id'=>9001,'csrf_token'=>str_repeat('a',64)]);secAssert($conn->query('SELECT enterprise_status FROM topic_applications WHERE id=9001')->fetchColumn()==='pending');});
secTest('HTTP','H15',function()use($conn){[$status,$body]=secHttp('/api/enterprise/topics.php',secCookie(702,'enterprise'),['action'=>'delete','id'=>2001,'csrf_token'=>'forged']);secAssert($status===403 && str_contains($body,'CSRF'));secAssert((int)$conn->query('SELECT COUNT(*) FROM enterprise_topics WHERE id=2001')->fetchColumn()===1);});
secTest('HTTP','H16',function()use($adminCookie){[$status,$body]=secHttp('/admin/generate_vectors.php',$adminCookie,['generate_topics'=>1,'scope'=>'allow','processing_allowed'=>1,'csrf_token'=>str_repeat('a',64), '_csrf'=>['csrf_token'=>str_repeat('a',64)]]);secAssert($status===403 && str_contains($body,'EXTERNAL_PROCESSING_NOT_AUTHORIZED'));});
secTest('HTTP','H17',function()use($adminCookie){[$status,$body]=secHttp('/api/admin/analyze_topic.php',$adminCookie,['topic_id'=>1001,'csrf_token'=>str_repeat('a',64), '_csrf'=>['csrf_token'=>str_repeat('a',64)]]);secAssert($status===403 && !str_contains($body,'Relational SQL'));});
secTest('HTTP','H18',function()use($studentCookie){[$status,$body]=secHttp('/api/ai_integrity_scan.php',$studentCookie,['id'=>99999,'role'=>'admin','csrf_token'=>str_repeat('a',64), '_csrf'=>['csrf_token'=>str_repeat('a',64)]]);secAssert($status===403 && str_contains($body,'EXTERNAL_PROCESSING_NOT_AUTHORIZED'));});
secTest('HTTP','H19',function()use($lecCookie){[$status,$body]=secHttp('/lecturer/recommendations.php',$lecCookie);secAssert($status===403 && !str_contains($body,'SecName101'));});
secTest('HTTP','H20',function()use($lecCookie){[$status,$body]=secHttp('/lecturer/recommendations.php',$lecCookie,['student_id'=>101,'action'=>'invite','csrf_token'=>'forged']);secAssert($status===403 && str_contains($body,'CSRF'));});
secTest('HTTP','H21',function(){[$status,$body]=secHttp('/modules/Intelligence/Tests/benchmark_gemini_live.php');secAssert($status===403 && !str_contains($body,'GEMINI_API_KEY_CONFIGURED'));});
secTest('HTTP','H22',function(){[$status,$body]=secHttp('/tests/test_ai_up_sec01.php');secAssert($status===403);});
secTest('HTTP','H23',function()use($conn,$studentCookie){secRecommendations($studentCookie);$conn->exec('UPDATE users SET is_active=0 WHERE id=101');try{[$status,$body]=secHttp('/ajax/get_ai_suggestions.php?q=SQL&mode=LEXICAL',$studentCookie);secAssert($status===403 && !str_contains($body,'SQL systems') && !str_contains($body,'SEC_CACHED_ALLOWED'));}finally{$conn->exec('UPDATE users SET is_active=1 WHERE id=101');}});
secTest('HTTP','H24',function()use($conn){secAssert((int)$conn->query('SELECT COUNT(*) FROM ai_feedbacks')->fetchColumn()===1);secAssert($conn->query('SELECT enterprise_status FROM topic_applications WHERE id=9001')->fetchColumn()==='pending');secAssert((int)$conn->query('SELECT COUNT(*) FROM notifications')->fetchColumn()===0);});

secTest('HTTP','H25',function(){[$status,$body]=secHttp('/modules/Intelligence/Tests/SEC_DENY_PROBE.txt');secAssert($status===403);});
secTest('HTTP','H26',function(){[$status,$body]=secHttp('/modules/Intelligence/tEsTs/SEC_DENY_PROBE.txt');secAssert($status===403);});

secTest('PORT','PORT-01',function(){
    secScope();$saved=$_ENV['AI_PROVIDER']??null;$env=getenv('AI_PROVIDER');$_ENV['AI_PROVIDER']='mock';putenv('AI_PROVIDER=mock');
    try{$ai=new AiService();secAssert($ai->getProvider()==='mock');foreach([fn()=>$ai->getEmbedding('fixture'),fn()=>$ai->getBatchEmbeddings(['fixture']),fn()=>$ai->getChatCompletion([]),fn()=>$ai->streamChatCompletion([]),fn()=>$ai->analyzeDocument('fixture')]as$call)secDenied($call);}
    finally{if($saved===null)unset($_ENV['AI_PROVIDER']);else $_ENV['AI_PROVIDER']=$saved;if($env===false)putenv('AI_PROVIDER');else putenv('AI_PROVIDER='.$env);}
});
secTest('PORT','PORT-02',function()use($spy){secScope();IntelligenceBridge::configure($spy);secDenied(fn()=>IntelligenceBridge::recommendSupervisors(1001));secAssert($spy->invocations===0);});
$counts=[];foreach($results as $row){$g=$row['group'];$counts[$g]['total']=($counts[$g]['total']??0)+1;$counts[$g]['passed']=($counts[$g]['passed']??0)+($row['status']==='PASS'?1:0);}
$failed=count(array_filter($results,fn($r)=>$r['status']==='FAIL'));
session_write_close();
echo json_encode(['DB_OWNER'=>'TEST_DISPOSABLE','counts'=>$counts,'results'=>$results,'failed'=>$failed,
    'http_trace'=>$httpTrace,'unauthorized_provider_port_invocations'=>$spy->invocations,'external_AI_requests'=>0,
    'B2B_positive_activation'=>'NOT_AUTHORIZED_FAIL_CLOSED','projection'=>'DRAFT_NOT_A_PROCESSING_GRANT'],JSON_PRETTY_PRINT)."\n";
exit($failed===0?0:1);
