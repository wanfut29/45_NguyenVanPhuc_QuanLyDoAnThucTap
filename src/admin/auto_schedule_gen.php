<?php
/**
 * src/admin/auto_schedule_gen.php
 * LEGACY ADAPTER - Remediated to use DefenseBridge
 */
require_once '../includes/auth.php';
require_once '../config/db.php';
checkRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if (file_exists(__DIR__ . '/../includes/error_page.php')) {
        require_once __DIR__ . '/../includes/error_page.php';
        render_error_page(405, 'Phương thức không hợp lệ', 'Yêu cầu xếp lịch tự động phải sử dụng phương thức POST.', 'defense.php');
    }
    http_response_code(405);
    exit("Lỗi: Yêu cầu phải sử dụng phương thức POST.");
}

if (!\SmartThesis\Shared\Infrastructure\Security\CsrfManager::validateToken($_POST['csrf_token'] ?? '')) {
    if (file_exists(__DIR__ . '/../includes/error_page.php')) {
        require_once __DIR__ . '/../includes/error_page.php';
        render_error_page(403, 'Lỗi bảo mật (CSRF)', 'CSRF token không hợp lệ hoặc đã hết hạn.', 'defense.php');
    }
    http_response_code(403);
    exit("Lỗi: CSRF token không hợp lệ.");
}

$lid = currentUser();
$roles = [currentRole()];

$result = \SmartThesis\Modules\Defense\Presentation\DefenseBridge::batchAutoSchedule($lid, $roles, []);

if ($result->isSuccess()) {
    $count = $result->getData()['scheduled_count'] ?? 0;
    echo "Đã tạo thành công lịch cho $count sinh viên. Đang chờ Trưởng khoa phê duyệt.";
} else {
    echo "Lỗi: " . $result->getMessage();
}
?>
