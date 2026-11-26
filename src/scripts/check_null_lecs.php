<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once __DIR__ . '/../config/db.php';

$pending = fetchAll("SELECT r.id, r.student_id, r.topic_id, r.lecturer_id, t.title as topic_title, t.lecturer_id as topic_lec_id 
                    FROM registrations r 
                    LEFT JOIN topics t ON r.topic_id = t.id 
                    WHERE r.status = 'pending' AND r.lecturer_id IS NULL");

echo "PENDING WITH NULL LECTURER:\n";
foreach ($pending as $r) {
    echo "Reg ID: {$r['id']}, Student: {$r['student_id']}, Topic ID: {$r['topic_id']} ({$r['topic_title']}), Topic Lec ID: " . ($r['topic_lec_id'] ?? 'NULL') . "\n";
}
