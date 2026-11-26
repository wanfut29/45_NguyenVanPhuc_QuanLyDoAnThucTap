<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Submission\Domain;

/**
 * SubmissionRepositoryInterface — Hợp đồng lưu trữ và truy xuất thực thể Đề cương và Đồ án cuối kỳ.
 *
 * Chỉ cho phép thao tác trên các cột CSDL thuộc sở hữu của phân hệ Submission:
 * - Bảng `submissions`
 * - Bảng `plagiarism_scans`
 * - Bảng `code_fingerprints`
 * - 8 cột downstream trong bảng `registrations`:
 *   outline_file, outline_status, outline_vector, outline_content_hash,
 *   plagiarism_score, plagiarism_status, plagiarism_report, final_submission_status
 *
 * TUYỆT ĐỐI KHÔNG can thiệp vào các cột Defense hay Evaluation.
 */
interface SubmissionRepositoryInterface
{
    /**
     * Lưu thông tin đề cương (tạo mới hoặc cập nhật).
     */
    public function saveOutline(Outline $outline): void;
    public function saveOutlineScan(int $id, ?string $hash, ?array $vector): void;

    /**
     * Tra cứu đề cương theo ID đăng ký.
     */
    public function findOutlineByRegistrationId(int $registrationId): ?Outline;

    /**
     * Phê duyệt trạng thái đề cương; Registration sở hữu ngày bắt đầu.
     */
    public function approveOutline(int $registrationId): void;

    /**
     * Từ chối đề cương kèm lý do.
     */
    public function rejectOutline(int $registrationId, string $reason): void;

    /**
     * Tra cứu bản đăng ký khác có cùng mã băm đề cương (Phát hiện trùng lặp 100%).
     */
    public function findOutlineVectors(int $excludeRegId): array;

    public function findRegistrationByOutlineHash(string $hash, int $excludeRegId): ?array;

    /**
     * Cập nhật kết quả quét đạo văn đề cương vào bảng registrations.
     */
    public function updateRegistrationPlagiarismResult(
        int $registrationId,
        float $score,
        string $status,
        ?string $report = null
    ): void;

    /**
     * Lưu bản nộp đồ án cuối kỳ vào bảng submissions.
     */
    public function saveFinalIntegrity(FinalSubmission $submission): void;

    public function saveFinalSubmission(FinalSubmission $submission): int;

    /**
     * Tra cứu bản nộp đồ án cuối kỳ theo ID.
     */
    public function findFinalSubmissionById(int $id): ?FinalSubmission;

    /**
     * Tra cứu bản nộp đồ án cuối kỳ mới nhất của một đăng ký.
     */
    public function findLatestFinalSubmissionByRegistrationId(int $registrationId): ?FinalSubmission;

    /**
     * Cập nhật trạng thái duyệt đồ án cuối kỳ (trên cả registrations và submissions).
     */
    public function updateFinalSubmissionStatus(
        int $registrationId,
        FinalSubmissionStatus $status,
        ?string $comment = null
    ): void;

    /**
     * Lưu bản nộp báo cáo thực tập (B2B hoặc Internal).
     */
    public function saveInternshipSubmission(?int $internshipId, ?int $registrationId, string $filePath, string $fileName, string $note): int;

    /**
     * Cập nhật trạng thái hoàn thành đợt thực tập.
     */
    public function updateInternshipStatus(?int $internshipId, ?int $registrationId): void;
}

