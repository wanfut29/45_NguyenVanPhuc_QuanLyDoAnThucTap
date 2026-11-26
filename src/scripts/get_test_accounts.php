<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once 'config/db.php';
$roles = ['admin', 'lecturer', 'student', 'dean', 'enterprise', 'academic_staff'];
echo "--- TEST ACCOUNTS FOR DEMO ---\n";
foreach ($roles as $role) {
    $user = fetchOne("SELECT username FROM users WHERE role = ? LIMIT 1", [$role]);
    if ($user) {
        echo strtoupper($role) . ": " . $user['username'] . " (Password is randomly generated in SQL, check massive_mock_data.sql or use 'student123'/'lecturer123' if using ERP simulator)\n";
    }
}
echo "\nNote: For students, GPA < 2.8 cannot register DATN.\n";
