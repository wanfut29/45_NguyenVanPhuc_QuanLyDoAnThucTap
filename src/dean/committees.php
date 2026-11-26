<?php
// dean/committees.php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/DefenseService.php';

use SmartThesis\Modules\Defense\Domain\DefenseSchedulingPolicy;
use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

checkRole('dean');
$page_title = 'Phê duyệt Hội đồng';

$deanId = (int)currentUser();
$deanUserRow = fetchOne("SELECT department FROM users WHERE id = ? LIMIT 1", [$deanId]);
if (!$deanUserRow) {
    if (file_exists(__DIR__ . '/../includes/error_page.php')) {
        require_once __DIR__ . '/../includes/error_page.php';
        render_error_page(403, 'Không đủ thẩm quyền', 'Không xác định được hồ sơ Trưởng khoa hợp lệ.', 'dashboard.php');
    }
    http_response_code(403);
    exit('Forbidden');
}
$deanDepartment = trim((string)($deanUserRow['department'] ?? ''));
$allowedDepts = DefenseSchedulingPolicy::allowedDepartmentVariants($deanDepartment);
$deptWhereSql = '1=1';
$deptParams = [];
if ($allowedDepts !== null) {
    $deptPh = implode(',', array_fill(0, count($allowedDepts), '?'));
    $deptWhereSql = "LOWER(TRIM(COALESCE(s.department, ''))) IN ({$deptPh})";
    $deptParams = $allowedDepts;
}

// Xử lý Phê duyệt / Từ chối
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!\SmartThesis\Shared\Infrastructure\Security\CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        setFlash('error', 'Lỗi bảo mật: CSRF token không hợp lệ hoặc đã hết hạn.');
        redirect('committees.php');
    }

    $defense_id = (int)($_POST['defense_id'] ?? 0);
    $action = (string)($_POST['action'] ?? '');

    $targetScope = fetchOne("
        SELECT s.department
        FROM defenses d
        JOIN registrations r ON d.registration_id = r.id
        JOIN users s ON r.student_id = s.id
        WHERE d.id = ? AND d.deleted_at IS NULL AND d.status != 'cancelled'
        LIMIT 1
    ", [$defense_id]);

    if (!$targetScope) {
        setFlash('error', 'Không tìm thấy hội đồng bảo vệ hợp lệ.');
        redirect('committees.php');
    }

    if (!DefenseSchedulingPolicy::canDeanAccessDepartment($deanDepartment, $targetScope['department'] ?? null)) {
        if (file_exists(__DIR__ . '/../includes/error_page.php')) {
            require_once __DIR__ . '/../includes/error_page.php';
            render_error_page(403, 'Không đủ thẩm quyền', 'Bạn không có quyền phê duyệt hội đồng thuộc khoa/bộ môn khác.', 'committees.php');
        }
        http_response_code(403);
        exit('Bạn không có quyền phê duyệt hội đồng thuộc khoa/bộ môn khác.');
    }

    $result = \SmartThesis\Modules\Defense\Presentation\DefenseBridge::approveDefenseResolution(
        $defense_id,
        currentUser(),
        [currentRole()],
        $action
    );

    if ($result->isSuccess()) {
        if ($action === 'approve') {
            setFlash('success', 'Đã Ký duyệt Hội đồng thành công! Thông báo đã được gửi tới sinh viên và giảng viên.');
        } else {
            setFlash('success', 'Đã từ chối Hội đồng này. Giáo vụ sẽ nhận được thông báo để điều chỉnh.');
        }
    } else {
        setFlash('error', $result->getError());
    }

    redirect('committees.php');
}

// Cấu hình Phân trang & Giới hạn hiển thị
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
$allowed_limits = [10, 20, 50, 100];
if (!in_array($limit, $allowed_limits)) $limit = 10;
$offset = ($page - 1) * $limit;

// Đếm tổng số lượng trong phạm vi khoa/bộ môn của Trưởng khoa
$total_records = (int)(fetchOne("
    SELECT COUNT(*) as total 
    FROM defenses d
    JOIN registrations r ON d.registration_id = r.id
    JOIN users s ON r.student_id = s.id
    WHERE d.deleted_at IS NULL
      AND d.status != 'cancelled'
      AND (d.dean_approval_status = 'pending' OR d.dean_approval_status = 'rejected')
      AND {$deptWhereSql}
", $deptParams)['total'] ?? 0);
$total_pages = ceil($total_records / $limit);

// Lấy danh sách Hội đồng cần duyệt (có phân trang)
$pending_committees = fetchAll("
    SELECT d.*, s.full_name as student_name, s.username as student_code, t.title as topic_title
    FROM defenses d
    JOIN registrations r ON d.registration_id = r.id
    JOIN users s ON r.student_id = s.id
    JOIN topics t ON r.topic_id = t.id
    WHERE d.deleted_at IS NULL
      AND d.status != 'cancelled'
      AND (d.dean_approval_status = 'pending' OR d.dean_approval_status = 'rejected')
      AND {$deptWhereSql}
    ORDER BY d.dean_approval_status = 'pending' DESC, d.defense_date ASC
    LIMIT $limit OFFSET $offset
", $deptParams);

// Lấy thành viên hội đồng cho các đề tài trên
if (!empty($pending_committees)) {
    $ids = array_column($pending_committees, 'id');
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $members = fetchAll("
        SELECT u.full_name, u.academic_rank, dcm.council_role, dcm.defense_id
        FROM defense_council_members dcm
        JOIN users u ON dcm.lecturer_id = u.id
        WHERE dcm.defense_id IN ($placeholders)
        ORDER BY FIELD(dcm.council_role, 'Chủ tịch', 'Thư ký', 'Phản biện', 'Ủy viên')
    ", $ids);

    $members_by_id = [];
    foreach ($members as $m) $members_by_id[$m['defense_id']][] = $m;

    foreach ($pending_committees as &$c) {
        $c['council'] = $members_by_id[$c['id']] ?? [];
    }
}

$committeeStats = fetchOne("
    SELECT COUNT(*) AS total,
           SUM(CASE WHEN d.dean_approval_status = 'approved' THEN 1 ELSE 0 END) AS approved,
           SUM(CASE WHEN d.dean_approval_status = 'pending' THEN 1 ELSE 0 END) AS pending,
           SUM(CASE WHEN d.dean_approval_status = 'rejected' THEN 1 ELSE 0 END) AS rejected
    FROM defenses d
    JOIN registrations r ON d.registration_id = r.id
    JOIN users s ON r.student_id = s.id
    WHERE d.deleted_at IS NULL AND d.status != 'cancelled' AND {$deptWhereSql}
", $deptParams) ?: ['total' => 0, 'approved' => 0, 'pending' => 0, 'rejected' => 0];
$committeeApprovedPct = (int)($committeeStats['total'] ?? 0) > 0
    ? round(((int)($committeeStats['approved'] ?? 0) / (int)$committeeStats['total']) * 100, 1)
    : null;

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">
<header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1 border-b border-slate-200 dark:border-slate-800 pb-4">
    <div class="min-w-0">
        <div class="flex items-center gap-2 text-xs font-medium text-primary dark:text-blue-400 mb-1">
            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">gavel</span>
            <span>Điều hành bảo vệ · Hành chính hội đồng</span>
        </div>
        <h1 class="text-2xl sm:text-3xl font-semibold font-headline text-slate-900 dark:text-white tracking-tight m-0">Phê duyệt hội đồng bảo vệ</h1>
        <p class="text-slate-500 dark:text-slate-400 text-xs sm:text-sm font-normal mt-1 mb-0">Thực hiện ký duyệt các thành phần hội đồng và lịch trình bảo vệ chính thức.</p>
    </div>
    <div class="flex items-center gap-2.5 shrink-0">
        <button type="button" onclick="openAutoScheduleModal()" class="st-btn-primary px-4 py-2 min-h-[2.5rem] bg-primary text-white font-medium rounded-lg hover:bg-blue-700 transition-colors inline-flex items-center gap-2 text-xs shadow-sm border-none cursor-pointer">
            <span class="material-symbols-outlined text-[18px]">magic_button</span> Xếp lịch tự động (AI)
        </button>
    </div>
</header>

<!-- 4-Column KPI Row -->
<div class="st-kpi-grid st-kpi-grid-4">
    <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
        <div class="st-kpi-head">
            <span class="st-kpi-label text-xs font-medium text-slate-500">Tổng hội đồng</span>
            <span class="st-kpi-icon rounded-lg bg-blue-50 text-primary"><span class="material-symbols-outlined">gavel</span></span>
        </div>
        <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= (int)($committeeStats['total'] ?? 0) ?></div>
        <p class="st-kpi-sub text-slate-500">Buổi bảo vệ đã lập lịch trong hệ thống</p>
    </div>
    <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
        <div class="st-kpi-head">
            <span class="st-kpi-label text-xs font-medium text-slate-500">Chờ phê duyệt</span>
            <span class="st-kpi-icon rounded-lg bg-amber-50 text-amber-600"><span class="material-symbols-outlined">pending</span></span>
        </div>
        <div class="st-kpi-value text-amber-600 font-headline tabular-nums"><?= (int)($committeeStats['pending'] ?? 0) ?></div>
        <p class="st-kpi-sub text-slate-500">Đang đợi chữ ký số Trưởng khoa</p>
    </div>
    <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
        <div class="st-kpi-head">
            <span class="st-kpi-label text-xs font-medium text-slate-500">Đã ký duyệt</span>
            <span class="st-kpi-icon rounded-lg bg-emerald-50 text-emerald-600"><span class="material-symbols-outlined">verified</span></span>
        </div>
        <div class="st-kpi-value text-emerald-600 font-headline tabular-nums"><?= (int)($committeeStats['approved'] ?? 0) ?></div>
        <p class="st-kpi-sub text-slate-500">Quyết định hội đồng có hiệu lực</p>
    </div>
    <div class="st-kpi-card bg-slate-900 text-white border border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
        <div class="st-kpi-head">
            <span class="st-kpi-label text-xs font-medium text-slate-400">Tỷ lệ ký duyệt</span>
            <span class="st-kpi-icon rounded-lg bg-white/10 text-blue-300"><span class="material-symbols-outlined">draw</span></span>
        </div>
        <div class="st-kpi-value text-white font-headline tabular-nums"><?= $committeeApprovedPct !== null ? htmlE($committeeApprovedPct . '%') : 'Chưa có dữ liệu' ?></div>
        <p class="st-kpi-sub text-slate-400">Yêu cầu chỉnh sửa: <?= (int)($committeeStats['rejected'] ?? 0) ?> hội đồng</p>
    </div>
</div>

<?php if (hasFlash('success')): ?>
    <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl p-4 flex items-center gap-3 mb-6 shadow-sm">
        <span class="material-symbols-outlined text-emerald-600">check_circle</span>
        <span class="font-medium text-sm"><?= htmlE(getFlash('success')) ?></span>
    </div>
<?php endif; ?>
<?php if (hasFlash('error')): ?>
    <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl p-4 flex items-center gap-3 mb-6 shadow-sm" role="alert">
        <span class="material-symbols-outlined text-rose-600">error</span>
        <span class="font-medium text-sm"><?= htmlE(getFlash('error')) ?></span>
    </div>
<?php endif; ?>

<div class="space-y-5">
    <?php if (empty($pending_committees)): ?>
        <div class="bg-white dark:bg-slate-900 rounded-xl p-10 sm:p-12 shadow-sm border border-slate-200 dark:border-slate-800 text-center flex flex-col items-center justify-center">
            <div class="w-16 h-16 rounded-xl bg-slate-100 dark:bg-slate-800 mb-4 flex items-center justify-center">
                <span class="material-symbols-outlined text-slate-400 text-4xl">task_alt</span>
            </div>
            <h2 class="text-lg font-semibold font-headline text-slate-900 dark:text-white mb-1">Tất cả đã xử lý</h2>
            <p class="text-slate-500 max-w-md text-xs sm:text-sm m-0">Hiện tại không có hội đồng nào đang đợi phê duyệt hoặc ký số.</p>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 gap-3.5">
            <?php foreach ($pending_committees as $c): ?>
                <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
                    <div class="p-5 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
                        <div class="flex items-center gap-4 flex-1 w-full lg:w-auto min-w-0">
                            <!-- Date Block -->
                            <div class="flex flex-col items-center justify-center w-16 h-16 rounded-lg bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 shrink-0 tabular-nums">
                                <span class="text-xs font-medium text-slate-500"><?= date('M', strtotime($c['defense_date'])) ?></span>
                                <span class="text-xl font-semibold text-slate-900 dark:text-white leading-none"><?= date('d', strtotime($c['defense_date'])) ?></span>
                                <span class="text-[11px] font-mono text-primary mt-0.5"><?= date('Y', strtotime($c['defense_date'])) ?></span>
                            </div>

                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2 mb-0.5 flex-wrap">
                                    <h2 class="text-base font-semibold text-slate-900 dark:text-white truncate m-0"><?= htmlE($c['student_name']) ?></h2>
                                    <span class="text-xs font-mono font-medium text-slate-500 tabular-nums">(<?= htmlE($c['student_code']) ?>)</span>
                                </div>
                                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 truncate mb-0"><?= htmlE($c['topic_title']) ?></p>
                                <div class="flex flex-wrap items-center gap-3 mt-1.5">
                                    <div class="flex items-center gap-1.5 text-xs font-medium text-slate-500">
                                        <span class="material-symbols-outlined text-[15px]">meeting_room</span>
                                        <?= htmlE($c['location']) ?>
                                    </div>
                                    <span class="text-slate-300">·</span>
                                    <div class="flex items-center gap-1 text-xs font-medium <?= $c['dean_approval_status'] == 'pending' ? 'text-amber-600' : 'text-rose-600' ?>">
                                        <span class="material-symbols-outlined text-[14px]"><?= $c['dean_approval_status'] == 'pending' ? 'pending' : 'cancel' ?></span>
                                        <?= $c['dean_approval_status'] == 'pending' ? 'Đợi duyệt' : 'Yêu cầu sửa' ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-2.5 w-full lg:w-auto shrink-0">
                            <button type="button"
                                onclick='openDefenseModal(<?= json_encode($c, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>)'
                                class="flex-1 lg:flex-none min-h-[2.5rem] px-4 py-2 bg-slate-900 dark:bg-slate-800 text-white font-medium rounded-lg shadow-sm hover:bg-primary transition-colors flex items-center justify-center gap-2 text-xs border-none cursor-pointer">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">visibility</span> Kiểm duyệt hội đồng
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Pagination & Limit Footer -->
        <div class="mt-6 bg-white dark:bg-slate-900 p-4 sm:p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col md:flex-row items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="flex items-center gap-2">
                    <label for="committees-limit-select" class="text-xs font-medium text-slate-500">Hiển thị</label>
                    <?php
                    $query_params = $_GET;
                    unset($query_params['limit'], $query_params['page']);
                    $base_url = '?' . http_build_query($query_params);
                    ?>
                    <select id="committees-limit-select" aria-label="Số bản ghi mỗi trang" onchange="window.location.href='<?= htmlE($base_url) ?>&page=1&limit=' + this.value" class="bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3 py-1.5 text-xs font-medium text-slate-700 dark:text-slate-200 outline-none cursor-pointer">
                        <?php foreach ($allowed_limits as $al): ?>
                            <option value="<?= $al ?>" <?= $limit == $al ? 'selected' : '' ?>><?= $al ?> bản ghi</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="h-4 w-px bg-slate-200 dark:bg-slate-700"></div>
                <div class="text-xs font-medium text-slate-500 tabular-nums">
                    Bản ghi <?= $offset + 1 ?> - <?= min($offset + $limit, $total_records) ?> của <?= $total_records ?>
                </div>
            </div>

            <?php if ($total_pages > 1): ?>
                <div class="flex items-center gap-1">
                    <?php
                    $pagination_url = '?' . htmlE(http_build_query(array_merge($_GET, ['limit' => $limit])));
                    ?>
                    <?php if ($page > 1): ?>
                        <a href="<?= $pagination_url ?>&amp;page=<?= (int)($page - 1) ?>" aria-label="Trang trước" class="w-9 h-9 rounded-lg flex items-center justify-center border border-slate-200 dark:border-slate-700 text-slate-600 hover:bg-primary hover:text-white transition-colors no-underline">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">chevron_left</span>
                        </a>
                    <?php endif; ?>

                    <?php
                    $start = max(1, $page - 2);
                    $end = min($total_pages, $page + 2);
                    for ($i = $start; $i <= $end; $i++):
                    ?>
                        <a href="<?= $pagination_url ?>&amp;page=<?= (int)$i ?>" class="w-9 h-9 rounded-lg flex items-center justify-center border font-medium text-xs transition-colors no-underline tabular-nums <?= $i == $page ? 'bg-primary text-white border-primary shadow-sm' : 'border-slate-200 dark:border-slate-700 text-slate-600 hover:bg-slate-50 hover:text-primary' ?>">
                            <?= (int)$i ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($page < $total_pages): ?>
                        <a href="<?= $pagination_url ?>&amp;page=<?= (int)($page + 1) ?>" aria-label="Trang sau" class="w-9 h-9 rounded-lg flex items-center justify-center border border-slate-200 dark:border-slate-700 text-slate-600 hover:bg-primary hover:text-white transition-colors no-underline">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">chevron_right</span>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Defense Review Modal -->
<div id="defenseModal" class="hidden fixed inset-0 z-[100] bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4 overflow-y-auto">
    <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-lg w-full max-w-2xl overflow-hidden border border-slate-200 dark:border-slate-800">
        <!-- Modal Header -->
        <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex justify-between items-center bg-slate-50/70 dark:bg-slate-800/40">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-blue-50 text-primary flex items-center justify-center">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">assignment_turned_in</span>
                </div>
                <h2 class="text-base font-semibold font-headline m-0 text-slate-900 dark:text-white">Chi tiết hội đồng</h2>
            </div>
            <button type="button" onclick="closeDefenseModal()" aria-label="Đóng chi tiết hội đồng" class="w-9 h-9 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-500 hover:text-rose-600 hover:border-rose-300 transition-colors flex items-center justify-center bg-white dark:bg-slate-800 cursor-pointer">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
            </button>
        </div>

        <div class="p-6">
            <!-- Candidate Section -->
            <div class="mb-6">
                <p class="text-xs font-medium text-slate-500 mb-2 flex items-center gap-1.5">
                    <span class="w-1.5 h-1.5 rounded-md bg-primary"></span> Ứng viên &amp; đề tài
                </p>
                <div class="bg-blue-50/50 dark:bg-slate-800/60 rounded-xl p-4 border border-blue-200/70 dark:border-slate-700">
                    <h3 id="modal_student_info" class="text-base font-semibold text-slate-900 dark:text-white mb-1">...</h3>
                    <p id="modal_topic_title" class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 m-0">...</p>
                    <div class="flex items-center gap-4 mt-3 pt-3 border-t border-blue-200 dark:border-slate-700">
                        <div class="flex flex-col">
                            <span class="text-xs font-medium text-slate-500 leading-none">Lịch bảo vệ</span>
                            <span id="modal_date" class="text-xs font-semibold font-mono text-slate-800 dark:text-slate-200 mt-1">...</span>
                        </div>
                        <div class="w-px h-6 bg-blue-200 dark:bg-slate-700"></div>
                        <div class="flex flex-col">
                            <span class="text-xs font-medium text-slate-500 leading-none">Địa điểm</span>
                            <span id="modal_location" class="text-xs font-semibold text-slate-800 dark:text-slate-200 mt-1">...</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Council Grid -->
            <div class="mb-6">
                <p class="text-xs font-medium text-slate-500 mb-2.5 flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[15px]">groups</span> Thành viên hội đồng
                </p>
                <div id="modal_council_grid" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <!-- Dynamic Council Members -->
                </div>
            </div>

            <!-- Forms -->
            <div class="flex gap-3 pt-4 border-t border-slate-200 dark:border-slate-800">
                <form method="POST" class="flex-1" id="modal_reject_form">
                    <?= \SmartThesis\Shared\Infrastructure\Security\CsrfManager::getFieldHtml() ?>
                    <input type="hidden" name="action" value="reject">
                    <input type="hidden" name="defense_id" id="modal_reject_id">
                    <button type="submit" class="w-full px-4 py-2.5 bg-white border border-slate-200 text-slate-700 font-medium rounded-lg hover:bg-rose-50 hover:text-rose-600 hover:border-rose-200 transition-colors text-xs cursor-pointer">
                        Yêu cầu chỉnh sửa
                    </button>
                </form>

                <form method="POST" class="flex-[1.5]" id="modal_approve_form">
                    <?= \SmartThesis\Shared\Infrastructure\Security\CsrfManager::getFieldHtml() ?>
                    <input type="hidden" name="action" value="approve">
                    <input type="hidden" name="defense_id" id="modal_approve_id">
                    <button type="submit" class="w-full px-4 py-2.5 bg-primary hover:bg-blue-700 text-white font-medium rounded-lg shadow-sm transition-colors text-xs flex items-center justify-center gap-2 border-none cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]">draw</span> Ký số phê duyệt
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    function openDefenseModal(data) {
        document.getElementById('modal_student_info').innerText = data.student_name + ' (' + data.student_code + ')';
        document.getElementById('modal_topic_title').innerText = data.topic_title || '';
        document.getElementById('modal_date').innerText = new Date(data.defense_date).toLocaleDateString('vi-VN');
        document.getElementById('modal_location').innerText = data.location;
        document.getElementById('modal_reject_id').value = data.id;
        document.getElementById('modal_approve_id').value = data.id;

        const grid = document.getElementById('modal_council_grid');
        grid.innerHTML = '';

        const roles = {
            'Chủ tịch': 'bg-blue-50 text-primary border-blue-200',
            'Thư ký': 'bg-slate-50 text-slate-700 border-slate-200',
            'Phản biện': 'bg-amber-50 text-amber-700 border-amber-200',
            'Ủy viên': 'bg-emerald-50 text-emerald-700 border-emerald-200'
        };

        if (data.council && data.council.length > 0) {
            data.council.forEach(mem => {
                const style = roles[mem.council_role] || 'bg-slate-50 border-slate-200';
                const fullName = String(mem.full_name || '').trim();
                const rawRank = String(mem.academic_rank || '').trim().replace(/\.$/, '');
                const hasRank = rawRank !== '' && (fullName.toLowerCase().startsWith(rawRank.toLowerCase()) || /^(GS|PGS|TS|ThS|CN|KS|GV)\b/i.test(fullName));
                const displayName = (rawRank && !hasRank) ? `${rawRank}. ${fullName}` : fullName;
                grid.innerHTML += `
                    <div class="p-3 rounded-lg border ${style} flex flex-col">
                        <span class="text-xs font-medium opacity-75 mb-0.5">${escapeHtml(mem.council_role || '')}</span>
                        <span class="text-sm font-semibold truncate">${escapeHtml(displayName)}</span>
                    </div>
                `;
            });
        }

        const modal = document.getElementById('defenseModal');
        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';

        // Add confirm triggers
        document.getElementById('modal_reject_form').onsubmit = () => confirm('Xác nhận TỪ CHỐI Hội đồng này? Lý do sẽ được gửi về Giáo vụ.');
        document.getElementById('modal_approve_form').onsubmit = () => confirm('Bạn xác nhận KÝ SỐ phê duyệt Hội đồng này? Email thông báo chính thức sẽ được gửi đi ngay lập tức.');
    }

    function closeDefenseModal() {
        document.getElementById('defenseModal').classList.add('hidden');
        document.body.style.overflow = 'auto';
    }

    // Close on click outside
    window.onclick = function(event) {
        const modal = document.getElementById('defenseModal');
        if (event.target == modal) closeDefenseModal();
    }
</script>

<!-- Auto Schedule AI Modal -->
<div id="autoScheduleModal" class="hidden fixed inset-0 z-[100] bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-lg w-full max-w-xl overflow-hidden border border-slate-200 dark:border-slate-800">
        <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex justify-between items-center bg-slate-50/70 dark:bg-slate-800/40">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-primary text-white flex items-center justify-center">
                    <span class="material-symbols-outlined text-[20px]">auto_fix_high</span>
                </div>
                <h2 class="text-base font-semibold font-headline m-0 text-slate-900 dark:text-white">AI Council Designer (tham khảo)</h2>
            </div>
            <button type="button" onclick="document.getElementById('autoScheduleModal').classList.add('hidden')" aria-label="Đóng hộp thoại xếp lịch tự động" class="w-9 h-9 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-500 hover:text-rose-600 transition-colors flex items-center justify-center bg-white dark:bg-slate-800 cursor-pointer">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
            </button>
        </div>

        <div class="p-6">
            <div id="as-setup">
                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 mb-4 leading-relaxed">Hệ thống sẽ sử dụng thuật toán <strong>Constraint Satisfaction Problem (CSP)</strong> để đề xuất xếp lịch cho các sinh viên đủ điều kiện, đảm bảo:</p>
                <ul class="space-y-2.5 mb-6 list-none p-0 m-0">
                    <li class="flex items-center gap-2.5 text-xs font-medium text-slate-600 dark:text-slate-300">
                        <span class="material-symbols-outlined text-emerald-600 text-[18px]" aria-hidden="true">check_circle</span> Không trùng phòng + thời gian
                    </li>
                    <li class="flex items-center gap-2.5 text-xs font-medium text-slate-600 dark:text-slate-300">
                        <span class="material-symbols-outlined text-emerald-600 text-[18px]" aria-hidden="true">check_circle</span> GVHD không nằm trong hội đồng SV đó
                    </li>
                    <li class="flex items-center gap-2.5 text-xs font-medium text-slate-600 dark:text-slate-300">
                        <span class="material-symbols-outlined text-emerald-600 text-[18px]" aria-hidden="true">check_circle</span> Hội đồng đủ 3 thành viên chuyên môn
                    </li>
                </ul>

                <button type="button" onclick="runAutoSchedule()" class="w-full min-h-[2.5rem] py-2.5 bg-primary text-white font-medium rounded-lg shadow-sm hover:bg-blue-700 transition-colors flex items-center justify-center gap-2 border-none cursor-pointer text-xs">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">play_circle</span> Bắt đầu xếp lịch AI
                </button>
            </div>

            <div id="as-loading" class="hidden py-10 flex flex-col items-center justify-center text-center">
                <div class="relative w-12 h-12 mb-4">
                    <div class="absolute inset-0 border-4 border-primary/10 rounded-full"></div>
                    <div class="absolute inset-0 border-4 border-primary border-t-transparent rounded-full animate-spin"></div>
                </div>
                <h3 class="font-semibold text-sm text-slate-800 dark:text-white mb-1">Hệ thống đang tính toán phương án...</h3>
                <p class="text-xs text-slate-500 m-0">Đang tối ưu hóa ràng buộc hội đồng và phòng bảo vệ.</p>
            </div>

            <div id="as-results" class="hidden">
                <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-xl flex items-start gap-3 mb-5">
                    <span class="material-symbols-outlined text-emerald-600" aria-hidden="true">task_alt</span>
                    <div>
                        <h3 class="font-semibold text-emerald-900 text-sm mb-0.5">Xếp lịch thành công</h3>
                        <p id="as-msg" class="text-xs text-emerald-700 leading-relaxed m-0">...</p>
                    </div>
                </div>
                <button type="button" onclick="location.reload()" class="w-full min-h-[2.5rem] py-2.5 bg-emerald-600 text-white font-medium rounded-lg shadow-sm hover:bg-emerald-700 transition-colors flex items-center justify-center gap-2 border-none cursor-pointer text-xs">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">refresh</span> Tải lại trang
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    function openAutoScheduleModal() {
        document.getElementById('autoScheduleModal').classList.remove('hidden');
        document.getElementById('as-setup').classList.remove('hidden');
        document.getElementById('as-loading').classList.add('hidden');
        document.getElementById('as-results').classList.add('hidden');
    }

    async function runAutoSchedule() {
        const setup = document.getElementById('as-setup');
        const loading = document.getElementById('as-loading');
        const results = document.getElementById('as-results');
        const msg = document.getElementById('as-msg');

        setup.classList.add('hidden');
        loading.classList.remove('hidden');

        try {
            const response = await fetch('../api/defense/auto_schedule.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': <?= json_encode(CsrfManager::generateToken()) ?>
                }
            });
            const data = await response.json();

            if (data.status === 'success') {
                msg.innerText = `Đã tự động khởi tạo thành công ${data.data.scheduled_count} hội đồng bảo vệ mới. Toàn bộ lịch trình đã được tối ưu hóa chống xung đột.`;
                results.classList.remove('hidden');
            } else {
                throw new Error(data.message || 'Không tìm thấy giải pháp tối ưu cho dữ liệu hiện tại.');
            }
        } catch (error) {
            alert('Lỗi AI Sched: ' + error.message);
            setup.classList.remove('hidden');
        } finally {
            loading.classList.add('hidden');
        }
    }
</script>
</div>
<?php include '../includes/footer.php'; ?>
