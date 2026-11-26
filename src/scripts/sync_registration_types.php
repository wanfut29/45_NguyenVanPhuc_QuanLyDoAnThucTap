<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once __DIR__ . '/../config/db.php';

echo "Bắt đầu đồng bộ hóa loại đăng ký...\n";

// 1. Kiểm tra xem cột 'type' có tồn tại trong bảng 'registrations' không
$checkCol = fetchOne("SHOW COLUMNS FROM registrations LIKE 'type'");

if (!$checkCol) {
    echo "Cột 'type' không tồn tại trong bảng 'registrations'. Thêm cột mới...\n";
    try {
        execute("ALTER TABLE registrations ADD COLUMN type ENUM('thesis', 'internship') DEFAULT 'thesis' AFTER topic_id");
        echo "Đã thêm cột 'type'.\n";
    } catch (Exception $e) {
        die("Lỗi khi thêm cột: " . $e->getMessage());
    }
} else {
    echo "Cột 'type' đã tồn tại.\n";
}

// 2. Cập nhật dữ liệu từ bảng topics
echo "Đang cập nhật dữ liệu từ bảng topics...\n";
$sql = "
    UPDATE registrations r
    JOIN topics t ON r.topic_id = t.id
    SET r.type = t.type
";

try {
    $affected = execute($sql);
    echo "Đã đồng bộ hóa thành công $affected bản ghi.\n";
} catch (Exception $e) {
    echo "Lỗi khi cập nhật dữ liệu: " . $e->getMessage() . "\n";
}

echo "Hoàn tất.\n";
