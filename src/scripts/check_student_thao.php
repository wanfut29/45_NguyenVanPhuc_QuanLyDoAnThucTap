<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once 'c:/xampp/htdocs/ThesisWeb/config/db.php';
$user = fetchOne("SELECT id, full_name, username FROM users WHERE username = 'student_thao'");
echo "<pre>";
print_r($user);
echo "</pre>";

if ($user) {
    $reports = fetchAll("SELECT * FROM weekly_reports WHERE student_id = ?", [$user['id']]);
    echo "Reports count: " . count($reports) . "\n";
    print_r($reports);
}
?>
