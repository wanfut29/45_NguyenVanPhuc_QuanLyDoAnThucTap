<?php
/** Bounded engineering commands. No substitute provider and no research experiment. */
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(77);
require dirname(__DIR__,2).'/bootstrap.php';
use SmartThesis\Shared\Infrastructure\Configuration\Env;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
use SmartThesis\Modules\Identity\Domain\UserIdentity;
use SmartThesis\Modules\Identity\Domain\Role;
use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\GeminiEmbeddingAdapter;
use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\DefaultSemanticProvider;
use SmartThesis\Modules\Intelligence\Infrastructure\Persistence\SqlAuthorizedTopicCandidateSource;
use SmartThesis\Modules\Intelligence\Presentation\TopicRetrievalBridge;
use SmartThesis\Modules\Intelligence\Presentation\TopicRecommendationBridge;
use SmartThesis\Modules\Intelligence\Domain\Model\RetrievalMode;
$options=getopt('',['command:','output:','live']);$command=$options['command']??'contract';
if(!in_array($command,['contract','smoke','rebuild','workload'],true))exit(64);
$start=microtime(true);$report=['command'=>$command,'dataset_class'=>'E3','provider'=>'GEMINI_EMBEDDING','model'=>GeminiEmbeddingAdapter::DEFAULT_MODEL,'dimension'=>768,'external_requests'=>0,'retries'=>0,'research_effectiveness'=>'NOT_MEASURED'];
function finish(array $report,int $code=0):never {
 global $options,$start,$port;if(isset($port)){$report['external_requests']=$port->requests;$report['retries']=$port->retries;}$report['duration_ms']=round(1000*(microtime(true)-$start),2);
 $json=json_encode($report,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR)."\n";
 if(isset($options['output'])) { $p=$options['output'];if(!str_starts_with($p,'/')||file_exists($p)||str_starts_with($p,dirname(__DIR__,3).'/'))throw new RuntimeException('NEW_EXTERNAL_EVIDENCE_PATH_REQUIRED');$old=umask(0077);file_put_contents($p,$json);umask($old); }
 echo $json;exit($code);
}
// One canonical client; smoke/live query calls have no retries. Rebuild allows at most two transient retries.
$port=new class(timeoutMs:10000,maxRetries:$command==='rebuild'?2:0) extends GeminiEmbeddingAdapter {
 public int $requests=0;public int $retries=0;
 protected function executeWithRetry(string $url,array $payload):array { $this->requests++;return parent::executeWithRetry($url,$payload); }
 protected function backoff(int $attempt):void { $this->retries++;$this->requests++;parent::backoff($attempt); }
};
$report['api_key_configured']=$port->isConfigured();
$report['runtime_contract']='READY';$report['endpoint']='https://generativelanguage.googleapis.com/v1beta/models/gemini-embedding-2:embedContent';
$report['active_e5']=0;$report['active_pseudo_vector']=0;$report['active_generative']=0;
if($command==='contract')finish($report);
if(in_array($command,['smoke','rebuild'],true)) {
 if(!$port->isConfigured()){ $report['status']='BLOCKED_BY_CREDENTIAL';$report['reason']='GEMINI_API_KEY_MISSING';finish($report,77); }
 // Exactly one synthetic, non-sensitive request before any document rebuild.
 $report['external_requests']++;
 try{$v=$port->generateQueryEmbedding('Tìm đề tài tổng hợp về cơ sở dữ liệu và phương pháp kiểm thử phần mềm.');
  $report['real_smoke']='PASS';$report['real_dimension']=$v->getDimension();$report['provenance']=$port->getProviderMetadata()['evidence_class'];
 }catch(Throwable $e){$report['real_smoke']='FAIL';$report['reason']=$e instanceof SmartThesis\Modules\Intelligence\Domain\Model\EmbeddingUnavailable?$e->getMessage():'GEMINI_UNAVAILABLE';finish($report,1);}
 if($command==='smoke')finish($report);
}
// Only the known disposable TD01 runtime is accepted, never production.
if(Env::isProduction()||Env::getString('DB_HOST','')!=='mysql'||Env::getString('DB_NAME',Env::getString('DB_DATABASE',''))!=='smart_thesis')finish($report+['status'=>'DISPOSABLE_DB_REQUIRED'],77);
$db=DatabaseConnection::getInstance();$pdo=$db->getPdo();
if((int)$db->fetchOne("SELECT COUNT(*) n FROM users WHERE role='student' AND username NOT LIKE 'SYN-%'")['n']!==0
 ||(int)$db->fetchOne("SELECT COUNT(*) n FROM topics WHERE title NOT LIKE 'SYN-TOP-%'")['n']!==0)finish($report+['status'=>'SYNTHETIC_CORPUS_REQUIRED'],77);
$row=$db->fetchOne("SELECT id,username,full_name,email,is_active,account_status FROM users WHERE role='student' AND is_active=1 ORDER BY id LIMIT 1");
if(!$row)finish($report+['status'=>'SYNTHETIC_ACTOR_REQUIRED'],77);
$actor=new UserIdentity((int)$row['id'],$row['username'],new Role('student'),$row['full_name'],$row['email'],(bool)$row['is_active'],$row['account_status']);
$source=new SqlAuthorizedTopicCandidateSource($pdo);$topics=$source->getAuthorizedCandidates($actor,[]);
$report['candidate_topics']=(int)$db->fetchOne('SELECT COUNT(*) n FROM topics')['n'];$report['eligible']=count($topics);
if($command==='rebuild') {
 $provider=new DefaultSemanticProvider(port:$port,pdo:$pdo);$report+=['embedded'=>0,'cached'=>0,'generated'=>0,'regenerated'=>0,'failed'=>0,'invalid_dimensions'=>0,'non_finite'=>0,'pending'=>0,'incompatible_vectors_remaining'=>0];
 foreach($topics as $position=>$topic) {
  $before=$pdo->prepare('SELECT description_vector FROM topics WHERE id=?');$before->execute([$topic->getTopicId()]);$original=$before->fetchColumn();
  try{
   for($timeoutAttempt=0;;$timeoutAttempt++) {
    try{$vector=$provider->embedTopic($topic);break;}
    catch(SmartThesis\Modules\Intelligence\Domain\Model\EmbeddingUnavailable $e) {
     if($e->getMessage()!=='GEMINI_TIMEOUT'||$timeoutAttempt>=2)throw $e;
     $port->retries++;usleep(100000*(2**$timeoutAttempt));
    }
   }
   if($vector->getDimension()!==768){$report['invalid_dimensions']++;$report['failed']++;continue;}
   $before->execute([$topic->getTopicId()]);$stored=$before->fetchColumn();$envelope=json_decode((string)$stored,true);
   if(($envelope['provider']??'')!=='google_gemini'||($envelope['model']??'')!==GeminiEmbeddingAdapter::DEFAULT_MODEL||($envelope['dimension']??0)!==768||($envelope['provenance']??'')!=='REAL_REMOTE_MODEL'||count($envelope['values']??[])!==768){$report['failed']++;$report['incompatible_vectors_remaining']++;continue;}
   if($stored===$original)$report['cached']++;else{$report['embedded']++;$report[$original===null||$original===''?'generated':'regenerated']++;}
  }catch(Throwable $error){
   $report['failed']++;$report['incompatible_vectors_remaining']++;
   $report['failure_reason']=$error instanceof SmartThesis\Modules\Intelligence\Domain\Model\EmbeddingUnavailable?$error->getMessage():'VECTOR_WRITE_FAILED';
   // Stop the batch after a provider failure; completed envelopes are reusable on resume.
   $report['pending']=count($topics)-$position-1;break;
  }
  if(($position+1)%25===0)fwrite(STDERR,'VECTOR_PROGRESS '.($position+1).'/'.count($topics)."\n");
  if($stored!==$original)usleep(100000);
 }
 $report['already_compatible']=$report['cached'];$report['skipped']=$report['cached'];$report['status']=$report['failed']===0?'PASS':'PARTIAL';finish($report,$report['failed']===0?0:1);
}
// No implicit remote inference during the missing-credential workload.
$live=$port->isConfigured()&&isset($options['live']);
if($port->isConfigured()&&!$live)finish($report+['status'=>'EXPLICIT_LIVE_FLAG_REQUIRED'],77);
$provider=new DefaultSemanticProvider(port:$port,pdo:$pdo);
if($live) {
 // A fully rebuilt, current authorized cache is required before running bounded real queries.
 foreach($topics as $topic) {
  $author=$pdo->prepare('SELECT full_name FROM users WHERE id=?');$author->execute([$topic->getLecturerId()]);$names=[(string)$author->fetchColumn()];
  $title=trim($provider->safeText($topic->getTitle(),$names))?:'none';$body=trim($provider->safeText($topic->getDescription(),$names));
  $cache=json_decode($topic->getStoredVector()??'',true);
  try {new SmartThesis\Modules\Intelligence\Domain\Model\EmbeddingVector($cache['values']??[],768,GeminiEmbeddingAdapter::DEFAULT_MODEL);}catch(Throwable){finish($report+['status'=>'VECTOR_REBUILD_REQUIRED'],77);}
  if(($cache['provider']??'')!=='google_gemini'||($cache['model']??'')!==GeminiEmbeddingAdapter::DEFAULT_MODEL||($cache['dimension']??0)!==768||($cache['provenance']??'')!=='REAL_REMOTE_MODEL'||($cache['format_version']??'')!=='GEMINI_SEARCH_V1'||($cache['content_hash']??'')!==hash('sha256','title: '.$title.' | text: '.$body)||max(array_map('abs',$cache['values']))==0.0)finish($report+['status'=>'VECTOR_REBUILD_REQUIRED'],77);
 }
}
$retrieval=new TopicRetrievalBridge(candidateSource:$source,semanticProvider:$provider,pdo:$pdo);
$useCase=new SmartThesis\Modules\Intelligence\Application\RetrieveRelevantTopics($source,new SmartThesis\Modules\Intelligence\Infrastructure\Lexical\Bm25TopicSearchIndex(),new SmartThesis\Modules\Intelligence\Infrastructure\Lexical\TfIdfTopicSearchIndex(),$provider,documentEmbedding:$provider->embedTopic(...));
$recommend=new TopicRecommendationBridge(retrievalUseCase:$useCase,pdo:$pdo);$checks=[];
$query='database topic 1'; // Synthetic engineering fixture with non-constant BM25 scores; no scoring tuning.
$lex=$retrieval->searchTopics($actor,$query,[],10,RetrievalMode::LEXICAL_BM25);
$checks['lexical']=count($lex['items'])>0&&$lex['provenance']['actual_mode']==='LEXICAL';
$sem=$retrieval->searchTopics($actor,$query,[],10,RetrievalMode::SEMANTIC_REAL);
$checks[$live?'semantic_real':'semantic_unavailable']=$live?(count($sem['items'])>0&&$sem['provenance']['actual_mode']==='SEMANTIC'&&$sem['provenance']['evidence_class']==='REAL_REMOTE_MODEL'):($sem['items']===[]&&$sem['provenance']['actual_mode']==='UNAVAILABLE');
$hyb=$retrieval->searchTopics($actor,$query,[],10,RetrievalMode::HYBRID_REAL);
$checks[$live?'hybrid_real':'hybrid_explicit_fallback']=$live?($hyb['provenance']['actual_mode']==='HYBRID'&&$hyb['provenance']['evidence_class']==='REAL_REMOTE_MODEL'):($hyb['provenance']['actual_mode']==='LEXICAL'&&$hyb['provenance']['fallback_reason']==='GEMINI_UNAVAILABLE');
$rec=$recommend->recommendTopics($actor,$actor->getId(),$query,[],5,RetrievalMode::HYBRID_REAL);
$checks[$live?'ai03_hybrid':'ai03_lexical_fallback']=count($rec['recommendations'])>0&&($rec['provenance']['retrieval_mode']??null)===($live?RetrievalMode::HYBRID_REAL:RetrievalMode::LEXICAL_BM25);
$allowed=array_fill_keys(array_map(fn($t)=>$t->getTopicId(),$topics),true);
$checks['authorized_candidates_only']=count(array_filter($lex['items'],fn($i)=>!isset($allowed[$i['topic_id']])))===0;
$enterprise=new UserIdentity(999999,'SYN-ENTERPRISE',new Role('enterprise'),'Synthetic enterprise');
$checks['enterprise_fail_closed']=$source->getAuthorizedCandidates($enterprise,[])===[];
$other=$db->fetchOne("SELECT id FROM users WHERE role='student' AND id<>? ORDER BY id LIMIT 1",[$actor->getId()]);
$denied=$recommend->recommendTopics($actor,(int)$other['id'],$query);$checks['cross_student_denied']=$denied['recommendations']===[]&&($denied['provenance']['status']??'')==='FORBIDDEN_CROSS_ACTOR_IDOR';
$hybridComponents=array_map(fn($i)=>$i['provider_provenance']['components'],$hyb['items']);
if($live) {
 $checks['hybrid_both_signals']=count(array_filter($hybridComponents,fn($c)=>($c['lexical_normalized']??0)>0&&($c['semantic_normalized']??0)>0))>0;
 $checks['hybrid_formula']=count(array_filter($hyb['items'],fn($i)=>abs($i['score']-(0.5*$i['provider_provenance']['components']['lexical_normalized']+0.5*$i['provider_provenance']['components']['semantic_normalized']))>1e-6))===0;
 $checks['ai03_advisory']=($rec['provenance']['authority']??'')==='NONE';
 $checks['ai03_real_signals']=count(array_filter($rec['recommendations'],fn($i)=>($i['provenance']['retrieval_item_provenance']['evidence_class']??'')!=='REAL_REMOTE_MODEL'||($i['signals']['skill_provenance']??'')!=='SELF_DECLARED'||$i['recommendation_score']<0||$i['recommendation_score']>1))===0;
 $report['ai03_signal_summary']=array_map(fn($i)=>['score'=>$i['recommendation_score'],'signals'=>$i['signals'],'explanations'=>$i['explanations']],$rec['recommendations']);
}
$report['execution_metrics']=['lexical'=>$lex['provenance'],'semantic'=>$sem['provenance'],'hybrid'=>$hyb['provenance'],'ai03'=>$rec['provenance'],'hybrid_components'=>$hybridComponents,'document_fields'=>['title','description'],'fallback_count'=>(int)($sem['provenance']['degraded']??false)+(int)($hyb['provenance']['degraded']??false)+(int)($rec['provenance']['retrieval_degraded']??false)];
$report+=['status'=>in_array(false,$checks,true)?'FAIL':($live?'REAL_REMOTE_WORKLOAD_PASS':'LOCAL_WORKLOAD_PASS_REMOTE_NOT_RUN'),'checks'=>$checks,'passed'=>count(array_filter($checks)),'total'=>count($checks),'semantic_real'=>$live?($checks['semantic_real']?'PASS':'FAIL'):'NOT_RUN','hybrid_real'=>$live?($checks['hybrid_real']?'PASS':'FAIL'):'NOT_RUN','core_writes'=>0];finish($report,in_array(false,$checks,true)?1:0);
