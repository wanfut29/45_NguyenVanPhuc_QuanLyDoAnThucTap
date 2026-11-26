<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Infrastructure\Adapter;

use RuntimeException;
use SmartThesis\Modules\Intelligence\Domain\Port\VectorSearchPortInterface;

/**
 * QdrantVectorSearchAdapter — Outbound infrastructure adapter for Qdrant vector database.
 * 
 * Interacts with Qdrant REST API (default http://127.0.0.1:6333 or http://qdrant:6333).
 * Falls back to an in-memory vector store if the standalone Qdrant container is offline,
 * ensuring test isolation without blocking system execution.
 */
class QdrantVectorSearchAdapter implements VectorSearchPortInterface
{
    private string $baseUrl;
    private int $timeoutMs;
    private string $fallbackPolicy; // 'none' (default) or 'memory'
    private bool $degradedMode = false;
    private array $inMemoryStore = []; // collection => [point_id => ['vector' => [], 'payload' => []]]

    public function __construct(
        string $baseUrl = 'http://127.0.0.1:6333',
        int $timeoutMs = 2000,
        ?string $fallbackPolicy = null
    ) {
        $envHost = getenv('QDRANT_HOST') ?: '127.0.0.1';
        $envPort = getenv('QDRANT_PORT') ?: '6333';
        if (!getenv('QDRANT_HOST') && $baseUrl === 'http://127.0.0.1:6333') {
            $local = @fsockopen('127.0.0.1', (int)$envPort, $errno, $errstr, 0.15);
            if ($local !== false) {
                fclose($local);
            } else {
                $docker = @fsockopen('qdrant', (int)$envPort, $errno, $errstr, 0.25);
                if ($docker !== false) {
                    fclose($docker);
                    $envHost = 'qdrant';
                }
            }
        }
        $defaultUrl = "http://{$envHost}:{$envPort}";

        $this->baseUrl = rtrim($baseUrl !== 'http://127.0.0.1:6333' ? $baseUrl : $defaultUrl, '/');
        $this->timeoutMs = $timeoutMs;
        $this->fallbackPolicy = $fallbackPolicy ?? (getenv('AI_VECTOR_FALLBACK') ?: 'none');
    }

    public function isDegraded(): bool
    {
        return $this->degradedMode;
    }

    public function getFallbackPolicy(): string
    {
        return $this->fallbackPolicy;
    }

    public function getBaseUrl(): string
    {
        return $this->baseUrl;
    }

    public function ensureCollection(string $collectionName, int $dimension, string $distance = 'Cosine'): bool
    {
        $url = "{$this->baseUrl}/collections/{$collectionName}";

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT_MS     => $this->timeoutMs,
            CURLOPT_CONNECTTIMEOUT_MS => min($this->timeoutMs, 500),
        ]);
        $res = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200) {
            $data = json_decode((string)$res, true);
            $vecConfig = $data['result']['config']['params']['vectors'] ?? null;
            $existingDim = is_array($vecConfig) ? ($vecConfig['size'] ?? ($vecConfig['default']['size'] ?? null)) : null;
            if ($existingDim !== null && (int)$existingDim !== $dimension) {
                // Dimension mismatch on existing collection! Fail safely (do not overwrite or accept incompatible dimension)
                error_log(sprintf("Qdrant dimension collision for collection '%s': existing %d vs requested %d", $collectionName, $existingDim, $dimension));
                return false;
            }
            return true;
        }

        // Collection does not exist or service down; try to create
        $payload = [
            'vectors' => [
                'size'     => $dimension,
                'distance' => $distance
            ]
        ];

        $chCreate = curl_init($url);
        curl_setopt_array($chCreate, [
            CURLOPT_CUSTOMREQUEST  => 'PUT',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_TIMEOUT_MS     => $this->timeoutMs,
            CURLOPT_CONNECTTIMEOUT_MS => min($this->timeoutMs, 500),
        ]);
        $createRes = curl_exec($chCreate);
        $createCode = curl_getinfo($chCreate, CURLINFO_HTTP_CODE);
        curl_close($chCreate);

        if ($createCode === 200) {
            return true;
        }

        // Qdrant service is unreachable or returned error
        $this->degradedMode = true;
        if ($this->fallbackPolicy === 'memory') {
            if (!isset($this->inMemoryStore[$collectionName])) {
                $this->inMemoryStore[$collectionName] = [];
            }
            return true;
        }

        return false;
    }

    private function normalizePointId(string $id): int|string
    {
        if (ctype_digit((string)$id)) {
            return (int)$id;
        }
        if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $id)) {
            return $id;
        }
        $h = md5((string)$id);
        return sprintf(
            '%08s-%04s-4%03s-%04x-%012s',
            substr($h, 0, 8),
            substr($h, 8, 4),
            substr($h, 13, 3),
            hexdec(substr($h, 16, 4)) & 0x3fff | 0x8000,
            substr($h, 20, 12)
        );
    }

    public function indexPoint(string $collectionName, string $pointId, array $vector, array $payload = []): bool
    {
        $url = "{$this->baseUrl}/collections/{$collectionName}/points?wait=true";
        $normalizedId = $this->normalizePointId($pointId);
        $payloadWithOrig = $payload;
        $payloadWithOrig['_original_id'] = $pointId;

        $body = [
            'points' => [
                [
                    'id'      => $normalizedId,
                    'vector'  => $vector,
                    'payload' => $payloadWithOrig
                ]
            ]
        ];

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => 'PUT',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => json_encode($body),
            CURLOPT_TIMEOUT_MS     => $this->timeoutMs,
            CURLOPT_CONNECTTIMEOUT_MS => min($this->timeoutMs, 500),
        ]);
        $res = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200) {
            return true;
        }

        // Dimension mismatch or malformed request rejected by Qdrant (HTTP 400).
        // Must fail safely; do NOT store invalid vectors in in-memory fallback.
        if ($httpCode === 400) {
            error_log(sprintf("Qdrant indexPoint rejected with HTTP 400 (Dimension Mismatch) for collection '%s'", $collectionName));
            return false;
        }

        // In-memory fallback only for infrastructure failure (timeout, 5xx, offline)
        $this->degradedMode = true;
        if ($this->fallbackPolicy === 'memory') {
            if (!isset($this->inMemoryStore[$collectionName])) {
                $this->inMemoryStore[$collectionName] = [];
            }
            $this->inMemoryStore[$collectionName][$pointId] = [
                'vector'  => $vector,
                'payload' => $payload
            ];
            return true;
        }

        return false;
    }

    public function searchSimilar(string $collectionName, array $queryVector, int $limit = 5, float $minScore = 0.0): array
    {
        $url = "{$this->baseUrl}/collections/{$collectionName}/points/search";
        $body = [
            'vector'          => $queryVector,
            'limit'           => $limit,
            'score_threshold' => $minScore,
            'with_payload'    => true
        ];

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => json_encode($body),
            CURLOPT_TIMEOUT_MS     => $this->timeoutMs,
            CURLOPT_CONNECTTIMEOUT_MS => min($this->timeoutMs, 500),
        ]);
        $res = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200 && $res !== false) {
            $data = json_decode($res, true);
            if (isset($data['result']) && is_array($data['result'])) {
                $matches = [];
                foreach ($data['result'] as $row) {
                    $origId = (string)($row['payload']['_original_id'] ?? $row['id'] ?? '');
                    $cleanPayload = (array)($row['payload'] ?? []);
                    unset($cleanPayload['_original_id']);

                    $matches[] = [
                        'point_id' => $origId,
                        'score'    => (float)($row['score'] ?? 0.0),
                        'payload'  => $cleanPayload,
                    ];
                }
                return $matches;
            }
        }

        if ($httpCode === 400) {
            error_log(sprintf("Qdrant searchSimilar rejected with HTTP 400 (Dimension Mismatch) for collection '%s'", $collectionName));
            return [];
        }

        // In-memory fallback search only on infrastructure failure
        $this->degradedMode = true;
        if ($this->fallbackPolicy === 'memory') {
            return $this->searchInMemory($collectionName, $queryVector, $limit, $minScore);
        }

        return [];
    }

    public function deletePoint(string $collectionName, string $pointId): bool
    {
        $url = "{$this->baseUrl}/collections/{$collectionName}/points/delete?wait=true";
        $normalizedId = $this->normalizePointId($pointId);
        $body = ['points' => [$normalizedId]];

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => json_encode($body),
            CURLOPT_TIMEOUT_MS     => $this->timeoutMs,
            CURLOPT_CONNECTTIMEOUT_MS => min($this->timeoutMs, 500),
        ]);
        $res = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200) {
            return true;
        }

        // In-memory fallback
        $this->degradedMode = true;
        if ($this->fallbackPolicy === 'memory') {
            if (isset($this->inMemoryStore[$collectionName][$pointId])) {
                unset($this->inMemoryStore[$collectionName][$pointId]);
            }
            return true;
        }

        return false;
    }

    public function isHealthy(): bool
    {
        $url = "{$this->baseUrl}/healthz";
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT_MS     => 500,
            CURLOPT_CONNECTTIMEOUT_MS => 300,
        ]);
        curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return $code === 200;
    }

    private function searchInMemory(string $collectionName, array $queryVector, int $limit, float $minScore): array
    {
        $collection = $this->inMemoryStore[$collectionName] ?? [];
        if (empty($collection)) {
            return [];
        }

        $scored = [];
        foreach ($collection as $pointId => $data) {
            $vec = $data['vector'];
            $sim = $this->calculateCosine($queryVector, $vec);
            if ($sim >= $minScore) {
                $scored[] = [
                    'point_id' => (string)$pointId,
                    'score'    => (float)$sim,
                    'payload'  => (array)$data['payload'],
                ];
            }
        }

        usort($scored, fn($a, $b) => $b['score'] <=> $a['score']);
        return array_slice($scored, 0, $limit);
    }

    private function calculateCosine(array $a, array $b): float
    {
        $dot = 0.0;
        $normA = 0.0;
        $normB = 0.0;
        $len = min(count($a), count($b));
        for ($i = 0; $i < $len; $i++) {
            $dot += $a[$i] * $b[$i];
            $normA += $a[$i] * $a[$i];
            $normB += $b[$i] * $b[$i];
        }
        $denom = sqrt($normA) * sqrt($normB);
        return $denom > 0 ? ($dot / $denom) : 0.0;
    }
}
