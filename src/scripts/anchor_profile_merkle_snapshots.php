<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require_once dirname(__DIR__) . '/bootstrap.php';

use SmartThesis\Modules\Profile\Application\ProfileMerkleSnapshotService;
use SmartThesis\Modules\Profile\Presentation\ProfileBridge;
use SmartThesis\Modules\Trust\Application\VerifyAcademicProof;
use SmartThesis\Modules\Trust\Domain\Model\MerkleProof;
use SmartThesis\Modules\Trust\Infrastructure\Blockchain\NodeSepoliaClient;
use SmartThesis\Modules\Trust\Infrastructure\Blockchain\SepoliaBlockchainAdapter;
use SmartThesis\Modules\Trust\Infrastructure\Persistence\FileAnchorEvidenceRepository;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

/**
 * CLI 3-phase worker for Profile Merkle Snapshot v1 + Live Ethereum Sepolia Anchoring.
 *
 * Modes:
 *   --prepare --students=CNTT2210001,KTPM2210001 --batch-id=108 [--evidence-dir=...]
 *   --anchor-local --batch-id=108 --root=<64hex> --record-count=2 [--evidence-dir=...]
 *   --finalize --batch-id=108 [--evidence-dir=...]
 */
try {
    $options = getopt('', [
        'prepare',
        'anchor-local',
        'finalize',
        'students:',
        'batch-id:',
        'root:',
        'record-count:',
        'evidence-dir:',
    ]);

    $modes = array_filter([
        'prepare' => array_key_exists('prepare', $options),
        'anchor-local' => array_key_exists('anchor-local', $options),
        'finalize' => array_key_exists('finalize', $options),
    ]);
    if (count($modes) !== 1) {
        throw new InvalidArgumentException('EXACTLY_ONE_MODE_REQUIRED');
    }

    $mode = array_key_first($modes);
    $batchId = filter_var($options['batch-id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($batchId === false) {
        throw new InvalidArgumentException('BATCH_ID_REQUIRED');
    }

    $evidenceDir = rtrim((string)($options['evidence-dir'] ?? (getenv('TRUST_ANCHOR_EVIDENCE_DIR') ?: '')), '/');
    if ($evidenceDir === '') {
        throw new RuntimeException('TRUST_ANCHOR_EVIDENCE_DIR_REQUIRED');
    }

    if ($mode === 'prepare') {
        $rawStudents = trim((string)($options['students'] ?? ''));
        if ($rawStudents === '') {
            throw new InvalidArgumentException('STUDENTS_REQUIRED');
        }
        $tokens = array_values(array_filter(array_map('trim', explode(',', $rawStudents)), static fn(string $v): bool => $v !== ''));
        if ($tokens === []) {
            throw new InvalidArgumentException('STUDENTS_REQUIRED');
        }

        $db = DatabaseConnection::getInstance();
        $profiles = [];
        $codeMap = [];
        foreach ($tokens as $token) {
            if (ctype_digit($token)) {
                $user = $db->fetchOne(
                    "SELECT id, username FROM users WHERE id = ? AND role = 'student' AND deleted_at IS NULL LIMIT 1",
                    [(int)$token]
                );
            } else {
                $user = $db->fetchOne(
                    "SELECT id, username FROM users WHERE username = ? AND role = 'student' AND deleted_at IS NULL LIMIT 1",
                    [$token]
                );
            }
            if (!$user) {
                throw new RuntimeException('STUDENT_NOT_FOUND:' . $token);
            }
            $sid = (int)$user['id'];
            $res = ProfileBridge::getElectronicAcademicProfile($sid, 'student', $sid);
            if ($res->isFailure()) {
                throw new RuntimeException('PROFILE_LOAD_FAILED:' . $token);
            }
            $profiles[] = $res->getData();
            $codeMap[$sid] = (string)$user['username'];
        }

        $service = new ProfileMerkleSnapshotService($evidenceDir);
        $prepared = $service->prepareBatch($profiles, (int)$batchId);
        foreach ($prepared['students'] as &$st) {
            $st['student_code'] = $codeMap[(int)$st['student_id']] ?? '';
        }
        unset($st);

        echo json_encode($prepared, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
        exit(0);
    }

    if ($mode === 'anchor-local') {
        $root = strtolower(trim((string)($options['root'] ?? '')));
        $recordCount = filter_var($options['record-count'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (preg_match('/^[a-f0-9]{64}$/D', $root) !== 1 || preg_match('/^0+$/', $root) === 1) {
            throw new InvalidArgumentException('INVALID_ROOT');
        }
        if ($recordCount === false) {
            throw new InvalidArgumentException('INVALID_RECORD_COUNT');
        }

        // Ensure real node binary executes tools/trust/chain-client.cjs instead of PHP cache-only chain-runner.sh
        $currentBin = (string)(getenv('TRUST_NODE_BINARY') ?: '');
        if ($currentBin === '' || str_ends_with($currentBin, 'chain-runner.sh') || str_contains($currentBin, 'chain-runner')) {
            putenv('TRUST_NODE_BINARY=node');
            $_ENV['TRUST_NODE_BINARY'] = 'node';
        }

        $repo = new FileAnchorEvidenceRepository($evidenceDir);
        $journalPath = $repo->transactionPath((int)$batchId);
        $client = new NodeSepoliaClient();
        $result = $client->call([
            'operation' => 'anchor',
            'root' => $root,
            'batch_id' => (int)$batchId,
            'record_count' => (int)$recordCount,
            'journal' => $journalPath,
        ]);

        if (($result['status'] ?? '') !== 'VERIFIED_ON_CHAIN'
            || ($result['chain_id'] ?? null) !== 11155111
            || ($result['receipt_status'] ?? null) !== 1
            || ($result['root_match'] ?? false) !== true
            || ($result['batch_id'] ?? null) !== (int)$batchId) {
            throw new RuntimeException('SEPOLIA_ANCHOR_VERIFICATION_FAILED');
        }

        // Scrub any private_key or rpc_url defensively and fail if private key material ever leaked
        $rawTxJson = is_file($journalPath) ? (string)file_get_contents($journalPath) : '';
        $privKey = (string)(getenv('SEPOLIA_PRIVATE_KEY') ?: getenv('EVM_RELAYER_PRIVATE_KEY') ?: '');
        if ($rawTxJson === '' || str_contains($rawTxJson, 'private_key') || str_contains($rawTxJson, 'rpc_url')
            || ($privKey !== '' && str_contains(strtolower($rawTxJson), strtolower(ltrim($privKey, '0x'))))) {
            throw new RuntimeException('SECRET_LEAK_GUARD_TRIGGERED');
        }
        @chmod($journalPath, 0600);

        echo json_encode([
            'status' => 'ANCHORED_LOCAL_VERIFIED',
            'batch_id' => (int)$batchId,
            'root' => $root,
            'record_count' => (int)$recordCount,
            'journal_path' => $journalPath,
            'evidence' => $result,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
        exit(0);
    }

    // --finalize
    $repo = new FileAnchorEvidenceRepository($evidenceDir);
    $output = $repo->withLock(static function () use ($repo, $batchId): array {
        $batch = $repo->loadBatch((int)$batchId);
        if (!$batch || ($batch['workload'] ?? '') !== ProfileMerkleSnapshotService::WORKLOAD || ($batch['finalized_gate'] ?? false) !== true) {
            throw new RuntimeException('BATCH_NOT_PREPARED');
        }

        $txPath = $repo->transactionPath((int)$batchId);
        if (!is_file($txPath) || !is_readable($txPath)) {
            throw new RuntimeException('TRANSACTION_EVIDENCE_MISSING');
        }
        $txData = json_decode((string)file_get_contents($txPath), true, 64, JSON_THROW_ON_ERROR);
        $ev = is_array($txData['evidence'] ?? null) ? $txData['evidence'] : null;
        if ($ev === null) {
            throw new RuntimeException('TRANSACTION_EVIDENCE_INVALID');
        }

        foreach (['private_key', 'raw_transaction', 'rpc_url'] as $forbidden) {
            if (array_key_exists($forbidden, $ev)) {
                throw new RuntimeException('PRIVATE_EVIDENCE_FIELD_REJECTED');
            }
        }

        $root = (string)$batch['root'];
        $count = (int)$batch['record_count'];
        if (($ev['status'] ?? '') !== 'VERIFIED_ON_CHAIN'
            || ($ev['chain_id'] ?? null) !== 11155111
            || ($ev['network'] ?? '') !== 'sepolia'
            || ($ev['receipt_status'] ?? null) !== 1
            || ($ev['root_match'] ?? false) !== true
            || ($ev['batch_match'] ?? false) !== true
            || ($ev['event_verified'] ?? false) !== true
            || strtolower((string)($ev['merkle_root'] ?? '')) !== '0x' . $root
            || strtolower((string)($ev['read_back_root'] ?? '')) !== '0x' . $root
            || ($ev['batch_id'] ?? null) !== (int)$batchId
            || ($ev['record_count'] ?? null) !== $count
            || ($ev['evidence_class'] ?? '') !== 'MEASURED_REAL_SEPOLIA'
            || preg_match('/^0x[a-fA-F0-9]{64}$/D', (string)($ev['tx_hash'] ?? '')) !== 1
            || !is_int($ev['block_number'] ?? null)
            || $ev['block_number'] <= 0) {
            throw new RuntimeException('EVIDENCE_BINDING_MISMATCH');
        }

        $batch['status'] = 'VERIFIED_ON_CHAIN';
        $batch['evidence'] = $ev;
        $repo->saveBatch((int)$batchId, $batch);

        $chain = new SepoliaBlockchainAdapter($repo);
        $verifier = new VerifyAcademicProof($chain, $repo);
        $verifiedFacts = 0;
        foreach ($batch['proofs'] ?? [] as $p) {
            $proof = new MerkleProof((string)$p['leaf_hash'], (string)$p['root_hash'], (array)$p['path'], (int)$p['leaf_index']);
            $v = $verifier->execute($proof);
            if (($v['local'] ?? '') !== 'LOCAL_PROOF_VALID' || ($v['chain'] ?? '') !== 'CHAIN_ANCHOR_VERIFIED') {
                throw new RuntimeException('FINALIZE_PROOF_VERIFICATION_FAILED');
            }
            $verifiedFacts++;
        }

        return [
            'status' => 'FINALIZED_VERIFIED_ON_CHAIN',
            'batch_id' => (int)$batchId,
            'workload' => $batch['workload'],
            'root' => $root,
            'record_count' => $count,
            'verified_facts' => $verifiedFacts,
            'tx_hash' => $ev['tx_hash'],
            'block_number' => $ev['block_number'],
            'gas_used' => $ev['gas_used'],
        ];
    });

    echo json_encode($output, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
    exit(0);
} catch (Throwable $e) {
    $code = $e->getMessage();
    if (!preg_match('/^[A-Z0-9_:]{1,100}$/D', $code)) {
        $code = 'PROFILE_SNAPSHOT_ANCHOR_FAILED';
    }
    fwrite(STDERR, json_encode(['status' => 'FAILED', 'error' => $code], JSON_THROW_ON_ERROR) . "\n");
    exit(1);
}
