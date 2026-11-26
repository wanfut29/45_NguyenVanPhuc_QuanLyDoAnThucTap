<?php
require_once '../includes/auth.php';
require_once '../config/db.php';

checkRoles(['secretary', 'admin', 'dean']);
$page_title = 'Trung tâm Phân tích Học thuật';

// --- DATA QUERIES ---
$rounds = fetchAll("SELECT id, semester, academic_year, status FROM registration_rounds ORDER BY id DESC");
$selected_round_id = isset($_GET['round_id']) && $_GET['round_id'] !== '' ? (int)$_GET['round_id'] : 0;
$roundCond = $selected_round_id > 0 ? " AND r.round_id = ? " : "";
$roundParam = $selected_round_id > 0 ? [$selected_round_id] : [];
$capstoneFilter = " AND t.type IN ('thesis', 'internship') AND r.section_id IS NULL ";

$type_stats = fetchAll("SELECT t.type, COUNT(*) as count FROM registrations r JOIN topics t ON r.topic_id = t.id WHERE 1=1 {$capstoneFilter} {$roundCond} GROUP BY t.type", $roundParam);

$grade_dist = fetchAll("
    SELECT 
        CASE 
            WHEN g.final_score >= 9.0 THEN 'A+'
            WHEN g.final_score >= 8.5 THEN 'A'
            WHEN g.final_score >= 8.0 THEN 'B+'
            WHEN g.final_score >= 7.0 THEN 'B'
            WHEN g.final_score >= 6.5 THEN 'C+'
            WHEN g.final_score >= 5.5 THEN 'C'
            WHEN g.final_score >= 5.0 THEN 'D+'
            WHEN g.final_score >= 4.0 THEN 'D'
            ELSE 'F'
        END as grade_label,
        COUNT(*) as count
    FROM grades g
    JOIN registrations r ON g.registration_id = r.id
    JOIN topics t ON r.topic_id = t.id
    WHERE r.grading_status = 'finalized' AND g.final_score IS NOT NULL {$capstoneFilter} {$roundCond}
    GROUP BY grade_label ORDER BY FIELD(grade_label, 'A+', 'A', 'B+', 'B', 'C+', 'C', 'D+', 'D', 'F')
", $roundParam);

$avg_grade_data = fetchOne("SELECT AVG(g.final_score) AS avg_score, COUNT(*) AS finalized_count FROM grades g JOIN registrations r ON g.registration_id = r.id JOIN topics t ON r.topic_id = t.id WHERE r.grading_status = 'finalized' AND g.final_score IS NOT NULL {$capstoneFilter} {$roundCond}", $roundParam);
$finalized_grade_count = (int)($avg_grade_data['finalized_count'] ?? 0);
$avg_final_score = ($finalized_grade_count > 0 && $avg_grade_data['avg_score'] !== null) ? (float)$avg_grade_data['avg_score'] : null;
$active_round = $selected_round_id > 0
    ? fetchOne("SELECT semester, academic_year FROM registration_rounds WHERE id = ? LIMIT 1", [$selected_round_id])
    : fetchOne("SELECT semester, academic_year FROM registration_rounds ORDER BY (status = 'open') DESC, created_at DESC LIMIT 1");
$round_badge_label = $active_round
    ? (($selected_round_id > 0 ? 'Đợt #' . $selected_round_id . ': ' : '') . 'Học kỳ ' . (string)$active_round['semester'] . ' - ' . (string)$active_round['academic_year'])
    : 'Chưa cấu hình đợt';

$enterprise_stats = fetchAll("SELECT name, trust_score FROM enterprises WHERE status = 'active' ORDER BY trust_score DESC LIMIT 5");
if ($selected_round_id > 0) {
    $sla_data = fetchOne("SELECT COUNT(*) as issued_count, AVG(TIMESTAMPDIFF(HOUR, il.created_at, il.issued_at)) as avg_hours, AVG(TIMESTAMPDIFF(SECOND, il.created_at, il.issued_at)) as avg_seconds FROM introduction_letters il JOIN registrations r ON il.registration_id = r.id JOIN topics t ON r.topic_id = t.id WHERE il.status = 'issued' AND il.issued_at IS NOT NULL {$capstoneFilter} AND r.round_id = ?", [$selected_round_id]);
    $topic_approval = fetchOne("SELECT COUNT(*) as total, SUM(CASE WHEN t.approval_status = 'approved' THEN 1 ELSE 0 END) as approved FROM topics t WHERE t.deleted_at IS NULL AND t.type IN ('thesis', 'internship') AND t.section_id IS NULL AND (EXISTS (SELECT 1 FROM topic_offerings toff WHERE toff.topic_id = t.id AND toff.round_id = ?) OR EXISTS (SELECT 1 FROM registrations rx WHERE rx.topic_id = t.id AND rx.round_id = ?))", [$selected_round_id, $selected_round_id]);
} else {
    $sla_data = fetchOne("SELECT COUNT(*) as issued_count, AVG(TIMESTAMPDIFF(HOUR, il.created_at, il.issued_at)) as avg_hours, AVG(TIMESTAMPDIFF(SECOND, il.created_at, il.issued_at)) as avg_seconds FROM introduction_letters il JOIN registrations r ON il.registration_id = r.id JOIN topics t ON r.topic_id = t.id WHERE il.status = 'issued' AND il.issued_at IS NOT NULL {$capstoneFilter}");
    $topic_approval = fetchOne("SELECT COUNT(*) as total, SUM(CASE WHEN approval_status = 'approved' THEN 1 ELSE 0 END) as approved FROM topics WHERE deleted_at IS NULL AND type IN ('thesis', 'internship') AND section_id IS NULL");
}
$sla_issued_count = (int)($sla_data['issued_count'] ?? 0);
$sla_hours = ($sla_issued_count > 0 && $sla_data['avg_hours'] !== null) ? (float)$sla_data['avg_hours'] : null;
$topic_total = (int)($topic_approval['total'] ?? 0);
$topic_rate = $topic_total > 0 ? (((int)$topic_approval['approved'] / $topic_total) * 100) : null;
$total_students = fetchOne("SELECT COUNT(DISTINCT r.student_id) as count FROM registrations r JOIN topics t ON r.topic_id = t.id WHERE r.status IN ('pending', 'approved', 'in_progress', 'completed') {$capstoneFilter} {$roundCond}", $roundParam);
$class_stats = fetchAll("SELECT u.class_name, COUNT(*) as count FROM registrations r JOIN users u ON r.student_id = u.id JOIN topics t ON r.topic_id = t.id WHERE r.status IN ('pending', 'approved', 'in_progress', 'completed') AND u.class_name IS NOT NULL {$capstoneFilter} {$roundCond} GROUP BY u.class_name ORDER BY count DESC LIMIT 5", $roundParam);

// --- COURSE PROJECT ANALYTICS (Separate Cohort) ---
$cpSectionCond = $selected_round_id > 0 ? " AND cs.round_id = ? " : "";
$cpSectionCountRow = fetchOne("SELECT COUNT(*) AS cnt FROM course_sections cs WHERE cs.status != 'archived' {$cpSectionCond}", $roundParam);
$cpSectionCount = (int)($cpSectionCountRow['cnt'] ?? 0);
$cpStudentAgg = fetchOne("SELECT COUNT(DISTINCT r.student_id) AS students, COUNT(DISTINCT r.group_id) AS groups_cnt, SUM(CASE WHEN r.grading_status = 'finalized' THEN 1 ELSE 0 END) AS finalized FROM registrations r JOIN topics t ON r.topic_id = t.id WHERE (t.type = 'course_project' OR r.section_id IS NOT NULL) AND r.status IN ('approved', 'in_progress', 'completed') {$roundCond}", $roundParam);
$cpAvgRow = fetchOne("SELECT AVG(g.final_score) AS avg_score FROM grades g JOIN registrations r ON g.registration_id = r.id JOIN topics t ON r.topic_id = t.id WHERE r.grading_status = 'finalized' AND g.final_score IS NOT NULL AND (t.type = 'course_project' OR r.section_id IS NOT NULL) {$roundCond}", $roundParam);
$cpCourseBreakdown = fetchAll("
    SELECT c.course_code, c.course_name, cs.section_code, cs.grading_mode,
           COUNT(DISTINCT r.student_id) AS student_count,
           SUM(CASE WHEN r.grading_status = 'finalized' THEN 1 ELSE 0 END) AS finalized_count
    FROM course_sections cs
    JOIN courses c ON cs.course_id = c.id
    LEFT JOIN registrations r ON r.section_id = cs.id AND r.status IN ('approved', 'in_progress', 'completed')
    WHERE cs.status != 'archived' {$cpSectionCond}
    GROUP BY cs.id, c.course_code, c.course_name, cs.section_code, cs.grading_mode
    ORDER BY cs.id DESC
    LIMIT 8
", $roundParam);

?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<script src="<?= BASE_URL ?>/assets/vendor/chartjs/chart.umd.min.js"></script>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0 animate-entrance">
    <!-- Header -->
    <header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-medium text-primary dark:text-blue-400 mb-1.5">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">analytics</span>
                <span>Phân tích &amp; Thống kê Học thuật</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline leading-tight m-0">Phân tích Học thuật</h1>
            <p class="text-slate-500 dark:text-slate-400 mt-1 font-normal text-xs sm:text-sm leading-relaxed max-w-2xl mb-0">Báo cáo trực quan về hiệu quả đào tạo, kết quả học tập và mạng lưới đối tác.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <form method="GET" class="flex items-center">
                <select name="round_id" onchange="this.form.submit()" aria-label="Lọc thống kê theo đợt học vụ" class="px-3.5 py-2 min-h-[2.5rem] bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 font-medium rounded-lg border border-slate-200 dark:border-slate-700 shadow-sm text-xs outline-none cursor-pointer">
                    <option value="">Tất cả các đợt</option>
                    <?php foreach ($rounds as $rnd): ?>
                        <option value="<?= (int)$rnd['id'] ?>" <?= $selected_round_id === (int)$rnd['id'] ? 'selected' : '' ?>>
                            Đợt #<?= (int)$rnd['id'] ?> · HK<?= htmlE($rnd['semester']) ?> (<?= htmlE($rnd['academic_year']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
            <button type="button" onclick="window.print()" class="px-4 py-2 min-h-[2.5rem] bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 font-medium rounded-lg border border-slate-200 dark:border-slate-700 shadow-sm hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors flex items-center gap-2 text-xs cursor-pointer">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">print</span>
                In báo cáo
            </button>
            <a href="export_center.php" class="px-4 py-2 min-h-[2.5rem] bg-slate-900 hover:bg-primary text-white font-medium rounded-lg shadow-sm transition-colors flex items-center gap-2 text-xs">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">package_2</span>
                Trung tâm Xuất dữ liệu
            </a>
        </div>
    </header>

    <!-- Top KPIs -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 border-l-4 border-l-primary shadow-sm">
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-2">Thời gian SLA trung bình</p>
            <div class="flex items-baseline gap-1.5">
                <?php if ($sla_hours !== null): ?>
                    <h2 class="text-3xl font-semibold font-sans text-slate-900 dark:text-white tracking-tight tabular-nums m-0"><?= number_format($sla_hours, 1) ?></h2>
                    <span class="text-xs font-medium text-slate-500">giờ</span>
                <?php else: ?>
                    <h2 class="text-lg font-semibold font-sans text-slate-500 m-0">Chưa có dữ liệu</h2>
                <?php endif; ?>
            </div>
            <div class="mt-3 inline-flex items-center gap-1.5 text-xs font-medium text-primary dark:text-blue-300 bg-primary/5 px-2.5 py-1 rounded-md border border-primary/20">
                <span class="material-symbols-outlined text-[14px]" aria-hidden="true">fact_check</span>
                <?= $sla_issued_count > 0 ? ('Dựa trên ' . $sla_issued_count . ' giấy đã cấp') : 'Chưa phát sinh giấy đã cấp' ?>
            </div>
        </div>
        <div class="bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm">
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-2">Tỷ lệ phê duyệt đề tài</p>
            <div class="flex items-baseline gap-1.5">
                <?php if ($topic_rate !== null): ?>
                    <h2 class="text-3xl font-semibold font-sans text-emerald-600 dark:text-emerald-400 tracking-tight tabular-nums m-0"><?= number_format($topic_rate, 1) ?></h2>
                    <span class="text-xs font-medium text-slate-500">%</span>
                <?php else: ?>
                    <h2 class="text-lg font-semibold font-sans text-slate-500 m-0">Chưa có dữ liệu</h2>
                <?php endif; ?>
            </div>
            <div class="mt-3 w-full bg-slate-100 dark:bg-slate-800 h-1.5 rounded-md overflow-hidden">
                <div class="bg-emerald-500 h-full transition-all" style="width: <?= $topic_rate !== null ? number_format($topic_rate, 1, '.', '') : '0' ?>%"></div>
            </div>
        </div>
        <div class="bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm">
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-2">Điểm TB đã chốt</p>
            <?php if ($avg_final_score !== null): ?>
                <div class="flex items-baseline gap-1.5">
                    <h2 class="text-3xl font-semibold font-sans text-amber-600 dark:text-amber-400 tracking-tight tabular-nums m-0"><?= number_format($avg_final_score, 2) ?></h2>
                    <span class="text-xs font-medium text-slate-500">/10</span>
                </div>
                <?php $filled_stars = max(0, min(5, (int)round($avg_final_score / 2))); ?>
                <div class="mt-3 flex items-center gap-1">
                    <?php for($i=0;$i<5;$i++): ?><span class="material-symbols-outlined <?= $i < $filled_stars ? 'text-amber-500' : 'text-slate-200 dark:text-slate-700' ?> text-[16px]" aria-hidden="true">star</span><?php endfor; ?>
                    <span class="ml-1.5 text-xs font-medium text-slate-500 tabular-nums"><?= (int)$finalized_grade_count ?> SV</span>
                </div>
            <?php else: ?>
                <div class="flex items-baseline gap-2">
                    <h2 class="text-3xl font-semibold font-sans text-slate-400 tracking-tight tabular-nums m-0">&mdash;</h2>
                </div>
                <p class="mt-3 text-xs font-medium text-amber-700 dark:text-amber-400 mb-0">Chưa có điểm chốt</p>
            <?php endif; ?>
        </div>
        <div class="bg-slate-900 p-5 rounded-xl border border-slate-800 shadow-sm text-white flex flex-col justify-between">
            <p class="text-xs font-medium text-slate-400 mb-2">Quy mô học viên</p>
            <div class="flex items-baseline gap-2">
                <h2 class="text-3xl font-semibold font-sans text-white tracking-tight tabular-nums m-0"><?= $total_students['count'] ?></h2>
                <span class="text-xs font-medium text-slate-400">sinh viên</span>
            </div>
            <div class="mt-3 flex items-center gap-2 text-xs font-medium text-blue-300">
                <span class="w-2 h-2 rounded-full bg-blue-400"></span> Đang tham gia đợt
            </div>
        </div>
    </div>

    <!-- Charts Hub -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <!-- Grade Dist -->
        <div class="lg:col-span-8 bg-white dark:bg-slate-900 p-5 sm:p-6 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
                <h2 class="text-lg font-semibold text-slate-900 dark:text-white font-headline m-0">Phân phối kết quả học tập</h2>
                <div class="px-2.5 py-1 bg-slate-50 dark:bg-slate-800 rounded-md text-xs font-medium text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700"><?= htmlE($round_badge_label) ?></div>
            </div>
            <div class="h-[400px]">
                <canvas id="gradeDistChart"></canvas>
            </div>
        </div>
        <!-- Type Pie -->
        <div class="lg:col-span-4 bg-white dark:bg-slate-900 p-5 sm:p-6 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col">
            <h2 class="text-lg font-semibold text-slate-900 dark:text-white font-headline mb-6 m-0">Loại hình đào tạo</h2>
            <div class="flex-1 flex flex-col justify-center items-center gap-6">
                <div class="w-full h-60">
                    <canvas id="typeChart"></canvas>
                </div>
                <div class="w-full space-y-2.5">
                    <?php foreach($type_stats as $ts): ?>
                        <div class="flex justify-between items-center p-3.5 bg-slate-50 dark:bg-slate-800/60 rounded-lg border border-slate-200/80 dark:border-slate-700">
                            <span class="text-xs font-medium text-slate-600 dark:text-slate-300"><?= $ts['type'] === 'thesis' ? 'Đồ án Tốt nghiệp' : 'Thực tập Tốt nghiệp' ?></span>
                            <span class="text-sm font-semibold text-slate-900 dark:text-white tabular-nums"><?= $ts['count'] ?> SV</span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Secondary Insights -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <!-- Enterprise Ranking -->
        <div class="bg-slate-900 p-5 sm:p-6 rounded-xl border border-slate-800 text-white shadow-sm">
            <h2 class="text-lg font-semibold font-headline mb-5 flex items-center gap-3 m-0">
                <span class="w-10 h-10 rounded-lg bg-white/10 text-white flex items-center justify-center border border-white/10 shrink-0">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">workspace_premium</span>
                </span>
                Đối tác chiến lược
            </h2>
            <div class="space-y-3">
                <?php foreach($enterprise_stats as $idx => $es): ?>
                    <?php $tsVal = $es['trust_score'] !== null ? (float)$es['trust_score'] : null; ?>
                    <div class="flex items-center justify-between gap-4 <?= $idx > 0 ? 'pt-3 border-t border-slate-800' : 'py-1' ?>">
                        <div class="flex items-center gap-3.5 min-w-0">
                            <div class="text-base font-mono font-semibold text-slate-500 shrink-0">0<?= $idx+1 ?></div>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-white truncate mb-0.5"><?= htmlE($es['name']) ?></p>
                                <p class="text-xs font-normal text-slate-400 mb-0">
                                    Trust Score: <?= $tsVal !== null ? (number_format($tsVal, 1) . '/5.0') : 'Chưa đánh giá' ?>
                                </p>
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            <p class="text-base font-semibold text-blue-400 tracking-tight tabular-nums mb-0"><?= $tsVal !== null ? (number_format($tsVal * 20, 0) . '%') : 'Chưa có' ?></p>
                            <p class="text-xs font-normal text-slate-400 mb-0">Mức độ tín nhiệm</p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <!-- Class Density -->
        <div class="bg-white dark:bg-slate-900 p-5 sm:p-6 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between">
            <div>
                <h2 class="text-lg font-semibold text-slate-900 dark:text-white font-headline mb-5 flex items-center gap-3 m-0">
                    <span class="w-10 h-10 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center border border-emerald-200 shrink-0">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">groups</span>
                    </span>
                    Mật độ sinh viên theo lớp
                </h2>
                <div class="space-y-4">
                    <?php foreach($class_stats as $cs): ?>
                        <div class="space-y-1.5">
                            <div class="flex justify-between items-center text-xs">
                                <span class="font-medium text-slate-600 dark:text-slate-300"><?= htmlE($cs['class_name']) ?></span>
                                <span class="font-semibold text-slate-900 dark:text-white tabular-nums"><?= $cs['count'] ?> sinh viên</span>
                            </div>
                            <div class="w-full h-2.5 bg-slate-100 dark:bg-slate-800 rounded-md overflow-hidden">
                                <?php $classPct = ((int)($total_students['count'] ?? 0) > 0) ? min(100, round(((int)$cs['count'] / (int)$total_students['count']) * 100, 1)) : 0; ?>
                                <div class="h-full bg-emerald-500 rounded-md transition-all" style="width: <?= $classPct ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="mt-6 p-4 bg-slate-50 dark:bg-slate-800/60 rounded-lg border border-slate-200 dark:border-slate-700">
                <p class="text-xs font-normal text-slate-600 dark:text-slate-400 leading-relaxed mb-0">Dữ liệu trên thuộc luồng Khóa luận &amp; Thực tập tốt nghiệp; Đồ án Học phần tín chỉ được tách riêng bên dưới.</p>
            </div>
        </div>
    </div>

    <!-- Course Project Analytics Section (Separated Cohort) -->
    <div class="bg-white dark:bg-slate-900 p-5 sm:p-6 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm space-y-5">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div>
                <p class="text-xs font-medium text-primary dark:text-blue-400 mb-1">Phân hệ Đồ án Học phần Tín chỉ</p>
                <h2 class="text-lg font-semibold text-slate-900 dark:text-white font-headline m-0">Thống kê lớp Đồ án Học phần</h2>
            </div>
            <a href="export_results.php?track=course_project" class="px-4 py-2 min-h-[2.5rem] inline-flex items-center rounded-lg bg-slate-900 text-white text-xs font-medium hover:bg-primary transition-colors">
                Xuất Excel Đồ án Học phần
            </a>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 p-4">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Lớp HP hoạt động</p>
                <p class="text-2xl font-semibold text-slate-900 dark:text-white tabular-nums mb-0"><?= (int)$cpSectionCount ?></p>
            </div>
            <div class="rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 p-4">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Sinh viên ĐAHP</p>
                <p class="text-2xl font-semibold text-primary dark:text-blue-400 tabular-nums mb-0"><?= (int)($cpStudentAgg['students'] ?? 0) ?></p>
            </div>
            <div class="rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 p-4">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Đã chốt điểm</p>
                <p class="text-2xl font-semibold text-emerald-600 dark:text-emerald-400 tabular-nums mb-0"><?= (int)($cpStudentAgg['finalized'] ?? 0) ?></p>
            </div>
            <div class="rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 p-4">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Điểm TB ĐAHP</p>
                <p class="text-2xl font-semibold text-slate-900 dark:text-white tabular-nums mb-0"><?= ($cpAvgRow && $cpAvgRow['avg_score'] !== null) ? number_format((float)$cpAvgRow['avg_score'], 2) : '—' ?></p>
            </div>
        </div>

        <?php if (!empty($cpCourseBreakdown)): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <?php foreach ($cpCourseBreakdown as $cpItem): ?>
                    <div class="rounded-lg border border-slate-200 dark:border-slate-700 p-3.5 bg-slate-50 dark:bg-slate-800/50 space-y-1">
                        <div class="flex items-center justify-between text-xs font-medium">
                            <span class="font-mono text-primary dark:text-blue-400"><?= htmlE((string)$cpItem['course_code']) ?> &middot; <?= htmlE((string)$cpItem['section_code']) ?></span>
                            <span class="text-slate-500"><?= ($cpItem['grading_mode'] ?? '') === 'DUAL_EXAMINER' ? '2 GV' : '1 GV' ?></span>
                        </div>
                        <p class="text-xs font-semibold text-slate-900 dark:text-white line-clamp-1 mb-0"><?= htmlE((string)$cpItem['course_name']) ?></p>
                        <p class="text-xs font-normal text-slate-500 tabular-nums mb-0">
                            <?= (int)$cpItem['student_count'] ?> SV &middot; <?= (int)$cpItem['finalized_count'] ?> chốt điểm
                        </p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
(() => {
    const gradeLabels = <?= json_encode(array_values(array_column($grade_dist, 'grade_label')), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const gradeCounts = <?= json_encode(array_values(array_map('intval', array_column($grade_dist, 'count'))), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const typeLabels = <?= json_encode(array_values(array_map(fn($t) => ($t['type'] ?? '') === 'thesis' ? 'Đồ án' : 'Thực tập', $type_stats)), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const typeCounts = <?= json_encode(array_values(array_map('intval', array_column($type_stats, 'count'))), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

    const initAnalyticsCharts = () => {
        if (typeof window.Chart === 'undefined') return;

        const gradeCanvas = document.getElementById('gradeDistChart');
        if (gradeCanvas) {
            window.Chart.getChart(gradeCanvas)?.destroy();
            const gradeCtx = gradeCanvas.getContext('2d');
            if (gradeCtx) {
                new window.Chart(gradeCtx, {
                    type: 'bar',
                    data: {
                        labels: gradeLabels,
                        datasets: [{
                            label: 'Sinh viên',
                            data: gradeCounts,
                            backgroundColor: '#1d4ed8',
                            borderRadius: 8,
                            barThickness: 32
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            y: { grid: { borderDash: [5, 5], color: '#f1f5f9' }, ticks: { font: { weight: '600' } } },
                            x: { grid: { display: false }, ticks: { font: { weight: '600' } } }
                        }
                    }
                });
            }
        }

        const typeCanvas = document.getElementById('typeChart');
        if (typeCanvas) {
            window.Chart.getChart(typeCanvas)?.destroy();
            const typeCtx = typeCanvas.getContext('2d');
            if (typeCtx) {
                new window.Chart(typeCtx, {
                    type: 'doughnut',
                    data: {
                        labels: typeLabels,
                        datasets: [{
                            data: typeCounts,
                            backgroundColor: ['#1d4ed8', '#10b981'],
                            borderWidth: 0,
                            cutout: '76%'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom', labels: { usePointStyle: true, font: { weight: '600', size: 11 } } }
                        }
                    }
                });
            }
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAnalyticsCharts, { once: true });
    } else {
        initAnalyticsCharts();
    }
})();
</script>

<style>
    .animate-entrance { animation: entrance 0.18s cubic-bezier(0.22, 1, 0.36, 1) forwards; }
    @keyframes entrance { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
    @media print {
        #mainSidebar, header, .no-print, button, a { display: none !important; }
        main { margin: 0 !important; padding: 0 !important; width: 100% !important; left: 0 !important; }
        .bg-white { border: 1px solid #eee !important; page-break-inside: avoid; margin-bottom: 20px; }
        canvas { max-width: 100% !important; height: auto !important; }
    }
</style>

<?php include '../includes/footer.php'; ?>
