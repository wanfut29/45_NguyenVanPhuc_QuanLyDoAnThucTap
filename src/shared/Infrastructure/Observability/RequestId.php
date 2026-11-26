<?php

declare(strict_types=1);

namespace SmartThesis\Shared\Infrastructure\Observability;

/**
 * RequestId — Quản lý và lan truyền Request / Correlation ID trên toàn bộ vòng đời request.
 *
 * Tiêu chí an toàn:
 * 1. Chỉ chấp nhận Inbound header X-Request-ID có độ dài từ 8 đến 64 ký tự hợp lệ ([a-zA-Z0-9\-_]).
 * 2. Ngăn chặn tuyệt đối ký tự điều khiển và xuống dòng (CRLF Injection).
 * 3. Nếu không có hoặc không hợp lệ, sinh mới ngẫu nhiên 32 ký tự hex (16 bytes CSPRNG).
 * 4. Chỉ phát sinh HTTP response header khi chạy dưới môi trường Web HTTP (không phát sinh trong CLI).
 */
class RequestId
{
    private static ?string $currentId = null;

    /**
     * Khởi tạo Request ID cho phiên thực thi hiện tại.
     *
     * @param string|null $incomingId ID nhận từ header bên ngoài (nếu có)
     * @return string ID hợp lệ được chọn hoặc sinh mới
     */
    public static function init(?string $incomingId = null): string
    {
        $id = $incomingId;

        // Nếu không truyền trực tiếp, thử đọc từ HTTP request headers
        if ($id === null && isset($_SERVER['HTTP_X_REQUEST_ID'])) {
            $id = (string)$_SERVER['HTTP_X_REQUEST_ID'];
        }

        // Kiểm tra tính hợp lệ của inbound ID theo chính sách nghiêm ngặt
        if ($id !== null && self::isValid($id)) {
            self::$currentId = trim($id);
        } else {
            self::$currentId = self::generate();
        }

        // Chỉ gửi response header trong môi trường Web HTTP và khi chưa gửi headers
        if (PHP_SAPI !== 'cli' && !headers_sent()) {
            header("X-Request-ID: " . self::$currentId);
        }

        return self::$currentId;
    }

    /**
     * Lấy Request ID hiện tại (tự động khởi tạo nếu chưa có).
     */
    public static function get(): string
    {
        if (self::$currentId === null) {
            return self::init();
        }

        return self::$currentId;
    }

    /**
     * Sinh một Request ID ngẫu nhiên, kháng trùng lặp (16 bytes = 32 ký tự hex).
     */
    public static function generate(): string
    {
        try {
            return bin2hex(random_bytes(16));
        } catch (\Throwable) {
            return md5(uniqid('req_', true) . (string)mt_rand());
        }
    }

    /**
     * Kiểm tra tính hợp lệ của Request ID:
     * - Độ dài: 8 - 64 ký tự
     * - Ký tự cho phép: a-z, A-Z, 0-9, dấu gạch nối (-), dấu gạch dưới (_)
     * - Nghiêm cấm hoàn toàn ký tự xuống dòng (CRLF) hoặc ký tự điều khiển
     */
    public static function isValid(string $id): bool
    {
        $len = strlen($id);
        if ($len < 8 || $len > 64) {
            return false;
        }

        // Chặn tuyệt đối CRLF và ký tự điều khiển
        if (strpbrk($id, "\r\n\0\t\v\f") !== false) {
            return false;
        }

        return preg_match('/^[a-zA-Z0-9\-_]+$/', $id) === 1;
    }

    /**
     * Thiết lập thủ công Request ID cho mục đích kiểm thử (Unit Testing).
     */
    public static function setForTesting(?string $id): void
    {
        self::$currentId = $id;
    }
}
