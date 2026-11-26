<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Submission\Domain;

use DateTimeImmutable;
use DomainException;
use InvalidArgumentException;

/**
 * FinalSubmission — Domain Entity đại diện cho Sản phẩm Đồ án Tốt nghiệp nộp cuối kỳ.
 *
 * Khớp bảng `submissions` trong MySQL.
 * Chịu trách nhiệm quản lý:
 * - Tệp ZIP sản phẩm và báo cáo.
 * - Mã băm bản quyền (SHA-256) và con dấu thời gian (TSA Serial).
 * - Kết quả quét tương đồng mã nguồn (Winnowing Fingerprints).
 * - Đánh giá và phê duyệt của Giảng viên hướng dẫn.
 */
class FinalSubmission
{
    private ?int $id;
    private int $registrationId;
    private string $filePath;
    private string $fileName;
    private ?string $note;
    private PlagiarismStatus $plagiarismStatus;
    private ?float $plagiarismScore;
    private ?float $aiGeneratedScore;
    private ?string $integrityReportUrl;
    private ?string $copyrightHash;
    private ?string $tsaSerial;
    private ?string $plagiarismDetails;
    private DateTimeImmutable $submittedAt;
    private FinalSubmissionStatus $status;
    private ?string $lecturerComment;

    public function __construct(
        ?int $id,
        int $registrationId,
        string $filePath,
        string $fileName,
        ?string $note = null,
        ?PlagiarismStatus $plagiarismStatus = null,
        ?float $plagiarismScore = null,
        ?float $aiGeneratedScore = null,
        ?string $integrityReportUrl = null,
        ?string $copyrightHash = null,
        ?string $tsaSerial = null,
        ?string $plagiarismDetails = null,
        ?DateTimeImmutable $submittedAt = null,
        ?FinalSubmissionStatus $status = null,
        ?string $lecturerComment = null
    ) {
        if ($registrationId <= 0) {
            throw new InvalidArgumentException("Mã đăng ký (registrationId) phải là số nguyên dương.");
        }
        $trimmedPath = trim($filePath);
        if ($trimmedPath === '') {
            throw new InvalidArgumentException("Đường dẫn tệp đồ án không được để trống.");
        }
        $trimmedName = trim($fileName);
        if ($trimmedName === '') {
            throw new InvalidArgumentException("Tên tệp đồ án không được để trống.");
        }

        $this->id = $id;
        $this->registrationId = $registrationId;
        $this->filePath = $trimmedPath;
        $this->fileName = $trimmedName;
        $this->note = $note !== null ? trim($note) : null;
        $this->plagiarismStatus = $plagiarismStatus ?? new PlagiarismStatus(PlagiarismStatus::PENDING);
        $this->plagiarismScore = $plagiarismScore;
        $this->aiGeneratedScore = $aiGeneratedScore;
        $this->integrityReportUrl = $integrityReportUrl;
        $this->copyrightHash = $copyrightHash;
        $this->tsaSerial = $tsaSerial;
        $this->plagiarismDetails = $plagiarismDetails;
        $this->submittedAt = $submittedAt ?? new DateTimeImmutable();
        $this->status = $status ?? new FinalSubmissionStatus(FinalSubmissionStatus::PENDING);
        $this->lecturerComment = $lecturerComment !== null ? trim($lecturerComment) : null;
    }

    /**
     * Khởi tạo bản nộp đồ án cuối kỳ mới từ sinh viên.
     */
    public static function createSubmitted(
        int $registrationId,
        string $filePath,
        string $fileName,
        ?string $note = null
    ): self {
        return new self(
            null,
            $registrationId,
            $filePath,
            $fileName,
            $note,
            new PlagiarismStatus(PlagiarismStatus::PENDING),
            null,
            null,
            null,
            null,
            null,
            null,
            new DateTimeImmutable(),
            new FinalSubmissionStatus(FinalSubmissionStatus::PENDING),
            null
        );
    }

    /**
     * Gắn kết quả chứng thực bản quyền và kiểm tra tương đồng mã nguồn.
     */
    public function attachIntegrity(
        string $copyrightHash,
        ?string $tsaSerial,
        float $score,
        PlagiarismStatus $status,
        ?string $details = null
    ): void {
        $this->copyrightHash = trim($copyrightHash);
        $this->tsaSerial = $tsaSerial !== null ? trim($tsaSerial) : null;
        $this->plagiarismScore = round($score, 2);
        $this->plagiarismStatus = $status;
        $this->plagiarismDetails = $details;
    }

    /**
     * Giảng viên hướng dẫn phê duyệt hoặc từ chối sản phẩm đồ án.
     */
    public function review(string $status, ?string $comment = null, bool $requireVerifiedPlagiarism = true): void
    {
        if (!$this->status->isPending()) {
            throw new DomainException('Final submission is not pending or is already finalized.');
        }
        $newStatus = new FinalSubmissionStatus($status);
        if ($newStatus->isPending() || $newStatus->isSubmitted() || $newStatus->getValue() === FinalSubmissionStatus::NONE) {
            throw new DomainException("Giảng viên chỉ có thể duyệt (approved) hoặc từ chối (rejected) sản phẩm đồ án.");
        }

        if ($newStatus->isApproved()) {
            if ($this->plagiarismStatus->isFailed()) {
                throw new DomainException('Không thể duyệt bản nộp cuối kỳ khi kết quả kiểm tra đạo văn không đạt (failed).');
            }
            if ($requireVerifiedPlagiarism
                && in_array($this->plagiarismStatus->getValue(), [PlagiarismStatus::PENDING, PlagiarismStatus::SCANNING], true)) {
                throw new DomainException("Không thể duyệt bản nộp cuối kỳ khi quét kiểm tra đạo văn chưa hoàn tất ({$this->plagiarismStatus->getValue()}).");
            }
        }

        $this->status = $newStatus;
        $this->lecturerComment = $comment !== null ? trim($comment) : null;
    }

    // =========================================================================
    // GETTERS
    // =========================================================================

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        if ($this->id !== null) {
            throw new DomainException("Không thể ghi đè ID của thực thể đã tồn tại.");
        }
        $this->id = $id;
    }

    public function getRegistrationId(): int
    {
        return $this->registrationId;
    }

    public function getFilePath(): string
    {
        return $this->filePath;
    }

    public function getFileName(): string
    {
        return $this->fileName;
    }

    public function getNote(): ?string
    {
        return $this->note;
    }

    public function getPlagiarismStatus(): PlagiarismStatus
    {
        return $this->plagiarismStatus;
    }

    public function getPlagiarismScore(): ?float
    {
        return $this->plagiarismScore;
    }

    public function getAiGeneratedScore(): ?float
    {
        return $this->aiGeneratedScore;
    }

    public function getIntegrityReportUrl(): ?string
    {
        return $this->integrityReportUrl;
    }

    public function getCopyrightHash(): ?string
    {
        return $this->copyrightHash;
    }

    public function getTsaSerial(): ?string
    {
        return $this->tsaSerial;
    }

    public function getPlagiarismDetails(): ?string
    {
        return $this->plagiarismDetails;
    }

    public function getSubmittedAt(): DateTimeImmutable
    {
        return $this->submittedAt;
    }

    public function getStatus(): FinalSubmissionStatus
    {
        return $this->status;
    }

    public function getLecturerComment(): ?string
    {
        return $this->lecturerComment;
    }

    public function isApproved(): bool
    {
        return $this->status->isApproved();
    }

    public function isRejected(): bool
    {
        return $this->status->isRejected();
    }
}
