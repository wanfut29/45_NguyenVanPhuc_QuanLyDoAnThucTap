<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Domain\Model;

use InvalidArgumentException;

/**
 * RankedTopicCandidate — Clean immutable Value Object representing an authorized ranked topic result.
 * 
 * Strict Invariant:
 * - Exposes only authorized display data, score, rank, explanation, and provenance.
 * - Never exposes raw vectors or private student/lecturer PII.
 */
final class RankedTopicCandidate
{
    /**
     * @param string[] $matchedTerms
     * @param string[] $matchedFields
     * @param array<string, mixed> $providerProvenance
     */
    public function __construct(
        private readonly int $topicId,
        private readonly string $title,
        private readonly string $description,
        private readonly string $type,
        private readonly int $lecturerId,
        private readonly int $rank,
        private readonly float $score,
        private readonly string $retrievalMode,
        private readonly string $explanation,
        private readonly array $matchedTerms = [],
        private readonly array $matchedFields = [],
        private readonly array $providerProvenance = []
    ) {
        if ($this->topicId <= 0) {
            throw new InvalidArgumentException("Topic ID must be positive.");
        }
        if ($this->rank <= 0) {
            throw new InvalidArgumentException("Rank must be 1-indexed positive integer.");
        }
        if ($this->score < 0.0) {
            throw new InvalidArgumentException("Score must be non-negative.");
        }
    }

    public function getTopicId(): int
    {
        return $this->topicId;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getLecturerId(): int
    {
        return $this->lecturerId;
    }

    public function getRank(): int
    {
        return $this->rank;
    }

    public function getScore(): float
    {
        return $this->score;
    }

    public function getRetrievalMode(): string
    {
        return $this->retrievalMode;
    }

    public function getExplanation(): string
    {
        return $this->explanation;
    }

    /**
     * @return string[]
     */
    public function getMatchedTerms(): array
    {
        return $this->matchedTerms;
    }

    /**
     * @return string[]
     */
    public function getMatchedFields(): array
    {
        return $this->matchedFields;
    }

    /**
     * @return array<string, mixed>
     */
    public function getProviderProvenance(): array
    {
        return $this->providerProvenance;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'topic_id'            => $this->topicId,
            'title'               => $this->title,
            'description'         => $this->description,
            'type'                => $this->type,
            'lecturer_id'         => $this->lecturerId,
            'rank'                => $this->rank,
            'score'               => round($this->score, 4),
            'retrieval_mode'      => $this->retrievalMode,
            'explanation'         => $this->explanation,
            'matched_terms'       => $this->matchedTerms,
            'matched_fields'      => $this->matchedFields,
            'provider_provenance' => $this->providerProvenance,
        ];
    }
}
