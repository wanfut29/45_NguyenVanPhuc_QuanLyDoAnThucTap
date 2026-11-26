<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Domain\Port;

use SmartThesis\Modules\Intelligence\Domain\Model\EmbeddingVector;

/**
 * SemanticProviderPortInterface — Contract for real semantic vector generation with explicit metadata.
 * 
 * Strict Invariant:
 * - Must report truthful provider availability.
 * - If live provider is blocked/offline, availability MUST be false.
 * - Simulated or mock providers must NEVER claim availability for production semantic retrieval.
 */
interface SemanticProviderPortInterface
{
    /**
     * Checks whether a real, verified semantic provider is currently reachable and funded.
     */
    public function isAvailable(): bool;

    /**
     * Returns structured provider metadata.
     * 
     * @return array{
     *   provider_id: string,
     *   model_id: string,
     *   dimension: int,
     *   evidence_class: string,
     *   availability: bool,
     *   generated_at: string,
     *   fallback_reason: ?string
     * }
     */
    public function getProviderMetadata(): array;

    /**
     * Generates a real embedding vector or returns null if unavailable.
     */
    public function generateEmbedding(string $text, int $dimension = 768): ?EmbeddingVector;
}
