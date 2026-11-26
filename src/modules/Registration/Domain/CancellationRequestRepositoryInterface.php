<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Domain;

/**
 * CancellationRequestRepositoryInterface — Cổng giao tiếp kho lưu trữ cho yêu cầu hủy đề tài.
 */
interface CancellationRequestRepositoryInterface
{
    /**
     * Tìm yêu cầu hủy theo ID.
     */
    public function findById(int $id): ?CancellationRequest;

    /**
     * Tìm yêu cầu hủy đang ở trạng thái pending của một bản đăng ký.
     */
    public function findPendingByRegistrationId(int $registrationId): ?CancellationRequest;

    /**
     * Lấy toàn bộ các yêu cầu hủy đang chờ xử lý (phục vụ admin/approve_cancels.php).
     *
     * @return CancellationRequest[]
     */
    public function findAllPending(): array;

    /**
     * Lưu (tạo mới hoặc cập nhật) thực thể CancellationRequest.
     *
     * @return int ID của bản ghi
     */
    public function save(CancellationRequest $request): int;
}
