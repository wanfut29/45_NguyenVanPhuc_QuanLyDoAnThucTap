<?php
/**
 * test_d11_db_bootstrap_exit.php — D11 DB Bootstrap Exit Code & TCP Semantics Test Suite
 *
 * Verifies:
 * 1. CLI DB connection failure outputs to STDERR and terminates with exit code 1 (non-zero).
 * 2. DatabaseConnection preserves TCP host/port semantics when DB_SOCKET is empty/unset.
 * 3. RunnerIntegrity rejects exit 0 with fatal errors / uncaught exceptions.
 */

declare(strict_types=1);

require_once __DIR__ . '/RunnerIntegrity.php';

$passed = 0;
$failed = 0;

function d11Assert(bool $condition, string $message): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "  [PASS] {$message}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$message}\n";
    }
}

echo "============================================================\n";
echo " SMART-THESIS: D11 DB BOOTSTRAP & RUNNER INTEGRITY SUITE\n";
echo "============================================================\n\n";

// 1. Test RunnerIntegrity fatal error detection on exit 0
$statusClean = runnerStatus('MANDATORY', 0, "All 47 tests passed.\n");
d11Assert($statusClean === 'PASSED', "D11-01: Clean output with exit 0 is marked PASSED");

$statusFatal = runnerStatus('MANDATORY', 0, "PHP Fatal error: Uncaught RuntimeException: DB connection failed in /app/db.php on line 45");
d11Assert($statusFatal === 'FAILED', "D11-02: Fatal error with exit 0 is detected and marked FAILED");

$statusSqlError = runnerStatus('MANDATORY', 0, "SQLSTATE[HY000] [2002] Connection refused");
d11Assert($statusSqlError === 'FAILED', "D11-03: SQLSTATE connection error with exit 0 is marked FAILED");

// 2. Test CLI DB failure exit code via sub-process
$cmd = escapeshellarg(PHP_BINARY) . " -r " . escapeshellarg("
    \$_ENV['DB_SOCKET'] = '';
    putenv('DB_SOCKET=');
    \$_ENV['DB_HOST'] = '127.0.0.1';
    \$_ENV['DB_PORT'] = '1';
    \$_ENV['APP_DEBUG'] = 'true';
    require '" . __DIR__ . "/../config/db.php';
");

$descriptors = [
    0 => ['pipe', 'r'],
    1 => ['pipe', 'w'],
    2 => ['pipe', 'w'],
];

$proc = proc_open($cmd, $descriptors, $pipes);
$stdout = stream_get_contents($pipes[1]);
$stderr = stream_get_contents($pipes[2]);
fclose($pipes[0]);
fclose($pipes[1]);
fclose($pipes[2]);
$exitCode = proc_close($proc);

d11Assert($exitCode === 1, "D11-04: Subprocess db.php with unreachable DB exits with code 1 (got {$exitCode})");
d11Assert(str_contains($stderr, 'Database connection failed'), "D11-05: Subprocess outputs error to STDERR (captured in stderr stream)");

// 3. Test TCP host/port semantics: when DB_SOCKET is empty, DSN uses TCP host/port
d11Assert(str_contains($stderr, 'Connection refused') || str_contains($stderr, '127.0.0.1'), "D11-06: TCP connection failure observed (preserves TCP semantics, not socket error)");

// 4. Test explicit DB_SOCKET configuration is honored
$cmdSocket = escapeshellarg(PHP_BINARY) . " -r " . escapeshellarg("
    \$_ENV['DB_SOCKET'] = '/tmp/nonexistent-st-socket.sock';
    putenv('DB_SOCKET=/tmp/nonexistent-st-socket.sock');
    \$_ENV['DB_HOST'] = '127.0.0.1';
    \$_ENV['DB_PORT'] = '1';
    require '" . __DIR__ . "/../config/db.php';
");

$procSocket = proc_open($cmdSocket, $descriptors, $pipesSocket);
$stderrSocket = stream_get_contents($pipesSocket[2]);
fclose($pipesSocket[0]);
fclose($pipesSocket[1]);
fclose($pipesSocket[2]);
$exitCodeSocket = proc_close($procSocket);

d11Assert($exitCodeSocket === 1, "D11-07: Explicit DB_SOCKET with unreachable socket exits with code 1");
d11Assert(str_contains($stderrSocket, 'No such file or directory'), "D11-08: Explicit DB_SOCKET attempts socket connection as requested by operator");

echo "\n============================================================\n";
echo "D11 RESULTS: {$passed} PASSED, {$failed} FAILED\n";
echo "============================================================\n";

exit($failed === 0 ? 0 : 1);
