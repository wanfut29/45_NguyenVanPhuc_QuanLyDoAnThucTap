<?php

declare(strict_types=1);

namespace SmartThesis\Shared\Infrastructure\Security;

/**
 * CsrfManager — Tiện ích bảo vệ chống tấn công giả mạo yêu cầu chéo trang (Cross-Site Request Forgery).
 *
 * Sử dụng chuỗi ngẫu nhiên mật mã an toàn và hàm so sánh chuỗi kháng tấn công thời gian hash_equals.
 */
class CsrfManager
{
    private static function startSessionIfNeeded(): void
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }
    }

    /**
     * Lấy token ổn định cho form trong phiên hiện tại, tạo mới khi chưa có.
     */
    public static function generateToken(string $formKey = 'csrf_token'): string
    {
        self::startSessionIfNeeded();
        if (empty($_SESSION['_csrf'][$formKey])) {
            $_SESSION['_csrf'][$formKey] = bin2hex(random_bytes(32));
        }

        return (string)$_SESSION['_csrf'][$formKey];
    }

    /**
     * Xác thực token CSRF gửi lên từ client.
     */
    public static function validateToken(?string $token, string $formKey = 'csrf_token'): bool
    {
        self::startSessionIfNeeded();
        if (empty($token) || empty($_SESSION['_csrf'][$formKey])) {
            return false;
        }

        $sessionToken = (string)$_SESSION['_csrf'][$formKey];
        return hash_equals($sessionToken, $token);
    }

    /**
     * Sinh thẻ HTML ẩn (hidden input) chứa token CSRF để chèn trực tiếp vào biểu mẫu.
     */
    public static function getFieldHtml(string $formKey = 'csrf_token'): string
    {
        $token = htmlspecialchars(self::generateToken($formKey), ENT_QUOTES, 'UTF-8');
        $key   = htmlspecialchars($formKey, ENT_QUOTES, 'UTF-8');
        return "<input type=\"hidden\" name=\"{$key}\" value=\"{$token}\">";
    }
}

if (!class_exists('CsrfManager', false)) {
    class_alias(CsrfManager::class, 'CsrfManager');
}
