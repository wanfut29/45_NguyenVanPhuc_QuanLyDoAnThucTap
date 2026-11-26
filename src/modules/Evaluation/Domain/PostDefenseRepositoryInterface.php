<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Domain;

/**
 * PostDefenseRepositoryInterface — Port thao tác với các trường hậu bảo vệ của `registrations`.
 */
interface PostDefenseRepositoryInterface
{
    /**
     * Tra cứu thông tin chỉnh sửa hậu bảo vệ theo registration ID.
     */
    public function findByRegistrationId(int $registrationId): ?PostDefenseRevision;

    /**
     * Tra cứu thông tin chỉnh sửa hậu bảo vệ kèm khóa hàng.
     */
    public function findByRegistrationIdForUpdate(int $registrationId): ?PostDefenseRevision;

    /**
     * Lưu thông tin nộp bản chỉnh sửa hậu bảo vệ.
     */
    public function save(PostDefenseRevision $revision): bool;

    /**
     * Cập nhật trạng thái hậu bảo vệ (post_defense_status).
     */
    public function updateStatus(int $registrationId, PostDefenseStatus $status): bool;
}
