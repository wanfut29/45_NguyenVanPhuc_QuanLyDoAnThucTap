<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Application;

use SmartThesis\Modules\Registration\Domain\AcademicGatewayInterface;
use SmartThesis\Modules\Registration\Domain\ProjectGroup;
use SmartThesis\Modules\Registration\Domain\ProjectGroupMember;
use SmartThesis\Modules\Registration\Domain\ProjectGroupRepositoryInterface;
use SmartThesis\Modules\Registration\Domain\RegistrationTransactionInterface;
use SmartThesis\Shared\Domain\Result;
use Throwable;

/**
 * CreateProjectGroup — Use Case: Sinh viên tạo nhóm đồ án trong lớp học phần đã ghi danh.
 */
final class CreateProjectGroup
{
    public function __construct(
        private readonly ProjectGroupRepositoryInterface $groupRepo,
        private readonly RegistrationTransactionInterface $transaction,
        private readonly AcademicGatewayInterface $academic
    ) {
    }

    public function execute(
        int $studentId,
        int $sectionId,
        string $groupName,
        ?int $requestedMaxMembers = null
    ): Result {
        if ($studentId <= 0) {
            return Result::failure('Mã sinh viên không hợp lệ.');
        }
        if ($sectionId <= 0) {
            return Result::failure('Mã lớp học phần không hợp lệ.');
        }

        $trimmedName = trim($groupName);
        $nameLen = mb_strlen($trimmedName);
        if ($nameLen < 2 || $nameLen > 150) {
            return Result::failure('Tên nhóm phải có độ dài từ 2 đến 150 ký tự.');
        }

        $section = $this->academic->getSectionContext($sectionId);
        if ($section === null || !in_array((string)($section['status'] ?? ''), ['open', 'in_progress'], true)) {
            return Result::failure('Lớp học phần không tồn tại hoặc không còn ở trạng thái mở/đang học.');
        }

        $now = new \DateTimeImmutable();
        if (!empty($section['enroll_open_at']) && $now < new \DateTimeImmutable((string)$section['enroll_open_at'])) {
            return Result::failure('Cổng đăng ký nhóm đồ án của lớp học phần chưa mở.');
        }
        if (!empty($section['enroll_close_at']) && $now > new \DateTimeImmutable((string)$section['enroll_close_at'])) {
            return Result::failure('Cổng đăng ký nhóm đồ án của lớp học phần đã đóng.');
        }

        if (!$this->academic->isStudentEnrolledInSection($studentId, $sectionId)) {
            return Result::failure('Sinh viên chưa được ghi danh vào lớp học phần này.');
        }

        $minTeamSize = max(1, (int)($section['min_team_size'] ?? 1));
        $maxTeamSize = min(4, max($minTeamSize, (int)($section['max_team_size'] ?? 4)));
        $maxMembers = $requestedMaxMembers ?? $maxTeamSize;
        if ($maxMembers < $minTeamSize || $maxMembers > $maxTeamSize || $maxMembers > 4) {
            return Result::failure("Số thành viên tối đa phải nằm trong khoảng {$minTeamSize}–{$maxTeamSize}.");
        }

        $maxGroups = (int)($section['max_groups'] ?? 0);

        $this->transaction->beginTransaction();
        try {
            if ($this->groupRepo->findActiveGroupForStudentInSection($studentId, $sectionId) !== null) {
                $this->transaction->rollBack();
                return Result::failure('Bạn đã tham gia một nhóm đồ án trong lớp học phần này.');
            }

            $currentGroupCount = $this->groupRepo->countGroupsInSectionForUpdate($sectionId);
            if ($maxGroups > 0 && $currentGroupCount >= $maxGroups) {
                $this->transaction->rollBack();
                return Result::failure("Lớp học phần đã đạt số lượng nhóm tối đa ({$maxGroups}).");
            }

            $joinCode = '';
            for ($attempt = 0; $attempt < 5; $attempt++) {
                $candidate = strtoupper(bin2hex(random_bytes(4)));
                if ($this->groupRepo->findGroupByJoinCodeForUpdate($sectionId, $candidate) === null) {
                    $joinCode = $candidate;
                    break;
                }
            }
            if ($joinCode === '') {
                $this->transaction->rollBack();
                return Result::failure('Không thể khởi tạo mã mời nhóm duy nhất, vui lòng thử lại.');
            }

            $groupCode = $this->groupRepo->nextGroupCodeForSection($sectionId);
            $group = ProjectGroup::createForming(
                $sectionId,
                $groupCode,
                $trimmedName,
                $joinCode,
                $studentId,
                $maxMembers
            );

            $groupId = $this->groupRepo->saveGroup($group);
            $this->groupRepo->addOrReactivateMember(
                $groupId,
                $sectionId,
                $studentId,
                ProjectGroupMember::ROLE_LEADER
            );

            $this->transaction->commit();

            return Result::success(['group' => $group->toArray()]);
        } catch (Throwable $e) {
            $this->transaction->rollBack();
            if (str_contains($e->getMessage(), 'Duplicate entry') || str_contains($e->getMessage(), '1062')) {
                return Result::failure('Bạn đã có nhóm hoạt động hoặc bị xung đột dữ liệu trong lớp học phần.');
            }
            return Result::failure('Tạo nhóm đồ án thất bại: ' . $e->getMessage());
        }
    }
}
