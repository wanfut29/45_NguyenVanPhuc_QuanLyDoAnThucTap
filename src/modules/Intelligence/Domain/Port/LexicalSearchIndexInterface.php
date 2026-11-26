<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Domain\Port;

use SmartThesis\Modules\Intelligence\Domain\ReadModel\TopicIntelligenceView;

/**
 * LexicalSearchIndexInterface — Domain Port defining lexical keyword/term ranking.
 * 
 * Strict Invariants:
 * - Operates only on pre-authorized candidate sets.
 * - Deterministic and explainable term scoring.
 * - Zero network dependencies; zero PII leakage.
 */
interface LexicalSearchIndexInterface
{
    /**
     * Ranks pre-authorized topic candidates against a query string.
     * 
     * @param TopicIntelligenceView[] $candidates
     * @param string $queryText
     * @param int $limit
     * @return array<int, array{
     *   topic: TopicIntelligenceView,
     *   score: float,
     *   rank: int,
     *   explanation: string,
     *   matched_terms: string[],
     *   matched_fields: string[]
     * }>
     */
    public function search(array $candidates, string $queryText, int $limit = 10): array;
}
