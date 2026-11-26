<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Domain\Model;

/**
 * ProjectHealthAssessment — Complete, immutable assessment of academic project health and development.
 * 
 * Strict Invariants:
 * - Read-only analytical evaluation derived from authoritative Academic Core facts.
 * - Makes zero mutations to student grades, eligibility, registration, or defense status.
 * - Provides grounded evidence and factual explanations for every status.
 * - All thresholds are explicitly classified (INITIAL_ENGINEERING_HEURISTIC).
 */
final class ProjectHealthAssessment
{
    public const TRACK_THESIS         = 'THESIS_TRACK';
    public const TRACK_INTERNSHIP     = 'INTERNSHIP_TRACK';
    public const TRACK_COURSE_PROJECT = 'COURSE_PROJECT_TRACK';
    public const TRACK_UNKNOWN        = 'UNKNOWN_TRACK';

    public const COMPLETENESS_HIGH         = 'HIGH';
    public const COMPLETENESS_MODERATE     = 'MODERATE';
    public const COMPLETENESS_LOW          = 'LOW';
    public const COMPLETENESS_INSUFFICIENT = 'INSUFFICIENT';

    /**
     * @param int $studentId Target student ID
     * @param string $track Academic track (THESIS_TRACK or INTERNSHIP_TRACK)
     * @param string $overallStatus Health category from ProjectHealthStatus
     * @param string $currentPhase Current workflow lifecycle stage
     * @param array<string, ProjectHealthSignal> $signals Computed observable signals
     * @param array<int, StudentDevelopmentSignal> $developmentSignals Educational development metrics
     * @param string $dataCompleteness Level of evidence completeness
     * @param string[] $summaryExplanations Constructive, factual summary bullet points
     * @param string $evaluatedAt ISO-8601 evaluation timestamp
     * @param array<string, mixed> $provenance Evaluation metadata & rule versions
     * @param string $analyticsType Method classification (DETERMINISTIC_RULE_BASED)
     */
    public function __construct(
        private readonly int $studentId,
        private readonly string $track,
        private readonly string $overallStatus,
        private readonly string $currentPhase,
        private readonly array $signals,
        private readonly array $developmentSignals,
        private readonly string $dataCompleteness,
        private readonly array $summaryExplanations,
        private readonly string $evaluatedAt,
        private readonly array $provenance = [],
        private readonly string $analyticsType = 'DETERMINISTIC_RULE_BASED'
    ) {}

    public function getStudentId(): int
    {
        return $this->studentId;
    }

    public function getTrack(): string
    {
        return $this->track;
    }

    public function getOverallStatus(): string
    {
        return $this->overallStatus;
    }

    public function getCurrentPhase(): string
    {
        return $this->currentPhase;
    }

    /**
     * @return array<string, ProjectHealthSignal>
     */
    public function getSignals(): array
    {
        return $this->signals;
    }

    public function getSignal(string $signalId): ?ProjectHealthSignal
    {
        return $this->signals[$signalId] ?? null;
    }

    /**
     * @return array<int, StudentDevelopmentSignal>
     */
    public function getDevelopmentSignals(): array
    {
        return $this->developmentSignals;
    }

    public function getDataCompleteness(): string
    {
        return $this->dataCompleteness;
    }

    /**
     * @return string[]
     */
    public function getSummaryExplanations(): array
    {
        return $this->summaryExplanations;
    }

    public function getEvaluatedAt(): string
    {
        return $this->evaluatedAt;
    }

    /**
     * @return array<string, mixed>
     */
    public function getProvenance(): array
    {
        return $this->provenance;
    }

    public function getAnalyticsType(): string
    {
        return $this->analyticsType;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $signalsArray = [];
        foreach ($this->signals as $k => $sig) {
            $signalsArray[$k] = $sig->toArray();
        }

        $devSignalsArray = [];
        foreach ($this->developmentSignals as $dsig) {
            $devSignalsArray[] = $dsig->toArray();
        }

        return [
            'student_id' => $this->studentId,
            'track' => $this->track,
            'overall_status' => $this->overallStatus,
            'current_phase' => $this->currentPhase,
            'data_completeness' => $this->dataCompleteness,
            'summary_explanations' => $this->summaryExplanations,
            'signals' => $signalsArray,
            'development_signals' => $devSignalsArray,
            'evaluated_at' => $this->evaluatedAt,
            'analytics_type' => $this->analyticsType,
            'provenance' => $this->provenance,
        ];
    }
}
