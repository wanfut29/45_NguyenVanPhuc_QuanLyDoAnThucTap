<?php
/**
 * config/destructive_guard.php - Central DB Destructive Guard
 * Prevents accidental mutation of production/live databases during tests and seeding.
 */
require_once __DIR__ . '/db.php';
use SmartThesis\Shared\Infrastructure\Configuration\Env;

function require_destructive_db_guard() {
    global $conn;
    
    $db_name = $conn->query("SELECT DATABASE()")->fetchColumn();
    $hostname = $conn->query("SELECT @@hostname")->fetchColumn();
    
    // Rule 1: Never allow operations against smart_thesis
    if (strtolower($db_name) === 'smart_thesis') {
        throw new Exception("DESTRUCTIVE GUARD: Target database is smart_thesis. ABORTING.");
    }
    
    // Rule 2: Explicit allowlist of test DB suffixes
    $allowed_suffixes = ['_test', '_cert', '_ci', '_recovery_smoke'];
    $is_safe_name = false;
    foreach ($allowed_suffixes as $suffix) {
        if (substr(strtolower($db_name), -strlen($suffix)) === $suffix) {
            $is_safe_name = true;
            break;
        }
    }
    
    // Rule 3: Explicit env flag required
    $allow_flag = Env::getInt('ALLOW_DESTRUCTIVE_TEST_DB', 0);
    
    if (!$is_safe_name || $allow_flag !== 1) {
        throw new Exception("DESTRUCTIVE GUARD: Safe database pattern or explicit ALLOW_DESTRUCTIVE_TEST_DB=1 flag missing. DB_NAME=$db_name. ABORTING.");
    }
    
    // Rule 4: Shared/Production runtime rejection
    $server_uuid = $conn->query("SELECT @@server_uuid")->fetchColumn();
    // smart_mysql_v2 uuid: 0c6e73ae-bbd7-11f1-8ba1-ea3cc1b09aed
    // Block both by hostname pattern and explicitly known production UUIDs
    if ($hostname === 'smart_mysql' || $hostname === 'smart_mysql_v2' || str_starts_with($hostname, 'smart_mysql') || $server_uuid === '0c6e73ae-bbd7-11f1-8ba1-ea3cc1b09aed') {
        throw new Exception("DESTRUCTIVE GUARD: Detected connection to shared/production DB host (Hostname: $hostname, UUID: $server_uuid). ABORTING.");
    }
}
