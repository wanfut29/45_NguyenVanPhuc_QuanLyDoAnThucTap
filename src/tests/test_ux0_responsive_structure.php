<?php

declare(strict_types=1);

/**
 * UX-0 Responsive Layout & Presentation Hardening Structural Test Suite
 *
 * Verifies that responsive design system tokens, table wrapping, viewport meta tags,
 * drawer accessibility, and anti-overflow invariants are strictly satisfied across all portals.
 */

$passed = 0;
$failed = 0;
$total = 0;

function uxIt(string $name, callable $assertion): void
{
    global $passed, $failed, $total;
    $total++;
    try {
        $assertion();
        echo "[PASS] {$name}\n";
        $passed++;
    } catch (Throwable $e) {
        echo "[FAIL] {$name}: {$e->getMessage()}\n";
        $failed++;
    }
}

function uxAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$root = dirname(__DIR__, 2);
$src = $root . '/src';

echo "=========================================================\n";
echo "📱 [Smart-Thesis] UX-0 RESPONSIVE STRUCTURE & HARDENING AUDIT\n";
echo "=========================================================\n";

uxIt('UX0-TOKENS: responsive.css defines core tokens, canonical tables, and slot containers', function () use ($src): void {
    $cssFile = "{$src}/assets/css/responsive.css";
    uxAssert(file_exists($cssFile), 'src/assets/css/responsive.css does not exist');
    $content = (string)file_get_contents($cssFile);

    uxAssert(str_contains($content, '--content-max-width: 1440px'), 'missing --content-max-width token');
    uxAssert(str_contains($content, '--touch-target-min: 44px') || str_contains($content, '--touch-target-min:44px'), 'missing --touch-target-min token');
    uxAssert(str_contains($content, '--radius: 1.5rem'), 'missing --radius token');
    uxAssert(str_contains($content, '.table-responsive'), 'missing .table-responsive class');
    uxAssert(str_contains($content, 'overflow-x: auto'), 'missing overflow-x: auto in table-responsive');
    uxAssert(str_contains($content, '-webkit-overflow-scrolling: touch'), 'missing iOS smooth touch scroll in table-responsive');
    uxAssert(str_contains($content, 'overflow-wrap: anywhere'), 'missing table cell wrapping rules');
    uxAssert(str_contains($content, '.modal-responsive'), 'missing .modal-responsive class');
    uxAssert(str_contains($content, '.ai-slot-container'), 'missing .ai-slot-container class');
    uxAssert(str_contains($content, '.blockchain-slot-container'), 'missing .blockchain-slot-container class');
});

uxIt('UX0-NO-BODY-OVERFLOW-HACK: zero global overflow-x hidden on body in stylesheets and templates', function () use ($src): void {
    $styleCss = (string)file_get_contents("{$src}/assets/css/style.css");
    uxAssert(!preg_match('/body\s*\{[^}]*overflow-x\s*:\s*hidden/i', $styleCss), 'style.css has body { overflow-x: hidden }');

    $epCss = (string)file_get_contents("{$src}/assets/css/enterprise-portal.css");
    uxAssert(!preg_match('/body\s*\{[^}]*overflow-x\s*:\s*hidden/i', $epCss), 'enterprise-portal.css has body { overflow-x: hidden }');

    $header = (string)file_get_contents("{$src}/includes/header.php");
    uxAssert(!str_contains($header, 'overflow-x-hidden'), 'includes/header.php body has overflow-x-hidden');

    $stuHeader = (string)file_get_contents("{$src}/includes/student_header.php");
    uxAssert(!preg_match('/body\s*\{[^}]*overflow-x\s*:\s*hidden/i', $stuHeader), 'includes/student_header.php has body overflow-x hidden');

    $index = (string)file_get_contents("{$src}/index.php");
    uxAssert(!str_contains($index, 'overflow-x-hidden'), 'index.php has overflow-x-hidden on body');

    $login = (string)file_get_contents("{$src}/login.php");
    uxAssert(!preg_match('/body\s*\{[^}]*overflow-x\s*:\s*hidden/i', $login), 'login.php has body { overflow-x: hidden }');

    $forgot = (string)file_get_contents("{$src}/forgot-password.php");
    uxAssert(!preg_match('/body\s*\{[^}]*overflow-x\s*:\s*hidden/i', $forgot), 'forgot-password.php has body { overflow-x: hidden }');

    $reset = (string)file_get_contents("{$src}/reset-password.php");
    uxAssert(!preg_match('/body\s*\{[^}]*overflow-x\s*:\s*hidden/i', $reset), 'reset-password.php has body { overflow-x: hidden }');
});

uxIt('UX0-SHARED-INCLUDES: headers and sidebars have standard viewport, drawer accessibility & fluid containers', function () use ($src): void {
    $header = (string)file_get_contents("{$src}/includes/header.php");
    uxAssert(str_contains($header, 'name="viewport"'), 'includes/header.php missing viewport meta tag');
    uxAssert(str_contains($header, 'responsive.css'), 'includes/header.php does not link responsive.css');

    $stuHeader = (string)file_get_contents("{$src}/includes/student_header.php");
    uxAssert(str_contains($stuHeader, 'name="viewport"'), 'includes/student_header.php missing viewport meta tag');
    uxAssert(str_contains($stuHeader, 'responsive.css'), 'includes/student_header.php does not link responsive.css');

    $sidebar = (string)file_get_contents("{$src}/includes/sidebar.php");
    uxAssert(str_contains($sidebar, 'closeSidebar()') || str_contains($sidebar, 'toggleSidebar()'), 'sidebar drawer toggle missing');
    uxAssert(str_contains($sidebar, 'min-w-0'), 'main layout container missing min-w-0 for table scrolling');
    uxAssert(str_contains($sidebar, 'Escape'), 'sidebar missing ESC key listener for mobile drawer dismissal');

    $stuNav = (string)file_get_contents("{$src}/includes/student_navbar.php");
    uxAssert(str_contains($stuNav, 'px-4 sm:px-8'), 'student_navbar missing fluid horizontal padding');
});

uxIt('UX0-TABLE-RESPONSIVENESS: wide data tables in administrative & enterprise portals are properly wrapped', function () use ($src): void {
    $adminFiles = [
        "{$src}/admin/administration.php",
        "{$src}/admin/verify_enterprises.php",
        "{$src}/admin/manage-letters.php",
        "{$src}/admin/students.php",
        "{$src}/admin/lecturers.php",
    ];

    foreach ($adminFiles as $file) {
        $content = (string)file_get_contents($file);
        uxAssert(
            str_contains($content, 'table-responsive') || str_contains($content, 'overflow-x-auto') || str_contains($content, 'overflow-x: auto'),
            basename($file) . ' contains unwrapped table'
        );
    }

    $epLogbooks = (string)file_get_contents("{$src}/enterprise/intern-logbooks.php");
    uxAssert(
        str_contains($epLogbooks, 'table-responsive') || str_contains($epLogbooks, 'overflow-x-auto'),
        'enterprise/intern-logbooks.php table missing responsive wrapper'
    );

    $epEvaluate = (string)file_get_contents("{$src}/enterprise/evaluate.php");
    uxAssert(
        str_contains($epEvaluate, 'table-responsive') || str_contains($epEvaluate, 'overflow-x-auto'),
        'enterprise/evaluate.php table missing responsive wrapper'
    );
});

uxIt('UX0-LECTURER-STICKY-COLLAPSE: grading form sidebar collapses on viewports < 1024px', function () use ($src): void {
    $gradingForm = (string)file_get_contents("{$src}/lecturer/grading_form.php");
    $unifiedForm = (string)file_get_contents("{$src}/modules/Evaluation/Presentation/UnifiedGradingForm.php");
    $usesUnifiedResponsive = str_contains($gradingForm, 'UnifiedGradingForm::html')
        && str_contains($unifiedForm, 'grid-cols-1 lg:grid-cols-12')
        && str_contains($unifiedForm, 'lg:col-span-5')
        && str_contains($unifiedForm, 'lg:sticky');
    $usesLegacyResponsive = str_contains($gradingForm, 'sidebar-sticky')
        && (str_contains($gradingForm, '@media (max-width: 1023.98px)') || str_contains($gradingForm, '@media (max-width: 1024px)'))
        && str_contains($gradingForm, 'position: static');
    uxAssert($usesUnifiedResponsive || $usesLegacyResponsive, 'lecturer/grading_form.php missing responsive sidebar collapse (< 1024px)');
});

uxIt('UX0-PUBLIC-AUTH-CONTAINMENT: auth pages contain background blobs cleanly without overflow', function () use ($src): void {
    $index = (string)file_get_contents("{$src}/index.php");
    uxAssert(
        str_contains($index, 'fixed inset-0 overflow-hidden pointer-events-none')
        || (bool)preg_match('/\.hero\s*\{[^}]*overflow\s*:\s*hidden/s', $index),
        'index.php background/hero decorations not enclosed against overflow'
    );

    $login = (string)file_get_contents("{$src}/login.php");
    uxAssert(str_contains($login, 'position: fixed') && str_contains($login, 'inset: 0') && str_contains($login, 'overflow: hidden'), 'login.php bg-blobs not enclosed');

    $forgot = (string)file_get_contents("{$src}/forgot-password.php");
    uxAssert(str_contains($forgot, 'position: fixed') && str_contains($forgot, 'inset: 0'), 'forgot-password.php bg-blobs not enclosed');

    $reset = (string)file_get_contents("{$src}/reset-password.php");
    uxAssert(str_contains($reset, 'position: fixed') && str_contains($reset, 'inset: 0'), 'reset-password.php bg-blobs not enclosed');
});

uxIt('UX0-INVENTORY-ACCURACY: RESPONSIVE_UI_INVENTORY.md is maintained with 0 UNKNOWN pages', function () use ($root): void {
    $invFile = "{$root}/docs/ui/RESPONSIVE_UI_INVENTORY.md";
    uxAssert(file_exists($invFile), 'RESPONSIVE_UI_INVENTORY.md does not exist');
    $content = (string)file_get_contents($invFile);
    uxAssert((bool)preg_match('/UNKNOWN\s+Count\**:\s*\**0/i', $content), 'inventory has unknown pages');
});

echo "\n=========================================================\n";
echo "📊 UX-0 AUDIT RESULTS: {$passed}/{$total} PASS, {$failed} FAIL\n";
echo "=========================================================\n";

exit($failed === 0 ? 0 : 1);
