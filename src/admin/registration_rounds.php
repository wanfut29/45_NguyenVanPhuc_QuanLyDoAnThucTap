<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/NotificationService.php';

checkRoles(['admin', 'it_admin', 'secretary', 'dean']);

use SmartThesis\Shared\Infrastructure\Security\CsrfManager;
$page_title = 'Quản lý Đợt Đăng ký';

// --- ACTIONS (Handled via POST for form submission, AJAX for buttons) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_round'])) {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        setFlash('error', 'Lỗi bảo mật: Token CSRF không hợp lệ hoặc đã hết hạn.');
        redirect('registration_rounds.php');
    }
    $id = $_POST['id'] ?? null;
    $semester = trim($_POST['semester']);
    $academic_year = trim($_POST['academic_year']);
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $status = $_POST['status'] ?? 'closed';
    $research_directions = trim($_POST['research_directions']);
    $quotas = trim($_POST['quotas']);
    $supervisors = trim($_POST['supervisors']);
    $supplemental_info = trim($_POST['supplemental_info']);

    // --- LƯU ĐỢT ĐĂNG KÝ QUA ACADEMIC BRIDGE ---
    $result = \SmartThesis\Modules\Academic\Presentation\AcademicBridge::saveRound(
        $id ? (int)$id : null,
        $semester,
        $academic_year,
        $start_date,
        $end_date,
        $status,
        $research_directions,
        $quotas,
        $supervisors,
        $supplemental_info,
        true
    );

    if ($result->isSuccess()) {
        setFlash('success', $id ? 'Hệ thống đã ghi nhận cập nhật đợt đăng ký.' : 'Đợt đăng ký mới đã được khởi tạo thành công.');
    } else {
        setFlash('error', $result->getError() ?? 'Không thể lưu đợt đăng ký.');
    }

    redirect('registration_rounds.php');
}

// Notify Students (POST + CSRF only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['notify_id'])) {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Lỗi bảo mật: Token CSRF không hợp lệ hoặc đã hết hạn.']);
        exit;
    }
    set_time_limit(600);
    $notifyId = (int)$_POST['notify_id'];
    $round = fetchOne("SELECT * FROM registration_rounds WHERE id = ?", [$notifyId]);
    if ($round) {
        $students = fetchAll("SELECT id FROM users WHERE role = 'student' AND deleted_at IS NULL AND thesis_eligible = 1");
        $customMsg = trim((string)($_POST['custom_msg'] ?? ($_POST['message'] ?? '')));
        $msg = $customMsg !== '' ? $customMsg : "📢 Thông báo đăng ký bổ sung Học kỳ {$round['semester']} ({$round['academic_year']}). Cổng sẽ đóng vào " . date('d/m/Y H:i', strtotime($round['end_date']));
        foreach ($students as $s) {
            NotificationService::send($s['id'], 'info', 'Đăng ký bổ sung', $msg, 'student/topics.php', true);
        }
        setFlash('success', 'Đã gửi thông báo đến sinh viên.');
    }
    header('Content-Type: application/json');
    echo json_encode(['success' => true]);
    exit;
}

// Data Fetching
$rounds = fetchAll("
    SELECT r.*, 
           (SELECT COUNT(*) FROM registrations reg WHERE reg.round_id = r.id) as registered_count
    FROM registration_rounds r 
    ORDER BY r.start_date DESC, r.id DESC
");

$eligible_count = \SmartThesis\Modules\Academic\Presentation\AcademicBridge::getEligibleStudentsCount();
$total_students = \SmartThesis\Modules\Academic\Presentation\AcademicBridge::getTotalStudentsCount();

// Overlap Detection
$overlaps = [];
foreach ($rounds as $i => $r1) {
    foreach ($rounds as $j => $r2) {
        if ($i === $j) continue;
        if ($r1['semester'] == $r2['semester'] && $r1['academic_year'] == $r2['academic_year']) {
            $s1 = strtotime($r1['start_date']); $e1 = strtotime($r1['end_date']);
            $s2 = strtotime($r2['start_date']); $e2 = strtotime($r2['end_date']);
            if ($s1 < $e2 && $s2 < $e1) $overlaps[$r1['id']] = true;
        }
    }
}

function getRoundStatus($start, $end, $dbStatus) {
    $now = time();
    $sTime = strtotime($start); $eTime = strtotime($end);
    if ($dbStatus === 'closed') return ['label' => 'Đã khóa', 'class' => 'bg-slate-200 text-slate-600', 'dot' => 'bg-slate-400'];
    if ($now < $sTime) return ['label' => 'Sắp diễn ra', 'class' => 'bg-amber-100 text-amber-700', 'dot' => 'bg-amber-500'];
    if ($now > $eTime) return ['label' => 'Đã kết thúc', 'class' => 'bg-rose-100 text-rose-700', 'dot' => 'bg-rose-500'];
    return ['label' => 'Đang diễn ra', 'class' => 'bg-emerald-100 text-emerald-700', 'dot' => 'bg-emerald-500'];
}
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0 animate-entrance">
    <!-- Header -->
    <header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-medium text-primary mb-1.5">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">hub</span>
                <span>Điều phối học vụ · Đợt đăng ký</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 tracking-tight font-headline m-0">Trung tâm Điều phối Đăng ký</h1>
            <p class="text-slate-500 mt-1 font-normal text-xs sm:text-sm max-w-2xl mb-0">Quản lý các đợt đăng ký khóa luận, thiết lập chỉ tiêu và lộ trình học thuật.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <button type="button" onclick="openRoundModal()" class="px-4 py-2 min-h-[44px] bg-slate-900 text-white font-medium text-xs rounded-lg shadow-sm hover:bg-primary transition-colors flex items-center gap-2 cursor-pointer border-none">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>
                Khởi tạo đợt mới
            </button>
        </div>
    </header>

    <!-- Stats Dashboard -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="st-kpi-card bg-white p-5 rounded-xl border border-slate-200 border-l-4 border-l-primary shadow-sm" data-kpi-card>
            <div class="w-10 h-10 bg-primary/10 text-primary rounded-lg flex items-center justify-center mb-3">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">rocket_launch</span>
            </div>
            <h2 class="text-2xl font-semibold text-slate-900 leading-none mb-1 font-headline tabular-nums m-0"><?= count(array_filter($rounds, fn($r) => time() >= strtotime($r['start_date']) && time() <= strtotime($r['end_date']) && $r['status'] === 'open')) ?></h2>
            <p class="text-xs text-slate-500 font-medium mb-0">Cổng đang mở</p>
        </div>
        <div class="st-kpi-card bg-white p-5 rounded-xl border border-slate-200 shadow-sm" data-kpi-card>
            <div class="w-10 h-10 bg-emerald-50 text-emerald-600 rounded-lg flex items-center justify-center mb-3">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">person_check</span>
            </div>
            <h2 class="text-2xl font-semibold text-slate-900 leading-none mb-1 font-headline tabular-nums m-0"><?= (int)$eligible_count ?></h2>
            <p class="text-xs text-slate-500 font-medium mb-0">Sinh viên đủ điều kiện</p>
        </div>
        <div class="st-kpi-card sm:col-span-2 bg-slate-900 p-5 rounded-xl border border-slate-800 shadow-sm text-white flex items-center justify-between gap-4" data-kpi-card>
            <div>
                <h2 class="text-base sm:text-lg font-semibold font-headline mb-1 text-white m-0">Hỗ trợ trích xuất báo cáo đợt</h2>
                <p class="text-slate-400 text-xs max-w-md font-normal mb-3">Hệ thống cho phép trích xuất báo cáo tổng kết chi tiết cho từng đợt đăng ký.</p>
                <button type="button" onclick="exportLatestReport()" class="min-h-[2.375rem] px-4 py-2 bg-white/10 border border-white/15 rounded-lg font-medium text-xs hover:bg-white hover:text-slate-900 transition-colors cursor-pointer">Xuất báo cáo mới nhất</button>
            </div>
            <div class="hidden sm:flex w-14 h-14 bg-white/5 rounded-xl items-center justify-center border border-white/10 shrink-0">
                <span class="material-symbols-outlined text-3xl text-slate-400" aria-hidden="true">query_stats</span>
            </div>
        </div>
    </div>

    <!-- Toolbar -->
    <div class="bg-white/95 backdrop-blur-sm border border-slate-200 p-2.5 sm:p-4 rounded-xl shadow-sm flex flex-wrap items-center justify-between gap-3 sticky top-[4.75rem] lg:top-[5.25rem] z-20 min-w-0">
        <!-- Segmented Control (Left) -->
        <div class="flex items-center gap-1 p-1 bg-slate-100 rounded-lg border border-slate-200 overflow-x-auto no-scrollbar max-w-full min-w-0">
            <button type="button" onclick="filterRounds('all', this)" class="filter-btn min-h-[2.375rem] border-none bg-white px-3.5 py-1.5 rounded-md text-primary shadow-sm text-xs font-medium transition-colors outline-none whitespace-nowrap cursor-pointer">
                Tất cả
            </button>
            <button type="button" onclick="filterRounds('open', this)" class="filter-btn min-h-[2.375rem] border-none bg-transparent px-3.5 py-1.5 rounded-md text-xs font-medium text-slate-600 hover:text-slate-900 transition-colors outline-none whitespace-nowrap cursor-pointer">
                Đang mở
            </button>
            <button type="button" onclick="filterRounds('planning', this)" class="filter-btn min-h-[2.375rem] border-none bg-transparent px-3.5 py-1.5 rounded-md text-xs font-medium text-slate-600 hover:text-slate-900 transition-colors outline-none whitespace-nowrap cursor-pointer">
                Chuẩn bị
            </button>
            <button type="button" onclick="filterRounds('closed', this)" class="filter-btn min-h-[2.375rem] border-none bg-transparent px-3.5 py-1.5 rounded-md text-xs font-medium text-slate-600 hover:text-slate-900 transition-colors outline-none whitespace-nowrap cursor-pointer">
                Đã đóng
            </button>
        </div>

        <!-- Search Bar (Right) -->
        <div class="relative flex-1 min-w-[220px] w-full lg:max-w-md group">
            <div class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-primary transition-colors pointer-events-none">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">search</span>
            </div>
            <label for="roundSearch" class="sr-only">Tìm kiếm đợt đăng ký hoặc năm học</label>
            <input type="text" id="roundSearch" aria-label="Tìm kiếm đợt đăng ký, năm học" placeholder="Tìm kiếm đợt đăng ký, năm học..." 
                class="w-full pl-9 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-lg text-xs font-medium text-slate-800 placeholder:text-slate-400 focus:ring-2 focus:ring-blue-500/20 focus:border-primary focus:bg-white transition-colors outline-none">
        </div>
    </div>

    <!-- Rounds Grid -->
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-5" id="roundsGrid">
        <?php foreach ($rounds as $idx => $r): 
            $sInfo = getRoundStatus($r['start_date'], $r['end_date'], $r['status']);
            $startTime = strtotime($r['start_date']);
            $endTime = strtotime($r['end_date']);
            $now = time();
            $progress = 0;
            if ($now > $startTime && $now < $endTime) {
                $progress = (($now - $startTime) / ($endTime - $startTime)) * 100;
            } elseif ($now >= $endTime) {
                $progress = 100;
            }
            $quotaNum = (int)filter_var($r['quotas'], FILTER_SANITIZE_NUMBER_INT);
            $regProgress = $quotaNum > 0 ? ($r['registered_count'] / $quotaNum) * 100 : 0;
        ?>
        <div class="bg-white rounded-xl p-5 sm:p-6 border border-slate-200 shadow-sm">
            <div class="flex items-start justify-between gap-3 mb-5">
                <div class="space-y-2 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md <?= $sInfo['class'] ?> text-xs font-medium border border-slate-200">
                            <span class="w-2 h-2 rounded-full <?= $sInfo['dot'] ?>"></span>
                            <?= $sInfo['label'] ?>
                        </span>
                        <?php if (isset($overlaps[$r['id']])): ?>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md bg-rose-600 text-white text-xs font-medium">
                                <span class="material-symbols-outlined text-[14px]" aria-hidden="true">warning</span> Xung đột
                            </span>
                        <?php endif; ?>
                    </div>
                    <h2 class="text-xl sm:text-2xl font-semibold text-slate-900 font-headline leading-tight m-0"><?= htmlE(formatSemesterLabel($r['semester'] ?? '', true)) ?> <span class="text-slate-400 font-mono text-base ml-1.5"><?= htmlE($r['academic_year']) ?></span></h2>
                </div>
                <div class="flex gap-1.5 shrink-0">
                    <button type="button" onclick="toggleStatus(<?= (int)$r['id'] ?>)" aria-label="Đổi trạng thái mở hoặc đóng đợt" class="w-10 h-10 rounded-lg border border-slate-200 <?= $r['status'] === 'open' ? 'text-emerald-600 bg-emerald-50 border-emerald-200' : 'bg-slate-50 text-slate-600' ?> hover:bg-slate-900 hover:text-white transition-colors flex items-center justify-center shadow-sm cursor-pointer" id="toggle-btn-<?= $r['id'] ?>">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true"><?= $r['status'] === 'open' ? 'lock_open' : 'lock' ?></span>
                    </button>
                    <button type="button" onclick='openEditModal(<?= htmlE(json_encode($r, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>)' aria-label="Chỉnh sửa đợt đăng ký" class="w-10 h-10 rounded-lg bg-slate-50 border border-slate-200 text-slate-600 hover:bg-primary hover:text-white hover:border-primary transition-colors flex items-center justify-center shadow-sm cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">edit</span>
                    </button>
                    <button type="button" onclick="deleteRound(<?= (int)$r['id'] ?>)" aria-label="Xóa đợt đăng ký" class="w-10 h-10 rounded-lg bg-rose-50 border border-rose-200 text-rose-600 hover:bg-rose-600 hover:text-white transition-colors flex items-center justify-center shadow-sm cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">delete</span>
                    </button>
                </div>
            </div>

            <!-- Timeline visualization -->
            <div class="bg-slate-50 rounded-xl p-4 mb-4 border border-slate-200">
                <div class="flex flex-wrap justify-between items-center gap-2 mb-2.5 font-mono text-xs font-medium text-slate-600 tabular-nums">
                    <div class="flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-emerald-600 text-[16px]" aria-hidden="true">play_circle</span>
                        <?= date('d/m/Y H:i', $startTime) ?>
                    </div>
                    <?php if ($progress > 0 && $progress < 100): ?>
                        <div class="text-primary font-sans flex items-center gap-1.5">
                             <span class="w-1.5 h-1.5 bg-primary rounded-full"></span> Đang mở
                        </div>
                    <?php endif; ?>
                    <div class="flex items-center gap-1.5">
                        <?= date('d/m/Y H:i', $endTime) ?>
                        <span class="material-symbols-outlined text-rose-600 text-[16px]" aria-hidden="true">stop_circle</span>
                    </div>
                </div>
                <div class="w-full h-2.5 bg-white rounded-md overflow-hidden border border-slate-200">
                    <div class="h-full bg-primary rounded-md transition-all" style="width: <?= $progress ?>%"></div>
                </div>
            </div>

            <!-- Registration Progress Card -->
            <div class="bg-slate-900 p-4 sm:p-5 rounded-xl border border-slate-800 mb-4 text-white flex items-center justify-between gap-4 cursor-pointer hover:bg-slate-800 transition-colors" onclick="viewDetails(<?= (int)$r['id'] ?>)">
                <div>
                    <p class="text-xs font-medium text-slate-400 mb-1.5">Tỉ lệ đăng ký hiện tại</p>
                    <div class="flex items-baseline gap-2.5">
                        <span class="text-3xl font-semibold font-headline tabular-nums"><?= $r['registered_count'] ?></span>
                        <span class="text-slate-400 font-medium text-sm tabular-nums">/ <?= $quotaNum > 0 ? $quotaNum : '∞' ?> sinh viên</span>
                    </div>
                </div>
                <div class="relative w-16 h-16 flex items-center justify-center shrink-0">
                    <svg class="w-full h-full transform -rotate-90" viewBox="0 0 96 96">
                        <circle cx="48" cy="48" r="40" stroke="currentColor" stroke-width="8" fill="transparent" class="text-white/10" />
                        <circle cx="48" cy="48" r="40" stroke="currentColor" stroke-width="8" fill="transparent" class="text-emerald-500" stroke-dasharray="<?= 2 * pi() * 40 ?>" stroke-dashoffset="<?= (2 * pi() * 40) * (1 - (min(100, $regProgress) / 100)) ?>" stroke-linecap="round" />
                    </svg>
                    <span class="absolute text-xs font-semibold tabular-nums"><?= round($regProgress) ?>%</span>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <button type="button" onclick="openBroadcastModal(<?= (int)$r['id'] ?>, <?= htmlE(json_encode($r['semester'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>, <?= htmlE(json_encode($r['academic_year'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>)" class="flex-1 py-2.5 min-h-[2.5rem] px-4 bg-primary/10 text-primary font-medium text-xs rounded-lg flex items-center justify-center gap-1.5 border border-primary/20 hover:bg-primary hover:text-white transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">campaign</span>
                    Thông báo sinh viên
                </button>
                <button type="button" onclick="viewDetails(<?= (int)$r['id'] ?>)" class="px-4 py-2.5 min-h-[2.5rem] bg-slate-100 text-slate-700 font-medium text-xs rounded-lg border border-slate-200 hover:bg-slate-900 hover:text-white transition-colors cursor-pointer">
                    Xem phân tích
                </button>
            </div>
        </div>
        <?php endforeach; ?>

        <?php if (empty($rounds)): ?>
            <div class="xl:col-span-2 py-14 flex flex-col items-center justify-center bg-slate-50 rounded-xl border border-dashed border-slate-200">
                <span class="material-symbols-outlined text-4xl text-slate-400 mb-3" aria-hidden="true">post_add</span>
                <h2 class="text-lg font-semibold text-slate-700 mb-2">Chưa có đợt đăng ký nào</h2>
                <button type="button" onclick="openRoundModal()" class="min-h-[44px] px-5 py-2 bg-slate-900 text-white font-medium rounded-lg hover:bg-primary transition-colors text-xs cursor-pointer">Khởi tạo ngay</button>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Side Panel: Round Analytics Drawer -->
<div id="detailOverlay" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-[140] hidden opacity-0 transition-opacity duration-300" onclick="closeDetailPanel()"></div>
<div id="detailPanel" class="fixed inset-y-0 right-0 w-full max-w-full sm:max-w-xl bg-white shadow-md z-[150] translate-x-full transition-transform ease-in-out border-l border-slate-200 flex flex-col">
    <div class="p-5 border-b border-slate-200 flex items-center justify-between bg-slate-50">
        <div>
            <div class="text-xs font-medium text-primary mb-0.5">Phân tích &amp; Thống kê đợt</div>
            <h2 class="text-lg font-semibold text-slate-900 font-headline m-0" id="detail_title">Phân tích chi tiết</h2>
            <p class="text-xs font-medium text-slate-500 mt-0.5 mb-0" id="detail_subtitle">---</p>
        </div>
        <button type="button" onclick="closeDetailPanel()" aria-label="Đóng bảng phân tích đợt" class="w-10 h-10 flex items-center justify-center bg-white text-slate-500 border border-slate-200 rounded-lg hover:bg-slate-100 transition-colors cursor-pointer">
            <span class="material-symbols-outlined" aria-hidden="true">close</span>
        </button>
    </div>
    <div class="flex-1 overflow-y-auto p-5 sm:p-6 space-y-6 custom-scrollbar">
        <!-- Stats Summary -->
        <div class="grid grid-cols-2 gap-4">
            <div class="p-4 sm:p-5 bg-emerald-50 rounded-xl border border-emerald-200">
                <div class="flex items-center gap-2 mb-2">
                    <span class="material-symbols-outlined text-emerald-600 text-[18px]" aria-hidden="true">task_alt</span>
                    <span class="text-xs font-medium text-emerald-700">Đã đăng ký</span>
                </div>
                <p class="text-3xl font-semibold text-emerald-700 font-headline tabular-nums mb-0" id="stat_reg">0</p>
            </div>
            <div class="p-4 sm:p-5 bg-rose-50 rounded-xl border border-rose-200">
                <div class="flex items-center gap-2 mb-2">
                    <span class="material-symbols-outlined text-rose-600 text-[18px]" aria-hidden="true">warning</span>
                    <span class="text-xs font-medium text-rose-700">Chưa tham gia</span>
                </div>
                <p class="text-3xl font-semibold text-rose-700 font-headline tabular-nums mb-0" id="stat_miss">0</p>
            </div>
        </div>

        <!-- Lists Sections -->
        <div>
            <h3 class="text-xs font-semibold text-slate-700 mb-3 flex items-center gap-2 m-0">
                <span class="w-1.5 h-4 bg-emerald-500 rounded"></span>
                Danh sách đăng ký gần đây
            </h3>
            <div id="registered_list" class="space-y-2.5"></div>
        </div>

        <div>
            <h3 class="text-xs font-semibold text-slate-700 mb-3 flex items-center gap-2 m-0">
                <span class="w-1.5 h-4 bg-rose-500 rounded"></span>
                Sinh viên chưa nộp đơn
            </h3>
            <div id="missing_list" class="space-y-2.5"></div>
        </div>
    </div>
    <div class="p-4 sm:p-5 border-t border-slate-200 bg-slate-50">
        <a id="report_download_btn" href="#" class="min-h-[44px] w-full py-2.5 bg-slate-900 text-white rounded-lg font-medium text-xs flex items-center justify-center gap-2 hover:bg-primary transition-colors shadow-sm">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">download</span>
            Xuất báo cáo tổng hợp (Excel)
        </a>
    </div>
</div>

<!-- Round Form Modal (Multi-step) -->
<div id="roundModal" class="hidden fixed inset-0 z-[100] bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <form method="POST" class="bg-white rounded-2xl shadow-md w-full max-w-3xl max-h-[90vh] overflow-hidden flex flex-col border border-slate-200">
        <?= CsrfManager::getFieldHtml() ?>
        <input type="hidden" name="save_round" value="1">
        <input type="hidden" name="id" id="modal_id">
        
        <div class="px-6 py-4 border-b border-slate-200 flex justify-between items-center bg-slate-50">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-slate-900 text-white flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]" id="modal_icon" aria-hidden="true">add_task</span>
                </div>
                <h2 class="text-lg font-semibold font-headline text-slate-900 m-0" id="modal_title">Khởi tạo Đợt Đăng ký</h2>
            </div>
            <button type="button" onclick="closeModal()" aria-label="Đóng hộp thoại khởi tạo đợt" class="w-10 h-10 rounded-lg hover:bg-white transition-colors flex items-center justify-center text-slate-500 cursor-pointer">
                <span class="material-symbols-outlined" aria-hidden="true">close</span>
            </button>
        </div>

        <div class="flex px-6 border-b border-slate-200 bg-white overflow-x-auto">
            <button type="button" onclick="switchTab('basic')" class="px-4 py-3 text-xs font-medium border-b-2 transition-colors tab-btn active whitespace-nowrap cursor-pointer" id="btn-tab-basic">1. Cấu hình thời gian</button>
            <button type="button" onclick="switchTab('academic')" class="px-4 py-3 text-xs font-medium border-b-2 transition-colors tab-btn text-slate-500 border-transparent whitespace-nowrap cursor-pointer" id="btn-tab-academic">2. Hướng nghiên cứu</button>
            <button type="button" onclick="switchTab('staff')" class="px-4 py-3 text-xs font-medium border-b-2 transition-colors tab-btn text-slate-500 border-transparent whitespace-nowrap cursor-pointer" id="btn-tab-staff">3. Nhân sự &amp; Công bố</button>
        </div>

        <div class="p-5 sm:p-6 overflow-y-auto flex-1 custom-scrollbar">
            <!-- TAB: BASIC -->
            <div id="tab-basic" class="tab-pane space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="p-4 sm:p-5 bg-slate-50 rounded-xl border border-slate-200 space-y-4">
                        <div>
                            <label for="modal_semester" class="block text-xs font-medium text-slate-700 mb-1.5">Học kỳ</label>
                            <select name="semester" id="modal_semester" class="w-full min-h-[44px] bg-white border border-slate-200 rounded-lg px-3.5 py-2 text-sm font-medium outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary transition-colors">
                                <option value="1">Kỳ chính 1 (HK1)</option>
                                <option value="2">Kỳ chính 2 (HK2)</option>
                                <option value="3">Kỳ phụ / Hè (HK3)</option>
                                <option value="HK1">HK1 (Học kỳ 1)</option>
                                <option value="HK2">HK2 (Học kỳ 2)</option>
                                <option value="HK3">HK3 (Học kỳ Hè)</option>
                            </select>
                        </div>
                        <div>
                            <label for="modal_year" class="block text-xs font-medium text-slate-700 mb-1.5">Năm học</label>
                            <input type="text" name="academic_year" id="modal_year" placeholder="2026 - 2027" class="w-full min-h-[44px] bg-white border border-slate-200 rounded-lg px-3.5 py-2 text-sm font-mono font-medium outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary transition-colors">
                        </div>
                    </div>
                    <div class="p-4 sm:p-5 bg-primary/5 rounded-xl border border-primary/20 space-y-4">
                        <div>
                            <label for="modal_start" class="block text-xs font-medium text-primary mb-1.5">Ngày mở cổng</label>
                            <input type="datetime-local" name="start_date" id="modal_start" class="w-full min-h-[44px] bg-white border border-slate-200 rounded-lg px-3.5 py-2 text-sm font-mono font-medium outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary transition-colors">
                        </div>
                        <div>
                            <label for="modal_end" class="block text-xs font-medium text-rose-700 mb-1.5">Hạn đóng cổng</label>
                            <input type="datetime-local" name="end_date" id="modal_end" class="w-full min-h-[44px] bg-white border border-slate-200 rounded-lg px-3.5 py-2 text-sm font-mono font-medium outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary transition-colors">
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB: ACADEMIC -->
            <div id="tab-academic" class="tab-pane hidden space-y-4">
                <div>
                    <label for="modal_rd" class="block text-xs font-medium text-slate-700 mb-1.5">Lĩnh vực nghiên cứu ưu tiên</label>
                    <textarea name="research_directions" id="modal_rd" rows="4" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3.5 py-2.5 text-sm font-normal focus:bg-white focus:ring-2 focus:ring-blue-500/20 focus:border-primary outline-none transition-colors resize-none" placeholder="Nhập danh sách hướng nghiên cứu..."></textarea>
                </div>
                <div>
                    <label for="modal_quotas" class="block text-xs font-medium text-slate-700 mb-1.5">Chỉ tiêu đăng ký tối đa</label>
                    <input type="text" name="quotas" id="modal_quotas" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3.5 py-2.5 text-sm font-medium focus:bg-white focus:ring-2 focus:ring-blue-500/20 focus:border-primary outline-none transition-colors" placeholder="Ví dụ: 150 sinh viên">
                </div>
                <div>
                    <label for="modal_supp" class="block text-xs font-medium text-slate-700 mb-1.5">Thông tin bổ sung &amp; Hướng dẫn đợt</label>
                    <textarea name="supplemental_info" id="modal_supp" rows="3" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3.5 py-2.5 text-sm font-normal focus:bg-white focus:ring-2 focus:ring-blue-500/20 focus:border-primary outline-none transition-colors resize-none" placeholder="Ghi chú bổ sung, quy định học vụ của đợt..."></textarea>
                </div>
            </div>

            <!-- TAB: STAFF -->
            <div id="tab-staff" class="tab-pane hidden space-y-4">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <label for="modal_supervisors" class="text-xs font-medium text-slate-700">Giảng viên tham gia hướng dẫn</label>
                        <div class="flex gap-2">
                             <button type="button" onclick="openLecturerPicker()" class="h-9 px-3 py-1.5 bg-emerald-50 text-emerald-700 text-xs font-medium rounded-lg border border-emerald-200 hover:bg-emerald-600 hover:text-white transition-colors cursor-pointer">Chọn từ CSDL</button>
                             <button type="button" onclick="triggerLecturerImport()" class="h-9 px-3 py-1.5 bg-slate-900 text-white text-xs font-medium rounded-lg hover:bg-primary transition-colors cursor-pointer">Nhập Excel</button>
                        </div>
                    </div>
                    <textarea name="supervisors" id="modal_supervisors" rows="4" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3.5 py-2.5 text-sm font-normal focus:bg-white focus:ring-2 focus:ring-blue-500/20 focus:border-primary outline-none transition-colors resize-none"></textarea>
                    <input type="file" id="lecturer_excel_input" aria-label="Chọn tệp Excel danh sách giảng viên" accept=".xlsx, .xls" class="hidden" onchange="handleLecturerImport(this)">
                </div>
                
                <div class="p-4 bg-blue-50/60 rounded-xl border border-blue-200 flex items-start gap-3">
                    <div class="w-9 h-9 bg-white rounded-lg border border-blue-200 flex items-center justify-center text-primary shrink-0">
                         <span class="material-symbols-outlined text-[18px]" aria-hidden="true">auto_awesome</span>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-slate-900 mb-0.5">Quy trình tự động hóa</p>
                        <p class="text-xs text-slate-600 font-normal leading-relaxed mb-0">Thời hạn nộp đề cương sẽ được tự động thiết lập là 14 ngày sau khi đợt đăng ký kết thúc.</p>
                    </div>
                </div>

                <div class="flex gap-3">
                    <label class="flex-1 cursor-pointer">
                        <input type="radio" name="status" value="open" id="status_open" class="peer hidden">
                        <div class="p-4 rounded-xl border border-slate-200 bg-slate-50 peer-checked:border-emerald-500 peer-checked:bg-emerald-50 transition-colors text-center">
                            <span class="material-symbols-outlined text-slate-400 peer-checked:text-emerald-700 block mb-1" aria-hidden="true">lock_open</span>
                            <span class="text-xs font-medium text-slate-700 peer-checked:text-emerald-700">Mở cổng ngay</span>
                        </div>
                    </label>
                    <label class="flex-1 cursor-pointer">
                        <input type="radio" name="status" value="closed" id="status_closed" class="peer hidden" checked>
                        <div class="p-4 rounded-xl border border-slate-200 bg-slate-50 peer-checked:border-slate-900 peer-checked:bg-slate-50 transition-colors text-center">
                            <span class="material-symbols-outlined text-slate-400 peer-checked:text-slate-900 block mb-1" aria-hidden="true">lock</span>
                            <span class="text-xs font-medium text-slate-700 peer-checked:text-slate-900">Tạm ẩn (Bản nháp)</span>
                        </div>
                    </label>
                </div>
            </div>
        </div>

        <div class="px-6 py-4 border-t border-slate-200 bg-slate-50 flex justify-between items-center">
            <button type="button" onclick="prevTab()" id="btn-prev" class="px-4 py-2 min-h-[2.5rem] rounded-lg border border-slate-200 bg-white text-slate-700 font-medium text-xs hover:bg-slate-50 hidden cursor-pointer">Trở lại</button>
            <div class="flex gap-2.5 ml-auto">
                <button type="button" onclick="nextTab()" id="btn-next" class="px-5 py-2 min-h-[2.5rem] bg-slate-900 text-white rounded-lg font-medium text-xs hover:bg-primary transition-colors shadow-sm cursor-pointer">Tiếp tục</button>
                <button type="submit" id="btn-submit" class="px-5 py-2 min-h-[2.5rem] bg-emerald-600 text-white rounded-lg font-medium text-xs hover:bg-emerald-700 transition-colors shadow-sm hidden cursor-pointer">Lưu &amp; Công bố</button>
            </div>
        </div>
    </form>
</div>

<!-- Broadcast Modal -->
<div id="broadcastModal" class="hidden fixed inset-0 z-[160] bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl w-full max-w-lg overflow-hidden flex flex-col shadow-md border border-slate-200">
        <div class="px-6 py-4 border-b border-slate-200 bg-slate-50">
            <h2 class="text-lg font-semibold text-slate-900 flex items-center gap-2.5 m-0">
                <span class="material-symbols-outlined text-primary text-xl" aria-hidden="true">emergency_share</span>
                Gửi thông báo đợt
            </h2>
            <p class="text-xs font-normal text-slate-500 mt-0.5 mb-0">Thông báo sẽ được gửi tới toàn bộ sinh viên đủ điều kiện.</p>
        </div>
        <form id="broadcastForm" class="p-5 sm:p-6 space-y-4">
            <?= CsrfManager::getFieldHtml() ?>
            <input type="hidden" name="round_id" id="broadcast_round_id">
            <div>
                <label for="broadcast_message" class="block text-xs font-medium text-slate-700 mb-1.5">Nội dung thông báo</label>
                <textarea name="message" id="broadcast_message" rows="4" class="w-full p-3.5 bg-slate-50 border border-slate-200 rounded-lg text-sm font-normal focus:bg-white focus:ring-2 focus:ring-blue-500/20 focus:border-primary outline-none transition-colors resize-none"></textarea>
            </div>
            <div class="flex gap-2.5 pt-2">
                <button type="button" onclick="closeBroadcastModal()" class="flex-1 py-2.5 min-h-[2.5rem] rounded-lg border border-slate-200 bg-white text-slate-700 font-medium text-xs hover:bg-slate-50 cursor-pointer">Hủy</button>
                <button type="submit" class="flex-[2] py-2.5 min-h-[2.5rem] bg-slate-900 hover:bg-primary text-white rounded-lg font-medium text-xs shadow-sm transition-colors cursor-pointer">Gửi thông báo ngay</button>
            </div>
        </form>
    </div>
</div>

<!-- Lecturer Picker Modal -->
<div id="lecturerPickerModal" class="hidden fixed inset-0 z-[160] bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl w-full max-w-2xl max-h-[85vh] overflow-hidden flex flex-col shadow-md border border-slate-200">
        <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex justify-between items-center">
            <div>
                <h2 class="text-lg font-semibold text-slate-900 flex items-center gap-2.5 m-0">
                    <span class="material-symbols-outlined text-emerald-600 text-xl" aria-hidden="true">person_search</span>
                    Chọn Giảng viên
                </h2>
                <p class="text-xs font-normal text-slate-500 mt-0.5 mb-0">Lọc từ danh sách nhân sự của Khoa.</p>
            </div>
            <button type="button" onclick="closeLecturerPicker()" aria-label="Đóng danh sách giảng viên" class="w-10 h-10 rounded-lg hover:bg-white transition-colors text-slate-500 flex items-center justify-center cursor-pointer">
                <span class="material-symbols-outlined" aria-hidden="true">close</span>
            </button>
        </div>
        <div class="px-5 py-3.5 border-b border-slate-200">
            <div class="relative">
                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-[18px]" aria-hidden="true">search</span>
                <input type="text" id="lecturer_search" aria-label="Tìm giảng viên theo tên, email hoặc mã số" oninput="filterLecturers(this.value)" class="w-full pl-9 pr-4 py-2 min-h-[2.5rem] bg-slate-50 border border-slate-200 rounded-lg text-sm font-medium focus:bg-white focus:border-primary outline-none transition-colors" placeholder="Tìm theo tên, email hoặc mã số...">
            </div>
        </div>
        <div class="flex-1 overflow-y-auto p-5 space-y-2.5 custom-scrollbar" id="lecturer_list_container"></div>
        <div class="px-6 py-4 border-t border-slate-200 bg-slate-50 flex gap-2.5">
            <button type="button" onclick="closeLecturerPicker()" class="flex-1 py-2.5 min-h-[2.5rem] rounded-lg border border-slate-200 bg-white text-slate-700 font-medium text-xs hover:bg-slate-50 cursor-pointer">Hủy</button>
            <button type="button" onclick="confirmLecturerSelection()" class="flex-[2] py-2.5 min-h-[2.5rem] bg-slate-900 hover:bg-primary text-white rounded-lg font-medium text-xs shadow-sm transition-colors cursor-pointer">Xác nhận chọn</button>
        </div>
    </div>
</div>

<script src="<?= BASE_URL ?>/assets/vendor/xlsx/xlsx.full.min.js"></script>

<script>
// --- TAB LOGIC ---
let currentTabId = 'basic';
const tabsOrder = ['basic', 'academic', 'staff'];

function switchTab(tabId) {
    currentTabId = tabId;
    document.querySelectorAll('.tab-pane').forEach(p => p.classList.add('hidden'));
    document.getElementById(`tab-${tabId}`).classList.remove('hidden');
    document.querySelectorAll('.tab-btn').forEach(b => {
        b.classList.remove('active', 'border-primary', 'text-slate-900');
        b.classList.add('text-slate-400', 'border-transparent');
    });
    const activeBtn = document.getElementById(`btn-tab-${tabId}`);
    activeBtn.classList.add('active', 'border-primary', 'text-slate-900');
    activeBtn.classList.remove('text-slate-400', 'border-transparent');

    const idx = tabsOrder.indexOf(tabId);
    document.getElementById('btn-prev').classList.toggle('hidden', idx === 0);
    document.getElementById('btn-next').classList.toggle('hidden', idx === tabsOrder.length - 1);
    document.getElementById('btn-submit').classList.toggle('hidden', idx !== tabsOrder.length - 1);
}

function nextTab() {
    const idx = tabsOrder.indexOf(currentTabId);
    if (idx < tabsOrder.length - 1) switchTab(tabsOrder[idx+1]);
}

function prevTab() {
    const idx = tabsOrder.indexOf(currentTabId);
    if (idx > 0) switchTab(tabsOrder[idx-1]);
}

// --- DETAIL PANEL LOGIC ---
async function viewDetails(id) {
    const panel = document.getElementById('detailPanel');
    const overlay = document.getElementById('detailOverlay');
    
    document.getElementById('registered_list').innerHTML = '<div class="py-20 text-center"><div class="w-10 h-10 border-4 border-primary border-t-transparent rounded-full animate-spin inline-block"></div></div>';
    document.getElementById('missing_list').innerHTML = '';

    overlay.classList.remove('hidden');
    setTimeout(() => {
        overlay.classList.add('opacity-100');
        panel.classList.remove('translate-x-full');
    }, 10);

    try {
        const resp = await fetch(`../api/round_details.php?id=${id}`);
        const data = await resp.json();
        
        if (data.success) {
            const rawSem = String(data.round.semester || '').trim();
            const semText = rawSem.toUpperCase() === 'HK_HE'
                ? 'Học kỳ Hè'
                : (rawSem.toUpperCase().startsWith('HK') ? `Học kỳ ${rawSem.slice(2)}` : `Học kỳ ${rawSem}`);
            document.getElementById('detail_subtitle').innerText = `${semText} - ${data.round.academic_year}`;
            document.getElementById('stat_reg').innerText = data.stats.total_registered;
            document.getElementById('stat_miss').innerText = data.stats.total_missing;
            document.getElementById('report_download_btn').href = `../api/export_round_report.php?id=${id}`;

            document.getElementById('registered_list').innerHTML = data.registrations.map(r => `
                <div class="flex items-center justify-between p-3.5 bg-slate-50 rounded-xl border border-slate-200 hover:bg-white transition-colors">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-lg bg-emerald-600 text-white flex items-center justify-center font-semibold text-xs shrink-0">${r.full_name.charAt(0)}</div>
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-slate-900 truncate mb-0">${r.full_name}</p>
                            <p class="text-xs text-slate-500 font-mono truncate mb-0">${r.mssv} · ${r.class_name}</p>
                        </div>
                    </div>
                    <div class="text-right shrink-0">
                        <p class="text-xs font-mono text-slate-500 mb-0.5 tabular-nums">${new Date(r.registration_date).toLocaleDateString('vi-VN')}</p>
                        <span class="text-[11px] font-medium text-emerald-700">Đã nộp đơn</span>
                    </div>
                </div>
            `).join('') || '<p class="text-center text-slate-500 py-8 font-medium text-xs">Chưa có lượt đăng ký</p>';

            document.getElementById('missing_list').innerHTML = data.missing.map(m => `
                <div class="flex items-center gap-3 p-3.5 bg-rose-50/70 rounded-xl border border-rose-200">
                    <div class="w-9 h-9 rounded-lg bg-rose-100 text-rose-600 flex items-center justify-center text-xs font-semibold shrink-0">!</div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-semibold text-slate-800 truncate mb-0">${m.full_name}</p>
                        <p class="text-xs text-rose-600 font-mono mb-0">${m.mssv}</p>
                    </div>
                </div>
            `).join('') || '<p class="text-center text-emerald-600 py-8 font-medium text-xs">Tất cả sinh viên đã hoàn tất</p>';
        }
    } catch (err) { console.error(err); }
}

function closeDetailPanel() {
    const panel = document.getElementById('detailPanel');
    const overlay = document.getElementById('detailOverlay');
    panel.classList.add('translate-x-full');
    overlay.classList.remove('opacity-100');
    setTimeout(() => overlay.classList.add('hidden'), 500);
}

function exportLatestReport() {
    const latestRound = <?= !empty($rounds) ? $rounds[0]['id'] : 'null' ?>;
    if (latestRound) window.location.href = `../api/export_round_report.php?id=${latestRound}`;
}

async function toggleStatus(id) {
    const btn = document.getElementById(`toggle-btn-${id}`);
    try {
        const formData = new FormData();
        formData.append('id', id);
        formData.append('csrf_token', <?= json_encode(CsrfManager::generateToken()) ?>);
        const resp = await fetch('../api/manage_rounds.php?action=toggle_status', { method: 'POST', body: formData });
        const res = await resp.json();
        if (res.success) {
             Toast.fire({ icon: 'success', title: `Đã ${res.new_status === 'open' ? 'MỞ' : 'ĐÓNG'} cổng đăng ký.` });
             setTimeout(() => location.reload(), 800);
        }
    } catch (err) { Toast.fire({ icon: 'error', title: 'Lỗi kết nối.' }); }
}

async function deleteRound(id) {
    const result = await Swal.fire({
        title: 'Xác nhận xóa?',
        text: "Mọi dữ liệu đăng ký thuộc đợt này sẽ bị gỡ bỏ!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#0f172a',
        cancelButtonColor: '#f1f5f9',
        confirmButtonText: 'Xóa ngay',
        cancelButtonText: 'Hủy'
    });
    if (result.isConfirmed) {
        try {
            const formData = new FormData();
            formData.append('id', id);
            formData.append('csrf_token', <?= json_encode(CsrfManager::generateToken()) ?>);
            const resp = await fetch('../api/manage_rounds.php?action=delete', { method: 'POST', body: formData });
            const res = await resp.json();
            if (res.success) {
                Swal.fire('Đã xóa!', '', 'success');
                setTimeout(() => location.reload(), 800);
            }
        } catch (err) { Swal.fire('Lỗi!', 'Lỗi kết nối.', 'error'); }
    }
}

function openRoundModal() {
    switchTab('basic');
    document.getElementById('modal_title').innerText = 'Thiết lập Đợt Đăng ký Mới';
    document.getElementById('modal_id').value = '';
    document.getElementById('modal_semester').value = '1';
    document.getElementById('modal_year').value = '<?= date("Y") ?> - <?= date("Y")+1 ?>';
    document.getElementById('modal_start').value = '';
    document.getElementById('modal_end').value = '';
    document.getElementById('status_closed').checked = true;
    document.getElementById('modal_rd').value = '';
    document.getElementById('modal_quotas').value = '';
    document.getElementById('modal_supervisors').value = '';
    const suppNewEl = document.getElementById('modal_supp');
    if (suppNewEl) suppNewEl.value = '';
    document.getElementById('roundModal').classList.remove('hidden');
    document.getElementById('modal_icon').innerText = 'add_task';
}

function openEditModal(round) {
    switchTab('basic');
    document.getElementById('modal_title').innerText = 'Hiệu chỉnh Đợt Đăng ký';
    document.getElementById('modal_id').value = round.id || '';
    const semSelect = document.getElementById('modal_semester');
    if (semSelect) {
        const rawSem = String(round.semester || '1');
        semSelect.value = rawSem;
        if (!semSelect.value) {
            const semMap = { 'HK1': '1', 'HK2': '2', 'HK3': '3', 'HK_HE': '3' };
            semSelect.value = semMap[rawSem.toUpperCase()] || '1';
        }
    }
    document.getElementById('modal_year').value = round.academic_year || '';
    document.getElementById('modal_start').value = (round.start_date || '').replace(' ', 'T');
    document.getElementById('modal_end').value = (round.end_date || '').replace(' ', 'T');
    if (round.status === 'open') document.getElementById('status_open').checked = true;
    else document.getElementById('status_closed').checked = true;
    document.getElementById('modal_rd').value = round.research_directions || '';
    document.getElementById('modal_quotas').value = round.quotas || '';
    document.getElementById('modal_supervisors').value = round.supervisors || '';
    const suppEditEl = document.getElementById('modal_supp');
    if (suppEditEl) suppEditEl.value = round.supplemental_info || '';
    document.getElementById('roundModal').classList.remove('hidden');
    document.getElementById('modal_icon').innerText = 'edit_square';
}

function closeModal() { document.getElementById('roundModal').classList.add('hidden'); }

// Lecturer Picker & Broadcast Logic (Kept and Styled)
let allLecturers = [];
let selectedLecturerIds = new Set();

async function openLecturerPicker() {
    document.getElementById('lecturerPickerModal').classList.remove('hidden');
    if (allLecturers.length === 0) {
        const resp = await fetch('../api/lecturers.php');
        const data = await resp.json();
        if (data.success) {
            allLecturers = data.data;
            renderLecturerList(allLecturers);
        }
    } else renderLecturerList(allLecturers);
}
function closeLecturerPicker() { document.getElementById('lecturerPickerModal').classList.add('hidden'); }
function renderLecturerList(list) {
    const container = document.getElementById('lecturer_list_container');
    container.innerHTML = list.map(l => `
        <label class="flex items-center justify-between p-3.5 bg-slate-50 rounded-xl border border-slate-200 cursor-pointer hover:bg-emerald-50 hover:border-emerald-200 transition-colors group">
            <div class="flex items-center gap-3">
                <input type="checkbox" class="w-4 h-4 rounded border-slate-300 text-primary focus:ring-primary/20 lecturer-checkbox" 
                       value="${l.full_name}" ${selectedLecturerIds.has(l.id) ? 'checked' : ''} 
                       onchange="toggleLecturerSelection(${l.id}, this.checked)">
                <div>
                    <p class="text-sm font-semibold text-slate-800 group-hover:text-emerald-700 mb-0">${l.full_name}</p>
                    <p class="text-xs text-slate-500 mb-0">${l.email}</p>
                </div>
            </div>
            <span class="text-xs font-mono font-medium text-slate-500">${l.username}</span>
        </label>
    `).join('');
}
function filterLecturers(q) {
    const query = q.toLowerCase();
    const filtered = allLecturers.filter(l => l.full_name.toLowerCase().includes(query) || l.email.toLowerCase().includes(query) || l.username.toLowerCase().includes(query));
    renderLecturerList(filtered);
}
function toggleLecturerSelection(id, isChecked) {
    if (isChecked) selectedLecturerIds.add(id); else selectedLecturerIds.delete(id);
}
function confirmLecturerSelection() {
    const checkedNames = [];
    document.querySelectorAll('.lecturer-checkbox:checked').forEach(cb => checkedNames.push(cb.value));
    const textarea = document.getElementById('modal_supervisors');
    const existing = textarea.value.split(/,|\n/).map(s => s.trim()).filter(s => s !== '');
    const merged = Array.from(new Set([...existing, ...checkedNames]));
    textarea.value = merged.join(', ');
    closeLecturerPicker();
}
function triggerLecturerImport() { document.getElementById('lecturer_excel_input').click(); }
function handleLecturerImport(input) {
    if (!input.files || !input.files[0]) return;
    const reader = new FileReader();
    reader.onload = function(e) {
        const data = new Uint8Array(e.target.result);
        const workbook = XLSX.read(data, {type: 'array'});
        const sheet = workbook.Sheets[workbook.SheetNames[0]];
        const json = XLSX.utils.sheet_to_json(sheet, {header: 1});
        const imported = json.map(row => row[0]).filter(n => n && typeof n === 'string' && n.length > 2);
        if (imported.length > 0) {
            const textarea = document.getElementById('modal_supervisors');
            const merged = Array.from(new Set([...textarea.value.split(/,|\n/).map(s => s.trim()).filter(s => s !== ''), ...imported]));
            textarea.value = merged.join(', ');
            Toast.fire({ icon: 'success', title: `Đã nhập ${imported.length} giảng viên.` });
        }
    };
    reader.readAsArrayBuffer(input.files[0]);
    input.value = '';
}
function openBroadcastModal(id, sem, year) {
    document.getElementById('broadcast_round_id').value = id;
    document.getElementById('broadcast_message').value = `📢 THÔNG BÁO ĐĂNG KÝ HỌC KỲ ${sem} (${year})\n\nCổng đăng ký chính thức đã mở. Các bạn sinh viên đủ điều kiện vui lòng truy cập hệ thống để chọn đề tài và giảng viên hướng dẫn.`;
    document.getElementById('broadcastModal').classList.remove('hidden');
}
function closeBroadcastModal() { document.getElementById('broadcastModal').classList.add('hidden'); }
document.getElementById('broadcastForm').onsubmit = async function(e) {
    e.preventDefault();
    const btn = this.querySelector('button[type="submit"]');
    btn.disabled = true; btn.innerText = 'SENDING...';
    const formData = new FormData(this);
    formData.set('notify_id', formData.get('round_id'));
    formData.set('custom_msg', formData.get('message'));
    const resp = await fetch('registration_rounds.php', { method: 'POST', body: formData });
    if (resp.ok) {
        location.reload();
    } else {
        btn.disabled = false; btn.innerText = 'Gửi thông báo ngay';
        Toast.fire({ icon: 'error', title: 'Không thể gửi thông báo (CSRF hoặc lỗi máy chủ).' });
    }
};

function filterRounds(type, btn) {
    document.querySelectorAll('.filter-btn').forEach(b => {
        b.className = "filter-btn min-h-[2.375rem] border-none bg-transparent px-3.5 py-1.5 rounded-md text-xs font-medium text-slate-600 hover:text-slate-900 transition-colors outline-none whitespace-nowrap cursor-pointer";
    });
    btn.className = "filter-btn min-h-[2.375rem] border-none bg-white px-3.5 py-1.5 rounded-md text-primary shadow-sm text-xs font-medium transition-colors outline-none whitespace-nowrap cursor-pointer";

    const cards = document.querySelectorAll('#roundsGrid > div');
    cards.forEach(card => {
        const text = card.innerText.toLowerCase();
        if (type === 'all') {
            card.style.display = '';
        } else if (type === 'open') {
            card.style.display = text.includes('đang mở') ? '' : 'none';
        } else if (type === 'planning') {
            card.style.display = text.includes('chuẩn bị') ? '' : 'none';
        } else if (type === 'closed') {
            card.style.display = text.includes('đã đóng') ? '' : 'none';
        }
    });
}

document.getElementById('roundSearch').oninput = (e) => {
    const q = e.target.value.toLowerCase();
    document.querySelectorAll('#roundsGrid > div').forEach(card => {
        card.style.display = card.innerText.toLowerCase().includes(q) ? '' : 'none';
    });
};
</script>

<style>
    .animate-entrance { animation: entrance 0.18s cubic-bezier(0.22, 1, 0.36, 1) forwards; }
    @keyframes entrance { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
    .tab-btn.active { border-color: var(--primary); color: #0f172a; }
    .custom-scrollbar::-webkit-scrollbar { width: 4px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
</style>

<?php include '../includes/footer.php'; ?>
