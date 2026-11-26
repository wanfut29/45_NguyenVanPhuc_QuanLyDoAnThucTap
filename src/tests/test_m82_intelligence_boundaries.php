<?php

declare(strict_types=1);

/**
 * test_m82_intelligence_boundaries.php — M8.2 Infrastructure & Provider Boundary Test Suite
 * 
 * Verifies:
 * 1. Architecture Boundaries: Core Domain does not import Intelligence.
 * 2. Application Layer does not import concrete Infrastructure adapters.
 * 3. GeminiEmbeddingAdapter: simulated transport contract, timeout/retry and missing-key failures.
 * 4. LocalEmbeddingAdapter: provider outages fail closed without pseudo-vectors.
 * 5. QdrantVectorSearchAdapter: index, search, idempotency, and graceful offline fallback.
 * 6. EmbeddingMetadata: content hashing, versioning, staleness detection.
 * 7. Real bridge policy denial + application services with simulated dependencies.
 * Local PASS never certifies real Gemini or Qdrant integration.
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/env.php';
require_once __DIR__ . '/../shared/Infrastructure/Database/DatabaseConnection.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Model/EmbeddingVector.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Model/EmbeddingMetadata.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Model/SimilarityResult.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Model/SupervisorRecommendation.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/ReadModel/TopicIntelligenceView.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/ReadModel/LecturerIntelligenceView.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Port/EmbeddingPortInterface.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Port/VectorSearchPortInterface.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Port/RecommendationRepositoryInterface.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Port/TelemetryPortInterface.php';
require_once __DIR__ . '/../modules/Intelligence/Infrastructure/Adapter/GeminiEmbeddingAdapter.php';
require_once __DIR__ . '/../modules/Intelligence/Infrastructure/Adapter/LocalEmbeddingAdapter.php';
require_once __DIR__ . '/../modules/Intelligence/Infrastructure/Adapter/QdrantVectorSearchAdapter.php';
require_once __DIR__ . '/../modules/Intelligence/Infrastructure/Adapter/SqlRecommendationRepository.php';
require_once __DIR__ . '/../modules/Intelligence/Infrastructure/Adapter/SqlTelemetryAdapter.php';
require_once __DIR__ . '/../modules/Intelligence/Application/SemanticSimilarityService.php';
require_once __DIR__ . '/../modules/Intelligence/Application/SupervisorRecommendationService.php';
require_once __DIR__ . '/../modules/Intelligence/Presentation/IntelligenceBridge.php';

use SmartThesis\Modules\Intelligence\Domain\Model\EmbeddingMetadata;
use SmartThesis\Modules\Intelligence\Domain\Model\EmbeddingVector;
use SmartThesis\Modules\Intelligence\Domain\ReadModel\TopicIntelligenceView;
use SmartThesis\Modules\Intelligence\Domain\ReadModel\LecturerIntelligenceView;
use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\GeminiEmbeddingAdapter;
use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\LocalEmbeddingAdapter;
use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\QdrantVectorSearchAdapter;
use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\SqlRecommendationRepository;
use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\SqlTelemetryAdapter;
use SmartThesis\Modules\Intelligence\Application\SemanticSimilarityService;
use SmartThesis\Modules\Intelligence\Application\SupervisorRecommendationService;
use SmartThesis\Modules\Intelligence\Presentation\IntelligenceBridge;

require_once __DIR__ . '/fixtures/intelligence_test_doubles.php';

class BlockedOptionalException extends RuntimeException {}

$passed = 0;
$failed = 0;
$blocked = 0;
$total = 0;
$assertions = 0;

function m82test(string $name, callable $fn): void
{
    $protocolPart = getenv('SMART_THESIS_SUITE_PART') ?: 'local';
    $selectedPart = str_starts_with($name, 'QDRANT-') ? 'qdrant' : 'local';
    if ($protocolPart !== $selectedPart) return;
    global $passed, $failed, $total, $blocked;
    $total++;
    try {
        $fn();
        echo "  [PASS] {$name}\n";
        $passed++;
    } catch (BlockedOptionalException $e) {
        // Service loss after preflight is an executed test failure, never a late block.
        echo "  [FAIL] {$name}: {$e->getMessage()}\n";
        $failed++;
    } catch (Throwable $e) {
        echo "  [FAIL] {$name}: {$e->getMessage()}\n";
        $failed++;
    }
}

function m82assert(bool $condition, string $msg): void
{
    global $assertions;
    $assertions++;
    if (!$condition) {
        throw new RuntimeException($msg);
    }
}

echo "============================================================\n";
echo " SMART-THESIS: M8.2 INTELLIGENCE PROVIDER BOUNDARY TEST SUITE\n";
echo "============================================================\n\n";

// --- SUITE 1: Architecture Boundaries & Layer Isolation ---
echo "--- SUITE 1: Architecture Boundaries & Layer Isolation ---\n";

m82test("ARCH-01: Core Domain modules contain ZERO references to Intelligence", function (): void {
    $srcDir = dirname(__DIR__);
    $coreModules = ['Academic', 'Defense', 'Evaluation', 'Identity', 'Registration', 'Submission', 'Topics'];
    
    foreach ($coreModules as $mod) {
        $domainDir = "{$srcDir}/modules/{$mod}/Domain";
        if (!is_dir($domainDir)) continue;
        
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($domainDir));
        foreach ($files as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $content = file_get_contents($file->getPathname());
                m82assert(!str_contains($content, 'Intelligence'), "Core Domain file {$file->getBasename()} must not import Intelligence");
            }
        }
    }
});

m82test("ARCH-02: Application layer contains ZERO concrete Infrastructure adapter imports", function (): void {
    $appDir = dirname(__DIR__) . '/modules/Intelligence/Application';
    $files = new DirectoryIterator($appDir);
    foreach ($files as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $content = file_get_contents($file->getPathname());
            m82assert(!str_contains($content, 'GeminiEmbeddingAdapter'), "Application must not import concrete Gemini adapter in {$file->getBasename()}");
            m82assert(!str_contains($content, 'QdrantVectorSearchAdapter'), "Application must not import concrete Qdrant adapter in {$file->getBasename()}");
            m82assert(!str_contains($content, 'LocalEmbeddingAdapter'), "Application must not import concrete Local E5 adapter in {$file->getBasename()}");
        }
    }
});

// --- SUITE 2: GeminiEmbeddingAdapter Hardening ---
echo "\n--- SUITE 2: GeminiEmbeddingAdapter Hardening ---\n";

function m82throws(callable $fn, string $class, string $reason): void
{
    try { $fn(); } catch (Throwable $e) {
        m82assert(get_class($e) === $class, "Exact exception class for {$reason}");
        m82assert($e->getMessage() === $reason, "Exact exception reason {$reason}");
        return;
    }
    m82assert(false, "Expected {$class}: {$reason}");
}

m82test("GEMINI-01: Missing key fails at generation with GEMINI_UNCONFIGURED", function (): void {
    $adapter = new GeminiEmbeddingAdapter('');
    m82assert(!$adapter->isConfigured(), "Explicit empty key cannot inherit environment credentials");
    m82throws(fn() => $adapter->generateEmbedding('Synthetic topic'), \SmartThesis\Modules\Intelligence\Domain\Model\EmbeddingUnavailable::class, 'GEMINI_UNCONFIGURED');
});

m82test("GEMINI-02: Test transport validates official request and response contract [SIMULATION]", function (): void {
    $values = array_merge([1.0], array_fill(0, 767, 0.0));
    $adapter = new IntelligenceTestGeminiTransport([[200, json_encode(['embedding'=>['values'=>$values]]), false]]);
    $vector = $adapter->generateEmbedding('Synthetic topic');
    m82assert($vector->getDimension() === 768, 'Dimension must be 768');
    m82assert($vector->getValues() === $values, 'Response values preserved exactly');
    m82assert($adapter->requests[0]['url'] === GeminiEmbeddingAdapter::DEFAULT_BASE_URL.GeminiEmbeddingAdapter::DEFAULT_MODEL.':embedContent', 'Only official endpoint');
    m82assert($adapter->requests[0]['payload'] === ['model'=>GeminiEmbeddingAdapter::DEFAULT_MODEL,'content'=>['parts'=>[['text'=>'Synthetic topic']]],'outputDimensionality'=>768], 'Exact request payload');
    m82assert($adapter->getProviderMetadata()['evidence_class'] === 'SIMULATION', 'Fake transport is not real model evidence');
});

m82test("GEMINI-03: Cosine geometry and transport failures [UNIT/SIMULATION]", function (): void {
    $a = new EmbeddingVector([1.0,0.0],2,'test-geometry');
    $b = new EmbeddingVector([0.0,1.0],2,'test-geometry');
    m82assert(abs($a->cosineSimilarity($a)-1.0)<0.001, 'Identical vector cosine is 1');
    m82assert(abs($a->cosineSimilarity($b))<0.001, 'Orthogonal vector cosine is 0; no semantic accuracy claim');
    $error = \SmartThesis\Modules\Intelligence\Domain\Model\EmbeddingUnavailable::class;
    foreach ([[0,'',true,'GEMINI_TIMEOUT'],[401,'',false,'GEMINI_AUTH_FAILED'],[200,'invalid-json',false,'GEMINI_RESPONSE_INVALID'],[200,'{"embedding":{"values":[0]}}',false,'GEMINI_VECTOR_INVALID']] as [$status,$body,$timeout,$reason]) {
        $adapter = new IntelligenceTestGeminiTransport([[$status,$body,$timeout]]);
        m82throws(fn()=>$adapter->generateEmbedding('Synthetic'),$error,$reason);
        m82assert(count($adapter->requests)===1,'Non-retryable failure makes one request');
    }
    $ok=[200,json_encode(['embedding'=>['values'=>array_merge([1.0],array_fill(0,767,0.0))]]),false];
    $adapter=new IntelligenceTestGeminiTransport([[429,'',false],[503,'',false],$ok]);
    m82assert($adapter->generateEmbedding('Synthetic')->getDimension()===768,'Retry recovers after 429 and 503');
    m82assert($adapter->backoffs===[0,1] && count($adapter->requests)===3,'Bounded retry and backoff exercised');
    $adapter=new IntelligenceTestGeminiTransport(array_fill(0,3,[429,'',false]));
    m82throws(fn()=>$adapter->generateEmbedding('Synthetic'),$error,'GEMINI_RATE_LIMITED');
    m82assert(count($adapter->requests)===3,'Retries terminate at configured bound');
});

// --- SUITE 3: LocalEmbeddingAdapter & Dimension Support ---
echo "\n--- SUITE 3: LocalEmbeddingAdapter & Dimension Support ---\n";

m82test("LOCAL-01: Local adapter fails closed when the real sidecar is unavailable", function (): void {
    $adapter = new LocalEmbeddingAdapter('http://127.0.0.1:9/embed', LocalEmbeddingAdapter::DEFAULT_MODEL, 100);
    $caught = false;
    try {
        $adapter->generateEmbedding(
            "Natural Language Processing for Vietnamese",
            LocalEmbeddingAdapter::DEFAULT_DIMENSION
        );
    } catch (RuntimeException $e) {
        $caught = str_contains($e->getMessage(), 'LOCAL_EMBEDDING_UNAVAILABLE');
    }

    $metadata = $adapter->getProviderMetadata();
    m82assert($caught, "Unavailable sidecar must throw LOCAL_EMBEDDING_UNAVAILABLE");
    m82assert($adapter->getProviderName() === 'local_embedding_sidecar', "Provider must identify the sidecar, not claim E5 execution");
    m82assert($metadata['evidence_class'] === 'UNAVAILABLE', "Outage metadata must be UNAVAILABLE");
    m82assert($metadata['fallback_mode'] === 'NONE', "Outage must not manufacture a fallback vector");
});

m82test("DIM-01: Product rejects mock, alternate endpoint/model and unsupported dimensions", function (): void {
    $error = \SmartThesis\Modules\Intelligence\Domain\Model\EmbeddingUnavailable::class;
    m82throws(fn()=>new GeminiEmbeddingAdapter('',null,GeminiEmbeddingAdapter::DEFAULT_MODEL,100,0,true),$error,'GEMINI_CONTRACT_INVALID');
    m82throws(fn()=>new GeminiEmbeddingAdapter('','https://example.invalid/'),$error,'GEMINI_CONTRACT_INVALID');
    m82throws(fn()=>new GeminiEmbeddingAdapter('',null,'other-model'),$error,'GEMINI_CONTRACT_INVALID');
    $adapter=new IntelligenceTestGeminiTransport([]);
    foreach ([1536,3072] as $dimension) m82throws(fn()=>$adapter->generateEmbedding('Synthetic',$dimension),$error,'GEMINI_INPUT_INVALID');
    foreach (['',str_repeat('x',6001)] as $text) m82throws(fn()=>$adapter->generateEmbedding($text),$error,'GEMINI_INPUT_INVALID');
    m82assert($adapter->requests===[],'Invalid inputs never reach transport');
});

// --- SUITE 4: QdrantVectorSearchAdapter & Fallback ---
echo "\n--- SUITE 4: QdrantVectorSearchAdapter & Fallback ---\n";

m82test("QDRANT-01: Qdrant adapter ensures collection, indexes points, and searches", function (): void {
    $adapter = new QdrantVectorSearchAdapter();
    if (!$adapter->isHealthy()) {
        throw new BlockedOptionalException("Qdrant service offline (QDRANT_NOT_RUNNING)");
    }
    $col = "test-unit-col-" . time();

    try {
        $okEnsure = $adapter->ensureCollection($col, 4);
        m82assert($okEnsure, "ensureCollection must return true");

        $p1 = [1.0, 0.0, 0.0, 0.0];
        $p2 = [0.0, 1.0, 0.0, 0.0];

        $adapter->indexPoint($col, "p1", $p1, ['topic_id' => 101]);
        $adapter->indexPoint($col, "p2", $p2, ['topic_id' => 102]);

        $matches = $adapter->searchSimilar($col, [0.95, 0.05, 0.0, 0.0], 2, 0.5);
        m82assert(count($matches) >= 1, "Should find at least 1 match");
        m82assert($matches[0]['point_id'] === 'p1', "p1 should rank first");
        m82assert($matches[0]['payload']['topic_id'] === 101, "Payload topic_id must match");
    } finally {
        $ch = curl_init($adapter->getBaseUrl() . "/collections/{$col}");
        if ($ch !== false) {
            curl_setopt_array($ch, [CURLOPT_CUSTOMREQUEST => 'DELETE', CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT_MS => 1500]);
            curl_exec($ch);
            curl_close($ch);
        }
    }
});

m82test("QDRANT-02: Idempotent re-indexing overwrites point without duplicate records", function (): void {
    $adapter = new QdrantVectorSearchAdapter();
    if (!$adapter->isHealthy()) {
        throw new BlockedOptionalException("Qdrant service offline (QDRANT_NOT_RUNNING)");
    }
    $col = "test-idempotent-" . time();

    try {
        $adapter->ensureCollection($col, 4);

        $adapter->indexPoint($col, "fixed_id", [1.0, 0.0, 0.0, 0.0], ['topic_id' => 999]);
        // Re-index with updated vector
        $adapter->indexPoint($col, "fixed_id", [0.0, 1.0, 0.0, 0.0], ['topic_id' => 999]);

        $matches = $adapter->searchSimilar($col, [0.0, 1.0, 0.0, 0.0], 5, 0.8);
        m82assert(count($matches) === 1, "Must have exactly 1 record after idempotent overwrite");
        m82assert($matches[0]['score'] >= 0.99, "Score must reflect updated vector");
    } finally {
        $ch = curl_init($adapter->getBaseUrl() . "/collections/{$col}");
        if ($ch !== false) {
            curl_setopt_array($ch, [CURLOPT_CUSTOMREQUEST => 'DELETE', CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT_MS => 1500]);
            curl_exec($ch);
            curl_close($ch);
        }
    }
});

// --- SUITE 5: EmbeddingMetadata & Staleness Audit ---
echo "\n--- SUITE 5: EmbeddingMetadata & Staleness Audit ---\n";

m82test("META-01: Metadata detects hash mismatch and marks embedding stale", function (): void {
    $meta = new EmbeddingMetadata(
        1,
        'topic',
        101,
        1,
        hash('sha256', 'Title: Version 1'),
        'gemini',
        'models/gemini-embedding-2',
        768,
        'uuid-123',
        EmbeddingMetadata::STATUS_ACTIVE
    );

    $sameHash = hash('sha256', 'Title: Version 1');
    $changedHash = hash('sha256', 'Title: Version 2 Updated Abstract');

    m82assert($meta->matchesHash($sameHash), "Must match identical content hash");
    m82assert(!$meta->matchesHash($changedHash), "Must not match modified content hash");

    $meta->markStale();
    m82assert($meta->isStale(), "Must be flagged as stale");
});

// --- SUITE 6: Real policy boundary + simulated application dependencies ---
echo "\n--- SUITE 6: Policy boundary and application SIMULATION ---\n";

m82test("BRIDGE-01: Policy denies bridge; service similarity remains structured [SIMULATION]", function (): void {
    $embedding = new IntelligenceTestEmbedding();
    $vectorStore = new IntelligenceTestVectorStore();
    $repo = new class extends SqlRecommendationRepository {
        public function __construct() {}
        public function getTopicView(int $id): ?TopicIntelligenceView {
            if ($id === 1) return new TopicIntelligenceView(1, "Nghiên cứu Deep Learning trong y tế", "Abstract UNet y tế", "thesis");
            if ($id === 2) return new TopicIntelligenceView(2, "Phân đoạn ảnh phổi bằng Deep Learning", "Nghiên cứu ảnh y tế", "thesis");
            return null;
        }
        public function getLecturerViews(array $departments = []): array {
            return [
                new LecturerIntelligenceView(201, "TS", "CNTT", 5, 2, ["Deep Learning", "Computer Vision"], 3, true),
                new LecturerIntelligenceView(202, "PGS.TS", "CNTT", 4, 4, ["NLP", "Data Mining"], 5, true), // Overloaded
            ];
        }
    };

    IntelligenceBridge::configure($embedding, $vectorStore, $repo);

    // Index topic 2 first
    $similaritySvc = new SemanticSimilarityService($embedding, $vectorStore, $repo);
    $similaritySvc->indexTopic(new TopicIntelligenceView(2, "Phân đoạn ảnh phổi bằng Deep Learning", "Nghiên cứu ảnh y tế", "thesis"), 768);

    // Screen topic 1 against topic 2
    m82throws(fn()=>IntelligenceBridge::screenTopicSimilarity(1,768,5), DomainException::class, 'EXTERNAL_PROCESSING_NOT_AUTHORIZED');
    m82assert($embedding->calls===1,'Denied bridge does not embed beyond prior explicit service indexing');
    $results=$similaritySvc->screenSimilarity($repo->getTopicView(1),768,5);
    $response=['results'=>array_map(fn($r)=>$r->toArray(),$results)];
    m82assert(count($response['results'])===1 && $response['results'][0]['candidate_id']===2,'In-memory indexed topic returned; not vacuous empty success');
    m82assert(count($results) > 0, "Application service returns actual similarity candidates; bridge remains denied");
    m82assert(is_array($response['results']), "Results must be an array");
});

m82test("BRIDGE-02: Policy denies bridge; service preserves quota and evidence [SIMULATION]", function (): void {
    $embedding = new IntelligenceTestEmbedding();
    $vectorStore = new IntelligenceTestVectorStore();
    $repo = new class extends SqlRecommendationRepository {
        public function __construct() {}
        public function getTopicView(int $id): ?TopicIntelligenceView {
            return new TopicIntelligenceView(1, "Nghiên cứu Deep Learning trong nhận diện ảnh", "Thị giác máy tính và Deep Learning", "thesis");
        }
        public function getLecturerViews(array $departments = []): array {
            return [
                new LecturerIntelligenceView(201, "TS", "CNTT", 5, 2, ["Deep Learning", "Computer Vision"], 3, true), // Feasible
                new LecturerIntelligenceView(202, "PGS.TS", "CNTT", 4, 4, ["Deep Learning", "AI"], 8, true), // Overloaded!
            ];
        }
    };

    IntelligenceBridge::configure($embedding, $vectorStore, $repo);

    m82throws(fn()=>IntelligenceBridge::recommendSupervisors(1,[],768,5), DomainException::class, 'EXTERNAL_PROCESSING_NOT_AUTHORIZED');
    m82assert($embedding->calls===0,'Denied bridge never calls embedding dependency');
    $service=new SupervisorRecommendationService($embedding,$repo);
    $results=$service->recommendSupervisors($repo->getTopicView(1),[],5,768);
    $response=['results'=>array_map(fn($r)=>$r->toArray(),$results)];
    m82assert(count($results) > 0, "Application service returns actual recommendations; bridge remains denied");
    m82assert(count($response['results']) === 2, "Must return 2 candidate recommendations");

    $rank1 = $response['results'][0];
    $rank2 = $response['results'][1];

    // Lecturer 201 must be Rank 1 because Lecturer 202 is overloaded (4/4)
    m82assert($rank1['lecturer_id'] === 201, "Feasible lecturer 201 must rank higher than overloaded lecturer 202");
    m82assert($rank1['constraint_status'] === 'FEASIBLE', "Rank 1 must have status FEASIBLE");
    m82assert($rank2['constraint_status'] === 'OVERLOAD', "Rank 2 must have status OVERLOAD");
    m82assert(!empty($rank1['evidence']), "Evidence must not be empty");
});

echo "\n============================================================\n";
echo "ASSERTIONS: {$assertions}\n";
echo "M8.2 INTELLIGENCE BOUNDARY RESULTS: {$passed} PASSED, {$blocked} BLOCKED, {$failed} FAILED\n";
echo "============================================================\n";

if ($failed > 0) {
    exit(1);
}
if ($blocked > 0) {
    echo "SUITE STATUS: BLOCKED_OPTIONAL (QDRANT_NOT_RUNNING)\n";
    exit(77);
}
exit(0);
