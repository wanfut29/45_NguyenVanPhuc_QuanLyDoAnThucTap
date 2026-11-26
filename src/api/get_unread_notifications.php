<?php
// api/get_unread_notifications.php
require_once '../includes/auth.php';
require_once '../config/db.php';

// Kiểm tra JSON request/response
header('Content-Type: application/json; charset=utf-8');

// Chỉ cấp quyền cho user đã đăng nhập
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

$user_id = (int)currentUser();

try {
    // Đếm số lượng thông báo chưa đọc
    // Tối ưu nhẹ: Chỉ dùng COUNT() để tránh việc tải data nặng nề qua mạng mỗi 60s
    $result = fetchOne("SELECT COUNT(id) as unread_count FROM notifications WHERE user_id = ? AND is_read = 0", [$user_id]);
    
    $unread_count = (int)($result['unread_count'] ?? 0);

    echo json_encode([
        'status' => 'success',
        'unread' => $unread_count
    ]);
} catch (Throwable $e) {
    // Không lộ lỗi chi tiết ra ngoài front-end (Security)
    error_log("[API Auto-Update] " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Internal Server Error'
    ]);
}
