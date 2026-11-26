<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once __DIR__ . '/../config/db.php';

require_once __DIR__ . '/../config/destructive_guard.php';
require_destructive_db_guard();


echo "--- SMART-THESIS DATA PURGE STARTING ---\n";

try {
    $conn->exec("SET FOREIGN_KEY_CHECKS = 0;");

    // List of all tables to truncate
    $tables = [
        'notifications',
        'enterprise_internships',
        'topic_applications',
        'enterprise_topics',
        'enterprises',
        'security_vault_logs',
        'registration_rounds',
        'registrations',
        'topics',
        'submissions',
        'grades',
        'reviews',
        'tsa_records',
        'plagiarism_scans',
        'copyright_ledger',
        'weekly_reports',
        'announcements',
        'audit_logs',
        'ai_feedbacks',
        'ai_suggestions',
        'council_assignments',
        'council_members',
        'councils',
        'defense_schedules',
        'defenses',
        'user_skills',
        'skills',
        'internship_placements',
        'introduction_letters',
        'grade_appeals',
        'exception_requests',
        'cancel_requests',
        'topic_change_requests',
        'topic_transfer_requests',
        'code_fingerprints',
        'background_jobs',
        'mail_queue',
        'enterprise_evaluations',
        'enterprise_reviews',
        'exit_interviews',
        'defense_council_members',
        'defense_councils'
    ];

    foreach ($tables as $table) {
        try {
            $conn->exec("TRUNCATE TABLE `$table`;");
            echo "✔ Truncated: $table\n";
        } catch (Exception $e) {
            echo "⚠ Skipped: $table (Reason: " . $e->getMessage() . ")\n";
        }
    }

    // Delete all users except admin (id=1 or role='admin')
    $conn->exec("DELETE FROM users WHERE role != 'admin' AND id != 1;");
    echo "✔ Purged non-admin users.\n";

    // Optional: Reset auto-increment for users
    $conn->exec("ALTER TABLE users AUTO_INCREMENT = 2;");

    $conn->exec("SET FOREIGN_KEY_CHECKS = 1;");
    echo "\n--- CLEANUP COMPLETED SUCCESSFULLY ---\n";
    echo "System is now in a pristine state. Admin accounts preserved.\n";

} catch (Exception $e) {
    echo "CRITICAL FAILURE: " . $e->getMessage() . "\n";
}
