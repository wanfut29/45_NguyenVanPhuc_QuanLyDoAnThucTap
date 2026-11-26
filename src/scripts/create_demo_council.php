<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once __DIR__ . '/../config/db.php';

$lecturer = fetchOne("SELECT id FROM users WHERE username = 'GV001' AND role = 'lecturer'");
if (!$lecturer) {
    echo "Lecturer GV001 not found.\n";
    exit;
}
$lid = $lecturer['id'];

$reg = fetchOne("SELECT id FROM registrations WHERE status = 'approved' LIMIT 1");
if (!$reg) {
    echo "No approved registration found to link defense.\n";
    exit;
}
$rid = $reg['id'];

echo "Found Lecturer ID: $lid, Registration ID: $rid\n";

// 1. Create Defense
execute("INSERT INTO defenses (registration_id, defense_date, location, status, approval_status) 
         VALUES (?, NOW() + INTERVAL 2 DAY, 'Phòng họp 102', 'scheduled', 'approved')", [$rid]);
$did = lastId();

// 2. Add Member as Secretary
execute("INSERT INTO defense_council_members (defense_id, lecturer_id, council_role) 
         VALUES (?, ?, 'Thư ký')", [$did, $lid]);

echo "Demo council created successfully for GV001 (Role: Thư ký) at Defense ID: $did\n";
