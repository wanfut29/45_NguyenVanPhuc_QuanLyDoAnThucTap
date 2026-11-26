<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Topics\Domain;

/**
 * TopicRepositoryInterface — Cổng lưu trữ và truy vấn đề tài tốt nghiệp.
 */
interface TopicRepositoryInterface
{
    /**
     * Tìm đề tài theo ID.
     */
    public function findById(int $id): ?Topic;

    /**
     * Tìm các đề tài đang mở công khai ('open' & 'approved') có phân trang và bộ lọc.
     *
     * @return Topic[]
     */
    public function findOpenTopics(int $limit = 10, int $offset = 0, ?string $type = null, ?string $search = null): array;

    /**
     * Đếm tổng số lượng đề tài đang mở công khai theo bộ lọc.
     */
    public function countOpenTopics(?string $type = null, ?string $search = null): int;

    /**
     * Lấy danh sách đề tài do một giảng viên quản lý.
     *
     * @return Topic[]
     */
    public function findByLecturerId(int $lecturerId, bool $includeDeleted = false): array;

    /**
     * Lấy danh sách toàn bộ đề tài có phân trang và bộ lọc phục vụ quản trị (Admin/Dean).
     *
     * @return Topic[]
     */
    public function findAll(int $limit = 50, int $offset = 0, array $filters = []): array;

    /**
     * Đếm tổng số đề tài phục vụ phân trang trang quản trị.
     */
    public function countAll(array $filters = []): int;

    /**
     * Lưu (tạo mới hoặc cập nhật) đề tài vào CSDL.
     * Trả về ID của đề tài.
     */
    public function save(Topic $topic): int;

    /**
     * Xóa mềm đề tài (cập nhật deleted_at = NOW()).
     */
    public function softDelete(int $id, ?int $lecturerId = null): bool;

    /**
     * Kiểm tra chống trùng lặp tiêu đề đề tài (Exact match & Fuzzy keyword match).
     *
     * @return array ['is_duplicate' => bool, 'type' => string, 'matches' => array]
     */
    public function checkTitleDuplication(string $title, int $yearsLookback = 5): array;

    /**
     * Đếm số lượng sinh viên đang đăng ký hoặc đang thực hiện đề tài (status IN 'pending', 'approved').
     */
    public function countActiveStudentsOnTopic(int $topicId): int;

    /**
     * Lấy danh sách đề tài thuộc một lớp học phần Đồ án tín chỉ.
     *
     * @return Topic[]
     */
    public function findTopicsBySection(int $sectionId, bool $onlyOpenApproved = true): array;
}
