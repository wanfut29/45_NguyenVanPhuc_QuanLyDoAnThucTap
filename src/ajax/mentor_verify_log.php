<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

/**
 * mentor_verify_log.php
 * Legacy mock only. HTTP execution is denied; the active enterprise logbook
 * screen performs authenticated, resource-scoped updates.
 */
require_once '../config/db.php';
header('Content-Type: application/json');

// Mock Auth: Kiểm tra session mentor ở đây nếu cần
// session_start();
// if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'enterprise') { ... }

$input = json_decode(file_get_contents('php://input'), true);
$submission_id = (int)($input['submission_id'] ?? 0);
$action = $input['action'] ?? ''; // 'approve' hoặc 'reject'
$comment = $input['comment'] ?? '';

if (!$submission_id || !in_array($action, ['approve', 'reject'])) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Dữ liệu đầu vào không hợp lệ.']);
    exit;
}

$statusMap = [
    'approve' => 'verified',
    'reject'  => 'rejected'
];

try {
    // Cập nhật trạng thái thẩm định của Doanh nghiệp
    $sql = "UPDATE enterprise_weekly_reports 
            SET enterprise_verified_status = ?, 
                enterprise_comment = ?, 
                verified_at = NOW() 
            WHERE id = ?";
    
    $stmt = $conn->prepare($sql);
    $success = $stmt->execute([$statusMap[$action], $comment, $submission_id]);

    if ($success && $stmt->rowCount() > 0) {
        echo json_encode([
            'status' => 'success', 
            'message' => 'Cập nhật trạng thái báo cáo thành công.',
            'data' => [
                'id' => $submission_id,
                'status' => $statusMap[$action],
                'verified_at' => date('Y-m-d H:i:s')
            ]
        ]);
    } else {
        echo json_encode([
            'status' => 'error', 
            'message' => 'Không tìm thấy báo cáo hoặc không có thay đổi nào được thực hiện.'
        ]);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Lỗi cơ sở dữ liệu: ' . $e->getMessage()]);
}
