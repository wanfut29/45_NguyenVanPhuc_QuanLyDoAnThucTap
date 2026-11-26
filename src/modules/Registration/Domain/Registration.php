<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Domain;

use DateTimeImmutable;
use DomainException;
use InvalidArgumentException;
use SmartThesis\Shared\Domain\BaseEntity;

/**
 * Registration — Thực thể Đăng ký đề tài của Sinh viên.
 *
 * Chỉ sở hữu và quản lý 10 cột dữ liệu cốt lõi thuộc phân hệ M5:
 * id, student_id, topic_id, lecturer_id, status, rejection_reason,
 * registration_date, start_date, approved_at, binding_color.
 *
 * Tuyệt đối không quản lý các trường đề cương (M6) hay bảo vệ (M7/M8).
 */
class Registration extends BaseEntity
{
    private int $studentId;
    private int $topicId;
    private int $lecturerId;
    private RegistrationStatus $status;
    private ?string $rejectionReason;
    private DateTimeImmutable $registrationDate;
    private ?DateTimeImmutable $startDate;
    private ?DateTimeImmutable $approvedAt;
    private ?string $bindingColor;
    private ?int $sectionId;
    private ?int $groupId;
    private ?int $parentRegistrationId;

    public function __construct(
        ?int $id,
        int $studentId,
        int $topicId,
        int $lecturerId,
        RegistrationStatus $status,
        ?string $rejectionReason = null,
        ?DateTimeImmutable $registrationDate = null,
        ?DateTimeImmutable $startDate = null,
        ?DateTimeImmutable $approvedAt = null,
        ?string $bindingColor = null,
        ?int $sectionId = null,
        ?int $groupId = null,
        ?int $parentRegistrationId = null
    ) {
        parent::__construct($id, $registrationDate);

        if ($studentId <= 0) {
            throw new InvalidArgumentException("Mã sinh viên (student_id) phải là số nguyên dương hợp lệ.");
        }
        if ($topicId <= 0) {
            throw new InvalidArgumentException("Mã đề tài (topic_id) phải là số nguyên dương hợp lệ.");
        }
        if ($lecturerId <= 0) {
            throw new InvalidArgumentException("Mã giảng viên (lecturer_id) phải là số nguyên dương hợp lệ.");
        }

        $this->studentId = $studentId;
        $this->topicId = $topicId;
        $this->lecturerId = $lecturerId;
        $this->status = $status;
        $this->rejectionReason = $rejectionReason !== null ? trim($rejectionReason) : null;
        $this->registrationDate = $registrationDate ?? new DateTimeImmutable();
        $this->startDate = $startDate;
        $this->approvedAt = $approvedAt;
        $this->sectionId = ($sectionId !== null && $sectionId > 0) ? $sectionId : null;
        $this->groupId = ($groupId !== null && $groupId > 0) ? $groupId : null;
        $this->parentRegistrationId = ($parentRegistrationId !== null && $parentRegistrationId > 0) ? $parentRegistrationId : null;

        if ($bindingColor !== null) {
            $normalizedColor = strtolower(trim($bindingColor));
            if ($normalizedColor === '') {
                $this->bindingColor = null;
            } elseif (!in_array($normalizedColor, ['blue', 'green'], true)) {
                throw new InvalidArgumentException("Màu bìa không hợp lệ: '{$bindingColor}'. Chỉ chấp nhận 'blue' hoặc 'green'.");
            } else {
                $this->bindingColor = $normalizedColor;
            }
        } else {
            $this->bindingColor = null;
        }
    }

    /**
     * Khởi tạo bản đăng ký mới ở trạng thái chờ duyệt (Pending).
     */
    public static function createPending(
        int $studentId,
        int $topicId,
        int $lecturerId,
        ?string $bindingColor = null,
        ?int $sectionId = null,
        ?int $groupId = null,
        ?int $parentRegistrationId = null
    ): self {
        return new self(
            null,
            $studentId,
            $topicId,
            $lecturerId,
            new RegistrationStatus(RegistrationStatus::PENDING),
            null,
            new DateTimeImmutable(),
            null,
            null,
            $bindingColor,
            $sectionId,
            $groupId,
            $parentRegistrationId
        );
    }

    // =========================================================================
    // DOMAIN TRANSITIONS & ACTIONS
    // =========================================================================

    /**
     * Giảng viên hoặc Hệ thống phê duyệt đơn đăng ký đề tài.
     */
    public function approve(?DateTimeImmutable $approvedAt = null, ?DateTimeImmutable $startDate = null): void
    {
        $targetStatus = new RegistrationStatus(RegistrationStatus::APPROVED);
        if (!$this->status->canTransitionTo($targetStatus)) {
            throw new DomainException(
                "Không thể phê duyệt đơn đăng ký đang ở trạng thái '{$this->status->getValue()}'. Chỉ đơn 'pending' mới được duyệt."
            );
        }

        $this->status = $targetStatus;
        $this->approvedAt = $approvedAt ?? new DateTimeImmutable();
        if ($startDate !== null) {
            $this->startDate = $startDate;
        }
    }

    /**
     * Giảng viên từ chối đơn đăng ký hoặc tự động bị từ chối do triệt tiêu nguyện vọng.
     */
    public function reject(string $reason): void
    {
        $targetStatus = new RegistrationStatus(RegistrationStatus::REJECTED);
        if (!$this->status->canTransitionTo($targetStatus)) {
            throw new DomainException(
                "Không thể từ chối đơn đăng ký đang ở trạng thái '{$this->status->getValue()}'. Chỉ đơn 'pending' mới có thể từ chối."
            );
        }

        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw new InvalidArgumentException("Lý do từ chối đơn đăng ký không được để trống.");
        }

        $this->status = $targetStatus;
        $this->rejectionReason = $trimmedReason;
    }

    /**
     * Hủy đơn đăng ký đã phê duyệt (khi sinh viên xin rút được duyệt hoặc giảng viên dừng hướng dẫn).
     *
     * Thay thế hoàn toàn hành vi xóa cứng DELETE FROM registrations.
     */
    public function cancel(string $reason): void
    {
        $targetStatus = new RegistrationStatus(RegistrationStatus::CANCELLED);
        if (!$this->status->canTransitionTo($targetStatus)) {
            throw new DomainException(
                "Không thể hủy đơn đăng ký đang ở trạng thái '{$this->status->getValue()}'. Chỉ đơn 'approved' hoặc 'in_progress' mới có thể hủy."
            );
        }

        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw new InvalidArgumentException("Lý do hủy đơn đăng ký không được để trống.");
        }

        $this->status = $targetStatus;
        $this->rejectionReason = $trimmedReason;
    }

    /**
     * Chuyển hồ sơ thực tập đã duyệt sang trạng thái đang thực hiện ('in_progress') sau khi xác nhận QR.
     */
    public function startInProgress(): void
    {
        $targetStatus = new RegistrationStatus(RegistrationStatus::IN_PROGRESS);
        if (!$this->status->canTransitionTo($targetStatus)) {
            throw new DomainException(
                "Không thể bắt đầu thực hiện đơn đăng ký đang ở trạng thái '{$this->status->getValue()}'. Chỉ đơn 'approved' mới có thể chuyển sang 'in_progress'."
            );
        }

        $this->status = $targetStatus;
    }

    /**
     * Hoàn tất đề tài (sau khi đánh giá và nộp bản sửa hậu bảo vệ thành công).
     */
    public function complete(): void
    {
        if ($this->status->isCompleted()) {
            return; // Idempotent
        }

        $targetStatus = new RegistrationStatus(RegistrationStatus::COMPLETED);
        if (!$this->status->canTransitionTo($targetStatus)) {
            throw new DomainException(
                "Không thể hoàn tất đề tài đang ở trạng thái '{$this->status->getValue()}'. Chỉ đề tài đang thực hiện ('approved' hoặc 'in_progress') mới có thể hoàn tất."
            );
        }

        $this->status = $targetStatus;
    }

    /**
     * Cập nhật đề tài mới sau khi hoàn tất phân nhánh đề tài (Topic Change).
     */
    public function changeTopic(int $newTopicId): void
    {
        if ($newTopicId <= 0) {
            throw new InvalidArgumentException("Mã đề tài mới phải là số nguyên dương hợp lệ.");
        }
        if (!$this->isPending() && !$this->isApproved()) {
            throw new DomainException("Chỉ có thể đổi đề tài khi đơn ở trạng thái 'pending' hoặc 'approved'.");
        }
        $this->topicId = $newTopicId;
    }

    /**
     * Cập nhật đề tài và giảng viên mới sau khi hoàn tất chuyển nhượng (Topic Transfer).
     */
    public function transferSupervisor(int $newTopicId, int $newLecturerId): void
    {
        if ($newTopicId <= 0) {
            throw new InvalidArgumentException("Mã đề tài mới phải là số nguyên dương hợp lệ.");
        }
        if ($newLecturerId <= 0) {
            throw new InvalidArgumentException("Mã giảng viên mới phải là số nguyên dương hợp lệ.");
        }
        if (!$this->isPending() && !$this->isApproved()) {
            throw new DomainException("Chỉ có thể chuyển nhượng khi đơn ở trạng thái 'pending' hoặc 'approved'.");
        }
        $this->topicId = $newTopicId;
        $this->lecturerId = $newLecturerId;
    }

    /**
     * Cập nhật màu bìa báo cáo.
     */
    public function setBindingColor(?string $color): void
    {
        if ($color === null || trim($color) === '') {
            $this->bindingColor = null;
            return;
        }
        $normalizedColor = strtolower(trim($color));
        if (!in_array($normalizedColor, ['blue', 'green'], true)) {
            throw new InvalidArgumentException("Màu bìa không hợp lệ: '{$color}'. Chỉ chấp nhận 'blue' hoặc 'green'.");
        }
        $this->bindingColor = $normalizedColor;
    }

    public function setGroupId(?int $groupId): void
    {
        $this->groupId = ($groupId !== null && $groupId > 0) ? $groupId : null;
    }

    public function getSectionId(): ?int
    {
        return $this->sectionId;
    }

    public function getGroupId(): ?int
    {
        return $this->groupId;
    }

    public function getParentRegistrationId(): ?int
    {
        return $this->parentRegistrationId;
    }

    public function isCourseProject(): bool
    {
        return $this->sectionId !== null;
    }

    // =========================================================================
    // GETTERS & QUERY METHODS
    // =========================================================================

    public function getStudentId(): int
    {
        return $this->studentId;
    }

    public function getTopicId(): int
    {
        return $this->topicId;
    }

    public function getLecturerId(): int
    {
        return $this->lecturerId;
    }

    public function getStatus(): RegistrationStatus
    {
        return $this->status;
    }

    public function getRejectionReason(): ?string
    {
        return $this->rejectionReason;
    }

    public function getRegistrationDate(): DateTimeImmutable
    {
        return $this->registrationDate;
    }

    public function getStartDate(): ?DateTimeImmutable
    {
        return $this->startDate;
    }

    public function getApprovedAt(): ?DateTimeImmutable
    {
        return $this->approvedAt;
    }

    public function getBindingColor(): ?string
    {
        return $this->bindingColor;
    }

    public function isPending(): bool
    {
        return $this->status->isPending();
    }

    public function isApproved(): bool
    {
        return $this->status->isApproved();
    }

    public function isInProgress(): bool
    {
        return $this->status->isInProgress();
    }

    public function isRejected(): bool
    {
        return $this->status->isRejected();
    }

    public function isCancelled(): bool
    {
        return $this->status->isCancelled();
    }

    public function isCompleted(): bool
    {
        return $this->status->isCompleted();
    }

    public function toArray(): array
    {
        return [
            'id'                     => $this->id,
            'student_id'             => $this->studentId,
            'topic_id'               => $this->topicId,
            'lecturer_id'            => $this->lecturerId,
            'section_id'             => $this->sectionId,
            'group_id'               => $this->groupId,
            'parent_registration_id' => $this->parentRegistrationId,
            'status'                 => $this->status->getValue(),
            'rejection_reason'       => $this->rejectionReason,
            'registration_date'      => $this->registrationDate->format('Y-m-d H:i:s'),
            'start_date'             => $this->startDate?->format('Y-m-d'),
            'approved_at'            => $this->approvedAt?->format('Y-m-d H:i:s'),
            'binding_color'          => $this->bindingColor,
        ];
    }
}
