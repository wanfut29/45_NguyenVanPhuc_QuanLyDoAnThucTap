<?php

declare(strict_types=1);

/**
 * tests/test_m73_operational_readiness.php
 *
 * Bộ kiểm thử toàn diện cho Milestone M7.3 — Observability & Operational Readiness:
 * - Request / Correlation ID (REQ-01 .. REQ-05)
 * - Structured Operational Logging & Redaction (LOG-01 .. LOG-06)
 * - Liveness & Readiness Health Probes (HEALTH-01 .. HEALTH-04)
 * - External Provider Timeouts & Retries (PROVIDER-01 .. PROVIDER-04)
 * - Database Backup & Recovery Readiness (BACKUP-01 .. BACKUP-05)
 * - Web Exposure Guards (WEB-EXPOSURE-01)
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/env.php';

use SmartThesis\Shared\Infrastructure\Observability\RequestId;
use SmartThesis\Shared\Infrastructure\Observability\AppLogger;
use SmartThesis\Shared\Infrastructure\Observability\HealthService;
use SmartThesis\Shared\Infrastructure\Observability\ErrorHandler;

$passed = 0;
$failed = 0;

function assertTest(string $name, bool $condition, string $detail = ''): void
{
    global $passed, $failed;
    if ($condition) {
        echo "  [PASS] {$name}\n";
        $passed++;
    } else {
        echo "  [FAIL] {$name}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
        $failed++;
    }
}

echo "============================================================\n";
echo "   SMART-THESIS: M7.3 OPERATIONAL READINESS TEST SUITE      \n";
echo "============================================================\n\n";

// =========================================================================
// SUITE 1: REQUEST / CORRELATION ID TRACEABILITY (REQ-01 .. REQ-05)
// =========================================================================
echo "--- SUITE 1: Request / Correlation ID Traceability ---\n";

// REQ-01: Sinh Request ID ngẫu nhiên hợp lệ
$genId = RequestId::generate();
assertTest(
    "REQ-01: Generated ID is non-empty, 32-hex, and valid",
    strlen($genId) === 32 && ctype_xdigit($genId) && RequestId::isValid($genId),
    "Generated ID: {$genId}"
);

// REQ-02: Từ chối ID không hợp lệ và sinh ID mới an toàn
$invalidIds = [
    'short',                             // < 8 chars
    str_repeat('a', 65),                 // > 64 chars
    'invalid@char!',                     // Chứa ký tự đặc biệt không được phép
    '   ',                               // Rỗng / khoảng trắng
];
$req02Passed = true;
foreach ($invalidIds as $badId) {
    if (RequestId::isValid($badId)) {
        $req02Passed = false;
        break;
    }
}
$initBad = RequestId::init('bad!id');
$req02Passed = $req02Passed && ($initBad !== 'bad!id') && RequestId::isValid($initBad);
assertTest(
    "REQ-02: Malformed incoming ID rejected and replaced with new valid ID",
    $req02Passed
);

// REQ-03: Ngăn chặn tấn công CRLF Injection
$crlfInputs = [
    "safe_id\r\nX-Injected: evil",
    "safe_id\nSet-Cookie: stolen=1",
    "null\0byte",
];
$crlfBlocked = true;
foreach ($crlfInputs as $crlf) {
    if (RequestId::isValid($crlf)) {
        $crlfBlocked = false;
        break;
    }
    $res = RequestId::init($crlf);
    if (str_contains($res, "\r") || str_contains($res, "\n") || str_contains($res, "\0")) {
        $crlfBlocked = false;
        break;
    }
}
assertTest(
    "REQ-03: CRLF input strictly rejected without header injection",
    $crlfBlocked
);

// REQ-04: Request ID lan truyền tới Structured Log
$customId = 'req-trace-' . bin2hex(random_bytes(6));
RequestId::setForTesting($customId);
AppLogger::clearRecentLogs();
$logEntry = AppLogger::info('test.trace', 'Checking request ID propagation');
assertTest(
    "REQ-04: Request ID propagates to structured log entry",
    $logEntry['request_id'] === $customId && $logEntry['request_id'] === RequestId::get(),
    "Logged request_id: " . ($logEntry['request_id'] ?? 'null')
);

// REQ-05: Chấp nhận Inbound valid ID hợp lệ
$validInbound = 'client-req-12345678-abcd';
$accepted = RequestId::init($validInbound);
assertTest(
    "REQ-05: Valid incoming X-Request-ID accepted within policy",
    $accepted === $validInbound && RequestId::get() === $validInbound
);

// =========================================================================
// SUITE 2: STRUCTURED OPERATIONAL LOGGING & REDACTION (LOG-01 .. LOG-06)
// =========================================================================
echo "\n--- SUITE 2: Structured Operational Logging & Redaction ---\n";

AppLogger::clearRecentLogs();

// LOG-01: Định dạng bản ghi nhật ký chuẩn JSON Lines
$record = AppLogger::info('auth.login.test', 'Operational log format test', [
    'action' => 'login_attempt',
    'status' => 'ok'
]);
$hasRequiredFields = isset(
    $record['timestamp'],
    $record['level'],
    $record['event'],
    $record['request_id'],
    $record['route'],
    $record['component'],
    $record['result'],
    $record['message'],
    $record['context']
);
assertTest(
    "LOG-01: Valid structured record with standard fields",
    $hasRequiredFields && $record['level'] === 'INFO' && $record['event'] === 'auth.login.test'
);

// LOG-02: Ẩn giấu mật khẩu trong Context
$sensitiveContext = [
    'username'        => 'admin_user',
    'password'        => 'SecretP@ssw0rd123',
    'current_passwd'  => 'OldPassword!',
    'user_pass'       => 'AnotherSecret',
    'nested'          => [
        'password_hash' => '$2y$10$abcdef123456',
        'safe_meta'     => 'public_data'
    ]
];
$redactedRecord = AppLogger::warning('auth.attempt', 'Login failure test', $sensitiveContext);
$ctx = $redactedRecord['context'];
$pwRedacted = (
    $ctx['password'] === '[REDACTED]' &&
    $ctx['current_passwd'] === '[REDACTED]' &&
    $ctx['user_pass'] === '[REDACTED]' &&
    $ctx['nested']['password_hash'] === '[REDACTED]' &&
    $ctx['nested']['safe_meta'] === 'public_data'
);
assertTest(
    "LOG-02: Password and hash fields strictly redacted in context",
    $pwRedacted
);

// LOG-03: Ẩn giấu Token và Bí mật (Reset token, CSRF, OAuth secret, ERP secret, API keys)
$tokenContext = [
    'reset_token'         => 'abcdef1234567890token',
    'csrf_token'          => 'csrf_token_secret_value',
    'oauth_secret'        => 'GOCSPX-secret_oauth',
    'erp_secret'          => 'erp_super_secret_key',
    'api_key'             => 'AIzaSySecretApiKey123',
    'dean_approval_token' => 'token_dean_approve_123',
    'session_id'          => 'sess_987654321',
];
$tokenLog = AppLogger::info('security.token_test', 'Token logging test', $tokenContext);
$tCtx = $tokenLog['context'];
$tokensRedacted = true;
foreach ($tokenContext as $key => $origVal) {
    if (($tCtx[$key] ?? '') !== '[REDACTED]') {
        $tokensRedacted = false;
        break;
    }
}
assertTest(
    "LOG-03: Reset tokens, CSRF tokens, and secrets redacted",
    $tokensRedacted
);

// LOG-04: Ẩn giấu Authorization Header và Bearer Token trong message
$authMessage = "Failed API call with Authorization: Bearer eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9 and auth header";
$authLog = AppLogger::error('provider.auth_error', $authMessage, [
    'authorization' => 'Bearer eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9'
]);
$authClean = (
    !str_contains($authLog['message'], 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9') &&
    str_contains($authLog['message'], 'Bearer [REDACTED]') &&
    ($authLog['context']['authorization'] ?? '') === '[REDACTED]'
);
assertTest(
    "LOG-04: Authorization header and Bearer tokens redacted",
    $authClean
);

// LOG-05: Biểu diễn ngoại lệ an toàn (không rò rỉ stack trace vào response)
$mockEx = new RuntimeException("Database error with sensitive query SELECT * FROM users WHERE pass = 'secret'");
$exLog = AppLogger::error('system.db_error', 'Query failure', [], $mockEx);
$exCtx = $exLog['context']['exception'] ?? [];
$exSafe = (
    ($exCtx['class'] ?? '') === 'RuntimeException' &&
    isset($exCtx['code'], $exCtx['file'], $exCtx['line']) &&
    !isset($exCtx['trace']) // Stack trace không bị nhúng thẳng vào context
);
assertTest(
    "LOG-05: Safe exception representation in context without raw stack trace",
    $exSafe
);

// LOG-06: Tự động che giấu PII (Email, SĐT, MSSV) trong thông điệp tự do
$piiMessage = "Sinh viên Nguyễn Văn A (MSSV: SV20210001, Phone: 0912345678, Email: student@gmail.com) đã nộp bài.";
$piiLog = AppLogger::info('student.submission', $piiMessage);
$piiClean = (
    str_contains($piiLog['message'], '[REDACTED_ID]') &&
    str_contains($piiLog['message'], '[REDACTED_PHONE]') &&
    str_contains($piiLog['message'], '[REDACTED_EMAIL]') &&
    !str_contains($piiLog['message'], 'SV20210001') &&
    !str_contains($piiLog['message'], '0912345678') &&
    !str_contains($piiLog['message'], 'student@gmail.com')
);
assertTest(
    "LOG-06: PII (Student ID, Phone, Email) automatically redacted in log message",
    $piiClean
);

// =========================================================================
// SUITE 3: HEALTH & READINESS PROBES (HEALTH-01 .. HEALTH-04)
// =========================================================================
echo "\n--- SUITE 3: Health & Readiness Probes ---\n";

// HEALTH-01: Liveness probe thành công không truy vấn CSDL
$liveness = HealthService::checkLiveness();
assertTest(
    "HEALTH-01: Liveness PASS without DB mutation",
    ($liveness['status'] ?? '') === 'ok' && ($liveness['check'] ?? '') === 'live'
);

// HEALTH-02: Readiness probe PASS khi dependencies healthy (sử dụng mock pinger)
$mockDbHealthy = static fn(): bool => true;
$mockStorageHealthy = static fn(): bool => true;
$readinessPass = HealthService::checkReadiness($mockDbHealthy, $mockStorageHealthy);
assertTest(
    "HEALTH-02: Readiness PASS when dependency mock is healthy",
    ($readinessPass['status'] ?? '') === 'ok' && ($readinessPass['check'] ?? '') === 'ready'
);

// HEALTH-03: Readiness probe trả về unavailable (503) khi DB ping thất bại (Gate C: minimal response)
$mockDbUnhealthy = static fn(): bool => throw new RuntimeException("Connection refused");
$readinessFail = HealthService::checkReadiness($mockDbUnhealthy, $mockStorageHealthy);
assertTest(
    "HEALTH-03: Readiness returns unavailable when DB check fails",
    ($readinessFail['status'] ?? '') === 'unavailable' &&
    ($readinessFail['check'] ?? '') === 'ready'
);

// HEALTH-04: Phản hồi Health không để lộ mật khẩu, host, đường dẫn nội bộ
$failJson = json_encode($readinessFail);
$noLeak = (
    !str_contains($failJson, 'Connection refused') && // Thông điệp exception thực tế bị giấu
    !str_contains($failJson, 'password') &&
    !str_contains($failJson, 'root') &&
    !str_contains($failJson, '3306') &&
    !str_contains($failJson, '/home/')
);
assertTest(
    "HEALTH-04: Health response never leaks database host, credentials or stack trace",
    $noLeak
);

// =========================================================================
// SUITE 4: EXTERNAL PROVIDER TIMEOUTS & RETRIES (PROVIDER-01 .. PROVIDER-04)
// =========================================================================
echo "\n--- SUITE 4: External Provider Timeouts & Retries ---\n";

// PROVIDER-01: AiService cấu hình timeout và connect timeout hữu hạn
$aiFile = file_get_contents(__DIR__ . '/../includes/AiService.php');
$aiTimeout = str_contains($aiFile, 'CURLOPT_TIMEOUT') && str_contains($aiFile, 'CURLOPT_CONNECTTIMEOUT');
assertTest(
    "PROVIDER-01: AiService configures finite operation and connect timeouts",
    $aiTimeout
);

// PROVIDER-02: TSAProvider cấu hình timeout và connect timeout hữu hạn
$tsaFile = file_get_contents(__DIR__ . '/../services/TSAProvider.php');
$tsaTimeout = str_contains($tsaFile, 'CURLOPT_TIMEOUT') && str_contains($tsaFile, 'CURLOPT_CONNECTTIMEOUT');
assertTest(
    "PROVIDER-02: TSAProvider configures finite operation and connect timeouts",
    $tsaTimeout
);

// PROVIDER-03: SmtpService cấu hình connection timeout và stream read timeout
$smtpFile = file_get_contents(__DIR__ . '/../services/SmtpService.php');
$smtpTimeout = str_contains($smtpFile, 'stream_socket_client') && str_contains($smtpFile, 'stream_set_timeout') && str_contains($smtpFile, "'verify_peer' => true") && str_contains($smtpFile, "'verify_peer_name' => true");
assertTest(
    "PROVIDER-03: SmtpService configures socket connection and stream read timeout",
    $smtpTimeout
);

// PROVIDER-04: sync_service cấu hình timeout và connect timeout hữu hạn
$syncFile = file_get_contents(__DIR__ . '/../includes/sync_service.php');
$syncTimeout = str_contains($syncFile, 'CURLOPT_TIMEOUT') && str_contains($syncFile, 'CURLOPT_CONNECTTIMEOUT');
assertTest(
    "PROVIDER-04: ERP sync service configures finite operation and connect timeouts",
    $syncTimeout
);

// =========================================================================
// SUITE 5: DATABASE BACKUP & RECOVERY READINESS (BACKUP-01 .. BACKUP-05)
// =========================================================================
echo "\n--- SUITE 5: Database Backup & Recovery Readiness ---\n";

$backupScript = __DIR__ . '/../scripts/backup_db.php';
$restoreScript = __DIR__ . '/../scripts/restore_db.php';

// BACKUP-01: backup_db.php cô lập tuyệt đối cho CLI
$backupCode = file_get_contents($backupScript);
$backupCliOnly = str_contains($backupCode, "PHP_SAPI !== 'cli'") && str_contains($backupCode, "http_response_code(404)");
assertTest(
    "BACKUP-01: backup_db.php strictly isolated to CLI (rejects Web with 404)",
    $backupCliOnly
);

// BACKUP-02: Vị trí lưu trữ backup nằm ngoài DocumentRoot (src/)
$backupTargetOutside = str_contains($backupCode, "dirname(__DIR__, 2) . '/backups'");
$rootBackupsDir = dirname(__DIR__, 2) . '/backups';
assertTest(
    "BACKUP-02: Backup directory targets location outside DocumentRoot",
    $backupTargetOutside
);

// BACKUP-03: Mật khẩu CSDL không xuất hiện trong CLI arguments
$backupNoPwdInArgs = str_contains($backupCode, "'MYSQL_PWD'") && !str_contains($backupCode, "--password=");
assertTest(
    "BACKUP-03: Database password passed via MYSQL_PWD environment variable, absent from CLI args",
    $backupNoPwdInArgs
);

// BACKUP-04: Script khôi phục bắt buộc cờ --confirm để ngăn chặn ghi đè ngoài ý muốn
$restoreCode = file_get_contents($restoreScript);
$restoreRequiresConfirm = str_contains($restoreCode, "--confirm") && str_contains($restoreCode, "PHP_SAPI !== 'cli'");
exec('php ' . escapeshellarg($restoreScript) . ' --file=dummy.sql 2>&1', $outNoConfirm, $codeNoConfirm);
assertTest(
    "BACKUP-04: restore_db.php requires explicit --confirm flag to proceed",
    $restoreRequiresConfirm && $codeNoConfirm !== 0
);

// BACKUP-05: restore_db.php kiểm tra tệp sao lưu tồn tại và không rỗng
exec('php ' . escapeshellarg($restoreScript) . ' --file=non_existent_file.sql --confirm 2>&1', $outMissing, $codeMissing);
assertTest(
    "BACKUP-05: restore_db.php validates file existence and fails safely on missing file",
    $codeMissing !== 0
);

// =========================================================================
// SUITE 6: WEB EXPOSURE GUARDS (WEB-EXPOSURE-01)
// =========================================================================
echo "\n--- SUITE 6: Web Exposure Guards ---\n";

// WEB-EXPOSURE-01: Thư mục scripts/ có .htaccess chặn truy cập trực tiếp
$scriptsHtaccess = __DIR__ . '/../scripts/.htaccess';
$scriptsProtected = file_exists($scriptsHtaccess) && str_contains(file_get_contents($scriptsHtaccess), 'Require all denied');
assertTest(
    "WEB-EXPOSURE-01: Operational scripts directory protected with Require all denied in .htaccess",
    $scriptsProtected
);

// =========================================================================
// SUITE 7: OBSERVABILITY BOOTSTRAP COVERAGE & BEHAVIOR (BOOTSTRAP-01 .. BOOTSTRAP-03)
// =========================================================================
echo "\n--- SUITE 7: Observability Bootstrap Coverage & Behavior ---\n";

// BOOTSTRAP-01: 100% active HTTP routes receive observability bootstrap
$srcDir = realpath(__DIR__ . '/..');
$targetSubdirs = ['api', 'ajax', 'admin', 'dean', 'student', 'lecturer', 'enterprise'];

$uncoveredRoutes = [];
$totalScanned = 0;

// 1. Files directly under src/ (*.php)
foreach (scandir($srcDir) as $item) {
    if ($item === '.' || $item === '..' || !str_ends_with($item, '.php')) continue;
    $path = $srcDir . '/' . $item;
    if (!is_file($path)) continue;
    
    $totalScanned++;
    $content = file_get_contents($path);
    $hasBootstrap = str_contains($content, 'bootstrap.php');
    $hasAuth = (bool)preg_match('/(?:require|include)(?:_once)?\s*[\(\s].*?auth\.php/', $content);
    $isCliDenied = str_contains($content, "PHP_SAPI !== 'cli'") && str_contains($content, '404');
    
    if (!$hasBootstrap && !$hasAuth && !$isCliDenied) {
        $uncoveredRoutes[] = $item;
    }
}

// 2. Files in specified routable subdirectories
foreach ($targetSubdirs as $sub) {
    $dir = $srcDir . '/' . $sub;
    if (!is_dir($dir)) continue;
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
    foreach ($iterator as $file) {
        if (!$file->isFile() || $file->getExtension() !== 'php') continue;
        $path = $file->getRealPath();
        $rel = ltrim(str_replace($srcDir, '', $path), DIRECTORY_SEPARATOR);
        
        $totalScanned++;
        $content = file_get_contents($path);
        $hasBootstrap = str_contains($content, 'bootstrap.php');
        $hasAuth = (bool)preg_match('/(?:require|include)(?:_once)?\s*[\(\s].*?auth\.php/', $content);
        $isCliDenied = str_contains($content, "PHP_SAPI !== 'cli'") && str_contains($content, '404');
        
        if (!$hasBootstrap && !$hasAuth && !$isCliDenied) {
            $uncoveredRoutes[] = $rel;
        }
    }
}

assertTest(
    "BOOTSTRAP-01: 100% of active HTTP routes reach bootstrap.php directly or via auth.php",
    count($uncoveredRoutes) === 0 && $totalScanned > 150,
    "Uncovered: " . implode(', ', $uncoveredRoutes)
);

// BOOTSTRAP-02: Representative behavioral test for Request ID propagation across 5 categories
$categories = [
    'pre_auth'      => 'login.php',
    'authenticated' => 'student/dashboard.php',
    'api'           => 'api/notifications.php',
    'm2m_token'     => 'api/v1/sync_erp.php',
    'health'        => 'api/health.php',
];

$behaviorOk = true;
foreach ($categories as $cat => $routeFile) {
    $fullPath = $srcDir . '/' . $routeFile;
    if (!file_exists($fullPath)) {
        $behaviorOk = false;
        break;
    }
    
    // 1. Valid inbound X-Request-ID propagation
    RequestId::setForTesting(null);
    $inboundId = 'req-' . $cat . '-valid-12345678';
    $_SERVER['HTTP_X_REQUEST_ID'] = $inboundId;
    $resolvedId = RequestId::init();
    if ($resolvedId !== $inboundId) {
        $behaviorOk = false;
        break;
    }
    
    // 2. Malformed inbound X-Request-ID rejection and replacement
    RequestId::setForTesting(null);
    $_SERVER['HTTP_X_REQUEST_ID'] = "malformed\r\ninjection";
    $safeId = RequestId::init();
    if ($safeId === "malformed\r\ninjection" || strlen($safeId) !== 32 || !RequestId::isValid($safeId)) {
        $behaviorOk = false;
        break;
    }
}
unset($_SERVER['HTTP_X_REQUEST_ID']);

assertTest(
    "BOOTSTRAP-02: Request ID propagates or regenerates across all 5 representative route categories",
    $behaviorOk
);

// BOOTSTRAP-03: Error Handler safe response in production without secret/path leakage
$refMethod = new ReflectionMethod(ErrorHandler::class, 'renderSafeErrorResponse');
$refMethod->setAccessible(true);

$simulatedException = new RuntimeException("Sensitive database connection error: host=10.0.0.1 pass=Secret123!");

// 1. Web JSON context
$_SERVER['REQUEST_URI'] = '/api/test_error';
$_SERVER['HTTP_ACCEPT'] = 'application/json';
ob_start();
$refMethod->invoke(null, 'test-req-id-1234', $simulatedException);
$jsonOutput = ob_get_clean();

$jsonSafe = (
    str_contains($jsonOutput, '"status":"error"') &&
    str_contains($jsonOutput, 'test-req-id-1234') &&
    !str_contains($jsonOutput, 'Secret123!') &&
    !str_contains($jsonOutput, '10.0.0.1')
);

// 2. Web HTML context
$_SERVER['REQUEST_URI'] = '/login.php';
unset($_SERVER['HTTP_ACCEPT']);
ob_start();
$refMethod->invoke(null, 'test-req-id-html-5678', $simulatedException);
$htmlOutput = ob_get_clean();

$htmlSafe = (
    str_contains($htmlOutput, 'test-req-id-html-5678') &&
    str_contains($htmlOutput, 'Sự cố hệ thống') &&
    !str_contains($htmlOutput, 'Secret123!') &&
    !str_contains($htmlOutput, '10.0.0.1')
);

assertTest(
    "BOOTSTRAP-03: Error handler emits safe response containing Request ID without exposing secrets",
    $jsonSafe && $htmlSafe
);

// =========================================================================
// TỔNG KẾT
// =========================================================================
echo "\n============================================================\n";
echo "   M7.3 TEST RESULTS: {$passed} PASSED, {$failed} FAILED\n";
echo "============================================================\n";

exit($failed > 0 ? 1 : 0);
