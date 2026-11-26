<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once __DIR__ . '/../config/db.php';

$student_code = 'CNTT211000';
$lecturer_code = 'lecturer_10';

echo "CHANGING SUPERVISOR FOR $student_code TO $lecturer_code\n";

$student = fetchOne("SELECT id FROM users WHERE username = ?", [$student_code]);
$lecturer = fetchOne("SELECT id FROM users WHERE username = ?", [$lecturer_code]);

if (!$student || !$lecturer) {
    die("Student or Lecturer not found.\n");
}

$sid = $student['id'];
$lid = $lecturer['id'];

// 1. Update topic_applications (for internships)
$updated_ta = execute("UPDATE topic_applications SET lecturer_id = ? WHERE student_id = ?", [$lid, $sid]);
echo "Topic Applications updated: $updated_ta\n";

// 2. Update registrations (if any exist)
$updated_reg = execute("UPDATE registrations SET lecturer_id = ? WHERE student_id = ?", [$lid, $sid]);
echo "Registrations updated: $updated_reg\n";

// 3. If no registration exists, let's create one for demo purposes so they can be scheduled
$reg = fetchOne("SELECT id FROM registrations WHERE student_id = ?", [$sid]);
if (!$reg) {
    echo "No registration found. Creating one linked to internship topic...\n";
    $intern = fetchOne("SELECT topic_id FROM enterprise_internships WHERE student_id = ?", [$sid]);
    if ($intern) {
        $tid = $intern['topic_id'];
        execute("
            INSERT INTO registrations (student_id, topic_id, lecturer_id, status, eligible_for_defense, final_soft_copy_status, final_hard_copy_count)
            VALUES (?, ?, ?, 'approved', 1, 'verified', 2)
        ", [$sid, $tid, $lid]);
        echo "Created new registration for student.\n";
    } else {
        echo "No internship found to link topic.\n";
    }
}
