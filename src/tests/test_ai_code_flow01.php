<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') { http_response_code(403); exit; }
require __DIR__.'/../bootstrap.php';
require __DIR__.'/fixtures/GeminiProductTestAdapter.php';
use SmartThesis\Modules\Identity\Domain\UserIdentity;
use SmartThesis\Modules\Identity\Domain\Role;
use SmartThesis\Modules\Intelligence\Application\RetrieveRelevantTopics;
use SmartThesis\Modules\Intelligence\Domain\Model\EmbeddingVector;
use SmartThesis\Modules\Intelligence\Domain\Model\EmbeddingUnavailable;
use SmartThesis\Modules\Intelligence\Domain\Model\RetrievalMode;
use SmartThesis\Modules\Intelligence\Domain\Port\AuthorizedTopicCandidateSourceInterface;
use SmartThesis\Modules\Intelligence\Domain\ReadModel\TopicIntelligenceView;
use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\DefaultSemanticProvider;
use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\GeminiEmbeddingAdapter;
use SmartThesis\Modules\Intelligence\Infrastructure\Lexical\Bm25TopicSearchIndex;
use SmartThesis\Modules\Intelligence\Infrastructure\Lexical\TfIdfTopicSearchIndex;
$results=[];
function ok(bool $v): void { if (!$v) { throw new RuntimeException('assertion'); } }
function runCase(string $id,callable $f): void { global $results;try{$f();$results[]=['id'=>$id,'status'=>'PASS'];}catch(Throwable $e){$results[]=['id'=>$id,'status'=>'FAIL','error'=>$e->getMessage()];} }
function reject(callable $f,?string $message=null): void { try{$f();}catch(Throwable $e){if($message!==null)ok($e->getMessage()===$message);return;}throw new RuntimeException('expected rejection'); }
function retrieval(GeminiProductTestAdapter $port,array $topics,string $mode=RetrievalMode::HYBRID_REAL): array {
    $source=new class($topics) implements AuthorizedTopicCandidateSourceInterface {
        public function __construct(private array $topics) {} public function getAuthorizedCandidates(UserIdentity $actor,array $filters=[]): array { return $this->topics; }
    };
    $semantic=new DefaultSemanticProvider(port:$port,names:['Sensitive Person']);
    return (new RetrieveRelevantTopics($source,new Bm25TopicSearchIndex(),new TfIdfTopicSearchIndex(),$semantic,documentEmbedding:$semantic->embedTopic(...)))
        ->execute(new UserIdentity(1,'',new Role('student'),'',null,true,'active'),'PHP',[],10,$mode);
}
$topics=[new TopicIntelligenceView(1,'Databases','SQL storage','thesis'),new TopicIntelligenceView(2,'PHP systems','PHP architecture','thesis')];
runCase('G01',function(){ $p=new GeminiProductTestAdapter();$p->generateQueryEmbedding('PHP');$p->generateDocumentEmbedding('Title','Text');$q=$p->requests[0];ok($q[0]==='https://generativelanguage.googleapis.com/v1beta/models/gemini-embedding-2:embedContent');ok($q[1]['content']['parts'][0]['text']==='task: search result | query: PHP');ok(!isset($q[1]['taskType']));ok($p->requests[1][1]['content']['parts'][0]['text']==='title: Title | text: Text'); });
runCase('G02',function(){ $p=new GeminiProductTestAdapter();$p->generateQueryEmbedding('x');ok($p->requests[0][1]['model']==='models/gemini-embedding-2'); });
runCase('G03',function(){ $p=new GeminiProductTestAdapter();$p->generateQueryEmbedding('x');ok($p->requests[0][1]['outputDimensionality']===768); });
runCase('G04',function(){ $v=(new GeminiProductTestAdapter())->generateQueryEmbedding('x');ok(count($v->getValues())===768 && is_finite($v->getValues()[0])); });
runCase('G05',function(){ foreach(['{}','{"embedding":{"values":["oops"]}}','invalid json'] as $body){$p=new GeminiProductTestAdapter();$p->responses=[[200,$body,false]];reject(fn()=>$p->generateQueryEmbedding('x'));} });
runCase('G06',function(){ $p=new GeminiProductTestAdapter();$p->responses=[[200,json_encode(['embedding'=>['values'=>array_fill(0,384,1)]]),false]];reject(fn()=>$p->generateQueryEmbedding('x'),'GEMINI_VECTOR_INVALID'); });
runCase('G07',function(){ $p=new GeminiProductTestAdapter();$p->responses=[[0,'',true]];reject(fn()=>$p->generateQueryEmbedding('x'),'GEMINI_TIMEOUT');ok(count($p->requests)===1); });
runCase('G08',function(){ $p=new GeminiProductTestAdapter(2);$p->responses=array_fill(0,3,[429,'',false]);reject(fn()=>$p->generateQueryEmbedding('x'),'GEMINI_RATE_LIMITED');ok(count($p->requests)===3); });
runCase('G09',function(){ $p=new GeminiProductTestAdapter(2);$p->responses=array_fill(0,3,[503,'',false]);reject(fn()=>$p->generateQueryEmbedding('x'),'GEMINI_SERVICE_UNAVAILABLE');ok(count($p->requests)===3); });
runCase('G10',function(){ reject(fn()=>new GeminiEmbeddingAdapter('x','http://localhost/'));reject(fn()=>new GeminiEmbeddingAdapter('x',isMock:true));reject(fn()=>new DefaultSemanticProvider(providerOverride:'e5')); });
runCase('G11_AUTH',function(){ foreach([401,403] as $status){$p=new GeminiProductTestAdapter(2);$p->responses=[[$status,'private remote error',false]];reject(fn()=>$p->generateQueryEmbedding('x'),'GEMINI_AUTH_FAILED');ok(count($p->requests)===1);} });
runCase('G12_FINITE',function(){reject(fn()=>new EmbeddingVector([NAN],1,'x'));reject(fn()=>new EmbeddingVector([INF],1,'x'));});
runCase('S01',function()use($topics){$p=new GeminiProductTestAdapter();retrieval($p,$topics,RetrievalMode::SEMANTIC_REAL);ok(str_starts_with($p->requests[0][1]['content']['parts'][0]['text'],'task: search result | query:'));});
runCase('S02',function()use($topics){$p=new GeminiProductTestAdapter();$r=retrieval($p,$topics,RetrievalMode::SEMANTIC_REAL);ok(count($p->requests)===3);ok($r['provenance']['mode']===RetrievalMode::SEMANTIC_REAL);foreach($p->requests as $q)ok($q[1]['outputDimensionality']===768);});
runCase('S03',function(){ $a=new EmbeddingVector([1.0,0.0],2,'fixture');$b=new EmbeddingVector([0.0,1.0],2,'fixture');ok($a->cosineSimilarity($a)===1.0 && $a->cosineSimilarity($b)===0.0);});
runCase('S04',function(){reject(fn()=>(new EmbeddingVector([1],1,'x'))->cosineSimilarity(new EmbeddingVector([1,0],2,'x')));reject(fn()=>(new EmbeddingVector([1],1,'x'))->cosineSimilarity(new EmbeddingVector([1],1,'y')));});
runCase('S05',function(){foreach([384,768] as $dim){$p=new GeminiProductTestAdapter();$provider=new DefaultSemanticProvider(port:$p);$topic=new TopicIntelligenceView(1,'Databases','SQL','thesis',null,1,json_encode(array_fill(0,$dim,1)));$provider->embedTopic($topic);ok(count($p->requests)===1);}});
runCase('S06',function()use($topics){$a=retrieval(new GeminiProductTestAdapter(),$topics,RetrievalMode::SEMANTIC_REAL);$b=retrieval(new GeminiProductTestAdapter(),$topics,RetrievalMode::SEMANTIC_REAL);ok($a['items']===$b['items']);ok($a['items'][0]['topic_id']===1);});
runCase('S07',function(){$p=new GeminiProductTestAdapter();$r=retrieval($p,[],RetrievalMode::SEMANTIC_REAL);ok($r['items']===[] && $p->requests===[]);});
runCase('S08',function()use($topics){$r=retrieval(new GeminiProductTestAdapter(),[$topics[0]],RetrievalMode::SEMANTIC_REAL);ok(count($r['items'])===1 && is_finite($r['items'][0]['score']));});
runCase('H01',function()use($topics){$r=retrieval(new GeminiProductTestAdapter(),$topics);$scores=array_column(array_column($r['items'],'provider_provenance'),'components');ok(max(array_column($scores,'lexical_score'))>0);});
runCase('H02',function()use($topics){$r=retrieval(new GeminiProductTestAdapter(),$topics);ok(max(array_map(fn($i)=>$i['provider_provenance']['components']['semantic_similarity'],$r['items']))===1.0);});
runCase('H03',function()use($topics){foreach(retrieval(new GeminiProductTestAdapter(),$topics)['items'] as $i){$c=$i['provider_provenance']['components'];ok($c['alpha']===0.5);ok(abs($i['score']-(.5*$c['lexical_normalized']+.5*$c['semantic_normalized']))<1e-6);}});
runCase('H04',function(){$t=[new TopicIntelligenceView(1,'Databases','SQL','thesis'),new TopicIntelligenceView(2,'Architecture','Architecture','thesis')];foreach(retrieval(new GeminiProductTestAdapter(),$t)['items'] as $i)ok(is_finite($i['score']));});
runCase('H05',function()use($topics){$p=new GeminiProductTestAdapter();$p->equal=true;foreach(retrieval($p,$topics)['items'] as $i)ok(is_finite($i['score']));});
runCase('H06',function()use($topics){foreach(retrieval(new GeminiProductTestAdapter(),$topics)['items'] as $i)ok(!is_nan($i['score']));});
runCase('H07',function()use($topics){foreach(retrieval(new GeminiProductTestAdapter(),$topics)['items'] as $i)ok(is_finite($i['score']));});
runCase('H08',function()use($topics){$p=new GeminiProductTestAdapter();$p->fail=true;$r=retrieval($p,$topics);ok($r['provenance']['actual_mode']==='LEXICAL' && $r['provenance']['requested_mode']==='HYBRID_REAL' && $r['provenance']['fallback_reason']==='GEMINI_UNAVAILABLE');$r=retrieval($p,$topics,RetrievalMode::SEMANTIC_REAL);ok($r['items']===[] && $r['provenance']['actual_mode']==='UNAVAILABLE');});
runCase('PRIVACY_MINIMIZED',function(){ $p=new GeminiProductTestAdapter();$provider=new DefaultSemanticProvider(port:$p,names:['Sensitive Person']);$provider->generateEmbedding('Sensitive Person student@example.invalid SV123456 0912345678 PHP');$text=$p->requests[0][1]['content']['parts'][0]['text'];foreach(['Sensitive Person','student@example.invalid','SV123456','0912345678'] as $pii)ok(!str_contains($text,$pii)); });
runCase('CACHE_MODEL_PROVENANCE',function(){ $p=new GeminiProductTestAdapter();$text='title: Databases | text: SQL';$envelope=['provider'=>'google_gemini','model'=>'models/gemini-embedding-2','dimension'=>768,'format_version'=>'GEMINI_SEARCH_V1','content_hash'=>hash('sha256',$text),'provenance'=>'REAL_REMOTE_MODEL','values'=>GeminiProductTestAdapter::vector()];$provider=new DefaultSemanticProvider(port:$p);$provider->embedTopic(new TopicIntelligenceView(1,'Databases','SQL','thesis',null,1,json_encode($envelope)));ok(count($p->requests)===0);$envelope['content_hash']='stale';$provider->embedTopic(new TopicIntelligenceView(1,'Databases','SQL','thesis',null,1,json_encode($envelope)));ok(count($p->requests)===1); });
runCase('POLICY_BOUNDARY',function(){foreach(AiExternalProcessingPolicy::CAPABILITIES as $c)ok((AiExternalProcessingPolicy::decision($c)===AiExternalProcessingPolicy::PROCESSING_ALLOWED)===in_array($c,['student_topic_query','topic_embedding'],true));ok(AiExternalProcessingPolicy::decision('unknown')===AiExternalProcessingPolicy::PROCESSING_DENIED);});
$passed=count(array_filter($results,fn($r)=>$r['status']==='PASS'));echo json_encode(['evidence'=>'UNIT_TEST_DOUBLE_NOT_REAL_INFERENCE','passed'=>$passed,'total'=>count($results),'results'=>$results],JSON_PRETTY_PRINT)."\n";exit($passed===count($results)?0:1);
