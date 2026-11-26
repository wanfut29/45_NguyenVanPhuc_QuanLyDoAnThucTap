<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Submission\Domain;

use InvalidArgumentException;

/**
 * PlagiarismAssessment — Value Object đại diện cho kết quả đánh giá tính liêm chính và tỷ lệ trùng lặp.
 *
 * Bất biến:
 * - INV-SUB-05: Ngưỡng tương đồng kế thừa hiện tại là 30.0%; không xác nhận nguồn quy định.
 *   Nếu tỷ lệ tương đồng >= 30.0%, hệ thống tự động gán nhãn vi phạm (FAILED).
 */
class PlagiarismAssessment
{
    public const MAX_ALLOWED_SIMILARITY_THRESHOLD = 30.0;

    private float $score;
    private PlagiarismStatus $status;
    private ?string $report;
    private ?int $matchedRegistrationId;
    private ?array $matches;

    public function __construct(
        float $score,
        ?PlagiarismStatus $status = null,
        ?string $report = null,
        ?int $matchedRegistrationId = null,
        ?array $matches = null
    ) {
        if (!is_finite($score) || $score < 0.0 || $score > 100.0) {
            throw new InvalidArgumentException("Điểm tương đồng phải nằm trong khoảng [0.0, 100.0]. Giá trị nhận được: {$score}");
        }

        $this->score = round($score, 2);

        // Quy tắc INV-SUB-05: Tự động xác định trạng thái dựa trên ngưỡng 30%
        if ($status === null) {
            $statusValue = ($this->score >= self::MAX_ALLOWED_SIMILARITY_THRESHOLD)
                ? PlagiarismStatus::FAILED
                : PlagiarismStatus::PASSED;
            $this->status = new PlagiarismStatus($statusValue);
        } else {
            $expected = $this->score >= self::MAX_ALLOWED_SIMILARITY_THRESHOLD ? PlagiarismStatus::FAILED : PlagiarismStatus::PASSED;
            if ($status->getValue() !== $expected) throw new InvalidArgumentException('Inconsistent completed assessment status.');
            $this->status = $status;
        }

        $this->report = $report !== null ? trim($report) : null;
        $this->matchedRegistrationId = $matchedRegistrationId;
        $this->matches = $matches;
    }

    public static function createFromScan(
        float $score,
        ?string $report = null,
        ?int $matchedRegistrationId = null,
        ?array $matches = null
    ): self {
        $statusValue = ($score >= self::MAX_ALLOWED_SIMILARITY_THRESHOLD)
            ? PlagiarismStatus::FAILED
            : PlagiarismStatus::PASSED;

        return new self(
            $score,
            new PlagiarismStatus($statusValue),
            $report,
            $matchedRegistrationId,
            $matches
        );
    }

    public function getScore(): float
    {
        return $this->score;
    }

    public function getStatus(): PlagiarismStatus
    {
        return $this->status;
    }

    public function getReport(): ?string
    {
        return $this->report;
    }

    public function getMatchedRegistrationId(): ?int
    {
        return $this->matchedRegistrationId;
    }

    public function getMatches(): ?array
    {
        return $this->matches;
    }

    public function isPassed(): bool
    {
        return $this->status->isPassed();
    }

    public function isFailed(): bool
    {
        return $this->status->isFailed();
    }
}
