<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Domain\ReadModel;

/**
 * Minimal read-only projection of one explicitly selected project track.
 */
final class ProjectActivityReadModel
{
    public function __construct(
        private readonly int $studentId,
        private readonly ?array $thesisData = null,
        private readonly ?array $internshipData = null
    ) {}

    public function getStudentId(): int
    {
        return $this->studentId;
    }

    /** @return array<string, mixed>|null */
    public function getThesisData(): ?array
    {
        return $this->thesisData;
    }

    /** @return array<string, mixed>|null */
    public function getInternshipData(): ?array
    {
        return $this->internshipData;
    }

    public function hasThesisRegistration(): bool
    {
        return $this->thesisData !== null && !empty($this->thesisData['registration_id']);
    }

    public function hasInternship(): bool
    {
        return $this->internshipData !== null && !empty($this->internshipData['internship_id']);
    }

    public function getEffectiveTrack(?string $requestedTrack = null): string
    {
        if ($requestedTrack === 'INTERNSHIP_TRACK') {
            return $this->hasInternship() ? 'INTERNSHIP_TRACK' : 'UNKNOWN_TRACK';
        }
        if ($requestedTrack === 'THESIS_TRACK') {
            return $this->hasThesisRegistration() ? 'THESIS_TRACK' : 'UNKNOWN_TRACK';
        }

        if ($this->hasThesisRegistration() && $this->hasInternship()) {
            return 'UNKNOWN_TRACK';
        }
        if ($this->hasThesisRegistration()) {
            return 'THESIS_TRACK';
        }
        if ($this->hasInternship()) {
            return 'INTERNSHIP_TRACK';
        }
        return 'UNKNOWN_TRACK';
    }
}
