<?php

declare(strict_types=1);

/**
 * tests/test_introduction_letter_9_bugs.php
 *
 * Comprehensive regression suite covering all 9 Introduction Letter defects (BUG-01..BUG-09):
 * - BUG-01: src/api/onboard_student.php session auth, RBAC, enterprise ownership, zero CsrfManager (CSRF-22)
 * - BUG-02: DocumentGeneratorService dual-linked B2B period join, issued_at/batch_number, dynamic Dean, zero DB write
 * - BUG-03: SqlIntroductionLetterRepository, IntroductionLetterPolicy, ManageIntroductionLetters guards & projections
 * - BUG-04: src/student/internship-letter.php 200 OK non-intern state, Design System v3, QR, BM12, cancel/reason guards
 * - BUG-05: src/includes/student_navbar.php tidy context-aware internship letter navigation + UX0 padding
 * - BUG-06: src/admin/manage-letters.php Design System v3 light/dark, real eligibility/source, BM12, lost-only revoke
 * - BUG-07: DocumentGeneratorService::renderAcceptanceFormBytes / generateAcceptanceForm & api/download-letter.php
 * - BUG-08: src/verify-letter.php strict CSP Design System v3 styling & exact data-document-status / data-chain-status
 * - BUG-09: src/enterprise/dashboard.php Design System v3 & issued letters 1-click onboarding panel
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/env.php';
require_once __DIR__ . '/../services/DocumentGeneratorService.php';
require_once __DIR__ . '/../services/DocumentVerificationReference.php';
require_once __DIR__ . '/../modules/Registration/Domain/IntroductionLetterRepositoryInterface.php';
require_once __DIR__ . '/../modules/Registration/Domain/IntroductionLetterPolicy.php';
require_once __DIR__ . '/../modules/Registration/Application/ManageIntroductionLetters.php';

use App\Services\DocumentGeneratorService;
use SmartThesis\Modules\Registration\Application\ManageIntroductionLetters;
use SmartThesis\Modules\Registration\Domain\IntroductionLetterPolicy;
use SmartThesis\Modules\Registration\Domain\IntroductionLetterRepositoryInterface;
use SmartThesis\Modules\Registration\Infrastructure\SqlIntroductionLetterRepository;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

$passed = 0;
$failed = 0;
$total = 0;

function il9It(string $name, callable $fn): void
{
    global $passed, $failed, $total;
    $total++;
    try {
        $fn();
        echo "  [PASS] {$name}\n";
        $passed++;
    } catch (\Throwable $e) {
        echo "  [FAIL] {$name}: {$e->getMessage()}\n";
        $failed++;
    }
}

function il9Assert(bool $cond, string $msg): void
{
    if (!$cond) {
        throw new \RuntimeException($msg);
    }
}

/**
 * In-memory double implementing IntroductionLetterRepositoryInterface for pure Application/Domain unit tests.
 */
final class InMemoryIntroLetterRepo implements IntroductionLetterRepositoryInterface
{
    /** @var array<int, array<string, mixed>> */
    public array $rows = [];
    public ?array $activeRow = null;
    public bool $eligible = true;
    public ?array $capacity = ['maximum' => 10, 'issued' => 0];
    public bool $profileComplete = true;
    private int $nextId = 100;
    private bool $tx = false;

    public function begin(): bool { $this->tx = true; return true; }
    public function commit(): bool { $this->tx = false; return true; }
    public function rollBack(): bool { $this->tx = false; return true; }
    public function inTransaction(): bool { return $this->tx; }

    public function findActiveForStudent(int $studentId, bool $forUpdate = false): ?array
    {
        if ($this->activeRow !== null) {
            return $this->activeRow;
        }
        foreach ($this->rows as $row) {
            if ((int)$row['student_id'] === $studentId && in_array($row['status'], ['pending', 'issued'], true)) {
                return $row;
            }
        }
        return null;
    }

    public function isStudentEligible(int $studentId, ?int $registrationId, ?int $topicApplicationId): bool
    {
        return $this->eligible;
    }

    public function enterpriseCapacity(int $enterpriseId, bool $forUpdate = false): ?array
    {
        return $this->capacity;
    }

    public function hasCompleteStudentProfile(int $studentId): bool
    {
        return $this->profileComplete;
    }

    public function createRequest(int $studentId, int $enterpriseId, ?int $registrationId, ?int $topicApplicationId): int
    {
        $id = $this->nextId++;
        $this->rows[$id] = [
            'id' => $id,
            'student_id' => $studentId,
            'enterprise_id' => $enterpriseId,
            'registration_id' => $registrationId,
            'topic_application_id' => $topicApplicationId,
            'status' => 'pending',
            'onboarded_status' => 'pending',
            'onboarded_at' => null,
            'acceptance_form_pdf' => null,
        ];
        return $id;
    }

    public function transition(int $letterId, string $fromStatus, string $toStatus, ?string $reason = null, ?string $batch = null, ?string $token = null): bool
    {
        if (!isset($this->rows[$letterId])) {
            return false;
        }
        $row = &$this->rows[$letterId];
        if ($row['status'] !== $fromStatus) {
            return false;
        }
        if (in_array($toStatus, ['canceled', 'lost'], true) && ($row['onboarded_status'] ?? 'pending') === 'onboarded') {
            return false;
        }
        $row['status'] = $toStatus;
        if ($toStatus === 'issued') {
            $row['batch_number'] = $batch;
            $row['qr_token'] = $token;
            $row['issued_at'] = date('Y-m-d H:i:s');
        } else {
            $row['reason_for_status'] = $reason;
        }
        return true;
    }

    public function findByBatch(string $batch): array { return []; }
    public function auditStats(): array { return []; }
    public function search(array $params, int $limit, int $offset): array { return array_values($this->rows); }
    public function findDetail(int $letterId): ?array { return $this->rows[$letterId] ?? null; }
}

$srcDir = dirname(__DIR__);

echo "============================================================\n";
echo " SMART-THESIS: INTRODUCTION LETTER 9-BUG REMEDIATION SUITE\n";
echo "============================================================\n\n";

// --- BUG-01 ---
il9It('BUG-01a: api/onboard_student.php enforces upfront auth, RBAC, enterprise ownership, and zero CsrfManager literal', function () use ($srcDir): void {
    $src = (string)file_get_contents($srcDir . '/api/onboard_student.php');
    il9Assert(!str_contains($src, 'CsrfManager'), 'CSRF-22 violation: CsrfManager must not appear anywhere in api/onboard_student.php');
    il9Assert(!str_contains($src, 'elseif (!$letterRow)'), 'Unauthenticated fallthrough must be removed');
    il9Assert(str_contains($src, 'IdentityBridge::isLoggedIn()') && str_contains($src, 'IdentityBridge::verifyActiveSession()'), 'Must check active authenticated session upfront');
    il9Assert(str_contains($src, "['enterprise', 'admin', 'secretary', 'dean']"), 'Must restrict to authorized onboarding roles');
    il9Assert(str_contains($src, 'SqlEnterpriseAuthority'), 'Must verify enterprise ownership via SqlEnterpriseAuthority');

    $authPos = strpos($src, 'IdentityBridge::verifyActiveSession()');
    $dbReadPos = strpos($src, 'FROM introduction_letters');
    il9Assert($authPos !== false && $dbReadPos !== false && $authPos < $dbReadPos, 'Session verification must precede introduction_letters lookup');
});

il9It('BUG-01b: api/onboard_student.php isolated runtime denies GET (405), anonymous POST (401), and student POST (403)', function () use ($srcDir): void {
    $runProbe = static function (string $method, string $sessionExport, string $body) use ($srcDir): array {
        $code = (string)file_get_contents($srcDir . '/api/onboard_student.php');
        $code = preg_replace('/^\s*<\?php\s*/', '', $code, 1);
        $code = preg_replace('/^\s*require_once\s+[^;]+;\s*$/m', '', (string)$code);
        $code = str_replace("file_get_contents('php://input')", '$GLOBALS["_il9_raw"]', (string)$code);

        $tmp = tempnam(sys_get_temp_dir(), 'il9_ob_');
        $trace = tempnam(sys_get_temp_dir(), 'il9_ob_tr_');
        $harness = '<?php
        require_once ' . var_export($srcDir . '/vendor/autoload.php', true) . ';
        $_SESSION = ' . $sessionExport . ';
        $_SERVER["REQUEST_METHOD"] = ' . var_export($method, true) . ';
        $_SERVER["REMOTE_ADDR"] = "127.0.0.1";
        $GLOBALS["_il9_raw"] = ' . var_export($body, true) . ';
        $conn = new class extends PDO { public function __construct() {} };
        function currentUser(): ?int { return isset($_SESSION["user_id"]) ? (int)$_SESSION["user_id"] : null; }
        function currentRole(): ?string { return isset($_SESSION["role"]) ? (string)$_SESSION["role"] : null; }
        function fetchOne(string $sql, array $p = []): ?array { return null; }
        if (!class_exists(\SmartThesis\Modules\Identity\Presentation\IdentityBridge::class, false)) {
            eval("namespace SmartThesis\\\\Modules\\\\Identity\\\\Presentation; class IdentityBridge { public static function isLoggedIn(): bool { return !empty(\$_SESSION[\"user_id\"]); } public static function verifyActiveSession(): bool { return !empty(\$_SESSION[\"active_ok\"]); } }");
        }
        ob_start();
        register_shutdown_function(static function () {
            file_put_contents(' . var_export($trace, true) . ', json_encode([
                "code" => http_response_code() ?: 200,
                "body" => (string)ob_get_contents(),
            ]));
        });
        ' . $code;
        file_put_contents($tmp, $harness);
        $out = [];
        $rc = 0;
        exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($tmp) . ' 2>&1', $out, $rc);
        $res = json_decode((string)file_get_contents($trace), true) ?? ['code' => 500, 'body' => implode("\n", $out)];
        @unlink($tmp);
        @unlink($trace);
        return $res;
    };

    $rGet = $runProbe('GET', '[]', '');
    il9Assert((int)$rGet['code'] === 405, 'GET must return 405, got ' . $rGet['code']);

    $rAnon = $runProbe('POST', '[]', json_encode(['token' => str_repeat('a', 32)]));
    il9Assert((int)$rAnon['code'] === 401, 'Unauthenticated POST must return 401, got ' . $rAnon['code']);

    $rStu = $runProbe('POST', var_export(['user_id' => 122, 'role' => 'student', 'active_ok' => true], true), json_encode(['token' => str_repeat('a', 32)]));
    il9Assert((int)$rStu['code'] === 403, 'Student POST must return 403, got ' . $rStu['code']);
});

// --- BUG-02 & BUG-07 (DocumentGeneratorService & download-letter.php) ---
il9It('BUG-02 & BUG-07a: DocumentGeneratorService supports dual-linked B2B join, active Dean, issued_at/batch_number, and read-only renderAcceptanceFormBytes', function () use ($srcDir): void {
    $src = (string)file_get_contents($srcDir . '/services/DocumentGeneratorService.php');
    il9Assert(str_contains($src, 'ei.registration_id = il.registration_id AND ei.application_id = il.topic_application_id'), 'Must include 3rd strict dual-linked B2B branch');
    il9Assert(!str_contains($src, 'Nguyễn Trung Việt'), 'Hardcoded Dean name must be removed');
    il9Assert(str_contains($src, "SELECT academic_rank, full_name FROM users WHERE role = 'dean' AND is_active = 1 ORDER BY id ASC LIMIT 1"), 'Must query active Dean read-only');
    il9Assert(str_contains($src, "\$data['issued_at']"), 'Must use issued_at for letter date');
    il9Assert(str_contains($src, "\$data['batch_number']"), 'Must render batch_number when issued');
    il9Assert(str_contains($src, "getenv('GOOGLE_DRIVE_ENABLED') === 'true'"), 'Must keep local BM12 unless GOOGLE_DRIVE_ENABLED === true');

    $ref = new \ReflectionMethod(DocumentGeneratorService::class, 'renderAcceptanceFormBytes');
    il9Assert($ref->isPublic() && $ref->getNumberOfParameters() === 1, 'renderAcceptanceFormBytes(int $letterId) must be public');
});

il9It('BUG-07b: api/download-letter.php enforces role whitelist, enterprise ownership, acceptance guard, and student ownership-before-issued order', function () use ($srcDir): void {
    $src = (string)file_get_contents($srcDir . '/api/download-letter.php');
    il9Assert(str_contains($src, "['admin', 'secretary', 'dean', 'student', 'enterprise']"), 'Must allow enterprise role alongside staff & student');
    il9Assert(str_contains($src, 'SqlEnterpriseAuthority'), 'Must verify enterprise ownership via SqlEnterpriseAuthority');
    il9Assert(str_contains($src, "docType === 'acceptance'") && str_contains($src, 'renderAcceptanceFormBytes'), 'Must support ?doc=acceptance streaming');
    il9Assert(str_contains($src, 'Bạn không có quyền xem thư này'), 'Must preserve exact student ownership 403 message');
    il9Assert(str_contains($src, 'Giấy giới thiệu chưa được cấp phát chính thức hoặc không còn hiệu lực.'), 'Must deny non-issued letter download for student/enterprise');

    $ownPos = strpos($src, 'Bạn không có quyền xem thư này');
    $issuedPos = strpos($src, 'Giấy giới thiệu chưa được cấp phát chính thức');
    il9Assert($ownPos !== false && $issuedPos !== false && $ownPos < $issuedPos, 'Student ownership check must execute BEFORE issued status check');
});

il9It('BUG-07c: api/download-letter.php isolated runtime denies unauthorized (401), cross-student (403), and student non-issued (403) in exact order', function () use ($srcDir): void {
    $runDl = static function (string $sessionExport, array $get, ?array $letterRow) use ($srcDir): array {
        $code = (string)file_get_contents($srcDir . '/api/download-letter.php');
        $code = preg_replace('/^\s*<\?php\s*/', '', $code, 1);
        $code = preg_replace('/^\s*require_once\s+[^;]+;\s*$/m', '', (string)$code);

        $tmp = tempnam(sys_get_temp_dir(), 'il9_dl_');
        $trace = tempnam(sys_get_temp_dir(), 'il9_dl_tr_');
        $harness = '<?php
        require_once ' . var_export($srcDir . '/vendor/autoload.php', true) . ';
        $_SESSION = ' . $sessionExport . ';
        $_GET = ' . var_export($get, true) . ';
        $_SERVER["REQUEST_METHOD"] = "GET";
        $GLOBALS["_il9_letter"] = ' . var_export($letterRow, true) . ';
        class Il9MockStmt extends PDOStatement {
            public function __construct() {}
            public function execute(?array $params = null): bool { return true; }
            public function fetch(int $mode = PDO::FETCH_DEFAULT, int $cursorOrientation = PDO::FETCH_ORI_NEXT, int $cursorOffset = 0): mixed { return $GLOBALS["_il9_letter"] ?? false; }
        }
        $conn = new class extends PDO {
            public function __construct() {}
            public function prepare(string $query, array $options = []): PDOStatement|false {
                return new Il9MockStmt();
            }
        };
        function currentUser(): ?int { return isset($_SESSION["user_id"]) ? (int)$_SESSION["user_id"] : null; }
        function currentRole(): ?string { return isset($_SESSION["role"]) ? (string)$_SESSION["role"] : null; }
        function hasRole(string|array $roles): bool { return in_array(currentRole(), (array)$roles, true); }
        if (!class_exists(\SmartThesis\Modules\Identity\Presentation\IdentityBridge::class, false)) {
            eval("namespace SmartThesis\\\\Modules\\\\Identity\\\\Presentation; class IdentityBridge { public static function verifyActiveSession(): bool { return !empty(\$_SESSION[\"active_ok\"]); } }");
        }
        if (!class_exists(\App\Services\DocumentGeneratorService::class, false)) {
            eval("namespace App\\\\Services; class DocumentGeneratorService { public function __construct(\$db) {} public function generateIntroductionLetter(int \$id): string { return \"%PDF-1.4-MOCK\"; } public function renderAcceptanceFormBytes(int \$id): string { return \"%PDF-1.4-BM12-MOCK\"; } }");
        }
        ob_start();
        register_shutdown_function(static function () {
            file_put_contents(' . var_export($trace, true) . ', json_encode([
                "code" => http_response_code() ?: 200,
                "body" => (string)ob_get_contents(),
            ]));
        });
        ' . $code;
        file_put_contents($tmp, $harness);
        $out = [];
        $rc = 0;
        exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($tmp) . ' 2>&1', $out, $rc);
        $res = json_decode((string)file_get_contents($trace), true) ?? ['code' => 500, 'body' => implode("\n", $out)];
        @unlink($tmp);
        @unlink($trace);
        return $res;
    };

    $rAnon = $runDl('[]', ['id' => '7'], null);
    il9Assert((int)$rAnon['code'] === 401, 'Anonymous download must return 401');

    // Non-owner student requesting pending letter must STILL get exact ownership 403 first!
    $pendingOther = ['id' => 7, 'student_id' => 122, 'enterprise_id' => 1, 'status' => 'pending', 'onboarded_status' => 'pending', 'acceptance_form_pdf' => null];
    $rCross = $runDl(var_export(['user_id' => 999, 'role' => 'student', 'active_ok' => true], true), ['id' => '7'], $pendingOther);
    il9Assert((int)$rCross['code'] === 403 && $rCross['body'] === 'Bạn không có quyền xem thư này', 'Cross-student download must return exact ownership 403');

    // Owner student requesting pending letter must get exact unissued 403
    $rPending = $runDl(var_export(['user_id' => 122, 'role' => 'student', 'active_ok' => true], true), ['id' => '7'], $pendingOther);
    il9Assert((int)$rPending['code'] === 403 && $rPending['body'] === 'Giấy giới thiệu chưa được cấp phát chính thức hoặc không còn hiệu lực.', 'Student pending letter download must return unissued 403');

    // Owner student requesting BM12 acceptance before onboarded -> 403
    $issuedPendingOb = ['id' => 7, 'student_id' => 122, 'enterprise_id' => 1, 'status' => 'issued', 'onboarded_status' => 'pending', 'acceptance_form_pdf' => null];
    $rAccDenied = $runDl(var_export(['user_id' => 122, 'role' => 'student', 'active_ok' => true], true), ['id' => '7', 'doc' => 'acceptance'], $issuedPendingOb);
    il9Assert((int)$rAccDenied['code'] === 403, 'Acceptance doc before onboarding must return 403');

    // Owner student requesting BM12 acceptance after onboarded -> 200 %PDF-
    $issuedOnboarded = ['id' => 7, 'student_id' => 122, 'enterprise_id' => 1, 'status' => 'issued', 'onboarded_status' => 'onboarded', 'acceptance_form_pdf' => null];
    $rAccOk = $runDl(var_export(['user_id' => 122, 'role' => 'student', 'active_ok' => true], true), ['id' => '7', 'doc' => 'acceptance'], $issuedOnboarded);
    il9Assert((int)$rAccOk['code'] === 200 && str_starts_with($rAccOk['body'], '%PDF-'), 'Acceptance doc when onboarded must return 200 PDF');
});

// --- BUG-03 ---
il9It('BUG-03a: ManageIntroductionLetters & IntroductionLetterPolicy enforce onboarded guard and prevent duplicate pending requests', function (): void {
    $repo = new InMemoryIntroLetterRepo();
    $uc = new ManageIntroductionLetters($repo);

    $req1 = $uc->request(10, 1, 55, null);
    il9Assert($req1->isSuccess(), 'First pending request should succeed');
    $letterId = (int)$req1->getData()['letter_id'];

    $reqDup = $uc->request(10, 1, 55, null);
    il9Assert($reqDup->isFailure(), 'Duplicate request while pending letter exists must fail');

    il9Assert($uc->issue($letterId, 'B-01')->isSuccess(), 'Issuing pending letter should succeed');
    $repo->rows[$letterId]['onboarded_status'] = 'onboarded';
    $repo->rows[$letterId]['onboarded_at'] = '2026-11-26 09:00:00';

    $cancelOnboarded = $uc->cancel($letterId, 'Đổi công ty');
    il9Assert($cancelOnboarded->isFailure(), 'cancel() must fail after onboarded');

    $lostOnboarded = $uc->reportLost($letterId, 'Làm mất bản cứng');
    il9Assert($lostOnboarded->isFailure(), 'reportLost() must fail after onboarded');

    $pendingReq = $uc->request(11, 1, 56, null);
    il9Assert($pendingReq->isSuccess(), 'Student 11 request should succeed');
    $pendingId = (int)$pendingReq->getData()['letter_id'];
    il9Assert($uc->cancel($pendingId, 'Hủy yêu cầu chờ duyệt')->isSuccess(), 'Pending letter should be cancelable with reason');

    $policyCaught = false;
    try {
        IntroductionLetterPolicy::assertNotOnboarded(['onboarded_status' => 'onboarded']);
    } catch (\DomainException) {
        $policyCaught = true;
    }
    il9Assert($policyCaught, 'IntroductionLetterPolicy::assertNotOnboarded must throw DomainException');
});

il9It('BUG-03b: SqlIntroductionLetterRepository SQL guards & enriched projections verified', function () use ($srcDir): void {
    $src = (string)file_get_contents($srcDir . '/modules/Registration/Infrastructure/SqlIntroductionLetterRepository.php');
    il9Assert(str_contains($src, "status IN ('pending', 'issued')"), 'findActiveForStudent must cover pending and issued');
    il9Assert(str_contains($src, "status IN ('approved', 'in_progress') AND section_id IS NULL"), 'isStudentEligible must cover approved/in_progress and section_id IS NULL');
    il9Assert(str_contains($src, "'source_type'") && str_contains($src, "'is_eligible'"), 'search() and findDetail() must include source_type and is_eligible');
    il9Assert(str_contains($src, "COALESCE(onboarded_status, 'pending') <> 'onboarded'"), 'transition() must atomically block cancel/lost on onboarded rows');
});

// --- BUG-04 & BUG-05 ---
il9It('BUG-04 & BUG-05: student/internship-letter.php & student_navbar.php satisfy Design System v3, 200 OK non-intern state, QR, BM12, and FA-P1-03', function () use ($srcDir): void {
    $stu = (string)file_get_contents($srcDir . '/student/internship-letter.php');
    il9Assert(str_contains($stu, 'WHERE id = ? AND student_id = ?'), 'FA-P1-03 horizontal IDOR guard must be preserved');
    il9Assert(str_contains($stu, 'student_footer.php'), 'FA-P1-03 student_footer.php must be preserved');
    il9Assert(!str_contains($stu, 'render_error_page(403'), 'Non-intern page must NOT return 403 error page');
    il9Assert(str_contains($stu, "r.status IN ('approved', 'in_progress', 'completed')"), 'Expanded registration status filter required');
    il9Assert(preg_match('/(?<![:\w-])bg-slate-900(?![\w-])/', $stu) !== 1, 'Light-mode bg-slate-900 dark slabs must be removed');
    il9Assert(str_contains($stu, 'LocalQRGenerator') && str_contains($stu, '/verify_qr.php?token='), 'Must render offline QR pointing to /verify_qr.php?token=');
    il9Assert(str_contains($stu, 'doc=acceptance'), 'Must provide BM12 acceptance download link when onboarded');
    il9Assert(str_contains($stu, 'verify-letter.php?token='), 'Must provide public verify-letter link');
    il9Assert(str_contains($stu, 'Hủy yêu cầu'), 'Must allow canceling pending letter');
    il9Assert(str_contains($stu, 'name="reason" required'), 'Must require reason input for cancel/lost');

    $nav = (string)file_get_contents($srcDir . '/includes/student_navbar.php');
    il9Assert(str_contains($nav, 'px-4 sm:px-8'), 'UX0 fluid mobile nav padding must be preserved');
    il9Assert(str_contains($nav, "nav_reg_type === 'internship'") && str_contains($nav, 'internship-letter.php'), 'Navbar must surface internship-letter cleanly in internship/alumni-internship contexts');
});

// --- BUG-06 ---
il9It('BUG-06: admin/manage-letters.php satisfies Design System v3, FA-P1-03, real eligibility/source, BM12, and lost-only revoke', function () use ($srcDir): void {
    $adm = (string)file_get_contents($srcDir . '/admin/manage-letters.php');
    il9Assert(str_contains($adm, '${escapeHtml(l.student_name)}'), 'FA-P1-03 student_name escaping must be preserved');
    il9Assert(!str_contains($adm, 'AI Eligibility Check'), 'FA-P1-03 zero misleading AI Eligibility Check label');
    il9Assert(!str_contains($adm, 'bg-slate-900 text-white'), 'Light-mode bg-slate-900 KPI slab must be removed');
    il9Assert(str_contains($adm, 'dark:bg-slate-900') && str_contains($adm, 'dark:border-slate-800'), 'Dark mode classes required');
    il9Assert(str_contains($adm, "l['is_eligible']") && str_contains($adm, "l['source_type']"), 'Must render real is_eligible and source_type');
    il9Assert(str_contains($adm, 'Tiếp nhận') && str_contains($adm, 'doc=acceptance'), 'Issued tab must include Tiếp nhận column with BM12 link');
    il9Assert(str_contains($adm, "\$rawSt === 'lost'") && str_contains($adm, 'Xác nhận thu hồi') && str_contains($adm, 'Đã thu hồi / Hủy'), 'Alerts tab must show Xác nhận thu hồi ONLY on lost');
});

// --- BUG-08 ---
il9It('BUG-08: verify-letter.php uses strict-CSP Design System v3 styling and preserves exact status markers', function () use ($srcDir): void {
    $ver = (string)file_get_contents($srcDir . '/verify-letter.php');
    il9Assert(str_contains($ver, "default-src 'none'; style-src 'unsafe-inline'"), 'Must preserve strict CSP header');
    il9Assert(!str_contains($ver, 'fonts.googleapis.com') && !str_contains($ver, 'fonts.gstatic.com'), 'Must have zero external Google Fonts links');
    il9Assert(str_contains($ver, 'prefers-color-scheme: dark'), 'Must support dark mode via inline CSS');
    il9Assert(str_contains($ver, "<p data-document-status><?= \$valid ? 'ISSUED' : 'NOT_VERIFIED' ?></p>"), 'Must preserve exact data-document-status marker');
    il9Assert(str_contains($ver, '<p data-chain-status>Blockchain: NOT_APPLICABLE</p>'), 'Must preserve exact data-chain-status marker');
});

// --- BUG-09 ---
il9It('BUG-09: enterprise/dashboard.php removes bg-slate-900 slabs and renders issued letters 1-click onboarding panel', function () use ($srcDir): void {
    $ent = (string)file_get_contents($srcDir . '/enterprise/dashboard.php');
    il9Assert(str_contains($ent, 'ProjectHealthBridge') && str_contains($ent, 'AI_SUGGESTED'), 'Must preserve ProjectHealthBridge and AI_SUGGESTED');
    il9Assert(preg_match('/(?<![:\w-])bg-slate-900(?![\w-])/', $ent) !== 1, 'Must clean light-mode bg-slate-900 slabs');
    il9Assert(str_contains($ent, 'Giấy giới thiệu &amp; Tiếp nhận thực tập'), 'Must add Introduction Letters section');
    il9Assert(str_contains($ent, 'api/onboard_student.php') && str_contains($ent, 'Xác nhận tiếp nhận'), 'Must wire 1-click onboarding via api/onboard_student.php');
    il9Assert(str_contains($ent, 'doc=acceptance'), 'Must link BM12 acceptance form when onboarded');
});

// --- Live MySQL + Dompdf Integration Section (runs whenever container DB is reachable) ---
$dbHost = (string)env('DB_HOST', 'mysql');
$dbPort = (int)env('DB_PORT', 3306);
$dbName = DatabaseConnection::resolveDatabaseName();
$dbUser = (string)env('DB_USER', env('DB_USERNAME', 'root'));
$dbPass = (string)env('DB_PASSWORD', env('DB_PASS', ''));

$pdo = null;
try {
    $pdo = new PDO(
        "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4",
        $dbUser,
        $dbPass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 2]
    );
} catch (\Throwable) {
    $pdo = null;
}

if ($pdo instanceof PDO) {
    il9It('LIVE-DB: SqlIntroductionLetterRepository, ManageIntroductionLetters & DocumentGeneratorService full round-trip', function () use ($srcDir): void {
        require_once $srcDir . '/config/db.php';
        $db = DatabaseConnection::getInstance();
        $conn = $db->getPdo();
        $repo = new SqlIntroductionLetterRepository($db);
        $uc = new ManageIntroductionLetters($repo);
        $doc = new DocumentGeneratorService($conn);

        $suffix = bin2hex(random_bytes(4));
        $created = ['users' => [], 'enterprises' => [], 'ent_topics' => [], 'apps' => [], 'topics' => [], 'regs' => [], 'internships' => [], 'letters' => []];
        $generatedFiles = [];

        try {
            $pw = password_hash('Il9Test@2026!', PASSWORD_DEFAULT);
            $db->execute("INSERT INTO users (username, password, full_name, email, role, department, class_name, is_active, account_status) VALUES (?, ?, 'SV IL9 Test', ?, 'student', 'CNTT', 'KTPM2210', 1, 'active')", ["il9_sv_{$suffix}", $pw, "il9_sv_{$suffix}@test.local"]);
            $stuId = $db->lastInsertId();
            $created['users'][] = $stuId;

            $db->execute("INSERT INTO users (username, password, full_name, email, role, department, academic_rank, is_active, account_status) VALUES (?, ?, 'GV IL9 Test', ?, 'lecturer', 'CNTT', 'TS.', 1, 'active')", ["il9_gv_{$suffix}", $pw, "il9_gv_{$suffix}@test.local"]);
            $gvId = $db->lastInsertId();
            $created['users'][] = $gvId;

            $db->execute("INSERT INTO enterprises (name, email, tax_code, status, is_verified, max_letters) VALUES (?, ?, ?, 'active', 1, 20)", ["IL9 ENT {$suffix}", "il9_ent_{$suffix}@test.local", "IL9-{$suffix}"]);
            $entId = $db->lastInsertId();
            $created['enterprises'][] = $entId;

            $db->execute("INSERT INTO enterprise_topics (enterprise_id, title, description, status, audit_status) VALUES (?, ?, 'Desc', 'active', 'approved')", [$entId, "IL9 B2B Topic {$suffix}"]);
            $entTopicId = $db->lastInsertId();
            $created['ent_topics'][] = $entTopicId;

            $db->execute("INSERT INTO topics (title, description, lecturer_id, max_slots, type, status, approval_status) VALUES (?, 'Desc', ?, 5, 'internship', 'open', 'approved')", ["IL9 Intern {$suffix}", $gvId]);
            $topicId = $db->lastInsertId();
            $created['topics'][] = $topicId;

            // Registration in_progress (verifies BUG-03 in_progress eligibility!)
            $db->execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, status, approved_at) VALUES (?, ?, ?, 'in_progress', NOW())", [$stuId, $topicId, $gvId]);
            $regId = $db->lastInsertId();
            $created['regs'][] = $regId;

            $db->execute("INSERT INTO topic_applications (topic_id, student_id, lecturer_id, status, mentor_status, enterprise_status) VALUES (?, ?, ?, 'accepted', 'approved', 'approved')", [$entTopicId, $stuId, $gvId]);
            $appId = $db->lastInsertId();
            $created['apps'][] = $appId;

            $db->execute(
                "INSERT INTO enterprise_internships (enterprise_id, student_id, topic_id, registration_id, application_id, start_date, end_date, status) VALUES (?, ?, ?, ?, ?, '2026-07-01', '2026-10-05', 'ongoing')",
                [$entId, $stuId, $entTopicId, $regId, $appId]
            );
            $created['internships'][] = $db->lastInsertId();

            il9Assert($repo->isStudentEligible($stuId, $regId, null) === true, 'in_progress registration must be eligible');

            $reqRes = $uc->request($stuId, $entId, $regId, $appId);
            il9Assert($reqRes->isSuccess(), 'Dual-linked request should succeed: ' . $reqRes->getMessage());
            $lid = (int)$reqRes->getData()['letter_id'];
            $created['letters'][] = $lid;

            $dupRes = $uc->request($stuId, $entId, $regId, $appId);
            il9Assert($dupRes->isFailure(), 'Duplicate request while pending must fail in MySQL');

            il9Assert($uc->issue($lid, "B-IL9-{$suffix}")->isSuccess(), 'Issue letter should succeed');
            $detail = $repo->findDetail($lid);
            il9Assert($detail !== null && ($detail['source_type'] ?? '') === 'B2B' && ($detail['is_eligible'] ?? false) === true, 'findDetail must return B2B and is_eligible=true');

            $before = $db->fetchOne('SELECT * FROM introduction_letters WHERE id = ?', [$lid]);
            $pdf = $doc->generateIntroductionLetter($lid);
            $after = $db->fetchOne('SELECT * FROM introduction_letters WHERE id = ?', [$lid]);
            il9Assert(str_starts_with($pdf, '%PDF-') && $before === $after, 'generateIntroductionLetter must return PDF with zero DB mutation');

            $text = preg_replace('/\s+/u', ' ', (new \Smalot\PdfParser\Parser())->parseContent($pdf)->getText());
            il9Assert(str_contains($text, '01/07/2026') && str_contains($text, '05/10/2026'), 'Dual-linked B2B letter PDF must include real internship dates');
            il9Assert(str_contains($text, "B-IL9-{$suffix}"), 'Issued letter PDF must display batch_number');

            $db->execute("UPDATE introduction_letters SET onboarded_status = 'onboarded', onboarded_at = '2026-07-02 08:30:00' WHERE id = ?", [$lid]);
            il9Assert($uc->cancel($lid, 'Try cancel')->isFailure(), 'Cancel on onboarded letter must fail in MySQL');
            il9Assert($uc->reportLost($lid, 'Try lost')->isFailure(), 'Report lost on onboarded letter must fail in MySQL');

            $accBytes = $doc->renderAcceptanceFormBytes($lid);
            il9Assert(str_starts_with($accBytes, '%PDF-'), 'renderAcceptanceFormBytes must return valid PDF');
            $accText = preg_replace('/\s+/u', ' ', (new \Smalot\PdfParser\Parser())->parseContent($accBytes)->getText());
            il9Assert(str_contains($accText, '02/07/2026'), 'Acceptance form PDF must use onboarded_at date');

            $savedName = $doc->generateAcceptanceForm($lid);
            $savedFull = $srcDir . '/uploads/acceptance_forms/' . basename($savedName);
            $generatedFiles[] = $savedFull;
            il9Assert(str_starts_with($savedName, 'BM12_') && is_file($savedFull), 'generateAcceptanceForm must persist local BM12 file when GOOGLE_DRIVE_ENABLED is not true');
        } finally {
            foreach ($generatedFiles as $gf) {
                if (is_file($gf)) {
                    @unlink($gf);
                }
            }
            $del = static function (string $t, string $c, array $ids) use ($db): void {
                if ($ids === []) return;
                $ph = implode(',', array_fill(0, count($ids), '?'));
                try { $db->execute("DELETE FROM {$t} WHERE {$c} IN ({$ph})", $ids); } catch (\Throwable) {}
            };
            $del('introduction_letters', 'id', $created['letters']);
            $del('enterprise_internships', 'id', $created['internships']);
            $del('topic_applications', 'id', $created['apps']);
            $del('registrations', 'id', $created['regs']);
            $del('topics', 'id', $created['topics']);
            $del('enterprise_topics', 'id', $created['ent_topics']);
            $del('enterprises', 'id', $created['enterprises']);
            $del('users', 'id', $created['users']);
        }
    });
} else {
    echo "  [INFO] Live DB integration tests skipped on host CLI (MySQL host '{$dbHost}' unreachable outside Docker network).\n";
}

echo "\n============================================================\n";
echo "INTRODUCTION LETTER 9-BUGS RESULTS: {$passed}/{$total} PASSED, {$failed} FAILED\n";
echo "============================================================\n";

exit($failed === 0 ? 0 : 1);
