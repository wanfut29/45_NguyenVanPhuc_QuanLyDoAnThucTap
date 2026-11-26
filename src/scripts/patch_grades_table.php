<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once 'config/db.php';
try {
    $conn->exec("ALTER TABLE grades ADD COLUMN score_1 DECIMAL(4,2), ADD COLUMN score_2 DECIMAL(4,2), ADD COLUMN score_3 DECIMAL(4,2)");
    echo "Added score columns to grades.\n";
} catch (Exception $e) {
    echo "Columns might already exist: " . $e->getMessage() . "\n";
}
