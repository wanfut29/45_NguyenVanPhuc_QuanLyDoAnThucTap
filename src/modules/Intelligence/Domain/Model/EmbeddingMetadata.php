<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Domain\Model;

use InvalidArgumentException;

/**
 * EmbeddingMetadata — Metadata tracking entity for vector synchronization and staleness audits.
 */
final class EmbeddingMetadata
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_STALE = 'stale';
    public const STATUS_PENDING = 'pending';

    public function __construct(
        private readonly ?int $embeddingId,
        private readonly string $sourceType,
        private readonly int $sourceId,
        private readonly int $sourceVersion,
        private readonly string $contentHash,
        private readonly string $modelProvider,
        private readonly string $modelCode,
        private readonly int $dimension,
        private readonly string $vectorPointId,
        private string $status = self::STATUS_ACTIVE,
        private readonly ?string $generatedAt = null
    ) {
        if ($this->sourceId <= 0) {
            throw new InvalidArgumentException("Source ID must be positive.");
        }
        if (strlen($this->contentHash) !== 64) {
            throw new InvalidArgumentException("Content hash must be a 64-character SHA-256 hexadecimal string.");
        }
        if ($this->dimension <= 0) {
            throw new InvalidArgumentException("Dimension must be positive.");
        }
    }

    public function getEmbeddingId(): ?int
    {
        return $this->embeddingId;
    }

    public function getSourceType(): string
    {
        return $this->sourceType;
    }

    public function getSourceId(): int
    {
        return $this->sourceId;
    }

    public function getSourceVersion(): int
    {
        return $this->sourceVersion;
    }

    public function getContentHash(): string
    {
        return $this->contentHash;
    }

    public function getModelProvider(): string
    {
        return $this->modelProvider;
    }

    public function getModelCode(): string
    {
        return $this->modelCode;
    }

    public function getDimension(): int
    {
        return $this->dimension;
    }

    public function getVectorPointId(): string
    {
        return $this->vectorPointId;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getGeneratedAt(): ?string
    {
        return $this->generatedAt;
    }

    public function markStale(): void
    {
        $this->status = self::STATUS_STALE;
    }

    public function isStale(): bool
    {
        return $this->status === self::STATUS_STALE;
    }

    /**
     * Checks if new content matches current stored hash.
     */
    public function matchesHash(string $newContentHash): bool
    {
        return hash_equals($this->contentHash, $newContentHash);
    }
}
