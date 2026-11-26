<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Academic\Application;

use SmartThesis\Modules\Academic\Domain\CourseRepositoryInterface;
use SmartThesis\Shared\Domain\Result;
use Throwable;

/**
 * EnrollStudentsInSection — Use Case ghi danh sinh viên vào lớp học phần Đồ án tín chỉ.
 */
final class EnrollStudentsInSection
{
    public function __construct(
        private readonly CourseRepositoryInterface $courses
    ) {
    }

    /**
     * @param int[] $studentIds
     */
    public function execute(int $sectionId, array $studentIds, int $actorId, bool $enforcePrerequisite = true): Result
    {
        if ($sectionId <= 0) {
            return Result::failure('Mã lớp học phần không hợp lệ.');
        }
        $section = $this->courses->findSectionById($sectionId);
        if ($section === null || $section->getDeletedAt() !== null) {
            return Result::failure('Không tìm thấy lớp học phần.');
        }

        $course = $this->courses->findCourseById($section->getCourseId());
        if ($course === null) {
            return Result::failure('Không tìm thấy học phần tương ứng.');
        }

        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $studentIds), static fn (int $id): bool => $id > 0)));
        if ($cleanIds === []) {
            return Result::failure('Danh sách sinh viên ghi danh đang trống.');
        }

        $eligibleIds = [];
        $skipped = [];
        $prereqId = $course->getPrerequisiteCourseId();
        foreach ($cleanIds as $studentId) {
            if ($enforcePrerequisite && $prereqId !== null && !$this->courses->hasCompletedCourse($studentId, $prereqId)) {
                $skipped[$studentId] = 'CHUA_HOAN_THANH_TIEN_QUYET';
                continue;
            }
            $eligibleIds[] = $studentId;
        }

        if ($eligibleIds === []) {
            return Result::failure('Không có sinh viên nào đủ điều kiện tiên quyết để ghi danh.');
        }

        try {
            $res = $this->courses->enrollStudentsInSection($sectionId, $eligibleIds, $actorId > 0 ? $actorId : null);
            $mergedSkipped = $skipped + $res['skipped'];
            if ($res['enrolled'] === [] && $mergedSkipped !== []) {
                return Result::failure('Ghi danh thất bại hoặc tất cả sinh viên đã có trong danh sách/hết chỗ.');
            }
            return Result::success([
                'section_id' => $sectionId,
                'enrolled' => $res['enrolled'],
                'skipped' => $mergedSkipped,
            ]);
        } catch (Throwable $e) {
            return Result::failure('Lỗi ghi danh sinh viên vào lớp học phần: ' . $e->getMessage());
        }
    }
}
