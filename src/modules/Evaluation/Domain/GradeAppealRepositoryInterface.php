<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Domain;

/**
 * GradeAppealRepositoryInterface — Port thao tác với bảng `grade_appeals`.
 */
interface GradeAppealRepositoryInterface
{
    /**
     * Tra cứu đơn khiếu nại theo ID.
     */
    public function findById(int $id): ?GradeAppeal;

    /**
     * Tra cứu đơn khiếu nại theo ID có khóa hàng (SELECT ... FOR UPDATE).
     */
    public function findByIdForUpdate(int $id): ?GradeAppeal;

    /**
     * Tra cứu đơn khiếu nại mới nhất của một sinh viên đối với một đề tài.
     */
    public function findLatestByRegistrationId(int $registrationId, int $studentId): ?GradeAppeal;

    /**
     * Tra cứu đơn khiếu nại đang ở trạng thái 'pending' của đề tài (chống nộp trùng).
     */
    public function findPendingByRegistrationId(int $registrationId): ?GradeAppeal;

    /**
     * Lưu đơn khiếu nại mới hoặc cập nhật đơn hiện hữu.
     */
    public function save(GradeAppeal $appeal): int;

    /**
     * Lấy danh sách các đơn khiếu nại đang chờ xử lý (cho Dean Dashboard).
     */
    public function listPendingAppeals(): array;
}
