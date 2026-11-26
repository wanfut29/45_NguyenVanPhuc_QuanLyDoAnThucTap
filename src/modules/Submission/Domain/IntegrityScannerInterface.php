<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Submission\Domain;
use SmartThesis\Shared\Domain\Result;

/**
 * IntegrityScannerInterface — Hợp đồng trừu tượng hóa dịch vụ kiểm tra tính liêm chính và chứng thực bản quyền.
 *
 * Cách ly Domain/Application khỏi các thư viện cụ thể, các lệnh gọi mạng bên ngoài (Gemini AI API, Google Drive API)
 * hoặc các công nghệ chứng thực/notarization.
 */
interface IntegrityScannerInterface
{
    /**
     * Quét tính liêm chính của tệp đề cương (SHA-256 hash và cosine similarity embedding).
     */
    public function scanOutline(int $registrationId, string $filePath): Result;

    /**
     * Chứng thực bản quyền tài liệu số (tạo SHA-256 fingerprint và chữ ký số xác thực).
     *
     * @return array Mảng gồm 'hash' và 'signature' (hoặc 'serial')
     */
    public function notarizeSubmission(int $submissionId, string $filePath): Result;

    /**
     * Quét mức độ tương đồng mã nguồn (AST Winnowing Fingerprinting) từ tệp nén ZIP.
     */
    public function scanCodeSimilarity(int $submissionId, string $filePath): Result;
}
