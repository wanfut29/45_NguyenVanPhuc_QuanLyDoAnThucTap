<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Intelligence\Infrastructure\Adapter;
use PDO;
use SmartThesis\Modules\Intelligence\Domain\Model\EmbeddingVector;
use SmartThesis\Modules\Intelligence\Domain\Model\EmbeddingUnavailable;
use SmartThesis\Modules\Intelligence\Domain\Port\SemanticProviderPortInterface;
use SmartThesis\Modules\Intelligence\Domain\Port\EmbeddingPortInterface;
use SmartThesis\Modules\Intelligence\Domain\ReadModel\TopicIntelligenceView;
require_once __DIR__.'/../../../../services/AiExternalProcessingPolicy.php';
require_once __DIR__.'/../../../../services/DataRedactionService.php';

/** Product composition around the sole embedding port; no alternate-provider fallback. */
class DefaultSemanticProvider implements \SmartThesis\Modules\Intelligence\Domain\Port\DeadlineAwareSemanticProviderInterface
{
    private ?EmbeddingPortInterface $port;
    private ?float $inferenceDeadline = null;
    public function setInferenceDeadline(?float $deadline): void {
        $this->inferenceDeadline = $deadline;
        if ($this->port instanceof GeminiEmbeddingAdapter) { $this->port->setInferenceDeadline($deadline); }
    }
    public function __construct(private bool $forcedMock=false, ?string $providerOverride=null,
        ?EmbeddingPortInterface $port=null, private ?PDO $pdo=null, private array $names=[])
    {
        if ($providerOverride !== null && !in_array($providerOverride,['gemini','google_gemini'],true)) {
            throw new EmbeddingUnavailable('PRODUCT_PROVIDER_FORBIDDEN');
        }
        $this->port=$port;
    }
    private function port(): GeminiEmbeddingAdapter {
        $port=$this->port ??= new GeminiEmbeddingAdapter();
        if ($this->forcedMock || !($port instanceof GeminiEmbeddingAdapter) || $port->getModelCode()!==GeminiEmbeddingAdapter::DEFAULT_MODEL
            || $port->getProviderName()!=='google_gemini') { throw new EmbeddingUnavailable('PRODUCT_PROVIDER_FORBIDDEN'); }
        $port->setInferenceDeadline($this->inferenceDeadline);
        return $port;
    }
    public function isAvailable(): bool { return (bool)($this->getProviderMetadata()['availability'] ?? false); }
    public function getProviderMetadata(): array {
        try { return $this->port()->getProviderMetadata(); }
        catch (\Throwable $e) { return ['provider_id'=>'google_gemini','model_id'=>GeminiEmbeddingAdapter::DEFAULT_MODEL,
            'dimension'=>768,'availability'=>false,'evidence_class'=>'UNAVAILABLE','failure_reason'=>'GEMINI_UNAVAILABLE']; }
    }
    public function safeText(string $text,array $extraNames=[]): string {
        $redactor=new \DataRedactionService();
        return mb_substr($redactor->redactNames($redactor->redact(strip_tags($text)),array_merge($this->names,$extraNames)),0,4000);
    }
    public function generateEmbedding(string $text,int $dimension=768): ?EmbeddingVector {
        \AiExternalProcessingPolicy::requireAllowed('student_topic_query');
        if ($dimension!==768) { throw new EmbeddingUnavailable('GEMINI_VECTOR_INCOMPATIBLE'); }
        return $this->port()->generateQueryEmbedding($this->safeText($text));
    }
    /** Unknown bare arrays, E5 and legacy 768 vectors are stale; never compared or truncated. */
    public function embedTopic(TopicIntelligenceView $topic): EmbeddingVector {
        \AiExternalProcessingPolicy::requireAllowed('topic_embedding');
        $authorNames=[];
        if ($this->pdo !== null) {
            $author=$this->pdo->prepare('SELECT full_name FROM users WHERE id=?');
            $author->execute([$topic->getLecturerId()]); $authorNames[]=(string)$author->fetchColumn();
        }
        $title=trim($this->safeText($topic->getTitle(),$authorNames)) ?: 'none';
        $body=trim($this->safeText($topic->getDescription(),$authorNames));
        $text='title: '.$title.' | text: '.$body;
        $hash=hash('sha256',$text);
        $cached=json_decode($topic->getStoredVector() ?? '',true);
        if (is_array($cached) && ($cached['provider'] ?? null)==='google_gemini'
            && ($cached['model'] ?? null)===GeminiEmbeddingAdapter::DEFAULT_MODEL
            && ($cached['dimension'] ?? null)===768 && ($cached['format_version'] ?? null)==='GEMINI_SEARCH_V1'
            && ($cached['content_hash'] ?? null)===$hash && ($cached['provenance'] ?? null)==='REAL_REMOTE_MODEL') {
            try {
                $vector=new EmbeddingVector($cached['values'] ?? [],768,GeminiEmbeddingAdapter::DEFAULT_MODEL);
                if (max(array_map('abs',$vector->getValues()))==0.0) { throw new EmbeddingUnavailable('STALE_ZERO_VECTOR'); }
                return $vector;
            }
            catch (\Throwable $e) { /* stale/malformed: regenerate using the same Gemini port */ }
        }
        $vector=$this->port()->generateDocumentEmbedding($title,$body);
        if ($vector->getDimension()!==768 || $vector->getModelCode()!==GeminiEmbeddingAdapter::DEFAULT_MODEL) {
            throw new EmbeddingUnavailable('GEMINI_VECTOR_INCOMPATIBLE');
        }
        $metadata=$this->port()->getProviderMetadata();
        $envelope=['provider'=>'google_gemini','model'=>GeminiEmbeddingAdapter::DEFAULT_MODEL,'dimension'=>768,
            'format_version'=>'GEMINI_SEARCH_V1','content_hash'=>$hash,'provenance'=>$metadata['evidence_class'] ?? 'UNVERIFIED',
            'values'=>$vector->getValues()];
        if ($this->pdo !== null && $envelope['provenance']==='REAL_REMOTE_MODEL') {
            // Derived cache only. Source text predicates prevent overwriting a newly edited document.
            try {
                $stmt=$this->pdo->prepare('UPDATE topics SET description_vector=? WHERE id=? AND title=? AND description=?');
                $stmt->execute([json_encode($envelope,JSON_THROW_ON_ERROR),$topic->getTopicId(),$topic->getTitle(),$topic->getDescription()]);
            } catch (\PDOException $e) { /* Cache failure never changes a Core transaction or ranking. */ }
        }
        return $vector;
    }
}
