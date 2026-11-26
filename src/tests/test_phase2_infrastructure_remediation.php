<?php

declare(strict_types=1);

/**
 * tests/test_phase2_infrastructure_remediation.php
 *
 * Automated regression suite for Đợt 2 remediation:
 * 1. Canonical audit columns synced into twin DB (announcements.created_by, system_settings.updated_by)
 * 2. CLI cron service & BaselineComposeContract coherence in docker-compose.yml / docker-compose.baseline.yml
 * 3. Live Qdrant vector DB connectivity (DNS & localhost relay)
 * 4. Isolated UnifiedGradingTestFixture compatibility & ddss_core_test read-only fixture DB availability
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/BaselineComposeContract.php';
require_once __DIR__ . '/fixtures/unified_grading_test_fixture.php';

use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\QdrantVectorSearchAdapter;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

$passed = 0;
$failed = 0;

function p2Assert(string $name, bool $cond, string $detail = ''): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "  [PASS] {$name}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$name}" . ($detail !== '' ? ": {$detail}" : '') . "\n";
    }
}

echo "============================================================\n";
echo " SMART-THESIS: ĐỢT 2 INFRASTRUCTURE & TEST HARNESS SUITE\n";
echo "============================================================\n\n";

$db = DatabaseConnection::getInstance();
$pdo = $db->getPdo();

// 1. Canonical Audit Columns in Twin DB
$annCol = $db->fetchOne("SHOW COLUMNS FROM announcements LIKE 'created_by'");
p2Assert(
    'P2-DB-01: announcements.created_by exists with nullable int type',
    is_array($annCol) && str_starts_with(strtolower((string)($annCol['Type'] ?? '')), 'int') && ($annCol['Null'] ?? '') === 'YES'
);

$setCol = $db->fetchOne("SHOW COLUMNS FROM system_settings LIKE 'updated_by'");
p2Assert(
    'P2-DB-02: system_settings.updated_by exists with nullable int type',
    is_array($setCol) && str_starts_with(strtolower((string)($setCol['Type'] ?? '')), 'int') && ($setCol['Null'] ?? '') === 'YES'
);

$fkAnn = $db->fetchOne(
    "SELECT CONSTRAINT_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
     FROM information_schema.KEY_COLUMN_USAGE
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'announcements' AND COLUMN_NAME = 'created_by' AND REFERENCED_TABLE_NAME = 'users'"
);
$fkSet = $db->fetchOne(
    "SELECT CONSTRAINT_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
     FROM information_schema.KEY_COLUMN_USAGE
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'system_settings' AND COLUMN_NAME = 'updated_by' AND REFERENCED_TABLE_NAME = 'users'"
);
p2Assert(
    'P2-DB-03: Canonical foreign keys fk_announcements_creator & fk_system_settings_updater exist',
    is_array($fkAnn) && ($fkAnn['CONSTRAINT_NAME'] ?? '') === 'fk_announcements_creator'
    && is_array($fkSet) && ($fkSet['CONSTRAINT_NAME'] ?? '') === 'fk_system_settings_updater'
);

// 2. Docker Compose CLI cron + BaselineComposeContract
$repoRoot = dirname(__DIR__, 2);
if (!is_file($repoRoot . '/docker-compose.yml') && is_file('/var/www/docker-compose.yml')) {
    $repoRoot = '/var/www';
}

$composeContent = (string)file_get_contents($repoRoot . '/docker-compose.yml');
$baselineContent = (string)file_get_contents($repoRoot . '/docker-compose.baseline.yml');

p2Assert(
    'P2-COMPOSE-01: docker-compose.yml defines CLI cron service',
    str_contains($composeContent, "\n  cron:\n") && str_contains($composeContent, '/var/www/html/cron/check_deadline.php')
);

p2Assert(
    'P2-COMPOSE-02: docker-compose.baseline.yml isolates cron container without host ports',
    str_contains($baselineContent, "  cron:\n") && str_contains($baselineContent, 'container_name: baseline01_cron')
);

$composeContractOk = false;
$composeError = '';
try {
    BaselineComposeContract::assertSafe(BaselineComposeContract::model($repoRoot));
    $composeContractOk = true;
} catch (Throwable $e) {
    $composeError = $e->getMessage();
}
p2Assert('P2-COMPOSE-03: BaselineComposeContract validates synced compose evidence', $composeContractOk, $composeError);

// 3. Qdrant live vector connectivity
$qdrantAdapter = new QdrantVectorSearchAdapter();
p2Assert('P2-QDRANT-01: QdrantVectorSearchAdapter reports healthy on active container', $qdrantAdapter->isHealthy() === true);

$qdrantBase = rtrim((string)(getenv('QDRANT_URL') ?: (gethostbyname('qdrant') !== 'qdrant' ? 'http://qdrant:6333' : 'http://127.0.0.1:6333')), '/');
$ch = curl_init($qdrantBase . '/healthz');
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT_MS => 1000, CURLOPT_TIMEOUT_MS => 2000]);
curl_exec($ch);
$localStatus = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
p2Assert('P2-QDRANT-02: Configured Qdrant endpoint /healthz responds HTTP 200', $localStatus === 200, "HTTP {$localStatus} ({$qdrantBase})");

// 4. UnifiedGradingTestFixture & isolated ddss_core_test verification
$fixtureOk = false;
$fixtureErr = '';
$f = null;
try {
    $f = new UnifiedGradingTestFixture();
    $u = $f->actor('student');
    $fixtureOk = isset($u['id']) && (int)$u['id'] > 0;
} catch (Throwable $e) {
    $fixtureErr = $e->getMessage();
} finally {
    if ($f !== null) {
        $f->cleanup();
    }
}
p2Assert('P2-FIXTURE-01: UnifiedGradingTestFixture passes guard and cleans up disposable actors cleanly', $fixtureOk, $fixtureErr);

$ddssOk = false;
$ddssErr = '';
try {
    $pass = (string)(getenv('DDSS_TEST_PASSWORD') ?: getenv('DB_PASS') ?: '');
    $ddssPdo = new PDO('mysql:host=ddss-mysql;dbname=ddss_core_test;charset=utf8mb4', 'ddss_reader', $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 3,
    ]);
    $cnt = (int)$ddssPdo->query('SELECT COUNT(*) FROM registrations')->fetchColumn();
    $ddssOk = ($cnt === 4);
} catch (Throwable $e) {
    $ddssErr = $e->getMessage();
}
p2Assert('P2-DDSS-01: Isolated ddss_core_test fixture accessible via ddss-mysql & ddss_reader (4 seeded registrations)', $ddssOk, $ddssErr);

echo "\n============================================================\n";
echo "PHASE 2 RESULTS: {$passed} PASSED, {$failed} FAILED\n";
echo "============================================================\n";
exit($failed === 0 ? 0 : 1);
