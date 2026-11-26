<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Infrastructure\Persistence;

use PDO;
use SmartThesis\Modules\Identity\Domain\Role;
use SmartThesis\Modules\Identity\Domain\UserIdentity;
use SmartThesis\Modules\Intelligence\Domain\Port\AuthorizedTopicCandidateSourceInterface;
use SmartThesis\Modules\Intelligence\Domain\ReadModel\TopicIntelligenceView;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

/**
 * SqlAuthorizedTopicCandidateSource — Authoritative candidate retrieval scoped by actor authorization.
 * 
 * Strict Invariant:
 * Actor -> Authorization -> Candidate Scope -> Retrieval
 * The database remains the single source of truth for academic authorization.
 * Excludes deleted, inactive, or unapproved topics according to actor role before any ranking occurs.
 */
class SqlAuthorizedTopicCandidateSource implements AuthorizedTopicCandidateSourceInterface
{
    /** @var PDO|object */
    private object $pdo;

    public function __construct(?object $pdo = null)
    {
        $this->pdo = $pdo ?? DatabaseConnection::getInstance()->getPdo();
    }

    /**
     * @param UserIdentity $actor
     * @param array<string, mixed> $filters
     * @return TopicIntelligenceView[]
     */
    public function getAuthorizedCandidates(UserIdentity $actor, array $filters = []): array
    {
        $roleName = $actor->getRoleName();

        // Security boundary: IT Administrator possesses zero academic retrieval authority
        if ($roleName === Role::IT_ADMIN) {
            return [];
        }

        // UserIdentity does not carry an authoritative enterprise tenant identifier,
        // and enterprise-owned topics live in the separate enterprise_topics table.
        // Treating the actor/user ID as enterprise_id would invent an identity mapping
        // and could expose another tenant's records. Until Academic Core provides that
        // mapping explicitly, enterprise retrieval through this topics source must fail
        // closed before any SQL query or ranking is attempted.
        if ($roleName === Role::ENTERPRISE) {
            return [];
        }

        $conditions = ["deleted_at IS NULL"];
        $params = [];

        // Role-based visibility scoping
        if ($roleName === Role::STUDENT) {
            // Students can only see approved, open topics:
            // - thesis/internship with section_id IS NULL
            // - course_project ONLY when enrolled in the topic's section
            $conditions[] = "status = 'open'";
            $conditions[] = "approval_status = 'approved'";
            $conditions[] = "((section_id IS NULL AND type IN ('thesis', 'internship')) OR (type = 'course_project' AND section_id IS NOT NULL AND EXISTS (SELECT 1 FROM course_section_enrollments cse WHERE cse.section_id = topics.section_id AND cse.student_id = :enrolled_student_id AND cse.status = 'enrolled')))";
            $params[':enrolled_student_id'] = $actor->getId();
        } elseif ($roleName === Role::LECTURER) {
            // Lecturers see their own created topics (any approval status) plus public open approved topics
            $conditions[] = "((lecturer_id = :lecturer_id) OR (status = 'open' AND approval_status = 'approved'))";
            $params[':lecturer_id'] = $actor->getId();
        } elseif (in_array($roleName, [Role::DEAN, Role::SECRETARY, Role::ADMIN], true)) {
            // Academic management sees approved non-deleted topics
            $conditions[] = "approval_status = 'approved'";
        } else {
            // Unknown or unauthorized role: fail closed
            return [];
        }

        // Apply academic filters
        if (!empty($filters['type']) && in_array($filters['type'], ['thesis', 'internship', 'course_project'], true)) {
            $conditions[] = "type = :type";
            $params[':type'] = $filters['type'];
        }

        if (isset($filters['section_id']) && is_numeric($filters['section_id']) && (int)$filters['section_id'] > 0) {
            $conditions[] = "section_id = :section_id";
            $params[':section_id'] = (int)$filters['section_id'];
        }

        if (!empty($filters['status']) && in_array($filters['status'], ['open', 'closed'], true)) {
            $conditions[] = "status = :status";
            $params[':status'] = $filters['status'];
        }

        $whereClause = implode(' AND ', $conditions);
        $sql = "SELECT id, title, description, type, lecturer_id, description_vector FROM topics WHERE {$whereClause} ORDER BY id DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $views = [];
        foreach ($rows as $row) {
            $views[] = new TopicIntelligenceView(
                (int)$row['id'],
                (string)$row['title'],
                (string)$row['description'],
                (string)($row['type'] ?? 'thesis'),
                null,
                1,
                isset($row['description_vector']) ? (string)$row['description_vector'] : null,
                (int)($row['lecturer_id'] ?? 1)
            );
        }

        return $views;
    }
}
