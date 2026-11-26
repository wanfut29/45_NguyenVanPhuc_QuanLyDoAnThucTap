<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once 'config/db.php';

echo "Checking Introduction Letter System...\n";

// 1. Check Table
try {
    $conn->query("SELECT 1 FROM introduction_letters LIMIT 1");
    echo "✅ Table 'introduction_letters' exists.\n";
} catch (Exception $e) {
    echo "❌ Table 'introduction_letters' NOT found: " . $e->getMessage() . "\n";
    
    // Create table if not exists for demo/fix
    echo "Creating table 'introduction_letters'...\n";
    $sql = "CREATE TABLE IF NOT EXISTS introduction_letters (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        enterprise_id INT NOT NULL,
        registration_id INT NULL,
        status ENUM('pending', 'issued', 'canceled', 'lost') DEFAULT 'pending',
        batch_number VARCHAR(50) NULL,
        reason_for_status TEXT NULL,
        issued_at DATETIME NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $conn->exec($sql);
    echo "✅ Table created successfully.\n";
}

// 2. Check Files
$files = [
    'student/internship-letter.php',
    'services/LetterService.php',
    'services/DocumentGeneratorService.php',
    'admin/manage-letters.php'
];

foreach ($files as $file) {
    if (file_exists($file)) {
        echo "✅ File '$file' exists.\n";
    } else {
        echo "❌ File '$file' NOT found.\n";
    }
}
