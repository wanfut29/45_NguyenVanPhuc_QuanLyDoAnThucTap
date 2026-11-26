<?php

declare(strict_types=1);

namespace App\Services;

use DateTime;
use Exception;

/**
 * RequestChangeValidator
 * 
 * Quản lý thời hạn thay đổi thông tin đồ án theo Điều 6 Quyết định 339/QĐ-ĐHKTCN.
 */
class RequestChangeValidator
{
    private const MAX_DAYS_FOR_CHANGE = 21;

    /**
     * Kiểm tra xem việc xin thay đổi có hợp lệ về mặt thời gian hay không
     * 
     * @param string $approvedAtDate Ngày phê duyệt đề tài (Y-m-d H:i:s)
     * @throws Exception nếu quá hạn 21 ngày
     */
    public function validateChangeDeadline(string $approvedAtDate): void
    {
        $approvedDate = new DateTime($approvedAtDate);
        $now = new DateTime();
        
        $interval = $approvedDate->diff($now);
        $daysPassed = $interval->days;

        if ($daysPassed > self::MAX_DAYS_FOR_CHANGE) {
            throw new Exception(
                sprintf("Đã quá hạn %d ngày theo Điều 6. Sinh viên không được phép thay đổi thông tin sau 21 ngày kể từ ngày giao đề tài.", self::MAX_DAYS_FOR_CHANGE)
            );
        }
    }
}
