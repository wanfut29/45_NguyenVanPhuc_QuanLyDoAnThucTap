<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/bootstrap.php';
require_once dirname(__DIR__, 2) . '/config/db.php';

use SmartThesis\Modules\Trust\Presentation\TrustBridge;

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');

$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
if (!in_array($method, ['GET', 'HEAD'], true)) {
    http_response_code(405);
    header('Allow: GET, HEAD');
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'METHOD_NOT_ALLOWED'], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    exit;
}

$statusList = TrustBridge::exportPublicBitstringStatusList();
if ($statusList === null) {
    http_response_code(503);
    header('Cache-Control: no-store');
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'STATUS_LIST_UNAVAILABLE'], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    exit;
}

header('Content-Type: application/vc+ld+json; charset=utf-8');
header('Cache-Control: public, max-age=60');
if ($method === 'HEAD') {
    exit;
}

echo json_encode($statusList, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
