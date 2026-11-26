<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../services/AuditService.php';

use SmartThesis\Modules\SupervisionSupport\Presentation\SupervisionSupportBridge;
use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

checkRole('dean');

$deanId = (int)currentUser();
$repo = SupervisionSupportBridge::repository();
$flashSuccess = null;
$flashError = null;

$csrfToken = CsrfManager::generateToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        if (file_exists(__DIR__ . '/../includes/error_page.php')) {
            require_once __DIR__ . '/../includes/error_page.php';
            render_error_page(403, 'Lỗi bảo mật CSRF', 'Phiên làm việc không hợp lệ hoặc đã hết hạn. Vui lòng quay lại và tải lại trang.', 'support-cases.php');
        }
        http_response_code(403);
        exit('Lỗi bảo mật: Phiên làm việc không hợp lệ. Vui lòng tải lại trang.');
    }
    $action = trim((string)($_POST['action'] ?? ''));

    try {
        if ($action === 'assign_handler') {
            $caseRecordId = (int)($_POST['case_record_id'] ?? 0);
            $handlerId = (int)($_POST['handler_id'] ?? 0);
            $requestExplanation = isset($_POST['request_lecturer_explanation']) && (string)$_POST['request_lecturer_explanation'] === '1';
            if ($requestExplanation) {
                $repo->assignSupportCaseHandler($caseRecordId, $deanId, $handlerId);
            } else {
                $repo->assignSupportCaseHandler($caseRecordId, $deanId, $handlerId, false);
            }
            AuditService::log(
                'ASSIGN_SUPPORT_CASE_HANDLER',
                'academic_assessment_records',
                $caseRecordId,
                null,
                ['handler_id' => $handlerId, 'request_lecturer_explanation' => $requestExplanation],
                $deanId
            );
            $flashSuccess = 'Đã phân công cán bộ thụ lý độc lập cho hồ sơ.';
        } elseif ($action === 'resolve_case') {
            $caseRecordId = (int)($_POST['case_record_id'] ?? 0);
            $actionTaken = trim((string)($_POST['action_taken'] ?? 'Hỗ trợ kết nối lại'));
            $decisionSummary = trim((string)($_POST['decision_summary'] ?? ''));
            $repo->resolveSupportCase($caseRecordId, $deanId, $decisionSummary, $actionTaken, 'Thực hiện theo quyết định của Ban Chủ nhiệm Khoa.');
            $flashSuccess = 'Đã ban hành quyết định xử lý hỗ trợ và cập nhật kết quả cho các bên liên quan.';
        }
    } catch (\Throwable $e) {
        $flashError = $e->getMessage();
    }
}

$dashboardData = SupervisionSupportBridge::managementDashboard();
$metrics = $dashboardData['metrics'] ?? [];
$supportCases = $dashboardData['support_cases'] ?? [];

$handlers = fetchAll(
    "SELECT id, full_name, role FROM users WHERE role IN ('dean', 'secretary', 'admin', 'lecturer') ORDER BY FIELD(role, 'dean', 'secretary', 'admin', 'lecturer'), full_name ASC"
);

$page_title = 'Hội đồng Xác minh & Hỗ trợ Sinh viên';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0 animate-entrance">
    <!-- Header: Trung tâm điều hành Hội đồng Xác minh -->
    <header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-medium text-primary dark:text-blue-400 mb-1">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">verified_user</span>
                <span>Hội đồng xác minh &amp; giám sát học vụ</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Hội đồng xác minh &amp; hỗ trợ sinh viên</h1>
            <p class="text-slate-500 dark:text-slate-400 mt-1 font-normal text-xs sm:text-sm max-w-2xl mb-0">Tiếp nhận, kiểm tra chứng cứ hai chiều khách quan, phân công cán bộ thụ lý độc lập và ban hành phương án hỗ trợ kịp thời cho sinh viên.</p>
        </div>
        <div class="flex items-center gap-2.5 flex-wrap shrink-0">
            <a href="<?= BASE_URL ?>/dean/dashboard.php" class="px-4 py-2 min-h-[2.5rem] bg-white border border-slate-200 text-slate-700 font-medium rounded-lg hover:bg-slate-50 transition-colors inline-flex items-center gap-2 text-xs shadow-sm outline-none no-underline">
                <span class="material-symbols-outlined text-[17px]">dashboard</span> Về trung tâm DDSS
            </a>
            <button type="button" onclick="window.location.reload()" class="st-btn-primary px-4 py-2 min-h-[2.5rem] bg-primary text-white font-medium rounded-lg hover:bg-blue-700 transition-colors inline-flex items-center gap-2 text-xs shadow-sm border-none outline-none cursor-pointer">
                <span class="material-symbols-outlined text-[17px]">refresh</span> Làm mới dữ liệu
            </button>
        </div>
    </header>

    <!-- Bento Stats: Thống kê 4 cột -->
    <div class="st-kpi-grid st-kpi-grid-4">
        <!-- Stat 1: Cần xác minh -->
        <div class="st-kpi-card bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm" data-kpi-card>
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 bg-amber-50 text-amber-600 rounded-lg flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]">support_agent</span>
                </div>
                <p class="text-xs font-medium text-slate-500 m-0">Cần xác minh / đang xử lý</p>
            </div>
            <p class="text-3xl font-semibold text-slate-900 dark:text-white tabular-nums mb-1"><?= (int)($metrics['active_support_cases'] ?? 0) ?></p>
            <p class="text-xs text-amber-700 font-medium m-0">
                Khẩn cấp: <?= (int)($metrics['urgent_support_cases'] ?? 0) ?> hồ sơ
            </p>
        </div>

        <!-- Stat 2: Quá hạn 3 ngày -->
        <div class="st-kpi-card bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 border-l-4 shadow-sm" style="border-left-color: #f43f5e;" data-kpi-card>
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 bg-rose-50 text-rose-600 rounded-lg flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]">warning</span>
                </div>
                <p class="text-xs font-medium text-slate-500 m-0">Yêu cầu quá hạn 3 ngày</p>
            </div>
            <p class="text-3xl font-semibold text-rose-600 tabular-nums mb-1"><?= (int)($metrics['overdue_contact_requests'] ?? 0) ?></p>
            <p class="text-xs text-slate-500 font-normal m-0">
                Tổng yêu cầu: <?= (int)($metrics['total_contact_requests'] ?? 0) ?>
            </p>
        </div>

        <!-- Stat 3: Đã giải quyết -->
        <div class="st-kpi-card bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm" data-kpi-card>
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 bg-emerald-50 text-emerald-600 rounded-lg flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]">task_alt</span>
                </div>
                <p class="text-xs font-medium text-slate-500 m-0">Hồ sơ đã giải quyết</p>
            </div>
            <p class="text-3xl font-semibold text-emerald-600 tabular-nums mb-1"><?= (int)($metrics['resolved_support_cases'] ?? 0) ?></p>
            <p class="text-xs text-slate-500 font-normal m-0">Đã ban hành quyết định</p>
        </div>

        <!-- Stat 4: North Star Dark Metric Card -->
        <div class="st-kpi-card bg-slate-900 p-5 rounded-xl border border-slate-800 text-white shadow-sm" data-kpi-card>
            <div>
                <div class="flex items-center justify-between mb-3">
                    <p class="text-xs font-medium text-slate-400 m-0">Phiếu đánh giá định kỳ</p>
                    <span class="material-symbols-outlined text-blue-400 text-[20px]">analytics</span>
                </div>
                <p class="text-3xl font-semibold mb-2 tabular-nums"><?= (int)($metrics['total_feedback_submissions'] ?? 0) ?></p>
                <div class="flex items-center gap-2 text-xs font-normal text-slate-300">
                    <span class="w-2 h-2 rounded-md bg-emerald-400 shrink-0"></span>
                    <span>Dữ liệu minh bạch &bull; e-Profile</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Alert Banners -->
    <?php if ($flashSuccess): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl p-4 flex items-center gap-3 shadow-sm">
            <span class="material-symbols-outlined text-emerald-600 text-xl shrink-0">check_circle</span>
            <span class="font-medium text-xs sm:text-sm leading-relaxed"><?= htmlspecialchars($flashSuccess) ?></span>
        </div>
    <?php endif; ?>

    <?php if ($flashError): ?>
        <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl p-4 flex items-center gap-3 shadow-sm">
            <span class="material-symbols-outlined text-rose-600 text-xl shrink-0">error</span>
            <span class="font-medium text-xs sm:text-sm leading-relaxed"><?= htmlspecialchars($flashError) ?></span>
        </div>
    <?php endif; ?>

    <!-- Sticky Toolbar: Lọc & Tìm kiếm -->
    <div class="sticky top-[4.75rem] lg:top-[5.25rem] z-20 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-3 sm:p-4 rounded-xl shadow-sm flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-1 p-1 bg-slate-100 dark:bg-slate-800/70 rounded-lg border border-slate-200/80 dark:border-slate-800 overflow-x-auto no-scrollbar max-w-full min-w-0">
            <button type="button" onclick="filterCases('all', this)" class="case-filter-btn text-xs font-semibold text-primary bg-white dark:bg-slate-800 px-3.5 py-2 rounded-lg shadow-sm transition-colors border-none outline-none whitespace-nowrap cursor-pointer">
                Tất cả (<?= count($supportCases) ?>)
            </button>
            <button type="button" onclick="filterCases('pending', this)" class="case-filter-btn text-xs font-medium text-slate-500 hover:text-slate-800 px-3.5 py-2 rounded-lg transition-colors border-none bg-transparent outline-none whitespace-nowrap cursor-pointer">
                Cần xử lý
            </button>
            <button type="button" onclick="filterCases('resolved', this)" class="case-filter-btn text-xs font-medium text-slate-500 hover:text-slate-800 px-3.5 py-2 rounded-lg transition-colors border-none bg-transparent outline-none whitespace-nowrap cursor-pointer">
                Đã hoàn tất
            </button>
        </div>

        <div class="relative flex-1 min-w-[240px] w-full lg:max-w-md group">
            <div class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-primary transition-colors pointer-events-none">
                <span class="material-symbols-outlined text-lg" aria-hidden="true">search</span>
            </div>
            <label for="caseSearchInput" class="sr-only">Tìm kiếm hồ sơ xác minh</label>
            <input type="text" id="caseSearchInput" aria-label="Tìm theo mã hồ sơ, tên sinh viên, giảng viên hoặc đề tài" placeholder="Tìm theo mã hồ sơ, tên sinh viên, giảng viên hoặc đề tài..." 
                class="w-full pl-10 pr-4 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-medium text-slate-800 dark:text-slate-200 placeholder:text-slate-400 focus:ring-2 focus:ring-blue-500/20 focus:border-primary transition-colors outline-none">
        </div>
    </div>

    <!-- Main Container: Danh sách hồ sơ xác minh học vụ -->
    <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm p-5 sm:p-6 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200 dark:border-slate-800">
            <div>
                <h2 class="text-lg sm:text-xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Hồ sơ cần hỗ trợ &amp; xác minh quyền lợi học vụ</h2>
                <p class="text-xs sm:text-sm font-normal text-slate-500 dark:text-slate-400 mt-1 mb-0">
                    Nguyên tắc kiểm soát xung đột lợi ích: Giảng viên bị phản ánh được bảo đảm quyền giải trình nhưng tuyệt đối không được phân công tự thụ lý hay tự duyệt kết luận.
                </p>
            </div>
            <span class="px-3 py-1 rounded-md text-xs font-medium bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 shrink-0 tabular-nums">
                <?= count($supportCases) ?> hồ sơ ghi nhận
            </span>
        </div>

        <?php if (empty($supportCases)): ?>
            <div class="p-10 text-center rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-dashed border-slate-200 dark:border-slate-700">
                <div class="w-14 h-14 bg-white dark:bg-slate-900 rounded-xl flex items-center justify-center mx-auto mb-3 shadow-sm text-slate-400 border border-slate-200 dark:border-slate-800">
                    <span class="material-symbols-outlined text-3xl">support_agent</span>
                </div>
                <p class="text-slate-700 dark:text-slate-200 font-semibold text-sm mb-1">Hiện chưa có hồ sơ yêu cầu can thiệp học vụ nào</p>
                <p class="text-slate-500 text-xs m-0">Tất cả quá trình hướng dẫn đang diễn ra thuận lợi theo đúng quy định.</p>
            </div>
        <?php else: ?>
            <div class="space-y-5" id="caseListContainer">
                <?php foreach ($supportCases as $sc): ?>
                    <?php
                    $status = (string)($sc['status'] ?? 'SUBMITTED');
                    $reportedLecturerId = (int)($sc['reported_subject_id'] ?? 0);
                    $isResolved = ($status === 'RESOLVED');
                    ?>
                    <article class="case-card p-5 sm:p-6 rounded-xl border border-slate-200 dark:border-slate-800 <?= $isResolved ? 'bg-slate-50/60 dark:bg-slate-800/30' : 'bg-white dark:bg-slate-900' ?> shadow-sm space-y-5" data-status="<?= $isResolved ? 'resolved' : 'pending' ?>">
                        <!-- Top Header Row -->
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <span class="px-2.5 py-1 rounded-md bg-slate-900 text-white text-xs font-mono font-medium">
                                    <?= htmlspecialchars((string)($sc['case_code'] ?? '')) ?>
                                </span>
                                <span class="px-2.5 py-1 rounded-md bg-blue-50 text-primary border border-blue-200 text-xs font-medium">
                                    <?= htmlspecialchars((string)($sc['work_type_label'] ?? '')) ?>
                                </span>
                                <h3 class="text-base font-semibold text-slate-900 dark:text-white m-0">
                                    <?= htmlspecialchars((string)($sc['issue_label'] ?? '')) ?>
                                </h3>
                            </div>
                            <span class="px-2.5 py-1 rounded-md text-xs font-medium border <?= $isResolved ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : ($status === 'APPEALED' ? 'bg-blue-50 text-primary border-blue-200' : 'bg-amber-50 text-amber-700 border-amber-200') ?>">
                                <?= htmlspecialchars((string)($sc['status_label'] ?? $status)) ?>
                            </span>
                        </div>

                        <!-- 3-Column Dossier Information Box -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-800">
                            <div>
                                <span class="text-xs font-medium text-slate-500 block mb-1">Sinh viên gửi yêu cầu</span>
                                <p class="text-sm font-semibold text-slate-900 dark:text-white mb-0.5"><?= htmlspecialchars((string)($sc['student_name'] ?? '')) ?></p>
                                <p class="text-xs font-mono text-slate-500 mb-0">MSSV: <?= htmlspecialchars((string)($sc['student_code'] ?? '')) ?></p>
                                <?php if (!empty($sc['confidential_identity'])): ?>
                                    <span class="inline-flex items-center gap-1 mt-1.5 px-2 py-0.5 rounded-md bg-blue-50 text-primary font-medium text-xs border border-blue-200">
                                        <span class="material-symbols-outlined text-[13px]">lock</span>
                                        Bảo mật danh tính
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div>
                                <span class="text-xs font-medium text-slate-500 block mb-1">Giảng viên hướng dẫn liên quan</span>
                                <p class="text-sm font-semibold text-slate-900 dark:text-white mb-0.5"><?= htmlspecialchars((string)($sc['reported_subject_name'] ?? '')) ?></p>
                                <p class="text-xs font-normal text-slate-600 dark:text-slate-300 line-clamp-1 mb-0" title="<?= htmlspecialchars((string)($sc['topic_title'] ?? '')) ?>">Đề tài: <?= htmlspecialchars((string)($sc['topic_title'] ?? '')) ?></p>
                            </div>
                            <div>
                                <span class="text-xs font-medium text-slate-500 block mb-1">Cán bộ thụ lý độc lập</span>
                                <p class="text-sm font-semibold text-slate-900 dark:text-white mb-0.5">
                                    <?= !empty($sc['handler_name']) ? htmlspecialchars((string)$sc['handler_name']) : 'Chưa phân công' ?>
                                </p>
                                <p class="text-xs font-mono text-slate-400 mb-0">Gửi lúc: <?= htmlspecialchars((string)($sc['submitted_at'] ?? '')) ?></p>
                            </div>
                        </div>

                        <!-- Two-way Fair Verification Grid -->
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                            <!-- Student Content -->
                            <div class="p-4 sm:p-5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 space-y-3">
                                <div class="flex items-center gap-2 text-slate-900 dark:text-white">
                                    <span class="material-symbols-outlined text-primary text-[18px]" aria-hidden="true">person</span>
                                    <h4 class="text-xs font-semibold m-0">Nội dung phản ánh &amp; bằng chứng từ sinh viên</h4>
                                </div>
                                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed font-normal mb-0"><?= nl2br(htmlspecialchars((string)($sc['description'] ?? ''))) ?></p>
                                <?php if (!empty($sc['evidence']['summary'])): ?>
                                    <div class="p-3 rounded-lg bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs space-y-1">
                                        <strong class="text-slate-900 dark:text-white">Minh chứng đính kèm:</strong>
                                        <p class="text-slate-600 dark:text-slate-300 mb-0"><?= nl2br(htmlspecialchars((string)$sc['evidence']['summary'])) ?></p>
                                        <?php if (!empty($sc['evidence']['reference'])): ?>
                                            <p class="text-primary text-xs font-medium mb-0">Tham chiếu: <?= htmlspecialchars((string)$sc['evidence']['reference']) ?></p>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Lecturer Content -->
                            <div class="p-4 sm:p-5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 space-y-3">
                                <div class="flex items-center gap-2 text-slate-900 dark:text-white">
                                    <span class="material-symbols-outlined text-primary text-[18px]" aria-hidden="true">badge</span>
                                    <h4 class="text-xs font-semibold m-0">Giải trình &amp; lịch sử hướng dẫn từ giảng viên</h4>
                                </div>
                                <?php if (!empty($sc['lecturer_explanation']['explanation'])): ?>
                                    <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed font-normal mb-0"><?= nl2br(htmlspecialchars((string)$sc['lecturer_explanation']['explanation'])) ?></p>
                                    <?php if (!empty($sc['lecturer_explanation']['evidence_note'])): ?>
                                        <p class="text-slate-500 text-xs mb-0"><strong>Minh chứng của GV:</strong> <?= htmlspecialchars((string)$sc['lecturer_explanation']['evidence_note']) ?></p>
                                    <?php endif; ?>
                                    <p class="text-xs font-mono text-slate-400 mb-0">Gửi lúc: <?= htmlspecialchars((string)($sc['lecturer_explanation']['responded_at'] ?? '')) ?></p>
                                <?php else: ?>
                                    <div class="p-4 text-center text-slate-400 text-xs sm:text-sm">
                                        Giảng viên chưa gửi thông tin giải trình cho hồ sơ này.
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Appeal if present -->
                        <?php if (!empty($sc['appeal']['appeal_reason'])): ?>
                            <div class="p-4 rounded-xl bg-blue-50/60 border border-blue-200 text-xs space-y-1.5">
                                <strong class="text-slate-900 font-semibold block">Yêu cầu xem xét lại từ sinh viên (<?= htmlspecialchars((string)($sc['appeal']['appealed_at'] ?? '')) ?>):</strong>
                                <p class="text-slate-700 leading-relaxed font-normal text-xs sm:text-sm mb-0"><?= nl2br(htmlspecialchars((string)$sc['appeal']['appeal_reason'])) ?></p>
                            </div>
                        <?php endif; ?>

                        <!-- Resolution conclusion -->
                        <?php if (!empty($sc['resolution'])): ?>
                            <div class="p-4 sm:p-5 rounded-xl bg-emerald-50 border border-emerald-200 text-xs space-y-1.5">
                                <p class="font-semibold text-emerald-950 text-xs flex items-center gap-2 m-0">
                                    <span class="material-symbols-outlined text-[18px]">verified</span>
                                    Kết luận &amp; quyết định hỗ trợ chính thức (Cán bộ xử lý: <?= htmlspecialchars((string)($sc['resolution']['resolved_by_name'] ?? '')) ?> &bull; <?= htmlspecialchars((string)($sc['resolution']['resolved_at'] ?? '')) ?>)
                                </p>
                                <p class="text-emerald-900 font-medium text-xs sm:text-sm mb-0">Biện pháp: <?= htmlspecialchars((string)($sc['resolution']['action_taken'] ?? '')) ?></p>
                                <p class="text-emerald-900 leading-relaxed font-normal text-xs sm:text-sm mb-0"><?= nl2br(htmlspecialchars((string)$sc['resolution']['decision_summary'] ?? '')) ?></p>
                            </div>
                        <?php endif; ?>

                        <!-- Management Actions: Form Grid -->
                        <?php $cid = (int)$sc['record_id']; ?>
                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 pt-4 border-t border-slate-200 dark:border-slate-800">
                            <!-- Form 1: Assign Independent Handler -->
                            <form method="post" action="support-cases.php" class="lg:col-span-5 p-4 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-800 flex flex-col justify-between space-y-3">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                <input type="hidden" name="action" value="assign_handler">
                                <input type="hidden" name="case_record_id" value="<?= $cid ?>">
                                <div>
                                    <label for="handler-select-<?= $cid ?>" class="block text-xs font-medium text-slate-700 dark:text-slate-200 mb-1.5">
                                        Phân công cán bộ thụ lý độc lập
                                    </label>
                                    <select id="handler-select-<?= $cid ?>" name="handler_id" required class="w-full px-3.5 py-2 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-medium bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary">
                                        <option value="">-- Chọn cán bộ xử lý độc lập --</option>
                                        <?php foreach ($handlers as $h): ?>
                                            <?php $isConflicted = ((int)$h['id'] === $reportedLecturerId); ?>
                                            <option value="<?= (int)$h['id'] ?>" <?= ((int)($sc['handler_id'] ?? 0) === (int)$h['id']) ? 'selected' : '' ?> <?= $isConflicted ? 'disabled' : '' ?>>
                                                <?= htmlspecialchars((string)$h['full_name']) ?> (<?= strtoupper((string)$h['role']) ?>)<?= $isConflicted ? ' — [Xung đột: GV liên quan]' : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <label for="req-explain-<?= $cid ?>" class="flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-200 cursor-pointer">
                                    <input id="req-explain-<?= $cid ?>" type="checkbox" name="request_lecturer_explanation" value="1" checked class="w-4 h-4 rounded border-slate-300 text-primary">
                                    <span>Yêu cầu GVHD giải trình</span>
                                </label>
                                <button type="submit" class="min-h-[2.5rem] px-4 py-2 bg-slate-900 hover:bg-primary text-white rounded-lg text-xs font-medium transition-colors self-start shadow-sm border-none outline-none cursor-pointer">
                                    Cập nhật người thụ lý
                                </button>
                            </form>

                            <!-- Form 2: Resolve Case -->
                            <form method="post" action="support-cases.php" class="lg:col-span-7 p-4 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-800 space-y-3">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                <input type="hidden" name="action" value="resolve_case">
                                <input type="hidden" name="case_record_id" value="<?= $cid ?>">
                                <label for="action-taken-<?= $cid ?>" class="block text-xs font-medium text-slate-700 dark:text-slate-200">
                                    Ban hành quyết định hỗ trợ &amp; kết luận xác minh
                                </label>
                                <select id="action-taken-<?= $cid ?>" name="action_taken" class="w-full px-3.5 py-2 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-medium bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary">
                                    <option value="Hỗ trợ kết nối lại và thống nhất lịch hướng dẫn định kỳ">Hỗ trợ kết nối lại và thống nhất lịch hướng dẫn định kỳ</option>
                                    <option value="Gia hạn mốc tiến độ do nguyên nhân khách quan từ quá trình hướng dẫn">Gia hạn mốc tiến độ do nguyên nhân khách quan từ quá trình hướng dẫn</option>
                                    <option value="Bổ sung giảng viên đồng hướng dẫn / Điều phối lại phân công hướng dẫn">Bổ sung giảng viên đồng hướng dẫn / Điều phối lại phân công hướng dẫn</option>
                                    <option value="Ghi nhận giải trình hợp lệ của giảng viên và hướng dẫn sinh viên tiếp tục lộ trình">Ghi nhận giải trình hợp lệ của giảng viên và hướng dẫn sinh viên tiếp tục lộ trình</option>
                                </select>
                                <label for="decision-summary-<?= $cid ?>" class="sr-only">Kết luận xác minh khách quan</label>
                                <textarea id="decision-summary-<?= $cid ?>" name="decision_summary" rows="2" required placeholder="Nhập kết luận xác minh khách quan căn cứ trên chứng cứ của sinh viên và giải trình của giảng viên..." class="w-full p-3 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-normal text-slate-800 dark:text-slate-100 outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary leading-relaxed"></textarea>
                                <button type="submit" class="min-h-[2.5rem] px-4 py-2 bg-primary hover:bg-blue-700 text-white rounded-lg text-xs font-medium transition-colors shadow-sm border-none outline-none cursor-pointer">
                                    Ban hành quyết định &amp; gửi phản hồi
                                </button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function filterCases(status, btn) {
    document.querySelectorAll('.case-filter-btn').forEach(b => {
        b.className = "case-filter-btn text-xs font-medium text-slate-500 hover:text-slate-800 px-3.5 py-2 rounded-lg transition-colors border-none bg-transparent outline-none whitespace-nowrap cursor-pointer";
    });
    btn.className = "case-filter-btn text-xs font-semibold text-primary bg-white dark:bg-slate-800 px-3.5 py-2 rounded-lg shadow-sm transition-colors border-none outline-none whitespace-nowrap cursor-pointer";

    const cards = document.querySelectorAll('.case-card');
    cards.forEach(card => {
        const cStatus = card.dataset.status;
        if (status === 'all') {
            card.style.display = '';
        } else if (status === 'pending') {
            card.style.display = (cStatus === 'pending') ? '' : 'none';
        } else if (status === 'resolved') {
            card.style.display = (cStatus === 'resolved') ? '' : 'none';
        }
    });
}

document.getElementById('caseSearchInput').oninput = (e) => {
    const q = e.target.value.toLowerCase();
    document.querySelectorAll('.case-card').forEach(card => {
        card.style.display = card.innerText.toLowerCase().includes(q) ? '' : 'none';
    });
};
</script>

<style>
    .animate-entrance { animation: entrance 0.18s cubic-bezier(0.22, 1, 0.36, 1) forwards; }
    @keyframes entrance { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
    .no-scrollbar::-webkit-scrollbar { display: none; }
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>
