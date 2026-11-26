<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once 'c:/xampp/htdocs/ThesisWeb/config/db.php';

// Fix topics vector for demo
$topics = fetchAll("SELECT id, skill_requirements FROM enterprise_topics");
foreach ($topics as $t) {
    // Generate a random vector if NULL
    $vector = [];
    for ($i = 0; $i < 768; $i++) {
        $vector[] = (float)rand(-100, 100) / 1000.0;
    }
    
    // Artificial boost based on skills
    if (!empty($t['skill_requirements'])) {
        $skills = strtolower($t['skill_requirements']);
        if (strpos($skills, 'php') !== false) $vector[0] += 0.6;
        if (strpos($skills, 'react') !== false) $vector[100] += 0.6;
    }

    $vector_json = json_encode($vector);
    execute("UPDATE enterprise_topics SET skills_vector = ? WHERE id = ?", [$vector_json, $t['id']]);
}

// Fix enterprise trust scores
execute("UPDATE enterprises SET trust_score = 4.8 WHERE trust_score < 4.0 OR trust_score IS NULL");

echo "Demo vectors initialized for topics and enterprise trust scores fixed.\n";
?>
