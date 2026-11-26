<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once 'c:/xampp/htdocs/ThesisWeb/config/db.php';

$students = fetchAll("SELECT id, skills FROM users WHERE role = 'student'");

echo "Updating " . count($students) . " students...\n";

foreach ($students as $s) {
    // Generate a random 768-dimension vector for demo
    $vector = [];
    for ($i = 0; $i < 768; $i++) {
        $vector[] = (float)rand(-100, 100) / 1000.0;
    }
    
    // Add some "signal" to the vector based on their skills to make matches more interesting
    if (!empty($s['skills'])) {
        $skills = strtolower($s['skills']);
        if (strpos($skills, 'php') !== false || strpos($skills, 'laravel') !== false) {
            $vector[0] += 0.5; // Artificial boost for PHP-related dimension
        }
        if (strpos($skills, 'react') !== false || strpos($skills, 'frontend') !== false) {
            $vector[100] += 0.5; // Artificial boost for Frontend dimension
        }
    }

    $vector_json = json_encode($vector);
    execute("UPDATE users SET expertise_vector = ? WHERE id = ?", [$vector_json, $s['id']]);
}

echo "Done! All students now have expertise_vector.\n";
?>
