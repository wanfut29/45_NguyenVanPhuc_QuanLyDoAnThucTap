<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once '../../includes/auth.php';
require_once '../../classes/CsrfManager.php';
require_once '../../services/AuditService.php';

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
$action = strtolower(trim((string)($payload['action'] ?? '')));
$sectionId = (int)($payload['section_id'] ?? 0);

if ($sectionId <= 0 || !in_array($action, ['create', 'join', 'leave'], true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Yêu cầu không hợp lệ (thiếu section_id hoặc action).'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    if ($action === 'create') {
        $groupName = (string)($payload['group_name'] ?? '');
        $maxMembers = isset($payload['max_members']) && $payload['max_members'] !== '' ? (int)$payload['max_members'] : null;
        $result = RegistrationBridge::createProjectGroup($studentId, $sectionId, $groupName, $maxMembers);

        if ($result->isFailure()) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => $result->getMessage()], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $data = $result->getData() ?? [];
        $group = $data['group'] ?? [];
        if (class_exists('AuditService')) {
            AuditService::log(
                'CREATE_PROJECT_GROUP',
                'project_groups',
                (int)($group['id'] ?? 0),
                null,
                $group,
                $studentId
            );
        }

        echo json_encode([
            'success' => true,
            'message' => 'Tạo nhóm đồ án thành công.',
            'data' => $data,
            'group' => $group,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'join') {
        $joinCode = (string)($payload['join_code'] ?? '');
        if (trim($joinCode) === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Vui lòng nhập mã mời tham gia nhóm.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $result = RegistrationBridge::joinProjectGroup($studentId, $sectionId, $joinCode);
        if ($result->isFailure()) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => $result->getMessage()], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $data = $result->getData() ?? [];
        $group = $data['group'] ?? [];
        if (class_exists('AuditService')) {
            AuditService::log(
                'JOIN_PROJECT_GROUP',
                'project_groups',
                (int)($group['id'] ?? 0),
                null,
                ['student_id' => $studentId, 'section_id' => $sectionId],
                $studentId
            );
        }

        echo json_encode([
            'success' => true,
            'message' => 'Tham gia nhóm đồ án thành công.',
            'data' => $data,
            'group' => $group,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // $action === 'leave'
    $result = RegistrationBridge::leaveProjectGroup($studentId, $sectionId);
    if ($result->isFailure()) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => $result->getMessage()], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $data = $result->getData() ?? [];
    $group = $data['group'] ?? [];
    $dissolved = !empty($data['dissolved']);
    if (class_exists('AuditService')) {
        AuditService::log(
            'LEAVE_PROJECT_GROUP',
            'project_groups',
            (int)($group['id'] ?? 0),
            null,
            ['student_id' => $studentId, 'section_id' => $sectionId, 'dissolved' => $dissolved],
            $studentId
        );
    }

    echo json_encode([
        'success' => true,
        'message' => $dissolved ? 'Đã rời nhóm và giải tán nhóm trống.' : 'Đã rời nhóm đồ án thành công.',
        'data' => $data,
        'group' => $group,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('[Project Group API Error] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống khi xử lý nhóm đồ án.'], JSON_UNESCAPED_UNICODE);
}
