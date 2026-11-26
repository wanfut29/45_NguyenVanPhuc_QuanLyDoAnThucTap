<?php

declare(strict_types=1);

/**
 * Synchronizes LITE showcase operational adjustments, E5-384 semantic vectors in MySQL,
 * real Winnowing code integrity scans, CopyrightService notarization, RFC 3161 TSA receipts,
 * Ed25519 enterprise evaluations, and (optionally) re-signed academic_credentials.
 *
 * Allowed targets: `st_cert_faculty_twin_*` or `st_verify_*` only.
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI execution required.\n");
    exit(1);
}

$targetDb = getenv('DB_NAME') ?: 'st_cert_faculty_twin_demo_20261102';
$saltOverride = null;
$signerSecOverride = null;
$signerPubOverride = null;
$issuerSecOverride = null;
$issuerPubOverride = null;
$tsaUrl = 'https://close-tsa:9443/';
$tsaCa = '/twin-storage/tsa-public/ca.crt';
$skipVectors = false;
$skipTsa = false;
$skipState = false;

for ($i = 1; $i < $argc; $i++) {
    $arg = (string)$argv[$i];
    if (str_starts_with($arg, '--db=')) {
        $targetDb = substr($arg, 5);
    } elseif ($arg === '--db' && isset($argv[$i + 1])) {
        $targetDb = (string)$argv[++$i];
    } elseif (str_starts_with($arg, '--salt=')) {
        $saltOverride = substr($arg, 7);
    } elseif (str_starts_with($arg, '--signer-sec=')) {
        $signerSecOverride = substr($arg, 13);
    } elseif (str_starts_with($arg, '--signer-pub=')) {
        $signerPubOverride = substr($arg, 13);
    } elseif (str_starts_with($arg, '--issuer-sec=')) {
        $issuerSecOverride = substr($arg, 13);
    } elseif (str_starts_with($arg, '--issuer-pub=')) {
        $issuerPubOverride = substr($arg, 13);
    } elseif (str_starts_with($arg, '--tsa-url=')) {
        $tsaUrl = substr($arg, 10);
    } elseif (str_starts_with($arg, '--tsa-ca=')) {
        $tsaCa = substr($arg, 9);
    } elseif ($arg === '--skip-vectors') {
        $skipVectors = true;
    } elseif ($arg === '--skip-tsa') {
        $skipTsa = true;
    } elseif ($arg === '--skip-state') {
        $skipState = true;
    } elseif ($arg === '--help' || $arg === '-h') {
        echo "Usage: php tools/sdae/engine/sync_demo_mysql_vectors.php --db=<target> [--salt=...] [--signer-sec=...] [--signer-pub=...] [--issuer-sec=...] [--issuer-pub=...] [--skip-vectors] [--skip-tsa] [--skip-state]\n";
        exit(0);
    }
}

if (!preg_match('/^(?:st_cert_faculty_twin_[a-z0-9_]+|st_verify_[a-z0-9_]+)$/D', $targetDb)) {
    fwrite(STDERR, "Refusing to run sync_demo_mysql_vectors on disallowed database: {$targetDb}\n");
    exit(79);
}

$envPath = is_file('/var/www/src/config/env.php')
    ? '/var/www/src/config/env.php'
    : __DIR__ . '/../../../src/config/env.php';
require_once $envPath;

$applyEnv = static function (string $key, string $val): void {
    putenv("{$key}={$val}");
    $_ENV[$key] = $val;
    $_SERVER[$key] = $val;
};

$applyEnv('DB_NAME', $targetDb);
$applyEnv('DB_DATABASE', $targetDb);
if ($saltOverride !== null) {
    $applyEnv('SECRET_SALT', $saltOverride);
}
if ($signerSecOverride !== null && $signerPubOverride !== null) {
    $applyEnv('TRUST_SIGNER_PRIVATE_KEY', $signerSecOverride);
    $applyEnv('TRUST_SIGNER_PUBLIC_KEY', $signerPubOverride);
    $applyEnv('TRUST_CREDENTIAL_SIGNING_SECRET_HEX', $signerSecOverride);
    $applyEnv('TRUST_CREDENTIAL_SIGNING_PUBLIC_HEX', $signerPubOverride);
}

$dbConfigPath = is_file('/var/www/src/config/db.php')
    ? '/var/www/src/config/db.php'
    : __DIR__ . '/../../../src/config/db.php';
$vendorPath = is_file('/var/www/src/vendor/autoload.php')
    ? '/var/www/src/vendor/autoload.php'
    : __DIR__ . '/../../../src/vendor/autoload.php';
$copyrightPath = is_file('/var/www/src/services/CopyrightService.php')
    ? '/var/www/src/services/CopyrightService.php'
    : __DIR__ . '/../../../src/services/CopyrightService.php';
$entVectorPath = is_file('/var/www/src/services/EnterpriseTopicVectorService.php')
    ? '/var/www/src/services/EnterpriseTopicVectorService.php'
    : __DIR__ . '/../../../src/services/EnterpriseTopicVectorService.php';
$redactionPath = is_file('/var/www/src/services/DataRedactionService.php')
    ? '/var/www/src/services/DataRedactionService.php'
    : __DIR__ . '/../../../src/services/DataRedactionService.php';

require_once $vendorPath;
require_once $dbConfigPath;
require_once $copyrightPath;
require_once $entVectorPath;
require_once $redactionPath;

use SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge;
use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\LocalEmbeddingAdapter;
use SmartThesis\Modules\Submission\Infrastructure\LocalArtifactPath;
use SmartThesis\Modules\Submission\Presentation\SubmissionBridge;
use SmartThesis\Modules\Trust\Domain\Model\TimestampTarget;
use SmartThesis\Modules\Trust\Domain\Model\TimestampVerificationStatus;
use SmartThesis\Modules\Trust\Infrastructure\Canonicalization\Rfc8785Canonicalizer;
use SmartThesis\Modules\Trust\Infrastructure\Signing\ConfiguredEd25519CredentialSigner;
use SmartThesis\Modules\Trust\Infrastructure\Timestamp\CurlRfc3161Transport;
use SmartThesis\Modules\Trust\Infrastructure\Timestamp\OpenSslRfc3161Provider;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

$pdo = DatabaseConnection::getInstance()->getPdo();
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$canonicalizer = new Rfc8785Canonicalizer();

$report = [
    'database' => $targetDb,
    'state_updates' => [],
    'enterprise_pki' => [],
    'vectors' => ['skipped' => $skipVectors],
    'submissions' => [],
    'academic_credentials' => ['resigned' => 0],
];

// -----------------------------------------------------------------------------
// 1. Operational showcase adjustments (idempotent)
// -----------------------------------------------------------------------------
if (!$skipState) {
    // (a) Topic #43 -> student-proposed pending topic for KHMT2412001 (id=69)
    $stmt = $pdo->prepare(
        "UPDATE topics SET source = 'student', creator_id = 69, approval_status = 'pending', status = 'open' WHERE id = 43"
    );
    $stmt->execute();
    $report['state_updates']['topic_43'] = 'student_pending_creator_69';

    // (b) Mirror optin_candidate_* -> optin_b2b_candidate_* for AITalentHunterService
    $pdo->exec(
        "INSERT INTO system_settings (setting_key, setting_value)
         SELECT REPLACE(setting_key, 'optin_candidate_', 'optin_b2b_candidate_'), setting_value
         FROM system_settings
         WHERE setting_key LIKE 'optin_candidate_%'
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)"
    );
    $b2bCount = (int)$pdo->query("SELECT COUNT(*) FROM system_settings WHERE setting_key LIKE 'optin_b2b_candidate_%'")->fetchColumn();
    $report['state_updates']['optin_b2b_candidates'] = $b2bCount;

    // (c) Onboarding for introduction_letters #6 (qr_token=78efb9a58cb4c2bc7534f314a1934ef5)
    $stmt = $pdo->prepare(
        "UPDATE introduction_letters
         SET status = 'issued', onboarded_status = 'onboarded', onboarded_at = '2026-10-18 09:15:00'
         WHERE id = 6 AND qr_token = '78efb9a58cb4c2bc7534f314a1934ef5'"
    );
    $stmt->execute();
    $report['state_updates']['intro_letter_6'] = 'onboarded';

    // (d) Enterprise internships #11 unlocked pending, #6 locked no PKI
    $pdo->exec(
        "UPDATE enterprise_internships
         SET is_locked = 0, grading_status = 'pending', status = 'ongoing', score = NULL,
             digital_signature = NULL, digital_signature_hash = NULL, signed_at = NULL
         WHERE id = 11"
    );
    $pdo->exec("DELETE FROM enterprise_evaluations WHERE internship_id = 11");
    $pdo->exec(
        "UPDATE enterprise_internships
         SET is_locked = 1, digital_signature = NULL, digital_signature_hash = NULL
         WHERE id = 6"
    );
    $report['state_updates']['enterprise_11'] = 'unlocked_pending';
    $report['state_updates']['enterprise_6'] = 'locked_no_pki';
}

// Sign enterprise_internships #1..#5 using Ed25519 smart-thesis-enterprise-eval/v1
$pubHex = trim((string)(getenv('TRUST_SIGNER_PUBLIC_KEY') ?: getenv('TRUST_CREDENTIAL_SIGNING_PUBLIC_HEX')));
$secHex = trim((string)(getenv('TRUST_SIGNER_PRIVATE_KEY') ?: getenv('TRUST_CREDENTIAL_SIGNING_SECRET_HEX')));
if (strlen($pubHex) !== 64 || strlen($secHex) !== 128) {
    throw new RuntimeException('Ed25519 signer keys are not configured for enterprise evaluation PKI.');
}
$evalSigner = new ConfiguredEd25519CredentialSigner($secHex, $pubHex);

$entRows = $pdo->query("SELECT id, score, signed_at, is_locked FROM enterprise_internships WHERE id IN (1,2,3,4,5) ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
$updEnt = $pdo->prepare("UPDATE enterprise_internships SET digital_signature = ?, digital_signature_hash = ?, is_locked = 1, signed_at = ? WHERE id = ?");
foreach ($entRows as $er) {
    $iid = (int)$er['id'];
    $score = round((float)$er['score'], 2);
    $signedAt = !empty($er['signed_at']) ? (string)$er['signed_at'] : '2026-09-18 15:00:00';
    $payload = ['internship_id' => $iid, 'score' => $score, 'signed_at' => $signedAt];
    $canon = $canonicalizer->canonicalize($payload);
    $sig = $evalSigner->sign("smart-thesis-enterprise-eval/v1\n" . $canon);
    // Compact envelope omits key_id (optional per EvaluationBridge::inspectEnterpriseEvaluationStatus) to fit varchar(256)
    $envJson = json_encode(['alg' => 'Ed25519', 'payload' => $payload, 'sig' => $sig], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    if (strlen($envJson) > 256) {
        throw new RuntimeException("Enterprise PKI envelope exceeded varchar(256) for internship #{$iid}");
    }
    $envHash = hash('sha256', $envJson);
    $updEnt->execute([$envJson, $envHash, $signedAt, $iid]);

    $check = EvaluationBridge::inspectEnterpriseEvaluationStatus([
        'is_locked' => 1,
        'score' => $score,
        'digital_signature' => $envJson,
        'digital_signature_hash' => $envHash,
    ]);
    if (!$check['pki_verified'] || $check['pki_status'] !== 'VERIFIED') {
        throw new RuntimeException("Enterprise PKI verification failed immediately for internship #{$iid}: {$check['pki_status']}");
    }
    $report['enterprise_pki'][] = ['id' => $iid, 'status' => $check['pki_status'], 'len' => strlen($envJson)];
}

// -----------------------------------------------------------------------------
// 2. Real E5-384 MySQL Vectors (users.expertise_vector, topics.description_vector, enterprise_topics.skills_vector)
// -----------------------------------------------------------------------------
if (!$skipVectors) {
    $adapter = new LocalEmbeddingAdapter(timeoutMs: 15000);

    $redactor = class_exists('DataRedactionService') ? new DataRedactionService() : null;

    // 2a. Lecturers
    $lecturers = $pdo->query(
        "SELECT id, full_name, expertise FROM users WHERE role = 'lecturer' AND deleted_at IS NULL AND is_deleted = 0 AND expertise IS NOT NULL AND TRIM(expertise) <> '' ORDER BY id"
    )->fetchAll(PDO::FETCH_ASSOC);
    if ($lecturers) {
        $texts = array_map(static function (array $u) use ($redactor): string {
            $raw = trim((string)$u['expertise']);
            return $redactor !== null ? $redactor->redact($raw) : $raw;
        }, $lecturers);
        $vecs = $adapter->generateBatchEmbeddings($texts, LocalEmbeddingAdapter::DEFAULT_DIMENSION, 'passage');
        $updUser = $pdo->prepare("UPDATE users SET expertise_vector = ? WHERE id = ?");
        foreach ($lecturers as $idx => $u) {
            if (!isset($vecs[$idx])) {
                throw new RuntimeException("Missing embedding vector for lecturer id={$u['id']}");
            }
            $updUser->execute([json_encode($vecs[$idx]->getValues(), JSON_THROW_ON_ERROR), (int)$u['id']]);
        }
    }

    // 2b. Academic Topics
    $topics = $pdo->query(
        "SELECT id, title, description FROM topics WHERE deleted_at IS NULL AND is_deleted = 0 ORDER BY id"
    )->fetchAll(PDO::FETCH_ASSOC);
    if ($topics) {
        foreach (array_chunk($topics, 25) as $chunk) {
            $texts = array_map(static function (array $t) use ($redactor): string {
                $raw = mb_substr(trim((string)$t['title']) . ' | ' . trim((string)$t['description']), 0, 2000, 'UTF-8');
                return $redactor !== null ? $redactor->redact($raw) : $raw;
            }, $chunk);
            $vecs = $adapter->generateBatchEmbeddings($texts, LocalEmbeddingAdapter::DEFAULT_DIMENSION, 'passage');
            $updTopic = $pdo->prepare("UPDATE topics SET description_vector = ? WHERE id = ?");
            foreach ($chunk as $idx => $t) {
                if (!isset($vecs[$idx])) {
                    throw new RuntimeException("Missing embedding vector for topic id={$t['id']}");
                }
                $updTopic->execute([json_encode($vecs[$idx]->getValues(), JSON_THROW_ON_ERROR), (int)$t['id']]);
            }
        }
    }

    // 2c. Enterprise Topics
    $entTopics = $pdo->query("SELECT id, title, description, skill_requirements FROM enterprise_topics ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    if ($entTopics) {
        $texts = array_map(static fn(array $et): string => EnterpriseTopicVectorService::buildTopicText(
            (string)$et['title'],
            (string)($et['description'] ?? ''),
            (string)($et['skill_requirements'] ?? '')
        ), $entTopics);
        $vecs = $adapter->generateBatchEmbeddings($texts, LocalEmbeddingAdapter::DEFAULT_DIMENSION, 'passage');
        $updEt = $pdo->prepare("UPDATE enterprise_topics SET skills_vector = ? WHERE id = ?");
        foreach ($entTopics as $idx => $et) {
            if (!isset($vecs[$idx])) {
                throw new RuntimeException("Missing embedding vector for enterprise_topic id={$et['id']}");
            }
            $updEt->execute([json_encode($vecs[$idx]->getValues(), JSON_THROW_ON_ERROR), (int)$et['id']]);
        }
    }

    $report['vectors'] = [
        'skipped' => false,
        'lecturers_synced' => count($lecturers),
        'topics_synced' => count($topics),
        'enterprise_topics_synced' => count($entTopics),
    ];
}

// -----------------------------------------------------------------------------
// 3. Submissions: Real Winnowing Scan, Copyright Notarization & Local RFC 3161 TSA
// -----------------------------------------------------------------------------
$copyrightService = new CopyrightService();
$submissions = $pdo->query("SELECT id, registration_id, file_path, submitted_at FROM submissions ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);

if (!$skipTsa) {
    $tsaProvider = new OpenSslRfc3161Provider(
        new CurlRfc3161Transport($tsaUrl, $tsaCa),
        $tsaCa
    );
    $subIds = array_map(static fn(array $s): int => (int)$s['id'], $submissions);
    if ($subIds) {
        $inList = implode(',', $subIds);
        $pdo->exec("DELETE FROM code_fingerprints WHERE submission_id IN ({$inList})");
    }

    $delLedger = $pdo->prepare("DELETE FROM copyright_ledger WHERE submission_id = ?");
    $updSubTsa = $pdo->prepare("UPDATE submissions SET plagiarism_status = 'completed', tsa_serial = ? WHERE id = ?");
    $updLedgerTsa = $pdo->prepare("UPDATE copyright_ledger SET tsa_token = ? WHERE submission_id = ?");
    $delTsa = $pdo->prepare("DELETE FROM tsa_records WHERE registration_id = ? AND file_hash = ?");
    $insTsa = $pdo->prepare("INSERT INTO tsa_records (registration_id, file_hash, timestamp_token, proof_signature, created_at) VALUES (?, ?, ?, ?, ?)");

    foreach ($submissions as $sub) {
        $subId = (int)$sub['id'];
        $regId = (int)$sub['registration_id'];
        $resolved = LocalArtifactPath::resolve((string)$sub['file_path']);
        if ($resolved === null || !is_file($resolved)) {
            throw new RuntimeException("Submission #{$subId} physical artifact missing: {$sub['file_path']}");
        }

        $scanRes = SubmissionBridge::scanCodeIntegrity($subId, $resolved);
        if (!$scanRes->isSuccess()) {
            throw new RuntimeException("Winnowing scan failed for submission #{$subId}: " . $scanRes->getMessage());
        }

        $delLedger->execute([$subId]);
        $tsInt = !empty($sub['submitted_at']) ? strtotime((string)$sub['submitted_at']) : time();
        if ($tsInt === false) {
            $tsInt = time();
        }
        $copyrightService->notarize($subId, $resolved, $tsInt);

        $fileHash = hash_file('sha256', $resolved);
        $evidence = $tsaProvider->timestampSha256($fileHash, TimestampTarget::TARGET_VERSION_V1);
        if ($evidence->verificationStatus !== TimestampVerificationStatus::VERIFIED) {
            throw new RuntimeException("RFC 3161 TSA verification not VERIFIED for submission #{$subId}");
        }
        $evArr = $evidence->toArray();
        $evEnvelope = $evidence->toStorageEnvelope();
        $proofSig = (string)($evArr['signer_certificate_sha256'] ?? '');
        $tsaSerial = substr((string)($evArr['response_token_sha256'] ?? ''), 0, 32);
        $createdAt = date('Y-m-d H:i:s', $tsInt);

        if ($regId > 0) {
            $delTsa->execute([$regId, $fileHash]);
            $insTsa->execute([$regId, $fileHash, $evEnvelope, $proofSig, $createdAt]);
        }
        $updLedgerTsa->execute([$evEnvelope, $subId]);
        $updSubTsa->execute([$tsaSerial, $subId]);

        $verifyDet = $copyrightService->verifyDetailed($subId, $resolved);
        if (empty($verifyDet['valid']) || empty($verifyDet['signature_verified']) || empty($verifyDet['file_hash_match'])) {
            throw new RuntimeException("CopyrightService verifyDetailed failed for submission #{$subId}: " . json_encode($verifyDet));
        }

        $scoreRow = $pdo->query("SELECT plagiarism_score FROM submissions WHERE id = {$subId}")->fetch(PDO::FETCH_ASSOC);
        $report['submissions'][] = [
            'id' => $subId,
            'plagiarism_score' => $scoreRow['plagiarism_score'] ?? null,
            'tsa_status' => $evidence->verificationStatus->value,
            'ledger_valid' => true,
        ];
    }
} else {
    // Preserve existing TSA envelopes/timestamps while re-signing copyright_ledger with override --salt
    $selExisting = $pdo->prepare("SELECT tsa_token, created_at FROM copyright_ledger WHERE submission_id = ? LIMIT 1");
    $delLedger = $pdo->prepare("DELETE FROM copyright_ledger WHERE submission_id = ?");
    $updLedgerTsa = $pdo->prepare("UPDATE copyright_ledger SET tsa_token = ? WHERE submission_id = ?");
    foreach ($submissions as $sub) {
        $subId = (int)$sub['id'];
        $resolved = LocalArtifactPath::resolve((string)$sub['file_path']);
        if ($resolved === null || !is_file($resolved)) {
            throw new RuntimeException("Submission #{$subId} physical artifact missing: {$sub['file_path']}");
        }
        $selExisting->execute([$subId]);
        $existing = $selExisting->fetch(PDO::FETCH_ASSOC);
        $tsaToken = $existing['tsa_token'] ?? null;
        $tsInt = !empty($existing['created_at']) ? strtotime((string)$existing['created_at']) : strtotime((string)($sub['submitted_at'] ?: 'now'));
        if ($tsInt === false) {
            $tsInt = time();
        }
        $delLedger->execute([$subId]);
        $copyrightService->notarize($subId, $resolved, $tsInt);
        if ($tsaToken !== null && $tsaToken !== '') {
            $updLedgerTsa->execute([$tsaToken, $subId]);
        }
        $verifyDet = $copyrightService->verifyDetailed($subId, $resolved);
        if (empty($verifyDet['valid'])) {
            throw new RuntimeException("Re-signed ledger verifyDetailed failed for submission #{$subId}");
        }
        $report['submissions'][] = ['id' => $subId, 'resigned' => true, 'ledger_valid' => true];
    }
}

// -----------------------------------------------------------------------------
// 4. Optional Academic Credential Re-Signing (for isolated demo Docker init dump)
// -----------------------------------------------------------------------------
if ($issuerSecOverride !== null && $issuerPubOverride !== null) {
    $issuerSigner = new ConfiguredEd25519CredentialSigner($issuerSecOverride, $issuerPubOverride);
    $credRows = $pdo->query("SELECT id, status, snapshot FROM academic_credentials WHERE status IN ('ISSUED','ACTIVE') AND snapshot IS NOT NULL ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    $updCred = $pdo->prepare("UPDATE academic_credentials SET snapshot = ?, snapshot_hash = ?, signature = ? WHERE id = ?");
    foreach ($credRows as $cr) {
        $snapArr = json_decode((string)$cr['snapshot'], true, 512, JSON_THROW_ON_ERROR);
        $canonSnap = $canonicalizer->canonicalize($snapArr);
        $snapHash = hash('sha256', $canonSnap);
        $sig = $issuerSigner->sign("smart-thesis-academic-snapshot/v1\n" . $canonSnap);
        if (!$issuerSigner->verifySignature("smart-thesis-academic-snapshot/v1\n" . $canonSnap, $sig, $issuerSigner->getAlgorithm(), $issuerSigner->getVerificationKeyId())) {
            throw new RuntimeException("Self-check failed when re-signing academic_credential id={$cr['id']}");
        }
        $envJson = json_encode([
            'algorithm' => $issuerSigner->getAlgorithm(),
            'key_id' => $issuerSigner->getVerificationKeyId(),
            'signature' => $sig,
        ], JSON_THROW_ON_ERROR);
        $updCred->execute([$canonSnap, $snapHash, $envJson, (int)$cr['id']]);
        $report['academic_credentials']['resigned']++;
    }
}

echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
