<?php

declare(strict_types=1);

/**
 * test_d01_d02_remediation.php — Targeted regression & acceptance suite for D01 and D02.
 *
 * Verifies:
 * - D01: Default Trust issuance does not throw TypeError; explicit fail-closed without keys;
 *        OpenSslCredentialSigner implements both Signer and Verifier interfaces;
 *        TrustBridge::issueCredential followed by verifyCredential in same process passes (Key Consistency);
 *        TrustBridge::finalizeTrustIssuance uses TrustedTimestampPortInterface without missing interface error;
 *        ConfiguredEd25519CredentialSigner issues and verifies; tampered payload/signature rejected;
 *        key mismatch in constructor rejected.
 * - D02: Tests actual copyright-certificate.php and CopyrightService against real database records:
 *        Null/pending/scanning/failed scan never displays 0.0% or clean integrity badge;
 *        genuine 0.0% is clearly separated from missing; warning/critical thresholds rendered;
 *        out-of-bounds score rejected; tampered ledger signature flagged with red warning banner.
 */

require_once __DIR__.'/OwnedTestDatabase.php';
$allowCurrentDb = (PHP_SAPI === 'cli' && getenv('APP_ENV') === 'test' && getenv('ALLOW_CURRENT_TEST_DB') === '1');
$fixtureGuard = $allowCurrentDb ? null : requireOwnedTestDatabase();

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../modules/Trust/Presentation/TrustBridge.php';
require_once __DIR__ . '/../modules/Trust/Domain/Port/CanonicalizerInterface.php';
require_once __DIR__ . '/../modules/Trust/Domain/Port/CredentialSignerInterface.php';
require_once __DIR__ . '/../modules/Trust/Domain/Port/CredentialSignatureVerifierInterface.php';
require_once __DIR__ . '/../modules/Trust/Domain/Port/TrustedTimestampPortInterface.php';
require_once __DIR__ . '/../modules/Trust/Infrastructure/Signing/OpenSslCredentialSigner.php';
require_once __DIR__ . '/../modules/Trust/Infrastructure/Signing/ConfiguredEd25519CredentialSigner.php';
require_once __DIR__ . '/../modules/Trust/Infrastructure/Canonicalization/Rfc8785Canonicalizer.php';
require_once __DIR__ . '/../modules/Trust/Application/IssueCredential.php';
require_once __DIR__ . '/../modules/Trust/Application/VerifyCredential.php';
require_once __DIR__ . '/../modules/Trust/Domain/Model/FinalizedAcademicFact.php';
require_once __DIR__ . '/../modules/Trust/Domain/Model/AcademicCredential.php';
require_once __DIR__ . '/../modules/Trust/Domain/Port/FinalizedAcademicFactReaderInterface.php';
require_once __DIR__ . '/../services/CopyrightService.php';

use SmartThesis\Modules\Trust\Presentation\TrustBridge;
use SmartThesis\Modules\Trust\Infrastructure\Signing\OpenSslCredentialSigner;
use SmartThesis\Modules\Trust\Infrastructure\Signing\ConfiguredEd25519CredentialSigner;
use SmartThesis\Modules\Trust\Infrastructure\Canonicalization\Rfc8785Canonicalizer;
use SmartThesis\Modules\Trust\Application\IssueCredential;
use SmartThesis\Modules\Trust\Application\VerifyCredential;
use SmartThesis\Modules\Trust\Domain\Model\FinalizedAcademicFact;
use SmartThesis\Modules\Trust\Domain\Port\FinalizedAcademicFactReaderInterface;
use SmartThesis\Modules\Trust\Domain\Port\CredentialSignatureVerifierInterface;
use SmartThesis\Modules\Trust\Domain\Port\CredentialSignerInterface;
use SmartThesis\Modules\Trust\Domain\Port\TrustedTimestampPortInterface;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

$passed = 0;
$failed = 0;

function tAssert(bool $condition, string $msg): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "  [PASS] {$msg}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$msg}\n";
    }
}

echo "============================================================\n";
echo " SMART-THESIS: D01 / D02 REMEDIATION VERIFICATION SUITE\n";
echo "============================================================\n\n";

$pdo = DatabaseConnection::getInstance()->getPdo();
if ($fixtureGuard !== null) {
    verifyOwnedTestConnection($fixtureGuard,$pdo);
}
$pdo->exec('DELETE FROM copyright_ledger WHERE submission_id IN (99801,99802,99803,99804,99805,99806,99807,99808,99809)');
$pdo->exec('DELETE FROM submissions WHERE id IN (99801,99802,99803,99804,99805,99806,99807,99808,99809)');
$pdo->exec('DELETE FROM registrations WHERE id=99801');
$pdo->exec('DELETE FROM topics WHERE id=99801');
$pdo->exec("DELETE FROM users WHERE id IN (99801,99802)");

// -------------------------------------------------------------
// D01: TRUST ISSUANCE VERIFICATION
// -------------------------------------------------------------
echo "--- Group 1: D01 Trust Issuance & Signer Port Wiring ---\n";

// Case 1.1: OpenSslCredentialSigner implements both Signer and Verifier interfaces
$openSslSigner = new OpenSslCredentialSigner();
tAssert(
    $openSslSigner instanceof CredentialSignerInterface && $openSslSigner instanceof CredentialSignatureVerifierInterface,
    "D01-01: OpenSslCredentialSigner implements both CredentialSignerInterface and CredentialSignatureVerifierInterface"
);

// Case 1.2: Default Bridge without configuration does not throw TypeError on finalizeTrustIssuance
try {
    putenv('TRUST_CREDENTIAL_REFERENCE_KEY=');
    putenv('TRUST_SIGNER_PRIVATE_KEY=');
    putenv('TRUST_SIGNER_PUBLIC_KEY=');
    TrustBridge::configure(null, null, null);
    
    $result = TrustBridge::finalizeTrustIssuance(99999);
    tAssert(
        is_array($result) && $result['success'] === false && in_array($result['status'], ['REFERENCE_KEY_UNAVAILABLE', 'SIGNER_UNAVAILABLE'], true),
        "D01-02: Default TrustBridge::finalizeTrustIssuance without keys fails closed with explicit status (no TypeError)"
    );
} catch (\TypeError $e) {
    tAssert(false, "D01-02: TypeError unexpectedly thrown: " . $e->getMessage());
} catch (\Throwable $e) {
    tAssert(false, "D01-02: Unexpected exception: " . get_class($e));
}

// Case 1.3: Key Consistency Regression Check
// In same process, issueCredential followed by verifyCredential verifies that identical signer keypair was retained
putenv('TRUST_PSEUDONYM_KEY=0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef');
TrustBridge::configure(null, null, null); // Re-initialize defaults

$issuedCred = TrustBridge::issueCredential(
    99801,
    'De tai kiem thu liem chinh',
    'BACHELOR',
    'CNTT',
    9.0,
    '2026-10-31',
    'APPROVED'
);

tAssert(
    $issuedCred instanceof \SmartThesis\Modules\Trust\Domain\Model\AcademicCredential,
    "D01-03: TrustBridge::issueCredential succeeds and returns AcademicCredential"
);

$verifyResult = TrustBridge::verifyCredential($issuedCred);
tAssert(
    $verifyResult['valid'] === true && $verifyResult['status'] === 'VERIFIED_VALID',
    "D01-04: Key consistency verified: verifyCredential in same process returns VERIFIED_VALID (no key regeneration mismatch)"
);

// Case 1.4: End-to-end IssueCredential and VerifyCredential with ConfiguredEd25519CredentialSigner
$keypair = sodium_crypto_sign_keypair();
$secretKeyHex = bin2hex(sodium_crypto_sign_secretkey($keypair));
$publicKeyHex = bin2hex(sodium_crypto_sign_publickey($keypair));

$edSigner = new ConfiguredEd25519CredentialSigner($secretKeyHex, $publicKeyHex);
$canonicalizer = new Rfc8785Canonicalizer();
$issuerId = 'urn:smart-thesis:issuer:ctut';

$mockFactReader = new class implements FinalizedAcademicFactReaderInterface {
    public function findEligibleFact(string $factType, string $coreRecordRef): ?FinalizedAcademicFact
    {
        return new FinalizedAcademicFact(
            'urn:smart-thesis:academic-fact:' . hash('sha256', $coreRecordRef),
            'urn:smart-thesis:subject:' . hash('sha256', 'student-8101'),
            $factType,
            [
                'completion_status' => 'COMPLETED',
                'track' => 'THESIS',
            ]
        );
    }
};

$issuer = new IssueCredential($mockFactReader, $canonicalizer, $edSigner, $issuerId);
$verifier = new VerifyCredential($canonicalizer, $edSigner, $issuerId);

$edIssueResult = $issuer->issue(FinalizedAcademicFact::TYPE_THESIS_COMPLETION, '8501', '2026-10-31T03:00:00Z');
tAssert($edIssueResult['success'] === true && isset($edIssueResult['credential']), "D01-05: Credential issued successfully with configured Ed25519 signer");

$cred = $edIssueResult['credential'];
$edVerifyResult = $verifier->verify($cred);
tAssert($edVerifyResult['valid'] === true && $edVerifyResult['status'] === 'SIGNATURE_VALID', "D01-06: Credential verified successfully in independent verification use case");

// Case 1.5: Tampered payload rejected
$tamperedCred = $cred;
$tamperedCred['payload']['academic_claims']['final_grade'] = 10.0;
$tamperResult = $verifier->verify($tamperedCred);
tAssert($tamperResult['valid'] === false, "D01-07: Tampered payload claim is strictly rejected (fail closed)");

// Case 1.6: Tampered signature rejected
$tamperedSigCred = $cred;
$tamperedSigCred['envelope']['signature'] = str_repeat('a', 128);
$sigTamperResult = $verifier->verify($tamperedSigCred);
tAssert($sigTamperResult['valid'] === false, "D01-08: Tampered signature is strictly rejected (fail closed)");

// Case 1.7: Key mismatch in ConfiguredEd25519CredentialSigner constructor throws InvalidArgumentException
$otherKeypair = sodium_crypto_sign_keypair();
$otherPubHex = bin2hex(sodium_crypto_sign_publickey($otherKeypair));
$keyMismatchCaught = false;
try {
    new ConfiguredEd25519CredentialSigner($secretKeyHex, $otherPubHex);
} catch (\InvalidArgumentException $e) {
    $keyMismatchCaught = true;
}
tAssert($keyMismatchCaught, "D01-09: Mismatched public and private key is rejected at instantiation");

// -------------------------------------------------------------
// D02: COPYRIGHT CERTIFICATE PLAGIARISM SCORE INTEGRITY (PRODUCTION RENDER)
// -------------------------------------------------------------
echo "\n--- Group 2: D02 Copyright Certificate Scan Score Integrity (Actual Production Render) ---\n";

// Helper to execute actual src/student/copyright-certificate.php in isolated CLI sub-process
function renderCopyrightCertificate(int $submissionId, string $studentUsername): string
{
    $studentDir=realpath(__DIR__.'/../student');
    $auth=realpath(__DIR__.'/../includes/auth.php');
    $child='if(!defined("ENV_LOADED"))define("ENV_LOADED",true);'.
        'require '.var_export($auth,true).';'.
        '$_SESSION["user_id"]=99801;$_SESSION["role"]="student";'.
        '$_SESSION["username"]='.var_export($studentUsername,true).';'.
        '$_SESSION["full_name"]="Synthetic Student";$_SESSION["account_status_checked"]=time();'.
        '$_GET["id"]='.$submissionId.';chdir('.var_export($studentDir,true).');'.
        'require "copyright-certificate.php";';
    $cmd=escapeshellarg(PHP_BINARY).' -r '.escapeshellarg($child);
    $output=[]; $exit=0;
    exec($cmd.' 2>&1',$output,$exit);
    if ($exit!==0) { throw new RuntimeException('CERTIFICATE_RENDER_FAILED'); }
    return implode("\n",$output);
}

try {
// Seed fixture records in database for D02 test submissions

$pdo->exec("INSERT INTO users (id, username, password, full_name, email, role, account_status) VALUES 
    (99801, 'd02_student', 'dummy_hash', 'Sinh Vien D02', 'd02@example.invalid', 'student', 'active'),
    (99802, 'd02_lecturer', 'dummy_hash', 'GVHD D02', 'gv_d02@example.invalid', 'lecturer', 'active');");

$pdo->exec("INSERT INTO topics (id, title, description, type, max_slots, lecturer_id, status, approval_status) VALUES 
    (99801, 'De tai kiem thu liem chinh hoc thuat D02', 'Mo ta de tai D02', 'thesis', 2, 99802, 'open', 'approved');");

$pdo->exec("INSERT INTO registrations (id, topic_id, student_id, lecturer_id, status) VALUES 
    (99801, 99801, 99801, 99802, 'approved');");

$copyrightService = new CopyrightService();

// Explicit test: Verify CopyrightService resolves SECRET_SALT from getenv() when $_ENV['SECRET_SALT'] is unset (GPCS compatibility)
$savedEnvSalt = $_ENV['SECRET_SALT'] ?? null;
unset($_ENV['SECRET_SALT']);
putenv('SECRET_SALT=EXPLICIT_TEST_GETENV_SALT_102030');
$testCsEnv = new CopyrightService();
$reflSalt = new ReflectionProperty(CopyrightService::class, 'salt');
$reflSalt->setAccessible(true);
$resolvedTestSalt = $reflSalt->getValue($testCsEnv);
tAssert(
    $resolvedTestSalt === 'EXPLICIT_TEST_GETENV_SALT_102030',
    "D02-00: CopyrightService resolves SECRET_SALT via getenv() when \$_ENV is unset (GPCS compatibility)"
);
if ($savedEnvSalt !== null) {
    $_ENV['SECRET_SALT'] = $savedEnvSalt;
} else {
    unset($_ENV['SECRET_SALT']);
}
putenv('SECRET_SALT');

// Helper to seed a submission and its notarization
$tempFileD02 = tempnam(sys_get_temp_dir(), 'st_d02_file_');
file_put_contents($tempFileD02, "Pristine academic file content for D02 certificate rendering test.\n");
$fileHashD02 = hash_file('sha256', $tempFileD02);

function seedSubmission(PDO $pdo, CopyrightService $cs, int $subId, ?string $plagScore, string $plagStatus, string $filePath, string $fileHash): void
{
    $scoreVal = $plagScore !== null ? "'{$plagScore}'" : "NULL";
    $pdo->exec("INSERT INTO submissions (id, registration_id, file_name, file_path, plagiarism_score, plagiarism_status, status) VALUES 
        ({$subId}, 99801, 'report_{$subId}.pdf', '{$filePath}', {$scoreVal}, '{$plagStatus}', 'approved');");
    
    // Notarize in copyright_ledger
    $cs->notarize($subId, $filePath);
}

// 2.1 Pending scan: NULL score, plagiarism_status = 'pending'
seedSubmission($pdo, $copyrightService, 99801, null, 'pending', $tempFileD02, $fileHashD02);
$htmlPending = renderCopyrightCertificate(99801, 'd02_student');
tAssert(
    str_contains($htmlPending, 'CHƯA CÓ KẾT QUẢ QUÉT') && str_contains($htmlPending, '--'),
    "D02-01: Pending scan renders '--' and 'CHƯA CÓ KẾT QUẢ QUÉT' in actual certificate HTML"
);
tAssert(
    !str_contains($htmlPending, '0.0%') && !str_contains($htmlPending, 'ĐẠT CHUẨN LIÊM CHÍNH'),
    "D02-02: Pending scan never renders '0.0%' or clean integrity badge"
);

// 2.2 Scanning in progress: NULL score, plagiarism_status = 'scanning'
seedSubmission($pdo, $copyrightService, 99802, null, 'scanning', $tempFileD02, $fileHashD02);
$htmlScanning = renderCopyrightCertificate(99802, 'd02_student');
tAssert(
    str_contains($htmlScanning, 'ĐANG XỬ LÝ QUÉT TRÙNG LẶP') && str_contains($htmlScanning, '--'),
    "D02-03: Scanning status renders '--' and 'ĐANG XỬ LÝ QUÉT TRÙNG LẶP'"
);

// 2.3 Failed scan: NULL score, plagiarism_status = 'failed'
seedSubmission($pdo, $copyrightService, 99803, null, 'failed', $tempFileD02, $fileHashD02);
$htmlFailed = renderCopyrightCertificate(99803, 'd02_student');
tAssert(
    str_contains($htmlFailed, 'LỖI QUÉT TRÙNG LẶP') && str_contains($htmlFailed, '--'),
    "D02-04: Failed status renders '--' and 'LỖI QUÉT TRÙNG LẶP'"
);

// 2.4 Completed scan with genuine 0.00% score
seedSubmission($pdo, $copyrightService, 99804, '0.00', 'completed', $tempFileD02, $fileHashD02);
$htmlZero = renderCopyrightCertificate(99804, 'd02_student');
tAssert(
    str_contains($htmlZero, '0.0%') && str_contains($htmlZero, 'TRONG NGƯỠNG CHO PHÉP'),
    "D02-05: Genuine 0.0% on completed scan renders '0.0%' and 'TRONG NGƯỠNG CHO PHÉP (<15%)'"
);

// 2.5 Completed scan with warning 18.50% score
seedSubmission($pdo, $copyrightService, 99805, '18.50', 'completed', $tempFileD02, $fileHashD02);
$htmlWarning = renderCopyrightCertificate(99805, 'd02_student');
tAssert(
    str_contains($htmlWarning, '18.5%') && str_contains($htmlWarning, 'CẦN GIẢI TRÌNH (15-30%)'),
    "D02-06: 18.5% on completed scan renders '18.5%' and 'CẦN GIẢI TRÌNH (15-30%)'"
);

// 2.6 Completed scan with critical 35.00% score
seedSubmission($pdo, $copyrightService, 99806, '35.00', 'completed', $tempFileD02, $fileHashD02);
$htmlCritical = renderCopyrightCertificate(99806, 'd02_student');
tAssert(
    str_contains($htmlCritical, '35.0%') && str_contains($htmlCritical, 'VƯỢT NGƯỠNG TRÙNG LẶP (≥30%)'),
    "D02-07: 35.0% on completed scan renders '35.0%' and 'VƯỢT NGƯỠNG TRÙNG LẶP (≥30%)'"
);

// 2.7 Completed scan with out-of-range 150.00% score
seedSubmission($pdo, $copyrightService, 99807, '150.00', 'completed', $tempFileD02, $fileHashD02);
$htmlOutOfRange = renderCopyrightCertificate(99807, 'd02_student');
tAssert(
    str_contains($htmlOutOfRange, '--') && str_contains($htmlOutOfRange, 'CHƯA CÓ KẾT QUẢ QUÉT'),
    "D02-08: Out-of-bounds score (150%) safely rejected as '--' and 'CHƯA CÓ KẾT QUẢ QUÉT'"
);

// 2.8 Tampered ledger signature detection
seedSubmission($pdo, $copyrightService, 99808, '5.00', 'completed', $tempFileD02, $fileHashD02);
$pdo->exec("UPDATE copyright_ledger SET digital_signature = 'tampered_malicious_sig' WHERE submission_id = 99808;");
$htmlTampered = renderCopyrightCertificate(99808, 'd02_student');
tAssert(
    str_contains($htmlTampered, 'CẢNH BÁO: CHỨNG CHỈ BỊ CAN THIỆP'),
    "D02-09: Tampered ledger signature displays 'CẢNH BÁO: CHỨNG CHỈ BỊ CAN THIỆP' banner"
);

// Legacy and missing-artifact states use the actual production renderer.
$pdo->exec("UPDATE copyright_ledger SET digital_signature = '" . str_repeat('a',64) . "' WHERE submission_id=99807");
$htmlLegacy=renderCopyrightCertificate(99807,'d02_student');
tAssert(str_contains($htmlLegacy,'chữ ký của bản ghi cũ chưa được xác minh') && !str_contains($htmlLegacy,'(VERIFIED)'), 'R2-02 legacy certificate never asserts verified HMAC');
seedSubmission($pdo,$copyrightService,99809,'5.00','completed',$tempFileD02,$fileHashD02);
unlink($tempFileD02);
$htmlMissing=renderCopyrightCertificate(99809,'d02_student');
tAssert(str_contains($htmlMissing,'CHƯA THỂ XÁC MINH TỆP TÀI LIỆU') && !str_contains($htmlMissing,'(VERIFIED)'), 'R2-02 deleted artifact renders unavailable, never VERIFIED');



} catch (Throwable $e) {
    $failed++;
    fwrite(STDERR,'D01_D02_ABORTED: '.$e->getMessage().PHP_EOL);
} finally {
    // Only exact fixtures created in this locked, initially empty, per-run DB namespace.
    $pdo->exec('DELETE FROM copyright_ledger WHERE submission_id IN (99801,99802,99803,99804,99805,99806,99807,99808,99809)');
    $pdo->exec('DELETE FROM submissions WHERE id IN (99801,99802,99803,99804,99805,99806,99807,99808,99809)');
    $pdo->exec('DELETE FROM registrations WHERE id=99801');
    $pdo->exec('DELETE FROM topics WHERE id=99801');
    $pdo->exec("DELETE FROM users WHERE id IN (99801,99802) AND email LIKE '%@example.invalid'");
    if (isset($tempFileD02) && is_file($tempFileD02)) { unlink($tempFileD02); }
}

echo "\n============================================================\n";
echo "D01/D02 REMEDIATION SUITE SUMMARY: {$passed} PASSED, {$failed} FAILED\n";
echo "============================================================\n";

exit($failed > 0 ? 1 : 0);
