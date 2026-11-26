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
    $student_id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if ($student_id === false) {
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => 'Thiếu hoặc sai định dạng ID sinh viên']);
        exit;
    }
    $student_id = (int)$student_id;

    // Get student basic info (không trả cột mật khẩu/token/vector)
    $student = fetchOne(
        "SELECT id, username, full_name, email, phone, role, department, class_name, credits_accumulated, total_credits_required, gpa, conduct_points, training_points, thesis_eligible, is_active, account_status, created_at FROM users WHERE id = ? AND role = 'student'",
        [$student_id]
    );

    if (!$student) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Không tìm thấy sinh viên']);
        exit;
    }

    // Get current registration
    $registration = fetchOne("
        SELECT r.*, t.title as topic_title 
        FROM registrations r 
        JOIN topics t ON r.topic_id = t.id 
        WHERE r.student_id = ? 
        ORDER BY r.registration_date DESC LIMIT 1
    ", [$student_id]);

    // Get logs
    $logs = fetchAll("
        SELECT * FROM audit_logs 
        WHERE (user_id = ? OR (action LIKE ? AND action LIKE ?))
        ORDER BY created_at DESC LIMIT 10
    ", [$student_id, '%sinh viên%', "%#$student_id%"]);

    echo json_encode([
        'success' => true,
        'student' => $student,
        'registration' => $registration,
        'logs' => $logs
    ]);
} catch (Throwable $e) {
    ob_end_clean();
    error_log("[Get Student History Error] " . $e->getMessage() . " at " . $e->getFile() . ":" . $e->getLine() . "\n" . $e->getTraceAsString());
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'error' => 'Đã xảy ra lỗi trong quá trình truy vấn lịch sử sinh viên. Vui lòng liên hệ quản trị viên.'
    ]);
}
