<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/NotificationService.php';

checkRole('student');
$user_id = currentUser();
$page_title = 'Lịch sử Thông báo';

$filter = $_GET['filter'] ?? 'all';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$where = "WHERE user_id = ?";
$params = [$user_id];

if ($filter === 'unread') {
    $where .= " AND is_read = 0";
} elseif ($filter === 'read') {
    $where .= " AND is_read = 1";
}

$total = fetchOne("SELECT COUNT(*) as c FROM notifications $where", $params)['c'];
$totalPages = ceil($total / $limit);

$notifications = fetchAll("
    SELECT * FROM notifications 
    $where 
    ORDER BY created_at DESC 
    LIMIT $limit OFFSET $offset
", $params);
?>
<!DOCTYPE html>
<html lang="vi" class="scroll-smooth">
<head>
    <?php 
    $page_title = 'Trung tâm Thông báo';
    include '../includes/student_header.php'; 
    ?>
    <style>
        .unread-dot {
            width: 8px;
            height: 8px;
            background-color: #1d4ed8;
            border-radius: 50%;
            flex-shrink: 0;
        }
        html.dark .unread-dot {
            background-color: #60a5fa;
        }
    </style>
</head>
<body class="text-slate-800 dark:text-slate-200 antialiased min-h-screen flex flex-col transition-colors duration-300">

    <!-- Navbar -->
    <?php include '../includes/student_navbar.php'; ?>

    <!-- Main Content -->
    <main class="flex-1 w-full container mx-auto px-4 sm:px-6 py-10 pb-28 md:pb-12 max-w-[1000px]">
        
        <!-- Standard Page Head -->
        <div class="st-page-head">
            <div class="space-y-1.5">
                <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400 font-medium">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">campaign</span>
                    <span>Hệ thống</span>
                    <span class="material-symbols-outlined text-[14px]" aria-hidden="true">chevron_right</span>
                    <span class="text-blue-700 dark:text-blue-400 font-semibold">Thông báo</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight m-0">Trung tâm thông báo</h1>
                <p class="text-slate-500 dark:text-slate-400 text-sm font-medium leading-relaxed max-w-xl m-0">Quản lý và xem lại toàn bộ cập nhật từ Khoa và giảng viên hướng dẫn của bạn.</p>
            </div>
            <div class="shrink-0">
                <button type="button" onclick="markAllReadHistory()" class="min-h-[44px] px-4 py-2.5 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 rounded-lg font-semibold text-xs hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors shadow-sm flex items-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">done_all</span> Đánh dấu tất cả đã đọc
                </button>
            </div>
        </div>

        <div class="space-y-6">
            <!-- Worm Segmented Filter Tabs -->
            <nav class="st-worm-tabs" data-st-worm-tabs data-worm-key="noti-filter" aria-label="Lọc thông báo">
                <a href="?filter=all" class="st-worm-tab-btn <?= $filter === 'all' ? 'is-active' : '' ?>" aria-current="<?= $filter === 'all' ? 'page' : 'false' ?>">Tất cả</a>
                <a href="?filter=unread" class="st-worm-tab-btn <?= $filter === 'unread' ? 'is-active' : '' ?>" aria-current="<?= $filter === 'unread' ? 'page' : 'false' ?>">Chưa đọc</a>
                <a href="?filter=read" class="st-worm-tab-btn <?= $filter === 'read' ? 'is-active' : '' ?>" aria-current="<?= $filter === 'read' ? 'page' : 'false' ?>">Đã đọc</a>
            </nav>

            <!-- Notification Container -->
            <div>
                <?php if (empty($notifications)): ?>
                    <div class="st-empty-dashed flex flex-col items-center justify-center py-12">
                        <div class="w-16 h-16 rounded-xl bg-white dark:bg-slate-900 flex items-center justify-center border border-slate-200 dark:border-slate-700 mb-4">
                            <span class="material-symbols-outlined text-[32px] text-slate-400 dark:text-slate-500" aria-hidden="true">notifications_paused</span>
                        </div>
                        <h4 class="text-base font-semibold text-slate-900 dark:text-slate-100 mb-1.5 m-0">Không có thông báo mới</h4>
                        <p class="text-slate-500 dark:text-slate-400 text-sm font-medium max-w-xs leading-relaxed m-0">Bạn không có thông báo nào phù hợp với bộ lọc hiện tại.</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-3">
                        <?php foreach ($notifications as $n): ?>
                            <div id="noti-row-<?= $n['id'] ?>" class="noti-item st-row-card group relative <?= !$n['is_read'] ? 'unread' : '' ?>">
                                <!-- Type Icon -->
                                <div class="w-11 h-11 rounded-lg flex items-center justify-center shrink-0 border border-slate-200 dark:border-slate-700
                                    <?= $n['type'] === 'success' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 
                                    ($n['type'] === 'warning' ? 'bg-amber-50 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300' : 
                                    ($n['type'] === 'error' ? 'bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-300' : 'bg-blue-50 text-blue-700 dark:bg-blue-950/40 dark:text-blue-400')) ?>">
                                    <span class="material-symbols-outlined text-[22px]" aria-hidden="true">
                                        <?= $n['type'] === 'success' ? 'verified' : ($n['type'] === 'warning' ? 'report' : ($n['type'] === 'error' ? 'dangerous' : 'campaign')) ?>
                                    </span>
                                </div>

                                <!-- Content -->
                                <div class="flex-1 min-w-0">
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-1.5 gap-2">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <?php if (!$n['is_read']): ?>
                                                <span class="unread-dot" aria-label="Chưa đọc"></span>
                                            <?php endif; ?>
                                            <h5 class="text-sm sm:text-base font-semibold text-slate-900 dark:text-white m-0 leading-snug group-hover:text-blue-600 transition-colors">
                                                <?= htmlE($n['title']) ?>
                                            </h5>
                                        </div>
                                        <span class="text-xs font-mono tabular-nums font-medium text-slate-500 dark:text-slate-400 whitespace-nowrap bg-slate-100 dark:bg-slate-800 px-2.5 py-1 rounded-md border border-slate-200 dark:border-slate-700 w-fit">
                                            <?= date('H:i · d/m/Y', strtotime($n['created_at'])) ?>
                                        </span>
                                    </div>
                                    <p class="text-sm font-normal text-slate-600 dark:text-slate-400 leading-relaxed mb-3 max-w-2xl">
                                        <?= htmlE($n['message']) ?>
                                    </p>
                                    
                                    <div class="flex flex-wrap items-center gap-2.5">
                                        <?php if (!empty($n['link'])): ?>
                                            <a href="<?= BASE_URL . '/' . htmlE(ltrim($n['link'], '/')) ?>" class="px-4 py-2 min-h-[44px] bg-blue-700 hover:bg-blue-600 text-white rounded-lg text-xs font-semibold transition-colors flex items-center gap-2 shadow-sm no-underline">
                                                Xem chi tiết <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_forward</span>
                                            </a>
                                        <?php endif; ?>
                                        
                                        <?php if (!$n['is_read']): ?>
                                            <button type="button" onclick="markRowRead(<?= (int)$n['id'] ?>)" class="px-4 py-2 min-h-[44px] bg-white dark:bg-slate-800 text-blue-700 dark:text-blue-400 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-semibold hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors flex items-center gap-1.5 shadow-sm cursor-pointer">
                                                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">check</span> Đánh dấu đã xem
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <!-- Delete Button -->
                                <button type="button" onclick="deleteNotiHistory(<?= (int)$n['id'] ?>)" aria-label="Xóa thông báo này" class="w-11 h-11 min-w-[44px] min-h-[44px] flex items-center justify-center text-slate-400 dark:text-slate-500 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 rounded-lg transition-colors shrink-0 cursor-pointer border-0 bg-transparent" title="Xóa thông báo">
                                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">delete</span>
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                        <div class="pt-6 flex justify-center">
                            <nav class="flex items-center gap-2" aria-label="Phân trang thông báo">
                                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                    <a href="?filter=<?= $filter ?>&page=<?= $i ?>" class="w-11 h-11 min-w-[44px] min-h-[44px] rounded-lg flex items-center justify-center font-semibold text-xs tabular-nums transition-colors no-underline <?= $page == $i ? 'bg-blue-700 text-white shadow-sm' : 'bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700 border border-slate-200 dark:border-slate-700' ?>">
                                        <?= $i ?>
                                    </a>
                                <?php endfor; ?>
                            </nav>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script>
    const NOTI_CSRF_TOKEN = <?= json_encode(\SmartThesis\Shared\Infrastructure\Security\CsrfManager::generateToken()) ?>;

    async function postNotificationAction(action, id = null) {
        const form = new URLSearchParams();
        form.set('action', action);
        if (id !== null) form.set('id', String(id));
        form.set('csrf_token', NOTI_CSRF_TOKEN);
        const resp = await fetch('../api/notifications.php', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
            body: form.toString()
        });
        return await resp.json();
    }

    async function markRowRead(id) {
        try {
            const data = await postNotificationAction('mark_read', id);
            if (data.success) {
                const row = document.getElementById(`noti-row-${id}`);
                const dot = row.querySelector('.unread-dot');
                if (dot) dot.remove();
                const btn = row.querySelector('button[onclick^="markRowRead"]');
                if (btn) {
                    btn.style.opacity = '0';
                    btn.style.transform = 'scale(0.9)';
                    setTimeout(() => btn.remove(), 300);
                }
            }
        } catch (err) {}
    }

    async function markAllReadHistory() {
        if (!confirm('Bạn có chắc muốn đánh dấu tất cả thông báo là đã xem?')) return;
        try {
            const data = await postNotificationAction('mark_all_read');
            if (data.success) {
                location.reload();
            }
        } catch (err) {}
    }

    async function deleteNotiHistory(id) {
        if (!confirm('Xóa thông báo này khỏi lịch sử?')) return;
        try {
            const data = await postNotificationAction('delete', id);
            if (data.success) {
                const row = document.getElementById(`noti-row-${id}`);
                row.style.opacity = '0';
                row.style.transform = 'translateX(50px) scale(0.95)';
                row.style.transition = 'all 0.5s cubic-bezier(0.16, 1, 0.3, 1)';
                setTimeout(() => row.remove(), 500);
            }
        } catch (err) {}
    }
    </script>

    <?php include '../includes/student_footer.php'; ?>
</body>
</html>

