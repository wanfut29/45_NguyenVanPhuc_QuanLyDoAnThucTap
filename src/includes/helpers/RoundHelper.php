<?php
/**
 * src/includes/helpers/RoundHelper.php — Legacy Adapter Bridge for Academic Round (Milestone 3)
 *
 * Ủy quyền truy vấn đợt đăng ký hiện hành cho SmartThesis\Modules\Academic\Presentation\AcademicBridge.
 * Bảo toàn 100% chữ ký hàm getCurrentRound() cho các trang và service legacy.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

use SmartThesis\Modules\Academic\Presentation\AcademicBridge;

function getCurrentRound(): ?array
{
    return AcademicBridge::getCurrentRoundArray();
}
