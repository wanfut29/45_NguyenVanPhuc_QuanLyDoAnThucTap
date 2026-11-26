<?php
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../includes/auth.php';
require_once __DIR__.'/../../classes/CsrfManager.php';

header('Content-Type: application/json; charset=utf-8');

if (function_exists('isLoggedIn') && function_exists('hasRole') && !\SmartThesis\Modules\Identity\Presentation\IdentityBridge::verifyActiveSession()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

if (function_exists('hasRole') && !hasRole(['dean', 'secretary', 'it_admin', 'admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

checkRole(['dean', 'secretary', 'it_admin', 'admin']);

$csrfToken = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!CsrfManager::validateToken(is_string($csrfToken) ? $csrfToken : null)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'CSRF token validation failed.']);
    exit;
}

try {
    $enterpriseId = (int)($_POST['enterprise_id'] ?? 0);
    $statusInput = $_POST['is_verified'] ?? null;
    if ($enterpriseId < 1 || !in_array($statusInput, [0, 1, '0', '1'], true)) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Dữ liệu xác minh không hợp lệ.']);
        exit;
    }
    $status = (int)$statusInput;

    (new \SmartThesis\Modules\Identity\Infrastructure\SqlEnterpriseAuthority($conn))->verifyEnterprise((int)currentUser(),$enterpriseId,$status===1);

    echo json_encode(['success' => true, 'message' => 'Cập nhật trạng thái xác minh doanh nghiệp thành công!']);
} catch (Throwable $e) {
    error_log("[Verify Enterprise Error] " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống khi xác minh doanh nghiệp.']);
}
