<?php
// api/read_notifications.php
require_once '../includes/auth.php';
require_once '../classes/CsrfManager.php';
require_once '../config/db.php';

header('Content-Type: application/json');

if (!\SmartThesis\Modules\Identity\Presentation\IdentityBridge::verifyActiveSession()) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method Not Allowed.']);
    exit;
}

$user_id = (int)currentUser();

// Get posted data (raw JSON)
$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) {
    $data = [];
}
$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $data['csrf_token'] ?? '';
if (!CsrfManager::validateToken(is_string($csrfToken) ? $csrfToken : null)) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'CSRF token validation failed.']);
    exit;
}
$notification_id = $data['id'] ?? null;
$action = is_string($data['action'] ?? null) ? $data['action'] : '';

try {
    if ($action === 'mark_all') {
        execute("UPDATE notifications SET is_read = 1 WHERE user_id = ?", [$user_id]);
        echo json_encode(['status' => 'success']);
        exit;
    }

    if ($action !== '') {
        http_response_code(422);
        echo json_encode(['status' => 'error', 'code' => 'INVALID_ACTION', 'message' => 'Hành động không hợp lệ.']);
        exit;
    }

    $validId = filter_var($notification_id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($validId === false) {
        http_response_code(422);
        echo json_encode(['status' => 'error', 'code' => 'INVALID_ID', 'message' => 'ID thông báo không hợp lệ.']);
        exit;
    }

    $existing = fetchOne("SELECT id FROM notifications WHERE id = ? AND user_id = ?", [(int)$validId, $user_id]);
    if (!$existing) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'code' => 'NOT_FOUND', 'message' => 'Không tìm thấy thông báo.']);
        exit;
    }

    execute("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?", [(int)$validId, $user_id]);
    echo json_encode(['status' => 'success']);
} catch (Throwable $e) {
    error_log("[Read Notifications Error] " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Lỗi hệ thống khi cập nhật thông báo.']);
}
