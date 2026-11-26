<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/DefenseService.php';
require_once '../services/AuditService.php';
use SmartThesis\Modules\Defense\Domain\DefenseSchedulingPolicy;

checkRole('dean');

$lid = currentUser();
$page_title = 'Phê duyệt Lịch Hội đồng';

$deanUserRow = fetchOne("SELECT department FROM users WHERE id = ? LIMIT 1", [(int)$lid]);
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

// Xử lý phê duyệt
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!\SmartThesis\Shared\Infrastructure\Security\CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        setFlash('error', 'Lỗi bảo mật: CSRF token không hợp lệ hoặc đã hết hạn.');
        redirect('manage_schedules.php');
    }

    $defense_id = (int)($_POST['defense_id'] ?? 0);
    $action = (string)($_POST['action'] ?? ''); // 'approve' or 'reject'
    $comment = trim((string)($_POST['comment'] ?? ''));

    if ($action === 'reject' && $comment === '') {
        setFlash('error', 'Vui lòng nhập lý do từ chối phê duyệt lịch bảo vệ.');
        redirect('manage_schedules.php');
    }

    $targetScope = fetchOne("
        SELECT s.department
        FROM defenses d
        JOIN registrations r ON d.registration_id = r.id
        JOIN users s ON r.student_id = s.id
        WHERE d.id = ? AND d.deleted_at IS NULL AND d.status != 'cancelled'
        LIMIT 1
    ", [$defense_id]);

    if (!$targetScope) {
        setFlash('error', 'Không tìm thấy lịch bảo vệ hợp lệ.');
        redirect('manage_schedules.php');
    }

    if (!DefenseSchedulingPolicy::canDeanAccessDepartment($deanDepartment, $targetScope['department'] ?? null)) {
        if (file_exists(__DIR__ . '/../includes/error_page.php')) {
            require_once __DIR__ . '/../includes/error_page.php';
            render_error_page(403, 'Không đủ thẩm quyền', 'Bạn không có quyền phê duyệt lịch bảo vệ của khoa/bộ môn khác.', 'manage_schedules.php');
        }
        http_response_code(403);
        exit('Bạn không có quyền phê duyệt lịch bảo vệ của khoa/bộ môn khác.');
    }

    $result = \SmartThesis\Modules\Defense\Presentation\DefenseBridge::approveDefenseResolution(
        $defense_id,
        currentUser(),
        [currentRole()],
        $action
    );

    if ($result->isSuccess()) {
        AuditService::log(
            $action === 'approve' ? 'DEAN_APPROVE_DEFENSE' : 'DEAN_REJECT_DEFENSE',
            'defense',
            $defense_id,
            null,
            ['comment' => $comment]
        );
        if ($action === 'approve') {
            setFlash('success', 'Đã phê duyệt lịch hội đồng.');
        } else {
            setFlash('warning', 'Đã từ chối lịch hội đồng.');
        }
    } else {
        setFlash('error', $result->getError());
    }
    redirect('manage_schedules.php');
}

// Lấy danh sách lịch chờ duyệt trong phạm vi khoa/bộ môn của Trưởng khoa
$pending = fetchAll("
    SELECT d.*, s.full_name as student_name, s.username as student_code, t.title as topic_title
    FROM defenses d
    JOIN registrations r ON d.registration_id = r.id
    JOIN users s ON r.student_id = s.id
    JOIN topics t ON r.topic_id = t.id
    WHERE d.dean_approval_status = 'pending'
      AND d.deleted_at IS NULL
      AND d.status != 'cancelled'
      AND {$deptWhereSql}
", $deptParams);

$activeRound = function_exists('getCurrentRound') ? getCurrentRound() : null;
$activeSemesterDisplay = $activeRound
    ? (formatSemesterLabel($activeRound['semester'] ?? 'HK1', true) . ' - ' . ($activeRound['academic_year'] ?? '2026-2027'))
    : 'Chưa mở đợt';
$schedStats = fetchOne("
    SELECT COUNT(*) AS total,
           SUM(CASE WHEN d.dean_approval_status = 'approved' THEN 1 ELSE 0 END) AS approved,
           SUM(CASE WHEN d.dean_approval_status = 'pending' THEN 1 ELSE 0 END) AS pending,
           SUM(CASE WHEN d.dean_approval_status = 'rejected' THEN 1 ELSE 0 END) AS rejected
    FROM defenses d
    JOIN registrations r ON d.registration_id = r.id
    JOIN users s ON r.student_id = s.id
    WHERE d.deleted_at IS NULL AND d.status != 'cancelled' AND {$deptWhereSql}
", $deptParams) ?: ['total' => 0, 'approved' => 0, 'pending' => 0, 'rejected' => 0];
$schedApprovedPct = (int)($schedStats['total'] ?? 0) > 0
    ? round(((int)($schedStats['approved'] ?? 0) / (int)$schedStats['total']) * 100, 1)
    : null;
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0 animate-entrance">
<!-- Header -->
<header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1 border-b border-slate-200 dark:border-slate-800 pb-4">
    <div class="min-w-0">
        <div class="flex items-center gap-2 text-xs font-medium text-primary dark:text-blue-400 mb-1">
            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">calendar_month</span>
            <span>Điều hành học thuật · <?= htmlE($activeSemesterDisplay) ?></span>
        </div>
        <h1 class="text-2xl sm:text-3xl font-semibold font-headline text-slate-900 dark:text-white tracking-tight m-0">Phê duyệt lịch hội đồng</h1>
        <p class="text-slate-500 dark:text-slate-400 text-xs sm:text-sm font-normal mt-1 max-w-2xl mb-0">Xem xét và phê duyệt danh sách các buổi bảo vệ đồ án đã được hệ thống hoặc giáo vụ sắp xếp.</p>
    </div>
</header>

<!-- 4-Column KPI Row -->
<div class="st-kpi-grid st-kpi-grid-4">
    <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
        <div class="st-kpi-head">
            <span class="st-kpi-label text-xs font-medium text-slate-500">Chờ phê duyệt</span>
            <span class="st-kpi-icon rounded-lg bg-amber-50 text-amber-600"><span class="material-symbols-outlined">pending_actions</span></span>
        </div>
        <div class="st-kpi-value text-amber-600 font-headline tabular-nums"><?= count($pending) ?></div>
        <p class="st-kpi-sub text-slate-500">Lịch bảo vệ đang chờ Trưởng khoa duyệt</p>
    </div>
    <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
        <div class="st-kpi-head">
            <span class="st-kpi-label text-xs font-medium text-slate-500">Đã phê duyệt</span>
            <span class="st-kpi-icon rounded-lg bg-emerald-50 text-emerald-600"><span class="material-symbols-outlined">event_available</span></span>
        </div>
        <div class="st-kpi-value text-emerald-600 font-headline tabular-nums"><?= (int)($schedStats['approved'] ?? 0) ?></div>
        <p class="st-kpi-sub text-slate-500">Buổi bảo vệ đã ban hành chính thức</p>
    </div>
    <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
        <div class="st-kpi-head">
            <span class="st-kpi-label text-xs font-medium text-slate-500">Đợt học vụ</span>
            <span class="st-kpi-icon rounded-lg bg-blue-50 text-primary"><span class="material-symbols-outlined">date_range</span></span>
        </div>
        <div class="st-kpi-value text-slate-900 dark:text-white font-headline text-lg"><?= htmlE($activeSemesterDisplay) ?></div>
        <p class="st-kpi-sub text-slate-500">Phạm vi: <?= htmlE($deanDepartment ?: 'Toàn Khoa CNTT') ?></p>
    </div>
    <div class="st-kpi-card bg-slate-900 text-white border border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
        <div class="st-kpi-head">
            <span class="st-kpi-label text-xs font-medium text-slate-400">Tiến độ duyệt lịch</span>
            <span class="st-kpi-icon rounded-lg bg-white/10 text-blue-300"><span class="material-symbols-outlined">verified</span></span>
        </div>
        <div class="st-kpi-value text-white font-headline tabular-nums"><?= $schedApprovedPct !== null ? htmlE($schedApprovedPct . '%') : 'Chưa có dữ liệu' ?></div>
        <p class="st-kpi-sub text-slate-400">Tổng số lịch bảo vệ: <?= (int)($schedStats['total'] ?? 0) ?></p>
    </div>
</div>

<div class="grid grid-cols-1 gap-4">
    <?php if (hasFlash('success')): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl p-4 flex items-center gap-3 shadow-sm">
            <span class="material-symbols-outlined text-emerald-600">check_circle</span>
            <span class="font-medium text-sm"><?= htmlE(getFlash('success')) ?></span>
        </div>
    <?php endif; ?>
    <?php if (hasFlash('warning')): ?>
        <div class="bg-amber-50 border border-amber-200 text-amber-800 rounded-xl p-4 flex items-center gap-3 shadow-sm">
            <span class="material-symbols-outlined text-amber-600">warning</span>
            <span class="font-medium text-sm"><?= htmlE(getFlash('warning')) ?></span>
        </div>
    <?php endif; ?>
    <?php if (hasFlash('error')): ?>
        <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl p-4 flex items-center gap-3 shadow-sm" role="alert">
            <span class="material-symbols-outlined text-rose-600">error</span>
            <span class="font-medium text-sm"><?= htmlE(getFlash('error')) ?></span>
        </div>
    <?php endif; ?>
    <?php if (empty($pending)): ?>
        <div class="bg-white dark:bg-slate-900 p-10 sm:p-12 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm text-center">
            <div class="w-16 h-16 bg-slate-100 dark:bg-slate-800 rounded-xl flex items-center justify-center mx-auto mb-4 text-slate-400">
                <span class="material-symbols-outlined text-4xl">event_available</span>
            </div>
            <h2 class="text-lg font-semibold text-slate-900 dark:text-white mb-1">Tất cả đã được xử lý</h2>
            <p class="text-slate-500 font-normal text-xs sm:text-sm m-0">Hiện không có lịch bảo vệ nào đang đợi bạn phê duyệt.</p>
        </div>
    <?php else: ?>
        <?php foreach ($pending as $idx => $d): ?>
            <div class="bg-white dark:bg-slate-900 p-5 sm:p-6 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-6">
                    <div class="flex-1 space-y-4">
                        <div class="flex flex-wrap items-center gap-3">
                            <span class="px-2.5 py-1 bg-amber-50 text-amber-700 text-xs font-medium rounded-md border border-amber-200 flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-md bg-amber-500"></span>
                                Chờ phê duyệt
                            </span>
                            <span class="text-slate-500 text-xs font-mono font-medium flex items-center gap-1.5 tabular-nums">
                                <span class="material-symbols-outlined text-[16px]">schedule</span>
                                <?= date('H:i · d/m/Y', strtotime($d['defense_date'])) ?>
                            </span>
                        </div>

                        <div>
                            <h2 class="text-lg sm:text-xl font-semibold text-slate-900 dark:text-white leading-tight mb-1.5">
                                <?= htmlE($d['student_name']) ?>
                            </h2>
                            <div class="flex items-center gap-2 mb-2">
                                <span class="px-2.5 py-0.5 bg-slate-900 text-white text-xs font-mono font-medium rounded-md">MSSV: <?= htmlE($d['student_code']) ?></span>
                            </div>
                            <p class="text-xs sm:text-sm font-normal text-slate-600 dark:text-slate-300 line-clamp-2 mb-0"><?= htmlE($d['topic_title']) ?></p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                            <span class="px-3 py-1.5 bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-medium rounded-lg border border-slate-200 dark:border-slate-700 flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[15px]">location_on</span>
                                <?= htmlE($d['location']) ?>
                            </span>
                            <?php 
                                $council = fetchAll("SELECT u.full_name, dcm.council_role FROM defense_council_members dcm JOIN users u ON dcm.lecturer_id = u.id WHERE dcm.defense_id = ?", [$d['id']]);
                                foreach ($council as $m):
                            ?>
                                <span class="px-3 py-1.5 bg-white dark:bg-slate-900 text-slate-500 text-xs font-normal rounded-lg border border-slate-200 dark:border-slate-700">
                                    <?= htmlE($m['council_role']) ?>: <strong class="text-slate-900 dark:text-white font-semibold"><?= htmlE($m['full_name']) ?></strong>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <div class="flex flex-col sm:flex-row lg:flex-col items-stretch sm:items-center gap-2.5 shrink-0 pt-1 w-full sm:w-auto">
                        <form method="POST" class="flex flex-col sm:flex-row lg:flex-col gap-2.5 w-full sm:w-auto">
                            <?= \SmartThesis\Shared\Infrastructure\Security\CsrfManager::getFieldHtml() ?>
                            <input type="hidden" name="defense_id" value="<?= $d['id'] ?>">
                            <button type="submit" name="action" value="approve" class="min-h-[2.5rem] px-4 py-2 bg-primary text-white text-xs font-medium rounded-lg shadow-sm hover:bg-blue-700 transition-colors flex items-center justify-center gap-2 border-none cursor-pointer">
                                <span class="material-symbols-outlined text-[17px]" aria-hidden="true">verified</span>
                                Phê duyệt lịch
                            </button>
                            <button type="button" onclick="showRejectModal(<?= (int)$d['id'] ?>)" class="min-h-[2.5rem] px-4 py-2 bg-white text-rose-600 text-xs font-medium rounded-lg border border-rose-200 hover:bg-rose-50 hover:border-rose-300 transition-colors flex items-center justify-center gap-2 cursor-pointer">
                                <span class="material-symbols-outlined text-[17px]" aria-hidden="true">block</span>
                                Từ chối
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<style>
@keyframes entrance {
    from { opacity: 0; transform: translateY(8px); }
    to { opacity: 1; transform: translateY(0); }
}
.animate-entrance { animation: entrance 0.18s cubic-bezier(0.22, 1, 0.36, 1) forwards; }
</style>

<script>
const CSRF_TOKEN = <?= json_encode(\SmartThesis\Shared\Infrastructure\Security\CsrfManager::generateToken()) ?>;

function showRejectModal(id) {
    const comment = prompt("Nhập lý do từ chối:");
    if (comment) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="csrf_token" value="${CSRF_TOKEN}">
            <input type="hidden" name="defense_id" value="${escapeHtml(String(id))}">
            <input type="hidden" name="action" value="reject">
            <input type="hidden" name="comment" value="${escapeHtml(comment)}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}
</script>
</div>

<?php include '../includes/footer.php'; ?>
