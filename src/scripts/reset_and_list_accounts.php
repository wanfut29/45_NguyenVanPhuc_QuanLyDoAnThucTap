<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once 'config/db.php';

require_once __DIR__ . '/../config/destructive_guard.php';
require_destructive_db_guard();


$password = '123456';
$hash = password_hash($password, PASSWORD_DEFAULT);

echo "--- RESETTING ALL PASSWORDS TO: $password ---\n";
try {
    execute("UPDATE users SET password = ?", [$hash]);
    echo "✔ All 1,000 users have been updated with the password: $password\n\n";
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}

$roles = ['admin', 'dean', 'secretary', 'lecturer', 'student', 'enterprise'];
echo "--- SAMPLE ACCOUNTS FOR DEMO ---\n";
echo "Mật khẩu chung cho tất cả: $password\n\n";

foreach ($roles as $role) {
    $user = fetchOne("SELECT username, full_name FROM users WHERE role = ? LIMIT 1", [$role]);
    if ($user) {
        $label = strtoupper($role);
        echo "[$label]\n";
        echo "Username: {$user['username']}\n";
        echo "Name: {$user['full_name']}\n";
        echo "--------------------------\n";
    }
}

echo "\nBạn có thể sử dụng bất kỳ tài khoản nào ở trên để đăng nhập vào hệ thống.\n";
