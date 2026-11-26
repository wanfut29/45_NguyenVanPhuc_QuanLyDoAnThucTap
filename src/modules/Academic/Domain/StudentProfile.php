<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Academic\Domain;

use SmartThesis\Shared\Domain\BaseEntity;

/**
 * StudentProfile — Thực thể Hồ sơ học vụ sinh viên.
 *
 * Quản lý kết quả học tập (GPA, tín chỉ tích lũy, lớp, điểm rèn luyện)
 * và thẩm định điều kiện làm khóa luận/đồ án tốt nghiệp.
 */
class StudentProfile extends BaseEntity
{
    private int $userId;
    private ?string $className;
    private int $creditsAccumulated;
    private int $totalCreditsRequired;
    private float $gpa;
    private bool $thesisEligible;
    private int $conductPoints;
    private int $trainingPoints;
    private ?string $department;

    public function __construct(
        int $userId,
        ?string $className = null,
        int $creditsAccumulated = 0,
        int $totalCreditsRequired = 150,
        float $gpa = 0.0,
        bool $thesisEligible = false,
        int $conductPoints = 75,
        int $trainingPoints = 0,
        ?string $department = null
    ) {
        parent::__construct($userId);
        $this->userId = $userId;
        $this->className = $className;
        $this->creditsAccumulated = $creditsAccumulated;
        $this->totalCreditsRequired = $totalCreditsRequired;
        $this->gpa = $gpa;
        $this->thesisEligible = $thesisEligible;
        $this->conductPoints = $conductPoints;
        $this->trainingPoints = $trainingPoints;
        $this->department = $department;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getClassName(): ?string
    {
        return $this->className;
    }

    public function setClassName(?string $className): self
    {
        $this->className = $className;
        $this->markAsUpdated();
        return $this;
    }

    public function getCreditsAccumulated(): int
    {
        return $this->creditsAccumulated;
    }

    public function setCreditsAccumulated(int $credits): self
    {
        $this->creditsAccumulated = $credits;
        $this->markAsUpdated();
        return $this;
    }

    public function getTotalCreditsRequired(): int
    {
        return $this->totalCreditsRequired;
    }

    public function getGpa(): float
    {
        return $this->gpa;
    }

    public function setGpa(float $gpa): self
    {
        $this->gpa = $gpa;
        $this->markAsUpdated();
        return $this;
    }

    public function isThesisEligibleFlag(): bool
    {
        return $this->thesisEligible;
    }

    public function setThesisEligible(bool $eligible): self
    {
        $this->thesisEligible = $eligible;
        $this->markAsUpdated();
        return $this;
    }

    public function getConductPoints(): int
    {
        return $this->conductPoints;
    }

    public function getTrainingPoints(): int
    {
        return $this->trainingPoints;
    }

    public function getDepartment(): ?string
    {
        return $this->department;
    }

    /**
     * Quy tắc nghiệp vụ thẩm định sinh viên có đủ điều kiện nhận đồ án tốt nghiệp hay không (Điều 3).
     *
     * @param float $minGpa Ngưỡng GPA tối thiểu (mặc định 2.8 theo Điều 3)
     * @param int $minCredits Ngưỡng số tín chỉ tích lũy tối thiểu (mặc định 100)
     * @param int $minConduct Ngưỡng điểm rèn luyện tối thiểu (mặc định 80)
     * @return bool
     */
    public function isEligibleForThesis(float $minGpa = 2.8, int $minCredits = 100, int $minConduct = 80): bool
    {
        if ($this->thesisEligible) {
            return true;
        }

        return ($this->gpa >= $minGpa)
            && ($this->creditsAccumulated >= $minCredits)
            && ($this->conductPoints >= $minConduct)
            && ($this->conductPoints <= 100);
    }

    public function toArray(): array
    {
        return array_merge(parent::toArray(), [
            'user_id'                => $this->userId,
            'class_name'             => $this->className,
            'credits_accumulated'    => $this->creditsAccumulated,
            'total_credits_required' => $this->totalCreditsRequired,
            'gpa'                    => $this->gpa,
            'thesis_eligible'        => $this->thesisEligible,
            'is_eligible_for_thesis' => $this->isEligibleForThesis(),
            'conduct_points'         => $this->conductPoints,
            'training_points'        => $this->trainingPoints,
            'department'             => $this->department,
        ]);
    }
}
