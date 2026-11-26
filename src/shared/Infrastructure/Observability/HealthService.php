<?php

declare(strict_types=1);

namespace SmartThesis\Shared\Infrastructure\Observability;

use Throwable;

/**
 * HealthService — Chẩn đoán trạng thái vận hành hệ thống (Liveness & Readiness Probes).
 *
 * Tiêu chí an toàn và độc lập (Gate B & Gate C):
 * 1. Liveness hoàn toàn KHÔNG phụ thuộc vào CSDL, Drive, Gemini, SMTP, hay TSA.
 * 2. Readiness probe chỉ trả thông tin tối thiểu ({"status":"ok"} hoặc {"status":"unavailable"}).
 * 3. Tuyệt đối không public DB host, DB name, DB username, đường dẫn tệp hoặc stack trace.
 */
class HealthService
{
    /**
     * Kiểm tra trạng thái sống của tiến trình PHP (Liveness Probe).
     *
     * Hoàn toàn không kết nối CSDL hoặc gọi mạng bên ngoài.
     */
    public static function checkLiveness(): array
    {
        return [
            'status' => 'ok',
            'check'  => 'live',
        ];
    }

    /**
     * Kiểm tra trạng thái sẵn sàng phục vụ của các thành phần cốt lõi (Readiness Probe).
     *
     * @param callable|null $dbPing Callback tùy chọn để ping CSDL (cho phép mock trong test)
     * @param callable|null $storageCheck Callback tùy chọn để kiểm tra lưu trữ cục bộ
     */
    public static function checkReadiness(?callable $dbPing = null, ?callable $storageCheck = null): array
    {
        $requestId = RequestId::get();

        // 1. Kiểm tra kết nối CSDL cốt lõi qua SELECT 1
        $dbHealthy = false;
        try {
            if ($dbPing !== null) {
                $dbHealthy = (bool)call_user_func($dbPing);
            } else {
                // Chỉ nạp cấu hình và kết nối CSDL khi thực hiện Readiness probe
                require_once dirname(__DIR__, 3) . '/config/db.php';
                $pdo = \SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance()->getPdo();
                $stmt = $pdo->query("SELECT 1");
                $dbHealthy = ($stmt !== false && $stmt->fetchColumn() !== false);
            }
        } catch (Throwable $e) {
            $dbHealthy = false;
            AppLogger::error(
                'health.readiness.failed',
                'Readiness check: database connection failed: ' . $e->getMessage(),
                [],
                $e,
                'Health'
            );
        }

        if (!$dbHealthy) {
            return [
                'status' => 'unavailable',
                'check'  => 'ready',
            ];
        }

        // 2. Kiểm tra quyền ghi phân vùng lưu trữ cục bộ
        $storageHealthy = true;
        try {
            if ($storageCheck !== null) {
                $storageHealthy = (bool)call_user_func($storageCheck);
            } else {
                $uploadsDir = dirname(__DIR__, 4) . '/src/uploads';
                if (is_dir($uploadsDir)) {
                    $storageHealthy = is_writable($uploadsDir);
                }
            }
        } catch (Throwable $e) {
            $storageHealthy = false;
            AppLogger::warning(
                'health.readiness.storage_warning',
                'Readiness check: storage volume verification warning',
                [],
                $e,
                'Health'
            );
        }

        if (!$storageHealthy) {
            return [
                'status' => 'unavailable',
                'check'  => 'ready',
            ];
        }

        AppLogger::info('health.readiness.passed', 'Core readiness check passed', [], 'Health');

        return [
            'status' => 'ok',
            'check'  => 'ready',
        ];
    }
}
