<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Defense\Domain;

/**
 * AdministrativeEligibilityRepositoryInterface — Quản lý 5 cột downstream thuộc quyền sở hữu của Defense trên bảng registrations:
 * - final_soft_copy_status
 * - final_hard_copy_count
 * - eligible_for_defense
 * - secretary_review_status
 * - resolution_file
 */
interface AdministrativeEligibilityRepositoryInterface
{
    public function findByRegistrationId(int $registrationId, bool $forUpdate = false): ?AdministrativeEligibility;

    public function save(AdministrativeEligibility $eligibility): void;

    /**
     * Cập nhật hàng loạt trạng thái bản mềm cho danh sách hồ sơ.
     *
     * @param int[] $registrationIds
     */
    public function updateSoftCopyStatusBatch(array $registrationIds, AdministrativeSoftCopyStatus $status): int;

    /**
     * Lấy ID giảng viên hướng dẫn của hồ sơ đăng ký (truy vấn read-only).
     */
    public function getSupervisorId(int $registrationId): ?int;

    /**
     * Lấy ID sinh viên của hồ sơ đăng ký (truy vấn read-only phục vụ thông báo).
     */
    public function getStudentId(int $registrationId): ?int;
}
