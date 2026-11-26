<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Academic\Infrastructure;

use DateTimeImmutable;
use SmartThesis\Modules\Academic\Domain\AcademicRound;
use SmartThesis\Modules\Academic\Domain\AcademicRoundRepositoryInterface;
use SmartThesis\Modules\Academic\Domain\AcademicYear;
use SmartThesis\Modules\Academic\Domain\Semester;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

/**
 * SqlAcademicRoundRepository — Triển khai lưu trữ và truy vấn đợt đăng ký từ bảng `registration_rounds`.
 */
class SqlAcademicRoundRepository implements AcademicRoundRepositoryInterface
{
    private DatabaseConnection $db;

    public function __construct(?DatabaseConnection $db = null)
    {
        $this->db = $db ?? DatabaseConnection::getInstance();
    }

    private function mapRowToRound(array $row): AcademicRound
    {
        $startDate = new DateTimeImmutable((string)$row['start_date']);
        $endDate = new DateTimeImmutable((string)$row['end_date']);
        $createdAt = !empty($row['created_at']) ? new DateTimeImmutable((string)$row['created_at']) : null;

        return new AcademicRound(
            (int)$row['id'],
            new Semester((string)$row['semester']),
            new AcademicYear((string)$row['academic_year']),
            $startDate,
            $endDate,
            (string)($row['status'] ?? 'open'),
            $row['research_directions'] ?? null,
            $row['quotas'] ?? null,
            $row['supervisors'] ?? null,
            $row['supplemental_info'] ?? null,
            $createdAt
        );
    }

    public function findCurrentOpen(): ?AcademicRound
    {
        $sql = "SELECT * FROM registration_rounds
                WHERE status = 'open'
                  AND (start_date IS NULL OR start_date <= NOW())
                  AND (end_date IS NULL OR end_date >= NOW())
                ORDER BY id DESC LIMIT 10";
        $rows = $this->db->fetchAll($sql);
        foreach ($rows as $row) {
            try {
                $round = $this->mapRowToRound($row);
                if (!$round->isExpired()) {
                    return $round;
                }
            } catch (\InvalidArgumentException) {
                continue;
            }
        }

        return null;
    }

    public function findById(int $id): ?AcademicRound
    {
        $sql = "SELECT * FROM registration_rounds WHERE id = ?";
        $row = $this->db->fetchOne($sql, [$id]);
        if (!$row) {
            return null;
        }

        return $this->mapRowToRound($row);
    }

    public function findAll(): array
    {
        $sql = "SELECT * FROM registration_rounds ORDER BY start_date DESC";
        $rows = $this->db->fetchAll($sql);

        $rounds = [];
        foreach ($rows as $row) {
            $rounds[] = $this->mapRowToRound($row);
        }

        return $rounds;
    }

    public function save(AcademicRound $round): int
    {
        $startDateStr = $round->getStartDate()->format('Y-m-d H:i:s');
        $endDateStr = $round->getEndDate()->format('Y-m-d H:i:s');

        if ($round->getId() === null) {
            $sql = "INSERT INTO registration_rounds 
                    (semester, academic_year, start_date, end_date, status, research_directions, quotas, supervisors, supplemental_info) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $this->db->execute($sql, [
                $round->getSemester()->getValue(),
                $round->getAcademicYear()->getValue(),
                $startDateStr,
                $endDateStr,
                $round->getStatus(),
                $round->getResearchDirections(),
                $round->getQuotas(),
                $round->getSupervisors(),
                $round->getSupplementalInfo(),
            ]);

            return (int)$this->db->getPdo()->lastInsertId();
        }

        $sql = "UPDATE registration_rounds 
                SET semester = ?, academic_year = ?, start_date = ?, end_date = ?, status = ?, 
                    research_directions = ?, quotas = ?, supervisors = ?, supplemental_info = ? 
                WHERE id = ?";

        $this->db->execute($sql, [
            $round->getSemester()->getValue(),
            $round->getAcademicYear()->getValue(),
            $startDateStr,
            $endDateStr,
            $round->getStatus(),
            $round->getResearchDirections(),
            $round->getQuotas(),
            $round->getSupervisors(),
            $round->getSupplementalInfo(),
            $round->getId(),
        ]);

        return $round->getId();
    }

    public function close(int $id): bool
    {
        $sql = "UPDATE registration_rounds SET status = 'closed' WHERE id = ?";
        return $this->db->execute($sql, [$id]) > 0;
    }

    public function open(int $id): bool
    {
        $sql = "UPDATE registration_rounds SET status = 'open' WHERE id = ?";
        return $this->db->execute($sql, [$id]) > 0;
    }

    public function updateCurrentRoundEndDate(string $endDate): bool
    {
        $sql = "UPDATE registration_rounds SET end_date = ? WHERE status = 'open' ORDER BY id DESC LIMIT 1";
        return $this->db->execute($sql, [$endDate]) > 0;
    }

    public function delete(int $id): bool
    {
        $refs = $this->db->fetchOne(
            "SELECT (
                (SELECT COUNT(*) FROM registrations WHERE round_id = ?) +
                (SELECT COUNT(*) FROM course_sections WHERE round_id = ?) +
                (SELECT COUNT(*) FROM defenses WHERE round_id = ?) +
                (SELECT COUNT(*) FROM defense_councils WHERE round_id = ?) +
                (SELECT COUNT(*) FROM topic_offerings WHERE round_id = ?)
            ) AS ref_count",
            [$id, $id, $id, $id, $id]
        );
        if ((int)($refs['ref_count'] ?? 0) > 0) {
            return false;
        }
        $sql = "DELETE FROM registration_rounds WHERE id = ?";
        return $this->db->execute($sql, [$id]) > 0;
    }

    public function countRegistrationsBetween(DateTimeImmutable $start, DateTimeImmutable $end): int
    {
        $row = $this->db->fetchOne(
            'SELECT COUNT(*) AS count FROM registrations WHERE section_id IS NULL AND registration_date BETWEEN ? AND ?',
            [$start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s')]
        );
        return (int)($row['count'] ?? 0);
    }

    public function countRegistrationsByRound(int $roundId): int
    {
        $row = $this->db->fetchOne(
            'SELECT COUNT(*) AS count FROM registrations WHERE round_id = ? AND section_id IS NULL',
            [$roundId]
        );
        return (int)($row['count'] ?? 0);
    }
}
