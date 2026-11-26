<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Domain\ReadModel;

use InvalidArgumentException;

/**
 * LecturerIntelligenceView — Data Minimization Read Model for Supervisor Recommendation.
 * 
 * Strict Invariant: Exposes ONLY operational capacity, department affiliation, and academic
 * expertise vectors. Contains NO private personal contact information (phones, home addresses, private emails).
 */
final class LecturerIntelligenceView
{
    /**
     * @param string[] $skillKeywords
     */
    public function __construct(
        private readonly int $lecturerId,
        private readonly string $academicTitle,
        private readonly string $department,
        private readonly int $maxQuota,
        private readonly int $currentLoad,
        private readonly array $skillKeywords = [],
        private readonly int $historicalApprovedTopicsCount = 0,
        private readonly bool $isAvailable = true
    ) {
        if ($this->lecturerId <= 0) {
            throw new InvalidArgumentException("Lecturer ID must be a positive integer.");
        }
        if ($this->maxQuota < 0) {
            throw new InvalidArgumentException("Max quota cannot be negative.");
        }
        if ($this->currentLoad < 0) {
            throw new InvalidArgumentException("Current load cannot be negative.");
        }
    }

    public function getLecturerId(): int
    {
        return $this->lecturerId;
    }

    public function getAcademicTitle(): string
    {
        return $this->academicTitle;
    }

    public function getDepartment(): string
    {
        return $this->department;
    }

    public function getMaxQuota(): int
    {
        return $this->maxQuota;
    }

    public function getCurrentLoad(): int
    {
        return $this->currentLoad;
    }

    /**
     * @return string[]
     */
    public function getSkillKeywords(): array
    {
        return $this->skillKeywords;
    }

    public function getHistoricalApprovedTopicsCount(): int
    {
        return $this->historicalApprovedTopicsCount;
    }

    public function isAvailable(): bool
    {
        return $this->isAvailable;
    }

    public function getRemainingSlots(): int
    {
        return max(0, $this->maxQuota - $this->currentLoad);
    }

    public function isFeasible(): bool
    {
        return $this->isAvailable && ($this->currentLoad < $this->maxQuota);
    }

    public function toArray(): array
    {
        return [
            'lecturer_id'               => $this->lecturerId,
            'academic_title'            => $this->academicTitle,
            'department'                => $this->department,
            'max_quota'                 => $this->maxQuota,
            'current_load'              => $this->currentLoad,
            'remaining_slots'           => $this->getRemainingSlots(),
            'is_feasible'               => $this->isFeasible(),
            'skill_keywords'            => $this->skillKeywords,
            'historical_topics_count'   => $this->historicalApprovedTopicsCount,
        ];
    }
}
