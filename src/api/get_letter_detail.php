<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/LetterService.php';

use App\Services\LetterService;

header('Content-Type: application/json; charset=utf-8');

if (!\SmartThesis\Modules\Identity\Presentation\IdentityBridge::verifyActiveSession()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}

if (!hasRole(['admin', 'secretary', 'dean'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'ID không hợp lệ']);
    exit;
}

try {
    $service = new LetterService($conn);
    $letter = $service->getLetterDetail((int)$id);

    if ($letter) {
        echo json_encode(['success' => true, 'data' => $letter]);
    } else {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Không tìm thấy dữ liệu']);
    }
} catch (\Throwable $e) {
    error_log('[Get Letter Detail Error] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống khi tải chi tiết giấy giới thiệu.']);
}
