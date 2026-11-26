<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once 'config/db.php';

require_once __DIR__ . '/../config/destructive_guard.php';
require_destructive_db_guard();

$tables = [
    'ai_feedbacks', 'ai_suggestions', 'announcements', 'audit_logs', 'background_jobs',
    'cancel_requests', 'code_fingerprints', 'copyright_ledger', 'council_assignments',
    'council_members', 'councils', 'defense_council_members', 'defense_councils',
    'defense_schedules', 'defenses', 'enterprise_evaluations', 'enterprise_internships',
    'enterprise_reviews', 'enterprise_topics', 'enterprises', 'exception_requests',
    'exit_interviews', 'grade_appeals', 'grades', 'internship_placements',
    'introduction_letters', 'jobs', 'mail_queue', 'notifications', 'password_resets',
    'plagiarism_scans', 'preferences', 'registration_rounds', 'registrations',
    'reviews', 'security_vault_logs', 'skills', 'submissions', 'system_settings',
    'topic_applications', 'topic_change_requests', 'topic_transfer_requests',
    'topics', 'tsa_records', 'user_skills', 'users', 'weekly_reports'
];

echo "--- TOTAL WIPEOUT STARTING ---\n";
execute("SET FOREIGN_KEY_CHECKS = 0");
foreach ($tables as $table) {
    try {
        execute("TRUNCATE TABLE $table");
        echo "✔ Truncated: $table\n";
    } catch (Exception $e) {
        echo "✘ Failed: $table (" . $e->getMessage() . ")\n";
    }
}
execute("SET FOREIGN_KEY_CHECKS = 1");
echo "--- SYSTEM IS NOW COMPLETELY PRISTINE ---\n";
