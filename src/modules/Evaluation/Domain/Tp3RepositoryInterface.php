<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Domain;

/**
 * Tp3RepositoryInterface — Ranh giới lưu trữ và tra cứu minh chứng khoa học / tiến độ (TP3).
 *
 * Phân tách rõ ràng với GradeRepositoryInterface để bảo toàn tính gắn kết (Repository Cohesion)
 * và phân định ranh giới giữa bản ghi điểm số với minh chứng học vụ.
 */
interface Tp3RepositoryInterface
{
    /**
     * Cập nhật thông tin nộp minh chứng TP3 trên bảng tương ứng (registrations hoặc enterprise_internships).
     */
    public function updateTp3Status(int $id, string $status, ?string $proofUrl, string $type = 'traditional'): bool;

    /**
     * Tra cứu thông tin metadata của bản ghi nộp minh chứng TP3.
     */
    public function getTp3Metadata(int $id, string $type = 'traditional'): ?array;
}
