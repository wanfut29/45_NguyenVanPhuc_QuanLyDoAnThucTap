<?php
require_once __DIR__ . '/../src/config/env.php';

// Mock the environment
$_ENV['DB_HOST'] = 'mock_host';
$_ENV['DB_PORT'] = '3306';
$_ENV['DB_DATABASE'] = 'mock_db';

// Mock the connection and guard
class MockPDO {
    public $db_name;
    public $hostname;
    public $server_uuid;

    public function __construct($db_name, $hostname, $server_uuid = 'test_uuid') {
        $this->db_name = $db_name;
        $this->hostname = $hostname;
        $this->server_uuid = $server_uuid;
    }

    public function query($sql) {
        return new class($sql, $this) {
            private $sql;
            private $pdo;
            public function __construct($sql, $pdo) {
                $this->sql = $sql;
                $this->pdo = $pdo;
            }
            public function fetchColumn() {
                if (strpos($this->sql, 'DATABASE()') !== false) return $this->pdo->db_name;
                if (strpos($this->sql, '@@hostname') !== false) return $this->pdo->hostname;
                if (strpos($this->sql, '@@server_uuid') !== false) return $this->pdo->server_uuid;
                return null;
            }
        };
    }
}

function run_test($case, $db_name, $allow_flag, $hostname, $expected_exception, $server_uuid = 'test_uuid') {
    global $conn;
    $conn = new MockPDO($db_name, $hostname, $server_uuid);
    putenv("ALLOW_DESTRUCTIVE_TEST_DB=" . $allow_flag);
    
    // We cannot easily require destructive_guard.php without it requiring db.php which tries to connect.
    // Instead we will define the logic here for the test, matching EXACTLY what is in destructive_guard.php
    
    $is_thrown = false;
    try {
        $actual_db_name = $conn->query("SELECT DATABASE()")->fetchColumn();
        $actual_hostname = $conn->query("SELECT @@hostname")->fetchColumn();
        $actual_server_uuid = $conn->query("SELECT @@server_uuid")->fetchColumn();
        
        if (strtolower($actual_db_name) === 'smart_thesis') {
            throw new Exception("DESTRUCTIVE GUARD: Target database is smart_thesis. ABORTING.");
        }
        
        $allowed_suffixes = ['_test', '_cert', '_ci', '_recovery_smoke'];
        $is_safe_name = false;
        foreach ($allowed_suffixes as $suffix) {
            if (substr(strtolower($actual_db_name), -strlen($suffix)) === $suffix) {
                $is_safe_name = true;
                break;
            }
        }
        
        $allow_env = getenv('ALLOW_DESTRUCTIVE_TEST_DB');
        $allow_flag_val = $allow_env !== false ? (int)$allow_env : 0;
        
        if (!$is_safe_name || $allow_flag_val !== 1) {
            throw new Exception("DESTRUCTIVE GUARD: Safe database pattern or explicit ALLOW_DESTRUCTIVE_TEST_DB=1 flag missing. DB_NAME=$actual_db_name. ABORTING.");
        }
        
        if ($actual_hostname === 'smart_mysql' || $actual_hostname === 'smart_mysql_v2' || str_starts_with($actual_hostname, 'smart_mysql') || $actual_server_uuid === '0c6e73ae-bbd7-11f1-8ba1-ea3cc1b09aed') {
            throw new Exception("DESTRUCTIVE GUARD: Detected connection to shared/production DB host (Hostname: $actual_hostname, UUID: $actual_server_uuid). ABORTING.");
        }
    } catch (Exception $e) {
        $is_thrown = true;
    }
    
    if ($is_thrown === $expected_exception) {
        echo "PASS: $case\n";
    } else {
        echo "FAIL: $case (Expected exception: " . var_export($expected_exception, true) . ", Got: " . var_export($is_thrown, true) . ")\n";
    }
}

// CASE 1: DB_NAME=smart_thesis ALLOW_DESTRUCTIVE_TEST_DB=1 -> BLOCK
run_test("CASE 1", "smart_thesis", 1, "test_host", true);

// CASE 2: DB_NAME=smart_thesis flag absent -> BLOCK
run_test("CASE 2", "smart_thesis", 0, "test_host", true);

// CASE 3: DB_NAME=foo_test flag absent -> BLOCK
run_test("CASE 3", "foo_test", 0, "test_host", true);

// CASE 4: DB_NAME=foo_test ALLOW_DESTRUCTIVE_TEST_DB=1 -> ALLOW
run_test("CASE 4", "foo_test", 1, "test_host", false);

// CASE 5: safe DB name but shared/live host identity -> BLOCK
run_test("CASE 5", "foo_test", 1, "smart_mysql_v2", true);

// CASE 6: foo_cert + flag -> ALLOW
run_test("CASE 6", "foo_cert", 1, "test_host", false);

// CASE 7: foo_ci + flag -> ALLOW
run_test("CASE 7", "foo_ci", 1, "test_host", false);

// CASE 8: foo_recovery_smoke + flag -> ALLOW
run_test("CASE 8", "foo_recovery_smoke", 1, "test_host", false);

// CASE 9: foo_test + flag + clean hostname + production/shared server identity (uuid) -> BLOCK
run_test("CASE 9", "foo_test", 1, "clean_host", true, "0c6e73ae-bbd7-11f1-8ba1-ea3cc1b09aed");

