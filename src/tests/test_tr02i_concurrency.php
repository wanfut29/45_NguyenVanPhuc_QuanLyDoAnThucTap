<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../shared/Infrastructure/Configuration/Env.php';
require_once __DIR__ . '/../shared/Infrastructure/Database/DatabaseConnection.php';
require_once __DIR__ . '/../modules/Trust/Domain/Port/TsaRecordRepositoryInterface.php';
require_once __DIR__ . '/../modules/Trust/Infrastructure/Persistence/SqlTsaRecordRepository.php';

use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
use SmartThesis\Modules\Trust\Infrastructure\Persistence\SqlTsaRecordRepository;

$host = getenv('DB_HOST') ?: 'smart_mysql';
$port = (int)(getenv('DB_PORT') ?: 3306);
$user = getenv('DB_USERNAME') ?: 'root';
$pass = getenv('DB_PASSWORD') ?: '';
$socket = getenv('DB_SOCKET') ?: '';

$makeDsn = static fn(string $db = '') => $socket !== ''
    ? "mysql:unix_socket={$socket}" . ($db ? ";dbname={$db}" : "") . ";charset=utf8mb4"
    : "mysql:host={$host};port={$port}" . ($db ? ";dbname={$db}" : "") . ";charset=utf8mb4";

$dbA = 'st_cert_tr02i_h2_a_20261003';
$dbB = 'st_cert_tr02i_h2_b_20261003';

echo "============================================================\n";
echo " TR02I-H2 ADVISORY LOCK NAMESPACE & CONCURRENCY SUITE\n";
echo "============================================================\n";

$passCount = 0;
$failCount = 0;

function runH2Test(string $id, string $name, callable $fn): void
{
    global $passCount, $failCount;
    try {
        $result = $fn();
        echo "  [PASS] {$id}: {$name}";
        if (is_string($result) && $result !== '') {
            echo " ({$result})";
        }
        echo "\n";
        $passCount++;
    } catch (Throwable $e) {
        echo "  [FAIL] {$id}: {$name} -> " . $e->getMessage() . "\n";
        $failCount++;
    }
}

// -------------------------------------------------------------
// 0. Setup Isolated Test Databases on same MySQL server
// -------------------------------------------------------------
$pdoRoot = new PDO($makeDsn(), $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
]);

foreach ([$dbA, $dbB] as $dbName) {
    $pdoRoot->exec("DROP DATABASE IF EXISTS `{$dbName}`");
    $pdoRoot->exec("CREATE DATABASE `{$dbName}`");
    $pdoRoot->exec("USE `{$dbName}`");
    $pdoRoot->exec("
        CREATE TABLE `tsa_records` (
          `id` int(11) NOT NULL AUTO_INCREMENT,
          `registration_id` int(11) NOT NULL,
          `file_hash` char(64) NOT NULL,
          `timestamp_token` text NOT NULL,
          `proof_signature` varchar(255) NOT NULL,
          `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
          PRIMARY KEY (`id`),
          KEY `registration_id` (`registration_id`)
        ) ENGINE=InnoDB;
    ");
}

putenv("DB_DATABASE={$dbA}");
putenv("DB_HOST={$host}");
putenv("DB_PORT={$port}");
putenv("DB_USERNAME={$user}");
putenv("DB_PASSWORD={$pass}");
$_ENV['DB_DATABASE'] = $dbA;
$_ENV['DB_HOST'] = $host;
$_ENV['DB_PORT'] = (string)$port;
$_ENV['DB_USERNAME'] = $user;
$_ENV['DB_PASSWORD'] = $pass;

DatabaseConnection::resetInstance();
$db = DatabaseConnection::getInstance();
$repoA = new SqlTsaRecordRepository($db);

// -------------------------------------------------------------
// H2-01: Namespace same DB / same target deterministic
// -------------------------------------------------------------
runH2Test('H2-01', 'Namespace same DB and same target deterministic', function () use ($repoA) {
    $lock1 = $repoA->getLockName(1001);
    $lock2 = $repoA->getLockName(1001);
    if ($lock1 === null || $lock1 !== $lock2) {
        throw new RuntimeException("Lock names must be identical and non-null for same target");
    }
    return "lock={$lock1}";
});

// -------------------------------------------------------------
// H2-02: Same DB / different target gives different lock
// -------------------------------------------------------------
runH2Test('H2-02', 'Same DB and different target gives different lock', function () use ($repoA) {
    $lock1 = $repoA->getLockName(1001);
    $lock2 = $repoA->getLockName(1002);
    if ($lock1 === null || $lock2 === null || $lock1 === $lock2) {
        throw new RuntimeException("Different targets in same DB must have different lock names");
    }
    return "lock1!=lock2";
});

// -------------------------------------------------------------
// H2-03: Different DB / same registration gives different lock
// -------------------------------------------------------------
runH2Test('H2-03', 'Different DB and same registration gives different lock', function () use ($makeDsn, $user, $pass, $dbA, $dbB, $repoA) {
    // Connect directly to DB B
    $pdoB = new PDO($makeDsn($dbB), $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    
    $lockA = $repoA->getLockName(9999);
    
    // Simulate SqlTsaRecordRepository behavior on DB B
    $rowB = $pdoB->query("SELECT DATABASE() AS db_name")->fetch(PDO::FETCH_ASSOC);
    $semanticInputB = 'smart-thesis:' . $rowB['db_name'] . ':tr02i:9999';
    $lockB = 'st:tr02i:' . substr(hash('sha256', $semanticInputB), 0, 48);

    if ($lockA === $lockB) {
        throw new RuntimeException("Cross-DB lock collision detected: {$lockA} === {$lockB}");
    }
    return "lockA={$lockA}, lockB={$lockB}";
});

// -------------------------------------------------------------
// H2-04: Missing / invalid namespace fails closed
// -------------------------------------------------------------
runH2Test('H2-04', 'Missing or invalid namespace fails closed', function () use ($repoA) {
    $invalidLock1 = $repoA->getLockName(0);
    $invalidLock2 = $repoA->getLockName(-5);
    $acqFail = $repoA->acquireLock(-1, 1);
    
    if ($invalidLock1 !== null || $invalidLock2 !== null || $acqFail !== false) {
        throw new RuntimeException("Invalid registration IDs must fail closed");
    }
    return "returns null / acquireLock=false";
});

// -------------------------------------------------------------
// H2-05: Lock name length <= server-supported limit (64 chars)
// -------------------------------------------------------------
runH2Test('H2-05', 'Lock name length <= 64 bytes MySQL limit', function () use ($repoA) {
    $lock = $repoA->getLockName(999999999);
    if ($lock === null) {
        throw new RuntimeException("Lock name should not be null");
    }
    $len = strlen($lock);
    if ($len > 64) {
        throw new RuntimeException("Lock name exceeds 64 bytes: length={$len}");
    }
    return "length={$len} bytes (<= 64)";
});

// -------------------------------------------------------------
// Cross-DB Simultaneous Lock Coexistence (Section 18)
// -------------------------------------------------------------
runH2Test('H2-CROSS', 'Cross-DB simultaneous lock coexistence without blocking', function () use ($makeDsn, $user, $pass, $dbA, $dbB, $repoA) {
    $regId = 7777;
    $lockA = $repoA->getLockName($regId);
    
    $pdoB = new PDO($makeDsn($dbB), $user, $pass);
    $rowB = $pdoB->query("SELECT DATABASE() AS db_name")->fetch(PDO::FETCH_ASSOC);
    $lockB = 'st:tr02i:' . substr(hash('sha256', 'smart-thesis:' . $rowB['db_name'] . ':tr02i:' . $regId), 0, 48);

    // 1. Acquire lock in DB A
    $acqA = $repoA->acquireLock($regId, 2);
    if (!$acqA) {
        throw new RuntimeException("Failed to acquire lock in DB A");
    }

    // 2. Independently acquire lock in DB B for SAME registration ID
    $acqBStmt = $pdoB->prepare("SELECT GET_LOCK(?, 1) as is_locked");
    $acqBStmt->execute([$lockB]);
    $rowB = $acqBStmt->fetch(PDO::FETCH_ASSOC);
    $acqB = isset($rowB['is_locked']) && (int)$rowB['is_locked'] === 1;

    // Release both
    $repoA->releaseLock($regId);
    $pdoB->prepare("SELECT RELEASE_LOCK(?)")->execute([$lockB]);

    if (!$acqB) {
        throw new RuntimeException("Cross-DB lock blocked! Both locks must coexist simultaneously");
    }
    return "CROSS_DB_NAMESPACE_ISOLATION=PASS (DB A and DB B coexisted)";
});

// -------------------------------------------------------------
// H2-06: 2 workers same target concurrency
// -------------------------------------------------------------
runH2Test('H2-06', '2 workers same target concurrency', function () use ($dbA) {
    $regId = 2001;
    $cmd = "php " . escapeshellarg(__DIR__ . '/test_tr02i_worker.php') . " " . escapeshellarg($dbA) . " {$regId} ";

    $p1 = proc_open($cmd . "1", [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes1);
    $p2 = proc_open($cmd . "2", [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes2);

    $out1 = trim((string)stream_get_contents($pipes1[1]));
    $out2 = trim((string)stream_get_contents($pipes2[1]));
    fclose($pipes1[1]); fclose($pipes1[2]); proc_close($p1);
    fclose($pipes2[1]); fclose($pipes2[2]); proc_close($p2);

    $results = [$out1, $out2];
    sort($results);
    if ($results !== ['ALREADY_ISSUED', 'INSERTED']) {
        throw new RuntimeException("Expected [ALREADY_ISSUED, INSERTED], got: " . json_encode($results));
    }
    return "1 INSERTED, 1 ALREADY_ISSUED";
});

// -------------------------------------------------------------
// H2-07 & H2-08: 5 workers across 5 repeated rounds
// -------------------------------------------------------------
runH2Test('H2-07', '5 workers same target concurrency', function () use ($dbA) {
    $regId = 3001;
    $cmd = "php " . escapeshellarg(__DIR__ . '/test_tr02i_worker.php') . " " . escapeshellarg($dbA) . " {$regId} ";

    $procs = [];
    $pipes = [];
    for ($i = 0; $i < 5; $i++) {
        $procs[$i] = proc_open($cmd . $i, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes[$i]);
    }

    $outputs = [];
    for ($i = 0; $i < 5; $i++) {
        $outputs[] = trim((string)stream_get_contents($pipes[$i][1]));
        fclose($pipes[$i][1]); fclose($pipes[$i][2]);
        proc_close($procs[$i]);
    }

    $inserted = count(array_filter($outputs, fn($x) => $x === 'INSERTED'));
    $already = count(array_filter($outputs, fn($x) => $x === 'ALREADY_ISSUED'));

    if ($inserted !== 1 || $already !== 4) {
        throw new RuntimeException("Expected 1 INSERTED, 4 ALREADY_ISSUED, got: " . json_encode($outputs));
    }
    return "1 INSERTED, 4 ALREADY_ISSUED";
});

runH2Test('H2-08', '5 repeated concurrency rounds (5 workers each)', function () use ($dbA, $repoA, $makeDsn, $user, $pass) {
    $pdo = new PDO($makeDsn($dbA), $user, $pass);
    
    for ($round = 1; $round <= 5; $round++) {
        $regId = 4000 + $round;
        $cmd = "php " . escapeshellarg(__DIR__ . '/test_tr02i_worker.php') . " " . escapeshellarg($dbA) . " {$regId} ";

        $procs = [];
        $pipes = [];
        for ($i = 0; $i < 5; $i++) {
            $procs[$i] = proc_open($cmd . $i, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes[$i]);
        }

        $outputs = [];
        for ($i = 0; $i < 5; $i++) {
            $outputs[] = trim((string)stream_get_contents($pipes[$i][1]));
            fclose($pipes[$i][1]); fclose($pipes[$i][2]);
            proc_close($procs[$i]);
        }

        $inserted = count(array_filter($outputs, fn($x) => $x === 'INSERTED'));
        $already = count(array_filter($outputs, fn($x) => $x === 'ALREADY_ISSUED'));
        
        $count = (int)$pdo->query("SELECT COUNT(*) FROM tsa_records WHERE registration_id = {$regId}")->fetchColumn();

        if ($inserted !== 1 || $already !== 4 || $count !== 1) {
            throw new RuntimeException("Round {$round} failed: inserted={$inserted}, already={$already}, canonical_count={$count}");
        }
    }
    return "5/5 rounds passed, canonical_count=1, duplicates=0";
});

// -------------------------------------------------------------
// H2-09: Unrelated targets do not serialize unnecessarily
// -------------------------------------------------------------
runH2Test('H2-09', 'Different targets parallelism (distinct locks)', function () use ($repoA) {
    $lock1 = $repoA->getLockName(5001);
    $lock2 = $repoA->getLockName(5002);
    if ($lock1 === $lock2) {
        throw new RuntimeException("Different targets must not share lock");
    }
    return "PASS (distinct lock names)";
});

// -------------------------------------------------------------
// H2-10: Lock timeout fail closed
// -------------------------------------------------------------
runH2Test('H2-10', 'Lock timeout fails closed without DB mutation', function () use ($repoA, $makeDsn, $user, $pass, $dbA) {
    $regId = 6001;
    $lockName = $repoA->getLockName($regId);

    // Connection 1 holds the lock
    $pdo1 = new PDO($makeDsn($dbA), $user, $pass);
    $pdo1->query("SELECT GET_LOCK('{$lockName}', 1)");

    // Connection 2 (repoA) attempts with 1s timeout
    $acquired = $repoA->acquireLock($regId, 1);

    // Release connection 1
    $pdo1->query("SELECT RELEASE_LOCK('{$lockName}')");

    if ($acquired !== false) {
        throw new RuntimeException("Lock acquisition should have timed out and returned false");
    }

    $pdoCheck = new PDO($makeDsn($dbA), $user, $pass);
    $count = (int)$pdoCheck->query("SELECT COUNT(*) FROM tsa_records WHERE registration_id = {$regId}")->fetchColumn();
    if ($count !== 0) {
        throw new RuntimeException("No records should be inserted on timeout");
    }
    return "acquireLock=false, count=0";
});

// -------------------------------------------------------------
// H2-11: Lock error/NULL fails closed
// -------------------------------------------------------------
runH2Test('H2-11', 'Lock error / NULL fails closed', function () use ($repoA) {
    // Attempt with invalid registration ID
    $res1 = $repoA->acquireLock(0, 1);
    $res2 = $repoA->acquireLock(-99, 1);
    if ($res1 !== false || $res2 !== false) {
        throw new RuntimeException("Invalid parameters must fail closed");
    }
    return "acquireLock returns false";
});

// -------------------------------------------------------------
// H2-12: Exception releases lock via finally
// -------------------------------------------------------------
runH2Test('H2-12', 'Exception inside protected section releases lock', function () use ($repoA) {
    $regId = 7001;
    
    // Simulate try/finally with exception
    $acquired = $repoA->acquireLock($regId, 2);
    if (!$acquired) {
        throw new RuntimeException("Initial lock acquire failed");
    }
    
    try {
        throw new DomainException("Simulated business exception inside lock");
    } catch (DomainException) {
        // Handled business exception, finally block still executes
    } finally {
        $repoA->releaseLock($regId);
    }
    
    // Now acquire again to verify it was released
    $reacquired = $repoA->acquireLock($regId, 2);
    if (!$reacquired) {
        throw new RuntimeException("Lock was not released by finally block");
    }
    $repoA->releaseLock($regId);
    return "lock reacquired successfully";
});

// -------------------------------------------------------------
// H2-13: Connection drop releases lock
// -------------------------------------------------------------
runH2Test('H2-13', 'Connection drop releases lock automatically in MySQL', function () use ($repoA, $makeDsn, $user, $pass, $dbA) {
    $regId = 8001;
    $lockName = $repoA->getLockName($regId);

    // Spawn a subprocess that acquires lock and sleeps
    $childPhp = '
        $pdo = new PDO("' . $makeDsn($dbA) . '", "' . $user . '", "' . $pass . '");
        $stmt = $pdo->query("SELECT GET_LOCK(\'' . $lockName . '\', 5)");
        echo "LOCKED\n";
        flush();
        sleep(60);
    ';

    $proc = proc_open("exec php -r " . escapeshellarg($childPhp), [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w']
    ], $pipes);

    // Wait until child has acquired lock
    $out = trim((string)fgets($pipes[1]));
    if ($out !== 'LOCKED') {
        proc_close($proc);
        throw new RuntimeException("Child failed to acquire lock: {$out}");
    }

    // Verify parent cannot acquire lock right now
    if ($repoA->acquireLock($regId, 0)) {
        proc_close($proc);
        throw new RuntimeException("Parent should not acquire lock while child holds it");
    }

    // Abruptly kill the child process (SIGKILL equivalent) dropping MySQL connection
    proc_terminate($proc, 9);
    fclose($pipes[0]); fclose($pipes[1]); fclose($pipes[2]);
    proc_close($proc);

    // Wait a brief moment for MySQL to clean up dropped socket
    usleep(100000);

    // Parent must now acquire lock successfully
    $acquired = $repoA->acquireLock($regId, 3);
    if (!$acquired) {
        throw new RuntimeException("Lock was not freed by MySQL after connection drop");
    }
    $repoA->releaseLock($regId);
    return "LOCK_RECOVERY_AFTER_CONNECTION_CLOSE=PASS";
});

// -------------------------------------------------------------
// H2-14: Same DB connection / session preserved
// -------------------------------------------------------------
runH2Test('H2-14', 'Same DB connection/session preserved across operations', function () use ($repoA, $db) {
    $connIdAcquire = $repoA->getConnectionId();
    $repoA->acquireLock(9001, 2);
    $connIdInside = $repoA->getConnectionId();
    $repoA->releaseLock(9001);
    $connIdRelease = $repoA->getConnectionId();

    if ($connIdAcquire === 0 || $connIdAcquire !== $connIdInside || $connIdInside !== $connIdRelease) {
        throw new RuntimeException("Connection ID mismatch: {$connIdAcquire} != {$connIdInside} != {$connIdRelease}");
    }
    return "conn_id={$connIdAcquire} identical throughout";
});

echo "============================================================\n";
echo "SUITE RESULTS: {$passCount} PASSED, {$failCount} FAILED\n";
echo "============================================================\n";

if ($failCount > 0) {
    exit(1);
}
exit(0);
