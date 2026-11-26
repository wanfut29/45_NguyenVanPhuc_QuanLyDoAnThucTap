<?php

declare(strict_types=1);

/**
 * tests/test_replay_verification_negative.php
 *
 * Dedicated regression test suite reproducing and verifying persistent replay protection
 * in FinalizeTrustIssuanceService and OpenSslRfc3161Provider:
 * 1. Tampered DER with recomputed response_token_sha256 -> rejected (STORED_EVIDENCE_INVALID)
 * 2. DER signed by wrong/untrusted CA -> rejected (STORED_EVIDENCE_INVALID)
 * 3. Fake status=VERIFIED with missing DER -> rejected (STORED_EVIDENCE_INVALID)
 * 4. Fake status=VERIFIED with missing evidence -> rejected (STORED_EVIDENCE_INVALID)
 * 5. Changed academic claims -> rejected (STORED_EVIDENCE_BINDING_MISMATCH)
 * 6. Changed credential identity fields -> rejected (STORED_EVIDENCE_BINDING_MISMATCH)
 * 7. Authentic untampered replay -> accepted (ALREADY_ISSUED)
 *
 * Directly addresses independent audit requirement: Item 2 from REVIEW.md.
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../modules/Trust/Domain/Port/CanonicalizerInterface.php';
require_once __DIR__ . '/../modules/Trust/Domain/Port/CredentialSignerInterface.php';
require_once __DIR__ . '/../modules/Trust/Domain/Port/CredentialSignatureVerifierInterface.php';
require_once __DIR__ . '/../modules/Trust/Domain/Port/FinalizedAcademicFactReaderInterface.php';
require_once __DIR__ . '/../modules/Trust/Domain/Port/TrustedTimestampPortInterface.php';
require_once __DIR__ . '/../modules/Trust/Domain/Port/TsaRecordRepositoryInterface.php';
require_once __DIR__ . '/../modules/Trust/Domain/Port/TsaRecordEvidenceReaderInterface.php';
require_once __DIR__ . '/../modules/Trust/Domain/Port/Rfc3161TransportInterface.php';
require_once __DIR__ . '/../modules/Trust/Domain/Model/FinalizedAcademicFact.php';
require_once __DIR__ . '/../modules/Trust/Domain/Model/TimestampEvidence.php';
require_once __DIR__ . '/../modules/Trust/Domain/Model/TimestampTarget.php';
require_once __DIR__ . '/../modules/Trust/Domain/Model/TimestampVerificationStatus.php';
require_once __DIR__ . '/../modules/Trust/Domain/Model/Rfc3161TransportResponse.php';
require_once __DIR__ . '/../modules/Trust/Application/IssueCredential.php';
require_once __DIR__ . '/../modules/Trust/Application/VerifyCredential.php';
require_once __DIR__ . '/../modules/Trust/Application/TimestampCredential.php';
require_once __DIR__ . '/../modules/Trust/Application/FinalizeTrustIssuanceService.php';
require_once __DIR__ . '/../modules/Trust/Infrastructure/Canonicalization/Rfc8785Canonicalizer.php';
require_once __DIR__ . '/../modules/Trust/Infrastructure/Timestamp/OpenSslRfc3161Provider.php';

use SmartThesis\Modules\Trust\Application\FinalizeTrustIssuanceService;
use SmartThesis\Modules\Trust\Application\IssueCredential;
use SmartThesis\Modules\Trust\Application\TimestampCredential;
use SmartThesis\Modules\Trust\Application\VerifyCredential;
use SmartThesis\Modules\Trust\Domain\Model\FinalizedAcademicFact;
use SmartThesis\Modules\Trust\Domain\Model\Rfc3161TransportResponse;
use SmartThesis\Modules\Trust\Domain\Model\TimestampEvidence;
use SmartThesis\Modules\Trust\Domain\Model\TimestampVerificationStatus;
use SmartThesis\Modules\Trust\Domain\Port\CanonicalizerInterface;
use SmartThesis\Modules\Trust\Domain\Port\CredentialSignatureVerifierInterface;
use SmartThesis\Modules\Trust\Domain\Port\CredentialSignerInterface;
use SmartThesis\Modules\Trust\Domain\Port\FinalizedAcademicFactReaderInterface;
use SmartThesis\Modules\Trust\Domain\Port\Rfc3161TransportInterface;
use SmartThesis\Modules\Trust\Domain\Port\TsaRecordEvidenceReaderInterface;
use SmartThesis\Modules\Trust\Domain\Port\TsaRecordRepositoryInterface;
use SmartThesis\Modules\Trust\Domain\Port\TrustedTimestampPortInterface;
use SmartThesis\Modules\Trust\Infrastructure\Canonicalization\Rfc8785Canonicalizer;
use SmartThesis\Modules\Trust\Infrastructure\Timestamp\OpenSslRfc3161Provider;

echo "============================================================\n";
echo " PERSISTENT REPLAY NEGATIVE VERIFICATION & CMS REGRESSION\n";
echo "============================================================\n";

$passed = 0;
$failed = 0;

function replayTest(string $name, callable $fn): void
{
    global $passed, $failed;
    try {
        $fn();
        echo "  [PASS] {$name}\n";
        $passed++;
    } catch (Throwable $e) {
        echo "  [FAIL] {$name}: " . $e->getMessage() . "\n";
        $failed++;
    }
}

function replayAssert(bool $condition, string $msg): void
{
    if (!$condition) {
        throw new RuntimeException($msg);
    }
}

// ---------------------------------------------------------------------
// OpenSSL Test Harness Helper for Live Cryptographic Verification
// ---------------------------------------------------------------------
function replayCreateTsa(string $root, string $name): array
{
    $dir = $root . '/' . $name;
    mkdir($dir . '/certs', 0700, true);
    file_put_contents($dir . '/serial', "01\n");
    file_put_contents($dir . '/index.txt', '');

    $caKey = $dir . '/ca.key';
    $caCert = $dir . '/ca.crt';
    $tsaKey = $dir . '/tsa.key';
    $tsaCsr = $dir . '/tsa.csr';
    $tsaCert = $dir . '/tsa.crt';

    file_put_contents($dir . '/ca.cnf', <<<CONF
[ req ]
distinguished_name = req_dn
x509_extensions = v3_ca
prompt = no
[ req_dn ]
CN = Test Root CA {$name}
[ v3_ca ]
basicConstraints = critical,CA:TRUE
keyUsage = critical,keyCertSign,cRLSign
subjectKeyIdentifier = hash
CONF);

    exec("openssl genpkey -algorithm RSA -pkeyopt rsa_keygen_bits:2048 -out " . escapeshellarg($caKey));
    exec("openssl req -new -x509 -days 7 -key " . escapeshellarg($caKey) . " -config " . escapeshellarg($dir . '/ca.cnf') . " -out " . escapeshellarg($caCert));

    file_put_contents($dir . '/csr.cnf', <<<CONF
[ req ]
distinguished_name = req_dn
prompt = no
[ req_dn ]
CN = Test TSA {$name}
CONF);

    exec("openssl genpkey -algorithm RSA -pkeyopt rsa_keygen_bits:2048 -out " . escapeshellarg($tsaKey));
    exec("openssl req -new -key " . escapeshellarg($tsaKey) . " -config " . escapeshellarg($dir . '/csr.cnf') . " -out " . escapeshellarg($tsaCsr));

    file_put_contents($dir . '/ext.cnf', <<<CONF
basicConstraints = critical,CA:FALSE
keyUsage = critical,digitalSignature
extendedKeyUsage = critical,timeStamping
subjectKeyIdentifier = hash
authorityKeyIdentifier = keyid,issuer
CONF);

    exec("openssl x509 -req -days 7 -in " . escapeshellarg($tsaCsr) . " -CA " . escapeshellarg($caCert) . " -CAkey " . escapeshellarg($caKey) . " -extfile " . escapeshellarg($dir . '/ext.cnf') . " -out " . escapeshellarg($tsaCert));

    file_put_contents($dir . '/tsa.cnf', <<<CONF
[ tsa ]
default_tsa = tsa_config
[ tsa_config ]
dir = {$dir}
serial = \$dir/serial
crypto_device = builtin
signer_cert = {$tsaCert}
certs = {$caCert}
signer_key = {$tsaKey}
signer_digest = sha256
default_policy = 1.2.3.4.5
other_policies = 1.2.3.4.5
digests = sha256
accuracy = secs:1
ordering = yes
tsa_name = yes
ess_cert_id_alg = sha256
ess_cert_id_chain = no
CONF);

    return [
        'dir' => $dir,
        'ca' => $caCert,
        'cert' => $tsaCert,
        'key' => $tsaKey,
        'cnf' => $dir . '/tsa.cnf',
    ];
}

function replaySignTimestamp(array $tsa, string $digestHex): string
{
    $tempDir = sys_get_temp_dir() . '/rep_ts_' . bin2hex(random_bytes(8));
    mkdir($tempDir, 0700, true);
    $query = $tempDir . '/query.tsq';
    $reply = $tempDir . '/reply.tsr';

    exec("openssl ts -query -digest " . escapeshellarg($digestHex) . " -sha256 -cert -out " . escapeshellarg($query));
    exec("openssl ts -reply -config " . escapeshellarg($tsa['cnf']) . " -queryfile " . escapeshellarg($query) . " -out " . escapeshellarg($reply));

    $der = (string)file_get_contents($reply);
    @unlink($query);
    @unlink($reply);
    @rmdir($tempDir);
    return $der;
}

$fixtureRoot = sys_get_temp_dir() . '/rep_fixture_' . bin2hex(random_bytes(8));
mkdir($fixtureRoot, 0700, true);

$primaryTsa = replayCreateTsa($fixtureRoot, 'primary');
$rogueTsa = replayCreateTsa($fixtureRoot, 'rogue');

$testTransport = new class implements Rfc3161TransportInterface {
    public function exchange(string $requestDer): Rfc3161TransportResponse {
        return new Rfc3161TransportResponse(503, '', '');
    }
};

$provider = new OpenSslRfc3161Provider($testTransport, $primaryTsa['ca']);
$canonicalizer = new Rfc8785Canonicalizer();

// ---------------------------------------------------------------------
// SUITE 1: OpenSslRfc3161Provider::verifyResponseDer Direct Verification
// ---------------------------------------------------------------------

$sampleDigest = hash('sha256', 'academic_thesis_sample_credential_data_2026');
$authenticDer = replaySignTimestamp($primaryTsa, $sampleDigest);
$rogueDer = replaySignTimestamp($rogueTsa, $sampleDigest);

replayTest('DER-01: Authentic response signed by trusted CA passes verifyResponseDer', function () use ($provider, $authenticDer, $sampleDigest) {
    replayAssert($provider->verifyResponseDer($authenticDer, $sampleDigest) === true, 'Authentic DER must verify successfully');
});

replayTest('DER-02: Tampered response DER byte rejected by verifyResponseDer', function () use ($provider, $authenticDer, $sampleDigest) {
    $tampered = $authenticDer;
    $tampered[strlen($tampered) - 10] = chr(ord($tampered[strlen($tampered) - 10]) ^ 0xFF);
    replayAssert($provider->verifyResponseDer($tampered, $sampleDigest) === false, 'Tampered DER must fail verifyResponseDer');
});

replayTest('DER-03: Response signed by rogue/untrusted CA rejected by verifyResponseDer', function () use ($provider, $rogueDer, $sampleDigest) {
    replayAssert($provider->verifyResponseDer($rogueDer, $sampleDigest) === false, 'Rogue CA DER must fail verifyResponseDer');
});

replayTest('DER-04: Authentic response checked against wrong imprint rejected by verifyResponseDer', function () use ($provider, $authenticDer) {
    $wrongImprint = hash('sha256', 'completely_different_claim_hash');
    replayAssert($provider->verifyResponseDer($authenticDer, $wrongImprint) === false, 'Wrong imprint must fail verifyResponseDer');
});

replayTest('DER-05: Empty or oversized response rejected by verifyResponseDer', function () use ($provider, $sampleDigest) {
    replayAssert($provider->verifyResponseDer('', $sampleDigest) === false, 'Empty DER must fail');
    replayAssert($provider->verifyResponseDer(str_repeat('A', 33000), $sampleDigest) === false, 'Oversized DER must fail');
});

// ---------------------------------------------------------------------
// SUITE 2: FinalizeTrustIssuanceService Persistent Replay Hardening
// ---------------------------------------------------------------------

class ReplayMockSigner implements CredentialSignerInterface, CredentialSignatureVerifierInterface {
    public function sign(string $payload): string { return hash('sha256', 'signed:' . $payload); }
    public function getAlgorithm(): string { return 'mock_sha256'; }
    public function getVerificationKeyId(): string { return 'test_key_01'; }
    public function getPublicKey(): string { return 'test_public_key'; }
    public function verify(string $payload, string $signature, ?string $publicKey = null): bool {
        return hash_equals(hash('sha256', 'signed:' . $payload), $signature);
    }
    public function verifySignature(string $payload, string $signature, string $algorithm, string $keyId): bool {
        return $this->verify($payload, $signature);
    }
    public function getVerificationAlgorithm(): string { return 'mock_sha256'; }
}

class ReplayMockFactReader implements FinalizedAcademicFactReaderInterface {
    public array $facts = [];
    public function findEligibleFact(string $credentialType, string $coreRecordRef): ?FinalizedAcademicFact {
        return $this->facts[$coreRecordRef] ?? null;
    }
}

class ReplayMockTsaRepo implements TsaRecordRepositoryInterface, TsaRecordEvidenceReaderInterface {
    public array $records = [];
    public function acquireLock(int $registrationId, int $timeoutSeconds = 10): bool { return true; }
    public function releaseLock(int $registrationId): void {}
    public function existsForRegistration(int $registrationId): bool { return isset($this->records[$registrationId]); }
    public function saveRecord(int $registrationId, string $fileHash, string $token, string $sig): void {
        $this->records[$registrationId] = [
            'registration_id' => $registrationId,
            'file_hash' => $fileHash,
            'timestamp_token' => $token,
            'proof_signature' => $sig,
        ];
    }
    public function findRecordForRegistration(int $registrationId): ?array {
        return $this->records[$registrationId] ?? null;
    }
}

$signer = new ReplayMockSigner();
$factReader = new ReplayMockFactReader();
$issuerId = 'https://smartthesis.test/issuers/test';
$issueService = new IssueCredential($factReader, $canonicalizer, $signer, $issuerId);
$verifyService = new VerifyCredential($canonicalizer, $signer, $issuerId);
$timestampCredential = new TimestampCredential($verifyService, $canonicalizer, $provider);

$regId = 101;
$academicFact = new FinalizedAcademicFact(
    'urn:smart-thesis:academic-fact:hmac-sha256:' . hash('sha256', 'registration:' . $regId),
    'urn:smart-thesis:subject:hmac-sha256:' . hash('sha256', 'student:' . $regId),
    FinalizedAcademicFact::TYPE_THESIS_COMPLETION,
    ['completion_status' => 'COMPLETED', 'track' => 'THESIS']
);
$factReader->facts[(string)$regId] = $academicFact;

// Generate canonical credential
$issueResult = $issueService->issue(FinalizedAcademicFact::TYPE_THESIS_COMPLETION, (string)$regId, '2026-10-31T12:00:00Z');
replayAssert($issueResult['success'] === true, 'Credential issued');
$signedCredential = $issueResult['credential'];

// Compute target digest
$target = SmartThesis\Modules\Trust\Domain\Model\TimestampTarget::fromUntrustedInput($signedCredential, TimestampCredential::TARGET_VERSION);
$targetDigest = $target->computeDigest($canonicalizer);

// Sign authentic DER timestamp using primary test TSA
$realDer = replaySignTimestamp($primaryTsa, $targetDigest);
$realDerB64 = base64_encode($realDer);
$realTokenSha = hash('sha256', $realDer);

$validEvidence = [
    'target_version' => TimestampCredential::TARGET_VERSION,
    'digest_algorithm' => 'sha256',
    'message_imprint' => $targetDigest,
    'serial_number' => '01',
    'pki_status' => 'granted',
    'policy_oid' => '1.2.3.4.5',
    'gen_time' => '2026-10-31T12:00:00Z',
    'tsa_subject' => 'CN=Test TSA primary',
    'certificate_fingerprint_sha256' => strtoupper(hash('sha256', (string)file_get_contents($primaryTsa['cert']))),
    'raw_response_base64' => $realDerB64,
    'response_token_sha256' => $realTokenSha,
    'openssl_version' => 'OpenSSL Test 3.x',
    'verification_status' => TimestampVerificationStatus::VERIFIED->value,
];

// Helper to seed stored record
$seedStoredRecord = function (ReplayMockTsaRepo $repo, int $id, array $cred, array $evidence, string $status = 'VERIFIED') use ($targetDigest): void {
    $tokenData = [
        'format' => 'TR02I_V1',
        'credential' => $cred,
        'envelope' => $cred['envelope'],
        'status' => $status,
        'evidence' => $evidence,
    ];
    $repo->saveRecord($id, $targetDigest, json_encode($tokenData, JSON_THROW_ON_ERROR), $cred['envelope']['signature']);
};

// Case 1: Tampered DER with recomputed response_token_sha256
replayTest('REPLAY-01: Tampered DER with recomputed response_token_sha256 is rejected as STORED_EVIDENCE_INVALID', function () use ($issueService, $timestampCredential, $verifyService, $signedCredential, $validEvidence, $regId, $seedStoredRecord) {
    $repo = new ReplayMockTsaRepo();
    $tamperedEvidence = $validEvidence;
    $raw = base64_decode($validEvidence['raw_response_base64']);
    $raw[strlen($raw) - 10] = chr(ord($raw[strlen($raw) - 10]) ^ 0xAA);
    $tamperedEvidence['raw_response_base64'] = base64_encode($raw);
    $tamperedEvidence['response_token_sha256'] = hash('sha256', $raw); // Recomputed hash!

    $seedStoredRecord($repo, $regId, $signedCredential, $tamperedEvidence, 'VERIFIED');
    $service = new FinalizeTrustIssuanceService($issueService, $timestampCredential, $repo, $verifyService);

    $res = $service->execute($regId);
    replayAssert($res['success'] === false, 'Tampered DER replay must fail');
    replayAssert($res['status'] === 'STORED_EVIDENCE_INVALID', 'Must return STORED_EVIDENCE_INVALID, got: ' . $res['status']);
});

// Case 2: Stored DER signed by wrong / untrusted CA
replayTest('REPLAY-02: Stored DER signed by rogue/untrusted CA is rejected as STORED_EVIDENCE_INVALID', function () use ($issueService, $timestampCredential, $verifyService, $signedCredential, $validEvidence, $rogueDer, $regId, $seedStoredRecord) {
    $repo = new ReplayMockTsaRepo();
    $rogueEvidence = $validEvidence;
    $rogueEvidence['raw_response_base64'] = base64_encode($rogueDer);
    $rogueEvidence['response_token_sha256'] = hash('sha256', $rogueDer);

    $seedStoredRecord($repo, $regId, $signedCredential, $rogueEvidence, 'VERIFIED');
    $service = new FinalizeTrustIssuanceService($issueService, $timestampCredential, $repo, $verifyService);

    $res = $service->execute($regId);
    replayAssert($res['success'] === false, 'Rogue CA DER replay must fail');
    replayAssert($res['status'] === 'STORED_EVIDENCE_INVALID', 'Must return STORED_EVIDENCE_INVALID, got: ' . $res['status']);
});

// Case 3: Fake status=VERIFIED with missing DER
replayTest('REPLAY-03: Fake status=VERIFIED with missing DER is rejected as STORED_EVIDENCE_INVALID', function () use ($issueService, $timestampCredential, $verifyService, $signedCredential, $validEvidence, $regId, $seedStoredRecord) {
    $repo = new ReplayMockTsaRepo();
    $fakeEvidence = $validEvidence;
    unset($fakeEvidence['raw_response_base64']);

    $seedStoredRecord($repo, $regId, $signedCredential, $fakeEvidence, 'VERIFIED');
    $service = new FinalizeTrustIssuanceService($issueService, $timestampCredential, $repo, $verifyService);

    $res = $service->execute($regId);
    replayAssert($res['success'] === false, 'Missing DER must fail');
    replayAssert($res['status'] === 'STORED_EVIDENCE_INVALID', 'Must return STORED_EVIDENCE_INVALID, got: ' . $res['status']);
});

// Case 4: Fake status=VERIFIED with missing evidence array
replayTest('REPLAY-04: Fake status=VERIFIED with missing evidence array is rejected as STORED_EVIDENCE_INVALID', function () use ($issueService, $timestampCredential, $verifyService, $signedCredential, $targetDigest, $regId) {
    $repo = new ReplayMockTsaRepo();
    $tokenData = [
        'format' => 'TR02I_V1',
        'credential' => $signedCredential,
        'envelope' => $signedCredential['envelope'],
        'status' => 'VERIFIED',
    ];
    $repo->saveRecord($regId, $targetDigest, json_encode($tokenData, JSON_THROW_ON_ERROR), $signedCredential['envelope']['signature']);
    $service = new FinalizeTrustIssuanceService($issueService, $timestampCredential, $repo, $verifyService);

    $res = $service->execute($regId);
    replayAssert($res['success'] === false, 'Missing evidence array must fail');
    replayAssert($res['status'] === 'STORED_EVIDENCE_INVALID', 'Must return STORED_EVIDENCE_INVALID, got: ' . $res['status']);
});

$buildValidCredential = function (array $payload) use ($signer, $canonicalizer, $issuerId): array {
    $canonicalPayload = $canonicalizer->canonicalize($payload);
    $issuedAt = $payload['issued_at'];
    $protected = [
        'algorithm' => $signer->getAlgorithm(),
        'issuer_id' => $issuerId,
        'key_id' => $signer->getVerificationKeyId(),
        'payload_hash' => hash('sha256', $canonicalPayload),
        'payload_version' => IssueCredential::CANONICAL_PAYLOAD_VERSION,
        'signed_at' => $issuedAt,
    ];
    $signatureInput = IssueCredential::SIGNATURE_CONTEXT . "\n"
        . $canonicalizer->canonicalize([
            'payload' => $payload,
            'protected' => $protected,
        ]);
    $envelope = $protected;
    $envelope['signature'] = $signer->sign($signatureInput);
    return ['payload' => $payload, 'envelope' => $envelope];
};

// Case 5: Changed academic claims in stored credential
replayTest('REPLAY-05: Changed academic claims in stored credential rejected as STORED_EVIDENCE_BINDING_MISMATCH', function () use ($issueService, $timestampCredential, $verifyService, $signedCredential, $validEvidence, $buildValidCredential, $canonicalizer, $primaryTsa, $regId) {
    $repo = new ReplayMockTsaRepo();
    $alteredPayload = $signedCredential['payload'];
    $alteredPayload['academic_claims'] = ['completion_status' => 'COMPLETED', 'track' => 'INTERNSHIP'];
    $alteredCredential = $buildValidCredential($alteredPayload);

    $alteredTarget = SmartThesis\Modules\Trust\Domain\Model\TimestampTarget::fromUntrustedInput($alteredCredential, TimestampCredential::TARGET_VERSION);
    $alteredDigest = $alteredTarget->computeDigest($canonicalizer);
    $alteredDer = replaySignTimestamp($primaryTsa, $alteredDigest);

    $alteredEvidence = $validEvidence;
    $alteredEvidence['message_imprint'] = $alteredDigest;
    $alteredEvidence['raw_response_base64'] = base64_encode($alteredDer);
    $alteredEvidence['response_token_sha256'] = hash('sha256', $alteredDer);

    $tokenData = [
        'format' => 'TR02I_V1',
        'credential' => $alteredCredential,
        'envelope' => $alteredCredential['envelope'],
        'status' => 'VERIFIED',
        'evidence' => $alteredEvidence,
    ];
    $repo->saveRecord($regId, $alteredDigest, json_encode($tokenData, JSON_THROW_ON_ERROR), $alteredCredential['envelope']['signature']);

    $service = new FinalizeTrustIssuanceService($issueService, $timestampCredential, $repo, $verifyService);
    $res = $service->execute($regId);
    replayAssert($res['success'] === false, 'Changed academic claims must fail');
    replayAssert($res['status'] === 'STORED_EVIDENCE_BINDING_MISMATCH', 'Must return STORED_EVIDENCE_BINDING_MISMATCH, got: ' . $res['status']);
});

// Case 6: Changed subject_ref in stored credential
replayTest('REPLAY-06: Changed subject_ref in stored credential rejected as STORED_EVIDENCE_BINDING_MISMATCH', function () use ($issueService, $timestampCredential, $verifyService, $signedCredential, $validEvidence, $buildValidCredential, $canonicalizer, $primaryTsa, $regId) {
    $repo = new ReplayMockTsaRepo();
    $alteredPayload = $signedCredential['payload'];
    $alteredPayload['subject_ref'] = 'urn:smart-thesis:subject:hmac-sha256:' . hash('sha256', 'student:foreign_999');
    $alteredCredential = $buildValidCredential($alteredPayload);

    $alteredTarget = SmartThesis\Modules\Trust\Domain\Model\TimestampTarget::fromUntrustedInput($alteredCredential, TimestampCredential::TARGET_VERSION);
    $alteredDigest = $alteredTarget->computeDigest($canonicalizer);
    $alteredDer = replaySignTimestamp($primaryTsa, $alteredDigest);

    $alteredEvidence = $validEvidence;
    $alteredEvidence['message_imprint'] = $alteredDigest;
    $alteredEvidence['raw_response_base64'] = base64_encode($alteredDer);
    $alteredEvidence['response_token_sha256'] = hash('sha256', $alteredDer);

    $tokenData = [
        'format' => 'TR02I_V1',
        'credential' => $alteredCredential,
        'envelope' => $alteredCredential['envelope'],
        'status' => 'VERIFIED',
        'evidence' => $alteredEvidence,
    ];
    $repo->saveRecord($regId, $alteredDigest, json_encode($tokenData, JSON_THROW_ON_ERROR), $alteredCredential['envelope']['signature']);

    $service = new FinalizeTrustIssuanceService($issueService, $timestampCredential, $repo, $verifyService);
    $res = $service->execute($regId);
    replayAssert($res['success'] === false, 'Changed subject_ref must fail');
    replayAssert($res['status'] === 'STORED_EVIDENCE_BINDING_MISMATCH', 'Must return STORED_EVIDENCE_BINDING_MISMATCH, got: ' . $res['status']);
});

// Case 7: Authentic, untampered stored evidence replay accepted
replayTest('REPLAY-07: Authentic untampered stored evidence accepted as ALREADY_ISSUED', function () use ($issueService, $timestampCredential, $verifyService, $signedCredential, $validEvidence, $regId, $seedStoredRecord) {
    $repo = new ReplayMockTsaRepo();
    $seedStoredRecord($repo, $regId, $signedCredential, $validEvidence, 'VERIFIED');
    $service = new FinalizeTrustIssuanceService($issueService, $timestampCredential, $repo, $verifyService);

    $res = $service->execute($regId);
    replayAssert($res['success'] === true, 'Authentic replay must succeed');
    replayAssert($res['status'] === 'ALREADY_ISSUED', 'Must return ALREADY_ISSUED, got: ' . $res['status']);
    replayAssert($res['timestamp_status'] === 'VERIFIED', 'Timestamp status must be VERIFIED');
});

// ---------------------------------------------------------------------
// Cleanup Fixture Tree
// ---------------------------------------------------------------------
exec("rm -rf " . escapeshellarg($fixtureRoot));

echo "============================================================\n";
echo "REPLAY NEGATIVE RESULTS: {$passed} PASSED, {$failed} FAILED\n";
echo "============================================================\n";

if ($failed > 0) {
    exit(1);
}
