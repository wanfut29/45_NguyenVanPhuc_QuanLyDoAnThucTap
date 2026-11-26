<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Topics\Infrastructure;

use DateTimeImmutable;
use PDO;
use SmartThesis\Modules\Topics\Domain\Topic;
use SmartThesis\Modules\Topics\Domain\TopicApprovalStatus;
use SmartThesis\Modules\Topics\Domain\TopicRepositoryInterface;
use SmartThesis\Modules\Topics\Domain\TopicSource;
use SmartThesis\Modules\Topics\Domain\TopicStatus;
use SmartThesis\Modules\Topics\Domain\TopicType;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

/**
 * SqlTopicRepository — Triển khai TopicRepositoryInterface thao tác trực tiếp trên bảng `topics` của MySQL.
 */
class SqlTopicRepository implements TopicRepositoryInterface
{
    private DatabaseConnection $db;

    public function __construct(?DatabaseConnection $db = null)
    {
        $this->db = $db ?? DatabaseConnection::getInstance();
    }

    private function mapRowToTopic(array $row): Topic
    {
        $createdAt = !empty($row['created_at']) ? new DateTimeImmutable((string)$row['created_at']) : null;
        $deletedAt = !empty($row['deleted_at']) ? new DateTimeImmutable((string)$row['deleted_at']) : null;

        return new Topic(
            (int)$row['id'],
            (string)$row['title'],
            (string)$row['description'],
            (int)$row['lecturer_id'],
            (int)($row['max_slots'] ?? 1),
            !empty($row['creator_id']) ? (int)$row['creator_id'] : null,
            new TopicSource((string)($row['source'] ?? 'lecturer')),
            new TopicStatus((string)($row['status'] ?? 'open')),
            new TopicApprovalStatus((string)($row['approval_status'] ?? 'approved')),
            new TopicType((string)($row['type'] ?? 'thesis')),
            $row['rejection_reason'] ?? null,
            $row['description_vector'] ?? null,
            $createdAt,
            $deletedAt,
            (bool)($row['is_deleted'] ?? false) || ($deletedAt !== null),
            !empty($row['course_id']) ? (int)$row['course_id'] : null,
            !empty($row['section_id']) ? (int)$row['section_id'] : null
        );
    }

    public function findById(int $id): ?Topic
    {
        $sql = "SELECT * FROM topics WHERE id = ? AND deleted_at IS NULL";
        $row = $this->db->fetchOne($sql, [$id]);
        if (!$row) {
            return null;
        }

        return $this->mapRowToTopic($row);
    }

    public function findOpenTopics(int $limit = 10, int $offset = 0, ?string $type = null, ?string $search = null): array
    {
        $limit = max(1, $limit);
        $offset = max(0, $offset);

        $where = ["status = 'open'", "approval_status = 'approved'", "deleted_at IS NULL"];
        $params = [];

        if ($type !== null && in_array($type, ['thesis', 'internship', 'course_project'], true)) {
            $where[] = "type = ?";
            $params[] = $type;
        }

        if ($search !== null && trim($search) !== '') {
            $where[] = "(title LIKE ? OR description LIKE ?)";
            $params[] = '%' . trim($search) . '%';
            $params[] = '%' . trim($search) . '%';
        }

        $whereSql = implode(' AND ', $where);
        $sql = "SELECT * FROM topics WHERE {$whereSql} ORDER BY id DESC LIMIT {$limit} OFFSET {$offset}";
        $rows = $this->db->fetchAll($sql, $params);

        $topics = [];
        foreach ($rows as $row) {
            $topics[] = $this->mapRowToTopic($row);
        }

        return $topics;
    }

    public function countOpenTopics(?string $type = null, ?string $search = null): int
    {
        $where = ["status = 'open'", "approval_status = 'approved'", "deleted_at IS NULL"];
        $params = [];

        if ($type !== null && in_array($type, ['thesis', 'internship', 'course_project'], true)) {
            $where[] = "type = ?";
            $params[] = $type;
        }

        if ($search !== null && trim($search) !== '') {
            $where[] = "(title LIKE ? OR description LIKE ?)";
            $params[] = '%' . trim($search) . '%';
            $params[] = '%' . trim($search) . '%';
        }

        $whereSql = implode(' AND ', $where);
        $sql = "SELECT COUNT(*) as total FROM topics WHERE {$whereSql}";
        $row = $this->db->fetchOne($sql, $params);

        return (int)($row['total'] ?? 0);
    }

    public function findByLecturerId(int $lecturerId, bool $includeDeleted = false): array
    {
        $where = "lecturer_id = ?";
        if (!$includeDeleted) {
            $where .= " AND deleted_at IS NULL";
        }

        $sql = "SELECT * FROM topics WHERE {$where} ORDER BY id DESC";
        $rows = $this->db->fetchAll($sql, [$lecturerId]);

        $topics = [];
        foreach ($rows as $row) {
            $topics[] = $this->mapRowToTopic($row);
        }

        return $topics;
    }

    public function findAll(int $limit = 50, int $offset = 0, array $filters = []): array
    {
        $limit = max(1, $limit);
        $offset = max(0, $offset);

        $where = ["deleted_at IS NULL"];
        $params = [];

        if (!empty($filters['type']) && in_array($filters['type'], ['thesis', 'internship', 'course_project'], true)) {
            $where[] = "type = ?";
            $params[] = $filters['type'];
        }
        if (!empty($filters['section_id'])) {
            $where[] = "section_id = ?";
            $params[] = (int)$filters['section_id'];
        }
        if (!empty($filters['course_id'])) {
            $where[] = "course_id = ?";
            $params[] = (int)$filters['course_id'];
        }

        if (!empty($filters['status']) && in_array($filters['status'], ['open', 'closed'], true)) {
            $where[] = "status = ?";
            $params[] = $filters['status'];
        }

        if (!empty($filters['approval_status']) && in_array($filters['approval_status'], ['pending', 'approved', 'rejected'], true)) {
            $where[] = "approval_status = ?";
            $params[] = $filters['approval_status'];
        }

        if (!empty($filters['source']) && in_array($filters['source'], ['lecturer', 'student'], true)) {
            $where[] = "source = ?";
            $params[] = $filters['source'];
        }

        if (!empty($filters['search'])) {
            $where[] = "(title LIKE ? OR description LIKE ?)";
            $params[] = '%' . trim($filters['search']) . '%';
            $params[] = '%' . trim($filters['search']) . '%';
        }

        $whereSql = implode(' AND ', $where);
        $sql = "SELECT * FROM topics WHERE {$whereSql} ORDER BY id DESC LIMIT {$limit} OFFSET {$offset}";
        $rows = $this->db->fetchAll($sql, $params);

        $topics = [];
        foreach ($rows as $row) {
            $topics[] = $this->mapRowToTopic($row);
        }

        return $topics;
    }

    public function countAll(array $filters = []): int
    {
        $where = ["deleted_at IS NULL"];
        $params = [];

        if (!empty($filters['type']) && in_array($filters['type'], ['thesis', 'internship', 'course_project'], true)) {
            $where[] = "type = ?";
            $params[] = $filters['type'];
        }
        if (!empty($filters['section_id'])) {
            $where[] = "section_id = ?";
            $params[] = (int)$filters['section_id'];
        }
        if (!empty($filters['course_id'])) {
            $where[] = "course_id = ?";
            $params[] = (int)$filters['course_id'];
        }

        if (!empty($filters['status']) && in_array($filters['status'], ['open', 'closed'], true)) {
            $where[] = "status = ?";
            $params[] = $filters['status'];
        }

        if (!empty($filters['approval_status']) && in_array($filters['approval_status'], ['pending', 'approved', 'rejected'], true)) {
            $where[] = "approval_status = ?";
            $params[] = $filters['approval_status'];
        }

        if (!empty($filters['source']) && in_array($filters['source'], ['lecturer', 'student'], true)) {
            $where[] = "source = ?";
            $params[] = $filters['source'];
        }

        if (!empty($filters['search'])) {
            $where[] = "(title LIKE ? OR description LIKE ?)";
            $params[] = '%' . trim($filters['search']) . '%';
            $params[] = '%' . trim($filters['search']) . '%';
        }

        $whereSql = implode(' AND ', $where);
        $sql = "SELECT COUNT(*) as total FROM topics WHERE {$whereSql}";
        $row = $this->db->fetchOne($sql, $params);

        return (int)($row['total'] ?? 0);
    }

    public function save(Topic $topic): int
    {
        if ($topic->getId() === null) {
            $sql = "INSERT INTO topics 
                    (title, description, max_slots, lecturer_id, creator_id, source, status, approval_status, rejection_reason, type, course_id, section_id, description_vector, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";

            $this->db->execute($sql, [
                $topic->getTitle(),
                $topic->getDescription(),
                $topic->getMaxSlots(),
                $topic->getLecturerId(),
                $topic->getCreatorId(),
                $topic->getSource()->getValue(),
                $topic->getStatus()->getValue(),
                $topic->getApprovalStatus()->getValue(),
                $topic->getRejectionReason(),
                $topic->getType()->getValue(),
                $topic->getCourseId(),
                $topic->getSectionId(),
                $topic->getDescriptionVector(),
            ]);

            return (int)$this->db->getPdo()->lastInsertId();
        }

        $sql = "UPDATE topics 
                SET title = ?, 
                    description = ?, 
                    max_slots = ?, 
                    lecturer_id = ?, 
                    creator_id = ?, 
                    source = ?, 
                    status = ?, 
                    approval_status = ?, 
                    rejection_reason = ?, 
                    type = ?, 
                    course_id = ?, 
                    section_id = ?, 
                    description_vector = ? 
                WHERE id = ?";

        $this->db->execute($sql, [
            $topic->getTitle(),
            $topic->getDescription(),
            $topic->getMaxSlots(),
            $topic->getLecturerId(),
            $topic->getCreatorId(),
            $topic->getSource()->getValue(),
            $topic->getStatus()->getValue(),
            $topic->getApprovalStatus()->getValue(),
            $topic->getRejectionReason(),
            $topic->getType()->getValue(),
            $topic->getCourseId(),
            $topic->getSectionId(),
            $topic->getDescriptionVector(),
            $topic->getId(),
        ]);

        return $topic->getId();
    }

    public function softDelete(int $id, ?int $lecturerId = null): bool
    {
        $sql = "UPDATE topics SET deleted_at = CURRENT_TIMESTAMP, is_deleted = 1 WHERE id = ?";
        $params = [$id];

        if ($lecturerId !== null) {
            $sql .= " AND lecturer_id = ?";
            $params[] = $lecturerId;
        }

        return $this->db->execute($sql, $params) > 0;
    }

    public function checkTitleDuplication(string $title, int $yearsLookback = 5): array
    {
        $years = (int)$yearsLookback;
        $cleanTitle = trim($title);

        // 1. Kiểm tra trùng khớp chính xác (Exact match)
        $sql = "SELECT id, title, created_at FROM topics 
                WHERE title = ? 
                AND created_at >= DATE_SUB(NOW(), INTERVAL {$years} YEAR)
                AND (deleted_at IS NULL AND is_deleted = 0)";
        $exactMatches = $this->db->fetchAll($sql, [$cleanTitle]);

        if (!empty($exactMatches)) {
            return [
                'is_duplicate' => true,
                'type'         => 'exact',
                'matches'      => $exactMatches,
            ];
        }

        // 2. Kiểm tra trùng lặp từ khóa mờ (Fuzzy/Keyword match)
        $keywords = explode(' ', $cleanTitle);
        $stopWords = ['trong', 'ngoài', 'những', 'các', 'được', 'hoàn', 'toàn', 'chưa', 'từng', 'tiêu', 'theo', 'trên', 'dưới', 'giữa', 'nhiều', 'khác', 'cuối', 'đầu'];
        $importantKeywords = array_values(array_filter($keywords, fn($k) => mb_strlen(trim($k)) > 3 && !in_array(mb_strtolower(trim($k)), $stopWords, true)));

        if (count($importantKeywords) > 0) {
            $likeParts = array_map(fn($k) => "title LIKE ?", $importantKeywords);
            $sqlFuzzy = "SELECT id, title, created_at FROM topics 
                         WHERE (" . implode(' OR ', $likeParts) . ")
                         AND created_at >= DATE_SUB(NOW(), INTERVAL {$years} YEAR)
                         AND (deleted_at IS NULL AND is_deleted = 0)
                         LIMIT 5";

            $params = array_map(fn($k) => "%" . trim($k) . "%", $importantKeywords);
            $fuzzyMatches = $this->db->fetchAll($sqlFuzzy, $params);

            if (count($fuzzyMatches) >= 3) {
                return [
                    'is_duplicate' => true,
                    'type'         => 'semantic_warning',
                    'matches'      => $fuzzyMatches,
                ];
            }
        }

        return [
            'is_duplicate' => false,
            'type'         => 'none',
            'matches'      => [],
        ];
    }

    public function countActiveStudentsOnTopic(int $topicId): int
    {
        $sql = "SELECT COUNT(DISTINCT COALESCE(r.group_id, r.id)) as count
                FROM registrations r
                WHERE r.topic_id = ? AND r.status IN ('pending', 'approved', 'in_progress', 'completed')";
        $row = $this->db->fetchOne($sql, [$topicId]);
        return (int)($row['count'] ?? 0);
    }

    public function findTopicsBySection(int $sectionId, bool $onlyOpenApproved = true): array
    {
        $where = ['section_id = ?', 'deleted_at IS NULL'];
        if ($onlyOpenApproved) {
            $where[] = "status = 'open'";
            $where[] = "approval_status = 'approved'";
        }
        $rows = $this->db->fetchAll(
            'SELECT * FROM topics WHERE ' . implode(' AND ', $where) . ' ORDER BY id DESC',
            [$sectionId]
        );
        return array_map([$this, 'mapRowToTopic'], $rows);
    }
}
