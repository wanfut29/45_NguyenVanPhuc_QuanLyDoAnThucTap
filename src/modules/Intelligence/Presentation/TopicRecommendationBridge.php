<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Presentation;

use PDO;
use SmartThesis\Modules\Identity\Domain\UserIdentity;
use SmartThesis\Modules\Intelligence\Application\RecommendTopicsForStudent;
use SmartThesis\Modules\Intelligence\Application\RetrieveRelevantTopics;
use SmartThesis\Modules\Intelligence\Domain\Model\RetrievalMode;
use SmartThesis\Modules\Intelligence\Domain\Port\StudentConstraintSourceInterface;
use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\DefaultSemanticProvider;
use SmartThesis\Modules\Intelligence\Infrastructure\Lexical\Bm25TopicSearchIndex;
use SmartThesis\Modules\Intelligence\Infrastructure\Lexical\TfIdfTopicSearchIndex;
use SmartThesis\Modules\Intelligence\Infrastructure\Persistence\SqlAuthorizedTopicCandidateSource;
use SmartThesis\Modules\Intelligence\Infrastructure\Persistence\SqlStudentConstraintSource;

/**
 * TopicRecommendationBridge — Presentation Facade for Constraint-Aware Topic Recommendation.
 */
class TopicRecommendationBridge
{
    private RecommendTopicsForStudent $useCase;

    public function __construct(
        ?RecommendTopicsForStudent $useCase = null,
        ?StudentConstraintSourceInterface $constraintSource = null,
        ?RetrieveRelevantTopics $retrievalUseCase = null,
        ?PDO $pdo = null
    ) {
        if ($useCase !== null) {
            $this->useCase = $useCase;
            return;
        }

        $source = new SqlAuthorizedTopicCandidateSource($pdo);
        $bm25 = new Bm25TopicSearchIndex();
        $tfidf = new TfIdfTopicSearchIndex();
        $semantic = new DefaultSemanticProvider(pdo: $pdo);

        $retrieval = $retrievalUseCase ?? new RetrieveRelevantTopics(
            $source,
            $bm25,
            $tfidf,
            $semantic,
            documentEmbedding: $semantic instanceof DefaultSemanticProvider ? $semantic->embedTopic(...) : null
        );

        $constraints = $constraintSource ?? new SqlStudentConstraintSource($pdo);

        $this->useCase = new RecommendTopicsForStudent($retrieval, $constraints);
    }

    /**
     * @param UserIdentity $actor
     * @param int $targetStudentId
     * @param string $queryText
     * @param array<string, mixed> $filters
     * @param int $limit
     * @param string $preferredMode
     * @return array{
     *   student: array<string, mixed>,
     *   recommendations: array<int, array<string, mixed>>,
     *   provenance: array<string, mixed>
     * }
     */
    public function recommendTopics(
        UserIdentity $actor,
        int $targetStudentId,
        string $queryText = '',
        array $filters = [],
        int $limit = 5,
        string $preferredMode = RetrievalMode::LEXICAL_BM25
    ): array {
        return $this->useCase->execute(
            $actor,
            $targetStudentId,
            $queryText,
            $filters,
            $limit,
            $preferredMode
        );
    }
}
