<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Application;

use SmartThesis\Modules\Registration\Domain\AcademicGatewayInterface;
use SmartThesis\Modules\Registration\Domain\ProjectGroupMember;
use SmartThesis\Modules\Registration\Domain\ProjectGroupRepositoryInterface;
use SmartThesis\Modules\Registration\Domain\RegistrationTransactionInterface;
use SmartThesis\Shared\Domain\Result;
use Throwable;

/**
 * JoinProjectGroup — Use Case: Sinh viên tham gia nhóm đồ án bằng mã mời trong lớp học phần.
 */
final class JoinProjectGroup
{
    public function __construct(
        private readonly ProjectGroupRepositoryInterface $groupRepo,
        private readonly RegistrationTransactionInterface $transaction,
        private readonly AcademicGatewayInterface $academic
    ) {
    }

    public function execute(int $studentId, int $sectionId, string $joinCode): Result
    {
        if ($studentId <= 0) {
            return Result::failure('Mã sinh viên không hợp lệ.');
        }
        if ($sectionId <= 0) {
            return Result::failure('Mã lớp học phần không hợp lệ.');
        }

        $normalizedCode = strtoupper(trim($joinCode));
        if ($normalizedCode === '' || mb_strlen($normalizedCode) > 16) {
            return Result::failure('Mã tham gia nhóm không hợp lệ.');
        }

        $section = $this->academic->getSectionContext($sectionId);
        if ($section === null || !in_array((string)($section['status'] ?? ''), ['open', 'in_progress'], true)) {
            return Result::failure('Lớp học phần không tồn tại hoặc không còn ở trạng thái mở/đang học.');
        }

        $now = new \DateTimeImmutable();
        if (!empty($section['enroll_open_at']) && $now < new \DateTimeImmutable((string)$section['enroll_open_at'])) {
            return Result::failure('Cổng tham gia nhóm đồ án của lớp học phần chưa mở.');
        }
        if (!empty($section['enroll_close_at']) && $now > new \DateTimeImmutable((string)$section['enroll_close_at'])) {
            return Result::failure('Cổng tham gia nhóm đồ án của lớp học phần đã đóng.');
        }

        if (!$this->academic->isStudentEnrolledInSection($studentId, $sectionId)) {
            return Result::failure('Sinh viên chưa được ghi danh vào lớp học phần này.');
        }

        $this->transaction->beginTransaction();
        try {
            $group = $this->groupRepo->findGroupByJoinCodeForUpdate($sectionId, $normalizedCode);
            if ($group === null) {
                $this->transaction->rollBack();
                return Result::failure('Không tìm thấy nhóm tương ứng với mã mời trong lớp học phần này.');
            }

            if (!$group->isForming()) {
                $this->transaction->rollBack();
                return Result::failure('Nhóm đã chốt đề tài hoặc không còn mở tiếp nhận thành viên.');
            }

            if ($this->groupRepo->findActiveGroupForStudentInSection($studentId, $sectionId) !== null) {
                $this->transaction->rollBack();
                return Result::failure('Bạn đã tham gia một nhóm đồ án trong lớp học phần này.');
            }

            $groupId = (int)$group->getId();
            $activeCount = $this->groupRepo->countActiveMembersForUpdate($groupId);
            if ($activeCount >= $group->getMaxMembers()) {
                $this->transaction->rollBack();
                return Result::failure("Nhóm đã đủ số lượng thành viên tối đa ({$activeCount}/{$group->getMaxMembers()}).");
            }

            $this->groupRepo->addOrReactivateMember(
                $groupId,
                $sectionId,
                $studentId,
                ProjectGroupMember::ROLE_MEMBER
            );

            $this->transaction->commit();

            return Result::success(['group' => $group->toArray()]);
        } catch (Throwable $e) {
            $this->transaction->rollBack();
            if (str_contains($e->getMessage(), 'Duplicate entry') || str_contains($e->getMessage(), '1062')) {
                return Result::failure('Bạn đã thuộc một nhóm đang hoạt động trong lớp học phần này.');
            }
            return Result::failure('Tham gia nhóm đồ án thất bại: ' . $e->getMessage());
        }
    }
}
