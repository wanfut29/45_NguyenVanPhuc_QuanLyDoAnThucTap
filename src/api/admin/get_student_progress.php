<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

if (!\SmartThesis\Modules\Identity\Presentation\IdentityBridge::verifyActiveSession()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    echo json_encode(['error' => 'Method Not Allowed']);
    exit;
}

// Check role
if (!hasRole(['dean', 'secretary', 'admin'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden']);
    exit;
}

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($id === false) {
    http_response_code(422);
    echo json_encode(['error' => 'Missing or invalid ID']);
    exit;
}
$id = (int)$id;

try {
    // Lấy thông tin thực tập
    $internship = fetchOne("
        SELECT ei.*, u.full_name as student_name, e.name as enterprise_name, et.title as topic_title
        FROM enterprise_internships ei
        JOIN users u ON ei.student_id = u.id
        JOIN enterprises e ON ei.enterprise_id = e.id
        JOIN enterprise_topics et ON ei.topic_id = et.id
        WHERE ei.id = ?
    ", [$id]);

    if (!$internship) {
        http_response_code(404);
        echo json_encode(['error' => 'Internship not found']);
        exit;
    }

    // Lấy nhật ký tuần
    $logs = fetchAll("
        SELECT * FROM enterprise_weekly_reports 
        WHERE internship_id = ? 
        ORDER BY week_number ASC
    ", [$id]);

    echo json_encode([
        'internship' => $internship,
        'logs' => $logs
    ]);
} catch (\Throwable $e) {
    error_log('[Get Student Progress Error] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Lỗi hệ thống khi tải tiến độ thực tập.']);
}
