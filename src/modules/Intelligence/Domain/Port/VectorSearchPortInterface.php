<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Domain\Port;

/**
 * VectorSearchPortInterface — Outbound port for vector store interactions.
 * 
 * Implementations (Qdrant, In-Memory Test Fake) reside strictly in Infrastructure.
 */
interface VectorSearchPortInterface
{
    /**
     * Initializes or verifies the existence of a versioned vector collection.
     */
    public function ensureCollection(string $collectionName, int $dimension, string $distance = 'Cosine'): bool;

    /**
     * Indexes or idempotently updates a vector point with minimal payload.
     * 
     * @param float[] $vector
     * @param array<string, mixed> $payload Minimal non-PII payload (e.g. ['topic_id' => 123])
     */
    public function indexPoint(string $collectionName, string $pointId, array $vector, array $payload = []): bool;

    /**
     * Searches for top-K nearest neighbors by vector similarity.
     * 
     * @param float[] $queryVector
     * @return array<int, array{point_id: string, score: float, payload: array<string, mixed>}>
     */
    public function searchSimilar(string $collectionName, array $queryVector, int $limit = 5, float $minScore = 0.0): array;

    /**
     * Deletes a vector point from the collection.
     */
    public function deletePoint(string $collectionName, string $pointId): bool;

    /**
     * Checks if the vector database service is reachable and responsive.
     */
    public function isHealthy(): bool;
}
