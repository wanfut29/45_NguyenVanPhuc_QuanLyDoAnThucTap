<?php
declare(strict_types=1);

/**
 * ST-SDAE V1.1 — Post-Checksum Qdrant Topic Vector Synchronizer (`tools/sdae/engine/sync_demo_qdrant.php`)
 *
 * Syncs approved topics from the target demonstration database (default: `st_cert_faculty_twin_demo_20261102`)
 * into Qdrant collection `topics_e5_384` via `SyncTopicVectorsToStore` and `LocalEmbeddingAdapter`
 * (`intfloat/multilingual-e5-small`, 384 dimensions) while keeping all MySQL vector columns strictly NULL.
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI execution required.\n");
    exit(1);
}

$targetDb = getenv('DB_NAME') ?: 'st_cert_faculty_twin_demo_20261102';
$dropFirst = true;

for ($i = 1; $i < $argc; $i++) {
    $arg = $argv[$i];
    if ($arg === '--db' && isset($argv[$i + 1])) {
        $targetDb = (string)$argv[++$i];
    } elseif (str_starts_with($arg, '--db=')) {
        $targetDb = substr($arg, 5);
    } elseif ($arg === '--keep-existing') {
        $dropFirst = false;
    } elseif ($arg === '--help' || $arg === '-h') {
        echo "Usage: php tools/sdae/engine/sync_demo_qdrant.php [--db st_cert_faculty_twin_demo_20261102] [--keep-existing]\n";
        exit(0);
    }
}

if ($targetDb === 'smart_thesis' || !preg_match('/^st_cert_[a-z0-9_]+$/D', $targetDb)) {
    fwrite(STDERR, "Refusing to run Qdrant sync on non-st_cert database: {$targetDb}\n");
    exit(79);
}

putenv("DB_NAME={$targetDb}");
putenv("DB_DATABASE={$targetDb}");
$_ENV['DB_NAME'] = $targetDb;
$_ENV['DB_DATABASE'] = $targetDb;
$_SERVER['DB_NAME'] = $targetDb;
$_SERVER['DB_DATABASE'] = $targetDb;

$dbConfigPath = is_file('/var/www/src/config/db.php')
    ? '/var/www/src/config/db.php'
    : __DIR__ . '/../../../src/config/db.php';
require_once $dbConfigPath;

use SmartThesis\Modules\Identity\Domain\Role;
use SmartThesis\Modules\Identity\Domain\UserIdentity;
use SmartThesis\Modules\Intelligence\Application\SyncTopicVectorsToStore;
use SmartThesis\Modules\Intelligence\Domain\Model\EmbeddingVector;
use SmartThesis\Modules\Intelligence\Domain\Model\VectorCollectionPolicy;
use SmartThesis\Modules\Intelligence\Domain\Port\EmbeddingPortInterface;
use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\LocalEmbeddingAdapter;
use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\QdrantVectorSearchAdapter;
use SmartThesis\Modules\Intelligence\Infrastructure\Persistence\SqlAuthorizedTopicCandidateSource;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

$db = DatabaseConnection::getInstance();
$pdo = $db->getPdo();
$activeDb = (string)$pdo->query('SELECT DATABASE()')->fetchColumn();
if ($activeDb !== $targetDb) {
    $pdo->exec('USE `' . str_replace('`', '``', $targetDb) . '`');
}

$actorRow = $pdo->query(
    "SELECT id, username, full_name, email, role, department
     FROM users
     WHERE role IN ('dean', 'admin', 'secretary') AND is_active = 1 AND account_status = 'active'
     ORDER BY FIELD(role, 'dean', 'admin', 'secretary'), id ASC
     LIMIT 1"
)->fetch(PDO::FETCH_ASSOC);

if (!$actorRow) {
    fwrite(STDERR, "No active dean/admin/secretary user found in {$targetDb} for authorized topic candidate retrieval.\n");
    exit(1);
}

$actor = new UserIdentity(
    (int)$actorRow['id'],
    (string)$actorRow['username'],
    Role::fromString((string)$actorRow['role']),
    (string)$actorRow['full_name'],
    (string)($actorRow['email'] ?? 'dean@example.test'),
    true,
    'active'
);

$candidateSource = new SqlAuthorizedTopicCandidateSource($pdo);
$localEmbedder = new LocalEmbeddingAdapter(timeoutMs: 15000);
$qdrant = new QdrantVectorSearchAdapter(timeoutMs: 5000);

$candidates = $candidateSource->getAuthorizedCandidates($actor);
$textsToPrewarm = [];
foreach ($candidates as $topic) {
    $textsToPrewarm[] = $topic->toNormalizedText();
}
$textsToPrewarm = array_values(array_unique($textsToPrewarm));

/**
 * Batch-prewarmed decorator around LocalEmbeddingAdapter so 500 topics embed in batches of 32
 * while preserving 100% of LocalEmbeddingAdapter's real model provenance and validation.
 */
$batchedEmbedder = new class($localEmbedder, $textsToPrewarm) implements EmbeddingPortInterface {
    /** @var array<string, EmbeddingVector> */
    private array $passageCache = [];

    /**
     * @param string[] $texts
     */
    public function __construct(
        private readonly LocalEmbeddingAdapter $inner,
        array $texts
    ) {
        $chunks = array_chunk($texts, 32);
        foreach ($chunks as $chunk) {
            if (!$chunk) {
                continue;
            }
            $vectors = $this->inner->generateBatchEmbeddings($chunk, LocalEmbeddingAdapter::DEFAULT_DIMENSION, 'passage');
            foreach ($chunk as $idx => $txt) {
                if (isset($vectors[$idx])) {
                    $this->passageCache[$txt] = $vectors[$idx];
                }
            }
        }
    }

    public function generateEmbedding(string $text, int $dimension = LocalEmbeddingAdapter::DEFAULT_DIMENSION): EmbeddingVector
    {
        if ($dimension === LocalEmbeddingAdapter::DEFAULT_DIMENSION && isset($this->passageCache[$text])) {
            return $this->passageCache[$text];
        }
        return $this->inner->generatePassageEmbedding($text, $dimension);
    }

    public function generatePassageEmbedding(string $text, int $dimension = LocalEmbeddingAdapter::DEFAULT_DIMENSION): EmbeddingVector
    {
        if ($dimension === LocalEmbeddingAdapter::DEFAULT_DIMENSION && isset($this->passageCache[$text])) {
            return $this->passageCache[$text];
        }
        return $this->inner->generatePassageEmbedding($text, $dimension);
    }

    public function generateBatchEmbeddings(array $texts, int $dimension = LocalEmbeddingAdapter::DEFAULT_DIMENSION): array
    {
        return $this->inner->generateBatchEmbeddings($texts, $dimension);
    }

    public function isAvailable(): bool
    {
        return $this->inner->isAvailable();
    }

    public function getModelCode(): string
    {
        return $this->inner->getModelCode();
    }

    public function getProviderName(): string
    {
        return $this->inner->getProviderName();
    }

    public function getProviderMetadata(): array
    {
        return $this->inner->getProviderMetadata();
    }
};

$collectionName = VectorCollectionPolicy::COLLECTION_TOPICS_E5_384;
if ($dropFirst && $qdrant->isHealthy()) {
    $delUrl = rtrim($qdrant->getBaseUrl(), '/') . '/collections/' . rawurlencode($collectionName);
    $ch = curl_init($delUrl);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => 'DELETE',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT_MS => 5000,
    ]);
    curl_exec($ch);
    curl_close($ch);
}

$syncUseCase = new SyncTopicVectorsToStore($candidateSource, $batchedEmbedder, $qdrant);
$report = $syncUseCase->execute($actor, VectorCollectionPolicy::DIMENSION_E5_SMALL);

$nonNullVectors = (int)$pdo->query(
    'SELECT (SELECT COUNT(*) FROM topics WHERE description_vector IS NOT NULL)
          + (SELECT COUNT(*) FROM users WHERE expertise_vector IS NOT NULL OR capability_vector IS NOT NULL)'
)->fetchColumn();

if ($nonNullVectors !== 0) {
    fwrite(STDERR, "AUTHORITY-NO-FAKE violation after Qdrant sync: {$nonNullVectors} non-null MySQL vectors detected.\n");
    exit(1);
}

$report['database'] = $targetDb;
$report['mysql_vector_columns_null_verified'] = true;

echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
if (($report['status'] ?? '') !== 'SYNCED') {
    exit(1);
}
exit(0);
