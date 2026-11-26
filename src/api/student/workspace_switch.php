<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once '../../includes/auth.php';
require_once '../../classes/CsrfManager.php';

use SmartThesis\Modules\Registration\Presentation\RegistrationBridge;

if (!\SmartThesis\Modules\Identity\Presentation\IdentityBridge::verifyActiveSession()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Phương thức không hợp lệ. Chỉ hỗ trợ POST.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!hasRole('student')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden'], JSON_UNESCAPED_UNICODE);
    exit;
}

$rawInput = file_get_contents('php://input');
$jsonBody = (is_string($rawInput) && $rawInput !== '') ? json_decode($rawInput, true) : null;
$payload = $_POST !== [] ? $_POST : (is_array($jsonBody) ? $jsonBody : []);

$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $payload['csrf_token'] ?? '';
if (!CsrfManager::validateToken(is_string($csrfToken) ? $csrfToken : null)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'CSRF token validation failed.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$studentId = (int)currentUser();
$wsKeyRaw = isset($payload['workspace_key']) && is_string($payload['workspace_key']) ? trim($payload['workspace_key']) : '';
$wsKey = ($wsKeyRaw !== '' && preg_match('/^(reg|section|b2b):[0-9]+$/', $wsKeyRaw)) ? $wsKeyRaw : '';
$regId = isset($payload['registration_id']) ? (int)$payload['registration_id'] : 0;
$sectionId = isset($payload['section_id']) ? (int)$payload['section_id'] : 0;

if ($wsKey === '' && $regId <= 0 && $sectionId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Thiếu mã hồ sơ hoặc mã lớp học phần để chuyển workspace.'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $resolved = RegistrationBridge::resolveStudentWorkspace(
        $studentId,
        $regId > 0 ? $regId : null,
        $sectionId > 0 ? $sectionId : null,
        null,
        null,
        $wsKey !== '' ? $wsKey : null,
        null
    );

    $active = $resolved['active'] ?? null;
    $matched = is_array($active)
        && ($wsKey === '' || (string)($active['workspace_key'] ?? '') === $wsKey)
        && ($regId <= 0 || (int)($active['registration_id'] ?? 0) === $regId)
        && ($sectionId <= 0 || (int)($active['section_id'] ?? 0) === $sectionId);

    if (!$matched) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Không tìm thấy workspace thuộc quyền của bạn.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $_SESSION['active_workspace_key'] = !empty($active['workspace_key']) ? (string)$active['workspace_key'] : null;
    $_SESSION['active_registration_id'] = !empty($active['registration_id']) ? (int)$active['registration_id'] : null;
    $_SESSION['active_section_id'] = !empty($active['section_id']) ? (int)$active['section_id'] : null;
    $trackType = (string)($active['track_type'] ?? '');
    $_SESSION['nav_reg_type'] = $trackType === 'b2b' ? 'internship' : ($trackType !== '' ? $trackType : null);

    echo json_encode([
        'success' => true,
        'workspace' => $active,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('[Workspace Switch Error] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống khi chuyển workspace.'], JSON_UNESCAPED_UNICODE);
}
