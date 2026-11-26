<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Topics\Domain;

/**
 * TopicChangeRequestRepositoryInterface — Cổng lưu trữ và truy vấn đơn xin điều chỉnh tên đề tài.
 */
interface TopicChangeRequestRepositoryInterface
{
    /**
     * Tìm đơn xin điều chỉnh theo ID.
     */
    public function findById(int $id): ?TopicChangeRequest;

    /**
     * Tìm đơn đang chờ duyệt ('pending') của một bản ghi đăng ký.
     */
    public function findPendingByRegistrationId(int $registrationId): ?TopicChangeRequest;

    /**
     * Lấy danh sách các đơn điều chỉnh liên quan đến giảng viên hướng dẫn.
     */
    public function findByLecturerId(int $lecturerId, string $status = 'pending'): array;

    /**
     * Lưu (tạo mới hoặc cập nhật) đơn điều chỉnh.
     * Trả về ID của bản ghi.
     */
    public function save(TopicChangeRequest $request): int;

    /**
     * Cập nhật trạng thái của đơn ('approved', 'rejected').
     */
    public function updateStatus(int $id, string $status): bool;

    /**
     * Lấy toàn bộ lịch sử các đơn điều chỉnh của một đăng ký.
     */
    public function findHistoryByRegistrationId(int $registrationId): array;
}
