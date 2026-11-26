<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

$hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
if (password_verify('password', $hash)) {
    echo "Password 'password' matches hash.\n";
} else {
    echo "Password 'password' DOES NOT match hash.\n";
}

$newHash = password_hash('password', PASSWORD_BCRYPT);
echo "New hash for 'password': $newHash\n";
