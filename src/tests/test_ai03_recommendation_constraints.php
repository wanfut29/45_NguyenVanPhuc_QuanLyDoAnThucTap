<?php

declare(strict_types=1);

/**
 * test_ai03_recommendation_constraints.php — Comprehensive Test Suite for AI03 Constraint-Aware Recommendations
 * 
 * Verifies:
 * 1. Authorization & IDOR boundaries (Student self-only, management allowed, IT Admin & Enterprise blocked).
 * 2. Hard academic constraints precede ranking (thesis eligibility, slot availability, registration conflict).
 * 3. Personal profile skills are strictly treated as SELF_DECLARED (never claimed verified).
 * 4. Deterministic, normalized heuristic scoring in [0.0, 1.0].
 * 5. Structured, grounded explainability without requiring external LLM generation.
 * 6. Resilience and failure independence during AI provider outages.
 */

require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once __DIR__ . '/../modules/Identity/Domain/Role.php';
require_once __DIR__ . '/../modules/Identity/Domain/UserIdentity.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Model/RecommendationStatus.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Model/RetrievalMode.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Model/RankedTopicCandidate.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Model/RetrievalProvenance.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Model/TopicRecommendation.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/ReadModel/TopicIntelligenceView.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/ReadModel/StudentAcademicProfileView.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Port/AuthorizedTopicCandidateSourceInterface.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Port/LexicalSearchIndexInterface.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Port/SemanticProviderPortInterface.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Port/StudentConstraintSourceInterface.php';
require_once __DIR__ . '/../modules/Intelligence/Infrastructure/Persistence/SqlAuthorizedTopicCandidateSource.php';
require_once __DIR__ . '/../modules/Intelligence/Infrastructure/Persistence/SqlStudentConstraintSource.php';
require_once __DIR__ . '/../modules/Intelligence/Infrastructure/Lexical/Bm25TopicSearchIndex.php';
require_once __DIR__ . '/../modules/Intelligence/Infrastructure/Lexical/TfIdfTopicSearchIndex.php';
require_once __DIR__ . '/../modules/Intelligence/Infrastructure/Adapter/DefaultSemanticProvider.php';
require_once __DIR__ . '/../modules/Intelligence/Application/RetrieveRelevantTopics.php';
require_once __DIR__ . '/../modules/Intelligence/Application/RecommendTopicsForStudent.php';
require_once __DIR__ . '/../modules/Intelligence/Presentation/TopicRecommendationBridge.php';

use SmartThesis\Modules\Identity\Domain\Role;
use SmartThesis\Modules\Identity\Domain\UserIdentity;
use SmartThesis\Modules\Intelligence\Application\RecommendTopicsForStudent;
use SmartThesis\Modules\Intelligence\Application\RetrieveRelevantTopics;
use SmartThesis\Modules\Intelligence\Domain\Model\RecommendationStatus;
use SmartThesis\Modules\Intelligence\Domain\Model\RetrievalMode;
use SmartThesis\Modules\Intelligence\Domain\Port\AuthorizedTopicCandidateSourceInterface;
use SmartThesis\Modules\Intelligence\Domain\Port\StudentConstraintSourceInterface;
use SmartThesis\Modules\Intelligence\Domain\ReadModel\StudentAcademicProfileView;
use SmartThesis\Modules\Intelligence\Domain\ReadModel\TopicIntelligenceView;
use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\DefaultSemanticProvider;
use SmartThesis\Modules\Intelligence\Infrastructure\Lexical\Bm25TopicSearchIndex;
use SmartThesis\Modules\Intelligence\Infrastructure\Lexical\TfIdfTopicSearchIndex;
use SmartThesis\Modules\Intelligence\Presentation\TopicRecommendationBridge;

$passed = 0;
$failed = 0;

function ai03Test(string $name, callable $fn): void {
    global $passed, $failed;
    try {
        $fn();
        echo "  [PASS] {$name}\n";
        $passed++;
    } catch (\Throwable $e) {
        echo "  [FAIL] {$name}: {$e->getMessage()}\n";
        $failed++;
    }
}

function ai03Assert(bool $condition, string $msg): void {
    if (!$condition) {
        throw new \RuntimeException($msg);
    }
}

echo "============================================================\n";
echo " SMART-THESIS: AI03 CONSTRAINT-AWARE RECOMMENDATION SUITE\n";
echo "============================================================\n\n";

// In-Memory Test Candidate Source for AI02 Retrieval
class MockAuthorizedTopicCandidateSource implements AuthorizedTopicCandidateSourceInterface
{
    /** @var TopicIntelligenceView[] */
    private array $topics;

    public function __construct(array $topics)
    {
        $this->topics = $topics;
    }

    public function getAuthorizedCandidates(UserIdentity $actor, array $filters = []): array
    {
        if ($actor->getRoleName() === Role::IT_ADMIN) {
            return [];
        }

        $candidates = $this->topics;
        if (!empty($filters['type'])) {
            $candidates = array_filter($candidates, fn($t) => $t->getType() === $filters['type']);
        }
        return array_values($candidates);
    }
}

// In-Memory Test Constraint Source for Student Profiles & Topic Slots
class MockStudentConstraintSource implements StudentConstraintSourceInterface
{
    /** @var array<int, StudentAcademicProfileView> */
    private array $profiles = [];
    /** @var array<int, array{max_slots: int, registered_slots: int, available_slots: int}> */
    private array $slots = [];

    public function setProfile(StudentAcademicProfileView $profile): void
    {
        $this->profiles[$profile->getStudentId()] = $profile;
    }

    public function setSlots(int $topicId, int $maxSlots, int $registeredSlots): void
    {
        $this->slots[$topicId] = [
            'max_slots'        => $maxSlots,
            'registered_slots' => $registeredSlots,
            'available_slots'  => max(0, $maxSlots - $registeredSlots),
        ];
    }

    public function getStudentProfile(int $studentId): ?StudentAcademicProfileView
    {
        return $this->profiles[$studentId] ?? null;
    }

    public function getTopicSlotAvailability(int $topicId): array
    {
        return $this->slots[$topicId] ?? [
            'max_slots'        => 1,
            'registered_slots' => 0,
            'available_slots'  => 1,
        ];
    }

    /** @var array<string, bool> */
    private array $allowedRelationships = [
        '10:lecturer:1' => true,
    ];

    public function setAuthoritativeRelationship(int $actorId, string $roleName, int $studentId, bool $allowed): void
    {
        $this->allowedRelationships["{$actorId}:{$roleName}:{$studentId}"] = $allowed;
    }

    public function hasAuthoritativeRelationship(int $actorId, string $roleName, int $studentId): bool
    {
        if ($roleName === 'student') return $actorId === $studentId;
        if (in_array($roleName, ['dean', 'secretary', 'admin'], true)) return true;
        return $this->allowedRelationships["{$actorId}:{$roleName}:{$studentId}"] ?? false;
    }
}

function buildTestFixture(): array {
    $topics = [
        new TopicIntelligenceView(
            101,
            'Nghiên cứu ứng dụng Deep Learning trong phân loại ảnh y tế X-quang',
            'Đề tài tập trung xây dựng mô hình mạng nơ-ron tích chập (CNN, PyTorch, Python) phát hiện bệnh lý phổi.',
            'thesis',
            null,
            1
        ),
        new TopicIntelligenceView(
            102,
            'Xây dựng hệ thống backend microservices với PHP Laravel và Docker',
            'Phát triển API quy mô lớn sử dụng PHP, Laravel, Redis, MySQL và Docker containers.',
            'thesis',
            null,
            1
        ),
        new TopicIntelligenceView(
            103,
            'Thực tập phát triển ứng dụng di động Flutter và NodeJS tại doanh nghiệp',
            'Xây dựng ứng dụng mobile đa nền tảng Flutter, tích hợp NodeJS backend và MongoDB.',
            'internship',
            null,
            1
        ),
        new TopicIntelligenceView(
            104,
            'Nghiên cứu ứng dụng Blockchain Ethereum và Smart Contract',
            'Phân tích bảo mật hợp đồng thông minh Solidity và EVM.',
            'thesis',
            null,
            1
        ),
    ];

    $candidateSource = new MockAuthorizedTopicCandidateSource($topics);
    $constraintSource = new MockStudentConstraintSource();

    // Default student 1: Eligible for thesis, skills in PHP/Laravel, 0 active registrations
    $student1 = new StudentAcademicProfileView(
        1,
        'Nguyễn Văn Học',
        'Công nghệ Thông tin',
        ['PHP', 'Laravel', 'MySQL'],
        'Lập trình Web Backend',
        3.5,
        true, // thesis eligible
        null,
        null
    );
    $constraintSource->setProfile($student1);

    // Topic slots default
    $constraintSource->setSlots(101, 2, 0); // 2 slots available
    $constraintSource->setSlots(102, 1, 0); // 1 slot available
    $constraintSource->setSlots(103, 5, 1); // 4 slots available
    $constraintSource->setSlots(104, 1, 1); // 0 slots available (SLOTS_FULL)

    $bm25 = new Bm25TopicSearchIndex();
    $tfidf = new TfIdfTopicSearchIndex();
    $semantic = new DefaultSemanticProvider();

    $retrievalUseCase = new RetrieveRelevantTopics($candidateSource, $bm25, $tfidf, $semantic);
    $recommenderUseCase = new RecommendTopicsForStudent($retrievalUseCase, $constraintSource);

    return [
        'recommender'      => $recommenderUseCase,
        'constraintSource' => $constraintSource,
        'retrievalUseCase' => $retrievalUseCase,
    ];
}

// ─────────────────────────────────────────────────────────────
// SUITE 1: AUTHORIZATION & ACTOR IDOR BOUNDARIES
// ─────────────────────────────────────────────────────────────

ai03Test("REC-AUTH-01: Student A cannot request recommendations for Student B (cross-actor IDOR blocked)", function (): void {
    $f = buildTestFixture();
    $recommender = $f['recommender'];

    $studentA = new UserIdentity(1, 'sv01', new Role(Role::STUDENT), 'Nguyễn Văn Học');
    // Student A queries targetStudentId = 2
    $response = $recommender->execute($studentA, 2);

    ai03Assert(empty($response['recommendations']), "Cross-actor query must yield zero recommendations");
    ai03Assert($response['provenance']['status'] === 'FORBIDDEN_CROSS_ACTOR_IDOR', "Must return FORBIDDEN_CROSS_ACTOR_IDOR");
});

ai03Test("REC-AUTH-02: Student requesting recommendations for self succeeds", function (): void {
    $f = buildTestFixture();
    $recommender = $f['recommender'];

    $studentA = new UserIdentity(1, 'sv01', new Role(Role::STUDENT), 'Nguyễn Văn Học');
    $response = $recommender->execute($studentA, 1);

    ai03Assert(!empty($response['recommendations']), "Student must receive recommendations for self");
    ai03Assert($response['provenance']['status'] === RecommendationStatus::ACTIONABLE, "Provenance status must be ACTIONABLE");
    ai03Assert($response['student']['student_id'] === 1, "Student payload must match ID 1");
});

ai03Test("REC-AUTH-03A: Dean can request advisory recommendations on behalf of student (data minimized)", function (): void {
    $f = buildTestFixture();
    $recommender = $f['recommender'];

    $dean = new UserIdentity(20, 'dean01', new Role(Role::DEAN), 'PGS.TS. Trưởng Khoa');
    $response = $recommender->execute($dean, 1);

    ai03Assert(!empty($response['recommendations']), "Dean should be able to view advisory recommendations for student 1");
    ai03Assert($response['provenance']['status'] === RecommendationStatus::ACTIONABLE, "Status must be ACTIONABLE");
    // Verify management data minimization: raw GPA and raw self-declared skills are NOT exposed in student payload
    ai03Assert(!isset($response['student']['gpa']), "Dean response must NOT expose raw student GPA (data minimization)");
    ai03Assert(!isset($response['student']['self_declared_skills']), "Dean response must NOT expose raw student self_declared_skills block (data minimization)");
    ai03Assert($response['student']['student_id'] === 1, "Must contain student ID 1");
});

ai03Test("REC-AUTH-03B: Secretary can request advisory recommendations on behalf of student (data minimized)", function (): void {
    $f = buildTestFixture();
    $recommender = $f['recommender'];

    $secretary = new UserIdentity(21, 'sec01', new Role(Role::SECRETARY), 'Thư Ký Khoa');
    $response = $recommender->execute($secretary, 1);

    ai03Assert(!empty($response['recommendations']), "Secretary should be able to view advisory recommendations for student 1");
    ai03Assert($response['provenance']['status'] === RecommendationStatus::ACTIONABLE, "Status must be ACTIONABLE");
    ai03Assert(!isset($response['student']['gpa']), "Secretary response must NOT expose raw student GPA");
    ai03Assert(!isset($response['student']['self_declared_skills']), "Secretary response must NOT expose raw student self_declared_skills");
});

ai03Test("REC-AUTH-03C: Admin can request advisory recommendations on behalf of student (data minimized)", function (): void {
    $f = buildTestFixture();
    $recommender = $f['recommender'];

    $admin = new UserIdentity(22, 'admin01', new Role(Role::ADMIN), 'Quản Trị Học Vụ');
    $response = $recommender->execute($admin, 1);

    ai03Assert(!empty($response['recommendations']), "Admin should be able to view advisory recommendations for student 1");
    ai03Assert($response['provenance']['status'] === RecommendationStatus::ACTIONABLE, "Status must be ACTIONABLE");
    ai03Assert(!isset($response['student']['gpa']), "Admin response must NOT expose raw student GPA");
    ai03Assert(!isset($response['student']['self_declared_skills']), "Admin response must NOT expose raw student self_declared_skills");
});

ai03Test("REC-AUTH-03D: Lecturer can request advisory counseling recommendations for student", function (): void {
    $f = buildTestFixture();
    $recommender = $f['recommender'];

    $lecturer = new UserIdentity(10, 'gv10', new Role(Role::LECTURER), 'TS. Trần Giảng Viên');
    $response = $recommender->execute($lecturer, 1);

    ai03Assert(!empty($response['recommendations']), "Lecturer should be able to view advisory recommendations for student 1");
    ai03Assert($response['provenance']['status'] === RecommendationStatus::ACTIONABLE, "Status must be ACTIONABLE");
    ai03Assert(!isset($response['student']['gpa']), "Lecturer response must NOT expose raw student GPA");
});

ai03Test("REC-AUTH-03E: Unassigned lecturer without relationship is blocked (D05 relationship gate)", function (): void {
    $f = buildTestFixture();
    $recommender = $f['recommender'];

    $unassignedLecturer = new UserIdentity(99, 'gv99', new Role(Role::LECTURER), 'TS. Giảng Viên Khác');
    $response = $recommender->execute($unassignedLecturer, 1);

    ai03Assert(empty($response['recommendations']), "Unassigned lecturer must receive 0 recommendations");
    ai03Assert($response['provenance']['status'] === 'UNAUTHORIZED_STUDENT_SCOPE', "Must return UNAUTHORIZED_STUDENT_SCOPE");
    ai03Assert(empty($response['student']), "Student private projection must not be returned to unassigned lecturer");
});

ai03Test("REC-AUTH-04: IT Admin possesses zero academic recommendation authority (fail closed)", function (): void {
    $f = buildTestFixture();
    $recommender = $f['recommender'];

    $itAdmin = new UserIdentity(99, 'admin_it', new Role(Role::IT_ADMIN), 'Quản Trị Hệ Thống');
    $response = $recommender->execute($itAdmin, 1);

    ai03Assert(empty($response['recommendations']), "IT Admin must receive 0 recommendations (fail closed)");
    ai03Assert($response['provenance']['status'] === 'UNAUTHORIZED_ROLE', "Must return UNAUTHORIZED_ROLE");
});

ai03Test("REC-AUTH-05: Enterprise partner cannot query student recommendations (fail closed)", function (): void {
    $f = buildTestFixture();
    $recommender = $f['recommender'];

    $enterprise = new UserIdentity(5, 'ent01', new Role(Role::ENTERPRISE), 'Công Ty Cổ Phần Công Nghệ ABC');
    $response = $recommender->execute($enterprise, 1);

    ai03Assert(empty($response['recommendations']), "Enterprise must receive 0 recommendations");
    ai03Assert($response['provenance']['status'] === 'UNAUTHORIZED_ROLE', "Must return UNAUTHORIZED_ROLE");
});

// ─────────────────────────────────────────────────────────────
// SUITE 2: HARD ACADEMIC CONSTRAINTS PRECEDING RANKING
// ─────────────────────────────────────────────────────────────

ai03Test("REC-CONST-01: Ineligible student (thesis_eligible = 0) has thesis topics marked INELIGIBLE and non-actionable", function (): void {
    $f = buildTestFixture();
    $recommender = $f['recommender'];
    $constraintSource = $f['constraintSource'];

    // Student 2: Ineligible for thesis (thesis_eligible = false), skills in PHP/Laravel/Flutter
    $student2 = new StudentAcademicProfileView(
        2,
        'Lê Văn Thực Tập',
        'Công nghệ Thông tin',
        ['PHP', 'Laravel', 'Flutter'],
        'Web & Mobile',
        2.4,
        false, // NOT eligible for Capstone Thesis
        null,
        null
    );
    $constraintSource->setProfile($student2);

    $studentUser2 = new UserIdentity(2, 'sv02', new Role(Role::STUDENT), 'Lê Văn Thực Tập');
    $response = $recommender->execute($studentUser2, 2, 'Laravel Flutter');

    $recs = $response['recommendations'];
    ai03Assert(!empty($recs), "Should return evaluated candidates");

    // The internship topic (103) is eligible and actionable, so it must rank #1 even if thesis 102 matches skills better
    ai03Assert($recs[0]['is_actionable'] === true, "Rank 1 must be actionable");
    ai03Assert($recs[0]['type'] === 'internship', "Rank 1 must be the internship topic");

    // Thesis topics (101, 102, 104) must have status = INELIGIBLE and is_actionable = false
    foreach ($recs as $rec) {
        if ($rec['type'] === 'thesis') {
            ai03Assert($rec['is_actionable'] === false, "Thesis topic must be non-actionable for ineligible student");
            ai03Assert($rec['status'] === RecommendationStatus::INELIGIBLE, "Thesis topic status must be INELIGIBLE");
            ai03Assert(str_contains($rec['constraints']['eligibility_reason'], 'chưa đủ điều kiện'), "Reason must explain ineligibility");
        }
    }
});

ai03Test("REC-CONST-02: Topic with 0 available slots is marked SLOTS_FULL and non-actionable", function (): void {
    $f = buildTestFixture();
    $recommender = $f['recommender'];

    $studentA = new UserIdentity(1, 'sv01', new Role(Role::STUDENT), 'Nguyễn Văn Học');
    // Query for Blockchain topic 104 (which has 0 slots available)
    $response = $recommender->execute($studentA, 1, 'Blockchain Ethereum Solidity');

    $foundTopic104 = false;
    foreach ($response['recommendations'] as $rec) {
        if ($rec['topic_id'] === 104) {
            $foundTopic104 = true;
            ai03Assert($rec['is_actionable'] === false, "Topic 104 must be non-actionable");
            ai03Assert($rec['status'] === RecommendationStatus::SLOTS_FULL, "Topic 104 status must be SLOTS_FULL");
            ai03Assert($rec['constraints']['slots_available'] === false, "slots_available must be false");
        }
    }
    ai03Assert($foundTopic104, "Topic 104 must be present in evaluated candidates");
});

ai03Test("REC-CONST-03: Student with active registration is flagged ALREADY_REGISTERED and non-actionable", function (): void {
    $f = buildTestFixture();
    $recommender = $f['recommender'];
    $constraintSource = $f['constraintSource'];

    // Student 3: Already has an approved registration
    $student3 = new StudentAcademicProfileView(
        3,
        'Trần Đã Đăng Ký',
        'Công nghệ Thông tin',
        ['PHP', 'Laravel'],
        'Web',
        3.2,
        true,
        55, // active registration ID
        'approved' // approved status
    );
    $constraintSource->setProfile($student3);

    $studentUser3 = new UserIdentity(3, 'sv03', new Role(Role::STUDENT), 'Trần Đã Đăng Ký');
    $response = $recommender->execute($studentUser3, 3);

    foreach ($response['recommendations'] as $rec) {
        ai03Assert($rec['is_actionable'] === false, "All topics must be non-actionable when student already registered");
        ai03Assert($rec['status'] === RecommendationStatus::ALREADY_REGISTERED, "Status must be ALREADY_REGISTERED");
        ai03Assert($rec['constraints']['already_registered'] === true, "already_registered constraint must be true");
    }
});

ai03Test("REC-CONST-04: Hard constraint cannot be overridden by high ranking score", function (): void {
    $f = buildTestFixture();
    $recommender = $f['recommender'];
    $constraintSource = $f['constraintSource'];

    // Topic 102 matches student skills 100%, but topic 102 has 0 slots
    $constraintSource->setSlots(102, 1, 1); // 0 slots available now!

    $studentA = new UserIdentity(1, 'sv01', new Role(Role::STUDENT), 'Nguyễn Văn Học');
    $response = $recommender->execute($studentA, 1, 'Laravel PHP');

    $recs = $response['recommendations'];
    // Actionable topics must come first
    $seenNonActionable = false;
    foreach ($recs as $rec) {
        if (!$rec['is_actionable']) {
            $seenNonActionable = true;
        } else {
            ai03Assert(!$seenNonActionable, "An actionable topic must never rank after a non-actionable topic");
        }
    }
});

// ─────────────────────────────────────────────────────────────
// SUITE 3: DETERMINISTIC SCORING & NORMALIZATION
// ─────────────────────────────────────────────────────────────

ai03Test("REC-SCORE-01: Deterministic ranking across identical runs", function (): void {
    $f = buildTestFixture();
    $recommender = $f['recommender'];

    $studentA = new UserIdentity(1, 'sv01', new Role(Role::STUDENT), 'Nguyễn Văn Học');
    $res1 = $recommender->execute($studentA, 1, 'Laravel backend');
    $res2 = $recommender->execute($studentA, 1, 'Laravel backend');

    $ids1 = array_map(fn($r) => $r['topic_id'], $res1['recommendations']);
    $ids2 = array_map(fn($r) => $r['topic_id'], $res2['recommendations']);

    ai03Assert($ids1 === $ids2, "Rankings must be 100% deterministic across identical executions");

    $scores1 = array_map(fn($r) => $r['recommendation_score'], $res1['recommendations']);
    $scores2 = array_map(fn($r) => $r['recommendation_score'], $res2['recommendations']);
    ai03Assert($scores1 === $scores2, "Scores must be 100% deterministic");
});

ai03Test("REC-SCORE-02: Topic matching self-declared skills ranks higher than unmatched topic", function (): void {
    $f = buildTestFixture();
    $recommender = $f['recommender'];

    $studentA = new UserIdentity(1, 'sv01', new Role(Role::STUDENT), 'Nguyễn Văn Học');
    // Student 1 has skills: PHP, Laravel, MySQL
    // Topic 102 matches PHP, Laravel, MySQL
    // Topic 101 matches Deep Learning, CNN, PyTorch
    $response = $recommender->execute($studentA, 1);

    $recs = $response['recommendations'];
    $topRec = $recs[0];
    ai03Assert($topRec['topic_id'] === 102, "Topic 102 (PHP Laravel) must rank top for student with PHP/Laravel skills");
    ai03Assert($topRec['signals']['skill_match_score'] > 0.5, "Skill match score must be high for Topic 102");
    ai03Assert(in_array('Laravel', $topRec['signals']['matched_skills'], true), "Matched skills must contain Laravel");
});

ai03Test("REC-SCORE-03: Score normalization strictly bounded in [0.0, 1.0]", function (): void {
    $f = buildTestFixture();
    $recommender = $f['recommender'];

    $studentA = new UserIdentity(1, 'sv01', new Role(Role::STUDENT), 'Nguyễn Văn Học');
    $response = $recommender->execute($studentA, 1, 'deep learning laravel');

    foreach ($response['recommendations'] as $rec) {
        $score = $rec['recommendation_score'];
        ai03Assert($score >= 0.0 && $score <= 1.0, "Score {$score} must be within [0.0, 1.0]");
        ai03Assert($rec['signals']['retrieval_score'] >= 0.0 && $rec['signals']['retrieval_score'] <= 1.0, "retrieval_score must be in [0.0, 1.0]");
        ai03Assert($rec['signals']['skill_match_score'] >= 0.0 && $rec['signals']['skill_match_score'] <= 1.0, "skill_match_score must be in [0.0, 1.0]");
        ai03Assert($rec['signals']['expertise_match_score'] >= 0.0 && $rec['signals']['expertise_match_score'] <= 1.0, "expertise_match_score must be in [0.0, 1.0]");
    }
});

ai03Test("REC-SCORE-04: Normalization edge cases (empty query, empty skills, zero signals) produce safe bounded scores", function (): void {
    $f = buildTestFixture();
    $recommender = $f['recommender'];
    $constraintSource = $f['constraintSource'];

    // Student with zero skills and empty expertise
    $emptyStudent = new StudentAcademicProfileView(
        99, 'Sinh Viên Trắng', 'CNTT', [], '', 3.0, true
    );
    $constraintSource->setProfile($emptyStudent);

    $studentUser = new UserIdentity(99, 'sv99', new Role(Role::STUDENT), 'Sinh Viên Trắng');
    // Query with empty string
    $response = $recommender->execute($studentUser, 99, '');

    // Even with empty query and empty skills, should execute without NaN, INF or fatal errors
    ai03Assert(is_array($response), "Response must be valid array");
    foreach ($response['recommendations'] as $rec) {
        $score = $rec['recommendation_score'];
        ai03Assert(!is_nan($score) && !is_infinite($score), "Score must not be NaN or INF");
        ai03Assert($score >= 0.0 && $score <= 1.0, "Score must be bounded in [0.0, 1.0]");
    }
});

// ─────────────────────────────────────────────────────────────
// SUITE 4: EXPLAINABILITY & SELF-DECLARED SKILL CONTRACT
// ─────────────────────────────────────────────────────────────

ai03Test("REC-EXP-01: Explanations ground in actual signals and state self-declared skill qualification", function (): void {
    $f = buildTestFixture();
    $recommender = $f['recommender'];

    $studentA = new UserIdentity(1, 'sv01', new Role(Role::STUDENT), 'Nguyễn Văn Học');
    $response = $recommender->execute($studentA, 1, 'Laravel');

    $topRec = $response['recommendations'][0];
    $exps = implode(' ', $topRec['explanations']);

    // Must clearly state skills are declared by student and unverified
    ai03Assert(str_contains($exps, 'do sinh viên khai báo'), "Explanation must explicitly qualify skills as self-declared by student");
    ai03Assert(str_contains($exps, 'kỹ năng chưa qua kiểm định'), "Explanation must qualify skills as not verified");

    // Must NOT contain verified competence claim
    ai03Assert(!str_contains($exps, 'đã xác minh'), "Explanation must NOT claim verified competence");
    ai03Assert(!str_contains($exps, 'chứng nhận năng lực'), "Explanation must NOT claim certified competence");
});

ai03Test("REC-EXP-02: Structured explanations work deterministically without external LLM", function (): void {
    $f = buildTestFixture();
    $recommender = $f['recommender'];

    $studentA = new UserIdentity(1, 'sv01', new Role(Role::STUDENT), 'Nguyễn Văn Học');
    $response = $recommender->execute($studentA, 1);

    foreach ($response['recommendations'] as $rec) {
        ai03Assert(is_array($rec['explanations']), "Explanations must be structured array");
        ai03Assert(count($rec['explanations']) >= 3, "Each recommendation must have at least 3 explanation signals");
    }
});

// ─────────────────────────────────────────────────────────────
// SUITE 5: RESILIENCE & FAILURE INDEPENDENCE
// ─────────────────────────────────────────────────────────────

ai03Test("REC-FAIL-01: Complete external AI and vector outages preserve recommendation via lexical BM25", function (): void {
    // Both semantic provider and vector search are null
    $candidateSource = new MockAuthorizedTopicCandidateSource([
        new TopicIntelligenceView(201, 'Hệ thống quản lý dữ liệu lớn', 'Xây dựng pipeline Hadoop và Spark.', 'thesis')
    ]);
    $constraintSource = new MockStudentConstraintSource();
    $constraintSource->setProfile(new StudentAcademicProfileView(
        10, 'Trần Bền Vững', 'CNTT', ['Spark', 'Hadoop'], 'Big Data', 3.6, true
    ));
    $constraintSource->setSlots(201, 3, 0);

    $bm25 = new Bm25TopicSearchIndex();
    $tfidf = new TfIdfTopicSearchIndex();
    // Semantic provider set to null (simulating complete outage)
    $retrievalUseCase = new RetrieveRelevantTopics($candidateSource, $bm25, $tfidf, null);
    $recommender = new RecommendTopicsForStudent($retrievalUseCase, $constraintSource);

    $student = new UserIdentity(10, 'sv10', new Role(Role::STUDENT), 'Trần Bền Vững');
    $response = $recommender->execute($student, 10, 'Spark Hadoop');

    ai03Assert(!empty($response['recommendations']), "Recommendation must succeed during external AI outage");
    ai03Assert($response['provenance']['retrieval_mode'] === RetrievalMode::LEXICAL_BM25, "Must use LEXICAL_BM25");
    ai03Assert($response['recommendations'][0]['topic_id'] === 201, "Top topic must be 201");
});

// ─────────────────────────────────────────────────────────────
// SUITE 6: AI03H ADVERSARIAL REMEDIATION REGRESSIONS
// ─────────────────────────────────────────────────────────────

class ScopedRetrievalStub extends RetrieveRelevantTopics
{
    /** @var \Closure(UserIdentity, string, array, int, string): array */
    private \Closure $handler;

    public function __construct(\Closure $handler)
    {
        $this->handler = $handler;
    }

    public function execute(
        UserIdentity $actor,
        string $queryText,
        array $filters = [],
        int $limit = 10,
        string $preferredMode = RetrievalMode::LEXICAL_BM25
    ): array {
        return ($this->handler)($actor, $queryText, $filters, $limit, $preferredMode);
    }
}

class MalformedSlotConstraintSource extends MockStudentConstraintSource
{
    public function getTopicSlotAvailability(int $topicId): array
    {
        return [];
    }
}

/** @return array<string, mixed> */
function ai03ScopedItem(int $topicId, string $scopeId, string $mode, float $score = 0.8): array
{
    return [
        'topic_id' => $topicId,
        'title' => "Scoped topic {$topicId}",
        'description' => 'PHP Laravel semantic systems',
        'type' => 'thesis',
        'lecturer_id' => 10,
        'rank' => 1,
        'score' => $score,
        'retrieval_mode' => $mode,
        'explanation' => 'test fixture',
        'matched_terms' => [],
        'matched_fields' => [],
        'provider_provenance' => [
            'model' => $mode === RetrievalMode::SEMANTIC_REAL ? 'multilingual-e5-small' : 'bm25-k1.2-b0.75',
            'authorization_scope_id' => $scopeId,
            'authorization_binding' => 'IN_PROCESS_DETERMINISTIC',
        ],
    ];
}

ai03Test("AI03H-A1: injected candidate outside AI02 authorization scope is dropped", function (): void {
    $constraints = new MockStudentConstraintSource();
    $constraints->setProfile(new StudentAcademicProfileView(
        1, 'Student A', 'CNTT', ['PHP'], 'Backend', 3.2, true
    ));
    $constraints->setSlots(101, 2, 0);
    $actor = new UserIdentity(1, 'sv01', new Role(Role::STUDENT), 'Student A');

    $retrieval = new ScopedRetrievalStub(static function (UserIdentity $requestActor, string $query, array $filters): array {
        $authorizedIds = [101];
        $scopeId = RetrieveRelevantTopics::deriveAuthorizationScopeId($requestActor, $filters, $authorizedIds);
        return [
            'items' => [
                ai03ScopedItem(999, $scopeId, RetrievalMode::LEXICAL_BM25, 1.0),
                ai03ScopedItem(101, $scopeId, RetrievalMode::LEXICAL_BM25, 0.5),
            ],
            'provenance' => ['mode' => RetrievalMode::LEXICAL_BM25, 'degraded' => false],
            'authorization_scope' => [
                'scope_id' => $scopeId,
                'version' => RetrieveRelevantTopics::AUTHORIZATION_SCOPE_VERSION,
                'candidate_ids' => $authorizedIds,
                'candidate_count' => 1,
                'binding' => 'IN_PROCESS_DETERMINISTIC',
                'trust_boundary' => 'NOT_CRYPTOGRAPHIC_AUTHENTICATION',
            ],
        ];
    });

    $response = (new RecommendTopicsForStudent($retrieval, $constraints))->execute($actor, 1, 'PHP');
    $ids = array_column($response['recommendations'], 'topic_id');
    ai03Assert($ids === [101], 'Only authorized topic 101 may reach recommendation ranking');
    ai03Assert($response['provenance']['authorization_rejected_count'] === 1, 'Injected candidate rejection must be auditable');
});

ai03Test("AI03H-A9: runtime provenance exposes exact audited scoring configuration", function (): void {
    $response = buildTestFixture()['recommender']->execute(
        new UserIdentity(1, 'sv01', new Role(Role::STUDENT), 'Student A'),
        1,
        'Laravel'
    );
    $provenance = $response['provenance'];
    ai03Assert($provenance['scoring_classification'] === 'DESIGN_HEURISTIC', 'Scoring classification must be DESIGN_HEURISTIC');
    ai03Assert($provenance['scoring_formula_version'] === 'AI03-DESIGN-HEURISTIC-V1', 'Formula version must be stable and explicit');
    ai03Assert($provenance['scoring_weights'] === [
        'retrieval' => 0.50,
        'self_declared_skill' => 0.35,
        'self_declared_expertise' => 0.15,
    ], 'Runtime weights must exactly match the implemented formula');
    ai03Assert(preg_match('/^[a-f0-9]{64}$/', $provenance['scoring_config_digest']) === 1, 'Scoring config digest must be deterministic SHA-256');
    ai03Assert($provenance['authority'] === 'NONE', 'Recommendation authority must remain NONE');
});

ai03Test("AI03H-X1: explanation labels actually executed semantic retrieval truthfully", function (): void {
    $constraints = new MockStudentConstraintSource();
    $constraints->setProfile(new StudentAcademicProfileView(
        1, 'Student A', 'CNTT', ['PHP'], 'Backend', 3.2, true
    ));
    $constraints->setSlots(101, 2, 0);
    $actor = new UserIdentity(1, 'sv01', new Role(Role::STUDENT), 'Student A');
    $retrieval = new ScopedRetrievalStub(static function (UserIdentity $requestActor, string $query, array $filters): array {
        $ids = [101];
        $scopeId = RetrieveRelevantTopics::deriveAuthorizationScopeId($requestActor, $filters, $ids);
        return [
            'items' => [ai03ScopedItem(101, $scopeId, RetrievalMode::SEMANTIC_REAL)],
            'provenance' => ['mode' => RetrievalMode::SEMANTIC_REAL, 'degraded' => false],
            'authorization_scope' => [
                'scope_id' => $scopeId,
                'version' => RetrieveRelevantTopics::AUTHORIZATION_SCOPE_VERSION,
                'candidate_ids' => $ids,
            ],
        ];
    });

    $response = (new RecommendTopicsForStudent($retrieval, $constraints))->execute(
        $actor, 1, 'semantic', [], 5, RetrievalMode::SEMANTIC_REAL
    );
    $explanation = implode(' ', $response['recommendations'][0]['explanations']);
    ai03Assert(str_contains($explanation, 'Điểm truy vấn ngữ nghĩa'), 'Semantic execution must be labeled semantic');
    ai03Assert(!str_contains($explanation, 'Điểm truy vấn từ vựng:'), 'Semantic execution must not be labeled lexical');
});

ai03Test("AI03H-X2: malformed slot payload fails closed without warnings", function (): void {
    $constraints = new MalformedSlotConstraintSource();
    $constraints->setProfile(new StudentAcademicProfileView(
        1, 'Student A', 'CNTT', ['PHP'], 'Backend', 3.2, true
    ));
    $source = new MockAuthorizedTopicCandidateSource([
        new TopicIntelligenceView(101, 'PHP systems', 'Laravel backend', 'thesis')
    ]);
    $retrieval = new RetrieveRelevantTopics($source, new Bm25TopicSearchIndex(), new TfIdfTopicSearchIndex());
    $recommender = new RecommendTopicsForStudent($retrieval, $constraints);
    $actor = new UserIdentity(1, 'sv01', new Role(Role::STUDENT), 'Student A');

    set_error_handler(static function (int $severity, string $message): never {
        throw new \ErrorException($message, 0, $severity);
    });
    try {
        $response = $recommender->execute($actor, 1, 'PHP');
    } finally {
        restore_error_handler();
    }

    ai03Assert(count($response['recommendations']) === 1, 'Malformed slot data must produce an explicit evaluated record');
    $recommendation = $response['recommendations'][0];
    ai03Assert($recommendation['status'] === RecommendationStatus::INSUFFICIENT_DATA, 'Malformed slot data must be INSUFFICIENT_DATA');
    ai03Assert($recommendation['is_actionable'] === false, 'Malformed slot data must fail closed as non-actionable');
    ai03Assert($recommendation['constraints']['slot_data_status'] === RecommendationStatus::INSUFFICIENT_DATA, 'Constraint provenance must expose insufficient slot data');
});

ai03Test("AI03H-X3: empty management result remains actor-scoped and data-minimized", function (): void {
    $constraints = new MockStudentConstraintSource();
    $constraints->setProfile(new StudentAcademicProfileView(
        1, 'Student A', 'CNTT', ['private-skill'], 'private-expertise', 3.2, true
    ));
    $retrieval = new RetrieveRelevantTopics(
        new MockAuthorizedTopicCandidateSource([]),
        new Bm25TopicSearchIndex(),
        new TfIdfTopicSearchIndex()
    );
    $dean = new UserIdentity(20, 'dean', new Role(Role::DEAN), 'Dean');
    $response = (new RecommendTopicsForStudent($retrieval, $constraints))->execute($dean, 1, 'PHP');

    ai03Assert($response['recommendations'] === [], 'Empty authorized scope must remain empty');
    ai03Assert(!array_key_exists('self_declared_skills', $response['student']), 'Management empty path must not expose raw self-declared skills');
    ai03Assert(!array_key_exists('expertise', $response['student']), 'Management empty path must not expose raw expertise');
});

echo "\n============================================================\n";
echo "AI03 RECOMMENDATION RESULTS: {$passed} PASSED, {$failed} FAILED\n";
echo "============================================================\n";

if ($failed > 0) {
    exit(1);
}
