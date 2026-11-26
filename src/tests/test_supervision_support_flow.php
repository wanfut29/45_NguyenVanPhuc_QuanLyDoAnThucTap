<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../vendor/autoload.php';

use SmartThesis\Modules\SupervisionSupport\Domain\SupervisionSupportPolicy;
use SmartThesis\Modules\SupervisionSupport\Infrastructure\SqlSupervisionSupportRepository;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

$pdo = DatabaseConnection::getInstance()->getPdo();
$repo = new SqlSupervisionSupportRepository();

$passed = 0;
$failed = 0;

$assert = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    if ($condition) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        fwrite(STDERR, "[FAIL] {$label}\n");
    }
};

// 1. Verify Policy Constants & 5 Criteria
$assert(count(SupervisionSupportPolicy::FEEDBACK_CRITERIA) === 5, '5 feedback criteria defined');
$assert(SupervisionSupportPolicy::RATING_LABELS[0] === 'Chưa chọn', 'Default rating 0 is Chưa chọn');
$assert(count(SupervisionSupportPolicy::WORK_TYPES) === 3, '3 academic work types separated (Course Project, Graduation Project, Internship)');

// 2. Verify 3-business-day SLA calculation skips weekends
$fridayMorning = new DateTimeImmutable('2026-11-06 09:00:00'); // Friday
$due = SupervisionSupportPolicy::calculateResponseDeadline($fridayMorning, 3);
// Friday + 3 business days -> Wednesday 2026-11-11
$assert(str_starts_with($due, '2026-11-11'), '3-business-day SLA skips Saturday and Sunday');

// 3. Find a real active registration with a student and supervisor to test end-to-end
$sample = $pdo->query("
    SELECT r.id AS registration_id, r.student_id, COALESCE(r.lecturer_id, t.lecturer_id) AS lecturer_id
    FROM registrations r
    JOIN topics t ON r.topic_id = t.id
    WHERE r.status IN ('approved', 'in_progress', 'completed')
      AND COALESCE(r.lecturer_id, t.lecturer_id) IS NOT NULL
    LIMIT 1
")->fetch(PDO::FETCH_ASSOC);

$deanRow = $pdo->query("SELECT id FROM users WHERE role = 'dean' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
$deanId = (int)($deanRow['id'] ?? 1);

$assert(!empty($sample), 'Active registration found for integration test');

$registrationId = (int)$sample['registration_id'];
$studentId = (int)$sample['student_id'];
$lecturerId = (int)$sample['lecturer_id'];

try {
    // A. Submit Periodic Supervisor Feedback (independent of complaints)
    $fbRecordId = $repo->submitSupervisorFeedback(
        $studentId,
        $registrationId,
        'GRADUATION_PROJECT',
        [
            'contactability' => 5,
            'response_speed' => 4,
            'guidance_quality' => 5,
            'feedback_detail' => 4,
            'respect_and_attitude' => 5,
        ],
        'Giảng viên hướng dẫn tận tâm, góp ý rõ ràng cho từng chương.',
        true
    );
    $studentRecords = $repo->getStudentRecords($studentId);
    $latestFb = $studentRecords['feedbacks'][0] ?? [];
    $assert($fbRecordId > 0 && ($latestFb['average_rating'] ?? 0.0) === 4.6, 'Periodic 5-criterion feedback calculated average 4.6');

    // B. Create Supervision Contact Request & Lecturer Reply & Student Confirmation
    $contactRecordId = $repo->createContactRequest(
        $studentId,
        $registrationId,
        'OUTLINE_REPORT',
        'SMART_THESIS_PORTAL',
        'Xin duyệt tiến độ chương 2',
        'Em đã cập nhật mô hình thực nghiệm, nhờ thầy xem giúp ạ.',
        'GRADUATION_PROJECT'
    );
    $studentRecords = $repo->getStudentRecords($studentId);
    $latestContact = $studentRecords['contact_requests'][0] ?? [];
    $assert($contactRecordId > 0 && ($latestContact['status'] ?? '') === 'PENDING_RESPONSE', 'Contact request created with PENDING_RESPONSE');

    $repo->replyToContactRequest($contactRecordId, $lecturerId, 'lecturer', 'Thầy đã xem, em bổ sung thêm bảng đối sánh kết quả nhé.');
    $studentRecords = $repo->getStudentRecords($studentId);
    $latestContact = $studentRecords['contact_requests'][0] ?? [];
    $assert(($latestContact['status'] ?? '') === 'RESPONDED', 'Lecturer replied to contact request');

    $repo->confirmContactRequestResolved($contactRecordId, $studentId);
    $studentRecords = $repo->getStudentRecords($studentId);
    $latestContact = $studentRecords['contact_requests'][0] ?? [];
    $assert(($latestContact['status'] ?? '') === 'STUDENT_CONFIRMED', 'Student confirmed contact request resolved');

    // C. Create Confidential Support Case with Urgent Bypass
    $caseRecordId = $repo->createSupportCase(
        $studentId,
        $registrationId,
        'GRADUATION_PROJECT',
        'UNREACHABLE_SUPERVISOR',
        'DEADLINE_WITHIN_72H',
        'Em cần xác nhận gấp trước hạn nộp mốc tiến độ trong 48 giờ tới.',
        'Đã gửi yêu cầu qua cổng thông tin và email học vụ.',
        'REQ-REF-001',
        true, // confidential_identity
        $contactRecordId
    );
    $studentRecords = $repo->getStudentRecords($studentId);
    $latestCase = $studentRecords['support_cases'][0] ?? [];
    $assert($caseRecordId > 0 && !empty($latestCase['confidential_identity']), 'Confidential support case created');

    // D. Verify Confidentiality in Lecturer View
    $lecturerView = $repo->getLecturerRecords($lecturerId);
    $foundLecturerCase = null;
    foreach ($lecturerView['support_cases'] as $lc) {
        if ((int)$lc['record_id'] === $caseRecordId) {
            $foundLecturerCase = $lc;
            break;
        }
    }
    $assert(
        $foundLecturerCase !== null && str_contains((string)$foundLecturerCase['student_display_name'], 'bảo mật danh tính'),
        'Confidential student identity masked for non-handler lecturer view'
    );

    // E. Verify COI Guard blocks assigning the reported lecturer as handler
    $coiBlocked = false;
    try {
        $repo->assignSupportCaseHandler($caseRecordId, $deanId, $lecturerId);
    } catch (\DomainException $e) {
        $coiBlocked = str_contains($e->getMessage(), 'COI_VIOLATION');
    }
    $assert($coiBlocked, 'COI Guard blocks assigning reported supervisor as case handler');

    // F. Assign Dean as Independent Handler
    $repo->assignSupportCaseHandler($caseRecordId, $deanId, $deanId, true, 'Phân công xác minh độc lập');
    $studentRecords = $repo->getStudentRecords($studentId);
    $latestCase = $studentRecords['support_cases'][0] ?? [];
    $assert((int)($latestCase['handler_id'] ?? 0) === $deanId, 'Independent handler assigned');

    // G. Lecturer submits Right of Reply (Giải trình)
    $repo->submitLecturerExplanation(
        $caseRecordId,
        $lecturerId,
        'Tôi đi công tác chấm thi tập trung 2 ngày qua và đã phản hồi hướng dẫn chi tiết cho sinh viên.',
        'Nhật ký phản hồi REQ-REF-001'
    );
    $studentRecords = $repo->getStudentRecords($studentId);
    $latestCase = $studentRecords['support_cases'][0] ?? [];
    $assert(!empty($latestCase['lecturer_explanation']['explanation']), 'Lecturer explanation recorded');

    // H. Dean Resolves Support Case
    $repo->resolveSupportCase(
        $caseRecordId,
        $deanId,
        'Đã xác minh hai chiều; giảng viên đã phản hồi đầy đủ và Khoa hỗ trợ gia hạn thêm 48 giờ cho mốc nộp.',
        'Gia hạn mốc tiến độ do nguyên nhân khách quan từ quá trình hướng dẫn',
        'Sinh viên nộp bản cập nhật trước 17h00.'
    );
    $studentRecords = $repo->getStudentRecords($studentId);
    $latestCase = $studentRecords['support_cases'][0] ?? [];
    $assert(($latestCase['status'] ?? '') === 'RESOLVED' && !empty($latestCase['resolution']['decision_summary']), 'Support case resolved by independent handler');

    // I. Student Appeals Resolution
    $repo->requestCaseAppeal($caseRecordId, $studentId, 'student', 'Em xin bổ sung thêm xác nhận lịch bảo vệ thử.');
    $studentRecords = $repo->getStudentRecords($studentId);
    $latestCase = $studentRecords['support_cases'][0] ?? [];
    $assert(($latestCase['status'] ?? '') === 'APPEALED', 'Student appeal recorded');

    // J. Re-resolve so clean resolved state remains and clean up temporary test records
    $pdo->prepare("DELETE FROM academic_assessment_records WHERE id IN (?, ?, ?)")
        ->execute([$fbRecordId, $contactRecordId, $caseRecordId]);
} catch (\Throwable $e) {
    fwrite(STDERR, "Exception during test: " . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n");
    exit(1);
}

echo "SUPERVISION_SUPPORT_FLOW {$passed}/" . ($passed + $failed) . " PASS\n";
exit($failed > 0 ? 1 : 0);
