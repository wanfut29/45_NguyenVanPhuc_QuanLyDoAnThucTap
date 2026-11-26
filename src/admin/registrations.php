<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
checkRoles(['secretary', 'admin']);

$page_title = 'Quản lý Đơn Đăng ký';

// --- FILTERS & DATA FETCHING ---
$filterRoundId = max(0, (int)($_REQUEST['round_id'] ?? 0));
$filterStatus = in_array($_REQUEST['status'] ?? '', ['pending', 'approved', 'rejected'], true)
    ? (string)$_REQUEST['status']
    : '';
$roundsList = fetchAll("SELECT id, semester, academic_year, status FROM registration_rounds ORDER BY id DESC");

$whereClauses = ["r.section_id IS NULL", "t.type IN ('thesis', 'internship')"];
$queryParams = [];
if ($filterRoundId > 0) {
    $whereClauses[] = "r.round_id = ?";
    $queryParams[] = $filterRoundId;
}
if ($filterStatus !== '') {
    $whereClauses[] = "r.status = ?";
    $queryParams[] = $filterStatus;
}
$whereSql = 'WHERE ' . implode(' AND ', $whereClauses);

// --- POST HANDLER: EXCEL EXPORT ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['export_registrations_excel'])) {
    if (!\SmartThesis\Shared\Infrastructure\Security\CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        if (file_exists(__DIR__ . '/../includes/error_page.php')) {
            require_once __DIR__ . '/../includes/error_page.php';
            render_error_page(403, 'Lỗi bảo mật (CSRF)', 'CSRF token không hợp lệ hoặc đã hết hạn.', 'registrations.php');
        }
        http_response_code(403);
        exit('Lỗi bảo mật: CSRF token không hợp lệ hoặc đã hết hạn.');
    }
    $registrations = fetchAll("
        SELECT r.*, s.full_name as student_name, s.username as mssv,
               l.full_name as lecturer_name, t.title, t.type as topic_type,
               rr.semester as round_semester, rr.academic_year as round_year
        FROM registrations r
        JOIN users s ON r.student_id = s.id
        JOIN users l ON r.lecturer_id = l.id
        JOIN topics t ON r.topic_id = t.id
        LEFT JOIN registration_rounds rr ON r.round_id = rr.id
        {$whereSql}
        ORDER BY r.registration_date DESC, r.id DESC
    ", $queryParams);
    require_once '../services/ExcelService.php';
    $excel = new ExcelService('Danh sách Hồ sơ Đăng ký Đề tài');
    $exportRows = [];
    foreach ($registrations as $idx => $regRow) {
        $roundLabel = !empty($regRow['round_semester'])
            ? trim(formatSemesterLabel((string)$regRow['round_semester'], true) . ' - ' . (string)($regRow['round_year'] ?? ''), ' -')
            : 'Chưa gắn đợt';
        $exportRows[] = [
            $idx + 1,
            !empty($regRow['registration_date']) ? date('d/m/Y H:i', strtotime((string)$regRow['registration_date'])) : '',
            (string)($regRow['mssv'] ?? ''),
            (string)($regRow['student_name'] ?? ''),
            (string)($regRow['title'] ?? ''),
            ($regRow['topic_type'] ?? '') === 'thesis' ? 'Đồ án TN' : 'Thực tập TN',
            $roundLabel,
            (string)($regRow['outline_status'] ?? 'pending'),
            ($regRow['final_soft_copy_status'] ?? '') === 'verified' ? 'Đã duyệt' : 'Chưa duyệt',
            (int)($regRow['final_hard_copy_count'] ?? 0) . ' bản',
            (string)($regRow['lecturer_name'] ?? ''),
            (string)($regRow['status'] ?? 'pending'),
        ];
    }
    $excel->addSheet(
        'HoSoDangKy',
        ['STT', 'Ngày ĐK', 'MSSV', 'Họ và Tên SV', 'Đề tài', 'Loại hình', 'Đợt ĐK', 'Đề cương', 'Bản mềm', 'Bản cứng', 'GVHD', 'Trạng thái'],
        $exportRows,
        [8, 18, 15, 25, 42, 16, 22, 14, 14, 14, 24, 14]
    );
    $excel->download('Ho_So_Dang_Ky_De_Tai_' . date('Ymd_His'));
}

// --- AJAX HANDLER: VERIFICATION ---
if (isset($_POST['ajax_action'])) {
    header('Content-Type: application/json');
    if (!\SmartThesis\Shared\Infrastructure\Security\CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Lỗi bảo mật: CSRF token không hợp lệ hoặc đã hết hạn.']);
        exit;
    }
    $id = (int)($_POST['id'] ?? 0);
    $actorId = currentUser();
    $roles = [currentRole()];

    if ($_POST['ajax_action'] === 'toggle_soft') {
        $current = (string)($_POST['current_status'] ?? 'pending');
        $result = \SmartThesis\Modules\Defense\Presentation\DefenseBridge::toggleSoftCopyStatus($id, $actorId, $roles, $current);
        if ($result->isSuccess()) {
            echo json_encode(['success' => true, 'new_status' => $result->getData()['final_soft_copy_status']]);
        } else {
            echo json_encode(['success' => false, 'message' => $result->getError()]);
        }
        exit;
    }

    if ($_POST['ajax_action'] === 'toggle_hard') {
        $current = (int)($_POST['current_count'] ?? 0);
        $result = \SmartThesis\Modules\Defense\Presentation\DefenseBridge::toggleHardCopyCount($id, $actorId, $roles, $current);
        if ($result->isSuccess()) {
            echo json_encode(['success' => true, 'new_count' => $result->getData()['final_hard_copy_count']]);
        } else {
            echo json_encode(['success' => false, 'message' => $result->getError()]);
        }
        exit;
    }
}

// --- STATS & PAGINATION ---
$statsRow = fetchOne("
    SELECT
        COUNT(*) AS total_count,
        COALESCE(SUM(CASE WHEN r.status = 'pending' THEN 1 ELSE 0 END), 0) AS pending_count,
        COALESCE(SUM(CASE WHEN r.status IN ('approved', 'in_progress') THEN 1 ELSE 0 END), 0) AS approved_count
    FROM registrations r
    JOIN topics t ON r.topic_id = t.id
    {$whereSql}
", $queryParams);
$total_count = (int)($statsRow['total_count'] ?? 0);
$pending_count = (int)($statsRow['pending_count'] ?? 0);
$approved_count = (int)($statsRow['approved_count'] ?? 0);

$perPage = 20;
$totalPages = max(1, (int)ceil($total_count / $perPage));
$currentPage = max(1, min($totalPages, (int)($_GET['page'] ?? 1)));
$offset = ($currentPage - 1) * $perPage;

$registrations = fetchAll("
    SELECT r.*, s.full_name as student_name, s.username as mssv,
           l.full_name as lecturer_name, t.title, t.type as topic_type,
           rr.semester as round_semester, rr.academic_year as round_year
    FROM registrations r
    JOIN users s ON r.student_id = s.id
    JOIN users l ON r.lecturer_id = l.id
    JOIN topics t ON r.topic_id = t.id
    LEFT JOIN registration_rounds rr ON r.round_id = rr.id
    {$whereSql}
    ORDER BY r.registration_date DESC, r.id DESC
    LIMIT {$perPage} OFFSET {$offset}
", $queryParams);

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-5 pb-12 min-w-0">
<!-- Command Deck Header -->
<header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1">
    <div class="min-w-0">
        <div class="flex items-center gap-1.5 text-xs font-medium text-primary dark:text-blue-400 mb-1">
            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">dynamic_feed</span>
            <span>Hành chính học vụ · Đăng ký đề tài</span>
        </div>
        <h1 class="text-2xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Hồ sơ đăng ký đề tài</h1>
        <p class="text-slate-500 dark:text-slate-400 mt-1 text-sm mb-0">Theo dõi và giám sát toàn bộ các lượt đăng ký trong học kỳ.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <select name="round_id" onchange="this.form.submit()" aria-label="Lọc theo đợt" class="px-3.5 py-2 min-h-[44px] rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-700 dark:text-slate-200 focus:ring-2 focus:ring-blue-500/20 focus:border-primary outline-none">
                <option value="0">Tất cả đợt đăng ký</option>
                <?php foreach ($roundsList as $rOpt): ?>
                    <option value="<?= (int)$rOpt['id'] ?>" <?= $filterRoundId === (int)$rOpt['id'] ? 'selected' : '' ?>>
                        <?= htmlE(formatSemesterLabel($rOpt['semester'] ?? '', true) . ' · ' . ($rOpt['academic_year'] ?? '')) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="status" onchange="this.form.submit()" aria-label="Lọc theo trạng thái" class="px-3.5 py-2 min-h-[44px] rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-700 dark:text-slate-200 focus:ring-2 focus:ring-blue-500/20 focus:border-primary outline-none">
                <option value="">Tất cả trạng thái</option>
                <option value="pending" <?= $filterStatus === 'pending' ? 'selected' : '' ?>>Chờ duyệt</option>
                <option value="approved" <?= $filterStatus === 'approved' ? 'selected' : '' ?>>Đã duyệt</option>
                <option value="rejected" <?= $filterStatus === 'rejected' ? 'selected' : '' ?>>Từ chối</option>
            </select>
        </form>
        <form method="POST" class="inline m-0">
            <?= \SmartThesis\Shared\Infrastructure\Security\CsrfManager::getFieldHtml() ?>
            <input type="hidden" name="export_registrations_excel" value="1">
            <input type="hidden" name="round_id" value="<?= (int)$filterRoundId ?>">
            <input type="hidden" name="status" value="<?= htmlE($filterStatus) ?>">
            <button type="submit" class="px-4 py-2 min-h-[44px] rounded-lg bg-primary hover:bg-blue-700 text-white text-sm font-medium transition-colors flex items-center gap-2 shadow-sm cursor-pointer border-0">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">file_download</span> Xuất Excel
            </button>
        </form>
    </div>
</header>

<?php
$rejected_count = max(0, $total_count - $pending_count - $approved_count);
$approval_rate = $total_count > 0 ? round(($approved_count / $total_count) * 100, 1) : null;
?>
<!-- 4-Column Stat Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
    <div class="st-kpi-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 border-l-4 border-l-primary rounded-xl p-4 shadow-sm" data-kpi-card>
        <div class="st-kpi-head flex items-center justify-between mb-2">
            <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Tỷ lệ phê duyệt</span>
            <span class="st-kpi-icon w-8 h-8 rounded-lg bg-primary/10 text-primary dark:text-blue-400 flex items-center justify-center"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">verified</span></span>
        </div>
        <div class="st-kpi-value text-2xl font-semibold text-slate-900 dark:text-white font-headline tabular-nums"><?= $approval_rate !== null ? htmlE($approval_rate . '%') : 'Chưa có dữ liệu' ?></div>
        <p class="st-kpi-sub text-xs text-slate-500 dark:text-slate-400 mt-1 mb-0">Tỷ lệ hồ sơ đăng ký đã duyệt</p>
    </div>
    <div class="st-kpi-card bg-white dark:bg-slate-900 p-4 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm" data-kpi-card>
        <div class="st-kpi-head flex items-center justify-between mb-2">
            <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Tổng cộng</span>
            <span class="st-kpi-icon w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 flex items-center justify-center"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">list_alt</span></span>
        </div>
        <div class="st-kpi-value text-2xl font-semibold font-headline text-slate-900 dark:text-white tabular-nums"><?= (int)$total_count ?></div>
        <p class="st-kpi-sub text-xs text-slate-500 dark:text-slate-400 mt-1 mb-0">Tổng số lượt đăng ký đề tài</p>
    </div>
    <div class="st-kpi-card bg-white dark:bg-slate-900 p-4 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm" data-kpi-card>
        <div class="st-kpi-head flex items-center justify-between mb-2">
            <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Chờ duyệt</span>
            <span class="st-kpi-icon w-8 h-8 rounded-lg bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 flex items-center justify-center"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">pending_actions</span></span>
        </div>
        <div class="st-kpi-value text-2xl font-semibold font-headline text-amber-600 dark:text-amber-400 tabular-nums"><?= (int)$pending_count ?></div>
        <p class="st-kpi-sub text-xs text-slate-500 dark:text-slate-400 mt-1 mb-0">Hồ sơ đang chờ GVHD xác nhận</p>
    </div>
    <div class="st-kpi-card bg-white dark:bg-slate-900 p-4 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm" data-kpi-card>
        <div class="st-kpi-head flex items-center justify-between mb-2">
            <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Đã hoàn tất</span>
            <span class="st-kpi-icon w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">task_alt</span></span>
        </div>
        <div class="st-kpi-value text-2xl font-semibold font-headline text-emerald-600 dark:text-emerald-400 tabular-nums"><?= (int)$approved_count ?></div>
        <p class="st-kpi-sub text-xs text-slate-500 dark:text-slate-400 mt-1 mb-0">Hồ sơ đã phê duyệt chính thức</p>
    </div>
</div>

<!-- Main Content Table -->
<div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden mb-10">
    <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-base font-semibold font-headline text-slate-900 dark:text-white flex items-center gap-2 m-0">
            <span class="material-symbols-outlined text-primary text-[20px]" aria-hidden="true">dynamic_feed</span>
            Bảng theo dõi quá trình đăng ký
        </h2>
        <div class="flex items-center gap-3">
            <span class="text-xs font-medium text-slate-500 dark:text-slate-400 tabular-nums">Trang <?= (int)$currentPage ?> / <?= (int)$totalPages ?> (<?= number_format($total_count) ?> hồ sơ)</span>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[680px] text-left border-collapse">
            <thead class="bg-slate-50 dark:bg-slate-800/60">
                <tr class="text-slate-500 dark:text-slate-400 text-xs font-semibold border-b border-slate-200 dark:border-slate-800">
                    <th class="py-3 pl-5 pr-3">STT</th>
                    <th class="py-3 px-4">Ngày đăng ký</th>
                    <th class="py-3 px-4">Sinh viên</th>
                    <th class="py-3 px-4">Đề tài &amp; phân loại</th>
                    <th class="py-3 px-4 text-center">Đề cương</th>
                    <th class="py-3 px-4">Hành chính (mềm / cứng)</th>
                    <th class="py-3 px-4">Giảng viên HD</th>
                    <th class="py-3 pr-5 pl-3 text-right">Trạng thái</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                <?php if (empty($registrations)): ?>
                    <tr>
                        <td colspan="8" class="py-12 text-center">
                            <div class="flex flex-col items-center">
                                <span class="material-symbols-outlined text-[40px] text-slate-300 mb-2" aria-hidden="true">folder_off</span>
                                <p class="text-slate-500 text-sm font-medium">Chưa có bản ghi đăng ký nào được ghi nhận.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php 
                    $stt = 1;
                    foreach ($registrations as $r): 
                        $status_colors = match($r['status']) {
                            'pending' => 'bg-amber-50 text-amber-700 border-amber-200',
                            'approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                            'rejected' => 'bg-rose-50 text-rose-700 border-rose-200',
                            default => 'bg-slate-100 text-slate-600 border-slate-200'
                        };
                        $topic_badge = $r['topic_type'] === 'thesis' ? 'bg-blue-50 text-blue-700 border-blue-200' : 'bg-slate-100 text-slate-700 border-slate-200';
                        
                        // Outline Status
                        $outline_badge = match($r['outline_status']) {
                            'submitted' => 'bg-blue-50 text-blue-700 border-blue-200',
                            'pending' => 'bg-amber-50 text-amber-700 border-amber-200',
                            'approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                            default => 'bg-slate-50 text-slate-500 border-slate-200'
                        };
                        $outline_text = match($r['outline_status']) {
                            'submitted' => 'Đã nộp',
                            'pending' => 'Chờ duyệt',
                            'approved' => 'Đã duyệt',
                            default => 'Chưa nộp'
                        };
                        
                        $drive_id = str_replace('gdrive://', '', (string)$r['outline_file']);
                        $drive_link = !empty($drive_id) ? "https://drive.google.com/file/d/$drive_id/view" : null;

                        // Soft/Hard Copy Verification
                        $soft_verified = ($r['final_soft_copy_status'] === 'verified');
                        $hard_count = (int)$r['final_hard_copy_count'];
                    ?>
                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors" id="reg-<?= $r['id'] ?>">
                        <td class="py-3.5 pl-5 pr-3 text-xs font-mono font-medium text-slate-500 tabular-nums">
                            <?= str_pad($stt++, 2, '0', STR_PAD_LEFT) ?>
                        </td>
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            <div class="flex flex-col font-mono tabular-nums">
                                <span class="text-xs font-semibold text-slate-800 dark:text-slate-200"><?= date('d/m/Y', strtotime($r['registration_date'])) ?></span>
                                <span class="text-[11px] text-slate-400"><?= date('H:i', strtotime($r['registration_date'])) ?></span>
                            </div>
                        </td>
                        <td class="py-3.5 px-4">
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center font-semibold text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 text-xs shrink-0">
                                    <?= htmlE(strtoupper(substr($r['student_name'], 0, 1))) ?>
                                </div>
                                <div class="flex flex-col min-w-0">
                                    <span class="text-sm font-semibold text-slate-900 dark:text-white truncate"><?= htmlE($r['student_name']) ?></span>
                                    <span class="text-xs text-slate-500 font-mono tabular-nums"><?= htmlE($r['mssv']) ?></span>
                                </div>
                            </div>
                        </td>
                        <td class="py-3.5 px-4 max-w-md">
                            <div class="flex flex-col gap-1.5">
                                <span class="text-sm font-medium text-slate-900 dark:text-white leading-snug"><?= htmlE($r['title']) ?></span>
                                <div>
                                    <span class="inline-flex px-2 py-0.5 rounded-md text-xs font-medium border <?= $topic_badge ?>">
                                        <?= $r['topic_type'] === 'thesis' ? 'Đồ án TN' : 'Thực tập TN' ?>
                                    </span>
                                </div>
                            </div>
                        </td>
                        <td class="py-3.5 px-4 text-center whitespace-nowrap">
                            <div class="flex flex-col items-center gap-1">
                                <span class="inline-flex px-2 py-0.5 rounded-md text-xs font-medium border <?= $outline_badge ?>">
                                    <?= $outline_text ?>
                                </span>
                                <?php if ($drive_link): ?>
                                    <a href="<?= htmlE($drive_link) ?>" target="_blank" class="text-xs text-primary font-medium hover:underline flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[14px]" aria-hidden="true">cloud_download</span> Tệp
                                    </a>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="py-3.5 px-4">
                            <div class="flex flex-col gap-2">
                                <!-- Soft Copy Toggle -->
                                <button type="button" onclick="toggleSoftCopy(<?= (int)$r['id'] ?>, <?= htmlE(json_encode($r['final_soft_copy_status'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>)" 
                                        class="flex items-center gap-1.5 px-2.5 py-1.5 min-h-[2.375rem] rounded-lg border text-xs font-medium transition-colors cursor-pointer <?= $soft_verified ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700' ?>">
                                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true"><?= $soft_verified ? 'check_circle' : 'pending' ?></span>
                                    Bản mềm: <?= $soft_verified ? 'Đã duyệt' : 'Chưa duyệt' ?>
                                </button>
                                
                                <!-- Hard Copy Toggle (Fixed 2 copies) -->
                                <button type="button" onclick="toggleHardCopy(<?= (int)$r['id'] ?>, <?= (int)$hard_count ?>)" 
                                        class="flex items-center gap-1.5 px-2.5 py-1.5 min-h-[2.375rem] rounded-lg border text-xs font-medium transition-colors cursor-pointer <?= $hard_count >= 2 ? 'bg-blue-50 text-blue-700 border-blue-200' : 'bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700' ?>">
                                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true"><?= $hard_count >= 2 ? 'inventory_2' : 'inventory' ?></span>
                                    Bản cứng (2 bản): <?= $hard_count >= 2 ? 'Đã thu' : 'Chưa thu' ?>
                                </button>
                            </div>
                        </td>
                        <td class="py-3.5 px-4">
                            <div class="flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[16px] text-slate-400" aria-hidden="true">supervisor_account</span>
                                <span class="text-sm font-medium text-slate-700 dark:text-slate-300"><?= htmlE($r['lecturer_name']) ?></span>
                            </div>
                        </td>
                        <td class="py-3.5 pr-5 pl-3 text-right whitespace-nowrap">
                            <span class="inline-flex px-2.5 py-0.5 rounded-md text-xs font-medium border <?= $status_colors ?>">
                                <?= $r['status'] === 'pending' ? 'Chờ duyệt' : ($r['status'] === 'approved' ? 'Đã duyệt' : 'Từ chối') ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <div class="px-5 py-3.5 bg-slate-50/60 dark:bg-slate-800/40 border-t border-slate-200 dark:border-slate-800 flex flex-col sm:flex-row items-center justify-between gap-3">
        <p class="text-xs text-slate-500 dark:text-slate-400 font-normal m-0">Phân quyền truy cập theo RBAC. Chỉ thư ký và quản trị viên được phép xem trang này.</p>
        <?php if ($totalPages > 1): ?>
            <nav aria-label="Phân trang đơn đăng ký" class="flex flex-wrap items-center gap-1.5">
                <?php
                $baseQuery = [];
                if ($filterRoundId > 0) $baseQuery['round_id'] = $filterRoundId;
                if ($filterStatus !== '') $baseQuery['status'] = $filterStatus;
                for ($p = 1; $p <= $totalPages; $p++):
                    if ($totalPages > 7 && $p > 2 && $p < $totalPages - 1 && abs($p - $currentPage) > 1) {
                        if ($p === 3 || $p === $totalPages - 2) echo '<span class="px-2 text-xs text-slate-400">…</span>';
                        continue;
                    }
                    $qUrl = '?' . http_build_query(array_merge($baseQuery, ['page' => $p]));
                ?>
                    <a href="<?= htmlE($qUrl) ?>" class="min-w-[44px] min-h-[2.5rem] px-3 rounded-lg inline-flex items-center justify-center text-xs font-medium border no-underline transition-colors tabular-nums <?= $p === $currentPage ? 'bg-primary text-white border-primary shadow-sm' : 'bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700 hover:bg-slate-50' ?>"><?= $p ?></a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    </div>
</div>
</div>

<script>
const CSRF_TOKEN = <?= json_encode(\SmartThesis\Shared\Infrastructure\Security\CsrfManager::generateToken()) ?>;

async function toggleSoftCopy(id, current) {
    const formData = new FormData();
    formData.append('ajax_action', 'toggle_soft');
    formData.append('csrf_token', CSRF_TOKEN);
    formData.append('id', id);
    formData.append('current_status', current);

    try {
        const res = await fetch('', { method: 'POST', body: formData });
        const data = await res.json();
        if (data.success) {
            location.reload(); // Quickest way to update UI state
        }
    } catch (e) {
        Toast.fire({ icon: 'error', title: 'Lỗi kết nối' });
    }
}

async function toggleHardCopy(id, current) {
    const formData = new FormData();
    formData.append('ajax_action', 'toggle_hard');
    formData.append('csrf_token', CSRF_TOKEN);
    formData.append('id', id);
    formData.append('current_count', current);

    try {
        const res = await fetch('', { method: 'POST', body: formData });
        const data = await res.json();
        if (data.success) {
            location.reload();
        }
    } catch (e) {
        Toast.fire({ icon: 'error', title: 'Lỗi kết nối' });
    }
}
</script>

<?php include '../includes/footer.php'; ?>
