<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once 'c:/xampp/htdocs/ThesisWeb/config/db.php';

$ranks = ['ThS', 'TS', 'PGS.TS', 'GS.TS'];
$lecturers = fetchAll("SELECT id FROM users WHERE role = 'lecturer'");

foreach ($lecturers as $l) {
    $rank = $ranks[array_rand($ranks)];
    execute("UPDATE users SET academic_rank = ? WHERE id = ?", [$rank, $l['id']]);
}

echo "Assigned academic ranks to " . count($lecturers) . " lecturers.\n";
?>
