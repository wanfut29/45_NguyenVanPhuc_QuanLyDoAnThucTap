<?php

declare(strict_types=1);

/**
 * tests/test_submission_module.php — Comprehensive Unit & Integration Tests for Milestone 6.1 (Submission Module)
 */

require_once __DIR__ . '/../config/db.php';

use SmartThesis\Modules\Registration\Domain\Registration;
use SmartThesis\Modules\Registration\Domain\RegistrationStatus;
use SmartThesis\Modules\Registration\Infrastructure\SqlRegistrationRepository;
use SmartThesis\Modules\Registration\Presentation\RegistrationBridge;
use SmartThesis\Modules\Submission\Application\AuthorizeFileDownload;
use SmartThesis\Modules\Submission\Application\ReviewFinalThesis;
use SmartThesis\Modules\Submission\Application\ReviewOutline;
use SmartThesis\Modules\Submission\Application\ReviewWeeklyReport;
use SmartThesis\Modules\Submission\Application\SubmitFinalThesis;
use SmartThesis\Modules\Submission\Application\SubmitOutline;
use SmartThesis\Modules\Submission\Application\SubmitWeeklyReport;
use SmartThesis\Modules\Submission\Domain\FinalSubmission;
use SmartThesis\Modules\Submission\Domain\FinalSubmissionStatus;
use SmartThesis\Modules\Submission\Domain\IntegrityScannerInterface;
use SmartThesis\Modules\Submission\Domain\Outline;
use SmartThesis\Modules\Submission\Domain\OutlineStatus;
use SmartThesis\Modules\Submission\Domain\PlagiarismAssessment;
use SmartThesis\Modules\Submission\Domain\PlagiarismStatus;
use SmartThesis\Modules\Submission\Domain\SubmissionRepositoryInterface;
use SmartThesis\Modules\Submission\Domain\WeeklyReport;
use SmartThesis\Modules\Submission\Domain\WeeklyReportRepositoryInterface;
use SmartThesis\Modules\Submission\Domain\WeeklyReportStatus;
use SmartThesis\Modules\Submission\Infrastructure\IntegrityScannerAdapter;
use SmartThesis\Modules\Submission\Infrastructure\SqlSubmissionRepository;
use SmartThesis\Modules\Submission\Infrastructure\SqlWeeklyReportRepository;
use SmartThesis\Modules\Submission\Presentation\SubmissionBridge;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
use SmartThesis\Shared\Infrastructure\Storage\LocalStorageAdapter;

echo "=========================================================\n";
echo "🧪 [Smart-Thesis] RUNNING SUBMISSION MODULE TEST SUITE (M6.1)\n";
echo "=========================================================\n\n";

$passCount = 0;
$failCount = 0;

function assertTest(bool $condition, string $testName, string $detail = ''): void
{
    global $passCount, $failCount;
    if ($condition) {
        $passCount++;
        echo "  ✅ [PASS] {$testName}\n";
    } else {
        $failCount++;
        echo "  ❌ [FAIL] {$testName}" . ($detail ? " — {$detail}" : '') . "\n";
    }
}

$db = DatabaseConnection::getInstance();
$tx = new \SmartThesis\Modules\Submission\Infrastructure\SqlSubmissionTransaction($db);
$subRepo = new SqlSubmissionRepository($db);
$weeklyRepo = new SqlWeeklyReportRepository($db);
$storageFixtureRoot=sys_get_temp_dir().'/m61r_storage_'.bin2hex(random_bytes(8));
$testStorage = new LocalStorageAdapter($storageFixtureRoot);

// =========================================================================
// SECTION 1: PSR-4 Autoloading & Class Existence
// =========================================================================
echo "--- SECTION 1: PSR-4 Autoloading & Class Existence ---\n";
assertTest(class_exists(OutlineStatus::class), "OutlineStatus class autoloaded via PSR-4");
assertTest(class_exists(Outline::class), "Outline domain entity autoloaded via PSR-4");
assertTest(class_exists(WeeklyReportStatus::class), "WeeklyReportStatus class autoloaded via PSR-4");
assertTest(class_exists(WeeklyReport::class), "WeeklyReport domain entity autoloaded via PSR-4");
assertTest(class_exists(FinalSubmissionStatus::class), "FinalSubmissionStatus class autoloaded via PSR-4");
assertTest(class_exists(PlagiarismStatus::class), "PlagiarismStatus class autoloaded via PSR-4");
assertTest(class_exists(PlagiarismAssessment::class), "PlagiarismAssessment class autoloaded via PSR-4");
assertTest(class_exists(FinalSubmission::class), "FinalSubmission domain entity autoloaded via PSR-4");
assertTest(interface_exists(SubmissionRepositoryInterface::class), "SubmissionRepositoryInterface autoloaded via PSR-4");
assertTest(interface_exists(WeeklyReportRepositoryInterface::class), "WeeklyReportRepositoryInterface autoloaded via PSR-4");
assertTest(interface_exists(IntegrityScannerInterface::class), "IntegrityScannerInterface autoloaded via PSR-4");
assertTest(class_exists(SqlSubmissionRepository::class), "SqlSubmissionRepository autoloaded via PSR-4");
assertTest(class_exists(SqlWeeklyReportRepository::class), "SqlWeeklyReportRepository autoloaded via PSR-4");
assertTest(class_exists(IntegrityScannerAdapter::class), "IntegrityScannerAdapter autoloaded via PSR-4");
assertTest(class_exists(SubmitOutline::class), "SubmitOutline use case autoloaded via PSR-4");
assertTest(class_exists(ReviewOutline::class), "ReviewOutline use case autoloaded via PSR-4");
assertTest(class_exists(SubmitWeeklyReport::class), "SubmitWeeklyReport use case autoloaded via PSR-4");
assertTest(class_exists(ReviewWeeklyReport::class), "ReviewWeeklyReport use case autoloaded via PSR-4");
assertTest(class_exists(SubmitFinalThesis::class), "SubmitFinalThesis use case autoloaded via PSR-4");
assertTest(class_exists(ReviewFinalThesis::class), "ReviewFinalThesis use case autoloaded via PSR-4");
assertTest(class_exists(AuthorizeFileDownload::class), "AuthorizeFileDownload use case autoloaded via PSR-4");
assertTest(class_exists(SubmissionBridge::class), "SubmissionBridge facade autoloaded via PSR-4");

// =========================================================================
// SECTION 2: Domain Entity & Value Object Invariants
// =========================================================================
echo "\n--- SECTION 2: Domain Entity & Value Object Invariants ---\n";

// OutlineStatus
$statusSubmitted = new OutlineStatus(OutlineStatus::SUBMITTED);
assertTest($statusSubmitted->isSubmitted(), "OutlineStatus::SUBMITTED correctly reports isSubmitted");
assertTest(!$statusSubmitted->isApproved(), "OutlineStatus::SUBMITTED is not approved");

$statusApproved = new OutlineStatus(OutlineStatus::APPROVED);
assertTest($statusApproved->isApproved(), "OutlineStatus::APPROVED correctly reports isApproved");

$invalidStatusCaught = false;
try {
    new OutlineStatus('invalid_status');
} catch (InvalidArgumentException $e) {
    $invalidStatusCaught = true;
}
assertTest($invalidStatusCaught, "OutlineStatus rejects invalid status string");

// Outline Entity
$outline = Outline::createSubmitted(100, '/storage/outlines/test.pdf', 'abc123hash');
assertTest($outline->getRegistrationId() === 100, "Outline getRegistrationId returns 100");
assertTest($outline->isSubmitted(), "Outline starts in submitted status");
assertTest(!$outline->isApproved(), "Outline is not yet approved");

$outline->approve();
assertTest($outline->isApproved(), "Outline::approve transitions status to approved");
assertTest($outline->getApprovedAt() !== null, "Outline approvedAt timestamp is set");

// Invariant INV-SUB-02: cannot resubmit when approved
$invSub02Caught = false;
try {
    $outline->resubmit('/storage/outlines/new.pdf');
} catch (DomainException $e) {
    $invSub02Caught = true;
}
assertTest($invSub02Caught, "Outline::resubmit rejects resubmission when outline is approved (INV-SUB-02)");

// WeeklyReport Entity & Week validation
$invalidWeekCaught = false;
try {
    new WeeklyReport(null, 100, 0, 'paper', 'product');
} catch (InvalidArgumentException $e) {
    $invalidWeekCaught = true;
}
assertTest($invalidWeekCaught, "WeeklyReport rejects weekNumber = 0");

$invalidWeek16Caught = false;
try {
    new WeeklyReport(null, 100, 16, 'paper', 'product');
} catch (InvalidArgumentException $e) {
    $invalidWeek16Caught = true;
}
assertTest($invalidWeek16Caught, "WeeklyReport rejects weekNumber = 16 (max is 15)");

$validWeeklyReport = WeeklyReport::create(100, 5, 'Paper content W5', 'Product code W5', '/storage/reports/w5.zip');
assertTest($validWeeklyReport->getWeekNumber() === 5, "WeeklyReport allows valid week 5");
assertTest($validWeeklyReport->getStatus()->isPending(), "WeeklyReport starts in pending status");

$validWeeklyReport->review(WeeklyReportStatus::APPROVED, 'Good progress!');
assertTest($validWeeklyReport->getStatus()->isApproved(), "WeeklyReport transitions to approved on review");
assertTest($validWeeklyReport->getLecturerComment() === 'Good progress!', "WeeklyReport comment saved");

// PlagiarismAssessment & Invariant INV-SUB-05
$passedAssessment = new PlagiarismAssessment(15.5);
assertTest($passedAssessment->isPassed(), "PlagiarismAssessment with score 15.5% (< 30%) is PASSED (INV-SUB-05)");
assertTest(!$passedAssessment->isFailed(), "PlagiarismAssessment with 15.5% is not failed");

$failedAssessment = new PlagiarismAssessment(30.0);
assertTest($failedAssessment->isFailed(), "PlagiarismAssessment with score 30.0% (>= 30%) is FAILED (INV-SUB-05 / legacy threshold)");

$highFailedAssessment = new PlagiarismAssessment(85.0);
assertTest($highFailedAssessment->isFailed(), "PlagiarismAssessment with score 85.0% is FAILED");

// =========================================================================
// SECTION 3: Outline Lifecycle Integration Tests
// =========================================================================
echo "\n--- SECTION 3: Outline Lifecycle Integration Tests ---\n";

// Bảo toàn và tạm mở hạn nộp deadline_thesis để kiểm thử độc lập ngày thực thi
$origDeadlineThesisRow = $db->fetchOne("SELECT setting_value FROM system_settings WHERE setting_key = 'deadline_thesis' LIMIT 1");
$futureDeadlineThesis = (new DateTimeImmutable('+30 days'))->format('Y-m-d H:i:s');
$db->execute(
    "INSERT INTO system_settings (setting_key, setting_value) VALUES ('deadline_thesis', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)",
    [$futureDeadlineThesis]
);
register_shutdown_function(static function () use ($db, $origDeadlineThesisRow): void {
    try {
        if (is_array($origDeadlineThesisRow) && array_key_exists('setting_value', $origDeadlineThesisRow)) {
            $db->execute("UPDATE system_settings SET setting_value = ? WHERE setting_key = 'deadline_thesis'", [$origDeadlineThesisRow['setting_value']]);
        } else {
            $db->execute("DELETE FROM system_settings WHERE setting_key = 'deadline_thesis'");
        }
        $db->execute("DELETE FROM weekly_reports WHERE registration_id = 9991");
        $db->execute("DELETE FROM submissions WHERE registration_id = 9991");
        $db->execute("DELETE FROM registrations WHERE id = 9991");
        $db->execute("DELETE FROM topics WHERE id = 9991");
        $db->execute("DELETE FROM users WHERE id IN (9991, 9992, 9993)");
    } catch (\Throwable) {
    }
});

// Tạo dữ liệu sinh viên, giảng viên, đề tài mẫu cho kiểm thử
$db->execute("DELETE FROM registrations WHERE student_id = 9991");
$db->execute("DELETE FROM users WHERE id IN (9991, 9992, 9993)");
$db->execute("DELETE FROM topics WHERE id = 9991");

$db->execute("INSERT INTO users (id, username, password, full_name, email, role, is_active) 
              VALUES (9991, 'sv_sub_test', 'hash', 'Sinh Vien Sub Test', 'sv_sub@test.vn', 'student', 1)");
$db->execute("INSERT INTO users (id, username, password, full_name, email, role, is_active) 
              VALUES (9992, 'gv_sub_test', 'hash', 'Giang Vien Sub Test', 'gv_sub@test.vn', 'lecturer', 1)");
$db->execute("INSERT INTO users (id, username, password, full_name, email, role, is_active) 
              VALUES (9993, 'gv_unrelated', 'hash', 'Giang Vien Unrelated', 'gv_unrelated@test.vn', 'lecturer', 1)");

$db->execute("INSERT INTO topics (id, title, description, lecturer_id, max_slots, status, approval_status, type)
              VALUES (9991, 'De Tai Kiem Thu Submission', 'Mo ta', 9992, 2, 'open', 'approved', 'thesis')");

// Tạo hồ sơ đăng ký ban đầu ở trạng thái pending
$db->execute("INSERT INTO registrations (id, student_id, topic_id, lecturer_id, status, outline_status)
              VALUES (9991, 9991, 9991, 9992, 'pending', 'none')");

// Test file tạm
$tempOutlinePath = tempnam(sys_get_temp_dir(), 'test_outline_') . '.pdf';
file_put_contents($tempOutlinePath, "%PDF-1.4 Mock outline document content for testing");

$mockOutlineFile = [
    'name'     => 'de_cuong_tot_nghiep.pdf',
    'tmp_name' => $tempOutlinePath,
    'size'     => filesize($tempOutlinePath),
    'error'    => UPLOAD_ERR_OK,
];

// Thử nộp đề cương khi đăng ký chưa approved (INV-SUB-01)
$regGateway = new \SmartThesis\Modules\Submission\Infrastructure\RegistrationGateway();
$cleanScanner = new IntegrityScannerAdapter($db, new class {
    public function scanOutline(int $id, string $path): array {
        return ['score'=>0.0, 'status'=>'passed', 'report'=>'Verified clean fixture', 'hash'=>hash_file('sha256', $path), 'vector'=>null];
    }
});
$submitOutlineUseCase = new SubmitOutline($subRepo, $cleanScanner, $testStorage, $tx, $regGateway);
$resultPendingReg = $submitOutlineUseCase->execute(9991, $mockOutlineFile);
assertTest(!$resultPendingReg->isSuccess(), "SubmitOutline rejects when registration is pending (INV-SUB-01)");

// Phê duyệt đăng ký
$db->execute("UPDATE registrations SET status = 'approved' WHERE id = 9991");

// Nộp đề cương thành công
$resultSubmitOk = $submitOutlineUseCase->execute(9991, $mockOutlineFile);
assertTest($resultSubmitOk->isSuccess(), "SubmitOutline succeeds when registration is approved");

// Kiểm tra trong CSDL
$savedReg = $db->fetchOne("SELECT outline_status, outline_file, outline_content_hash, plagiarism_status FROM registrations WHERE id = 9991");
assertTest($savedReg['outline_status'] === 'submitted', "registrations.outline_status is updated to 'submitted'");
assertTest(!empty($savedReg['outline_file']), "registrations.outline_file stores stored path");
assertTest(!empty($savedReg['outline_content_hash']), "registrations.outline_content_hash is generated");

// Giảng viên phê duyệt đề cương
$reviewOutlineUseCase = new ReviewOutline($subRepo, $tx, $regGateway);

// IDOR: Giảng viên không liên quan (9993) cố phê duyệt
$resultIdorLecturer = $reviewOutlineUseCase->execute(9991, 9993, 'approve');
assertTest(!$resultIdorLecturer->isSuccess(), "ReviewOutline blocks unrelated Lecturer B (IDOR Protection)");

// Trưởng khoa / Dean override từ chối đề cương khi đang ở trạng thái submitted
$resultDeanReject = $reviewOutlineUseCase->execute(9991, 9999, 'reject', 'Yêu cầu mở rộng mục tiêu nghiên cứu', true);
assertTest($resultDeanReject->isSuccess(), "ReviewOutline allows Dean override with rejection reason");

$rejectedReg = $db->fetchOne("SELECT outline_status, rejection_reason FROM registrations WHERE id = 9991");
assertTest($rejectedReg['outline_status'] === 'rejected', "registrations.outline_status transitioned to 'rejected'");
assertTest($rejectedReg['rejection_reason'] === 'Yêu cầu mở rộng mục tiêu nghiên cứu', "Rejection reason saved");

// Sau khi bị từ chối, sinh viên được phép nộp lại
$resultResubmitAfterReject = $submitOutlineUseCase->execute(9991, $mockOutlineFile);
assertTest($resultResubmitAfterReject->isSuccess(), "SubmitOutline allows resubmission after outline was rejected");

$resubmittedReg = $db->fetchOne("SELECT outline_status FROM registrations WHERE id = 9991");
assertTest($resubmittedReg['outline_status'] === 'submitted', "registrations.outline_status transitioned back to 'submitted'");

// Giảng viên chính chủ (9992) phê duyệt đề cương
$resultApproveOk = $reviewOutlineUseCase->execute(9991, 9992, 'approve');
assertTest($resultApproveOk->isSuccess(), "ReviewOutline succeeds for authorized supervisor");

$approvedReg = $db->fetchOne("SELECT outline_status, start_date FROM registrations WHERE id = 9991");
assertTest($approvedReg['outline_status'] === 'approved', "registrations.outline_status is updated to 'approved'");
assertTest(!empty($approvedReg['start_date']), "registrations.start_date is automatically set upon outline approval");

// Sinh viên cố nộp lại khi đề cương đã approved (INV-SUB-02)
$resultResubmitBlocked = $submitOutlineUseCase->execute(9991, $mockOutlineFile);
assertTest(!$resultResubmitBlocked->isSuccess(), "SubmitOutline blocks resubmission when outline is approved (INV-SUB-02)");

// =========================================================================
// SECTION 4: Weekly Report Lifecycle Integration Tests
// =========================================================================
echo "\n--- SECTION 4: Weekly Report Lifecycle Integration Tests ---\n";

$submitWeeklyUseCase = new SubmitWeeklyReport($weeklyRepo, $testStorage, $tx, $regGateway);
$reviewWeeklyUseCase = new ReviewWeeklyReport($weeklyRepo, $regGateway);

// Kiểm tra phạm vi tuần không hợp lệ
$resWeek0 = $submitWeeklyUseCase->execute(9991, 9991, 0, 'Paper W0', 'Product W0');
assertTest(!$resWeek0->isSuccess(), "SubmitWeeklyReport rejects weekNumber = 0");

$resWeek16 = $submitWeeklyUseCase->execute(9991, 9991, 16, 'Paper W16', 'Product W16');
assertTest(!$resWeek16->isSuccess(), "SubmitWeeklyReport rejects weekNumber = 16");

// IDOR: Sinh viên khác (ID 8888) cố nộp báo cáo cho reg 9991
$resIdorStudent = $submitWeeklyUseCase->execute(8888, 9991, 1, 'Paper', 'Product');
assertTest(!$resIdorStudent->isSuccess(), "SubmitWeeklyReport blocks unauthorized Student (IDOR Protection)");

// Nộp báo cáo tuần 1 thành công
$resWeek1 = $submitWeeklyUseCase->execute(9991, 9991, 1, 'Tài liệu nghiên cứu Tuần 1', 'Thiết kế sơ bộ kiến trúc');
assertTest($resWeek1->isSuccess(), "SubmitWeeklyReport succeeds for valid week 1");
$reportId1 = $resWeek1->getData()['report_id'];

$reportInDb = $db->fetchOne("SELECT * FROM weekly_reports WHERE id = ?", [$reportId1]);
assertTest($reportInDb['week_number'] == 1, "weekly_reports.week_number is 1");
assertTest($reportInDb['status'] === 'pending', "weekly_reports.status is 'pending'");

// Idempotency: Nộp lại cùng Tuần 1 -> Cập nhật bản ghi hiện có, không tạo bản ghi mới
$resWeek1Update = $submitWeeklyUseCase->execute(9991, 9991, 1, 'Tài liệu nghiên cứu Tuần 1 (Bổ sung)', 'Thiết kế chi tiết module');
assertTest($resWeek1Update->isSuccess(), "SubmitWeeklyReport succeeds on resubmission for week 1 (Idempotency)");
assertTest($resWeek1Update->getData()['report_id'] === $reportId1, "Resubmission preserves existing report_id without duplicate");
assertTest($resWeek1Update->getData()['is_update'] === true, "is_update flag is true");

$countWeek1 = (int)$db->fetchOne("SELECT COUNT(*) as cnt FROM weekly_reports WHERE registration_id = 9991 AND week_number = 1")['cnt'];
assertTest($countWeek1 === 1, "Database contains exactly 1 report record for week 1");

// Giảng viên đánh giá báo cáo tuần
// IDOR: Giảng viên 9993 không liên quan cố đánh giá
$resIdorReview = $reviewWeeklyUseCase->execute($reportId1, 9993, 'approved', 'Tốt');
assertTest(!$resIdorReview->isSuccess(), "ReviewWeeklyReport blocks unrelated Lecturer B (IDOR Protection)");

// Giảng viên chính chủ 9992 đánh giá
$resReviewOk = $reviewWeeklyUseCase->execute($reportId1, 9992, 'approved', 'Tiến độ rất tốt, tiếp tục phát huy!');
assertTest($resReviewOk->isSuccess(), "ReviewWeeklyReport succeeds for authorized supervisor");

$reviewedReport = $db->fetchOne("SELECT status, lecturer_comment FROM weekly_reports WHERE id = ?", [$reportId1]);
assertTest($reviewedReport['status'] === 'approved', "weekly_reports.status updated to 'approved'");
assertTest($reviewedReport['lecturer_comment'] === 'Tiến độ rất tốt, tiếp tục phát huy!', "weekly_reports.lecturer_comment saved");

// =========================================================================
// SECTION 5: Final Submission Pipeline Integration Tests
// =========================================================================
echo "\n--- SECTION 5: Final Submission Pipeline Integration Tests ---\n";

$submitFinalUseCase = new SubmitFinalThesis($subRepo, new IntegrityScannerAdapter($db), $testStorage, $tx, new \SmartThesis\Modules\Submission\Infrastructure\ZipSubmissionValidator(), $regGateway);
$reviewFinalUseCase = new ReviewFinalThesis($subRepo, $tx, $regGateway);

// Tạo các tệp ZIP kiểm thử:
// ZIP 1: Không có PDF
$zipNoPdfPath = tempnam(sys_get_temp_dir(), 'test_nopdf_') . '.zip';
$zip1 = new ZipArchive();
$zip1->open($zipNoPdfPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
$zip1->addFromString('main.php', '<?php echo "Hello World"; ?>');
$zip1->close();

// ZIP 2: Không có source code
$zipNoSourcePath = tempnam(sys_get_temp_dir(), 'test_nosource_') . '.zip';
$zip2 = new ZipArchive();
$zip2->open($zipNoSourcePath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
$zip2->addFromString('report.pdf', '%PDF-1.4 Mock Report');
$zip2->close();

// ZIP 3: Hợp lệ (Có cả PDF và mã nguồn)
$zipValidPath = tempnam(sys_get_temp_dir(), 'test_valid_') . '.zip';
$zip3 = new ZipArchive();
$zip3->open($zipValidPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
$zip3->addFromString('final_report.pdf', '%PDF-1.4 Mock Thesis Final Report');
$zip3->addFromString('app/index.php', '<?php function calculateProjectProgress($completed, $total) { return $total > 0 ? round($completed / $total * 100, 2) : 0; } echo calculateProjectProgress(3, 8); ?>');
$zip3->addFromString('app/script.js', 'console.log("Frontend code");');
$zip3->close();

// 1. Kiểm tra điều kiện INV-SUB-03 (Outline chưa duyệt)
$db->execute("UPDATE registrations SET outline_status = 'pending' WHERE id = 9991");
$resOutlineNotApproved = $submitFinalUseCase->execute(9991, 9991, [
    'name'     => 'project.zip',
    'tmp_name' => $zipValidPath,
    'size'     => filesize($zipValidPath),
    'error'    => UPLOAD_ERR_OK
]);
assertTest(!$resOutlineNotApproved->isSuccess(), "SubmitFinalThesis rejects when outline is not approved (INV-SUB-03)");

// Khôi phục outline approved
$db->execute("UPDATE registrations SET outline_status = 'approved' WHERE id = 9991");

// 2. Kiểm tra INV-SUB-04: ZIP thiếu file báo cáo PDF
$resMissingPdf = $submitFinalUseCase->execute(9991, 9991, [
    'name'     => 'project.zip',
    'tmp_name' => $zipNoPdfPath,
    'size'     => filesize($zipNoPdfPath),
    'error'    => UPLOAD_ERR_OK
]);
assertTest(!$resMissingPdf->isSuccess(), "SubmitFinalThesis rejects ZIP without PDF report (INV-SUB-04)");
assertTest(str_contains($resMissingPdf->getMessage(), 'Thiếu file báo cáo (.PDF)'), "Error message specifies missing PDF");

// 3. Kiểm tra INV-SUB-04: ZIP thiếu mã nguồn
$resMissingSource = $submitFinalUseCase->execute(9991, 9991, [
    'name'     => 'project.zip',
    'tmp_name' => $zipNoSourcePath,
    'size'     => filesize($zipNoSourcePath),
    'error'    => UPLOAD_ERR_OK
]);
assertTest(!$resMissingSource->isSuccess(), "SubmitFinalThesis rejects ZIP without source code (INV-SUB-04)");
assertTest(str_contains($resMissingSource->getMessage(), 'Thiếu mã nguồn sản phẩm'), "Error message specifies missing source code");

// 4. Nộp ZIP hợp lệ thành công
$resFinalOk = $submitFinalUseCase->execute(9991, 9991, [
    'name'     => 'final_smart_thesis.zip',
    'tmp_name' => $zipValidPath,
    'size'     => filesize($zipValidPath),
    'error'    => UPLOAD_ERR_OK
], 'Bản nộp hoàn chỉnh kèm tài liệu hướng dẫn triển khai');

assertTest($resFinalOk->isSuccess(), "SubmitFinalThesis succeeds for valid ZIP containing PDF and source code");
$submissionId = $resFinalOk->getData()['submission_id'] ?? 0;

// Kiểm tra bản ghi trong bảng submissions
$submissionInDb = $db->fetchOne("SELECT * FROM submissions WHERE id = ?", [$submissionId]);
assertTest(!empty($submissionInDb['copyright_hash']), "submissions.copyright_hash is populated by TSA notarization");
assertTest(!empty($submissionInDb['tsa_serial']), "submissions.tsa_serial is populated");
assertTest($submissionInDb['status'] === 'pending', "submissions.status starts as pending");

// Kiểm tra cập nhật cột downstream của registrations
$finalStatusInReg = $db->fetchOne("SELECT final_submission_status FROM registrations WHERE id = 9991")['final_submission_status'];
assertTest($finalStatusInReg === 'submitted', "registrations.final_submission_status is updated to 'submitted'");

// Capability Query cho Defense: isFinalSubmissionApproved trước khi duyệt
assertTest(!SubmissionBridge::isFinalSubmissionApproved(9991), "SubmissionBridge::isFinalSubmissionApproved is false before lecturer approval");

// Giảng viên hướng dẫn duyệt sản phẩm cuối kỳ
// IDOR: Giảng viên khác cố duyệt
$resIdorFinal = $reviewFinalUseCase->execute(9991, 9993, 'approve');
assertTest(!$resIdorFinal->isSuccess(), "ReviewFinalThesis blocks unrelated Lecturer B (IDOR Protection)");

// Giảng viên chính chủ duyệt
$resReviewFinalOk = $reviewFinalUseCase->execute(9991, 9992, 'approve');
assertTest($resReviewFinalOk->isSuccess(), "ReviewFinalThesis succeeds for authorized supervisor");

$finalRegAfterReview = $db->fetchOne("SELECT final_submission_status FROM registrations WHERE id = 9991")['final_submission_status'];
assertTest($finalRegAfterReview === 'approved', "registrations.final_submission_status is updated to 'approved'");

// Capability Query cho Defense sau khi duyệt
assertTest(SubmissionBridge::isFinalSubmissionApproved(9991), "SubmissionBridge::isFinalSubmissionApproved is now true (Defense Prerequisite satisfied)");

// =========================================================================
// SECTION 6: Transaction Boundary & Rollback Test
// =========================================================================
echo "\n--- SECTION 6: Transaction Boundary & Rollback Test ---\n";

// Tạo mock repository ném ngoại lệ ở bước thứ 2 để kiểm tra rollback
class FailingSubmissionRepository extends SqlSubmissionRepository
{
    public bool $attempted = false;
    public function saveFinalSubmission(FinalSubmission $submission): int
    {
        // Ghi bước 1 thành công
        $this->attempted = true;
        $subId = parent::saveFinalSubmission($submission);
        // Ném lỗi ngoại lệ để ép transaction rollback
        throw new RuntimeException("Simulated database failure during transaction!");
    }
}

$failingRepo = new FailingSubmissionRepository();
$failingSubmitUseCase = new SubmitFinalThesis($failingRepo, new IntegrityScannerAdapter($db), $testStorage, $tx, new \SmartThesis\Modules\Submission\Infrastructure\ZipSubmissionValidator(), $regGateway);

$db->execute("UPDATE submissions SET status='rejected' WHERE registration_id=9991");
$countBefore = (int)$db->fetchOne("SELECT COUNT(*) as cnt FROM submissions WHERE registration_id = 9991")['cnt'];

$resRollback = $failingSubmitUseCase->execute(9991, 9991, [
    'name'     => 'test_rollback.zip',
    'tmp_name' => $zipValidPath,
    'size'     => filesize($zipValidPath),
    'error'    => UPLOAD_ERR_OK
]);

$countAfter = (int)$db->fetchOne("SELECT COUNT(*) as cnt FROM submissions WHERE registration_id = 9991")['cnt'];

assertTest(!$resRollback->isSuccess(), "SubmitFinalThesis returns failure when exception occurs in transaction");
assertTest($failingRepo->attempted, 'Rollback test reached the injected repository failure');
$db->execute("UPDATE submissions SET status='approved' WHERE registration_id=9991");
assertTest($countBefore === $countAfter, "Transaction rollback cleanly aborted all writes (Count before = Count after)");

// =========================================================================
// SECTION 7: File Authorization & Security Tests (DEBT-M6-01 Fix)
// =========================================================================
echo "\n--- SECTION 7: File Authorization & Security Tests (DEBT-M6-01 Fix) ---\n";

$authFileUseCase = new AuthorizeFileDownload(new \SmartThesis\Modules\Submission\Infrastructure\SqlArtifactRepository($db));

// 1. Chống Path Traversal
$resTraversal1 = $authFileUseCase->execute(9991, ['student'], '../../etc/passwd');
assertTest(!$resTraversal1->isSuccess(), "AuthorizeFileDownload blocks path traversal with '..'");

$resTraversal2 = $authFileUseCase->execute(9991, ['student'], "safe/path/\0/injected");
assertTest(!$resTraversal2->isSuccess(), "AuthorizeFileDownload blocks null byte injection");

// 2. IDOR: Sinh viên 9999 cố tải đề cương của Sinh viên 9991
$latestReg = $db->fetchOne("SELECT outline_file FROM registrations WHERE id = 9991");
$outlineFilePath = $latestReg['outline_file'];
$resIdorDownloadStudent = $authFileUseCase->execute(9999, ['student'], $outlineFilePath);
assertTest(!$resIdorDownloadStudent->isSuccess(), "AuthorizeFileDownload blocks Student B downloading Student A's outline (IDOR Protection)");

// 3. IDOR: Giảng viên 9993 không hướng dẫn cố tải đề cương của Sinh viên 9991
$resIdorDownloadLecturer = $authFileUseCase->execute(9993, ['lecturer'], $outlineFilePath);
assertTest(!$resIdorDownloadLecturer->isSuccess(), "AuthorizeFileDownload blocks unrelated Lecturer downloading outline (IDOR Protection)");

// 4. Sinh viên chính chủ (9991) tải đề cương của chính mình
$resOwnerDownload = $authFileUseCase->execute(9991, ['student'], $outlineFilePath);
assertTest($resOwnerDownload->isSuccess(), "AuthorizeFileDownload allows Student owner to download own outline");

// 5. Giảng viên hướng dẫn (9992) tải đề cương của sinh viên được hướng dẫn
$resSupervisorDownload = $authFileUseCase->execute(9992, ['lecturer'], $outlineFilePath);
assertTest($resSupervisorDownload->isSuccess(), "AuthorizeFileDownload allows supervising Lecturer to download outline");

// 6. Ban chủ nhiệm / Giáo vụ (Dean / Secretary / Admin) tải tài liệu để thanh tra
$resDeanDownload = $authFileUseCase->execute(5555, ['dean'], $outlineFilePath);
assertTest($resDeanDownload->isSuccess(), "AuthorizeFileDownload allows Dean to inspect outline");

$resAdminDownload = $authFileUseCase->execute(1111, ['admin'], $outlineFilePath);
assertTest($resAdminDownload->isSuccess(), "AuthorizeFileDownload allows Admin to inspect outline");

// =========================================================================
// SECTION 8: Static Architecture & Boundary Isolation Audit
// =========================================================================

echo "\n--- M6.1R HIGH REGRESSIONS ---\n";
foreach (['unknown_valid_Drive_123456', '%2e%2e%2fsecret', '%252e%252e%252fsecret', '/etc/passwd', 'C:\\secret', 'local://a/../b', 'file:///etc/passwd'] as $bad) {
    assertTest($authFileUseCase->execute(9991, ['student'], $bad)->isFailure(), 'FILE-AUTH-01/05 denies ' . $bad);
}
$db->execute("UPDATE registrations SET resolution_file = ? WHERE id = 9991", ['gdrive://defense_artifact_123456']);
assertTest($authFileUseCase->execute(9991, ['student'], 'defense_artifact_123456')->isFailure(), 'FILE-AUTH-02 Defense resource denied');
assertTest($authFileUseCase->execute(9992, ['admin'], 'unknown_valid_Drive_123456')->isFailure(), 'FILE-AUTH unknown staff resource denied');
assertTest($authFileUseCase->execute(9991, ['student'], basename($regAfterSubmit['outline_file'] ?? 'invalid'))->isFailure(), 'FILE-AUTH basename cannot authorize local resource');
$throwScanner = new IntegrityScannerAdapter($db, new class {
    public function scanOutline(int $id, string $path): array { throw new RuntimeException('EXPECTED scanner outage'); }
    public function scanCodeSimilarity(int $id, string $path): array { return ['score'=>0, 'status'=>'error']; }
});
assertTest($throwScanner->scanOutline(9991, $tempOutlinePath)->isFailure(), 'INTEGRITY-01 scanner exception is failure');
assertTest($throwScanner->scanOutline(9991, 'gdrive://unknown_valid_Drive_123456')->isFailure(), 'INTEGRITY-02 pointer mismatch is failure');
assertTest($throwScanner->scanCodeSimilarity(9991, $tempOutlinePath)->isFailure(), 'INTEGRITY code scanner requires workflow transaction');
assertTest($cleanScanner->scanOutline(9991, $tempOutlinePath)->getData()['assessment']->isPassed(), 'INTEGRITY-03 verified zero remains clean');
$db->execute("UPDATE registrations SET outline_status='submitted' WHERE id=9991");
$beforeIntegrity = $db->fetchOne("SELECT outline_file,plagiarism_status,plagiarism_score FROM registrations WHERE id=9991");
$failedOutline = (new SubmitOutline($subRepo, $throwScanner, $testStorage, $tx, $regGateway))->execute(9991, $mockOutlineFile);
assertTest($failedOutline->isFailure(), 'INTEGRITY failure stops outline submission');
assertTest($beforeIntegrity === $db->fetchOne("SELECT outline_file,plagiarism_status,plagiarism_score FROM registrations WHERE id=9991"), 'INTEGRITY failed scan preserves prior persisted result');
assertTest($reviewFinalUseCase->execute(9991, 9992, 'approve')->isFailure(), 'FINAL-02 repeat finalized approval rejected');
assertTest($reviewFinalUseCase->execute(9991, 9992, 'reject', 'Opposite')->isFailure(), 'FINAL-04 opposite finalized review rejected');
assertTest($reviewFinalUseCase->execute(9991, 9993, 'approve')->isFailure(), 'FINAL-03 unrelated supervisor denied');
$db->execute("INSERT INTO registrations (student_id,topic_id,lecturer_id,status) VALUES (9991,9991,9992,'approved')");
$missingFinalReg = (int)$db->lastInsertId();
assertTest($reviewFinalUseCase->execute($missingFinalReg,9992,'approve')->isFailure(), 'FINAL-01 no submission cannot be approved');
assertTest($db->fetchOne("SELECT final_submission_status FROM registrations WHERE id=?",[$missingFinalReg])['final_submission_status']==='none', 'FINAL-01 missing review leaves registration unchanged');
$db->execute("DELETE FROM registrations WHERE id=?",[$missingFinalReg]);
$repoSource=file_get_contents(__DIR__.'/../modules/Submission/Infrastructure/SqlSubmissionRepository.php');
preg_match_all('/UPDATE\s+registrations\s+SET(.*?)WHERE/is',$repoSource,$writes);
assertTest(!preg_match('/\b(start_date|rejection_reason|status|topic_id|lecturer_id)\s*=/',implode(' ',$writes[1])), 'OWNERSHIP-01 Submission SQL cannot mutate Registration fields');

echo "\n--- M6.1R MEDIUM & FAILURE REGRESSIONS ---\n";
$validator = new \SmartThesis\Modules\Submission\Infrastructure\ZipSubmissionValidator();
function testZip(array $entries, ?callable $configure = null): string {
    $path=tempnam(sys_get_temp_dir(),'m61r_zip_');
    $zip=new ZipArchive(); $zip->open($path,ZipArchive::CREATE|ZipArchive::OVERWRITE);
    foreach ($entries as $name=>$content) $zip->addFromString($name,$content);
    if ($configure) $configure($zip);
    $zip->close(); return $path;
}
foreach ([
    'ZIP-01 traversal'=>['../source.php'=>'abc'],
    'ZIP-02 absolute'=>['/source.php'=>'abc'],
    'ZIP encoded'=>['%2e%2e/source.php'=>'abc'],
    'ZIP bomb'=>['bomb.txt'=>str_repeat('A',1024*1024)],
    'ZIP oversized entry'=>['big.txt'=>str_repeat('B',11*1024*1024)],
    'ZIP fake PDF'=>['report.pdf'=>'not a pdf','source.php'=>'code'],
] as $label=>$entries) {
    $path=testZip($entries);
    assertTest($validator->validate($path)->isFailure(),$label.' rejected');
    unlink($path);
}
$many=testZip(array_fill_keys(array_map(fn($i)=>'file'.$i,range(0,1000)),'a'));
assertTest($validator->validate($many)->isFailure(),'ZIP-03 entry count limit');
unlink($many);
$link=testZip(['link'=>'/etc/passwd'],fn($z)=>$z->setExternalAttributesName('link',3,0120777<<16));
assertTest($validator->validate($link)->isFailure(),'ZIP symlink denied'); unlink($link);
assertTest($validator->validate($zipValidPath)->isSuccess(),'ZIP valid PDF and source accepted');

$weekOneBefore=$db->fetchOne("SELECT * FROM weekly_reports WHERE registration_id=9991 AND week_number=1");
$init=SubmissionBridge::initializeWeeklyReports(9991,9992);
$again=SubmissionBridge::initializeWeeklyReports(9991,9992);
assertTest($init->isSuccess() && $again->isSuccess() && $again->getData()['created']===0,'WEEKLY-01 repeat initialization is idempotent');
assertTest($weekOneBefore===$db->fetchOne("SELECT * FROM weekly_reports WHERE registration_id=9991 AND week_number=1"),'WEEKLY initialization preserves existing content');
assertTest(SubmissionBridge::initializeWeeklyReports(9991,9993)->isFailure(),'WEEKLY initialization rejects unrelated supervisor');

// Real competing PHP processes and independent DB connections.
$db->execute("DELETE FROM weekly_reports WHERE registration_id=9991 AND week_number>1");
$db->beginTransaction();
$db->fetchOne("SELECT id FROM registrations WHERE id=9991 FOR UPDATE");
$dbBootstrap = file_exists('/var/www/html/config/db.php') ? '/var/www/html/config/db.php' : (__DIR__ . '/../config/db.php');
$childCode='require ' . var_export($dbBootstrap, true) . '; $r=\\SmartThesis\\Modules\\Submission\\Presentation\\SubmissionBridge::initializeWeeklyReports(9991,9992); echo json_encode($r->toArray()); exit($r->isSuccess()?0:1);';
$workers=[];
for ($i=0;$i<2;$i++) {
    $pipes=[]; $proc=proc_open([PHP_BINARY,'-r',$childCode],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
    fclose($pipes[0]); $workers[]=[$proc,$pipes];
}
usleep(300000);
$waiting=true;
foreach ($workers as [$proc,$pipes]) $waiting=$waiting && proc_get_status($proc)['running'];
assertTest($waiting,'WEEKLY-02 competing initializers wait for parent row lock');
$db->commit();
$workerSuccess=true;
foreach ($workers as [$proc,$pipes]) {
    $output=stream_get_contents($pipes[1]); $errors=stream_get_contents($pipes[2]);
    fclose($pipes[1]); fclose($pipes[2]);
    $workerSuccess=$workerSuccess && proc_close($proc)===0 && (json_decode($output,true)['success'] ?? false);
}
assertTest($workerSuccess,'WEEKLY-02 competing initializers both finish successfully');
assertTest((int)$db->fetchOne("SELECT COUNT(*) AS n FROM weekly_reports WHERE registration_id=9991")['n']===15,'WEEKLY-02 concurrent initialization creates exactly 15 records');

// Behavioral owner failure rolls back outline approval.
$failingOwnerRepo = new class($db) extends SqlSubmissionRepository {
    public function approveOutline(int $id): void {
        parent::approveOutline($id);
        throw new RuntimeException('EXPECTED workflow failure before Registration owner');
    }
};
$db->execute("UPDATE registrations SET outline_status='submitted',start_date=NULL WHERE id=9991");
$ownerFailure=(new ReviewOutline($failingOwnerRepo,$tx,$regGateway))->execute(9991,9992,'approve');
assertTest($ownerFailure->isFailure() && $db->fetchOne("SELECT outline_status FROM registrations WHERE id=9991")['outline_status']==='submitted','OWNERSHIP cross-module workflow failure rolls back outline');
$ownerSpy=new class implements \SmartThesis\Modules\Registration\Domain\ProjectStartRepositoryInterface {
    public bool $called=false;
    public function lockProjectRegistration(int $id): ?Registration { return new Registration(9991,9991,9991,9992,new RegistrationStatus('approved')); }
    public function recordProjectStart(int $id): void { $this->called=true; throw new RuntimeException('EXPECTED owner persistence failure'); }
    public function recordGuidanceFeedback(int $id,?string $reason): void {}
};
$ownerResult=(new \SmartThesis\Modules\Registration\Application\RecordProjectStart($ownerSpy))->execute(9991,9992);
assertTest($ownerSpy->called && $ownerResult->isFailure(),'OWNERSHIP Registration capability propagates owner failure');
assertTest((new ReviewOutline($subRepo,$tx,$regGateway))->execute(9991,9992,'approve')->isSuccess(),'OWNERSHIP real owner workflow succeeds');
$startDate=$db->fetchOne("SELECT start_date FROM registrations WHERE id=9991")['start_date'];
$db->beginTransaction();
$repeatStart=RegistrationBridge::recordProjectStart(9991,9992);
$db->commit();
assertTest($repeatStart->isSuccess() && $startDate===$db->fetchOne("SELECT start_date FROM registrations WHERE id=9991")['start_date'],'OWNERSHIP start operation preserves existing start date');

// Real file compensation after an injected DB write failure.
$recordingStorage=new class extends LocalStorageAdapter {
    public array $stored=[];
    public function store(string $path,string $content): string { $id=parent::store($path,$content); $this->stored[]=$id; return $id; }
};
$db->execute("UPDATE submissions SET status='rejected' WHERE registration_id=9991");
$failureWithStorage=(new SubmitFinalThesis($failingRepo,new IntegrityScannerAdapter($db),$recordingStorage,$tx,$validator,$regGateway))->execute(9991,9991,['tmp_name'=>$zipValidPath,'name'=>'failure.zip']);
assertTest($failureWithStorage->isFailure() && count($recordingStorage->stored)===1 && !$recordingStorage->exists($recordingStorage->stored[0]),'STORAGE DB failure deletes uploaded artifact');
$db->execute("UPDATE submissions SET status='pending' WHERE registration_id=9991");
$beforeRetry=(int)$db->fetchOne("SELECT COUNT(*) AS n FROM submissions WHERE registration_id=9991")['n'];
$retry=$submitFinalUseCase->execute(9991,9991,['tmp_name'=>$zipValidPath,'name'=>'retry.zip']);
assertTest($retry->isSuccess() && ($retry->getData()['is_retry'] ?? false) && $beforeRetry===(int)$db->fetchOne("SELECT COUNT(*) AS n FROM submissions WHERE registration_id=9991")['n'],'FINAL identical pending retry is idempotent');
$reviewFinalUseCase->execute(9991,9992,'reject','Revise');
assertTest($reviewFinalUseCase->execute(9991,9992,'reject','Again')->isFailure(),'FINAL repeat rejection is deterministic failure');
assertTest($reviewFinalUseCase->execute(9991,9992,'approve')->isFailure(),'FINAL rejected cannot be approved without new submission');

// Valid document parsing, existing embedding contract, and clean result without network.
function simpleTestPdf(): string {
    $stream="BT /F1 12 Tf 20 100 Td (Academic research demonstrates an original design for secure software submissions.) Tj ET";
    $objects=[
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 300 300] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        "<< /Length ".strlen($stream)." >>\nstream\n".$stream."\nendstream"
    ];
    $pdf="%PDF-1.4\n";$offsets=[0];
    foreach ($objects as $i=>$object) {$offsets[]=strlen($pdf);$pdf.=($i+1)." 0 obj\n".$object."\nendobj\n";}
    $xref=strlen($pdf);$pdf.="xref\n0 6\n0000000000 65535 f \n";
    foreach (array_slice($offsets,1) as $offset) $pdf.=sprintf("%010d 00000 n \n",$offset);
    return $pdf."trailer\n<< /Root 1 0 R /Size 6 >>\nstartxref\n".$xref."\n%%EOF";
}
$realPdf=tempnam(sys_get_temp_dir(),'m61r_pdf_');file_put_contents($realPdf,simpleTestPdf());
$isolatedRepo=new class($db) extends SqlSubmissionRepository {
    public function findRegistrationByOutlineHash(string $hash,int $excludeRegId): ?array { return null; }
    public function findOutlineVectors(int $excludeRegId): array { return []; }
};
$fakeAi=new class {
    public int $calls=0;
    public function getEmbedding($text) { $this->calls++; return array_fill(0,768,0.01); }
    public function analyzeDocument($text) { $this->calls++; return 'Synthetic analysis'; }
};
$realOutlineScanner=new \SmartThesis\Modules\Submission\Infrastructure\OutlineIntegrityScan($isolatedRepo,$fakeAi);
$realClean=(new IntegrityScannerAdapter($db,$realOutlineScanner))->scanOutline(9991,$realPdf);
assertTest($realClean->isSuccess() && ($realClean->getData()['status'] ?? '')==='pending' && !isset($realClean->getData()['assessment']) && $realClean->getData()['vector']===null && $fakeAi->calls===0,'INTEGRITY-03 real PDF receipt is pending, never AI-derived plagiarism clearance');
foreach ([null,[],[NAN]] as $badVector) {
    $offlineAi=new class($badVector) { public function __construct(private $value) {} public function getEmbedding($text) {return $this->value;} };
    $offline=(new IntegrityScannerAdapter($db,new \SmartThesis\Modules\Submission\Infrastructure\OutlineIntegrityScan($isolatedRepo,$offlineAi)))->scanOutline(9991,$realPdf);
    assertTest($offline->isSuccess() && ($offline->getData()['status'] ?? '')==='pending' && !isset($offline->getData()['assessment']) && $offline->getData()['vector']===null,'INTEGRITY malformed/offline provider cannot create a passed assessment or vector');
}
unlink($realPdf);

// Shared token validation is behavioral; endpoint wiring supplemented by HTTP checks below.
$csrf=\SmartThesis\Shared\Infrastructure\Security\CsrfManager::generateToken();
assertTest(!\SmartThesis\Shared\Infrastructure\Security\CsrfManager::validateToken(null),'CSRF-01 missing token denied');
assertTest(!\SmartThesis\Shared\Infrastructure\Security\CsrfManager::validateToken('wrong'),'CSRF wrong token denied');
assertTest(\SmartThesis\Shared\Infrastructure\Security\CsrfManager::validateToken($csrf),'CSRF valid token accepted');
foreach (glob(__DIR__.'/../modules/Submission/Application/*.php') as $applicationFile) {
    assertTest(!preg_match('/new\s+(?:\S*Adapter|\S*Sql\w+Repository)|\b(?:SELECT|INSERT\s+INTO|UPDATE\s+registrations)\b/',file_get_contents($applicationFile)),'LAYER-01 interface injection in '.basename($applicationFile));
}

$outlinePointer=$db->fetchOne("SELECT outline_file FROM registrations WHERE id=9991")['outline_file'];
$db->execute("UPDATE registrations SET outline_file='https://drive.google.com/file/d/ExactDrive_123456789/view' WHERE id=9991");
$canonicalAuth=$authFileUseCase->execute(9991,['student'],'gdrive://ExactDrive_123456789');
assertTest($canonicalAuth->isSuccess() && $canonicalAuth->getData()['file']==='gdrive://ExactDrive_123456789','FILE-AUTH exact URL normalization returns canonical storage reference');
assertTest($authFileUseCase->execute(9991,['student'],'Drive_123456789')->isFailure(),'FILE-AUTH substring cannot match stored URL');
$db->execute("UPDATE registrations SET outline_file=? WHERE id=9991",[$outlinePointer]);
foreach (['weekly_reports'=>'reports/security_week.pdf','submissions'=>'submissions/security_final.zip'] as $table=>$pointer) {
    $row=$db->fetchOne("SELECT id,file_path FROM $table WHERE registration_id=9991 LIMIT 1");
    $db->execute("UPDATE $table SET file_path=? WHERE id=?",[$pointer,$row['id']]);
    assertTest($authFileUseCase->execute(9991,['student'],$pointer)->isSuccess(),'FILE-AUTH owner allowed '.$table);
    assertTest($authFileUseCase->execute(9993,['lecturer'],$pointer)->isFailure(),'FILE-AUTH unrelated supervisor denied '.$table);
    assertTest($authFileUseCase->execute(9992,['lecturer'],$pointer)->isSuccess(),'FILE-AUTH actual supervisor allowed '.$table);
    $db->execute("UPDATE $table SET file_path=? WHERE id=?",[$row['file_path'],$row['id']]);
}
$localRoot=\SmartThesis\Modules\Submission\Infrastructure\LocalArtifactPath::root();
$symlinkKey='outlines/m61r_link_'.bin2hex(random_bytes(8));
$target=tempnam(sys_get_temp_dir(),'m61r_outside_');file_put_contents($target,'secret');
symlink($target,$localRoot.'/'.$symlinkKey);
assertTest(\SmartThesis\Modules\Submission\Infrastructure\LocalArtifactPath::resolve('local://'.$symlinkKey)===null,'FILE-AUTH symlink outside root denied');
unlink($localRoot.'/'.$symlinkKey);unlink($target);

// Provider error status is tested after valid input and transaction preconditions.
$db->beginTransaction();
$codeError=$throwScanner->scanCodeSimilarity(9991,$zipValidPath);
$db->rollBack();
assertTest($codeError->isFailure() && $codeError->getErrorCode()==='INTEGRITY_FAILED','INTEGRITY explicit provider error cannot become passed');
echo "\n--- SECTION 8: Static Architecture & Boundary Isolation Audit ---\n";

$submissionDir = dirname(__DIR__) . '/modules/Submission';
$domainFiles = glob("{$submissionDir}/Domain/*.php") ?: [];
$domainViolations = [];

foreach ($domainFiles as $file) {
    $content = file_get_contents($file);
    if (preg_match('/(\bPDO\b|\$_SESSION|\$_POST|\$_GET|\$conn\b|auth\.php|header\()/i', $content, $m)) {
        $domainViolations[] = basename($file) . " contains forbidden token: {$m[1]}";
    }
}
assertTest(empty($domainViolations), "Submission Domain layer has ZERO PDO, Session, HTTP or connection dependencies", implode('; ', $domainViolations));

// Kiểm tra Application Layer không chứa raw SQL hoặc Session/Auth trực tiếp
$appFiles = glob("{$submissionDir}/Application/*.php") ?: [];
$appViolations = [];

foreach ($appFiles as $file) {
    $content = file_get_contents($file);
    if (preg_match('/(\$_SESSION|\$_POST|\$_GET|currentUser\(|checkRole\()/i', $content, $m)) {
        $appViolations[] = basename($file) . " contains direct HTTP/Auth access: {$m[1]}";
    }
}
assertTest(empty($appViolations), "Submission Application layer has ZERO session or auth helper references", implode('; ', $appViolations));

// Remove only this suite's uniquely named storage fixture tree.
$fixtureIterator=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($storageFixtureRoot,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);
foreach ($fixtureIterator as $entry) { $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname()); }
rmdir($storageFixtureRoot);

// Dọn dẹp dữ liệu mẫu kiểm thử
@unlink($tempOutlinePath);
@unlink($zipNoPdfPath);
@unlink($zipNoSourcePath);
@unlink($zipValidPath);

$db->execute("DELETE FROM weekly_reports WHERE registration_id = 9991");
$db->execute("DELETE FROM submissions WHERE registration_id = 9991");
$db->execute("DELETE FROM registrations WHERE id = 9991");
$db->execute("DELETE FROM topics WHERE id = 9991");
$db->execute("DELETE FROM users WHERE id IN (9991, 9992, 9993)");

// =========================================================================
// TỔNG KẾT KẾT QUẢ KIỂM THỬ
// =========================================================================
echo "\n=========================================================\n";
echo "📊 SUBMISSION MODULE TEST RESULTS: {$passCount}/" . ($passCount + $failCount) . " Passed\n";
echo "=========================================================\n";

if ($failCount === 0) {
    echo "🎉 ALL SUBMISSION MODULE TESTS PASSED SUCCESSFULLY!\n";
    exit(0);
} else {
    echo "❌ SOME TESTS FAILED! Check output above.\n";
    exit(1);
}
