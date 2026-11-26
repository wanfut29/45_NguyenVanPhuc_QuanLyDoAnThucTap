<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Infrastructure;

use SmartThesis\Modules\Registration\Domain\IntroductionLetterRepositoryInterface;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

final class SqlIntroductionLetterRepository implements IntroductionLetterRepositoryInterface
{
    public function __construct(private ?DatabaseConnection $db = null) { $this->db ??= DatabaseConnection::getInstance(); }
    public function begin(): bool { return $this->db->beginTransaction(); }
    public function commit(): bool { return $this->db->commit(); }
    public function rollBack(): bool { return $this->db->rollBack(); }
    public function inTransaction(): bool { return $this->db->inTransaction(); }
    public function findActiveForStudent(int $studentId, bool $forUpdate = false): ?array
    {
        return $this->db->fetchOne(
            "SELECT * FROM introduction_letters WHERE student_id=? AND status IN ('pending', 'issued') ORDER BY id DESC LIMIT 1" . ($forUpdate ? ' FOR UPDATE' : ''),
            [$studentId]
        );
    }
    public function isStudentEligible(int $studentId, ?int $registrationId, ?int $topicApplicationId): bool
    {
        if ($topicApplicationId !== null && $topicApplicationId > 0) {
            return $this->db->fetchOne("SELECT id FROM topic_applications WHERE id=? AND student_id=? AND status='accepted'", [$topicApplicationId, $studentId]) !== null;
        }
        $params = [$studentId];
        $sql = "SELECT id FROM registrations WHERE student_id=? AND status IN ('approved', 'in_progress') AND section_id IS NULL";
        if ($registrationId !== null && $registrationId > 0) { $sql .= ' AND id=?'; $params[] = $registrationId; }
        return $this->db->fetchOne($sql . ' ORDER BY registration_date DESC LIMIT 1', $params) !== null;
    }
    public function enterpriseCapacity(int $enterpriseId, bool $forUpdate = false): ?array
    {
        $row = $this->db->fetchOne('SELECT id, max_letters FROM enterprises WHERE id=?' . ($forUpdate ? ' FOR UPDATE' : ''), [$enterpriseId]);
        if ($row === null) return null;
        $count = $this->db->fetchOne("SELECT COUNT(*) AS total FROM introduction_letters WHERE enterprise_id=? AND status='issued'", [$enterpriseId]);
        return ['maximum' => $row['max_letters'] ?? null, 'issued' => (int)($count['total'] ?? 0)];
    }
    public function hasCompleteStudentProfile(int $studentId): bool
    {
        return $this->db->fetchOne("SELECT id FROM users WHERE id=? AND NULLIF(TRIM(full_name),'') IS NOT NULL AND NULLIF(TRIM(username),'') IS NOT NULL AND NULLIF(TRIM(department),'') IS NOT NULL", [$studentId]) !== null;
    }
    public function createRequest(int $studentId, int $enterpriseId, ?int $registrationId, ?int $topicApplicationId): int
    {
        $this->db->execute("INSERT INTO introduction_letters (student_id, enterprise_id, registration_id, topic_application_id, status, sla_deadline) VALUES (?, ?, ?, ?, 'pending', DATE_ADD(NOW(), INTERVAL 2 DAY))", [$studentId, $enterpriseId, $registrationId, $topicApplicationId]);
        return $this->db->lastInsertId();
    }
    public function transition(int $letterId, string $fromStatus, string $toStatus, ?string $reason = null, ?string $batch = null, ?string $token = null): bool
    {
        if ($toStatus === 'issued') {
            return $this->db->execute("UPDATE introduction_letters SET status='issued', batch_number=?, qr_token=?, issued_at=NOW() WHERE id=? AND status=?", [$batch, $token, $letterId, $fromStatus]) === 1;
        }
        if (in_array($toStatus, ['canceled', 'lost'], true)) {
            return $this->db->execute(
                "UPDATE introduction_letters SET status=?, reason_for_status=? WHERE id=? AND status=? AND COALESCE(onboarded_status, 'pending') <> 'onboarded'",
                [$toStatus, $reason, $letterId, $fromStatus]
            ) === 1;
        }
        return $this->db->execute('UPDATE introduction_letters SET status=?, reason_for_status=? WHERE id=? AND status=?', [$toStatus, $reason, $letterId, $fromStatus]) === 1;
    }
    public function findByBatch(string $batch): array
    {
        return $this->db->fetchAll("SELECT il.*,u.full_name,e.name AS enterprise_name FROM introduction_letters il JOIN users u ON il.student_id=u.id JOIN enterprises e ON il.enterprise_id=e.id WHERE il.batch_number=? AND il.status='issued'", [$batch]);
    }
    public function auditStats(): array
    {
        return $this->db->fetchOne("SELECT COUNT(*) AS total,SUM(status='pending') AS pending,SUM(status='issued') AS issued,SUM(status='lost') AS lost,SUM(status='canceled') AS canceled,SUM(status='pending' AND sla_deadline<NOW()) AS overdue FROM introduction_letters") ?? [];
    }
    public function search(array $params, int $limit, int $offset): array
    {
        $where = ['1=1']; $values = [];
        if (!empty($params['q'])) { $where[] = '(u.full_name LIKE ? OR u.username LIKE ? OR e.name LIKE ? OR il.batch_number LIKE ?)'; $q = '%' . $params['q'] . '%'; array_push($values, $q, $q, $q, $q); }
        if (!empty($params['status'])) {
            $statuses = is_array($params['status']) ? array_values($params['status']) : [$params['status']];
            $where[] = 'il.status IN (' . implode(',', array_fill(0, count($statuses), '?')) . ')'; array_push($values, ...$statuses);
        }
        if (!empty($params['batch'])) { $where[] = 'il.batch_number=?'; $values[] = $params['batch']; }
        $limit = max(1, min(200, $limit)); $offset = max(0, $offset);
        $rows = $this->db->fetchAll(
            'SELECT il.*,u.full_name AS student_name,u.username AS student_code,e.name AS enterprise_name,r.status AS reg_status,ta.status AS ta_status FROM introduction_letters il JOIN users u ON il.student_id=u.id JOIN enterprises e ON il.enterprise_id=e.id LEFT JOIN registrations r ON il.registration_id=r.id LEFT JOIN topic_applications ta ON il.topic_application_id=ta.id WHERE ' . implode(' AND ', $where) . " ORDER BY il.created_at DESC LIMIT {$limit} OFFSET {$offset}",
            $values
        );
        foreach ($rows as &$row) {
            $row['is_eligible'] = in_array($row['reg_status'] ?? '', ['approved', 'in_progress', 'completed'], true)
                || ($row['ta_status'] ?? null) === 'accepted';
            $row['source_type'] = !empty($row['topic_application_id']) ? 'B2B' : 'INTERNAL';
            $row['onboarded_status'] = $row['onboarded_status'] ?? 'pending';
            $row['onboarded_at'] = $row['onboarded_at'] ?? null;
            $row['acceptance_form_pdf'] = $row['acceptance_form_pdf'] ?? null;
        }
        unset($row);
        return $rows;
    }
    public function findDetail(int $letterId): ?array
    {
        $row = $this->db->fetchOne('SELECT il.*,u.full_name AS student_name,u.username AS student_code,u.department,u.class_name,e.name AS enterprise_name,e.address AS enterprise_address,r.status AS reg_status,ta.status AS ta_status FROM introduction_letters il JOIN users u ON il.student_id=u.id JOIN enterprises e ON il.enterprise_id=e.id LEFT JOIN registrations r ON il.registration_id=r.id LEFT JOIN topic_applications ta ON il.topic_application_id=ta.id WHERE il.id=?', [$letterId]);
        if ($row !== null) {
            $row['is_eligible'] = in_array($row['reg_status'] ?? '', ['approved', 'in_progress', 'completed'], true)
                || ($row['ta_status'] ?? null) === 'accepted';
            $row['source_type'] = !empty($row['topic_application_id']) ? 'B2B' : 'INTERNAL';
            $row['onboarded_status'] = $row['onboarded_status'] ?? 'pending';
            $row['onboarded_at'] = $row['onboarded_at'] ?? null;
            $row['acceptance_form_pdf'] = $row['acceptance_form_pdf'] ?? null;
        }
        return $row;
    }
}
