<?php
/**
 * Mock ERP API System (Restricted to non-production & authenticated admins - BUG-REG-036)
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/ErpMockProvider.php';

use SmartThesis\Modules\Identity\Presentation\IdentityBridge;
use SmartThesis\Shared\Infrastructure\Configuration\Env;

header('Content-Type: application/json');

if (Env::getString('APP_ENV', 'local') === 'production') {
    http_response_code(404);
    echo json_encode(['status' => 'error', 'message' => 'Not found.']);
    exit;
}

if (!IdentityBridge::verifyActiveSession() || !IdentityBridge::hasRole(['admin', 'it_admin'])) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Forbidden: ERP mock endpoint requires administrator authorization.']);
    exit;
}

$type = $_GET['type'] ?? 'students';
$limit = (int)($_GET['limit'] ?? 100);
$offset = (int)($_GET['offset'] ?? 0);

if ($limit > 2000) $limit = 2000;

$provider = new ErpMockProvider();
$result = $provider->getData($type, $limit, $offset);

echo json_encode(array_merge($result, [
    'metadata' => [
        'generated_at' => date('Y-m-d H:i:s'),
        'provider' => 'CTUT Edu-Core ERP Mock (Class-based)'
    ]
]));
