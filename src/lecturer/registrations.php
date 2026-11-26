<?php
declare(strict_types=1);

require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/MailService.php';
require_once '../services/NotificationService.php';

checkRole('lecturer');
$lid = (int)currentUser();
$page_title = 'Duyệt Yêu Cầu Đăng Ký Đề Tài | Giảng viên';

use SmartThesis\Shared\Infrastructure\Security\CsrfManager;
use SmartThesis\Modules\Registration\Presentation\RegistrationBridge;
use SmartThesis\Modules\Submission\Presentation\SubmissionBridge;

// Đảm bảo CSRF Token luôn hợp lệ trong phiên
$_SESSION['csrf_token'] = CsrfManager::generateToken();
$csrfToken = $_SESSION['csrf_token'];

// =========================================================================
// 1. XỬ LÝ PHÊ DUYỆT / TỪ CHỐI ĐĂNG KÝ HỌC VỤ TRUYỀN THỐNG (M5.3)
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        if (file_exists(__DIR__ . '/../includes/error_page.php')) {
            require_once __DIR__ . '/../includes/error_page.php';
            render_error_page(403, 'Phiên làm việc không hợp lệ', 'Lỗi bảo mật: Token không hợp lệ hoặc đã hết hạn. Vui lòng quay lại và thử lại.', 'registrations.php');
        }
        http_response_code(403);
        exit;
    }

    $reg_id = (int)($_POST['reg_id'] ?? 0);
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'approve') {
        $result = RegistrationBridge::approveRegistration($reg_id, $lid);
    } else {
        $reason = trim((string)($_POST['rejection_reason'] ?? ''));
        $result = RegistrationBridge::rejectRegistration($reg_id, $lid, $reason);
    }

    if ($result->isSuccess() && $action === 'approve') {
        $init = SubmissionBridge::initializeWeeklyReports($reg_id, $lid);
        $approvedSiblings = (array)($result->getData()['approved_member_ids'] ?? []);
        foreach ($approvedSiblings as $siblingRegId) {
            $siblingId = (int)$siblingRegId;
            if ($siblingId > 0 && $siblingId !== $reg_id) {
                SubmissionBridge::initializeWeeklyReports($siblingId, $lid);
            }
        }
        if ($init->isFailure()) {
            setFlash('danger', 'Đăng ký đã được duyệt nhưng khởi tạo báo cáo tuần thất bại: ' . $init->getMessage());
            redirect('registrations.php');
            exit;
        }
    }

    // Gửi thông báo Email & In-App cho sinh viên
    $info = fetchOne("
        SELECT s.id as student_id, s.email, s.full_name, t.title, l.full_name as lecturer_name
        FROM registrations r
        JOIN users s ON r.student_id = s.id
        JOIN topics t ON r.topic_id = t.id
        JOIN users l ON r.lecturer_id = l.id
        WHERE r.id = ?
    ", [$reg_id]);

    if ($result->isSuccess()) {
        $status      = $action === 'approve' ? 'approved' : 'rejected';
        $status_text = ($status === 'approved') ? 'ĐÃ ĐƯỢC CHẤP NHẬN' : 'CẦN CHỌN ĐỀ TÀI KHÁC';

        if ($info) {
            $notif_type = ($status === 'approved') ? 'success' : 'warning';
            $notif_msg  = "Đăng ký đề tài '{$info['title']}' của bạn $status_text bởi Giảng viên {$info['lecturer_name']}.";
            NotificationService::send((int)$info['student_id'], $notif_type, 'Kết quả Đăng ký', $notif_msg, 'student/my-registration.php', true);

            if (!empty($info['email'])) {
                $subject = ($status === 'approved') ? "Phản hồi Đăng ký Đề tài: Đã được phê duyệt" : "Thông báo kết quả Đăng ký Đề tài";
                $body = "
                    <h2>Kết quả Đăng ký Đề tài</h2>
                    <p>Chào <b>{$info['full_name']}</b>,</p>
                    <p>Giảng viên <b>{$info['lecturer_name']}</b> đã phản hồi yêu cầu đăng ký đề tài của bạn:</p>
                    <div style='background: #f8fafc; padding: 20px; border-radius: 12px; border: 1px solid #e2e8f0;'>
                        <p>📙 <b>ĐỀ TÀI:</b> {$info['title']}</p>
                        <p>📢 <b>Kết quả:</b> <span style='font-weight: bold; color: " . ($status === 'approved' ? '#059669' : '#dc2626') . ";'>$status_text</span></p>
                    </div>
                ";
                MailService::send((string)$info['email'], $subject, $body);
            }
        }
        setFlash('success', 'Đã lưu quyết định xét duyệt đơn và gửi Thông báo/Email thành công.');
    } else {
        setFlash('danger', 'Lỗi: ' . $result->getMessage());
    }

    redirect('registrations.php');
    exit;
}

// =========================================================================
// 2. XỬ LÝ PHÊ DUYỆT THỰC TẬP DOANH NGHIỆP B2B (DUAL-APPROVAL)
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_b2b'])) {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        if (file_exists(__DIR__ . '/../includes/error_page.php')) {
            require_once __DIR__ . '/../includes/error_page.php';
            render_error_page(403, 'Phiên làm việc không hợp lệ', 'Lỗi bảo mật: Token không hợp lệ. Vui lòng quay lại và tải lại trang.', 'registrations.php');
        }
        http_response_code(403);
        exit;
    }

    $app_id = (int)($_POST['app_id'] ?? 0);
    $status = $_POST['action_b2b'] === 'approve' ? 'approved' : 'rejected';

    try {
        $workflow = new \SmartThesis\Modules\Registration\Infrastructure\SqlEnterpriseInternshipWorkflow($conn);
        if ($status === 'approved') {
            $reg_id = (int)($_POST['academic_registration_id'] ?? 0);
            if ($reg_id <= 0) {
                $appRow = fetchOne("SELECT student_id, lecturer_id FROM topic_applications WHERE id = ? LIMIT 1", [$app_id]);
                if ($appRow) {
                    $resolvedReg = fetchOne("
                        SELECT r.id
                        FROM registrations r
                        JOIN topics t ON t.id = r.topic_id
                        WHERE r.student_id = ?
                          AND r.lecturer_id = ?
                          AND r.section_id IS NULL
                          AND r.status = 'approved'
                          AND r.grading_status <> 'finalized'
                          AND t.type = 'internship'
                        ORDER BY r.id DESC
                        LIMIT 1
                    ", [(int)$appRow['student_id'], (int)$appRow['lecturer_id']]);
                    $reg_id = $resolvedReg ? (int)$resolvedReg['id'] : 0;
                }
            }
            $start = (string)($_POST['internship_start'] ?? '');
            $end = (string)($_POST['internship_end'] ?? '');
            $workflow->confirm($lid, $app_id, $reg_id, $start, $end);
        } else {
            $workflow->rejectAcademic($lid, $app_id);
        }
        setFlash('success', 'Đã lưu quyết định thực tập B2B theo hồ sơ học thuật thành công.');
    } catch (\Throwable $e) {
        setFlash('danger', 'Không thể duyệt: ' . $e->getMessage());
    }

    redirect('registrations.php');
    exit;
}

// =========================================================================
// 3. TRUY VẤN DỮ LIỆU ĐĂNG KÝ HỌC VỤ & B2B
// =========================================================================

// A. Đơn đăng ký học vụ đang chờ duyệt (Pending)
$regs = fetchAll("
    SELECT r.*, u.full_name, u.email, u.username, u.class_name, u.gpa, u.credits_accumulated,
           t.title as topic_title, t.description as topic_desc, t.type as topic_type,
           cs.section_code, c.course_code, c.course_name,
           pg.group_code, pg.group_name,
           pt.title as parent_topic_title
    FROM registrations r
    JOIN users u ON r.student_id = u.id
    JOIN topics t ON r.topic_id = t.id
    LEFT JOIN course_sections cs ON r.section_id = cs.id
    LEFT JOIN courses c ON cs.course_id = c.id
    LEFT JOIN project_groups pg ON r.group_id = pg.id
    LEFT JOIN registrations pr ON r.parent_registration_id = pr.id
    LEFT JOIN topics pt ON pr.topic_id = pt.id
    WHERE r.lecturer_id = ? AND r.status = 'pending'
    ORDER BY r.registration_date ASC
", [$lid]);

// B. Đơn ứng tuyển B2B đang chờ Dual-Approval từ Giảng viên
$b2b_apps = fetchAll("
    SELECT ta.*, u.full_name, u.email, u.username, u.class_name, u.gpa, u.credits_accumulated, et.title as topic_title, et.description as topic_desc, e.name as enterprise_name,
           (
               SELECT r.id
               FROM registrations r
               JOIN topics t ON t.id = r.topic_id
               WHERE r.student_id = ta.student_id
                 AND r.lecturer_id = ta.lecturer_id
                 AND r.section_id IS NULL
                 AND r.status = 'approved'
                 AND r.grading_status <> 'finalized'
                 AND t.type = 'internship'
               ORDER BY r.id DESC
               LIMIT 1
           ) AS academic_registration_id,
           (
               SELECT t.title
               FROM registrations r
               JOIN topics t ON t.id = r.topic_id
               WHERE r.student_id = ta.student_id
                 AND r.lecturer_id = ta.lecturer_id
                 AND r.section_id IS NULL
                 AND r.status = 'approved'
                 AND r.grading_status <> 'finalized'
                 AND t.type = 'internship'
               ORDER BY r.id DESC
               LIMIT 1
           ) AS academic_topic_title
    FROM topic_applications ta
    JOIN users u ON ta.student_id = u.id
    JOIN enterprise_topics et ON ta.topic_id = et.id
    JOIN enterprises e ON et.enterprise_id = e.id
    WHERE ta.lecturer_id = ? AND ta.enterprise_status = 'approved' AND ta.mentor_status = 'pending'
    ORDER BY ta.application_date ASC
", [$lid]);

// C. Lịch sử các đơn đã duyệt gần đây (Approved History)
$approvedRegs = fetchAll("
    SELECT r.*, u.full_name, u.email, u.username, u.class_name, u.gpa, u.credits_accumulated,
           t.title as topic_title, t.description as topic_desc, t.type as topic_type,
           cs.section_code, c.course_code, c.course_name,
           pg.group_code, pg.group_name,
           pt.title as parent_topic_title
    FROM registrations r
    JOIN users u ON r.student_id = u.id
    JOIN topics t ON r.topic_id = t.id
    LEFT JOIN course_sections cs ON r.section_id = cs.id
    LEFT JOIN courses c ON cs.course_id = c.id
    LEFT JOIN project_groups pg ON r.group_id = pg.id
    LEFT JOIN registrations pr ON r.parent_registration_id = pr.id
    LEFT JOIN topics pt ON pr.topic_id = pt.id
    WHERE r.lecturer_id = ? AND r.status = 'approved'
    ORDER BY r.registration_date DESC
    LIMIT 15
", [$lid]);

// =========================================================================
// 4. TÍNH TOÁN BENTO METRICS
// =========================================================================
$countThesis = 0;
$countInternship = 0;
$countCourseProject = 0;
foreach ($regs as $r) {
    $rType = (string)($r['topic_type'] ?? 'thesis');
    if ($rType === 'internship') {
        $countInternship++;
    } elseif ($rType === 'course_project') {
        $countCourseProject++;
    } else {
        $countThesis++;
    }
}
$countB2b = count($b2b_apps);
$totalPending = count($regs) + $countB2b;
$totalApproved = count($approvedRegs);

// Xác định Đơn chờ duyệt ưu tiên (North Star Focal Request)
$focalRequest = !empty($regs) ? $regs[0] : null;

// Chuẩn bị payload JSON cho client modals
$clientDetailsPayload = [];
foreach ($regs as $r) {
    $clientDetailsPayload['reg_' . $r['id']] = [
        'id'           => (int)$r['id'],
        'type'         => 'traditional',
        'program'      => (string)$r['topic_type'],
        'student_name' => (string)$r['full_name'],
        'student_code' => (string)$r['username'],
        'email'        => (string)$r['email'],
        'class_name'   => (string)($r['class_name'] ?? 'CNTT'),
        'gpa'          => (string)($r['gpa'] ?? 'N/A'),
        'credits'      => (int)($r['credits_accumulated'] ?? 0),
        'topic_title'  => (string)$r['topic_title'],
        'topic_desc'   => (string)($r['topic_desc'] ?? 'Chưa có mô tả đề tài.'),
        'date'         => date('H:i - d/m/Y', strtotime((string)$r['registration_date'])),
    ];
}
foreach ($b2b_apps as $b) {
    $clientDetailsPayload['b2b_' . $b['id']] = [
        'id'                       => (int)$b['id'],
        'type'                     => 'b2b',
        'program'                  => 'b2b',
        'academic_registration_id' => !empty($b['academic_registration_id']) ? (int)$b['academic_registration_id'] : 0,
        'academic_topic_title'     => (string)($b['academic_topic_title'] ?? ''),
        'student_name'             => (string)$b['full_name'],
        'student_code'    => (string)$b['username'],
        'email'           => (string)$b['email'],
        'class_name'      => (string)($b['class_name'] ?? 'CNTT'),
        'gpa'             => (string)($b['gpa'] ?? 'N/A'),
        'credits'         => (int)($b['credits_accumulated'] ?? 0),
        'topic_title'     => (string)$b['topic_title'],
        'topic_desc'      => (string)($b['topic_desc'] ?? 'Đề tài thực tập doanh nghiệp.'),
        'enterprise_name' => (string)$b['enterprise_name'],
        'match_score'     => (float)$b['match_score'],
        'date'            => date('H:i - d/m/Y', strtotime((string)$b['application_date'])),
    ];
}
foreach ($approvedRegs as $ar) {
    $clientDetailsPayload['appr_' . $ar['id']] = [
        'id'           => (int)$ar['id'],
        'type'         => 'approved',
        'program'      => (string)$ar['topic_type'],
        'student_name' => (string)$ar['full_name'],
        'student_code' => (string)$ar['username'],
        'email'        => (string)$ar['email'],
        'class_name'   => (string)($ar['class_name'] ?? 'CNTT'),
        'gpa'          => (string)($ar['gpa'] ?? 'N/A'),
        'credits'      => (int)($ar['credits_accumulated'] ?? 0),
        'topic_title'  => (string)$ar['topic_title'],
        'topic_desc'   => (string)($ar['topic_desc'] ?? 'Đề tài đã được phê duyệt hướng dẫn chính thức.'),
        'date'         => date('H:i - d/m/Y', strtotime((string)$ar['registration_date'])),
    ];
}
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<!-- Client JSON Payload for Detail Modals -->
<script id="registrations-json-data" type="application/json">
<?= json_encode($clientDetailsPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>
</script>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">

    <!-- ===================================================================== -->
    <!-- 1. CONTEXT HEADER (INSTITUTIONAL INK V3)                              -->
    <!-- ===================================================================== -->
    <header class="flex flex-col lg:flex-row justify-between items-start lg:items-end gap-4 border-b border-slate-200 dark:border-slate-800 pb-5">
        <div class="min-w-0">
            <!-- Kicker / Super-header -->
            <div class="flex items-center gap-2 text-xs font-medium text-blue-700 dark:text-blue-400 mb-1.5">
                <span class="material-symbols-outlined text-base" aria-hidden="true">fact_check</span>
                <span>Trung tâm xét duyệt nguyện vọng đăng ký hướng dẫn</span>
            </div>
            <!-- Main Headline -->
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Duyệt yêu cầu đăng ký</h1>
            <!-- Subtitle -->
            <p class="text-slate-600 dark:text-slate-400 mt-1.5 text-sm max-w-2xl leading-relaxed mb-0">
                Thẩm định nguyện vọng sinh viên đăng ký đề tài hướng dẫn, phê duyệt hồ sơ khóa luận hoặc thực hiện Dual-Approval thực tập doanh nghiệp B2B.
            </p>
        </div>

        <!-- Header Actions -->
        <div class="flex items-center gap-2.5 flex-wrap shrink-0">
            <button type="button" onclick="location.reload()" class="min-h-[44px] lg:min-h-0 px-3.5 py-2 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-medium text-xs rounded-lg shadow-sm hover:bg-slate-50 dark:hover:bg-slate-700 hover:border-slate-300 dark:hover:border-slate-600 transition-colors duration-150 flex items-center gap-1.5 cursor-pointer">
                <span class="material-symbols-outlined text-base" aria-hidden="true">refresh</span> Làm mới
            </button>
            <a href="topics.php" class="min-h-[44px] lg:min-h-0 px-3.5 py-2 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-medium text-xs rounded-lg shadow-sm hover:bg-slate-50 dark:hover:bg-slate-700 hover:border-slate-300 dark:hover:border-slate-600 transition-colors duration-150 flex items-center gap-1.5 no-underline">
                <span class="material-symbols-outlined text-base" aria-hidden="true">book</span> Đề tài của tôi
            </a>
            <a href="students.php" class="min-h-[44px] lg:min-h-0 px-4 py-2 bg-blue-700 hover:bg-blue-600 text-white font-semibold text-xs rounded-lg shadow-sm transition-colors duration-150 flex items-center gap-1.5 no-underline">
                <span class="material-symbols-outlined text-base" aria-hidden="true">groups</span>
                Sinh viên hướng dẫn
            </a>
        </div>
    </header>

    <!-- Flash Alerts -->
    <?php if (hasFlash('success')): ?>
        <div class="p-4 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-900 dark:text-emerald-200 rounded-xl flex items-center gap-3.5 shadow-sm">
            <div class="w-10 h-10 rounded-lg bg-emerald-600 text-white flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-xl" aria-hidden="true">check_circle</span>
            </div>
            <div>
                <h4 class="text-sm font-semibold text-emerald-950 dark:text-emerald-200 mb-0">Thao tác thành công</h4>
                <p class="text-xs text-emerald-800 dark:text-emerald-300 mt-0.5 mb-0"><?= htmlE(getFlash('success')) ?></p>
            </div>
        </div>
    <?php endif; ?>

    <?php if (hasFlash('danger')): ?>
        <div class="p-4 bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-900 dark:text-rose-200 rounded-xl flex items-center gap-3.5 shadow-sm">
            <div class="w-10 h-10 rounded-lg bg-rose-600 text-white flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-xl" aria-hidden="true">warning</span>
            </div>
            <div>
                <h4 class="text-sm font-semibold text-rose-950 dark:text-rose-200 mb-0">Thông báo từ hệ thống</h4>
                <p class="text-xs text-rose-800 dark:text-rose-300 mt-0.5 mb-0"><?= htmlE(getFlash('danger')) ?></p>
            </div>
        </div>
    <?php endif; ?>

    <!-- ===================================================================== -->
    <!-- 2. KPI STATS DASHBOARD                                                -->
    <!-- ===================================================================== -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-5">

        <!-- A. Focal Card (#0f172a, col-span-2) -->
        <div class="st-kpi-card md:col-span-2 bg-slate-900 p-6 rounded-xl border border-slate-800 shadow-sm text-white flex flex-col justify-between min-w-0" data-kpi-card>
            <div>
                <div class="flex items-center justify-between gap-3 mb-3">
                    <?php if ($focalRequest): ?>
                        <span class="inline-flex items-center gap-2 px-2.5 py-1 rounded-md bg-white/10 text-white text-xs font-medium border border-white/10">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-400" aria-hidden="true"></span>
                            Đơn chờ duyệt ưu tiên
                        </span>
                        <span class="text-xs font-medium text-blue-300 bg-blue-500/20 px-2.5 py-1 rounded-md border border-blue-400/30">
                            <?= $focalRequest['topic_type'] === 'thesis' ? 'Khóa luận TN' : 'Thực tập TN' ?>
                        </span>
                    <?php else: ?>
                        <span class="inline-flex items-center gap-2 px-2.5 py-1 rounded-md bg-white/10 text-white text-xs font-medium border border-white/10">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400" aria-hidden="true"></span>
                            Hòm thư xét duyệt
                        </span>
                        <span class="text-xs font-medium text-emerald-300 bg-emerald-950/60 px-2.5 py-1 rounded-md border border-emerald-800">
                            Hoàn tất 100%
                        </span>
                    <?php endif; ?>
                </div>

                <?php if ($focalRequest): ?>
                    <h2 class="text-xl font-semibold font-headline mb-2.5 line-clamp-2 leading-snug text-white" title="<?= htmlE($focalRequest['topic_title']) ?>">
                        <?= htmlE($focalRequest['topic_title']) ?>
                    </h2>
                    <div class="flex flex-wrap items-center gap-y-1.5 gap-x-3 text-xs text-slate-300 mb-5">
                        <span class="flex items-center gap-1.5 text-white font-medium">
                            <span class="material-symbols-outlined text-base text-blue-400" aria-hidden="true">person</span>
                            <?= htmlE($focalRequest['full_name']) ?> (<span class="font-mono tabular-nums"><?= htmlE($focalRequest['username']) ?></span>)
                        </span>
                        <span class="text-slate-600">·</span>
                        <span class="flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-base text-blue-300" aria-hidden="true">school</span>
                            Lớp: <?= htmlE($focalRequest['class_name'] ?? 'CNTT') ?>
                        </span>
                        <span class="text-slate-600">·</span>
                        <span class="flex items-center gap-1.5 tabular-nums">
                            <span class="material-symbols-outlined text-base text-amber-400" aria-hidden="true">schedule</span>
                            <?= date('H:i - d/m/Y', strtotime((string)$focalRequest['registration_date'])) ?>
                        </span>
                    </div>
                <?php else: ?>
                    <h2 class="text-xl font-semibold font-headline mb-1.5 text-white">Hòm thư trống</h2>
                    <p class="text-slate-400 text-sm max-w-sm mb-5">
                        Tất cả nguyện vọng đăng ký đề tài hướng dẫn của sinh viên đã được xét duyệt hoàn tất. Không có đơn nào đang chờ xử lý.
                    </p>
                <?php endif; ?>
            </div>

            <div class="pt-4 border-t border-slate-800 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <span class="text-xs text-slate-400 font-medium">Hàng đợi:</span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md tabular-nums <?= $totalPending > 0 ? 'bg-amber-500 text-slate-900' : 'bg-emerald-600 text-white' ?> text-xs font-semibold">
                        <span class="w-1.5 h-1.5 rounded-full <?= $totalPending > 0 ? 'bg-slate-900' : 'bg-white' ?>" aria-hidden="true"></span>
                        <?= $totalPending ?> đơn chờ
                    </span>
                </div>

                <?php if ($focalRequest): ?>
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="openDetailModal('reg_<?= (int)$focalRequest['id'] ?>')" class="min-h-[44px] lg:min-h-0 px-3.5 py-2 bg-white/10 border border-white/10 rounded-lg font-medium text-xs hover:bg-white hover:text-slate-900 transition-colors duration-150 flex items-center gap-1.5 cursor-pointer">
                            <span class="material-symbols-outlined text-sm" aria-hidden="true">visibility</span> Chi tiết
                        </button>
                        <form method="POST" class="inline">
                            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                            <input type="hidden" name="reg_id" value="<?= (int)$focalRequest['id'] ?>">
                            <button type="submit" name="action" value="approve" class="min-h-[44px] lg:min-h-0 px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg font-semibold text-xs transition-colors duration-150 flex items-center gap-1.5 shadow-sm border-none cursor-pointer">
                                <span class="material-symbols-outlined text-sm" aria-hidden="true">check</span> Duyệt nhanh
                            </button>
                        </form>
                    </div>
                <?php else: ?>
                    <a href="students.php" class="min-h-[44px] lg:min-h-0 px-3.5 py-2 bg-white/10 border border-white/10 rounded-lg font-medium text-xs hover:bg-white hover:text-slate-900 transition-colors duration-150 flex items-center gap-1.5 no-underline">
                        <span class="material-symbols-outlined text-sm" aria-hidden="true">groups</span> Danh sách sinh viên HD
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- B. Metric 1: Đơn Đề tài Học vụ chờ duyệt -->
        <div class="st-kpi-card bg-white dark:bg-slate-900 p-6 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm hover:border-slate-300 dark:hover:border-slate-700 transition-colors duration-150 flex flex-col justify-between min-w-0" data-kpi-card>
            <div>
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs text-slate-500 dark:text-slate-400 font-medium">Đơn học vụ chờ duyệt</span>
                    <div class="w-9 h-9 bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-blue-800 rounded-lg flex items-center justify-center">
                        <span class="material-symbols-outlined text-lg" aria-hidden="true">playlist_add_check</span>
                    </div>
                </div>
                <p class="text-3xl font-semibold text-slate-900 dark:text-white leading-none mb-1.5 tabular-nums"><?= count($regs) ?></p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mb-0">Đơn đăng ký học vụ</p>
            </div>
            <div class="pt-4 mt-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between text-xs text-slate-600 dark:text-slate-400 font-medium tabular-nums">
                <span>ĐATN: <strong class="text-slate-900 dark:text-white font-semibold"><?= $countThesis ?></strong></span>
                <span class="text-slate-300 dark:text-slate-600">·</span>
                <span>TTTN: <strong class="text-slate-900 dark:text-white font-semibold"><?= $countInternship ?></strong></span>
            </div>
        </div>

        <!-- C. Metric 2: Đơn Doanh nghiệp B2B Dual-Approval -->
        <div class="st-kpi-card bg-white dark:bg-slate-900 p-6 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm hover:border-slate-300 dark:hover:border-slate-700 transition-colors duration-150 flex flex-col justify-between min-w-0" data-kpi-card>
            <div>
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs text-slate-500 dark:text-slate-400 font-medium">Thực tập B2B (Dual-Approval)</span>
                    <div class="w-9 h-9 bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700 rounded-lg flex items-center justify-center">
                        <span class="material-symbols-outlined text-lg" aria-hidden="true">corporate_fare</span>
                    </div>
                </div>
                <p class="text-3xl font-semibold text-slate-900 dark:text-white leading-none mb-1.5 tabular-nums"><?= $countB2b ?></p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mb-0">Đề nghị hợp tác doanh nghiệp</p>
            </div>
            <div class="pt-4 mt-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between text-xs text-slate-600 dark:text-slate-400 font-medium tabular-nums">
                <span>DN đã duyệt: <strong class="text-blue-700 dark:text-blue-400 font-semibold"><?= $countB2b ?></strong></span>
                <span>Chờ GV: <strong class="text-amber-700 dark:text-amber-400 font-semibold"><?= $countB2b ?></strong></span>
            </div>
        </div>

    </div>

    <!-- ===================================================================== -->
    <!-- 3. SEGMENTED TOOLBAR                                                  -->
    <!-- ===================================================================== -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-3 sm:p-4 rounded-xl shadow-sm flex flex-wrap items-center justify-between gap-3 sticky top-[4.75rem] lg:top-[5.25rem] z-20 min-w-0">
        
        <!-- Segmented Control Buttons (Left) -->
        <div class="flex items-center gap-1 p-1 bg-slate-100 dark:bg-slate-800 rounded-lg border border-slate-200 dark:border-slate-700 overflow-x-auto no-scrollbar w-full xl:w-auto xl:flex-1 max-w-full min-w-0">
            <button type="button" data-tab="all" onclick="filterRegistrations('all', this)" class="reg-filter-btn min-h-[44px] lg:min-h-0 border-none bg-white dark:bg-slate-900 px-3.5 py-2 rounded-md text-blue-700 dark:text-blue-400 shadow-sm text-xs font-semibold transition-colors duration-150 outline-none whitespace-nowrap shrink-0 cursor-pointer tabular-nums">
                Tất cả (<?= $totalPending ?>)
            </button>
            <button type="button" data-tab="thesis" onclick="filterRegistrations('thesis', this)" class="reg-filter-btn min-h-[44px] lg:min-h-0 border-none bg-transparent px-3.5 py-2 rounded-md text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors duration-150 outline-none whitespace-nowrap shrink-0 cursor-pointer tabular-nums">
                Đồ án TN (<?= $countThesis ?>)
            </button>
            <button type="button" data-tab="internship" onclick="filterRegistrations('internship', this)" class="reg-filter-btn min-h-[44px] lg:min-h-0 border-none bg-transparent px-3.5 py-2 rounded-md text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors duration-150 outline-none whitespace-nowrap shrink-0 cursor-pointer tabular-nums">
                Thực tập TN (<?= $countInternship ?>)
            </button>
            <button type="button" data-tab="course_project" onclick="filterRegistrations('course_project', this)" class="reg-filter-btn min-h-[44px] lg:min-h-0 border-none bg-transparent px-3.5 py-2 rounded-md text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors duration-150 outline-none whitespace-nowrap shrink-0 cursor-pointer tabular-nums">
                Đồ án HP (<?= $countCourseProject ?>)
            </button>
            <button type="button" data-tab="b2b" onclick="filterRegistrations('b2b', this)" class="reg-filter-btn min-h-[44px] lg:min-h-0 border-none bg-transparent px-3.5 py-2 rounded-md text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors duration-150 outline-none whitespace-nowrap shrink-0 cursor-pointer tabular-nums">
                Doanh nghiệp B2B (<?= $countB2b ?>)
            </button>
            <button type="button" data-tab="approved" onclick="filterRegistrations('approved', this)" class="reg-filter-btn min-h-[44px] lg:min-h-0 border-none bg-transparent px-3.5 py-2 rounded-md text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors duration-150 outline-none whitespace-nowrap shrink-0 cursor-pointer tabular-nums">
                Đã duyệt gần đây (<?= $totalApproved ?>)
            </button>
        </div>

        <!-- Search Bar & Program Filter (Right) -->
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 w-full xl:w-auto xl:max-w-lg shrink-0 min-w-0">
            <div class="relative flex-1 group min-w-0">
                <div class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                    <span class="material-symbols-outlined text-lg" aria-hidden="true">search</span>
                </div>
                <input 
                    type="text" 
                    id="registrationSearch" 
                    aria-label="Tìm kiếm đơn đăng ký theo tên sinh viên, MSSV hoặc đề tài"
                    placeholder="Tìm sinh viên, MSSV, đề tài..." 
                    class="w-full min-h-[44px] lg:min-h-0 pl-10 pr-4 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs sm:text-sm font-medium text-slate-800 dark:text-slate-100 placeholder:text-slate-400 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-colors duration-150 outline-none"
                />
            </div>

            <select 
                id="registrationTypeFilter" 
                aria-label="Lọc theo loại hình đề tài"
                onchange="applyRegistrationFilters()" 
                class="min-h-[44px] lg:min-h-0 py-2 px-3.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-medium text-slate-700 dark:text-slate-100 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-colors duration-150 outline-none cursor-pointer shrink-0"
            >
                <option value="">Tất cả loại</option>
                <option value="thesis">Đồ án TN</option>
                <option value="internship">Thực tập TN</option>
                <option value="course_project">Đồ án học phần</option>
                <option value="b2b">Doanh nghiệp B2B</option>
            </select>
        </div>

    </div>

    <!-- ===================================================================== -->
    <!-- 4. REGISTRATION CARDS GRID                                            -->
    <!-- ===================================================================== -->
    <div id="registrationsGrid" class="grid grid-cols-1 xl:grid-cols-2 gap-6">

        <!-- A. TRADITIONAL PENDING REGISTRATIONS -->
        <?php foreach ($regs as $r): ?>
            <?php 
                $regId = (int)$r['id'];
                $progType = (string)$r['topic_type'];
                $isThesis = ($progType === 'thesis');
                $isCourseProject = ($progType === 'course_project');
                $chipClass = $isCourseProject
                    ? 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700'
                    : ($isThesis ? 'bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border-blue-200 dark:border-blue-800' : 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border-emerald-200 dark:border-emerald-800');
                $chipIcon = $isCourseProject ? 'layers' : ($isThesis ? 'school' : 'domain');
                $chipLabel = $isCourseProject
                    ? ('Đồ án HP' . (!empty($r['course_code']) ? ' · ' . (string)$r['course_code'] : '') . (!empty($r['section_code']) ? ' (' . (string)$r['section_code'] . ')' : ''))
                    : ($isThesis ? 'Đồ án Tốt nghiệp' : 'Thực tập Tốt nghiệp');
            ?>
            <div 
                class="reg-card bg-white dark:bg-slate-900 rounded-xl p-6 border border-slate-200 dark:border-slate-800 shadow-sm hover:border-slate-300 dark:hover:border-slate-700 transition-colors duration-150 flex flex-col justify-between min-w-0"
                data-scope="pending"
                data-type="<?= htmlE($progType) ?>"
                data-search="<?= htmlE(mb_strtolower($r['full_name'] . ' ' . $r['username'] . ' ' . $r['topic_title'] . ' ' . ($r['class_name'] ?? '') . ' ' . $r['email'] . ' ' . ($r['course_code'] ?? '') . ' ' . ($r['section_code'] ?? '') . ' ' . ($r['group_code'] ?? ''), 'UTF-8')) ?>"
            >
                <div>
                    <!-- Top Status Chips -->
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md <?= $chipClass ?> text-xs font-medium border">
                                <span class="material-symbols-outlined text-xs" aria-hidden="true"><?= $chipIcon ?></span>
                                <?= htmlE($chipLabel) ?>
                            </span>
                            <?php if (!empty($r['group_code'])): ?>
                                <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-slate-900 text-white text-xs font-medium">
                                    Nhóm <?= htmlE((string)$r['group_code']) ?>
                                </span>
                            <?php endif; ?>
                            <?php if (!empty($r['parent_registration_id'])): ?>
                                <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700 text-xs font-medium">
                                    Kế thừa #<?= (int)$r['parent_registration_id'] ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400 text-xs font-medium border border-amber-200 dark:border-amber-800">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500" aria-hidden="true"></span> Chờ duyệt
                        </span>
                    </div>

                    <!-- Candidate Student Box -->
                    <div class="flex items-center gap-3.5 p-4 bg-slate-50 dark:bg-slate-800/60 rounded-xl border border-slate-200/70 dark:border-slate-700 mb-4">
                        <div class="w-11 h-11 rounded-lg bg-slate-900 text-white font-semibold flex items-center justify-center text-base shrink-0">
                            <?= mb_substr(htmlE($r['full_name']), 0, 1) ?>
                        </div>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-base font-semibold text-slate-900 dark:text-white font-headline leading-tight truncate mb-0"><?= htmlE($r['full_name']) ?></h3>
                            <div class="flex flex-wrap items-center gap-2 mt-1">
                                <span class="text-xs font-mono font-medium text-slate-500 dark:text-slate-400 tabular-nums"><?= htmlE($r['username']) ?></span>
                                <span class="text-slate-300 dark:text-slate-600">·</span>
                                <span class="text-xs font-medium text-blue-700 dark:text-blue-400">Lớp: <?= htmlE($r['class_name'] ?? 'CNTT') ?></span>
                                <?php if (!empty($r['gpa']) && $r['gpa'] > 0): ?>
                                    <span class="text-slate-300 dark:text-slate-600">·</span>
                                    <span class="text-xs text-slate-500 dark:text-slate-400 tabular-nums">GPA: <strong class="text-slate-900 dark:text-white font-semibold"><?= number_format((float)$r['gpa'], 2) ?></strong></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Topic Details Box -->
                    <div class="mb-4">
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Đề tài đăng ký</p>
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white font-headline leading-snug mb-1.5 line-clamp-2" title="<?= htmlE($r['topic_title']) ?>">
                            <?= htmlE($r['topic_title']) ?>
                        </h2>
                        <?php if (!empty($r['topic_desc'])): ?>
                            <p class="text-xs text-slate-500 dark:text-slate-400 line-clamp-2 leading-relaxed mb-0">
                                <?= htmlE($r['topic_desc']) ?>
                            </p>
                        <?php endif; ?>
                    </div>

                    <!-- Submission Timeline Strip -->
                    <div class="bg-slate-50 dark:bg-slate-800/60 rounded-xl p-3.5 mb-5 border border-slate-200/70 dark:border-slate-700 flex items-center justify-between text-xs text-slate-600 dark:text-slate-300 font-medium tabular-nums">
                        <span class="flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-base text-blue-700 dark:text-blue-400" aria-hidden="true">schedule</span>
                            Thời gian nộp đơn: <?= date('H:i - d/m/Y', strtotime((string)$r['registration_date'])) ?>
                        </span>
                        <span class="text-xs font-mono text-slate-500">Mã ĐK: #<?= $regId ?></span>
                    </div>
                </div>

                <!-- Action Bar -->
                <div class="pt-4 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
                    <button type="button" onclick="openDetailModal('reg_<?= $regId ?>')" class="min-h-[44px] lg:min-h-0 px-3.5 py-2 rounded-lg bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-medium text-xs transition-colors duration-150 flex items-center gap-1.5 cursor-pointer">
                        <span class="material-symbols-outlined text-base" aria-hidden="true">visibility</span> Chi tiết
                    </button>

                    <form method="POST" class="flex items-center gap-2">
                        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                        <input type="hidden" name="reg_id" value="<?= $regId ?>">

                        <button type="button" data-reg-id="<?= $regId ?>" data-student-name="<?= htmlE($r['full_name']) ?>" class="btn-reject-reg min-h-[44px] lg:min-h-0 px-3.5 py-2 bg-white dark:bg-slate-800 border border-rose-200 dark:border-rose-800 text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 font-semibold text-xs rounded-lg transition-colors duration-150 flex items-center gap-1.5 cursor-pointer">
                            <span class="material-symbols-outlined text-base" aria-hidden="true">close</span> Từ chối
                        </button>
                        <button type="submit" name="action" value="approve" class="min-h-[44px] lg:min-h-0 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs rounded-lg shadow-sm transition-colors duration-150 flex items-center gap-1.5 border-none cursor-pointer">
                            <span class="material-symbols-outlined text-base" aria-hidden="true">check</span> Duyệt hướng dẫn
                        </button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>

        <!-- B. B2B ENTERPRISE TOPIC APPLICATIONS -->
        <?php foreach ($b2b_apps as $b): ?>
            <?php 
                $appId = (int)$b['id'];
                $matchScore = (float)$b['match_score'];
            ?>
            <div 
                class="reg-card bg-white dark:bg-slate-900 rounded-xl p-6 border border-slate-200 dark:border-slate-800 shadow-sm hover:border-slate-300 dark:hover:border-slate-700 transition-colors duration-150 flex flex-col justify-between min-w-0"
                data-scope="pending"
                data-type="b2b"
                data-search="<?= htmlE(mb_strtolower($b['full_name'] . ' ' . $b['username'] . ' ' . $b['topic_title'] . ' ' . $b['enterprise_name'] . ' ' . ($b['class_name'] ?? ''), 'UTF-8')) ?>"
            >
                <div>
                    <!-- Top Status Chips -->
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 text-xs font-medium border border-blue-200 dark:border-blue-800">
                                <span class="material-symbols-outlined text-xs" aria-hidden="true">corporate_fare</span> Thực tập B2B
                            </span>
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-800 text-xs font-medium tabular-nums">
                                <?= $matchScore ?>% phù hợp
                            </span>
                        </div>

                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-medium border border-slate-200 dark:border-slate-700">
                            <span class="w-1.5 h-1.5 rounded-full bg-blue-600" aria-hidden="true"></span> Chờ Dual-Approval
                        </span>
                    </div>

                    <!-- Candidate Student Box -->
                    <div class="flex items-center gap-3.5 p-4 bg-slate-50 dark:bg-slate-800/60 rounded-xl border border-slate-200/70 dark:border-slate-700 mb-4">
                        <div class="w-11 h-11 rounded-lg bg-slate-900 text-white font-semibold flex items-center justify-center text-base shrink-0">
                            <?= mb_substr(htmlE($b['full_name']), 0, 1) ?>
                        </div>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-base font-semibold text-slate-900 dark:text-white font-headline leading-tight truncate mb-0"><?= htmlE($b['full_name']) ?></h3>
                            <div class="flex flex-wrap items-center gap-2 mt-1">
                                <span class="text-xs font-mono font-medium text-slate-500 dark:text-slate-400 tabular-nums"><?= htmlE($b['username']) ?></span>
                                <span class="text-slate-300 dark:text-slate-600">·</span>
                                <span class="text-xs font-medium text-blue-700 dark:text-blue-400">Lớp: <?= htmlE($b['class_name'] ?? 'CNTT') ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- Enterprise & Topic Box -->
                    <div class="mb-4">
                        <div class="flex items-center gap-1.5 mb-1">
                            <span class="material-symbols-outlined text-base text-blue-700 dark:text-blue-400" aria-hidden="true">business</span>
                            <span class="text-xs font-semibold text-slate-700 dark:text-slate-300"><?= htmlE($b['enterprise_name']) ?></span>
                        </div>
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white font-headline leading-snug mb-1.5 line-clamp-2" title="<?= htmlE($b['topic_title']) ?>">
                            <?= htmlE($b['topic_title']) ?>
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 line-clamp-2 leading-relaxed mb-0">
                            <?= htmlE($b['topic_desc'] ?? 'Đề tài hợp tác nghiên cứu cùng doanh nghiệp đối tác.') ?>
                        </p>
                    </div>

                    <!-- Submission Timeline Strip -->
                    <div class="bg-slate-50 dark:bg-slate-800/60 rounded-xl p-3.5 mb-5 border border-slate-200/70 dark:border-slate-700 flex items-center justify-between text-xs text-slate-600 dark:text-slate-300 font-medium tabular-nums">
                        <span class="flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-base text-blue-700 dark:text-blue-400" aria-hidden="true">schedule</span>
                            Ngày nộp hồ sơ: <?= date('H:i - d/m/Y', strtotime((string)$b['application_date'])) ?>
                        </span>
                        <span class="text-xs font-mono text-slate-500">Hồ sơ B2B #<?= $appId ?></span>
                    </div>
                </div>

                <!-- Action Bar -->
                <div class="pt-4 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
                    <button type="button" onclick="openDetailModal('b2b_<?= $appId ?>')" class="min-h-[44px] lg:min-h-0 px-3.5 py-2 rounded-lg bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-medium text-xs transition-colors duration-150 flex items-center gap-1.5 cursor-pointer">
                        <span class="material-symbols-outlined text-base" aria-hidden="true">visibility</span> Chi tiết
                    </button>

                    <div class="flex items-center gap-2">
                        <form method="POST" class="inline">
                            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                            <input type="hidden" name="app_id" value="<?= $appId ?>">
                            <button type="submit" name="action_b2b" value="reject" onclick="return confirm('Bạn chắc chắn muốn bác bỏ ứng tuyển B2B này?');" class="min-h-[44px] lg:min-h-0 px-3.5 py-2 bg-white dark:bg-slate-800 border border-rose-200 dark:border-rose-800 text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 font-semibold text-xs rounded-lg transition-colors duration-150 flex items-center gap-1.5 cursor-pointer">
                                <span class="material-symbols-outlined text-base" aria-hidden="true">close</span> Bác bỏ
                            </button>
                        </form>
                        <button type="button"
                                data-app-id="<?= $appId ?>"
                                data-student-name="<?= htmlE($b['full_name']) ?>"
                                data-topic-title="<?= htmlE($b['topic_title']) ?>"
                                data-academic-reg-id="<?= (int)($b['academic_registration_id'] ?? 0) ?>"
                                data-academic-topic="<?= htmlE((string)($b['academic_topic_title'] ?? '')) ?>"
                                class="btn-open-b2b min-h-[44px] lg:min-h-0 px-4 py-2 bg-blue-700 hover:bg-blue-600 text-white font-semibold text-xs rounded-lg shadow-sm transition-colors duration-150 flex items-center gap-1.5 border-none cursor-pointer">
                            <span class="material-symbols-outlined text-base" aria-hidden="true">verified</span> Duyệt B2B
                        </button>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>

        <!-- C. RECENTLY APPROVED REGISTRATIONS (HISTORY VIEW) -->
        <?php foreach ($approvedRegs as $ar): ?>
            <?php 
                $regId = (int)$ar['id'];
                $progType = (string)$ar['topic_type'];
                $isThesis = ($progType === 'thesis');
                $isCourseProject = ($progType === 'course_project');
                $chipClass = $isCourseProject
                    ? 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700'
                    : ($isThesis ? 'bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border-blue-200 dark:border-blue-800' : 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border-emerald-200 dark:border-emerald-800');
                $chipIcon = $isCourseProject ? 'layers' : ($isThesis ? 'school' : 'domain');
                $chipLabel = $isCourseProject
                    ? ('Đồ án HP' . (!empty($ar['course_code']) ? ' · ' . (string)$ar['course_code'] : '') . (!empty($ar['section_code']) ? ' (' . (string)$ar['section_code'] . ')' : ''))
                    : ($isThesis ? 'Đồ án Tốt nghiệp' : 'Thực tập Tốt nghiệp');
            ?>
            <div 
                class="reg-card bg-white dark:bg-slate-900 rounded-xl p-6 border border-slate-200 dark:border-slate-800 shadow-sm hover:border-slate-300 dark:hover:border-slate-700 transition-colors duration-150 flex flex-col justify-between min-w-0"
                data-scope="approved"
                data-type="<?= htmlE($progType) ?>"
                data-search="<?= htmlE(mb_strtolower($ar['full_name'] . ' ' . $ar['username'] . ' ' . $ar['topic_title'] . ' ' . ($ar['class_name'] ?? '') . ' ' . ($ar['course_code'] ?? '') . ' ' . ($ar['section_code'] ?? '') . ' ' . ($ar['group_code'] ?? ''), 'UTF-8')) ?>"
                style="display: none;"
            >
                <div>
                    <!-- Top Status Chips -->
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md <?= $chipClass ?> text-xs font-medium border">
                                <span class="material-symbols-outlined text-xs" aria-hidden="true"><?= $chipIcon ?></span>
                                <?= htmlE($chipLabel) ?>
                            </span>
                            <?php if (!empty($ar['group_code'])): ?>
                                <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-slate-900 text-white text-xs font-medium">
                                    Nhóm <?= htmlE((string)$ar['group_code']) ?>
                                </span>
                            <?php endif; ?>
                            <?php if (!empty($ar['parent_registration_id'])): ?>
                                <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700 text-xs font-medium">
                                    Kế thừa #<?= (int)$ar['parent_registration_id'] ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-slate-900 text-white text-xs font-medium shadow-sm">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400" aria-hidden="true"></span> Đã duyệt hướng dẫn
                        </span>
                    </div>

                    <!-- Candidate Student Box -->
                    <div class="flex items-center gap-3.5 p-4 bg-slate-50 dark:bg-slate-800/60 rounded-xl border border-slate-200/70 dark:border-slate-700 mb-4">
                        <div class="w-11 h-11 rounded-lg bg-emerald-600 text-white font-semibold flex items-center justify-center text-base shrink-0">
                            <?= mb_substr(htmlE($ar['full_name']), 0, 1) ?>
                        </div>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-base font-semibold text-slate-900 dark:text-white font-headline leading-tight truncate mb-0"><?= htmlE($ar['full_name']) ?></h3>
                            <p class="text-xs font-mono font-medium text-slate-500 dark:text-slate-400 tabular-nums mt-1 mb-0"><?= htmlE($ar['username']) ?> · Lớp: <?= htmlE($ar['class_name'] ?? 'CNTT') ?></p>
                        </div>
                    </div>

                    <!-- Topic Details Box -->
                    <div class="mb-4">
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Đề tài đã phê duyệt</p>
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white font-headline leading-snug mb-1.5 line-clamp-2" title="<?= htmlE($ar['topic_title']) ?>">
                            <?= htmlE($ar['topic_title']) ?>
                        </h2>
                    </div>

                    <!-- Submission Timeline Strip -->
                    <div class="bg-slate-50 dark:bg-slate-800/60 rounded-xl p-3.5 mb-5 border border-slate-200/70 dark:border-slate-700 flex items-center justify-between text-xs text-slate-600 dark:text-slate-300 font-medium">
                        <span class="flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-base text-emerald-600" aria-hidden="true">check_circle</span>
                            Đã chấp thuận hướng dẫn
                        </span>
                        <span class="text-xs font-mono text-slate-500 tabular-nums">Mã ĐK: #<?= $regId ?></span>
                    </div>
                </div>

                <!-- Action Bar -->
                <div class="pt-4 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
                    <button type="button" onclick="openDetailModal('appr_<?= $regId ?>')" class="min-h-[44px] lg:min-h-0 px-3.5 py-2 rounded-lg bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-medium text-xs transition-colors duration-150 flex items-center gap-1.5 cursor-pointer">
                        <span class="material-symbols-outlined text-base" aria-hidden="true">visibility</span> Chi tiết
                    </button>
                    <a href="submissions.php?student=<?= htmlE($ar['username']) ?>" class="min-h-[44px] lg:min-h-0 px-4 py-2 bg-blue-700 hover:bg-blue-600 text-white font-semibold text-xs rounded-lg shadow-sm transition-colors duration-150 flex items-center gap-1.5 no-underline">
                        <span class="material-symbols-outlined text-base" aria-hidden="true">trending_up</span> Theo dõi tiến độ
                    </a>
                </div>
            </div>
        <?php endforeach; ?>

    </div>

    <!-- Empty State for Filters / Zero Records -->
    <div id="registrationEmptyState" class="<?= $totalPending === 0 ? '' : 'hidden' ?> text-center py-14 bg-white dark:bg-slate-900 rounded-xl border border-dashed border-slate-200 dark:border-slate-800 shadow-sm p-8">
        <div class="w-16 h-16 rounded-xl bg-slate-50 dark:bg-slate-800 text-slate-400 flex items-center justify-center mx-auto mb-4 border border-slate-200 dark:border-slate-700">
            <span class="material-symbols-outlined text-3xl" aria-hidden="true">inventory_2</span>
        </div>
        <h2 class="text-xl font-semibold font-headline text-slate-900 dark:text-white mb-2">Không có yêu cầu đăng ký nào</h2>
        <p class="text-slate-500 dark:text-slate-400 max-w-md mx-auto text-sm leading-relaxed">
            Hiện tại không có đơn đăng ký đề tài hoặc hồ sơ B2B nào đang chờ xét duyệt trong phạm vi bộ lọc đã chọn.
        </p>
        <button type="button" onclick="resetRegistrationFilters()" class="min-h-[44px] mt-5 px-5 py-2.5 bg-blue-700 hover:bg-blue-600 text-white font-semibold text-xs rounded-lg shadow-sm transition-colors duration-150 border-none cursor-pointer">
            Khôi phục bộ lọc ban đầu
        </button>
    </div>

</div>

<!-- ========================================================================= -->
<!-- 5. INTERACTIVE STUDENT & TOPIC DETAIL MODAL                               -->
<!-- ========================================================================= -->
<div id="regDetailModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4 bg-slate-900/60" onclick="if(event.target === this) closeDetailModal()">
    <div class="bg-white dark:bg-slate-900 rounded-2xl max-w-3xl w-full shadow-sm border border-slate-200 dark:border-slate-800 overflow-hidden flex flex-col max-h-[90vh]">

        <!-- Modal Header -->
        <div class="p-6 bg-slate-900 text-white flex items-start justify-between border-b border-slate-800">
            <div>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-white/10 text-slate-200 text-xs font-medium mb-2.5 border border-white/10">
                    <span class="material-symbols-outlined text-sm" aria-hidden="true">assignment_ind</span> Chi tiết đơn đăng ký đề tài
                </span>
                <h2 id="modalTopicTitle" class="text-xl font-semibold font-headline text-white leading-snug mb-0">
                    Tên đề tài
                </h2>
            </div>
            <button type="button" onclick="closeDetailModal()" aria-label="Đóng chi tiết đơn đăng ký" class="w-11 h-11 lg:w-9 lg:h-9 rounded-lg bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-colors duration-150 shrink-0 ml-4 border-none cursor-pointer">
                <span class="material-symbols-outlined text-lg" aria-hidden="true">close</span>
            </button>
        </div>

        <!-- Modal Scrollable Body -->
        <div class="p-6 overflow-y-auto flex-1 custom-scrollbar space-y-6">
            <!-- Student Dossier Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="p-4 bg-slate-50 dark:bg-slate-800/60 rounded-xl border border-slate-200 dark:border-slate-700">
                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400 block mb-1.5">Sinh viên đăng ký</span>
                    <h3 id="modalStudentName" class="text-base font-semibold text-slate-900 dark:text-white font-headline mb-0">--</h3>
                    <p id="modalStudentCode" class="text-xs font-mono font-medium text-slate-500 dark:text-slate-400 mt-1 mb-0">--</p>
                    <p id="modalStudentEmail" class="text-xs text-slate-500 dark:text-slate-400 mt-1 mb-0 truncate">--</p>
                </div>
                <div class="p-4 bg-slate-50 dark:bg-slate-800/60 rounded-xl border border-slate-200 dark:border-slate-700">
                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400 block mb-1.5">Thông tin học vụ</span>
                    <div class="flex items-center justify-between text-xs font-medium text-slate-600 dark:text-slate-300 py-1 border-b border-slate-200 dark:border-slate-700">
                        <span>Lớp quản lý:</span>
                        <strong id="modalStudentClass" class="text-slate-900 dark:text-white font-semibold">--</strong>
                    </div>
                    <div class="flex items-center justify-between text-xs font-medium text-slate-600 dark:text-slate-300 py-1 border-b border-slate-200 dark:border-slate-700">
                        <span>Điểm GPA tích lũy:</span>
                        <strong id="modalStudentGpa" class="text-slate-900 dark:text-white font-semibold tabular-nums">--</strong>
                    </div>
                    <div class="flex items-center justify-between text-xs font-medium text-slate-600 dark:text-slate-300 py-1">
                        <span>Tín chỉ tích lũy:</span>
                        <strong id="modalStudentCredits" class="text-slate-900 dark:text-white font-semibold tabular-nums">--</strong>
                    </div>
                </div>
            </div>

            <!-- Topic Description -->
            <div>
                <h3 class="text-xs font-semibold text-slate-600 dark:text-slate-300 mb-2 flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-base text-blue-700 dark:text-blue-400" aria-hidden="true">subject</span> Tóm tắt đề tài &amp; mục tiêu thực hiện
                </h3>
                <div id="modalTopicDesc" class="p-4 bg-slate-50 dark:bg-slate-800/60 rounded-xl border border-slate-200 dark:border-slate-700 text-xs text-slate-700 dark:text-slate-300 leading-relaxed max-h-56 overflow-y-auto">
                    --
                </div>
            </div>

            <!-- Inviolable Academic Regulation Notice -->
            <div class="p-4 bg-blue-50 dark:bg-blue-950/40 rounded-xl border border-blue-200 dark:border-blue-800 text-xs text-slate-700 dark:text-slate-200 leading-relaxed">
                <strong class="font-semibold text-slate-900 dark:text-white block mb-1 text-xs">Quy định học thuật phê duyệt (M5.3):</strong>
                Khi giảng viên chấp thuận đơn đăng ký, hệ thống sẽ tự động khởi tạo chuỗi báo cáo tuần (W1..W10) cho sinh viên và xác lập quyền giám sát học vụ theo phân cấp chính thức của Trường.
            </div>
        </div>

        <!-- Modal Footer -->
        <div class="p-5 bg-slate-50 dark:bg-slate-800/60 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between gap-3">
            <button type="button" onclick="closeDetailModal()" class="px-5 py-2.5 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-medium text-xs hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors duration-150 cursor-pointer">
                Đóng
            </button>
            <div id="modalActionContainer" class="flex items-center gap-2.5">
                <!-- Injected via Javascript -->
            </div>
        </div>

    </div>
</div>

<!-- ========================================================================= -->
<!-- 6. B2B DUAL-APPROVAL CONFIRMATION MODAL                                   -->
<!-- ========================================================================= -->
<div id="b2bConfirmModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4 bg-slate-900/60" onclick="if(event.target === this) closeB2BModal()">
    <div class="bg-white dark:bg-slate-900 rounded-2xl max-w-xl w-full shadow-sm border border-slate-200 dark:border-slate-800 overflow-hidden flex flex-col">

        <div class="p-6 bg-slate-900 text-white flex items-start justify-between border-b border-slate-800">
            <div>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-white/10 text-slate-200 text-xs font-medium mb-2 border border-white/10">
                    <span class="material-symbols-outlined text-sm" aria-hidden="true">verified</span> Xác nhận Dual-Approval B2B
                </span>
                <h2 class="text-lg font-semibold font-headline text-white mb-0" id="b2bModalStudentName">
                    Sinh viên
                </h2>
            </div>
            <button type="button" onclick="closeB2BModal()" aria-label="Đóng xác nhận Dual-Approval B2B" class="w-11 h-11 lg:w-9 lg:h-9 rounded-lg bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-colors duration-150 border-none cursor-pointer">
                <span class="material-symbols-outlined text-lg" aria-hidden="true">close</span>
            </button>
        </div>

        <form method="POST" class="p-6 space-y-5">
            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
            <input type="hidden" name="action_b2b" value="approve">
            <input type="hidden" name="app_id" id="b2bModalAppId" value="0">

            <div class="p-4 bg-blue-50 dark:bg-blue-950/40 rounded-xl border border-blue-200 dark:border-blue-800 text-xs text-slate-800 dark:text-slate-200 leading-relaxed">
                Đề tài: <strong id="b2bModalTopicTitle" class="font-semibold">--</strong>
            </div>

            <div>
                <p class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">
                    Hồ sơ đăng ký thực tập học thuật liên kết
                </p>
                <input type="hidden" id="b2bAcademicRegId" name="academic_registration_id" value="0" />
                <div id="b2bAcademicRegSummary" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-medium text-slate-800 dark:text-slate-100 tabular-nums">
                    Đang tự động đối soát hồ sơ thực tập đã duyệt...
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="b2bInternshipStart" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">
                        Ngày bắt đầu <span class="text-rose-500">*</span>
                    </label>
                    <input 
                        id="b2bInternshipStart"
                        type="date" 
                        name="internship_start" 
                        required 
                        class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-sm font-medium tabular-nums text-slate-800 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-800 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-colors duration-150 outline-none"
                    />
                </div>
                <div>
                    <label for="b2bInternshipEnd" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">
                        Ngày kết thúc <span class="text-rose-500">*</span>
                    </label>
                    <input 
                        id="b2bInternshipEnd"
                        type="date" 
                        name="internship_end" 
                        required 
                        class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-sm font-medium tabular-nums text-slate-800 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-800 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-colors duration-150 outline-none"
                    />
                </div>
            </div>

            <div class="pt-3 flex items-center justify-end gap-2.5">
                <button type="button" onclick="closeB2BModal()" class="px-4 py-2 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-medium text-xs hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors duration-150 cursor-pointer">
                    Hủy
                </button>
                <button type="submit" class="px-5 py-2 bg-blue-700 hover:bg-blue-600 text-white font-semibold text-xs rounded-lg shadow-sm transition-colors duration-150 flex items-center gap-1.5 border-none cursor-pointer">
                    <span class="material-symbols-outlined text-base" aria-hidden="true">check</span> Xác nhận Dual-Approval
                </button>
            </div>
        </form>

    </div>
</div>

<!-- ========================================================================= -->
<!-- 7. REJECTION CONFIRMATION MODAL                                           -->
<!-- ========================================================================= -->
<div id="rejectModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4 bg-slate-900/60" onclick="if(event.target === this) closeRejectModal()">
    <div class="bg-white dark:bg-slate-900 rounded-2xl max-w-lg w-full shadow-sm border border-slate-200 dark:border-slate-800 overflow-hidden flex flex-col">

        <div class="p-6 bg-rose-700 text-white flex items-start justify-between">
            <div>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-white/10 text-white text-xs font-medium mb-2 border border-white/10">
                    <span class="material-symbols-outlined text-sm" aria-hidden="true">warning</span> Từ chối đơn đăng ký
                </span>
                <h2 class="text-lg font-semibold font-headline text-white mb-0" id="rejectModalStudentName">
                    Sinh viên
                </h2>
            </div>
            <button type="button" onclick="closeRejectModal()" aria-label="Đóng hộp thoại từ chối đơn đăng ký" class="w-11 h-11 lg:w-9 lg:h-9 rounded-lg bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-colors duration-150 border-none cursor-pointer">
                <span class="material-symbols-outlined text-lg" aria-hidden="true">close</span>
            </button>
        </div>

        <form method="POST" class="p-6 space-y-5">
            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
            <input type="hidden" name="action" value="reject">
            <input type="hidden" name="reg_id" id="rejectModalRegId" value="0">

            <div>
                <label for="rejectModalReason" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">
                    Lý do từ chối hướng dẫn (gửi đến sinh viên)
                </label>
                <textarea 
                    id="rejectModalReason"
                    name="rejection_reason" 
                    rows="4" 
                    required
                    placeholder="Ví dụ: Đã hết chỉ tiêu hướng dẫn trong đợt này / Định hướng đề tài chưa phù hợp..." 
                    class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-sm text-slate-800 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-800 focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500 transition-colors duration-150 outline-none resize-none"
                ></textarea>
            </div>

            <div class="pt-2 flex items-center justify-end gap-2.5">
                <button type="button" onclick="closeRejectModal()" class="px-4 py-2 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-medium text-xs hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors duration-150 cursor-pointer">
                    Quay lại
                </button>
                <button type="submit" class="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs rounded-lg shadow-sm transition-colors duration-150 flex items-center gap-1.5 border-none cursor-pointer">
                    <span class="material-symbols-outlined text-base" aria-hidden="true">close</span> Xác nhận từ chối
                </button>
            </div>
        </form>

    </div>
</div>

<!-- ========================================================================= -->
<!-- 8. CLIENT SCRIPT (FILTER & MODAL INTERACTIONS)                            -->
<!-- ========================================================================= -->
<script>
let currentRegFilter = 'all';
let detailsData = {};

try {
    const raw = document.getElementById('registrations-json-data').textContent;
    detailsData = JSON.parse(raw);
} catch (e) {
    console.warn('Cannot parse registrations JSON payload:', e);
}

function filterRegistrations(type, btn) {
    currentRegFilter = type;

    // Segmented Control Pill state update
    document.querySelectorAll('.reg-filter-btn').forEach(b => {
        b.className = "reg-filter-btn min-h-[44px] lg:min-h-0 border-none bg-transparent px-3.5 py-2 rounded-md text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors duration-150 outline-none whitespace-nowrap shrink-0 cursor-pointer tabular-nums";
    });

    btn.className = "reg-filter-btn min-h-[44px] lg:min-h-0 border-none bg-white dark:bg-slate-900 px-3.5 py-2 rounded-md text-blue-700 dark:text-blue-400 shadow-sm text-xs font-semibold transition-colors duration-150 outline-none whitespace-nowrap shrink-0 cursor-pointer tabular-nums";

    // URL sync without page reload
    const url = new URL(window.location);
    url.searchParams.set('tab', type);
    window.history.pushState({}, '', url);

    applyRegistrationFilters();
}

function applyRegistrationFilters() {
    const searchVal = (document.getElementById('registrationSearch').value || '').trim().toLowerCase();
    const typeVal = document.getElementById('registrationTypeFilter').value;
    const cards = document.querySelectorAll('.reg-card');
    let visibleCount = 0;

    cards.forEach(card => {
        const cardScope = card.getAttribute('data-scope');
        const cardType = card.getAttribute('data-type');
        const cardSearch = card.getAttribute('data-search') || '';

        // 1. Tab condition
        let matchTab = true;
        if (currentRegFilter === 'all') {
            matchTab = (cardScope === 'pending');
        } else if (currentRegFilter === 'thesis') {
            matchTab = (cardScope === 'pending' && cardType === 'thesis');
        } else if (currentRegFilter === 'internship') {
            matchTab = (cardScope === 'pending' && cardType === 'internship');
        } else if (currentRegFilter === 'course_project') {
            matchTab = (cardScope === 'pending' && cardType === 'course_project');
        } else if (currentRegFilter === 'b2b') {
            matchTab = (cardScope === 'pending' && cardType === 'b2b');
        } else if (currentRegFilter === 'approved') {
            matchTab = (cardScope === 'approved');
        }

        // 2. Type filter dropdown
        let matchType = true;
        if (typeVal && typeVal !== '') {
            matchType = (cardType === typeVal);
        }

        // 3. Search query
        let matchSearch = true;
        if (searchVal !== '') {
            matchSearch = cardSearch.includes(searchVal);
        }

        if (matchTab && matchType && matchSearch) {
            card.style.display = '';
            visibleCount++;
        } else {
            card.style.display = 'none';
        }
    });

    const emptyState = document.getElementById('registrationEmptyState');
    if (emptyState) {
        if (visibleCount === 0) {
            emptyState.classList.remove('hidden');
        } else {
            emptyState.classList.add('hidden');
        }
    }
}

document.getElementById('registrationSearch').oninput = applyRegistrationFilters;

function resetRegistrationFilters() {
    document.getElementById('registrationSearch').value = '';
    document.getElementById('registrationTypeFilter').value = '';
    const firstTabBtn = document.querySelector('.reg-filter-btn');
    if (firstTabBtn) {
        filterRegistrations('all', firstTabBtn);
    }
}

function openDetailModal(payloadKey) {
    const item = detailsData[payloadKey];
    if (!item) return;

    document.getElementById('modalTopicTitle').textContent = item.topic_title;
    document.getElementById('modalStudentName').textContent = item.student_name;
    document.getElementById('modalStudentCode').textContent = item.student_code;
    document.getElementById('modalStudentEmail').textContent = item.email;
    document.getElementById('modalStudentClass').textContent = item.class_name;
    document.getElementById('modalStudentGpa').textContent = item.gpa;
    document.getElementById('modalStudentCredits').textContent = item.credits + ' tín chỉ';
    document.getElementById('modalTopicDesc').textContent = item.topic_desc;

    const actionContainer = document.getElementById('modalActionContainer');
    actionContainer.innerHTML = '';

    const safeId = parseInt(item.id, 10) || 0;

    if (item.type === 'traditional') {
        const rejectBtn = document.createElement('button');
        rejectBtn.type = 'button';
        rejectBtn.className = 'px-4 py-2 bg-white dark:bg-slate-800 border border-rose-200 dark:border-rose-800 text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 font-semibold text-xs rounded-lg transition-colors duration-150 cursor-pointer';
        rejectBtn.textContent = 'Từ chối';
        rejectBtn.addEventListener('click', function () {
            closeDetailModal();
            confirmRejectByKey(payloadKey);
        });

        const approveForm = document.createElement('form');
        approveForm.method = 'POST';
        approveForm.className = 'inline';
        const csrfInput = document.createElement('input');
        csrfInput.type = 'hidden';
        csrfInput.name = 'csrf_token';
        csrfInput.value = <?= json_encode($csrfToken, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
        const regInput = document.createElement('input');
        regInput.type = 'hidden';
        regInput.name = 'reg_id';
        regInput.value = String(safeId);
        const approveBtn = document.createElement('button');
        approveBtn.type = 'submit';
        approveBtn.name = 'action';
        approveBtn.value = 'approve';
        approveBtn.className = 'px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs rounded-lg shadow-sm transition-colors duration-150 flex items-center gap-1.5 border-none cursor-pointer';
        approveBtn.innerHTML = '<span class="material-symbols-outlined text-base" aria-hidden="true">check</span> Duyệt đơn';
        approveForm.appendChild(csrfInput);
        approveForm.appendChild(regInput);
        approveForm.appendChild(approveBtn);

        actionContainer.appendChild(rejectBtn);
        actionContainer.appendChild(approveForm);
    } else if (item.type === 'b2b') {
        const b2bBtn = document.createElement('button');
        b2bBtn.type = 'button';
        b2bBtn.className = 'px-5 py-2 bg-blue-700 hover:bg-blue-600 text-white font-semibold text-xs rounded-lg shadow-sm transition-colors duration-150 flex items-center gap-1.5 border-none cursor-pointer';
        b2bBtn.innerHTML = '<span class="material-symbols-outlined text-base" aria-hidden="true">verified</span> Phê duyệt B2B';
        b2bBtn.addEventListener('click', function () {
            closeDetailModal();
            openB2BModalByKey(payloadKey);
        });
        actionContainer.appendChild(b2bBtn);
    } else if (item.type === 'approved') {
        const progLink = document.createElement('a');
        progLink.href = 'submissions.php?student=' + encodeURIComponent(item.student_code);
        progLink.className = 'px-5 py-2 bg-blue-700 hover:bg-blue-600 text-white font-semibold text-xs rounded-lg shadow-sm transition-colors duration-150 flex items-center gap-1.5 no-underline';
        progLink.innerHTML = '<span class="material-symbols-outlined text-base" aria-hidden="true">trending_up</span> Theo dõi tiến độ';
        actionContainer.appendChild(progLink);
    }

    document.getElementById('regDetailModal').classList.remove('hidden');
}

function closeDetailModal() {
    document.getElementById('regDetailModal').classList.add('hidden');
}

function openB2BModalByKey(payloadKey) {
    const item = detailsData[payloadKey];
    if (!item) return;
    openB2BModal(item.id, item.student_name, item.topic_title, item.academic_registration_id || 0, item.academic_topic_title || '');
}

function confirmRejectByKey(payloadKey) {
    const item = detailsData[payloadKey];
    if (!item) return;
    confirmReject(item.id, item.student_name);
}

function openB2BModal(appId, studentName, topicTitle, academicRegId = 0, academicTopic = '') {
    document.getElementById('b2bModalAppId').value = appId;
    document.getElementById('b2bModalStudentName').textContent = studentName;
    document.getElementById('b2bModalTopicTitle').textContent = topicTitle;
    const regInput = document.getElementById('b2bAcademicRegId');
    const summaryEl = document.getElementById('b2bAcademicRegSummary');
    const regIdNum = parseInt(academicRegId, 10) || 0;
    regInput.value = regIdNum;
    if (regIdNum > 0) {
        summaryEl.textContent = '#' + regIdNum + (academicTopic ? (' · ' + academicTopic) : ' (Đã duyệt thực tập học thuật)');
    } else {
        summaryEl.textContent = 'Sinh viên chưa có hồ sơ thực tập học thuật được duyệt (sẽ bị từ chối khi xác nhận).';
    }
    document.getElementById('b2bConfirmModal').classList.remove('hidden');
}

document.addEventListener('click', function (e) {
    const rejBtn = e.target.closest('.btn-reject-reg');
    if (rejBtn) {
        confirmReject(parseInt(rejBtn.getAttribute('data-reg-id') || '0', 10) || 0, rejBtn.getAttribute('data-student-name') || '');
        return;
    }
    const b2bBtn = e.target.closest('.btn-open-b2b');
    if (b2bBtn) {
        openB2BModal(
            parseInt(b2bBtn.getAttribute('data-app-id') || '0', 10) || 0,
            b2bBtn.getAttribute('data-student-name') || '',
            b2bBtn.getAttribute('data-topic-title') || '',
            parseInt(b2bBtn.getAttribute('data-academic-reg-id') || '0', 10) || 0,
            b2bBtn.getAttribute('data-academic-topic') || ''
        );
    }
});

function closeB2BModal() {
    document.getElementById('b2bConfirmModal').classList.add('hidden');
}

function confirmReject(regId, studentName) {
    document.getElementById('rejectModalRegId').value = regId;
    document.getElementById('rejectModalStudentName').textContent = studentName;
    document.getElementById('rejectModal').classList.remove('hidden');
}

function closeRejectModal() {
    document.getElementById('rejectModal').classList.add('hidden');
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeDetailModal();
        closeB2BModal();
        closeRejectModal();
    }
});

// URL Initial Sync
(function() {
    const urlParams = new URLSearchParams(window.location.search);
    const initialTab = urlParams.get('tab');
    if (initialTab && ['all', 'thesis', 'internship', 'course_project', 'b2b', 'approved'].includes(initialTab)) {
        const btn = document.querySelector(`.reg-filter-btn[data-tab="${initialTab}"]`);
        if (btn) filterRegistrations(initialTab, btn);
    }
})();
</script>

<style>
    .custom-scrollbar::-webkit-scrollbar { width: 4px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 6px; }
</style>

<?php include '../includes/footer.php'; ?>
