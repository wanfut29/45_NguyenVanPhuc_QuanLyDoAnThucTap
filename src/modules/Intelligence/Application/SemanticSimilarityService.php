<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Application;

use SmartThesis\Modules\Intelligence\Domain\Model\SimilarityResult;
use SmartThesis\Modules\Intelligence\Domain\Model\VectorCollectionPolicy;
use SmartThesis\Modules\Intelligence\Domain\Port\EmbeddingPortInterface;
use SmartThesis\Modules\Intelligence\Domain\Port\RecommendationRepositoryInterface;
use SmartThesis\Modules\Intelligence\Domain\Port\TelemetryPortInterface;
use SmartThesis\Modules\Intelligence\Domain\Port\VectorSearchPortInterface;
use SmartThesis\Modules\Intelligence\Domain\ReadModel\TopicIntelligenceView;

/**
 * SemanticSimilarityService — Application service for semantic similarity and duplication screening.
 * 
 * Strict Invariant: Produces 'semantic_score' and 'evidence'.
 * MUST NEVER produce an authoritative plagiarism percentage.
 */
class SemanticSimilarityService
{
    public function __construct(
        private readonly EmbeddingPortInterface $embeddingPort,
        private readonly VectorSearchPortInterface $vectorPort,
        private readonly RecommendationRepositoryInterface $repository,
        private readonly ?TelemetryPortInterface $telemetry = null
    ) {}

    /**
     * Screens an incoming topic proposal against indexed historical topics.
     * 
     * @return SimilarityResult[]
     */
    public function screenSimilarity(TopicIntelligenceView $queryTopic, int $dimension = 768, int $topK = 5, float $minScore = 0.5): array
    {
        $startTime = microtime(true);
        $requestId = bin2hex(random_bytes(8));
        $collectionName = VectorCollectionPolicy::resolveTopicCollection($this->embeddingPort->getModelCode(), $dimension);

        // Ensure collection exists in vector store
        $this->vectorPort->ensureCollection($collectionName, $dimension);

        // 1. Preprocess & Embed Query Text
        $normalizedPrompt = $queryTopic->toNormalizedText();
        $embedStart = microtime(true);
        $queryVector = $this->embeddingPort->generateEmbedding($normalizedPrompt, $dimension);
        $embedLatency = (microtime(true) - $embedStart) * 1000.0;

        // 2. Execute Vector Search
        $searchStart = microtime(true);
        $matches = $this->vectorPort->searchSimilar(
            $collectionName,
            $queryVector->getValues(),
            $topK,
            $minScore
        );
        $searchLatency = (microtime(true) - $searchStart) * 1000.0;

        // 3. Assemble Similarity Results with Grounded Evidence
        $results = [];
        $rank = 1;
        foreach ($matches as $match) {
            $candidateId = (int)($match['payload']['topic_id'] ?? 0);
            if ($candidateId === 0 || $candidateId === $queryTopic->getTopicId()) {
                continue; // Skip self or invalid candidate
            }

            $candidateTopic = $this->repository->getTopicView($candidateId);
            $evidence = $this->generateEvidence($queryTopic, $candidateTopic, $match['score']);

            $results[] = new SimilarityResult(
                $candidateId,
                $rank++,
                (float)$match['score'],
                $evidence,
                $this->embeddingPort->getModelCode(),
                $dimension,
                date('Y-m-d H:i:s')
            );
        }

        $totalLatency = (microtime(true) - $startTime) * 1000.0;

        // 4. Record Telemetry
        if ($this->telemetry !== null) {
            $this->telemetry->recordTelemetry([
                'request_id'          => $requestId,
                'feature'             => 'semantic_similarity',
                'provider'            => $this->embeddingPort->getProviderName(),
                'model'               => $this->embeddingPort->getModelCode(),
                'dimension'           => $dimension,
                'input_tokens'        => mb_strlen($normalizedPrompt),
                'provider_latency_ms' => round($embedLatency, 2),
                'vector_search_ms'    => round($searchLatency, 2),
                'total_latency_ms'    => round($totalLatency, 2),
                'retry_count'         => 0,
                'status'              => 'success',
                'estimated_cost'      => 0.0,
                'content_hash'        => hash('sha256', $normalizedPrompt),
            ]);
        }

        return $results;
    }

    /**
     * Idempotently indexes an approved historical topic into the vector store.
     */
    public function indexTopic(TopicIntelligenceView $topic, int $dimension = 768): bool
    {
        $modelCode = $this->embeddingPort->getModelCode();
        $collectionName = VectorCollectionPolicy::resolveTopicCollection($modelCode, $dimension);
        $this->vectorPort->ensureCollection($collectionName, $dimension);

        $normalizedPrompt = $topic->toNormalizedText();
        $vector = $this->embeddingPort->generateEmbedding($normalizedPrompt, $dimension);
        $uuid = VectorCollectionPolicy::pointUuid($topic->getTopicId(), $modelCode, $dimension);

        return $this->vectorPort->indexPoint(
            $collectionName,
            $uuid,
            $vector->getValues(),
            ['topic_id' => $topic->getTopicId()]
        );
    }

    private function generateEvidence(TopicIntelligenceView $query, ?TopicIntelligenceView $candidate, float $score): string
    {
        if ($candidate === null) {
            return sprintf("Semantic similarity score: %.2f.", $score);
        }

        // Compute shared keyword tokens
        $queryWords = array_unique(explode(' ', mb_strtolower($query->getTitle())));
        $candidateWords = array_unique(explode(' ', mb_strtolower($candidate->getTitle())));
        $common = array_values(array_filter(
            array_intersect($queryWords, $candidateWords),
            fn($w) => mb_strlen(trim($w)) > 3
        ));

        $overlapText = !empty($common) ? ("Shared lexical terms: " . implode(', ', array_slice($common, 0, 5)) . ".") : "Conceptual semantic similarity without direct lexical overlap.";

        return sprintf("Score: %.2f | Target: '%s' | %s", $score, $candidate->getTitle(), $overlapText);
    }
}
