<?php

declare(strict_types=1);

require_once '../../includes/auth.php';
require_once '../../config/db.php';

use SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge;
use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');

if (!\SmartThesis\Modules\Identity\Presentation\IdentityBridge::verifyActiveSession()) {
    http_response_code(401);
    echo json_encode([
        'ok' => false,
        'success' => false,
        'code' => 'AUTH_REQUIRED',
        'message' => 'Vui lòng đăng nhập để thực hiện thao tác.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!hasRole(['lecturer', 'dean', 'admin', 'secretary'])) {
    http_response_code(403);
    echo json_encode([
        'ok' => false,
        'success' => false,
        'code' => 'AUTH_FORBIDDEN',
        'message' => 'Bạn không có quyền chấm điểm đồ án học phần.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

checkRoles(['lecturer', 'dean', 'admin', 'secretary']);

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo json_encode([
        'ok' => false,
        'success' => false,
        'code' => 'METHOD_NOT_ALLOWED',
        'message' => 'Chỉ hỗ trợ phương thức POST.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$rawInput = file_get_contents('php://input');
$jsonBody = (is_string($rawInput) && $rawInput !== '') ? json_decode($rawInput, true) : null;
$payload = $_POST !== [] ? $_POST : (is_array($jsonBody) ? $jsonBody : []);

$csrfToken = $_POST['csrf_token']
    ?? $_SERVER['HTTP_X_CSRF_TOKEN']
    ?? ($payload['csrf_token'] ?? null);

if (!is_string($csrfToken) || !CsrfManager::validateToken($csrfToken)) {
    http_response_code(403);
    echo json_encode([
        'ok' => false,
        'success' => false,
        'code' => 'CSRF_INVALID',
        'message' => 'Lỗi bảo mật: Token CSRF không hợp lệ hoặc đã hết hạn.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$registrationId = filter_var(
    $payload['registration_id'] ?? ($payload['reg_id'] ?? null),
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
) ?: 0;

if ($registrationId <= 0) {
    http_response_code(422);
    echo json_encode([
        'ok' => false,
        'success' => false,
        'code' => 'INVALID_REGISTRATION_ID',
        'message' => 'Mã hồ sơ đăng ký không hợp lệ.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $actorId = (int)currentUser();
    $actorRole = (string)(currentRole() ?? '');

    $result = EvaluationBridge::saveCourseProjectGrade(
        $actorId,
        $actorRole !== '' ? [$actorRole] : [],
        $registrationId,
        $payload
    );

    if ($result->isSuccess()) {
        $data = $result->getData() ?? [];
        $msg = !empty($data['finalized'])
            ? 'Đã chốt điểm và hoàn tất học phần thành công.'
            : (!empty($data['is_flagged'])
                ? 'Đã lưu điểm nháp (đang gắn cờ chênh lệch > 2.0 điểm).'
                : 'Đã lưu điểm đồ án học phần thành công.');

        echo json_encode([
            'ok' => true,
            'success' => true,
            'code' => !empty($data['finalized']) ? 'COURSE_PROJECT_FINALIZED' : 'COURSE_PROJECT_SAVED',
            'message' => $msg,
            'data' => $data,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $errorCode = $result->getErrorCode() ?? 'VALIDATION_ERROR';
    $httpStatus = match ($errorCode) {
        'AUTH_FORBIDDEN', 'OBJECT_SCOPE_DENIED', 'EXAMINER_SCORE_FORBIDDEN', 'SUPERVISOR_OR_FINALIZE_FORBIDDEN' => 403,
        'ALREADY_FINALIZED' => 409,
        default => 422,
    };

    http_response_code($httpStatus);
    echo json_encode([
        'ok' => false,
        'success' => false,
        'code' => $errorCode,
        'message' => $result->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('[Course Grade API Error] ' . $e->getMessage());
    http_response_code(503);
    echo json_encode([
        'ok' => false,
        'success' => false,
        'code' => 'GRADING_UNAVAILABLE',
        'message' => 'Hệ thống lưu điểm tạm thời gián đoạn. Vui lòng thử lại sau.',
    ], JSON_UNESCAPED_UNICODE);
}
