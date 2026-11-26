<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Academic\Application;

use DateTimeImmutable;
use InvalidArgumentException;
use SmartThesis\Modules\Academic\Domain\AcademicRoundRepositoryInterface;
use SmartThesis\Modules\Academic\Domain\Course;
use SmartThesis\Modules\Academic\Domain\CourseRepositoryInterface;
use SmartThesis\Modules\Academic\Domain\CourseSection;
use SmartThesis\Modules\Academic\Domain\LecturerProfileRepositoryInterface;
use SmartThesis\Shared\Domain\Result;
use Throwable;

/**
 * ManageCourseSections — Use Case quản lý danh mục Học phần & Lớp học phần Đồ án tín chỉ.
 */
final class ManageCourseSections
{
    public function __construct(
        private readonly CourseRepositoryInterface $courses,
        private readonly AcademicRoundRepositoryInterface $rounds,
        private readonly LecturerProfileRepositoryInterface $lecturers
    ) {
    }

    /** @param array<string, mixed> $data */
    public function createCourse(array $data, int $actorId): Result
    {
        try {
            $code = strtoupper(trim((string)($data['course_code'] ?? '')));
            if ($code !== '' && $this->courses->findCourseByCode($code) !== null) {
                return Result::failure("Mã học phần '{$code}' đã tồn tại.");
            }
            $prereqId = isset($data['prerequisite_course_id']) && (int)$data['prerequisite_course_id'] > 0
                ? (int)$data['prerequisite_course_id']
                : null;
            if ($prereqId !== null && $this->courses->findCourseById($prereqId) === null) {
                return Result::failure('Không tìm thấy học phần tiên quyết đã chọn.');
            }

            $course = new Course(
                null,
                $code,
                (string)($data['course_name'] ?? ''),
                isset($data['department']) ? (string)$data['department'] : null,
                (int)($data['credits'] ?? 3),
                max(1, (int)($data['sequence_order'] ?? 1)),
                $prereqId,
                (string)($data['default_grading_mode'] ?? Course::MODE_SUPERVISOR_ONLY),
                (int)($data['default_min_team_size'] ?? 1),
                (int)($data['default_max_team_size'] ?? 4),
                isset($data['description']) ? (string)$data['description'] : null,
                !isset($data['is_active']) || (bool)$data['is_active'],
                $actorId > 0 ? $actorId : null
            );

            $id = $this->courses->saveCourse($course);
            return Result::success(['id' => $id, 'course' => $this->courses->findCourseById($id)?->toArray() ?? $course->toArray()]);
        } catch (InvalidArgumentException $e) {
            return Result::failure($e->getMessage());
        } catch (Throwable $e) {
            return Result::failure('Không thể tạo học phần: ' . $e->getMessage());
        }
    }

    /** @param array<string, mixed> $data */
    public function updateCourse(int $courseId, array $data): Result
    {
        $existing = $this->courses->findCourseById($courseId);
        if ($existing === null) {
            return Result::failure('Không tìm thấy học phần.');
        }

        try {
            $prereqId = array_key_exists('prerequisite_course_id', $data)
                ? ((int)$data['prerequisite_course_id'] > 0 ? (int)$data['prerequisite_course_id'] : null)
                : $existing->getPrerequisiteCourseId();
            if ($prereqId === $courseId) {
                return Result::failure('Học phần không thể làm tiên quyết cho chính nó.');
            }
            if ($prereqId !== null && $this->courses->findCourseById($prereqId) === null) {
                return Result::failure('Không tìm thấy học phần tiên quyết.');
            }

            $updated = new Course(
                $courseId,
                (string)($data['course_code'] ?? $existing->getCourseCode()),
                (string)($data['course_name'] ?? $existing->getCourseName()),
                array_key_exists('department', $data) ? (string)$data['department'] : $existing->getDepartment(),
                (int)($data['credits'] ?? $existing->getCredits()),
                (int)($data['sequence_order'] ?? $existing->getSequenceOrder()),
                $prereqId,
                (string)($data['default_grading_mode'] ?? $existing->getDefaultGradingMode()),
                (int)($data['default_min_team_size'] ?? $existing->getDefaultMinTeamSize()),
                (int)($data['default_max_team_size'] ?? $existing->getDefaultMaxTeamSize()),
                array_key_exists('description', $data) ? (string)$data['description'] : $existing->getDescription(),
                array_key_exists('is_active', $data) ? (bool)$data['is_active'] : $existing->isActive(),
                $existing->getCreatedBy(),
                $existing->getCreatedAt(),
                $existing->getDeletedAt()
            );

            $this->courses->saveCourse($updated);
            return Result::success(['id' => $courseId, 'course' => $this->courses->findCourseById($courseId)?->toArray() ?? $updated->toArray()]);
        } catch (Throwable $e) {
            return Result::failure('Không thể cập nhật học phần: ' . $e->getMessage());
        }
    }

    /** @param array<string, mixed> $data */
    public function createSection(array $data, int $actorId): Result
    {
        try {
            $courseId = (int)($data['course_id'] ?? 0);
            $roundId = (int)($data['round_id'] ?? 0);
            $lecturerId = (int)($data['lecturer_id'] ?? 0);
            $examinerId = isset($data['examiner_id']) && (int)$data['examiner_id'] > 0 ? (int)$data['examiner_id'] : null;

            $course = $this->courses->findCourseById($courseId);
            if ($course === null) {
                return Result::failure('Không tìm thấy học phần.');
            }
            if ($this->rounds->findById($roundId) === null) {
                return Result::failure('Không tìm thấy đợt học vụ / học kỳ.');
            }
            if ($this->lecturers->findByUserId($lecturerId) === null) {
                return Result::failure('Không tìm thấy giảng viên phụ trách.');
            }
            if ($examinerId !== null && $this->lecturers->findByUserId($examinerId) === null) {
                return Result::failure('Không tìm thấy giảng viên vấn đáp.');
            }

            $gradingMode = (string)($data['grading_mode'] ?? $course->getDefaultGradingMode());
            $supWeight = isset($data['supervisor_weight'])
                ? (float)$data['supervisor_weight']
                : ($gradingMode === Course::MODE_DUAL_EXAMINER ? 0.60 : 1.00);
            $examWeight = isset($data['examiner_weight'])
                ? (float)$data['examiner_weight']
                : ($gradingMode === Course::MODE_DUAL_EXAMINER ? 0.40 : 0.00);

            $openAt = !empty($data['enroll_open_at']) ? new DateTimeImmutable((string)$data['enroll_open_at']) : null;
            $closeAt = !empty($data['enroll_close_at']) ? new DateTimeImmutable((string)$data['enroll_close_at']) : null;

            $courseCodeUpper = strtoupper($course->getCourseCode());
            $courseNameLower = mb_strtolower($course->getCourseName());
            $defaultRequireOutline = str_starts_with($courseCodeUpper, 'CNTT3105')
                || str_contains($courseNameLower, 'đề cương')
                || str_contains($courseNameLower, 'outline');
            $requireOutline = (array_key_exists('require_outline', $data) && $data['require_outline'] !== null && $data['require_outline'] !== '')
                ? (bool)$data['require_outline']
                : $defaultRequireOutline;

            $section = new CourseSection(
                null,
                $courseId,
                $roundId,
                (string)($data['section_code'] ?? ''),
                $lecturerId,
                $examinerId,
                $gradingMode,
                $supWeight,
                $examWeight,
                (int)($data['min_team_size'] ?? $course->getDefaultMinTeamSize()),
                (int)($data['max_team_size'] ?? $course->getDefaultMaxTeamSize()),
                (int)($data['max_students'] ?? 60),
                (int)($data['max_groups'] ?? 20),
                $requireOutline,
                !isset($data['allow_lineage_inheritance']) || (bool)$data['allow_lineage_inheritance'],
                $openAt,
                $closeAt,
                (string)($data['status'] ?? 'open'),
                $actorId > 0 ? $actorId : null
            );

            $id = $this->courses->saveSection($section);
            return Result::success(['id' => $id, 'section' => $this->courses->findSectionContext($id) ?? $section->toArray()]);
        } catch (Throwable $e) {
            return Result::failure('Không thể mở lớp học phần: ' . $e->getMessage());
        }
    }

    /** @param array<string, mixed> $data */
    public function updateSection(int $sectionId, array $data): Result
    {
        $existing = $this->courses->findSectionById($sectionId);
        if ($existing === null) {
            return Result::failure('Không tìm thấy lớp học phần.');
        }

        try {
            $lecturerId = (int)($data['lecturer_id'] ?? $existing->getLecturerId());
            $examinerId = array_key_exists('examiner_id', $data)
                ? ((int)$data['examiner_id'] > 0 ? (int)$data['examiner_id'] : null)
                : $existing->getExaminerId();
            if ($this->lecturers->findByUserId($lecturerId) === null) {
                return Result::failure('Không tìm thấy giảng viên phụ trách.');
            }
            if ($examinerId !== null && $this->lecturers->findByUserId($examinerId) === null) {
                return Result::failure('Không tìm thấy giảng viên vấn đáp.');
            }

            $gradingMode = (string)($data['grading_mode'] ?? $existing->getGradingMode());
            $supWeight = isset($data['supervisor_weight'])
                ? (float)$data['supervisor_weight']
                : ($gradingMode === Course::MODE_SUPERVISOR_ONLY ? 1.00 : $existing->getSupervisorWeight());
            $examWeight = isset($data['examiner_weight'])
                ? (float)$data['examiner_weight']
                : ($gradingMode === Course::MODE_SUPERVISOR_ONLY ? 0.00 : $existing->getExaminerWeight());

            $updated = new CourseSection(
                $sectionId,
                $existing->getCourseId(),
                $existing->getRoundId(),
                (string)($data['section_code'] ?? $existing->getSectionCode()),
                $lecturerId,
                $examinerId,
                $gradingMode,
                $supWeight,
                $examWeight,
                (int)($data['min_team_size'] ?? $existing->getMinTeamSize()),
                (int)($data['max_team_size'] ?? $existing->getMaxTeamSize()),
                (int)($data['max_students'] ?? $existing->getMaxStudents()),
                (int)($data['max_groups'] ?? $existing->getMaxGroups()),
                array_key_exists('require_outline', $data) ? (bool)$data['require_outline'] : $existing->requiresOutline(),
                array_key_exists('allow_lineage_inheritance', $data) ? (bool)$data['allow_lineage_inheritance'] : $existing->allowsLineageInheritance(),
                !empty($data['enroll_open_at']) ? new DateTimeImmutable((string)$data['enroll_open_at']) : $existing->getEnrollOpenAt(),
                !empty($data['enroll_close_at']) ? new DateTimeImmutable((string)$data['enroll_close_at']) : $existing->getEnrollCloseAt(),
                (string)($data['status'] ?? $existing->getStatus()),
                $existing->getCreatedBy(),
                $existing->getCreatedAt(),
                $existing->getDeletedAt()
            );

            $this->courses->saveSection($updated);
            return Result::success(['id' => $sectionId, 'section' => $this->courses->findSectionContext($sectionId) ?? $updated->toArray()]);
        } catch (Throwable $e) {
            return Result::failure('Không thể cập nhật lớp học phần: ' . $e->getMessage());
        }
    }
}
