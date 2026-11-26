<?php

declare(strict_types=1);

/**
 * src/bootstrap.php — Application & HTTP Observability Bootstrap.
 *
 * Thiết lập vòng đời quan sát độc lập với cấu hình cơ sở dữ liệu:
 * 1. Nạp Autoloader & Environment Configuration.
 * 2. Khởi tạo Request / Correlation ID.
 * 3. Đăng ký Bộ điều phối lỗi tập trung (ErrorHandler).
 *
 * TUYỆT ĐỐI KHÔNG khởi tạo kết nối CSDL tại đây để đảm bảo Liveness probe
 * và các tác vụ nhẹ hoạt động bình thường ngay cả khi MySQL ngắt kết nối.
 */

if (defined('SMART_THESIS_BOOTSTRAPPED')) {
    return;
}
define('SMART_THESIS_BOOTSTRAPPED', true);

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/config/env.php';

use SmartThesis\Shared\Infrastructure\Observability\RequestId;
use SmartThesis\Shared\Infrastructure\Observability\ErrorHandler;

// 1. Khởi tạo Request / Correlation ID (chỉ phát HTTP header khi ở môi trường web)
RequestId::init();

// 2. Đăng ký xử lý lỗi và ngoại lệ toàn cục an toàn
ErrorHandler::register();
