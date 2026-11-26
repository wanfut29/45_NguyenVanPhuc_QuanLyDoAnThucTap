<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Academic\Domain;

use DateTimeImmutable;
use InvalidArgumentException;
use SmartThesis\Shared\Domain\BaseEntity;

/**
 * CourseSection — Thực thể Lớp học phần Đồ án tín chỉ mở theo học kỳ (round_id).
 */
class CourseSection extends BaseEntity
{
    public const VALID_STATUSES = ['draft', 'open', 'in_progress', 'closed', 'archived'];

    private int $courseId;
    private int $roundId;
    private string $sectionCode;
    private int $lecturerId;
    private ?int $examinerId;
    private string $gradingMode;
    private float $supervisorWeight;
    private float $examinerWeight;
    private int $minTeamSize;
    private int $maxTeamSize;
    private int $maxStudents;
    private int $maxGroups;
    private bool $requireOutline;
    private bool $allowLineageInheritance;
    private ?DateTimeImmutable $enrollOpenAt;
    private ?DateTimeImmutable $enrollCloseAt;
    private string $status;
    private ?int $createdBy;
    private ?DateTimeImmutable $deletedAt;

    public function __construct(
        ?int $id,
        int $courseId,
        int $roundId,
        string $sectionCode,
        int $lecturerId,
        ?int $examinerId = null,
        string $gradingMode = Course::MODE_SUPERVISOR_ONLY,
        float $supervisorWeight = 1.00,
        float $examinerWeight = 0.00,
        int $minTeamSize = 1,
        int $maxTeamSize = 4,
        int $maxStudents = 60,
        int $maxGroups = 20,
        bool $requireOutline = false,
        bool $allowLineageInheritance = true,
        ?DateTimeImmutable $enrollOpenAt = null,
        ?DateTimeImmutable $enrollCloseAt = null,
        string $status = 'open',
        ?int $createdBy = null,
        ?DateTimeImmutable $createdAt = null,
        ?DateTimeImmutable $deletedAt = null
    ) {
        parent::__construct($id, $createdAt);

        $code = strtoupper(trim($sectionCode));
        if ($courseId <= 0 || $roundId <= 0 || $lecturerId <= 0) {
            throw new InvalidArgumentException('Thiếu khóa học phần, đợt học vụ hoặc giảng viên phụ trách.');
        }
        if ($code === '' || mb_strlen($code) > 64) {
            throw new InvalidArgumentException('Mã lớp học phần không hợp lệ (1–64 ký tự).');
        }
        if (!in_array($gradingMode, [Course::MODE_SUPERVISOR_ONLY, Course::MODE_DUAL_EXAMINER], true)) {
            throw new InvalidArgumentException('Chế độ chấm điểm lớp học phần không hợp lệ.');
        }
        if ($examinerId !== null && $examinerId === $lecturerId) {
            throw new InvalidArgumentException('Giảng viên vấn đáp phải khác giảng viên phụ trách lớp.');
        }
        if ($supervisorWeight < 0.0 || $examinerWeight < 0.0 || abs(($supervisorWeight + $examinerWeight) - 1.0) > 0.001) {
            throw new InvalidArgumentException('Tổng tỷ trọng điểm GVHD và GV vấn đáp phải bằng 1.00.');
        }
        if ($gradingMode === Course::MODE_DUAL_EXAMINER && ($examinerId === null || $examinerId <= 0)) {
            throw new InvalidArgumentException('Chế độ DUAL_EXAMINER bắt buộc chỉ định giảng viên vấn đáp (examiner_id).');
        }
        if ($gradingMode === Course::MODE_DUAL_EXAMINER && $examinerWeight <= 0.0) {
            throw new InvalidArgumentException('Chế độ DUAL_EXAMINER yêu cầu tỷ trọng GV vấn đáp > 0.');
        }
        if ($minTeamSize < 1 || $maxTeamSize > 4 || $minTeamSize > $maxTeamSize) {
            throw new InvalidArgumentException('Kích thước nhóm phải nằm trong khoảng 1–4.');
        }
        if ($maxStudents < 1 || $maxGroups < 1) {
            throw new InvalidArgumentException('Sĩ số lớp và số nhóm tối đa phải >= 1.');
        }
        if (!in_array($status, self::VALID_STATUSES, true)) {
            throw new InvalidArgumentException('Trạng thái lớp học phần không hợp lệ.');
        }

        $this->courseId = $courseId;
        $this->roundId = $roundId;
        $this->sectionCode = $code;
        $this->lecturerId = $lecturerId;
        $this->examinerId = ($examinerId !== null && $examinerId > 0) ? $examinerId : null;
        $this->gradingMode = $gradingMode;
        $this->supervisorWeight = round($supervisorWeight, 2);
        $this->examinerWeight = round($examinerWeight, 2);
        $this->minTeamSize = $minTeamSize;
        $this->maxTeamSize = $maxTeamSize;
        $this->maxStudents = $maxStudents;
        $this->maxGroups = $maxGroups;
        $this->requireOutline = $requireOutline;
        $this->allowLineageInheritance = $allowLineageInheritance;
        $this->enrollOpenAt = $enrollOpenAt;
        $this->enrollCloseAt = $enrollCloseAt;
        $this->status = $status;
        $this->createdBy = $createdBy;
        $this->deletedAt = $deletedAt;
    }

    public function getCourseId(): int { return $this->courseId; }
    public function getRoundId(): int { return $this->roundId; }
    public function getSectionCode(): string { return $this->sectionCode; }
    public function getLecturerId(): int { return $this->lecturerId; }
    public function getExaminerId(): ?int { return $this->examinerId; }
    public function getGradingMode(): string { return $this->gradingMode; }
    public function getSupervisorWeight(): float { return $this->supervisorWeight; }
    public function getExaminerWeight(): float { return $this->examinerWeight; }
    public function getMinTeamSize(): int { return $this->minTeamSize; }
    public function getMaxTeamSize(): int { return $this->maxTeamSize; }
    public function getMaxStudents(): int { return $this->maxStudents; }
    public function getMaxGroups(): int { return $this->maxGroups; }
    public function requiresOutline(): bool { return $this->requireOutline; }
    public function allowsLineageInheritance(): bool { return $this->allowLineageInheritance; }
    public function getEnrollOpenAt(): ?DateTimeImmutable { return $this->enrollOpenAt; }
    public function getEnrollCloseAt(): ?DateTimeImmutable { return $this->enrollCloseAt; }
    public function getStatus(): string { return $this->status; }
    public function getCreatedBy(): ?int { return $this->createdBy; }
    public function getDeletedAt(): ?DateTimeImmutable { return $this->deletedAt; }

    public function isEnrollmentOpen(?DateTimeImmutable $now = null): bool
    {
        if ($this->deletedAt !== null || $this->status !== 'open') {
            return false;
        }
        $clock = $now ?? new DateTimeImmutable();
        if ($this->enrollOpenAt !== null && $clock < $this->enrollOpenAt) {
            return false;
        }
        if ($this->enrollCloseAt !== null && $clock > $this->enrollCloseAt) {
            return false;
        }
        return true;
    }

    public function toArray(): array
    {
        return array_merge(parent::toArray(), [
            'course_id' => $this->courseId,
            'round_id' => $this->roundId,
            'section_code' => $this->sectionCode,
            'lecturer_id' => $this->lecturerId,
            'examiner_id' => $this->examinerId,
            'grading_mode' => $this->gradingMode,
            'supervisor_weight' => $this->supervisorWeight,
            'examiner_weight' => $this->examinerWeight,
            'min_team_size' => $this->minTeamSize,
            'max_team_size' => $this->maxTeamSize,
            'max_students' => $this->maxStudents,
            'max_groups' => $this->maxGroups,
            'require_outline' => $this->requireOutline,
            'allow_lineage_inheritance' => $this->allowLineageInheritance,
            'enroll_open_at' => $this->enrollOpenAt?->format('Y-m-d H:i:s'),
            'enroll_close_at' => $this->enrollCloseAt?->format('Y-m-d H:i:s'),
            'status' => $this->status,
            'is_enrollment_open' => $this->isEnrollmentOpen(),
            'created_by' => $this->createdBy,
            'deleted_at' => $this->deletedAt?->format('Y-m-d H:i:s'),
        ]);
    }
}
