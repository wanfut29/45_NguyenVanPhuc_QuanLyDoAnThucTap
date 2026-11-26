<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Presentation;

use PDO;
use SmartThesis\Modules\Identity\Domain\UserIdentity;
use SmartThesis\Modules\Intelligence\Application\RetrieveRelevantTopics;
use SmartThesis\Modules\Intelligence\Domain\Model\RetrievalMode;
use SmartThesis\Modules\Intelligence\Domain\Port\AuthorizedTopicCandidateSourceInterface;
use SmartThesis\Modules\Intelligence\Domain\Port\SemanticProviderPortInterface;
use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\DefaultSemanticProvider;
use SmartThesis\Modules\Intelligence\Infrastructure\Lexical\Bm25TopicSearchIndex;
use SmartThesis\Modules\Intelligence\Infrastructure\Lexical\TfIdfTopicSearchIndex;
use SmartThesis\Modules\Intelligence\Infrastructure\Persistence\SqlAuthorizedTopicCandidateSource;

/**
 * TopicRetrievalBridge — Presentation Facade for Authorized Academic Topic Retrieval.
 */
class TopicRetrievalBridge
{
    private RetrieveRelevantTopics $useCase;

    public function __construct(
        ?AuthorizedTopicCandidateSourceInterface $candidateSource = null,
        ?SemanticProviderPortInterface $semanticProvider = null,
        ?PDO $pdo = null
    ) {
        $source = $candidateSource ?? new SqlAuthorizedTopicCandidateSource($pdo);
        $semantic = $semanticProvider ?? new DefaultSemanticProvider(pdo: $pdo);
        $bm25 = new Bm25TopicSearchIndex();
        $tfidf = new TfIdfTopicSearchIndex();

        $this->useCase = new RetrieveRelevantTopics(
            $source,
            $bm25,
            $tfidf,
            $semantic,
            documentEmbedding: $semantic instanceof DefaultSemanticProvider ? $semantic->embedTopic(...) : null
        );
    }

    /**
     * @param UserIdentity $actor
     * @param string $queryText
     * @param array<string, mixed> $filters
     * @param int $limit
     * @param string $preferredMode
     * @return array{
     *   items: array<int, array<string, mixed>>,
     *   provenance: array<string, mixed>
     * }
     */
    public function searchTopics(
        UserIdentity $actor,
        string $queryText,
        array $filters = [],
        int $limit = 10,
        string $preferredMode = RetrievalMode::LEXICAL_BM25
    ): array {
        return $this->useCase->execute($actor, $queryText, $filters, $limit, $preferredMode);
    }
}
