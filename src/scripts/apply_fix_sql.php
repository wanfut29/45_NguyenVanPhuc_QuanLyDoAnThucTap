<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once __DIR__ . '/../config/db.php';

try {
    // Thêm cột approval_status nếu chưa có
    execute("ALTER TABLE `defenses` ADD COLUMN IF NOT EXISTS `approval_status` ENUM('draft', 'pending_approval', 'approved', 'rejected') DEFAULT 'approved' AFTER `status` ");
    echo "SQL Executed successfully: Added approval_status to defenses table.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
