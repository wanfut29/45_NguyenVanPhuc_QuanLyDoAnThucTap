<?php
/**
 * includes/helpers/CryptoHelper.php
 * 
 * Các hàm tiện ích về Mật mã học phục vụ Chữ ký số và Bảo mật.
 */

class CryptoHelper {
    /**
     * Tạo mã băm SHA-256 kèm Salt từ dữ liệu.
     */
    public static function hashSHA256(string $data, string $salt = ''): string {
        return hash('sha256', $data . $salt);
    }

    /**
     * Tạo chữ ký số (Digital Signature) mô phỏng dựa trên HMAC-SHA256.
     * Trong thực tế nên dùng RSA/ECDSA với Private Key.
     */
    public static function sign(string $payload, string $secretKey): string {
        return hash_hmac('sha256', $payload, $secretKey);
    }

    /**
     * Xác thực chữ ký.
     */
    public static function verify(string $payload, string $signature, string $secretKey): bool {
        $expectedSignature = self::sign($payload, $secretKey);
        return hash_equals($expectedSignature, $signature);
    }

    /**
     * Tạo chuỗi ngẫu nhiên an toàn (cho API Key/Token).
     */
    public static function generateSecureToken(int $length = 32): string {
        return bin2hex(random_bytes($length / 2));
    }
}
