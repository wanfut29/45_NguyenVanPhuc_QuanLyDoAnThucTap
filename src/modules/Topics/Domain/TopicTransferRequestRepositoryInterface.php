<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Topics\Domain;

/**
 * TopicTransferRequestRepositoryInterface — Cổng lưu trữ và truy vấn đơn chuyển nhóm / đổi GVHD.
 */
interface TopicTransferRequestRepositoryInterface
{
    /**
     * Tìm đơn xin chuyển theo ID.
     */
    public function findById(int $id): ?TopicTransferRequest;

    /**
     * Tìm đơn đang chờ duyệt ('pending') của một bản ghi đăng ký.
     */
    public function findPendingByRegistrationId(int $registrationId): ?TopicTransferRequest;

    /**
     * Lấy danh sách các đơn đang chờ Giảng viên cũ phê duyệt nhả nhóm (Bước 1).
     */
    public function findPendingForOldLecturer(int $lecturerId): array;

    /**
     * Lấy danh sách các đơn đang chờ Giảng viên mới phê duyệt tiếp nhận (Bước 2).
     */
    public function findPendingForNewLecturer(int $lecturerId): array;

    /**
     * Lưu (tạo mới hoặc cập nhật) đơn chuyển nhóm.
     * Trả về ID của bản ghi.
     */
    public function save(TopicTransferRequest $request): int;

    /**
     * Cập nhật các trạng thái của đơn chuyển nhóm.
     */
    public function updateStatuses(int $id, string $oldStatus, string $newStatus, string $finalStatus): bool;
}
