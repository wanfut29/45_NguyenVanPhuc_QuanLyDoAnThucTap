<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once 'c:/xampp/htdocs/ThesisWeb/config/db.php';

$student = fetchOne("SELECT id FROM users WHERE username = 'student_thao_intern'");
$registration = fetchOne("SELECT id FROM registrations WHERE student_id = ? ORDER BY id DESC LIMIT 1", [$student['id']]);
$enterprise = fetchOne("SELECT id FROM enterprises LIMIT 1");

if ($student && $registration && $enterprise) {
    execute("DELETE FROM internship_placements WHERE registration_id = ?", [$registration['id']]);
    execute("INSERT INTO internship_placements (registration_id, enterprise_id, status) VALUES (?, ?, 'confirmed')", 
            [$registration['id'], $enterprise['id']]);
            
    echo "Internship placement created for student_thao_intern. Should be eligible now.\n";
} else {
    echo "Missing student, registration or enterprise.\n";
}
?>
