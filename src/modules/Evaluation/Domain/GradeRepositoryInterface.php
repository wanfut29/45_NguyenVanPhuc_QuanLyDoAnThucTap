<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Domain;

/**
 * GradeRepositoryInterface — Port thao tác với dữ liệu bảng `grades` và các trường chấm điểm của `registrations`.
 */
interface GradeRepositoryInterface
{
    /**
     * Tra cứu bảng điểm theo Registration ID.
     */
    public function findByRegistrationId(int $registrationId): ?GradeRecord;

    /**
     * Tra cứu bảng điểm kèm Row Lock (SELECT ... FOR UPDATE) để chống Race Condition khi nhiều thành viên hội đồng lưu điểm cùng lúc.
     */
    public function findByRegistrationIdForUpdate(int $registrationId): ?GradeRecord;

    /**
     * Lưu hoặc cập nhật bản ghi bảng điểm (grades) và đồng bộ trạng thái grading_status lên registrations.
     */
    public function save(GradeRecord $gradeRecord): int;

    /**
     * Cập nhật riêng trạng thái grading_status trên bảng `registrations`.
     */
    public function updateGradingStatus(int $registrationId, GradingStatus $status): bool;

    /**
     * Lấy thông tin ngữ cảnh phục vụ chấm điểm: loại đề tài, penalty_level, student_id, lecturer_id (GVHD).
     */
    public function getRegistrationEvaluationMetadata(int $registrationId): ?array;
}
