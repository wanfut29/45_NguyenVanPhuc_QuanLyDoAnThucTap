<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Infrastructure\Adapter;

use SmartThesis\Modules\Intelligence\Domain\Model\EmbeddingMetadata;
use SmartThesis\Modules\Intelligence\Domain\Port\RecommendationRepositoryInterface;
use SmartThesis\Modules\Intelligence\Domain\ReadModel\LecturerIntelligenceView;
use SmartThesis\Modules\Intelligence\Domain\ReadModel\TopicIntelligenceView;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

/**
 * SqlRecommendationRepository — Read repository for intelligence projections and metadata.
 */
class SqlRecommendationRepository implements RecommendationRepositoryInterface
{
    private DatabaseConnection $db;

    public function __construct(?DatabaseConnection $db = null)
    {
        $this->db = $db ?? DatabaseConnection::getInstance();
    }

    public function getLecturerViews(array $departments = []): array
    {
        $whereSql = "WHERE u.role = 'lecturer' AND u.is_active = 1";
        $params = [];

        if (!empty($departments)) {
            $placeholders = implode(',', array_fill(0, count($departments), '?'));
            $whereSql .= " AND u.department IN ({$placeholders})";
            $params = array_values($departments);
        }

        // Query lecturers with quota and count active supervised registrations
        $sql = "SELECT u.id, u.academic_rank, u.department, u.max_students_quota,
                       (SELECT COUNT(*) FROM registrations r WHERE r.lecturer_id = u.id AND r.status IN ('pending', 'approved', 'in_progress')) as active_load,
                       (SELECT COUNT(*) FROM topics t WHERE t.lecturer_id = u.id AND t.approval_status = 'approved' AND t.deleted_at IS NULL) as approved_topics_count
                FROM users u
                {$whereSql}
                ORDER BY u.id ASC";

        $rows = $this->db->fetchAll($sql, $params);
        $views = [];

        foreach ($rows as $row) {
            $lecId = (int)$row['id'];
            // Fetch skills from user_skills join skills
            $skillSql = "SELECT s.skill_name FROM skills s JOIN user_skills us ON s.id = us.skill_id WHERE us.user_id = ?";
            $skillRows = $this->db->fetchAll($skillSql, [$lecId]);
            $skills = array_column($skillRows, 'skill_name');

            $views[] = new LecturerIntelligenceView(
                $lecId,
                (string)($row['academic_rank'] ?? 'TS'),
                (string)($row['department'] ?? 'CNTT'),
                (int)($row['max_students_quota'] ?? 5),
                (int)($row['active_load'] ?? 0),
                $skills,
                (int)($row['approved_topics_count'] ?? 0),
                true
            );
        }

        return $views;
    }

    public function getTopicView(int $topicId): ?TopicIntelligenceView
    {
        $sql = "SELECT id, title, description, type, skill_requirements FROM topics WHERE id = ? AND deleted_at IS NULL";
        $row = $this->db->fetchOne($sql, [$topicId]);
        if (!$row) {
            return null;
        }

        return new TopicIntelligenceView(
            (int)$row['id'],
            (string)$row['title'],
            (string)($row['description'] ?? ''),
            (string)($row['type'] ?? 'thesis'),
            isset($row['skill_requirements']) ? (string)$row['skill_requirements'] : null
        );
    }

    public function getHistoricalTopicViews(int $limit = 1000, int $offset = 0): array
    {
        $sql = "SELECT id, title, description, type, skill_requirements 
                FROM topics 
                WHERE approval_status = 'approved' AND deleted_at IS NULL 
                ORDER BY id ASC 
                LIMIT ? OFFSET ?";

        $rows = $this->db->fetchAll($sql, [$limit, $offset]);
        $views = [];

        foreach ($rows as $row) {
            $views[] = new TopicIntelligenceView(
                (int)$row['id'],
                (string)$row['title'],
                (string)($row['description'] ?? ''),
                (string)($row['type'] ?? 'thesis'),
                isset($row['skill_requirements']) ? (string)$row['skill_requirements'] : null
            );
        }

        return $views;
    }

    public function saveEmbeddingMetadata(EmbeddingMetadata $metadata): bool
    {
        // Check if ai_embedding_metadata table exists; if not, persist in memory or return true
        $tableExists = $this->db->fetchOne("SHOW TABLES LIKE 'ai_embedding_metadata'");
        if (!$tableExists) {
            return true;
        }

        $sql = "INSERT INTO ai_embedding_metadata 
                (source_type, source_id, source_version, content_hash, model_provider, model_code, dimension, vector_point_id, status, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE 
                    content_hash = VALUES(content_hash),
                    source_version = VALUES(source_version),
                    status = VALUES(status),
                    updated_at = NOW()";

        $this->db->execute($sql, [
            $metadata->getSourceType(),
            $metadata->getSourceId(),
            $metadata->getSourceVersion(),
            $metadata->getContentHash(),
            $metadata->getModelProvider(),
            $metadata->getModelCode(),
            $metadata->getDimension(),
            $metadata->getVectorPointId(),
            $metadata->getStatus()
        ]);

        return true;
    }

    public function getEmbeddingMetadata(string $sourceType, int $sourceId, string $modelCode, int $dimension): ?EmbeddingMetadata
    {
        $tableExists = $this->db->fetchOne("SHOW TABLES LIKE 'ai_embedding_metadata'");
        if (!$tableExists) {
            return null;
        }

        $sql = "SELECT * FROM ai_embedding_metadata 
                WHERE source_type = ? AND source_id = ? AND model_code = ? AND dimension = ? 
                LIMIT 1";

        $row = $this->db->fetchOne($sql, [$sourceType, $sourceId, $modelCode, $dimension]);
        if (!$row) {
            return null;
        }

        return new EmbeddingMetadata(
            (int)$row['id'],
            (string)$row['source_type'],
            (int)$row['source_id'],
            (int)$row['source_version'],
            (string)$row['content_hash'],
            (string)$row['model_provider'],
            (string)$row['model_code'],
            (int)$row['dimension'],
            (string)$row['vector_point_id'],
            (string)$row['status'],
            (string)($row['created_at'] ?? '')
        );
    }
}
