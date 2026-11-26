<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/db.php';

use SmartThesis\Modules\Academic\Presentation\AcademicBridge;
use SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge;
use SmartThesis\Modules\Profile\Presentation\AcademicCredentialBridge;
use SmartThesis\Modules\Profile\Presentation\ProfileBridge;
use SmartThesis\Modules\Registration\Presentation\RegistrationBridge;
use SmartThesis\Modules\Submission\Infrastructure\CodeIntegrityScan;
use SmartThesis\Modules\Submission\Infrastructure\SqlCodeIntegrityRepository;
use SmartThesis\Modules\Submission\Presentation\SubmissionBridge;
use SmartThesis\Modules\Topics\Presentation\TopicBridge;
use SmartThesis\Modules\Trust\Domain\Model\FinalizedAcademicFact;
use SmartThesis\Modules\Trust\Infrastructure\Persistence\SqlIssuedAcademicCredentialFactReader;
use SmartThesis\Modules\Trust\Presentation\TrustBridge;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

$activeDb = DatabaseConnection::resolveDatabaseName();
if ($activeDb !== 'st_cert_ccp_dev') {
    fwrite(STDERR, "[ABORT] test_credit_course_projects.php requires st_cert_ccp_dev (current: {$activeDb})\n");
    exit(1);
}

$db = DatabaseConnection::getInstance();
$passed = 0;
$failed = 0;

$check = static function (string $label, bool $cond, string $detail = '') use (&$passed, &$failed): void {
    if ($cond) {
        $passed++;
        echo "  [PASS] {$label}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$label}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    }
};

$runTag = 'CCPT' . strtoupper(bin2hex(random_bytes(3)));
$userIds = [];
$courseIds = [];
$sectionIds = [];
$topicIds = [];
$groupIds = [];
$regIds = [];
$subIds = [];
$credIds = [];
$tmpFiles = [];
$storedRelPointers = [];
$cookieFiles = [];

$makeZip = static function (string $prefix, string $codeBody) use (&$tmpFiles): array {
    $base = tempnam(sys_get_temp_dir(), 'ccpt_zip_');
    if ($base === false) {
        throw new RuntimeException('Unable to create temp ZIP path');
    }
    $zipPath = $base . '.zip';
    @unlink($base);

    $zip = new ZipArchive();
    if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('Unable to open ZipArchive');
    }
    $zip->addFromString('report.pdf', "%PDF-1.4\n1 0 obj<< /Type /Catalog >>endobj\n% {$prefix}\n%%EOF\n");
    $zip->addFromString('src/MainModule.php', $codeBody);
    $zip->close();
    $tmpFiles[] = $zipPath;

    return ['tmp_name' => $zipPath, 'name' => strtolower($prefix) . '.zip'];
};

$createUser = static function (string $role, int $thesisEligible = 1) use ($db, $runTag, &$userIds): array {
    $uname = strtolower($runTag) . '_' . $role . '_' . bin2hex(random_bytes(4));
    $rawPass = 'P@ss_' . bin2hex(random_bytes(8));
    $db->execute(
        "INSERT INTO users (username, password, full_name, email, role, thesis_eligible, is_active, is_deleted, account_status)
         VALUES (?, ?, ?, ?, ?, ?, 1, 0, 'active')",
        [$uname, password_hash($rawPass, PASSWORD_DEFAULT), "Test {$runTag} {$role}", "{$uname}@example.test", $role, $thesisEligible]
    );
    $uid = (int)$db->lastInsertId();
    $userIds[] = $uid;
    return ['id' => $uid, 'username' => $uname, 'password' => $rawPass];
};

$httpCall = static function (string $path, ?string $cookieFile = null, ?array $postData = null): array {
    $baseUrl = rtrim((string)(getenv('APP_URL') ?: 'http://127.0.0.1'), '/');
    $ch = curl_init($baseUrl . $path);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    if ($cookieFile !== null) {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    }
    if ($postData !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
    }
    $raw = (string)curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $hSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    return ['status' => $status, 'headers' => substr($raw, 0, $hSize), 'body' => substr($raw, $hSize)];
};

echo "=================================================================\n";
echo "SUITE: CREDIT COURSE PROJECTS END-TO-END & INVARIANT GATE ({$runTag})\n";
echo "=================================================================\n";

try {
    // -------------------------------------------------------------------------
    // TEST 1: SCHEMA-CANON-V4 & Baseline Showcase Credentials Intact
    // -------------------------------------------------------------------------
    $tableCountRow = $db->fetchOne(
        "SELECT COUNT(*) AS cnt FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE'",
        [$activeDb]
    );
    $check('T1.1 SCHEMA-CANON-V4 base tables === 62 on st_cert_ccp_dev', (int)($tableCountRow['cnt'] ?? 0) === 62, 'got=' . (int)($tableCountRow['cnt'] ?? 0));

    $activeShowcaseCreds = $db->fetchOne("SELECT COUNT(*) AS cnt FROM academic_credentials WHERE id IN (6, 7, 20) AND status = 'ACTIVE'");
    $check('T1.2 Legacy showcase credentials (6, 7, 20) remain ACTIVE', (int)($activeShowcaseCreds['cnt'] ?? 0) === 3);

    // -------------------------------------------------------------------------
    // TEST 2: Catalog Courses & Prerequisite Gate
    // -------------------------------------------------------------------------
    $admin = $createUser('admin', 0);
    $lecturer1 = $createUser('lecturer', 0);
    $lecturer2 = $createUser('lecturer', 0);
    $studentA = $createUser('student', 0); // Explicitly thesis_eligible = 0!
    $studentB = $createUser('student', 1);
    $studentC = $createUser('student', 1);
    $studentD = $createUser('student', 1);
    $studentOut = $createUser('student', 1);
    $studentExt = $createUser('student', 1);

    $c1Res = AcademicBridge::createCourse($admin['id'], [
        'course_code' => $runTag . '101',
        'course_name' => 'Prerequisite Course 1',
        'department' => 'CNTT',
        'credits' => 2,
        'sequence_order' => 1,
        'default_grading_mode' => 'SUPERVISOR_ONLY',
        'default_min_team_size' => 1,
        'default_max_team_size' => 2,
    ]);
    $check('T2.1 Create base prerequisite course C1', $c1Res->isSuccess(), $c1Res->getMessage());
    $c1Id = (int)$c1Res->getData()['id'];
    $courseIds[] = $c1Id;

    $c2Res = AcademicBridge::createCourse($admin['id'], [
        'course_code' => $runTag . '202',
        'course_name' => 'Advanced Course 2',
        'department' => 'CNTT',
        'credits' => 3,
        'sequence_order' => 2,
        'prerequisite_course_id' => $c1Id,
        'default_grading_mode' => 'DUAL_EXAMINER',
        'default_min_team_size' => 2,
        'default_max_team_size' => 4,
    ]);
    $check('T2.2 Create dependent course C2 with prerequisite C1', $c2Res->isSuccess(), $c2Res->getMessage());
    $c2Id = (int)$c2Res->getData()['id'];
    $courseIds[] = $c2Id;

    $c3Res = AcademicBridge::createCourse($admin['id'], [
        'course_code' => $runTag . '105',
        'course_name' => 'Concurrent Outline-Required Course',
        'department' => 'CNTT',
        'credits' => 3,
        'sequence_order' => 1,
        'default_grading_mode' => 'SUPERVISOR_ONLY',
    ]);
    $c3Id = (int)$c3Res->getData()['id'];
    $courseIds[] = $c3Id;

    // Create Sections inside active round_id = 3
    $s1Res = AcademicBridge::createCourseSection($admin['id'], [
        'course_id' => $c1Id,
        'round_id' => 3,
        'section_code' => $runTag . '-S1',
        'lecturer_id' => $lecturer1['id'],
        'grading_mode' => 'SUPERVISOR_ONLY',
        'supervisor_weight' => 1.00,
        'examiner_weight' => 0.00,
        'min_team_size' => 1,
        'max_team_size' => 2,
        'require_outline' => false,
        'allow_lineage_inheritance' => false,
        'status' => 'open',
    ]);
    $s1Id = (int)$s1Res->getData()['id'];
    $sectionIds[] = $s1Id;

    $s2Res = AcademicBridge::createCourseSection($admin['id'], [
        'course_id' => $c2Id,
        'round_id' => 3,
        'section_code' => $runTag . '-S2',
        'lecturer_id' => $lecturer1['id'],
        'examiner_id' => $lecturer2['id'],
        'grading_mode' => 'DUAL_EXAMINER',
        'supervisor_weight' => 0.60,
        'examiner_weight' => 0.40,
        'min_team_size' => 2,
        'max_team_size' => 4,
        'require_outline' => false,
        'allow_lineage_inheritance' => true,
        'status' => 'open',
    ]);
    $s2Id = (int)$s2Res->getData()['id'];
    $sectionIds[] = $s2Id;

    $s3Res = AcademicBridge::createCourseSection($admin['id'], [
        'course_id' => $c3Id,
        'round_id' => 3,
        'section_code' => $runTag . '-S3',
        'lecturer_id' => $lecturer1['id'],
        'grading_mode' => 'SUPERVISOR_ONLY',
        'supervisor_weight' => 1.00,
        'examiner_weight' => 0.00,
        'min_team_size' => 1,
        'max_team_size' => 2,
        'require_outline' => true,
        'allow_lineage_inheritance' => true,
        'status' => 'open',
    ]);
    $s3Id = (int)$s3Res->getData()['id'];
    $sectionIds[] = $s3Id;

    $s2BlockRes = AcademicBridge::enrollStudentsInSection($admin['id'], $s2Id, [$studentA['id']], true);
    $check('T2.3 Prerequisite enforcement blocks S2 before C1 completion', $s2BlockRes->isFailure());

    // -------------------------------------------------------------------------
    // TEST 3: Non-Thesis-Eligible Allowed + Multi-Section Concurrency + Same-Section Lock
    // -------------------------------------------------------------------------
    $enrS1 = AcademicBridge::enrollStudentsInSection($admin['id'], $s1Id, [$studentA['id'], $studentExt['id']], true);
    $enrS3 = AcademicBridge::enrollStudentsInSection($admin['id'], $s3Id, [$studentA['id']], true);
    $check('T3.1 Non-thesis-eligible student (thesis_eligible=0) enrolls in S1 and S3 concurrently', $enrS1->isSuccess() && $enrS3->isSuccess());

    $thesisTopicRes = TopicBridge::createTopic([
        'title' => "{$runTag} Capstone Thesis Eligibility Probe",
        'description' => 'Probe thesis eligibility invariant',
        'type' => 'thesis',
        'max_slots' => 2,
        'check_duplicate' => false,
    ], $lecturer1['id']);
    $thesisTopicId = (int)$thesisTopicRes->getData()['id'];
    $topicIds[] = $thesisTopicId;
    $capstoneDenied = RegistrationBridge::registerTopic($studentA['id'], $thesisTopicId);
    $check('T3.2 Student with thesis_eligible=0 is still blocked from Capstone Thesis', $capstoneDenied->isFailure());

    $tS1 = (int)TopicBridge::createTopic([
        'title' => "{$runTag} S1 Course Project Topic",
        'description' => 'Base course project topic',
        'type' => 'course_project',
        'course_id' => $c1Id,
        'section_id' => $s1Id,
        'max_slots' => 5,
        'check_duplicate' => false,
    ], $lecturer1['id'])->getData()['id'];
    $topicIds[] = $tS1;

    $tS3 = (int)TopicBridge::createTopic([
        'title' => "{$runTag} S3 Outline Required Topic",
        'description' => 'Outline required course project topic',
        'type' => 'course_project',
        'course_id' => $c3Id,
        'section_id' => $s3Id,
        'max_slots' => 5,
        'check_duplicate' => false,
    ], $lecturer1['id'])->getData()['id'];
    $topicIds[] = $tS3;

    $regS1A = RegistrationBridge::registerTopic($studentA['id'], $tS1, $s1Id);
    $regS3A = RegistrationBridge::registerTopic($studentA['id'], $tS3, $s3Id);
    $check('T3.3 Student registers concurrently in S1 and S3 in the same semester', $regS1A->isSuccess() && $regS3A->isSuccess());

    $regS1AId = (int)$regS1A->getData()['registration_id'];
    $regS3AId = (int)$regS3A->getData()['registration_id'];
    $regIds[] = $regS1AId;
    $regIds[] = $regS3AId;

    $dupSameSec = RegistrationBridge::registerTopic($studentA['id'], $tS1, $s1Id);
    $check('T3.4 Duplicate active registration in SAME section is rejected', $dupSameSec->isFailure());

    RegistrationBridge::approveRegistration($regS1AId, $lecturer1['id'], true);
    RegistrationBridge::approveRegistration($regS3AId, $lecturer1['id'], true);

    // -------------------------------------------------------------------------
    // TEST 5 (Part A): require_outline = 1 blocks ZIP before outline approval
    // -------------------------------------------------------------------------
    $baseCodeA = "<?php\nclass {$runTag}SharedCore {\n"
        . "    public function computeHashChain(array \$records): array {\n"
        . "        \$acc = [];\n"
        . "        foreach (\$records as \$idx => \$val) {\n"
        . "            \$acc[] = hash('sha256', \$idx . '::' . (string)\$val);\n"
        . "        }\n"
        . "        return \$acc;\n"
        . "    }\n"
        . "    public function summarizeResults(array \$hashes): string {\n"
        . "        return implode('|', array_slice(\$hashes, 0, 5));\n"
        . "    }\n"
        . "}\n";
    $zipOutlineBlock = $makeZip($runTag . '_s3_block', $baseCodeA);
    $subFailOutline = SubmissionBridge::submitFinalThesis($studentA['id'], $regS3AId, $zipOutlineBlock, 'Should fail outline');
    $check('T5.1 require_outline=1 blocks final ZIP when outline is not approved', $subFailOutline->isFailure());

    // Complete S1 for studentA -> satisfies C1 prerequisite + becomes lineage parent!
    $zipS1A = $makeZip($runTag . '_s1a', $baseCodeA);
    $subS1Res = SubmissionBridge::submitFinalThesis($studentA['id'], $regS1AId, $zipS1A, 'S1 submission');
    $check('T5.2 require_outline=0 allows final ZIP submission without prior outline', $subS1Res->isSuccess(), $subS1Res->getMessage());
    if ($subS1Res->isSuccess()) {
        $subIds[] = (int)$subS1Res->getData()['submission_id'];
    }
    $gS1Res = EvaluationBridge::saveCourseProjectGrade($lecturer1['id'], ['lecturer'], $regS1AId, [
        'supervisor_score' => 8.50,
        'remark' => 'C1 passed',
        'finalize' => true,
    ]);
    $check('T4.0 S1 supervisor-only grade finalization completes C1 & issues TSA', $gS1Res->isSuccess() && !empty($gS1Res->getData()['tsa'][$regS1AId]['success']));

    // -------------------------------------------------------------------------
    // TEST 4: Prerequisite Unlocked, Teams 1..4, Leader-Only Lock, Slot Counting
    // -------------------------------------------------------------------------
    $enrS2A = AcademicBridge::enrollStudentsInSection($admin['id'], $s2Id, [$studentA['id']], true);
    $check('T4.1 After completing C1, S2 enrollment passes prerequisite check', $enrS2A->isSuccess());

    // Admin override enroll for teammates B, C, D, Ext
    $enrS2Others = AcademicBridge::enrollStudentsInSection($admin['id'], $s2Id, [$studentB['id'], $studentC['id'], $studentD['id'], $studentExt['id']], false);
    $check('T4.2 Admin override enrolls teammates into S2', $enrS2Others->isSuccess());

    $tS2 = (int)TopicBridge::createTopic([
        'title' => "{$runTag} S2 Dual-Examiner Group Topic",
        'description' => '1-group slot test',
        'type' => 'course_project',
        'course_id' => $c2Id,
        'section_id' => $s2Id,
        'max_slots' => 1, // Strict 1 group slot!
        'check_duplicate' => false,
    ], $lecturer1['id'])->getData()['id'];
    $topicIds[] = $tS2;

    $soloRejected = RegistrationBridge::registerTopic($studentB['id'], $tS2, $s2Id);
    $check('T4.3 Solo student rejected when section min_team_size = 2', $soloRejected->isFailure());

    $overMaxGroup = RegistrationBridge::createProjectGroup($studentD['id'], $s2Id, 'Too Big Team', 5);
    if ($overMaxGroup->isSuccess()) {
        $gTmpId = (int)($overMaxGroup->getData()['group']['id'] ?? $overMaxGroup->getData()['id']);
        $groupIds[] = $gTmpId;
        $maxCapCheck = (int)($overMaxGroup->getData()['group']['max_members'] ?? 0) <= 4;
        $check('T4.4 ProjectGroup clamps max_members <= 4', $maxCapCheck);
    } else {
        $check('T4.4 ProjectGroup rejects max_members > 4', true);
    }

    $gRes = RegistrationBridge::createProjectGroup($studentA['id'], $s2Id, "{$runTag} Team Alpha", 4);
    $check('T4.5 Create 1..4 ProjectGroup generates 8-char join_code', $gRes->isSuccess() && preg_match('/^[A-Z0-9]{8}$/', (string)($gRes->getData()['group']['join_code'] ?? $gRes->getData()['join_code'] ?? '')) === 1);
    $gData = $gRes->getData()['group'] ?? $gRes->getData();
    $g2Id = (int)$gData['id'];
    $groupIds[] = $g2Id;
    $joinCode = (string)$gData['join_code'];

    $jB = RegistrationBridge::joinProjectGroup($studentB['id'], $s2Id, $joinCode);
    $jC = RegistrationBridge::joinProjectGroup($studentC['id'], $s2Id, $joinCode);
    $check('T4.6 Students B and C join group via join_code', $jB->isSuccess() && $jC->isSuccess());

    $nonLeaderReg = RegistrationBridge::registerTopic($studentB['id'], $tS2, $s2Id, $g2Id, $regS1AId);
    $check('T4.7 Non-leader group member blocked from registering topic', $nonLeaderReg->isFailure());

    $leaderReg = RegistrationBridge::registerTopic($studentA['id'], $tS2, $s2Id, $g2Id, $regS1AId);
    $check('T4.8 Group leader registers topic with lineage parent_registration_id', $leaderReg->isSuccess(), $leaderReg->getMessage());
    $memberRegIds = array_map('intval', $leaderReg->getData()['member_registration_ids'] ?? []);
    foreach ($memberRegIds as $mRid) {
        $regIds[] = $mRid;
    }
    $regS2AId = (int)$leaderReg->getData()['registration_id'];
    $regS2BId = 0;
    $regS2CId = 0;
    foreach ($memberRegIds as $mRid) {
        $rRow = $db->fetchOne('SELECT student_id FROM registrations WHERE id = ?', [$mRid]);
        if ((int)$rRow['student_id'] === $studentB['id']) {
            $regS2BId = $mRid;
        } elseif ((int)$rRow['student_id'] === $studentC['id']) {
            $regS2CId = $mRid;
        }
    }
    RegistrationBridge::approveRegistration($regS2AId, $lecturer1['id'], true);
    $check('T4.9 Team registration creates all 3 member rows & consumes only 1 topic slot', count($memberRegIds) === 3 && RegistrationBridge::getTopicOccupiedSlots($tS2) === 1);

    // 2nd group must see topic max_slots=1 exhausted
    if (!RegistrationBridge::getStudentGroupInSection($studentD['id'], $s2Id)) {
        $gTmpD = RegistrationBridge::createProjectGroup($studentD['id'], $s2Id, "{$runTag} Team D", 2);
        if ($gTmpD->isSuccess()) {
            $gDId = (int)($gTmpD->getData()['group']['id'] ?? $gTmpD->getData()['id']);
            $groupIds[] = $gDId;
            $jExt = RegistrationBridge::joinProjectGroup($studentExt['id'], $s2Id, (string)($gTmpD->getData()['group']['join_code'] ?? $gTmpD->getData()['join_code']));
            $slotFull = RegistrationBridge::registerTopic($studentD['id'], $tS2, $s2Id, $gDId);
            $check('T4.10 Second group blocked when topic max_slots=1 is occupied by first team', $slotFull->isFailure());
        }
    }

    // -------------------------------------------------------------------------
    // TEST 6: DUAL_EXAMINER Workflow, Role Separation, Discrepancy, Clamp, Immutability & RFC 3161 TSA
    // -------------------------------------------------------------------------
    $zipS2A = $makeZip($runTag . '_s2_team', $baseCodeA . "\n// Team module S2\n");
    $subS2Res = SubmissionBridge::submitFinalThesis($studentA['id'], $regS2AId, $zipS2A, 'Team S2 artifact');
    $check('T6.1 Team S2 leader submits ZIP artifact', $subS2Res->isSuccess(), $subS2Res->getMessage());
    $subS2Id = (int)($subS2Res->getData()['submission_id'] ?? 0);
    if ($subS2Id > 0) {
        $subIds[] = $subS2Id;
    }

    $examForbidden = EvaluationBridge::saveCourseProjectGrade($lecturer2['id'], ['lecturer'], $regS2AId, ['supervisor_score' => 9.0, 'finalize' => true]);
    $supForbidden = EvaluationBridge::saveCourseProjectGrade($lecturer1['id'], ['lecturer'], $regS2AId, ['examiner_score' => 9.0]);
    $check('T6.2 Role write separation blocks examiner from supervisor_score/finalize & supervisor from examiner_score', $examForbidden->isFailure() && $supForbidden->isFailure());

    EvaluationBridge::saveCourseProjectGrade($lecturer2['id'], ['lecturer'], $regS2AId, ['examiner_score' => 5.50]);
    $flaggedDraft = EvaluationBridge::saveCourseProjectGrade($lecturer1['id'], ['lecturer'], $regS2AId, ['supervisor_score' => 8.50]);
    $check('T6.3 Discrepancy |8.50 - 5.50| > 2.0 auto-flags grading_status = flagged', $flaggedDraft->isSuccess() && ($flaggedDraft->getData()['grading_status'] ?? '') === 'flagged' && !empty($flaggedDraft->getData()['is_flagged']));

    $blockedWithoutNote = EvaluationBridge::saveCourseProjectGrade($lecturer1['id'], ['lecturer'], $regS2AId, ['supervisor_score' => 8.50, 'finalize' => true]);
    $check('T6.4 Finalize rejected when discrepancy > 2.0 without discrepancy_note', $blockedWithoutNote->isFailure());

    // Resolve discrepancy and finalize with [0, 10] clamp test (+2.50 -> clamped at 10.00)
    EvaluationBridge::saveCourseProjectGrade($lecturer2['id'], ['lecturer'], $regS2AId, ['examiner_score' => 8.50]);
    $finalizedRes = EvaluationBridge::saveCourseProjectGrade($lecturer1['id'], ['lecturer'], $regS2AId, [
        'supervisor_score' => 8.50,
        'individual_adjustments' => [
            $regS2AId => 2.50,  // 8.50 + 2.50 -> clamped 10.00!
            $regS2BId => 0.00,  // 8.50
            $regS2CId => -0.50, // 8.00
        ],
        'remark' => 'Dual-examiner finalized',
        'finalize' => true,
    ]);
    $fData = $finalizedRes->getData() ?? [];
    $scoresByReg = [];
    foreach ($fData['members'] ?? [] as $m) {
        $scoresByReg[(int)$m['registration_id']] = (float)$m['final_score'];
    }
    $check(
        'T6.5 Dual-examiner weighted base 8.50, individual differentiation & [0,10] clamp',
        $finalizedRes->isSuccess()
        && !empty($fData['finalized'])
        && abs((float)($fData['group_base_score'] ?? 0) - 8.50) < 0.01
        && abs(($scoresByReg[$regS2AId] ?? -1) - 10.00) < 0.01
        && abs(($scoresByReg[$regS2BId] ?? -1) - 8.50) < 0.01
        && abs(($scoresByReg[$regS2CId] ?? -1) - 8.00) < 0.01
    );

    $immutableRes = EvaluationBridge::saveCourseProjectGrade($lecturer1['id'], ['lecturer'], $regS2AId, ['supervisor_score' => 7.00]);
    $check('T6.6 Finalized course project grade rejects subsequent edits (ALREADY_FINALIZED)', $immutableRes->isFailure());

    $tsaCheckA = TrustBridge::verifyCourseProjectTimestamp($regS2AId);
    $tsaCheckB = TrustBridge::verifyCourseProjectTimestamp($regS2BId);
    $check('T6.7 Post-commit RFC 3161 TSA verifies DER & non-PII imprint across group members', !empty($tsaCheckA['valid']) && !empty($tsaCheckB['valid']) && ($tsaCheckA['status'] ?? '') === 'VERIFIED');

    // Tamper simulation on tsa_records.file_hash -> restore immediately
    $origTsa = $db->fetchOne('SELECT id, file_hash FROM tsa_records WHERE registration_id = ? LIMIT 1', [$regS2AId]);
    if (is_array($origTsa) && isset($origTsa['id'])) {
        $db->execute('UPDATE tsa_records SET file_hash = ? WHERE id = ?', [str_repeat('0', 64), (int)$origTsa['id']]);
        $tamperRes = TrustBridge::verifyCourseProjectTimestamp($regS2AId);
        $db->execute('UPDATE tsa_records SET file_hash = ? WHERE id = ?', [$origTsa['file_hash'], (int)$origTsa['id']]);
        $check('T6.8 Tampering TSA imprint fails closed cleanly (IMPRINT_MISMATCH)', empty($tamperRes['valid']) && ($tamperRes['status'] ?? '') === 'IMPRINT_MISMATCH');
    } else {
        $check('T6.8 Tampering TSA imprint fails closed cleanly (IMPRINT_MISMATCH)', false, 'Missing TSA record for registration ' . $regS2AId);
    }

    // -------------------------------------------------------------------------
    // TEST 7: Group-Excluded & Lineage-Aware Winnowing (CodeIntegrityScan)
    // -------------------------------------------------------------------------
    $scanner = new CodeIntegrityScan(new SqlCodeIntegrityRepository($db));
    $zipVariantCode = $makeZip($runTag . '_variant', $baseCodeA . "\n// Slightly adapted extension comment 2026\n");

    // Same-group sibling ($regS2BId) scanning same codebase -> excluded from peer matches
    $db->execute(
        "INSERT INTO submissions (registration_id, file_path, file_name, copyright_hash, status) VALUES (?, 'local://tmp/sib.zip', 'sib.zip', ?, 'pending')",
        [$regS2BId, hash_file('sha256', $zipVariantCode['tmp_name'])]
    );
    $subSibId = (int)$db->lastInsertId();
    $subIds[] = $subSibId;
    $scanSib = $scanner->scanCodeSimilarity($subSibId, $zipVariantCode['tmp_name']);
    $check('T7.1 Winnowing excludes same-group member from external plagiarism score', (float)($scanSib['peer_similarity_score'] ?? 99.0) === 0.0);

    // Lineage child of $regS2BId (owned by $studentB, no active reg in $s3Id) -> separated as self_lineage_overlap_score, peer_similarity_score stays 0
    $db->execute(
        "INSERT INTO registrations (student_id, topic_id, lecturer_id, round_id, section_id, parent_registration_id, status, outline_status, final_submission_status, grading_status)
         VALUES (?, ?, ?, 3, ?, ?, 'approved', 'pending', 'none', 'pending')",
        [$studentB['id'], $tS3, $lecturer1['id'], $s3Id, $regS2BId]
    );
    $regLineageChild = (int)$db->lastInsertId();
    $regIds[] = $regLineageChild;
    $db->execute(
        "INSERT INTO submissions (registration_id, file_path, file_name, copyright_hash, status) VALUES (?, 'local://tmp/child.zip', 'child.zip', ?, 'pending')",
        [$regLineageChild, hash_file('sha256', $zipVariantCode['tmp_name'])]
    );
    $subChildId = (int)$db->lastInsertId();
    $subIds[] = $subChildId;
    $scanChild = $scanner->scanCodeSimilarity($subChildId, $zipVariantCode['tmp_name']);
    $check(
        'T7.2 Winnowing isolates ancestor overlap into self_lineage_overlap_score (peer=0)',
        (float)($scanChild['peer_similarity_score'] ?? 99.0) === 0.0 && (float)($scanChild['self_lineage_overlap_score'] ?? 0.0) > 50.0
    );

    // External student (different student, no group, no lineage) -> triggers real peer_similarity_score
    $regExtS1Res = RegistrationBridge::registerTopic($studentExt['id'], $tS1, $s1Id);
    $regExtId = (int)$regExtS1Res->getData()['registration_id'];
    $regIds[] = $regExtId;
    RegistrationBridge::approveRegistration($regExtId, $lecturer1['id'], true);
    $db->execute(
        "INSERT INTO submissions (registration_id, file_path, file_name, copyright_hash, status) VALUES (?, 'local://tmp/ext.zip', 'ext.zip', ?, 'pending')",
        [$regExtId, hash_file('sha256', $zipVariantCode['tmp_name'])]
    );
    $subExtId = (int)$db->lastInsertId();
    $subIds[] = $subExtId;
    $scanExt = $scanner->scanCodeSimilarity($subExtId, $zipVariantCode['tmp_name']);
    $check(
        'T7.3 External peer reusing code triggers high peer_similarity_score > 50%',
        (float)($scanExt['peer_similarity_score'] ?? 0.0) > 50.0 && (float)($scanExt['self_lineage_overlap_score'] ?? 99.0) === 0.0
    );

    // -------------------------------------------------------------------------
    // TEST 8: Multi-Semester E-Profile & SUITE-48 Guard
    // -------------------------------------------------------------------------
    $epWithProjects = ProfileBridge::getElectronicAcademicProfile($studentA['id'], 'student', $studentA['id']);
    $epData = $epWithProjects->isSuccess() ? $epWithProjects->getData()->toArray() : [];
    $projSec = $epData['sections']['academic_projects'] ?? [];
    $epJson = json_encode($epData, JSON_UNESCAPED_UNICODE);
    $check(
        'T8.1 Multi-semester E-Profile renders AVAILABLE course projects without private paths/comments',
        ($projSec['availability'] ?? '') === 'AVAILABLE'
        && ($projSec['authority'] ?? '') === 'SCHOOL_AUTHORITATIVE'
        && count($projSec['items'] ?? []) === 2
        && !str_contains((string)$epJson, 'file_path')
        && !str_contains((string)$epJson, 'lecturer_comment')
    );

    $epEmpty = ProfileBridge::getElectronicAcademicProfile($studentOut['id'], 'student', $studentOut['id']);
    $epEmptyProj = ($epEmpty->isSuccess() ? $epEmpty->getData()->toArray()['sections']['academic_projects'] ?? [] : []);
    $check(
        'T8.2 SUITE-48 preserved: student with 0 course projects returns NOT_IMPLEMENTED_BY_DESIGN & []',
        ($epEmptyProj['availability'] ?? '') === 'NOT_IMPLEMENTED_BY_DESIGN' && ($epEmptyProj['items'] ?? null) === []
    );

    // -------------------------------------------------------------------------
    // TEST 9: All 4 W3C VC / Sepolia Gates Block course_project
    // -------------------------------------------------------------------------
    $vcBlocked = false;
    try {
        AcademicCredentialBridge::change($admin['id'], $regS2AId, 'build');
    } catch (\DomainException $e) {
        $vcBlocked = ($e->getMessage() === 'COURSE_PROJECT_VC_FORBIDDEN');
    }
    $check('T9.1 Gate 1: SqlAcademicCredentialRepository::change throws COURSE_PROJECT_VC_FORBIDDEN', $vcBlocked);

    // Gate 2: SqlIssuedAcademicCredentialFactReader even on forged credential record returns null
    $db->execute(
        "INSERT INTO academic_credentials (registration_id, version, status, confirmed_by, confirmed_at, issued_by, issued_at, verification_id, snapshot, snapshot_hash, signature)
         VALUES (?, 1, 'ISSUED', ?, NOW(), ?, NOW(), ?, '{}', ?, ?)",
        [$regS2AId, $admin['id'], $admin['id'], bin2hex(random_bytes(32)), hash('sha256', 'forged'), json_encode(['sig' => 'forged_sig_probe'])]
    );
    $tempCredId = (int)$db->lastInsertId();
    $credIds[] = $tempCredId;
    $factReader = new SqlIssuedAcademicCredentialFactReader($db, str_repeat('k', 32));
    $check('T9.2 Gate 2: SqlIssuedAcademicCredentialFactReader returns null for course_project', $factReader->findEligibleFact(FinalizedAcademicFact::TYPE_ACADEMIC_CREDENTIAL, (string)$tempCredId) === null);
    $db->execute('DELETE FROM academic_credentials WHERE id = ?', [$tempCredId]);

    $ownerCreds = AcademicCredentialBridge::ownerCredentials($studentA['id']);
    $check('T9.3 Gate 3: AcademicCredentialBridge::ownerCredentials excludes course_project', $ownerCreds === []);

    // Gate 4: Admin HTTP /admin/academic-credentials.php excludes course_project on GET & returns 409 on POST build
    $cookieFile = tempnam(sys_get_temp_dir(), 'ccpt_cookie_');
    if ($cookieFile !== false) {
        chmod($cookieFile, 0600);
        $cookieFiles[] = $cookieFile;
        $loginR = $httpCall('/login.php', $cookieFile, ['username' => $admin['username'], 'password' => $admin['password']]);
        $credPageR = $httpCall('/admin/academic-credentials.php?registration_id=1', $cookieFile);
        $csrfMatch = [];
        preg_match('/<input[^>]*name=["\']csrf_token["\'][^>]*value=["\']([^"\']+)["\']/i', $credPageR['body'], $csrfMatch);
        if (empty($csrfMatch[1])) {
            preg_match('/<input[^>]*value=["\']([^"\']+)["\'][^>]*name=["\']csrf_token["\']/i', $credPageR['body'], $csrfMatch);
        }
        $csrf = html_entity_decode($csrfMatch[1] ?? '', ENT_QUOTES, 'UTF-8');
        $postBlock = $httpCall('/admin/academic-credentials.php', $cookieFile, [
            'csrf_token' => $csrf,
            'action' => 'build',
            'registration_id' => (string)$regS2AId,
        ]);
        $check(
            'T9.4 Gate 4: Admin /admin/academic-credentials.php HTTP GET excludes & POST rejects course_project (409)',
            $loginR['status'] === 302
            && $credPageR['status'] === 200
            && !str_contains($credPageR['body'], $runTag . ' S2')
            && $postBlock['status'] === 409,
            "login={$loginR['status']}, get={$credPageR['status']}, post={$postBlock['status']}, csrfLen=" . strlen($csrf) . ", loc=" . (preg_match('/^Location:\s*(.+)$/im', $loginR['headers'], $lm) ? trim($lm[1]) : 'none')
        );
    } else {
        $check('T9.4 Gate 4 cookie setup', false);
    }
} finally {
    // Clean up all disposable artifacts in strict reverse FK order
    try {
        if ($subIds !== []) {
            $subPlace = implode(',', array_fill(0, count($subIds), '?'));
            foreach ($db->fetchAll("SELECT file_path FROM submissions WHERE id IN ({$subPlace})", $subIds) as $row) {
                if (!empty($row['file_path']) && str_starts_with((string)$row['file_path'], 'local://')) {
                    $storedRelPointers[] = (string)$row['file_path'];
                }
            }
            $db->execute("DELETE FROM code_fingerprints WHERE submission_id IN ({$subPlace})", $subIds);
            $db->execute("DELETE FROM submissions WHERE id IN ({$subPlace})", $subIds);
        }
        if ($regIds !== []) {
            $regPlace = implode(',', array_fill(0, count($regIds), '?'));
            $db->execute("DELETE FROM academic_credentials WHERE registration_id IN ({$regPlace})", $regIds);
            $db->execute("DELETE FROM tsa_records WHERE registration_id IN ({$regPlace})", $regIds);
            $db->execute("DELETE FROM grades WHERE registration_id IN ({$regPlace})", $regIds);
            $db->execute("DELETE FROM submissions WHERE registration_id IN ({$regPlace})", $regIds);
            $db->execute("UPDATE registrations SET parent_registration_id = NULL WHERE id IN ({$regPlace}) OR parent_registration_id IN ({$regPlace})", array_merge($regIds, $regIds));
            $db->execute("DELETE FROM registrations WHERE id IN ({$regPlace})", $regIds);
        }
        if ($groupIds !== []) {
            $gPlace = implode(',', array_fill(0, count($groupIds), '?'));
            $db->execute("DELETE FROM project_group_members WHERE group_id IN ({$gPlace})", $groupIds);
            $db->execute("DELETE FROM project_groups WHERE id IN ({$gPlace})", $groupIds);
        }
        if ($sectionIds !== []) {
            $sPlace = implode(',', array_fill(0, count($sectionIds), '?'));
            $db->execute("DELETE FROM course_section_enrollments WHERE section_id IN ({$sPlace})", $sectionIds);
            $db->execute("DELETE FROM project_group_members WHERE section_id IN ({$sPlace})", $sectionIds);
            $db->execute("DELETE FROM project_groups WHERE section_id IN ({$sPlace})", $sectionIds);
        }
        if ($topicIds !== []) {
            $tPlace = implode(',', array_fill(0, count($topicIds), '?'));
            $db->execute("DELETE FROM topic_offerings WHERE topic_id IN ({$tPlace})", $topicIds);
            $db->execute("DELETE FROM topics WHERE id IN ({$tPlace})", $topicIds);
        }
        if ($sectionIds !== []) {
            $sPlace = implode(',', array_fill(0, count($sectionIds), '?'));
            $db->execute("DELETE FROM course_sections WHERE id IN ({$sPlace})", $sectionIds);
        }
        if ($courseIds !== []) {
            $cPlace = implode(',', array_fill(0, count($courseIds), '?'));
            $db->execute("UPDATE courses SET prerequisite_course_id = NULL WHERE id IN ({$cPlace})", $courseIds);
            $db->execute("DELETE FROM courses WHERE id IN ({$cPlace})", $courseIds);
        }
        if ($userIds !== []) {
            $uPlace = implode(',', array_fill(0, count($userIds), '?'));
            $db->execute("DELETE FROM users WHERE id IN ({$uPlace})", $userIds);
        }
    } catch (\Throwable $cleanupEx) {
        fwrite(STDERR, "[CLEANUP WARNING] " . $cleanupEx->getMessage() . "\n");
    }

    $storageBase = rtrim((string)(getenv('STORAGE_LOCAL_PATH') ?: '/twin-storage'), '/');
    foreach ($storedRelPointers as $ptr) {
        $rel = substr($ptr, strlen('local://'));
        $full = $storageBase . '/' . ltrim($rel, '/');
        if (is_file($full)) {
            @unlink($full);
        }
    }
    foreach (array_merge($tmpFiles, $cookieFiles) as $f) {
        if (is_file($f)) {
            @unlink($f);
        }
    }
}

echo "=================================================================\n";
echo "CREDIT_COURSE_PROJECTS_TEST: {$passed} PASS, {$failed} FAIL\n";
echo "=================================================================\n";
exit($failed > 0 ? 1 : 0);
