<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Submission\Infrastructure;

use DateTimeImmutable;
use SmartThesis\Modules\Submission\Domain\FinalSubmission;
use SmartThesis\Modules\Submission\Domain\FinalSubmissionStatus;
use SmartThesis\Modules\Submission\Domain\Outline;
use SmartThesis\Modules\Submission\Domain\OutlineStatus;
use SmartThesis\Modules\Submission\Domain\PlagiarismStatus;
use SmartThesis\Modules\Submission\Domain\SubmissionRepositoryInterface;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

/**
 * SqlSubmissionRepository — Triển khai SubmissionRepositoryInterface trên MySQL.
 *
 * TUÂN THỦ NGHIÊM NGẶT RANH GIỚI M6.1:
 * - Thao tác trên bảng `submissions`
 * - Thao tác trên các cột downstream của `registrations` thuộc sở hữu của Submission:
 *   outline_file, outline_status, outline_vector, outline_content_hash,
 *   plagiarism_score, plagiarism_status, plagiarism_report, final_submission_status,
 * - TUYỆT ĐỐI KHÔNG chạm vào các cột Defense hay Evaluation.
 */
class SqlSubmissionRepository implements SubmissionRepositoryInterface, \SmartThesis\Modules\Submission\Domain\OutlineCheckStateRepositoryInterface
{
    private DatabaseConnection $db;

    public function __construct(?DatabaseConnection $db = null)
    {
        $this->db = $db ?? DatabaseConnection::getInstance();
    }

    private function syncGroupOutlineFields(int $registrationId): void
    {
        $src = $this->db->fetchOne(
            "SELECT group_id, topic_id, outline_file, outline_status, outline_vector, outline_content_hash, plagiarism_score, plagiarism_status, plagiarism_report
             FROM registrations
             WHERE id = ?
             LIMIT 1",
            [$registrationId]
        );
        if (!$src || empty($src['group_id'])) {
            return;
        }

        $this->db->execute(
            "UPDATE registrations SET
                outline_file = ?,
                outline_status = ?,
                outline_vector = ?,
                outline_content_hash = ?,
                plagiarism_score = ?,
                plagiarism_status = ?,
                plagiarism_report = ?
             WHERE group_id = ? AND topic_id = ? AND id != ?",
            [
                $src['outline_file'],
                $src['outline_status'],
                $src['outline_vector'],
                $src['outline_content_hash'],
                $src['plagiarism_score'],
                $src['plagiarism_status'],
                $src['plagiarism_report'],
                (int)$src['group_id'],
                (int)$src['topic_id'],
                $registrationId,
            ]
        );
    }

    private function syncGroupFinalSubmissionStatus(int $registrationId, string $status): void
    {
        $src = $this->db->fetchOne(
            "SELECT group_id, topic_id FROM registrations WHERE id = ? LIMIT 1",
            [$registrationId]
        );
        if (!$src || empty($src['group_id'])) {
            return;
        }

        $this->db->execute(
            "UPDATE registrations SET final_submission_status = ? WHERE group_id = ? AND topic_id = ? AND id != ?",
            [$status, (int)$src['group_id'], (int)$src['topic_id'], $registrationId]
        );
    }

    public function recordPendingOutlineCheck(int $registrationId, string $report): void
    {
        $this->db->execute("UPDATE registrations SET outline_status='pending', outline_vector=NULL,
            plagiarism_score=NULL, plagiarism_status='pending', plagiarism_report=? WHERE id=?", [$report,$registrationId]);
        $this->syncGroupOutlineFields($registrationId);
    }
    public function hasPassedOutlineCheck(int $registrationId): bool
    {
        $row = $this->db->fetchOne(
            "SELECT plagiarism_status, plagiarism_score, plagiarism_report, outline_content_hash FROM registrations WHERE id=?",
            [$registrationId]
        );
        if (!$row || $row['plagiarism_status'] !== 'passed') {
            return false;
        }
        $hash = (string)($row['outline_content_hash'] ?? '');
        if (preg_match('/^[a-f0-9]{64}$/D', $hash) !== 1) {
            return false;
        }
        if (is_numeric($row['plagiarism_score']) && is_finite((float)$row['plagiarism_score'])) {
            return true;
        }
        $env = json_decode((string)($row['plagiarism_report'] ?? ''), true);
        return is_array($env)
            && ($env['format'] ?? '') === 'MANUAL_FACULTY_INTEGRITY_CLEARED'
            && (int)($env['cleared_by'] ?? 0) > 0
            && ($env['content_hash'] ?? '') === $hash
            && $row['plagiarism_score'] === null;
    }

    public function markManualIntegrityCleared(int $registrationId, string $report): void
    {
        $this->db->execute(
            "UPDATE registrations SET outline_status='submitted', plagiarism_score=NULL, plagiarism_status='passed', plagiarism_report=? WHERE id=?",
            [$report, $registrationId]
        );
        $this->syncGroupOutlineFields($registrationId);
    }

    public function getOutlineIntegrityState(int $registrationId): ?array
    {
        return $this->db->fetchOne(
            "SELECT outline_status, plagiarism_status, plagiarism_score, plagiarism_report, outline_content_hash FROM registrations WHERE id=?",
            [$registrationId]
        );
    }

    public function saveOutlineScan(int $id, ?string $hash, ?array $vector): void
    {
        $this->db->execute("UPDATE registrations SET outline_content_hash=?, outline_vector=? WHERE id=?",[$hash,$vector===null ? null : json_encode($vector,JSON_THROW_ON_ERROR),$id]);
    }

    public function saveOutline(Outline $outline): void
    {
        $vectorJson = $outline->getVector() !== null ? json_encode($outline->getVector()) : null;

        $sql = "UPDATE registrations SET 
                    outline_file = ?, 
                    outline_status = ?, 
                    outline_vector = ?, 
                    outline_content_hash = ?
                WHERE id = ?";

        $this->db->execute($sql, [
            $outline->getFilePath(),
            $outline->getStatus()->getValue(),
            $vectorJson,
            $outline->getContentHash(),
            $outline->getRegistrationId()
        ]);
        $this->syncGroupOutlineFields($outline->getRegistrationId());
    }

    public function findOutlineByRegistrationId(int $registrationId): ?Outline
    {
        $sql = "SELECT id, outline_file, outline_status, outline_vector, outline_content_hash, rejection_reason
                FROM registrations 
                WHERE id = ?";

        $row = $this->db->fetchOne($sql, [$registrationId]);
        if (!$row || trim((string)($row['outline_file'] ?? '')) === '') {
            return null;
        }

        $vector = null;
        if (!empty($row['outline_vector'])) {
            $decoded = json_decode($row['outline_vector'], true);
            if (is_array($decoded)) {
                $vector = $decoded;
            }
        }

        return new Outline(
            (int)$row['id'],
            (string)($row['outline_file'] ?? ''),
            new OutlineStatus((string)($row['outline_status'] ?? 'none')),
            $row['outline_content_hash'] ?? null,
            $vector,
            $row['rejection_reason'] ?? null
        );
    }

    public function approveOutline(int $registrationId): void
    {
        $sql = "UPDATE registrations SET 
                    outline_status = 'approved'
                WHERE id = ?";

        $this->db->execute($sql, [$registrationId]);
        $this->syncGroupOutlineFields($registrationId);
    }

    public function rejectOutline(int $registrationId, string $reason): void
    {
        $sql = "UPDATE registrations SET 
                    outline_status = 'rejected' 
                WHERE id = ?";

        $this->db->execute($sql, [$registrationId]);
        $this->syncGroupOutlineFields($registrationId);
    }

    public function findOutlineVectors(int $excludeRegId): array
    {
        return $this->db->fetchAll("SELECT id,outline_vector FROM registrations WHERE id!=? AND outline_vector IS NOT NULL",[$excludeRegId]);
    }

    public function findRegistrationByOutlineHash(string $hash, int $excludeRegId): ?array
    {
        $sql = "SELECT id, student_id FROM registrations WHERE outline_content_hash = ? AND id != ? LIMIT 1";
        return $this->db->fetchOne($sql, [$hash, $excludeRegId]);
    }

    public function updateRegistrationPlagiarismResult(
        int $registrationId,
        float $score,
        string $status,
        ?string $report = null
    ): void {
        $sql = "UPDATE registrations SET 
                    plagiarism_score = ?, 
                    plagiarism_status = ?, 
                    plagiarism_report = ? 
                WHERE id = ?";

        $this->db->execute($sql, [$score, $status, $report, $registrationId]);
        $this->syncGroupOutlineFields($registrationId);
    }

    public function saveFinalIntegrity(FinalSubmission $submission): void
    {
        $isFailed = $submission->getPlagiarismStatus()->isFailed();
        $subStatus = $isFailed ? 'failed' : 'completed';

        $this->db->execute("UPDATE submissions SET copyright_hash=?, tsa_serial=?, plagiarism_score=?, plagiarism_status=?, plagiarism_details=? WHERE id=?", [
            $submission->getCopyrightHash(), $submission->getTsaSerial(), $submission->getPlagiarismScore(),
            $subStatus,
            $submission->getPlagiarismDetails(), $submission->getId()
        ]);
    }

    public function saveFinalSubmission(FinalSubmission $submission): int
    {
        $sql = "INSERT INTO submissions (
                    registration_id, file_path, file_name, note,
                    plagiarism_status, plagiarism_score, ai_generated_score,
                    integrity_report_url, copyright_hash, tsa_serial,
                    plagiarism_details, submitted_at, status, lecturer_comment
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $plagStatus = $submission->getPlagiarismStatus()->getValue();
        if (!in_array($plagStatus, ['pending', 'scanning', 'completed', 'failed'], true)) {
            $plagStatus = ($plagStatus === 'passed') ? 'completed' : 'pending';
        }

        $this->db->execute($sql, [
            $submission->getRegistrationId(),
            $submission->getFilePath(),
            $submission->getFileName(),
            $submission->getNote(),
            $plagStatus,
            $submission->getPlagiarismScore(),
            $submission->getAiGeneratedScore(),
            $submission->getIntegrityReportUrl(),
            $submission->getCopyrightHash(),
            $submission->getTsaSerial(),
            $submission->getPlagiarismDetails(),
            $submission->getSubmittedAt()->format('Y-m-d H:i:s'),
            $submission->getStatus()->getValue(),
            $submission->getLecturerComment()
        ]);

        $subId = (int)$this->db->lastInsertId();
        $submission->setId($subId);

        // Đồng bộ trạng thái nộp sản phẩm sang bảng registrations
        $updateRegSql = "UPDATE registrations SET final_submission_status = 'submitted' WHERE id = ?";
        $this->db->execute($updateRegSql, [$submission->getRegistrationId()]);
        $this->syncGroupFinalSubmissionStatus($submission->getRegistrationId(), 'submitted');

        return $subId;
    }

    public function findFinalSubmissionById(int $id): ?FinalSubmission
    {
        $sql = "SELECT * FROM submissions WHERE id = ?";
        $row = $this->db->fetchOne($sql, [$id]);
        if (!$row) {
            return null;
        }

        return $this->mapRowToFinalSubmission($row);
    }

    public function findLatestFinalSubmissionByRegistrationId(int $registrationId): ?FinalSubmission
    {
        $sql = "SELECT * FROM submissions WHERE registration_id = ? ORDER BY id DESC LIMIT 1";
        $row = $this->db->fetchOne($sql, [$registrationId]);
        if (!$row) {
            return null;
        }

        return $this->mapRowToFinalSubmission($row);
    }

    public function updateFinalSubmissionStatus(
        int $registrationId,
        FinalSubmissionStatus $status,
        ?string $comment = null
    ): void {
        $latest = $this->db->fetchOne("SELECT id, status FROM submissions WHERE registration_id = ? ORDER BY id DESC LIMIT 1 FOR UPDATE", [$registrationId]);
        if (!$latest || $latest['status'] !== 'pending') throw new \DomainException('Final submission absent or already finalized.');
        $changed = $this->db->execute("UPDATE submissions SET status = ?, lecturer_comment = ? WHERE id = ? AND status = 'pending'", [$status->getValue(), $comment, $latest['id']]);
        if ($changed !== 1) throw new \DomainException('Concurrent final review.');
        $this->db->execute("UPDATE registrations SET final_submission_status = ? WHERE id = ?", [$status->getValue(), $registrationId]);
        $this->syncGroupFinalSubmissionStatus($registrationId, $status->getValue());
    }

    private function mapRowToFinalSubmission(array $row): FinalSubmission
    {
        $submittedAt = !empty($row['submitted_at'])
            ? new DateTimeImmutable((string)$row['submitted_at'])
            : new DateTimeImmutable();

        $plagiarismScore = isset($row['plagiarism_score']) ? (float)$row['plagiarism_score'] : null;
        $aiScore = isset($row['ai_generated_score']) ? (float)$row['ai_generated_score'] : null;

        return new FinalSubmission(
            (int)$row['id'],
            (int)$row['registration_id'],
            (string)$row['file_path'],
            (string)$row['file_name'],
            $row['note'] ?? null,
            new PlagiarismStatus((string)($row['plagiarism_status'] ?? 'pending')),
            $plagiarismScore,
            $aiScore,
            $row['integrity_report_url'] ?? null,
            $row['copyright_hash'] ?? null,
            $row['tsa_serial'] ?? null,
            $row['plagiarism_details'] ?? null,
            $submittedAt,
            new FinalSubmissionStatus((string)($row['status'] ?? 'pending')),
            $row['lecturer_comment'] ?? null
        );
    }

    public function saveInternshipSubmission(?int $internshipId, ?int $registrationId, string $filePath, string $fileName, string $note): int
    {
        if ($internshipId !== null) {
            $affected=$this->db->execute(
                "INSERT INTO submissions (internship_id, registration_id, file_path, file_name, note)
                 SELECT i.id, i.registration_id, ?, ?, ?
                 FROM enterprise_internships i
                 LEFT JOIN registrations r ON r.id = i.registration_id
                 WHERE i.id = ?
                   AND i.status = 'ongoing'
                   AND i.is_locked = 0
                   AND COALESCE(i.grading_status, 'pending') <> 'finalized'
                   AND NOT EXISTS (
                       SELECT 1 FROM submissions s_app WHERE s_app.internship_id = i.id AND s_app.status = 'approved'
                   )
                   AND (
                       i.registration_id IS NULL
                       OR (
                           r.student_id = i.student_id
                           AND r.section_id IS NULL
                           AND r.status IN ('approved', 'in_progress')
                           AND COALESCE(r.grading_status, 'pending') <> 'finalized'
                           AND COALESCE(r.final_submission_status, 'none') <> 'approved'
                       )
                   )",
                [$filePath, $fileName, $note, $internshipId]
            );
        } else {
            $affected=$this->db->execute(
                "INSERT INTO submissions (registration_id, file_path, file_name, note)
                 SELECT r.id, ?, ?, ?
                 FROM registrations r
                 JOIN topics t ON t.id = r.topic_id
                 WHERE r.id = ?
                   AND t.type = 'internship'
                   AND r.section_id IS NULL
                   AND r.status IN ('approved', 'in_progress')
                   AND COALESCE(r.grading_status, 'pending') <> 'finalized'
                   AND COALESCE(r.final_submission_status, 'none') <> 'approved'
                   AND NOT EXISTS (
                       SELECT 1 FROM submissions s_app WHERE s_app.registration_id = r.id AND s_app.status = 'approved'
                   )",
                [$filePath, $fileName, $note, $registrationId]
            );
        }
        if ($affected!==1) throw new \DomainException('INTERNSHIP_SUBMISSION_NOT_AUTHORIZED');
        $id=(int)$this->db->lastInsertId();
        if ($id < 1) throw new \DomainException('INTERNSHIP_SUBMISSION_NOT_AUTHORIZED');
        return $id;
    }

    public function updateInternshipStatus(?int $internshipId, ?int $registrationId): void
    {
        if ($internshipId !== null) {
            $this->db->execute(
                "UPDATE registrations r
                 JOIN enterprise_internships i ON i.registration_id = r.id
                 SET r.final_submission_status = 'submitted'
                 WHERE i.id = ?
                   AND i.status = 'ongoing'
                   AND i.is_locked = 0
                   AND r.section_id IS NULL
                   AND COALESCE(r.grading_status, 'pending') <> 'finalized'
                   AND COALESCE(r.final_submission_status, 'none') <> 'approved'",
                [$internshipId]
            );
        } else {
            $this->db->execute(
                "UPDATE registrations
                 SET final_submission_status = 'submitted'
                 WHERE id = ?
                   AND section_id IS NULL
                   AND COALESCE(grading_status, 'pending') <> 'finalized'
                   AND COALESCE(final_submission_status, 'none') <> 'approved'",
                [$registrationId]
            );
        }
    }
}

