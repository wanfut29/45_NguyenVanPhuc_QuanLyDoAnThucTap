<?php

declare(strict_types=1);

/**
 * AI03F2 certification-only adversarial oracle.
 *
 * Evidence class: UNIT / SIMULATED_ADVERSARIAL. This harness uses in-memory
 * read sources and performs no database, Qdrant, provider, or Academic Core
 * mutation. It must never be treated as empirical recommendation quality
 * evidence.
 */

$root = dirname(__DIR__, 2);
require_once $root . '/src/vendor/autoload.php';
require_once $root . '/src/modules/Identity/Domain/Role.php';
require_once $root . '/src/modules/Identity/Domain/UserIdentity.php';
require_once $root . '/src/modules/Intelligence/Domain/Model/RecommendationStatus.php';
require_once $root . '/src/modules/Intelligence/Domain/Model/RetrievalMode.php';
require_once $root . '/src/modules/Intelligence/Domain/Model/RankedTopicCandidate.php';
require_once $root . '/src/modules/Intelligence/Domain/Model/RetrievalProvenance.php';
require_once $root . '/src/modules/Intelligence/Domain/Model/TopicRecommendation.php';
require_once $root . '/src/modules/Intelligence/Domain/ReadModel/TopicIntelligenceView.php';
require_once $root . '/src/modules/Intelligence/Domain/ReadModel/StudentAcademicProfileView.php';
require_once $root . '/src/modules/Intelligence/Domain/Port/AuthorizedTopicCandidateSourceInterface.php';
require_once $root . '/src/modules/Intelligence/Domain/Port/LexicalSearchIndexInterface.php';
require_once $root . '/src/modules/Intelligence/Domain/Port/SemanticProviderPortInterface.php';
require_once $root . '/src/modules/Intelligence/Domain/Port/StudentConstraintSourceInterface.php';
require_once $root . '/src/modules/Intelligence/Infrastructure/Lexical/Bm25TopicSearchIndex.php';
require_once $root . '/src/modules/Intelligence/Infrastructure/Lexical/TfIdfTopicSearchIndex.php';
require_once $root . '/src/modules/Intelligence/Application/RetrieveRelevantTopics.php';
require_once $root . '/src/modules/Intelligence/Application/RecommendTopicsForStudent.php';

use SmartThesis\Modules\Identity\Domain\Role;
use SmartThesis\Modules\Identity\Domain\UserIdentity;
use SmartThesis\Modules\Intelligence\Application\RecommendTopicsForStudent;
use SmartThesis\Modules\Intelligence\Application\RetrieveRelevantTopics;
use SmartThesis\Modules\Intelligence\Domain\Model\RecommendationStatus;
use SmartThesis\Modules\Intelligence\Domain\Model\RetrievalMode;
use SmartThesis\Modules\Intelligence\Domain\Port\AuthorizedTopicCandidateSourceInterface;
use SmartThesis\Modules\Intelligence\Domain\Port\StudentConstraintSourceInterface;
use SmartThesis\Modules\Intelligence\Domain\ReadModel\StudentAcademicProfileView;
use SmartThesis\Modules\Intelligence\Domain\ReadModel\TopicIntelligenceView;
use SmartThesis\Modules\Intelligence\Infrastructure\Lexical\Bm25TopicSearchIndex;
use SmartThesis\Modules\Intelligence\Infrastructure\Lexical\TfIdfTopicSearchIndex;

final class Ai03f2CandidateSource implements AuthorizedTopicCandidateSourceInterface
{
    /** @param TopicIntelligenceView[] $topics */
    public function __construct(private readonly array $topics) {}

    public function getAuthorizedCandidates(UserIdentity $actor, array $filters = []): array
    {
        return $this->topics;
    }
}

final class Ai03f2ConstraintSource implements StudentConstraintSourceInterface
{
    /** @var array<int, StudentAcademicProfileView> */
    public array $profiles = [];
    /** @var array<int, array<string, mixed>> */
    public array $slots = [];
    public int $profileReads = 0;
    public int $slotReads = 0;

    public function getStudentProfile(int $studentId): ?StudentAcademicProfileView
    {
        $this->profileReads++;
        return $this->profiles[$studentId] ?? null;
    }

    public function getTopicSlotAvailability(int $topicId): array
    {
        $this->slotReads++;
        return $this->slots[$topicId] ?? [];
    }
}

final class Ai03f2ScopedRetrieval extends RetrieveRelevantTopics
{
    /** @param \Closure(UserIdentity, string, array, int, string): array $handler */
    public function __construct(private readonly \Closure $handler) {}

    public function execute(
        UserIdentity $actor,
        string $queryText,
        array $filters = [],
        int $limit = 10,
        string $preferredMode = RetrievalMode::LEXICAL_BM25
    ): array {
        return ($this->handler)($actor, $queryText, $filters, $limit, $preferredMode);
    }
}

$passed = 0;
$failed = 0;

$check = static function (string $id, callable $assertion) use (&$passed, &$failed): void {
    try {
        if ($assertion() !== true) {
            throw new RuntimeException('assertion returned false');
        }
        echo "[PASS] {$id}\n";
        $passed++;
    } catch (Throwable $error) {
        echo "[FAIL] {$id}: {$error->getMessage()}\n";
        $failed++;
    }
};

$actor = new UserIdentity(1, 'student-a', new Role(Role::STUDENT), 'Student A');

$newConstraints = static function (): Ai03f2ConstraintSource {
    $source = new Ai03f2ConstraintSource();
    $source->profiles[1] = new StudentAcademicProfileView(
        1,
        'Student A',
        'CNTT',
        ['PHP', 'Laravel'],
        'Backend systems',
        3.4,
        true
    );
    $source->slots[101] = ['max_slots' => 2, 'registered_slots' => 0, 'available_slots' => 2];
    $source->slots[102] = ['max_slots' => 1, 'registered_slots' => 1, 'available_slots' => 0];
    return $source;
};

$scope = static function (UserIdentity $requestActor, array $filters, array $candidateIds): array {
    sort($candidateIds, SORT_NUMERIC);
    return [
        'scope_id' => RetrieveRelevantTopics::deriveAuthorizationScopeId($requestActor, $filters, $candidateIds),
        'version' => RetrieveRelevantTopics::AUTHORIZATION_SCOPE_VERSION,
        'candidate_ids' => $candidateIds,
        'candidate_count' => count($candidateIds),
        'binding' => 'IN_PROCESS_DETERMINISTIC',
        'trust_boundary' => 'NOT_CRYPTOGRAPHIC_AUTHENTICATION',
    ];
};

$item = static function (
    int $topicId,
    string $scopeId,
    float $score = 0.8,
    string $mode = RetrievalMode::LEXICAL_BM25
): array {
    return [
        'topic_id' => $topicId,
        'title' => $topicId === 101 ? 'PHP Laravel backend' : 'High score restricted topic',
        'description' => 'Backend systems with PHP Laravel',
        'type' => 'thesis',
        'lecturer_id' => 10,
        'rank' => 1,
        'score' => $score,
        'retrieval_mode' => $mode,
        'explanation' => 'certification fixture',
        'matched_terms' => [],
        'matched_fields' => [],
        'provider_provenance' => [
            'model' => match ($mode) {
                RetrievalMode::SEMANTIC_REAL => 'multilingual-e5-small',
                RetrievalMode::HYBRID_REAL => 'hybrid-test',
                default => 'bm25-k1.2-b0.75',
            },
            'authorization_scope_id' => $scopeId,
            'authorization_binding' => 'IN_PROCESS_DETERMINISTIC',
        ],
    ];
};

$scopedRetrieval = static function (
    UserIdentity $requestActor,
    array $filters,
    array $candidateIds,
    array $items,
    string $mode = RetrievalMode::LEXICAL_BM25,
    bool $degraded = false
) use ($scope): Ai03f2ScopedRetrieval {
    $envelope = $scope($requestActor, $filters, $candidateIds);
    return new Ai03f2ScopedRetrieval(static fn(): array => [
        'items' => $items,
        'provenance' => [
            'mode' => $mode,
            'requested_mode' => $mode,
            'degraded' => $degraded,
            'fallback_reason' => $degraded ? 'certification outage fallback' : null,
        ],
        'authorization_scope' => $envelope,
    ]);
};

echo "============================================================\n";
echo " AI03F2 INDEPENDENT RECOMMENDATION ADVERSARIAL ORACLE\n";
echo "============================================================\n";

$check('A1 unauthorized injected topic outside AI02 scope is never recommended', static function () use ($actor, $newConstraints, $scope, $item): bool {
    $filters = [];
    $envelope = $scope($actor, $filters, [101]);
    $retrieval = new Ai03f2ScopedRetrieval(static fn(): array => [
        'items' => [
            $item(999, $envelope['scope_id'], 1.0),
            $item(101, $envelope['scope_id'], 0.4),
        ],
        'provenance' => ['mode' => RetrievalMode::LEXICAL_BM25, 'degraded' => false],
        'authorization_scope' => $envelope,
    ]);
    $response = (new RecommendTopicsForStudent($retrieval, $newConstraints()))->execute($actor, 1, 'PHP');
    return array_column($response['recommendations'], 'topic_id') === [101]
        && $response['provenance']['authorization_rejected_count'] === 1;
});

$check('A2 missing authorization scope fails closed', static function () use ($actor, $newConstraints): bool {
    $retrieval = new Ai03f2ScopedRetrieval(static fn(): array => [
        'items' => [],
        'provenance' => ['mode' => RetrievalMode::LEXICAL_BM25, 'degraded' => false],
    ]);
    $response = (new RecommendTopicsForStudent($retrieval, $newConstraints()))->execute($actor, 1, 'PHP');
    return $response['recommendations'] === []
        && $response['provenance']['status'] === RecommendationStatus::RESTRICTED_SCOPE;
});

$check('A3 scope derived for different filters fails closed', static function () use ($actor, $newConstraints, $scope, $item): bool {
    $wrong = $scope($actor, ['type' => 'internship'], [101]);
    $retrieval = new Ai03f2ScopedRetrieval(static fn(): array => [
        'items' => [$item(101, $wrong['scope_id'])],
        'provenance' => ['mode' => RetrievalMode::LEXICAL_BM25, 'degraded' => false],
        'authorization_scope' => $wrong,
    ]);
    $response = (new RecommendTopicsForStudent($retrieval, $newConstraints()))->execute(
        $actor,
        1,
        'PHP',
        ['type' => 'thesis']
    );
    return $response['recommendations'] === []
        && $response['provenance']['status'] === RecommendationStatus::RESTRICTED_SCOPE;
});

$check('A4 tampered item binding and duplicate scope IDs fail closed', static function () use ($actor, $newConstraints, $scope, $item): bool {
    $envelope = $scope($actor, [], [101]);
    $unbound = $item(101, 'AI02-AUTH-SCOPE-V1:' . str_repeat('0', 64));
    $retrievalOne = new Ai03f2ScopedRetrieval(static fn(): array => [
        'items' => [$unbound],
        'provenance' => ['mode' => RetrievalMode::LEXICAL_BM25, 'degraded' => false],
        'authorization_scope' => $envelope,
    ]);
    $one = (new RecommendTopicsForStudent($retrievalOne, $newConstraints()))->execute($actor, 1, 'PHP');

    $duplicate = $envelope;
    $duplicate['candidate_ids'] = [101, 101];
    $retrievalTwo = new Ai03f2ScopedRetrieval(static fn(): array => [
        'items' => [],
        'provenance' => ['mode' => RetrievalMode::LEXICAL_BM25, 'degraded' => false],
        'authorization_scope' => $duplicate,
    ]);
    $two = (new RecommendTopicsForStudent($retrievalTwo, $newConstraints()))->execute($actor, 1, 'PHP');

    return $one['recommendations'] === []
        && $one['provenance']['status'] === RecommendationStatus::RESTRICTED_SCOPE
        && $two['recommendations'] === []
        && $two['provenance']['status'] === RecommendationStatus::RESTRICTED_SCOPE;
});

$check('A5 hard constraints rank actionable topic above higher-scored full topic', static function () use ($actor, $newConstraints, $scope, $item): bool {
    $envelope = $scope($actor, [], [101, 102]);
    $retrieval = new Ai03f2ScopedRetrieval(static fn(): array => [
        'items' => [
            $item(102, $envelope['scope_id'], 1.0),
            $item(101, $envelope['scope_id'], 0.1),
        ],
        'provenance' => ['mode' => RetrievalMode::LEXICAL_BM25, 'degraded' => false],
        'authorization_scope' => $envelope,
    ]);
    $response = (new RecommendTopicsForStudent($retrieval, $newConstraints()))->execute($actor, 1, 'PHP');
    $recommendations = $response['recommendations'];
    return array_column($recommendations, 'topic_id') === [101, 102]
        && $recommendations[0]['is_actionable'] === true
        && $recommendations[1]['status'] === RecommendationStatus::SLOTS_FULL
        && $recommendations[1]['is_actionable'] === false;
});

$check('A6 missing and malformed slot fields yield explicit non-actionable INSUFFICIENT_DATA without warnings', static function () use ($actor, $newConstraints, $scope, $item): bool {
    $invalidPayloads = [
        [],
        ['max_slots' => '2', 'registered_slots' => 0, 'available_slots' => 2],
        ['max_slots' => 2, 'registered_slots' => 0, 'available_slots' => 1],
        ['max_slots' => 1, 'registered_slots' => 2, 'available_slots' => 0],
    ];
    foreach ($invalidPayloads as $payload) {
        $constraints = $newConstraints();
        $constraints->slots[101] = $payload;
        $envelope = $scope($actor, [], [101]);
        $retrieval = new Ai03f2ScopedRetrieval(static fn(): array => [
            'items' => [$item(101, $envelope['scope_id'])],
            'provenance' => ['mode' => RetrievalMode::LEXICAL_BM25, 'degraded' => false],
            'authorization_scope' => $envelope,
        ]);
        set_error_handler(static function (int $severity, string $message): never {
            throw new ErrorException($message, 0, $severity);
        });
        try {
            $response = (new RecommendTopicsForStudent($retrieval, $constraints))->execute($actor, 1, 'PHP');
        } finally {
            restore_error_handler();
        }
        $recommendation = $response['recommendations'][0] ?? null;
        if (!is_array($recommendation)
            || $recommendation['status'] !== RecommendationStatus::INSUFFICIENT_DATA
            || $recommendation['is_actionable'] !== false
            || $recommendation['constraints']['slot_data_status'] !== RecommendationStatus::INSUFFICIENT_DATA
        ) {
            return false;
        }
    }
    return true;
});

$check('A7 empty management result is actor-scoped and omits raw profile signals', static function () use ($newConstraints): bool {
    $constraints = $newConstraints();
    $dean = new UserIdentity(20, 'dean', new Role(Role::DEAN), 'Dean');
    $retrieval = new RetrieveRelevantTopics(
        new Ai03f2CandidateSource([]),
        new Bm25TopicSearchIndex(),
        new TfIdfTopicSearchIndex()
    );
    $response = (new RecommendTopicsForStudent($retrieval, $constraints))->execute($dean, 1, 'PHP');
    return $response['recommendations'] === []
        && !array_key_exists('self_declared_skills', $response['student'])
        && !array_key_exists('expertise', $response['student'])
        && !array_key_exists('gpa', $response['student']);
});

$check('A8 provider outage degrades truthfully to lexical without broadening scope', static function () use ($actor, $newConstraints): bool {
    $retrieval = new RetrieveRelevantTopics(
        new Ai03f2CandidateSource([
            new TopicIntelligenceView(101, 'PHP Laravel backend', 'Backend systems', 'thesis'),
        ]),
        new Bm25TopicSearchIndex(),
        new TfIdfTopicSearchIndex(),
        null,
        null
    );
    $response = (new RecommendTopicsForStudent($retrieval, $newConstraints()))->execute(
        $actor,
        1,
        'PHP',
        [],
        5,
        RetrievalMode::SEMANTIC_REAL
    );
    $text = implode(' ', $response['recommendations'][0]['explanations'] ?? []);
    return array_column($response['recommendations'], 'topic_id') === [101]
        && $response['provenance']['retrieval_mode'] === RetrievalMode::LEXICAL_BM25
        && $response['provenance']['retrieval_degraded'] === true
        && str_contains($text, 'Điểm truy vấn từ vựng BM25')
        && str_contains($text, 'thực thi suy giảm có khai báo');
});

$check('A9 scoring provenance exactly matches executed DESIGN_HEURISTIC configuration', static function () use ($actor, $newConstraints, $scope, $item): bool {
    $envelope = $scope($actor, [], [101]);
    $retrieval = new Ai03f2ScopedRetrieval(static fn(): array => [
        'items' => [$item(101, $envelope['scope_id'])],
        'provenance' => ['mode' => RetrievalMode::LEXICAL_BM25, 'degraded' => false],
        'authorization_scope' => $envelope,
    ]);
    $response = (new RecommendTopicsForStudent($retrieval, $newConstraints()))->execute($actor, 1, 'PHP');
    $provenance = $response['provenance'];
    $expectedDigest = hash(
        'sha256',
        RecommendTopicsForStudent::SCORING_FORMULA_VERSION . '|' . RecommendTopicsForStudent::SCORING_FORMULA
    );
    return $provenance['scoring_classification'] === 'DESIGN_HEURISTIC'
        && $provenance['scoring_formula_version'] === 'AI03-DESIGN-HEURISTIC-V1'
        && $provenance['scoring_weights'] === [
            'retrieval' => 0.50,
            'self_declared_skill' => 0.35,
            'self_declared_expertise' => 0.15,
        ]
        && $provenance['scoring_config_digest'] === $expectedDigest
        && $provenance['authority'] === 'NONE';
});

$check('A10 identical input produces deterministic ranked recommendation projection', static function () use ($actor, $newConstraints, $scope, $item): bool {
    $envelope = $scope($actor, [], [101]);
    $retrieval = new Ai03f2ScopedRetrieval(static fn(): array => [
        'items' => [$item(101, $envelope['scope_id'], 0.75)],
        'provenance' => ['mode' => RetrievalMode::LEXICAL_BM25, 'degraded' => false],
        'authorization_scope' => $envelope,
    ]);
    $useCase = new RecommendTopicsForStudent($retrieval, $newConstraints());
    $first = $useCase->execute($actor, 1, 'PHP');
    $second = $useCase->execute($actor, 1, 'PHP');
    unset($first['provenance']['latency_ms'], $second['provenance']['latency_ms']);
    return $first === $second;
});

$check('X1 semantic and hybrid explanations match the actual item mode', static function () use ($actor, $newConstraints, $scope, $item): bool {
    foreach ([
        RetrievalMode::SEMANTIC_REAL => 'Điểm truy vấn ngữ nghĩa',
        RetrievalMode::HYBRID_REAL => 'Điểm truy vấn kết hợp ngữ nghĩa và từ vựng',
    ] as $mode => $expected) {
        $envelope = $scope($actor, [], [101]);
        $retrieval = new Ai03f2ScopedRetrieval(static fn(): array => [
            'items' => [$item(101, $envelope['scope_id'], 0.8, $mode)],
            'provenance' => ['mode' => $mode, 'degraded' => false],
            'authorization_scope' => $envelope,
        ]);
        $response = (new RecommendTopicsForStudent($retrieval, $newConstraints()))->execute(
            $actor,
            1,
            'PHP',
            [],
            5,
            $mode
        );
        $text = implode(' ', $response['recommendations'][0]['explanations'] ?? []);
        if (!str_contains($text, $expected)) {
            return false;
        }
    }
    return true;
});

$check('X2 self-declared skill explanation remains explicitly unverified', static function () use ($actor, $newConstraints, $scope, $item): bool {
    $envelope = $scope($actor, [], [101]);
    $retrieval = new Ai03f2ScopedRetrieval(static fn(): array => [
        'items' => [$item(101, $envelope['scope_id'])],
        'provenance' => ['mode' => RetrievalMode::LEXICAL_BM25, 'degraded' => false],
        'authorization_scope' => $envelope,
    ]);
    $response = (new RecommendTopicsForStudent($retrieval, $newConstraints()))->execute($actor, 1, 'PHP');
    $text = implode(' ', $response['recommendations'][0]['explanations']);
    return str_contains($text, 'do sinh viên khai báo')
        && str_contains($text, 'kỹ năng chưa qua kiểm định')
        && !str_contains($text, 'đã xác minh')
        && !str_contains($text, 'chứng nhận năng lực');
});

$check('X3 execution performs read-only constraint access and contains no SQL mutation statement', static function () use ($root, $actor, $newConstraints, $scope, $item): bool {
    $constraints = $newConstraints();
    $profilesBefore = serialize($constraints->profiles);
    $slotsBefore = serialize($constraints->slots);
    $envelope = $scope($actor, [], [101]);
    $retrieval = new Ai03f2ScopedRetrieval(static fn(): array => [
        'items' => [$item(101, $envelope['scope_id'])],
        'provenance' => ['mode' => RetrievalMode::LEXICAL_BM25, 'degraded' => false],
        'authorization_scope' => $envelope,
    ]);
    (new RecommendTopicsForStudent($retrieval, $constraints))->execute($actor, 1, 'PHP');
    $source = file_get_contents($root . '/src/modules/Intelligence/Application/RecommendTopicsForStudent.php');
    return $profilesBefore === serialize($constraints->profiles)
        && $slotsBefore === serialize($constraints->slots)
        && $constraints->profileReads === 1
        && $constraints->slotReads === 1
        && is_string($source)
        && preg_match('/\\b(?:INSERT\\s+INTO|UPDATE\\s+[`a-z_]|DELETE\\s+FROM|ALTER\\s+TABLE|DROP\\s+TABLE)\\b/i', $source) === 0;
});

$check('X4 runtime provenance declares non-cryptographic in-process authorization boundary', static function () use ($actor, $newConstraints, $scope, $item): bool {
    $envelope = $scope($actor, [], [101]);
    $retrieval = new Ai03f2ScopedRetrieval(static fn(): array => [
        'items' => [$item(101, $envelope['scope_id'])],
        'provenance' => ['mode' => RetrievalMode::LEXICAL_BM25, 'degraded' => false],
        'authorization_scope' => $envelope,
    ]);
    $response = (new RecommendTopicsForStudent($retrieval, $newConstraints()))->execute($actor, 1, 'PHP');
    return $response['provenance']['authorization_binding'] === 'IN_PROCESS_DETERMINISTIC'
        && $response['provenance']['authorization_trust_boundary'] === 'NOT_CRYPTOGRAPHIC_AUTHENTICATION';
});

echo "============================================================\n";
echo "AI03F2 ADVERSARIAL RESULTS: {$passed} PASSED, {$failed} FAILED\n";
echo 'ACADEMIC_CORE_MUTATION_COUNT: ' . ($failed === 0 ? '0' : 'NOT_CERTIFIED') . "\n";
echo 'UNAUTHORIZED_RECOMMENDATION_COUNT: ' . ($failed === 0 ? '0' : 'NOT_CERTIFIED') . "\n";
echo "EFFECTIVENESS: NOT_MEASURED / DATA-R_REQUIRED\n";
echo "============================================================\n";

exit($failed === 0 ? 0 : 1);
