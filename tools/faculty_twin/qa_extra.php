<?php
declare(strict_types=1);
use SmartThesis\Modules\Identity\Presentation\IdentityBridge as TwinIdentity;
use SmartThesis\Modules\Intelligence\Infrastructure\Persistence\SqlAuthorizedTopicCandidateSource;
use SmartThesis\Modules\Intelligence\Infrastructure\Lexical\Bm25TopicSearchIndex;
use SmartThesis\Modules\Intelligence\Presentation\TopicRecommendationBridge;
use SmartThesis\Modules\Evaluation\Application\UnifiedGradingWorkflow;
use SmartThesis\Modules\Evaluation\Infrastructure\SqlUnifiedGradingRepository;
use SmartThesis\Modules\Ddss\Domain\{ScopeGrant,ScopeProvider,DdssException};
use SmartThesis\Modules\Ddss\Infrastructure\SqlSnapshotRepository;
use SmartThesis\Modules\Ddss\Application\DdssService;
function twinActor(int $id): SmartThesis\Modules\Identity\Domain\UserIdentity {
 global $db;$u=$db->fetchOne('SELECT username FROM users WHERE id=?',[$id]);$r=TwinIdentity::authenticate($u['username'],json_decode(file_get_contents('/twin/private/state.json'),true)['local_login_password']);if(!$r->isSuccess())throw new RuntimeException('AUTH_FAILED');return $r->getData();
}
if($action==='ai_acceptance'){
 $actor=twinActor(1001);$src=new SqlAuthorizedTopicCandidateSource($conn);$candidates=$src->getAuthorizedCandidates($actor);$bm=new Bm25TopicSearchIndex();$gold=$payload['gold'];$scores=[];
 foreach($gold as$g){$hits=$bm->search($candidates,$g['query'],10);$ids=array_map(fn($v)=>$v['topic']->getTopicId(),$hits);$relevant=array_values(array_filter($ids,fn($i)=>($i-1)%15===$g['domain_index']));$rank=null;foreach($ids as$k=>$i)if(($i-1)%15===$g['domain_index']){$rank=$k+1;break;}$scores[]=['id'=>$g['id'],'query'=>$g['query'],'top_ids'=>$ids,'hit_at_10'=>count($relevant)>0,'precision_at_10'=>count($relevant)/max(1,count($ids)),'reciprocal_rank'=>$rank?1/$rank:0];}
 $bridge=new TopicRecommendationBridge(pdo:$conn);$self=$bridge->recommendTopics($actor,1001,'SQL giao dịch quản lý kho',[],5,'LEXICAL_BM25');$cross=$bridge->recommendTopics($actor,1000,'SQL',[],5,'LEXICAL_BM25');$other=twinActor(107);$unauth=$bridge->recommendTopics($other,1001,'SQL',[],5,'LEXICAL_BM25');$admin=twinActor(1);$it=$src->getAuthorizedCandidates($admin);$enterprise=twinActor(4000);$ent=$src->getAuthorizedCandidates($enterprise);$actor=twinActor(1001);$fallback=$bridge->recommendTopics($actor,1001,'SQL giao dịch',[],5,'SEMANTIC_REAL');
 $no=$bm->search($candidates,'zzqxyznotexistingterm987',10);
 echo json_encode(['database'=>getenv('DB_NAME'),'candidate_count'=>count($candidates),'gold_results'=>$scores,'gold_review'=>'Predeclared engineering rubric; external independent/human review PENDING; not certified gold','empty_query'=>$bm->search($candidates,'',5),'empty_corpus'=>$bm->search([],'SQL',5),'unanswerable_hits'=>count($no),'student_self'=>$self,'cross_student'=>$cross,'unassigned_lecturer'=>$unauth,'it_admin_candidate_count'=>count($it),'enterprise_candidate_count'=>count($ent),'provider_fallback'=>$fallback,'providers'=>['gemini'=>'NOT_CONFIGURED_NO_PRODUCTION_KEY','qdrant'=>'NOT_CONNECTED_TO_TWIN','generative_answers'=>'NOT_RUN; unsupported-answer rate NOT_MEASURED'],'authority_cases'=>['unknown_policy'=>'BLOCKED: no verified institutional policy imported','contradictory_sources'=>'NOT_RUN against generative answerer','invalid_references'=>'NOT_RUN against generative answerer']],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);exit;
}
if($action==='ddss_acceptance'){
 // Explicit isolated-faculty engineering grant; no inference of institutional authority.
 $regs=array_map('intval',array_column($db->fetchAll('SELECT id FROM registrations WHERE round_id=1 ORDER BY id'),'id'));$topics=array_map('intval',array_column($db->fetchAll('SELECT id FROM topics ORDER BY id'),'id'));$lect=array_map('intval',array_column($db->fetchAll("SELECT id FROM users WHERE role='lecturer' ORDER BY id"),'id'));
 $scopes=new class($regs,$topics,$lect)implements ScopeProvider{public function __construct(private array$r,private array$t,private array$l){}public function resolve(int$a,int$f,int$p):ScopeGrant{if(!in_array($a,[2,3,4],true)||$f!==1||$p!==1)throw new DdssException('ACCESS_DENIED');return new ScopeGrant($a,$f,$p,$this->r,$this->t,$this->l,'LOCAL-FACULTY-TWIN-ENGINEERING-GRANT-V1','VERIFIED_SYNTHETIC');}};
 $repo=new SqlSnapshotRepository($conn,$scopes);$service=new DdssService($repo);$at=new DateTimeImmutable('2026-11-02T00:00:00Z');$overview=$service->overview(3,1,1,$at);$snapshot=$repo->read(3,1,1,$at);$independent=(int)$conn->query('SELECT COUNT(*) FROM registrations WHERE round_id=1')->fetchColumn();$neg=[];foreach([[1001,1,1],[1,1,1],[3,2,1],[3,1,2]]as[$a,$f,$p]){try{$repo->read($a,$f,$p,$at);$neg[]=['actor'=>$a,'faculty'=>$f,'period'=>$p,'denied'=>false];}catch(Throwable$e){$neg[]=['actor'=>$a,'faculty'=>$f,'period'=>$p,'denied'=>true,'code'=>$e->getMessage()];}}
 echo json_encode(['database'=>getenv('DB_NAME'),'scope_source'=>'PRIVATE ENGINEERING FIXTURE; not institutional policy','overview'=>$overview,'independent_registration_count'=>$independent,'registration_count_matches'=>($overview->data['registration_count']??null)===$independent,'snapshot_registration_count'=>count($snapshot->rows['registrations']),'workload'=>$service->workload(3,1,1,$at),'funnel'=>$service->funnel(3,1,1,$at),'negative_scope_cases'=>$neg],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);exit;
}
if($action==='workflow_boundaries'){
 $a=$payload['approved'][0];$id=(int)$a['id'];$l=(int)$a['lecturer_id'];$before=snapshot();require_once '/var/www/src/controllers/EnterpriseTopicController.php';$ec=new EnterpriseTopicController($conn);
 invoke('ENTERPRISE_CREATE_OFFER_DOMAIN_GATE',4000,fn()=>$ec->createTopic(1,['title'=>'Ứng dụng quản lý công việc dự án','description'=>'Thực tập phát triển phần mềm theo nhóm và kiểm thử giao dịch.','skills'=>['PHP','SQL']]),['expected'=>'DOMAIN_BLOCK']);
 $members=[];foreach([101,102,103]as$k=>$m)$members[]=['lecturer_id'=>$m,'role'=>['chair','secretary','reviewer'][$k]];
 invoke('SCHEDULE_WITHOUT_ELIGIBLE_DOSSIER',4,fn()=>SmartThesis\Modules\Defense\Presentation\DefenseBridge::scheduleDefense(['registration_id'=>$id,'defense_date'=>'2026-12-20 08:00:00','location'=>'Phòng CNTT-201','members'=>$members],4,['secretary']),['expected'=>'DENY']);
 invoke('UNASSIGNED_COUNCIL_GRADING',107,fn()=>(new UnifiedGradingWorkflow(new SqlUnifiedGradingRepository($db)))->view($id,107),['expected'=>'DENY']);
 echo json_encode(['events'=>$events,'before'=>$before,'after'=>snapshot(),'protected_counts_unchanged'=>$before===snapshot(),'contextual_council_roles'=>'No global council role fabricated; assignments require eligible defense'],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);exit;
}
