<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once __DIR__ . '/../config/db.php';
try {
    global $conn;
    $conn->exec("ALTER TABLE users ADD COLUMN degree VARCHAR(100) NULL AFTER full_name");
    echo "SUCCESS: Column 'degree' added to 'users' table.";
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
