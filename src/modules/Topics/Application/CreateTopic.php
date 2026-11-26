<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Topics\Application;

use InvalidArgumentException;
use SmartThesis\Modules\Topics\Domain\Topic;
use SmartThesis\Modules\Topics\Domain\TopicApprovalStatus;
use SmartThesis\Modules\Topics\Domain\TopicRepositoryInterface;
use SmartThesis\Modules\Topics\Domain\TopicSource;
use SmartThesis\Modules\Topics\Domain\TopicStatus;
use SmartThesis\Modules\Topics\Domain\TopicType;
use SmartThesis\Shared\Domain\Result;

/**
 * CreateTopic — Use Case: Giảng viên hoặc Quản trị viên khởi tạo đề tài mới.
 */
class CreateTopic
{
    private TopicRepositoryInterface $topicRepository;

    public function __construct(TopicRepositoryInterface $topicRepository)
    {
        $this->topicRepository = $topicRepository;
    }

    public function execute(array $data, int $lecturerId): Result
    {
        $title = trim((string)($data['title'] ?? ''));
        $description = trim((string)($data['description'] ?? ''));
        $maxSlots = max(1, (int)($data['max_slots'] ?? 1));
        $type = (string)($data['type'] ?? 'thesis');
        $checkDuplicate = (bool)($data['check_duplicate'] ?? true);

        if ($title === '') {
            return Result::failure("Tiêu đề đề tài không được để trống.");
        }
        if ($description === '') {
            return Result::failure("Mô tả đề tài không được để trống.");
        }
        if ($lecturerId <= 0) {
            return Result::failure("ID giảng viên hướng dẫn không hợp lệ.");
        }

        // Kiểm tra chống trùng lặp nếu bật
        if ($checkDuplicate) {
            $dupResult = $this->topicRepository->checkTitleDuplication($title);
            if ($dupResult['is_duplicate'] && $dupResult['type'] === 'exact') {
                return Result::failure("Đề tài với tiêu đề tương tự đã tồn tại trong 5 năm gần đây.");
            }
        }

        try {
            $courseId = !empty($data['course_id']) ? (int)$data['course_id'] : null;
            $sectionId = !empty($data['section_id']) ? (int)$data['section_id'] : null;
            $topic = new Topic(
                null,
                $title,
                $description,
                $lecturerId,
                $maxSlots,
                $data['creator_id'] ?? $lecturerId,
                new TopicSource(TopicSource::LECTURER),
                new TopicStatus(TopicStatus::OPEN),
                new TopicApprovalStatus(TopicApprovalStatus::APPROVED),
                new TopicType($type),
                null,
                $data['description_vector'] ?? null,
                null,
                null,
                false,
                $courseId,
                $sectionId
            );

            $id = $this->topicRepository->save($topic);
            return Result::success([
                'id'    => $id,
                'topic' => $this->topicRepository->findById($id) ?? $topic,
            ]);
        } catch (InvalidArgumentException $e) {
            return Result::failure($e->getMessage());
        } catch (\Throwable $e) {
            return Result::failure("Lỗi tạo đề tài: " . $e->getMessage());
        }
    }
}
