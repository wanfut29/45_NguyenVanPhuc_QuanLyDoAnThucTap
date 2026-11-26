<?php
// api/get_notifications.php
require_once '../includes/auth.php';
require_once '../services/NotificationService.php';

header('Content-Type: application/json; charset=utf-8');

if (!\SmartThesis\Modules\Identity\Presentation\IdentityBridge::verifyActiveSession()) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method Not Allowed']);
    exit;
}

try {
    $user_id = (int)currentUser();
    $unread = NotificationService::getUnread($user_id);

    echo json_encode([
        'status' => 'success',
        'count' => count($unread),
        'data' => $unread
    ]);
} catch (\Throwable $e) {
    error_log('[Get Notifications Error] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Lỗi hệ thống khi tải thông báo.']);
}
