<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';

use SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge;
use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

checkRole('lecturer');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

$csrfToken = is_string($input['csrf_token'] ?? null)
    ? $input['csrf_token']
    : (is_string($_POST['csrf_token'] ?? null)
        ? $_POST['csrf_token']
        : ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null));

if (!CsrfManager::validateToken(is_string($csrfToken) ? $csrfToken : null)) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Xác thực CSRF thất bại. Vui lòng tải lại trang và thử lại.']);
    exit;
}

$lid = currentUser();
if ($lid <= 0) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Vui lòng đăng nhập để thực hiện.']);
    exit;
}
$reg_id = (int)($input['reg_id'] ?? 0);
$reason = trim((string)($input['reason'] ?? ''));

if (!$reg_id || $reason === '') {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Thiếu thông tin yêu cầu mở khóa.']);
    exit;
}

$result = EvaluationBridge::requestGradeUnlock($reg_id, $lid, $reason);
if (!$result->isSuccess()) {
    http_response_code(422); echo json_encode(['status' => 'error', 'message' => $result->getError()]);
    exit;
}

echo json_encode(['status' => 'success', 'message' => 'Yêu cầu mở khóa đã được gửi tới Trưởng khoa.']);
