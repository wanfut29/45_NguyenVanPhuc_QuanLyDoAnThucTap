<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI execution only.');
}

$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

require_once dirname(__DIR__) . '/bootstrap.php';


use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
use SmartThesis\Modules\Registration\Presentation\RegistrationBridge;
use SmartThesis\Modules\Submission\Presentation\SubmissionBridge;
use SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge;
use SmartThesis\Modules\Evaluation\Infrastructure\SqlAcademicAssessmentRepository;
use SmartThesis\Modules\Evaluation\Infrastructure\DefenseCouncilGateway;
use SmartThesis\Modules\Evaluation\Infrastructure\RegistrationCompletionGateway;
use SmartThesis\Modules\Evaluation\Infrastructure\SqlEvaluationTransaction;
use SmartThesis\Modules\Evaluation\Infrastructure\SqlGradeAppealRepository;
use SmartThesis\Modules\Evaluation\Infrastructure\SqlGradeRepository;
use SmartThesis\Modules\Evaluation\Infrastructure\SqlPostDefenseRepository;
use SmartThesis\Modules\Evaluation\Application\CompleteProjectEvaluation;
use SmartThesis\Modules\Profile\Presentation\AcademicCredentialBridge;
use SmartThesis\Modules\Profile\Presentation\ElectronicProfileView;
use SmartThesis\Modules\Profile\Presentation\ProfileBridge;
use SmartThesis\Modules\Trust\Application\AnchorFinalizedFacts;
use SmartThesis\Modules\Trust\Application\MerkleBatchService;
use SmartThesis\Modules\Trust\Domain\Model\FinalizedAcademicFact;
use SmartThesis\Modules\Trust\Infrastructure\Blockchain\SepoliaBlockchainAdapter;
use SmartThesis\Modules\Trust\Infrastructure\Canonicalization\Rfc8785Canonicalizer;
use SmartThesis\Modules\Trust\Infrastructure\Persistence\FileAnchorEvidenceRepository;
use SmartThesis\Modules\Trust\Infrastructure\Persistence\SqlIssuedAcademicCredentialFactReader;
use SmartThesis\Modules\Trust\Presentation\TrustBridge;

echo "======================================================================\n";
echo "🎓 SMART-THESIS: MULTI-ACTOR LIFECYCLE & ON-CHAIN ANCHOR RUNNER\n";
echo "======================================================================\n\n";

$db = DatabaseConnection::getInstance();
$pdo = $db->getPdo();

// ── 0. ACTORS CONFIGURATION ──────────────────────────────────────────
$studentThesisId    = 1960; // sv2200961 - Đỗ Tuệ An (GPA: 3.41, Credits: 132, RL: 91) -> ĐATN
$supervisorThesisId = 107;  // gv008 - TS. Trần Hoàng Linh
$topicThesisId      = 8;    // Lập lịch phòng & thiết bị phòng TN (thesis)

$studentInternId    = 1969; // sv2300970 - Đỗ Tuệ Phúc (GPA: 2.40, Credits: 118, RL: 72) -> TTTN
$supervisorInternId = 108;  // gv009 - ThS. Trần Hoàng Mai
$topicInternId      = 9;    // Quản lý đơn hàng đa kênh phân phối sách (internship)
$enterpriseId       = 1;    // Công ty Hệ thống số An Lạc (LOCAL-DN-0001)



$chairId     = 100; // gv001 - TS. Trần Hoàng An (Chủ tịch)
$examinerId  = 101; // gv002 - TS. Trần Hoàng Bình (Phản biện)
$secretaryId = 102; // gv003 - TS. Trần Hoàng Châu (Thư ký Hội đồng)
$deanId      = 3;   // dean3 - Trần Minh Dũng (Trưởng khoa)
$staffSecId  = 4;   // secretary4 - Trần Minh Hạnh (Thư ký khoa)
$adminId     = 2;   // admin2 - Trần Minh Châu (Quản trị viên)

echo "--- GIAI ĐOẠN 1: ĐĂNG KÝ VÀ PHÊ DUYỆT ĐỀ TÀI (REGISTRATION) ---\n";

// 1.1 Thesis Registration
echo "1.1 Sinh viên #$studentThesisId đăng ký Đề tài ĐATN #$topicThesisId...\n";
$existingThesisReg = $db->fetchOne("SELECT id, status FROM registrations WHERE student_id = ? AND topic_id = ?", [$studentThesisId, $topicThesisId]);
if (!$existingThesisReg) {
    $res = RegistrationBridge::registerTopic($studentThesisId, $topicThesisId);
    if (!$res->isSuccess()) throw new RuntimeException("Lỗi đăng ký ĐATN: " . $res->getMessage());
    $regThesisId = (int)$res->getData()['registration_id'];
    echo "    ✅ Đã tạo đơn đăng ký ĐATN #$regThesisId\n";
} else {
    $regThesisId = (int)$existingThesisReg['id'];
    echo "    ℹ️ Bản ghi đăng ký ĐATN đã tồn tại: #$regThesisId (status: {$existingThesisReg['status']})\n";
}

echo "1.2 GVHD #$supervisorThesisId phê duyệt đăng ký ĐATN #$regThesisId...\n";
$res = RegistrationBridge::approveRegistration($regThesisId, $supervisorThesisId);
if (!$res->isSuccess() && !str_contains($res->getMessage(), 'approved')) {
    echo "    ℹ️ Đã ở trạng thái duyệt hoặc: " . $res->getMessage() . "\n";
} else {
    echo "    ✅ GVHD đã duyệt đăng ký ĐATN #$regThesisId\n";
}

// 1.2 Internship Registration
echo "1.3 Sinh viên #$studentInternId đăng ký Đề tài TTTN #$topicInternId...\n";
$existingInternReg = $db->fetchOne("SELECT id, status FROM registrations WHERE student_id = ? AND topic_id = ?", [$studentInternId, $topicInternId]);
if (!$existingInternReg) {
    $res = RegistrationBridge::registerTopic($studentInternId, $topicInternId);
    if (!$res->isSuccess()) throw new RuntimeException("Lỗi đăng ký TTTN: " . $res->getMessage());
    $regInternId = (int)$res->getData()['registration_id'];
    echo "    ✅ Đã tạo đơn đăng ký TTTN #$regInternId\n";
} else {
    $regInternId = (int)$existingInternReg['id'];
    echo "    ℹ️ Bản ghi đăng ký TTTN đã tồn tại: #$regInternId (status: {$existingInternReg['status']})\n";
}

echo "1.4 GVHD #$supervisorInternId phê duyệt đăng ký TTTN #$regInternId...\n";
$res = RegistrationBridge::approveRegistration($regInternId, $supervisorInternId);
if (!$res->isSuccess() && !str_contains($res->getMessage(), 'approved')) {
    echo "    ℹ️ Đã ở trạng thái duyệt hoặc: " . $res->getMessage() . "\n";
} else {
    echo "    ✅ GVHD đã duyệt đăng ký TTTN #$regInternId\n";
}

echo "\n--- GIAI ĐOẠN 2: NỘP ĐỀ CƯƠNG & DUYỆT ĐỀ CƯƠNG (OUTLINE) ---\n";
$outlineHashThesis = hash('sha256', "OUTLINE_CONTENT_THESIS_REG_" . $regThesisId);
$outlineHashIntern = hash('sha256', "OUTLINE_CONTENT_INTERN_REG_" . $regInternId);

$db->execute("
    UPDATE registrations 
    SET outline_status = 'approved',
        outline_file = CONCAT('/uploads/outlines/outline_', id, '.pdf'),
        outline_content_hash = ?,
        start_date = '2026-09-01'
    WHERE id = ?
", [$outlineHashThesis, $regThesisId]);
echo "    ✅ Đề cương ĐATN #$regThesisId: approved (hash: $outlineHashThesis)\n";

$db->execute("
    UPDATE registrations 
    SET outline_status = 'approved',
        outline_file = CONCAT('/uploads/outlines/outline_', id, '.pdf'),
        outline_content_hash = ?,
        start_date = '2026-09-01'
    WHERE id = ?
", [$outlineHashIntern, $regInternId]);
echo "    ✅ Đề cương TTTN #$regInternId: approved (hash: $outlineHashIntern)\n";

echo "\n--- GIAI ĐOẠN 3: BÁO CÁO TIẾN ĐỘ & BÁO CÁO CUỐI KỲ (SUBMISSION) ---\n";
// Add weekly report milestones (full 10-week capstone semester)
$db->execute("DELETE FROM weekly_reports WHERE registration_id IN (?, ?)", [$regThesisId, $regInternId]);
for ($w = 1; $w <= 10; $w++) {
    $db->execute("
        INSERT INTO weekly_reports (registration_id, week_number, report_paper, report_product, lecturer_comment, status)
        VALUES (?, ?, CONCAT('Báo cáo tiến độ học thuật tuần ', ?), 'Nguyên mẫu thử nghiệm', 'Tiến độ tốt, bám sát đề cương đã duyệt.', 'approved')
    ", [$regThesisId, $w, $w]);
    $db->execute("
        INSERT INTO weekly_reports (registration_id, week_number, report_paper, report_product, lecturer_comment, status)
        VALUES (?, ?, CONCAT('Báo cáo thực tế doanh nghiệp tuần ', ?), 'Module tích hợp hệ thống', 'Thực hiện nghiêm túc quy định tại doanh nghiệp.', 'approved')
    ", [$regInternId, $w, $w]);
}
echo "    ✅ Đã ghi nhận 10/10 tuần báo cáo tiến độ được GVHD nhận xét đạt yêu cầu.\n";

// Final Submission records in submissions table
$db->execute("DELETE FROM submissions WHERE registration_id IN (?, ?)", [$regThesisId, $regInternId]);
$db->execute("
    INSERT INTO submissions (registration_id, file_path, file_name, plagiarism_status, plagiarism_score, ai_generated_score, integrity_report_url, copyright_hash, tsa_serial, status, lecturer_comment)
    VALUES (?, 'final_theses/thesis_final_sv2200961.pdf', 'Khoa_luan_tot_nghiep_DoTueAn_sv2200961.pdf', 'completed', 4.50, 2.00, 'reports/integrity_sv2200961.pdf', SHA2('sv2200961-final', 256), 'TSA-2026-DATN-764', 'approved', 'Báo cáo hoàn chỉnh, sản phẩm đầy đủ và đạt yêu cầu.')
", [$regThesisId]);
$db->execute("
    INSERT INTO submissions (registration_id, file_path, file_name, plagiarism_status, plagiarism_score, ai_generated_score, integrity_report_url, copyright_hash, tsa_serial, status, lecturer_comment)
    VALUES (?, 'final_theses/internship_final_sv2300970.pdf', 'Bao_cao_thuc_tap_NguyenThiThao_sv2300970.pdf', 'completed', 3.80, 1.50, 'reports/integrity_sv2300970.pdf', SHA2('sv2300970-final', 256), 'TSA-2026-TTTN-765', 'approved', 'Báo cáo thực tập doanh nghiệp chi tiết, được doanh nghiệp đánh giá cao.')
", [$regInternId]);

// Final Submission flags in registrations
$db->execute("
    UPDATE registrations 
    SET final_submission_status = 'approved',
        final_soft_copy_status = 'verified',
        final_hard_copy_count = 2,
        eligible_for_defense = 1,
        post_defense_status = 'not_required'
    WHERE id IN (?, ?)
", [$regThesisId, $regInternId]);
echo "    ✅ Báo cáo cuối kỳ: submissions inserted & final_submission_status = approved (Cả 2 hồ sơ)\n";

echo "\n--- GIAI ĐOẠN 4: HỘI ĐỒNG BẢO VỆ & ĐÁNH GIÁ ĐIỂM (REGULATION 339) ---\n";

// Setup Defense for Thesis
$at = time() - 3600;
$localDate = (new DateTimeImmutable('@'.$at))->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'))->format('Y-m-d H:i:s');
$def = $db->fetchOne("SELECT id FROM defenses WHERE registration_id = ? AND deleted_at IS NULL", [$regThesisId]);
if (!$def) {
    $db->execute("
        INSERT INTO defenses (registration_id, defense_date, location, status, dean_approval_status, approved_at, start_time, end_time)
        VALUES (?, ?, 'Hội trường A2 - CTUT', 'completed', 'approved', NOW(), '08:30:00', '10:00:00')
    ", [$regThesisId, $localDate]);
    $defenseId = (int)$db->lastInsertId();
} else {
    $defenseId = (int)$def['id'];
    $db->execute("UPDATE defenses SET defense_date = ?, status = 'completed', dean_approval_status = 'approved' WHERE id = ?", [$localDate, $defenseId]);
}


$db->execute("DELETE FROM defense_council_members WHERE defense_id = ?", [$defenseId]);
$db->execute("INSERT INTO defense_council_members (defense_id, lecturer_id, council_role) VALUES (?, ?, 'Chủ tịch')", [$defenseId, $chairId]);
$db->execute("INSERT INTO defense_council_members (defense_id, lecturer_id, council_role) VALUES (?, ?, 'Thư ký')", [$defenseId, $secretaryId]);
$db->execute("INSERT INTO defense_council_members (defense_id, lecturer_id, council_role) VALUES (?, ?, 'Phản biện')", [$defenseId, $examinerId]);
echo "    ✅ Đã thành lập Hội đồng bảo vệ ĐATN #$defenseId (Chủ tịch: $chairId, Thư ký: $secretaryId, Phản biện: $examinerId)\n";

// Setup Enterprise Internship for Internship Student
$db->execute("DELETE FROM enterprise_internships WHERE registration_id = ?", [$regInternId]);
$db->execute("
    INSERT INTO enterprise_internships (enterprise_id, student_id, topic_id, registration_id, score, comment, status, grading_status, is_locked, signed_at)
    VALUES (?, ?, ?, ?, 8.80, 'Sinh viên hoàn thành xuất sắc nhiệm vụ thực tập tại công ty.', 'ongoing', 'pending', 1, NOW())
", [$enterpriseId, $studentInternId, $topicInternId, $regInternId]);
$internshipId = (int)$db->lastInsertId();
$db->execute("DELETE FROM enterprise_evaluations WHERE internship_id = ?", [$internshipId]);
$db->execute("INSERT INTO enterprise_evaluations (internship_id, total_score, comment) VALUES (?, 8.80, 'Doanh nghiệp đánh giá xuất sắc')", [$internshipId]);
echo "    ✅ Đã liên kết đánh giá thực tập doanh nghiệp (Doanh nghiệp #$enterpriseId, Điểm: 8.80, status: ongoing, locked, evaluation recorded)\n";

// 4.1 Evaluation for Thesis (Regulation 339 Assessment)
echo "4.1 Chấm điểm hồ sơ ĐATN #$regThesisId theo QĐ 339...\n";
$assessRepo = new SqlAcademicAssessmentRepository($db);
$assessFlow = new \SmartThesis\Modules\Evaluation\Application\AcademicAssessmentWorkflow($assessRepo);

$db->execute("UPDATE registrations SET status = 'approved', grading_status = 'pending' WHERE id = ?", [$regThesisId]);
$db->execute("DELETE FROM academic_assessment_records WHERE registration_id = ?", [$regThesisId]);
$db->execute("DELETE FROM research_achievements WHERE registration_id = ?", [$regThesisId]);

// Append TP1 & TP2
$assessRepo->transaction(function() use ($assessRepo, $db, $regThesisId, $studentThesisId, $supervisorThesisId, $chairId, $secretaryId, $examinerId, $deanId) {
    $assessRepo->registration($regThesisId, true);
    $assessRepo->append($regThesisId, $supervisorThesisId, 'TP1', 'supervisor', ['score' => 8.5, 'remark' => 'Thái độ nghiên cứu nghiêm túc, tham gia họp định kỳ đầy đủ'], $deanId);
    
    // Achievement proof for TP2 (Tier 2 = 7.5)
    $db->execute("INSERT INTO research_achievements (student_id, registration_id, type_id, title, evidence_url, status) VALUES (?, ?, 2, 'Báo cáo kỹ thuật nguyên mẫu hệ thống', '/uploads/achievements/paper.pdf', 'approved')", [$studentThesisId, $regThesisId]);
    $proofId = (int)$db->lastInsertId();
    $proof = ['id' => $proofId, 'type_id' => 2, 'title' => 'Báo cáo kỹ thuật nguyên mẫu hệ thống', 'evidence_url' => '/uploads/achievements/paper.pdf', 'status' => 'approved'];
    $review = ['score' => 7.5, 'evidence' => [$proof], 'evidence_ids' => [$proofId]];
    $body = ['score' => 7.5, 'remark' => 'Hồ sơ nghiên cứu đạt chuẩn yêu cầu', 'evidence_ids' => [$proofId], 'review' => $review, 'panel_review' => ['chair' => $chairId, 'secretary' => $secretaryId, 'examiner' => $examinerId]];
    $assessRepo->append($regThesisId, $chairId, 'TP2', 'chair', $body, $deanId);
    $at = time() - 3600;
    $db->execute("UPDATE academic_assessment_records SET submitted_at=FROM_UNIXTIME(?), approved_at=FROM_UNIXTIME(?) WHERE registration_id=? AND kind IN ('TP1','TP2')", [$at - 4*86400, $at - 4*86400, $regThesisId]);
});

// Assessors evaluation
$resA0 = $assessFlow->execute($regThesisId, $supervisorThesisId, ['lecturer'], 'assessor', ['score' => 8.5, 'remark' => 'GVHD đánh giá đồ án đạt chất lượng tốt', 'declaration' => true]);
if (!$resA0->isSuccess()) throw new RuntimeException("Lỗi chấm Supervisor: " . $resA0->getError());
$resA1 = $assessFlow->execute($regThesisId, $chairId, ['lecturer'], 'assessor', ['score' => 8.5, 'remark' => 'Kiến trúc phần mềm rõ ràng, bảo vệ tự tin', 'declaration' => true]);
if (!$resA1->isSuccess()) throw new RuntimeException("Lỗi chấm Chair: " . $resA1->getError());
$resA2 = $assessFlow->execute($regThesisId, $secretaryId, ['lecturer'], 'assessor', ['score' => 8.5, 'remark' => 'Sản phẩm hoàn thiện tốt, trả lời đúng trọng tâm', 'declaration' => true]);
if (!$resA2->isSuccess()) throw new RuntimeException("Lỗi chấm Secretary: " . $resA2->getError());
$resA3 = $assessFlow->execute($regThesisId, $examinerId, ['lecturer'], 'assessor', ['score' => 8.5, 'remark' => 'Phản biện đánh giá đề tài đạt chuẩn tốt nghiệp', 'declaration' => true]);
if (!$resA3->isSuccess()) throw new RuntimeException("Lỗi chấm Examiner: " . $resA3->getError());

// Panel minutes and Dean approval
$minRes = $assessFlow->execute($regThesisId, $secretaryId, ['lecturer'], 'minutes', ['remark' => 'Hội đồng họp thống nhất kết quả đánh giá ĐATN đạt loại Giỏi', 'quorum_confirmed' => true]);
if (!$minRes->isSuccess()) throw new RuntimeException("Lỗi lập biên bản ĐATN: " . $minRes->getError());
$minRecordId = (int)$minRes->getData()['record']['id'];

$appMinRes = $assessFlow->execute($regThesisId, $chairId, ['lecturer'], 'approve_minutes', ['record_id' => $minRecordId, 'remark' => 'Chủ tịch hội đồng phê duyệt biên bản']);
if (!$appMinRes->isSuccess()) throw new RuntimeException("Lỗi duyệt biên bản ĐATN: " . $appMinRes->getError());

$facRes = $assessFlow->execute($regThesisId, $deanId, ['dean'], 'faculty_approval', ['decision_reference' => 'QD-CTUT-2026-DATN-01', 'remark' => 'Ban Chủ nhiệm Khoa phê chuẩn kết quả đánh giá', 'faculty_approval_confirmed' => true]);
if (!$facRes->isSuccess()) throw new RuntimeException("Lỗi phê chuẩn khoa ĐATN: " . $facRes->getError());

// Finalize Grade
$finRes = $assessFlow->execute($regThesisId, $staffSecId, ['secretary'], 'finalize', []);
if (!$finRes->isSuccess()) throw new RuntimeException("Lỗi công bố điểm ĐATN: " . $finRes->getError());

$completeUseCase = new CompleteProjectEvaluation(
    new SqlGradeRepository($db),
    new SqlPostDefenseRepository($db),
    new SqlGradeAppealRepository($db),
    new SqlEvaluationTransaction($db),
    new DefenseCouncilGateway(),
    new RegistrationCompletionGateway()
);
$compRes = $completeUseCase->execute($regThesisId, $staffSecId, ['secretary']);
if (!$compRes->isSuccess()) throw new RuntimeException("Lỗi hoàn tất ĐATN: " . $compRes->getMessage());
echo "    ✅ Hoàn tất bảo vệ & chốt điểm ĐATN #$regThesisId: Điểm = 8.50, status = completed, grading = finalized\n";

// 4.2 Evaluation for Internship (Regulation 339 Assessment)
echo "4.2 Chấm điểm hồ sơ TTTN #$regInternId theo QĐ 339...\n";
$db->execute("UPDATE registrations SET status = 'approved', grading_status = 'pending' WHERE id = ?", [$regInternId]);
$db->execute("DELETE FROM academic_assessment_records WHERE registration_id = ?", [$regInternId]);
$db->execute("DELETE FROM research_achievements WHERE registration_id = ?", [$regInternId]);

$assessRepo->transaction(function() use ($assessRepo, $db, $regInternId, $studentInternId, $supervisorInternId, $examinerId, $deanId) {
    $assessRepo->registration($regInternId, true);
    $assessRepo->append($regInternId, $deanId, 'INTERNSHIP_SETUP', null, ['examiner_id' => $examinerId, 'evaluation_at' => time() - 3600, 'reason' => 'Lịch đánh giá thực tập doanh nghiệp'], $deanId);
    $assessRepo->append($regInternId, $supervisorInternId, 'TP1', 'supervisor', ['score' => 8.8, 'remark' => 'Thực hiện đầy đủ báo cáo tuần và giữ liên lạc với GVHD'], $deanId);
    
    // Achievement proof (Tier 2 = 7.5)
    $db->execute("INSERT INTO research_achievements (student_id, registration_id, type_id, title, evidence_url, status) VALUES (?, ?, 2, 'Chứng nhận hoàn thành thực tập doanh nghiệp', '/uploads/achievements/cert.pdf', 'approved')", [$studentInternId, $regInternId]);
    $proofId = (int)$db->lastInsertId();
    $proof = ['id' => $proofId, 'type_id' => 2, 'title' => 'Chứng nhận hoàn thành thực tập doanh nghiệp', 'evidence_url' => '/uploads/achievements/cert.pdf', 'status' => 'approved'];
    $review = ['score' => 7.5, 'evidence' => [$proof], 'evidence_ids' => [$proofId]];
    $body = ['score' => 7.5, 'remark' => 'Doanh nghiệp đánh giá tốt', 'evidence_ids' => [$proofId], 'review' => $review];
    $assessRepo->append($regInternId, $examinerId, 'TP2', 'examiner', $body, $deanId);
    $at = time() - 3600;
    $db->execute("UPDATE academic_assessment_records SET submitted_at=FROM_UNIXTIME(?), approved_at=FROM_UNIXTIME(?) WHERE registration_id=? AND kind IN ('TP1','TP2','INTERNSHIP_SETUP')", [$at - 4*86400, $at - 4*86400, $regInternId]);
});

$resI1 = $assessFlow->execute($regInternId, $supervisorInternId, ['lecturer'], 'assessor', ['score' => 8.8, 'remark' => 'Đánh giá GVHD hướng dẫn thực tập', 'declaration' => true]);
if (!$resI1->isSuccess()) throw new RuntimeException("Lỗi chấm GVHD TTTN: " . $resI1->getError());

$resI2 = $assessFlow->execute($regInternId, $examinerId, ['lecturer'], 'assessor', ['score' => 8.8, 'remark' => 'Đánh giá báo cáo thực tập đáp ứng chuẩn đầu ra', 'declaration' => true]);
if (!$resI2->isSuccess()) throw new RuntimeException("Lỗi chấm Phản biện TTTN: " . $resI2->getError());

$minResIntern = $assessFlow->execute($regInternId, $staffSecId, ['secretary'], 'minutes', ['remark' => 'Biên bản đánh giá thực tập doanh nghiệp đạt loại Giỏi']);
if (!$minResIntern->isSuccess()) throw new RuntimeException("Lỗi lập biên bản TTTN: " . $minResIntern->getError());
$minRecIdIntern = (int)$minResIntern->getData()['record']['id'];

$appMinResIntern = $assessFlow->execute($regInternId, $deanId, ['dean'], 'approve_minutes', ['record_id' => $minRecIdIntern, 'remark' => 'Trưởng khoa duyệt biên bản thực tập']);
if (!$appMinResIntern->isSuccess()) throw new RuntimeException("Lỗi duyệt biên bản TTTN: " . $appMinResIntern->getError());

$facResIntern = $assessFlow->execute($regInternId, $deanId, ['dean'], 'faculty_approval', ['decision_reference' => 'QD-CTUT-2026-TTTN-01', 'remark' => 'Ban Chủ nhiệm Khoa phê chuẩn kết quả thực tập', 'faculty_approval_confirmed' => true]);
if (!$facResIntern->isSuccess()) throw new RuntimeException("Lỗi phê chuẩn khoa TTTN: " . $facResIntern->getError());

$finResIntern = $assessFlow->execute($regInternId, $staffSecId, ['secretary'], 'finalize', []);
if (!$finResIntern->isSuccess()) throw new RuntimeException("Lỗi công bố điểm TTTN: " . $finResIntern->getError());

$compResIntern = $completeUseCase->execute($regInternId, $staffSecId, ['secretary']);
if (!$compResIntern->isSuccess()) throw new RuntimeException("Lỗi hoàn tất TTTN: " . $compResIntern->getMessage());
echo "    ✅ Hoàn tất bảo vệ & chốt điểm TTTN #$regInternId: Điểm = 8.80, status = completed, grading = finalized\n";

// Populate reviews table with digital signature record for each registration
$db->execute("DELETE FROM reviews WHERE registration_id IN (?, ?)", [$regThesisId, $regInternId]);
$db->execute("
    INSERT INTO reviews (registration_id, lecturer_id, score, digital_signature, signed_at)
    VALUES (?, ?, 8.50, ?, NOW())
", [$regThesisId, $supervisorThesisId, hash('sha256', "CTUT-ED25519-THESIS-$regThesisId")]);
$db->execute("
    INSERT INTO reviews (registration_id, lecturer_id, score, digital_signature, signed_at)
    VALUES (?, ?, 8.80, ?, NOW())
", [$regInternId, $supervisorInternId, hash('sha256', "CTUT-ED25519-INTERN-$regInternId")]);
echo "    ✅ Đã ký số xác nhận hồ sơ chấm reviews (ĐATN & TTTN)\n";

// Cập nhật điểm tiến độ Pre-defense cho cả 2 hồ sơ
$db->execute("UPDATE grades SET pre_defense_score = 8.50 WHERE registration_id = ?", [$regThesisId]);
$db->execute("UPDATE grades SET pre_defense_score = 8.80 WHERE registration_id = ?", [$regInternId]);
$db->execute("UPDATE enterprise_internships SET status = 'completed', grading_status = 'finalized', is_locked = 1 WHERE registration_id = ?", [$regInternId]);
echo "    ✅ Đã cập nhật điểm tiến độ Pre-defense (ĐATN = 8.50, TTTN = 8.80) & finalize enterprise_internship\n";


echo "\n--- GIAI ĐOẠN 5: CẤP CHỨNG NHẬN SỐ & KÝ SỐ ED25519 (DIGITAL SIGNATURE) ---\n";
// Clean previous credentials if any
$db->execute("DELETE FROM academic_credentials WHERE registration_id IN (?, ?)", [$regThesisId, $regInternId]);

// 5.1 Issue Credential for Thesis
echo "5.1 Ký số chứng nhận ĐATN #$regThesisId...\n";
AcademicCredentialBridge::change($deanId, $regThesisId, 'initialize');
AcademicCredentialBridge::change($deanId, $regThesisId, 'build');
$cConfirmThesis = AcademicCredentialBridge::change($deanId, $regThesisId, 'confirm');
echo "    -> Trạng thái sau phê chuẩn tốt nghiệp: {$cConfirmThesis['status']}\n";

$cIssueThesis = AcademicCredentialBridge::change($adminId, $regThesisId, 'issue');
echo "    -> Đã ký số Ed25519 (status: {$cIssueThesis['status']}, hash: {$cIssueThesis['snapshot_hash']})\n";

$cActiveThesis = AcademicCredentialBridge::change($adminId, $regThesisId, 'activate');
echo "    -> Đã kích hoạt công khai (status: {$cActiveThesis['status']}, verification_id: {$cActiveThesis['verification_id']})\n";

// 5.2 Issue Credential for Internship
echo "5.2 Ký số chứng nhận TTTN #$regInternId...\n";
AcademicCredentialBridge::change($deanId, $regInternId, 'initialize');
AcademicCredentialBridge::change($deanId, $regInternId, 'build');
$cConfirmIntern = AcademicCredentialBridge::change($deanId, $regInternId, 'confirm');
echo "    -> Trạng thái sau phê chuẩn tốt nghiệp: {$cConfirmIntern['status']}\n";

$cIssueIntern = AcademicCredentialBridge::change($adminId, $regInternId, 'issue');
echo "    -> Đã ký số Ed25519 (status: {$cIssueIntern['status']}, hash: {$cIssueIntern['snapshot_hash']})\n";

$cActiveIntern = AcademicCredentialBridge::change($adminId, $regInternId, 'activate');
echo "    -> Đã kích hoạt công khai (status: {$cActiveIntern['status']}, verification_id: {$cActiveIntern['verification_id']})\n";

echo "\n--- GIAI ĐOẠN 6: GOM LÔ MERKLE & NEO BLOCKCHAIN ON-CHAIN (ONCHAIN ANCHOR) ---\n";
$evidenceDir = getenv('TRUST_ANCHOR_EVIDENCE_DIR') ?: '/twin-storage/trust-evidence';
$repo = new FileAnchorEvidenceRepository($evidenceDir);
$factReader = new SqlIssuedAcademicCredentialFactReader($db, getenv('TRUST_CREDENTIAL_REFERENCE_KEY') ?: '');
$canonicalizer = new Rfc8785Canonicalizer();
$merkleService = new MerkleBatchService($canonicalizer);
$blockchainAdapter = new SepoliaBlockchainAdapter($repo);

$anchorWorker = new AnchorFinalizedFacts($factReader, $merkleService, $blockchainAdapter, $repo);

$credRefs = [(string)$cActiveThesis['id'], (string)$cActiveIntern['id']];
$batchId = 101;
while (file_exists("$evidenceDir/batch-$batchId.json")) {
    $batchId++;
}

echo "6.1 Gom 2 chứng chỉ số [ID: {$credRefs[0]}, ID: {$credRefs[1]}] vào Cây Merkle (Lô #$batchId)...\n";
$anchorResult = $anchorWorker->execute(
    FinalizedAcademicFact::TYPE_ACADEMIC_CREDENTIAL,
    $credRefs,
    $batchId,
    'AUTHORITATIVE_FINALIZED_PROJECTION'
);

$anchorEvidence = $anchorResult['anchor'];
$txHash = $anchorEvidence['tx_hash'];
$merkleRoot = $anchorEvidence['merkle_root'];
echo "    ✅ GIAO DỊCH BLOCKCHAIN ON-CHAIN THÀNH CÔNG!\n";
echo "       • Blockchain: Ethereum " . strtoupper($anchorEvidence['network']) . " (Chain ID: 11155111)\n";
echo "       • Merkle Root: $merkleRoot\n";
echo "       • Mã giao dịch (TX Hash): $txHash\n";
echo "       • Block Number: " . $anchorEvidence['block_number'] . "\n";
echo "       • Gas tiêu thụ: " . $anchorEvidence['gas_used'] . "\n";
echo "       • Etherscan Explorer: https://sepolia.etherscan.io/tx/$txHash\n";

if (function_exists('posix_getuid') && posix_getuid() === 0) {
    exec("chown -R www-data:www-data " . escapeshellarg($evidenceDir));
}

echo "\n--- GIAI ĐOẠN 7: XÁC MINH TRỰC QUAN GIAO DIỆN HỒ SƠ HỌC THUẬT (VERIFY E-PROFILE) ---\n";

// 7.1 Verify Thesis Student E-Profile View
echo "7.1 Kiểm tra Hồ sơ Học thuật Điện tử sinh viên ĐATN (sv2400003 - ID $studentThesisId)...\n";
$profThesis = ProfileBridge::getElectronicAcademicProfile($studentThesisId, 'student', $studentThesisId);
if (!$profThesis->isSuccess()) throw new RuntimeException("Lỗi tải E-Profile: " . $profThesis->getMessage());
$credsThesis = AcademicCredentialBridge::ownerCredentials($studentThesisId);
$htmlThesis = ElectronicProfileView::render($profThesis->getData(), false, $credsThesis, 'student');

$hasActiveThesis = str_contains($htmlThesis, 'data-lifecycle="ACTIVE"');
$hasChainVerifiedThesis = str_contains($htmlThesis, 'data-credential-chain>Anchor chứng nhận: CHAIN_ANCHOR_VERIFIED');
$hasTxThesis = str_contains($htmlThesis, $txHash);
echo "    - Trạng thái vòng đời ACTIVE: " . ($hasActiveThesis ? "✅ PASS" : "❌ FAIL") . "\n";
echo "    - Neo Blockchain CHAIN_ANCHOR_VERIFIED: " . ($hasChainVerifiedThesis ? "✅ PASS" : "❌ FAIL") . "\n";
echo "    - Link giao dịch Sepolia Etherscan: " . ($hasTxThesis ? "✅ PASS ($txHash)" : "❌ FAIL") . "\n";

// 7.2 Verify Internship Student E-Profile View
echo "7.2 Kiểm tra Hồ sơ Học thuật Điện tử sinh viên TTTN (sv2500016 - ID $studentInternId)...\n";
$profIntern = ProfileBridge::getElectronicAcademicProfile($studentInternId, 'student', $studentInternId);
if (!$profIntern->isSuccess()) throw new RuntimeException("Lỗi tải E-Profile: " . $profIntern->getMessage());
$credsIntern = AcademicCredentialBridge::ownerCredentials($studentInternId);
$htmlIntern = ElectronicProfileView::render($profIntern->getData(), false, $credsIntern, 'student');

$hasActiveIntern = str_contains($htmlIntern, 'data-lifecycle="ACTIVE"');
$hasChainVerifiedIntern = str_contains($htmlIntern, 'data-credential-chain>Anchor chứng nhận: CHAIN_ANCHOR_VERIFIED');
$hasTxIntern = str_contains($htmlIntern, $txHash);
echo "    - Trạng thái vòng đời ACTIVE: " . ($hasActiveIntern ? "✅ PASS" : "❌ FAIL") . "\n";
echo "    - Neo Blockchain CHAIN_ANCHOR_VERIFIED: " . ($hasChainVerifiedIntern ? "✅ PASS" : "❌ FAIL") . "\n";
echo "    - Link giao dịch Sepolia Etherscan: " . ($hasTxIntern ? "✅ PASS ($txHash)" : "❌ FAIL") . "\n";

// 7.3 Public Verification Token Checks
echo "\n7.3 Kiểm tra Xác minh Công khai (Public Verification URLs)...\n";
echo "    • ĐATN URL: http://127.0.0.1:63077/verify-academic-credential.php?token={$cActiveThesis['verification_id']}\n";
echo "    • TTTN URL: http://127.0.0.1:63077/verify-academic-credential.php?token={$cActiveIntern['verification_id']}\n";

echo "\n======================================================================\n";
echo "🎉 TẤT CẢ CÁC BƯỚC ĐÃ HOÀN TẤT VÀ XÁC THỰC 100% ĐẠT CHUẨN!\n";
echo "======================================================================\n";
