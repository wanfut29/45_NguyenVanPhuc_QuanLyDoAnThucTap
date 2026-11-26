<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Submission\Infrastructure;

use DateTimeImmutable;
use SmartThesis\Modules\Submission\Domain\WeeklyReport;
use SmartThesis\Modules\Submission\Domain\WeeklyReportRepositoryInterface;
use SmartThesis\Modules\Submission\Domain\WeeklyReportStatus;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

/**
 * SqlWeeklyReportRepository — Triển khai WeeklyReportRepositoryInterface trên MySQL.
 *
 * Tương tác trực tiếp trên bảng `weekly_reports`.
 */
class SqlWeeklyReportRepository implements WeeklyReportRepositoryInterface
{
    private DatabaseConnection $db;

    public function __construct(?DatabaseConnection $db = null)
    {
        $this->db = $db ?? DatabaseConnection::getInstance();
    }

    public function save(WeeklyReport $report): int
    {
        if ($report->getId() === null) {
            $sql = "INSERT INTO weekly_reports (
                        registration_id, week_number, report_paper, report_product,
                        file_path, lecturer_comment, status, created_at,
                        plagiarism_score, integrity_report_url
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $this->db->execute($sql, [
                $report->getRegistrationId(),
                $report->getWeekNumber(),
                $report->getReportPaper(),
                $report->getReportProduct(),
                $report->getFilePath(),
                $report->getLecturerComment(),
                $report->getStatus()->getValue(),
                $report->getCreatedAt()->format('Y-m-d H:i:s'),
                $report->getPlagiarismScore(),
                $report->getIntegrityReportUrl()
            ]);

            $newId = (int)$this->db->lastInsertId();
            $report->setId($newId);
            return $newId;
        }

        $sql = "UPDATE weekly_reports SET 
                    report_paper = ?, 
                    report_product = ?, 
                    file_path = ?, 
                    lecturer_comment = ?, 
                    status = ?, 
                    created_at = ?, 
                    plagiarism_score = ?, 
                    integrity_report_url = ?
                WHERE id = ?";

        $this->db->execute($sql, [
            $report->getReportPaper(),
            $report->getReportProduct(),
            $report->getFilePath(),
            $report->getLecturerComment(),
            $report->getStatus()->getValue(),
            $report->getCreatedAt()->format('Y-m-d H:i:s'),
            $report->getPlagiarismScore(),
            $report->getIntegrityReportUrl(),
            $report->getId()
        ]);

        return $report->getId();
    }

    public function findById(int $id): ?WeeklyReport
    {
        $sql = "SELECT * FROM weekly_reports WHERE id = ?";
        $row = $this->db->fetchOne($sql, [$id]);
        if (!$row) {
            return null;
        }

        return $this->mapRowToWeeklyReport($row);
    }

    public function findByRegistrationAndWeek(int $registrationId, int $weekNumber): ?WeeklyReport
    {
        $sql = "SELECT * FROM weekly_reports WHERE registration_id = ? AND week_number = ? LIMIT 1";
        $row = $this->db->fetchOne($sql, [$registrationId, $weekNumber]);
        if (!$row) {
            return null;
        }

        return $this->mapRowToWeeklyReport($row);
    }

    public function findByRegistrationId(int $registrationId): array
    {
        $sql = "SELECT * FROM weekly_reports WHERE registration_id = ? ORDER BY week_number ASC";
        $rows = $this->db->fetchAll($sql, [$registrationId]);

        $reports = [];
        foreach ($rows as $row) {
            $reports[] = $this->mapRowToWeeklyReport($row);
        }

        return $reports;
    }

    public function reviewReport(int $reportId, string $status, ?string $comment = null): void
    {
        $sql = "UPDATE weekly_reports SET status = ?, lecturer_comment = ? WHERE id = ?";
        $this->db->execute($sql, [$status, $comment, $reportId]);
    }

    private function mapRowToWeeklyReport(array $row): WeeklyReport
    {
        $createdAt = !empty($row['created_at'])
            ? new DateTimeImmutable((string)$row['created_at'])
            : new DateTimeImmutable();

        $plagiarismScore = isset($row['plagiarism_score']) ? (float)$row['plagiarism_score'] : null;

        return new WeeklyReport(
            (int)$row['id'],
            (int)$row['registration_id'],
            (int)$row['week_number'],
            (string)($row['report_paper'] ?? ''),
            (string)($row['report_product'] ?? ''),
            $row['file_path'] ?? null,
            $row['lecturer_comment'] ?? null,
            new WeeklyReportStatus((string)($row['status'] ?? 'pending')),
            $createdAt,
            $plagiarismScore,
            $row['integrity_report_url'] ?? null
        );
    }
}
