<?php

declare(strict_types=1);

/**
 * tests/test_phase3_ai_trust_remediation.php
 *
 * Regression & Contract Suite for Đợt 3:
 * 1. Local E5-384 embedding Docker Compose configuration & BaselineComposeContract alignment
 * 2. Pure Domain VectorCollectionPolicy & collection isolation (topics_e5_384 vs topics_gemini_768)
 * 3. SyncTopicVectorsToStore clean-architecture boundaries, auth ordering, PII redaction, and fail-closed checks
 * 4. DATA-R expert annotation campaign toolkit (temporal isolation, Fleiss kappa, weighted kappa, adjudication, E4 lock)
 * 5. Sepolia toolchain detection (tr04SigningToolAvailable) and read-only trust readiness CLI
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/BaselineComposeContract.php';
require_once __DIR__ . '/fixtures/intelligence_test_doubles.php';
require_once __DIR__ . '/../scripts/trust/sepolia_preflight.php';
require_once __DIR__ . '/../../tools/experiments/DataRCampaignToolkit.php';

use SmartThesis\Modules\Identity\Domain\Role;
use SmartThesis\Modules\Identity\Domain\UserIdentity;
use SmartThesis\Modules\Intelligence\Application\SemanticSimilarityService;
use SmartThesis\Modules\Intelligence\Application\SyncTopicVectorsToStore;
use SmartThesis\Modules\Intelligence\Domain\Model\EmbeddingVector;
use SmartThesis\Modules\Intelligence\Domain\Model\VectorCollectionPolicy;
use SmartThesis\Modules\Intelligence\Domain\Port\AuthorizedTopicCandidateSourceInterface;
use SmartThesis\Modules\Intelligence\Domain\Port\EmbeddingPortInterface;
use SmartThesis\Modules\Intelligence\Domain\Port\VectorSearchPortInterface;
use SmartThesis\Modules\Intelligence\Domain\ReadModel\TopicIntelligenceView;
use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\SqlRecommendationRepository;

$passed = 0;
$failed = 0;

function p3test(string $name, callable $fn): void
{
    global $passed, $failed;
    try {
        $fn();
        $passed++;
        echo "  [PASS] {$name}\n";
    } catch (Throwable $e) {
        $failed++;
        echo "  [FAIL] {$name}: {$e->getMessage()}\n";
    }
}

function p3assert(bool $cond, string $msg): void
{
    if (!$cond) {
        throw new RuntimeException($msg);
    }
}

$repoRoot = dirname(__DIR__, 2);
if (!is_file($repoRoot . '/docker-compose.yml') && is_file('/var/www/docker-compose.yml')) {
    $repoRoot = '/var/www';
}

echo "============================================================\n";
echo " SMART-THESIS: ĐỢT 3 AI (E5/QDRANT/DATA-R) & TRUST SUITE\n";
echo "============================================================\n\n";

// ── 1. Compose E5 Profile & BaselineComposeContract ─────────────────────────
p3test('P3-COMPOSE-01: docker-compose.yml declares offline E5-384 service under ai profile', function () use ($repoRoot): void {
    $compose = (string)file_get_contents($repoRoot . '/docker-compose.yml');
    p3assert(str_contains($compose, "\n  embedding:\n"), 'embedding service missing from docker-compose.yml');
    p3assert(str_contains($compose, 'intfloat/multilingual-e5-small'), 'E5 model ID missing');
    p3assert(str_contains($compose, 'http://embedding:8000/embed'), 'LOCAL_EMBEDDING_ENDPOINT missing from php env');
    p3assert(str_contains($compose, 'QDRANT_HOST:'), 'QDRANT_HOST missing from php env');

    $model = BaselineComposeContract::model($repoRoot);
    BaselineComposeContract::assertSafe($model);
    p3assert(($model['services']['embedding']['container_name'] ?? '') === 'baseline01_embedding', 'baseline01_embedding container mismatch');
    p3assert(($model['services']['embedding']['environment']['MODEL_DIMENSION'] ?? '') === '384', 'baseline embedding dim mismatch');
});

// ── 2. VectorCollectionPolicy & SemanticSimilarityService ───────────────────
p3test('P3-VEC-01: VectorCollectionPolicy strictly isolates topics_e5_384 and topics_gemini_768', function (): void {
    p3assert(VectorCollectionPolicy::resolveTopicCollection('intfloat/multilingual-e5-small', 384) === 'topics_e5_384', 'E5 collection mismatch');
    p3assert(VectorCollectionPolicy::resolveTopicCollection('models/gemini-embedding-2', 768) === 'topics_gemini_768', 'Gemini collection mismatch');

    $rejectedE5 = false;
    try {
        VectorCollectionPolicy::resolveTopicCollection('intfloat/multilingual-e5-small', 768);
    } catch (InvalidArgumentException $e) {
        $rejectedE5 = $e->getMessage() === 'VECTOR_COLLECTION_DIMENSION_MISMATCH';
    }
    p3assert($rejectedE5, 'Must reject E5 at 768d');

    $rejectedCompat = false;
    try {
        VectorCollectionPolicy::assertCompatible('topics_gemini_768', 'intfloat/multilingual-e5-small', 384);
    } catch (InvalidArgumentException $e) {
        $rejectedCompat = $e->getMessage() === 'VECTOR_COLLECTION_MISMATCH';
    }
    p3assert($rejectedCompat, 'Must reject cross-model collection usage');

    $u1 = VectorCollectionPolicy::pointUuid(42, 'intfloat/multilingual-e5-small', 384);
    $u2 = VectorCollectionPolicy::pointUuid(42, 'models/gemini-embedding-2', 768);
    p3assert($u1 !== $u2 && preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/', $u1) === 1, 'Deterministic UUID format invalid');
});

p3test('P3-VEC-02: SemanticSimilarityService routes E5 384d embeddings into topics_e5_384', function (): void {
    $e5Port = new class implements EmbeddingPortInterface {
        public function generateEmbedding(string $text, int $dimension = 384): EmbeddingVector {
            return new EmbeddingVector(array_merge([1.0], array_fill(0, 383, 0.0)), 384, 'intfloat/multilingual-e5-small');
        }
        public function generateBatchEmbeddings(array $texts, int $dimension = 384): array { return []; }
        public function getModelCode(): string { return 'intfloat/multilingual-e5-small'; }
        public function getProviderName(): string { return 'local_embedding_sidecar'; }
        public function getProviderMetadata(): array { return ['evidence_class' => 'TEST_DOUBLE']; }
    };
    $spyStore = new class implements VectorSearchPortInterface {
        public array $ensured = [];
        public array $indexed = [];
        public function ensureCollection(string $collectionName, int $dimension, string $distance = 'Cosine'): bool {
            $this->ensured[] = [$collectionName, $dimension];
            return true;
        }
        public function indexPoint(string $collectionName, string $pointId, array $vector, array $payload = []): bool {
            $this->indexed[] = [$collectionName, count($vector), $payload];
            return true;
        }
        public function searchSimilar(string $collectionName, array $queryVector, int $limit = 5, float $minScore = 0.0): array { return []; }
        public function deletePoint(string $collectionName, string $pointId): bool { return true; }
        public function isHealthy(): bool { return true; }
    };
    $repo = new class extends SqlRecommendationRepository {
        public function __construct() {}
        public function getTopicView(int $id): ?TopicIntelligenceView { return null; }
        public function getLecturerViews(array $departments = []): array { return []; }
    };

    $svc = new SemanticSimilarityService($e5Port, $spyStore, $repo);
    $ok = $svc->indexTopic(new TopicIntelligenceView(15, 'Tìm hiểu Qdrant', 'Vector DB 384d', 'thesis'), 384);
    p3assert($ok === true && $spyStore->ensured[0] === ['topics_e5_384', 384], 'SemanticSimilarityService must isolate topics_e5_384');
    p3assert($spyStore->indexed[0][0] === 'topics_e5_384' && $spyStore->indexed[0][1] === 384, 'Point dimension mismatch');
});

// ── 3. SyncTopicVectorsToStore Use Case & Boundary Guards ───────────────────
p3test('P3-SYNC-01: SyncTopicVectorsToStore enforces auth, PII redaction, passage mode & fail-closed offline store', function (): void {
    $source = new class implements AuthorizedTopicCandidateSourceInterface {
        public function getAuthorizedCandidates(UserIdentity $actor, array $filters = []): array {
            if ($actor->getRoleName() === Role::ENTERPRISE) {
                return [];
            }
            return [
                new TopicIntelligenceView(501, 'Hệ thống RAG cho sinh viên@ctut.edu.vn', 'Liên hệ 0912345678 MSSV B2100012', 'thesis'),
            ];
        }
    };
    $passagePort = new class implements EmbeddingPortInterface {
        public array $passages = [];
        public function generatePassageEmbedding(string $text, int $dimension = 384): EmbeddingVector {
            $this->passages[] = $text;
            return new EmbeddingVector(array_merge([1.0], array_fill(0, 383, 0.0)), 384, 'intfloat/multilingual-e5-small');
        }
        public function generateEmbedding(string $text, int $dimension = 384): EmbeddingVector {
            throw new RuntimeException('Should prefer generatePassageEmbedding when available');
        }
        public function generateBatchEmbeddings(array $texts, int $dimension = 384): array { return []; }
        public function getModelCode(): string { return 'intfloat/multilingual-e5-small'; }
        public function getProviderName(): string { return 'local_embedding_sidecar'; }
        public function getProviderMetadata(): array { return ['evidence_class' => 'TEST_DOUBLE']; }
    };
    $offlineStore = new class implements VectorSearchPortInterface {
        public function ensureCollection(string $c, int $d, string $dist = 'Cosine'): bool { return false; }
        public function indexPoint(string $c, string $id, array $v, array $p = []): bool { return false; }
        public function searchSimilar(string $c, array $qv, int $l = 5, float $m = 0.0): array { return []; }
        public function deletePoint(string $c, string $id): bool { return false; }
        public function isHealthy(): bool { return false; }
    };
    $redactor = new DataRedactionService();
    $dean = new UserIdentity(3, 'dean3', new Role(Role::DEAN), 'Dean');
    $enterprise = new UserIdentity(9, 'ent9', new Role(Role::ENTERPRISE), 'Corp');

    // Dry run & enterprise unauthorized scope
    $ucOffline = new SyncTopicVectorsToStore($source, $passagePort, $offlineStore, fn(string $t): string => $redactor->redact($t));
    $entRes = $ucOffline->execute($enterprise, 384, [], true);
    p3assert($entRes['authorized_count'] === 0 && $passagePort->passages === [], 'Unauthorized actor produced candidates or embeddings');

    $offRes = $ucOffline->execute($dean, 384, [], false);
    p3assert($offRes['status'] === 'VECTOR_STORE_UNAVAILABLE' && $offRes['synced'] === 0 && $passagePort->passages === [], 'Offline vector store must fail closed before embedding');

    // Live in-memory store with PII redaction
    $memStore = new IntelligenceTestVectorStore();
    $ucLive = new SyncTopicVectorsToStore($source, $passagePort, $memStore, fn(string $t): string => $redactor->redact($t));
    $syncRes = $ucLive->execute($dean, 384, [], false);
    p3assert($syncRes['status'] === 'SYNCED' && $syncRes['synced'] === 1 && $syncRes['collection'] === 'topics_e5_384', 'Live sync failed');
    p3assert(count($passagePort->passages) === 1, 'Passage generator not called');
    p3assert(!str_contains($passagePort->passages[0], '0912345678') && !str_contains($passagePort->passages[0], 'B2100012') && !str_contains($passagePort->passages[0], 'sinh viên@ctut.edu.vn'), 'PII leaked into embedding input');
});

p3test('P3-ARCH-01: SyncTopicVectorsToStore honors ARCH-02 Application layer purity', function (): void {
    $appCode = (string)file_get_contents(__DIR__ . '/../modules/Intelligence/Application/SyncTopicVectorsToStore.php');
    foreach (['GeminiEmbeddingAdapter', 'LocalEmbeddingAdapter', 'QdrantVectorSearchAdapter', 'DatabaseConnection'] as $forbidden) {
        p3assert(!str_contains($appCode, $forbidden), "Application must not reference {$forbidden}");
    }
});

// ── 4. DATA-R Expert Campaign Toolkit & Manifest Purity ─────────────────────
p3test('P3-DATAR-01: DATA_R_MANIFEST.json preserves zero fabricated real labels', function () use ($repoRoot): void {
    $manifest = json_decode((string)file_get_contents($repoRoot . '/research/ai/DATA_R_MANIFEST.json'), true, 64, JSON_THROW_ON_ERROR);
    p3assert(($manifest['status'] ?? '') === 'PROTOCOL_FROZEN_LABELS_PENDING', 'DATA_R status altered');
    p3assert((int)($manifest['source_count']['current_real_records'] ?? -1) === 0, 'DATA_R real records must remain 0 until labeled');
});

p3test('P3-DATAR-02: DataRCampaignToolkit isolates temporal splits, redacts PII, computes Kappa, and blocks unverified qrels', function (): void {
    $toolkit = new DataRCampaignToolkit();
    $longBody = implode(' ', array_fill(0, 55, 'nghiên cứu thuật toán xử lý dữ liệu học thuật'));
    $raw = [
        ['id' => 1, 'status' => 'approved', 'title' => 'Corpus A - SV Nguyen Van A', 'abstract' => $longBody . ' sv@ctut.edu.vn 0912345678', 'student_name' => 'Nguyen Van A', 'lecturer_id' => 10, 'approved_at' => '2022-05-10'],
        ['id' => 2, 'status' => 'approved', 'title' => 'Corpus A - SV Nguyen Van A', 'abstract' => $longBody . ' sv@ctut.edu.vn 0912345678', 'approved_at' => '2022-05-10'], // exact dup
        ['id' => 3, 'status' => 'rejected', 'title' => 'Rejected Topic', 'abstract' => $longBody, 'approved_at' => '2022-05-10'],
        ['id' => 4, 'status' => 'completed', 'title' => 'Query B', 'abstract' => $longBody . ' truy vấn mới', 'lecturer_id' => 11, 'approved_at' => '2024-02-15'],
        ['id' => 5, 'status' => 'approved', 'title' => 'Short', 'abstract' => 'too short', 'approved_at' => '2022-05-10'],
    ];

    $pkg = $toolkit->prepareCampaignPackage($raw, [], str_repeat('p', 32));
    p3assert($pkg['corpus_count'] === 1 && $pkg['query_count'] === 1 && $pkg['temporal_leakage_count'] === 0, 'Temporal split or filtering incorrect');
    p3assert($pkg['blank_rating_tasks'] === 3, 'Expected 3 double-blind tasks for 1x1x3 raters');
    p3assert($pkg['excluded_counts']['duplicate'] === 1 && $pkg['excluded_counts']['status'] === 1 && $pkg['excluded_counts']['abstract_short'] === 1, 'Exclusion accounting incorrect');
    $pkgJson = json_encode($pkg, JSON_UNESCAPED_UNICODE);
    p3assert(!str_contains((string)$pkgJson, 'Nguyen Van A') && !str_contains((string)$pkgJson, 'sv@ctut.edu.vn') && !str_contains((string)$pkgJson, '0912345678'), 'PII leaked into DATA-R annotation packet');

    // Annotations with 2 consensus items + 1 3-way tie (ADJUDICATION_REQUIRED)
    $ratings = [
        ['pair_id' => 'P1', 'query_id' => 'Q1', 'candidate_id' => 'D1', 'annotator_id' => 'ANN-01', 'relevance_grade' => 3],
        ['pair_id' => 'P1', 'query_id' => 'Q1', 'candidate_id' => 'D1', 'annotator_id' => 'ANN-02', 'relevance_grade' => 3],
        ['pair_id' => 'P1', 'query_id' => 'Q1', 'candidate_id' => 'D1', 'annotator_id' => 'ANN-03', 'relevance_grade' => 2],
        ['pair_id' => 'P2', 'query_id' => 'Q1', 'candidate_id' => 'D2', 'annotator_id' => 'ANN-01', 'relevance_grade' => 0],
        ['pair_id' => 'P2', 'query_id' => 'Q1', 'candidate_id' => 'D2', 'annotator_id' => 'ANN-02', 'relevance_grade' => 0],
        ['pair_id' => 'P2', 'query_id' => 'Q1', 'candidate_id' => 'D2', 'annotator_id' => 'ANN-03', 'relevance_grade' => 0],
        ['pair_id' => 'P3', 'query_id' => 'Q1', 'candidate_id' => 'D3', 'annotator_id' => 'ANN-01', 'relevance_grade' => 0],
        ['pair_id' => 'P3', 'query_id' => 'Q1', 'candidate_id' => 'D3', 'annotator_id' => 'ANN-02', 'relevance_grade' => 1],
        ['pair_id' => 'P3', 'query_id' => 'Q1', 'candidate_id' => 'D3', 'annotator_id' => 'ANN-03', 'relevance_grade' => 2],
    ];
    $agg = $toolkit->validateAndAggregateAnnotations($ratings);
    p3assert($agg['consensus_pairs'] === 2 && $agg['pending_adjudications'] === 1, 'Majority consensus vs adjudication split incorrect');
    p3assert(is_float($agg['fleiss_kappa']) && $agg['fleiss_kappa'] > 0.0 && $agg['fleiss_kappa'] < 1.0, 'Fleiss kappa out of expected bounds');
    p3assert(isset($agg['pairwise_weighted_kappa']['ANN-01_vs_ANN-02']) && is_float($agg['pairwise_weighted_kappa']['ANN-01_vs_ANN-02']), 'Weighted kappa missing');

    // Evaluation blocked while adjudication pending
    $blocked = false;
    try {
        $toolkit->evaluateVerifiedQrels($agg, ['BM25' => ['Q1' => ['D1', 'D2']]]);
    } catch (DomainException $e) {
        $blocked = $e->getMessage() === 'DATA_R_LABELS_NOT_VERIFIED';
    }
    p3assert($blocked, 'Evaluation must fail closed while adjudications remain pending');

    // Resolved qrels evaluate cleanly
    $aggResolved = $toolkit->validateAndAggregateAnnotations(array_slice($ratings, 0, 6));
    $eval = $toolkit->evaluateVerifiedQrels($aggResolved, ['BM25' => ['Q1' => ['D1', 'D2']], 'TFIDF' => ['Q1' => ['D2', 'D1']]], 2, 2);
    p3assert($eval['systems']['BM25']['mrr'] === 1.0 && $eval['systems']['TFIDF']['mrr'] === 0.5, 'MRR calculation mismatch on verified qrels');
    p3assert($eval['systems']['BM25']['ndcg_at_k'] === 1.0, 'Perfect ranking nDCG must equal 1.0');
});

// ── 5. Trust Signing Toolchain & Readiness Audit ────────────────────────────
p3test('P3-TRUST-01: tr04SigningToolAvailable detects real compiled AcademicAnchor artifact and Node ethers toolchain', function () use ($repoRoot): void {
    p3assert(tr04SigningToolAvailable($repoRoot) === true, 'Real Sepolia signing toolchain must be detected as available');
});

p3test('P3-TRUST-02: verify_trust_readiness CLI audits zero-PII anchor store without network calls or key leaks', function () use ($repoRoot): void {
    $script = __DIR__ . '/../scripts/trust/verify_trust_readiness.php';
    p3assert(is_file($script), 'verify_trust_readiness.php missing');

    $kp = sodium_crypto_sign_keypair();
    $priv = bin2hex(sodium_crypto_sign_secretkey($kp));
    $pub = bin2hex(sodium_crypto_sign_publickey($kp));

    $tmpAnchor = sys_get_temp_dir() . '/p3_trust_' . bin2hex(random_bytes(4));
    mkdir($tmpAnchor, 0700, true);
    $cmd = sprintf(
        'TRUST_SIGNER_PRIVATE_KEY=%s TRUST_SIGNER_PUBLIC_KEY=%s TRUST_CREDENTIAL_REFERENCE_KEY=%s TSA_TRUST_ANCHORS=%s TRUST_ANCHOR_EVIDENCE_DIR=%s %s %s',
        escapeshellarg($priv),
        escapeshellarg($pub),
        escapeshellarg(str_repeat('r', 32)),
        escapeshellarg('/etc/ssl/certs/ca-certificates.crt'),
        escapeshellarg($tmpAnchor),
        escapeshellarg(PHP_BINARY),
        escapeshellarg($script)
    );
    exec($cmd . ' 2>&1', $out, $code);
    @rmdir($tmpAnchor);
    $raw = implode("\n", $out);
    $json = json_decode($raw, true);
    p3assert($code === 0 && is_array($json), "verify_trust_readiness exited {$code}: {$raw}");
    p3assert(($json['external_requests'] ?? -1) === 0, 'Readiness audit must make 0 external requests');
    p3assert(($json['ed25519_signer']['status'] ?? '') === 'READY', 'Ed25519 readiness failed');
    p3assert(($json['rfc8785_canonicalizer']['status'] ?? '') === 'READY', 'Rfc8785 readiness failed');
    p3assert(($json['rfc3161_tsa']['status'] ?? '') === 'READY', 'RFC3161 readiness failed');
    p3assert(($json['sepolia_anchor_store']['signing_tool_available'] ?? false) === true, 'Signing tool unavailable');
    p3assert(!str_contains($raw, $priv), 'Private key material leaked into output');
});

echo "\n============================================================\n";
echo "PHASE 3 RESULTS: {$passed} PASSED, {$failed} FAILED\n";
echo "============================================================\n";
exit($failed === 0 ? 0 : 1);
