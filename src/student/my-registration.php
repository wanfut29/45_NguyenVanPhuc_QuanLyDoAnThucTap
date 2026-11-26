<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/AuditService.php';
checkRole('student');
checkDefensePhaseLock();
$student_id = currentUser();
$page_title = 'Trạng thái Khóa luận';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !\SmartThesis\Shared\Infrastructure\Security\CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
    if (file_exists(__DIR__ . '/../includes/error_page.php')) {
        require_once __DIR__ . '/../includes/error_page.php';
        render_error_page(403, 'Phiên làm việc hết hạn', 'Lỗi bảo mật: Token CSRF không hợp lệ hoặc đã hết hạn.', BASE_URL . '/student/my-registration.php');
    }
    http_response_code(403);
    exit('Lỗi bảo mật: Token CSRF không hợp lệ hoặc đã hết hạn.');
}

// 1. Xử lý ĐĂNG KÝ ĐỀ TÀI MỚI (Từ topics.php) — Migrated to RegistrationBridge [M5.3]
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['topic_id'])) {
    $topic_id = (int)$_POST['topic_id'];

    $result = \SmartThesis\Modules\Registration\Presentation\RegistrationBridge::registerTopic(
        $student_id,
        $topic_id
    );

    if ($result->isSuccess()) {
        $data         = $result->getData();
        $lecturer_id  = $data['lecturer_id'];
        $reg_id       = $data['registration_id'];
        $topic_title  = fetchOne("SELECT title FROM topics WHERE id = ?", [$topic_id])['title'] ?? '(đề tài)';

        AuditService::log('REGISTER_TOPIC', 'registrations', $reg_id, null, [
            'topic_id'    => $topic_id,
            'lecturer_id' => $lecturer_id,
        ]);

        require_once '../services/NotificationService.php';
        $student_name = $_SESSION['full_name'] ?? 'Sinh viên';
        NotificationService::send(
            $lecturer_id,
            'info',
            'Đăng ký đề tài mới',
            "Sinh viên {$student_name} đã đăng ký đề tài của bạn: '{$topic_title}'",
            'lecturer/registrations.php',
            true
        );
        setFlash('success', 'Đăng ký đề tài thành công! Vui lòng chờ Giảng viên phê duyệt.');
    } else {
        setFlash('error', $result->getMessage());
    }
    redirect('my-registration.php');
}

// 2. Lấy thông tin đơn đăng ký hiện tại theo workspace đang chọn (hỗ trợ ?reg_id= hoặc ?ws_key= có kiểm tra ownership)
$requestedRegId = isset($_GET['reg_id']) && (int)$_GET['reg_id'] > 0 ? (int)$_GET['reg_id'] : null;
$requestedWsKey = isset($_GET['ws_key']) && is_string($_GET['ws_key']) && preg_match('/^(reg|section|b2b):[0-9]+$/', trim($_GET['ws_key']))
    ? trim($_GET['ws_key'])
    : null;
$allWorkspaces = getStudentWorkspaces();
$activeWorkspace = resolveCurrentStudentWorkspace($requestedRegId, null, $requestedWsKey);
$targetRegId = $requestedRegId ?? (($activeWorkspace && !empty($activeWorkspace['registration_id'])) ? (int)$activeWorkspace['registration_id'] : 0);

$reg_data = null;
if ($targetRegId > 0 && (!$activeWorkspace || ($activeWorkspace['track_type'] ?? '') !== 'b2b' || $requestedRegId !== null)) {
    $reg_data = fetchOne("
        SELECT r.id, r.student_id, r.topic_id, r.lecturer_id, r.status,
               r.outline_status, r.outline_file, r.plagiarism_score, r.plagiarism_report, r.start_date,
               r.final_submission_status, r.grading_status, r.section_id, r.group_id, r.parent_registration_id,
               t.title, t.type, u.full_name as lecturer_name, 'internal' as source,
               NULL as application_id, NULL as b2b_internship_id,
               c.course_code, c.course_name, cs.section_code, cs.grading_mode,
               cs.supervisor_weight, cs.examiner_weight, COALESCE(cs.require_outline, 0) as require_outline,
               pg.group_code, pg.group_name
        FROM registrations r
        JOIN topics t ON r.topic_id = t.id
        JOIN users u ON r.lecturer_id = u.id
        LEFT JOIN course_sections cs ON r.section_id = cs.id
        LEFT JOIN courses c ON cs.course_id = c.id
        LEFT JOIN project_groups pg ON r.group_id = pg.id
        WHERE r.id = ? AND r.student_id = ? AND r.status != 'cancelled'
        LIMIT 1
    ", [$targetRegId, $student_id]);
}

if (!$reg_data && $activeWorkspace && ($activeWorkspace['track_type'] ?? '') === 'b2b') {
    $wsKey = (string)($activeWorkspace['workspace_key'] ?? '');
    $wsEiId = str_starts_with($wsKey, 'b2b:') ? (int)substr($wsKey, 4) : 0;
    if ($wsEiId > 0) {
        $reg_data = fetchOne("
            SELECT COALESCE(ei.registration_id, 0) as id, ei.student_id, ei.topic_id,
                   ta.lecturer_id,
                   CASE WHEN ei.status = 'ongoing' THEN 'in_progress' ELSE ei.status END as status,
                   'none' as outline_status, NULL as outline_file, 0 as plagiarism_score, NULL as plagiarism_report,
                   COALESCE(ei.start_date, DATE(ei.created_at)) as start_date,
                   'none' as final_submission_status, COALESCE(ei.grading_status, 'pending') as grading_status,
                   NULL as section_id, NULL as group_id, NULL as parent_registration_id,
                   COALESCE(et.title, CONCAT('Thực tập tại ', e.name)) as title,
                   'internship' as type,
                   COALESCE(u.full_name, e.name) as lecturer_name,
                   'b2b' as source,
                   ei.application_id as application_id,
                   ei.id as b2b_internship_id,
                   NULL as course_code, NULL as course_name, NULL as section_code, NULL as grading_mode,
                   NULL as supervisor_weight, NULL as examiner_weight, 0 as require_outline,
                   NULL as group_code, NULL as group_name
            FROM enterprise_internships ei
            JOIN enterprises e ON e.id = ei.enterprise_id
            LEFT JOIN enterprise_topics et ON ei.topic_id = et.id
            LEFT JOIN topic_applications ta ON ta.id = ei.application_id
            LEFT JOIN users u ON ta.lecturer_id = u.id
            WHERE ei.id = ? AND ei.student_id = ? AND ei.status IN ('approved', 'ongoing', 'completed')
            LIMIT 1
        ", [$wsEiId, $student_id]);
    }
    if (!$reg_data) {
        $reg_data = fetchOne("
            SELECT 0 as id, ta.student_id, ta.topic_id, ta.lecturer_id,
                   CASE WHEN ta.status = 'accepted' THEN 'approved' ELSE ta.status END as status,
                   'none' as outline_status, NULL as outline_file, 0 as plagiarism_score, NULL as plagiarism_report, ta.application_date as start_date,
                   'none' as final_submission_status, 'pending' as grading_status,
                   NULL as section_id, NULL as group_id, NULL as parent_registration_id,
                   et.title, 'internship' as type, u.full_name as lecturer_name, 'b2b' as source,
                   ta.id as application_id, NULL as b2b_internship_id,
                   NULL as course_code, NULL as course_name, NULL as section_code, NULL as grading_mode,
                   NULL as supervisor_weight, NULL as examiner_weight, 0 as require_outline,
                   NULL as group_code, NULL as group_name
            FROM topic_applications ta
            JOIN enterprise_topics et ON ta.topic_id = et.id
            JOIN users u ON ta.lecturer_id = u.id
            WHERE ta.student_id = ? AND ta.status IN ('pending', 'accepted', 'rejected')
            ORDER BY ta.id DESC LIMIT 1
        ", [$student_id]);
    }
}

if (!$reg_data && $requestedRegId === null && $requestedWsKey === null && (!$activeWorkspace || ($activeWorkspace['track_type'] ?? '') !== 'course_project')) {
    $reg_data = fetchOne("
        SELECT * FROM (
            SELECT r.id, r.student_id, r.topic_id, r.lecturer_id, r.status,
                   r.outline_status, r.outline_file, r.plagiarism_score, r.plagiarism_report, r.start_date,
                   r.final_submission_status, r.grading_status, r.section_id, r.group_id, r.parent_registration_id,
                   t.title, t.type, u.full_name as lecturer_name, 'internal' as source,
                   NULL as application_id, NULL as b2b_internship_id,
                   c.course_code, c.course_name, cs.section_code, cs.grading_mode,
                   cs.supervisor_weight, cs.examiner_weight, COALESCE(cs.require_outline, 0) as require_outline,
                   pg.group_code, pg.group_name,
                   1 as is_capstone
            FROM registrations r
            JOIN topics t ON r.topic_id = t.id
            JOIN users u ON r.lecturer_id = u.id
            LEFT JOIN course_sections cs ON r.section_id = cs.id
            LEFT JOIN courses c ON cs.course_id = c.id
            LEFT JOIN project_groups pg ON r.group_id = pg.id
            WHERE r.student_id = ? AND r.section_id IS NULL AND r.status != 'cancelled'

            UNION ALL

            SELECT 0 as id, ta.student_id, ta.topic_id, ta.lecturer_id,
                   CASE WHEN ta.status = 'accepted' THEN 'approved' ELSE ta.status END as status,
                   'none' as outline_status, NULL as outline_file, 0 as plagiarism_score, NULL as plagiarism_report, ta.application_date as start_date,
                   'none' as final_submission_status, 'pending' as grading_status,
                   NULL as section_id, NULL as group_id, NULL as parent_registration_id,
                   et.title, 'internship' as type, u.full_name as lecturer_name, 'b2b' as source,
                   ta.id as application_id, NULL as b2b_internship_id,
                   NULL as course_code, NULL as course_name, NULL as section_code, NULL as grading_mode,
                   NULL as supervisor_weight, NULL as examiner_weight, 0 as require_outline,
                   NULL as group_code, NULL as group_name,
                   1 as is_capstone
            FROM topic_applications ta
            JOIN enterprise_topics et ON ta.topic_id = et.id
            JOIN users u ON ta.lecturer_id = u.id
            WHERE ta.student_id = ?
        ) combined
        WHERE status IN ('pending', 'approved', 'rejected', 'in_progress', 'completed')
        ORDER BY is_capstone DESC, COALESCE(application_id, id) DESC LIMIT 1
    ", [$student_id, $student_id]);
}

// Khởi tạo mảng mặc định đầy đủ nhất để triệt tiêu mọi cảnh báo
$reg = [
    'id' => 0,
    'title' => 'Đề tài chưa xác định',
    'lecturer_name' => 'Chưa phân bổ GVHD',
    'status' => 'pending',
    'outline_status' => 'none',
    'type' => 'thesis',
    'source' => 'internal',
    'application_id' => null,
    'b2b_internship_id' => null,
    'start_date' => date('Y-m-d'),
    'outline_file' => null,
    'plagiarism_score' => 0,
    'plagiarism_report' => null,
    'section_id' => null,
    'group_id' => null,
    'parent_registration_id' => null,
    'course_code' => null,
    'course_name' => null,
    'section_code' => null,
    'grading_mode' => null,
    'require_outline' => 1,
    'group_code' => null,
    'group_name' => null,
    'final_submission_status' => 'none',
    'grading_status' => 'pending',
];

if ($reg_data) {
    $reg = array_merge($reg, $reg_data);
} else {
    // Nếu không tìm thấy bất kỳ đăng ký nào, ép biến về false để hiện trang Empty State
    $reg = false;
}

$groupMembers = ($reg && !empty($reg['group_id']))
    ? \SmartThesis\Modules\Registration\Presentation\RegistrationBridge::getGroupMembers((int)$reg['group_id'])
    : [];
$lineageChain = ($reg && ($reg['source'] ?? '') === 'internal' && (int)$reg['id'] > 0)
    ? \SmartThesis\Modules\Registration\Presentation\RegistrationBridge::getLineageChain((int)$reg['id'])
    : [];


// 3. Tính toán Logic Deadline
$is_locked = false;
$deadline_date = "2026-12-31";

if ($reg) {
    // Ưu tiên deadline cá nhân nếu Giáo vụ đã thiết lập gia hạn (lưu tại system_settings để bảo toàn SCHEMA-CANON-V2)
    $personalDeadlineRow = ($reg['source'] === 'internal' && (int)$reg['id'] > 0)
        ? fetchOne("SELECT setting_value FROM system_settings WHERE setting_key = ?", ['outline_deadline_reg_' . (int)$reg['id']])
        : null;
    if (!empty($personalDeadlineRow['setting_value'])) {
        $deadline_date = $personalDeadlineRow['setting_value'];
    } elseif (!empty($reg['outline_deadline'])) {
        $deadline_date = $reg['outline_deadline'];
    } else {
        $setting_key = ($reg['type'] === 'thesis') ? 'deadline_thesis' : 'deadline_internship';
        $setting = fetchOne("SELECT setting_value FROM system_settings WHERE setting_key = ?", [$setting_key]);
        if ($setting) {
            $deadline_date = $setting['setting_value'];
        }
    }

    if (time() > strtotime($deadline_date)) {
        $is_locked = true;
    }
}

$outlineReceiptIntent = null;
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $reg && !$is_locked && ($reg['source'] ?? '') === 'internal' && (int)($reg['id'] ?? 0) > 0) {
    try {
        $outlineReceiptIntent = \SmartThesis\Modules\Submission\Presentation\SubmissionBridge::issueOutlineIntent($student_id, (int)$reg['id']);
    } catch (\Throwable) {
        $outlineReceiptIntent = null;
    }
}
$isOutlineReceiptReport = false;
if ($reg && is_string($reg['plagiarism_report'] ?? null)) {
    $reportEnvelope = json_decode($reg['plagiarism_report'], true);
    if (is_array($reportEnvelope) && in_array($reportEnvelope['format'] ?? '', ['OUTLINE_RECEIPT_V1', 'MANUAL_FACULTY_INTEGRITY_CLEARED'], true)) {
        $reg['plagiarism_report'] = (string)($reportEnvelope['message'] ?? '');
        $isOutlineReceiptReport = ($reportEnvelope['format'] ?? '') === 'OUTLINE_RECEIPT_V1';
    }
}
// 4. Xử lý Nộp file Đề cương (Đã chuyển sang AJAX - api/submit_outline_ajax.php)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_outline']) && $reg && !$is_locked) {
    // Logic này hiện được xử lý bởi JavaScript bên dưới để tối ưu tốc độ và trải nghiệm AI
}

// Xử lý Gửi Đơn xin Bảo Lưu / Rút đăng ký — Migrated to RegistrationBridge [M5.3]
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'request_cancel' && $reg && ($reg['source'] ?? '') === 'internal' && (int)$reg['id'] > 0) {
    $cancel_reason = trim($_POST['cancel_reason'] ?? '');
    if (!empty($cancel_reason)) {
        $cancelResult = \SmartThesis\Modules\Registration\Presentation\RegistrationBridge::requestCancellation(
            (int)$reg['id'],
            $student_id,
            $cancel_reason
        );

        if ($cancelResult->isSuccess()) {
            $request_id = $cancelResult->getData()['cancellation_request_id'];
            AuditService::log('REQUEST_CANCEL', 'cancel_requests', $request_id, null, [
                'registration_id' => $reg['id'],
                'reason'          => $cancel_reason,
            ]);
            setFlash('success', "Đã nộp Đơn xin Bảo lưu. Vui lòng chờ Giáo vụ xác nhận.");
        } else {
            setFlash('error', $cancelResult->getMessage());
        }
        redirect('my-registration.php?reg_id=' . (int)$reg['id']);
    }
}

// Kiểm tra xem đã có đơn bảo lưu nào chưa
$pending_cancel = false;
if ($reg && ($reg['source'] ?? '') === 'internal' && (int)$reg['id'] > 0) {
    $pending_cancel = fetchOne("SELECT id FROM cancel_requests WHERE registration_id = ? AND status = 'pending'", [$reg['id']]);
}

// 5. Logic thời gian 10 tuần (70 ngày)
$days_passed = 0;
$progress_percent = 0;
$start_display = "Chưa có quyết định";
$can_defend = false;

if ($reg && $reg['outline_status'] === 'approved' && !empty($reg['start_date'])) {
    $start_dt = new DateTime($reg['start_date']);
    $today = new DateTime();
    if ($today > $start_dt) {
        $days_passed = $start_dt->diff($today)->days;
        $progress_percent = max(30, min(95, round(($days_passed / 70) * 100)));
        $can_defend = ($days_passed >= 70);
        if (in_array($reg['status'], ['graded', 'completed'])) $progress_percent = 100;
    }
    $start_display = $start_dt->format('d/m/Y');
}

// 6. Lấy thông tin thực tập doanh nghiệp B2B (C08: truy vấn enterprise_internships JOIN enterprises)
$internship = null;
if ($reg && $reg['type'] === 'internship') {
    if (!empty($reg['b2b_internship_id'])) {
        $internship = fetchOne(
            "SELECT ei.*, e.name AS enterprise_name,
                    COALESCE(NULLIF(TRIM(ei.digital_signature_hash), ''), NULLIF(TRIM(ei.digital_signature), '')) AS eval_receipt
             FROM enterprise_internships ei
             JOIN enterprises e ON e.id = ei.enterprise_id
             WHERE ei.id = ? AND ei.student_id = ?
             LIMIT 1",
            [(int)$reg['b2b_internship_id'], $student_id]
        );
    } elseif ((int)$reg['id'] > 0) {
        $internship = fetchOne(
            "SELECT ei.*, e.name AS enterprise_name,
                    COALESCE(NULLIF(TRIM(ei.digital_signature_hash), ''), NULLIF(TRIM(ei.digital_signature), '')) AS eval_receipt
             FROM enterprise_internships ei
             JOIN enterprises e ON e.id = ei.enterprise_id
             WHERE ei.registration_id = ? AND ei.student_id = ?
             ORDER BY ei.id DESC
             LIMIT 1",
            [(int)$reg['id'], $student_id]
        );
    } elseif (!empty($reg['application_id'])) {
        $internship = fetchOne(
            "SELECT ei.*, e.name AS enterprise_name,
                    COALESCE(NULLIF(TRIM(ei.digital_signature_hash), ''), NULLIF(TRIM(ei.digital_signature), '')) AS eval_receipt
             FROM enterprise_internships ei
             JOIN enterprises e ON e.id = ei.enterprise_id
             WHERE ei.application_id = ? AND ei.student_id = ?
             ORDER BY ei.id DESC
             LIMIT 1",
            [(int)$reg['application_id'], $student_id]
        );
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?php 
    $page_title = 'Trạng thái Khóa luận';
    include '../includes/student_header.php'; 
    ?>
</head>
<body class="text-slate-800 dark:text-slate-200 antialiased min-h-screen flex flex-col transition-colors duration-300">

    <?php include '../includes/student_navbar.php'; ?>

    <main class="flex-1 container mx-auto px-4 sm:px-6 py-8 pb-28 md:pb-12 max-w-[1200px]">
        
        <header class="st-page-head">
            <div class="min-w-0">
                <p class="text-xs font-medium text-blue-700 dark:text-blue-400 flex items-center gap-1.5 mb-1.5">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">account_circle</span>
                    <span>Không gian học tập</span>
                </p>
                <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight m-0">Hồ sơ đăng ký</h1>
                <p class="text-slate-500 dark:text-slate-400 mt-1.5 mb-0 text-sm font-normal">Theo dõi tiến độ, nộp bài và tương tác với giảng viên hướng dẫn.</p>
            </div>

            <div class="flex items-center gap-3 shrink-0">
                <div class="px-3.5 py-2.5 bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex items-center gap-3">
                    <div class="text-right">
                        <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400 leading-none mb-1">Cập nhật lúc</p>
                        <p class="text-xs sm:text-sm font-mono tabular-nums font-semibold text-slate-900 dark:text-white leading-none m-0"><?= date('H:i d/m/Y') ?></p>
                    </div>
                    <div class="w-9 h-9 rounded-lg bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800 flex items-center justify-center">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">sync</span>
                    </div>
                </div>
            </div>
        </header>

        <?php if (hasFlash('success')): ?>
            <div class="bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 rounded-xl p-4 flex items-center gap-3 mb-6 shadow-sm">
                <div class="w-9 h-9 rounded-lg bg-white dark:bg-slate-900 flex items-center justify-center text-emerald-600 dark:text-emerald-400">
                    <span class="material-symbols-outlined">check_circle</span>
                </div>
                <span class="font-semibold text-sm"><?= htmlE(getFlash('success')) ?></span>
            </div>
        <?php endif; ?>
        <?php if (hasFlash('warning')): ?>
            <div class="bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-300 rounded-xl p-4 flex items-center gap-3 mb-6 shadow-sm">
                <div class="w-9 h-9 rounded-lg bg-white dark:bg-slate-900 flex items-center justify-center text-amber-600 dark:text-amber-400">
                    <span class="material-symbols-outlined">warning</span>
                </div>
                <span class="font-semibold text-sm"><?= htmlE(getFlash('warning')) ?></span>
            </div>
        <?php endif; ?>
        <?php if (hasFlash('error')): ?>
            <div class="bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 rounded-xl p-4 flex items-center gap-3 mb-6 shadow-sm">
                <div class="w-9 h-9 rounded-lg bg-white dark:bg-slate-900 flex items-center justify-center text-rose-600 dark:text-rose-400">
                    <span class="material-symbols-outlined">error</span>
                </div>
                <span class="font-semibold text-sm"><?= htmlE(getFlash('error')) ?></span>
            </div>
        <?php endif; ?>

        <?php if (count($allWorkspaces) > 1): ?>
            <nav class="st-switcher mb-6" aria-label="Chuyển hồ sơ đăng ký">
                <div class="st-switcher-head">
                    <span class="text-xs font-semibold text-slate-600 dark:text-slate-300">Chuyển hồ sơ đăng ký</span>
                    <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-[11px] font-mono font-semibold text-slate-700 dark:text-slate-200 tabular-nums"><?= count($allWorkspaces) ?> hồ sơ</span>
                </div>
                <div class="st-switcher-grid">
                    <?php foreach ($allWorkspaces as $wsItem):
                        $wsKey = (string)($wsItem['workspace_key'] ?? '');
                        $wsRegId = (int)($wsItem['registration_id'] ?? 0);
                        $wsSecId = (int)($wsItem['section_id'] ?? 0);
                        $wsTrack = (string)($wsItem['track_type'] ?? 'thesis');
                        $wsIsCp = $wsTrack === 'course_project' || $wsSecId > 0;
                        $wsBadge = $wsIsCp
                            ? (!empty($wsItem['course_code']) ? (string)$wsItem['course_code'] : 'Đồ án HP')
                            : (in_array($wsTrack, ['internship', 'b2b'], true) ? 'Thực tập TN' : 'KLTN');
                        $wsLabel = (string)($wsItem['label'] ?? 'Workspace');
                        $isCurrWs = $reg && (
                            ($activeWorkspace && ($activeWorkspace['workspace_key'] ?? '') === $wsKey && $wsKey !== '')
                            || ($wsRegId > 0 && $wsRegId === (int)$reg['id'])
                        );
                        if ($wsRegId > 0) {
                            $wsHref = 'my-registration.php?reg_id=' . $wsRegId;
                        } elseif ($wsIsCp && $wsSecId > 0) {
                            $wsHref = 'course-projects.php?section_id=' . $wsSecId;
                        } elseif ($wsKey !== '') {
                            $wsHref = 'my-registration.php?ws_key=' . urlencode($wsKey);
                        } else {
                            $wsHref = 'my-registration.php';
                        }
                    ?>
                    <a href="<?= htmlE($wsHref) ?>"
                       class="st-switcher-card <?= $isCurrWs ? 'is-active' : '' ?>"
                       <?= $isCurrWs ? 'aria-current="page"' : '' ?>
                       title="<?= htmlE($wsLabel) ?>">
                        <div class="st-switcher-card-body">
                            <div class="st-switcher-card-top">
                                <span class="st-switcher-code <?= !$wsIsCp ? 'is-capstone' : '' ?>"><?= htmlE($wsBadge) ?></span>
                            </div>
                            <span class="st-switcher-title"><?= htmlE($wsLabel) ?></span>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
            </nav>
        <?php endif; ?>

        <?php if (!$reg): ?>
            <div class="st-empty-dashed p-10 text-center flex flex-col items-center justify-center">
                <div class="w-16 h-16 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 flex items-center justify-center mb-5">
                    <span class="material-symbols-outlined text-slate-400 text-[32px]" aria-hidden="true">folder_off</span>
                </div>
                <h3 class="text-lg font-semibold text-slate-900 dark:text-white mb-2 tracking-tight">Chưa có dữ liệu đăng ký</h3>
                <p class="text-slate-500 dark:text-slate-400 max-w-md mb-6 font-normal text-sm leading-relaxed">
                    <?= ($activeWorkspace && ($activeWorkspace['track_type'] ?? '') === 'course_project')
                        ? 'Bạn đã ghi danh vào lớp Đồ án Học phần này nhưng chưa đăng ký đề tài.'
                        : 'Hệ thống không tìm thấy đơn đăng ký đề tài hoặc thực tập nào của bạn trong học kỳ này.' ?>
                </p>
                <div class="flex flex-wrap justify-center gap-3">
                    <?php if ($activeWorkspace && !empty($activeWorkspace['section_id'])): ?>
                        <a href="course-projects.php?section_id=<?= (int)$activeWorkspace['section_id'] ?>" class="px-5 py-2.5 min-h-[44px] bg-blue-700 hover:bg-blue-600 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors flex items-center gap-2 no-underline">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">layers</span> Chọn đề tài lớp học phần
                        </a>
                    <?php endif; ?>
                    <a href="topics.php" class="px-5 py-2.5 min-h-[44px] bg-blue-700 hover:bg-blue-600 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors flex items-center gap-2 no-underline">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">explore</span> Khám phá đề tài
                    </a>
                </div>
            </div>
        <?php else: ?>
            <?php
                $isCourseProj = ($reg['type'] === 'course_project') || !empty($reg['section_id']);
                $regStateMeta = match ((string)($reg['status'] ?? '')) {
                    'pending' => ['label' => 'Chờ duyệt', 'dot' => 'bg-amber-500'],
                    'approved' => ['label' => 'Đã duyệt', 'dot' => 'bg-emerald-600'],
                    'in_progress' => ['label' => 'Đang thực hiện', 'dot' => 'bg-blue-600'],
                    'graded', 'completed' => ['label' => 'Hoàn thành', 'dot' => 'bg-emerald-600'],
                    'rejected' => ['label' => 'Bị từ chối', 'dot' => 'bg-rose-600'],
                    default => ['label' => 'Đang xử lý', 'dot' => 'bg-slate-400'],
                };
                $outlineOptionalStrip = $isCourseProj && ((int)($reg['require_outline'] ?? 0) === 0);
                $outlineStateMeta = ['label' => $outlineOptionalStrip ? 'Không bắt buộc' : 'Chưa nộp tệp', 'dot' => $outlineOptionalStrip ? 'bg-blue-600' : 'bg-slate-400'];
                if (in_array($reg['outline_status'], ['submitted', 'pending'], true) && !empty($reg['outline_file'])) {
                    $outlineStateMeta = ['label' => 'Đang thẩm định', 'dot' => 'bg-blue-600'];
                } elseif ($reg['outline_status'] === 'rejected') {
                    $outlineStateMeta = ['label' => 'Cần sửa đổi', 'dot' => 'bg-rose-600'];
                } elseif ($reg['outline_status'] === 'approved') {
                    $outlineStateMeta = ['label' => 'Đã chốt', 'dot' => 'bg-emerald-600'];
                }
                $defenseStateMeta = in_array((string)($reg['status'] ?? ''), ['graded', 'completed'], true)
                    ? ['label' => 'Đã nghiệm thu', 'dot' => 'bg-emerald-600']
                    : ($can_defend
                        ? ['label' => 'Đủ điều kiện', 'dot' => 'bg-emerald-600']
                        : ($days_passed > 0 ? ['label' => $days_passed . ' / 70 ngày', 'dot' => 'bg-blue-600'] : ['label' => 'Chờ kích hoạt', 'dot' => 'bg-slate-400']));
            ?>

            <!-- 4-Cell Status Summary Strip -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 mb-6" aria-label="Tóm tắt trạng thái hồ sơ đăng ký">
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl px-3.5 py-2.5 shadow-sm">
                    <div class="flex items-center gap-1.5 text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">
                        <span class="w-1.5 h-1.5 rounded-full shrink-0 <?= $regStateMeta['dot'] ?>" aria-hidden="true"></span>
                        <span>1. Đăng ký</span>
                    </div>
                    <p class="text-sm font-semibold text-slate-900 dark:text-white m-0 truncate"><?= htmlE($regStateMeta['label']) ?></p>
                </div>
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl px-3.5 py-2.5 shadow-sm">
                    <div class="flex items-center gap-1.5 text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">
                        <span class="w-1.5 h-1.5 rounded-full shrink-0 <?= $outlineStateMeta['dot'] ?>" aria-hidden="true"></span>
                        <span>2. Đề cương</span>
                    </div>
                    <p class="text-sm font-semibold text-slate-900 dark:text-white m-0 truncate"><?= htmlE($outlineStateMeta['label']) ?></p>
                </div>
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl px-3.5 py-2.5 shadow-sm">
                    <div class="flex items-center gap-1.5 text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">
                        <span class="w-1.5 h-1.5 rounded-full shrink-0 bg-blue-600" aria-hidden="true"></span>
                        <span>3. Tiến độ</span>
                    </div>
                    <p class="text-sm font-semibold font-mono tabular-nums text-slate-900 dark:text-white m-0"><?= (int)$progress_percent ?>%</p>
                </div>
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl px-3.5 py-2.5 shadow-sm">
                    <div class="flex items-center gap-1.5 text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">
                        <span class="w-1.5 h-1.5 rounded-full shrink-0 <?= $defenseStateMeta['dot'] ?>" aria-hidden="true"></span>
                        <span>4. Lộ trình</span>
                    </div>
                    <p class="text-sm font-semibold font-mono tabular-nums text-slate-900 dark:text-white m-0 truncate"><?= htmlE($defenseStateMeta['label']) ?></p>
                </div>
            </div>
            
            <!-- Hero Card: Topic/Internship Identity -->
            <?php
                $heroBadgeCls = $isCourseProj
                    ? 'bg-blue-50 dark:bg-blue-950/60 border-blue-200 dark:border-blue-800 text-blue-700 dark:text-blue-300'
                    : ($reg['type'] === 'thesis'
                        ? 'bg-blue-50 dark:bg-blue-950/60 border-blue-200 dark:border-blue-800 text-blue-700 dark:text-blue-300'
                        : 'bg-emerald-50 dark:bg-emerald-950/60 border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300');
                $heroBadgeIcon = $isCourseProj ? 'layers' : ($reg['type'] === 'thesis' ? 'history_edu' : 'corporate_fare');
                $heroBadgeLabel = $isCourseProj ? 'Đồ án Học phần' : ($reg['type'] === 'thesis' ? 'Đồ án Tốt nghiệp' : 'Thực tập Tốt nghiệp');
                $gradingModeLabel = (($reg['grading_mode'] ?? '') === 'DUAL_EXAMINER') ? '2 GV (GVHD + Vấn đáp)' : 'GVHD chấm 100%';
            ?>
            <div class="bento-card bg-white dark:bg-slate-900 rounded-xl p-6 md:p-8 shadow-sm border border-slate-200 dark:border-slate-800 relative mb-8">
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-4">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 border text-xs font-semibold rounded-md <?= $heroBadgeCls ?>">
                            <span class="material-symbols-outlined text-[15px]" aria-hidden="true"><?= $heroBadgeIcon ?></span> <?= htmlE($heroBadgeLabel) ?>
                        </span>
                        <?php if ($isCourseProj): ?>
                            <?php if (!empty($reg['course_code'])): ?>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 text-xs font-mono font-semibold rounded-md">
                                    <?= htmlE($reg['course_code'] . (!empty($reg['section_code']) ? ' · ' . $reg['section_code'] : '')) ?>
                                </span>
                            <?php endif; ?>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 text-xs font-semibold rounded-md">
                                <?= htmlE($gradingModeLabel) ?>
                            </span>
                        <?php endif; ?>
                        <?php if ($pending_cancel): ?>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-300 text-xs font-semibold rounded-md">
                                <span class="material-symbols-outlined text-[15px]" aria-hidden="true">hourglass_empty</span> Đang xin bảo lưu
                            </span>
                        <?php endif; ?>
                        <?php if ($reg['source'] === 'b2b'): ?>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800 text-blue-700 dark:text-blue-300 text-xs font-semibold rounded-md">
                                <span class="material-symbols-outlined text-[15px]" aria-hidden="true">hub</span> Doanh nghiệp liên kết
                            </span>
                        <?php endif; ?>
                    </div>

                    <h3 class="text-xl md:text-2xl font-semibold text-slate-900 dark:text-white mb-5 leading-snug max-w-4xl tracking-tight"><?= htmlE($reg['title']) ?></h3>

                    <div class="flex flex-col lg:flex-row items-start lg:items-center gap-5 border-t border-slate-100 dark:border-slate-800 pt-5">
                        <div class="flex items-center gap-3.5">
                            <div class="w-11 h-11 rounded-lg bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800 flex items-center justify-center font-semibold text-base shrink-0">
                                <?= strtoupper(substr(htmlE($reg['lecturer_name']), 0, 1)) ?>
                            </div>
                            <div>
                                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-0.5 m-0">Giảng viên hướng dẫn</p>
                                <div class="font-semibold text-slate-900 dark:text-white text-sm sm:text-base tracking-tight"><?= htmlE($reg['lecturer_name']) ?></div>
                            </div>
                        </div>

                        <div class="lg:ml-auto flex flex-wrap items-center gap-2.5">
                            <?php if ($isCourseProj && !empty($reg['section_id'])): ?>
                                <a href="course-projects.php?section_id=<?= (int)$reg['section_id'] ?>" class="px-4 py-2.5 min-h-[44px] bg-blue-700 hover:bg-blue-600 text-white rounded-lg text-xs sm:text-sm font-semibold shadow-sm transition-colors flex items-center gap-2 no-underline">
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">layers</span> Không gian lớp học phần
                                </a>
                            <?php elseif ($reg['source'] === 'internal'): ?>
                                <a href="change_topic.php" class="px-4 py-2.5 min-h-[44px] bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 rounded-lg text-xs sm:text-sm font-semibold transition-colors flex items-center gap-2 no-underline">
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">edit_square</span> Đổi tên
                                </a>

                                <?php
                                $can_transfer = false;
                                if (!empty($reg['start_date'])) {
                                    $s_dt = new DateTime($reg['start_date']);
                                    $t_dt = new DateTime();
                                    $days_since_start = ($t_dt >= $s_dt) ? $s_dt->diff($t_dt)->days : 0;
                                    $can_transfer = ($days_since_start <= 28);
                                } else {
                                    $can_transfer = true;
                                }
                                ?>

                                <?php if ($can_transfer): ?>
                                    <a href="transfer_topic.php" class="px-4 py-2.5 min-h-[44px] bg-blue-700 hover:bg-blue-600 text-white rounded-lg text-xs sm:text-sm font-semibold shadow-sm transition-colors flex items-center gap-2 no-underline">
                                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">person_add_alt</span> Chuyển giảng viên
                                    </a>
                                <?php else: ?>
                                    <div class="px-4 py-2.5 min-h-[44px] bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 border border-slate-200 dark:border-slate-700 rounded-lg text-xs sm:text-sm font-semibold flex items-center gap-2">
                                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">lock</span> Đã hết hạn đổi GV
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <?php if (!empty($groupMembers) || count($lineageChain) > 1): ?>
            <div class="grid grid-cols-1 <?= (!empty($groupMembers) && count($lineageChain) > 1) ? 'lg:grid-cols-2' : '' ?> gap-6 mb-8">
                <?php if (!empty($groupMembers)): ?>
                <div class="bento-card p-6 rounded-xl">
                    <div class="flex items-center justify-between gap-3 mb-4">
                        <div>
                            <p class="text-xs font-semibold text-blue-700 dark:text-blue-400 mb-0.5">Nhóm thực hiện đồ án</p>
                            <h5 class="text-base font-semibold text-slate-900 dark:text-white m-0">
                                <?= htmlE(trim(($reg['group_code'] ?? '') . ' — ' . ($reg['group_name'] ?? ''), ' —')) ?>
                            </h5>
                        </div>
                        <span class="px-2.5 py-1 rounded-md bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-blue-800 text-xs font-semibold"><?= count($groupMembers) ?> thành viên</span>
                    </div>
                    <div class="space-y-2.5">
                        <?php foreach ($groupMembers as $gm): ?>
                        <div class="flex items-center justify-between p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                            <div>
                                <p class="text-sm font-semibold text-slate-900 dark:text-white m-0"><?= htmlE($gm['full_name'] ?? '') ?></p>
                                <p class="text-[11px] font-mono text-slate-500 m-0"><?= htmlE($gm['username'] ?? '') ?></p>
                            </div>
                            <span class="px-2.5 py-1 rounded-md text-xs font-semibold <?= ($gm['role'] ?? '') === 'leader' ? 'bg-blue-50 text-blue-700 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-400 dark:border-blue-800' : 'bg-white text-slate-600 border border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700' ?>">
                                <?= ($gm['role'] ?? '') === 'leader' ? 'Nhóm trưởng' : 'Thành viên' ?>
                            </span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (count($lineageChain) > 1): ?>
                <div class="bento-card p-6 rounded-xl">
                    <p class="text-xs font-semibold text-emerald-700 dark:text-emerald-400 mb-1">Chuỗi kế thừa liên học kỳ</p>
                    <h5 class="text-base font-semibold text-slate-900 dark:text-white mb-4">Lịch sử phát triển đề tài</h5>
                    <div class="space-y-3">
                        <?php foreach ($lineageChain as $node):
                            $isNodeCurr = (int)$node['registration_id'] === (int)$reg['id'];
                        ?>
                        <div class="p-4 rounded-xl border <?= $isNodeCurr ? 'bg-blue-50 dark:bg-blue-950/40 border-blue-200 dark:border-blue-800' : 'bg-slate-50 dark:bg-slate-800 border-slate-200 dark:border-slate-700' ?>">
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <span class="text-xs font-mono font-semibold text-blue-700 dark:text-blue-400">
                                    <?= htmlE(($node['course_code'] ?? strtoupper((string)$node['topic_type'])) . (!empty($node['section_code']) ? ' · ' . $node['section_code'] : '')) ?>
                                </span>
                                <span class="text-xs font-medium text-slate-500 dark:text-slate-400"><?= htmlE($node['round_name'] ?? '') ?></span>
                            </div>
                            <p class="text-sm font-semibold text-slate-900 dark:text-white m-0"><?= htmlE($node['topic_title'] ?? '') ?></p>
                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mt-1 mb-0">Trạng thái: <?= htmlE((string)($node['status'] ?? '')) ?></p>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Progression & Pipeline (Bento Grid) -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                
                <!-- Stage 1: Approval -->
                <div class="bento-card p-6 rounded-xl flex flex-col relative">
                    <?php if ($reg['status'] == 'approved'): ?>
                        <div class="absolute right-4 top-4 w-9 h-9 bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 rounded-lg flex items-center justify-center">
                            <span class="material-symbols-outlined text-emerald-600 dark:text-emerald-400 text-[20px]">verified</span>
                        </div>
                    <?php endif; ?>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-2">Giai đoạn 01</p>
                    <h5 class="text-lg font-semibold text-slate-900 dark:text-white mb-6 tracking-tight">Sàng lọc và duyệt</h5>

                    <div class="mt-auto">
                        <?php if ($reg['status'] == 'pending'): ?>
                            <div class="inline-flex items-center gap-2 px-3.5 py-2 bg-amber-50 dark:bg-amber-950/50 text-amber-800 dark:text-amber-300 font-semibold text-xs rounded-lg border border-amber-200 dark:border-amber-800">
                                <span class="material-symbols-outlined text-[18px]">hourglass_empty</span> Chờ GV phê duyệt
                            </div>
                        <?php else: ?>
                            <div class="inline-flex items-center gap-2 px-3.5 py-2 bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 font-semibold text-xs rounded-lg border border-emerald-200 dark:border-emerald-800">
                                <span class="material-symbols-outlined text-[18px]">done_all</span> Đã chấp thuận
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Stage 2: Outline -->
                <?php
                $outlineOptional = $isCourseProj && ((int)($reg['require_outline'] ?? 0) === 0);
                $o_class = 'border-slate-200 dark:border-slate-800'; $o_bg = 'bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700'; $o_icon = 'hourglass_bottom'; $o_msg = $outlineOptional ? 'Không bắt buộc (tùy chọn)' : 'Chưa nộp tệp';
                if (in_array($reg['outline_status'], ['submitted', 'pending'], true) && !empty($reg['outline_file'])) {
                    $o_class = 'border-blue-200 dark:border-blue-800'; $o_bg = 'bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border-blue-200 dark:border-blue-800'; $o_icon = 'cloud_sync'; $o_msg = 'Đang thẩm định';
                } elseif ($reg['outline_status'] == 'rejected') {
                    $o_class = 'border-rose-200 dark:border-rose-800'; $o_bg = 'bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-800'; $o_icon = 'error'; $o_msg = 'Cần sửa đổi';
                } elseif ($reg['outline_status'] == 'approved') {
                    $o_class = 'border-emerald-200 dark:border-emerald-800'; $o_bg = 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800'; $o_icon = 'verified'; $o_msg = 'Đã chốt đề cương';
                } elseif ($outlineOptional) {
                    $o_class = 'border-blue-200 dark:border-blue-800'; $o_bg = 'bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border-blue-200 dark:border-blue-800'; $o_icon = 'check_circle';
                }
                ?>
                <div class="bento-card p-6 rounded-xl flex flex-col border <?= $o_class ?>">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-2">Giai đoạn 02</p>
                    <h5 class="text-lg font-semibold text-slate-900 dark:text-white mb-6 tracking-tight">Nội dung và đề cương</h5>
                    <div class="mt-auto inline-flex w-fit items-center gap-2 px-3.5 py-2 <?= $o_bg ?> font-semibold text-xs rounded-lg border">
                        <span class="material-symbols-outlined text-[18px]"><?= $o_icon ?></span> <?= $o_msg ?>
                    </div>
                </div>

                <!-- Stage 3: Defense -->
                <?php
                $sub = (int)$reg['id'] > 0
                    ? fetchOne("SELECT id FROM submissions WHERE registration_id = ? ORDER BY id DESC LIMIT 1", [$reg['id']])
                    : (!empty($reg['b2b_internship_id'])
                        ? fetchOne("SELECT id FROM submissions WHERE internship_id = ? ORDER BY id DESC LIMIT 1", [(int)$reg['b2b_internship_id']])
                        : null);
                $f_class = 'border-slate-200 dark:border-slate-800'; $f_bg = 'bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700'; $f_icon = 'upload_file'; $f_msg = 'Chờ nộp báo cáo';
                if ($sub || in_array($reg['status'], ['completed', 'graded']) || ($reg['final_submission_status'] ?? '') === 'approved') {
                    $f_class = 'border-emerald-200 dark:border-emerald-800'; $f_bg = 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800'; $f_icon = 'security'; $f_msg = 'Đã ký số sản phẩm';
                }
                ?>
                <div class="bento-card p-6 rounded-xl flex flex-col border <?= $f_class ?>">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-2">Giai đoạn 03</p>
                    <h5 class="text-lg font-semibold text-slate-900 dark:text-white mb-6 tracking-tight"><?= $isCourseProj ? 'Sản phẩm và nghiệm thu' : 'Sản phẩm và bảo vệ' ?></h5>
                    <div class="mt-auto inline-flex w-fit items-center gap-2 px-3.5 py-2 <?= $f_bg ?> font-semibold text-xs rounded-lg border">
                        <span class="material-symbols-outlined text-[18px]"><?= $f_icon ?></span> <?= $f_msg ?>
                    </div>
                </div>
            </div>

            <!-- Internship Details Widget -->
            <?php if ($reg['type'] === 'internship'): ?>
                <?php
                    $internVerifiedOnboard = $internship && !empty($internship['enterprise_name']);
                    $internHasEval = $internship && (!empty($internship['is_locked']) || !empty($internship['eval_receipt']));
                    $internStatusVal = (string)($internship['status'] ?? '');
                ?>
                <div class="bento-card p-6 rounded-xl mb-8 border <?= $internVerifiedOnboard ? 'border-emerald-200 dark:border-emerald-800' : 'border-slate-200 dark:border-slate-800' ?>">
                    <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 rounded-xl bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-blue-800 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[24px]">corporate_fare</span>
                            </div>
                            <div>
                                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Tiếp nhận bởi doanh nghiệp</p>
                                <h5 class="text-lg font-semibold text-slate-900 dark:text-white tracking-tight m-0"><?= $internVerifiedOnboard ? htmlE($internship['enterprise_name']) : 'Chưa phân bổ địa điểm' ?></h5>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-3">
                            <?php if ($internHasEval): ?>
                                <div class="px-3.5 py-2 bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 font-semibold text-xs rounded-lg flex items-center gap-2">
                                    <span class="material-symbols-outlined text-[18px]">verified</span> Doanh nghiệp đã đánh giá và khóa phiếu
                                </div>
                            <?php elseif (in_array($internStatusVal, ['ongoing', 'completed'], true)): ?>
                                <div class="px-3.5 py-2 bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 font-semibold text-xs rounded-lg flex items-center gap-2">
                                    <span class="material-symbols-outlined text-[18px]">verified</span> Đang tiếp nhận thực tập tại doanh nghiệp
                                </div>
                            <?php elseif ($internStatusVal === 'approved'): ?>
                                <div class="px-3.5 py-2 bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800 font-semibold text-xs rounded-lg flex items-center gap-2">
                                    <span class="material-symbols-outlined text-[18px]">schedule</span> Đã phân bổ — Chờ tiếp nhận QR
                                </div>
                            <?php else: ?>
                                <div class="px-3.5 py-2 bg-slate-50 dark:bg-slate-800 text-slate-500 dark:text-slate-400 border border-slate-200 dark:border-slate-700 font-semibold text-xs rounded-lg flex items-center gap-2">
                                    <span class="material-symbols-outlined text-[18px]">pending</span> Chưa có doanh nghiệp tiếp nhận
                                </div>
                            <?php endif; ?>
                            <a href="internship-letter.php" class="px-4 py-2 min-h-[44px] bg-blue-700 hover:bg-blue-600 text-white rounded-lg text-xs font-semibold shadow-sm transition-colors flex items-center">Giấy giới thiệu</a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Interactive Work Area (Upload/Progress) -->
            <div class="bento-card rounded-xl overflow-hidden mb-10">
                <div class="p-6 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between bg-slate-50 dark:bg-slate-800/40">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined text-blue-700 dark:text-blue-400 text-[24px]">drive_folder_upload</span>
                        <h4 class="text-lg font-semibold text-slate-900 dark:text-white tracking-tight m-0">Khu vực tài liệu và tiến độ</h4>
                    </div>
                </div>

                <div class="p-6 sm:p-8">
                    <?php if ($reg['status'] == 'pending'): ?>
                        <div class="p-8 bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800 rounded-xl text-center">
                            <span class="material-symbols-outlined text-amber-600 dark:text-amber-400 text-[48px] mb-4 block">lock_person</span>
                            <h6 class="text-lg font-semibold text-amber-900 dark:text-amber-200 mb-2 tracking-tight">Hồ sơ chưa kích hoạt</h6>
                            <p class="text-sm font-medium text-amber-800 dark:text-amber-300 max-w-md mx-auto">Vui lòng đợi Giảng viên hướng dẫn duyệt đơn đăng ký của bạn. Sau khi duyệt, cổng làm việc sẽ tự động mở.</p>
                        </div>
                    <?php elseif ($reg['status'] == 'rejected'): ?>
                        <div class="p-8 bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 rounded-xl text-center">
                            <span class="material-symbols-outlined text-rose-600 dark:text-rose-400 text-[48px] mb-3 block">cancel</span>
                            <h6 class="text-lg font-semibold text-rose-900 dark:text-rose-200 mb-2 tracking-tight">Đơn đăng ký đã bị từ chối</h6>
                            <p class="text-sm font-medium text-rose-700 dark:text-rose-300 max-w-md mx-auto">Vui lòng chọn lại đề tài mới tại danh sách đề tài hoặc lớp học phần.</p>
                        </div>
                    <?php elseif ($reg['outline_status'] == 'approved' || ($isCourseProj && (int)($reg['require_outline'] ?? 0) === 0 && in_array((string)$reg['status'], ['approved', 'in_progress', 'completed'], true))): ?>
                        
                        <!-- Timeline & Tasks Dashboard -->
                        <div class="p-6 sm:p-8 bg-emerald-50 dark:bg-emerald-950/30 rounded-xl border border-emerald-200 dark:border-emerald-800">
                            <div class="flex flex-col lg:flex-row items-center gap-8">
                                
                                <div class="text-center lg:text-left shrink-0">
                                    <div class="w-14 h-14 rounded-xl bg-emerald-600 text-white flex items-center justify-center mx-auto lg:mx-0 mb-3 shadow-sm">
                                        <span class="material-symbols-outlined text-[28px]">rocket_launch</span>
                                    </div>
                                    <h5 class="text-lg font-semibold text-emerald-900 dark:text-emerald-200 mb-1 tracking-tight">Giai đoạn thực hiện</h5>
                                    <p class="text-xs font-mono tabular-nums text-emerald-700 dark:text-emerald-400 font-medium">Khởi động: <?= htmlE($start_display) ?></p>
                                </div>

                                <div class="flex-grow w-full">
                                    <div class="flex justify-between items-end mb-3">
                                        <div class="flex flex-col">
                                            <span class="text-xs font-semibold text-emerald-800 dark:text-emerald-300 mb-1">Tiến độ học thuật</span>
                                            <span class="text-sm font-medium text-emerald-700 dark:text-emerald-400">
                                                <?= ($isCourseProj && (int)($reg['require_outline'] ?? 0) === 0 && $reg['outline_status'] !== 'approved')
                                                    ? 'Học phần không bắt buộc duyệt đề cương — Có thể nộp báo cáo tuần & bản cuối trực tiếp'
                                                    : 'Dự án theo lộ trình học kỳ' ?>
                                            </span>
                                        </div>
                                        <span class="text-4xl font-semibold font-mono tabular-nums text-emerald-700 dark:text-emerald-300 tracking-tight"><?= (int)$progress_percent ?><small class="text-lg opacity-70 ml-0.5">%</small></span>
                                    </div>
                                    <div class="h-3.5 bg-white dark:bg-slate-800 rounded-md overflow-hidden border border-emerald-200 dark:border-emerald-800">
                                        <div class="h-full bg-emerald-600 rounded-md transition-all" style="width: <?= (int)$progress_percent ?>%"></div>
                                    </div>
                                </div>

                                <div class="shrink-0 w-full lg:w-auto flex flex-col gap-3">
                                    <a href="<?= (int)$reg['id'] > 0 ? ('submissions.php?reg_id=' . (int)$reg['id']) : 'logbook.php' ?>" class="px-5 py-2.5 min-h-[44px] bg-white dark:bg-slate-900 border border-emerald-200 dark:border-emerald-800 hover:bg-slate-50 dark:hover:bg-slate-800 text-emerald-800 dark:text-emerald-300 font-semibold rounded-lg transition-colors text-sm text-center flex items-center justify-center gap-2">
                                        <span class="material-symbols-outlined text-[18px]">history_edu</span> Báo cáo tiến độ
                                    </a>
                                    <a href="<?= $isCourseProj ? ('course-projects.php?section_id=' . (int)$reg['section_id'] . '#final-submit') : 'final-submission.php' ?>" class="px-5 py-2.5 min-h-[44px] bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-lg shadow-sm transition-colors text-sm text-center flex items-center justify-center gap-2">
                                        <span class="material-symbols-outlined text-[18px]">publish</span> Nộp bản cuối
                                    </a>
                                </div>
                            </div>
                        </div>

                    <?php elseif (in_array($reg['outline_status'], ['submitted', 'pending'], true) && !empty($reg['outline_file'])): ?>
                        <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-6 p-6 bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800 rounded-xl">
                            <div class="flex items-start gap-4">
                                <div class="w-12 h-12 rounded-xl bg-blue-700 text-white flex items-center justify-center shrink-0 shadow-sm">
                                    <span class="material-symbols-outlined text-[24px]">task_alt</span>
                                </div>
                                <div>
                                    <h6 class="text-lg font-semibold text-blue-900 dark:text-blue-300 mb-1.5 tracking-tight">Tải lên thành công</h6>
                                    <p class="text-sm font-medium text-blue-800 dark:text-blue-300 mb-4 max-w-md">Bản thảo đề cương đã được lưu trữ an toàn và đang được GVHD thẩm định.</p>
                                    
                                    <?php if (!empty($reg['plagiarism_report'])): ?>
                                        <button onclick="document.getElementById('aiAuditModal').classList.remove('hidden')" class="px-4 py-2 min-h-[44px] bg-blue-700 hover:bg-blue-600 text-white font-semibold text-xs rounded-lg transition-colors flex items-center gap-2 shadow-sm">
                                            <span class="material-symbols-outlined text-[18px]">psychology</span> Kết quả kiểm tra tính chính trực
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <?php
                            require_once '../services/DocumentService.php';
                            $docResolver = new DocumentService();
                            $baseLink = $docResolver->getCdnUrl($reg['outline_file']);
                            ?>
                            <div class="flex items-center gap-3 shrink-0">
                                <a href="<?= htmlE($baseLink . '&action=view') ?>" target="_blank" class="px-5 py-2.5 min-h-[44px] bg-white dark:bg-slate-900 border border-blue-200 dark:border-blue-800 text-blue-700 dark:text-blue-400 font-semibold text-sm rounded-lg hover:bg-blue-50 dark:hover:bg-slate-800 transition-colors flex items-center gap-2 shadow-sm">
                                    <span class="material-symbols-outlined text-[18px]">visibility</span> Xem bản thảo
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        
                        <?php if ($is_locked): ?>
                            <div class="bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 p-8 rounded-xl text-center">
                                <div class="w-16 h-16 bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 rounded-xl flex items-center justify-center mx-auto mb-4">
                                    <span class="material-symbols-outlined text-[32px]">timer_off</span>
                                </div>
                                <h4 class="text-xl font-semibold text-rose-900 dark:text-rose-200 mb-2 tracking-tight">Hệ thống đã khóa nộp</h4>
                                <p class="text-rose-700 dark:text-rose-300 font-medium max-w-md mx-auto text-sm leading-relaxed">Thời hạn nộp đề cương đã kết thúc vào ngày <strong class="font-mono tabular-nums"><?= date('d/m/Y', strtotime($deadline_date)) ?></strong>. Vui lòng liên hệ Văn phòng Khoa để được hỗ trợ.</p>
                            </div>
                        <?php else: ?>
                            <form method="POST" enctype="multipart/form-data" class="space-y-6">
                                <?php if ($reg['outline_status'] == 'rejected'): ?>
                                    <div class="flex items-start gap-3 p-4 bg-rose-50 dark:bg-rose-950/40 text-rose-800 dark:text-rose-300 border border-rose-200 dark:border-rose-800 rounded-xl">
                                        <span class="material-symbols-outlined shrink-0 text-[20px]">report</span>
                                        <span class="text-sm font-semibold">Đề cương đã bị từ chối bởi GVHD. Vui lòng kiểm tra nhận xét và nộp lại bản cập nhật.</span>
                                    </div>
                                <?php endif; ?>

                                <div class="border-2 border-dashed border-slate-300 dark:border-slate-700 rounded-xl p-10 text-center bg-slate-50 dark:bg-slate-800/40 transition-colors cursor-pointer">
                                    <div>
                                        <div class="w-14 h-14 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl shadow-sm flex items-center justify-center mx-auto mb-4">
                                            <span class="material-symbols-outlined text-[32px] text-blue-700 dark:text-blue-400">upload_file</span>
                                        </div>
                                        <h6 class="text-lg font-semibold text-slate-900 dark:text-white mb-1.5 tracking-tight">Tải lên đề cương</h6>
                                        <p class="text-slate-500 dark:text-slate-400 text-sm font-medium mb-6 max-w-sm mx-auto">Chấp nhận định dạng .pdf, .doc, .docx. Hệ thống sẽ ghi nhận và kiểm tra định dạng sau khi nộp.</p>

                                        <div class="relative w-full max-w-md mx-auto">
                                            <label for="outline_file_input" class="sr-only">Chọn tệp đề cương (.pdf, .doc, .docx)</label>
                                            <input id="outline_file_input" aria-label="Chọn tệp đề cương (.pdf, .doc, .docx)" class="w-full text-sm text-slate-600 dark:text-slate-300 file:mr-4 file:py-2 file:px-4 file:rounded-2xl file:border-0 file:text-xs file:bg-primary-600 file:text-white hover:file:bg-primary-700 cursor-pointer block mx-auto bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 p-2 rounded-xl shadow-sm" type="file" name="outline_file" accept=".pdf,.doc,.docx" required>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex justify-end pt-2">
                                    <button type="submit" name="submit_outline" onclick="showLoadingOverlay()" class="min-h-[44px] px-6 py-3 bg-blue-700 hover:bg-blue-600 text-white font-semibold rounded-lg shadow-sm transition-colors flex items-center gap-2 text-sm">
                                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">send</span> Nộp bản thảo ngay
                                    </button>
                                </div>
                            </form>

                            <!-- AI Analysis Loading Overlay -->
                            <div id="aiLoadingOverlay" class="hidden fixed inset-0 bg-slate-900/90 backdrop-blur-md z-[999] flex flex-col items-center justify-center p-6 text-center">
                                <div class="relative mb-8">
                                    <div class="w-20 h-20 rounded-xl bg-blue-500/20 border border-blue-400/30 flex items-center justify-center">
                                        <span class="material-symbols-outlined text-blue-400 text-4xl">psychology</span>
                                    </div>
                                </div>
                                
                                <h4 class="text-2xl font-semibold text-white mb-2 tracking-tight">Đang xử lý và kiểm tra tài liệu...</h4>
                                <p class="text-slate-400 text-sm font-medium max-w-sm leading-relaxed mb-6">Hệ thống đang lưu trữ tệp và kiểm tra cấu trúc nội dung đề cương của bạn.</p>
                                
                                <div class="flex flex-col gap-2.5 w-full max-w-xs">
                                    <div class="flex items-center gap-2.5 text-emerald-400 text-xs font-semibold">
                                        <span class="material-symbols-outlined text-sm">check_circle</span>
                                        Đã tiếp nhận tệp tải lên
                                    </div>
                                    <div id="statusText" class="flex items-center gap-2.5 text-blue-400 text-xs font-semibold">
                                        <span class="material-symbols-outlined text-sm animate-spin">sync</span>
                                        Đang đối soát nội dung...
                                    </div>
                                </div>
                            </div>

                                <script>
                                    function showLoadingOverlay() {
                                        const input = document.querySelector('#outlineForm input[name="outline_file"], input[name="outline_file"]');
                                        const overlay = document.getElementById('aiLoadingOverlay');
                                        if (overlay && input && input.files && input.files.length > 0) {
                                            overlay.classList.remove('hidden');
                                            overlay.classList.add('flex');
                                        }
                                    }
                                    async function handleOutlineSubmission(event) {
                                        event.preventDefault();
                                        const form = event.target;
                                        const fileInput = form.querySelector('input[name="outline_file"]');
                                        
                                        if (fileInput.files.length === 0) {
                                            alert('Vui lòng chọn file trước khi nộp.');
                                            return;
                                        }

                                        const overlay = document.getElementById('aiLoadingOverlay');
                                        const statusText = document.getElementById('statusText');
                                        overlay.classList.remove('hidden');

                                        try {
                                            // Bước 1: Tải lên Cloud
                                            statusText.innerHTML = '<span class="material-symbols-outlined text-sm animate-spin">cloud_upload</span> Đang nộp và kiểm tra tài liệu...';
                                            const formData = new FormData(form);
                                            formData.set('csrf_token', <?= json_encode(\SmartThesis\Shared\Infrastructure\Security\CsrfManager::generateToken(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
                                            formData.set('receipt_intent', <?= json_encode($outlineReceiptIntent['token'] ?? '', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
                                            const uploadResponse = await fetch('../api/submit_outline_ajax.php', {
                                                method: 'POST',
                                                body: formData
                                            });
                                            const uploadResult = await uploadResponse.json();

                                            if (!uploadResult.success) {
                                                throw new Error(uploadResult.error || 'Lỗi tải lên không xác định.');
                                            }

                                            statusText.textContent = 'Đã nộp và hoàn tất kiểm tra tính liêm chính. Đang làm mới hồ sơ...';

                                            // Bước 3: Chuyển hướng hoặc làm mới để thấy trạng thái mới
                                            setTimeout(() => {
                                                window.location.reload();
                                            }, 1500);

                                        } catch (error) {
                                            console.error('Lỗi nộp bài:', error);
                                            alert('Đã xảy ra lỗi: ' + error.message);
                                            overlay.classList.add('hidden');
                                        }
                                    }

                                    // Gán sự kiện submit cho form
                                    document.addEventListener('DOMContentLoaded', function() {
                                        const outlineForm = document.querySelector('form[enctype="multipart/form-data"]');
                                        if (outlineForm) {
                                            outlineForm.onsubmit = handleOutlineSubmission;
                                        }
                                    });
                                </script>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php if (in_array($reg['status'] ?? '', ['approved', 'in_progress'], true) && ($reg['status'] ?? '') !== 'cancelled'): ?>
                        <!-- Secondary Actions: Cancel/Withdraw (accessible across approved/in_progress states) -->
                        <div class="mt-8 pt-6 border-t border-slate-200 dark:border-slate-800">
                            <?php if ($pending_cancel): ?>
                                <div class="inline-flex items-center gap-2.5 px-4 py-3 bg-amber-50 dark:bg-amber-950/50 text-amber-800 dark:text-amber-300 text-sm font-semibold rounded-xl border border-amber-200 dark:border-amber-800">
                                    <span class="material-symbols-outlined text-[18px]">hourglass_empty</span> Yêu cầu rút/bảo lưu đang được Giáo vụ thẩm định.
                                </div>
                            <?php else: ?>
                                <button type="button" onclick="document.getElementById('cancelModal').classList.remove('hidden')" class="px-4 py-2 min-h-[44px] text-rose-600 dark:text-rose-400 hover:text-rose-700 text-xs font-semibold flex items-center gap-2 transition-colors rounded-lg hover:bg-rose-50 dark:hover:bg-rose-950/40">
                                    <span class="material-symbols-outlined text-[18px]">cancel</span> Xin rút / bảo lưu đề tài
                                </button>

                                <!-- Modal: Withdraw Request -->
                                <div id="cancelModal" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[100] flex items-center justify-center p-6">
                                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-md w-full max-w-xl overflow-hidden flex flex-col">
                                        <div class="px-6 py-5 border-b border-slate-200 dark:border-slate-800 bg-rose-50 dark:bg-rose-950/40 flex justify-between items-center">
                                            <div class="flex items-center gap-3">
                                                <div class="w-10 h-10 rounded-lg bg-rose-100 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 flex items-center justify-center">
                                                    <span class="material-symbols-outlined" aria-hidden="true">warning</span>
                                                </div>
                                                <h2 class="font-semibold text-lg text-slate-900 dark:text-white m-0">Yêu cầu bảo lưu</h2>
                                            </div>
                                            <button type="button" onclick="document.getElementById('cancelModal').classList.add('hidden')" aria-label="Đóng hộp thoại bảo lưu" class="w-11 h-11 min-w-[44px] min-h-[44px] flex items-center justify-center rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white hover:bg-slate-200 dark:hover:bg-slate-800 transition-colors">
                                                <span class="material-symbols-outlined" aria-hidden="true">close</span>
                                            </button>
                                        </div>
                                        <form method="POST">
                                            <?= \SmartThesis\Shared\Infrastructure\Security\CsrfManager::getFieldHtml() ?>
                                            <input type="hidden" name="action" value="request_cancel">
                                            <div class="p-6">
                                                <p class="text-sm text-slate-600 dark:text-slate-300 font-medium mb-5 leading-relaxed">Bạn đang gửi yêu cầu xin bảo lưu hoặc rút đăng ký. Lưu ý: Điều này sẽ hủy kết quả học thuật hiện tại và cần sự phê duyệt cuối cùng từ Khoa.</p>
                                                <div class="space-y-2">
                                                    <label for="cancel_reason_input" class="text-xs font-semibold text-slate-600 dark:text-slate-300 block">Lý do cụ thể</label>
                                                    <textarea id="cancel_reason_input" name="cancel_reason" class="st-stu-control resize-none" rows="4" placeholder="Vui lòng nêu rõ lý do..." required></textarea>
                                                </div>
                                            </div>
                                            <div class="px-6 py-4 bg-slate-50 dark:bg-slate-800/60 border-t border-slate-200 dark:border-slate-800 flex justify-end gap-3">
                                                <button type="button" onclick="document.getElementById('cancelModal').classList.add('hidden')" class="min-h-[44px] px-5 py-2.5 text-slate-600 dark:text-slate-300 font-semibold text-sm rounded-lg hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors">Đóng</button>
                                                <button type="submit" class="min-h-[44px] px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white font-semibold text-sm rounded-lg shadow-sm transition-colors">Gửi yêu cầu</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

    </main>

    <!-- AI Audit Modal (Detail View) -->
    <?php if ($reg && !empty($reg['plagiarism_report'])): ?>
    <div id="aiAuditModal" class="hidden fixed inset-0 bg-slate-900/80 backdrop-blur-md z-[200] flex items-center justify-center p-6">
        <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-md w-full max-w-3xl overflow-hidden flex flex-col border border-slate-200 dark:border-slate-800">
            <div class="px-8 py-6 border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/40 flex justify-between items-center">
                <div class="flex items-center gap-4">
                    <div class="w-11 h-11 rounded-xl bg-blue-700 text-white flex items-center justify-center shadow-sm">
                        <span class="material-symbols-outlined" aria-hidden="true">psychology</span>
                    </div>
                    <div>
                        <h2 class="font-semibold text-xl text-slate-900 dark:text-white m-0"><?= $isOutlineReceiptReport ? 'Outline integrity status' : 'Phân tích tính chính trực AI' ?></h2>
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mt-1"><?= $isOutlineReceiptReport ? 'Local receipt check; no AI analysis or academic clearance' : 'Phân tích hỗ trợ bởi Gemini 1.5 Pro (tham khảo)' ?></p>
                    </div>
                </div>
                <button type="button" onclick="document.getElementById('aiAuditModal').classList.add('hidden')" aria-label="Đóng kết quả kiểm tra AI" class="w-11 h-11 min-w-[44px] min-h-[44px] flex items-center justify-center rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white hover:bg-slate-200 dark:hover:bg-slate-800 transition-colors">
                    <span class="material-symbols-outlined text-[24px]" aria-hidden="true">close</span>
                </button>
            </div>
            <div class="p-8 overflow-y-auto max-h-[65vh] text-slate-700 dark:text-slate-200 font-medium leading-relaxed custom-scrollbar bg-white dark:bg-slate-900">
                <div class="max-w-none leading-relaxed">
                    <?= nl2br(htmlE($reg['plagiarism_report'])) ?>
                </div>
                
                <div class="mt-8 p-5 bg-slate-50 dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 flex items-start gap-4">
                    <span class="material-symbols-outlined text-blue-700 dark:text-blue-400 text-[24px]" aria-hidden="true">info</span>
                    <div>
                        <p class="text-sm font-semibold text-slate-800 dark:text-white mb-1">Lưu ý hệ thống</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400 m-0 leading-relaxed">Báo cáo này được tạo tự động để hỗ trợ giảng viên tham khảo đánh giá tính độc bản của đề tài. Sinh viên nên sử dụng kết quả này để tự điều chỉnh nội dung trước khi bảo vệ chính thức.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php include '../includes/student_footer.php'; ?>
</body>
</html>
