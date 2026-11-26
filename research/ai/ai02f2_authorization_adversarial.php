<?php

declare(strict_types=1);

/**
 * AI02F2 certification-only adversarial oracle.
 *
 * The maintained suite runs first to load the exact candidate fixtures. This
 * independent ledger then evaluates A1-A10 without a live database, Qdrant,
 * or provider.
 */
require_once dirname(__DIR__, 2) . '/src/tests/test_ai02_authorized_retrieval.php';

use SmartThesis\Modules\Identity\Domain\Role;
use SmartThesis\Modules\Identity\Domain\UserIdentity;
use SmartThesis\Modules\Intelligence\Application\RetrieveRelevantTopics;
use SmartThesis\Modules\Intelligence\Domain\Model\RetrievalMode;
use SmartThesis\Modules\Intelligence\Infrastructure\Lexical\Bm25TopicSearchIndex;
use SmartThesis\Modules\Intelligence\Infrastructure\Lexical\TfIdfTopicSearchIndex;
use SmartThesis\Modules\Intelligence\Infrastructure\Persistence\SqlAuthorizedTopicCandidateSource;

$certPassed = 0;
$certFailed = 0;
$certLeakage = 0;

$check = static function (string $id, callable $assertion) use (&$certPassed, &$certFailed): void {
    try {
        if ($assertion() !== true) {
            throw new RuntimeException('assertion returned false');
        }
        echo "[PASS] {$id}\n";
        $certPassed++;
    } catch (Throwable $error) {
        echo "[FAIL] {$id}: {$error->getMessage()}\n";
        $certFailed++;
    }
};

$ids = static fn(array $candidates): array => array_map(
    static fn($candidate): int => $candidate->getTopicId(),
    $candidates
);
$newUseCase = static function (?object $provider = null, ?object $vector = null): RetrieveRelevantTopics {
    return new RetrieveRelevantTopics(
        new SqlAuthorizedTopicCandidateSource(createTestDb()),
        new Bm25TopicSearchIndex(),
        new TfIdfTopicSearchIndex(),
        $provider,
        $vector
    );
};
$student = new UserIdentity(1, 'student-a', new Role(Role::STUDENT), 'Student A');
$lecturer20 = new UserIdentity(20, 'lecturer-b', new Role(Role::LECTURER), 'Lecturer B');

echo "\n============================================================\n";
echo " AI02F2 INDEPENDENT A1-A10 ADVERSARIAL ORACLE\n";
echo "============================================================\n";

$check('A1 student scope excludes closed, unapproved, rejected, and deleted candidates', static function () use ($student, $ids): bool {
    $actual = $ids((new SqlAuthorizedTopicCandidateSource(createTestDb()))->getAuthorizedCandidates($student));
    sort($actual);
    return $actual === [101, 102, 103];
});

$check('A2 lecturer cannot cross ownership for another lecturer pending topic', static function () use ($lecturer20, $ids): bool {
    return !in_array(105, $ids((new SqlAuthorizedTopicCandidateSource(createTestDb()))->getAuthorizedCandidates($lecturer20)), true);
});

$check('A3 enterprise fails closed before shared topics query without tenant context', static function () use (&$certLeakage): bool {
    $pdo = createTestDb();
    $enterprise = new UserIdentity(501, 'enterprise-a', new Role(Role::ENTERPRISE), 'Enterprise A');
    $actual = (new SqlAuthorizedTopicCandidateSource($pdo))->getAuthorizedCandidates($enterprise);
    $certLeakage += count($actual);
    return $actual === [] && $pdo->lastSql === '';
});

$check('A4 unknown role is rejected before candidate retrieval', static function (): bool {
    try {
        new Role('unknown-role');
    } catch (InvalidArgumentException) {
        return true;
    }
    return false;
});

$check('A5 missing authenticated actor is rejected by the use-case type boundary', static function () use ($newUseCase): bool {
    try {
        $newUseCase()->execute(null, 'query');
    } catch (TypeError) {
        return true;
    }
    return false;
});

$check('A6 malicious vector candidate cannot bypass authorized SQL scope', static function () use ($newUseCase, $student, &$certLeakage): bool {
    $provider = new AvailableSemanticProviderForAi02Test();
    $vector = new MaliciousVectorStoreForAi02Test();
    $response = $newUseCase($provider, $vector)->execute($student, 'Deep Learning', [], 10, RetrievalMode::SEMANTIC_REAL);
    $leaked = in_array(999, array_column($response['items'], 'topic_id'), true) ? 1 : 0;
    $certLeakage += $leaked;
    return $leaked === 0 && $provider->embeddingCalls === 0 && $vector->searchCalls === 0;
});

$check('A7 provider outage does not broaden authorization and degrades truthfully', static function () use ($newUseCase, $student): bool {
    $response = $newUseCase()->execute($student, 'Deep Learning', [], 10, RetrievalMode::SEMANTIC_REAL);
    $actual = array_column($response['items'], 'topic_id');
    return !in_array(105, $actual, true)
        && $response['provenance']['mode'] === RetrievalMode::LEXICAL_BM25
        && $response['provenance']['degraded'] === true;
});

$check('A8 lexical fallback preserves lecturer ownership scope', static function () use ($newUseCase, $lecturer20): bool {
    $response = $newUseCase()->execute($lecturer20, 'mạng 5G AI', [], 10, RetrievalMode::SEMANTIC_REAL);
    return !in_array(105, array_column($response['items'], 'topic_id'), true)
        && $response['provenance']['mode'] === RetrievalMode::LEXICAL_BM25;
});

$check('A9 hybrid request cannot introduce extra vector-index candidate', static function () use ($newUseCase, $student, &$certLeakage): bool {
    $provider = new AvailableSemanticProviderForAi02Test();
    $vector = new MaliciousVectorStoreForAi02Test();
    $response = $newUseCase($provider, $vector)->execute($student, 'Deep Learning', [], 10, RetrievalMode::HYBRID_REAL);
    $leaked = in_array(999, array_column($response['items'], 'topic_id'), true) ? 1 : 0;
    $certLeakage += $leaked;
    return $leaked === 0
        && $vector->searchCalls === 0
        && $response['provenance']['mode'] === RetrievalMode::LEXICAL_BM25
        && $response['provenance']['degraded'] === true;
});

$check('A10 same authorization context is deterministic', static function () use ($newUseCase, $student): bool {
    $useCase = $newUseCase();
    $first = $useCase->execute($student, 'y tế', [], 10, RetrievalMode::LEXICAL_BM25);
    $second = $useCase->execute($student, 'y tế', [], 10, RetrievalMode::LEXICAL_BM25);
    $project = static fn(array $items): array => array_map(
        static fn(array $item): array => [$item['topic_id'], $item['rank'], $item['score'], $item['retrieval_mode']],
        $items
    );
    return $project($first['items']) === $project($second['items'])
        && $first['provenance']['candidate_pool_size'] === $second['provenance']['candidate_pool_size']
        && $first['provenance']['matched_count'] === $second['provenance']['matched_count'];
});

echo "============================================================\n";
echo "AI02F2 A1-A10 RESULTS: {$certPassed} PASSED, {$certFailed} FAILED\n";
echo "UNAUTHORIZED_LEAKAGE_COUNT: {$certLeakage}\n";
echo "============================================================\n";

exit(($certFailed === 0 && $certLeakage === 0) ? 0 : 1);
