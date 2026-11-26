<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use Exception;

/**
 * PlagiarismChecker & DocumentFormatValidator
 * 
 * Kiểm định sản phẩm cuối cùng theo Điều 14 & Phụ lục III Quyết định 339/QĐ-ĐHKTCN.
 */
class ComplianceFinalChecker
{
    private PDO $db;

    private const MAX_PLAGIARISM_RATE = 0.30; // 30%
    private const ALLOWED_FONT = 'Times New Roman';
    private const ALLOWED_PAPER = 'A4';

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Xử lý kết quả đạo văn (Điều 14)
     * 
     * @param int $registrationId
     * @param float $copyRate Tỷ lệ sao chép (0.0 - 1.0)
     */
    public function processPlagiarismResult(int $registrationId, float $copyRate): void
    {
        if ($copyRate >= self::MAX_PLAGIARISM_RATE) {
            $sql = "UPDATE registrations 
                    SET status = 'rejected' 
                    WHERE id = ?
                      AND COALESCE(status, '') NOT IN ('completed', 'cancelled', 'rejected')
                      AND COALESCE(grading_status, '') != 'finalized'
                      AND NOT EXISTS (
                          SELECT 1 FROM academic_credentials ac
                          WHERE ac.registration_id = registrations.id
                            AND ac.status IN ('ISSUED', 'ACTIVE')
                      )";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$registrationId]);

            if ($stmt->rowCount() > 0) {
                error_log("Student registration $registrationId BLOCKED due to plagiarism: " . ($copyRate * 100) . "%");
            } else {
                error_log("Skipped plagiarism status block for protected/immutable registration $registrationId (" . ($copyRate * 100) . "%).");
            }
        }
    }

    /**
     * Kiểm tra định dạng tài liệu (Phụ lục III)
     * Giả lập việc đọc metadata từ file.
     * 
     * @param array $fileMetadata ['font_name', 'page_size']
     * @throws Exception nếu sai định dạng
     */
    public function validateDocumentFormat(array $fileMetadata): void
    {
        if (($fileMetadata['font_name'] ?? '') !== self::ALLOWED_FONT) {
            throw new Exception("Sai quy chuẩn Phụ lục III: Font chữ phải là '" . self::ALLOWED_FONT . "'.");
        }

        if (($fileMetadata['page_size'] ?? '') !== self::ALLOWED_PAPER) {
            throw new Exception("Sai quy chuẩn Phụ lục III: Kích thước trang phải là '" . self::ALLOWED_PAPER . "'.");
        }
    }
}
