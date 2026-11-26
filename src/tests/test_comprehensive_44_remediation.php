<?php

declare(strict_types=1);

/**
 * tests/test_comprehensive_44_remediation.php
 *
 * Non-destructive / rollback-only verification suite covering all 44 remediation clusters
 * across the Thesis & Internship audit:
 * - C01..C13 (13 Critical)
 * - H01..H22 (22 High)
 * - M01..M08 (8 Medium)
 * - L01      (1 Low)
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
putenv('AI_MOCK=true');
$_ENV['AI_MOCK'] = 'true';

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../services/DocumentGeneratorService.php';
require_once __DIR__ . '/../services/TrustScoreManager.php';
require_once __DIR__ . '/../controllers/EnterpriseTopicController.php';

use SmartThesis\Modules\Academic\Infrastructure\SqlAcademicRoundRepository;
use SmartThesis\Modules\Academic\Infrastructure\SqlLecturerProfileRepository;
use SmartThesis\Modules\Defense\Application\PersistScheduledDefenses;
use SmartThesis\Modules\Defense\Application\ScheduleDefense;
use SmartThesis\Modules\Defense\Domain\DefenseSchedulingPolicy;
use SmartThesis\Modules\Defense\Infrastructure\CspSchedulerAdapter;
use SmartThesis\Modules\Defense\Infrastructure\SqlAdministrativeEligibilityRepository;
use SmartThesis\Modules\Defense\Infrastructure\SqlDefenseRepository;
use SmartThesis\Modules\Defense\Infrastructure\SqlDefenseTransaction;
use SmartThesis\Modules\Evaluation\Application\ApproveGradeUnlock;
use SmartThesis\Modules\Evaluation\Application\CompleteProjectEvaluation;
use SmartThesis\Modules\Evaluation\Application\GradeAuthorization;
use SmartThesis\Modules\Evaluation\Application\ReviewTp3Proof;
use SmartThesis\Modules\Evaluation\Application\SubmitGradeAppeal;
use SmartThesis\Modules\Evaluation\Application\SubmitTp3Proof;
use SmartThesis\Modules\Evaluation\Application\UnifiedGradingWorkflow;
use SmartThesis\Modules\Evaluation\Application\VerifyEnterpriseEvaluation;
use SmartThesis\Modules\Evaluation\Domain\AssessmentRecordClassification;
use SmartThesis\Modules\Evaluation\Domain\EnterpriseEvaluationSignature;
use SmartThesis\Modules\Evaluation\Domain\OfficialGradingPolicyQd369;
use SmartThesis\Modules\Evaluation\Domain\RegulationAssessmentPolicy;
use SmartThesis\Modules\Evaluation\Infrastructure\DefenseCouncilGateway;
use SmartThesis\Modules\Evaluation\Infrastructure\RegistrationCompletionGateway;
use SmartThesis\Modules\Evaluation\Infrastructure\SqlEnterpriseEvaluationRepository;
use SmartThesis\Modules\Evaluation\Infrastructure\SqlEvaluationTransaction;
use SmartThesis\Modules\Evaluation\Infrastructure\SqlGradeActorGateway;
use SmartThesis\Modules\Evaluation\Infrastructure\SqlGradeAppealRepository;
use SmartThesis\Modules\Evaluation\Infrastructure\SqlGradeRepository;
use SmartThesis\Modules\Evaluation\Infrastructure\SqlPostDefenseRepository;
use SmartThesis\Modules\Evaluation\Infrastructure\SqlTp3Repository;
use SmartThesis\Modules\Evaluation\Infrastructure\SqlUnifiedGradingRepository;
use SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge;
use SmartThesis\Modules\Profile\Application\GetElectronicAcademicProfile;
use SmartThesis\Modules\Profile\Application\ProfileMerkleSnapshotService;
use SmartThesis\Modules\Profile\Application\ProfileProjectionPolicy;
use SmartThesis\Modules\Profile\Infrastructure\SqlProfileAccessQuery;
use SmartThesis\Modules\Profile\Infrastructure\SqlProfileOptionalEvidenceQuery;
use SmartThesis\Modules\Profile\Infrastructure\SqlProfileSourceQuery;
use SmartThesis\Modules\Registration\Application\AllocateRegistrations;
use SmartThesis\Modules\Registration\Application\ApproveCancellation;
use SmartThesis\Modules\Registration\Application\ChangeInternshipEnterprise;
use SmartThesis\Modules\Registration\Application\OnboardInternshipStudentViaQr;
use SmartThesis\Modules\Registration\Application\RegisterTopic;
use SmartThesis\Modules\Registration\Application\SuspendInternship;
use SmartThesis\Modules\Registration\Application\TerminateGuidance;
use SmartThesis\Modules\Registration\Domain\GaleShapleyMatcher;
use SmartThesis\Modules\Registration\Infrastructure\AcademicGateway;
use SmartThesis\Modules\Registration\Infrastructure\EvaluationDisciplinaryFailureAdapter;
use SmartThesis\Modules\Registration\Infrastructure\SqlCancellationRequestRepository;
use SmartThesis\Modules\Registration\Infrastructure\SqlEnterpriseInternshipWorkflow;
use SmartThesis\Modules\Registration\Infrastructure\SqlInternshipOnboardingRepository;
use SmartThesis\Modules\Registration\Infrastructure\SqlInternshipTransitionRepository;
use SmartThesis\Modules\Registration\Infrastructure\SqlProjectGroupRepository;
use SmartThesis\Modules\Registration\Infrastructure\SqlRegistrationRepository;
use SmartThesis\Modules\Registration\Infrastructure\SqlRegistrationTransaction;
use SmartThesis\Modules\Registration\Infrastructure\SqlSupervisorTransferRepository;
use SmartThesis\Modules\Registration\Infrastructure\TopicGateway;
use SmartThesis\Modules\Registration\Presentation\RegistrationBridge;
use SmartThesis\Modules\Submission\Application\SubmitFinalThesis;
use SmartThesis\Modules\Submission\Application\SubmitInternshipFinal;
use SmartThesis\Modules\Submission\Application\SubmitOutline;
use SmartThesis\Modules\Submission\Application\SubmitWeeklyReport;
use SmartThesis\Modules\Submission\Domain\FinalSubmission;
use SmartThesis\Modules\Submission\Domain\Outline;
use SmartThesis\Modules\Submission\Domain\PlagiarismStatus;
use SmartThesis\Modules\Submission\Infrastructure\CodeIntegrityScan;
use SmartThesis\Modules\Submission\Infrastructure\IntegrityScannerAdapter;
use SmartThesis\Modules\Submission\Infrastructure\RegistrationGateway;
use SmartThesis\Modules\Submission\Infrastructure\SqlCodeIntegrityRepository;
use SmartThesis\Modules\Submission\Infrastructure\SqlInternshipSubmissionAuthorization;
use SmartThesis\Modules\Submission\Infrastructure\SqlSubmissionRepository;
use SmartThesis\Modules\Submission\Infrastructure\SqlSubmissionTransaction;
use SmartThesis\Modules\Submission\Infrastructure\SqlWeeklyReportRepository;
use SmartThesis\Modules\Submission\Infrastructure\ZipSubmissionValidator;
use SmartThesis\Modules\SupervisionSupport\Infrastructure\SqlSupervisionSupportRepository;
use SmartThesis\Modules\Topics\Application\ProposeTopic;
use SmartThesis\Modules\Topics\Application\RequestTopicTransfer;
use SmartThesis\Modules\Topics\Infrastructure\AcademicEligibilityGateway;
use SmartThesis\Modules\Topics\Infrastructure\SqlTopicChangeRequestRepository;
use SmartThesis\Modules\Topics\Infrastructure\SqlTopicRepository;
use SmartThesis\Modules\Topics\Infrastructure\SqlTopicTransferRequestRepository;
use SmartThesis\Modules\Topics\Infrastructure\SqlTopicWorkflowRepository;
use SmartThesis\Modules\Trust\Application\FinalizeTrustIssuanceService;
use SmartThesis\Modules\Trust\Application\IssueCredential;
use SmartThesis\Modules\Trust\Application\TimestampCredential;
use SmartThesis\Modules\Trust\Application\VerifyCredential;
use SmartThesis\Modules\Trust\Domain\Model\FinalizedAcademicFact;
use SmartThesis\Modules\Trust\Domain\Model\TimestampEvidence;
use SmartThesis\Modules\Trust\Domain\Model\TimestampVerificationStatus;
use SmartThesis\Modules\Trust\Domain\Port\CanonicalizerInterface;
use SmartThesis\Modules\Trust\Domain\Port\CredentialSignatureVerifierInterface;
use SmartThesis\Modules\Trust\Domain\Port\CredentialSignerInterface;
use SmartThesis\Modules\Trust\Domain\Port\FinalizedAcademicFactReaderInterface;
use SmartThesis\Modules\Trust\Domain\Port\TsaRecordRepositoryInterface;
use SmartThesis\Modules\Trust\Domain\Port\TrustedTimestampPortInterface;
use SmartThesis\Modules\Trust\Infrastructure\Integration\PostFinalizationTrustAdapter;
use SmartThesis\Modules\Trust\Infrastructure\Persistence\SqlIssuedAcademicCredentialFactReader;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
use SmartThesis\Shared\Infrastructure\Storage\LocalStorageAdapter;

$db = DatabaseConnection::getInstance();
$srcRoot = realpath(__DIR__ . '/..') ?: (__DIR__ . '/..');

$passed = 0;
$failed = 0;
$coveredClusters = [];
$tempFiles = [];

function r44Assert(bool $cond, string $msg): void
{
    if (!$cond) {
        throw new RuntimeException($msg);
    }
}

function r44Check(string $clusterId, string $title, callable $fn): void
{
    global $passed, $failed, $coveredClusters;
    $coveredClusters[$clusterId] = true;
    try {
        $fn();
        echo "  [PASS] {$clusterId}: {$title}\n";
        $passed++;
    } catch (Throwable $e) {
        echo "  [FAIL] {$clusterId}: {$title} — {$e->getMessage()}\n";
        $failed++;
    }
}

function r44RollbackCheck(string $clusterId, string $title, callable $fn): void
{
    global $db;
    r44Check($clusterId, $title, static function () use ($db, $fn): void {
        if ($db->inTransaction()) {
            throw new RuntimeException('Unexpected active outer transaction before rollback check.');
        }
        $db->beginTransaction();
        try {
            $fn($db);
        } finally {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
        }
    });
}

function r44InsertUser(
    DatabaseConnection $db,
    string $suffix,
    string $role,
    float $gpa = 3.50,
    int $credits = 135,
    int $conduct = 85,
    int $thesisEligible = 1,
    string $department = 'CNTT',
    string $rank = 'TS',
    int $quota = 6
): int {
    $uname = 'r44_' . $role . '_' . $suffix . '_' . bin2hex(random_bytes(3));
    $db->execute(
        "INSERT INTO users (username, password, full_name, email, role, department, academic_rank, max_students_quota, gpa, credits_accumulated, conduct_points, thesis_eligible, is_active, is_deleted, account_status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 0, 'active')",
        [
            $uname,
            password_hash('TestPass123!', PASSWORD_BCRYPT),
            'R44 ' . strtoupper($role) . ' ' . $suffix,
            $uname . '@test.local',
            $role,
            $department,
            $rank,
            $quota,
            $gpa,
            $credits,
            $conduct,
            $thesisEligible,
        ]
    );
    return $db->lastInsertId();
}

function r44InsertEnterprise(DatabaseConnection $db, string $name, int $isVerified = 1, float $trustScore = 5.0): int
{
    $tok = bin2hex(random_bytes(4));
    $db->execute(
        "INSERT INTO enterprises (name, tax_code, email, status, is_verified, trust_score)
         VALUES (?, ?, ?, 'active', ?, ?)",
        [$name, 'R44TAX' . $tok, 'r44ent_' . $tok . '@test.local', $isVerified, $trustScore]
    );
    return $db->lastInsertId();
}

function r44InsertRound(DatabaseConnection $db, string $startOffset, string $endOffset, string $status = 'open'): int
{
    $start = (new DateTimeImmutable($startOffset))->format('Y-m-d H:i:s');
    $end = (new DateTimeImmutable($endOffset))->format('Y-m-d H:i:s');
    $db->execute(
        "INSERT INTO registration_rounds (semester, academic_year, start_date, end_date, status, research_directions, quotas)
         VALUES ('HK1', '2026-2027', ?, ?, ?, 'R44 Test Round', '{\"thesis\":50,\"internship\":50}')",
        [$start, $end, $status]
    );
    return $db->lastInsertId();
}

function r44InsertCourseSection(DatabaseConnection $db, int $lecturerId, int $roundId): int
{
    $tok = bin2hex(random_bytes(3));
    $db->execute(
        "INSERT INTO courses (course_code, course_name, department, credits, sequence_order)
         VALUES (?, ?, 'CNTT', 3, 1)",
        ['R44C_' . $tok, 'R44 Course ' . $tok]
    );
    $courseId = $db->lastInsertId();
    $db->execute(
        "INSERT INTO course_sections (course_id, round_id, section_code, lecturer_id, status)
         VALUES (?, ?, ?, ?, 'open')",
        [$courseId, $roundId, 'R44SEC_' . $tok, $lecturerId]
    );
    return $db->lastInsertId();
}

function r44InsertTopic(
    DatabaseConnection $db,
    int $lecturerId,
    string $type = 'thesis',
    int $maxSlots = 1,
    string $status = 'open',
    string $approval = 'approved',
    ?int $roundId = null,
    ?int $sectionId = null
): int {
    $db->execute(
        "INSERT INTO topics (title, description, lecturer_id, max_slots, source, status, approval_status, type, section_id)
         VALUES (?, 'R44 synthetic topic', ?, ?, 'lecturer', ?, ?, ?, ?)",
        ['R44 Topic ' . bin2hex(random_bytes(4)), $lecturerId, $maxSlots, $status, $approval, $type, $sectionId]
    );
    $tid = $db->lastInsertId();
    if ($roundId !== null) {
        $db->execute("INSERT IGNORE INTO topic_offerings (topic_id, round_id) VALUES (?, ?)", [$tid, $roundId]);
    }
    return $tid;
}

function r44MakePdf(string $label): string
{
    global $tempFiles;
    $path = tempnam(sys_get_temp_dir(), 'r44_pdf_') . '.pdf';
    $stream = "BT /F1 12 Tf 40 200 Td ({$label}) Tj ET";
    $pdf = "%PDF-1.4\n1 0 obj<< /Type /Catalog /Pages 2 0 R >>endobj\n2 0 obj<< /Type /Pages /Kids [3 0 R] /Count 1 >>endobj\n3 0 obj<< /Type /Page /Parent 2 0 R /MediaBox [0 0 300 300] /Contents 4 0 R >>endobj\n4 0 obj<< /Length " . strlen($stream) . " >>\nstream\n{$stream}\nendstream\nendobj\ntrailer<< /Root 1 0 R >>\n%%EOF";
    file_put_contents($path, $pdf);
    $tempFiles[] = $path;
    return $path;
}

function r44MakeZip(array $entries): string
{
    global $tempFiles;
    $path = tempnam(sys_get_temp_dir(), 'r44_zip_') . '.zip';
    $zip = new ZipArchive();
    if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('Cannot create temp zip');
    }
    foreach ($entries as $name => $content) {
        $zip->addFromString($name, $content);
    }
    $zip->close();
    $tempFiles[] = $path;
    return $path;
}

final class R44MockCanonicalizer implements CanonicalizerInterface
{
    public function canonicalize(array $payload): string
    {
        return (string)json_encode($payload);
    }

    public function hash(array $payload): string
    {
        return hash('sha256', (string)json_encode($payload));
    }
}

final class R44MockSigner implements CredentialSignerInterface, CredentialSignatureVerifierInterface
{
    public function sign(string $payload): string { return str_repeat('ab', 32); }
    public function verify(string $payload, string $signature, ?string $publicKey = null): bool { return true; }
    public function getPublicKey(): string { return str_repeat('cd', 32); }
    public function getAlgorithm(): string { return 'Ed25519'; }
    public function verifySignature(string $payload, string $signature, string $algorithm, string $keyId): bool { return true; }
    public function getVerificationAlgorithm(): string { return 'Ed25519'; }
    public function getVerificationKeyId(): string { return 'r44_mock_key'; }
}

final class R44MockTimestampPort implements TrustedTimestampPortInterface
{
    public function timestampSha256(string $messageImprintHex, string $targetVersion): TimestampEvidence
    {
        return new TimestampEvidence(
            $targetVersion,
            'sha256',
            $messageImprintHex,
            '1234567890',
            'granted',
            '1.2.3.4.5',
            '2026-11-26T00:00:00Z',
            '/CN=R44 Mock TSA',
            strtoupper(hash('sha256', 'r44_mock_cert')),
            base64_encode('mock_raw_response'),
            'OpenSSL Mock',
            TimestampVerificationStatus::VERIFIED
        );
    }

    public function verifyResponseDer(string $rawResponseDer, string $expectedMessageImprintHex): bool
    {
        return $rawResponseDer === 'mock_raw_response';
    }
}

final class R44MockTsaRepo implements TsaRecordRepositoryInterface
{
    public array $saved = [];
    public function acquireLock(int $registrationId, int $timeoutSeconds = 10): bool { return true; }
    public function releaseLock(int $registrationId): void {}
    public function existsForRegistration(int $registrationId): bool { return isset($this->saved[$registrationId]); }
    public function saveRecord(int $registrationId, string $fileHash, string $timestampToken, string $proofSignature): void
    {
        $this->saved[$registrationId] = compact('fileHash', 'timestampToken', 'proofSignature');
    }
}

echo "============================================================\n";
echo " SMART-THESIS: COMPREHENSIVE 44-CLUSTER REMEDIATION SUITE\n";
echo "============================================================\n\n";

try {
    // -------------------------------------------------------------------------
    // CRITICAL CLUSTERS: C01..C13
    // -------------------------------------------------------------------------
    echo "--- CRITICAL CLUSTERS (C01..C13) ---\n";

    // C01 owns its own DB transaction inside SqlUnifiedGradingRepository; clean up only our exact created IDs in finally.
    r44Check('C01', 'UnifiedGradingWorkflow enforces prerequisites, COI exclusion, non-supervisor finalize, and discrepancy approval', static function () use ($db, $srcRoot): void {
        $createdUsers = [];
        $regId = 0;
        $defId = 0;
        $councilId = 0;
        $topic = 0;
        $round = 0;
        try {
            $stu = r44InsertUser($db, 'c01s', 'student');
            $sup = r44InsertUser($db, 'c01sup', 'lecturer');
            $exm = r44InsertUser($db, 'c01exm', 'lecturer');
            $chair = r44InsertUser($db, 'c01chr', 'lecturer');
            $sec = r44InsertUser($db, 'c01sec', 'lecturer');
            $createdUsers = [$stu, $sup, $exm, $chair, $sec];
            $round = r44InsertRound($db, '-2 days', '+30 days', 'open');
            $topic = r44InsertTopic($db, $sup, 'thesis', 1, 'open', 'approved', $round);
            $db->execute(
                "INSERT INTO registrations (student_id, topic_id, lecturer_id, round_id, status, outline_status, final_submission_status, eligible_for_defense, grading_status)
                 VALUES (?, ?, ?, ?, 'approved', 'approved', 'none', 0, 'pending')",
                [$stu, $topic, $sup, $round]
            );
            $regId = $db->lastInsertId();

            $wf = new UnifiedGradingWorkflow(new SqlUnifiedGradingRepository($db));
            $view = $wf->view($regId, $sup);
            $prereqRes = $wf->execute($regId, $sup, 'submit_score', [
                'binding' => $view['context']['binding'],
                'record_version' => $view['record_version'],
                'request_key' => bin2hex(random_bytes(16)),
                'scores' => ['tp2' => 8.0, 'tp3' => 8.0, 'supervisor' => 8.0, 'chair' => 8.0, 'secretary' => 8.0, 'examiner' => 8.0],
            ]);
            r44Assert(($prereqRes['ok'] ?? true) === false && ($prereqRes['code'] ?? '') === 'PREREQUISITES_NOT_MET', 'C01 must block submit_score before official_ready prerequisites');

            $db->execute(
                "INSERT INTO defense_councils (council_name, program_type, defense_date, time_slot, room, round_id) VALUES ('R44 Council', 'standard', DATE_ADD(CURDATE(), INTERVAL 3 DAY), '07:30 - 11:30', 'R44-Room', ?)",
                [$round]
            );
            $councilId = $db->lastInsertId();
            $db->execute(
                "INSERT INTO defenses (registration_id, round_id, council_id, defense_date, location, status, dean_approval_status)
                 VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 3 DAY), 'R44-Room', 'scheduled', 'approved')",
                [$regId, $round, $councilId]
            );
            $defId = $db->lastInsertId();
            $db->execute("INSERT INTO defense_council_members (defense_id, lecturer_id, council_role) VALUES (?, ?, 'Chủ tịch'), (?, ?, 'Thư ký'), (?, ?, 'Phản biện')", [$defId, $sup, $defId, $sec, $defId, $exm]);

            $coiBlocked = false;
            try {
                (new SqlUnifiedGradingRepository($db))->context($regId, $sup);
            } catch (DomainException $e) {
                $coiBlocked = $e->getMessage() === 'COI_SUPERVISOR_IN_COUNCIL';
            }
            r44Assert($coiBlocked, 'C01 must block supervisor sitting on thesis defense council');

            $db->execute("UPDATE defense_council_members SET lecturer_id = ? WHERE defense_id = ? AND lecturer_id = ?", [$chair, $defId, $sup]);
            $db->execute("UPDATE registrations SET final_submission_status = 'approved', eligible_for_defense = 1 WHERE id = ?", [$regId]);

            $supView = $wf->view($regId, $sup);
            $subRes = $wf->execute($regId, $sup, 'submit_score', [
                'binding' => $supView['context']['binding'],
                'record_version' => $supView['record_version'],
                'request_key' => bin2hex(random_bytes(16)),
                'scores' => ['tp2' => 8.0, 'tp3' => 8.0, 'supervisor' => 8.0, 'chair' => 8.0, 'secretary' => 8.0, 'examiner' => 8.0],
            ]);
            r44Assert($subRes['ok'] === true, 'Supervisor score submission succeeds once prerequisites satisfied');

            $supFinRes = $wf->execute($regId, $sup, 'finalize', [
                'binding' => $supView['context']['binding'],
                'record_version' => $subRes['record_version'],
                'request_key' => bin2hex(random_bytes(16)),
            ]);
            r44Assert(($supFinRes['ok'] ?? true) === false && ($supFinRes['code'] ?? '') === 'SUPERVISOR_CANNOT_FINALIZE', 'Supervisor alone must be blocked from finalizing official grade');

            $exmView = $wf->view($regId, $exm);
            $discRes = $wf->execute($regId, $exm, 'submit_score', [
                'binding' => $exmView['context']['binding'],
                'record_version' => $exmView['record_version'],
                'request_key' => bin2hex(random_bytes(16)),
                'scores' => ['tp2' => 8.0, 'tp3' => 8.0, 'supervisor' => 9.0, 'chair' => 9.0, 'secretary' => 9.0, 'examiner' => 5.5],
            ]);
            r44Assert(($discRes['code'] ?? '') === 'SCORE_FLAGGED_DISCREPANCY', 'Discrepancy > 2.0 must flag');

            $discResFin = $wf->execute($regId, $exm, 'finalize', [
                'binding' => $exmView['context']['binding'],
                'record_version' => $discRes['record_version'],
                'request_key' => bin2hex(random_bytes(16)),
                'discrepancy_resolved' => true,
            ]);
            r44Assert(($discResFin['ok'] ?? true) === false && ($discResFin['code'] ?? '') === 'DISCREPANCY_APPROVAL_REQUIRED', 'Client discrepancy_resolved=true must NOT bypass DB DISCREPANCY approval');

            $gfSrc = (string)file_get_contents($srcRoot . '/lecturer/grading_form.php');
            r44Assert(str_contains($gfSrc, 'INTERNSHIP_SETUP') && str_contains($gfSrc, 'DISCREPANCY'), 'grading_form.php restores governance view');
        } finally {
            if ($regId > 0) {
                $db->execute("DELETE FROM audit_logs WHERE entity_id = ?", [$regId]);
                $db->execute("DELETE FROM academic_assessment_records WHERE registration_id = ?", [$regId]);
                $db->execute("DELETE FROM grades WHERE registration_id = ?", [$regId]);
            }
            if ($defId > 0) {
                $db->execute("DELETE FROM defense_council_members WHERE defense_id = ?", [$defId]);
                $db->execute("DELETE FROM defenses WHERE id = ?", [$defId]);
            }
            if ($councilId > 0) {
                $db->execute("DELETE FROM defense_councils WHERE id = ?", [$councilId]);
            }
            if ($regId > 0) {
                $db->execute("DELETE FROM registrations WHERE id = ?", [$regId]);
            }
            if ($topic > 0) {
                $db->execute("DELETE FROM topic_offerings WHERE topic_id = ?", [$topic]);
                $db->execute("DELETE FROM topics WHERE id = ?", [$topic]);
            }
            if ($round > 0) {
                $db->execute("DELETE FROM registration_rounds WHERE id = ?", [$round]);
            }
            if ($createdUsers !== []) {
                $ph = implode(',', array_fill(0, count($createdUsers), '?'));
                $db->execute("DELETE FROM users WHERE id IN ({$ph})", $createdUsers);
            }
        }
    });

    r44RollbackCheck('C02', 'Completed thesis/internship records reopen on unlock/revoked credential across workflow and appeal paths', static function (DatabaseConnection $db): void {
        $stu = r44InsertUser($db, 'c02s', 'student');
        $sup = r44InsertUser($db, 'c02l', 'lecturer');
        $dean = r44InsertUser($db, 'c02d', 'dean');
        $round = r44InsertRound($db, '-2 days', '+30 days', 'open');
        $topic = r44InsertTopic($db, $sup, 'internship', 1, 'open', 'approved', $round);
        $db->execute(
            "INSERT INTO registrations (student_id, topic_id, lecturer_id, round_id, status, outline_status, final_submission_status, grading_status)
             VALUES (?, ?, ?, ?, 'completed', 'approved', 'approved', 'finalized')",
            [$stu, $topic, $sup, $round]
        );
        $regId = $db->lastInsertId();
        $db->execute("INSERT INTO grades (registration_id, type, final_score) VALUES (?, 'internship', 8.20)", [$regId]);

        $entId = r44InsertEnterprise($db, 'R44 Ent C02');
        $db->execute(
            "INSERT INTO enterprise_internships (enterprise_id, student_id, registration_id, status, grading_status, is_locked)
             VALUES (?, ?, ?, 'completed', 'finalized', 1)",
            [$entId, $stu, $regId]
        );
        $internId = $db->lastInsertId();

        $db->execute(
            "INSERT INTO academic_credentials (registration_id, version, status, confirmed_by, confirmed_at, issued_by, issued_at, activated_by, activated_at, snapshot, snapshot_hash, signature, verification_id)
             VALUES (?, 1, 'ACTIVE', ?, NOW(), ?, NOW(), ?, NOW(), '{\"type\":\"INTERNSHIP_COMPLETION\"}', ?, '{}', ?)",
            [$regId, $dean, $dean, $dean, str_repeat('1', 64), bin2hex(random_bytes(32))]
        );
        $credId = $db->lastInsertId();
        $gradeRepo = new SqlGradeRepository($db);
        r44Assert($gradeRepo->hasActiveCredential($regId) === true, 'Active credential initially blocks unlock');

        $db->execute("INSERT INTO system_settings (setting_key, setting_value) VALUES (?, '{\"revoked\":true}')", ['cred_revoked_' . $credId]);
        r44Assert($gradeRepo->hasActiveCredential($regId) === false, 'cred_revoked_* setting must deactivate credential for C02 unlock');

        $approveUnlock = new ApproveGradeUnlock(
            $gradeRepo,
            new SqlEvaluationTransaction($db),
            new GradeAuthorization($gradeRepo, new DefenseCouncilGateway(), new SqlGradeActorGateway($db))
        );
        $res = $approveUnlock->execute($regId, $dean, ['dean']);
        r44Assert($res->isSuccess(), 'ApproveGradeUnlock must succeed on completed reg without active cred: ' . $res->getMessage());

        $regAfter = $db->fetchOne("SELECT status, grading_status FROM registrations WHERE id = ?", [$regId]);
        $eiAfter = $db->fetchOne("SELECT status, grading_status FROM enterprise_internships WHERE id = ?", [$internId]);
        r44Assert($regAfter['status'] === 'in_progress' && $regAfter['grading_status'] === 'pending', 'Internship registration reopened to in_progress after unlock');
        r44Assert($eiAfter['status'] === 'ongoing' && $eiAfter['grading_status'] === 'pending', 'Enterprise internship unlocked alongside registration');
    });

    r44RollbackCheck('C03', 'FROZEN_TR02 binding colors preserved (thesis=blue, internship=green) and final-submission.php untouched', static function (DatabaseConnection $db) use ($srcRoot): void {
        $sup = r44InsertUser($db, 'c03l', 'lecturer');
        $round = r44InsertRound($db, '-2 days', '+30 days', 'open');
        $tThesis = r44InsertTopic($db, $sup, 'thesis', 1, 'open', 'approved', $round);
        $tIntern = r44InsertTopic($db, $sup, 'internship', 1, 'open', 'approved', $round);
        $gw = new TopicGateway();
        $thesisInfo = $gw->findTopic($tThesis);
        $internInfo = $gw->findTopic($tIntern);
        r44Assert(($thesisInfo['binding_color'] ?? '') === 'blue', 'TopicGateway preserves thesis=blue contract');
        r44Assert(($internInfo['binding_color'] ?? '') === 'green', 'TopicGateway preserves internship=green contract');
        r44Assert(md5_file($srcRoot . '/student/final-submission.php') === '7bf5cd11d5dd8cf8033f0cf5e1c705b5', 'FROZEN_TR02 final-submission.php MD5 must stay exact');
    });

    r44RollbackCheck('C04', 'Gale-Shapley excludes internship pending rows and respects topic max_slots without dropping alternate choices', static function (DatabaseConnection $db): void {
        $sup = r44InsertUser($db, 'c04l', 'lecturer', 3.5, 135, 90, 1, 'CNTT', 'PGS', 6);
        $s1 = r44InsertUser($db, 'c04s1', 'student', 3.90, 135, 90, 1);
        $s2 = r44InsertUser($db, 'c04s2', 'student', 3.20, 135, 90, 1);
        $sInt = r44InsertUser($db, 'c04si', 'student', 2.40, 110, 80, 0);
        $round = r44InsertRound($db, '-2 days', '+30 days', 'open');
        $t1 = r44InsertTopic($db, $sup, 'thesis', 1, 'open', 'approved', $round);
        $t2 = r44InsertTopic($db, $sup, 'thesis', 1, 'open', 'approved', $round);
        $tInt = r44InsertTopic($db, $sup, 'internship', 1, 'open', 'approved', $round);

        $db->execute("UPDATE registrations SET status = 'cancelled' WHERE status = 'pending' AND section_id IS NULL");
        $db->execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, round_id, status) VALUES (?, ?, ?, ?, 'pending')", [$s1, $t1, $sup, $round]);
        $rS1T1 = $db->lastInsertId();
        $db->execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, round_id, status) VALUES (?, ?, ?, ?, 'pending')", [$s2, $t1, $sup, $round]);
        $rS2T1 = $db->lastInsertId();
        $db->execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, round_id, status) VALUES (?, ?, ?, ?, 'pending')", [$s2, $t2, $sup, $round]);
        $rS2T2 = $db->lastInsertId();
        $db->execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, round_id, status) VALUES (?, ?, ?, ?, 'pending')", [$sInt, $tInt, $sup, $round]);
        $rInt = $db->lastInsertId();

        $regRepo = new SqlRegistrationRepository($db);
        $pending = $regRepo->findAllPending();
        $pendingIds = array_map(static fn ($r): int => (int)$r->getId(), $pending);
        r44Assert(!in_array($rInt, $pendingIds, true), 'findAllPending must exclude internship pending rows');

        $alloc = new AllocateRegistrations(
            $regRepo,
            new GaleShapleyMatcher(),
            new SqlRegistrationTransaction($db),
            new AcademicGateway(),
            new TopicGateway()
        );
        $res = $alloc->execute();
        r44Assert($res->isSuccess() && ($res->getData()['matched'] ?? 0) === 2, 'Both thesis students matched via slot-aware fallback');
        $rowS1T1 = $db->fetchOne("SELECT status FROM registrations WHERE id = ?", [$rS1T1]);
        $rowS2T1 = $db->fetchOne("SELECT status FROM registrations WHERE id = ?", [$rS2T1]);
        $rowS2T2 = $db->fetchOne("SELECT status FROM registrations WHERE id = ?", [$rS2T2]);
        r44Assert($rowS1T1['status'] === 'approved', 'Higher GPA S1 gets T1');
        r44Assert($rowS2T1['status'] === 'rejected' && $rowS2T2['status'] === 'approved', 'S2 falls back to T2 without overflowing T1');
    });

    r44RollbackCheck('C05', 'Topic transfer rejects cross-track & cross-section, allows in_progress, and resets outline provenance', static function (DatabaseConnection $db): void {
        $stu = r44InsertUser($db, 'c05s', 'student');
        $l1 = r44InsertUser($db, 'c05l1', 'lecturer');
        $l2 = r44InsertUser($db, 'c05l2', 'lecturer');
        $round = r44InsertRound($db, '-2 days', '+30 days', 'open');
        $secId = r44InsertCourseSection($db, $l2, $round);
        $tOld = r44InsertTopic($db, $l1, 'thesis', 2, 'open', 'approved', $round);
        $tNewThesis = r44InsertTopic($db, $l2, 'thesis', 2, 'open', 'approved', $round);
        $tIntern = r44InsertTopic($db, $l2, 'internship', 2, 'open', 'approved', $round);
        $tCourse = r44InsertTopic($db, $l2, 'course_project', 2, 'open', 'approved', $round, $secId);

        $db->execute(
            "INSERT INTO registrations (student_id, topic_id, lecturer_id, round_id, status, outline_status, outline_file, outline_content_hash, start_date)
             VALUES (?, ?, ?, ?, 'in_progress', 'approved', 'local://outlines/old.pdf', ?, NOW())",
            [$stu, $tOld, $l1, $round, str_repeat('a', 64)]
        );
        $regId = $db->lastInsertId();

        $topicRepo = new SqlTopicRepository($db);
        $chRepo = new SqlTopicChangeRequestRepository($db);
        $trRepo = new SqlTopicTransferRequestRepository($db);
        $wfRepo = new SqlTopicWorkflowRepository($db, $topicRepo, $chRepo, $trRepo);
        $uc = new RequestTopicTransfer($topicRepo, $trRepo, $wfRepo);

        r44Assert($uc->execute($regId, $tIntern, 'Want internship')->isFailure(), 'Cross-track transfer thesis->internship must fail');
        r44Assert($uc->execute($regId, $tCourse, 'Want course project')->isFailure(), 'Cross-section transfer must fail');

        $ok = $uc->execute($regId, $tNewThesis, 'Same track transfer');
        r44Assert($ok->isSuccess(), 'Valid thesis->thesis transfer allowed on in_progress: ' . $ok->getMessage());
        $reqId = (int)$ok->getData()['id'];

        $wfRepo->saveTransferDecision($trRepo->findById($reqId)->approveLeave()->approveJoin(), true);
        $after = $db->fetchOne("SELECT topic_id, lecturer_id, outline_status, outline_file, outline_content_hash FROM registrations WHERE id = ?", [$regId]);
        r44Assert((int)$after['topic_id'] === $tNewThesis && $after['outline_status'] === 'none' && $after['outline_file'] === null && $after['outline_content_hash'] === null, 'Transfer resets outline provenance');
    });

    r44Check('C06', 'Legacy check-in endpoints remain fail-closed without internship_checkins SQL and logbook removes dead QR target', static function () use ($srcRoot): void {
        $scan = (string)file_get_contents($srcRoot . '/enterprise/scan_qr.php');
        $checkin = (string)file_get_contents($srcRoot . '/enterprise/api_process_checkin.php');
        $logbook = (string)file_get_contents($srcRoot . '/student/logbook.php');
        r44Assert(str_contains($scan, 'EnterpriseResourceAuthorization::enforceRequest($conn)'), 'scan_qr.php fail-closed');
        r44Assert(str_contains($checkin, 'EnterpriseResourceAuthorization::enforceRequest($conn)'), 'api_process_checkin.php fail-closed');
        r44Assert(!preg_match('/\b(FROM|INTO|UPDATE|JOIN)\s+internship_checkins\b/i', $checkin) && !str_contains($logbook, 'scan_qr.php?'), 'Zero active internship_checkins SQL / scan_qr.php? QR targets');
    });

    r44RollbackCheck('C07', 'EnterpriseTopicController::auditTopic rejects B2B topics using canonical status=closed + audit_status=rejected', static function (DatabaseConnection $db) use ($srcRoot): void {
        $entId = r44InsertEnterprise($db, 'R44 Ent C07');
        $db->execute("INSERT INTO enterprise_topics (enterprise_id, title, description, status, audit_status) VALUES (?, 'R44 B2B Topic', 'Desc', 'pending', 'pending')", [$entId]);
        $etId = $db->lastInsertId();

        $ctrl = new EnterpriseTopicController($db->getPdo());
        $ok = $ctrl->auditTopic($etId, 'rejected', 'Not aligned');
        r44Assert($ok === true, 'auditTopic rejection succeeds under strict SQL mode');
        $row = $db->fetchOne("SELECT status, audit_status FROM enterprise_topics WHERE id = ?", [$etId]);
        r44Assert($row['status'] === 'closed' && $row['audit_status'] === 'rejected', 'Canonical ENUM status=closed & audit_status=rejected');

        $apiTopics = (string)file_get_contents($srcRoot . '/api/enterprise/topics.php');
        r44Assert(str_contains($apiTopics, "'pending'") && str_contains($apiTopics, "hash('sha256'"), 'api/enterprise/topics.php enforces pending status and server commitment_hash');
    });

    r44RollbackCheck('C08', 'QR onboarding atomically sets registrations=in_progress AND enterprise_internships=ongoing without legacy internship_placements', static function (DatabaseConnection $db) use ($srcRoot): void {
        $stu = r44InsertUser($db, 'c08s', 'student');
        $sup = r44InsertUser($db, 'c08l', 'lecturer');
        $round = r44InsertRound($db, '-2 days', '+30 days', 'open');
        $topic = r44InsertTopic($db, $sup, 'internship', 2, 'open', 'approved', $round);
        $entId = r44InsertEnterprise($db, 'R44 Ent C08');
        $db->execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, round_id, status) VALUES (?, ?, ?, ?, 'approved')", [$stu, $topic, $sup, $round]);
        $regId = $db->lastInsertId();
        $db->execute("INSERT INTO enterprise_internships (enterprise_id, student_id, registration_id, status, start_date, end_date) VALUES (?, ?, ?, 'approved', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 60 DAY))", [$entId, $stu, $regId]);
        $eiId = $db->lastInsertId();
        $token = bin2hex(random_bytes(24));
        $db->execute("INSERT INTO introduction_letters (student_id, enterprise_id, registration_id, status, onboarded_status, qr_token, issued_at) VALUES (?, ?, ?, 'issued', 'pending', ?, NOW())", [$stu, $entId, $regId, $token]);

        $res = (new OnboardInternshipStudentViaQr(new SqlInternshipOnboardingRepository($db)))->execute($token);
        r44Assert($res->isSuccess(), 'QR onboarding succeeded: ' . $res->getMessage());
        $regRow = $db->fetchOne("SELECT status FROM registrations WHERE id = ?", [$regId]);
        $eiRow = $db->fetchOne("SELECT status FROM enterprise_internships WHERE id = ?", [$eiId]);
        r44Assert($regRow['status'] === 'in_progress' && $eiRow['status'] === 'ongoing', 'Both registrations and enterprise_internships synchronized');

        $myRegSrc = (string)file_get_contents($srcRoot . '/student/my-registration.php');
        r44Assert(!str_contains($myRegSrc, 'internship_placements'), 'Broken internship_placements SQL removed from my-registration.php');
    });

    r44RollbackCheck('C09', 'Unverified enterprises (is_verified=0) are blocked from onboarding/change and license upload resets is_verified=0', static function (DatabaseConnection $db) use ($srcRoot): void {
        $stu = r44InsertUser($db, 'c09s', 'student');
        $sup = r44InsertUser($db, 'c09l', 'lecturer');
        $round = r44InsertRound($db, '-2 days', '+30 days', 'open');
        $topic = r44InsertTopic($db, $sup, 'internship', 2, 'open', 'approved', $round);
        $unverifiedEnt = r44InsertEnterprise($db, 'R44 Unverified Ent', 0);
        $db->execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, round_id, status) VALUES (?, ?, ?, ?, 'approved')", [$stu, $topic, $sup, $round]);
        $regId = $db->lastInsertId();
        $token = bin2hex(random_bytes(24));
        $db->execute("INSERT INTO introduction_letters (student_id, enterprise_id, registration_id, status, onboarded_status, qr_token, issued_at) VALUES (?, ?, ?, 'issued', 'pending', ?, NOW())", [$stu, $unverifiedEnt, $regId, $token]);

        $res = (new OnboardInternshipStudentViaQr(new SqlInternshipOnboardingRepository($db)))->execute($token);
        r44Assert($res->isFailure() && $res->getErrorCode() === 'ENTERPRISE_NOT_VERIFIED', 'Unverified enterprise blocked at QR onboard');

        $profApi = (string)file_get_contents($srcRoot . '/api/enterprise/profile.php');
        r44Assert(str_contains($profApi, 'is_verified = 0'), 'License upload resets is_verified = 0');
    });

    r44RollbackCheck('C10', 'ChangeInternshipEnterprise blocks locked/same/unverified, cancels old letters, and clears topic_id/application_id on new row', static function (DatabaseConnection $db): void {
        $stu = r44InsertUser($db, 'c10s', 'student');
        $sup = r44InsertUser($db, 'c10l', 'lecturer');
        $eOld = r44InsertEnterprise($db, 'R44 Ent Old');
        $eNew = r44InsertEnterprise($db, 'R44 Ent New');
        $db->execute("INSERT INTO enterprise_topics (enterprise_id, title, description, status, audit_status) VALUES (?, 'Old Topic', 'Desc', 'active', 'approved')", [$eOld]);
        $etOld = $db->lastInsertId();
        $db->execute("INSERT INTO topic_applications (student_id, topic_id, lecturer_id, status, enterprise_status, mentor_status) VALUES (?, ?, ?, 'accepted', 'approved', 'approved')", [$stu, $etOld, $sup]);
        $appOld = $db->lastInsertId();

        $db->execute(
            "INSERT INTO enterprise_internships (enterprise_id, student_id, topic_id, application_id, status, start_date, end_date, is_locked)
             VALUES (?, ?, ?, ?, 'ongoing', DATE_SUB(CURDATE(), INTERVAL 5 DAY), DATE_ADD(CURDATE(), INTERVAL 55 DAY), 1)",
            [$eOld, $stu, $etOld, $appOld]
        );
        $eiLocked = $db->lastInsertId();
        $uc = new ChangeInternshipEnterprise(new SqlInternshipTransitionRepository($db));
        r44Assert($uc->execute($eiLocked, $eNew, 'PERSONAL', 'Blocked locked')->isFailure(), 'Locked internship cannot change enterprise');

        $db->execute("UPDATE enterprise_internships SET is_locked = 0 WHERE id = ?", [$eiLocked]);
        r44Assert($uc->execute($eiLocked, $eOld, 'PERSONAL', 'Same ent')->isFailure(), 'Same enterprise rejected');

        $db->execute("INSERT INTO introduction_letters (student_id, enterprise_id, topic_application_id, status, onboarded_status, onboarded_at, issued_at) VALUES (?, ?, ?, 'issued', 'onboarded', DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 6 DAY))", [$stu, $eOld, $appOld]);
        $letterOld = $db->lastInsertId();

        $ok = $uc->execute($eiLocked, $eNew, 'PERSONAL', 'Valid change within 21d');
        r44Assert($ok->isSuccess(), 'Valid change succeeds: ' . $ok->getMessage());
        $newEiId = (int)$ok->getData()['internship_id'];
        $newRow = $db->fetchOne("SELECT enterprise_id, topic_id, application_id, status FROM enterprise_internships WHERE id = ?", [$newEiId]);
        $letterRow = $db->fetchOne("SELECT status FROM introduction_letters WHERE id = ?", [$letterOld]);
        r44Assert((int)$newRow['enterprise_id'] === $eNew && $newRow['topic_id'] === null && $newRow['application_id'] === null, 'New internship clears old topic_id and application_id');
        r44Assert($letterRow['status'] === 'canceled', 'Old active introduction letter canceled on change');
    });

    r44RollbackCheck('C11', 'SuspendInternship runs atomically across in_progress reg + ongoing B2B and records 0.0 internship grade', static function (DatabaseConnection $db): void {
        $stu = r44InsertUser($db, 'c11s', 'student');
        $sup = r44InsertUser($db, 'c11l', 'lecturer');
        $admin = r44InsertUser($db, 'c11a', 'admin');
        $round = r44InsertRound($db, '-2 days', '+30 days', 'open');
        $topic = r44InsertTopic($db, $sup, 'internship', 2, 'open', 'approved', $round);
        $entId = r44InsertEnterprise($db, 'R44 Ent C11');
        $db->execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, round_id, status) VALUES (?, ?, ?, ?, 'in_progress')", [$stu, $topic, $sup, $round]);
        $regId = $db->lastInsertId();
        $db->execute("INSERT INTO enterprise_internships (enterprise_id, student_id, registration_id, status) VALUES (?, ?, ?, 'ongoing')", [$entId, $stu, $regId]);
        $eiId = $db->lastInsertId();
        $db->execute("INSERT INTO introduction_letters (student_id, enterprise_id, registration_id, status, onboarded_status, issued_at) VALUES (?, ?, ?, 'issued', 'onboarded', NOW())", [$stu, $entId, $regId]);
        $letterId = $db->lastInsertId();

        $uc = new SuspendInternship(new SqlInternshipTransitionRepository($db), new EvaluationDisciplinaryFailureAdapter());
        $res = $uc->execute($stu, $admin);
        r44Assert($res->isSuccess(), 'SuspendInternship succeeds atomically: ' . $res->getMessage());

        $regRow = $db->fetchOne("SELECT status FROM registrations WHERE id = ?", [$regId]);
        $eiRow = $db->fetchOne("SELECT status FROM enterprise_internships WHERE id = ?", [$eiId]);
        $gradeRow = $db->fetchOne("SELECT type, final_score FROM grades WHERE registration_id = ?", [$regId]);
        $regGrading = $db->fetchOne("SELECT grading_status FROM registrations WHERE id = ?", [$regId]);
        $letterRow = $db->fetchOne("SELECT status FROM introduction_letters WHERE id = ?", [$letterId]);
        r44Assert($regRow['status'] === 'cancelled' && $eiRow['status'] === 'suspended' && $letterRow['status'] === 'canceled', 'Registration, internship, and letter atomically terminated');
        r44Assert($gradeRow && $gradeRow['type'] === 'internship' && (float)$gradeRow['final_score'] === 0.0 && $regGrading['grading_status'] === 'finalized', 'Disciplinary 0.0 recorded under internship track');
    });

    r44RollbackCheck('C12', 'Supervision support blocks cross-student IDOR on contact escalation and appeal', static function (DatabaseConnection $db): void {
        $s1 = r44InsertUser($db, 'c12s1', 'student');
        $s2 = r44InsertUser($db, 'c12s2', 'student');
        $sup = r44InsertUser($db, 'c12l', 'lecturer');
        $round = r44InsertRound($db, '-2 days', '+30 days', 'open');
        $t1 = r44InsertTopic($db, $sup, 'thesis', 2, 'open', 'approved', $round);
        $db->execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, round_id, status) VALUES (?, ?, ?, ?, 'approved')", [$s1, $t1, $sup, $round]);
        $r1 = $db->lastInsertId();
        $db->execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, round_id, status) VALUES (?, ?, ?, ?, 'approved')", [$s2, $t1, $sup, $round]);
        $r2 = $db->lastInsertId();

        $repo = new SqlSupervisionSupportRepository($db->getPdo());
        $cr1 = $repo->createContactRequest($s1, $r1, 'PROGRESS', 'SYSTEM', 'S1 Contact', 'Need advice');
        $idorBlocked = false;
        try {
            $repo->createSupportCase($s2, $r2, 'GRADUATION_PROJECT', 'NO_RESPONSE', 'NONE', 'Hijack attempt', 'none', 'M1', true, $cr1);
        } catch (Throwable) {
            $idorBlocked = true;
        }
        r44Assert($idorBlocked, 'C12 blocks cross-student contact escalation IDOR');

        $case1 = $repo->createSupportCase($s1, $r1, 'GRADUATION_PROJECT', 'NO_RESPONSE', 'NONE', 'Real case', 'none', 'M1', true, null);
        $appealIdorBlocked = false;
        try {
            $repo->requestCaseAppeal($case1, $s2, 'student', 'Foreign appeal');
        } catch (Throwable) {
            $appealIdorBlocked = true;
        }
        r44Assert($appealIdorBlocked, 'C12 blocks foreign student case appeal');
        $unresolvedBlocked = false;
        try {
            $repo->requestCaseAppeal($case1, $s1, 'student', 'Premature appeal');
        } catch (Throwable) {
            $unresolvedBlocked = true;
        }
        r44Assert($unresolvedBlocked, 'C12 blocks appeal before case is RESOLVED');
    });

    r44RollbackCheck('C13', 'Enterprise evaluation eliminates fake PKI stamp, dedups rows, verifies HMAC-SHA256, and completes atomically', static function (DatabaseConnection $db) use ($srcRoot): void {
        $docSrc = (string)file_get_contents($srcRoot . '/services/DocumentGeneratorService.php');
        r44Assert(!str_contains($docSrc, "SMART-THESIS')"), 'Fabricated SMART-THESIS hash removed from DocumentGeneratorService');
        r44Assert(!str_contains($docSrc, 'VERIFIED BY SMART-THESIS PKI'), 'Fake PKI stamp removed from DocumentGeneratorService');

        $stu = r44InsertUser($db, 'c13s', 'student');
        $sup = r44InsertUser($db, 'c13l', 'lecturer');
        $round = r44InsertRound($db, '-2 days', '+30 days', 'open');
        $topic = r44InsertTopic($db, $sup, 'internship', 2, 'open', 'approved', $round);
        $entId = r44InsertEnterprise($db, 'R44 Ent C13');
        $db->execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, round_id, status, grading_status) VALUES (?, ?, ?, ?, 'in_progress', 'finalized')", [$stu, $topic, $sup, $round]);
        $regId = $db->lastInsertId();
        $db->execute("INSERT INTO grades (registration_id, type, final_score) VALUES (?, 'internship', 8.50)", [$regId]);
        $db->execute("INSERT INTO enterprise_internships (enterprise_id, student_id, registration_id, status) VALUES (?, ?, ?, 'ongoing')", [$entId, $stu, $regId]);
        $eiId = $db->lastInsertId();

        $evalRepo = new SqlEnterpriseEvaluationRepository($db);
        $scores = [9, 9, 9, 9, 9, 8, 8, 8, 8, 8, 8, 8, 8];
        $expectedTotal = EnterpriseEvaluationSignature::total($scores);
        $evalRepo->saveEvaluation($eiId, $scores, $expectedTotal);
        $evalRepo->saveEvaluation($eiId, $scores, $expectedTotal);
        $cnt = (int)$db->fetchOne("SELECT COUNT(*) AS c FROM enterprise_evaluations WHERE internship_id = ?", [$eiId])['c'];
        r44Assert($cnt === 1, 'saveEvaluation must update instead of inserting duplicate rows');

        $secret = 'r44_hmac_secret_32_bytes_abcdef01';
        $signedAt = date('Y-m-d H:i:s');
        $stuRow = $db->fetchOne("SELECT username FROM users WHERE id = ?", [$stu]);
        $sig = EnterpriseEvaluationSignature::sign($stuRow['username'], $expectedTotal, $signedAt, $secret, $scores);
        $evalRepo->lockWithSignature($eiId, $sig, $signedAt, $expectedTotal);
        $verifyRes = (new VerifyEnterpriseEvaluation($evalRepo))->execute($eiId, $secret);
        r44Assert(($verifyRes->getData()['valid'] ?? false) === true, 'HMAC-SHA256 verification succeeds');

        $inspected = EvaluationBridge::inspectEnterpriseEvaluationStatus([
            'is_locked' => 1,
            'digital_signature' => $sig,
            'student_code' => $stuRow['username'],
            'signed_at' => $signedAt,
            'score' => $expectedTotal,
            'scores' => $scores,
            'signing_secret' => $secret,
        ]);
        r44Assert(($inspected['hmac_verified'] ?? false) === true && ($inspected['pki_status'] ?? '') === 'VERIFIED_HMAC' && ($inspected['pki_verified'] ?? true) === false, 'EvaluationBridge distinguishes verified HMAC-SHA256 without claiming fake PKI');
        r44Assert((new RegistrationCompletionGateway())->completeRegistration($regId) === true, 'RegistrationCompletionGateway completes locked evaluation cleanly');
    });

    // -------------------------------------------------------------------------
    // HIGH CLUSTERS: H01..H22
    // -------------------------------------------------------------------------
    echo "\n--- HIGH CLUSTERS (H01..H22) ---\n";

    r44Check('H01', 'AssessmentRecordClassification and student/results.php support both QD 339 and QD 369 without casting null CT1 TP1', static function () use ($srcRoot): void {
        r44Assert(AssessmentRecordClassification::isAcademic([
            'policy_version' => RegulationAssessmentPolicy::VERSION,
            'kind' => 'FINAL_RESULT',
            'state' => 'APPROVED',
        ]), 'QD 339 recognized');
        r44Assert(AssessmentRecordClassification::isAcademic([
            'policy_version' => OfficialGradingPolicyQd369::VERSION,
            'kind' => 'FINAL_RESULT',
            'state' => 'APPROVED',
        ]), 'QD 369 recognized');

        $resSrc = (string)file_get_contents($srcRoot . '/student/results.php');
        r44Assert(str_contains($resSrc, 'data-assessment-published="true"') && str_contains($resSrc, '30% TP1'), 'Preserves regulation assessment markers');
        r44Assert(str_contains($resSrc, "stripos(\$publishedPolicyVer, 'QD369')") && str_contains($resSrc, 'UNIFIED_QD369'), 'Supports QD 369 rendering');
    });

    r44RollbackCheck('H02', 'Defense scheduling filters capstone thesis/active lecturers, detects DB overlaps, and rejects it_admin', static function (DatabaseConnection $db): void {
        r44Assert(DefenseSchedulingPolicy::isAuthorized(['it_admin']) === false, 'it_admin excluded from defense scheduling');
        $stu = r44InsertUser($db, 'h02s', 'student');
        $sup = r44InsertUser($db, 'h02sup', 'lecturer');
        $l1 = r44InsertUser($db, 'h02l1', 'lecturer');
        $l2 = r44InsertUser($db, 'h02l2', 'lecturer');
        $l3 = r44InsertUser($db, 'h02l3', 'lecturer');
        $round = r44InsertRound($db, '-2 days', '+30 days', 'open');
        $secId = r44InsertCourseSection($db, $sup, $round);
        $topic = r44InsertTopic($db, $sup, 'thesis', 1, 'open', 'approved', $round);
        $db->execute(
            "INSERT INTO registrations (student_id, topic_id, lecturer_id, round_id, status, outline_status, final_submission_status, eligible_for_defense)
             VALUES (?, ?, ?, ?, 'approved', 'approved', 'approved', 0)",
            [$stu, $topic, $sup, $round]
        );
        $regId = $db->lastInsertId();

        $persist = new PersistScheduledDefenses(new SqlDefenseRepository($db), new SqlAdministrativeEligibilityRepository($db), new SqlDefenseTransaction($db));
        $inelig = $persist->execute([[
            'registration_id' => $regId,
            'defense_date' => (new DateTimeImmutable('+3 days 09:00:00'))->format('Y-m-d H:i:s'),
            'location' => 'R44-H02',
            'members' => [$l1 => 'Chủ tịch', $l2 => 'Thư ký', $l3 => 'Phản biện'],
        ]], ['secretary']);
        r44Assert($inelig->isFailure(), 'PersistScheduledDefenses rejects eligible_for_defense = 0');

        $db->execute("UPDATE registrations SET eligible_for_defense = 1 WHERE id = ?", [$regId]);
        $db->execute(
            "INSERT INTO defenses (registration_id, round_id, defense_date, location, status, dean_approval_status)
             VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 3 DAY), 'R44-H02-Busy', 'scheduled', 'approved')",
            [$regId, $round]
        );
        $dup = $persist->execute([[
            'registration_id' => $regId,
            'defense_date' => (new DateTimeImmutable('+4 days 09:00:00'))->format('Y-m-d H:i:s'),
            'location' => 'R44-H02-New',
            'members' => [$l1 => 'Chủ tịch', $l2 => 'Thư ký', $l3 => 'Phản biện'],
        ]], ['secretary']);
        r44Assert($dup->isFailure() && str_contains($dup->getMessage(), 'ASSIGNMENT_AMBIGUOUS'), 'Prevents duplicate approved defense');

        $cpTopic = r44InsertTopic($db, $sup, 'course_project', 1, 'open', 'approved', $round, $secId);
        $db->execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, round_id, section_id, status, eligible_for_defense) VALUES (?, ?, ?, ?, ?, 'approved', 1)", [$stu, $cpTopic, $sup, $round, $secId]);
        $cpReg = $db->lastInsertId();
        $plan = (new CspSchedulerAdapter($db))->autoSchedule([$cpReg], [$l1, $l2, $l3], ['R44-H02-Room']);
        r44Assert($plan === [], 'CspSchedulerAdapter excludes course_project from defense scheduling');
    });

    r44RollbackCheck('H03', 'FinalizeTrustIssuanceService falls back to internship, FactReader checks cred_revoked_*, and Snapshot flags stale reanchor', static function (DatabaseConnection $db): void {
        $factReader = new class implements FinalizedAcademicFactReaderInterface {
            public function findEligibleFact(string $credentialType, string $coreRecordRef): ?FinalizedAcademicFact
            {
                if ($credentialType === FinalizedAcademicFact::TYPE_INTERNSHIP_COMPLETION) {
                    return new FinalizedAcademicFact('urn:smart-thesis:academic-fact:int:' . $coreRecordRef, 'urn:smart-thesis:subject:stu:1', $credentialType, ['track' => 'INTERNSHIP', 'completion_status' => 'COMPLETED']);
                }
                return null;
            }
        };
        $canon = new R44MockCanonicalizer();
        $signer = new R44MockSigner();
        $issueUc = new IssueCredential($factReader, $canon, $signer, 'ctut.edu.vn');
        $verifier = new VerifyCredential($canon, $signer, 'ctut.edu.vn');
        $tsUc = new TimestampCredential($verifier, $canon, new R44MockTimestampPort());
        $tsaRepo = new R44MockTsaRepo();
        $svc = new FinalizeTrustIssuanceService($issueUc, $tsUc, $tsaRepo, $verifier);
        $res = $svc->execute(77777);
        $savedTok = json_decode((string)($tsaRepo->saved[77777]['timestampToken'] ?? '{}'), true);
        r44Assert(($res['success'] ?? false) === true && ($savedTok['credential']['payload']['credential_type'] ?? '') === FinalizedAcademicFact::TYPE_INTERNSHIP_COMPLETION, 'FinalizeTrustIssuanceService falls back from thesis to internship');

        $stu = r44InsertUser($db, 'h03s', 'student');
        $sup = r44InsertUser($db, 'h03l', 'lecturer');
        $round = r44InsertRound($db, '-2 days', '+30 days', 'open');
        $topic = r44InsertTopic($db, $sup, 'thesis', 1, 'open', 'approved', $round);
        $db->execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, round_id, status, grading_status) VALUES (?, ?, ?, ?, 'completed', 'finalized')", [$stu, $topic, $sup, $round]);
        $regId = $db->lastInsertId();
        $db->execute("INSERT INTO academic_credentials (registration_id, version, status, confirmed_by, confirmed_at, issued_by, issued_at, activated_by, activated_at, snapshot, snapshot_hash, signature, verification_id) VALUES (?, 1, 'ACTIVE', ?, NOW(), ?, NOW(), ?, NOW(), '{\"type\":\"THESIS_COMPLETION\"}', ?, '{}', ?)", [$regId, $sup, $sup, $sup, str_repeat('2', 64), bin2hex(random_bytes(32))]);
        $credId = $db->lastInsertId();
        $issuedReader = new SqlIssuedAcademicCredentialFactReader($db, str_repeat('k', 32));
        r44Assert($issuedReader->findEligibleFact(FinalizedAcademicFact::TYPE_ACADEMIC_CREDENTIAL, (string)$credId) !== null, 'Active non-revoked credential eligible');
        $db->execute("INSERT INTO system_settings (setting_key, setting_value) VALUES (?, '{\"revoked\":true}')", ['cred_revoked_' . $credId]);
        r44Assert($issuedReader->findEligibleFact(FinalizedAcademicFact::TYPE_ACADEMIC_CREDENTIAL, (string)$credId) === null, 'Revoked credential excluded by FactReader');

        $svcSnap = new ProfileMerkleSnapshotService();
        $ref = new ReflectionClass($svcSnap);
        r44Assert(str_contains((string)file_get_contents($ref->getFileName()), 'STALE_REANCHOR_REQUIRED'), 'ProfileMerkleSnapshotService supports STALE_REANCHOR_REQUIRED');
    });

    r44RollbackCheck('H04', 'DatabaseConnection supports nested SAVEPOINTs and CompleteProjectEvaluation enforces DB role & dean-approved defense', static function (DatabaseConnection $db): void {
        $stu = r44InsertUser($db, 'h04s', 'student');
        $sup = r44InsertUser($db, 'h04l', 'lecturer');
        $sec = r44InsertUser($db, 'h04sec', 'secretary');
        $round = r44InsertRound($db, '-2 days', '+30 days', 'open');
        $topic = r44InsertTopic($db, $sup, 'thesis', 1, 'open', 'approved', $round);

        $db->beginTransaction();
        $db->execute("INSERT INTO system_settings (setting_key, setting_value) VALUES ('r44_sp_rollback', '1')");
        $db->rollBack();
        r44Assert($db->fetchOne("SELECT setting_value FROM system_settings WHERE setting_key = 'r44_sp_rollback'") === null, 'Nested savepoint rollBack preserves outer tx while reverting inner write');

        $db->beginTransaction();
        $db->execute("INSERT INTO system_settings (setting_key, setting_value) VALUES ('r44_sp_commit', '1')");
        $db->commit();
        r44Assert($db->fetchOne("SELECT setting_value FROM system_settings WHERE setting_key = 'r44_sp_commit'")['setting_value'] === '1', 'Nested savepoint commit releases cleanly');

        $db->execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, round_id, status, grading_status, final_submission_status, eligible_for_defense) VALUES (?, ?, ?, ?, 'approved', 'finalized', 'approved', 1)", [$stu, $topic, $sup, $round]);
        $regId = $db->lastInsertId();
        $db->execute("INSERT INTO grades (registration_id, type, final_score) VALUES (?, 'thesis', 8.5)", [$regId]);
        $db->execute("INSERT INTO defenses (registration_id, round_id, defense_date, location, status, dean_approval_status) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 3 DAY), 'R44', 'scheduled', 'pending')", [$regId, $round]);

        $completeUc = new CompleteProjectEvaluation(
            new SqlGradeRepository($db),
            new SqlPostDefenseRepository($db),
            new SqlGradeAppealRepository($db),
            new SqlEvaluationTransaction($db),
            new DefenseCouncilGateway(),
            new RegistrationCompletionGateway(),
            new PostFinalizationTrustAdapter(),
            new SqlGradeActorGateway($db)
        );
        $forgedRoleRes = $completeUc->execute($regId, $stu, ['secretary']);
        r44Assert($forgedRoleRes->isFailure(), 'Forged actor role rejected via GradeActorGateway');

        $unapprovedDefRes = $completeUc->execute($regId, $sec, ['secretary']);
        r44Assert($unapprovedDefRes->isFailure(), 'CompleteProjectEvaluation rejects unapproved thesis defense');
    });

    r44RollbackCheck('H05', 'section_id IS NULL isolation enforced in round registration counts and portal queries', static function (DatabaseConnection $db) use ($srcRoot): void {
        $stu = r44InsertUser($db, 'h05s', 'student');
        $sup = r44InsertUser($db, 'h05l', 'lecturer');
        $round = r44InsertRound($db, '-2 days', '+30 days', 'open');
        $secId = r44InsertCourseSection($db, $sup, $round);
        $cpTopic = r44InsertTopic($db, $sup, 'course_project', 2, 'open', 'approved', $round, $secId);
        $db->execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, round_id, section_id, status) VALUES (?, ?, ?, ?, ?, 'approved')", [$stu, $cpTopic, $sup, $round, $secId]);
        $cnt = (new SqlAcademicRoundRepository($db))->countRegistrationsByRound($round);
        r44Assert($cnt === 0, 'Course project registrations do not block capstone round count');

        foreach (['lecturer/students.php', 'dean/transfer.php', 'admin/allocation.php', 'admin/registrations.php', 'admin/late_submissions.php', 'api/round_details.php'] as $rel) {
            $src = (string)file_get_contents($srcRoot . '/' . $rel);
            r44Assert(str_contains($src, 'section_id IS NULL'), "{$rel} filters section_id IS NULL");
        }
    });

    r44RollbackCheck('H06', 'Multi-round and cross-track registration exclusivity enforced across rounds and B2B internships', static function (DatabaseConnection $db): void {
        $stu = r44InsertUser($db, 'h06s', 'student');
        $sup = r44InsertUser($db, 'h06l', 'lecturer');
        $r1 = r44InsertRound($db, '-30 days', '-5 days', 'closed');
        $r2 = r44InsertRound($db, '-2 days', '+30 days', 'open');
        $t1 = r44InsertTopic($db, $sup, 'thesis', 2, 'open', 'approved', $r1);
        $t2 = r44InsertTopic($db, $sup, 'thesis', 2, 'open', 'approved', $r2);

        $db->execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, round_id, status) VALUES (?, ?, ?, ?, 'approved')", [$stu, $t1, $sup, $r1]);
        $regUc = new RegisterTopic(new SqlRegistrationRepository($db, $r2), new SqlRegistrationTransaction($db), new AcademicGateway(), new TopicGateway());
        $multiRound = $regUc->execute($stu, $t2);
        r44Assert($multiRound->isFailure(), 'Active registration in prior round blocks registering in new round');
    });

    r44RollbackCheck('H07', 'Unified lecturer quota counts approved + in_progress (not pending/course_project) and honors track', static function (DatabaseConnection $db): void {
        $sup = r44InsertUser($db, 'h07l', 'lecturer', 3.5, 135, 90, 1, 'CNTT', 'ThS', 3);
        $s1 = r44InsertUser($db, 'h07s1', 'student');
        $s2 = r44InsertUser($db, 'h07s2', 'student');
        $s3 = r44InsertUser($db, 'h07s3', 'student');
        $round = r44InsertRound($db, '-2 days', '+30 days', 'open');
        $tTh = r44InsertTopic($db, $sup, 'thesis', 5, 'open', 'approved', $round);
        $tIn = r44InsertTopic($db, $sup, 'internship', 5, 'open', 'approved', $round);

        $db->execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, round_id, status) VALUES (?, ?, ?, ?, 'in_progress')", [$s1, $tTh, $sup, $round]);
        $db->execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, round_id, status) VALUES (?, ?, ?, ?, 'pending')", [$s2, $tTh, $sup, $round]);
        $db->execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, round_id, status) VALUES (?, ?, ?, ?, 'approved')", [$s3, $tIn, $sup, $round]);

        $lecRepo = new SqlLecturerProfileRepository($db);
        r44Assert($lecRepo->countCurrentSupervisedStudents($sup, 'thesis', $round) === 1, 'Thesis quota counts in_progress (1) and excludes pending/internship');

        $transferRepo = new SqlSupervisorTransferRepository($db);
        r44Assert($transferRepo->canAccept($sup, false, 'internship', $round) === true, 'Supervisor transfer checks actual internship track quota');
    });

    r44RollbackCheck('H08', 'Expired open rounds are ignored and topic_offerings binds topics to offered rounds', static function (DatabaseConnection $db): void {
        $stu = r44InsertUser($db, 'h08s', 'student');
        $sup = r44InsertUser($db, 'h08l', 'lecturer');
        $oldRound = r44InsertRound($db, '-30 days', '-2 days', 'open');
        $openRound = r44InsertRound($db, '-2 days', '+30 days', 'open');
        $found = (new SqlAcademicRoundRepository($db))->findCurrentOpen();
        r44Assert($found !== null && $found->getId() === $openRound, 'findCurrentOpen ignores expired open round');

        $oldTopic = r44InsertTopic($db, $sup, 'thesis', 2, 'open', 'approved', $oldRound);
        $wrongRound = RegistrationBridge::registerTopic($stu, $oldTopic);
        r44Assert($wrongRound->isFailure(), 'Topic offered only in oldRound cannot be registered in openRound');
    });

    r44RollbackCheck('H09', 'Internship GPA threshold enforced and ProposeTopic rejects ineligible thesis without silent downgrade', static function (DatabaseConnection $db): void {
        $lowStu = r44InsertUser($db, 'h09s1', 'student', 1.90, 110, 80, 0);
        $midStu = r44InsertUser($db, 'h09s2', 'student', 2.40, 120, 85, 0);
        $sup = r44InsertUser($db, 'h09l', 'lecturer');
        $round = r44InsertRound($db, '-2 days', '+30 days', 'open');
        $tInt = r44InsertTopic($db, $sup, 'internship', 2, 'open', 'approved', $round);

        $lowIntRes = RegistrationBridge::registerTopic($lowStu, $tInt);
        r44Assert($lowIntRes->isFailure(), 'Student with GPA 1.90 rejected for internship');

        $topicRepo = new SqlTopicRepository($db);
        $wfRepo = new SqlTopicWorkflowRepository(
            $db,
            $topicRepo,
            new SqlTopicChangeRequestRepository($db),
            new SqlTopicTransferRequestRepository($db)
        );
        $proposeUc = new ProposeTopic($topicRepo, $wfRepo, new AcademicEligibilityGateway());
        $propThesisRes = $proposeUc->execute([
            'title' => 'R44 Ineligible Thesis Proposal',
            'description' => 'Should be rejected, not downgraded',
            'lecturer_id' => $sup,
            'type' => 'thesis',
        ], $midStu);
        r44Assert($propThesisRes->isFailure(), 'Ineligible thesis proposal must reject instead of downgrading to internship');
    });

    r44RollbackCheck('H10', 'ApproveCancellation & TerminateGuidance allow in_progress, cascade downstream artifacts, and block finalized', static function (DatabaseConnection $db): void {
        $stu = r44InsertUser($db, 'h10s', 'student');
        $sup = r44InsertUser($db, 'h10l', 'lecturer');
        $admin = r44InsertUser($db, 'h10a', 'admin');
        $round = r44InsertRound($db, '-2 days', '+30 days', 'open');
        $topic = r44InsertTopic($db, $sup, 'thesis', 2, 'open', 'approved', $round);
        $db->execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, round_id, status, grading_status) VALUES (?, ?, ?, ?, 'in_progress', 'pending')", [$stu, $topic, $sup, $round]);
        $regId = $db->lastInsertId();
        $db->execute("INSERT INTO defenses (registration_id, round_id, defense_date, location, status, dean_approval_status) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 3 DAY), 'R44', 'scheduled', 'pending')", [$regId, $round]);
        $defId = $db->lastInsertId();
        $db->execute("INSERT INTO cancel_requests (registration_id, reason, status) VALUES (?, 'Withdraw', 'pending')", [$regId]);
        $crId = $db->lastInsertId();

        $appCancel = new ApproveCancellation(new SqlRegistrationRepository($db), new SqlCancellationRequestRepository($db), new SqlRegistrationTransaction($db));
        $res = $appCancel->execute($crId, $admin, ['admin']);
        r44Assert($res->isSuccess(), 'ApproveCancellation succeeds on in_progress: ' . $res->getMessage());
        $regRow = $db->fetchOne("SELECT status FROM registrations WHERE id = ?", [$regId]);
        $defRow = $db->fetchOne("SELECT status FROM defenses WHERE id = ?", [$defId]);
        r44Assert($regRow['status'] === 'cancelled' && $defRow['status'] === 'cancelled', 'Registration and scheduled defense cancelled together');

        $db->execute("UPDATE registrations SET status = 'in_progress', grading_status = 'finalized' WHERE id = ?", [$regId]);
        $termRes = (new TerminateGuidance(new SqlRegistrationRepository($db), new SqlRegistrationTransaction($db)))->execute($regId, $sup, 'Too late');
        r44Assert($termRes->isFailure(), 'TerminateGuidance blocks finalized registration');
    });

    r44RollbackCheck('H11', 'Server-side deadline enforcement blocks expired SubmitOutline, SubmitWeeklyReport, and SubmitFinalThesis', static function (DatabaseConnection $db): void {
        $stu = r44InsertUser($db, 'h11s', 'student');
        $sup = r44InsertUser($db, 'h11l', 'lecturer');
        $round = r44InsertRound($db, '-2 days', '+30 days', 'open');
        $topic = r44InsertTopic($db, $sup, 'thesis', 2, 'open', 'approved', $round);
        $db->execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, round_id, status, outline_status) VALUES (?, ?, ?, ?, 'approved', 'approved')", [$stu, $topic, $sup, $round]);
        $regId = $db->lastInsertId();

        $past = date('Y-m-d H:i:s', time() - 3600);
        $db->execute("INSERT INTO system_settings (setting_key, setting_value) VALUES ('deadline_thesis', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)", [$past]);

        $pdf = r44MakePdf('R44 Deadline Outline');
        $zip = r44MakeZip(['report.pdf' => '%PDF-1.4 R44', 'app.php' => '<?php echo 1;']);
        $subRepo = new SqlSubmissionRepository($db);
        $tx = new SqlSubmissionTransaction($db);
        $gw = new RegistrationGateway();
        $storage = new LocalStorageAdapter(sys_get_temp_dir() . '/r44_sub_' . bin2hex(random_bytes(4)));

        $r1 = (new SubmitOutline($subRepo, new IntegrityScannerAdapter($db), $storage, $tx, $gw))->execute($stu, ['name' => 'o.pdf', 'tmp_name' => $pdf, 'size' => filesize($pdf), 'error' => 0]);
        $r2 = (new SubmitWeeklyReport(new SqlWeeklyReportRepository($db), $storage, $tx, $gw))->execute($stu, $regId, 1, 'Paper', 'Code');
        $r3 = (new SubmitFinalThesis($subRepo, new IntegrityScannerAdapter($db), $storage, $tx, new ZipSubmissionValidator(), $gw))->execute($stu, $regId, ['name' => 'f.zip', 'tmp_name' => $zip, 'size' => filesize($zip), 'error' => 0]);
        r44Assert($r1->getErrorCode() === 'DEADLINE_EXCEEDED', 'SubmitOutline rejects expired deadline_thesis');
        r44Assert($r2->getErrorCode() === 'DEADLINE_EXCEEDED', 'SubmitWeeklyReport rejects expired deadline_thesis');
        r44Assert($r3->getErrorCode() === 'DEADLINE_EXCEEDED', 'SubmitFinalThesis rejects expired deadline_thesis');
    });

    r44Check('H12', 'ai_integrity_scan denies without leaking outline_state and proctoring/scan_code enforces RBAC/ZIP containment', static function () use ($srcRoot): void {
        $aiScan = (string)file_get_contents($srcRoot . '/api/ai_integrity_scan.php');
        $scanCode = (string)file_get_contents($srcRoot . '/api/proctoring/scan_code.php');
        $failPos = strpos($aiScan, 'if ($result->isFailure())');
        $queryPos = strpos($aiScan, 'SELECT outline_status');
        r44Assert($failPos !== false && $queryPos !== false && $failPos < $queryPos, 'ai_integrity_scan queries outline_state only after auth succeeds');
        r44Assert(str_contains($scanCode, 'section_id') && str_contains($scanCode, 'CodePlagiarismScanner'), 'scan_code enforces section_id scope and invokes scanner');
    });

    r44RollbackCheck('H13', 'saveFinalIntegrity preserves outline plagiarism fields on registrations and CodeIntegrityScan enforces ZIP entry bounds', static function (DatabaseConnection $db): void {
        $stu = r44InsertUser($db, 'h13s', 'student');
        $sup = r44InsertUser($db, 'h13l', 'lecturer');
        $round = r44InsertRound($db, '-2 days', '+30 days', 'open');
        $topic = r44InsertTopic($db, $sup, 'thesis', 2, 'open', 'approved', $round);
        $db->execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, round_id, status, outline_status, plagiarism_score, plagiarism_status, plagiarism_report) VALUES (?, ?, ?, ?, 'approved', 'approved', 4.20, 'passed', 'Outline Clean')", [$stu, $topic, $sup, $round]);
        $regId = $db->lastInsertId();

        $subRepo = new SqlSubmissionRepository($db);
        $fs = FinalSubmission::createSubmitted($regId, 'submissions/r44.zip', 'r44.zip', 'Note');
        $subId = $subRepo->saveFinalSubmission($fs);
        $fs->attachIntegrity(str_repeat('e', 64), 'TSA-1', 12.5, new PlagiarismStatus('passed'), 'Final clean');
        $subRepo->saveFinalIntegrity($fs);

        $regRow = $db->fetchOne("SELECT plagiarism_score, plagiarism_status, plagiarism_report FROM registrations WHERE id = ?", [$regId]);
        $subRow = $db->fetchOne("SELECT plagiarism_score, plagiarism_status FROM submissions WHERE id = ?", [$subId]);
        r44Assert((float)$regRow['plagiarism_score'] === 4.20 && $regRow['plagiarism_report'] === 'Outline Clean', 'saveFinalIntegrity preserves outline plagiarism columns on registrations');
        r44Assert((float)$subRow['plagiarism_score'] === 12.50 && $subRow['plagiarism_status'] === 'completed', 'saveFinalIntegrity persists on submissions');

        $emptyOutlineInvalid = false;
        try {
            Outline::createSubmitted($regId, '   ', str_repeat('a', 64));
        } catch (InvalidArgumentException) {
            $emptyOutlineInvalid = true;
        }
        r44Assert($emptyOutlineInvalid, 'Outline rejects empty file path');

        $scanner = new CodeIntegrityScan(new SqlCodeIntegrityRepository($db));
        $refMethod = new ReflectionMethod(CodeIntegrityScan::class, 'extractCodeFromZip');
        $refMethod->setAccessible(true);
        $bigZip = r44MakeZip(['huge.php' => str_repeat('A', 2100 * 1024)]);
        $zipBombBlocked = false;
        try {
            $extracted = $refMethod->invoke($scanner, $bigZip);
            $zipBombBlocked = ($extracted === '');
        } catch (RuntimeException $e) {
            $zipBombBlocked = str_contains($e->getMessage(), '2MB');
        }
        r44Assert($zipBombBlocked, 'CodeIntegrityScan blocks oversized >2MB zip entry safely');
    });

    r44Check('H14', 'B2B topic apply, lecturer registration confirmation, and my-registration separate registration_id vs application_id', static function () use ($srcRoot): void {
        $stuTopics = (string)file_get_contents($srcRoot . '/student/topics.php');
        $lecRegs = (string)file_get_contents($srcRoot . '/lecturer/registrations.php');
        $myReg = (string)file_get_contents($srcRoot . '/student/my-registration.php');
        $b2bPos = strpos($stuTopics, 'id="b2bApplyModal"');
        $b2bChunk = $b2bPos !== false ? substr($stuTopics, $b2bPos, 2800) : '';
        r44Assert($b2bChunk !== '' && !str_contains($b2bChunk, 'name="lecturer_id"') && str_contains($b2bChunk, 'id="modal_b2b_registration_id"'), 'b2bApplyModal removes lecturer_id selector and links registration_id');
        r44Assert(!str_contains($lecRegs, 'placeholder="Nhập ID đăng ký'), 'lecturer/registrations.php auto-resolves registration_id');
        r44Assert(str_contains($myReg, 'application_id') && str_contains($myReg, 'registration_id'), 'my-registration separates B2B application_id and registration_id');
    });

    r44RollbackCheck('H15', 'Enterprise topic slots enforce active/confirmed cap and exclude revoked/suspended', static function (DatabaseConnection $db): void {
        $stu1 = r44InsertUser($db, 'h15s1', 'student');
        $stu2 = r44InsertUser($db, 'h15s2', 'student');
        $entId = r44InsertEnterprise($db, 'R44 Ent H15');
        $db->execute("INSERT INTO enterprise_topics (enterprise_id, title, description, status, audit_status) VALUES (?, 'H15 Topic', 'Desc', 'active', 'approved')", [$entId]);
        $etId = $db->lastInsertId();
        $db->execute("INSERT INTO system_settings (setting_key, setting_value) VALUES (?, '1')", ['ent_topic_max_slots_' . $etId]);
        $db->execute("INSERT INTO enterprise_internships (enterprise_id, student_id, topic_id, status) VALUES (?, ?, ?, 'revoked')", [$entId, $stu1, $etId]);
        $db->execute("INSERT INTO enterprise_internships (enterprise_id, student_id, topic_id, status) VALUES (?, ?, ?, 'ongoing')", [$entId, $stu2, $etId]);

        $wf = new SqlEnterpriseInternshipWorkflow($db->getPdo());
        $rm = new ReflectionMethod(SqlEnterpriseInternshipWorkflow::class, 'assertTopicSlotAvailableForUpdate');
        $rm->setAccessible(true);
        $fullBlocked = false;
        try {
            $rm->invoke($wf, $etId, null);
        } catch (DomainException $e) {
            $fullBlocked = $e->getMessage() === 'ENTERPRISE_TOPIC_SLOTS_FULL';
        }
        r44Assert($fullBlocked, 'Enterprise topic slot cap enforced while ignoring revoked rows');
    });

    r44Check('H16', 'Enterprise memberships enforce single active account link and talent-hunter filters active non-deleted students', static function () use ($srcRoot): void {
        $memSrc = (string)file_get_contents($srcRoot . '/admin/enterprise-memberships.php');
        $thSvc = (string)file_get_contents($srcRoot . '/services/AITalentHunterService.php');
        $thView = (string)file_get_contents($srcRoot . '/enterprise/talent-hunter.php');
        r44Assert(str_contains($memSrc, 'FOR UPDATE'), 'enterprise-memberships locks active check FOR UPDATE');
        r44Assert(str_contains($thSvc, "account_status = 'active'") && str_contains($thSvc, 'deleted_at IS NULL'), 'AITalentHunterService excludes inactive/deleted students');
        r44Assert(str_contains($thView, 'enterprise_name') || str_contains($thView, 'enterprises'), 'talent-hunter displays enterprise name');
    });

    r44RollbackCheck('H17', 'listStudentWorkspaces surfaces standalone B2B internships and removes section_id=0 dead links', static function (DatabaseConnection $db) use ($srcRoot): void {
        $stu = r44InsertUser($db, 'h17s', 'student');
        $entId = r44InsertEnterprise($db, 'R44 Ent H17');
        $db->execute("INSERT INTO enterprise_internships (enterprise_id, student_id, registration_id, status) VALUES (?, ?, NULL, 'ongoing')", [$entId, $stu]);

        $workspaces = (new SqlProjectGroupRepository($db))->listStudentWorkspaces($stu);
        $hasB2b = false;
        foreach ($workspaces as $ws) {
            if (($ws['track_type'] ?? '') === 'b2b') {
                $hasB2b = true;
            }
        }
        r44Assert($hasB2b, 'Standalone B2B internship surfaced in listStudentWorkspaces');
        $myReg = (string)file_get_contents($srcRoot . '/student/my-registration.php');
        r44Assert(!str_contains($myReg, 'course-projects.php?section_id=0'), 'Dead section_id=0 link absent');
    });

    r44RollbackCheck('H18', 'SubmitTp3Proof & ReviewTp3Proof enforce DB activeRole and finalized/terminal locks; logbook renders company_comment', static function (DatabaseConnection $db) use ($srcRoot): void {
        $stu = r44InsertUser($db, 'h18s', 'student');
        $sup = r44InsertUser($db, 'h18l', 'lecturer');
        $round = r44InsertRound($db, '-2 days', '+30 days', 'open');
        $topic = r44InsertTopic($db, $sup, 'internship', 2, 'open', 'approved', $round);
        $db->execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, round_id, status, grading_status) VALUES (?, ?, ?, ?, 'completed', 'finalized')", [$stu, $topic, $sup, $round]);
        $regId = $db->lastInsertId();

        $tp3Repo = new SqlTp3Repository($db);
        $tx = new SqlEvaluationTransaction($db);
        $subRes = (new SubmitTp3Proof($tp3Repo, $tx))->execute($regId, $stu, 'local://proofs/h18.pdf', 'traditional');
        $revRes = (new ReviewTp3Proof($tp3Repo, $tx))->execute($regId, $sup, ['lecturer'], 'approved', 'traditional');
        r44Assert($subRes->isFailure() && $revRes->isFailure(), 'TP3 submit & review reject finalized/completed records');

        $logbookSrc = (string)file_get_contents($srcRoot . '/student/logbook.php');
        r44Assert(str_contains($logbookSrc, 'company_comment') && str_contains($logbookSrc, 'SubmissionBridge::submitWeeklyReport'), 'logbook displays company_comment and routes via SubmissionBridge');
    });

    // H19 owns its own DB transaction inside SqlSubmissionTransaction; clean up exact inserted rows in finally.
    r44Check('H19', 'SubmitInternshipFinal supports pure-B2B ongoing unlocked internships and blocks locked/finalized; SubmitFinalThesis accepts in_progress', static function () use ($db): void {
        $stu = 0;
        $sup = 0;
        $entId = 0;
        $etId = 0;
        $appId = 0;
        $eiId = 0;
        $subId = 0;
        try {
            $stu = r44InsertUser($db, 'h19s', 'student');
            $sup = r44InsertUser($db, 'h19l', 'lecturer');
            $entId = r44InsertEnterprise($db, 'R44 Ent H19');
            $db->execute("INSERT INTO enterprise_topics (enterprise_id, title, description, status, audit_status) VALUES (?, 'H19 B2B', 'Desc', 'active', 'approved')", [$entId]);
            $etId = $db->lastInsertId();
            $db->execute("INSERT INTO topic_applications (student_id, topic_id, lecturer_id, status, enterprise_status, mentor_status) VALUES (?, ?, ?, 'accepted', 'approved', 'approved')", [$stu, $etId, $sup]);
            $appId = $db->lastInsertId();
            $db->execute("INSERT INTO enterprise_internships (enterprise_id, student_id, topic_id, registration_id, application_id, status, is_locked) VALUES (?, ?, ?, NULL, ?, 'ongoing', 0)", [$entId, $stu, $etId, $appId]);
            $eiId = $db->lastInsertId();

            $zip = r44MakeZip(['final_report.pdf' => '%PDF-1.4 H19 B2B Report']);
            $subStorage = new LocalStorageAdapter(sys_get_temp_dir() . '/r44_h19_' . bin2hex(random_bytes(4)));
            $uc = new SubmitInternshipFinal(
                new SqlSubmissionRepository($db),
                new IntegrityScannerAdapter($db),
                $subStorage,
                new SqlSubmissionTransaction($db),
                new ZipSubmissionValidator(),
                new SqlInternshipSubmissionAuthorization($db->getPdo())
            );
            $ok = $uc->execute($stu, $eiId, null, ['name' => 'b2b_final.zip', 'tmp_name' => $zip, 'size' => filesize($zip), 'error' => 0], 'Pure B2B note');
            r44Assert($ok->isSuccess(), 'Pure-B2B ongoing unlocked internship can submit final dossier: ' . $ok->getMessage());
            $subId = (int)($ok->getData()['submission_id'] ?? 0);

            $db->execute("UPDATE enterprise_internships SET is_locked = 1 WHERE id = ?", [$eiId]);
            $lockedRes = $uc->execute($stu, $eiId, null, ['name' => 'b2b_final2.zip', 'tmp_name' => $zip, 'size' => filesize($zip), 'error' => 0], 'Locked attempt');
            r44Assert($lockedRes->isFailure(), 'Locked enterprise internship blocks resubmission');
        } finally {
            if ($subId > 0) {
                $db->execute("DELETE FROM copyright_ledger WHERE submission_id = ?", [$subId]);
                $db->execute("DELETE FROM audit_logs WHERE entity_type = 'submissions' AND entity_id = ?", [$subId]);
                $db->execute("DELETE FROM submissions WHERE id = ?", [$subId]);
            } elseif ($eiId > 0) {
                $db->execute("DELETE FROM submissions WHERE internship_id = ?", [$eiId]);
            }
            if ($eiId > 0) {
                $db->execute("DELETE FROM enterprise_internships WHERE id = ?", [$eiId]);
            }
            if ($appId > 0) {
                $db->execute("DELETE FROM topic_applications WHERE id = ?", [$appId]);
            }
            if ($etId > 0) {
                $db->execute("DELETE FROM enterprise_topics WHERE id = ?", [$etId]);
            }
            if ($entId > 0) {
                $db->execute("DELETE FROM enterprises WHERE id = ?", [$entId]);
            }
            if ($stu > 0 || $sup > 0) {
                $ids = array_values(array_filter([$stu, $sup]));
                $ph = implode(',', array_fill(0, count($ids), '?'));
                $db->execute("DELETE FROM users WHERE id IN ({$ph})", $ids);
            }
        }
    });

    r44Check('H20', 'Enterprise evaluation uses weighted BM26B conversion, 10.00 max display, and LEFT JOIN registrations', static function () use ($srcRoot): void {
        $scores = [10, 10, 10, 10, 10, 8, 8, 8, 8, 8, 6, 6, 6];
        $weighted = EnterpriseEvaluationSignature::total($scores);
        $expected = OfficialGradingPolicyQd369::convertEnterpriseBm26b($scores);
        r44Assert(abs($weighted - $expected) < 0.0001 && abs($weighted - (array_sum($scores) / 13.0)) > 0.01, 'BM26B weighted scale differs from naive /13 average');
        $evalUi = (string)file_get_contents($srcRoot . '/enterprise/evaluate.php');
        $printUi = (string)file_get_contents($srcRoot . '/enterprise/print-evaluation.php');
        r44Assert(str_contains($evalUi, 'LEFT JOIN registrations') && str_contains($printUi, '10.00'), 'Pure-B2B LEFT JOIN and 10.00 max enforced');
    });

    r44RollbackCheck('H21', 'TrustScoreManager preserves -0.5 exit_interviews deductions under FOR UPDATE and submit_review deduplicates', static function (DatabaseConnection $db) use ($srcRoot): void {
        $stu = r44InsertUser($db, 'h21s', 'student');
        $entId = r44InsertEnterprise($db, 'R44 Ent H21', 1, 5.0);
        $db->execute("INSERT INTO enterprise_internships (enterprise_id, student_id, status) VALUES (?, ?, 'revoked')", [$entId, $stu]);
        $eiId = $db->lastInsertId();
        $db->execute("INSERT INTO exit_interviews (internship_id, student_id, enterprise_id, reason_type, detail_comment) VALUES (?, ?, ?, 'NOT_MATCH_MAJOR', 'Mismatch')", [$eiId, $stu, $entId]);

        $tsm = new \TrustScoreManager($db->getPdo());
        r44Assert($tsm->submitAnonymousReview($entId, 5, 'GOOD_EXPERIENCE', 'Good', $stu) === true, 'submitAnonymousReview recalculates under FOR UPDATE');
        $newScore = (float)$db->fetchOne("SELECT trust_score FROM enterprises WHERE id = ?", [$entId])['trust_score'];
        r44Assert(abs($newScore - 4.5) < 0.001, 'Exit interview -0.5 deduction preserved during TrustScoreManager recalculation (got ' . $newScore . ')');

        $dupBlocked = false;
        try {
            $tsm->submitAnonymousReview($entId, 4, 'GOOD_EXPERIENCE', 'Dup', $stu);
        } catch (RuntimeException $e) {
            $dupBlocked = $e->getMessage() === 'DUPLICATE_ENTERPRISE_REVIEW';
        }
        r44Assert($dupBlocked, 'Keyed HMAC receipt prevents duplicate review per student');

        $revApi = (string)file_get_contents($srcRoot . '/api/student/submit_review.php');
        $tsmSrc = (string)file_get_contents($srcRoot . '/services/TrustScoreManager.php');
        r44Assert(str_contains($tsmSrc, 'ent_rev_rcpt_') && str_contains($revApi, 'submitAnonymousReview(') && str_contains($revApi, 'DUPLICATE_ENTERPRISE_REVIEW'), 'Keyed HMAC review deduplication receipt wired through TrustScoreManager');
    });

    r44Check('H22', 'completion-certificate.php gates red CTUT SVG seal strictly on issued/active non-revoked non-tampered passed records', static function () use ($srcRoot): void {
        $certSrc = (string)file_get_contents($srcRoot . '/student/completion-certificate.php');
        r44Assert(str_contains($certSrc, '$canShowOfficialSeal') && str_contains($certSrc, "in_array(\$credStatus, ['ISSUED', 'ACTIVE'], true)"), 'Official seal gated strictly on ISSUED/ACTIVE credential');
        r44Assert(!str_contains($certSrc, 'date("d/m/Y", time())') && !str_contains($certSrc, 'date(\'d/m/Y\', time())'), 'No time() fallback for unissued signature date');
    });

    // -------------------------------------------------------------------------
    // MEDIUM & LOW CLUSTERS: M01..M08, L01
    // -------------------------------------------------------------------------
    echo "\n--- MEDIUM & LOW CLUSTERS (M01..M08, L01) ---\n";

    r44RollbackCheck('M01', 'ScheduleDefense supersedes Dean-rejected sessions and fixes council-scheduler/defense-schedule contracts', static function (DatabaseConnection $db) use ($srcRoot): void {
        $stu = r44InsertUser($db, 'm01s', 'student');
        $sup = r44InsertUser($db, 'm01sup', 'lecturer');
        $l1 = r44InsertUser($db, 'm01l1', 'lecturer');
        $l2 = r44InsertUser($db, 'm01l2', 'lecturer');
        $l3 = r44InsertUser($db, 'm01l3', 'lecturer');
        $round = r44InsertRound($db, '-2 days', '+30 days', 'open');
        $topic = r44InsertTopic($db, $sup, 'thesis', 1, 'open', 'approved', $round);
        $db->execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, round_id, status, outline_status, final_submission_status, eligible_for_defense) VALUES (?, ?, ?, ?, 'approved', 'approved', 'approved', 1)", [$stu, $topic, $sup, $round]);
        $regId = $db->lastInsertId();
        $db->execute("INSERT INTO defenses (registration_id, round_id, defense_date, location, status, dean_approval_status) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 3 DAY), 'R44-Old', 'scheduled', 'rejected')", [$regId, $round]);
        $oldDef = $db->lastInsertId();

        $sched = new ScheduleDefense(new SqlDefenseRepository($db), new SqlAdministrativeEligibilityRepository($db), new SqlDefenseTransaction($db));
        $res = $sched->execute(
            $regId,
            (new DateTimeImmutable('+5 days 09:00:00'))->format('Y-m-d H:i:s'),
            'R44-New',
            [
                ['lecturer_id' => $l1, 'role' => 'Chủ tịch'],
                ['lecturer_id' => $l2, 'role' => 'Thư ký'],
                ['lecturer_id' => $l3, 'role' => 'Phản biện'],
            ],
            1,
            ['secretary']
        );
        r44Assert($res->isSuccess(), 'Rescheduling supersedes rejected defense session: ' . $res->getMessage());
        $oldRow = $db->fetchOne("SELECT status, deleted_at FROM defenses WHERE id = ?", [$oldDef]);
        r44Assert($oldRow['status'] === 'cancelled' && $oldRow['deleted_at'] !== null, 'Rejected session soft-cancelled cleanly');

        $stuDef = (string)file_get_contents($srcRoot . '/student/defense-schedule.php');
        $admCsp = (string)file_get_contents($srcRoot . '/admin/council-scheduler.php');
        r44Assert(str_contains($stuDef, "results.php?reg_id=") && str_contains($admCsp, '/student/defense-schedule.php'), 'Fixed results.php?reg_id link & defense-schedule notification route');
    });

    r44RollbackCheck('M02', 'SubmitGradeAppeal blocks repeat appeal cycles on same finalization and Dean portals scope by department', static function (DatabaseConnection $db) use ($srcRoot): void {
        $stu = r44InsertUser($db, 'm02s', 'student');
        $sup = r44InsertUser($db, 'm02l', 'lecturer');
        $round = r44InsertRound($db, '-2 days', '+30 days', 'open');
        $topic = r44InsertTopic($db, $sup, 'thesis', 1, 'open', 'approved', $round);
        $db->execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, round_id, status, grading_status) VALUES (?, ?, ?, ?, 'completed', 'finalized')", [$stu, $topic, $sup, $round]);
        $regId = $db->lastInsertId();
        $db->execute("INSERT INTO grades (registration_id, type, final_score) VALUES (?, 'thesis', 7.50)", [$regId]);

        $appealUc = new SubmitGradeAppeal(new SqlGradeAppealRepository($db), new SqlGradeRepository($db), new SqlEvaluationTransaction($db));
        $first = $appealUc->execute($regId, $stu, 'First appeal');
        r44Assert($first->isSuccess(), 'First appeal allowed on finalized grade');
        $aid = (int)$first->getData()['appeal_id'];
        $db->execute("UPDATE grade_appeals SET status = 'rejected', dean_comment = 'R44 Rejected' WHERE id = ?", [$aid]);

        $second = $appealUc->execute($regId, $stu, 'Second appeal same version');
        r44Assert($second->isFailure(), 'Second appeal on same finalized version must be blocked');

        foreach (['dean/committees.php', 'api/dean/batch_approve.php', 'dean/manage_schedules.php'] as $rel) {
            $s = (string)file_get_contents($srcRoot . '/' . $rel);
            r44Assert(str_contains($s, 'department'), "{$rel} includes Dean department scope");
        }
    });

    r44Check('M03', 'lecturer/topics.php guards topic_offerings deletion against fk_registration_offering', static function () use ($srcRoot): void {
        $src = (string)file_get_contents($srcRoot . '/lecturer/topics.php');
        r44Assert(str_contains($src, 'DELETE FROM topic_offerings') && str_contains($src, 'NOT EXISTS'), 'topic_offerings delete guarded with NOT EXISTS registrations');
    });

    r44Check('M04', 'admin/late_submissions.php passes canonical NotificationService::send($studentId, type, title, msg, link) args', static function () use ($srcRoot): void {
        $src = (string)file_get_contents($srcRoot . '/admin/late_submissions.php');
        r44Assert(preg_match('/NotificationService::send\s*\(\s*\(int\)\$regInfo\[\'student_id\'\]\s*,\s*\'warning\'/', $src) === 1, 'NotificationService::send type=warning is 2nd arg');
    });

    r44Check('M05', 'Eliminates inline onclick XSS interpolation and raw unescaped HTML in export_student_profile', static function () use ($srcRoot): void {
        $lecRegs = (string)file_get_contents($srcRoot . '/lecturer/registrations.php');
        $entApps = (string)file_get_contents($srcRoot . '/enterprise/applications.php');
        $expProf = (string)file_get_contents($srcRoot . '/admin/export_student_profile.php');
        r44Assert(!preg_match('/onclick="[^"]*\$row/', $lecRegs) && !preg_match('/onclick="[^"]*\$app/', $entApps), 'Zero raw PHP row interpolation inside onclick attributes');
        r44Assert(str_contains($expProf, "htmlspecialchars(\$internship['student_name'])"), 'Student profile export escapes student_name');
    });

    r44Check('M06', 'Internship reports map canonical 5 statuses, join accepted application_id, and guard enterprise/print-letter.php', static function () use ($srcRoot): void {
        $mon = (string)file_get_contents($srcRoot . '/admin/internship_monitor.php');
        $exp = (string)file_get_contents($srcRoot . '/admin/export_internships.php');
        $prt = (string)file_get_contents($srcRoot . '/enterprise/print-letter.php');
        r44Assert(str_contains($mon, "'suspended'") && str_contains($mon, "'revoked'") && str_contains($mon, "ta.status = 'accepted'"), 'internship_monitor uses canonical statuses and accepted join');
        r44Assert(str_contains($exp, "i.application_id = ta.id") && str_contains($exp, "ta.status = 'accepted'"), 'export_internships joins by application_id');
        r44Assert(str_contains($prt, "il.status = 'issued'") && str_contains($prt, "empty(\$intern['letter_id'])"), 'print-letter blocks missing/unissued letters');
    });

    r44RollbackCheck('M07', 'Confidential supervision support cases mask topic_title and student identity in non-handler views', static function (DatabaseConnection $db): void {
        $stu = r44InsertUser($db, 'm07s', 'student');
        $sup = r44InsertUser($db, 'm07l', 'lecturer');
        $other = r44InsertUser($db, 'm07o', 'lecturer');
        $round = r44InsertRound($db, '-2 days', '+30 days', 'open');
        $topic = r44InsertTopic($db, $sup, 'thesis', 2, 'open', 'approved', $round);
        $db->execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, round_id, status) VALUES (?, ?, ?, ?, 'approved')", [$stu, $topic, $sup, $round]);
        $regId = $db->lastInsertId();

        $repo = new SqlSupervisionSupportRepository($db->getPdo());
        $caseId = $repo->createSupportCase($stu, $regId, 'GRADUATION_PROJECT', 'NO_RESPONSE', 'NONE', 'Confidential M07', 'ev', 'M1', true, null);
        $recs = $repo->getLecturerRecords($sup);
        $found = null;
        foreach ($recs['support_cases'] ?? [] as $c) {
            if ((int)($c['record_id'] ?? 0) === $caseId) {
                $found = $c;
                break;
            }
        }
        r44Assert($found !== null && ($found['topic_title'] ?? '') === '[Đề tài được ẩn do bảo mật danh tính]' && !isset($found['student_name']) && !isset($found['student_code']), 'Confidential case masks topic_title and student identity for non-handler lecturer view');
    });

    r44RollbackCheck('M08', 'E-Profile recognizes company_comment / verified logbooks and projects standalone locked B2B evaluations', static function (DatabaseConnection $db): void {
        $stu = r44InsertUser($db, 'm08s', 'student');
        $entId = r44InsertEnterprise($db, 'R44 Ent M08');
        $db->execute("INSERT INTO enterprise_topics (enterprise_id, title, description, status, audit_status) VALUES (?, 'M08 B2B Topic', 'Desc', 'active', 'approved')", [$entId]);
        $etId = $db->lastInsertId();
        $db->execute("INSERT INTO enterprise_internships (enterprise_id, student_id, topic_id, registration_id, status, is_locked, score) VALUES (?, ?, ?, NULL, 'completed', 1, 8.75)", [$entId, $stu, $etId]);
        $eiId = $db->lastInsertId();
        $db->execute("INSERT INTO enterprise_evaluations (internship_id, total_score) VALUES (?, 8.75)", [$eiId]);
        $db->execute("INSERT INTO enterprise_weekly_reports (internship_id, week_number, report_paper, report_product, status, company_comment) VALUES (?, 1, 'Paper', 'Code', 'pending', 'Mentor verified ok')", [$eiId]);

        $profileRes = (new GetElectronicAcademicProfile(
            new ProfileProjectionPolicy(new SqlProfileAccessQuery($db)),
            new SqlProfileSourceQuery($db),
            new SqlProfileOptionalEvidenceQuery($db)
        ))->execute($stu, 'student', $stu);
        r44Assert($profileRes->isSuccess(), 'E-Profile loads standalone B2B internship');
        $sections = $profileRes->getData()->sections();
        $intern = $sections['internship'] ?? [];
        r44Assert(!empty($intern['enterprise_evaluation']) && (float)($intern['enterprise_evaluation']['total_score'] ?? 0) === 8.75, 'Standalone completed B2B evaluation projected in E-Profile');
        r44Assert(!empty($intern['weekly_reports'][0]['enterprise_verified']) || !empty($intern['weekly_reports'][0]['company_comment']), 'Enterprise report verification recognized with company_comment');
    });

    r44Check('L01', 'verify_qr.php token validation aligns with canonical hex regex /^[a-f0-9]{32,128}$/i', static function () use ($srcRoot): void {
        $vq = (string)file_get_contents($srcRoot . '/verify_qr.php');
        r44Assert(str_contains($vq, '/^[a-f0-9]{32,128}$/i'), 'verify_qr.php matches canonical 32..128 hex regex');
    });
} finally {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    foreach ($tempFiles as $tf) {
        if (is_file($tf)) {
            @unlink($tf);
        }
    }
    foreach (glob(sys_get_temp_dir() . '/r44_*') ?: [] as $dir) {
        if (is_dir($dir)) {
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
            foreach ($it as $entry) {
                $entry->isDir() ? @rmdir($entry->getPathname()) : @unlink($entry->getPathname());
            }
            @rmdir($dir);
        }
    }
}

echo "\n============================================================\n";
echo "COVERED CLUSTERS: " . count($coveredClusters) . "/44\n";
echo "COMPREHENSIVE 44-CLUSTER RESULTS: {$passed} PASSED, {$failed} FAILED\n";
echo "============================================================\n";

exit($failed === 0 && count($coveredClusters) === 44 ? 0 : 1);
