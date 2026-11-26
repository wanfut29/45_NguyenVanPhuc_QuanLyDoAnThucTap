<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Domain\Model;

/**
 * StudentDevelopmentSignal — Longitudinal educational indicator.
 * 
 * Strict Invariants:
 * - Separates OBSERVABLE_SIGNAL from subjective INTERPRETATION.
 * - Records cadence, regularity, revision cycles, and evidence accumulation.
 * - Never diagnoses motivation, character, or psychological state.
 */
final class StudentDevelopmentSignal
{
    /**
     * @param string $signalKey Metric identifier (e.g. reporting_consistency, submission_regularity)
     * @param float $normalizedMetric Value in [0.0, 1.0]
     * @param string $observableFact Factual empirical statement
     * @param array<string, mixed> $evidenceDetails Underlying factual data points
     * @param string $interpretationBoundary Marker enforcing objective boundary
     */
    public function __construct(
        private readonly string $signalKey,
        private readonly float $normalizedMetric,
        private readonly string $observableFact,
        private readonly array $evidenceDetails = [],
        private readonly string $interpretationBoundary = 'OBSERVABLE_SIGNAL_ONLY'
    ) {}

    public function getSignalKey(): string
    {
        return $this->signalKey;
    }

    public function getNormalizedMetric(): float
    {
        return $this->normalizedMetric;
    }

    public function getObservableFact(): string
    {
        return $this->observableFact;
    }

    /**
     * @return array<string, mixed>
     */
    public function getEvidenceDetails(): array
    {
        return $this->evidenceDetails;
    }

    public function getInterpretationBoundary(): string
    {
        return $this->interpretationBoundary;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'signal_key' => $this->signalKey,
            'normalized_metric' => round($this->normalizedMetric, 4),
            'observable_fact' => $this->observableFact,
            'evidence_details' => $this->evidenceDetails,
            'interpretation_boundary' => $this->interpretationBoundary,
        ];
    }
}
