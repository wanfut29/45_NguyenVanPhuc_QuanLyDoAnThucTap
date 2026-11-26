<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Application;

use SmartThesis\Modules\Identity\Domain\UserIdentity;
use SmartThesis\Modules\Intelligence\Domain\Model\RankedTopicCandidate;
use SmartThesis\Modules\Intelligence\Domain\Model\RetrievalMode;
use SmartThesis\Modules\Intelligence\Domain\Model\RetrievalProvenance;
use SmartThesis\Modules\Intelligence\Domain\Port\AuthorizedTopicCandidateSourceInterface;
use SmartThesis\Modules\Intelligence\Domain\Port\LexicalSearchIndexInterface;
use SmartThesis\Modules\Intelligence\Domain\Port\SemanticProviderPortInterface;
use SmartThesis\Modules\Intelligence\Domain\Port\VectorSearchPortInterface;

/**
 * RetrieveRelevantTopics — Core Use Case for Authorized Academic Topic Retrieval.
 * 
 * Strict Invariants:
 * 1. Actor -> Authorization -> Candidate Scope -> Retrieval (Never global retrieval then post-filter).
 * 2. Core database remains the single authoritative source of truth.
 * 3. Never masquerades simulated or mock vectors as real semantic retrieval.
 * 4. Graceful, safe degradation to lexical BM25/TF-IDF when external AI providers are offline/blocked.
 * 5. Explainable ranked results; external input projections are minimized and redacted.
 */
class RetrieveRelevantTopics
{
    public const AUTHORIZATION_SCOPE_VERSION = 'AI02-AUTH-SCOPE-V1';
    public const MAX_INFERENCE_CANDIDATE_CALLS = 20;
    public const MAX_INFERENCE_TIME_MS = 5000.0;

    public function __construct(
        private readonly AuthorizedTopicCandidateSourceInterface $candidateSource,
        private readonly LexicalSearchIndexInterface $bm25Index,
        private readonly LexicalSearchIndexInterface $tfidfIndex,
        private readonly ?SemanticProviderPortInterface $semanticProvider = null,
        private readonly ?VectorSearchPortInterface $vectorStore = null,
        private readonly ?\Closure $documentEmbedding = null
    ) {}

    /**
     * Executes authorized topic retrieval and ranking.
     * 
     * @param UserIdentity $actor Authenticated actor
     * @param string $queryText Raw user search query
     * @param array<string, mixed> $filters Optional academic filters (type, status)
     * @param int $limit Maximum results to return (bounded between 1 and 50)
     * @param string $preferredMode Preferred retrieval mode (default: LEXICAL_BM25)
     * @return array{
     *   items: array<int, array<string, mixed>>,
     *   provenance: array<string, mixed>
     * }
     */
    public function execute(
        UserIdentity $actor,
        string $queryText,
        array $filters = [],
        int $limit = 10,
        string $preferredMode = RetrievalMode::LEXICAL_BM25
    ): array {
        $startTime = microtime(true);
        $cleanQuery = trim($queryText);
        $boundedLimit = max(1, min(50, $limit));

        $effectiveMode = $preferredMode;
        $degraded = false;
        $fallbackReason = null;
        if (!in_array($preferredMode, RetrievalMode::all(), true)) { throw new \InvalidArgumentException('Unsupported retrieval mode'); }
        // 1. Authorize Actor & Resolve Candidate Scope BEFORE Retrieval
        $candidates = $this->candidateSource->getAuthorizedCandidates($actor, $filters);
        $candidatePoolSize = count($candidates);
        $authorizationScope = $this->buildAuthorizationScope($actor, $filters, $candidates);

        // Fail-safe: empty candidate pool or empty query string returns safe empty state
        if ($candidatePoolSize === 0 || $cleanQuery === '') {
            // No semantic execution occurred; never label an empty authorized scope as inference.
            if (RetrievalMode::isRealSemantic($preferredMode)) { $effectiveMode=RetrievalMode::UNAVAILABLE; $degraded=true; }
            $latencyMs = (microtime(true) - $startTime) * 1000.0;
            $emptyReason = $cleanQuery === ''
                ? 'Empty query text provided'
                : 'No authorized candidates in scope';
            if ($fallbackReason !== null) {
                $emptyReason .= '; ' . $fallbackReason;
            }
            $prov = new RetrievalProvenance(
                $effectiveMode,
                $preferredMode,
                $degraded,
                $emptyReason,
                $candidatePoolSize,
                0,
                $latencyMs,
                'core_authorization_guard',
                null,
                'REAL_AUTHORIZATION'
            );

            return [
                'items'      => [],
                'provenance' => $prov->toArray(),
                'authorization_scope' => $authorizationScope,
            ];
        }

        // 2. Rank only the already authorized candidates. BM25 parameters remain unchanged.
        $rawMatches = $effectiveMode === RetrievalMode::LEXICAL_TFIDF
            ? $this->tfidfIndex->search($candidates, $cleanQuery, $boundedLimit)
            : $this->bm25Index->search($candidates, $cleanQuery, RetrievalMode::isRealSemantic($effectiveMode) ? count($candidates) : $boundedLimit);
        $providerName = $effectiveMode === RetrievalMode::LEXICAL_TFIDF ? 'lexical_tfidf_core' : 'lexical_bm25_core';
        $modelName = $effectiveMode === RetrievalMode::LEXICAL_TFIDF ? 'tfidf-cosine' : 'bm25-k1.2-b0.75';
        $evidenceClass = 'REAL_LEXICAL';
        if (RetrievalMode::isRealSemantic($effectiveMode)) {
            $deadline = hrtime(true) / 1e9 + max(0.0, self::MAX_INFERENCE_TIME_MS / 1000.0 - (microtime(true) - $startTime));
            $assertBudget = static function () use ($deadline): void {
                if (hrtime(true) / 1e9 >= $deadline) { throw new \RuntimeException('BUDGET_EXHAUSTED'); }
            };
            try {
                $assertBudget();
                if ($this->semanticProvider instanceof \SmartThesis\Modules\Intelligence\Domain\Port\DeadlineAwareSemanticProviderInterface) {
                    $this->semanticProvider->setInferenceDeadline($deadline);
                }
                if ($this->semanticProvider === null) { throw new \RuntimeException('GEMINI_UNAVAILABLE'); }
                $queryVector = $this->semanticProvider->generateEmbedding($cleanQuery, 768);
                $assertBudget();
                if ($queryVector === null || $queryVector->getDimension() !== 768
                    || $queryVector->getModelCode() !== 'models/gemini-embedding-2') { throw new \RuntimeException('GEMINI_VECTOR_INCOMPATIBLE'); }
                $lexical = []; foreach ($rawMatches as $match) { $lexical[$match['topic']->getTopicId()] = $match; }
                $semantic = []; $lexicalScores = [];
                $callCount = 0;
                foreach ($candidates as $topic) {
                    $id = $topic->getTopicId();
                    $lexicalScores[$id] = (float)($lexical[$id]['score'] ?? 0.0);
                    $assertBudget();
                    if ($callCount >= self::MAX_INFERENCE_CANDIDATE_CALLS) {
                        throw new \RuntimeException('BUDGET_EXHAUSTED');
                    }
                    $vector = $this->documentEmbedding !== null
                        ? ($this->documentEmbedding)($topic)
                        : $this->semanticProvider->generateEmbedding('title: '.$topic->getTitle().' | text: '.$topic->getDescription(), 768);
                    $assertBudget();
                    if ($vector === null || $vector->getDimension() !== 768 || $vector->getModelCode() !== $queryVector->getModelCode()) {
                        throw new \RuntimeException('GEMINI_VECTOR_INCOMPATIBLE');
                    }
                    $semantic[$id] = $queryVector->cosineSimilarity($vector);
                    $callCount++;
                }
                $lexNorm = self::normalizeScores($lexicalScores);
                $semNorm = self::normalizeScores($semantic);
                $rawMatches = [];
                foreach ($candidates as $topic) {
                    $id = $topic->getTopicId();
                    $score = $effectiveMode === RetrievalMode::HYBRID_REAL
                        ? 0.5*$lexNorm[$id] + 0.5*$semNorm[$id] : $semNorm[$id];
                    $components = ['semantic_similarity'=>$semantic[$id], 'lexical_score'=>$lexicalScores[$id],
                        'lexical_normalized'=>$lexNorm[$id], 'semantic_normalized'=>$semNorm[$id],
                        'hybrid_score'=>$effectiveMode === RetrievalMode::HYBRID_REAL ? $score : null,
                        'alpha'=>0.5, 'classification'=>'DESIGN_HEURISTIC'];
                    $rawMatches[] = ['topic'=>$topic, 'score'=>$score,
                        'explanation'=>sprintf('Độ tương đồng ngữ nghĩa %.4f; BM25 %.4f; điểm liên quan %.4f.', $semantic[$id], $lexicalScores[$id], $score),
                        'matched_terms'=>$lexical[$id]['matched_terms'] ?? [], 'matched_fields'=>$lexical[$id]['matched_fields'] ?? [],
                        'components'=>$components];
                }
                usort($rawMatches, static fn($a,$b)=>($b['score'] <=> $a['score']) ?: ($b['topic']->getTopicId() <=> $a['topic']->getTopicId()));
                $rawMatches = array_slice($rawMatches, 0, $boundedLimit);
                foreach ($rawMatches as $i=>&$match) { $match['rank'] = $i+1; } unset($match);
                $metadata = $this->semanticProvider->getProviderMetadata();
                $providerName = (string)($metadata['provider_id'] ?? 'google_gemini');
                $modelName = 'models/gemini-embedding-2';
                $evidenceClass = (string)($metadata['evidence_class'] ?? 'UNVERIFIED');
            } catch (\Throwable $e) {
                $fallbackReason = $e->getMessage() === 'BUDGET_EXHAUSTED' ? 'BUDGET_EXHAUSTED' : 'GEMINI_UNAVAILABLE'; $degraded = true;
                if ($preferredMode === RetrievalMode::SEMANTIC_REAL && $fallbackReason !== 'BUDGET_EXHAUSTED') {
                    $effectiveMode = RetrievalMode::UNAVAILABLE; $rawMatches = [];
                    $providerName = 'google_gemini'; $modelName = 'models/gemini-embedding-2'; $evidenceClass = 'UNAVAILABLE';
                } else {
                    $effectiveMode = RetrievalMode::LEXICAL_BM25;
                    $rawMatches = $this->bm25Index->search($candidates, $cleanQuery, $boundedLimit);
                    $providerName = 'lexical_bm25_core'; $modelName = 'bm25-k1.2-b0.75'; $evidenceClass = 'REAL_LEXICAL';
                }
            } finally {
                if ($this->semanticProvider instanceof \SmartThesis\Modules\Intelligence\Domain\Port\DeadlineAwareSemanticProviderInterface) {
                    $this->semanticProvider->setInferenceDeadline(null);
                }
            }
        } elseif (!RetrievalMode::isLexical($effectiveMode)) {
            $effectiveMode = RetrievalMode::UNAVAILABLE; $rawMatches = []; $evidenceClass = 'UNAVAILABLE';
        }

        // 3. Assemble Ranked Candidates
        $items = [];
        foreach ($rawMatches as $m) {
            $topic = $m['topic'];
            $rankedCandidate = new RankedTopicCandidate(
                $topic->getTopicId(),
                $topic->getTitle(),
                $topic->getDescription(),
                $topic->getType(),
                $topic->getLecturerId(),
                $m['rank'],
                $m['score'],
                $effectiveMode,
                $m['explanation'],
                $m['matched_terms'],
                $m['matched_fields'],
                [
                    'provider'       => $providerName,
                    'model'          => $modelName,
                    'evidence_class' => $evidenceClass,
                    'degraded'       => $degraded,
                    'components'     => $m['components'] ?? ['lexical_score'=>$m['score']],
                    'authorization_scope_id' => $authorizationScope['scope_id'],
                    'authorization_binding'  => 'IN_PROCESS_DETERMINISTIC',
                ]
            );

            $items[] = $rankedCandidate->toArray();
        }

        // 4. Build Provenance Telemetry
        $latencyMs = (microtime(true) - $startTime) * 1000.0;
        $provenance = new RetrievalProvenance(
            $effectiveMode,
            $preferredMode,
            $degraded,
            $fallbackReason,
            $candidatePoolSize,
            count($items),
            $latencyMs,
            $providerName,
            $modelName,
            $evidenceClass
        );

        return [
            'items'      => $items,
            'provenance' => $provenance->toArray(),
            'authorization_scope' => $authorizationScope,
        ];
    }

    /**
     * Derives the deterministic identifier used to bind a retrieval result to
     * the exact actor, filters, and pre-authorized candidate ID set.
     *
     * This SHA-256 value is an in-process consistency identifier. It is not a
     * signature, MAC, authorization token, or proof against a hostile caller
     * that can replace the complete result envelope.
     *
     * @param array<string, mixed> $filters
     * @param int[] $candidateIds
     */
    /** Per-query min/max; equal nonzero values retain a tie, zero evidence stays zero. */
    private static function normalizeScores(array $scores): array
    {
        if ($scores === []) { return []; }
        $min = min($scores); $max = max($scores); $range = $max-$min;
        return array_map(static fn($v): float => $range > 1e-12 ? ($v-$min)/$range : ($max > 0.0 ? 1.0 : 0.0), $scores);
    }

    public static function deriveAuthorizationScopeId(
        UserIdentity $actor,
        array $filters,
        array $candidateIds
    ): string {
        $normalizedIds = array_values(array_unique(array_filter(
            array_map(static fn(mixed $id): int => (int)$id, $candidateIds),
            static fn(int $id): bool => $id > 0
        )));
        sort($normalizedIds, SORT_NUMERIC);

        $payload = [
            'version'       => self::AUTHORIZATION_SCOPE_VERSION,
            'actor_id'      => $actor->getId(),
            'actor_role'    => $actor->getRoleName(),
            'filters'       => self::canonicalizeScopeValue($filters),
            'candidate_ids' => $normalizedIds,
        ];

        $encoded = json_encode(
            $payload,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        );

        return self::AUTHORIZATION_SCOPE_VERSION . ':' . hash('sha256', $encoded);
    }

    /**
     * @param array<int, object> $candidates
     * @return array{
     *   scope_id: string,
     *   version: string,
     *   candidate_ids: int[],
     *   candidate_count: int,
     *   binding: string,
     *   trust_boundary: string
     * }
     */
    private function buildAuthorizationScope(
        UserIdentity $actor,
        array $filters,
        array $candidates
    ): array {
        $candidateIds = [];
        foreach ($candidates as $candidate) {
            if (method_exists($candidate, 'getTopicId')) {
                $candidateIds[] = (int)$candidate->getTopicId();
            }
        }
        $candidateIds = array_values(array_unique(array_filter(
            $candidateIds,
            static fn(int $id): bool => $id > 0
        )));
        sort($candidateIds, SORT_NUMERIC);

        return [
            'scope_id'        => self::deriveAuthorizationScopeId($actor, $filters, $candidateIds),
            'version'         => self::AUTHORIZATION_SCOPE_VERSION,
            'candidate_ids'   => $candidateIds,
            'candidate_count' => count($candidateIds),
            'binding'         => 'IN_PROCESS_DETERMINISTIC',
            'trust_boundary'  => 'NOT_CRYPTOGRAPHIC_AUTHENTICATION',
        ];
    }

    private static function canonicalizeScopeValue(mixed $value): mixed
    {
        if (!is_array($value)) {
            return is_scalar($value) || $value === null
                ? $value
                : ['unsupported_type' => get_debug_type($value)];
        }

        if (array_is_list($value)) {
            return array_map([self::class, 'canonicalizeScopeValue'], $value);
        }

        ksort($value, SORT_STRING);
        foreach ($value as $key => $item) {
            $value[$key] = self::canonicalizeScopeValue($item);
        }

        return $value;
    }
}
