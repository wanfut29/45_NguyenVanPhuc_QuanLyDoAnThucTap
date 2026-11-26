<?php
declare(strict_types=1);

/**
 * CLI tool for provisioning, RFC 8785 canonicalizing, ECDSA P-256 signing,
 * and validating DDSS scope registries outside the public webroot.
 *
 * Usage:
 *   php manage_registry.php --command=validate [--registry=/path/to/scope.json]
 *   php manage_registry.php --command=build --faculty=1 --round=1 --actors=2,3 --source-ref=REF --out=/path/scope.json [--data-class=VERIFIED_SYNTHETIC] [--existing=/path/scope.json] [--group-read]
 *   php manage_registry.php --command=sign --registry=/path/scope.json --key=/path/private.pem [--valid-days=30] [--group-read]
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI execution only.\n");
}

require_once dirname(__DIR__, 2) . '/bootstrap.php';

use SmartThesis\Modules\Ddss\Infrastructure\RegistryProvisioningTool;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

$opts = getopt('', [
    'command:',
    'registry::',
    'faculty::',
    'round::',
    'actors::',
    'source-ref::',
    'data-class::',
    'out::',
    'existing::',
    'key::',
    'valid-days::',
    'group-read',
]);

$command = is_string($opts['command'] ?? null) ? $opts['command'] : '';
$webRoot = dirname(__DIR__, 2);
$tool = new RegistryProvisioningTool();

try {
    if ($command === 'validate') {
        $reg = is_string($opts['registry'] ?? null) && $opts['registry'] !== ''
            ? $opts['registry']
            : (string)getenv('DDSS_REGISTRY_PATH');
        if ($reg === '') {
            fwrite(STDERR, "ERROR: --registry or DDSS_REGISTRY_PATH required.\n");
            exit(1);
        }
        $report = $tool->validate($reg, $webRoot);
        echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
        exit($report['runtime_valid'] ? 0 : 2);
    }

    if ($command === 'build') {
        $facultyId = (int)($opts['faculty'] ?? 0);
        $roundId = (int)($opts['round'] ?? 0);
        $actorRaw = is_string($opts['actors'] ?? null) ? $opts['actors'] : '';
        $actorIds = array_values(array_filter(array_map('intval', explode(',', $actorRaw)), static fn(int $v): bool => $v > 0));
        $sourceRef = is_string($opts['source-ref'] ?? null) ? $opts['source-ref'] : '';
        $dataClass = is_string($opts['data-class'] ?? null) && $opts['data-class'] !== '' ? $opts['data-class'] : 'VERIFIED_SYNTHETIC';
        $outPath = is_string($opts['out'] ?? null) ? $opts['out'] : '';
        $existingPath = is_string($opts['existing'] ?? null) ? $opts['existing'] : '';
        $groupRead = isset($opts['group-read']);

        if ($facultyId < 1 || $roundId < 1 || !$actorIds || $sourceRef === '' || $outPath === '') {
            fwrite(STDERR, "ERROR: --faculty, --round, --actors, --source-ref, and --out are required for build.\n");
            exit(1);
        }
        $existing = null;
        if ($existingPath !== '' && is_file($existingPath)) {
            $existing = json_decode((string)file_get_contents($existingPath), true, 32, JSON_THROW_ON_ERROR);
        }
        $pdo = DatabaseConnection::getInstance()->getPdo();
        $payload = $tool->buildFromDatabase($pdo, $facultyId, $roundId, $actorIds, $sourceRef, $dataClass, is_array($existing) ? $existing : null);
        $tool->writeCanonical($outPath, $webRoot, $payload, $groupRead);
        echo json_encode([
            'built' => true,
            'out' => realpath($outPath) ?: $outPath,
            'grants_total' => count($payload['grants']),
            'faculty_id' => $facultyId,
            'round_id' => $roundId,
            'actors' => $actorIds,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
        exit(0);
    }

    if ($command === 'sign') {
        $reg = is_string($opts['registry'] ?? null) ? $opts['registry'] : '';
        $key = is_string($opts['key'] ?? null) ? $opts['key'] : '';
        $validDays = isset($opts['valid-days']) ? (int)$opts['valid-days'] : 30;
        $groupRead = isset($opts['group-read']);
        if ($reg === '' || $key === '') {
            fwrite(STDERR, "ERROR: --registry and --key are required for sign.\n");
            exit(1);
        }
        $res = $tool->signCanonical($reg, $key, $webRoot, $validDays, $groupRead);
        echo json_encode($res, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
        exit(0);
    }

    fwrite(STDERR, "ERROR: Unknown or missing --command (expected validate|build|sign).\n");
    exit(1);
} catch (\Throwable $e) {
    fwrite(STDERR, json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE) . "\n");
    exit(2);
}
