<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Defense\Application;

use DomainException;
use SmartThesis\Modules\Defense\Domain\AdministrativeEligibilityRepositoryInterface;
use SmartThesis\Modules\Defense\Domain\CouncilMember;
use SmartThesis\Modules\Defense\Domain\CouncilRole;
use SmartThesis\Modules\Defense\Domain\DefenseRepositoryInterface;
use SmartThesis\Modules\Defense\Domain\DefenseSchedulingPolicy;
use SmartThesis\Modules\Defense\Domain\DefenseStatus;
use SmartThesis\Modules\Defense\Domain\DefenseTransactionInterface;
use SmartThesis\Shared\Domain\Result;

/**
 * UpdateDefense — Cập nhật lịch và thành viên hội đồng cho phiên bảo vệ chưa duyệt.
 */
class UpdateDefense
{
    public function __construct(
        private readonly DefenseRepositoryInterface $defenseRepo,
        private readonly AdministrativeEligibilityRepositoryInterface $eligibilityRepo,
        private readonly DefenseTransactionInterface $transaction
    ) {
    }

    /**
     * @param int $defenseId
     * @param string $defenseDate Y-m-d H:i:s
     * @param string $location
     * @param array $members [['lecturer_id' => int, 'role' => string]]
     * @param int $actorId
     * @param array $roles
     */
    public function execute(
        int $defenseId,
        string $defenseDate,
        string $location,
        array $members,
        int $actorId,
        array $roles
    ): Result {
        if (!DefenseSchedulingPolicy::isAuthorized($roles)) {
            return Result::failure('Quyền hạn bị từ chối: Chỉ Giáo vụ, Quản trị viên hoặc Trưởng khoa mới được phép cập nhật lịch bảo vệ.');
        }

        if ($defenseId <= 0) {
            return Result::failure("ID phiên bảo vệ không hợp lệ: {$defenseId}");
        }

        $trimmedLocation = trim($location);
        if ($trimmedLocation === '' || trim($defenseDate) === '') {
            return Result::failure('Thời gian và địa điểm bảo vệ không được để trống.');
        }

        $councilMemberObjects = [];
        $seenLecturerIds = [];
        foreach ($members as $m) {
            $lId = (int)($m['lecturer_id'] ?? 0);
            $roleStr = (string)($m['role'] ?? '');
            if ($lId <= 0) {
                return Result::failure('Danh sách thành viên chứa ID giảng viên không hợp lệ.');
            }
            if (isset($seenLecturerIds[$lId])) {
                return Result::failure('Vi phạm quy chế INV-DEF-03: Một giảng viên không thể kiêm nhiệm nhiều vai trò trong cùng một hội đồng.');
            }
            $seenLecturerIds[$lId] = true;

            try {
                $role = CouncilRole::fromLegacy($roleStr);
                $councilMemberObjects[] = new CouncilMember($defenseId, $lId, $role);
            } catch (\Throwable $e) {
                return Result::failure($e->getMessage());
            }
        }

        if (!$this->transaction->acquireLock(DefenseTransactionInterface::DEFENSE_SCHEDULE_LOCK, 10)) {
            return Result::failure('Hệ thống đang bận: Đang có tiến trình lập lịch bảo vệ khác đang diễn ra.');
        }

        try {
            $this->transaction->begin();

            $session = $this->defenseRepo->findSessionById($defenseId);
            if (!$session) {
                $this->transaction->rollBack();
                return Result::failure("Không tìm thấy phiên bảo vệ với ID {$defenseId}.");
            }

            if ($session->getDeletedAt() !== null || $session->getStatus() === DefenseStatus::CANCELLED) {
                $this->transaction->rollBack();
                return Result::failure('Không thể chỉnh sửa phiên bảo vệ đã bị hủy.');
            }

            if ($session->getStatus()->isCompleted()) {
                $this->transaction->rollBack();
                return Result::failure('Không thể chỉnh sửa phiên bảo vệ đã hoàn thành.');
            }

            if ($session->getDeanApprovalStatus()->isApproved()) {
                $this->transaction->rollBack();
                return Result::failure('Không thể chỉnh sửa phiên bảo vệ đã được Trưởng khoa ký duyệt.');
            }

            if ($this->defenseRepo->hasGradesForRegistration($session->getRegistrationId())) {
                $this->transaction->rollBack();
                return Result::failure('Không thể sửa/giải tán hội đồng khi phiên bảo vệ đã phát sinh điểm chấm.');
            }

            if ($this->defenseRepo->hasRoomTimeConflict($trimmedLocation, $defenseDate, $defenseId)) {
                $this->transaction->rollBack();
                return Result::failure("Vi phạm quy chế INV-DEF-04: Phòng '{$trimmedLocation}' đã có lịch bảo vệ khác tại thời điểm {$defenseDate}.");
            }

            foreach ($councilMemberObjects as $mem) {
                if ($this->defenseRepo->hasLecturerConflict($mem->getLecturerId(), $defenseDate, $defenseId)) {
                    $this->transaction->rollBack();
                    return Result::failure(
                        "Vi phạm quy chế INV-DEF-04: Giảng viên ID {$mem->getLecturerId()} đã có lịch ngồi hội đồng khác tại thời điểm {$defenseDate}."
                    );
                }
            }

            $oldState = [
                'defense_date' => $session->getDefenseDate(),
                'location' => $session->getLocation(),
                'members_count' => count($session->getMembers()),
            ];

            $supervisorId = $this->eligibilityRepo->getSupervisorId($session->getRegistrationId());
            $session->setDefenseDate($defenseDate);
            $session->setLocation($trimmedLocation);
            $session->setMembers($councilMemberObjects);

            if ($supervisorId !== null && $supervisorId > 0) {
                $session->assertSupervisorExcluded($supervisorId);
            }
            $session->assertValidCouncilComposition();

            $this->defenseRepo->saveSession($session);
            $this->defenseRepo->recordAudit($actorId, 'DEFENSE_UPDATED', $defenseId, $oldState, [
                'defense_date' => $defenseDate,
                'location' => $trimmedLocation,
                'members_count' => count($councilMemberObjects),
            ]);
            $this->transaction->commit();

            return Result::success([
                'defense_id' => $defenseId,
                'defense_date' => $defenseDate,
                'location' => $trimmedLocation,
                'members_count' => count($councilMemberObjects),
            ]);
        } catch (DomainException $e) {
            if ($this->transaction->inTransaction()) {
                $this->transaction->rollBack();
            }
            return Result::failure($e->getMessage());
        } catch (\Throwable $e) {
            if ($this->transaction->inTransaction()) {
                $this->transaction->rollBack();
            }
            return Result::failure('Lỗi cập nhật lịch bảo vệ: ' . $e->getMessage());
        } finally {
            $this->transaction->releaseLock(DefenseTransactionInterface::DEFENSE_SCHEDULE_LOCK);
        }
    }
}
