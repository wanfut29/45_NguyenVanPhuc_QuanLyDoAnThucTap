<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once __DIR__ . '/../config/db.php';

require_once __DIR__ . '/../config/destructive_guard.php';
require_destructive_db_guard();


// 1. Tìm tài khoản Trưởng khoa
$dean = fetchOne("SELECT username FROM users WHERE role = 'dean' LIMIT 1");
if (!$dean) {
    echo "Không tìm thấy tài khoản dean. Đang tạo mới...\n";
    execute("INSERT INTO users (username, password, full_name, role, is_active) VALUES ('dean_test', ?, 'Trưởng khoa CNTT', 'dean', 1)", [password_hash('123456', PASSWORD_DEFAULT)]);
    $dean_username = 'dean_test';
} else {
    $dean_username = $dean['username'];
}
echo "Dean username: $dean_username\n";

// 2. Chạy AI Scheduler để tạo dữ liệu chờ duyệt
// Mock data: duyệt báo cáo cuối cho 1 sinh viên
execute("UPDATE registrations SET final_submission_status = 'approved' WHERE status = 'approved' LIMIT 8");
echo "Đã duyệt báo cáo cuối cho 8 sinh viên mẫu.\n";
