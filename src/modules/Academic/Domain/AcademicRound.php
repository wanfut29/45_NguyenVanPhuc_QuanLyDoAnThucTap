<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Academic\Domain;

use DateTimeImmutable;
use SmartThesis\Shared\Domain\BaseEntity;

/**
 * AcademicRound — Thực thể Đợt đăng ký làm khóa luận / đồ án tốt nghiệp.
 */
class AcademicRound extends BaseEntity
{
    private Semester $semester;
    private AcademicYear $academicYear;
    private DateTimeImmutable $startDate;
    private DateTimeImmutable $endDate;
    private string $status; // 'open' hoặc 'closed'
    private ?string $researchDirections;
    private ?string $quotas;
    private ?string $supervisors;
    private ?string $supplementalInfo;

    public function __construct(
        ?int $id,
        Semester $semester,
        AcademicYear $academicYear,
        DateTimeImmutable $startDate,
        DateTimeImmutable $endDate,
        string $status = 'open',
        ?string $researchDirections = null,
        ?string $quotas = null,
        ?string $supervisors = null,
        ?string $supplementalInfo = null,
        ?DateTimeImmutable $createdAt = null
    ) {
        parent::__construct($id, $createdAt);
        $this->semester = $semester;
        $this->academicYear = $academicYear;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->status = in_array($status, ['open', 'closed'], true) ? $status : 'open';
        $this->researchDirections = $researchDirections;
        $this->quotas = $quotas;
        $this->supervisors = $supervisors;
        $this->supplementalInfo = $supplementalInfo;
    }

    public function getSemester(): Semester
    {
        return $this->semester;
    }

    public function getAcademicYear(): AcademicYear
    {
        return $this->academicYear;
    }

    public function getStartDate(): DateTimeImmutable
    {
        return $this->startDate;
    }

    public function getEndDate(): DateTimeImmutable
    {
        return $this->endDate;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    public function isClosed(): bool
    {
        return $this->status === 'closed';
    }

    public function isExpired(): bool
    {
        $now = new DateTimeImmutable();
        return $now > $this->endDate;
    }

    public function open(): self
    {
        $this->status = 'open';
        $this->markAsUpdated();
        return $this;
    }

    public function close(): self
    {
        $this->status = 'closed';
        $this->markAsUpdated();
        return $this;
    }

    public function getResearchDirections(): ?string
    {
        return $this->researchDirections;
    }

    public function getQuotas(): ?string
    {
        return $this->quotas;
    }

    public function getSupervisors(): ?string
    {
        return $this->supervisors;
    }

    public function getSupplementalInfo(): ?string
    {
        return $this->supplementalInfo;
    }

    public function toArray(): array
    {
        return array_merge(parent::toArray(), [
            'semester'            => $this->semester->getValue(),
            'academic_year'       => $this->academicYear->getValue(),
            'start_date'          => $this->startDate->format('Y-m-d H:i:s'),
            'end_date'            => $this->endDate->format('Y-m-d H:i:s'),
            'status'              => $this->status,
            'is_open'             => $this->isOpen(),
            'is_expired'          => $this->isExpired(),
            'research_directions' => $this->researchDirections,
            'quotas'              => $this->quotas,
            'supervisors'         => $this->supervisors,
            'supplemental_info'   => $this->supplementalInfo,
        ]);
    }
}
