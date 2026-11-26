<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Defense\Domain;

/**
 * CspSchedulerInterface — Giao diện động cơ lập lịch hội đồng tự động theo giải thuật CSP (Constraint Satisfaction Problem).
 *
 * Đảm bảo các ràng buộc cứng:
 * 1. INV-DEF-02: Loại trừ GVHD của từng sinh viên.
 * 2. INV-DEF-03: Mỗi hội đồng có tối thiểu 3 thành viên không trùng lặp vai trò.
 * 3. INV-DEF-04: Không trùng phòng bảo vệ trong cùng khung giờ; Không phân bổ 1 giảng viên vào 2 hội đồng cùng thời điểm.
 */
interface CspSchedulerInterface
{
    /**
     * Thực hiện xếp lịch tự động cho danh sách hồ sơ sinh viên đủ điều kiện.
     *
     * @param int[] $registrationIds Danh sách ID hồ sơ
     * @param int[] $lecturerIds Danh sách ID giảng viên có thể tham gia
     * @param string[] $rooms Danh sách phòng bảo vệ
     * @param array $config Cấu hình ngày bảo vệ, khung giờ
     * @return array Danh sách kết quả xếp lịch đã thỏa mãn toàn bộ ràng buộc CSP
     */
    public function autoSchedule(
        array $registrationIds = [],
        array $lecturerIds = [],
        array $rooms = [],
        array $config = []
    ): array;
}
