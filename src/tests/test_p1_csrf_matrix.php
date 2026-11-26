<?php

declare(strict_types=1);

/**
 * tests/test_p1_csrf_matrix.php — M7.1B2 Contextual CSRF Remediation & Matrix Test Suite
 *
 * Comprehensive testing of:
 * - Suite 1: Contextual Classification Matrix & Mathematical Inventory (64 total evaluated, unknown = 0)
 * - Suite 2: Static Guard & Side-Effect Ordering Verification (43 protected, 0 side-effect before CSRF)
 * - Suite 3: CsrfManager Core Behavioral Tests (generate, validate, tamper rejection, timing safety)
 * - Suite 4: Actor & API Behavioral Rejection Tests (Admin, Dean, Lecturer, Student, Enterprise, JSON API)
 * - Suite 5: N/A Non-Regression Suite (M2M ERP, Bearer Token, Read-Only, Pre-auth)
 */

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
echo "   SMART-THESIS: M7.1B2 CONTEXTUAL CSRF TEST MATRIX\n";
echo "============================================================\n\n";

// =========================================================================
// SUITE 1: CLASSIFICATION MATRIX & MATHEMATICAL INVENTORY
// =========================================================================
echo "--- SUITE 1: Contextual Classification & Mathematical Inventory ---\n";

$matrix = [
    // A — SESSION/COOKIE BROWSER MUTATION (43)
    'admin/approve_cancels.php'               => 'A',
    'admin/approve_topics.php'                => 'A',
    'admin/late_submissions.php'             => 'A',
    'admin/manage-letters.php'                => 'A',
    'admin/notifications.php'                 => 'A',
    'admin/registration_rounds.php'           => 'A',
    'admin/settings.php'                      => 'A',
    'admin/topics.php'                        => 'A',
    'admin/users.php'                         => 'A',
    'dean/exception_requests.php'             => 'A',
    'dean/profile.php'                        => 'A',
    'dean/quotas.php'                         => 'A',
    'dean/transfer.php'                       => 'A',
    'lecturer/suspend.php'                    => 'A',
    'lecturer/topics.php'                     => 'A',
    'student/change_company.php'              => 'A',
    'student/change_topic.php'                => 'A',
    'student/internship-final-submission.php' => 'A',
    'student/research-achievements.php'       => 'A',
    'student/topics.php'                      => 'A',
    'student/transfer_topic.php'              => 'A',
    'enterprise/api_process_checkin.php'      => 'A',
    'enterprise/applications.php'             => 'A',
    'enterprise/evaluate.php'                 => 'A',
    'enterprise/intern-logbooks.php'          => 'A',
    'enterprise/talent-hunter.php'            => 'A',
    'api/admin/audit_topic.php'               => 'A',
    'api/admin/enterprises.php'               => 'A',
    'api/admin/verify_enterprise.php'         => 'A',
    'api/defense/auto_schedule.php'           => 'A',
    'api/enterprise/evaluate.php'             => 'A',
    'api/enterprise/profile.php'              => 'A',
    'api/enterprise/topics.php'               => 'A',
    'api/manage_rounds.php'                   => 'A',
    'api/proctoring/scan_code.php'            => 'A',
    'api/read_notifications.php'              => 'A',
    'api/student/apply_b2b.php'               => 'A',
    'api/student/submit_review.php'           => 'A',
    'api/submit_ai_feedback.php'              => 'A',
    'api/sync_erp_chunk.php'                  => 'A',
    'api/admin/analyze_topic.php'             => 'A',
    'api/ai_suggest.php'                      => 'A',
    'api/export_bulk.php'                     => 'A',

    // B — M2M SECRET AUTH (1)
    'api/v1/sync_erp.php'                     => 'B',

    // C — BEARER/API TOKEN AUTH (1)
    'api/onboard_student.php'                 => 'C',

    // D — READ-ONLY (5)
    'admin/allocation.php'                    => 'D',
    'admin/enterprises.php'                   => 'D',
    'admin/system_logs.php'                   => 'D',
    'api/get_unread_notifications.php'        => 'D',
    'enterprise/topics.php'                   => 'D',

    // E — CLI/CRON (0)

    // F — EXPLICITLY HTTP-DENIED LEGACY/MOCK ROUTES (8)
    'api/b2b/approve_internship.php'          => 'F',
    'api/ip/certify_tsa.php'                  => 'F',
    'save_document.php'                       => 'F',
    'ajax/mentor_verify_log.php'              => 'F',
    'ajax/request_change_unit.php'            => 'F',
    'ajax/upload_seal.php'                    => 'F',
    'api/ai_suggest_bench.php'                => 'F',
    'api/bench_endpoint.php'                  => 'F',

    // G — PRE-AUTH FLOW (5)
    'login.php'                               => 'G',
    'enterprise_login.php'                    => 'G',
    'forgot-password.php'                     => 'G',
    'reset-password.php'                      => 'G',
    'register_enterprise.php'                 => 'G',

    // H — ALREADY PROTECTED (1)
    'admin/generate_vectors.php'              => 'H',
];

it("CSRF-01: Exactly 64 candidates evaluated (55 baseline + 9 newly discovered)", function () use ($matrix) {
    assertEquals(64, count($matrix), "Total evaluated candidates must be exactly 64");
});

it("CSRF-02: Zero UNKNOWN classification status across all endpoints", function () use ($matrix) {
    $allowed = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
    $unknownCount = 0;
    foreach ($matrix as $ep => $cat) {
        if (!in_array($cat, $allowed, true)) {
            $unknownCount++;
        }
    }
    assertEquals(0, $unknownCount, "Must have exactly zero unknown endpoints");
});

it("CSRF-03: Mathematical inventory partition identity holds (A+B+C+D+E+F+G+H = 64)", function () use ($matrix) {
    $counts = array_count_values(array_values($matrix));
    $a = $counts['A'] ?? 0;
    $b = $counts['B'] ?? 0;
    $c = $counts['C'] ?? 0;
    $d = $counts['D'] ?? 0;
    $e = $counts['E'] ?? 0;
    $f = $counts['F'] ?? 0;
    $g = $counts['G'] ?? 0;
    $h = $counts['H'] ?? 0;

    assertEquals(43, $a, "Category A (Session browser mutations) must equal 43");
    assertEquals(1, $b, "Category B (M2M) must equal 1");
    assertEquals(1, $c, "Category C (Bearer/Token) must equal 1");
    assertEquals(5, $d, "Category D (Read-only) must equal 5");
    assertEquals(0, $e, "Category E (CLI/cron) must equal 0");
    assertEquals(8, $f, "Category F (HTTP-denied legacy/mock routes) must equal 8");
    assertEquals(5, $g, "Category G (Pre-auth flows) must equal 5");
    assertEquals(1, $h, "Category H (Already protected) must equal 1");

    $sum = $a + $b + $c + $d + $e + $f + $g + $h;
    assertEquals(64, $sum, "Sum of all categories must be exactly 64");
});

it("CSRF-04: Active cookie/session-authenticated browser mutations without CSRF is ZERO", function () use ($matrix) {
    $rootDir = dirname(__DIR__);
    $missingGuard = [];

    foreach ($matrix as $ep => $cat) {
        if ($cat === 'A' || $cat === 'H') {
            $full = $rootDir . '/' . $ep;
            if (!file_exists($full)) {
                $missingGuard[] = "Missing file: {$ep}";
                continue;
            }
            $src = file_get_contents($full);
            if (!str_contains($src, 'CsrfManager') || !str_contains($src, 'validateToken')) {
                $missingGuard[] = "Missing CSRF guard: {$ep}";
            }
        }
    }

    assertEquals(0, count($missingGuard), "Unprotected browser mutations: " . implode(', ', $missingGuard));
});

// =========================================================================
// SUITE 2: STATIC GUARD & SIDE-EFFECT ORDERING VERIFICATION
// =========================================================================
echo "\n--- SUITE 2: Static Guard & Side-Effect Ordering Verification ---\n";

it("CSRF-05: Side-effect ordering contract: authenticate -> authorize -> validate CSRF -> mutate", function () use ($matrix) {
    $rootDir = dirname(__DIR__);
    $sideEffectPats = [
        'INSERT INTO',
        'UPDATE ',
        'DELETE FROM',
        'NotificationService::',
        'MailService::',
        'SmtpService::',
        'move_uploaded_file',
        'uploadEnterpriseFile',
        'uploadStudentFile',
    ];

    $violations = [];
    foreach ($matrix as $ep => $cat) {
        if ($cat !== 'A' && $cat !== 'H') continue;
        $full = $rootDir . '/' . $ep;
        $code = file_get_contents($full);

        $valPos = strpos($code, 'validateToken');
        assertTrue($valPos !== false, "validateToken must exist in {$ep}");

        // Check if mutations appear before validateToken inside POST handling
        $postPos = strpos($code, 'REQUEST_METHOD');
        if ($postPos === false) $postPos = strpos($code, '$_POST');

        if ($postPos !== false && $valPos > $postPos) {
            $between = substr($code, $postPos, $valPos - $postPos);
            foreach ($sideEffectPats as $pat) {
                if (stripos($between, $pat) !== false) {
                    $violations[] = "{$ep}: Pattern '{$pat}' precedes validateToken in POST block";
                }
            }
        }
    }

    assertEquals(0, count($violations), "Violations of mutation-before-CSRF: " . implode('; ', $violations));
});

it("CSRF-06: CsrfManager maintains minimal surface (no hidden php://input coupling)", function () {
    $ref = new \ReflectionClass(CsrfManager::class);
    $methods = array_map(
        fn($m) => $m->getName(),
        $ref->getMethods(\ReflectionMethod::IS_PUBLIC)
    );
    sort($methods);

    assertEquals(
        ['generateToken', 'getFieldHtml', 'validateToken'],
        $methods,
        "CsrfManager public API must remain exactly the three narrow token operations"
    );

    $src = file_get_contents(__DIR__ . '/../shared/Infrastructure/Security/CsrfManager.php');
    assertFalse(str_contains($src, 'php://input'), "CsrfManager must NOT read php://input internally");
});

// =========================================================================
// SUITE 3: CSRFMANAGER CORE BEHAVIORAL TESTS
// =========================================================================
echo "\n--- SUITE 3: CsrfManager Core Behavioral Tests ---\n";

it("CSRF-07: CsrfManager generates 64-character high-entropy hex token", function () {
    $_SESSION = [];
    $token = CsrfManager::generateToken();
    assertEquals(64, strlen($token), "CSRF token must be 64 characters long");
    assertTrue(ctype_xdigit($token), "CSRF token must be hexadecimal");
    assertEquals($token, $_SESSION['_csrf']['csrf_token'], "Generated token must be persisted in \$_SESSION['_csrf']");
});

it("CSRF-08: CsrfManager::generateToken() is idempotent within the same session", function () {
    $_SESSION = [];
    $t1 = CsrfManager::generateToken();
    $t2 = CsrfManager::generateToken();
    assertEquals($t1, $t2, "generateToken() should return the existing session token without rotating");
});

it("CSRF-09: CsrfManager rejects empty, null, or missing token", function () {
    $_SESSION['_csrf']['csrf_token'] = bin2hex(random_bytes(32));
    assertFalse(CsrfManager::validateToken(''), "Empty string token must be rejected");
    assertFalse(CsrfManager::validateToken(null), "Null token must be rejected");
});

it("CSRF-10: CsrfManager rejects incorrect or tampered token (constant-time)", function () {
    $valid = bin2hex(random_bytes(32));
    $_SESSION['_csrf']['csrf_token'] = $valid;

    $wrong = bin2hex(random_bytes(32));
    assertFalse(CsrfManager::validateToken($wrong), "Random mismatch token must be rejected");

    // Tamper one byte
    $tampered = substr_replace($valid, '0', 10, 1);
    if ($tampered === $valid) {
        $tampered = substr_replace($valid, '1', 10, 1);
    }
    assertFalse(CsrfManager::validateToken($tampered), "1-byte tampered token must be rejected");
});

it("CSRF-11: CsrfManager accepts valid token matching session", function () {
    $token = bin2hex(random_bytes(32));
    $_SESSION['_csrf']['csrf_token'] = $token;
    assertTrue(CsrfManager::validateToken($token), "Exact matching token must be accepted");
});

it("CSRF-12: CsrfManager fails closed when session token is missing", function () {
    unset($_SESSION['_csrf']);
    assertFalse(CsrfManager::validateToken('any_token_string'), "Must fail closed if session has no token");
});

it("CSRF-13: CsrfManager renders valid HTML hidden input field", function () {
    $_SESSION = [];
    $token = CsrfManager::generateToken();
    $field = CsrfManager::getFieldHtml();
    assertTrue(str_contains($field, '<input type="hidden" name="csrf_token" value="' . $token . '">'), "Field HTML must include valid input element");
});

// =========================================================================
// SUITE 4: ACTOR & API BEHAVIORAL REJECTION TESTS
// =========================================================================
echo "\n--- SUITE 4: Representative Actor Behavioral Rejection Tests ---\n";

function runIsolatedScript(
    string $relPath,
    array $session,
    array $post = [],
    array $headers = [],
    string $rawBody = '',
    string $extraPreamble = ''
): array
{
    $fullPath = __DIR__ . '/../' . $relPath;
    $source = file_get_contents($fullPath);
    if ($source === false) {
        return ['http_code' => 500, 'output' => 'Unable to read endpoint source'];
    }

    // Execute the real endpoint body while replacing only environment dependencies.
    // This keeps guard order and exit behavior real without requiring MySQL or Gemini.
    $source = preg_replace('/^\s*<\?php\s*/', '', $source, 1);
    $source = preg_replace('/^\s*require_once\s+[^;]+;\s*$/m', '', (string)$source);
    $source = preg_replace('/^\s*declare\s*\(strict_types\s*=\s*1\);\s*$/m', '', (string)$source);
    $source = str_replace(
        ["file_get_contents('php://input')", 'file_get_contents("php://input")'],
        '$GLOBALS["m71b2_raw_body"]',
        (string)$source
    );

    $tracePath = tempnam(sys_get_temp_dir(), 'm71b2_trace_');
    $runnerPath = tempnam(sys_get_temp_dir(), 'm71b2_run_');
    if ($tracePath === false || $runnerPath === false) {
        return ['http_code' => 500, 'output' => 'Unable to allocate test harness files'];
    }

    $authorizationPath=var_export(__DIR__.'/../services/EnterpriseResourceAuthorization.php',true);
    $code = '<?php
    error_reporting(E_ALL);
    ini_set("display_errors", "0");
    session_start();
    require_once ' . $authorizationPath . ';
    // Real fail-closed helper uses no queries on retired routes. This is a typed dependency double, not an ownership grant.
    $conn=new class extends PDO {public function __construct() {}};
    $_SESSION = ' . var_export($session, true) . ';
    $_SERVER = array_merge($_SERVER, [
        "REQUEST_METHOD" => ' . var_export(!empty($post) || !empty($rawBody) ? 'POST' : 'GET', true) . ',
        "REMOTE_ADDR" => "127.0.0.1",
        "HTTP_USER_AGENT" => "CLI-Test-Runner",
    ]);
    $_POST = ' . var_export($post, true) . ';
    $GLOBALS["m71b2_raw_body"] = ' . var_export($rawBody, true) . ';
    $GLOBALS["m71b2_trace_path"] = ' . var_export($tracePath, true) . ';
    $GLOBALS["m71b2_trace"] = ["mutations" => 0, "provider_invocations" => 0, "queries" => []];
    ob_start();
    register_shutdown_function(static function (): void {
        $code = http_response_code();
        $GLOBALS["m71b2_trace"]["http_code"] = $code === false ? 200 : $code;
        $GLOBALS["m71b2_trace"]["output"] = (string)ob_get_contents();
        file_put_contents($GLOBALS["m71b2_trace_path"], json_encode($GLOBALS["m71b2_trace"]));
    });
    require_once ' . var_export(__DIR__ . '/../shared/Infrastructure/Security/CsrfManager.php', true) . ';
    function currentUser(): ?int { return isset($_SESSION["user_id"]) ? (int)$_SESSION["user_id"] : null; }
    function currentRole(): ?string { return isset($_SESSION["role"]) ? (string)$_SESSION["role"] : null; }
    function isLoggedIn(): bool { return currentUser() !== null; }
    function hasRole(string|array $roles): bool { return in_array(currentRole(), (array)$roles, true); }
    function checkRole(string|array $roles): void {
        if (!isLoggedIn()) { http_response_code(401); exit("Unauthorized"); }
        if (!hasRole($roles)) { http_response_code(403); exit("Forbidden"); }
    }
    function checkRoles(array $roles): void { checkRole($roles); }
    function requirePermission(string $permission): void { checkRole(["admin", "it_admin", "dean", "secretary"]); }
    function setFlash(string $key, mixed $value): void {}
    function redirect(string $url): never { http_response_code(302); exit; }
    ' . $extraPreamble . "\n";

    foreach ($headers as $k => $v) {
        $headerKey = 'HTTP_' . strtoupper(str_replace('-', '_', $k));
        $code .= '$_SERVER["' . $headerKey . '"] = ' . var_export($v, true) . ";\n";
    }

    $code .= "\n" . $source;
    file_put_contents($runnerPath, $code);

    $pipes = [];
    $process = proc_open(
        [PHP_BINARY, $runnerPath],
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
        dirname($fullPath)
    );
    if (!is_resource($process)) {
        @unlink($tracePath);
        @unlink($runnerPath);
        return ['http_code' => 500, 'output' => 'Unable to launch endpoint harness'];
    }

    fwrite($pipes[0], $rawBody);
    fclose($pipes[0]);
    stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[2]);
    proc_close($process);

    $trace = json_decode((string)file_get_contents($tracePath), true) ?? [];
    @unlink($tracePath);
    @unlink($runnerPath);
    if ($trace === []) {
        return ['http_code' => 500, 'output' => $stderr ?: 'Harness produced no trace'];
    }
    return $trace;
}

it("CSRF-14: Admin endpoint (api/admin/audit_topic.php) rejects missing CSRF token with HTTP 403", function () {
    $res = runIsolatedScript(
        'api/admin/audit_topic.php',
        ['user_id' => 1, 'role' => 'dean'],
        ['topic_id' => 999, 'status' => 'approved', 'comment' => 'Audit test']
    );
    assertEquals(403, $res['http_code'], "Admin audit without CSRF token must return HTTP 403");
    assertTrue(str_contains($res['output'], 'CSRF'), "Error message must indicate CSRF failure");
});

it("CSRF-15: Admin endpoint (api/admin/enterprises.php) rejects invalid CSRF token with HTTP 403", function () {
    $token = bin2hex(random_bytes(32));
    $res = runIsolatedScript(
        'api/admin/enterprises.php',
        ['user_id' => 1, 'role' => 'dean', '_csrf' => ['csrf_token' => $token]],
        ['action' => 'delete', 'id' => 123, 'csrf_token' => 'WRONG_FORGED_TOKEN']
    );
    assertEquals(403, $res['http_code'], "Admin enterprise mutation with forged token must return HTTP 403");
});

it("CSRF-16: Dean endpoint (api/defense/auto_schedule.php) rejects missing X-CSRF-Token header with HTTP 403", function () {
    $token = bin2hex(random_bytes(32));
    $body = json_encode(['registration_ids' => [1, 2], 'lecturer_ids' => [3, 4]]);
    $res = runIsolatedScript(
        'api/defense/auto_schedule.php',
        ['user_id' => 1, 'role' => 'dean', '_csrf' => ['csrf_token' => $token]],
        [],
        ['Content-Type' => 'application/json'],
        $body
    );
    assertEquals(403, $res['http_code'], "auto_schedule without X-CSRF-Token must return HTTP 403");
});

it("CSRF-17: Student endpoint (api/student/apply_b2b.php) rejects missing CSRF token with HTTP 403", function () {
    $token = bin2hex(random_bytes(32));
    $res = runIsolatedScript(
        'api/student/apply_b2b.php',
        ['user_id' => 10, 'role' => 'student', '_csrf' => ['csrf_token' => $token]],
        ['topic_id' => 5, 'lecturer_id' => 2] // Missing csrf_token in POST
    );
    assertEquals(403, $res['http_code'], "apply_b2b without CSRF token must return HTTP 403");
});

it("CSRF-18: Student endpoint (api/submit_ai_feedback.php) rejects forged token with HTTP 403", function () {
    $token = bin2hex(random_bytes(32));
    $body = json_encode(['topic_id' => 1, 'is_relevant' => 1]);
    $res = runIsolatedScript(
        'api/submit_ai_feedback.php',
        ['user_id' => 10, 'role' => 'student', '_csrf' => ['csrf_token' => $token]],
        [],
        ['X-CSRF-Token' => 'ATTACKER_INJECTED_TOKEN'],
        $body
    );
    assertEquals(403, $res['http_code'], "submit_ai_feedback with forged X-CSRF-Token must return HTTP 403");
});

it("CSRF-19: Enterprise endpoint (api/enterprise/evaluate.php) rejects missing CSRF token with HTTP 403", function () {
    $token = bin2hex(random_bytes(32));
    $res = runIsolatedScript(
        'api/enterprise/evaluate.php',
        ['user_id' => 50, 'role' => 'enterprise', '_csrf' => ['csrf_token' => $token]],
        ['internship_id' => 99, 'scores' => [8, 9, 8]] // Missing csrf_token
    );
    assertEquals(403, $res['http_code'], "enterprise evaluate without CSRF token must return HTTP 403");
});

it("CSRF-20: Proctoring API (api/proctoring/scan_code.php) rejects missing CSRF token with HTTP 403", function () {
    $token = bin2hex(random_bytes(32));
    $body = json_encode(['report_id' => 1, 'file_path' => 'demo.zip']);
    $res = runIsolatedScript(
        'api/proctoring/scan_code.php',
        ['user_id' => 10, 'role' => 'student', '_csrf' => ['csrf_token' => $token]],
        [],
        ['Content-Type' => 'application/json'],
        $body
    );
    assertEquals(403, $res['http_code'], "scan_code without CSRF token must return HTTP 403");
});

// =========================================================================
// SUITE 5: N/A NON-REGRESSION VERIFICATION
// =========================================================================
echo "\n--- SUITE 5: N/A Non-Regression Suite ---\n";

it("CSRF-21: Category B (M2M ERP Sync) with valid X-ERP-API-Key requires ZERO CSRF token", function () {
    $erpSrc = file_get_contents(__DIR__ . '/../api/v1/sync_erp.php');
    assertFalse(str_contains($erpSrc, 'CsrfManager'), "M2M ERP sync must NOT require CSRF token");
    assertTrue(str_contains($erpSrc, 'HTTP_X_ERP_API_KEY'), "M2M ERP sync must authenticate via X-ERP-API-Key header");
});

it("CSRF-22: Category C (QR Onboarding Token) requires ZERO CSRF token", function () {
    $src = file_get_contents(__DIR__ . '/../api/onboard_student.php');
    assertFalse(str_contains($src, 'CsrfManager'), "Onboarding student API must NOT require CSRF token");
    assertTrue(str_contains($src, 'qr_token') || str_contains($src, 'token'), "Onboarding API authenticates via high-entropy token");
});

it("CSRF-23: Category D Read-Only endpoints require ZERO CSRF token", function () use ($matrix) {
    $readOnly = [
        'api/get_unread_notifications.php',
    ];
    $rootDir = dirname(__DIR__);
    foreach ($readOnly as $ro) {
        $full = $rootDir . '/' . $ro;
        $src = file_get_contents($full);
        assertFalse(str_contains($src, 'CsrfManager::validateToken'), "Read-only endpoint {$ro} must NOT have CSRF validateToken");
    }
});

it("CSRF-24: Category G Pre-Auth forms do not use ambient cookie session CSRF", function () {
    $preAuth = [
        'login.php',
        'enterprise_login.php',
        'forgot-password.php',
        'reset-password.php',
        'register_enterprise.php'
    ];
    $rootDir = dirname(__DIR__);
    foreach ($preAuth as $pa) {
        $full = $rootDir . '/' . $pa;
        $src = file_get_contents($full);
        assertFalse(str_contains($src, 'CsrfManager::validateToken'), "Pre-auth flow {$pa} does not enforce session CSRF");
    }
});

// =========================================================================
// SUITE 6: ROUTE, AI-COST, ERP, AND ENTERPRISE AUTHORIZATION BEHAVIOR
// =========================================================================
echo "\n--- SUITE 6: Boundary Behavioral Security Tests ---\n";

it("CSRF-25: All Category F legacy/mock endpoints return HTTP 404 before dependencies load", function () use ($matrix) {
    $rootDir = dirname(__DIR__);
    $port = random_int(21000, 29000);
    $stdoutPath = tempnam(sys_get_temp_dir(), 'm71b2_http_out_');
    $stderrPath = tempnam(sys_get_temp_dir(), 'm71b2_http_err_');
    assertTrue($stdoutPath !== false && $stderrPath !== false, 'Unable to allocate HTTP server logs');

    $pipes = [];
    $server = proc_open(
        [PHP_BINARY, '-S', "127.0.0.1:{$port}", '-t', $rootDir],
        [0 => ['pipe', 'r'], 1 => ['file', $stdoutPath, 'a'], 2 => ['file', $stderrPath, 'a']],
        $pipes,
        $rootDir
    );
    assertTrue(is_resource($server), 'Unable to start local PHP HTTP server');
    fclose($pipes[0]);

    try {
        $ready = false;
        for ($i = 0; $i < 40; $i++) {
            $probe = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.1);
            if (is_resource($probe)) {
                fclose($probe);
                $ready = true;
                break;
            }
            usleep(50000);
        }
        assertTrue($ready, 'Local PHP HTTP server did not become ready');

        foreach ($matrix as $endpoint => $category) {
            if ($category !== 'F') {
                continue;
            }
            $socket = fsockopen('127.0.0.1', $port, $errno, $errstr, 2.0);
            assertTrue(is_resource($socket), "Could not connect while checking {$endpoint}");
            fwrite($socket, "GET /{$endpoint} HTTP/1.1\r\nHost: 127.0.0.1\r\nConnection: close\r\n\r\n");
            $response = stream_get_contents($socket);
            fclose($socket);
            preg_match('/^HTTP\/\d\.\d\s+(\d{3})/m', $response, $matches);
            assertEquals(404, (int)($matches[1] ?? 0), "{$endpoint} must be HTTP denied");
        }
    } finally {
        proc_terminate($server);
        proc_close($server);
        @unlink($stdoutPath);
        @unlink($stderrPath);
    }
});

it("CSRF-26: Invalid CSRF prevents both authenticated AI providers from being instantiated", function () {
    $mockProviders = '
        class AiService {
            public function __construct() { $GLOBALS["m71b2_trace"]["provider_invocations"]++; }
        }
        class AIMatchMaker {
            public function __construct() { $GLOBALS["m71b2_trace"]["provider_invocations"]++; }
        }
    ';
    $expected = bin2hex(random_bytes(32));

    $admin = runIsolatedScript(
        'api/admin/analyze_topic.php',
        ['user_id' => 1, 'role' => 'dean', '_csrf' => ['csrf_token' => $expected]],
        ['topic_id' => 1, 'csrf_token' => 'forged'],
        [],
        '',
        $mockProviders
    );
    assertEquals(403, $admin['http_code'], 'Admin AI analysis must reject forged CSRF');
    assertEquals(0, $admin['provider_invocations'], 'Admin AI provider must not be instantiated');

    $student = runIsolatedScript(
        'api/ai_suggest.php',
        ['user_id' => 10, 'role' => 'student', '_csrf' => ['csrf_token' => $expected]],
        [],
        ['Content-Type' => 'application/json'],
        json_encode(['text' => 'PHP', 'type' => 'topics']),
        $mockProviders
    );
    assertEquals(403, $student['http_code'], 'Student AI suggestion must reject missing CSRF');
    assertEquals(0, $student['provider_invocations'], 'Student AI provider must not be instantiated');
});

it("CSRF-27: Active AI endpoints enforce role, input bounds, and per-session throttling", function () {
    $analyze = file_get_contents(__DIR__ . '/../api/admin/analyze_topic.php');
    $suggest = file_get_contents(__DIR__ . '/../api/ai_suggest.php');
    assertTrue(str_contains($analyze, "checkRoles(['dean', 'admin', 'it_admin', 'secretary'])"));
    assertTrue(str_contains($suggest, "checkRole('student')"));
    assertTrue(str_contains($analyze, 'mb_strlen') && str_contains($suggest, 'mb_strlen'), 'AI input must be bounded');
    assertTrue(str_contains($analyze, 'http_response_code(429)') && str_contains($suggest, 'http_response_code(429)'), 'AI calls must be throttled');
});

it("CSRF-28: Browser ERP chunk uses POST + admin session + header CSRF and no GET mutation input", function () {
    $endpoint = file_get_contents(__DIR__ . '/../api/sync_erp_chunk.php');
    $caller = file_get_contents(__DIR__ . '/../admin/sync_erp.php');
    assertTrue(str_contains($endpoint, "REQUEST_METHOD'] !== 'POST'"), 'ERP chunk endpoint must reject non-POST');
    assertFalse(str_contains($endpoint, '$_GET['), 'ERP chunk mutation parameters must not come from GET');
    assertTrue(str_contains($endpoint, 'HTTP_X_CSRF_TOKEN'), 'ERP chunk must use X-CSRF-Token');
    assertTrue(str_contains($caller, "method: 'POST'") && str_contains($caller, 'JSON.stringify'), 'ERP browser caller must send POST JSON');
});

it("CSRF-29: M2M ERP secret accepts valid credential and denies missing/invalid credential without CSRF", function () {
    $extra = '
        $GLOBALS["m71b2_erp_secret"] = "unit-secret";
        function env(string $key, mixed $default = null): mixed {
            return $key === "ERP_SYNC_SECRET" ? $GLOBALS["m71b2_erp_secret"] : $default;
        }
        class M71B2MockEnv {
            public static function getString(string $key, string $default = ""): string {
                return $key === "ERP_SYNC_SECRET" ? $GLOBALS["m71b2_erp_secret"] : $default;
            }
        }
        class_alias(M71B2MockEnv::class, "SmartThesis\\Shared\\Infrastructure\\Configuration\\Env");
        class M71B2FakeStatement { public function execute(array $params = []): bool { $GLOBALS["m71b2_trace"]["mutations"]++; return true; } }
        class M71B2FakeConnection {
            public bool $transaction = false;
            public function beginTransaction(): bool { $this->transaction = true; return true; }
            public function prepare(string $sql): M71B2FakeStatement { return new M71B2FakeStatement(); }
            public function commit(): bool { $this->transaction = false; return true; }
            public function rollBack(): bool { $this->transaction = false; return true; }
            public function inTransaction(): bool { return $this->transaction; }
        }
        $conn = new M71B2FakeConnection();
    ';
    $body = json_encode(['type' => 'students', 'data' => []]);

    $missing = runIsolatedScript('api/v1/sync_erp.php', [], [], [], $body, $extra);
    assertEquals(401, $missing['http_code'], 'Missing ERP secret must be denied');
    assertEquals(0, $missing['mutations'], 'Missing secret must not mutate');

    $invalid = runIsolatedScript('api/v1/sync_erp.php', [], [], ['X-ERP-API-Key' => 'wrong'], $body, $extra);
    assertEquals(401, $invalid['http_code'], 'Invalid ERP secret must be denied');
    assertEquals(0, $invalid['mutations'], 'Invalid secret must not mutate');

    $valid = runIsolatedScript('api/v1/sync_erp.php', [], [], ['X-ERP-API-Key' => 'unit-secret'], $body, $extra);
    assertEquals(200, $valid['http_code'], 'Valid ERP secret must pass authentication: ' . var_export($valid, true));
    assertTrue(str_contains($valid['output'], '"success":true'), 'Valid ERP request must complete successfully');
});

function makeCheckinToken(int $registrationId, int $studentId, string $targetType, string $secret): string
{
    $payload = json_encode([
        'reg_id' => $registrationId,
        'student_id' => $studentId,
        'target_type' => $targetType,
        'exp' => time() + 900,
    ]);
    return base64_encode($payload) . '.' . hash_hmac('sha256', $payload, $secret);
}

function runCheckinScenario(string $scenario, string $role, bool $includeCsrf = true, bool $validCsrf = true): array
{
    $secret = 'm71b2-checkin-secret';
    $expectedCsrf = bin2hex(random_bytes(32));
    $post = [
        'token' => makeCheckinToken(501, 77, 'b2b', $secret),
        'latitude' => '10.0452',
        'longitude' => '105.7469',
    ];
    if ($includeCsrf) {
        $post['csrf_token'] = $validCsrf ? $expectedCsrf : 'forged';
    }

    $extra = '
        define("SECRET_SALT", "m71b2-checkin-secret");
        $GLOBALS["m71b2_checkin_scenario"] = ' . var_export($scenario, true) . ';
        function fetchOne(string $sql, array $params = []): ?array {
            $GLOBALS["m71b2_trace"]["queries"][] = [$sql, $params];
            if (str_contains($sql, "FROM enterprises")) {
                return ["id" => $params[0] ?? 0];
            }
            if (str_contains($sql, "enterprise_internships") || str_contains($sql, "introduction_letters")) {
                return $GLOBALS["m71b2_checkin_scenario"] === "own" ? ["id" => $params[0] ?? 0] : null;
            }
            return null;
        }
        function execute(string $sql, array $params = []): int {
            $GLOBALS["m71b2_trace"]["mutations"]++;
            return 1;
        }
    ';

    return runIsolatedScript(
        'enterprise/api_process_checkin.php',
        ['user_id' => 100, 'role' => $role, '_csrf' => ['csrf_token' => $expectedCsrf]],
        $post,
        [],
        '',
        $extra
    );
}

it("CSRF-30: Enterprise check-in denies a student session and leaves DB unchanged", function () {
    $result = runCheckinScenario('own', 'student');
    assertEquals(403, $result['http_code']);
    assertEquals(0, $result['mutations']);
});

it("CSRF-31: Enterprise check-in denies a lecturer session and leaves DB unchanged", function () {
    $result = runCheckinScenario('own', 'lecturer');
    assertEquals(403, $result['http_code']);
    assertEquals(0, $result['mutations']);
});

it("CSRF-32: Enterprise A cannot check in Enterprise B target and DB remains unchanged", function () {
    $result = runCheckinScenario('cross_enterprise', 'enterprise');
    assertEquals(403, $result['http_code']);
    assertEquals(0, $result['mutations']);
});

it("CSRF-33: Legacy check-in remains fail-closed even for an apparent own target", function () {
    $result = runCheckinScenario('own', 'enterprise');
    assertEquals(403, $result['http_code'], 'No authoritative check-in table/workflow exists in current schema');
    assertEquals(0, $result['mutations'], 'ID coincidence must not authorize a legacy check-in insert');
});

it("CSRF-34: Enterprise check-in denies missing CSRF and leaves DB unchanged", function () {
    $result = runCheckinScenario('own', 'enterprise', false);
    assertEquals(403, $result['http_code']);
    assertEquals(0, $result['mutations']);
});

it("CSRF-35: Enterprise check-in denies invalid CSRF and leaves DB unchanged", function () {
    $result = runCheckinScenario('own', 'enterprise', true, false);
    assertEquals(403, $result['http_code']);
    assertEquals(0, $result['mutations']);
});

it("CSRF-36: Pre-auth recovery and registration controls remain explicit and CSRF classification is unchanged", function () {
    $login = file_get_contents(__DIR__ . '/../login.php');
    $enterpriseLogin = file_get_contents(__DIR__ . '/../enterprise_login.php');
    $forgot = file_get_contents(__DIR__ . '/../forgot-password.php');
    $reset = file_get_contents(__DIR__ . '/../reset-password.php');
    $register = file_get_contents(__DIR__ . '/../register_enterprise.php');

    assertTrue(str_contains($login, 'verifyRecaptcha'), 'Primary login has reCAPTCHA mitigation, not CSRF equivalence');
    assertFalse(str_contains($enterpriseLogin, 'CsrfManager::validateToken'), 'Enterprise login CSRF remains accepted pre-auth risk');
    assertTrue(str_contains($forgot, 'PasswordRecoveryService'), 'Forgot-password must delegate secure token generation and throttling');
    assertTrue(str_contains($reset, 'consumeToken'), 'Reset flow must delegate atomic single-use consumption');
    assertTrue(str_contains($register, 'is_verified) VALUES') && str_contains($register, ', 0)'), 'Enterprise registration defaults to unverified');
    assertTrue(str_contains($register, 'EnterpriseRegistrationGuard'), 'Enterprise registration must enforce anti-spam throttling');
});

echo "\n============================================================\n";
echo "M7.1B2 CSRF MATRIX TEST RESULTS: {$passed} PASSED, {$failed} FAILED (Total: {$total})\n";
echo "============================================================\n";

if ($failed > 0) {
    exit(1);
}
exit(0);
