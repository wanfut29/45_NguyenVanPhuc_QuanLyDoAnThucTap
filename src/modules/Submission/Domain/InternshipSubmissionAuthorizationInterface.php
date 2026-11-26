<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Submission\Domain;
interface InternshipSubmissionAuthorizationInterface
{
    public function assertCanSubmit(int $studentId,?int $internshipId,?int $registrationId,bool $lock=false): void;
}
