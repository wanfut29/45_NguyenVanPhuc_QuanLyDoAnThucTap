<?php
require_once '../includes/auth.php';
require_once '../config/db.php';

header('Content-Type: application/json; charset=utf-8');

if (!\SmartThesis\Modules\Identity\Presentation\IdentityBridge::verifyActiveSession()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}

if (!hasRole(['admin', 'it_admin', 'secretary', 'dean'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

try {
    $lecturers = fetchAll("SELECT id, full_name, username, email, department, academic_rank, max_students_quota FROM users WHERE role = 'lecturer' AND is_deleted = 0 AND is_active = 1 ORDER BY full_name ASC");
    echo json_encode(['success' => true, 'data' => $lecturers]);
} catch (Throwable $e) {
    error_log("[Lecturers API Error] " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống khi tải danh sách giảng viên.']);
}
