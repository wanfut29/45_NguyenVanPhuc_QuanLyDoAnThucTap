<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Presentation;

use SmartThesis\Modules\Intelligence\Application\SemanticSimilarityService;
use SmartThesis\Modules\Intelligence\Application\SupervisorRecommendationService;
use SmartThesis\Modules\Intelligence\Domain\Port\EmbeddingPortInterface;
use SmartThesis\Modules\Intelligence\Domain\Port\RecommendationRepositoryInterface;
use SmartThesis\Modules\Intelligence\Domain\Port\TelemetryPortInterface;
use SmartThesis\Modules\Intelligence\Domain\Port\VectorSearchPortInterface;
use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\GeminiEmbeddingAdapter;
use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\QdrantVectorSearchAdapter;
use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\SqlRecommendationRepository;
use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\SqlTelemetryAdapter;
use SmartThesis\Shared\Domain\Result;

/**
 * IntelligenceBridge — Canonical presentation bridge for the Intelligence bounded context.
 * 
 * Strict Invariant: Bridges Presentation to Application layer.
 * Core Domain modules NEVER import or call IntelligenceBridge.
 */
require_once dirname(__DIR__, 3) . '/services/AiExternalProcessingPolicy.php';

class IntelligenceBridge
{
    private static ?SemanticSimilarityService $similarityService = null;
    private static ?SupervisorRecommendationService $recommendationService = null;
    private static ?RecommendationRepositoryInterface $repository = null;
    private static ?EmbeddingPortInterface $embeddingPort = null;
    private static ?VectorSearchPortInterface $vectorPort = null;
    private static ?TelemetryPortInterface $telemetry = null;

    public static function configure(
        ?EmbeddingPortInterface $embeddingPort = null,
        ?VectorSearchPortInterface $vectorPort = null,
        ?RecommendationRepositoryInterface $repository = null,
        ?TelemetryPortInterface $telemetry = null
    ): void {
        self::$embeddingPort = $embeddingPort;
        self::$vectorPort = $vectorPort;
        self::$repository = $repository;
        self::$telemetry = $telemetry;
        self::$similarityService = null;
        self::$recommendationService = null;
    }

    public static function screenTopicSimilarity(int $topicId, int $dimension = 768, int $topK = 5): array
    {
        \AiExternalProcessingPolicy::requireAllowed('semantic_screening');
        $services = self::getServices();
        $topicView = $services['repo']->getTopicView($topicId);
        if (!$topicView) {
            return [
                'success' => false,
                'message' => "Topic ID {$topicId} not found.",
                'results' => []
            ];
        }

        $results = $services['similarity']->screenSimilarity($topicView, $dimension, $topK);
        $mapped = array_map(fn($r) => $r->toArray(), $results);

        return [
            'success'   => true,
            'topic_id'  => $topicId,
            'dimension' => $dimension,
            'count'     => count($mapped),
            'results'   => $mapped
        ];
    }

    public static function recommendSupervisors(
        int $topicId,
        array $deptFilter = [],
        int $dimension = 768,
        int $topK = 5,
        bool $enforceQuota = true,
        bool $enforceDepartment = true,
        bool $generateEvidence = true
    ): array {
        \AiExternalProcessingPolicy::requireAllowed('supervisor_embedding');
        $services = self::getServices();
        $topicView = $services['repo']->getTopicView($topicId);
        if (!$topicView) {
            return [
                'success' => false,
                'message' => "Topic ID {$topicId} not found.",
                'results' => []
            ];
        }

        $results = $services['recommendation']->recommendSupervisors(
            $topicView,
            $deptFilter,
            $topK,
            $dimension,
            $enforceQuota,
            $enforceDepartment,
            $generateEvidence
        );
        $mapped = array_map(fn($r) => $r->toArray(), $results);

        return [
            'success'   => true,
            'topic_id'  => $topicId,
            'count'     => count($mapped),
            'results'   => $mapped
        ];
    }

    public static function productEmbeddingPort(): \SmartThesis\Modules\Intelligence\Domain\Port\EmbeddingPortInterface
    {
        return self::$embeddingPort ??= new GeminiEmbeddingAdapter();
    }

    private static function getServices(): array
    {
        if (self::$repository === null) {
            self::$repository = new SqlRecommendationRepository();
        }
        if (self::$embeddingPort === null) {
            // Sole product client; failures never create substitute vectors.
            self::$embeddingPort = new GeminiEmbeddingAdapter();
        }
        if (self::$vectorPort === null) {
            self::$vectorPort = new QdrantVectorSearchAdapter();
        }

        if (self::$telemetry === null) {
            self::$telemetry = new SqlTelemetryAdapter();
        }

        if (self::$similarityService === null) {
            self::$similarityService = new SemanticSimilarityService(self::$embeddingPort, self::$vectorPort, self::$repository, self::$telemetry);
        }

        if (self::$recommendationService === null) {
            self::$recommendationService = new SupervisorRecommendationService(self::$embeddingPort, self::$repository, self::$telemetry);
        }

        return [
            'repo'           => self::$repository,
            'similarity'     => self::$similarityService,
            'recommendation' => self::$recommendationService,
        ];
    }
}
