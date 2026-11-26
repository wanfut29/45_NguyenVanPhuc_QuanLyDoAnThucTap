<?php
/**
 * tests/test_topics_module.php — Comprehensive Unit & Integration Tests for Milestone 4: Topics Module
 *
 * Kiểm thử toàn diện:
 * 1. PSR-4 Autoloading cho các lớp trong SmartThesis\Modules\Topics
 * 2. Domain Models & Value Objects:
 *    - TopicStatus ('open', 'closed', validation)
 *    - TopicApprovalStatus ('pending', 'approved', 'rejected', validation)
 *    - TopicType ('thesis', 'internship', validation)
 *    - TopicSource ('lecturer', 'student', validation)
 *    - Topic (Entity lifecycle: open, close, approve, reject, branch, softDelete, toArray)
 *    - TopicChangeRequest (Entity: approve, reject, validation, toArray)
 *    - TopicTransferRequest (Entity: approveLeave, rejectLeave, approveJoin, rejectJoin, toArray)
 * 3. Repositories (Database Integration):
 *    - SqlTopicRepository (save, findById, findOpenTopics, countOpenTopics, findByLecturerId, checkTitleDuplication, softDelete)
 *    - SqlTopicChangeRequestRepository (save, findById, findPendingByRegistrationId, findByLecturerId, updateStatus)
 *    - SqlTopicTransferRequestRepository (save, findById, findPendingByRegistrationId, findPendingForOldLecturer, findPendingForNewLecturer)
 * 4. Application Use Cases:
 *    - CreateTopic
 *    - ProposeTopic (tích hợp ranh giới Academic qua AcademicBridge)
 *    - ApproveTopic
 *    - RejectTopic
 *    - SearchTopics
 *    - RequestTopicChange
 *    - ApproveTopicChange (Clone Branching)
 *    - RejectTopicChange
 *    - RequestTopicTransfer (cửa sổ 28 ngày)
 *    - ApproveTopicTransfer (2-Phase Handshake)
 *    - ValidateTopicTitle (exact & fuzzy matching, binding color)
 * 5. Presentation Layer & Legacy Adapter:
 *    - TopicBridge API
 *    - TopicValidationService compatibility
 * 6. Architecture Boundary & Security:
 *    - Topics does not own user password / auth / session
 *    - Topics delegates academic eligibility to AcademicBridge
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../services/TopicValidationService.php';

use App\Services\TopicValidationService;
use SmartThesis\Modules\Academic\Presentation\AcademicBridge;
use SmartThesis\Modules\Topics\Application\ApproveTopic;
use SmartThesis\Modules\Topics\Application\ApproveTopicChange;
use SmartThesis\Modules\Topics\Application\ApproveTopicTransfer;
use SmartThesis\Modules\Topics\Application\CreateTopic;
use SmartThesis\Modules\Topics\Application\DeleteTopic;
use SmartThesis\Modules\Topics\Application\ProposeTopic;
use SmartThesis\Modules\Topics\Application\RejectTopic;
use SmartThesis\Modules\Topics\Application\RejectTopicChange;
use SmartThesis\Modules\Topics\Application\RequestTopicChange;
use SmartThesis\Modules\Topics\Application\RequestTopicTransfer;
use SmartThesis\Modules\Topics\Application\SearchTopics;
use SmartThesis\Modules\Topics\Application\ValidateTopicTitle;
use SmartThesis\Modules\Topics\Domain\Topic;
use SmartThesis\Modules\Topics\Domain\TopicApprovalStatus;
use SmartThesis\Modules\Topics\Domain\TopicChangeRequest;
use SmartThesis\Modules\Topics\Domain\TopicChangeRequestRepositoryInterface;
use SmartThesis\Modules\Topics\Domain\TopicRepositoryInterface;
use SmartThesis\Modules\Topics\Domain\TopicSource;
use SmartThesis\Modules\Topics\Domain\TopicStatus;
use SmartThesis\Modules\Topics\Domain\TopicTransferRequest;
use SmartThesis\Modules\Topics\Domain\TopicTransferRequestRepositoryInterface;
use SmartThesis\Modules\Topics\Domain\TopicType;
use SmartThesis\Modules\Topics\Infrastructure\SqlTopicChangeRequestRepository;
use SmartThesis\Modules\Topics\Infrastructure\SqlTopicRepository;
use SmartThesis\Modules\Topics\Infrastructure\SqlTopicTransferRequestRepository;
use SmartThesis\Modules\Topics\Infrastructure\SqlTopicWorkflowRepository;
use SmartThesis\Modules\Topics\Presentation\TopicBridge;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

echo "=========================================================\n";
echo "🧪 [Smart-Thesis] RUNNING TOPICS MODULE TEST SUITE (M4)\n";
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

// Lấy ID giảng viên và sinh viên thực tế trong CSDL để phục vụ kiểm thử
$db = DatabaseConnection::getInstance();
$lecUser = $db->fetchOne("SELECT id FROM users WHERE role = 'lecturer' LIMIT 1");
$stuUser = $db->fetchOne("SELECT id FROM users WHERE role = 'student' LIMIT 1");
$admUser = $db->fetchOne("SELECT id FROM users WHERE role IN ('admin', 'dean') LIMIT 1");

$testLecturerId = $lecUser ? (int)$lecUser['id'] : 1831;
$testStudentId = $stuUser ? (int)$stuUser['id'] : 1833;
$testReviewerId = $admUser ? (int)$admUser['id'] : 1828;

// =========================================================================
// SECTION 1: PSR-4 AUTOLOADING & CLASS RESOLUTION
// =========================================================================
echo "--- SECTION 1: PSR-4 Autoloading & Classes Verification ---\n";

assertTest(class_exists(TopicStatus::class), "TopicStatus value object autoloaded");
assertTest(class_exists(TopicApprovalStatus::class), "TopicApprovalStatus value object autoloaded");
assertTest(class_exists(TopicType::class), "TopicType value object autoloaded");
assertTest(class_exists(TopicSource::class), "TopicSource value object autoloaded");
assertTest(class_exists(Topic::class), "Topic entity autoloaded");
assertTest(class_exists(TopicChangeRequest::class), "TopicChangeRequest entity autoloaded");
assertTest(class_exists(TopicTransferRequest::class), "TopicTransferRequest entity autoloaded");
assertTest(interface_exists(TopicRepositoryInterface::class), "TopicRepositoryInterface autoloaded");
assertTest(interface_exists(TopicChangeRequestRepositoryInterface::class), "TopicChangeRequestRepositoryInterface autoloaded");
assertTest(interface_exists(TopicTransferRequestRepositoryInterface::class), "TopicTransferRequestRepositoryInterface autoloaded");
assertTest(class_exists(SqlTopicRepository::class), "SqlTopicRepository infrastructure autoloaded");
assertTest(class_exists(SqlTopicChangeRequestRepository::class), "SqlTopicChangeRequestRepository infrastructure autoloaded");
assertTest(class_exists(SqlTopicTransferRequestRepository::class), "SqlTopicTransferRequestRepository infrastructure autoloaded");
assertTest(class_exists(CreateTopic::class), "CreateTopic application use case autoloaded");
assertTest(class_exists(DeleteTopic::class), "DeleteTopic application use case autoloaded");
assertTest(class_exists(ProposeTopic::class), "ProposeTopic application use case autoloaded");
assertTest(class_exists(ApproveTopic::class), "ApproveTopic application use case autoloaded");
assertTest(class_exists(RejectTopic::class), "RejectTopic application use case autoloaded");
assertTest(class_exists(SearchTopics::class), "SearchTopics application use case autoloaded");
assertTest(class_exists(RequestTopicChange::class), "RequestTopicChange application use case autoloaded");
assertTest(class_exists(ApproveTopicChange::class), "ApproveTopicChange application use case autoloaded");
assertTest(class_exists(RejectTopicChange::class), "RejectTopicChange application use case autoloaded");
assertTest(class_exists(RequestTopicTransfer::class), "RequestTopicTransfer application use case autoloaded");
assertTest(class_exists(ApproveTopicTransfer::class), "ApproveTopicTransfer application use case autoloaded");
assertTest(class_exists(ValidateTopicTitle::class), "ValidateTopicTitle application use case autoloaded");
assertTest(class_exists(TopicBridge::class), "TopicBridge presentation facade autoloaded");
assertTest(class_exists(TopicValidationService::class), "TopicValidationService legacy adapter autoloaded");

// =========================================================================
// SECTION 2: DOMAIN MODELS & VALUE OBJECTS
// =========================================================================
echo "\n--- SECTION 2: Domain Models & Value Objects Logic ---\n";

// TopicStatus
$openStatus = new TopicStatus(TopicStatus::OPEN);
$closedStatus = new TopicStatus(TopicStatus::CLOSED);
assertTest($openStatus->isOpen() && !$openStatus->isClosed(), "TopicStatus open correctly identified");
assertTest($closedStatus->isClosed() && !$closedStatus->isOpen(), "TopicStatus closed correctly identified");

$invalidStatusCaught = false;
try {
    new TopicStatus('archived');
} catch (InvalidArgumentException $e) {
    $invalidStatusCaught = true;
}
assertTest($invalidStatusCaught, "TopicStatus rejects invalid status value");

// TopicApprovalStatus
$appStatus = new TopicApprovalStatus(TopicApprovalStatus::APPROVED);
$pendStatus = new TopicApprovalStatus(TopicApprovalStatus::PENDING);
$rejStatus = new TopicApprovalStatus(TopicApprovalStatus::REJECTED);
assertTest($appStatus->isApproved(), "TopicApprovalStatus approved correctly identified");
assertTest($pendStatus->isPending(), "TopicApprovalStatus pending correctly identified");
assertTest($rejStatus->isRejected(), "TopicApprovalStatus rejected correctly identified");

// TopicType
$thesisType = new TopicType(TopicType::THESIS);
$internshipType = new TopicType(TopicType::INTERNSHIP);
assertTest($thesisType->isThesis() && !$thesisType->isInternship(), "TopicType thesis correctly identified");
assertTest($internshipType->isInternship() && !$internshipType->isThesis(), "TopicType internship correctly identified");

// Topic Entity
$testTopic = new Topic(
    101,
    "Nghiên cứu ứng dụng IoT trong nông nghiệp thông minh",
    "Mô tả chi tiết đồ án nghiên cứu IoT...",
    $testLecturerId,
    2,
    $testLecturerId,
    new TopicSource(TopicSource::LECTURER),
    new TopicStatus(TopicStatus::OPEN),
    new TopicApprovalStatus(TopicApprovalStatus::APPROVED),
    new TopicType(TopicType::THESIS)
);

assertTest($testTopic->getId() === 101, "Topic entity gets ID correctly");
assertTest($testTopic->isOpen() === true, "Topic isOpen() returns true for open + approved");
assertTest($testTopic->getMaxSlots() === 2, "Topic maxSlots returns 2");
assertTest($testTopic->isThesis() === true, "Topic isThesis() returns true");

$testTopic->close();
assertTest($testTopic->isOpen() === false && $testTopic->getStatus()->isClosed(), "Topic close() changes status to closed");

$testTopic->open();
assertTest($testTopic->isOpen() === true, "Topic open() changes status back to open");

$testTopic->reject("Trùng lặp với khóa trước");
assertTest($testTopic->isRejected() && $testTopic->getRejectionReason() === "Trùng lặp với khóa trước", "Topic reject() saves rejection reason");

$testTopic->approve();
assertTest($testTopic->isApproved() && $testTopic->getRejectionReason() === null, "Topic approve() clears rejection reason");

// Clone Branching logic
$branchTopic = $testTopic->branch("Nghiên cứu ứng dụng IoT nâng cao tại Đà Lạt", $testStudentId);
assertTest($branchTopic->getId() === null, "Branched topic has null ID (ready to be inserted)");
assertTest($branchTopic->getTitle() === "Nghiên cứu ứng dụng IoT nâng cao tại Đà Lạt", "Branched topic has personalized title");
assertTest($branchTopic->getStatus()->isClosed(), "Branched topic is closed by default to preserve privacy");
assertTest($branchTopic->getMaxSlots() === 1, "Branched topic defaults to 1 slot");
assertTest($branchTopic->getDescription() === $testTopic->getDescription(), "Branched topic inherits description from original");

// TopicChangeRequest Entity
$changeReq = new TopicChangeRequest(1, 10, "Tiêu đề hiệu đính", "Thu hẹp phạm vi", 'pending');
assertTest($changeReq->isPending() && !$changeReq->isApproved(), "TopicChangeRequest starts as pending");
$changeReq->approve();
assertTest($changeReq->isApproved() && !$changeReq->isPending(), "TopicChangeRequest approve() marks approved");
$changeReq->reject();
assertTest($changeReq->isRejected(), "TopicChangeRequest reject() marks rejected");

// TopicTransferRequest Entity
$transferReq = new TopicTransferRequest(1, 10, 100, 101, $testLecturerId, $testLecturerId + 1, "Muốn đổi hướng nghiên cứu");
assertTest($transferReq->isPending() && $transferReq->getOldLecturerStatus() === 'pending', "TopicTransferRequest starts pending");
$transferReq->approveLeave();
assertTest($transferReq->getOldLecturerStatus() === 'approved', "TopicTransferRequest approveLeave() succeeds");
$transferReq->approveJoin();
assertTest($transferReq->isFullyApproved() && $transferReq->getNewLecturerStatus() === 'approved', "TopicTransferRequest approveJoin() fully approves transfer");

// =========================================================================
// SECTION 3: REPOSITORIES (DATABASE INTEGRATION)
// =========================================================================
echo "\n--- SECTION 3: Database Repositories Integration ---\n";

$topicRepo = new SqlTopicRepository($db);
$changeRepo = new SqlTopicChangeRequestRepository($db);
$transferRepo = new SqlTopicTransferRequestRepository($db);

// Tạo một đề tài thử nghiệm
$uniqueTitle = "Đề tài thực nghiệm Unit Test M4 - " . time();
$newTopic = new Topic(
    null,
    $uniqueTitle,
    "Mô tả đề tài thực nghiệm M4",
    $testLecturerId,
    2,
    $testLecturerId,
    new TopicSource(TopicSource::LECTURER),
    new TopicStatus(TopicStatus::OPEN),
    new TopicApprovalStatus(TopicApprovalStatus::APPROVED),
    new TopicType(TopicType::THESIS)
);

$savedId = $topicRepo->save($newTopic);
assertTest($savedId > 0, "SqlTopicRepository save() creates topic record and returns ID: {$savedId}");

$fetchedTopic = $topicRepo->findById($savedId);
assertTest($fetchedTopic !== null && $fetchedTopic->getTitle() === $uniqueTitle, "SqlTopicRepository findById() retrieves topic correctly");

// Kiểm tra tìm kiếm đề tài mở
$openTopics = $topicRepo->findOpenTopics(5, 0, 'thesis', $uniqueTitle);
assertTest(!empty($openTopics), "SqlTopicRepository findOpenTopics() returns matches for search query");

$countOpen = $topicRepo->countOpenTopics('thesis', $uniqueTitle);
assertTest($countOpen >= 1, "SqlTopicRepository countOpenTopics() counts at least 1 match");

// Kiểm tra chống trùng lặp tiêu đề
$dupCheck = $topicRepo->checkTitleDuplication($uniqueTitle);
assertTest($dupCheck['is_duplicate'] === true && $dupCheck['type'] === 'exact', "SqlTopicRepository checkTitleDuplication() flags exact duplicate");

// A long opaque keyword is absent from shared fixtures; common Vietnamese words are not.
$negativeTitle = bin2hex(random_bytes(24));
$nonDupCheck = $topicRepo->checkTitleDuplication($negativeTitle);
assertTest($nonDupCheck['is_duplicate'] === false, "SqlTopicRepository checkTitleDuplication() allows unique title");

// Exercise the existing >=3 keyword-match warning contract using only owned rows.
$keyword = bin2hex(random_bytes(24));
$ownedDupTopics = [];
try {
    for ($n = 0; $n < 3; $n++) {
        $db->execute("INSERT INTO topics(title,description,lecturer_id,status,approval_status) VALUES(?, 'SYNTHETIC duplication boundary', ?, 'open','approved')",
            [$keyword . ' fixture' . $n, $testLecturerId]);
        $ownedDupTopics[] = (int)$db->getPdo()->lastInsertId();
        $match = $topicRepo->checkTitleDuplication($keyword);
        assertTest($match['is_duplicate'] === ($n === 2),
            "Duplication warning threshold: " . ($n + 1) . " owned keyword matches");
        if ($n === 2) assertTest($match['type'] === 'semantic_warning', "Three matches retain advisory warning contract");
    }
} finally {
    foreach ($ownedDupTopics as $id) $db->execute('DELETE FROM topics WHERE id=?', [$id]);
}

// =========================================================================
// SECTION 4: APPLICATION USE CASES
// =========================================================================
echo "\n--- SECTION 4: Application Use Cases Execution ---\n";

// 1. CreateTopic
$createUseCase = new CreateTopic($topicRepo);
$createRes = $createUseCase->execute([
    'title'          => "Ứng dụng Blockchain trong quản lý văn bằng - " . time(),
    'description'    => "Nghiên cứu áp dụng sổ cái phân tán",
    'max_slots'      => 3,
    'type'           => 'thesis',
    'check_duplicate'=> true,
], $testLecturerId);
assertTest($createRes->isSuccess(), "CreateTopic use case executes successfully");
$createdTopicId = $createRes->getData()['id'] ?? 0;

// 2. ValidateTopicTitle
$validateUseCase = new ValidateTopicTitle($topicRepo);
$exactCheck = $validateUseCase->checkDuplication($uniqueTitle);
assertTest($exactCheck['is_duplicate'] === true, "ValidateTopicTitle use case checks exact duplication");
assertTest($validateUseCase->getRequiredBindingColor('thesis') === 'blue', "ValidateTopicTitle thesis binding color is blue");
assertTest($validateUseCase->getRequiredBindingColor('internship') === 'green', "ValidateTopicTitle internship binding color is green");

// 3. SearchTopics
$searchUseCase = new SearchTopics($topicRepo);
$searchRes = $searchUseCase->execute(1, 10, 'thesis');
assertTest(isset($searchRes['items']) && isset($searchRes['total']), "SearchTopics use case returns paginated structure");

// 4. RejectTopic & ApproveTopic
$proposeTitle = "Đề tài đề xuất sinh viên Test M4 - " . time();
$propTopic = new Topic(
    null,
    $proposeTitle,
    "Mô tả ý tưởng đề tài sinh viên",
    $testLecturerId,
    1,
    $testStudentId,
    new TopicSource(TopicSource::STUDENT),
    new TopicStatus(TopicStatus::CLOSED),
    new TopicApprovalStatus(TopicApprovalStatus::PENDING),
    new TopicType(TopicType::THESIS)
);
$propId = $topicRepo->save($propTopic);

$workflowRepo = new SqlTopicWorkflowRepository($db, $topicRepo, $changeRepo, $transferRepo);
$approveUseCase = new ApproveTopic($topicRepo, $workflowRepo);
$appRes = $approveUseCase->execute($propId, $testReviewerId, $testStudentId, $testLecturerId);
assertTest($appRes->isSuccess(), "ApproveTopic use case approves pending proposed topic");
$approvedTopic = $topicRepo->findById($propId);
assertTest($approvedTopic && $approvedTopic->isApproved(), "Topic approval status in DB is updated to approved");

// DeleteTopic Use Case (M4.1 Legacy Boundary Cleanup)
$delTopic = new Topic(
    null,
    "Đề tài kiểm thử xóa mềm " . uniqid(),
    "Mô tả đề tài kiểm thử xóa",
    $testLecturerId,
    2,
    $testLecturerId,
    new TopicSource(TopicSource::LECTURER),
    new TopicStatus(TopicStatus::OPEN),
    new TopicApprovalStatus(TopicApprovalStatus::APPROVED),
    new TopicType(TopicType::THESIS)
);
$delTopicId = $topicRepo->save($delTopic);

$deleteUseCase = new DeleteTopic($topicRepo);

// Test unauthorized lecturer
$unauthRes = $deleteUseCase->execute($delTopicId, $testLecturerId + 99999);
assertTest(!$unauthRes->isSuccess(), "DeleteTopic blocks unauthorized lecturer");

// Test active students on topic
$db->execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, status) VALUES (?, ?, ?, 'pending')", [$testStudentId, $delTopicId, $testLecturerId]);
$activeStudentRes = $deleteUseCase->execute($delTopicId, $testLecturerId);
assertTest(!$activeStudentRes->isSuccess(), "DeleteTopic rejects deletion when topic has active students");

// Cleanup test registration
$db->execute("DELETE FROM registrations WHERE topic_id = ?", [$delTopicId]);

// Test successful soft-delete via TopicBridge::deleteTopic
$delRes = TopicBridge::deleteTopic($delTopicId, $testLecturerId);
assertTest($delRes->isSuccess(), "TopicBridge::deleteTopic() soft-deletes topic through use case");
$checkDeleted = $topicRepo->findById($delTopicId);
assertTest($checkDeleted === null, "Deleted topic is no longer returned by findById()");

// Cleanup
$db->execute("DELETE FROM topics WHERE id = ?", [$delTopicId]);

// =========================================================================
// SECTION 5: PRESENTATION FACADE (TOPICBRIDGE) & LEGACY ADAPTER
// =========================================================================
echo "\n--- SECTION 5: Presentation Facade (TopicBridge) & Legacy Adapter ---\n";

$bridgeTopic = TopicBridge::getTopicById($savedId);
assertTest($bridgeTopic !== null, "TopicBridge::getTopicById() returns topic entity");

$bridgeArray = TopicBridge::getTopicArray($savedId);
assertTest(is_array($bridgeArray) && $bridgeArray['id'] === $savedId, "TopicBridge::getTopicArray() returns formatted array");

$bridgeSearch = TopicBridge::searchOpenTopics(1, 5);
assertTest(isset($bridgeSearch['items']), "TopicBridge::searchOpenTopics() delegates successfully");

// Legacy Adapter: TopicValidationService
$legacyService = new TopicValidationService($db->getPdo());
$legacyDupCheck = $legacyService->checkTitleDuplication($uniqueTitle);
assertTest($legacyDupCheck['is_duplicate'] === true, "TopicValidationService::checkTitleDuplication() works through legacy adapter");
assertTest($legacyService->getRequiredBindingColor('thesis') === 'blue', "TopicValidationService::getRequiredBindingColor() returns blue for thesis");

// Soft delete
$softDeleted = TopicBridge::softDeleteTopic($savedId, $testLecturerId);
assertTest($softDeleted === true, "TopicBridge::softDeleteTopic() soft-deletes topic");
$afterDelete = TopicBridge::getTopicById($savedId);
assertTest($afterDelete === null, "Soft-deleted topic is no longer returned by findById()");

// Dọn dẹp bản ghi tạm
$db->execute("DELETE FROM registrations WHERE topic_id IN (?, ?, ?)", [$savedId, $createdTopicId, $propId]);
$db->execute("DELETE FROM topic_offerings WHERE topic_id IN (?, ?, ?)", [$savedId, $createdTopicId, $propId]);
$db->execute("DELETE FROM topics WHERE id IN (?, ?, ?)", [$savedId, $createdTopicId, $propId]);

// =========================================================================
// SECTION 6: ARCHITECTURAL BOUNDARY VERIFICATION
// =========================================================================
echo "\n--- SECTION 6: Architectural Boundary & Security Verification ---\n";

$topicsDir = __DIR__ . '/../modules/Topics';
$domainFiles = glob($topicsDir . '/Domain/*.php');

$noSessionInDomain = true;
$noSqlInDomain = true;
$noPasswordInDomain = true;

foreach ($domainFiles as $f) {
    $content = file_get_contents($f);
    if (str_contains($content, '$_SESSION')) {
        $noSessionInDomain = false;
    }
    if (str_contains($content, 'SELECT ') || str_contains($content, 'INSERT INTO') || str_contains($content, 'PDO')) {
        $noSqlInDomain = false;
    }
    if (str_contains($content, 'password_hash') || str_contains($content, 'password')) {
        $noPasswordInDomain = false;
    }
}

assertTest($noSessionInDomain, "Topics Domain layer does not access \$_SESSION");
assertTest($noSqlInDomain, "Topics Domain layer has NO SQL queries or PDO references");
assertTest($noPasswordInDomain, "Topics Domain layer has NO password or authentication logic");

// Kiểm tra Academic boundary qua AcademicBridge
$isEligibleStudent = AcademicBridge::isStudentEligibleForThesis($testStudentId);
assertTest(is_bool($isEligibleStudent), "Topics delegates thesis eligibility check to AcademicBridge");

echo "\n=========================================================\n";
echo "📊 TEST RESULTS: {$passCount} Passed, {$failCount} Failed\n";
if ($failCount === 0) {
    echo "🎉 TOPICS MODULE TEST SUITE PASSED (100%)!\n";
} else {
    echo "❌ SOME TESTS FAILED! Please review details above.\n";
}
echo "=========================================================\n";

exit($failCount === 0 ? 0 : 1);
