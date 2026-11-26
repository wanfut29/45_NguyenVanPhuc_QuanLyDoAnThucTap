<?php

declare(strict_types=1);

/**
 * tests/test_p1_security.php — M7.1B1 Core P1 Security & Boundary Hardening Test Suite
 * 
 * Verifies:
 * - P1-01: AutoAssignmentService canonical delegation to RegistrationBridge & zero raw SQL mutation.
 * - P1-02: Dean batch approval Topics boundary via TopicBridge & CSRF protection.
 * - P1-03: Raw exception suppression, zero stack traces to client, zero display_errors=1.
 * - P1-04: Authenticated token encryption (AES-256-GCM AEAD, random 12-byte nonce, tamper resistance).
 * - P1-05: TSA TLS peer verification enabled (fail-closed transport).
 * - Suite 6: Terminology Lock (Dean Approval Token ≠ digital signature).
 */

require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../shared/Infrastructure/Security/CsrfManager.php';

use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

$passed = 0;
$failed = 0;
$total = 0;

function it(string $description, callable $fn): void
{
    global $passed, $failed, $total;
    $total++;
    try {
        $fn();
        echo "  [PASS] {$description}\n";
        $passed++;
    } catch (\Throwable $e) {
        echo "  [FAIL] {$description}: " . $e->getMessage() . "\n";
        $failed++;
    }
}

function assertTrue(bool $condition, string $msg = "Expected true, got false"): void
{
    if (!$condition) {
        throw new \RuntimeException($msg);
    }
}

function assertFalse(bool $condition, string $msg = "Expected false, got true"): void
{
    if ($condition) {
        throw new \RuntimeException($msg);
    }
}

function assertEquals(mixed $expected, mixed $actual, string $msg = ""): void
{
    if ($expected !== $actual) {
        $eStr = var_export($expected, true);
        $aStr = var_export($actual, true);
        throw new \RuntimeException($msg ?: "Expected {$eStr}, got {$aStr}");
    }
}

echo "============================================================\n";
echo "   SMART-THESIS: M7.1B1 CORE P1 SECURITY TEST SUITE\n";
echo "============================================================\n\n";

// ─────────────────────────────────────────────────────────────
// SUITE 1: P1-01 AutoAssignmentService Boundary & Delegation
// ─────────────────────────────────────────────────────────────
echo "--- SUITE 1: P1-01 AutoAssignmentService Architecture & Delegation ---\n";

it("AUTO-01: AutoAssignmentService contains ZERO raw SQL mutations", function () {
    $code = file_get_contents(__DIR__ . '/../services/AutoAssignmentService.php');
    assertFalse(
        preg_match('/(INSERT\s+INTO|UPDATE\s+|DELETE\s+FROM)\s+registrations/i', $code) === 1,
        "AutoAssignmentService must not contain raw SQL mutations on registrations"
    );
    assertFalse(
        str_contains($code, 'execute('),
        "AutoAssignmentService must not call raw DB execute()"
    );
    assertFalse(
        str_contains($code, 'beginTransaction('),
        "AutoAssignmentService must not manage raw transactions directly"
    );
});

it("AUTO-02: AutoAssignmentService delegates to RegistrationBridge", function () {
    $code = file_get_contents(__DIR__ . '/../services/AutoAssignmentService.php');
    assertTrue(
        str_contains($code, 'RegistrationBridge::runAutoAllocation()'),
        "AutoAssignmentService must delegate to RegistrationBridge::runAutoAllocation()"
    );
});

it("AUTO-03: AutoAssignmentService declares autoAssignTopics() with array contract", function () {
    require_once __DIR__ . '/../services/AutoAssignmentService.php';
    $ref = new ReflectionMethod(\AutoAssignmentService::class, 'autoAssignTopics');
    assertEquals('array', (string)$ref->getReturnType(), "autoAssignTopics must declare array return type");
    
    $code = file_get_contents(__DIR__ . '/../services/AutoAssignmentService.php');
    assertTrue(str_contains($code, "'assigned_count' =>"), "Must return assigned_count");
    assertTrue(str_contains($code, "'error_count' =>"), "Must return error_count");
    assertTrue(str_contains($code, "'message' =>"), "Must return message");
});

// ─────────────────────────────────────────────────────────────
// SUITE 2: P1-02 Topics Batch Approval Boundary & CSRF
// ─────────────────────────────────────────────────────────────
echo "\n--- SUITE 2: P1-02 Topics Batch Approval Boundary & CSRF ---\n";

it("BATCH-01: batch_approve.php contains ZERO raw SQL UPDATE on topics", function () {
    $code = file_get_contents(__DIR__ . '/../api/dean/batch_approve.php');
    assertFalse(
        preg_match('/UPDATE\s+topics\s+SET/i', $code) === 1,
        "batch_approve.php must not contain raw SQL UPDATE on topics table"
    );
});

it("BATCH-02: batch_approve.php routes topic approvals via TopicBridge", function () {
    $code = file_get_contents(__DIR__ . '/../api/dean/batch_approve.php');
    assertTrue(
        str_contains($code, 'TopicBridge::approveTopic('),
        "batch_approve.php must call TopicBridge::approveTopic()"
    );
});

it("BATCH-03: batch_approve.php enforces CSRF validation via CsrfManager", function () {
    $code = file_get_contents(__DIR__ . '/../api/dean/batch_approve.php');
    assertTrue(
        str_contains($code, 'CsrfManager::validateToken('),
        "batch_approve.php must validate CSRF token via CsrfManager"
    );
});

it("BATCH-04: batch_approve.php rejects unauthenticated requests before any action", function () {
    $code = file_get_contents(__DIR__ . '/../api/dean/batch_approve.php');
    $authCheckPos = strpos($code, "!isLoggedIn() || currentRole() !== 'dean'");
    $csrfCheckPos = strpos($code, "CsrfManager::validateToken(");
    $mutationPos = strpos($code, '$res = TopicBridge::approveTopic(');

    assertTrue($authCheckPos !== false, "Must check auth first");
    assertTrue($csrfCheckPos !== false, "Must check CSRF second");
    assertTrue($authCheckPos < $csrfCheckPos, "Auth check must precede CSRF check");
    assertTrue($csrfCheckPos < $mutationPos, "CSRF check must precede any topic mutation");
});

it("BATCH-05: CsrfManager properly validates CSRF tokens", function () {
    $token = CsrfManager::generateToken('test_form');
    assertTrue(CsrfManager::validateToken($token, 'test_form'), "Valid token must pass");
    assertFalse(CsrfManager::validateToken('tampered_token', 'test_form'), "Tampered token must fail");
    assertFalse(CsrfManager::validateToken('', 'test_form'), "Empty token must fail");
    assertFalse(CsrfManager::validateToken(null, 'test_form'), "Null token must fail");
});

// ─────────────────────────────────────────────────────────────
// SUITE 3: P1-03 Raw Exception Suppression & display_errors
// ─────────────────────────────────────────────────────────────
echo "\n--- SUITE 3: P1-03 Raw Exception Suppression & display_errors ---\n";

it("EXC-01: No reachable production presentation file has display_errors=1", function () {
    $dirs = ['api', 'admin', 'student', 'lecturer', 'dean', 'enterprise'];
    foreach ($dirs as $dir) {
        $path = __DIR__ . '/../' . $dir;
        if (!is_dir($path)) continue;
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path));
        foreach ($files as $file) {
            if ($file->isDir() || $file->getExtension() !== 'php') continue;
            $code = file_get_contents($file->getPathname());
            assertFalse(
                preg_match('/ini_set\s*\(\s*[\'"]display_errors[\'"]\s*,\s*1\s*\)/i', $code) === 1,
                "File {$file->getFilename()} must not have display_errors = 1"
            );
        }
    }
});

it("EXC-02: get_student_history.php suppresses debug stack traces and raw error messages", function () {
    $code = file_get_contents(__DIR__ . '/../api/admin/get_student_history.php');
    assertFalse(
        str_contains($code, 'getTraceAsString()') && str_contains($code, "'trace' =>"),
        "get_student_history.php must not output stack trace to client"
    );
    assertFalse(
        str_contains($code, "'error' => \$e->getMessage()"),
        "get_student_history.php must not expose raw exception message to client"
    );
});

it("EXC-03: ai_suggest.php logs error server-side and returns generic response", function () {
    $code = file_get_contents(__DIR__ . '/../api/ai_suggest.php');
    assertTrue(
        str_contains($code, 'error_log('),
        "ai_suggest.php must log error server-side"
    );
    assertFalse(
        str_contains($code, "'message' => 'Lỗi hệ thống AI: ' . \$e->getMessage()"),
        "ai_suggest.php must not leak raw exception message"
    );
});

it("EXC-04: API endpoints log errors to server and return safe generic messages", function () {
    $endpoints = [
        __DIR__ . '/../api/ip/certify_tsa.php',
        __DIR__ . '/../api/sync_erp_chunk.php',
        __DIR__ . '/../api/bench_endpoint.php',
        __DIR__ . '/../api/dashboard_data.php',
        __DIR__ . '/../api/lecturers.php',
        __DIR__ . '/../api/proctoring/scan_code.php',
        __DIR__ . '/../api/read_notifications.php',
        __DIR__ . '/../api/b2b/approve_internship.php',
        __DIR__ . '/../api/admin/get_lecturer_info.php',
        __DIR__ . '/../api/admin/enterprises.php',
        __DIR__ . '/../api/admin/audit_topic.php',
        __DIR__ . '/../api/admin/analyze_topic.php',
        __DIR__ . '/../api/admin/verify_enterprise.php'
    ];
    foreach ($endpoints as $ep) {
        $c = file_get_contents($ep);
        assertTrue(str_contains($c, 'error_log('), "Endpoint must log error: " . basename($ep));
        assertFalse(
            str_contains($c, "echo json_encode(['success' => false, 'message' => \$e->getMessage()") ||
            str_contains($c, "echo json_encode(['status' => 'error', 'message' => \$e->getMessage()"),
            "Endpoint must not output unhandled \$e->getMessage() to client: " . basename($ep)
        );
    }
});

// ─────────────────────────────────────────────────────────────
// SUITE 4: P1-04 AEAD Token Cryptography & Tamper Resistance
// ─────────────────────────────────────────────────────────────
echo "\n--- SUITE 4: P1-04 Authenticated Token Cryptography (AES-256-GCM) ---\n";

it("CRYPTO-01: mask() produces versioned AEAD token (v2 format)", function () {
    $token = SecurityHelper::mask("DriveFile_123456789_SecretPayload");
    assertTrue(str_starts_with($token, 'v2.'), "Token must start with v2. prefix");
    $parts = explode('.', $token);
    assertEquals(4, count($parts), "Token must have 4 segments: v2.<nonce>.<ciphertext>.<tag>");
    $nonce = SecurityHelper::base64url_decode($parts[1]);
    $tag = SecurityHelper::base64url_decode($parts[3]);
    assertEquals(12, strlen($nonce), "Nonce must be 12 bytes");
    assertEquals(16, strlen($tag), "Authentication tag must be 16 bytes");
});

it("CRYPTO-02: unmask() correctly decodes valid v2 token", function () {
    $original = "GoogleDrive_Doc_ABC_XYZ_98765";
    $token = SecurityHelper::mask($original);
    $decrypted = SecurityHelper::unmask($token);
    assertEquals($original, $decrypted, "Decrypted text must match original");
});

it("CRYPTO-03: unmask() fails closed when ciphertext is tampered", function () {
    $original = "Sensitive_Payload_Confidential";
    $token = SecurityHelper::mask($original);
    $parts = explode('.', $token);
    
    // Tamper single character in ciphertext
    $cipherB64 = $parts[2];
    $cipherB64[0] = ($cipherB64[0] === 'A') ? 'B' : 'A';
    $tamperedToken = "v2.{$parts[1]}.{$cipherB64}.{$parts[3]}";

    $result = SecurityHelper::unmask($tamperedToken);
    assertEquals(null, $result, "Tampered ciphertext must return null (zero plaintext leakage)");
});

it("CRYPTO-04: unmask() fails closed when auth tag is tampered", function () {
    $original = "Sensitive_Payload_Confidential";
    $token = SecurityHelper::mask($original);
    $parts = explode('.', $token);
    
    // Tamper tag
    $tagB64 = $parts[3];
    $tagB64[0] = ($tagB64[0] === 'X') ? 'Y' : 'X';
    $tamperedToken = "v2.{$parts[1]}.{$parts[2]}.{$tagB64}";

    $result = SecurityHelper::unmask($tamperedToken);
    assertEquals(null, $result, "Tampered auth tag must return null");
});

it("CRYPTO-05: unmask() fails closed on malformed nonce or truncated segments", function () {
    $token = SecurityHelper::mask("TestPayload");
    $parts = explode('.', $token);
    
    // Malformed token with 2 parts
    assertEquals(null, SecurityHelper::unmask("v2.incomplete"), "Incomplete token must return null");
    
    // Malformed token with corrupted nonce length
    $badNonceB64 = SecurityHelper::base64url_encode("short");
    $badToken = "v2.{$badNonceB64}.{$parts[2]}.{$parts[3]}";
    assertEquals(null, SecurityHelper::unmask($badToken), "Wrong nonce length must return null");
});

it("CRYPTO-06: unmask() supports temporary legacy CTR token decoding", function () {
    $original = "Legacy_Gdrive_File_2025";
    $legacyNonce = "1234567890123456";
    $encrypted = openssl_encrypt($original, 'aes-256-ctr', SECRET_SALT, 0, $legacyNonce);
    $legacyToken = SecurityHelper::base64url_encode($encrypted);

    $decrypted = SecurityHelper::unmask($legacyToken);
    assertEquals($original, $decrypted, "Must decode legacy CTR token for temporary compatibility");
});

it("CRYPTO-07: Static nonce '1234567890123456' is NOT used for new mask() tokens", function () {
    $code = file_get_contents(__DIR__ . '/../includes/security.php');
    $maskFuncPos = strpos($code, 'function mask(');
    $unmaskFuncPos = strpos($code, 'function unmask(');
    $maskCode = substr($code, $maskFuncPos, $unmaskFuncPos - $maskFuncPos);
    assertFalse(
        str_contains($maskCode, '1234567890123456'),
        "mask() must not use static nonce"
    );
    assertTrue(
        str_contains($maskCode, 'random_bytes(12)'),
        "mask() must generate random 12-byte nonce"
    );
});

// ─────────────────────────────────────────────────────────────
// SUITE 5: P1-05 TSA TLS Peer Verification
// ─────────────────────────────────────────────────────────────
echo "\n--- SUITE 5: P1-05 TSA TLS Transport Hardening ---\n";

it("TLS-01: TSAProvider sets CURLOPT_SSL_VERIFYPEER to true", function () {
    $code = file_get_contents(__DIR__ . '/../services/TSAProvider.php');
    assertTrue(
        str_contains($code, 'CURLOPT_SSL_VERIFYPEER, true'),
        "TSAProvider must enable CURLOPT_SSL_VERIFYPEER"
    );
    assertFalse(
        str_contains($code, 'CURLOPT_SSL_VERIFYPEER, false'),
        "TSAProvider must not disable CURLOPT_SSL_VERIFYPEER"
    );
});

it("TLS-02: TSAProvider sets CURLOPT_SSL_VERIFYHOST to 2", function () {
    $code = file_get_contents(__DIR__ . '/../services/TSAProvider.php');
    assertTrue(
        str_contains($code, 'CURLOPT_SSL_VERIFYHOST, 2'),
        "TSAProvider must enable CURLOPT_SSL_VERIFYHOST = 2"
    );
});

it("TLS-03: Whole codebase contains ZERO CURLOPT_SSL_VERIFYPEER = false", function () {
    $output = [];
    exec("grep -Rni 'CURLOPT_SSL_VERIFYPEER,\s*false' " . escapeshellarg(__DIR__ . '/..') . " --exclude-dir=tests --exclude-dir=vendor", $output);
    assertEquals(0, count($output), "Zero files may disable CURLOPT_SSL_VERIFYPEER: " . implode('; ', $output));
});

// ─────────────────────────────────────────────────────────────
// SUITE 6: Terminology Lock
// ─────────────────────────────────────────────────────────────
echo "\n--- SUITE 6: Terminology Compliance Lock ---\n";

it("TERM-01: Dean Approval Token is preserved and distinct from digital signature", function () {
    $code = file_get_contents(__DIR__ . '/../api/dean/batch_approve.php');
    assertFalse(
        str_contains(strtolower($code), 'dean digital signature'),
        "Must not refer to Dean Approval Token as digital signature"
    );
});

it("TERM-02: Codebase preserves TSA != Blockchain terminology", function () {
    $code = file_get_contents(__DIR__ . '/../services/TSAProvider.php');
    assertFalse(
        str_contains(strtolower($code), 'blockchain'),
        "TSAProvider must not refer to RFC 3161 timestamp as blockchain"
    );
});

echo "\n============================================================\n";
echo "M7.1B1 SECURITY TEST RESULTS: {$passed} PASSED, {$failed} FAILED\n";
echo "============================================================\n";

if ($failed > 0) {
    exit(1);
}
exit(0);
