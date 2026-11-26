<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Submission\Domain;

use DateTimeImmutable;
use DomainException;
use InvalidArgumentException;

/**
 * Outline — Domain Entity đại diện cho Đề cương nghiên cứu của một hồ sơ đăng ký.
 *
 * Quản lý vòng đời đề cương:
 * - Nộp đề cương (submitted) kèm mã băm SHA-256 và vector ngữ nghĩa (Gemini embedding).
 * - Phê duyệt (approved) -> kích hoạt mốc bắt đầu thực hiện dự án.
 * - Từ chối (rejected) kèm lý do -> yêu cầu sinh viên chỉnh sửa, nộp lại.
 *
 * Bất biến nghiệp vụ:
 * - INV-SUB-02: Không được phép nộp đè đề cương khi đã ở trạng thái 'approved'.
 */
class Outline
{
    private int $registrationId;
    private string $filePath;
    private OutlineStatus $status;
    private ?string $contentHash;
    private ?array $vector;
    private ?string $rejectionReason;
    private ?DateTimeImmutable $submittedAt;
    private ?DateTimeImmutable $approvedAt;

    public function __construct(
        int $registrationId,
        string $filePath,
        OutlineStatus $status,
        ?string $contentHash = null,
        ?array $vector = null,
        ?string $rejectionReason = null,
        ?DateTimeImmutable $submittedAt = null,
        ?DateTimeImmutable $approvedAt = null
    ) {
        if ($registrationId <= 0) {
            throw new InvalidArgumentException("Mã đăng ký (registrationId) phải là số nguyên dương.");
        }
        $trimmedPath = trim($filePath);
        if ($trimmedPath === '') {
            throw new InvalidArgumentException("Đường dẫn tệp đề cương không được để trống.");
        }

        $this->registrationId = $registrationId;
        $this->filePath = $trimmedPath;
        $this->status = $status;
        $this->contentHash = $contentHash !== null ? trim($contentHash) : null;
        $this->vector = $vector;
        $this->rejectionReason = $rejectionReason !== null ? trim($rejectionReason) : null;
        $this->submittedAt = $submittedAt ?? new DateTimeImmutable();
        $this->approvedAt = $approvedAt;
    }

    /**
     * Khởi tạo đề cương vừa được sinh viên nộp.
     */
    public static function createSubmitted(
        int $registrationId,
        string $filePath,
        ?string $contentHash = null,
        ?array $vector = null
    ): self {
        return new self(
            $registrationId,
            $filePath,
            new OutlineStatus(OutlineStatus::SUBMITTED),
            $contentHash,
            $vector,
            null,
            new DateTimeImmutable(),
            null
        );
    }

    /**
     * Tái nộp đề cương sau khi bị từ chối hoặc cần cập nhật (INV-SUB-02).
     */
    public function resubmit(
        string $newFilePath,
        ?string $newContentHash = null,
        ?array $newVector = null
    ): void {
        if ($this->status->isApproved()) {
            throw new DomainException("Đề cương đã được phê duyệt chính thức, không thể nộp lại (INV-SUB-02).");
        }

        $trimmedPath = trim($newFilePath);
        if ($trimmedPath === '') {
            throw new InvalidArgumentException("Đường dẫn tệp đề cương mới không được để trống.");
        }

        $this->filePath = $trimmedPath;
        $this->contentHash = $newContentHash !== null ? trim($newContentHash) : $this->contentHash;
        $this->vector = $newVector;
        $this->status = new OutlineStatus(OutlineStatus::SUBMITTED);
        $this->rejectionReason = null;
        $this->submittedAt = new DateTimeImmutable();
    }

    /**
     * Phê duyệt đề cương.
     */
    public function approve(): void
    {
        if (!$this->status->canApprove()) {
            throw new DomainException("Chỉ có thể phê duyệt đề cương khi ở trạng thái chờ duyệt hoặc đã nộp. Trạng thái hiện tại: {$this->status->getValue()}");
        }
        if (trim($this->filePath) === '' || trim((string)$this->contentHash) === '') {
            throw new DomainException("Đề cương phải có đường dẫn tệp và mã băm nội dung hợp lệ trước khi phê duyệt.");
        }

        $this->status = new OutlineStatus(OutlineStatus::APPROVED);
        $this->rejectionReason = null;
        $this->approvedAt = new DateTimeImmutable();
    }

    /**
     * Từ chối đề cương kèm lý do.
     */
    public function reject(string $reason): void
    {
        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw new InvalidArgumentException("Lý do từ chối đề cương không được để trống.");
        }

        if (!$this->status->canReject()) {
            throw new DomainException("Chỉ có thể từ chối đề cương khi ở trạng thái chờ duyệt hoặc đã nộp. Trạng thái hiện tại: {$this->status->getValue()}");
        }

        $this->status = new OutlineStatus(OutlineStatus::REJECTED);
        $this->rejectionReason = $trimmedReason;
    }

    // =========================================================================
    // GETTERS
    // =========================================================================

    public function getRegistrationId(): int
    {
        return $this->registrationId;
    }

    public function getFilePath(): string
    {
        return $this->filePath;
    }

    public function getStatus(): OutlineStatus
    {
        return $this->status;
    }

    public function getContentHash(): ?string
    {
        return $this->contentHash;
    }

    public function getVector(): ?array
    {
        return $this->vector;
    }

    public function getRejectionReason(): ?string
    {
        return $this->rejectionReason;
    }

    public function getSubmittedAt(): ?DateTimeImmutable
    {
        return $this->submittedAt;
    }

    public function getApprovedAt(): ?DateTimeImmutable
    {
        return $this->approvedAt;
    }

    public function isApproved(): bool
    {
        return $this->status->isApproved();
    }

    public function isSubmitted(): bool
    {
        return $this->status->isSubmitted();
    }

    public function isRejected(): bool
    {
        return $this->status->isRejected();
    }
}
