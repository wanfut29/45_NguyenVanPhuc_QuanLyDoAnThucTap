<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once 'config/db.php';
$admins = fetchAll("SELECT username, role, is_active, account_status FROM users WHERE role IN ('admin', 'it_admin', 'secretary', 'dean')");
echo "Danh sách tài khoản quản trị:\n";
foreach($admins as $a) {
    echo "- Username: {$a['username']} | Role: {$a['role']} | Active: {$a['is_active']} | Status: {$a['account_status']}\n";
}
echo "\nMật khẩu mặc định cho tất cả là: password\n";
