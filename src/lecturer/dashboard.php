<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
checkRole('lecturer');
$lid = currentUser();

require_once '../includes/lecturer_dashboard_data.php';
$dashboard = lecturerDashboardData($lid);
$stats = $dashboard['stats'];
$pending_list = $dashboard['lists']['pending_regs'];
$new_outlines = $dashboard['lists']['new_outlines'];

// 5. Lấy danh sách Hoạt động Gần đây (Báo cáo mới)
$recent_activities = fetchAll("
    SELECT * FROM (
        SELECT w.created_at, u.full_name, 'weekly_report' as type, w.week_number, t.title as topic_title
        FROM weekly_reports w
        JOIN registrations r ON w.registration_id = r.id
        JOIN users u ON r.student_id = u.id
        JOIN topics t ON r.topic_id = t.id
        WHERE r.lecturer_id = ?
        
        UNION ALL
        
        SELECT ew.created_at, u.full_name, 'b2b_report' as type, ew.week_number, et.title as topic_title
        FROM enterprise_weekly_reports ew
        JOIN enterprise_internships i ON ew.internship_id = i.id
        JOIN users u ON i.student_id = u.id
        JOIN enterprise_topics et ON i.topic_id = et.id
        JOIN topic_applications ta ON ta.student_id = i.student_id AND ta.topic_id = i.topic_id
        WHERE ta.lecturer_id = ?
    ) as combined_activities
    ORDER BY created_at DESC LIMIT 6
", [$lid, $lid]);

// 6. Lấy Cấu hình Lịch trình
$settings_raw = fetchAll("SELECT setting_key, setting_value FROM system_settings");
$system_settings = [];
foreach ($settings_raw as $s) {
    $system_settings[$s['setting_key']] = $s['setting_value'];
}

// 5. Lấy thông tin đợt đăng ký hiện tại
$current_round = getCurrentRound();

$lecturerSections = \SmartThesis\Modules\Academic\Presentation\AcademicBridge::listCourseSections(null, (int)$lid);
$sectionPendingCounts = [];
if (!empty($lecturerSections)) {
    $secPendingRows = fetchAll(
        "SELECT r.section_id, COUNT(*) AS cnt
         FROM registrations r
         JOIN topics t ON r.topic_id = t.id
         WHERE r.lecturer_id = ? AND r.section_id IS NOT NULL AND r.status = 'pending' AND t.type = 'course_project'
         GROUP BY r.section_id",
        [(int)$lid]
    );
    foreach ($secPendingRows as $spr) {
        $sectionPendingCounts[(int)$spr['section_id']] = (int)$spr['cnt'];
    }
}

$page_title = 'Tổng quan Giảng viên';
include '../includes/header.php';
include '../includes/sidebar.php';
?>

<!-- Apple Premium Dashboard Content -->
<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">
    <!-- Context Header -->
    <div class="pt-1">
        <div class="grid grid-cols-1 xl:grid-cols-[minmax(0,1fr)_minmax(0,17rem)] xl:items-center gap-4">
            <div class="min-w-0">
                <div class="flex items-center gap-2 mb-2 text-xs font-medium text-blue-700 dark:text-blue-400">
                    <span class="w-1.5 h-1.5 rounded-full bg-blue-700 dark:bg-blue-400"></span>
                    <span>Cổng giảng viên · <?= htmlE(currentName()) ?></span>
                </div>
                <?php
                    $headerRoundLabel = $current_round
                        ? trim(formatSemesterLabel((string)($current_round['semester'] ?? ''), true) . ' ' . str_replace('-', '–', (string)($current_round['academic_year'] ?? '')))
                        : 'HK1 2026–2027';
                ?>
                <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight mb-2 break-words font-headline">
                    Bảng điều khiển giảng viên · <?= htmlE($headerRoundLabel !== '' ? $headerRoundLabel : 'HK1 2026–2027') ?>
                </h1>
                <p class="text-slate-600 dark:text-slate-400 text-sm font-normal max-w-xl leading-relaxed">
                    Hiện có <span class="text-slate-900 dark:text-white font-semibold tabular-nums"><span id="stat-pending-sum"><?= ($stats['pending'] ?? 0) + ($stats['pending_outlines'] ?? 0) ?></span> nhiệm vụ</span> chờ xem xét và phê duyệt.
                </p>
            </div>

            <!-- Compact Schedule & Deadlines Box -->
            <div class="flex flex-col gap-3 min-w-0">
                <div class="bg-white dark:bg-slate-900 p-4 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm">
                    <div>
                        <div class="flex items-center gap-3 mb-3">
                            <div class="w-9 h-9 rounded-lg bg-blue-50 dark:bg-blue-950/40 flex items-center justify-center text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-slate-700">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">schedule</span>
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Thời gian hiện tại</p>
                                <p class="text-base font-semibold font-mono tabular-nums text-slate-900 dark:text-white">
                                    <span id="header-clock"><?= date('H:i') ?></span>
                                    <span class="text-slate-400 dark:text-slate-600 mx-1">·</span>
                                    <span id="header-date"><?= date('d.m.Y') ?></span>
                                </p>
                            </div>
                        </div>
                        <script>
                            function updateClock() {
                                const now = new Date();
                                const h = String(now.getHours()).padStart(2, '0');
                                const m = String(now.getMinutes()).padStart(2, '0');
                                const d = String(now.getDate()).padStart(2, '0');
                                const mo = String(now.getMonth() + 1).padStart(2, '0');
                                const y = now.getFullYear();

                                const clockEl = document.getElementById('header-clock');
                                const dateEl = document.getElementById('header-date');
                                if (clockEl) clockEl.innerText = `${h}:${m}`;
                                if (dateEl) dateEl.innerText = `${d}.${mo}.${y}`;
                            }
                            setInterval(updateClock, 30000); // Cập nhật mỗi 30s
                        </script>

                        <div class="pt-3 border-t border-slate-200 dark:border-slate-800">
                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-2">Mốc lịch trình</p>
                            <div class="space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-medium text-slate-600 dark:text-slate-400">Hạn đăng ký</span>
                                    <?php
                                        $reg_deadline = $system_settings['registration_deadline'] ?? ($current_round['end_date'] ?? null);
                                    ?>
                                    <span class="text-xs font-mono font-semibold tabular-nums text-amber-700 dark:text-amber-400 px-2 py-0.5 bg-amber-50 dark:bg-amber-950/40 rounded-md border border-amber-200 dark:border-amber-800"><?= !empty($reg_deadline) ? date('d/m/Y', strtotime($reg_deadline)) : '--/--' ?></span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-medium text-slate-600 dark:text-slate-400">Hạn báo cáo</span>
                                    <span class="text-xs font-mono font-semibold tabular-nums text-blue-700 dark:text-blue-400 px-2 py-0.5 bg-blue-50 dark:bg-blue-950/40 rounded-md border border-blue-200 dark:border-slate-700"><?= !empty($system_settings['deadline_thesis']) ? date('d/m/Y', strtotime($system_settings['deadline_thesis'])) : '--/--' ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- KPI Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <!-- Main Highlight Card -->
        <div class="st-kpi-card sm:col-span-2 bg-slate-900 rounded-xl p-5 text-white border border-slate-800 shadow-sm flex flex-col justify-between min-h-[140px]" data-kpi-card>
            <div>
                <span class="inline-flex items-center px-2.5 py-0.5 bg-white/10 rounded-md border border-white/10 text-xs font-medium text-blue-400">Cần phê duyệt</span>
                <h2 class="text-lg font-semibold mt-3 tracking-tight text-white">Cần xử lý yêu cầu</h2>
                <p class="text-slate-400 text-sm mt-1 font-normal">Đơn đăng ký và đề cương mới chưa xem</p>
            </div>
            <div class="flex items-baseline gap-2.5 mt-4">
                <span id="stat-pending-hero" class="text-4xl sm:text-5xl font-semibold tracking-tight text-white leading-none tabular-nums"><?= ($stats['pending'] ?? 0) + ($stats['pending_outlines'] ?? 0) ?></span>
                <span class="text-blue-400 text-xs font-medium">nhiệm vụ ưu tiên</span>
            </div>
        </div>

        <!-- Secondary Stats Card 1 -->
        <div class="st-kpi-card bg-white dark:bg-slate-900 rounded-xl p-5 border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between" data-kpi-card>
            <div class="w-10 h-10 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-slate-700 dark:text-slate-200 mb-6 border border-slate-200 dark:border-slate-700">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">groups</span>
            </div>
            <div>
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Đang hướng dẫn</p>
                <p class="text-3xl font-semibold text-slate-900 dark:text-white tracking-tight tabular-nums" id="stat-active"><?= $stats['active'] ?? 0 ?></p>
            </div>
        </div>

        <!-- Secondary Stats Card 2 -->
        <div class="st-kpi-card bg-white dark:bg-slate-900 rounded-xl p-5 border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between" data-kpi-card>
            <div class="w-10 h-10 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 flex items-center justify-center text-emerald-700 dark:text-emerald-400 mb-6 border border-emerald-200 dark:border-emerald-800">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">library_books</span>
            </div>
            <div>
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Đề tài đang mở</p>
                <p class="text-3xl font-semibold text-slate-900 dark:text-white tracking-tight tabular-nums" id="stat-open_topics"><?= $stats['open_topics'] ?? 0 ?></p>
            </div>
        </div>
    </div>
    
    <!-- Radar Dashboard (Giám sát thời gian thực) -->
    <div>
        <div class="flex items-center gap-3 mb-4">
            <span class="w-9 h-9 rounded-lg bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-800 flex items-center justify-center">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">radar</span>
            </span>
            <div>
                <h2 class="text-lg font-semibold tracking-tight text-slate-900 dark:text-white">Radar tiến độ</h2>
                <p class="text-slate-500 dark:text-slate-400 text-xs font-medium">Cảnh báo rủi ro tiến độ theo thời gian thực</p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
            <!-- Late Reports Warning Card -->
            <div class="bg-white dark:bg-slate-900 rounded-xl p-5 border <?= ($stats['late_reports'] > 0) ? 'border-rose-200 dark:border-rose-800 bg-rose-50/30 dark:bg-rose-950/30' : 'border-slate-200 dark:border-slate-800' ?> shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-4">
                        <p class="text-xs font-medium <?= ($stats['late_reports'] > 0) ? 'text-rose-600 dark:text-rose-400' : 'text-slate-500 dark:text-slate-400' ?>">Trễ báo cáo tuần</p>
                        <?php if ($stats['late_reports'] > 0): ?>
                            <span class="w-2 h-2 rounded-full bg-rose-600" aria-hidden="true"></span>
                        <?php endif; ?>
                    </div>
                    <div class="flex items-baseline gap-2 mb-3">
                        <span class="text-3xl font-semibold tracking-tight tabular-nums <?= ($stats['late_reports'] > 0) ? 'text-rose-600 dark:text-rose-400' : 'text-slate-900 dark:text-white' ?>" id="stat-late_reports"><?= $stats['late_reports'] ?></span>
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400">sinh viên</span>
                    </div>
                    <p class="text-sm font-normal text-slate-600 dark:text-slate-400 leading-relaxed mb-4">
                        <?= ($stats['late_reports'] > 0) ? 'Phát hiện sinh viên đã quá 7 ngày chưa cập nhật nhật ký thực tập hoặc đồ án.' : 'Tất cả sinh viên đều đang duy trì tiến độ báo cáo đúng hạn.' ?>
                    </p>
                </div>
                <?php if ($stats['late_reports'] > 0): ?>
                    <a href="students.php" class="w-full min-h-[2.5rem] px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-medium rounded-lg shadow-sm transition-colors flex items-center justify-center gap-2 no-underline">
                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">group</span> Xem danh sách sinh viên trễ báo cáo
                    </a>
                <?php endif; ?>
            </div>

            <!-- Missing Grade Card -->
            <div class="bg-white dark:bg-slate-900 rounded-xl p-5 border border-slate-200 dark:border-slate-800 shadow-sm">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-4">Đợi đánh giá doanh nghiệp</p>
                <div class="flex items-baseline gap-2 mb-3">
                    <span class="text-3xl font-semibold tracking-tight text-slate-900 dark:text-white tabular-nums" id="stat-waiting_enterprise"><?= $stats['waiting_enterprise'] ?? 0 ?></span>
                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400">doanh nghiệp</span>
                </div>
                <p class="text-sm font-normal text-slate-600 dark:text-slate-400 leading-relaxed">
                    Theo dõi các doanh nghiệp chưa hoàn tất phiếu đánh giá cho sinh viên thực tập.
                </p>
            </div>

            <!-- Overload Alert Card -->
            <?php
                $maxQuota = isset($stats['max_quota']) && (int)$stats['max_quota'] > 0 ? (int)$stats['max_quota'] : null;
                $activeLoad = (int)($stats['active'] ?? 0);
                $quotaPct = ($maxQuota !== null) ? min(100, round(($activeLoad / $maxQuota) * 100)) : 0;
            ?>
            <div class="bg-slate-900 rounded-xl p-5 border border-slate-800 shadow-sm">
                <p class="text-xs font-medium text-blue-400 mb-4">Định mức hướng dẫn</p>
                <div class="flex items-baseline gap-2 mb-3 text-white">
                    <span class="text-3xl font-semibold tracking-tight tabular-nums" id="stat-coordination-active"><?= $activeLoad ?></span>
                    <span class="text-xs font-medium text-slate-400 tabular-nums"><?= $maxQuota !== null ? ('/ ' . $maxQuota . ' định mức') : 'Chưa cấu hình định mức' ?></span>
                </div>
                <span id="coordination-status" class="sr-only" role="status"></span>
                <div class="w-full h-1.5 bg-white/10 rounded-full overflow-hidden mb-3">
                    <div id="stat-coordination-bar" class="h-full bg-blue-600" style="width: <?= (int)$quotaPct ?>%"></div>
                </div>
                <p class="text-sm font-normal text-slate-400 leading-relaxed">
                    <?= $maxQuota !== null
                        ? ('Trạng thái tải hướng dẫn theo định mức được giao (' . $maxQuota . ' sinh viên).')
                        : 'Chưa ghi nhận định mức tối đa trong hồ sơ giảng viên.' ?>
                </p>
            </div>
        </div>
    </div>

    <?php if (!empty($lecturerSections)): ?>
    <!-- Course Project Sections Strip (Đồ án Học phần Tín chỉ) -->
    <div>
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <div>
                <p class="text-xs font-medium text-blue-700 dark:text-blue-400">Học phần tín chỉ</p>
                <h2 class="text-lg font-semibold text-slate-900 dark:text-white tracking-tight">Lớp đồ án học phần đang phụ trách</h2>
            </div>
            <a href="course_sections.php" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-slate-900 dark:bg-slate-800 text-white text-xs font-medium hover:bg-blue-700 transition-colors no-underline">
                <span>Mở không gian lớp học phần</span>
                <span class="material-symbols-outlined text-sm" aria-hidden="true">arrow_forward</span>
            </a>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <?php foreach (array_slice($lecturerSections, 0, 6) as $sec): ?>
                <?php
                $secIdItem = (int)$sec['id'];
                $pendingCnt = (int)($sectionPendingCounts[$secIdItem] ?? 0);
                $isExaminerSec = ((int)$sec['lecturer_id'] !== (int)$lid && (int)($sec['examiner_id'] ?? 0) === (int)$lid);
                ?>
                <a href="course_sections.php?section_id=<?= (int)$secIdItem ?>"
                   class="group rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 shadow-sm hover:border-slate-300 dark:hover:border-slate-700 transition-colors flex flex-col justify-between gap-4 no-underline">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <span class="px-2.5 py-0.5 rounded-md text-xs font-mono font-medium bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-slate-700">
                                <?= htmlE((string)$sec['course_code']) ?> · <?= htmlE((string)$sec['section_code']) ?>
                            </span>
                            <span class="px-2.5 py-0.5 rounded-md text-xs font-medium <?= $isExaminerSec ? 'bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-800' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300' ?>">
                                <?= $isExaminerSec ? 'GV vấn đáp' : 'GV hướng dẫn' ?>
                            </span>
                        </div>
                        <h3 class="text-base font-semibold text-slate-900 dark:text-white group-hover:text-blue-600 transition-colors line-clamp-2">
                            <?= htmlE((string)$sec['course_name']) ?>
                        </h3>
                        <p class="text-xs font-normal text-slate-500 dark:text-slate-400 mt-1">
                            <?= htmlE(trim(formatSemesterLabel((string)($sec['semester'] ?? ''), true) . ' · ' . (string)($sec['academic_year'] ?? ''), ' ·')) ?> ·
                            <?= ($sec['grading_mode'] ?? '') === 'DUAL_EXAMINER' ? '2 GV chấm' : '1 GVHD' ?>
                        </p>
                    </div>
                    <div class="flex items-center justify-between pt-3 border-t border-slate-200 dark:border-slate-800 text-xs font-medium tabular-nums">
                        <span class="text-slate-600 dark:text-slate-300">
                            <?= (int)($sec['enrolled_count'] ?? 0) ?> sinh viên · <?= (int)($sec['group_count'] ?? 0) ?> nhóm
                        </span>
                        <?php if ($pendingCnt > 0): ?>
                            <span class="px-2.5 py-0.5 rounded-md text-xs font-medium bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-800">
                                <?= (int)$pendingCnt ?> chờ duyệt
                            </span>
                        <?php else: ?>
                            <span class="text-blue-700 dark:text-blue-400 text-xs font-medium">Chi tiết →</span>
                        <?php endif; ?>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Student Activity Stream -->
    <div>
        <div class="flex items-center justify-between mb-4">
            <div class="flex items-center gap-3">
                <span class="w-9 h-9 rounded-lg bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-slate-700 flex items-center justify-center">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">stream</span>
                </span>
                <div>
                    <h2 class="text-lg font-semibold tracking-tight text-slate-900 dark:text-white">Hoạt động gần đây</h2>
                    <p class="text-slate-500 dark:text-slate-400 text-xs font-medium">Tiến độ cập nhật từ sinh viên</p>
                </div>
            </div>
            <a href="submissions.php" class="text-xs font-medium text-blue-700 dark:text-blue-400 hover:underline">Xem tất cả</a>
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-xl p-5 border border-slate-200 dark:border-slate-800 shadow-sm">
            <?php if (empty($recent_activities)): ?>
                <div class="text-center py-8 text-slate-500 dark:text-slate-400">
                    <span class="material-symbols-outlined text-4xl mb-2" aria-hidden="true">history</span>
                    <p class="text-sm font-medium">Chưa có hoạt động mới</p>
                </div>
            <?php else: ?>
                <div class="divide-y divide-slate-200 dark:divide-slate-800">
                    <?php foreach ($recent_activities as $act): ?>
                        <div class="flex items-center gap-4 py-3.5 last:pb-0">
                            <div class="w-10 h-10 rounded-lg bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined <?= $act['type'] == 'b2b_report' ? 'text-emerald-600 dark:text-emerald-400' : 'text-blue-700 dark:text-blue-400' ?> text-[20px]" aria-hidden="true">
                                    <?= $act['type'] == 'b2b_report' ? 'corporate_fare' : 'article' ?>
                                </span>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between gap-2">
                                    <h3 class="text-sm font-semibold text-slate-900 dark:text-white truncate">
                                        <?= htmlE($act['full_name']) ?>
                                        <span class="text-slate-500 dark:text-slate-400 font-normal ml-1">nộp báo cáo tuần <?= $act['week_number'] ?></span>
                                    </h3>
                                    <span class="text-xs font-mono tabular-nums text-slate-500 dark:text-slate-400 shrink-0"><?= date('H:i · d/m', strtotime($act['created_at'])) ?></span>
                                </div>
                                <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-0.5 truncate max-w-2xl"><?= htmlE($act['topic_title']) ?></p>
                            </div>
                            <a href="submissions.php?student=<?= htmlE(urlencode($act['full_name'])) ?>" aria-label="Xem báo cáo của <?= htmlE($act['full_name']) ?>" class="w-10 h-10 rounded-lg bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex items-center justify-center text-slate-600 dark:text-slate-300 hover:bg-blue-700 hover:text-white hover:border-slate-300 transition-colors shrink-0">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Action Queues -->
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
        <!-- Section 1: Pending Registrations -->
        <div class="bg-white dark:bg-slate-900 rounded-xl p-5 border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col min-h-[260px]">
            <div class="flex items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="text-lg font-semibold tracking-tight text-slate-900 dark:text-white">Đăng ký mới</h2>
                    <p class="text-slate-500 dark:text-slate-400 text-xs font-medium mt-0.5">Cần duyệt ý kiến hướng dẫn</p>
                </div>
                <a href="registrations.php" aria-label="Mở trang duyệt đăng ký mới" class="w-10 min-h-[2.5rem] p-2.5 rounded-lg bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:text-blue-600 hover:bg-slate-100 dark:hover:bg-slate-700 flex items-center justify-center transition-colors">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_outward</span>
                </a>
            </div>

            <div class="space-y-2 flex-1" id="pendingListContainer">
                <?php if (empty($pending_list ?? [])): ?>
                    <div class="h-full flex flex-col items-center justify-center text-center py-8 text-slate-400 dark:text-slate-500">
                        <div class="w-12 h-12 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center mb-3">
                            <span class="material-symbols-outlined text-2xl text-slate-400" aria-hidden="true">all_inbox</span>
                        </div>
                        <p class="text-sm font-medium text-slate-500 dark:text-slate-400">Hộp thư đang trống</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($pending_list as $p): ?>
                        <a href="registrations.php" class="flex items-center gap-4 p-3.5 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors border border-slate-200 dark:border-slate-800 group no-underline">
                            <div class="w-10 h-10 rounded-lg bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex items-center justify-center font-semibold text-sm text-blue-700 dark:text-blue-400 shrink-0">
                                <?= htmlE(mb_strtoupper(mb_substr((string)$p['full_name'], 0, 1, 'UTF-8'), 'UTF-8')) ?>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2 mb-0.5">
                                    <h3 class="text-sm font-semibold text-slate-900 dark:text-white truncate"><?= htmlE($p['full_name']) ?></h3>
                                    <?php if (($p['reg_type'] ?? 'thesis') === 'b2b'): ?>
                                        <span class="px-2 py-0.5 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800 text-[11px] font-medium rounded-md shrink-0">Thực tập B2B</span>
                                    <?php else: ?>
                                        <span class="px-2 py-0.5 bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-slate-700 text-[11px] font-medium rounded-md shrink-0">Đồ án TN</span>
                                    <?php endif; ?>
                                </div>
                                <p class="text-xs text-slate-500 dark:text-slate-400 font-normal line-clamp-1"><?= htmlE($p['title']) ?></p>
                            </div>
                            <span class="material-symbols-outlined text-slate-400 dark:text-slate-500 group-hover:text-blue-600 transition-colors shrink-0" aria-hidden="true">chevron_right</span>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Section 2: New Outlines Review -->
        <div class="bg-white dark:bg-slate-900 rounded-xl p-5 border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col min-h-[260px]">
            <div class="flex items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="text-lg font-semibold tracking-tight text-slate-900 dark:text-white">Đề cương nộp</h2>
                    <p class="text-slate-500 dark:text-slate-400 text-xs font-medium mt-0.5">Xem xét và phê duyệt nội dung</p>
                </div>
                <a href="students.php" class="text-xs font-medium text-slate-700 dark:text-slate-200 bg-slate-50 dark:bg-slate-800 shrink-0 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors no-underline">Quản lý đề tài</a>
            </div>

            <div class="space-y-2 flex-1" id="outlineListContainer">
                <?php if (empty($new_outlines ?? [])): ?>
                    <div class="h-full flex flex-col items-center justify-center text-center text-slate-400 dark:text-slate-500 py-8">
                        <span class="material-symbols-outlined text-4xl mb-3" aria-hidden="true">move_to_inbox</span>
                        <p class="text-sm font-medium text-slate-500 dark:text-slate-400">Chưa có bài mới</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($new_outlines as $o): ?>
                        <a href="students.php" class="flex items-center gap-4 p-3.5 rounded-xl bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors border border-slate-200 dark:border-slate-700 group no-underline">
                            <div class="w-10 h-10 rounded-lg bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-slate-700 flex items-center justify-center font-semibold text-sm text-blue-700 dark:text-blue-400 shrink-0">
                                <?= htmlE(mb_strtoupper(mb_substr((string)$o['full_name'], 0, 1, 'UTF-8'), 'UTF-8')) ?>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h3 class="text-sm font-semibold text-slate-900 dark:text-white mb-0.5 truncate group-hover:text-blue-600 transition-colors"><?= htmlE($o['full_name']) ?></h3>
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200 text-[11px] font-medium rounded-md"><?= htmlE($o['submission_type'] ?? 'Chờ duyệt') ?></span>
                                    <span class="text-xs font-mono tabular-nums text-slate-500 dark:text-slate-400"><?= date('d/m/Y', strtotime($o['registration_date'])) ?></span>
                                </div>
                            </div>
                            <span class="material-symbols-outlined text-slate-400 dark:text-slate-500 group-hover:text-blue-600 transition-colors shrink-0" aria-hidden="true">arrow_right_alt</span>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="<?= BASE_URL ?>/assets/js/dashboard-refresher.js"></script>
<?php include '../includes/footer.php'; ?>