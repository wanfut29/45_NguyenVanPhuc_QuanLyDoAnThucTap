<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once __DIR__ . '/../config/db.php';

$ids = [1843, 1844, 1845, 1846];
foreach ($ids as $id) {
    $u = fetchOne("SELECT id, username, full_name, role, deleted_at FROM users WHERE id = ?", [$id]);
    echo "ID $id: " . ($u ? json_encode($u) : "NOT FOUND") . "\n";
}
