<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once __DIR__ . '/../config/db.php';

$lecturers = fetchAll("SELECT id, username, full_name, academic_rank FROM users WHERE role = 'lecturer' LIMIT 10");
echo "VALID LECTURERS IN SYSTEM:\n";
foreach ($lecturers as $l) {
    echo "ID: {$l['id']}, Name: {$l['full_name']}, Rank: {$l['academic_rank']}\n";
}
