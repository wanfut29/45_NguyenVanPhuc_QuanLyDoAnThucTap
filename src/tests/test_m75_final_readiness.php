<?php

declare(strict_types=1);

/**
 * M7.5 cross-milestone production-readiness audit.
 *
 * This suite intentionally stays structural. Detailed behavior remains owned by
 * the M7.1-M7.4 suites. A failure here means the core freeze gate is not met.
 */

$passed = 0;
$failed = 0;
$total = 0;

function finalIt(string $name, callable $assertion): void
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

function finalAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function finalSource(string $file): string
{
    $source = '';
    foreach (token_get_all((string)file_get_contents($file)) as $token) {
        if (is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
            continue;
        }
        $source .= is_array($token) ? $token[1] : $token;
    }
    return $source;
}

function finalPhpFiles(string $directory): array
{
    $files = [];
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($iterator as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $files[] = $file->getPathname();
        }
    }
    return $files;
}

function resolveM75RepoRoot(): string
{
    $candidates = [
        dirname(__DIR__, 2),
        '/var/www',
        dirname(__DIR__),
        realpath(__DIR__ . '/../..') ?: '',
    ];
    foreach ($candidates as $cand) {
        if ($cand !== '' && is_file($cand . '/docker-compose.yml')) {
            return $cand;
        }
    }
    return dirname(__DIR__, 2);
}

$src = dirname(__DIR__);
$repo = resolveM75RepoRoot();
$contexts = ['Identity', 'Academic', 'Topics', 'Registration', 'Submission', 'Defense', 'Evaluation', 'Profile'];

echo "SMART-THESIS M7.5 FINAL READINESS\n\n";

finalIt('FINAL-ARCH-01: every core bounded context exposes the expected layers', function () use ($src, $contexts): void {
    foreach ($contexts as $context) {
        $base = "{$src}/modules/{$context}";
        foreach (['Domain', 'Application', 'Infrastructure', 'Presentation'] as $layer) {
            finalAssert(is_dir("{$base}/{$layer}"), "{$context}/{$layer} is missing");
        }
        finalAssert((glob("{$base}/Domain/*Interface.php") ?: []) !== [], "{$context} has no Domain port");
        finalAssert(is_file("{$base}/Presentation/" . ($context === 'Topics' ? 'Topic' : $context) . 'Bridge.php'), "{$context} bridge is missing");
    }
});

finalIt('FINAL-ARCH-02: Domain remains free of infrastructure, HTTP, session, and provider dependencies', function () use ($src, $contexts): void {
    $violations = [];
    foreach ($contexts as $context) {
        foreach (finalPhpFiles("{$src}/modules/{$context}/Domain") as $file) {
            $code = finalSource($file);
            foreach (['\\Infrastructure\\', '\\Presentation\\', 'PDO', '$_SESSION', '$_POST', '$_GET', 'header(', 'http_response_code(', 'Gemini', 'GoogleDrive'] as $needle) {
                if (str_contains($code, $needle)) {
                    $violations[] = str_replace($src . '/', '', $file) . " ({$needle})";
                }
            }
        }
    }
    finalAssert($violations === [], implode(', ', array_unique($violations)));
});

finalIt('FINAL-ARCH-03: Application has no dependency on Presentation bridges', function () use ($src, $contexts): void {
    $violations = [];
    foreach ($contexts as $context) {
        foreach (finalPhpFiles("{$src}/modules/{$context}/Application") as $file) {
            if (preg_match('/SmartThesis\\\\Modules\\\\[^\\\\]+\\\\Presentation\\\\/', finalSource($file))) {
                $violations[] = str_replace($src . '/', '', $file);
            }
        }
    }
    finalAssert($violations === [], implode(', ', $violations));
});

finalIt('FINAL-ARCH-04: Application does not construct or import concrete module Infrastructure', function () use ($src, $contexts): void {
    $violations = [];
    foreach ($contexts as $context) {
        foreach (finalPhpFiles("{$src}/modules/{$context}/Application") as $file) {
            if (preg_match('/SmartThesis\\\\Modules\\\\[^\\\\]+\\\\Infrastructure\\\\/', finalSource($file))) {
                $violations[] = str_replace($src . '/', '', $file);
            }
        }
    }
    finalAssert($violations === [], implode(', ', $violations));
});

finalIt('FINAL-ARCH-05: Application contains no direct SQL mutations', function () use ($src, $contexts): void {
    $violations = [];
    foreach ($contexts as $context) {
        foreach (finalPhpFiles("{$src}/modules/{$context}/Application") as $file) {
            if (preg_match('/\\b(?:INSERT\\s+INTO|UPDATE\\s+[a-z_][a-z0-9_]*\\s+SET|DELETE\\s+FROM)\\b/i', finalSource($file))) {
                $violations[] = str_replace($src . '/', '', $file);
            }
        }
    }
    finalAssert($violations === [], implode(', ', $violations));
});

finalIt('FINAL-SECURITY-01: security closure suites and critical authorization ordering remain locked', function () use ($src): void {
    foreach (['test_p1_xss_output.php', 'test_auth_hardening.php', 'test_p1_csrf_matrix.php', 'test_p0_security.php', 'test_p1_security.php'] as $suite) {
        finalAssert(is_file("{$src}/tests/{$suite}"), "missing {$suite}");
    }
    $download = (string)file_get_contents("{$src}/download.php");
    $deny = strpos($download, 'if (!$isAuthorized)');
    $redirect = strpos($download, 'header("Location: " . $metadata->webViewLink)');
    finalAssert($deny !== false && $redirect !== false && $deny < $redirect, 'download authorization must precede redirect');
    $dean = (string)file_get_contents("{$src}/modules/Defense/Application/ApproveDefenseResolution.php");
    finalAssert(str_contains($dean, 'Type D Opaque Approval Token'), 'canonical Dean Approval Token classification missing');
});

finalIt('FINAL-SECURITY-02: privacy behavior uses the committed canonical redaction API', function () use ($src): void {
    require_once "{$src}/services/DataRedactionService.php";
    $service = new DataRedactionService();
    $payload = $service->securePayload([
        'student_name' => 'Nguyen Van A',
        'content' => 'student@example.com SV123456',
    ], ['Nguyen Van A']);
    $json = json_encode($payload);
    finalAssert(!str_contains((string)$json, 'Nguyen Van A'), 'name leaked');
    finalAssert(!str_contains((string)$json, 'student@example.com'), 'email leaked');
    finalAssert(!str_contains((string)$json, 'SV123456'), 'student ID leaked');
});

finalIt('FINAL-OPERATIONS: active routes are observable and recovery utilities remain guarded', function () use ($src, $repo): void {
    $uncovered = [];
    $routeRoots = [$src];
    foreach (['api', 'ajax', 'admin', 'dean', 'student', 'lecturer', 'enterprise'] as $subdir) {
        $routeRoots[] = "{$src}/{$subdir}";
    }
    foreach ($routeRoots as $index => $root) {
        $iterator = $index === 0 ? (glob("{$root}/*.php") ?: []) : finalPhpFiles($root);
        foreach ($iterator as $file) {
            $code = (string)file_get_contents($file);
            $covered = str_contains($code, 'bootstrap.php')
                || (bool)preg_match('/(?:require|include)(?:_once)?\\s*[\\(\\s].*?auth\\.php/', $code)
                || (str_contains($code, "PHP_SAPI !== 'cli'") && str_contains($code, '404'));
            if (!$covered) {
                $uncovered[] = str_replace($src . '/', '', $file);
            }
        }
    }
    finalAssert($uncovered === [], 'uncovered routes: ' . implode(', ', $uncovered));
    foreach (['backup_db.php', 'restore_db.php'] as $script) {
        $code = (string)file_get_contents("{$src}/scripts/{$script}");
        finalAssert(str_contains($code, "PHP_SAPI !== 'cli'") && str_contains($code, 'MYSQL_PWD'), "unsafe {$script}");
    }
    finalAssert(str_contains((string)file_get_contents("{$src}/scripts/restore_db.php"), "'confirm'"), 'restore confirmation guard missing');
    foreach (['HEALTH.md', 'LOGGING.md', 'BACKUP_RESTORE.md', 'INCIDENT_RESPONSE.md'] as $runbook) {
        finalAssert(is_file("{$repo}/docs/operations/{$runbook}"), "missing {$runbook}");
    }
});

finalIt('FINAL-DEPLOY: effective baseline network, PHP, Apache, and healthcheck policies remain coherent', function () use ($src, $repo): void {
    $compose = (string)file_get_contents("{$repo}/docker-compose.yml");
    require_once __DIR__ . '/BaselineComposeContract.php';
    BaselineComposeContract::assertSafe(BaselineComposeContract::model($repo));
    finalAssert(!preg_match('/^  (?:redis|phpmyadmin):/m', $compose), 'optional production service enabled');
    finalAssert(str_contains($compose, '/api/health.php?check=live'), 'liveness healthcheck missing');
    $dockerfile = (string)file_get_contents("{$repo}/docker/php/Dockerfile");
    foreach (['display_errors=Off', 'log_errors=On', 'upload_max_filesize=50M', 'post_max_size=64M', 'AllowOverride All'] as $marker) {
        finalAssert(str_contains($dockerfile, $marker), "missing {$marker}");
    }
    $access = (string)file_get_contents("{$src}/.htaccess");
    foreach (['config', 'scripts', 'tests', '.env', '.sql', '.key'] as $marker) {
        finalAssert(str_contains($access, $marker), "Apache deny marker missing: {$marker}");
    }
});

finalIt('FINAL-UPLOAD: active upload maxima fit runtime and preserve archive safety', function () use ($src): void {
    $students = (string)file_get_contents("{$src}/admin/students.php");
    $zip = (string)file_get_contents("{$src}/modules/Submission/Infrastructure/ZipSubmissionValidator.php");
    $internship = (string)file_get_contents("{$src}/student/internship-final-submission.php");
    finalAssert(str_contains($students, '10 * 1024 * 1024'), 'Excel limit is not 10 MiB');
    finalAssert(str_contains($zip, 'MAX_ARCHIVE = 50 * 1024 * 1024'), 'ZIP limit is not 50 MiB');
    foreach (['MAX_ENTRIES', 'MAX_TOTAL', 'MAX_ENTRY', 'MAX_RATIO', 'getExternalAttributesIndex', "'%PDF-'"] as $marker) {
        finalAssert(str_contains($zip, $marker), "ZIP safety marker missing: {$marker}");
    }
    finalAssert(str_contains($internship, 'validateInternship($file_tmp)'), 'internship path bypasses canonical ZIP validator');
});

finalIt('FINAL-DEBT: named performance and provider debt remains explicit', function () use ($repo): void {
    $report = (string)file_get_contents("{$repo}/docs/refactor/M7_4_PERFORMANCE_DEPLOYMENT_HARDENING.md");
    foreach ([
        'admin/registrations.php', 'admin/announcements.php', 'admin/approve_topics.php',
        'admin/approve_outlines.php', 'admin/unlock_requests.php', 'admin/internship_monitor.php',
        'lecturer Excel import', 'weekly reminder cron', 'deadline notification batch',
        'council scheduler member lookup', 'ERP topic sync lecturer lookup', 'bulk document generation',
        'PROVIDER-DEBT-DRIVE-01', 'DEFERRED TO M8',
    ] as $marker) {
        finalAssert(str_contains($report, $marker), "untracked debt: {$marker}");
    }
});

echo "\nM7.5 TARGETED: {$passed}/{$total} PASS, {$failed} FAIL\n";
exit($failed === 0 ? 0 : 1);
