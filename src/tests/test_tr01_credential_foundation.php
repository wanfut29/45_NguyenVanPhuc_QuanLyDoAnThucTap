<?php

declare(strict_types=1);

/**
 * TR01 Digital Trust Credential Foundation.
 *
 * Cryptographic evidence is local functional evidence. It does not establish
 * RFC3161 compliance, blockchain anchoring, legal ownership, or universal
 * non-repudiation.
 */

require_once __DIR__ . '/../modules/Trust/Domain/Port/CanonicalizerInterface.php';
require_once __DIR__ . '/../modules/Trust/Domain/Port/CredentialSignerInterface.php';
require_once __DIR__ . '/../modules/Trust/Domain/Port/CredentialSignatureVerifierInterface.php';
require_once __DIR__ . '/../modules/Trust/Domain/Port/FinalizedAcademicFactReaderInterface.php';
require_once __DIR__ . '/../modules/Trust/Domain/Model/FinalizedAcademicFact.php';
require_once __DIR__ . '/../modules/Trust/Infrastructure/Canonicalization/Rfc8785Canonicalizer.php';
require_once __DIR__ . '/../modules/Trust/Infrastructure/Signing/ConfiguredEd25519CredentialSigner.php';
require_once __DIR__ . '/../modules/Trust/Application/IssueCredential.php';
require_once __DIR__ . '/../modules/Trust/Application/VerifyCredential.php';

use SmartThesis\Modules\Trust\Application\IssueCredential;
use SmartThesis\Modules\Trust\Application\VerifyCredential;
use SmartThesis\Modules\Trust\Domain\Model\FinalizedAcademicFact;
use SmartThesis\Modules\Trust\Domain\Port\CredentialSignatureVerifierInterface;
use SmartThesis\Modules\Trust\Domain\Port\CredentialSignerInterface;
use SmartThesis\Modules\Trust\Domain\Port\FinalizedAcademicFactReaderInterface;
use SmartThesis\Modules\Trust\Infrastructure\Canonicalization\Rfc8785Canonicalizer;
use SmartThesis\Modules\Trust\Infrastructure\Signing\ConfiguredEd25519CredentialSigner;

$passed = 0;
$failed = 0;

function tr01Test(string $name, callable $test): void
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

function tr01Assert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function tr01ExpectThrows(callable $action, string $message): void
{
    try {
        $action();
    } catch (Throwable) {
        return;
    }

    throw new RuntimeException($message);
}

/**
 * TEST_KEY_ONLY: deterministic fixture material derived from a fixed test seed.
 * It is never loaded by runtime configuration or shipped as a production key.
 *
 * @return array{secret:string,public:string}
 */
function tr01TestKey(string $label): array
{
    $seed = hash('sha256', 'TR01_TEST_KEY_ONLY:' . $label, true);
    $pair = sodium_crypto_sign_seed_keypair($seed);

    return [
        'secret' => bin2hex(sodium_crypto_sign_secretkey($pair)),
        'public' => bin2hex(sodium_crypto_sign_publickey($pair)),
    ];
}

final class Tr01FactReader implements FinalizedAcademicFactReaderInterface
{
    public string $coreState = 'FINALIZED';

    public function findEligibleFact(
        string $credentialType,
        string $coreRecordRef
    ): ?FinalizedAcademicFact {
        if ($credentialType !== FinalizedAcademicFact::TYPE_THESIS_COMPLETION
            || $coreRecordRef !== 'finalized-registration-42') {
            return null;
        }

        return new FinalizedAcademicFact(
            'urn:smart-thesis:academic-fact:hmac-sha256:' . str_repeat('a', 64),
            'urn:smart-thesis:subject:hmac-sha256:' . str_repeat('b', 64),
            FinalizedAcademicFact::TYPE_THESIS_COMPLETION,
            [
                'track' => 'THESIS',
                'completion_status' => 'COMPLETED',
            ]
        );
    }
}

echo "============================================================\n";
echo " SMART-THESIS: TR01 CREDENTIAL FOUNDATION SUITE\n";
echo "============================================================\n\n";

$canonicalizer = new Rfc8785Canonicalizer();
$keyA = tr01TestKey('issuer-a');
$keyB = tr01TestKey('issuer-b');
$signerA = new ConfiguredEd25519CredentialSigner($keyA['secret'], $keyA['public']);
$signerB = new ConfiguredEd25519CredentialSigner($keyB['secret'], $keyB['public']);
$reader = new Tr01FactReader();
$issuer = 'urn:smart-thesis:issuer:test-faculty';
$issuedAt = '2026-09-28T08:30:00Z';
$issue = new IssueCredential($reader, $canonicalizer, $signerA, $issuer);
$issued = $issue->issue(
    FinalizedAcademicFact::TYPE_THESIS_COMPLETION,
    'finalized-registration-42',
    $issuedAt
);
tr01Assert($issued['success'] === true, 'Shared fixture issuance must succeed.');
$credential = $issued['credential'];

tr01Test('TR01-01 non-finalized Academic Core fact is denied', function () use ($issue, $issuedAt): void {
    $result = $issue->issue(
        FinalizedAcademicFact::TYPE_THESIS_COMPLETION,
        'registration-still-approved',
        $issuedAt
    );
    tr01Assert($result === [
        'success' => false,
        'status' => 'NOT_ELIGIBLE_FOR_ISSUANCE',
    ], 'Non-finalized facts must fail closed.');
});

tr01Test('TR01-02 finalized eligible thesis fact is issued', function () use ($issued): void {
    tr01Assert($issued['success'] === true && $issued['status'] === 'ISSUED', 'Finalized fact must issue.');
});

tr01Test('TR01-03 AI recommendation cannot become an official credential', function () use ($issue, $issuedAt): void {
    $result = $issue->issue('AI_RECOMMENDATION', 'finalized-registration-42', $issuedAt);
    tr01Assert($result['status'] === 'NOT_ELIGIBLE_FOR_ISSUANCE', 'AI output must be rejected.');
});

tr01Test('TR01-04 Project Health cannot become an authoritative credential claim', function () use ($issue, $issuedAt): void {
    $result = $issue->issue('PROJECT_HEALTH', 'finalized-registration-42', $issuedAt);
    tr01Assert($result['status'] === 'NOT_ELIGIBLE_FOR_ISSUANCE', 'Project Health must be rejected.');
});

tr01Test('TR01-05 payload contains only the supported completion claim shape', function () use ($credential): void {
    tr01Assert(
        $credential['payload']['academic_claims'] === [
            'completion_status' => 'COMPLETED',
            'track' => 'THESIS',
        ],
        'Claims must use the minimal allowlist.'
    );
});

tr01Test('TR01-06 credential payload excludes unnecessary PII and advisory data', function () use ($credential): void {
    $encoded = strtolower(json_encode($credential['payload'], JSON_THROW_ON_ERROR));
    foreach ([
        'email',
        'phone',
        'address',
        'private_comment',
        'raw_submission',
        'raw_report',
        'self_declared',
        'ai_recommendation',
        'project_health',
    ] as $forbidden) {
        tr01Assert(!str_contains($encoded, $forbidden), 'Forbidden payload field: ' . $forbidden);
    }
});

tr01Test('TR01-07 issued_at uses an explicit UTC representation', function () use ($credential, $issuedAt): void {
    tr01Assert($credential['payload']['issued_at'] === $issuedAt, 'UTC timestamp must be preserved exactly.');
    tr01Assert($credential['envelope']['signed_at'] === $issuedAt, 'signed_at must be bound to issued_at.');
});

tr01Test('TR01-08 insertion order does not affect canonical bytes or hash', function () use ($canonicalizer): void {
    $first = ['z' => 1, 'a' => ['y' => 2, 'b' => 3]];
    $second = ['a' => ['b' => 3, 'y' => 2], 'z' => 1];
    tr01Assert($canonicalizer->canonicalize($first) === $canonicalizer->canonicalize($second), 'Bytes differ.');
    tr01Assert($canonicalizer->hash($first) === $canonicalizer->hash($second), 'Hashes differ.');
});

tr01Test('TR01-09 UTF-8 canonicalization is deterministic', function () use ($canonicalizer): void {
    $value = ['title' => 'Khóa luận tốt nghiệp'];
    tr01Assert(
        $canonicalizer->canonicalize($value) === $canonicalizer->canonicalize($value),
        'UTF-8 bytes must be stable.'
    );
});

tr01Test('TR01-10 deterministic numeric representation normalizes integer-like floats', function () use ($canonicalizer): void {
    tr01Assert(
        $canonicalizer->canonicalize(['score' => 5.0]) === $canonicalizer->canonicalize(['score' => 5]),
        'Equivalent numeric values must canonicalize identically.'
    );
});

tr01Test('TR01-11 payload version changes canonical representation', function () use ($canonicalizer, $credential): void {
    $changed = $credential['payload'];
    $changed['canonical_payload_version'] = 'smart-thesis-credential/v2';
    tr01Assert(
        $canonicalizer->canonicalize($changed) !== $canonicalizer->canonicalize($credential['payload']),
        'Payload version must be part of canonical bytes.'
    );
});

tr01Test('TR01-12 untouched credential verifies locally', function () use ($canonicalizer, $signerA, $issuer, $credential): void {
    $verify = new VerifyCredential($canonicalizer, $signerA, $issuer);
    tr01Assert($verify->verify($credential) === [
        'valid' => true,
        'status' => 'SIGNATURE_VALID',
    ], 'Valid credential must verify.');
});

tr01Test('TR01-13 tampered academic claim is detected', function () use ($canonicalizer, $signerA, $issuer, $credential): void {
    $tampered = $credential;
    $tampered['payload']['academic_claims']['completion_status'] = 'APPROVED';
    $result = (new VerifyCredential($canonicalizer, $signerA, $issuer))->verify($tampered);
    tr01Assert($result['valid'] === false, 'Tampered claim must fail.');
});

tr01Test('TR01-14 tampered payload hash is detected', function () use ($canonicalizer, $signerA, $issuer, $credential): void {
    $tampered = $credential;
    $tampered['envelope']['payload_hash'] = str_repeat('0', 64);
    $result = (new VerifyCredential($canonicalizer, $signerA, $issuer))->verify($tampered);
    tr01Assert($result['status'] === 'PAYLOAD_TAMPERED', 'Hash tampering must fail.');
});

tr01Test('TR01-15 tampered signature is detected', function () use ($canonicalizer, $signerA, $issuer, $credential): void {
    $tampered = $credential;
    $tampered['envelope']['signature'] = str_repeat('0', 128);
    $result = (new VerifyCredential($canonicalizer, $signerA, $issuer))->verify($tampered);
    tr01Assert($result['status'] === 'SIGNATURE_INVALID', 'Signature tampering must fail.');
});

tr01Test('TR01-16 wrong public verification key is detected', function () use ($canonicalizer, $signerB, $issuer, $credential): void {
    $result = (new VerifyCredential($canonicalizer, $signerB, $issuer))->verify($credential);
    tr01Assert($result['status'] === 'WRONG_KEY', 'Wrong key ID/public key must fail.');
});

tr01Test('TR01-17 canonicalization version mismatch is explicit', function () use ($canonicalizer, $signerA, $issuer, $credential): void {
    $changed = $credential;
    $changed['envelope']['payload_version'] = 'smart-thesis-credential/v2';
    $result = (new VerifyCredential($canonicalizer, $signerA, $issuer))->verify($changed);
    tr01Assert(
        $result['status'] === 'UNSUPPORTED_CANONICALIZATION_VERSION',
        'Version mismatch must be explicit.'
    );
});

tr01Test('TR01-18 unsupported signature algorithm fails closed', function () use ($canonicalizer, $signerA, $issuer, $credential): void {
    $changed = $credential;
    $changed['envelope']['algorithm'] = 'RSA-SHA256';
    $result = (new VerifyCredential($canonicalizer, $signerA, $issuer))->verify($changed);
    tr01Assert($result['status'] === 'UNSUPPORTED_ALGORITHM', 'Unsupported algorithm must fail.');
});

tr01Test('TR01-19 missing required envelope field fails closed', function () use ($canonicalizer, $signerA, $issuer, $credential): void {
    $changed = $credential;
    unset($changed['envelope']['key_id']);
    $result = (new VerifyCredential($canonicalizer, $signerA, $issuer))->verify($changed);
    tr01Assert($result['status'] === 'MISSING_OR_UNEXPECTED_FIELD', 'Missing field must fail.');
});

tr01Test('TR01-20 missing private key is rejected with no mock fallback', function () use ($keyA): void {
    tr01ExpectThrows(
        fn () => new ConfiguredEd25519CredentialSigner('', $keyA['public']),
        'Missing private key must throw.'
    );
});

tr01Test('TR01-21 invalid key encoding is rejected', function () use ($keyA): void {
    tr01ExpectThrows(
        fn () => new ConfiguredEd25519CredentialSigner('not-hex', $keyA['public']),
        'Invalid key encoding must throw.'
    );
});

tr01Test('TR01-22 wrong key length is rejected', function () use ($keyA): void {
    tr01ExpectThrows(
        fn () => new ConfiguredEd25519CredentialSigner(str_repeat('aa', 8), $keyA['public']),
        'Wrong key length must throw.'
    );
});

tr01Test('TR01-23 mismatched configured key pair is rejected', function () use ($keyA, $keyB): void {
    tr01ExpectThrows(
        fn () => new ConfiguredEd25519CredentialSigner($keyA['secret'], $keyB['public']),
        'Mismatched key pair must throw.'
    );
});

tr01Test('TR01-24 missing issuer identity is rejected', function () use ($reader, $canonicalizer, $signerA): void {
    tr01ExpectThrows(
        fn () => new IssueCredential($reader, $canonicalizer, $signerA, ' '),
        'Missing issuer must throw.'
    );
});

tr01Test('TR01-25 configured signer identity is stable and tied to public key', function () use ($keyA, $signerA): void {
    $second = new ConfiguredEd25519CredentialSigner($keyA['secret'], $keyA['public']);
    tr01Assert($second->getKeyId() === $signerA->getKeyId(), 'Key IDs must be stable.');
    tr01Assert(
        $second->getKeyId() === 'ed25519-sha256:' . hash('sha256', hex2bin($keyA['public'])),
        'Key ID must be derived from the public key.'
    );
});

tr01Test('TR01-26 identical issuance inputs produce identical payload, hash, and Ed25519 signature', function () use ($issue, $issued, $issuedAt): void {
    $again = $issue->issue(
        FinalizedAcademicFact::TYPE_THESIS_COMPLETION,
        'finalized-registration-42',
        $issuedAt
    );
    tr01Assert($again['credential'] === $issued['credential'], 'Issuance must be deterministic.');
});

tr01Test('TR01-27 signing failure leaves Academic Core unchanged', function () use ($canonicalizer, $issuer, $issuedAt): void {
    $reader = new Tr01FactReader();
    $failingSigner = new class implements CredentialSignerInterface, CredentialSignatureVerifierInterface {
        public function sign(string $payload): string { throw new RuntimeException('signer unavailable'); }
        public function verify(string $payload, string $signature, ?string $publicKey = null): bool { return false; }
        public function getPublicKey(): string { return str_repeat('0', 64); }
        public function getAlgorithm(): string { return 'Ed25519'; }
        public function verifySignature(string $payload, string $signature, string $algorithm, string $keyId): bool { return false; }
        public function getVerificationAlgorithm(): string { return 'Ed25519'; }
        public function getVerificationKeyId(): string { return 'ed25519-sha256:' . str_repeat('0', 64); }
    };
    $result = (new IssueCredential($reader, $canonicalizer, $failingSigner, $issuer))->issue(
        FinalizedAcademicFact::TYPE_THESIS_COMPLETION,
        'finalized-registration-42',
        $issuedAt
    );
    tr01Assert($result['status'] === 'ISSUANCE_UNAVAILABLE', 'Signing failure must be isolated.');
    tr01Assert($reader->coreState === 'FINALIZED', 'Academic Core state must remain unchanged.');
});

tr01Test('TR01-28 application layer has no forbidden infrastructure dependencies', function (): void {
    $source = file_get_contents(__DIR__ . '/../modules/Trust/Application/IssueCredential.php')
        . file_get_contents(__DIR__ . '/../modules/Trust/Application/VerifyCredential.php');
    foreach (['PDO', '\$_SESSION', 'openssl_', 'sodium_', 'Blockchain', 'TSAProvider', 'Gemini', 'Qdrant'] as $forbidden) {
        tr01Assert(!str_contains($source, $forbidden), 'Forbidden application dependency: ' . $forbidden);
    }
});

tr01Test('TR01-29 SQL reader is minimized and requires both completion and finalized grading', function (): void {
    $source = file_get_contents(
        __DIR__ . '/../modules/Trust/Infrastructure/Persistence/SqlFinalizedAcademicFactReader.php'
    );
    tr01Assert(
        str_contains($source, 'SELECT id, student_id, status, grading_status'),
        'Reader must select only gate and opaque-reference inputs.'
    );
    tr01Assert(!str_contains($source, 'SELECT *'), 'Reader must not select full academic records.');
    tr01Assert(!str_contains($source, ' JOIN '), 'Reader must not join unrelated personal data.');
    tr01Assert(
        str_contains($source, "!== 'completed'") && str_contains($source, "!== 'finalized'"),
        'Reader must require both authoritative states.'
    );
});

tr01Test('TR01-30 public credential ID does not expose the Core record reference', function () use ($credential): void {
    tr01Assert(
        !str_contains($credential['payload']['credential_id'], '42'),
        'Credential ID must not expose a sequential source ID.'
    );
});

tr01Test('TR01-31 payload hash and signature are distinct cryptographic values', function () use ($credential): void {
    tr01Assert(
        $credential['envelope']['payload_hash'] !== $credential['envelope']['signature'],
        'Hash must not be represented as a signature.'
    );
    tr01Assert(strlen($credential['envelope']['payload_hash']) === 64, 'SHA-256 hash must be 32 bytes.');
    tr01Assert(strlen($credential['envelope']['signature']) === 128, 'Ed25519 signature must be 64 bytes.');
});

tr01Test('TR01-32 no TSA or blockchain claim exists in the TR01 credential', function () use ($credential): void {
    $encoded = strtolower(json_encode($credential, JSON_THROW_ON_ERROR));
    foreach (['tsa_verified', 'trusted_timestamp', 'blockchain_confirmed', 'merkle', 'transaction_hash'] as $claim) {
        tr01Assert(!str_contains($encoded, $claim), 'Out-of-scope claim present: ' . $claim);
    }
});

tr01Test('TR01-33 RFC8785 credential hash and Ed25519 signature match known-answer bytes', function () use ($credential): void {
    $expectedHash = '67a59efab134de4cfaa7d3f58bb1d357dcd6c0e3753fda706d15dcd781a2de03';
    $expectedSignature = 'e65510c6dd78d208cf857eb1a4856d8ddf0083fdcc7e7b975ac89ebbaed51029fe2616afc50e4ada07c821785341dce0ab162d5b8bcb35078e81abb9e356e70d';

    tr01Assert(
        $credential['envelope']['payload_hash'] === $expectedHash
            && $credential['envelope']['signature'] === $expectedSignature,
        'Observed hash=' . $credential['envelope']['payload_hash']
            . ' signature=' . $credential['envelope']['signature']
    );
});

echo "\n============================================================\n";
echo 'TR01 CREDENTIAL FOUNDATION RESULTS: ' . $passed . ' PASSED, ' . $failed . " FAILED\n";
echo "============================================================\n";

exit($failed > 0 ? 1 : 0);
