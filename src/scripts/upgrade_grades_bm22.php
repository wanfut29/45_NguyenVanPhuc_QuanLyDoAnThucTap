<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once __DIR__ . '/../config/db.php';
try {
    global $conn;
    $conn->exec("ALTER TABLE grades ADD COLUMN supervisor_remark TEXT NULL AFTER supervisor_score");
    $conn->exec("ALTER TABLE grades ADD COLUMN supervisor_signature VARCHAR(255) NULL AFTER supervisor_remark");
    echo "SUCCESS: Columns 'supervisor_remark' and 'supervisor_signature' added to 'grades' table.";
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
