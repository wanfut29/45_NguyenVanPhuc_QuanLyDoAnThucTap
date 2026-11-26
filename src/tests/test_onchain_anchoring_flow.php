<?php
declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use SmartThesis\Modules\Trust\Presentation\TrustBridge;
use SmartThesis\Modules\Profile\Presentation\AcademicCredentialBridge;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

$passed = 0;
$total = 0;

function check(string $label, bool $condition): void {
    global $passed, $total;
    $total++;
    if ($condition) {
        $passed++;
        echo "[PASS] " . $label . "\n";
    } else {
        echo "[FAIL] " . $label . "\n";
    }
}

echo "========================================================\n";
echo "SUITE: On-Chain Blockchain Anchoring & Provenance Verification\n";
echo "========================================================\n\n";

$db = DatabaseConnection::getInstance();

// 1. Verify existence of the 2 completed academic dossiers
$cand1 = $db->fetchOne("SELECT ac.id, ac.registration_id, ac.status, ac.verification_id, u.username, u.full_name FROM academic_credentials ac JOIN registrations r ON ac.registration_id=r.id JOIN users u ON r.student_id=u.id WHERE ac.id = 10");
$cand2 = $db->fetchOne("SELECT ac.id, ac.registration_id, ac.status, ac.verification_id, u.username, u.full_name FROM academic_credentials ac JOIN registrations r ON ac.registration_id=r.id JOIN users u ON r.student_id=u.id WHERE ac.id = 11");

check("Dossier 1 (Credential #10, Registration #764) is ACTIVE", $cand1 !== null && $cand1['status'] === 'ACTIVE');
check("Dossier 2 (Credential #11, Registration #765) is ACTIVE", $cand2 !== null && $cand2['status'] === 'ACTIVE');

// 2. Verify on-chain blockchain anchoring evidence for Credential #10
$trust10 = TrustBridge::verifyIssuedCredential("10");
check("Credential #10 local Merkle proof is LOCAL_PROOF_VALID", ($trust10['local'] ?? '') === 'LOCAL_PROOF_VALID');
check("Credential #10 blockchain status is CHAIN_ANCHOR_VERIFIED", ($trust10['chain'] ?? '') === 'CHAIN_ANCHOR_VERIFIED');
check("Credential #10 has valid Sepolia tx_hash", preg_match('/^0x[a-fA-F0-9]{64}$/D', $trust10['evidence']['tx_hash'] ?? '') === 1);
check("Credential #10 has valid Sepolia contract_address", preg_match('/^0x[a-fA-F0-9]{40}$/D', $trust10['evidence']['contract_address'] ?? '') === 1);
check("Credential #10 has positive block_number", ($trust10['evidence']['block_number'] ?? 0) > 0);
check("Credential #10 has positive gas_used", (int)($trust10['evidence']['gas_used'] ?? 0) > 0);

// 3. Verify on-chain blockchain anchoring evidence for Credential #11
$trust11 = TrustBridge::verifyIssuedCredential("11");
check("Credential #11 local Merkle proof is LOCAL_PROOF_VALID", ($trust11['local'] ?? '') === 'LOCAL_PROOF_VALID');
check("Credential #11 blockchain status is CHAIN_ANCHOR_VERIFIED", ($trust11['chain'] ?? '') === 'CHAIN_ANCHOR_VERIFIED');
check("Credential #11 has matching Merkle root in batch", ($trust11['evidence']['merkle_root'] ?? '') === ($trust10['evidence']['merkle_root'] ?? ''));

// 4. Verify public credential verification via public token
$public10 = TrustBridge::verifyPublicCredential($cand1['verification_id']);
check("Public verification for token 1 returns CHAIN_ANCHOR_VERIFIED", ($public10['chain'] ?? '') === 'CHAIN_ANCHOR_VERIFIED');
$public11 = TrustBridge::verifyPublicCredential($cand2['verification_id']);
check("Public verification for token 2 returns CHAIN_ANCHOR_VERIFIED", ($public11['chain'] ?? '') === 'CHAIN_ANCHOR_VERIFIED');

// 5. Verify Zero-PII Invariant: No names, emails, grades in on-chain commitments
$evidenceDir = getenv('TRUST_ANCHOR_EVIDENCE_DIR') ?: '';
$batchFile = $evidenceDir . '/batch-' . ($trust10['evidence']['batch_id'] ?? 103) . '.json';
check("Batch evidence journal exists", is_file($batchFile));
if (is_file($batchFile)) {
    $batchData = json_decode(file_get_contents($batchFile), true);
    $payloadStr = json_encode($batchData['canonical_payloads'] ?? []);
    check("Batch payloads contain zero student names", !str_contains($payloadStr, $cand1['full_name']) && !str_contains($payloadStr, $cand2['full_name']));
    check("Batch payloads contain zero usernames/MSSV", !str_contains($payloadStr, $cand1['username']) && !str_contains($payloadStr, $cand2['username']));
    check("Batch payloads contain opaque HMAC fact refs", str_contains($payloadStr, 'urn:smart-thesis:academic-fact:hmac-sha256:'));
}

echo "\n========================================================\n";
echo "SUMMARY: {$passed}/{$total} tests passed. (Failed: " . ($total - $passed) . ")\n";
echo "========================================================\n";

exit($passed === $total ? 0 : 1);
