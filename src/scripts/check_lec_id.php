<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once __DIR__ . '/../config/db.php';
$u = fetchOne("SELECT id FROM users WHERE username = 'lecturer_10'");
echo "Lecturer_10 ID: " . ($u['id'] ?? 'NULL');
