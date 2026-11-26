<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Infrastructure\Adapter;

use InvalidArgumentException;
use RuntimeException;
use SmartThesis\Modules\Intelligence\Domain\Model\EmbeddingVector;
use SmartThesis\Modules\Intelligence\Domain\Port\EmbeddingPortInterface;

/**
 * Adapter for a real local embedding sidecar.
 *
 * The sidecar must return explicit provenance. An outage, malformed response,
 * model mismatch, simulated response, or dimension mismatch fails closed.
 * This adapter never manufactures a replacement vector.
 */
class LocalEmbeddingAdapter implements EmbeddingPortInterface
{
    public const DEFAULT_MODEL = 'intfloat/multilingual-e5-small';
    public const DEFAULT_MODEL_REVISION = 'fd1525a9fd15316a2d503bf26ab031a61d056e98';
    public const DEFAULT_DIMENSION = 384;
    public const MAX_TOKENS = 512;
    public const PROVIDER = 'local_embedding_sidecar';
    public const EXPECTED_MANIFEST_SHA256 = 'f42861d50ad2ebd9923532e941e9498dd1b8b1d3510db4f6fef2219dbaa60b72';
    public const EXPECTED_WEIGHTS_SHA256 = '1a55775f53449dac10a2bcbc312469fac40b96d53198c407081a831f81c98477';
    public const NORMALIZATION_TOLERANCE = 1.0e-5;

    private string $endpointUrl;
    private string $modelCode;
    private string $modelRevision;
    private int $timeoutMs;
    private int $nativeDimension;
    private string $currentInputType = 'query';
    private ?string $lastManifestSha256 = null;
    private ?string $lastWeightsSha256 = null;

    /** @var array<string, bool|int|string|null> */
    private array $providerMetadata;

    public function __construct(
        ?string $endpointUrl = null,
        string $modelCode = self::DEFAULT_MODEL,
        int $timeoutMs = 10000,
        int $nativeDimension = self::DEFAULT_DIMENSION,
        string $modelRevision = self::DEFAULT_MODEL_REVISION
    ) {
        if ($endpointUrl === null) {
            $envEndpoint = getenv('LOCAL_EMBEDDING_ENDPOINT');
            if (is_string($envEndpoint) && trim($envEndpoint) !== '') {
                $endpointUrl = $envEndpoint;
            } else {
                $host = '127.0.0.1';
                $local = @fsockopen('127.0.0.1', 8000, $errno, $errstr, 0.15);
                if ($local !== false) {
                    fclose($local);
                } else {
                    $docker = @fsockopen('embedding', 8000, $errno, $errstr, 0.25);
                    if ($docker !== false) {
                        fclose($docker);
                        $host = 'embedding';
                    }
                }
                $endpointUrl = "http://{$host}:8000/embed";
            }
        }
        if (trim($endpointUrl) === '') {
            throw new InvalidArgumentException('Local embedding endpoint cannot be empty.');
        }
        if (trim($modelCode) === '') {
            throw new InvalidArgumentException('Local embedding model identifier cannot be empty.');
        }
        if (!preg_match('/^[a-f0-9]{40}$/', $modelRevision)) {
            throw new InvalidArgumentException('Local embedding model revision must be a full 40-character commit SHA.');
        }
        if ($timeoutMs <= 0 || $nativeDimension <= 0) {
            throw new InvalidArgumentException('Timeout and native dimension must be positive.');
        }

        $this->endpointUrl = $endpointUrl;
        $this->modelCode = $modelCode;
        $this->modelRevision = $modelRevision;
        $this->timeoutMs = $timeoutMs;
        $this->nativeDimension = $nativeDimension;
        $this->providerMetadata = [
            'provider_id' => self::PROVIDER,
            'model_id' => $this->modelCode,
            'model_revision' => $this->modelRevision,
            'dimension' => $this->nativeDimension,
            'evidence_class' => 'UNVERIFIED',
            'availability' => false,
            'fallback_mode' => 'NONE',
            'pooling' => 'mean',
            'normalized' => true,
            'max_tokens' => self::MAX_TOKENS,
            'runtime_device' => 'cpu',
            'runtime_dtype' => 'float32',
            'offline_inference' => true,
            'manifest_sha256' => null,
            'weights_sha256' => null,
            'input_type' => null,
            'failure_reason' => null,
        ];
    }

    public function getModelCode(): string
    {
        return $this->modelCode;
    }

    public function getProviderName(): string
    {
        return self::PROVIDER;
    }

    public function getModelRevision(): string
    {
        return $this->modelRevision;
    }

    public function getProviderMetadata(): array
    {
        return $this->providerMetadata;
    }

    public function generateEmbedding(string $text, int $dimension = self::DEFAULT_DIMENSION): EmbeddingVector
    {
        return $this->generateQueryEmbedding($text, $dimension);
    }

    public function generateQueryEmbedding(string $text, int $dimension = self::DEFAULT_DIMENSION): EmbeddingVector
    {
        return $this->generateTypedEmbedding($text, 'query', $dimension);
    }

    public function generatePassageEmbedding(string $text, int $dimension = self::DEFAULT_DIMENSION): EmbeddingVector
    {
        return $this->generateTypedEmbedding($text, 'passage', $dimension);
    }

    private function generateTypedEmbedding(string $text, string $inputType, int $dimension): EmbeddingVector
    {
        $cleanText = trim($text);
        if ($cleanText === '') {
            throw new InvalidArgumentException('Input text for embedding cannot be empty.');
        }
        if (!in_array($inputType, ['query', 'passage'], true)) {
            throw new InvalidArgumentException('Embedding input type must be query or passage.');
        }
        if ($dimension !== $this->nativeDimension) {
            $this->markUnavailable(sprintf(
                'DIMENSION_MISMATCH: configured model %s produces %d dimensions; requested %d.',
                $this->modelCode,
                $this->nativeDimension,
                $dimension
            ));
            throw new InvalidArgumentException((string)$this->providerMetadata['failure_reason']);
        }

        $this->currentInputType = $inputType;
        try {
            $response = $this->requestLocalService($cleanText, $dimension);
            $values = $this->validateResponse($response, $dimension, $inputType);
        } catch (\Throwable $e) {
            $this->markUnavailable($e->getMessage());
            if ($e instanceof RuntimeException) {
                throw $e;
            }
            throw new RuntimeException('LOCAL_EMBEDDING_UNAVAILABLE: request serialization failed.', 0, $e);
        }

        $this->providerMetadata = [
            'provider_id' => self::PROVIDER,
            'model_id' => $this->modelCode,
            'model_revision' => $this->modelRevision,
            'dimension' => $dimension,
            'evidence_class' => 'REAL_LOCAL_MODEL',
            'availability' => true,
            'fallback_mode' => 'NONE',
            'pooling' => 'mean',
            'normalized' => true,
            'max_tokens' => self::MAX_TOKENS,
            'runtime_device' => 'cpu',
            'runtime_dtype' => 'float32',
            'offline_inference' => true,
            'manifest_sha256' => $this->lastManifestSha256,
            'weights_sha256' => $this->lastWeightsSha256,
            'input_type' => $inputType,
            'failure_reason' => null,
        ];

        return new EmbeddingVector($values, $dimension, $this->modelCode);
    }

    public function generateBatchEmbeddings(array $texts, int $dimension = self::DEFAULT_DIMENSION): array
    {
        $vectors = [];
        foreach ($texts as $text) {
            $vectors[] = $this->generateQueryEmbedding((string)$text, $dimension);
        }

        return $vectors;
    }

    /** @return array<string, mixed> */
    protected function requestLocalService(string $text, int $dimension): array
    {
        $ch = curl_init($this->endpointUrl);
        if ($ch === false) {
            throw new RuntimeException('LOCAL_EMBEDDING_UNAVAILABLE: unable to initialize local provider request.');
        }

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode($this->buildRequestPayload($text, $dimension), JSON_THROW_ON_ERROR),
            CURLOPT_TIMEOUT_MS => $this->timeoutMs,
            CURLOPT_CONNECTTIMEOUT_MS => min($this->timeoutMs, 500),
        ]);

        $raw = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            throw new RuntimeException('LOCAL_EMBEDDING_UNAVAILABLE: ' . ($curlError !== '' ? $curlError : 'request failed.'));
        }
        if ($httpCode !== 200) {
            throw new RuntimeException("LOCAL_EMBEDDING_UNAVAILABLE: sidecar returned HTTP {$httpCode}.");
        }

        try {
            $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new RuntimeException('LOCAL_EMBEDDING_UNAVAILABLE: malformed JSON response.', 0, $e);
        }
        if (!is_array($decoded)) {
            throw new RuntimeException('LOCAL_EMBEDDING_UNAVAILABLE: response must be a JSON object.');
        }

        return $decoded;
    }

    /**
     * @return array{text: string, dimension: int, model: string, model_revision: string, input_type: string}
     */
    protected function buildRequestPayload(string $text, int $dimension): array
    {
        return [
            'text' => $text,
            'dimension' => $dimension,
            'model' => $this->modelCode,
            'model_revision' => $this->modelRevision,
            'input_type' => $this->currentInputType,
        ];
    }

    /**
     * @param array<string, mixed> $response
     * @return float[]
     */
    private function validateResponse(array $response, int $dimension, string $inputType): array
    {
        $provider = $response['provider'] ?? null;
        $model = $response['model'] ?? null;
        $modelRevision = $response['model_revision'] ?? null;
        $reportedDimension = $response['dimension'] ?? null;
        $evidenceClass = $response['evidence_class'] ?? null;
        $fallbackMode = $response['fallback_mode'] ?? null;
        $pooling = $response['pooling'] ?? null;
        $normalized = $response['normalized'] ?? null;
        $maxTokens = $response['max_tokens'] ?? null;
        $runtimeDevice = $response['runtime_device'] ?? null;
        $runtimeDtype = $response['runtime_dtype'] ?? null;
        $offlineInference = $response['offline_inference'] ?? null;
        $manifestSha256 = $response['manifest_sha256'] ?? null;
        $weightsSha256 = $response['weights_sha256'] ?? null;
        $reportedInputType = $response['input_type'] ?? null;
        $values = $response['vector'] ?? null;

        if ($provider !== self::PROVIDER) {
            throw new RuntimeException('LOCAL_EMBEDDING_UNAVAILABLE: provider provenance is missing or mismatched.');
        }
        if ($model !== $this->modelCode) {
            throw new RuntimeException('LOCAL_EMBEDDING_UNAVAILABLE: model provenance is missing or mismatched.');
        }
        if ($modelRevision !== $this->modelRevision) {
            throw new RuntimeException('LOCAL_EMBEDDING_UNAVAILABLE: model revision provenance is missing or mismatched.');
        }
        if ($reportedDimension !== $dimension) {
            throw new RuntimeException('LOCAL_EMBEDDING_UNAVAILABLE: reported dimension is missing or mismatched.');
        }
        if ($evidenceClass !== 'REAL_LOCAL_MODEL') {
            throw new RuntimeException('LOCAL_EMBEDDING_UNAVAILABLE: response is not certified as REAL_LOCAL_MODEL.');
        }
        if ($fallbackMode !== 'NONE') {
            throw new RuntimeException('LOCAL_EMBEDDING_UNAVAILABLE: sidecar reported an unsupported fallback mode.');
        }
        if ($pooling !== 'mean' || $normalized !== true || $maxTokens !== self::MAX_TOKENS) {
            throw new RuntimeException('LOCAL_EMBEDDING_UNAVAILABLE: embedding algorithm metadata is mismatched.');
        }
        if ($runtimeDevice !== 'cpu' || $runtimeDtype !== 'float32') {
            throw new RuntimeException('LOCAL_EMBEDDING_UNAVAILABLE: runtime provenance is mismatched.');
        }
        if ($offlineInference !== true) {
            throw new RuntimeException('LOCAL_EMBEDDING_UNAVAILABLE: sidecar did not confirm offline inference.');
        }
        if ($manifestSha256 !== self::EXPECTED_MANIFEST_SHA256) {
            throw new RuntimeException('LOCAL_EMBEDDING_UNAVAILABLE: model manifest checksum is missing or mismatched.');
        }
        if ($weightsSha256 !== self::EXPECTED_WEIGHTS_SHA256) {
            throw new RuntimeException('LOCAL_EMBEDDING_UNAVAILABLE: model weights checksum is missing or mismatched.');
        }
        if ($reportedInputType !== $inputType) {
            throw new RuntimeException('LOCAL_EMBEDDING_UNAVAILABLE: query/passage provenance is mismatched.');
        }
        if (!is_array($values) || count($values) !== $dimension) {
            throw new RuntimeException('LOCAL_EMBEDDING_UNAVAILABLE: vector shape is invalid.');
        }

        $normalized = [];
        $normSquared = 0.0;
        foreach ($values as $value) {
            if (!is_int($value) && !is_float($value)) {
                throw new RuntimeException('LOCAL_EMBEDDING_UNAVAILABLE: vector contains a non-numeric value.');
            }
            $number = (float)$value;
            if (!is_finite($number)) {
                throw new RuntimeException('LOCAL_EMBEDDING_UNAVAILABLE: vector contains a non-finite value.');
            }
            $normalized[] = $number;
            $normSquared += $number * $number;
        }

        if (!is_finite($normSquared)) {
            throw new RuntimeException('LOCAL_EMBEDDING_UNAVAILABLE: vector norm is non-finite.');
        }
        if ($normSquared <= self::NORMALIZATION_TOLERANCE ** 2) {
            throw new RuntimeException('LOCAL_EMBEDDING_UNAVAILABLE: vector norm is zero.');
        }
        $norm = sqrt($normSquared);
        if (abs($norm - 1.0) > self::NORMALIZATION_TOLERANCE) {
            throw new RuntimeException(sprintf(
                'LOCAL_EMBEDDING_UNAVAILABLE: vector is not L2 normalized within tolerance %.1e.',
                self::NORMALIZATION_TOLERANCE
            ));
        }

        $this->lastManifestSha256 = $manifestSha256;
        $this->lastWeightsSha256 = $weightsSha256;

        return $normalized;
    }

    private function markUnavailable(string $reason): void
    {
        $this->providerMetadata = [
            'provider_id' => self::PROVIDER,
            'model_id' => $this->modelCode,
            'model_revision' => $this->modelRevision,
            'dimension' => $this->nativeDimension,
            'evidence_class' => 'UNAVAILABLE',
            'availability' => false,
            'fallback_mode' => 'NONE',
            'pooling' => 'mean',
            'normalized' => true,
            'max_tokens' => self::MAX_TOKENS,
            'runtime_device' => 'cpu',
            'runtime_dtype' => 'float32',
            'offline_inference' => true,
            'manifest_sha256' => $this->lastManifestSha256,
            'weights_sha256' => $this->lastWeightsSha256,
            'input_type' => $this->currentInputType,
            'failure_reason' => $reason,
        ];
    }
}
