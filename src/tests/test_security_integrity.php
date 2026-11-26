<?php
/**
 * tests/test_security_integrity.php
 * 
 * Kiểm thử tính toàn vẹn dữ liệu: 
 * 1. Chữ ký số B2B (DigitalSignatureService)
 * 2. Legacy local timestamp integrity proof (TSAProvider)
 */

require_once __DIR__ . '/TestAssistant.php';
require_once __DIR__ . '/../services/DigitalSignatureService.php';
require_once __DIR__ . '/../services/TSAProvider.php';

$securityPassed=0; $securityFailed=0;
function securityAssert(bool $condition,string $message): void {
    global $securityPassed,$securityFailed;
    $condition ? $securityPassed++ : $securityFailed++;
    TestAssistant::assert($condition,$message);
}

// Mock ENV
if (!function_exists('env')) {
    function env($k, $d) { return $d; }
}
if (!function_exists('query')) {
    function query($sql, $params) { return true; } // Mock DB query
}

TestAssistant::section("TESTING: B2B Digital Signature");

$sigService = new DigitalSignatureService();
$data = [
    'student_id' => 123,
    'enterprise_id' => 1,
    'expiry' => '2026-12-31'
];

$signature = $sigService->signInternshipAcceptance($data);
TestAssistant::log("Signature generated: $signature");

// 1. Kiểm tra xác thực đúng
$isValid = $sigService->verifySignature($data, $signature);
securityAssert($isValid === true, "Chữ ký hợp lệ phải được xác thực đúng.");

// 2. Chế độ phá hoại: Thay đổi dữ liệu
$tamperedData = $data;
$tamperedData['student_id'] = 456;
$isInvalid = $sigService->verifySignature($tamperedData, $signature);
securityAssert($isInvalid === false, "Dữ liệu bị thay đổi phải khiến chữ ký không hợp lệ.");

TestAssistant::section("TESTING: LEGACY LOCAL TIMESTAMP INTEGRITY");

$tsa = new TSAProvider();
// Tạo file giả để test
$tempFile = tempnam(sys_get_temp_dir(), 'm61r_tsa_');
file_put_contents($tempFile, "Nội dung khóa luận tuyệt mật 2026.");

$testDb=\SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance();
$testDb->beginTransaction();
try {
    $parent=$testDb->fetchOne("SELECT student_id,topic_id,lecturer_id FROM registrations WHERE student_id IS NOT NULL AND topic_id IS NOT NULL AND lecturer_id IS NOT NULL LIMIT 1");
    if (!$parent) throw new RuntimeException('Security fixture requires a valid registration relationship.');
    $testDb->execute("INSERT INTO registrations (student_id,topic_id,lecturer_id,status) VALUES (?,?,?,'approved')",array_values($parent));
    $fixtureRegistration=(int)$testDb->lastInsertId();
    $proof = $tsa->issueTimestamp($fixtureRegistration, $tempFile);
    securityAssert($testDb->fetchOne("SELECT id FROM tsa_records WHERE registration_id=?",[$fixtureRegistration])!==null,'Legacy integrity proof must be persisted against a real fixture registration.');
    TestAssistant::log("Legacy integrity proof issued: " . $proof['proof_signature']);

    // 1. Xác thực proof đúng
    $isVerified = $tsa->verifyProof($proof['file_hash'], $proof['timestamp'], $proof['proof_signature']);
    securityAssert($isVerified === true, "Bằng chứng toàn vẹn nội bộ phải hợp lệ với file gốc.");

    // 2. Phá hoại: Đổi nội dung file
    file_put_contents($tempFile, "Nội dung đã bị sửa đổi!");
    $newHash = hash_file('sha256', $tempFile);
    $isInvalidProof = $tsa->verifyProof($newHash, $proof['timestamp'], $proof['proof_signature']);
    securityAssert($isInvalidProof === false, "Bằng chứng toàn vẹn nội bộ phải thất bại nếu nội dung file bị thay đổi.");

} finally {
    $testDb->rollBack();
    if (file_exists($tempFile)) unlink($tempFile);
}

TestAssistant::log("Security Integrity testing completed.");

echo "SECURITY RESULTS: {$securityPassed}/".($securityPassed+$securityFailed)." Passed\n";
exit($securityFailed>0 ? 1 : 0);
