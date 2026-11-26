<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

/**
 * api/ip/certify_tsa.php
 * 
 * Legacy diagnostic only. HTTP execution is denied; the active submission
 * flow owns TSA authorization and certificate issuance.
 */

header('Content-Type: application/json; charset=utf-8');

require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../services/TSAProvider.php';

if (!isLoggedIn()) {
    http_response_code(401);
    die(json_encode(['status' => 'error', 'message' => 'Unauthorized']));
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $registrationId = (int)($input['registration_id'] ?? 0);
    $filePath       = $input['file_path'] ?? '';

    if (!$registrationId || empty($filePath)) {
        throw new Exception("Thiếu thông tin hồ sơ hoặc tệp tin để xác thực.");
    }

    // Trong thực tế, cần kiểm tra quyền sở hữu tệp tin của student
    // if (currentRole() === 'student') { ... }

    $tsaProvider = new TSAProvider();
    $certificate = $tsaProvider->certify($registrationId, $filePath);

    echo json_encode([
        'status' => 'success',
        'certificate' => $certificate,
        'verification_hash' => $certificate['signature']
    ]);

} catch (Throwable $e) {
    error_log("[TSA Certify Error] " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'status' => 'error', 
        'message' => 'Lỗi hệ thống khi cấp chứng chỉ xác thực TSA.'
    ]);
}
