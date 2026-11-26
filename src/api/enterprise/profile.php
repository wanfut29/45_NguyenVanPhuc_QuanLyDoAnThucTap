<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../classes/CsrfManager.php';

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

require_once __DIR__ . '/../../services/EnterpriseResourceAuthorization.php';
try {
    $enterpriseContext = EnterpriseResourceAuthorization::context($conn);
} catch (DomainException $e) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Tài khoản doanh nghiệp chưa được liên kết hoặc xác minh hợp lệ.']);
    exit;
}

$csrfToken = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!CsrfManager::validateToken(is_string($csrfToken) ? $csrfToken : null)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'CSRF token validation failed.']);
    exit;
}

$enterpriseId = $enterpriseContext->enterpriseId;
$accountId = (int)($_SESSION['user_id'] ?? 0);

try {
    $action = (string)($_POST['action'] ?? 'update_profile');

    if ($action === 'change_password') {
        $current_password = (string)($_POST['current_password'] ?? '');
        $new_password = (string)($_POST['new_password'] ?? '');
        $confirm_password = (string)($_POST['confirm_password'] ?? $new_password);
        $userRow = fetchOne("SELECT password FROM users WHERE id = ?", [$accountId]);
        if (!$userRow || $current_password === '' || !password_verify($current_password, (string)$userRow['password'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Mật khẩu hiện tại không chính xác.']);
            exit;
        }
        if (strlen($new_password) < 8) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Mật khẩu mới phải từ 8 ký tự trở lên.']);
            exit;
        }
        if ($new_password !== $confirm_password) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Mật khẩu xác nhận không khớp.']);
            exit;
        }
        $hash = password_hash($new_password, PASSWORD_DEFAULT);
        execute("UPDATE users SET password = ? WHERE id = ?", [$hash, $accountId]);
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }

        echo json_encode(['success' => true, 'message' => 'Đổi mật khẩu thành công!']);
        exit;
    }

    $existing = fetchOne("SELECT * FROM enterprises WHERE id = ?", [$enterpriseId]);
    if (!$existing) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Không tìm thấy hồ sơ doanh nghiệp.']);
        exit;
    }

    $name = trim((string)($_POST['name'] ?? ''));
    $full_name_vn = trim((string)($_POST['full_name_vn'] ?? ''));
    $tax_code = trim((string)($_POST['tax_code'] ?? ''));
    $website_url = trim((string)($_POST['website_url'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? ($existing['email'] ?? ''))));
    $representative_name = trim((string)($_POST['representative_name'] ?? ''));
    $rep_position = trim((string)($_POST['rep_position'] ?? ''));
    $rep_phone = trim((string)($_POST['rep_phone'] ?? ''));
    $address = trim((string)($_POST['address'] ?? ''));

    if ($name === '' || mb_strlen($name, 'UTF-8') > 255) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Tên doanh nghiệp không được để trống (tối đa 255 ký tự).']);
        exit;
    }
    if (mb_strlen($full_name_vn, 'UTF-8') > 255 || mb_strlen($representative_name, 'UTF-8') > 255 || mb_strlen($rep_position, 'UTF-8') > 255) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Thông tin pháp nhân hoặc người đại diện vượt quá 255 ký tự.']);
        exit;
    }
    if ($tax_code === '' || mb_strlen($tax_code, 'UTF-8') > 50) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Mã số thuế không hợp lệ (1–50 ký tự).']);
        exit;
    }
    if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Email liên hệ doanh nghiệp không hợp lệ.']);
        exit;
    }
    if ($website_url !== '') {
        $scheme = strtolower((string)parse_url($website_url, PHP_URL_SCHEME));
        if (filter_var($website_url, FILTER_VALIDATE_URL) === false || !in_array($scheme, ['http', 'https'], true) || mb_strlen($website_url, 'UTF-8') > 255) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Website phải bắt đầu bằng http:// hoặc https:// hợp lệ.']);
            exit;
        }
    }
    if ($rep_phone !== '' && preg_match('/^[0-9+\-\.\s()]{7,20}$/', $rep_phone) !== 1) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Số điện thoại liên hệ không hợp lệ (7–20 ký tự).']);
        exit;
    }

    $dup = fetchOne(
        "SELECT id FROM enterprises WHERE id <> ? AND (email = ? OR tax_code = ?) LIMIT 1",
        [$enterpriseId, $email, $tax_code]
    );
    if ($dup) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'Email hoặc Mã số thuế đã được sử dụng bởi doanh nghiệp khác.']);
        exit;
    }

    // Xử lý Upload File GPKD lên Cloud
    $licenseUri = null;
    if (isset($_FILES['license']) && (int)($_FILES['license']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        require_once __DIR__ . '/../../services/UploadSecurityValidator.php';
        $validation = UploadSecurityValidator::validateFile(
            $_FILES['license'],
            ['pdf', 'jpg', 'jpeg', 'png'],
            ['application/pdf', 'image/jpeg', 'image/png'],
            5 * 1024 * 1024
        );
        if (!$validation['ok']) {
            http_response_code(422);
            echo json_encode([
                'success' => false,
                'message' => $validation['error'] ?? 'Tệp giấy phép kinh doanh không hợp lệ (chỉ chấp nhận PDF/JPG/PNG tối đa 5MB).',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string)($finfo->file($_FILES['license']['tmp_name']) ?: '');

        require_once '../../services/DocumentService.php';
        $docService = new DocumentService();

        $licenseUri = $docService->uploadEnterpriseFile(
            $_FILES['license']['tmp_name'],
            $_FILES['license']['name'],
            $detectedMime,
            'LEGAL',
            $enterpriseId
        );
    }

    $sql = "UPDATE enterprises
            SET name = ?, full_name_vn = ?, tax_code = ?, website_url = ?, email = ?,
                representative_name = ?, rep_position = ?, rep_phone = ?, address = ?";
    $params = [
        $name,
        $full_name_vn !== '' ? $full_name_vn : null,
        $tax_code,
        $website_url !== '' ? $website_url : null,
        $email,
        $representative_name !== '' ? $representative_name : null,
        $rep_position !== '' ? $rep_position : null,
        $rep_phone !== '' ? $rep_phone : null,
        $address !== '' ? $address : null,
    ];

    if ($licenseUri) {
        $sql .= ", license_path = ?, is_verified = 0";
        $params[] = $licenseUri;
    }

    $sql .= " WHERE id = ?";
    $params[] = $enterpriseId;

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);

    $ip = substr((string)($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'), 0, 45);
    execute(
        "INSERT INTO audit_logs (user_id, action, entity_type, entity_id, old_value, new_value, ip_address)
         VALUES (?, 'ENTERPRISE_SELF_UPDATE', 'enterprises', ?, ?, ?, ?)",
        [
            $accountId,
            $enterpriseId,
            json_encode([
                'name' => $existing['name'] ?? null,
                'full_name_vn' => $existing['full_name_vn'] ?? null,
                'tax_code' => $existing['tax_code'] ?? null,
                'representative_name' => $existing['representative_name'] ?? null,
                'rep_position' => $existing['rep_position'] ?? null,
                'rep_phone' => $existing['rep_phone'] ?? null,
                'email' => $existing['email'] ?? null,
                'license_path' => $existing['license_path'] ?? null,
                'is_verified' => isset($existing['is_verified']) ? (int)$existing['is_verified'] : null,
            ], JSON_UNESCAPED_UNICODE),
            json_encode([
                'name' => $name,
                'full_name_vn' => $full_name_vn !== '' ? $full_name_vn : null,
                'tax_code' => $tax_code,
                'representative_name' => $representative_name !== '' ? $representative_name : null,
                'rep_position' => $rep_position !== '' ? $rep_position : null,
                'rep_phone' => $rep_phone !== '' ? $rep_phone : null,
                'email' => $email,
                'license_path' => $licenseUri ?? ($existing['license_path'] ?? null),
                'is_verified' => $licenseUri ? 0 : (isset($existing['is_verified']) ? (int)$existing['is_verified'] : null),
            ], JSON_UNESCAPED_UNICODE),
            $ip,
        ]
    );

    echo json_encode(['success' => true, 'message' => 'Cập nhật hồ sơ doanh nghiệp & thông tin liên hệ thành công!']);
} catch (Throwable $e) {
    error_log('[Enterprise Profile API Error] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống khi cập nhật hồ sơ doanh nghiệp.']);
}
