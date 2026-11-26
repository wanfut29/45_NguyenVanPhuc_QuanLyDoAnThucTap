<?php

declare(strict_types=1);

/**
 * tests/test_qa0_thesis_e2e.php — QA-0 Thesis End-to-End Acceptance Scenario
 * 
 * Execution chain without manual DB repair:
 * Admin creates academic configuration
 * -> Lecturer creates topic
 * -> Dean approves
 * -> Student registers
 * -> registration confirmed
 * -> outline submitted
 * -> weekly progress
 * -> final thesis uploaded
 * -> Defense scheduled
 * -> Evaluation recorded
 * -> Result finalized
 * -> Student views result/artifact
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/env.php';
if (!getenv('AI_MOCK')) {
    putenv('AI_MOCK=true');
    $_ENV['AI_MOCK'] = 'true';
}
require_once __DIR__ . '/../config/db.php';

use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
use SmartThesis\Modules\Academic\Presentation\AcademicBridge;
use SmartThesis\Modules\Topics\Presentation\TopicBridge;
use SmartThesis\Modules\Registration\Presentation\RegistrationBridge;
use SmartThesis\Modules\Submission\Presentation\SubmissionBridge;
use SmartThesis\Modules\Defense\Presentation\DefenseBridge;
use SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge;

$db = DatabaseConnection::getInstance();
$pdo = $db->getPdo();

echo "=========================================================\n";
echo "🎓 [QA-0] RUNNING FULL THESIS END-TO-END ACCEPTANCE SCENARIO\n";
echo "=========================================================\n\n";

$passCount = 0;
$failCount = 0;

function assertE2E(bool $condition, string $stepName, string $details = ''): void
{
    global $passCount, $failCount;
    if ($condition) {
        $passCount++;
        echo "  ✅ [PASS] {$stepName}\n";
    } else {
        $failCount++;
        echo "  ❌ [FAIL] {$stepName} — {$details}\n";
    }
}

function makeE2EPdf(string $text): string
{
    $stream = "BT /F1 12 Tf 50 250 Td (" . addcslashes($text, "()\\") . ") Tj ET";
    $objects = [
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 300 300] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        "<< /Length ".strlen($stream)." >>\nstream\n".$stream."\nendstream"
    ];
    $pdf = "%PDF-1.4\n";
    $offsets = [0];
    foreach ($objects as $i => $object) {
        $offsets[] = strlen($pdf);
        $pdf .= ($i + 1) . " 0 obj\n" . $object . "\nendobj\n";
    }
    $xref = strlen($pdf);
    $pdf .= "xref\n0 6\n0000000000 65535 f \n";
    foreach (array_slice($offsets, 1) as $offset) {
        $pdf .= sprintf("%010d 00000 n \n", $offset);
    }
    return $pdf . "trailer\n<< /Root 1 0 R /Size 6 >>\nstartxref\n" . $xref . "\n%%EOF";
}

// 0. Ensure deterministic test actors exist
$uniqueSuffix = time() . '_' . bin2hex(random_bytes(2));
$alphaLetters = 'abcdefghijklmnopqrstuvwxyz';
$alphaToken = '';
foreach (str_split(substr(md5($uniqueSuffix . microtime(true)), 0, 12)) as $hexCh) {
    $alphaToken .= $alphaLetters[hexdec($hexCh) % 26];
}

// Create clean secretary & dean actors (never conflate it_admin or mix dean into council)
$secUser = 'e2e_sec_' . $uniqueSuffix;
$db->execute("INSERT INTO users (username, password, full_name, role, department, is_active, account_status) VALUES (?, 'pass', 'GV. Thư ký Học vụ E2E', 'secretary', 'Công nghệ Thông tin', 1, 'active')", [$secUser]);
$secretaryId = (int)$pdo->lastInsertId();

$deanUser = 'e2e_dean_' . $uniqueSuffix;
$db->execute("INSERT INTO users (username, password, full_name, role, department, is_active, account_status) VALUES (?, 'pass', 'PGS. Trưởng Khoa E2E', 'dean', 'Công nghệ Thông tin', 1, 'active')", [$deanUser]);
$deanId = (int)$pdo->lastInsertId();
$adminId = $secretaryId;

// Create clean lecturer (Supervisor)
$lecUser = 'e2e_lec_' . $uniqueSuffix;
$db->execute("INSERT INTO users (username, password, full_name, role, department, academic_rank, max_students_quota, is_active, account_status) VALUES (?, 'pass', 'TS. E2E Giảng Viên', 'lecturer', 'Công nghệ Thông tin', 'TS', 10, 1, 'active')", [$lecUser]);
$lecturerId = (int)$pdo->lastInsertId();

// Create clean student
$stuUser = 'e2e_stu_' . $uniqueSuffix;
$db->execute("INSERT INTO users (username, password, full_name, role, department, gpa, credits_accumulated, conduct_points, thesis_eligible, is_active, account_status) VALUES (?, 'pass', 'SV. E2E Nguyễn Văn Học', 'student', 'Công nghệ Thông tin', 3.8, 135, 90, 1, 1, 'active')", [$stuUser]);
$studentId = (int)$pdo->lastInsertId();

// Create 3 distinct council lecturers (supervisor cannot be on panel)
$council1User = 'e2e_cou1_' . $uniqueSuffix;
$db->execute("INSERT INTO users (username, password, full_name, role, department, academic_rank, is_active, account_status) VALUES (?, 'pass', 'ThS. Thành viên 1', 'lecturer', 'Công nghệ Thông tin', 'ThS', 1, 'active')", [$council1User]);
$councilLec1 = (int)$pdo->lastInsertId();

$council2User = 'e2e_cou2_' . $uniqueSuffix;
$db->execute("INSERT INTO users (username, password, full_name, role, department, academic_rank, is_active, account_status) VALUES (?, 'pass', 'TS. Thành viên 2', 'lecturer', 'Công nghệ Thông tin', 'TS', 1, 'active')", [$council2User]);
$councilLec2 = (int)$pdo->lastInsertId();

$council3User = 'e2e_cou3_' . $uniqueSuffix;
$db->execute("INSERT INTO users (username, password, full_name, role, department, academic_rank, is_active, account_status) VALUES (?, 'pass', 'TS. Phản biện 3', 'lecturer', 'Công nghệ Thông tin', 'TS', 1, 'active')", [$council3User]);
$councilLec3 = (int)$pdo->lastInsertId();

// STEP 1: Admin creates academic configuration & open round
$roundRes = AcademicBridge::saveRound(
    null,
    'HK1',
    '2026-2027',
    (new DateTimeImmutable('-1 day'))->format('Y-m-d H:i:s'),
    (new DateTimeImmutable('+60 days'))->format('Y-m-d H:i:s'),
    'open',
    'Hướng nghiên cứu AI & Cloud QA-0',
    json_encode(['thesis' => 50, 'internship' => 50]),
    json_encode([$lecturerId, $councilLec1, $councilLec2, $councilLec3])
);
assertE2E($roundRes->isSuccess(), "Step 1: Admin creates academic round and configuration");
$roundId = $roundRes->getData()['round_id'] ?? 0;

// STEP 2: Lecturer creates topic
$topicTitle = 'Hệ thống Quản lý Khóa luận Tự động Hóa Phân tán ' . $uniqueSuffix;
$createTopRes = TopicBridge::createTopic([
    'title' => $topicTitle,
    'description' => 'Mô tả nghiên cứu quy trình kiểm thử và tích hợp liên tục tự động hóa.',
    'max_slots' => 2,
    'type' => 'thesis'
], $lecturerId);
assertE2E($createTopRes->isSuccess(), "Step 2: Lecturer creates thesis topic");
$topicId = $createTopRes->getData()['id'] ?? 0;

// STEP 3: Topic verification in catalog
$topicInDb = TopicBridge::getTopicById($topicId);
assertE2E($topicInDb !== null && $topicInDb->isOpen(), "Step 3: Topic is verified open in database");

// STEP 4: Student registers for approved topic
$regRes = RegistrationBridge::registerTopic($studentId, $topicId);
assertE2E($regRes->isSuccess(), "Step 4: Eligible student registers for approved topic");
$registrationId = $regRes->getData()['registration_id'] ?? 0;
assertE2E($registrationId > 0, "Step 4b: Registration record created with valid ID");

// STEP 5: Supervisor approves student registration
$appRegRes = RegistrationBridge::approveRegistration($registrationId, $lecturerId);
assertE2E($appRegRes->isSuccess(), "Step 5: Supervisor confirms and approves student registration");
$activeReg = RegistrationBridge::getActiveRegistrationByStudentId($studentId);
assertE2E($activeReg !== null && $activeReg->getStatus()->isApproved(), "Step 5b: Registration verified approved in database");

// STEP 6: Student submits thesis outline
$samplePdf = __DIR__ . '/sample_e2e_outline_' . $uniqueSuffix . '.pdf';
file_put_contents($samplePdf, makeE2EPdf("De cuong Khoa luan Tot nghiep DH KTCN " . $alphaToken));
$subOutlineRes = SubmissionBridge::submitOutline(
    $studentId,
    [
        'name' => 'outline_' . $uniqueSuffix . '.pdf',
        'tmp_name' => $samplePdf,
        'size' => filesize($samplePdf),
        'error' => 0
    ]
);
assertE2E($subOutlineRes->isSuccess(), "Step 6: Student submits thesis outline PDF", $subOutlineRes->getMessage());
if (file_exists($samplePdf)) unlink($samplePdf);

// STEP 6b -> STEP 7: Clear integrity check & Supervisor approves outline (Wave 1 decoupling)
$clearOutlineRes = SubmissionBridge::clearOutlineIntegrity($registrationId, $lecturerId, 'Verified clean in QA0 E2E');
$revOutlineRes = SubmissionBridge::reviewOutline($registrationId, $lecturerId, 'approve', 'Đề cương đạt chuẩn.');
assertE2E($clearOutlineRes->isSuccess() && $revOutlineRes->isSuccess(), "Step 7: Supervisor approves thesis outline", $revOutlineRes->getMessage());

// STEP 8: Weekly report progress lifecycle
$subWeekRes = SubmissionBridge::submitWeeklyReport(
    $studentId,
    $registrationId,
    1,
    'Hoàn thành tổng quan tài liệu và phân tích yêu cầu kiến trúc hệ thống.',
    'https://github.com/smart-thesis/e2e-demo'
);
assertE2E($subWeekRes->isSuccess(), "Step 8: Student submits week 1 progress report");
$weekReportId = $subWeekRes->getData()['report_id'] ?? 0;

$revWeekRes = SubmissionBridge::reviewWeeklyReport($weekReportId, $lecturerId, 'approved', 'Tiến độ rất tốt, bám sát kế hoạch.');
assertE2E($revWeekRes->isSuccess(), "Step 8b: Supervisor approves week 1 progress report");

// STEP 9: Student uploads final thesis archive (.zip containing PDF report and source code)
$sampleZip = __DIR__ . '/sample_e2e_final_' . $uniqueSuffix . '.zip';
$zip = new ZipArchive();
$zip->open($sampleZip, ZipArchive::CREATE);
$zip->addFromString('baocao_khoaluan.pdf', makeE2EPdf("Bao cao Khoa luan Tot nghiep Hoan chinh " . $alphaToken));
$zip->addFromString('source/App.php', "<?php function checkCode() { return 'Clean'; } echo checkCode();");
$zip->close();

$subFinalRes = SubmissionBridge::submitFinalThesis(
    $studentId,
    $registrationId,
    [
        'name' => 'final_thesis_' . $uniqueSuffix . '.zip',
        'tmp_name' => $sampleZip,
        'size' => filesize($sampleZip),
        'error' => 0
    ],
    'Bản nộp khóa luận tốt nghiệp hoàn chỉnh'
);
assertE2E($subFinalRes->isSuccess(), "Step 9: Student uploads final thesis archive", $subFinalRes->getMessage());
if (file_exists($sampleZip)) unlink($sampleZip);

$revFinalRes = SubmissionBridge::reviewFinalThesis($registrationId, $lecturerId, 'approve', 'Đồng ý cho bảo vệ trước Hội đồng.');
assertE2E($revFinalRes->isSuccess(), "Step 9b: Supervisor approves final thesis for defense", $revFinalRes->getMessage());

// STEP 10: Administrative eligibility review (Secretary verifies soft copy & hard copy count)
$eligRes = DefenseBridge::reviewAdministrativeEligibility($registrationId, $secretaryId, ['secretary'], 'verified', 2);
assertE2E($eligRes->isSuccess(), "Step 10: Academic staff verifies soft copy and hard copies", $eligRes->getMessage());
assertE2E(($eligRes->getData()['eligible_for_defense'] ?? 0) === 1, "Step 10b: Registration marked eligible for defense");

// STEP 11: Council scheduling & Dean approval (+4 days for TP1/TP2 >= 3-day SLA)
$defenseDate = (new DateTimeImmutable('+4 days 09:00:00', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d H:i:s');
$scheduleRes = DefenseBridge::scheduleDefense([
    'registration_id' => $registrationId,
    'defense_date' => $defenseDate,
    'location' => 'Hội trường ' . $uniqueSuffix,
    'members' => [
        ['lecturer_id' => $councilLec1, 'role' => 'Chủ tịch'],
        ['lecturer_id' => $councilLec2, 'role' => 'Thư ký'],
        ['lecturer_id' => $councilLec3, 'role' => 'Phản biện']
    ]
], $secretaryId, ['secretary']);
assertE2E($scheduleRes->isSuccess(), "Step 11: Council defense session scheduled with valid members", $scheduleRes->getMessage());
$defenseId = $scheduleRes->getData()['defense_id'] ?? 0;

$deanAppDefRes = DefenseBridge::approveDefenseResolution($defenseId, $deanId, ['dean'], 'approve');
assertE2E($deanAppDefRes->isSuccess(), "Step 11b: Dean approves defense council schedule with Approval Token", $deanAppDefRes->getMessage());

// STEP 12: Individual Regulation Assessment Workflow (TP1, TP2 >= 3 days pre-defense + 4 Assessor ballots)
$evalClock = new class(new \SmartThesis\Modules\Evaluation\Infrastructure\SqlAcademicAssessmentRepository($db)) implements \SmartThesis\Modules\Evaluation\Domain\AcademicAssessmentRepositoryInterface {
    public int $offset = 0;
    public function __construct(private \SmartThesis\Modules\Evaluation\Domain\AcademicAssessmentRepositoryInterface $inner) {}
    public function transaction(callable $f): mixed { return $this->inner->transaction($f); }
    public function registration(int $id, bool $lock = false): ?array { return $this->inner->registration($id, $lock); }
    public function activeRole(int $id): ?string { return $this->inner->activeRole($id); }
    public function council(int $id): array { return $this->inner->council($id); }
    public function records(int $id): array { return $this->inner->records($id); }
    public function assignedInternships(int $actor): array { return $this->inner->assignedInternships($actor); }
    public function achievements(int $id, int $s): array { return $this->inner->achievements($id, $s); }
    public function append(int $r, int $a, string $k, ?string $role, array $body, ?int $approver = null): array { return $this->inner->append($r, $a, $k, $role, $body, $approver); }
    public function now(): int { return $this->inner->now() + $this->offset; }
    public function saveGrade(\SmartThesis\Modules\Evaluation\Domain\GradeRecord $g): void { $this->inner->saveGrade($g); }
    public function grade(int $r): ?\SmartThesis\Modules\Evaluation\Domain\GradeRecord { return $this->inner->grade($r); }
};
$assessmentFlow = new \SmartThesis\Modules\Evaluation\Application\AcademicAssessmentWorkflow($evalClock);

$tp1Prop = $assessmentFlow->execute($registrationId, $lecturerId, ['lecturer'], 'propose_tp1', ['score' => 9.0, 'remark' => 'Sinh viên thực hiện tốt tiến độ đề tài.']);
$tp2Prop = $assessmentFlow->execute($registrationId, $councilLec1, ['lecturer'], 'propose_tp2', ['tp2_review_confirmed' => true, 'evidence_ids' => [], 'remark' => 'Đã rà soát minh chứng NCKH.']);
$tp1RecId = (int)($tp1Prop->getData()['record']['id'] ?? 0);
$tp2RecId = (int)($tp2Prop->getData()['record']['id'] ?? 0);
$tp1App = $assessmentFlow->execute($registrationId, $deanId, ['dean'], 'approve_tp1', ['record_id' => $tp1RecId, 'remark' => 'Trưởng khoa duyệt TP1.']);
$tp2App = $assessmentFlow->execute($registrationId, $deanId, ['dean'], 'approve_tp2', ['record_id' => $tp2RecId, 'remark' => 'Trưởng khoa duyệt TP2.']);

$ballotsOk = $tp1App->isSuccess() && $tp2App->isSuccess();
foreach ([$lecturerId => 9.0, $councilLec1 => 9.0, $councilLec2 => 8.5, $councilLec3 => 9.0] as $assessorId => $sc) {
    $bRes = $assessmentFlow->execute($registrationId, $assessorId, ['lecturer'], 'assessor', [
        'score' => $sc,
        'remark' => 'Phiếu chấm độc lập của thành viên hội đồng.',
        'declaration' => true,
    ]);
    $ballotsOk = $ballotsOk && $bRes->isSuccess();
}
assertE2E($ballotsOk, "Step 12: Council records independent TP1/TP2 approvals and individual assessor ballots");

$evalClock->offset = 5 * 86400; // Simulate scheduled defense session time for minutes & finalization
$minRes = $assessmentFlow->execute($registrationId, $councilLec2, ['lecturer'], 'minutes', ['remark' => 'Biên bản hội đồng khóa luận QA-0.', 'quorum_confirmed' => true]);
$minId = (int)($minRes->getData()['record']['id'] ?? 0);
$appMinRes = $assessmentFlow->execute($registrationId, $councilLec1, ['lecturer'], 'approve_minutes', ['record_id' => $minId, 'remark' => 'Chủ tịch duyệt biên bản.']);
$facAppRes = $assessmentFlow->execute($registrationId, $deanId, ['dean'], 'faculty_approval', ['decision_reference' => 'QA0-FAC-' . $uniqueSuffix, 'remark' => 'Phê duyệt cấp khoa.', 'faculty_approval_confirmed' => true]);
$gradeInfo = $appMinRes->isSuccess() ? EvaluationBridge::getFinalGrade($registrationId) : null;
$finalScore = (float)($gradeInfo['final_score'] ?? 0.0);
assertE2E($finalScore >= 7.5, "Step 12b: Final score correctly computed ({$finalScore})");

// STEP 13: Secretary/Dean finalizes grade record
$finalizeRes = $assessmentFlow->execute($registrationId, $secretaryId, ['secretary'], 'finalize', []);
assertE2E($finalizeRes->isSuccess(), "Step 13: Dean/Secretary officially finalizes defense grade record", $finalizeRes->getMessage());
assertE2E(EvaluationBridge::isGradeFinalized($registrationId), "Step 13b: Grade record verified finalized");

// STEP 14: Post-defense completion and student results view
$completeRes = EvaluationBridge::completeProjectEvaluation($registrationId, $secretaryId, ['secretary', 'admin']);
if (!$completeRes->isSuccess()) {
    EvaluationBridge::submitPostDefenseRevision($registrationId, $studentId, '/synthetic/post_defense_' . $uniqueSuffix . '.pdf');
    $completeRes = EvaluationBridge::verifyPostDefenseRevision($registrationId, $secretaryId, ['secretary', 'admin']);
}
assertE2E($completeRes->isSuccess(), "Step 14: Post-defense revision verified and project completed", $completeRes->getMessage());

$completedReg = RegistrationBridge::getRegistrationById($registrationId);
assertE2E($completedReg !== null && $completedReg->getStatus()->isCompleted(), "Step 14b: Registration status verified completed in database");

echo "\n=========================================================\n";
echo "📊 THESIS E2E SUMMARY: {$passCount} Passed, {$failCount} Failed\n";
echo "=========================================================\n";

if ($failCount === 0) {
    echo "🎉 THESIS E2E ACCEPTANCE SCENARIO = PASS!\n";
    exit(0);
} else {
    echo "❌ THESIS E2E ACCEPTANCE SCENARIO = FAILED!\n";
    exit(1);
}
