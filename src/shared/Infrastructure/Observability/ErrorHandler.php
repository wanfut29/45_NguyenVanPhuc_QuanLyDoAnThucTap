<?php

declare(strict_types=1);

namespace SmartThesis\Shared\Infrastructure\Observability;

use SmartThesis\Shared\Infrastructure\Configuration\Env;
use Throwable;

/**
 * ErrorHandler — Điều phối xử lý lỗi và ngoại lệ tập trung toàn hệ thống.
 *
 * Tiêu chí an toàn và thận trọng (Conservative Gate D):
 * 1. Khóa cứng display_errors = Off trên môi trường sản xuất, bật log_errors = On.
 * 2. Tôn trọng triệt để toán tử @ (error_reporting) và không tự ý biến đổi warning/notice thành exception.
 * 3. Ngăn ngừa đệ quy khi bộ ghi log phát sinh lỗi (Anti-recursion guard).
 * 4. Ngăn ngừa gửi response kép khi headers hoặc body đã gửi (Double-emission guard).
 * 5. Tách biệt rõ ràng hành vi CLI (không phát HTTP header/HTML) và Web HTTP.
 */
class ErrorHandler
{
    private static bool $registered = false;
    private static bool $inHandling = false;

    /**
     * Đăng ký các bộ xử lý lỗi toàn cục.
     */
    public static function register(): void
    {
        if (self::$registered) {
            return;
        }

        $isDebug = Env::isDebug();

        // Thiết lập cấu hình PHP Runtime theo môi trường
        if (!$isDebug) {
            ini_set('display_errors', '0');
            ini_set('display_startup_errors', '0');
            ini_set('log_errors', '1');
            error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
        } else {
            ini_set('display_errors', '1');
            ini_set('display_startup_errors', '1');
            ini_set('log_errors', '1');
            error_reporting(E_ALL);
        }

        set_exception_handler([self::class, 'handleException']);
        set_error_handler([self::class, 'handleError']);
        register_shutdown_function([self::class, 'handleShutdown']);

        self::$registered = true;
    }

    /**
     * Xử lý ngoại lệ chưa được bắt (Uncaught Exception).
     */
    public static function handleException(Throwable $e): void
    {
        // Chống đệ quy vô hạn nếu logger gặp lỗi
        if (self::$inHandling) {
            return;
        }
        self::$inHandling = true;

        $requestId = RequestId::get();

        // Ghi nhận nhật ký vận hành có cấu trúc
        try {
            AppLogger::error(
                'system.exception.uncaught',
                'Uncaught exception: ' . $e->getMessage(),
                [
                    'exception_class' => get_class($e),
                    'code'            => $e->getCode(),
                    'file'            => basename($e->getFile()),
                    'line'            => $e->getLine(),
                ],
                $e,
                'System'
            );
        } catch (Throwable) {
            // Không để lỗi của logger làm sập tiếp tiến trình
        }

        if (PHP_SAPI === 'cli') {
            if (Env::isDebug()) {
                fwrite(STDERR, "[EXCEPTION] " . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n");
            } else {
                fwrite(STDERR, "[ERROR] Đã có lỗi xảy ra. Request ID: {$requestId}\n");
            }
            self::$inHandling = false;
            return;
        }

        // Môi trường Web HTTP: Kiểm tra headers_sent trước khi gửi
        if (!headers_sent()) {
            http_response_code(500);
            header("X-Request-ID: {$requestId}");
        }

        self::renderSafeErrorResponse($requestId, $e);
        self::$inHandling = false;
    }

    /**
     * Xử lý lỗi PHP runtime (Warnings, Notices).
     *
     * Tôn trọng triệt để toán tử suppression @ và không biến warning thành exception.
     */
    public static function handleError(int $severity, string $message, string $file, int $line): bool
    {
        // Kiểm tra nếu lỗi bị triệt tiêu bởi toán tử @ hoặc không nằm trong error_reporting
        if (!(error_reporting() & $severity)) {
            return false;
        }

        $level = match ($severity) {
            E_USER_ERROR => 'ERROR',
            E_WARNING, E_USER_WARNING => 'WARNING',
            default => 'NOTICE',
        };

        try {
            AppLogger::log(
                $level,
                'system.php.runtime_error',
                $message,
                [
                    'severity' => $severity,
                    'file'     => basename($file),
                    'line'     => $line,
                ],
                null,
                'System'
            );
        } catch (Throwable) {
            // Fallback an toàn
        }

        // Trả về false để PHP tiếp tục flow thông thường (không throw exception)
        return false;
    }

    /**
     * Xử lý sự cố đột ngột (Fatal Error Shutdown).
     */
    public static function handleShutdown(): void
    {
        $error = error_get_last();
        if ($error === null) {
            return;
        }

        $fatalTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR];
        if (in_array($error['type'], $fatalTypes, true)) {
            $requestId = RequestId::get();

            try {
                AppLogger::critical(
                    'system.error.fatal_shutdown',
                    'Fatal runtime error: ' . $error['message'],
                    [
                        'type' => $error['type'],
                        'file' => basename($error['file']),
                        'line' => $error['line'],
                    ],
                    null,
                    'System'
                );
            } catch (Throwable) {
                // Fallback an toàn
            }

            if (PHP_SAPI !== 'cli' && !headers_sent()) {
                http_response_code(500);
                header("X-Request-ID: {$requestId}");
                self::renderSafeErrorResponse($requestId, null);
            }
        }
    }

    /**
     * Xuất phản hồi lỗi an toàn cho người dùng cuối.
     */
    private static function renderSafeErrorResponse(string $requestId, ?Throwable $e): void
    {
        $isDebug = Env::isDebug();
        $isJson = self::isJsonRequest();

        if ($isJson) {
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=utf-8');
            }
            $payload = [
                'status'     => 'error',
                'message'    => 'An internal server error occurred.',
                'request_id' => $requestId,
            ];
            if ($isDebug && !Env::isProduction() && $e !== null) {
                $payload['debug'] = [
                    'class' => get_class($e),
                    'code'  => $e->getCode(),
                    'file'  => basename($e->getFile()),
                    'line'  => $e->getLine(),
                ];
            }
            echo json_encode($payload, JSON_UNESCAPED_UNICODE);
            return;
        }

        // Phản hồi HTML an toàn cho người dùng trình duyệt
        $safeId = htmlspecialchars($requestId, ENT_QUOTES, 'UTF-8');
        echo <<<HTML
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sự cố hệ thống — Smart-Thesis</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; font-size-adjust: from-font; background-color: #f8fafc; color: #1e293b; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; }
        .card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 40px; max-width: 520px; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.05); text-align: center; }
        h1 { font-family: 'Plus Jakarta Sans', 'Inter', system-ui, sans-serif; font-size: 1.25rem; font-weight: 800; color: #0f172a; margin-bottom: 12px; letter-spacing: -0.02em; }
        p { font-size: 0.875rem; color: #64748b; line-height: 1.6; margin-bottom: 24px; }
        .code-box { background: #f1f5f9; padding: 12px 16px; border-radius: 8px; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: 0.8125rem; color: #334155; font-weight: 600; word-break: break-all; margin-bottom: 24px; }
        .btn { display: inline-block; background: #0284c7; color: #ffffff; text-decoration: none; padding: 10px 20px; border-radius: 8px; font-size: 14px; font-weight: 600; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Đã có lỗi xảy ra</h1>
        <p>Hệ thống gặp sự cố không mong muốn trong quá trình xử lý yêu cầu. Vui lòng thử lại sau hoặc liên hệ bộ phận hỗ trợ kèm theo mã yêu cầu dưới đây:</p>
        <div class="code-box">Request ID: {$safeId}</div>
        <a href="/" class="btn">Quay về trang chủ</a>
    </div>
</body>
</html>
HTML;
    }

    private static function isJsonRequest(): bool
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        if (str_contains($uri, '/api/') || str_contains($uri, '/ajax/')) {
            return true;
        }

        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        if (str_contains($accept, 'application/json')) {
            return true;
        }

        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (str_contains($contentType, 'application/json')) {
            return true;
        }

        return false;
    }
}
