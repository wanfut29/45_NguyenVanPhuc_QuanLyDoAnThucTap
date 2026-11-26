<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Defense\Domain;

/**
 * DefenseRepositoryInterface — Hợp đồng truy xuất và lưu trữ Phiên bảo vệ (defenses & defense_council_members).
 */
interface DefenseRepositoryInterface
{
    public function findSessionById(int $id): ?DefenseSession;

    public function findSessionByRegistrationId(int $registrationId): ?DefenseSession;

    public function saveSession(DefenseSession $session): int;

    public function hasGradesForRegistration(int $registrationId): bool;

    public function softDeleteSession(int $id): bool;

    public function deletePendingSessionsByRegistrationIds(array $registrationIds): int;

    public function hasRoomTimeConflict(string $location, string $defenseDate, ?int $excludeDefenseId = null): bool;

    public function hasLecturerConflict(int $lecturerId, string $defenseDate, ?int $excludeDefenseId = null): bool;

    /**
     * @return DefenseSession[]
     */
    public function findSessionsByLecturerId(int $lecturerId, bool $onlyApproved = true): array;

    /**
     * @return array Danh sách chi tiết các phiên bảo vệ kèm thông tin sinh viên, đề tài
     */
    public function getSchedulesForAdmin(int $limit = 10, int $offset = 0): array;

    public function countActiveSchedules(): int;

    public function recordAudit(int $actorId, string $action, int $defenseId, array $oldValue, array $newValue): void;
}
