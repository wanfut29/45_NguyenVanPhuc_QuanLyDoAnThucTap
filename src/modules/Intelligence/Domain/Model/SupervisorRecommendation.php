<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Domain\Model;

use InvalidArgumentException;

/**
 * SupervisorRecommendation — Explainable, constraint-aware recommendation candidate.
 * 
 * Strict Invariant: Always includes operational quota headroom, constraint status badge,
 * and deterministic keyword evidence. Never returns an opaque rank.
 */
final class SupervisorRecommendation
{
    public const STATUS_FEASIBLE = 'FEASIBLE';
    public const STATUS_OVERLOAD = 'OVERLOAD';
    public const STATUS_INELIGIBLE = 'INELIGIBLE';

    /**
     * @param string[] $evidence
     */
    public function __construct(
        private readonly int $lecturerId,
        private readonly float $semanticScore,
        private readonly int $currentLoad,
        private readonly int $quota,
        private readonly string $constraintStatus,
        private readonly int $rank,
        private readonly array $evidence,
        private readonly string $modelVersion,
        private readonly string $generatedAt
    ) {
        if ($this->lecturerId <= 0) {
            throw new InvalidArgumentException("Lecturer ID must be positive.");
        }
        if ($this->rank <= 0) {
            throw new InvalidArgumentException("Rank must be positive.");
        }
        if (!in_array($this->constraintStatus, [self::STATUS_FEASIBLE, self::STATUS_OVERLOAD, self::STATUS_INELIGIBLE], true)) {
            throw new InvalidArgumentException("Invalid constraint status: {$this->constraintStatus}");
        }
    }

    public function getLecturerId(): int
    {
        return $this->lecturerId;
    }

    public function getSemanticScore(): float
    {
        return $this->semanticScore;
    }

    public function getCurrentLoad(): int
    {
        return $this->currentLoad;
    }

    public function getQuota(): int
    {
        return $this->quota;
    }

    public function getConstraintStatus(): string
    {
        return $this->constraintStatus;
    }

    public function getRank(): int
    {
        return $this->rank;
    }

    /**
     * @return string[]
     */
    public function getEvidence(): array
    {
        return $this->evidence;
    }

    public function getModelVersion(): string
    {
        return $this->modelVersion;
    }

    public function getGeneratedAt(): string
    {
        return $this->generatedAt;
    }

    public function isFeasible(): bool
    {
        return $this->constraintStatus === self::STATUS_FEASIBLE;
    }

    public function toArray(): array
    {
        return [
            'lecturer_id'        => $this->lecturerId,
            'semantic_score'     => round($this->semanticScore, 4),
            'current_load'       => $this->currentLoad,
            'quota'              => $this->quota,
            'remaining_slots'    => max(0, $this->quota - $this->currentLoad),
            'constraint_status'  => $this->constraintStatus,
            'final_rank'         => $this->rank,
            'evidence'           => $this->evidence,
            'model_version'      => $this->modelVersion,
            'generated_at'       => $this->generatedAt,
        ];
    }
}
