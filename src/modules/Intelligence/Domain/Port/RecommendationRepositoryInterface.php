<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Domain\Port;

use SmartThesis\Modules\Intelligence\Domain\Model\EmbeddingMetadata;
use SmartThesis\Modules\Intelligence\Domain\ReadModel\LecturerIntelligenceView;
use SmartThesis\Modules\Intelligence\Domain\ReadModel\TopicIntelligenceView;

/**
 * RecommendationRepositoryInterface — Read repository port for academic decision support.
 */
interface RecommendationRepositoryInterface
{
    /**
     * Retrieves sanitized lecturer intelligence views with active loads and quotas.
     * 
     * @return LecturerIntelligenceView[]
     */
    public function getLecturerViews(array $departments = []): array;

    /**
     * Retrieves a single topic intelligence view by topic ID.
     */
    public function getTopicView(int $topicId): ?TopicIntelligenceView;

    /**
     * Retrieves all approved historical topic intelligence views for indexing or retrieval.
     * 
     * @return TopicIntelligenceView[]
     */
    public function getHistoricalTopicViews(int $limit = 1000, int $offset = 0): array;

    /**
     * Persists or updates embedding metadata in relational storage.
     */
    public function saveEmbeddingMetadata(EmbeddingMetadata $metadata): bool;

    /**
     * Retrieves embedding metadata for staleness audits.
     */
    public function getEmbeddingMetadata(string $sourceType, int $sourceId, string $modelCode, int $dimension): ?EmbeddingMetadata;
}
