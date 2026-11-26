<?php

declare(strict_types=1);

/**
 * tests/test_qa01_defects_remediation.php
 *
 * Comprehensive verification suite for the 19 P0/P1/P2 defects remediated
 * from Nghiem-Thu-Subagent-20261122-QA01 (BAO-CAO-NGHIEM-THU-SUBAGENT.md).
 * Runs inside container st-twin-web-20261102 with zero schema changes.
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/env.php';

use SmartThesis\Modules\Defense\Domain\DeanApprovalStatus;
use SmartThesis\Modules\Defense\Domain\DefenseSession;
use SmartThesis\Modules\Defense\Domain\DefenseStatus;
use SmartThesis\Modules\Defense\Infrastructure\SqlDefenseRepository;
use SmartThesis\Modules\Evaluation\Application\SubmitPostDefenseRevision;
use SmartThesis\Modules\Evaluation\Application\VerifyPostDefenseRevision;
use SmartThesis\Modules\Evaluation\Domain\PostDefenseStatus;
use SmartThesis\Modules\Evaluation\Infrastructure\DefenseCouncilGateway;
use SmartThesis\Modules\Evaluation\Infrastructure\RegistrationCompletionGateway;
use SmartThesis\Modules\Evaluation\Infrastructure\SqlEvaluationTransaction;
use SmartThesis\Modules\Evaluation\Infrastructure\SqlGradeAppealRepository;
use SmartThesis\Modules\Evaluation\Infrastructure\SqlGradeRepository;
use SmartThesis\Modules\Evaluation\Infrastructure\SqlPostDefenseRepository;
use SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge;
use SmartThesis\Modules\Identity\Application\AuthorizeAction;
use SmartThesis\Modules\Identity\Domain\Role;
use SmartThesis\Modules\Identity\Domain\SessionPortInterface;
use SmartThesis\Modules\Identity\Infrastructure\SqlUserRepository;
use SmartThesis\Modules\Profile\Application\GetElectronicAcademicProfile;
use SmartThesis\Modules\Profile\Application\ProfileProjectionPolicy;
use SmartThesis\Modules\Profile\Domain\AuthorizedProfileScope;
use SmartThesis\Modules\Profile\Domain\ProfileAccessQueryInterface;
use SmartThesis\Modules\Profile\Domain\ProfileOptionalEvidenceQueryInterface;
use SmartThesis\Modules\Profile\Domain\ProfileSourceQueryInterface;
use SmartThesis\Modules\Profile\Infrastructure\SqlProfileAccessQuery;
use SmartThesis\Modules\Profile\Presentation\ElectronicProfileView;
use SmartThesis\Modules\Submission\Application\ReviewWeeklyReport;
use SmartThesis\Modules\Submission\Infrastructure\IntegrityScannerAdapter;
use SmartThesis\Modules\Submission\Infrastructure\RegistrationGateway;
use SmartThesis\Modules\Submission\Infrastructure\SqlWeeklyReportRepository;
use SmartThesis\Shared\Infrastructure\Configuration\Env;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

$passed = 0;
$failed = 0;
$srcRoot = dirname(__DIR__);
$db = DatabaseConnection::getInstance();
$pdo = $db->getPdo();

function qaAssert(string $name, bool $cond, string $detail = ''): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "  [PASS] {$name}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$name}" . ($detail !== '' ? ": {$detail}" : '') . "\n";
    }
}

function httpProbe(string $path, string $method = 'GET', ?string $cookieFile = null, array $postFields = [], array $headers = [], bool $isMultipart = false): array
{
    $url = 'http://127.0.0.1/' . ltrim($path, '/');
    $ch = curl_init($url);
    $respHeaders = [];
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_HEADERFUNCTION => static function ($curl, string $headerLine) use (&$respHeaders): int {
            $respHeaders[] = trim($headerLine);
            return strlen($headerLine);
        },
    ]);
    if ($cookieFile !== null) {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    }
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $isMultipart ? $postFields : http_build_query($postFields));
    } elseif ($method === 'POST_JSON') {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postFields));
        $headers[] = 'Content-Type: application/json';
    }
    if (!empty($headers)) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    }
    $body = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$code, $respHeaders, is_string($body) ? $body : ''];
}

function extractCsrfFromHtml(string $html): ?string
{
    if (preg_match('/name="csrf_token"[^>]*value="([^"]+)"/', $html, $m)) {
        return html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
    }
    if (preg_match('/const CSRF_TOKEN = "([^"]+)"/', $html, $m)) {
        return $m[1];
    }
    return null;
}

echo "============================================================\n";
echo " SMART-THESIS: QA01 REMAINING DEFECTS REMEDIATION SUITE\n";
echo "============================================================\n\n";

$createdUsers = [];
$createdTopics = [];
$createdRegs = [];
$createdEnts = [];
$createdEntTopics = [];
$createdEntInterns = [];
$createdDefenses = [];
$createdCouncils = [];
$createdCookieFiles = [];
$createdTempFiles = [];

try {
    // Prepare reusable synthetic actors
    $uniq = bin2hex(random_bytes(4));
    $pass = 'Qa01Fix#2026!';
    $hash = password_hash($pass, PASSWORD_DEFAULT);

    $makeUser = function (string $prefix, string $role, string $dept = 'CNTT', int $quota = 15, int $isDeleted = 0, ?string $deletedAt = null) use ($db, $hash, &$createdUsers): array {
        $uname = $prefix . '_' . bin2hex(random_bytes(4));
        $db->execute(
            "INSERT INTO users (username, password, full_name, email, role, department, max_students_quota, is_active, is_deleted, deleted_at, account_status, gpa, credits_accumulated, total_credits_required, thesis_eligible)
             VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?, ?, 'active', 3.40, 130, 140, 1)",
            [$uname, $hash, 'QA01 ' . $uname, $uname . '@qa01.invalid', $role, $dept, $quota, $isDeleted, $deletedAt]
        );
        $id = $db->lastInsertId();
        $createdUsers[] = $id;
        return ['id' => $id, 'username' => $uname, 'department' => $dept];
    };

    $loginCookie = function (string $username) use ($pass, &$createdCookieFiles): string {
        $cookie = tempnam(sys_get_temp_dir(), 'qa01_cookie_');
        $createdCookieFiles[] = $cookie;
        [$code] = httpProbe('login.php', 'POST', $cookie, ['username' => $username, 'password' => $pass]);
        if ($code !== 302) {
            throw new \RuntimeException("Login failed for {$username}: HTTP {$code}");
        }
        return $cookie;
    };

    // -----------------------------------------------------------------
    // P0-1: student/results.php uses TrustBridge::verifyIssuedCredential (no blind batch scan)
    // -----------------------------------------------------------------
    $resultsSrc = (string)file_get_contents($srcRoot . '/student/results.php');
    qaAssert(
        'P0-1: student/results.php delegates anchor verification to TrustBridge::verifyIssuedCredential and renders NOT_ANCHORED fallback',
        !str_contains($resultsSrc, 'glob("$evidenceDir/batch-*.json")')
        && str_contains($resultsSrc, 'TrustBridge::verifyIssuedCredential((string)$credential[\'id\'])')
        && str_contains($resultsSrc, 'NOT_ANCHORED')
    );

    // -----------------------------------------------------------------
    // P0-2: B2B Internship E-Profile finalized score projection
    // -----------------------------------------------------------------
    $mockSource = new class implements ProfileSourceQueryInterface {
        public function findStudent(int $studentId): ?array
        {
            return ['username' => 'sv_b2b', 'full_name' => 'B2B Student', 'class_name' => 'KTPM', 'department' => 'CNTT', 'credits_accumulated' => 130, 'total_credits_required' => 140, 'gpa' => 3.5, 'thesis_eligible' => true];
        }
        public function loadAcademicEvidence(int $studentId, AuthorizedProfileScope $scope): array
        {
            return [
                'traditional' => ['registration_id' => 999, 'topic_type' => 'internship', 'topic_title' => 'B2B', 'supervisor_name' => 'GV', 'registration_status' => 'completed', 'grading_status' => 'finalized'],
                'enterprise'  => ['internship_id' => 888, 'registration_id' => 999, 'topic_title' => 'B2B Intern', 'enterprise_name' => 'Corp', 'supervisor_name' => 'GV', 'internship_status' => 'completed', 'grading_status' => 'finalized'],
                'grade'       => ['type' => 'internship', 'final_score' => 8.32],
                'enterprise_evaluation' => ['total_score' => 9.0, 'created_at' => '2026-11-22 10:00:00'],
            ];
        }
    };
    $mockOptional = new class implements ProfileOptionalEvidenceQueryInterface {
        public function loadAiEvidence(int $studentId): array { return ['availability' => 'AVAILABLE', 'items' => []]; }
        public function loadIntegrityEvidence(?int $registrationId, array $submissionIds): array { return ['availability' => 'AVAILABLE', 'items' => []]; }
    };
    $ucProfile = new GetElectronicAcademicProfile(new ProfileProjectionPolicy(new SqlProfileAccessQuery($db)), $mockSource, $mockOptional);
    $reflMethod = (new \ReflectionClass($ucProfile))->getMethod('project');
    $reflMethod->setAccessible(true);
    $sections = $reflMethod->invoke($ucProfile, ProfileProjectionPolicy::STUDENT, $mockSource->findStudent(1), $mockSource->loadAcademicEvidence(1, new AuthorizedProfileScope(ProfileProjectionPolicy::STUDENT, true)), 'INTERNSHIP', ['internship_id' => 888, 'registration_id' => 999, 'topic_title' => 'B2B Intern', 'enterprise_name' => 'Corp', 'supervisor_name' => 'GV', 'internship_status' => 'completed', 'grading_status' => 'finalized'], ['availability' => 'AVAILABLE'], ['availability' => 'AVAILABLE']);
    $sqlProfileSrc = (string)file_get_contents($srcRoot . '/modules/Profile/Infrastructure/SqlProfileSourceQuery.php');
    $fakeProfile = new \SmartThesis\Modules\Profile\Application\ReadModel\ElectronicAcademicProfile(1, ProfileProjectionPolicy::STUDENT, $sections, ['status' => 'AVAILABLE', 'read_only' => true, 'schema_version' => 'EP02-V1', 'authority' => 'EXISTING_OPERATIONAL_SOURCES']);
    $epHtml = ElectronicProfileView::render($fakeProfile, false, []);
    qaAssert(
        'P0-2: B2B internship E-Profile exposes final_result (8.32) and SqlProfileSourceQuery falls back to enterprise.registration_id',
        ($sections['internship']['final_result']['final_score'] ?? null) === 8.32
        && str_contains($epHtml, '8.32')
        && str_contains($sqlProfileSrc, "\$enterprise['registration_id']")
    );

    // -----------------------------------------------------------------
    // P0-3: enterprise/evaluations.php separates LOCKED without PKI vs SIGNED & LOCKED
    // -----------------------------------------------------------------
    $evalUiSrc = (string)file_get_contents($srcRoot . '/enterprise/evaluations.php');
    qaAssert(
        'P0-3: enterprise/evaluations.php distinguishes LOCKED (CHƯA KÝ SỐ PKI) when digital_signature_hash is empty',
        str_contains($evalUiSrc, 'LOCKED (CHƯA KÝ SỐ PKI)')
        && str_contains($evalUiSrc, 'Đã khóa điểm (Chưa ký số PKI)')
        && str_contains($evalUiSrc, "!empty(\$intern['digital_signature_hash'])")
    );

    // -----------------------------------------------------------------
    // P0-4: admin/defense.php ENUM, invalid delete_id graceful handling, CancelDefense guards
    // -----------------------------------------------------------------
    $completedSession = new DefenseSession(1, 1, 1, date('Y-m-d H:i:s'), 'Room', DefenseStatus::COMPLETED, null, DeanApprovalStatus::APPROVED);
    $completedCancelBlocked = false;
    try {
        $completedSession->cancel();
    } catch (\DomainException) {
        $completedCancelBlocked = true;
    }
    $cancelUseCase = new \SmartThesis\Modules\Defense\Application\CancelDefense(new SqlDefenseRepository($db), new \SmartThesis\Modules\Defense\Infrastructure\SqlDefenseTransaction($db));
    $itCancelRes = $cancelUseCase->execute(1, 1, ['it_admin']);

    $secUser = $makeUser('qa01_sec', 'secretary');
    $secCookie = $loginCookie($secUser['username']);
    [$defGetCode, , $defHtml] = httpProbe('admin/defense.php', 'GET', $secCookie);
    $defCsrf = extractCsrfFromHtml($defHtml);
    [$defBadDelCode, $defBadDelHdrs] = httpProbe('admin/defense.php', 'POST', $secCookie, [
        'csrf_token' => $defCsrf ?? '',
        'delete_id'  => 'not_a_valid_encoded_id_99999',
    ]);
    $defenseSrc = (string)file_get_contents($srcRoot . '/admin/defense.php');
    qaAssert(
        'P0-4: DefenseSession blocks cancelling completed sessions, CancelDefense rejects it_admin, defense.php uses valid ENUMs & no 500 on bad delete_id',
        $completedCancelBlocked
        && $itCancelRes->isFailure()
        && str_contains($defenseSrc, "'standard', ?, 'morning', '08:00-11:30', ?, 'scheduled'")
        && str_contains($defenseSrc, "(\$s['dean_approval_status'] ?? 'pending') !== 'approved'")
        && $defGetCode === 200
        && $defBadDelCode === 302
    );

    // -----------------------------------------------------------------
    // P0-5: dean/manage_schedules.php cross-faculty block, reject comment check, DefenseService & AuditService
    // -----------------------------------------------------------------
    $deanCntt = $makeUser('qa01_dean_cntt', 'dean', 'CNTT');
    $deanDtvt = $makeUser('qa01_dean_dtvt', 'dean', 'DTVT');
    $stuCntt  = $makeUser('qa01_stu_cntt', 'student', 'CNTT');
    $lecCntt  = $makeUser('qa01_lec_cntt', 'lecturer', 'CNTT');
    $db->execute("INSERT INTO topics (lecturer_id, title, description, type, status, approval_status) VALUES (?, ?, 'Desc', 'thesis', 'open', 'approved')", [$lecCntt['id'], 'QA01 Topic ' . $uniq]);
    $tId = $db->lastInsertId();
    $createdTopics[] = $tId;
    $db->execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, status, outline_status, final_submission_status) VALUES (?, ?, ?, 'approved', 'approved', 'approved')", [$stuCntt['id'], $tId, $lecCntt['id']]);
    $regCntt = $db->lastInsertId();
    $createdRegs[] = $regCntt;
    $db->execute("INSERT INTO defenses (registration_id, defense_date, location, status, dean_approval_status) VALUES (?, NOW(), 'P.QA01', 'scheduled', 'pending')", [$regCntt]);
    $defCnttId = $db->lastInsertId();
    $createdDefenses[] = $defCnttId;

    $deanDtvtCookie = $loginCookie($deanDtvt['username']);
    [$msGetCode, , $msHtml] = httpProbe('dean/manage_schedules.php', 'GET', $deanDtvtCookie);
    $msCsrf = extractCsrfFromHtml($msHtml);
    [$msCrossCode] = httpProbe('dean/manage_schedules.php', 'POST', $deanDtvtCookie, [
        'csrf_token' => $msCsrf ?? '',
        'defense_id' => $defCnttId,
        'action'     => 'approve',
    ]);
    $stillPending = $db->fetchOne("SELECT dean_approval_status FROM defenses WHERE id = ?", [$defCnttId]);

    $deanCnttCookie = $loginCookie($deanCntt['username']);
    [, , $msCnttHtml] = httpProbe('dean/manage_schedules.php', 'GET', $deanCnttCookie);
    $msCnttCsrf = extractCsrfFromHtml($msCnttHtml);
    // Reject without comment must fail
    httpProbe('dean/manage_schedules.php', 'POST', $deanCnttCookie, [
        'csrf_token' => $msCnttCsrf ?? '',
        'defense_id' => $defCnttId,
        'action'     => 'reject',
        'comment'    => '   ',
    ]);
    $stillPendingAfterEmptyReject = $db->fetchOne("SELECT dean_approval_status FROM defenses WHERE id = ?", [$defCnttId]);
    $manageSchedSrc = (string)file_get_contents($srcRoot . '/dean/manage_schedules.php');
    qaAssert(
        'P0-5: dean/manage_schedules.php isolates faculty on GET/POST, requires comment on reject, loads DefenseService & AuditService',
        $msGetCode === 200
        && !str_contains($msHtml, $stuCntt['username'])
        && ($stillPending['dean_approval_status'] ?? '') === 'pending'
        && ($stillPendingAfterEmptyReject['dean_approval_status'] ?? '') === 'pending'
        && str_contains($manageSchedSrc, "require_once '../services/DefenseService.php'")
        && str_contains($manageSchedSrc, "AuditService::log(")
    );

    // -----------------------------------------------------------------
    // P0-6: Session cookie HttpOnly+SameSite=Lax on login.php, logout method/CSRF, is_deleted=0, storage writable
    // -----------------------------------------------------------------
    [$loginGetCode, $loginHeaders] = httpProbe('login.php', 'GET');
    $setCookieJoined = strtolower(implode("\n", array_filter($loginHeaders, fn($h) => str_starts_with(strtolower($h), 'set-cookie:'))));

    $tmpStu = $makeUser('qa01_log', 'student');
    $logCookie = $loginCookie($tmpStu['username']);
    [$delCode] = httpProbe('logout.php', 'DELETE', $logCookie);
    [$badPostCode] = httpProbe('logout.php', 'POST', $logCookie, ['csrf_token' => 'wrong_token']);
    // Session must STILL be active (dashboard returns 200)
    [$stillLoggedCode] = httpProbe('student/dashboard.php', 'GET', $logCookie);
    // Valid GET logout destroys session
    [$getLogoutCode] = httpProbe('logout.php', 'GET', $logCookie);
    [$afterLogoutCode] = httpProbe('student/dashboard.php', 'GET', $logCookie);

    $softDeletedStu = $makeUser('qa01_deleted', 'student', 'CNTT', 15, 1, date('Y-m-d H:i:s'));
    $userRepo = new SqlUserRepository($db);
    $softDeletedLookup = $userRepo->findByUsername($softDeletedStu['username']);

    $storageWritable = is_dir('/var/www/storage/framework/rate_limits') && is_writable('/var/www/storage/framework/rate_limits');
    $ownerInfo = @posix_getpwuid((int)@fileowner('/var/www/storage/framework/rate_limits'));
    qaAssert(
        'P0-6: login.php sets HttpOnly+SameSite=Lax, logout rejects DELETE(405)/bad-POST(403), SqlUserRepository excludes deleted users, storage owned by www-data',
        $loginGetCode === 200
        && str_contains($setCookieJoined, 'httponly')
        && str_contains($setCookieJoined, 'samesite=lax')
        && $delCode === 405
        && $badPostCode === 403
        && $stillLoggedCode === 200
        && $getLogoutCode === 302
        && $afterLogoutCode === 302
        && $softDeletedLookup === null
        && $storageWritable
        && (($ownerInfo['name'] ?? '') === 'www-data')
    );

    // -----------------------------------------------------------------
    // P0-7: AuthorizeAction removes IT_ADMIN bypass
    // -----------------------------------------------------------------
    $mockSession = new class implements SessionPortInterface {
        public function login(\SmartThesis\Modules\Identity\Domain\UserIdentity $identity, ?string $authMethod = 'password'): void {}
        public function logout(): void {}
        public function isLoggedIn(): bool { return true; }
        public function getUserId(): ?int { return 1; }
        public function getUsername(): ?string { return 'it_admin'; }
        public function getRole(): ?string { return Role::IT_ADMIN; }
        public function getFullName(): string { return 'IT Admin'; }
        public function get(string $key, mixed $default = null): mixed { return $default; }
        public function set(string $key, mixed $value): void {}
    };
    $authz = new AuthorizeAction($mockSession);
    qaAssert(
        'P0-7: AuthorizeAction::hasRole denies it_admin access to dean/secretary/lecturer/student roles',
        !$authz->hasRole('dean') && !$authz->hasRole(['secretary', 'lecturer', 'student']) && $authz->hasRole('it_admin')
    );

    // -----------------------------------------------------------------
    // P1-1: IntegrityScannerAdapter accepts PDF-only ZIP when $requireSource = false
    // -----------------------------------------------------------------
    $pdfOnlyZip = tempnam(sys_get_temp_dir(), 'qa01_pdfonly_') . '.zip';
    $createdTempFiles[] = $pdfOnlyZip;
    $za = new \ZipArchive();
    $za->open($pdfOnlyZip, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
    $za->addFromString('internship_report.pdf', "%PDF-1.4\n% Synthetic QA01 internship PDF\n%%EOF\n");
    $za->close();
    $mockLegacyScanner = new class {
        public function scanCodeSimilarity(int $id, string $path): array
        {
            return ['score' => 0, 'status' => 'error', 'info' => 'No source code found'];
        }
    };
    $db->beginTransaction();
    try {
        $adapter = new IntegrityScannerAdapter($db, $mockLegacyScanner);
        $thesisZipRes = $adapter->scanCodeSimilarity(999999, $pdfOnlyZip, true);
        $internZipRes = $adapter->scanCodeSimilarity(999999, $pdfOnlyZip, false);
        $db->rollBack();
    } catch (\Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
    qaAssert(
        'P1-1: IntegrityScannerAdapter rejects PDF-only ZIP for thesis ($requireSource=true) and passes for internship ($requireSource=false)',
        $thesisZipRes->isFailure() && $internZipRes->isSuccess()
        && str_contains((string)file_get_contents($srcRoot . '/modules/Submission/Application/SubmitInternshipFinal.php'), 'scanCodeSimilarity($submissionId, $fileTmp, false)')
    );

    // -----------------------------------------------------------------
    // P1-2: lecturer/registrations.php preserves empty rejection_reason & has textarea required
    // -----------------------------------------------------------------
    $lecRegSrc = (string)file_get_contents($srcRoot . '/lecturer/registrations.php');
    qaAssert(
        'P1-2: lecturer/registrations.php does not overwrite empty rejection_reason and requires textarea in #rejectModal',
        !str_contains($lecRegSrc, "Giảng viên từ chối hướng dẫn.")
        && str_contains($lecRegSrc, "name=\"rejection_reason\" \n                    rows=\"4\" \n                    required")
    );

    // -----------------------------------------------------------------
    // P1-3: AuditService CLI fallback + ReviewWeeklyReport & B2B log audit_logs
    // -----------------------------------------------------------------
    require_once $srcRoot . '/services/AuditService.php';
    AuditService::log('QA01_CLI_AUDIT_TEST', 'test_entity', 123456, null, ['ok' => true]);
    $cliAudit = $db->fetchOne("SELECT id, user_id FROM audit_logs WHERE action = 'QA01_CLI_AUDIT_TEST' AND entity_id = 123456 ORDER BY id DESC LIMIT 1");
    if ($cliAudit) {
        $db->execute("DELETE FROM audit_logs WHERE id = ?", [(int)$cliAudit['id']]);
    }
    $revWeeklySrc = (string)file_get_contents($srcRoot . '/modules/Submission/Application/ReviewWeeklyReport.php');
    $lecSubSrc = (string)file_get_contents($srcRoot . '/lecturer/submissions.php');
    qaAssert(
        'P1-3 & P2-4(Audit): AuditService::log works in CLI via fallback actor; ReviewWeeklyReport & lecturer/submissions.php log audit events',
        $cliAudit !== null && (int)($cliAudit['user_id'] ?? 0) > 0
        && str_contains($revWeeklySrc, 'REVIEW_WEEKLY_REPORT')
        && str_contains($lecSubSrc, 'REVIEW_WEEKLY_REPORT_B2B')
    );

    // -----------------------------------------------------------------
    // P1-4: Post-defense submission finalized check, completed reversion lock, MIME validation
    // -----------------------------------------------------------------
    $submitPostDefUc = new SubmitPostDefenseRevision(new SqlPostDefenseRepository($db), new SqlGradeRepository($db), new SqlEvaluationTransaction($db));
    $unfinalizedPostDefRes = $submitPostDefUc->execute($regCntt, $stuCntt['id'], 'local://final_theses/test.pdf');
    $db->execute("UPDATE registrations SET status = 'completed', grading_status = 'finalized', post_defense_status = 'verified' WHERE id = ?", [$regCntt]);
    $verifyUc = new VerifyPostDefenseRevision(
        new SqlPostDefenseRepository($db),
        new SqlGradeRepository($db),
        new SqlGradeAppealRepository($db),
        new SqlEvaluationTransaction($db),
        new DefenseCouncilGateway(),
        new RegistrationCompletionGateway()
    );
    $revertCompletedRes = $verifyUc->execute($regCntt, $secUser['id'], ['secretary'], PostDefenseStatus::SUBMITTED);
    $stuSubSrc = (string)file_get_contents($srcRoot . '/student/submissions.php');
    $adminAdmSrc = (string)file_get_contents($srcRoot . '/admin/administration.php');
    qaAssert(
        'P1-4: SubmitPostDefenseRevision denies pre-finalize not_required, VerifyPostDefenseRevision denies reverting completed record, submissions.php enforces PDF/DOCX MIME',
        $unfinalizedPostDefRes->isFailure()
        && $revertCompletedRes->isFailure()
        && str_contains($stuSubSrc, "(\$reg['grading_status'] ?? '') === 'finalized'")
        && str_contains($stuSubSrc, "finfo(FILEINFO_MIME_TYPE)")
        && str_contains($adminAdmSrc, "Yêu cầu chỉnh sửa")
    );

    // -----------------------------------------------------------------
    // P1-5: student/research-achievements.php HTTP 422 on fake PHP uploaded as .pdf + truncate select
    // -----------------------------------------------------------------
    $achStu = $makeUser('qa01_ach_stu', 'student');
    $db->execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, status, outline_status) VALUES (?, ?, ?, 'approved', 'approved')", [$achStu['id'], $tId, $lecCntt['id']]);
    $achReg = $db->lastInsertId();
    $createdRegs[] = $achReg;
    $achCookie = $loginCookie($achStu['username']);
    [, , $achHtml] = httpProbe('student/research-achievements.php', 'GET', $achCookie);
    $achCsrf = extractCsrfFromHtml($achHtml);
    $fakePdf = tempnam(sys_get_temp_dir(), 'qa01_fakepdf_');
    file_put_contents($fakePdf, "<?php echo 'malicious'; ?>");
    $createdTempFiles[] = $fakePdf;
    [$ach422Code] = httpProbe('student/research-achievements.php', 'POST', $achCookie, [
        'csrf_token'         => $achCsrf ?? '',
        'submit_achievement' => '1',
        'registration_id'    => $achReg,
        'title'              => 'Test Fake File ' . $uniq,
        'type_id'            => '4',
        'evidence_file'      => new \CURLFile($fakePdf, 'application/pdf', 'fake_malware.pdf'),
    ], [], true);
    qaAssert(
        'P1-5: student/research-achievements.php rejects PHP payload spoofed as .pdf with HTTP 422 and applies truncate CSS on registration_id select',
        $ach422Code === 422 && str_contains($achHtml, 'max-w-full truncate')
    );

    // -----------------------------------------------------------------
    // P1-6: minutes_management.php eye button -> assessment_document.php & UNIFIED_DRAFT allowed for dean/secretary/admin
    // -----------------------------------------------------------------
    [$mmCode, , $mmHtml] = httpProbe('admin/minutes_management.php', 'GET', $secCookie);
    [$udDocCode, , $udDocBody] = httpProbe("lecturer/assessment_document.php?reg_id={$regCntt}&kind=UNIFIED_DRAFT", 'GET', $secCookie);
    $mmSrc = (string)file_get_contents($srcRoot . '/admin/minutes_management.php');
    qaAssert(
        'P1-6: minutes_management.php links assessment_document.php and UNIFIED_DRAFT allows read-only MINUTES view for secretary/dean/admin (200)',
        $mmCode === 200
        && str_contains($mmSrc, '../lecturer/assessment_document.php?reg_id=<?= (int)$s[\'reg_id\'] ?>&kind=MINUTES')
        && $udDocCode === 200
    );

    // -----------------------------------------------------------------
    // P1-7 & P1-8: duplicate topic check enabled & recommendations skills + is_deleted
    // -----------------------------------------------------------------
    $lecTopicsSrc = (string)file_get_contents($srcRoot . '/lecturer/topics.php');
    $lecAddTopicSrc = (string)file_get_contents($srcRoot . '/lecturer/add_topic.php');
    $lecRecSrc = (string)file_get_contents($srcRoot . '/lecturer/recommendations.php');
    qaAssert(
        'P1-7 & P1-8: lecturer/topics.php & add_topic.php enable check_duplicate; recommendations.php queries COALESCE(skills, expertise) & is_deleted=0',
        str_contains($lecTopicsSrc, "'check_duplicate'    => true")
        && str_contains($lecAddTopicSrc, "'check_duplicate'=> true")
        && !str_contains($lecTopicsSrc, "'check_duplicate'    => false")
        && str_contains($lecRecSrc, "COALESCE(NULLIF(u.skills, ''), u.expertise)")
        && str_contains($lecRecSrc, "COALESCE(u.is_deleted, 0) = 0")
    );

    // -----------------------------------------------------------------
    // P2-1, P2-2, P2-3, P2-4: my-registration, review-company/submit_review 422, sync_erp partial_success/dedup, cron locks & lecturer quota
    // -----------------------------------------------------------------
    $myRegSrc = (string)file_get_contents($srcRoot . '/student/my-registration.php');
    $revCoSrc = (string)file_get_contents($srcRoot . '/student/review-company.php');
    [, , $revPageHtml] = httpProbe('student/review-company.php', 'GET', $achCookie);
    // Try POST submit_review.php with invalid reason_type -> 422
    $revCsrf = extractCsrfFromHtml($achHtml); // reuse valid student session csrf from $achCookie (get another page with CsrfManager)
    [, , $profHtml] = httpProbe('student/submissions.php', 'GET', $achCookie);
    $stuCsrf = extractCsrfFromHtml($profHtml) ?? $achCsrf;
    [$rev422Code, , $rev422Body] = httpProbe('api/student/submit_review.php', 'POST', $achCookie, [
        'csrf_token'    => $stuCsrf ?? '',
        'enterprise_id' => 1,
        'rating'        => 5,
        'reason_type'   => 'INVALID_ENUM_VALUE_QA01',
    ]);

    // P2-3: sync_erp duplicate topic + partial_success via isolated PHP server with ERP_SYNC_SECRET configured
    $erpSecret = 'qa01_erp_secret_key_' . $uniq;
    $erpTitle = 'QA01 ERP Unique Topic ' . $uniq;
    $erpHeaders = ['X-ERP-API-KEY: ' . $erpSecret];
    $erpProcEnv = array_merge($_ENV, getenv() ?: [], ['ERP_SYNC_SECRET' => $erpSecret]);
    $erpProc = proc_open(
        ['php', '-S', '127.0.0.1:18089', '-t', $srcRoot],
        [0 => ['pipe', 'r'], 1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
        $erpPipes,
        $srcRoot,
        $erpProcEnv
    );
    $erp1Code = 0; $erp2Code = 0; $erp1Body = ''; $erp2Body = '';
    $erp1Json = []; $erp2Json = [];
    try {
        for ($w = 0; $w < 20; $w++) {
            $sock = @fsockopen('127.0.0.1', 18089, $errno, $errstr, 0.2);
            if (is_resource($sock)) {
                fclose($sock);
                break;
            }
            usleep(100000);
        }
        $erpPost = static function (array $payload) use ($erpHeaders): array {
            $ch = curl_init('http://127.0.0.1:18089/api/v1/sync_erp.php');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 5,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode($payload),
                CURLOPT_HTTPHEADER     => array_merge($erpHeaders, ['Content-Type: application/json']),
            ]);
            $b = curl_exec($ch);
            $c = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            return [$c, is_string($b) ? $b : ''];
        };
        [$erp1Code, $erp1Body] = $erpPost([
            'type' => 'topics',
            'data' => [
                ['title' => $erpTitle, 'description' => 'Desc', 'lecturer_username' => $lecCntt['username']],
            ],
        ]);
        [$erp2Code, $erp2Body] = $erpPost([
            'type' => 'topics',
            'data' => [
                ['title' => $erpTitle, 'description' => 'Dup', 'lecturer_username' => $lecCntt['username']],
                ['title' => $erpTitle . ' Second', 'description' => 'Ok', 'lecturer_username' => $lecCntt['username']],
            ],
        ]);
        $erp1Json = json_decode($erp1Body, true) ?: [];
        $erp2Json = json_decode($erp2Body, true) ?: [];
    } finally {
        if (is_resource($erpProc)) {
            proc_terminate($erpProc);
            proc_close($erpProc);
        }
    }
    // Cleanup inserted ERP topics
    $erpInserted = $db->fetchAll("SELECT id FROM topics WHERE lecturer_id = ? AND title LIKE ?", [$lecCntt['id'], $erpTitle . '%']);
    foreach ($erpInserted as $et) {
        $createdTopics[] = (int)$et['id'];
    }

    $mailCronSrc = (string)file_get_contents($srcRoot . '/cron/process_mail_queue.php');
    $remCronSrc = (string)file_get_contents($srcRoot . '/cron/weekly_logbook_reminder.php');
    $lecStuSrc = (string)file_get_contents($srcRoot . '/lecturer/students.php');
    qaAssert(
        'P2-1: my-registration handles pending/submitted outline files',
        substr_count($myRegSrc, "in_array(\$reg['outline_status'], ['submitted', 'pending'], true) && !empty(\$reg['outline_file'])") === 2,
        'count=' . substr_count($myRegSrc, "in_array(\$reg['outline_status'], ['submitted', 'pending'], true) && !empty(\$reg['outline_file'])")
    );
    qaAssert(
        'P2-2: review-company uses canonical 4 ENUMs & submit_review rejects invalid reason_type with 422',
        !str_contains($revCoSrc, 'GENERAL_FEEDBACK')
        && str_contains($revCoSrc, 'NOT_MATCH_MAJOR')
        && $rev422Code === 422,
        "rev422Code={$rev422Code} body=" . substr($rev422Body, 0, 120)
    );
    qaAssert(
        'P2-3: api/v1/sync_erp.php deduplicates topics and reports partial_success accurately',
        ($erp1Code === 200)
        && (($erp1Json['success'] ?? false) === true)
        && (($erp2Json['success'] ?? true) === false)
        && (($erp2Json['partial_success'] ?? false) === true)
        && (($erp2Json['processed'] ?? 0) === 1)
        && (($erp2Json['source'] ?? '') === 'ERP_SYNC_API_V1'),
        "erp1={$erp1Code} erp2={$erp2Code} body1=" . substr($erp1Body, 0, 100) . " body2=" . substr($erp2Body, 0, 160)
    );
    qaAssert(
        'P2-4: cron mail/reminder deduplication locks and dynamic lecturer quota',
        str_contains($mailCronSrc, 'st_process_mail_queue_lock')
        && str_contains($mailCronSrc, 'FOR UPDATE SKIP LOCKED')
        && str_contains($remCronSrc, 'INTERVAL 6 DAY')
        && str_contains($lecStuSrc, 'SELECT max_students_quota FROM users WHERE id = ?')
    );

} catch (\Throwable $e) {
    $failed++;
    echo "  [FAIL] Unexpected exception: " . $e->getMessage() . "\n";
} finally {
    foreach ($createdCookieFiles as $cf) {
        if (is_file($cf)) @unlink($cf);
    }
    foreach ($createdTempFiles as $tf) {
        if (is_file($tf)) @unlink($tf);
    }
    foreach ($createdDefenses as $did) {
        $db->execute("DELETE FROM defense_council_members WHERE defense_id = ?", [$did]);
        $db->execute("DELETE FROM audit_logs WHERE entity_type = 'defense' AND entity_id = ?", [$did]);
        $db->execute("DELETE FROM defenses WHERE id = ?", [$did]);
    }
    foreach ($createdRegs as $rid) {
        $db->execute("DELETE FROM notifications WHERE user_id IN (SELECT student_id FROM registrations WHERE id = ?)", [$rid]);
        $db->execute("DELETE FROM registrations WHERE id = ?", [$rid]);
    }
    foreach ($createdTopics as $tid) {
        $db->execute("DELETE FROM topic_offerings WHERE topic_id = ?", [$tid]);
        $db->execute("DELETE FROM topics WHERE id = ?", [$tid]);
    }
    foreach ($createdUsers as $uid) {
        $db->execute("DELETE FROM notifications WHERE user_id = ?", [$uid]);
        $db->execute("DELETE FROM users WHERE id = ?", [$uid]);
    }
    // Sweep any leftover synthetic qa01_* / QA01 records from aborted runs
    $db->execute("DELETE FROM defenses WHERE registration_id IN (SELECT id FROM registrations WHERE student_id IN (SELECT id FROM users WHERE username LIKE 'qa01_%'))");
    $db->execute("DELETE FROM registrations WHERE student_id IN (SELECT id FROM users WHERE username LIKE 'qa01_%')");
    $db->execute("DELETE FROM topics WHERE lecturer_id IN (SELECT id FROM users WHERE username LIKE 'qa01_%')");
    $db->execute("DELETE FROM notifications WHERE user_id IN (SELECT id FROM users WHERE username LIKE 'qa01_%')");
    $db->execute("DELETE FROM users WHERE username LIKE 'qa01_%'");
}

echo "\nSUMMARY: PASS={$passed}, FAIL={$failed}\n";
exit($failed > 0 ? 1 : 0);
