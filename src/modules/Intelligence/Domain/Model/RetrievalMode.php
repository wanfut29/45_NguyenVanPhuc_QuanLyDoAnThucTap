<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Domain\Model;

/**
 * RetrievalMode — Explicit retrieval modes and provenance classifications for AI02.
 * 
 * Strict Invariant:
 * - SIMULATED must NEVER masquerade as SEMANTIC_REAL or production semantic mode.
 * - When no real semantic provider is available, mode is UNAVAILABLE or explicitly degraded to LEXICAL.
 */
final class RetrievalMode
{
    public const LEXICAL_BM25  = 'LEXICAL_BM25';
    public const LEXICAL_TFIDF = 'LEXICAL_TFIDF';
    public const SEMANTIC_REAL = 'SEMANTIC_REAL';
    public const HYBRID_REAL   = 'HYBRID_REAL';
    public const UNAVAILABLE   = 'UNAVAILABLE';
    public const SIMULATED     = 'SIMULATED';

    public static function all(): array
    {
        return [
            self::LEXICAL_BM25,
            self::LEXICAL_TFIDF,
            self::SEMANTIC_REAL,
            self::HYBRID_REAL,
            self::UNAVAILABLE,
            self::SIMULATED,
        ];
    }

    public static function isRealSemantic(string $mode): bool
    {
        return $mode === self::SEMANTIC_REAL || $mode === self::HYBRID_REAL;
    }

    public static function isLexical(string $mode): bool
    {
        return $mode === self::LEXICAL_BM25 || $mode === self::LEXICAL_TFIDF;
    }
}
