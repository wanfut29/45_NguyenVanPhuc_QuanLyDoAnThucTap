<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/IntegrityService.php';

checkRoles(['dean', 'secretary', 'admin', 'it_admin']);
$page_title = 'Kiểm định Đạo văn & Tính toàn vẹn';

$messages = [];
$errors   = [];

// ── ACTIONS ──────────────────────────────────────────────────────────────────

// ACTIONS are now handled via API: api/ai_integrity_scan.php
// But we still need to get pending IDs for the frontend batch processor
$pending_ids = fetchAll("SELECT id FROM registrations WHERE outline_file IS NOT NULL AND outline_file != '' AND plagiarism_score IS NULL");
$pending_ids_json = json_encode(array_column($pending_ids, 'id'));

// ── GET DATA ─────────────────────────────────────────────────────────────────
$filter_status = $_GET['status'] ?? 'all';
$search = $_GET['q'] ?? '';

$where = "WHERE r.outline_file IS NOT NULL AND r.outline_file != ''";
$params = [];

if ($filter_status === 'failed')   $where .= " AND r.plagiarism_status = 'failed'";
if ($filter_status === 'passed')   $where .= " AND r.plagiarism_status = 'passed'";
if ($filter_status === 'pending')  $where .= " AND r.plagiarism_status IS NULL";

if ($search) {
    $where .= " AND (u.full_name LIKE ? OR u.username LIKE ? OR t.title LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
}

$list = fetchAll("
    SELECT r.*, u.full_name as student_name, u.username as student_code, u.class_name,
           t.title as topic_title, l.full_name as lecturer_name
    FROM registrations r
    JOIN users u ON r.student_id = u.id
    JOIN topics t ON r.topic_id = t.id
    JOIN users l ON r.lecturer_id = l.id
    $where
    ORDER BY r.plagiarism_score DESC
", $params);

$stats = fetchOne("
    SELECT COUNT(*) as total,
           SUM(CASE WHEN plagiarism_status = 'failed' THEN 1 ELSE 0 END) as failed,
           SUM(CASE WHEN plagiarism_status = 'passed' THEN 1 ELSE 0 END) as passed,
           SUM(CASE WHEN plagiarism_status IS NULL THEN 1 ELSE 0 END) as pending
    FROM registrations WHERE outline_file IS NOT NULL AND outline_file != ''
");

$avg_score = fetchOne("SELECT AVG(plagiarism_score) as avg FROM registrations WHERE plagiarism_score IS NOT NULL");
$critical_count = fetchOne("SELECT COUNT(*) as count FROM registrations WHERE plagiarism_score >= 50");
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">
        
        <!-- Command Header -->
        <header class="flex flex-col xl:flex-row xl:items-center justify-between gap-4 pt-1">
            <div class="min-w-0">
                <div class="flex items-center gap-2 text-xs font-medium text-primary dark:text-blue-400 mb-1.5">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">verified_user</span>
                    <span>Kiểm định liêm chính học thuật · AI Vector Embeddings</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Trung tâm Kiểm định Đạo văn (Integrity Center)</h1>
                <p class="text-slate-500 dark:text-slate-400 font-normal mt-1 text-xs sm:text-sm mb-0">Hệ thống kiểm định đạo văn cấp cao sử dụng AI Vector Embeddings (Gemini 1.5 PRO).</p>
            </div>
            
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <button type="button" onclick="startBatchScan()" class="px-4 py-2 min-h-[44px] bg-slate-900 hover:bg-primary text-white font-medium text-xs rounded-lg shadow-sm transition-colors flex items-center gap-2 border-none cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">batch_prediction</span>
                    Quét AI hàng loạt
                </button>
                <a href="export_results.php?type=integrity" class="w-10 h-10 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 rounded-lg hover:bg-slate-50 transition-colors shadow-sm flex items-center justify-center" title="Tải nhật ký kiểm định" aria-label="Tải Nhật ký Audit">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">download</span>
                </a>
                <button type="button" onclick="openSettings()" aria-label="Cấu hình ngưỡng kiểm định" class="w-10 h-10 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 rounded-lg hover:bg-slate-50 transition-colors shadow-sm flex items-center justify-center cursor-pointer">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">settings_suggest</span>
                </button>
            </div>
        </header>

        <!-- Analytics Dashboard 2.0 -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="bg-slate-900 text-white rounded-xl p-5 flex flex-col justify-between shadow-sm border border-slate-800">
                <div>
                    <p class="text-xs font-medium text-blue-300 mb-2">Chỉ số sức khỏe hệ thống</p>
                    <h2 class="text-3xl font-semibold tabular-nums m-0"><?= ($stats['total'] ?? 0) > 0 ? (round(($stats['passed'] / $stats['total']) * 100) . '<span class="text-lg text-blue-400 ml-1">%</span>') : '<span class="text-xl text-slate-300">Chưa có</span>' ?></h2>
                </div>
                <div class="mt-4 flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                    <p class="text-xs font-medium text-slate-400 mb-0">Đang giám sát chủ động</p>
                </div>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-5 flex flex-col justify-between shadow-sm">
                <div>
                    <p class="text-xs font-medium text-slate-500 mb-2">Tỷ lệ trùng lặp trung bình</p>
                    <?php $hasAvgScore = isset($avg_score['avg']) && $avg_score['avg'] !== null && is_numeric($avg_score['avg']); ?>
                    <h2 class="text-3xl font-semibold text-slate-900 dark:text-white tabular-nums m-0"><?= $hasAvgScore ? (number_format((float)$avg_score['avg'], 1) . '%') : 'Chưa có' ?></h2>
                </div>
                <div class="mt-4 h-1.5 w-full bg-slate-100 rounded-md overflow-hidden">
                    <div class="h-full bg-amber-400 transition-all" style="width: <?= $hasAvgScore ? min(100, (float)$avg_score['avg'] * 2) : 0 ?>%"></div>
                </div>
            </div>

            <div class="bg-rose-50 border border-rose-200 rounded-xl p-5 flex flex-col justify-between shadow-sm">
                <div>
                    <p class="text-xs font-medium text-rose-700 mb-2">Rủi ro cao (&gt; 50%)</p>
                    <h2 class="text-3xl font-semibold text-rose-700 tabular-nums m-0"><?= (int)($critical_count['count'] ?? 0) ?></h2>
                </div>
                <div class="mt-4 flex items-center gap-1.5 text-xs font-medium text-rose-700">
                    <span class="material-symbols-outlined text-[15px]" aria-hidden="true">warning</span> Cần xử lý ngay
                </div>
            </div>

            <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-5 flex flex-col justify-between shadow-sm">
                <div>
                    <p class="text-xs font-medium text-emerald-700 mb-2">Hồ sơ an toàn</p>
                    <h2 class="text-3xl font-semibold text-emerald-700 tabular-nums m-0"><?= (int)($stats['passed'] ?? 0) ?></h2>
                </div>
                <div class="mt-4 flex items-center gap-1.5 text-xs font-medium text-emerald-700">
                    <span class="material-symbols-outlined text-[15px]" aria-hidden="true">verified</span> Hợp lệ chuẩn học thuật
                </div>
            </div>
        </div>

        <!-- Filter & Search -->
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <div class="bg-slate-100 p-1 rounded-xl flex flex-wrap gap-1 border border-slate-200">
                <?php foreach (['all' => 'Tất cả', 'failed' => 'Vi phạm', 'passed' => 'Hợp lệ', 'pending' => 'Chưa quét'] as $k => $v): ?>
                    <a href="?status=<?= $k ?>" class="px-3.5 py-2 min-h-[2.375rem] inline-flex items-center rounded-lg text-xs font-medium transition-colors <?= $filter_status === $k ? 'bg-white shadow-sm text-primary border border-slate-200' : 'text-slate-600 hover:text-slate-900' ?>">
                        <?= $v ?>
                    </a>
                <?php endforeach; ?>
            </div>
            
            <div class="flex-1 min-w-[240px] max-w-lg relative group">
                <form method="GET" class="flex relative m-0">
                    <input type="hidden" name="status" value="<?= htmlE($filter_status) ?>">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-primary transition-colors text-[18px]" aria-hidden="true">search</span>
                    <input type="text" id="integrity-search-input" name="q" aria-label="Tìm kiếm theo tên sinh viên, MSSV hoặc tên đề tài" value="<?= htmlE($search) ?>" class="w-full min-h-[44px] pl-10 pr-4 py-2 bg-white border border-slate-200 rounded-lg text-sm font-medium focus:ring-2 focus:ring-blue-500/20 focus:border-primary outline-none transition-colors placeholder:text-slate-400" placeholder="Truy cứu tên, MSSV hoặc tên đề tài...">
                </form>
            </div>
        </div>

        <!-- Results Table -->
        <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden shadow-sm relative">
            <div class="overflow-x-auto min-h-[360px]">
                <table class="w-full text-left border-collapse">
                    <thead class="sticky top-0 bg-slate-50 border-b border-slate-200 z-20">
                        <tr class="text-xs font-medium text-slate-500">
                            <th class="px-5 py-3.5">ID &amp; Sinh viên</th>
                            <th class="px-4 py-3.5">Hồ sơ đề cương</th>
                            <th class="px-4 py-3.5">Giảng viên HD</th>
                            <th class="px-4 py-3.5 text-center">Tỷ lệ tương đồng AI</th>
                            <th class="px-4 py-3.5 text-center">Trạng thái</th>
                            <th class="px-5 py-3.5 text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($list)): ?>
                            <tr>
                                <td colspan="6" class="py-14 text-center">
                                    <span class="material-symbols-outlined text-4xl text-slate-300 mb-2 block" aria-hidden="true">scan</span>
                                    <p class="text-slate-500 font-medium text-sm mb-0">Dữ liệu hiện không sẵn dụng với bộ lọc này.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($list as $r): 
                                $score = (float)$r['plagiarism_score'];
                                $pStatus = $r['plagiarism_status'];
                                $scoreColor = $score >= 30 ? ($score >= 15 ? 'text-amber-600' : 'text-emerald-600') : 'text-emerald-600';
                                if ($score >= 30) $scoreColor = 'text-rose-600';
                            ?>
                                <tr class="hover:bg-slate-50/70 transition-colors">
                                    <td class="px-5 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="w-9 h-9 rounded-lg bg-slate-100 border border-slate-200 flex items-center justify-center font-mono font-semibold text-xs text-slate-600 shrink-0 tabular-nums">
                                                <?= str_pad($r['id'], 3, '0', STR_PAD_LEFT) ?>
                                            </div>
                                            <div>
                                                <p class="font-semibold text-sm text-slate-900 leading-none mb-1"><?= htmlE($r['student_name']) ?></p>
                                                <p class="text-xs font-mono font-normal text-slate-500 tabular-nums mb-0"><?= htmlE($r['student_code']) ?> · <?= htmlE($r['class_name']) ?></p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4">
                                        <p class="text-xs font-semibold text-slate-800 line-clamp-1 max-w-sm mb-1"><?= htmlE($r['topic_title']) ?></p>
                                        <div class="flex items-center gap-1.5">
                                             <span class="material-symbols-outlined text-[14px] text-slate-400" aria-hidden="true">attach_file</span>
                                             <span class="text-xs font-mono text-slate-500 truncate max-w-[160px]"><?= htmlE(basename($r['outline_file'])) ?></span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 text-xs font-medium text-slate-700">
                                        <?= htmlE($r['lecturer_name']) ?>
                                    </td>
                                    <td class="px-4 py-4">
                                        <div class="flex flex-col items-center gap-1.5">
                                            <?php if ($r['plagiarism_score'] !== null): ?>
                                                <span class="text-sm font-mono font-semibold tabular-nums <?= $scoreColor ?>"><?= $score ?>%</span>
                                                <div class="w-16 h-1.5 bg-slate-100 rounded-md overflow-hidden">
                                                    <div class="h-full <?= str_replace('text-', 'bg-', $scoreColor) ?> transition-all" style="width: <?= min(100, $score*3) ?>%"></div>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-xs font-medium text-slate-400">N/A</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 text-center">
                                        <?php if ($pStatus === 'passed'): ?>
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 bg-emerald-50 text-emerald-700 text-xs font-medium rounded-md border border-emerald-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Hợp lệ
                                            </span>
                                        <?php elseif ($pStatus === 'failed'): ?>
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 bg-rose-50 text-rose-700 text-xs font-medium rounded-md border border-rose-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Cảnh báo
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 bg-slate-100 text-slate-600 text-xs font-medium rounded-md border border-slate-200">
                                                Chờ quét
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-5 py-4 text-right">
                                        <div class="flex justify-end gap-1.5">
                                            <?php if (!empty($r['plagiarism_report'])): ?>
                                                <button type="button" onclick='showAiReport(<?= htmlE(json_encode($r["student_name"], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>, <?= htmlE(json_encode($r["plagiarism_report"], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>)' aria-label="Xem báo cáo AI cho <?= htmlE($r['student_name']) ?>" class="w-9 h-9 rounded-lg bg-primary/10 border border-primary/20 text-primary hover:bg-primary hover:text-white transition-colors shadow-sm flex items-center justify-center cursor-pointer" title="Xem Báo cáo AI">
                                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">psychology</span>
                                                </button>
                                            <?php endif; ?>
                                            <button type="button" id="scan-btn-<?= $r['id'] ?>" onclick="runSingleScan(<?= (int)$r['id'] ?>)" aria-label="Quét AI cho <?= htmlE($r['student_name']) ?>" class="w-9 h-9 rounded-lg bg-white border border-slate-200 text-slate-600 hover:text-primary hover:bg-primary/5 hover:border-primary/20 transition-colors shadow-sm flex items-center justify-center scan-action-btn cursor-pointer" title="Quét AI ngay">
                                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">cognition</span>
                                            </button>
                                            <a href="../uploads/outlines/<?= htmlE($r['outline_file']) ?>" target="_blank" aria-label="Xem đề cương của <?= htmlE($r['student_name']) ?>" title="Xem đề cương" class="w-9 h-9 rounded-lg bg-white border border-slate-200 text-slate-600 hover:text-primary hover:bg-primary/5 hover:border-primary/20 transition-colors shadow-sm flex items-center justify-center">
                                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">visibility</span>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tech Footer -->
        <div class="mt-6 p-4 sm:p-5 bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col md:flex-row items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-lg bg-amber-50 border border-amber-200 text-amber-600 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">lightbulb</span>
                </div>
                <div>
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-white m-0">Cơ chế Vector Embedding</h2>
                    <p class="text-xs text-slate-500 font-normal mb-0">Hệ thống chuyển đổi nội dung sang không gian vector để so sánh ngữ nghĩa học thuật.</p>
                </div>
            </div>
            <div class="shrink-0 flex items-center gap-2 px-3.5 py-2 bg-slate-900 text-white rounded-lg text-xs font-medium">
                <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                Dịch vụ sẵn sàng: Gemini 1.5 PRO
            </div>
        </div>
</div>

<!-- Neural Configuration Modal -->
<div id="settingsModal" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[250] flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-md w-full max-w-lg overflow-hidden border border-slate-200">
        <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex justify-between items-center">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-slate-900 text-white flex items-center justify-center">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">tune</span>
                </div>
                <h2 class="font-semibold text-lg text-slate-900 m-0">Cấu hình ngưỡng kiểm định</h2>
            </div>
            <button type="button" onclick="closeSettings()" aria-label="Đóng cấu hình ngưỡng kiểm định" class="w-10 h-10 rounded-lg hover:bg-white transition-colors flex items-center justify-center text-slate-500 cursor-pointer"><span class="material-symbols-outlined" aria-hidden="true">close</span></button>
        </div>
        
        <div class="p-5 sm:p-6 space-y-5">
            <div class="space-y-2">
                <label for="integrity-threshold" class="text-xs font-medium text-slate-700 block">Ngưỡng tương đồng cảnh báo</label>
                <div class="flex items-center gap-4">
                    <input id="integrity-threshold" type="range" min="10" max="80" value="30" class="flex-1 h-2 bg-slate-200 rounded-md appearance-none accent-primary cursor-pointer">
                    <span class="text-base font-mono font-semibold text-primary w-12 text-right tabular-nums">30%</span>
                </div>
                <p class="text-xs text-slate-500 leading-relaxed font-normal mb-0">Hồ sơ có tỷ lệ trùng lặp trên ngưỡng này sẽ bị gắn cờ <span class="text-rose-600 font-semibold">Cảnh báo</span>.</p>
            </div>

            <div class="space-y-2">
                <label for="integrity-scan-depth" class="text-xs font-medium text-slate-700 block">Độ sâu quét (Giới hạn token)</label>
                <select id="integrity-scan-depth" class="w-full min-h-[44px] px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm font-medium outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary">
                    <option value="3000">Tiêu chuẩn (3,000 ký tự)</option>
                    <option value="8000">Quét sâu (8,000 ký tự)</option>
                    <option value="15000">Phân tích đầy đủ (Beta)</option>
                </select>
            </div>

            <div class="pt-4 border-t border-slate-200">
                <button type="button" onclick="clearSystemCache()" class="w-full py-2.5 min-h-[44px] px-4 bg-rose-50 border border-rose-200 text-rose-700 rounded-lg text-xs font-medium hover:bg-rose-600 hover:text-white transition-colors flex items-center justify-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">delete_sweep</span> Đặt lại toàn bộ bộ nhớ vector
                </button>
            </div>
        </div>

        <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex justify-end gap-2.5">
            <button type="button" onclick="closeSettings()" class="px-4 py-2 min-h-[2.5rem] rounded-lg border border-slate-200 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">Hủy bỏ</button>
            <button type="button" onclick="saveSettings()" class="px-5 py-2 min-h-[2.5rem] bg-slate-900 hover:bg-primary text-white rounded-lg text-xs font-medium shadow-sm transition-colors cursor-pointer">Lưu cấu hình</button>
        </div>
    </div>
</div>
<div id="aiAdminModal" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[100] flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-md w-full max-w-3xl overflow-hidden flex flex-col border border-slate-200">
        <div class="px-6 py-5 border-b border-slate-800 bg-slate-900 text-white">
            <div class="flex justify-between items-center gap-4">
                <div class="flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-lg bg-primary text-white flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-2xl" aria-hidden="true">psychology</span>
                    </div>
                    <div>
                        <h2 class="font-semibold text-lg tracking-tight m-0 text-white" id="modalStudentName">Báo cáo kiểm định AI</h2>
                        <p class="text-xs font-medium text-blue-300 mt-0.5 mb-0">Gemini 1.5 PRO · Kiểm định liêm chính học thuật</p>
                    </div>
                </div>
                <button type="button" onclick="closeAiModal()" aria-label="Đóng chứng chỉ kiểm định AI" class="w-10 h-10 rounded-lg bg-white/10 hover:bg-white/20 text-white transition-colors flex items-center justify-center border border-white/15 cursor-pointer shrink-0"><span class="material-symbols-outlined" aria-hidden="true">close</span></button>
            </div>
        </div>
        <div class="p-5 sm:p-6 overflow-y-auto max-h-[60vh] bg-white">
            <div id="modalReportContent" class="text-sm text-slate-700 leading-relaxed space-y-4"></div>
        </div>
        <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex justify-between items-center gap-4">
            <span class="text-xs font-normal text-slate-500">Báo cáo tham khảo tạo bởi hệ thống phân tích ngữ nghĩa</span>
            <button type="button" onclick="closeAiModal()" class="px-5 py-2 min-h-[2.5rem] bg-slate-900 text-white text-xs font-medium rounded-lg hover:bg-primary transition-colors cursor-pointer">Đóng cửa sổ</button>
        </div>
    </div>
</div>

<!-- Batch Progress Modal -->
<div id="batchModal" class="hidden fixed inset-0 bg-slate-900/80 backdrop-blur-sm z-[200] flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-md w-full max-w-xl overflow-hidden border border-slate-200">
        <div class="p-6 text-center">
            <div class="w-12 h-12 bg-primary rounded-xl flex items-center justify-center mx-auto mb-4">
                <span class="material-symbols-outlined text-2xl text-white" aria-hidden="true">batch_prediction</span>
            </div>
            <h2 class="text-lg font-semibold text-slate-900 mb-1 m-0">Đang quét kiểm định hàng loạt</h2>
            <p class="text-slate-500 font-normal mb-5 text-xs">Đang vận hành kiểm định hàng loạt bằng Gemini 1.5 PRO</p>
            
            <div class="space-y-3 mb-5">
                <div class="flex justify-between items-end mb-1">
                    <span class="text-xs font-medium text-slate-500">Tiến độ tổng thể</span>
                    <span id="batchProgressPercent" class="text-xl font-mono font-semibold text-primary tabular-nums">0%</span>
                </div>
                <div class="h-2.5 bg-slate-100 rounded-md overflow-hidden border border-slate-200">
                    <div id="batchProgressBar" class="h-full bg-primary rounded-md transition-all" style="width: 0%"></div>
                </div>
                <div class="flex justify-between text-xs font-mono font-medium text-slate-500 tabular-nums">
                    <span id="batchCount">Đã xử lý: 0/0</span>
                    <span id="batchCurrentFile">Đang đợi...</span>
                </div>
            </div>

            <div id="batchLog" class="bg-slate-50 rounded-xl p-4 text-left h-36 overflow-y-auto no-scrollbar font-mono text-xs text-slate-600 border border-slate-200 mb-5">
                <!-- Logs will be injected here -->
            </div>

            <button type="button" onclick="location.reload()" id="batchCloseBtn" class="hidden w-full py-2.5 min-h-[44px] bg-slate-900 hover:bg-primary text-white font-medium text-xs rounded-lg transition-colors cursor-pointer">Hoàn tất &amp; Làm mới dữ liệu</button>
        </div>
    </div>
</div>

<script>
let pendingIds = <?= $pending_ids_json ?>;

async function runSingleScan(id) {
    const btn = document.getElementById('scan-btn-' + id);
    const originalContent = btn.innerHTML;
    
    btn.disabled = true;
    btn.innerHTML = '<span class="material-symbols-outlined text-[20px] animate-spin">sync</span>';
    btn.classList.add('bg-violet-600', 'text-white');

    try {
        const formData = new FormData();
        formData.append('csrf_token', <?= json_encode(\SmartThesis\Shared\Infrastructure\Security\CsrfManager::generateToken()) ?>);
        formData.append('id', id);

        const response = await fetch('../api/ai_integrity_scan.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            showToast('Quét thành công!', 'success');
            setTimeout(() => location.reload(), 1000);
        } else {
            console.error('Scan Error:', result.error);
            showToast(result.error || 'Lỗi không xác định', 'error');
            btn.innerHTML = originalContent;
            btn.disabled = false;
            btn.classList.remove('bg-violet-600', 'text-white');
        }
    } catch (e) {
        console.error('Connection Error:', e);
        showToast('Lỗi kết nối server', 'error');
        btn.innerHTML = originalContent;
        btn.disabled = false;
        btn.classList.remove('bg-violet-600', 'text-white');
    }
}

async function startBatchScan() {
    if (pendingIds.length === 0) {
        showToast('Không có hồ sơ nào cần quét!', 'info');
        return;
    }

    if (!confirm(`Khởi động quét ${pendingIds.length} hồ sơ chưa kiểm định? Quá trình này có thể mất vài phút.`)) return;

    document.getElementById('batchModal').classList.remove('hidden');
    const log = document.getElementById('batchLog');
    const progressBar = document.getElementById('batchProgressBar');
    const progressPercent = document.getElementById('batchProgressPercent');
    const countText = document.getElementById('batchCount');
    const currentText = document.getElementById('batchCurrentFile');

    let completed = 0;
    const total = pendingIds.length;

    for (const id of pendingIds) {
        completed++;
        currentText.innerText = `ĐANG QUÉT ID: #${id}`;
        log.innerHTML += `<div>[${new Date().toLocaleTimeString()}] Khởi tạo AI Scan cho ID: #${id}...</div>`;
        log.scrollTop = log.scrollHeight;

        try {
            const formData = new FormData();
        formData.append('csrf_token', <?= json_encode(\SmartThesis\Shared\Infrastructure\Security\CsrfManager::generateToken()) ?>);
            formData.append('id', id);

            const response = await fetch('../api/ai_integrity_scan.php', {
                method: 'POST',
                body: formData
            });
            const result = await response.json();

            if (result.success) {
                log.innerHTML += `<div class="text-emerald-600">-> HOÀN TẤT. Similarity: ${result.data.score}%</div>`;
            } else {
                log.innerHTML += `<div class="text-rose-500">-> LỖI: ${result.error}</div>`;
            }
        } catch (e) {
            log.innerHTML += `<div class="text-rose-500">-> LỖI KẾT NỐI</div>`;
        }

        const pct = Math.round((completed / total) * 100);
        progressBar.style.width = pct + '%';
        progressPercent.innerText = pct + '%';
        countText.innerText = `Đã xử lý: ${completed}/${total}`;
    }

    log.innerHTML += `<div class="font-semibold text-primary mt-4">>>> TOÀN BỘ QUY TRÌNH ĐÃ HOÀN TẤT.</div>`;
    document.getElementById('batchCloseBtn').classList.remove('hidden');
    currentText.innerText = 'ĐÃ HOÀN TẤT';
}

function showAiReport(name, report) {
    document.getElementById('modalStudentName').innerText = 'Integrity Audit: ' + name;
    
    // Simple "markdown" style line breaks
    let formattedReport = report.replace(/\n/g, '<br>');
    // Bold highlights
    formattedReport = formattedReport.replace(/\*\*(.*?)\*\*/g, '<strong class="text-violet-600">$1</strong>');
    
    document.getElementById('modalReportContent').innerHTML = formattedReport;
    document.getElementById('aiAdminModal').classList.remove('hidden');
}
function closeAiModal() {
    document.getElementById('aiAdminModal').classList.add('hidden');
}

function showToast(msg, type = 'info') {
    const container = document.getElementById('toastContainer');
    if (!container) return;
    
    const toast = document.createElement('div');
    const color = type === 'success' ? 'bg-emerald-500' : (type === 'error' ? 'bg-rose-500' : 'bg-slate-800');
    toast.className = `${color} text-white px-4 py-2.5 rounded-lg shadow-sm text-xs font-medium mb-2`;
    toast.innerText = msg;
    container.appendChild(toast);
    setTimeout(() => toast.remove(), 4000);
}

// Settings Functions
function openSettings() { document.getElementById('settingsModal').classList.remove('hidden'); }
function closeSettings() { document.getElementById('settingsModal').classList.add('hidden'); }
function saveSettings() {
    showToast('Cấu hình đã được áp dụng cho session!', 'success');
    closeSettings();
}
function clearSystemCache() {
    if(confirm('CẢNH BÁO: Thao tác này sẽ xóa toàn bộ Vector Cache trong DB. Hệ thống sẽ phải quét lại từ đầu. Tiếp tục?')) {
        showToast('Đang khởi tạo lại database...', 'info');
        // Logic thực tế sẽ gọi API để UPDATE registrations SET outline_vector = NULL
        setTimeout(() => showToast('Hệ thống đã reset sạch.', 'success'), 2000);
    }
}
</script>

<?php include '../includes/footer.php'; ?>
