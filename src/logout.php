<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/vendor/autoload.php';

use SmartThesis\Modules\Identity\Infrastructure\SessionManager;
use SmartThesis\Modules\Identity\Presentation\IdentityBridge;
use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
if (!in_array($method, ['GET', 'POST'], true)) {
    http_response_code(405);
    header('Allow: GET, POST');
    exit('Method Not Allowed');
}

SessionManager::start();
$priorRole = IdentityBridge::currentRole();

if ($method === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    if (!CsrfManager::validateToken(is_string($csrfToken) ? $csrfToken : null)) {
        http_response_code(403);
        exit('CSRF token validation failed.');
    }
}

IdentityBridge::logout();
$targetFile = ($priorRole !== null && strtolower(trim($priorRole)) === 'enterprise')
    ? 'enterprise_login.php'
    : ($priorRole !== null ? 'login.php' : 'index.php');
header('Location: ' . $targetFile);
exit;
