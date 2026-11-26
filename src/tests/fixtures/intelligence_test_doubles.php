<?php
declare(strict_types=1);

// Test-only simulation. Never loaded by product routes or advertised as a real provider.
use SmartThesis\Modules\Intelligence\Domain\Model\EmbeddingVector;
use SmartThesis\Modules\Intelligence\Domain\Port\EmbeddingPortInterface;
use SmartThesis\Modules\Intelligence\Domain\Port\VectorSearchPortInterface;
use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\GeminiEmbeddingAdapter;

final class IntelligenceTestEmbedding implements EmbeddingPortInterface
{
    public int $calls = 0;
    public bool $fail = false;
    public function generateEmbedding(string $text, int $dimension = 768): EmbeddingVector
    {
        $this->calls++;
        if ($this->fail) throw new RuntimeException('SIMULATED_EMBEDDING_UNAVAILABLE');
        if ($dimension !== 768 || trim($text) === '') throw new InvalidArgumentException('SIMULATION_INPUT_INVALID');
        // Fixed basis isolates constraint/lexical scoring from any real semantic model.
        return new EmbeddingVector(array_merge([1.0], array_fill(0, 767, 0.0)), 768, $this->getModelCode());
    }
    public function generateBatchEmbeddings(array $texts, int $dimension = 768): array
    { return array_map(fn($t) => $this->generateEmbedding($t, $dimension), $texts); }
    public function getModelCode(): string { return 'test-only-fixed-basis-v1'; }
    public function getProviderName(): string { return 'test_simulation'; }
    public function getProviderMetadata(): array
    { return ['evidence_class'=>'SIMULATION', 'provider_id'=>$this->getProviderName(), 'model_id'=>$this->getModelCode(), 'dimension'=>768, 'fallback_mode'=>'NONE']; }
}

final class IntelligenceTestGeminiTransport extends GeminiEmbeddingAdapter
{
    public array $requests = [];
    public array $backoffs = [];
    public function __construct(private array $responses)
    { parent::__construct('test-only-noncredential', null, self::DEFAULT_MODEL, 100, 2); }
    protected function sendRequest(string $url, array $payload): array
    {
        $this->requests[] = ['url'=>$url, 'payload'=>$payload];
        if ($this->responses === []) throw new LogicException('UNEXPECTED_TEST_TRANSPORT_CALL');
        return array_shift($this->responses);
    }
    protected function backoff(int $attempt): void { $this->backoffs[] = $attempt; }
    public function getProviderMetadata(): array
    { return array_replace(parent::getProviderMetadata(), ['evidence_class'=>'SIMULATION', 'provider_id'=>'test_transport', 'availability'=>false]); }
}

final class IntelligenceTestVectorStore implements VectorSearchPortInterface
{
    private array $collections = [];
    public function ensureCollection(string $collectionName, int $dimension, string $distance = 'Cosine'): bool
    {
        if (isset($this->collections[$collectionName]) && $this->collections[$collectionName]['dimension'] !== $dimension) throw new InvalidArgumentException('SIMULATION_DIMENSION_MISMATCH');
        $this->collections[$collectionName] ??= ['dimension'=>$dimension, 'points'=>[]];
        return true;
    }
    public function indexPoint(string $collectionName, string $pointId, array $vector, array $payload = []): bool
    {
        $this->check($collectionName, $vector);
        $this->collections[$collectionName]['points'][$pointId] = ['vector'=>$vector,'payload'=>$payload];
        return true;
    }
    private function check(string $name, array $vector): void
    {
        if (!isset($this->collections[$name]) || count($vector) !== $this->collections[$name]['dimension']) throw new InvalidArgumentException('SIMULATION_DIMENSION_MISMATCH');
    }
    public function searchSimilar(string $collectionName, array $queryVector, int $limit = 5, float $minScore = 0.0): array
    {
        $this->check($collectionName, $queryVector);
        $query = new EmbeddingVector($queryVector, count($queryVector), 'test-vector-store');
        $result = [];
        foreach ($this->collections[$collectionName]['points'] as $id=>$p) {
            $score = $query->cosineSimilarity(new EmbeddingVector($p['vector'], count($queryVector), 'test-vector-store'));
            if ($score >= $minScore) $result[] = ['point_id'=>$id, 'score'=>$score, 'payload'=>$p['payload']];
        }
        usort($result, fn($a,$b)=>$b['score'] <=> $a['score']);
        return array_slice($result,0,$limit);
    }
    public function deletePoint(string $collectionName, string $pointId): bool
    { unset($this->collections[$collectionName]['points'][$pointId]); return true; }
    public function isHealthy(): bool { return true; } // Only this in-memory fake; never Qdrant health.
}
