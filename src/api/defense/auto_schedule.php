<?php
/**
 * api/defense/auto_schedule.php
 * 
 * Dean/Secretary: Tự động lập lịch hội đồng bảo vệ.
 * Đã chuyển đổi sang phân hệ Defense qua DefenseBridge, bảo toàn bất biến INV-DEF-01..05 và an toàn tương tranh.
 */

header('Content-Type: application/json; charset=utf-8');

require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../classes/CsrfManager.php';

if (!\SmartThesis\Modules\Identity\Presentation\IdentityBridge::verifyActiveSession()) {
    http_response_code(401);
    die(json_encode(['status' => 'error', 'message' => 'Unauthorized']));
}

// Chỉ cho phép Trưởng khoa, Thư ký hoặc Admin hệ thống
if (!hasRole(['dean', 'secretary', 'it_admin', 'admin'])) {
    http_response_code(403);
    die(json_encode(['status' => 'error', 'message' => 'Bạn không có quyền thực hiện hành động này.']));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    die(json_encode(['status' => 'error', 'message' => 'Method Not Allowed.']));
}

try {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];

    $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $input['csrf_token'] ?? '';
    if (!CsrfManager::validateToken(is_string($csrfToken) ? $csrfToken : null)) {
        http_response_code(403);
        die(json_encode(['status' => 'error', 'message' => 'CSRF token validation failed.']));
    }
    
    $config = [
        'reg_ids'      => $input['registration_ids'] ?? [],
        'lecturer_ids' => $input['lecturer_ids'] ?? [],
        'rooms'        => $input['room_ids'] ?? [],
        'config'       => $input['config'] ?? []
    ];

    $actorId = currentUser();
    $roles = [currentRole()];

    $result = \SmartThesis\Modules\Defense\Presentation\DefenseBridge::batchAutoSchedule(
        $actorId,
        $roles,
        $config
    );

    if ($result->isSuccess()) {
        echo json_encode([
            'status' => 'success',
            'data' => [
                'scheduled_count' => $result->getData()['scheduled_count'] ?? 0,
                'total_evaluated' => $result->getData()['total_evaluated'] ?? 0
            ]
        ]);
    } else {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => $result->getError()]);
    }

} catch (Throwable $e) {
    error_log('[Defense Auto Schedule Error] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Lỗi hệ thống khi lập lịch hội đồng bảo vệ.']);
}
