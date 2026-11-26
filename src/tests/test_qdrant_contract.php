<?php

declare(strict_types=1);

/**
 * test_qdrant_contract.php — Targeted Test Suite for Qdrant Collection Contract & Dimension Validation
 * 
 * Verifies Section 13:
 * 1. Collection creation enforces dimension and distance metric
 * 2. Idempotent ensureCollection with identical dimension succeeds
 * 3. Incompatible dimension on existing collection fails safely (returns false)
 * 4. Incompatible vector dimensions in indexPoint fail safely (returns false, no corrupt fallback)
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Port/VectorSearchPortInterface.php';
require_once __DIR__ . '/../modules/Intelligence/Infrastructure/Adapter/QdrantVectorSearchAdapter.php';

use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\QdrantVectorSearchAdapter;

$passed = 0;
$failed = 0;

function qcTest(string $name, callable $fn): void {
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

function qcAssert(bool $condition, string $msg): void {
    if (!$condition) {
        throw new \RuntimeException($msg);
    }
}

echo "============================================================\n";
echo " SMART-THESIS: QDRANT COLLECTION CONTRACT SUITE\n";
echo "============================================================\n\n";

$host = getenv('QDRANT_HOST') ?: 'smart_qdrant';
$port = getenv('QDRANT_PORT') ?: '6333';
$adapter = new QdrantVectorSearchAdapter("http://{$host}:{$port}", 3000);

if (!$adapter->isHealthy()) {
    // If running outside Docker, try localhost
    $adapter = new QdrantVectorSearchAdapter("http://127.0.0.1:6333", 3000);
}

if (!$adapter->isHealthy()) {
    echo "  [BLOCKED_OPTIONAL] Qdrant service offline\n";
    exit(78);
}

$testCol = 'test-contract-' . getmypid() . '-' . time();

qcTest("QCONT-01: ensureCollection creates collection with specified dimension", function () use ($adapter, $testCol): void {
    $ok = $adapter->ensureCollection($testCol, 768, 'Cosine');
    qcAssert($ok === true, "Creation of 768d collection must succeed");
});

qcTest("QCONT-02: ensureCollection is idempotent for identical dimension", function () use ($adapter, $testCol): void {
    $ok = $adapter->ensureCollection($testCol, 768, 'Cosine');
    qcAssert($ok === true, "Idempotent call with identical 768d dimension must return true");
});

qcTest("QCONT-03: ensureCollection fails safely on dimension collision", function () use ($adapter, $testCol): void {
    // Attempt to ensure the 768d collection as 1536d
    $ok = $adapter->ensureCollection($testCol, 1536, 'Cosine');
    qcAssert($ok === false, "Calling ensureCollection with differing dimension (1536 vs 768) must return false");
});

qcTest("QCONT-04: indexPoint rejects incompatible vector dimension without corrupted fallback", function () use ($adapter, $testCol): void {
    $badVector = array_fill(0, 1536, 0.05);
    $ok = $adapter->indexPoint($testCol, "test_bad_point", $badVector, ['label' => 'incompatible']);
    qcAssert($ok === false, "Index point with 1536d into 768d collection must return false");

    // Search must not find the point
    $queryVec = array_fill(0, 768, 0.01);
    $results = $adapter->searchSimilar($testCol, $queryVec, 5);
    qcAssert(count($results) === 0, "Collection must remain uncorrupted by incompatible vector");
});

// Teardown
$chDel = curl_init("http://{$host}:{$port}/collections/{$testCol}");
curl_setopt($chDel, CURLOPT_CUSTOMREQUEST, 'DELETE');
curl_setopt($chDel, CURLOPT_RETURNTRANSFER, true);
curl_exec($chDel);
curl_close($chDel);

echo "\n============================================================\n";
echo "QDRANT CONTRACT RESULTS: {$passed} PASSED, {$failed} FAILED\n";
echo "============================================================\n";

if ($failed > 0) {
    exit(1);
}
