<?php
// api/submit_ai_feedback.php
require_once '../includes/auth.php';
require_once '../classes/CsrfManager.php';
require_once '../config/db.php';
require_once __DIR__ . '/../services/AiProductDisclosureScope.php';

header('Content-Type: application/json; charset=utf-8');

if (!\SmartThesis\Modules\Identity\Presentation\IdentityBridge::verifyActiveSession()) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method Not Allowed.']);
    exit;
}

if (!hasRole('student')) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Forbidden']);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
if (!is_array($data)) {
    $data = [];
}
$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $data['csrf_token'] ?? '';
if (!CsrfManager::validateToken(is_string($csrfToken) ? $csrfToken : null)) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'CSRF token validation failed.']);
    exit;
}
if (isset($data['topic_id'], $data['is_relevant'])) {
    $topic_id = $data['topic_id'];
    $prompt = $data['prompt_text'] ?? '';
    $is_rel = $data['is_relevant'];
    $uid = currentUser();

    try {
        $scope = AiProductDisclosureScope::fromServerSession($conn);
        $scope->requireStudentSelf($uid);
        $topic_id = AiProductDisclosureScope::resourceId($topic_id);
        $scope->visibleTopic($topic_id);
        if (!in_array($is_rel, [0, 1], true) || !is_string($prompt) || mb_strlen($prompt, 'UTF-8') > 2000) {
            throw new DomainException('RESOURCE_ACCESS_DENIED');
        }
        // Lưu Feedback vào History Database Vector
        execute("INSERT INTO ai_feedbacks (student_id, topic_id, prompt_text, is_relevant) VALUES (?, ?, ?, ?)", [$uid, $topic_id, $prompt, $is_rel]);
        echo json_encode(['status' => 'success']);
    } catch (DomainException|InvalidArgumentException $e) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'RESOURCE_ACCESS_DENIED']);
    } catch (Throwable $e) {
        error_log('[Submit AI Feedback Error] ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Lỗi hệ thống khi lưu phản hồi.']);
    }
} else {
    http_response_code(422);
    echo json_encode(['status' => 'error', 'message' => 'Invalid data format']);
}
