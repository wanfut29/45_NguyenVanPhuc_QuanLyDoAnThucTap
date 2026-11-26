<?php
declare(strict_types=1);

require_once '../includes/auth.php';
require_once '../config/db.php';
checkRole('lecturer');

use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

$page_title = 'Duyệt Chuyển Nhóm & Đề tài | Smart-Thesis';
$lecturer_id = (int)currentUser();

// =========================================================================
// 1. XỬ LÝ POST: DUYỆT THUYÊN CHUYỂN 2 CẤP (TWO-STEP APPROVAL)
// =========================================================================
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['action'])) {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        if (file_exists(__DIR__ . '/../includes/error_page.php')) {
            require_once __DIR__ . '/../includes/error_page.php';
            render_error_page(403, 'Phiên làm việc không hợp lệ', 'Lỗi bảo mật: Token CSRF không hợp lệ hoặc đã hết hạn.', 'topic_transfer_requests.php');
        }
        http_response_code(403);
        exit;
    }

    $req_id = (int)($_POST['request_id'] ?? 0);
    $action = (string)($_POST['action'] ?? '');
    $type = (string)($_POST['type'] ?? '');

    global $conn;
    require_once '../services/NotificationService.php';

    // Lấy thông tin ngữ cảnh để gửi Notification
    $req = fetchOne("
        SELECT ttr.*, r.student_id, t_new.title as new_title, t_old.title as old_title 
        FROM topic_transfer_requests ttr
        JOIN registrations r ON ttr.registration_id = r.id
        JOIN topics t_new ON ttr.new_topic_id = t_new.id
        JOIN topics t_old ON ttr.old_topic_id = t_old.id
        WHERE ttr.id = ?
    ", [$req_id]);

    $result = \SmartThesis\Modules\Topics\Presentation\TopicBridge::approveTopicTransfer($req_id, $lecturer_id, $type, $action);

    if ($result->isSuccess()) {
        if ($type === 'leave') {
            if ($action === 'approve') {
                if ($req) {
                    NotificationService::send($req['new_lecturer_id'], 'info', 'Có Sinh viên xin gia nhập nhóm đề tài', "Bạn nhận được 1 yêu cầu chuyển đề tài từ sinh viên của giảng viên khác.", 'lecturer/topic_transfer_requests.php', true);
                }
                setFlash('success', 'Đã phê duyệt cho sinh viên rút nhóm. Đơn đã được chuyển tiếp sang Giảng viên tiếp nhận để xét duyệt bước 2.');
            } else {
                if ($req) {
                    NotificationService::send($req['student_id'], 'error', 'Từ chối yêu cầu rút nhóm', "GVHD hiện tại không đồng ý cho bạn chuyển sang nhóm khác.", 'student/transfer_topic.php', true);
                }
                setFlash('success', 'Đã từ chối yêu cầu xin rút nhóm của sinh viên.');
            }
        } elseif ($type === 'join') {
            if ($action === 'approve') {
                if ($req) {
                    NotificationService::send($req['student_id'], 'success', 'Thuyên chuyển Đề tài thành công', "Chúc mừng! GVHD mới đã đồng ý tiếp nhận bạn vào đề tài " . $req['new_title'], 'student/my-registration.php', true);
                    NotificationService::send($req['old_lecturer_id'], 'info', 'Sinh viên đã chuyển nhóm thành công', "Giảng viên tiếp nhận đã phê duyệt tiếp nhận sinh viên chuyển ra từ nhóm của bạn.", 'lecturer/topic_transfer_requests.php', false);
                }
                setFlash('success', 'Đã phê duyệt tiếp nhận sinh viên vào đề tài. Chỉ tiêu (Quota) đã được tự động tái phân bổ.');
            } else {
                if ($req) {
                    NotificationService::send($req['student_id'], 'error', 'Từ chối tiếp nhận sinh viên', "Giảng viên tiếp nhận đã từ chối yêu cầu chuyển nhóm. Bạn vẫn thuộc sự quản lý của đề tài hiện tại.", 'student/transfer_topic.php', true);
                }
                setFlash('success', 'Đã từ chối tiếp nhận sinh viên chuyển đến đề tài.');
            }
        }
    } else {
        setFlash('error', $result->getError());
    }
    
    redirect('topic_transfer_requests.php');
}

// =========================================================================
// 2. QUERY DỮ LIỆU ĐIỀU PHỐI (BƯỚC 1, BƯỚC 2 & LỊCH SỬ XỬ LÝ)
// =========================================================================

// Danh sách 1: Chờ Rút (Leave - Bước 1: Giảng viên đương nhiệm phê duyệt thả)
$leave_requests = fetchAll("
    SELECT ttr.*, u.full_name, u.username as student_code, u.department, u.class_name,
           t_old.title as old_title, t_new.title as new_title,
           u_new.full_name as new_lecturer_name, u_new.department as new_lecturer_dept
    FROM topic_transfer_requests ttr
    JOIN registrations r ON ttr.registration_id = r.id
    JOIN users u ON r.student_id = u.id
    JOIN topics t_old ON ttr.old_topic_id = t_old.id
    JOIN topics t_new ON ttr.new_topic_id = t_new.id
    JOIN users u_new ON t_new.lecturer_id = u_new.id
    WHERE ttr.old_lecturer_id = ? AND ttr.old_lecturer_status = 'pending'
    ORDER BY ttr.created_at DESC
", [$lecturer_id]);

// Danh sách 2: Chờ Gia Nhập (Join - Bước 2: Giảng viên đích đồng ý nhận)
$join_requests = fetchAll("
    SELECT ttr.*, u.full_name, u.username as student_code, u.department, u.class_name,
           t_old.title as old_title, t_new.title as new_title,
           u_old.full_name as old_lecturer_name, u_old.department as old_lecturer_dept
    FROM topic_transfer_requests ttr
    JOIN registrations r ON ttr.registration_id = r.id
    JOIN users u ON r.student_id = u.id
    JOIN topics t_old ON ttr.old_topic_id = t_old.id
    JOIN topics t_new ON ttr.new_topic_id = t_new.id
    JOIN users u_old ON t_old.lecturer_id = u_old.id
    WHERE ttr.new_lecturer_id = ? AND ttr.old_lecturer_status = 'approved' AND ttr.new_lecturer_status = 'pending'
    ORDER BY ttr.created_at DESC
", [$lecturer_id]);

// Danh sách 3: Lịch sử Điều phối Đã xử lý (Audit Provenance)
$history_requests = fetchAll("
    SELECT ttr.*, u.full_name, u.username as student_code, u.department, u.class_name,
           t_old.title as old_title, t_new.title as new_title,
           u_old.full_name as old_lecturer_name, u_new.full_name as new_lecturer_name,
           CASE 
               WHEN ttr.old_lecturer_id = ? THEN 'leave'
               ELSE 'join'
           END as my_role
    FROM topic_transfer_requests ttr
    JOIN registrations r ON ttr.registration_id = r.id
    JOIN users u ON r.student_id = u.id
    JOIN topics t_old ON ttr.old_topic_id = t_old.id
    JOIN topics t_new ON ttr.new_topic_id = t_new.id
    JOIN users u_old ON ttr.old_lecturer_id = u_old.id
    JOIN users u_new ON ttr.new_lecturer_id = u_new.id
    WHERE (ttr.old_lecturer_id = ? AND ttr.old_lecturer_status != 'pending')
       OR (ttr.new_lecturer_id = ? AND ttr.new_lecturer_status != 'pending')
    ORDER BY ttr.created_at DESC
    LIMIT 50
", [$lecturer_id, $lecturer_id, $lecturer_id]);

$totalPending = count($leave_requests) + count($join_requests);
$totalRequests = $totalPending + count($history_requests);

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0 font-sans">

    <!-- 1. CONTEXT HEADER -->
    <header class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 border-b border-slate-200 dark:border-slate-800 pb-5">
        <div class="min-w-0">
            <div class="flex items-center gap-2 mb-1.5 flex-wrap">
                <span class="inline-block w-2 h-2 rounded-full bg-blue-700 dark:bg-blue-400"></span>
                <span class="text-xs font-medium text-blue-700 dark:text-blue-400">
                    Giảng viên · Điều phối đề tài và hướng dẫn
                </span>
                <span class="text-xs px-2.5 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-medium border border-slate-200 dark:border-slate-700">
                    Quy trình 2 cấp
                </span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">
                Duyệt chuyển nhóm và đề tài
            </h1>
            <p class="text-slate-600 dark:text-slate-400 mt-1 text-sm max-w-2xl leading-relaxed mb-0">
                Quản lý luồng chuyển dịch đề tài hai chiều: xác nhận nhả nhóm từ GVHD hiện tại, phê duyệt tiếp nhận từ GVHD mới và tự động cập nhật chỉ tiêu hướng dẫn.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <button type="button" onclick="location.reload()" class="min-h-[2.5rem] px-4 py-2 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 text-xs font-medium shadow-sm hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors flex items-center gap-1.5 cursor-pointer">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">refresh</span>
                <span>Làm mới</span>
            </button>
            <a href="<?= BASE_URL ?>/lecturer/topics.php" class="min-h-[2.5rem] px-4 py-2 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-slate-700 dark:text-slate-200 font-medium text-xs transition-colors flex items-center gap-1.5 border border-slate-200 dark:border-slate-700 no-underline">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">library_books</span>
                <span>Danh mục đề tài</span>
            </a>
            <a href="<?= BASE_URL ?>/lecturer/students.php" class="min-h-[2.5rem] px-4 py-2 bg-blue-700 hover:bg-blue-600 text-white rounded-lg text-xs font-medium transition-colors shadow-sm flex items-center gap-1.5 border border-blue-700 no-underline">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">school</span>
                <span>Sinh viên hướng dẫn</span>
            </a>
        </div>
    </header>

    <!-- FLASH MESSAGES -->
    <?php if (hasFlash('success')): ?>
        <div class="bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-400 rounded-lg p-4 flex items-center gap-3 shadow-sm" role="alert">
            <span class="material-symbols-outlined text-emerald-600 text-lg" aria-hidden="true">check_circle</span>
            <span class="font-medium text-xs sm:text-sm"><?= htmlE(getFlash('success')) ?></span>
        </div>
    <?php endif; ?>

    <?php if (hasFlash('error')): ?>
        <div class="bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-400 rounded-lg p-4 flex items-center gap-3 shadow-sm" role="alert">
            <span class="material-symbols-outlined text-rose-600 text-lg" aria-hidden="true">error</span>
            <span class="font-medium text-xs sm:text-sm"><?= htmlE(getFlash('error')) ?></span>
        </div>
    <?php endif; ?>

    <!-- 2. KPI GRID -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">

        <!-- Card 1 -->
        <div class="st-kpi-card bg-slate-900 text-white rounded-xl p-5 shadow-sm border border-slate-800 flex flex-col justify-between" data-kpi-card>
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-400">Điều phối hai cấp</span>
                    <span class="w-9 h-9 rounded-lg bg-white/10 flex items-center justify-center text-blue-400 border border-white/10">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">swap_horiz</span>
                    </span>
                </div>
                <div>
                    <div class="flex items-baseline gap-2">
                        <span class="text-3xl font-semibold font-headline tracking-tight text-white tabular-nums"><?= $totalPending ?></span>
                        <span class="text-xs font-medium text-amber-300">hồ sơ chờ duyệt</span>
                    </div>
                    <p class="text-xs text-slate-400 font-normal mt-1">Yêu cầu thuyên chuyển cần Thầy/Cô phản hồi</p>
                </div>
                <div class="pt-3 border-t border-slate-800 flex items-center justify-between text-xs tabular-nums">
                    <span class="text-slate-400">Cần xử lý ngay</span>
                    <span class="px-2 py-0.5 rounded-md font-medium text-xs <?= $totalPending > 0 ? 'bg-amber-500/20 text-amber-300 border border-amber-400/30' : 'bg-slate-800 text-slate-400' ?>">
                        <?= $totalPending ?> hồ sơ
                    </span>
                </div>
            </div>
        </div>

        <!-- Card 2 -->
        <div class="st-kpi-card bg-white dark:bg-slate-900 rounded-xl p-5 border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between" data-kpi-card>
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Bước 1 · Xin rút nhóm</span>
                    <span class="w-9 h-9 rounded-lg bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 flex items-center justify-center border border-rose-200 dark:border-rose-800">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">logout</span>
                    </span>
                </div>
                <div>
                    <div class="flex items-baseline gap-2">
                        <span class="text-3xl font-semibold font-headline tracking-tight text-slate-900 dark:text-white tabular-nums"><?= count($leave_requests) ?></span>
                        <span class="text-xs font-medium text-slate-500">hồ sơ</span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-1">Sinh viên xin chuyển sang đề tài khác</p>
                </div>
            </div>
            <div class="pt-3 border-t border-slate-200 dark:border-slate-800 text-xs text-slate-500 dark:text-slate-400 flex items-center justify-between">
                <span>Trạng thái: Chờ GVHD xác nhận</span>
                <span class="font-semibold text-rose-600 dark:text-rose-400"><?= count($leave_requests) > 0 ? 'Cần thả' : 'Ổn định' ?></span>
            </div>
        </div>

        <!-- Card 3 -->
        <div class="st-kpi-card bg-white dark:bg-slate-900 rounded-xl p-5 border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between" data-kpi-card>
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Bước 2 · Xin tiếp nhận</span>
                    <span class="w-9 h-9 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 flex items-center justify-center border border-emerald-200 dark:border-emerald-800">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">login</span>
                    </span>
                </div>
                <div>
                    <div class="flex items-baseline gap-2">
                        <span class="text-3xl font-semibold font-headline tracking-tight text-slate-900 dark:text-white tabular-nums"><?= count($join_requests) ?></span>
                        <span class="text-xs font-medium text-slate-500">hồ sơ</span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-1">Đã có phê duyệt nhả từ GVHD cũ</p>
                </div>
            </div>
            <div class="pt-3 border-t border-slate-200 dark:border-slate-800 text-xs text-slate-500 dark:text-slate-400 flex items-center justify-between">
                <span>Tự động cập nhật chỉ tiêu khi nhận</span>
                <span class="font-semibold text-emerald-700 dark:text-emerald-400"><?= count($join_requests) > 0 ? 'Chờ nhận' : 'Trống' ?></span>
            </div>
        </div>

        <!-- Card 4 -->
        <div class="st-kpi-card bg-white dark:bg-slate-900 rounded-xl p-5 border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between" data-kpi-card>
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Lưu vết · Lịch sử</span>
                    <span class="w-9 h-9 rounded-lg bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 flex items-center justify-center border border-blue-200 dark:border-slate-700">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">history</span>
                    </span>
                </div>
                <div>
                    <div class="flex items-baseline gap-2">
                        <span class="text-3xl font-semibold font-headline tracking-tight text-slate-900 dark:text-white tabular-nums"><?= count($history_requests) ?></span>
                        <span class="text-xs font-medium text-slate-500">đã xử lý</span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-1">Các quyết định điều phối trước đây</p>
                </div>
            </div>
            <div class="pt-3 border-t border-slate-200 dark:border-slate-800 text-xs text-slate-500 dark:text-slate-400 flex items-center justify-between">
                <span>Bảo toàn kiểm toán học vụ</span>
                <span class="font-semibold text-slate-700 dark:text-slate-300 tabular-nums">50 gần nhất</span>
            </div>
        </div>

    </div>

    <!-- 3. STICKY TOOLBAR -->
    <div class="sticky top-[4.75rem] lg:top-[5.25rem] z-20 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-3.5 rounded-xl shadow-sm flex flex-wrap items-center justify-between gap-3 min-w-0">

        <!-- Sleek Zero-Reload Filter Tabs -->
        <div class="flex items-center gap-1.5 p-1 bg-slate-100 dark:bg-slate-800 rounded-lg border border-slate-200 dark:border-slate-700 overflow-x-auto no-scrollbar w-full xl:w-auto xl:flex-1 max-w-full min-w-0">
            <button type="button" onclick="filterTransferRequests('all', this)" data-tab="all"
               class="transfer-tab-btn min-h-[2.375rem] text-xs font-medium text-blue-700 dark:text-blue-400 bg-white dark:bg-slate-900 px-3.5 py-1.5 rounded-lg shadow-sm border border-slate-200 dark:border-slate-700 transition-colors whitespace-nowrap shrink-0 outline-none flex items-center gap-1.5 cursor-pointer">
                <span>Tất cả</span>
                <span class="text-xs opacity-75 font-mono tabular-nums">(<?= $totalRequests ?>)</span>
            </button>
            <button type="button" onclick="filterTransferRequests('leave', this)" data-tab="leave"
               class="transfer-tab-btn min-h-[2.375rem] text-xs font-medium text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white py-1.5 px-3.5 rounded-lg transition-colors whitespace-nowrap shrink-0 outline-none flex items-center gap-1.5 border-none cursor-pointer bg-transparent">
                <span>Xin rút nhóm</span>
                <span class="text-xs opacity-75 font-mono tabular-nums">(<?= count($leave_requests) ?>)</span>
            </button>
            <button type="button" onclick="filterTransferRequests('join', this)" data-tab="join"
               class="transfer-tab-btn min-h-[2.375rem] text-xs font-medium text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white py-1.5 px-3.5 rounded-lg transition-colors whitespace-nowrap shrink-0 outline-none flex items-center gap-1.5 border-none cursor-pointer bg-transparent">
                <span>Xin tiếp nhận</span>
                <span class="text-xs opacity-75 font-mono tabular-nums">(<?= count($join_requests) ?>)</span>
            </button>
            <button type="button" onclick="filterTransferRequests('history', this)" data-tab="history"
               class="transfer-tab-btn min-h-[2.375rem] text-xs font-medium text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white py-1.5 px-3.5 rounded-lg transition-colors whitespace-nowrap shrink-0 outline-none flex items-center gap-1.5 border-none cursor-pointer bg-transparent">
                <span>Lịch sử đã xử lý</span>
                <span class="text-xs opacity-75 font-mono tabular-nums">(<?= count($history_requests) ?>)</span>
            </button>
        </div>

        <!-- Real-time Search Input -->
        <div class="flex items-center gap-2 w-full xl:w-80 shrink-0 min-w-0">
            <form onsubmit="event.preventDefault(); applyTransferFilters(); return false;" class="relative flex-1 min-w-0 flex items-center gap-2">
                <div class="relative flex-1 min-w-0">
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-[18px] pointer-events-none" aria-hidden="true">search</span>
                    <input type="search" id="transferSearchInput" aria-label="Tìm theo tên sinh viên, MSSV, tên đề tài hoặc giảng viên hướng dẫn" placeholder="Tìm tên SV, MSSV, đề tài, GVHD..." oninput="applyTransferFilters()"
                           class="w-full min-h-[2.375rem] pl-9 pr-3 py-1.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-normal text-slate-800 dark:text-slate-200 outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-colors" />
                </div>
                <button type="button" onclick="clearTransferFilters()" class="w-9 h-9 rounded-lg bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-500 hover:text-rose-600 flex items-center justify-center shrink-0 transition-colors cursor-pointer" title="Xóa bộ lọc" aria-label="Xóa bộ lọc">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">close</span>
                </button>
            </form>
        </div>

    </div>

    <!-- 4. MAIN REQUEST CARDS CONTAINER -->
    <div id="transfer-cards-list" class="space-y-4">

        <!-- SECTION 1: LEAVE -->
        <?php foreach ($leave_requests as $lr): ?>
            <?php
                $searchContent = mb_strtolower(
                    ($lr['full_name'] ?? '').' '.
                    ($lr['student_code'] ?? '').' '.
                    ($lr['old_title'] ?? '').' '.
                    ($lr['new_title'] ?? '').' '.
                    ($lr['new_lecturer_name'] ?? '').' '.
                    ($lr['reason'] ?? '')
                );
                $avatarInitial = mb_substr((string)($lr['full_name'] ?? 'S'), 0, 1);
            ?>
            <div class="transfer-card relative pl-6 bg-white dark:bg-slate-900 rounded-xl p-6 border border-slate-200 dark:border-slate-800 border-l-4 border-rose-500 shadow-sm space-y-5" data-type="leave" data-search="<?= htmlspecialchars($searchContent, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">

                <!-- Card Header -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-200 dark:border-slate-800">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg bg-slate-900 dark:bg-slate-800 text-white flex items-center justify-center font-semibold text-sm uppercase shrink-0">
                            <?= htmlspecialchars($avatarInitial, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                        </div>
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <h3 class="text-base font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">
                                    <?= htmlspecialchars((string)$lr['full_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                </h3>
                                <span class="px-2 py-0.5 rounded-md text-xs font-mono tabular-nums font-medium bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                                    <?= htmlspecialchars((string)$lr['student_code'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                </span>
                                <?php if (!empty($lr['class_name'])): ?>
                                    <span class="text-xs text-slate-500 font-normal tabular-nums">
                                        · <?= htmlspecialchars((string)$lr['class_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <p class="text-xs font-mono tabular-nums text-slate-500 mt-0.5 flex items-center gap-1.5 m-0">
                                <span class="material-symbols-outlined text-[14px]" aria-hidden="true">schedule</span>
                                <span>Gửi lúc: <?= htmlspecialchars(date('H:i · d/m/Y', strtotime((string)$lr['created_at'])), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-medium bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-400 border border-rose-200 dark:border-rose-800">
                            <span class="material-symbols-outlined text-[15px]" aria-hidden="true">logout</span>
                            <span>Bước 1: Xin rút nhóm</span>
                        </span>
                    </div>
                </div>

                <!-- Two-Step Transfer Route Visualizer -->
                <div class="grid grid-cols-1 md:grid-cols-11 gap-4 items-center bg-slate-50 dark:bg-slate-800 p-4 rounded-xl border border-slate-200 dark:border-slate-700">
                    <!-- Current Topic (From) -->
                    <div class="md:col-span-5 space-y-1">
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400 flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                            Đề tài hiện tại (Nhóm của Thầy/Cô)
                        </span>
                        <p class="text-sm font-semibold text-slate-900 dark:text-slate-100 leading-snug m-0">
                            <?= htmlspecialchars((string)$lr['old_title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                        </p>
                    </div>

                    <!-- Direction Arrow Indicator -->
                    <div class="md:col-span-1 flex justify-center py-1 md:py-0">
                        <div class="w-8 h-8 rounded-lg bg-white dark:bg-slate-900 text-rose-600 flex items-center justify-center border border-slate-200 dark:border-slate-700">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
                        </div>
                    </div>

                    <!-- Target Topic (To) -->
                    <div class="md:col-span-5 space-y-1">
                        <span class="text-xs font-medium text-rose-700 dark:text-rose-400 flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-rose-600"></span>
                            Đề tài đề xuất chuyển sang
                        </span>
                        <p class="text-sm font-semibold text-slate-900 dark:text-white leading-snug m-0">
                            <?= htmlspecialchars((string)$lr['new_title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                        </p>
                        <p class="text-xs text-slate-500 dark:text-slate-400 font-medium mt-1 flex items-center gap-1 m-0">
                            <span class="material-symbols-outlined text-[14px] text-slate-400" aria-hidden="true">person</span>
                            <span>GVHD tiếp nhận: <strong class="text-slate-800 dark:text-slate-200"><?= htmlspecialchars((string)$lr['new_lecturer_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></span>
                        </p>
                    </div>
                </div>

                <!-- Reason Section -->
                <div class="space-y-1.5">
                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Lý do sinh viên trình bày:</span>
                    <div class="p-3.5 rounded-lg bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs text-slate-700 dark:text-slate-300 leading-relaxed">
                        <?= nl2br(htmlspecialchars((string)$lr['reason'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) ?>
                    </div>
                </div>

                <!-- Decision Action Form -->
                <div class="pt-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-t border-slate-200 dark:border-slate-800">
                    <p class="text-xs text-slate-500 dark:text-slate-400 m-0">
                        Sau khi Thầy/Cô đồng ý cho rút, yêu cầu sẽ chuyển tiếp sang GVHD đích để xem xét tiếp nhận bước cuối.
                    </p>

                    <form method="POST" class="flex items-center gap-2.5 w-full sm:w-auto shrink-0">
                        <?= CsrfManager::getFieldHtml() ?>
                        <input type="hidden" name="request_id" value="<?= (int)$lr['id'] ?>">
                        <input type="hidden" name="type" value="leave">

                        <button type="submit" name="action" value="reject" onclick="return confirm('Xác nhận từ chối yêu cầu rút nhóm của sinh viên này?');"
                                class="w-full sm:w-auto min-h-[2.5rem] px-4 py-2 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:bg-rose-50 hover:text-rose-700 hover:border-rose-200 text-slate-700 dark:text-slate-200 text-xs font-medium rounded-lg transition-colors shadow-sm cursor-pointer flex items-center justify-center gap-1.5">
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">close</span>
                            <span>Từ chối rút nhóm</span>
                        </button>
                        <button type="submit" name="action" value="approve" onclick="return confirm('Xác nhận phê duyệt cho sinh viên rút nhóm? Yêu cầu sẽ chuyển sang bước 2 để Giảng viên tiếp nhận xem xét.');"
                                class="w-full sm:w-auto min-h-[2.5rem] px-4 py-2 bg-blue-700 hover:bg-blue-600 text-white text-xs font-medium rounded-lg shadow-sm transition-colors cursor-pointer flex items-center justify-center gap-1.5 border border-blue-700">
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">check</span>
                            <span>Đồng ý cho rút (Chuyển bước 2)</span>
                        </button>
                    </form>
                </div>

            </div>
        <?php endforeach; ?>

        <!-- SECTION 2: JOIN -->
        <?php foreach ($join_requests as $jr): ?>
            <?php
                $searchContent = mb_strtolower(
                    ($jr['full_name'] ?? '').' '.
                    ($jr['student_code'] ?? '').' '.
                    ($jr['old_title'] ?? '').' '.
                    ($jr['new_title'] ?? '').' '.
                    ($jr['old_lecturer_name'] ?? '').' '.
                    ($jr['reason'] ?? '')
                );
                $avatarInitial = mb_substr((string)($jr['full_name'] ?? 'S'), 0, 1);
            ?>
            <div class="transfer-card relative pl-6 bg-white dark:bg-slate-900 rounded-xl p-6 border border-slate-200 dark:border-slate-800 border-l-4 border-emerald-500 shadow-sm space-y-5" data-type="join" data-search="<?= htmlspecialchars($searchContent, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">

                <!-- Card Header -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-200 dark:border-slate-800">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg bg-blue-700 text-white flex items-center justify-center font-semibold text-sm uppercase shrink-0">
                            <?= htmlspecialchars($avatarInitial, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                        </div>
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <h3 class="text-base font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">
                                    <?= htmlspecialchars((string)$jr['full_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                </h3>
                                <span class="px-2 py-0.5 rounded-md text-xs font-mono tabular-nums font-medium bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                                    <?= htmlspecialchars((string)$jr['student_code'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                </span>
                                <?php if (!empty($jr['class_name'])): ?>
                                    <span class="text-xs text-slate-500 font-normal tabular-nums">
                                        · <?= htmlspecialchars((string)$jr['class_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <p class="text-xs font-mono tabular-nums text-slate-500 mt-0.5 flex items-center gap-1.5 m-0">
                                <span class="material-symbols-outlined text-[14px]" aria-hidden="true">schedule</span>
                                <span>Gửi lúc: <?= htmlspecialchars(date('H:i · d/m/Y', strtotime((string)$jr['created_at'])), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-medium bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">
                            <span class="material-symbols-outlined text-[15px]" aria-hidden="true">login</span>
                            <span>Bước 2: Xin tiếp nhận</span>
                        </span>
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-medium text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800">
                            <span class="material-symbols-outlined text-[14px]" aria-hidden="true">verified</span>
                            <span>GV cũ đã duyệt</span>
                        </span>
                    </div>
                </div>

                <!-- Two-Step Transfer Route Visualizer -->
                <div class="grid grid-cols-1 md:grid-cols-11 gap-4 items-center bg-slate-50 dark:bg-slate-800 p-4 rounded-xl border border-slate-200 dark:border-slate-700">
                    <!-- Current Topic (From) -->
                    <div class="md:col-span-5 space-y-1">
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400 flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                            Đề tài chuyển ra
                        </span>
                        <p class="text-sm font-medium text-slate-600 dark:text-slate-300 leading-snug line-through m-0">
                            <?= htmlspecialchars((string)$jr['old_title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                        </p>
                        <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-1 m-0">
                            GVHD cũ: <?= htmlspecialchars((string)$jr['old_lecturer_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                        </p>
                    </div>

                    <!-- Direction Arrow Indicator -->
                    <div class="md:col-span-1 flex justify-center py-1 md:py-0">
                        <div class="w-8 h-8 rounded-lg bg-white dark:bg-slate-900 text-emerald-600 flex items-center justify-center border border-slate-200 dark:border-slate-700">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
                        </div>
                    </div>

                    <!-- Target Topic (To) -->
                    <div class="md:col-span-5 space-y-1">
                        <span class="text-xs font-medium text-emerald-700 dark:text-emerald-400 flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                            Đề tài tiếp nhận (Nhóm của Thầy/Cô)
                        </span>
                        <p class="text-sm font-semibold text-slate-900 dark:text-white leading-snug m-0">
                            <?= htmlspecialchars((string)$jr['new_title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                        </p>
                        <p class="text-xs text-emerald-700 dark:text-emerald-400 font-medium mt-1 m-0">
                            Sẽ tự động cập nhật chỉ tiêu khi chấp thuận
                        </p>
                    </div>
                </div>

                <!-- Reason Section -->
                <div class="space-y-1.5">
                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Lý do sinh viên trình bày:</span>
                    <div class="p-3.5 rounded-lg bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs text-slate-700 dark:text-slate-300 leading-relaxed">
                        <?= nl2br(htmlspecialchars((string)$jr['reason'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) ?>
                    </div>
                </div>

                <!-- Decision Action Form -->
                <div class="pt-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-t border-slate-200 dark:border-slate-800">
                    <p class="text-xs text-slate-500 dark:text-slate-400 m-0">
                        Thao tác chấp thuận sẽ chính thức chuyển sinh viên vào đề tài và thông báo tự động đến các bên liên quan.
                    </p>

                    <form method="POST" class="flex items-center gap-2.5 w-full sm:w-auto shrink-0">
                        <?= CsrfManager::getFieldHtml() ?>
                        <input type="hidden" name="request_id" value="<?= (int)$jr['id'] ?>">
                        <input type="hidden" name="type" value="join">

                        <button type="submit" name="action" value="reject" onclick="return confirm('Xác nhận từ chối tiếp nhận sinh viên này vào đề tài?');"
                                class="w-full sm:w-auto min-h-[2.5rem] px-4 py-2 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:bg-rose-50 hover:text-rose-700 hover:border-rose-200 text-slate-700 dark:text-slate-200 text-xs font-medium rounded-lg transition-colors shadow-sm cursor-pointer flex items-center justify-center gap-1.5">
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">close</span>
                            <span>Từ chối nhận</span>
                        </button>
                        <button type="submit" name="action" value="approve" onclick="return confirm('Xác nhận tiếp nhận sinh viên này vào đề tài do bạn hướng dẫn? Chỉ tiêu sẽ tự động phân bổ.');"
                                class="w-full sm:w-auto min-h-[2.5rem] px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-medium rounded-lg shadow-sm transition-colors cursor-pointer flex items-center justify-center gap-1.5 border border-emerald-600">
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">how_to_reg</span>
                            <span>Phê duyệt tiếp nhận</span>
                        </button>
                    </form>
                </div>

            </div>
        <?php endforeach; ?>

        <!-- SECTION 3: HISTORY -->
        <?php foreach ($history_requests as $hr): ?>
            <?php
                $searchContent = mb_strtolower(
                    ($hr['full_name'] ?? '').' '.
                    ($hr['student_code'] ?? '').' '.
                    ($hr['old_title'] ?? '').' '.
                    ($hr['new_title'] ?? '').' '.
                    ($hr['old_lecturer_name'] ?? '').' '.
                    ($hr['new_lecturer_name'] ?? '').' '.
                    ($hr['reason'] ?? '')
                );
                $avatarInitial = mb_substr((string)($hr['full_name'] ?? 'S'), 0, 1);
                $isApproved = ($hr['final_status'] === 'approved');
                $isRejected = ($hr['final_status'] === 'rejected');
                $roleLabel = ($hr['my_role'] === 'leave') ? 'Yêu cầu rút nhóm' : 'Yêu cầu tiếp nhận';
            ?>
            <div class="transfer-card relative pl-6 bg-white dark:bg-slate-900 rounded-xl p-5 border border-slate-200 dark:border-slate-800 border-l-4 <?= $isApproved ? 'border-emerald-500' : 'border-rose-500' ?> shadow-sm space-y-4" data-type="history" data-search="<?= htmlspecialchars($searchContent, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">

                <!-- Card Header -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-200 dark:border-slate-800">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 flex items-center justify-center font-semibold text-xs uppercase shrink-0 border border-slate-200 dark:border-slate-700">
                            <?= htmlspecialchars($avatarInitial, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                        </div>
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <h3 class="text-sm font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">
                                    <?= htmlspecialchars((string)$hr['full_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                </h3>
                                <span class="px-2 py-0.5 rounded-md text-xs font-mono tabular-nums font-medium bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                                    <?= htmlspecialchars((string)$hr['student_code'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                </span>
                                <span class="text-xs text-slate-500 font-normal">
                                    · Vai trò Thầy/Cô: <?= htmlspecialchars($roleLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                </span>
                            </div>
                            <p class="text-xs font-mono tabular-nums text-slate-500 mt-0.5 flex items-center gap-1.5 m-0">
                                <span class="material-symbols-outlined text-[14px]" aria-hidden="true">schedule</span>
                                <span>Thời gian gửi: <?= htmlspecialchars(date('H:i · d/m/Y', strtotime((string)$hr['created_at'])), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <?php if ($isApproved): ?>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md text-xs font-medium bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">
                                <span class="material-symbols-outlined text-[15px]" aria-hidden="true">verified</span>
                                <span>Đã phê duyệt hoàn tất</span>
                            </span>
                        <?php else: ?>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md text-xs font-medium bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-400 border border-rose-200 dark:border-rose-800">
                                <span class="material-symbols-outlined text-[15px]" aria-hidden="true">cancel</span>
                                <span>Đã từ chối</span>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Transfer Route Summary -->
                <div class="grid grid-cols-1 md:grid-cols-11 gap-3 items-center bg-slate-50 dark:bg-slate-800 p-4 rounded-xl border border-slate-200 dark:border-slate-700 text-xs">
                    <div class="md:col-span-5 space-y-0.5">
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Từ đề tài:</span>
                        <p class="font-semibold text-slate-900 dark:text-slate-200 truncate m-0" title="<?= htmlspecialchars((string)$hr['old_title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                            <?= htmlspecialchars((string)$hr['old_title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                        </p>
                        <p class="text-xs text-slate-500 dark:text-slate-400 m-0">GVHD cũ: <?= htmlspecialchars((string)$hr['old_lecturer_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                    </div>
                    <div class="md:col-span-1 flex justify-center text-slate-400">
                        <span class="material-symbols-outlined text-sm" aria-hidden="true">arrow_forward</span>
                    </div>
                    <div class="md:col-span-5 space-y-0.5">
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Sang đề tài:</span>
                        <p class="font-semibold text-slate-900 dark:text-slate-200 truncate m-0" title="<?= htmlspecialchars((string)$hr['new_title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                            <?= htmlspecialchars((string)$hr['new_title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                        </p>
                        <p class="text-xs text-slate-500 dark:text-slate-400 m-0">GVHD mới: <?= htmlspecialchars((string)$hr['new_lecturer_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                    </div>
                </div>

                <!-- Reason preview -->
                <?php if (!empty($hr['reason'])): ?>
                    <p class="text-xs text-slate-600 dark:text-slate-300 bg-slate-50 dark:bg-slate-800 p-3 rounded-lg border border-slate-200 dark:border-slate-700 m-0">
                        Lý do: <?= htmlspecialchars((string)$hr['reason'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                    </p>
                <?php endif; ?>

            </div>
        <?php endforeach; ?>

        <!-- Empty State Message when Filter has 0 items -->
        <div id="transfer-empty-state" class="hidden text-center py-12 bg-white dark:bg-slate-900 rounded-xl border border-dashed border-slate-300 dark:border-slate-700 p-8">
            <span class="material-symbols-outlined text-slate-300 dark:text-slate-600 text-4xl mb-2" aria-hidden="true">inbox</span>
            <h4 class="text-base font-semibold text-slate-900 dark:text-white">Không tìm thấy yêu cầu thuyên chuyển phù hợp</h4>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 max-w-md mx-auto">
                Hiện không có hồ sơ chuyển nhóm nào khớp với bộ lọc hoặc từ khóa tìm kiếm đang chọn.
            </p>
        </div>

        <?php if ($totalRequests === 0): ?>
            <div class="text-center py-12 bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm p-8">
                <span class="material-symbols-outlined text-slate-300 dark:text-slate-600 text-4xl mb-2" aria-hidden="true">task_alt</span>
                <h4 class="text-base font-semibold text-slate-900 dark:text-white">Không có yêu cầu thuyên chuyển nào cần xử lý</h4>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 max-w-md mx-auto">
                    Các nhóm hướng dẫn hiện tại đang duy trì ổn định. Mọi yêu cầu xin rút hoặc xin gia nhập mới từ sinh viên sẽ xuất hiện tại đây theo cơ chế Two-Step.
                </p>
            </div>
        <?php endif; ?>

    </div>

</div>

<!-- 5. JAVASCRIPT: ZERO-RELOAD TABS & REAL-TIME SEARCH CONTROLLER -->
<script>
    let currentTransferTab = 'all';

    function filterTransferRequests(tab, btn) {
        currentTransferTab = tab;

        document.querySelectorAll('.transfer-tab-btn').forEach(b => {
            b.className = "transfer-tab-btn min-h-[38px] text-xs font-medium text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white py-1.5 px-3.5 rounded-lg transition-colors whitespace-nowrap shrink-0 outline-none flex items-center gap-1.5 border-none cursor-pointer bg-transparent";
        });

        if (btn) {
            btn.className = "transfer-tab-btn min-h-[38px] text-xs font-medium text-blue-700 dark:text-blue-400 bg-white dark:bg-slate-900 px-3.5 py-1.5 rounded-lg shadow-sm border border-slate-200 dark:border-slate-700 transition-colors whitespace-nowrap shrink-0 outline-none flex items-center gap-1.5 cursor-pointer";
        }

        // 2. Lọc danh sách thẻ thời gian thực 0ms
        applyTransferFilters();

        // 3. Đồng bộ URL qua History API không tải lại trang
        const url = new URL(window.location.href);
        if (tab === 'all') {
            url.searchParams.delete('tab');
        } else {
            url.searchParams.set('tab', tab);
        }
        window.history.pushState({}, '', url.toString());
    }

    function applyTransferFilters() {
        const q = (document.getElementById('transferSearchInput')?.value || '').toLowerCase().trim();
        const cards = document.querySelectorAll('.transfer-card');
        let visibleCount = 0;

        cards.forEach(c => {
            const cardType = c.getAttribute('data-type') || '';
            const cardSearch = c.getAttribute('data-search') || '';

            const matchTab = (currentTransferTab === 'all' || cardType === currentTransferTab);
            const matchSearch = (!q || cardSearch.includes(q));

            if (matchTab && matchSearch) {
                c.classList.remove('hidden');
                visibleCount++;
            } else {
                c.classList.add('hidden');
            }
        });

        const emptyEl = document.getElementById('transfer-empty-state');
        if (emptyEl) {
            emptyEl.classList.toggle('hidden', visibleCount > 0);
        }
    }

    function clearTransferFilters() {
        const searchInput = document.getElementById('transferSearchInput');
        if (searchInput) searchInput.value = '';
        const allBtn = document.querySelector('.transfer-tab-btn[data-tab="all"]');
        if (allBtn) {
            filterTransferRequests('all', allBtn);
        } else {
            currentTransferTab = 'all';
            applyTransferFilters();
        }
    }

    // Tự động khởi tạo trạng thái theo tham số URL (History API)
    document.addEventListener('DOMContentLoaded', () => {
        const urlParams = new URLSearchParams(window.location.search);
        const initialTab = urlParams.get('tab');
        if (initialTab && ['all', 'leave', 'join', 'history'].includes(initialTab)) {
            const targetBtn = document.querySelector(`.transfer-tab-btn[data-tab="${initialTab}"]`);
            if (targetBtn) {
                filterTransferRequests(initialTab, targetBtn);
            } else {
                currentTransferTab = initialTab;
                applyTransferFilters();
            }
        }
    });
</script>

<?php include '../includes/footer.php'; ?>
