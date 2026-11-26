<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
checkRoles(['dean', 'secretary', 'admin']);
$freshRole=(new \SmartThesis\Modules\Evaluation\Infrastructure\SqlGradeActorGateway(\SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance()))->getActiveRole((int)currentUser());
if (!in_array($freshRole,['dean','secretary','admin'],true) || $freshRole!==currentRole()) { http_response_code(403); exit('Không có quyền học vụ.'); }

$page_title = 'Quản lý Biên bản & Điểm số';

$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

// Tìm kiếm & lọc theo Hội đồng
$search = trim((string)($_GET['search'] ?? ''));
$council_id = max(0, (int)($_GET['council_id'] ?? 0));
$councils = fetchAll("
    SELECT dc.id, dc.council_name, COUNT(d.id) AS member_count
    FROM defense_councils dc
    LEFT JOIN defenses d ON d.council_id = dc.id AND d.deleted_at IS NULL
    GROUP BY dc.id, dc.council_name
    HAVING COUNT(d.id) > 0
    ORDER BY dc.id ASC
");
$where_clause = "r.status IN ('approved','completed') AND t.type IN ('thesis', 'internship') AND r.section_id IS NULL";
$params = [];

if ($council_id > 0) {
    $where_clause .= " AND d.council_id = ?";
    $params[] = $council_id;
}

if ($search !== '') {
    $where_clause .= " AND (s.username LIKE ? OR s.full_name LIKE ? OR t.title LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Tổng số record
$total_records = fetchOne("
    SELECT COUNT(*) as total 
    FROM registrations r
    JOIN users s ON r.student_id = s.id
    JOIN topics t ON r.topic_id = t.id
    LEFT JOIN defenses d ON r.id = d.registration_id AND d.deleted_at IS NULL
    WHERE $where_clause
", $params)['total'];
$total_pages = ceil($total_records / $limit);

// Lấy dữ liệu điểm
$academicRecords = \SmartThesis\Modules\Evaluation\Domain\AssessmentRecordClassification::academicPredicate();
$neutralRecords = \SmartThesis\Modules\Evaluation\Domain\AssessmentRecordClassification::neutralPredicate();
$query = "
    SELECT r.id as reg_id, s.username as student_code, s.full_name as student_name,
           t.title as topic_title, t.type as topic_type,
           g.tp1_score, g.tp2_score, g.tp3_score, g.tp4_score, g.final_score,
           r.grading_status, d.dean_approval_status, d.defense_date, d.council_id, dc.council_name as council_name,
           (SELECT COUNT(*) FROM academic_assessment_records a WHERE a.registration_id=r.id AND {$academicRecords['sql']}) AS assessment_count,
           (SELECT COUNT(*) FROM academic_assessment_records a WHERE a.registration_id=r.id AND {$neutralRecords['sql']}) AS neutral_draft_count
    FROM registrations r
    JOIN users s ON r.student_id = s.id
    JOIN topics t ON r.topic_id = t.id
    LEFT JOIN grades g ON r.id = g.registration_id
    LEFT JOIN defenses d ON r.id = d.registration_id AND d.deleted_at IS NULL
    LEFT JOIN defense_councils dc ON d.council_id = dc.id
    WHERE $where_clause
    ORDER BY (d.council_id IS NOT NULL) DESC, d.council_id ASC, r.id DESC
    LIMIT $limit OFFSET $offset
";
$students = fetchAll($query, array_merge($academicRecords['params'], $neutralRecords['params'], $params));
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">
    <header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-medium text-primary mb-1">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">folder_open</span>
                <span>Trung tâm hồ sơ học vụ · Biên bản &amp; điểm số</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Quản lý biên bản &amp; điểm</h1>
            <p class="text-slate-500 dark:text-slate-400 mt-1 font-normal text-xs sm:text-sm max-w-2xl mb-0">Theo dõi hồ sơ chấm, biên bản và điểm đã công bố; trạng thái chốt điểm không phải trạng thái duyệt lịch bảo vệ.</p>
        </div>
    </header>

    <?php
    $finalizedOnPage = count(array_filter($students, fn($row) => isset($row['final_score']) && ($row['grading_status'] ?? '') === 'finalized'));
    $inProgressOnPage = count(array_filter($students, fn($row) => isset($row['final_score']) && ($row['grading_status'] ?? '') !== 'finalized'));
    $ungradedOnPage = count($students) - $finalizedOnPage - $inProgressOnPage;
    ?>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
        <div class="st-kpi-card bg-slate-900 text-white border border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head flex items-center justify-between mb-2">
                <span class="st-kpi-label text-xs font-medium text-slate-400">Tổng hồ sơ học vụ</span>
                <span class="st-kpi-icon w-9 h-9 rounded-lg bg-white/10 text-blue-300 flex items-center justify-center"><span class="material-symbols-outlined text-[18px]">fact_check</span></span>
            </div>
            <div class="st-kpi-value text-2xl font-semibold text-white font-headline tabular-nums"><?= (int)$total_records ?></div>
            <p class="st-kpi-sub text-xs text-slate-400 mt-1 mb-0">Hồ sơ đã duyệt và hoàn thành</p>
        </div>
        <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head flex items-center justify-between mb-2">
                <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Đã chốt điểm (trang)</span>
                <span class="st-kpi-icon w-9 h-9 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center"><span class="material-symbols-outlined text-[18px]">verified</span></span>
            </div>
            <div class="st-kpi-value text-2xl font-semibold text-emerald-600 font-headline tabular-nums"><?= (int)$finalizedOnPage ?></div>
            <p class="st-kpi-sub text-xs text-slate-500 mt-1 mb-0">Biên bản đã khóa sổ điểm</p>
        </div>
        <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head flex items-center justify-between mb-2">
                <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Đang chấm (trang)</span>
                <span class="st-kpi-icon w-9 h-9 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center"><span class="material-symbols-outlined text-[18px]">pending_actions</span></span>
            </div>
            <div class="st-kpi-value text-2xl font-semibold text-amber-600 font-headline tabular-nums"><?= (int)$inProgressOnPage ?></div>
            <p class="st-kpi-sub text-xs text-slate-500 mt-1 mb-0">Đang tổng hợp điểm thành phần</p>
        </div>
        <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head flex items-center justify-between mb-2">
                <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Chưa chấm (trang)</span>
                <span class="st-kpi-icon w-9 h-9 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 flex items-center justify-center"><span class="material-symbols-outlined text-[18px]">hourglass_empty</span></span>
            </div>
            <div class="st-kpi-value text-2xl font-semibold text-slate-900 dark:text-white font-headline tabular-nums"><?= (int)$ungradedOnPage ?></div>
            <p class="st-kpi-sub text-xs text-slate-500 mt-1 mb-0">Chờ hội đồng nhập điểm</p>
        </div>
    </div>

    <!-- Bộ lọc & Tìm kiếm -->
    <div class="sticky top-[4.75rem] lg:top-[5.25rem] z-20 bg-white dark:bg-slate-900 p-3 sm:p-4 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col md:flex-row gap-3 items-stretch md:items-center justify-between min-w-0">
        <form method="GET" class="flex-1 w-full min-w-0 flex flex-col sm:flex-row gap-2.5">
            <div class="relative flex-1 min-w-0">
                <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-[18px]" aria-hidden="true">search</span>
                <label for="minutes-search-input" class="sr-only">Tìm MSSV, tên sinh viên, tên đề tài</label>
                <input id="minutes-search-input" type="text" name="search" value="<?= htmlE($search) ?>" aria-label="Tìm MSSV, tên sinh viên hoặc tên đề tài" placeholder="Tìm MSSV, tên sinh viên, tên đề tài..." class="w-full pl-10 pr-4 py-2 bg-slate-50 dark:bg-slate-800 rounded-lg text-xs font-medium border border-slate-200 dark:border-slate-700 focus:bg-white focus:border-primary outline-none transition-colors">
            </div>
            <?php if (!empty($councils)): ?>
                <div class="shrink-0">
                    <label for="minutes-council-select" class="sr-only">Lọc theo Hội đồng bảo vệ</label>
                    <select id="minutes-council-select" name="council_id" aria-label="Lọc theo Hội đồng bảo vệ" onchange="this.form.submit()" class="w-full sm:w-auto max-w-xs px-3.5 py-2 bg-slate-50 dark:bg-slate-800 rounded-lg text-xs font-medium text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 focus:bg-white focus:border-primary outline-none transition-colors cursor-pointer">
                        <option value="0">-- Tất cả hội đồng --</option>
                        <?php foreach ($councils as $cOpt): ?>
                            <option value="<?= (int)$cOpt['id'] ?>" <?= $council_id === (int)$cOpt['id'] ? 'selected' : '' ?>>
                                <?= htmlE($cOpt['council_name']) ?> (<?= (int)$cOpt['member_count'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
        </form>
        <div class="flex flex-wrap items-center gap-2 w-full md:w-auto shrink-0">
            <div class="px-3 py-1.5 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-md text-xs font-medium flex items-center gap-1.5 whitespace-nowrap">
                <span class="w-2 h-2 rounded-md bg-emerald-500"></span> Đã Chốt Điểm
            </div>
            <div class="px-3 py-1.5 bg-amber-50 text-amber-700 border border-amber-200 rounded-md text-xs font-medium flex items-center gap-1.5 whitespace-nowrap">
                <span class="w-2 h-2 rounded-md bg-amber-500"></span> Đang xử lý
            </div>
        </div>
    </div>

    <!-- Danh sách Điểm -->
    <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden min-w-0">
        <div class="table-responsive overflow-x-auto no-scrollbar">
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50 dark:bg-slate-800/60">
                    <tr class="text-xs font-medium text-slate-500 border-b border-slate-200 dark:border-slate-800">
                        <th class="py-3 pl-5 pr-4 font-medium">Sinh viên &amp; đề tài</th>
                        <th class="py-3 px-3 text-center font-medium">TP1</th>
                        <th class="py-3 px-3 text-center font-medium">TP2</th>
                        <th class="py-3 px-3 text-center font-medium">TP3</th>
                        <th class="py-3 px-3 text-center font-medium">TP4</th>
                        <th class="py-3 px-3 text-center font-medium">Tổng kết</th>
                        <th class="py-3 px-4 text-center font-medium">Trạng thái</th>
                        <th class="py-3 pr-5 pl-4 text-right font-medium">Tác vụ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    <?php if (empty($students)): ?>
                        <tr><td colspan="8" class="py-12 text-center text-slate-500 font-medium text-xs">Không tìm thấy dữ liệu</td></tr>
                    <?php else: ?>
                        <?php foreach ($students as $s): 
                            $is_intern = stripos($s['topic_type'], 'thuc_tap') !== false || stripos($s['topic_type'], 'internship') !== false;
                            $has_grade = isset($s['final_score']);
                            $is_final = $has_grade && $s['grading_status']==='finalized';
                            $recordLabel = \SmartThesis\Modules\Evaluation\Domain\AssessmentRecordClassification::label((int)$s['assessment_count'], (int)$s['neutral_draft_count']);
                        ?>
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-colors">
                            <td class="py-3.5 pl-5 pr-4">
                                <div class="max-w-md min-w-[200px]">
                                    <p class="font-semibold text-slate-900 dark:text-white flex flex-wrap items-center gap-2 text-sm mb-0">
                                        <?= htmlE($s['student_name']) ?>
                                        <span class="text-xs px-2 py-0.5 bg-slate-100 dark:bg-slate-800 rounded-md font-mono text-slate-600 dark:text-slate-300 tabular-nums"><?= htmlE($s['student_code']) ?></span>
                                        <?php if($is_intern): ?>
                                            <span class="text-xs px-2 py-0.5 bg-blue-50 text-primary border border-blue-200 rounded-md font-medium">TTTN</span>
                                        <?php endif; ?>
                                        <?php if (!empty($s['council_name'])): ?>
                                            <span class="text-xs px-2 py-0.5 bg-teal-50 text-teal-700 border border-teal-200 rounded-md font-medium"><?= htmlE($s['council_name']) ?></span>
                                        <?php endif; ?>
                                    </p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 line-clamp-1 mb-0"><?= htmlE($s['topic_title']) ?></p><p class="text-xs text-slate-500 mb-0"><?= htmlE($recordLabel) ?></p>
                                </div>
                            </td>
                            <td class="py-3.5 px-3 text-center font-semibold text-slate-700 dark:text-slate-300 tabular-nums whitespace-nowrap"><?= $s['tp1_score'] !== null ? number_format((float)$s['tp1_score'], 1) : '-' ?></td>
                            <td class="py-3.5 px-3 text-center font-semibold text-slate-700 dark:text-slate-300 tabular-nums whitespace-nowrap"><?= $s['tp2_score'] !== null ? number_format((float)$s['tp2_score'], 1) : '-' ?></td>
                            <td class="py-3.5 px-3 text-center font-semibold text-slate-700 dark:text-slate-300 tabular-nums whitespace-nowrap"><?= $s['tp3_score'] !== null ? number_format((float)$s['tp3_score'], 1) : '-' ?></td>
                            <td class="py-3.5 px-3 text-center font-semibold text-slate-700 dark:text-slate-300 tabular-nums whitespace-nowrap"><?= $s['tp4_score'] !== null ? number_format((float)$s['tp4_score'], 1) : '-' ?></td>
                            <td class="py-3.5 px-3 text-center">
                                <?php if ($has_grade): ?>
                                    <div class="inline-flex items-center justify-center w-9 h-9 rounded-lg <?= $s['final_score'] >= 5 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' ?> font-semibold text-sm tabular-nums">
                                        <?= number_format($s['final_score'], 1) ?>
                                    </div>
                                <?php else: ?>
                                    <span class="text-slate-400 font-medium">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <?php if (!$has_grade): ?>
                                    <span class="px-2.5 py-1 bg-slate-100 text-slate-600 rounded-md text-xs font-medium">Chưa chấm</span>
                                <?php elseif (!$is_final): ?>
                                    <span class="px-2.5 py-1 bg-amber-50 text-amber-700 border border-amber-200 rounded-md text-xs font-medium">Đang chấm</span>
                                <?php else: ?>
                                    <span class="px-2.5 py-1 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-md text-xs font-medium">Đã Chốt Điểm</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3.5 pr-5 pl-4 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="../lecturer/assessment_document.php?reg_id=<?= (int)$s['reg_id'] ?>&kind=MINUTES" aria-label="Xem chi tiết biên bản của <?= htmlE($s['student_name']) ?>" class="w-9 h-9 rounded-lg bg-slate-100 text-slate-600 hover:bg-slate-900 hover:text-white transition-colors flex items-center justify-center" title="Xem chi tiết biên bản (chỉ đọc)">
                                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">visibility</span>
                                    </a>
                                    <?php if ($is_final): ?>
                                        <a href="../lecturer/assessment_document.php?reg_id=<?= (int)$s['reg_id'] ?>&amp;kind=MINUTES<?= !$is_intern ? '&amp;form=BM25' : '' ?>&amp;format=pdf" target="_blank" rel="noopener" aria-label="Xuất PDF biên bản của <?= htmlE($s['student_name']) ?>" class="w-9 h-9 rounded-lg bg-blue-50 text-primary hover:bg-primary hover:text-white transition-colors flex items-center justify-center" title="Xuất PDF biên bản <?= !$is_intern ? 'BM 2.5' : 'hội đồng' ?>">
                                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">picture_as_pdf</span>
                                        </a>
                                    <?php endif; ?>
                                    <a href="../academic-documents.php?registration_id=<?= (int)$s['reg_id'] ?>" aria-label="Mở hồ sơ biểu mẫu của <?= htmlE($s['student_name']) ?>" class="w-9 h-9 rounded-lg bg-slate-100 text-slate-600 hover:bg-primary hover:text-white transition-colors flex items-center justify-center" title="Hồ sơ biểu mẫu điện tử (BM1.x–BM3.x)">
                                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">description</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <div class="px-5 py-3.5 bg-slate-50 dark:bg-slate-800/50 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between">
            <span class="text-xs font-medium text-slate-500 tabular-nums">Trang <?= $page ?> / <?= $total_pages ?></span>
            <div class="flex gap-2">
                <?php if ($page > 1): ?>
                    <a href="?page=<?= (int)($page-1) ?>&amp;council_id=<?= (int)$council_id ?>&amp;search=<?= htmlE(urlencode($search)) ?>" aria-label="Trang trước" class="w-9 h-9 rounded-lg bg-white border border-slate-200 flex items-center justify-center hover:bg-slate-50 transition-colors text-slate-600"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">chevron_left</span></a>
                <?php endif; ?>
                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?= (int)($page+1) ?>&amp;council_id=<?= (int)$council_id ?>&amp;search=<?= htmlE(urlencode($search)) ?>" aria-label="Trang sau" class="w-9 h-9 rounded-lg bg-white border border-slate-200 flex items-center justify-center hover:bg-slate-50 transition-colors text-slate-600"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">chevron_right</span></a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
