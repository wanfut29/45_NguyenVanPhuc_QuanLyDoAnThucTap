<?php
declare(strict_types=1);

require __DIR__.'/../config/db.php';
require __DIR__.'/fixtures/ddss_fixture.php';

use SmartThesis\Modules\Ddss\Infrastructure\JsonScopeProvider;
use SmartThesis\Modules\Ddss\Domain\DdssException;

if (getenv('APP_ENV') !== 'test') { exit(78); }

$passed = 0;
$failed = 0;

function verifyCase(bool $ok, string $label): void {
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . PHP_EOL;
}

echo "=== REGRESSION: DDSS REGISTRY PERMISSIONS & ISOLATION ===" . PHP_EOL;

$webRoot = is_dir('/var/www/html') ? '/var/www/html' : realpath(__DIR__ . '/..');
$tmpDir = sys_get_temp_dir() . '/ddss_reg_test_' . bin2hex(random_bytes(4));
mkdir($tmpDir, 0700, true);

$validRegistry = json_encode([
    'version' => 1,
    'grants' => [
        [
            'actor_id' => 1,
            'faculty_id' => 1,
            'round_id' => 1,
            'registration_ids' => [1],
            'topic_ids' => [1],
            'lecturer_ids' => [201],
            'source_ref' => 'TEST_REF',
            'data_class' => 'VERIFIED_SYNTHETIC',
            'label' => 'Test Scope'
        ]
    ]
], JSON_PRETTY_PRINT);

try {
    // 1. Strict 0600 permissions outside webroot -> SUCCESS
    $file0600 = $tmpDir . '/registry_0600.json';
    file_put_contents($file0600, $validRegistry);
    chmod($file0600, 0600);
    $provider = new JsonScopeProvider($file0600, $webRoot);
    $contexts = $provider->availableContexts(1);
    verifyCase(count($contexts) === 1 && $contexts[0]['faculty_id'] === 1, 'Registry with 0600 permissions succeeds');

    // 2. World-readable 0644 permissions -> FAIL CLOSED with SCOPE_NOT_CONFIGURED
    $file0644 = $tmpDir . '/registry_0644.json';
    file_put_contents($file0644, $validRegistry);
    chmod($file0644, 0644);
    $providerWorldReadable = new JsonScopeProvider($file0644, $webRoot);
    $worldReadableRejected = false;
    try {
        $providerWorldReadable->availableContexts(1);
    } catch (DdssException $e) {
        $worldReadableRejected = ($e->getMessage() === 'SCOPE_NOT_CONFIGURED');
    }
    verifyCase($worldReadableRejected, 'World-readable 0644 registry strictly rejected (fail closed)');

    // 3. Symlink to registry -> FAIL CLOSED with SCOPE_NOT_CONFIGURED
    $symlink = $tmpDir . '/registry_symlink.json';
    symlink($file0600, $symlink);
    $providerSymlink = new JsonScopeProvider($symlink, $webRoot);
    $symlinkRejected = false;
    try {
        $providerSymlink->availableContexts(1);
    } catch (DdssException $e) {
        $symlinkRejected = ($e->getMessage() === 'SCOPE_NOT_CONFIGURED');
    }
    verifyCase($symlinkRejected, 'Symlinked registry file strictly rejected (fail closed)');

    // 4. Registry placed inside public webroot -> FAIL CLOSED with SCOPE_NOT_CONFIGURED
    $inWebRoot = $webRoot . '/test_registry_leak.json';
    file_put_contents($inWebRoot, $validRegistry);
    chmod($inWebRoot, 0600);
    $providerWebRoot = new JsonScopeProvider($inWebRoot, $webRoot);
    $webRootRejected = false;
    try {
        $providerWebRoot->availableContexts(1);
    } catch (DdssException $e) {
        $webRootRejected = ($e->getMessage() === 'SCOPE_NOT_CONFIGURED');
    } finally {
        if (file_exists($inWebRoot)) { unlink($inWebRoot); }
    }
    verifyCase($webRootRejected, 'Registry located inside public webroot strictly rejected (fail closed)');

} finally {
    // Teardown temp directory
    array_map('unlink', glob("$tmpDir/*.*"));
    @rmdir($tmpDir);
}

echo "DDSS REGISTRY SECURITY: $passed/" . ($passed + $failed) . " PASSED" . PHP_EOL;
exit($failed > 0 ? 1 : 0);
