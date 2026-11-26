<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once 'config/db.php';
try {
    $conn->exec("CREATE TABLE ai_suggestions (
        id INT AUTO_INCREMENT PRIMARY KEY, 
        student_id INT, 
        topic_id INT, 
        similarity_score DECIMAL(4,3), 
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, 
        FOREIGN KEY (student_id) REFERENCES users(id), 
        FOREIGN KEY (topic_id) REFERENCES topics(id)
    )");
    echo "Table ai_suggestions created successfully.\n";
} catch (Exception $e) {
    echo "Error creating table: " . $e->getMessage() . "\n";
}
