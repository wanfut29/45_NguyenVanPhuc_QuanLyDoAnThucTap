<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use SmartThesis\Modules\Registration\Presentation\RegistrationBridge;

/** @deprecated Thin compatibility adapter for Registration internship transitions. */
final class InternshipTransitionService
{
    public function __construct(PDO $db) {}

    public function validateChangeRequest(int $internshipId): void
    {
        // Validation is intentionally performed under lock by the canonical use case.
        if ($internshipId <= 0) throw new InvalidArgumentException('Mã thực tập không hợp lệ.');
    }

    public function processCompanyChange(int $internshipId, int $newEnterpriseId, string $exitReasonType, string $exitComment): bool
    {
        $result = RegistrationBridge::changeInternshipEnterprise($internshipId, $newEnterpriseId, $exitReasonType, $exitComment);
        if ($result->isFailure()) throw new RuntimeException($result->getMessage());
        return true;
    }

    public function suspendStudent(int $studentId, ?int $actorId = null): bool
    {
        $resolvedActorId = $actorId ?? (int)(function_exists('currentUser') ? (currentUser() ?? 0) : ($_SESSION['user_id'] ?? 0));
        if ($resolvedActorId <= 0) {
            throw new InvalidArgumentException('Thiếu định danh người thực hiện hợp lệ để đình chỉ thực tập.');
        }
        $result = RegistrationBridge::suspendInternship($studentId, $resolvedActorId);
        if ($result->isFailure()) throw new RuntimeException($result->getMessage());
        return true;
    }
}
