<?php
declare(strict_types=1);

require_once dirname(__DIR__).'/vendor/autoload.php';
require_once dirname(__DIR__).'/config/db.php';

$passed = 0;
$failed = 0;
$total = 0;

function it(string $name, callable $test): void {
    global $passed, $failed, $total;
    $total++;
    try {
        $test();
        echo "[PASS] $name\n";
        $passed++;
    } catch (Throwable $e) {
        echo "[FAIL] $name: {$e->getMessage()}\n";
        $failed++;
    }
}

function assertEq($expected, $actual, string $message): void {
    if ($expected !== $actual) throw new RuntimeException($message . " (Expected: $expected, Actual: $actual)");
}

function assertContains(string $needle, string $haystack, string $message): void {
    if (!str_contains($haystack, $needle)) throw new RuntimeException($message);
}

function fetchUrl(string $url, ?string $cookieFile = null): array {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    if ($cookieFile !== null) {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    }
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['code' => $httpCode, 'body' => $response];
}

function login(string $username, string $password, string $cookieFile): int {
    $ch = curl_init('http://localhost/login.php');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        'username' => $username,
        'password' => $password,
        'login' => '1',
    ]));
    curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return $httpCode;
}

// 1. Setup Fixture Student
$username = 'ui01_test_' . bin2hex(random_bytes(5));
$password = bin2hex(random_bytes(18));
execute(
    "INSERT INTO users (username, password, full_name, email, role, is_active, is_deleted, account_status) 
     VALUES (?, ?, ?, ?, ?, 1, 0, 'active')",
    [$username, password_hash($password, PASSWORD_DEFAULT), 'UI01 Student', $username . '@example.test', 'student']
);

$student = fetchOne("SELECT id FROM users WHERE username = ?", [$username]);
$studentId = $student['id'];
$cookieFile = tempnam(sys_get_temp_dir(), 'cookie');

// 2. Login
$loginCode = login($username, $password, $cookieFile);
if ($loginCode !== 302) {
    echo "[FAIL] Fixture login failed. Expected 302, got $loginCode\n";
    exit(1);
}

it('Student profile route requires authentication', function() {
    $res = fetchUrl('http://localhost/student/profile.php');
    assertEq(302, $res['code'], 'Should redirect without auth');
});

it('Student own profile renders 200', function() use ($cookieFile, $username) {
    $res = fetchUrl('http://localhost/student/profile.php', $cookieFile);
    assertEq(200, $res['code'], 'Own profile should render HTTP 200');
    if (!str_contains($res['body'], $username)) {
        file_put_contents('/tmp/test_body.html', $res['body']);
        throw new RuntimeException("Should contain student username");
    }
    assertContains('<html', $res['body'], 'Should be a valid HTML page');
});

it('Other profile access denied via IDOR', function() use ($cookieFile, $username) {
    $res = fetchUrl('http://localhost/student/profile.php?id=999999', $cookieFile);
    assertContains($username, $res['body'], 'Should ignore ID parameter and still show own profile');
    assertEq(200, $res['code'], 'Should just return their own profile (or 403 if strictly denying parameterized ID)');
});

// Cleanup
@unlink($cookieFile);

echo "\nUI01 TARGETED: $passed/$total PASS, $failed FAIL\n";
exit($failed === 0 ? 0 : 1);
