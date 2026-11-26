<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once __DIR__ . '/../config/db.php';

$lid = 10;
$res = fetchAll("
    SELECT d.id as defense_id, d.registration_id, u.username, u.full_name, dcm.council_role
    FROM defense_council_members dcm
    JOIN defenses d ON dcm.defense_id = d.id
    LEFT JOIN registrations r ON d.registration_id = r.id
    LEFT JOIN users u ON r.student_id = u.id
    WHERE dcm.lecturer_id = ?
", [$lid]);

echo "ALL STUDENTS assigned to Lecturer 10's Councils:\n";
foreach ($res as $r) {
    echo "- Defense: {$r['defense_id']}, Student: {$r['username']} ({$r['full_name']}), Role: {$r['council_role']}\n";
}
