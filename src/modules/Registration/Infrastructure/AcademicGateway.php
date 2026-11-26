<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Infrastructure;

use SmartThesis\Modules\Academic\Domain\LecturerProfile;
use SmartThesis\Modules\Academic\Presentation\AcademicBridge;
use SmartThesis\Modules\Registration\Domain\AcademicGatewayInterface;

final class AcademicGateway implements AcademicGatewayInterface
{
    public function isRegistrationRoundOpen(): bool
    {
        return AcademicBridge::getCurrentRound()?->isOpen() ?? false;
    }

    public function isStudentEligibleForThesis(int $studentId): bool
    {
        return AcademicBridge::isStudentEligibleForThesis($studentId);
    }

    public function studentGpa(int $studentId): float
    {
        return AcademicBridge::getStudentProfile($studentId)?->getGpa() ?? 0.0;
    }

    public function lecturerMaxQuota(int $lecturerId, string $track = 'thesis', ?int $roundId = null): ?int
    {
        return AcademicBridge::getLecturerQuotaForRound($lecturerId, $track, $roundId);
    }

    public function getSectionContext(int $sectionId): ?array
    {
        return AcademicBridge::getSectionContext($sectionId);
    }

    public function isStudentEnrolledInSection(int $studentId, int $sectionId): bool
    {
        return AcademicBridge::isStudentEnrolledInSection($studentId, $sectionId);
    }
}
