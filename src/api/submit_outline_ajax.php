<?php

declare(strict_types=1);

require_once '../includes/auth.php';
require_once '../config/db.php';

use SmartThesis\Modules\Submission\Presentation\SubmissionBridge;

header('Content-Type: application/json; charset=utf-8');

if (!\SmartThesis\Modules\Identity\Presentation\IdentityBridge::verifyActiveSession()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method Not Allowed']);
    exit;
}

if (!hasRole('student')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Forbidden']);
    exit;
}

$student_id = (int)currentUser();

if (!\SmartThesis\Shared\Infrastructure\Security\CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
    http_response_code(403);
    echo json_encode(['success'=>false, 'error'=>'CSRF token không hợp lệ.']);
    exit;
}

// 1. Kiểm tra File tải lên
if (!isset($_FILES['outline_file']) || $_FILES['outline_file']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => 'Vui lòng chọn file hợp lệ.']);
    exit;
}

// 2. Chuyển giao toàn bộ nghiệp vụ nộp đề cương sang SubmissionBridge [M6.1]
if (array_diff(array_keys($_POST), ['csrf_token','receipt_intent'])) {
    http_response_code(400); echo json_encode(['success'=>false,'code'=>'UNKNOWN_FIELD']); exit;
}
if (array_key_exists('receipt_intent',$_POST) && (!is_string($_POST['receipt_intent']) || trim($_POST['receipt_intent'])==='')) {
    http_response_code(403); echo json_encode(['success'=>false,'code'=>'INVALID_RECEIPT_INTENT']); exit;
}
$intent = isset($_POST['receipt_intent']) && is_string($_POST['receipt_intent']) ? $_POST['receipt_intent'] : null;
$hasSessionDefaultIntent = !empty($_SESSION['outline_receipt_default'][$student_id]) && is_array($_SESSION['outline_receipt_default'][$student_id]);
if ($intent === null && !$hasSessionDefaultIntent) {
    http_response_code(403);
    echo json_encode(['success'=>false,'code'=>'INVALID_RECEIPT_INTENT','error'=>'Thiếu mã xác nhận phiên nộp đề cương từ máy chủ.']);
    exit;
}
$result = SubmissionBridge::submitOutline($student_id, $_FILES['outline_file'], $intent);

if ($result->isSuccess()) {
    $data = $result->getData();
    echo json_encode([
        'success'  => true,
        'reg_id'   => $data['registration_id'],
        'code' => $data['code'] ?? 'RECEIPT_SAVED',
        'revision' => $data['revision'] ?? null,
        'integrity' => $data['plagiarism'] ?? 'pending',
        'file_url' => $data['file_path'],
        'message'  => $data['message'] ?? 'Tải lên thành công! Đang chờ Giảng viên phê duyệt.'
    ]);
} else {
    $code=$result->getErrorCode();
    http_response_code(in_array($code,['VERSION_CONFLICT','CONTENT_LOCK_TIMEOUT'],true)?409:(in_array($code,['OBJECT_SCOPE_DENIED','INVALID_RECEIPT_INTENT','DEADLINE_EXCEEDED','OUTLINE_NOT_REQUIRED'],true)?403:422));
    echo json_encode([
        'code'=>$code,
        'success' => false,
        'error'   => $result->getMessage()
    ]);
}
exit;
