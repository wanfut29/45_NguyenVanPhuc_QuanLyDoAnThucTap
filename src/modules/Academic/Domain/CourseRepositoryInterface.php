<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Academic\Domain;

/**
 * CourseRepositoryInterface — Cổng lưu trữ & truy vấn Học phần và Lớp học phần Đồ án tín chỉ.
 */
interface CourseRepositoryInterface
{
    public function findCourseById(int $id): ?Course;

    public function findCourseByCode(string $courseCode): ?Course;

    /** @return Course[] */
    public function listCourses(bool $onlyActive = true): array;

    public function saveCourse(Course $course): int;

    public function findSectionById(int $id): ?CourseSection;

    /** @return array<string, mixed>|null */
    public function findSectionContext(int $sectionId): ?array;

    /** @return array<int, array<string, mixed>> */
    public function listSections(?int $roundId = null, ?int $lecturerId = null, ?string $status = null): array;

    public function saveSection(CourseSection $section): int;

    public function isStudentEnrolledInSection(int $studentId, int $sectionId): bool;

    public function hasCompletedCourse(int $studentId, int $courseId): bool;

    /**
     * @param int[] $studentIds
     * @return array{enrolled: int[], skipped: array<int, string>}
     */
    public function enrollStudentsInSection(int $sectionId, array $studentIds, ?int $actorId = null): array;

    /** @return array<int, array<string, mixed>> */
    public function listStudentEnrolledSections(int $studentId, ?int $roundId = null): array;

    /** @return array<int, array<string, mixed>> */
    public function listSectionEnrollments(int $sectionId): array;

    public function countEnrolledInSection(int $sectionId): int;

    /** @return array<string, mixed>|null */
    public function findSectionByRegistrationId(int $registrationId): ?array;
}
