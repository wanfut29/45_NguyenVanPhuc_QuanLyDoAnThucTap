<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Submission\Domain;

/**
 * WeeklyReportRepositoryInterface — Hợp đồng lưu trữ và truy xuất thực thể Báo cáo tiến độ tuần.
 *
 * Tương tác trực tiếp trên bảng `weekly_reports`.
 */
interface WeeklyReportRepositoryInterface
{
    /**
     * Lưu báo cáo tiến độ tuần (Tạo mới nếu chưa có ID, cập nhật nếu đã có ID).
     *
     * @return int ID của bản ghi
     */
    public function save(WeeklyReport $report): int;

    /**
     * Tra cứu báo cáo tuần theo ID.
     */
    public function findById(int $id): ?WeeklyReport;

    /**
     * Tra cứu báo cáo của một tuần cụ thể trong đăng ký.
     */
    public function findByRegistrationAndWeek(int $registrationId, int $weekNumber): ?WeeklyReport;

    /**
     * Tra cứu tất cả các tuần báo cáo của một đăng ký (sắp xếp tăng dần theo tuần).
     *
     * @return WeeklyReport[]
     */
    public function findByRegistrationId(int $registrationId): array;

    /**
     * Cập nhật đánh giá của giảng viên cho báo cáo tuần.
     */
    public function reviewReport(int $reportId, string $status, ?string $comment = null): void;
}
