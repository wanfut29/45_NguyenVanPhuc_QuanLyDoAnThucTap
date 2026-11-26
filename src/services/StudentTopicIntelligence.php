<?php
declare(strict_types=1);
require_once __DIR__.'/AiProductDisclosureScope.php';
use SmartThesis\Modules\Identity\Domain\UserIdentity;
use SmartThesis\Modules\Identity\Domain\Role;
use SmartThesis\Modules\Intelligence\Application\RetrieveRelevantTopics;
use SmartThesis\Modules\Intelligence\Application\RecommendTopicsForStudent;
use SmartThesis\Modules\Intelligence\Domain\Model\RetrievalMode;
use SmartThesis\Modules\Intelligence\Domain\Port\AuthorizedTopicCandidateSourceInterface;
use SmartThesis\Modules\Intelligence\Infrastructure\Persistence\SqlAuthorizedTopicCandidateSource;
use SmartThesis\Modules\Intelligence\Infrastructure\Persistence\SqlStudentConstraintSource;
use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\DefaultSemanticProvider;
use SmartThesis\Modules\Intelligence\Infrastructure\Lexical\Bm25TopicSearchIndex;
use SmartThesis\Modules\Intelligence\Infrastructure\Lexical\TfIdfTopicSearchIndex;
use SmartThesis\Modules\Intelligence\Presentation\IntelligenceBridge;

/** Composition for existing product routes; uses existing actor and topic authorization. */
final class StudentTopicIntelligence
{
    private AiProductDisclosureScope $scope;
    private UserIdentity $actor;
    private RetrieveRelevantTopics $retrieval;
    private RecommendTopicsForStudent $recommendation;
    private \SmartThesis\Shared\Domain\RateLimiterInterface $limiter;
    public function __construct(private PDO $db, ?\SmartThesis\Shared\Domain\RateLimiterInterface $limiter = null)
    {
        $this->limiter = $limiter ?? new \SmartThesis\Shared\Infrastructure\Security\RateLimiter();
        $this->scope=AiProductDisclosureScope::fromServerSession($db);
        $this->scope->requireStudentSelf(currentUser());
        $this->actor=new UserIdentity($this->scope->actorId(),'',new Role('student'),'',null,true,'active');
        $source=new class(new SqlAuthorizedTopicCandidateSource($db),$this->scope) implements AuthorizedTopicCandidateSourceInterface {
            public function __construct(private SqlAuthorizedTopicCandidateSource $source,private AiProductDisclosureScope $scope) {}
            public function getAuthorizedCandidates(UserIdentity $actor,array $filters=[]): array {
                return array_values(array_filter($this->source->getAuthorizedCandidates($actor,$filters),function($topic): bool {
                    try { $this->scope->visibleTopic($topic->getTopicId()); return true; }
                    catch (DomainException $e) { return false; }
                }));
            }
        };
        $stmt=$db->prepare('SELECT full_name FROM users WHERE id=?');$stmt->execute([$this->actor->getId()]);
        try { $port=IntelligenceBridge::productEmbeddingPort(); }
        catch (\SmartThesis\Modules\Intelligence\Domain\Model\EmbeddingUnavailable $e) { $port=null; }
        $semantic=new DefaultSemanticProvider(port:$port,pdo:$db,names:[(string)$stmt->fetchColumn()]);
        $this->retrieval=new RetrieveRelevantTopics($source,new Bm25TopicSearchIndex(),new TfIdfTopicSearchIndex(),$semantic,documentEmbedding:$semantic->embedTopic(...));
        $this->recommendation=new RecommendTopicsForStudent($this->retrieval,new SqlStudentConstraintSource($db));
    }
    public static function mode(string $mode): string {
        return match($mode) { 'LEXICAL','LEXICAL_BM25'=>RetrievalMode::LEXICAL_BM25,
            'SEMANTIC','SEMANTIC_REAL'=>RetrievalMode::SEMANTIC_REAL,'HYBRID','HYBRID_REAL'=>RetrievalMode::HYBRID_REAL,
            default=>throw new InvalidArgumentException('Chế độ tìm kiếm không hợp lệ.') };
    }
    public function search(string $query,array $filters=[],int $limit=10,string $mode='HYBRID'): array {
        if (mb_strlen($query)>2000) { throw new InvalidArgumentException('Query quá dài.'); }
        [$effectiveMode, $limited] = $this->modeWithinBudget($mode);
        $result=$this->retrieval->execute($this->actor,$query,$filters,$limit,$effectiveMode);
        $result['provenance']=$this->rateProvenance($result['provenance'],$mode,$limited);
        return $result;
    }
    public function recommend(string $query='',int $limit=5,string $mode='HYBRID',array $filters=[]): array {
        if (mb_strlen($query)>2000) { throw new InvalidArgumentException('Query quá dài.'); }
        [$effectiveMode, $limited] = $this->modeWithinBudget($mode);

        // Neutral default is independent of the student's profile; skills are scored locally only.
        $query=trim($query) ?: 'Academic thesis topic';
        $result=$this->recommendation->execute($this->actor,$this->actor->getId(),$query,$filters,$limit,$effectiveMode);
        $result['data']=array_map(fn($item)=>$this->forUi($item),$result['recommendations']);
        $result['provenance']=$this->rateProvenance($result['provenance'],$mode,$limited);
        $result['provenance']['actual_mode']=match($result['provenance']['retrieval_mode'] ?? '') {
            'HYBRID_REAL'=>'HYBRID','SEMANTIC_REAL'=>'SEMANTIC','LEXICAL_BM25','LEXICAL_TFIDF'=>'LEXICAL',default=>'UNAVAILABLE' };
        $result['provenance']['skill_provenance']='SELF_DECLARED';
        return $result;
    }
    /** One server-actor budget for both API and page search/recommend entrypoints. */
    private function modeWithinBudget(string $mode): array {
        $requested = self::mode($mode); // Invalid requests cannot consume quota.
        $allowed = $this->limiter->attempt('ai_suggest',(string)$this->actor->getId(),10,60);
        return [$allowed ? $requested : RetrievalMode::LEXICAL_BM25, !$allowed];
    }
    private function rateProvenance(array $provenance,string $requested,bool $limited): array {
        $provenance['requested_mode']=$requested;
        if ($limited) {
            $provenance['fallback_reason']='RATE_LIMITED';
            $provenance['rate_limit_exceeded']=true;
            $provenance['degraded']=true;
        }
        return $provenance;
    }
    public function forUi(array $item): array {
        $id=(int)$item['topic_id'];$this->scope->visibleTopic($id);
        $stmt=$this->db->prepare('SELECT t.max_slots,u.full_name FROM topics t JOIN users u ON u.id=t.lecturer_id WHERE t.id=?');
        $stmt->execute([$id]);$row=$stmt->fetch(PDO::FETCH_ASSOC);
        return $item+['id'=>$id,'score'=>$item['recommendation_score'] ?? $item['score'] ?? null,
            'reason'=>implode(' ', $item['explanations'] ?? [$item['explanation'] ?? '']),
            'lecturer'=>(string)($row['full_name'] ?? ''),'lecturer_name'=>(string)($row['full_name'] ?? ''),
            'max_slots'=>(int)($row['max_slots'] ?? 0),'skill_provenance'=>'SELF_DECLARED',
            'tags'=>['Gợi ý tham khảo','Kỹ năng tự khai báo']];
    }
}
