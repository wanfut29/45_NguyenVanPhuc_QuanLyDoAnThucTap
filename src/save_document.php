<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

/**
 * save_document.php
 * Legacy editor prototype. HTTP execution is denied because the documents
 * table has no ownership metadata with which to authorize browser writes.
 */

require_once 'config/db.php'; // Sử dụng cấu hình DB sẵn có của dự án

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
    exit;
}

// Lấy dữ liệu từ form
$doc_id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$title = isset($_POST['title']) ? trim($_POST['title']) : '';
$content = isset($_POST['content']) ? $_POST['content'] : ''; // Chứa mã HTML từ TinyMCE
$status = isset($_POST['status']) ? $_POST['status'] : 'draft';

// Validate cơ bản
if (empty($title)) {
    echo json_encode(['status' => 'error', 'message' => 'Tiêu đề không được để trống.']);
    exit;
}

try {
    if ($doc_id > 0) {
        // Cập nhật tài liệu hiện có
        $sql = "UPDATE documents SET title = ?, content = ?, status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$title, $content, $status, $doc_id]);
        $message = "Đã cập nhật biên bản thành công.";
    } else {
        // Tạo mới tài liệu
        $sql = "INSERT INTO documents (title, content, status) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$title, $content, $status]);
        $doc_id = $conn->lastInsertId();
        $message = "Đã lưu biên bản mới thành công.";
    }

    echo json_encode([
        'status' => 'success', 
        'message' => $message,
        'doc_id' => $doc_id
    ]);

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Lỗi Database: ' . $e->getMessage()]);
}
