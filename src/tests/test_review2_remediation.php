<?php
declare(strict_types=1);
namespace SmartThesis\Shared\Infrastructure\Database {
    // A tripwire: these offline regressions must not reach real persistence.
    final class DatabaseConnection {
        public static function getInstance(): self { throw new \RuntimeException('REVIEW2_DB_TRIPWIRE'); }
    }
}
namespace {
require_once __DIR__.'/../vendor/autoload.php';
require_once __DIR__.'/../services/StudentTopicIntelligence.php';
require_once __DIR__.'/OwnedTestDatabase.php';
use SmartThesis\Modules\Trust\Presentation\TrustBridge;
use SmartThesis\Modules\Identity\Domain\UserIdentity;
use SmartThesis\Modules\Identity\Domain\Role;
use SmartThesis\Modules\Intelligence\Domain\ReadModel\TopicIntelligenceView;
use SmartThesis\Modules\Intelligence\Domain\Model\EmbeddingVector;
use SmartThesis\Modules\Intelligence\Domain\Model\RetrievalMode;
use SmartThesis\Modules\Intelligence\Domain\Port\AuthorizedTopicCandidateSourceInterface;
use SmartThesis\Modules\Intelligence\Domain\Port\DeadlineAwareSemanticProviderInterface;
use SmartThesis\Modules\Intelligence\Application\RetrieveRelevantTopics;
use SmartThesis\Modules\Intelligence\Application\RecommendTopicsForStudent;
use SmartThesis\Modules\Intelligence\Infrastructure\Lexical\Bm25TopicSearchIndex;
use SmartThesis\Modules\Intelligence\Infrastructure\Lexical\TfIdfTopicSearchIndex;
use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\GeminiEmbeddingAdapter;
use SmartThesis\Shared\Infrastructure\Security\RateLimiter;
$passed=0;$failed=0;
function r2check(string $name,bool $ok): void { global $passed,$failed;if($ok)$passed++;else$failed++;echo ($ok?'[PASS] ':'[FAIL] ').$name."\n"; }
function r2throws(callable $f,string $expected): bool {try{$f();return false;}catch(Throwable $e){return $e->getMessage()===$expected;}}
$actor=new UserIdentity(101,'synthetic',new Role('student'),'Synthetic',null,true,'active');
putenv('TRUST_CREDENTIAL_REFERENCE_KEY='.str_repeat('r',32));
foreach (['missing'=>['',''],'malformed'=>[str_repeat('z',128),str_repeat('z',64)]] as $name=>[$private,$public]) {
    putenv('TRUST_SIGNER_PRIVATE_KEY='.$private);putenv('TRUST_SIGNER_PUBLIC_KEY='.$public);TrustBridge::configure();
    r2check('R2-01 '.$name.' keys rejected before DB',TrustBridge::finalizeTrustIssuance(1)['status']==='SIGNER_UNAVAILABLE');
}
$a=sodium_crypto_sign_keypair();$b=sodium_crypto_sign_keypair();
putenv('TRUST_SIGNER_PRIVATE_KEY='.bin2hex(sodium_crypto_sign_secretkey($a)));
putenv('TRUST_SIGNER_PUBLIC_KEY='.bin2hex(sodium_crypto_sign_publickey($b)));
r2check('R2-01 mismatched keys rejected before DB',TrustBridge::finalizeTrustIssuance(1)['status']==='SIGNER_UNAVAILABLE');
putenv('TRUST_SIGNER_PUBLIC_KEY='.bin2hex(sodium_crypto_sign_publickey($a)));
r2check('R2-01 configured pair reaches composed persistence boundary',r2throws(fn()=>TrustBridge::finalizeTrustIssuance(1),'REVIEW2_DB_TRIPWIRE'));
TrustBridge::configure(signer:new \SmartThesis\Modules\Trust\Infrastructure\Signing\OpenSslCredentialSigner());
putenv('TRUST_SIGNER_PRIVATE_KEY=');putenv('TRUST_SIGNER_PUBLIC_KEY=');
r2check('R2-01 injected demo signer cannot authorize institutional issuance',TrustBridge::finalizeTrustIssuance(1)['status']==='SIGNER_UNAVAILABLE');

// Execute actual CopyrightService methods; replace only its eager DB bootstrap.
// The deterministic fetch fixture is explicitly a UNIT dependency, not SQL evidence.
function fetch(string $sql,array $params=[]): ?array {return str_contains($sql,'copyright_ledger')?$GLOBALS['r2ledger']:$GLOBALS['r2submission'];}
$source=file_get_contents(__DIR__.'/../services/CopyrightService.php');
$source=str_replace("require_once __DIR__ . '/../config/db.php';",'/* isolated fixture fetch */',$source,$replaced);
if($replaced!==1)throw new RuntimeException('COPYRIGHT_BOOTSTRAP_CONTRACT_CHANGED');
eval('?>'.$source);
$_ENV['SECRET_SALT']='SYNTHETIC_REVIEW2_UNIT_SECRET';
$file=tempnam(sys_get_temp_dir(),'st_r2_artifact_');file_put_contents($file,'synthetic artifact');
$hash=hash_file('sha256',$file);$GLOBALS['r2submission']=['file_path'=>$file];
$GLOBALS['r2ledger']=['file_hash'=>$hash,'digital_signature'=>json_encode(['version'=>'v1','algorithm'=>'HMAC-SHA256','submission_id'=>1,'file_hash'=>$hash,'timestamp'=>1,'signature'=>hash_hmac('sha256',"SUB:1|HASH:{$hash}|TIME:1",$_ENV['SECRET_SALT'])])];
$c=new CopyrightService();
try {
    r2check('R2-02 real artifact and authenticated envelope verify',$c->verifyDetailed(1,$file)['status']==='VERIFIED');
    $missing=$file.'.missing';
    r2check('R2-02 explicit missing artifact is unavailable',$c->verifyDetailed(1,$missing)['status']==='FILE_UNAVAILABLE');
    r2check('R2-02 missing artifact boolean verification false',!$c->verify(1,$missing));
    r2check('R2-02 directory is not an artifact',$c->verifyDetailed(1,dirname($file))['status']==='FILE_UNAVAILABLE');
    $GLOBALS['r2submission']=['file_path'=>$missing];
    r2check('R2-02 missing implicit artifact cannot verify',!$c->verifyDetailed(1)['valid']);
    file_put_contents($file,'altered');r2check('R2-02 altered artifact rejected',$c->verifyDetailed(1,$file)['status']==='HASH_MISMATCH');
    file_put_contents($file,'synthetic artifact');$GLOBALS['r2ledger']['digital_signature']=str_repeat('a',64);
    r2check('R2-02 legacy matching hash remains explicitly signature-unverified',$c->verifyDetailed(1,$file)['status']==='HASH_MATCH_SIGNATURE_NOT_VERIFIED');
    r2check('R2-02 legacy missing file cannot verify',!$c->verify(1,$missing));
} finally {unlink($file);}

class R2Source implements AuthorizedTopicCandidateSourceInterface {
    public function __construct(private int $count){}
    public function getAuthorizedCandidates(UserIdentity $actor,array $filters=[]):array {$r=[];for($i=1;$i<=$this->count;$i++)$r[]=new TopicIntelligenceView($i,'PHP '.$i,'Synthetic PHP topic','thesis');return $r;}
}
class R2Provider implements DeadlineAwareSemanticProviderInterface {
    public int $calls=0;public array $deadlines=[];public ?float $deadline=null;
    public function setInferenceDeadline(?float $deadline):void {$this->deadline=$deadline;$this->deadlines[]=$deadline;}
    public function isAvailable():bool{return true;}
    public function getProviderMetadata():array{return ['provider_id'=>'REVIEW2_TEST_DOUBLE','evidence_class'=>'TEST_DOUBLE'];}
    public function generateEmbedding(string $text,int $dimension=768):?EmbeddingVector {$this->calls++;if($this->deadline===null)throw new RuntimeException('DEADLINE_NOT_SET');return new EmbeddingVector(array_fill(0,768,.05),768,'models/gemini-embedding-2');}
}
function r2retrieval(int $n,R2Provider $provider):RetrieveRelevantTopics {return new RetrieveRelevantTopics(new R2Source($n),new Bm25TopicSearchIndex(),new TfIdfTopicSearchIndex(),$provider);}
foreach (['SEMANTIC_REAL','HYBRID_REAL'] as $mode) {
    $provider=new R2Provider();$retrieval=r2retrieval(30,$provider);$out=$retrieval->execute($actor,'PHP',[],30,$mode);
    $baseline=$retrieval->execute($actor,'PHP',[],30,'LEXICAL_BM25');
    r2check('R2-03 '.$mode.' bounded at query plus 20 candidates',$provider->calls===21);
    r2check('R2-03 '.$mode.' deadline includes query and resets',$provider->deadlines[0]!==null && $provider->deadline===null);
    r2check('R2-03 '.$mode.' honest degraded lexical provenance',$out['provenance']['degraded'] && $out['provenance']['fallback_reason']==='BUDGET_EXHAUSTED' && $out['provenance']['mode']==='LEXICAL_BM25' && $out['provenance']['evidence_class']==='REAL_LEXICAL');
    r2check('R2-03 '.$mode.' no fabricated semantic scores',!str_contains(json_encode($out['items']),'semantic_similarity'));
    r2check('R2-03 '.$mode.' ranking equals lexical baseline',array_column($out['items'],'topic_id')===array_column($baseline['items'],'topic_id'));
}
$provider=new R2Provider();$small=r2retrieval(1,$provider)->execute($actor,'PHP',[],1,'SEMANTIC_REAL');
r2check('R2-03 complete small semantic scope retains measured score',$small['provenance']['mode']==='SEMANTIC_REAL' && !$small['provenance']['degraded'] && $provider->calls===2);
class R2Transport extends GeminiEmbeddingAdapter {
    public int $requests=0;public int $observedTimeout=0;
    protected function sendRequest(string $url,array $payload):array {$this->requests++;$this->observedTimeout=$this->requestTimeoutMs();return [503,'',false];}
}
$transport=new R2Transport(apiKey:'SYNTHETIC_TEST_KEY',maxRetries:2);
$transport->setInferenceDeadline(hrtime(true)/1e9-1);
r2check('R2-03 expired deadline rejects before transport',r2throws(fn()=>$transport->generateQueryEmbedding('PHP'),'BUDGET_EXHAUSTED') && $transport->requests===0);
$transport->setInferenceDeadline(hrtime(true)/1e9+.03);
r2check('R2-03 retry/backoff cannot exceed remaining total budget',r2throws(fn()=>$transport->generateQueryEmbedding('PHP'),'BUDGET_EXHAUSTED') && $transport->requests===1 && $transport->observedTimeout<=30);

// Exercise real product search/recommend methods with isolated dependencies.
// Reflection skips DB/session composition only; this is UNIT, not authorization/HTTP evidence.
class R2Recommendations extends RecommendTopicsForStudent {
    public function __construct(private RetrieveRelevantTopics $retrieval){}
    public function execute(UserIdentity $actor,int $targetStudentId,string $queryText='',array $filters=[],int $limit=5,string $preferredMode=RetrievalMode::LEXICAL_BM25):array {
        $r=$this->retrieval->execute($actor,$queryText,$filters,$limit,$preferredMode);
        return ['recommendations'=>[],'provenance'=>$r['provenance']+['retrieval_mode'=>$r['provenance']['mode']]];
    }
}
function r2product(UserIdentity $actor,RetrieveRelevantTopics $retrieval,RateLimiter $limiter):StudentTopicIntelligence {
    $ref=new ReflectionClass(StudentTopicIntelligence::class);$p=$ref->newInstanceWithoutConstructor();
    foreach(['actor'=>$actor,'retrieval'=>$retrieval,'recommendation'=>new R2Recommendations($retrieval),'limiter'=>$limiter]as$key=>$value){$prop=$ref->getProperty($key);$prop->setValue($p,$value);}return $p;
}
$dir=sys_get_temp_dir().'/st_r2_quota_'.bin2hex(random_bytes(8));$provider=new R2Provider();$retrieval=r2retrieval(1,$provider);$limiter=new RateLimiter($dir,fn()=>1000);$product=r2product($actor,$retrieval,$limiter);
try {
    $allAllowed=true;for($i=1;$i<=10;$i++){$o=$i%2?$product->search('PHP',mode:'SEMANTIC'):$product->recommend('PHP',mode:'SEMANTIC');$allAllowed=$allAllowed&&empty($o['provenance']['rate_limit_exceeded']);}
    r2check('R2-04 first ten mixed search/recommend consume exactly ten attempts',$allAllowed&&$provider->calls===20);
    $calls=$provider->calls;$o=$product->search('PHP',mode:'SEMANTIC');
    r2check('R2-04 eleventh page search is lexical/rate limited',$o['provenance']['fallback_reason']==='RATE_LIMITED'&&$o['provenance']['degraded']&&$provider->calls===$calls);
    $product=r2product($actor,$retrieval,new RateLimiter($dir,fn()=>1000));$o=$product->recommend('PHP',mode:'SEMANTIC');
    r2check('R2-04 recommendation shares persisted actor budget',$o['provenance']['rate_limit_exceeded']&&$provider->calls===$calls);
    $other=new UserIdentity(102,'synthetic2',new Role('student'),'Synthetic2');$o=r2product($other,$retrieval,$limiter)->search('PHP',mode:'SEMANTIC');
    r2check('R2-04 different actor retains own budget',empty($o['provenance']['rate_limit_exceeded'])&&$provider->calls===$calls+2);
    r2check('R2-04 API no longer charges a second limiter',!str_contains(file_get_contents(__DIR__.'/../api/ai_suggest.php'),"->attempt('ai_suggest'"));
}finally {foreach(glob($dir.'/*')?:[]as$f)unlink($f);if(is_dir($dir))rmdir($dir);}

putenv('APP_ENV=production');r2check('R2-06 non-test environment rejected before DB',r2throws(fn()=>OwnedTestDatabase::preflight(),'TEST_ENV_REQUIRED'));
putenv('APP_ENV=test');putenv('DB_NAME=st_cert_r2_abcdef123456');putenv('DB_HOST=127.0.0.1');putenv('DB_USER=root');
r2check('R2-06 root credential rejected before DB',r2throws(fn()=>OwnedTestDatabase::preflight(),'OWNED_TEST_DATABASE_REQUIRED'));
putenv('DB_USER=st_r2_abcdef123456');putenv('TEST_DB_OWNERSHIP_FILE=');putenv('TEST_DB_OWNERSHIP_TOKEN=');
r2check('R2-06 missing ownership proof rejected',r2throws(fn()=>OwnedTestDatabase::preflight(),'OWNERSHIP_FILE_REQUIRED'));
$owner=tempnam(sys_get_temp_dir(),'st_r2_owner_');chmod($owner,0600);$token=bin2hex(random_bytes(32));
putenv('TEST_DB_OWNERSHIP_FILE='.$owner);putenv('TEST_DB_OWNERSHIP_TOKEN='.$token);
try {
    $proof=['database'=>'st_cert_r2_abcdef123456','user'=>'st_r2_abcdef123456','token_sha256'=>hash('sha256',$token),'expires_at'=>time()+60];
    file_put_contents($owner,json_encode($proof));$guard=OwnedTestDatabase::preflight();
    r2check('R2-06 locked owned namespace prevents concurrent suite',r2throws(fn()=>OwnedTestDatabase::preflight(),'FIXTURE_ALREADY_IN_USE'));unset($guard);
    $proof['token_sha256']=str_repeat('0',64);file_put_contents($owner,json_encode($proof));
    r2check('R2-06 mismatched ownership token rejected',r2throws(fn()=>OwnedTestDatabase::preflight(),'OWNERSHIP_TOKEN_MISMATCH'));
    $proof['token_sha256']=hash('sha256',$token);$proof['expires_at']=time()-1;file_put_contents($owner,json_encode($proof));
    r2check('R2-06 expired ownership proof rejected',r2throws(fn()=>OwnedTestDatabase::preflight(),'OWNERSHIP_TOKEN_MISMATCH'));
}finally{unlink($owner);}
echo "REVIEW2 RESULTS: {$passed} PASSED, {$failed} FAILED\n";
exit($failed?1:0);
}
