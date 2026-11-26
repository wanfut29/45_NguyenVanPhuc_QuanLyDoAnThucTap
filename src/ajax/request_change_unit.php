<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

/**
 * request_change_unit.php
 * Legacy mock only. HTTP execution is denied; the active student company
 * change flow owns authentication and resource authorization.
 */
require_once '../config/db.php';
header('Content-Type: application/json');

// Mock Auth: Giả sử student_id lấy từ session
// session_start();
// if ($_SESSION['role'] !== 'student') { ... }

$input = json_decode(file_get_contents('php://input'), true);
$letter_id = (int)($input['letter_id'] ?? 0);

if (!$letter_id) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Dữ liệu không hợp lệ.']);
    exit;
}

try {
    // 1. Kiểm tra trạng thái và ngày onboarded_at
    $letter = fetchOne("SELECT student_id, onboarded_at, onboarded_status FROM introduction_letters WHERE id = ?", [$letter_id]);

    if (!$letter || $letter['onboarded_status'] !== 'onboarded' || empty($letter['onboarded_at'])) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Bạn chưa được tiếp nhận chính thức hoặc hồ sơ không hợp lệ.']);
        exit;
    }

    // 2. Tính toán logic 21 ngày
    $onboardDate = new DateTime($letter['onboarded_at']);
    $now = new DateTime();
    $diff = $onboardDate->diff($now);
    $daysElapsed = (int)$diff->format('%a');

    if ($daysElapsed > 21) {
        http_response_code(403);
        echo json_encode([
            'status' => 'error', 
            'message' => "Đã quá thời hạn 21 ngày cho phép tự đổi đơn vị (Hiện tại: $daysElapsed ngày). Vui lòng liên hệ Giáo vụ để được hỗ trợ."
        ]);
        exit;
    }

    // 3. Thực hiện chuyển trạng thái (Transaction để đảm bảo an toàn)
    $conn->beginTransaction();

    // Hủy bỏ trạng thái onboarded của thư cũ
    execute("UPDATE introduction_letters SET onboarded_status = 'request_change', updated_at = NOW() WHERE id = ?", [$letter_id]);

    // Đưa trạng thái đăng ký của sinh viên về 'approved' để họ có thể đăng ký/xin giấy giới thiệu mới
    // (Tùy theo nghiệp vụ trường: có thể là 'pending' hoặc giữ 'approved')
    execute("UPDATE registrations SET status = 'approved' WHERE student_id = ? AND status = 'in_progress'", [$letter['student_id']]);

    $conn->commit();

    echo json_encode([
        'status' => 'success',
        'message' => 'Gửi yêu cầu đổi đơn vị thành công. Bạn hiện có thể đăng ký thực tập tại đơn vị mới.'
    ]);

} catch (Exception $e) {
    if ($conn->inTransaction()) $conn->rollBack();
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Lỗi hệ thống: ' . $e->getMessage()]);
}
