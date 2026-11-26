<?php

declare(strict_types=1);

/**
 * api/health.php — Endpoint chẩn đoán vận hành hệ thống (Liveness & Readiness Probes).
 *
 * Tiêu chuẩn Gate B & Gate C:
 * - Liveness (?check=live): Hoạt động độc lập hoàn toàn, không nạp kết nối CSDL, trả về {"status":"ok"}.
 * - Readiness (?check=ready): Kiểm tra SELECT 1 CSDL, trả về {"status":"ok"} (200) hoặc {"status":"unavailable"} (503).
 * - Tuyệt đối không public DB host, DB name, DB user, stack trace hay đường dẫn tệp.
 */

require_once __DIR__ . '/../bootstrap.php';

use SmartThesis\Shared\Infrastructure\Observability\HealthService;
use SmartThesis\Shared\Infrastructure\Observability\RequestId;

$requestId = RequestId::get();

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header("X-Request-ID: {$requestId}");
}

$checkType = strtolower(trim((string)($_GET['check'] ?? 'live')));

if ($checkType === 'ready') {
    $result = HealthService::checkReadiness();
    if ($result['status'] !== 'ok') {
        http_response_code(503);
    } else {
        http_response_code(200);
    }
    echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// Mặc định: Liveness probe (không chạm CSDL)
$result = HealthService::checkLiveness();
http_response_code(200);
echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
exit;
