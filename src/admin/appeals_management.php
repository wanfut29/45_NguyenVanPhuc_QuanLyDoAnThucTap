<?php
// admin/appeals_management.php
require_once '../includes/auth.php';
require_once '../config/db.php';

// Cho phép admin, secretary hoặc dean theo dõi khiếu nại
checkRoles(['admin', 'secretary', 'dean']);

$page_title = 'Quản lý Khiếu nại Toàn hệ thống';

// Lọc theo trạng thái (whitelist + prepared parameter)
$allowedStatuses = ['all', 'pending', 'approved', 'rejected'];
$status_filter = in_array($_GET['status'] ?? 'all', $allowedStatuses, true) ? (string)$_GET['status'] : 'all';
$where_clause = '';
$queryParams = [];
if ($status_filter !== 'all') {
    $where_clause = 'WHERE a.status = ?';
    $queryParams[] = $status_filter;
}

$appeals = fetchAll("
    SELECT a.*, u.full_name as student_name, u.username as student_code, t.title as topic_title,
           g.final_score
    FROM grade_appeals a
    JOIN users u ON a.student_id = u.id
    JOIN registrations r ON a.registration_id = r.id
    JOIN topics t ON r.topic_id = t.id
    LEFT JOIN grades g ON r.id = g.registration_id
    $where_clause
    ORDER BY a.created_at DESC
", $queryParams);

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">
    <!-- Header -->
    <header class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 pt-1">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-medium text-primary dark:text-blue-400 mb-1.5">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">gavel</span>
                <span>Thanh tra học vụ · Giải quyết khiếu nại</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Theo dõi Khiếu nại</h1>
            <p class="text-slate-500 dark:text-slate-400 mt-1 font-normal text-xs sm:text-sm mb-0">Trung tâm giám sát và hỗ trợ giải quyết phúc khảo điểm số.</p>
        </div>
        
        <div class="flex bg-white dark:bg-slate-900 p-1 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-x-auto no-scrollbar max-w-full gap-1">
            <a href="?status=all" class="px-3.5 py-2 rounded-lg text-xs font-medium transition-colors whitespace-nowrap <?= $status_filter === 'all' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' ?>">Tất cả</a>
            <a href="?status=pending" class="px-3.5 py-2 rounded-lg text-xs font-medium transition-colors whitespace-nowrap <?= $status_filter === 'pending' ? 'bg-amber-500 text-white' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' ?>">Chờ xử lý</a>
            <a href="?status=approved" class="px-3.5 py-2 rounded-lg text-xs font-medium transition-colors whitespace-nowrap <?= $status_filter === 'approved' ? 'bg-emerald-600 text-white' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' ?>">Đã duyệt</a>
            <a href="?status=rejected" class="px-3.5 py-2 rounded-lg text-xs font-medium transition-colors whitespace-nowrap <?= $status_filter === 'rejected' ? 'bg-rose-600 text-white' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' ?>">Từ chối</a>
        </div>
    </header>

    <!-- Stats Grid -->
    <div class="st-kpi-grid st-kpi-grid-4">
        <?php
        $counts = fetchAll("SELECT status, COUNT(*) as c FROM grade_appeals GROUP BY status");
        $countMap = ['pending' => 0, 'approved' => 0, 'rejected' => 0];
        foreach($counts as $c) $countMap[$c['status']] = $c['c'];
        ?>
        <div class="st-kpi-card bg-slate-900 text-white p-5 rounded-xl border border-slate-800 shadow-sm" data-kpi-card>
            <p class="text-xs font-medium text-slate-400 mb-2">Tổng số đơn</p>
            <p class="text-2xl font-semibold font-headline text-white tabular-nums m-0"><?= array_sum($countMap) ?></p>
        </div>
        <div class="st-kpi-card bg-amber-50 p-5 rounded-xl border border-amber-200 shadow-sm" data-kpi-card>
            <p class="text-xs font-medium text-amber-700 mb-2">Đang chờ</p>
            <p class="text-2xl font-semibold font-headline text-amber-700 tabular-nums m-0"><?= $countMap['pending'] ?></p>
        </div>
        <div class="st-kpi-card bg-emerald-50 p-5 rounded-xl border border-emerald-200 shadow-sm" data-kpi-card>
            <p class="text-xs font-medium text-emerald-700 mb-2">Đã chấp thuận</p>
            <p class="text-2xl font-semibold font-headline text-emerald-700 tabular-nums m-0"><?= $countMap['approved'] ?></p>
        </div>
        <div class="st-kpi-card bg-rose-50 p-5 rounded-xl border border-rose-200 shadow-sm" data-kpi-card>
            <p class="text-xs font-medium text-rose-700 mb-2">Đã từ chối</p>
            <p class="text-2xl font-semibold font-headline text-rose-700 tabular-nums m-0"><?= $countMap['rejected'] ?></p>
        </div>
    </div>

    <!-- Table -->
    <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800">
                        <th class="px-5 py-3.5 text-xs font-medium text-slate-500">Sinh viên</th>
                        <th class="px-5 py-3.5 text-xs font-medium text-slate-500">Đề tài &amp; Lý do</th>
                        <th class="px-5 py-3.5 text-xs font-medium text-slate-500 text-center">Điểm số</th>
                        <th class="px-5 py-3.5 text-xs font-medium text-slate-500 text-center">Trạng thái</th>
                        <th class="px-5 py-3.5 text-xs font-medium text-slate-500">Xử lý</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    <?php if (empty($appeals)): ?>
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-slate-500 font-normal text-sm">Không tìm thấy dữ liệu khiếu nại.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($appeals as $a): ?>
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-lg bg-slate-100 border border-slate-200 flex items-center justify-center font-semibold text-slate-600 text-xs shrink-0">
                                            <?= htmlE(strtoupper(substr($a['student_name'], 0, 1))) ?>
                                        </div>
                                        <div>
                                            <p class="text-sm font-semibold text-slate-900 mb-0"><?= htmlE($a['student_name']) ?></p>
                                            <p class="text-xs font-mono font-medium text-slate-500 tabular-nums mb-0"><?= htmlE($a['student_code']) ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-4 max-w-md">
                                    <p class="text-xs font-semibold text-slate-800 line-clamp-1 mb-1"><?= htmlE($a['topic_title']) ?></p>
                                    <p class="text-xs text-slate-500 line-clamp-2 mb-0"><?= htmlE($a['reason']) ?></p>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    <span class="text-base font-semibold font-mono text-slate-800 tabular-nums"><?= $a['final_score'] === null ? 'Chưa có' : number_format((float)$a['final_score'], 2) ?></span>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    <?php
                                    $status_map = [
                                        'pending' => ['bg-amber-50 text-amber-700 border-amber-200', 'Chờ duyệt'],
                                        'approved' => ['bg-emerald-50 text-emerald-700 border-emerald-200', 'Chấp nhận'],
                                        'rejected' => ['bg-rose-50 text-rose-700 border-rose-200', 'Từ chối']
                                    ];
                                    $s = $status_map[$a['status']] ?? $status_map['pending'];
                                    ?>
                                    <span class="px-2.5 py-0.5 rounded-md border text-xs font-medium <?= $s[0] ?>">
                                        <?= $s[1] ?>
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs font-mono text-slate-500 tabular-nums"><?= date('d/m/Y', strtotime($a['created_at'])) ?></span>
                                        <?php if ($a['status'] === 'pending' && currentRole() === 'dean'): ?>
                                            <a href="../dean/appeals.php" aria-label="Xử lý đơn khiếu nại tại cổng Trưởng khoa" title="Xử lý đơn" class="w-9 h-9 inline-flex items-center justify-center text-primary hover:bg-primary/5 rounded-lg transition-colors">
                                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">edit_square</span>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
