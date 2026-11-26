<?php
declare(strict_types=1);

require __DIR__.'/../config/db.php';
require __DIR__.'/fixtures/unified_grading_test_fixture.php';

use SmartThesis\Modules\Identity\Infrastructure\SqlEnterpriseAuthority;
use SmartThesis\Modules\Identity\Presentation\IdentityBridge;

UnifiedGradingTestFixture::environmentGuard();

$passed = 0;
$failed = 0;

function verifyCase(bool $ok, string $label): void {
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . PHP_EOL;
}

echo "=== REGRESSION: ENTERPRISE AUTHORIZATION & TENANT ISOLATION ===" . PHP_EOL;

$auth = new SqlEnterpriseAuthority($conn);

// 1. Authorized user ddss_enterprise1 (id 301) resolves context cleanly
try {
    $context = $auth->resolve(301);
    verifyCase($context->enterpriseId === 1 && $context->membershipRole === 'REPRESENTATIVE', 'Authorized enterprise account (301) resolves verified context');
} catch (Throwable $e) {
    verifyCase(false, 'Authorized enterprise account resolution failed: ' . $e->getMessage());
}

// 2. Authorized user dashboard data loads cleanly
try {
    $dashboard = $auth->dashboard(301);
    verifyCase(isset($dashboard['company']['name']) && $dashboard['company']['name'] === 'FPT Software', 'Enterprise dashboard retrieves company profile for bound tenant');
} catch (Throwable $e) {
    verifyCase(false, 'Enterprise dashboard failed: ' . $e->getMessage());
}

// 3. Unbound user ddss_enterprise_unbound (id 302) fails resolution with ENTERPRISE_CONTEXT_DENIED
$unboundDenied = false;
try {
    $auth->resolve(302);
} catch (DomainException $e) {
    $unboundDenied = ($e->getMessage() === 'ENTERPRISE_CONTEXT_DENIED');
}
verifyCase($unboundDenied, 'Unbound enterprise user (302) strictly rejected with ENTERPRISE_CONTEXT_DENIED');

// 4. Identity authentication fails closed for unbound enterprise user
$loginResult = IdentityBridge::authenticate('ddss_enterprise_unbound', '73d58515e70080522a97e5cb0cd8ec7e0fc7');
verifyCase(
    !$loginResult->isSuccess() && $loginResult->getErrorCode() === 'ENTERPRISE_VERIFICATION_REQUIRED',
    'IdentityBridge rejects unbound enterprise login with ENTERPRISE_VERIFICATION_REQUIRED'
);

// 5. Tenant isolation: enterprise cannot claim another enterprise's ID
$crossTenantDenied = false;
try {
    $auth->ownEnterprise(301, 99999);
} catch (DomainException $e) {
    $crossTenantDenied = ($e->getMessage() === 'ENTERPRISE_RESOURCE_DENIED');
}
verifyCase($crossTenantDenied, 'Cross-tenant access attempt strictly rejected with ENTERPRISE_RESOURCE_DENIED');

echo "ENTERPRISE AUTHORIZATION INTEGRITY: $passed/" . ($passed + $failed) . " PASSED" . PHP_EOL;
exit($failed > 0 ? 1 : 0);
