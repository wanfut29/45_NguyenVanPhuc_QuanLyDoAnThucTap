<?php

declare(strict_types=1);

require_once '../includes/auth.php';
require_once '../config/db.php';

checkRoles(['admin', 'secretary', 'dean', 'it_admin']);

use SmartThesis\Modules\Academic\Presentation\AcademicBridge;
use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

$canMutate = in_array(currentRole(), ['admin', 'secretary', 'dean'], true);
$page_title = 'Quản lý Lớp Học phần Đồ án';

$rounds = fetchAll(
    'SELECT id, semester, academic_year, status, start_date, end_date
     FROM registration_rounds
     ORDER BY academic_year DESC, start_date DESC, id DESC'
);
$courses = AcademicBridge::listCourses(false);
$activeCourses = array_values(array_filter($courses, static fn (array $c): bool => !empty($c['is_active'])));
$lecturers = fetchAll(
    "SELECT id, username, full_name, academic_rank, department
     FROM users
     WHERE role = 'lecturer' AND deleted_at IS NULL
     ORDER BY full_name ASC"
);
$sections = AcademicBridge::listCourseSections(null, null, null);
$students = fetchAll(
    "SELECT id, username, full_name, class_name
     FROM users
     WHERE role = 'student' AND deleted_at IS NULL
     ORDER BY username ASC
     LIMIT 300"
);

$courseDefaultsMap = [];
foreach ($courses as $cRow) {
    $cid = (int)($cRow['id'] ?? 0);
    if ($cid > 0) {
        $courseDefaultsMap[$cid] = [
            'course_code' => (string)($cRow['course_code'] ?? ''),
            'default_grading_mode' => (string)($cRow['default_grading_mode'] ?? 'SUPERVISOR_ONLY'),
            'default_min_team_size' => (int)($cRow['default_min_team_size'] ?? 1),
            'default_max_team_size' => (int)($cRow['default_max_team_size'] ?? 4),
        ];
    }
}

$sectionMap = [];
$totalSections = count($sections);
$statusCounts = [
    'all' => $totalSections,
    'open' => 0,
    'in_progress' => 0,
    'closed' => 0,
    'archived' => 0,
    'draft' => 0,
];
$dualSections = 0;
$totalEnrolled = 0;
$totalGroups = 0;

foreach ($sections as $sec) {
    $sid = (int)($sec['id'] ?? 0);
    if ($sid > 0) {
        $sectionMap[$sid] = $sec;
    }
    $st = (string)($sec['status'] ?? 'open');
    if (isset($statusCounts[$st])) {
        $statusCounts[$st]++;
    }
    if (($sec['grading_mode'] ?? '') === 'DUAL_EXAMINER') {
        $dualSections++;
    }
    $totalEnrolled += (int)($sec['enrolled_count'] ?? 0);
    $totalGroups += (int)($sec['group_count'] ?? 0);
}

$openSections = $statusCounts['open'];
$inProgressSections = $statusCounts['in_progress'];
$northStarSubtitle = $totalSections > 0
    ? ($openSections . ' đang mở · ' . $inProgressSections . ' đang diễn ra')
    : 'Chưa có dữ liệu lớp học phần';

$statusLabels = [
    'draft' => ['label' => 'Bản nháp', 'class' => 'bg-slate-100 text-slate-600 border-slate-200'],
    'open' => ['label' => 'Đang mở', 'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
    'in_progress' => ['label' => 'Đang diễn ra', 'class' => 'bg-indigo-50 text-indigo-700 border-indigo-200'],
    'closed' => ['label' => 'Đã đóng', 'class' => 'bg-amber-50 text-amber-800 border-amber-200'],
    'archived' => ['label' => 'Lưu trữ', 'class' => 'bg-slate-100 text-slate-500 border-slate-200'],
];

$csrfToken = CsrfManager::generateToken();
$jsConfig = [
    'csrfToken' => $csrfToken,
    'canMutate' => $canMutate,
    'apiUrl' => '../api/admin/course_sections.php',
    'sectionsById' => $sectionMap,
    'courseDefaultsById' => $courseDefaultsMap,
];

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0 animate-entrance">
    <!-- Header Command Deck -->
    <header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-medium text-primary dark:text-blue-400 mb-1">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">layers</span>
                <span>Điều phối tín chỉ · Lớp học phần &amp; ghi danh</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Lớp học phần đồ án</h1>
            <p class="text-slate-500 dark:text-slate-400 mt-1 font-normal text-xs sm:text-sm max-w-2xl mb-0">
                Mở lớp học phần theo học kỳ, phân công giảng viên hướng dẫn / vấn đáp, cấu hình tỷ trọng điểm và ghi danh sinh viên.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="courses.php"
               class="px-4 py-2 min-h-[2.5rem] bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 font-medium text-xs rounded-lg shadow-sm hover:border-primary hover:text-primary transition-colors flex items-center gap-2 no-underline">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">menu_book</span>
                <span>Danh mục học phần</span>
            </a>
            <?php if ($canMutate): ?>
                <button type="button" id="btnOpenCreateSection"
                        class="px-4 py-2 min-h-[2.5rem] bg-primary text-white font-medium text-xs rounded-lg shadow-sm hover:bg-blue-700 transition-colors flex items-center gap-2 border-none cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>
                    <span>Mở lớp học phần mới</span>
                </button>
            <?php endif; ?>
        </div>
    </header>

    <!-- 4-Column KPI Strip -->
    <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4" data-kpi-grid aria-label="Thống kê lớp học phần">
        <!-- North Star Dark Contrast Card -->
        <div class="st-kpi-card bg-slate-900 text-white p-5 rounded-xl border border-slate-800 shadow-sm" data-kpi-card="total_sections">
            <div class="space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-slate-400">Tổng lớp học phần</span>
                    <span class="w-9 h-9 rounded-lg bg-white/10 text-blue-300 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">layers</span>
                    </span>
                </div>
                <div>
                    <div class="text-3xl font-semibold tracking-tight text-white font-headline tabular-nums"><?= (int)$totalSections ?></div>
                    <p class="text-xs text-slate-400 font-normal mt-1 mb-0"><?= htmlE($northStarSubtitle) ?></p>
                </div>
            </div>
        </div>

        <div class="st-kpi-card bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between" data-kpi-card="open_sections">
            <div class="flex items-center justify-between gap-2 mb-3">
                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Đang mở ghi danh</span>
                <span class="w-9 h-9 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">lock_open</span>
                </span>
            </div>
            <div>
                <div class="text-3xl font-semibold text-emerald-600 font-headline tabular-nums"><?= (int)$openSections ?></div>
                <p class="text-xs text-slate-500 font-normal mt-1 mb-0">Lớp cho phép sinh viên tham gia</p>
            </div>
        </div>

        <div class="st-kpi-card bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between" data-kpi-card="dual_sections">
            <div class="flex items-center justify-between gap-2 mb-3">
                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Chế độ chấm 2 GV</span>
                <span class="w-9 h-9 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">co_present</span>
                </span>
            </div>
            <div>
                <div class="text-3xl font-semibold text-slate-900 dark:text-white font-headline tabular-nums"><?= (int)$dualSections ?></div>
                <p class="text-xs text-slate-500 font-normal mt-1 mb-0">Lớp chấm 2 GV (HD + Vấn đáp)</p>
            </div>
        </div>

        <div class="st-kpi-card bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between" data-kpi-card="total_enrolled">
            <div class="flex items-center justify-between gap-2 mb-3">
                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">SV đã ghi danh</span>
                <span class="w-9 h-9 rounded-lg bg-blue-50 text-primary flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">group_add</span>
                </span>
            </div>
            <div>
                <div class="text-3xl font-semibold text-slate-900 dark:text-white font-headline tabular-nums"><?= (int)$totalEnrolled ?></div>
                <p class="text-xs text-slate-500 font-normal mt-1 mb-0"><?= (int)$totalGroups ?> nhóm đồ án đã khởi tạo</p>
            </div>
        </div>
    </section>

    <!-- Sticky Control Toolbar -->
    <div class="sticky top-4 z-30 bg-white dark:bg-slate-900 p-3 sm:p-4 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm space-y-3 min-w-0">
        <div class="flex flex-col xl:flex-row xl:flex-wrap items-stretch xl:items-center justify-between gap-3 min-w-0">
            <!-- Zero-Reload Status Tabs -->
            <div class="flex items-center gap-1 p-1 bg-slate-100 dark:bg-slate-800/70 rounded-lg border border-slate-200/80 dark:border-slate-800 overflow-x-auto no-scrollbar max-w-full min-w-0" role="tablist" aria-label="Lọc trạng thái lớp học phần">
                <?php
                $tabDefs = [
                    'all' => 'Tất cả',
                    'open' => 'Đang mở',
                    'in_progress' => 'Đang diễn ra',
                    'closed' => 'Đã đóng',
                    'archived' => 'Lưu trữ',
                ];
                foreach ($tabDefs as $tabKey => $tabLabel):
                    $isDefActive = ($tabKey === 'all');
                ?>
                    <button type="button" data-tab="<?= htmlE($tabKey) ?>" role="tab" aria-selected="<?= htmlE($isDefActive ? 'true' : 'false') ?>"
                            class="tab-btn border-none text-xs transition-colors whitespace-nowrap outline-none flex items-center gap-1.5 cursor-pointer rounded-lg px-3.5 py-2 <?= htmlE($isDefActive ? 'font-semibold text-primary dark:text-blue-400 bg-white dark:bg-slate-800 shadow-sm' : 'font-medium bg-transparent text-slate-500 hover:text-slate-800 dark:hover:text-slate-200') ?>">
                        <span><?= htmlE($tabLabel) ?></span>
                        <span class="text-[11px] opacity-75 font-mono">(<?= (int)($statusCounts[$tabKey] ?? 0) ?>)</span>
                    </button>
                <?php endforeach; ?>
            </div>

            <!-- Round Select + Course Select + Search -->
            <div class="flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center gap-2 flex-1 xl:justify-end min-w-0">
                <select id="roundFilterSelect" aria-label="Lọc theo học kỳ / đợt học vụ"
                        class="w-full sm:w-auto sm:max-w-[180px] min-w-0 px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-medium text-slate-700 dark:text-slate-200 outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary">
                    <option value="">Tất cả học kỳ</option>
                    <?php foreach ($rounds as $rOpt): ?>
                        <option value="<?= (int)($rOpt['id'] ?? 0) ?>">
                            <?= htmlE(formatSemesterLabel((string)($rOpt['semester'] ?? ''), true) . ' · ' . (string)($rOpt['academic_year'] ?? '')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select id="courseFilterSelect" aria-label="Lọc theo học phần"
                        class="w-full sm:w-auto sm:max-w-[200px] min-w-0 px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-medium text-slate-700 dark:text-slate-200 outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary">
                    <option value="">Tất cả học phần</option>
                    <?php foreach ($courses as $cOpt): ?>
                        <option value="<?= (int)($cOpt['id'] ?? 0) ?>">
                            <?= htmlE((string)($cOpt['course_code'] ?? '') . ' · ' . (string)($cOpt['course_name'] ?? '')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <form id="sectionSearchForm" class="relative flex-1 sm:min-w-[180px] sm:max-w-xs group flex items-center gap-2 min-w-0">
                    <div class="relative flex-1 min-w-0">
                        <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-primary transition-colors text-lg pointer-events-none" aria-hidden="true">search</span>
                        <input type="search" id="sectionSearchInput" aria-label="Tìm theo mã lớp, mã học phần hoặc tên giảng viên"
                               placeholder="Tìm mã lớp, giảng viên…"
                               class="w-full pl-10 pr-4 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-medium text-slate-800 dark:text-slate-200 outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary transition-colors" />
                    </div>
                    <button type="button" id="btnClearSectionFilters" title="Xóa bộ lọc" aria-label="Xóa bộ lọc"
                            class="w-9 h-9 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-500 hover:text-rose-600 flex items-center justify-center shrink-0 transition-colors border-none cursor-pointer">
                        <span class="material-symbols-outlined text-sm" aria-hidden="true">close</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Course Sections Grid -->
    <?php if (empty($sections)): ?>
        <div class="bg-white dark:bg-slate-900 rounded-xl border border-dashed border-slate-200 dark:border-slate-800 p-10 text-center shadow-sm">
            <div class="w-12 h-12 rounded-lg bg-blue-50 text-primary flex items-center justify-center mx-auto mb-3">
                <span class="material-symbols-outlined text-2xl" aria-hidden="true">layers</span>
            </div>
            <h2 class="text-lg font-semibold text-slate-900 dark:text-white font-headline mb-1">Chưa có lớp học phần đồ án nào</h2>
            <p class="text-xs sm:text-sm text-slate-500 max-w-md mx-auto mb-5">Mở lớp học phần gắn với học kỳ và phân công giảng viên để bắt đầu ghi danh sinh viên.</p>
            <?php if ($canMutate): ?>
                <button type="button" id="btnEmptyCreateSection"
                        class="px-4 py-2.5 bg-primary text-white font-medium text-xs rounded-lg hover:bg-blue-700 transition-colors border-none cursor-pointer inline-flex items-center gap-2">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>
                    <span>Mở lớp học phần đầu tiên</span>
                </button>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div id="sectionsGrid" class="grid grid-cols-1 lg:grid-cols-2 gap-4 min-w-0">
            <?php foreach ($sections as $sec):
                $sid = (int)($sec['id'] ?? 0);
                $st = (string)($sec['status'] ?? 'open');
                $stMeta = $statusLabels[$st] ?? ['label' => $st, 'class' => 'bg-slate-100 text-slate-600 border-slate-200'];
                $mode = (string)($sec['grading_mode'] ?? 'SUPERVISOR_ONLY');
                $isDual = ($mode === 'DUAL_EXAMINER');
                $supPct = (int)round(((float)($sec['supervisor_weight'] ?? 1.0)) * 100);
                $examPct = (int)round(((float)($sec['examiner_weight'] ?? 0.0)) * 100);
                $enrolledCnt = (int)($sec['enrolled_count'] ?? 0);
                $maxStudents = max(1, (int)($sec['max_students'] ?? 60));
                $fillPct = min(100, (int)round(($enrolledCnt / $maxStudents) * 100));
                $semesterText = formatSemesterLabel((string)($sec['semester'] ?? ''), true) . ' · ' . (string)($sec['academic_year'] ?? '');
                $searchBlob = mb_strtolower(
                    (string)($sec['section_code'] ?? '') . ' ' .
                    (string)($sec['course_code'] ?? '') . ' ' .
                    (string)($sec['course_name'] ?? '') . ' ' .
                    (string)($sec['lecturer_name'] ?? '') . ' ' .
                    (string)($sec['examiner_name'] ?? '') . ' ' .
                    $semesterText,
                    'UTF-8'
                );
            ?>
            <article class="section-card st-record-card relative overflow-hidden bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-5 shadow-sm transition-colors flex flex-col justify-between gap-4 min-w-0"
                     data-record-card
                     data-section-id="<?= (int)$sid ?>"
                     data-status="<?= htmlE($st) ?>"
                     data-round-id="<?= (int)($sec['round_id'] ?? 0) ?>"
                     data-course-id="<?= (int)($sec['course_id'] ?? 0) ?>"
                     data-search="<?= htmlE($searchBlob) ?>">
                <div class="space-y-3 min-w-0">
                    <!-- Top Identity & Status Badges -->
                    <div class="flex items-start justify-between gap-2 flex-wrap">
                        <div class="flex items-center gap-2 flex-wrap min-w-0">
                            <span class="px-2.5 py-1 rounded-md bg-slate-900 text-white text-xs font-medium font-mono tabular-nums">
                                <?= htmlE((string)($sec['course_code'] ?? '')) ?> · <?= htmlE((string)($sec['section_code'] ?? '')) ?>
                            </span>
                            <span class="px-2.5 py-1 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-medium">
                                <?= htmlE($semesterText) ?>
                            </span>
                        </div>
                        <span class="px-2.5 py-1 rounded-md border text-xs font-medium <?= htmlE($stMeta['class']) ?>">
                            <?= htmlE($stMeta['label']) ?>
                        </span>
                    </div>

                    <!-- Course Title -->
                    <div class="min-w-0">
                        <h3 class="text-base font-semibold text-slate-900 dark:text-white font-headline leading-snug m-0 break-words">
                            <?= htmlE((string)($sec['course_name'] ?? '')) ?>
                        </h3>
                    </div>

                    <!-- Teaching Staff & Weights -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                        <div class="p-3 rounded-lg bg-slate-50 dark:bg-slate-800/50 border border-slate-200/70 dark:border-slate-800 min-w-0">
                            <span class="block text-xs font-normal text-slate-500 mb-0.5">GV hướng dẫn chính</span>
                            <span class="font-medium text-slate-800 dark:text-slate-100 block truncate"><?= htmlE((string)($sec['lecturer_name'] ?? 'Chưa phân công')) ?></span>
                            <?php if ($isDual): ?>
                                <span class="block text-xs font-normal text-amber-600 mt-1.5 mb-0.5">GV vấn đáp (2 GV)</span>
                                <span class="font-medium text-amber-800 dark:text-amber-300 block truncate">
                                    <?= htmlE(!empty($sec['examiner_name']) ? (string)$sec['examiner_name'] : 'Chưa gán GV vấn đáp') ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <div class="p-3 rounded-lg bg-slate-50 dark:bg-slate-800/50 border border-slate-200/70 dark:border-slate-800 space-y-1.5">
                            <div>
                                <span class="block text-xs font-normal text-slate-500 mb-0.5">Tỷ trọng chấm điểm</span>
                                <span class="font-medium <?= htmlE($isDual ? 'text-amber-700' : 'text-emerald-700') ?>">
                                    <?= htmlE($isDual ? ($supPct . '% HD / ' . $examPct . '% VĐ') : '100% GVHD') ?>
                                </span>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                                <span class="px-2 py-0.5 rounded-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-700 dark:text-slate-200 tabular-nums">
                                    <?= (int)($sec['min_team_size'] ?? 1) ?>–<?= (int)($sec['max_team_size'] ?? 4) ?> SV/nhóm
                                </span>
                                <span class="px-2 py-0.5 rounded-md text-xs font-medium <?= htmlE(!empty($sec['require_outline']) ? 'bg-blue-50 text-primary border border-blue-200' : 'bg-slate-100 text-slate-600') ?>">
                                    <?= htmlE(!empty($sec['require_outline']) ? 'Yêu cầu đề cương' : 'Miễn đề cương') ?>
                                </span>
                                <span class="px-2 py-0.5 rounded-md text-xs font-medium <?= htmlE(!empty($sec['allow_lineage_inheritance']) ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600') ?>">
                                    <?= htmlE(!empty($sec['allow_lineage_inheritance']) ? 'Kế thừa đề tài' : 'Không kế thừa') ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Capacity & Group Tracker -->
                    <div class="p-3 rounded-lg bg-slate-50 dark:bg-slate-800/40 border border-slate-200/70 dark:border-slate-800 space-y-2">
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="font-medium text-slate-700 dark:text-slate-200 tabular-nums">
                                Sĩ số: <span class="section-enrolled-count"><?= (int)$enrolledCnt ?></span> / <?= (int)$maxStudents ?> SV
                            </span>
                            <span class="font-medium text-slate-500 tabular-nums">
                                Nhóm: <?= (int)($sec['group_count'] ?? 0) ?> / <?= (int)($sec['max_groups'] ?? 20) ?>
                            </span>
                        </div>
                        <div class="w-full h-1.5 bg-slate-200 dark:bg-slate-700 rounded-md overflow-hidden">
                            <div class="h-1.5 bg-primary rounded-md transition-all" style="width: <?= (int)$fillPct ?>%"></div>
                        </div>
                    </div>
                </div>

                <!-- Action Bar -->
                <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center justify-end gap-2 flex-wrap">
                    <button type="button"
                            class="btn-open-enroll px-3.5 py-2 rounded-lg bg-blue-50 hover:bg-primary text-primary hover:text-white border border-blue-200 text-xs font-medium transition-colors inline-flex items-center gap-1.5 cursor-pointer"
                            data-section-id="<?= (int)$sid ?>"
                            aria-label="Ghi danh sinh viên lớp <?= htmlE((string)($sec['section_code'] ?? '')) ?>">
                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">group_add</span>
                        <span>Ghi danh sinh viên</span>
                    </button>
                    <?php if ($canMutate): ?>
                        <button type="button"
                                class="btn-edit-section px-3.5 py-2 rounded-lg bg-slate-900 hover:bg-primary text-white text-xs font-medium transition-colors inline-flex items-center gap-1.5 border-none cursor-pointer"
                                data-section-id="<?= (int)$sid ?>"
                                aria-label="Chỉnh sửa lớp <?= htmlE((string)($sec['section_code'] ?? '')) ?>">
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">edit</span>
                            <span>Chỉnh sửa lớp HP</span>
                        </button>
                    <?php endif; ?>
                </div>
            </article>
            <?php endforeach; ?>
        </div>

        <div id="noResultsContainer" class="hidden bg-white dark:bg-slate-900 rounded-xl border border-dashed border-slate-200 dark:border-slate-800 p-8 text-center">
            <span class="material-symbols-outlined text-4xl text-slate-300 mb-2" aria-hidden="true">search_off</span>
            <h3 class="text-base font-semibold text-slate-800 dark:text-white font-headline mb-1">Không có lớp học phần phù hợp</h3>
            <p class="text-xs text-slate-500 mb-0">Thử điều chỉnh học kỳ, trạng thái hoặc từ khóa tìm kiếm.</p>
        </div>
    <?php endif; ?>
</div>

<?php if ($canMutate): ?>
<!-- Create / Edit Course Section Modal -->
<div id="sectionModal" role="dialog" aria-modal="true" aria-labelledby="sectionModalTitle"
     class="hidden fixed inset-0 z-[120] bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-3 sm:p-6">
    <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-lg w-full max-w-3xl max-h-[92vh] overflow-hidden flex flex-col border border-slate-200 dark:border-slate-800">
        <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-9 h-9 rounded-lg bg-slate-100 dark:bg-slate-800 text-primary flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">layers</span>
                </div>
                <div class="min-w-0">
                    <span class="block text-xs font-medium text-primary">Cấu hình lớp học phần</span>
                    <h2 id="sectionModalTitle" class="text-base font-semibold text-slate-900 dark:text-white font-headline m-0">Mở lớp học phần mới</h2>
                </div>
            </div>
            <button type="button" id="btnCloseSectionModal" aria-label="Đóng hộp thoại lớp học phần"
                    class="w-9 h-9 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-500 hover:text-slate-900 flex items-center justify-center shrink-0 cursor-pointer">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
            </button>
        </div>

        <form id="sectionForm" class="p-6 overflow-y-auto flex-1 space-y-4">
            <input type="hidden" id="sectionFieldId" value="">
            <div id="sectionModalError" class="hidden p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium"></div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="sectionFieldCourse" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">Học phần *</label>
                    <select id="sectionFieldCourse" required
                            class="w-full px-3.5 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-medium outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary">
                        <option value="">-- Chọn học phần --</option>
                        <?php foreach ($activeCourses as $cOpt): ?>
                            <option value="<?= (int)($cOpt['id'] ?? 0) ?>">
                                <?= htmlE((string)($cOpt['course_code'] ?? '') . ' · ' . (string)($cOpt['course_name'] ?? '')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="sectionFieldRound" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">Học kỳ / Đợt học vụ *</label>
                    <select id="sectionFieldRound" required
                            class="w-full px-3.5 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-medium outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary">
                        <option value="">-- Chọn học kỳ --</option>
                        <?php foreach ($rounds as $rOpt): ?>
                            <option value="<?= (int)($rOpt['id'] ?? 0) ?>">
                                <?= htmlE(formatSemesterLabel((string)($rOpt['semester'] ?? ''), true) . ' · ' . (string)($rOpt['academic_year'] ?? '')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="sectionFieldCode" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">Mã lớp học phần *</label>
                    <input type="text" id="sectionFieldCode" required maxlength="64" placeholder="VD: KTPM3101-01-HK1-2627"
                           class="w-full px-3.5 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-mono font-medium uppercase outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary">
                </div>
                <div>
                    <label for="sectionFieldStatus" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">Trạng thái lớp *</label>
                    <select id="sectionFieldStatus" required
                            class="w-full px-3.5 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-medium outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary">
                        <option value="open">Đang mở (open)</option>
                        <option value="draft">Bản nháp (draft)</option>
                        <option value="in_progress">Đang diễn ra (in_progress)</option>
                        <option value="closed">Đã đóng (closed)</option>
                        <option value="archived">Lưu trữ (archived)</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="sectionFieldLecturer" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">Giảng viên phụ trách (GVHD) *</label>
                    <select id="sectionFieldLecturer" required
                            class="w-full px-3.5 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-medium outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary">
                        <option value="">-- Chọn giảng viên --</option>
                        <?php foreach ($lecturers as $lec): ?>
                            <option value="<?= (int)($lec['id'] ?? 0) ?>">
                                <?= htmlE(formatAcademicName($lec['academic_rank'] ?? null, (string)($lec['full_name'] ?? '')) . ' (' . (string)($lec['username'] ?? '') . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="sectionFieldGradingMode" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">Chế độ chấm điểm *</label>
                    <select id="sectionFieldGradingMode" required
                            class="w-full px-3.5 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-medium outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary">
                        <option value="SUPERVISOR_ONLY">SUPERVISOR_ONLY · 1 GVHD (100%)</option>
                        <option value="DUAL_EXAMINER">DUAL_EXAMINER · 2 GV (HD + Vấn đáp)</option>
                    </select>
                </div>
            </div>

            <!-- Dynamic Dual-Examiner Fields -->
            <div id="examinerFieldsGroup" class="hidden p-4 rounded-xl bg-amber-50/70 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 space-y-3">
                <div class="text-xs font-medium text-amber-700 flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[15px]" aria-hidden="true">co_present</span>
                    <span>Cấu hình giảng viên vấn đáp &amp; tỷ trọng (tổng = 1.00)</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label for="sectionFieldExaminer" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1">GV vấn đáp</label>
                        <select id="sectionFieldExaminer"
                                class="w-full px-3 py-2 bg-white dark:bg-slate-800 border border-amber-200 dark:border-slate-700 rounded-lg text-xs font-medium outline-none">
                            <option value="">-- Để trống (gán sau) --</option>
                            <?php foreach ($lecturers as $lec): ?>
                                <option value="<?= (int)($lec['id'] ?? 0) ?>">
                                    <?= htmlE(formatAcademicName($lec['academic_rank'] ?? null, (string)($lec['full_name'] ?? '')) . ' (' . (string)($lec['username'] ?? '') . ')') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="sectionFieldSupWeight" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1">Tỷ trọng GVHD</label>
                        <input type="number" id="sectionFieldSupWeight" step="0.05" min="0.10" max="0.95" value="0.60"
                               class="w-full px-3 py-2 bg-white dark:bg-slate-800 border border-amber-200 dark:border-slate-700 rounded-lg text-xs font-medium tabular-nums outline-none">
                    </div>
                    <div>
                        <label for="sectionFieldExamWeight" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1">Tỷ trọng vấn đáp</label>
                        <input type="number" id="sectionFieldExamWeight" step="0.05" min="0.05" max="0.90" value="0.40"
                               class="w-full px-3 py-2 bg-white dark:bg-slate-800 border border-amber-200 dark:border-slate-700 rounded-lg text-xs font-medium tabular-nums outline-none">
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div>
                    <label for="sectionFieldMinTeam" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">Nhóm tối thiểu</label>
                    <input type="number" id="sectionFieldMinTeam" min="1" max="4" value="1" required
                           class="w-full px-3.5 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-medium tabular-nums outline-none">
                </div>
                <div>
                    <label for="sectionFieldMaxTeam" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">Nhóm tối đa</label>
                    <input type="number" id="sectionFieldMaxTeam" min="1" max="4" value="4" required
                           class="w-full px-3.5 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-medium tabular-nums outline-none">
                </div>
                <div>
                    <label for="sectionFieldMaxStudents" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">Sĩ số SV tối đa</label>
                    <input type="number" id="sectionFieldMaxStudents" min="1" max="500" value="60" required
                           class="w-full px-3.5 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-medium tabular-nums outline-none">
                </div>
                <div>
                    <label for="sectionFieldMaxGroups" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">Số nhóm tối đa</label>
                    <input type="number" id="sectionFieldMaxGroups" min="1" max="200" value="20" required
                           class="w-full px-3.5 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-medium tabular-nums outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="sectionFieldOpenAt" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">Mở ghi danh từ (tùy chọn)</label>
                    <input type="datetime-local" id="sectionFieldOpenAt"
                           class="w-full px-3.5 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-medium outline-none">
                </div>
                <div>
                    <label for="sectionFieldCloseAt" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">Đóng ghi danh lúc (tùy chọn)</label>
                    <input type="datetime-local" id="sectionFieldCloseAt"
                           class="w-full px-3.5 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-medium outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <label class="flex items-center gap-2.5 p-3 rounded-lg bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 cursor-pointer">
                    <input type="checkbox" id="sectionFieldRequireOutline" class="w-4 h-4 rounded text-primary">
                    <span class="text-xs font-medium text-slate-700 dark:text-slate-200">Bắt buộc duyệt đề cương trước nộp cuối kỳ</span>
                </label>
                <label class="flex items-center gap-2.5 p-3 rounded-lg bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 cursor-pointer">
                    <input type="checkbox" id="sectionFieldAllowInheritance" checked class="w-4 h-4 rounded text-primary">
                    <span class="text-xs font-medium text-slate-700 dark:text-slate-200">Cho phép kế thừa từ đồ án trước</span>
                </label>
            </div>

            <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center justify-end gap-2.5">
                <button type="button" id="btnCancelSectionModal"
                        class="px-4 py-2 rounded-lg bg-slate-100 text-slate-700 text-xs font-medium border-none cursor-pointer hover:bg-slate-200 transition-colors">
                    Hủy
                </button>
                <button type="submit" id="btnSubmitSection"
                        class="px-5 py-2 rounded-lg bg-primary hover:bg-blue-700 text-white text-xs font-medium border-none cursor-pointer transition-colors shadow-sm">
                    Lưu lớp học phần
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Enroll Students Modal -->
<div id="enrollModal" role="dialog" aria-modal="true" aria-labelledby="enrollModalTitle"
     class="hidden fixed inset-0 z-[125] bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-3 sm:p-6">
    <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-lg w-full max-w-4xl max-h-[92vh] overflow-hidden flex flex-col border border-slate-200 dark:border-slate-800">
        <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-9 h-9 rounded-lg bg-blue-50 text-primary flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">group_add</span>
                </div>
                <div class="min-w-0">
                    <span class="block text-xs font-medium text-primary">Danh sách ghi danh tín chỉ</span>
                    <h2 id="enrollModalTitle" class="text-base font-semibold text-slate-900 dark:text-white font-headline m-0 truncate">Ghi danh sinh viên</h2>
                    <p id="enrollModalSectionLabel" class="text-xs font-normal text-slate-500 m-0 truncate"></p>
                </div>
            </div>
            <button type="button" id="btnCloseEnrollModal" aria-label="Đóng hộp thoại ghi danh"
                    class="w-9 h-9 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-500 hover:text-slate-900 flex items-center justify-center shrink-0 cursor-pointer">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
            </button>
        </div>

        <div class="p-6 overflow-y-auto flex-1 space-y-5">
            <?php if ($canMutate): ?>
                <form id="enrollForm" class="p-4 sm:p-5 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-800 space-y-4">
                    <input type="hidden" id="enrollSectionId" value="">
                    <div id="enrollResultBox" class="hidden p-3 rounded-lg text-xs font-medium border space-y-1.5"></div>

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                        <div>
                            <label for="enrollStudentCodes" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">
                                Nhập MSSV (phân cách bằng dấu phẩy, khoảng trắng hoặc xuống dòng)
                            </label>
                            <textarea id="enrollStudentCodes" rows="4" placeholder="VD: CNTT2210001, KTPM2210001&#10;HTTT2210001"
                                      class="w-full px-3.5 py-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-mono outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary"></textarea>
                        </div>

                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <label for="enrollStudentSelect" class="text-xs font-medium text-slate-600 dark:text-slate-300">
                                    Hoặc chọn nhanh sinh viên từ danh sách
                                </label>
                                <input type="search" id="enrollQuickSearch" placeholder="Lọc MSSV / tên…" aria-label="Lọc danh sách sinh viên chọn nhanh"
                                       class="px-2.5 py-1 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg text-xs outline-none w-36">
                            </div>
                            <select id="enrollStudentSelect" multiple size="4"
                                    class="w-full px-3 py-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-medium outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary">
                                <?php foreach ($students as $stu): ?>
                                    <option value="<?= (int)($stu['id'] ?? 0) ?>"
                                            data-search="<?= htmlE(mb_strtolower((string)($stu['username'] ?? '') . ' ' . (string)($stu['full_name'] ?? '') . ' ' . (string)($stu['class_name'] ?? ''), 'UTF-8')) ?>">
                                        <?= htmlE((string)($stu['username'] ?? '') . ' — ' . (string)($stu['full_name'] ?? '') . (!empty($stu['class_name']) ? ' (' . (string)$stu['class_name'] . ')' : '')) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" id="enforcePrerequisite" checked class="w-4 h-4 rounded text-primary">
                            <span class="text-xs font-medium text-slate-700 dark:text-slate-200">Kiểm tra điều kiện tiên quyết</span>
                        </label>
                        <button type="submit" id="btnSubmitEnroll"
                                class="px-4 py-2 rounded-lg bg-primary hover:bg-blue-700 text-white text-xs font-medium border-none cursor-pointer transition-colors inline-flex items-center justify-center gap-1.5">
                            <span class="material-symbols-outlined text-[17px]" aria-hidden="true">person_add</span>
                            <span>Ghi danh vào lớp</span>
                        </button>
                    </div>
                </form>
            <?php endif; ?>

            <!-- Currently Enrolled Students Roster -->
            <div class="space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-xs font-semibold text-slate-600 dark:text-slate-300 m-0">
                        Sinh viên đã ghi danh (<span id="enrolledRosterCount">0</span>)
                    </h3>
                </div>
                <div class="overflow-x-auto no-scrollbar rounded-xl border border-slate-200 dark:border-slate-800">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-xs font-medium text-slate-500">
                                <th class="py-2.5 px-3 font-medium">MSSV</th>
                                <th class="py-2.5 px-3 font-medium">Họ tên</th>
                                <th class="py-2.5 px-3 font-medium">Lớp SH</th>
                                <th class="py-2.5 px-3 font-medium">Nhóm đồ án</th>
                                <th class="py-2.5 px-3 font-medium">Trạng thái</th>
                                <th class="py-2.5 px-3 text-right font-medium">Điểm TK</th>
                            </tr>
                        </thead>
                        <tbody id="enrolledRosterBody" class="divide-y divide-slate-100 dark:divide-slate-800"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(() => {
    const cfg = <?= json_encode($jsConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    // 1. Zero-reload Tab, Round, Course & Search Filter Controller
    let currentTab = 'all';
    const tabBtns = document.querySelectorAll('.tab-btn');
    const roundSelect = document.getElementById('roundFilterSelect');
    const courseSelect = document.getElementById('courseFilterSelect');
    const searchInput = document.getElementById('sectionSearchInput');
    const searchForm = document.getElementById('sectionSearchForm');
    const clearBtn = document.getElementById('btnClearSectionFilters');
    const noResults = document.getElementById('noResultsContainer');

    const ACTIVE_TAB_CLS = 'tab-btn border-none text-xs font-semibold text-primary dark:text-blue-400 bg-white dark:bg-slate-800 px-3.5 py-2 rounded-lg shadow-sm transition-colors whitespace-nowrap outline-none flex items-center gap-1.5 cursor-pointer';
    const INACTIVE_TAB_CLS = 'tab-btn border-none bg-transparent text-xs font-medium text-slate-500 hover:text-slate-800 dark:hover:text-slate-200 py-2 px-3.5 rounded-lg transition-colors whitespace-nowrap outline-none flex items-center gap-1.5 cursor-pointer';

    function applySectionFilters() {
        const roundVal = roundSelect ? roundSelect.value : '';
        const courseVal = courseSelect ? courseSelect.value : '';
        const q = (searchInput ? searchInput.value : '').toLowerCase().trim();
        const cards = document.querySelectorAll('.section-card');
        let visible = 0;

        cards.forEach((card) => {
            const st = card.dataset.status || '';
            const rid = card.dataset.roundId || '';
            const cid = card.dataset.courseId || '';
            const hay = (card.dataset.search || '').toLowerCase();

            const matchTab = currentTab === 'all' || st === currentTab;
            const matchRound = !roundVal || rid === roundVal;
            const matchCourse = !courseVal || cid === courseVal;
            const matchQuery = !q || hay.includes(q);
            const show = matchTab && matchRound && matchCourse && matchQuery;

            card.classList.toggle('hidden', !show);
            if (show) {
                visible++;
            }
        });

        if (noResults) {
            noResults.classList.toggle('hidden', visible > 0);
        }
    }

    function selectSectionTab(tab, pushHistory = true) {
        currentTab = tab;
        tabBtns.forEach((btn) => {
            const isTarget = btn.dataset.tab === tab;
            btn.className = isTarget ? ACTIVE_TAB_CLS : INACTIVE_TAB_CLS;
            btn.setAttribute('aria-selected', isTarget ? 'true' : 'false');
        });

        applySectionFilters();

        if (pushHistory) {
            const url = new URL(window.location.href);
            if (tab === 'all') {
                url.searchParams.delete('tab');
            } else {
                url.searchParams.set('tab', tab);
            }
            window.history.pushState({}, '', url.toString());
        }
    }

    tabBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            selectSectionTab(btn.dataset.tab || 'all', true);
        });
    });

    if (roundSelect) roundSelect.addEventListener('change', applySectionFilters);
    if (courseSelect) courseSelect.addEventListener('change', applySectionFilters);
    if (searchInput) searchInput.addEventListener('input', applySectionFilters);
    if (searchForm) {
        searchForm.addEventListener('submit', (e) => {
            e.preventDefault();
            applySectionFilters();
        });
    }
    if (clearBtn) {
        clearBtn.addEventListener('click', () => {
            if (roundSelect) roundSelect.value = '';
            if (courseSelect) courseSelect.value = '';
            if (searchInput) searchInput.value = '';
            const url = new URL(window.location.href);
            url.searchParams.delete('course_id');
            window.history.pushState({}, '', url.toString());
            selectSectionTab('all', true);
        });
    }

    const urlParams = new URLSearchParams(window.location.search);
    const initialCourseId = urlParams.get('course_id') || '';
    if (initialCourseId && courseSelect) {
        courseSelect.value = initialCourseId;
    }
    const initialTab = urlParams.get('tab') || 'all';
    if (['all', 'open', 'in_progress', 'closed', 'archived'].includes(initialTab) && initialTab !== 'all') {
        selectSectionTab(initialTab, false);
    } else if (initialCourseId) {
        applySectionFilters();
    }

    // 2. Create / Edit Section Modal
    const sectionModal = document.getElementById('sectionModal');
    const sectionForm = document.getElementById('sectionForm');
    const sectionModalTitle = document.getElementById('sectionModalTitle');
    const sectionModalError = document.getElementById('sectionModalError');
    const btnSubmitSection = document.getElementById('btnSubmitSection');

    const secIdField = document.getElementById('sectionFieldId');
    const secCourseField = document.getElementById('sectionFieldCourse');
    const secRoundField = document.getElementById('sectionFieldRound');
    const secCodeField = document.getElementById('sectionFieldCode');
    const secStatusField = document.getElementById('sectionFieldStatus');
    const secLecturerField = document.getElementById('sectionFieldLecturer');
    const secModeField = document.getElementById('sectionFieldGradingMode');
    const examinerGroup = document.getElementById('examinerFieldsGroup');
    const secExaminerField = document.getElementById('sectionFieldExaminer');
    const secSupWeightField = document.getElementById('sectionFieldSupWeight');
    const secExamWeightField = document.getElementById('sectionFieldExamWeight');
    const secMinTeamField = document.getElementById('sectionFieldMinTeam');
    const secMaxTeamField = document.getElementById('sectionFieldMaxTeam');
    const secMaxStudentsField = document.getElementById('sectionFieldMaxStudents');
    const secMaxGroupsField = document.getElementById('sectionFieldMaxGroups');
    const secOpenAtField = document.getElementById('sectionFieldOpenAt');
    const secCloseAtField = document.getElementById('sectionFieldCloseAt');
    const secReqOutlineField = document.getElementById('sectionFieldRequireOutline');
    const secAllowInheritField = document.getElementById('sectionFieldAllowInheritance');

    function setSectionError(msg) {
        if (!sectionModalError) return;
        if (!msg) {
            sectionModalError.textContent = '';
            sectionModalError.classList.add('hidden');
            return;
        }
        sectionModalError.textContent = msg;
        sectionModalError.classList.remove('hidden');
    }

    function toggleExaminerVisibility() {
        if (!secModeField || !examinerGroup) return;
        const isDual = secModeField.value === 'DUAL_EXAMINER';
        examinerGroup.classList.toggle('hidden', !isDual);
        if (isDual && secSupWeightField && secExamWeightField) {
            const supW = parseFloat(secSupWeightField.value || '0.6');
            const examW = parseFloat(secExamWeightField.value || '0.4');
            if (Number.isNaN(supW) || Number.isNaN(examW) || examW <= 0) {
                secSupWeightField.value = '0.60';
                secExamWeightField.value = '0.40';
            }
        }
    }

    function toDateTimeLocal(dbValue) {
        if (!dbValue) return '';
        return String(dbValue).trim().replace(' ', 'T').slice(0, 16);
    }

    function openSectionModal(sectionData) {
        if (!sectionModal) return;
        setSectionError('');
        const isEdit = Boolean(sectionData && sectionData.id);
        if (sectionModalTitle) {
            sectionModalTitle.textContent = isEdit
                ? 'Chỉnh sửa Lớp HP: ' + (sectionData.section_code || '')
                : 'Mở Lớp Học phần mới';
        }
        if (secIdField) secIdField.value = isEdit ? String(sectionData.id) : '';
        if (secCourseField) {
            secCourseField.value = isEdit ? String(sectionData.course_id || '') : (initialCourseId || '');
            secCourseField.disabled = isEdit;
        }
        if (secRoundField) {
            secRoundField.value = isEdit ? String(sectionData.round_id || '') : '';
            secRoundField.disabled = isEdit;
        }
        if (secCodeField) secCodeField.value = isEdit ? (sectionData.section_code || '') : '';
        if (secStatusField) secStatusField.value = isEdit ? (sectionData.status || 'open') : 'open';
        if (secLecturerField) secLecturerField.value = isEdit ? String(sectionData.lecturer_id || '') : '';
        if (secModeField) secModeField.value = isEdit ? (sectionData.grading_mode || 'SUPERVISOR_ONLY') : 'SUPERVISOR_ONLY';
        if (secExaminerField) secExaminerField.value = isEdit && sectionData.examiner_id ? String(sectionData.examiner_id) : '';
        if (secSupWeightField) secSupWeightField.value = isEdit ? Number(sectionData.supervisor_weight ?? 0.6).toFixed(2) : '0.60';
        if (secExamWeightField) secExamWeightField.value = isEdit ? Number(sectionData.examiner_weight ?? 0.4).toFixed(2) : '0.40';
        if (secMinTeamField) secMinTeamField.value = isEdit ? String(sectionData.min_team_size ?? 1) : '1';
        if (secMaxTeamField) secMaxTeamField.value = isEdit ? String(sectionData.max_team_size ?? 4) : '4';
        if (secMaxStudentsField) secMaxStudentsField.value = isEdit ? String(sectionData.max_students ?? 60) : '60';
        if (secMaxGroupsField) secMaxGroupsField.value = isEdit ? String(sectionData.max_groups ?? 20) : '20';
        if (secOpenAtField) secOpenAtField.value = isEdit ? toDateTimeLocal(sectionData.enroll_open_at) : '';
        if (secCloseAtField) secCloseAtField.value = isEdit ? toDateTimeLocal(sectionData.enroll_close_at) : '';
        if (secReqOutlineField) secReqOutlineField.checked = isEdit ? Boolean(Number(sectionData.require_outline ?? 0)) : false;
        if (secAllowInheritField) secAllowInheritField.checked = isEdit ? Boolean(Number(sectionData.allow_lineage_inheritance ?? 1)) : true;

        if (!isEdit && secCourseField && secCourseField.value && cfg.courseDefaultsById && cfg.courseDefaultsById[secCourseField.value]) {
            const def = cfg.courseDefaultsById[secCourseField.value];
            if (secModeField) secModeField.value = def.default_grading_mode || 'SUPERVISOR_ONLY';
            if (secMinTeamField) secMinTeamField.value = String(def.default_min_team_size ?? 1);
            if (secMaxTeamField) secMaxTeamField.value = String(def.default_max_team_size ?? 4);
        }

        toggleExaminerVisibility();
        sectionModal.classList.remove('hidden');
    }

    function closeSectionModal() {
        if (sectionModal) sectionModal.classList.add('hidden');
    }

    if (secCourseField) {
        secCourseField.addEventListener('change', () => {
            if (secIdField && secIdField.value) return;
            const def = cfg.courseDefaultsById ? cfg.courseDefaultsById[secCourseField.value] : null;
            if (!def) return;
            if (secModeField) secModeField.value = def.default_grading_mode || 'SUPERVISOR_ONLY';
            if (secMinTeamField) secMinTeamField.value = String(def.default_min_team_size ?? 1);
            if (secMaxTeamField) secMaxTeamField.value = String(def.default_max_team_size ?? 4);
            toggleExaminerVisibility();
        });
    }

    if (secModeField) {
        secModeField.addEventListener('change', toggleExaminerVisibility);
    }

    if (secSupWeightField && secExamWeightField) {
        secSupWeightField.addEventListener('input', () => {
            const supW = parseFloat(secSupWeightField.value);
            if (!Number.isNaN(supW) && supW >= 0 && supW <= 1) {
                secExamWeightField.value = (Math.round((1 - supW) * 100) / 100).toFixed(2);
            }
        });
        secExamWeightField.addEventListener('input', () => {
            const examW = parseFloat(secExamWeightField.value);
            if (!Number.isNaN(examW) && examW >= 0 && examW <= 1) {
                secSupWeightField.value = (Math.round((1 - examW) * 100) / 100).toFixed(2);
            }
        });
    }

    ['btnOpenCreateSection', 'btnEmptyCreateSection'].forEach((id) => {
        const el = document.getElementById(id);
        if (el) el.addEventListener('click', () => openSectionModal(null));
    });
    ['btnCloseSectionModal', 'btnCancelSectionModal'].forEach((id) => {
        const el = document.getElementById(id);
        if (el) el.addEventListener('click', closeSectionModal);
    });
    if (sectionModal) {
        sectionModal.addEventListener('click', (e) => {
            if (e.target === sectionModal) closeSectionModal();
        });
    }

    document.querySelectorAll('.btn-edit-section').forEach((btn) => {
        btn.addEventListener('click', () => {
            const sid = btn.getAttribute('data-section-id') || '';
            const secData = (cfg.sectionsById && cfg.sectionsById[sid]) ? cfg.sectionsById[sid] : null;
            if (secData) openSectionModal(secData);
        });
    });

    if (sectionForm) {
        sectionForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            setSectionError('');
            const sid = secIdField ? parseInt(secIdField.value || '0', 10) : 0;
            const isEdit = sid > 0;
            const gradingMode = secModeField ? secModeField.value : 'SUPERVISOR_ONLY';

            const payload = {
                action: isEdit ? 'update_section' : 'create_section',
                csrf_token: cfg.csrfToken,
                section_code: secCodeField ? secCodeField.value.trim() : '',
                lecturer_id: secLecturerField ? parseInt(secLecturerField.value || '0', 10) : 0,
                grading_mode: gradingMode,
                examiner_id: gradingMode === 'DUAL_EXAMINER' && secExaminerField && secExaminerField.value
                    ? parseInt(secExaminerField.value, 10)
                    : null,
                supervisor_weight: gradingMode === 'DUAL_EXAMINER' && secSupWeightField
                    ? parseFloat(secSupWeightField.value || '0.6')
                    : 1.00,
                examiner_weight: gradingMode === 'DUAL_EXAMINER' && secExamWeightField
                    ? parseFloat(secExamWeightField.value || '0.4')
                    : 0.00,
                min_team_size: secMinTeamField ? parseInt(secMinTeamField.value || '1', 10) : 1,
                max_team_size: secMaxTeamField ? parseInt(secMaxTeamField.value || '4', 10) : 4,
                max_students: secMaxStudentsField ? parseInt(secMaxStudentsField.value || '60', 10) : 60,
                max_groups: secMaxGroupsField ? parseInt(secMaxGroupsField.value || '20', 10) : 20,
                require_outline: secReqOutlineField ? secReqOutlineField.checked : false,
                allow_lineage_inheritance: secAllowInheritField ? secAllowInheritField.checked : true,
                enroll_open_at: secOpenAtField ? secOpenAtField.value : '',
                enroll_close_at: secCloseAtField ? secCloseAtField.value : '',
                status: secStatusField ? secStatusField.value : 'open',
            };
            if (isEdit) {
                payload.section_id = sid;
            } else {
                payload.course_id = secCourseField ? parseInt(secCourseField.value || '0', 10) : 0;
                payload.round_id = secRoundField ? parseInt(secRoundField.value || '0', 10) : 0;
            }

            if (btnSubmitSection) btnSubmitSection.disabled = true;
            try {
                const resp = await fetch(cfg.apiUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': cfg.csrfToken,
                    },
                    body: JSON.stringify(payload),
                });
                const resJson = await resp.json();
                if (!resp.ok || !resJson.success) {
                    setSectionError(resJson.message || 'Không thể lưu cấu hình lớp học phần.');
                    return;
                }
                closeSectionModal();
                if (typeof Toast !== 'undefined') {
                    Toast.fire({ icon: 'success', title: resJson.message || 'Đã lưu lớp học phần.' });
                }
                window.setTimeout(() => window.location.reload(), 450);
            } catch (err) {
                setSectionError('Lỗi kết nối khi lưu lớp học phần.');
            } finally {
                if (btnSubmitSection) btnSubmitSection.disabled = false;
            }
        });
    }

    // 3. Enroll Students Modal (100% safe DOM API: createElement / textContent / replaceChildren)
    const enrollModal = document.getElementById('enrollModal');
    const enrollSectionIdField = document.getElementById('enrollSectionId');
    const enrollSectionLabel = document.getElementById('enrollModalSectionLabel');
    const enrollForm = document.getElementById('enrollForm');
    const enrollCodesField = document.getElementById('enrollStudentCodes');
    const enrollSelectField = document.getElementById('enrollStudentSelect');
    const enrollQuickSearch = document.getElementById('enrollQuickSearch');
    const enforcePrereqField = document.getElementById('enforcePrerequisite');
    const enrollResultBox = document.getElementById('enrollResultBox');
    const btnSubmitEnroll = document.getElementById('btnSubmitEnroll');
    const rosterCountEl = document.getElementById('enrolledRosterCount');
    const rosterBody = document.getElementById('enrolledRosterBody');
    let enrollmentChanged = false;

    function createEmptyRow(text) {
        const tr = document.createElement('tr');
        const td = document.createElement('td');
        td.colSpan = 6;
        td.className = 'py-6 px-4 text-center text-slate-400 font-medium';
        td.textContent = text;
        tr.appendChild(td);
        return tr;
    }

    function renderEnrollments(enrollments) {
        if (!rosterBody) return;
        const list = Array.isArray(enrollments) ? enrollments : [];
        if (rosterCountEl) {
            rosterCountEl.textContent = String(list.length);
        }
        if (list.length === 0) {
            rosterBody.replaceChildren(createEmptyRow('Chưa có sinh viên nào được ghi danh vào lớp học phần này.'));
            return;
        }

        const fragment = document.createDocumentFragment();
        const statusTextMap = {
            enrolled: 'Đang học',
            completed: 'Hoàn tất',
            dropped: 'Đã rút',
        };

        list.forEach((row) => {
            const tr = document.createElement('tr');
            tr.className = 'hover:bg-slate-50/70 dark:hover:bg-slate-800/40';

            const tdCode = document.createElement('td');
            tdCode.className = 'py-2.5 px-3 font-mono font-bold text-slate-900 dark:text-white whitespace-nowrap';
            tdCode.textContent = row.student_code || '—';

            const tdName = document.createElement('td');
            tdName.className = 'py-2.5 px-3 font-bold text-slate-800 dark:text-slate-100';
            tdName.textContent = row.full_name || '—';

            const tdClass = document.createElement('td');
            tdClass.className = 'py-2.5 px-3 text-slate-600 dark:text-slate-300';
            tdClass.textContent = row.class_name || '—';

            const tdGroup = document.createElement('td');
            tdGroup.className = 'py-2.5 px-3 text-slate-600 dark:text-slate-300';
            tdGroup.textContent = row.group_code ? (row.group_code + (row.group_role === 'leader' ? ' (Nhóm trưởng)' : '')) : 'Chưa có nhóm';

            const tdStatus = document.createElement('td');
            tdStatus.className = 'py-2.5 px-3';
            const badge = document.createElement('span');
            const stKey = String(row.status || 'enrolled');
            badge.className = 'px-2 py-0.5 rounded-md text-xs font-medium ' + (
                stKey === 'completed'
                    ? 'bg-emerald-50 text-emerald-700'
                    : (stKey === 'dropped' ? 'bg-rose-50 text-rose-700' : 'bg-blue-50 text-primary')
            );
            badge.textContent = statusTextMap[stKey] || stKey;
            tdStatus.appendChild(badge);

            const tdScore = document.createElement('td');
            tdScore.className = 'py-2.5 px-3 text-right font-semibold tabular-nums text-slate-800 dark:text-slate-200';
            tdScore.textContent = row.final_score !== null && row.final_score !== undefined
                ? Number(row.final_score).toFixed(2)
                : '—';

            tr.appendChild(tdCode);
            tr.appendChild(tdName);
            tr.appendChild(tdClass);
            tr.appendChild(tdGroup);
            tr.appendChild(tdStatus);
            tr.appendChild(tdScore);
            fragment.appendChild(tr);
        });

        rosterBody.replaceChildren(fragment);
    }

    function renderEnrollFeedback(isOk, primaryMessage, skippedDetails, unresolvedCodes) {
        if (!enrollResultBox) return;
        enrollResultBox.className = 'p-3.5 rounded-lg text-xs font-medium border space-y-1.5 ' + (
            isOk
                ? 'bg-emerald-50 text-emerald-900 border-emerald-200'
                : 'bg-rose-50 text-rose-900 border-rose-200'
        );

        const nodes = [];
        const headline = document.createElement('div');
        headline.className = 'font-bold';
        headline.textContent = primaryMessage;
        nodes.push(headline);

        if (Array.isArray(skippedDetails) && skippedDetails.length > 0) {
            const ul = document.createElement('ul');
            ul.className = 'list-disc pl-4 space-y-0.5 m-0 text-[11px]';
            skippedDetails.forEach((item) => {
                const li = document.createElement('li');
                li.textContent = (item.student_code || '') + (item.full_name ? ' (' + item.full_name + ')' : '') + ': ' + (item.reason_label || item.reason_code || '');
                ul.appendChild(li);
            });
            nodes.push(ul);
        }

        if (Array.isArray(unresolvedCodes) && unresolvedCodes.length > 0) {
            const missDiv = document.createElement('div');
            missDiv.className = 'text-[11px] font-bold text-amber-800';
            missDiv.textContent = 'MSSV không tồn tại trong hệ thống: ' + unresolvedCodes.join(', ');
            nodes.push(missDiv);
        }

        enrollResultBox.replaceChildren(...nodes);
        enrollResultBox.classList.remove('hidden');
    }

    async function loadEnrollments(sectionId) {
        if (!rosterBody) return;
        rosterBody.replaceChildren(createEmptyRow('Đang tải danh sách sinh viên…'));
        try {
            const resp = await fetch(cfg.apiUrl + '?action=list_enrollments&section_id=' + encodeURIComponent(String(sectionId)), {
                headers: { 'Accept': 'application/json' },
            });
            const resJson = await resp.json();
            if (!resp.ok || !resJson.success) {
                rosterBody.replaceChildren(createEmptyRow(resJson.message || 'Không thể tải danh sách ghi danh.'));
                return;
            }
            renderEnrollments(resJson.enrollments || []);
        } catch (err) {
            rosterBody.replaceChildren(createEmptyRow('Lỗi kết nối khi tải danh sách ghi danh.'));
        }
    }

    function openEnrollModal(sectionId) {
        if (!enrollModal) return;
        enrollmentChanged = false;
        const secData = (cfg.sectionsById && cfg.sectionsById[String(sectionId)]) ? cfg.sectionsById[String(sectionId)] : null;
        if (enrollSectionIdField) enrollSectionIdField.value = String(sectionId);
        if (enrollSectionLabel) {
            enrollSectionLabel.textContent = secData
                ? ((secData.course_code || '') + ' · ' + (secData.section_code || '') + ' — ' + (secData.course_name || ''))
                : ('Lớp học phần #' + String(sectionId));
        }
        if (enrollCodesField) enrollCodesField.value = '';
        if (enrollSelectField) {
            Array.from(enrollSelectField.options).forEach((opt) => {
                opt.selected = false;
                opt.hidden = false;
            });
        }
        if (enrollQuickSearch) enrollQuickSearch.value = '';
        if (enforcePrereqField) enforcePrereqField.checked = true;
        if (enrollResultBox) {
            enrollResultBox.replaceChildren();
            enrollResultBox.classList.add('hidden');
        }

        enrollModal.classList.remove('hidden');
        loadEnrollments(sectionId);
    }

    function closeEnrollModal() {
        if (enrollModal) enrollModal.classList.add('hidden');
        if (enrollmentChanged) {
            window.location.reload();
        }
    }

    document.querySelectorAll('.btn-open-enroll').forEach((btn) => {
        btn.addEventListener('click', () => {
            const sid = parseInt(btn.getAttribute('data-section-id') || '0', 10);
            if (sid > 0) openEnrollModal(sid);
        });
    });

    const closeEnrollBtn = document.getElementById('btnCloseEnrollModal');
    if (closeEnrollBtn) closeEnrollBtn.addEventListener('click', closeEnrollModal);
    if (enrollModal) {
        enrollModal.addEventListener('click', (e) => {
            if (e.target === enrollModal) closeEnrollModal();
        });
    }

    if (enrollQuickSearch && enrollSelectField) {
        enrollQuickSearch.addEventListener('input', () => {
            const q = enrollQuickSearch.value.toLowerCase().trim();
            Array.from(enrollSelectField.options).forEach((opt) => {
                const hay = (opt.dataset.search || opt.textContent || '').toLowerCase();
                opt.hidden = Boolean(q && !hay.includes(q));
            });
        });
    }

    if (enrollForm) {
        enrollForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const sectionId = enrollSectionIdField ? parseInt(enrollSectionIdField.value || '0', 10) : 0;
            if (sectionId <= 0) return;

            const selectedIds = enrollSelectField
                ? Array.from(enrollSelectField.selectedOptions).map((opt) => parseInt(opt.value, 10)).filter((v) => v > 0)
                : [];
            const studentCodesRaw = enrollCodesField ? enrollCodesField.value.trim() : '';

            if (selectedIds.length === 0 && studentCodesRaw === '') {
                renderEnrollFeedback(false, 'Vui lòng chọn sinh viên hoặc nhập ít nhất một MSSV để ghi danh.', [], []);
                return;
            }

            if (btnSubmitEnroll) btnSubmitEnroll.disabled = true;
            try {
                const resp = await fetch(cfg.apiUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': cfg.csrfToken,
                    },
                    body: JSON.stringify({
                        action: 'enroll_students',
                        csrf_token: cfg.csrfToken,
                        section_id: sectionId,
                        student_ids: selectedIds,
                        student_codes: studentCodesRaw,
                        enforce_prerequisite: enforcePrereqField ? enforcePrereqField.checked : true,
                    }),
                });
                const resJson = await resp.json();
                const d = resJson.data || {};
                if (!resp.ok || !resJson.success) {
                    renderEnrollFeedback(false, resJson.message || 'Ghi danh sinh viên thất bại.', d.skipped_details || [], resJson.unresolved_codes || d.unresolved_codes || []);
                    return;
                }

                enrollmentChanged = true;
                renderEnrollFeedback(true, resJson.message || 'Ghi danh thành công.', d.skipped_details || [], d.unresolved_codes || []);
                if (Array.isArray(d.enrollments)) {
                    renderEnrollments(d.enrollments);
                } else {
                    loadEnrollments(sectionId);
                }
                if (d.section && d.section.enrolled_count !== undefined) {
                    const cardCountEl = document.querySelector('.section-card[data-section-id="' + String(sectionId) + '"] .section-enrolled-count');
                    if (cardCountEl) {
                        cardCountEl.textContent = String(d.section.enrolled_count);
                    }
                }
                if (enrollCodesField) enrollCodesField.value = '';
                if (enrollSelectField) {
                    Array.from(enrollSelectField.options).forEach((opt) => { opt.selected = false; });
                }
            } catch (err) {
                renderEnrollFeedback(false, 'Lỗi kết nối khi thực hiện ghi danh.', [], []);
            } finally {
                if (btnSubmitEnroll) btnSubmitEnroll.disabled = false;
            }
        });
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            if (sectionModal && !sectionModal.classList.contains('hidden')) closeSectionModal();
            if (enrollModal && !enrollModal.classList.contains('hidden')) closeEnrollModal();
        }
    });
})();
</script>

<style>
.no-scrollbar::-webkit-scrollbar { display: none; }
.no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
</style>

<?php include '../includes/footer.php'; ?>
