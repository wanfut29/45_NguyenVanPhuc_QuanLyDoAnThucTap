<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Submission\Infrastructure;

use SmartThesis\Modules\Academic\Presentation\AcademicBridge;
use SmartThesis\Modules\Registration\Domain\Registration;
use SmartThesis\Modules\Registration\Presentation\RegistrationBridge;
use SmartThesis\Modules\Submission\Domain\RegistrationGatewayInterface;
use SmartThesis\Modules\Submission\Domain\RegistrationSummary;
use SmartThesis\Shared\Domain\Result;

final class RegistrationGateway implements RegistrationGatewayInterface
{
    private function buildSummary(Registration $reg, int $fallbackId = 0): RegistrationSummary
    {
        $id = $reg->getId() ?? $fallbackId;
        $sectionId = $reg->getSectionId();
        $requireOutline = true;
        if ($sectionId !== null) {
            $secCtx = AcademicBridge::getSectionContext($sectionId);
            $requireOutline = !empty($secCtx['require_outline']);
        }

        $gradingRow = \SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance()->fetchOne(
            "SELECT grading_status FROM registrations WHERE id = ? LIMIT 1",
            [$id]
        );
        $gradingStatus = (string)($gradingRow['grading_status'] ?? 'pending');

        return new RegistrationSummary(
            $id,
            $reg->getStudentId(),
            $reg->getTopicId(),
            $reg->getLecturerId(),
            $reg->getStatus()->getValue(),
            RegistrationBridge::getRegistrationTopicType($id),
            $sectionId,
            $reg->getGroupId(),
            $requireOutline,
            $gradingStatus
        );
    }

    public function checkSubmissionDeadline(int $registrationId, string $stage, ?string $topicType = null, ?int $sectionId = null): ?string
    {
        $db = \SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance();
        $readSetting = static function (string $key) use ($db): ?string {
            $row = $db->fetchOne(
                "SELECT setting_value FROM system_settings WHERE setting_key = ? LIMIT 1",
                [$key]
            );
            if (!$row || !isset($row['setting_value'])) {
                return null;
            }
            $val = trim((string)$row['setting_value']);
            return $val !== '' ? $val : null;
        };

        $now = time();
        $checkDate = static function (?string $raw, string $expiredMessage) use ($now): ?string {
            if ($raw === null) {
                return null;
            }
            $ts = strtotime($raw);
            if ($ts === false) {
                return null;
            }
            return $now > $ts ? $expiredMessage : null;
        };

        if ($stage === 'outline') {
            $personalDeadline = $readSetting('outline_deadline_reg_' . $registrationId);
            $rejectedExt = $readSetting('outline_extension_rejected_reg_' . $registrationId);
            if ($personalDeadline !== null && strtotime($personalDeadline) !== false) {
                return $checkDate($personalDeadline, "Đã quá thời hạn gia hạn nộp đề cương ({$personalDeadline}).");
            }
            if ($rejectedExt !== null) {
                return 'Yêu cầu gia hạn nộp đề cương cho hồ sơ này đã bị từ chối; không thể nộp lại đề cương.';
            }
            if ($sectionId !== null) {
                return null;
            }
            $proposalErr = $checkDate($readSetting('deadline_proposal'), 'Đã quá hạn nộp đề cương theo cấu hình hệ thống.');
            if ($proposalErr !== null) {
                return $proposalErr;
            }
            $trackKey = $topicType === 'thesis' ? 'deadline_thesis' : ($topicType === 'internship' ? 'deadline_internship' : null);
            return $trackKey !== null
                ? $checkDate($readSetting($trackKey), 'Đã quá hạn nộp đề cương theo lịch học kỳ.')
                : null;
        }

        if ($sectionId !== null) {
            return null;
        }

        $trackKey = $topicType === 'thesis' ? 'deadline_thesis' : ($topicType === 'internship' ? 'deadline_internship' : null);

        if ($stage === 'weekly_report') {
            return $trackKey !== null
                ? $checkDate($readSetting($trackKey), 'Đã quá hạn nộp báo cáo tiến độ tuần theo lịch học kỳ.')
                : null;
        }

        if ($stage === 'final_thesis') {
            $finalErr = $checkDate($readSetting('deadline_final_code'), 'Đã quá hạn nộp mã nguồn và báo cáo cuối kỳ.');
            if ($finalErr !== null) {
                return $finalErr;
            }
            return $trackKey !== null
                ? $checkDate($readSetting($trackKey), 'Đã quá hạn nộp hồ sơ cuối kỳ theo lịch học kỳ.')
                : null;
        }

        return null;
    }

    public function getRegistrationById(int $registrationId): ?RegistrationSummary
    {
        $reg = RegistrationBridge::getRegistrationById($registrationId);
        if (!$reg) {
            return null;
        }

        return $this->buildSummary($reg, $registrationId);
    }

    public function getActiveRegistrationByStudentId(int $studentId, ?int $registrationId = null): ?RegistrationSummary
    {
        if ($registrationId !== null && $registrationId > 0) {
            $targeted = RegistrationBridge::getRegistrationById($registrationId);
            if ($targeted && $targeted->getStudentId() === $studentId) {
                return $this->buildSummary($targeted, $registrationId);
            }
        }

        $reg = RegistrationBridge::getActiveRegistrationByStudentId($studentId);
        if (!$reg) {
            return null;
        }

        return $this->buildSummary($reg);
    }

    public function recordProjectStart(int $registrationId, int $actorLecturerId, bool $isAdminOrDean = false): Result
    {
        return RegistrationBridge::recordProjectStart($registrationId, $actorLecturerId, $isAdminOrDean);
    }

    public function recordGuidanceFeedback(int $registrationId, int $actorLecturerId, ?string $reason, bool $isAdminOrDean = false): Result
    {
        return RegistrationBridge::recordGuidanceFeedback($registrationId, $actorLecturerId, $reason, $isAdminOrDean);
    }
}
