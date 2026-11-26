<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Infrastructure;

use SmartThesis\Modules\Evaluation\Domain\EnterpriseEvaluationRepositoryInterface;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

final class SqlEnterpriseEvaluationRepository implements EnterpriseEvaluationRepositoryInterface
{
    public function __construct(private ?DatabaseConnection $db = null) { $this->db ??= DatabaseConnection::getInstance(); }
    public function begin(): bool { return $this->db->beginTransaction(); }
    public function commit(): bool { return $this->db->commit(); }
    public function rollBack(): bool { return $this->db->rollBack(); }
    public function inTransaction(): bool { return $this->db->inTransaction(); }
    public function lockInternship(int $internshipId): ?array
    { return $this->db->fetchOne('SELECT ei.enterprise_id,ei.is_locked,u.username AS student_code FROM enterprise_internships ei JOIN users u ON ei.student_id=u.id WHERE ei.id=? FOR UPDATE', [$internshipId]); }
    public function saveEvaluation(int $internshipId, array $scores, float $total): void
    {
        if (!is_finite($total) || $total < 0.0 || $total > 10.0 || count($scores) !== 13) {
            throw new \DomainException('Điểm đánh giá doanh nghiệp phải gồm 13 tiêu chí trong miền [0, 10].');
        }
        foreach ($scores as $val) {
            if (!is_numeric($val) || !is_finite((float)$val) || (float)$val < 0.0 || (float)$val > 10.0) {
                throw new \DomainException('Mỗi tiêu chí đánh giá doanh nghiệp phải nằm trong miền [0, 10].');
            }
        }
        $columns = implode(',', array_map(fn (int $i): string => "criteria_{$i}", range(1, 13)));
        $normalizedScores = array_map(static fn (mixed $v): float => round((float)$v, 2), array_values($scores));
        $columnIntScores = array_map(static fn (float $v): int => (int)round($v), $normalizedScores);
        $scoreJson = json_encode($normalizedScores, JSON_UNESCAPED_UNICODE);
        // Lock under non-unique internship_id key so repeat or concurrent writes update deterministically instead of duplicating rows.
        $existing = $this->db->fetchOne('SELECT id FROM enterprise_evaluations WHERE internship_id=? ORDER BY id DESC FOR UPDATE', [$internshipId]);
        if ($existing) {
            $assignments = implode(',', array_map(fn (int $i): string => "criteria_{$i}=?", range(1, 13)));
            $this->db->execute(
                "UPDATE enterprise_evaluations SET score_json=?,{$assignments},total_score=? WHERE id=?",
                array_merge([$scoreJson], $columnIntScores, [$total, (int)$existing['id']])
            );
            return;
        }
        $placeholders = implode(',', array_fill(0, 16, '?'));
        $this->db->execute(
            "INSERT INTO enterprise_evaluations (internship_id,score_json,{$columns},total_score) VALUES ({$placeholders})",
            array_merge([$internshipId, $scoreJson], $columnIntScores, [$total])
        );
    }
    public function lockWithSignature(int $internshipId, string $signature, string $signedAt, float $total): void
    { $this->db->execute("UPDATE enterprise_internships SET status='completed',digital_signature=?,is_locked=1,signed_at=?,score=? WHERE id=? AND is_locked=0", [$signature, $signedAt, $total, $internshipId]); }
    public function findSigned(int $internshipId): ?array
    {
        return $this->db->fetchOne(
            'SELECT ei.digital_signature,ei.is_locked,ei.signed_at,ei.score,u.username AS student_code,'
            . 'ee.score_json,ee.criteria_1,ee.criteria_2,ee.criteria_3,ee.criteria_4,ee.criteria_5,ee.criteria_6,'
            . 'ee.criteria_7,ee.criteria_8,ee.criteria_9,ee.criteria_10,ee.criteria_11,ee.criteria_12,ee.criteria_13 '
            . 'FROM enterprise_internships ei JOIN users u ON ei.student_id=u.id '
            . 'LEFT JOIN enterprise_evaluations ee ON ee.id=(SELECT MAX(id) FROM enterprise_evaluations WHERE internship_id=ei.id) '
            . 'WHERE ei.id=?',
            [$internshipId]
        );
    }
    public function getOwnerId(int $internshipId): ?int
    { $row = $this->db->fetchOne('SELECT enterprise_id FROM enterprise_internships WHERE id=?', [$internshipId]); return $row ? (int)$row['enterprise_id'] : null; }
}
