<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once 'c:/xampp/htdocs/ThesisWeb/config/db.php';

$student = fetchOne("SELECT id FROM users WHERE username = 'student_thao_intern'");
$enterprise = fetchOne("SELECT id FROM enterprises LIMIT 1");

if ($student && $enterprise) {
    execute("DELETE FROM introduction_letters WHERE student_id = ?", [$student['id']]);
    
    // Create an ISSUED letter (ready for print)
    $qrToken = bin2hex(random_bytes(16));
    execute("INSERT INTO introduction_letters (student_id, enterprise_id, status, batch_number, qr_token, issued_at, sla_deadline) 
            VALUES (?, ?, 'issued', 'B2026-04-29', ?, NOW(), DATE_ADD(NOW(), INTERVAL 2 DAY))", 
            [$student['id'], $enterprise['id'], $qrToken]);
            
    echo "Demo Introduction Letter for student_thao_intern created (Status: ISSUED).\n";
} else {
    echo "Student or Enterprise not found.\n";
}
?>
