<?php
ob_start();
require_once '../includes/auth.php';
require_once '../config/db.php';
checkRoles(['admin', 'secretary']);

use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

// Lấy cài đặt hiện tại từ Database
$db_settings = fetchAll("SELECT setting_key, setting_value FROM system_settings");
$settings = [];
foreach ($db_settings as $s) {
    $settings[$s['setting_key']] = $s['setting_value'];
}

// Giá trị mặc định nếu DB trống
$defaults = [
    'thesis_min_gpa' => 2.5,
    'thesis_min_credits' => 120,
    'registration_deadline' => '2026-11-30',
    'deadline_proposal' => '2026-11-30',
    'deadline_final_code' => '2026-11-30',
    'deadline_thesis' => $settings['deadline_proposal'] ?? '2026-11-30',
    'deadline_internship' => $settings['deadline_proposal'] ?? '2026-11-30',
    'max_thesis_per_lecturer' => 5,
    'max_intern_per_lecturer' => 10,
    'plagiarism_threshold' => 20
];
$settings = array_merge($defaults, $settings);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        setFlash('error', 'Lỗi bảo mật: Token CSRF không hợp lệ hoặc đã hết hạn.');
        redirect('settings.php');
    }
    $allowedSettingKeys = array_keys($defaults);
    $updatedBy = (int)(currentUser() ?? 0) ?: null;
    $updatedChanges = [];
    foreach ($allowedSettingKeys as $key) {
        if (!array_key_exists($key, $_POST)) {
            continue;
        }
        $value = trim((string)$_POST[$key]);
        // Cập nhật hoặc chèn mới vào system_settings với updated_by
        execute("INSERT INTO system_settings (setting_key, setting_value, updated_by) VALUES (?, ?, ?) 
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by)", [$key, $value, $updatedBy]);
        $updatedChanges[$key] = $value;
    }

    if (class_exists('AuditService')) {
        \AuditService::log('UPDATE_SETTINGS', 'system_settings', 0, null, $updatedChanges);
    } elseif (is_file(__DIR__ . '/../services/AuditService.php')) {
        require_once __DIR__ . '/../services/AuditService.php';
        \AuditService::log('UPDATE_SETTINGS', 'system_settings', 0, null, $updatedChanges);
    }

    // ĐỒNG BỘ: Cập nhật end_date của Round hiện tại để khớp với registration_deadline
    if (isset($_POST['registration_deadline'])) {
        $deadline = $_POST['registration_deadline'];
        execute("UPDATE registration_rounds SET end_date = ? WHERE status = 'open' ORDER BY id DESC LIMIT 1", [$deadline . ' 23:59:59']);
    }

    // Reset flag auto_assignment_executed nếu deadline mới ở tương lai
    if (isset($_POST['registration_deadline']) && strtotime($_POST['registration_deadline']) > time()) {
        execute("UPDATE system_settings SET setting_value = '0' WHERE setting_key = 'auto_assignment_executed'");
    }

    setFlash('success', 'Đã cập nhật "Luật chơi" và Lịch trình hệ thống thành công.');
    redirect('settings.php');
}

$page_title = 'Cấu hình Hệ thống';
include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0 animate-entrance">
    <!-- Header -->
    <header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-medium text-primary mb-1.5">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">settings_heart</span>
                <span>Cấu hình quy chế &amp; lộ trình học vụ</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 tracking-tight font-headline m-0">Thiết lập quy chế học vụ</h1>
            <p class="text-slate-500 mt-1 font-normal text-xs sm:text-sm max-w-2xl mb-0">Cấu hình các ràng buộc học thuật và mốc thời gian quan trọng của học kỳ.</p>
        </div>
    </header>

    <form method="POST" class="grid grid-cols-1 xl:grid-cols-12 gap-5">
    <?= CsrfManager::getFieldHtml() ?>
        <input type="hidden" name="save_settings" value="1">
        
        <!-- Left: Academic Rules -->
        <div class="xl:col-span-8 space-y-5">
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 flex items-center gap-3 bg-slate-50">
                    <div class="w-9 h-9 rounded-lg bg-white border border-slate-200 shadow-sm flex items-center justify-center text-primary"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">gavel</span></div>
                    <h2 class="text-base font-semibold text-slate-900 font-headline m-0">Ràng buộc học thuật (Academic Constraints)</h2>
                </div>
                <div class="p-5 sm:p-6 space-y-5">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <label for="setting-thesis-min-gpa" class="text-xs font-medium text-slate-700 block">GPA tối thiểu làm Đồ án</label>
                            <input id="setting-thesis-min-gpa" type="number" step="0.1" name="thesis_min_gpa" value="<?= (float)($settings['thesis_min_gpa'] ?? 0) ?>" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3.5 py-2.5 text-sm font-mono font-semibold tabular-nums outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary focus:bg-white transition-colors">
                        </div>
                        <div class="space-y-1.5">
                            <label for="setting-thesis-min-credits" class="text-xs font-medium text-slate-700 block">Tín chỉ tích lũy tối thiểu</label>
                            <input id="setting-thesis-min-credits" type="number" name="thesis_min_credits" value="<?= (int)($settings['thesis_min_credits'] ?? 0) ?>" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3.5 py-2.5 text-sm font-mono font-semibold tabular-nums outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary focus:bg-white transition-colors">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 border-t border-slate-200 pt-5">
                        <div class="space-y-1.5">
                            <label for="setting-max-thesis-lecturer" class="text-xs font-medium text-slate-700 block">Tải trọng Đồ án / Giảng viên</label>
                            <input id="setting-max-thesis-lecturer" type="number" name="max_thesis_per_lecturer" value="<?= (int)($settings['max_thesis_per_lecturer'] ?? 0) ?>" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3.5 py-2.5 text-sm font-mono font-semibold tabular-nums outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary focus:bg-white transition-colors">
                        </div>
                        <div class="space-y-1.5">
                            <label for="setting-max-intern-lecturer" class="text-xs font-medium text-slate-700 block">Tải trọng Thực tập / Giảng viên</label>
                            <input id="setting-max-intern-lecturer" type="number" name="max_intern_per_lecturer" value="<?= (int)($settings['max_intern_per_lecturer'] ?? 0) ?>" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3.5 py-2.5 text-sm font-mono font-semibold tabular-nums outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary focus:bg-white transition-colors">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Integrity Radar Settings -->
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 flex items-center gap-3 bg-rose-50/50">
                    <div class="w-9 h-9 rounded-lg bg-white border border-rose-200 shadow-sm flex items-center justify-center text-rose-600"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">radar</span></div>
                    <h2 class="text-base font-semibold text-slate-900 font-headline m-0">Ngưỡng liêm chính học thuật (Integrity Thresholds)</h2>
                </div>
                <div class="p-5 sm:p-6">
                    <div class="flex flex-wrap items-center gap-4">
                        <div class="flex-1 min-w-[220px] space-y-1.5">
                            <label for="setting-plagiarism-threshold" class="text-xs font-medium text-slate-700 block">Ngưỡng cảnh báo đạo văn (%)</label>
                            <div class="relative group">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-rose-500 transition-colors text-[18px]" aria-hidden="true">warning</span>
                                <input id="setting-plagiarism-threshold" type="number" name="plagiarism_threshold" value="<?= (int)($settings['plagiarism_threshold'] ?? 20) ?>" class="w-full bg-slate-50 border border-slate-200 rounded-lg pl-9 pr-4 py-2.5 text-sm font-mono font-semibold tabular-nums outline-none focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500 focus:bg-white transition-colors">
                            </div>
                        </div>
                        <div class="bg-rose-50 p-4 rounded-xl border border-rose-200 max-w-xs">
                            <p class="text-xs font-semibold text-rose-700 mb-1">Hành động tự động</p>
                            <p class="text-xs font-normal text-rose-800 leading-relaxed mb-0">Hệ thống sẽ gắn cờ cảnh báo cho các bài nộp vượt quá ngưỡng này để Giáo vụ kiểm tra.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Timeline Milestones -->
        <div class="xl:col-span-4 space-y-5">
            <div class="st-kpi-card bg-slate-900 rounded-xl p-5 sm:p-6 text-white shadow-sm border border-slate-800" data-kpi-card>
                <h2 class="text-base font-semibold font-headline mb-4 text-white m-0">Lịch trình học kỳ</h2>
                
                <div class="space-y-3.5">
                    <div class="space-y-1">
                        <label for="setting-registration-deadline" class="text-xs font-medium text-slate-300 block">Đóng cổng đăng ký nguyện vọng</label>
                        <input id="setting-registration-deadline" type="date" name="registration_deadline" value="<?= htmlE($settings['registration_deadline']) ?>" class="w-full bg-white/10 border border-white/15 rounded-lg px-3.5 py-2 text-sm font-mono font-medium outline-none focus:ring-2 focus:ring-blue-500/20 transition-colors text-white">
                    </div>
                    <div class="space-y-1">
                        <label for="setting-deadline-proposal" class="text-xs font-medium text-slate-300 block">Hạn chót nộp Đề cương chi tiết</label>
                        <input id="setting-deadline-proposal" type="date" name="deadline_proposal" value="<?= htmlE($settings['deadline_proposal']) ?>" class="w-full bg-white/10 border border-white/15 rounded-lg px-3.5 py-2 text-sm font-mono font-medium outline-none focus:ring-2 focus:ring-blue-500/20 transition-colors text-white">
                    </div>
                    <div class="space-y-1">
                        <label for="setting-deadline-final-code" class="text-xs font-medium text-slate-300 block">Hạn chót nộp Source Code &amp; Báo cáo</label>
                        <input id="setting-deadline-final-code" type="date" name="deadline_final_code" value="<?= htmlE($settings['deadline_final_code']) ?>" class="w-full bg-white/10 border border-white/15 rounded-lg px-3.5 py-2 text-sm font-mono font-medium outline-none focus:ring-2 focus:ring-blue-500/20 transition-colors text-white">
                    </div>
                    <div class="space-y-1">
                        <label for="setting-deadline-thesis" class="text-xs font-medium text-slate-300 block">Hạn chót Học kỳ — Đồ án (deadline_thesis)</label>
                        <input id="setting-deadline-thesis" type="date" name="deadline_thesis" value="<?= htmlE($settings['deadline_thesis']) ?>" class="w-full bg-white/10 border border-white/15 rounded-lg px-3.5 py-2 text-sm font-mono font-medium outline-none focus:ring-2 focus:ring-blue-500/20 transition-colors text-white">
                    </div>
                    <div class="space-y-1">
                        <label for="setting-deadline-internship" class="text-xs font-medium text-slate-300 block">Hạn chót Học kỳ — Thực tập (deadline_internship)</label>
                        <input id="setting-deadline-internship" type="date" name="deadline_internship" value="<?= htmlE($settings['deadline_internship']) ?>" class="w-full bg-white/10 border border-white/15 rounded-lg px-3.5 py-2 text-sm font-mono font-medium outline-none focus:ring-2 focus:ring-blue-500/20 transition-colors text-white">
                    </div>
                </div>

                <div class="mt-5 pt-4 border-t border-white/10">
                    <button type="submit" class="w-full min-h-[44px] py-2.5 bg-primary text-white rounded-lg font-medium text-xs shadow-sm hover:bg-blue-700 transition-colors border-none cursor-pointer">
                        Lưu cấu hình lộ trình mới
                    </button>
                </div>
            </div>

            <div class="p-4 bg-amber-50 border border-amber-200 rounded-xl flex items-start gap-3">
                <span class="material-symbols-outlined text-amber-600 text-[18px] mt-0.5 shrink-0" aria-hidden="true">auto_awesome</span>
                <div class="space-y-1">
                    <p class="text-xs font-semibold text-amber-900 mb-0">Gợi ý tham khảo</p>
                    <p class="text-xs font-normal text-amber-800 leading-relaxed mb-0">Thời gian lý tưởng giữa Đề cương và Báo cáo cuối cùng là 45-60 ngày để sinh viên có đủ thời gian phát triển sản phẩm.</p>
                </div>
            </div>
        </div>
    </form>
</div>

<style>
    .animate-entrance { animation: entrance 0.18s cubic-bezier(0.22, 1, 0.36, 1) forwards; }
    @keyframes entrance { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
</style>

<?php include '../includes/footer.php'; ?>
