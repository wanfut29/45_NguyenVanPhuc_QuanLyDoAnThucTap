<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once __DIR__ . '/../config/db.php';

echo "FORCING ELIGIBILITY FOR DEMO PURPOSES...\n";

// Update all registrations that are 'approved' to have verified soft/hard copies
$result = execute("
    UPDATE registrations 
    SET 
        final_soft_copy_status = 'verified',
        final_hard_copy_count = 2,
        eligible_for_defense = 1,
        status = 'in_progress'
    WHERE status = 'approved' OR status = 'in_progress'
");

echo "Rows updated: " . $result . "\n";

$students = fetchAll("
    SELECT r.id, u.full_name 
    FROM registrations r 
    JOIN users u ON r.student_id = u.id 
    WHERE r.eligible_for_defense = 1
");

echo "Currently eligible students: " . count($students) . "\n";
foreach ($students as $s) {
    echo "- ID: {$s['id']} | {$s['full_name']}\n";
}
