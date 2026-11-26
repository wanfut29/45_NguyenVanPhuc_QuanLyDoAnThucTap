<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../classes/CsrfManager.php';
require_once '../../services/TrustScoreManager.php';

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

if (!hasRole(['student'])) {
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

$studentId = (int)currentUser();
$enterpriseId = filter_var($_POST['enterprise_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$rating = filter_var($_POST['rating'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
$rawReasonType = trim((string)($_POST['reason_type'] ?? 'GOOD_EXPERIENCE'));
$allowedReasons = ['NOT_MATCH_MAJOR', 'TOXIC_ENVIRONMENT', 'PERSONAL', 'GOOD_EXPERIENCE'];
if (!in_array($rawReasonType, $allowedReasons, true)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Chủ đề đánh giá không hợp lệ.']);
    exit;
}
$reasonType = $rawReasonType;
$comment = trim((string)($_POST['comment'] ?? ''));

if ($enterpriseId === false || $rating === false) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Dữ liệu không hợp lệ (enterprise_id hoặc rating 1..5).']);
    exit;
}
$enterpriseId = (int)$enterpriseId;
$rating = (int)$rating;

try {
    $trustManager = new TrustScoreManager($conn);
    
    // Kiểm tra quyền đánh giá: phải có đợt thực tập hợp lệ (không revoked/suspended) hoặc giấy giới thiệu issued + onboarded đang hoạt động
    $check = fetchOne("
        SELECT e.id
        FROM enterprises e
        WHERE e.id = ?
          AND (
              EXISTS (
                  SELECT 1 FROM enterprise_internships ei
                  WHERE ei.enterprise_id = e.id
                    AND ei.student_id = ?
                    AND ei.status IN ('approved', 'ongoing', 'completed')
              )
              OR EXISTS (
                  SELECT 1 FROM introduction_letters il
                  WHERE il.enterprise_id = e.id
                    AND il.student_id = ?
                    AND il.status = 'issued'
                    AND il.onboarded_status = 'onboarded'
                    AND NOT EXISTS (
                        SELECT 1 FROM enterprise_internships ei_rev
                        WHERE ei_rev.enterprise_id = il.enterprise_id
                          AND ei_rev.student_id = il.student_id
                          AND ei_rev.status IN ('revoked', 'suspended')
                    )
              )
          )
        LIMIT 1
    ", [$enterpriseId, $studentId, $studentId]);

    if (!$check) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Bạn chỉ có thể đánh giá doanh nghiệp nơi bạn đang hoặc đã hoàn thành thực tập hợp lệ.']);
        exit;
    }

    $success = $trustManager->submitAnonymousReview($enterpriseId, $rating, $reasonType, $comment, $studentId);

    if ($success) {
        echo json_encode(['success' => true, 'message' => 'Cảm ơn bạn đã gửi đánh giá ẩn danh!']);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Lỗi khi lưu đánh giá.']);
    }
} catch (\RuntimeException $e) {
    if ($e->getMessage() === 'DUPLICATE_ENTERPRISE_REVIEW') {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'Bạn đã gửi đánh giá ẩn danh cho doanh nghiệp này rồi.']);
        exit;
    }
    error_log('[Submit Review Runtime Error] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống khi gửi đánh giá.']);
} catch (\Throwable $e) {
    error_log('[Submit Review Error] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống khi gửi đánh giá.']);
}
