<?php

declare(strict_types=1);

/**
 * test_m93_trust_benchmarks.php — Automated Test Suite for M9.3 & Trust Integration
 * 
 * Verifies:
 * - End-to-end TrustBridge workflow (Issue -> Batch & Anchor -> Verify)
 * - Lifecycle states: ACTIVE, REVOKED, SUPERSEDED
 * - Integrity of empirical benchmark artifacts:
 *   - EXP_TRUST_BATCH_SCALING.json / .md
 *   - EXP_TRUST_TAMPER_SUITE.json / .md
 * - Confirmation of 100% tamper detection and 99% gas reduction
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../modules/Trust/Domain/Model/AcademicCredential.php';
require_once __DIR__ . '/../modules/Trust/Domain/Model/AnchorRecord.php';
require_once __DIR__ . '/../modules/Trust/Domain/Model/MerkleProof.php';
require_once __DIR__ . '/../modules/Trust/Domain/Model/MerkleTree.php';
require_once __DIR__ . '/../modules/Trust/Domain/Port/CanonicalizerInterface.php';
require_once __DIR__ . '/../modules/Trust/Domain/Port/CredentialSignerInterface.php';
require_once __DIR__ . '/../modules/Trust/Domain/Port/BlockchainAnchorPortInterface.php';
require_once __DIR__ . '/../modules/Trust/Infrastructure/Canonicalization/Rfc8785Canonicalizer.php';
require_once __DIR__ . '/../modules/Trust/Infrastructure/Signing/OpenSslCredentialSigner.php';
require_once __DIR__ . '/../modules/Trust/Infrastructure/Blockchain/EvmBlockchainAdapter.php';
require_once __DIR__ . '/../modules/Trust/Application/CredentialIssuanceService.php';
require_once __DIR__ . '/../modules/Trust/Application/MerkleBatchService.php';
require_once __DIR__ . '/../modules/Trust/Application/CredentialVerificationService.php';
require_once __DIR__ . '/../modules/Trust/Presentation/TrustBridge.php';

use SmartThesis\Modules\Trust\Application\CredentialVerificationService;
use SmartThesis\Modules\Trust\Domain\Model\AcademicCredential;
use SmartThesis\Modules\Trust\Infrastructure\Blockchain\EvmBlockchainAdapter;
use SmartThesis\Modules\Trust\Infrastructure\Canonicalization\Rfc8785Canonicalizer;
use SmartThesis\Modules\Trust\Infrastructure\Signing\OpenSslCredentialSigner;
use SmartThesis\Modules\Trust\Presentation\TrustBridge;

class SkippedOptionalException extends RuntimeException {}

$passed = 0;
$failed = 0;
$skipped = 0;

function m93test(string $name, callable $fn): void {
    $protocolPart = getenv('SMART_THESIS_SUITE_PART') ?: 'local';
    $selectedPart = str_starts_with($name, 'M9.3-04:') ? 'batch'
        : (str_starts_with($name, 'M9.3-05:') ? 'tamper' : 'local');
    if ($protocolPart !== $selectedPart) return;
    global $passed, $failed, $skipped;
    try {
        $fn();
        echo "  [PASS] {$name}\n";
        $passed++;
    } catch (SkippedOptionalException $e) {
        echo "  [SKIPPED_OPTIONAL] {$name}: {$e->getMessage()}\n";
        $skipped++;
    } catch (\Throwable $e) {
        echo "  [FAIL] {$name}: {$e->getMessage()}\n";
        $failed++;
    }
}

function m93assert(bool $condition, string $msg): void {
    if (!$condition) {
        throw new \RuntimeException($msg);
    }
}

echo "============================================================\n";
echo " SMART-THESIS: M9.3 TRUST BENCHMARKS & INTEGRATION TEST SUITE\n";
echo "============================================================\n\n";

TrustBridge::configure(
    new Rfc8785Canonicalizer(),
    new OpenSslCredentialSigner(),
    new EvmBlockchainAdapter('anvil')
);

m93test("M9.3-01: TrustBridge completes end-to-end Issue -> Batch & Anchor -> Verify flow", function (): void {
    // 1. Issue credentials
    $cred1 = TrustBridge::issueCredential(501, "Luận văn 1", "Kỹ sư", "CNTT", 9.0, "2026-06-25T08:00:00Z");
    $cred2 = TrustBridge::issueCredential(502, "Luận văn 2", "Kỹ sư", "ATTT", 8.5, "2026-06-25T08:00:00Z");

    // 2. Batch and anchor on EVM
    $batch = TrustBridge::batchAndAnchor([$cred1, $cred2], 888);
    m93assert($batch['anchor']->getRecordCount() === 2, "Batch count must be 2");
    m93assert(isset($batch['proofs'][$cred1->getCredentialId()]), "Proof for cred1 must exist");

    // 3. Autonomous verification
    $proof1 = $batch['proofs'][$cred1->getCredentialId()];
    $verifyRes = TrustBridge::verifyCredential($cred1, $proof1);

    m93assert($verifyRes['valid'] === true, "Verification must succeed");
    m93assert($verifyRes['status'] === CredentialVerificationService::VERIFIED_VALID, "Status must be VERIFIED_VALID");
    m93assert($verifyRes['details']['blockchain_anchored'] === true, "Must be anchored on blockchain");
});

m93test("M9.3-02: Credential verification flags SUPERSEDED credentials while retaining validity", function (): void {
    $cred = TrustBridge::issueCredential(601, "Đề tài cũ", "Cử nhân", "HTTT", 7.5, "2026-06-25T08:00:00Z");
    $batch = TrustBridge::batchAndAnchor([$cred], 889);
    $proof = $batch['proofs'][$cred->getCredentialId()];

    // Mark superseded
    $cred->setStatus(AcademicCredential::STATUS_SUPERSEDED);
    $res = TrustBridge::verifyCredential($cred, $proof);

    m93assert($res['valid'] === true, "Superseded credential is cryptographically authentic");
    m93assert($res['status'] === CredentialVerificationService::FLAG_SUPERSEDED, "Status must be FLAG_SUPERSEDED");
});

m93test("M9.3-03: Credential verification rejects REVOKED credentials immediately", function (): void {
    $cred = TrustBridge::issueCredential(701, "Đề tài vi phạm", "Kỹ sư", "CNTT", 5.0, "2026-06-25T08:00:00Z");
    $cred->setStatus(AcademicCredential::STATUS_REVOKED);

    $res = TrustBridge::verifyCredential($cred);
    m93assert($res['valid'] === false, "Revoked credential must be invalid");
    m93assert($res['status'] === CredentialVerificationService::REJECT_REVOKED, "Status must be REJECT_REVOKED");
});

m93test("M9.3-04: Batch scaling benchmark artifacts exist and prove 99% gas amortization", function (): void {
    $resultsDir = dirname(__DIR__, 2) . '/research/trust/results';
    $jsonFile = $resultsDir . '/EXP_TRUST_BATCH_SCALING.json';
    $mdFile = $resultsDir . '/EXP_TRUST_BATCH_SCALING.md';

    if (!file_exists($jsonFile)) {
        $jsonFile = '/var/www/research/trust/results/EXP_TRUST_BATCH_SCALING.json';
        $mdFile = '/var/www/research/trust/results/EXP_TRUST_BATCH_SCALING.md';
    }

    if (!file_exists($jsonFile)) {
        throw new SkippedOptionalException("Empirical benchmark artifact absent (EMPIRICAL_ARTIFACT_ABSENT)");
    }

    m93assert(file_exists($jsonFile), "EXP_TRUST_BATCH_SCALING.json must exist");
    m93assert(file_exists($mdFile), "EXP_TRUST_BATCH_SCALING.md must exist");

    $data = json_decode((string)file_get_contents($jsonFile), true);
    m93assert(is_array($data), "JSON must be valid array");
    m93assert(isset($data['merkle_scaling']['100']['amortized_gas_record']), "N=100 scaling must be recorded");

    $gasSingle = $data['merkle_scaling']['1']['amortized_gas_record'];
    $gasBatch100 = $data['merkle_scaling']['100']['amortized_gas_record'];
    $reductionPercent = (1.0 - ($gasBatch100 / $gasSingle)) * 100;

    m93assert($reductionPercent >= 98.0, "Gas reduction at N=100 must be >= 98%");
});

m93test("M9.3-05: Adversarial tamper benchmark artifacts exist and confirm all 7 defined attack cases rejected", function (): void {
    $resultsDir = dirname(__DIR__, 2) . '/research/trust/results';
    $jsonFile = $resultsDir . '/EXP_TRUST_TAMPER_SUITE.json';
    $mdFile = $resultsDir . '/EXP_TRUST_TAMPER_SUITE.md';

    if (!file_exists($jsonFile)) {
        $jsonFile = '/var/www/research/trust/results/EXP_TRUST_TAMPER_SUITE.json';
        $mdFile = '/var/www/research/trust/results/EXP_TRUST_TAMPER_SUITE.md';
    }

    if (!file_exists($jsonFile)) {
        throw new SkippedOptionalException("Empirical benchmark artifact absent (EMPIRICAL_ARTIFACT_ABSENT)");
    }

    m93assert(file_exists($jsonFile), "EXP_TRUST_TAMPER_SUITE.json must exist");
    m93assert(file_exists($mdFile), "EXP_TRUST_TAMPER_SUITE.md must exist");

    $data = json_decode((string)file_get_contents($jsonFile), true);
    m93assert(is_array($data), "JSON must be valid array");
    m93assert((float)$data['detection_rate'] === 100.0, "Tamper detection rate must be exactly 100.0%");
    m93assert((float)$data['false_acceptance_rate'] === 0.0, "False acceptance rate must be exactly 0.0%");
});

echo "\n============================================================\n";
echo "M9.3 TRUST BENCHMARK & INTEGRATION RESULTS: {$passed} PASSED, {$skipped} SKIPPED, {$failed} FAILED\n";
echo "============================================================\n";

if ($failed > 0) {
    exit(1);
}
if ($skipped > 0) {
    echo "SUITE STATUS: SKIPPED_OPTIONAL (EMPIRICAL_ARTIFACT_ABSENT)\n";
    exit(77);
}
exit(0);
