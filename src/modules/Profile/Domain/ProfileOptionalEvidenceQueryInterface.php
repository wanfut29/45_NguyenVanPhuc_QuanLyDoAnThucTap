<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Profile\Domain;
interface ProfileOptionalEvidenceQueryInterface {
    public function loadAiEvidence(int $studentId): array;
    public function loadIntegrityEvidence(?int $registrationId,array $submissionIds): array;
}
