<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Application;

use Closure;
use SmartThesis\Modules\Identity\Domain\UserIdentity;
use SmartThesis\Modules\Intelligence\Domain\Model\VectorCollectionPolicy;
use SmartThesis\Modules\Intelligence\Domain\Port\AuthorizedTopicCandidateSourceInterface;
use SmartThesis\Modules\Intelligence\Domain\Port\EmbeddingPortInterface;
use SmartThesis\Modules\Intelligence\Domain\Port\VectorSearchPortInterface;
use Throwable;

/**
 * SyncTopicVectorsToStore — Application use case syncing authorized topics into isolated vector collections.
 *
 * Pure Application layer: interacts exclusively through Domain ports and models.
 */
final class SyncTopicVectorsToStore
{
    public function __construct(
        private readonly AuthorizedTopicCandidateSourceInterface $candidateSource,
        private readonly EmbeddingPortInterface $embeddingPort,
        private readonly VectorSearchPortInterface $vectorPort,
        private readonly ?Closure $textRedactor = null
    ) {}

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function execute(UserIdentity $actor, int $dimension, array $filters = [], bool $dryRun = false): array
    {
        $modelCode = $this->embeddingPort->getModelCode();
        $collection = VectorCollectionPolicy::resolveTopicCollection($modelCode, $dimension);
        VectorCollectionPolicy::assertCompatible($collection, $modelCode, $dimension);

        $candidates = $this->candidateSource->getAuthorizedCandidates($actor, $filters);
        $authorizedCount = count($candidates);

        if ($dryRun) {
            return [
                'status' => 'DRY_RUN',
                'collection' => $collection,
                'model' => $modelCode,
                'dimension' => $dimension,
                'authorized_count' => $authorizedCount,
                'synced' => 0,
                'failed' => 0,
                'vector_store_healthy' => $this->vectorPort->isHealthy(),
                'provider_metadata' => $this->embeddingPort->getProviderMetadata(),
                'errors' => [],
            ];
        }

        if (!$this->vectorPort->isHealthy() || !$this->vectorPort->ensureCollection($collection, $dimension, 'Cosine')) {
            return [
                'status' => 'VECTOR_STORE_UNAVAILABLE',
                'collection' => $collection,
                'model' => $modelCode,
                'dimension' => $dimension,
                'authorized_count' => $authorizedCount,
                'synced' => 0,
                'failed' => $authorizedCount,
                'vector_store_healthy' => false,
                'provider_metadata' => $this->embeddingPort->getProviderMetadata(),
                'errors' => ['Qdrant service offline or incompatible collection dimension'],
            ];
        }

        $synced = 0;
        $failed = 0;
        $errors = [];

        foreach ($candidates as $topic) {
            $topicId = $topic->getTopicId();
            try {
                $text = $topic->toNormalizedText();
                if ($this->textRedactor !== null) {
                    $text = (string)($this->textRedactor)($text, $topic);
                }

                $vector = method_exists($this->embeddingPort, 'generatePassageEmbedding')
                    ? $this->embeddingPort->generatePassageEmbedding($text, $dimension)
                    : $this->embeddingPort->generateEmbedding($text, $dimension);

                if ($vector->getDimension() !== $dimension || $vector->getModelCode() !== $modelCode) {
                    $failed++;
                    $errors[] = "topic_{$topicId}:EMBEDDING_MODEL_OR_DIMENSION_MISMATCH";
                    continue;
                }

                $pointId = VectorCollectionPolicy::pointUuid($topicId, $modelCode, $dimension);
                $ok = $this->vectorPort->indexPoint(
                    $collection,
                    $pointId,
                    $vector->getValues(),
                    [
                        'topic_id' => $topicId,
                        'type' => $topic->getType(),
                        'model' => $modelCode,
                        'dimension' => $dimension,
                        'content_hash' => VectorCollectionPolicy::contentHash($text),
                    ]
                );

                if ($ok) {
                    $synced++;
                } else {
                    $failed++;
                    $errors[] = "topic_{$topicId}:VECTOR_INDEX_FAILED";
                }
            } catch (Throwable $e) {
                $failed++;
                $errors[] = "topic_{$topicId}:" . $e->getMessage();
            }
        }

        $status = $failed === 0 ? 'SYNCED' : ($synced > 0 ? 'PARTIAL' : 'FAILED');

        return [
            'status' => $status,
            'collection' => $collection,
            'model' => $modelCode,
            'dimension' => $dimension,
            'authorized_count' => $authorizedCount,
            'synced' => $synced,
            'failed' => $failed,
            'vector_store_healthy' => true,
            'provider_metadata' => $this->embeddingPort->getProviderMetadata(),
            'errors' => $errors,
        ];
    }
}
