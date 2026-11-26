<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Defense\Presentation;

use SmartThesis\Modules\Defense\Application\ApproveDefenseResolution;
use SmartThesis\Modules\Defense\Application\AuthorizeDefenseFileDownload;
use SmartThesis\Modules\Defense\Application\BatchAutoSchedule;
use SmartThesis\Modules\Defense\Application\BatchVerifySoftCopy;
use SmartThesis\Modules\Defense\Application\CancelDefense;
use SmartThesis\Modules\Defense\Application\PersistScheduledDefenses;
use SmartThesis\Modules\Defense\Application\ReviewAdministrativeEligibility;
use SmartThesis\Modules\Defense\Application\ScheduleDefense;
use SmartThesis\Modules\Defense\Application\UpdateDefense;
use SmartThesis\Modules\Defense\Infrastructure\CspSchedulerAdapter;
use SmartThesis\Modules\Defense\Infrastructure\DigitalSignatureAdapter;
use SmartThesis\Modules\Defense\Infrastructure\OpaqueApprovalTokenAdapter;
use SmartThesis\Modules\Defense\Infrastructure\SqlAdministrativeEligibilityRepository;
use SmartThesis\Modules\Defense\Infrastructure\SqlDefenseArtifactRepository;
use SmartThesis\Modules\Defense\Infrastructure\SqlDefenseCouncilRepository;
use SmartThesis\Modules\Defense\Infrastructure\SqlDefenseRepository;
use SmartThesis\Modules\Defense\Infrastructure\SqlDefenseTransaction;
use SmartThesis\Shared\Domain\Result;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

/**
 * DefenseBridge — Điểm truy cập duy nhất (Facade Boundary) của Phân hệ Defense.
 *
 * Mọi tương tác từ Presentation Layer (admin, dean, lecturer) và các phân hệ khác
 * (Submission, Registration, Evaluation) BẮT BUỘC phải đi qua Bridge này.
 */
class DefenseBridge
{
    // =========================================================================
    // FACTORY INJECTIONS
    // =========================================================================

    private static function transaction(): SqlDefenseTransaction
    {
        return new SqlDefenseTransaction(DatabaseConnection::getInstance());
    }

    private static function eligibilityRepo(): SqlAdministrativeEligibilityRepository
    {
        return new SqlAdministrativeEligibilityRepository(DatabaseConnection::getInstance());
    }

    private static function councilRepo(): SqlDefenseCouncilRepository
    {
        return new SqlDefenseCouncilRepository(DatabaseConnection::getInstance());
    }

    private static function defenseRepo(): SqlDefenseRepository
    {
        return new SqlDefenseRepository(DatabaseConnection::getInstance());
    }

    private static function scheduler(): CspSchedulerAdapter
    {
        return new CspSchedulerAdapter(DatabaseConnection::getInstance());
    }

    private static function tokenGenerator(): OpaqueApprovalTokenAdapter
    {
        return new OpaqueApprovalTokenAdapter();
    }

    private static function signatureService(): DigitalSignatureAdapter
    {
        return new DigitalSignatureAdapter();
    }

    private static function submissionStatus(): \SmartThesis\Modules\Defense\Domain\SubmissionStatusGatewayInterface
    {
        return new \SmartThesis\Modules\Defense\Infrastructure\SubmissionStatusGateway();
    }

    // =========================================================================
    // MUTATION METHODS — Use Cases
    // =========================================================================

    /**
     * Thẩm định điều kiện bảo vệ hành chính.
     */
    public static function reviewAdministrativeEligibility(
        int $registrationId,
        int $actorId,
        array $roles,
        ?string $softCopyStatus = null,
        ?int $hardCopyCount = null
    ): Result {
        return (new ReviewAdministrativeEligibility(self::eligibilityRepo(), self::transaction(), self::submissionStatus()))
            ->execute($registrationId, $actorId, $roles, $softCopyStatus, $hardCopyCount);
    }

    /**
     * Đảo trạng thái bản mềm (toggle verified <-> pending) và tự động đồng bộ cờ đủ điều kiện bảo vệ.
     */
    public static function toggleSoftCopyStatus(
        int $registrationId,
        int $actorId,
        array $roles,
        string $currentStatus
    ): Result {
        $newStatus = ($currentStatus === 'verified') ? 'pending' : 'verified';
        return self::reviewAdministrativeEligibility($registrationId, $actorId, $roles, $newStatus, null);
    }

    /**
     * Đảo số lượng bản in (toggle 0 <-> 2) và tự động đồng bộ cờ đủ điều kiện bảo vệ.
     */
    public static function toggleHardCopyCount(
        int $registrationId,
        int $actorId,
        array $roles,
        int $currentCount
    ): Result {
        $newCount = ($currentCount >= 2) ? 0 : 2;
        return self::reviewAdministrativeEligibility($registrationId, $actorId, $roles, null, $newCount);
    }

    /**
     * Duyệt bản mềm hàng loạt cho danh sách hồ sơ sinh viên.
     */
    public static function batchVerifySoftCopy(array $registrationIds, int $actorId, array $roles): Result
    {
        return (new BatchVerifySoftCopy(self::eligibilityRepo(), self::transaction(), self::submissionStatus()))
            ->execute($registrationIds, $actorId, $roles);
    }

    /**
     * Lập lịch bảo vệ đồ án thủ công cho một hồ sơ đăng ký.
     */
    public static function scheduleDefense(array $data, int $actorId, array $roles): Result
    {
        $regId = (int)($data['registration_id'] ?? 0);
        $defenseDate = (string)($data['defense_date'] ?? '');
        $location = (string)($data['location'] ?? '');
        $members = (array)($data['members'] ?? []);
        $councilId = isset($data['council_id']) ? (int)$data['council_id'] : null;
        $startTime = $data['start_time'] ?? null;
        $endTime = $data['end_time'] ?? null;

        return (new ScheduleDefense(self::defenseRepo(), self::eligibilityRepo(), self::transaction()))->execute(
            $regId,
            $defenseDate,
            $location,
            $members,
            $actorId,
            $roles,
            $councilId,
            $startTime,
            $endTime
        );
    }

    /**
     * Tự động lập lịch bảo vệ hàng loạt bằng thuật toán CSP an toàn tương tranh.
     */
    public static function batchAutoSchedule(int $actorId, array $roles, array $config = []): Result
    {
        return (new BatchAutoSchedule(self::scheduler(), self::defenseRepo(), self::eligibilityRepo(), self::transaction()))
            ->execute($actorId, $roles, $config);
    }

    /** Persist canonical planner output while preserving the global scheduling lock. */
    public static function persistScheduledDefenses(array $items, array $roles): Result
    {
        $transaction = self::transaction();
        if (!$transaction->acquireLock(\SmartThesis\Modules\Defense\Domain\DefenseTransactionInterface::DEFENSE_SCHEDULE_LOCK, 15)) {
            return Result::failure('Hệ thống đang bận: Có tiến trình lập lịch khác đang chạy.');
        }
        try {
            return (new PersistScheduledDefenses(self::defenseRepo(), self::eligibilityRepo(), $transaction))
                ->execute($items, $roles);
        } finally {
            $transaction->releaseLock(\SmartThesis\Modules\Defense\Domain\DefenseTransactionInterface::DEFENSE_SCHEDULE_LOCK);
        }
    }

    /**
     * Trưởng khoa (Dean) phê duyệt và cấp Token phê duyệt hoặc Từ chối Hội đồng bảo vệ.
     */
    public static function approveDefenseResolution(
        int $defenseId,
        int $actorId,
        array $roles,
        string $action
    ): Result {
        return (new ApproveDefenseResolution(self::defenseRepo(), self::tokenGenerator(), self::transaction()))
            ->execute($defenseId, $actorId, $roles, $action);
    }

    /**
     * Hủy / Xóa mềm một phiên bảo vệ đồ án.
     */
    public static function cancelDefense(int $defenseId, int $actorId, array $roles): Result
    {
        return (new CancelDefense(self::defenseRepo(), self::transaction()))
            ->execute($defenseId, $actorId, $roles);
    }

    /**
     * Cập nhật lịch và thành viên hội đồng cho phiên bảo vệ chưa được duyệt.
     */
    public static function updateDefense(int $defenseId, array $data, int $actorId, array $roles): Result
    {
        $defenseDate = (string)($data['defense_date'] ?? '');
        $location = (string)($data['location'] ?? '');
        $members = (array)($data['members'] ?? []);

        return (new UpdateDefense(self::defenseRepo(), self::eligibilityRepo(), self::transaction()))
            ->execute($defenseId, $defenseDate, $location, $members, $actorId, $roles);
    }

    /**
     * Xác thực quyền tải tệp tin quyết định bảo vệ (Fail-Closed).
     */
    public static function authorizeDownload(int $actorUserId, array|string $actorRoles, string $fileIdentifier): Result
    {
        return (new AuthorizeDefenseFileDownload(new SqlDefenseArtifactRepository(DatabaseConnection::getInstance())))
            ->execute($actorUserId, $actorRoles, $fileIdentifier);
    }

    // =========================================================================
    // QUERY METHODS — Cross-Module Contract Queries
    // =========================================================================

    /**
     * Hợp đồng với Evaluation Module: Lấy thông tin phiên bảo vệ theo registrationId.
     */
    public static function getDefenseSessionByRegistration(int $registrationId): ?array
    {
        $session = self::defenseRepo()->findSessionByRegistrationId($registrationId);
        if (!$session) {
            return null;
        }

        $members = [];
        foreach ($session->getMembers() as $m) {
            $members[] = [
                'lecturer_id' => $m->getLecturerId(),
                'role' => $m->getRole()->value,
            ];
        }

        return [
            'id' => $session->getId(),
            'council_id' => $session->getCouncilId(),
            'registration_id' => $session->getRegistrationId(),
            'defense_date' => $session->getDefenseDate(),
            'location' => $session->getLocation(),
            'status' => $session->getStatus()->value,
            'dean_approval_status' => $session->getDeanApprovalStatus()->value,
            'dean_signature_token' => $session->getDeanSignatureToken(),
            'approved_at' => $session->getApprovedAt(),
            'start_time' => $session->getStartTime(),
            'end_time' => $session->getEndTime(),
            'members' => $members,
        ];
    }

    /**
     * Hợp đồng với Evaluation Module: Kiểm tra giảng viên có thuộc Hội đồng bảo vệ của đề tài hay không.
     * Dùng để chặn quyền chấm điểm của người không thuộc hội đồng (DEBT-M6-02).
     */
    public static function isLecturerInCouncil(int $registrationId, int $lecturerId): bool
    {
        $session = self::defenseRepo()->findSessionByRegistrationId($registrationId);
        if (!$session) {
            return false;
        }

        foreach ($session->getMembers() as $m) {
            if ($m->getLecturerId() === $lecturerId) {
                return true;
            }
        }
        return false;
    }

    /**
     * Hợp đồng với Evaluation Module: Lấy danh sách thành viên hội đồng theo defenseId.
     */
    public static function getCouncilMembers(int $defenseId): array
    {
        $session = self::defenseRepo()->findSessionById($defenseId);
        if (!$session) {
            return [];
        }

        $res = [];
        foreach ($session->getMembers() as $m) {
            $res[] = [
                'defense_id' => $session->getId(),
                'lecturer_id' => $m->getLecturerId(),
                'council_role' => $m->getRole()->value,
            ];
        }
        return $res;
    }

    /**
     * Lấy lịch chấm bảo vệ cho một giảng viên cụ thể (phục vụ lecturer/council.php).
     */
    public static function getLecturerDefenseSchedule(int $lecturerId, bool $onlyApproved = true): array
    {
        return self::defenseRepo()->findSessionsByLecturerId($lecturerId, $onlyApproved);
    }

    /**
     * Kiểm tra sinh viên có đủ điều kiện bảo vệ hay không.
     */
    public static function isStudentEligibleForDefense(int $registrationId): bool
    {
        $eligibility = self::eligibilityRepo()->findByRegistrationId($registrationId);
        return $eligibility !== null && $eligibility->isEligibleForDefense();
    }

    /**
     * Lấy danh sách lịch bảo vệ cho Admin phân trang.
     */
    public static function getAdminSchedules(int $limit = 10, int $offset = 0): array
    {
        return self::defenseRepo()->getSchedulesForAdmin($limit, $offset);
    }

    /**
     * Đếm tổng số lịch bảo vệ đang có hiệu lực.
     */
    public static function countActiveSchedules(): int
    {
        return self::defenseRepo()->countActiveSchedules();
    }
}
