<?php
/**
 * tests/test_http_smoke.php — Automated HTTP Smoke Test for Login & Authorization
 *
 * Kiểm thử thông qua các yêu cầu HTTP thực tế gửi tới Web Server (cURL):
 * 1. GET /login.php -> HTTP 200 OK
 * 2. POST /login.php với tài khoản Student (sv01) -> 302 Redirect sang student/dashboard.php
 * 3. GET /student/dashboard.php với Cookie -> HTTP 200 OK
 * 4. POST /login.php với tài khoản Lecturer (gv01) -> 302 Redirect sang lecturer/dashboard.php
 * 5. GET /lecturer/dashboard.php với Cookie -> HTTP 200 OK
 * 6. POST /login.php với tài khoản Admin (admin) -> 302 Redirect sang admin/dashboard.php
 * 7. GET /admin/dashboard.php với Cookie -> HTTP 200 OK
 * 8. POST /login.php với tài khoản Dean (dean01) -> 302 Redirect sang dean/dashboard.php
 * 9. GET /dean/dashboard.php với Cookie -> HTTP 200 OK
 * 10. Chặn truy cập trái quyền (Student truy cập /admin/administration.php) -> HTTP 403 Forbidden
 * 11. Chặn truy cập không xác thực (Truy cập /admin/dashboard.php không có Cookie) -> HTTP 302 Redirect /login.php
 * 12. GET /logout.php với Cookie -> Hủy phiên và redirect về index.php
 */

declare(strict_types=1);

$baseUrl = getenv('APP_URL') ?: 'http://localhost:8080';
// Nếu chạy bên trong container, localhost:8080 hoặc localhost:80
// Thử kết nối http://localhost:80 trước, nếu không được thì http://localhost:8080
$testCh = curl_init("http://127.0.0.1/login.php");
curl_setopt($testCh, CURLOPT_RETURNTRANSFER, true);
curl_setopt($testCh, CURLOPT_TIMEOUT, 2);
$testRes = curl_exec($testCh);
$httpPort = curl_getinfo($testCh, CURLINFO_HTTP_CODE);
curl_close($testCh);

if ($httpPort === 200) {
    $baseUrl = "http://127.0.0.1";
} else {
    $baseUrl = "http://localhost:8080";
}

echo "=========================================================\n";
echo "🌐 [M2] RUNNING HTTP & BROWSER SMOKE TESTS ({$baseUrl})\n";
echo "=========================================================\n\n";

$passed = 0;
$failed = 0;

function assertHttp(string $name, bool $condition, string $detail = ''): void {
    global $passed, $failed;
    if ($condition) {
        echo "  ✅ [PASS] {$name}\n";
        $passed++;
    } else {
        echo "  ❌ [FAIL] {$name} " . ($detail ? "({$detail})" : "") . "\n";
        $failed++;
    }
}

function requestHttp(string $url, string $method = 'GET', array $postData = [], ?string $cookieFile = null): array {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);

    if ($cookieFile !== null) {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    }

    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
    }

    $response = curl_exec($ch);
    $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $headers = substr((string)$response, 0, $headerSize);
    $body = substr((string)$response, $headerSize);
    curl_close($ch);

    return [
        'status'  => $statusCode,
        'headers' => $headers,
        'body'    => $body,
    ];
}

// 1. GET /login.php
$loginPage = requestHttp("{$baseUrl}/login.php");
assertHttp("GET /login.php returns HTTP 200", $loginPage['status'] === 200, "Got HTTP {$loginPage['status']}");

// Owned, random credentials; authentication still traverses the real login route.
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/fixtures/unified_grading_test_fixture.php';
$fixture = new UnifiedGradingTestFixture();
$rolesToTest = [];
$cookieFiles = [];
try {
foreach (['student', 'lecturer', 'admin', 'dean'] as $role) {
    $actor = $fixture->actor($role);
    $rolesToTest[$role] = ['user'=>$actor['username'], 'pass'=>$actor['password'], 'target'=>$role.'/dashboard.php'];
}

foreach ($rolesToTest as $role => $cfg) {
    echo "\n--- Testing Flow: {$role} ({$cfg['user']}) ---\n";
    $cookieFile = tempnam(sys_get_temp_dir(), "cookie_{$role}_");
    if ($cookieFile === false) throw new RuntimeException("COOKIE_FIXTURE_UNAVAILABLE");
    chmod($cookieFile, 0600);
    $cookieFiles[] = $cookieFile;

    // Đăng nhập
    $loginResp = requestHttp("{$baseUrl}/login.php", 'POST', [
        'username' => $cfg['user'],
        'password' => $cfg['pass'],
    ], $cookieFile);

    $isRedirect = in_array($loginResp['status'], [301, 302], true);
    assertHttp("Login {$role} responds with 302 Redirect", $isRedirect, "Got HTTP {$loginResp['status']}");

    $hasTargetLocation = str_contains($loginResp['headers'], $cfg['target']);
    assertHttp("Redirect location contains {$cfg['target']}", $hasTargetLocation, "Headers: " . trim($loginResp['headers']));

    // M6.1R: authenticated HTTP requests must still pass CSRF/resource gates.
    $submissionPosts = match ($role) {
        'student' => [
            'api/submit_outline_ajax.php'=>[],
            'api/ai_integrity_scan.php'=>['id'=>0],
            'student/final-submission.php'=>['submit_final'=>1],
        ],
        'dean' => ['admin/approve_outlines.php'=>['action'=>'approve','reg_id'=>0]],
        'lecturer' => [
            'lecturer/students.php'=>['outline_action'=>'approve','reg_id'=>0],
            'lecturer/registrations.php'=>['action'=>'approve','reg_id'=>0],
            'lecturer/submissions.php'=>['review_report'=>1,'report_id'=>0],
        ],
        default => [],
    };
    foreach ($submissionPosts as $endpoint=>$payload) {
        $denied=requestHttp("{$baseUrl}/{$endpoint}",'POST',$payload,$cookieFile);
        assertHttp("M6.1R missing CSRF rejected: {$endpoint}",$denied['status']===403,"Got HTTP {$denied['status']}");
    }
    if ($role==='student' || $role==='admin') {
        $unknown=requestHttp("{$baseUrl}/includes/proxy_download.php?id=unknown_valid_Drive_123456",'GET',[],$cookieFile);
        assertHttp("M6.1R {$role} unknown file denied",$unknown['status']===403,"Got HTTP {$unknown['status']}");
    }

    // Kiểm tra các trang học vụ liên quan của từng vai trò (Milestone 3 Academic & Milestone 4 Topics Verification)
    if ($role === 'dean') {
        $quotasResp = requestHttp("{$baseUrl}/dean/quotas.php", 'GET', [], $cookieFile);
        assertHttp("Dean accessing /dean/quotas.php returns HTTP 200", $quotasResp['status'] === 200, "Got HTTP {$quotasResp['status']}");
    } elseif ($role === 'admin') {
        $roundsResp = requestHttp("{$baseUrl}/admin/registration_rounds.php", 'GET', [], $cookieFile);
        assertHttp("Admin accessing /admin/registration_rounds.php returns HTTP 200", $roundsResp['status'] === 200, "Got HTTP {$roundsResp['status']}");
        $settingsResp = requestHttp("{$baseUrl}/admin/settings.php", 'GET', [], $cookieFile);
        assertHttp("Admin accessing /admin/settings.php returns HTTP 200", $settingsResp['status'] === 200, "Got HTTP {$settingsResp['status']}");
        $apprTopicsResp = requestHttp("{$baseUrl}/admin/approve_topics.php", 'GET', [], $cookieFile);
        assertHttp("Admin accessing /admin/approve_topics.php (M4 Topics) returns HTTP 200", $apprTopicsResp['status'] === 200, "Got HTTP {$apprTopicsResp['status']}");
    } elseif ($role === 'student') {
        $topicsResp = requestHttp("{$baseUrl}/student/topics.php", 'GET', [], $cookieFile);
        assertHttp("Student accessing /student/topics.php returns HTTP 200", $topicsResp['status'] === 200, "Got HTTP {$topicsResp['status']}");
        $proposeResp = requestHttp("{$baseUrl}/student/propose_topic.php", 'GET', [], $cookieFile);
        assertHttp("Student accessing /student/propose_topic.php (M4 Topics) returns HTTP 200", $proposeResp['status'] === 200, "Got HTTP {$proposeResp['status']}");
        $changeResp = requestHttp("{$baseUrl}/student/change_topic.php", 'GET', [], $cookieFile);
        assertHttp("Student accessing /student/change_topic.php (M4 Topics) returns HTTP 200", $changeResp['status'] === 200, "Got HTTP {$changeResp['status']}");
        $transferResp = requestHttp("{$baseUrl}/student/transfer_topic.php", 'GET', [], $cookieFile);
        assertHttp("Student accessing /student/transfer_topic.php (M4 Topics) returns HTTP 200", $transferResp['status'] === 200, "Got HTTP {$transferResp['status']}");
    } elseif ($role === 'lecturer') {
        $lecTopicsResp = requestHttp("{$baseUrl}/lecturer/topics.php", 'GET', [], $cookieFile);
        assertHttp("Lecturer accessing /lecturer/topics.php returns HTTP 200", $lecTopicsResp['status'] === 200, "Got HTTP {$lecTopicsResp['status']}");
        $addTopicResp = requestHttp("{$baseUrl}/lecturer/add_topic.php", 'GET', [], $cookieFile);
        assertHttp("Lecturer accessing /lecturer/add_topic.php (M4 Topics) returns HTTP 200", $addTopicResp['status'] === 200, "Got HTTP {$addTopicResp['status']}");
        $topicReqResp = requestHttp("{$baseUrl}/lecturer/topic_requests.php", 'GET', [], $cookieFile);
        assertHttp("Lecturer accessing /lecturer/topic_requests.php (M4 Topics) returns HTTP 200", $topicReqResp['status'] === 200, "Got HTTP {$topicReqResp['status']}");
        $transferReqResp = requestHttp("{$baseUrl}/lecturer/topic_transfer_requests.php", 'GET', [], $cookieFile);
        assertHttp("Lecturer accessing /lecturer/topic_transfer_requests.php (M4 Topics) returns HTTP 200", $transferReqResp['status'] === 200, "Got HTTP {$transferReqResp['status']}");
    }

    // Nếu là student hoặc lecturer, thử truy cập trái phép vào trang admin
    if ($role === 'student') {
        $forbiddenResp = requestHttp("{$baseUrl}/admin/administration.php", 'GET', [], $cookieFile);
        assertHttp("Student accessing /admin/administration.php is Forbidden (HTTP 403)", $forbiddenResp['status'] === 403, "Got HTTP {$forbiddenResp['status']}");
    } elseif ($role === 'lecturer') {
        $forbiddenResp = requestHttp("{$baseUrl}/admin/administration.php", 'GET', [], $cookieFile);
        assertHttp("Lecturer accessing /admin/administration.php is Forbidden (HTTP 403)", $forbiddenResp['status'] === 403, "Got HTTP {$forbiddenResp['status']}");
    }

    // Đăng xuất
    $logoutResp = requestHttp("{$baseUrl}/logout.php", 'GET', [], $cookieFile);
    assertHttp("Logout {$role} returns 302 Redirect", in_array($logoutResp['status'], [301, 302], true));

    // Sau khi logout, truy cập dashboard phải bị đẩy về login
    $afterLogoutResp = requestHttp("{$baseUrl}/{$cfg['target']}", 'GET', [], $cookieFile);
    assertHttp("Accessing dashboard after logout redirects to login", in_array($afterLogoutResp['status'], [301, 302], true));

    @unlink($cookieFile);
}

// 7. Truy cập không xác thực (Unauthenticated Access)
echo "\n--- Testing Unauthenticated Access ---\n";
$unauthAdmin = requestHttp("{$baseUrl}/admin/dashboard.php", 'GET');
assertHttp("Unauthenticated access to /admin/dashboard.php redirects (HTTP 302)", in_array($unauthAdmin['status'], [301, 302], true), "Got HTTP {$unauthAdmin['status']}");

$unauthStudent = requestHttp("{$baseUrl}/student/dashboard.php", 'GET');
assertHttp("Unauthenticated access to /student/dashboard.php redirects (HTTP 302)", in_array($unauthStudent['status'], [301, 302], true), "Got HTTP {$unauthStudent['status']}");

$unauthLecturer = requestHttp("{$baseUrl}/lecturer/dashboard.php", 'GET');
assertHttp("Unauthenticated access to /lecturer/dashboard.php redirects (HTTP 302)", in_array($unauthLecturer['status'], [301, 302], true), "Got HTTP {$unauthLecturer['status']}");

} finally {
    foreach ($cookieFiles as $path) if (is_file($path)) unlink($path);
    $fixture->cleanup();
}

echo "\n=========================================================\n";
$total = $passed + $failed;
echo "📊 HTTP SMOKE TEST RESULTS: {$passed}/{$total} Passed (" . round(($passed / $total) * 100) . "%)\n";
if ($failed === 0) {
    echo "🎉 ALL HTTP SMOKE TESTS PASSED!\n";
    echo "=========================================================\n";
    exit(0);
} else {
    echo "❌ SOME HTTP SMOKE TESTS FAILED! ({$failed} failed)\n";
    echo "=========================================================\n";
    exit(1);
}
