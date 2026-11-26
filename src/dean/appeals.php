<?php
// dean/appeals.php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/AuditService.php';
require_once '../services/NotificationService.php';

checkRole('dean');
$page_title = 'Giải quyết Khiếu nại';

// Xử lý Giải quyết đơn
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['solve_appeal'])) {
    if (!\SmartThesis\Shared\Infrastructure\Security\CsrfManager::validateToken($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Lỗi bảo mật: CSRF token không hợp lệ hoặc đã hết hạn.');
        redirect('appeals.php');
    }

    $appeal_id = (int)$_POST['appeal_id'];
    $status = $_POST['status'];
    $comment = trim($_POST['dean_comment'] ?? '');
    
    // Lấy dữ liệu cũ phục vụ Audit
    $old_data = fetchOne("SELECT * FROM grade_appeals WHERE id = ?", [$appeal_id]);
    
    $res = \SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge::resolveGradeAppeal(
        $appeal_id,
        currentUser(),
        [currentRole()],
        $status,
        $comment
    );

    if ($res->isSuccess()) {
        // Ghi nhật ký vết (Audit Trail)
        AuditService::log('RESOLVE_APPEAL', 'grade_appeals', $appeal_id, $old_data, ['status' => $status, 'dean_comment' => $comment]);

        // Gửi thông báo cho sinh viên
        if ($old_data) {
            $status_vn = ($status === 'approved') ? 'Đã chấp nhận' : 'Bị từ chối';
            $title = "🔔 PHẢN HỒI KHIẾU NẠI: " . ($status === 'approved' ? 'Chấp thuận' : 'Không thay đổi');
            $message = "Đơn khiếu nại điểm số của bạn đã được Trưởng khoa xem xét: $status_vn. Phản hồi: $comment";
            NotificationService::send($old_data['student_id'], 'info', $title, $message, 'student/appeal_grade.php', true);
        }
        
        setFlash('success', 'Đã lưu kết quả giải quyết khiếu nại và gửi thông báo cho sinh viên.');
    } else {
        setFlash('error', $res->getError());
    }
    redirect('appeals.php');
}

// Lấy danh sách khiếu nại (Chưa xử lý)
$appeals = fetchAll("
    SELECT a.*, u.full_name as student_name, u.username as student_code, t.title as topic_title,
           g.supervisor_score, g.examiner_score, g.council_score, g.final_score
    FROM grade_appeals a
    JOIN users u ON a.student_id = u.id
    JOIN registrations r ON a.registration_id = r.id
    JOIN topics t ON r.topic_id = t.id
    LEFT JOIN grades g ON r.id = g.registration_id
    WHERE a.status = 'pending'
    ORDER BY a.created_at ASC
");

// Lấy lịch sử 5 đơn gần nhất đã xử lý
$history = fetchAll("
    SELECT a.*, u.full_name as student_name, t.title as topic_title
    FROM grade_appeals a
    JOIN users u ON a.student_id = u.id
    JOIN registrations r ON a.registration_id = r.id
    JOIN topics t ON r.topic_id = t.id
    WHERE a.status != 'pending'
    ORDER BY a.created_at DESC
    LIMIT 5
");

$appealStats = fetchOne("
    SELECT COUNT(*) AS total,
           SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending,
           SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) AS approved,
           SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) AS rejected
    FROM grade_appeals
") ?: ['total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0];
$appealResolvedCount = (int)($appealStats['approved'] ?? 0) + (int)($appealStats['rejected'] ?? 0);
$appealResolvedPct = (int)($appealStats['total'] ?? 0) > 0
    ? round(($appealResolvedCount / (int)$appealStats['total']) * 100, 1)
    : null;

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0 animate-entrance">
    <!-- Header Command Deck -->
    <header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1 border-b border-slate-200 dark:border-slate-800 pb-4">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs text-primary dark:text-blue-400 font-medium mb-1">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">verified_user</span>
                <span>Hành chính khoa · Khiếu nại</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold font-headline text-slate-900 dark:text-white tracking-tight m-0">Giải quyết khiếu nại điểm</h1>
            <p class="text-slate-500 dark:text-slate-400 text-xs sm:text-sm font-normal mt-1 mb-0">Hệ thống xử lý minh bạch, hỗ trợ Trưởng khoa ra quyết định dựa trên dữ liệu.</p>
        </div>
    </header>

    <!-- 4-Column KPI Row -->
    <div class="st-kpi-grid st-kpi-grid-4">
        <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-500">Đang chờ xử lý</span>
                <span class="st-kpi-icon rounded-lg bg-amber-50 text-amber-600"><span class="material-symbols-outlined">pending_actions</span></span>
            </div>
            <div class="st-kpi-value text-amber-600 font-headline tabular-nums"><?= count($appeals) ?></div>
            <p class="st-kpi-sub text-slate-500">Đơn phúc khảo cần Trưởng khoa xét duyệt</p>
        </div>
        <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-500">Đã chấp thuận</span>
                <span class="st-kpi-icon rounded-lg bg-emerald-50 text-emerald-600"><span class="material-symbols-outlined">task_alt</span></span>
            </div>
            <div class="st-kpi-value text-emerald-600 font-headline tabular-nums"><?= (int)($appealStats['approved'] ?? 0) ?></div>
            <p class="st-kpi-sub text-slate-500">Hồ sơ được chấp thuận phúc khảo</p>
        </div>
        <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-500">Đã bác bỏ</span>
                <span class="st-kpi-icon rounded-lg bg-rose-50 text-rose-600"><span class="material-symbols-outlined">block</span></span>
            </div>
            <div class="st-kpi-value text-rose-600 font-headline tabular-nums"><?= (int)($appealStats['rejected'] ?? 0) ?></div>
            <p class="st-kpi-sub text-slate-500">Giữ nguyên kết quả chấm ban đầu</p>
        </div>
        <div class="st-kpi-card bg-slate-900 text-white border border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-400">Tỷ lệ giải quyết</span>
                <span class="st-kpi-icon rounded-lg bg-white/10 text-blue-300"><span class="material-symbols-outlined">verified</span></span>
            </div>
            <div class="st-kpi-value text-white font-headline tabular-nums"><?= $appealResolvedPct !== null ? htmlE($appealResolvedPct . '%') : 'Chưa có dữ liệu' ?></div>
            <p class="st-kpi-sub text-slate-400">Tổng đơn phúc khảo ghi nhận: <?= (int)($appealStats['total'] ?? 0) ?></p>
        </div>
    </div>

    <?php if (hasFlash('success')): ?>
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center gap-3 shadow-sm">
            <span class="material-symbols-outlined text-2xl">task_alt</span>
            <p class="font-medium text-sm m-0"><?= htmlE(getFlash('success')) ?></p>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <!-- Main Queue -->
        <div class="xl:col-span-8 space-y-5">
            <?php if (empty($appeals)): ?>
                <div class="bg-white dark:bg-slate-900 rounded-xl p-10 sm:p-12 shadow-sm border border-slate-200 dark:border-slate-800 text-center flex flex-col items-center justify-center">
                    <div class="w-16 h-16 rounded-xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center mb-4">
                        <span class="material-symbols-outlined text-slate-400 text-4xl">inbox_customize</span>
                    </div>
                    <h2 class="text-lg font-semibold text-slate-900 dark:text-white mb-1">Hòm thư trống</h2>
                    <p class="text-slate-500 max-w-sm text-xs sm:text-sm font-normal leading-relaxed mb-0">Hiện tại chưa có yêu cầu phúc khảo nào mới từ sinh viên.</p>
                </div>
            <?php else: ?>
                <?php foreach ($appeals as $a): ?>
                    <div class="bg-white dark:bg-slate-900 rounded-xl overflow-hidden border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col">
                        <div class="p-5 sm:p-6 flex flex-col md:flex-row gap-6">
                            <!-- Student Info Sidebar -->
                            <div class="md:w-1/3 space-y-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-11 h-11 rounded-lg bg-slate-900 text-white flex items-center justify-center font-semibold text-base shrink-0">
                                        <?= htmlE(mb_strtoupper(mb_substr(trim((string)($a['student_name'] ?? 'S')), 0, 1, 'UTF-8'), 'UTF-8')) ?>
                                    </div>
                                    <div class="min-w-0">
                                        <h2 class="font-semibold text-slate-900 dark:text-white text-base leading-tight m-0 truncate"><?= htmlE($a['student_name']) ?></h2>
                                        <span class="text-xs font-mono font-medium text-slate-500"><?= htmlE($a['student_code']) ?></span>
                                    </div>
                                </div>
                                
                                <div class="space-y-3">
                                    <div class="p-3.5 bg-slate-50 dark:bg-slate-800/60 rounded-lg border border-slate-200/80 dark:border-slate-800">
                                        <p class="text-xs font-medium text-slate-500 mb-1">Đề tài bảo vệ</p>
                                        <p class="text-xs font-medium text-slate-800 dark:text-slate-200 leading-snug line-clamp-3 mb-0"><?= htmlE($a['topic_title']) ?></p>
                                    </div>
                                    
                                    <div class="grid grid-cols-2 gap-2.5">
                                        <div class="p-3 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg flex flex-col items-center">
                                            <span class="text-xs font-medium text-slate-400">GVHD</span>
                                            <span class="text-base font-semibold text-slate-700 dark:text-slate-200 tabular-nums"><?= $a['supervisor_score'] !== null ? number_format((float)$a['supervisor_score'], 1) : 'N/A' ?></span>
                                        </div>
                                        <div class="p-3 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg flex flex-col items-center">
                                            <span class="text-xs font-medium text-slate-400">GVPB</span>
                                            <span class="text-base font-semibold text-slate-700 dark:text-slate-200 tabular-nums"><?= $a['examiner_score'] !== null ? number_format((float)$a['examiner_score'], 1) : 'N/A' ?></span>
                                        </div>
                                    </div>
                                    
                                    <div class="p-3.5 bg-primary rounded-lg text-white shadow-sm flex justify-between items-center">
                                        <span class="text-xs font-medium opacity-90">Tổng kết hiện tại</span>
                                        <span class="text-xl font-semibold tabular-nums"><?= $a['final_score'] !== null ? number_format((float)$a['final_score'], 1) : 'N/A' ?></span>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Content & Form -->
                            <div class="flex-1 flex flex-col">
                                <div class="bg-amber-50/80 rounded-xl p-4 sm:p-5 border border-amber-200/80 mb-5">
                                    <div class="flex items-center justify-between gap-2 mb-2">
                                        <p class="text-xs font-medium text-amber-800 flex items-center gap-1.5 m-0">
                                            <span class="material-symbols-outlined text-[16px]">chat_bubble</span>
                                            Lý do khiếu nại từ sinh viên:
                                        </p>
                                        <span class="text-xs font-mono text-amber-700 tabular-nums"><?= date('H:i · d/m/Y', strtotime($a['created_at'])) ?></span>
                                    </div>
                                    <p class="text-sm text-amber-950 font-normal leading-relaxed m-0">
                                        <?= htmlE($a['reason']) ?>
                                    </p>
                                </div>
                                
                                <form method="POST" class="mt-auto space-y-4">
                                    <input type="hidden" name="csrf_token" value="<?= \SmartThesis\Shared\Infrastructure\Security\CsrfManager::generateToken() ?>">
                                    <input type="hidden" name="appeal_id" value="<?= $a['id'] ?>">
                                    <div>
                                        <label for="dean-appeal-comment-<?= (int)$a['id'] ?>" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5 flex items-center gap-1.5">
                                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">edit_note</span> 
                                            Phản hồi &amp; kết luận của Trưởng khoa
                                        </label>
                                        <textarea id="dean-appeal-comment-<?= (int)$a['id'] ?>" name="dean_comment" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 text-xs sm:text-sm font-normal focus:bg-white focus:ring-2 focus:ring-blue-500/20 focus:border-primary outline-none transition-colors min-h-[120px]" placeholder="VD: Ghi nhận sai sót trong việc tổng hợp điểm phản biện, điều chỉnh điểm lên 8.5..." required></textarea>
                                    </div>
                                    
                                    <div class="flex gap-2.5">
                                        <button type="submit" name="status" value="rejected" class="px-4 py-2.5 min-h-[2.5rem] bg-white text-rose-600 font-medium text-xs rounded-lg border border-rose-200 hover:bg-rose-50 hover:border-rose-300 transition-colors flex-1 shadow-sm cursor-pointer">
                                            Bác bỏ đơn
                                        </button>
                                        <button type="submit" name="status" value="approved" class="px-4 py-2.5 min-h-[2.5rem] bg-primary text-white font-medium text-xs rounded-lg shadow-sm hover:bg-blue-700 transition-colors flex-[1.6] flex items-center justify-center gap-2 border-none cursor-pointer">
                                            <span class="material-symbols-outlined text-[17px]" aria-hidden="true">verified</span>
                                            Chấp thuận &amp; cập nhật
                                        </button>
                                    </div>
                                    <input type="hidden" name="solve_appeal" value="1">
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Right Sidebar: History & Guidelines -->
        <div class="xl:col-span-4 space-y-5">
            <!-- Guidelines -->
            <div class="bg-slate-900 rounded-xl p-5 sm:p-6 text-white border border-slate-800 shadow-sm">
                <h2 class="text-base font-semibold mb-4 flex items-center gap-2.5 m-0">
                    <span class="material-symbols-outlined text-amber-400 text-[20px]" aria-hidden="true">gavel</span>
                    Quy chuẩn xử lý
                </h2>
                <ul class="space-y-3 text-slate-300 text-xs sm:text-sm font-normal leading-relaxed m-0 p-0 list-none">
                    <li class="flex gap-2.5">
                        <span class="material-symbols-outlined text-blue-400 text-[18px] shrink-0">check_circle</span>
                        <span>Kiểm tra lại biên bản chấm điểm gốc của Hội đồng.</span>
                    </li>
                    <li class="flex gap-2.5">
                        <span class="material-symbols-outlined text-blue-400 text-[18px] shrink-0">check_circle</span>
                        <span>Đối chiếu nhận xét của GVHD và GVPB trong hồ sơ.</span>
                    </li>
                    <li class="flex gap-2.5">
                        <span class="material-symbols-outlined text-blue-400 text-[18px] shrink-0">check_circle</span>
                        <span>Ưu tiên giải quyết các lỗi kỹ thuật/nhập liệu trước.</span>
                    </li>
                    <li class="flex gap-2.5 text-amber-300 font-medium">
                        <span class="material-symbols-outlined text-amber-300 text-[18px] shrink-0">notifications_active</span>
                        <span>Mọi quyết định đều được lưu nhật ký kiểm toán vĩnh viễn.</span>
                    </li>
                </ul>
            </div>

            <!-- Recently Resolved -->
            <div class="bg-white dark:bg-slate-900 rounded-xl p-5 sm:p-6 border border-slate-200 dark:border-slate-800 shadow-sm space-y-4">
                <h2 class="text-base font-semibold text-slate-900 dark:text-white flex items-center gap-2.5 m-0">
                    <span class="material-symbols-outlined text-primary text-[20px]" aria-hidden="true">history</span>
                    Xử lý gần đây
                </h2>
                
                <div class="space-y-3.5">
                    <?php if (empty($history)): ?>
                        <p class="text-slate-400 text-xs font-normal text-center py-6 m-0">Chưa có lịch sử xử lý.</p>
                    <?php else: ?>
                        <?php foreach ($history as $h): ?>
                            <div class="flex gap-3 items-start">
                                <div class="w-1 h-10 rounded-md shrink-0 <?= $h['status'] === 'approved' ? 'bg-emerald-500' : 'bg-rose-500' ?>"></div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-xs font-semibold text-slate-800 dark:text-slate-100 truncate mb-0.5"><?= htmlE($h['student_name']) ?></p>
                                    <p class="text-xs font-medium text-slate-500 mb-0.5"><?= $h['status'] === 'approved' ? 'Đã chấp thuận' : 'Bị từ chối' ?></p>
                                    <p class="text-[11px] font-mono text-slate-400 m-0"><?= !empty($h['created_at']) ? date('d/m/Y', strtotime((string)$h['created_at'])) : 'Chưa ghi nhận' ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
