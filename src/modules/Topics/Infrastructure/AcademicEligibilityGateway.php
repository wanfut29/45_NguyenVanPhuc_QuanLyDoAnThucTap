<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Topics\Infrastructure;

use SmartThesis\Modules\Academic\Presentation\AcademicBridge;
use SmartThesis\Modules\Topics\Domain\AcademicEligibilityGatewayInterface;

final class AcademicEligibilityGateway implements AcademicEligibilityGatewayInterface
{
    public function isStudentEligibleForThesis(int $studentId): bool
    {
        return AcademicBridge::isStudentEligibleForThesis($studentId);
    }

    public function isStudentEnrolledInSection(int $studentId, int $sectionId): bool
    {
        return AcademicBridge::isStudentEnrolledInSection($studentId, $sectionId);
    }

    public function findSectionContext(int $sectionId): ?array
    {
        return AcademicBridge::getSectionContext($sectionId);
    }
}
