<?php
declare(strict_types=1);

// A missing research arm is intentionally unscheduled at MC-0: exit 77.
// A registered external integration with unavailable runtime is blocked: exit 78.
// Both decisions happen before the selected child suite executes any assertion.
function protocolResearchPreflight(string $filename, string $area = 'ai'): void
{
    $relative = '/research/' . $area . '/results/' . $filename;
    foreach ([dirname(__DIR__, 2) . $relative, '/var/www' . $relative] as $path) {
        if (is_file($path)) return;
    }
    echo "TEST_PROTOCOL_REASON=EMPIRICAL_ARTIFACT_ABSENT\n";
    exit(77);
}

function protocolQdrantPreflight(): void
{
    $explicitHost = getenv('QDRANT_HOST');
    $port = getenv('QDRANT_PORT') ?: '6333';
    $candidates = $explicitHost ? [$explicitHost] : ['127.0.0.1', 'qdrant'];

    foreach ($candidates as $host) {
        $curl = curl_init("http://{$host}:{$port}/healthz");
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT_MS => 500,
            CURLOPT_TIMEOUT_MS => 2000,
        ]);
        curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        if ($status === 200) {
            if (!$explicitHost && $host !== '127.0.0.1') {
                putenv("QDRANT_HOST={$host}");
                $_ENV['QDRANT_HOST'] = $host;
            }
            return;
        }
    }

    echo "TEST_PROTOCOL_REASON=QDRANT_NOT_RUNNING\n";
    exit(78);
}

function protocolLocalEmbeddingPreflight(): void
{
    $explicitEndpoint = getenv('LOCAL_EMBEDDING_ENDPOINT');
    $candidates = (is_string($explicitEndpoint) && trim($explicitEndpoint) !== '')
        ? [trim($explicitEndpoint)]
        : ['http://127.0.0.1:8000/embed', 'http://embedding:8000/embed'];

    foreach ($candidates as $embeddingEndpoint) {
        $healthEndpoint = preg_replace('#/embed/?$#', '/health', $embeddingEndpoint);
        if (!is_string($healthEndpoint) || $healthEndpoint === $embeddingEndpoint) {
            if (is_string($explicitEndpoint) && trim($explicitEndpoint) !== '') {
                echo "TEST_PROTOCOL_REASON=LOCAL_EMBEDDING_ENDPOINT_INVALID\n";
                exit(78);
            }
            continue;
        }

        $curl = curl_init($healthEndpoint);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT_MS => 500,
            CURLOPT_TIMEOUT_MS => 3000,
        ]);
        $raw = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;

        if (
            $status === 200
            && is_array($decoded)
            && ($decoded['status'] ?? null) === 'READY'
            && ($decoded['evidence_class'] ?? null) === 'REAL_LOCAL_MODEL'
        ) {
            if (!is_string($explicitEndpoint) || trim($explicitEndpoint) === '') {
                putenv("LOCAL_EMBEDDING_ENDPOINT={$embeddingEndpoint}");
                $_ENV['LOCAL_EMBEDDING_ENDPOINT'] = $embeddingEndpoint;
            }
            return;
        }
    }

    echo "TEST_PROTOCOL_REASON=LOCAL_EMBEDDING_NOT_RUNNING\n";
    exit(78);
}
