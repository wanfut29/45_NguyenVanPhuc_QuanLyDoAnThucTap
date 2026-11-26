<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once __DIR__ . '/../config/db.php';

$student_code = 'CNTT211000';
$lecturer_code = 'lecturer_10';

echo "CHECKING COUNCIL FOR $student_code and $lecturer_code\n";

$student = fetchOne("SELECT id FROM users WHERE username = ?", [$student_code]);
$lecturer = fetchOne("SELECT id FROM users WHERE username = ?", [$lecturer_code]);

if (!$student || !$lecturer) {
    die("Student or Lecturer not found.\n");
}

$reg = fetchOne("SELECT id FROM registrations WHERE student_id = ? ORDER BY id DESC LIMIT 1", [$student['id']]);

if (!$reg) {
    die("Registration not found for student.\n");
}

echo "Registration ID: {$reg['id']}\n";

$council = fetchAll("
    SELECT dcm.*, u.username as lecturer_code, u.full_name as lecturer_name 
    FROM defense_council_members dcm
    JOIN defenses d ON dcm.defense_id = d.id
    JOIN users u ON dcm.lecturer_id = u.id
    WHERE d.registration_id = ?
", [$reg['id']]);

echo "Council members for this defense:\n";
foreach ($council as $c) {
    echo "- [{$c['lecturer_code']}] {$c['lecturer_name']} : {$c['council_role']}\n";
}

$is_in = fetchOne("
    SELECT dcm.id 
    FROM defense_council_members dcm
    JOIN defenses d ON dcm.defense_id = d.id
    WHERE d.registration_id = ? AND dcm.lecturer_id = ?
", [$reg['id'], $lecturer['id']]);

echo "Is lecturer_10 in council? " . ($is_in ? "YES" : "NO") . "\n";
