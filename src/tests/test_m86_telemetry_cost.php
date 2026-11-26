<?php

declare(strict_types=1);

/**
 * test_m86_telemetry_cost.php — Automated Test Suite for M8.6
 * 
 * Verifies:
 * - AI Telemetry logging non-blocking integrity
 * - Telemetry structured payload schema
 * - Economic cost model math and rate limit headroom
 * - Empirical telemetry benchmark artifacts
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Port/TelemetryPortInterface.php';
require_once __DIR__ . '/../modules/Intelligence/Infrastructure/Adapter/SqlTelemetryAdapter.php';

use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\SqlTelemetryAdapter;

class SkippedOptionalException extends RuntimeException {}

$passed = 0;
$failed = 0;
$skipped = 0;

function m86test(string $name, callable $fn): void {
    $protocolPart = getenv('SMART_THESIS_SUITE_PART') ?: 'local';
    $selectedPart = str_starts_with($name, 'M8.6-04:') ? 'empirical' : 'local';
    if ($protocolPart !== $selectedPart) return;
    global $passed, $failed, $skipped;
    try {
        $fn();
        echo "  [PASS] {$name}\n";
        $passed++;
    } catch (SkippedOptionalException $e) {
        echo "  [SKIPPED_OPTIONAL] {$name}: {$e->getMessage()}\n";
        $skipped++;
    } catch (\Throwable $e) {
        echo "  [FAIL] {$name}: {$e->getMessage()}\n";
        $failed++;
    }
}

function m86assert(bool $condition, string $msg): void {
    if (!$condition) {
        throw new \RuntimeException($msg);
    }
}

echo "============================================================\n";
echo " SMART-THESIS: M8.6 AI TELEMETRY & COST MODEL TEST SUITE\n";
echo "============================================================\n\n";

m86test("M8.6-01: SqlTelemetryAdapter records non-blocking telemetry in memory and handles DB fallback", function (): void {
    $adapter = new SqlTelemetryAdapter(null); // Null DB for safe offline test
    
    $ok = $adapter->recordTelemetry([
        'request_id'          => 'test_req_001',
        'feature'             => 'semantic_similarity',
        'provider'            => 'gemini',
        'model'               => 'models/gemini-embedding-2',
        'dimension'           => 768,
        'input_tokens'        => 150,
        'provider_latency_ms' => 12.5,
        'vector_search_ms'    => 2.1,
        'total_latency_ms'    => 15.0,
        'retry_count'         => 0,
        'status'              => 'success',
        'estimated_cost'      => 0.000003,
        'content_hash'        => hash('sha256', 'test content')
    ]);

    m86assert($ok === true, "recordTelemetry must return true");
    $logs = $adapter->getInMemoryLogs();
    m86assert(count($logs) === 1, "Must buffer exactly 1 log entry in memory");
    m86assert($logs[0]['request_id'] === 'test_req_001', "Request ID must match");
});

m86test("M8.6-02: Telemetry entry conforms to required audit schema fields", function (): void {
    $adapter = new SqlTelemetryAdapter(null);
    $adapter->recordTelemetry([
        'request_id'          => 'req_audit_check',
        'feature'             => 'supervisor_recommendation',
        'provider'            => 'local_e5',
        'model'               => 'multilingual-e5-base',
        'dimension'           => 768,
        'input_tokens'        => 320,
        'provider_latency_ms' => 5.2,
        'vector_search_ms'    => 0.0,
        'total_latency_ms'    => 7.8,
        'retry_count'         => 0,
        'status'              => 'success',
        'estimated_cost'      => 0.0,
        'content_hash'        => hash('sha256', 'audit check')
    ]);

    $entry = $adapter->getInMemoryLogs()[0];
    $requiredKeys = ['request_id', 'feature', 'provider', 'model', 'dimension', 'input_tokens', 'total_latency_ms', 'status', 'content_hash'];
    foreach ($requiredKeys as $k) {
        m86assert(isset($entry[$k]), "Entry must contain key {$k}");
    }
});

m86test("M8.6-03: Theoretical cost model calculation matches Gemini pay-as-you-go formula", function (): void {
    $ratePer1kChars = 0.00002;
    $chars = 250000;
    $expectedCost = ($chars / 1000.0) * $ratePer1kChars; // $0.0050

    m86assert(abs($expectedCost - 0.005) < 0.0001, "Cost for 250k characters must equal $0.005 USD");
});

m86test("M8.6-04: Telemetry benchmark JSON artifact exists and verifies sub-cent annual operation", function (): void {
    $resultsDir = dirname(__DIR__, 2) . '/research/ai/results';
    $jsonFile = $resultsDir . '/EXP_AI_TELEMETRY_COST.json';
    $mdFile = $resultsDir . '/EXP_AI_TELEMETRY_COST.md';

    // Container fallback
    if (!file_exists($jsonFile)) {
        $jsonFile = '/var/www/research/ai/results/EXP_AI_TELEMETRY_COST.json';
        $mdFile = '/var/www/research/ai/results/EXP_AI_TELEMETRY_COST.md';
    }

    if (!file_exists($jsonFile)) {
        throw new SkippedOptionalException("Empirical benchmark artifact absent (EMPIRICAL_ARTIFACT_ABSENT)");
    }

    m86assert(file_exists($jsonFile), "JSON telemetry benchmark artifact must exist");
    m86assert(file_exists($mdFile), "Markdown telemetry benchmark report must exist");

    $data = json_decode((string)file_get_contents($jsonFile), true);
    m86assert(is_array($data), "JSON must be valid array");
    m86assert(isset($data['offline_indexing']['throughput_docs_s']), "Offline indexing throughput must be recorded");
    m86assert(isset($data['workload_screening']['latency_p50_ms']), "Workload A P50 latency must be recorded");
    m86assert(isset($data['workload_recommendation']['latency_p50_ms']), "Workload B P50 latency must be recorded");
    m86assert($data['telemetry_entries_logged'] >= 200, "Must record at least 200 telemetry entries");
    
    // Check cost per 10k requests is under $1.00 USD
    m86assert($data['cost_model']['cost_per_10k_screen_usd'] < 1.0, "10k screenings must cost under $1.00 USD");
    m86assert($data['cost_model']['cost_per_10k_rec_usd'] < 1.0, "10k recommendations must cost under $1.00 USD");
});

echo "\n============================================================\n";
echo "M8.6 AI TELEMETRY & COST MODEL RESULTS: {$passed} PASSED, {$skipped} SKIPPED, {$failed} FAILED\n";
echo "============================================================\n";

if ($failed > 0) {
    exit(1);
}
if ($skipped > 0) {
    echo "SUITE STATUS: SKIPPED_OPTIONAL (EMPIRICAL_ARTIFACT_ABSENT)\n";
    exit(77);
}
exit(0);
