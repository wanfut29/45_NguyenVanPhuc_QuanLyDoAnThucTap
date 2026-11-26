<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once __DIR__ . '/../config/db.php';

require_once __DIR__ . '/../config/destructive_guard.php';
require_destructive_db_guard();


// 1. Cập nhật biên bản mẫu cho Defense đã tạo
$last_def = fetchOne("SELECT id FROM defenses ORDER BY id DESC LIMIT 1");
if ($last_def) {
    execute("UPDATE defenses SET minutes = 'Biên bản họp hội đồng bảo vệ sinh viên An Hoàng.\nHội đồng đánh giá cao tinh thần học hỏi và kỹ năng coding Flutter của sinh viên.\nCác câu hỏi phản biện tập trung vào kiến thức nền tảng và tối ưu hóa hiệu năng ứng dụng.' WHERE id = ?", [$last_def['id']]);
    echo "Mock minutes added to Defense ID: {$last_def['id']}.\n";
}

// 2. Tìm tài khoản Giáo vụ
$sec = fetchOne("SELECT username FROM users WHERE role = 'secretary' LIMIT 1");
echo "Secretary username: " . ($sec['username'] ?? 'None found') . "\n";
