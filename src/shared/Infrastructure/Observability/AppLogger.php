<?php

declare(strict_types=1);

namespace SmartThesis\Shared\Infrastructure\Observability;

use Throwable;

/**
 * AppLogger — Cấu trúc hóa toàn diện nhật ký vận hành (Structured Operational Logging).
 *
 * Chuẩn hóa các trường theo JSON Lines, tự động che giấu thông tin nhạy cảm (PII & Secrets),
 * liên kết mọi bản ghi với Request ID, và tách biệt hoàn toàn khỏi Audit Log nghiệp vụ.
 */
class AppLogger
{
    /** @var list<string> Danh sách các mẫu từ khóa nhạy cảm bắt buộc phải che giấu */
    private const SENSITIVE_KEY_PATTERNS = [
        'password',
        'password_hash',
        'passwd',
        'pass',
        'reset_token',
        'csrf_token',
        'token',
        'authorization',
        'auth',
        'cookie',
        'session',
        'oauth_secret',
        'api_key',
        'api_secret',
        'erp_secret',
        'client_secret',
        'private_key',
        'credential',
        'dean_approval_token',
    ];

    /** @var array<int, array<string, mixed>> Vùng đệm lưu log phục vụ kiểm thử */
    private static array $memoryBuffer = [];

    /** @var callable|null Callback tùy biến xử lý log (nếu có) */
    private static $customHandler = null;

    public static function debug(string $event, string $message, array $context = [], ?string $component = null): array
    {
        return self::log('DEBUG', $event, $message, $context, null, $component);
    }

    public static function info(string $event, string $message, array $context = [], ?string $component = null): array
    {
        return self::log('INFO', $event, $message, $context, null, $component);
    }

    public static function notice(string $event, string $message, array $context = [], ?string $component = null): array
    {
        return self::log('NOTICE', $event, $message, $context, null, $component);
    }

    public static function warning(string $event, string $message, array $context = [], ?Throwable $e = null, ?string $component = null): array
    {
        return self::log('WARNING', $event, $message, $context, $e, $component);
    }

    public static function error(string $event, string $message, array $context = [], ?Throwable $e = null, ?string $component = null): array
    {
        return self::log('ERROR', $event, $message, $context, $e, $component);
    }

    public static function critical(string $event, string $message, array $context = [], ?Throwable $e = null, ?string $component = null): array
    {
        return self::log('CRITICAL', $event, $message, $context, $e, $component);
    }

    /**
     * Ghi một bản ghi nhật ký vận hành có cấu trúc JSON Lines.
     */
    public static function log(
        string $level,
        string $event,
        string $message,
        array $context = [],
        ?Throwable $e = null,
        ?string $component = null,
        ?float $durationMs = null,
        ?string $result = null
    ): array {
        $actorId = null;
        $actorRole = null;

        // Trích xuất an toàn actor từ session nếu phiên làm việc đã khởi tạo
        if (session_status() === PHP_SESSION_ACTIVE) {
            $rawId = $_SESSION['user_id'] ?? ($_SESSION['user']['id'] ?? null);
            $actorId = ($rawId !== null && (int)$rawId > 0) ? (int)$rawId : null;
            $rawRole = $_SESSION['role'] ?? ($_SESSION['user']['role'] ?? null);
            $actorRole = (is_string($rawRole) && trim($rawRole) !== '') ? trim($rawRole) : null;
        }

        $route = $_SERVER['REQUEST_URI'] ?? ($_SERVER['SCRIPT_NAME'] ?? (PHP_SAPI === 'cli' ? 'cli' : 'unknown'));

        // Làm sạch và che giấu PII trong message
        $safeMessage = self::redactPii($message);

        // Làm sạch context (khử bỏ mật khẩu, token, bí mật)
        $safeContext = self::redactSensitiveData($context);

        $errorClass = null;
        if ($e !== null) {
            $errorClass = get_class($e);
            $safeContext['exception'] = [
                'class'   => $errorClass,
                'message' => self::redactPii($e->getMessage()),
                'code'    => $e->getCode(),
                'file'    => basename($e->getFile()),
                'line'    => $e->getLine(),
            ];
        }

        $record = [
            'timestamp'   => gmdate('Y-m-d\TH:i:s\Z'),
            'level'       => strtoupper($level),
            'event'       => $event,
            'request_id'  => RequestId::get(),
            'component'   => $component ?? self::inferComponent($route, $event),
            'result'      => $result ?? ($level === 'ERROR' || $level === 'CRITICAL' ? 'failure' : 'success'),
            'message'     => $safeMessage,
        ];

        if ($actorId !== null) {
            $record['actor_id'] = $actorId;
        }
        if ($actorRole !== null) {
            $record['actor_role'] = $actorRole;
        }
        if ($route !== 'unknown') {
            $record['route'] = $route;
        }
        if ($durationMs !== null) {
            $record['duration_ms'] = round($durationMs, 2);
        }
        if ($errorClass !== null) {
            $record['error_class'] = $errorClass;
        }
        if (!empty($safeContext)) {
            $record['context'] = $safeContext;
        }

        // Lưu vào buffer phục vụ kiểm thử
        self::$memoryBuffer[] = $record;

        // Dispatch tới custom handler hoặc ghi nhận qua error_log chuẩn của PHP
        if (self::$customHandler !== null) {
            call_user_func(self::$customHandler, $record);
        } else {
            $jsonLine = json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($jsonLine !== false) {
                error_log("[OPERATIONAL] " . $jsonLine);
            }
        }

        return $record;
    }

    /**
     * Tự động ẩn giấu các trường nhạy cảm trong mảng context theo quy tắc chặt chẽ.
     */
    public static function redactSensitiveData(mixed $data): mixed
    {
        if (!is_array($data)) {
            if (is_string($data)) {
                return self::redactPii($data);
            }
            return $data;
        }

        $sanitized = [];
        foreach ($data as $key => $value) {
            $lowerKey = strtolower((string)$key);
            $isSensitive = false;

            foreach (self::SENSITIVE_KEY_PATTERNS as $pattern) {
                if (str_contains($lowerKey, $pattern)) {
                    $isSensitive = true;
                    break;
                }
            }

            if ($isSensitive) {
                $sanitized[$key] = '[REDACTED]';
            } elseif (is_array($value)) {
                $sanitized[$key] = self::redactSensitiveData($value);
            } elseif (is_string($value)) {
                $sanitized[$key] = self::redactPii($value);
            } else {
                $sanitized[$key] = $value;
            }
        }

        return $sanitized;
    }

    /**
     * Ẩn giấu PII (Email, SĐT, MSSV, CCCD) trong văn bản nếu phát hiện các mẫu định danh cá nhân.
     */
    public static function redactPii(string $text): string
    {
        // 1. Email (RFC 5322 pattern)
        $text = (string)preg_replace('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/i', '[REDACTED_EMAIL]', $text);

        // 2. Số điện thoại (VN 10-11 số)
        $text = (string)preg_replace('/\b(0|84|\+84)(3|5|7|8|9|1[2689])([0-9]{8})\b/', '[REDACTED_PHONE]', $text);

        // 3. MSSV (SV/MS/B/D/C và các mã ngành CTUET như CNTT/KTPM/HTTT/MMT/KHMT/DTVT/KTMT + số)
        $text = (string)preg_replace(
            '/\b(?:SV|MS|CNTT|KTPM|HTTT|MMT|KHMT|DTVT|KTMT|ATTT|KTDT|TMDT|QTKD|CNTP|KTXD|QLDD|[BDC])\d{5,10}\b/i',
            '[REDACTED_ID]',
            $text
        );
        $text = (string)preg_replace('/\b[A-Z]{2,6}\d{6,10}\b/', '[REDACTED_ID]', $text);

        // 4. CCCD/CMND (9 hoặc 12 số)
        $text = (string)preg_replace('/\b\d{9}(\d{3})?\b/', '[REDACTED_CCCD]', $text);

        // 5. Authorization / Bearer tokens trong chuỗi
        $text = (string)preg_replace('/Bearer\s+[a-zA-Z0-9\-._~+\/=]+/i', 'Bearer [REDACTED]', $text);

        return $text;
    }

    private static function inferComponent(string $route, string $event): string
    {
        if (str_starts_with($event, 'auth.')) return 'Identity';
        if (str_starts_with($event, 'security.')) return 'Security';
        if (str_starts_with($event, 'health.')) return 'Health';
        if (str_starts_with($event, 'provider.')) return 'Provider';
        if (str_starts_with($event, 'backup.') || str_starts_with($event, 'restore.')) return 'Backup';
        if (str_starts_with($event, 'topic.')) return 'Topics';
        if (str_starts_with($event, 'registration.')) return 'Registration';
        if (str_starts_with($event, 'submission.')) return 'Submission';
        if (str_starts_with($event, 'defense.')) return 'Defense';
        if (str_starts_with($event, 'evaluation.')) return 'Evaluation';

        if (str_contains($route, '/admin/')) return 'Admin';
        if (str_contains($route, '/student/')) return 'Student';
        if (str_contains($route, '/lecturer/')) return 'Lecturer';
        if (str_contains($route, '/dean/')) return 'Dean';
        if (str_contains($route, '/enterprise/')) return 'Enterprise';
        if (str_contains($route, '/api/')) return 'Api';

        return 'System';
    }

    public static function getRecentLogs(): array
    {
        return self::$memoryBuffer;
    }

    public static function clearRecentLogs(): void
    {
        self::$memoryBuffer = [];
    }

    public static function setCustomHandler(?callable $handler): void
    {
        self::$customHandler = $handler;
    }
}
