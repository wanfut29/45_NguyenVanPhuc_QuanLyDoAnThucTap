<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Domain\Model;

use InvalidArgumentException;

/**
 * VectorCollectionPolicy — Pure domain policy isolating Qdrant vector collections by model and dimension.
 */
final class VectorCollectionPolicy
{
    public const MODEL_E5_SMALL = 'intfloat/multilingual-e5-small';
    public const DIMENSION_E5_SMALL = 384;
    public const COLLECTION_TOPICS_E5_384 = 'topics_e5_384';

    public const MODEL_GEMINI_EMBEDDING_2 = 'models/gemini-embedding-2';
    public const DIMENSION_GEMINI_EMBEDDING_2 = 768;
    public const COLLECTION_TOPICS_GEMINI_768 = 'topics_gemini_768';

    /**
     * Resolves an isolated collection name bound strictly to model code and vector dimension.
     */
    public static function resolveTopicCollection(string $modelCode, int $dimension): string
    {
        $cleanModel = trim($modelCode);
        if ($cleanModel === '' || $dimension <= 0) {
            throw new InvalidArgumentException('VECTOR_COLLECTION_DIMENSION_MISMATCH');
        }

        if ($cleanModel === self::MODEL_E5_SMALL) {
            if ($dimension !== self::DIMENSION_E5_SMALL) {
                throw new InvalidArgumentException('VECTOR_COLLECTION_DIMENSION_MISMATCH');
            }
            return self::COLLECTION_TOPICS_E5_384;
        }

        if ($cleanModel === self::MODEL_GEMINI_EMBEDDING_2) {
            if ($dimension !== self::DIMENSION_GEMINI_EMBEDDING_2) {
                throw new InvalidArgumentException('VECTOR_COLLECTION_DIMENSION_MISMATCH');
            }
            return self::COLLECTION_TOPICS_GEMINI_768;
        }

        return 'thesis-' . self::sanitizeModelName($cleanModel) . '-' . $dimension;
    }

    /**
     * Asserts that a target collection matches the authorized model and dimension space.
     */
    public static function assertCompatible(string $collectionName, string $modelCode, int $dimension): void
    {
        if ($collectionName !== self::resolveTopicCollection($modelCode, $dimension)) {
            throw new InvalidArgumentException('VECTOR_COLLECTION_MISMATCH');
        }
    }

    /**
     * Generates a deterministic UUIDv4-formatted Qdrant point ID scoped by topic, model, and dimension.
     */
    public static function pointUuid(int $topicId, string $modelCode, int $dimension): string
    {
        if ($topicId <= 0 || trim($modelCode) === '' || $dimension <= 0) {
            throw new InvalidArgumentException('VECTOR_POINT_IDENTITY_INVALID');
        }

        $pointHash = hash('sha256', "topic_{$topicId}_{$modelCode}_{$dimension}");
        return sprintf(
            '%08s-%04s-%04s-%04s-%12s',
            substr($pointHash, 0, 8),
            substr($pointHash, 8, 4),
            substr($pointHash, 12, 4),
            substr($pointHash, 16, 4),
            substr($pointHash, 20, 12)
        );
    }

    /**
     * Computes deterministic SHA-256 content hash for staleness tracking.
     */
    public static function contentHash(string $normalizedText): string
    {
        return hash('sha256', trim($normalizedText));
    }

    private static function sanitizeModelName(string $modelCode): string
    {
        $clean = str_replace(['models/', '/', ':', '.'], '-', strtolower($modelCode));
        return preg_replace('/[^a-z0-9_-]/', '', $clean) ?: 'embedding';
    }
}
