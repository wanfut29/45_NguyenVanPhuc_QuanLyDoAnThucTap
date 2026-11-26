<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use SmartThesis\Modules\Ddss\Domain\DdssException;
use SmartThesis\Modules\Ddss\Presentation\DdssPresentationBridge;
use SmartThesis\Modules\Identity\Presentation\IdentityBridge;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');

if (!IdentityBridge::verifyActiveSession()) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'code' => 'AUTHENTICATION_REQUIRED',
        'advisory_only' => true,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!in_array(currentRole(), ['dean', 'secretary', 'admin'], true)) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'code' => 'ACCESS_DENIED',
        'advisory_only' => true,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'code' => 'METHOD_NOT_ALLOWED',
        'advisory_only' => true,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$roundId = null;
if (isset($_GET['round_id']) && $_GET['round_id'] !== '') {
    $rawRound = $_GET['round_id'];
    if (!is_string($rawRound) || preg_match('/^[1-9][0-9]{0,9}$/D', $rawRound) !== 1) {
        http_response_code(422);
        echo json_encode([
            'success' => false,
            'code' => 'INVALID_INPUT',
            'advisory_only' => true,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $roundId = (int)$rawRound;
}

try {
    $report = DdssPresentationBridge::courseSectionHealthReport((int)currentUser(), $roundId);
    echo json_encode($report, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
} catch (DdssException $e) {
    $statusCode = match ($e->errorCode) {
        'ACCESS_DENIED' => 403,
        'INVALID_INPUT' => 422,
        default => 503,
    };
    http_response_code($statusCode);
    echo json_encode([
        'success' => false,
        'code' => $e->errorCode,
        'advisory_only' => true,
    ], JSON_UNESCAPED_UNICODE);
} catch (\Throwable $e) {
    error_log('[DDSS Course Projects Error] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'code' => 'INTERNAL_ERROR',
        'advisory_only' => true,
    ], JSON_UNESCAPED_UNICODE);
}
