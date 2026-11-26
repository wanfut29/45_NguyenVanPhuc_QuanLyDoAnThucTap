<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once 'c:/xampp/htdocs/ThesisWeb/config/db.php';
$lecturers = fetchAll("SELECT id, full_name, academic_rank FROM users WHERE role = 'lecturer'");
echo "<pre>";
print_r($lecturers);
echo "</pre>";
?>
