<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/NotificationService.php';

checkRole('enterprise');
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

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<?php
$unreadNotiCount = (int)(fetchOne("SELECT COUNT(*) as c FROM notifications WHERE user_id = ? AND is_read = 0", [$user_id])['c'] ?? 0);
$readNotiCount = (int)(fetchOne("SELECT COUNT(*) as c FROM notifications WHERE user_id = ? AND is_read = 1", [$user_id])['c'] ?? 0);
$totalAllNotiCount = $unreadNotiCount + $readNotiCount;
?>
<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">
    <header class="flex flex-col md:items-end justify-between gap-4 pt-1 md:flex-row">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-medium text-blue-700 dark:text-blue-400 mb-1.5">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">notifications_active</span>
                <span>Trung tâm thông báo doanh nghiệp</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Thông báo doanh nghiệp</h1>
            <p class="text-slate-600 dark:text-slate-400 mt-1 text-xs sm:text-sm font-normal mb-0">Toàn bộ cập nhật về tuyển dụng, thực tập và hệ thống.</p>
        </div>
        <div class="flex gap-2.5 shrink-0">
            <button type="button" onclick="markAllReadHistory()" class="min-h-[2.5rem] px-4 py-2 bg-slate-900 hover:bg-blue-700 text-white rounded-lg font-medium text-xs transition-colors shadow-sm flex items-center gap-2 border-none cursor-pointer">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">done_all</span> Đánh dấu đã đọc tất cả
            </button>
        </div>
    </header>

    <div class="st-kpi-grid st-kpi-grid-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="st-kpi-card bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Tổng thông báo</span>
                <span class="st-kpi-icon bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400">
                    <span class="material-symbols-outlined" aria-hidden="true">mail</span>
                </span>
            </div>
            <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= (int)$totalAllNotiCount ?></div>
            <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Toàn bộ thông báo hệ thống</p>
        </div>

        <div class="st-kpi-card bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Đã đọc</span>
                <span class="st-kpi-icon bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400">
                    <span class="material-symbols-outlined" aria-hidden="true">mark_email_read</span>
                </span>
            </div>
            <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= (int)$readNotiCount ?></div>
            <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Thông báo đã xác nhận xem</p>
        </div>

        <div class="st-kpi-card bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Trang hiện tại</span>
                <span class="st-kpi-icon bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400">
                    <span class="material-symbols-outlined" aria-hidden="true">filter_list</span>
                </span>
            </div>
            <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= count($notifications) ?></div>
            <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Bản ghi hiển thị theo bộ lọc</p>
        </div>

        <div class="st-kpi-card bg-slate-900 text-white border border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-400">Chưa đọc</span>
                <span class="st-kpi-icon bg-white/10 text-blue-400">
                    <span class="material-symbols-outlined" aria-hidden="true">notifications_unread</span>
                </span>
            </div>
            <div class="st-kpi-value text-white font-headline tabular-nums"><?= (int)$unreadNotiCount ?></div>
            <p class="st-kpi-sub text-slate-400">Thông báo mới cần xử lý</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6">
        <!-- Filters -->
        <div class="flex flex-wrap items-center gap-1.5 bg-slate-100 dark:bg-slate-800 p-1.5 rounded-xl w-fit max-w-full border border-slate-200 dark:border-slate-700">
            <a href="?filter=all" class="min-h-[2.5rem] inline-flex items-center px-4 py-2 rounded-lg text-xs font-medium transition-colors no-underline <?= $filter === 'all' ? 'bg-white dark:bg-slate-900 text-blue-700 dark:text-blue-400 shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900' ?>">Tất cả</a>
            <a href="?filter=unread" class="min-h-[2.5rem] inline-flex items-center px-4 py-2 rounded-lg text-xs font-medium transition-colors no-underline <?= $filter === 'unread' ? 'bg-white dark:bg-slate-900 text-blue-700 dark:text-blue-400 shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900' ?>">Chưa đọc</a>
            <a href="?filter=read" class="min-h-[2.5rem] inline-flex items-center px-4 py-2 rounded-lg text-xs font-medium transition-colors no-underline <?= $filter === 'read' ? 'bg-white dark:bg-slate-900 text-blue-700 dark:text-blue-400 shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900' ?>">Đã đọc</a>
        </div>

        <!-- Notification List -->
        <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden min-h-[400px] flex flex-col">
            <?php if (empty($notifications)): ?>
                <div class="flex-1 flex flex-col items-center justify-center p-16 text-center">
                    <div class="w-16 h-16 rounded-xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center mb-4 border border-slate-200 dark:border-slate-700">
                        <span class="material-symbols-outlined text-4xl text-slate-400" aria-hidden="true">notifications_paused</span>
                    </div>
                    <h2 class="text-lg font-semibold text-slate-900 dark:text-white mb-1">Hộp thư đang trống</h2>
                    <p class="text-slate-500 dark:text-slate-400 max-w-xs text-sm font-normal">Hiện tại bạn không có thông báo nào mới.</p>
                </div>
            <?php else: ?>
                <div class="divide-y divide-slate-200 dark:divide-slate-800">
                    <?php foreach ($notifications as $n): ?>
                        <div id="noti-row-<?= $n['id'] ?>" class="p-6 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors flex items-start gap-4 relative <?= !$n['is_read'] ? 'bg-blue-50/40 dark:bg-blue-950/20' : '' ?>">
                            <div class="w-11 h-11 rounded-lg flex items-center justify-center shrink-0 border border-slate-200 dark:border-slate-700
                                <?= $n['type'] === 'success' ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400' :
                                ($n['type'] === 'warning' ? 'bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400' :
                                ($n['type'] === 'error' ? 'bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-400' : 'bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400')) ?>">
                                <span class="material-symbols-outlined text-[22px]" aria-hidden="true">
                                    <?= $n['type'] === 'success' ? 'verified' : ($n['type'] === 'warning' ? 'report' : ($n['type'] === 'error' ? 'dangerous' : 'campaign')) ?>
                                </span>
                            </div>
                            <div class="flex-1 min-w-0 pr-12">
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                                    <h2 class="text-base font-semibold text-slate-900 dark:text-white m-0 line-clamp-1"><?= htmlE($n['title']) ?></h2>
                                    <span class="text-xs font-mono tabular-nums text-slate-500 dark:text-slate-400 whitespace-nowrap bg-white dark:bg-slate-800 px-2.5 py-1 rounded-md border border-slate-200 dark:border-slate-700"><?= date('H:i · d/m/Y', strtotime($n['created_at'])) ?></span>
                                </div>
                                <p class="text-sm font-normal text-slate-600 dark:text-slate-300 leading-relaxed mb-4"><?= htmlE($n['message']) ?></p>

                                <div class="flex flex-wrap items-center gap-3">
                                    <?php if (!empty($n['link'])): ?>
                                        <a href="<?= BASE_URL . '/' . htmlE(ltrim($n['link'], '/')) ?>" class="min-h-[2.5rem] inline-flex items-center text-xs font-medium text-blue-700 dark:text-blue-400 hover:underline gap-1.5 no-underline">
                                            Xem chi tiết nghiệp vụ <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_outward</span>
                                        </a>
                                    <?php endif; ?>

                                    <?php if (!$n['is_read']): ?>
                                        <button type="button" onclick="markRowRead(<?= (int)$n['id'] ?>)" class="min-h-[2.5rem] text-xs font-medium text-emerald-700 dark:text-emerald-400 hover:bg-emerald-100 bg-emerald-50 dark:bg-emerald-950/40 px-3.5 py-1.5 rounded-lg border border-emerald-200 dark:border-emerald-800 transition-colors flex items-center gap-1.5">
                                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">done</span> Đã xem
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <button type="button" onclick="deleteNotiHistory(<?= (int)$n['id'] ?>)" aria-label="Xóa thông báo: <?= htmlE($n['title']) ?>" class="w-10 min-h-[2.5rem] absolute right-4 bottom-4 p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors flex items-center justify-center" title="Xóa thông báo">
                                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">delete</span>
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <div class="p-6 border-t border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800 flex justify-center">
                        <nav class="flex items-center gap-2">
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <a href="?filter=<?= $filter ?>&page=<?= $i ?>" class="w-10 h-10 rounded-lg flex items-center justify-center font-mono font-medium text-xs transition-colors no-underline <?= $page == $i ? 'bg-blue-700 text-white shadow-sm' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:bg-slate-100 border border-slate-200 dark:border-slate-700' ?>">
                                    <?= $i ?>
                                </a>
                            <?php endfor; ?>
                        </nav>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
const NOTI_CSRF_TOKEN = <?= json_encode(\SmartThesis\Shared\Infrastructure\Security\CsrfManager::generateToken()) ?>;

async function postNotificationAction(action, id = null) {
    const form = new URLSearchParams();
    form.set('action', action);
    if (id !== null) form.set('id', String(id));
    form.set('csrf_token', NOTI_CSRF_TOKEN);
    const resp = await fetch(`<?= BASE_URL ?>/api/notifications.php`, {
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
            row.classList.remove('bg-primary/[0.02]');
            const btn = row.querySelector('button[onclick^="markRowRead"]');
            if (btn) btn.remove();
            if (window.notiManager) window.notiManager.fetchData();
        }
    } catch (err) {}
}

async function markAllReadHistory() {
    Swal.fire({
        title: 'Xác nhận',
        text: 'Đánh dấu tất cả thông báo là đã xem?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#004ac6',
        confirmButtonText: 'Đồng ý',
        cancelButtonText: 'Hủy'
    }).then(async (result) => {
        if (result.isConfirmed) {
            try {
                const data = await postNotificationAction('mark_all_read');
                if (data.success) {
                    location.reload();
                }
            } catch (err) {}
        }
    });
}

async function deleteNotiHistory(id) {
    Swal.fire({
        title: 'Xóa thông báo?',
        text: 'Hành động này không thể hoàn tác.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        confirmButtonText: 'Xóa ngay',
        cancelButtonText: 'Hủy'
    }).then(async (result) => {
        if (result.isConfirmed) {
            try {
                const data = await postNotificationAction('delete', id);
                if (data.success) {
                    const row = document.getElementById(`noti-row-${id}`);
                    row.style.opacity = '0';
                    row.style.transform = 'translateX(50px)';
                    setTimeout(() => row.remove(), 300);
                    if (window.notiManager) window.notiManager.fetchData();
                }
            } catch (err) {}
        }
    });
}
</script>

<?php include '../includes/footer.php'; ?>
