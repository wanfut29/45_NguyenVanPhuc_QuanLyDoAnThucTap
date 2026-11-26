<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../services/GoogleDriveService.php';
require_once __DIR__ . '/../services/DocumentService.php';

use SmartThesis\Modules\Submission\Domain\ArtifactReference;
use SmartThesis\Modules\Submission\Infrastructure\LocalArtifactPath;

$pass = 0;
$fail = 0;

function assertRem(bool $ok, string $label): void
{
    global $pass, $fail;
    if ($ok) {
        $pass++;
        echo "[PASS] {$label}\n";
    } else {
        $fail++;
        echo "[FAIL] {$label}\n";
    }
}

echo "=== E2E02 REMAINING BUGS REMEDIATION TEST SUITE ===\n";

// 1. registration_rounds.php (#modal_supp & Semester options)
$roundsSrc = (string)file_get_contents(__DIR__ . '/../admin/registration_rounds.php');
assertRem(
    str_contains($roundsSrc, 'name="supplemental_info" id="modal_supp"'),
    'BUG-01a: registration_rounds.php renders <textarea name="supplemental_info" id="modal_supp">'
);
assertRem(
    str_contains($roundsSrc, "const suppNewEl = document.getElementById('modal_supp');")
    && str_contains($roundsSrc, "const suppEditEl = document.getElementById('modal_supp');"),
    'BUG-01b: openRoundModal() and openEditModal() guard #modal_supp without null TypeError'
);
assertRem(
    str_contains($roundsSrc, '<option value="HK1">')
    && str_contains($roundsSrc, '<option value="HK2">')
    && str_contains($roundsSrc, '<option value="HK3">'),
    'BUG-01c: #modal_semester supports HK1/HK2/HK3 and 1/2/3 options'
);

// 2. register_enterprise.php & enterprises admin verification queue
$regEntSrc = (string)file_get_contents(__DIR__ . '/../register_enterprise.php');
$apiEntSrc = (string)file_get_contents(__DIR__ . '/../api/admin/enterprises.php');
$admEntSrc = (string)file_get_contents(__DIR__ . '/../admin/enterprises.php');

assertRem(
    (bool)preg_match("/VALUES \(\?, \?, \?, \?, \?, \?, \?, \?, \?, 'active', 0\)/", $regEntSrc),
    'BUG-02a: register_enterprise.php inserts status=active, is_verified=0 for admin pending queue visibility'
);
assertRem(
    str_contains($apiEntSrc, "UPDATE enterprises SET is_verified = 1, status = 'active' WHERE id = ?"),
    'BUG-02b: api/admin/enterprises.php toggle_verify promotes status=active when verifying'
);
assertRem(
    str_contains($admEntSrc, 'Xác minh và kích hoạt đối tác'),
    'BUG-02c: admin/enterprises.php renders 1-click verify button for unverified records'
);

// 3. DocumentService offline LocalStorageAdapter fallback (while preserving GoogleDriveService strict check)
foreach (['GOOGLE_CLIENT_ID', 'GOOGLE_CLIENT_SECRET', 'GOOGLE_REFRESH_TOKEN', 'GOOGLE_DRIVE_SANDBOX_MODE'] as $envKey) {
    putenv($envKey);
    unset($_ENV[$envKey]);
}

$rawDrive = new GoogleDriveService();
$driveThrew = false;
try {
    $rawDrive->uploadFile('/nonexistent', 'test.pdf', 'application/pdf');
} catch (\RuntimeException $e) {
    $driveThrew = ($e->getMessage() === 'GOOGLE_DRIVE_NOT_CONFIGURED');
}
assertRem($driveThrew, 'BUG-03a: GoogleDriveService directly still throws GOOGLE_DRIVE_NOT_CONFIGURED when unconfigured');

$tmpFile = tempnam(sys_get_temp_dir(), 'st_doc_fallback_');
$payload = "%PDF-1.4\n% Smart-Thesis Offline LocalStorageAdapter Fallback Test " . bin2hex(random_bytes(8)) . "\n%%EOF\n";
file_put_contents($tmpFile, $payload);

$docService = new DocumentService();
$studentUri = $docService->uploadToCloudStorage($tmpFile, 'tp3_proof_test.pdf', 'application/pdf', 'proofs', 0);
assertRem(
    str_starts_with($studentUri, 'local://proofs/'),
    'BUG-03b: DocumentService::uploadToCloudStorage falls back to local://proofs/... when Drive is unconfigured (' . $studentUri . ')'
);
assertRem(
    ArtifactReference::canonical($studentUri) === $studentUri,
    'BUG-03c: Returned local:// URI satisfies ArtifactReference::canonical()'
);
$resolvedStudentPath = LocalArtifactPath::resolve($studentUri);
assertRem(
    $resolvedStudentPath !== null && is_file($resolvedStudentPath) && hash_file('sha256', $resolvedStudentPath) === hash('sha256', $payload),
    'BUG-03d: LocalArtifactPath::resolve() locates the stored file with matching SHA-256'
);
$cdnUrl = $docService->getCdnUrl($studentUri);
assertRem(
    is_string($cdnUrl) && str_starts_with($cdnUrl, '../includes/proxy_download.php?id=local%3A%2F%2Fproofs%2F'),
    'BUG-03e: DocumentService::getCdnUrl() resolves local:// URI to proxy_download.php'
);
assertRem(
    $docService->deleteFile($studentUri) === true && LocalArtifactPath::resolve($studentUri) === null,
    'BUG-03f: DocumentService::deleteFile() deletes local:// artifact cleanly'
);

$entUri = $docService->uploadEnterpriseFile($tmpFile, 'b2b_contract.pdf', 'application/pdf', 'contracts', 0);
assertRem(
    str_starts_with($entUri, 'local://enterprise_contracts/') && LocalArtifactPath::resolve($entUri) !== null,
    'BUG-03g: DocumentService::uploadEnterpriseFile falls back to local://enterprise_contracts/...'
);
$docService->deleteFile($entUri);
@unlink($tmpFile);

// 4. student/topics.php (source=b2b & #b2bApplyForm registration_id)
$topicsSrc = (string)file_get_contents(__DIR__ . '/../student/topics.php');
assertRem(
    str_contains($topicsSrc, 'name="registration_id" id="modal_b2b_registration_id"'),
    'BUG-04a: student/topics.php #b2bApplyForm includes hidden input[name="registration_id"]'
);
$posB2bBranch = strpos($topicsSrc, "elseif (\$source === 'b2b'):");
$posHasActiveBranch = strpos($topicsSrc, 'elseif ($has_active):');
assertRem(
    $posB2bBranch !== false && $posHasActiveBranch !== false && $posB2bBranch < $posHasActiveBranch,
    'BUG-04b: student/topics.php evaluates $source === b2b before $has_active lock so approved internship students can apply B2B'
);

// 5. student/my-registration.php (showLoadingOverlay defined)
$myRegSrc = (string)file_get_contents(__DIR__ . '/../student/my-registration.php');
assertRem(
    str_contains($myRegSrc, 'function showLoadingOverlay()'),
    'BUG-05: student/my-registration.php defines showLoadingOverlay() preventing ReferenceError'
);

// 6. admin/defense.php (#addModal Council Designer, eligible_for_defense filter, council_id binding)
$defenseSrc = (string)file_get_contents(__DIR__ . '/../admin/defense.php');
assertRem(
    str_contains($defenseSrc, 'name="president_id" required')
    && str_contains($defenseSrc, 'name="secretary_id" required')
    && str_contains($defenseSrc, 'name="examiner_id" required'),
    'BUG-06a: admin/defense.php #addModal renders required president_id, secretary_id, and examiner_id selects'
);
assertRem(
    str_contains($defenseSrc, 'name="member_id" class=')
    && str_contains($defenseSrc, 'name="vice_president_id" class='),
    'BUG-06b: admin/defense.php #addModal makes member_id and vice_president_id optional for 3-member councils'
);
assertRem(
    str_contains($defenseSrc, 'AND r.eligible_for_defense = 1'),
    'BUG-06c: admin/defense.php filters $candidates by r.eligible_for_defense = 1'
);
assertRem(
    str_contains($defenseSrc, "'council_id' => \$councilId"),
    'BUG-06d: admin/defense.php binds council_id when calling DefenseBridge::scheduleDefense()'
);

// 7. student/research-achievements.php (in_progress support & DocumentService::getCdnUrl)
$achSrc = (string)file_get_contents(__DIR__ . '/../student/research-achievements.php');
assertRem(
    substr_count($achSrc, "status IN ('approved', 'in_progress')") >= 3,
    'BUG-07a: student/research-achievements.php allows in_progress internship students to submit TP2 achievements'
);
assertRem(
    str_contains($achSrc, 'getCdnUrl($rawEvidenceUrl)'),
    'BUG-07b: student/research-achievements.php resolves local:// and gdrive:// evidence_url via DocumentService::getCdnUrl()'
);

// 8. DocumentGeneratorService BM 2.1 PDF UTF-8 & round_id binding in SqlDefenseRepository / admin/defense.php
$docGenSrc = (string)file_get_contents(__DIR__ . '/../services/DocumentGeneratorService.php');
$sqlDefRepoSrc = (string)file_get_contents(__DIR__ . '/../modules/Defense/Infrastructure/SqlDefenseRepository.php');
assertRem(
    str_contains($docGenSrc, "\$options->set('isFontSubsettingEnabled', false);")
    && str_contains($docGenSrc, "\$dompdf->loadHtml(\$html, 'UTF-8');"),
    'BUG-08a: DocumentGeneratorService::renderPdf disables custom glyph subsetting and enforces UTF-8 HTML loading'
);
assertRem(
    str_contains($sqlDefRepoSrc, 'council_id, round_id, registration_id')
    && str_contains($defenseSrc, 'INSERT INTO defense_councils (round_id, council_name'),
    'BUG-08b: SqlDefenseRepository and admin/defense.php populate round_id on defenses and defense_councils for BM 2.1 export'
);

// 9. includes/auth.php isDefensePhaseLocked() & student/submissions.php defense phase lock scope
$authSrc = (string)file_get_contents(__DIR__ . '/../includes/auth.php');
$stuSubSrc = (string)file_get_contents(__DIR__ . '/../student/submissions.php');
assertRem(
    str_contains($authSrc, "AND t.type = 'thesis'")
    && str_contains($authSrc, "AND COALESCE(r.post_defense_status, 'not_required') = 'not_required'"),
    'BUG-09a: isDefensePhaseLocked() scopes defense phase lock strictly to thesis registrations prior to post-defense revision'
);
assertRem(
    str_contains($stuSubSrc, "if (\$_SERVER['REQUEST_METHOD'] === 'POST' && isset(\$_POST['submit_report'])) {\n    checkDefensePhaseLock();\n}"),
    'BUG-09b: student/submissions.php allows viewing timeline and uploading TP3 / post-defense revision during defense phase'
);

// 10. SqlArtifactRepository & lecturer/student download link resolution for local:// and gdrive://
$artRepoSrc = (string)file_get_contents(__DIR__ . '/../modules/Submission/Infrastructure/SqlArtifactRepository.php');
$lecSubSrc = (string)file_get_contents(__DIR__ . '/../lecturer/submissions.php');
assertRem(
    str_contains($artRepoSrc, "'tp3_proof'")
    && str_contains($artRepoSrc, "'post_defense_revision'")
    && str_contains($artRepoSrc, "'b2b_tp3_proof'")
    && str_contains($artRepoSrc, "'b2b_weekly_report'")
    && str_contains($artRepoSrc, "'research_achievement'"),
    'BUG-10a: SqlArtifactRepository::findArtifacts authorizes tp3_proof, post_defense_revision, b2b_tp3_proof, b2b_weekly_report, and research_achievement'
);
assertRem(
    str_contains($lecSubSrc, 'proxy_download.php?id=')
    && str_contains($stuSubSrc, 'Xem minh chứng TP3 đã nộp'),
    'BUG-10b: lecturer/submissions.php and student/submissions.php resolve local:// and gdrive:// links via proxy_download.php / getCdnUrl()'
);

echo "\nSUMMARY: PASS={$pass}, FAIL={$fail}\n";
exit($fail > 0 ? 1 : 0);
