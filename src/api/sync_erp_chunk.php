<?php

/**
 * AJAX Endpoint: Sync ERP Data in Chunks (Streaming)
 * Handles individual segment of the total sync process.
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../classes/CsrfManager.php';
require_once __DIR__ . '/../services/CoreApiGateway.php';

if (!\SmartThesis\Modules\Identity\Presentation\IdentityBridge::verifyActiveSession()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Bảo mật: Chỉ quản trị viên mới được phép gọi luồng này
if (!hasRole(['admin', 'it_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Quyền truy cập bị từ chối']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed. Only POST is permitted.']);
    exit;
}

$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!CsrfManager::validateToken(is_string($csrfToken) ? $csrfToken : null)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'CSRF token validation failed.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON payload.']);
    exit;
}

$type = is_string($input['type'] ?? null) ? $input['type'] : '';
$limit = (int)($input['limit'] ?? 500);
$offset = (int)($input['offset'] ?? 0);
if (!in_array($type, ['students', 'lecturers'], true) || $limit < 1 || $limit > 500 || $offset < 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid sync chunk parameters.']);
    exit;
}

try {
    $gateway = new CoreApiGateway();
    if ($gateway->getSourceMode() === 'UNCONFIGURED') {
        http_response_code(503);
        echo json_encode([
            'success' => false,
            'source_mode' => 'UNCONFIGURED',
            'message' => 'Cổng ERP chính thức (ERP_API_URL) chưa được cấu hình.'
        ]);
        exit;
    }
    $result = ($type === 'students')
        ? $gateway->getStudentStream($limit, $offset)
        : $gateway->getLecturerStream($limit, $offset);

    if (!$result || (isset($result['success']) && !$result['success'])) {
        throw new Exception("Không thể kết nối tới Edu Gateway hoặc API trả về lỗi.");
    }

    $count = 0;
    $defaultPassword = password_hash('123456', PASSWORD_DEFAULT);

    // Lấy mảng dữ liệu thực tế
    $dataRows = $result['data'] ?? [];
    if (isset($dataRows[$type])) $dataRows = $dataRows[$type];

    $conn->beginTransaction();

    if ($type === 'students') {
        $sql = "INSERT INTO users (username, full_name, email, role, department, class_name, gpa, credits_accumulated, password) 
                VALUES (?, ?, ?, 'student', ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                full_name = VALUES(full_name), email = VALUES(email), department = VALUES(department), 
                class_name = VALUES(class_name), gpa = VALUES(gpa), 
                credits_accumulated = VALUES(credits_accumulated)";
        $stmt = $conn->prepare($sql);

        foreach ($dataRows as $sv) {
            $stmt->execute([
                $sv['student_code'] ?? $sv['username'] ?? '',
                $sv['full_name'] ?? '',
                $sv['email'] ?? '',
                $sv['department'] ?? '',
                $sv['class_name'] ?? '',
                $sv['gpa'] ?? 0,
                $sv['credits_accumulated'] ?? $sv['credits'] ?? 0,
                $defaultPassword
            ]);
            $count++;
        }
    } elseif ($type === 'lecturers') {
        $sql = "INSERT INTO users (username, full_name, email, role, department, password) 
                VALUES (?, ?, ?, 'lecturer', ?, ?)
                ON DUPLICATE KEY UPDATE 
                full_name = VALUES(full_name), email = VALUES(email), department = VALUES(department)";
        $stmt = $conn->prepare($sql);

        foreach ($dataRows as $gv) {
            $stmt->execute([
                $gv['username'] ?? (isset($gv['full_name']) ? strtolower(str_replace(' ', '_', $gv['full_name'])) . ($gv['id'] ?? rand(100, 999)) : 'user_'.rand(1000,9999)),
                $gv['full_name'] ?? '',
                $gv['email'] ?? '',
                $gv['department'] ?? '',
                $defaultPassword
            ]);
            $count++;
        }
    }

    $conn->commit();

    echo json_encode([
        'success' => true,
        'source_mode' => $gateway->getSourceMode(),
        'count' => $count,
        'next_offset' => $offset + $count,
        'total' => $result['total_records'] ?? $result['total'] ?? count($dataRows),
        'message' => "Đã đồng bộ {$count} " . ($type === 'students' ? 'Sinh viên' : 'Giảng viên') . "."
    ]);
} catch (Throwable $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    error_log("[ERP Sync Chunk Error] " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống trong quá trình đồng bộ phân đoạn ERP.']);
}
