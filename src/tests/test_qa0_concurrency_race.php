<?php

declare(strict_types=1);

/**
 * tests/test_qa0_concurrency_race.php — QA-0 Concurrency, Race Condition & Edge Cases
 * 
 * Verifies real multi-process race safety with independent DB connections:
 * 1. Topic Capacity Limit Race (competing registration attempts under max_slots = 1)
 * 2. Concurrent Weekly Progress Submissions (row locking and idempotency)
 * 3. Defense Room & Timeslot Collision Race (INV-DEF-04)
 * 4. Double Grade Finalization Race (atomic transition to finalized)
 * 5. Password Reset Token Single-Use Race (atomic consume with FOR UPDATE)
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
use SmartThesis\Modules\Defense\Presentation\DefenseBridge;
use SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge;

$db = DatabaseConnection::getInstance();
$pdo = $db->getPdo();

echo "=========================================================\n";
echo "⚡ [QA-0] RUNNING CONCURRENCY & RACE CONDITION TEST SUITE\n";
echo "=========================================================\n\n";

$passCount = 0;
$failCount = 0;

function assertRace(bool $condition, string $testName, string $details = ''): void
{
    global $passCount, $failCount;
    if ($condition) {
        $passCount++;
        echo "  ✅ [PASS] {$testName}\n";
    } else {
        $failCount++;
        echo "  ❌ [FAIL] {$testName}" . ($details ? " — {$details}" : '') . "\n";
    }
}

$dbBootstrap = file_exists('/var/www/html/config/db.php') ? '/var/www/html/config/db.php' : (__DIR__ . '/../config/db.php');
$uniqueSuffix = time() . '_' . bin2hex(random_bytes(2));

// Helper to run concurrent PHP CLI child processes
function runConcurrentWorkers(array $scripts): array
{
    $projectRoot = dirname(__DIR__, 2);
    $workers = [];
    foreach ($scripts as $idx => $script) {
        $pipes = [];
        $proc = proc_open(
            [PHP_BINARY, '-r', $script],
            [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w']
            ],
            $pipes,
            $projectRoot
        );
        fclose($pipes[0]);
        $workers[$idx] = ['proc' => $proc, 'pipes' => $pipes];
    }

    $results = [];
    foreach ($workers as $idx => $worker) {
        $stdout = stream_get_contents($worker['pipes'][1]);
        $stderr = stream_get_contents($worker['pipes'][2]);
        fclose($worker['pipes'][1]);
        fclose($worker['pipes'][2]);
        $exitCode = proc_close($worker['proc']);
        $results[$idx] = [
            'exitCode' => $exitCode,
            'stdout'   => trim($stdout),
            'stderr'   => trim($stderr),
            'json'     => json_decode($stdout, true)
        ];
    }
    return $results;
}

// =========================================================================
// TEST 1: Topic Capacity Limit Race (Slot = 1, 2 Concurrent Students)
// =========================================================================
echo "--- TEST 1: Topic Capacity Limit Race ---\n";

// Setup lecturer and topic with max_slots = 1
$db->execute("INSERT INTO users (username, password, full_name, role, department, academic_rank, is_active, account_status) VALUES (?, 'pass', 'TS. Race Giảng Viên', 'lecturer', 'CNTT', 'TS', 1, 'active')", ['race_lec_' . $uniqueSuffix]);
$lecId = (int)$pdo->lastInsertId();

$db->execute("INSERT INTO topics (title, description, lecturer_id, max_slots, type, status, approval_status) VALUES (?, 'Đề tài giới hạn 1 sinh viên', ?, 1, 'thesis', 'open', 'approved')", [
    'Race Topic ' . $uniqueSuffix,
    $lecId
]);
$raceTopicId = (int)$pdo->lastInsertId();

// Setup 2 distinct students
$db->execute("INSERT INTO users (username, password, full_name, role, department, gpa, credits_accumulated, conduct_points, thesis_eligible, is_active, account_status) VALUES (?, 'pass', 'SV Race 1', 'student', 'CNTT', 3.8, 130, 90, 1, 1, 'active')", ['race_stu1_' . $uniqueSuffix]);
$stu1Id = (int)$pdo->lastInsertId();

$db->execute("INSERT INTO users (username, password, full_name, role, department, gpa, credits_accumulated, conduct_points, thesis_eligible, is_active, account_status) VALUES (?, 'pass', 'SV Race 2', 'student', 'CNTT', 3.9, 132, 90, 1, 1, 'active')", ['race_stu2_' . $uniqueSuffix]);
$stu2Id = (int)$pdo->lastInsertId();

// Both submit registration applications
$reg1Res = RegistrationBridge::registerTopic($stu1Id, $raceTopicId);
$reg1Id = $reg1Res->getData()['registration_id'] ?? 0;

$reg2Res = RegistrationBridge::registerTopic($stu2Id, $raceTopicId);
$reg2Id = $reg2Res->getData()['registration_id'] ?? 0;

// Create 2 worker scripts trying to approve at the exact same moment for the single slot
$worker1Script = "require '{$dbBootstrap}'; \$r = \\SmartThesis\\Modules\\Registration\\Presentation\\RegistrationBridge::approveRegistration({$reg1Id}, {$lecId}); echo json_encode(\$r->toArray()); exit(\$r->isSuccess() ? 0 : 1);";
$worker2Script = "require '{$dbBootstrap}'; \$r = \\SmartThesis\\Modules\\Registration\\Presentation\\RegistrationBridge::approveRegistration({$reg2Id}, {$lecId}); echo json_encode(\$r->toArray()); exit(\$r->isSuccess() ? 0 : 1);";

$race1Results = runConcurrentWorkers([$worker1Script, $worker2Script]);

$successCount = 0;
$failureCount = 0;
foreach ($race1Results as $res) {
    if ($res['exitCode'] === 0 && ($res['json']['success'] ?? false)) {
        $successCount++;
    } else {
        $failureCount++;
    }
}

assertRace($successCount === 1, "Race 1: Exactly one student registration is approved for the final slot", "successCount: {$successCount}");
assertRace($failureCount === 1, "Race 1b: Competing student approval is rejected due to capacity limit", "failureCount: {$failureCount}");

$approvedCount = (int)$db->fetchOne("SELECT COUNT(*) as cnt FROM registrations WHERE topic_id = ? AND status = 'approved'", [$raceTopicId])['cnt'];
assertRace($approvedCount === 1, "Race 1c: Database contains exactly 1 approved registration (no over-subscription)");

// Furthermore, a 3rd student attempting to register for this topic is now rejected
$db->execute("INSERT INTO users (username, password, full_name, role, department, gpa, credits_accumulated, conduct_points, thesis_eligible, is_active, account_status) VALUES (?, 'pass', 'SV Race 3', 'student', 'CNTT', 3.7, 130, 90, 1, 1, 'active')", ['race_stu3_' . $uniqueSuffix]);
$stu3Id = (int)$pdo->lastInsertId();
$reg3Res = RegistrationBridge::registerTopic($stu3Id, $raceTopicId);
assertRace(!$reg3Res->isSuccess() && str_contains($reg3Res->getMessage(), 'hết slot'), "Race 1d: New registration strictly rejected when topic slots are fully occupied (INV-REG-06)");


// =========================================================================
// TEST 2: Concurrent Weekly Report Submissions (Same Week, Same Student)
// =========================================================================
echo "\n--- TEST 2: Concurrent Weekly Report Submissions ---\n";

// Register and approve a fresh student on a fresh topic
$db->execute("INSERT INTO users (username, password, full_name, role, department, gpa, credits_accumulated, conduct_points, thesis_eligible, is_active, account_status) VALUES (?, 'pass', 'SV Week Race', 'student', 'CNTT', 3.8, 130, 90, 1, 1, 'active')", ['race_stu_week_' . $uniqueSuffix]);
$stuWeekId = (int)$pdo->lastInsertId();

$db->execute("INSERT INTO topics (title, description, lecturer_id, max_slots, type, status, approval_status) VALUES (?, 'Đề tài tuần', ?, 2, 'thesis', 'open', 'approved')", [
    'Weekly Topic ' . $uniqueSuffix,
    $lecId
]);
$weekTopicId = (int)$pdo->lastInsertId();

$regRes = RegistrationBridge::registerTopic($stuWeekId, $weekTopicId);
$weekRegId = $regRes->getData()['registration_id'] ?? 0;
RegistrationBridge::approveRegistration($weekRegId, $lecId);

// Two concurrent child processes submit week 1 report with different content
$weekWorker1 = "require '{$dbBootstrap}'; \$r = \\SmartThesis\\Modules\\Submission\\Presentation\\SubmissionBridge::submitWeeklyReport({$stuWeekId}, {$weekRegId}, 1, 'Báo cáo Tuần 1 từ Worker A', 'https://github.com/workerA'); echo json_encode(\$r->toArray()); exit(\$r->isSuccess() ? 0 : 1);";
$weekWorker2 = "require '{$dbBootstrap}'; \$r = \\SmartThesis\\Modules\\Submission\\Presentation\\SubmissionBridge::submitWeeklyReport({$stuWeekId}, {$weekRegId}, 1, 'Báo cáo Tuần 1 từ Worker B', 'https://github.com/workerB'); echo json_encode(\$r->toArray()); exit(\$r->isSuccess() ? 0 : 1);";

$race2Results = runConcurrentWorkers([$weekWorker1, $weekWorker2]);

$week1Rows = (int)$db->fetchOne("SELECT COUNT(*) as cnt FROM weekly_reports WHERE registration_id = ? AND week_number = 1", [$weekRegId])['cnt'];
assertRace($week1Rows === 1, "Race 2: Concurrent submissions maintain row uniqueness (exactly 1 record for week 1)");

$finalContent = $db->fetchOne("SELECT report_paper, report_product FROM weekly_reports WHERE registration_id = ? AND week_number = 1", [$weekRegId]);
assertRace(!empty($finalContent['report_paper']) && str_contains($finalContent['report_paper'], 'Worker'), "Race 2b: Final weekly content is coherent and not corrupted");


// =========================================================================
// TEST 3: Defense Room & Timeslot Collision Race (INV-DEF-04)
// =========================================================================
echo "\n--- TEST 3: Defense Room & Timeslot Collision Race (INV-DEF-04) ---\n";

// Setup two registrations eligible for defense
$db->execute("INSERT INTO users (username, password, full_name, role, department, academic_rank, is_active, account_status) VALUES (?, 'pass', 'TS. Council Member 1', 'lecturer', 'CNTT', 'TS', 1, 'active')", ['race_c1_' . $uniqueSuffix]);
$cou1 = (int)$pdo->lastInsertId();

$db->execute("INSERT INTO users (username, password, full_name, role, department, academic_rank, is_active, account_status) VALUES (?, 'pass', 'TS. Council Member 2', 'lecturer', 'CNTT', 'TS', 1, 'active')", ['race_c2_' . $uniqueSuffix]);
$cou2 = (int)$pdo->lastInsertId();

$deanId = 2; // Dean fixture

// Registration A
$db->execute("INSERT INTO topics (title, description, lecturer_id, max_slots, type, status, approval_status) VALUES (?, 'Topic A', ?, 1, 'thesis', 'open', 'approved')", ['Topic A ' . $uniqueSuffix, $lecId]);
$topA = (int)$pdo->lastInsertId();
$db->execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, status, outline_status, final_soft_copy_status, eligible_for_defense) VALUES (?, ?, ?, 'approved', 'approved', 'verified', 1)", [$stu1Id, $topA, $lecId]);
$regA = (int)$pdo->lastInsertId();

// Registration B
$db->execute("INSERT INTO topics (title, description, lecturer_id, max_slots, type, status, approval_status) VALUES (?, 'Topic B', ?, 1, 'thesis', 'open', 'approved')", ['Topic B ' . $uniqueSuffix, $lecId]);
$topB = (int)$pdo->lastInsertId();
$db->execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, status, outline_status, final_soft_copy_status, eligible_for_defense) VALUES (?, ?, ?, 'approved', 'approved', 'verified', 1)", [$stu2Id, $topB, $lecId]);
$regB = (int)$pdo->lastInsertId();

// Both try to book the exact same room and date/time
$conflictRoom = 'Phòng Hội đồng 301 ' . $uniqueSuffix;
$conflictDate = (new DateTimeImmutable('+' . random_int(100, 600) . ' days 09:00:00'))->format('Y-m-d H:i:s');

$adminActorId = 1;
$rolesPayload = var_export(['secretary', 'admin'], true);
$membersPayload = var_export([
    ['lecturer_id' => $cou1, 'role' => 'Chủ tịch'],
    ['lecturer_id' => $cou2, 'role' => 'Thư ký'],
    ['lecturer_id' => $deanId, 'role' => 'Phản biện']
], true);

$schedWorkerA = "require '{$dbBootstrap}'; \$payload = ['registration_id' => {$regA}, 'defense_date' => '{$conflictDate}', 'location' => '{$conflictRoom}', 'members' => {$membersPayload}]; \$r = \\SmartThesis\\Modules\\Defense\\Presentation\\DefenseBridge::scheduleDefense(\$payload, {$adminActorId}, {$rolesPayload}); echo json_encode(\$r->toArray()); exit(\$r->isSuccess() ? 0 : 1);";
$schedWorkerB = "require '{$dbBootstrap}'; \$payload = ['registration_id' => {$regB}, 'defense_date' => '{$conflictDate}', 'location' => '{$conflictRoom}', 'members' => {$membersPayload}]; \$r = \\SmartThesis\\Modules\\Defense\\Presentation\\DefenseBridge::scheduleDefense(\$payload, {$adminActorId}, {$rolesPayload}); echo json_encode(\$r->toArray()); exit(\$r->isSuccess() ? 0 : 1);";

$race3Results = runConcurrentWorkers([$schedWorkerA, $schedWorkerB]);

$schedSuccess = 0;
$schedConflict = 0;
foreach ($race3Results as $res) {
    if ($res['exitCode'] === 0 && ($res['json']['success'] ?? false)) {
        $schedSuccess++;
    } else {
        $schedConflict++;
        // Verify conflict error mentions INV-DEF-04 or room conflict or advisory lock
        $msg = $res['json']['message'] ?? $res['stdout'] ?? '';
        assertRace(
            str_contains($msg, 'INV-DEF-04') || str_contains($msg, 'lịch') || str_contains($msg, 'tiến trình lập lịch'),
            "Race 3: Conflict message properly identifies collision/lock",
            $msg
        );
    }
}

assertRace($schedSuccess === 1, "Race 3b: Exactly one defense schedule succeeds in claiming the room and timeslot");
assertRace($schedConflict === 1, "Race 3c: Competing schedule is rejected due to room conflict invariant");


// =========================================================================
// TEST 4: Double Grade Finalization Race (Idempotency & Lock Protection)
// =========================================================================
echo "\n--- TEST 4: Double Grade Finalization Race ---\n";

// Determine which registration succeeded in getting scheduled for defense in Race 3
$winningRegRow = $db->fetchOne("SELECT registration_id FROM defenses WHERE registration_id IN (?, ?)", [$regA, $regB]);
$race4RegId = $winningRegRow ? (int)$winningRegRow['registration_id'] : 0;
if ($race4RegId === 0) {
    DefenseBridge::scheduleDefense([
        'registration_id' => $regA,
        'defense_date' => (new DateTimeImmutable('+200 days 09:00:00'))->format('Y-m-d H:i:s'),
        'location' => 'Phòng Hội đồng 301 Fallback ' . $uniqueSuffix,
        'members' => [
            ['lecturer_id' => $cou1, 'role' => 'Chủ tịch'],
            ['lecturer_id' => $cou2, 'role' => 'Thư ký'],
            ['lecturer_id' => $deanId, 'role' => 'Phản biện']
        ]
    ], $adminActorId, ['admin']);
    $race4RegId = $regA;
}

// Create disposable active Dean specifically for TEST 4 atomic finalization lock check
$db->execute("INSERT INTO users (username, password, full_name, role, department, academic_rank, is_active, account_status) VALUES (?, 'pass', 'TS. Race Dean Finalizer', 'dean', 'CNTT', 'PGS.TS', 1, 'active')", ['race_dean_' . $uniqueSuffix]);
$raceDeanId = (int)$pdo->lastInsertId();

// Record initial grade for the scheduled registration using direct RecordGrade use case (while keeping public bridge retired)
$recordUseCase = new \SmartThesis\Modules\Evaluation\Application\RecordGrade(
    new \SmartThesis\Modules\Evaluation\Infrastructure\SqlGradeRepository($db),
    new \SmartThesis\Modules\Evaluation\Infrastructure\SqlEvaluationTransaction($db),
    new \SmartThesis\Modules\Evaluation\Infrastructure\DefenseCouncilGateway(),
    new \SmartThesis\Modules\Evaluation\Infrastructure\SqlGradeActorGateway($db)
);
$recordUseCase->execute(
    $race4RegId,
    $cou1,
    ['lecturer'],
    0.0, 9.0, 9.0, 9.0, 9.0, 9.0, 9.0,
    'Điểm hội đồng đồng thuận.'
);

$deanRolesPayload = var_export(['dean'], true);
$finalCode = "require '{$dbBootstrap}'; \$db = \\SmartThesis\\Shared\\Infrastructure\\Database\\DatabaseConnection::getInstance(); \$repo = new \\SmartThesis\\Modules\\Evaluation\\Infrastructure\\SqlGradeRepository(\$db); \$uc = new \\SmartThesis\\Modules\\Evaluation\\Application\\FinalizeGrade(\$repo, new \\SmartThesis\\Modules\\Evaluation\\Infrastructure\\SqlEvaluationTransaction(\$db), new \\SmartThesis\\Modules\\Evaluation\\Application\\GradeAuthorization(\$repo, new \\SmartThesis\\Modules\\Evaluation\\Infrastructure\\DefenseCouncilGateway(), new \\SmartThesis\\Modules\\Evaluation\\Infrastructure\\SqlGradeActorGateway(\$db))); \$r = \$uc->execute({$race4RegId}, {$raceDeanId}, {$deanRolesPayload}); echo json_encode(\$r->toArray()); exit(\$r->isSuccess() ? 0 : 1);";
$finalWorker1 = $finalCode;
$finalWorker2 = $finalCode;

$race4Results = runConcurrentWorkers([$finalWorker1, $finalWorker2]);

$isFinalizedInDb = EvaluationBridge::isGradeFinalized($race4RegId);
assertRace($isFinalizedInDb, "Race 4: Grade record is successfully finalized after concurrent finalization calls");

$finalizedRows = (int)$db->fetchOne("SELECT COUNT(*) as cnt FROM grades WHERE registration_id = ?", [$race4RegId])['cnt'];
assertRace($finalizedRows === 1, "Race 4b: Exactly 1 grade record exists without duplicate write corruption");


// =========================================================================
// TEST 5: Password Reset Token Single-Use Race (Locked Atomic Consume)
// =========================================================================
echo "\n--- TEST 5: Password Reset Token Single-Use Race ---\n";

require_once __DIR__ . '/../modules/Identity/Application/PasswordRecoveryService.php';
require_once __DIR__ . '/../modules/Identity/Infrastructure/SqlPasswordResetRepository.php';
require_once __DIR__ . '/../shared/Infrastructure/Security/RateLimiter.php';

require_once __DIR__ . '/../shared/Infrastructure/Security/PasswordHasher.php';
require_once __DIR__ . '/../shared/Infrastructure/Security/PasswordHasherAdapter.php';

$resetRepo = new \SmartThesis\Modules\Identity\Infrastructure\SqlPasswordResetRepository($db);
$rateLimiter = new \SmartThesis\Shared\Infrastructure\Security\RateLimiter(sys_get_temp_dir() . '/rate_limit_race_' . $uniqueSuffix);
$hasher = new \SmartThesis\Shared\Infrastructure\Security\PasswordHasherAdapter();
$recoveryService = new \SmartThesis\Modules\Identity\Application\PasswordRecoveryService(
    $resetRepo,
    $rateLimiter,
    $hasher
);

$testEmail = "reset_race_{$uniqueSuffix}@domain.test";
$db->execute("INSERT INTO users (username, password, full_name, role, email, is_active, account_status) VALUES (?, 'pass', 'SV Password Race', 'student', ?, 1, 'active')", [
    'race_pwd_' . $uniqueSuffix,
    $testEmail
]);

$rawToken = '';
$recoveryService->requestReset($testEmail, '127.0.0.1', 'qa-agent', function (string $raw) use (&$rawToken): void {
    $rawToken = $raw;
});

assertRace(!empty($rawToken), "Race 5: Raw password reset token generated successfully");

$srcDir = dirname(__DIR__);
$rateLimitDir = sys_get_temp_dir() . '/rate_limit_race_' . $uniqueSuffix;
$resetWorker1 = "require '{$dbBootstrap}'; require_once '{$srcDir}/modules/Identity/Application/PasswordRecoveryService.php'; require_once '{$srcDir}/modules/Identity/Infrastructure/SqlPasswordResetRepository.php'; require_once '{$srcDir}/shared/Infrastructure/Security/RateLimiter.php'; require_once '{$srcDir}/shared/Infrastructure/Security/PasswordHasher.php'; require_once '{$srcDir}/shared/Infrastructure/Security/PasswordHasherAdapter.php'; \$db = \\SmartThesis\\Shared\\Infrastructure\\Database\\DatabaseConnection::getInstance(); \$svc = new \\SmartThesis\\Modules\\Identity\\Application\\PasswordRecoveryService(new \\SmartThesis\\Modules\\Identity\\Infrastructure\\SqlPasswordResetRepository(\$db), new \\SmartThesis\\Shared\\Infrastructure\\Security\\RateLimiter('{$rateLimitDir}'), new \\SmartThesis\\Shared\\Infrastructure\\Security\\PasswordHasherAdapter()); \$ok = \$svc->consumeToken('{$rawToken}', 'WinnerPass123!'); echo json_encode(['consumed' => \$ok]); exit(\$ok ? 0 : 1);";
$resetWorker2 = "require '{$dbBootstrap}'; require_once '{$srcDir}/modules/Identity/Application/PasswordRecoveryService.php'; require_once '{$srcDir}/modules/Identity/Infrastructure/SqlPasswordResetRepository.php'; require_once '{$srcDir}/shared/Infrastructure/Security/RateLimiter.php'; require_once '{$srcDir}/shared/Infrastructure/Security/PasswordHasher.php'; require_once '{$srcDir}/shared/Infrastructure/Security/PasswordHasherAdapter.php'; \$db = \\SmartThesis\\Shared\\Infrastructure\\Database\\DatabaseConnection::getInstance(); \$svc = new \\SmartThesis\\Modules\\Identity\\Application\\PasswordRecoveryService(new \\SmartThesis\\Modules\\Identity\\Infrastructure\\SqlPasswordResetRepository(\$db), new \\SmartThesis\\Shared\\Infrastructure\\Security\\RateLimiter('{$rateLimitDir}'), new \\SmartThesis\\Shared\\Infrastructure\\Security\\PasswordHasherAdapter()); \$ok = \$svc->consumeToken('{$rawToken}', 'LoserPass123!'); echo json_encode(['consumed' => \$ok]); exit(\$ok ? 0 : 1);";

$race5Results = runConcurrentWorkers([$resetWorker1, $resetWorker2]);

$consumedWinners = 0;
$consumedLosers = 0;
foreach ($race5Results as $res) {
    if ($res['exitCode'] === 0 && ($res['json']['consumed'] ?? false) === true) {
        $consumedWinners++;
    } else {
        $consumedLosers++;
    }
}

assertRace($consumedWinners === 1, "Race 5b: Exactly one concurrent process succeeds in consuming the reset token");
assertRace($consumedLosers === 1, "Race 5c: Competing process is blocked from double-consuming the same token");

// Verify token is deleted/consumed from password_resets table
$remainingTokens = (int)$db->fetchOne("SELECT COUNT(*) as cnt FROM password_resets WHERE email = ?", [$testEmail])['cnt'];
assertRace($remainingTokens === 0, "Race 5d: Token is completely removed from database after consumption");

echo "\n=========================================================\n";
echo "📊 CONCURRENCY RACE SUMMARY: {$passCount} Passed, {$failCount} Failed\n";
echo "=========================================================\n";

if ($failCount === 0) {
    echo "🎉 ALL CONCURRENCY & RACE CONDITIONS ACCEPTED (PASS)!\n";
    exit(0);
} else {
    echo "❌ CONCURRENCY RACE ACCEPTANCE FAILED!\n";
    exit(1);
}
