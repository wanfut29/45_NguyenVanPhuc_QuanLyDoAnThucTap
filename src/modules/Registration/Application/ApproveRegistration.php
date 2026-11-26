<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Application;

use DateTimeImmutable;
use SmartThesis\Modules\Registration\Domain\AcademicGatewayInterface;
use SmartThesis\Modules\Registration\Domain\RegistrationRepositoryInterface;
use SmartThesis\Modules\Registration\Domain\RegistrationTransactionInterface;
use SmartThesis\Modules\Registration\Domain\TopicGatewayInterface;
use SmartThesis\Shared\Domain\Result;
use Throwable;

/**
 * ApproveRegistration — Use Case: Giảng viên phê duyệt đơn đăng ký đề tài của sinh viên.
 *
 * TUÂN THỦ NGHIÊM NGẶT RANH GIỚI M5:
 * - Kiểm tra phân quyền: Chỉ giảng viên hướng dẫn của đề tài đó mới được duyệt (INV-REG-09).
 * - Kiểm tra trạng thái đơn: Chỉ đơn đang ở trạng thái 'pending' mới được phê duyệt.
 * - Kiểm tra sức chứa đề tài (slots) và định mức giảng viên (quota).
 * - Thực thi triệt tiêu nguyện vọng (INV-REG-07): Ngay khi được duyệt, mọi đơn 'pending' khác của sinh viên
 *   lập tức bị từ chối tự động.
 * - Bao bọc toàn bộ trong Database Transaction.
 */
class ApproveRegistration
{
    private RegistrationRepositoryInterface $registrationRepo;
    private RegistrationTransactionInterface $transaction;
    private AcademicGatewayInterface $academic;
    private TopicGatewayInterface $topics;

    public function __construct(
        RegistrationRepositoryInterface $registrationRepo,
        RegistrationTransactionInterface $transaction,
        AcademicGatewayInterface $academic,
        TopicGatewayInterface $topics,
        private readonly ?DateTimeImmutable $operationTime = null
    ) {
        $this->registrationRepo = $registrationRepo;
        $this->transaction = $transaction;
        $this->academic = $academic;
        $this->topics = $topics;
    }

    public function execute(int $registrationId, int $actorLecturerId, bool $isAdmin = false): Result
    {
        if ($registrationId <= 0) {
            return Result::failure("Mã đơn đăng ký không hợp lệ.");
        }
        if ($actorLecturerId <= 0) {
            return Result::failure("Mã người thực hiện không hợp lệ.");
        }

        // 1. Tải bản ghi đăng ký
        $registration = $this->registrationRepo->findById($registrationId);
        if (!$registration) {
            return Result::failure("Không tìm thấy đơn đăng ký với ID: {$registrationId}.");
        }

        $targetLecturerId = $registration->getLecturerId();

        // 2. Kiểm tra phân quyền sở hữu của Giảng viên (IDOR Protection, trừ khi là Admin)
        if (!$isAdmin && $targetLecturerId !== $actorLecturerId) {
            return Result::failure("Giảng viên không có quyền phê duyệt đơn đăng ký của giảng viên khác.");
        }

        // 3. Kiểm tra trạng thái đơn hợp lệ
        if (!$registration->isPending()) {
            return Result::failure("Chỉ có thể phê duyệt đơn đăng ký đang ở trạng thái chờ duyệt (pending). Trạng thái hiện tại: {$registration->getStatus()->getValue()}.");
        }

        // 4. Transaction Boundary: Phê duyệt + Kiểm tra sức chứa & định mức với Row Lock + Triệt tiêu các nguyện vọng khác
        $this->transaction->beginTransaction();
        try {
            $sectionId = $registration->getSectionId();
            $groupId = $registration->getGroupId();
            $topic = $this->topics->findTopic($registration->getTopicId());
            $isCourseProject = ($sectionId !== null) || ($topic && ($topic['type'] ?? '') === 'course_project');

            // Nếu là nhóm đồ án và đã có thành viên trong nhóm được duyệt cùng đề tài, slot của nhóm đã được tính
            $groupAlreadyApproved = false;
            $groupSiblings = [];
            if ($isCourseProject && $groupId !== null) {
                $groupSiblings = $this->registrationRepo->findGroupMemberRegistrations($groupId);
                foreach ($groupSiblings as $sibling) {
                    if ($sibling->getTopicId() === $registration->getTopicId()
                        && ($sibling->isApproved() || $sibling->isInProgress())) {
                        $groupAlreadyApproved = true;
                        break;
                    }
                }
            }

            // Kiểm tra sức chứa đề tài còn slot hay không (INV-REG-06) với Row Lock
            if ($topic && !$groupAlreadyApproved) {
                $occupiedSlots = $this->registrationRepo->countOccupiedSlotsByTopicIdForUpdate($registration->getTopicId());
                if ($occupiedSlots >= $topic['max_slots']) {
                    $this->transaction->rollBack();
                    return Result::failure("Đề tài đã đủ số lượng " . ($isCourseProject ? 'nhóm/sinh viên' : 'sinh viên') . " tham gia ({$occupiedSlots}/{$topic['max_slots']}).");
                }
            }

            // Kiểm tra định mức QĐ 339 chỉ áp dụng cho KLTN / Thực tập (KHÔNG áp dụng cho course_project)
            if (!$isCourseProject) {
                $track = ($topic && (!empty($topic['is_thesis']) || ($topic['type'] ?? '') === 'thesis')) ? 'thesis' : 'internship';
                $roundId = method_exists($this->registrationRepo, 'getRoundId') ? $this->registrationRepo->getRoundId() : null;
                if ($roundId === null && method_exists($this->registrationRepo, 'findRoundIdByRegistrationId')) {
                    $roundId = $this->registrationRepo->findRoundIdByRegistrationId($registrationId);
                }
                $maxQuota = $this->academic->lecturerMaxQuota($targetLecturerId, $track, $roundId);
                if ($maxQuota !== null) {
                    $approvedCount = $this->registrationRepo->countApprovedStudentsByLecturerIdForUpdate($targetLecturerId, $track);
                    if ($approvedCount >= $maxQuota) {
                        $this->transaction->rollBack();
                        return Result::failure("Giảng viên đã đạt định mức số lượng sinh viên hướng dẫn tối đa ({$maxQuota}).");
                    }
                }
            }

            $at = $this->operationTime ?? new DateTimeImmutable();
            $registration->approve($at, $at);
            $this->registrationRepo->save($registration);

            // Triệt tiêu nguyện vọng (INV-REG-07) theo đúng phạm vi học phần hoặc capstone
            $rejectedOtherCount = $this->registrationRepo->rejectOtherPendingRegistrations(
                $registration->getStudentId(),
                $registration->getId(),
                "Tự động từ chối do sinh viên đã được phê duyệt đề tài khác (Mã đăng ký: {$registration->getId()}).",
                $sectionId,
                true
            );

            // Duyệt đồng thời các thành viên cùng nhóm đồ án học phần
            $approvedMemberIds = [$registration->getStudentId()];
            if ($isCourseProject && $groupId !== null) {
                foreach ($groupSiblings as $sibling) {
                    if ($sibling->getId() === $registration->getId()
                        || $sibling->getTopicId() !== $registration->getTopicId()
                        || !$sibling->isPending()) {
                        continue;
                    }
                    $sibling->approve($at, $at);
                    $this->registrationRepo->save($sibling);
                    $rejectedOtherCount += $this->registrationRepo->rejectOtherPendingRegistrations(
                        $sibling->getStudentId(),
                        $sibling->getId(),
                        "Tự động từ chối do nhóm đã được phê duyệt đề tài (Mã đăng ký: {$sibling->getId()}).",
                        $sectionId,
                        true
                    );
                    $approvedMemberIds[] = $sibling->getStudentId();
                }
            }

            $this->transaction->commit();

            return Result::success([
                'registration_id'      => $registration->getId(),
                'status'               => 'approved',
                'approved_at'          => $registration->getApprovedAt()?->format('Y-m-d H:i:s'),
                'rejected_other_count' => $rejectedOtherCount,
                'approved_member_ids'  => $approvedMemberIds,
            ]);
        } catch (Throwable $e) {
            $this->transaction->rollBack();
            return Result::failure("Phê duyệt đơn đăng ký thất bại: " . $e->getMessage());
        }
    }
}
