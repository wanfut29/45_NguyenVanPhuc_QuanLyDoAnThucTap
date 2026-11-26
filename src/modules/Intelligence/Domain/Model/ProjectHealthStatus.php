<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Domain\Model;

/**
 * ProjectHealthStatus — Domain enum for academic project health status.
 * 
 * Strict Invariants:
 * - AT_RISK signifies a project-progress risk signal, NOT student academic failure.
 * - AT_RISK is NEVER a psychological diagnosis or mental-health indicator.
 * - AT_RISK is NOT a graduation or dropout prediction.
 * - INSUFFICIENT_DATA indicates absence of observable activity or baseline schedule,
 *   and must NEVER be converted into a negative student assessment.
 */
final class ProjectHealthStatus
{
    public const ON_TRACK          = 'ON_TRACK';
    public const ATTENTION         = 'ATTENTION';
    public const AT_RISK           = 'AT_RISK';
    public const INSUFFICIENT_DATA  = 'INSUFFICIENT_DATA';

    public const ALL_STATUSES = [
        self::ON_TRACK,
        self::ATTENTION,
        self::AT_RISK,
        self::INSUFFICIENT_DATA,
    ];

    public static function isValid(string $status): bool
    {
        return in_array($status, self::ALL_STATUSES, true);
    }

    public static function getDescription(string $status): string
    {
        return match ($status) {
            self::ON_TRACK => 'Tiến độ đồ án/thực tập diễn ra đúng kế hoạch và đạt các mốc quy định.',
            self::ATTENTION => 'Tiến độ đồ án/thực tập có một số điểm cần lưu ý hoặc bổ sung (chưa nộp đủ báo cáo, sắp đến hạn).',
            self::AT_RISK => 'Cảnh báo tiến độ: phát hiện chậm trễ đáng kể so với lộ trình yêu cầu (cần giảng viên/khoa hỗ trợ).',
            self::INSUFFICIENT_DATA => 'Chưa đủ dữ liệu lịch trình hoặc hoạt động để đánh giá tiến độ một cách khách quan.',
            default => 'Trạng thái tiến độ không xác định.',
        };
    }
}
