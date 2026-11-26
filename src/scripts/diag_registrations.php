<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once __DIR__ . '/../config/db.php';

$stats = fetchOne("
    SELECT 
        (SELECT COUNT(*) FROM registrations WHERE status = 'pending') as pending,
        (SELECT COUNT(*) FROM registrations WHERE status = 'approved') as approved,
        (SELECT COUNT(*) FROM registrations WHERE status = 'rejected') as rejected,
        (SELECT COUNT(*) FROM registrations) as total
");

echo "REGISTRATION STATS:\n";
print_r($stats);

$sample = fetchAll("SELECT r.status, r.id, s.full_name FROM registrations r JOIN users s ON r.student_id = s.id LIMIT 5");
echo "\nSAMPLE DATA:\n";
print_r($sample);
