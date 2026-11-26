<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Academic\Domain;

/**
 * LecturerProfileRepositoryInterface — Cổng lưu trữ và truy vấn thông tin học hàm, học vị & chỉ tiêu của giảng viên.
 */
interface LecturerProfileRepositoryInterface
{
    /**
     * Tìm hồ sơ giảng viên theo user_id.
     */
    public function findByUserId(int $userId): ?LecturerProfile;

    /**
     * Lưu (cập nhật) thông tin hồ sơ và định mức của giảng viên.
     */
    public function save(LecturerProfile $profile): bool;

    /**
     * Cập nhật hạn mức sinh viên tối đa của giảng viên (max_students_quota).
     */
    public function updateQuota(int $userId, int $newQuota): bool;

    /**
     * Đếm số lượng sinh viên đang được giảng viên hướng dẫn (status IN 'pending', 'approved').
     */
    public function countCurrentSupervisedStudents(int $lecturerId): int;

    /**
     * Lấy danh sách giảng viên kèm theo thống kê hạn mức phục vụ hiển thị quản lý chỉ tiêu (ví dụ trang của Trưởng khoa).
     *
     * @return array Danh sách mảng chứa thông tin giảng viên, hạn mức, số lượng hiện tại
     */
    public function findAllWithSupervisionStats(int $limit = 10, int $offset = 0): array;

    /**
     * Đếm tổng số giảng viên đang hoạt động trong hệ thống.
     */
    public function countTotalLecturers(): int;
}
