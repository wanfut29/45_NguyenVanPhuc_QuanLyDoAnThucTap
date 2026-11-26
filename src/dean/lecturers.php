<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
checkRoles(['dean']);

$page_title = 'Quản lý Đội ngũ Giảng viên';
$filter = $_GET['filter'] ?? 'all';

// Logic: Lấy danh sách giảng viên kèm theo số lượng đồ án đang hướng dẫn
$query = "
    SELECT u.*, 
           (SELECT COUNT(*) FROM registrations r WHERE r.lecturer_id = u.id AND r.status = 'approved') as current_load
    FROM users u 
    WHERE u.role = 'lecturer' AND u.deleted_at IS NULL
";

if ($filter === 'overloaded') {
    $query .= " HAVING current_load >= COALESCE(NULLIF(u.max_students_quota, 0), 5)";
}

$lecturers = fetchAll($query);
$totalLecturersCount = count($lecturers);
$overloadedCount = 0;
$totalSupervisions = 0;
$totalQuotaCapacity = 0;
foreach ($lecturers as $lItem) {
    $qMax = max(1, (int)($lItem['max_students_quota'] ?? 5));
    $cLoad = (int)($lItem['current_load'] ?? 0);
    $totalSupervisions += $cLoad;
    $totalQuotaCapacity += $qMax;
    if ($cLoad >= $qMax) {
        $overloadedCount++;
    }
}
$utilizationPct = $totalQuotaCapacity > 0 ? round(($totalSupervisions / $totalQuotaCapacity) * 100, 1) : null;
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">
    <!-- Header -->
    <header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs text-primary dark:text-blue-400 font-medium mb-1">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">supervisor_account</span>
                <span>Nhân sự học thuật · Điều tiết tải trọng</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold font-headline text-slate-900 dark:text-white tracking-tight m-0">Quản lý đội ngũ giảng viên</h1>
            <p class="text-slate-500 dark:text-slate-400 mt-1 text-xs sm:text-sm font-normal max-w-2xl mb-0">Giám sát tải trọng hướng dẫn và đảm bảo chất lượng đào tạo thông qua điều tiết nhân sự.</p>
        </div>
        
        <div class="flex gap-1 p-1 bg-slate-100 dark:bg-slate-800 rounded-lg border border-slate-200 dark:border-slate-700 shrink-0">
            <a href="?filter=all" class="px-3.5 py-1.5 rounded-lg text-xs transition-colors no-underline <?= $filter === 'all' ? 'bg-white dark:bg-slate-900 text-primary font-semibold shadow-sm' : 'text-slate-600 dark:text-slate-300 font-medium hover:text-slate-900' ?>">Tất cả</a>
            <a href="?filter=overloaded" class="px-3.5 py-1.5 rounded-lg text-xs transition-colors no-underline <?= $filter === 'overloaded' ? 'bg-rose-600 text-white font-semibold shadow-sm' : 'text-slate-600 dark:text-slate-300 font-medium hover:text-slate-900' ?>">Quá tải</a>
        </div>
    </header>

    <!-- 4-Column KPI Row -->
    <div class="st-kpi-grid st-kpi-grid-4">
        <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-500">Đội ngũ giảng viên</span>
                <span class="st-kpi-icon rounded-lg bg-blue-50 text-primary"><span class="material-symbols-outlined">groups</span></span>
            </div>
            <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= (int)$totalLecturersCount ?></div>
            <p class="st-kpi-sub text-slate-500">Giảng viên trong danh sách lọc hiện tại</p>
        </div>
        <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-500">Lượt hướng dẫn</span>
                <span class="st-kpi-icon rounded-lg bg-emerald-50 text-emerald-600"><span class="material-symbols-outlined">school</span></span>
            </div>
            <div class="st-kpi-value text-emerald-600 font-headline tabular-nums"><?= (int)$totalSupervisions ?></div>
            <p class="st-kpi-sub text-slate-500">Hồ sơ đang hướng dẫn chính thức</p>
        </div>
        <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-500">Chạm / vượt định mức</span>
                <span class="st-kpi-icon rounded-lg bg-rose-50 text-rose-600"><span class="material-symbols-outlined">warning</span></span>
            </div>
            <div class="st-kpi-value text-rose-600 font-headline tabular-nums"><?= (int)$overloadedCount ?></div>
            <p class="st-kpi-sub text-slate-500">Cần ưu tiên điều phối tải trọng</p>
        </div>
        <div class="st-kpi-card bg-slate-900 text-white border border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-400">Tỷ lệ sử dụng chỉ tiêu</span>
                <span class="st-kpi-icon rounded-lg bg-white/10 text-blue-300"><span class="material-symbols-outlined">verified</span></span>
            </div>
            <div class="st-kpi-value text-white font-headline tabular-nums"><?= $utilizationPct !== null ? htmlE($utilizationPct . '%') : 'Chưa có dữ liệu' ?></div>
            <p class="st-kpi-sub text-slate-400">Tổng hạn mức định biên: <?= (int)$totalQuotaCapacity ?> SV</p>
        </div>
    </div>

    <!-- Alert for Overloaded -->
    <?php if ($filter === 'overloaded'): ?>
    <div class="bg-rose-50 border border-rose-200 p-4 sm:p-5 rounded-xl flex items-center gap-4">
        <div class="w-11 h-11 bg-rose-600 text-white rounded-lg flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-2xl">warning</span>
        </div>
        <div>
            <h2 class="text-rose-900 font-semibold text-base m-0">Phát hiện <?= count($lecturers) ?> giảng viên đang vượt định mức</h2>
            <p class="text-rose-700 text-xs sm:text-sm font-normal mt-0.5 mb-0">Vui lòng xem xét điều chuyển bớt sinh viên sang các giảng viên có tải trọng thấp hơn để đảm bảo chất lượng hướng dẫn.</p>
        </div>
    </div>
    <?php endif; ?>

    <!-- Lecturers Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
        <?php foreach ($lecturers as $l): 
            $maxLoad = max(1, (int)($l['max_students_quota'] ?? 5));
            $loadPercent = min(100, (int)round(((int)$l['current_load'] / $maxLoad) * 100));
            $isOverloaded = (int)$l['current_load'] >= $maxLoad;
            $rankLabel = trim((string)($l['academic_rank'] ?? '')) ?: 'Giảng viên';
            $deptLabel = trim((string)($l['department'] ?? '')) ?: 'Chưa phân khoa';
            $initialChar = mb_strtoupper(mb_substr(trim((string)($l['full_name'] ?? 'G')), 0, 1, 'UTF-8'), 'UTF-8');
            
            $themeKey = $isOverloaded ? 'rose' : ((int)$l['current_load'] >= max(1, (int)floor($maxLoad * 0.6)) ? 'amber' : 'emerald');
            $statusLabel = $isOverloaded ? 'Vượt định mức' : ($themeKey === 'amber' ? 'Cận định mức' : 'Ổn định');
            $themeStyles = match ($themeKey) {
                'rose' => [
                    'icon' => 'text-rose-600',
                    'badge' => 'bg-rose-50 text-rose-700 border-rose-200',
                    'pct' => 'text-rose-600',
                    'bar' => 'bg-rose-500',
                ],
                'amber' => [
                    'icon' => 'text-amber-600',
                    'badge' => 'bg-amber-50 text-amber-700 border-amber-200',
                    'pct' => 'text-amber-600',
                    'bar' => 'bg-amber-500',
                ],
                default => [
                    'icon' => 'text-emerald-600',
                    'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    'pct' => 'text-emerald-600',
                    'bar' => 'bg-emerald-500',
                ],
            };
        ?>
        <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden flex flex-col justify-between">
            <div class="p-5 sm:p-6 space-y-5">
                <!-- Top Header: Avatar & Badges -->
                <div class="flex justify-between items-start gap-3">
                    <div class="relative">
                        <div class="w-12 h-12 rounded-lg bg-slate-900 flex items-center justify-center text-white text-lg font-semibold">
                             <?= htmlE($initialChar) ?>
                        </div>
                        <div class="absolute -bottom-1 -right-1 w-6 h-6 bg-white dark:bg-slate-900 rounded-md flex items-center justify-center shadow-sm border border-slate-200 dark:border-slate-700">
                             <span class="material-symbols-outlined <?= $themeStyles['icon'] ?> text-sm"><?= $isOverloaded ? 'priority_high' : 'verified' ?></span>
                        </div>
                    </div>
                    <div class="text-right">
                        <span class="px-2.5 py-1 <?= $themeStyles['badge'] ?> rounded-md text-xs font-medium border"><?= $statusLabel ?></span>
                        <div class="mt-2">
                            <p class="text-xl font-semibold text-slate-900 dark:text-white tabular-nums mb-0"><?= (int)$l['current_load'] ?><span class="text-xs text-slate-400 ml-1 font-normal">/ <?= $maxLoad ?></span></p>
                            <p class="text-xs font-normal text-slate-500 mt-0.5 mb-0">Lượt hướng dẫn</p>
                        </div>
                    </div>
                </div>

                <!-- Lecturer Info -->
                <div>
                    <h2 class="text-lg font-semibold font-headline text-slate-900 dark:text-white leading-snug mb-1"><?= htmlE($l['full_name']) ?></h2>
                    <div class="flex items-center gap-2 text-xs">
                        <span class="font-medium text-primary"><?= htmlE($rankLabel) ?></span>
                        <span class="text-slate-300">·</span>
                        <span class="font-normal text-slate-500"><?= htmlE($deptLabel) ?></span>
                    </div>
                </div>

                <!-- Load Visualization -->
                <div class="bg-slate-50 dark:bg-slate-800/60 rounded-lg p-4 border border-slate-200/80 dark:border-slate-800 space-y-3">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-medium text-slate-500 m-0">Tải trọng hướng dẫn</p>
                        <span class="text-xs font-semibold <?= $themeStyles['pct'] ?> tabular-nums"><?= $loadPercent ?>% định mức</span>
                    </div>
                    <div class="w-full h-2 bg-slate-200 dark:bg-slate-700 rounded-md overflow-hidden">
                        <div class="h-full <?= $themeStyles['bar'] ?> rounded-md transition-all" style="width: <?= $loadPercent ?>%"></div>
                    </div>
                    <div class="grid grid-cols-2 gap-4 pt-1">
                        <div class="border-r border-slate-200 dark:border-slate-700 pr-2">
                            <p class="text-sm font-semibold text-slate-900 dark:text-white leading-none mb-1 tabular-nums"><?= (int)$l['current_load'] ?> / <?= $maxLoad ?></p>
                            <p class="text-xs font-normal text-slate-500 m-0">Sinh viên đang nhận</p>
                        </div>
                        <div class="pl-2">
                             <p class="text-sm font-semibold text-slate-900 dark:text-white leading-none mb-1"><?= htmlE($rankLabel) ?></p>
                             <p class="text-xs font-normal text-slate-500 m-0">Học hàm / học vị</p>
                        </div>
                    </div>
                </div>

                <!-- Action Hub -->
                <div class="flex gap-2.5">
                    <button type="button" onclick="viewDetails(<?= (int)$l['id'] ?>)" class="flex-1 min-h-[2.5rem] px-4 py-2 bg-slate-900 dark:bg-slate-800 text-white rounded-lg font-medium text-xs hover:bg-primary transition-colors border-none cursor-pointer">Xem chi tiết tải</button>
                    <button type="button" onclick="viewDetails(<?= (int)$l['id'] ?>)" aria-label="Xem biểu đồ tải trọng của <?= htmlE($l['full_name']) ?>" title="Xem biểu đồ tải trọng" class="w-10 h-10 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-500 rounded-lg flex items-center justify-center hover:text-primary hover:border-primary transition-colors shadow-sm shrink-0 cursor-pointer">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">analytics</span>
                    </button>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<script>
    function viewDetails(id) {
        Swal.fire({
            title: 'Chi tiết tải trọng',
            text: 'Hệ thống đang tải danh sách sinh viên đang được hướng dẫn...',
            icon: 'info',
            confirmButtonColor: '#1d4ed8',
            customClass: { popup: 'rounded-2xl' }
        });
    }
</script>

<?php include '../includes/footer.php'; ?>
