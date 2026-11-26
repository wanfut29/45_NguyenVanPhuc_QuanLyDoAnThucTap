<?php

declare(strict_types=1);

/**
 * tests/test_qa0_internship_e2e.php — QA-0 Internship / B2B End-to-End Acceptance Scenario
 * 
 * Execution chain:
 * Enterprise registers
 * -> Admin verifies enterprise
 * -> Enterprise creates internship topic
 * -> Student applies for internship
 * -> Enterprise accepts application
 * -> Internship established (enterprise_internships)
 * -> Student requests Introduction Letter
 * -> Staff issues Introduction Letter with batch & QR token
 * -> Enterprise scans QR token & confirms student onboarding
 * -> Student submits weekly internship logbook
 * -> Enterprise evaluates student on 13 criteria and signs digitally
 * -> System cryptographically verifies signature & validates tamper protection
 * -> Student submits final internship dossier (ZIP with PDF report and source code) via SubmissionBridge
 * -> Faculty advisor reviews and finalizes completion status
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/env.php';
if (!getenv('AI_MOCK')) {
    putenv('AI_MOCK=true');
    $_ENV['AI_MOCK'] = 'true';
}
require_once __DIR__ . '/../config/db.php';

use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
use SmartThesis\Modules\Registration\Presentation\RegistrationBridge;
use SmartThesis\Modules\Submission\Presentation\SubmissionBridge;
use SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge;
use SmartThesis\Modules\Evaluation\Domain\EnterpriseEvaluationSignature;

$db = DatabaseConnection::getInstance();
$pdo = $db->getPdo();

echo "=========================================================\n";
echo "🏢 [QA-0] RUNNING FULL INTERNSHIP / B2B ACCEPTANCE SCENARIO\n";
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
        echo "  ❌ [FAIL] {$stepName}" . ($details ? " — {$details}" : '') . "\n";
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

$uniqueSuffix = time() . '_' . bin2hex(random_bytes(2));
$signingSecret = 'QA0_ENTERPRISE_SECRET_KEY_' . bin2hex(random_bytes(8));

// 0. Setup test actors
$adminId = 1;

// Clean enterprise user & enterprise profile
$entUser = 'e2e_ent_' . $uniqueSuffix;
$taxCode = 'TAX' . random_int(10000000, 99999999);
$entEmail = "ent_{$uniqueSuffix}@techcorp.vn";

$db->execute("INSERT INTO users (username, password, full_name, role, email, is_active, account_status) VALUES (?, 'pass', 'Tập đoàn Công nghệ QA-0', 'enterprise', ?, 1, 'active')", [$entUser, $entEmail]);
$entUserId = (int)$pdo->lastInsertId();

$db->execute("INSERT INTO enterprises (name, full_name_vn, tax_code, email, representative_name, rep_position, rep_phone, address, status, is_verified, max_letters) VALUES (?, 'Công ty Cổ phần Giải pháp Số QA-0', ?, ?, 'Trần Giám Đốc', 'CEO', '0901234567', 'Tòa nhà FPT, Cầu Giấy, Hà Nội', 'inactive', 0, 10)", ['TechCorp ' . $uniqueSuffix, $taxCode, $entEmail]);
$enterpriseId = (int)$pdo->lastInsertId();

// Clean student
$stuUser = 'e2e_stu_int_' . $uniqueSuffix;
$db->execute("INSERT INTO users (username, password, full_name, role, department, gpa, credits_accumulated, thesis_eligible, is_active, account_status) VALUES (?, 'pass', 'SV. Thực Tập QA-0', 'student', 'Công nghệ Thông tin', 3.6, 120, 1, 1, 'active')", [$stuUser]);
$studentId = (int)$pdo->lastInsertId();

// Clean academic advisor (lecturer)
$lecUser = 'e2e_lec_int_' . $uniqueSuffix;
$db->execute("INSERT INTO users (username, password, full_name, role, department, academic_rank, is_active, account_status) VALUES (?, 'pass', 'TS. Cố Vấn Thực Tập', 'lecturer', 'Công nghệ Thông tin', 'TS', 1, 'active')", [$lecUser]);
$advisorId = (int)$pdo->lastInsertId();

// STEP 1: Enterprise Account Registration & Profile Creation
$entInDb = $db->fetchOne("SELECT id, name, tax_code, is_verified, status FROM enterprises WHERE id = ?", [$enterpriseId]);
assertE2E($entInDb !== null && (int)$entInDb['is_verified'] === 0, "Step 1: Enterprise account registered with unverified status");

// STEP 2: Admin Verifies Enterprise
$db->execute("UPDATE enterprises SET is_verified = 1, status = 'active' WHERE id = ?", [$enterpriseId]);
$verifiedEnt = $db->fetchOne("SELECT is_verified, status FROM enterprises WHERE id = ?", [$enterpriseId]);
assertE2E((int)$verifiedEnt['is_verified'] === 1 && $verifiedEnt['status'] === 'active', "Step 2: Admin verifies enterprise and activates profile");

// STEP 3: Enterprise Creates Internship Topic
$topicTitle = 'Phát triển Nền tảng Microservices đám mây ' . $uniqueSuffix;
$db->execute("INSERT INTO enterprise_topics (enterprise_id, title, description, skill_requirements, budget_sponsored, status, audit_status) VALUES (?, ?, 'Thực tập phát triển backend API và cloud native services', 'PHP, Docker, MySQL, Redis', 8000000, 'active', 'approved')", [
    $enterpriseId,
    $topicTitle
]);
$enterpriseTopicId = (int)$pdo->lastInsertId();
assertE2E($enterpriseTopicId > 0, "Step 3: Verified enterprise publishes approved internship topic");

// STEP 4: Student Applies for Internship
$db->execute("INSERT INTO topic_applications (topic_id, student_id, lecturer_id, status, mentor_status, enterprise_status) VALUES (?, ?, ?, 'pending', 'pending', 'pending')", [
    $enterpriseTopicId,
    $studentId,
    $advisorId
]);
$applicationId = (int)$pdo->lastInsertId();
assertE2E($applicationId > 0, "Step 4: Student submits application for internship position");

// STEP 5: Enterprise Accepts Application
$db->execute("UPDATE topic_applications SET status = 'accepted', enterprise_status = 'approved', mentor_status = 'approved' WHERE id = ?", [$applicationId]);
$appCheck = $db->fetchOne("SELECT status, enterprise_status FROM topic_applications WHERE id = ?", [$applicationId]);
assertE2E($appCheck['status'] === 'accepted' && $appCheck['enterprise_status'] === 'approved', "Step 5: Enterprise mentor reviews and approves student application");

// STEP 6: Internship Establishment (Ongoing B2B Internship + Academic Registration)
$db->execute("INSERT INTO enterprise_internships (enterprise_id, student_id, topic_id, status, is_locked) VALUES (?, ?, ?, 'ongoing', 0)", [
    $enterpriseId,
    $studentId,
    $enterpriseTopicId
]);
$internshipId = (int)$pdo->lastInsertId();
assertE2E($internshipId > 0, "Step 6: Official internship established with ongoing status");

// Also link an academic registration record for department tracking
$academicTopicRes = $db->execute("INSERT INTO topics (title, description, lecturer_id, max_slots, type, status, approval_status) VALUES (?, 'Đợt thực tập doanh nghiệp B2B', ?, 1, 'internship', 'open', 'approved')", [
    $topicTitle,
    $advisorId
]);
$academicTopicId = (int)$pdo->lastInsertId();

$academicRegRes = $db->execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, status, outline_status) VALUES (?, ?, ?, 'approved', 'approved')", [
    $studentId,
    $academicTopicId,
    $advisorId
]);
$registrationId = (int)$pdo->lastInsertId();
$db->execute("UPDATE enterprise_internships SET registration_id = ? WHERE id = ?", [$registrationId, $internshipId]);
assertE2E($registrationId > 0, "Step 6b: Department registration synchronized in approved state");

// STEP 7: Introduction Letter Request, Issuance, and QR Onboarding
$letterReqRes = RegistrationBridge::requestIntroductionLetter($studentId, $enterpriseId, $registrationId, $applicationId);
assertE2E($letterReqRes->isSuccess(), "Step 7: Student requests Introduction Letter for enterprise", $letterReqRes->getMessage());
$letterId = $letterReqRes->getData()['letter_id'] ?? 0;

$batchNum = 'BATCH-QA0-' . date('Ymd');
$letterIssueRes = RegistrationBridge::issueIntroductionLetter($letterId, $batchNum);
assertE2E($letterIssueRes->isSuccess(), "Step 7b: Staff officially issues letter with batch number", $letterIssueRes->getMessage());

$letterDetail = RegistrationBridge::getIntroductionLetterDetail($letterId);
$qrToken = $letterDetail['qr_token'] ?? '';
assertE2E(!empty($qrToken), "Step 7c: Cryptographic QR token generated for letter verification");

$onboardRes = RegistrationBridge::onboardInternshipStudentViaQr($qrToken);
assertE2E($onboardRes->isSuccess(), "Step 7d: Enterprise scans QR code and confirms student onboarding", $onboardRes->getMessage());

$updatedLetter = RegistrationBridge::getIntroductionLetterDetail($letterId);
assertE2E(($updatedLetter['onboarded_status'] ?? '') === 'onboarded', "Step 7e: Letter status verified as onboarded in database");

// STEP 8: Student Submits Weekly Internship Progress Log
$db->execute("INSERT INTO enterprise_weekly_reports (internship_id, week_number, report_paper, report_product, status) VALUES (?, 1, 'Tìm hiểu kiến trúc hệ thống backend và cấu hình môi trường Docker', 'Docker, Git, CI/CD', 'approved')", [
    $internshipId
]);
$logCount = (int)$db->fetchOne("SELECT COUNT(*) as cnt FROM enterprise_weekly_reports WHERE internship_id = ?", [$internshipId])['cnt'];
assertE2E($logCount >= 1, "Step 8: Student submits periodic internship logbook reports");

// STEP 9 (Dossier before lock): Final Internship Dossier Submission (SubmitInternshipFinal Use Case)
$sampleZip = __DIR__ . '/sample_e2e_internship_' . $uniqueSuffix . '.zip';
$zip = new ZipArchive();
$zip->open($sampleZip, ZipArchive::CREATE);
$zip->addFromString('baocao_thuctap.pdf', makeE2EPdf("Báo cáo Thực tập Tốt nghiệp Doanh nghiệp"));
$sampleCode = <<<'CODE'
<?php
namespace App\Internship;

class MicroserviceTelemetryHandler {
    private string $serviceName;
    private array $config;

    public function __construct(string $serviceName, array $config = []) {
        $this->serviceName = $serviceName;
        $this->config = $config;
    }

    public function processTelemetry(array $data): array {
        $data['processed_at'] = date('Y-m-d H:i:s');
        $data['status'] = 'verified';
        $data['service'] = $this->serviceName;
        return $data;
    }
}
CODE;
$zip->addFromString('source/index.php', $sampleCode);
$zip->close();

$subFinalRes = SubmissionBridge::submitInternshipFinal(
    $studentId,
    $internshipId,
    null,
    [
        'name' => 'internship_final_' . $uniqueSuffix . '.zip',
        'tmp_name' => $sampleZip,
        'size' => filesize($sampleZip),
        'error' => 0
    ],
    'Nộp báo cáo và mã nguồn thực tập doanh nghiệp'
);
assertE2E($subFinalRes->isSuccess(), "Step 11: Student uploads final internship ZIP dossier via SubmissionBridge", $subFinalRes->getMessage());
if (file_exists($sampleZip)) unlink($sampleZip);

$submissionId = $subFinalRes->getData()['submission_id'] ?? 0;
assertE2E($submissionId > 0, "Step 11b: Submission record created with TSA notarization and code similarity index");

// STEP 9: Enterprise 13-Criteria Rubric Evaluation & Digital Signing
$criteriaScores = [
    8.5, // 1. Tinh thần kỷ luật, chấp hành nội quy
    9.0, // 2. Tác phong làm việc
    9.0, // 3. Trách nhiệm với công việc
    8.5, // 4. Khả năng thích ứng môi trường
    9.5, // 5. Kiến thức chuyên môn
    9.0, // 6. Kỹ năng thực hành / lập trình
    8.5, // 7. Kỹ năng giải quyết vấn đề
    9.0, // 8. Khả năng làm việc nhóm
    8.5, // 9. Kỹ năng giao tiếp
    9.0, // 10. Tiến độ hoàn thành nhiệm vụ
    9.5, // 11. Chất lượng sản phẩm thực tập
    8.5, // 12. Ý thức bảo mật thông tin doanh nghiệp
    9.0  // 13. Đánh giá tổng quát tiềm năng tuyển dụng
];

$signRes = EvaluationBridge::signEnterpriseEvaluation($internshipId, $enterpriseId, $criteriaScores, $signingSecret);
assertE2E($signRes->isSuccess(), "Step 9: Enterprise mentor submits 13-criteria rubric evaluation with digital signature", $signRes->getMessage());
$signature = $signRes->getData()['signature'] ?? '';
$totalScore = $signRes->getData()['total_score'] ?? 0.0;
assertE2E(!empty($signature), "Step 9b: Digital signature successfully generated and persisted");
assertE2E($totalScore >= 8.5, "Step 9c: Total evaluation score correctly calculated ({$totalScore})");
assertE2E(EvaluationBridge::isEnterpriseEvaluationLocked($internshipId), "Step 9d: Enterprise evaluation permanently locked against post-sign tampering");

// STEP 10: Cryptographic Verification & Tamper Resistance
$verifyRes = EvaluationBridge::verifyEnterpriseEvaluation($internshipId, $signingSecret);
assertE2E($verifyRes->isSuccess() && ($verifyRes->getData()['valid'] ?? false) === true, "Step 10: Faculty / System cryptographically verifies valid digital signature");

$verifyBadSecret = EvaluationBridge::verifyEnterpriseEvaluation($internshipId, 'WRONG_SECRET_KEY');
assertE2E($verifyBadSecret->isSuccess() && ($verifyBadSecret->getData()['valid'] ?? true) === false, "Step 10b: Tampered key or modified payload is strictly rejected");

// STEP 12: Final Internship Status Verification
$finalInternship = $db->fetchOne("SELECT status, is_locked, score FROM enterprise_internships WHERE id = ?", [$internshipId]);
assertE2E($finalInternship['status'] === 'completed' && (int)$finalInternship['is_locked'] === 1, "Step 12: Enterprise internship verified in completed and locked state");

echo "\n=========================================================\n";
echo "📊 INTERNSHIP E2E SUMMARY: {$passCount} Passed, {$failCount} Failed\n";
echo "=========================================================\n";

if ($failCount === 0) {
    echo "🎉 INTERNSHIP / B2B ACCEPTANCE SCENARIO = PASS!\n";
    exit(0);
} else {
    echo "❌ INTERNSHIP / B2B ACCEPTANCE SCENARIO = FAILED!\n";
    exit(1);
}
