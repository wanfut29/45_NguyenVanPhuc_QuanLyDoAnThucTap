<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use SmartThesis\Modules\Registration\Presentation\RegistrationBridge;

/**
 * AutoAssignmentService — Thin Legacy Adapter cho phân hệ Điều phối Đăng ký (Registration Module).
 * 
 * SECURITY & ARCHITECTURE REMEDIATION (M7.1B1 - P1-01):
 * - Loại bỏ hoàn toàn các câu lệnh SQL đột biến trực tiếp (INSERT/UPDATE vào bảng registrations).
 * - Chuyển giao toàn bộ việc điều phối đề tài và duyệt nguyện vọng cho Application Use Case
 *   thông qua RegistrationBridge::runAutoAllocation() -> AllocateRegistrations.
 * - Bảo toàn các bất biến miền (INV-REG-01..07) bao gồm kiểm tra đợt học vụ, hạn ngạch giảng viên,
 *   sức chứa đề tài và triệt tiêu nguyện vọng trùng lặp trong cùng transaction.
 * - Giữ nguyên hợp đồng trả về mảng kết hợp để tương thích với cron/check_deadline.php.
 */
class AutoAssignmentService
{
    /**
     * Tự động phân bổ đề tài thông qua Registration Module chuẩn tắc.
     * 
     * @return array{assigned_count: int, error_count: int, message: string}
     */
    public function autoAssignTopics(): array
    {
        $result = RegistrationBridge::runAutoAllocation();

        if (!$result->isSuccess()) {
            return [
                'assigned_count' => 0,
                'error_count' => 0,
                'message' => $result->getError() ?? 'Điều phối tự động qua Registration Module thất bại.',
            ];
        }

        $data = $result->getData() ?? [];
        $matched = (int)($data['matched'] ?? 0);
        $totalPending = (int)($data['total_pending_students'] ?? 0);
        $unmatched = max(0, $totalPending - $matched);

        return [
            'assigned_count' => $matched,
            'error_count' => $unmatched,
            'message' => (string)($data['message'] ?? "Hoàn tất điều phối tự động: {$matched} hồ sơ trúng tuyển."),
        ];
    }
}
