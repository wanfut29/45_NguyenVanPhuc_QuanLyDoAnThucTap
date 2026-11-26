<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../shared/Infrastructure/Security/CsrfManager.php';

use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

checkRole('enterprise');

require_once __DIR__ . '/../services/EnterpriseResourceAuthorization.php';
EnterpriseResourceAuthorization::enforceRequest($conn);

$failCheckin = static function (int $statusCode, string $message): never {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['success' => false, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
};

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $failCheckin(405, 'Method not allowed');
}

if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
    $failCheckin(403, 'Lỗi bảo mật CSRF: Token bảo vệ không hợp lệ hoặc đã hết hạn.');
}

$token_raw = $_POST['token'] ?? '';
$lat = $_POST['latitude'] ?? null;
$lng = $_POST['longitude'] ?? null;

try {
    $enterprise_id = (new \SmartThesis\Modules\Identity\Infrastructure\SqlEnterpriseAuthority($conn))
        ->resolve((int)currentUser(), true)
        ->enterpriseId;
} catch (\DomainException $e) {
    $failCheckin(403, 'Doanh nghiệp chưa được phép thực hiện điểm danh.');
}

// C06: Fail-closed — không sử dụng bảng internship_checkins không tồn tại trong SCHEMA-CANON.
$failCheckin(403, 'Tính năng check-in thực tập đã đóng; vui lòng sử dụng luồng tiếp nhận QR chính thức.');
