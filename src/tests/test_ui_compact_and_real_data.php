<?php
declare(strict_types=1);

/**
 * Automated verification suite for Compact UI system, Accessibility tokens,
 * Real Operational Data / Anti-Fake-Zero contracts, and 4 DDSS data-fence scenarios.
 */

$srcRoot = dirname(__DIR__);
require_once $srcRoot . '/config/db.php';
require_once $srcRoot . '/vendor/autoload.php';
require_once $srcRoot . '/services/CoreApiGateway.php';

use SmartThesis\Modules\Ddss\Domain\DdssException;
use SmartThesis\Modules\Ddss\Infrastructure\JsonScopeProvider;
use SmartThesis\Modules\Ddss\Infrastructure\RegistryProvisioningTool;
use SmartThesis\Modules\Ddss\Presentation\DdssPresentationBridge;
use SmartThesis\Modules\Trust\Infrastructure\Canonicalization\Rfc8785Canonicalizer;

$passed = 0;
$failed = 0;
$failures = [];

function uiRealAssert(bool $cond, string $label, string $detail = ''): void
{
    global $passed, $failed, $failures;
    if ($cond) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        $msg = $label . ($detail !== '' ? " ({$detail})" : '');
        $failures[] = $msg;
        echo "[FAIL] {$msg}\n";
    }
}

function readSrc(string $rel): string
{
    global $srcRoot;
    $path = $srcRoot . '/' . ltrim($rel, '/');
    return is_file($path) ? (string)file_get_contents($path) : '';
}

// =========================================================================
// GROUP A: COMPACT UI SYSTEM & ACCESSIBILITY CONTRACTS
// =========================================================================
$compactCss = readSrc('assets/css/compact-ui.css');
uiRealAssert($compactCss !== '', 'A01: src/assets/css/compact-ui.css exists');
foreach ([
    '--st-kpi-padding',
    '--st-record-padding',
    '--st-avatar-size',
    '--st-topic-padding',
    '--st-btn-h-desktop',
    '--st-btn-h-touch',
    '--st-cluster-gap',
    ':focus-visible',
    '@media (pointer: coarse), (max-width: 767.98px)',
    '@media screen',
    '.st-no-compact',
    '.st-print-sheet',
] as $tok) {
    uiRealAssert(str_contains($compactCss, $tok), "A02: compact-ui.css defines {$tok}");
}
uiRealAssert(
    preg_match('/body\s*\{[^}]*overflow-x\s*:\s*hidden/i', $compactCss) !== 1,
    'A03: compact-ui.css does NOT contain body { overflow-x: hidden }'
);

$headerSrc = readSrc('includes/header.php');
$studentHeaderSrc = readSrc('includes/student_header.php');
$sidebarSrc = readSrc('includes/sidebar.php');
uiRealAssert(str_contains($headerSrc, 'compact-ui.css') && str_contains($headerSrc, 'st-compact-scope'), 'A04: header.php loads compact-ui.css and st-compact-scope');
uiRealAssert(str_contains($studentHeaderSrc, 'compact-ui.css') && str_contains($studentHeaderSrc, 'st-compact-scope'), 'A05: student_header.php loads compact-ui.css and adds st-compact-scope');
uiRealAssert(str_contains($sidebarSrc, 'st-compact-scope'), 'A06: sidebar.php applies st-compact-scope to #sharedContent');

$lateSrc = readSrc('admin/late_submissions.php');
uiRealAssert(str_contains($lateSrc, 'data-kpi-card') && str_contains($lateSrc, 'data-record-card'), 'A07: late_submissions.php marks KPI and record cards');
uiRealAssert(str_contains($lateSrc, 'mb_substr') && str_contains($lateSrc, 'toggleTopicTitle'), 'A08: late_submissions.php uses UTF-8 mb_substr avatar & keyboard/touch topic toggle');
uiRealAssert(str_contains($lateSrc, 'aria-label=') && str_contains($lateSrc, 'role="dialog"'), 'A09: late_submissions.php includes aria-label on icon buttons and accessible modal dialog');
uiRealAssert(!str_contains($lateSrc, "strtotime('+14 days')"), 'A10: late_submissions.php removes silent +14 days fallback');
uiRealAssert(str_contains($lateSrc, 'Chưa cấu hình'), 'A11: late_submissions.php renders explicit unconfigured deadline message');

$designMd = (string)file_get_contents(dirname($srcRoot) . '/DESIGN.md');
uiRealAssert(str_contains($designMd, 'Compact Executive Bento v2'), 'A12: DESIGN.md documents Compact Executive Bento v2');

// =========================================================================
// GROUP B: ANTI-FAKE-DATA & ANTI-FAKE-ZERO CONTRACTS
// =========================================================================
$adminDash = readSrc('admin/dashboard.php');
uiRealAssert(!str_contains($adminDash, '+12% vs kỳ trước'), 'B01: admin/dashboard.php removes fabricated +12% badge');
uiRealAssert(!str_contains($adminDash, 'style="width: 60%"'), 'B02: admin/dashboard.php removes hardcoded 60% round progress');
uiRealAssert(!str_contains($adminDash, 'giám sát 24/7'), 'B03: admin/dashboard.php removes hardcoded 24/7 monitoring claim');
uiRealAssert(str_contains($adminDash, 'CsrfManager::validateToken') && str_contains($adminDash, 'NotificationService::send'), 'B04: admin/dashboard.php enforces CSRF and real notifications on reminder trigger');

$secDash = readSrc('admin/dashboard_sec.php');
uiRealAssert(!str_contains($secDash, 'Vi phạm Thời hạn (Pending)'), 'B05: admin/dashboard_sec.php fixes mislabeled unassigned status');
uiRealAssert(str_contains($secDash, 'CsrfManager::validateToken') && str_contains($secDash, 'NotificationService::send'), 'B06: admin/dashboard_sec.php enforces POST CSRF & real notifications');

$analyticsSrc = readSrc('admin/analytics.php');
uiRealAssert(!str_contains($analyticsSrc, 'Xử lý nhanh'), 'B07: admin/analytics.php removes hardcoded Xử lý nhanh SLA label');
uiRealAssert(str_contains($analyticsSrc, 'Chưa có dữ liệu') && str_contains($analyticsSrc, 'Chưa đánh giá'), 'B08: admin/analytics.php renders honest empty states for SLA/topic rate/trust score');

$auditTopics = readSrc('admin/audit_topics.php');
uiRealAssert(!str_contains($auditTopics, 'style="width: 65%"'), 'B09: admin/audit_topics.php removes hardcoded 65% budget bar');
uiRealAssert(!str_contains($auditTopics, "text.includes('5,000,000')") && str_contains($auditTopics, 'data-budget'), 'B10: admin/audit_topics.php filters by real data-budget attribute');

$monitorSrc = readSrc('admin/internship_monitor.php');
uiRealAssert(str_contains($monitorSrc, '$completionRate !== null') && !str_contains($monitorSrc, 'opacity-20 group-hover:opacity-100'), 'B11: admin/internship_monitor.php uses nullable completionRate and keeps action buttons visible');

$syncErpSrc = readSrc('admin/sync_erp.php');
$gatewaySrc = readSrc('services/CoreApiGateway.php');
uiRealAssert(str_contains($syncErpSrc, 'REAL_ERP') && str_contains($syncErpSrc, 'TEST_MOCK') && str_contains($syncErpSrc, 'UNCONFIGURED'), 'B12: admin/sync_erp.php separates REAL_ERP, TEST_MOCK, UNCONFIGURED');

$origErpUrl = getenv('ERP_API_URL');
try {
    putenv('ERP_API_URL=https://erp.example.invalid/stream');
    $gwReal = new CoreApiGateway();
    uiRealAssert($gwReal->getSourceMode() === 'REAL_ERP', 'B13: CoreApiGateway switches to REAL_ERP when ERP_API_URL set');

    $gwMock = new CoreApiGateway();
    $gwMock->setMockMode(true);
    uiRealAssert($gwMock->getSourceMode() === 'TEST_MOCK', 'B14: CoreApiGateway reports TEST_MOCK only in mock/test mode');
} finally {
    if ($origErpUrl === false) {
        putenv('ERP_API_URL');
    } else {
        putenv('ERP_API_URL=' . $origErpUrl);
    }
}
uiRealAssert(str_contains($gatewaySrc, "sourceMode = 'UNCONFIGURED'"), 'B15: CoreApiGateway supports fail-closed UNCONFIGURED mode');

$deanDash = readSrc('dean/dashboard.php');
uiRealAssert(!str_contains($deanDash, '$active_round_id = 1;'), 'B16: dean/dashboard.php resolves active_round_id dynamically');

$quotasSrc = readSrc('dean/quotas.php');
uiRealAssert(str_contains($quotasSrc, 'mb_substr') && str_contains($quotasSrc, 'aria-label='), 'B17: dean/quotas.php uses UTF-8 mb_substr avatar & aria-label');

$ddssReport = readSrc('dean/ddss-report.php');
$ddssJs = readSrc('assets/js/ddss-dashboard.js');
uiRealAssert(str_contains($ddssReport, 'Nguồn cung cấp dữ liệu'), 'B18: dean/ddss-report.php displays source provenance label');
uiRealAssert(!str_contains($ddssJs, '.innerHTML'), 'B19: ddss-dashboard.js preserves zero .innerHTML DOM discipline');
uiRealAssert(str_contains($ddssJs, 'PHÂN LOẠI NGUỒN DỮ LIỆU') && str_contains($ddssJs, 'Môi trường QA'), 'B20: ddss-dashboard.js CSV & labels explicitly disclose QA/source classification');

$lecData = readSrc('includes/lecturer_dashboard_data.php');
$lecDash = readSrc('lecturer/dashboard.php');
uiRealAssert(str_contains($lecData, 'max_students_quota'), 'B21: lecturer_dashboard_data.php fetches real max_students_quota');
uiRealAssert(!str_contains($lecDash, '/ 15 Giới hạn') && !str_contains($lecDash, '1-Click Reminder'), 'B22: lecturer/dashboard.php removes hardcoded /15 quota and fake Toast reminder button');

$stuDash = readSrc('student/dashboard.php');
uiRealAssert(str_contains($stuDash, 'r.registration_date') && str_contains($stuDash, '$pct !== null'), 'B23: student/dashboard.php uses real registration_date and nullable credit %');

$revSrc = readSrc('enterprise/reviews.php');
$evalSrc = readSrc('enterprise/evaluations.php');
uiRealAssert(!str_contains($revSrc, '$trust_score = 5.0;') && !str_contains($revSrc, '<span>85%</span>') && !str_contains($revSrc, '<span>92%</span>'), 'B24: enterprise/reviews.php removes default 5.0 & fabricated 85%/92% bars');
uiRealAssert(!str_contains($evalSrc, 'setTimeout(') && str_contains($evalSrc, 'ENTERPRISE_INTERNS'), 'B25: enterprise/evaluations.php removes mock setTimeout delay & renders locked DB state');

// =========================================================================
// GROUP C: 4 DDSS DATA-FENCE SCENARIOS (ISOLATED TEMP ARTIFACTS)
// =========================================================================
$savedEnv = [];
$envKeys = [
    'APP_ENV',
    'DDSS_REGISTRY_PATH',
    'DDSS_REGISTRY_ALLOW_GROUP_READ',
    'DDSS_REGISTRY_SIGNATURE_REQUIRED',
    'DDSS_REGISTRY_PUBLIC_KEY_PATH',
    'DDSS_REGISTRY_KEY_CLASS',
    'DDSS_REGISTRY_INSTITUTIONAL_PROVISIONED',
    'DDSS_REGISTRY_KEY_REVOKED',
    'DDSS_REGISTRY_KEY_SHA256',
    'DDSS_REGISTRY_KEY_NOT_BEFORE',
    'DDSS_REGISTRY_KEY_NOT_AFTER',
];
foreach ($envKeys as $k) {
    $savedEnv[$k] = getenv($k);
}
$tempFiles = [];

try {
    $pdo = $conn;
    $round1Regs = array_map('intval', $pdo->query('SELECT id FROM registrations WHERE round_id = 1 ORDER BY id LIMIT 200')->fetchAll(PDO::FETCH_COLUMN));
    $round1Topics = array_map('intval', $pdo->query('SELECT DISTINCT topic_id FROM topic_offerings WHERE round_id = 1 ORDER BY topic_id LIMIT 200')->fetchAll(PDO::FETCH_COLUMN));
    $lecturers = array_map('intval', $pdo->query("SELECT id FROM users WHERE role = 'lecturer' AND deleted_at IS NULL ORDER BY id LIMIT 100")->fetchAll(PDO::FETCH_COLUMN));
    uiRealAssert(count($round1Regs) > 0, 'C00: Live QA Round 1 contains registrations for fenced institutional test');

    $privKey = openssl_pkey_new([
        'private_key_type' => OPENSSL_KEYTYPE_EC,
        'curve_name' => 'prime256v1',
    ]);
    $privPem = '';
    openssl_pkey_export($privKey, $privPem);
    $details = openssl_pkey_get_details($privKey);
    $pubPem = (string)($details['key'] ?? '');
    $keySha = hash('sha256', $pubPem);

    $pubPath = tempnam(sys_get_temp_dir(), 'ddss_pub_') . '.pem';
    file_put_contents($pubPath, $pubPem);
    chmod($pubPath, 0600);
    $tempFiles[] = $pubPath;

    $validPolicy = [
        'source_ref' => 'QD-UICMP-TEST-2026',
        'academic_policy' => [
            'schema_version' => '2.0.0',
            'policy_id' => 'POLICY-UICMP-2026',
            'version' => '1.0.0',
            'status' => 'INSTITUTIONALLY_APPROVED',
            'effective_from' => '2026-01-01',
            'effective_to' => '2027-12-31',
            'document_number' => 'QD-UICMP-2026',
            'document_date' => '2026-01-01',
            'source_reference' => 'QD-UICMP-TEST-2026',
            'source_document_hash' => str_repeat('a', 64),
            'approval_reference' => 'APP-UICMP-2026',
            'approval_scope' => 'OPERATIONAL_ADVISORY',
            'conflict_status' => 'NONE',
            'source_state' => 'SIGNED_SOURCE_VERIFIED',
            'source_verification_reference' => 'VER-SRC-2026',
            'institutional_verification_reference' => 'VER-INST-2026',
            'parameters' => [
                'deadline_warning_days' => 7,
                'warning_days' => 7,
                'thesis_weight' => 1.0,
                'internship_weight' => 0.5,
                'council_weight' => 0.25,
                'max_students_quota' => ['default' => 15],
                'eligible_min_gpa' => 2.0,
                'eligible_min_credits' => 100,
                'eligible_min_conduct' => 50,
                'excluded_statuses' => [],
            ],
        ],
    ];

    $nowTs = time();
    $regPayload = [
        'version' => 1,
        'issued_at' => gmdate('c', $nowTs - 60),
        'expires_at' => gmdate('c', $nowTs + 3600),
        'grants' => [
            // Scenario 1: Valid institutional cohort
            [
                'actor_id' => 2,
                'faculty_id' => 1,
                'round_id' => 1,
                'label' => 'Khoa 1 · Đợt 1 (Institutional Test)',
                'registration_ids' => $round1Regs,
                'topic_ids' => $round1Topics,
                'lecturer_ids' => $lecturers,
                'source_ref' => 'INSTITUTIONAL-ERP-FACULTY-1',
                'data_class' => 'VERIFIED_INSTITUTIONAL',
                'policy' => $validPolicy,
            ],
            // Scenario 2: Empty institutional cohort (anti-fake-zero on faculty 2, round 1)
            [
                'actor_id' => 2,
                'faculty_id' => 2,
                'round_id' => 1,
                'label' => 'Khoa 2 · Đợt 1 (Empty Institutional Test)',
                'registration_ids' => [],
                'topic_ids' => [],
                'lecturer_ids' => [],
                'source_ref' => 'INSTITUTIONAL-ERP-EMPTY-COHORT',
                'data_class' => 'VERIFIED_INSTITUTIONAL',
                'policy' => $validPolicy,
            ],
            // Scenario 3 helper: Missing policy under production
            [
                'actor_id' => 2,
                'faculty_id' => 3,
                'round_id' => 1,
                'label' => 'Khoa 3 · Đợt 1 (No Policy Test)',
                'registration_ids' => $round1Regs,
                'topic_ids' => $round1Topics,
                'lecturer_ids' => $lecturers,
                'source_ref' => 'INSTITUTIONAL-NO-POLICY',
                'data_class' => 'VERIFIED_INSTITUTIONAL',
                'policy' => null,
            ],
        ],
    ];

    $canonicalizer = new Rfc8785Canonicalizer();
    $regObj = json_decode(json_encode($regPayload), false, 32, JSON_THROW_ON_ERROR);
    $canonicalJson = $canonicalizer->canonicalize((array)$regObj);

    $regPath = tempnam(sys_get_temp_dir(), 'ddss_reg_') . '.json';
    $sigPath = $regPath . '.sig';
    file_put_contents($regPath, $canonicalJson);
    chmod($regPath, 0600);
    openssl_sign($canonicalJson, $sigBytes, $privKey, OPENSSL_ALGO_SHA256);
    file_put_contents($sigPath, base64_encode($sigBytes));
    chmod($sigPath, 0600);
    $tempFiles[] = $regPath;
    $tempFiles[] = $sigPath;

    putenv('APP_ENV=production');
    putenv('DDSS_REGISTRY_PATH=' . $regPath);
    putenv('DDSS_REGISTRY_ALLOW_GROUP_READ=0');
    putenv('DDSS_REGISTRY_SIGNATURE_REQUIRED=1');
    putenv('DDSS_REGISTRY_PUBLIC_KEY_PATH=' . $pubPath);
    putenv('DDSS_REGISTRY_KEY_CLASS=INSTITUTIONAL');
    putenv('DDSS_REGISTRY_INSTITUTIONAL_PROVISIONED=1');
    putenv('DDSS_REGISTRY_KEY_REVOKED=0');
    putenv('DDSS_REGISTRY_KEY_SHA256=' . $keySha);
    putenv('DDSS_REGISTRY_KEY_NOT_BEFORE=' . gmdate('c', $nowTs - 600));
    putenv('DDSS_REGISTRY_KEY_NOT_AFTER=' . gmdate('c', $nowTs + 3600));

    // Scenario 1: Valid institutional source
    $res1 = DdssPresentationBridge::execute(2, 'funnel', ['faculty_id' => 1, 'round_id' => 1]);
    uiRealAssert(
        ($res1['snapshot']['data_class'] ?? '') === 'VERIFIED_INSTITUTIONAL'
            && (int)($res1['data']['observed_unique_students'] ?? 0) > 0,
        'C01: Data Fence Scenario 1 — Valid signed VERIFIED_INSTITUTIONAL yields real student observations'
    );

    // Scenario 2: Empty institutional source (rate === null, anti-fake-zero)
    $res2 = DdssPresentationBridge::execute(2, 'funnel', ['faculty_id' => 2, 'round_id' => 1]);
    $allNullRates = true;
    foreach (($res2['data']['gates'] ?? []) as $gateRow) {
        if (!array_key_exists('rate', $gateRow) || $gateRow['rate'] !== null) {
            $allNullRates = false;
            break;
        }
    }
    uiRealAssert(
        ($res2['snapshot']['data_class'] ?? '') === 'VERIFIED_INSTITUTIONAL'
            && (int)($res2['data']['observed_unique_students'] ?? -1) === 0
            && $allNullRates,
        'C02: Data Fence Scenario 2 — Empty institutional cohort yields rate=null (anti-fake-zero)'
    );

    // Scenario 3: Unauthorized / Missing Policy / Unavailable registry fail-closed
    $deniedCode = '';
    try {
        DdssPresentationBridge::execute(999999, 'funnel', ['faculty_id' => 1, 'round_id' => 1]);
    } catch (DdssException $e) {
        $deniedCode = $e->errorCode;
    }
    uiRealAssert($deniedCode === 'ACCESS_DENIED', 'C03a: Data Fence Scenario 3 — Unauthorized actor fails closed ACCESS_DENIED', $deniedCode);

    $noPolicyCode = '';
    try {
        DdssPresentationBridge::execute(2, 'council', ['faculty_id' => 3, 'round_id' => 1], ['registration_ids' => [$round1Regs[0]]]);
    } catch (DdssException $e) {
        $noPolicyCode = $e->errorCode;
    }
    uiRealAssert($noPolicyCode === 'POLICY_REQUIRED', 'C03b: Data Fence Scenario 3 — Missing policy under production fails closed POLICY_REQUIRED', $noPolicyCode);

    putenv('DDSS_REGISTRY_PATH=/nonexistent/ddss/missing.json');
    $unavailCode = '';
    try {
        DdssPresentationBridge::execute(2, 'funnel', ['faculty_id' => 1, 'round_id' => 1]);
    } catch (DdssException $e) {
        $unavailCode = $e->errorCode;
    }
    uiRealAssert($unavailCode === 'SCOPE_NOT_CONFIGURED', 'C03c: Data Fence Scenario 3 — Unavailable registry fails closed SCOPE_NOT_CONFIGURED', $unavailCode);
} finally {
    foreach ($savedEnv as $k => $v) {
        if ($v === false) {
            putenv($k);
        } else {
            putenv($k . '=' . $v);
        }
    }
    foreach ($tempFiles as $tf) {
        if (is_file($tf)) {
            @unlink($tf);
        }
    }
}

// Scenario 4: Active QA Fixture (/twin/ddss/scope.json) under APP_ENV=test
$res4 = DdssPresentationBridge::execute(2, 'funnel', ['faculty_id' => 1, 'round_id' => 1]);
$toolReport = (new RegistryProvisioningTool())->validate((string)getenv('DDSS_REGISTRY_PATH'), dirname($srcRoot));
uiRealAssert(
    ($res4['snapshot']['data_class'] ?? '') === 'VERIFIED_SYNTHETIC'
        && ($toolReport['runtime_valid'] ?? false) === true
        && ($toolReport['production_ready'] ?? true) === false,
    'C04: Data Fence Scenario 4 — Active QA /twin/ddss/scope.json reports VERIFIED_SYNTHETIC with production_ready=false'
);

echo "\nSUMMARY: passed={$passed}, failed={$failed}\n";
if ($failed > 0) {
    fwrite(STDERR, "FAILURES:\n - " . implode("\n - ", $failures) . "\n");
    exit(1);
}
exit(0);
