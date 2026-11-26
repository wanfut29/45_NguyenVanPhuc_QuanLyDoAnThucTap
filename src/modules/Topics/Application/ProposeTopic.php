<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Topics\Application;

use InvalidArgumentException;
use SmartThesis\Modules\Topics\Domain\AcademicEligibilityGatewayInterface;
use SmartThesis\Modules\Topics\Domain\Topic;
use SmartThesis\Modules\Topics\Domain\TopicApprovalStatus;
use SmartThesis\Modules\Topics\Domain\TopicRepositoryInterface;
use SmartThesis\Modules\Topics\Domain\TopicSource;
use SmartThesis\Modules\Topics\Domain\TopicStatus;
use SmartThesis\Modules\Topics\Domain\TopicType;
use SmartThesis\Modules\Topics\Domain\TopicWorkflowRepositoryInterface;
use SmartThesis\Shared\Domain\Result;

/**
 * ProposeTopic — Use Case: Sinh viên đề xuất đề tài cá nhân hóa.
 *
 * Ranh giới học vụ:
 * - Kiểm tra điều kiện làm khóa luận qua AcademicBridge::isStudentEligibleForThesis($studentId).
 * - Nếu không đủ điều kiện làm khóa luận, tự động chuyển loại sang thực tập ('internship').
 */
class ProposeTopic
{
    public function __construct(
        private readonly TopicRepositoryInterface $topicRepository,
        private readonly TopicWorkflowRepositoryInterface $workflowRepository,
        private readonly AcademicEligibilityGatewayInterface $academicEligibility
    ) {
    }

    public function execute(array $data, int $studentId): Result
    {
        $title = trim((string)($data['title'] ?? ''));
        $description = trim((string)($data['description'] ?? ''));
        $lecturerId = (int)($data['lecturer_id'] ?? 0);
        $requestedType = (string)($data['type'] ?? 'thesis');

        if ($studentId <= 0) {
            return Result::failure("ID sinh viên không hợp lệ.");
        }
        if ($lecturerId <= 0) {
            return Result::failure("Vui lòng chọn giảng viên hướng dẫn hợp lệ.");
        }
        if ($title === '') {
            return Result::failure("Tiêu đề đề tài không được để trống.");
        }
        if ($description === '') {
            return Result::failure("Mô tả đề tài không được để trống.");
        }
        if (method_exists($this->workflowRepository, 'isActiveLecturer')
            && !$this->workflowRepository->isActiveLecturer($lecturerId)) {
            return Result::failure("Giảng viên hướng dẫn được chọn không tồn tại hoặc không còn hoạt động.");
        }

        $sectionId = !empty($data['section_id']) ? (int)$data['section_id'] : null;
        $groupId = !empty($data['group_id']) ? (int)$data['group_id'] : null;
        $parentRegId = !empty($data['parent_registration_id']) ? (int)$data['parent_registration_id'] : null;
        $courseId = null;
        $explicitRoundId = isset($data['round_id']) && (int)$data['round_id'] > 0 ? (int)$data['round_id'] : null;

        if ($requestedType === TopicType::COURSE_PROJECT) {
            if ($sectionId === null) {
                return Result::failure("Đề xuất đề tài đồ án học phần cần chọn lớp học phần hợp lệ.");
            }
            $sectionCtx = $this->academicEligibility->findSectionContext($sectionId);
            if ($sectionCtx === null || !$this->academicEligibility->isStudentEnrolledInSection($studentId, $sectionId)) {
                return Result::failure("Bạn chưa được ghi danh vào lớp học phần này.");
            }
            if (!in_array((string)($sectionCtx['status'] ?? ''), ['open', 'in_progress'], true)) {
                return Result::failure("Lớp học phần hiện không mở đăng ký đề tài.");
            }
            $now = new \DateTimeImmutable();
            if (!empty($sectionCtx['enroll_open_at']) && $now < new \DateTimeImmutable((string)$sectionCtx['enroll_open_at'])) {
                return Result::failure("Cổng đăng ký đề tài của lớp học phần chưa mở.");
            }
            if (!empty($sectionCtx['enroll_close_at']) && $now > new \DateTimeImmutable((string)$sectionCtx['enroll_close_at'])) {
                return Result::failure("Cổng đăng ký đề tài của lớp học phần đã đóng.");
            }
            if ($this->workflowRepository->hasActiveRegistrationInSection($studentId, $sectionId)) {
                return Result::failure("Bạn đã có một đề tài đang chờ duyệt hoặc đã được duyệt trong lớp học phần này.");
            }

            if (method_exists($this->workflowRepository, 'findActiveGroupMembershipInSection')) {
                $membership = $this->workflowRepository->findActiveGroupMembershipInSection($studentId, $sectionId);
                if ($membership !== null) {
                    if (($membership['role'] ?? '') !== 'leader') {
                        return Result::failure("Chỉ nhóm trưởng mới được đề xuất đề tài cho nhóm; thành viên không được tự tách đăng ký đơn lẻ.");
                    }
                    if (($membership['group_status'] ?? '') !== 'forming') {
                        return Result::failure("Nhóm đã chốt đề tài hoặc không còn ở trạng thái mở để đề xuất.");
                    }
                    $activeGroupId = (int)$membership['group_id'];
                    if ($groupId !== null && $groupId !== $activeGroupId) {
                        return Result::failure("Nhóm được chọn không khớp với nhóm hiện tại của bạn.");
                    }
                    $groupId = $activeGroupId;
                    $minTeam = max(1, (int)($sectionCtx['min_team_size'] ?? 1));
                    $maxTeam = min(4, max($minTeam, (int)($sectionCtx['max_team_size'] ?? 4)));
                    $memberCount = (int)($membership['member_count'] ?? 1);
                    if ($memberCount < $minTeam || $memberCount > $maxTeam) {
                        return Result::failure("Sĩ số nhóm ({$memberCount}) chưa thỏa mãn quy định {$minTeam}-{$maxTeam} sinh viên của lớp học phần.");
                    }
                } else {
                    if ($groupId !== null) {
                        return Result::failure("Bạn không thuộc nhóm đồ án được chỉ định.");
                    }
                    $minTeam = max(1, (int)($sectionCtx['min_team_size'] ?? 1));
                    if ($minTeam > 1) {
                        return Result::failure("Lớp học phần yêu cầu tối thiểu {$minTeam} sinh viên/nhóm. Vui lòng tạo hoặc tham gia nhóm trước khi đề xuất.");
                    }
                }
            }

            $finalType = TopicType::COURSE_PROJECT;
            $isEligible = true;
            $courseId = (int)$sectionCtx['course_id'];
            $explicitRoundId = (int)$sectionCtx['round_id'];
            if ($lecturerId <= 0) {
                $lecturerId = (int)$sectionCtx['lecturer_id'];
            }
        } else {
            if (!in_array($requestedType, [TopicType::THESIS, TopicType::INTERNSHIP], true)) {
                return Result::failure("Loại đề tài đề xuất không hợp lệ.");
            }
            if ($explicitRoundId === null
                && method_exists($this->workflowRepository, 'hasOpenRegistrationRound')
                && !$this->workflowRepository->hasOpenRegistrationRound()) {
                return Result::failure("Hiện tại không có đợt đăng ký nào đang mở; không thể đề xuất đề tài.");
            }

            // Kiểm tra xem sinh viên đã có đề tài tốt nghiệp / hồ sơ thực tập active chưa
            if ($this->workflowRepository->hasActiveGraduationRegistration($studentId)) {
                return Result::failure("Bạn đã có một đề tài hoặc hồ sơ thực tập đang hoạt động. Mỗi sinh viên chỉ được tham gia 1 đề tài.");
            }

            // Ranh giới học vụ (Academic Boundary): Từ chối đề xuất không đủ điều kiện thay vì tự động hạ cấp
            $isEligible = $this->academicEligibility->isStudentEligibleForThesis($studentId);
            if ($requestedType === TopicType::THESIS) {
                if (!$isEligible) {
                    return Result::failure("Bạn chưa đủ điều kiện học vụ (GPA/tín chỉ/rèn luyện) để tự đề xuất đề tài Khóa luận tốt nghiệp.");
                }
                $finalType = TopicType::THESIS;
            } else {
                if (method_exists($this->workflowRepository, 'isStudentEligibleForInternship')
                    && !$this->workflowRepository->isStudentEligibleForInternship($studentId)) {
                    return Result::failure("Bạn chưa đủ điều kiện học vụ tối thiểu (GPA/điểm rèn luyện) để đề xuất đề tài Thực tập tốt nghiệp.");
                }
                $finalType = TopicType::INTERNSHIP;
            }
        }

        try {
            $topic = new Topic(
                null,
                $title,
                $description,
                $lecturerId,
                1, // Đề tài tự đề xuất dành riêng cho đăng ký / nhóm hiện tại
                $studentId,
                new TopicSource(TopicSource::STUDENT),
                new TopicStatus(TopicStatus::CLOSED), // Đóng khỏi kho công khai
                new TopicApprovalStatus(TopicApprovalStatus::PENDING), // Chờ duyệt
                new TopicType($finalType),
                null,
                $data['description_vector'] ?? null,
                null,
                null,
                false,
                $courseId,
                $sectionId
            );

            $topicId = $this->workflowRepository->proposeTopic(
                $topic,
                $studentId,
                $lecturerId,
                $explicitRoundId,
                $sectionId,
                $groupId,
                $parentRegId
            );

            return Result::success([
                'topic_id'    => $topicId,
                'type'        => $finalType,
                'is_eligible' => $isEligible,
                'topic'       => $this->topicRepository->findById($topicId) ?? $topic,
            ]);
        } catch (\Throwable $e) {
            return Result::failure("Lỗi hệ thống khi gửi đề xuất: " . $e->getMessage());
        }
    }
}
