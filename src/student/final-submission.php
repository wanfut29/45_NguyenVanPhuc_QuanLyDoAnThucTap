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
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !\SmartThesis\Shared\Infrastructure\Security\CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
    http_response_code(403);
    exit('CSRF token không hợp lệ.');
}
checkDefensePhaseLock();
$student_id = currentUser();
$page_title = 'Nộp Đồ án Tốt nghiệp & Bảo vệ Bản quyền';

$reg = fetchOne("
    SELECT r.id as reg_id, t.title as topic_title, t.type as topic_type, r.lecturer_id, r.status, r.grading_status, r.outline_status, r.final_submission_status,
           r.binding_color, r.final_hard_copy_count
    FROM registrations r 
    JOIN topics t ON r.topic_id = t.id 
    WHERE r.student_id = ? AND r.status IN ('approved', 'in_progress', 'completed')
    ORDER BY r.id DESC LIMIT 1
", [$student_id]);

if (!$reg) {
    setFlash('danger', 'Chưa có hồ sơ đăng ký được phê duyệt để xem hoặc nộp báo cáo cuối kỳ.');
    redirect('my-registration.php');
}
$isReadOnly = $reg['status'] === 'completed' || $reg['grading_status'] === 'finalized';
if ($isReadOnly && $_SERVER['REQUEST_METHOD'] === 'POST') {
    http_response_code(409);
    exit('Hồ sơ đã hoàn tất hoặc chốt điểm; chỉ được xem, không thể nộp lại.');
}
if (!$isReadOnly && $reg['outline_status'] !== 'approved') {
    setFlash('danger', 'Bạn cần được Giảng viên duyệt Đề cương trước khi nộp Đồ án cuối kỳ.');
    redirect('my-registration.php');
}

$last_submission = fetchOne("SELECT * FROM submissions WHERE registration_id = ? ORDER BY submitted_at DESC LIMIT 1", [$reg['reg_id']]);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_final'])) {
    if (!isset($_FILES['final_zip']) || $_FILES['final_zip']['error'] !== UPLOAD_ERR_OK) {
        setFlash('danger', 'Vui lòng chọn tệp nén .ZIP hợp lệ.');
    } else {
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
        if (!$secCheck['ok']) {
            setFlash('danger', (string)($secCheck['error'] ?? 'Tệp .ZIP tải lên không hợp lệ hoặc không an toàn.'));
        } else {
            $result = \SmartThesis\Modules\Submission\Presentation\SubmissionBridge::submitFinalThesis(
                $student_id,
                (int)$reg['reg_id'],
                $_FILES['final_zip'],
                $_POST['note'] ?? null
            );

            if ($result->isSuccess()) {
                setFlash('success', $result->getMessage());
                redirect('final-submission.php');
            } else {
                setFlash('danger', $result->getMessage());
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?php 
    $page_title = 'Nộp Đồ án Tốt nghiệp & Bảo vệ Bản quyền';
    include '../includes/student_header.php'; 
    ?>
</head>
<body class="text-slate-800 dark:text-slate-200 antialiased min-h-screen flex flex-col transition-colors duration-300">

    <!-- Navbar Glassmorphism -->
    <?php include '../includes/student_navbar.php'; ?>

    <!-- Main Content -->
    <main class="flex-1 container mx-auto px-4 sm:px-6 py-10 pb-28 md:pb-12 max-w-[1200px]">
        
        <!-- Header Section -->
        <div class="mb-12 text-center">
            <div class="inline-flex items-center gap-2 px-3 py-1.5 bg-indigo-50 dark:bg-indigo-500/10 border border-indigo-100 dark:border-indigo-500/20 text-indigo-700 dark:text-indigo-300 rounded-full text-[10px] font-black uppercase tracking-widest mb-4 shadow-sm">
                <span class="material-symbols-outlined text-[14px]" aria-hidden="true">psychology</span> Powered by Gemini AI &amp; TSA
            </div>
            <h1 class="text-4xl font-black text-slate-900 dark:text-white mb-4 tracking-tight">Trung tâm Xác thực &amp; Nộp bài</h1>
            <p class="text-slate-500 dark:text-slate-400 text-lg max-w-2xl mx-auto font-medium">Nơi sinh viên xác lập quyền sở hữu trí tuệ đối với sản phẩm đồ án và nộp báo cáo cuối kỳ để chuẩn bị bảo vệ trước Hội đồng.</p>
        </div>

        <?php if (hasFlash('success')): ?>
            <div class="bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 rounded-[2rem] p-6 flex items-center gap-5 mb-10 shadow-sm transition-all">
                <div class="w-14 h-14 rounded-2xl bg-emerald-500 text-white flex items-center justify-center shrink-0 shadow-lg shadow-emerald-500/30">
                    <span class="material-symbols-outlined text-[28px]" aria-hidden="true">verified</span>
                </div>
                <div>
                    <p class="font-black text-lg mb-0.5">Giao dịch thành công</p>
                    <p class="text-sm font-medium opacity-90 m-0"><?= htmlE(getFlash('success')) ?></p>
                </div>
            </div>
        <?php endif; ?>

        <?php if (hasFlash('danger')): ?>
            <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-[2rem] p-6 flex items-center gap-5 mb-10 shadow-sm transition-all">
                <div class="w-14 h-14 rounded-2xl bg-rose-500 text-white flex items-center justify-center shrink-0 shadow-lg shadow-rose-500/30">
                    <span class="material-symbols-outlined text-[28px]">error</span>
                </div>
                <div>
                    <h6 class="font-black text-lg mb-0.5">Phát hiện lỗi</h6>
                    <p class="text-sm font-medium opacity-90"><?= htmlE(getFlash('danger')) ?></p>
                </div>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Left Column: Dashboard & Status -->
            <div class="lg:col-span-1 flex flex-col gap-8">
                
                <!-- Status Card -->
                <div class="bg-slate-900 rounded-[2.5rem] p-8 md:p-10 text-white shadow-2xl relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-48 h-48 bg-primary-600/30 blur-[80px] rounded-full translate-x-1/2 -translate-y-1/2 pointer-events-none"></div>
                    
                    <h4 class="text-xl font-black mb-8 flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary-400">analytics</span> Trạng thái Hiện tại
                    </h4>
                    
                    <div class="space-y-8">
                        <!-- TSA IP Protection Badge -->
                        <div class="bg-white/5 rounded-[1.5rem] p-6 border border-white/10 relative overflow-hidden group">
                            <div class="absolute -right-8 -top-8 w-24 h-24 bg-primary-500/20 rounded-full blur-2xl group-hover:bg-primary-500/40 transition-colors"></div>
                            <p class="text-[10px] text-white/50 uppercase tracking-widest mb-3 font-black flex items-center gap-2">
                                <span class="material-symbols-outlined text-[14px]">verified</span> TSA IP Protection
                            </p>
                            <div class="flex items-center justify-between gap-3 relative z-10">
                                <div>
                                    <p class="text-xs font-mono break-all text-primary-200 mb-1 font-bold">
                                        <?= $last_submission['copyright_hash'] ?? '--- PENDING ---' ?>
                                    </p>
                                    <p class="text-[9px] text-white/40 font-bold uppercase tracking-widest">Legacy timestamp record — unverified</p>
                                </div>
                                <?php if ($last_submission): ?>
                                    <div class="shrink-0 bg-white/10 w-10 h-10 flex items-center justify-center rounded-xl border border-white/10">
                                        <span class="material-symbols-outlined text-primary-400 text-[20px]">workspace_premium</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div>
                            <p class="text-[10px] text-white/50 uppercase tracking-widest mb-3 font-black flex items-center justify-between">
                                Tiến trình Bảo vệ
                                <span class="text-white"><?= $last_submission ? 'Trình hội đồng' : 'Bản nháp' ?></span>
                            </p>
                            <div class="flex items-center gap-4">
                                <div class="flex-grow h-2 bg-white/10 rounded-full overflow-hidden">
                                    <div class="h-full bg-primary-500 rounded-full transition-all duration-1000 shadow-[0_0_10px_rgba(59,130,246,0.8)]" style="width: <?= $last_submission ? '100%' : '20%' ?>"></div>
                                </div>
                            </div>
                        </div>

                        <?php if ($last_submission): ?>
                            <div class="pt-6 border-t border-white/10">
                                <a href="copyright-certificate.php?id=<?= $last_submission['id'] ?>" target="_blank" class="w-full py-4 bg-primary-600 hover:bg-primary-500 text-white font-black text-sm rounded-2xl shadow-lg shadow-primary-600/30 flex items-center justify-center gap-2 transition-all active:scale-95 group">
                                    <span class="material-symbols-outlined text-[20px] group-hover:rotate-12 transition-transform">military_tech</span> XEM CHỨNG CHỈ BÀN QUYỀN
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Plagiarism Box -->
                <?php if ($last_submission && $last_submission['plagiarism_score'] !== null): ?>
                    <div class="bento-card p-8 relative overflow-hidden">
                        <div class="absolute top-0 right-0 px-4 py-2 bg-indigo-600 text-white text-[9px] font-black uppercase tracking-widest rounded-bl-2xl shadow-sm">
                            Gemini AST Verified
                        </div>
                        
                        <h4 class="text-lg font-black text-slate-800 mb-6 flex items-center gap-2">
                            <span class="material-symbols-outlined text-indigo-500 text-[24px]">troubleshoot</span> AI Guard
                        </h4>
                        
                        <div class="flex items-center justify-between mb-6">
                            <span class="text-sm font-bold text-slate-500 uppercase tracking-widest">Tỷ lệ tương đồng mã:</span>
                            <div class="flex flex-col items-end">
                                <span class="text-3xl font-black <?= $last_submission['plagiarism_score'] > 30 ? 'text-rose-600' : 'text-emerald-600' ?>">
                                    <?= $last_submission['plagiarism_score'] ?>%
                                </span>
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest mt-1">Winnowing Alg.</span>
                            </div>
                        </div>

                        <div class="p-5 rounded-2xl <?= $last_submission['plagiarism_score'] > 30 ? 'bg-rose-50 border border-rose-200' : 'bg-emerald-50 border border-emerald-200' ?>">
                            <p class="text-xs font-medium leading-relaxed <?= $last_submission['plagiarism_score'] > 30 ? 'text-rose-800' : 'text-emerald-800' ?>">
                                <?= $last_submission['plagiarism_score'] > 30 
                                    ? "<strong class='font-black'>CẢNH BÁO:</strong> Phát hiện tương đồng cấu trúc logic. Hệ thống khuyến nghị giải trình chi tiết với GVHD."
                                    : "<strong class='font-black'>AN TOÀN:</strong> Cấu trúc mã nguồn đạt chuẩn độc bản." ?>
                            </p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Right Column: Form Section -->
            <div class="lg:col-span-2 space-y-8">
                
                <!-- Quy định nộp bản cứng -->
                <div class="bento-card p-8 md:p-10">
                    <h4 class="text-lg font-black text-slate-800 mb-8 flex items-center gap-3">
                        <span class="material-symbols-outlined text-slate-500 bg-slate-100 p-2 rounded-xl">menu_book</span> Quy định In ấn & Bản cứng
                    </h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                        <div class="p-6 rounded-[1.5rem] border <?= $reg['topic_type'] === 'thesis' ? 'bg-emerald-50 border-emerald-200' : 'bg-blue-50 border-blue-200' ?>">
                            <p class="text-[10px] font-black <?= $reg['topic_type'] === 'thesis' ? 'text-emerald-700' : 'text-blue-700' ?> uppercase tracking-widest mb-3">Màu bìa quy định</p>
                            <div class="flex items-center gap-4">
                                <div class="w-10 h-10 rounded-xl <?= $reg['topic_type'] === 'thesis' ? 'bg-emerald-600' : 'bg-blue-600' ?> shadow-lg"></div>
                                <p class="font-black text-lg text-slate-800"><?= $reg['topic_type'] === 'thesis' ? 'Xanh Lá' : 'Xanh Dương' ?></p>
                            </div>
                        </div>
                        <div class="p-6 rounded-[1.5rem] bg-slate-800 text-white shadow-xl relative overflow-hidden">
                            <div class="absolute right-0 bottom-0 opacity-10 transform translate-x-1/4 translate-y-1/4">
                                <span class="material-symbols-outlined text-[100px]">inventory_2</span>
                            </div>
                            <p class="text-[10px] font-black text-white/50 uppercase tracking-widest mb-3 relative z-10">Số lượng bản nộp</p>
                            <div class="flex items-center gap-3 relative z-10">
                                <span class="material-symbols-outlined text-primary-400 text-[24px]">inventory_2</span>
                                <p class="font-black text-lg">02 Bản cứng + 01 CD</p>
                            </div>
                        </div>
                    </div>
                    <div class="mt-8 p-5 bg-amber-50 border border-amber-200 rounded-2xl flex items-start gap-4">
                        <span class="material-symbols-outlined text-amber-500 text-[24px] shrink-0 mt-0.5">info</span>
                        <p class="text-sm text-amber-800 leading-relaxed font-medium">
                            Lưu ý: Bạn phải nộp đủ số lượng bản cứng cho Giáo vụ khoa sau khi được Giảng viên HD duyệt bản mềm trên hệ thống.
                        </p>
                    </div>
                </div>

                <!-- Form Upload -->
                <div class="bento-card p-8 md:p-12 relative overflow-hidden">
                    <h3 class="text-2xl font-black text-slate-900 mb-8 flex items-center gap-3">
                        <span class="material-symbols-outlined text-primary-600 bg-primary-50 p-2.5 rounded-2xl border border-primary-100">cloud_upload</span>
                        Hồ sơ Nộp Sản phẩm
                    </h3>

                    <!-- Processing Overlay -->
                    <div id="processing-overlay" class="hidden absolute inset-0 z-50 flex items-center justify-center bg-white/90 backdrop-blur-sm transition-all duration-500 rounded-[2rem]">
                        <div class="text-center scale-90 animate-in fade-in zoom-in duration-300">
                            <div class="relative w-24 h-24 mx-auto mb-8">
                                <div class="absolute inset-0 border-4 border-slate-100 rounded-full"></div>
                                <div class="absolute inset-0 border-4 border-primary-600 border-t-transparent rounded-full animate-spin"></div>
                                <span class="material-symbols-outlined absolute inset-0 flex items-center justify-center text-primary-600 text-[32px] animate-pulse">security</span>
                            </div>
                            <h4 class="text-xl font-black text-slate-900 mb-2">Đang xử lý Hồ sơ...</h4>
                            <p class="text-sm font-medium text-slate-500 leading-relaxed">
                                Hệ thống đang tải tệp lên Cloud, ký số bản quyền <br>và kiểm tra đạo văn.
                            </p>
                            <div class="mt-4 inline-block px-4 py-1.5 bg-orange-50 text-orange-700 text-[10px] font-black uppercase tracking-widest rounded-lg border border-orange-200">
                                Vui lòng không đóng trang web
                            </div>
                        </div>
                    </div>

                    <?php if ($isReadOnly || $reg['final_submission_status'] === 'submitted' || $reg['final_submission_status'] === 'approved'): ?>
                        <!-- Locked State -->
                        <?php if ($isReadOnly): ?><p class="mb-4 font-bold" data-submission-readonly="true">Hồ sơ đã hoàn tất hoặc chốt điểm. Báo cáo cuối kỳ chỉ được xem; không thể nộp lại.</p><?php endif; ?>
                        <div class="py-16 px-8 text-center bg-slate-50 border-2 border-dashed border-slate-200 rounded-[2rem]">
                            <div class="w-24 h-24 bg-white rounded-full flex items-center justify-center mx-auto mb-6 shadow-sm border border-slate-100">
                                <?php if ($reg['final_submission_status'] === 'approved'): ?>
                                    <span class="material-symbols-outlined text-emerald-500 text-[48px]">task_alt</span>
                                <?php else: ?>
                                    <span class="material-symbols-outlined text-amber-500 text-[48px] animate-pulse">lock</span>
                                <?php endif; ?>
                            </div>
                            <h4 class="text-xl font-black text-slate-900 mb-4">
                                <?= $reg['final_submission_status'] === 'approved' ? 'Hồ sơ đã được phê duyệt' : 'Hồ sơ đang chờ phê duyệt' ?>
                            </h4>
                            <p class="text-sm font-medium text-slate-500 max-w-md mx-auto leading-relaxed mb-8">
                                <?php if ($reg['final_submission_status'] === 'approved'): ?>
                                    Chúc mừng! Sản phẩm cuối kỳ của bạn đã được Giảng viên hướng dẫn chấp thuận. Bạn có thể tiến hành in ấn và nộp bản cứng.
                                <?php else: ?>
                                    Bạn đã nộp bài thành công. Hiện tại hồ sơ đang ở trạng thái khóa để Giảng viên thẩm định chất lượng và bản quyền.
                                <?php endif; ?>
                            </p>
                            <?php
                            $fs_map = [
                                'approved' => 'ĐÃ PHÊ DUYỆT',
                                'submitted' => 'ĐÃ NỘP - CHỜ DUYỆT',
                                'pending' => 'CHỜ DUYỆT',
                                'rejected' => 'YÊU CẦU NỘP LẠI',
                            ];
                            $fs_text = $fs_map[strtolower((string)($reg['final_submission_status'] ?? ''))] ?? strtoupper((string)($reg['final_submission_status'] ?? 'CHƯA NỘP'));
                            ?>
                            <div class="inline-flex items-center gap-2 px-6 py-3 bg-white rounded-xl border border-slate-200 text-[11px] font-black uppercase tracking-widest text-slate-600 shadow-sm">
                                TRẠNG THÁI: <?= htmlE($fs_text) ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Active Upload Form -->
                        <?php if ($reg['final_submission_status'] === 'rejected'): ?>
                            <div class="mb-8 p-5 bg-rose-50 border border-rose-200 rounded-2xl flex items-start gap-4">
                                <span class="material-symbols-outlined text-rose-600 text-[24px] shrink-0">info</span>
                                <div>
                                    <h6 class="text-xs font-black text-rose-800 uppercase tracking-widest mb-1">Giảng viên yêu cầu nộp lại</h6>
                                    <p class="text-sm font-medium text-rose-700/80">Vui lòng kiểm tra phản hồi của giảng viên và nộp bản cập nhật chính xác nhất.</p>
                                </div>
                            </div>
                        <?php endif; ?>

                        <form method="POST" enctype="multipart/form-data" onsubmit="document.getElementById('processing-overlay').classList.remove('hidden');">
                            <?= \SmartThesis\Shared\Infrastructure\Security\CsrfManager::getFieldHtml() ?>
                            <div class="mb-10">
                                <label for="final_zip_input" class="block text-xs font-black text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-4 flex items-center gap-2">
                                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">folder_zip</span> I. Tệp tin Nguồn (Source Code)
                                </label>
                                <div class="relative group">
                                    <input id="final_zip_input" type="file" name="final_zip" accept=".zip" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10" required onchange="document.getElementById('file-label').innerHTML = this.files[0] ? escapeHtml(this.files[0].name) : 'Kéo thả hoặc nhấn để chọn tệp .ZIP'">
                                    <div class="border-2 border-dashed border-slate-300 dark:border-slate-700 group-hover:border-primary-400 rounded-[2rem] p-12 text-center transition-all bg-slate-50 dark:bg-slate-800/60 group-hover:bg-primary-50/50 dark:group-hover:bg-primary-950/30 relative overflow-hidden">
                                        <span class="material-symbols-outlined text-[64px] text-slate-300 group-hover:text-primary-500 group-hover:scale-110 transition-all mb-4">backup</span>
                                        <p id="file-label" class="text-lg font-bold text-slate-700">Kéo thả hoặc nhấn để chọn tệp .ZIP</p>
                                        <p class="text-[10px] font-black text-slate-400 mt-3 uppercase tracking-widest">Tối đa: 50MB (Source code + Báo cáo)</p>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-10">
                                <label for="final_note_input" class="block text-xs font-black text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-4 flex items-center gap-2">
                                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">edit_note</span> II. Ghi chú của Sinh viên
                                </label>
                                <textarea id="final_note_input" name="note" class="w-full rounded-2xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/80 px-6 py-5 text-sm font-medium text-slate-700 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-800 focus:ring-2 focus:ring-primary-500/30 outline-none transition-all placeholder:text-slate-400 shadow-inner resize-none" rows="4" placeholder="Mô tả ngắn gọn về sản phẩm, các công nghệ sử dụng, hoặc lời nhắn gửi đến hội đồng..."><?= htmlE($last_submission['note'] ?? '') ?></textarea>
                            </div>

                            <div class="flex flex-col md:flex-row items-center gap-8 pt-8 border-t border-slate-100">
                                <div class="flex-grow">
                                    <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest leading-relaxed">
                                        <span class="text-rose-500 text-lg align-middle leading-none">*</span> Khi nộp bài, bạn cam kết đây là sản phẩm trí tuệ của mình. Mọi hành vi sao chép sẽ bị xử lý theo quy định của nhà trường.
                                    </p>
                                </div>
                                <button type="submit" name="submit_final" class="w-full md:w-auto px-8 py-4 bg-slate-900 text-white font-black rounded-xl shadow-xl shadow-slate-900/20 hover:bg-black hover:-translate-y-0.5 active:translate-y-0 transition-all text-sm flex items-center justify-center gap-2 shrink-0">
                                    <span class="material-symbols-outlined text-[20px]">gavel</span> XÁC THỰC & NỘP BÀI
                                </button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>

                <!-- Timeline/History -->
                <?php if ($last_submission): ?>
                    <div class="mt-8 bg-white border border-slate-200 rounded-[2rem] p-8 shadow-sm">
                        <h5 class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-6 flex items-center gap-2">
                            <span class="material-symbols-outlined text-[16px]">history</span> Lịch sử giao dịch
                        </h5>
                        <div class="flex items-center gap-5">
                            <div class="w-12 h-12 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-center shrink-0 shadow-sm relative">
                                <span class="material-symbols-outlined text-slate-600 text-[20px]">description</span>
                                <div class="absolute -right-1 -bottom-1 w-4 h-4 rounded-full bg-emerald-500 border-2 border-white shadow-[0_0_10px_rgba(16,185,129,0.5)]"></div>
                            </div>
                            <div class="flex-grow overflow-hidden">
                                <p class="text-sm font-bold text-slate-800 truncate mb-1" title="<?= htmlE($last_submission['file_name']) ?>">
                                    <?= htmlE($last_submission['file_name']) ?>
                                </p>
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">
                                    <?= date('H:i - d/m/Y', strtotime($last_submission['submitted_at'])) ?>
                                </p>
                            </div>
                            <span class="px-3 py-1.5 bg-indigo-50 text-indigo-700 text-[10px] font-black rounded-lg uppercase tracking-widest border border-indigo-100 shrink-0 shadow-sm">
                                ĐÃ KÝ SỐ TSA
                            </span>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <?php include '../includes/footer.php'; ?>
</body>
</html>
