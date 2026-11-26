<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Application;

use SmartThesis\Modules\Registration\Domain\ProjectGroup;
use SmartThesis\Modules\Registration\Domain\ProjectGroupRepositoryInterface;
use SmartThesis\Modules\Registration\Domain\RegistrationTransactionInterface;
use SmartThesis\Shared\Domain\Result;
use Throwable;

/**
 * LeaveProjectGroup — Use Case: Sinh viên rời khỏi nhóm đồ án đang hình thành trong lớp học phần.
 */
final class LeaveProjectGroup
{
    public function __construct(
        private readonly ProjectGroupRepositoryInterface $groupRepo,
        private readonly RegistrationTransactionInterface $transaction
    ) {
    }

    public function execute(int $studentId, int $sectionId): Result
    {
        if ($studentId <= 0) {
            return Result::failure('Mã sinh viên không hợp lệ.');
        }
        if ($sectionId <= 0) {
            return Result::failure('Mã lớp học phần không hợp lệ.');
        }

        $this->transaction->beginTransaction();
        try {
            $activeGroup = $this->groupRepo->findActiveGroupForStudentInSection($studentId, $sectionId);
            if ($activeGroup === null) {
                $this->transaction->rollBack();
                return Result::failure('Bạn hiện không thuộc nhóm đồ án nào trong lớp học phần này.');
            }

            $group = $this->groupRepo->findGroupByIdForUpdate((int)$activeGroup->getId());
            if ($group === null) {
                $this->transaction->rollBack();
                return Result::failure('Không tìm thấy thông tin nhóm đồ án.');
            }

            if (!$group->isForming()) {
                $this->transaction->rollBack();
                return Result::failure('Nhóm đã chốt đề tài hoặc đã kết thúc, không thể rời nhóm.');
            }

            $groupId = (int)$group->getId();
            $activeCount = $this->groupRepo->countActiveMembersForUpdate($groupId);

            if ($studentId === $group->getLeaderStudentId()) {
                if ($activeCount > 1) {
                    $this->transaction->rollBack();
                    return Result::failure('Nhóm trưởng không thể rời nhóm khi vẫn còn thành viên khác. Vui lòng yêu cầu các thành viên rời nhóm trước.');
                }

                $this->groupRepo->markMemberLeft($groupId, $studentId);
                $group->dissolve();
                $this->groupRepo->updateGroupStatusAndTopic($groupId, ProjectGroup::STATUS_DISSOLVED, null);

                $this->transaction->commit();
                return Result::success([
                    'dissolved' => true,
                    'group' => $group->toArray(),
                ]);
            }

            $this->groupRepo->markMemberLeft($groupId, $studentId);
            $this->transaction->commit();

            return Result::success([
                'dissolved' => false,
                'group' => $group->toArray(),
            ]);
        } catch (Throwable $e) {
            $this->transaction->rollBack();
            return Result::failure('Rời nhóm đồ án thất bại: ' . $e->getMessage());
        }
    }
}
