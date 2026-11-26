<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Academic\Domain;

/**
 * AcademicSettings — Đối tượng chứa các cấu hình & ngưỡng học vụ hệ thống.
 *
 * Chỉ lưu trữ các cấu hình thuộc quyền sở hữu của phân hệ Academic (ngưỡng GPA,
 * số tín chỉ tối thiểu, chỉ tiêu tối đa của giảng viên, hạn chót đăng ký/báo cáo đồ án).
 */
class AcademicSettings
{
    private float $thesisMinGpa;
    private int $thesisMinCredits;
    private int $maxThesisPerLecturer;
    private int $maxInternPerLecturer;
    private ?string $registrationDeadline;
    private ?string $deadlineThesis;
    private ?string $deadlineInternship;
    private ?string $deadlineProposal;
    private ?string $deadlineFinalCode;
    private bool $autoAssignmentExecuted;

    public function __construct(
        float $thesisMinGpa = 2.0,
        int $thesisMinCredits = 100,
        int $maxThesisPerLecturer = 5,
        int $maxInternPerLecturer = 10,
        ?string $registrationDeadline = null,
        ?string $deadlineThesis = null,
        ?string $deadlineInternship = null,
        ?string $deadlineProposal = null,
        ?string $deadlineFinalCode = null,
        bool $autoAssignmentExecuted = false
    ) {
        $this->thesisMinGpa = $thesisMinGpa;
        $this->thesisMinCredits = $thesisMinCredits;
        $this->maxThesisPerLecturer = $maxThesisPerLecturer;
        $this->maxInternPerLecturer = $maxInternPerLecturer;
        $this->registrationDeadline = $registrationDeadline;
        $this->deadlineThesis = $deadlineThesis;
        $this->deadlineInternship = $deadlineInternship;
        $this->deadlineProposal = $deadlineProposal;
        $this->deadlineFinalCode = $deadlineFinalCode;
        $this->autoAssignmentExecuted = $autoAssignmentExecuted;
    }

    public function getThesisMinGpa(): float
    {
        return $this->thesisMinGpa;
    }

    public function getThesisMinCredits(): int
    {
        return $this->thesisMinCredits;
    }

    public function getMaxThesisPerLecturer(): int
    {
        return $this->maxThesisPerLecturer;
    }

    public function getMaxInternPerLecturer(): int
    {
        return $this->maxInternPerLecturer;
    }

    public function getRegistrationDeadline(): ?string
    {
        return $this->registrationDeadline;
    }

    public function getDeadlineThesis(): ?string
    {
        return $this->deadlineThesis;
    }

    public function getDeadlineInternship(): ?string
    {
        return $this->deadlineInternship;
    }

    public function getDeadlineProposal(): ?string
    {
        return $this->deadlineProposal;
    }

    public function getDeadlineFinalCode(): ?string
    {
        return $this->deadlineFinalCode;
    }

    public function isAutoAssignmentExecuted(): bool
    {
        return $this->autoAssignmentExecuted;
    }

    /**
     * Thẩm định xem sinh viên với điểm số và tín chỉ cụ thể có đạt ngưỡng học vụ hay không.
     */
    public function isStudentEligible(float $gpa, int $credits): bool
    {
        return ($gpa >= $this->thesisMinGpa) && ($credits >= $this->thesisMinCredits);
    }

    public function toArray(): array
    {
        return [
            'thesis_min_gpa'           => $this->thesisMinGpa,
            'thesis_min_credits'       => $this->thesisMinCredits,
            'max_thesis_per_lecturer'  => $this->maxThesisPerLecturer,
            'max_intern_per_lecturer'  => $this->maxInternPerLecturer,
            'registration_deadline'    => $this->registrationDeadline,
            'deadline_thesis'          => $this->deadlineThesis,
            'deadline_internship'      => $this->deadlineInternship,
            'deadline_proposal'        => $this->deadlineProposal,
            'deadline_final_code'      => $this->deadlineFinalCode,
            'auto_assignment_executed' => $this->autoAssignmentExecuted,
        ];
    }
}
