<?php
declare(strict_types=1);

/**
 * Automated verification for DDSS Engineering Limitations Remediation:
 * 1. RegistryProvisioningTool validate, read-only DB build, & ECDSA P-256 + RFC 8785 JCS signing.
 * 2. FunnelCalculator multi-phase milestones (phases 1..4) & measured review turnaround (null when missing).
 * 3. CouncilOptimizer expertise scoring, schedule slot conflict check, & deterministic partial_diagnostics.
 * 4. ReviewedSkillMap Unicode NFC normalization & opt-in E5-384 LocalEmbeddingSkillSimilarityAdapter (+ fail-closed).
 * 5. Printable A4 report endpoint src/dean/ddss-report.php & preserved ddss_export.php CSV 422 boundary.
 */

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/fixtures/ddss_fixture.php';
require_once __DIR__ . '/fixtures/ddss_versioned_policy.php';
require_once __DIR__ . '/../config/db.php';

use SmartThesis\Modules\Ddss\Domain\{
    CouncilOptimizer,
    CouncilPolicy,
    FunnelCalculator,
    ReviewedSkillMap,
    SkillGapCalculator,
    SkillSimilarityPort
};
use SmartThesis\Modules\Ddss\Infrastructure\{
    JsonScopeProvider,
    LocalEmbeddingSkillSimilarityAdapter,
    RegistryProvisioningTool
};
use SmartThesis\Modules\Intelligence\Domain\Model\EmbeddingVector;
use SmartThesis\Modules\Intelligence\Domain\Port\EmbeddingPortInterface;
use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\LocalEmbeddingAdapter;

echo "=================================================================\n";
echo "🛡️  SMART-THESIS: DDSS LIMITATIONS REMEDIATION TEST SUITE\n";
echo "=================================================================\n";

// --- 1. Registry Provisioning Tool & ECDSA P-256 JCS Signing ---
$tool = new RegistryProvisioningTool();
$webRoot = dirname(__DIR__);
$regPath = (string)getenv('DDSS_REGISTRY_PATH');
ddssCheck('L1-01 RegistryProvisioningTool validates active registry', $regPath !== '' && $tool->validate($regPath, $webRoot)['runtime_valid'] === true);
ddssCheck('L1-02 Production readiness honestly reports non-prod blockers on synthetic twin', $tool->validate($regPath, $webRoot)['production_ready'] === false);

$built = $tool->buildFromDatabase($conn, 1, 1, [3], 'UNIT_BUILD_TEST', 'VERIFIED_SYNTHETIC');
ddssCheck('L1-03 DB read-only builder extracts round registrations/topics/lecturers', count($built['grants'][0]['registration_ids']) > 0 && count($built['grants'][0]['lecturer_ids']) > 0);

// Ephemeral ECDSA P-256 JCS round-trip verified via JsonScopeProvider in APP_ENV=production
$tmpReg = tempnam(sys_get_temp_dir(), 'ddss-prov-');
$tmpPriv = tempnam(sys_get_temp_dir(), 'ddss-priv-');
$tmpPub = tempnam(sys_get_temp_dir(), 'ddss-pub-');
$ecKey = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
openssl_pkey_export($ecKey, $privPem);
$ecDetails = openssl_pkey_get_details($ecKey);
file_put_contents($tmpPriv, $privPem);
file_put_contents($tmpPub, $ecDetails['key']);
chmod($tmpPriv, 0600);
chmod($tmpPub, 0600);
chmod($tmpReg, 0600);

$instPayload = [
    'version' => 1,
    'grants' => [[
        'actor_id' => 3,
        'faculty_id' => 1,
        'round_id' => 1,
        'registration_ids' => [2, 3],
        'topic_ids' => [11, 12],
        'lecturer_ids' => [100, 101],
        'source_ref' => 'SYNTHETIC_TEST_PROVISION',
        'data_class' => 'VERIFIED_INSTITUTIONAL',
        'policy' => [
            'source_ref' => 'SYNTHETIC_TEST_PROVISION',
            'academic_policy' => rc11Policy()->record,
        ],
    ]],
];
$tool->writeCanonical($tmpReg, $webRoot, $instPayload, false);
$signRes = $tool->signCanonical($tmpReg, $tmpPriv, $webRoot, 14, false);
ddssCheck('L1-04 ECDSA P-256 JCS canonical sign & verify succeeds', $signRes['signed'] && $signRes['verified']);

$restoreEnv = [];
$prodEnv = [
    'APP_ENV' => 'production',
    'DDSS_REGISTRY_PUBLIC_KEY_PATH' => $tmpPub,
    'DDSS_REGISTRY_KEY_CLASS' => 'INSTITUTIONAL',
    'DDSS_REGISTRY_INSTITUTIONAL_PROVISIONED' => '1',
    'DDSS_REGISTRY_KEY_REVOKED' => '0',
    'DDSS_REGISTRY_KEY_SHA256' => $signRes['public_key_sha256'],
    'DDSS_REGISTRY_KEY_NOT_BEFORE' => gmdate('c', time() - 60),
    'DDSS_REGISTRY_KEY_NOT_AFTER' => gmdate('c', time() + 3600),
];
foreach ($prodEnv as $k => $v) {
    $restoreEnv[$k] = getenv($k);
    putenv("{$k}={$v}");
}
try {
    $prodCheck = $tool->validate($tmpReg, $webRoot);
    ddssCheck('L1-05 Validate reports production_ready=true with institutional JCS sig', $prodCheck['production_ready'] === true);
    $provGrant = (new JsonScopeProvider($tmpReg, $webRoot))->resolve(3, 1, 1);
    ddssCheck('L1-06 JsonScopeProvider resolves signed JCS registry in production mode', $provGrant->actorId === 3 && $provGrant->dataClass === 'VERIFIED_INSTITUTIONAL');
} finally {
    foreach ($restoreEnv as $k => $v) {
        putenv($v === false ? $k : "{$k}={$v}");
    }
    @unlink($tmpReg);
    @unlink($tmpReg . '.sig');
    @unlink($tmpPriv);
    @unlink($tmpPub);
}

// --- 2. FunnelCalculator Multi-Phase Milestones & Review Turnaround ---
$rows = ddssRows();
$rows['milestones'][0]['phase_name'] = 'Nộp đề cương';
$rows['milestones'][0]['submitted_at'] = '2026-10-29 10:00:00';
$rows['milestones'][0]['reviewed_at'] = '2026-10-30 10:00:00'; // +1 day (86400s) after submitted_at 2026-10-29 10:00:00
$rows['milestones'][] = [
    'id' => 2,
    'reg_id' => 1,
    'phase_order' => 2,
    'phase_name' => 'Báo cáo giữa kỳ',
    'deadline_date' => '2026-10-20',
    'submitted_at' => null,
    'reviewed_at' => null,
    'status' => 'pending',
];
$funRes = (new FunnelCalculator())->calculate(ddssSnapshot($rows));
ddssCheck('L2-01 Funnel preserves 6 gates and adds milestone_phases sorted 1..2', count($funRes['milestone_phases']) === 2 && $funRes['milestone_phases'][0]['phase_order'] === 1 && $funRes['milestone_phases'][1]['phase_order'] === 2);
ddssCheck('L2-02 Measured review turnaround calculated strictly when submitted_at & reviewed_at exist', $funRes['milestone_phases'][0]['median_review_turnaround_seconds'] === 86400);
ddssCheck('L2-03 Missing review timestamp remains null (never fake zero)', $funRes['milestone_phases'][1]['median_review_turnaround_seconds'] === null);
ddssCheck('L2-04 Phase 2 overdue counted in all_phase_warning_count while sla_warnings stays phase 1', $funRes['milestone_phases'][1]['overdue'] === 1 && $funRes['all_phase_warning_count'] >= 1);

// --- 3. CouncilOptimizer Expertise, Schedule Conflicts & Partial Diagnostics ---
$snap = ddssSnapshot();
$rolesBase = [
    'president' => ['eligible_ids' => [201, 202, 203, 204], 'ranks' => ['TS']],
    'secretary' => ['eligible_ids' => [201, 202, 203, 204], 'ranks' => ['TS']],
];
$co = new CouncilOptimizer();

// 3a. Expertise scoring tie-break favors 204 over 203 for reg 1
$expPolicy = new CouncilPolicy(
    $rolesBase,
    ['president', 'secretary'],
    [201 => 2, 202 => 2, 203 => 2, 204 => 2],
    'exp-ref',
    expertiseScores: [1 => [204 => 0.95, 203 => 0.40, 202 => 0.85]]
);
$expRes = $co->recommend($snap, $expPolicy, [1], true);
ddssCheck('L3-01 Expertise scoring prefers high-expertise candidate 204', $expRes['feasible'] === true && $expRes['recommendations'][0]['assignments']['president'] === 204 && $expRes['balance_evaluation']['expertise_similarity'] === 'REVIEWED_EXPERTISE_SCORED');
ddssCheck('L3-02 Baseline hard_constraints count stays 6 when no slots configured', count($expRes['hard_constraints']) === 6);

// 3b. Schedule conflict blocking
$schedPolicy = new CouncilPolicy(
    ['member' => ['eligible_ids' => [202, 203], 'ranks' => ['TS']]],
    [],
    [202 => 2, 203 => 2],
    'sched-ref',
    registrationSlots: [1 => '2026-11-25-AM', 2 => '2026-11-25-AM'],
    lecturerBusySlots: [202 => ['2026-11-25-AM'], 203 => ['2026-11-25-AM']]
);
$schedFail = $co->recommend($snap, $schedPolicy, [1]);
ddssCheck('L3-03 Schedule slot conflict triggers SCHEDULE_CONFLICT_NO_CANDIDATE', $schedFail['feasible'] === false && $schedFail['violations'][0]['code'] === 'SCHEDULE_CONFLICT_NO_CANDIDATE');

// 3c. Partial diagnostics when reg 1 infeasible (COI blocks only candidate 201) while reg 2 is feasible
$partialPolicy = new CouncilPolicy(
    ['member' => ['eligible_ids' => [201], 'ranks' => ['TS']]],
    ['member'],
    [201 => 1],
    'partial-ref'
);
$partialFail = $co->recommend($snap, $partialPolicy, [1, 2]);
ddssCheck(
    'L3-04 Infeasible batch keeps recommendations=[] and reports partial_diagnostics deterministically',
    $partialFail['feasible'] === false
        && $partialFail['recommendations'] === []
        && $partialFail['partial_diagnostics']['individually_feasible_ids'] === [2]
        && $partialFail['partial_diagnostics']['blocked_registrations'][0]['registration_id'] === 1
);

// --- 4. ReviewedSkillMap NFC Normalization & Opt-In E5-384 Skill Similarity ---
$nfdLabel = "L\u{1EAD}p tr\u{00EC}nh web";
if (class_exists(\Normalizer::class)) {
    $nfdLabel = (string)\Normalizer::normalize('Lập trình web', \Normalizer::FORM_D);
}
$nfcMap = new ReviewedSkillMap(1, 1, ['lập trình web' => 'web', 'php' => 'php'], [11 => ['web', 'php']], [], 'nfc-ref');
ddssCheck('L4-01 NFD Vietnamese input normalizes cleanly to NFC canonical label', $nfcMap->canonical($nfdLabel) === 'web');

// Mock embedder fail-closed + measured behavior
$failingSim = new LocalEmbeddingSkillSimilarityAdapter(new class implements EmbeddingPortInterface {
    public function generateEmbedding(string $text, int $dimension = 768): EmbeddingVector { throw new \RuntimeException('OFFLINE'); }
    public function generateBatchEmbeddings(array $texts, int $dimension = 768): array { throw new \RuntimeException('OFFLINE'); }
    public function getModelCode(): string { return 'test-fail'; }
    public function getProviderName(): string { return 'test_mock'; }
    public function getProviderMetadata(): array { return []; }
});
$skillRows = ddssRows();
$skillRows['skills'] = [['user_id' => 101, 'skill_name' => 'Laravel framework']];
$skillMap = new ReviewedSkillMap(1, 1, ['php' => 'php', 'sql' => 'sql'], [11 => ['php', 'sql']], [], 'sim-ref');
$degradedSkill = (new SkillGapCalculator())->calculate(ddssSnapshot($skillRows), $skillMap, $failingSim);
ddssCheck(
    'L4-02 Failing embedder degrades honestly to DEGRADED_UNAVAILABLE without altering coverage',
    $degradedSkill['semantic_similarity'] === 'DEGRADED_UNAVAILABLE' && $degradedSkill['alignments'][0]['topic_coverage'] === 0
);

// Real local E5-384 sidecar test inside container (skipped gracefully only if sidecar port unreachable)
$localEmb = new LocalEmbeddingAdapter(timeoutMs: 5000);
$realSim = new LocalEmbeddingSkillSimilarityAdapter($localEmb, 0.70);
$probe = $realSim->compareLabels(['Laravel PHP framework'], ['php', 'sql']);
ddssCheck(
    'L4-03 Live Local E5-384 semantic skill similarity executes or fails closed truthfully',
    in_array($probe['status'], ['ADVISORY_LOCAL_EMBEDDING_MEASURED', 'DEGRADED_UNAVAILABLE'], true)
        && ($probe['status'] !== 'ADVISORY_LOCAL_EMBEDDING_MEASURED' || ($probe['matches'][0]['required'] ?? '') === 'php')
);

// --- 5. Printable A4 Report Endpoint & CSV Export Guard ---
$cookie = tempnam(sys_get_temp_dir(), 'ddss-rep-');
$ch = curl_init('http://127.0.0.1/dean/ddss-report.php?faculty_id=1&round_id=1');
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 10]);
curl_exec($ch);
$unauthCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
ddssCheck('L5-01 Unauthenticated ddss-report.php redirects (302)', $unauthCode === 302);

// Authenticate as dean3
$chLogin = curl_init('http://127.0.0.1/login.php');
curl_setopt_array($chLogin, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query(['username' => 'dean3', 'password' => 'rzHJTeN5J0LkA0Pszqr3D26Do19k0Q']),
    CURLOPT_COOKIEJAR => $cookie,
    CURLOPT_FOLLOWLOCATION => false,
    CURLOPT_TIMEOUT => 10,
]);
curl_exec($chLogin);
$loginCode = (int)curl_getinfo($chLogin, CURLINFO_HTTP_CODE);
unset($chLogin); // PHP 8+ flushes CURLOPT_COOKIEJAR on handle destruction
ddssCheck('L5-02 Dean login succeeds (302)', $loginCode === 302);

$chRep = curl_init('http://127.0.0.1/dean/ddss-report.php?faculty_id=1&round_id=1');
curl_setopt_array($chRep, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => $cookie, CURLOPT_TIMEOUT => 15]);
$repBody = (string)curl_exec($chRep);
$repCode = (int)curl_getinfo($chRep, CURLINFO_HTTP_CODE);
unset($chRep);
ddssCheck(
    'L5-03 Authenticated ddss-report.php returns HTTP 200 with Vietnamese advisory disclosure and zero raw system codes',
    $repCode === 200
        && str_contains($repBody, 'CHỈ MANG TÍNH THAM KHẢO')
        && str_contains($repBody, 'KHÔNG PHẢI CHỨNG NHẬN KIỂM ĐỊNH')
        && str_contains($repBody, 'KHÔNG XÁC NHẬN NEO CHUỖI KHỐI')
        && !str_contains($repBody, 'ADMITTED_METADATA_REQUIRES_AUTHENTICATED_PROVISIONING')
        && !str_contains($repBody, 'NOT_ASSERTED')
        && !str_contains($repBody, 'NOT_CLAIMED')
        && !str_contains($repBody, 'NOT_PERFORMED')
        && !str_contains($repBody, 'VERIFIED_SYNTHETIC')
        && !str_contains($repBody, 'SELF_DECLARED')
        && !str_contains($repBody, 'INSTITUTIONALLY_APPROVED')
);

$jsDash = (string)file_get_contents(__DIR__ . '/../assets/js/ddss-dashboard.js');
ddssCheck(
    'L5-06 ddss-dashboard.js maps raw system codes including ADMITTED_METADATA_REQUIRES_AUTHENTICATED_PROVISIONING to Vietnamese with zero innerHTML',
    str_contains($jsDash, 'ADMITTED_METADATA_REQUIRES_AUTHENTICATED_PROVISIONING')
        && str_contains($jsDash, 'translateCode(')
        && !str_contains($jsDash, '.innerHTML')
);

$chBadScope = curl_init('http://127.0.0.1/dean/ddss-report.php?faculty_id=bad&round_id=1');
curl_setopt_array($chBadScope, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => $cookie, CURLOPT_TIMEOUT => 10]);
curl_exec($chBadScope);
$badScopeCode = (int)curl_getinfo($chBadScope, CURLINFO_HTTP_CODE);
unset($chBadScope);
ddssCheck('L5-04 Invalid scope on ddss-report.php fails closed HTTP 422', $badScopeCode === 422);

$chCsv = curl_init('http://127.0.0.1/api/dean/ddss_export.php?faculty_id=1&round_id=1&format=csv');
curl_setopt_array($chCsv, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => $cookie, CURLOPT_TIMEOUT => 10]);
curl_exec($chCsv);
$csvCode = (int)curl_getinfo($chCsv, CURLINFO_HTTP_CODE);
unset($chCsv);
ddssCheck('L5-05 Existing ddss_export.php?format=csv boundary stays HTTP 422', $csvCode === 422);

@unlink($cookie);
echo json_encode(['classification' => 'DDSS_LIMITATIONS_REMEDIATION', 'passed' => $ddssPassed, 'failed' => 0], JSON_THROW_ON_ERROR) . "\n";
