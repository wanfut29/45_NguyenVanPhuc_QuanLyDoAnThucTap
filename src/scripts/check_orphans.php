<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once __DIR__ . '/../config/db.php';

echo "ORPHAN CHECK:\n";

$pending = fetchAll("SELECT id, student_id, topic_id, lecturer_id FROM registrations WHERE status = 'pending'");
echo "Total Pending: " . count($pending) . "\n";

foreach ($pending as $r) {
    $s = fetchOne("SELECT id FROM users WHERE id = ?", [$r['student_id']]);
    $l = fetchOne("SELECT id FROM users WHERE id = ?", [$r['lecturer_id']]);
    $t = fetchOne("SELECT id FROM topics WHERE id = ?", [$r['topic_id']]);
    
    echo "Reg ID {$r['id']}: ";
    echo "Student: " . ($s ? "OK" : "MISSING") . ", ";
    echo "Lecturer: " . ($l ? "OK" : "MISSING") . ", ";
    echo "Topic: " . ($t ? "OK" : "MISSING") . "\n";
}
