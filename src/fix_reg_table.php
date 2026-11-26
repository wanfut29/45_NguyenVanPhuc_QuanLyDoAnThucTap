<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Not Found');
}

require_once __DIR__ . '/bootstrap.php';
require_once 'config/db.php';
try {
    $stmt = $conn->query("SHOW COLUMNS FROM registrations LIKE 'approved_at'");
    if ($stmt->rowCount() == 0) {
        $conn->exec("ALTER TABLE registrations ADD COLUMN approved_at DATETIME NULL AFTER status");
        echo "Added approved_at column to registrations table.\n";
    } else {
        echo "approved_at column already exists.\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
