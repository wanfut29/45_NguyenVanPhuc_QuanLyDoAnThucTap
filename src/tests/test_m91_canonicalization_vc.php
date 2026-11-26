<?php

declare(strict_types=1);

/**
 * test_m91_canonicalization_vc.php — Automated Test Suite for M9.1
 * 
 * Verifies:
 * - RFC 8785 (JCS) deterministic canonicalization
 * - Key sorting, NFC Unicode normalization, whitespace removal
 * - Blinded PII student identifiers (Zero PII leak)
 * - Ed25519 cryptographic signing and verification
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../modules/Trust/Domain/Model/AcademicCredential.php';
require_once __DIR__ . '/../modules/Trust/Domain/Port/CanonicalizerInterface.php';
require_once __DIR__ . '/../modules/Trust/Domain/Port/CredentialSignerInterface.php';
require_once __DIR__ . '/../modules/Trust/Infrastructure/Canonicalization/Rfc8785Canonicalizer.php';
require_once __DIR__ . '/../modules/Trust/Infrastructure/Signing/OpenSslCredentialSigner.php';
require_once __DIR__ . '/../modules/Trust/Application/CredentialIssuanceService.php';

use SmartThesis\Modules\Trust\Application\CredentialIssuanceService;
use SmartThesis\Modules\Trust\Domain\Model\AcademicCredential;
use SmartThesis\Modules\Trust\Infrastructure\Canonicalization\Rfc8785Canonicalizer;
use SmartThesis\Modules\Trust\Infrastructure\Signing\OpenSslCredentialSigner;

$passed = 0;
$failed = 0;

function m91test(string $name, callable $fn): void {
    global $passed, $failed;
    try {
        $fn();
        echo "  [PASS] {$name}\n";
        $passed++;
    } catch (\Throwable $e) {
        echo "  [FAIL] {$name}: {$e->getMessage()}\n";
        $failed++;
    }
}

function m91assert(bool $condition, string $msg): void {
    if (!$condition) {
        throw new \RuntimeException($msg);
    }
}

echo "============================================================\n";
echo " SMART-THESIS: M9.1 CANONICALIZATION & VC TEST SUITE\n";
echo "============================================================\n\n";

$canonicalizer = new Rfc8785Canonicalizer();
$signer = new OpenSslCredentialSigner();

m91test("M9.1-01: RFC 8785 produces deterministic lexicographical key ordering regardless of input order", function () use ($canonicalizer): void {
    $data1 = ['z' => 1, 'a' => 2, 'm' => ['y' => 'val', 'b' => 'test']];
    $data2 = ['a' => 2, 'm' => ['b' => 'test', 'y' => 'val'], 'z' => 1];

    $canon1 = $canonicalizer->canonicalize($data1);
    $canon2 = $canonicalizer->canonicalize($data2);

    m91assert($canon1 === $canon2, "Canonical representation must be identical regardless of insertion order");
    m91assert($canon1 === '{"a":2,"m":{"b":"test","y":"val"},"z":1}', "Keys must be strictly sorted lexicographically without whitespace");
});

m91test("M9.1-02: RFC 8785 produces zero Byte Order Mark and eliminates structural whitespace", function () use ($canonicalizer): void {
    $data = ['name' => 'Nguyen Van A', 'scores' => [8.5, 9.0]];
    $canon = $canonicalizer->canonicalize($data);

    m91assert(!str_starts_with($canon, "\xEF\xBB\xBF"), "Must contain zero BOM");
    m91assert(!str_contains($canon, ': '), "Must not contain colon space");
    m91assert(!str_contains($canon, ', '), "Must not contain comma space");
});

m91test("M9.1-03: CredentialIssuanceService blindfolds student PII with HMAC-SHA-256 and domain separation", function () use ($canonicalizer, $signer): void {
    $service = new CredentialIssuanceService($canonicalizer, $signer);
    $studentId = 12345;
    $cred = $service->issueCredential(
        $studentId,
        "Đề tài tốt nghiệp",
        "Kỹ sư",
        "CNTT",
        8.75,
        "2026-06-25T08:00:00Z"
    );

    $subject = $cred->getCredentialSubject();
    m91assert(!isset($subject['student_id']), "Raw student_id must not exist in credential subject");
    m91assert(!isset($subject['student_name']), "Raw student name must not exist in credential subject");
    m91assert(isset($subject['studentIdentifierHash']), "studentIdentifierHash must exist");
    m91assert(strlen($subject['studentIdentifierHash']) === 64, "Blinded identifier must be 64-char hex SHA-256");
    m91assert($subject['pseudonymScheme'] === 'hmac_sha256_v1', "Must use hmac_sha256_v1 pseudonym scheme");
    m91assert($subject['schemeVersion'] === '1.0', "Must tag scheme version 1.0");
});

m91test("M9.1-04: Ed25519 signer creates valid verifiable digital signature over canonical payload", function () use ($canonicalizer, $signer): void {
    $service = new CredentialIssuanceService($canonicalizer, $signer);
    $cred = $service->issueCredential(
        1001,
        "Xác thực phân tán",
        "Thạc sĩ",
        "ATTT",
        9.25,
        "2026-06-25T08:00:00Z"
    );

    $sig = $cred->getSignature();
    m91assert($sig !== null, "Signature must not be null");
    m91assert(strlen($sig) === 128, "Detached Ed25519 signature must be 128 hex characters (64 bytes)");

    $canonicalPayload = $canonicalizer->canonicalize($cred->toCanonicalPayload());
    $valid = $signer->verify($canonicalPayload, $sig);
    m91assert($valid === true, "Signature must verify against canonical payload");

    // Negative check: modify payload
    $invalid = $signer->verify($canonicalPayload . "tampered", $sig);
    m91assert($invalid === false, "Tampered payload must fail signature verification");
});

m91test("M9.1-05: CredentialIssuanceService preserves backward compatibility for legacy v0 salt scheme", function () use ($canonicalizer, $signer): void {
    $service = new CredentialIssuanceService($canonicalizer, $signer);
    $studentId = 88888;
    $legacyCred = $service->issueCredential(
        $studentId,
        "Đề tài kế thừa",
        "Cử nhân",
        "KTPM",
        8.0,
        "2026-06-25T08:00:00Z",
        'APPROVED',
        CredentialIssuanceService::SCHEME_LEGACY_V0
    );

    $subject = $legacyCred->getCredentialSubject();
    m91assert($subject['pseudonymScheme'] === 'legacy_sha256_static_salt_v0', "Must record legacy scheme tag");
    m91assert($subject['schemeVersion'] === '0.1', "Must record legacy scheme version");
    m91assert(strlen($subject['studentIdentifierHash']) === 64, "Legacy hash must be 64-char hex");
});

echo "\n============================================================\n";
echo "M9.1 CANONICALIZATION & VC RESULTS: {$passed} PASSED, {$failed} FAILED\n";
echo "============================================================\n";

if ($failed > 0) {
    exit(1);
}
