<?php
declare(strict_types=1);

/** Legacy application scope. Identity originates only from the existing server session. */
require_once __DIR__ . '/AiExternalProcessingPolicy.php';

final class AiProductDisclosureScope
{
    private function __construct(private PDO $db, private array $actor) {}

    public static function fromServerSession(PDO $db): self
    {
        if (!function_exists('currentUser') || !function_exists('isLoggedIn') || !isLoggedIn()) {
            self::deny('RESOURCE_ACCESS_DENIED');
        }
        $id = self::resourceId(currentUser());
        $stmt = $db->prepare('SELECT id, role, is_active, account_status, deleted_at, is_deleted, thesis_eligible FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $actor = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$actor || !(bool)$actor['is_active'] || $actor['account_status'] !== 'active'
            || $actor['deleted_at'] !== null || (bool)$actor['is_deleted']) {
            self::deny('RESOURCE_ACCESS_DENIED');
        }
        return new self($db, $actor);
    }

    public static function resourceId(mixed $value): int
    {
        if ((!is_int($value) && !is_string($value))
            || !preg_match('/^[1-9][0-9]{0,9}$/D', (string)$value)
            || (int)$value > 2147483647) {
            self::deny('RESOURCE_ACCESS_DENIED');
        }
        return (int)$value;
    }

    public function actorId(): int { return (int)$this->actor['id']; }

    public function requireStudentSelf(mixed $studentId): void
    {
        $this->refreshActor();
        if ($this->actor['role'] !== 'student' || self::resourceId($studentId) !== $this->actorId()) {
            self::deny('RESOURCE_ACCESS_DENIED');
        }
    }

    /** Approved catalog scope precedes cosine/keyword scoring and cache return. */
    public function visibleTopic(mixed $topicId): array
    {
        $this->requireStudentSelf($this->actorId());
        $stmt = $this->db->prepare("SELECT t.id, t.title, t.description, t.type FROM topics t
            JOIN users u ON u.id = t.lecturer_id
            WHERE t.id = ? AND t.approval_status = 'approved' AND t.status = 'open'
            AND t.deleted_at IS NULL AND t.is_deleted = 0
            AND u.is_active = 1 AND u.deleted_at IS NULL AND u.is_deleted = 0
            AND (? = 1 OR t.type = 'internship')");
        $stmt->execute([self::resourceId($topicId), (int)$this->actor['thesis_eligible']]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) { self::deny('RESOURCE_ACCESS_DENIED'); }
        return $row;
    }

    public function ownedTopic(mixed $topicId): array
    {
        $this->refreshActor();
        if ($this->actor['role'] !== 'lecturer') { self::deny('RESOURCE_ACCESS_DENIED'); }
        $stmt = $this->db->prepare('SELECT id, title, description FROM topics WHERE id = ? AND lecturer_id = ? AND deleted_at IS NULL AND is_deleted = 0');
        $stmt->execute([self::resourceId($topicId), $this->actorId()]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) { self::deny('RESOURCE_ACCESS_DENIED'); }
        return $row;
    }

    public function selfDeclaredSkills(): array
    {
        $this->requireStudentSelf($this->actorId());
        $stmt = $this->db->prepare('SELECT skills FROM users WHERE id = ?');
        $stmt->execute([$this->actorId()]);
        return ['skills' => (string)$stmt->fetchColumn()];
    }

    private static function deny(string $code): never
    {
        AiExternalProcessingPolicy::recordDenied('AI_RESOURCE_ACCESS_DENIED');
        throw new DomainException($code);
    }

    private function refreshActor(): void
    {
        if (!isLoggedIn() || currentUser() !== $this->actorId()) {
            self::deny('RESOURCE_ACCESS_DENIED');
        }
        $stmt = $this->db->prepare('SELECT id, role, is_active, account_status, deleted_at, is_deleted, thesis_eligible FROM users WHERE id = ?');
        $stmt->execute([$this->actorId()]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row || !(bool)$row['is_active'] || $row['account_status'] !== 'active'
            || $row['deleted_at'] !== null || (bool)$row['is_deleted']) {
            self::deny('RESOURCE_ACCESS_DENIED');
        }
        $this->actor = $row;
    }

    /** Neither coincident primary keys nor email equality is an account binding. */
    public function requireEnterpriseContext(): never
    {
        throw new DomainException('B2B_IDENTITY_MAPPING_REQUIRES_DOMAIN_DECISION');
    }

    /** Active student/vector existence is not a discovery/share grant. */
    public static function requireCandidateDiscovery(): never
    {
        self::deny('CANDIDATE_VISIBILITY_NOT_AUTHORIZED');
    }
}
