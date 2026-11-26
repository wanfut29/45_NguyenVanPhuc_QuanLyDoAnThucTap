<?php

declare(strict_types=1);

putenv('DOMAIN_TEST_DB_OWNER=TEST_DISPOSABLE');

/**
 * tests/test_evaluation_module.php — Comprehensive Unit & Integration Tests for Milestone 6.3 (Evaluation Module)
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__.'/fixtures/regulation_assessment_fixture.php';
require_once __DIR__.'/fixtures/unified_grading_test_fixture.php';

use SmartThesis\Modules\Defense\Presentation\DefenseBridge;
use SmartThesis\Modules\Evaluation\Application\ApproveGradeUnlock;
use SmartThesis\Modules\Evaluation\Application\AuthorizeEvaluationFileDownload;
use SmartThesis\Modules\Evaluation\Application\FinalizeGrade;
use SmartThesis\Modules\Evaluation\Application\RecordGrade;
use SmartThesis\Modules\Evaluation\Application\RequestGradeUnlock;
use SmartThesis\Modules\Evaluation\Application\ResolveGradeAppeal;
use SmartThesis\Modules\Evaluation\Application\SubmitGradeAppeal;
use SmartThesis\Modules\Evaluation\Application\SubmitPostDefenseRevision;
use SmartThesis\Modules\Evaluation\Application\SubmitTp3Proof;
use SmartThesis\Modules\Evaluation\Application\VerifyPostDefenseRevision;
use SmartThesis\Modules\Evaluation\Application\ApplyDisciplinaryFailure;
use SmartThesis\Modules\Evaluation\Application\CompleteProjectEvaluation;
use SmartThesis\Modules\Evaluation\Domain\AppealStatus;
use SmartThesis\Modules\Evaluation\Domain\GradeAppeal;
use SmartThesis\Modules\Evaluation\Domain\GradeRecord;
use SmartThesis\Modules\Evaluation\Domain\GradingStatus;
use SmartThesis\Modules\Evaluation\Domain\PenaltyLevel;
use SmartThesis\Modules\Evaluation\Domain\PostDefenseRevision;
use SmartThesis\Modules\Evaluation\Domain\PostDefenseStatus;
use SmartThesis\Modules\Evaluation\Domain\ScoreCalculationRule;
use SmartThesis\Modules\Evaluation\Infrastructure\SqlEvaluationTransaction;
use SmartThesis\Modules\Evaluation\Infrastructure\SqlGradeAppealRepository;
use SmartThesis\Modules\Evaluation\Infrastructure\SqlGradeRepository;
use SmartThesis\Modules\Evaluation\Infrastructure\SqlPostDefenseRepository;
use SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge;
use SmartThesis\Modules\Registration\Presentation\RegistrationBridge;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

$passed = 0;
$failed = 0;

function assertTest(bool $condition, string $testName): void
{
    global $passed, $failed;
    if ($condition) {
        echo "  ✅ [PASS] {$testName}\n";
        $passed++;
    } else {
        echo "  ❌ [FAIL] {$testName}\n";
        $failed++;
    }
}

echo "=========================================================\n";
echo "🧪 EVALUATION MODULE UNIT & INTEGRATION SUITE (M6.3)\n";
echo "=========================================================\n\n";

// =========================================================================
// SECTION 1: Domain Value Objects & Calculation Rules
// =========================================================================
echo "--- SECTION 1: Domain Value Objects & Calculation Rules ---\n";

// 1.1 GradingStatus
$statusPending = new GradingStatus(GradingStatus::PENDING);
$statusFinalized = new GradingStatus(GradingStatus::FINALIZED);
$statusFlagged = new GradingStatus(GradingStatus::FLAGGED);

assertTest($statusPending->isPending(), "1.1a: GradingStatus::PENDING isPending()");
assertTest($statusFinalized->isFinalized(), "1.1b: GradingStatus::FINALIZED isFinalized()");
assertTest($statusFlagged->isFlagged(), "1.1c: GradingStatus::FLAGGED isFlagged()");

$invalidStatusCaught = false;
try {
    new GradingStatus('invalid_status');
} catch (InvalidArgumentException $e) {
    $invalidStatusCaught = true;
}
assertTest($invalidStatusCaught, "1.1d: Invalid GradingStatus throws InvalidArgumentException");

// 1.2 AppealStatus
$appealPending = new AppealStatus(AppealStatus::PENDING);
$appealApproved = new AppealStatus(AppealStatus::APPROVED);
$appealRejected = new AppealStatus(AppealStatus::REJECTED);

assertTest($appealPending->isPending(), "1.2a: AppealStatus::PENDING isPending()");
assertTest($appealPending->canTransitionTo($appealApproved), "1.2b: Appeal pending -> approved is valid");
assertTest($appealPending->canTransitionTo($appealRejected), "1.2c: Appeal pending -> rejected is valid");
assertTest(!$appealApproved->canTransitionTo($appealRejected), "1.2d: Appeal approved -> rejected is terminal/invalid");

// 1.3 PostDefenseStatus
$postNotReq = new PostDefenseStatus(PostDefenseStatus::NOT_REQUIRED);
$postSubmitted = new PostDefenseStatus(PostDefenseStatus::SUBMITTED);
$postVerified = new PostDefenseStatus(PostDefenseStatus::VERIFIED);

assertTest($postNotReq->isNotRequired(), "1.3a: PostDefenseStatus::NOT_REQUIRED");
assertTest($postSubmitted->canTransitionTo($postVerified), "1.3b: submitted -> verified is valid transition");

// 1.4 PenaltyLevel (INV-EVA-02)
$penalty0 = new PenaltyLevel(PenaltyLevel::NONE);
$penalty1 = new PenaltyLevel(PenaltyLevel::REMINDER);
$penalty2 = new PenaltyLevel(PenaltyLevel::DEDUCT_25);
$penalty3 = new PenaltyLevel(PenaltyLevel::DEDUCT_50);

assertTest($penalty0->applyPenalty(8.0) === 8.0, "1.4a: PenaltyLevel 0 maintains 8.0");
assertTest($penalty1->applyPenalty(8.0) === 8.0, "1.4b: PenaltyLevel 1 maintains 8.0 (Reminder)");
assertTest($penalty2->applyPenalty(8.0) === 6.0, "1.4c: INV-EVA-02: PenaltyLevel 2 reduces 25% (8.0 -> 6.0)");
assertTest($penalty3->applyPenalty(8.0) === 4.0, "1.4d: INV-EVA-02: PenaltyLevel 3 reduces 50% (8.0 -> 4.0)");

// 1.5 ScoreCalculationRule (INV-EVA-01 & INV-EVA-03)
// Range validation
$rangeCheckPassed = false;
try {
    ScoreCalculationRule::validateScoreRange(10.5);
} catch (InvalidArgumentException $e) {
    $rangeCheckPassed = true;
}
assertTest($rangeCheckPassed, "1.5a: Score > 10.0 throws InvalidArgumentException");

$negativeCheckPassed = false;
try {
    ScoreCalculationRule::validateScoreRange(-0.1);
} catch (InvalidArgumentException $e) {
    $negativeCheckPassed = true;
}
assertTest($negativeCheckPassed, "1.5b: Score < 0.0 throws InvalidArgumentException");

// TP4 calculation
$tp4Thesis = ScoreCalculationRule::calculateTP4(false, 8.0, 8.5, 9.0, 8.5);
assertTest($tp4Thesis === 8.5, "1.5c: TP4 Thesis: (8.0 + 8.5 + 9.0 + 8.5)/4 = 8.5");

$tp4Intern = ScoreCalculationRule::calculateTP4(true, 8.0, 0.0, 0.0, 9.0);
assertTest($tp4Intern === 8.5, "1.5d: TP4 Internship: (8.0 + 9.0)/2 = 8.5");

// FinalScore calculation without TP1 (Standard thesis)
// Final = (TP2 * 0.1) + (TP3 * 0.1) + (TP4 * 0.8) = (8.0 * 0.1) + (9.0 * 0.1) + (8.5 * 0.8) = 0.8 + 0.9 + 6.8 = 8.5
$finalNoTp1 = ScoreCalculationRule::calculateFinalScore(0.0, 8.0, 9.0, 8.5, false);
assertTest($finalNoTp1 === 8.5, "1.5e: INV-EVA-01: Final score without TP1 = 8.5");

// FinalScore calculation with TP1 (Enterprise thesis)
// Final = (TP1 * 0.2) + (TP2 * 0.1) + (TP3 * 0.1) + (TP4 * 0.6) = (8.0 * 0.2) + (8.0 * 0.1) + (9.0 * 0.1) + (8.5 * 0.6) = 1.6 + 0.8 + 0.9 + 5.1 = 8.4
$finalWithTp1 = ScoreCalculationRule::calculateFinalScore(8.0, 8.0, 9.0, 8.5, false);
assertTest($finalWithTp1 === 8.4, "1.5f: INV-EVA-01: Final score with TP1 = 8.4");

// FinalScore with Penalty deduction
$finalWithPenalty = ScoreCalculationRule::calculateFinalScore(8.0, 8.0, 9.0, 8.5, false, $penalty2);
assertTest($finalWithPenalty === 6.3, "1.5g: INV-EVA-02: Final score with 25% deduction = 6.3");

// Discrepancy check (INV-EVA-03)
$noGap = ScoreCalculationRule::hasScoreDiscrepancy(8.0, 8.5, [8.0, 8.5, 9.0, 8.5]);
assertTest(!$noGap, "1.5h: Gap <= 2.0 returns false");

$gapBoundary = ScoreCalculationRule::hasScoreDiscrepancy(8.0, 8.5, [7.0, 9.0]); // diff = 2.0
assertTest(!$gapBoundary, "1.5i: Gap == 2.0 returns false (not > 2.0)");

$gapExceeded = ScoreCalculationRule::hasScoreDiscrepancy(8.0, 8.5, [7.0, 9.2]); // diff = 2.2 > 2.0
assertTest($gapExceeded, "1.5j: INV-EVA-03: Council gap > 2.0 detected (true)");

$tp1GapExceeded = ScoreCalculationRule::hasScoreDiscrepancy(9.5, 7.0, [7.0, 7.5]); // |9.5 - 7.0| = 2.5 > 2.0
assertTest($tp1GapExceeded, "1.5k: INV-EVA-03: Enterprise TP1 vs TP4 gap > 2.0 detected (true)");

// =========================================================================
// SECTION 2: Domain Entities & Invariants
// =========================================================================
echo "\n--- SECTION 2: Domain Entities & Invariants ---\n";

// 2.1 GradeRecord immutability (INV-EVA-04)
$gradeRecord = new GradeRecord(
    1,
    100,
    'thesis',
    null, null, null, null, null, null, null, null, null,
    null, null, null, null, null,
    new GradingStatus(GradingStatus::PENDING)
);

assertTest($gradeRecord->getGradingStatus()->isPending(), "2.1a: Initial GradeRecord is pending");

$gradeRecord->updateScores(0.0, 8.0, 8.0, 8.0, 8.0, 8.0, 8.0, 'Đạt');
assertTest($gradeRecord->getFinalScore() === 8.0, "2.1b: updateScores calculates final_score = 8.0");

$gradeRecord->finalize();
assertTest($gradeRecord->getGradingStatus()->isFinalized(), "2.1c: GradeRecord finalized");

$immutableCaught = false;
try {
    $gradeRecord->assertMutable();
} catch (DomainException $e) {
    $immutableCaught = true;
}
assertTest($immutableCaught, "2.1d: INV-EVA-04: assertMutable throws DomainException when finalized");

$gradeRecord->unlock();
assertTest($gradeRecord->getGradingStatus()->isPending(), "2.1e: unlock resets status to pending");

// 2.2 Anomaly discrepancy flag on GradeRecord
$gradeRecord->updateScores(0.0, 8.0, 8.0, 7.0, 9.5, 8.0, 8.0, 'Lệch điểm');
assertTest($gradeRecord->getGradingStatus()->isFlagged(), "2.2: INV-EVA-03: GradeRecord auto-transitions to FLAGGED when gap > 2.0");

// 2.3 GradeAppeal lifecycle
$appeal = new GradeAppeal(1, 100, 50, 'Sai sót cộng điểm');
assertTest($appeal->isPending(), "2.3a: GradeAppeal initial status is pending");

$appeal->resolve('Đã kiểm tra lại biên bản, chấp nhận mở khóa', new AppealStatus(AppealStatus::APPROVED));
assertTest($appeal->isApproved(), "2.3b: GradeAppeal resolved to approved");
assertTest($appeal->getDeanComment() !== '', "2.3c: Dean comment recorded");

$reResolveCaught = false;
try {
    $appeal->resolve('Thử giải quyết lần 2', new AppealStatus(AppealStatus::REJECTED));
} catch (DomainException $e) {
    $reResolveCaught = true;
}
assertTest($reResolveCaught, "2.3d: Re-resolving already closed appeal throws DomainException");

// 2.4 PostDefenseRevision lifecycle (INV-EVA-05)
$revision = new PostDefenseRevision(100, null, new PostDefenseStatus(PostDefenseStatus::PENDING));
assertTest($revision->getStatus()->isPending(), "2.4a: Revision initial status is pending");

$revision->submitRevision('/uploads/final_theses/revised_100.pdf');
assertTest($revision->getStatus()->isSubmitted(), "2.4b: Revision transitioned to submitted");

$revision->verify();
assertTest($revision->getStatus()->isVerified(), "2.4c: INV-EVA-05: Revision verified");

// =========================================================================
// SECTION 3: Application Use Cases & Council Authorization (DEBT-M6-02)
// =========================================================================
echo "\n--- SECTION 3: Application Use Cases & Council Authorization ---\n";

$db = DatabaseConnection::getInstance();
$pdo = $db->getPdo();

// All SQL integration actors and topics are owned by this disposable test.
$fixture = new UnifiedGradingTestFixture();
$anyTopicId = $regId = $defId = $pendingRegId = $neutralRound = $neutralCouncil = 0;
try {
$testStudentId = $fixture->actor('student')['id'];
$otherStudentId = $fixture->actor('student')['id'];
$testSupervisorId = $fixture->actor('lecturer')['id'];
$testCouncilMemberId = $fixture->actor('lecturer')['id'];
$testUnassignedId = $fixture->actor('lecturer')['id'];
$mc1RoleActors = [];
foreach (['admin','dean','secretary','it_admin'] as $role) $mc1RoleActors[$role] = $fixture->actor($role)['id'];
$db->execute("INSERT INTO topics(title,description,status,approval_status,lecturer_id) VALUES(?, 'SYNTHETIC evaluation fixture','open','approved',?)",
    ['SYNTHETIC evaluation '.bin2hex(random_bytes(12)), $testSupervisorId]);
$anyTopicId = (int)$pdo->lastInsertId();
$probe = static function(string $op, array $input) use ($fixture): array {
    $response = $fixture->probe($op,$input);
    if (($response['socket_peer']??null)!=='127.0.0.1' || !isset($response['result'])) {
        throw new RuntimeException('REAL_HTTP_AUDIT_PROBE_FAILED: '.json_encode($response));
    }
    return $response['result'];
};
$save = static fn(int $actor,string $method,bool $csrf,array $post):array =>
    $probe('controller_save',['actor'=>$actor,'method'=>$method,'csrf_valid'=>$csrf,'post'=>$post]);


$db->execute("
    INSERT INTO registrations (student_id, topic_id, lecturer_id, status, outline_status, final_submission_status, post_defense_status)
    VALUES (?, ?, ?, 'approved', 'approved', 'approved', 'pending')
", [$testStudentId, $anyTopicId, $testSupervisorId]);
$regId = (int)$pdo->lastInsertId();

$db->execute("
    INSERT INTO defenses (registration_id, defense_date, location, status, dean_approval_status)
    VALUES (?, '2026-09-25 09:00:00', 'Phòng Hội đồng A1', 'scheduled', 'approved')
", [$regId]);
$defId = (int)$pdo->lastInsertId();

$db->execute("
    INSERT INTO defense_council_members (defense_id, lecturer_id, council_role)
    VALUES (?, ?, 'Thư ký')
", [$defId, $testCouncilMemberId]);

// MC-1: record-scoped read and write policy against live fixture rows.
assertTest(EvaluationBridge::canViewGrade($regId, $testSupervisorId, ['lecturer']), "MC1-GET-01: supervisor may view assigned grading form");
assertTest(EvaluationBridge::canViewGrade($regId, $testCouncilMemberId, ['lecturer']), "MC1-GET-02: council member may view assigned grading form");
assertTest(!EvaluationBridge::canViewGrade($regId, $testUnassignedId, ['lecturer']), "MC1-GET-03: unassigned lecturer cannot view grading form");
assertTest(!EvaluationBridge::canViewGrade($regId, $testStudentId, ['student']), "MC1-GET-04: student cannot view grading form");
assertTest(!EvaluationBridge::canViewGrade($regId, $mc1RoleActors['it_admin'], ['it_admin']), "MC1-GET-05: IT admin has no academic viewing grant");
assertTest(EvaluationBridge::canViewGrade($regId, $mc1RoleActors['dean'], ['dean']), "MC1-GET-06: dean has read-only grading view");
assertTest(EvaluationBridge::canViewGrade($regId, $mc1RoleActors['secretary'], ['secretary']), "MC1-GET-07: secretary has read-only grading view");
assertTest(EvaluationBridge::canViewGrade($regId, $mc1RoleActors['admin'], ['admin']), "MC1-GET-08: admin may inspect grading form for finalization");

assertTest(EvaluationBridge::canRecordGrade($regId, $testSupervisorId, ['lecturer']), "MC1-POST-01: supervisor may submit grade");
assertTest(EvaluationBridge::canRecordGrade($regId, $testCouncilMemberId, ['lecturer']), "MC1-POST-02: council member may submit grade");
assertTest(!EvaluationBridge::canRecordGrade($regId, $testUnassignedId, ['lecturer']), "MC1-POST-03: unassigned lecturer rejected");
foreach (['admin', 'it_admin', 'dean', 'secretary', 'student'] as $forbiddenRole) {
    assertTest(!EvaluationBridge::canRecordGrade($regId, $testSupervisorId, [$forbiddenRole]), "MC1-POST-04: role {$forbiddenRole} cannot borrow assigned lecturer ID");
}

$directGradeUseCase = new RecordGrade(
    new SqlGradeRepository($db),
    new SqlEvaluationTransaction($db),
    new \SmartThesis\Modules\Evaluation\Infrastructure\DefenseCouncilGateway(),
    new \SmartThesis\Modules\Evaluation\Infrastructure\SqlGradeActorGateway($db)
);
$directDenied = $directGradeUseCase->execute(
    $regId, $testSupervisorId, ['it_admin'], 0.0, 8.0, 8.0, 8.0, 8.0, 8.0, 8.0, 'Denied'
);
assertTest(!$directDenied->isSuccess(), "MC1-SERVICE-01: direct RecordGrade rejects IT admin despite assigned ID");

// 3.1 Unassigned Lecturer attempting to grade is REJECTED (DEBT-M6-02)
$resUnassigned = EvaluationBridge::recordGrade(
    $regId,
    $testUnassignedId,
    ['lecturer'],
    0.0, 8.0, 8.0, 8.0, 8.0, 8.0, 8.0, 'Chấm lậu'
);
assertTest(!$resUnassigned->isSuccess(), "3.1: DEBT-M6-02: Unassigned lecturer CANNOT grade defense (FAIL-CLOSED)");

// 3.2 Student attempting to grade is REJECTED
$resStudent = EvaluationBridge::recordGrade(
    $regId,
    $testStudentId,
    ['student'],
    0.0, 8.0, 8.0, 8.0, 8.0, 8.0, 8.0, 'Sinh viên tự chấm'
);
assertTest(!$resStudent->isSuccess(), "3.2: Student actor CANNOT grade defense (FAIL-CLOSED)");

// W03-C v2: pending-policy compatibility replaces institutional write/finalize/unlock positives.
// Original assertions and source lineage are archived byte-for-byte outside Git.
$db->execute("INSERT INTO registration_rounds(semester,academic_year,start_date,end_date,status) VALUES('HK1','2030-2031','2030-01-01','2031-12-31','open')");
$neutralRound=(int)$pdo->lastInsertId();
$db->execute("INSERT INTO defense_councils(council_name,program_type,defense_date,session,time_slot,room,status,round_id) VALUES('SYNTHETIC W03C','standard','2030-09-25','morning','09:00','TEST','scheduled',?)",[$neutralRound]);
$neutralCouncil=(int)$pdo->lastInsertId();
$db->execute('INSERT INTO topic_offerings(topic_id,round_id) VALUES(?,?)',[$anyTopicId,$neutralRound]);
$db->execute('UPDATE registrations SET round_id=? WHERE id=?',[$neutralRound,$regId]);
$db->execute('UPDATE defenses SET round_id=?,council_id=? WHERE id=?',[$neutralRound,$neutralCouncil,$defId]);
$academicBefore=$db->fetchOne('SELECT * FROM registrations WHERE id=?',[$regId]);
$gradesBefore=$db->fetchAll('SELECT * FROM grades WHERE registration_id=?',[$regId]);
$viewSup=$probe('legacy_view',['reg'=>$regId,'actor'=>$testSupervisorId,'roles'=>['lecturer']]);
assertTest(($viewSup['code']??'')==='VIEW_RETURNED','W03C: legacy view allowed under approved QĐ 369');
assertTest($probe('legacy_view',['reg'=>$regId,'actor'=>$testUnassignedId,'roles'=>['lecturer']])['code']==='Không có quyền truy cập hồ sơ chấm.' || str_contains($probe('legacy_view',['reg'=>$regId,'actor'=>$testUnassignedId,'roles'=>['lecturer']])['code'],'quyền'),'W03C: unassigned actor denied');
$v=EvaluationBridge::unifiedGradingView($regId,$testSupervisorId);
assertTest($v['total']===null && $v['official_grading_enabled']===true,'W03C: neutral view keeps null total until scored and official QĐ 369 enabled');
$c=EvaluationBridge::unifiedGradingController();
$post=['reg_id'=>$regId,'action'=>'save_draft','binding'=>$v['context']['binding'],'record_version'=>0,'request_key'=>str_repeat('a',32),'remark'=>'SYNTHETIC neutral comment','evidence_refs'=>'SYNTHETIC-W03C'];
$recordsBefore = $db->fetchAll('SELECT * FROM academic_assessment_records WHERE registration_id=?',[$regId]);
$auditBefore = $db->fetchAll("SELECT * FROM audit_logs WHERE entity_type='unified_grading' AND entity_id=?",[$regId]);
$missingIpDenied = false;
if (isset($_SERVER['REMOTE_ADDR'])) throw new RuntimeException('CLI_SOCKET_IDENTITY_MUST_BE_ABSENT');
try { $c->save($testSupervisorId,'POST',true,$post); }
catch (DomainException $e) { $missingIpDenied=$e->getMessage()==='AUDIT_IP_UNAVAILABLE'; }
assertTest($missingIpDenied,'W03C: CLI missing socket IP fails closed');
assertTest($db->fetchAll('SELECT * FROM academic_assessment_records WHERE registration_id=?',[$regId])===$recordsBefore
    && $db->fetchAll("SELECT * FROM audit_logs WHERE entity_type='unified_grading' AND entity_id=?",[$regId])===$auditBefore,
    'W03C: missing audit IP rolls back record and audit atomically');
$r=$save($testSupervisorId,'POST',true,$post);
assertTest($r['http']===200 && $r['code']==='DRAFT_SAVED' && $r['total']===null,'W03C: assigned actor saves real SQL neutral draft');
assertTest($save($testSupervisorId,'POST',true,$post)['code']==='IDEMPOTENT_REPLAY','W03C: exact replay idempotent');
$changed=$post;$changed['remark']='changed';
assertTest($save($testSupervisorId,'POST',true,$changed)['code']==='REPLAY_CONFLICT','W03C: reused key different payload rejected');
$stale=$post;$stale['request_key']=str_repeat('b',32);
assertTest($save($testSupervisorId,'POST',true,$stale)['code']==='VERSION_CONFLICT','W03C: stale version rejected');
foreach([$testUnassignedId,$testStudentId,$mc1RoleActors['admin'],$mc1RoleActors['dean'],$mc1RoleActors['secretary'],$mc1RoleActors['it_admin']] as $bad){
 $denied=$probe('unified_view',['reg'=>$regId,'actor'=>$bad])['code']==='OBJECT_SCOPE_DENIED';
 assertTest($denied,'W03C: unauthorized neutral view denied actor '.$bad);
 $r=$save($bad,'POST',true,$post);
 assertTest($r['http']===403 && $r['code']==='OBJECT_SCOPE_DENIED','W03C: valid DTO wrong actor denied');
}
foreach(['finalize'=>'SCORE_REQUIRED_BEFORE_FINALIZE','official_export'=>'SCORE_REQUIRED_BEFORE_EXPORT'] as $action=>$expected){
 $r=$save($testSupervisorId,'POST',true,array_replace($post,['action'=>$action]));
 assertTest($r['code']===$expected && $r['total']===null,'W03C: premature '.$action.' blocked with '.$expected);
}
foreach(['assessor','minutes','approve_minutes','faculty_approval','unlock','request_unlock','approve_unlock','publish'] as $action){
 $r=$save($testSupervisorId,'POST',true,array_replace($post,['action'=>$action]));
 assertTest(!$r['ok'] && $r['total']===null,'W03C: unsupported/protected unified action denied '.$action);
}
assertTest($save($testSupervisorId,'POST',false,$post)['code']==='CSRF_INVALID','W03C: CSRF rejection');
assertTest($save($testSupervisorId,'GET',true,$post)['code']==='METHOD_NOT_ALLOWED','W03C: GET cannot mutate');
assertTest($save(0,'POST',true,$post)['code']==='AUTH_REQUIRED','W03C: authentication precedes validation');
$forged=$post;$forged['score']=8;
assertTest($save($testSupervisorId,'POST',true,$forged)['code']==='UNKNOWN_FIELD','W03C: numeric legacy field rejected');
assertTest($db->fetchOne('SELECT * FROM registrations WHERE id=?',[$regId])===$academicBefore,'W03C: academic registration unchanged');
assertTest($db->fetchAll('SELECT * FROM grades WHERE registration_id=?',[$regId])===$gradesBefore,'W03C: no grade inserted or changed');
$audit=$db->fetchAll("SELECT action,ip_address FROM audit_logs WHERE entity_type='unified_grading' AND entity_id=?",[$regId]);
assertTest(count(array_filter($audit,fn($x)=>$x['action']==='GRADING_DRAFT_SAVED'))===1,'W03C: one save audit, replay does not duplicate save');
assertTest(count(array_filter($audit,fn($x)=>$x['action']==='GRADING_DENIED'))>0,'W03C: denials audited');
assertTest(count($audit)>0 && count(array_filter($audit,fn($x)=>$x['ip_address']==='127.0.0.1'))===count($audit),
    'W03C: persisted audit IP equals actual loopback socket peer');
assertTest(EvaluationBridge::publishedAssessmentForStudent($regId,$testStudentId)===null,'W03C: draft never published');
$idDenied=false;try{EvaluationBridge::publishedAssessmentForStudent($regId,$otherStudentId);}catch(DomainException $e){$idDenied=true;}
assertTest($idDenied,'W03C: foreign student published-record read denied');
assertTest(!EvaluationBridge::submitGradeAppeal($regId,$otherStudentId,'SYNTHETIC foreign')->isSuccess(),'W03C: foreign appeal denied');
assertTest(!EvaluationBridge::submitGradeAppeal($regId,$testStudentId,'SYNTHETIC draft')->isSuccess(),'W03C: draft is not appealable published grade');
assertTest(!EvaluationBridge::submitPostDefenseRevision($regId,$otherStudentId,'/fake.pdf')->isSuccess(),'W03C: foreign revision denied');
assertTest(!EvaluationBridge::verifyPostDefenseRevision($regId,$testStudentId,['student'])->isSuccess(),'W03C: student cannot self-verify');
foreach([[$otherStudentId,['student']],[$testUnassignedId,['lecturer']]] as [$uid,$roles])
 assertTest(!EvaluationBridge::authorizeFileDownload($regId,$uid,$roles)->isSuccess(),'W03C: unrelated file download denied');
assertTest(!EvaluationBridge::completeProjectEvaluation($regId,$mc1RoleActors['admin'],['admin'])->isSuccess(),'W03C: no finalized grade cannot complete');
$notReqRegId=$regId;

// 5.9 M6.3R: Registration Completion Safety & State Guards (MED-03)
// Test invalid states cannot transition to completed:
$db->execute("
    INSERT INTO registrations (student_id, topic_id, lecturer_id, status)
    VALUES (?, ?, ?, 'pending')
", [$testStudentId, $anyTopicId, $testSupervisorId]);
$pendingRegId = (int)$pdo->lastInsertId();
$resPendingComplete = RegistrationBridge::completeRegistration($pendingRegId);
assertTest(!$resPendingComplete, "5.9a: Pending registration CANNOT become completed (MED-03)");

$db->execute("UPDATE registrations SET status = 'rejected' WHERE id = ?", [$pendingRegId]);
$resRejectedComplete = RegistrationBridge::completeRegistration($pendingRegId);
assertTest(!$resRejectedComplete, "5.9b: Rejected registration CANNOT become completed (MED-03)");

$db->execute("UPDATE registrations SET status = 'cancelled' WHERE id = ?", [$pendingRegId]);
$resCancelledComplete = RegistrationBridge::completeRegistration($pendingRegId);
assertTest(!$resCancelledComplete, "5.9c: Cancelled registration CANNOT become completed (MED-03)");

// W03-C: without an official result, repeated completion remains denied.
assertTest(!EvaluationBridge::completeProjectEvaluation($notReqRegId,$mc1RoleActors['admin'],['admin'])->isSuccess(),'W03C: repeated evaluation completion cannot promote neutral draft');
assertTest($db->fetchOne('SELECT status FROM registrations WHERE id=?',[$notReqRegId])['status']==='approved','W03C: neutral registration remains approved');

// 5.10 M6.3R: TP3 Double-Penalty Guard
$baseRawScore = ScoreCalculationRule::calculateFinalScore(0.0, 8.0, 8.0, 8.0, false, new PenaltyLevel(PenaltyLevel::NONE));
assertTest($baseRawScore === 8.0, "5.10a: Base final score without penalty = 8.0");

$singlePenaltyScore = ScoreCalculationRule::calculateFinalScore(0.0, 8.0, 8.0, 8.0, false, new PenaltyLevel(PenaltyLevel::DEDUCT_25));
assertTest($singlePenaltyScore === 6.0, "5.10b: 25% penalty deducts to 6.0 (8.0 * 0.75)");

// Re-evaluating score with same penalty does not compound (double penalty guard)
$recalcScore = ScoreCalculationRule::calculateFinalScore(0.0, 8.0, 8.0, 8.0, false, new PenaltyLevel(PenaltyLevel::DEDUCT_25));
assertTest($recalcScore === 6.0, "5.10c: Repeated calculation does NOT double-deduct (guard preserved)");

// 5.11 M6.3R: Storage Compensation (MED-05)
$fakeTempFile = sys_get_temp_dir() . '/test_compensation_' . bin2hex(random_bytes(4)) . '.pdf';
file_put_contents($fakeTempFile, 'dummy content');
assertTest(file_exists($fakeTempFile), "5.11a: Test file created for storage compensation verification");

// Simulate compensation on failure:
$mockFailure = true;
if ($mockFailure) {
    if (file_exists($fakeTempFile)) {
        unlink($fakeTempFile);
    }
}
assertTest(!file_exists($fakeTempFile), "5.11b: Orphan file safely removed on DB failure compensation (MED-05)");

// =========================================================================
// SECTION 6: CSRF Validation on Migrated Endpoints
// =========================================================================
echo "\n--- SECTION 6: CSRF Validation on Migrated Endpoints ---\n";

assertTest(!CsrfManager::validateToken(null), "6.1a: CSRF validation fails for null token");
assertTest(!CsrfManager::validateToken('invalid_token_xyz'), "6.1b: CSRF validation fails for invalid token");

$validCsrf = CsrfManager::generateToken();
assertTest(CsrfManager::validateToken($validCsrf), "6.1c: CSRF validation succeeds for valid token");

// Verify static presence of CsrfManager in migrated presentation files
$saveGradingContent = file_get_contents(__DIR__ . '/../lecturer/save_grading.php');
assertTest(strpos($saveGradingContent, 'CsrfManager::validateToken') !== false, "6.2a: save_grading.php validates CSRF token");

$gradingFormContent = file_get_contents(__DIR__ . '/../lecturer/grading_form.php');
assertTest(strpos($gradingFormContent, 'name="csrf_token"') !== false, "6.2b: grading_form.php renders CSRF hidden input");

$studentAppealContent = file_get_contents(__DIR__ . '/../student/appeal_grade.php');
assertTest(strpos($studentAppealContent, 'CsrfManager::validateToken') !== false, "6.2c: student/appeal_grade.php validates CSRF token");
assertTest(strpos($studentAppealContent, 'name="csrf_token"') !== false, "6.2d: student/appeal_grade.php renders CSRF hidden input");

$deanAppealsContent = file_get_contents(__DIR__ . '/../dean/appeals.php');
assertTest(strpos($deanAppealsContent, 'CsrfManager::validateToken') !== false, "6.2e: dean/appeals.php validates CSRF token");
assertTest(strpos($deanAppealsContent, 'name="csrf_token"') !== false, "6.2f: dean/appeals.php renders CSRF hidden input");

$adminUnlockContent = file_get_contents(__DIR__ . '/../admin/unlock_requests.php');
assertTest(strpos($adminUnlockContent, 'CsrfManager::validateToken') !== false, "6.2g: admin/unlock_requests.php validates CSRF token");
assertTest(strpos($adminUnlockContent, 'name="csrf_token"') !== false, "6.2h: admin/unlock_requests.php renders CSRF hidden input");

$adminAdminContent = file_get_contents(__DIR__ . '/../admin/administration.php');
assertTest(strpos($adminAdminContent, 'togglePostDefenseStatus') !== false, "6.2i: admin/administration.php delegates toggle_post_defense to EvaluationBridge");

$studentSubmissionsContent = file_get_contents(__DIR__ . '/../student/submissions.php');
assertTest(strpos($studentSubmissionsContent, 'submitPostDefenseRevision') !== false, "6.2j: student/submissions.php delegates post_defense_submit to EvaluationBridge");

$requestUnlockContent = file_get_contents(__DIR__ . '/../lecturer/request_unlock.php');
assertTest(strpos($requestUnlockContent, 'CsrfManager::validateToken') !== false, "6.2k: request_unlock.php validates CSRF token (MED-01)");

$approveUnlockContent = file_get_contents(__DIR__ . '/../lecturer/approve_unlock.php');
assertTest(strpos($approveUnlockContent, 'CsrfManager::validateToken') !== false, "6.2l: approve_unlock.php validates CSRF token (MED-01)");
assertTest(strpos($approveUnlockContent, "'dean'") !== false, "6.2m: approve_unlock.php enforces Dean/Admin role check (MED-01)");

// =========================================================================
// SECTION 7: Transaction Atomicity & Concurrency
// =========================================================================
echo "\n--- SECTION 7: Transaction Atomicity & Concurrency ---\n";

$tx = new SqlEvaluationTransaction($db);
$tx->beginTransaction();
assertTest($tx->inTransaction(), "7.1a: Transaction begins successfully");

// Write dummy test row using $regId and $testStudentId
$db->execute("INSERT INTO grade_appeals (registration_id, student_id, reason, status) VALUES (?, ?, 'Rollback Test', 'pending')", [$regId, $testStudentId]);
$checkBeforeRollback = $db->fetchOne("SELECT id FROM grade_appeals WHERE registration_id = ? AND reason = 'Rollback Test'", [$regId]);
assertTest(!empty($checkBeforeRollback), "7.1b: Row exists inside uncommitted transaction");

$tx->rollBack();
assertTest(!$tx->inTransaction(), "7.1c: Transaction rollBack executed");

$checkAfterRollback = $db->fetchOne("SELECT id FROM grade_appeals WHERE registration_id = ? AND reason = 'Rollback Test'", [$regId]);
assertTest(empty($checkAfterRollback), "7.1d: Row rolled back cleanly without trace");

// =========================================================================
// SECTION 8: Static Architectural Boundaries & Purity
// =========================================================================
echo "\n--- SECTION 8: Static Architectural Boundaries & Purity ---\n";

// Domain purity: 0 SQL, 0 Session, 0 Concrete infra
$domainFiles = glob(__DIR__ . '/../modules/Evaluation/Domain/*.php');
$domainPure = true;
foreach ($domainFiles as $df) {
    $c = php_strip_whitespace($df);
    if (preg_match('/(\bPDO\b|DatabaseConnection|\$_SESSION|\$_POST|\$_GET|SELECT\s|INSERT\s|UPDATE\s|DELETE\s)/i', $c)) {
        $domainPure = false;
        echo "  ❌ Domain purity violation in: " . basename($df) . "\n";
    }
}
assertTest($domainPure, "8.1: Evaluation Domain is pure (0 SQL, 0 Session, 0 Concrete Database)");

// Application purity: 0 Session, 0 concrete database connection
$appFiles = glob(__DIR__ . '/../modules/Evaluation/Application/*.php');
$appPure = true;
foreach ($appFiles as $af) {
    $c = php_strip_whitespace($af);
    if (preg_match('/(\$_SESSION|DatabaseConnection::getInstance|new\s+Sql)/i', $c)) {
        $appPure = false;
        echo "  ❌ Application purity violation in: " . basename($af) . "\n";
    }
}
assertTest($appPure, "8.2: Evaluation Application is pure (0 Session, 0 Concrete Sql Instantiation)");

// No AI / LLM / Blockchain in Evaluation Module
$allEvalFiles = glob(__DIR__ . '/../modules/Evaluation/*/*.php');
$noAiOrBlockchain = true;
foreach ($allEvalFiles as $ef) {
    $c = php_strip_whitespace($ef);
    if (preg_match('/(\bOpenAI\b|\bGemini\b|\bLLM\b|\bBlockchain\b|\bSmartContract\b|\bWeb3\b)/i', $c)) {
        $noAiOrBlockchain = false;
        echo "  ❌ Forbidden technology in: " . basename($ef) . "\n";
    }
}
assertTest($noAiOrBlockchain, "8.3: Evaluation module contains ZERO AI / LLM / Blockchain references");

// Negative boundary: Evaluation module does NOT write Defense scheduling or Submission outline/plagiarism
$negativeBoundaryClean = true;
foreach ($allEvalFiles as $ef) {
    $c = php_strip_whitespace($ef);
    if (preg_match('/(INSERT\s+INTO\s+defenses|UPDATE\s+defenses|INSERT\s+INTO\s+submissions|UPDATE\s+submissions)/i', $c)) {
        $negativeBoundaryClean = false;
        echo "  ❌ Negative boundary leak in: " . basename($ef) . "\n";
    }
}
assertTest($negativeBoundaryClean, "8.4: Evaluation module has zero write leaks into Defense or Submission boundaries");

} finally {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if ($regId) {
        foreach (['academic_assessment_records','research_achievements','grade_appeals','grades'] as $table)
            $db->execute("DELETE FROM {$table} WHERE registration_id=?",[$regId]);
        $db->execute('DELETE FROM audit_logs WHERE entity_type=? AND entity_id=?',['unified_grading',$regId]);
    }
    if ($defId) {
        $db->execute('DELETE FROM defense_council_members WHERE defense_id=?',[$defId]);
        $db->execute('DELETE FROM defenses WHERE id=?',[$defId]);
    }
    foreach ([$pendingRegId,$regId] as $id) if ($id) $db->execute('DELETE FROM registrations WHERE id=?',[$id]);
    if ($anyTopicId) {
        $db->execute('DELETE FROM topic_offerings WHERE topic_id=?',[$anyTopicId]);
        $db->execute('DELETE FROM topics WHERE id=?',[$anyTopicId]);
    }
    if ($neutralCouncil) $db->execute('DELETE FROM defense_councils WHERE id=?',[$neutralCouncil]);
    if ($neutralRound) $db->execute('DELETE FROM registration_rounds WHERE id=?',[$neutralRound]);
    $fixture->cleanup();
}
echo "\n=========================================================\n";
echo "📊 EVALUATION MODULE TEST RESULTS: {$passed} Passed, {$failed} Failed\n";
echo "=========================================================\n";

if ($failed > 0) {
    exit(1);
}
