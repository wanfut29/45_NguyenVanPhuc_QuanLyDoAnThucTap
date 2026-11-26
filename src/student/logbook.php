<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/SimpleQR.php';
require_once '../services/DocumentVerificationReference.php';
checkRole('student');
if ($_SERVER['REQUEST_METHOD']==='POST') checkDefensePhaseLock();
$student_id = currentUser();
$page_title = 'Nhật ký Thực tập (Logbook)';

require_once '../services/DocumentService.php';
$docResolver = new DocumentService();

// 1. Kiểm tra quyền truy cập (Chỉ dành cho Internship, ưu tiên workspace đang chọn)
$activeWs = resolveCurrentStudentWorkspace();
$wsRegId = ($activeWs && !empty($activeWs['registration_id'])) ? (int)$activeWs['registration_id'] : 0;
$wsTrack = (string)($activeWs['track_type'] ?? '');

$reg = null;
if ($wsTrack === 'b2b' || $wsTrack === 'internship') {
    if ($wsRegId > 0) {
        $reg = fetchOne(
            "SELECT i.id AS reg_id, i.enterprise_id, i.registration_id,
                    COALESCE(t.title, rt.title, 'Thực tập doanh nghiệp') AS topic_title,
                    COALESCE(r.lecturer_id, ta.lecturer_id, 0) AS lecturer_id,
                    COALESCE(u.full_name, 'Đơn vị thực tập doanh nghiệp') AS lecturer_name,
                    'b2b' AS type, i.status, i.is_locked,
                    COALESCE(i.grading_status, r.grading_status) AS grading_status,
                    COALESCE(r.status, '') AS reg_status
             FROM enterprise_internships i
             LEFT JOIN enterprise_topics t ON t.id = i.topic_id
             LEFT JOIN registrations r ON r.id = i.registration_id
             LEFT JOIN topics rt ON rt.id = r.topic_id
             LEFT JOIN topic_applications ta ON (i.application_id IS NOT NULL AND ta.id = i.application_id)
                 OR (i.application_id IS NULL AND ta.student_id = i.student_id AND ta.topic_id = i.topic_id)
             LEFT JOIN users u ON u.id = COALESCE(r.lecturer_id, ta.lecturer_id)
             WHERE i.student_id = ? AND i.registration_id = ? AND i.status IN ('approved', 'ongoing', 'completed')
             ORDER BY i.id DESC, ta.id DESC LIMIT 1",
            [$student_id, $wsRegId]
        );
    }
    if (!$reg && $wsTrack === 'internship' && $wsRegId > 0) {
        $reg = fetchOne(
            "SELECT r.id AS reg_id, NULL AS enterprise_id, r.id AS registration_id,
                    t.title AS topic_title, r.lecturer_id, u.full_name AS lecturer_name,
                    t.type AS prog_type, 'traditional' AS type, r.status, 0 AS is_locked,
                    r.grading_status, r.status AS reg_status
             FROM registrations r
             JOIN topics t ON t.id = r.topic_id
             JOIN users u ON u.id = r.lecturer_id
             WHERE r.id = ? AND r.student_id = ? AND r.section_id IS NULL AND r.status IN ('approved', 'in_progress', 'completed') AND t.type = 'internship'
             LIMIT 1",
            [$wsRegId, $student_id]
        );
    }
}

if (!$reg) {
    $reg = fetchOne(
        "SELECT i.id AS reg_id, i.enterprise_id, i.registration_id,
                COALESCE(t.title, rt.title, 'Thực tập doanh nghiệp') AS topic_title,
                COALESCE(r.lecturer_id, ta.lecturer_id, 0) AS lecturer_id,
                COALESCE(u.full_name, 'Đơn vị thực tập doanh nghiệp') AS lecturer_name,
                'b2b' AS type, i.status, i.is_locked,
                COALESCE(i.grading_status, r.grading_status) AS grading_status,
                COALESCE(r.status, '') AS reg_status
         FROM enterprise_internships i
         LEFT JOIN enterprise_topics t ON t.id = i.topic_id
         LEFT JOIN registrations r ON r.id = i.registration_id
         LEFT JOIN topics rt ON rt.id = r.topic_id
         LEFT JOIN topic_applications ta ON (i.application_id IS NOT NULL AND ta.id = i.application_id)
             OR (i.application_id IS NULL AND ta.student_id = i.student_id AND ta.topic_id = i.topic_id)
         LEFT JOIN users u ON u.id = COALESCE(r.lecturer_id, ta.lecturer_id)
         WHERE i.student_id = ? AND i.status IN ('approved','ongoing','completed')
         ORDER BY i.id DESC, ta.id DESC LIMIT 1",
        [$student_id]
    );
}
if (!$reg) {
    $reg = fetchOne(
        "SELECT r.id AS reg_id, NULL AS enterprise_id, r.id AS registration_id,
                t.title AS topic_title, r.lecturer_id, u.full_name AS lecturer_name,
                t.type AS prog_type, 'traditional' AS type, r.status, 0 AS is_locked,
                r.grading_status, r.status AS reg_status
         FROM registrations r JOIN topics t ON t.id = r.topic_id JOIN users u ON u.id = r.lecturer_id
         WHERE r.student_id = ? AND r.section_id IS NULL AND r.status IN ('approved','in_progress','completed') AND t.type = 'internship'
         ORDER BY r.id DESC LIMIT 1",
        [$student_id]
    );
}

if (!$reg) {
    setFlash('warning', 'Trang Nhật ký chỉ dành cho sinh viên diện Thực tập. Nếu bạn làm Đồ án, vui lòng sử dụng trang Báo cáo Tiến độ.');
    header("Location: submissions.php");
    exit;
}

$readOnly = ($reg['type'] === 'b2b' && (
    in_array((string)($reg['status'] ?? ''), ['completed', 'revoked', 'suspended'], true)
    || !empty($reg['is_locked'])
    || strtolower((string)($reg['grading_status'] ?? '')) === 'finalized'
    || in_array(strtolower((string)($reg['reg_status'] ?? '')), ['completed', 'cancelled', 'rejected'], true)
)) || ($reg['type'] === 'traditional' && (
    strtolower((string)($reg['status'] ?? '')) === 'completed'
    || !in_array(strtolower((string)($reg['status'] ?? '')), ['approved', 'in_progress'], true)
    || strtolower((string)($reg['grading_status'] ?? '')) === 'finalized'
));
if ($readOnly && $_SERVER['REQUEST_METHOD'] === 'POST') {
    http_response_code(403);
    exit('INTERNSHIP_LOCKED');
}

if ($reg['type']==='b2b' && $_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['start_internship'])) {
    if (!\SmartThesis\Shared\Infrastructure\Security\CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {http_response_code(403);exit('CSRF_REQUIRED');}
    try {(new \SmartThesis\Modules\Registration\Infrastructure\SqlEnterpriseInternshipWorkflow($conn))->start((int)$student_id,(int)$reg['reg_id'],date('Y-m-d'));}
    catch (\Throwable $e) {setFlash('danger','Chưa thể bắt đầu thực tập.');}
    header('Location: logbook.php');exit;
}

$report_table = ($reg['type'] === 'b2b') ? 'enterprise_weekly_reports' : 'weekly_reports';
$reg_id_col = ($reg['type'] === 'b2b') ? 'internship_id' : 'registration_id';

// 2. Xử lý lưu nhật ký
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_log'])) {
    if (!\SmartThesis\Shared\Infrastructure\Security\CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        http_response_code(403);
        exit('Lỗi bảo mật!');
    }

    $week = (int)$_POST['week_number'];
    $content = trim($_POST['log_content']);
    $skills = trim($_POST['log_skills']);
    $external_link = trim($_POST['external_link']);
    
    if (!empty($external_link)) {
        $skills .= "\n\n🔗 Link minh chứng: " . $external_link;
    }

    if ($reg['type']==='b2b') {
        if (!empty($_FILES['log_file']['name'])) {setFlash('danger','Nhật ký B2B hiện chỉ nhận nội dung; minh chứng nộp qua hồ sơ cuối kỳ.');header('Location: logbook.php');exit;}
        try {(new \SmartThesis\Modules\Registration\Infrastructure\SqlEnterpriseInternshipWorkflow($conn))->log((int)$student_id,(int)$reg['reg_id'],$week,$content,$skills,date('Y-m-d'));setFlash('success','Đã lưu nhật ký thực tập.');}
        catch (\Throwable $e) {setFlash('danger','Không thể lưu nhật ký: kiểm tra thời gian, quyền và tuần đã nộp.');}
        header('Location: logbook.php');exit;
    }
    $reg_id = (int)$reg['reg_id'];
    if (($reg['grading_status'] ?? '') === 'finalized' || !in_array((string)($reg['status'] ?? ''), ['approved', 'in_progress'], true)) {
        setFlash('danger', 'Hồ sơ thực tập đã hoàn tất hoặc chốt điểm; không thể nộp hoặc cập nhật nhật ký.');
        header("Location: logbook.php");
        exit;
    }

    $exist = fetchOne("SELECT id, status FROM weekly_reports WHERE registration_id = ? AND week_number = ?", [$reg_id, $week]);
    if ($exist && strtolower((string)($exist['status'] ?? '')) === 'approved') {
        setFlash('danger', 'Nhật ký Tuần ' . $week . ' đã được giảng viên duyệt; không thể ghi đè.');
        header("Location: logbook.php");
        exit;
    }

    $filePayload = null;
    if (isset($_FILES['log_file']) && $_FILES['log_file']['error'] === UPLOAD_ERR_OK) {
        $filePayload = $_FILES['log_file'];
    } elseif (isset($_FILES['log_file']) && $_FILES['log_file']['error'] !== UPLOAD_ERR_NO_FILE) {
        setFlash('danger', 'Lỗi tải tệp đính kèm (mã ' . (int)$_FILES['log_file']['error'] . ').');
        header("Location: logbook.php");
        exit;
    }

    $res = \SmartThesis\Modules\Submission\Presentation\SubmissionBridge::submitWeeklyReport(
        (int)$student_id,
        $reg_id,
        $week,
        $content,
        $skills,
        $filePayload
    );

    if ($res->isSuccess()) {
        setFlash('success', $exist ? ('Đã cập nhật nhật ký Tuần ' . $week) : ('Đã lưu nhật ký Tuần ' . $week));
    } else {
        setFlash('danger', (string)($res->getError() ?: 'Không thể lưu nhật ký Tuần ' . $week));
    }

    header("Location: logbook.php");
    exit;
}

// 3. XỬ LÝ NỘP MINH CHỨNG THÀNH TÍCH KHOA HỌC (TP3)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $reg && isset($_POST['submit_tp3_proof'])) {
    if (!\SmartThesis\Shared\Infrastructure\Security\CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        http_response_code(403);
        exit('Lỗi bảo mật.');
    }

    if (isset($_FILES['tp3_file']) && $_FILES['tp3_file']['error'] === UPLOAD_ERR_OK) {
        $secCheck = ['ok' => true, 'error' => null];
        if (file_exists(__DIR__ . '/../services/UploadSecurityValidator.php')) {
            require_once __DIR__ . '/../services/UploadSecurityValidator.php';
            $secCheck = UploadSecurityValidator::validateFile(
                $_FILES['tp3_file'],
                ['pdf', 'doc', 'docx', 'zip', 'jpg', 'jpeg', 'png'],
                [
                    'application/pdf',
                    'application/msword',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'application/zip',
                    'application/x-zip-compressed',
                    'image/jpeg',
                    'image/png',
                ],
                10 * 1024 * 1024
            );
        }
        if (!$secCheck['ok']) {
            setFlash('danger', (string)($secCheck['error'] ?? 'Tệp minh chứng TP3 không hợp lệ hoặc không an toàn.'));
            header("Location: logbook.php");
            exit;
        }
        $file_name = (string)$_FILES['tp3_file']['name'];
        $tmp_name = (string)$_FILES['tp3_file']['tmp_name'];
        $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $new_filename = 'TP3_SV' . $student_id . '_' . time() . '.' . $ext;
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $file_mime = (string)($finfo->file($tmp_name) ?: 'application/octet-stream');

        try {
            $file_path = $docResolver->uploadToCloudStorage($tmp_name, $new_filename, $file_mime, 'proofs');

            // Thay thế truy vấn trực tiếp bằng Evaluation Bounded Context (MED-06)
            $type = ($reg['type'] === 'b2b') ? 'b2b' : 'traditional';
            $res = \SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge::submitTp3Proof(
                (int)$reg['reg_id'],
                (int)$student_id,
                $file_path,
                $type
            );

            if ($res->isSuccess()) {
                setFlash('success', 'Đã nộp minh chứng thành tích khoa học (TP3) thành công!');
            } else {
                $docResolver->deleteFile($file_path);
                setFlash('danger', $res->getError());
            }
        } catch (Exception $e) {
            if (!empty($file_path) && isset($docResolver)) {
                $docResolver->deleteFile($file_path);
            }
            setFlash('danger', 'Lỗi upload minh chứng: ' . $e->getMessage());
        }
    } else {
        setFlash('danger', 'Vui lòng chọn tệp minh chứng TP3 hợp lệ (PDF, DOC, DOCX, ZIP, JPG, PNG tối đa 10MB).');
    }
    header("Location: logbook.php");
    exit;
}

$reg_data = ($reg['type'] === 'b2b') 
    ? fetchOne("SELECT tp3_proof_url, tp3_status FROM enterprise_internships WHERE id = ?", [$reg['reg_id']])
    : fetchOne("SELECT tp3_proof_url, tp3_status FROM registrations WHERE id = ?", [$reg['reg_id']]);

$logs = fetchAll("SELECT * FROM $report_table WHERE $reg_id_col = ? ORDER BY week_number DESC", [$reg['reg_id']]);

// 4. Generate Verification QR ONLY for an authentically issued introduction letter (removed dead legacy scan_qr/token block)
$issuedLetterRow = null;
if (!empty($reg['registration_id'])) {
    $issuedLetterRow = fetchOne(
        "SELECT qr_token, status, issued_at FROM introduction_letters WHERE registration_id = ? AND status = 'issued' AND issued_at IS NOT NULL ORDER BY id DESC LIMIT 1",
        [(int)$reg['registration_id']]
    );
}
if (!$issuedLetterRow && !empty($reg['enterprise_id'])) {
    $issuedLetterRow = fetchOne(
        "SELECT qr_token, status, issued_at FROM introduction_letters WHERE student_id = ? AND enterprise_id = ? AND status = 'issued' AND issued_at IS NOT NULL ORDER BY id DESC LIMIT 1",
        [(int)$student_id, (int)$reg['enterprise_id']]
    );
}
$publicLetterUrl = $issuedLetterRow ? \App\Services\DocumentVerificationReference::letterUrl($issuedLetterRow) : null;
$qr_mode_label = 'Mã QR Xác minh Giấy giới thiệu';
$qr_url = $publicLetterUrl ?? '';
$qr_checkin_image = ($publicLetterUrl !== null) ? SimpleQR::getBase64($qr_url) : '';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?php 
    $page_title = 'Nhật ký Thực tập (Logbook)';
    include '../includes/student_header.php'; 
    ?>
    <style>
        .log-entry { position: relative; }
    </style>
</head>
<body class="text-slate-800 dark:text-slate-200 antialiased min-h-screen pb-28 md:pb-12">
    <?php include '../includes/student_navbar.php'; ?>

    <main class="container mx-auto px-4 sm:px-6 py-8 max-w-6xl">
        <header class="st-page-head">
            <div class="min-w-0">
                <p class="text-xs font-medium text-blue-700 dark:text-blue-400 flex items-center gap-1.5 mb-1.5">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">work_history</span>
                    <span>Thực tập doanh nghiệp</span>
                </p>
                <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight flex items-center gap-3 m-0">
                    <span class="material-symbols-outlined text-blue-700 dark:text-blue-400 text-3xl" aria-hidden="true">edit_note</span><span>Nhật ký thực tập</span>
                </h1>
                <p class="text-slate-500 dark:text-slate-400 text-sm font-normal mt-1.5 mb-0">Ghi lại hành trình trải nghiệm và phát triển kỹ năng tại doanh nghiệp.</p>
                <p class="text-xs font-medium text-slate-600 dark:text-slate-400 mt-1.5 mb-0">
                    Đề tài thực tập: <span class="text-slate-900 dark:text-white font-semibold"><?= htmlE($reg['topic_title']) ?></span>
                </p>
                <?php if ($readOnly): ?>
                    <p class="mt-2 inline-flex items-center gap-1.5 px-3 py-1 rounded-md bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-300 text-xs font-semibold mb-0">
                        <span class="material-symbols-outlined text-[15px]" aria-hidden="true">lock</span> Hồ sơ thực tập đã khóa; nhật ký được xem ở chế độ chỉ đọc.
                    </p>
                <?php endif; ?>
            </div>
            <div class="bg-white dark:bg-slate-900 px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex items-center gap-3.5 shrink-0">
                <div class="w-10 h-10 rounded-lg bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800 flex items-center justify-center font-semibold text-base">
                    <?= htmlE(mb_strtoupper(mb_substr((string)$reg['lecturer_name'], 0, 1, 'UTF-8'), 'UTF-8')) ?>
                </div>
                <div>
                    <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400 leading-none mb-1 m-0">Mentor hướng dẫn</p>
                    <p class="font-semibold text-slate-800 dark:text-white text-sm m-0"><?= htmlE($reg['lecturer_name']) ?></p>
                </div>
            </div>
        </header>

        <?php
            $logModeLabel = ($reg['type'] ?? '') === 'b2b' ? 'Doanh nghiệp B2B' : 'Thực tập TN';
            $logTp3Label = ($reg_data['tp3_status'] ?? '') === 'approved' ? 'Đã duyệt' : (!empty($reg_data['tp3_proof_url']) ? 'Đã nộp' : 'Chưa nộp');
            $logTp3Dot = ($reg_data['tp3_status'] ?? '') === 'approved' ? 'bg-emerald-600' : (!empty($reg_data['tp3_proof_url']) ? 'bg-amber-500' : 'bg-slate-400');
        ?>
        <!-- 4-Cell Status Summary Strip -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 mb-6" aria-label="Tổng quan nhật ký thực tập">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl px-3.5 py-2.5 shadow-sm">
                <div class="flex items-center gap-1.5 text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">
                    <span class="w-1.5 h-1.5 rounded-full shrink-0 bg-blue-600" aria-hidden="true"></span>
                    <span>1. Hình thức</span>
                </div>
                <p class="text-sm font-semibold text-slate-900 dark:text-white m-0 truncate"><?= htmlE($logModeLabel) ?></p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl px-3.5 py-2.5 shadow-sm">
                <div class="flex items-center gap-1.5 text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">
                    <span class="w-1.5 h-1.5 rounded-full shrink-0 <?= count($logs) > 0 ? 'bg-emerald-600' : 'bg-slate-400' ?>" aria-hidden="true"></span>
                    <span>2. Nhật ký đã ghi</span>
                </div>
                <p class="text-sm font-semibold font-mono tabular-nums text-slate-900 dark:text-white m-0"><?= count($logs) ?> tuần</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl px-3.5 py-2.5 shadow-sm">
                <div class="flex items-center gap-1.5 text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">
                    <span class="w-1.5 h-1.5 rounded-full shrink-0 <?= $logTp3Dot ?>" aria-hidden="true"></span>
                    <span>3. Thành tích TP3</span>
                </div>
                <p class="text-sm font-semibold text-slate-900 dark:text-white m-0 truncate"><?= htmlE($logTp3Label) ?></p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl px-3.5 py-2.5 shadow-sm">
                <div class="flex items-center gap-1.5 text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">
                    <span class="w-1.5 h-1.5 rounded-full shrink-0 <?= $readOnly ? 'bg-amber-500' : 'bg-emerald-600' ?>" aria-hidden="true"></span>
                    <span>4. Trạng thái sổ</span>
                </div>
                <p class="text-sm font-semibold text-slate-900 dark:text-white m-0 truncate"><?= $readOnly ? 'Chỉ đọc (Đã khóa)' : 'Đang ghi nhận' ?></p>
            </div>
        </div>

        <?php if ($reg['type'] === 'b2b' && $reg['status'] === 'approved'): ?>
            <div class="bento-card p-5 mb-6 rounded-xl flex flex-wrap items-center justify-between gap-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-blue-800 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">play_circle</span>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400 m-0">Kích hoạt lộ trình B2B</p>
                        <p class="text-sm font-semibold text-slate-800 dark:text-white m-0">Xác nhận bắt đầu thực tập theo phân công doanh nghiệp</p>
                    </div>
                </div>
                <form method="post" class="m-0">
                    <?= \SmartThesis\Shared\Infrastructure\Security\CsrfManager::getFieldHtml() ?>
                    <button name="start_internship" value="1" class="min-h-[44px] px-4 py-2.5 bg-blue-700 hover:bg-blue-600 text-white rounded-lg text-xs font-semibold transition-colors shadow-sm">Bắt đầu thực tập được phân công</button>
                </form>
            </div>
        <?php endif; ?>

        <?php if ($reg['type'] === 'traditional' && !$readOnly): ?>
            <?php try {
                $offers = (new \SmartThesis\Modules\Registration\Infrastructure\SqlEnterpriseInternshipWorkflow($conn))->offers((int)$student_id, (int)$reg['reg_id']);
            ?>
            <div class="bento-card p-5 mb-6 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
                <form method="post" action="../api/student/apply_b2b.php" class="flex flex-col lg:flex-row lg:items-center gap-3 m-0">
                    <?= \SmartThesis\Shared\Infrastructure\Security\CsrfManager::getFieldHtml() ?>
                    <input type="hidden" name="registration_id" value="<?= (int)$reg['reg_id'] ?>">
                    <label for="b2b_offer_topic_id" class="flex-1 flex flex-col sm:flex-row sm:items-center gap-3 min-w-0">
                        <span class="text-xs font-semibold text-slate-700 dark:text-slate-300 shrink-0 flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[18px] text-blue-700 dark:text-blue-400" aria-hidden="true">business_center</span>
                            Ứng tuyển thực tập doanh nghiệp
                        </span>
                        <select id="b2b_offer_topic_id" name="topic_id" required class="st-stu-control flex-1 min-w-0 text-xs font-semibold">
                            <?php if (empty($offers)): ?>
                                <option value="">-- Hiện chưa có đề tài doanh nghiệp mở tuyển --</option>
                            <?php else: ?>
                                <?php foreach ($offers as $offer): ?>
                                    <option value="<?= (int)$offer['id'] ?>"><?= htmlE($offer['enterprise_name'] . ' — ' . $offer['title']) ?></option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </label>
                    <button class="min-h-[44px] px-4 py-2.5 bg-blue-700 hover:bg-blue-600 text-white rounded-lg text-xs font-semibold transition-colors shadow-sm shrink-0">Gửi ứng tuyển</button>
                </form>
            </div>
            <?php } catch (\Throwable $e) { ?>
                <div class="mb-6 p-4 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs font-semibold text-slate-600 dark:text-slate-400">Danh mục thực tập doanh nghiệp chưa khả dụng.</div>
            <?php } ?>
        <?php endif; ?>

        <?php if (hasFlash('success')): ?>
            <div class="bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 rounded-xl p-4 mb-6 flex items-center gap-3 shadow-sm">
                <span class="material-symbols-outlined text-emerald-600 dark:text-emerald-400" aria-hidden="true">check_circle</span>
                <span class="font-semibold text-sm"><?= htmlE(getFlash('success')) ?></span>
            </div>
        <?php endif; ?>
        <?php if (hasFlash('danger')): ?>
            <div class="bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 rounded-xl p-4 mb-6 flex items-center gap-3 shadow-sm">
                <span class="material-symbols-outlined text-rose-600 dark:text-rose-400" aria-hidden="true">error</span>
                <span class="font-semibold text-sm"><?= htmlE(getFlash('danger')) ?></span>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <!-- Form ghi nhật ký -->
            <div class="lg:col-span-5 space-y-6">
                <?php if ($publicLetterUrl !== null && $qr_checkin_image !== ''): ?>
                <!-- MÃ QR XÁC MINH GIẤY GIỚI THIỆU ĐÃ CẤP -->
                <div class="bento-card rounded-xl overflow-hidden bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 border border-slate-200 dark:border-slate-800 shadow-sm">
                    <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                        <h2 class="text-xs font-semibold flex items-center gap-2 m-0 text-slate-900 dark:text-white">
                            <span class="material-symbols-outlined text-blue-700 dark:text-blue-400" aria-hidden="true">qr_code_2</span> Xác minh giấy giới thiệu
                        </h2>
                    </div>
                    <div class="p-6">
                        <p class="text-sm text-slate-600 dark:text-slate-300 mb-4">Mã QR tra cứu công khai giấy giới thiệu thực tập đã cấp tại Cổng xác minh (/verify-letter.php).</p>
                        <button type="button" onclick="openQrModal()" aria-label="<?= htmlE($qr_mode_label) ?>" class="w-full min-h-[44px] py-2.5 bg-blue-700 hover:bg-blue-600 text-white rounded-lg font-semibold text-xs transition-colors flex items-center justify-center gap-2">
                            <span class="material-symbols-outlined text-sm" aria-hidden="true">qr_code</span> <?= htmlE($qr_mode_label) ?>
                        </button>
                    </div>
                </div>
                <?php endif; ?>

                <div class="bento-card rounded-xl overflow-hidden bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 border border-slate-200 dark:border-slate-800 shadow-sm">
                    <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                        <h4 class="text-xs font-semibold flex items-center gap-2 m-0 text-slate-900 dark:text-white">
                            <span class="material-symbols-outlined text-amber-600 dark:text-amber-400" aria-hidden="true">gavel</span> Tiêu chuẩn 2025 (QĐ 369)
                        </h4>
                    </div>
                    <div class="p-5 grid grid-cols-2 gap-3">
                        <div class="bg-slate-50 dark:bg-slate-800/60 rounded-lg p-3 border border-slate-200 dark:border-slate-700">
                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1 m-0">Font chữ</p>
                            <p class="text-xs font-semibold text-slate-900 dark:text-white m-0">Times New Roman, 13</p>
                        </div>
                        <div class="bg-slate-50 dark:bg-slate-800/60 rounded-lg p-3 border border-slate-200 dark:border-slate-700">
                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1 m-0">Lề trái</p>
                            <p class="text-xs font-semibold text-slate-900 dark:text-white tabular-nums m-0">3.0 cm (Chuẩn đóng tập)</p>
                        </div>
                    </div>
                </div>

                <!-- MINH CHỨNG THÀNH TÍCH (TP3) -->
                <div class="bento-card p-6 rounded-xl">
                    <div class="flex items-center justify-between mb-4">
                        <h4 class="text-xs font-semibold text-slate-800 dark:text-slate-100 flex items-center gap-2">
                            <span class="material-symbols-outlined text-blue-700 dark:text-blue-400">military_tech</span> Thành tích khoa học (TP3)
                        </h4>
                        <?php if ($reg_data['tp3_status'] === 'approved'): ?>
                            <span class="px-2 py-0.5 bg-emerald-50 text-emerald-700 text-xs font-semibold rounded-md border border-emerald-200">Đã duyệt</span>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($reg_data['tp3_proof_url'])): ?>
                        <div class="mb-3">
                            <a href="<?= htmlE($docResolver->getCdnUrl((string)$reg_data['tp3_proof_url'])) ?>" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-50 hover:bg-blue-50 text-blue-700 text-xs font-semibold rounded-lg border border-blue-200 transition-colors">
                                <span class="material-symbols-outlined text-[14px]">description</span> Xem minh chứng TP3
                            </a>
                        </div>
                    <?php endif; ?>
                    <?php if (!$readOnly): ?><form method="POST" enctype="multipart/form-data" class="flex items-center gap-3">
                        <?= \SmartThesis\Shared\Infrastructure\Security\CsrfManager::getFieldHtml() ?>
                        <input type="hidden" name="submit_tp3_proof" value="1">
                        <label for="logbook_tp3_file" class="flex-1 relative focus-within:ring-2 focus-within:ring-indigo-500 rounded-lg block cursor-pointer">
                            <span class="sr-only">Chọn tệp minh chứng TP3</span>
                            <input id="logbook_tp3_file" type="file" name="tp3_file" aria-label="Chọn tệp minh chứng TP3" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10" onchange="this.form.submit()">
                            <div class="border-2 border-dashed border-slate-300 dark:border-slate-700 rounded-lg py-2 px-4 min-h-[44px] text-center bg-slate-50 dark:bg-slate-800/60 hover:bg-blue-50 transition-colors flex items-center justify-center gap-2">
                                <span class="material-symbols-outlined text-slate-400 text-sm" aria-hidden="true">upload</span>
                                <span class="text-xs font-semibold text-slate-600 dark:text-slate-300"><?= $reg_data['tp3_proof_url'] ? 'Cập nhật minh chứng' : 'Nộp minh chứng mới' ?></span>
                            </div>
                        </label>
                    </form><?php endif; ?>
                </div>

                <section class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-6 sticky top-28">
                    <h2 class="text-lg font-semibold text-slate-900 dark:text-white mb-5 flex items-center gap-2">
                        <span class="material-symbols-outlined text-blue-700 dark:text-blue-400" aria-hidden="true">add_task</span> Ghi chép mới
                    </h2>
                    <?php if (!$readOnly): ?><form method="POST" enctype="multipart/form-data" class="space-y-4">
                        <?= \SmartThesis\Shared\Infrastructure\Security\CsrfManager::getFieldHtml() ?>
                        
                        <div>
                            <label for="log_week_number" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Tuần thực tập</label>
                            <select id="log_week_number" name="week_number" class="st-stu-control font-medium" required>
                                <?php for($i=1; $i<=15; $i++): ?>
                                    <option value="<?= $i ?>">Tuần <?= $i ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>

                        <div>
                            <label for="log_content" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Công việc và trải nghiệm</label>
                            <textarea id="log_content" name="log_content" class="st-stu-control resize-none" rows="4" placeholder="Bạn đã làm gì, học được gì hôm nay?" required></textarea>
                        </div>

                        <div>
                            <label for="log_skills" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Kỹ năng / sản phẩm đạt được</label>
                            <textarea id="log_skills" name="log_skills" class="st-stu-control resize-none" rows="3" placeholder="Các công cụ, kỹ năng mới..." required></textarea>
                        </div>

                        <div>
                            <label for="log_file_input" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Tệp minh chứng / ảnh (nếu có)</label>
                            <input id="log_file_input" type="file" name="log_file" class="w-full min-h-[44px] text-xs text-slate-500 dark:text-slate-300 file:mr-4 file:py-2 file:px-4 file:rounded-2xl file:border-0 file:text-xs file:bg-primary-50 file:text-primary-700 hover:file:bg-primary-100 cursor-pointer">
                        </div>

                        <button type="submit" name="submit_log" class="w-full min-h-[44px] py-3 bg-blue-700 hover:bg-blue-600 text-white rounded-lg font-semibold text-sm shadow-sm transition-colors flex items-center justify-center gap-2">
                            <span class="material-symbols-outlined text-sm" aria-hidden="true">send</span> Lưu nhật ký
                        </button>
                    </form><?php else: ?>
                    <div class="rounded-xl p-4 bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 flex items-start gap-2.5 text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                        <span class="material-symbols-outlined text-[18px] text-slate-500 dark:text-slate-400 shrink-0" aria-hidden="true">lock</span>
                        <span>Sổ nhật ký thực tập đã khóa sau khi hoàn tất hoặc chốt điểm nghiệm thu. Bạn đang xem lại lịch sử ghi chép ở chế độ chỉ đọc.</span>
                    </div>
                    <?php endif; ?>
                </section>
            </div>

            <!-- Lịch sử nhật ký -->
            <div class="lg:col-span-7">
                <section class="space-y-4">
                    <?php if (empty($logs)): ?>
                        <div class="st-empty-dashed flex flex-col items-center">
                            <span class="material-symbols-outlined text-slate-300 dark:text-slate-600 text-4xl mb-3" aria-hidden="true">history_toggle_off</span>
                            <h2 class="text-base font-semibold text-slate-900 dark:text-white mb-1.5">Chưa có nhật ký nào</h2>
                            <p class="text-slate-500 dark:text-slate-400 text-sm max-w-xs mx-auto m-0">Hãy bắt đầu ghi lại những trải nghiệm đầu tiên của bạn tại doanh nghiệp.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach($logs as $log): ?>
                            <article class="st-row-card flex-col sm:flex-row">
                                <div class="st-week-badge <?= (!empty($log['lecturer_comment']) || !empty($log['company_comment']) || ($log['status'] ?? '') === 'approved') ? 'is-done' : 'is-active' ?>">
                                    <span class="text-xs font-semibold leading-none">W<?= (int)$log['week_number'] ?></span>
                                    <span class="text-[10px] font-medium opacity-80 mt-1"><?= date('d/m', strtotime($log['created_at'])) ?></span>
                                </div>
                                <div class="flex-1 min-w-0 w-full">
                                    <div class="flex justify-between items-center mb-4 border-b border-slate-100 dark:border-slate-800 pb-3">
                                        <h2 class="font-semibold text-slate-900 dark:text-white m-0 text-base tabular-nums">Nhật ký tuần <?= (int)$log['week_number'] ?></h2>
                                        <span class="text-xs font-mono tabular-nums font-medium text-slate-500 dark:text-slate-400 flex items-center gap-1">
                                            <span class="material-symbols-outlined text-sm" aria-hidden="true">schedule</span> <?= date('d/m/Y', strtotime($log['created_at'])) ?>
                                        </span>
                                    </div>
                                    
                                    <div class="space-y-3.5">
                                        <div>
                                            <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Hoạt động chính</p>
                                            <p class="text-sm text-slate-700 dark:text-slate-200 font-normal leading-relaxed m-0"><?= nl2br(htmlspecialchars((string)($log['report_paper'] ?? ''))) ?></p>
                                        </div>
                                        <div>
                                            <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Thành quả và kỹ năng</p>
                                            <p class="text-sm text-slate-700 dark:text-slate-200 font-normal leading-relaxed m-0"><?= nl2br(htmlspecialchars((string)($log['report_product'] ?? ''))) ?></p>
                                        </div>
                                        
                                        <?php if (!empty($log['file_path'])): ?>
                                            <a href="<?= htmlE($docResolver->getCdnUrl($log['file_path'])) ?>" download class="inline-flex items-center gap-2 text-xs font-semibold text-blue-700 dark:text-blue-400 hover:underline no-underline">
                                                <span class="material-symbols-outlined text-sm" aria-hidden="true">download</span> Tải tệp minh chứng
                                            </a>
                                        <?php endif; ?>

                                        <?php if (!empty($log['lecturer_comment'])): ?>
                                            <div class="mt-3 p-3.5 bg-blue-50 dark:bg-blue-950/40 rounded-xl border border-blue-200 dark:border-blue-800 flex gap-3">
                                                <span class="material-symbols-outlined text-blue-700 dark:text-blue-400 shrink-0" aria-hidden="true">forum</span>
                                                <div>
                                                    <p class="text-xs font-semibold text-blue-700 dark:text-blue-400 mb-1">Phản hồi từ mentor</p>
                                                    <p class="text-sm text-slate-700 dark:text-slate-200 m-0"><?= htmlspecialchars((string)$log['lecturer_comment']) ?></p>
                                                </div>
                                            </div>
                                        <?php endif; ?>

                                        <?php if (!empty($log['company_comment'])): ?>
                                            <div class="mt-3 p-3.5 bg-emerald-50 dark:bg-emerald-950/40 rounded-xl border border-emerald-200 dark:border-emerald-800 flex gap-3">
                                                <span class="material-symbols-outlined text-emerald-700 dark:text-emerald-400 shrink-0" aria-hidden="true">business</span>
                                                <div>
                                                    <p class="text-xs font-semibold text-emerald-700 dark:text-emerald-400 mb-1">Phản hồi từ doanh nghiệp</p>
                                                    <p class="text-sm text-slate-700 dark:text-slate-200 m-0"><?= htmlspecialchars((string)$log['company_comment']) ?></p>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </section>
            </div>
        </div>
    </main>

    <?php if ($publicLetterUrl !== null && $qr_checkin_image !== ''): ?>
    <!-- QR Modal -->
    <div id="qrModal" class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm z-50 hidden items-center justify-center opacity-0 transition-opacity duration-300">
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-md p-6 max-w-sm w-full mx-4 transform scale-95 transition-transform duration-300" id="qrModalContent">
            <div class="flex justify-between items-center mb-5">
                <h2 class="font-semibold text-slate-900 dark:text-white flex items-center gap-2 m-0 text-base">
                    <span class="material-symbols-outlined text-blue-700 dark:text-blue-400" aria-hidden="true">qr_code_2</span> Mã QR xác minh giấy giới thiệu
                </h2>
                <button type="button" onclick="closeQrModal()" aria-label="Đóng mã QR" class="w-11 h-11 min-w-[44px] min-h-[44px] rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 flex items-center justify-center text-slate-500 dark:text-slate-300 transition-colors">
                    <span class="material-symbols-outlined text-sm" aria-hidden="true">close</span>
                </button>
            </div>
            
            <div class="bg-slate-50 dark:bg-slate-800 rounded-xl p-5 flex flex-col items-center justify-center border border-slate-200 dark:border-slate-700">
                <div id="qrcode" class="p-2 bg-white rounded-lg shadow-sm border border-slate-200">
                    <img src="<?= htmlE($qr_checkin_image) ?>" class="w-[200px] h-[200px] object-contain rounded-lg" alt="Mã QR xác minh giấy giới thiệu">
                </div>
                <p class="text-xs font-semibold text-slate-600 dark:text-slate-300 mt-5 text-center"><?= htmlE($qr_mode_label) ?></p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-2 text-center leading-relaxed">Tra cứu công khai tính hợp lệ của giấy giới thiệu qua <strong>/verify-letter.php</strong>.</p>
            </div>
        </div>
    </div>

    <script>
        function openQrModal() {
            const modal = document.getElementById('qrModal');
            const content = document.getElementById('qrModalContent');
            if (!modal || !content) return;
            modal.classList.remove('hidden');
            void modal.offsetWidth;
            modal.classList.remove('opacity-0');
            content.classList.remove('scale-95');
            modal.classList.add('flex');
        }

        function closeQrModal() {
            const modal = document.getElementById('qrModal');
            const content = document.getElementById('qrModalContent');
            if (!modal || !content) return;
            modal.classList.add('opacity-0');
            content.classList.add('scale-95');
            setTimeout(() => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }, 300);
        }
    </script>
    <?php endif; ?>
    <?php include '../includes/student_footer.php'; ?>
</body>
</html>
