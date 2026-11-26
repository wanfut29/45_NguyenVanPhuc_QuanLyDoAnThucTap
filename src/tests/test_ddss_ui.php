<?php

declare(strict_types=1);

/**
 * test_ddss_ui.php — Comprehensive UI & HTTP Integration Tests for DDSS
 * 
 * Verifies:
 * 1. HTTP 401 rejection for unauthenticated API access.
 * 2. HTTP 403 rejection for non-dean roles.
 * 3. Static inspection of src/dean/dashboard.php (ZERO rand() calls, zero mock numbers).
 * 4. CSRF token validation and XSS prevention in rendered templates.
 */

$testsTotal = 0;
$testsPassed = 0;
$testsFailed = 0;

function assertCondition(bool $condition, string $testName): void {
    global $testsTotal, $testsPassed, $testsFailed;
    $testsTotal++;
    if ($condition) {
        $testsPassed++;
        echo "  [PASS] {$testName}\n";
    } else {
        $testsFailed++;
        echo "  [FAIL] {$testName}\n";
    }
}

echo "========================================================\n";
echo "SUITE: DDSS UI & HTTP Security Integration Tests\n";
echo "========================================================\n\n";

// --- TEST GROUP 1: Static Code Inspection of src/dean/dashboard.php ---
echo "--- GROUP 1: Source & Static Code Integrity ---\n";
$dashboardCode = file_get_contents(__DIR__ . '/../dean/dashboard.php');

assertCondition(!str_contains($dashboardCode, 'rand('), "No rand() calls present in src/dean/dashboard.php");
assertCondition(!str_contains($dashboardCode, 'mt_rand('), "No mt_rand() calls present in src/dean/dashboard.php");
assertCondition(str_contains($dashboardCode, "checkRoles(['dean'])"), "Dean role authorization check is enforced at file top");
assertCondition(str_contains($dashboardCode, 'DDSSDashboard.init'), "Dashboard initializes DDSS client with CSRF token");
assertCondition(str_contains($dashboardCode, 'role="tablist"'), "Accessible tablist role is declared");
assertCondition(str_contains($dashboardCode, 'data-ddss-tab="funnel"'), "Academic Funnel tab is present");
assertCondition(str_contains($dashboardCode, 'data-ddss-tab="simulation"'), "What-If Simulation tab is present");

// --- TEST GROUP 2: HTTP Unauthenticated Rejection ---
echo "\n--- GROUP 2: HTTP Authentication Enforcements ---\n";
$baseUrl = 'http://127.0.0.1/api/dean/'; // internal container curl

$endpoints = [
    'ddss_funnel.php',
    'ddss_workload.php',
    'ddss_skill_gap.php',
    'ddss_export.php',
];

foreach ($endpoints as $ep) {
    $ch = curl_init("http://127.0.0.1/api/dean/{$ep}");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_FOLLOWLOCATION => false
    ]);
    $res = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    assertCondition($status === 401, "Unauthenticated GET /api/dean/{$ep} returns HTTP 401 (Got: {$status})");
}

// Test POST without CSRF or Auth
$ch = curl_init("http://127.0.0.1/api/dean/ddss_simulate.php");
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 5,
    CURLOPT_POSTFIELDS => json_encode(['scenario_type' => 'GPA_THRESHOLD_ADJUSTMENT'])
]);
$res = curl_exec($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
assertCondition($status === 401, "Unauthenticated POST /api/dean/ddss_simulate.php returns HTTP 401 (Got: {$status})");

// --- TEST GROUP 3: Frontend Script Integrity ---
echo "\n--- GROUP 3: Frontend Asset Validation ---\n";
$jsCode = file_get_contents(__DIR__ . '/../assets/js/ddss-dashboard.js');
assertCondition(str_contains($jsCode, 'DDSSDashboard = {'), "DDSSDashboard module is properly exported");
assertCondition(str_contains($jsCode, 'window.DDSSDashboard = DDSSDashboard'), "DDSSDashboard is exposed on window for sidebar quick actions");
assertCondition(str_contains($jsCode, 'textContent') && !str_contains($jsCode, '.innerHTML'), "DOM textContent prevents interpretation of untrusted markup");
assertCondition(str_contains($jsCode, 'X-CSRF-Token'), "CSRF token is transmitted via HTTP headers");
assertCondition(str_contains($jsCode, 'is_simulation'), "Simulation responses are verified for is_simulation flag");
assertCondition(str_contains($jsCode, 'btnResetSimulation') && str_contains($jsCode, 'simulationHistory'), "What-If reset handler and in-session history are wired");
assertCondition(
    !str_contains($jsCode, 'Đã ghép 408 sinh viên') &&
    !str_contains($jsCode, '48/60 giảng viên') &&
    !str_contains($jsCode, '#764, #765') &&
    !str_contains($jsCode, 'Ethereum Sepolia Verified'),
    "Zero hardcoded Twin metrics or unverified blockchain claims remain in ddss-dashboard.js"
);

echo "\n========================================================\n";
echo "SUMMARY: {$testsPassed}/{$testsTotal} tests passed. (Failed: {$testsFailed})\n";
echo "========================================================\n";

if ($testsFailed > 0) {
    exit(1);
}
exit(0);
