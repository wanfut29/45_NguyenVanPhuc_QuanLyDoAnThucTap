<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once 'config/db.php';
echo "--- SYSTEM SETTINGS ---\n";
$settings = fetchAll("SELECT * FROM system_settings WHERE setting_key LIKE '%deadline%' OR setting_key LIKE '%executed%'");
foreach ($settings as $s) {
    echo "{$s['setting_key']}: {$s['setting_value']}\n";
}

echo "\n--- REGISTRATION ROUNDS ---\n";
$rounds = fetchAll("SELECT * FROM registration_rounds");
foreach ($rounds as $r) {
    echo "ID: {$r['id']} | Semester: {$r['semester']} | Start: {$r['start_date']} | End: {$r['end_date']} | Status: {$r['status']}\n";
}

echo "\n--- PENDING REGISTRATIONS ---\n";
$pending = fetchOne("SELECT COUNT(*) as count FROM registrations WHERE status = 'pending'");
echo "Pending: {$pending['count']}\n";

echo "\n--- ELIGIBLE STUDENTS WITHOUT REGISTRATION ---\n";
$no_reg = fetchOne("
    SELECT COUNT(*) as count 
    FROM users 
    WHERE role = 'student' 
      AND thesis_eligible = 1 
      AND NOT EXISTS (SELECT 1 FROM registrations WHERE student_id = users.id)
");
echo "Students without reg: {$no_reg['count']}\n";
