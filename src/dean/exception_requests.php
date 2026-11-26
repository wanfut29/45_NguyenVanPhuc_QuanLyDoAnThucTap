<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/NotificationService.php';

checkRole('dean');

use SmartThesis\Shared\Infrastructure\Security\CsrfManager;
$page_title = 'Xử lý Nhanh Đặc cách';

// Xử lý Phê duyệt/Từ chối
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        setFlash('error', 'Lỗi bảo mật: Token CSRF không hợp lệ hoặc đã hết hạn.');
        redirect('exception_requests.php');
    }
    $req_id = (int)($_POST['request_id'] ?? 0);
    $action = (string)($_POST['action'] ?? '');
    
    if (in_array($action, ['approve', 'reject'], true) && $req_id > 0) {
        $result = \SmartThesis\Modules\Academic\Presentation\AcademicBridge::resolveExceptionRequest(
            $req_id,
            $action,
            currentUser(),
            [$_SESSION['role'] ?? 'dean']
        );

        if ($result->isSuccess()) {
            $data = (array)$result->getData();
            $studentId = (int)($data['student_id'] ?? 0);
            if ($action === 'approve') {
                NotificationService::send(
                    $studentId, 
                    'success', 
                    'Đơn Đặc cách đã được Duyệt', 
                    'Trưởng Khoa đã cấp quyền đăng ký Đồ án Tốt nghiệp cho bạn. Hãy vào Kiểm tra Kho Đề tài.', 
                    'student/topics.php', 
                    true
                );
                setFlash('success', 'Đã duyệt đơn và cấp quyền ĐATN thành công.');
            } else {
                NotificationService::send(
                    $studentId, 
                    'error', 
                    'Đơn Đặc cách Bị Từ Chối', 
                    'Lãnh đạo Khoa đã xem qua minh chứng của bạn và không thể đặc cách tại thời điểm này.', 
                    'student/topics.php', 
                    true
                );
                setFlash('success', 'Đã từ chối đơn đặc cách của sinh viên.');
            }
        } else {
            setFlash('error', $result->getMessage());
        }
    }
    redirect('exception_requests.php');
}

// Thống kê nhanh
$quick_stats = fetchOne("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected
    FROM exception_requests
") ?: ['total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0];
$excResolvedPct = (int)($quick_stats['total'] ?? 0) > 0
    ? round((((int)($quick_stats['approved'] ?? 0) + (int)($quick_stats['rejected'] ?? 0)) / (int)$quick_stats['total']) * 100, 1)
    : null;

// Bộ lọc & Tìm kiếm
$filter_status = $_GET['status'] ?? 'all';
$search = $_GET['search'] ?? '';

$where = "WHERE 1=1";
$params = [];
if ($filter_status !== 'all') {
    $where .= " AND r.status = ?";
    $params[] = $filter_status;
}
if (!empty($search)) {
    $where .= " AND (u.full_name LIKE ? OR u.username LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Phân trang
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 9;
$offset = ($page - 1) * $limit;

$total_filtered = fetchOne("SELECT COUNT(*) as total FROM exception_requests r JOIN users u ON r.student_id = u.id $where", $params)['total'];
$total_pages = ceil($total_filtered / $limit);

$requests = fetchAll("
    SELECT r.*, u.full_name, u.username, u.gpa, u.credits_accumulated as credits 
    FROM exception_requests r 
    JOIN users u ON r.student_id = u.id 
    $where
    ORDER BY r.status = 'pending' DESC, r.created_at DESC
    LIMIT $limit OFFSET $offset
", $params);

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">
<!-- Header Section -->
<header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1 border-b border-slate-200 dark:border-slate-800 pb-4">
    <div class="min-w-0">
        <div class="flex items-center gap-2 text-xs font-medium text-primary dark:text-blue-400 mb-1">
            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">verified_user</span>
            <span>Hành chính học vụ · Xét duyệt đặc cách</span>
        </div>
        <h1 class="text-2xl sm:text-3xl font-semibold font-headline text-slate-900 dark:text-white tracking-tight m-0">Phê duyệt ngoại lệ</h1>
        <p class="text-slate-500 dark:text-slate-400 text-xs sm:text-sm font-normal mt-1 max-w-2xl mb-0">Quản lý và cấp quyền làm Đồ án Tốt nghiệp cho các sinh viên có hồ sơ đặc biệt (NCKH, thi đấu quốc tế) nhưng chưa đủ điều kiện chuẩn.</p>
    </div>
</header>

<!-- 4-Column KPI Row -->
<div class="st-kpi-grid st-kpi-grid-4">
    <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
        <div class="st-kpi-head">
            <span class="st-kpi-label text-xs font-medium text-slate-500">Tổng đơn đặc cách</span>
            <span class="st-kpi-icon rounded-lg bg-blue-50 text-primary"><span class="material-symbols-outlined">description</span></span>
        </div>
        <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= (int)($quick_stats['total'] ?? 0) ?></div>
        <p class="st-kpi-sub text-slate-500">Hồ sơ xin xét ngoại lệ tín chỉ</p>
    </div>
    <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
        <div class="st-kpi-head">
            <span class="st-kpi-label text-xs font-medium text-slate-500">Đang chờ xét</span>
            <span class="st-kpi-icon rounded-lg bg-amber-50 text-amber-600"><span class="material-symbols-outlined">pending_actions</span></span>
        </div>
        <div class="st-kpi-value text-amber-600 font-headline tabular-nums"><?= (int)($quick_stats['pending'] ?? 0) ?></div>
        <p class="st-kpi-sub text-slate-500">Hồ sơ đang chờ Trưởng khoa duyệt</p>
    </div>
    <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
        <div class="st-kpi-head">
            <span class="st-kpi-label text-xs font-medium text-slate-500">Đã phê duyệt</span>
            <span class="st-kpi-icon rounded-lg bg-emerald-50 text-emerald-600"><span class="material-symbols-outlined">verified</span></span>
        </div>
        <div class="st-kpi-value text-emerald-600 font-headline tabular-nums"><?= (int)($quick_stats['approved'] ?? 0) ?></div>
        <p class="st-kpi-sub text-slate-500">Đã cấp quyền đăng ký đề tài</p>
    </div>
    <div class="st-kpi-card bg-slate-900 text-white border border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
        <div class="st-kpi-head">
            <span class="st-kpi-label text-xs font-medium text-slate-400">Tỷ lệ xử lý</span>
            <span class="st-kpi-icon rounded-lg bg-white/10 text-blue-300"><span class="material-symbols-outlined">task_alt</span></span>
        </div>
        <div class="st-kpi-value text-white font-headline tabular-nums"><?= $excResolvedPct !== null ? htmlE($excResolvedPct . '%') : 'Chưa có dữ liệu' ?></div>
        <p class="st-kpi-sub text-slate-400">Từ chối: <?= (int)($quick_stats['rejected'] ?? 0) ?> hồ sơ</p>
    </div>
</div>

<!-- Filters & Search -->
<div class="bg-white dark:bg-slate-900 rounded-xl p-3 sm:p-4 border border-slate-200 dark:border-slate-800 shadow-sm mb-6 flex flex-col md:flex-row flex-wrap gap-3 items-stretch md:items-center justify-between">
    <div class="flex flex-wrap items-center gap-1 p-1 bg-slate-100 dark:bg-slate-800 rounded-lg border border-slate-200/80 dark:border-slate-700 w-full md:w-auto">
        <?php $statuses = ['all' => 'Tất cả', 'pending' => 'Chờ duyệt', 'approved' => 'Đã duyệt', 'rejected' => 'Từ chối']; ?>
        <?php foreach ($statuses as $val => $label): ?>
            <a href="?status=<?= $val ?>&search=<?= htmlE(urlencode($search)) ?>" 
               class="px-3.5 py-2 inline-flex items-center rounded-lg text-xs transition-colors whitespace-nowrap no-underline <?= $filter_status === $val ? 'bg-white dark:bg-slate-900 text-primary font-semibold shadow-sm' : 'text-slate-600 dark:text-slate-300 font-medium hover:text-slate-900' ?>">
                <?= $label ?>
            </a>
        <?php endforeach; ?>
    </div>

    <form method="GET" class="relative w-full md:w-80">
        <input type="hidden" name="status" value="<?= htmlE($filter_status) ?>">
        <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-[18px]" aria-hidden="true">search</span>
        <input type="text" name="search" value="<?= htmlE($search) ?>" aria-label="Tìm kiếm yêu cầu ngoại lệ theo tên hoặc MSSV" placeholder="Tìm tên sinh viên, MSSV..." 
               class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg pl-10 pr-4 py-2 text-xs sm:text-sm font-medium focus:ring-2 focus:ring-blue-500/20 focus:border-primary transition-colors outline-none">
    </form>
</div>

<!-- Content Grid -->
<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
    <?php if (empty($requests)): ?>
        <div class="col-span-full py-16 flex flex-col items-center justify-center bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800">
            <div class="w-16 h-16 rounded-xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center mb-4">
                <span class="material-symbols-outlined text-3xl text-slate-400" aria-hidden="true">drafts</span>
            </div>
            <h2 class="text-base font-semibold text-slate-900 dark:text-white mb-1">Không tìm thấy yêu cầu nào</h2>
            <p class="text-xs text-slate-500 m-0">Vui lòng thử lại với từ khóa hoặc bộ lọc khác.</p>
        </div>
    <?php else: ?>
        <?php foreach ($requests as $r): ?>
            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden flex flex-col">
                <!-- Card Header -->
                <div class="p-5 pb-3 relative">
                    <!-- Status Badge -->
                    <div class="absolute right-4 top-4">
                        <?php if ($r['status'] == 'pending'): ?>
                            <span class="flex items-center gap-1.5 px-2.5 py-1 bg-amber-50 text-amber-700 text-xs font-medium rounded-md border border-amber-200">
                                <span class="w-1.5 h-1.5 rounded-md bg-amber-500"></span> Chờ duyệt
                            </span>
                        <?php elseif ($r['status'] == 'approved'): ?>
                            <span class="flex items-center gap-1.5 px-2.5 py-1 bg-emerald-50 text-emerald-700 text-xs font-medium rounded-md border border-emerald-200">
                                <span class="material-symbols-outlined text-[13px]">verified</span> Đã duyệt
                            </span>
                        <?php else: ?>
                            <span class="flex items-center gap-1.5 px-2.5 py-1 bg-rose-50 text-rose-700 text-xs font-medium rounded-md border border-rose-200">
                                <span class="material-symbols-outlined text-[13px]">cancel</span> Từ chối
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="flex items-center gap-3 mb-4 pr-20">
                        <div class="w-11 h-11 rounded-lg bg-slate-900 text-white flex items-center justify-center text-base font-semibold shrink-0">
                            <?= htmlE(mb_strtoupper(mb_substr(trim((string)($r['full_name'] ?? 'S')), 0, 1, 'UTF-8'), 'UTF-8')) ?>
                        </div>
                        <div class="min-w-0">
                            <h2 class="text-base font-semibold text-slate-900 dark:text-white leading-tight m-0 truncate"><?= htmlE($r['full_name']) ?></h2>
                            <p class="text-xs font-medium text-slate-500 mt-0.5 mb-0">MSSV: <span class="font-mono text-primary"><?= htmlE($r['username']) ?></span></p>
                        </div>
                    </div>

                    <!-- Mini Stats Grid -->
                    <div class="grid grid-cols-2 gap-2.5">
                        <div class="bg-slate-50 dark:bg-slate-800/60 p-3 rounded-lg border border-slate-200/80 dark:border-slate-800">
                            <p class="text-xs font-medium text-slate-500 mb-0.5">GPA hiện tại</p>
                            <p class="text-sm font-semibold text-slate-900 dark:text-white tabular-nums mb-0"><?= $r['gpa'] !== null ? number_format((float)$r['gpa'], 2) . ' <span class="text-xs text-slate-400 font-normal">/ 4.0</span>' : 'Chưa có dữ liệu' ?></p>
                        </div>
                        <div class="bg-slate-50 dark:bg-slate-800/60 p-3 rounded-lg border border-slate-200/80 dark:border-slate-800">
                            <p class="text-xs font-medium text-slate-500 mb-0.5">Tín chỉ tích lũy</p>
                            <p class="text-sm font-semibold text-slate-900 dark:text-white tabular-nums mb-0"><?= $r['credits'] !== null ? (int)$r['credits'] . ' <span class="text-xs text-slate-400 font-normal">TC</span>' : 'Chưa có dữ liệu' ?></p>
                        </div>
                    </div>
                </div>

                <!-- Card Body -->
                <div class="p-5 pt-2 flex-1 flex flex-col">
                    <div class="bg-slate-50 dark:bg-slate-800/50 rounded-lg p-3.5 border border-slate-200/80 dark:border-slate-800 mb-4 flex-1">
                        <div class="flex items-center gap-1.5 mb-1.5">
                            <span class="material-symbols-outlined text-amber-500 text-[16px]">campaign</span>
                            <span class="text-xs font-medium text-slate-600 dark:text-slate-300">Lý do &amp; nguyện vọng</span>
                        </div>
                        <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed line-clamp-4 mb-0">
                            <?= htmlE($r['reason']) ?>
                        </p>
                    </div>

                    <!-- Proof File Link -->
                    <?php if (!empty($r['proof_file'])): ?>
                    <a href="<?= htmlE($r['proof_file']) ?>" target="_blank" 
                       class="flex items-center justify-between p-3 bg-blue-50/60 hover:bg-blue-50 rounded-lg border border-blue-200 text-primary transition-colors mb-4 no-underline">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-lg bg-white flex items-center justify-center border border-blue-200 shrink-0">
                                <span class="material-symbols-outlined text-primary text-[18px]">attach_file</span>
                            </div>
                            <div>
                                <p class="text-xs font-medium leading-none mb-0.5">Tài liệu đính kèm</p>
                                <p class="text-xs text-slate-600 truncate max-w-[160px] mb-0">Minh chứng đặc cách.pdf</p>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[18px]">open_in_new</span>
                    </a>
                    <?php endif; ?>

                    <!-- Action Buttons -->
                    <?php if ($r['status'] == 'pending'): ?>
                        <div class="flex gap-2.5 mt-auto">
                            <form method="POST" class="flex-1" onsubmit="return confirm('Xác nhận TỪ CHỐI hồ sơ này?');">
                                            <?= CsrfManager::getFieldHtml() ?>
                                <input type="hidden" name="action" value="reject">
                                <input type="hidden" name="request_id" value="<?= $r['id'] ?>">
                                <button type="submit" class="w-full py-2 min-h-[2.5rem] bg-white hover:bg-rose-50 text-rose-600 border border-rose-200 text-xs font-medium rounded-lg transition-colors cursor-pointer">
                                    Từ chối
                                </button>
                            </form>
                            <form method="POST" class="flex-[1.5]" onsubmit="return confirm('Xác nhận CẤP QUYỀN ĐATN cho sinh viên này?');">
                                            <?= CsrfManager::getFieldHtml() ?>
                                <input type="hidden" name="action" value="approve">
                                <input type="hidden" name="request_id" value="<?= $r['id'] ?>">
                                <button type="submit" class="w-full py-2 min-h-[2.5rem] bg-primary hover:bg-blue-700 text-white text-xs font-medium rounded-lg shadow-sm transition-colors flex items-center justify-center gap-1.5 border-none cursor-pointer">
                                    <span class="material-symbols-outlined text-[17px]" aria-hidden="true">draw</span> Phê duyệt
                                </button>
                            </form>
                        </div>
                    <?php else: ?>
                        <div class="mt-auto pt-3 border-t border-slate-100 dark:border-slate-800 text-center flex items-center justify-center gap-2 text-slate-500">
                            <span class="material-symbols-outlined text-slate-400 text-[16px]">task_alt</span>
                            <p class="text-xs font-medium m-0">Đã xử lý lúc <span class="font-mono tabular-nums"><?= date('H:i · d/m/Y', strtotime($r['created_at'])) ?></span></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Pagination -->
<?php if ($total_pages > 1): ?>
<div class="flex items-center justify-center gap-2 mt-8 mb-6">
    <?php if ($page > 1): ?>
        <a href="?page=<?= $page - 1 ?>&status=<?= $filter_status ?>&search=<?= htmlE(urlencode($search)) ?>" aria-label="Trang trước" class="w-9 h-9 rounded-lg flex items-center justify-center bg-white border border-slate-200 text-slate-600 hover:text-primary hover:border-primary transition-colors no-underline">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">chevron_left</span>
        </a>
    <?php endif; ?>

    <?php for ($i = max(1, $page-2); $i <= min($total_pages, $page+2); $i++): ?>
        <a href="?page=<?= $i ?>&status=<?= $filter_status ?>&search=<?= htmlE(urlencode($search)) ?>" 
           class="w-9 h-9 rounded-lg flex items-center justify-center border font-medium text-xs transition-colors no-underline tabular-nums <?= $i == $page ? 'bg-primary text-white border-primary shadow-sm' : 'bg-white border-slate-200 text-slate-600 hover:text-primary hover:border-primary shadow-sm' ?>">
            <?= $i ?>
        </a>
    <?php endfor; ?>

    <?php if ($page < $total_pages): ?>
        <a href="?page=<?= $page + 1 ?>&status=<?= $filter_status ?>&search=<?= htmlE(urlencode($search)) ?>" aria-label="Trang sau" class="w-9 h-9 rounded-lg flex items-center justify-center bg-white border border-slate-200 text-slate-600 hover:text-primary hover:border-primary transition-colors no-underline">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">chevron_right</span>
        </a>
    <?php endif; ?>
</div>
<?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
