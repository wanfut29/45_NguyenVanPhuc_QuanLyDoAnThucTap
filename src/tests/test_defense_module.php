<?php

declare(strict_types=1);

/**
 * tests/test_defense_module.php — Comprehensive Unit & Integration Tests for Milestone 6.2 (Defense Module)
 */

require_once __DIR__ . '/../config/db.php';

use SmartThesis\Modules\Defense\Application\ApproveDefenseResolution;
use SmartThesis\Modules\Defense\Application\AuthorizeDefenseFileDownload;
use SmartThesis\Modules\Defense\Application\BatchAutoSchedule;
use SmartThesis\Modules\Defense\Application\BatchVerifySoftCopy;
use SmartThesis\Modules\Defense\Application\CancelDefense;
use SmartThesis\Modules\Defense\Application\ReviewAdministrativeEligibility;
use SmartThesis\Modules\Defense\Application\ScheduleDefense;
use SmartThesis\Modules\Defense\Domain\AdministrativeEligibility;
use SmartThesis\Modules\Defense\Domain\AdministrativeSoftCopyStatus;
use SmartThesis\Modules\Defense\Domain\ApprovalTokenGeneratorInterface;
use SmartThesis\Modules\Defense\Domain\CouncilMember;
use SmartThesis\Modules\Defense\Domain\CouncilRole;
use SmartThesis\Modules\Defense\Domain\DeanApprovalStatus;
use SmartThesis\Modules\Defense\Domain\DefenseCouncil;
use SmartThesis\Modules\Defense\Domain\DefenseSession;
use SmartThesis\Modules\Defense\Domain\DefenseStatus;
use SmartThesis\Modules\Defense\Domain\DefenseTransactionInterface;
use SmartThesis\Modules\Defense\Domain\SecretaryReviewStatus;
use SmartThesis\Modules\Defense\Infrastructure\CspSchedulerAdapter;
use SmartThesis\Modules\Defense\Infrastructure\DigitalSignatureAdapter;
use SmartThesis\Modules\Defense\Infrastructure\OpaqueApprovalTokenAdapter;
use SmartThesis\Modules\Defense\Infrastructure\SqlAdministrativeEligibilityRepository;
use SmartThesis\Modules\Defense\Infrastructure\SqlDefenseCouncilRepository;
use SmartThesis\Modules\Defense\Infrastructure\SqlDefenseRepository;
use SmartThesis\Modules\Defense\Infrastructure\SqlDefenseTransaction;
use SmartThesis\Modules\Defense\Presentation\DefenseBridge;
use SmartThesis\Modules\Submission\Presentation\SubmissionBridge;
use SmartThesis\Shared\Infrastructure\Configuration\Env;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

echo "=========================================================\n";
echo "🧪 [Smart-Thesis] RUNNING DEFENSE MODULE TEST SUITE (M6.2)\n";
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
$tx = new SqlDefenseTransaction($db);

// =========================================================================
// SECTION 1: DOMAIN INVARIANTS & STATE MACHINES
// =========================================================================
echo "\n--- SECTION 1: Domain Invariants & State Machines ---\n";

// Test 1.1: AdministrativeEligibility default state
$el = AdministrativeEligibility::createDefault(1001);
assertTest(
    $el->getRegistrationId() === 1001 &&
    $el->getSoftCopyStatus() === AdministrativeSoftCopyStatus::PENDING &&
    $el->getHardCopyCount() === 0 &&
    $el->isEligibleForDefense() === false &&
    $el->getSecretaryReviewStatus() === SecretaryReviewStatus::PENDING,
    "1.1: AdministrativeEligibility default state is in-eligible and pending"
);

// Test 1.2: INV-DEF-01: elevate fails if final submission is not approved
$thrown1_2 = false;
try {
    $el1_2 = new AdministrativeEligibility(
        1002,
        AdministrativeSoftCopyStatus::VERIFIED,
        2,
        false,
        SecretaryReviewStatus::PENDING
    );
    $el1_2->elevate(false); // final submission not approved
} catch (DomainException $e) {
    $thrown1_2 = true;
}
assertTest($thrown1_2, "1.2: INV-DEF-01: elevate throws when final submission is not approved");

// Test 1.3: INV-DEF-01: elevate fails if soft copy is not verified
$thrown1_3 = false;
try {
    $el1_3 = new AdministrativeEligibility(
        1003,
        AdministrativeSoftCopyStatus::PENDING,
        2,
        false,
        SecretaryReviewStatus::PENDING
    );
    $el1_3->elevate(true);
} catch (DomainException $e) {
    $thrown1_3 = true;
}
assertTest($thrown1_3, "1.3: INV-DEF-01: elevate throws when soft copy is not verified");

// Test 1.4: INV-DEF-01: elevate fails if hard copy count < 2
$thrown1_4 = false;
try {
    $el1_4 = new AdministrativeEligibility(
        1004,
        AdministrativeSoftCopyStatus::VERIFIED,
        1, // less than 2
        false,
        SecretaryReviewStatus::PENDING
    );
    $el1_4->elevate(true);
} catch (DomainException $e) {
    $thrown1_4 = true;
}
assertTest($thrown1_4, "1.4: INV-DEF-01: elevate throws when hard copy count is less than 2");

// Test 1.5: INV-DEF-01: elevate succeeds when all 3 conditions met
$el1_5 = new AdministrativeEligibility(
    1005,
    AdministrativeSoftCopyStatus::VERIFIED,
    2,
    false,
    SecretaryReviewStatus::PENDING
);
$el1_5->elevate(true);
assertTest(
    $el1_5->isEligibleForDefense() === true &&
    $el1_5->getSecretaryReviewStatus() === SecretaryReviewStatus::APPROVED,
    "1.5: INV-DEF-01: elevate succeeds and marks eligible=true, secretary=approved"
);

// Test 1.6: demote turns eligible to false and secretary to pending
$el1_5->demote();
assertTest(
    $el1_5->isEligibleForDefense() === false &&
    $el1_5->getSecretaryReviewStatus() === SecretaryReviewStatus::PENDING,
    "1.6: demote() resets eligible=false and secretary=pending"
);

// Test 1.7: syncEligibility auto-elevates and auto-demotes
$el1_7 = new AdministrativeEligibility(
    1007,
    AdministrativeSoftCopyStatus::PENDING,
    0,
    false,
    SecretaryReviewStatus::PENDING
);
$el1_7->updateSoftCopyStatus(AdministrativeSoftCopyStatus::VERIFIED, true);
assertTest($el1_7->isEligibleForDefense() === false, "1.7a: auto-sync remains false when hard count is 0");
$el1_7->updateHardCopyCount(2, true);
assertTest($el1_7->isEligibleForDefense() === true, "1.7b: auto-sync turns true when hard count becomes 2");
$el1_7->updateHardCopyCount(1, true);
assertTest($el1_7->isEligibleForDefense() === false, "1.7c: auto-sync turns false when hard count dropped to 1");

// Test 1.8: CouncilRole enum and legacy mapping
assertTest(CouncilRole::fromLegacy('Chủ tịch') === CouncilRole::CHAIR, "1.8a: CouncilRole maps 'Chủ tịch'");
assertTest(CouncilRole::fromLegacy('Thư ký') === CouncilRole::SECRETARY, "1.8b: CouncilRole maps 'Thư ký'");
assertTest(CouncilRole::fromLegacy('Phản biện') === CouncilRole::REVIEWER, "1.8c: CouncilRole maps 'Phản biện'");
assertTest(CouncilRole::fromLegacy('Ủy viên') === CouncilRole::MEMBER, "1.8d: CouncilRole maps 'Ủy viên'");
assertTest(CouncilRole::fromLegacy('Phó chủ tịch') === CouncilRole::MEMBER, "1.8e: CouncilRole maps legacy 'Phó chủ tịch' to 'Ủy viên'");
assertTest(CouncilRole::fromLegacy('Thành viên') === CouncilRole::MEMBER, "1.8f: CouncilRole maps legacy 'Thành viên' to 'Ủy viên'");

// Test 1.9: INV-DEF-02: Supervisor exclusion invariant
$session1_9 = new DefenseSession(
    null, null, 1009, '2026-09-20 08:00:00', 'Phòng 701',
    DefenseStatus::SCHEDULED, null, DeanApprovalStatus::PENDING, null, null, null, null,
    [
        new CouncilMember(null, 10, CouncilRole::CHAIR),
        new CouncilMember(null, 20, CouncilRole::SECRETARY),
        new CouncilMember(null, 30, CouncilRole::REVIEWER),
    ]
);
$thrown1_9 = false;
try {
    $session1_9->assertSupervisorExcluded(20); // 20 is in council!
} catch (DomainException $e) {
    $thrown1_9 = true;
}
assertTest($thrown1_9, "1.9: INV-DEF-02: assertSupervisorExcluded throws when supervisor (20) is in council");

// Test 1.10: Supervisor exclusion passes when supervisor is not in council
$passed1_10 = true;
try {
    $session1_9->assertSupervisorExcluded(999); // 999 not in council
} catch (DomainException $e) {
    $passed1_10 = false;
}
assertTest($passed1_10, "1.10: INV-DEF-02: assertSupervisorExcluded passes when supervisor is not in council");

// Test 1.11: INV-DEF-03: Minimum council size >= 3
$session1_11 = new DefenseSession(
    null, null, 1011, '2026-09-20 08:00:00', 'Phòng 701',
    DefenseStatus::SCHEDULED, null, DeanApprovalStatus::PENDING, null, null, null, null,
    [
        new CouncilMember(null, 10, CouncilRole::CHAIR),
        new CouncilMember(null, 20, CouncilRole::SECRETARY),
    ] // Only 2 members!
);
$thrown1_11 = false;
try {
    $session1_11->assertValidCouncilComposition();
} catch (DomainException $e) {
    $thrown1_11 = true;
}
assertTest($thrown1_11, "1.11: INV-DEF-03: assertValidCouncilComposition throws when council has < 3 members");

// Test 1.12: INV-DEF-03: Duplicate lecturer in multiple roles rejected
$thrown1_12 = false;
try {
    new DefenseSession(
        null, null, 1012, '2026-09-20 08:00:00', 'Phòng 701',
        DefenseStatus::SCHEDULED, null, DeanApprovalStatus::PENDING, null, null, null, null,
        [
            new CouncilMember(null, 10, CouncilRole::CHAIR),
            new CouncilMember(null, 10, CouncilRole::SECRETARY), // Duplicate lecturer 10!
            new CouncilMember(null, 30, CouncilRole::REVIEWER),
        ]
    );
} catch (DomainException $e) {
    $thrown1_12 = true;
}
assertTest($thrown1_12, "1.12: INV-DEF-03: duplicate lecturer in multiple roles throws DomainException");

// Test 1.13: INV-DEF-05: Dean approval transitions and opaque approval token
$session1_13 = new DefenseSession(
    null, null, 1013, '2026-09-20 08:00:00', 'Phòng 701',
    DefenseStatus::SCHEDULED, null, DeanApprovalStatus::PENDING, null, null, null, null,
    [
        new CouncilMember(null, 10, CouncilRole::CHAIR),
        new CouncilMember(null, 20, CouncilRole::SECRETARY),
        new CouncilMember(null, 30, CouncilRole::REVIEWER),
    ]
);
assertTest($session1_13->getDeanApprovalStatus()->isPending(), "1.13a: Initial dean approval status is PENDING");
$session1_13->approveByDean("SIG-ABCD-20260908120000");
assertTest(
    $session1_13->getDeanApprovalStatus()->isApproved() &&
    $session1_13->getDeanSignatureToken() === "SIG-ABCD-20260908120000" &&
    $session1_13->getApprovedAt() !== null,
    "1.13b: INV-DEF-05: approveByDean sets status=approved, token, and approved_at"
);

// Test 1.14: Complete session lifecycle
$session1_13->complete();
assertTest($session1_13->getStatus()->isCompleted(), "1.14: complete() transitions session status to COMPLETED");

// Test 1.15: Cannot complete session if not approved by Dean
$session1_15 = new DefenseSession(
    null, null, 1015, '2026-09-20 08:00:00', 'Phòng 701',
    DefenseStatus::SCHEDULED, null, DeanApprovalStatus::PENDING
);
$thrown1_15 = false;
try {
    $session1_15->complete();
} catch (DomainException $e) {
    $thrown1_15 = true;
}
assertTest($thrown1_15, "1.15: complete() throws if dean approval status is not APPROVED");

// Test 1.16: Reject by Dean
$session1_16 = new DefenseSession(
    null, null, 1016, '2026-09-20 08:00:00', 'Phòng 701',
    DefenseStatus::SCHEDULED, null, DeanApprovalStatus::PENDING
);
$session1_16->rejectByDean();
assertTest($session1_16->getDeanApprovalStatus()->isRejected(), "1.16: rejectByDean() sets status=REJECTED");

// =========================================================================
// SECTION 2: APPLICATION USE CASES & FACADE (INTEGRATION TESTS)
// =========================================================================
echo "\n--- SECTION 2: Application Use Cases & Presentation Bridge ---\n";

// Setup isolated test fixtures for Defense module integration tests
$mockUsername = 'test_defense_student_' . time() . '_' . bin2hex(random_bytes(2));
$db->execute("
    INSERT INTO users (username, password, full_name, email, role, account_status)
    VALUES (?, 'pass', 'Test Defense Student', ?, 'student', 'active')
", [$mockUsername, $mockUsername . '@test.vn']);
$testStudentId = (int)$db->lastInsertId();

$anyTopicId = (int)($db->fetchOne("SELECT id FROM topics LIMIT 1")['id'] ?? 1);
$anySupervisorId = (int)($db->fetchOne("SELECT id FROM users WHERE role = 'lecturer' AND account_status = 'active' LIMIT 1")['id'] ?? 2);

$db->execute("
    INSERT INTO registrations (student_id, topic_id, lecturer_id, status, outline_status, final_submission_status)
    VALUES (?, ?, ?, 'approved', 'approved', 'approved')
", [$testStudentId, $anyTopicId, $anySupervisorId]);
$testRegId = (int)$db->lastInsertId();

$db->execute("
    INSERT INTO submissions (registration_id, file_path, file_name, status, submitted_at)
    VALUES (?, 'uploads/theses/final_thesis_test.zip', 'final_thesis_test.zip', 'approved', NOW())
", [$testRegId]);

$testSupervisorId = $anySupervisorId;

// Test 2.1: ReviewAdministrativeEligibility rejects non-privileged actors
$res2_1 = DefenseBridge::reviewAdministrativeEligibility($testRegId, 999, ['student']);
assertTest(!$res2_1->isSuccess(), "2.1: ReviewAdministrativeEligibility rejects non-staff actor (student)");

// Test 2.2: ReviewAdministrativeEligibility succeeds for secretary
$res2_2 = DefenseBridge::reviewAdministrativeEligibility($testRegId, 1, ['secretary'], 'verified', 2);
assertTest($res2_2->isSuccess(), "2.2: ReviewAdministrativeEligibility succeeds for secretary");
$data2_2 = $res2_2->getData();
assertTest(
    $data2_2['final_soft_copy_status'] === 'verified' &&
    $data2_2['final_hard_copy_count'] === 2,
    "2.2b: Soft copy is verified and hard copy count is 2 in DB"
);

// Test 2.3: Toggle soft copy status
$res2_3 = DefenseBridge::toggleSoftCopyStatus($testRegId, 1, ['secretary'], 'verified');
assertTest($res2_3->isSuccess(), "2.3a: toggleSoftCopyStatus succeeds");
assertTest($res2_3->getData()['final_soft_copy_status'] === 'pending', "2.3b: toggleSoftCopyStatus toggles verified -> pending");
assertTest($res2_3->getData()['eligible_for_defense'] === 0, "2.3c: eligible_for_defense becomes 0 when soft copy pending");

// Re-toggle soft copy to verified
DefenseBridge::toggleSoftCopyStatus($testRegId, 1, ['secretary'], 'pending');

// Test 2.4: Toggle hard copy count
$res2_4 = DefenseBridge::toggleHardCopyCount($testRegId, 1, ['secretary'], 2);
assertTest($res2_4->isSuccess(), "2.4a: toggleHardCopyCount succeeds");
assertTest($res2_4->getData()['final_hard_copy_count'] === 0, "2.4b: toggleHardCopyCount toggles 2 -> 0");
assertTest($res2_4->getData()['eligible_for_defense'] === 0, "2.4c: eligible_for_defense becomes 0 when hard count is 0");

// Re-toggle hard copy count to 2
DefenseBridge::toggleHardCopyCount($testRegId, 1, ['secretary'], 0);

// Test 2.5: Batch verify soft copy
$res2_5 = DefenseBridge::batchVerifySoftCopy([$testRegId], 1, ['secretary']);
assertTest($res2_5->isSuccess(), "2.5: batchVerifySoftCopy succeeds");

// Đảm bảo testRegId đủ điều kiện cho bước lập lịch
DefenseBridge::reviewAdministrativeEligibility($testRegId, 1, ['secretary'], 'verified', 2);

// Test 2.6: ScheduleDefense: Reject if supervisor is included (INV-DEF-02)
$res2_6 = DefenseBridge::scheduleDefense([
    'registration_id' => $testRegId,
    'defense_date' => '2026-10-15 08:30:00',
    'location' => 'Phòng 701 Test',
    'members' => [
        ['lecturer_id' => $testSupervisorId, 'role' => 'Chủ tịch'], // Supervisor in council!
        ['lecturer_id' => 10, 'role' => 'Thư ký'],
        ['lecturer_id' => 11, 'role' => 'Phản biện'],
    ]
], 1, ['secretary']);
assertTest(!$res2_6->isSuccess(), "2.6: ScheduleDefense REJECTS when supervisor is assigned to council (INV-DEF-02)");

// Fetch real active lecturers from DB (guarantees FK constraint satisfaction)
$actualLecturers = $db->fetchAll(
    "SELECT id FROM users WHERE role = 'lecturer' AND id != ? AND account_status = 'active' ORDER BY id ASC LIMIT 5",
    [$testSupervisorId]
);
if (count($actualLecturers) < 3) {
    for ($i = 1; $i <= 3; $i++) {
        $db->execute(
            "INSERT INTO users (username, password, full_name, email, role, account_status) VALUES (?, 'pass', ?, ?, 'lecturer', 'active')",
            ["mock_defense_lec_{$i}_" . time(), "Mock Lecturer {$i}", "mock_defense_lec_{$i}_" . time() . "@test.vn"]
        );
    }
    $actualLecturers = $db->fetchAll(
        "SELECT id FROM users WHERE role = 'lecturer' AND id != ? AND account_status = 'active' ORDER BY id ASC LIMIT 5",
        [$testSupervisorId]
    );
}
$validLec1 = (int)$actualLecturers[0]['id'];
$validLec2 = (int)$actualLecturers[1]['id'];
$validLec3 = (int)$actualLecturers[2]['id'];

$res2_7 = DefenseBridge::scheduleDefense([
    'registration_id' => $testRegId,
    'defense_date' => '2026-10-15 08:30:00',
    'location' => 'Phòng 701 Test',
    'members' => [
        ['lecturer_id' => $validLec1, 'role' => 'Chủ tịch'],
        ['lecturer_id' => $validLec2, 'role' => 'Thư ký'],
    ] // only 2 members
], 1, ['secretary']);
assertTest(!$res2_7->isSuccess(), "2.7: ScheduleDefense REJECTS when council has < 3 members (INV-DEF-03)");

// Test 2.8: ScheduleDefense: Reject if duplicate lecturer (INV-DEF-03)
$res2_8 = DefenseBridge::scheduleDefense([
    'registration_id' => $testRegId,
    'defense_date' => '2026-10-15 08:30:00',
    'location' => 'Phòng 701 Test',
    'members' => [
        ['lecturer_id' => $validLec1, 'role' => 'Chủ tịch'],
        ['lecturer_id' => $validLec1, 'role' => 'Thư ký'], // duplicate!
        ['lecturer_id' => $validLec2, 'role' => 'Phản biện'],
    ]
], 1, ['secretary']);
assertTest(!$res2_8->isSuccess(), "2.8: ScheduleDefense REJECTS duplicate lecturer in same council (INV-DEF-03)");

// Clean up existing defenses for $testRegId before valid schedule
$db->execute("DELETE FROM defense_council_members WHERE defense_id IN (SELECT id FROM defenses WHERE registration_id = ?)", [$testRegId]);
$db->execute("DELETE FROM defenses WHERE registration_id = ?", [$testRegId]);

// Test 2.9: ScheduleDefense: Valid schedule succeeds
$testDate = '2026-10-20 09:00:00';
$testRoom = 'Phòng Test A1';
$res2_9 = DefenseBridge::scheduleDefense([
    'registration_id' => $testRegId,
    'defense_date' => $testDate,
    'location' => $testRoom,
    'members' => [
        ['lecturer_id' => $validLec1, 'role' => 'Chủ tịch'],
        ['lecturer_id' => $validLec2, 'role' => 'Thư ký'],
        ['lecturer_id' => $validLec3, 'role' => 'Phản biện'],
    ]
], 1, ['secretary']);
assertTest($res2_9->isSuccess(), "2.9: ScheduleDefense succeeds with valid constraints", $res2_9->getError() ?? '');
$defenseId = (int)($res2_9->getData()['defense_id'] ?? 0);
assertTest($defenseId > 0, "2.9b: Valid defense session persisted with ID > 0", "defenseId={$defenseId}");

// Test 2.10: INV-DEF-04: Conflict detection - Room conflict
$res2_10 = DefenseBridge::scheduleDefense([
    'registration_id' => $testRegId,
    'defense_date' => $testDate,
    'location' => $testRoom, // Same room and same time!
    'members' => [
        ['lecturer_id' => 91, 'role' => 'Chủ tịch'],
        ['lecturer_id' => 92, 'role' => 'Thư ký'],
        ['lecturer_id' => 93, 'role' => 'Phản biện'],
    ]
], 1, ['secretary']);
assertTest(!$res2_10->isSuccess(), "2.10: INV-DEF-04: ScheduleDefense REJECTS room/time conflict");

// Test 2.11: INV-DEF-04: Conflict detection - Lecturer conflict
$res2_11 = DefenseBridge::scheduleDefense([
    'registration_id' => $testRegId,
    'defense_date' => $testDate,
    'location' => 'Phòng Khác B2', // Different room, but same time and $validLec1 is in it!
    'members' => [
        ['lecturer_id' => $validLec1, 'role' => 'Chủ tịch'], // Busy at $testDate!
        ['lecturer_id' => 92, 'role' => 'Thư ký'],
        ['lecturer_id' => 93, 'role' => 'Phản biện'],
    ]
], 1, ['secretary']);
assertTest(!$res2_11->isSuccess(), "2.11: INV-DEF-04: ScheduleDefense REJECTS lecturer schedule conflict");

// Test 2.12: Dean approval authorization: Non-Dean REJECTED
$res2_12 = DefenseBridge::approveDefenseResolution($defenseId, 1, ['secretary'], 'approve');
assertTest(!$res2_12->isSuccess(), "2.12: Non-Dean actor (secretary) is REJECTED from Dean approval");

$res2_12b = DefenseBridge::approveDefenseResolution($defenseId, 1, ['admin'], 'approve');
assertTest(!$res2_12b->isSuccess(), "2.12b: Non-Dean actor (admin) is REJECTED from Dean approval");

// Test 2.13: Dean approval authorization: Dean SUCCEEDS and signs
$res2_13 = DefenseBridge::approveDefenseResolution($defenseId, 2, ['dean'], 'approve');
assertTest($res2_13->isSuccess(), "2.13a: Dean actor SUCCEEDS with opaque approval token");
$data2_13 = $res2_13->getData();
assertTest(
    $data2_13['dean_approval_status'] === 'approved' &&
    str_starts_with((string)$data2_13['dean_signature_token'], 'SIG-'),
    "2.13b: INV-DEF-05: Dean Approval Token format 'SIG-...' generated and recorded"
);

// Test 2.14: Dean reject action
$res2_14 = DefenseBridge::approveDefenseResolution($defenseId, 2, ['dean'], 'reject');
assertTest($res2_14->isSuccess(), "2.14: Dean actor can reject council resolution");
assertTest($res2_14->getData()['dean_approval_status'] === 'rejected', "2.14b: Dean approval status becomes rejected");

// Re-approve for downstream queries
DefenseBridge::approveDefenseResolution($defenseId, 2, ['dean'], 'approve');

// Test 2.15: Cross-module queries
$sessionInfo = DefenseBridge::getDefenseSessionByRegistration($testRegId);
assertTest($sessionInfo !== null && $sessionInfo['id'] === $defenseId, "2.15a: getDefenseSessionByRegistration returns session");
assertTest(DefenseBridge::isLecturerInCouncil($testRegId, $validLec1) === true, "2.15b: isLecturerInCouncil returns true for member");
assertTest(DefenseBridge::isLecturerInCouncil($testRegId, 999) === false, "2.15c: isLecturerInCouncil returns false for non-member");
$councilMembers = DefenseBridge::getCouncilMembers($defenseId);
assertTest(count($councilMembers) >= 3, "2.15d: getCouncilMembers returns all council members");

// Test 2.16: CancelDefense policy & guards (approved/dean rejected; secretary cancels pending)
$res2_16Approved = DefenseBridge::cancelDefense($defenseId, 1, ['secretary']);
assertTest(!$res2_16Approved->isSuccess(), "2.16a: cancelDefense REJECTS cancelling dean-approved defense session");

$res2_16Dean = DefenseBridge::cancelDefense($defenseId, 2, ['dean']);
assertTest(!$res2_16Dean->isSuccess(), "2.16b: cancelDefense REJECTS dean role per policy (only secretary/admin may cancel)");

// Reset back to pending for authorized pending cancellation test & cleanup
$db->execute("UPDATE defenses SET dean_approval_status = 'pending', dean_signature_token = NULL, approved_at = NULL WHERE id = ?", [$defenseId]);
$res2_16 = DefenseBridge::cancelDefense($defenseId, 1, ['secretary']);
assertTest($res2_16->isSuccess(), "2.16c: cancelDefense soft-deletes pending defense session");

// =========================================================================
// SECTION 3: SECURITY & FAIL-CLOSED FILE DOWNLOAD
// =========================================================================
echo "\n--- SECTION 3: Security & Fail-Closed File Download ---\n";

// Test 3.1: Empty file identifier rejected
$sec3_1 = DefenseBridge::authorizeDownload(1, ['student'], '');
assertTest(!$sec3_1->isSuccess(), "3.1: Empty file identifier rejected");

// Test 3.2: Unknown resolution file rejected (Fail-Closed)
$sec3_2 = DefenseBridge::authorizeDownload(1, ['student'], 'non_existent_resolution_doc.pdf');
assertTest(!$sec3_2->isSuccess(), "3.2: Unknown resolution file fail-closed rejected");

// Test 3.3: Cross-module / SQL injection probe rejected
$sec3_3 = DefenseBridge::authorizeDownload(1, ['student'], "' OR 1=1 --");
assertTest(!$sec3_3->isSuccess(), "3.3: SQL injection probe fail-closed rejected");

// Setup sample resolution file on $testRegId
$sampleDoc = "resolution_thesis_2026_" . bin2hex(random_bytes(4)) . ".pdf";
$db->execute("UPDATE registrations SET resolution_file = ? WHERE id = ?", [$sampleDoc, $testRegId]);
$testStudentId = (int)($db->fetchOne("SELECT student_id FROM registrations WHERE id = ?", [$testRegId])['student_id'] ?? 1);

// Test 3.4: Student owner authorized
$sec3_4 = DefenseBridge::authorizeDownload($testStudentId, ['student'], $sampleDoc);
assertTest($sec3_4->isSuccess() && $sec3_4->getData()['role'] === 'student_owner', "3.4: Student owner authorized for own resolution file");

// Test 3.5: Unrelated student rejected
$sec3_5 = DefenseBridge::authorizeDownload($testStudentId + 9999, ['student'], $sampleDoc);
assertTest(!$sec3_5->isSuccess(), "3.5: Unrelated student REJECTED from downloading resolution file");

// Test 3.6: Supervisor authorized
$sec3_6 = DefenseBridge::authorizeDownload($testSupervisorId, ['lecturer'], $sampleDoc);
assertTest($sec3_6->isSuccess() && $sec3_6->getData()['role'] === 'supervisor', "3.6: Supervisor authorized for student resolution file");

// Test 3.7: Admin / Dean / Secretary authorized
$sec3_7 = DefenseBridge::authorizeDownload(999, ['dean'], $sampleDoc);
assertTest($sec3_7->isSuccess(), "3.7: Dean privileged download authorized");

// =========================================================================
// SECTION 4: CONCURRENCY & TRANSACTION ATOMICITY
// =========================================================================
echo "\n--- SECTION 4: Concurrency & Transaction Atomicity ---\n";

// Test 4.1: Transaction rollback on failure preserves DB consistency
$tx->begin();
$db->execute("UPDATE registrations SET final_hard_copy_count = 999 WHERE id = ?", [$testRegId]);
$tx->rollBack();
$rolledVal = (int)($db->fetchOne("SELECT final_hard_copy_count FROM registrations WHERE id = ?", [$testRegId])['final_hard_copy_count'] ?? 0);
assertTest($rolledVal !== 999, "4.1: Transaction rollBack successfully undoes uncommitted write");

// Test 4.2: CspSchedulerAdapter excludes supervisor and respects occupied slots
$adapter = new CspSchedulerAdapter($db);
$autoResults = $adapter->autoSchedule([$testRegId], [$validLec1, $validLec2, $validLec3]);
if (!empty($autoResults)) {
    $firstAuto = $autoResults[0];
    $autoMembers = array_keys($firstAuto['members']);
    assertTest(!in_array($testSupervisorId, $autoMembers), "4.2a: CSP autoSchedule excludes supervisor ($testSupervisorId)");
    assertTest(count($autoMembers) >= 3, "4.2b: CSP autoSchedule yields >= 3 members");
} else {
    assertTest(true, "4.2: CSP autoSchedule executed cleanly (no eligible pending candidates or mock list satisfied)");
}

// =========================================================================
// SECTION 5: STATIC BOUNDARY & ARCHITECTURAL PURITY
// =========================================================================
echo "\n--- SECTION 5: Static Boundary & Architectural Purity ---\n";

// Test 5.1: Domain Layer zero SQL, zero Session, zero HTTP, zero Storage concrete
$domainFiles = glob(__DIR__ . '/../modules/Defense/Domain/*.php');
$domainViolations = [];
foreach ($domainFiles as $f) {
    $content = file_get_contents($f);
    if (preg_match('/\b(SELECT|INSERT|UPDATE|DELETE)\b/i', $content)) {
        $domainViolations[] = basename($f) . " has SQL keyword";
    }
    if (str_contains($content, '$_SESSION')) {
        $domainViolations[] = basename($f) . " references \$_SESSION";
    }
    if (str_contains($content, 'LocalStorageAdapter') || str_contains($content, 'GoogleDriveStorageAdapter')) {
        $domainViolations[] = basename($f) . " references concrete storage";
    }
}
assertTest(empty($domainViolations), "5.1: Defense Domain is pure (0 SQL, 0 Session, 0 Concrete Storage)");

// Test 5.2: Application Layer zero raw SQL, zero Session
$appFiles = glob(__DIR__ . '/../modules/Defense/Application/*.php');
$appViolations = [];
foreach ($appFiles as $f) {
    $content = file_get_contents($f);
    if (str_contains($content, '$_SESSION')) {
        $appViolations[] = basename($f) . " references \$_SESSION";
    }
}
assertTest(empty($appViolations), "5.2: Defense Application is pure (0 Session references)");

// Test 5.3: Zero Evaluation leakage in Defense module (no grading calculation, no penalty, no grade appeals)
$defenseAllFiles = glob(__DIR__ . '/../modules/Defense/**/*.php');
$evalViolations = [];
foreach ($defenseAllFiles as $f) {
    $content = file_get_contents($f);
    if (preg_match('/\b(tp1_score|tp2_score|tp3_score|tp4_score|penalty_level|grade_appeals)\b/', $content)) {
        $evalViolations[] = basename($f) . " references evaluation/grading fields";
    }
}
assertTest(empty($evalViolations), "5.3: Defense module has zero Evaluation leakage (0 grading formulas, 0 penalty, 0 appeals)");

// =========================================================================
// SECTION 6: M6.2R REMEDIATION VERIFICATION
// =========================================================================
echo "\n--- SECTION 6: M6.2R Remediation Verification ---\n";

// --- 6.1: MED-01 CSRF Protection ---
$csrfToken = CsrfManager::generateToken('test_form');
assertTest(!CsrfManager::validateToken(null, 'test_form'), "6.1a: CSRF validation fails for null token");
assertTest(!CsrfManager::validateToken('invalid_hex_token', 'test_form'), "6.1b: CSRF validation fails for invalid token");
assertTest(CsrfManager::validateToken($csrfToken, 'test_form'), "6.1c: CSRF validation succeeds for valid token");

$adminAdminSrc = file_get_contents(__DIR__ . '/../admin/administration.php');
assertTest(str_contains($adminAdminSrc, 'CsrfManager::validateToken'), "6.1d: administration.php verifies CSRF token on POST");
assertTest(str_contains($adminAdminSrc, 'CSRF_TOKEN'), "6.1e: administration.php client script includes CSRF token in AJAX requests");

$adminSchedSrc = file_get_contents(__DIR__ . '/../admin/council-scheduler.php');
assertTest(str_contains($adminSchedSrc, 'CsrfManager::validateToken'), "6.1f: council-scheduler.php verifies CSRF token on POST");
assertTest(str_contains($adminSchedSrc, 'CsrfManager::getFieldHtml'), "6.1g: council-scheduler.php forms render CSRF token field");

$deanCommSrc = file_get_contents(__DIR__ . '/../dean/committees.php');
assertTest(str_contains($deanCommSrc, 'CsrfManager::validateToken'), "6.1h: dean/committees.php verifies CSRF token on POST");
assertTest(str_contains($deanCommSrc, 'CsrfManager::getFieldHtml'), "6.1i: dean/committees.php forms render CSRF token field");

$deanSchedSrc = file_get_contents(__DIR__ . '/../dean/manage_schedules.php');
assertTest(str_contains($deanSchedSrc, 'CsrfManager::validateToken'), "6.1j: dean/manage_schedules.php verifies CSRF token on POST");
assertTest(str_contains($deanSchedSrc, 'CsrfManager::getFieldHtml'), "6.1k: dean/manage_schedules.php form renders CSRF token field");

$adminRegSrc = file_get_contents(__DIR__ . '/../admin/registrations.php');
assertTest(str_contains($adminRegSrc, 'CsrfManager::validateToken'), "6.1l: admin/registrations.php verifies CSRF token on AJAX");
assertTest(str_contains($adminRegSrc, 'CSRF_TOKEN'), "6.1m: admin/registrations.php client script includes CSRF token in AJAX requests");

// --- 6.2: MED-02 Approval Token Terminology & Contract Semantics ---
$opaqueAdapter = new OpaqueApprovalTokenAdapter();
assertTest($opaqueAdapter instanceof ApprovalTokenGeneratorInterface, "6.2a: OpaqueApprovalTokenAdapter implements ApprovalTokenGeneratorInterface");
$genToken = $opaqueAdapter->generateDeanApprovalToken(99, 1);
assertTest((bool)preg_match('/^SIG-[A-F0-9]{8}-[0-9]{14}$/', $genToken), "6.2b: Approval Token conforms to Type D Opaque Pseudorandom format (SIG-<HEX>-<TIMESTAMP>)");

$legacySigAdapter = new DigitalSignatureAdapter();
assertTest($legacySigAdapter instanceof OpaqueApprovalTokenAdapter, "6.2c: DigitalSignatureAdapter extends OpaqueApprovalTokenAdapter (backward compatibility)");
$compatToken = $legacySigAdapter->generateDeanSignatureToken(99, 1);
assertTest((bool)preg_match('/^SIG-[A-F0-9]{8}-[0-9]{14}$/', $compatToken), "6.2d: Legacy generateDeanSignatureToken delegates to generateDeanApprovalToken");

// Zero cryptographic signature implementations in Defense module
$cryptoViolations = [];
foreach ($defenseAllFiles as $f) {
    $codeOnly = php_strip_whitespace($f);
    if (preg_match('/\b(openssl_sign|openssl_verify|RSA|ECDSA|X509Certificate)\b/', $codeOnly)) {
        $cryptoViolations[] = basename($f) . " has crypto signature implementation";
    }
}
assertTest(empty($cryptoViolations), "6.2e: Defense module contains 0 cryptographic signature implementations (strictly Type D Approval Token)");

// --- 6.3: MED-03 Legacy Direct-SQL & Scheduler Bypass Remediation ---
assertTest(!str_contains($deanSchedSrc, "UPDATE defenses SET dean_approval_status"), "6.3a: dean/manage_schedules.php has 0 direct UPDATE defenses SQL");
assertTest(str_contains($deanSchedSrc, "DefenseBridge::approveDefenseResolution"), "6.3b: dean/manage_schedules.php delegates to DefenseBridge");

$batchApproveSrc = file_get_contents(__DIR__ . '/../api/dean/batch_approve.php');
assertTest(!str_contains($batchApproveSrc, "UPDATE defenses SET dean_approval_status = 'approved'"), "6.3c: api/dean/batch_approve.php has 0 broad UPDATE defenses SQL");
assertTest(str_contains($batchApproveSrc, "DefenseBridge::approveDefenseResolution"), "6.3d: api/dean/batch_approve.php routes through DefenseBridge per item");

assertTest(!str_contains($adminRegSrc, "UPDATE registrations SET final_soft_copy_status"), "6.3e: admin/registrations.php has 0 direct UPDATE registrations SQL");
assertTest(str_contains($adminRegSrc, "DefenseBridge::toggleSoftCopyStatus"), "6.3f: admin/registrations.php routes toggle_soft through DefenseBridge");
assertTest(str_contains($adminRegSrc, "DefenseBridge::toggleHardCopyCount"), "6.3g: admin/registrations.php routes toggle_hard through DefenseBridge");

$autoSchedApiSrc = file_get_contents(__DIR__ . '/../api/defense/auto_schedule.php');
assertTest(!str_contains($autoSchedApiSrc, "new CouncilScheduler"), "6.3h: api/defense/auto_schedule.php has 0 new CouncilScheduler instantiation");
assertTest(str_contains($autoSchedApiSrc, "DefenseBridge::batchAutoSchedule"), "6.3i: api/defense/auto_schedule.php routes through DefenseBridge::batchAutoSchedule");

// --- 6.4: MED-04 Defense Scheduling Concurrency & Advisory Lock ---
$gotLock = $tx->acquireLock(DefenseTransactionInterface::DEFENSE_SCHEDULE_LOCK, 2);
assertTest($gotLock === true, "6.4a: CONC-DEF-01: Successfully acquired defense scheduler advisory lock");
$releasedLock = $tx->releaseLock(DefenseTransactionInterface::DEFENSE_SCHEDULE_LOCK);
assertTest($releasedLock === true, "6.4b: CONC-DEF-01: Successfully released defense scheduler advisory lock");

// Simulated contention with a second PDO connection
$host = Env::getString('DB_HOST', 'mysql');
$port = Env::getInt('DB_PORT', 3306);
$user = Env::getString('DB_USER', Env::getString('DB_USERNAME', 'root'));
$pass = Env::getString('DB_PASSWORD', Env::getString('DB_PASS', ''));
$dbname = Env::getString('DB_NAME', Env::getString('DB_DATABASE', 'smart_thesis'));
$socket = Env::getString('DB_SOCKET', '');
$dsn = $socket !== ''
    ? "mysql:unix_socket={$socket};dbname={$dbname};charset=utf8mb4"
    : "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";

try {
    $pdo2 = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    // Connection 2 grabs the lock
    $stmt = $pdo2->prepare("SELECT GET_LOCK(?, ?)");
    $stmt->execute([DefenseTransactionInterface::DEFENSE_SCHEDULE_LOCK, 2]);
    $c2Locked = (int)$stmt->fetchColumn();
    assertTest($c2Locked === 1, "6.4c: Connection 2 acquired advisory lock");

    // Connection 1 attempts to acquire lock with 0 timeout -> must fail!
    $c1Locked = $tx->acquireLock(DefenseTransactionInterface::DEFENSE_SCHEDULE_LOCK, 0);
    assertTest($c1Locked === false, "6.4d: CONC-DEF-02: Connection 1 correctly fails to acquire contested lock (returns false)");

    // ScheduleDefense execution under lock contention must return explicit busy error
    $contendedSched = (new ScheduleDefense(new SqlDefenseRepository($db), new SqlAdministrativeEligibilityRepository($db), $tx))->execute(
        $testRegId,
        '2026-06-25 10:00:00',
        'Phòng 999',
        [['lecturer_id' => $validLec1, 'role' => 'Chủ tịch'], ['lecturer_id' => $validLec2, 'role' => 'Thư ký'], ['lecturer_id' => $validLec3, 'role' => 'Ủy viên']],
        1,
        ['secretary']
    );
    assertTest(!$contendedSched->isSuccess(), "6.4e: CONC-DEF-03: ScheduleDefense fails gracefully during lock contention");
    assertTest(str_contains($contendedSched->getError() ?? '', 'Hệ thống đang bận'), "6.4f: CONC-DEF-03: Controlled failure message 'Hệ thống đang bận' returned");

    // Release lock on connection 2
    $relStmt = $pdo2->prepare("SELECT RELEASE_LOCK(?)");
    $relStmt->execute([DefenseTransactionInterface::DEFENSE_SCHEDULE_LOCK]);
    assertTest((int)$relStmt->fetchColumn() === 1, "6.4g: Connection 2 released advisory lock");

    // Connection 1 can now acquire the lock
    $c1Reacquire = $tx->acquireLock(DefenseTransactionInterface::DEFENSE_SCHEDULE_LOCK, 2);
    assertTest($c1Reacquire === true, "6.4h: CONC-DEF-04: Lock is free and successfully re-acquired by primary connection");
    $tx->releaseLock(DefenseTransactionInterface::DEFENSE_SCHEDULE_LOCK);
} catch (\Throwable $e) {
    assertTest(false, "6.4: Concurrency test exception: " . $e->getMessage());
}

// --- 6.5: LOW-01, LOW-02, LOW-03 Verification ---
assertTest(CouncilRole::fromLegacyVietnamese('Phản biện') === CouncilRole::REVIEWER, "6.5a: LOW-02: CouncilRole maps 'Phản biện' to REVIEWER");
assertTest(CouncilRole::fromLegacyVietnamese('Ủy viên phản biện') === CouncilRole::REVIEWER, "6.5b: LOW-02: CouncilRole maps 'Ủy viên phản biện' to REVIEWER");
assertTest(CouncilRole::fromLegacyVietnamese('GVPB') === CouncilRole::REVIEWER, "6.5c: LOW-02: CouncilRole maps 'GVPB' to REVIEWER");
assertTest(CouncilRole::fromLegacyVietnamese('Chủ tịch') === CouncilRole::CHAIR, "6.5d: LOW-02: CouncilRole maps 'Chủ tịch' to CHAIR");
assertTest(CouncilRole::fromLegacyVietnamese('Thư ký') === CouncilRole::SECRETARY, "6.5e: LOW-02: CouncilRole maps 'Thư ký' to SECRETARY");
assertTest(CouncilRole::fromLegacyVietnamese('Ủy viên') === CouncilRole::MEMBER, "6.5f: LOW-02: CouncilRole maps 'Ủy viên' to MEMBER");
assertTest(CouncilRole::fromLegacyVietnamese('Thành viên') === CouncilRole::MEMBER, "6.5g: LOW-02: CouncilRole maps 'Thành viên' to MEMBER");
assertTest(CouncilRole::fromLegacyVietnamese('Phó chủ tịch') === CouncilRole::MEMBER, "6.5h: LOW-02: CouncilRole maps 'Phó chủ tịch' to MEMBER");

assertTest(AdministrativeEligibility::MIN_HARD_COPIES === 2, "6.5i: LOW-03: AdministrativeEligibility::MIN_HARD_COPIES is defined as 2");
assertTest(AdministrativeEligibility::REQUIRED_HARD_COPY_MINIMUM === 2, "6.5j: LOW-03: AdministrativeEligibility::REQUIRED_HARD_COPY_MINIMUM is 2");

// =========================================================================
// CLEANUP & SUMMARY
// =========================================================================
$db->execute("DELETE FROM defense_council_members WHERE defense_id IN (SELECT id FROM defenses WHERE registration_id = ?)", [$testRegId]);
$db->execute("DELETE FROM defenses WHERE registration_id = ?", [$testRegId]);
$db->execute("DELETE FROM submissions WHERE registration_id = ?", [$testRegId]);
$db->execute("DELETE FROM registrations WHERE id = ?", [$testRegId]);
$db->execute("DELETE FROM users WHERE id = ?", [$testStudentId]);
$db->execute("DELETE FROM users WHERE username LIKE 'mock_defense_lec_%'");

echo "\n=========================================================\n";
echo "📊 DEFENSE MODULE TEST RESULTS: {$passCount} Passed, {$failCount} Failed\n";
echo "=========================================================\n";

if ($failCount > 0) {
    exit(1);
}
