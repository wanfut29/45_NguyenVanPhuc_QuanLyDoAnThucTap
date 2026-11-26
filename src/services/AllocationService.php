<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../vendor/autoload.php';

use SmartThesis\Modules\Registration\Presentation\RegistrationBridge;

/**
 * AllocationService — Legacy Adapter cho chức năng điều phối tự động (Gale-Shapley).
 *
 * TÁI CẤU TRÚC M5.4 (Strangler Fig Pattern):
 * - Toàn bộ logic phân bổ, tính Quota qua AcademicBridge và giao dịch cơ sở dữ liệu
 *   đã được chuyển giao cho Application Use Case AllocateRegistrations thông qua RegistrationBridge.
 * - Loại bỏ triệt để hardcode GS=9, PGS=6, ThS=3.
 * - Duy trì 100% định dạng trả về mảng kết hợp để các endpoint AJAX (admin/allocation.php)
 *   và cron job (cron/check_deadline.php) hoạt động ổn định không bị gián đoạn.
 */
class AllocationService
{
    /**
     * Thực hiện thuật toán Điều phối Tự động sử dụng Gale-Shapley (Stable Marriage).
     *
     * @return array{success: bool, matched: int, total_pending_students?: int, message: string}
     */
    public function runMatchMaker(): array
    {
        $result = RegistrationBridge::runAutoAllocation();

        if (!$result->isSuccess()) {
            return [
                'success' => false,
                'matched' => 0,
                'message' => $result->getError() ?? 'Điều phối tự động thất bại.',
            ];
        }

        $data = $result->getData() ?? [];

        return [
            'success'                => true,
            'matched'                => (int)($data['matched'] ?? 0),
            'total_pending_students' => (int)($data['total_pending_students'] ?? 0),
            'message'                => (string)($data['message'] ?? 'Thành công.'),
        ];
    }
}

