<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\LocalEmbeddingAdapter;
use SmartThesis\Modules\Intelligence\Infrastructure\Lexical\Bm25TopicSearchIndex;

/**
 * Generates and synchronizes 384-dim semantic vectors (intfloat/multilingual-e5-small)
 * for enterprise_topics.skills_vector and opt-in student skills.
 * Degrades cleanly without blocking enterprise CRUD if the embedding sidecar is unreachable.
 */
final class EnterpriseTopicVectorService
{
    public function __construct(
        private readonly PDO $db,
        private readonly ?LocalEmbeddingAdapter $adapter = null
    ) {}

    private function embeddingAdapter(): LocalEmbeddingAdapter
    {
        return $this->adapter ?? new LocalEmbeddingAdapter(timeoutMs: 4000);
    }

    /**
     * Builds redacted canonical text for an enterprise topic.
     */
    public static function buildTopicText(string $title, string $description, string $skills): string
    {
        $parts = array_filter([
            trim($title) !== '' ? 'Tiêu đề: ' . trim($title) : null,
            trim($skills) !== '' ? 'Kỹ năng yêu cầu: ' . trim($skills) : null,
            trim($description) !== '' ? 'Mô tả: ' . trim($description) : null,
        ]);
        return mb_substr(implode(' | ', $parts), 0, 2000, 'UTF-8');
    }

    /**
     * Generates and persists skills_vector for an enterprise topic.
     *
     * @return array{status:string,provider:string,model:string,dimensions:int,error:?string}
     */
    public function vectorizeTopic(int $topicId, string $title, string $description, string $skills): array
    {
        $text = self::buildTopicText($title, $description, $skills);
        if ($text === '') {
            return [
                'status'     => 'EMPTY_INPUT',
                'provider'   => 'none',
                'model'      => LocalEmbeddingAdapter::DEFAULT_MODEL,
                'dimensions' => 0,
                'error'      => 'Nội dung đề tài rỗng.',
            ];
        }

        try {
            $adapter = $this->embeddingAdapter();
            $vec = $adapter->generatePassageEmbedding($text, LocalEmbeddingAdapter::DEFAULT_DIMENSION);
            $values = $vec->getValues();
            $stmt = $this->db->prepare("UPDATE enterprise_topics SET skills_vector = ? WHERE id = ?");
            $stmt->execute([json_encode($values, JSON_THROW_ON_ERROR), $topicId]);

            return [
                'status'     => 'SYNCED',
                'provider'   => $adapter->getProviderName(),
                'model'      => $adapter->getModelCode(),
                'dimensions' => count($values),
                'error'      => null,
            ];
        } catch (\Throwable $e) {
            // Clear stale vector so pending resync picks it up when service recovers
            try {
                $stmt = $this->db->prepare("UPDATE enterprise_topics SET skills_vector = NULL WHERE id = ?");
                $stmt->execute([$topicId]);
            } catch (\Throwable) {
            }
            return [
                'status'     => 'DEGRADED_RETRY_PENDING',
                'provider'   => 'unavailable',
                'model'      => LocalEmbeddingAdapter::DEFAULT_MODEL,
                'dimensions' => 0,
                'error'      => $e->getMessage(),
            ];
        }
    }

    /**
     * Retries vectorization for topics whose skills_vector is NULL (pending recovery).
     *
     * @return array{total:int,synced:int,failed:int,items:array<int,array<string,mixed>>}
     */
    public function syncPendingTopics(?int $enterpriseId = null): array
    {
        $sql = "SELECT id, title, description, skill_requirements FROM enterprise_topics WHERE skills_vector IS NULL";
        $params = [];
        if ($enterpriseId !== null) {
            $sql .= " AND enterprise_id = ?";
            $params[] = $enterpriseId;
        }
        $sql .= " ORDER BY id ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $synced = 0;
        $failed = 0;
        $items = [];
        foreach ($rows as $row) {
            $res = $this->vectorizeTopic(
                (int)$row['id'],
                (string)$row['title'],
                (string)$row['description'],
                (string)($row['skill_requirements'] ?? '')
            );
            if ($res['status'] === 'SYNCED') {
                $synced++;
            } else {
                $failed++;
            }
            $items[] = ['topic_id' => (int)$row['id']] + $res;
        }

        return [
            'total'  => count($rows),
            'synced' => $synced,
            'failed' => $failed,
            'items'  => $items,
        ];
    }

    /**
     * Ensures a student's self-declared expertise_vector matches 384-dim E5 when sidecar is up.
     *
     * @return float[]|null
     */
    public function ensureStudentVector(int $studentId, ?string $storedJson, string $skills, string $expertise): ?array
    {
        $decoded = is_string($storedJson) && $storedJson !== '' ? json_decode($storedJson, true) : null;
        if (is_array($decoded) && count($decoded) === LocalEmbeddingAdapter::DEFAULT_DIMENSION && isset($decoded[0])) {
            return array_map('floatval', $decoded);
        }

        $text = trim(implode(', ', array_filter([trim($skills), trim($expertise)])));
        if ($text === '') {
            return null;
        }

        try {
            $vec = $this->embeddingAdapter()->generateQueryEmbedding('Kỹ năng sinh viên: ' . mb_substr($text, 0, 1000, 'UTF-8'), LocalEmbeddingAdapter::DEFAULT_DIMENSION);
            $values = $vec->getValues();
            $stmt = $this->db->prepare("UPDATE users SET expertise_vector = ? WHERE id = ?");
            $stmt->execute([json_encode($values, JSON_THROW_ON_ERROR), $studentId]);
            return $values;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Deterministic BM25-style lexical fallback overlap between enterprise topic requirements and student skills.
     */
    public static function lexicalFallbackScore(string $topicText, string $studentText): float
    {
        $bm25 = new Bm25TopicSearchIndex();
        $topicTokens = array_values(array_unique($bm25->tokenize($topicText)));
        $studentTokens = array_values(array_unique($bm25->tokenize($studentText)));
        if ($topicTokens === [] || $studentTokens === []) {
            return 0.0;
        }
        $overlap = count(array_intersect($topicTokens, $studentTokens));
        if ($overlap === 0) {
            return 0.0;
        }
        return round(min(1.0, $overlap / max(1, count($topicTokens))), 4);
    }
}
