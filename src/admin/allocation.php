<?php
ob_start();
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/AllocationService.php';

use SmartThesis\Modules\Academic\Presentation\AcademicBridge;
use SmartThesis\Modules\Registration\Presentation\RegistrationBridge;
use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

checkRoles(['admin', 'secretary', 'dean']);

// --- XỬ LÝ AJAX: KÍCH HOẠT THUẬT TOÁN ĐIỀU PHỐI (POST + CSRF qua RegistrationBridge) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (($_GET['action'] ?? $_POST['action'] ?? '') === 'run_ai')) {
    header('Content-Type: application/json; charset=utf-8');
    $csrfToken = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
    if (!CsrfManager::validateToken(is_string($csrfToken) ? $csrfToken : null)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Lỗi bảo mật: Token CSRF không hợp lệ hoặc đã hết hạn.']);
        exit;
    }
    try {
        $reqRoundId = isset($_POST['round_id']) && (int)$_POST['round_id'] > 0 ? (int)$_POST['round_id'] : null;
        $result = RegistrationBridge::runAutoAllocation($reqRoundId);
        if ($result->isSuccess()) {
            $data = $result->getData() ?? [];
            echo json_encode([
                'success'                => true,
                'matched'                => (int)($data['matched'] ?? 0),
                'total_pending_students' => (int)($data['total_pending_students'] ?? 0),
                'message'                => (string)($data['message'] ?? 'Thành công.'),
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'matched' => 0,
                'message' => $result->getError() ?? 'Lỗi điều phối tự động.',
            ]);
        }
    } catch (Throwable $e) {
        error_log("[Admin Allocation Error] " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống khi thực thi thuật toán điều phối đề tài.']);
    }
    exit;
}

// --- TRUY XUẤT DỮ LIỆU ĐIỀU PHỐI THỰC TẾ ---
$allRounds = fetchAll("SELECT id, semester, academic_year, status, start_date, end_date FROM registration_rounds ORDER BY id DESC");
$requestedRoundId = isset($_GET['round_id']) ? (int)$_GET['round_id'] : 0;
$roundId = $requestedRoundId > 0 ? $requestedRoundId : (AcademicBridge::getCurrentRound()?->getId() ?? 0);
$alloc_stats = fetchOne("
    SELECT 
        (SELECT COUNT(*) FROM users WHERE role = 'student' AND deleted_at IS NULL AND is_deleted = 0) AS total_students,
        (SELECT COUNT(*) FROM registrations r JOIN topics t ON r.topic_id = t.id WHERE r.section_id IS NULL AND t.type = 'thesis' AND r.status IN ('approved', 'in_progress') AND r.round_id = ?) AS assigned_count,
        (SELECT COUNT(*) FROM registrations r JOIN topics t ON r.topic_id = t.id WHERE r.section_id IS NULL AND t.type = 'thesis' AND r.status = 'pending' AND r.round_id = ?) AS pending_count
", [$roundId, $roundId]);

$proposals = fetchAll("
    SELECT r.id, r.registration_date,
           s.full_name AS student_name, s.username AS mssv, s.gpa, s.class_name,
           l.full_name AS lecturer_name,
           t.title AS topic_title, t.type AS topic_type
    FROM registrations r
    JOIN users s ON r.student_id = s.id
    LEFT JOIN users l ON r.lecturer_id = l.id
    JOIN topics t ON r.topic_id = t.id
    WHERE r.status = 'pending'
      AND r.section_id IS NULL
      AND t.type = 'thesis'
      AND t.deleted_at IS NULL
      AND r.round_id = ?
    ORDER BY (s.gpa IS NULL) ASC, s.gpa DESC, r.id ASC
", [$roundId]);

$highGpaCount = 0;
$unassignedLectCount = 0;
foreach ($proposals as $prop) {
    if ($prop['gpa'] !== null && (float)$prop['gpa'] >= 3.2) {
        $highGpaCount++;
    }
    if (empty($prop['lecturer_name'])) {
        $unassignedLectCount++;
    }
}

$page_title = 'Điều phối Nguyện vọng Thực tế - Smart-Thesis';
include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="space-y-4 pb-16 max-w-[1440px] mx-auto px-4 sm:px-6 py-3 animate-entrance">
    <!-- Compact Executive Command Header -->
    <header class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pb-3 border-b border-slate-200 dark:border-slate-800">
        <div class="min-w-0">
            <div class="inline-flex items-center gap-1.5 text-xs font-medium text-primary dark:text-blue-400 mb-1">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">hub</span>
                <span>Gale-Shapley MatchMaker · Khớp cặp theo GPA &amp; Chỉ tiêu GV</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">
                Điều phối nguyện vọng thực tế
            </h1>
            <p class="text-slate-500 dark:text-slate-400 mt-0.5 text-xs sm:text-sm font-normal mb-0">
                Sẵn sàng xử lý <strong class="text-slate-800 dark:text-slate-200 tabular-nums font-semibold"><?= (int)$alloc_stats['pending_count'] ?></strong> hồ sơ đang chờ điều phối từ hàng đợi thực tế.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <select id="roundSelector" aria-label="Chọn đợt học vụ" onchange="window.location.href='?round_id='+this.value" class="px-3 py-2 min-h-[2.5rem] bg-white dark:bg-slate-900 border border-slate-200 text-slate-700 dark:text-slate-200 rounded-lg font-medium text-xs shadow-sm cursor-pointer">
                <?php foreach ($allRounds as $ar): ?>
                    <option value="<?= (int)$ar['id'] ?>" <?= (int)$ar['id'] === $roundId ? 'selected' : '' ?>>
                        Đợt #<?= (int)$ar['id'] ?>: <?= htmlE($ar['semester'] . ' (' . $ar['academic_year'] . ')') ?> [<?= htmlE($ar['status']) ?>]
                    </option>
                <?php endforeach; ?>
            </select>
            <a href="registration_rounds.php" class="inline-flex items-center justify-center gap-1.5 min-h-[44px] lg:min-h-[2.375rem] flex-none px-4 py-2 bg-white dark:bg-slate-900 border border-slate-200 text-slate-700 dark:text-slate-200 rounded-lg font-medium text-xs hover:bg-slate-50 transition-colors no-underline shadow-sm">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">event_repeat</span>
                <span>Đợt đăng ký</span>
            </a>
            <button id="btnRunAI" type="button" onclick="window.runGaleShapley()" class="inline-flex items-center justify-center gap-1.5 min-h-[44px] lg:min-h-[2.375rem] flex-none px-4 py-2 bg-slate-900 hover:bg-primary text-white font-medium rounded-lg transition-colors shadow-sm text-xs border-none cursor-pointer">
                <span class="material-symbols-outlined text-[17px]" aria-hidden="true">auto_awesome</span>
                <span>Kích hoạt điều phối</span>
            </button>
        </div>
    </header>

    <!-- Compact 3-Column Executive Bento KPI Grid -->
    <div class="st-kpi-grid !mb-0">
        <!-- Card 1: North Star Dark Focal -->
        <button type="button" onclick="window.setAllocFilter('all')" class="st-kpi-card relative overflow-hidden bg-slate-900 text-white border border-slate-800 text-left w-full appearance-none cursor-pointer transition-colors">
            <div class="st-kpi-head w-full">
                <span class="st-kpi-label text-rose-300">Hàng đợi chờ duyệt</span>
                <span class="st-kpi-icon bg-rose-500/20 text-rose-300 border border-rose-400/30">
                    <span class="material-symbols-outlined" aria-hidden="true">pending_actions</span>
                </span>
            </div>
            <div class="st-kpi-metric-row">
                <span class="st-kpi-value text-white tabular-nums"><?= number_format((int)$alloc_stats['pending_count']) ?></span>
                <span class="text-xs font-medium text-rose-300">hồ sơ</span>
            </div>
            <p class="st-kpi-sub text-slate-300">Đang hiển thị toàn bộ danh sách ưu tiên theo GPA</p>
        </button>

        <!-- Card 2: Matched / Approved -->
        <div class="st-kpi-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
            <div class="st-kpi-head">
                <span class="st-kpi-label text-slate-500">Hồ sơ đã khớp ổn định</span>
                <span class="st-kpi-icon bg-emerald-50 text-emerald-600">
                    <span class="material-symbols-outlined" aria-hidden="true">task_alt</span>
                </span>
            </div>
            <div class="st-kpi-metric-row">
                <span class="st-kpi-value text-emerald-600 tabular-nums"><?= number_format((int)$alloc_stats['assigned_count']) ?></span>
                <span class="text-xs font-medium text-slate-500">đăng ký</span>
            </div>
            <p class="st-kpi-sub text-slate-500">Đã phân công giảng viên hướng dẫn chính thức</p>
        </div>

        <!-- Card 3: Total Students -->
        <div class="st-kpi-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
            <div class="st-kpi-head">
                <span class="st-kpi-label text-slate-500">Tổng sinh viên</span>
                <span class="st-kpi-icon bg-primary/10 text-primary">
                    <span class="material-symbols-outlined" aria-hidden="true">diversity_3</span>
                </span>
            </div>
            <div class="st-kpi-metric-row">
                <span class="st-kpi-value text-slate-900 dark:text-white tabular-nums"><?= number_format((int)$alloc_stats['total_students']) ?></span>
                <span class="text-xs font-medium text-slate-500">tài khoản</span>
            </div>
            <p class="st-kpi-sub text-slate-500">Sinh viên đang hoạt động trong hệ thống</p>
        </div>
    </div>

    <!-- Sticky Toolbar -->
    <div class="sticky top-4 z-40 bg-white/95 dark:bg-slate-900/95 backdrop-blur-sm p-2.5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col lg:flex-row items-center justify-between gap-2.5 min-w-0 max-w-full">
        <div class="flex items-center gap-1 p-1 bg-slate-100 dark:bg-slate-800 rounded-lg border border-slate-200 overflow-x-auto no-scrollbar w-full lg:w-auto lg:shrink-0 max-w-full">
            <button type="button" onclick="window.setAllocFilter('all')" id="alloc-seg-all" class="alloc-seg-btn px-3.5 py-1.5 rounded-md text-xs font-medium text-slate-900 bg-white shadow-sm transition-colors whitespace-nowrap border-none cursor-pointer">
                Tất cả (<?= count($proposals) ?>)
            </button>
            <button type="button" onclick="window.setAllocFilter('high_gpa')" id="alloc-seg-high_gpa" class="alloc-seg-btn px-3.5 py-1.5 rounded-md text-xs font-medium text-slate-500 hover:text-slate-900 transition-colors whitespace-nowrap bg-transparent border-none cursor-pointer">
                GPA &ge; 3.2 (<?= (int)$highGpaCount ?>)
            </button>
            <button type="button" onclick="window.setAllocFilter('no_lecturer')" id="alloc-seg-no_lecturer" class="alloc-seg-btn px-3.5 py-1.5 rounded-md text-xs font-medium text-slate-500 hover:text-slate-900 transition-colors whitespace-nowrap bg-transparent border-none cursor-pointer">
                Chưa có GV (<?= (int)$unassignedLectCount ?>)
            </button>
        </div>

        <input type="hidden" id="allocFilterType" value="all">

        <div class="flex items-center gap-2 w-full lg:w-auto lg:flex-1 min-w-0 justify-end">
            <div class="relative flex-1 min-w-0 lg:max-w-sm">
                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-[17px] pointer-events-none" aria-hidden="true">search</span>
                <input type="search" id="allocSearchInput" oninput="window.filterAllocRows()" aria-label="Tìm kiếm sinh viên, MSSV, giảng viên hoặc đề tài" placeholder="Tìm tên SV, MSSV, GVHD, đề tài..."
                       class="w-full pl-9 pr-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 rounded-lg text-xs font-medium text-slate-800 outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary transition-colors">
            </div>
            <button type="button" onclick="window.resetAllocFilters()" aria-label="Đặt lại bộ lọc" title="Đặt lại bộ lọc" class="w-9 h-9 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 hover:text-slate-900 flex items-center justify-center shrink-0 border border-slate-200 cursor-pointer transition-colors">
                <span class="material-symbols-outlined text-[17px]" aria-hidden="true">refresh</span>
            </button>
        </div>
    </div>

    <!-- Priority Queue Table + Client-Side Pagination -->
    <div class="st-no-compact bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
        <div class="overflow-x-auto no-scrollbar">
            <table class="w-full min-w-[720px] lg:min-w-0 text-left border-collapse" id="allocTable">
                <thead>
                    <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-50 text-xs font-medium text-slate-500">
                        <th class="py-3 px-4">Sinh viên</th>
                        <th class="py-3 px-3">GPA</th>
                        <th class="py-3 px-3">Nguyện vọng GV</th>
                        <th class="py-3 px-3">Đề tài đăng ký</th>
                        <th class="py-3 px-4 text-right">Trạng thái</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60 text-xs">
                    <?php if (empty($proposals)): ?>
                        <tr>
                            <td colspan="5" class="py-12 text-center text-slate-500 font-medium">
                                <span class="material-symbols-outlined text-4xl block mx-auto mb-2 text-emerald-500" aria-hidden="true">task_alt</span>
                                Tất cả hồ sơ đã được điều phối thành công.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($proposals as $p):
                            $rawName = trim((string)($p['student_name'] ?? 'S'));
                            $avatarChar = mb_strtoupper(mb_substr($rawName, 0, 1, 'UTF-8'), 'UTF-8');
                            $hasLecturer = !empty($p['lecturer_name']);
                            $lectLabel = $hasLecturer ? (string)$p['lecturer_name'] : 'Chưa chọn GV';
                            $topicLabel = !empty($p['topic_title']) ? (string)$p['topic_title'] : 'Chưa chọn đề tài';
                            $gpaVal = $p['gpa'] !== null ? (float)$p['gpa'] : null;
                        ?>
                            <tr class="alloc-row hover:bg-slate-50/80 transition-colors"
                                data-filtered="1"
                                data-gpa="<?= $gpaVal !== null ? number_format($gpaVal, 2, '.', '') : '' ?>"
                                data-no-lect="<?= $hasLecturer ? '0' : '1' ?>"
                                data-search="<?= htmlE(mb_strtolower($rawName . ' ' . $p['mssv'] . ' ' . $lectLabel . ' ' . $topicLabel . ' #' . $p['id'], 'UTF-8')) ?>">
                                <td class="py-3 px-4">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-9 h-9 rounded-lg bg-slate-900 text-white font-semibold flex items-center justify-center text-xs shrink-0">
                                            <?= htmlE($avatarChar) ?>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="font-semibold text-slate-900 dark:text-white"><?= htmlE($rawName) ?></div>
                                            <div class="text-xs font-mono font-normal text-slate-500 tabular-nums">
                                                <?= htmlE($p['mssv']) ?> · #<?= (int)$p['id'] ?>
                                                <?php if (!empty($p['class_name'])): ?>
                                                    · <?= htmlE($p['class_name']) ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 px-3 tabular-nums font-mono">
                                    <?php if ($gpaVal !== null): ?>
                                        <span class="text-sm font-semibold <?= $gpaVal >= 3.2 ? 'text-emerald-600' : 'text-primary' ?>">
                                            <?= number_format($gpaVal, 2) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-xs font-normal text-slate-400">Chưa có</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 px-3">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-medium <?= $hasLecturer ? 'bg-slate-100 text-slate-700' : 'bg-rose-50 text-rose-700 border border-rose-200' ?>">
                                        <?= htmlE($lectLabel) ?>
                                    </span>
                                </td>
                                <td class="py-3 px-3 max-w-md">
                                    <div class="font-normal text-slate-700 dark:text-slate-300 leading-snug line-clamp-2" title="<?= htmlE($topicLabel) ?>">
                                        <?= htmlE($topicLabel) ?>
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 bg-amber-50 text-amber-800 rounded-md text-xs font-medium border border-amber-200">
                                        Chờ điều phối
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr id="allocEmptyFilterRow" style="display: none;">
                            <td colspan="5" class="py-10 text-center text-slate-500">
                                <p class="text-xs font-medium text-slate-600">Không có hồ sơ khớp bộ lọc hiện tại.</p>
                                <button type="button" onclick="window.resetAllocFilters()" class="mt-2 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-medium border border-slate-200 cursor-pointer transition-colors">Đặt lại bộ lọc</button>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="px-4 py-3 border-t border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-slate-500">
            <div class="flex flex-wrap items-center gap-3">
                <span>
                    Hiển thị <strong id="allocVisibleCount" class="text-slate-900 tabular-nums">0</strong> / <strong id="allocTotalCount" class="text-slate-900 tabular-nums"><?= count($proposals) ?></strong> hồ sơ pending
                </span>
                <label class="inline-flex items-center gap-1.5 font-medium">
                    <span>Mỗi trang:</span>
                    <select id="allocPageSize" aria-label="Số hồ sơ mỗi trang" onchange="window.changeAllocPageSize(this.value)" class="px-2 py-1 bg-white border border-slate-200 rounded-lg text-xs font-medium text-slate-700 cursor-pointer">
                        <option value="15" selected>15</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="all">Tất cả</option>
                    </select>
                </label>
            </div>
            <div id="allocPagination" class="flex flex-wrap items-center gap-1"></div>
        </div>
    </div>
</div>

<script>
(() => {
    const csrfToken = <?= json_encode(CsrfManager::generateToken(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    let currentPage = 1;
    let pageSize = 15;

    function renderPagination(totalFiltered, totalPages) {
        const container = document.getElementById('allocPagination');
        if (!container) return;
        while (container.firstChild) container.removeChild(container.firstChild);
        if (totalFiltered === 0 || pageSize <= 0 || totalPages <= 1) return;

        const addBtn = (label, target, active = false, disabled = false) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.textContent = label;
            btn.disabled = disabled;
            btn.className = active
                ? 'px-2.5 py-1 rounded-lg text-xs font-medium bg-slate-900 text-white border-none cursor-pointer'
                : 'px-2.5 py-1 rounded-lg text-xs font-medium bg-white text-slate-600 border border-slate-200 hover:bg-slate-100 disabled:opacity-40 cursor-pointer';
            if (!disabled && !active) btn.onclick = () => window.goToAllocPage(target);
            container.appendChild(btn);
        };

        addBtn('‹', currentPage - 1, false, currentPage <= 1);
        for (let p = 1; p <= totalPages; p++) {
            addBtn(String(p), p, p === currentPage, false);
        }
        addBtn('›', currentPage + 1, false, currentPage >= totalPages);
    }

    function applyFilterAndPaginate(resetToFirst = false) {
        if (resetToFirst) currentPage = 1;
        const filterType = document.getElementById('allocFilterType')?.value || 'all';
        const q = (document.getElementById('allocSearchInput')?.value || '').toLowerCase().trim();
        const rows = Array.from(document.querySelectorAll('.alloc-row'));
        const matched = [];

        rows.forEach(row => {
            const searchHay = row.getAttribute('data-search') || '';
            const gpaStr = row.getAttribute('data-gpa') || '';
            const noLect = row.getAttribute('data-no-lect') === '1';
            const gpaVal = gpaStr !== '' ? parseFloat(gpaStr) : null;

            const matchSearch = q === '' || searchHay.includes(q);
            let matchFilter = true;
            if (filterType === 'high_gpa') matchFilter = gpaVal !== null && gpaVal >= 3.2;
            else if (filterType === 'no_lecturer') matchFilter = noLect;

            const isMatch = matchSearch && matchFilter;
            row.setAttribute('data-filtered', isMatch ? '1' : '0');
            if (isMatch) matched.push(row);
            else row.style.display = 'none';
        });

        const totalFiltered = matched.length;
        const effectiveSize = pageSize > 0 ? pageSize : Math.max(1, totalFiltered);
        const totalPages = Math.max(1, Math.ceil(totalFiltered / effectiveSize));
        if (currentPage > totalPages) currentPage = totalPages;

        const startIdx = (currentPage - 1) * effectiveSize;
        const endIdx = startIdx + effectiveSize;
        let visibleCount = 0;

        matched.forEach((row, idx) => {
            if (idx >= startIdx && idx < endIdx) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        const emptyRow = document.getElementById('allocEmptyFilterRow');
        if (emptyRow) emptyRow.style.display = totalFiltered === 0 ? '' : 'none';

        const visEl = document.getElementById('allocVisibleCount');
        const totEl = document.getElementById('allocTotalCount');
        if (visEl) visEl.textContent = totalFiltered === 0 ? '0' : `${startIdx + 1}–${startIdx + visibleCount}`;
        if (totEl) totEl.textContent = String(totalFiltered);

        renderPagination(totalFiltered, totalPages);
    }

    function setAllocFilter(type) {
        const input = document.getElementById('allocFilterType');
        if (input) input.value = type;
        document.querySelectorAll('.alloc-seg-btn').forEach(b => {
            b.classList.remove('bg-white', 'text-slate-900', 'shadow-sm');
            b.classList.add('text-slate-500');
        });
        const activeBtn = document.getElementById('alloc-seg-' + type);
        if (activeBtn) {
            activeBtn.classList.remove('text-slate-500');
            activeBtn.classList.add('bg-white', 'text-slate-900', 'shadow-sm');
        }
        applyFilterAndPaginate(true);
    }

    function filterAllocRows() {
        applyFilterAndPaginate(true);
    }

    function resetAllocFilters() {
        const searchEl = document.getElementById('allocSearchInput');
        if (searchEl) searchEl.value = '';
        setAllocFilter('all');
    }

    function goToAllocPage(p) {
        currentPage = Math.max(1, Number(p) || 1);
        applyFilterAndPaginate(false);
    }

    function changeAllocPageSize(val) {
        pageSize = val === 'all' ? 0 : Math.max(1, parseInt(val, 10) || 15);
        applyFilterAndPaginate(true);
    }

    async function runGaleShapley() {
        const result = await Swal.fire({
            title: 'Kích hoạt AI MatchMaker?',
            text: "Thuật toán sẽ ưu tiên sinh viên GPA cao và khớp cặp dựa trên Quota của Giảng viên.",
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Bắt đầu điều phối',
            cancelButtonText: 'Hủy',
            customClass: { popup: 'rounded-2xl p-6', confirmButton: 'rounded-lg bg-primary text-white font-medium px-5 py-2.5 border-none', cancelButton: 'rounded-lg font-medium px-5 py-2.5 border-none' }
        });

        if (result.isConfirmed) {
            Swal.fire({
                title: 'Hệ thống đang tính toán...',
                html: 'Đang áp dụng thuật toán Gale-Shapley cho danh sách nguyện vọng.',
                allowOutsideClick: false,
                didOpen: () => { Swal.showLoading(); }
            });

            try {
                const formData = new FormData();
                formData.append('csrf_token', csrfToken);
                formData.append('round_id', String(<?= (int)$roundId ?>));
                const response = await fetch('?action=run_ai', { method: 'POST', body: formData });
                const data = await response.json();

                if (data.success) {
                    Swal.fire({
                        title: 'Điều phối thành công',
                        text: data.message,
                        icon: 'success',
                        customClass: { popup: 'rounded-2xl' }
                    }).then(() => { location.reload(); });
                } else {
                    Swal.fire({ title: 'Lỗi thuật toán', text: data.message, icon: 'error' });
                }
            } catch (e) {
                Swal.fire({ title: 'Lỗi kết nối', text: 'Không thể kết nối đến máy chủ điều phối.', icon: 'error' });
            }
        }
    }

    window.runGaleShapley = runGaleShapley;
    window.setAllocFilter = setAllocFilter;
    window.filterAllocRows = filterAllocRows;
    window.resetAllocFilters = resetAllocFilters;
    window.goToAllocPage = goToAllocPage;
    window.changeAllocPageSize = changeAllocPageSize;

    applyFilterAndPaginate(true);
})();
</script>

<style>
    .animate-entrance { animation: entrance 0.18s cubic-bezier(0.22, 1, 0.36, 1) forwards; }
    @keyframes entrance { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
</style>

<?php include '../includes/footer.php'; ?>
