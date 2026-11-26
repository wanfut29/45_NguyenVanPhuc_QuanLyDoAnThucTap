<?php

declare(strict_types=1);

$passed = 0;
$failed = 0;
$total = 0;
function resolveM74RepoRoot(): string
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

$root = resolveM74RepoRoot();
$src = dirname(__DIR__);

function m74test(string $name, callable $assertion): void
{
    global $passed, $failed, $total;
    $total++;
    try {
        $assertion();
        echo "  [PASS] {$name}\n";
        $passed++;
    } catch (Throwable $e) {
        echo "  [FAIL] {$name}: {$e->getMessage()}\n";
        $failed++;
    }
}

function m74assert(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}

function m74read(string $path): string
{
    $content = file_get_contents($path);
    if ($content === false) throw new RuntimeException("Cannot read {$path}");
    return $content;
}

function m74bytes(string $value): int
{
    if (!preg_match('/^(\d+)([KMG])?$/i', trim($value), $match)) return -1;
    $bytes = (int)$match[1];
    return $bytes * match (strtoupper($match[2] ?? '')) {
        'K' => 1024,
        'M' => 1024 ** 2,
        'G' => 1024 ** 3,
        default => 1,
    };
}

echo "============================================================\n";
echo " SMART-THESIS: M7.4 DEPLOYMENT & PERFORMANCE TEST SUITE\n";
echo "============================================================\n\n";

$compose = m74read($root . '/docker-compose.yml');
$dockerfile = m74read($root . '/docker/php/Dockerfile');
$students = m74read($src . '/admin/students.php');

m74test('DEPLOY-01: destructive maintenance scripts deny HTTP before bootstrap', function () use ($src): void {
    foreach (['run_migration.php', 'fix_reg_table.php', 'setup_ai_recommender.php', 'get_drive_token.php'] as $file) {
        $code = m74read($src . '/' . $file);
        $guard = strpos($code, "PHP_SAPI !== 'cli'");
        $require = strpos($code, 'require_once');
        m74assert($guard !== false && $require !== false && $guard < $require, "{$file} guard ordering is unsafe");
        m74assert(str_contains(substr($code, 0, $require), "http_response_code(404)"), "{$file} does not hide HTTP route");
    }
});

m74test('DEPLOY-02: legacy editor prototypes are HTTP-denied before bootstrap', function () use ($src): void {
    foreach (['template_editor.php', 'auto_grading_editor.php', 'ck_editor_minutes.php', 'create_editor.php', 'save_document.php'] as $file) {
        $code = m74read($src . '/' . $file);
        $guard = strpos($code, "PHP_SAPI !== 'cli'");
        $require = strpos($code, 'require_once');
        m74assert($guard !== false && ($require === false || $guard < $require), "{$file} lacks an early HTTP guard");
    }
});

m74test('DEPLOY-03: MySQL has no host port in effective integration Compose', function () use ($root): void {
    require_once __DIR__ . '/BaselineComposeContract.php';
    BaselineComposeContract::assertSafe(BaselineComposeContract::model($root));
});

m74test('DEPLOY-04: Redis/phpMyAdmin are absent from the default production model', function () use ($compose): void {
    m74assert(!preg_match('/^  (redis|phpmyadmin):/m', $compose), 'optional service is active by default');
});

m74test('DEPLOY-05: healthcheck command uses installed curl', function () use ($compose, $dockerfile): void {
    m74assert(str_contains($compose, 'curl') && str_contains($compose, '/api/health.php?check=live'), 'liveness command missing');
    m74assert(str_contains($dockerfile, "    curl \\\n"), 'curl is not installed in image');
});

m74test('DEPLOY-06: sensitive document-root paths and file types are denied', function () use ($src): void {
    $access = m74read($src . '/.htaccess');
    foreach (['config', 'database', 'scripts', 'scratch', 'dev_tools', 'tests', '.env', '.sql', '.log', '.key', '.pem'] as $marker) {
        m74assert(str_contains($access, $marker), "missing deny marker {$marker}");
    }
});

m74test('DEPLOY-07: active editor helpers require identity and contextual authorization', function () use ($src): void {
    $init = m74read($src . '/init_editor.php');
    $template = m74read($src . '/get_template.php');
    m74assert(str_contains($init, "http_response_code(401)"), 'init_editor authentication missing');
    m74assert(str_contains($template, "http_response_code(401)"), 'get_template authentication missing');
    m74assert(str_contains($template, 'defense_council_members') && str_contains($template, "http_response_code(403)"), 'get_template relationship authorization missing');
});

m74test('CONFIG-01: production error display is disabled and logging enabled', function () use ($dockerfile): void {
    foreach (['display_errors=Off', 'display_startup_errors=Off', 'log_errors=On'] as $setting) {
        m74assert(str_contains($dockerfile, $setting), "missing {$setting}");
    }
});

m74test('CONFIG-02: finite 256M memory limit is loaded from scanned conf.d', function () use ($dockerfile): void {
    m74assert(str_contains($dockerfile, 'memory_limit=256M'), 'memory limit mismatch');
    m74assert(str_contains($dockerfile, '$PHP_INI_DIR/conf.d/zz-smart-thesis-production.ini'), 'override is not written to scanned conf.d');
});

m74test('CONFIG-03: execution and input times are finite', function () use ($dockerfile): void {
    m74assert(str_contains($dockerfile, 'max_execution_time=60'), 'execution time mismatch');
    m74assert(str_contains($dockerfile, 'max_input_time=60'), 'input time mismatch');
});

m74test('CONFIG-04: post limit exceeds upload limit', function () use ($dockerfile): void {
    preg_match('/upload_max_filesize=([^\'\s]+)/', $dockerfile, $upload);
    preg_match('/post_max_size=([^\'\s]+)/', $dockerfile, $post);
    m74assert(isset($upload[1], $post[1]), 'upload settings missing');
    m74assert(m74bytes($post[1]) > m74bytes($upload[1]), 'post_max_size must be greater than upload_max_filesize');
    m74assert(str_contains($dockerfile, 'max_file_uploads=20'), 'max_file_uploads mismatch');
});

m74test('UPLOAD-01: application upload maxima fit the 50M runtime ceiling', function () use ($src): void {
    $weekly = m74read($src . '/modules/Submission/Application/SubmitWeeklyReport.php');
    $outline = m74read($src . '/modules/Submission/Application/SubmitOutline.php');
    $zip = m74read($src . '/modules/Submission/Infrastructure/ZipSubmissionValidator.php');
    $legacy = m74read($src . '/student/submissions.php');
    $internship = m74read($src . '/student/internship-final-submission.php');
    foreach ([$weekly, $outline, $legacy, $internship] as $code) {
        m74assert(!str_contains($code, '1GB') && !str_contains($code, '500MB'), 'legacy maximum exceeds PHP runtime');
    }
    m74assert(str_contains($zip, 'MAX_ARCHIVE = 50 * 1024 * 1024'), 'ZIP policy is not 50M');
    m74assert(str_contains($internship, 'validateInternship($file_tmp)'), 'internship ZIP bypasses canonical safety validator');
});

m74test('PERF-01: student import has no per-row existence SELECT', function () use ($students): void {
    $writeLoop = strpos($students, '$conn->beginTransaction()');
    m74assert($writeLoop !== false, 'transaction missing');
    m74assert(!preg_match('/SELECT\s+id\s+FROM\s+users[\s\S]*?WHERE\s+username\s*=\s*\?/i', substr($students, $writeLoop)), 'per-row existence query remains');
});

m74test('PERF-02: batch query uses bounded prepared placeholders', function () use ($students): void {
    m74assert(str_contains($students, 'array_chunk(array_keys($mssv_list), 500)'), 'batch size is not bounded');
    m74assert(str_contains($students, 'array_fill(0, count($mssv_batch), \'?\')'), 'prepared placeholders missing');
    m74assert(str_contains($students, '$stmt->execute($mssv_batch)'), 'untrusted identifiers are not bound parameters');
});

m74test('PERF-03: import transaction has commit and rollback paths', function () use ($students): void {
    m74assert(str_contains($students, '$conn->beginTransaction()'), 'BEGIN missing');
    m74assert(str_contains($students, '$conn->commit()'), 'COMMIT missing');
    m74assert(str_contains($students, '$conn->rollBack()'), 'ROLLBACK missing');
    m74assert(str_contains($students, 'catch (Throwable $e)'), 'non-Exception failures are not rolled back');
});

m74test('PERF-04: duplicate rows retain insert-then-update semantics and counts', function () use ($students): void {
    m74assert(str_contains($students, '$existing[$mssv] = (int)$conn->lastInsertId()'), 'new MSSV is not added to duplicate map');
    m74assert(str_contains($students, '$count_insert++') && str_contains($students, '$count_update++'), 'result counts missing');
    m74assert(str_contains($students, "'student'"), 'student role insertion contract missing');
});

m74test('PERF-05: import keeps authorization, CSRF, and bounded file validation', function () use ($students): void {
    m74assert(str_contains($students, "requirePermission('USER_MANAGE')"), 'authorization missing');
    m74assert(str_contains($students, 'CsrfManager::validateToken') || str_contains($students, 'hash_equals'), 'CSRF validation missing');
    m74assert(str_contains($students, '10 * 1024 * 1024'), 'Excel size limit missing');
});

m74test('PERF-06: lecturer pagination count does not materialize the full cohort', function () use ($src): void {
    $lecturerStudents = m74read($src . '/lecturer/students.php');
    m74assert(!str_contains($lecturerStudents, 'count(fetchAll($query_base'), 'pagination count still loads every row');
    m74assert(str_contains($lecturerStudents, 'SELECT COUNT(*) AS total FROM ($query_base)'), 'SQL count query missing');
});

echo "\nRESULT: {$passed}/{$total} PASS, {$failed} FAIL\n";
exit($failed === 0 ? 0 : 1);
