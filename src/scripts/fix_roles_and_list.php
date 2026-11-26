<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once 'config/db.php';

// Fix roles to match ENUM
execute("UPDATE users SET role = 'secretary' WHERE role = 'academic_staff'");
execute("UPDATE users SET role = 'it_admin' WHERE role = 'admin'");

$roles = ['it_admin', 'dean', 'secretary', 'lecturer', 'student', 'enterprise'];
echo "--- TEST ACCOUNTS (Password: 123456) ---\n";
foreach ($roles as $role) {
    $user = fetchOne("SELECT username, role, full_name FROM users WHERE role = ? LIMIT 1", [$role]);
    if ($user) {
        echo strtoupper($user['role']) . " | User: " . $user['username'] . " | Name: " . $user['full_name'] . "\n";
    }
}
