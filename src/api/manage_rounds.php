<?php
require_once '../includes/auth.php';
require_once '../classes/CsrfManager.php';
require_once '../config/db.php';

header('Content-Type: application/json; charset=utf-8');

if (!\SmartThesis\Modules\Identity\Presentation\IdentityBridge::verifyActiveSession()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Only allow Admin/Secretary
if (!hasRole(['admin', 'it_admin', 'secretary'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed.']);
    exit;
}

$csrfToken = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!CsrfManager::validateToken(is_string($csrfToken) ? $csrfToken : null)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'CSRF token validation failed.']);
    exit;
}

$action = is_string($_GET['action'] ?? null) ? trim($_GET['action']) : '';
$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$id = $id === false ? 0 : (int)$id;

if (!in_array($action, ['toggle_status', 'delete', 'duplicate'], true)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Hành động không hợp lệ.']);
    exit;
}

if ($id <= 0) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'ID đợt đăng ký không hợp lệ.']);
    exit;
}

try {
    switch ($action) {
        case 'toggle_status':
            $round = fetchOne("SELECT status FROM registration_rounds WHERE id = ?", [$id]);
            if (!$round) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Không tìm thấy đợt đăng ký.']);
                exit;
            }
            if ($round['status'] === 'open') {
                $res = \SmartThesis\Modules\Academic\Presentation\AcademicBridge::closeRound($id);
                $newStatus = 'closed';
            } else {
                $res = \SmartThesis\Modules\Academic\Presentation\AcademicBridge::openRound($id);
                $newStatus = 'open';
            }
            if (!$res->isSuccess()) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => $res->getError()]);
                exit;
            }
            echo json_encode(['success' => true, 'new_status' => $newStatus]);
            break;

        case 'delete':
            // RESOLVED-BY-M7.2C (formerly BLOCKED-BY-M7.2B): Delegated to AcademicBridge::deleteRound()
            $res = \SmartThesis\Modules\Academic\Presentation\AcademicBridge::deleteRound($id);
            if (!$res->isSuccess()) {
                http_response_code(str_contains(strtolower((string)$res->getError()), 'not found') ? 404 : 422);
                echo json_encode(['success' => false, 'message' => $res->getError()]);
                exit;
            }
            echo json_encode(['success' => true, 'data' => $res->getData()]);
            break;

        case 'duplicate':
            $round = fetchOne("SELECT * FROM registration_rounds WHERE id = ?", [$id]);
            if (!$round) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Không tìm thấy đợt đăng ký.']);
                exit;
            }
            
            $saveRes = \SmartThesis\Modules\Academic\Presentation\AcademicBridge::saveRound(
                null,
                $round['semester'],
                $round['academic_year'],
                $round['start_date'],
                $round['end_date'],
                'closed',
                $round['research_directions'] ?? null,
                $round['quotas'] ?? null,
                $round['supervisors'] ?? null,
                $round['supplemental_info'] ?? null,
                false
            );
            if (!$saveRes->isSuccess()) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => $saveRes->getError()]);
                exit;
            }
            
            echo json_encode(['success' => true, 'new_id' => $saveRes->getData()['id'] ?? lastId()]);
            break;
    }
} catch (\Throwable $e) {
    error_log('[Manage Rounds Error] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống khi xử lý đợt đăng ký.']);
}
