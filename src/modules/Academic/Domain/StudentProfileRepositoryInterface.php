<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Academic\Domain;

/**
 * StudentProfileRepositoryInterface — Cổng lưu trữ và truy vấn hồ sơ học vụ sinh viên.
 */
interface StudentProfileRepositoryInterface
{
    /**
     * Tìm hồ sơ học vụ theo user_id.
     */
    public function findByUserId(int $userId): ?StudentProfile;

    /**
     * Lưu (cập nhật) hồ sơ học vụ sinh viên.
     */
    public function save(StudentProfile $profile): bool;

    /**
     * Cập nhật trực tiếp cờ đủ điều kiện làm đồ án (thesis_eligible).
     */
    public function updateThesisEligibility(int $userId, bool $eligible): bool;

    /**
     * Đếm tổng số sinh viên đủ điều kiện làm đồ án (thesis_eligible = 1).
     */
    public function countEligibleStudents(): int;

    /**
     * Đếm tổng số sinh viên trong hệ thống (role = 'student').
     */
    public function countTotalStudents(): int;

    /**
     * Lấy danh sách ID của các sinh viên đủ điều kiện làm đồ án.
     *
     * @return int[]
     */
    public function findEligibleStudentIds(): array;

    /**
     * Kiểm tra sinh viên đã có quyết định đặc cách học vụ được phê duyệt hay chưa.
     */
    public function hasApprovedException(int $userId): bool;
}
