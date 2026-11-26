<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}
// cron/auto_assign.php
// Script này được thiết lập chạy định kỳ (Ví dụ: 1 tiếng/lần)
// Lệnh command: php c:\xampp\htdocs\ThesisWeb\cron\auto_assign.php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../services/AllocationService.php';
require_once __DIR__ . '/../services/AutoAssignmentService.php';

echo "[ " . date('Y-m-d H:i:s') . " ] Bắt đầu quy trình xử lý Sau Hạn Đăng ký...\n";

// 1. Lấy cấu hình Deadline và Flag thực thi từ Database
$settings = fetchAll("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('registration_deadline', 'auto_assignment_executed')");
$config = [];
foreach ($settings as $s) {
    $config[$s['setting_key']] = $s['setting_value'];
}

$deadlineStr = $config['registration_deadline'] ?? '';
$deadline = $deadlineStr ? strtotime($deadlineStr) : 0;
$isExecuted = isset($config['auto_assignment_executed']) ? (bool)$config['auto_assignment_executed'] : false;

// 2. Kiểm tra điều kiện thực thi
if ($deadline === 0) {
    echo "❌ Lỗi: Chưa cấu hình 'registration_deadline' trong bảng system_settings.\n";
    exit;
}

if ($isExecuted) {
    echo "ℹ️ Flag 'auto_assignment_executed' đã được bật. Bỏ qua để tránh chạy lại trùng lặp.\n";
    exit;
}

if (time() < $deadline) {
    echo "⏳ Chưa đến hạn. Deadline: " . date('Y-m-d H:i:s', $deadline) . ". Hiện tại: " . date('Y-m-d H:i:s') . "\n";
    exit;
}

// 3. Thực hiện quy trình 2 giai đoạn
echo "🚀 ĐÃ VƯỢT QUÁ DEADLINE! Bắt đầu quy trình Điều phối Tự động...\n";

try {
    // Giai đoạn 1: Gale-Shapley (Khớp nguyện vọng của SV đã đăng ký)
    echo "--- Giai đoạn 1: Khớp cặp Ổn định (Gale-Shapley) ---\n";
    $allocService = new AllocationService();
    $gsResult = $allocService->runMatchMaker();
    echo "✅ " . $gsResult['message'] . "\n";

    // Giai đoạn 2: Auto-Assignment (Gán AI cho SV chưa có nguyện vọng)
    echo "\n--- Giai đoạn 2: Phân bổ AI cho SV trễ hạn ---\n";
    $autoService = new AutoAssignmentService();
    $aiResult = $autoService->autoAssignTopics();
    echo "✅ " . $aiResult['message'] . "\n";

    // 4. Khóa flag thực thi
    execute("UPDATE system_settings SET setting_value = '1' WHERE setting_key = 'auto_assignment_executed'");
    echo "\n🔒 Đã khóa flag 'auto_assignment_executed'. Hệ thống đã ổn định hồ sơ.\n";

} catch (Exception $e) {
    echo "❌ Lỗi thực thi quy trình: " . $e->getMessage() . "\n";
    error_log("Cron Post-Deadline Error: " . $e->getMessage());
}

echo "[ " . date('Y-m-d H:i:s') . " ] Kết thúc chu kỳ.\n";
