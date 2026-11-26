<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once __DIR__ . '/../config/db.php';

$lid = 10;
$defenses = fetchAll("
    SELECT d.*, r.student_id, u.username as student_code, u.full_name as student_name
    FROM defenses d
    JOIN defense_council_members dcm ON d.id = dcm.defense_id
    LEFT JOIN registrations r ON d.registration_id = r.id
    LEFT JOIN users u ON r.student_id = u.id
    WHERE dcm.lecturer_id = ?
", [$lid]);

echo "DEFENSES for Lecturer 10:\n";
foreach ($defenses as $d) {
    echo "- DefID: {$d['id']}, Student: {$d['student_code']} ({$d['student_name']}), Date: {$d['defense_date']}\n";
}

$defenses_b2b = fetchAll("
    SELECT d.*, i.student_id, u.username as student_code, u.full_name as student_name
    FROM defenses d
    JOIN defense_council_members dcm ON d.id = dcm.defense_id
    LEFT JOIN enterprise_internships i ON d.registration_id = i.id
    LEFT JOIN users u ON i.student_id = u.id
    WHERE dcm.lecturer_id = ?
", [$lid]);

echo "\nDEFENSES for Lecturer 10 (via Internships):\n";
foreach ($defenses_b2b as $d) {
    echo "- DefID: {$d['id']}, Student: {$d['student_code']} ({$d['student_name']}), Date: {$d['defense_date']}\n";
}
