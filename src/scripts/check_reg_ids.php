<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once __DIR__ . '/../config/db.php';

$pending = fetchAll("SELECT id, student_id, topic_id, lecturer_id FROM registrations WHERE status = 'pending'");

echo "DETAILED REGISTRATION DATA:\n";
foreach ($pending as $r) {
    echo "ID: {$r['id']}, S: {$r['student_id']}, T: {$r['topic_id']}, L: " . var_export($r['lecturer_id'], true) . "\n";
}
