<?php

declare(strict_types=1);

use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\LocalEmbeddingAdapter;

/** Uses the existing certified client; no model loader or caller-attested provenance. */
final class CertifiedEmbeddingClient
{
    private LocalEmbeddingAdapter $adapter;
    public function __construct(?LocalEmbeddingAdapter $adapter = null)
    {
        if ($adapter === null) {
            $endpoint = getenv('LOCAL_EMBEDDING_ENDPOINT') ?: 'http://127.0.0.1:8000/embed';
            $url = parse_url($endpoint);
            if (!is_array($url) || ($url['scheme'] ?? '') !== 'http'
                || !in_array($url['host'] ?? '', ['127.0.0.1', 'localhost', '[::1]', 'embedding', 'smart_embedding'], true)
                || isset($url['user']) || isset($url['pass']) || isset($url['query']) || isset($url['fragment'])
                || ($url['path'] ?? '') !== '/embed') {
                throw new RuntimeException('Certified runner requires a local embedding service endpoint.');
            }
            $adapter = new LocalEmbeddingAdapter($endpoint, LocalEmbeddingAdapter::DEFAULT_MODEL, 30000);
        }
        $this->adapter = $adapter;
    }
    public function embed(string $text, string $inputType): array
    {
        if (!in_array($inputType, ['query', 'passage'], true)) {
            throw new InvalidArgumentException('Unknown embedding input type.');
        }
        $clean = trim($text);
        if (preg_match('/^(?:query: |passage: ){2}/', $clean)
            || (preg_match('/^(query|passage): /', $clean, $m) && $m[1] !== $inputType)) {
            throw new InvalidArgumentException('Duplicate or conflicting query/passage prefix.');
        }
        // The certified sidecar applies the matching prefix once. Never prepend here.
        $vector = $inputType === 'query'
            ? $this->adapter->generateQueryEmbedding($clean)
            : $this->adapter->generatePassageEmbedding($clean);
        self::validateMetadata($this->adapter->getProviderMetadata(), $inputType);
        if ($vector->getModelCode() !== LocalEmbeddingAdapter::DEFAULT_MODEL) {
            throw new RuntimeException('Embedding value-object model mismatch.');
        }
        return self::validateVector($vector->getValues());
    }
    public function metadata(): array { return $this->adapter->getProviderMetadata(); }
    public static function validateMetadata(array $meta, string $inputType): void
    {
        $expected = [
            'provider_id' => LocalEmbeddingAdapter::PROVIDER,
            'model_id' => LocalEmbeddingAdapter::DEFAULT_MODEL,
            'model_revision' => LocalEmbeddingAdapter::DEFAULT_MODEL_REVISION,
            'dimension' => LocalEmbeddingAdapter::DEFAULT_DIMENSION,
            'evidence_class' => 'REAL_LOCAL_MODEL', 'availability' => true,
            'fallback_mode' => 'NONE', 'pooling' => 'mean', 'normalized' => true,
            'max_tokens' => 512, 'runtime_device' => 'cpu', 'runtime_dtype' => 'float32',
            'offline_inference' => true,
            'manifest_sha256' => LocalEmbeddingAdapter::EXPECTED_MANIFEST_SHA256,
            'weights_sha256' => LocalEmbeddingAdapter::EXPECTED_WEIGHTS_SHA256,
            'input_type' => $inputType,
        ];
        foreach ($expected as $key => $value) {
            if (!array_key_exists($key, $meta) || $meta[$key] !== $value) {
                throw new RuntimeException('Certified embedding contract mismatch: ' . $key);
            }
        }
    }
    public static function validateVector(array $values): array
    {
        if (count($values) !== LocalEmbeddingAdapter::DEFAULT_DIMENSION) {
            throw new RuntimeException('Certified embedding requires dimension 384.');
        }
        $sum = 0.0;
        foreach ($values as $v) {
            if ((!is_float($v) && !is_int($v)) || !is_finite((float)$v)) {
                throw new RuntimeException('Embedding contains a non-finite or non-numeric value.');
            }
            $sum += $v * $v;
        }
        if (!is_finite($sum) || abs(sqrt($sum) - 1.0) > LocalEmbeddingAdapter::NORMALIZATION_TOLERANCE) {
            throw new RuntimeException('Embedding must be a finite L2 unit vector.');
        }
        return $values;
    }
}
