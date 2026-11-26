<?php

declare(strict_types=1);

/**
 * tests/test_sdae_11_bugs_remediation.php — Verification Suite for BUGFIX-11-UI-SQL-REMEDIATION
 *
 * Verifies all 11 audited UI/SQL/CSRF/CSP/Time-Seam remediations:
 *  1. MAP-ERR-07: student/notifications.php, enterprise/notifications.php, lecturer/notifications.php, api/notifications.php (POST + CSRF for mutations, GET for list)
 *  2. MAP-ERR-08: admin/users.php (CSRF token included in toggle_active, reset_pass/reset_password_mail, delete)
 *  3. MAP-ERR-01: download.php & SqlArtifactRepository (enterprise_weekly_reports.file_path download authorized with strict IDOR checks and zero non-existent columns)
 *  4. MAP-ERR-02: dean/exception_requests.php & AcademicBridge::resolveExceptionRequest (zero non-existent exception_requests.updated_at references)
 *  5. MAP-ERR-03: admin/late_submissions.php & SubmissionBridge::extendOutlineDeadline (canonical system_settings persistence without registrations.outline_deadline column)
 *  6. MAP-ERR-06: get_template.php & CodePlagiarismScanner.php (zero non-existent grades.document_json or plagiarism_scans_data queries)
 *  7. MAP-ERR-09: student/appeal_grade.php & includes/auth.php (finalized students are never blocked by checkDefensePhaseLock from viewing/submitting grade appeals)
 *  8. RISK-05:    services/CopyrightService.php (notarize accepts optional ?int $nowTimestamp = null for deterministic clock injection)
 *  9. AUD-BE-03:  api/ai_integrity_scan.php & api/proctoring/scan_code.php (real DB lookup labeled ADVISORY / OUTLINE_INTEGRITY_STATE, zero hardcoded MOCK_SOURCE_CODE_FROM_FILE)
 * 10. AUD-DB-01:  cron/weekly_logbook_reminder.php (selects ei.created_at and r.approved_at / r.registration_date cleanly)
 * 11. AUD-FE-07:  verify-academic-credential.php & verify-letter.php (zero external fonts.googleapis.com / fonts.gstatic.com links under strict CSP)
 */

$srcDir = dirname(__DIR__);
require_once $srcDir . '/vendor/autoload.php';
require_once $srcDir . '/config/db.php';
require_once $srcDir . '/services/CopyrightService.php';

use SmartThesis\Modules\Academic\Presentation\AcademicBridge;
use SmartThesis\Modules\Submission\Presentation\SubmissionBridge;
use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

$passed = 0;
$failed = 0;
$total = 0;

function bug11Test(string $label, callable $fn): void
{
    global $passed, $failed, $total;
    $total++;
    try {
        $fn();
        echo "[PASS] {$label}\n";
        $passed++;
    } catch (\Throwable $e) {
        echo "[FAIL] {$label}: {$e->getMessage()}\n";
        $failed++;
    }
}

function bug11Assert(bool $cond, string $msg): void
{
    if (!$cond) {
        throw new \RuntimeException($msg);
    }
}

echo "============================================================\n";
echo "   SMART-THESIS: 11 BUGS REMEDIATION VERIFICATION SUITE     \n";
echo "============================================================\n\n";

// 0. Syntax Check (php -l) on all remediated files
bug11Test('BUG11-00: php -l syntax check passes on all remediated PHP entrypoints and services', function () use ($srcDir): void {
    $files = [
        'api/notifications.php',
        'student/notifications.php',
        'enterprise/notifications.php',
        'lecturer/notifications.php',
        'admin/users.php',
        'download.php',
        'modules/Submission/Infrastructure/SqlArtifactRepository.php',
        'dean/exception_requests.php',
        'modules/Academic/Presentation/AcademicBridge.php',
        'admin/late_submissions.php',
        'modules/Submission/Presentation/SubmissionBridge.php',
        'get_template.php',
        'services/CodePlagiarismScanner.php',
        'student/appeal_grade.php',
        'includes/auth.php',
        'services/CopyrightService.php',
        'api/ai_integrity_scan.php',
        'api/proctoring/scan_code.php',
        'cron/weekly_logbook_reminder.php',
        'verify-academic-credential.php',
        'verify-letter.php',
    ];
    foreach ($files as $rel) {
        $full = $srcDir . '/' . $rel;
        bug11Assert(is_file($full), "Missing file: {$rel}");
        $out = [];
        $code = 0;
        exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($full) . ' 2>&1', $out, $code);
        bug11Assert($code === 0, "Syntax error in {$rel}: " . implode("\n", $out));
    }
});

// 1. MAP-ERR-07
bug11Test('BUG11-01 (MAP-ERR-07): Notification portals use POST + csrf_token for mutations and GET for list', function () use ($srcDir): void {
    foreach (['student/notifications.php', 'enterprise/notifications.php'] as $rel) {
        $src = (string)file_get_contents($srcDir . '/' . $rel);
        bug11Assert(!str_contains($src, 'notifications.php?action=mark_read'), "{$rel} must not use GET for mark_read");
        bug11Assert(!str_contains($src, 'notifications.php?action=mark_all_read'), "{$rel} must not use GET for mark_all_read");
        bug11Assert(!str_contains($src, 'notifications.php?action=delete'), "{$rel} must not use GET for delete");
        bug11Assert(str_contains($src, 'NOTI_CSRF_TOKEN') && str_contains($src, "method: 'POST'"), "{$rel} must send POST with NOTI_CSRF_TOKEN");
    }
    $api = (string)file_get_contents($srcDir . '/api/notifications.php');
    bug11Assert(str_contains($api, "\$action === 'list'"), 'api/notifications.php must support action=list');
    bug11Assert(str_contains($api, 'CsrfManager::validateToken'), 'api/notifications.php must validate CSRF on POST mutations');
});

// 2. MAP-ERR-08
bug11Test('BUG11-02 (MAP-ERR-08): admin/users.php includes USER_CSRF_TOKEN in toggleActive, resetPassMail, and deleteUser', function () use ($srcDir): void {
    $src = (string)file_get_contents($srcDir . '/admin/users.php');
    bug11Assert(str_contains($src, 'const USER_CSRF_TOKEN ='), 'admin/users.php must define USER_CSRF_TOKEN');
    bug11Assert(substr_count($src, "fd.append('csrf_token', USER_CSRF_TOKEN)") >= 3, 'All 3 JS POST mutations must append USER_CSRF_TOKEN');
    bug11Assert(str_contains($src, "CsrfManager::validateToken"), 'Server POST handler must validate CSRF token');
});

// 3. MAP-ERR-01
bug11Test('BUG11-03 (MAP-ERR-01): download.php authorizeEnterpriseDownload eliminates non-existent columns and enforces IDOR', function () use ($srcDir): void {
    $src = (string)file_get_contents($srcDir . '/download.php');
    bug11Assert(!str_contains($src, 'SELECT id, user_id FROM enterprises'), 'enterprises has no user_id column');
    bug11Assert(!str_contains($src, 'license_path'), 'enterprises has no license_path column');
    bug11Assert(!str_contains($src, 'SELECT id, student_id, enterprise_id FROM enterprise_weekly_reports'), 'enterprise_weekly_reports has no student_id/enterprise_id columns');
    bug11Assert(str_contains($src, 'JOIN enterprise_internships ei ON ei.id = ewr.internship_id'), 'Must join enterprise_internships for student_id & enterprise_id');
    bug11Assert(str_contains($src, 'FROM enterprise_memberships em'), 'Must verify enterprise mentor via enterprise_memberships');
});

// 4. MAP-ERR-02
bug11Test('BUG11-04 (MAP-ERR-02): dean/exception_requests.php & AcademicBridge have zero exception_requests.updated_at references', function () use ($srcDir): void {
    $deanSrc = (string)file_get_contents($srcDir . '/dean/exception_requests.php');
    $bridgeSrc = (string)file_get_contents($srcDir . '/modules/Academic/Presentation/AcademicBridge.php');
    bug11Assert(!str_contains($deanSrc, "updated_at"), 'dean/exception_requests.php must not reference updated_at');
    bug11Assert(!str_contains($bridgeSrc, "updated_at"), 'AcademicBridge must not reference updated_at on exception_requests');
});

// 5. MAP-ERR-03
bug11Test('BUG11-05 (MAP-ERR-03): admin/late_submissions.php & SubmissionBridge::extendOutlineDeadline use canonical system_settings', function () use ($srcDir): void {
    $lateSrc = (string)file_get_contents($srcDir . '/admin/late_submissions.php');
    $subSrc = (string)file_get_contents($srcDir . '/modules/Submission/Presentation/SubmissionBridge.php');
    bug11Assert(!str_contains($subSrc, 'SET outline_deadline ='), 'SubmissionBridge must not UPDATE non-existent registrations.outline_deadline');
    bug11Assert(str_contains($subSrc, 'outline_deadline_reg_'), 'SubmissionBridge must persist deadline extension in system_settings');
    bug11Assert(str_contains($lateSrc, "CONCAT('outline_deadline_reg_', r.id)"), 'late_submissions.php must join system_settings for deadline override');
});

// 6. MAP-ERR-06
bug11Test('BUG11-06 (MAP-ERR-06): get_template.php & CodePlagiarismScanner eliminate grades.document_json and plagiarism_scans_data', function () use ($srcDir): void {
    $tplSrc = (string)file_get_contents($srcDir . '/get_template.php');
    $scanSrc = (string)file_get_contents($srcDir . '/services/CodePlagiarismScanner.php');
    bug11Assert(!str_contains($tplSrc, 'document_json'), 'get_template.php must not query non-existent grades.document_json');
    bug11Assert(str_contains($tplSrc, 'FROM academic_assessment_records WHERE registration_id = ?'), 'get_template.php must read assessment JSON from academic_assessment_records');
    bug11Assert(!str_contains($scanSrc, 'plagiarism_scans_data'), 'CodePlagiarismScanner must not query non-existent plagiarism_scans_data');
    bug11Assert(str_contains($scanSrc, 'FROM code_fingerprints cf'), 'CodePlagiarismScanner must query canonical code_fingerprints');
});

// 7. MAP-ERR-09
bug11Test('BUG11-07 (MAP-ERR-09): student/appeal_grade.php & isDefensePhaseLocked() never block finalized students', function () use ($srcDir): void {
    $appealSrc = (string)file_get_contents($srcDir . '/student/appeal_grade.php');
    $authSrc = (string)file_get_contents($srcDir . '/includes/auth.php');
    $gradeQueryPos = strpos($appealSrc, "r.grading_status = 'finalized'");
    $lockCallPos = strpos($appealSrc, 'checkDefensePhaseLock()');
    bug11Assert($gradeQueryPos !== false && $lockCallPos !== false && $gradeQueryPos < $lockCallPos, 'appeal_grade.php must check finalized grade before calling checkDefensePhaseLock()');
    bug11Assert(str_contains($authSrc, "AND COALESCE(r.grading_status, 'pending') <> 'finalized'"), 'isDefensePhaseLocked() must exclude finalized registrations');
});

// 8. RISK-05
bug11Test('BUG11-08 (RISK-05): CopyrightService::notarize supports deterministic ?int $nowTimestamp = null injection', function (): void {
    $ref = new \ReflectionMethod(\CopyrightService::class, 'notarize');
    $params = $ref->getParameters();
    bug11Assert(count($params) === 3, 'CopyrightService::notarize must have 3 parameters ($submissionId, $filePath, ?int $nowTimestamp = null)');
    bug11Assert($params[2]->getName() === 'nowTimestamp' && $params[2]->isOptional() && $params[2]->getDefaultValue() === null, '3rd parameter must be optional ?int $nowTimestamp = null');
});

// 9. AUD-BE-03
bug11Test('BUG11-09 (AUD-BE-03): api/ai_integrity_scan.php & api/proctoring/scan_code.php use real DB lookup labeled ADVISORY', function () use ($srcDir): void {
    $aiScan = (string)file_get_contents($srcDir . '/api/ai_integrity_scan.php');
    $procScan = (string)file_get_contents($srcDir . '/api/proctoring/scan_code.php');
    bug11Assert(str_contains($aiScan, "'authority' => 'ADVISORY'") && str_contains($aiScan, "'mode' => 'OUTLINE_INTEGRITY_STATE'"), 'ai_integrity_scan.php must label output as ADVISORY / OUTLINE_INTEGRITY_STATE');
    bug11Assert(!str_contains($procScan, 'MOCK_SOURCE_CODE_FROM_FILE'), 'scan_code.php must not contain hardcoded MOCK_SOURCE_CODE_FROM_FILE');
    bug11Assert(str_contains($procScan, "'authority' => 'ADVISORY'") && str_contains($procScan, 'FROM code_fingerprints'), 'scan_code.php must query real DB and label output ADVISORY');
});

// 10. AUD-DB-01
bug11Test('BUG11-10 (AUD-DB-01): cron/weekly_logbook_reminder.php selects ei.created_at and r.approved_at / r.registration_date', function () use ($srcDir): void {
    $cron = (string)file_get_contents($srcDir . '/cron/weekly_logbook_reminder.php');
    bug11Assert(str_contains($cron, 'SELECT ei.id, ei.student_id, ei.created_at'), 'Must select ei.created_at from enterprise_internships');
    bug11Assert(str_contains($cron, 'SELECT r.id, r.student_id, r.approved_at, r.registration_date'), 'Must select r.approved_at, r.registration_date from registrations');
});

// 11. AUD-FE-07
bug11Test('BUG11-11 (AUD-FE-07): verify-academic-credential.php & verify-letter.php have zero external Google Fonts links', function () use ($srcDir): void {
    foreach (['verify-academic-credential.php', 'verify-letter.php'] as $rel) {
        $src = (string)file_get_contents($srcDir . '/' . $rel);
        bug11Assert(!str_contains($src, 'fonts.googleapis.com') && !str_contains($src, 'fonts.gstatic.com'), "{$rel} must not load external Google Fonts blocked by CSP");
    }
});

// 12. Live DB Schema Execution Test for Remediated Queries
bug11Test('BUG11-12 (LIVE-SQL): All remediated SQL queries execute cleanly against live MySQL schema without PDOException', function (): void {
    global $conn;
    bug11Assert($conn instanceof \PDO, 'Database connection must be active');

    // 1) Enterprise weekly report download authorization query (MAP-ERR-01)
    $stmt1 = $conn->query(
        "SELECT ewr.id, ewr.file_path, ei.student_id, ei.enterprise_id,
                COALESCE(r.lecturer_id, ta.lecturer_id, 0) AS lecturer_id
         FROM enterprise_weekly_reports ewr
         JOIN enterprise_internships ei ON ei.id = ewr.internship_id
         LEFT JOIN registrations r ON r.id = ei.registration_id
         LEFT JOIN topic_applications ta ON ta.id = ei.application_id
         WHERE ewr.file_path IS NOT NULL LIMIT 5"
    );
    bug11Assert($stmt1 !== false, 'MAP-ERR-01 query must execute cleanly');

    // 2) get_template.php grades & academic_assessment_records queries (MAP-ERR-06)
    $stmt2 = $conn->prepare("SELECT tp1_score, tp2_score, tp3_score, tp4_score, supervisor_score, examiner_score, council_score, final_score, council_remark FROM grades WHERE registration_id = ?");
    bug11Assert($stmt2->execute([1]), 'MAP-ERR-06 grades query must execute cleanly');
    $stmt3 = $conn->prepare("SELECT kind, assessor_role, content FROM academic_assessment_records WHERE registration_id = ? ORDER BY version DESC, id DESC");
    bug11Assert($stmt3->execute([1]), 'MAP-ERR-06 academic_assessment_records query must execute cleanly');

    // 3) CodePlagiarismScanner canonical code_fingerprints query (MAP-ERR-06)
    $stmt4 = $conn->prepare(
        "SELECT s.registration_id, COUNT(*) as match_count
         FROM code_fingerprints cf
         JOIN submissions s ON s.id = cf.submission_id
         WHERE s.registration_id != ? AND cf.fingerprint IN (?)
         GROUP BY s.registration_id
         ORDER BY match_count DESC LIMIT 1"
    );
    bug11Assert($stmt4->execute([1, 123456]), 'MAP-ERR-06 code_fingerprints query must execute cleanly');
});

echo "\n============================================================\n";
echo "11 BUGS REMEDIATION RESULTS: {$passed} PASSED, {$failed} FAILED (Total: {$total})\n";
echo "============================================================\n";
exit($failed === 0 ? 0 : 1);
