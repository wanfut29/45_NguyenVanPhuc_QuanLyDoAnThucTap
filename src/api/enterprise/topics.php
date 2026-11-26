<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../classes/CsrfManager.php';
require_once '../../controllers/EnterpriseTopicController.php';
require_once '../../services/EnterpriseTopicVectorService.php';

header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if (!hasRole(['enterprise'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

checkRole(['enterprise']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

if (!\SmartThesis\Modules\Identity\Presentation\IdentityBridge::verifyActiveSession()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$csrfToken = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!CsrfManager::validateToken(is_string($csrfToken) ? $csrfToken : null)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'CSRF token validation failed.']);
    exit;
}

require_once __DIR__ . '/../../services/EnterpriseResourceAuthorization.php';
try {
    $context = (new \SmartThesis\Modules\Identity\Infrastructure\SqlEnterpriseAuthority($conn))->resolve((int)currentUser());
    $enterpriseId = $context->enterpriseId;
} catch (DomainException $e) {
    http_response_code(403);
    exit(json_encode(['success' => false, 'error' => 'B2B_IDENTITY_MAPPING_REQUIRES_DOMAIN_DECISION']));
}

$action = $_POST['action'] ?? 'create';

try {
    if ($action === 'delete') {
        $id = (int)$_POST['id'];
        $check = fetchOne("SELECT id FROM enterprise_topics WHERE id = ? AND enterprise_id = ?", [$id, $enterpriseId]);
        if (!$check) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Bạn không có quyền xóa đề tài này.']);
            exit;
        }
        $appCount = (int)(fetchOne("SELECT COUNT(*) AS cnt FROM topic_applications WHERE topic_id = ?", [$id])['cnt'] ?? 0);
        $intCount = (int)(fetchOne("SELECT COUNT(*) AS cnt FROM enterprise_internships WHERE topic_id = ?", [$id])['cnt'] ?? 0);
        if ($appCount > 0 || $intCount > 0) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'Không thể xóa đề tài đã có sinh viên ứng tuyển hoặc đang thực tập.']);
            exit;
        }
        $stmt = $conn->prepare("DELETE FROM enterprise_topics WHERE id = ? AND enterprise_id = ?");
        $success = $stmt->execute([$id, $enterpriseId]);
        if ($success) {
            execute("DELETE FROM system_settings WHERE setting_key = ?", ['ent_topic_max_slots_' . $id]);
        }
        echo json_encode(['success' => $success, 'message' => $success ? 'Xóa đề tài thành công!' : 'Không thể xóa đề tài.']);
        exit;
    }

    if ($action === 'resync_vector') {
        $id = (int)($_POST['id'] ?? 0);
        $topic = fetchOne("SELECT id, title, description, skill_requirements FROM enterprise_topics WHERE id = ? AND enterprise_id = ?", [$id, $enterpriseId]);
        if (!$topic) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Bạn không có quyền đồng bộ vector cho đề tài này.']);
            exit;
        }
        $vecService = new EnterpriseTopicVectorService($conn);
        $vecRes = $vecService->vectorizeTopic($id, (string)$topic['title'], (string)$topic['description'], (string)($topic['skill_requirements'] ?? ''));
        echo json_encode([
            'success'            => $vecRes['status'] === 'SYNCED',
            'id'                 => $id,
            'vector_status'      => $vecRes['status'],
            'vector_dim'         => $vecRes['dimensions'],
            'embedding_provider' => $vecRes['provider'],
            'message'            => $vecRes['status'] === 'SYNCED'
                ? 'Đã đồng bộ vector ngữ nghĩa 384 chiều thành công!'
                : 'Dịch vụ Embedding tạm gián đoạn; đề tài được đánh dấu chờ đồng bộ lại.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $title = trim((string)($_POST['title'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));
    $skills = trim((string)($_POST['skills'] ?? ''));
    $budget = (float)($_POST['budget'] ?? 0);
    $rawStatus = (string)($_POST['status'] ?? 'active');
    $status = in_array($rawStatus, ['pending', 'active', 'closed'], true) ? $rawStatus : 'active';
    $rawMaxSlots = $_POST['max_slots'] ?? 2;
    $maxSlots = filter_var($rawMaxSlots, FILTER_VALIDATE_INT);
    if ($maxSlots === false || $maxSlots < 1 || $maxSlots > 20) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Chỉ tiêu tuyển dụng phải là số nguyên từ 1 đến 20 sinh viên.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $vecService = new EnterpriseTopicVectorService($conn);

    if (!in_array($action, ['create', 'update'], true)) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Hành động không hợp lệ.']);
        exit;
    }

    if ($title === '' || mb_strlen($title) > 255) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Tiêu đề đề tài không được để trống và tối đa 255 ký tự.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $rawBudget = $_POST['budget'] ?? 0;
    if (!is_numeric($rawBudget) || !is_finite($budget) || $budget < 0) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Ngân sách tài trợ phải lớn hơn hoặc bằng 0.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'create') {
        // [Business Rule] Kiểm tra trùng đề tài
        $exists = fetchOne("SELECT id FROM enterprise_topics WHERE title = ? AND enterprise_id = ?", [$title, $enterpriseId]);
        if ($exists) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'Đề tài với tiêu đề này đã tồn tại trong hệ thống của bạn.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $canonicalPayload = json_encode([
            'enterprise_id' => $enterpriseId,
            'title' => $title,
            'description' => $description,
            'skill_requirements' => $skills,
            'budget_sponsored' => number_format($budget, 2, '.', ''),
            'max_slots' => $maxSlots,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $commitmentHash = hash('sha256', (string)$canonicalPayload);

        $stmt = $conn->prepare("
            INSERT INTO enterprise_topics (
                enterprise_id, title, description, skill_requirements, 
                budget_sponsored, status, audit_status, commitment_hash
            ) VALUES (?, ?, ?, ?, ?, 'pending', 'pending', ?)
        ");
        $stmt->execute([
            $enterpriseId,
            $title,
            $description,
            $skills,
            $budget,
            $commitmentHash
        ]);
        $topicId = (int)$conn->lastInsertId();
        execute(
            "INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)",
            ['ent_topic_max_slots_' . $topicId, (string)$maxSlots]
        );
        $vecRes = $vecService->vectorizeTopic($topicId, $title, $description, $skills);
        echo json_encode([
            'success'            => true,
            'message'            => 'Đăng đề tài thành công!',
            'id'                 => $topicId,
            'max_slots'          => $maxSlots,
            'vector_status'      => $vecRes['status'],
            'vector_dim'         => $vecRes['dimensions'],
            'embedding_provider' => $vecRes['provider'],
        ], JSON_UNESCAPED_UNICODE);
    } 
    elseif ($action === 'update') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'ID đề tài không hợp lệ.']);
            exit;
        }
        $id = (int)$id;
        
        // Kiểm tra quyền sở hữu
        $check = fetchOne("SELECT id FROM enterprise_topics WHERE id = ? AND enterprise_id = ?", [$id, $enterpriseId]);
        if (!$check) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Bạn không có quyền chỉnh sửa đề tài này.']);
            exit;
        }

        $dup = fetchOne("SELECT id FROM enterprise_topics WHERE title = ? AND enterprise_id = ? AND id <> ?", [$title, $enterpriseId, $id]);
        if ($dup) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'Đề tài với tiêu đề này đã tồn tại trong hệ thống của bạn.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $stmt = $conn->prepare("
            UPDATE enterprise_topics 
            SET title = ?, description = ?, skill_requirements = ?, budget_sponsored = ?, status = ?
            WHERE id = ? AND enterprise_id = ?
        ");
        $success = $stmt->execute([$title, $description, $skills, $budget, $status, $id, $enterpriseId]);
        if ($success) {
            execute(
                "INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)",
                ['ent_topic_max_slots_' . $id, (string)$maxSlots]
            );
        }
        $vecRes = $success
            ? $vecService->vectorizeTopic($id, $title, $description, $skills)
            : ['status' => 'SKIPPED', 'dimensions' => 0, 'provider' => 'none'];
        echo json_encode([
            'success'            => $success,
            'message'            => $success ? 'Cập nhật đề tài thành công!' : 'Không có thay đổi nào được thực hiện.',
            'max_slots'          => $maxSlots,
            'vector_status'      => $vecRes['status'],
            'vector_dim'         => $vecRes['dimensions'],
            'embedding_provider' => $vecRes['provider'],
        ], JSON_UNESCAPED_UNICODE);
    }

} catch (\Throwable $e) {
    error_log('[Enterprise Topics Error] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống khi xử lý đề tài doanh nghiệp.']);
}
