<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Defense\Application;

use DomainException;
use SmartThesis\Modules\Defense\Domain\AdministrativeEligibilityRepositoryInterface;
use SmartThesis\Modules\Defense\Domain\CouncilMember;
use SmartThesis\Modules\Defense\Domain\CouncilRole;
use SmartThesis\Modules\Defense\Domain\DeanApprovalStatus;
use SmartThesis\Modules\Defense\Domain\DefenseRepositoryInterface;
use SmartThesis\Modules\Defense\Domain\DefenseSchedulingPolicy;
use SmartThesis\Modules\Defense\Domain\DefenseSession;
use SmartThesis\Modules\Defense\Domain\DefenseStatus;
use SmartThesis\Modules\Defense\Domain\DefenseTransactionInterface;
use SmartThesis\Shared\Domain\Result;

/**
 * ScheduleDefense — Lập lịch phiên bảo vệ đồ án thủ công cho một hồ sơ đăng ký.
 *
 * Thực thi đầy đủ các bất biến và an toàn tương tranh:
 * - MED-04: Khóa tương tranh toàn cục (Advisory Lock) chống xung đột đồng thời giữa các phiên lập lịch.
 * - INV-DEF-01: Tái kiểm tra điều kiện bảo vệ dưới khóa.
 * - INV-DEF-02: Giảng viên hướng dẫn tuyệt đối không được tham gia hội đồng.
 * - INV-DEF-03: Tối thiểu 3 thành viên hội đồng, không kiêm nhiệm vai trò.
 * - INV-DEF-04: Tái kiểm tra xung đột phòng và trùng lịch giảng viên tại thời điểm diễn ra dưới khóa.
 */
class ScheduleDefense
{
    private DefenseRepositoryInterface $defenseRepo;
    private AdministrativeEligibilityRepositoryInterface $eligibilityRepo;
    private DefenseTransactionInterface $transaction;

    public function __construct(
        DefenseRepositoryInterface $defenseRepo,
        AdministrativeEligibilityRepositoryInterface $eligibilityRepo,
        DefenseTransactionInterface $transaction
    ) {
        $this->defenseRepo = $defenseRepo;
        $this->eligibilityRepo = $eligibilityRepo;
        $this->transaction = $transaction;
    }

    /**
     * @param int $registrationId ID hồ sơ đăng ký
     * @param string $defenseDate Thời điểm bảo vệ (Y-m-d H:i:s)
     * @param string $location Phòng bảo vệ
     * @param array $members Danh sách thành viên: [['lecturer_id' => int, 'role' => string]]
     * @param int $actorId ID người lập lịch
     * @param array $roles Vai trò của actor
     * @param int|null $councilId ID hội đồng đợt (nếu có)
     * @param string|null $startTime
     * @param string|null $endTime
     */
    public function execute(
        int $registrationId,
        string $defenseDate,
        string $location,
        array $members,
        int $actorId,
        array $roles,
        ?int $councilId = null,
        ?string $startTime = null,
        ?string $endTime = null
    ): Result {
        // 1. Kiểm tra thẩm quyền tác tử (pre-check nhanh theo DefenseSchedulingPolicy)
        if (!DefenseSchedulingPolicy::isAuthorized($roles)) {
            return Result::failure("Quyền hạn không hợp lệ: Chỉ Giáo vụ, Quản trị viên hoặc Trưởng khoa mới được phép lập lịch bảo vệ.");
        }

        // 2. Khởi tạo danh sách thành viên sơ bộ và kiểm tra tính hợp lệ về mặt hình thức
        $councilMemberObjects = [];
        $seenLecturerIds = [];
        foreach ($members as $m) {
            $lId = (int)($m['lecturer_id'] ?? 0);
            $roleStr = (string)($m['role'] ?? '');
            if ($lId <= 0) {
                return Result::failure("Danh sách thành viên chứa ID giảng viên không hợp lệ.");
            }
            if (isset($seenLecturerIds[$lId])) {
                return Result::failure("Vi phạm quy chế INV-DEF-03: Một giảng viên không thể kiêm nhiệm nhiều vai trò trong cùng một hội đồng.");
            }
            $seenLecturerIds[$lId] = true;

            try {
                $role = CouncilRole::fromLegacy($roleStr);
                $councilMemberObjects[] = new CouncilMember(null, $lId, $role);
            } catch (\Throwable $e) {
                return Result::failure($e->getMessage());
            }
        }

        // 3. Chiếm khóa tương tranh toàn cục (Advisory Lock)
        $lockAcquired = $this->transaction->acquireLock(DefenseTransactionInterface::DEFENSE_SCHEDULE_LOCK, 10);
        if (!$lockAcquired) {
            return Result::failure("Hệ thống đang bận: Đang có tiến trình lập lịch bảo vệ khác đang diễn ra. Vui lòng thử lại sau giây lát.");
        }

        try {
            // 4. Mở Database Transaction dưới khóa độc quyền
            $this->transaction->begin();

            // 5. TÁI KIỂM TRA ĐIỀU KIỆN (RECHECK UNDER LOCK):
            // a. Điều kiện tiên quyết: Sinh viên phải có cờ eligible_for_defense = 1
            $eligibility = $this->eligibilityRepo->findByRegistrationId($registrationId);
            if (!$eligibility || !$eligibility->isEligibleForDefense()) {
                $this->transaction->rollBack();
                return Result::failure(
                    "Hồ sơ đăng ký ID {$registrationId} chưa Đủ điều kiện bảo vệ. Vui lòng hoàn tất thẩm định bản mềm và bản in trước."
                );
            }

            // b. Kiểm tra xem sinh viên đã có lịch bảo vệ chưa xóa nào hay không
            //    Nếu phiên cũ đã bị Trưởng khoa từ chối (rejected) và chưa có điểm, cho phép thay thế/hủy mềm để lập lịch lại.
            $existingSession = $this->defenseRepo->findSessionByRegistrationId($registrationId);
            if ($existingSession !== null) {
                if ($existingSession->canBeSuperseded() && !$this->defenseRepo->hasGradesForRegistration($registrationId)) {
                    $oldDefenseId = (int)$existingSession->getId();
                    $oldState = [
                        'status'               => $existingSession->getStatus()->value,
                        'dean_approval_status' => $existingSession->getDeanApprovalStatus()->value,
                        'defense_date'         => $existingSession->getDefenseDate(),
                        'location'             => $existingSession->getLocation(),
                    ];
                    $existingSession->supersede();
                    if (!$this->defenseRepo->softDeleteSession($oldDefenseId)) {
                        $this->transaction->rollBack();
                        return Result::failure("Không thể thay thế phiên bảo vệ bị từ chối (ID {$oldDefenseId}).");
                    }
                    $this->defenseRepo->recordAudit($actorId, 'DEFENSE_REJECTED_SUPERSEDED', $oldDefenseId, $oldState, [
                        'status'     => DefenseStatus::CANCELLED->value,
                        'deleted_at' => $existingSession->getDeletedAt(),
                    ]);
                } else {
                    $this->transaction->rollBack();
                    return Result::failure("Hồ sơ đăng ký ID {$registrationId} đã được xếp lịch bảo vệ trước đó.");
                }
            }

            // c. Kiểm tra xung đột phòng bảo vệ (INV-DEF-04)
            if ($this->defenseRepo->hasRoomTimeConflict($location, $defenseDate, null, $startTime, $endTime)) {
                $this->transaction->rollBack();
                return Result::failure("Vi phạm quy chế INV-DEF-04: Phòng '{$location}' đã có lịch bảo vệ khác tại thời điểm {$defenseDate}.");
            }

            // d. Kiểm tra trùng lịch của từng giảng viên (INV-DEF-04)
            foreach ($councilMemberObjects as $mem) {
                if ($this->defenseRepo->hasLecturerConflict($mem->getLecturerId(), $defenseDate, null, $startTime, $endTime)) {
                    $this->transaction->rollBack();
                    return Result::failure(
                        "Vi phạm quy chế INV-DEF-04: Giảng viên ID {$mem->getLecturerId()} đã có lịch ngồi hội đồng khác tại thời điểm {$defenseDate}."
                    );
                }
            }

            // e. Lấy ID Giảng viên hướng dẫn và kiểm tra loại trừ (INV-DEF-02)
            $supervisorId = $this->eligibilityRepo->getSupervisorId($registrationId);

            // 6. Khởi tạo đối tượng phiên bảo vệ và xác thực bất biến
            $session = new DefenseSession(
                null,
                $councilId,
                $registrationId,
                $defenseDate,
                $location,
                DefenseStatus::SCHEDULED,
                null,
                DeanApprovalStatus::PENDING,
                null,
                null,
                $startTime,
                $endTime,
                $councilMemberObjects
            );

            if ($supervisorId !== null && $supervisorId > 0) {
                $session->assertSupervisorExcluded($supervisorId);
            }
            $session->assertValidCouncilComposition();

            // 7. Lưu trữ giao dịch
            $defenseId = $this->defenseRepo->saveSession($session);
            $this->transaction->commit();

            return Result::success([
                'defense_id' => $defenseId,
                'registration_id' => $registrationId,
                'defense_date' => $defenseDate,
                'location' => $location,
                'status' => DefenseStatus::SCHEDULED->value,
                'dean_approval_status' => DeanApprovalStatus::PENDING->value,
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
            return Result::failure("Lỗi lưu lịch bảo vệ: " . $e->getMessage());
        } finally {
            $this->transaction->releaseLock(DefenseTransactionInterface::DEFENSE_SCHEDULE_LOCK);
        }
    }
}
