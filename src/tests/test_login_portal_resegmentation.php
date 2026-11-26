<?php

declare(strict_types=1);

/**
 * Automated verification for:
 * 1. Minimalist tab-free unified login (/login.php) + B2B partner login (/enterprise_login.php)
 * 2. Automatic role-specific post-login dashboards (Secretary -> /admin/dashboard_sec.php, etc.)
 * 3. Safe role-authorized return_to restoration & /enterprise/* session-expiry routing
 * 4. Student Dashboard Hero typography, real-data 2-col SVG dial, and compositor-safe motion CSS
 */

require_once __DIR__ . '/../includes/auth.php';

use SmartThesis\Modules\Identity\Domain\LoginPortalPolicy;
use SmartThesis\Modules\Identity\Domain\Role;

$passed = 0;
$failed = 0;

function lprAssert(string $label, bool $ok, string $detail = ''): void
{
    global $passed, $failed;
    if ($ok) {
        $passed++;
        echo "  [PASS] {$label}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$label}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    }
}

function lprHttp(string $url, ?string $cookieFile = null, ?array $post = null): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER         => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT        => 8,
    ]);
    if ($cookieFile !== null) {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    }
    if ($post !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $raw = (string)curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $hSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);

    $headers = substr($raw, 0, $hSize);
    $body = substr($raw, $hSize);
    $location = '';
    if (preg_match('/^Location:\s*(.+)$/mi', $headers, $m)) {
        $location = trim($m[1]);
    }
    return ['status' => $status, 'headers' => $headers, 'location' => $location, 'body' => $body];
}

echo "============================================================\n";
echo "  MINIMALIST UNIFIED LOGIN & STUDENT HERO MOTION SUITE\n";
echo "============================================================\n\n";

// --- 1. Pure Domain Policy & Tab-Free Minimalism Checks ---
lprAssert('Role login target: internal roles -> /login.php', LoginPortalPolicy::loginPathForRole(Role::STUDENT) === '/login.php' && LoginPortalPolicy::loginPathForRole(Role::LECTURER) === '/login.php' && LoginPortalPolicy::loginPathForRole(Role::SECRETARY) === '/login.php');
lprAssert('Role login target: enterprise -> /enterprise_login.php', LoginPortalPolicy::loginPathForRole(Role::ENTERPRISE) === '/enterprise_login.php');

lprAssert('Dashboard target: secretary -> /admin/dashboard_sec.php', LoginPortalPolicy::defaultDashboardForRole(Role::SECRETARY) === '/admin/dashboard_sec.php');
lprAssert('Dashboard target: admin -> /admin/dashboard.php', LoginPortalPolicy::defaultDashboardForRole(Role::ADMIN) === '/admin/dashboard.php');
lprAssert('Dashboard target: dean -> /dean/dashboard.php', LoginPortalPolicy::defaultDashboardForRole(Role::DEAN) === '/dean/dashboard.php');
lprAssert('Dashboard target: lecturer -> /lecturer/dashboard.php', LoginPortalPolicy::defaultDashboardForRole(Role::LECTURER) === '/lecturer/dashboard.php');
lprAssert('Dashboard target: student -> /student/dashboard.php', LoginPortalPolicy::defaultDashboardForRole(Role::STUDENT) === '/student/dashboard.php');
lprAssert('Dashboard target: enterprise -> /enterprise/dashboard.php', LoginPortalPolicy::defaultDashboardForRole(Role::ENTERPRISE) === '/enterprise/dashboard.php');

lprAssert('Unauth route mapping: /enterprise/evaluate.php -> /enterprise_login.php', LoginPortalPolicy::loginPathForRequestUri('/enterprise/evaluate.php?id=1') === '/enterprise_login.php');
lprAssert('Unauth route mapping: internal routes -> /login.php', LoginPortalPolicy::loginPathForRequestUri('/student/e-profile.php') === '/login.php' && LoginPortalPolicy::loginPathForRequestUri('/admin/users.php') === '/login.php');

lprAssert('Open-redirect blocked (external URL)', LoginPortalPolicy::sanitizeReturnPath('https://evil.example/phish', Role::STUDENT) === null);
lprAssert('Open-redirect blocked (protocol-relative)', LoginPortalPolicy::sanitizeReturnPath('//evil.example/phish', Role::STUDENT) === null);
lprAssert('Path traversal blocked', LoginPortalPolicy::sanitizeReturnPath('/student/../admin/users.php', Role::STUDENT) === null);
lprAssert('Cross-role return_to blocked (student -> /admin/users.php)', LoginPortalPolicy::sanitizeReturnPath('/admin/users.php', Role::STUDENT) === null);
lprAssert('Cross-role return_to blocked (enterprise -> /student/results.php)', LoginPortalPolicy::sanitizeReturnPath('/student/results.php', Role::ENTERPRISE) === null);
lprAssert('Valid return_to allowed (student -> /student/results.php?reg_id=2)', LoginPortalPolicy::sanitizeReturnPath('/student/results.php?reg_id=2', Role::STUDENT) === '/student/results.php?reg_id=2');
lprAssert('Valid return_to allowed (enterprise -> /enterprise/evaluate.php?id=1)', LoginPortalPolicy::sanitizeReturnPath('/enterprise/evaluate.php?id=1', Role::ENTERPRISE) === '/enterprise/evaluate.php?id=1');
lprAssert('Valid return_to allowed (dean -> /admin/approve_topics.php)', LoginPortalPolicy::sanitizeReturnPath('/admin/approve_topics.php', Role::DEAN) === '/admin/approve_topics.php');

$loginSrc = (string)file_get_contents(__DIR__ . '/../login.php');
$entLoginSrc = (string)file_get_contents(__DIR__ . '/../enterprise_login.php');
lprAssert('Minimalist login.php has single form and ZERO subsystem selector tabs', str_contains($loginSrc, 'id="loginForm"') && !str_contains($loginSrc, 'portal-switcher') && !str_contains($loginSrc, 'institutional-panel'));
lprAssert('Minimalist enterprise_login.php has ZERO subsystem selector tabs', str_contains($entLoginSrc, 'id="enterpriseLoginForm"') && !str_contains($entLoginSrc, 'portal-switcher'));
lprAssert('Redundant split login files removed', !is_file(__DIR__ . '/../student_login.php') && !is_file(__DIR__ . '/../faculty_login.php') && !is_file(__DIR__ . '/../admin_login.php'));

// --- 2. Student Hero Motion & Typography Contract Checks ---
$stuDashSrc = (string)file_get_contents(__DIR__ . '/../student/dashboard.php');
$stuCssSrc = (string)file_get_contents(__DIR__ . '/../assets/css/student-theme.css');
lprAssert('Student dashboard renders st-hero-command, st-hero-main-grid, st-hero-dial, and st-hero-rail', str_contains($stuDashSrc, 'st-hero-command') && str_contains($stuDashSrc, 'st-hero-main-grid') && str_contains($stuDashSrc, 'st-hero-dial') && str_contains($stuDashSrc, 'st-hero-rail'));
lprAssert('Student theme CSS uses compositor transform/opacity keyframes, explicit SVG dial strokes, and prefers-reduced-motion guard', str_contains($stuCssSrc, '@keyframes stHeroSlideUp') && str_contains($stuCssSrc, '.st-dial-arc.is-emerald') && str_contains($stuCssSrc, 'prefers-reduced-motion: reduce'));

// --- 3. Live HTTP End-to-End Checks ---
$baseUrl = 'http://127.0.0.1';
$probe = lprHttp($baseUrl . '/login.php');
if ($probe['status'] === 200) {
    foreach (['/login.php', '/enterprise_login.php'] as $page) {
        $res = lprHttp($baseUrl . $page);
        lprAssert("GET {$page} returns HTTP 200", $res['status'] === 200, "status={$res['status']}");
    }

    $unauthEnt = lprHttp($baseUrl . '/enterprise/evaluate.php');
    lprAssert('Unauth GET /enterprise/evaluate.php redirects to /enterprise_login.php', $unauthEnt['status'] === 302 && str_contains($unauthEnt['location'], 'enterprise_login.php'), "loc={$unauthEnt['location']}");

    $unauthTopics = lprHttp($baseUrl . '/student/topics.php');
    lprAssert('Unauth GET /student/topics.php redirects to /login.php', $unauthTopics['status'] === 302 && str_contains($unauthTopics['location'], '/login.php'), "loc={$unauthTopics['location']}");

    require_once __DIR__ . '/../services/RecaptchaService.php';
    $recaptchaIsolated = RecaptchaService::fromEnvironment()->isIsolated();

    $fixtures = [];
    $cookies = [];
    $pw = 'PortalTest#' . bin2hex(random_bytes(6));
    $hash = password_hash($pw, PASSWORD_DEFAULT);
    try {
        foreach (['student', 'lecturer', 'dean', 'secretary', 'admin'] as $role) {
            $uname = 'lpr_' . $role . '_' . bin2hex(random_bytes(4));
            execute(
                "INSERT INTO users (username, password, full_name, email, role, is_active, is_deleted, account_status) VALUES (?, ?, 'LPR Test', ?, ?, 1, 0, 'active')",
                [$uname, $hash, $uname . '@ctuet.edu.vn', $role]
            );
            $fixtures[$role] = ['id' => lastId(), 'username' => $uname];
        }

        if ($recaptchaIsolated) {
            // Secretary -> /admin/dashboard_sec.php + HTTP 200 + logout -> login.php
            $ckSec = tempnam(sys_get_temp_dir(), 'lpr_sec_');
            $cookies[] = $ckSec;
            $secLogin = lprHttp($baseUrl . '/login.php', $ckSec, ['username' => $fixtures['secretary']['username'], 'password' => $pw]);
            lprAssert('Secretary POST /login.php auto-routes to /admin/dashboard_sec.php', $secLogin['status'] === 302 && str_contains($secLogin['location'], '/admin/dashboard_sec.php'), "loc={$secLogin['location']}");
            $secDash = lprHttp($baseUrl . '/admin/dashboard_sec.php', $ckSec);
            lprAssert('Secretary GET /admin/dashboard_sec.php returns HTTP 200', $secDash['status'] === 200, "status={$secDash['status']}");
            $secLogout = lprHttp($baseUrl . '/logout.php', $ckSec);
            lprAssert('Secretary logout redirects to login.php', $secLogout['status'] === 302 && str_contains($secLogout['location'], 'login.php'), "loc={$secLogout['location']}");

            // Safe return_to restoration for student via unified /login.php
            $ckStu = tempnam(sys_get_temp_dir(), 'lpr_stu_');
            $cookies[] = $ckStu;
            lprHttp($baseUrl . '/student/topics.php', $ckStu);
            $stuLogin = lprHttp($baseUrl . '/login.php', $ckStu, ['username' => $fixtures['student']['username'], 'password' => $pw]);
            lprAssert('Student POST /login.php restores saved /student/topics.php return_to', $stuLogin['status'] === 302 && str_contains($stuLogin['location'], '/student/topics.php'), "loc={$stuLogin['location']}");
            $stuDash = lprHttp($baseUrl . '/student/dashboard.php', $ckStu);
            lprAssert('Authenticated Student GET /student/dashboard.php returns HTTP 200', $stuDash['status'] === 200);

            // Cross-role return_to neutralization (admin URL visited before student login)
            $ckNeutral = tempnam(sys_get_temp_dir(), 'lpr_neu_');
            $cookies[] = $ckNeutral;
            lprHttp($baseUrl . '/admin/users.php', $ckNeutral);
            $stuSafe = lprHttp($baseUrl . '/login.php', $ckNeutral, ['username' => $fixtures['student']['username'], 'password' => $pw]);
            lprAssert('Cross-role return_to (/admin/users.php) discarded on student login -> /student/dashboard.php', $stuSafe['status'] === 302 && str_contains($stuSafe['location'], '/student/dashboard.php'), "loc={$stuSafe['location']}");

            // Unified /login.php auto-routes Lecturer & Dean
            $ckLec = tempnam(sys_get_temp_dir(), 'lpr_lec_');
            $cookies[] = $ckLec;
            $lecLogin = lprHttp($baseUrl . '/login.php', $ckLec, ['username' => $fixtures['lecturer']['username'], 'password' => $pw]);
            lprAssert('Lecturer POST /login.php auto-routes to /lecturer/dashboard.php', $lecLogin['status'] === 302 && str_contains($lecLogin['location'], '/lecturer/dashboard.php'));

            $ckDean = tempnam(sys_get_temp_dir(), 'lpr_dean_');
            $cookies[] = $ckDean;
            $deanLogin = lprHttp($baseUrl . '/login.php', $ckDean, ['username' => $fixtures['dean']['username'], 'password' => $pw]);
            lprAssert('Dean POST /login.php auto-routes to /dean/dashboard.php', $deanLogin['status'] === 302 && str_contains($deanLogin['location'], '/dean/dashboard.php'));
        } else {
            $ckBot = tempnam(sys_get_temp_dir(), 'lpr_bot_');
            $cookies[] = $ckBot;
            $botRes = lprHttp($baseUrl . '/login.php', $ckBot, ['username' => $fixtures['student']['username'], 'password' => $pw]);
            lprAssert('Live reCAPTCHA blocks raw POST without token on /login.php', $botRes['status'] === 200 && $botRes['location'] === '');

            $okSec = \SmartThesis\Modules\Identity\Presentation\IdentityBridge::authenticate($fixtures['secretary']['username'], $pw, null);
            lprAssert('Unified IdentityBridge::authenticate(null) authenticates secretary', $okSec->isSuccess());
            \SmartThesis\Modules\Identity\Presentation\IdentityBridge::logout();
        }
    } finally {
        foreach ($fixtures as $fx) {
            execute('DELETE FROM users WHERE id = ?', [$fx['id']]);
        }
        foreach ($cookies as $ck) {
            if (is_string($ck) && is_file($ck)) {
                @unlink($ck);
            }
        }
    }
}

echo "\nSUMMARY: passed={$passed}, failed={$failed}\n";
exit($failed > 0 ? 1 : 0);
