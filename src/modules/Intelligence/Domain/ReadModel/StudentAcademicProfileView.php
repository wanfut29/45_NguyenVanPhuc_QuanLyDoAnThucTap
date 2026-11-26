<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Domain\ReadModel;

/**
 * StudentAcademicProfileView — Read Model capturing authoritative academic constraints and self-declared signals.
 * 
 * Strict Invariants:
 * - Skills in this view are strictly SELF_DECLARED.
 * - GPA and thesis_eligible are SCHOOL_AUTHORITATIVE facts.
 * - Used solely as read-only inputs for advisory topic recommendation.
 */
final class StudentAcademicProfileView
{
    /**
     * @param int $studentId
     * @param string $fullName
     * @param string $department
     * @param string[] $selfDeclaredSkills Array of skills declared in student Personal Profile
     * @param string $expertise Self-declared area of interest / expertise
     * @param float $gpa School-authoritative cumulative GPA
     * @param bool $thesisEligible School-authoritative eligibility for Capstone Thesis (1: ĐATN, 0: TTTN)
     * @param int|null $activeRegistrationId ID of existing active registration, if any
     * @param string|null $activeRegistrationStatus Status of existing active registration
     */
    public function __construct(
        private readonly int $studentId,
        private readonly string $fullName,
        private readonly string $department,
        private readonly array $selfDeclaredSkills,
        private readonly string $expertise,
        private readonly float $gpa,
        private readonly bool $thesisEligible,
        private readonly ?int $activeRegistrationId = null,
        private readonly ?string $activeRegistrationStatus = null
    ) {}

    public function getStudentId(): int
    {
        return $this->studentId;
    }

    public function getFullName(): string
    {
        return $this->fullName;
    }

    public function getDepartment(): string
    {
        return $this->department;
    }

    /**
     * @return string[]
     */
    public function getSelfDeclaredSkills(): array
    {
        return $this->selfDeclaredSkills;
    }

    public function getExpertise(): string
    {
        return $this->expertise;
    }

    public function getGpa(): float
    {
        return $this->gpa;
    }

    public function isThesisEligible(): bool
    {
        return $this->thesisEligible;
    }

    public function hasActiveRegistration(): bool
    {
        return $this->activeRegistrationId !== null && in_array($this->activeRegistrationStatus, ['pending', 'approved'], true);
    }

    public function getActiveRegistrationId(): ?int
    {
        return $this->activeRegistrationId;
    }

    public function getActiveRegistrationStatus(): ?string
    {
        return $this->activeRegistrationStatus;
    }

    /**
     * Data-minimized representation scoped by actor role.
     * 
     * Invariants (AI03F Data Minimization & Privacy Boundary):
     * - GPA is an internal informational fact and is NEVER transmitted in recommendation output.
     * - Self-declared skills and expertise are inputs to ranking; raw values are exposed only
     *   to the student themselves (self-actor).
     * - Management roles (Dean, Secretary, Admin, Lecturer) receive only identification,
     *   academic department, and authoritative constraint status needed for advisory supervision.
     * 
     * @return array<string, mixed>
     */
    public function toActorArray(string $actorRole, int $actorId): array
    {
        $base = [
            'student_id'                 => $this->studentId,
            'full_name'                  => $this->fullName,
            'department'                 => $this->department,
            'thesis_eligible'            => $this->thesisEligible,
            'has_active_registration'    => $this->hasActiveRegistration(),
            'active_registration_id'     => $this->activeRegistrationId,
            'active_registration_status' => $this->activeRegistrationStatus,
        ];

        if ($actorRole === 'student' && $actorId === $this->studentId) {
            $base['self_declared_skills'] = $this->selfDeclaredSkills;
            $base['expertise']            = $this->expertise;
        }

        return $base;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'student_id'                => $this->studentId,
            'full_name'                 => $this->fullName,
            'department'                => $this->department,
            'self_declared_skills'      => $this->selfDeclaredSkills,
            'expertise'                 => $this->expertise,
            'thesis_eligible'           => $this->thesisEligible,
            'has_active_registration'   => $this->hasActiveRegistration(),
            'active_registration_id'    => $this->activeRegistrationId,
            'active_registration_status'=> $this->activeRegistrationStatus,
        ];
    }
}
