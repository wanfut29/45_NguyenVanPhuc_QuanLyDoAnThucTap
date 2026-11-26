<?php
ob_start();
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/AuditService.php';
require_once '../services/NotificationService.php';

use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

// Security: Quản trị viên, Giáo vụ, Lãnh đạo Khoa
checkRoles(['secretary', 'it_admin', 'admin', 'dean']);
$role = currentRole();
$page_title = 'Trung tâm Điều hành Học vụ';

// --- XỬ LÝ AJAX: GỬI NHẮC NHỞ THẬT + GHI NHẬT KÝ (POST + CSRF) ---
$requestAction = $_POST['action'] ?? null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $requestAction === 'log_reminders') {
    header('Content-Type: application/json');
    $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
    if (!CsrfManager::validateToken(is_string($csrfToken) ? $csrfToken : null)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'CSRF token không hợp lệ.']);
        exit;
    }
    $targets = fetchAll("
        SELECT id
        FROM users
        WHERE role = 'student' AND deleted_at IS NULL
          AND id NOT IN (SELECT student_id FROM registrations WHERE status IN ('pending', 'approved', 'in_progress', 'completed'))
    ");
    $sentCount = 0;
    foreach ($targets as $t) {
        $sid = (int)($t['id'] ?? 0);
        if ($sid > 0 && NotificationService::send($sid, 'warning', 'Nhắc nhở hoàn tất đăng ký đề tài', 'Hệ thống ghi nhận bạn chưa có đăng ký đề tài hợp lệ trong đợt hiện hành. Vui lòng kiểm tra và hoàn tất đúng hạn.', 'student/topics.php')) {
            $sentCount++;
        }
    }
    AuditService::log('URGENT_REMINDER', 'users', 0, "Gửi nhắc nhở thực tế tới {$sentCount} sinh viên chưa đăng ký đề tài.", "Thực hiện bởi: " . ($_SESSION['full_name'] ?? 'Admin'));
    echo json_encode(['success' => true, 'sent_count' => $sentCount]);
    exit;
}
if (isset($_GET['action']) && $_GET['action'] === 'log_reminders') {
    header('Content-Type: application/json');
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Yêu cầu phương thức POST kèm X-CSRF-Token.']);
    exit;
}

// --- TRUY XUẤT DỮ LIỆU HỌC THUẬT CHI TIẾT ---
$rounds = fetchAll("SELECT id, semester, academic_year, status, start_date, end_date FROM registration_rounds ORDER BY id DESC");
$selected_round_id = isset($_GET['round_id']) && $_GET['round_id'] !== '' ? (int)$_GET['round_id'] : 0;

if ($selected_round_id > 0) {
    $stats = fetchOne("
        SELECT 
            (SELECT COUNT(*) FROM users WHERE role = 'student' AND deleted_at IS NULL) as total_students,
            (SELECT COUNT(*) FROM users WHERE role = 'lecturer' AND deleted_at IS NULL) as total_lecturers,
            (SELECT COUNT(*) FROM registrations WHERE status = 'approved' AND round_id = ?) as registered_count,
            (SELECT COUNT(*) FROM topics t WHERE t.approval_status = 'pending' AND t.deleted_at IS NULL AND (EXISTS (SELECT 1 FROM topic_offerings toff WHERE toff.topic_id = t.id AND toff.round_id = ?) OR EXISTS (SELECT 1 FROM registrations rx WHERE rx.topic_id = t.id AND rx.round_id = ?))) as pending_topics,
            (SELECT COUNT(*) FROM registrations WHERE status = 'pending' AND round_id = ?) as pending_registrations,
            (SELECT COUNT(*) FROM registrations WHERE outline_status = 'submitted' AND round_id = ?) as pending_outlines,
            (SELECT COUNT(*) FROM topic_change_requests tcr JOIN registrations rx ON tcr.registration_id = rx.id WHERE tcr.status = 'pending' AND rx.round_id = ?) as pending_changes,
            (SELECT COUNT(*) FROM users WHERE role = 'student' AND deleted_at IS NULL AND id NOT IN (SELECT student_id FROM registrations WHERE round_id = ?)) as unassigned_count
    ", [$selected_round_id, $selected_round_id, $selected_round_id, $selected_round_id, $selected_round_id, $selected_round_id, $selected_round_id]);
    $current_round = fetchOne("SELECT * FROM registration_rounds WHERE id = ? LIMIT 1", [$selected_round_id]) ?: getCurrentRound();
    $late_students = fetchAll("
        SELECT id, full_name, username as mssv 
        FROM users 
        WHERE role = 'student' AND deleted_at IS NULL 
          AND id NOT IN (SELECT student_id FROM registrations WHERE round_id = ?)
        LIMIT 5
    ", [$selected_round_id]);
} else {
    $stats = fetchOne("
        SELECT 
            (SELECT COUNT(*) FROM users WHERE role = 'student' AND deleted_at IS NULL) as total_students,
            (SELECT COUNT(*) FROM users WHERE role = 'lecturer' AND deleted_at IS NULL) as total_lecturers,
            (SELECT COUNT(*) FROM registrations WHERE status = 'approved') as registered_count,
            (SELECT COUNT(*) FROM topics WHERE approval_status = 'pending' AND deleted_at IS NULL) as pending_topics,
            (SELECT COUNT(*) FROM registrations WHERE status = 'pending') as pending_registrations,
            (SELECT COUNT(*) FROM registrations WHERE outline_status = 'submitted') as pending_outlines,
            (SELECT COUNT(*) FROM topic_change_requests WHERE status = 'pending') as pending_changes,
            (SELECT COUNT(*) FROM users WHERE role = 'student' AND deleted_at IS NULL AND id NOT IN (SELECT student_id FROM registrations)) as unassigned_count
    ");
    $current_round = getCurrentRound();
    $late_students = fetchAll("
        SELECT id, full_name, username as mssv 
        FROM users 
        WHERE role = 'student' AND deleted_at IS NULL 
        AND id NOT IN (SELECT student_id FROM registrations)
        LIMIT 5
    ");
}

$reg_progress = ($stats['total_students'] > 0) ? round(($stats['registered_count'] / $stats['total_students']) * 100) : null;

$round_elapsed_pct = null;
if ($current_round && !empty($current_round['start_date']) && !empty($current_round['end_date'])) {
    $startTs = strtotime((string)$current_round['start_date']);
    $endTs = strtotime((string)$current_round['end_date']);
    if ($startTs !== false && $endTs !== false && $endTs > $startTs) {
        $round_elapsed_pct = max(0, min(100, (int) round(((time() - $startTs) / ($endTs - $startTs)) * 100)));
    }
}

// Nhật ký hoạt động mới nhất
$activities = fetchAll("
    SELECT l.*, u.full_name as actor_name 
    FROM audit_logs l 
    LEFT JOIN users u ON l.user_id = u.id 
    ORDER BY l.created_at DESC LIMIT 8
");

if ($role === 'it_admin' || $role === 'admin') {
    $healthDbOk = false;
    try {
        $probe = fetchOne("SELECT 1 AS ok");
        $healthDbOk = ((int)($probe['ok'] ?? 0) === 1);
    } catch (Throwable $e) {
        $healthDbOk = false;
    }
    $it_stats = fetchOne("
        SELECT 
            (SELECT COUNT(*) FROM audit_logs) as total_logs,
            (SELECT COUNT(*) FROM audit_logs WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)) as logs_24h,
            (SELECT COUNT(*) FROM users WHERE deleted_at IS NULL) as active_users
    ");
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0 animate-entrance">

    <!-- Institutional Page Header -->
    <header class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-5 sm:p-6 shadow-sm">
        <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-6">
            <div class="space-y-2 max-w-2xl min-w-0">
                <div class="inline-flex items-center gap-2 text-xs font-medium text-blue-700 dark:text-blue-400">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">space_dashboard</span>
                    <span>Quản trị học vụ CTUT</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-semibold tracking-tight text-slate-900 dark:text-white font-headline m-0">
                    Điều hành học vụ
                </h1>
                <p class="text-slate-600 dark:text-slate-300 text-sm font-normal leading-relaxed m-0">
                    Hiện có <span class="font-semibold text-slate-900 dark:text-white tabular-nums"><?= (int)($stats['pending_registrations'] + $stats['pending_topics'] + $stats['pending_changes']) ?> tác vụ</span> đang chờ phê duyệt trong học kỳ<?php if (!empty($_SESSION['full_name'])): ?> · Phụ trách: <span class="font-medium text-slate-900 dark:text-white"><?= htmlE((string)$_SESSION['full_name']) ?></span><?php endif; ?>.
                </p>
            </div>

            <!-- Round Filter & Progress Card -->
            <div class="w-full lg:w-80 space-y-3 shrink-0">
                <form method="GET" class="flex items-center gap-2 m-0">
                    <select name="round_id" onchange="this.form.submit()" aria-label="Lọc theo đợt học vụ" class="w-full min-h-[2.375rem] bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3 py-2 text-xs font-medium text-slate-800 dark:text-slate-100 outline-none focus:border-primary">
                        <option value="">Tất cả đợt (Tổng quan)</option>
                        <?php foreach ($rounds as $rnd): ?>
                            <option value="<?= (int)$rnd['id'] ?>" <?= $selected_round_id === (int)$rnd['id'] ? 'selected' : '' ?>>
                                Đợt #<?= (int)$rnd['id'] ?> · <?= htmlE(formatSemesterLabel($rnd['semester'] ?? '', true)) ?> (<?= htmlE($rnd['academic_year']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
                <?php if ($current_round): ?>
                <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400"><?= $selected_round_id > 0 ? 'Đợt đang lọc' : 'Đợt đăng ký hiện tại' ?></span>
                        <span class="px-2 py-0.5 rounded-md text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200"><?= htmlE($current_round['status']) ?></span>
                    </div>
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-white leading-tight m-0"><?= htmlE(formatSemesterLabel($current_round['semester'] ?? '')) ?> (<?= htmlE($current_round['academic_year']) ?>)</h2>
                    <div class="flex items-center justify-between text-xs font-medium tabular-nums text-slate-600 dark:text-slate-300">
                        <span><?= date('d/m', strtotime($current_round['start_date'])) ?></span>
                        <div class="flex-1 mx-3 h-1.5 bg-slate-200 dark:bg-slate-700 rounded-md overflow-hidden">
                            <div class="h-full bg-primary" style="width: <?= $round_elapsed_pct !== null ? (int)$round_elapsed_pct : 0 ?>%"></div>
                        </div>
                        <span><?= date('d/m', strtotime($current_round['end_date'])) ?></span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 m-0 tabular-nums">
                        <?= $round_elapsed_pct !== null ? ('Đã qua ' . (int)$round_elapsed_pct . '% thời gian đợt') : 'Chưa xác định mốc thời gian' ?>
                    </p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Operation Metrics (4 equal-height stat cards with Cobalt accent bar) -->
    <div class="st-kpi-grid st-kpi-grid-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="st-kpi-card relative overflow-hidden bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between" data-kpi-card>
            <div class="absolute top-0 left-0 right-0 h-1 bg-primary" aria-hidden="true"></div>
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mt-1 mb-1.5">Tổng sinh viên</p>
            <h2 class="text-3xl font-semibold text-slate-900 dark:text-white tracking-tight tabular-nums m-0"><?= (int)$stats['total_students'] ?></h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1.5 mb-0 font-medium tabular-nums"><?= (int)$stats['total_lecturers'] ?> giảng viên hướng dẫn</p>
        </div>
        <div class="st-kpi-card relative overflow-hidden bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between" data-kpi-card>
            <div class="absolute top-0 left-0 right-0 h-1 bg-primary" aria-hidden="true"></div>
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mt-1 mb-1.5">Chờ phê duyệt</p>
            <h2 class="text-3xl font-semibold text-amber-700 dark:text-amber-400 tracking-tight tabular-nums m-0"><?= (int)($stats['pending_registrations'] + $stats['pending_topics']) ?></h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1.5 mb-0 font-medium">Hồ sơ đăng ký và đề tài mới</p>
        </div>
        <div class="st-kpi-card relative overflow-hidden bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between" data-kpi-card>
            <div class="absolute top-0 left-0 right-0 h-1 bg-primary" aria-hidden="true"></div>
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mt-1 mb-1.5">Chưa đăng ký đề tài</p>
            <h2 class="text-3xl font-semibold text-rose-700 dark:text-rose-400 tracking-tight tabular-nums m-0"><?= (int)$stats['unassigned_count'] ?></h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1.5 mb-0 font-medium">Sinh viên chưa hoàn thành đăng ký</p>
        </div>
        <div class="st-kpi-card relative overflow-hidden bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between" data-kpi-card>
            <div class="absolute top-0 left-0 right-0 h-1 bg-primary" aria-hidden="true"></div>
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mt-1 mb-1.5">Tỷ lệ hoàn tất</p>
            <h2 class="text-3xl font-semibold text-slate-900 dark:text-white tracking-tight tabular-nums m-0"><?= $reg_progress !== null ? ((int)$reg_progress . '%') : 'Chưa có dữ liệu' ?></h2>
            <div class="mt-2.5 w-full bg-slate-100 dark:bg-slate-800 h-1.5 rounded-md overflow-hidden">
                <div class="h-full bg-primary" style="width: <?= $reg_progress !== null ? (int)$reg_progress : 0 ?>%"></div>
            </div>
        </div>
    </div>

    <!-- Work Queue & Audit Stream -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">

        <!-- Workflow Queue -->
        <div class="xl:col-span-8">
            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden flex flex-col h-full">
                <div class="p-5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between gap-4 bg-slate-50 dark:bg-slate-800/50">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">queue</span>
                        </div>
                        <div class="min-w-0">
                            <h2 class="text-lg font-semibold text-slate-900 dark:text-white m-0">Hàng chờ phê duyệt</h2>
                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mt-0.5 mb-0">Các yêu cầu học vụ đang chờ xử lý</p>
                        </div>
                    </div>
                    <a href="approve_topics.php" class="text-xs font-medium text-blue-700 dark:text-blue-400 hover:underline min-h-[2.375rem] inline-flex items-center shrink-0">Xem tất cả</a>
                </div>

                <div class="px-5 divide-y divide-slate-100 dark:divide-slate-800">
                    <!-- Task Item 1: Topics -->
                    <div class="py-4 flex items-center justify-between gap-4">
                        <div class="flex items-center gap-3.5 min-w-0">
                            <div class="w-10 h-10 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">lightbulb</span>
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-slate-900 dark:text-white m-0">Đề tài mới chờ thẩm định</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-0.5 mb-0 tabular-nums">Hiện có <?= (int)$stats['pending_topics'] ?> đề tài đang chờ giáo vụ duyệt nội dung.</p>
                            </div>
                        </div>
                        <a href="approve_topics.php" class="px-3.5 py-2 min-h-[2.375rem] inline-flex items-center justify-center bg-slate-900 dark:bg-slate-800 text-white rounded-lg text-xs font-medium hover:bg-primary transition-colors no-underline shrink-0">Xử lý</a>
                    </div>

                    <!-- Task Item 2: Registrations -->
                    <div class="py-4 flex items-center justify-between gap-4">
                        <div class="flex items-center gap-3.5 min-w-0">
                            <div class="w-10 h-10 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">how_to_reg</span>
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-slate-900 dark:text-white m-0">Đăng ký hướng dẫn chờ duyệt</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-0.5 mb-0 tabular-nums">Có <?= (int)$stats['pending_registrations'] ?> yêu cầu đăng ký chưa được phê duyệt.</p>
                            </div>
                        </div>
                        <a href="registrations.php" class="px-3.5 py-2 min-h-[2.375rem] inline-flex items-center justify-center bg-slate-900 dark:bg-slate-800 text-white rounded-lg text-xs font-medium hover:bg-primary transition-colors no-underline shrink-0">Kiểm tra</a>
                    </div>

                    <!-- Task Item 3: Outlines -->
                    <div class="py-4 flex items-center justify-between gap-4">
                        <div class="flex items-center gap-3.5 min-w-0">
                            <div class="w-10 h-10 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">description</span>
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-slate-900 dark:text-white m-0">Phê duyệt đề cương</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-0.5 mb-0 tabular-nums">Có <?= (int)$stats['pending_outlines'] ?> đề cương đã nộp cần thẩm định.</p>
                            </div>
                        </div>
                        <a href="registrations.php" class="px-3.5 py-2 min-h-[2.375rem] inline-flex items-center justify-center bg-slate-900 dark:bg-slate-800 text-white rounded-lg text-xs font-medium hover:bg-primary transition-colors no-underline shrink-0">Duyệt</a>
                    </div>

                    <!-- Task Item 4: Changes -->
                    <div class="py-4 flex items-center justify-between gap-4">
                        <div class="flex items-center gap-3.5 min-w-0">
                            <div class="w-10 h-10 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">published_with_changes</span>
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-slate-900 dark:text-white m-0">Yêu cầu thay đổi đề tài</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-0.5 mb-0 tabular-nums">Ghi nhận <?= (int)$stats['pending_changes'] ?> đơn xin điều chỉnh thông tin đề tài.</p>
                            </div>
                        </div>
                        <a href="appeals_management.php" class="px-3.5 py-2 min-h-[2.375rem] inline-flex items-center justify-center bg-slate-900 dark:bg-slate-800 text-white rounded-lg text-xs font-medium hover:bg-primary transition-colors no-underline shrink-0">Thẩm định</a>
                    </div>
                </div>

                <!-- Unassigned Student Monitoring -->
                <div class="bg-rose-50 dark:bg-slate-800/70 p-4 border-t border-rose-200 dark:border-slate-700 mt-auto">
                    <div class="flex items-center justify-between gap-3 mb-3">
                        <h3 class="text-xs font-semibold text-rose-700 dark:text-rose-300 flex items-center gap-2 m-0">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">warning</span>
                            <span>Sinh viên chưa đăng ký đề tài</span>
                        </h3>
                        <button type="button" onclick="sendReminders()" class="st-btn-touch min-h-[2.375rem] text-xs font-medium text-rose-700 dark:text-rose-300 hover:underline bg-white dark:bg-slate-900 border border-rose-200 dark:border-slate-700 rounded-lg px-3 py-1.5 cursor-pointer">Gửi nhắc nhở hàng loạt</button>
                    </div>
                    <div class="space-y-2">
                        <?php foreach($late_students as $ls): ?>
                        <div class="flex items-center justify-between gap-2 bg-white dark:bg-slate-900 p-2.5 rounded-lg border border-rose-200 dark:border-slate-700">
                            <span class="text-xs font-medium text-slate-800 dark:text-slate-200"><?= htmlE($ls['full_name']) ?> <span class="text-slate-500 font-mono tabular-nums">(<?= htmlE($ls['mssv']) ?>)</span></span>
                            <span class="px-2 py-0.5 bg-rose-50 text-rose-700 border border-rose-200 text-xs font-medium rounded-md shrink-0">Chưa đăng ký</span>
                        </div>
                        <?php endforeach; ?>
                        <?php if(empty($late_students)): ?>
                            <p class="text-xs text-emerald-700 font-medium m-0">Toàn bộ sinh viên đã có đăng ký đề tài.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Activity Stream -->
        <div class="xl:col-span-4">
            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden flex flex-col h-full">
                <div class="p-5 border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/50">
                    <h2 class="text-lg font-semibold text-slate-900 dark:text-white flex items-center gap-2.5 m-0">
                        <span class="material-symbols-outlined text-[20px] text-slate-600 dark:text-slate-300" aria-hidden="true">history_edu</span>
                        <span>Nhật ký vận hành</span>
                    </h2>
                </div>
                <div class="p-5 space-y-4 overflow-y-auto max-h-[600px] no-scrollbar">
                    <?php foreach ($activities as $log): ?>
                    <div class="flex items-start gap-3 group">
                        <div class="w-1 h-10 bg-slate-200 dark:bg-slate-700 rounded-md group-hover:bg-primary transition-colors shrink-0 mt-0.5"></div>
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-slate-900 dark:text-white line-clamp-1 m-0"><?= htmlE($log['action']) ?></p>
                            <p class="text-xs text-slate-600 dark:text-slate-300 font-normal mt-1 mb-0 leading-relaxed line-clamp-2">
                                <?= htmlE($log['new_value'] ?: ($log['old_value'] ?: 'Thực hiện thao tác hệ thống')) ?>
                            </p>
                            <div class="mt-1.5 flex items-center gap-2 text-xs font-medium text-slate-500 dark:text-slate-400 tabular-nums">
                                <span><?= date('H:i • d/m', strtotime($log['created_at'])) ?></span>
                                <span>·</span>
                                <span><?= htmlE($log['actor_name'] ?: 'Hệ thống') ?></span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

    </div>

    <!-- Operations Quick Links -->
    <div class="space-y-3">
        <div class="flex items-center gap-3 px-1">
            <h2 class="text-sm font-semibold text-slate-700 dark:text-slate-300 m-0">Phân hệ quản lý học thuật</h2>
            <div class="h-px bg-slate-200 dark:bg-slate-800 flex-1"></div>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3.5">
            <a href="users.php" class="p-4 bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm hover:border-primary transition-colors group flex flex-col items-center gap-2.5 no-underline text-center">
                <div class="w-10 h-10 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 group-hover:bg-primary group-hover:text-white transition-colors flex items-center justify-center"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">person_search</span></div>
                <span class="text-xs font-medium text-slate-800 dark:text-slate-200">Dữ liệu người dùng</span>
            </a>
            <a href="registration_rounds.php" class="p-4 bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm hover:border-primary transition-colors group flex flex-col items-center gap-2.5 no-underline text-center">
                <div class="w-10 h-10 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 group-hover:bg-primary group-hover:text-white transition-colors flex items-center justify-center"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">event_repeat</span></div>
                <span class="text-xs font-medium text-slate-800 dark:text-slate-200">Đợt đăng ký</span>
            </a>
            <a href="allocation.php" class="p-4 bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm hover:border-primary transition-colors group flex flex-col items-center gap-2.5 no-underline text-center">
                <div class="w-10 h-10 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 group-hover:bg-primary group-hover:text-white transition-colors flex items-center justify-center"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">schema</span></div>
                <span class="text-xs font-medium text-slate-800 dark:text-slate-200">Phân công giảng viên</span>
            </a>
            <a href="defense.php" class="p-4 bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm hover:border-primary transition-colors group flex flex-col items-center gap-2.5 no-underline text-center">
                <div class="w-10 h-10 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 group-hover:bg-primary group-hover:text-white transition-colors flex items-center justify-center"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">gavel</span></div>
                <span class="text-xs font-medium text-slate-800 dark:text-slate-200">Quản lý hội đồng</span>
            </a>
            <a href="integrity_check.php" class="p-4 bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm hover:border-primary transition-colors group flex flex-col items-center gap-2.5 no-underline text-center">
                <div class="w-10 h-10 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 group-hover:bg-primary group-hover:text-white transition-colors flex items-center justify-center"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">verified_user</span></div>
                <span class="text-xs font-medium text-slate-800 dark:text-slate-200">Thẩm định liêm chính</span>
            </a>
            <a href="export_center.php" class="p-4 bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm hover:border-primary transition-colors group flex flex-col items-center gap-2.5 no-underline text-center">
                <div class="w-10 h-10 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 group-hover:bg-primary group-hover:text-white transition-colors flex items-center justify-center"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">description</span></div>
                <span class="text-xs font-medium text-slate-800 dark:text-slate-200">Xuất báo cáo</span>
            </a>
        </div>
    </div>

    <?php if ($role === 'it_admin' || $role === 'admin'): ?>
    <!-- Infra Status -->
    <div class="pt-5 space-y-4 border-t border-slate-200 dark:border-slate-800">
        <div class="flex items-center gap-3 px-1">
            <h2 class="text-base font-semibold text-slate-900 dark:text-white min-w-0 m-0">Trạng thái hạ tầng và an ninh</h2>
            <div class="h-px bg-slate-200 dark:bg-slate-800 flex-1"></div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col gap-3">
                <div class="w-10 h-10 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 flex items-center justify-center"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">shield_lock</span></div>
                <div>
                    <h3 class="text-2xl font-semibold text-slate-900 dark:text-white tabular-nums m-0"><?= (int)($it_stats['logs_24h'] ?? 0) ?></h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-medium mt-1 mb-0">Sự kiện kiểm toán (24h)</p>
                </div>
            </div>
            <div class="bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col gap-3">
                <div class="w-10 h-10 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 flex items-center justify-center"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">identity_platform</span></div>
                <div>
                    <h3 class="text-2xl font-semibold text-slate-900 dark:text-white tabular-nums m-0"><?= (int)($it_stats['active_users'] ?? 0) ?></h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-medium mt-1 mb-0">Định danh đang hoạt động</p>
                </div>
            </div>
            <div class="md:col-span-2 bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-5 flex items-center justify-between shadow-sm">
                <div class="flex items-center gap-4">
                    <div class="w-10 h-10 rounded-lg border <?= $healthDbOk ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-rose-200 bg-rose-50 text-rose-700' ?> flex items-center justify-center shrink-0">
                        <div class="w-2.5 h-2.5 <?= $healthDbOk ? 'bg-emerald-600' : 'bg-rose-600' ?> rounded-full"></div>
                    </div>
                    <div>
                        <p class="text-xs font-medium <?= $healthDbOk ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400' ?> mb-0.5 font-mono">Kiểm tra kết nối CSDL (SELECT 1)</p>
                        <h3 class="text-base font-semibold text-slate-900 dark:text-white m-0"><?= $healthDbOk ? 'Kết nối CSDL hoạt động' : 'Kết nối CSDL gián đoạn' ?></h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-1 mb-0 tabular-nums">
                            Đã ghi nhận <?= (int)($it_stats['logs_24h'] ?? 0) ?> sự kiện kiểm toán trong 24h · Tổng <?= (int)($it_stats['total_logs'] ?? 0) ?> bản ghi nhật ký.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

</div>

<script>
const ADMIN_DASH_CSRF = <?= json_encode(CsrfManager::generateToken()) ?>;
async function sendReminders() {
    const { isConfirmed } = await Swal.fire({
        title: 'Gửi nhắc nhở?',
        text: "Hệ thống sẽ gửi thông báo trực tiếp tới các sinh viên chưa đăng ký đề tài.",
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Xác nhận gửi',
        customClass: {
            popup: 'rounded-2xl p-6',
            confirmButton: 'rounded-lg bg-primary font-semibold px-5 py-2.5 border-none',
            cancelButton: 'rounded-lg font-medium px-5 py-2.5 border-none'
        }
    });

    if (isConfirmed) {
        try {
            const body = new URLSearchParams({ action: 'log_reminders', csrf_token: ADMIN_DASH_CSRF });
            const res = await fetch('dashboard.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-Token': ADMIN_DASH_CSRF },
                body
            });
            const data = await res.json();
            if (data.success) {
                Toast.fire({ icon: 'success', title: `Đã gửi nhắc nhở tới ${Number(data.sent_count || 0)} sinh viên` });
            } else {
                Toast.fire({ icon: 'error', title: data.message || 'Không thể gửi nhắc nhở' });
            }
        } catch (e) {
            Toast.fire({ icon: 'error', title: 'Không thể kết nối máy chủ' });
        }
    }
}
</script>

<style>
    .animate-entrance { animation: entrance 180ms cubic-bezier(0.22, 1, 0.36, 1) forwards; }
    @keyframes entrance { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
    .no-scrollbar::-webkit-scrollbar { display: none; }
    body { -webkit-font-smoothing: antialiased; text-rendering: optimizeLegibility; }
</style>

<?php include '../includes/footer.php'; ?>