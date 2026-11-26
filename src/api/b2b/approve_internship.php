<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

/**
 * api/b2b/approve_internship.php
 * 
 * Legacy diagnostic only. HTTP execution is denied because this unowned
 * prototype bypasses the active B2B authorization flow.
 */

header('Content-Type: application/json; charset=utf-8');

require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../services/B2BPortalService.php';

// Bảo mật: Cần có quyền TOPIC_APPROVE hoặc là chính sinh viên đăng ký (tùy nghiệp vụ)
// Ở đây ta cho phép Sinh viên (sau khi có thỏa thuận doanh nghiệp) hoặc Admin thực hiện.
if (!isLoggedIn()) {
    http_response_code(401);
    die(json_encode(['status' => 'error', 'message' => 'Unauthorized']));
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $studentId     = (int)($input['student_id'] ?? 0);
    $enterpriseId  = (int)($input['enterprise_id'] ?? 0);
    $registrationId = (int)($input['registration_id'] ?? 0);

    if (!$studentId || !$enterpriseId || !$registrationId) {
        throw new Exception("Thiếu thông tin xác nhận thực tập.");
    }

    $b2bService = new B2BPortalService();
    $result = $b2bService->approveInternship($studentId, $enterpriseId, $registrationId);

    if ($result) {
        echo json_encode([
            'status' => 'success',
            'message' => 'Xác nhận thực tập và ký số thành công.'
        ]);
    } else {
        throw new Exception("Lỗi trong quá trình ký số và lưu hồ sơ.");
    }

} catch (Throwable $e) {
    error_log("[B2B Approve Internship Error] " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Lỗi hệ thống khi phê duyệt thực tập doanh nghiệp.']);
}
