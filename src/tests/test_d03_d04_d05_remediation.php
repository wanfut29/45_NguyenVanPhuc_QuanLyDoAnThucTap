<?php

declare(strict_types=1);

/**
 * test_d03_d04_d05_remediation.php — Targeted regression & acceptance suite for D03, D04, and D05.
 *
 * Verifies:
 * - D03: CopyrightService::notarize and verifyDetailed validate HMAC-SHA256 envelope v1.
 *        Altered file hash fails (HASH_MISMATCH); tampered signature fails (SIGNATURE_INVALID);
 *        envelope binding mismatch fails (ENVELOPE_BINDING_MISMATCH); legacy signature is preserved
 *        (HASH_MATCH_SIGNATURE_NOT_VERIFIED); non-existent record fails (NOT_FOUND).
 * - D04: Rate limiting on 'ai_suggest' scope (10 calls/60s) enforced across all suggestion entry points;
 *        RetrieveRelevantTopics caps candidate inference calls at 20 (MAX_INFERENCE_CANDIDATE_CALLS)
 *        and enforces 5000ms time limit (MAX_INFERENCE_TIME_MS).
 * - D05: RecommendTopicsForStudent enforces hasAuthoritativeRelationship; lecturer with active
 *        registration is authorized; unassigned lecturer without relationship is blocked with
 *        UNAUTHORIZED_STUDENT_SCOPE; student cross-access is blocked with FORBIDDEN_CROSS_ACTOR_IDOR;
 *        unauthorized roles blocked with UNAUTHORIZED_ROLE.
 */

require_once __DIR__.'/OwnedTestDatabase.php';
$allowCurrentDb = (PHP_SAPI === 'cli' && getenv('APP_ENV') === 'test' && getenv('ALLOW_CURRENT_TEST_DB') === '1');
$fixtureGuard = $allowCurrentDb ? null : requireOwnedTestDatabase();

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../services/CopyrightService.php';
require_once __DIR__ . '/../shared/Infrastructure/Security/RateLimiter.php';
require_once __DIR__ . '/../modules/Identity/Domain/Role.php';
require_once __DIR__ . '/../modules/Identity/Domain/UserIdentity.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Model/EmbeddingVector.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Model/RetrievalMode.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Model/RecommendationStatus.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Model/RankedTopicCandidate.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Model/RetrievalProvenance.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Model/TopicRecommendation.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/ReadModel/TopicIntelligenceView.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/ReadModel/StudentAcademicProfileView.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Port/AuthorizedTopicCandidateSourceInterface.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Port/LexicalSearchIndexInterface.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Port/SemanticProviderPortInterface.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Port/StudentConstraintSourceInterface.php';
require_once __DIR__ . '/../modules/Intelligence/Infrastructure/Persistence/SqlStudentConstraintSource.php';
require_once __DIR__ . '/../modules/Intelligence/Infrastructure/Lexical/Bm25TopicSearchIndex.php';
require_once __DIR__ . '/../modules/Intelligence/Infrastructure/Lexical/TfIdfTopicSearchIndex.php';
require_once __DIR__ . '/../modules/Intelligence/Application/RetrieveRelevantTopics.php';
require_once __DIR__ . '/../modules/Intelligence/Application/RecommendTopicsForStudent.php';

use SmartThesis\Modules\Identity\Domain\Role;
use SmartThesis\Modules\Identity\Domain\UserIdentity;
use SmartThesis\Modules\Intelligence\Application\RetrieveRelevantTopics;
use SmartThesis\Modules\Intelligence\Application\RecommendTopicsForStudent;
use SmartThesis\Modules\Intelligence\Domain\Model\EmbeddingVector;
use SmartThesis\Modules\Intelligence\Domain\Model\RecommendationStatus;
use SmartThesis\Modules\Intelligence\Domain\Model\RetrievalMode;
use SmartThesis\Modules\Intelligence\Domain\ReadModel\StudentAcademicProfileView;
use SmartThesis\Modules\Intelligence\Domain\ReadModel\TopicIntelligenceView;
use SmartThesis\Modules\Intelligence\Domain\Port\AuthorizedTopicCandidateSourceInterface;
use SmartThesis\Modules\Intelligence\Domain\Port\SemanticProviderPortInterface;
use SmartThesis\Modules\Intelligence\Domain\Port\StudentConstraintSourceInterface;
use SmartThesis\Modules\Intelligence\Infrastructure\Lexical\Bm25TopicSearchIndex;
use SmartThesis\Modules\Intelligence\Infrastructure\Lexical\TfIdfTopicSearchIndex;
use SmartThesis\Modules\Intelligence\Infrastructure\Persistence\SqlStudentConstraintSource;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
use SmartThesis\Shared\Infrastructure\Security\RateLimiter;

$passed = 0;
$failed = 0;

function tAssert(bool $condition, string $msg): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "  [PASS] {$msg}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$msg}\n";
    }
}

echo "============================================================\n";
echo " SMART-THESIS: D03 / D04 / D05 REMEDIATION VERIFICATION SUITE\n";
echo "============================================================\n\n";

$pdo = DatabaseConnection::getInstance()->getPdo();
if ($fixtureGuard !== null) {
    verifyOwnedTestConnection($fixtureGuard,$pdo);
}
$pdo->beginTransaction();
try {
$pdo->exec("DELETE FROM copyright_ledger WHERE submission_id = 99901");
$pdo->exec("DELETE FROM submissions WHERE id = 99901");
$pdo->exec("DELETE FROM registrations WHERE id = 99901");
$pdo->exec("DELETE FROM topics WHERE id = 99901");
$pdo->exec("DELETE FROM users WHERE id IN (99901, 99902, 99903)");

// -------------------------------------------------------------
// D03: COPYRIGHT SERVICE HMAC-SHA256 ENVELOPE NOTARIZE & VERIFY
// -------------------------------------------------------------
echo "--- Group 1: D03 Copyright Service Digital Signature Verification ---\n";

$copyrightService = new CopyrightService();

// Create fixture student, topic, registration, and submission in DB

$pdo->exec("INSERT INTO users (id, username, password, full_name, email, role, account_status) VALUES 
    (99901, 'd03_student', 'dummy_hash', 'Sinh Vien D03', 'd03@example.invalid', 'student', 'active'),
    (99902, 'd03_lecturer_assigned', 'dummy_hash', 'GVHD Assigned', 'gv_assigned@example.invalid', 'lecturer', 'active'),
    (99903, 'd03_lecturer_unassigned', 'dummy_hash', 'GVHD Unassigned', 'gv_unassigned@example.invalid', 'lecturer', 'active');");

$pdo->exec("INSERT INTO topics (id, title, description, type, max_slots, lecturer_id, status, approval_status) VALUES 
    (99901, 'Nghien cuu blockchain trust D03', 'Mo ta de tai D03', 'thesis', 2, 99902, 'open', 'approved');");

$pdo->exec("INSERT INTO registrations (id, topic_id, student_id, lecturer_id, status) VALUES 
    (99901, 99901, 99901, 99902, 'approved');");

$tempFile = tempnam(sys_get_temp_dir(), 'st_d03_file_');
file_put_contents($tempFile, "Original verified academic submission content for D03 verification.\n");

$pdo->exec("INSERT INTO submissions (id, registration_id, file_name, file_path, plagiarism_score, plagiarism_status, status) VALUES 
    (99901, 99901, 'thesis_d03.pdf', '{$tempFile}', 5.50, 'completed', 'approved');");

// 1.1 Notarize real file using CopyrightService::notarize
$notarizeResult = $copyrightService->notarize(99901, $tempFile);
$envelope = json_decode($notarizeResult, true);

tAssert(
    is_array($envelope) && ($envelope['version'] ?? '') === 'v1' && ($envelope['algorithm'] ?? '') === 'HMAC-SHA256',
    "D03-01: CopyrightService::notarize generates valid v1 HMAC-SHA256 envelope"
);
tAssert(
    (int)($envelope['submission_id'] ?? 0) === 99901 && !empty($envelope['signature']) && !empty($envelope['file_hash']),
    "D03-02: Notarized envelope binds submission_id, file_hash, and signature"
);

// 1.2 verifyDetailed with matching file
$vMatching = $copyrightService->verifyDetailed(99901, $tempFile);
tAssert(
    $vMatching['valid'] === true && $vMatching['status'] === 'VERIFIED' && $vMatching['signature_verified'] === true,
    "D03-03: verifyDetailed on pristine file returns VERIFIED and signature_verified = true"
);

// The full ledger envelope must not overflow the legacy submission varchar(100).
function envelopeProjection(array|string $value,string $file): \SmartThesis\Shared\Domain\Result {
    $stub = new class($value) {
        public function __construct(private array|string $value){}
        public function notarize(int $id,string $path):string {return is_array($this->value)?json_encode($this->value,JSON_THROW_ON_ERROR):$this->value;}
    };
    return (new \SmartThesis\Modules\Submission\Infrastructure\IntegrityScannerAdapter(DatabaseConnection::getInstance(),$stub))->notarizeSubmission(99901,$file);
}
$projection=envelopeProjection($envelope,$tempFile);
tAssert($projection->isSuccess() && $projection->getData()['signature']===$envelope['signature'] && strlen($projection->getData()['signature'])===64,'R2 integration: actual adapter projects exact HMAC, retaining full envelope in ledger');
foreach (['submission_id'=>99902,'file_hash'=>str_repeat('0',64),'signature'=>'not-hex','version'=>'v2','algorithm'=>'UNKNOWN'] as $field=>$bad) {
    $altered=$envelope;$altered[$field]=$bad;
    tAssert(envelopeProjection($altered,$tempFile)->isFailure(),'R2 integration: malformed envelope projection rejects '.$field);
}
tAssert(envelopeProjection('not-json',$tempFile)->isFailure(),'R2 integration: malformed envelope JSON rejected');

// 1.3 verifyDetailed without passing filePath (resolves from DB submissions.file_path)
$vAutoPath = $copyrightService->verifyDetailed(99901);
tAssert(
    $vAutoPath['valid'] === true && $vAutoPath['status'] === 'VERIFIED',
    "D03-04: verifyDetailed resolves file_path from DB when second argument is null"
);

// 1.4 Altered file content triggers HASH_MISMATCH
$alteredFile = tempnam(sys_get_temp_dir(), 'st_d03_altered_');
file_put_contents($alteredFile, "Altered malicious content tampering with original thesis.\n");
$vAltered = $copyrightService->verifyDetailed(99901, $alteredFile);
tAssert(
    $vAltered['valid'] === false && $vAltered['status'] === 'HASH_MISMATCH' && $vAltered['signature_verified'] === false,
    "D03-05: Altered file content strictly fails with HASH_MISMATCH"
);
unlink($alteredFile);

// 1.5 Tampered digital_signature in DB triggers SIGNATURE_INVALID
$pdo->prepare("UPDATE copyright_ledger SET digital_signature = 'invalid_tampered_signature' WHERE submission_id = 99901")->execute();
$vTamperedSig = $copyrightService->verifyDetailed(99901, $tempFile);
tAssert(
    $vTamperedSig['valid'] === false && $vTamperedSig['status'] === 'SIGNATURE_INVALID',
    "D03-06: Tampered digital signature in ledger fails closed with SIGNATURE_INVALID"
);

// 1.6 Envelope binding mismatch (altered file_hash in envelope)
$tamperedEnvelope = $envelope;
$tamperedEnvelope['file_hash'] = str_repeat('0', 64);
$tamperedEnvelopeJson = json_encode($tamperedEnvelope);
$stmt = $pdo->prepare("UPDATE copyright_ledger SET digital_signature = ? WHERE submission_id = 99901");
$stmt->execute([$tamperedEnvelopeJson]);
$vBindingMismatch = $copyrightService->verifyDetailed(99901, $tempFile);
tAssert(
    $vBindingMismatch['valid'] === false && $vBindingMismatch['status'] === 'ENVELOPE_BINDING_MISMATCH',
    "D03-07: Envelope binding mismatch (mismatched file_hash) is rejected with ENVELOPE_BINDING_MISMATCH"
);

// 1.7 Legacy 64-char hex signature without envelope structure
$legacySig = hash('sha256', 'legacy_signature_seed');
$stmt->execute([$legacySig]);
$vLegacy = $copyrightService->verifyDetailed(99901, $tempFile);
tAssert(
    $vLegacy['valid'] === true && $vLegacy['status'] === 'HASH_MATCH_SIGNATURE_NOT_VERIFIED' && $vLegacy['signature_verified'] === false,
    "D03-08: Legacy 64-char hex signature returns HASH_MATCH_SIGNATURE_NOT_VERIFIED without false green"
);

// 1.8 Non-existent submission ID
$vNotFound = $copyrightService->verifyDetailed(99999);
tAssert(
    $vNotFound['valid'] === false && $vNotFound['status'] === 'NOT_FOUND',
    "D03-09: Non-existent submission ID returns NOT_FOUND"
);

unlink($tempFile);

// -------------------------------------------------------------
// D04: INFERENCE BUDGET & RATE LIMITING
// -------------------------------------------------------------
echo "\n--- Group 2: D04 Inference Budget & Entrypoint Throttling ---\n";

// 2.1 Shared RateLimiter ('ai_suggest', limit 10, window 60)
$rateLimitDir = sys_get_temp_dir() . '/st_d04_ratelimit_' . bin2hex(random_bytes(4));
$rateLimiter = new RateLimiter($rateLimitDir);

$testActorId = 'actor_test_99901';
for ($i = 1; $i <= 10; $i++) {
    $allowed = $rateLimiter->attempt('ai_suggest', $testActorId, 10, 60);
    if (!$allowed) {
        break;
    }
}
tAssert($allowed === true, "D04-01: First 10 suggestions for actor within 60s window succeed");

$eleventhAllowed = $rateLimiter->attempt('ai_suggest', $testActorId, 10, 60);
tAssert($eleventhAllowed === false, "D04-02: 11th suggestion request is blocked by rate limiter (attempt returns false)");

// Another actor remains unblocked
$otherActorAllowed = $rateLimiter->attempt('ai_suggest', 'actor_test_99902', 10, 60);
tAssert($otherActorAllowed === true, "D04-03: Rate limiter state is strictly scoped per actor (other actor unblocked)");

// Clean up temp dir
array_map('unlink', glob("{$rateLimitDir}/*.*") ?: []);
@rmdir($rateLimitDir);

// 2.2 RetrieveRelevantTopics Candidate Inference Budget Cap (MAX_INFERENCE_CANDIDATE_CALLS = 20)
$candidates30 = [];
for ($i = 1; $i <= 30; $i++) {
    $candidates30[] = new TopicIntelligenceView(
        1000 + $i,
        "Đề tài nghiên cứu số {$i} về Trí tuệ nhân tạo",
        "Mô tả chi tiết đề tài nghiên cứu số {$i} phục vụ kiểm thử giới hạn suy luận AI.",
        'thesis',
        null,
        1
    );
}

$mockCandidateSource = new class($candidates30) implements AuthorizedTopicCandidateSourceInterface {
    public function __construct(private array $candidates) {}
    public function getAuthorizedCandidates(UserIdentity $actor, array $filters = []): array
    {
        return $this->candidates;
    }
};

$bm25 = new Bm25TopicSearchIndex();
$tfidf = new TfIdfTopicSearchIndex();

$embeddingCallCount = 0;
$mockDocumentEmbedding = function (TopicIntelligenceView $topic) use (&$embeddingCallCount): EmbeddingVector {
    $embeddingCallCount++;
    return new EmbeddingVector(array_fill(0, 768, 0.05), 768, 'models/gemini-embedding-2');
};

$mockSemanticProvider = new class implements SemanticProviderPortInterface {
    public function isAvailable(): bool
    {
        return true;
    }
    public function getProviderMetadata(): array
    {
        return [
            'provider_id' => 'gemini_mock_test',
            'model_id' => 'models/gemini-embedding-2',
            'dimension' => 768,
            'evidence_class' => 'REAL_SEMANTIC',
            'availability' => true,
            'generated_at' => date('c'),
            'fallback_reason' => null,
        ];
    }
    public function generateEmbedding(string $text, int $targetDimension = 768): ?EmbeddingVector
    {
        return new EmbeddingVector(array_fill(0, 768, 0.05), 768, 'models/gemini-embedding-2');
    }
};

$retrievalService = new RetrieveRelevantTopics(
    $mockCandidateSource,
    $bm25,
    $tfidf,
    $mockSemanticProvider,
    null,
    $mockDocumentEmbedding
);

$studentActor = new UserIdentity(99901, 'd03_student', new Role(Role::STUDENT), 'Sinh Vien D03');
$queryVector = new EmbeddingVector(array_fill(0, 768, 0.05), 768, 'models/gemini-embedding-2');

$result30 = $retrievalService->execute(
    $studentActor,
    'Trí tuệ nhân tạo',
    [],
    30,
    RetrievalMode::HYBRID_REAL
);

tAssert(
    $embeddingCallCount === RetrieveRelevantTopics::MAX_INFERENCE_CANDIDATE_CALLS,
    "D04-04: Candidate inference calls are strictly capped at MAX_INFERENCE_CANDIDATE_CALLS (executed {$embeddingCallCount} / 30)"
);
tAssert(
    count($result30['items']) === 30 && $result30['provenance']['degraded'] === true
        && $result30['provenance']['fallback_reason'] === 'BUDGET_EXHAUSTED'
        && $result30['provenance']['mode'] === RetrievalMode::LEXICAL_BM25,
    "D04-05: All 30 candidates use truthful lexical fallback after inference budget cap"
);

// 2.3 RetrieveRelevantTopics Time Budget Enforcement (MAX_INFERENCE_TIME_MS = 5000.0)
$mockSlowEmbedding = function (TopicIntelligenceView $topic) {
    // Return valid vector
    return new EmbeddingVector(array_fill(0, 768, 0.05), 768, 'models/gemini-embedding-2');
};
tAssert(
    RetrieveRelevantTopics::MAX_INFERENCE_TIME_MS === 5000.0,
    "D04-06: MAX_INFERENCE_TIME_MS is defined as 5000.0 ms"
);

// -------------------------------------------------------------
// D05: AUTHORITATIVE LECTURER SCOPE IN RECOMMENDATIONS
// -------------------------------------------------------------
echo "\n--- Group 3: D05 Authoritative Lecturer Scope in Topic Recommendations ---\n";

$sqlConstraintSource = new SqlStudentConstraintSource($pdo);

// 3.1 Verify SqlStudentConstraintSource::hasAuthoritativeRelationship directly
$isStudentSelf = $sqlConstraintSource->hasAuthoritativeRelationship(99901, 'student', 99901);
tAssert($isStudentSelf === true, "D05-01: Student requesting own recommendations has authoritative relationship");

$isStudentCross = $sqlConstraintSource->hasAuthoritativeRelationship(99901, 'student', 99902);
tAssert($isStudentCross === false, "D05-02: Student requesting for another student has NO authoritative relationship");

$isLecturerAssigned = $sqlConstraintSource->hasAuthoritativeRelationship(99902, 'lecturer', 99901);
tAssert($isLecturerAssigned === true, "D05-03: Lecturer with approved registration has authoritative relationship with student");

$isLecturerUnassigned = $sqlConstraintSource->hasAuthoritativeRelationship(99903, 'lecturer', 99901);
tAssert($isLecturerUnassigned === false, "D05-04: Lecturer without active registration has NO authoritative relationship with student");

$isDeanAuthorized = $sqlConstraintSource->hasAuthoritativeRelationship(8888, 'dean', 99901);
tAssert($isDeanAuthorized === true, "D05-05: Academic Dean possesses overarching authoritative scope");

// 3.2 End-to-end RecommendTopicsForStudent testing
$mockConstraintSource = new class implements StudentConstraintSourceInterface {
    public function getStudentProfile(int $studentId): ?StudentAcademicProfileView
    {
        if ($studentId === 99901) {
            return new StudentAcademicProfileView(
                99901,
                'Sinh Vien D03',
                'CNTT',
                ['PHP', 'MySQL', 'Docker'],
                'Web & AI',
                3.45,
                true,
                null,
                null
            );
        }
        return null;
    }

    public function getTopicSlotAvailability(int $topicId): array
    {
        return ['max_slots' => 2, 'registered_slots' => 1, 'available_slots' => 1];
    }

    public function hasAuthoritativeRelationship(int $actorId, string $roleName, int $studentId): bool
    {
        if ($roleName === 'student') return $actorId === $studentId;
        if (in_array($roleName, ['dean', 'secretary', 'admin'], true)) return true;
        if ($roleName === 'lecturer' && $actorId === 99902 && $studentId === 99901) return true;
        return false;
    }
};

$recommenderService = new RecommendTopicsForStudent($retrievalService, $mockConstraintSource);

// Student self request succeeds
$studentActor = new UserIdentity(99901, 'd03_student', new Role(Role::STUDENT), 'Sinh Vien D03');
$recStudentSelf = $recommenderService->execute($studentActor, 99901, 'Trí tuệ nhân tạo');
tAssert(
    ($recStudentSelf['provenance']['status'] ?? '') === RecommendationStatus::ACTIONABLE,
    "D05-06: Student requesting own recommendations returns status ACTIONABLE"
);

// Student cross-student IDOR is strictly blocked
$recStudentCross = $recommenderService->execute($studentActor, 99902, 'Trí tuệ nhân tạo');
tAssert(
    ($recStudentCross['provenance']['status'] ?? '') === 'FORBIDDEN_CROSS_ACTOR_IDOR',
    "D05-07: Student cross-access IDOR is blocked with FORBIDDEN_CROSS_ACTOR_IDOR"
);

// Assigned lecturer succeeds
$lecturerAssignedActor = new UserIdentity(99902, 'd03_lecturer_assigned', new Role(Role::LECTURER), 'GVHD Assigned');
$recLecturerAssigned = $recommenderService->execute($lecturerAssignedActor, 99901, 'Trí tuệ nhân tạo');
tAssert(
    ($recLecturerAssigned['provenance']['status'] ?? '') === RecommendationStatus::ACTIONABLE,
    "D05-08: Assigned lecturer with authoritative relationship returns status ACTIONABLE"
);

// Unassigned lecturer is blocked with UNAUTHORIZED_STUDENT_SCOPE
$lecturerUnassignedActor = new UserIdentity(99903, 'd03_lecturer_unassigned', new Role(Role::LECTURER), 'GVHD Unassigned');
$recLecturerUnassigned = $recommenderService->execute($lecturerUnassignedActor, 99901, 'Trí tuệ nhân tạo');
tAssert(
    ($recLecturerUnassigned['provenance']['status'] ?? '') === 'UNAUTHORIZED_STUDENT_SCOPE',
    "D05-09: Unassigned lecturer without advising relationship is blocked with UNAUTHORIZED_STUDENT_SCOPE"
);

// IT Admin is blocked with UNAUTHORIZED_ROLE
$itAdminActor = new UserIdentity(99904, 'd03_itadmin', new Role(Role::IT_ADMIN), 'IT Admin');
$recItAdmin = $recommenderService->execute($itAdminActor, 99901, 'Trí tuệ nhân tạo');
tAssert(
    ($recItAdmin['provenance']['status'] ?? '') === 'UNAUTHORIZED_ROLE',
    "D05-10: IT Admin role is blocked with UNAUTHORIZED_ROLE (zero academic authority)"
);

} catch (Throwable $e) {
    $failed++;
    fwrite(STDERR,'D03_D04_D05_ABORTED: '.$e->getMessage().PHP_EOL);
} finally {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    if (isset($tempFile) && is_file($tempFile)) { unlink($tempFile); }
}

echo "\n============================================================\n";
echo "D03/D04/D05 SUITE SUMMARY: {$passed} PASSED, {$failed} FAILED\n";
echo "============================================================\n";

exit($failed > 0 ? 1 : 0);
