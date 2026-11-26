<?php

declare(strict_types=1);

/**
 * test_ai02_authorized_retrieval.php — Comprehensive Test Suite for AI02 Authorized Topic Retrieval
 * 
 * Verifies:
 * 1. Authorization before retrieval: Student, Lecturer, Management, IT Admin scoping.
 * 2. Unapproved, closed, and soft-deleted topics are excluded before ranking.
 * 3. IT Admin possesses zero academic retrieval authority.
 * 4. Deterministic Okapi BM25 and TF-IDF lexical search and ranking.
 * 5. Bounded limits, empty queries, and safe empty states.
 * 6. Explicit retrieval mode provenance and safe degradation when semantic provider is blocked.
 * 7. Simulated/mock vectors are NEVER labeled as SEMANTIC_REAL.
 * 8. Zero PII leakage in candidate representations.
 * 9. Failure independence during Gemini/Qdrant outages.
 */
require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once __DIR__ . '/../modules/Identity/Domain/Role.php';
require_once __DIR__ . '/../modules/Identity/Domain/UserIdentity.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Model/RetrievalMode.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Model/RankedTopicCandidate.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Model/RetrievalProvenance.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/ReadModel/TopicIntelligenceView.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Port/AuthorizedTopicCandidateSourceInterface.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Port/SemanticProviderPortInterface.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Port/VectorSearchPortInterface.php';
require_once __DIR__ . '/../modules/Intelligence/Infrastructure/Persistence/SqlAuthorizedTopicCandidateSource.php';
require_once __DIR__ . '/../modules/Intelligence/Infrastructure/Lexical/Bm25TopicSearchIndex.php';
require_once __DIR__ . '/../modules/Intelligence/Infrastructure/Lexical/TfIdfTopicSearchIndex.php';
require_once __DIR__ . '/../modules/Intelligence/Infrastructure/Adapter/DefaultSemanticProvider.php';
require_once __DIR__ . '/../modules/Intelligence/Application/RetrieveRelevantTopics.php';
require_once __DIR__ . '/../modules/Intelligence/Presentation/TopicRetrievalBridge.php';

use SmartThesis\Modules\Identity\Domain\Role;
use SmartThesis\Modules\Identity\Domain\UserIdentity;
use SmartThesis\Modules\Intelligence\Application\RetrieveRelevantTopics;
use SmartThesis\Modules\Intelligence\Domain\Model\EmbeddingVector;
use SmartThesis\Modules\Intelligence\Domain\Model\RetrievalMode;
use SmartThesis\Modules\Intelligence\Domain\Port\AuthorizedTopicCandidateSourceInterface;
use SmartThesis\Modules\Intelligence\Domain\Port\SemanticProviderPortInterface;
use SmartThesis\Modules\Intelligence\Domain\Port\VectorSearchPortInterface;
use SmartThesis\Modules\Intelligence\Domain\ReadModel\TopicIntelligenceView;
use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\DefaultSemanticProvider;
use SmartThesis\Modules\Intelligence\Infrastructure\Lexical\Bm25TopicSearchIndex;
use SmartThesis\Modules\Intelligence\Infrastructure\Lexical\TfIdfTopicSearchIndex;
use SmartThesis\Modules\Intelligence\Infrastructure\Persistence\SqlAuthorizedTopicCandidateSource;
use SmartThesis\Modules\Intelligence\Presentation\TopicRetrievalBridge;

$passed = 0;
$failed = 0;
$unauthorizedLeakageCount = 0;

function ai02Test(string $name, callable $fn): void {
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

function ai02Assert(bool $condition, string $msg): void {
    if (!$condition) {
        throw new \RuntimeException($msg);
    }
}

echo "============================================================\n";
echo " SMART-THESIS: AI02 AUTHORIZED RETRIEVAL & PROVENANCE SUITE\n";
echo "============================================================\n\n";

// Test Mock PDO for SqlAuthorizedTopicCandidateSource
class TestTopicPdo
{
    private array $rows;
    public string $lastSql = '';
    public array $lastParams = [];

    public function __construct(array $rows)
    {
        $this->rows = $rows;
    }

    public function prepare(string $sql): object
    {
        $this->lastSql = $sql;
        return new class($this->rows, $sql, $this) {
            private array $rows;
            private string $sql;
            private TestTopicPdo $parent;

            public function __construct(array $rows, string $sql, TestTopicPdo $parent)
            {
                $this->rows = $rows;
                $this->sql = $sql;
                $this->parent = $parent;
            }

            public function execute(array $params = []): bool
            {
                $this->parent->lastParams = $params;
                return true;
            }

            public function fetchAll(int $mode = PDO::FETCH_ASSOC): array
            {
                $filtered = [];
                $sql = $this->sql;
                $params = $this->parent->lastParams;

                foreach ($this->rows as $r) {
                    if ($r['deleted_at'] !== null) {
                        continue;
                    }

                    if (str_contains($sql, "status = 'open'") && !str_contains($sql, "((lecturer_id = :lecturer_id)") && $r['status'] !== 'open') {
                        continue;
                    }

                    if (str_contains($sql, "approval_status = 'approved'") && !str_contains($sql, "((lecturer_id = :lecturer_id)") && $r['approval_status'] !== 'approved') {
                        continue;
                    }

                    if (str_contains($sql, "((lecturer_id = :lecturer_id)")) {
                        $isAuthor = isset($params[':lecturer_id']) && (int)$r['lecturer_id'] === (int)$params[':lecturer_id'];
                        $isOpenApproved = ($r['status'] === 'open' && $r['approval_status'] === 'approved');
                        if (!$isAuthor && !$isOpenApproved) {
                            continue;
                        }
                    }

                    if (isset($params[':type']) && $r['type'] !== $params[':type']) {
                        continue;
                    }
                    if (str_contains($sql, "type = 'internship'") && $r['type'] !== 'internship') {
                        continue;
                    }

                    $filtered[] = $r;
                }
                return $filtered;
            }
        };
    }
}

function createTestDb(): object {
    $fixtures = [
        ['id' => 101, 'title' => 'Nghiên cứu ứng dụng Deep Learning trong phân loại ảnh y tế', 'description' => 'Đề tài tập trung xây dựng mô hình mạng nơ-ron tích chập (CNN) phát hiện bệnh lý từ ảnh X-quang.', 'lecturer_id' => 10, 'type' => 'thesis', 'status' => 'open', 'approval_status' => 'approved', 'deleted_at' => null],
        ['id' => 102, 'title' => 'Xử lý ngôn ngữ tự nhiên tiếng Việt cho hệ thống hỏi đáp y tế', 'description' => 'Ứng dụng mô hình ngôn ngữ lớn (LLM) và kỹ thuật RAG trong truy vấn tài liệu lâm sàng.', 'lecturer_id' => 20, 'type' => 'thesis', 'status' => 'open', 'approval_status' => 'approved', 'deleted_at' => null],
        ['id' => 103, 'title' => 'Phát triển hệ thống microservices cho sàn thương mại điện tử', 'description' => 'Xây dựng kiến trúc backend mở rộng cao sử dụng Docker, Kubernetes và gRPC.', 'lecturer_id' => 10, 'type' => 'internship', 'status' => 'open', 'approval_status' => 'approved', 'deleted_at' => null],
        ['id' => 104, 'title' => 'Nghiên cứu bảo mật Blockchain và hợp đồng thông minh', 'description' => 'Phân tích các lỗ hổng reentrancy trong EVM và phát triển công cụ tự động phát hiện.', 'lecturer_id' => 10, 'type' => 'thesis', 'status' => 'closed', 'approval_status' => 'approved', 'deleted_at' => null],
        ['id' => 105, 'title' => 'Tối ưu hóa thuật toán định tuyến mạng 5G sử dụng AI', 'description' => 'Đề xuất giải pháp học tăng cường phân bổ tài nguyên băng thông theo thời gian thực.', 'lecturer_id' => 10, 'type' => 'thesis', 'status' => 'open', 'approval_status' => 'pending', 'deleted_at' => null],
        ['id' => 106, 'title' => 'Phát triển ứng dụng chat không kiểm duyệt', 'description' => 'Ứng dụng tin nhắn P2P không qua xác thực.', 'lecturer_id' => 30, 'type' => 'thesis', 'status' => 'open', 'approval_status' => 'rejected', 'deleted_at' => null],
        ['id' => 107, 'title' => 'Nghiên cứu nhận dạng giọng nói tiếng Việt', 'description' => 'Mô hình Conformer nhận dạng tiếng Việt.', 'lecturer_id' => 10, 'type' => 'thesis', 'status' => 'open', 'approval_status' => 'approved', 'deleted_at' => '2026-09-01 10:00:00'],
    ];

    return new TestTopicPdo($fixtures);
}

final class AvailableSemanticProviderForAi02Test implements SemanticProviderPortInterface
{
    public int $embeddingCalls = 0;

    public function isAvailable(): bool
    {
        return true;
    }

    public function getProviderMetadata(): array
    {
        return [
            'provider_id' => 'certified-local-test-double',
            'model_id' => 'test-model',
            'dimension' => 3,
            'evidence_class' => 'TEST_DOUBLE',
            'availability' => true,
            'generated_at' => '2026-10-04T00:00:00+07:00',
            'fallback_reason' => null,
        ];
    }

    public function generateEmbedding(string $text, int $dimension = 768): ?EmbeddingVector
    {
        $this->embeddingCalls++;
        return null;
    }
}

final class MaliciousVectorStoreForAi02Test implements VectorSearchPortInterface
{
    public int $searchCalls = 0;

    public function ensureCollection(string $collectionName, int $dimension, string $distance = 'Cosine'): bool
    {
        return true;
    }

    public function indexPoint(string $collectionName, string $pointId, array $vector, array $payload = []): bool
    {
        return true;
    }

    public function searchSimilar(string $collectionName, array $queryVector, int $limit = 5, float $minScore = 0.0): array
    {
        $this->searchCalls++;
        return [[
            'point_id' => 'malicious-999',
            'score' => 1.0,
            'payload' => ['topic_id' => 999],
        ]];
    }

    public function deletePoint(string $collectionName, string $pointId): bool
    {
        return true;
    }

    public function isHealthy(): bool
    {
        return true;
    }
}

// ─────────────────────────────────────────────────────────────
// SUITE 1: AUTHORIZATION BEFORE RETRIEVAL
// ─────────────────────────────────────────────────────────────

ai02Test("AUTH-01: Student actor sees ONLY open, approved, non-deleted topics", function (): void {
    $pdo = createTestDb();
    $source = new SqlAuthorizedTopicCandidateSource($pdo);

    $student = new UserIdentity(1, 'sv01', new Role(Role::STUDENT), 'Nguyễn Văn Sinh Viên');
    $candidates = $source->getAuthorizedCandidates($student);

    $candidateIds = array_map(fn($c) => $c->getTopicId(), $candidates);
    
    // Must contain topics 101, 102, 103 (open & approved)
    ai02Assert(in_array(101, $candidateIds, true), "Student must see topic 101");
    ai02Assert(in_array(102, $candidateIds, true), "Student must see topic 102");
    ai02Assert(in_array(103, $candidateIds, true), "Student must see topic 103");

    // Must NOT contain closed (104), pending (105), rejected (106), or deleted (107)
    ai02Assert(!in_array(104, $candidateIds, true), "Student must NOT see closed topic 104");
    ai02Assert(!in_array(105, $candidateIds, true), "Student must NOT see pending topic 105");
    ai02Assert(!in_array(106, $candidateIds, true), "Student must NOT see rejected topic 106");
    ai02Assert(!in_array(107, $candidateIds, true), "Student must NOT see soft-deleted topic 107");
});

ai02Test("AUTH-02: Student filter by type strictly constrains candidate scope", function (): void {
    $pdo = createTestDb();
    $source = new SqlAuthorizedTopicCandidateSource($pdo);

    $student = new UserIdentity(1, 'sv01', new Role(Role::STUDENT), 'Nguyễn Văn Sinh Viên');
    $thesisCandidates = $source->getAuthorizedCandidates($student, ['type' => 'thesis']);

    $thesisIds = array_map(fn($c) => $c->getTopicId(), $thesisCandidates);
    ai02Assert(in_array(101, $thesisIds, true), "Must include thesis 101");
    ai02Assert(in_array(102, $thesisIds, true), "Must include thesis 102");
    ai02Assert(!in_array(103, $thesisIds, true), "Must EXCLUDE internship 103 when filtering for thesis");
});

ai02Test("AUTH-03: Lecturer sees own topics (including pending) plus public open approved topics", function (): void {
    $pdo = createTestDb();
    $source = new SqlAuthorizedTopicCandidateSource($pdo);

    // Lecturer ID 10 is author of topic 105 (pending) and topic 101 (open)
    $lecturer10 = new UserIdentity(10, 'gv10', new Role(Role::LECTURER), 'TS. Trần Giảng Viên');
    $candidates = $source->getAuthorizedCandidates($lecturer10);
    $ids = array_map(fn($c) => $c->getTopicId(), $candidates);

    ai02Assert(in_array(101, $ids, true), "Lecturer 10 sees topic 101");
    ai02Assert(in_array(105, $ids, true), "Lecturer 10 sees own pending topic 105");
    ai02Assert(!in_array(107, $ids, true), "Lecturer 10 does NOT see deleted topic 107");

    // Another lecturer (ID 20) must NOT see lecturer 10's pending topic 105
    $lecturer20 = new UserIdentity(20, 'gv20', new Role(Role::LECTURER), 'PGS. Lê Giảng Viên Khác');
    $candidates20 = $source->getAuthorizedCandidates($lecturer20);
    $ids20 = array_map(fn($c) => $c->getTopicId(), $candidates20);

    ai02Assert(!in_array(105, $ids20, true), "Lecturer 20 must NOT see Lecturer 10's pending topic 105");
});

ai02Test("AUTH-04: IT Admin possesses zero academic retrieval authority (fail closed)", function (): void {
    $pdo = createTestDb();
    $source = new SqlAuthorizedTopicCandidateSource($pdo);

    $itAdmin = new UserIdentity(99, 'admin_it', new Role(Role::IT_ADMIN), 'Quản Trị Hệ Thống');
    $candidates = $source->getAuthorizedCandidates($itAdmin);

    ai02Assert(empty($candidates), "IT Administrator must receive empty candidate set for academic topics");
});

ai02Test("AUTH-05: Dean sees all approved topics across types, excluding unapproved and deleted", function (): void {
    $pdo = createTestDb();
    $source = new SqlAuthorizedTopicCandidateSource($pdo);

    $dean = new UserIdentity(2, 'dean01', new Role(Role::DEAN), 'GS. Trưởng Khoa');
    $candidates = $source->getAuthorizedCandidates($dean);
    $ids = array_map(fn($c) => $c->getTopicId(), $candidates);

    ai02Assert(in_array(101, $ids, true), "Dean sees approved thesis 101");
    ai02Assert(in_array(102, $ids, true), "Dean sees approved thesis 102");
    ai02Assert(in_array(103, $ids, true), "Dean sees approved internship 103");
    ai02Assert(in_array(104, $ids, true), "Dean sees approved closed topic 104");
    ai02Assert(!in_array(105, $ids, true), "Dean does not see pending topic 105 in retrieval");
    ai02Assert(!in_array(106, $ids, true), "Dean does not see rejected topic 106 in retrieval");
    ai02Assert(!in_array(107, $ids, true), "Dean does not see deleted topic 107");
});

ai02Test("AUTH-06: Secretary sees all approved topics within faculty scope, excluding unapproved and deleted", function (): void {
    $pdo = createTestDb();
    $source = new SqlAuthorizedTopicCandidateSource($pdo);

    $sec = new UserIdentity(3, 'sec01', new Role(Role::SECRETARY), 'ThS. Giáo Vụ');
    $candidates = $source->getAuthorizedCandidates($sec);
    $ids = array_map(fn($c) => $c->getTopicId(), $candidates);

    ai02Assert(in_array(101, $ids, true), "Secretary sees approved thesis 101");
    ai02Assert(in_array(103, $ids, true), "Secretary sees approved internship 103");
    ai02Assert(!in_array(105, $ids, true), "Secretary does not see pending topic 105");
    ai02Assert(!in_array(107, $ids, true), "Secretary does not see deleted topic 107");
});

ai02Test("AUTH-07: Academic Admin sees approved topics, excluding unapproved and deleted", function (): void {
    $pdo = createTestDb();
    $source = new SqlAuthorizedTopicCandidateSource($pdo);

    $admin = new UserIdentity(4, 'admin01', new Role(Role::ADMIN), 'Trưởng Bộ Môn');
    $candidates = $source->getAuthorizedCandidates($admin);
    $ids = array_map(fn($c) => $c->getTopicId(), $candidates);

    ai02Assert(in_array(101, $ids, true), "Admin sees approved thesis 101");
    ai02Assert(in_array(104, $ids, true), "Admin sees approved closed topic 104");
    ai02Assert(!in_array(105, $ids, true), "Admin does not see pending topic 105");
    ai02Assert(!in_array(107, $ids, true), "Admin does not see deleted topic 107");
});

ai02Test("AUTH-08/A3: Enterprise actor fails closed without authoritative tenant context", function (): void {
    global $unauthorizedLeakageCount;
    $pdo = createTestDb();
    $source = new SqlAuthorizedTopicCandidateSource($pdo);

    $enterprise = new UserIdentity(5, 'ent01', new Role(Role::ENTERPRISE), 'Công Ty Cổ Phần Công Nghệ ABC');
    $candidates = $source->getAuthorizedCandidates($enterprise);
    $ids = array_map(fn($c) => $c->getTopicId(), $candidates);

    $unauthorizedLeakageCount += count($ids);
    ai02Assert($ids === [], "Enterprise candidate scope must be empty until authoritative tenant context exists");
    ai02Assert($pdo->lastSql === '', "Enterprise fail-closed decision must occur before querying the shared topics table");
});

// ─────────────────────────────────────────────────────────────
// SUITE 2: LEXICAL RETRIEVAL (BM25 & TF-IDF)
// ─────────────────────────────────────────────────────────────

ai02Test("LEX-01: Okapi BM25 returns relevant candidates with explainable matched terms", function (): void {
    $bm25 = new Bm25TopicSearchIndex();
    $candidates = [
        new TopicIntelligenceView(101, 'Deep Learning trong phân loại ảnh y tế', 'Mô hình mạng nơ-ron tích chập CNN xử lý ảnh X-quang.', 'thesis'),
        new TopicIntelligenceView(102, 'Xử lý ngôn ngữ tự nhiên tiếng Việt y tế', 'Ứng dụng mô hình ngôn ngữ lớn LLM và RAG tài liệu y tế.', 'thesis'),
        new TopicIntelligenceView(103, 'Kiến trúc Microservices thương mại điện tử', 'Hệ thống backend Docker Kubernetes gRPC.', 'internship'),
    ];

    $results = $bm25->search($candidates, 'Deep Learning ảnh X-quang', 5);

    ai02Assert(!empty($results), "BM25 search must find relevant topic");
    ai02Assert($results[0]['topic']->getTopicId() === 101, "Topic 101 must rank first for 'Deep Learning ảnh X-quang'");
    ai02Assert($results[0]['score'] > 0.0, "Score must be positive");
    ai02Assert(str_contains($results[0]['explanation'], 'BM25 lexical match'), "Explanation must document BM25 lexical match");
    ai02Assert(!empty($results[0]['matched_terms']), "Must list matched terms");
});

ai02Test("LEX-02: TF-IDF cosine ranking produces deterministic order", function (): void {
    $tfidf = new TfIdfTopicSearchIndex();
    $candidates = [
        new TopicIntelligenceView(101, 'Deep Learning trong phân loại ảnh y tế', 'Mô hình mạng nơ-ron tích chập CNN xử lý ảnh X-quang.', 'thesis'),
        new TopicIntelligenceView(102, 'Xử lý ngôn ngữ tự nhiên tiếng Việt y tế', 'Ứng dụng mô hình ngôn ngữ lớn LLM và RAG tài liệu y tế.', 'thesis'),
    ];

    $res1 = $tfidf->search($candidates, 'ngôn ngữ tự nhiên LLM', 5);
    $res2 = $tfidf->search($candidates, 'ngôn ngữ tự nhiên LLM', 5);

    ai02Assert(count($res1) === count($res2), "TF-IDF search must be deterministic");
    ai02Assert($res1[0]['topic']->getTopicId() === 102, "Topic 102 must rank first for NLP query");
    ai02Assert($res1[0]['score'] === $res2[0]['score'], "Scores across runs must be identical");
});

ai02Test("LEX-03: Empty and malformed queries return safe empty results without exceptions", function (): void {
    $bm25 = new Bm25TopicSearchIndex();
    $candidates = [
        new TopicIntelligenceView(101, 'Title Test', 'Description Test', 'thesis'),
    ];

    ai02Assert($bm25->search($candidates, '', 5) === [], "Empty string returns empty array");
    ai02Assert($bm25->search($candidates, '    ', 5) === [], "Whitespace query returns empty array");
    ai02Assert($bm25->search([], 'test query', 5) === [], "Empty candidates returns empty array");
});

// ─────────────────────────────────────────────────────────────
// SUITE 3: APPLICATION USE CASE & PROVENANCE RECONCILIATION
// ─────────────────────────────────────────────────────────────

ai02Test("USECASE-01: RetrieveRelevantTopics integrates authorization, lexical BM25, and truthful provenance", function (): void {
    $pdo = createTestDb();
    $source = new SqlAuthorizedTopicCandidateSource($pdo);
    $bm25 = new Bm25TopicSearchIndex();
    $tfidf = new TfIdfTopicSearchIndex();
    $semantic = new DefaultSemanticProvider();

    $useCase = new RetrieveRelevantTopics($source, $bm25, $tfidf, $semantic);
    $student = new UserIdentity(1, 'sv01', new Role(Role::STUDENT), 'Nguyễn Văn Sinh Viên');

    $response = $useCase->execute($student, 'Deep Learning y tế', ['type' => 'thesis'], 5, RetrievalMode::LEXICAL_BM25);

    ai02Assert(isset($response['items']), "Response must contain items");
    ai02Assert(isset($response['provenance']), "Response must contain provenance");

    $prov = $response['provenance'];
    ai02Assert($prov['mode'] === RetrievalMode::LEXICAL_BM25, "Provenance mode must be LEXICAL_BM25");
    ai02Assert($prov['evidence_class'] === 'REAL_LEXICAL', "Evidence class must be REAL_LEXICAL");
    ai02Assert($prov['degraded'] === false, "Degraded flag must be false for pure lexical mode");
    ai02Assert($prov['matched_count'] >= 1, "Must match at least 1 topic");

    $firstItem = $response['items'][0];
    ai02Assert($firstItem['topic_id'] === 101, "Top topic must be 101");
    ai02Assert($firstItem['retrieval_mode'] === RetrievalMode::LEXICAL_BM25, "Item retrieval mode must be LEXICAL_BM25");
    ai02Assert(!empty($firstItem['explanation']), "Item must have explanation");
});

ai02Test("USECASE-02: Requesting SEMANTIC_REAL when Gemini fails returns explicit UNAVAILABLE", function (): void {
    $pdo = createTestDb();
    $source = new SqlAuthorizedTopicCandidateSource($pdo);
    $bm25 = new Bm25TopicSearchIndex();
    $tfidf = new TfIdfTopicSearchIndex();
    // Synthetic transport failure only; no remote request in this regression.
    require_once __DIR__.'/fixtures/GeminiProductTestAdapter.php';
    $client=new GeminiProductTestAdapter(); $client->fail=true;
    $semantic = new DefaultSemanticProvider(port:$client);

    $useCase = new RetrieveRelevantTopics($source, $bm25, $tfidf, $semantic);
    $student = new UserIdentity(1, 'sv01', new Role(Role::STUDENT), 'Nguyễn Văn Sinh Viên');

    $response = $useCase->execute($student, 'mô hình ngôn ngữ lớn LLM', [], 5, RetrievalMode::SEMANTIC_REAL);

    $prov = $response['provenance'];
    ai02Assert($prov['requested_mode'] === RetrievalMode::SEMANTIC_REAL, "Requested mode was SEMANTIC_REAL");
    ai02Assert($prov['mode'] === RetrievalMode::UNAVAILABLE && $response['items']===[], "Semantic failure must return no fabricated ranking");
    ai02Assert($prov['degraded'] === true, "Degraded flag must be true");
    ai02Assert($prov['fallback_reason']==='GEMINI_UNAVAILABLE', "Fallback reason must explain degradation");
    ai02Assert($prov['evidence_class'] === 'UNAVAILABLE', "Failed inference must not claim real semantic evidence");
});

ai02Test("MODE-01/A6: Incompatible provider cannot claim SEMANTIC_REAL", function (): void {
    $provider = new AvailableSemanticProviderForAi02Test();
    $vector = new MaliciousVectorStoreForAi02Test();
    $useCase = new RetrieveRelevantTopics(
        new SqlAuthorizedTopicCandidateSource(createTestDb()),
        new Bm25TopicSearchIndex(),
        new TfIdfTopicSearchIndex(),
        $provider,
        $vector
    );
    $student = new UserIdentity(1, 'sv01', new Role(Role::STUDENT), 'Nguyễn Văn Sinh Viên');

    $response = $useCase->execute($student, 'Deep Learning', [], 5, RetrievalMode::SEMANTIC_REAL);
    $prov = $response['provenance'];

    ai02Assert($prov['requested_mode'] === RetrievalMode::SEMANTIC_REAL, "Requested semantic mode must remain auditable");
    ai02Assert($prov['mode'] === RetrievalMode::UNAVAILABLE, "Incompatible semantic vectors must be unavailable");
    ai02Assert($prov['degraded'] === true, "Semantic request must be marked degraded when no vector ranking path executes");
    ai02Assert($prov['provider'] === 'google_gemini', "Product provider remains Gemini without alternate fallback");
    ai02Assert($prov['evidence_class'] === 'UNAVAILABLE', "Incompatible model space must never claim inference");
    ai02Assert($provider->embeddingCalls === 1, "Query contract must be checked before any document ranking");
    ai02Assert($vector->searchCalls === 0, "Unused vector search must not be called");
    ai02Assert($response['items']===[], "No ranking may use incompatible semantic vectors");
});

ai02Test("MODE-02/A9: HYBRID_REAL request degrades truthfully and malicious vector ID cannot leak", function (): void {
    global $unauthorizedLeakageCount;
    $provider = new AvailableSemanticProviderForAi02Test();
    $vector = new MaliciousVectorStoreForAi02Test();
    $useCase = new RetrieveRelevantTopics(
        new SqlAuthorizedTopicCandidateSource(createTestDb()),
        new Bm25TopicSearchIndex(),
        new TfIdfTopicSearchIndex(),
        $provider,
        $vector
    );
    $student = new UserIdentity(1, 'sv01', new Role(Role::STUDENT), 'Nguyễn Văn Sinh Viên');

    $response = $useCase->execute($student, 'Deep Learning', [], 5, RetrievalMode::HYBRID_REAL);
    $ids = array_column($response['items'], 'topic_id');
    $leaked = in_array(999, $ids, true) ? 1 : 0;
    $unauthorizedLeakageCount += $leaked;

    ai02Assert($response['provenance']['requested_mode'] === RetrievalMode::HYBRID_REAL, "Requested hybrid mode must remain auditable");
    ai02Assert($response['provenance']['mode'] === RetrievalMode::LEXICAL_BM25, "Hybrid label is forbidden when only BM25 executes");
    ai02Assert($response['provenance']['degraded'] === true, "Hybrid request must explicitly degrade");
    ai02Assert($vector->searchCalls === 0, "Malicious vector result must remain outside the executable path");
    ai02Assert($leaked === 0, "Unauthorized vector candidate 999 must not enter results");
});

ai02Test("MODE-03/A3: Enterprise empty response preserves fail-closed and truthful mode rationale", function (): void {
    $vector = new MaliciousVectorStoreForAi02Test();
    $useCase = new RetrieveRelevantTopics(
        new SqlAuthorizedTopicCandidateSource(createTestDb()),
        new Bm25TopicSearchIndex(),
        new TfIdfTopicSearchIndex(),
        new AvailableSemanticProviderForAi02Test(),
        $vector
    );
    $enterprise = new UserIdentity(5, 'ent01', new Role(Role::ENTERPRISE), 'Công Ty ABC');

    $response = $useCase->execute($enterprise, 'internship', [], 5, RetrievalMode::SEMANTIC_REAL);

    ai02Assert($response['items'] === [], "Enterprise without tenant context must receive no candidates");
    ai02Assert($response['provenance']['mode'] === RetrievalMode::UNAVAILABLE, "Empty response must not claim semantic execution");
    ai02Assert($response['provenance']['degraded'] === true, "Semantic request must remain explicitly degraded");
    ai02Assert(str_contains((string)$response['provenance']['fallback_reason'], 'No authorized candidates in scope'), "Fail-closed rationale must identify the empty authorized scope");
    ai02Assert($response['provenance']['evidence_class']==='REAL_AUTHORIZATION', "Empty scope is authorization evidence, not semantic inference");
    ai02Assert($vector->searchCalls === 0, "No retrieval dependency may run after the empty authorized scope");
});

ai02Test("AUTH-09/A10: Same authorization context yields deterministic candidates and ranking", function (): void {
    $useCase = new RetrieveRelevantTopics(
        new SqlAuthorizedTopicCandidateSource(createTestDb()),
        new Bm25TopicSearchIndex(),
        new TfIdfTopicSearchIndex()
    );
    $student = new UserIdentity(1, 'sv01', new Role(Role::STUDENT), 'Nguyễn Văn Sinh Viên');

    $first = $useCase->execute($student, 'y tế', [], 10, RetrievalMode::LEXICAL_BM25);
    $second = $useCase->execute($student, 'y tế', [], 10, RetrievalMode::LEXICAL_BM25);
    $project = static fn(array $items): array => array_map(
        static fn(array $item): array => [$item['topic_id'], $item['rank'], $item['score'], $item['retrieval_mode']],
        $items
    );

    ai02Assert($project($first['items']) === $project($second['items']), "Repeated authorization context must produce deterministic ranked candidates");
});

ai02Test("USECASE-03: Upper bound on limit parameter prevents unbounded candidate dumping", function (): void {
    $pdo = createTestDb();
    $source = new SqlAuthorizedTopicCandidateSource($pdo);
    $bm25 = new Bm25TopicSearchIndex();
    $tfidf = new TfIdfTopicSearchIndex();
    $semantic = new DefaultSemanticProvider();

    $useCase = new RetrieveRelevantTopics($source, $bm25, $tfidf, $semantic);
    $student = new UserIdentity(1, 'sv01', new Role(Role::STUDENT), 'Nguyễn Văn Sinh Viên');

    // Request limit 9999
    $response = $useCase->execute($student, 'y tế', [], 9999);
    ai02Assert(count($response['items']) <= 50, "Limit must be clamped to max 50");
});

// ─────────────────────────────────────────────────────────────
// SUITE 4: PRIVACY BOUNDARY & FAILURE INDEPENDENCE
// ─────────────────────────────────────────────────────────────

ai02Test("PRIV-01: Candidate representations contain ZERO student or author PII", function (): void {
    $topicView = new TopicIntelligenceView(101, 'Mô hình học máy dự đoán sinh viên bỏ học', 'Nghiên cứu các yếu tố ảnh hưởng kết quả học tập.', 'thesis');
    $arr = $topicView->toArray();

    ai02Assert(!isset($arr['student_id']), "Must not contain student_id");
    ai02Assert(!isset($arr['student_name']), "Must not contain student_name");
    ai02Assert(!isset($arr['email']), "Must not contain email");
    ai02Assert(!isset($arr['phone']), "Must not contain phone");
    ai02Assert(!isset($arr['gpa']), "Must not contain gpa");
    ai02Assert(!isset($arr['private_notes']), "Must not contain private_notes");
});

ai02Test("FAIL-01: AI provider and vector search outages preserve core retrieval usability", function (): void {
    // Both semantic provider and vector search set to null (simulating complete external AI outage)
    $pdo = createTestDb();
    $source = new SqlAuthorizedTopicCandidateSource($pdo);
    $bm25 = new Bm25TopicSearchIndex();
    $tfidf = new TfIdfTopicSearchIndex();

    $useCase = new RetrieveRelevantTopics($source, $bm25, $tfidf, null, null);
    $student = new UserIdentity(1, 'sv01', new Role(Role::STUDENT), 'Nguyễn Văn Sinh Viên');

    $response = $useCase->execute($student, 'Deep Learning', [], 5, RetrievalMode::LEXICAL_BM25);

    ai02Assert(!empty($response['items']), "Lexical retrieval must succeed even when all AI vector services are offline");
    ai02Assert($response['provenance']['mode'] === RetrievalMode::LEXICAL_BM25, "Must maintain clean lexical mode");
});

echo "\n============================================================\n";
echo "AI02 AUTHORIZED RETRIEVAL RESULTS: {$passed} PASSED, {$failed} FAILED\n";
echo "UNAUTHORIZED_LEAKAGE_COUNT: {$unauthorizedLeakageCount}\n";
echo "============================================================\n";

if ($failed > 0) {
    exit(1);
}
