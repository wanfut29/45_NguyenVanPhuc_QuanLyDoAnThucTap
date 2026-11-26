<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';

use SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge;
use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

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

$actorId = currentUser();
if ($actorId <= 0) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Vui lòng đăng nhập để thực hiện.']);
    exit;
}

$actorRole = currentRole() ?? '';
$actorRoles = [$actorRole];

if ($actorRole !== 'dean' && $actorRole !== 'admin') {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Chỉ Trưởng khoa hoặc Quản trị viên mới có quyền mở khóa bảng điểm.']);
    exit;
}
$reg_id = (int)($input['reg_id'] ?? 0);

if (!$reg_id) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Thiếu mã số đăng ký.']);
    exit;
}

$decision = $input['decision'] ?? 'approve';
if (!in_array($decision, ['approve', 'reject'], true)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Quyết định không hợp lệ.']);
    exit;
}
if ($decision === 'reject' && $actorRole !== 'dean') {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Chỉ Trưởng khoa có quyền từ chối yêu cầu.']);
    exit;
}

$requestId = (int) ($input['request_id'] ?? 0);
$reason = is_string($input['reason'] ?? null) ? $input['reason'] : '';
$result = $decision === 'reject'
    ? EvaluationBridge::rejectGradeUnlock($reg_id, $actorId, $actorRoles, $requestId, $reason)
    : EvaluationBridge::approveGradeUnlock($reg_id, $actorId, $actorRoles, $requestId, $reason);
if (!$result->isSuccess()) {
    http_response_code(422); echo json_encode(['status' => 'error', 'message' => $result->getError()]);
    exit;
}

echo json_encode(['status' => 'success', 'message' => $decision === 'reject' ? 'Đã từ chối yêu cầu. Bảng điểm vẫn khóa.' : 'Đã mở khóa bảng điểm thành công để Giảng viên chỉnh sửa.']);
