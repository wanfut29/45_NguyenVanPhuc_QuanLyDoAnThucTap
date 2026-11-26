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

if (!hasRole(['admin', 'secretary', 'dean'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing or invalid Round ID']);
    exit;
}
$id = (int)$id;

try {
    $round = fetchOne("SELECT * FROM registration_rounds WHERE id = ?", [$id]);
    if (!$round) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Round not found']);
        exit;
    }

    // 1. Get registered students
    $registrations = fetchAll("
        SELECT r.registration_date, u.full_name, u.username as mssv, u.class_name, 
               t.title as topic_title, l.full_name as lecturer_name
        FROM registrations r
        JOIN users u ON r.student_id = u.id
        JOIN users l ON r.lecturer_id = l.id
        JOIN topics t ON r.topic_id = t.id
        WHERE r.round_id = ?
          AND r.section_id IS NULL
          AND r.status NOT IN ('rejected', 'cancelled')
        ORDER BY r.registration_date DESC
    ", [$id]);

    // 2. Get eligible but NOT registered students
    $eligible_missing = fetchAll("
        SELECT u.full_name, u.username as mssv, u.class_name, u.email
        FROM users u
        WHERE u.role = 'student' 
          AND u.thesis_eligible = 1 
          AND u.deleted_at IS NULL
          AND NOT EXISTS (
              SELECT 1 FROM registrations r
              WHERE r.student_id = u.id
                AND r.round_id = ?
                AND r.section_id IS NULL
                AND r.status NOT IN ('rejected', 'cancelled')
          )
    ", [$id]);

    // 3. Stats by Research Direction (parsing from text or just general stats)
    $stats = [
        'total_registered' => count($registrations),
        'total_missing' => count($eligible_missing),
        'quota' => (int)filter_var($round['quotas'], FILTER_SANITIZE_NUMBER_INT) ?: 0
    ];

    echo json_encode([
        'success' => true,
        'round' => $round,
        'registrations' => $registrations,
        'missing' => $eligible_missing,
        'stats' => $stats
    ]);

} catch (\Throwable $e) {
    error_log('[Round Details Error] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống khi tải chi tiết đợt đăng ký.']);
}
