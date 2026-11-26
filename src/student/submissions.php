<?php
// Khởi tạo session an toàn (Tránh lỗi session_start bị gọi 2 lần)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../includes/auth.php';
require_once '../config/db.php';
checkRole('student');
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_report'])) {
    checkDefensePhaseLock();
}
$student_id = currentUser();
$page_title = 'Không gian Làm việc & Báo cáo';

require_once '../services/DocumentService.php';
$docResolver = new DocumentService();

// 1. TẠO CSRF TOKEN BẢO MẬT
{
    $_SESSION['csrf_token'] = \SmartThesis\Shared\Infrastructure\Security\CsrfManager::generateToken();
}

// 2. Kiểm tra quyền nộp báo cáo theo Workspace đang chọn (Hỗ trợ Đồ án HP, KLTN; chuyển hướng Thực tập sang logbook.php)
$activeWs = resolveCurrentStudentWorkspace();
$requestedRegId = (isset($_GET['reg_id']) && ctype_digit((string)$_GET['reg_id'])) ? (int)$_GET['reg_id'] : 0;
$wsRegId = $requestedRegId > 0 ? $requestedRegId : (($activeWs && !empty($activeWs['registration_id'])) ? (int)$activeWs['registration_id'] : 0);
$wsTrack = $requestedRegId > 0 ? '' : (string)($activeWs['track_type'] ?? '');

$reg = null;
if ($wsTrack === 'b2b') {
    $reg = fetchOne("
        SELECT i.id as reg_id, t.title as topic_title, ta.lecturer_id, u.full_name as lecturer_name, 'b2b' as type
        FROM enterprise_internships i
        JOIN enterprise_topics t ON i.topic_id = t.id
        JOIN topic_applications ta ON ta.student_id = i.student_id AND ta.topic_id = i.topic_id
        JOIN users u ON ta.lecturer_id = u.id
        WHERE i.student_id = ? AND i.status IN ('approved', 'ongoing', 'completed')
        ORDER BY i.id DESC LIMIT 1
    ", [$student_id]);
    if ($reg) {
        header("Location: logbook.php");
        exit;
    }
} elseif ($wsRegId > 0) {
    $reg = fetchOne("
        SELECT r.id as reg_id, r.student_id, r.topic_id, r.section_id, r.group_id,
               t.title as topic_title, u.id as lecturer_id, u.full_name as lecturer_name,
               t.type as prog_type, 'traditional' as type,
               r.status, r.grading_status, r.post_defense_status, r.post_defense_file, r.eligible_for_defense,
               c.course_code, c.course_name, cs.section_code, pg.group_code, pg.group_name
        FROM registrations r
        JOIN topics t ON r.topic_id = t.id
        JOIN users u ON r.lecturer_id = u.id
        LEFT JOIN course_sections cs ON cs.id = r.section_id
        LEFT JOIN courses c ON c.id = cs.course_id
        LEFT JOIN project_groups pg ON pg.id = r.group_id
        WHERE r.id = ? AND r.student_id = ? AND r.status IN ('approved', 'in_progress', 'completed')
        LIMIT 1
    ", [$wsRegId, $student_id]);
} elseif ($wsTrack !== 'course_project') {
    $reg = fetchOne("
        SELECT r.id as reg_id, r.student_id, r.topic_id, r.section_id, r.group_id,
               t.title as topic_title, u.id as lecturer_id, u.full_name as lecturer_name,
               t.type as prog_type, 'traditional' as type,
               r.status, r.grading_status, r.post_defense_status, r.post_defense_file, r.eligible_for_defense,
               c.course_code, c.course_name, cs.section_code, pg.group_code, pg.group_name
        FROM registrations r
        JOIN topics t ON r.topic_id = t.id
        JOIN users u ON r.lecturer_id = u.id
        LEFT JOIN course_sections cs ON cs.id = r.section_id
        LEFT JOIN courses c ON c.id = cs.course_id
        LEFT JOIN project_groups pg ON pg.id = r.group_id
        WHERE r.student_id = ? AND r.section_id IS NULL AND r.status IN ('approved', 'in_progress', 'completed')
        ORDER BY r.id DESC LIMIT 1
    ", [$student_id]);
}

// Redirect Internship students to logbook.php
if ($reg && ($reg['prog_type'] ?? '') === 'internship') {
    header("Location: logbook.php?reg_id=" . (int)$reg['reg_id']);
    exit;
}

if (!$reg && $wsTrack !== 'course_project') {
    // Thử tìm trong B2B
    $b2bReg = fetchOne("
        SELECT i.id as reg_id, t.title as topic_title, ta.lecturer_id, u.full_name as lecturer_name, 'b2b' as type
        FROM enterprise_internships i
        JOIN enterprise_topics t ON i.topic_id = t.id
        JOIN topic_applications ta ON ta.student_id = i.student_id AND ta.topic_id = i.topic_id
        JOIN users u ON ta.lecturer_id = u.id
        WHERE i.student_id = ? AND i.status = 'ongoing'
        ORDER BY i.id DESC LIMIT 1
    ", [$student_id]);

    if ($b2bReg) {
        header("Location: logbook.php");
        exit;
    }
}

$groupRegIds = [];
if ($reg && ($reg['type'] ?? '') === 'traditional') {
    $groupRegIds = [(int)$reg['reg_id']];
    if (!empty($reg['group_id'])) {
        $mateRows = fetchAll(
            "SELECT id FROM registrations WHERE group_id = ? AND topic_id = ? AND status IN ('approved', 'in_progress', 'completed')",
            [(int)$reg['group_id'], (int)$reg['topic_id']]
        );
        foreach ($mateRows as $mr) {
            $groupRegIds[] = (int)$mr['id'];
        }
        $groupRegIds = array_values(array_unique($groupRegIds));
    }
}

// Map table name based on type for queries below
$report_table = ($reg && ($reg['type'] ?? '') === 'b2b') ? 'enterprise_weekly_reports' : 'weekly_reports';
$reg_id_col = ($reg && ($reg['type'] ?? '') === 'b2b') ? 'internship_id' : 'registration_id';

$reg_data = ['tp3_proof_url' => null, 'tp3_status' => 'none'];
$gradeLockRow = null;
if ($reg) {
    $fetchedRegData = ($reg['type'] === 'b2b')
        ? fetchOne("SELECT tp3_proof_url, tp3_status FROM enterprise_internships WHERE id = ?", [$reg['reg_id']])
        : fetchOne("SELECT tp3_proof_url, tp3_status FROM registrations WHERE id = ?", [$reg['reg_id']]);
    if (is_array($fetchedRegData)) {
        $reg_data = $fetchedRegData;
    }
    if (($reg['type'] ?? '') === 'traditional' && count($groupRegIds) > 1) {
        $gradePh = implode(',', array_fill(0, count($groupRegIds), '?'));
        $gradeLockRow = fetchOne(
            "SELECT MAX(CASE WHEN status IN ('completed', 'cancelled', 'rejected') OR grading_status = 'finalized' THEN 1 ELSE 0 END) AS any_locked FROM registrations WHERE id IN ({$gradePh})",
            $groupRegIds
        );
    }
}

$regStatusNorm = strtolower(trim((string)($reg['status'] ?? '')));
$gradingStatusNorm = strtolower(trim((string)($reg['grading_status'] ?? '')));
$postDefenseStatusNorm = strtolower(trim((string)($reg['post_defense_status'] ?? 'not_required')));
if ($postDefenseStatusNorm === '' || $postDefenseStatusNorm === 'none') {
    $postDefenseStatusNorm = 'not_required';
}
$isCourseProjectTrack = $reg && (($reg['prog_type'] ?? '') === 'course_project' || !empty($reg['section_id']));

$isSubmissionLocked = $reg && (
    in_array($regStatusNorm, ['completed', 'cancelled', 'rejected'], true)
    || $gradingStatusNorm === 'finalized'
    || !empty($gradeLockRow['any_locked'])
);
$isTp3Locked = $isSubmissionLocked || strtolower((string)($reg_data['tp3_status'] ?? '')) === 'approved';
$isPostDefenseLocked = !$reg
    || in_array($regStatusNorm, ['completed', 'cancelled', 'rejected'], true)
    || $postDefenseStatusNorm === 'verified'
    || ($isCourseProjectTrack && $postDefenseStatusNorm === 'not_required');


// 3. XỬ LÝ NỘP BÁO CÁO (BAO GỒM UPLOAD FILE)
$renderSubError = static function (int $code, string $title, string $message): never {
    if (file_exists(__DIR__ . '/../includes/error_page.php')) {
        require_once __DIR__ . '/../includes/error_page.php';
        render_error_page($code, $title, $message, BASE_URL . '/student/submissions.php');
    }
    http_response_code($code);
    exit($message);
};

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $reg && isset($_POST['submit_report'])) {

    if (!\SmartThesis\Shared\Infrastructure\Security\CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        $renderSubError(403, 'Phiên làm việc hết hạn', 'Lỗi bảo mật: Phiên làm việc không hợp lệ. Vui lòng quay lại và tải lại trang.');
    }

    if (($reg['type'] ?? '') !== 'b2b' && (int)($reg['student_id'] ?? 0) !== (int)$student_id) {
        $renderSubError(403, 'Không có quyền truy cập', 'Hành vi bị từ chối: Bạn không sở hữu hồ sơ này.');
    }

    if ($isSubmissionLocked) {
        setFlash('danger', 'Hồ sơ đã hoàn tất nghiệm thu hoặc chốt điểm chính thức; biểu mẫu nộp báo cáo tuần đã được khóa.');
        redirect('submissions.php?reg_id=' . (int)$reg['reg_id']);
    }

    $week = (int)$_POST['week_number'];
    $paper = trim($_POST['report_paper']);
    $external_link = trim($_POST['external_link']);
    $product = trim($_POST['report_product']);
    
    if (!empty($external_link)) {
        $product .= "\n\n🔗 Link đính kèm: " . $external_link;
    }

    $reg_id = (int)$reg['reg_id'];

    if (isset($_FILES['report_file']) && (int)($_FILES['report_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $secCheck = ['ok' => true, 'error' => null];
        if (file_exists(__DIR__ . '/../services/UploadSecurityValidator.php')) {
            require_once __DIR__ . '/../services/UploadSecurityValidator.php';
            $secCheck = UploadSecurityValidator::validateFile(
                $_FILES['report_file'],
                ['pdf', 'doc', 'docx', 'zip'],
                [
                    'application/pdf',
                    'application/msword',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'application/zip',
                    'application/x-zip-compressed',
                    'application/octet-stream',
                ],
                50 * 1024 * 1024
            );
        }
        if (!$secCheck['ok']) {
            setFlash('danger', (string)($secCheck['error'] ?? 'Tệp báo cáo tải lên không hợp lệ hoặc không an toàn.'));
            redirect('submissions.php?reg_id=' . $reg_id);
        }
    }

    if (($reg['type'] ?? '') !== 'b2b') {
        // Luồng truyền thống & Đồ án học phần — Delegated to SubmissionBridge [M6.1]
        $fileParam = (isset($_FILES['report_file']) && $_FILES['report_file']['error'] === UPLOAD_ERR_OK)
            ? $_FILES['report_file']
            : null;

        $result = \SmartThesis\Modules\Submission\Presentation\SubmissionBridge::submitWeeklyReport(
            $student_id,
            $reg_id,
            $week,
            $paper,
            $product,
            $fileParam
        );

        if ($result->isSuccess()) {
            setFlash('success', $result->getMessage());
        } else {
            setFlash('danger', $result->getMessage());
        }
        redirect('submissions.php?reg_id=' . $reg_id);
    }

    // Luồng B2B
    $file_path = null;
    if (isset($_FILES['report_file']) && $_FILES['report_file']['error'] === UPLOAD_ERR_OK) {
        $file_name = (string)$_FILES['report_file']['name'];
        $tmp_name = (string)$_FILES['report_file']['tmp_name'];
        $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $new_filename = 'W' . $week . '_SV' . $student_id . '_' . time() . '.' . $ext;
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $file_mime = (string)($finfo->file($tmp_name) ?: 'application/octet-stream');

        try {
            require_once '../services/DocumentService.php';
            $docService = new DocumentService();
            $file_path = $docService->uploadToCloudStorage($tmp_name, $new_filename, $file_mime, 'reports');
        } catch (Exception $e) {
            setFlash('danger', 'Báo cáo lỗi Cloud: ' . $e->getMessage());
            redirect('submissions.php');
        }
    }

    $exist = fetchOne("SELECT id, file_path FROM $report_table WHERE $reg_id_col = ? AND week_number = ?", [$reg_id, $week]);

    if ($exist) {
        if ($file_path === null) {
            $file_path = $exist['file_path'];
        }

        execute(
            "UPDATE $report_table SET report_paper=?, report_product=?, file_path=?, status='pending', created_at=CURRENT_TIMESTAMP WHERE id=?",
            [$paper, $product, $file_path, $exist['id']]
        );

        require_once '../services/NotificationService.php';
        $student_name = $_SESSION['full_name'] ?? 'Sinh viên';
        NotificationService::send($reg['lecturer_id'], 'info', 'Cập nhật Báo cáo từ Sinh viên', "Sinh viên $student_name vừa cập nhật báo cáo Tuần $week.", 'lecturer/submissions.php', true);

        setFlash('success', 'Đã cập nhật lại báo cáo Tuần ' . $week . ' thành công!');
    } else {
        execute(
            "INSERT INTO $report_table ($reg_id_col, week_number, report_paper, report_product, file_path) VALUES (?, ?, ?, ?, ?)",
            [$reg_id, $week, $paper, $product, $file_path]
        );

        require_once '../services/NotificationService.php';
        $student_name = $_SESSION['full_name'] ?? 'Sinh viên';
        NotificationService::send($reg['lecturer_id'], 'info', 'Báo cáo mới từ Sinh viên', "Sinh viên $student_name vừa nộp báo cáo Tuần $week.", 'lecturer/submissions.php', true);
        
        setFlash('success', 'Đã nộp báo cáo Tuần ' . $week . ' thành công!');
    }

    redirect('submissions.php');
}

// 4. XỬ LÝ NỘP MINH CHỨNG THÀNH TÍCH KHOA HỌC (TP3)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $reg && isset($_POST['submit_tp3_proof'])) {
    if (!\SmartThesis\Shared\Infrastructure\Security\CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        $renderSubError(403, 'Phiên làm việc hết hạn', 'Token bảo mật CSRF không hợp lệ. Vui lòng tải lại trang.');
    }

    if ($isTp3Locked) {
        setFlash('danger', 'Hồ sơ đã hoàn tất nghiệm thu hoặc minh chứng TP3 đã khóa; không thể tải lên tệp mới.');
        redirect('submissions.php?reg_id=' . (int)$reg['reg_id']);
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
            redirect('submissions.php');
        }
        $file_name = (string)$_FILES['tp3_file']['name'];
        $tmp_name = (string)$_FILES['tp3_file']['tmp_name'];
        $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $new_filename = 'TP3_SV' . $student_id . '_' . time() . '.' . $ext;
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $file_mime = (string)($finfo->file($tmp_name) ?: 'application/octet-stream');

        try {
            require_once '../services/DocumentService.php';
            $docService = new DocumentService();
            $file_path = $docService->uploadToCloudStorage($tmp_name, $new_filename, $file_mime, 'proofs');

            // Thay thế truy vấn trực tiếp bằng Evaluation Bounded Context (MED-06)
            $res = \SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge::submitTp3Proof(
                (int)$reg['reg_id'],
                (int)$student_id,
                $file_path
            );

            if ($res->isSuccess()) {
                setFlash('success', 'Đã nộp minh chứng thành tích khoa học (TP3) thành công. Đang chờ GV duyệt.');
            } else {
                $docService->deleteFile($file_path);
                setFlash('danger', $res->getError());
            }
        } catch (Exception $e) {
            if (!empty($file_path) && isset($docService)) {
                $docService->deleteFile($file_path);
            }
            setFlash('danger', 'Lỗi upload minh chứng: ' . $e->getMessage());
        }
    } else {
        setFlash('danger', 'Vui lòng chọn tệp minh chứng TP3 hợp lệ.');
    }
    redirect('submissions.php');
}

// 5. XỬ LÝ NỘP BẢN CHỈNH SỬA SAU BẢO VỆ
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $reg && isset($_POST['post_defense_submit'])) {
    if (!\SmartThesis\Shared\Infrastructure\Security\CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        $renderSubError(403, 'Phiên làm việc hết hạn', 'Token bảo mật CSRF không hợp lệ. Vui lòng tải lại trang.');
    }

    if ($isPostDefenseLocked) {
        setFlash('danger', 'Hồ sơ đã hoàn tất nghiệm thu chính thức; không thể nộp thêm bản chỉnh sửa sau bảo vệ.');
        redirect('submissions.php?reg_id=' . (int)$reg['reg_id']);
    }

    if (!isset($_FILES['correction_file']) || $_FILES['correction_file']['error'] !== UPLOAD_ERR_OK) {
        setFlash('danger', 'Vui lòng chọn tệp bản chỉnh sửa hợp lệ.');
        redirect('submissions.php');
    }

    $secCheck = ['ok' => true, 'error' => null];
    if (file_exists(__DIR__ . '/../services/UploadSecurityValidator.php')) {
        require_once __DIR__ . '/../services/UploadSecurityValidator.php';
        $secCheck = UploadSecurityValidator::validateFile(
            $_FILES['correction_file'],
            ['pdf', 'docx'],
            [
                'application/pdf',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/zip',
            ],
            25 * 1024 * 1024
        );
    }
    if (!$secCheck['ok']) {
        setFlash('danger', (string)($secCheck['error'] ?? 'Chỉ chấp nhận tệp PDF hoặc DOCX hợp lệ (tối đa 25MB).'));
        redirect('submissions.php');
    }

    $file_name = (string)$_FILES['correction_file']['name'];
    $tmp_name = (string)$_FILES['correction_file']['tmp_name'];
    $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
    $finfo = new \finfo(FILEINFO_MIME_TYPE);
    $detectedMime = (string)($finfo->file($tmp_name) ?: '');
    $isValidPdf = $ext === 'pdf';
    $new_filename = 'FINAL_SV' . $student_id . '_' . time() . '.' . $ext;
    $file_mime = $isValidPdf ? 'application/pdf' : ($detectedMime ?: 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');

    try {
        require_once '../services/DocumentService.php';
        $docService = new DocumentService();
        $file_path = $docService->uploadToCloudStorage($tmp_name, $new_filename, $file_mime, 'final_theses');
        $res = \SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge::submitPostDefenseRevision(
            (int)$reg['reg_id'],
            (int)$student_id,
            $file_path
        );

        if ($res->isSuccess()) {
            setFlash('success', 'Đã nộp bản chỉnh sửa sau bảo vệ thành công. Đang chờ Giáo vụ xác nhận.');
        } else {
            $docService->deleteFile($file_path);
            setFlash('danger', $res->getError());
        }
    } catch (Exception $e) {
        if (!empty($file_path) && isset($docService)) {
            $docService->deleteFile($file_path);
        }
        setFlash('danger', 'Lỗi upload bản sửa: ' . $e->getMessage());
    }
    redirect('submissions.php' . (!empty($reg['reg_id']) ? ('?reg_id=' . (int)$reg['reg_id']) : ''));
}

$reports = [];

if ($reg) {
    if (($reg['type'] ?? '') === 'b2b') {
        $reports = fetchAll("SELECT *, NULL AS submitter_name, NULL AS submitter_code FROM $report_table WHERE $reg_id_col = ? ORDER BY week_number DESC", [$reg['reg_id']]);
    } else {
        $idsForReports = !empty($groupRegIds) ? $groupRegIds : [(int)$reg['reg_id']];
        $repPlaceholders = implode(',', array_fill(0, count($idsForReports), '?'));
        $reports = fetchAll(
            "SELECT wr.*, u.full_name AS submitter_name, u.username AS submitter_code, r.student_id AS submitter_id
             FROM weekly_reports wr
             JOIN registrations r ON r.id = wr.registration_id
             JOIN users u ON u.id = r.student_id
             WHERE wr.registration_id IN ({$repPlaceholders})
             ORDER BY wr.week_number DESC, wr.created_at DESC, wr.id DESC",
            $idsForReports
        );
    }
}

$projectHealthResult = null;
if ($reg && ($reg['prog_type'] ?? '') !== 'course_project') {
    try {
        $healthBridge = new \SmartThesis\Modules\Intelligence\Presentation\ProjectHealthBridge(null, null, $conn);
        $actorIdentity = new \SmartThesis\Modules\Identity\Domain\UserIdentity(
            (int)$student_id,
            (string)($_SESSION['username'] ?? ''),
            \SmartThesis\Modules\Identity\Domain\Role::fromString('student'),
            (string)($_SESSION['full_name'] ?? 'Sinh viên')
        );
        $preferredTrack = ($reg['type'] === 'b2b')
            ? \SmartThesis\Modules\Intelligence\Domain\Model\ProjectHealthAssessment::TRACK_INTERNSHIP
            : \SmartThesis\Modules\Intelligence\Domain\Model\ProjectHealthAssessment::TRACK_THESIS;
        $projectHealthResult = $healthBridge->analyzeProjectHealth($actorIdentity, (int)$student_id, $preferredTrack);
    } catch (\Throwable $e) {
        $projectHealthResult = null;
    }
}
$healthStatusLabels = [
    'ON_TRACK' => 'Đúng tiến độ',
    'ATTENTION' => 'Cần lưu ý',
    'AT_RISK' => 'Cảnh báo chậm tiến độ',
    'INSUFFICIENT_DATA' => 'Chưa đủ dữ liệu',
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?php 
    $page_title = 'Không gian Làm việc & Báo cáo';
    include '../includes/student_header.php'; 
    ?>
    <style>
        .timeline-line::before {
            content: '';
            position: absolute;
            left: 2rem;
            top: 2rem;
            bottom: 0;
            width: 2px;
            background: #e2e8f0;
            z-index: 0;
        }
        .dark .timeline-line::before { background: #334155; }
    </style>
</head>
<body class="text-slate-800 dark:text-slate-200 antialiased min-h-screen flex flex-col transition-colors duration-300">


    <!-- Navbar Glassmorphism -->
    <?php include '../includes/student_navbar.php'; ?>

    <!-- Main Content -->
    <main class="flex-1 container mx-auto px-4 sm:px-6 py-8 max-w-[1400px]">
        
        <header class="st-page-head">
            <div class="min-w-0">
                <p class="text-xs font-medium text-blue-700 dark:text-blue-400 flex items-center gap-1.5 mb-1.5">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">assignment</span>
                    <span>Tiến độ &amp; Nộp bài</span>
                </p>
                <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight m-0">Báo cáo tiến độ tuần</h1>
                <p class="text-slate-500 dark:text-slate-400 mt-1.5 mb-0 text-sm font-normal">Không gian nộp bài định kỳ, upload tệp tin và tương tác với GVHD.</p>
                <?php if ($reg && ($reg['prog_type'] ?? '') === 'course_project'): ?>
                    <div class="mt-2.5 flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-1 rounded-md bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800 text-xs font-mono font-semibold">
                            <?= htmlE(($reg['course_code'] ?? 'ĐA') . (!empty($reg['section_code']) ? ' · ' . $reg['section_code'] : '')) ?>
                        </span>
                        <?php if (!empty($reg['group_code'])): ?>
                            <span class="px-2.5 py-1 rounded-md bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 text-xs font-medium">
                                Nhóm <?= htmlE($reg['group_code']) ?> (báo cáo dùng chung theo nhóm)
                            </span>
                        <?php endif; ?>
                        <a href="course-projects.php?section_id=<?= (int)($reg['section_id'] ?? 0) ?>" class="text-xs font-semibold text-blue-700 dark:text-blue-400 hover:underline ml-1 no-underline">Về lớp HP &rarr;</a>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($reg): ?>
                <div class="flex items-center gap-3 bg-white dark:bg-slate-900 px-4 py-2.5 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800 shrink-0">
                    <div class="w-10 h-10 rounded-lg bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 flex items-center justify-center font-semibold text-sm shrink-0 border border-blue-200 dark:border-blue-800">
                        <?= htmlE(mb_strtoupper(mb_substr((string)$reg['lecturer_name'], 0, 1, 'UTF-8'), 'UTF-8')) ?>
                    </div>
                    <div>
                        <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-0.5 m-0">Giảng viên hướng dẫn</p>
                        <div class="font-semibold text-slate-900 dark:text-white text-sm"><?= htmlE($reg['lecturer_name']) ?></div>
                    </div>
                </div>
            <?php endif; ?>
        </header>

        <?php if ($isSubmissionLocked): ?>
            <div class="mb-8 p-5 sm:p-6 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 rounded-xl flex flex-col md:flex-row items-start md:items-center justify-between gap-5 shadow-sm">
                <div class="flex items-center gap-4">
                    <div class="w-11 h-11 rounded-lg bg-emerald-600 text-white flex items-center justify-center shrink-0 shadow-sm">
                        <span class="material-symbols-outlined text-2xl" aria-hidden="true">history_edu</span>
                    </div>
                    <div>
                        <h2 class="text-base font-semibold text-emerald-900 dark:text-emerald-200 flex flex-wrap items-center gap-2 m-0">
                            Lưu trữ nhật ký &amp; tiến độ đồ án đã nghiệm thu
                            <span class="px-2.5 py-0.5 rounded-md text-xs bg-emerald-100 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-200 border border-emerald-200 dark:border-emerald-800 font-medium">Chế độ lưu trữ</span>
                        </h2>
                        <p class="text-xs text-emerald-700 dark:text-emerald-400 font-normal mt-1 m-0">Toàn bộ tiến độ và báo cáo của bạn đã được nghiệm thu và chốt điểm chính thức. Các biểu mẫu nộp bài đã khóa để bảo toàn hồ sơ.</p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <a href="results.php?reg_id=<?= (int)$reg['reg_id'] ?>" class="px-4 py-2.5 min-h-[44px] inline-flex items-center bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold transition-colors shadow-sm no-underline">
                        Xem kết quả đánh giá
                    </a>
                    <a href="e-profile.php" class="px-4 py-2.5 min-h-[44px] inline-flex items-center bg-white dark:bg-slate-800 hover:bg-slate-100 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 rounded-lg text-xs font-semibold transition-colors no-underline">
                        E-Profile
                    </a>
                </div>
            </div>
        <?php endif; ?>

        <?php if (hasFlash('success')): ?>
            <div class="bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 rounded-xl p-4 flex items-center gap-3 mb-8 shadow-sm">
                <span class="material-symbols-outlined text-emerald-600 dark:text-emerald-400" aria-hidden="true">check_circle</span>
                <span class="font-medium text-sm"><?= htmlE(getFlash('success')) ?></span>
            </div>
        <?php endif; ?>
        <?php if (hasFlash('danger')): ?>
            <div class="bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 rounded-xl p-4 flex items-center gap-3 mb-8 shadow-sm">
                <span class="material-symbols-outlined text-rose-600 dark:text-rose-400" aria-hidden="true">error</span>
                <span class="font-medium text-sm"><?= htmlE(getFlash('danger')) ?></span>
            </div>
        <?php endif; ?>

        <?php if (!$reg): ?>
            <div class="st-empty-dashed p-10 text-center flex flex-col items-center justify-center">
                <div class="w-16 h-16 rounded-xl bg-amber-50 dark:bg-amber-950/50 flex items-center justify-center border border-amber-200 dark:border-amber-800 mb-5">
                    <span class="material-symbols-outlined text-amber-600 text-3xl" aria-hidden="true">lock</span>
                </div>
                <h2 class="text-lg font-semibold text-slate-900 dark:text-white mb-2">Chưa đủ điều kiện truy cập</h2>
                <p class="text-slate-500 dark:text-slate-400 max-w-md mb-6 font-normal text-sm">Bạn cần đăng ký đề tài và được <strong>Giảng viên duyệt đề cương</strong> trước khi có thể nộp báo cáo tiến độ tuần.</p>
                <a href="my-registration.php" class="px-5 py-2.5 min-h-[44px] bg-blue-700 hover:bg-blue-600 text-white text-xs font-semibold rounded-lg shadow-sm transition-colors flex items-center gap-2 no-underline">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">assignment_turned_in</span> Chuyển đến hồ sơ đăng ký
                </a>
            </div>
        <?php else: ?>
            <?php
                $subTrackLabel = (($reg['prog_type'] ?? '') === 'course_project') ? 'Đồ án HP' : (($reg['type'] ?? '') === 'b2b' ? 'Thực tập DN' : 'Đồ án / TT');
                $subApprovedCount = count(array_filter($reports, fn($r) => ($r['status'] ?? '') === 'approved'));
                $subTp3StatusLabel = ($reg_data['tp3_status'] ?? '') === 'approved' ? 'Đã duyệt (+1.0)' : ((($reg_data['tp3_status'] ?? '') === 'pending' && !empty($reg_data['tp3_proof_url'])) ? 'Chờ duyệt' : 'Chưa nộp');
                $subTp3Dot = ($reg_data['tp3_status'] ?? '') === 'approved' ? 'bg-emerald-600' : ((($reg_data['tp3_status'] ?? '') === 'pending' && !empty($reg_data['tp3_proof_url'])) ? 'bg-amber-500' : 'bg-slate-400');
                $subPostStatus = $postDefenseStatusNorm;
                $isFullyCompleted = ($regStatusNorm === 'completed' || $subPostStatus === 'verified' || ($isCourseProjectTrack && $isSubmissionLocked && $subPostStatus === 'not_required'));
                $subFinalLabel = $isFullyCompleted
                    ? 'Đã nghiệm thu'
                    : ($subPostStatus === 'submitted'
                        ? 'Chờ xác nhận'
                        : (($isSubmissionLocked || $subPostStatus !== 'not_required') ? 'Cần nộp bản sửa' : 'Đang thực hiện'));
                $subFinalDot = $isFullyCompleted
                    ? 'bg-emerald-600'
                    : ($subPostStatus === 'submitted' || $isSubmissionLocked || $subPostStatus !== 'not_required' ? 'bg-amber-500' : 'bg-blue-600');
            ?>

            <!-- 4-Cell Status Summary Strip -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 mb-6" aria-label="Tổng quan tiến độ báo cáo">
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl px-3.5 py-2.5 shadow-sm">
                    <div class="flex items-center gap-1.5 text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">
                        <span class="w-1.5 h-1.5 rounded-full shrink-0 bg-blue-600" aria-hidden="true"></span>
                        <span>1. Lộ trình</span>
                    </div>
                    <p class="text-sm font-semibold text-slate-900 dark:text-white m-0 truncate"><?= htmlE($subTrackLabel) ?></p>
                </div>
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl px-3.5 py-2.5 shadow-sm">
                    <div class="flex items-center gap-1.5 text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">
                        <span class="w-1.5 h-1.5 rounded-full shrink-0 <?= count($reports) > 0 ? 'bg-emerald-600' : 'bg-slate-400' ?>" aria-hidden="true"></span>
                        <span>2. Báo cáo tuần</span>
                    </div>
                    <p class="text-sm font-semibold font-mono tabular-nums text-slate-900 dark:text-white m-0"><?= count($reports) ?>/15 <span class="text-xs font-normal text-slate-500 dark:text-slate-400">(<?= $subApprovedCount ?> đạt)</span></p>
                </div>
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl px-3.5 py-2.5 shadow-sm">
                    <div class="flex items-center gap-1.5 text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">
                        <span class="w-1.5 h-1.5 rounded-full shrink-0 <?= $subTp3Dot ?>" aria-hidden="true"></span>
                        <span>3. Minh chứng TP3</span>
                    </div>
                    <p class="text-sm font-semibold font-mono tabular-nums text-slate-900 dark:text-white m-0 truncate"><?= htmlE($subTp3StatusLabel) ?></p>
                </div>
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl px-3.5 py-2.5 shadow-sm">
                    <div class="flex items-center gap-1.5 text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">
                        <span class="w-1.5 h-1.5 rounded-full shrink-0 <?= $subFinalDot ?>" aria-hidden="true"></span>
                        <span>4. Nghiệm thu</span>
                    </div>
                    <p class="text-sm font-semibold text-slate-900 dark:text-white m-0 truncate"><?= htmlE($subFinalLabel) ?></p>
                </div>
            </div>

            <div class="flex flex-col xl:flex-row gap-8 items-start">
                
                <!-- Left: Form Upload (Bento Card) -->
                <div class="w-full xl:w-5/12 shrink-0 space-y-6">
                    <!-- QUY ĐỊNH TRÌNH BÀY 2025 -->
                    <div class="bento-card overflow-hidden bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 border border-slate-200 dark:border-slate-800 rounded-xl shadow-sm">
                        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                            <h4 class="text-sm font-semibold flex items-center gap-2 m-0 text-slate-900 dark:text-white">
                                <span class="material-symbols-outlined text-amber-600 dark:text-amber-400 text-[18px]" aria-hidden="true">gavel</span> Tiêu chuẩn 2025 (QĐ 369)
                            </h4>
                            <span class="px-2 py-0.5 bg-amber-50 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800 text-[11px] font-medium rounded-md">Bắt buộc</span>
                        </div>
                        <div class="p-5 grid grid-cols-2 gap-3">
                            <div class="bg-slate-50 dark:bg-slate-800/60 rounded-lg p-3 border border-slate-200 dark:border-slate-700">
                                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1 m-0">Font &amp; cỡ chữ</p>
                                <p class="text-sm font-semibold text-slate-900 dark:text-white m-0">Times New Roman, 13pt</p>
                            </div>
                            <div class="bg-slate-50 dark:bg-slate-800/60 rounded-lg p-3 border border-slate-200 dark:border-slate-700">
                                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1 m-0">Giãn dòng</p>
                                <p class="text-sm font-semibold text-slate-900 dark:text-white tabular-nums m-0">1.2 - 1.5 lines</p>
                            </div>
                            <div class="bg-slate-50 dark:bg-slate-800/60 rounded-lg p-3 border border-slate-200 dark:border-slate-700">
                                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1 m-0">Lề trái</p>
                                <p class="text-sm font-semibold text-slate-900 dark:text-white tabular-nums m-0">3.0 cm (Binding)</p>
                            </div>
                            <div class="bg-slate-50 dark:bg-slate-800/60 rounded-lg p-3 border border-slate-200 dark:border-slate-700">
                                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1 m-0">Khác (T/D/P)</p>
                                <p class="text-sm font-semibold text-slate-900 dark:text-white tabular-nums m-0">2.0 cm</p>
                            </div>
                        </div>
                    </div>

                    <!-- MINH CHỨNG THÀNH TÍCH (TP3) -->
                    <div class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden shadow-sm">
                        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                            <h4 class="text-sm font-semibold text-slate-900 dark:text-white flex items-center gap-2 m-0">
                                <span class="material-symbols-outlined text-blue-700 dark:text-blue-400 text-[18px]" aria-hidden="true">military_tech</span> Thành tích &amp; khởi nghiệp (TP3)
                            </h4>
                            <?php if ($reg_data['tp3_status'] === 'approved'): ?>
                                <span class="px-2 py-0.5 bg-emerald-50 text-emerald-700 text-xs font-semibold rounded-md border border-emerald-200 tabular-nums">Đã duyệt (+1.0)</span>
                            <?php elseif ($reg_data['tp3_status'] === 'pending' && $reg_data['tp3_proof_url']): ?>
                                <span class="px-2 py-0.5 bg-amber-50 text-amber-800 text-xs font-semibold rounded-md border border-amber-200">Chờ duyệt</span>
                            <?php endif; ?>
                        </div>
                        <div class="p-6">
                            <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mb-4 leading-relaxed">Upload bài báo khoa học, giải thưởng hoặc chứng chỉ đào tạo khởi nghiệp để nhận tối đa 10% điểm học phần.</p>
                            <?php if (!empty($reg_data['tp3_proof_url'])): ?>
                                <div class="mb-4">
                                    <a href="<?= htmlE($docResolver->getCdnUrl((string)$reg_data['tp3_proof_url'])) ?>" target="_blank" class="inline-flex items-center gap-2 px-3.5 py-2 bg-blue-50 hover:bg-blue-50 text-blue-700 text-xs font-semibold rounded-lg border border-blue-200 transition-colors no-underline">
                                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">description</span> Xem minh chứng TP3 đã nộp
                                    </a>
                                </div>
                            <?php endif; ?>
                            <?php if ($isTp3Locked): ?>
                                <div class="px-3.5 py-2.5 rounded-lg bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex items-center gap-2 text-xs text-slate-600 dark:text-slate-300 font-medium">
                                    <span class="material-symbols-outlined text-[16px] text-slate-500 dark:text-slate-400 shrink-0" aria-hidden="true">lock</span>
                                    <span><?= ($reg_data['tp3_status'] ?? '') === 'approved' ? 'Minh chứng TP3 đã được phê duyệt và khóa chỉnh sửa.' : 'Đã khóa nộp minh chứng TP3 sau khi chốt điểm nghiệm thu.' ?></span>
                                </div>
                            <?php else: ?>
                                <form method="POST" action="submissions.php?reg_id=<?= (int)$reg['reg_id'] ?>" enctype="multipart/form-data" class="flex items-center gap-3">
                                    <input type="hidden" name="csrf_token" value="<?= htmlE($_SESSION['csrf_token']) ?>">
                                    <input type="hidden" name="submit_tp3_proof" value="1">
                                    <label for="tp3_proof_file" class="flex-1 relative group cursor-pointer focus-within:ring-2 focus-within:ring-indigo-500 rounded-lg block">
                                        <span class="sr-only">Chọn tệp minh chứng TP3</span>
                                        <input id="tp3_proof_file" type="file" name="tp3_file" aria-label="Chọn tệp minh chứng TP3" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10" required onchange="this.form.submit()">
                                        <div class="border-2 border-dashed border-slate-200 dark:border-slate-700 rounded-lg py-2.5 px-4 text-center bg-slate-50 dark:bg-slate-800/60 hover:border-primary-400 transition-colors flex items-center justify-center gap-2 min-h-[44px]">
                                            <span class="material-symbols-outlined text-slate-400 text-[20px] group-hover:text-blue-600" aria-hidden="true">add_circle</span>
                                            <span class="text-xs font-semibold text-slate-600 dark:text-slate-300"><?= $reg_data['tp3_proof_url'] ? 'Cập nhật minh chứng' : 'Tải lên minh chứng' ?></span>
                                        </div>
                                    </label>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- AI04 PROJECT HEALTH ADVISORY CARD (NON-AUTHORITATIVE) -->
                    <div class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden shadow-sm">
                        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2">
                            <h2 class="text-sm font-semibold text-slate-900 dark:text-white flex items-center gap-2 m-0">
                                <span class="material-symbols-outlined text-blue-600 text-[18px]" aria-hidden="true">monitoring</span> Sức khỏe tiến độ (AI04)
                            </h2>
                            <span class="px-2 py-0.5 bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 text-[11px] font-mono font-medium rounded-md border border-blue-200 dark:border-blue-800">AI_SUGGESTED · Tham khảo</span>
                        </div>
                        <div class="p-6 space-y-4">
                            <?php if (!is_array($projectHealthResult) || empty($projectHealthResult['success']) || empty($projectHealthResult['assessment'])): ?>
                                <p class="text-xs text-slate-500 dark:text-slate-400 font-normal m-0">Tín hiệu tiến độ AI hiện chưa khả dụng.</p>
                            <?php else:
                                $assessment = $projectHealthResult['assessment'];
                                $hStatus = (string)($assessment['overall_status'] ?? 'INSUFFICIENT_DATA');
                                $hCompleteness = (string)($assessment['data_completeness'] ?? 'INSUFFICIENT');
                                $hBadgeCls = $hStatus === 'ON_TRACK'
                                    ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800'
                                    : ($hStatus === 'AT_RISK'
                                        ? 'bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-800'
                                        : ($hStatus === 'ATTENTION' ? 'bg-amber-50 dark:bg-amber-950/50 text-amber-800 dark:text-amber-300 border-amber-200 dark:border-amber-800' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700'));
                            ?>
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="px-2.5 py-1 rounded-md text-xs font-semibold border <?= $hBadgeCls ?>">
                                        <?= htmlE($healthStatusLabels[$hStatus] ?? $hStatus) ?>
                                    </span>
                                    <span class="text-xs font-mono font-medium text-slate-500">Độ đầy đủ dữ liệu: <?= htmlE($hCompleteness) ?></span>
                                </div>
                                <?php if (!empty($assessment['summary_explanations']) && is_array($assessment['summary_explanations'])): ?>
                                    <ul class="space-y-1.5 text-xs text-slate-600 dark:text-slate-300 leading-relaxed pl-4 list-disc">
                                        <?php foreach (array_slice($assessment['summary_explanations'], 0, 3) as $line): ?>
                                            <li><?= htmlE((string)$line) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 pt-2 border-t border-slate-100 dark:border-slate-800 m-0">
                                    Chỉ số tham khảo tổng hợp từ nhật ký &amp; mốc nộp bài; không thay thế nhận xét hay quyết định chấm điểm của GVHD/Hội đồng.
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <!-- POST-DEFENSE CORRECTION (Only when post-defense workflow applies) -->
                    <?php if ($postDefenseStatusNorm !== 'not_required' || (!$isCourseProjectTrack && $gradingStatusNorm === 'finalized' && $regStatusNorm !== 'completed')): ?>
                        <div class="bento-card bg-white dark:bg-slate-900 rounded-xl overflow-hidden border border-blue-200 dark:border-blue-800 shadow-sm">
                            <div class="px-6 py-4 border-b border-blue-200 dark:border-blue-800 bg-blue-50 dark:bg-blue-950/40 flex items-center justify-between">
                                <h2 class="text-sm font-semibold text-slate-900 dark:text-white flex items-center gap-2 m-0">
                                    <span class="material-symbols-outlined text-blue-700 dark:text-blue-400 text-[18px]" aria-hidden="true">verified</span> Hoàn thiện sau bảo vệ
                                </h2>
                                <span class="px-2 py-0.5 bg-white dark:bg-slate-800 text-blue-700 dark:text-blue-300 text-xs font-medium rounded-md border border-blue-200 dark:border-blue-800"><?= $isPostDefenseLocked ? 'Đã khóa' : 'Bước cuối' ?></span>
                            </div>
                            <div class="p-6">
                                <?php if ($isPostDefenseLocked): ?>
                                    <div class="bg-emerald-50 dark:bg-emerald-950/30 rounded-xl p-5 border border-emerald-200 dark:border-emerald-800 text-center">
                                        <span class="material-symbols-outlined text-emerald-600 dark:text-emerald-400 text-[32px] mb-2" aria-hidden="true">task_alt</span>
                                        <h3 class="text-emerald-900 dark:text-emerald-200 text-base font-semibold m-0">Hồ sơ đã hoàn tất nghiệm thu</h3>
                                        <p class="text-emerald-700 dark:text-emerald-400 text-xs font-normal mt-1 m-0">Bản nộp cuối cùng đã được xác nhận và khóa chỉnh sửa.</p>
                                    </div>
                                <?php else: ?>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mb-4 leading-relaxed">
                                        Bạn cần nộp bản <strong>Báo cáo tổng hợp đã chỉnh sửa</strong> theo ý kiến của Hội đồng bảo vệ để chốt điểm chính thức.
                                    </p>
                                    <form method="POST" action="submissions.php?reg_id=<?= (int)$reg['reg_id'] ?>" enctype="multipart/form-data">
                                        <input type="hidden" name="csrf_token" value="<?= htmlE($_SESSION['csrf_token']) ?>">
                                        <input type="hidden" name="post_defense_submit" value="1">
                                        <div class="space-y-3">
                                            <label for="correction_file_input" class="relative group cursor-pointer focus-within:ring-2 focus-within:ring-indigo-500 rounded-xl block">
                                                <span class="sr-only">Tải lên bản chỉnh sửa cuối cùng</span>
                                                <input id="correction_file_input" type="file" name="correction_file" aria-label="Tải lên bản chỉnh sửa cuối cùng" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10" required onchange="this.form.submit()">
                                                <div class="border-2 border-dashed border-blue-200 dark:border-blue-800 rounded-xl py-6 px-4 text-center bg-blue-50 dark:bg-blue-950/40 transition-colors flex flex-col items-center gap-1.5">
                                                    <span class="material-symbols-outlined text-blue-600 dark:text-blue-400 text-[28px]" aria-hidden="true">upload_file</span>
                                                    <span class="text-sm font-semibold text-blue-700 dark:text-blue-300"><?= $reg['post_defense_file'] ? 'Nộp lại bản chỉnh sửa' : 'Tải lên bản chỉnh sửa cuối cùng' ?></span>
                                                    <span class="text-xs text-slate-500 dark:text-slate-400 font-medium">Chỉ hỗ trợ PDF, DOCX</span>
                                                </div>
                                            </label>
                                            <?php if ($postDefenseStatusNorm === 'submitted'): ?>
                                                <div class="flex items-center gap-2 text-amber-800 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/50 px-3.5 py-2 rounded-lg border border-amber-200 dark:border-amber-800">
                                                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">hourglass_bottom</span>
                                                    <span class="text-xs font-medium">Đang chờ Giáo vụ xác nhận bản nộp...</span>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden sticky top-24 shadow-sm">
                        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/60 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <span class="material-symbols-outlined <?= $isSubmissionLocked ? 'text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 border-slate-200 dark:border-slate-700' : 'text-blue-700 dark:text-blue-400 bg-blue-50 dark:bg-blue-950/60 border-blue-200 dark:border-blue-800' ?> p-2 rounded-lg border" aria-hidden="true"><?= $isSubmissionLocked ? 'lock' : 'upload_file' ?></span>
                                <h2 class="text-base font-semibold text-slate-900 dark:text-white m-0">Biểu mẫu nộp bài</h2>
                            </div>
                            <?php if ($isSubmissionLocked): ?>
                                <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">Đã khóa</span>
                            <?php endif; ?>
                        </div>
                        <div class="p-6">
                            <?php if ($isSubmissionLocked): ?>
                                <div class="rounded-xl p-5 bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 space-y-3" data-submission-form-locked="true">
                                    <div class="flex items-start gap-3">
                                        <div class="w-9 h-9 rounded-lg bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 flex items-center justify-center shrink-0">
                                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">verified</span>
                                        </div>
                                        <div class="space-y-1 min-w-0">
                                            <h3 class="text-sm font-semibold text-slate-900 dark:text-white m-0">Biểu mẫu nộp báo cáo đã khóa</h3>
                                            <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed m-0">
                                                Hồ sơ đề tài đã hoàn thành nghiệm thu và chốt điểm chính thức. Bạn không thể gửi mới hoặc ghi đè báo cáo tiến độ tuần trên hồ sơ đã đóng sổ.
                                            </p>
                                        </div>
                                    </div>
                                    <div class="pt-2 border-t border-slate-200 dark:border-slate-700 flex flex-wrap items-center gap-2">
                                        <a href="results.php?reg_id=<?= (int)$reg['reg_id'] ?>" class="px-3.5 py-2 min-h-[44px] inline-flex items-center gap-1.5 bg-blue-700 hover:bg-blue-600 text-white rounded-lg text-xs font-semibold transition-colors no-underline">
                                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">workspace_premium</span>
                                            <span>Xem bảng điểm</span>
                                        </a>
                                        <a href="e-profile.php" class="px-3.5 py-2 min-h-[44px] inline-flex items-center gap-1.5 bg-white dark:bg-slate-900 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-semibold transition-colors no-underline">
                                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">badge</span>
                                            <span>Mở E-Profile</span>
                                        </a>
                                    </div>
                                </div>
                            <?php else: ?>
                            <form method="POST" action="submissions.php?reg_id=<?= (int)$reg['reg_id'] ?>" enctype="multipart/form-data">
                                <input type="hidden" name="csrf_token" value="<?= htmlE($_SESSION['csrf_token']) ?>">

                                <div class="mb-5">
                                    <label for="sub_week_number" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5 flex items-center gap-1.5"><span class="material-symbols-outlined text-[16px] text-slate-400" aria-hidden="true">calendar_month</span> Chọn tuần báo cáo</label>
                                    <div class="relative">
                                        <select id="sub_week_number" name="week_number" class="st-stu-control font-medium cursor-pointer appearance-none" style="padding-right: 2.5rem;" required>
                                            <option value="" disabled selected>-- Chỉ định Tuần --</option>
                                            <?php for ($i = 1; $i <= 15; $i++): ?>
                                                <option value="<?= $i ?>">Tiến độ Tuần <?= $i ?></option>
                                            <?php endfor; ?>
                                        </select>
                                        <span class="material-symbols-outlined absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none" aria-hidden="true">expand_more</span>
                                    </div>
                                </div>

                                <div class="mb-5">
                                    <label for="report_file" class="flex items-center gap-1.5 text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">
                                        <span class="material-symbols-outlined text-[16px] text-blue-600" aria-hidden="true">attach_file</span> Đính kèm tệp minh chứng
                                    </label>
                                    <div class="relative group cursor-pointer focus-within:ring-2 focus-within:ring-indigo-500 rounded-xl">
                                        <input type="file" name="report_file" id="report_file" accept=".pdf,.doc,.docx,.zip" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10" onchange="document.getElementById('file_name_display').textContent = this.files[0] ? this.files[0].name : 'Chưa chọn file nào...';">
                                        <div class="w-full border-2 border-dashed border-slate-300 dark:border-slate-700 rounded-xl p-5 text-center bg-slate-50 dark:bg-slate-800/60 transition-colors">
                                            <span class="material-symbols-outlined text-slate-400 group-hover:text-blue-600 transition-colors mb-1.5 text-[28px]" aria-hidden="true">cloud_upload</span>
                                            <p id="file_name_display" class="text-sm font-semibold text-slate-700 dark:text-slate-200 m-0">Kéo thả hoặc chọn tệp tại đây</p>
                                            <p class="text-xs text-slate-500 mt-1 m-0">Hỗ trợ: PDF, DOCX, ZIP (tối đa 50MB)</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-5">
                                    <label for="sub_report_paper" class="flex items-center gap-1.5 text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">
                                        <span class="material-symbols-outlined text-[16px] text-blue-600" aria-hidden="true">description</span> Nội dung bài viết
                                    </label>
                                    <textarea id="sub_report_paper" name="report_paper" class="st-stu-control resize-none" rows="3" placeholder="Tóm tắt công việc đã làm..." required></textarea>
                                </div>

                                <div class="mb-5">
                                    <label for="sub_report_product" class="flex items-center gap-1.5 text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">
                                        <span class="material-symbols-outlined text-[16px] text-emerald-600" aria-hidden="true">code</span> Tiến độ sản phẩm
                                    </label>
                                    <textarea id="sub_report_product" name="report_product" class="st-stu-control resize-none" rows="3" placeholder="Các module mã nguồn đã hoàn thành..." required></textarea>
                                </div>

                                <div class="mb-6">
                                    <label for="sub_external_link" class="flex items-center gap-1.5 text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">
                                        <span class="material-symbols-outlined text-[16px] text-amber-600" aria-hidden="true">link</span> Liên kết ngoài (không bắt buộc)
                                    </label>
                                    <input id="sub_external_link" type="url" name="external_link" class="st-stu-control" placeholder="https://github.com/...">
                                </div>

                                <input type="hidden" name="submit_report" value="1">
                                <button type="submit" class="w-full min-h-[44px] px-4 py-2.5 bg-blue-700 hover:bg-blue-600 text-white text-xs font-semibold rounded-lg shadow-sm transition-colors flex items-center justify-center gap-2 cursor-pointer border-0">
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">send</span> Gửi báo cáo tuần
                                </button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Right: Timeline / History (Bento Card) -->
                <div class="w-full xl:w-7/12">
                    <div class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden h-full flex flex-col relative shadow-sm">
                        <div class="px-6 py-5 border-b border-slate-100 dark:border-slate-800 flex justify-between items-center bg-slate-50 dark:bg-slate-800/60 sticky top-0 z-20">
                            <h2 class="text-base font-semibold flex items-center gap-2.5 text-slate-900 dark:text-white m-0">
                                <span class="material-symbols-outlined text-slate-500 dark:text-slate-300 bg-white dark:bg-slate-800 p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 shadow-sm" aria-hidden="true">history</span>
                                Lịch sử tiến độ
                            </h2>
                            <div class="flex items-center gap-2.5">
                                <span class="px-3 py-1 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 text-xs font-mono font-medium rounded-md tabular-nums">
                                    Đã nộp: <?= count($reports) ?> / 15
                                </span>
                                <div class="hidden sm:flex items-center gap-1.5 px-3 py-1 bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800 text-blue-700 dark:text-blue-300 text-xs font-medium rounded-md">
                                    <span class="material-symbols-outlined text-[14px]" aria-hidden="true">psychology</span> AI Guard hoạt động
                                </div>
                            </div>
                        </div>

                        <div class="p-5 sm:p-6 bg-white dark:bg-slate-900 flex-1">
                            <?php if (empty($reports)): ?>
                                <div class="st-empty-dashed">
                                    <span class="material-symbols-outlined text-[40px] text-slate-300 dark:text-slate-600 mb-3 block" aria-hidden="true">history_toggle_off</span>
                                    <h3 class="font-semibold text-base text-slate-800 dark:text-white mb-1.5">Chưa có lịch sử nộp bài</h3>
                                    <p class="text-slate-500 dark:text-slate-400 text-sm font-normal m-0">Các báo cáo tuần sẽ hiển thị theo từng mốc thời gian tại đây.</p>
                                </div>
                            <?php else: ?>
                                <div class="space-y-4">
                                    <?php foreach ($reports as $rp): ?>
                                        <?php
                                        $rpStatus = (string)($rp['status'] ?? 'pending');
                                        $statusMeta = match ($rpStatus) {
                                            'approved' => [
                                                'text' => 'Đạt yêu cầu',
                                                'icon' => 'verified',
                                                'badge' => 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800',
                                                'commentBox' => 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800',
                                                'commentIcon' => 'text-emerald-600 dark:text-emerald-400',
                                                'weekMod' => 'is-done',
                                            ],
                                            'revision_required' => [
                                                'text' => 'Làm lại',
                                                'icon' => 'error',
                                                'badge' => 'bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-800',
                                                'commentBox' => 'bg-rose-50 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800',
                                                'commentIcon' => 'text-rose-600 dark:text-rose-400',
                                                'weekMod' => '',
                                            ],
                                            default => [
                                                'text' => 'Chờ duyệt',
                                                'icon' => 'hourglass_empty',
                                                'badge' => 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700',
                                                'commentBox' => 'bg-slate-50 dark:bg-slate-800/60 border-slate-200 dark:border-slate-700',
                                                'commentIcon' => 'text-slate-500 dark:text-slate-400',
                                                'weekMod' => 'is-active',
                                            ],
                                        };
                                        ?>
                                        <article class="st-row-card flex-col sm:flex-row">
                                            <div class="st-week-badge <?= $statusMeta['weekMod'] ?>">
                                                <span class="text-xs font-semibold leading-none">W<?= (int)$rp['week_number'] ?></span>
                                                <span class="text-[10px] font-medium opacity-80 mt-1"><?= date('d/m', strtotime($rp['created_at'])) ?></span>
                                            </div>

                                            <div class="flex-1 min-w-0 w-full space-y-4">
                                                <div class="flex flex-wrap justify-between items-center gap-2.5 pb-3 border-b border-slate-100 dark:border-slate-800">
                                                    <div class="flex flex-wrap items-center gap-2.5 min-w-0">
                                                        <h3 class="font-semibold text-slate-900 dark:text-white m-0 text-sm sm:text-base tabular-nums">Báo cáo tuần <?= (int)$rp['week_number'] ?></h3>
                                                        <span class="text-xs font-mono tabular-nums text-slate-500 dark:text-slate-400 inline-flex items-center gap-1">
                                                            <span class="material-symbols-outlined text-[14px]" aria-hidden="true">schedule</span> <?= date('d/m/Y', strtotime($rp['created_at'])) ?>
                                                        </span>
                                                        <?php if (!empty($rp['submitter_name'])): ?>
                                                            <span class="px-2 py-0.5 rounded-md bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 text-xs font-medium border border-blue-200 dark:border-blue-800">
                                                                Người nộp: <?= htmlE($rp['submitter_name']) ?>
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>

                                                    <?php
                                                    $rpFilePath = trim((string)($rp['file_path'] ?? ''));
                                                    $rpFileExt = $rpFilePath !== '' ? strtolower(pathinfo($rpFilePath, PATHINFO_EXTENSION)) : '';
                                                    $hasStoredSim = isset($rp['plagiarism_score']) && $rp['plagiarism_score'] !== null && is_numeric($rp['plagiarism_score']);
                                                    $storedSimScore = $hasStoredSim ? (float)$rp['plagiarism_score'] : null;
                                                    $canScanZipCode = !$isCourseProjectTrack
                                                        && $rpFileExt === 'zip'
                                                        && !str_starts_with($rpFilePath, 'gdrive://')
                                                        && !str_starts_with($rpFilePath, 'http://')
                                                        && !str_starts_with($rpFilePath, 'https://');
                                                    ?>
                                                    <div class="flex flex-wrap items-center gap-2">
                                                        <?php if ($hasStoredSim && $storedSimScore !== null): ?>
                                                            <?php
                                                            $simSafe = $storedSimScore <= 30.0;
                                                            $simCls = $simSafe
                                                                ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800'
                                                                : 'bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-800';
                                                            ?>
                                                            <?php if ($canScanZipCode && !$isSubmissionLocked): ?>
                                                                <button type="button" id="integrity-badge-<?= (int)$rp['id'] ?>" class="inline-flex items-center gap-1.5 px-2.5 py-1 min-h-[36px] text-xs font-semibold rounded-md border <?= $simCls ?> cursor-pointer" onclick="scanIntegrity(<?= (int)$rp['id'] ?>, <?= htmlE(json_encode($rpFilePath, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>)" title="Nhấn để quét lại cấu trúc mã nguồn (.ZIP)">
                                                                    <span class="material-symbols-outlined text-[14px]" aria-hidden="true"><?= $simSafe ? 'verified' : 'warning' ?></span>
                                                                    <span class="font-mono tabular-nums">AST: <?= number_format($storedSimScore, 2) ?>%</span>
                                                                </button>
                                                            <?php else: ?>
                                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold rounded-md border <?= $simSafe ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800' : 'bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-800' ?>" title="Chỉ số kiểm tra tương đồng đã ghi nhận">
                                                                    <span class="material-symbols-outlined text-[14px]" aria-hidden="true"><?= $simSafe ? 'verified' : 'warning' ?></span>
                                                                    <span class="font-mono tabular-nums">AST: <?= number_format($storedSimScore, 2) ?>%</span>
                                                                </span>
                                                            <?php endif; ?>
                                                        <?php elseif ($canScanZipCode): ?>
                                                            <button type="button" id="integrity-badge-<?= (int)$rp['id'] ?>" class="flex items-center gap-1.5 px-3 py-1.5 min-h-[44px] bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 text-xs font-semibold rounded-lg border border-slate-200 dark:border-slate-700 shadow-sm cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-800" onclick="scanIntegrity(<?= (int)$rp['id'] ?>, <?= htmlE(json_encode($rpFilePath, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>)">
                                                                <span class="material-symbols-outlined text-[14px]" aria-hidden="true">security</span> Quét mã (.ZIP)
                                                            </button>
                                                        <?php elseif ($rpFileExt !== ''): ?>
                                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-mono font-medium rounded-md bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700" title="Quét cấu trúc mã nguồn AST chỉ áp dụng cho gói tệp .ZIP">
                                                                <span class="material-symbols-outlined text-[14px]" aria-hidden="true">description</span> .<?= htmlE(strtoupper($rpFileExt)) ?>
                                                            </span>
                                                        <?php endif; ?>
                                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-medium rounded-md border <?= $statusMeta['badge'] ?>">
                                                            <span class="material-symbols-outlined text-[14px]" aria-hidden="true"><?= $statusMeta['icon'] ?></span> <?= $statusMeta['text'] ?>
                                                        </span>
                                                    </div>
                                                </div>

                                                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                                    <div>
                                                        <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 border-b border-slate-100 dark:border-slate-800 pb-2 mb-2 flex items-center gap-1.5 m-0">
                                                            <span class="text-blue-600 dark:text-blue-400 material-symbols-outlined text-[16px]" aria-hidden="true">description</span> Bài viết
                                                        </p>
                                                        <div class="text-sm text-slate-700 dark:text-slate-300 font-normal leading-relaxed whitespace-pre-wrap"><?= htmlE($rp['report_paper']) ?></div>
                                                    </div>
                                                    <div>
                                                        <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 border-b border-slate-100 dark:border-slate-800 pb-2 mb-2 flex items-center gap-1.5 m-0">
                                                            <span class="text-emerald-600 dark:text-emerald-400 material-symbols-outlined text-[16px]" aria-hidden="true">code</span> Sản phẩm / Code
                                                        </p>
                                                        <div class="text-sm text-slate-700 dark:text-slate-300 font-normal leading-relaxed whitespace-pre-wrap"><?= htmlE($rp['report_product']) ?></div>
                                                    </div>
                                                </div>

                                                <?php if (!empty($rp['file_path'])): ?>
                                                    <div>
                                                        <a href="<?= htmlE($docResolver->getCdnUrl($rp['file_path'])) ?>" download class="inline-flex items-center gap-2 px-3.5 py-2 min-h-[44px] bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-semibold rounded-lg transition-colors border border-slate-200 dark:border-slate-700 shadow-sm no-underline">
                                                            <span class="material-symbols-outlined text-[18px] text-blue-700 dark:text-blue-400" aria-hidden="true">download</span> Tải tệp đính kèm
                                                        </a>
                                                    </div>
                                                <?php endif; ?>

                                                <?php if (!empty($rp['lecturer_comment'])): ?>
                                                    <div class="p-4 rounded-xl flex items-start gap-3 border <?= $statusMeta['commentBox'] ?>">
                                                        <span class="material-symbols-outlined <?= $statusMeta['commentIcon'] ?> text-[20px] shrink-0" aria-hidden="true">chat</span>
                                                        <div>
                                                            <p class="text-xs font-semibold text-slate-900 dark:text-white mb-1">Giảng viên nhận xét:</p>
                                                            <p class="text-sm text-slate-700 dark:text-slate-300 font-normal leading-relaxed whitespace-pre-wrap m-0"><?= htmlE($rp['lecturer_comment']) ?></p>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </article>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

        <?php endif; ?>

    </main>

    <script>
        async function scanIntegrity(reportId, filePath) {
            const badge = document.getElementById('integrity-badge-' + reportId);
            if (!badge) return;
            if (!filePath || !/\.zip$/i.test(String(filePath))) {
                badge.textContent = 'Chỉ quét tệp .ZIP';
                badge.className = 'flex items-center gap-1.5 px-3 py-1 bg-slate-100 text-slate-600 text-xs font-semibold rounded-lg border border-slate-200';
                return;
            }
            
            badge.innerHTML = '<span class="material-symbols-outlined text-[14px] animate-spin">sync</span> Đang quét...';
            badge.className = 'flex items-center gap-1.5 px-3 py-1 bg-blue-50 text-blue-700 text-xs font-semibold rounded-lg border border-blue-200 shadow-sm cursor-wait';

            try {
                const response = await fetch('../api/proctoring/scan_code.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': <?= json_encode(\SmartThesis\Shared\Infrastructure\Security\CsrfManager::generateToken(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?> },
                    body: JSON.stringify({ 
                        report_id: reportId,
                        file_path: filePath
                    })
                });
                const data = await response.json().catch(function () { return {}; });

                if (response.ok && data.status === 'success' && data.data) {
                    const score = data.data.score;
                    const isSafe = score <= 30;
                    badge.innerHTML = `<span class="material-symbols-outlined text-[14px]">${isSafe ? 'verified' : 'warning'}</span> AST: ${escapeHtml(String(score))}%`;
                    badge.className = `flex items-center gap-1.5 px-3 py-1 ${isSafe ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200' } text-xs font-semibold rounded-lg border shadow-sm cursor-pointer`;
                    badge.title = isSafe ? 'Cấu trúc mã nguồn đạt chuẩn độc bản.' : 'Phát hiện tương đồng cao trong cấu trúc logic.';
                } else {
                    badge.innerHTML = '<span class="material-symbols-outlined text-[14px]">info</span> Chưa khả dụng';
                    badge.className = 'flex items-center gap-1.5 px-3 py-1 bg-slate-100 text-slate-600 text-xs font-semibold rounded-lg border border-slate-200';
                    badge.title = (data && data.message) ? String(data.message) : 'Tệp báo cáo không khả dụng để quét AST.';
                }
            } catch (_) {
                badge.innerHTML = '<span class="material-symbols-outlined text-[14px]">error</span> Quét lỗi';
                badge.className = 'flex items-center gap-1.5 px-3 py-1 bg-rose-50 text-rose-700 text-xs font-semibold rounded-lg border border-rose-200 shadow-sm cursor-pointer';
            }
        }
    </script>
    <?php include '../includes/student_footer.php'; ?>
</body>
</html>
