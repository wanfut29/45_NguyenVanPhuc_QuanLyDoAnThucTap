<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/CopyrightService.php';
require_once '../services/IntegrityService.php';
require_once '../services/DocumentService.php';
require_once '../services/NotificationService.php';
require_once '../services/AuditService.php';

set_time_limit(3600); 
ignore_user_abort(true);

checkRole('student');

use SmartThesis\Shared\Infrastructure\Security\CsrfManager;
use SmartThesis\Modules\Submission\Infrastructure\ZipSubmissionValidator;
use SmartThesis\Modules\Submission\Presentation\SubmissionBridge;

$student_id = currentUser();
$page_title = 'Nộp Báo cáo Thực tập & Nghiệm thu DN';

// 1. Lấy thông tin Thực tập (B2B hoặc Internal, hỗ trợ cả B2B thuần registration_id IS NULL và không lấy nhầm course_project)
$activeWs = resolveCurrentStudentWorkspace();
$wsRegId = ($activeWs && !empty($activeWs['registration_id'])) ? (int)$activeWs['registration_id'] : 0;
$wsInternId = ($activeWs && !empty($activeWs['internship_id'])) ? (int)$activeWs['internship_id'] : 0;
$wsTrack = (string)($activeWs['track_type'] ?? '');

$internship = null;
if ($wsTrack === 'b2b') {
    if ($wsInternId > 0) {
        $internship = fetchOne("
            SELECT ei.id as internship_id, ei.registration_id as linked_registration_id,
                   et.title as topic_title, e.name as enterprise_name,
                   ei.status, ei.is_locked, ei.grading_status as ei_grading_status,
                   r.status as reg_status, r.grading_status as reg_grading_status,
                   r.final_submission_status as reg_final_status, r.section_id as reg_section_id
            FROM enterprise_internships ei
            JOIN enterprise_topics et ON ei.topic_id = et.id
            JOIN enterprises e ON ei.enterprise_id = e.id
            LEFT JOIN registrations r ON r.id = ei.registration_id
            WHERE ei.id = ? AND ei.student_id = ?
              AND ei.status IN ('ongoing', 'completed')
              AND (ei.registration_id IS NULL OR r.section_id IS NULL)
            LIMIT 1
        ", [$wsInternId, $student_id]);
    } elseif ($wsRegId > 0) {
        $internship = fetchOne("
            SELECT ei.id as internship_id, ei.registration_id as linked_registration_id,
                   et.title as topic_title, e.name as enterprise_name,
                   ei.status, ei.is_locked, ei.grading_status as ei_grading_status,
                   r.status as reg_status, r.grading_status as reg_grading_status,
                   r.final_submission_status as reg_final_status, r.section_id as reg_section_id
            FROM enterprise_internships ei
            JOIN enterprise_topics et ON ei.topic_id = et.id
            JOIN enterprises e ON ei.enterprise_id = e.id
            LEFT JOIN registrations r ON r.id = ei.registration_id
            WHERE ei.student_id = ? AND ei.registration_id = ?
              AND ei.status IN ('ongoing', 'completed')
              AND r.section_id IS NULL
            ORDER BY ei.id DESC LIMIT 1
        ", [$student_id, $wsRegId]);
    }
} elseif ($wsRegId > 0 && $wsTrack === 'internship') {
    $internship = fetchOne("
        SELECT ei.id as internship_id, ei.registration_id as linked_registration_id,
               et.title as topic_title, e.name as enterprise_name,
               ei.status, ei.is_locked, ei.grading_status as ei_grading_status,
               r.status as reg_status, r.grading_status as reg_grading_status,
               r.final_submission_status as reg_final_status, r.section_id as reg_section_id
        FROM enterprise_internships ei
        JOIN enterprise_topics et ON ei.topic_id = et.id
        JOIN enterprises e ON ei.enterprise_id = e.id
        LEFT JOIN registrations r ON r.id = ei.registration_id
        WHERE ei.student_id = ? AND ei.registration_id = ?
          AND ei.status IN ('ongoing', 'completed')
          AND r.section_id IS NULL
        ORDER BY ei.id DESC LIMIT 1
    ", [$student_id, $wsRegId]);

    if (!$internship) {
        $internship = fetchOne("
            SELECT r.id as registration_id, t.title as topic_title, 'Khoa CNTT' as enterprise_name,
                   r.status, 0 as is_locked, r.grading_status as reg_grading_status,
                   r.final_submission_status as reg_final_status
            FROM registrations r
            JOIN topics t ON r.topic_id = t.id
            WHERE r.id = ? AND r.student_id = ? AND t.type = 'internship' AND r.section_id IS NULL
              AND r.status IN ('approved', 'in_progress', 'completed')
            LIMIT 1
        ", [$wsRegId, $student_id]);
    }
}

if (!$internship) {
    $internship = fetchOne("
        SELECT ei.id as internship_id, ei.registration_id as linked_registration_id,
               et.title as topic_title, e.name as enterprise_name,
               ei.status, ei.is_locked, ei.grading_status as ei_grading_status,
               r.status as reg_status, r.grading_status as reg_grading_status,
               r.final_submission_status as reg_final_status, r.section_id as reg_section_id
        FROM enterprise_internships ei
        JOIN enterprise_topics et ON ei.topic_id = et.id
        JOIN enterprises e ON ei.enterprise_id = e.id
        LEFT JOIN registrations r ON r.id = ei.registration_id
        WHERE ei.student_id = ?
          AND ei.status IN ('ongoing', 'completed')
          AND (ei.registration_id IS NULL OR r.section_id IS NULL)
        ORDER BY (ei.status = 'ongoing') DESC, ei.id DESC LIMIT 1
    ", [$student_id]);
}

// Fallback to internal internship if no B2B found
if (!$internship) {
    $internship = fetchOne("
        SELECT r.id as registration_id, t.title as topic_title, 'Khoa CNTT' as enterprise_name,
               r.status, 0 as is_locked, r.grading_status as reg_grading_status,
               r.final_submission_status as reg_final_status
        FROM registrations r
        JOIN topics t ON r.topic_id = t.id
        WHERE r.student_id = ? AND t.type = 'internship' AND r.section_id IS NULL
          AND r.status IN ('approved', 'in_progress', 'completed')
        ORDER BY (r.status IN ('approved', 'in_progress')) DESC, r.id DESC LIMIT 1
    ", [$student_id]);
}

if (!$internship) {
    setFlash('danger', 'Bạn không có đợt thực tập nào đang diễn ra để nộp báo cáo.');
    redirect('dashboard.php');
}

$isB2B = isset($internship['internship_id']);
$targetId = $isB2B ? (int)$internship['internship_id'] : (int)$internship['registration_id'];
$idColumn = $isB2B ? 'internship_id' : 'registration_id';

$last_submission = fetchOne("SELECT * FROM submissions WHERE $idColumn = ? ORDER BY submitted_at DESC LIMIT 1", [$targetId]);
$approvedSubmission = fetchOne("SELECT id FROM submissions WHERE $idColumn = ? AND status = 'approved' LIMIT 1", [$targetId]);

$isActiveStatus = $isB2B
    ? ((string)($internship['status'] ?? '') === 'ongoing')
    : in_array((string)($internship['status'] ?? ''), ['approved', 'in_progress'], true);
$isSubmissionLocked = (int)($internship['is_locked'] ?? 0) === 1
    || !$isActiveStatus
    || (string)($internship['ei_grading_status'] ?? 'pending') === 'finalized'
    || (string)($internship['reg_grading_status'] ?? 'pending') === 'finalized'
    || (string)($internship['reg_final_status'] ?? 'none') === 'approved'
    || (!empty($internship['reg_status']) && !in_array((string)$internship['reg_status'], ['approved', 'in_progress'], true))
    || ($approvedSubmission !== null);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_internship'])) {
    $csrfToken = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;
    if (!CsrfManager::validateToken($csrfToken)) {
        setFlash('danger', 'Lỗi xác thực bảo mật (CSRF token không hợp lệ). Vui lòng tải lại trang và thử lại.');
        redirect('internship-final-submission.php');
    }
    if ($isSubmissionLocked) {
        http_response_code(409);
        setFlash('danger', 'Hồ sơ thực tập đã được duyệt, bị khóa hoặc chốt điểm; không thể nộp lại.');
        redirect('internship-final-submission.php');
    }
    if (isset($_FILES['final_zip']) && $_FILES['final_zip']['error'] === UPLOAD_ERR_OK) {
        $secCheck = ['ok' => true, 'error' => null];
        if (file_exists(__DIR__ . '/../services/UploadSecurityValidator.php')) {
            require_once __DIR__ . '/../services/UploadSecurityValidator.php';
            $secCheck = UploadSecurityValidator::validateFile(
                $_FILES['final_zip'],
                ['zip'],
                ['application/zip', 'application/x-zip-compressed', 'application/x-zip', 'application/octet-stream'],
                50 * 1024 * 1024
            );
        }
        $file_tmp = $_FILES['final_zip']['tmp_name'];
        $file_name = $_FILES['final_zip']['name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        if (!$secCheck['ok']) {
            setFlash('danger', (string)($secCheck['error'] ?? 'Tệp .ZIP tải lên không hợp lệ hoặc không an toàn.'));
        } elseif ($file_ext !== 'zip') {
            setFlash('danger', 'Vui lòng nộp hồ sơ thực tập dưới dạng tệp nén .ZIP (Bao gồm Báo cáo PDF và Sản phẩm)');
        } else {
            $validation = (new ZipSubmissionValidator())->validateInternship($file_tmp);
            if ($validation->isFailure()) {
                setFlash('danger', $validation->getMessage());
            } else {
                $submissionResult = SubmissionBridge::submitInternshipFinal(
                    $student_id,
                    $isB2B ? $targetId : null,
                    !$isB2B ? $targetId : null,
                    $_FILES['final_zip'],
                    (string)($_POST['note'] ?? '')
                );

                if ($submissionResult->isSuccess()) {
                    setFlash('success', 'Báo cáo thực tập của bạn đã được nộp thành công và đang chờ xác thực.');
                    redirect('internship-final-submission.php');
                } else {
                    setFlash('danger', $submissionResult->getMessage());
                }
            }
        }
    } else {
        $errCode = (int)($_FILES['final_zip']['error'] ?? UPLOAD_ERR_NO_FILE);
        $msg = ($errCode === UPLOAD_ERR_INI_SIZE || $errCode === UPLOAD_ERR_FORM_SIZE)
            ? 'Dung lượng tệp nén .ZIP vượt quá giới hạn tối đa cho phép.'
            : 'Vui lòng chọn một tệp nén .ZIP hợp lệ trước khi nhấn nộp bài.';
        setFlash('danger', $msg);
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?php 
    $page_title = 'Nộp Báo cáo Thực tập (Bản cuối)';
    include '../includes/student_header.php'; 
    ?>
</head>
<body class="text-slate-800 dark:text-slate-200 antialiased min-h-screen flex flex-col">

    <?php include '../includes/student_navbar.php'; ?>

    <main class="flex-1 w-full container mx-auto px-4 py-10 pb-28 md:pb-12 max-w-[1000px]">
        
        <div class="st-page-head">
            <div class="space-y-1.5">
                <div class="inline-flex items-center gap-2 px-2.5 py-1 bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 rounded-md text-xs font-medium border border-emerald-200 dark:border-emerald-800">
                    <span class="material-symbols-outlined text-[14px]" aria-hidden="true">verified</span> Hoàn tất thực tập
                </div>
                <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight m-0">Nộp báo cáo thực tập</h1>
                <p class="text-slate-500 dark:text-slate-400 text-sm sm:text-base max-w-2xl font-normal m-0">Hoàn tất kỳ thực tập tại <strong><?= htmlE($internship['enterprise_name']) ?></strong> bằng cách nộp báo cáo và sản phẩm cuối kỳ.</p>
            </div>
            <div class="shrink-0">
                <a href="logbook.php" class="inline-flex items-center gap-2 px-4 py-2.5 min-h-[44px] bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-semibold rounded-lg hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors text-xs no-underline shadow-sm">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">edit_note</span> Nhật ký thực tập
                </a>
            </div>
        </div>

        <?php if (hasFlash('success')): ?>
            <div class="bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 rounded-xl p-4 mb-8 flex items-center gap-3 shadow-sm">
                <span class="material-symbols-outlined text-emerald-600 dark:text-emerald-400" aria-hidden="true">check_circle</span>
                <p class="font-medium text-sm m-0"><?= htmlE(getFlash('success')) ?></p>
            </div>
        <?php endif; ?>

        <?php if (hasFlash('danger')): ?>
            <div class="bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 rounded-xl p-4 mb-8 flex items-center gap-3 shadow-sm">
                <span class="material-symbols-outlined text-rose-600 dark:text-rose-400" aria-hidden="true">error</span>
                <p class="font-medium text-sm m-0"><?= htmlE(getFlash('danger')) ?></p>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <!-- Left: Info & Guidelines -->
            <div class="lg:col-span-4 space-y-6">
                <div class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-6 shadow-sm">
                    <h2 class="font-semibold text-slate-900 dark:text-white mb-4 flex items-center gap-2 text-sm m-0">
                        <span class="material-symbols-outlined text-blue-700 dark:text-blue-400 text-[18px]" aria-hidden="true">info</span> Hướng dẫn nộp bài
                    </h2>
                    <ul class="space-y-3.5 text-sm text-slate-600 dark:text-slate-400 font-normal list-none p-0 m-0">
                        <li class="flex gap-3 items-start">
                            <span class="w-5 h-5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 flex items-center justify-center text-xs font-mono font-semibold shrink-0 tabular-nums mt-0.5">1</span>
                            Nén tất cả tài liệu vào 1 tệp .ZIP
                        </li>
                        <li class="flex gap-3 items-start">
                            <span class="w-5 h-5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 flex items-center justify-center text-xs font-mono font-semibold shrink-0 tabular-nums mt-0.5">2</span>
                            Bắt buộc có Báo cáo Thực tập (PDF)
                        </li>
                        <li class="flex gap-3 items-start">
                            <span class="w-5 h-5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 flex items-center justify-center text-xs font-mono font-semibold shrink-0 tabular-nums mt-0.5">3</span>
                            Có thể đính kèm Source code hoặc liên kết demo trong tệp nén
                        </li>
                    </ul>
                </div>

                <?php if ($last_submission): ?>
                <div class="st-spotlight-card space-y-4">
                    <p class="text-xs font-semibold text-blue-700 dark:text-blue-400 m-0">Trạng thái gần nhất</p>
                    <div class="flex items-center gap-3.5">
                        <div class="w-10 h-10 bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800 rounded-lg flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-blue-700 dark:text-blue-300" aria-hidden="true">check_circle</span>
                        </div>
                        <div>
                            <p class="font-semibold text-sm text-slate-900 dark:text-white m-0">Đã nộp bài</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400 font-mono tabular-nums m-0"><?= date('d/m/Y H:i', strtotime($last_submission['submitted_at'])) ?></p>
                        </div>
                    </div>
                    <a href="copyright-certificate.php?id=<?= (int)$last_submission['id'] ?>" class="w-full py-2.5 min-h-[44px] flex items-center justify-center bg-blue-700 hover:bg-blue-600 rounded-lg text-center text-xs font-semibold transition-colors text-white no-underline">Xem chứng chỉ TSA</a>
                </div>
                <?php endif; ?>
            </div>

            <!-- Right: Upload Form -->
            <div class="lg:col-span-8">
                <div class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-6 sm:p-8 shadow-sm">
                    <?php if ($isSubmissionLocked): ?>
                        <div class="bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-200 rounded-xl p-5 flex items-start gap-3">
                            <span class="material-symbols-outlined text-amber-600 dark:text-amber-400 shrink-0" aria-hidden="true">lock</span>
                            <div>
                                <p class="font-semibold text-sm m-0">Hồ sơ nộp báo cáo thực tập đã được khóa</p>
                                <p class="text-xs font-normal mt-1 mb-0">Báo cáo của bạn đã được phê duyệt, đánh giá hoặc kỳ thực tập đã kết thúc/chốt điểm. Bạn chỉ có thể xem lại trạng thái và chứng chỉ TSA.</p>
                            </div>
                        </div>
                    <?php else: ?>
                    <form method="POST" enctype="multipart/form-data" class="space-y-6">
                        <?= CsrfManager::getFieldHtml() ?>
                        <div>
                            <label for="internship_final_zip" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-2">Tệp hồ sơ thực tập (.ZIP)</label>
                            <div class="relative group focus-within:ring-2 focus-within:ring-indigo-500 rounded-xl">
                                <input id="internship_final_zip" type="file" name="final_zip" accept=".zip" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10" required onchange="document.getElementById('intern-file-label').textContent = this.files[0] ? this.files[0].name : 'Kéo thả file .ZIP vào đây hoặc nhấn để chọn';">
                                <div class="border-2 border-dashed border-slate-200 dark:border-slate-700 rounded-xl p-8 text-center transition-colors bg-slate-50 dark:bg-slate-800/60">
                                    <span class="material-symbols-outlined text-4xl text-slate-400 dark:text-slate-500 mb-2" aria-hidden="true">cloud_upload</span>
                                    <p id="intern-file-label" class="text-sm font-semibold text-slate-700 dark:text-slate-200 m-0">Kéo thả file .ZIP vào đây hoặc nhấn để chọn</p>
                                    <p class="text-xs text-slate-500 mt-1.5 font-normal m-0">Dung lượng tối đa: 50MB</p>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label for="internship_note" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-2">Ghi chú (tùy chọn)</label>
                            <textarea id="internship_note" name="note" rows="4" class="st-stu-control" placeholder="Ghi chú về sản phẩm hoặc link demo..."></textarea>
                        </div>

                        <button type="submit" name="submit_internship" class="w-full min-h-[44px] py-3 bg-blue-700 hover:bg-blue-600 text-white font-semibold rounded-lg shadow-sm transition-colors flex items-center justify-center gap-2 text-xs cursor-pointer border-0">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">task_alt</span> Hoàn thành &amp; nộp báo cáo
                        </button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <?php include '../includes/student_footer.php'; ?>
</body>
</html>
