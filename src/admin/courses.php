<?php

declare(strict_types=1);

require_once '../includes/auth.php';
require_once '../config/db.php';

checkRoles(['admin', 'secretary', 'dean', 'it_admin']);

use SmartThesis\Modules\Academic\Presentation\AcademicBridge;
use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

$canMutate = in_array(currentRole(), ['admin', 'secretary', 'dean'], true);
$page_title = 'Danh mục Học phần Đồ án';

$courses = AcademicBridge::listCourses(false);

$courseById = [];
foreach ($courses as $cItem) {
    $cid = (int)($cItem['id'] ?? 0);
    if ($cid > 0) {
        $courseById[$cid] = $cItem;
    }
}

$totalCourses = count($courses);
$activeCourses = 0;
$inactiveCourses = 0;
$prereqCourses = 0;
$teamCapSum = 0;

foreach ($courses as $cItem) {
    if (!empty($cItem['is_active'])) {
        $activeCourses++;
    } else {
        $inactiveCourses++;
    }
    if (!empty($cItem['prerequisite_course_id'])) {
        $prereqCourses++;
    }
    $teamCapSum += (int)($cItem['default_max_team_size'] ?? 4);
}

$activePct = $totalCourses > 0 ? (int)round(($activeCourses / $totalCourses) * 100) : null;
$avgTeamCapText = $totalCourses > 0 ? number_format($teamCapSum / $totalCourses, 1) . ' SV' : 'Chưa có dữ liệu';
$northStarSubtitle = $totalCourses > 0
    ? ((string)$activePct . '% học phần đang kích hoạt mở lớp')
    : 'Chưa có dữ liệu học phần đồ án';

$csrfToken = CsrfManager::generateToken();
$jsConfig = [
    'csrfToken' => $csrfToken,
    'canMutate' => $canMutate,
    'apiUrl' => '../api/admin/course_sections.php',
    'coursesById' => $courseById,
];

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0 animate-entrance">
    <!-- Header Command Deck -->
    <header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-medium text-primary dark:text-blue-400 mb-1">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">menu_book</span>
                <span>Quản trị học vụ · Danh mục đồ án tín chỉ</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Danh mục học phần đồ án</h1>
            <p class="text-slate-500 dark:text-slate-400 mt-1 font-normal text-xs sm:text-sm max-w-2xl mb-0">
                Thiết lập chuỗi học phần đồ án theo tín chỉ, điều kiện tiên quyết, chế độ chấm điểm và sĩ số nhóm mặc định.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="course_sections.php"
               class="px-4 py-2 min-h-[2.5rem] bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 font-medium text-xs rounded-lg shadow-sm hover:border-primary hover:text-primary transition-colors flex items-center gap-2 no-underline">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">layers</span>
                <span>Quản lý lớp học phần</span>
            </a>
            <?php if ($canMutate): ?>
                <button type="button" id="btnOpenCreateCourse"
                        class="min-h-[2.5rem] px-4 py-2 bg-primary text-white font-medium text-xs rounded-lg shadow-sm hover:bg-blue-700 transition-colors flex items-center gap-2 border-none cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>
                    <span>Tạo học phần mới</span>
                </button>
            <?php endif; ?>
        </div>
    </header>

    <!-- 4-Column KPI Strip -->
    <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4" data-kpi-grid aria-label="Thống kê danh mục học phần">
        <!-- North Star Focal Card -->
        <div class="st-kpi-card bg-slate-900 text-white p-5 rounded-xl border border-slate-800 shadow-sm" data-kpi-card="total_courses">
            <div class="space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-slate-400">Tổng học phần</span>
                    <span class="w-9 h-9 rounded-lg bg-white/10 text-blue-300 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">menu_book</span>
                    </span>
                </div>
                <div>
                    <div class="text-3xl font-semibold tracking-tight text-white font-headline tabular-nums"><?= (int)$totalCourses ?></div>
                    <p class="text-xs text-slate-400 font-normal mt-1 mb-0"><?= htmlE($northStarSubtitle) ?></p>
                </div>
                <?php if ($activePct !== null): ?>
                    <div class="w-full bg-slate-800 rounded-md h-1.5 overflow-hidden">
                        <div class="bg-primary h-1.5 rounded-md" style="width: <?= (int)$activePct ?>%"></div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="st-kpi-card bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between" data-kpi-card="active_courses">
            <div class="flex items-center justify-between gap-2 mb-3">
                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Đang hoạt động</span>
                <span class="w-9 h-9 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">check_circle</span>
                </span>
            </div>
            <div>
                <div class="text-3xl font-semibold text-emerald-600 font-headline tabular-nums"><?= (int)$activeCourses ?></div>
                <p class="text-xs text-slate-500 font-normal mt-1 mb-0"><?= (int)$inactiveCourses ?> học phần tạm ngừng mở</p>
            </div>
        </div>

        <div class="st-kpi-card bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between" data-kpi-card="prereq_courses">
            <div class="flex items-center justify-between gap-2 mb-3">
                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Chuỗi tiên quyết</span>
                <span class="w-9 h-9 rounded-lg bg-blue-50 text-primary flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">account_tree</span>
                </span>
            </div>
            <div>
                <div class="text-3xl font-semibold text-slate-900 dark:text-white font-headline tabular-nums"><?= (int)$prereqCourses ?></div>
                <p class="text-xs text-slate-500 font-normal mt-1 mb-0">Học phần có ràng buộc môn trước</p>
            </div>
        </div>

        <div class="st-kpi-card bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between" data-kpi-card="avg_team_cap">
            <div class="flex items-center justify-between gap-2 mb-3">
                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Trần nhóm trung bình</span>
                <span class="w-9 h-9 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">groups</span>
                </span>
            </div>
            <div>
                <div class="text-3xl font-semibold text-slate-900 dark:text-white font-headline tabular-nums"><?= htmlE($avgTeamCapText) ?></div>
                <p class="text-xs text-slate-500 font-normal mt-1 mb-0">Sĩ số tối đa mặc định mỗi nhóm</p>
            </div>
        </div>
    </section>

    <!-- Sticky Control Toolbar -->
    <div class="sticky top-4 z-30 bg-white dark:bg-slate-900 p-3 sm:p-4 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3 min-w-0">
        <!-- Zero-Reload Segmented Tabs -->
        <div class="flex items-center gap-1.5 p-1 bg-slate-100 dark:bg-slate-800/70 rounded-lg border border-slate-200/80 dark:border-slate-800 overflow-x-auto no-scrollbar max-w-full" role="tablist" aria-label="Lọc trạng thái học phần">
            <button type="button" data-tab="all" role="tab" aria-selected="true"
                    class="tab-btn border-none text-xs font-semibold text-primary dark:text-blue-400 bg-white dark:bg-slate-800 px-4 py-2 rounded-lg shadow-sm transition-colors whitespace-nowrap outline-none flex items-center gap-1.5 cursor-pointer">
                <span>Tất cả</span>
                <span class="text-[11px] opacity-75 font-mono">(<?= (int)$totalCourses ?>)</span>
            </button>
            <button type="button" data-tab="active" role="tab" aria-selected="false"
                    class="tab-btn border-none bg-transparent text-xs font-medium text-slate-500 hover:text-slate-800 dark:hover:text-slate-200 py-2 px-3.5 rounded-lg transition-colors whitespace-nowrap outline-none flex items-center gap-1.5 cursor-pointer">
                <span>Đang hoạt động</span>
                <span class="text-[11px] opacity-75 font-mono">(<?= (int)$activeCourses ?>)</span>
            </button>
            <button type="button" data-tab="inactive" role="tab" aria-selected="false"
                    class="tab-btn border-none bg-transparent text-xs font-medium text-slate-500 hover:text-slate-800 dark:hover:text-slate-200 py-2 px-3.5 rounded-lg transition-colors whitespace-nowrap outline-none flex items-center gap-1.5 cursor-pointer">
                <span>Ngừng mở</span>
                <span class="text-[11px] opacity-75 font-mono">(<?= (int)$inactiveCourses ?>)</span>
            </button>
        </div>

        <!-- Instant Search Form -->
        <form id="courseSearchForm" class="relative flex-1 w-full lg:max-w-md group flex items-center gap-2">
            <div class="relative flex-1 min-w-0">
                <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-primary transition-colors text-lg pointer-events-none" aria-hidden="true">search</span>
                <input type="search" id="courseSearchInput" aria-label="Tìm theo mã học phần, tên học phần hoặc bộ môn"
                       placeholder="Tìm mã HP, tên học phần, bộ môn…"
                       class="w-full pl-10 pr-4 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-medium text-slate-800 dark:text-slate-200 outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary transition-colors" />
            </div>
            <button type="button" id="btnClearCourseFilters" title="Xóa bộ lọc" aria-label="Xóa bộ lọc"
                    class="w-9 h-9 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-500 hover:text-rose-600 flex items-center justify-center shrink-0 transition-colors border-none cursor-pointer">
                <span class="material-symbols-outlined text-sm" aria-hidden="true">close</span>
            </button>
        </form>
    </div>

    <!-- Course Grid -->
    <?php if (empty($courses)): ?>
        <div class="bg-white dark:bg-slate-900 rounded-xl border border-dashed border-slate-200 dark:border-slate-800 p-10 text-center shadow-sm">
            <div class="w-12 h-12 rounded-lg bg-blue-50 text-primary flex items-center justify-center mx-auto mb-3">
                <span class="material-symbols-outlined text-2xl" aria-hidden="true">menu_book</span>
            </div>
            <h2 class="text-lg font-semibold text-slate-900 dark:text-white font-headline mb-1">Chưa có học phần đồ án nào</h2>
            <p class="text-xs sm:text-sm text-slate-500 max-w-md mx-auto mb-5">Khởi tạo danh mục học phần đồ án tín chỉ đầu tiên để mở lớp học phần theo từng học kỳ.</p>
            <?php if ($canMutate): ?>
                <button type="button" id="btnEmptyCreateCourse"
                        class="px-4 py-2.5 bg-primary text-white font-medium text-xs rounded-lg hover:bg-blue-700 transition-colors border-none cursor-pointer inline-flex items-center gap-2">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>
                    <span>Tạo học phần đầu tiên</span>
                </button>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div id="courseGrid" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 min-w-0">
            <?php foreach ($courses as $course):
                $cid = (int)($course['id'] ?? 0);
                $isActive = !empty($course['is_active']);
                $statusKey = $isActive ? 'active' : 'inactive';
                $prereqId = !empty($course['prerequisite_course_id']) ? (int)$course['prerequisite_course_id'] : null;
                $prereqCourse = $prereqId !== null ? ($courseById[$prereqId] ?? null) : null;
                $mode = (string)($course['default_grading_mode'] ?? 'SUPERVISOR_ONLY');
                $isDual = ($mode === 'DUAL_EXAMINER');
                $searchBlob = mb_strtolower(
                    (string)($course['course_code'] ?? '') . ' ' .
                    (string)($course['course_name'] ?? '') . ' ' .
                    (string)($course['department'] ?? '') . ' ' .
                    (string)($prereqCourse['course_code'] ?? ''),
                    'UTF-8'
                );
            ?>
            <article class="course-card st-record-card relative overflow-hidden bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-5 shadow-sm transition-colors flex flex-col justify-between gap-4 min-w-0"
                     data-record-card
                     data-status="<?= htmlE($statusKey) ?>"
                     data-search="<?= htmlE($searchBlob) ?>">
                <div class="absolute top-0 left-0 right-0 h-1 <?= htmlE($isActive ? 'bg-primary' : 'bg-slate-300') ?>" aria-hidden="true"></div>

                <div class="space-y-3 min-w-0">
                    <!-- Top Identity & Status -->
                    <div class="flex items-start justify-between gap-2 flex-wrap">
                        <div class="flex items-center gap-2 flex-wrap min-w-0">
                            <span class="px-2.5 py-1 rounded-md bg-slate-900 text-white text-xs font-medium font-mono tabular-nums">
                                #<?= (int)($course['sequence_order'] ?? 1) ?> · <?= htmlE((string)($course['course_code'] ?? '')) ?>
                            </span>
                            <span class="px-2.5 py-1 rounded-md bg-blue-50 text-primary border border-blue-200 text-xs font-medium tabular-nums">
                                <?= (int)($course['credits'] ?? 0) ?> tín chỉ
                            </span>
                        </div>
                        <span class="px-2.5 py-1 rounded-md text-xs font-medium <?= htmlE($isActive ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600 border border-slate-200') ?>">
                            <?= htmlE($isActive ? 'Đang hoạt động' : 'Ngừng mở') ?>
                        </span>
                    </div>

                    <!-- Course Name & Department -->
                    <div class="min-w-0">
                        <h3 class="text-base font-semibold text-slate-900 dark:text-white font-headline leading-snug m-0 break-words">
                            <?= htmlE((string)($course['course_name'] ?? '')) ?>
                        </h3>
                        <?php if (!empty($course['department'])): ?>
                            <p class="text-xs font-medium text-slate-500 mt-1 mb-0 flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[15px] text-slate-400" aria-hidden="true">domain</span>
                                <span><?= htmlE((string)$course['department']) ?></span>
                            </p>
                        <?php endif; ?>
                        <?php if (!empty($course['description'])): ?>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-2 mb-0 line-clamp-2 leading-relaxed">
                                <?= htmlE((string)$course['description']) ?>
                            </p>
                        <?php endif; ?>
                    </div>

                    <!-- Prerequisite Lineage Badge -->
                    <div class="p-3 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-800 flex items-center gap-2 flex-wrap">
                        <span class="material-symbols-outlined text-[16px] <?= htmlE($prereqCourse ? 'text-primary' : 'text-slate-400') ?>" aria-hidden="true">account_tree</span>
                        <?php if ($prereqCourse): ?>
                            <span class="text-xs font-medium text-slate-600 dark:text-slate-300">Tiên quyết:</span>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-blue-50 text-primary border border-blue-200 text-xs font-medium font-mono">
                                <?= htmlE((string)($prereqCourse['course_code'] ?? '')) ?>
                                <span class="material-symbols-outlined text-[13px]" aria-hidden="true">arrow_forward</span>
                                <?= htmlE((string)($course['course_code'] ?? '')) ?>
                            </span>
                        <?php else: ?>
                            <span class="text-xs font-normal text-slate-500">Học phần khởi đầu (không yêu cầu tiên quyết)</span>
                        <?php endif; ?>
                    </div>

                    <!-- Default Configuration Metrics -->
                    <div class="grid grid-cols-2 gap-2.5 text-xs">
                        <div class="p-3 rounded-lg bg-slate-50 dark:bg-slate-800/40 border border-slate-200/70 dark:border-slate-800">
                            <span class="block text-xs font-normal text-slate-500 mb-0.5">Chế độ chấm</span>
                            <span class="font-medium <?= htmlE($isDual ? 'text-amber-700' : 'text-emerald-700') ?>">
                                <?= htmlE($isDual ? '2 GV (HD + Vấn đáp)' : '1 GVHD (100%)') ?>
                            </span>
                        </div>
                        <div class="p-3 rounded-lg bg-slate-50 dark:bg-slate-800/40 border border-slate-200/70 dark:border-slate-800">
                            <span class="block text-xs font-normal text-slate-500 mb-0.5">Nhóm mặc định</span>
                            <span class="font-medium text-slate-800 dark:text-slate-200 tabular-nums">
                                <?= (int)($course['default_min_team_size'] ?? 1) ?>–<?= (int)($course['default_max_team_size'] ?? 4) ?> SV / nhóm
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Footer Action Bar -->
                <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2 flex-wrap">
                    <a href="course_sections.php?course_id=<?= (int)$cid ?>"
                       class="px-3 py-2 rounded-lg bg-slate-50 hover:bg-blue-50 text-slate-700 hover:text-primary text-xs font-medium border border-slate-200 transition-colors inline-flex items-center gap-1.5 no-underline">
                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">layers</span>
                        <span>Xem lớp HP</span>
                    </a>
                    <?php if ($canMutate): ?>
                        <button type="button"
                                class="btn-edit-course min-h-[2.5rem] lg:min-h-0 px-3.5 py-2 rounded-lg bg-slate-900 hover:bg-primary text-white text-xs font-medium transition-colors inline-flex items-center gap-1.5 border-none cursor-pointer"
                                data-course-id="<?= (int)$cid ?>"
                                aria-label="Chỉnh sửa học phần <?= htmlE((string)($course['course_code'] ?? '')) ?>">
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">edit</span>
                            <span>Chỉnh sửa</span>
                        </button>
                    <?php endif; ?>
                </div>
            </article>
            <?php endforeach; ?>
        </div>

        <div id="noResultsContainer" class="hidden bg-white dark:bg-slate-900 rounded-xl border border-dashed border-slate-200 dark:border-slate-800 p-8 text-center">
            <span class="material-symbols-outlined text-4xl text-slate-300 mb-2" aria-hidden="true">search_off</span>
            <h3 class="text-base font-semibold text-slate-800 dark:text-white font-headline mb-1">Không tìm thấy học phần phù hợp</h3>
            <p class="text-xs text-slate-500 mb-0">Thử thay đổi từ khóa tìm kiếm hoặc chọn lại tab trạng thái.</p>
        </div>
    <?php endif; ?>
</div>

<?php if ($canMutate): ?>
<!-- Create / Edit Course Modal -->
<div id="courseModal" role="dialog" aria-modal="true" aria-labelledby="courseModalTitle"
     class="hidden fixed inset-0 z-[120] bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-3 sm:p-6">
    <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-lg w-full max-w-2xl max-h-[90vh] overflow-hidden flex flex-col border border-slate-200 dark:border-slate-800">
        <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-9 h-9 rounded-lg bg-slate-100 dark:bg-slate-800 text-primary flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">menu_book</span>
                </div>
                <div class="min-w-0">
                    <span class="block text-xs font-medium text-primary">Danh mục học phần</span>
                    <h2 id="courseModalTitle" class="text-base font-semibold text-slate-900 dark:text-white font-headline m-0">Tạo học phần đồ án</h2>
                </div>
            </div>
            <button type="button" id="btnCloseCourseModal" aria-label="Đóng hộp thoại"
                    class="w-9 h-9 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-500 hover:text-slate-900 flex items-center justify-center shrink-0 cursor-pointer">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
            </button>
        </div>

        <form id="courseForm" class="p-6 overflow-y-auto flex-1 space-y-4">
            <input type="hidden" id="courseFieldId" value="">
            <div id="courseModalError" class="hidden p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium"></div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="courseFieldCode" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">Mã học phần *</label>
                    <input type="text" id="courseFieldCode" required maxlength="32" placeholder="VD: KTPM3101"
                           class="w-full px-3.5 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-mono font-medium uppercase outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary">
                </div>
                <div>
                    <label for="courseFieldDepartment" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">Khoa / Bộ môn</label>
                    <input type="text" id="courseFieldDepartment" maxlength="120" placeholder="VD: Kỹ thuật Phần mềm"
                           class="w-full px-3.5 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-medium outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary">
                </div>
            </div>

            <div>
                <label for="courseFieldName" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">Tên học phần *</label>
                <input type="text" id="courseFieldName" required maxlength="255" placeholder="VD: Đồ án chuyên ngành 1"
                       class="w-full px-3.5 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-medium outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="courseFieldCredits" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">Số tín chỉ *</label>
                    <input type="number" id="courseFieldCredits" min="1" max="15" value="3" required
                           class="w-full px-3.5 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-medium tabular-nums outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary">
                </div>
                <div>
                    <label for="courseFieldSequence" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">Thứ tự chuỗi *</label>
                    <input type="number" id="courseFieldSequence" min="1" max="20" value="1" required
                           class="w-full px-3.5 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-medium tabular-nums outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary">
                </div>
                <div>
                    <label for="courseFieldPrereq" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">Môn tiên quyết</label>
                    <select id="courseFieldPrereq"
                            class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-medium outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary">
                        <option value="">-- Không có --</option>
                        <?php foreach ($courses as $optC): ?>
                            <option value="<?= (int)($optC['id'] ?? 0) ?>">
                                <?= htmlE((string)($optC['course_code'] ?? '') . ' · ' . (string)($optC['course_name'] ?? '')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="courseFieldGradingMode" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">Chế độ chấm mặc định</label>
                    <select id="courseFieldGradingMode"
                            class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-medium outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary">
                        <option value="SUPERVISOR_ONLY">1 GVHD chấm (100%)</option>
                        <option value="DUAL_EXAMINER">2 GV (HD + Vấn đáp)</option>
                    </select>
                </div>
                <div>
                    <label for="courseFieldMinTeam" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">Nhóm tối thiểu (SV)</label>
                    <input type="number" id="courseFieldMinTeam" min="1" max="4" value="1" required
                           class="w-full px-3.5 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-medium tabular-nums outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary">
                </div>
                <div>
                    <label for="courseFieldMaxTeam" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">Nhóm tối đa (SV)</label>
                    <input type="number" id="courseFieldMaxTeam" min="1" max="4" value="4" required
                           class="w-full px-3.5 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-medium tabular-nums outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary">
                </div>
            </div>

            <div>
                <label for="courseFieldDescription" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">Mô tả học phần</label>
                <textarea id="courseFieldDescription" rows="3" placeholder="Mục tiêu học phần, chuẩn đầu ra hoặc quy định triển khai…"
                          class="w-full px-3.5 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-normal outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary"></textarea>
            </div>

            <label class="flex items-center gap-2.5 p-3 rounded-lg bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 cursor-pointer">
                <input type="checkbox" id="courseFieldActive" checked class="w-4 h-4 rounded text-primary">
                <span class="text-xs font-medium text-slate-700 dark:text-slate-200">Kích hoạt học phần để mở lớp trong các học kỳ</span>
            </label>

            <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center justify-end gap-2.5">
                <button type="button" id="btnCancelCourseModal"
                        class="px-4 py-2 rounded-lg bg-slate-100 text-slate-700 text-xs font-medium border-none cursor-pointer hover:bg-slate-200 transition-colors">
                    Hủy
                </button>
                <button type="submit" id="btnSubmitCourse"
                        class="px-5 py-2 rounded-lg bg-primary hover:bg-blue-700 text-white text-xs font-medium border-none cursor-pointer transition-colors shadow-sm">
                    Lưu học phần
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
(() => {
    const cfg = <?= json_encode($jsConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    // 1. Zero-reload Tab & Search Controller
    let currentTab = 'all';
    const tabBtns = document.querySelectorAll('.tab-btn');
    const searchInput = document.getElementById('courseSearchInput');
    const searchForm = document.getElementById('courseSearchForm');
    const clearBtn = document.getElementById('btnClearCourseFilters');
    const noResults = document.getElementById('noResultsContainer');

    const ACTIVE_TAB_CLS = 'tab-btn border-none text-xs font-semibold text-primary dark:text-blue-400 bg-white dark:bg-slate-800 px-4 py-2 rounded-lg shadow-sm transition-colors whitespace-nowrap outline-none flex items-center gap-1.5 cursor-pointer';
    const INACTIVE_TAB_CLS = 'tab-btn border-none bg-transparent text-xs font-medium text-slate-500 hover:text-slate-800 dark:hover:text-slate-200 py-2 px-3.5 rounded-lg transition-colors whitespace-nowrap outline-none flex items-center gap-1.5 cursor-pointer';

    function applyCourseFilters() {
        const q = (searchInput ? searchInput.value : '').toLowerCase().trim();
        const cards = document.querySelectorAll('.course-card');
        let visible = 0;

        cards.forEach((card) => {
            const st = card.dataset.status || '';
            const hay = (card.dataset.search || '').toLowerCase();
            const matchTab = currentTab === 'all' || st === currentTab;
            const matchQuery = !q || hay.includes(q);
            const show = matchTab && matchQuery;

            card.classList.toggle('hidden', !show);
            if (show) {
                visible++;
            }
        });

        if (noResults) {
            noResults.classList.toggle('hidden', visible > 0);
        }
    }

    function selectCourseTab(tab, pushHistory = true) {
        currentTab = tab;
        tabBtns.forEach((btn) => {
            const isTarget = btn.dataset.tab === tab;
            btn.className = isTarget ? ACTIVE_TAB_CLS : INACTIVE_TAB_CLS;
            btn.setAttribute('aria-selected', isTarget ? 'true' : 'false');
        });

        applyCourseFilters();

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
            selectCourseTab(btn.dataset.tab || 'all', true);
        });
    });

    if (searchForm) {
        searchForm.addEventListener('submit', (e) => {
            e.preventDefault();
            applyCourseFilters();
        });
    }
    if (searchInput) {
        searchInput.addEventListener('input', applyCourseFilters);
    }
    if (clearBtn) {
        clearBtn.addEventListener('click', () => {
            if (searchInput) {
                searchInput.value = '';
            }
            selectCourseTab('all', true);
        });
    }

    const params = new URLSearchParams(window.location.search);
    const initialTab = params.get('tab') || 'all';
    if (['all', 'active', 'inactive'].includes(initialTab) && initialTab !== 'all') {
        selectCourseTab(initialTab, false);
    }

    // 2. Create / Edit Modal Controller
    const modal = document.getElementById('courseModal');
    const form = document.getElementById('courseForm');
    const modalTitle = document.getElementById('courseModalTitle');
    const modalError = document.getElementById('courseModalError');
    const submitBtn = document.getElementById('btnSubmitCourse');

    const fieldId = document.getElementById('courseFieldId');
    const fieldCode = document.getElementById('courseFieldCode');
    const fieldName = document.getElementById('courseFieldName');
    const fieldDept = document.getElementById('courseFieldDepartment');
    const fieldCredits = document.getElementById('courseFieldCredits');
    const fieldSeq = document.getElementById('courseFieldSequence');
    const fieldPrereq = document.getElementById('courseFieldPrereq');
    const fieldMode = document.getElementById('courseFieldGradingMode');
    const fieldMinTeam = document.getElementById('courseFieldMinTeam');
    const fieldMaxTeam = document.getElementById('courseFieldMaxTeam');
    const fieldDesc = document.getElementById('courseFieldDescription');
    const fieldActive = document.getElementById('courseFieldActive');

    function setModalError(msg) {
        if (!modalError) return;
        if (!msg) {
            modalError.textContent = '';
            modalError.classList.add('hidden');
            return;
        }
        modalError.textContent = msg;
        modalError.classList.remove('hidden');
    }

    function openCourseModal(courseData) {
        if (!modal) return;
        setModalError('');
        const isEdit = Boolean(courseData && courseData.id);
        if (modalTitle) {
            modalTitle.textContent = isEdit ? 'Cập nhật Học phần: ' + (courseData.course_code || '') : 'Tạo Học phần Đồ án Mới';
        }
        if (fieldId) fieldId.value = isEdit ? String(courseData.id) : '';
        if (fieldCode) fieldCode.value = isEdit ? (courseData.course_code || '') : '';
        if (fieldName) fieldName.value = isEdit ? (courseData.course_name || '') : '';
        if (fieldDept) fieldDept.value = isEdit ? (courseData.department || '') : '';
        if (fieldCredits) fieldCredits.value = isEdit ? String(courseData.credits ?? 3) : '3';
        if (fieldSeq) fieldSeq.value = isEdit ? String(courseData.sequence_order ?? 1) : '1';
        if (fieldPrereq) {
            const prereqVal = isEdit && courseData.prerequisite_course_id ? String(courseData.prerequisite_course_id) : '';
            fieldPrereq.value = prereqVal;
            Array.from(fieldPrereq.options).forEach((opt) => {
                opt.disabled = isEdit && opt.value === String(courseData.id);
            });
        }
        if (fieldMode) fieldMode.value = isEdit ? (courseData.default_grading_mode || 'SUPERVISOR_ONLY') : 'SUPERVISOR_ONLY';
        if (fieldMinTeam) fieldMinTeam.value = isEdit ? String(courseData.default_min_team_size ?? 1) : '1';
        if (fieldMaxTeam) fieldMaxTeam.value = isEdit ? String(courseData.default_max_team_size ?? 4) : '4';
        if (fieldDesc) fieldDesc.value = isEdit ? (courseData.description || '') : '';
        if (fieldActive) fieldActive.checked = isEdit ? Boolean(courseData.is_active) : true;

        modal.classList.remove('hidden');
    }

    function closeCourseModal() {
        if (modal) {
            modal.classList.add('hidden');
        }
    }

    ['btnOpenCreateCourse', 'btnEmptyCreateCourse'].forEach((id) => {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('click', () => openCourseModal(null));
        }
    });

    ['btnCloseCourseModal', 'btnCancelCourseModal'].forEach((id) => {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('click', closeCourseModal);
        }
    });

    if (modal) {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                closeCourseModal();
            }
        });
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
            closeCourseModal();
        }
    });

    document.querySelectorAll('.btn-edit-course').forEach((btn) => {
        btn.addEventListener('click', () => {
            const cid = btn.getAttribute('data-course-id') || '';
            const courseData = (cfg.coursesById && cfg.coursesById[cid]) ? cfg.coursesById[cid] : null;
            if (courseData) {
                openCourseModal(courseData);
            }
        });
    });

    if (form) {
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            setModalError('');
            const cid = fieldId ? parseInt(fieldId.value || '0', 10) : 0;
            const isEdit = cid > 0;

            const payload = {
                action: isEdit ? 'update_course' : 'create_course',
                csrf_token: cfg.csrfToken,
                course_code: fieldCode ? fieldCode.value.trim() : '',
                course_name: fieldName ? fieldName.value.trim() : '',
                department: fieldDept ? fieldDept.value.trim() : '',
                credits: fieldCredits ? parseInt(fieldCredits.value || '3', 10) : 3,
                sequence_order: fieldSeq ? parseInt(fieldSeq.value || '1', 10) : 1,
                prerequisite_course_id: fieldPrereq && fieldPrereq.value ? parseInt(fieldPrereq.value, 10) : null,
                default_grading_mode: fieldMode ? fieldMode.value : 'SUPERVISOR_ONLY',
                default_min_team_size: fieldMinTeam ? parseInt(fieldMinTeam.value || '1', 10) : 1,
                default_max_team_size: fieldMaxTeam ? parseInt(fieldMaxTeam.value || '4', 10) : 4,
                description: fieldDesc ? fieldDesc.value.trim() : '',
                is_active: fieldActive ? fieldActive.checked : true,
            };
            if (isEdit) {
                payload.course_id = cid;
            }

            if (submitBtn) {
                submitBtn.disabled = true;
            }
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
                    setModalError(resJson.message || 'Không thể lưu thông tin học phần.');
                    return;
                }
                closeCourseModal();
                if (typeof Toast !== 'undefined') {
                    Toast.fire({ icon: 'success', title: resJson.message || 'Đã lưu học phần.' });
                }
                window.setTimeout(() => window.location.reload(), 450);
            } catch (err) {
                setModalError('Lỗi kết nối khi lưu học phần.');
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                }
            }
        });
    }
})();
</script>

<style>
.no-scrollbar::-webkit-scrollbar { display: none; }
.no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
</style>

<?php include '../includes/footer.php'; ?>
