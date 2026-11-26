<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Domain\Model;

/**
 * RetrievalProvenance — Immutable Value Object capturing complete retrieval audit and provenance telemetry.
 */
final class RetrievalProvenance
{
    public function __construct(
        private readonly string $mode,
        private readonly string $requestedMode,
        private readonly bool $degraded,
        private readonly ?string $fallbackReason,
        private readonly int $candidatePoolSize,
        private readonly int $matchedCount,
        private readonly float $latencyMs,
        private readonly string $provider,
        private readonly ?string $model,
        private readonly string $evidenceClass
    ) {}

    public function getMode(): string
    {
        return $this->mode;
    }

    public function getRequestedMode(): string
    {
        return $this->requestedMode;
    }

    public function isDegraded(): bool
    {
        return $this->degraded;
    }

    public function getFallbackReason(): ?string
    {
        return $this->fallbackReason;
    }

    public function getCandidatePoolSize(): int
    {
        return $this->candidatePoolSize;
    }

    public function getMatchedCount(): int
    {
        return $this->matchedCount;
    }

    public function getLatencyMs(): float
    {
        return $this->latencyMs;
    }

    public function getProvider(): string
    {
        return $this->provider;
    }

    public function getModel(): ?string
    {
        return $this->model;
    }

    public function getEvidenceClass(): string
    {
        return $this->evidenceClass;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'mode'                => $this->mode,
            'actual_mode'         => match($this->mode) { 'LEXICAL_BM25','LEXICAL_TFIDF'=>'LEXICAL', 'SEMANTIC_REAL'=>'SEMANTIC', 'HYBRID_REAL'=>'HYBRID', default=>'UNAVAILABLE' },
            'requested_mode'      => $this->requestedMode,
            'degraded'            => $this->degraded,
            'fallback_reason'     => $this->fallbackReason,
            'candidate_pool_size' => $this->candidatePoolSize,
            'matched_count'       => $this->matchedCount,
            'latency_ms'          => round($this->latencyMs, 3),
            'provider'            => $this->provider,
            'model'               => $this->model,
            'evidence_class'      => $this->evidenceClass,
        ];
    }
}
