<?php
declare(strict_types=1);
/**
 * Real MySQL/HTTP cleanup regression. Requires an isolated grading sandbox,
 * the pinned 05G harness in ST_CLEANUP_ORACLE_DIR (default /harness), and a
 * sandbox-only audit-denied principal file in ST_CLEANUP_DENY_CREDENTIALS.
 * No provider calls, production fixtures, mocks, or source changes.
 */
require_once __DIR__ . '/fixtures/unified_grading_test_fixture.php';
UnifiedGradingTestFixture::environmentGuard();
if (($argv[1] ?? '') === '--worker') {
    $x = json_decode(file_get_contents($argv[2]), true, 512, JSON_THROW_ON_ERROR);
    if ($x['url'] !== 'http://127.0.0.1:18059/api/submit_outline_ajax.php') {
        throw new RuntimeException('LOCAL_CLEANUP_ENDPOINT_REQUIRED');
    }
    $c = curl_init($x['url']);
    curl_setopt_array($c, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => $x['cookie'],
        CURLOPT_POST => true, CURLOPT_POSTFIELDS => $x['fields'] + [
            'outline_file' => new CURLFile($x['file'], 'application/pdf', 'cleanup.pdf'),
        ],
        CURLOPT_HTTPHEADER => ['X-Forwarded-For: 203.0.113.99', 'Forwarded: for=203.0.113.99'],
        CURLOPT_TIMEOUT => 20,
    ]);
    $body = curl_exec($c);
    echo json_encode(['http' => curl_getinfo($c, CURLINFO_HTTP_CODE), 'response' => json_decode((string)$body, true)]);
    curl_close($c);
    exit;
}
require_once __DIR__ . '/../config/db.php';
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
use SmartThesis\Modules\Submission\Infrastructure\SqlOutlineReceiptRepository;

$f = new UnifiedGradingTestFixture();
$db = DatabaseConnection::getInstance();
$h = getenv('ST_CLEANUP_ORACLE_DIR') ?: '/harness';
$denyPath = getenv('ST_CLEANUP_DENY_CREDENTIALS') ?: '/tmp/05f-audit-credentials.json';
if (!is_file($h . '/cleanup_prepare_05g.php') || !is_file($denyPath)) {
    throw new RuntimeException('PINNED_CLEANUP_FIXTURE_AND_ISOLATED_DENY_PRINCIPAL_REQUIRED');
}
$deny = json_decode(file_get_contents($denyPath), true, 512, JSON_THROW_ON_ERROR);
$results = [];
foreach (['persist', 'audit_denied'] as $mode) {
    $pipes = [];
    $prep = proc_open([PHP_BINARY, $h . '/cleanup_prepare_05g.php'],
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    fclose($pipes[0]);
    $prepOut = stream_get_contents($pipes[1]); fclose($pipes[1]);
    $prepErr = stream_get_contents($pipes[2]); fclose($pipes[2]);
    if (proc_close($prep) !== 0) throw new RuntimeException('CLEANUP_FIXTURE_FAILED: ' . $prepErr);
    $x = json_decode(file_get_contents('/tmp/05g-cleanup-fixture.json'), true, 512, JSON_THROW_ON_ERROR);
    $tag = 'cleanup05h_' . bin2hex(random_bytes(8));
    $log = '/tmp/' . $tag . '.log';
    $workerOut = '/tmp/' . $tag . '.out';
    $workerErr = '/tmp/' . $tag . '.err';
    $input = '/tmp/' . $tag . '.json';
    $x['url'] = 'http://127.0.0.1:18059/api/submit_outline_ajax.php';
    file_put_contents($input, json_encode($x, JSON_THROW_ON_ERROR)); chmod($input, 0600);
    $env = getenv();
    $env['PHP_CLI_SERVER_WORKERS'] = '1';
    if ($mode === 'audit_denied') {
        $env['DB_USER'] = $deny['user'];
        $env['DB_PASSWORD'] = $env['DB_PASS'] = $deny['password'];
    }
    $pipes = [];
    $server = proc_open([PHP_BINARY, '-S', '127.0.0.1:18059', '-t', dirname(__DIR__), $h . '/router.php'],
        [0 => ['pipe', 'r'], 1 => ['file', $log, 'w'], 2 => ['file', $log, 'a']], $pipes, null, $env);
    fclose($pipes[0]);
    $worker = null;
    $sentinel = getenv('STORAGE_LOCAL_PATH') . '/outlines/' . $tag . '_other_request.pdf';
    if (!is_dir(dirname($sentinel))) mkdir(dirname($sentinel), 0700, true);
    file_put_contents($sentinel, 'synthetic unrelated request file');
    $sentinelHash = hash_file('sha256', $sentinel);
    try {
        $ready = false;
        for ($i = 0; $i < 30; $i++) {
            usleep(100000);
            if (!proc_get_status($server)['running']) throw new RuntimeException('LOCAL_SERVER_START_FAILED');
            $s = @fsockopen('127.0.0.1', 18059, $errno, $errstr, 0.1);
            if ($s) { fclose($s); $ready = true; break; }
        }
        if (!$ready) throw new RuntimeException('LOCAL_SERVER_TIMEOUT');
        $db->beginTransaction();
        $db->fetchOne('SELECT id FROM registrations WHERE id=? FOR UPDATE', [$x['reg']]);
        $pipes = [];
        $worker = proc_open([PHP_BINARY, __FILE__, '--worker', $input],
            [0 => ['pipe', 'r'], 1 => ['file', $workerOut, 'w'], 2 => ['file', $workerErr, 'w']], $pipes);
        fclose($pipes[0]);
        $paths = []; $waits = [];
        for ($i = 0; $i < 80; $i++) {
            usleep(100000);
            $waits = $db->fetchAll("SELECT trx_mysql_thread_id FROM information_schema.innodb_trx WHERE trx_state='LOCK WAIT'");
            $paths = glob(getenv('STORAGE_LOCAL_PATH') . '/outlines/reg_' . $x['reg'] . '_*.pdf');
            if (count($paths) === 1 && count($waits) > 0) break;
        }
        if (count($paths) !== 1 || !$waits) throw new RuntimeException('ACTUAL_SQL_LOCK_AND_STAGING_REQUIRED');
        $path = $paths[0];
        $beforeHash = hash_file('sha256', $path);
        $retained = $path . '.05h-forensic-staged';
        if (!rename($path, $retained) || !mkdir($path, 0700)) throw new RuntimeException('OWNED_STORAGE_FAULT_FAILED');
        $db->commit();
        $workerExit = proc_close($worker); $worker = null;
        $response = json_decode(file_get_contents($workerOut), true, 512, JSON_THROW_ON_ERROR);
        $row = $db->fetchOne('SELECT * FROM registrations WHERE id=?', [$x['reg']]);
        $audits = $db->fetchAll("SELECT * FROM audit_logs WHERE entity_type='registrations' AND entity_id=? AND action='OUTLINE_CLEANUP_FAILED'", [$x['reg']]);
        $logs = file_get_contents($log);
        $scope = true;
        if ($mode === 'persist') {
            $a = $audits[0] ?? [];
            $payload = json_decode($a['new_value'] ?? '{}', true);
            $scope = count($audits) === 1
                && (int)$a['user_id'] === (int)$x['before']['student_id']
                && (int)$a['entity_id'] === (int)$x['reg']
                && $a['ip_address'] === '127.0.0.1'
                && $payload === ['unreferenced_pointer' => 'outlines/' . basename($path)]
                && !str_contains($logs, 'OUTLINE_CLEANUP_AUDIT_FAILED');
        } else {
            $scope = count($audits) === 0
                && str_contains($logs, 'OUTLINE_CLEANUP_AUDIT_FAILED')
                && str_contains($logs, '1142');
        }
        $checks = [
            'http_version_conflict' => $workerExit === 0 && $response['http'] === 409
                && ($response['response']['code'] ?? '') === 'VERSION_CONFLICT'
                && ($response['response']['success'] ?? null) === false,
            'row_pointer_unchanged' => $row === $x['before'],
            'sql_audit_actor_scope_address' => $scope,
            'no_hy093' => !str_contains($logs, 'HY093'),
            'cleanup_fallback_logged' => str_contains($logs, '[OUTLINE_CLEANUP_FAILED]'),
            'owned_forensic_bytes_preserved' => is_dir($path) && hash_file('sha256', $retained) === $beforeHash,
            'other_request_untouched' => hash_file('sha256', $sentinel) === $sentinelHash,
        ];
        $results[$mode] = ['checks' => $checks, 'response' => $response, 'audit_rows' => $audits,
            'row_before' => $x['before'], 'row_after' => $row, 'log' => $log,
            'retained' => $retained, 'retained_sha256' => $beforeHash, 'other_file' => $sentinel];
    } finally {
        if ($db->inTransaction()) $db->rollBack();
        if (is_resource($worker)) { proc_terminate($worker); proc_close($worker); }
        proc_terminate($server); proc_close($server);
    }
}
// IPv6 binding must use supplied server context, never the old literal address.
// The direct SQL insertion is rolled back and is not an HTTP success claim.
$repo = new SqlOutlineReceiptRepository($db);
$before = $db->fetchAll('SELECT * FROM audit_logs ORDER BY id');
$db->beginTransaction();
try {
    $repo->cleanupFailed((int)$x['reg'], (int)$x['before']['student_id'], 'synthetic/ipv6.pdf', '2001:db8::5');
    $a = $db->fetchOne('SELECT * FROM audit_logs ORDER BY id DESC LIMIT 1');
    $ipv6 = $a['ip_address'] === '2001:db8::5' && $a['action'] === 'OUTLINE_CLEANUP_FAILED';
} finally { $db->rollBack(); }
$results['ipv6_rollback'] = ['checks' => ['bound_address' => $ipv6,
    'audit_rollback_unchanged' => $before === $db->fetchAll('SELECT * FROM audit_logs ORDER BY id')]];
$total = $passed = 0;
foreach ($results as $r) foreach ($r['checks'] as $ok) { $total++; if ($ok) $passed++; }
echo json_encode(['status' => $passed === $total ? 'PASS' : 'FAIL', 'passed' => $passed,
    'total' => $total, 'evidence' => 'REAL_MYSQL_HTTP_SYNTHETIC', 'results' => $results], JSON_PRETTY_PRINT);
exit($passed === $total ? 0 : 1);
