<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Topics\Domain;

interface AcademicEligibilityGatewayInterface
{
    public function isStudentEligibleForThesis(int $studentId): bool;

    public function isStudentEnrolledInSection(int $studentId, int $sectionId): bool;

    /** @return array<string, mixed>|null */
    public function findSectionContext(int $sectionId): ?array;
}
