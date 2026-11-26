<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/services/NotificationService.php';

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
    if ($expected !== $actual) {
        throw new RuntimeException($message . " (Expected: " . var_export($expected, true) . ", Actual: " . var_export($actual, true) . ")");
    }
}

function assertContainsStr(string $needle, string $haystack, string $message): void {
    if (!str_contains($haystack, $needle)) {
        throw new RuntimeException($message . " (Needle: $needle)");
    }
}

function assertNotContainsStr(string $needle, string $haystack, string $message): void {
    if (str_contains($haystack, $needle)) {
        throw new RuntimeException($message . " (Unexpectedly found: $needle)");
    }
}

$csrfTokens = [];

function makeSessionCookie(int $userId, string $role, string $username, string $fullName): string {
    global $csrfTokens;
    $sid = bin2hex(random_bytes(16));
    $csrf = bin2hex(random_bytes(32));
    $sessData = 'user_id|i:' . $userId . ';role|s:' . strlen($role) . ':"' . $role . '";username|s:' . strlen($username) . ':"' . $username . '";full_name|s:' . strlen($fullName) . ':"' . $fullName . '";account_status_checked|i:' . time() . ';csrf_token|s:64:"' . $csrf . '";_csrf|a:1:{s:10:"csrf_token";s:64:"' . $csrf . '";}';
    file_put_contents('/tmp/sess_' . $sid, $sessData);
    @chown('/tmp/sess_' . $sid, 'www-data');
    $csrfTokens[$sid] = $csrf;
    return $sid;
}

function curlReq(string $path, ?string $sid, ?array $postData = null): array {
    $ch = curl_init('http://127.0.0.1' . $path);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    if ($sid !== null) {
        curl_setopt($ch, CURLOPT_COOKIE, 'PHPSESSID=' . $sid);
    }
    if ($postData !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
    }
    $res = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $headers = substr($res, 0, $headerSize);
    $body = substr($res, $headerSize);
    curl_close($ch);
    return ['code' => $httpCode, 'headers' => $headers, 'body' => $body];
}

// Setup Test Actors
$deptIT = 'Khoa Công nghệ thông tin';
$deptOther = 'Khoa Kinh tế & Quản trị';

// Student 1 (IT dept, will toggle opt-in)
$s1User = 'test_opt_s1_' . bin2hex(random_bytes(4));
execute("
    INSERT INTO users (username, password, full_name, email, role, department, gpa, thesis_eligible, is_active, is_deleted, account_status)
    VALUES (?, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sinh Viên IT OptIn', ?, 'student', ?, 3.65, 1, 1, 0, 'active')
", [$s1User, $s1User . '@test.com', $deptIT]);
$s1Id = (int)fetchOne("SELECT id FROM users WHERE username = ?", [$s1User])['id'];

// Student 2 (Other dept, opted in)
$s2User = 'test_opt_s2_' . bin2hex(random_bytes(4));
execute("
    INSERT INTO users (username, password, full_name, email, role, department, gpa, thesis_eligible, is_active, is_deleted, account_status)
    VALUES (?, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sinh Viên Kinh Tế OptIn', ?, 'student', ?, 3.80, 1, 1, 0, 'active')
", [$s2User, $s2User . '@test.com', $deptOther]);
$s2Id = (int)fetchOne("SELECT id FROM users WHERE username = ?", [$s2User])['id'];
execute("INSERT INTO system_settings (setting_key, setting_value) VALUES (?, '1') ON DUPLICATE KEY UPDATE setting_value = '1'", ['optin_candidate_' . $s2Id]);

// Lecturer (IT dept)
$lecUser = 'test_lec_' . bin2hex(random_bytes(4));
execute("
    INSERT INTO users (username, password, full_name, email, role, department, academic_rank, is_active, is_deleted, account_status)
    VALUES (?, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'TS. Giảng Viên IT', ?, 'lecturer', ?, 'TS.', 1, 0, 'active')
", [$lecUser, $lecUser . '@test.com', $deptIT]);
$lecId = (int)fetchOne("SELECT id FROM users WHERE username = ?", [$lecUser])['id'];

$s1Sid = makeSessionCookie($s1Id, 'student', $s1User, 'Sinh Viên IT OptIn');
$lecSid = makeSessionCookie($lecId, 'lecturer', $lecUser, 'TS. Giảng Viên IT');

try {
    it('Student profile renders Candidate Discovery Privacy card', function() use ($s1Sid) {
        $res = curlReq('/student/profile.php', $s1Sid);
        assertEq(200, $res['code'], 'Profile should return 200');
        assertContainsStr('Quyền riêng tư & Tìm kiếm Ứng viên', $res['body'], 'Must render privacy card title');
        assertContainsStr('Cho phép Giảng viên trong Khoa tra cứu hồ sơ', $res['body'], 'Must render opt-in choice');
        assertContainsStr('update_candidate_visibility', $res['body'], 'Must have form action field');
    });

    it('Student toggles opt-in to ON (value=1)', function() use ($s1Sid, $s1Id, $csrfTokens) {
        $csrf = $csrfTokens[$s1Sid];

        $res = curlReq('/student/profile.php', $s1Sid, [
            'update_candidate_visibility' => '1',
            'allow_candidate_discovery' => '1',
            'csrf_token' => $csrf
        ]);
        assertEq(302, $res['code'], 'POST should redirect after PRG');

        $val = fetchOne("SELECT setting_value FROM system_settings WHERE setting_key = ?", ['optin_candidate_' . $s1Id])['setting_value'] ?? null;
        assertEq('1', $val, 'system_settings must have optin_candidate = 1');
    });

    it('Lecturer recommendations shows opted-in student from same department', function() use ($lecSid, $s1User) {
        $res = curlReq('/lecturer/recommendations.php', $lecSid);
        assertEq(200, $res['code'], 'Lecturer recommendations should return HTTP 200');
        assertContainsStr('Sinh Viên IT OptIn', $res['body'], 'Opted-in student from same department must appear');
        assertContainsStr('Đã Opt-in', $res['body'], 'Must display Opt-in badge');
    });

    it('Lecturer recommendations excludes opted-in student from OTHER department', function() use ($lecSid, $s2User) {
        $res = curlReq('/lecturer/recommendations.php', $lecSid);
        assertNotContainsStr('Sinh Viên Kinh Tế OptIn', $res['body'], 'Student from different department must NOT appear');
    });

    it('Student toggles opt-in to OFF (value=0)', function() use ($s1Sid, $s1Id, $csrfTokens) {
        $csrf = $csrfTokens[$s1Sid];

        $res = curlReq('/student/profile.php', $s1Sid, [
            'update_candidate_visibility' => '1',
            'allow_candidate_discovery' => '0',
            'csrf_token' => $csrf
        ]);
        assertEq(302, $res['code'], 'POST should redirect after PRG');

        $val = fetchOne("SELECT setting_value FROM system_settings WHERE setting_key = ?", ['optin_candidate_' . $s1Id])['setting_value'] ?? null;
        assertEq('0', $val, 'system_settings must have optin_candidate = 0');
    });

    it('Lecturer recommendations hides student after opting out', function() use ($lecSid) {
        $res = curlReq('/lecturer/recommendations.php', $lecSid);
        assertEq(200, $res['code'], 'Lecturer recommendations should return HTTP 200');
        assertNotContainsStr('Sinh Viên IT OptIn', $res['body'], 'Opted-out student must NOT appear in recommendations');
    });

    it('Lecturer invite fails when CSRF is invalid', function() use ($lecSid, $s1Id) {
        $res = curlReq('/lecturer/recommendations.php', $lecSid, [
            'invite_student' => $s1Id,
            'csrf_token' => 'invalid_csrf_token'
        ]);
        assertEq(403, $res['code'], 'Invalid CSRF must return 403');
        assertContainsStr('CSRF_REQUIRED', $res['body'], 'Must indicate CSRF error');
    });

} finally {
    // Cleanup fixtures
    execute("DELETE FROM system_settings WHERE setting_key IN (?, ?)", ['optin_candidate_' . $s1Id, 'optin_candidate_' . $s2Id]);
    execute("DELETE FROM users WHERE id IN (?, ?, ?)", [$s1Id, $s2Id, $lecId]);
    @unlink('/tmp/sess_' . $s1Sid);
    @unlink('/tmp/sess_' . $lecSid);
}

echo "\n============================================================\n";
echo "CANDIDATE DISCOVERY OPT-IN & DEPARTMENT SCOPE TEST RESULTS: $passed PASSED, $failed FAILED\n";
echo "============================================================\n";
exit($failed === 0 ? 0 : 1);
