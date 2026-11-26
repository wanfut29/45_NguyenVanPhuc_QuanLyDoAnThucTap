<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/bootstrap.php';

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

$doc = TrustBridge::exportDidWebDocument();
if ($doc === null) {
    http_response_code(503);
    header('Cache-Control: no-store');
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'DID_DOCUMENT_UNAVAILABLE'], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    exit;
}

header('Content-Type: application/did+ld+json; charset=utf-8');
header('Cache-Control: public, max-age=300');
if ($method === 'HEAD') {
    exit;
}

echo json_encode($doc, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
