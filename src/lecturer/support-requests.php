<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';

use SmartThesis\Modules\SupervisionSupport\Presentation\SupervisionSupportBridge;
use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

checkRole('lecturer');

$lecturerId = (int)currentUser();
$repo = SupervisionSupportBridge::repository();
$flashSuccess = null;
$flashError = null;

$csrfToken = CsrfManager::generateToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        if (file_exists(__DIR__ . '/../includes/error_page.php')) {
            require_once __DIR__ . '/../includes/error_page.php';
            render_error_page(403, 'Phiên làm việc không hợp lệ', 'Lỗi bảo mật: Phiên làm việc không hợp lệ. Vui lòng tải lại trang.', 'support-requests.php');
        }
        http_response_code(403);
        exit;
    }
    $action = trim((string)($_POST['action'] ?? ''));

    try {
        if ($action === 'reply_contact_request') {
            $recordId = (int)($_POST['record_id'] ?? 0);
            $replyMessage = trim((string)($_POST['reply_message'] ?? ''));
            $repo->replyToContactRequest($recordId, $lecturerId, 'lecturer', $replyMessage);
            $flashSuccess = 'Đã gửi phản hồi cho sinh viên thành công.';
        } elseif ($action === 'submit_case_explanation') {
            $caseRecordId = (int)($_POST['case_record_id'] ?? 0);
            $explanation = trim((string)($_POST['explanation'] ?? ''));
            $evidenceNote = trim((string)($_POST['evidence_note'] ?? ''));
            $repo->submitLecturerExplanation($caseRecordId, $lecturerId, $explanation, $evidenceNote);
            $flashSuccess = 'Đã gửi giải trình học vụ. Cán bộ quản lý sẽ xem xét cùng với hồ sơ phản ánh.';
        }
    } catch (\Throwable $e) {
        $flashError = $e->getMessage();
    }
}

$records = SupervisionSupportBridge::lecturerRecords($lecturerId);
$contactRequests = $records['contact_requests'] ?? [];
$supportCases = $records['support_cases'] ?? [];

$pendingContacts = 0;
$overdueContacts = 0;
$respondedContacts = 0;
foreach ($contactRequests as $c) {
    $st = (string)($c['status'] ?? '');
    if ($st === 'PENDING_RESPONSE') {
        $pendingContacts++;
        if (!empty($c['is_overdue'])) {
            $overdueContacts++;
        }
    } else {
        $respondedContacts++;
    }
}

$totalContacts = count($contactRequests);
$slaComplianceRate = $totalContacts > 0
    ? round((($totalContacts - $overdueContacts) / $totalContacts) * 100, 1)
    : 100.0;

$page_title = 'Yêu cầu Liên hệ & Giải trình Hướng dẫn | Smart-Thesis';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">
    <!-- Header -->
    <header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 border-b border-slate-200 dark:border-slate-800 pb-5">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-medium text-blue-700 dark:text-blue-400 mb-1.5">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">support_agent</span>
                Cổng giảng viên · Hỗ trợ học vụ và quyền giải trình
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">
                Nhật ký liên hệ và quyền giải trình hướng dẫn
            </h1>
            <p class="text-slate-600 dark:text-slate-400 mt-1 font-normal text-sm max-w-3xl leading-relaxed mb-0">
                Tiếp nhận câu hỏi từ sinh viên theo chuẩn SLA 3 ngày làm việc (bỏ qua T7/CN), bảo đảm quyền giải trình khách quan hai chiều và minh bạch hồ sơ học vụ trước Hội đồng Khoa.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="<?= BASE_URL ?>/lecturer/dashboard.php" class="min-h-[2.5rem] px-4 py-2 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-medium rounded-lg hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors flex items-center gap-2 text-xs shadow-sm no-underline">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">dashboard</span> Bảng điều khiển
            </a>
            <button type="button" onclick="window.location.reload()" class="min-h-[2.5rem] px-4 py-2 bg-slate-900 dark:bg-slate-800 text-white font-medium rounded-lg hover:bg-blue-700 transition-colors flex items-center gap-2 text-xs shadow-sm cursor-pointer border border-slate-800 dark:border-slate-700">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">refresh</span> Làm mới dữ liệu
            </button>
        </div>
    </header>

    <!-- KPI Grid -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="st-kpi-card bg-slate-900 text-white p-5 rounded-xl shadow-sm border border-slate-800" data-kpi-card>
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-400">Chỉ số trách nhiệm SLA</span>
                    <span class="material-symbols-outlined text-blue-400 text-xl" aria-hidden="true">verified</span>
                </div>
                <div>
                    <div class="text-3xl font-semibold tracking-tight text-white font-headline tabular-nums">
                        <?= number_format($slaComplianceRate, 1) ?>%
                    </div>
                    <p class="text-xs text-slate-400 font-normal mt-1">Tỷ lệ tuân thủ hạn phản hồi SLA</p>
                </div>
                <div class="w-full bg-slate-800 rounded-full h-1.5 overflow-hidden">
                    <div class="bg-blue-600 h-1.5 rounded-full transition-colors" style="width: <?= min(100, max(5, $slaComplianceRate)) ?>%"></div>
                </div>
                <div class="flex items-center gap-2 text-xs font-normal text-slate-400 pt-0.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-400" aria-hidden="true"></span>
                    <span>Chuẩn 3 ngày làm việc (không tính T7/CN)</span>
                </div>
            </div>
        </div>

        <div class="st-kpi-card bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm" data-kpi-card>
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 rounded-lg flex items-center justify-center border border-blue-200 dark:border-slate-700">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">mark_chat_unread</span>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Cần phản hồi</p>
                    <p class="text-xs text-slate-400">Trong hạn cam kết</p>
                </div>
            </div>
            <p class="text-3xl font-semibold text-slate-900 dark:text-white tabular-nums"><?= $pendingContacts ?></p>
            <div class="mt-2.5 flex items-center gap-1.5 text-xs text-blue-700 dark:text-blue-400 font-medium">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">schedule</span>
                <span>Hẹn phản hồi trước hạn</span>
            </div>
        </div>

        <div class="st-kpi-card bg-white dark:bg-slate-900 p-5 rounded-xl border border-rose-200 dark:border-rose-800 shadow-sm" data-kpi-card>
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 rounded-lg flex items-center justify-center border border-rose-200 dark:border-rose-800">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">alarm</span>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Quá hạn 3 ngày</p>
                    <p class="text-xs text-slate-400">Cần xử lý khẩn</p>
                </div>
            </div>
            <p class="text-3xl font-semibold text-rose-600 dark:text-rose-400 tabular-nums"><?= $overdueContacts ?></p>
            <div class="mt-2.5 flex items-center gap-1.5 text-xs text-rose-600 dark:text-rose-400 font-medium">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">warning</span>
                <span><?= $overdueContacts > 0 ? 'Nguy cơ báo cáo Hội đồng Khoa' : 'Không có yêu cầu quá hạn' ?></span>
            </div>
        </div>

        <div class="st-kpi-card bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm" data-kpi-card>
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 rounded-lg flex items-center justify-center border border-amber-200 dark:border-amber-800">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">balance</span>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Hồ sơ giải trình</p>
                    <p class="text-xs text-slate-400">Quyền giải trình</p>
                </div>
            </div>
            <p class="text-3xl font-semibold text-slate-900 dark:text-white tabular-nums"><?= count($supportCases) ?></p>
            <div class="mt-2.5 flex items-center gap-1.5 text-xs text-amber-700 dark:text-amber-400 font-medium">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">gavel</span>
                <span>Xác minh độc lập · COI Guard</span>
            </div>
        </div>
    </div>

    <!-- Two-Way Fairness Banner -->
    <div class="bg-blue-50 dark:bg-slate-900 border border-blue-200 dark:border-slate-800 rounded-xl p-5 shadow-sm flex items-start gap-4">
        <div class="w-10 h-10 rounded-lg bg-white dark:bg-slate-800 border border-blue-200 dark:border-slate-700 text-blue-700 dark:text-blue-400 flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">balance</span>
        </div>
        <div class="text-xs text-slate-700 dark:text-slate-300 leading-relaxed">
            <h3 class="text-sm font-semibold text-slate-900 dark:text-white mb-1 font-headline flex flex-wrap items-center gap-2">
                Nguyên tắc xác minh hai chiều và quyền giải trình hướng dẫn
                <span class="px-2 py-0.5 rounded-md text-xs font-medium bg-white dark:bg-slate-800 border border-blue-200 dark:border-slate-700 text-blue-700 dark:text-blue-400">
                    Quy chế học vụ
                </span>
            </h3>
            <p class="text-pretty m-0">
                Việc sinh viên gửi yêu cầu hỗ trợ học vụ không đồng nghĩa giảng viên đã vi phạm. Hệ thống bảo đảm quyền giải trình độc lập của Giảng viên hướng dẫn kèm theo nhật ký trao đổi và lịch sử nhận xét tiến độ. Mọi hồ sơ chuyển lên Hội đồng Khoa đều được cán bộ thụ lý độc lập (COI Guard) xem xét khách quan trước khi ban hành phương án hỗ trợ.
            </p>
        </div>
    </div>

    <!-- Alert Notifications -->
    <?php if ($flashSuccess): ?>
        <div class="bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-400 rounded-lg p-4 flex items-center gap-3 shadow-sm">
            <span class="material-symbols-outlined text-emerald-600 text-xl shrink-0" aria-hidden="true">check_circle</span>
            <span class="font-medium text-sm leading-relaxed"><?= htmlspecialchars($flashSuccess) ?></span>
        </div>
    <?php endif; ?>

    <?php if ($flashError): ?>
        <div class="bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-400 rounded-lg p-4 flex items-center gap-3 shadow-sm">
            <span class="material-symbols-outlined text-rose-600 text-xl shrink-0" aria-hidden="true">error</span>
            <span class="font-medium text-sm leading-relaxed"><?= htmlspecialchars($flashError) ?></span>
        </div>
    <?php endif; ?>

    <!-- Sticky Filter Toolbar -->
    <div class="sticky top-[4.75rem] lg:top-[5.25rem] z-20 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-3.5 rounded-xl shadow-sm flex flex-wrap items-center justify-between gap-3 min-w-0">
        <!-- Segmented Filter Tabs -->
        <div class="flex items-center gap-1.5 p-1 bg-slate-100 dark:bg-slate-800 rounded-lg border border-slate-200 dark:border-slate-700 overflow-x-auto no-scrollbar w-full lg:w-auto lg:flex-1 max-w-full min-w-0">
            <button type="button" onclick="filterLecturerItems('all', this)" class="filter-btn min-h-[2.375rem] text-xs font-medium text-blue-700 dark:text-blue-400 bg-white dark:bg-slate-900 px-3.5 py-1.5 rounded-lg shadow-sm border border-slate-200 dark:border-slate-700 transition-colors whitespace-nowrap shrink-0 outline-none cursor-pointer">
                Tất cả (<?= count($contactRequests) + count($supportCases) ?>)
            </button>
            <button type="button" onclick="filterLecturerItems('pending', this)" class="filter-btn min-h-[2.375rem] text-xs font-medium text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white transition-colors py-1.5 px-3.5 rounded-lg whitespace-nowrap shrink-0 outline-none cursor-pointer bg-transparent border-none">
                Chờ phản hồi (<?= $pendingContacts ?>)
            </button>
            <button type="button" onclick="filterLecturerItems('overdue', this)" class="filter-btn min-h-[2.375rem] text-xs font-medium text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white transition-colors py-1.5 px-3.5 rounded-lg whitespace-nowrap shrink-0 outline-none cursor-pointer bg-transparent border-none">
                Quá hạn SLA (<?= $overdueContacts ?>)
            </button>
            <button type="button" onclick="filterLecturerItems('cases', this)" class="filter-btn min-h-[2.375rem] text-xs font-medium text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white transition-colors py-1.5 px-3.5 rounded-lg whitespace-nowrap shrink-0 outline-none cursor-pointer bg-transparent border-none">
                Hồ sơ giải trình (<?= count($supportCases) ?>)
            </button>
        </div>

        <!-- Search Input -->
        <div class="relative w-full lg:w-80 shrink-0 min-w-0">
            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-[18px] pointer-events-none" aria-hidden="true">search</span>
            <input type="search" id="lecturerSearchInput" aria-label="Tìm theo mã, tên sinh viên, đề tài hoặc chủ đề" onkeyup="filterLecturerItems()" oninput="filterLecturerItems()" placeholder="Tìm theo mã, tên sinh viên, đề tài hoặc chủ đề…"
                   class="w-full min-h-[2.375rem] pl-9 pr-3 py-1.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-normal text-slate-800 dark:text-slate-200 outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-colors" />
        </div>
    </div>

    <!-- Main Content: 2 Columns -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <!-- Cột Trái (7 cols): Nhật ký Yêu cầu Trao đổi từ Sinh viên -->
        <section class="xl:col-span-7 bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-6 shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-4 mb-5 gap-3">
                    <div>
                        <div class="text-xs font-medium text-blue-700 dark:text-blue-400 mb-0.5">
                            Hộp thư hướng dẫn · SLA 3 ngày
                        </div>
                        <h2 class="text-lg font-semibold text-slate-900 dark:text-white font-headline m-0">
                            Yêu cầu trao đổi từ sinh viên
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 m-0">
                            Phản hồi, nhận xét đề cương hoặc hẹn lịch làm việc định kỳ với sinh viên.
                        </p>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-md text-xs font-mono font-medium bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-slate-700 tabular-nums shrink-0">
                        <?= count($contactRequests) ?> yêu cầu
                    </span>
                </div>

                <?php if (empty($contactRequests)): ?>
                    <div class="p-10 text-center rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                        <div class="w-12 h-12 mx-auto mb-3 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 flex items-center justify-center">
                            <span class="material-symbols-outlined text-2xl" aria-hidden="true">task_alt</span>
                        </div>
                        <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Không có yêu cầu nào đang chờ</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 max-w-sm mx-auto">
                            Tất cả sinh viên đang hướng dẫn đã được hỗ trợ đầy đủ hoặc chưa gửi yêu cầu trao đổi mới.
                        </p>
                    </div>
                <?php else: ?>
                    <div class="space-y-4" id="contactRequestsContainer">
                        <?php foreach ($contactRequests as $req): ?>
                            <?php
                            $status = (string)($req['status'] ?? 'PENDING_RESPONSE');
                            $isOverdue = !empty($req['is_overdue']);
                            $searchHaystack = strtolower(
                                (string)($req['request_code'] ?? '') . ' ' .
                                (string)($req['student_name'] ?? '') . ' ' .
                                (string)($req['student_code'] ?? '') . ' ' .
                                (string)($req['topic_title'] ?? '') . ' ' .
                                (string)($req['subject'] ?? '')
                            );
                            ?>
                            <div class="contact-card p-5 rounded-xl border <?= $isOverdue ? 'border-rose-200 dark:border-rose-800 bg-rose-50/30 dark:bg-rose-950/30' : 'border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800' ?> space-y-3.5"
                                 data-type="contact"
                                 data-status="<?= $status ?>"
                                 data-overdue="<?= $isOverdue ? '1' : '0' ?>"
                                 data-search="<?= htmlspecialchars($searchHaystack) ?>">

                                <!-- Header thẻ yêu cầu -->
                                <div class="flex flex-wrap items-center justify-between gap-2.5">
                                    <div class="flex items-center gap-2.5">
                                        <span class="px-2.5 py-0.5 rounded-md bg-slate-900 text-white dark:bg-slate-700 text-xs font-mono tabular-nums font-medium">
                                            <?= htmlspecialchars((string)($req['request_code'] ?? '')) ?>
                                        </span>
                                        <div class="flex items-center gap-2">
                                            <div class="w-7 h-7 rounded-md bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-slate-700 font-semibold text-xs flex items-center justify-center">
                                                <?= htmlspecialchars(mb_substr((string)($req['student_name'] ?? 'S'), 0, 1, 'UTF-8'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                            </div>
                                            <span class="text-xs font-semibold text-slate-900 dark:text-white">
                                                <?= htmlspecialchars((string)($req['student_name'] ?? '')) ?>
                                                <span class="text-slate-500 font-mono font-normal tabular-nums">(<?= htmlspecialchars((string)($req['student_code'] ?? '')) ?>)</span>
                                            </span>
                                        </div>
                                    </div>

                                    <div>
                                        <?php if ($status === 'STUDENT_CONFIRMED'): ?>
                                            <span class="px-2.5 py-0.5 rounded-md text-xs font-medium bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800 inline-flex items-center gap-1">
                                                <span class="material-symbols-outlined text-[14px]" aria-hidden="true">check_circle</span> SV đã xác nhận hài lòng
                                            </span>
                                        <?php elseif ($status === 'RESPONDED'): ?>
                                            <span class="px-2.5 py-0.5 rounded-md text-xs font-medium bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-slate-700 inline-flex items-center gap-1">
                                                <span class="material-symbols-outlined text-[14px]" aria-hidden="true">done_all</span> Đã phản hồi
                                            </span>
                                        <?php elseif ($isOverdue): ?>
                                            <span class="px-2.5 py-0.5 rounded-md text-xs font-medium bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-400 border border-rose-200 dark:border-rose-800 inline-flex items-center gap-1">
                                                <span class="material-symbols-outlined text-[14px]" aria-hidden="true">warning</span> Quá hạn 3 ngày
                                            </span>
                                        <?php else: ?>
                                            <span class="px-2.5 py-0.5 rounded-md text-xs font-medium bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-800 inline-flex items-center gap-1 tabular-nums">
                                                <span class="material-symbols-outlined text-[14px]" aria-hidden="true">timer</span> Chờ phản hồi (Hạn: <?= !empty($req['response_due_at']) ? date('d/m/Y H:i', strtotime((string)$req['response_due_at'])) : '3 ngày' ?>)
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- Thông tin đề tài & hình thức -->
                                <div class="text-xs text-slate-600 dark:text-slate-300 bg-white dark:bg-slate-900 p-3 rounded-lg border border-slate-200 dark:border-slate-700">
                                    <div class="flex items-start gap-2">
                                        <span class="material-symbols-outlined text-slate-400 text-sm mt-0.5" aria-hidden="true">topic</span>
                                        <div class="leading-relaxed">
                                            <strong class="text-slate-900 dark:text-white font-semibold">Đề tài:</strong>
                                            <?= htmlspecialchars((string)($req['topic_title'] ?? '')) ?>
                                            <span class="inline-block ml-1 px-2 py-0.5 rounded-md text-[11px] font-medium bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
                                                <?= htmlspecialchars((string)($req['work_type_label'] ?? '')) ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Nội dung câu hỏi từ sinh viên -->
                                <div class="space-y-1">
                                    <div class="flex items-center gap-1.5 text-xs font-semibold text-slate-900 dark:text-white">
                                        <span class="material-symbols-outlined text-blue-700 dark:text-blue-400 text-sm" aria-hidden="true">chat</span>
                                        <span><?= htmlspecialchars((string)($req['subject'] ?? '')) ?></span>
                                    </div>
                                    <p class="text-xs text-slate-700 dark:text-slate-300 leading-relaxed pl-5 text-pretty">
                                        <?= nl2br(htmlspecialchars((string)($req['message'] ?? ''))) ?>
                                    </p>
                                    <p class="text-xs font-mono text-slate-400 pl-5 tabular-nums">Gửi lúc: <?= htmlspecialchars((string)($req['requested_at'] ?? '')) ?></p>
                                </div>

                                <!-- Khối phản hồi đã gửi của giảng viên (nếu có) -->
                                <?php if (!empty($req['lecturer_reply'])): ?>
                                    <div class="p-3.5 rounded-lg bg-blue-50 dark:bg-slate-900 border border-blue-200 dark:border-slate-700 text-xs space-y-1">
                                        <div class="flex items-center justify-between text-blue-700 dark:text-blue-400 font-semibold">
                                            <span class="flex items-center gap-1">
                                                <span class="material-symbols-outlined text-sm" aria-hidden="true">reply</span>
                                                Phản hồi của giảng viên:
                                            </span>
                                            <span class="text-xs font-mono text-slate-500 font-normal tabular-nums">
                                                <?= htmlspecialchars((string)($req['responded_at'] ?? '')) ?>
                                            </span>
                                        </div>
                                        <p class="text-slate-700 dark:text-slate-200 leading-relaxed text-pretty pt-0.5 m-0">
                                            <?= nl2br(htmlspecialchars((string)$req['lecturer_reply'])) ?>
                                        </p>
                                    </div>
                                <?php endif; ?>

                                <!-- Khung gửi phản hồi / cập nhật hẹn lịch -->
                                <?php if ($status !== 'STUDENT_CONFIRMED'): ?>
                                    <div class="pt-3 border-t border-slate-200 dark:border-slate-700">
                                        <button type="button" onclick="toggleReplyForm('reply-form-<?= (int)$req['record_id'] ?>')" class="text-xs font-medium text-blue-700 dark:text-blue-400 hover:underline flex items-center gap-1 mb-2 cursor-pointer bg-transparent border-none p-0">
                                            <span class="material-symbols-outlined text-sm" aria-hidden="true">edit_note</span>
                                            <span><?= empty($req['lecturer_reply']) ? 'Nhập nội dung phản hồi cho sinh viên' : 'Gửi phản hồi bổ sung / cập nhật lịch hẹn' ?></span>
                                        </button>
                                        <form id="reply-form-<?= (int)$req['record_id'] ?>" method="post" action="support-requests.php" class="space-y-3 <?= empty($req['lecturer_reply']) ? '' : 'hidden' ?>">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                            <input type="hidden" name="action" value="reply_contact_request">
                                            <input type="hidden" name="record_id" value="<?= (int)$req['record_id'] ?>">
                                            <textarea name="reply_message" aria-label="Nội dung phản hồi cho sinh viên <?= htmlspecialchars((string)($req['student_name'] ?? '')) ?>" rows="3" required placeholder="Nhập hướng dẫn chuyên môn, nhận xét đề cương hoặc hẹn thời gian gặp sinh viên..." class="w-full p-3 rounded-lg border border-slate-200 dark:border-slate-700 text-xs bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 leading-relaxed"></textarea>
                                            <div class="flex items-center justify-end gap-2">
                                                <button type="submit" class="min-h-[2.375rem] px-4 py-2 rounded-lg bg-blue-700 hover:bg-blue-600 text-white text-xs font-medium transition-colors shadow-sm flex items-center gap-1.5 border border-blue-700 cursor-pointer">
                                                    <span class="material-symbols-outlined text-sm" aria-hidden="true">send</span>
                                                    <span>Gửi phản hồi cho sinh viên</span>
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- Cột Phải (5 cols): Hồ sơ Học vụ & Quyền Giải trình -->
        <section class="xl:col-span-5 bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-6 shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-4 mb-5 gap-3">
                    <div>
                        <div class="text-xs font-medium text-amber-700 dark:text-amber-400 mb-0.5">
                            Hội đồng Khoa · Quyền giải trình
                        </div>
                        <h2 class="text-lg font-semibold text-slate-900 dark:text-white font-headline m-0">
                            Hồ sơ học vụ và giải trình
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 m-0">
                            Cung cấp minh chứng và giải trình khách quan trước khi Hội đồng ra quyết định.
                        </p>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-md text-xs font-mono font-medium bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-800 tabular-nums shrink-0">
                        <?= count($supportCases) ?> hồ sơ
                    </span>
                </div>

                <?php if (empty($supportCases)): ?>
                    <div class="p-10 text-center rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                        <div class="w-12 h-12 mx-auto mb-3 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 flex items-center justify-center">
                            <span class="material-symbols-outlined text-2xl" aria-hidden="true">verified</span>
                        </div>
                        <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Không có hồ sơ can thiệp nào</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 max-w-sm mx-auto">
                            Hiện không có trường hợp sinh viên đề nghị Khoa can thiệp học vụ liên quan đến các đề tài bạn phụ trách.
                        </p>
                    </div>
                <?php else: ?>
                    <div class="space-y-4" id="supportCasesContainer">
                        <?php foreach ($supportCases as $sc): ?>
                            <?php
                            $scStatus = (string)($sc['status'] ?? 'SUBMITTED');
                            $scConfidential = !empty($sc['confidential_identity']);
                            $scIsHandler = !empty($sc['handler_id']) && (int)$sc['handler_id'] === $lecturerId;
                            $scTopicTitle = ($scConfidential && !$scIsHandler)
                                ? '[Đề tài được ẩn do bảo mật danh tính]'
                                : (string)($sc['topic_title'] ?? '');
                            $scStudentDisplay = ($scConfidential && !$scIsHandler)
                                ? 'Sinh viên được bảo mật danh tính'
                                : (string)($sc['student_display_name'] ?? 'Sinh viên bảo mật danh tính');
                            $scSearchHaystack = strtolower(
                                (string)($sc['case_code'] ?? '') . ' ' .
                                $scTopicTitle . ' ' .
                                (string)($sc['issue_label'] ?? '') . ' ' .
                                $scStudentDisplay
                            );
                            ?>
                            <div class="case-card p-5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 space-y-3.5"
                                 data-type="case"
                                 data-status="<?= $scStatus ?>"
                                 data-search="<?= htmlspecialchars($scSearchHaystack) ?>">

                                <!-- Header Hồ sơ: Mã & Trạng thái -->
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="px-2.5 py-0.5 rounded-md bg-slate-900 text-white dark:bg-slate-700 text-xs font-mono tabular-nums font-medium">
                                        <?= htmlspecialchars((string)($sc['case_code'] ?? '')) ?>
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-md bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-800 text-xs font-medium">
                                        <?= htmlspecialchars((string)($sc['status_label'] ?? 'Đang xác minh')) ?>
                                    </span>
                                </div>

                                <!-- Cảnh báo khẩn cấp (nếu có) -->
                                <?php if (!empty($sc['urgent_bypass'])): ?>
                                    <div class="px-3 py-2 rounded-lg bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-400 text-xs flex items-center gap-2">
                                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">priority_high</span>
                                        <span>Ưu tiên khẩn cấp: <?= htmlspecialchars((string)($sc['urgent_reason_label'] ?? 'Hạn nộp sát 72h')) ?></span>
                                    </div>
                                <?php endif; ?>

                                <!-- Thông tin đề tài & người phản ánh -->
                                <div class="text-xs text-slate-600 dark:text-slate-300 bg-white dark:bg-slate-900 p-3 rounded-lg border border-slate-200 dark:border-slate-700 space-y-1">
                                    <p class="m-0">
                                        <strong class="text-slate-900 dark:text-white font-semibold">Đề tài:</strong>
                                        <?= htmlspecialchars($scTopicTitle) ?>
                                    </p>
                                    <p class="flex items-center gap-1.5 text-slate-600 dark:text-slate-300 m-0">
                                        <span class="material-symbols-outlined text-xs" aria-hidden="true">shield_person</span>
                                        <span><?= htmlspecialchars($scStudentDisplay) ?></span>
                                    </p>
                                </div>

                                <!-- Vấn đề & Nội dung phản ánh -->
                                <div class="space-y-1.5">
                                    <div class="text-xs font-semibold text-slate-900 dark:text-white flex items-center gap-1">
                                        <span class="material-symbols-outlined text-amber-600 text-sm" aria-hidden="true">report_problem</span>
                                        <span>Vấn đề: <?= htmlspecialchars((string)($sc['issue_label'] ?? '')) ?></span>
                                    </div>
                                    <div class="text-xs text-slate-700 dark:text-slate-300 bg-white dark:bg-slate-900 p-3 rounded-lg border border-slate-200 dark:border-slate-700 leading-relaxed">
                                        <?= nl2br(htmlspecialchars((string)($sc['description'] ?? ''))) ?>
                                    </div>
                                </div>

                                <!-- Minh chứng từ sinh viên (nếu có) -->
                                <?php if (!empty($sc['evidence']['summary'])): ?>
                                    <div class="text-xs text-slate-600 dark:text-slate-300 bg-white dark:bg-slate-900 p-3 rounded-lg border border-slate-200 dark:border-slate-700 space-y-0.5">
                                        <div class="font-semibold text-slate-700 dark:text-slate-200">Minh chứng đính kèm:</div>
                                        <p class="m-0"><?= htmlspecialchars((string)$sc['evidence']['summary']) ?></p>
                                        <?php if (!empty($sc['evidence']['reference'])): ?>
                                            <p class="text-slate-500 dark:text-slate-400 m-0">Mốc ảnh hưởng: <?= htmlspecialchars((string)$sc['evidence']['reference']) ?></p>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>

                                <!-- Giải trình đã nộp của Giảng viên -->
                                <?php if (!empty($sc['lecturer_explanation']['explanation'])): ?>
                                    <div class="p-3.5 rounded-lg bg-blue-50 dark:bg-slate-900 border border-blue-200 dark:border-slate-700 text-xs space-y-1.5">
                                        <div class="flex items-center justify-between text-blue-700 dark:text-blue-400 font-semibold">
                                            <span class="flex items-center gap-1">
                                                <span class="material-symbols-outlined text-sm" aria-hidden="true">verified_user</span>
                                                Giải trình của bạn đã ghi nhận:
                                            </span>
                                            <span class="text-xs font-mono text-slate-500 font-normal tabular-nums">
                                                <?= htmlspecialchars((string)($sc['lecturer_explanation']['responded_at'] ?? '')) ?>
                                            </span>
                                        </div>
                                        <p class="text-slate-800 dark:text-slate-200 leading-relaxed text-pretty m-0">
                                            <?= nl2br(htmlspecialchars((string)$sc['lecturer_explanation']['explanation'])) ?>
                                        </p>
                                        <?php if (!empty($sc['lecturer_explanation']['evidence_note'])): ?>
                                            <p class="text-xs text-slate-600 dark:text-slate-400 pt-1 border-t border-blue-200 dark:border-slate-700 m-0">
                                                <strong>Minh chứng đã dẫn:</strong> <?= htmlspecialchars((string)$sc['lecturer_explanation']['evidence_note']) ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>

                                <!-- Kết luận của Ban Chủ nhiệm Khoa (nếu đã giải quyết) -->
                                <?php if (!empty($sc['resolution']['decision_summary'])): ?>
                                    <div class="p-3.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-xs space-y-1">
                                        <strong class="text-emerald-800 dark:text-emerald-300 font-semibold flex items-center gap-1">
                                            <span class="material-symbols-outlined text-sm" aria-hidden="true">gavel</span>
                                            Kết luận chính thức của Hội đồng Khoa:
                                        </strong>
                                        <p class="text-emerald-800 dark:text-emerald-300 leading-relaxed m-0">
                                            <?= nl2br(htmlspecialchars((string)$sc['resolution']['decision_summary'])) ?>
                                        </p>
                                        <?php if (!empty($sc['resolution']['resolved_by_name'])): ?>
                                            <p class="text-xs text-emerald-700 dark:text-emerald-400 mt-1 m-0">
                                                Cán bộ ký quyết định: <?= htmlspecialchars((string)$sc['resolution']['resolved_by_name']) ?> · Ngày: <span class="font-mono tabular-nums"><?= htmlspecialchars((string)($sc['resolution']['resolved_at'] ?? '')) ?></span>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <!-- Form nộp giải trình học vụ -->
                                    <div class="pt-3 border-t border-slate-200 dark:border-slate-700">
                                        <form method="post" action="support-requests.php" class="space-y-3">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                            <input type="hidden" name="action" value="submit_case_explanation">
                                            <input type="hidden" name="case_record_id" value="<?= (int)$sc['record_id'] ?>">

                                            <label for="case-expl-<?= (int)$sc['record_id'] ?>" class="block text-xs font-medium text-slate-700 dark:text-slate-200">
                                                <?= empty($sc['lecturer_explanation']['explanation']) ? 'Nội dung giải trình của giảng viên hướng dẫn:' : 'Bổ sung nội dung giải trình:' ?>
                                            </label>
                                            <textarea id="case-expl-<?= (int)$sc['record_id'] ?>" name="explanation" rows="3" required placeholder="Trình bày quá trình hướng dẫn, các lần đã trao đổi với sinh viên hoặc các lý do khách quan..." class="w-full p-3 rounded-lg border border-slate-200 dark:border-slate-700 text-xs bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 leading-relaxed"></textarea>

                                            <label for="case-ev-<?= (int)$sc['record_id'] ?>" class="block text-xs font-medium text-slate-700 dark:text-slate-200">
                                                Minh chứng lịch sử hướng dẫn (không bắt buộc):
                                            </label>
                                            <input id="case-ev-<?= (int)$sc['record_id'] ?>" type="text" name="evidence_note" placeholder="VD: Nhận xét mốc tiến độ trên Cổng ngày 05/11, email trao đổi ngày 06/11..." class="w-full px-3.5 py-2 rounded-lg border border-slate-200 dark:border-slate-700 text-xs bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">

                                            <div class="flex items-center justify-end">
                                                <button type="submit" class="min-h-[2.375rem] px-4 py-2 rounded-lg bg-blue-700 hover:bg-blue-600 text-white text-xs font-medium transition-colors shadow-sm flex items-center gap-1.5 border border-blue-700 cursor-pointer">
                                                    <span class="material-symbols-outlined text-sm" aria-hidden="true">verified</span>
                                                    <span>Gửi giải trình và minh chứng</span>
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>

<script>
let currentTabFilter = 'all';

function toggleReplyForm(formId) {
    const f = document.getElementById(formId);
    if (f) {
        f.classList.toggle('hidden');
    }
}

function filterLecturerItems(tab = null, btn = null) {
    if (tab !== null) {
        currentTabFilter = tab;
        document.querySelectorAll('.filter-btn').forEach(b => {
            b.className = "filter-btn min-h-[38px] text-xs font-medium text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white transition-colors py-1.5 px-3.5 rounded-lg whitespace-nowrap shrink-0 outline-none cursor-pointer bg-transparent border-none";
        });
        if (btn) {
            btn.className = "filter-btn min-h-[38px] text-xs font-medium text-blue-700 dark:text-blue-400 bg-white dark:bg-slate-900 px-3.5 py-1.5 rounded-lg shadow-sm border border-slate-200 dark:border-slate-700 transition-colors whitespace-nowrap shrink-0 outline-none cursor-pointer";
        }
    }

    const keyword = (document.getElementById('lecturerSearchInput')?.value || '').toLowerCase().trim();

    // Filter contact cards
    document.querySelectorAll('.contact-card').forEach(card => {
        const status = card.getAttribute('data-status') || '';
        const isOverdue = card.getAttribute('data-overdue') === '1';
        const search = card.getAttribute('data-search') || '';

        let matchTab = true;
        if (currentTabFilter === 'pending') {
            matchTab = (status === 'PENDING_RESPONSE');
        } else if (currentTabFilter === 'overdue') {
            matchTab = isOverdue;
        } else if (currentTabFilter === 'cases') {
            matchTab = false; // Only show cases
        }

        const matchSearch = keyword === '' || search.includes(keyword);
        card.style.display = (matchTab && matchSearch) ? '' : 'none';
    });

    // Filter case cards
    document.querySelectorAll('.case-card').forEach(card => {
        const search = card.getAttribute('data-search') || '';

        let matchTab = true;
        if (currentTabFilter === 'pending' || currentTabFilter === 'overdue') {
            matchTab = false; // Case cards are not SLA contact requests
        } else if (currentTabFilter === 'cases') {
            matchTab = true;
        }

        const matchSearch = keyword === '' || search.includes(keyword);
        card.style.display = (matchTab && matchSearch) ? '' : 'none';
    });
}
</script>

<style>
.no-scrollbar::-webkit-scrollbar { display: none; }
.no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>
