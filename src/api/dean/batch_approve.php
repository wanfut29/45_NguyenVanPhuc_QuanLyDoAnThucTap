<?php

declare(strict_types=1);

/**
 * api/dean/batch_approve.php
 * 
 * Dean: Phê duyệt hàng loạt toàn bộ các Hội đồng và Đề tài đang ở trạng thái chờ (pending).
 * 
 * SECURITY & BOUNDARY REMEDIATION (M7.1B1 - P1-02):
 * - Bắt buộc xác thực quyền Trưởng khoa (role: dean) và xác thực CSRF qua CsrfManager.
 * - Loại bỏ hoàn toàn raw SQL UPDATE trực tiếp vào bảng topics (P1-02).
 * - Phê duyệt từng đề tài thông qua TopicBridge::approveTopic(), bảo toàn bất biến miền và ghi nhận Audit log.
 * - Phê duyệt từng hội đồng thông qua DefenseBridge::approveDefenseResolution(), cấp mã Dean Approval Token hợp lệ.
 * - Triệt tiêu rò rỉ ngoại lệ (P1-03): Log chi tiết phía server và trả về thông điệp an toàn cho client.
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use SmartThesis\Modules\Defense\Domain\DefenseSchedulingPolicy;
use SmartThesis\Modules\Defense\Presentation\DefenseBridge;
use SmartThesis\Modules\Topics\Presentation\TopicBridge;
use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

header('Content-Type: application/json; charset=utf-8');

// 1. Xác thực người dùng và vai trò Dean
if (!isLoggedIn() || currentRole() !== 'dean') {
    http_response_code(!isLoggedIn() ? 401 : 403);
    echo json_encode([
        'success' => false, 
        'message' => !isLoggedIn() ? 'Unauthorized' : 'Unauthorized: Chỉ Trưởng khoa (Dean) mới có quyền thực hiện.'
    ]);
    exit;
}

if (!\SmartThesis\Modules\Identity\Presentation\IdentityBridge::verifyActiveSession()) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized'
    ]);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method Not Allowed.'
    ]);
    exit;
}

// 2. Xác thực CSRF Token (P1-02 Security Gate)
$rawInput = file_get_contents('php://input');
$jsonData = is_string($rawInput) && $rawInput !== '' ? json_decode($rawInput, true) : null;
$csrfToken = $_POST['csrf_token']
    ?? $_SERVER['HTTP_X_CSRF_TOKEN']
    ?? (is_array($jsonData) ? ($jsonData['csrf_token'] ?? null) : null);

if (!CsrfManager::validateToken(is_string($csrfToken) ? $csrfToken : null)) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi bảo mật CSRF: Token bảo vệ không hợp lệ hoặc đã hết hạn.'
    ]);
    exit;
}

try {
    $actorId = (int)currentUser();
    $roles = [currentRole()];

    $deanUserRow = fetchOne("SELECT department FROM users WHERE id = ? LIMIT 1", [$actorId]);
    if (!$deanUserRow) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'Không tìm thấy hồ sơ Trưởng khoa hợp lệ.'
        ]);
        exit;
    }
    $deanDepartment = trim((string)($deanUserRow['department'] ?? ''));

    // Kiểm tra phạm vi khoa/bộ môn nếu client chỉ định cụ thể defense_ids / topic_ids
    $requestedDefenseIds = [];
    if (is_array($jsonData) && isset($jsonData['defense_ids']) && is_array($jsonData['defense_ids'])) {
        $requestedDefenseIds = array_values(array_unique(array_filter(array_map('intval', $jsonData['defense_ids']), static fn (int $id): bool => $id > 0)));
    } elseif (isset($_POST['defense_ids']) && is_array($_POST['defense_ids'])) {
        $requestedDefenseIds = array_values(array_unique(array_filter(array_map('intval', $_POST['defense_ids']), static fn (int $id): bool => $id > 0)));
    }

    if ($requestedDefenseIds !== []) {
        $defPh = implode(',', array_fill(0, count($requestedDefenseIds), '?'));
        $scopedDefs = fetchAll("
            SELECT d.id, s.department AS student_department
            FROM defenses d
            JOIN registrations r ON d.registration_id = r.id
            JOIN users s ON r.student_id = s.id
            WHERE d.id IN ({$defPh}) AND d.deleted_at IS NULL AND d.status != 'cancelled'
        ", $requestedDefenseIds);
        foreach ($scopedDefs as $sd) {
            if (!DefenseSchedulingPolicy::canDeanAccessDepartment($deanDepartment, $sd['student_department'] ?? null)) {
                http_response_code(403);
                echo json_encode([
                    'success' => false,
                    'message' => 'Không đủ thẩm quyền: Danh sách chứa hội đồng thuộc khoa/bộ môn khác.'
                ]);
                exit;
            }
        }
    }

    // 3. Phê duyệt từng hội đồng bảo vệ trong phạm vi khoa qua DefenseBridge
    $pendingDefenses = fetchAll("
        SELECT d.id, s.department AS student_department
        FROM defenses d
        JOIN registrations r ON d.registration_id = r.id
        JOIN users s ON r.student_id = s.id
        WHERE d.dean_approval_status = 'pending'
          AND d.deleted_at IS NULL
          AND d.status != 'cancelled'
        ORDER BY d.id ASC
    ");

    $approvedCouncilsCount = 0;
    $councilErrors = [];

    foreach ($pendingDefenses as $d) {
        $defenseId = (int)$d['id'];
        if ($requestedDefenseIds !== [] && !in_array($defenseId, $requestedDefenseIds, true)) {
            continue;
        }
        if (!DefenseSchedulingPolicy::canDeanAccessDepartment($deanDepartment, $d['student_department'] ?? null)) {
            continue;
        }
        $result = DefenseBridge::approveDefenseResolution(
            $defenseId,
            $actorId,
            $roles,
            'approve'
        );

        if ($result->isSuccess()) {
            $approvedCouncilsCount++;
        } else {
            $councilErrors[] = [
                'defense_id' => $defenseId,
                'error' => $result->getError()
            ];
        }
    }
    
    // 4. Phê duyệt các Đề tài đang chờ trong phạm vi khoa thông qua TopicBridge (Loại bỏ triệt để raw SQL mutation P1-02)
    $pendingTopics = fetchAll("
        SELECT t.id, l.department AS lecturer_department
        FROM topics t
        JOIN users l ON t.lecturer_id = l.id
        WHERE t.approval_status = 'pending'
          AND t.deleted_at IS NULL
        ORDER BY t.id ASC
    ");

    $approvedTopicsCount = 0;
    $topicErrors = [];

    foreach ($pendingTopics as $t) {
        if (!DefenseSchedulingPolicy::canDeanAccessDepartment($deanDepartment, $t['lecturer_department'] ?? null)) {
            continue;
        }
        $topicId = (int)$t['id'];
        $res = TopicBridge::approveTopic($topicId, $actorId);
        if ($res->isSuccess()) {
            $approvedTopicsCount++;
        } else {
            $topicErrors[] = [
                'topic_id' => $topicId,
                'error' => $res->getError()
            ];
        }
    }

    echo json_encode([
        'success' => true,
        'message' => "Hoàn tất phê duyệt: {$approvedCouncilsCount} hội đồng, {$approvedTopicsCount} đề tài.",
        'approved_councils' => $approvedCouncilsCount,
        'failed_councils' => count($councilErrors),
        'approved_topics' => $approvedTopicsCount,
        'failed_topics' => count($topicErrors),
        'errors' => $councilErrors,
        'topic_errors' => $topicErrors
    ]);

} catch (Throwable $e) {
    error_log("[Dean Batch Approve Error] " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Đã xảy ra lỗi trong quá trình phê duyệt hàng loạt. Vui lòng liên hệ quản trị viên.'
    ]);
}
