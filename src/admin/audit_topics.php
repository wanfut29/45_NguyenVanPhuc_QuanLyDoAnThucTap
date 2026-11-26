<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../services/AuditService.php';
require_once '../classes/CsrfManager.php';

checkRoles(['dean', 'secretary', 'admin']);
$page_title = 'Feasibility Intelligence Center';

// Lấy toàn bộ đề tài B2B (chờ thẩm định trước, sau đó đã duyệt / từ chối)
$topics = fetchAll("
    SELECT et.*, e.name AS enterprise_name, e.tax_code, e.representative_name, e.is_verified AS enterprise_verified
    FROM enterprise_topics et
    JOIN enterprises e ON et.enterprise_id = e.id
    ORDER BY
        CASE et.audit_status
            WHEN 'pending' THEN 1
            WHEN 'approved' THEN 2
            ELSE 3
        END,
        et.created_at DESC,
        et.id DESC
");

$stats = [
    'pending'     => 0,
    'approved'    => 0,
    'rejected'    => 0,
    'high_budget' => 0,
    'total'       => count($topics),
];

foreach ($topics as &$t) {
    $st = (string)($t['audit_status'] ?? 'pending');
    if ($st === 'approved') {
        $stats['approved']++;
    } elseif ($st === 'rejected') {
        $stats['rejected']++;
    } else {
        $stats['pending']++;
    }
    if ((float)($t['budget_sponsored'] ?? 0) >= 5000000) {
        $stats['high_budget']++;
    }
    $t['feasibility_score'] = min(100, 75 + (!empty($t['enterprise_verified']) ? 15 : 0) + ((float)($t['budget_sponsored'] ?? 0) > 2000000 ? 10 : 0));
}
unset($t);

$defaultStatus = $stats['pending'] > 0 ? 'pending' : 'all';
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<div class="space-y-4 pb-16 max-w-[1440px] mx-auto px-4 sm:px-6 py-3 animate-entrance">
    <!-- Compact Command Header -->
    <header class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pb-3 border-b border-slate-200 dark:border-slate-800">
        <div class="min-w-0">
            <div class="inline-flex items-center gap-1.5 text-xs font-medium text-primary dark:text-blue-400 mb-1">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">fact_check</span>
                <span>Trung tâm Thẩm định Khả thi · Kiểm duyệt Đề tài B2B</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold font-headline tracking-tight text-slate-900 dark:text-white m-0">
                Thẩm định Đề tài Doanh nghiệp
            </h1>
            <p class="text-slate-500 dark:text-slate-400 mt-0.5 text-xs sm:text-sm font-normal mb-0">
                Đánh giá tính khả thi, mức hỗ trợ tài trợ và độ tin cậy đối tác trước khi mở cho sinh viên đăng ký.
            </p>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <a href="enterprises.php" class="inline-flex items-center justify-center gap-1.5 min-h-[2.375rem] flex-none px-4 py-2 bg-white border border-slate-200 text-slate-700 rounded-lg font-medium text-xs hover:bg-slate-50 transition-colors no-underline shadow-sm">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">business</span>
                <span>Đối tác DN</span>
            </a>
        </div>
    </header>

    <!-- Compact 4-Column Executive Bento KPI Grid (Click-to-Filter) -->
    <div class="st-kpi-grid st-kpi-grid-4 !mb-0">
        <button type="button" onclick="window.setAuditStatus('pending')" class="st-kpi-card bg-slate-900 text-white border border-slate-800 text-left w-full appearance-none cursor-pointer transition-colors">
            <div class="st-kpi-head w-full">
                <span class="st-kpi-label text-amber-300">Chờ thẩm định</span>
                <span class="st-kpi-icon bg-amber-500/20 text-amber-300 border border-amber-400/30">
                    <span class="material-symbols-outlined" aria-hidden="true">pending_actions</span>
                </span>
            </div>
            <div class="st-kpi-metric-row">
                <span class="st-kpi-value text-white tabular-nums"><?= (int)$stats['pending'] ?></span>
                <span class="text-xs font-medium text-amber-300">đề tài</span>
            </div>
            <p class="st-kpi-sub text-slate-300">
                <?= $stats['pending'] > 0 ? 'Cần hội đồng rà soát &amp; duyệt mở' : 'Không có đề tài mới đang chờ' ?>
            </p>
        </button>

        <button type="button" onclick="window.setAuditStatus('approved')" class="st-kpi-card bg-white dark:bg-slate-900 border border-slate-200 text-left w-full appearance-none cursor-pointer hover:border-emerald-300 transition-colors">
            <div class="st-kpi-head w-full">
                <span class="st-kpi-label text-slate-500">Đã phê duyệt</span>
                <span class="st-kpi-icon bg-emerald-50 text-emerald-600">
                    <span class="material-symbols-outlined" aria-hidden="true">verified</span>
                </span>
            </div>
            <div class="st-kpi-metric-row">
                <span class="st-kpi-value text-emerald-600 tabular-nums"><?= (int)$stats['approved'] ?></span>
                <span class="text-xs font-medium text-slate-500">đề tài</span>
            </div>
            <p class="st-kpi-sub text-slate-500">Đang hiển thị cho sinh viên đăng ký</p>
        </button>

        <button type="button" onclick="window.setAuditStatus('rejected')" class="st-kpi-card bg-white dark:bg-slate-900 border border-slate-200 text-left w-full appearance-none cursor-pointer hover:border-rose-300 transition-colors">
            <div class="st-kpi-head w-full">
                <span class="st-kpi-label text-slate-500">Đã từ chối</span>
                <span class="st-kpi-icon bg-rose-50 text-rose-600">
                    <span class="material-symbols-outlined" aria-hidden="true">block</span>
                </span>
            </div>
            <div class="st-kpi-metric-row">
                <span class="st-kpi-value text-rose-600 tabular-nums"><?= (int)$stats['rejected'] ?></span>
                <span class="text-xs font-medium text-slate-500">đề tài</span>
            </div>
            <p class="st-kpi-sub text-slate-500">Không đạt chuẩn học vụ / khối lượng</p>
        </button>

        <button type="button" onclick="window.filterTopics('high')" class="st-kpi-card bg-white dark:bg-slate-900 border border-slate-200 text-left w-full appearance-none cursor-pointer hover:border-primary transition-colors">
            <div class="st-kpi-head w-full">
                <span class="st-kpi-label text-slate-500">Tài trợ cao (&ge; 5M)</span>
                <span class="st-kpi-icon bg-primary/10 text-primary">
                    <span class="material-symbols-outlined" aria-hidden="true">workspace_premium</span>
                </span>
            </div>
            <div class="st-kpi-metric-row">
                <span class="st-kpi-value text-primary tabular-nums"><?= (int)$stats['high_budget'] ?></span>
                <span class="text-xs font-medium text-slate-500">đề tài</span>
            </div>
            <p class="st-kpi-sub text-slate-500">Ngân sách tài trợ thực tập từ 5 triệu VNĐ</p>
        </button>
    </div>

    <!-- Compact Sticky Toolbar (Zero Overlap) -->
    <div class="sticky top-[4.75rem] lg:top-[5.25rem] z-20 bg-white/95 dark:bg-slate-900/95 backdrop-blur-sm p-2.5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col xl:flex-row items-center justify-between gap-2.5 min-w-0 max-w-full">
        <div class="flex items-center gap-1 p-1 bg-slate-100 rounded-lg border border-slate-200 overflow-x-auto no-scrollbar w-full xl:w-auto xl:shrink-0 max-w-full">
            <button type="button" onclick="window.setAuditStatus('pending')" id="audit-tab-pending" class="audit-status-btn px-3.5 py-1.5 rounded-md text-xs font-medium transition-colors whitespace-nowrap border-none cursor-pointer <?= $defaultStatus === 'pending' ? 'bg-white text-slate-900 shadow-sm' : 'bg-transparent text-slate-500 hover:text-slate-900' ?>">
                Chờ duyệt (<?= (int)$stats['pending'] ?>)
            </button>
            <button type="button" onclick="window.setAuditStatus('approved')" id="audit-tab-approved" class="audit-status-btn px-3.5 py-1.5 rounded-md text-xs font-medium transition-colors whitespace-nowrap border-none cursor-pointer text-slate-500 hover:text-slate-900 bg-transparent">
                Đã duyệt (<?= (int)$stats['approved'] ?>)
            </button>
            <button type="button" onclick="window.setAuditStatus('rejected')" id="audit-tab-rejected" class="audit-status-btn px-3.5 py-1.5 rounded-md text-xs font-medium transition-colors whitespace-nowrap border-none cursor-pointer text-slate-500 hover:text-slate-900 bg-transparent">
                Từ chối (<?= (int)$stats['rejected'] ?>)
            </button>
            <button type="button" onclick="window.setAuditStatus('all')" id="audit-tab-all" class="audit-status-btn px-3.5 py-1.5 rounded-md text-xs font-medium transition-colors whitespace-nowrap border-none cursor-pointer <?= $defaultStatus === 'all' ? 'bg-white text-slate-900 shadow-sm' : 'bg-transparent text-slate-500 hover:text-slate-900' ?>">
                Tất cả (<?= (int)$stats['total'] ?>)
            </button>
        </div>

        <input type="hidden" id="auditStatusInput" value="<?= htmlE($defaultStatus) ?>">

        <div class="flex items-center gap-2 w-full xl:w-auto xl:flex-1 min-w-0 justify-end">
            <div class="relative flex-1 min-w-0 xl:max-w-sm">
                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-[17px] pointer-events-none" aria-hidden="true">search</span>
                <input type="search" id="topicSearch" oninput="window.applyAuditFilters()" aria-label="Tìm kiếm đề tài doanh nghiệp" placeholder="Tìm tên đề tài, doanh nghiệp, kỹ năng..."
                       class="w-full pl-9 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-xs font-medium text-slate-800 outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary transition-colors">
            </div>

            <div class="relative shrink-0">
                <select id="budgetTierFilter" aria-label="Lọc mức ngân sách" onchange="window.filterTopics(this.value)" class="appearance-none pl-3 pr-7 py-2 bg-slate-50 border border-slate-200 rounded-lg text-xs font-medium text-slate-700 cursor-pointer outline-none focus:border-primary">
                    <option value="all">Mọi mức tài trợ</option>
                    <option value="high">Cao cấp (&ge; 5M)</option>
                    <option value="general">Phổ thông (&lt; 5M)</option>
                </select>
                <span class="material-symbols-outlined absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 text-[15px] pointer-events-none" aria-hidden="true">expand_more</span>
            </div>

            <button type="button" onclick="window.resetAuditFilters()" aria-label="Đặt lại bộ lọc" title="Đặt lại bộ lọc" class="min-w-[44px] min-h-[44px] lg:w-9 lg:h-9 lg:min-w-0 lg:min-h-0 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 hover:text-slate-900 flex items-center justify-center shrink-0 border border-slate-200 cursor-pointer transition-colors">
                <span class="material-symbols-outlined text-[17px]" aria-hidden="true">refresh</span>
            </button>
        </div>
    </div>

    <!-- Topics Grid -->
    <?php if (empty($topics)): ?>
        <div class="bg-white rounded-xl p-10 text-center border border-dashed border-slate-200 shadow-sm">
            <div class="w-12 h-12 bg-slate-50 text-slate-400 rounded-lg border border-slate-200 flex items-center justify-center mx-auto mb-3">
                <span class="material-symbols-outlined text-2xl" aria-hidden="true">done_all</span>
            </div>
            <h2 class="text-base font-semibold text-slate-700 mb-1">Chưa có đề tài doanh nghiệp</h2>
            <p class="text-slate-500 text-sm mb-0">Chưa ghi nhận đề tài nào được gửi từ cổng B2B.</p>
        </div>
    <?php else: ?>
        <div class="st-record-grid" id="topicsGrid">
            <?php foreach ($topics as $topic):
                $budget = (float)($topic['budget_sponsored'] ?? 0);
                $budgetPct = min(100, (int)round(($budget / 10000000) * 100));
                $score = (int)$topic['feasibility_score'];
                $st = (string)($topic['audit_status'] ?? 'pending');
                $skills = array_values(array_filter(array_map('trim', explode(',', (string)($topic['skill_requirements'] ?? '')))));
                $searchHay = mb_strtolower(($topic['title'] ?? '') . ' ' . ($topic['enterprise_name'] ?? '') . ' ' . ($topic['skill_requirements'] ?? '') . ' ' . ($topic['tax_code'] ?? ''), 'UTF-8');
            ?>
                <article class="audit-topic-card st-record-card transition-colors"
                         data-filtered="1"
                         data-status="<?= htmlE($st) ?>"
                         data-budget="<?= (float)$budget ?>"
                         data-search="<?= htmlE($searchHay) ?>">
                    <div class="space-y-3">
                        <!-- Top Row: Enterprise + Score + Audit Status -->
                        <div class="flex items-start justify-between gap-2.5">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-9 h-9 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[19px]" aria-hidden="true">business</span>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-slate-900 truncate mb-0.5" title="<?= htmlE($topic['enterprise_name']) ?>">
                                        <?= htmlE($topic['enterprise_name']) ?>
                                    </p>
                                    <p class="text-xs font-medium mb-0 <?= !empty($topic['enterprise_verified']) ? 'text-emerald-600' : 'text-amber-600' ?>">
                                        <?= !empty($topic['enterprise_verified']) ? 'Đối tác đã xác minh' : 'Chờ xác minh DN' ?>
                                    </p>
                                </div>
                            </div>
                            <div class="flex flex-col items-end gap-1 shrink-0">
                                <span class="px-2 py-0.5 rounded-md text-xs font-medium border <?= match($st) {
                                    'approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    'rejected' => 'bg-rose-50 text-rose-700 border-rose-200',
                                    default => 'bg-amber-50 text-amber-800 border-amber-200',
                                } ?>">
                                    <?= match($st) { 'approved' => 'Đã duyệt', 'rejected' => 'Từ chối', default => 'Chờ duyệt' } ?>
                                </span>
                                <span class="text-xs font-medium text-slate-500 tabular-nums" title="Điểm quy tắc dựa trên xác minh DN &amp; ngân sách tài trợ">
                                    Quy tắc: <strong class="text-slate-900 font-semibold"><?= (int)$score ?></strong>/100
                                </span>
                            </div>
                        </div>

                        <!-- Title -->
                        <h3 class="text-sm font-semibold text-slate-900 leading-snug line-clamp-2 min-h-[2.5rem] m-0" title="<?= htmlE($topic['title']) ?>">
                            <?= htmlE($topic['title']) ?>
                        </h3>

                        <!-- Skills Tags -->
                        <div class="flex flex-wrap gap-1.5 min-h-[1.5rem]">
                            <?php if (empty($skills)): ?>
                                <span class="px-2 py-0.5 bg-slate-50 text-slate-500 rounded-md text-xs font-normal border border-slate-200">Chưa khai báo kỹ năng</span>
                            <?php else: ?>
                                <?php foreach (array_slice($skills, 0, 3) as $s): ?>
                                    <span class="px-2 py-0.5 bg-slate-100 text-slate-700 rounded-md text-xs font-medium"><?= htmlE($s) ?></span>
                                <?php endforeach; ?>
                                <?php if (count($skills) > 3): ?>
                                    <span class="px-2 py-0.5 bg-primary/5 text-primary border border-primary/20 rounded-md text-xs font-medium">+<?= (int)(count($skills) - 3) ?></span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>

                        <!-- Real Budget Bar -->
                        <div class="p-3 bg-slate-50 rounded-lg border border-slate-200 space-y-1.5">
                            <div class="flex justify-between items-center text-xs">
                                <span class="font-medium text-slate-500">Ngân sách tài trợ</span>
                                <span class="font-semibold text-emerald-700 tabular-nums"><?= number_format($budget) ?> VNĐ</span>
                            </div>
                            <div class="w-full bg-slate-200 h-1.5 rounded-md overflow-hidden">
                                <div class="h-full bg-emerald-500 rounded-md" style="width: <?= (int)$budgetPct ?>%"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Card Actions -->
                    <div class="st-action-bar">
                        <button type="button"
                                data-topic-json="<?= htmlE(json_encode($topic, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE)) ?>"
                                onclick="window.viewDossier(JSON.parse(this.getAttribute('data-topic-json')))"
                                class="inline-flex items-center justify-center gap-1.5 min-h-[2.375rem] px-3.5 py-2 rounded-lg text-xs font-medium flex-1 bg-slate-100 text-slate-800 hover:bg-slate-900 hover:text-white transition-colors border border-slate-200 cursor-pointer">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">visibility</span>
                            <span>Xem hồ sơ</span>
                        </button>
                        <?php if ($st === 'pending'): ?>
                            <button type="button" onclick="window.auditTopic(<?= (int)$topic['id'] ?>, 'approved')" class="inline-flex items-center justify-center gap-1.5 min-h-[2.375rem] px-3.5 py-2 rounded-lg text-xs font-medium flex-1 bg-primary text-white hover:bg-blue-700 transition-colors border-none cursor-pointer">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">check_circle</span>
                                <span>Duyệt ngay</span>
                            </button>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <!-- Empty Filtered State -->
        <div id="auditEmptyState" style="display: none;" class="bg-white rounded-xl p-10 text-center border border-dashed border-slate-200 shadow-sm">
            <span class="material-symbols-outlined text-4xl text-slate-300 block mx-auto mb-2" aria-hidden="true">done_all</span>
            <h3 class="text-base font-semibold text-slate-700 mb-1">Không có đề tài trong nhóm lọc này</h3>
            <p class="text-xs text-slate-500 mt-1 mb-0">Hiện không còn yêu cầu khớp tiêu chí đang chọn.</p>
            <button type="button" onclick="window.setAuditStatus('all')" class="mt-3 px-4 py-2 rounded-lg bg-slate-900 text-white text-xs font-medium border-none cursor-pointer hover:bg-primary transition-colors">
                Xem tất cả đề tài (<?= (int)$stats['total'] ?>)
            </button>
        </div>

        <!-- Pagination Footer -->
        <div class="bg-white rounded-xl border border-slate-200 px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-slate-500 shadow-sm">
            <div class="flex flex-wrap items-center gap-3">
                <span>
                    Hiển thị <strong id="auditVisibleCount" class="text-slate-900 tabular-nums">0</strong> / <strong id="auditTotalCount" class="text-slate-900 tabular-nums"><?= (int)$stats['total'] ?></strong> đề tài B2B
                </span>
                <label class="inline-flex items-center gap-1.5 font-medium">
                    <span>Mỗi trang:</span>
                    <select id="auditPageSize" aria-label="Số đề tài mỗi trang" onchange="window.changeAuditPageSize(this.value)" class="px-2 py-1 bg-slate-50 border border-slate-200 rounded-lg text-xs font-medium text-slate-700 cursor-pointer">
                        <option value="12" selected>12</option>
                        <option value="24">24</option>
                        <option value="all">Tất cả</option>
                    </select>
                </label>
            </div>
            <div id="auditPagination" class="flex flex-wrap items-center gap-1"></div>
        </div>
    <?php endif; ?>
</div>

<!-- Right Drawer for Dossier Detail -->
<div id="drawerOverlay" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[100] hidden opacity-0 transition-opacity duration-300" onclick="window.closeDrawer()"></div>
<div id="topicDrawer" role="dialog" aria-modal="true" aria-labelledby="dossierTitle" class="fixed top-4 bottom-4 right-4 w-[calc(100vw-2rem)] max-w-2xl bg-white rounded-2xl shadow-md z-[101] translate-x-[110%] transition-transform flex flex-col overflow-hidden border border-slate-200">
    <div class="p-5 border-b border-slate-200 bg-slate-50 flex items-center justify-between gap-4">
        <div class="min-w-0">
            <h4 class="text-lg font-semibold text-slate-900 font-headline m-0">Hồ sơ Thẩm định Đề tài B2B</h4>
            <div class="flex flex-wrap items-center gap-2 mt-1">
                <span id="drawerStatusPill" class="px-2.5 py-0.5 rounded-md text-xs font-medium border"></span>
                <span class="text-xs font-mono font-medium text-slate-500 tabular-nums" id="drawerCode">TOPIC-ID: 000</span>
            </div>
        </div>
        <button type="button" onclick="window.closeDrawer()" aria-label="Đóng hồ sơ thẩm định" title="Đóng hồ sơ thẩm định" class="st-btn-icon rounded-lg hover:bg-white transition-colors text-slate-500 flex items-center justify-center border border-slate-200 shadow-sm bg-transparent cursor-pointer shrink-0">
            <span class="material-symbols-outlined" aria-hidden="true">close</span>
        </button>
    </div>

    <div class="flex-1 overflow-y-auto p-5 sm:p-6 space-y-5 no-scrollbar">
        <section class="space-y-2.5">
            <h2 class="text-lg font-semibold text-slate-900 leading-snug break-words m-0" id="dossierTitle"></h2>
            <div class="p-4 bg-slate-50 rounded-xl border border-slate-200 text-sm text-slate-700 leading-relaxed whitespace-pre-line" id="dossierDesc"></div>
        </section>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="p-4 bg-blue-50/60 rounded-xl border border-blue-200">
                <p class="text-xs font-medium text-blue-700 mb-1.5">Điểm quy tắc thẩm định</p>
                <div class="flex items-baseline gap-2 mb-2">
                    <span class="text-2xl font-semibold text-blue-700 tabular-nums" id="dossierScore">—</span>
                    <span class="text-xs font-medium text-blue-600">Tiêu chí DN &amp; Tài trợ</span>
                </div>
                <div class="w-full bg-blue-100 h-1.5 rounded-md overflow-hidden">
                    <div class="h-full bg-blue-600 rounded-md" id="dossierScoreBar" style="width: 0%"></div>
                </div>
            </div>
            <div class="p-4 bg-emerald-50/60 rounded-xl border border-emerald-200">
                <p class="text-xs font-medium text-emerald-700 mb-1.5">Hỗ trợ ngân sách</p>
                <div class="flex items-baseline gap-2 mb-2">
                    <span class="text-2xl font-semibold text-emerald-700 tabular-nums" id="dossierBudgetShort">0 VNĐ</span>
                </div>
                <div class="w-full bg-emerald-100 h-1.5 rounded-md overflow-hidden">
                    <div class="h-full bg-emerald-600 rounded-md" id="dossierBudgetBar" style="width: 0%"></div>
                </div>
            </div>
        </div>

        <section>
            <p class="text-xs font-medium text-slate-500 mb-2">Yêu cầu kỹ thuật (Skillset)</p>
            <div class="flex flex-wrap gap-2" id="dossierSkills"></div>
        </section>

        <section class="p-4 sm:p-5 bg-slate-900 rounded-xl border border-slate-800 text-white flex items-center justify-between gap-4">
            <div class="min-w-0">
                <p class="text-xs font-medium text-slate-400 mb-1">Đối tác đăng ký</p>
                <h3 class="text-base font-semibold text-white break-words m-0" id="dossierEntName"></h3>
                <p class="text-xs text-blue-300 font-mono font-medium mt-0.5 tabular-nums mb-0" id="dossierTaxCode"></p>
            </div>
            <div class="w-10 h-10 rounded-lg bg-white/10 flex items-center justify-center border border-white/10 shrink-0">
                <span class="material-symbols-outlined text-blue-300 text-xl" aria-hidden="true">verified</span>
            </div>
        </section>
    </div>

    <div id="drawerFooterActions" class="p-4 sm:p-5 border-t border-slate-200 bg-slate-50 flex flex-wrap gap-2.5">
        <!-- Rendered dynamically by viewDossier -->
    </div>
</div>

<script>
(() => {
    const csrfToken = <?= json_encode(CsrfManager::generateToken(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    let currentTopicId = null;
    let currentPage = 1;
    let pageSize = 12;

    function renderPagination(totalFiltered, totalPages) {
        const container = document.getElementById('auditPagination');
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
            if (!disabled && !active) btn.onclick = () => window.goToAuditPage(target);
            container.appendChild(btn);
        };

        addBtn('‹', currentPage - 1, false, currentPage <= 1);
        for (let p = 1; p <= totalPages; p++) {
            addBtn(String(p), p, p === currentPage, false);
        }
        addBtn('›', currentPage + 1, false, currentPage >= totalPages);
    }

    function applyAuditFilters(resetToFirst = true) {
        if (resetToFirst) currentPage = 1;
        const statusFilter = document.getElementById('auditStatusInput')?.value || 'all';
        const budgetTier = document.getElementById('budgetTierFilter')?.value || 'all';
        const q = (document.getElementById('topicSearch')?.value || '').toLowerCase().trim();

        const cards = Array.from(document.querySelectorAll('.audit-topic-card'));
        const matched = [];

        cards.forEach(card => {
            const st = card.getAttribute('data-status') || 'pending';
            const budget = Number(card.getAttribute('data-budget') || card.dataset.budget || 0);
            const hay = card.getAttribute('data-search') || '';

            const matchStatus = statusFilter === 'all' || st === statusFilter;
            const matchBudget = budgetTier === 'all' || (budgetTier === 'high' ? budget >= 5000000 : budget < 5000000);
            const matchSearch = q === '' || hay.includes(q);

            const isMatch = matchStatus && matchBudget && matchSearch;
            card.setAttribute('data-filtered', isMatch ? '1' : '0');
            if (isMatch) matched.push(card);
            else card.style.display = 'none';
        });

        const totalFiltered = matched.length;
        const effectiveSize = pageSize > 0 ? pageSize : Math.max(1, totalFiltered);
        const totalPages = Math.max(1, Math.ceil(totalFiltered / effectiveSize));
        if (currentPage > totalPages) currentPage = totalPages;

        const startIdx = (currentPage - 1) * effectiveSize;
        const endIdx = startIdx + effectiveSize;
        let visibleCount = 0;

        matched.forEach((card, idx) => {
            if (idx >= startIdx && idx < endIdx) {
                card.style.display = '';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });

        const grid = document.getElementById('topicsGrid');
        const empty = document.getElementById('auditEmptyState');
        if (grid) grid.style.display = totalFiltered === 0 ? 'none' : '';
        if (empty) empty.style.display = totalFiltered === 0 ? '' : 'none';

        const visEl = document.getElementById('auditVisibleCount');
        const totEl = document.getElementById('auditTotalCount');
        if (visEl) visEl.textContent = totalFiltered === 0 ? '0' : `${startIdx + 1}–${startIdx + visibleCount}`;
        if (totEl) totEl.textContent = String(totalFiltered);

        renderPagination(totalFiltered, totalPages);
    }

    function setAuditStatus(status) {
        const inp = document.getElementById('auditStatusInput');
        if (inp) inp.value = status;
        document.querySelectorAll('.audit-status-btn').forEach(b => {
            b.classList.remove('bg-white', 'text-slate-900', 'shadow-sm');
            b.classList.add('text-slate-500', 'bg-transparent');
        });
        const activeBtn = document.getElementById('audit-tab-' + status);
        if (activeBtn) {
            activeBtn.classList.remove('text-slate-500', 'bg-transparent');
            activeBtn.classList.add('bg-white', 'text-slate-900', 'shadow-sm');
        }
        applyAuditFilters(true);
    }

    function filterTopics(tier) {
        const sel = document.getElementById('budgetTierFilter');
        if (sel) sel.value = tier;
        applyAuditFilters(true);
    }

    function resetAuditFilters() {
        const s = document.getElementById('topicSearch');
        const b = document.getElementById('budgetTierFilter');
        if (s) s.value = '';
        if (b) b.value = 'all';
        setAuditStatus('all');
    }

    function goToAuditPage(p) {
        currentPage = Math.max(1, Number(p) || 1);
        applyAuditFilters(false);
    }

    function changeAuditPageSize(val) {
        pageSize = val === 'all' ? 0 : Math.max(1, parseInt(val, 10) || 12);
        applyAuditFilters(true);
    }

    function viewDossier(topic) {
        currentTopicId = topic.id;
        document.getElementById('drawerCode').textContent = `TOPIC-ID: ${String(topic.id).padStart(4, '0')}`;
        document.getElementById('dossierTitle').textContent = topic.title || '';
        document.getElementById('dossierDesc').textContent = topic.description || 'Chưa có mô tả chi tiết.';
        document.getElementById('dossierEntName').textContent = topic.enterprise_name || '';
        document.getElementById('dossierTaxCode').textContent = `MST: ${topic.tax_code || '---'}`;

        const st = topic.audit_status || 'pending';
        const pill = document.getElementById('drawerStatusPill');
        if (pill) {
            pill.textContent = st === 'approved' ? 'Đã duyệt' : (st === 'rejected' ? 'Từ chối' : 'Chờ duyệt');
            pill.className = 'px-2.5 py-0.5 rounded-md text-xs font-medium border ' +
                (st === 'approved' ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                    : (st === 'rejected' ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-amber-50 text-amber-800 border-amber-200'));
        }

        const score = parseInt(topic.feasibility_score || 0, 10);
        document.getElementById('dossierScore').textContent = `${score}%`;
        document.getElementById('dossierScoreBar').style.width = `${Math.min(100, Math.max(0, score))}%`;

        const budget = parseFloat(topic.budget_sponsored || 0);
        document.getElementById('dossierBudgetShort').textContent = budget >= 1000000
            ? `${(budget / 1000000).toFixed(1)}M VNĐ`
            : `${budget.toLocaleString('vi-VN')} VNĐ`;
        document.getElementById('dossierBudgetBar').style.width = `${Math.min(100, Math.max(0, (budget / 10000000) * 100)).toFixed(1)}%`;

        const skillsContainer = document.getElementById('dossierSkills');
        while (skillsContainer.firstChild) skillsContainer.removeChild(skillsContainer.firstChild);
        const skills = String(topic.skill_requirements || '').split(',').map(s => s.trim()).filter(Boolean);
        if (skills.length === 0) {
            const emptySpan = document.createElement('span');
            emptySpan.className = 'text-xs text-slate-500';
            emptySpan.textContent = 'Không có yêu cầu kỹ năng cụ thể.';
            skillsContainer.appendChild(emptySpan);
        } else {
            skills.forEach(s => {
                const span = document.createElement('span');
                span.className = 'px-2.5 py-1 bg-white border border-slate-200 text-slate-700 rounded-md text-xs font-medium shadow-sm';
                span.textContent = s;
                skillsContainer.appendChild(span);
            });
        }

        const footer = document.getElementById('drawerFooterActions');
        if (footer) {
            while (footer.firstChild) footer.removeChild(footer.firstChild);
            const closeBtn = document.createElement('button');
            closeBtn.type = 'button';
            closeBtn.className = 'px-4 py-2 text-xs font-medium text-slate-600 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 cursor-pointer transition-colors';
            closeBtn.textContent = 'Đóng';
            closeBtn.onclick = closeDrawer;
            footer.appendChild(closeBtn);

            if (st === 'pending') {
                const rejBtn = document.createElement('button');
                rejBtn.type = 'button';
                rejBtn.className = 'flex-1 px-4 py-2 text-xs font-medium text-rose-600 bg-rose-50 border border-rose-200 rounded-lg hover:bg-rose-600 hover:text-white transition-colors cursor-pointer';
                rejBtn.textContent = 'Từ chối đề tài';
                rejBtn.onclick = () => auditTopic(currentTopicId, 'rejected');

                const appBtn = document.createElement('button');
                appBtn.type = 'button';
                appBtn.className = 'flex-[2] px-4 py-2 text-xs font-medium text-white bg-slate-900 rounded-lg hover:bg-primary transition-colors shadow-sm border-none cursor-pointer';
                appBtn.textContent = 'Phê duyệt đề tài';
                appBtn.onclick = () => auditTopic(currentTopicId, 'approved');

                footer.appendChild(rejBtn);
                footer.appendChild(appBtn);
            }
        }

        const overlay = document.getElementById('drawerOverlay');
        const drawer = document.getElementById('topicDrawer');
        if (overlay && drawer) {
            overlay.classList.remove('hidden');
            setTimeout(() => {
                overlay.classList.remove('opacity-0');
                drawer.classList.remove('translate-x-[110%]');
            }, 10);
        }
    }

    function closeDrawer() {
        const overlay = document.getElementById('drawerOverlay');
        const drawer = document.getElementById('topicDrawer');
        if (overlay) overlay.classList.add('opacity-0');
        if (drawer) drawer.classList.add('translate-x-[110%]');
        setTimeout(() => { if (overlay) overlay.classList.add('hidden'); }, 350);
    }

    async function auditTopic(topicId, status) {
        const { value: comment } = await Swal.fire({
            title: status === 'approved' ? 'Phê duyệt đề tài' : 'Từ chối đề tài',
            input: 'textarea',
            inputLabel: 'Nhận xét thẩm định',
            inputPlaceholder: 'Nhập ghi chú về tính khả thi hoặc lý do từ chối...',
            showCancelButton: true,
            confirmButtonColor: status === 'approved' ? '#0f172a' : '#ef4444',
            confirmButtonText: 'Xác nhận',
            customClass: { popup: 'rounded-2xl', confirmButton: 'rounded-lg px-5 py-2.5 text-xs font-medium' }
        });

        if (comment !== undefined) {
            Swal.fire({ title: 'Đang xử lý...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
            const formData = new FormData();
            formData.append('topic_id', topicId);
            formData.append('status', status);
            formData.append('comment', comment);
            formData.append('csrf_token', csrfToken);

            try {
                const r = await fetch('../api/admin/audit_topic.php', { method: 'POST', body: formData });
                const d = await r.json();
                if (d.success) {
                    Swal.fire({ title: 'Hoàn tất', text: d.message, icon: 'success', customClass: { popup: 'rounded-2xl' } })
                        .then(() => location.reload());
                } else {
                    Swal.fire('Lỗi', d.message, 'error');
                }
            } catch (e) {
                Swal.fire('Lỗi', 'Kết nối thất bại.', 'error');
            }
        }
    }

    window.viewDossier = viewDossier;
    window.closeDrawer = closeDrawer;
    window.auditTopic = auditTopic;
    window.setAuditStatus = setAuditStatus;
    window.filterTopics = filterTopics;
    window.applyAuditFilters = () => applyAuditFilters(true);
    window.resetAuditFilters = resetAuditFilters;
    window.goToAuditPage = goToAuditPage;
    window.changeAuditPageSize = changeAuditPageSize;

    applyAuditFilters(true);
})();
</script>

<style>
    .animate-entrance { animation: entrance 0.18s cubic-bezier(0.22, 1, 0.36, 1) forwards; }
    @keyframes entrance { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
    .no-scrollbar::-webkit-scrollbar { display: none; }
</style>

<?php include '../includes/footer.php'; ?>
