<?php
declare(strict_types=1);

/**
 * tests/test_p0_p1_p2_remediation.php — Verification Suite for P0/P1/P2 Fixes
 *
 * Verifies:
 * - P0-1: student/profile.php separation from Electronic Academic Profile (INV-CORE-01)
 * - P0-2: CSRF enforcement & GET-to-POST hardening across remediated portals
 * - P1-1: Schema alignment (SubmissionBridge, late_submissions, AcademicBridge, cron, export)
 * - P1-2: Manual outline integrity clearance resolves outline review deadlock cleanly
 * - P2-1: SupervisionSupport repository constructor, IDOR check, and caller method signatures
 * - P2-2: process_mail_queue SMTP configuration resolution & SmtpService CRLF QUIT
 */

$rootDir = dirname(__DIR__);
require_once $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/services/SmtpService.php';

$passed = 0;
$failed = 0;
$total = 0;

function remTest(string $label, callable $fn): void
{
    global $passed, $failed, $total;
    $total++;
    try {
        $fn();
        echo "[PASS] {$label}\n";
        $passed++;
    } catch (Throwable $e) {
        echo "[FAIL] {$label}: {$e->getMessage()}\n";
        $failed++;
    }
}

function remAssert(bool $cond, string $msg): void
{
    if (!$cond) {
        throw new RuntimeException($msg);
    }
}

function remEq(mixed $expected, mixed $actual, string $msg): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($msg . ' (Expected: ' . var_export($expected, true) . ', Actual: ' . var_export($actual, true) . ')');
    }
}

echo "============================================================\n";
echo "   SMART-THESIS P0 / P1 / P2 REMEDIATION VERIFICATION\n";
echo "============================================================\n\n";

// -------------------------------------------------------------------------
// 1. P0 Static & Architectural Boundary Contracts
// -------------------------------------------------------------------------
remTest('P0-PROFILE-01: student/profile.php strictly decoupled from Electronic Academic Profile', function () use ($rootDir) {
    $src = (string)file_get_contents($rootDir . '/student/profile.php');
    remAssert(!str_contains($src, 'getElectronicAcademicProfile'), 'Must not fetch E-Profile in personal profile page');
    remAssert(!str_contains($src, 'Hồ sơ Học thuật Điện tử</title>'), 'Must not claim E-Profile title');
    remAssert(str_contains($src, 'Hồ sơ Cá nhân Sinh viên'), 'Must declare Personal Profile title');
    remAssert(str_contains($src, 'SELF_DECLARED'), 'Must explicitly label self-declared skills');
    remAssert(str_contains($src, 'e-profile.php'), 'Must link to institutional e-profile.php');
    remAssert(str_contains($src, 'Quyền riêng tư & Tìm kiếm Ứng viên'), 'Must preserve Candidate Discovery Privacy card');
    remAssert(str_contains($src, 'update_candidate_visibility'), 'Must preserve privacy opt-in POST handler');
    remAssert(str_contains($src, 'password_verify'), 'Must verify current password before updating password');
    remAssert(str_contains($src, 'CsrfManager::validateToken') && str_contains($src, 'CsrfManager::getFieldHtml'), 'Must use CsrfManager consistently');
});

remTest('P0-CSRF-01: Remediated pages enforce strict CSRF and have zero GET state mutations', function () use ($rootDir) {
    $files = [
        'student/my-registration.php',
        'admin/profile.php',
        'admin/allocation.php',
        'admin/announcements.php',
        'admin/registration_rounds.php',
        'admin/defense.php',
        'lecturer/topic_requests.php',
        'lecturer/topic_transfer_requests.php',
    ];
    foreach ($files as $rel) {
        $code = (string)file_get_contents($rootDir . '/' . $rel);
        remAssert(str_contains($code, 'CsrfManager::validateToken'), "{$rel} must invoke CsrfManager::validateToken");
        remAssert(!str_contains($code, "isset(\$_SESSION['csrf_token']) &&"), "{$rel} must not use fail-open CSRF guard");
    }

    $ann = (string)file_get_contents($rootDir . '/admin/announcements.php');
    remAssert(!str_contains($ann, "isset(\$_GET['delete_id'])"), 'announcements.php must not mutate on GET delete_id');
    remAssert(!str_contains($ann, "'danger'"), 'announcements.php must use valid notification enum warning/info');

    $rounds = (string)file_get_contents($rootDir . '/admin/registration_rounds.php');
    remAssert(!str_contains($rounds, "isset(\$_GET['notify_id'])"), 'registration_rounds.php must not mutate on GET notify_id');

    $def = (string)file_get_contents($rootDir . '/admin/defense.php');
    remAssert(!str_contains($def, "isset(\$_GET['delete_id'])"), 'defense.php must not cancel defense on GET delete_id');

    $alloc = (string)file_get_contents($rootDir . '/admin/allocation.php');
    remAssert(!str_contains($alloc, "isset(\$_GET['action']) && \$_GET['action'] === 'run_ai'"), 'allocation.php must require POST+CSRF for run_ai');

    $adminProf = (string)file_get_contents($rootDir . '/admin/profile.php');
    remAssert(str_contains($adminProf, 'password_verify'), 'admin/profile.php must verify current_password');
    remAssert(!str_contains($adminProf, "\$_SESSION['csrf_token']"), 'admin/profile.php must use CsrfManager::getFieldHtml');
});

// -------------------------------------------------------------------------
// 2. P1 Schema Alignment Contracts
// -------------------------------------------------------------------------
remTest('P1-SCHEMA-01: Non-existent column queries eliminated across bridges, crons, and exports', function () use ($rootDir) {
    $subBridge = (string)file_get_contents($rootDir . '/modules/Submission/Presentation/SubmissionBridge.php');
    remAssert(!str_contains($subBridge, 'SET outline_deadline ='), 'registrations has no outline_deadline column');
    remAssert(!str_contains($subBridge, 'student_id, title FROM registrations'), 'registrations has no title column');
    remAssert(str_contains($subBridge, 'outline_deadline_reg_'), 'SubmissionBridge must store deadline override in system_settings');

    $late = (string)file_get_contents($rootDir . '/admin/late_submissions.php');
    remAssert(str_contains($late, "outline_status IN ('none', 'pending')"), 'late_submissions.php must cover unsubmitted & pending outlines');
    remAssert(str_contains($late, 'outline_deadline_reg_'), 'late_submissions.php must join system_settings for deadline override');

    $acad = (string)file_get_contents($rootDir . '/modules/Academic/Presentation/AcademicBridge.php');
    remAssert(!str_contains($acad, 'updated_at = NOW()'), 'exception_requests has no updated_at column');
    remAssert(str_contains($acad, 'FOR UPDATE'), 'resolveExceptionRequest must lock exception_requests row');

    $cronLog = (string)file_get_contents($rootDir . '/cron/weekly_logbook_reminder.php');
    remAssert(str_contains($cronLog, "PHP_SAPI !== 'cli'"), 'weekly_logbook_reminder.php must block HTTP execution');
    remAssert(!str_contains($cronLog, "\$r['created_at']"), 'registrations has no created_at column');
    remAssert(str_contains($cronLog, 'r.registration_date'), 'weekly_logbook_reminder.php must use registration_date');

    $exp = (string)file_get_contents($rootDir . '/admin/export_student_profile.php');
    remAssert(!str_contains($exp, "\$r['content']"), 'enterprise_weekly_reports has no content column');
    remAssert(str_contains($exp, 'report_paper') && str_contains($exp, 'report_product'), 'export_student_profile.php must render report_paper/report_product');
    remAssert(!str_contains($exp, 'Xác thực TSA Verified & Digital Signature'), 'export_student_profile.php must not assert unverified TSA claim');
});

// -------------------------------------------------------------------------
// 3. P2 Mail/SMTP & SupervisionSupport Static + Socket Checks
// -------------------------------------------------------------------------
remTest('P2-SMTP-01: process_mail_queue avoids undefined SMTP_USER constant and SmtpService sends CRLF QUIT', function () use ($rootDir) {
    $queue = (string)file_get_contents($rootDir . '/cron/process_mail_queue.php');
    remAssert(str_contains($queue, "PHP_SAPI !== 'cli'"), 'process_mail_queue.php must enforce CLI only');
    remAssert(str_contains($queue, 'SmtpService::configuration()'), 'process_mail_queue.php must fetch From address from SmtpService::configuration()');
    remAssert(!str_contains($queue, 'SMTP_USER .'), 'process_mail_queue.php must not reference undefined SMTP_USER constant');

    $pair = @stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
    remAssert(is_array($pair) && count($pair) === 2, 'stream_socket_pair required for QUIT frame check');
    SmtpService::closeConnection($pair[0]);
    stream_set_timeout($pair[1], 1);
    $sent = stream_get_contents($pair[1]);
    fclose($pair[1]);
    remEq("QUIT\r\n", $sent, 'SmtpService::closeConnection must send actual CRLF after QUIT');
});

remTest('P2-SUPPORT-01: lecturer & dean support pages match SqlSupervisionSupportRepository signatures', function () use ($rootDir) {
    $lec = (string)file_get_contents($rootDir . '/lecturer/support-requests.php');
    remAssert(!str_contains($lec, 'submitCaseExplanation('), 'lecturer/support-requests.php must call submitLecturerExplanation');
    remAssert(str_contains($lec, "replyToContactRequest(\$recordId, \$lecturerId, 'lecturer', \$replyMessage)"), 'lecturer/support-requests.php must pass actorRole to replyToContactRequest');

    $dean = (string)file_get_contents($rootDir . '/dean/support-cases.php');
    remAssert(!str_contains($dean, 'assignCaseHandler('), 'dean/support-cases.php must call assignSupportCaseHandler');
    remAssert(!str_contains($dean, 'resolveCase('), 'dean/support-cases.php must call resolveSupportCase');
    remAssert(str_contains($dean, 'assignSupportCaseHandler($caseRecordId, $deanId, $handlerId)'), 'dean/support-cases.php must pass assigner then handler');

    $repoCode = (string)file_get_contents($rootDir . '/modules/SupervisionSupport/Infrastructure/SqlSupervisionSupportRepository.php');
    remAssert(str_contains($repoCode, 'public function __construct(?\PDO $pdo = null)'), 'Repository constructor must accept ?PDO');
});

// -------------------------------------------------------------------------
// 4. DB Integration Tests (runs against MySQL inside container)
// -------------------------------------------------------------------------
$dbAvailable = false;
try {
    require_once $rootDir . '/config/db.php';
    global $conn;
    if (isset($conn) && $conn instanceof PDO) {
        $conn->query('SELECT 1');
        $dbAvailable = true;
    }
} catch (Throwable $e) {
    $dbAvailable = false;
}

if (!$dbAvailable) {
    fwrite(STDERR, "[FAIL] Database connection unavailable — run inside st-twin-web-20261102 container after sync_workspaces.sh.\n");
    echo "\nSUMMARY: {$passed} PASSED, " . ($failed + 1) . " FAILED\n";
    exit(1);
}

use SmartThesis\Modules\Academic\Presentation\AcademicBridge;
use SmartThesis\Modules\Submission\Presentation\SubmissionBridge;
use SmartThesis\Modules\Submission\Infrastructure\SqlSubmissionRepository;
use SmartThesis\Modules\SupervisionSupport\Infrastructure\SqlSupervisionSupportRepository;

$cleanupIds = ['users' => [], 'topics' => [], 'registrations' => [], 'exception_requests' => [], 'settings' => [], 'records' => []];

try {
    $suffix = bin2hex(random_bytes(4));
    $passHash = password_hash('SecretPass123!', PASSWORD_DEFAULT);

    // Seed isolated synthetic student, supervisor, other lecturer, dean, topic, registration
    execute("INSERT INTO users (username, password, full_name, email, role, gpa, thesis_eligible, is_active, is_deleted, account_status) VALUES (?, ?, ?, ?, 'student', 3.40, 0, 1, 0, 'active')",
        ['rem_sv_' . $suffix, $passHash, 'SV Kiem Thu', 'rem_sv_' . $suffix . '@test.local']);
    $studentId = (int)$conn->lastInsertId();
    $cleanupIds['users'][] = $studentId;

    execute("INSERT INTO users (username, password, full_name, email, role, is_active, is_deleted, account_status) VALUES (?, ?, ?, ?, 'lecturer', 1, 0, 'active')",
        ['rem_gv_' . $suffix, $passHash, 'GV Huong Dan', 'rem_gv_' . $suffix . '@test.local']);
    $lecturerId = (int)$conn->lastInsertId();
    $cleanupIds['users'][] = $lecturerId;

    execute("INSERT INTO users (username, password, full_name, email, role, is_active, is_deleted, account_status) VALUES (?, ?, ?, ?, 'lecturer', 1, 0, 'active')",
        ['rem_other_' . $suffix, $passHash, 'GV Khac', 'rem_other_' . $suffix . '@test.local']);
    $otherLecturerId = (int)$conn->lastInsertId();
    $cleanupIds['users'][] = $otherLecturerId;

    execute("INSERT INTO users (username, password, full_name, email, role, is_active, is_deleted, account_status) VALUES (?, ?, ?, ?, 'dean', 1, 0, 'active')",
        ['rem_dean_' . $suffix, $passHash, 'Truong Khoa', 'rem_dean_' . $suffix . '@test.local']);
    $deanId = (int)$conn->lastInsertId();
    $cleanupIds['users'][] = $deanId;

    execute("INSERT INTO topics (title, description, lecturer_id, type, max_slots, approval_status) VALUES (?, 'Mo ta test', ?, 'thesis', 2, 'approved')",
        ['De tai test P0-P2 ' . $suffix, $lecturerId]);
    $topicId = (int)$conn->lastInsertId();
    $cleanupIds['topics'][] = $topicId;

    $validHash = hash('sha256', 'synthetic-outline-' . $suffix);
    execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, status, outline_file, outline_status, plagiarism_status, plagiarism_score, outline_content_hash, registration_date)
             VALUES (?, ?, ?, 'approved', 'local://test_outline.pdf', 'pending', 'pending', NULL, ?, NOW())",
        [$studentId, $topicId, $lecturerId, $validHash]);
    $regId = (int)$conn->lastInsertId();
    $cleanupIds['registrations'][] = $regId;

    remTest('P1-OUTLINE-DB: ClearOutlineIntegrity unblocks ReviewOutline without fabricating plagiarism_score', function () use ($regId, $lecturerId, $otherLecturerId, $validHash) {
        // Pending outline still blocked by ReviewOutline
        $blocked = SubmissionBridge::reviewOutline($regId, $lecturerId, 'approve');
        remAssert($blocked->isFailure() && $blocked->getErrorCode() === 'INTEGRITY_PENDING', 'ReviewOutline must block pending outline before clearance');

        // Foreign lecturer denied (IDOR)
        $idor = SubmissionBridge::clearOutlineIntegrity($regId, $otherLecturerId, 'Unauthorized test', false);
        remAssert($idor->isFailure(), 'Non-assigned lecturer must be denied manual integrity clearance');

        // Owner lecturer clears integrity
        $cleared = SubmissionBridge::clearOutlineIntegrity($regId, $lecturerId, 'Da kiem tra truc tiep ban PDF.', false);
        remAssert($cleared->isSuccess(), 'Owner lecturer manual clearance failed: ' . $cleared->getMessage());

        $row = fetchOne('SELECT outline_status, plagiarism_status, plagiarism_score, plagiarism_report FROM registrations WHERE id = ?', [$regId]);
        remEq('submitted', $row['outline_status'], 'outline_status must move to submitted');
        remEq('passed', $row['plagiarism_status'], 'plagiarism_status must move to passed');
        remAssert($row['plagiarism_score'] === null, 'plagiarism_score must remain NULL (non-fabrication)');

        // Hash mismatch tamper check must fail hasPassedOutlineCheck
        execute('UPDATE registrations SET outline_content_hash = ? WHERE id = ?', [hash('sha256', 'tampered'), $regId]);
        $repo = new SqlSubmissionRepository();
        remAssert(!$repo->hasPassedOutlineCheck($regId), 'Tampered outline_content_hash must fail integrity check');

        // Restore hash -> ReviewOutline approve succeeds cleanly
        execute('UPDATE registrations SET outline_content_hash = ? WHERE id = ?', [$validHash, $regId]);
        $approved = SubmissionBridge::reviewOutline($regId, $lecturerId, 'approve');
        remAssert($approved->isSuccess(), 'ReviewOutline should succeed after manual integrity clearance: ' . $approved->getMessage());
        remEq('approved', fetchOne('SELECT outline_status FROM registrations WHERE id = ?', [$regId])['outline_status'], 'outline_status must be approved');
    });

    remTest('P1-SCHEMA-DB: extendOutlineDeadline & resolveExceptionRequest execute cleanly on SCHEMA-CANON-V2', function () use ($regId, $studentId, $deanId, $suffix, &$cleanupIds) {
        $ext = SubmissionBridge::extendOutlineDeadline($regId, '2026-12-25 23:59:59', $deanId, ['dean']);
        remAssert($ext->isSuccess(), 'extendOutlineDeadline failed: ' . $ext->getMessage());
        $settingKey = 'outline_deadline_reg_' . $regId;
        $cleanupIds['settings'][] = $settingKey;
        $saved = fetchOne('SELECT setting_value FROM system_settings WHERE setting_key = ?', [$settingKey]);
        remEq('2026-12-25 23:59:59', $saved['setting_value'] ?? null, 'Extended outline deadline must be persisted in system_settings');

        execute("INSERT INTO exception_requests (student_id, reason, proof_file, status) VALUES (?, ?, ?, 'pending')",
            [$studentId, 'Ly do dac cach test ' . $suffix, 'synthetic_proof_' . $suffix . '.pdf']);
        $excId = (int)fetchOne('SELECT LAST_INSERT_ID() AS id')['id'];
        $cleanupIds['exception_requests'][] = $excId;

        $res = AcademicBridge::resolveExceptionRequest($excId, 'approve', $deanId, ['dean']);
        remAssert($res->isSuccess(), 'resolveExceptionRequest failed: ' . $res->getMessage());
        remEq('approved', fetchOne('SELECT status FROM exception_requests WHERE id = ?', [$excId])['status'], 'exception_requests.status must be approved');
        remEq(1, (int)fetchOne('SELECT thesis_eligible FROM users WHERE id = ?', [$studentId])['thesis_eligible'], 'users.thesis_eligible must become 1');
    });

    remTest('P2-SUPPORT-DB: SupervisionSupport repo constructor, IDOR check, and dean/lecturer actions work', function () use ($studentId, $regId, $lecturerId, $otherLecturerId, $deanId, &$cleanupIds) {
        $repo = new SqlSupervisionSupportRepository();
        $contactId = $repo->createContactRequest($studentId, $regId, 'OUTLINE_REPORT', 'SMART_THESIS_PORTAL', 'Trao doi P2', 'Xin lich hop tuan nay');
        $cleanupIds['records'][] = $contactId;

        // Cross-lecturer reply must fail
        $idorDenied = false;
        try {
            $repo->replyToContactRequest($contactId, $otherLecturerId, 'lecturer', 'Phan hoi trai phep');
        } catch (RuntimeException $e) {
            $idorDenied = true;
        }
        remAssert($idorDenied, 'replyToContactRequest must reject unrelated lecturer');

        // Assigned lecturer succeeds
        $repo->replyToContactRequest($contactId, $lecturerId, 'lecturer', 'Hen em thu 5 luc 14h.');
        $rec = $repo->getStudentRecords($studentId)['contact_requests'][0] ?? [];
        remEq('RESPONDED', $rec['status'] ?? '', 'Contact status must become RESPONDED');

        // Support case end-to-end with exact caller signatures
        $caseId = $repo->createSupportCase($studentId, $regId, 'GRADUATION_PROJECT', 'UNREACHABLE_SUPERVISOR', 'NONE', 'Ho so test P2', 'Minh chung', 'Moc 1', true, $contactId);
        $cleanupIds['records'][] = $caseId;
        $repo->assignSupportCaseHandler($caseId, $deanId, $deanId);
        $repo->submitLecturerExplanation($caseId, $lecturerId, 'Giai trinh test', 'Log');
        $repo->resolveSupportCase($caseId, $deanId, 'Ket luan xac minh P2', 'Hỗ trợ kết nối lại', 'Tiep tuc thuc hien.');
        $case = $repo->getStudentRecords($studentId)['support_cases'][0] ?? [];
        remEq('RESOLVED', $case['status'] ?? '', 'Support case status must reach RESOLVED');
    });
} finally {
    // Cleanup synthetic test records in reverse FK order
    foreach ($cleanupIds['records'] as $id) {
        @execute('DELETE FROM academic_assessment_records WHERE id = ?', [$id]);
    }
    foreach ($cleanupIds['settings'] as $key) {
        @execute('DELETE FROM system_settings WHERE setting_key = ?', [$key]);
    }
    foreach ($cleanupIds['exception_requests'] as $id) {
        @execute('DELETE FROM exception_requests WHERE id = ?', [$id]);
    }
    foreach ($cleanupIds['registrations'] as $id) {
        @execute('DELETE FROM audit_logs WHERE entity_type = "registrations" AND entity_id = ?', [$id]);
        @execute('DELETE FROM registrations WHERE id = ?', [$id]);
    }
    foreach ($cleanupIds['topics'] as $id) {
        @execute('DELETE FROM topics WHERE id = ?', [$id]);
    }
    foreach ($cleanupIds['users'] as $id) {
        @execute('DELETE FROM notifications WHERE user_id = ?', [$id]);
        @execute('DELETE FROM users WHERE id = ?', [$id]);
    }
}

echo "\n============================================================\n";
echo "REMEDIATION TEST RESULTS: {$passed} PASSED, {$failed} FAILED (Total: {$total})\n";
echo "============================================================\n";

exit($failed > 0 ? 1 : 0);
