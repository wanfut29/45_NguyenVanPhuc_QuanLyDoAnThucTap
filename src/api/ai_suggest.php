<?php

/**
 * api/ai_suggest.php
 * 
 * API Endpoints: Gợi ý đề tài và giảng viên sử dụng AI.
 * Tích hợp Privacy Vaults để ẩn danh hóa dữ liệu người dùng trước khi xử lý.
 */

header('Content-Type: application/json; charset=utf-8');

require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../classes/CsrfManager.php';
require_once '../services/StudentTopicIntelligence.php';
require_once '../services/DataRedactionService.php';
require_once '../shared/Infrastructure/Security/RateLimiter.php';

if (!\SmartThesis\Modules\Identity\Presentation\IdentityBridge::verifyActiveSession()) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

if (!hasRole('student')) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Forbidden']);
    exit;
}

checkRole('student');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method Not Allowed.']);
    exit;
}

$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
if (!CsrfManager::validateToken(is_string($csrfToken) ? $csrfToken : null)) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'CSRF token validation failed.']);
    exit;
}

try {
    $rawPayload = file_get_contents('php://input');
    $decodedRaw = json_decode($rawPayload, false);
    if ($decodedRaw === null && trim($rawPayload) !== 'null') {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'JSON payload không hợp lệ.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (!($decodedRaw instanceof \stdClass)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Yêu cầu phải là JSON object.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $input = json_decode($rawPayload, true);
    if (!is_array($input)) {
        throw new InvalidArgumentException('JSON payload không hợp lệ.');
    }

    $studentId = (int)currentUser();

    $limit = max(1, min(10, (int)($input['limit'] ?? 5)));
    $rawInput = is_string($input['text'] ?? null) ? trim($input['text']) : '';
    $type = is_string($input['type'] ?? null) ? $input['type'] : 'topics';
    if (!in_array($type, ['topics', 'lecturers'], true)) {
        throw new InvalidArgumentException('Loại gợi ý không hợp lệ.');
    }
    if (mb_strlen($rawInput, 'UTF-8') > 2000) {
        http_response_code(413);
        echo json_encode(['status' => 'error', 'message' => 'Nội dung gợi ý vượt quá giới hạn.']);
        exit;
    }

    if ($type !== 'topics') {
        http_response_code(403);
        echo json_encode(['status'=>'error','message'=>'SUPERVISOR_RECOMMENDATION_NOT_ENABLED']); exit;
    }
    $mode=is_string($input['mode'] ?? null) ? $input['mode'] : 'HYBRID';
    $result=(new StudentTopicIntelligence($conn))->recommend($rawInput,$limit,$mode);
    if (!empty($result['provenance']['rate_limit_exceeded'])) {
        http_response_code(429);
        echo json_encode(['status'=>'error','message'=>'RATE_LIMITED','data'=>[],
            'provenance'=>$result['provenance']],JSON_UNESCAPED_UNICODE);
        exit;
    }
    $unavailable=($result['provenance']['actual_mode'] ?? '')==='UNAVAILABLE';
    if ($unavailable) { http_response_code(503); }
    echo json_encode(['status'=>$unavailable ? 'unavailable' : 'success','data'=>$result['data'],
        'provenance'=>$result['provenance'],'message'=>$unavailable ? 'SEMANTIC_UNAVAILABLE' : null,
        'privacy_audit'=>'Minimized text; existing PII redaction applied.'],JSON_UNESCAPED_UNICODE);
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log("[AI Suggest Error] " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Lỗi hệ thống trong quá trình phân tích gợi ý đề tài.'
    ]);
}
