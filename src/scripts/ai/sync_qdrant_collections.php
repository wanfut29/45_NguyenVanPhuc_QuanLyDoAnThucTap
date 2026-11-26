<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require_once dirname(__DIR__, 2) . '/bootstrap.php';
require_once dirname(__DIR__, 2) . '/services/AiExternalProcessingPolicy.php';
require_once dirname(__DIR__, 2) . '/services/DataRedactionService.php';

use SmartThesis\Modules\Identity\Domain\Role;
use SmartThesis\Modules\Identity\Domain\UserIdentity;
use SmartThesis\Modules\Intelligence\Application\SyncTopicVectorsToStore;
use SmartThesis\Modules\Intelligence\Domain\Model\EmbeddingUnavailable;
use SmartThesis\Modules\Intelligence\Domain\Model\VectorCollectionPolicy;
use SmartThesis\Modules\Intelligence\Domain\ReadModel\TopicIntelligenceView;
use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\GeminiEmbeddingAdapter;
use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\LocalEmbeddingAdapter;
use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\QdrantVectorSearchAdapter;
use SmartThesis\Modules\Intelligence\Infrastructure\Persistence\SqlAuthorizedTopicCandidateSource;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

$options = getopt('', ['provider:', 'dry-run', 'verify', 'role:', 'actor-id:']);
$provider = strtolower((string)($options['provider'] ?? 'e5'));
$dryRun = array_key_exists('dry-run', $options);
$verify = array_key_exists('verify', $options);
$roleName = (string)($options['role'] ?? Role::DEAN);
$actorId = max(1, (int)($options['actor-id'] ?? 1));

if (!in_array($provider, ['e5', 'gemini'], true)) {
    fwrite(STDERR, json_encode(['status' => 'ERROR', 'error' => 'INVALID_PROVIDER'], JSON_THROW_ON_ERROR) . "\n");
    exit(64);
}

try {
    if ($provider === 'e5') {
        $embeddingPort = new LocalEmbeddingAdapter(timeoutMs: 15000);
        $dimension = LocalEmbeddingAdapter::DEFAULT_DIMENSION;
    } else {
        AiExternalProcessingPolicy::requireAllowed('topic_embedding');
        $embeddingPort = new GeminiEmbeddingAdapter();
        $dimension = GeminiEmbeddingAdapter::DIMENSION;
        if (!$embeddingPort->isConfigured() && !$dryRun) {
            echo json_encode([
                'status' => 'BLOCKED_BY_CREDENTIAL',
                'provider' => 'google_gemini',
                'error' => 'GEMINI_API_KEY_MISSING',
            ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . "\n";
            exit(77);
        }
    }

    $collection = VectorCollectionPolicy::resolveTopicCollection($embeddingPort->getModelCode(), $dimension);
    $vectorPort = new QdrantVectorSearchAdapter();

    if ($verify) {
        $healthy = $vectorPort->isHealthy();
        $collectionInfo = null;
        if ($healthy) {
            $ch = curl_init($vectorPort->getBaseUrl() . "/collections/{$collection}");
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT_MS => 1500]);
            $raw = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($code === 200 && is_string($raw)) {
                $decoded = json_decode($raw, true);
                $collectionInfo = [
                    'status' => $decoded['result']['status'] ?? 'unknown',
                    'points_count' => $decoded['result']['points_count'] ?? 0,
                ];
            }
        }
        echo json_encode([
            'status' => $healthy ? 'VERIFIED' : 'VECTOR_STORE_UNAVAILABLE',
            'collection' => $collection,
            'model' => $embeddingPort->getModelCode(),
            'dimension' => $dimension,
            'collection_info' => $collectionInfo,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
        exit($healthy ? 0 : 78);
    }

    $db = DatabaseConnection::getInstance();
    $pdo = $db->getPdo();
    $redactor = new DataRedactionService();

    $redactorFn = static function (string $text, TopicIntelligenceView $topic) use ($pdo, $redactor): string {
        $authorNames = [];
        $stmt = $pdo->prepare('SELECT full_name FROM users WHERE id = ?');
        $stmt->execute([$topic->getLecturerId()]);
        $name = $stmt->fetchColumn();
        if (is_string($name) && trim($name) !== '') {
            $authorNames[] = $name;
        }
        return $redactor->redactNames($redactor->redact($text), $authorNames);
    };

    $actor = new UserIdentity($actorId, 'cli_sync_' . $roleName, new Role($roleName), 'CLI Vector Sync');
    $useCase = new SyncTopicVectorsToStore(
        new SqlAuthorizedTopicCandidateSource($pdo),
        $embeddingPort,
        $vectorPort,
        $redactorFn
    );

    $report = $useCase->execute($actor, $dimension, [], $dryRun);
    echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";

    if ($report['status'] === 'VECTOR_STORE_UNAVAILABLE') {
        exit(78);
    }
    exit(in_array($report['status'], ['SYNCED', 'DRY_RUN'], true) ? 0 : 1);
} catch (EmbeddingUnavailable | DomainException $e) {
    echo json_encode(['status' => 'BLOCKED_OR_FAILED', 'error' => $e->getMessage()], JSON_THROW_ON_ERROR) . "\n";
    exit(77);
} catch (Throwable $e) {
    echo json_encode(['status' => 'ERROR', 'error' => $e->getMessage()], JSON_THROW_ON_ERROR) . "\n";
    exit(1);
}
