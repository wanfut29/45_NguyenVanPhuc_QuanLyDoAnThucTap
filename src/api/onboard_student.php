<?php
require_once __DIR__ . '/../bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
require_once '../config/db.php';
require_once '../includes/auth.php';

use SmartThesis\Modules\Identity\Infrastructure\SqlEnterpriseAuthority;
use SmartThesis\Modules\Identity\Presentation\IdentityBridge;
use SmartThesis\Modules\Registration\Presentation\RegistrationBridge;
use SmartThesis\Shared\Infrastructure\Security\RateLimiter;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method Not Allowed.']);
    exit;
}

if (!IdentityBridge::isLoggedIn() || !IdentityBridge::verifyActiveSession()) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Phiên đăng nhập không hợp lệ hoặc đã hết hạn.']);
    exit;
}

$role = (string)(currentRole() ?? '');
if (!in_array($role, ['enterprise', 'admin', 'secretary', 'dean'], true)) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Forbidden: Vai trò không có quyền xác nhận tiếp nhận.']);
    exit;
}

$clientKey = substr((string)($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'), 0, 64);
if (!(new RateLimiter())->attempt('onboard_qr', $clientKey, 20, 60)) {
    http_response_code(429);
    echo json_encode(['status' => 'error', 'message' => 'Quá nhiều yêu cầu xác nhận. Vui lòng thử lại sau.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$token = (is_array($input) && is_string($input['token'] ?? null)) ? trim($input['token']) : '';

if ($token === '' || !preg_match('/^[a-f0-9]{32,128}$/i', $token)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Token xác nhận không hợp lệ hoặc thiếu xác thực.']);
    exit;
}

try {
    $letterRow = fetchOne("SELECT id, enterprise_id, status FROM introduction_letters WHERE qr_token = ? LIMIT 1", [$token]);
    if (!$letterRow) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Không tìm thấy giấy giới thiệu thực tập.']);
        exit;
    }

    if ($role === 'enterprise') {
        try {
            $ctx = (new SqlEnterpriseAuthority($conn))->resolve((int)currentUser());
        } catch (DomainException $e) {
            http_response_code(403);
            echo json_encode(['status' => 'error', 'message' => 'Forbidden: Tài khoản doanh nghiệp chưa được liên kết hợp lệ.']);
            exit;
        }
        if ((int)$letterRow['enterprise_id'] !== $ctx->enterpriseId) {
            http_response_code(403);
            echo json_encode(['status' => 'error', 'message' => 'Forbidden: Giấy giới thiệu không thuộc doanh nghiệp của bạn.']);
            exit;
        }
    }

    // 1. Phê duyệt tiếp nhận thực tập qua RegistrationBridge (Canonical)
    $onboardResult = RegistrationBridge::onboardInternshipStudentViaQr($token);
    if ($onboardResult->isFailure()) {
        $msg = (string)$onboardResult->getMessage();
        $code = str_contains($msg, 'tồn tại') ? 404 : (str_contains($msg, 'tiếp nhận') ? 409 : 422);
        http_response_code($code);
        echo json_encode(['status' => 'error', 'message' => $msg]);
        exit;
    }

    $letterData = (array)$onboardResult->getData();
    $acceptanceFormPdf = null;

    // 2. Tự động tạo biểu mẫu xác nhận có đóng dấu mộc điện tử (Bọc trong try-catch để tránh crash cả API)
    try {
        require_once '../services/DocumentGeneratorService.php';
        $docService = new App\Services\DocumentGeneratorService($conn);
        $acceptanceFormPdf = $docService->generateAcceptanceForm((int)($letterData['letter_id'] ?? 0));
    } catch (Throwable $pdfError) {
        error_log("Lỗi tạo PDF Acceptance Form: " . $pdfError->getMessage());
    }

    echo json_encode([
        'status' => 'success',
        'message' => 'Xác nhận tiếp nhận thành công.',
        'letter_id' => (int)($letterData['letter_id'] ?? 0),
        'acceptance_form_pdf' => $acceptanceFormPdf,
    ]);
} catch (Throwable $e) {
    error_log('[Onboard Student API Error] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Lỗi hệ thống khi xác nhận tiếp nhận thực tập.']);
}
