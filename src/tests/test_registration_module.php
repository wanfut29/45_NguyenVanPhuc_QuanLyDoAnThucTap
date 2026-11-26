<?php
/**
 * tests/test_registration_module.php — Comprehensive Unit & Integration Tests for Milestone 5.1
 *
 * Kiểm thử toàn diện:
 * 1. PSR-4 Autoloading cho các lớp thuộc SmartThesis\Modules\Registration
 * 2. RegistrationStatus Value Object (hợp lệ, không hợp lệ, chuyển đổi trạng thái)
 * 3. Registration Domain Entity (khởi tạo, bất biến, approve, reject, cancel, changeTopic, transferSupervisor)
 * 4. CancellationRequest Domain Entity (khởi tạo, bất biến, approve, reject)
 * 5. Static Architecture & Boundary Isolation (Zero PDO/Session/Bridge trong Domain)
 * 6. SqlRegistrationRepository Integration (save insert, findById, save update, slot/active counts, reject other pending)
 * 7. SqlCancellationRequestRepository Integration (save insert, findById, findPending, update)
 * 8. Zero Downstream Overwrite (Đảm bảo 19 cột đề cương/bảo vệ không bị chạm)
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../services/AllocationService.php';

use SmartThesis\Modules\Academic\Presentation\AcademicBridge;
use SmartThesis\Modules\Registration\Application\AllocateRegistrations;
use SmartThesis\Modules\Registration\Application\ApproveCancellation;
use SmartThesis\Modules\Registration\Application\ApproveRegistration;
use SmartThesis\Modules\Registration\Domain\AllocationMatcherInterface;
use SmartThesis\Modules\Registration\Domain\GaleShapleyMatcher;
use SmartThesis\Modules\Registration\Application\GetStudentRegistration;
use SmartThesis\Modules\Registration\Application\RegisterTopic;
use SmartThesis\Modules\Registration\Application\RejectCancellation;
use SmartThesis\Modules\Registration\Application\RejectRegistration;
use SmartThesis\Modules\Registration\Application\RequestCancellation;
use SmartThesis\Modules\Registration\Application\TerminateGuidance;
use SmartThesis\Modules\Registration\Domain\CancellationRequest;
use SmartThesis\Modules\Registration\Domain\CancellationRequestRepositoryInterface;
use SmartThesis\Modules\Registration\Domain\CancellationRequestStatus;
use SmartThesis\Modules\Registration\Domain\Registration;
use SmartThesis\Modules\Registration\Domain\RegistrationRepositoryInterface;
use SmartThesis\Modules\Registration\Domain\RegistrationStatus;
use SmartThesis\Modules\Registration\Infrastructure\SqlCancellationRequestRepository;
use SmartThesis\Modules\Registration\Infrastructure\SqlRegistrationRepository;
use SmartThesis\Modules\Registration\Infrastructure\SqlRegistrationTransaction;
use SmartThesis\Modules\Registration\Infrastructure\AcademicGateway;
use SmartThesis\Modules\Registration\Infrastructure\TopicGateway;
use SmartThesis\Modules\Registration\Presentation\RegistrationBridge;
use SmartThesis\Modules\Topics\Domain\Topic;
use SmartThesis\Modules\Topics\Domain\TopicApprovalStatus;
use SmartThesis\Modules\Topics\Domain\TopicStatus;
use SmartThesis\Modules\Topics\Domain\TopicType;
use SmartThesis\Modules\Topics\Infrastructure\SqlTopicRepository;
use SmartThesis\Modules\Topics\Presentation\TopicBridge;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

echo "=========================================================\n";
echo "🧪 [Smart-Thesis] RUNNING REGISTRATION MODULE TEST SUITE (M5.1 & M5.2)\n";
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
        echo "  ❌ [FAIL] {$testName} - {$detail}\n";
    }
}

$db = DatabaseConnection::getInstance();

// =========================================================================
// SECTION 1: PSR-4 AUTOLOADING & CLASS RESOLUTION
// =========================================================================
echo "--- SECTION 1: PSR-4 Autoloading & Classes Verification ---\n";

assertTest(class_exists(RegistrationStatus::class), "RegistrationStatus value object autoloaded");
assertTest(class_exists(Registration::class), "Registration entity autoloaded");
assertTest(interface_exists(RegistrationRepositoryInterface::class), "RegistrationRepositoryInterface autoloaded");
assertTest(class_exists(CancellationRequestStatus::class), "CancellationRequestStatus value object autoloaded");
assertTest(class_exists(CancellationRequest::class), "CancellationRequest entity autoloaded");
assertTest(interface_exists(CancellationRequestRepositoryInterface::class), "CancellationRequestRepositoryInterface autoloaded");
assertTest(class_exists(SqlRegistrationRepository::class), "SqlRegistrationRepository infrastructure autoloaded");
assertTest(class_exists(SqlCancellationRequestRepository::class), "SqlCancellationRequestRepository infrastructure autoloaded");
assertTest(class_exists(RegisterTopic::class), "RegisterTopic application use case autoloaded");
assertTest(class_exists(ApproveRegistration::class), "ApproveRegistration application use case autoloaded");
assertTest(class_exists(RejectRegistration::class), "RejectRegistration application use case autoloaded");
assertTest(class_exists(RequestCancellation::class), "RequestCancellation application use case autoloaded");
assertTest(class_exists(ApproveCancellation::class), "ApproveCancellation application use case autoloaded");
assertTest(class_exists(RejectCancellation::class), "RejectCancellation application use case autoloaded");
assertTest(class_exists(GetStudentRegistration::class), "GetStudentRegistration application use case autoloaded");

// =========================================================================
// SECTION 2: REGISTRATION STATUS VALUE OBJECT
// =========================================================================
echo "\n--- SECTION 2: RegistrationStatus Value Object & State Transitions ---\n";

$statusPending = new RegistrationStatus(RegistrationStatus::PENDING);
$statusApproved = new RegistrationStatus(RegistrationStatus::APPROVED);
$statusRejected = new RegistrationStatus(RegistrationStatus::REJECTED);
$statusCancelled = new RegistrationStatus(RegistrationStatus::CANCELLED);

assertTest($statusPending->isPending(), "isPending() returns true for pending");
assertTest($statusApproved->isApproved(), "isApproved() returns true for approved");
assertTest($statusRejected->isRejected(), "isRejected() returns true for rejected");
assertTest($statusCancelled->isCancelled(), "isCancelled() returns true for cancelled");

// Invalid status throws exception
$invalidCaught = false;
try {
    new RegistrationStatus('unknown_status');
} catch (InvalidArgumentException $e) {
    $invalidCaught = true;
}
assertTest($invalidCaught, "Invalid status string throws InvalidArgumentException");

// Downstream 'in_progress' is supported for active internship execution while keeping isApproved() strict
$statusInProgress = new RegistrationStatus(RegistrationStatus::IN_PROGRESS);
assertTest($statusInProgress->isInProgress(), "isInProgress() returns true for in_progress");
assertTest(!$statusInProgress->isApproved(), "in_progress MUST NOT report isApproved() === true");

$statusCompleted = new RegistrationStatus(RegistrationStatus::COMPLETED);

// State transition rules
assertTest($statusPending->canTransitionTo($statusApproved), "Transition pending -> approved is ALLOWED");
assertTest($statusPending->canTransitionTo($statusRejected), "Transition pending -> rejected is ALLOWED");
assertTest(!$statusPending->canTransitionTo($statusCancelled), "Transition pending -> cancelled is FORBIDDEN");
assertTest(!$statusPending->canTransitionTo($statusInProgress), "Transition pending -> in_progress is FORBIDDEN");
assertTest($statusApproved->canTransitionTo($statusInProgress), "Transition approved -> in_progress is ALLOWED");
assertTest($statusApproved->canTransitionTo($statusCancelled), "Transition approved -> cancelled is ALLOWED");
assertTest($statusApproved->canTransitionTo($statusCompleted), "Transition approved -> completed is ALLOWED");
assertTest($statusInProgress->canTransitionTo($statusCompleted), "Transition in_progress -> completed is ALLOWED");
assertTest($statusInProgress->canTransitionTo($statusCancelled), "Transition in_progress -> cancelled is ALLOWED");
assertTest(!$statusInProgress->canTransitionTo($statusApproved), "Transition in_progress -> approved is FORBIDDEN");
assertTest(!$statusInProgress->canTransitionTo($statusPending), "Transition in_progress -> pending is FORBIDDEN");
assertTest(!$statusInProgress->canTransitionTo($statusRejected), "Transition in_progress -> rejected is FORBIDDEN");
assertTest(!$statusApproved->canTransitionTo($statusRejected), "Transition approved -> rejected is FORBIDDEN");
assertTest(!$statusApproved->canTransitionTo($statusPending), "Transition approved -> pending is FORBIDDEN");
assertTest(!$statusRejected->canTransitionTo($statusApproved), "Transition rejected -> approved is FORBIDDEN (Terminal)");
assertTest(!$statusCancelled->canTransitionTo($statusApproved), "Transition cancelled -> approved is FORBIDDEN (Terminal)");

// =========================================================================
// SECTION 3: REGISTRATION DOMAIN ENTITY & INVARIANTS
// =========================================================================
echo "\n--- SECTION 3: Registration Entity Invariants & Domain Mutations ---\n";

$reg = Registration::createPending(101, 201, 301, 'blue');
assertTest($reg->getId() === null, "createPending creates unsaved entity with null ID");
assertTest($reg->getStudentId() === 101, "getStudentId matches initialized value");
assertTest($reg->getTopicId() === 201, "getTopicId matches initialized value");
assertTest($reg->getLecturerId() === 301, "getLecturerId matches initialized value");
assertTest($reg->getStatus()->isPending(), "Initial status is pending");
assertTest($reg->getBindingColor() === 'blue', "Binding color is blue");

// Invariants: Student ID <= 0 throws exception
$invStudent = false;
try {
    Registration::createPending(0, 201, 301);
} catch (InvalidArgumentException $e) {
    $invStudent = true;
}
assertTest($invStudent, "studentId <= 0 throws InvalidArgumentException");

// Invariants: Topic ID <= 0 throws exception
$invTopic = false;
try {
    Registration::createPending(101, 0, 301);
} catch (InvalidArgumentException $e) {
    $invTopic = true;
}
assertTest($invTopic, "topicId <= 0 throws InvalidArgumentException");

// Invariants: Lecturer ID <= 0 throws exception
$invLecturer = false;
try {
    Registration::createPending(101, 201, 0);
} catch (InvalidArgumentException $e) {
    $invLecturer = true;
}
assertTest($invLecturer, "lecturerId <= 0 throws InvalidArgumentException");

// Invariants: Invalid binding color
$invColor = false;
try {
    Registration::createPending(101, 201, 301, 'red');
} catch (InvalidArgumentException $e) {
    $invColor = true;
}
assertTest($invColor, "Invalid binding color 'red' throws InvalidArgumentException");

// Transition: Approve
$regApprove = Registration::createPending(102, 202, 302);
$regApprove->approve();
assertTest($regApprove->isApproved(), "approve() transitions status to approved");
assertTest($regApprove->getApprovedAt() !== null, "approve() populates approvedAt timestamp");

// Illegal transition: Cannot approve already approved registration
$illegalApprove = false;
try {
    $regApprove->approve();
} catch (DomainException $e) {
    $illegalApprove = true;
}
assertTest($illegalApprove, "approve() on approved registration throws DomainException");

// Transition: Reject
$regReject = Registration::createPending(103, 203, 303);
$regReject->reject("Không đủ kiến thức nền tảng");
assertTest($regReject->isRejected(), "reject() transitions status to rejected");
assertTest($regReject->getRejectionReason() === "Không đủ kiến thức nền tảng", "reject() stores rejection reason");

// Transition: Cancel
$regCancel = Registration::createPending(104, 204, 304);
$regCancel->approve();
$regCancel->cancel("Sinh viên đi du học");
assertTest($regCancel->isCancelled(), "cancel() transitions approved registration to cancelled");
assertTest($regCancel->getRejectionReason() === "Sinh viên đi du học", "cancel() stores cancellation reason");

// Illegal transition: Cannot cancel pending registration directly
$illegalCancel = false;
try {
    $regPendingCancel = Registration::createPending(105, 205, 305);
    $regPendingCancel->cancel("Hủy ngang");
} catch (DomainException $e) {
    $illegalCancel = true;
}
assertTest($illegalCancel, "cancel() on pending registration throws DomainException");

// Topic Change & Transfer
$regMutate = Registration::createPending(106, 206, 306);
$regMutate->changeTopic(207);
assertTest($regMutate->getTopicId() === 207, "changeTopic() successfully changes topicId");
$regMutate->transferSupervisor(208, 308);
assertTest($regMutate->getTopicId() === 208 && $regMutate->getLecturerId() === 308, "transferSupervisor() updates both topicId and lecturerId");

// =========================================================================
// SECTION 4: CANCELLATION REQUEST ENTITY
// =========================================================================
echo "\n--- SECTION 4: CancellationRequest Entity & Lifecycle ---\n";

$cancelReq = CancellationRequest::create(501, "Lý do sức khỏe");
assertTest($cancelReq->getRegistrationId() === 501, "getRegistrationId matches initialized value");
assertTest($cancelReq->getReason() === "Lý do sức khỏe", "getReason matches initialized value");
assertTest($cancelReq->isPending(), "Initial CancellationRequest status is pending");

$cancelReq->approve();
assertTest($cancelReq->isApproved(), "approve() transitions CancellationRequest to approved");

$cancelReq2 = CancellationRequest::create(502, "Lý do cá nhân");
$cancelReq2->reject();
assertTest($cancelReq2->isRejected(), "reject() transitions CancellationRequest to rejected");

// =========================================================================
// SECTION 5: STATIC ARCHITECTURE & BOUNDARY ISOLATION
// =========================================================================
echo "\n--- SECTION 5: Static Architecture & Domain Isolation Verification ---\n";

$domainFiles = [
    __DIR__ . '/../modules/Registration/Domain/Registration.php',
    __DIR__ . '/../modules/Registration/Domain/RegistrationStatus.php',
    __DIR__ . '/../modules/Registration/Domain/CancellationRequest.php',
    __DIR__ . '/../modules/Registration/Domain/CancellationRequestStatus.php',
    __DIR__ . '/../modules/Registration/Domain/RegistrationRepositoryInterface.php',
    __DIR__ . '/../modules/Registration/Domain/CancellationRequestRepositoryInterface.php',
];

$disallowedPatterns = [
    '$_SESSION',
    'auth.php',
    'AcademicBridge',
    'TopicBridge',
    'IdentityBridge',
    'AiService',
    'Gemini',
    'blockchain',
    'PDO',
    'DatabaseConnection',
];

$domainClean = true;
$violations = [];
foreach ($domainFiles as $file) {
    $content = file_get_contents($file);
    foreach ($disallowedPatterns as $pattern) {
        if (stripos($content, $pattern) !== false) {
            $domainClean = false;
            $violations[] = basename($file) . " contains '{$pattern}'";
        }
    }
}
assertTest($domainClean, "Domain layer contains ZERO forbidden dependencies", implode(', ', $violations));

// =========================================================================
// SECTION 6: SQL REPOSITORY INTEGRATION TESTS (LIVE MYSQL)
// =========================================================================
echo "\n--- SECTION 6: SqlRegistrationRepository Live MySQL Integration ---\n";

// Lấy 1 student, 1 lecturer, 1 topic thực tế
$testStu = (int)($db->fetchOne("SELECT id FROM users WHERE role = 'student' LIMIT 1")['id'] ?? 1);
$testLec = (int)($db->fetchOne("SELECT id FROM users WHERE role = 'lecturer' LIMIT 1")['id'] ?? 1);
$testTop = (int)($db->fetchOne("SELECT id FROM topics WHERE deleted_at IS NULL LIMIT 1")['id'] ?? 1);

$regRepo = new SqlRegistrationRepository($db);

// 1. Insert Registration
$newReg = Registration::createPending($testStu, $testTop, $testLec, 'green');
$newRegId = $regRepo->save($newReg);
assertTest($newRegId > 0, "SqlRegistrationRepository::save (insert) returns positive integer ID: {$newRegId}");

// 2. Find by ID
$fetchedReg = $regRepo->findById($newRegId);
assertTest($fetchedReg !== null, "findById({$newRegId}) retrieves persisted entity");
assertTest($fetchedReg->getStudentId() === $testStu, "Persisted studentId matches");
assertTest($fetchedReg->getTopicId() === $testTop, "Persisted topicId matches");
assertTest($fetchedReg->getLecturerId() === $testLec, "Persisted lecturerId matches");
assertTest($fetchedReg->getStatus()->isPending(), "Persisted status is pending");
assertTest($fetchedReg->getBindingColor() === 'green', "Persisted binding_color is green");

// 3. Update Registration
$fetchedReg->approve(new DateTimeImmutable(), new DateTimeImmutable('2026-09-15'));
$updatedId = $regRepo->save($fetchedReg);
assertTest($updatedId === $newRegId, "save() on existing entity updates same ID");

$reFetched = $regRepo->findById($newRegId);
assertTest($reFetched->isApproved(), "Updated status is approved in database");
assertTest($reFetched->getApprovedAt() !== null, "Updated approved_at timestamp is persisted");
assertTest($reFetched->getStartDate()?->format('Y-m-d') === '2026-09-15', "Updated start_date is persisted");

// 4. Downstream Protection Verification (Check that 19 columns were not corrupted)
$rawRow = $db->fetchOne("SELECT outline_status, final_submission_status, eligible_for_defense FROM registrations WHERE id = ?", [$newRegId]);
assertTest(
    $rawRow['outline_status'] === 'none' && $rawRow['final_submission_status'] === 'none' && (int)$rawRow['eligible_for_defense'] === 0,
    "Downstream columns (outline_status, final_submission_status, eligible_for_defense) remain strictly intact"
);

// 5. Query Active & Counts
$activeReg = $regRepo->findActiveByStudentId($testStu);
assertTest($activeReg !== null && $activeReg->getId() === $newRegId, "findActiveByStudentId retrieves the approved registration");

$occupiedSlots = $regRepo->countOccupiedSlotsByTopicId($testTop);
assertTest($occupiedSlots >= 1, "countOccupiedSlotsByTopicId reflects the approved registration (count: {$occupiedSlots})");

$activeStudents = $regRepo->countActiveStudentsByLecturerId($testLec);
assertTest($activeStudents >= 1, "countActiveStudentsByLecturerId reflects the approved registration (count: {$activeStudents})");

// 6. Test rejectOtherPendingRegistrations
$otherPending = Registration::createPending($testStu, $testTop, $testLec);
$otherPendingId = $regRepo->save($otherPending);
$rejectedCount = $regRepo->rejectOtherPendingRegistrations($testStu, $newRegId, "Triệt tiêu do đề tài khác đã được duyệt");
assertTest($rejectedCount >= 1, "rejectOtherPendingRegistrations rejected {$rejectedCount} other pending registration(s)");

$checkOther = $regRepo->findById($otherPendingId);
assertTest($checkOther->isRejected(), "Other pending registration status transitioned to rejected");
assertTest($checkOther->getRejectionReason() === "Triệt tiêu do đề tài khác đã được duyệt", "Other pending registration stored rejection reason");

// =========================================================================
// SECTION 7: SQL CANCELLATION REQUEST REPOSITORY INTEGRATION
// =========================================================================
echo "\n--- SECTION 7: SqlCancellationRequestRepository Live MySQL Integration ---\n";

$cancelRepo = new SqlCancellationRequestRepository($db);

$testCancelReq = CancellationRequest::create($newRegId, "Minh chứng lý do kiểm thử tự động");
$cancelReqId = $cancelRepo->save($testCancelReq);
assertTest($cancelReqId > 0, "SqlCancellationRequestRepository::save (insert) returns positive integer ID: {$cancelReqId}");

$fetchedCancel = $cancelRepo->findById($cancelReqId);
assertTest($fetchedCancel !== null, "findById({$cancelReqId}) retrieves persisted cancellation request");
assertTest($fetchedCancel->getRegistrationId() === $newRegId, "Persisted registrationId matches");
assertTest($fetchedCancel->isPending(), "Persisted status is pending");

$pendingByReg = $cancelRepo->findPendingByRegistrationId($newRegId);
assertTest($pendingByReg !== null && $pendingByReg->getId() === $cancelReqId, "findPendingByRegistrationId retrieves correct request");

$fetchedCancel->approve();
$cancelRepo->save($fetchedCancel);

$approvedCancel = $cancelRepo->findById($cancelReqId);
assertTest($approvedCancel->isApproved(), "Updated CancellationRequest status is approved in database");

// =========================================================================
// SECTION 8: APPLICATION USE CASE — RegisterTopic
// =========================================================================
// Dọn dẹp dữ liệu rác từ các lần test trước nếu có
$db->execute("DELETE FROM cancel_requests WHERE reason LIKE 'M5_%' OR reason LIKE 'Xin%' OR reason LIKE 'Minh%'");
$db->execute("DELETE FROM registrations WHERE student_id IN (SELECT id FROM users WHERE username LIKE 'm5_%')");
$db->execute("DELETE FROM topics WHERE title LIKE 'M5 %'");
$db->execute("DELETE FROM users WHERE username LIKE 'm5_%'");
$db->execute("DELETE FROM registration_rounds WHERE research_directions LIKE 'M5_%'");

// Tạo test users cho Application layer
$db->execute("INSERT INTO users (username, password, full_name, role, thesis_eligible, gpa, credits_accumulated, conduct_points) VALUES ('m5_stu_elig', 'secret', 'Sinh Viên Đủ Chuẩn', 'student', 1, 3.6, 135, 90)");
$stuEligId = (int)$db->getPdo()->lastInsertId();

$db->execute("INSERT INTO users (username, password, full_name, role, thesis_eligible, gpa, credits_accumulated) VALUES ('m5_stu_inelig', 'secret', 'Sinh Viên Chưa Đủ Chuẩn', 'student', 0, 2.1, 75)");
$stuIneligId = (int)$db->getPdo()->lastInsertId();

$db->execute("INSERT INTO users (username, password, full_name, role, thesis_eligible, gpa, credits_accumulated, conduct_points) VALUES ('m5_stu_other', 'secret', 'Sinh Viên Khác', 'student', 1, 3.4, 125, 90)");
$stuOtherId = (int)$db->getPdo()->lastInsertId();

$db->execute("INSERT INTO users (username, password, full_name, role, max_students_quota) VALUES ('m5_lec_a', 'secret', 'Giảng Viên A', 'lecturer', 5)");
$lecAId = (int)$db->getPdo()->lastInsertId();

$db->execute("INSERT INTO users (username, password, full_name, role, max_students_quota) VALUES ('m5_lec_b', 'secret', 'Giảng Viên B', 'lecturer', 5)");
$lecBId = (int)$db->getPdo()->lastInsertId();

$db->execute("INSERT INTO users (username, password, full_name, role, max_students_quota) VALUES ('m5_lec_full', 'secret', 'Giảng Viên Đầy Quota', 'lecturer', 1)");
$lecFullId = (int)$db->getPdo()->lastInsertId();

// Tạo test topics
$topicRepo = new SqlTopicRepository($db);

$topOpen = new Topic(null, "M5 Đề tài Mở Thesis", "Mô tả đề tài mở", $lecAId, 2, null, null, new TopicStatus(TopicStatus::OPEN), new TopicApprovalStatus(TopicApprovalStatus::APPROVED), new TopicType(TopicType::THESIS));
$topOpenId = $topicRepo->save($topOpen);

$topClosed = new Topic(null, "M5 Đề tài Đóng", "Mô tả đề tài đóng", $lecAId, 2, null, null, new TopicStatus(TopicStatus::CLOSED), new TopicApprovalStatus(TopicApprovalStatus::APPROVED), new TopicType(TopicType::THESIS));
$topClosedId = $topicRepo->save($topClosed);

$topPendingTopic = new Topic(null, "M5 Đề tài Chờ Duyệt", "Mô tả đề tài chờ duyệt", $lecAId, 2, null, null, new TopicStatus(TopicStatus::OPEN), new TopicApprovalStatus(TopicApprovalStatus::PENDING), new TopicType(TopicType::THESIS));
$topPendingTopicId = $topicRepo->save($topPendingTopic);

$topInternship = new Topic(null, "M5 Đề tài Thực Tập", "Mô tả đề tài thực tập", $lecAId, 2, null, null, new TopicStatus(TopicStatus::OPEN), new TopicApprovalStatus(TopicApprovalStatus::APPROVED), new TopicType(TopicType::INTERNSHIP));
$topInternshipId = $topicRepo->save($topInternship);

$topCapOne = new Topic(null, "M5 Đề tài 1 Slot", "Mô tả đề tài 1 slot", $lecAId, 1, null, null, new TopicStatus(TopicStatus::OPEN), new TopicApprovalStatus(TopicApprovalStatus::APPROVED), new TopicType(TopicType::THESIS));
$topCapOneId = $topicRepo->save($topCapOne);

$topQuotaLec = new Topic(null, "M5 Đề tài GV Đầy Quota", "Mô tả đề tài GV đầy quota", $lecFullId, 2, null, null, new TopicStatus(TopicStatus::OPEN), new TopicApprovalStatus(TopicApprovalStatus::APPROVED), new TopicType(TopicType::THESIS));
$topQuotaLecId = $topicRepo->save($topQuotaLec);

$transaction = new SqlRegistrationTransaction($db);
$academicGateway = new AcademicGateway();
$topicGateway = new TopicGateway();
$ucRegister = new RegisterTopic($regRepo, $transaction, $academicGateway, $topicGateway);

// 1. Khi chưa có đợt học vụ mở -> từ chối (INV-REG-01)
$openRounds = $db->fetchAll("SELECT id FROM registration_rounds WHERE status = 'open'");
$openRoundIds = array_column($openRounds, 'id');
if (!empty($openRoundIds)) {
    $db->execute("UPDATE registration_rounds SET status = 'closed' WHERE id IN (" . implode(',', $openRoundIds) . ")");
}

$resNoRound = $ucRegister->execute($stuEligId, $topOpenId);
assertTest(!$resNoRound->isSuccess() && str_contains($resNoRound->getError() ?? '', 'không có đợt học vụ'), "RegisterTopic rejects when round is closed / not open (INV-REG-01)");

// Tạo đợt học vụ mở cho các test tiếp theo
$db->execute("INSERT INTO registration_rounds (semester, academic_year, start_date, end_date, status, research_directions) VALUES ('HK1', '2026-2027', NOW() - INTERVAL 1 DAY, NOW() + INTERVAL 30 DAY, 'open', 'M5_REG_ROUND')");
$roundId = (int)$db->getPdo()->lastInsertId();

// 2. Tham số không hợp lệ
assertTest(!$ucRegister->execute(-1, $topOpenId)->isSuccess(), "RegisterTopic rejects invalid studentId <= 0");
assertTest(!$ucRegister->execute($stuEligId, -1)->isSuccess(), "RegisterTopic rejects invalid topicId <= 0");
assertTest(!$ucRegister->execute($stuEligId, 999999)->isSuccess(), "RegisterTopic rejects non-existent topicId");

// 3. Đề tài đóng hoặc chưa duyệt (INV-REG-02)
$resClosed = $ucRegister->execute($stuEligId, $topClosedId);
assertTest(!$resClosed->isSuccess(), "RegisterTopic rejects closed topic (INV-REG-02)");

$resPendingTop = $ucRegister->execute($stuEligId, $topPendingTopicId);
assertTest(!$resPendingTop->isSuccess(), "RegisterTopic rejects non-approved topic (INV-REG-02)");

// 4. Sinh viên chưa đủ điều kiện làm ĐATN (INV-REG-03)
$resInelig = $ucRegister->execute($stuIneligId, $topOpenId);
assertTest(!$resInelig->isSuccess() && str_contains($resInelig->getError() ?? '', 'chưa đủ điều kiện'), "RegisterTopic rejects thesis topic for ineligible student (INV-REG-03)");

// Sinh viên chưa đủ ĐATN được phép đăng ký Internship
$resIntern = $ucRegister->execute($stuIneligId, $topInternshipId);
assertTest($resIntern->isSuccess(), "RegisterTopic allows internship topic for student ineligible for thesis");
$internRegId = $resIntern->getData()['registration_id'];
assertTest($resIntern->getData()['binding_color'] === 'green', "Internship registration has binding_color = green");

// 5. Sinh viên đủ chuẩn đăng ký đề tài Thesis thành công
$resThesis = $ucRegister->execute($stuEligId, $topOpenId);
assertTest($resThesis->isSuccess(), "RegisterTopic creates pending registration for eligible student");
$thesisRegId = $resThesis->getData()['registration_id'];
assertTest($resThesis->getData()['status'] === 'pending', "Newly registered topic is in pending status");
assertTest($resThesis->getData()['binding_color'] === 'blue', "Thesis registration has binding_color = blue");

// 6. Sinh viên đã có đề tài active -> chặn đăng ký thêm (INV-REG-04)
$resDupActive = $ucRegister->execute($stuEligId, $topInternshipId);
assertTest(!$resDupActive->isSuccess(), "RegisterTopic rejects student with existing active registration (INV-REG-04)");

// 7. Sức chứa đề tài đầy (INV-REG-06)
// Chiếm 1 slot duy nhất của $topCapOneId
$regCapOne = new Registration(null, $stuOtherId, $topCapOneId, $lecAId, new RegistrationStatus(RegistrationStatus::APPROVED));
$regCapOneId = $regRepo->save($regCapOne);

$db->execute("INSERT INTO users (username, password, full_name, role, thesis_eligible, gpa, credits_accumulated, conduct_points) VALUES ('m5_stu_temp', 'secret', 'Temp Student', 'student', 1, 3.6, 135, 90)");
$stuTempId = (int)$db->getPdo()->lastInsertId();

$resCapFull = $ucRegister->execute($stuTempId, $topCapOneId);
assertTest(!$resCapFull->isSuccess() && str_contains($resCapFull->getError() ?? '', 'hết slot'), "RegisterTopic rejects when topic capacity is full (INV-REG-06)");

// 8. Định mức giảng viên đầy (INV-REG-05)
// $lecFullId có max_students_quota = 1, gán 1 sinh viên approved cho giảng viên này
$regQuota = new Registration(null, $stuOtherId, $topQuotaLecId, $lecFullId, new RegistrationStatus(RegistrationStatus::APPROVED));
$regQuotaId = $regRepo->save($regQuota);

$resQuotaFull = $ucRegister->execute($stuTempId, $topQuotaLecId);
assertTest(!$resQuotaFull->isSuccess() && (str_contains($resQuotaFull->getError() ?? '', 'định mức') || str_contains($resQuotaFull->getError() ?? '', 'hạn mức')), "RegisterTopic rejects when lecturer quota is full (INV-REG-05)");

// 8b. Định mức Giảng viên theo chức danh/học vị (Điều 5 Dự thảo 339 - Phương án 1)
$db->execute("INSERT INTO users (username, password, full_name, role, academic_rank, max_students_quota) VALUES ('m5_lec_ths', 'secret', 'ThS. Giảng Viên Test', 'lecturer', 'ThS', 10)");
$lecThsId = (int)$db->getPdo()->lastInsertId();

$topThs = new Topic(null, "M5 Đề tài ThS Thesis", "Mô tả ThS", $lecThsId, 10, null, null, new TopicStatus(TopicStatus::OPEN), new TopicApprovalStatus(TopicApprovalStatus::APPROVED), new TopicType(TopicType::THESIS));
$topThsId = $topicRepo->save($topThs);

// ThS có định mức 3 sinh viên khóa luận (mặc dù max_students_quota đặt 10). Gán 3 sinh viên approved.
$thsStudentIds = [];
for ($i = 1; $i <= 3; $i++) {
    $db->execute("INSERT INTO users (username, password, full_name, role, thesis_eligible, gpa, credits_accumulated, conduct_points) VALUES ('m5_stu_ths_{$i}', 'secret', 'SV ThS {$i}', 'student', 1, 3.5, 130, 90)");
    $sId = (int)$db->getPdo()->lastInsertId();
    $thsStudentIds[] = $sId;
    $regThs = new Registration(null, $sId, $topThsId, $lecThsId, new RegistrationStatus(RegistrationStatus::APPROVED));
    $regRepo->save($regThs);
}

// Sinh viên thứ 4 đăng ký đề tài khóa luận của ThS -> Bị từ chối do đạt định mức 3 sinh viên
$resThsFull = $ucRegister->execute($stuTempId, $topThsId);
assertTest(!$resThsFull->isSuccess() && str_contains($resThsFull->getError() ?? '', 'định mức số lượng sinh viên hướng dẫn tối đa (3)'), "Article 5: ThS supervisor quota of 3 for thesis is enforced");

// =========================================================================
// SECTION 9: APPLICATION USE CASES — ApproveRegistration & RejectRegistration
// =========================================================================
echo "\n--- SECTION 9: Application Use Cases — ApproveRegistration & RejectRegistration ---\n";

$ucApprove = new ApproveRegistration($regRepo, $transaction, $academicGateway, $topicGateway);
$ucReject = new RejectRegistration($regRepo, $transaction);

// 1. Approve: Tham số không hợp lệ & IDOR Check
assertTest(!$ucApprove->execute(999999, $lecAId)->isSuccess(), "ApproveRegistration rejects non-existent registration");

$resIdorApprove = $ucApprove->execute($thesisRegId, $lecBId);
assertTest(!$resIdorApprove->isSuccess(), "ApproveRegistration blocks unauthorized Lecturer B from approving Lecturer A's topic (IDOR protection)");

// 2. Tạo thêm 1 đơn pending khác cho sinh viên $stuEligId trên đề tài khác để kiểm tra triệt tiêu nguyện vọng
$secondPending = Registration::createPending($stuEligId, $topInternshipId, $lecAId, 'green');
$secondPendingId = $regRepo->save($secondPending);

// 3. Phê duyệt hợp lệ bởi giảng viên hướng dẫn chính thức
$resApprove = $ucApprove->execute($thesisRegId, $lecAId);
assertTest($resApprove->isSuccess(), "ApproveRegistration succeeds for legitimate supervisor");
assertTest($resApprove->getData()['status'] === 'approved', "Approved registration status is 'approved'");

$approvedRegInDb = $regRepo->findById($thesisRegId);
assertTest($approvedRegInDb->isApproved(), "Registration in DB is now approved");
assertTest($approvedRegInDb->getApprovedAt() !== null, "approved_at timestamp is populated");

// 4. Kiểm tra triệt tiêu nguyện vọng (INV-REG-07)
$secondPendingInDb = $regRepo->findById($secondPendingId);
assertTest($secondPendingInDb->isRejected(), "Second pending registration was automatically rejected upon approval of primary registration (INV-REG-07)");
assertTest(str_contains($secondPendingInDb->getRejectionReason(), 'Tự động từ chối'), "Rejection reason recorded for auto-rejected registration");

// 5. Không thể approve đơn đã approved
$resDoubleApprove = $ucApprove->execute($thesisRegId, $lecAId);
assertTest(!$resDoubleApprove->isSuccess(), "ApproveRegistration rejects already approved registration");

// 6. RejectRegistration
// Tạo 1 đơn pending mới để test từ chối
$db->execute("INSERT INTO users (username, password, full_name, role, thesis_eligible) VALUES ('m5_stu_reject_test', 'secret', 'Reject Test Student', 'student', 1)");
$stuRejectTestId = (int)$db->getPdo()->lastInsertId();

$regToReject = Registration::createPending($stuRejectTestId, $topOpenId, $lecAId, 'blue');
$regToRejectId = $regRepo->save($regToReject);

assertTest(!$ucReject->execute(999999, $lecAId, "Lý do")->isSuccess(), "RejectRegistration rejects non-existent registration");
assertTest(!$ucReject->execute($regToRejectId, $lecAId, "")->isSuccess(), "RejectRegistration rejects empty reason");

$resIdorReject = $ucReject->execute($regToRejectId, $lecBId, "Từ chối trái quyền");
assertTest(!$resIdorReject->isSuccess(), "RejectRegistration blocks unauthorized Lecturer B from rejecting Lecturer A's registration (IDOR protection)");

$resLegitReject = $ucReject->execute($regToRejectId, $lecAId, "Sinh viên chưa đủ kiến thức chuyên môn phù hợp với đề tài");
assertTest($resLegitReject->isSuccess(), "RejectRegistration succeeds for legitimate supervisor with valid reason");

$rejectedRegInDb = $regRepo->findById($regToRejectId);
assertTest($rejectedRegInDb->isRejected(), "Registration in DB is now rejected");
assertTest($rejectedRegInDb->getRejectionReason() === "Sinh viên chưa đủ kiến thức chuyên môn phù hợp với đề tài", "Rejection reason matches input");

// Không thể reject đơn đã rejected
assertTest(!$ucReject->execute($regToRejectId, $lecAId, "Thử từ chối lần 2")->isSuccess(), "RejectRegistration rejects already rejected registration");

// =========================================================================
// SECTION 10: APPLICATION USE CASES — Cancellation Workflow
// =========================================================================
echo "\n--- SECTION 10: Application Use Cases — Cancellation Workflow ---\n";

$ucReqCancel = new RequestCancellation($regRepo, $cancelRepo, $transaction);
$ucApproveCancel = new ApproveCancellation($regRepo, $cancelRepo, $transaction);
$ucRejectCancel = new RejectCancellation($cancelRepo, $transaction);

// 1. RequestCancellation: IDOR & Validation
assertTest(!$ucReqCancel->execute(999999, $stuEligId, "Lý do")->isSuccess(), "RequestCancellation rejects non-existent registration");
assertTest(!$ucReqCancel->execute($thesisRegId, $stuEligId, "")->isSuccess(), "RequestCancellation rejects empty reason");

// Sinh viên B không thể xin hủy đề tài của Sinh viên A (IDOR protection)
$resIdorReqCancel = $ucReqCancel->execute($thesisRegId, $stuOtherId, "Hủy trái phép");
assertTest(!$resIdorReqCancel->isSuccess(), "RequestCancellation blocks Student B from cancelling Student A's registration (IDOR protection)");

// Đơn ở trạng thái pending không thể nộp đơn hủy (chỉ approved mới được hủy)
$pendingRegForCancelTest = Registration::createPending($stuTempId, $topOpenId, $lecAId, 'blue');
$pendingRegForCancelTestId = $regRepo->save($pendingRegForCancelTest);
assertTest(!$ucReqCancel->execute($pendingRegForCancelTestId, $stuTempId, "Xin hủy đơn pending")->isSuccess(), "RequestCancellation rejects cancellation request for non-approved registration");

// Sinh viên A nộp đơn xin hủy đề tài approved thành công
$resReqCancel = $ucReqCancel->execute($thesisRegId, $stuEligId, "Xin rút đề tài do chuyển hướng nghiên cứu");
assertTest($resReqCancel->isSuccess(), "RequestCancellation succeeds for legitimate student owner");
$cancelReq1Id = $resReqCancel->getData()['cancellation_request_id'];
assertTest($resReqCancel->getData()['status'] === 'pending', "CancellationRequest status is pending");

// Kiểm tra tính Idempotency: Không thể gửi đơn hủy thứ hai khi đang có đơn pending
$resDupReqCancel = $ucReqCancel->execute($thesisRegId, $stuEligId, "Gửi lại đơn hủy");
assertTest(!$resDupReqCancel->isSuccess(), "RequestCancellation rejects duplicate pending cancellation request (Idempotency)");

// 2. ApproveCancellation: Authorization & Atomic Mutation
// Sinh viên hoặc Giảng viên không có quyền duyệt đơn hủy
assertTest(!$ucApproveCancel->execute($cancelReq1Id, $stuEligId, ['student'])->isSuccess(), "ApproveCancellation blocks student role");
assertTest(!$ucApproveCancel->execute($cancelReq1Id, $lecAId, ['lecturer'])->isSuccess(), "ApproveCancellation blocks lecturer role");

// Admin phê duyệt đơn hủy
$resAdminApprove = $ucApproveCancel->execute($cancelReq1Id, 1828, ['admin']);
assertTest($resAdminApprove->isSuccess(), "ApproveCancellation succeeds for admin role");
assertTest($resAdminApprove->getData()['status'] === 'cancelled', "ApproveCancellation returns cancelled status");

$cancelledReqInDb = $cancelRepo->findById($cancelReq1Id);
assertTest($cancelledReqInDb->isApproved(), "CancellationRequest in DB is marked approved");

$cancelledRegInDb = $regRepo->findById($thesisRegId);
assertTest($cancelledRegInDb->isCancelled(), "Registration in DB is marked cancelled (Soft cancellation, historical record preserved)");

// 3. RejectCancellation:
// Tạo 1 registration approved khác và request cancellation để test reject đơn hủy
$regToCancel2 = new Registration(null, $stuOtherId, $topOpenId, $lecAId, new RegistrationStatus(RegistrationStatus::APPROVED));
$regToCancel2Id = $regRepo->save($regToCancel2);

$resReqCancel2 = $ucReqCancel->execute($regToCancel2Id, $stuOtherId, "Xin hủy lần 2");
$cancelReq2Id = $resReqCancel2->getData()['cancellation_request_id'];

assertTest(!$ucRejectCancel->execute($cancelReq2Id, $stuOtherId, ['student'])->isSuccess(), "RejectCancellation blocks non-admin role");

$resRejectCancel = $ucRejectCancel->execute($cancelReq2Id, 1828, ['admin']);
assertTest($resRejectCancel->isSuccess(), "RejectCancellation succeeds for admin role");
assertTest($resRejectCancel->getData()['status'] === 'rejected', "RejectCancellation returns rejected status");

$rejectedCancelInDb = $cancelRepo->findById($cancelReq2Id);
assertTest($rejectedCancelInDb->isRejected(), "CancellationRequest is marked rejected in DB");

$regKeptInDb = $regRepo->findById($regToCancel2Id);
assertTest($regKeptInDb->isApproved(), "Registration remains in approved status when cancellation request is rejected");

// =========================================================================
// SECTION 11: APPLICATION USE CASE — GetStudentRegistration
// =========================================================================
echo "\n--- SECTION 11: Application Use Case — GetStudentRegistration ---\n";

$ucGetReg = new GetStudentRegistration($regRepo, $cancelRepo);

// 1. Tham số không hợp lệ
assertTest(!$ucGetReg->execute(-1, $stuEligId, ['student'])->isSuccess(), "GetStudentRegistration rejects invalid studentId");

// 2. IDOR: Sinh viên B không thể xem của Sinh viên A nếu không có quyền đặc quyền
$resIdorGet = $ucGetReg->execute($stuEligId, $stuOtherId, ['student']);
assertTest(!$resIdorGet->isSuccess(), "GetStudentRegistration blocks cross-student inspection (IDOR protection)");

// 3. Sinh viên xem của chính mình
$resOwnGet = $ucGetReg->execute($stuEligId, $stuEligId, ['student']);
assertTest($resOwnGet->isSuccess(), "GetStudentRegistration allows student viewing own records");
assertTest(is_array($resOwnGet->getData()['history']), "GetStudentRegistration returns history array");

// 4. Admin / Giảng viên có quyền xem hồ sơ sinh viên
assertTest($ucGetReg->execute($stuEligId, 1828, ['admin'])->isSuccess(), "GetStudentRegistration allows admin to view student registration");
assertTest($ucGetReg->execute($stuEligId, $lecAId, ['lecturer'])->isSuccess(), "GetStudentRegistration allows lecturer to view student registration");

// =========================================================================
// SECTION 12: STATIC ARCHITECTURE & BOUNDARY VERIFICATION
// =========================================================================
echo "\n--- SECTION 12: Static Architecture & Boundary Verification on Application ---\n";

$appDir = __DIR__ . '/../modules/Registration/Application';
$appFiles = glob($appDir . '/*.php');
$forbiddenHits = [];

foreach ($appFiles as $file) {
    $content = file_get_contents($file);
    if (preg_match('/(\$_SESSION|auth\.php|\bPDO\b|\$conn|INSERT\s+INTO|\bUPDATE\s+\w+|DELETE\s+FROM|AiService|Gemini|Blockchain)/i', $content, $matches)) {
        $forbiddenHits[] = basename($file) . " matched: " . $matches[0];
    }
}

assertTest(empty($forbiddenHits), "Registration Application layer has ZERO forbidden dependencies, raw SQL, session or AI references", implode('; ', $forbiddenHits));

// =========================================================================
// SECTION 13: CONCURRENCY & TRANSACTION BOUNDARY VERIFICATION
// =========================================================================
echo "\n--- SECTION 13: Concurrency & Transaction Boundary Verification ---\n";

// Kiểm tra các truy vấn có FOR UPDATE
$testOccupiedSlotsLock = $regRepo->countOccupiedSlotsByTopicIdForUpdate($topOpenId);
assertTest(is_int($testOccupiedSlotsLock), "countOccupiedSlotsByTopicIdForUpdate executes safely with FOR UPDATE lock");

$testActiveLock = $regRepo->findActiveByStudentIdForUpdate($stuOtherId);
assertTest($testActiveLock !== null && $testActiveLock->isApproved(), "findActiveByStudentIdForUpdate locks and retrieves active registration");

// Kiểm tra Transaction Rollback: Thử thực hiện mutation thất bại và xác nhận không có dữ liệu mồ côi
$beforeCount = (int)$db->fetchOne("SELECT COUNT(*) as c FROM registrations")['c'];
try {
    $db->transactional(function () use ($regRepo, $stuTempId, $topOpenId, $lecAId) {
        $fakeReg = Registration::createPending($stuTempId, $topOpenId, $lecAId, 'blue');
        $regRepo->save($fakeReg);
        throw new RuntimeException("Cố tình ném lỗi để kiểm tra rollback");
    });
} catch (RuntimeException $e) {
    // Expected rollback
}
$afterCount = (int)$db->fetchOne("SELECT COUNT(*) as c FROM registrations")['c'];
assertTest($beforeCount === $afterCount, "Transaction rollback cleanly restores state without orphaned records");

// =========================================================================
// SECTION 14: APPLICATION USE CASE — TerminateGuidance (Soft Cancellation)
// =========================================================================
echo "\n--- SECTION 14: Application Use Case — TerminateGuidance (Soft Cancellation) ---\n";

$ucTerminate = new TerminateGuidance($regRepo, $transaction);

// 1. Tham số không hợp lệ
assertTest(!$ucTerminate->execute(-1, $lecAId)->isSuccess(), "TerminateGuidance rejects invalid registrationId <= 0");
assertTest(!$ucTerminate->execute(999999, -1)->isSuccess(), "TerminateGuidance rejects invalid actorLecturerId <= 0");

// 2. Đơn đăng ký không tồn tại
assertTest(!$ucTerminate->execute(999999, $lecAId)->isSuccess(), "TerminateGuidance rejects non-existent registration");

// 3. Tạo một đơn đăng ký approved để test Terminate
$termReg = Registration::createPending($stuEligId, $topOpenId, $lecAId, 'blue');
$termReg->approve();
$termRegId = $regRepo->save($termReg);

// 4. Giảng viên B cố hủy sinh viên của Giảng viên A -> Bị chặn (IDOR Protection)
$resIdor = $ucTerminate->execute($termRegId, $lecBId, "Cố tình can thiệp");
assertTest(!$resIdor->isSuccess() && str_contains($resIdor->getError() ?? '', 'không có quyền'), "TerminateGuidance blocks unauthorized Lecturer B (IDOR protection)");

// 5. Cố hủy đơn chưa approved (tạo đơn pending)
$pendingTermReg = Registration::createPending($stuTempId, $topOpenId, $lecAId, 'blue');
$pendingTermRegId = $regRepo->save($pendingTermReg);
$resPending = $ucTerminate->execute($pendingTermRegId, $lecAId);
assertTest(!$resPending->isSuccess() && str_contains($resPending->getError() ?? '', 'đã phê duyệt'), "TerminateGuidance rejects non-approved registration");

// 6. Giảng viên A hủy hợp lệ -> Soft Cancellation thành công
$beforeTotalCount = (int)$db->fetchOne("SELECT COUNT(*) as c FROM registrations")['c'];
$resTermOk = $ucTerminate->execute($termRegId, $lecAId, "Sinh viên đổi hướng nghiên cứu");
assertTest($resTermOk->isSuccess(), "TerminateGuidance succeeds for legitimate supervisor");

$termDb = $db->fetchOne("SELECT status, rejection_reason FROM registrations WHERE id = ?", [$termRegId]);
assertTest($termDb['status'] === 'cancelled', "Registration in DB is transitioned to 'cancelled'");
assertTest($termDb['rejection_reason'] === 'Sinh viên đổi hướng nghiên cứu', "Cancellation reason correctly persisted");

$afterTotalCount = (int)$db->fetchOne("SELECT COUNT(*) as c FROM registrations")['c'];
assertTest($beforeTotalCount === $afterTotalCount, "Soft Cancellation preserves database row (No physical DELETE occurred)");

// =========================================================================
// SECTION 15: REGISTRATION MODULE PUBLIC FACADE — RegistrationBridge
// =========================================================================
echo "\n--- SECTION 15: Public Facade — RegistrationBridge Verification ---\n";

// 1. getTopicOccupiedSlots closes DEBT-M4-03
$occupiedSlots = RegistrationBridge::getTopicOccupiedSlots($topOpenId);
assertTest(is_int($occupiedSlots), "RegistrationBridge::getTopicOccupiedSlots returns integer count (closes DEBT-M4-03)");

// 2. getPendingCancellationRequestsWithDetails returns array of details
$pendingCancels = RegistrationBridge::getPendingCancellationRequestsWithDetails();
assertTest(is_array($pendingCancels), "RegistrationBridge::getPendingCancellationRequestsWithDetails returns array");

// 3. Facade termination delegation
$bridgeReg = Registration::createPending($stuTempId, $topOpenId, $lecAId, 'blue');
$bridgeReg->approve();
$bridgeRegId = $regRepo->save($bridgeReg);

$bridgeRes = RegistrationBridge::terminateGuidance($bridgeRegId, $lecAId, "Thôi hướng dẫn qua Facade");
assertTest($bridgeRes->isSuccess(), "RegistrationBridge::terminateGuidance delegates successfully to Use Case");
$bridgeDb = $db->fetchOne("SELECT status FROM registrations WHERE id = ?", [$bridgeRegId]);
assertTest($bridgeDb['status'] === 'cancelled', "Bridge execution correctly updated DB status to cancelled");

// =========================================================================
// SECTION 16: DOMAIN SERVICE — GaleShapleyMatcher (Pure Algorithmic Matching)
// =========================================================================
echo "\n--- SECTION 16: Domain Service — GaleShapleyMatcher ---\n";

$gsDomainMatcher = new GaleShapleyMatcher();
assertTest($gsDomainMatcher instanceof AllocationMatcherInterface, "GaleShapleyMatcher implements AllocationMatcherInterface");

// 1. Basic 1-to-1 matching
$sPrefs = [
    'S1' => ['L1', 'L2'],
    'S2' => ['L1', 'L2'],
];
$lPrefs = [
    'L1' => ['S2', 'S1'], // L1 prefers S2
    'L2' => ['S1', 'S2'],
];
$res1to1 = $gsDomainMatcher->match($sPrefs, $lPrefs);
assertTest($res1to1['S2'] === 'L1', "GaleShapleyMatcher assigns S2 to L1 (L1's top pick)");
assertTest($res1to1['S1'] === 'L2', "GaleShapleyMatcher assigns S1 to L2");

// 2. Many-to-One with Quotas
$sPrefsQuota = [
    'S1' => ['L1'],
    'S2' => ['L1'],
    'S3' => ['L1'],
];
$lPrefsQuota = [
    'L1' => ['S3', 'S1', 'S2'], // L1 prefers S3 > S1 > S2
];
$lQuotas = [
    'L1' => 2, // Quota 2
];
$resQuota = $gsDomainMatcher->match($sPrefsQuota, $lPrefsQuota, $lQuotas);
assertTest(count($resQuota) === 2, "GaleShapleyMatcher respects quota limit of 2");
assertTest(isset($resQuota['S3']) && $resQuota['S3'] === 'L1', "S3 accepted by L1");
assertTest(isset($resQuota['S1']) && $resQuota['S1'] === 'L1', "S1 accepted by L1");
assertTest(!isset($resQuota['S2']), "S2 rejected due to saturated quota");

// 3. Edge case: Zero quota
$resZeroQuota = $gsDomainMatcher->match(['S1' => ['L1']], ['L1' => ['S1']], ['L1' => 0]);
assertTest(empty($resZeroQuota), "GaleShapleyMatcher handles zero quota without error");

// =========================================================================
// SECTION 17: APPLICATION USE CASE — AllocateRegistrations & Facade Integration
// =========================================================================
echo "\n--- SECTION 17: Application Use Case — AllocateRegistrations ---\n";

$ucAllocate = new AllocateRegistrations($regRepo, $gsDomainMatcher, $transaction, $academicGateway);

// 1. Khi chưa có đơn pending -> trả về success với matched = 0
$resNoPending = $ucAllocate->execute();
assertTest($resNoPending->isSuccess(), "AllocateRegistrations returns success when executed on round");
assertTest(is_int($resNoPending->getData()['matched']), "AllocateRegistrations result contains integer matched count");

// 2. Tạo giảng viên và 2 sinh viên pending trên đề tài của Giảng viên GS
$db->execute("INSERT INTO users (username, password, full_name, role, max_students_quota) VALUES ('m5_lec_gs', 'secret', 'Giảng Viên GS Test', 'lecturer', 5)");
$lecGsId = (int)$db->getPdo()->lastInsertId();

// S1 (gpa 3.8), S2 (gpa 3.2)
$db->execute("INSERT INTO users (username, password, full_name, role, thesis_eligible, gpa, credits_accumulated, conduct_points) VALUES ('m5_gs_s1', 'secret', 'SV GS Cao', 'student', 1, 3.8, 130, 90)");
$gsS1Id = (int)$db->getPdo()->lastInsertId();

$db->execute("INSERT INTO users (username, password, full_name, role, thesis_eligible, gpa, credits_accumulated, conduct_points) VALUES ('m5_gs_s2', 'secret', 'SV GS Thap', 'student', 1, 3.2, 120, 90)");
$gsS2Id = (int)$db->getPdo()->lastInsertId();

// Tạo topic của GV GS với sức chứa 2
$topGs = new Topic(null, "M5 Đề tài Phân bổ GS", "Mô tả GS", $lecGsId, 2, null, null, new TopicStatus(TopicStatus::OPEN), new TopicApprovalStatus(TopicApprovalStatus::APPROVED), new TopicType(TopicType::THESIS));
$topGsId = $topicRepo->save($topGs);

// S1 đăng ký topGs (GV GS)
$regS1 = Registration::createPending($gsS1Id, $topGsId, $lecGsId, 'blue');
$regS1Id = $regRepo->save($regS1);

// S2 đăng ký topGs (GV GS)
$regS2 = Registration::createPending($gsS2Id, $topGsId, $lecGsId, 'blue');
$regS2Id = $regRepo->save($regS2);

// S1 cũng đăng ký topOpenId (nguyện vọng phụ với GV A)
$regS1Sub = Registration::createPending($gsS1Id, $topOpenId, $lecAId, 'blue');
$regS1SubId = $regRepo->save($regS1Sub);

// 3. Thực thi AllocateRegistrations
$resAlloc = $ucAllocate->execute();
assertTest($resAlloc->isSuccess(), "AllocateRegistrations executes successfully with pending registrations");
assertTest($resAlloc->getData()['matched'] >= 2, "AllocateRegistrations matched at least 2 candidates");

// 4. Kiểm tra trúng tuyển
$dbRegS1 = $db->fetchOne("SELECT status FROM registrations WHERE id = ?", [$regS1Id]);
assertTest($dbRegS1['status'] === 'approved', "S1 primary registration is approved by Gale-Shapley");

// 5. Kiểm tra triệt tiêu nguyện vọng phụ của S1 (INV-REG-07)
$dbRegS1Sub = $db->fetchOne("SELECT status, rejection_reason FROM registrations WHERE id = ?", [$regS1SubId]);
assertTest($dbRegS1Sub['status'] === 'rejected', "S1 secondary registration was auto-rejected by INV-REG-07");
assertTest(str_contains($dbRegS1Sub['rejection_reason'] ?? '', 'Gale-Shapley'), "Auto-rejection reason mentions Gale-Shapley");

// 6. Kiểm tra gọi qua RegistrationBridge::runAutoAllocation
$resBridgeAlloc = RegistrationBridge::runAutoAllocation();
assertTest($resBridgeAlloc->isSuccess(), "RegistrationBridge::runAutoAllocation delegates successfully to Use Case");

// 7. Kiểm tra gọi qua AllocationService legacy adapter
$legacyAllocService = new AllocationService();
$legacyAllocRes = $legacyAllocService->runMatchMaker();
assertTest($legacyAllocRes['success'] === true, "AllocationService legacy adapter returns success array format");
assertTest(is_int($legacyAllocRes['matched']), "AllocationService legacy adapter returns matched count");

// =========================================================================
// SECTION 18: ADMIN OVERRIDE & STUDENT BULK REJECTION (M5.5 Boundary Hardening)
// =========================================================================
echo "\n--- SECTION 18: Admin Override & Student Bulk Rejection ---\n";

// 1. Admin approve registration
$topAdminTest = new Topic(null, "M5 Đề tài Test Admin", "Mô tả Admin", $lecAId, 5, null, null, new TopicStatus(TopicStatus::OPEN), new TopicApprovalStatus(TopicApprovalStatus::APPROVED), new TopicType(TopicType::THESIS));
$topAdminTestId = $topicRepo->save($topAdminTest);

$regAdminTest = Registration::createPending($stuTempId, $topAdminTestId, $lecAId, 'blue');
$regAdminTestId = $regRepo->save($regAdminTest);

// Thử duyệt bằng ID không phải GVHD khi isAdmin = false -> Thất bại do IDOR
$resIdorBlock = RegistrationBridge::approveRegistration($regAdminTestId, 999999, false);
assertTest(!$resIdorBlock->isSuccess(), "Non-supervisor cannot approve registration when isAdmin = false");

// Duyệt với quyền Admin (isAdmin = true) -> Thành công
$adminActorId = 999999;
$resAdminApprove = RegistrationBridge::approveRegistration($regAdminTestId, $adminActorId, true);
assertTest($resAdminApprove->isSuccess(), "Admin can approve registration with isAdmin = true override: " . ($resAdminApprove->getError() ?? ''));
$dbAdminReg = $db->fetchOne("SELECT status FROM registrations WHERE id = ?", [$regAdminTestId]);
assertTest($dbAdminReg['status'] === 'approved', "Registration status updated to approved after admin approval");

// 2. Admin reject registration
$regAdminReject = Registration::createPending($stuTempId, $topAdminTestId, $lecAId, 'blue');
$regAdminRejectId = $regRepo->save($regAdminReject);

$resAdminReject = RegistrationBridge::rejectRegistration($regAdminRejectId, $adminActorId, "Admin hủy đơn", true);
assertTest($resAdminReject->isSuccess(), "Admin can reject registration with isAdmin = true override");
$dbAdminReject = $db->fetchOne("SELECT status, rejection_reason FROM registrations WHERE id = ?", [$regAdminRejectId]);
assertTest($dbAdminReject['status'] === 'rejected', "Registration status updated to rejected after admin rejection");

// 3. Bulk rejection for student (e.g. when admitted to B2B)
$regBulk1 = Registration::createPending($stuTempId, $topOpenId, $lecAId, 'blue');
$regBulk1Id = $regRepo->save($regBulk1);
$regBulk2 = Registration::createPending($stuTempId, $topOpenId, $lecAId, 'blue');
$regBulk2Id = $regRepo->save($regBulk2);

$rejectedCount = RegistrationBridge::rejectPendingForStudent($stuTempId, "Sinh viên trúng tuyển B2B");
assertTest($rejectedCount >= 2, "RegistrationBridge::rejectPendingForStudent rejects all pending registrations of student");
$dbBulk1 = $db->fetchOne("SELECT status FROM registrations WHERE id = ?", [$regBulk1Id]);
$dbBulk2 = $db->fetchOne("SELECT status FROM registrations WHERE id = ?", [$regBulk2Id]);
assertTest($dbBulk1['status'] === 'rejected' && $dbBulk2['status'] === 'rejected', "Both pending registrations transitioned to rejected status");

// =========================================================================
// TEARDOWN: Clean up test artifacts
// =========================================================================
$db->execute("DELETE FROM cancel_requests WHERE id = ?", [$cancelReqId]);
$db->execute("DELETE FROM registrations WHERE id IN (?, ?, ?, ?, ?, ?, ?, ?)", [
    $newRegId, $otherPendingId, $termRegId, $pendingTermRegId, $bridgeRegId,
    $regS1Id, $regS2Id, $regS1SubId
]);
$db->execute("DELETE FROM topics WHERE id = ?", [$topGsId]);
$db->execute("DELETE FROM users WHERE id IN (?, ?, ?)", [$gsS1Id, $gsS2Id, $lecGsId]);

// Clean up M5.2 test artifacts
$db->execute("DELETE FROM cancel_requests WHERE id IN (?, ?)", [$cancelReq1Id ?? 0, $cancelReq2Id ?? 0]);
$allTestStudentIds = array_merge([$stuEligId, $stuIneligId, $stuOtherId, $stuTempId, $stuRejectTestId], $thsStudentIds ?? []);
$db->execute("DELETE FROM registrations WHERE student_id IN (" . implode(',', array_map('intval', $allTestStudentIds)) . ")");
$db->execute("DELETE FROM topics WHERE id IN (?, ?, ?, ?, ?, ?, ?, ?)", [
    $topOpenId, $topClosedId, $topPendingTopicId, $topInternshipId, $topCapOneId, $topQuotaLecId, $topAdminTestId, $topThsId ?? 0
]);
$db->execute("DELETE FROM registration_rounds WHERE id = ?", [$roundId]);
if (!empty($openRoundIds)) {
    $db->execute("UPDATE registration_rounds SET status = 'open' WHERE id IN (" . implode(',', $openRoundIds) . ")");
}
$allTestUserIds = array_merge($allTestStudentIds, [$lecAId, $lecBId, $lecFullId, $lecThsId ?? 0]);
$db->execute("DELETE FROM users WHERE id IN (" . implode(',', array_map('intval', $allTestUserIds)) . ")");

// =========================================================================
// FINAL RESULTS
// =========================================================================
echo "\n=========================================================\n";
$totalTests = $passCount + $failCount;
echo "📊 REGISTRATION MODULE TEST RESULTS: {$passCount}/{$totalTests} Passed\n";
echo "=========================================================\n";

if ($failCount > 0) {
    echo "❌ TEST SUITE FAILED WITH {$failCount} FAILURE(S)!\n";
    exit(1);
}

echo "🎉 ALL TESTS PASSED SUCCESSFULLY!\n";
exit(0);
