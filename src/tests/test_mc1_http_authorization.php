<?php

declare(strict_types=1);

$explicitBase = getenv('MC1_BASE_URL') ?: getenv('APP_URL') ?: '';
require_once __DIR__ . '/../config/db.php';

$base = $explicitBase !== '' ? $explicitBase : (getenv('APP_URL') ?: 'http://127.0.0.1');
$probe = function (string $origin): int {
    $ch = curl_init(rtrim($origin, '/') . '/login.php');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_NOBODY => true, CURLOPT_TIMEOUT => 3]);
    curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return $status;
};
if ($explicitBase === '' && $base !== 'http://127.0.0.1' && $probe($base) === 0 && $probe('http://127.0.0.1') === 200) {
    $base = 'http://127.0.0.1';
}
$base = rtrim($base, '/');
$passed = 0;
$failed = 0;
$fixtures = [];
$cookies = [];
$studentReadRegId = 0;

function mc1HttpAssert(bool $ok, string $label): void
{
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? '[PASS] ' : '[FAIL] ') . $label . PHP_EOL;
}

function mc1Request(string $url, ?string $cookie = null, ?array $post = null): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => 10,
    ]);
    if ($cookie !== null) {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookie);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookie);
    }
    if ($post !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $body = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['status' => $status, 'body' => is_string($body) ? $body : ''];
}

function mc1Token(string $html): ?string
{
    return preg_match('/name="csrf_token"[^>]*value="([^"]+)"/', $html, $m) ? html_entity_decode($m[1], ENT_QUOTES) : null;
}

try {
    $registration = fetchOne('SELECT id FROM registrations ORDER BY id LIMIT 1');
    if (!$registration) {
        throw new RuntimeException('No registration fixture available for HTTP authorization test.');
    }
    $regId = (int)$registration['id'];
    $before = (int)(fetchOne('SELECT COUNT(*) AS n FROM grades WHERE registration_id = ?', [$regId])['n'] ?? 0);

    foreach (['lecturer', 'secretary', 'admin', 'student'] as $role) {
        $username = 'mc1_http_' . $role . '_' . bin2hex(random_bytes(5));
        $password = bin2hex(random_bytes(18));
        execute(
            "INSERT INTO users (username, password, full_name, email, role, is_active, is_deleted, account_status) "
            . "VALUES (?, ?, 'MC1 HTTP Fixture', ?, ?, 1, 0, 'active')",
            [$username, password_hash($password, PASSWORD_DEFAULT), $username . '@test.invalid', $role]
        );
        $fixtures[$role] = ['id' => lastId(), 'username' => $username, 'password' => $password];
        $cookies[$role] = tempnam(sys_get_temp_dir(), 'mc1_cookie_');
    }

    $studentLogin = mc1Request($base . '/login.php', $cookies['student'], [
        'username' => $fixtures['student']['username'],
        'password' => $fixtures['student']['password'],
    ]);
    mc1HttpAssert($studentLogin['status'] === 302, 'Fixture student authenticates');
    $studentResults = mc1Request($base . '/student/results.php', $cookies['student']);
    mc1HttpAssert($studentResults['status'] === 302, 'Student result query uses live registration grading status');
    $studentAppeal = mc1Request($base . '/student/appeal_grade.php', $cookies['student']);
    mc1HttpAssert($studentAppeal['status'] === 302, 'Student appeal query uses live registration grading status');
    $studentCertificate = mc1Request($base . '/student/completion-certificate.php', $cookies['student']);
    mc1HttpAssert($studentCertificate['status'] === 200
        && str_contains($studentCertificate['body'], 'chưa hoàn thành'),
        'Student certificate query uses live registration grading status');
    execute(
        "INSERT INTO registrations (student_id, topic_id, lecturer_id, status, grading_status, post_defense_status) "
        . "SELECT ?, topic_id, lecturer_id, 'approved', 'finalized', 'not_required' FROM registrations WHERE id = ?",
        [$fixtures['student']['id'], $regId]
    );
    $studentReadRegId = lastId();
    execute("INSERT INTO grades (registration_id, type, final_score) VALUES (?, 'thesis', 8.50)", [$studentReadRegId]);
    $releasedResult = mc1Request($base . '/student/results.php', $cookies['student']);
    mc1HttpAssert($releasedResult['status'] === 200 && str_contains($releasedResult['body'], '8.5'),
        'Student can view own finalized grade with valid registration status');
    $releasedAppeal = mc1Request($base . '/student/appeal_grade.php', $cookies['student']);
    mc1HttpAssert($releasedAppeal['status'] === 200, 'Student can view appeal form for own finalized grade');
    $prematureCertificate = mc1Request($base . '/student/completion-certificate.php', $cookies['student']);
    mc1HttpAssert(str_contains($prematureCertificate['body'], 'chưa hoàn thành'),
        'Certificate remains unavailable before registration completion');
    execute("UPDATE registrations SET status = 'completed' WHERE id = ?", [$studentReadRegId]);
    $completedCertificate = mc1Request($base . '/student/completion-certificate.php', $cookies['student']);
    mc1HttpAssert($completedCertificate['status'] === 200
        && !str_contains($completedCertificate['body'], 'chưa hoàn thành'),
        'Completed student can view certificate for finalized grade');
    $lecturerLogin = mc1Request($base . '/login.php', $cookies['lecturer'], [
        'username' => $fixtures['lecturer']['username'],
        'password' => $fixtures['lecturer']['password'],
    ]);
    mc1HttpAssert($lecturerLogin['status'] === 302, 'Fixture lecturer authenticates');
    $gradeGet = mc1Request($base . '/lecturer/grading_form.php?reg_id=' . $regId, $cookies['lecturer']);
    mc1HttpAssert($gradeGet['status'] === 403, 'GET grading denies unassigned lecturer');
    $deniedUsersAjax = mc1Request($base . '/admin/users.php?ajax=1', $cookies['lecturer']);
    mc1HttpAssert($deniedUsersAjax['status'] === 403, 'USER_MANAGE AJAX denial returns HTTP 403');
    $students = mc1Request($base . '/lecturer/students.php', $cookies['lecturer']);
    $gradeToken = mc1Token($students['body']);
    mc1HttpAssert($students['status'] === 200 && $gradeToken !== null, 'Lecturer obtains valid CSRF token');
    if ($gradeToken !== null) {
        $gradePost = mc1Request($base . '/lecturer/save_grading.php', $cookies['lecturer'], [
            'csrf_token' => $gradeToken, 'reg_id' => $regId,
            'tp1_score' => 8, 'tp2_score' => 8, 'tp3_score' => 8,
            'score_supervisor' => 8, 'score_1' => 8, 'score_2' => 8, 'score_3' => 8,
        ]);
        mc1HttpAssert($gradePost['status']===422 && (json_decode($gradePost['body'],true)['code']??null)==='UNKNOWN_FIELD','W03C v2: unsupported legacy score DTO rejected422');
        $neutral=['csrf_token'=>$gradeToken,'reg_id'=>$regId,'action'=>'save_draft','binding'=>str_repeat('0',64),'record_version'=>0,'request_key'=>str_repeat('b',32),'remark'=>'SYNTHETIC forbidden','evidence_refs'=>''];
        $ledgerBefore=fetchAll('SELECT * FROM academic_assessment_records WHERE registration_id=? ORDER BY id',[$regId]);
        $regBefore=fetchOne('SELECT * FROM registrations WHERE id=?',[$regId]);
        $scopePost=mc1Request($base.'/lecturer/save_grading.php',$cookies['lecturer'],$neutral);
        mc1HttpAssert($scopePost['status']===403 && (json_decode($scopePost['body'],true)['code']??null)==='OBJECT_SCOPE_DENIED','W03C v2: valid draft DTO unassigned actor denied403');
        mc1HttpAssert(fetchAll('SELECT * FROM academic_assessment_records WHERE registration_id=? ORDER BY id',[$regId])===$ledgerBefore && fetchOne('SELECT * FROM registrations WHERE id=?',[$regId])===$regBefore,'W03C: denied requests preserve academic data');
        mc1HttpAssert(!str_contains($scopePost['body'],'topic_title')&&!str_contains($gradePost['body'],'student_id'),'W03C: denied response contains no private record fields');
        $denials=fetchOne("SELECT COUNT(*) AS n FROM audit_logs WHERE user_id=? AND entity_type='unified_grading' AND entity_id=? AND action='GRADING_DENIED'",[$fixtures['lecturer']['id'],$regId]);
        mc1HttpAssert((int)$denials['n']>=2,'W03C: both denial branches audited');
    }
    $after = (int)(fetchOne('SELECT COUNT(*) AS n FROM grades WHERE registration_id = ?', [$regId])['n'] ?? 0);
    mc1HttpAssert($after === $before, 'Denied grade POST leaves grade rows unchanged');

    $secretaryLogin = mc1Request($base . '/login.php', $cookies['secretary'], [
        'username' => $fixtures['secretary']['username'],
        'password' => $fixtures['secretary']['password'],
    ]);
    mc1HttpAssert($secretaryLogin['status'] === 302, 'Fixture secretary authenticates');
    $usersPage = mc1Request($base . '/admin/users.php', $cookies['secretary']);
    $userToken = mc1Token($usersPage['body']);
    mc1HttpAssert($usersPage['status'] === 200 && $userToken !== null, 'Secretary obtains USER_MANAGE CSRF token');
    $archiveGet = mc1Request($base . '/admin/students.php?delete_id=' . $fixtures['student']['id'], $cookies['secretary']);
    $archiveUnchanged = fetchOne('SELECT deleted_at FROM users WHERE id = ?', [$fixtures['student']['id']]);
    mc1HttpAssert($archiveGet['status'] === 200 && $archiveUnchanged && $archiveUnchanged['deleted_at'] === null,
        'Student archive cannot mutate via GET');
    $archiveNoCsrf = mc1Request($base . '/admin/students.php', $cookies['secretary'], [
        'delete_id' => $fixtures['student']['id'],
    ]);
    mc1HttpAssert($archiveNoCsrf['status'] === 403, 'Student archive rejects POST without CSRF');
    if ($userToken !== null) {
        foreach ([
            ['action' => 'edit', 'id' => $fixtures['admin']['id'], 'full_name' => 'Denied', 'email' => '', 'role' => 'student'],
            ['action' => 'delete', 'id' => $fixtures['admin']['id']],
            ['action' => 'toggle_active', 'id' => $fixtures['admin']['id']],
            ['action' => 'delete', 'id' => $fixtures['secretary']['id']],
        ] as $action) {
            $response = mc1Request($base . '/admin/users.php', $cookies['secretary'], $action + ['csrf_token' => $userToken]);
            mc1HttpAssert($response['status'] === 403, 'USER_MANAGE denies protected/self ' . $action['action']);
        }
        $newAdminName = 'mc1_denied_' . bin2hex(random_bytes(5));
        $response = mc1Request($base . '/admin/users.php', $cookies['secretary'], [
            'csrf_token' => $userToken, 'action' => 'add', 'username' => $newAdminName,
            'full_name' => 'Denied', 'email' => '', 'role' => 'admin',
        ]);
        mc1HttpAssert($response['status'] === 403, 'USER_MANAGE denies secretary admin creation');
        mc1HttpAssert(fetchOne('SELECT id FROM users WHERE username = ?', [$newAdminName]) === null,
            'Denied role creation leaves no user');
    }
    if ($userToken !== null) {
        $archivePost = mc1Request($base . '/admin/students.php', $cookies['secretary'], [
            'csrf_token' => $userToken, 'delete_id' => $fixtures['student']['id'],
        ]);
        $archived = fetchOne('SELECT deleted_at FROM users WHERE id = ?', [$fixtures['student']['id']]);
        mc1HttpAssert($archivePost['status'] === 302 && $archived && $archived['deleted_at'] !== null,
            'Authorized secretary archives student through CSRF-checked POST');
    }
    $admin = fetchOne('SELECT role, is_active, is_deleted FROM users WHERE id = ?', [$fixtures['admin']['id']]);
    mc1HttpAssert($admin && $admin['role'] === 'admin' && (int)$admin['is_active'] === 1 && (int)$admin['is_deleted'] === 0,
        'Protected account remains unchanged');
} catch (Throwable $e) {
    $failed++;
    echo '[FAIL] HTTP fixture setup or request: ' . $e->getMessage() . PHP_EOL;
} finally {
    foreach ($fixtures as $fixture) execute("DELETE FROM audit_logs WHERE user_id=? AND entity_type='unified_grading'",[$fixture['id']]);
    if ($studentReadRegId > 0) execute('DELETE FROM registrations WHERE id = ?', [$studentReadRegId]);
    foreach ($fixtures as $fixture) {
        execute('DELETE FROM users WHERE id = ?', [$fixture['id']]);
    }
    foreach ($cookies as $cookie) {
        if (is_string($cookie) && is_file($cookie)) unlink($cookie);
    }
}

echo "MC-1 HTTP AUTHORIZATION: {$passed} PASS, {$failed} FAIL" . PHP_EOL;
exit($failed === 0 ? 0 : 1);