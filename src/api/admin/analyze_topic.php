<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../classes/CsrfManager.php';
require_once '../../includes/AiService.php';
require_once '../../services/DataRedactionService.php';

header('Content-Type: application/json; charset=utf-8');

if (!\SmartThesis\Modules\Identity\Presentation\IdentityBridge::verifyActiveSession()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if (!hasRole(['dean', 'admin', 'it_admin', 'secretary'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

checkRoles(['dean', 'admin', 'it_admin', 'secretary']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed.']);
    exit;
}

$csrfToken = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;
if (!CsrfManager::validateToken($csrfToken)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'CSRF token validation failed.']);
    exit;
}

try {
        $topic_id = (int)($_POST['topic_id'] ?? 0);
        $topic = $topic_id > 0 ? fetchOne("SELECT title, description FROM topics WHERE id = ?", [$topic_id]) : null;
        if ($topic) {
            $context = "Tiêu đề: " . $topic['title'] . "\n\nMô tả: " . $topic['description'];
            if (mb_strlen($context, 'UTF-8') > 12000) {
                http_response_code(413);
                echo json_encode(['success' => false, 'message' => 'Nội dung đề tài vượt quá giới hạn phân tích.']);
                exit;
            }
        }

        $now = time();
        $recent = array_values(array_filter(
            (array)($_SESSION['_ai_rate']['analyze_topic'] ?? []),
            static fn($timestamp): bool => is_int($timestamp) && $timestamp > $now - 60
        ));
        if (count($recent) >= 10) {
            http_response_code(429);
            echo json_encode(['success' => false, 'message' => 'Bạn đã gửi quá nhiều yêu cầu phân tích.']);
            exit;
        }
        $recent[] = $now;
        $_SESSION['_ai_rate']['analyze_topic'] = $recent;

        if (AiExternalProcessingPolicy::decision('topic_analysis') !== AiExternalProcessingPolicy::PROCESSING_ALLOWED) {
            http_response_code(403);
            exit(json_encode(['success' => false, 'error' => 'AI_CAPABILITY_UNAVAILABLE_BY_POLICY', 'message' => 'Tính năng phân tích AI bên ngoài đang tắt theo chính sách bảo mật.']));
        }

        if (!$topic_id) throw new Exception("ID đề tài không hợp lệ.");
        if (!$topic) throw new Exception("Không tìm thấy đề tài.");
        $context = "Tiêu đề: " . $topic['title'] . "\n\nMô tả: " . $topic['description'];

        $ai = new AiService();
        
        $redactor = new DataRedactionService();
        $safeContext = $redactor->redact($context);
        
        $analysis = AiService::cleanOutputText((string)$ai->analyzeDocument($safeContext, 'topic_analysis'));

        echo json_encode([
            'success' => true,
            'analysis' => $analysis,
            'advisory_label' => 'AI_SUGGESTED'
        ]);
        exit;

} catch (Throwable $e) {
        error_log("[Analyze Topic Error] " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống khi phân tích đề tài bằng AI.']);
        exit;
}
