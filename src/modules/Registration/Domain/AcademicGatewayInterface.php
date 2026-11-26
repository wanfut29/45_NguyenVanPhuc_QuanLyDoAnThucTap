<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Domain;

interface AcademicGatewayInterface
{
    public function isRegistrationRoundOpen(): bool;
    public function isStudentEligibleForThesis(int $studentId): bool;
    public function studentGpa(int $studentId): float;
    public function lecturerMaxQuota(int $lecturerId, string $track = 'thesis', ?int $roundId = null): ?int;
    public function getSectionContext(int $sectionId): ?array;
    public function isStudentEnrolledInSection(int $studentId, int $sectionId): bool;
}
