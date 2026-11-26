<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Domain;

/**
 * Port xử lý transaction, khóa bản ghi và đối chiếu liên kết khi xác nhận tiếp nhận thực tập qua QR.
 */
interface InternshipOnboardingRepositoryInterface
{
    public function beginTransaction(): bool;

    public function commit(): bool;

    public function rollBack(): void;

    public function inTransaction(): bool;

    public function findLetterByQrTokenForUpdate(string $token): ?array;

    public function findTopicApplicationForUpdate(int $applicationId): ?array;

    public function findEnterpriseInternshipByApplicationIdForUpdate(int $applicationId): ?array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findUnlinkedEnterpriseInternshipCandidatesForUpdate(
        int $studentId,
        int $topicId,
        int $enterpriseId,
        ?int $registrationId = null
    ): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findEnterpriseInternshipsByRegistrationIdForUpdate(int $registrationId): array;

    public function findInternshipPlacementEnterpriseIdForUpdate(int $registrationId): ?int;

    public function findRegistrationWithTopicTypeForUpdate(int $registrationId): ?array;

    public function markLetterOnboarded(int $letterId): int;

    public function transitionRegistrationToInProgress(int $registrationId, int $studentId): int;
}
