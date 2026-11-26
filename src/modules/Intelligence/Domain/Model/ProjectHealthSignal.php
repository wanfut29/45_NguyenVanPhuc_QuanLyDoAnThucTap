<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Domain\Model;

/**
 * ProjectHealthSignal — Immutable Value Object representing an observable project progress signal.
 * 
 * Strict Invariants:
 * - Signal strengths are normalized in [0.0, 1.0].
 * - Signal indicates observable academic behavior (e.g. reports, deadlines, submissions).
 * - Never includes psychological, emotional, or personality inferences.
 */
final class ProjectHealthSignal
{
    public const SIG_REPORT_REGULARITY     = 'REPORT_REGULARITY';
    public const SIG_DEADLINE_ADHERENCE    = 'DEADLINE_ADHERENCE';
    public const SIG_SUBMISSION_PROGRESS   = 'SUBMISSION_PROGRESS';
    public const SIG_FEEDBACK_RESPONSE     = 'FEEDBACK_RESPONSE';
    public const SIG_MILESTONE_PROGRESS    = 'PROJECT_MILESTONE_PROGRESS';
    public const SIG_DATA_COMPLETENESS     = 'DATA_COMPLETENESS';

    public const STATUS_HEALTHY          = 'HEALTHY';
    public const STATUS_NEEDS_ATTENTION  = 'NEEDS_ATTENTION';
    public const STATUS_AT_RISK          = 'AT_RISK';
    public const STATUS_INSUFFICIENT_DATA = 'INSUFFICIENT_DATA';

    /**
     * @param string $signalId Unique signal identifier (e.g. SIG_REPORT_REGULARITY)
     * @param string $signalType Signal dimension type
     * @param string $status Signal health status (HEALTHY, NEEDS_ATTENTION, AT_RISK, INSUFFICIENT_DATA)
     * @param float $signalStrength Normalized strength score in [0.0, 1.0]
     * @param array<string, mixed> $evidence Key-value factual metrics
     * @param string $source Academic Core data source table/view
     * @param string $observedAt ISO-8601 evaluation timestamp
     * @param string $explanation Factual, non-psychological explanation
     * @param string $heuristicClassification Classification of thresholds (e.g. INITIAL_ENGINEERING_HEURISTIC)
     */
    public function __construct(
        private readonly string $signalId,
        private readonly string $signalType,
        private readonly string $status,
        private readonly float $signalStrength,
        private readonly array $evidence,
        private readonly string $source,
        private readonly string $observedAt,
        private readonly string $explanation,
        private readonly string $heuristicClassification = 'INITIAL_ENGINEERING_HEURISTIC'
    ) {}

    public function getSignalId(): string
    {
        return $this->signalId;
    }

    public function getSignalType(): string
    {
        return $this->signalType;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getSignalStrength(): float
    {
        return $this->signalStrength;
    }

    /**
     * @return array<string, mixed>
     */
    public function getEvidence(): array
    {
        return $this->evidence;
    }

    public function getSource(): string
    {
        return $this->source;
    }

    public function getObservedAt(): string
    {
        return $this->observedAt;
    }

    public function getExplanation(): string
    {
        return $this->explanation;
    }

    public function getHeuristicClassification(): string
    {
        return $this->heuristicClassification;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'signal_id' => $this->signalId,
            'signal_type' => $this->signalType,
            'status' => $this->status,
            'signal_strength' => round($this->signalStrength, 4),
            'evidence' => $this->evidence,
            'source' => $this->source,
            'observed_at' => $this->observedAt,
            'explanation' => $this->explanation,
            'heuristic_classification' => $this->heuristicClassification,
        ];
    }
}
