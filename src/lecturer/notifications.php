<?php
declare(strict_types=1);

require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/NotificationService.php';

checkRole('lecturer');
$user_id = (int)currentUser();
$page_title = 'Trung tâm Thông báo & Lịch sử Nghiệp vụ | Giảng viên';

// Lấy toàn bộ thông báo của Giảng viên (tối đa 150 tin mới nhất để lọc client-side 0ms)
$notifications = fetchAll("
    SELECT * FROM notifications 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 150
", [$user_id]);

// Phân loại ngữ cảnh thông báo theo chuẩn Semantic Categorizer
function getNotificationSemantic(array $n): array {
    $text = mb_strtolower(($n['title'] ?? '') . ' ' . ($n['message'] ?? ''), 'UTF-8');
    $type = (string)($n['type'] ?? 'info');

    if (str_contains($text, 'hội đồng') || str_contains($text, 'giải trình') || str_contains($text, 'quyền lợi') || str_contains($text, 'thụ lý') || str_contains($text, 'ban chủ nhiệm') || str_contains($text, 'khoa') || str_contains($text, 'xác minh')) {
        return [
            'category' => 'faculty',
            'badge' => 'Hội đồng Khoa',
            'badgeClass' => 'bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border-amber-200/60 dark:border-amber-800/60',
            'icon' => 'gavel',
            'iconBg' => 'bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 border-amber-200/60 dark:border-amber-800/60',
        ];
    }
    if (str_contains($text, 'hỗ trợ hướng dẫn') || str_contains($text, 'yêu cầu trao đổi') || str_contains($text, 'liên lạc') || str_contains($text, 'hướng dẫn')) {
        return [
            'category' => 'supervision',
            'badge' => 'Hỗ trợ hướng dẫn',
            'badgeClass' => 'bg-indigo-50 dark:bg-indigo-950/40 text-indigo-700 dark:text-indigo-300 border-indigo-200/60 dark:border-indigo-800/60',
            'icon' => 'support_agent',
            'iconBg' => 'bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 border-indigo-200/60 dark:border-indigo-800/60',
        ];
    }
    if (str_contains($text, 'báo cáo') || str_contains($text, 'tiến độ') || str_contains($text, 'tuần') || str_contains($text, 'đạt') || str_contains($text, 'chỉnh sửa') || str_contains($text, 'nộp')) {
        return [
            'category' => 'supervision',
            'badge' => 'Tiến độ báo cáo',
            'badgeClass' => 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border-emerald-200/60 dark:border-emerald-800/60',
            'icon' => 'assignment_turned_in',
            'iconBg' => 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 border-emerald-200/60 dark:border-emerald-800/60',
        ];
    }
    if ($type === 'warning' || $type === 'error' || str_contains($text, 'cảnh báo') || str_contains($text, 'deadline') || str_contains($text, 'hạn') || str_contains($text, 'khóa')) {
        return [
            'category' => 'warning',
            'badge' => 'Cảnh báo học vụ',
            'badgeClass' => 'bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border-rose-200/60 dark:border-rose-800/60',
            'icon' => 'warning',
            'iconBg' => 'bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 border-rose-200/60 dark:border-rose-800/60',
        ];
    }
    if (str_contains($text, 'đề tài') || str_contains($text, 'đăng ký') || str_contains($text, 'phân công') || str_contains($text, 'đề cương')) {
        return [
            'category' => 'supervision',
            'badge' => 'Đề tài học thuật',
            'badgeClass' => 'bg-teal-50 dark:bg-teal-950/40 text-teal-700 dark:text-teal-300 border-teal-200/60 dark:border-teal-800/60',
            'icon' => 'menu_book',
            'iconBg' => 'bg-teal-50 dark:bg-teal-950/40 text-teal-600 dark:text-teal-400 border-teal-200/60 dark:border-teal-800/60',
        ];
    }
    return [
        'category' => 'system',
        'badge' => 'Hệ thống',
        'badgeClass' => 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700',
        'icon' => $type === 'success' ? 'verified' : (str_contains($n['title'] ?? '', '📣') ? 'campaign' : 'notifications'),
        'iconBg' => $type === 'success' 
            ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 border-emerald-200/60 dark:border-emerald-800/60' 
            : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200/60 dark:border-slate-700',
    ];
}

// Thống kê nhanh
$totalAll = count($notifications);
$totalUnread = 0;
$totalRead = 0;
$totalSupervision = 0;
$totalFaculty = 0;

foreach ($notifications as $n) {
    if (!$n['is_read']) {
        $totalUnread++;
    } else {
        $totalRead++;
    }
    $sem = getNotificationSemantic($n);
    if ($sem['category'] === 'faculty') {
        $totalFaculty++;
    } elseif ($sem['category'] === 'supervision') {
        $totalSupervision++;
    }
}
$processedPercent = $totalAll > 0 ? (int)round((($totalAll - $totalUnread) / $totalAll) * 100) : 100;

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">

    <!-- 1. Header Section -->
    <header class="flex flex-col md:flex-row md:items-end justify-between gap-4 pb-5 border-b border-slate-200 dark:border-slate-800">
        <div>
            <div class="flex items-center gap-2 text-xs font-medium text-blue-700 dark:text-blue-400 mb-1.5">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">notifications_active</span>
                Cổng giảng viên · Trung tâm thông báo và lịch sử nghiệp vụ
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline">
                Trung tâm thông báo học thuật
            </h1>
            <p class="text-slate-600 dark:text-slate-400 mt-1 font-normal text-sm max-w-3xl leading-relaxed">
                Theo dõi yêu cầu trao đổi hướng dẫn từ sinh viên, giải trình vụ việc học vụ Hội đồng Khoa và tiến độ đề tài theo Quy chế 339.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <button type="button" onclick="markAllReadHistory()" class="min-h-[2.5rem] px-4 py-2 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-blue-700 dark:text-blue-400 font-medium rounded-lg hover:bg-blue-50 dark:hover:bg-slate-700 transition-colors flex items-center gap-2 text-xs shadow-sm cursor-pointer">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">done_all</span> Đánh dấu tất cả đã đọc
            </button>
            <button type="button" onclick="window.location.reload()" class="min-h-[2.5rem] px-4 py-2 bg-slate-900 dark:bg-slate-800 text-white font-medium rounded-lg hover:bg-blue-700 transition-colors flex items-center gap-2 text-xs shadow-sm cursor-pointer border border-slate-800 dark:border-slate-700">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">refresh</span> Làm mới dữ liệu
            </button>
        </div>
    </header>

    <!-- 2. KPI Grid -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="st-kpi-card bg-slate-900 text-white p-5 rounded-xl shadow-sm border border-slate-800" data-kpi-card>
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-400">Tổng lịch sử thông báo</span>
                    <span class="material-symbols-outlined text-blue-400 text-xl" aria-hidden="true">mark_email_read</span>
                </div>
                <div>
                    <div class="text-3xl font-semibold tracking-tight text-white font-headline tabular-nums flex items-baseline gap-2">
                        <span id="statTotalAll"><?= $totalAll ?></span>
                        <span class="text-xs font-normal text-slate-400">tin nhắn</span>
                    </div>
                    <p class="text-xs text-slate-400 font-normal mt-1 tabular-nums">Đã xử lý <?= $processedPercent ?>% thông báo cá nhân</p>
                </div>
                <div class="w-full bg-slate-800 rounded-full h-1.5 overflow-hidden">
                    <div class="bg-blue-600 h-1.5 rounded-full transition-colors" style="width: <?= min(100, max(5, $processedPercent)) ?>%"></div>
                </div>
                <div class="flex items-center gap-2 text-xs font-normal text-slate-400 pt-0.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-400" aria-hidden="true"></span>
                    <span>Đồng bộ theo Quy chế 339</span>
                </div>
            </div>
        </div>

        <div class="st-kpi-card bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm" data-kpi-card>
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 rounded-lg flex items-center justify-center border border-rose-200 dark:border-rose-800">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">mark_email_unread</span>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Hộp thư chưa đọc</p>
                    <p class="text-xs text-slate-400">Cần xem</p>
                </div>
            </div>
            <p class="text-3xl font-semibold text-slate-900 dark:text-white tabular-nums" id="statTotalUnread"><?= $totalUnread ?></p>
            <div class="mt-2.5 flex items-center gap-1.5 text-xs <?= $totalUnread > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-700 dark:text-emerald-400' ?> font-medium">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true"><?= $totalUnread > 0 ? 'notifications_active' : 'task_alt' ?></span>
                <span><?= $totalUnread > 0 ? 'Có thông báo đang chờ xem' : 'Hộp thư đã xử lý hết' ?></span>
            </div>
        </div>

        <div class="st-kpi-card bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm" data-kpi-card>
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 rounded-lg flex items-center justify-center border border-blue-200 dark:border-slate-700">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">support_agent</span>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Hỗ trợ hướng dẫn</p>
                    <p class="text-xs text-slate-400">Sinh viên và đồ án</p>
                </div>
            </div>
            <p class="text-3xl font-semibold text-blue-700 dark:text-blue-400 tabular-nums"><?= $totalSupervision ?></p>
            <div class="mt-2.5 flex items-center gap-1.5 text-xs text-blue-700 dark:text-blue-400 font-medium">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">chat</span>
                <span>Trao đổi và tiến độ tuần</span>
            </div>
        </div>

        <div class="st-kpi-card bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm" data-kpi-card>
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 rounded-lg flex items-center justify-center border border-amber-200 dark:border-amber-800">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">gavel</span>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Hội đồng Khoa</p>
                    <p class="text-xs text-slate-400">Giải trình và phối hợp</p>
                </div>
            </div>
            <p class="text-3xl font-semibold text-amber-700 dark:text-amber-400 tabular-nums"><?= $totalFaculty ?></p>
            <div class="mt-2.5 flex items-center gap-1.5 text-xs text-amber-700 dark:text-amber-400 font-medium">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">verified_user</span>
                <span>Vụ việc và bảo vệ quyền lợi</span>
            </div>
        </div>
    </div>

    <!-- 3. Sticky Zero-Reload Filter Toolbar -->
    <div class="sticky top-[4.75rem] lg:top-[5.25rem] z-20 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-3.5 rounded-xl shadow-sm flex flex-wrap items-center justify-between gap-3 min-w-0">

        <!-- Segmented Filter Switch Buttons -->
        <div class="flex items-center gap-1.5 p-1 bg-slate-100 dark:bg-slate-800 rounded-lg border border-slate-200 dark:border-slate-700 overflow-x-auto no-scrollbar w-full lg:w-auto lg:flex-1 max-w-full min-w-0">
            <button type="button" onclick="filterNotifications('all', this)" data-tab="all"
               class="noti-filter-btn min-h-[2.375rem] text-xs font-medium text-blue-700 dark:text-blue-400 bg-white dark:bg-slate-900 px-3.5 py-1.5 rounded-lg shadow-sm transition-colors whitespace-nowrap outline-none flex items-center gap-1.5 border border-slate-200 dark:border-slate-700 cursor-pointer">
                <span>Tất cả</span>
                <span class="text-xs opacity-75 font-mono tabular-nums" id="tabCountAll">(<?= $totalAll ?>)</span>
            </button>
            <button type="button" onclick="filterNotifications('unread', this)" data-tab="unread"
               class="noti-filter-btn min-h-[2.375rem] text-xs font-medium text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white px-3.5 py-1.5 rounded-lg transition-colors whitespace-nowrap outline-none flex items-center gap-1.5 border-none cursor-pointer bg-transparent">
                <span>Chưa đọc</span>
                <span class="text-xs opacity-75 font-mono tabular-nums" id="tabCountUnread">(<?= $totalUnread ?>)</span>
            </button>
            <button type="button" onclick="filterNotifications('supervision', this)" data-tab="supervision"
               class="noti-filter-btn min-h-[2.375rem] text-xs font-medium text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white px-3.5 py-1.5 rounded-lg transition-colors whitespace-nowrap outline-none flex items-center gap-1.5 border-none cursor-pointer bg-transparent">
                <span>Hỗ trợ hướng dẫn</span>
                <span class="text-xs opacity-75 font-mono tabular-nums">(<?= $totalSupervision ?>)</span>
            </button>
            <button type="button" onclick="filterNotifications('faculty', this)" data-tab="faculty"
               class="noti-filter-btn min-h-[2.375rem] text-xs font-medium text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white px-3.5 py-1.5 rounded-lg transition-colors whitespace-nowrap outline-none flex items-center gap-1.5 border-none cursor-pointer bg-transparent">
                <span>Hội đồng Khoa</span>
                <span class="text-xs opacity-75 font-mono tabular-nums">(<?= $totalFaculty ?>)</span>
            </button>
            <button type="button" onclick="filterNotifications('read', this)" data-tab="read"
               class="noti-filter-btn min-h-[2.375rem] text-xs font-medium text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white px-3.5 py-1.5 rounded-lg transition-colors whitespace-nowrap outline-none flex items-center gap-1.5 border-none cursor-pointer bg-transparent">
                <span>Đã đọc</span>
                <span class="text-xs opacity-75 font-mono tabular-nums">(<?= $totalRead ?>)</span>
            </button>
        </div>

        <!-- Real-time Client-Side Search Bar -->
        <form onsubmit="event.preventDefault(); applyNotificationFilters(); return false;" class="relative w-full lg:w-80 shrink-0 flex items-center gap-2 min-w-0">
            <div class="relative flex-1 min-w-0">
                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-[18px] pointer-events-none" aria-hidden="true">search</span>
                <input type="search" id="notiSearchInput" aria-label="Tìm kiếm thông báo" placeholder="Tìm theo tiêu đề, nội dung, ngày gửi…" oninput="applyNotificationFilters()"
                       class="w-full min-h-[2.375rem] pl-9 pr-3 py-1.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-normal text-slate-800 dark:text-slate-200 outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-colors" />
            </div>
            <button type="button" onclick="clearAllFilters()" class="w-9 h-9 rounded-lg bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-500 hover:text-rose-600 flex items-center justify-center shrink-0 transition-colors cursor-pointer" title="Xóa toàn bộ bộ lọc" aria-label="Xóa toàn bộ bộ lọc">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">close</span>
            </button>
        </form>
    </div>

    <!-- 4. Notification Cards List (0ms client-side filtered) -->
    <div class="space-y-3" id="notificationCardsContainer">

        <?php if (empty($notifications)): ?>
            <div class="bg-white dark:bg-slate-900 rounded-xl p-12 border border-slate-200 dark:border-slate-800 text-center shadow-sm">
                <div class="w-16 h-16 rounded-xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center mx-auto mb-3 text-slate-400">
                    <span class="material-symbols-outlined text-3xl" aria-hidden="true">notifications_none</span>
                </div>
                <h2 class="text-lg font-semibold text-slate-900 dark:text-white mb-1 font-headline">Hộp thư thông báo trống</h2>
                <p class="text-sm text-slate-500 dark:text-slate-400 max-w-md mx-auto leading-relaxed">
                    Hiện tại Thầy/Cô chưa có thông báo nghiệp vụ nào trong hệ thống.
                </p>
            </div>
        <?php else: ?>

            <?php foreach ($notifications as $n): ?>
                <?php
                $sem = getNotificationSemantic($n);
                $isUnread = !$n['is_read'];
                $searchContent = mb_strtolower(($n['title'] ?? '') . ' ' . ($n['message'] ?? '') . ' ' . $sem['badge'] . ' ' . ($n['created_at'] ?? ''), 'UTF-8');
                ?>
                <div id="noti-row-<?= (int)$n['id'] ?>"
                     class="notification-card bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-5 shadow-sm hover:border-slate-300 dark:hover:border-slate-700 transition-colors relative overflow-hidden <?= $isUnread ? 'bg-blue-50 dark:bg-blue-950/40' : '' ?>"
                     data-tab-status="<?= $isUnread ? 'unread' : 'read' ?>"
                     data-tab-category="<?= $sem['category'] ?>"
                     data-search="<?= htmlE($searchContent) ?>">

                    <div class="flex items-start gap-4">

                        <!-- Left Semantic Icon Badge -->
                        <div class="w-11 h-11 rounded-lg <?= $sem['iconBg'] ?> flex items-center justify-center shrink-0 border border-slate-200 dark:border-slate-700">
                            <span class="material-symbols-outlined text-[22px]" aria-hidden="true"><?= $sem['icon'] ?></span>
                        </div>

                        <!-- Main Content Area -->
                        <div class="flex-1 min-w-0 pr-10">

                            <!-- Header Row: Category Badge + Title + Date -->
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2 py-0.5 rounded-md text-xs font-medium border <?= $sem['badgeClass'] ?>">
                                        <?= htmlE($sem['badge']) ?>
                                    </span>
                                    <h2 class="text-base font-semibold text-slate-900 dark:text-white font-headline m-0">
                                        <?= htmlE($n['title']) ?>
                                    </h2>
                                </div>
                                <div class="flex items-center gap-2 text-xs font-mono tabular-nums text-slate-500 dark:text-slate-400">
                                    <span><?= !empty($n['created_at']) ? date('H:i · d/m/Y', strtotime($n['created_at'])) : '' ?></span>
                                </div>
                            </div>

                            <!-- Body Text -->
                            <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed font-normal mb-3">
                                <?= htmlE($n['message']) ?>
                            </p>

                            <!-- Footer Action Buttons -->
                            <div class="flex flex-wrap items-center gap-2.5 pt-1">
                                <?php if (!empty($n['link'])): ?>
                                    <?php
                                    $targetLink = ltrim((string)$n['link'], '/');
                                    ?>
                                    <a href="<?= BASE_URL . '/' . htmlE($targetLink) ?>" class="min-h-[2.375rem] inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-slate-900 dark:bg-slate-800 text-white text-xs font-medium hover:bg-blue-700 transition-colors shadow-sm no-underline">
                                        <span>Truy cập nghiệp vụ</span>
                                        <span class="material-symbols-outlined text-sm" aria-hidden="true">arrow_forward</span>
                                    </a>
                                <?php endif; ?>

                                <?php if ($isUnread): ?>
                                    <button type="button" onclick="markRowRead(<?= (int)$n['id'] ?>)" class="btn-mark-read min-h-[2.375rem] inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-white dark:bg-slate-800 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-slate-700 text-xs font-medium hover:bg-blue-50 dark:hover:bg-slate-700 transition-colors cursor-pointer">
                                        <span class="material-symbols-outlined text-sm" aria-hidden="true">done</span>
                                        <span>Đánh dấu đã xem</span>
                                    </button>
                                <?php endif; ?>
                            </div>

                        </div>

                        <!-- Unread Dot -->
                        <?php if ($isUnread): ?>
                            <span class="row-unread-dot absolute right-4 top-6 w-2 h-2 bg-blue-700 dark:bg-blue-400 rounded-full" aria-hidden="true"></span>
                        <?php endif; ?>

                        <!-- Quick Delete Button -->
                        <div class="absolute right-4 bottom-4">
                            <button type="button" onclick="deleteNotiHistory(<?= (int)$n['id'] ?>)" class="w-9 h-9 rounded-lg flex items-center justify-center text-slate-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40 border border-transparent hover:border-rose-200 transition-colors cursor-pointer" title="Xóa thông báo" aria-label="Xóa thông báo: <?= htmlE($n['title']) ?>">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">delete</span>
                            </button>
                        </div>

                    </div>
                </div>
            <?php endforeach; ?>

        <?php endif; ?>

        <!-- Empty State Container for dynamic filter / no search results -->
        <div id="noNotificationResults" class="hidden text-center py-14 bg-white dark:bg-slate-900 rounded-xl border border-dashed border-slate-300 dark:border-slate-700 shadow-sm p-8">
            <div class="w-16 h-16 bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 rounded-xl flex items-center justify-center mx-auto mb-4">
                <span class="material-symbols-outlined text-3xl" aria-hidden="true">search_off</span>
            </div>
            <h2 class="text-lg font-semibold font-headline text-slate-900 dark:text-white mb-1">Không tìm thấy thông báo phù hợp</h2>
            <p class="text-slate-500 dark:text-slate-400 max-w-md mx-auto text-sm leading-relaxed">
                Không có thông báo nào khớp với bộ lọc hoặc từ khóa tìm kiếm hiện tại. Vui lòng thử lại với tiêu chí khác.
            </p>
        </div>

    </div>

</div>

<!-- 5. Client-Side Zero-Reload Controller -->
<script>
let currentNotiTab = 'all';

function filterNotifications(tab, btn) {
    currentNotiTab = tab;

    // Reset tất cả tab về inactive
    document.querySelectorAll('.noti-filter-btn').forEach(b => {
        b.className = "noti-filter-btn min-h-[38px] text-xs font-medium text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white px-3.5 py-1.5 rounded-lg transition-colors whitespace-nowrap outline-none flex items-center gap-1.5 border-none cursor-pointer bg-transparent";
    });

    // Kích hoạt tab được chọn
    if (btn) {
        btn.className = "noti-filter-btn min-h-[38px] text-xs font-medium text-blue-700 dark:text-blue-400 bg-white dark:bg-slate-900 px-3.5 py-1.5 rounded-lg shadow-sm transition-colors whitespace-nowrap outline-none flex items-center gap-1.5 border border-slate-200 dark:border-slate-700 cursor-pointer";
    }

    applyNotificationFilters();

    // Đồng bộ URL 0ms
    const url = new URL(window.location.href);
    if (tab === 'all') {
        url.searchParams.delete('filter');
    } else {
        url.searchParams.set('filter', tab);
    }
    window.history.pushState({}, '', url.toString());
}

function applyNotificationFilters() {
    const searchVal = (document.getElementById('notiSearchInput')?.value || '').toLowerCase().trim();
    const cards = document.querySelectorAll('.notification-card');
    let visibleCount = 0;

    cards.forEach(card => {
        const tabStatus = card.getAttribute('data-tab-status');
        const tabCategory = card.getAttribute('data-tab-category');
        const searchContent = (card.getAttribute('data-search') || '').toLowerCase();

        let matchTab = false;
        if (currentNotiTab === 'all') {
            matchTab = true;
        } else if (currentNotiTab === 'unread') {
            matchTab = (tabStatus === 'unread');
        } else if (currentNotiTab === 'read') {
            matchTab = (tabStatus === 'read');
        } else if (currentNotiTab === 'supervision') {
            matchTab = (tabCategory === 'supervision');
        } else if (currentNotiTab === 'faculty') {
            matchTab = (tabCategory === 'faculty');
        }

        const matchSearch = (!searchVal || searchContent.includes(searchVal));

        if (matchTab && matchSearch) {
            card.classList.remove('hidden');
            visibleCount++;
        } else {
            card.classList.add('hidden');
        }
    });

    const noResults = document.getElementById('noNotificationResults');
    if (noResults) {
        if (visibleCount === 0 && cards.length > 0) {
            noResults.classList.remove('hidden');
        } else {
            noResults.classList.add('hidden');
        }
    }
}

function clearAllFilters() {
    const searchInput = document.getElementById('notiSearchInput');
    if (searchInput) searchInput.value = '';
    const allBtn = document.querySelector('.noti-filter-btn[data-tab="all"]');
    if (allBtn) filterNotifications('all', allBtn);
}

async function markRowRead(id) {
    // Optimistic UI in 0ms
    const row = document.getElementById(`noti-row-${id}`);
    if (row) {
        row.classList.remove('bg-blue-50', 'dark:bg-blue-950/40');
        row.setAttribute('data-tab-status', 'read');
        const dot = row.querySelector('.row-unread-dot');
        if (dot) dot.remove();
        const btn = row.querySelector('.btn-mark-read');
        if (btn) btn.remove();
    }

    // Cập nhật số đếm thống kê
    const unreadEl = document.getElementById('statTotalUnread');
    if (unreadEl) {
        const val = Math.max(0, parseInt(unreadEl.innerText) - 1);
        unreadEl.innerText = String(val);
        const tabUnread = document.getElementById('tabCountUnread');
        if (tabUnread) tabUnread.innerText = `(${val})`;
    }

    try {
        if (window.notiManager && typeof window.notiManager.mutate === 'function') {
            await window.notiManager.mutate('mark_read', id);
            window.notiManager.fetchData();
        } else {
            const form = new URLSearchParams({ action: 'mark_read', id: String(id), csrf_token: <?= json_encode(\SmartThesis\Shared\Infrastructure\Security\CsrfManager::generateToken()) ?> });
            await fetch('<?= BASE_URL ?>/api/notifications.php', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' }, body: form.toString() });
        }
    } catch (err) {
        console.warn('Mark read error:', err);
    }
}

async function markAllReadHistory() {
    // Optimistic UI in 0ms
    document.querySelectorAll('.notification-card').forEach(row => {
        row.classList.remove('bg-blue-50', 'dark:bg-blue-950/40');
        row.setAttribute('data-tab-status', 'read');
        const dot = row.querySelector('.row-unread-dot');
        if (dot) dot.remove();
        const btn = row.querySelector('.btn-mark-read');
        if (btn) btn.remove();
    });

    const unreadEl = document.getElementById('statTotalUnread');
    if (unreadEl) unreadEl.innerText = '0';
    const tabUnread = document.getElementById('tabCountUnread');
    if (tabUnread) tabUnread.innerText = '(0)';

    if (currentNotiTab === 'unread') {
        applyNotificationFilters();
    }

    try {
        if (window.notiManager) {
            await window.notiManager.mutate('mark_all_read');
            window.notiManager.fetchData();
        }
    } catch (err) {
        console.warn('Mark all read error:', err);
    }
}

async function deleteNotiHistory(id) {
    const row = document.getElementById(`noti-row-${id}`);
    if (row) {
        row.style.transition = 'all 0.25s ease';
        row.style.opacity = '0';
        row.style.transform = 'translateX(50px)';
        row.style.maxHeight = '0';
        row.style.padding = '0';
        setTimeout(() => {
            row.remove();
            applyNotificationFilters();
        }, 260);
    }

    try {
        if (window.notiManager) {
            await window.notiManager.mutate('delete', id);
            window.notiManager.fetchData();
        }
    } catch (err) {
        console.warn('Delete error:', err);
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const urlParams = new URLSearchParams(window.location.search);
    const initialFilter = urlParams.get('filter') || 'all';
    if (initialFilter !== 'all') {
        const btn = document.querySelector(`.noti-filter-btn[data-tab="${initialFilter}"]`);
        if (btn) filterNotifications(initialFilter, btn);
    }
});
</script>

<style>
.no-scrollbar::-webkit-scrollbar { display: none; }
.no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
</style>

<?php include '../includes/footer.php'; ?>
