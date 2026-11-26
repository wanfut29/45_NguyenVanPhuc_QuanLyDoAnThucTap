<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../classes/CsrfManager.php';
require_once '../../controllers/EnterpriseTopicController.php';

header('Content-Type: application/json; charset=utf-8');

if (!\SmartThesis\Modules\Identity\Presentation\IdentityBridge::verifyActiveSession()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

// Chỉ cho phép Trưởng khoa (dean), Giáo vụ (secretary) hoặc Admin
if (!hasRole(['dean', 'secretary', 'admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

$csrfToken = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!CsrfManager::validateToken(is_string($csrfToken) ? $csrfToken : null)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'CSRF token validation failed.']);
    exit;
}

try {
    $topicController = new EnterpriseTopicController($conn);
    
    $topicId = filter_var($_POST['topic_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $status = trim((string)($_POST['status'] ?? ''));
    $comment = trim((string)($_POST['comment'] ?? ''));
    if ($topicId === false || !in_array($status, ['approved', 'rejected'], true)) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Dữ liệu thẩm định đề tài không hợp lệ.']);
        exit;
    }
    $topicId = (int)$topicId;

    $success = $topicController->auditTopic($topicId, $status, $comment);

    // Lấy enterprise_id và tài khoản đại diện hợp lệ để bắn thông báo
    $topic = fetchOne("SELECT enterprise_id, title FROM enterprise_topics WHERE id = ?", [$topicId]);
    if ($topic) {
        $rep = fetchOne(
            "SELECT account_id FROM enterprise_memberships WHERE enterprise_id = ? AND status = 'active' ORDER BY id ASC LIMIT 1",
            [(int)$topic['enterprise_id']]
        );
        $repUserId = $rep ? (int)$rep['account_id'] : 0;
        if ($repUserId <= 0) {
            $entRow = fetchOne("SELECT email FROM enterprises WHERE id = ?", [(int)$topic['enterprise_id']]);
            if ($entRow && !empty($entRow['email'])) {
                $userRow = fetchOne("SELECT id FROM users WHERE email = ? AND role = 'enterprise' AND account_status = 'active' AND deleted_at IS NULL LIMIT 1", [$entRow['email']]);
                $repUserId = $userRow ? (int)$userRow['id'] : 0;
            }
        }
        if ($repUserId > 0) {
            require_once '../../services/NotificationService.php';
            if ($status === 'approved') {
                NotificationService::send($repUserId, 'success', '✅ Đề tài đã được phê duyệt', "Đề tài '{$topic['title']}' đã vượt qua thẩm định học thuật và hiện đang được hiển thị cho sinh viên.", 'enterprise/topics.php');
            } else {
                NotificationService::send($repUserId, 'error', '❌ Đề tài bị từ chối', "Đề tài '{$topic['title']}' không đạt yêu cầu thẩm định. Lý do: $comment", 'enterprise/topics.php');
            }
        }
    }

    echo json_encode(['success' => true, 'message' => 'Thẩm định đề tài thành công!']);
} catch (Throwable $e) {
    error_log("[Audit Topic Error] " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống khi thẩm định đề tài.']);
}
