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

final class PersistScheduledDefenses
{
    public function __construct(
        private DefenseRepositoryInterface $defenses,
        private AdministrativeEligibilityRepositoryInterface $eligibility,
        private DefenseTransactionInterface $transaction
    ) {}

    public function execute(array $items, array $roles): Result
    {
        if (!DefenseSchedulingPolicy::isAuthorized($roles)) {
            return Result::failure('Quyền hạn không hợp lệ để lưu lịch bảo vệ.');
        }
        if ($items === []) {
            return Result::failure('Không có lịch bảo vệ hợp lệ để lưu.');
        }
        try {
            $this->transaction->begin();

            $seenRegIds = [];
            $prepared = [];
            $replaceableSessions = [];

            foreach ($items as $item) {
                $registrationId = (int)($item['registration_id'] ?? 0);
                if ($registrationId <= 0) {
                    throw new DomainException("ID hồ sơ đăng ký không hợp lệ: {$registrationId}");
                }
                if (isset($seenRegIds[$registrationId])) {
                    throw new DomainException("ASSIGNMENT_AMBIGUOUS: Hồ sơ đăng ký ID {$registrationId} bị trùng lặp trong danh sách xếp lịch.");
                }
                $seenRegIds[$registrationId] = true;

                $eligibility = $this->eligibility->findByRegistrationId($registrationId, true);
                if (!$eligibility || !$eligibility->isEligibleForDefense()) {
                    throw new DomainException(
                        "Hồ sơ đăng ký ID {$registrationId} chưa Đủ điều kiện bảo vệ (eligible_for_defense = 1)."
                    );
                }

                $existing = $this->defenses->findSessionByRegistrationId($registrationId);
                if ($existing !== null) {
                    if ($existing->getDeanApprovalStatus()->isApproved() || $existing->getStatus()->isCompleted()) {
                        throw new DomainException(
                            "ASSIGNMENT_AMBIGUOUS: Hồ sơ đăng ký ID {$registrationId} đã có phiên bảo vệ được Trưởng khoa phê duyệt (ID {$existing->getId()})."
                        );
                    }
                    if ($this->defenses->hasGradesForRegistration($registrationId)) {
                        throw new DomainException(
                            "Hồ sơ đăng ký ID {$registrationId} đã phát sinh điểm đánh giá, không thể ghi đè lịch bảo vệ."
                        );
                    }
                    $replaceableSessions[] = $existing;
                }

                $members = [];
                foreach ((array)($item['members'] ?? []) as $lecturerId => $roleName) {
                    if (is_array($roleName)) {
                        $lecturerId = (int)($roleName['lecturer_id'] ?? 0);
                        $roleName = $roleName['role'] ?? '';
                    }
                    $members[] = new CouncilMember(null, (int)$lecturerId, CouncilRole::fromLegacy((string)$roleName));
                }

                $session = new DefenseSession(
                    null,
                    isset($item['council_id']) ? (int)$item['council_id'] : null,
                    $registrationId,
                    (string)($item['defense_date'] ?? ''),
                    (string)($item['location'] ?? $item['room'] ?? ''),
                    DefenseStatus::SCHEDULED,
                    null,
                    DeanApprovalStatus::PENDING,
                    null,
                    null,
                    $item['start_time'] ?? null,
                    $item['end_time'] ?? null,
                    $members
                );

                $supervisorId = $this->eligibility->getSupervisorId($registrationId);
                if ($supervisorId !== null && $supervisorId > 0) {
                    $session->assertSupervisorExcluded($supervisorId);
                }
                $session->assertValidCouncilComposition();
                $prepared[] = $session;
            }

            foreach ($replaceableSessions as $oldSession) {
                $oldId = (int)$oldSession->getId();
                if ($oldSession->canBeSuperseded()) {
                    $oldSession->supersede();
                } else {
                    $oldSession->cancel();
                }
                if (!$this->defenses->softDeleteSession($oldId)) {
                    throw new DomainException("Không thể thay thế phiên bảo vệ cũ (ID {$oldId}).");
                }
            }

            $count = 0;
            foreach ($prepared as $session) {
                if ($this->defenses->hasRoomTimeConflict(
                    $session->getLocation(),
                    $session->getDefenseDate(),
                    null,
                    $session->getStartTime(),
                    $session->getEndTime()
                )) {
                    throw new DomainException(
                        "Vi phạm quy chế INV-DEF-04: Phòng '{$session->getLocation()}' đã có lịch bảo vệ trùng khung giờ tại {$session->getDefenseDate()}."
                    );
                }

                foreach ($session->getMembers() as $member) {
                    if ($this->defenses->hasLecturerConflict(
                        $member->getLecturerId(),
                        $session->getDefenseDate(),
                        null,
                        $session->getStartTime(),
                        $session->getEndTime()
                    )) {
                        throw new DomainException(
                            "Vi phạm quy chế INV-DEF-04: Giảng viên ID {$member->getLecturerId()} đã có lịch ngồi hội đồng trùng khung giờ tại {$session->getDefenseDate()}."
                        );
                    }
                }

                $this->defenses->saveSession($session);
                $count++;
            }

            $this->transaction->commit();
            return Result::success(['scheduled_count' => $count, 'total_evaluated' => count($items)]);
        } catch (\Throwable $e) {
            if ($this->transaction->inTransaction()) {
                $this->transaction->rollBack();
            }
            return Result::failure('Lỗi lưu lịch tự động: ' . $e->getMessage());
        }
    }
}
