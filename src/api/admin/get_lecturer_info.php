<?php
ob_start();
require_once '../../includes/auth.php';
require_once '../../config/db.php';

ini_set('display_errors', 0);
while (ob_get_level() > 0) {
    ob_end_clean();
}

header('Content-Type: application/json; charset=utf-8');

if (!\SmartThesis\Modules\Identity\Presentation\IdentityBridge::verifyActiveSession()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method Not Allowed']);
    exit;
}

if (!hasPermission('USER_MANAGE')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Forbidden']);
    exit;
}

try {
    $lecturer_id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if ($lecturer_id === false) {
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => 'Thiếu hoặc sai định dạng ID giảng viên']);
        exit;
    }
    $lecturer_id = (int)$lecturer_id;

    $lecturer = fetchOne(
        "SELECT id, username, full_name, email, phone, role, department, academic_rank, expertise, skills, max_students_quota, is_active, account_status, created_at FROM users WHERE id = ? AND role = 'lecturer'",
        [$lecturer_id]
    );

    if (!$lecturer) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Không tìm thấy giảng viên']);
        exit;
    }

    $topics = fetchAll("
        SELECT t.*, 
               (SELECT COUNT(*) FROM registrations r WHERE r.topic_id = t.id) as reg_count 
        FROM topics t 
        WHERE t.lecturer_id = ? AND t.deleted_at IS NULL
    ", [$lecturer_id]);

    echo json_encode([
        'success' => true,
        'lecturer' => $lecturer,
        'topics' => $topics
    ]);
} catch (Throwable $e) {
    error_log("[Get Lecturer Info Error] " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Lỗi hệ thống khi tải thông tin giảng viên.'
    ]);
}
