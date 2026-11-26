<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require_once __DIR__ . '/DataRCampaignToolkit.php';

$options = getopt('', ['command:', 'input:', 'output:', 'k:', 'pepper:']);
$command = (string)($options['command'] ?? 'status');
$repoRoot = dirname(__DIR__, 2);
$manifestPath = $repoRoot . '/research/ai/DATA_R_MANIFEST.json';

if ($command === 'status') {
    if (!is_file($manifestPath)) {
        fwrite(STDERR, "DATA_R_MANIFEST_MISSING\n");
        exit(1);
    }
    $manifest = json_decode((string)file_get_contents($manifestPath), true, 64, JSON_THROW_ON_ERROR);
    echo json_encode([
        'dataset_id' => $manifest['dataset_id'] ?? null,
        'version' => $manifest['version'] ?? null,
        'status' => $manifest['status'] ?? 'UNKNOWN',
        'current_real_records' => (int)($manifest['source_count']['current_real_records'] ?? 0),
        'target_corpus_documents' => (int)($manifest['source_count']['target_corpus_documents'] ?? 0),
        'target_evaluation_queries' => (int)($manifest['source_count']['target_evaluation_queries'] ?? 0),
        'campaign_toolkit_ready' => true,
        'e4_claims_permitted' => false,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
    exit(0);
}

$toolkit = new DataRCampaignToolkit();

try {
    $inputFile = (string)($options['input'] ?? '');
    if ($inputFile === '' || !is_file($inputFile)) {
        throw new InvalidArgumentException('VALID_INPUT_JSON_REQUIRED');
    }
    $payload = json_decode((string)file_get_contents($inputFile), true, 128, JSON_THROW_ON_ERROR);
    if (!is_array($payload)) {
        throw new InvalidArgumentException('INVALID_JSON_PAYLOAD');
    }

    if ($command === 'prepare-export') {
        $pepper = (string)($options['pepper'] ?? (getenv('DATA_R_HMAC_PEPPER') ?: ''));
        $records = $payload['records'] ?? $payload;
        $config = is_array($payload['config'] ?? null) ? $payload['config'] : [];
        $result = $toolkit->prepareCampaignPackage($records, $config, $pepper);
    } elseif ($command === 'validate-annotations') {
        $ratings = $payload['ratings'] ?? $payload;
        $result = $toolkit->validateAndAggregateAnnotations($ratings);
    } elseif ($command === 'evaluate-qrels') {
        $k = max(1, (int)($options['k'] ?? 5));
        $qrels = $payload['qrels_payload'] ?? $payload;
        $rankings = $payload['rankings'] ?? [];
        $result = $toolkit->evaluateVerifiedQrels($qrels, $rankings, $k);
    } else {
        fwrite(STDERR, "UNKNOWN_COMMAND\n");
        exit(64);
    }

    $json = json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
    if (!empty($options['output'])) {
        file_put_contents((string)$options['output'], $json);
    }
    echo $json;
    exit(0);
} catch (Throwable $e) {
    echo json_encode(['status' => 'ERROR', 'error' => $e->getMessage()], JSON_THROW_ON_ERROR) . "\n";
    exit($e instanceof DomainException ? 77 : 1);
}
