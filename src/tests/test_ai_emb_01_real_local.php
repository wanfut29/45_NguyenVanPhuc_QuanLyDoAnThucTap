<?php

declare(strict_types=1);

require_once __DIR__ . '/../modules/Intelligence/Domain/Model/EmbeddingVector.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Port/EmbeddingPortInterface.php';
require_once __DIR__ . '/../modules/Intelligence/Infrastructure/Adapter/LocalEmbeddingAdapter.php';
require_once __DIR__ . '/OptionalSuitePreflight.php';

use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\LocalEmbeddingAdapter;

protocolLocalEmbeddingPreflight();

$passed = 0;
$failed = 0;
$results = [];

function aiEmbTest(string $id, string $name, callable $test): void
{
    global $passed, $failed, $results;
    try {
        $detail = $test();
        $passed++;
        $results[] = ['id' => $id, 'name' => $name, 'passed' => true, 'detail' => $detail];
        echo "  [PASS] {$id}: {$name}\n";
    } catch (Throwable $error) {
        $failed++;
        $results[] = [
            'id' => $id,
            'name' => $name,
            'passed' => false,
            'detail' => ['error' => get_class($error) . ': ' . $error->getMessage()],
        ];
        echo "  [FAIL] {$id}: {$name}: {$error->getMessage()}\n";
    }
}

function aiEmbAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$endpoint = getenv('LOCAL_EMBEDDING_ENDPOINT') ?: 'http://127.0.0.1:8000/embed';

echo "============================================================\n";
echo " SMART-THESIS: AI-EMB-01 REAL LOCAL PHP INTEGRATION\n";
echo "============================================================\n\n";

aiEmbTest('E11', 'PHP adapter accepts real pinned local inference with truthful provenance', function () use ($endpoint): array {
    $adapter = new LocalEmbeddingAdapter($endpoint, LocalEmbeddingAdapter::DEFAULT_MODEL, 30000);
    $started = hrtime(true);
    $query = $adapter->generateQueryEmbedding(
        'Tìm đề tài học máy xử lý văn bản tiếng Việt',
        LocalEmbeddingAdapter::DEFAULT_DIMENSION
    );
    $elapsedMs = (hrtime(true) - $started) / 1_000_000;
    $passage = $adapter->generatePassageEmbedding(
        'Đề tài xây dựng hệ thống phân loại văn bản tiếng Việt bằng học máy.',
        LocalEmbeddingAdapter::DEFAULT_DIMENSION
    );
    $metadata = $adapter->getProviderMetadata();

    aiEmbAssert($query->getDimension() === 384, 'Query vector dimension must be 384');
    aiEmbAssert($passage->getDimension() === 384, 'Passage vector dimension must be 384');
    aiEmbAssert($query->getValues() !== $passage->getValues(), 'Query and passage vectors must not collapse');
    aiEmbAssert($metadata['provider_id'] === LocalEmbeddingAdapter::PROVIDER, 'Provider provenance mismatch');
    aiEmbAssert($metadata['model_id'] === LocalEmbeddingAdapter::DEFAULT_MODEL, 'Model provenance mismatch');
    aiEmbAssert($metadata['model_revision'] === LocalEmbeddingAdapter::DEFAULT_MODEL_REVISION, 'Revision provenance mismatch');
    aiEmbAssert($metadata['evidence_class'] === 'REAL_LOCAL_MODEL', 'Evidence class must be REAL_LOCAL_MODEL');
    aiEmbAssert($metadata['availability'] === true, 'Provider must be available after real inference');
    aiEmbAssert($metadata['fallback_mode'] === 'NONE', 'No fallback is allowed');
    aiEmbAssert($metadata['input_type'] === 'passage', 'Last input type must be passage');
    aiEmbAssert($metadata['manifest_sha256'] === LocalEmbeddingAdapter::EXPECTED_MANIFEST_SHA256, 'Manifest hash must match the pinned value');
    aiEmbAssert($metadata['weights_sha256'] === LocalEmbeddingAdapter::EXPECTED_WEIGHTS_SHA256, 'Weights hash must match the pinned value');

    $norm = sqrt(array_sum(array_map(static fn(float $value): float => $value * $value, $query->getValues())));
    aiEmbAssert(abs($norm - 1.0) < 1e-5, 'Query vector must be L2 normalized');

    return [
        'endpoint' => $endpoint,
        'latency_ms' => round($elapsedMs, 3),
        'dimension' => $query->getDimension(),
        'l2_norm' => $norm,
        'model' => $metadata['model_id'],
        'model_revision' => $metadata['model_revision'],
        'manifest_sha256' => $metadata['manifest_sha256'],
        'weights_sha256' => $metadata['weights_sha256'],
    ];
});

aiEmbTest('E12', 'Unavailable local provider fails closed without pseudo-vector', function (): array {
    $adapter = new LocalEmbeddingAdapter(
        'http://127.0.0.1:9/embed',
        LocalEmbeddingAdapter::DEFAULT_MODEL,
        100,
        LocalEmbeddingAdapter::DEFAULT_DIMENSION,
        LocalEmbeddingAdapter::DEFAULT_MODEL_REVISION
    );
    $returnedVector = false;
    $message = '';
    try {
        $adapter->generateQueryEmbedding('query: outage test', LocalEmbeddingAdapter::DEFAULT_DIMENSION);
        $returnedVector = true;
    } catch (RuntimeException $error) {
        $message = $error->getMessage();
    }

    $source = file_get_contents(__DIR__ . '/../modules/Intelligence/Infrastructure/Adapter/LocalEmbeddingAdapter.php');
    $metadata = $adapter->getProviderMetadata();
    aiEmbAssert(!$returnedVector, 'Outage must not return a vector');
    aiEmbAssert(str_contains($message, 'LOCAL_EMBEDDING_UNAVAILABLE'), 'Outage must be explicit');
    aiEmbAssert($metadata['evidence_class'] === 'UNAVAILABLE', 'Outage evidence class must be UNAVAILABLE');
    aiEmbAssert($metadata['fallback_mode'] === 'NONE', 'Outage must not activate a pseudo fallback');
    aiEmbAssert($source !== false && !str_contains($source, 'generateLocalFeatureVector'), 'Pseudo-vector generator must remain absent');
    aiEmbAssert($source !== false && !str_contains($source, "hash('sha256'"), 'Adapter must not synthesize vectors with SHA-256');

    return [
        'returned_vector' => $returnedVector,
        'evidence_class' => $metadata['evidence_class'],
        'fallback_mode' => $metadata['fallback_mode'],
    ];
});

$evidence = [
    'schema_version' => 'AI-EMB-01-PHP-EVIDENCE-V1',
    'generated_at' => gmdate('c'),
    'evidence_class' => 'MEASURED',
    'tests' => $results,
    'summary' => ['total' => count($results), 'passed' => $passed, 'failed' => $failed],
];
$evidencePath = getenv('AI_EMB_PHP_EVIDENCE_PATH');
if (is_string($evidencePath) && $evidencePath !== '') {
    $directory = dirname($evidencePath);
    if (!is_dir($directory)) {
        mkdir($directory, 0775, true);
    }
    file_put_contents($evidencePath, json_encode($evidence, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n");
}

echo "\n============================================================\n";
echo "AI-EMB-01 PHP RESULTS: {$passed} PASSED, {$failed} FAILED\n";
echo "============================================================\n";
echo 'AI_EMB_PHP_EVIDENCE=' . json_encode($evidence, JSON_UNESCAPED_UNICODE) . "\n";

exit($failed > 0 || count($results) !== 2 ? 1 : 0);
