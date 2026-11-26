<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/DocumentService.php';

checkRole('student');

use SmartThesis\Shared\Infrastructure\Security\CsrfManager;
$student_id = currentUser();
$page_title = 'Minh chứng Nghiên cứu Khoa học (TP2)';

// Lấy danh sách thành tích đã nộp
$achievements = fetchAll("SELECT * FROM research_achievements WHERE student_id = ? ORDER BY created_at DESC", [$student_id]);

$eligibleRegistrations = fetchAll("SELECT r.id,t.title FROM registrations r JOIN topics t ON t.id=r.topic_id WHERE r.student_id=? AND r.status IN ('approved', 'in_progress') AND r.grading_status<>'finalized' ORDER BY r.id", [$student_id]);

// Xử lý nộp mới
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_achievement'])) {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        setFlash('error', 'Lỗi bảo mật: Token CSRF không hợp lệ hoặc đã hết hạn.');
        redirect('research-achievements.php');
    }
    $registrationId=(int)($_POST['registration_id'] ?? 0);
    $owned=fetchOne("SELECT id FROM registrations WHERE id=? AND student_id=? AND status IN ('approved', 'in_progress') AND grading_status<>'finalized'",[$registrationId,$student_id]);
    if (!$owned) { http_response_code(403); exit('Không có quyền nộp minh chứng cho đăng ký này hoặc hồ sơ đã chốt.'); }
    $title = trim((string)($_POST['title'] ?? ''));
    if ($title==='' || mb_strlen($title)>500 || !in_array((int)($_POST['type_id'] ?? 0),[1,2,3,4],true)) { http_response_code(422); exit('Thông tin minh chứng không hợp lệ.'); }

    $type_id = (int)$_POST['type_id'];
    
    // Bản đồ điểm theo Điều 9 QĐ 339
    $points_map = [
        1 => 10.0,  // Quốc tế
        2 => 7.5,   // Quốc gia
        3 => 5.0,   // Cấp Trường/Vùng
        4 => 2.5    // Cấp Khoa/Chứng chỉ
    ];
    
    $points = $points_map[$type_id] ?? 0;

    if (isset($_FILES['evidence_file']) && $_FILES['evidence_file']['error'] === UPLOAD_ERR_OK) {
        $secCheck = ['ok' => true, 'error' => null];
        if (file_exists(__DIR__ . '/../services/UploadSecurityValidator.php')) {
            require_once __DIR__ . '/../services/UploadSecurityValidator.php';
            $secCheck = UploadSecurityValidator::validateFile(
                $_FILES['evidence_file'],
                ['pdf', 'png', 'jpg', 'jpeg', 'webp'],
                ['application/pdf', 'image/png', 'image/jpeg', 'image/webp'],
                10 * 1024 * 1024
            );
        }
        $file_tmp = (string)$_FILES['evidence_file']['tmp_name'];
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $realMime = (string)($finfo->file($file_tmp) ?: '');

        if (!$secCheck['ok']) {
            http_response_code(422);
            exit((string)($secCheck['error'] ?? 'Định dạng hoặc kích thước tệp minh chứng không hợp lệ (chỉ chấp nhận PDF, PNG, JPG, WEBP tối đa 10MB).'));
        }

        try {
            $docService = new DocumentService();
            $file_name = $_SESSION['username'] . "_TP2_" . time() . "_" . basename((string)$_FILES['evidence_file']['name']);
            $file_mime = $realMime;
            
            $drivePointer = $docService->uploadToCloudStorage($file_tmp, $file_name, $file_mime, 'achievements');
            
            if ($drivePointer) {
                $conn->beginTransaction();
                try {
                    $stillOwned=fetchOne("SELECT id FROM registrations WHERE id=? AND student_id=? AND status IN ('approved', 'in_progress') AND grading_status<>'finalized' FOR UPDATE",[$registrationId,$student_id]);
                    if (!$stillOwned) throw new DomainException('Hồ sơ đã đổi trạng thái; không thể ghi minh chứng vào đăng ký đã chốt.');
                    execute("INSERT INTO research_achievements (student_id, registration_id, type_id, title, evidence_url, points, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')",
                        [$student_id, $registrationId, $type_id, $title, $drivePointer, $points]);
                    $conn->commit();
                } catch (Throwable $e) {
                    if ($conn->inTransaction()) $conn->rollBack();
                    throw $e;
                }
                
                setFlash('success', 'Đã nộp minh chứng thành công! Ban chấm đồ án hoặc phản biện thực tập rà soát và đề xuất; TP2 chỉ có hiệu lực sau phê duyệt của Trưởng khoa.');
                redirect('research-achievements.php');
            }
        } catch (Exception $e) {
            setFlash('danger', 'Lỗi: ' . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?php 
    $page_title = 'Minh chứng Nghiên cứu Khoa học (TP2)';
    include '../includes/student_header.php'; 
    ?>
</head>
<body class="text-slate-800 dark:text-slate-200 antialiased min-h-screen flex flex-col">

    <?php include '../includes/student_navbar.php'; ?>

    <main class="flex-1 container mx-auto px-4 py-10 pb-28 md:pb-12 max-w-[1200px]">
        
        <header class="st-page-head">
            <div class="min-w-0">
                <p class="text-xs font-medium text-blue-700 dark:text-blue-400 flex items-center gap-1.5 mb-1.5">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">military_tech</span>
                    <span>Nghiên cứu khoa học</span>
                </p>
                <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight m-0">Thành tích NCKH (TP2)</h1>
                <p class="text-slate-500 dark:text-slate-400 font-normal text-sm mt-1.5 mb-0">Chuẩn nghiệp vụ dự án theo DOCX Điều 9 (trọng số 10%; cần xét duyệt minh chứng)</p>
            </div>
            <div class="flex items-center gap-2.5 shrink-0">
                <a href="results.php" class="px-4 py-2.5 min-h-[44px] inline-flex items-center gap-1.5 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold rounded-lg shadow-sm transition-colors no-underline">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">assessment</span>
                    <span>Xem kết quả điểm</span>
                </a>
            </div>
        </header>

        <?php if (hasFlash('success')): ?>
            <div class="bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 rounded-xl p-4 flex items-center gap-3 mb-6 shadow-sm">
                <span class="material-symbols-outlined text-emerald-600 dark:text-emerald-400" aria-hidden="true">check_circle</span>
                <span class="font-medium text-sm"><?= htmlE(getFlash('success')) ?></span>
            </div>
        <?php endif; ?>
        <?php if (hasFlash('danger') || hasFlash('error')): ?>
            <?php $raErr = hasFlash('danger') ? getFlash('danger') : getFlash('error'); ?>
            <div class="bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 rounded-xl p-4 flex items-center gap-3 mb-6 shadow-sm">
                <span class="material-symbols-outlined text-rose-600 dark:text-rose-400" aria-hidden="true">error</span>
                <span class="font-medium text-sm"><?= htmlE($raErr) ?></span>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <!-- Form nộp -->
            <div class="lg:col-span-5">
                <div class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-6 sm:p-8 sticky top-24 shadow-sm">
                    <h2 class="font-semibold text-slate-900 dark:text-white mb-6 flex items-center gap-2 text-sm">
                        <span class="material-symbols-outlined text-blue-700 dark:text-blue-400" aria-hidden="true">add_circle</span> Nộp minh chứng mới
                    </h2>
                    
                    <form method="POST" enctype="multipart/form-data" class="space-y-5">
                        <?= CsrfManager::getFieldHtml() ?>
                        <label for="ra_registration_id" class="block w-full text-xs font-semibold text-slate-600 dark:text-slate-300 mb-2">Đăng ký liên quan
                            <select id="ra_registration_id" name="registration_id" required class="st-stu-control mt-2 max-w-full truncate font-medium">
                                <option value="">Chọn đăng ký</option>
                                <?php foreach ($eligibleRegistrations as $ownedReg): ?>
                                    <option value="<?= (int)$ownedReg['id'] ?>"><?= htmlE($ownedReg['title']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <div>
                            <label for="ra_title" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-2">Tên công trình / giải thưởng</label>
                            <input id="ra_title" type="text" name="title" required class="st-stu-control" placeholder="VD: Bài báo đăng trên tạp chí IEEE...">
                        </div>

                        <div>
                            <label for="ra_type_id" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-2">Phân loại (Điều 9)</label>
                            <select id="ra_type_id" name="type_id" required class="st-stu-control">
                                <option value="1">Quốc tế (SCImago / Hội thảo quốc tế) - 10đ</option>
                                <option value="2">Quốc gia (Tạp chí ISSN / Hội thảo QG) - 7.5đ</option>
                                <option value="3">Cấp Trường / Vùng / Tạp chí CTUT - 5.0đ</option>
                                <option value="4">Cấp Khoa / Chứng chỉ Kỹ năng - 2.5đ</option>
                            </select>
                        </div>

                        <div>
                            <label for="ra_evidence_file" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-2">Tệp minh chứng (PDF/Ảnh)</label>
                            <input id="ra_evidence_file" type="file" name="evidence_file" required accept=".pdf,image/*" class="w-full min-h-[44px] text-sm text-slate-500 dark:text-slate-300 file:mr-4 file:py-2 file:px-4 file:rounded-2xl file:border-0 file:text-xs file:bg-primary-50 file:text-primary-700 hover:file:bg-primary-100">
                        </div>

                        <button type="submit" name="submit_achievement" class="w-full min-h-[44px] py-3 bg-blue-700 hover:bg-blue-600 text-white font-semibold rounded-lg shadow-sm transition-colors flex items-center justify-center gap-2 text-sm">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">cloud_upload</span> Gửi xét duyệt TP2
                        </button>
                    </form>

                    <div class="mt-6 p-4 bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 rounded-xl">
                        <p class="text-xs text-amber-800 dark:text-amber-300 font-semibold flex items-center gap-1.5 mb-1.5">
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">warning</span> Lưu ý
                        </p>
                        <p class="text-xs text-amber-800 dark:text-amber-200 font-medium leading-relaxed">
                            Trường hợp sinh viên đạt nhiều tiêu chí, Ban chấm/phản biện đề xuất và cấp khoa duyệt một tiêu chí phù hợp đạt điểm cao nhất để tính điểm TP2.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Danh sách -->
            <div class="lg:col-span-7">
                <div class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-6 sm:p-8 shadow-sm">
                    <h2 class="font-semibold text-slate-900 dark:text-white mb-6 flex items-center gap-2 text-sm">
                        <span class="material-symbols-outlined text-emerald-600 dark:text-emerald-400" aria-hidden="true">history</span> Lịch sử nộp và trạng thái
                    </h2>

                    <?php if (empty($achievements)): ?>
                        <div class="st-empty-dashed py-12">
                            <span class="material-symbols-outlined text-slate-300 dark:text-slate-600 text-[44px] mb-3 block" aria-hidden="true">folder_open</span>
                            <p class="text-slate-500 dark:text-slate-400 font-medium text-sm m-0">Chưa có minh chứng nào được nộp.</p>
                        </div>
                    <?php else: ?>
                        <?php $docServiceView = new DocumentService(); ?>
                        <div class="space-y-3">
                            <?php foreach ($achievements as $a): ?>
                                <?php
                                $rawEvidenceUrl = (string)($a['evidence_url'] ?? '');
                                $resolvedEvidenceUrl = preg_match('#^https?://#i', $rawEvidenceUrl)
                                    ? $rawEvidenceUrl
                                    : ($docServiceView->getCdnUrl($rawEvidenceUrl) ?? '#');
                                ?>
                                <div class="st-row-card flex-col sm:flex-row sm:items-center justify-between gap-4">
                                    <div class="flex items-center gap-3.5 min-w-0">
                                        <div class="w-10 h-10 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 flex items-center justify-center shrink-0">
                                            <span class="material-symbols-outlined" aria-hidden="true"><?= $a['type_id'] == 1 ? 'public' : ($a['type_id'] == 2 ? 'flag' : 'school') ?></span>
                                        </div>
                                        <div class="min-w-0">
                                            <p class="font-semibold text-slate-900 dark:text-white text-sm m-0 break-words"><?= htmlspecialchars($a['title']) ?></p>
                                            <div class="flex flex-wrap items-center gap-2.5 mt-1">
                                                <span class="text-xs font-mono tabular-nums font-medium text-slate-500 dark:text-slate-400"><?= date('d/m/Y', strtotime($a['created_at'])) ?></span>
                                                <span class="w-1 h-1 bg-slate-300 dark:bg-slate-700 rounded-full" aria-hidden="true"></span>
                                                <span class="text-xs font-semibold text-blue-700 dark:text-blue-400 tabular-nums">Tiềm năng: <?= $a['points'] ?>đ</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2.5 shrink-0">
                                        <?php if ($a['status'] === 'pending'): ?>
                                            <span class="px-2.5 py-1 bg-amber-50 dark:bg-amber-950/50 text-amber-800 dark:text-amber-300 rounded-md text-xs font-medium border border-amber-200 dark:border-amber-800">Đang chờ</span>
                                        <?php elseif ($a['status'] === 'approved'): ?>
                                            <span class="px-2.5 py-1 bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 rounded-md text-xs font-medium border border-emerald-200 dark:border-emerald-800">Đã duyệt</span>
                                        <?php else: ?>
                                            <span class="px-2.5 py-1 bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 rounded-md text-xs font-medium border border-rose-200 dark:border-rose-800">Từ chối</span>
                                        <?php endif; ?>
                                        <a href="<?= htmlE($resolvedEvidenceUrl) ?>" target="_blank" aria-label="Xem minh chứng <?= htmlspecialchars($a['title']) ?>" class="w-10 h-10 min-w-[44px] min-h-[44px] rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 flex items-center justify-center hover:bg-blue-700 hover:text-white transition-colors">
                                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">visibility</span>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <?php include '../includes/student_footer.php'; ?>
</body>
</html>
