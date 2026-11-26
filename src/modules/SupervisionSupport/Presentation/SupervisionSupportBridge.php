<?php
declare(strict_types=1);

namespace SmartThesis\Modules\SupervisionSupport\Presentation;

use SmartThesis\Modules\SupervisionSupport\Infrastructure\SqlSupervisionSupportRepository;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

/**
 * Presentation Bridge for Supervision Feedback & Student Support (e-Profile Bounded Context).
 */
final class SupervisionSupportBridge
{
    public static function repository(): SqlSupervisionSupportRepository
    {
        return new SqlSupervisionSupportRepository(DatabaseConnection::getInstance()->getPdo());
    }

    public static function studentActiveAssignments(int $studentId): array
    {
        return self::repository()->getStudentActiveAssignments($studentId);
    }

    public static function studentRecords(int $studentId): array
    {
        return self::repository()->getStudentRecords($studentId);
    }

    public static function lecturerRecords(int $lecturerId): array
    {
        return self::repository()->getLecturerRecords($lecturerId);
    }

    public static function managementDashboard(?int $roundId = null): array
    {
        return self::repository()->getManagementDashboardData($roundId);
    }

    public static function deanMetrics(?int $roundId = null): array
    {
        return self::managementDashboard($roundId)['metrics'] ?? [];
    }

    public static function deanSupportCases(?int $roundId = null): array
    {
        $dash = self::managementDashboard($roundId);
        return [
            'cases'   => $dash['support_cases'] ?? [],
            'metrics' => $dash['metrics'] ?? [],
        ];
    }
}
