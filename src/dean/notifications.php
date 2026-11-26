<?php
declare(strict_types=1);

require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/NotificationService.php';

checkRole('dean');
$user_id = (int)currentUser();
$page_title = 'Trung tâm Thông báo & Lịch sử Nghiệp vụ | Trưởng khoa';

// Lấy toàn bộ thông báo của Trưởng khoa (tối đa 150 tin mới nhất để lọc client-side 0ms)
$notifications = fetchAll("
    SELECT * FROM notifications
    WHERE user_id = ?
    ORDER BY created_at DESC
    LIMIT 150
", [$user_id]);

// Phân loại ngữ cảnh thông báo theo phạm vi điều hành cấp Khoa
function getDeanNotificationSemantic(array $n): array {
    $text = mb_strtolower(($n['title'] ?? '') . ' ' . ($n['message'] ?? ''), 'UTF-8');
    $type = (string)($n['type'] ?? 'info');

    if (
        str_contains($text, 'hội đồng')
        || str_contains($text, 'khiếu nại')
        || str_contains($text, 'phúc khảo')
        || str_contains($text, 'mở khóa')
        || str_contains($text, 'giải trình')
        || str_contains($text, 'thụ lý')
        || str_contains($text, 'ngoại lệ')
        || str_contains($text, 'bảo vệ quyền lợi')
        || str_contains($text, 'chỉ tiêu')
    ) {
        return [
            'category' => 'governance',
            'badge' => 'Điều hành & Hội đồng',
            'badgeClass' => 'bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border-amber-200/60 dark:border-amber-800/60',
            'icon' => 'gavel',
            'iconBg' => 'bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 border-amber-200/60 dark:border-amber-800/60',
        ];
    }
    if (
        str_contains($text, 'hỗ trợ')
        || str_contains($text, 'đình chỉ')
        || str_contains($text, 'thuyên chuyển')
        || str_contains($text, 'chuyển công ty')
        || str_contains($text, 'doanh nghiệp')
        || str_contains($text, 'b2b')
    ) {
        return [
            'category' => 'operations',
            'badge' => 'Phối hợp & B2B',
            'badgeClass' => 'bg-blue-50 dark:bg-blue-950/50 text-primary dark:text-blue-300 border-blue-200 dark:border-blue-800',
            'icon' => 'support_agent',
            'iconBg' => 'bg-blue-50 dark:bg-blue-950/50 text-primary dark:text-blue-400 border-blue-200 dark:border-blue-800',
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
    if (str_contains($text, 'đề tài') || str_contains($text, 'điểm') || str_contains($text, 'duyệt') || str_contains($text, 'biên bản')) {
        return [
            'category' => 'governance',
            'badge' => 'Phê duyệt Khoa',
            'badgeClass' => 'bg-teal-50 dark:bg-teal-950/40 text-teal-700 dark:text-teal-300 border-teal-200/60 dark:border-teal-800/60',
            'icon' => 'verified',
            'iconBg' => 'bg-teal-50 dark:bg-teal-950/40 text-teal-600 dark:text-teal-400 border-teal-200/60 dark:border-teal-800/60',
        ];
    }
    return [
        'category' => 'system',
        'badge' => 'Hệ thống',
        'badgeClass' => 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700',
        'icon' => $type === 'success' ? 'verified' : 'notifications',
        'iconBg' => $type === 'success'
            ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 border-emerald-200/60 dark:border-emerald-800/60'
            : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200/60 dark:border-slate-700',
    ];
}

// Thống kê nhanh theo dữ liệu thực tế trong CSDL
$totalAll = count($notifications);
$totalUnread = 0;
$totalRead = 0;
$totalGovernance = 0;
$totalOperations = 0;

foreach ($notifications as $n) {
    if (empty($n['is_read'])) {
        $totalUnread++;
    } else {
        $totalRead++;
    }
    $sem = getDeanNotificationSemantic($n);
    if ($sem['category'] === 'governance') {
        $totalGovernance++;
    } elseif ($sem['category'] === 'operations') {
        $totalOperations++;
    }
}
$processedPercent = $totalAll > 0 ? (int)round((($totalAll - $totalUnread) / $totalAll) * 100) : 100;
$progressBarWidth = (int)min(100, max(5, $processedPercent));

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">

    <!-- 1. Header Section -->
    <header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1 pb-4 border-b border-slate-200 dark:border-slate-800">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-medium text-primary dark:text-blue-400 mb-1">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">notifications_active</span>
                <span>Cổng Trưởng khoa &bull; Trung tâm thông báo &amp; lịch sử nghiệp vụ</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">
                Trung tâm thông báo điều hành khoa
            </h1>
            <p class="text-slate-500 dark:text-slate-400 mt-1 font-normal text-xs sm:text-sm max-w-2xl mb-0">
                Theo dõi yêu cầu mở khóa điểm, giải quyết khiếu nại, phê duyệt đề tài B2B, chỉ tiêu hướng dẫn và cảnh báo điều hành học vụ.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <button type="button" onclick="markAllReadHistory()" class="px-4 py-2 min-h-[2.5rem] bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-primary dark:text-blue-400 font-medium rounded-lg hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors inline-flex items-center gap-2 text-xs shadow-sm cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">done_all</span> Đánh dấu tất cả đã đọc
            </button>
            <button type="button" onclick="window.location.reload()" class="st-btn-primary px-4 py-2 min-h-[2.5rem] bg-primary text-white font-medium rounded-lg hover:bg-blue-700 transition-colors inline-flex items-center gap-2 text-xs shadow-sm border-none cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">refresh</span> Làm mới dữ liệu
            </button>
        </div>
    </header>

    <!-- 2. Bento Stats: 4-column Grid -->
    <div class="st-kpi-grid st-kpi-grid-4">
        <!-- Stat 1: North Star Card -->
        <div class="st-kpi-card bg-slate-900 text-white p-5 rounded-xl border border-slate-800 shadow-sm" data-kpi-card>
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-400">Tổng lịch sử &bull; Thông báo</span>
                    <span class="material-symbols-outlined text-blue-400 text-xl">mark_email_read</span>
                </div>
                <div>
                    <div class="text-3xl font-semibold tracking-tight text-white font-headline tabular-nums flex items-baseline gap-2">
                        <span id="statTotalAll"><?= (int)$totalAll ?></span>
                        <span class="text-xs font-medium text-slate-400">thông báo</span>
                    </div>
                    <p class="text-xs text-slate-400 font-normal mt-1 mb-0">Đã xử lý <?= (int)$processedPercent ?>% thông báo điều hành</p>
                </div>
                <div class="w-full bg-slate-800 rounded-md h-1.5 overflow-hidden">
                    <div class="bg-primary h-1.5 rounded-md transition-all" style="width: <?= (int)$progressBarWidth ?>%"></div>
                </div>
                <div class="flex items-center gap-2 text-xs font-normal text-slate-400 pt-0.5">
                    <span class="w-2 h-2 rounded-md bg-emerald-400 shrink-0"></span>
                    <span>Dữ liệu thực tế theo tài khoản Trưởng khoa</span>
                </div>
            </div>
        </div>

        <!-- Stat 2: Unread -->
        <div class="st-kpi-card bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm" data-kpi-card>
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 rounded-lg flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-xl">mark_email_unread</span>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500 m-0">Chưa đọc</p>
                    <p class="text-xs text-slate-400 m-0">Hàng đợi xử lý</p>
                </div>
            </div>
            <p class="text-3xl font-semibold text-slate-900 dark:text-white tabular-nums mb-2" id="statTotalUnread"><?= (int)$totalUnread ?></p>
            <div class="flex items-center gap-1.5 text-xs <?= $totalUnread > 0 ? 'text-rose-600' : 'text-emerald-600' ?> font-medium">
                <span class="material-symbols-outlined text-[16px]"><?= $totalUnread > 0 ? 'notifications_active' : 'task_alt' ?></span>
                <span><?= $totalUnread > 0 ? 'Có thông báo đang chờ xem' : 'Hộp thư đã xử lý hết' ?></span>
            </div>
        </div>

        <!-- Stat 3: Điều hành & Hội đồng -->
        <div class="st-kpi-card bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm" data-kpi-card>
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 rounded-lg flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-xl">gavel</span>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500 m-0">Điều hành &amp; hội đồng</p>
                    <p class="text-xs text-slate-400 m-0">Phê duyệt &amp; khiếu nại</p>
                </div>
            </div>
            <p class="text-3xl font-semibold text-amber-600 tabular-nums mb-2"><?= (int)$totalGovernance ?></p>
            <div class="flex items-center gap-1.5 text-xs text-amber-700 font-medium">
                <span class="material-symbols-outlined text-[16px]">verified_user</span>
                <span>Mở khóa điểm, hội đồng, đề tài</span>
            </div>
        </div>

        <!-- Stat 4: Phối hợp & Hỗ trợ -->
        <div class="st-kpi-card bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm" data-kpi-card>
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 bg-blue-50 dark:bg-blue-950/50 text-primary dark:text-blue-400 rounded-lg flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-xl">support_agent</span>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500 m-0">Phối hợp &amp; hỗ trợ</p>
                    <p class="text-xs text-slate-400 m-0">Sinh viên &amp; B2B</p>
                </div>
            </div>
            <p class="text-3xl font-semibold text-primary tabular-nums mb-2"><?= (int)$totalOperations ?></p>
            <div class="flex items-center gap-1.5 text-xs text-primary font-medium">
                <span class="material-symbols-outlined text-[16px]">hub</span>
                <span>Hỗ trợ SV, B2B &amp; thuyên chuyển</span>
            </div>
        </div>
    </div>

    <!-- 3. Sticky Control Toolbar (Zero-Reload Tabs) -->
    <div class="sticky top-[4.75rem] lg:top-[5.25rem] z-20 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-3 sm:p-4 rounded-xl shadow-sm flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
        <div class="flex items-center gap-1 p-1 bg-slate-100 dark:bg-slate-800/70 rounded-lg border border-slate-200/80 dark:border-slate-800 overflow-x-auto no-scrollbar max-w-full">
            <button type="button" onclick="filterNotifications('all', this)" data-tab="all"
               class="noti-filter-btn text-xs font-semibold text-primary dark:text-blue-400 bg-white dark:bg-slate-800 px-3.5 py-2 rounded-lg shadow-sm transition-colors whitespace-nowrap outline-none flex items-center gap-1.5 border-none cursor-pointer">
                <span>Tất cả</span>
                <span class="text-[11px] opacity-75 tabular-nums font-mono" id="tabCountAll">(<?= (int)$totalAll ?>)</span>
            </button>
            <button type="button" onclick="filterNotifications('unread', this)" data-tab="unread"
               class="noti-filter-btn text-xs font-medium text-slate-500 hover:text-slate-800 dark:hover:text-slate-200 py-2 px-3.5 rounded-lg transition-colors whitespace-nowrap outline-none flex items-center gap-1.5 border-none cursor-pointer bg-transparent">
                <span>Chưa đọc</span>
                <span class="text-[11px] opacity-75 tabular-nums font-mono" id="tabCountUnread">(<?= (int)$totalUnread ?>)</span>
            </button>
            <button type="button" onclick="filterNotifications('governance', this)" data-tab="governance"
               class="noti-filter-btn text-xs font-medium text-slate-500 hover:text-slate-800 dark:hover:text-slate-200 py-2 px-3.5 rounded-lg transition-colors whitespace-nowrap outline-none flex items-center gap-1.5 border-none cursor-pointer bg-transparent">
                <span>Điều hành &amp; hội đồng</span>
                <span class="text-[11px] opacity-75 tabular-nums font-mono">(<?= (int)$totalGovernance ?>)</span>
            </button>
            <button type="button" onclick="filterNotifications('operations', this)" data-tab="operations"
               class="noti-filter-btn text-xs font-medium text-slate-500 hover:text-slate-800 dark:hover:text-slate-200 py-2 px-3.5 rounded-lg transition-colors whitespace-nowrap outline-none flex items-center gap-1.5 border-none cursor-pointer bg-transparent">
                <span>Phối hợp &amp; B2B</span>
                <span class="text-[11px] opacity-75 tabular-nums font-mono">(<?= (int)$totalOperations ?>)</span>
            </button>
            <button type="button" onclick="filterNotifications('read', this)" data-tab="read"
               class="noti-filter-btn text-xs font-medium text-slate-500 hover:text-slate-800 dark:hover:text-slate-200 py-2 px-3.5 rounded-lg transition-colors whitespace-nowrap outline-none flex items-center gap-1.5 border-none cursor-pointer bg-transparent">
                <span>Đã đọc</span>
                <span class="text-[11px] opacity-75 tabular-nums font-mono">(<?= (int)$totalRead ?>)</span>
            </button>
        </div>

        <form onsubmit="event.preventDefault(); applyNotificationFilters(); return false;" class="relative flex-1 w-full md:max-w-md group flex items-center gap-2">
            <div class="relative flex-1">
                <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-primary transition-colors text-lg pointer-events-none" aria-hidden="true">search</span>
                <input type="search" id="notiSearchInput" aria-label="Tìm theo tiêu đề, nội dung hoặc ngày gửi" placeholder="Tìm theo tiêu đề, nội dung, ngày gửi…" oninput="applyNotificationFilters()"
                       class="w-full pl-10 pr-4 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-medium text-slate-800 dark:text-slate-200 outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary transition-colors" />
            </div>
            <button type="button" onclick="clearAllFilters()" aria-label="Xóa toàn bộ bộ lọc thông báo" class="w-9 h-9 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-500 hover:text-rose-600 flex items-center justify-center shrink-0 transition-colors border-none cursor-pointer" title="Xóa toàn bộ bộ lọc">
                <span class="material-symbols-outlined text-sm" aria-hidden="true">close</span>
            </button>
        </form>
    </div>

    <!-- 4. Notification Cards List -->
    <div class="space-y-3.5" id="notificationCardsContainer">
        <?php if (empty($notifications)): ?>
            <div class="bg-white dark:bg-slate-900 rounded-xl p-10 sm:p-12 border border-slate-200 dark:border-slate-800 text-center">
                <div class="w-14 h-14 rounded-xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center mx-auto mb-3 text-slate-400">
                    <span class="material-symbols-outlined text-3xl" aria-hidden="true">notifications_none</span>
                </div>
                <h2 class="text-lg font-semibold text-slate-900 dark:text-white mb-1 font-headline">Hộp thư thông báo trống</h2>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 max-w-md mx-auto leading-relaxed mb-0">
                    Hiện tại chưa có thông báo nghiệp vụ nào gửi đến tài khoản Trưởng khoa.
                </p>
            </div>
        <?php else: ?>
            <?php foreach ($notifications as $n): ?>
                <?php
                $sem = getDeanNotificationSemantic($n);
                $isUnread = empty($n['is_read']);
                $searchContent = mb_strtolower(($n['title'] ?? '') . ' ' . ($n['message'] ?? '') . ' ' . $sem['badge'] . ' ' . ($n['created_at'] ?? ''), 'UTF-8');
                $createdDisplay = !empty($n['created_at']) ? date('H:i · d/m/Y', strtotime((string)$n['created_at'])) : '';
                $rawLink = ltrim(trim((string)($n['link'] ?? '')), '/');
                $hasSafeLink = $rawLink !== '' && !preg_match('/^(?:javascript|data|vbscript):/i', $rawLink);
                ?>
                <div id="noti-row-<?= (int)$n['id'] ?>"
                     class="notification-card bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-5 shadow-sm hover:border-slate-300 dark:hover:border-slate-700 transition-colors relative overflow-hidden <?= $isUnread ? 'bg-blue-50 dark:bg-blue-950/50' : '' ?>"
                     data-tab-status="<?= $isUnread ? 'unread' : 'read' ?>"
                     data-tab-category="<?= htmlE($sem['category']) ?>"
                     data-search="<?= htmlE($searchContent) ?>">

                    <div class="flex items-start gap-4">
                        <div class="w-11 h-11 rounded-lg <?= htmlE($sem['iconBg']) ?> flex items-center justify-center shrink-0 border">
                            <span class="material-symbols-outlined text-xl"><?= htmlE($sem['icon']) ?></span>
                        </div>

                        <div class="flex-1 min-w-0 pr-8 pr-10">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2.5 py-0.5 rounded-md text-xs font-medium border <?= htmlE($sem['badgeClass']) ?>">
                                        <?= htmlE($sem['badge']) ?>
                                    </span>
                                    <h2 class="text-sm sm:text-base font-semibold text-slate-900 dark:text-white font-headline m-0">
                                        <?= htmlE($n['title'] ?? '') ?>
                                    </h2>
                                </div>
                                <div class="flex items-center gap-2 text-xs font-mono tabular-nums text-slate-400">
                                    <span><?= htmlE($createdDisplay) ?></span>
                                </div>
                            </div>

                            <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed font-normal mb-3">
                                <?= htmlE($n['message'] ?? '') ?>
                            </p>

                            <div class="flex flex-wrap items-center gap-2.5 pt-1">
                                <?php if ($hasSafeLink): ?>
                                    <a href="<?= BASE_URL . '/' . htmlE($rawLink) ?>" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-slate-900 dark:bg-slate-800 text-white text-xs font-medium hover:bg-primary transition-colors shadow-sm no-underline">
                                        <span>Truy cập nghiệp vụ</span>
                                        <span class="material-symbols-outlined text-sm">arrow_forward</span>
                                    </a>
                                <?php endif; ?>

                                <?php if ($isUnread): ?>
                                    <button type="button" onclick="markRowRead(<?= (int)$n['id'] ?>)" class="btn-mark-read inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-blue-50 dark:bg-blue-950/50 text-primary dark:text-blue-300 border border-blue-200 dark:border-blue-800 text-xs font-medium hover:bg-slate-100 transition-colors cursor-pointer">
                                        <span class="material-symbols-outlined text-sm">done</span>
                                        <span>Đánh dấu đã xem</span>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if ($isUnread): ?>
                            <span class="row-unread-dot absolute right-4 top-4 w-2 h-2 bg-primary dark:bg-blue-400 rounded-md"></span>
                        <?php endif; ?>

                        <div class="absolute right-4 bottom-4">
                            <button type="button" onclick="deleteNotiHistory(<?= (int)$n['id'] ?>)" aria-label="Xóa thông báo: <?= htmlE($n['title'] ?? '') ?>" class="w-9 h-9 rounded-lg flex items-center justify-center text-slate-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40 border border-transparent hover:border-rose-200 transition-colors cursor-pointer bg-transparent" title="Xóa thông báo">
                                <span class="material-symbols-outlined text-lg" aria-hidden="true">delete</span>
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <div id="noNotificationResults" class="hidden text-center py-12 bg-white dark:bg-slate-900 rounded-xl border border-dashed border-slate-200 dark:border-slate-800 shadow-sm p-6">
            <div class="w-14 h-14 bg-blue-50 dark:bg-blue-950/50 text-primary dark:text-blue-400 rounded-xl flex items-center justify-center mx-auto mb-3">
                <span class="material-symbols-outlined text-3xl" aria-hidden="true">search_off</span>
            </div>
            <h2 class="text-lg font-semibold font-headline text-slate-900 dark:text-white mb-1">Không tìm thấy thông báo phù hợp</h2>
            <p class="text-slate-500 dark:text-slate-400 max-w-md mx-auto text-xs sm:text-sm leading-relaxed mb-0">
                Không có thông báo nào khớp với bộ lọc hoặc từ khóa tìm kiếm hiện tại. Vui lòng thử lại với tiêu chí khác.
            </p>
        </div>
    </div>

</div>

<script>
let currentNotiTab = 'all';

function filterNotifications(tab, btn) {
    currentNotiTab = tab;

    document.querySelectorAll('.noti-filter-btn').forEach(b => {
        b.className = 'noti-filter-btn text-xs font-medium text-slate-500 hover:text-slate-800 dark:hover:text-slate-200 py-2 px-3.5 rounded-lg transition-colors whitespace-nowrap outline-none flex items-center gap-1.5 border-none cursor-pointer bg-transparent';
    });

    if (btn) {
        btn.className = 'noti-filter-btn text-xs font-semibold text-primary dark:text-blue-400 bg-white dark:bg-slate-800 px-3.5 py-2 rounded-lg shadow-sm transition-colors whitespace-nowrap outline-none flex items-center gap-1.5 border-none cursor-pointer';
    }

    applyNotificationFilters();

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
        } else if (currentNotiTab === 'governance') {
            matchTab = (tabCategory === 'governance');
        } else if (currentNotiTab === 'operations') {
            matchTab = (tabCategory === 'operations');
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

async function mutateNotification(action, id = null) {
    if (window.notiManager && typeof window.notiManager.mutate === 'function') {
        await window.notiManager.mutate(action, id);
        if (typeof window.notiManager.fetchData === 'function') {
            window.notiManager.fetchData();
        }
        return;
    }
    const listResp = await fetch('<?= BASE_URL ?>/api/notifications.php?action=list&tab=all', { credentials: 'same-origin' });
    const listData = await listResp.json();
    const form = new URLSearchParams();
    form.set('action', action);
    if (id !== null) form.set('id', String(id));
    if (listData && listData.csrf_token) form.set('csrf_token', listData.csrf_token);
    await fetch('<?= BASE_URL ?>/api/notifications.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
        body: form.toString()
    });
}

async function markRowRead(id) {
    const row = document.getElementById(`noti-row-${id}`);
    if (row) {
        row.classList.remove('bg-blue-50', 'dark:bg-blue-950/50');
        row.setAttribute('data-tab-status', 'read');
        const dot = row.querySelector('.row-unread-dot');
        if (dot) dot.remove();
        const btn = row.querySelector('.btn-mark-read');
        if (btn) btn.remove();
    }

    const unreadEl = document.getElementById('statTotalUnread');
    if (unreadEl) {
        const val = Math.max(0, parseInt(unreadEl.innerText, 10) - 1);
        unreadEl.innerText = String(val);
        const tabUnread = document.getElementById('tabCountUnread');
        if (tabUnread) tabUnread.innerText = `(${val})`;
    }

    try {
        await mutateNotification('mark_read', id);
    } catch (err) {
        console.warn('Mark read error:', err);
    }
}

async function markAllReadHistory() {
    document.querySelectorAll('.notification-card').forEach(row => {
        row.classList.remove('bg-blue-50', 'dark:bg-blue-950/50');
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
        await mutateNotification('mark_all_read');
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
        await mutateNotification('delete', id);
    } catch (err) {
        console.warn('Delete error:', err);
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const urlParams = new URLSearchParams(window.location.search);
    const initialFilter = urlParams.get('filter') || 'all';
    if (initialFilter !== 'all') {
        const btn = document.querySelector(`.noti-filter-btn[data-tab="${CSS.escape(initialFilter)}"]`);
        if (btn) filterNotifications(initialFilter, btn);
    }
});
</script>

<style>
.no-scrollbar::-webkit-scrollbar { display: none; }
.no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
</style>

<?php include '../includes/footer.php'; ?>
