<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

/**
 * upload_seal.php
 * Legacy mock only. HTTP execution is denied because it uses a hard-coded
 * enterprise identity and is not part of the active profile flow.
 */
require_once '../config/db.php';
header('Content-Type: application/json');

// Mock Auth: Giả sử enterprise_id lấy từ session
// session_start();
// if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'enterprise') { ... }
$enterprise_id = 110; // Demo ID

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['seal_file'])) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Yêu cầu không hợp lệ.']);
    exit;
}

$file = $_FILES['seal_file'];
$max_size = 2 * 1024 * 1024; // 2MB
$allowed_mime = ['image/png']; // Chỉ chấp nhận PNG để giữ alpha channel (trong suốt)

// 1. Kiểm tra kích thước
if ($file['size'] > $max_size) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Dung lượng file vượt quá giới hạn 2MB.']);
    exit;
}

// 2. Kiểm tra MIME type bằng magic bytes
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime_type = $finfo->file($file['tmp_name']);

if (!in_array($mime_type, $allowed_mime)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Định dạng file không hợp lệ. Chỉ chấp nhận file PNG có nền trong suốt.']);
    exit;
}

// 3. Đổi tên file ngẫu nhiên để tránh ghi đè và bảo mật
$new_filename = bin2hex(random_bytes(16)) . '.png';
$storage_dir = '../uploads/seals/';
$destination = $storage_dir . $new_filename;

if (move_uploaded_file($file['tmp_name'], $destination)) {
    try {
        // 4. Cập nhật đường dẫn vào Database
        $sql = "UPDATE enterprises SET seal_image_path = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$new_filename, $enterprise_id]);

        echo json_encode([
            'status' => 'success', 
            'message' => 'Upload con dấu thành công.',
            'data' => [
                'filename' => $new_filename
            ]
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Lỗi Database: ' . $e->getMessage()]);
    }
} else {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Không thể lưu file lên máy chủ.']);
}
