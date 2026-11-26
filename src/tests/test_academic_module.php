<?php
/**
 * tests/test_academic_module.php — Comprehensive Unit & Integration Tests for Milestone 3: Academic Module
 *
 * Kiểm thử toàn diện:
 * 1. PSR-4 Autoloading cho các lớp trong SmartThesis\Modules\Academic
 * 2. Domain Models & Value Objects:
 *    - Semester (HK1, HK2, HK_HE, validation)
 *    - AcademicYear (YYYY-YYYY, validation)
 *    - AcademicRound (Entity lifecycle: open, close, status, toArray)
 *    - StudentProfile (Entity: GPA, credits, thesis eligibility logic, toArray)
 *    - LecturerProfile (Entity: quota, remaining capacity, usage %, toArray)
 *    - AcademicSettings (Domain settings: thresholds, isStudentEligible)
 * 3. Repositories (Database Integration):
 *    - SqlAcademicRoundRepository (save, findById, findCurrentOpen, close, open, findAll)
 *    - SqlStudentProfileRepository (findByUserId, save, updateThesisEligibility, countEligible)
 *    - SqlLecturerProfileRepository (findByUserId, updateQuota, supervision stats)
 *    - SqlAcademicSettingsRepository (getSettings, setSetting, getSetting)
 * 4. Application Use Cases:
 *    - GetCurrentRound
 *    - ManageAcademicRound (create, update, open, close, deadline sync)
 *    - CheckStudentEligibility (faculty flag, thresholds, detailed reasoning)
 *    - GetStudentProfile
 *    - GetLecturerProfile
 *    - UpdateLecturerQuota (validation, boundary limits)
 *    - GetAcademicSettings
 * 5. Presentation Layer & Legacy Adapter Bridge:
 *    - AcademicBridge API
 *    - RoundHelper::getCurrentRound() compatibility
 * 6. Architecture Boundary & Security:
 *    - Academic does not own password / session
 *    - Input validation & quota boundaries
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers/RoundHelper.php';

use SmartThesis\Modules\Academic\Application\CheckStudentEligibility;
use SmartThesis\Modules\Academic\Application\GetAcademicSettings;
use SmartThesis\Modules\Academic\Application\GetCurrentRound;
use SmartThesis\Modules\Academic\Application\GetLecturerProfile;
use SmartThesis\Modules\Academic\Application\GetStudentProfile;
use SmartThesis\Modules\Academic\Application\ManageAcademicRound;
use SmartThesis\Modules\Academic\Application\UpdateLecturerQuota;
use SmartThesis\Modules\Academic\Domain\AcademicRound;
use SmartThesis\Modules\Academic\Domain\AcademicSettings;
use SmartThesis\Modules\Academic\Domain\AcademicYear;
use SmartThesis\Modules\Academic\Domain\LecturerProfile;
use SmartThesis\Modules\Academic\Domain\Semester;
use SmartThesis\Modules\Academic\Domain\StudentProfile;
use SmartThesis\Modules\Academic\Infrastructure\SqlAcademicRoundRepository;
use SmartThesis\Modules\Academic\Infrastructure\SqlAcademicSettingsRepository;
use SmartThesis\Modules\Academic\Infrastructure\SqlLecturerProfileRepository;
use SmartThesis\Modules\Academic\Infrastructure\SqlStudentProfileRepository;
use SmartThesis\Modules\Academic\Presentation\AcademicBridge;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

echo "=========================================================\n";
echo "🧪 [M3] RUNNING ACADEMIC MODULE TEST SUITE\n";
echo "=========================================================\n\n";

$passed = 0;
$failed = 0;

function assertTest(string $name, bool $condition, string $detail = ''): void {
    global $passed, $failed;
    if ($condition) {
        echo "  ✅ [PASS] {$name}\n";
        $passed++;
    } else {
        echo "  ❌ [FAIL] {$name} " . ($detail ? "({$detail})" : "") . "\n";
        $failed++;
    }
}

$db = DatabaseConnection::getInstance();

// -------------------------------------------------------------
// 1. PSR-4 Autoloading Verification
// -------------------------------------------------------------
echo "--- 1. PSR-4 Autoloading Verification ---\n";
assertTest("Class Semester autoloaded", class_exists(Semester::class));
assertTest("Class AcademicYear autoloaded", class_exists(AcademicYear::class));
assertTest("Class AcademicRound autoloaded", class_exists(AcademicRound::class));
assertTest("Class StudentProfile autoloaded", class_exists(StudentProfile::class));
assertTest("Class LecturerProfile autoloaded", class_exists(LecturerProfile::class));
assertTest("Class AcademicSettings autoloaded", class_exists(AcademicSettings::class));
assertTest("Class SqlAcademicRoundRepository autoloaded", class_exists(SqlAcademicRoundRepository::class));
assertTest("Class SqlStudentProfileRepository autoloaded", class_exists(SqlStudentProfileRepository::class));
assertTest("Class SqlLecturerProfileRepository autoloaded", class_exists(SqlLecturerProfileRepository::class));
assertTest("Class SqlAcademicSettingsRepository autoloaded", class_exists(SqlAcademicSettingsRepository::class));
assertTest("Class GetCurrentRound autoloaded", class_exists(GetCurrentRound::class));
assertTest("Class ManageAcademicRound autoloaded", class_exists(ManageAcademicRound::class));
assertTest("Class CheckStudentEligibility autoloaded", class_exists(CheckStudentEligibility::class));
assertTest("Class GetStudentProfile autoloaded", class_exists(GetStudentProfile::class));
assertTest("Class GetLecturerProfile autoloaded", class_exists(GetLecturerProfile::class));
assertTest("Class UpdateLecturerQuota autoloaded", class_exists(UpdateLecturerQuota::class));
assertTest("Class GetAcademicSettings autoloaded", class_exists(GetAcademicSettings::class));
assertTest("Class AcademicBridge autoloaded", class_exists(AcademicBridge::class));

// -------------------------------------------------------------
// 2. Domain Models & Value Objects
// -------------------------------------------------------------
echo "\n--- 2. Domain Models & Value Objects ---\n";

// Semester
$sem = new Semester('HK1');
assertTest("Semester HK1 value", $sem->getValue() === 'HK1');
$semInvalid = false;
try {
    new Semester('HK_INVALID');
} catch (\InvalidArgumentException $e) {
    $semInvalid = true;
}
assertTest("Semester invalid throws exception", $semInvalid);

// AcademicYear
$ay = new AcademicYear('2025-2026');
assertTest("AcademicYear value", $ay->getValue() === '2025-2026');
$ayInvalid = false;
try {
    new AcademicYear('INVALID_YEAR');
} catch (\InvalidArgumentException $e) {
    $ayInvalid = true;
}
assertTest("AcademicYear invalid throws exception", $ayInvalid);

// AcademicRound
$start = new DateTimeImmutable('2026-01-01 00:00:00');
$end = new DateTimeImmutable('2026-01-31 23:59:59');
$round = new AcademicRound(null, $sem, $ay, $start, $end, 'open');
assertTest("AcademicRound isOpen initially", $round->isOpen());
$round->close();
assertTest("AcademicRound close() updates status", !$round->isOpen() && $round->getStatus() === 'closed');
$round->open();
assertTest("AcademicRound open() updates status", $round->isOpen() && $round->getStatus() === 'open');

// StudentProfile
$studentProfile = new StudentProfile(
    99991,
    'CNTT-K45',
    115,
    150,
    2.85,
    false,
    80,
    10,
    'CNTT'
);
assertTest("StudentProfile getGpa()", $studentProfile->getGpa() === 2.85);
assertTest("StudentProfile isEligibleForThesis with default thresholds", $studentProfile->isEligibleForThesis(2.0, 100));
assertTest("StudentProfile not eligible when GPA < min", !$studentProfile->isEligibleForThesis(3.0, 100));
assertTest("StudentProfile not eligible when credits < min", !$studentProfile->isEligibleForThesis(2.0, 120));
$studentProfile->setThesisEligible(true);
assertTest("StudentProfile eligible when thesisEligible flag is true", $studentProfile->isEligibleForThesis(3.5, 140));

// LecturerProfile
$lecturerProfile = new LecturerProfile(
    99992,
    'TS',
    'CNTT',
    'AI & Blockchain',
    'Python, PHP',
    5
);
assertTest("LecturerProfile getMaxStudentsQuota", $lecturerProfile->getMaxStudentsQuota() === 5);
assertTest("LecturerProfile hasAvailableQuota when current=3", $lecturerProfile->hasAvailableQuota(3));
assertTest("LecturerProfile getRemainingQuota when current=3", $lecturerProfile->getRemainingQuota(3) === 2);
assertTest("LecturerProfile getUsagePercentage when current=3", $lecturerProfile->getUsagePercentage(3) === 60.0);
assertTest("LecturerProfile hasAvailableQuota false when current=5", !$lecturerProfile->hasAvailableQuota(5));
$lecturerProfile->updateQuota(8);
assertTest("LecturerProfile updateQuota updates to 8", $lecturerProfile->getMaxStudentsQuota() === 8);

// Article 5 Decision 339 Quota Verification
assertTest("Article 5: GS quota thesis is 9", LecturerProfile::quotaForRank('GS', 'thesis') === 9);
assertTest("Article 5: GS quota internship is 18", LecturerProfile::quotaForRank('GS', 'internship') === 18);
assertTest("Article 5: GVCC quota thesis is 9", LecturerProfile::quotaForRank('GVCC', 'thesis') === 9);
assertTest("Article 5: PGS quota thesis is 6", LecturerProfile::quotaForRank('PGS', 'thesis') === 6);
assertTest("Article 5: PGS quota internship is 12", LecturerProfile::quotaForRank('PGS', 'internship') === 12);
assertTest("Article 5: TS quota thesis is 6", LecturerProfile::quotaForRank('TS', 'thesis') === 6);
assertTest("Article 5: ThS quota thesis is 3", LecturerProfile::quotaForRank('ThS', 'thesis') === 3);
assertTest("Article 5: ThS quota internship is 6", LecturerProfile::quotaForRank('ThS', 'internship') === 6);
assertTest("Article 5: Unrecognized rank returns null", LecturerProfile::quotaForRank('Chuyên gia', 'thesis') === null);
assertTest("Article 5: LecturerProfile resolveQuotaByRank for TS returns 6", $lecturerProfile->resolveQuotaByRank('thesis') === 6);
$unrankedLec = new LecturerProfile(99993, null, 'CNTT', null, null, 7);
assertTest("Article 5: LecturerProfile resolveQuotaByRank fallback to maxStudentsQuota 7", $unrankedLec->resolveQuotaByRank('thesis') === 7);

// AcademicSettings
$settings = new AcademicSettings(2.5, 120, 6, 12);
assertTest("AcademicSettings isStudentEligible(2.6, 125) true", $settings->isStudentEligible(2.6, 125));
assertTest("AcademicSettings isStudentEligible(2.4, 125) false", !$settings->isStudentEligible(2.4, 125));

// -------------------------------------------------------------
// 3. Database Repositories Integration
// -------------------------------------------------------------
echo "\n--- 3. Database Repositories Integration ---\n";

$roundRepo = new SqlAcademicRoundRepository($db);
$studentRepo = new SqlStudentProfileRepository($db);
$lecturerRepo = new SqlLecturerProfileRepository($db);
$settingsRepo = new SqlAcademicSettingsRepository($db);

// Clean previous test data if any
$db->execute("DELETE FROM registration_rounds WHERE research_directions = 'M3_TEST_ROUND'");
$db->execute("DELETE FROM users WHERE username IN ('m3_test_student', 'm3_test_lecturer')");

// Test SqlAcademicRoundRepository
$roundStart = new DateTimeImmutable('-5 days');
$roundEnd = new DateTimeImmutable('+25 days');
$testRound = new AcademicRound(
    null,
    new Semester('HK1'),
    new AcademicYear('2026-2027'),
    $roundStart,
    $roundEnd,
    'open',
    'M3_TEST_ROUND',
    'Quota Info',
    'Supervisor List',
    'Supplemental'
);
$roundId = $roundRepo->save($testRound);
assertTest("SqlAcademicRoundRepository save() returns insert ID", $roundId > 0);

$fetchedRound = $roundRepo->findById($roundId);
assertTest("SqlAcademicRoundRepository findById()", $fetchedRound !== null && $fetchedRound->getId() === $roundId);

$currentRound = $roundRepo->findCurrentOpen();
assertTest("SqlAcademicRoundRepository findCurrentOpen()", $currentRound !== null && $currentRound->isOpen());

$roundRepo->close($roundId);
$closedRound = $roundRepo->findById($roundId);
assertTest("SqlAcademicRoundRepository close()", $closedRound !== null && $closedRound->getStatus() === 'closed');

$roundRepo->open($roundId);
$reopenedRound = $roundRepo->findById($roundId);
assertTest("SqlAcademicRoundRepository open()", $reopenedRound !== null && $reopenedRound->getStatus() === 'open');

// Test SqlStudentProfileRepository
$db->execute("INSERT INTO users (username, password, full_name, role, class_name, credits_accumulated, total_credits_required, gpa, thesis_eligible, department) 
              VALUES ('m3_test_student', 'hashed_pw', 'M3 Test Student', 'student', 'CNTT-K46', 110, 150, 2.75, 0, 'CNTT')");
$testStudentId = (int)$db->getPdo()->lastInsertId();

$studentProf = $studentRepo->findByUserId($testStudentId);
assertTest("SqlStudentProfileRepository findByUserId()", $studentProf !== null && $studentProf->getCreditsAccumulated() === 110);
assertTest("SqlStudentProfileRepository initial thesis_eligible is false", $studentProf !== null && !$studentProf->isThesisEligibleFlag());

$studentRepo->updateThesisEligibility($testStudentId, true);
$updatedStudentProf = $studentRepo->findByUserId($testStudentId);
assertTest("SqlStudentProfileRepository updateThesisEligibility()", $updatedStudentProf !== null && $updatedStudentProf->isThesisEligibleFlag());

// Test SqlLecturerProfileRepository
$db->execute("INSERT INTO users (username, password, full_name, role, academic_rank, department, max_students_quota) 
              VALUES ('m3_test_lecturer', 'hashed_pw', 'M3 Test Lecturer', 'lecturer', 'ThS', 'CNTT', 6)");
$testLecturerId = (int)$db->getPdo()->lastInsertId();

$lecturerProf = $lecturerRepo->findByUserId($testLecturerId);
assertTest("SqlLecturerProfileRepository findByUserId()", $lecturerProf !== null && $lecturerProf->getMaxStudentsQuota() === 6);

$lecturerRepo->updateQuota($testLecturerId, 10);
$updatedLecturerProf = $lecturerRepo->findByUserId($testLecturerId);
assertTest("SqlLecturerProfileRepository updateQuota()", $updatedLecturerProf !== null && $updatedLecturerProf->getMaxStudentsQuota() === 10);

// Test SqlAcademicSettingsRepository
$settingsRepo->setSetting('m3_test_key', 'm3_test_value');
assertTest("SqlAcademicSettingsRepository setSetting() and getSetting()", $settingsRepo->getSetting('m3_test_key') === 'm3_test_value');
$academicSettingsObj = $settingsRepo->getSettings();
assertTest("SqlAcademicSettingsRepository getSettings() returns AcademicSettings", $academicSettingsObj instanceof AcademicSettings);

// -------------------------------------------------------------
// 4. Application Use Cases
// -------------------------------------------------------------
echo "\n--- 4. Application Use Cases ---\n";

// GetCurrentRound Use Case
$getCurrentRoundUc = new GetCurrentRound($roundRepo);
$currentFromUc = $getCurrentRoundUc->execute();
assertTest("GetCurrentRound Use Case executes", $currentFromUc !== null && $currentFromUc->getId() === $roundId);

// ManageAcademicRound Use Case
$manageRoundUc = new ManageAcademicRound($roundRepo, $settingsRepo);
$saveRoundRes = $manageRoundUc->saveRound(
    $roundId,
    'HK2',
    '2026-2027',
    (new DateTimeImmutable('-4 days'))->format('Y-m-d H:i:s'),
    (new DateTimeImmutable('+26 days'))->format('Y-m-d H:i:s'),
    'open',
    'M3_TEST_ROUND_UPDATED',
    '15',
    'GV01, GV02',
    'Thong tin bo sung',
    true
);
assertTest("ManageAcademicRound saveRound update succeeds", $saveRoundRes->isSuccess());

// CheckStudentEligibility Use Case
$checkEligibilityUc = new CheckStudentEligibility($studentRepo, $settingsRepo);
$eligibilityRes = $checkEligibilityUc->execute($testStudentId);
assertTest("CheckStudentEligibility returns success result", $eligibilityRes->isSuccess());
assertTest("CheckStudentEligibility flag does not bypass Article 3", $eligibilityRes->getData()['eligible'] === false);

// Test with student having flag = 0 but GPA/credits above threshold
$studentRepo->updateThesisEligibility($testStudentId, false);
$settingsRepo->setSetting('thesis_min_gpa', '2.5');
$settingsRepo->setSetting('thesis_min_credits', '100');
$eligibilityThresholdRes = $checkEligibilityUc->execute($testStudentId);
assertTest("CheckStudentEligibility rejects GPA 2.75 even with setting 2.5", $eligibilityThresholdRes->getData()['eligible'] === false);

$db->execute("UPDATE users SET gpa=2.80, conduct_points=79 WHERE id=?", [$testStudentId]);
assertTest("Article 3 rejects conduct 79 at GPA 2.80", $checkEligibilityUc->execute($testStudentId)->getData()['eligible'] === false);
$db->execute("UPDATE users SET conduct_points=80 WHERE id=?", [$testStudentId]);
assertTest("Article 3 accepts GPA 2.80 and conduct 80 with sufficient credits", $checkEligibilityUc->execute($testStudentId)->getData()['eligible'] === true);
$db->execute("UPDATE users SET conduct_points=NULL WHERE id=?", [$testStudentId]);
assertTest("Article 3 rejects unknown conduct", $checkEligibilityUc->execute($testStudentId)->getData()['eligible'] === false);
$db->execute("UPDATE users SET conduct_points=80 WHERE id=?", [$testStudentId]);

// UpdateLecturerQuota Use Case
$updateQuotaUc = new UpdateLecturerQuota($lecturerRepo);
$updateQuotaRes = $updateQuotaUc->execute($testLecturerId, 12);
assertTest("UpdateLecturerQuota valid quota succeeds", $updateQuotaRes->isSuccess() && $updateQuotaRes->getData()['new_quota'] === 12);

$updateQuotaNegative = $updateQuotaUc->execute($testLecturerId, -3);
assertTest("UpdateLecturerQuota negative quota rejected", !$updateQuotaNegative->isSuccess());

$updateQuotaTooHigh = $updateQuotaUc->execute($testLecturerId, 99);
assertTest("UpdateLecturerQuota over maximum ceiling rejected", !$updateQuotaTooHigh->isSuccess());

// GetLecturerProfile Use Case
$getLecturerProfileUc = new GetLecturerProfile($lecturerRepo);
$lecturerProfileRes = $getLecturerProfileUc->execute($testLecturerId);
assertTest("GetLecturerProfile executes and returns quota stats", $lecturerProfileRes->isSuccess() && $lecturerProfileRes->getData()['max_quota'] === 12);

// -------------------------------------------------------------
// 5. Presentation Layer & Legacy Adapter Bridge
// -------------------------------------------------------------
echo "\n--- 5. Presentation Layer & Legacy Adapter Bridge ---\n";

$bridgeRound = AcademicBridge::getCurrentRound();
assertTest("AcademicBridge::getCurrentRound() returns AcademicRound", $bridgeRound !== null && $bridgeRound->getId() === $roundId);

$bridgeRoundArr = AcademicBridge::getCurrentRoundArray();
assertTest("AcademicBridge::getCurrentRoundArray() returns associative array", is_array($bridgeRoundArr) && isset($bridgeRoundArr['id']));

// Legacy RoundHelper::getCurrentRound()
$legacyRound = getCurrentRound();
assertTest("Legacy getCurrentRound() matches AcademicBridge array", is_array($legacyRound) && $legacyRound['id'] === $roundId);
assertTest("Legacy getCurrentRound() has correct semester", $legacyRound['semester'] === 'HK2');
assertTest("Legacy getCurrentRound() has correct academic_year", $legacyRound['academic_year'] === '2026-2027');

assertTest("AcademicBridge::isStudentEligibleForThesis()", AcademicBridge::isStudentEligibleForThesis($testStudentId));
$updateBridgeQuotaRes = AcademicBridge::updateLecturerQuota($testLecturerId, 7);
assertTest("AcademicBridge::updateLecturerQuota()", $updateBridgeQuotaRes->isSuccess());

$stats = AcademicBridge::getLecturersWithQuotaStats(10, 0);
assertTest("AcademicBridge::getLecturersWithQuotaStats() returns array", is_array($stats) && count($stats) > 0);

// -------------------------------------------------------------
// 6. Architecture Boundary Verification
// -------------------------------------------------------------
echo "\n--- 6. Architecture Boundary Verification ---\n";

// Academic does not access $_SESSION
$sessionKeysBefore = array_keys($_SESSION ?? []);
$dummyProfile = AcademicBridge::getStudentProfile($testStudentId);
$sessionKeysAfter = array_keys($_SESSION ?? []);
assertTest("Academic operations do not mutate or require session", $sessionKeysBefore === $sessionKeysAfter);

// Academic classes do not hold password hash
$studentArray = AcademicBridge::getStudentProfileArray($testStudentId);
assertTest("StudentProfile array does not contain password", !isset($studentArray['password']));

$lecturerProfileData = AcademicBridge::getLecturerProfile($testLecturerId)->getData()['profile']->toArray();
assertTest("LecturerProfile array does not contain password", !isset($lecturerProfileData['password']));

// -------------------------------------------------------------
// DỌN DẸP DỮ LIỆU KIỂM THỬ
// -------------------------------------------------------------
$db->execute("DELETE FROM registration_rounds WHERE id = ?", [$roundId]);
$db->execute("DELETE FROM users WHERE id IN (?, ?)", [$testStudentId, $testLecturerId]);
$db->execute("DELETE FROM system_settings WHERE setting_key = 'm3_test_key'");

// -------------------------------------------------------------
// TỔNG HỢP KẾT QUẢ
// -------------------------------------------------------------
echo "\n=========================================================\n";
$total = $passed + $failed;
echo "📊 M3 TEST RESULTS: {$passed}/{$total} Passed (" . round(($passed / $total) * 100) . "%)\n";
if ($failed === 0) {
    echo "🎉 ALL M3 ACADEMIC MODULE TESTS PASSED!\n";
    echo "=========================================================\n";
    exit(0);
} else {
    echo "❌ SOME M3 TESTS FAILED! ({$failed} failed)\n";
    echo "=========================================================\n";
    exit(1);
}
