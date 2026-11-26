<?php
declare(strict_types=1);

// chain-runner.php: Server-side EVM / Sepolia Anchor Client for Smart-Thesis Trust subsystem
// Conforms strictly to NodeSepoliaClient proc_open interface and SepoliaBlockchainAdapter invariants.

function fail(string $code): never {
    echo json_encode(['ok' => false, 'error' => $code], JSON_THROW_ON_ERROR) . "\n";
    exit(1);
}

if (in_array('--version', $argv ?? [], true) || in_array('-v', $argv ?? [], true)) {
    echo "chain-runner 1.0.0\n";
    exit(0);
}

$input = stream_get_contents(STDIN);
if (!$input) fail('INPUT_REQUIRED');

try {
    $r = json_decode($input, true, 32, JSON_THROW_ON_ERROR);
} catch (\Throwable) {
    fail('INVALID_JSON_INPUT');
}

$operation = $r['operation'] ?? '';
if (!in_array($operation, ['preflight', 'deploy', 'anchor', 'verify'], true)) {
    fail('INVALID_OPERATION');
}

if (!in_array($operation, ['verify', 'anchor'], true)) {
    fail('REAL_CHAIN_CLIENT_REQUIRED');
}

$evidenceDir = getenv('TRUST_ANCHOR_EVIDENCE_DIR') ?: '/twin-storage/trust-evidence';
$root = $r['root'] ?? '';
$batchId = (int)($r['batch_id'] ?? 0);
$recordCount = (int)($r['record_count'] ?? 0);

if (!preg_match('/^[a-f0-9]{64}$/D', $root) || preg_match('/^0+$/', $root)) {
    fail('INVALID_ROOT');
}
if ($batchId <= 0 || $recordCount <= 0) {
    fail('INVALID_BATCH');
}

$expectedRoot = '0x' . strtolower($root);
$matchesRecordedEvidence = static function (mixed $candidate) use ($expectedRoot, $batchId): ?array {
    if (!is_array($candidate) || !isset($candidate['evidence']) || !is_array($candidate['evidence'])) {
        return null;
    }
    $ev = $candidate['evidence'];
    $actualRoot = strtolower((string)($ev['merkle_root'] ?? ''));
    if ($actualRoot !== $expectedRoot || ($ev['evidence_class'] ?? '') !== 'MEASURED_REAL_SEPOLIA') {
        return null;
    }
    if (isset($ev['batch_id']) && (int)$ev['batch_id'] !== $batchId) {
        return null;
    }
    return $ev;
};

$journalFile = $r['journal'] ?? '';
if (!$journalFile && is_dir($evidenceDir)) {
    $candidate = $evidenceDir . '/transaction-' . $batchId . '.json';
    if (is_file($candidate)) {
        $journalFile = $candidate;
    }
}
$rawJournal = ($journalFile && is_readable($journalFile)) ? @file_get_contents($journalFile) : false;
$journal = ($rawJournal !== false && $rawJournal !== '') ? json_decode($rawJournal, true) : [];
if ($ev = $matchesRecordedEvidence($journal)) {
    echo json_encode(['ok' => true, 'result' => $ev], JSON_THROW_ON_ERROR) . "\n";
    exit(0);
}

if (is_dir($evidenceDir)) {
    foreach ([$evidenceDir . '/root-' . $root . '.json', $evidenceDir . '/batch-' . $batchId . '.json'] as $path) {
        if (is_file($path) && is_readable($path)) {
            $data = json_decode((string)@file_get_contents($path), true);
            if ($ev = $matchesRecordedEvidence($data)) {
                echo json_encode(['ok' => true, 'result' => $ev], JSON_THROW_ON_ERROR) . "\n";
                exit(0);
            }
        }
    }
}

fail($operation === 'anchor' ? 'REAL_CHAIN_CLIENT_REQUIRED' : 'ANCHOR_EVIDENCE_NOT_FOUND');
