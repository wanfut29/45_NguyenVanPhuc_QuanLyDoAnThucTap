<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/InternshipTransitionService.php';

checkRole('student');

use SmartThesis\Shared\Infrastructure\Security\CsrfManager;
$student_id = currentUser();
$page_title = 'Đổi Công Ty Thực Tập / Exit Interview';

// 1. Tìm thông tin thực tập B2B hiện tại đang ongoing (chưa bị khóa điểm/chốt sổ)
$internshipStmt = $conn->prepare("
    SELECT ei.id, ei.enterprise_id, ei.topic_id, ei.start_date, ei.created_at,
           ei.is_locked, ei.grading_status,
           e.name as enterprise_name, et.title as topic_title,
           (
               SELECT il.onboarded_at
               FROM introduction_letters il
               WHERE il.student_id = ei.student_id
                 AND il.enterprise_id = ei.enterprise_id
                 AND (il.registration_id = ei.registration_id OR il.topic_application_id = ei.application_id)
                 AND il.onboarded_at IS NOT NULL
               ORDER BY il.id DESC LIMIT 1
           ) AS onboarded_at
    FROM enterprise_internships ei
    JOIN enterprises e ON ei.enterprise_id = e.id
    LEFT JOIN enterprise_topics et ON ei.topic_id = et.id
    LEFT JOIN registrations r ON ei.registration_id = r.id
    WHERE ei.student_id = ?
      AND ei.status = 'ongoing'
      AND COALESCE(ei.is_locked, 0) = 0
      AND COALESCE(ei.grading_status, 'pending') <> 'finalized'
      AND COALESCE(r.grading_status, 'pending') <> 'finalized'
    ORDER BY ei.id DESC LIMIT 1
");
$internshipStmt->execute([$student_id]);
$internship = $internshipStmt->fetch();

$daysLeft = 0;
$canChange = false;
$maxDays = 21;
$anchorDateRaw = null;

if ($internship) {
    $anchorDateRaw = !empty($internship['onboarded_at'])
        ? (string)$internship['onboarded_at']
        : (!empty($internship['start_date']) ? (string)$internship['start_date'] : (string)$internship['created_at']);
    $startDate = new DateTime($anchorDateRaw);
    $now = new DateTime();
    if ($startDate > $now) {
        $daysLeft = 0;
        $canChange = false;
    } else {
        $interval = $startDate->diff($now);
        $daysDiff = (int) $interval->format('%a');

        $daysLeft = $maxDays - $daysDiff;
        $canChange = ($daysLeft >= 0);
    }
}

// 2. Lấy danh sách doanh nghiệp đang hoạt động và đã xác minh (trừ doanh nghiệp hiện tại) để sinh viên chọn
$enterprises = [];
if ($canChange) {
    $entStmt = $conn->query("SELECT id, name FROM enterprises WHERE status = 'active' AND is_verified = 1 ORDER BY name ASC");
    $allEnts = $entStmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($allEnts as $ent) {
        if ($internship && $ent['id'] == $internship['enterprise_id']) continue;
        $enterprises[] = $ent;
    }
}

// 3. Xử lý Form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_change'])) {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        setFlash('error', 'Lỗi bảo mật: Token CSRF không hợp lệ hoặc đã hết hạn.');
        redirect('change_company.php');
    }
    try {
        if (!$canChange) {
            throw new Exception("Bạn đã quá hạn đổi công ty ($maxDays ngày). Vui lòng liên hệ Giáo vụ Khoa.");
        }
        
        $newEnterpriseId = (int)$_POST['new_enterprise_id'];
        $rawReasonType = trim((string)($_POST['exit_reason_type'] ?? ''));
        $reasonMap = [
            'NOT_MATCH_MAJOR' => 'NOT_MATCH_MAJOR',
            'TOXIC_ENVIRONMENT' => 'TOXIC_ENVIRONMENT',
            'PERSONAL' => 'PERSONAL',
            'NO_SUPPORT' => 'TOXIC_ENVIRONMENT',
            'PERSONAL_REASON' => 'PERSONAL',
            'FOUND_BETTER_PLACE' => 'PERSONAL',
        ];
        $exitReasonType = $reasonMap[$rawReasonType] ?? '';
        $exitComment = trim((string)($_POST['exit_comment'] ?? ''));
        
        if (empty($newEnterpriseId) || $exitReasonType === '' || empty($exitComment)) {
            throw new Exception("Vui lòng điền đầy đủ và hợp lệ thông tin vào Form Exit Interview.");
        }
        
        $transitionService = new InternshipTransitionService($conn);
        $transitionService->processCompanyChange($internship['id'], $newEnterpriseId, $exitReasonType, $exitComment);
        
        setFlash('success', 'Đã xử lý chuyển công ty thành công. Bản ghi cũ đã được thu hồi và Trust Score của doanh nghiệp cũ đã được cập nhật.');
        redirect('dashboard.php');
        
    } catch (Exception $e) {
        setFlash('error', $e->getMessage());
    }
}

?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?php 
    $page_title = 'Đổi Công Ty Thực Tập / Exit Interview';
    include '../includes/student_header.php'; 
    ?>
</head>
<body class="text-slate-800 dark:text-slate-200 antialiased min-h-screen flex flex-col transition-colors duration-300">

    <?php include '../includes/student_navbar.php'; ?>

    <main class="flex-1 container mx-auto px-4 sm:px-6 py-8 pb-28 md:pb-12 max-w-[1000px]">
        
        <header class="st-page-head">
            <div class="min-w-0">
                <p class="text-xs font-medium text-rose-700 dark:text-rose-400 flex items-center gap-1.5 mb-1.5">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">warning</span>
                    <span>Chuyển đơn vị thực tập</span>
                </p>
                <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight m-0">Đổi công ty thực tập</h1>
                <p class="text-slate-500 dark:text-slate-400 mt-1.5 mb-0 text-sm font-normal">Khai báo Exit Interview và yêu cầu chuyển đổi đơn vị kiến tập/thực tập.</p>
            </div>
            <div class="flex items-center gap-2.5 shrink-0">
                <a href="logbook.php" class="px-4 py-2.5 min-h-[44px] inline-flex items-center gap-1.5 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold rounded-lg shadow-sm transition-colors no-underline">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">edit_note</span>
                    <span>Nhật ký thực tập</span>
                </a>
            </div>
        </header>

        <?php if (hasFlash('success')): ?>
            <div class="bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 rounded-xl p-4 flex items-center gap-3 mb-8 shadow-sm">
                <span class="material-symbols-outlined text-emerald-600 dark:text-emerald-400" aria-hidden="true">check_circle</span>
                <span class="font-medium text-sm"><?= htmlE(getFlash('success')) ?></span>
            </div>
        <?php endif; ?>
        <?php if (hasFlash('error')): ?>
            <div class="bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 rounded-xl p-4 flex items-center gap-3 mb-8 shadow-sm">
                <span class="material-symbols-outlined text-rose-600 dark:text-rose-400" aria-hidden="true">error</span>
                <span class="font-medium text-sm"><?= htmlE(getFlash('error')) ?></span>
            </div>
        <?php endif; ?>

        <?php if (!$internship): ?>
            <div class="st-empty-dashed p-10 text-center">
                <span class="material-symbols-outlined text-4xl text-slate-400 dark:text-slate-500 mb-3 block" aria-hidden="true">work_off</span>
                <h2 class="text-lg font-semibold text-slate-900 dark:text-white mb-2">Không có dữ liệu</h2>
                <p class="font-normal text-sm text-slate-500 dark:text-slate-400 m-0">Bạn hiện không có quá trình thực tập B2B nào đang diễn ra để có thể đổi công ty.</p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-12 gap-8">
                
                <!-- Rule 21 Days -->
                <div class="md:col-span-4 space-y-6">
                    <div class="bento-card p-6 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm">
                        <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3 mb-4">
                            <h3 class="text-xs font-semibold text-rose-700 dark:text-rose-400 m-0">
                                Quy chế 21 ngày
                            </h3>
                            <span class="px-2 py-0.5 rounded-md text-[11px] font-medium <?= $canChange ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800' : 'bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800' ?>">
                                <?= $canChange ? 'Còn hiệu lực' : 'Quá hạn' ?>
                            </span>
                        </div>
                        
                        <div>
                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Thời gian còn lại</p>
                            <?php if ($canChange): ?>
                                <p class="text-4xl font-semibold text-slate-900 dark:text-white tabular-nums m-0"><?= $daysLeft ?> <span class="text-base font-medium text-slate-500 dark:text-slate-400">ngày</span></p>
                                <p class="text-xs text-slate-600 dark:text-slate-300 font-normal mt-2 m-0">Bạn vẫn nằm trong khung thời gian cho phép chuyển đổi.</p>
                            <?php else: ?>
                                <p class="text-2xl font-semibold text-rose-700 dark:text-rose-400 m-0">Đã quá hạn</p>
                                <p class="text-xs text-slate-600 dark:text-slate-300 font-normal mt-2 font-mono tabular-nums m-0">Đã vượt qua mốc 21 ngày (tính từ <?= date('d/m/Y', strtotime((string)($anchorDateRaw ?? $internship['created_at']))) ?>).</p>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-6 shadow-sm">
                        <h2 class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-3 m-0">Thông tin hiện tại</h2>
                        <dl class="st-dl-divide">
                            <div>
                                <dt>Đơn vị tiếp nhận</dt>
                                <dd><?= htmlE($internship['enterprise_name']) ?></dd>
                            </div>
                            <div>
                                <dt>Đề tài</dt>
                                <dd class="font-normal text-right"><?= htmlE($internship['topic_title'] ?: 'Đề tài doanh nghiệp đang cập nhật') ?></dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <!-- Exit Interview Form -->
                <div class="md:col-span-8">
                    <div class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-6 sm:p-8 shadow-sm">
                        <h2 class="text-lg font-semibold text-slate-900 dark:text-white mb-2 flex items-center gap-2.5 m-0">
                            <span class="material-symbols-outlined text-rose-600 dark:text-rose-400 bg-rose-50 dark:bg-rose-950/40 p-2 rounded-lg" aria-hidden="true">how_to_reg</span> Phiếu phỏng vấn rời đơn vị (Exit Interview)
                        </h2>
                        <p class="text-sm font-normal text-slate-500 dark:text-slate-400 mb-6 border-b border-slate-100 dark:border-slate-800 pb-5">Vui lòng khai báo trung thực. Dữ liệu này sẽ được đối chiếu và có thể ảnh hưởng đến Trust Score của doanh nghiệp trên hệ thống.</p>
                        
                        <?php if ($canChange): ?>
                            <form method="POST" action="">
                                <?= CsrfManager::getFieldHtml() ?>
                                <div class="space-y-5">
                                    <div>
                                        <label for="new_enterprise_id" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">Đơn vị mới muốn chuyển đến <span class="text-rose-500">*</span></label>
                                        <select id="new_enterprise_id" name="new_enterprise_id" class="st-stu-control font-medium" required>
                                            <option value="">-- Chọn doanh nghiệp mới --</option>
                                            <?php foreach ($enterprises as $ent): ?>
                                                <option value="<?= $ent['id'] ?>"><?= htmlE($ent['name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <div>
                                        <label for="exit_reason_type" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">Lý do chính rời đi <span class="text-rose-500">*</span></label>
                                        <select id="exit_reason_type" name="exit_reason_type" class="st-stu-control font-medium" required>
                                            <option value="">-- Chọn lý do --</option>
                                            <option value="NOT_MATCH_MAJOR">Công việc không đúng chuyên ngành đào tạo (Lỗi DN)</option>
                                            <option value="TOXIC_ENVIRONMENT">Môi trường làm việc không lành mạnh / thiếu hỗ trợ (Lỗi DN)</option>
                                            <option value="PERSONAL">Lý do cá nhân / Định hướng phù hợp hơn (Không trừ điểm DN)</option>
                                        </select>
                                    </div>
                                    
                                    <div>
                                        <label for="exit_comment" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">Mô tả chi tiết sự việc <span class="text-rose-500">*</span></label>
                                        <textarea id="exit_comment" name="exit_comment" rows="4" class="st-stu-control placeholder:text-slate-400" placeholder="Mô tả cụ thể những gì đã xảy ra..." required></textarea>
                                    </div>
                                    
                                    <div class="bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800 p-4 rounded-xl flex gap-3 text-amber-800 dark:text-amber-300 text-xs mt-4">
                                        <span class="material-symbols-outlined text-amber-600 dark:text-amber-400" aria-hidden="true">info</span>
                                        <p class="font-medium leading-relaxed m-0">Lưu ý: Sau khi xác nhận, đơn vị cũ sẽ nhận được thông báo thu hồi và bạn không thể hoàn tác thao tác này.</p>
                                    </div>
                                    
                                    <button type="submit" name="submit_change" onclick="return confirm('Bạn chắc chắn muốn chuyển đổi công ty và ghi nhận lý do này?');" class="w-full min-h-[44px] py-3 bg-blue-700 hover:bg-blue-600 text-white font-semibold rounded-lg shadow-sm transition-colors flex items-center justify-center gap-2 text-xs cursor-pointer border-0 mt-6">
                                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">swap_horiz</span> Xác nhận chuyển đổi
                                    </button>
                                </div>
                            </form>
                        <?php else: ?>
                            <div class="bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 p-6 rounded-xl text-rose-800 dark:text-rose-300 text-center">
                                <span class="material-symbols-outlined text-4xl text-rose-500 mb-3" aria-hidden="true">block</span>
                                <h3 class="text-base font-semibold mb-2">Khóa tính năng</h3>
                                <p class="text-sm font-normal m-0">Theo quy chế, bạn không được tự ý đổi công ty sau 21 ngày. Mọi khiếu nại vui lòng liên hệ trực tiếp Trưởng khoa hoặc Giáo vụ để giải quyết ngoại lệ.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        <?php endif; ?>
    </main>

    <?php include (file_exists(__DIR__ . '/../includes/student_footer.php') ? __DIR__ . '/../includes/student_footer.php' : __DIR__ . '/../includes/footer.php'); ?>
</body>
</html>
