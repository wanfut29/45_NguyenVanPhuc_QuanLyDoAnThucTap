<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once 'config/db.php';

require_once __DIR__ . '/../config/destructive_guard.php';
require_destructive_db_guard();

$conn->exec("SET FOREIGN_KEY_CHECKS = 0");
$conn->exec("TRUNCATE TABLE users");
$conn->exec("SET FOREIGN_KEY_CHECKS = 1");
echo "Users table truncated.\n";
