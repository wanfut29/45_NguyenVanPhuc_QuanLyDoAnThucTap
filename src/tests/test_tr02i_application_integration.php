<?php

declare(strict_types=1);

require_once __DIR__ . '/../modules/Trust/Domain/Port/TsaRecordRepositoryInterface.php';
require_once __DIR__ . '/../modules/Trust/Domain/Port/CanonicalizerInterface.php';
require_once __DIR__ . '/../modules/Trust/Domain/Port/CredentialSignerInterface.php';
require_once __DIR__ . '/../modules/Trust/Domain/Port/CredentialSignatureVerifierInterface.php';
require_once __DIR__ . '/../modules/Trust/Domain/Port/FinalizedAcademicFactReaderInterface.php';
require_once __DIR__ . '/../modules/Trust/Domain/Port/TrustedTimestampPortInterface.php';
require_once __DIR__ . '/../modules/Trust/Domain/Model/FinalizedAcademicFact.php';
require_once __DIR__ . '/../modules/Trust/Domain/Model/TimestampTarget.php';
require_once __DIR__ . '/../modules/Trust/Domain/Model/TimestampEvidence.php';
require_once __DIR__ . '/../modules/Trust/Domain/Model/TimestampVerificationStatus.php';
require_once __DIR__ . '/../modules/Trust/Application/TimestampCredential.php';
require_once __DIR__ . '/../modules/Trust/Application/IssueCredential.php';
require_once __DIR__ . '/../modules/Trust/Application/VerifyCredential.php';
require_once __DIR__ . '/../modules/Trust/Application/FinalizeTrustIssuanceService.php';

use SmartThesis\Modules\Trust\Application\FinalizeTrustIssuanceService;
use SmartThesis\Modules\Trust\Application\IssueCredential;
use SmartThesis\Modules\Trust\Application\TimestampCredential;
use SmartThesis\Modules\Trust\Application\VerifyCredential;
use SmartThesis\Modules\Trust\Domain\Port\TsaRecordRepositoryInterface;
use SmartThesis\Modules\Trust\Domain\Port\CanonicalizerInterface;
use SmartThesis\Modules\Trust\Domain\Port\CredentialSignerInterface;
use SmartThesis\Modules\Trust\Domain\Port\FinalizedAcademicFactReaderInterface;
use SmartThesis\Modules\Trust\Domain\Port\TrustedTimestampPortInterface;
use SmartThesis\Modules\Trust\Domain\Port\CredentialSignatureVerifierInterface;
use SmartThesis\Modules\Trust\Domain\Model\FinalizedAcademicFact;
use SmartThesis\Modules\Trust\Domain\Model\TimestampEvidence;

$passed = 0;
$failed = 0;

function tr02iTest(string $name, callable $test): void
{
    global $passed, $failed;
    try {
        $test();
        echo '  [PASS] ' . $name . PHP_EOL;
        $passed++;
    } catch (Throwable $error) {
        echo '  [FAIL] ' . $name . ': ' . $error->getMessage() . PHP_EOL;
        $failed++;
    }
}

function tr02iAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

class MockCanonicalizer implements CanonicalizerInterface {
    public function canonicalize(array $payload): string { return json_encode($payload); }
    public function hash(array $payload): string { return hash('sha256', json_encode($payload)); }
}

class MockSigner implements CredentialSignerInterface, CredentialSignatureVerifierInterface {
    public function sign(string $payload): string { return 'mock_signature'; }
    public function getAlgorithm(): string { return 'mock_algo'; }
    public function getVerificationKeyId(): string { return 'mock_key'; }
    public function getPublicKey(): string { return 'mock_public_key'; }
    public function verify(string $payload, string $signature, ?string $publicKey = null): bool { return true; }
    public function verifySignature(string $payload, string $signature, string $algorithm, string $keyId): bool { return true; }
    public function getVerificationAlgorithm(): string { return 'mock_algo'; }
}

class MockFactReader implements FinalizedAcademicFactReaderInterface {
    public function __construct(public bool $shouldFind) {}
    public function findEligibleFact(string $credentialType, string $coreRecordRef): ?FinalizedAcademicFact {
        if (!$this->shouldFind) return null;
        return new FinalizedAcademicFact(
            'urn:smart-thesis:academic-fact:123',
            'urn:smart-thesis:subject:456',
            FinalizedAcademicFact::TYPE_THESIS_COMPLETION,
            ['completion_status' => 'COMPLETED', 'track' => 'THESIS']
        );
    }
}

class MockTimestampPort implements TrustedTimestampPortInterface {
    public function __construct(public bool $shouldSucceed) {}
    public function timestampSha256(string $messageImprintHex, string $targetVersion): TimestampEvidence {
        if (!$this->shouldSucceed) throw new RuntimeException("TSA Error");
        return new TimestampEvidence(
            $targetVersion,
            'sha256',
            $messageImprintHex,
            '1234567890',
            'granted',
            '1.2.3.4.5',
            '2026-01-01T00:00:00Z',
            '/CN=Mock TSA',
            strtoupper(hash('sha256', 'mock_cert')),
            'bW9ja19yYXdfcmVzcG9uc2U=',
            'OpenSSL Mock 1.1.1',
            SmartThesis\Modules\Trust\Domain\Model\TimestampVerificationStatus::VERIFIED
        );
    }
    public function verifyResponseDer(string $rawResponseDer, string $expectedMessageImprintHex): bool {
        return $this->shouldSucceed && $rawResponseDer === 'mock_raw_response';
    }
}

class MockTsaRepo implements TsaRecordRepositoryInterface {
    public array $records = [];
    public bool $throwOnSave = false;
    
    public function saveRecord(int $registrationId, string $fileHash, string $timestampToken, string $proofSignature): void {
        if ($this->throwOnSave) {
            throw new RuntimeException("DB Error");
        }
        $this->records[$registrationId] = [
            'fileHash' => $fileHash,
            'timestampToken' => $timestampToken,
            'proofSignature' => $proofSignature
        ];
    }

    public function existsForRegistration(int $registrationId): bool {
        return isset($this->records[$registrationId]);
    }

    public function acquireLock(int $registrationId, int $timeoutSeconds = 10): bool {
        return true;
    }

    public function releaseLock(int $registrationId): void {
    }
}

echo "=== TR02I Application Integration Tests ===" . PHP_EOL;

function createService(bool $factFound, bool $tsaSuccess, MockTsaRepo $repo): FinalizeTrustIssuanceService {
    $canon = new MockCanonicalizer();
    $signer = new MockSigner();
    $issue = new IssueCredential(new MockFactReader($factFound), $canon, $signer, 'issuer');
    $verify = new VerifyCredential($canon, $signer, 'issuer');
    $tsa = new TimestampCredential($verify, $canon, new MockTimestampPort($tsaSuccess));
    return new FinalizeTrustIssuanceService($issue, $tsa, $repo);
}

tr02iTest("Idempotency: Do not issue again if already recorded", function() {
    $repo = new MockTsaRepo();
    $repo->records[123] = true;
    
    $service = createService(true, true, $repo);
    $result = $service->execute(123);
    
    tr02iAssert($result['success'] === true, "Should return success true");
    tr02iAssert($result['status'] === 'ALREADY_ISSUED', "Status should be ALREADY_ISSUED");
});

tr02iTest("Fail-open: If TSA is unavailable, it still saves credential and returns success", function() {
    $repo = new MockTsaRepo();
    
    $service = createService(true, false, $repo);
    $result = $service->execute(123);
    
    tr02iAssert($result['success'] === true, "Should return success true even if TSA fails");
    tr02iAssert($result['status'] === 'ISSUED_TIMESTAMP_UNAVAILABLE', "Status should indicate TSA failure");
    
    tr02iAssert(isset($repo->records[123]), "Record should be saved");
    $tokenData = json_decode($repo->records[123]['timestampToken'], true);
    tr02iAssert($tokenData['status'] === 'UNAVAILABLE', "Token status should be UNAVAILABLE");
    tr02iAssert($repo->records[123]['proofSignature'] === 'mock_signature', "Signature should be saved");
});

tr02iTest("Success: If TSA is available, it saves evidence and returns success", function() {
    $repo = new MockTsaRepo();
    
    $service = createService(true, true, $repo);
    $result = $service->execute(124);
    
    tr02iAssert($result['success'] === true, "Should return success true");
    tr02iAssert($result['status'] === 'ISSUED_AND_TIMESTAMPED', "Status should indicate success");
    
    $tokenData = json_decode($repo->records[124]['timestampToken'], true);
    tr02iAssert($tokenData['status'] === 'VERIFIED', "Token status should be VERIFIED");
    tr02iAssert(isset($tokenData['evidence']), "Token should contain evidence");
});

tr02iTest("DB failure does not crash the application", function() {
    $repo = new MockTsaRepo();
    $repo->throwOnSave = true; // DB fails
    
    $service = createService(true, true, $repo);
    $result = $service->execute(125);
    
    tr02iAssert($result['success'] === false, "Should return success false");
    tr02iAssert($result['status'] === 'DB_PERSISTENCE_FAILED', "Status should indicate DB failure");
});

echo PHP_EOL;
echo "Tests Passed: $passed" . PHP_EOL;
echo "Tests Failed: $failed" . PHP_EOL;

exit($failed > 0 ? 1 : 0);
