<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Topics\Presentation;

use SmartThesis\Modules\Topics\Application\ApproveTopic;
use SmartThesis\Modules\Topics\Application\ApproveTopicChange;
use SmartThesis\Modules\Topics\Application\ApproveTopicTransfer;
use SmartThesis\Modules\Topics\Application\CreateTopic;
use SmartThesis\Modules\Topics\Application\DeleteTopic;
use SmartThesis\Modules\Topics\Application\ProposeTopic;
use SmartThesis\Modules\Topics\Application\RejectTopic;
use SmartThesis\Modules\Topics\Application\RejectTopicChange;
use SmartThesis\Modules\Topics\Application\RequestTopicChange;
use SmartThesis\Modules\Topics\Application\RequestTopicTransfer;
use SmartThesis\Modules\Topics\Application\SearchTopics;
use SmartThesis\Modules\Topics\Application\ValidateTopicTitle;
use SmartThesis\Modules\Topics\Domain\Topic;
use SmartThesis\Modules\Topics\Infrastructure\AcademicEligibilityGateway;
use SmartThesis\Modules\Topics\Infrastructure\SqlTopicChangeRequestRepository;
use SmartThesis\Modules\Topics\Infrastructure\SqlTopicRepository;
use SmartThesis\Modules\Topics\Infrastructure\SqlTopicTransferRequestRepository;
use SmartThesis\Modules\Topics\Infrastructure\SqlTopicWorkflowRepository;
use SmartThesis\Shared\Domain\Result;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

/**
 * TopicBridge — Public Facade / Thin Adapter cho toàn bộ phân hệ Topics.
 *
 * Mọi phân hệ khác (Registration, Submission, Defense, Presentation) chỉ giao tiếp
 * với phân hệ Topics thông qua các phương thức tĩnh công khai của TopicBridge.
 */
class TopicBridge
{
    private static ?SqlTopicRepository $topicRepository = null;
    private static ?SqlTopicChangeRequestRepository $changeRepository = null;
    private static ?SqlTopicTransferRequestRepository $transferRepository = null;
    private static ?SqlTopicWorkflowRepository $workflowRepository = null;

    private static function getRepository(): SqlTopicRepository
    {
        if (self::$topicRepository === null) {
            self::$topicRepository = new SqlTopicRepository();
        }
        return self::$topicRepository;
    }

    private static function getChangeRepository(): SqlTopicChangeRequestRepository
    {
        return self::$changeRepository ??= new SqlTopicChangeRequestRepository();
    }

    private static function getTransferRepository(): SqlTopicTransferRequestRepository
    {
        return self::$transferRepository ??= new SqlTopicTransferRequestRepository();
    }

    private static function getWorkflowRepository(): SqlTopicWorkflowRepository
    {
        return self::$workflowRepository ??= new SqlTopicWorkflowRepository(
            DatabaseConnection::getInstance(),
            self::getRepository(),
            self::getChangeRepository(),
            self::getTransferRepository()
        );
    }

    /**
     * Lấy thực thể Đề tài theo ID.
     */
    public static function getTopicById(int $id): ?Topic
    {
        return self::getRepository()->findById($id);
    }

    /**
     * Lấy mảng dữ liệu đề tài theo ID (phục vụ legacy presentation).
     */
    public static function getTopicArray(int $id): ?array
    {
        $topic = self::getTopicById($id);
        return $topic ? $topic->toArray() : null;
    }

    /**
     * Tìm kiếm và phân trang kho đề tài mở.
     */
    public static function searchOpenTopics(int $page = 1, int $limit = 10, ?string $type = null, ?string $query = null): array
    {
        $useCase = new SearchTopics(self::getRepository());
        return $useCase->execute($page, $limit, $type, $query);
    }

    /**
     * Giảng viên / Quản trị viên tạo đề tài mới.
     */
    public static function createTopic(array $data, int $lecturerId): Result
    {
        $useCase = new CreateTopic(self::getRepository());
        return $useCase->execute($data, $lecturerId);
    }

    /**
     * Cập nhật thông tin đề tài (Admin/Giảng viên).
     */
    public static function updateTopic(int $id, array $data): Result
    {
        $topic = self::getTopicById($id);
        if (!$topic) {
            return Result::failure('Không tìm thấy đề tài với ID: ' . $id);
        }

        try {
            if (isset($data['title'])) {
                $topic->setTitle(trim((string)$data['title']));
            }
            if (isset($data['description'])) {
                $topic->setDescription(trim((string)$data['description']));
            }
            if (isset($data['max_slots'])) {
                $topic->setMaxSlots((int)$data['max_slots']);
            }
            if (isset($data['lecturer_id'])) {
                $topic->setLecturerId((int)$data['lecturer_id']);
            }
            if (isset($data['type'])) {
                $topic->setType(new \SmartThesis\Modules\Topics\Domain\TopicType((string)$data['type']));
            }
            if (array_key_exists('course_id', $data)) {
                $topic->setCourseId($data['course_id'] !== null ? (int)$data['course_id'] : null);
            }
            if (array_key_exists('section_id', $data)) {
                $topic->setSectionId($data['section_id'] !== null ? (int)$data['section_id'] : null);
            }

            self::getRepository()->save($topic);
            return Result::success(['id' => $topic->getId(), 'topic' => $topic]);
        } catch (\Throwable $e) {
            return Result::failure('Lỗi khi cập nhật đề tài: ' . $e->getMessage());
        }
    }

    /**
     * Sinh viên tự đề xuất đề tài cá nhân.
     */
    public static function proposeTopic(array $data, int $studentId): Result
    {
        $useCase = new ProposeTopic(
            self::getRepository(),
            self::getWorkflowRepository(),
            new AcademicEligibilityGateway()
        );
        return $useCase->execute($data, $studentId);
    }

    /**
     * Khoa phê duyệt đề tài sinh viên đề xuất.
     */
    public static function approveTopic(int $topicId, int $reviewerId, ?int $studentId = null, ?int $lecturerId = null): Result
    {
        $useCase = new ApproveTopic(self::getRepository(), self::getWorkflowRepository());
        return $useCase->execute($topicId, $reviewerId, $studentId, $lecturerId);
    }

    /**
     * Khoa từ chối đề tài sinh viên đề xuất.
     */
    public static function rejectTopic(int $topicId, string $reason, int $reviewerId): Result
    {
        $useCase = new RejectTopic(self::getRepository(), self::getWorkflowRepository());
        return $useCase->execute($topicId, $reason, $reviewerId);
    }

    /**
     * Kiểm tra chống trùng lặp tiêu đề đề tài.
     */
    public static function checkTitleDuplication(string $title, int $yearsLookback = 5): array
    {
        $useCase = new ValidateTopicTitle(self::getRepository());
        return $useCase->checkDuplication($title, $yearsLookback);
    }

    /**
     * Xác định màu bìa báo cáo theo loại đề tài.
     */
    public static function getRequiredBindingColor(string $topicType): string
    {
        $useCase = new ValidateTopicTitle(self::getRepository());
        return $useCase->getRequiredBindingColor($topicType);
    }

    /**
     * Sinh viên gửi đơn xin điều chỉnh tên đề tài.
     */
    public static function requestTopicChange(int $registrationId, string $newTitle, string $reason): Result
    {
        $useCase = new RequestTopicChange(self::getChangeRepository(), self::getWorkflowRepository());
        return $useCase->execute($registrationId, $newTitle, $reason);
    }

    /**
     * Giảng viên duyệt điều chỉnh tên và thực thi tách nhánh (Clone Branch).
     */
    public static function approveTopicChange(int $requestId, int $lecturerId): Result
    {
        $useCase = new ApproveTopicChange(
            self::getRepository(),
            self::getChangeRepository(),
            self::getWorkflowRepository()
        );
        return $useCase->execute($requestId, $lecturerId);
    }

    /**
     * Giảng viên từ chối điều chỉnh tên đề tài.
     */
    public static function rejectTopicChange(int $requestId, int $lecturerId): Result
    {
        $useCase = new RejectTopicChange(self::getChangeRepository(), self::getWorkflowRepository());
        return $useCase->execute($requestId, $lecturerId);
    }

    /**
     * Sinh viên xin chuyển nhóm / đổi GVHD (giới hạn 28 ngày).
     */
    public static function requestTopicTransfer(int $registrationId, int $newTopicId, string $reason): Result
    {
        $useCase = new RequestTopicTransfer(
            self::getRepository(),
            self::getTransferRepository(),
            self::getWorkflowRepository()
        );
        return $useCase->execute($registrationId, $newTopicId, $reason);
    }

    /**
     * Giảng viên duyệt đơn chuyển nhóm (2 bước: leave / join).
     */
    public static function approveTopicTransfer(int $requestId, int $lecturerId, string $phase, string $action): Result
    {
        $useCase = new ApproveTopicTransfer(self::getTransferRepository(), self::getWorkflowRepository());
        return $useCase->execute($requestId, $lecturerId, $phase, $action);
    }

    /**
     * Đếm số sinh viên đang active trên đề tài.
     */
    public static function countActiveStudents(int $topicId): int
    {
        return self::getRepository()->countActiveStudentsOnTopic($topicId);
    }

    /**
     * Giảng viên xóa mềm đề tài (thông qua Application Use Case DeleteTopic - Milestone 4.1).
     */
    public static function deleteTopic(int $topicId, int $lecturerId): Result
    {
        $useCase = new DeleteTopic(self::getRepository());
        return $useCase->execute($topicId, $lecturerId);
    }

    /**
     * Xóa mềm đề tài (tương thích ngược).
     */
    public static function softDeleteTopic(int $topicId, ?int $lecturerId = null): bool
    {
        return self::getRepository()->softDelete($topicId, $lecturerId);
    }

    /**
     * Lấy danh sách đề tài của giảng viên.
     */
    public static function getTopicsByLecturer(int $lecturerId, bool $includeDeleted = false): array
    {
        return self::getRepository()->findByLecturerId($lecturerId, $includeDeleted);
    }

    /** @return Topic[] */
    public static function listTopicsBySection(int $sectionId, bool $onlyOpenApproved = true): array
    {
        return self::getRepository()->findTopicsBySection($sectionId, $onlyOpenApproved);
    }

    /** @param array<string, mixed> $data */
    public static function proposeCourseTopic(int $studentId, int $sectionId, array $data): Result
    {
        $data['type'] = \SmartThesis\Modules\Topics\Domain\TopicType::COURSE_PROJECT;
        $data['section_id'] = $sectionId;
        return self::proposeTopic($data, $studentId);
    }
}
