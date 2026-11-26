<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Submission\Domain;

use SmartThesis\Shared\Domain\Result;

/**
 * RegistrationGatewayInterface — Port for Submission application use cases to
 * interact with registration state without coupling to the Registration Presentation layer.
 */
interface RegistrationGatewayInterface
{
    public function getRegistrationById(int $registrationId): ?RegistrationSummary;

    public function getActiveRegistrationByStudentId(int $studentId, ?int $registrationId = null): ?RegistrationSummary;

    public function recordProjectStart(int $registrationId, int $actorLecturerId, bool $isAdminOrDean = false): Result;

    public function recordGuidanceFeedback(int $registrationId, int $actorLecturerId, ?string $reason, bool $isAdminOrDean = false): Result;

    public function checkSubmissionDeadline(int $registrationId, string $stage, ?string $topicType = null, ?int $sectionId = null): ?string;
}
