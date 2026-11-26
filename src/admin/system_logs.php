<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
checkRoles(['it_admin', 'admin']);

$page_title = 'Truy vết Hệ thống (Audit Trail)';

$where_clauses = ["1=1"];
$params = [];
if (!empty($_GET['entity_type'])) { $where_clauses[] = "l.entity_type = ?"; $params[] = $_GET['entity_type']; }
if (!empty($_GET['user_id'])) { $where_clauses[] = "l.user_id = ?"; $params[] = $_GET['user_id']; }
if (!empty($_GET['date_from'])) { $where_clauses[] = "DATE(l.created_at) >= ?"; $params[] = $_GET['date_from']; }
if (!empty($_GET['date_to'])) { $where_clauses[] = "DATE(l.created_at) <= ?"; $params[] = $_GET['date_to']; }
$where_sql = implode(' AND ', $where_clauses);

$page = max(1, (int)($_GET['page'] ?? 1));
$limit = isset($_GET['limit']) ? max(1, min(200, (int)$_GET['limit'])) : 20;
$offset = ($page - 1) * $limit;

$total_records = fetchOne("SELECT COUNT(*) as total FROM audit_logs l WHERE $where_sql", $params)['total'];
$total_pages = ceil($total_records / $limit);

$logs = fetchAll("
    SELECT l.*, u.full_name as actor_name, u.role as actor_role 
    FROM audit_logs l
    LEFT JOIN users u ON l.user_id = u.id
    WHERE $where_sql
    ORDER BY l.created_at DESC
    LIMIT $limit OFFSET $offset
", $params);

$admin_users = fetchAll("SELECT id, full_name, username FROM users WHERE role IN ('dean', 'secretary', 'lecturer', 'admin', 'it_admin')");

function renderAuditValue($value) {
    if (empty($value)) return '<p class="text-slate-400 text-xs font-mono">Null / Empty</p>';
    $decoded = json_decode($value, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
        $html = '<div class="space-y-2">';
        foreach ($decoded as $key => $val) {
            $dv = is_array($val) ? json_encode($val) : $val;
            $html .= "<div class='flex gap-2 text-xs'><span class='font-medium text-slate-400 w-16 shrink-0'>".htmlE($key)."</span><span class='font-medium text-slate-700 break-all'>".htmlE($dv)."</span></div>";
        }
        return $html . '</div>';
    }
    return '<p class="text-[11px] font-bold text-slate-700 break-all leading-relaxed">'.htmlE($value).'</p>';
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0 animate-entrance">
    <!-- Header -->
    <header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-medium text-primary mb-1.5">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">policy</span>
                <span>Giám sát an ninh · Nhật ký truy vết</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 tracking-tight font-headline m-0">Nhật ký Truy vết Hệ thống (Audit Trail)</h1>
            <p class="text-slate-500 mt-1 font-normal text-xs sm:text-sm max-w-2xl mb-0">Truy vết mọi thay đổi dữ liệu nhạy cảm với cơ chế ghi nhận bất biến.</p>
        </div>
        <div class="st-kpi-card bg-slate-900 text-white px-4 py-3 rounded-xl border border-slate-800 shadow-sm flex items-center gap-3 shrink-0" data-kpi-card>
            <div class="w-10 h-10 rounded-lg bg-white/10 text-blue-300 flex items-center justify-center">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">analytics</span>
            </div>
            <div>
                <p class="text-xs font-medium text-slate-400 leading-none mb-1">Dữ liệu truy vết</p>
                <p class="text-lg font-mono font-semibold text-white leading-none font-headline tabular-nums mb-0"><?= number_format((int)$total_records) ?> bản ghi</p>
            </div>
        </div>
    </header>

    <!-- Filter Bento -->
    <div class="bg-white p-4 sm:p-5 rounded-xl border border-slate-200 shadow-sm">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-4 lg:grid-cols-5 gap-4 items-end m-0">
            <div class="space-y-1.5">
                <label for="slog-entity-type" class="block text-xs font-medium text-slate-600">Bảng dữ liệu</label>
                <select id="slog-entity-type" name="entity_type" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3.5 py-2.5 text-sm font-medium outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary transition-colors">
                    <option value="">-- Tất cả --</option>
                    <option value="users" <?= ($_GET['entity_type'] ?? '') == 'users' ? 'selected' : '' ?>>Người dùng</option>
                    <option value="registrations" <?= ($_GET['entity_type'] ?? '') == 'registrations' ? 'selected' : '' ?>>Đăng ký</option>
                    <option value="topics" <?= ($_GET['entity_type'] ?? '') == 'topics' ? 'selected' : '' ?>>Đề tài</option>
                </select>
            </div>
            <div class="space-y-1.5">
                <label for="slog-user-id" class="block text-xs font-medium text-slate-600">Người thực hiện</label>
                <select id="slog-user-id" name="user_id" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3.5 py-2.5 text-sm font-medium outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary transition-colors">
                    <option value="">-- Tất cả --</option>
                    <?php foreach($admin_users as $u): ?>
                        <option value="<?= $u['id'] ?>" <?= ($_GET['user_id'] ?? '') == $u['id'] ? 'selected' : '' ?>><?= htmlE($u['full_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="space-y-1.5">
                <label for="slog-date-from" class="block text-xs font-medium text-slate-600">Từ ngày</label>
                <input id="slog-date-from" type="date" name="date_from" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3.5 py-2.5 text-sm font-mono font-medium outline-none focus:border-primary" value="<?= htmlE($_GET['date_from'] ?? '') ?>">
            </div>
            <div class="space-y-1.5">
                <label for="slog-date-to" class="block text-xs font-medium text-slate-600">Đến ngày</label>
                <input id="slog-date-to" type="date" name="date_to" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3.5 py-2.5 text-sm font-mono font-medium outline-none focus:border-primary" value="<?= htmlE($_GET['date_to'] ?? '') ?>">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 min-h-[44px] bg-slate-900 hover:bg-primary text-white font-medium text-xs py-2.5 px-4 rounded-lg transition-colors shadow-sm flex items-center justify-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">search</span> Lọc
                </button>
                <a href="system_logs.php" aria-label="Đặt lại bộ lọc nhật ký" title="Đặt lại bộ lọc" class="w-10 h-10 bg-slate-100 border border-slate-200 text-slate-600 rounded-lg hover:bg-slate-200 transition-colors flex items-center justify-center shrink-0"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">restart_alt</span></a>
            </div>
        </form>
    </div>

    <!-- Log Feed -->
    <div class="space-y-4">
        <?php foreach ($logs as $idx => $log): 
            $styles = [
                'login' => ['cl' => 'bg-blue-50 text-blue-700 border-blue-200', 'ic' => 'login'],
                'delete' => ['cl' => 'bg-rose-50 text-rose-700 border-rose-200', 'ic' => 'delete_sweep'],
                'update' => ['cl' => 'bg-amber-50 text-amber-800 border-amber-200', 'ic' => 'edit_square'],
                'add' => ['cl' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'ic' => 'add_circle'],
                'insert' => ['cl' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'ic' => 'add_circle']
            ];
            $action_lower = strtolower($log['action'] ?? '');
            $st = ['cl' => 'bg-slate-100 text-slate-700 border-slate-200', 'ic' => 'database'];
            foreach($styles as $k => $v) if(str_contains($action_lower, $k)) { $st = $v; break; }
        ?>
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-center gap-3.5">
                        <div class="w-10 h-10 rounded-lg bg-white border border-slate-200 flex items-center justify-center text-slate-600 shrink-0">
                            <span class="material-symbols-outlined text-[20px]" aria-hidden="true"><?= $log['actor_role'] === 'it_admin' ? 'terminal' : 'person_check' ?></span>
                        </div>
                        <div>
                            <h2 class="text-sm font-semibold text-slate-900 leading-none mb-1.5 m-0">
                                <?= htmlE($log['actor_name'] ?: 'System Process') ?>
                                <span class="ml-1.5 text-[11px] font-mono font-medium px-2 py-0.5 bg-white rounded-md border border-slate-200 text-slate-600"><?= htmlE($log['actor_role'] ?: 'SYSTEM') ?></span>
                            </h2>
                            <div class="flex flex-wrap items-center gap-3 text-xs font-mono text-slate-500 tabular-nums">
                                <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[14px]" aria-hidden="true">calendar_today</span> <?= date('d/m/Y H:i:s', strtotime($log['created_at'])) ?></span>
                                <span class="w-1 h-1 rounded-full bg-slate-300"></span>
                                <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[14px]" aria-hidden="true">lan</span> <?= htmlE($log['ip_address']) ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <div class="px-2.5 py-1 rounded-md border <?= $st['cl'] ?> flex items-center gap-1.5 font-medium text-xs">
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true"><?= $st['ic'] ?></span> <?= htmlE($log['action']) ?>
                        </div>
                        <div class="px-2.5 py-1 rounded-md bg-white border border-slate-200 text-slate-600 font-mono font-medium text-xs tabular-nums">
                            #<?= $log['entity_id'] ?> <span class="text-slate-400 ml-1"><?= htmlE($log['entity_type']) ?></span>
                        </div>
                    </div>
                </div>
                <div class="p-5">
                    <div class="grid grid-cols-1 <?= (!empty($log['old_value']) && !empty($log['new_value'])) ? 'lg:grid-cols-2' : '' ?> gap-5 relative">
                        <?php if (!empty($log['old_value']) && !empty($log['new_value'])): ?>
                            <div class="hidden lg:flex absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-white border border-slate-200 shadow-sm z-10 items-center justify-center">
                                <span class="material-symbols-outlined text-slate-400 text-[16px]" aria-hidden="true">arrow_forward</span>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($log['old_value'])): ?>
                            <div class="p-4 bg-rose-50/50 rounded-xl border border-rose-200/70">
                                <div class="text-xs font-medium text-rose-700 mb-3 flex items-center gap-2"><span class="w-2 h-2 rounded-full bg-rose-500"></span> Trạng thái cũ</div>
                                <?= renderAuditValue($log['old_value']) ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($log['new_value'])): ?>
                            <div class="p-4 bg-emerald-50/40 rounded-xl border border-emerald-200/70">
                                <div class="text-xs font-medium text-emerald-700 mb-3 flex items-center gap-2"><span class="w-2 h-2 rounded-full bg-emerald-500"></span> Trạng thái mới</div>
                                <?= renderAuditValue($log['new_value']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>

        <?php if (empty($logs)): ?>
            <div class="py-14 text-center bg-white rounded-xl border border-dashed border-slate-200 shadow-sm">
                <span class="material-symbols-outlined text-4xl text-slate-300 mb-2 block" aria-hidden="true">search_off</span>
                <p class="text-slate-600 font-semibold text-sm mb-0">Không có dữ liệu truy vết</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex justify-between items-center">
            <span class="text-xs font-medium text-slate-500 tabular-nums">Trang <?= $page ?> / <?= $total_pages ?></span>
            <div class="flex gap-2">
                <?php if ($page > 1): ?>
                    <a href="?<?= htmlE(http_build_query(array_merge($_GET, ['page' => $page - 1]))) ?>" class="px-4 py-2 bg-slate-50 border border-slate-200 text-slate-700 rounded-lg font-medium text-xs hover:bg-slate-100 transition-colors">Trước</a>
                <?php endif; ?>
                <?php if ($page < $total_pages): ?>
                    <a href="?<?= htmlE(http_build_query(array_merge($_GET, ['page' => $page + 1]))) ?>" class="px-4 py-2 bg-slate-900 hover:bg-primary text-white rounded-lg font-medium text-xs shadow-sm transition-colors">Tiếp theo</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<style>
    .animate-entrance { animation: entrance 0.18s cubic-bezier(0.22, 1, 0.36, 1) forwards; }
    @keyframes entrance { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
</style>

<?php include '../includes/footer.php'; ?>
