<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once 'c:/xampp/htdocs/ThesisWeb/config/db.php';
$student_count = fetchOne("SELECT COUNT(*) as cnt FROM users WHERE role = 'student' AND expertise_vector IS NOT NULL")['cnt'];
$topic_count = fetchOne("SELECT COUNT(*) as cnt FROM enterprise_topics WHERE skills_vector IS NOT NULL")['cnt'];
echo "Students with vector: $student_count\n";
echo "Topics with vector: $topic_count\n";

$sample_topic = fetchOne("SELECT id, title, skills_vector FROM enterprise_topics WHERE skills_vector IS NOT NULL LIMIT 1");
if ($sample_topic) {
    echo "Sample Topic: " . $sample_topic['title'] . " (ID: " . $sample_topic['id'] . ")\n";
} else {
    echo "No topics have skills_vector!\n";
}
?>
