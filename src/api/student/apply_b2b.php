<?php
header('Content-Type: application/json; charset=utf-8');
require_once '../../includes/auth.php';
require_once '../../classes/CsrfManager.php';
require_once '../../config/db.php';
require_once '../../services/AuditService.php';
require_once '../../services/NotificationService.php';

if (!\SmartThesis\Modules\Identity\Presentation\IdentityBridge::verifyActiveSession()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed.']);
    exit;
}

if (!hasRole('student')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}
$student_id = currentUser();

$csrfToken = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!CsrfManager::validateToken(is_string($csrfToken) ? $csrfToken : null)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'CSRF token validation failed.']);
    exit;
}

try {
    $registrationId = filter_var($_POST['registration_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $topicId = filter_var($_POST['topic_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($registrationId === false || $topicId === false) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Mã hồ sơ thực tập học thuật hoặc mã đề tài doanh nghiệp không hợp lệ.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $id = (new \SmartThesis\Modules\Registration\Infrastructure\SqlEnterpriseInternshipWorkflow($conn))
        ->apply((int)currentUser(), (int)$registrationId, (int)$topicId);
    echo json_encode(['success' => true, 'application_id' => $id, 'message' => 'Đã gửi ứng tuyển từ hồ sơ thực tập học thuật được duyệt.'], JSON_UNESCAPED_UNICODE);
} catch (\Throwable $e) {
    http_response_code(409);
    echo json_encode(['success' => false, 'message' => 'Chưa đủ điều kiện ứng tuyển hoặc đã có hồ sơ thực tập.'], JSON_UNESCAPED_UNICODE);
}
