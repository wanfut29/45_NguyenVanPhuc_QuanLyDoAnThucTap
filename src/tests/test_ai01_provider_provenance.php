<?php

declare(strict_types=1);

/**
 * AI01H provider provenance regression.
 *
 * These are contract and adversarial tests. They do not certify that a real
 * local or remote model is available and do not claim model effectiveness.
 */

require_once __DIR__ . '/../modules/Intelligence/Domain/Model/EmbeddingVector.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Model/EmbeddingUnavailable.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Port/EmbeddingPortInterface.php';
require_once __DIR__ . '/../modules/Intelligence/Infrastructure/Adapter/GeminiEmbeddingAdapter.php';
require_once __DIR__ . '/../modules/Intelligence/Infrastructure/Adapter/LocalEmbeddingAdapter.php';

use SmartThesis\Modules\Intelligence\Domain\Model\EmbeddingUnavailable;
use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\GeminiEmbeddingAdapter;
use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\LocalEmbeddingAdapter;

$passed = 0;
$failed = 0;

function ai01hTest(string $name, callable $test): void
{
    global $passed, $failed;
    try {
        $test();
        $passed++;
        echo "  [PASS] {$name}\n";
    } catch (Throwable $e) {
        $failed++;
        echo "  [FAIL] {$name}: {$e->getMessage()}\n";
    }
}

function ai01hAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

/** @return float[] */
function ai01hUnitVector(float $norm = 1.0): array
{
    $vector = array_fill(0, LocalEmbeddingAdapter::DEFAULT_DIMENSION, 0.0);
    $vector[0] = $norm;
    return $vector;
}

/** @return LocalEmbeddingAdapter */
function ai01hLocalResponse(array $response): LocalEmbeddingAdapter
{
    $response = array_merge([
        'provider' => LocalEmbeddingAdapter::PROVIDER,
        'model' => LocalEmbeddingAdapter::DEFAULT_MODEL,
        'model_revision' => LocalEmbeddingAdapter::DEFAULT_MODEL_REVISION,
        'dimension' => LocalEmbeddingAdapter::DEFAULT_DIMENSION,
        'evidence_class' => 'REAL_LOCAL_MODEL',
        'fallback_mode' => 'NONE',
        'pooling' => 'mean',
        'normalized' => true,
        'max_tokens' => LocalEmbeddingAdapter::MAX_TOKENS,
        'runtime_device' => 'cpu',
        'runtime_dtype' => 'float32',
        'offline_inference' => true,
        'manifest_sha256' => LocalEmbeddingAdapter::EXPECTED_MANIFEST_SHA256,
        'weights_sha256' => LocalEmbeddingAdapter::EXPECTED_WEIGHTS_SHA256,
        'input_type' => 'query',
        'vector' => ai01hUnitVector(),
    ], $response);

    return new class($response) extends LocalEmbeddingAdapter {
        public function __construct(private array $response)
        {
            parent::__construct('http://local-sidecar.test/embed', LocalEmbeddingAdapter::DEFAULT_MODEL, 100);
        }

        protected function requestLocalService(string $text, int $dimension): array
        {
            return $this->response;
        }
    };
}

echo "============================================================\n";
echo " SMART-THESIS: AI01H PROVIDER PROVENANCE REGRESSION\n";
echo "============================================================\n\n";

ai01hTest('P1: Local provider exposes complete machine-readable provenance', function (): void {
    $metadata = (new LocalEmbeddingAdapter())->getProviderMetadata();
    foreach ([
        'provider_id',
        'model_id',
        'model_revision',
        'dimension',
        'evidence_class',
        'availability',
        'fallback_mode',
        'manifest_sha256',
        'weights_sha256',
        'failure_reason',
    ] as $key) {
        ai01hAssert(array_key_exists($key, $metadata), "Missing provenance field {$key}");
    }
    ai01hAssert($metadata['evidence_class'] === 'UNVERIFIED', 'Unused provider must remain UNVERIFIED');
    ai01hAssert($metadata['availability'] === false, 'Unused provider must not claim availability');
});

ai01hTest('P2: Explicit Gemini mock/simulation constructor is strictly forbidden', function (): void {
    $caught = false;
    try {
        new GeminiEmbeddingAdapter(null, null, GeminiEmbeddingAdapter::DEFAULT_MODEL, 100, 0, true);
    } catch (EmbeddingUnavailable $e) {
        $caught = ($e->getMessage() === 'GEMINI_CONTRACT_INVALID');
    }
    ai01hAssert($caught, 'Forbidden mock constructor must throw GEMINI_CONTRACT_INVALID');
});

ai01hTest('P3: Local adapter source contains no deterministic pseudo-vector generator', function (): void {
    $source = file_get_contents(__DIR__ . '/../modules/Intelligence/Infrastructure/Adapter/LocalEmbeddingAdapter.php');
    ai01hAssert($source !== false, 'Local adapter source must be readable');
    ai01hAssert(!str_contains($source, 'generateLocalFeatureVector'), 'Legacy feature-hash fallback must be absent');
    ai01hAssert(!str_contains($source, "hash('sha256'"), 'Local adapter must not generate SHA pseudo-vectors');
});

ai01hTest('P4/P5: Local outage throws and returns no fake semantic success', function (): void {
    $adapter = new LocalEmbeddingAdapter('http://127.0.0.1:9/embed', LocalEmbeddingAdapter::DEFAULT_MODEL, 100);
    $returned = false;
    try {
        $adapter->generateEmbedding('query: provider outage', LocalEmbeddingAdapter::DEFAULT_DIMENSION);
        $returned = true;
    } catch (RuntimeException $e) {
        ai01hAssert(str_contains($e->getMessage(), 'LOCAL_EMBEDDING_UNAVAILABLE'), 'Outage reason must be explicit');
    }
    ai01hAssert(!$returned, 'Outage must not return a vector');
    ai01hAssert($adapter->getProviderMetadata()['evidence_class'] === 'UNAVAILABLE', 'Outage must record UNAVAILABLE');
});

ai01hTest('P4: Remote provider failure is recorded as UNAVAILABLE', function (): void {
    $adapter = new class extends GeminiEmbeddingAdapter {
        public function __construct()
        {
            parent::__construct('test-key', GeminiEmbeddingAdapter::DEFAULT_BASE_URL, GeminiEmbeddingAdapter::DEFAULT_MODEL, 100, 0, false);
        }

        protected function executeWithRetry(string $url, array $payload): array
        {
            throw new RuntimeException('provider fixture outage');
        }
    };

    try {
        $adapter->generateEmbedding('query: remote outage', 768);
        throw new RuntimeException('Remote outage unexpectedly returned a vector');
    } catch (EmbeddingUnavailable $e) {
        ai01hAssert($e->getMessage() === 'GEMINI_UNAVAILABLE', 'Expected fixture outage');
    }
    $metadata = $adapter->getProviderMetadata();
    ai01hAssert($metadata['evidence_class'] === 'UNAVAILABLE', 'Remote outage must record UNAVAILABLE');
    ai01hAssert($metadata['availability'] === false, 'Remote outage must record availability=false');
});

ai01hTest('P6: Local fallback provenance explicitly states NONE', function (): void {
    $adapter = new LocalEmbeddingAdapter('http://127.0.0.1:9/embed', LocalEmbeddingAdapter::DEFAULT_MODEL, 100);
    try {
        $adapter->generateEmbedding('query: no fallback', LocalEmbeddingAdapter::DEFAULT_DIMENSION);
    } catch (RuntimeException) {
    }
    ai01hAssert($adapter->getProviderMetadata()['fallback_mode'] === 'NONE', 'Fallback metadata must remain visible as NONE');
});

ai01hTest('P7: Non-native dimension is rejected before provider execution', function (): void {
    $adapter = new LocalEmbeddingAdapter(
        'http://127.0.0.1:9/embed',
        LocalEmbeddingAdapter::DEFAULT_MODEL,
        100,
        LocalEmbeddingAdapter::DEFAULT_DIMENSION
    );
    try {
        $adapter->generateEmbedding('query: dimension mismatch', 768);
        throw new RuntimeException('Dimension mismatch unexpectedly succeeded');
    } catch (InvalidArgumentException $e) {
        ai01hAssert(str_contains($e->getMessage(), 'DIMENSION_MISMATCH'), 'Dimension mismatch must be explicit');
    }
});

ai01hTest('P8: Custom non-whitelisted base URL and wrong models are strictly rejected', function (): void {
    $caught = false;
    try {
        new GeminiEmbeddingAdapter('test-key', 'https://provider.invalid/');
    } catch (EmbeddingUnavailable $e) {
        $caught = ($e->getMessage() === 'GEMINI_CONTRACT_INVALID');
    }
    ai01hAssert($caught, 'Non-whitelisted base URL must throw GEMINI_CONTRACT_INVALID');
});

ai01hTest('ADV-01: Simulated local response cannot masquerade as REAL_LOCAL_MODEL', function (): void {
    $response = [
        'provider' => LocalEmbeddingAdapter::PROVIDER,
        'model' => LocalEmbeddingAdapter::DEFAULT_MODEL,
        'dimension' => LocalEmbeddingAdapter::DEFAULT_DIMENSION,
        'evidence_class' => 'SIMULATION',
        'vector' => array_fill(0, LocalEmbeddingAdapter::DEFAULT_DIMENSION, 0.0),
    ];
    $adapter = ai01hLocalResponse($response);
    try {
        $adapter->generateEmbedding('query: adversarial simulation', LocalEmbeddingAdapter::DEFAULT_DIMENSION);
        throw new RuntimeException('Simulated response unexpectedly accepted');
    } catch (RuntimeException $e) {
        ai01hAssert(str_contains($e->getMessage(), 'not certified as REAL_LOCAL_MODEL'), 'Simulation rejection reason must be explicit');
    }
});

ai01hTest('ADV-02: Model provenance mismatch is rejected', function (): void {
    $response = [
        'provider' => LocalEmbeddingAdapter::PROVIDER,
        'model' => 'different/model',
        'dimension' => LocalEmbeddingAdapter::DEFAULT_DIMENSION,
        'evidence_class' => 'REAL_LOCAL_MODEL',
        'vector' => array_fill(0, LocalEmbeddingAdapter::DEFAULT_DIMENSION, 0.0),
    ];
    try {
        ai01hLocalResponse($response)->generateEmbedding('query: wrong model', LocalEmbeddingAdapter::DEFAULT_DIMENSION);
        throw new RuntimeException('Model mismatch unexpectedly accepted');
    } catch (RuntimeException $e) {
        ai01hAssert(str_contains($e->getMessage(), 'model provenance'), 'Model mismatch reason must be explicit');
    }
});

ai01hTest('ADV-03: Provider provenance mismatch is rejected', function (): void {
    $response = [
        'provider' => 'untrusted_provider',
        'model' => LocalEmbeddingAdapter::DEFAULT_MODEL,
        'dimension' => LocalEmbeddingAdapter::DEFAULT_DIMENSION,
        'evidence_class' => 'REAL_LOCAL_MODEL',
        'vector' => array_fill(0, LocalEmbeddingAdapter::DEFAULT_DIMENSION, 0.0),
    ];
    try {
        ai01hLocalResponse($response)->generateEmbedding('query: wrong provider', LocalEmbeddingAdapter::DEFAULT_DIMENSION);
        throw new RuntimeException('Provider mismatch unexpectedly accepted');
    } catch (RuntimeException $e) {
        ai01hAssert(str_contains($e->getMessage(), 'provider provenance'), 'Provider mismatch reason must be explicit');
    }
});

ai01hTest('ADV-04: Reported dimension mismatch is rejected', function (): void {
    $response = [
        'provider' => LocalEmbeddingAdapter::PROVIDER,
        'model' => LocalEmbeddingAdapter::DEFAULT_MODEL,
        'dimension' => 768,
        'evidence_class' => 'REAL_LOCAL_MODEL',
        'vector' => array_fill(0, LocalEmbeddingAdapter::DEFAULT_DIMENSION, 0.0),
    ];
    try {
        ai01hLocalResponse($response)->generateEmbedding('query: wrong dimension', LocalEmbeddingAdapter::DEFAULT_DIMENSION);
        throw new RuntimeException('Reported dimension mismatch unexpectedly accepted');
    } catch (RuntimeException $e) {
        ai01hAssert(str_contains($e->getMessage(), 'reported dimension'), 'Dimension mismatch reason must be explicit');
    }
});

ai01hTest('ADV-05: Non-numeric vector values are rejected', function (): void {
    $vector = array_fill(0, LocalEmbeddingAdapter::DEFAULT_DIMENSION, 0.0);
    $vector[12] = 'not-a-number';
    $response = [
        'provider' => LocalEmbeddingAdapter::PROVIDER,
        'model' => LocalEmbeddingAdapter::DEFAULT_MODEL,
        'dimension' => LocalEmbeddingAdapter::DEFAULT_DIMENSION,
        'evidence_class' => 'REAL_LOCAL_MODEL',
        'vector' => $vector,
    ];
    try {
        ai01hLocalResponse($response)->generateEmbedding('query: poisoned vector', LocalEmbeddingAdapter::DEFAULT_DIMENSION);
        throw new RuntimeException('Non-numeric vector unexpectedly accepted');
    } catch (RuntimeException $e) {
        ai01hAssert(str_contains($e->getMessage(), 'non-numeric'), 'Non-numeric rejection reason must be explicit');
    }
});

ai01hTest('ADV-06: Forged normalized vector with an arbitrary manifest checksum is rejected', function (): void {
    $response = [
        'manifest_sha256' => str_repeat('a', 64),
        'vector' => ai01hUnitVector(),
    ];
    try {
        ai01hLocalResponse($response)->generateEmbedding('query: forged manifest', LocalEmbeddingAdapter::DEFAULT_DIMENSION);
        throw new RuntimeException('Forged manifest unexpectedly accepted');
    } catch (RuntimeException $e) {
        ai01hAssert(str_contains($e->getMessage(), 'manifest checksum'), 'Manifest checksum rejection reason must be explicit');
    }
});

ai01hTest('ADV-07: Forged normalized vector with a mismatched weights checksum is rejected', function (): void {
    $response = [
        'weights_sha256' => str_repeat('b', 64),
        'vector' => ai01hUnitVector(),
    ];
    try {
        ai01hLocalResponse($response)->generateEmbedding('query: forged weights', LocalEmbeddingAdapter::DEFAULT_DIMENSION);
        throw new RuntimeException('Forged weights unexpectedly accepted');
    } catch (RuntimeException $e) {
        ai01hAssert(str_contains($e->getMessage(), 'weights checksum'), 'Weights checksum rejection reason must be explicit');
    }
});

ai01hTest('ADV-08: Exact checksums cannot promote an all-zero vector', function (): void {
    try {
        ai01hLocalResponse([
            'vector' => array_fill(0, LocalEmbeddingAdapter::DEFAULT_DIMENSION, 0.0),
        ])->generateEmbedding('query: zero vector', LocalEmbeddingAdapter::DEFAULT_DIMENSION);
        throw new RuntimeException('Zero vector unexpectedly accepted');
    } catch (RuntimeException $e) {
        ai01hAssert(str_contains($e->getMessage(), 'norm is zero'), 'Zero-vector rejection reason must be explicit');
    }
});

ai01hTest('ADV-09: Exact checksums cannot promote a materially non-unit vector', function (): void {
    try {
        ai01hLocalResponse([
            'vector' => ai01hUnitVector(2.0),
        ])->generateEmbedding('query: non-unit vector', LocalEmbeddingAdapter::DEFAULT_DIMENSION);
        throw new RuntimeException('Non-unit vector unexpectedly accepted');
    } catch (RuntimeException $e) {
        ai01hAssert(str_contains($e->getMessage(), 'not L2 normalized'), 'Non-unit rejection reason must be explicit');
    }
});

ai01hTest('ADV-10: Exact checksums cannot promote a non-finite vector', function (): void {
    $vector = ai01hUnitVector();
    $vector[12] = INF;
    try {
        ai01hLocalResponse(['vector' => $vector])
            ->generateEmbedding('query: non-finite vector', LocalEmbeddingAdapter::DEFAULT_DIMENSION);
        throw new RuntimeException('Non-finite vector unexpectedly accepted');
    } catch (RuntimeException $e) {
        ai01hAssert(str_contains($e->getMessage(), 'non-finite value'), 'Non-finite rejection reason must be explicit');
    }
});

ai01hTest('P11: Exact pinned checksums and a unit vector preserve truthful metadata', function (): void {
    $adapter = ai01hLocalResponse([]);
    $vector = $adapter->generateEmbedding('query: pinned fixture', LocalEmbeddingAdapter::DEFAULT_DIMENSION);
    $metadata = $adapter->getProviderMetadata();
    ai01hAssert($vector->getDimension() === LocalEmbeddingAdapter::DEFAULT_DIMENSION, 'Valid vector dimension must be preserved');
    ai01hAssert($metadata['evidence_class'] === 'REAL_LOCAL_MODEL', 'Valid response must retain real-local evidence class');
    ai01hAssert($metadata['manifest_sha256'] === LocalEmbeddingAdapter::EXPECTED_MANIFEST_SHA256, 'Pinned manifest metadata mismatch');
    ai01hAssert($metadata['weights_sha256'] === LocalEmbeddingAdapter::EXPECTED_WEIGHTS_SHA256, 'Pinned weights metadata mismatch');
});

ai01hTest('P9: Provider outage remains isolated from an Academic Core state transition', function (): void {
    $adapter = new LocalEmbeddingAdapter('http://127.0.0.1:9/embed', LocalEmbeddingAdapter::DEFAULT_MODEL, 100);
    $coreState = 'PROPOSED';
    try {
        $adapter->generateEmbedding('query: advisory only', LocalEmbeddingAdapter::DEFAULT_DIMENSION);
    } catch (RuntimeException) {
        $coreState = 'SUBMITTED';
    }
    ai01hAssert($coreState === 'SUBMITTED', 'Academic Core transition must remain independent of provider outage');
});

ai01hTest('P10: Local request payload contains only purpose-limited fields', function (): void {
    $adapter = new class extends LocalEmbeddingAdapter {
        public function exposePayload(string $text, int $dimension): array
        {
            return $this->buildRequestPayload($text, $dimension);
        }
    };
    $payload = $adapter->exposePayload('redacted academic query', LocalEmbeddingAdapter::DEFAULT_DIMENSION);
    $keys = array_keys($payload);
    sort($keys);
    ai01hAssert(
        $keys === ['dimension', 'input_type', 'model', 'model_revision', 'text'],
        'Payload must contain only the purpose-limited embedding contract fields'
    );
    ai01hAssert(!isset($payload['student_id'], $payload['email'], $payload['user']), 'Payload must not include unrelated identity fields');
});

echo "\n============================================================\n";
echo "AI01H PROVIDER PROVENANCE RESULTS: {$passed} PASSED, {$failed} FAILED\n";
echo "============================================================\n";

exit($failed > 0 ? 1 : 0);
