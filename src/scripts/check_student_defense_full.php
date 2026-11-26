<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once __DIR__ . '/../config/db.php';

$code = 'CNTT211000';
$u = fetchOne("SELECT id FROM users WHERE username = ?", [$code]);

if (!$u) die("User $code not found.\n");

$sid = $u['id'];

// Check registrations
$reg = fetchOne("SELECT id FROM registrations WHERE student_id = ? ORDER BY id DESC LIMIT 1", [$sid]);
if ($reg) {
    echo "Registration ID: {$reg['id']}\n";
    $defense = fetchOne("SELECT * FROM defenses WHERE registration_id = ?", [$reg['id']]);
    if ($defense) {
        echo "Defense ID: {$defense['id']}, Date: {$defense['defense_date']}\n";
        $members = fetchAll("
            SELECT u.username, u.full_name, dcm.council_role 
            FROM defense_council_members dcm 
            JOIN users u ON dcm.lecturer_id = u.id 
            WHERE dcm.defense_id = ?
        ", [$defense['id']]);
        echo "Council members:\n";
        foreach ($members as $m) {
            echo "- [{$m['username']}] {$m['full_name']} : {$m['council_role']}\n";
        }
    } else {
        echo "No defense record found for this registration.\n";
    }
} else {
    echo "No registration record found for student $sid.\n";
    // Check internship
    $intern = fetchOne("SELECT id FROM enterprise_internships WHERE student_id = ? ORDER BY id DESC LIMIT 1", [$sid]);
    if ($intern) {
        echo "Internship ID: {$intern['id']}\n";
        $defense = fetchOne("SELECT * FROM defenses WHERE registration_id = ?", [$intern['id']]);
        if ($defense) {
             echo "Defense ID: {$defense['id']} (via Internship)\n";
             // List members...
        } else {
             echo "No defense record found for internship.\n";
        }
    }
}
