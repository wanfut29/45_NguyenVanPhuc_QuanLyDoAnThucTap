<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once 'config/db.php';
execute("DELETE FROM users WHERE username = 'admin'");
$hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
execute("INSERT INTO users (username, password, full_name, email, role, is_active, account_status) VALUES ('admin', ?, 'Super Admin', 'admin@ctuet.edu.vn', 'it_admin', 1, 'active')", [$hash]);
echo "Admin created successfully.\n";
