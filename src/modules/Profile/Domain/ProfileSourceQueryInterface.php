<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Profile\Domain;
interface ProfileSourceQueryInterface {
    public function findStudent(int $studentId): ?array;
    public function loadAcademicEvidence(int $studentId, AuthorizedProfileScope $scope): array;
}
