<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Domain\Port;

use SmartThesis\Modules\Intelligence\Domain\Model\EmbeddingVector;

/**
 * EmbeddingPortInterface — Outbound port for text embedding generation.
 * 
 * Implementations (Gemini, Local E5, Mock) reside strictly in Infrastructure.
 */
interface EmbeddingPortInterface
{
    /**
     * Generates a dense embedding vector for a single preprocessed text input.
     */
    public function generateEmbedding(string $text, int $dimension = 768): EmbeddingVector;

    /**
     * Generates dense embedding vectors for an array of preprocessed texts.
     * 
     * @param string[] $texts
     * @return EmbeddingVector[]
     */
    public function generateBatchEmbeddings(array $texts, int $dimension = 768): array;

    /**
     * Returns the exact model identifier code (e.g. 'models/gemini-embedding-2').
     */
    public function getModelCode(): string;

    /**
     * Returns the provider identifier (e.g. 'gemini', 'local_e5', 'mock').
     */
    public function getProviderName(): string;

    /**
     * Returns machine-readable provenance for the configured provider and the
     * most recent generation attempt. Implementations must never describe a
     * simulated or deterministic vector as a real model execution.
     *
     * @return array<string, bool|int|string|null>
     */
    public function getProviderMetadata(): array;
}
