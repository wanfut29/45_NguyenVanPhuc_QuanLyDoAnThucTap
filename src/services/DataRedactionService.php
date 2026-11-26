<?php

declare(strict_types=1);

/**
 * services/DataRedactionService.php
 * 
 * Phân hệ Privacy Vaults: Tự động ẩn danh hóa (masking) PII trước khi gửi dữ liệu bên ngoài.
 * Thiết kế theo mẫu Service Pattern, tuân thủ PSR-12.
 */

require_once __DIR__ . '/../includes/helpers/PrivacyHelper.php';

class DataRedactionService
{
    /**
     * Quy trình ẩn danh hóa văn bản tự động (Auto Redaction).
     * 
     * @param string $text Văn bản chứa dữ liệu nhạy cảm.
     * @return string Văn bản đã được xử lý an toàn.
     */
    public function redact(string $text): string
    {
        // 1. Xử lý Email
        $text = preg_replace(
            PrivacyHelper::EMAIL_PATTERN,
            PrivacyHelper::REDACTED_LABELS['email'],
            $text
        );

        // 2. Xử lý MSSV
        $text = preg_replace(
            PrivacyHelper::STUDENT_ID_PATTERN,
            PrivacyHelper::REDACTED_LABELS['id'],
            $text
        );

        // 3. Xử lý Số điện thoại
        $text = preg_replace(
            PrivacyHelper::PHONE_PATTERN,
            PrivacyHelper::REDACTED_LABELS['phone'],
            $text
        );

        // 4. Xử lý CCCD/CMND
        $text = preg_replace(
            PrivacyHelper::ID_CARD_PATTERN,
            PrivacyHelper::REDACTED_LABELS['cccd'],
            $text
        );

        return $text;
    }

    /**
     * Ẩn danh hóa danh sách tên riêng dựa trên bộ từ điển (Context-based Name Redaction).
     * 
     * @param string $text Văn bản.
     * @param array $names Danh sách các tên riêng cần che.
     * @return string
     */
    public function redactNames(string $text, array $names): string
    {
        foreach ($names as $name) {
            if (empty(trim($name))) {
                continue;
            }
            $text = str_ireplace($name, PrivacyHelper::REDACTED_LABELS['name'], $text);
        }

        return $text;
    }

    /**
     * Xử lý ẩn danh hóa một Payload phức tạp (JSON/Array) trước khi gửi qua API ngoại vi.
     * 
     * @param array $payload Payload dữ liệu.
     * @param array $dictionary Các từ khóa định danh cụ thể (Tên SV, Tên GV).
     * @return array Payload an toàn.
     */
    public function securePayload(array $payload, array $dictionary = []): array
    {
        // Chuyển toàn bộ payload sang JSON string để áp dụng Regex hàng loạt
        $jsonStr = json_encode($payload, JSON_UNESCAPED_UNICODE);
        
        // Bước 1: Ẩn danh hóa dựa trên Regex các mẫu cố định
        $jsonStr = $this->redact($jsonStr);

        // Bước 2: Ẩn danh hóa dựa trên tên riêng (nếu có)
        if (!empty($dictionary)) {
            $jsonStr = $this->redactNames($jsonStr, $dictionary);
        }

        $securePayload = json_decode($jsonStr, true);

        // Bước 3: Đảm bảo các field nhạy cảm chính được thay thế cứng (đề phòng Regex bỏ sót)
        $keysToForceRedact = ['full_name', 'email', 'phone', 'student_id'];
        array_walk_recursive($securePayload, function (&$value, $key) use ($keysToForceRedact) {
            if (in_array($key, $keysToForceRedact)) {
                $value = '[MASKED_FIELD]';
            }
        });

        return $securePayload;
    }

    /**
     * Ẩn danh hóa Payload dạng mảng đa chiều (cho AI API calls).
     */
    public function redactPayload(array $payload, array $sensitiveKeys = []): array
    {
        $result = [];
        foreach ($payload as $key => $val) {
            if (in_array($key, $sensitiveKeys, true)) {
                $result[$key] = PrivacyHelper::REDACTED_LABELS['name'] ?? '[REDACTED_NAME]';
            } elseif (is_array($val)) {
                $result[$key] = $this->redactPayload($val, $sensitiveKeys);
            } elseif (is_string($val)) {
                $result[$key] = $this->redact($val);
            } else {
                $result[$key] = $val;
            }
        }
        return $result;
    }
}

