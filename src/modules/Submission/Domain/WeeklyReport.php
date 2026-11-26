<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Submission\Domain;

use DateTimeImmutable;
use DomainException;
use InvalidArgumentException;

/**
 * WeeklyReport — Domain Entity đại diện cho Báo cáo tiến độ tuần / Sổ nhật ký thực hiện (Weekly Logbook).
 *
 * Quản lý báo cáo từ Tuần 1 đến Tuần 15.
 * Bất biến:
 * - Tuần báo cáo phải nằm trong khoảng từ 1 đến 15.
 * - Khi sinh viên cập nhật nội dung, trạng thái được đưa về 'pending' để giảng viên duyệt lại.
 */
class WeeklyReport
{
    private const MIN_WEEK = 1;
    private const MAX_WEEK = 15;

    private ?int $id;
    private int $registrationId;
    private int $weekNumber;
    private string $reportPaper;
    private string $reportProduct;
    private ?string $filePath;
    private ?string $lecturerComment;
    private WeeklyReportStatus $status;
    private DateTimeImmutable $createdAt;
    private ?float $plagiarismScore;
    private ?string $integrityReportUrl;

    public function __construct(
        ?int $id,
        int $registrationId,
        int $weekNumber,
        string $reportPaper,
        string $reportProduct,
        ?string $filePath = null,
        ?string $lecturerComment = null,
        ?WeeklyReportStatus $status = null,
        ?DateTimeImmutable $createdAt = null,
        ?float $plagiarismScore = null,
        ?string $integrityReportUrl = null
    ) {
        if ($registrationId <= 0) {
            throw new InvalidArgumentException("Mã đăng ký (registrationId) phải là số nguyên dương.");
        }
        if ($weekNumber < self::MIN_WEEK || $weekNumber > self::MAX_WEEK) {
            throw new InvalidArgumentException("Tuần báo cáo không hợp lệ: {$weekNumber}. Phải từ " . self::MIN_WEEK . " đến " . self::MAX_WEEK . ".");
        }

        $this->id = $id;
        $this->registrationId = $registrationId;
        $this->weekNumber = $weekNumber;
        $this->reportPaper = trim($reportPaper);
        $this->reportProduct = trim($reportProduct);
        $this->filePath = $filePath !== null ? trim($filePath) : null;
        $this->lecturerComment = $lecturerComment !== null ? trim($lecturerComment) : null;
        $this->status = $status ?? new WeeklyReportStatus(WeeklyReportStatus::PENDING);
        $this->createdAt = $createdAt ?? new DateTimeImmutable();
        $this->plagiarismScore = $plagiarismScore;
        $this->integrityReportUrl = $integrityReportUrl;
    }

    /**
     * Khởi tạo báo cáo tuần mới do sinh viên nộp.
     */
    public static function create(
        int $registrationId,
        int $weekNumber,
        string $reportPaper,
        string $reportProduct,
        ?string $filePath = null
    ): self {
        return new self(
            null,
            $registrationId,
            $weekNumber,
            $reportPaper,
            $reportProduct,
            $filePath,
            null,
            new WeeklyReportStatus(WeeklyReportStatus::PENDING),
            new DateTimeImmutable()
        );
    }

    /**
     * Cập nhật nội dung báo cáo tuần (tái nộp).
     * Đưa trạng thái về 'pending' để giảng viên duyệt lại.
     */
    public function updateContent(
        string $reportPaper,
        string $reportProduct,
        ?string $filePath = null
    ): void {
        $this->reportPaper = trim($reportPaper);
        $this->reportProduct = trim($reportProduct);
        if ($filePath !== null) {
            $this->filePath = trim($filePath);
        }
        $this->status = new WeeklyReportStatus(WeeklyReportStatus::PENDING);
        $this->createdAt = new DateTimeImmutable();
    }

    /**
     * Giảng viên phản hồi / duyệt báo cáo.
     */
    public function review(string $status, ?string $comment = null): void
    {
        $newStatus = new WeeklyReportStatus($status);
        if ($newStatus->isPending()) {
            throw new DomainException("Không thể duyệt báo cáo về trạng thái 'pending'.");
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

    public function getWeekNumber(): int
    {
        return $this->weekNumber;
    }

    public function getReportPaper(): string
    {
        return $this->reportPaper;
    }

    public function getReportProduct(): string
    {
        return $this->reportProduct;
    }

    public function getFilePath(): ?string
    {
        return $this->filePath;
    }

    public function getLecturerComment(): ?string
    {
        return $this->lecturerComment;
    }

    public function getStatus(): WeeklyReportStatus
    {
        return $this->status;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getPlagiarismScore(): ?float
    {
        return $this->plagiarismScore;
    }

    public function getIntegrityReportUrl(): ?string
    {
        return $this->integrityReportUrl;
    }
}
