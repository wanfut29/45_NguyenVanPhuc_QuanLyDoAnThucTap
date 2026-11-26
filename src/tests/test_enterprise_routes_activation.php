<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/services/EnterpriseResourceAuthorization.php';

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

// Setup verified enterprise actor (dn001 -> user_id 4000, enterprise_id 1)
$dnSid = makeSessionCookie(4000, 'enterprise', 'dn001', 'Ngô Minh An');

try {
    it('ENT-01: Enterprise topics route (topics.php) is active and returns HTTP 200', function() use ($dnSid) {
        $res = curlReq('/enterprise/topics.php', $dnSid);
        assertEq(200, $res['code'], 'topics.php should return 200');
        assertContainsStr('Quản lý Đề tài', $res['body'], 'Page title must be Quản lý Đề tài');
        assertNotContainsStr('LEGACY_RESOURCE_ROUTE_UNAVAILABLE', $res['body'], 'Must not return legacy unavailable');
    });

    it('ENT-02: Enterprise evaluations route (evaluations.php) is active and returns HTTP 200', function() use ($dnSid) {
        $res = curlReq('/enterprise/evaluations.php', $dnSid);
        assertEq(200, $res['code'], 'evaluations.php should return 200');
        assertContainsStr('Chấm điểm & Ký số', $res['body'], 'Page title must be Chấm điểm & Ký số');
        assertNotContainsStr('LEGACY_RESOURCE_ROUTE_UNAVAILABLE', $res['body'], 'Must not return legacy unavailable');
    });

    it('ENT-03: Enterprise reviews route (reviews.php) is active and returns HTTP 200', function() use ($dnSid) {
        $res = curlReq('/enterprise/reviews.php', $dnSid);
        assertEq(200, $res['code'], 'reviews.php should return 200');
        assertContainsStr('Phản hồi & Trust Score', $res['body'], 'Page title must be Phản hồi & Trust Score');
        assertNotContainsStr('LEGACY_RESOURCE_ROUTE_UNAVAILABLE', $res['body'], 'Must not return legacy unavailable');
    });

    it('ENT-04: Enterprise talent hunter route (talent-hunter.php) is active and returns HTTP 200', function() use ($dnSid) {
        $res = curlReq('/enterprise/talent-hunter.php', $dnSid);
        assertEq(200, $res['code'], 'talent-hunter.php should return 200');
        assertContainsStr('AI Talent Hunter', $res['body'], 'Page title must be AI Talent Hunter');
        assertNotContainsStr('B2B_IDENTITY_MAPPING_REQUIRES_DOMAIN_DECISION', $res['body'], 'Must not fail with missing identity');
        assertNotContainsStr('student_gpa', $res['body'], 'Must never leak raw student_gpa');
    });

    it('ENT-05: Enterprise topic API creates topic with valid CSRF and binds to enterprise 1', function() use ($dnSid, $csrfTokens, $conn) {
        $csrf = $csrfTokens[$dnSid];
        $res = curlReq('/api/enterprise/topics.php', $dnSid, [
            'action' => 'create',
            'title' => 'Đề tài Kiểm thử Tự động B2B Active',
            'description' => 'Mô tả đề tài kiểm thử kích hoạt lộ trình doanh nghiệp',
            'skills' => 'PHP, Docker, Security',
            'budget' => 6000000,
            'status' => 'active',
            'csrf_token' => $csrf
        ]);
        assertEq(200, $res['code'], 'API create topic should return 200');
        $json = json_decode($res['body'], true);
        assertEq(true, $json['success'] ?? false, 'Create topic response must be success');
        $topicId = (int)($json['id'] ?? 0);

        // Verify database persistence and enterprise_id binding
        $dbTopic = fetchOne("SELECT * FROM enterprise_topics WHERE id = ?", [$topicId]);
        assertEq(1, (int)$dbTopic['enterprise_id'], 'Topic enterprise_id must be 1 (authoritatively resolved)');

        // Cleanup
        $conn->exec("DELETE FROM enterprise_topics WHERE id = " . $topicId);
    });

    it('ENT-06: Enterprise topic API rejects mutation without CSRF token (HTTP 403)', function() use ($dnSid) {
        $res = curlReq('/api/enterprise/topics.php', $dnSid, [
            'action' => 'create',
            'title' => 'Đề tài Forged',
            'csrf_token' => 'invalid_csrf_token'
        ]);
        assertEq(403, $res['code'], 'Missing or invalid CSRF must return 403');
    });

} finally {
    @unlink('/tmp/sess_' . $dnSid);
}

echo "\n============================================================\n";
echo "ENTERPRISE ROUTES ACTIVATION TEST RESULTS: $passed PASSED, $failed FAILED\n";
echo "============================================================\n";
exit($failed === 0 ? 0 : 1);
