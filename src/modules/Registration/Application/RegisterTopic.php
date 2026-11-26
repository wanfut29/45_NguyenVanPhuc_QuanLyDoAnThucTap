<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Application;

use SmartThesis\Modules\Registration\Domain\AcademicGatewayInterface;
use SmartThesis\Modules\Registration\Domain\ProjectGroup;
use SmartThesis\Modules\Registration\Domain\ProjectGroupRepositoryInterface;
use SmartThesis\Modules\Registration\Domain\Registration;
use SmartThesis\Modules\Registration\Domain\RegistrationRepositoryInterface;
use SmartThesis\Modules\Registration\Domain\RegistrationTransactionInterface;
use SmartThesis\Modules\Registration\Domain\TopicGatewayInterface;
use SmartThesis\Shared\Domain\Result;
use Throwable;

/**
 * RegisterTopic — Use Case: Sinh viên nộp đơn đăng ký đề tài (KLTN, Thực tập hoặc Đồ án học phần).
 */
class RegisterTopic
{
    private RegistrationRepositoryInterface $registrationRepo;
    private RegistrationTransactionInterface $transaction;
    private AcademicGatewayInterface $academic;
    private TopicGatewayInterface $topics;
    private ?ProjectGroupRepositoryInterface $groupRepo;

    public function __construct(
        RegistrationRepositoryInterface $registrationRepo,
        RegistrationTransactionInterface $transaction,
        AcademicGatewayInterface $academic,
        TopicGatewayInterface $topics,
        ?ProjectGroupRepositoryInterface $groupRepo = null
    ) {
        $this->registrationRepo = $registrationRepo;
        $this->transaction = $transaction;
        $this->academic = $academic;
        $this->topics = $topics;
        $this->groupRepo = $groupRepo;
    }

    public function execute(
        int $studentId,
        int $topicId,
        ?int $sectionId = null,
        ?int $groupId = null,
        ?int $parentRegistrationId = null
    ): Result {
        if ($studentId <= 0) {
            return Result::failure("Mã sinh viên không hợp lệ.");
        }
        if ($topicId <= 0) {
            return Result::failure("Mã đề tài không hợp lệ.");
        }

        // 1. Kiểm tra đề tài tồn tại và đang mở (INV-REG-02)
        $topic = $this->topics->findTopic($topicId);
        if (!$topic) {
            return Result::failure("Không tìm thấy đề tài với ID: {$topicId}.");
        }
        if (!$topic['is_open']) {
            return Result::failure("Đề tài hiện không ở trạng thái mở hoặc chưa được phê duyệt.");
        }

        $topicSectionId = !empty($topic['section_id']) ? (int)$topic['section_id'] : null;
        $isCourseProject = (($topic['type'] ?? '') === 'course_project')
            || !empty($topic['is_course_project'])
            || $sectionId !== null
            || $topicSectionId !== null;

        if ($isCourseProject) {
            return $this->executeCourseProject(
                $studentId,
                $topicId,
                $topic,
                $sectionId ?? $topicSectionId,
                $groupId,
                $parentRegistrationId
            );
        }

        // Luồng Khóa luận / Thực tập tốt nghiệp (Capstone)
        if (!$this->academic->isRegistrationRoundOpen()) {
            return Result::failure("Hiện tại không có đợt học vụ nào đang mở để đăng ký đề tài.");
        }

        $roundId = method_exists($this->registrationRepo, 'getRoundId') ? $this->registrationRepo->getRoundId() : null;
        if ($roundId !== null && $roundId > 0
            && method_exists($this->registrationRepo, 'hasTopicOfferingForRound')
            && !$this->registrationRepo->hasTopicOfferingForRound($topicId, $roundId)) {
            $hasAnyOffering = !method_exists($this->registrationRepo, 'topicHasAnyOffering')
                || $this->registrationRepo->topicHasAnyOffering($topicId);
            if ($hasAnyOffering) {
                return Result::failure("Đề tài chưa được mở trong đợt đăng ký hiện tại.");
            }
        }

        if ($topic['is_thesis']) {
            if (!$this->academic->isStudentEligibleForThesis($studentId)) {
                return Result::failure("Sinh viên chưa đủ điều kiện học vụ để làm Khóa luận tốt nghiệp.");
            }
        } elseif (method_exists($this->registrationRepo, 'isStudentEligibleForInternship')
            && !$this->registrationRepo->isStudentEligibleForInternship($studentId)) {
            return Result::failure("Sinh viên chưa đủ điều kiện học vụ (GPA/rèn luyện) để đăng ký Thực tập tốt nghiệp.");
        }

        if ($parentRegistrationId !== null && $parentRegistrationId > 0) {
            if (!$this->isLineageCandidateValid([$studentId], $parentRegistrationId)) {
                return Result::failure("Đề tài tiền thân (lineage) không tồn tại, chưa hoàn tất hoặc không thuộc quyền của bạn.");
            }
        } else {
            $parentRegistrationId = null;
        }

        $bindingColor = $topic['binding_color'];

        // Chỉ kiểm tra active capstone (section_id IS NULL) — không bị chặn bởi đồ án học phần song song
        $existingActive = $this->registrationRepo->findActiveByStudentId($studentId, null, true);
        if ($existingActive !== null) {
            return Result::failure("Sinh viên đã có một đơn đăng ký đang hoạt động (chờ duyệt hoặc đã được phê duyệt).");
        }
        if (method_exists($this->registrationRepo, 'hasActiveExternalInternshipForStudent')
            && $this->registrationRepo->hasActiveExternalInternshipForStudent($studentId, false)) {
            return Result::failure("Sinh viên đang có hồ sơ ứng tuyển hoặc thực tập doanh nghiệp đang hoạt động.");
        }

        $this->transaction->beginTransaction();
        try {
            $lockedActive = $this->registrationRepo->findActiveByStudentIdForUpdate($studentId, null, true);
            if ($lockedActive !== null) {
                $this->transaction->rollBack();
                return Result::failure("Sinh viên đã có một đơn đăng ký đang hoạt động.");
            }
            if (method_exists($this->registrationRepo, 'hasActiveExternalInternshipForStudent')
                && $this->registrationRepo->hasActiveExternalInternshipForStudent($studentId, true)) {
                $this->transaction->rollBack();
                return Result::failure("Sinh viên đang có hồ sơ ứng tuyển hoặc thực tập doanh nghiệp đang hoạt động.");
            }

            $occupiedSlots = $this->registrationRepo->countOccupiedSlotsByTopicIdForUpdate($topicId, true);
            if ($occupiedSlots >= $topic['max_slots']) {
                $this->transaction->rollBack();
                return Result::failure("Đề tài đã hết slot tiếp nhận sinh viên ({$occupiedSlots}/{$topic['max_slots']}).");
            }

            $track = (!empty($topic['is_thesis']) || ($topic['type'] ?? '') === 'thesis') ? 'thesis' : 'internship';
            $roundId = method_exists($this->registrationRepo, 'getRoundId') ? $this->registrationRepo->getRoundId() : null;
            $maxQuota = $this->academic->lecturerMaxQuota($topic['lecturer_id'], $track, $roundId);
            if ($maxQuota === null) {
                $this->transaction->rollBack();
                return Result::failure("Không thể thẩm định định mức hướng dẫn của giảng viên.");
            }
            $approvedStudents = $this->registrationRepo->countApprovedStudentsByLecturerIdForUpdate($topic['lecturer_id'], $track, true);
            if ($approvedStudents >= $maxQuota) {
                $this->transaction->rollBack();
                return Result::failure("Giảng viên đã đạt định mức số lượng sinh viên hướng dẫn tối đa ({$maxQuota}).");
            }

            $registration = Registration::createPending(
                $studentId,
                $topicId,
                $topic['lecturer_id'],
                $bindingColor,
                null,
                null,
                $parentRegistrationId
            );

            $newRegistrationId = $this->registrationRepo->save($registration);

            $this->transaction->commit();

            return Result::success([
                'registration_id'        => $newRegistrationId,
                'student_id'             => $studentId,
                'topic_id'               => $topicId,
                'lecturer_id'            => $topic['lecturer_id'],
                'status'                 => 'pending',
                'binding_color'          => $bindingColor,
                'section_id'             => null,
                'group_id'               => null,
                'parent_registration_id' => $parentRegistrationId,
            ]);
        } catch (Throwable $e) {
            $this->transaction->rollBack();
            if (str_contains($e->getMessage(), 'Duplicate entry') || str_contains($e->getMessage(), '1062')) {
                return Result::failure("Sinh viên đã từng đăng ký đề tài này trong hệ thống.");
            }
            return Result::failure("Đăng ký đề tài thất bại: " . $e->getMessage());
        }
    }

    /**
     * Luồng đăng ký Đồ án học phần theo tín chỉ (song song nhiều học phần, hỗ trợ nhóm 1-4 SV & lineage).
     *
     * @param array<string, mixed> $topic
     */
    private function executeCourseProject(
        int $studentId,
        int $topicId,
        array $topic,
        ?int $sectionId,
        ?int $groupId,
        ?int $parentRegistrationId
    ): Result {
        if ($sectionId === null || $sectionId <= 0) {
            return Result::failure("Đề tài đồ án học phần chưa được gắn lớp học phần hợp lệ.");
        }
        $topicSectionId = !empty($topic['section_id']) ? (int)$topic['section_id'] : null;
        if ($topicSectionId !== null && $topicSectionId !== $sectionId) {
            return Result::failure("Đề tài không thuộc lớp học phần đang chọn.");
        }

        $section = $this->academic->getSectionContext($sectionId);
        if (!$section) {
            return Result::failure("Không tìm thấy lớp học phần ID: {$sectionId}.");
        }
        if (!in_array((string)($section['status'] ?? ''), ['open', 'in_progress'], true)) {
            return Result::failure("Lớp học phần hiện không mở đăng ký đề tài.");
        }

        $now = new \DateTimeImmutable();
        if (!empty($section['enroll_open_at']) && $now < new \DateTimeImmutable((string)$section['enroll_open_at'])) {
            return Result::failure("Cổng đăng ký đề tài của lớp học phần chưa mở.");
        }
        if (!empty($section['enroll_close_at']) && $now > new \DateTimeImmutable((string)$section['enroll_close_at'])) {
            return Result::failure("Cổng đăng ký đề tài của lớp học phần đã đóng.");
        }

        if (!$this->academic->isStudentEnrolledInSection($studentId, $sectionId)) {
            return Result::failure("Bạn chưa được ghi danh vào lớp học phần này.");
        }

        if ($parentRegistrationId !== null && $parentRegistrationId > 0) {
            if (empty($section['allow_lineage_inheritance'])) {
                return Result::failure("Lớp học phần này không cho phép kế thừa đề tài từ học kỳ trước.");
            }
        } else {
            $parentRegistrationId = null;
        }

        $this->transaction->beginTransaction();
        try {
            $effectiveGroupId = null;
            $memberIds = [$studentId];
            $minTeam = max(1, (int)($section['min_team_size'] ?? 1));
            $maxTeam = min(4, max($minTeam, (int)($section['max_team_size'] ?? 4)));

            if ($groupId !== null && $groupId > 0) {
                if ($this->groupRepo === null) {
                    $this->transaction->rollBack();
                    return Result::failure("Hệ thống chưa khởi tạo kho quản lý nhóm đồ án.");
                }
                $group = $this->groupRepo->findGroupByIdForUpdate($groupId);
                if (!$group || $group->getSectionId() !== $sectionId) {
                    $this->transaction->rollBack();
                    return Result::failure("Nhóm đồ án không tồn tại hoặc không thuộc lớp học phần này.");
                }
                if ($group->getLeaderStudentId() !== $studentId) {
                    $this->transaction->rollBack();
                    return Result::failure("Chỉ nhóm trưởng mới có quyền đăng ký đề tài cho cả nhóm.");
                }
                if (!$group->isForming()) {
                    $this->transaction->rollBack();
                    return Result::failure("Nhóm này đã chốt đề tài hoặc đã kết thúc.");
                }

                $members = $this->groupRepo->findActiveMembers($groupId);
                $memberIds = [];
                foreach ($members as $member) {
                    $memberIds[] = $member->getStudentId();
                }
                if (!in_array($studentId, $memberIds, true)) {
                    $memberIds[] = $studentId;
                }
                $memberCount = count($memberIds);
                if ($memberCount < $minTeam || $memberCount > min($maxTeam, $group->getMaxMembers())) {
                    $this->transaction->rollBack();
                    return Result::failure("Sĩ số nhóm ({$memberCount}) chưa thỏa mãn quy định {$minTeam}-{$maxTeam} sinh viên của lớp học phần.");
                }
                $effectiveGroupId = $groupId;
            } else {
                if ($this->groupRepo !== null) {
                    $activeGroup = $this->groupRepo->findActiveGroupForStudentInSection($studentId, $sectionId);
                    if ($activeGroup !== null) {
                        $this->transaction->rollBack();
                        return Result::failure("Bạn đang thuộc nhóm {$activeGroup->getGroupCode()}; vui lòng đăng ký theo nhóm.");
                    }
                }
                if ($minTeam > 1) {
                    $this->transaction->rollBack();
                    return Result::failure("Lớp học phần yêu cầu tối thiểu {$minTeam} sinh viên/nhóm. Vui lòng tạo hoặc tham gia nhóm trước.");
                }
            }

            if ($parentRegistrationId !== null && !$this->isLineageCandidateValid($memberIds, $parentRegistrationId)) {
                $this->transaction->rollBack();
                return Result::failure("Đề tài tiền thân không hợp lệ hoặc chưa hoàn tất cho nhóm/sinh viên này.");
            }

            foreach ($memberIds as $memberId) {
                if (!$this->academic->isStudentEnrolledInSection($memberId, $sectionId)) {
                    $this->transaction->rollBack();
                    return Result::failure("Thành viên ID {$memberId} chưa được ghi danh trong lớp học phần này.");
                }
                $lockedActive = $this->registrationRepo->findActiveByStudentIdForUpdate($memberId, $sectionId);
                if ($lockedActive !== null) {
                    $this->transaction->rollBack();
                    return Result::failure("Sinh viên ID {$memberId} đã có đơn đăng ký đang hoạt động trong lớp học phần này.");
                }
            }

            $occupiedSlots = $this->registrationRepo->countOccupiedSlotsByTopicIdForUpdate($topicId, true);
            if ($occupiedSlots >= $topic['max_slots']) {
                $this->transaction->rollBack();
                return Result::failure("Đề tài đã hết chỉ tiêu nhóm tiếp nhận ({$occupiedSlots}/{$topic['max_slots']}).");
            }

            $primaryRegistrationId = null;
            $memberRegistrationIds = [];
            foreach ($memberIds as $memberId) {
                $reg = Registration::createPending(
                    $memberId,
                    $topicId,
                    $topic['lecturer_id'],
                    null,
                    $sectionId,
                    $effectiveGroupId,
                    $parentRegistrationId
                );
                $savedId = $this->registrationRepo->save($reg);
                $memberRegistrationIds[] = $savedId;
                if ($memberId === $studentId) {
                    $primaryRegistrationId = $savedId;
                }
            }

            if ($effectiveGroupId !== null && $this->groupRepo !== null) {
                $this->groupRepo->updateGroupStatusAndTopic($effectiveGroupId, ProjectGroup::STATUS_LOCKED, $topicId);
            }

            $this->transaction->commit();

            return Result::success([
                'registration_id'         => $primaryRegistrationId ?? $memberRegistrationIds[0],
                'member_registration_ids' => $memberRegistrationIds,
                'student_id'              => $studentId,
                'topic_id'                => $topicId,
                'lecturer_id'             => $topic['lecturer_id'],
                'section_id'              => $sectionId,
                'group_id'                => $effectiveGroupId,
                'parent_registration_id'  => $parentRegistrationId,
                'status'                  => 'pending',
                'binding_color'           => null,
            ]);
        } catch (Throwable $e) {
            $this->transaction->rollBack();
            if (str_contains($e->getMessage(), 'Duplicate entry') || str_contains($e->getMessage(), '1062')) {
                return Result::failure("Sinh viên đã có đơn đăng ký đang hoạt động trong lớp học phần này.");
            }
            return Result::failure("Đăng ký đề tài học phần thất bại: " . $e->getMessage());
        }
    }

    /**
     * @param int[] $memberIds
     */
    private function isLineageCandidateValid(array $memberIds, int $parentRegistrationId): bool
    {
        foreach ($memberIds as $memberId) {
            $candidates = $this->registrationRepo->findCompletedLineageCandidates((int)$memberId);
            foreach ($candidates as $cand) {
                if ((int)($cand['registration_id'] ?? 0) === $parentRegistrationId) {
                    return true;
                }
            }
        }
        return false;
    }
}
