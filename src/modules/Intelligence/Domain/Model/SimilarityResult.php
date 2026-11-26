<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Domain\Model;

use InvalidArgumentException;

/**
 * SimilarityResult — Immutable value object representing a ranked candidate retrieval result.
 * 
 * Strict Invariant: Reports 'semantic_score' and 'evidence'.
 * MUST NEVER convert cosine score to a 'plagiarism percentage'.
 */
final class SimilarityResult
{
    public function __construct(
        private readonly int $candidateId,
        private readonly int $rank,
        private readonly float $semanticScore,
        private readonly string $evidence,
        private readonly string $modelCode,
        private readonly int $dimension,
        private readonly string $generatedAt
    ) {
        if ($this->candidateId <= 0) {
            throw new InvalidArgumentException("Candidate ID must be positive.");
        }
        if ($this->rank <= 0) {
            throw new InvalidArgumentException("Rank must be positive.");
        }
        if ($this->semanticScore < -1.0 || $this->semanticScore > 1.0) {
            throw new InvalidArgumentException("Cosine semantic score must be within [-1.0, 1.0].");
        }
    }

    public function getCandidateId(): int
    {
        return $this->candidateId;
    }

    public function getRank(): int
    {
        return $this->rank;
    }

    public function getSemanticScore(): float
    {
        return $this->semanticScore;
    }

    public function getEvidence(): string
    {
        return $this->evidence;
    }

    public function getModelCode(): string
    {
        return $this->modelCode;
    }

    public function getDimension(): int
    {
        return $this->dimension;
    }

    public function getGeneratedAt(): string
    {
        return $this->generatedAt;
    }

    public function toArray(): array
    {
        return [
            'candidate_id'    => $this->candidateId,
            'rank'            => $this->rank,
            'semantic_score'  => round($this->semanticScore, 4),
            'evidence'        => $this->evidence,
            'model'           => $this->modelCode,
            'dimension'       => $this->dimension,
            'generated_at'    => $this->generatedAt,
        ];
    }
}
