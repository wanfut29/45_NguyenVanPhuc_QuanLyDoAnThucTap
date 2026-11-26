<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../services/DocumentService.php';

checkRole(['enterprise']);

require_once __DIR__ . '/../services/EnterpriseResourceAuthorization.php';
$enterpriseContext = EnterpriseResourceAuthorization::context($conn);

use SmartThesis\Shared\Infrastructure\Security\CsrfManager;
$enterpriseId = $enterpriseContext->enterpriseId;
$page_title = 'Giám sát Nhật ký Thực tập';
$docService = new DocumentService();

// 1. Xử lý gửi phản hồi từ doanh nghiệp
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_company_feedback'])) {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        setFlash('error', 'Lỗi bảo mật: Token CSRF không hợp lệ hoặc đã hết hạn.');
        header("Location: intern-logbooks.php" . (isset($_GET['student_id']) ? "?student_id=".$_GET['student_id'] : ""));
        exit;
    }
    $report_id = (int)$_POST['report_id'];
    $feedback = trim($_POST['company_comment']);
    
    try {
        (new \SmartThesis\Modules\Registration\Infrastructure\SqlEnterpriseInternshipWorkflow($conn))->feedback($enterpriseContext->accountId,$report_id,$feedback);
        setFlash('success','Đã lưu phản hồi doanh nghiệp.');
    } catch (\Throwable $e) {EnterpriseResourceAuthorization::deny();}
    header("Location: intern-logbooks.php" . (isset($_GET['student_id']) ? "?student_id=".$_GET['student_id'] : ""));
    exit;
}

// 2. Lấy danh sách thực tập sinh
$interns = fetchAll("
    SELECT i.id as internship_id, u.id as student_id, u.full_name, u.username as student_code,
           COALESCE(t.title, rt.title, 'Thực tập doanh nghiệp') as topic_title
    FROM enterprise_internships i
    JOIN users u ON i.student_id = u.id
    LEFT JOIN enterprise_topics t ON i.topic_id = t.id
    LEFT JOIN registrations r ON r.id = i.registration_id
    LEFT JOIN topics rt ON rt.id = r.topic_id
    WHERE i.enterprise_id = ? AND i.status IN ('approved','ongoing','completed')
", [$enterpriseId]);

$selected_student_id = isset($_GET['student_id']) ? (int)$_GET['student_id'] : ($interns[0]['student_id'] ?? 0);
$selected_internship_id = 0;
foreach($interns as $it) {
    if ($it['student_id'] == $selected_student_id) {
        $selected_internship_id = $it['internship_id'];
        break;
    }
}

if (isset($_GET['student_id']) && $selected_internship_id===0) EnterpriseResourceAuthorization::deny();

// 3. Lấy nhật ký của sinh viên được chọn
$logs = [];
$checkins = [];
if ($selected_internship_id > 0) {
    $logs = fetchAll("
        SELECT * FROM enterprise_weekly_reports 
        WHERE internship_id = ? 
        ORDER BY week_number DESC
    ", [$selected_internship_id]);
    
    // GPS check-in persistence is not part of current canonical schema; unavailable, no fabricated records.
    $checkins = [];
}
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<?php
$totalInternsCount = count($interns);
$totalLogsCount = count($logs);
$approvedLogsCount = 0;
$commentedLogsCount = 0;
foreach ($logs as $lgRow) {
    if (($lgRow['status'] ?? '') === 'approved') {
        $approvedLogsCount++;
    }
    if (!empty($lgRow['company_comment'])) {
        $commentedLogsCount++;
    }
}
?>
<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">
    <header class="flex flex-col lg:items-center justify-between gap-4 pt-1 lg:flex-row">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-medium text-blue-700 dark:text-blue-400 mb-1.5">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">menu_book</span>
                <span>Giám sát nhật ký thực tập</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold font-headline tracking-tight text-slate-900 dark:text-white m-0">Giám sát nhật ký thực tập</h1>
            <p class="text-slate-600 dark:text-slate-400 text-xs sm:text-sm font-normal mt-1 mb-0">Theo dõi tiến độ hàng tuần và phản hồi trực tiếp cho sinh viên thực tập tại doanh nghiệp.</p>
        </div>
    </header>

    <div class="st-kpi-grid st-kpi-grid-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="st-kpi-card bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Thực tập sinh</span>
                <span class="st-kpi-icon bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400">
                    <span class="material-symbols-outlined" aria-hidden="true">groups</span>
                </span>
            </div>
            <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= (int)$totalInternsCount ?></div>
            <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Sinh viên đang tiếp nhận tại đơn vị</p>
        </div>

        <div class="st-kpi-card bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Báo cáo tuần</span>
                <span class="st-kpi-icon bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400">
                    <span class="material-symbols-outlined" aria-hidden="true">history_edu</span>
                </span>
            </div>
            <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= (int)$totalLogsCount ?></div>
            <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Nhật ký tuần của sinh viên đang chọn</p>
        </div>

        <div class="st-kpi-card bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Đã duyệt</span>
                <span class="st-kpi-icon bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400">
                    <span class="material-symbols-outlined" aria-hidden="true">task_alt</span>
                </span>
            </div>
            <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= (int)$approvedLogsCount ?></div>
            <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Báo cáo tuần đã được xác nhận</p>
        </div>

        <div class="st-kpi-card bg-slate-900 text-white border border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-400">Đã phản hồi DN</span>
                <span class="st-kpi-icon bg-white/10 text-blue-400">
                    <span class="material-symbols-outlined" aria-hidden="true">rate_review</span>
                </span>
            </div>
            <div class="st-kpi-value text-white font-headline tabular-nums"><?= (int)$commentedLogsCount ?></div>
            <p class="st-kpi-sub text-slate-400">Tuần đã có nhận xét từ người hướng dẫn DN</p>
        </div>
    </div>

    <div class="grid grid-cols-12 gap-6">
        <!-- Sidebar: Danh sách sinh viên -->
        <div class="col-span-12 lg:col-span-4">
            <div class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800 p-5 sticky top-20">
                <h2 class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-4">Thực tập sinh đang tiếp nhận</h2>
                <div class="space-y-2.5">
                    <?php if (empty($interns)): ?>
                        <div class="text-center py-8">
                            <p class="text-slate-500 dark:text-slate-400 font-medium text-sm">Chưa có sinh viên thực tập.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach($interns as $intern): ?>
                            <a href="?student_id=<?= $intern['student_id'] ?>"
                               class="block p-4 rounded-xl border transition-colors no-underline <?= $selected_student_id == $intern['student_id'] ? 'bg-slate-900 border-slate-900 text-white shadow-sm' : 'bg-slate-50 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-slate-700 hover:border-slate-300' ?>">
                                <p class="font-semibold text-sm mb-0.5"><?= htmlE($intern['full_name']) ?></p>
                                <p class="text-xs font-mono opacity-75"><?= htmlE($intern['student_code']) ?></p>
                                <p class="text-xs font-normal mt-2 line-clamp-1 opacity-80"><?= htmlE($intern['topic_title']) ?></p>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Main: Nhật ký chi tiết -->
        <div class="col-span-12 lg:col-span-8">
            <?php if ($selected_student_id == 0): ?>
                <div class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800 p-16 text-center">
                    <span class="material-symbols-outlined text-slate-300 dark:text-slate-600 text-6xl mb-4" aria-hidden="true">menu_book</span>
                    <h2 class="text-lg font-semibold text-slate-600 dark:text-slate-300">Chọn sinh viên để xem nhật ký</h2>
                </div>
            <?php else: ?>
                <?php if (hasFlash('success')): ?>
                    <div class="bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-400 rounded-lg p-4 mb-6 flex items-center gap-3 shadow-sm">
                        <span class="material-symbols-outlined text-emerald-600" aria-hidden="true">check_circle</span>
                        <span class="font-medium text-sm"><?= htmlE(getFlash('success')) ?></span>
                    </div>
                <?php endif; ?>

                <!-- Trạng thái Điểm danh Thực tập (Chỉ đọc từ lịch sử Check-in QR) -->
                <div class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800 overflow-hidden mb-6">
                    <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white flex items-center gap-2 m-0">
                            <span class="material-symbols-outlined text-blue-700 dark:text-blue-400 text-[20px]" aria-hidden="true">how_to_reg</span> Nhật ký điểm danh tại đơn vị
                        </h2>
                        <span class="px-2.5 py-0.5 rounded-md text-xs font-medium bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 tabular-nums">
                            <?= !empty($checkins) ? count($checkins) . ' lượt ghi nhận' : 'Chưa ghi nhận lượt điểm danh' ?>
                        </span>
                    </div>
                    <div class="p-5 bg-slate-50 dark:bg-slate-800 max-h-60 overflow-y-auto overflow-x-auto table-responsive">
                        <?php if (empty($checkins)): ?>
                            <p class="text-sm text-slate-600 dark:text-slate-300 font-normal text-center py-4 m-0">Chưa có dữ liệu điểm danh QR của sinh viên này.</p>
                        <?php else: ?>
                            <table class="w-full min-w-[640px] text-left text-sm">
                                <thead>
                                    <tr class="text-xs font-medium text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-700">
                                        <th class="pb-2">Thời gian</th>
                                        <th class="pb-2">Trạng thái</th>
                                        <th class="pb-2">Nguồn ghi nhận</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($checkins as $c): ?>
                                        <tr class="border-b border-slate-200 dark:border-slate-700 last:border-0">
                                            <td class="py-3 font-mono font-medium text-slate-800 dark:text-slate-200 tabular-nums"><?= date('d/m/Y H:i', strtotime($c['checkin_time'])) ?></td>
                                            <td class="py-3">
                                                <?php if ($c['status'] === 'valid'): ?>
                                                    <span class="text-xs font-medium text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 px-2 py-0.5 rounded-md">Hợp lệ</span>
                                                <?php else: ?>
                                                    <span class="text-xs font-medium text-rose-700 dark:text-rose-400 bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 px-2 py-0.5 rounded-md" title="Thiếu tọa độ khi quét QR">Thiếu định vị</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="py-3 text-xs font-mono text-slate-600 dark:text-slate-300 max-w-[180px] truncate" title="<?= htmlE($c['user_agent']) ?>">
                                                <?= htmlE($c['ip_address']) ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="space-y-6">
                    <?php if (empty($logs)): ?>
                        <div class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800 p-16 text-center">
                            <span class="material-symbols-outlined text-slate-300 dark:text-slate-600 text-6xl mb-4" aria-hidden="true">history_toggle_off</span>
                            <p class="text-slate-600 dark:text-slate-300 font-medium text-base">Sinh viên này chưa cập nhật nhật ký tuần nào.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach($logs as $log): ?>
                            <div class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800 overflow-hidden">
                                <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800 flex justify-between items-center gap-3">
                                    <div class="flex items-center gap-3.5">
                                        <div class="w-10 h-10 rounded-lg bg-slate-900 text-white flex items-center justify-center font-mono font-semibold text-xs">
                                            W<?= (int)$log['week_number'] ?>
                                        </div>
                                        <div>
                                            <h3 class="text-base font-semibold text-slate-900 dark:text-white m-0">Báo cáo tuần <?= (int)$log['week_number'] ?></h3>
                                            <p class="text-xs font-mono tabular-nums text-slate-500 dark:text-slate-400 mt-0.5"><?= date('d/m/Y', strtotime($log['created_at'])) ?></p>
                                        </div>
                                    </div>
                                    <span class="px-2.5 py-0.5 <?= $log['status'] === 'approved' ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800' : 'bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-800' ?> rounded-md text-xs font-medium">
                                        <?= $log['status'] === 'approved' ? 'Đã duyệt' : 'Chờ duyệt' ?>
                                    </span>
                                </div>

                                <div class="p-6 space-y-5">
                                    <div>
                                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-2">Nội dung thực tập và trải nghiệm</p>
                                        <div class="text-slate-700 dark:text-slate-200 text-sm font-normal leading-relaxed bg-slate-50 dark:bg-slate-800 p-4 rounded-xl border border-slate-200 dark:border-slate-700">
                                            <?= nl2br(htmlE($log['report_paper'])) ?>
                                        </div>
                                    </div>

                                    <div>
                                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-2">Kỹ năng và sản phẩm đạt được</p>
                                        <p class="text-slate-700 dark:text-slate-200 text-sm font-normal leading-relaxed">
                                            <?= nl2br(htmlE($log['report_product'])) ?>
                                        </p>
                                    </div>

                                    <?php if ($log['file_path']): ?>
                                        <div>
                                            <a href="<?= htmlE($docService->getCdnUrl($log['file_path'])) ?>" class="inline-flex items-center gap-2 px-4 py-2 min-h-[2.5rem] bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-slate-700 rounded-lg text-xs font-medium hover:bg-blue-700 hover:text-white transition-colors no-underline">
                                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">download</span>
                                                Xem tệp minh chứng
                                            </a>
                                        </div>
                                    <?php endif; ?>

                                    <!-- Feedback Section -->
                                    <div class="pt-5 border-t border-slate-200 dark:border-slate-800 space-y-4">
                                        <?php if ($log['lecturer_comment']): ?>
                                            <div class="p-4 bg-slate-50 dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 flex gap-3">
                                                <span class="material-symbols-outlined text-blue-700 dark:text-blue-400 text-[20px] shrink-0" aria-hidden="true">school</span>
                                                <div>
                                                    <p class="text-xs font-medium text-blue-700 dark:text-blue-400 mb-1">Góp ý từ giảng viên hướng dẫn</p>
                                                    <p class="text-sm text-slate-700 dark:text-slate-200"><?= htmlE($log['lecturer_comment']) ?></p>
                                                </div>
                                            </div>
                                        <?php endif; ?>

                                        <div class="p-4 bg-blue-50/50 dark:bg-slate-800 rounded-xl border border-blue-200 dark:border-slate-700">
                                            <div class="flex items-center gap-2.5 mb-3">
                                                <span class="material-symbols-outlined text-blue-700 dark:text-blue-400 text-[20px]" aria-hidden="true">business_center</span>
                                                <p class="text-xs font-medium text-blue-700 dark:text-blue-400 m-0">Phản hồi từ doanh nghiệp</p>
                                            </div>

                                            <?php if ($log['company_comment']): ?>
                                                <p class="text-sm text-slate-800 dark:text-slate-200 font-medium mb-3"><?= htmlE($log['company_comment']) ?></p>
                                                <button type="button" onclick="toggleFeedback(<?= (int)$log['id'] ?>)" class="min-h-[2.5rem] px-3 py-1.5 text-xs font-medium text-blue-700 dark:text-blue-400 hover:bg-blue-50 dark:hover:bg-slate-800 rounded-lg flex items-center gap-1.5 transition-colors cursor-pointer">
                                                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">edit</span> Chỉnh sửa phản hồi
                                                </button>
                                            <?php else: ?>
                                                <p class="text-xs text-slate-600 dark:text-slate-400 font-normal mb-3">Bạn chưa để lại nhận xét cho tuần này.</p>
                                                <button type="button" onclick="toggleFeedback(<?= (int)$log['id'] ?>)" class="px-4 py-2 min-h-[2.5rem] bg-blue-700 hover:bg-blue-600 text-white rounded-lg text-xs font-medium transition-colors cursor-pointer">
                                                    Viết phản hồi
                                                </button>
                                            <?php endif; ?>

                                            <form id="feedback-form-<?= (int)$log['id'] ?>" method="POST" class="hidden mt-4">
                                                <?= CsrfManager::getFieldHtml() ?>
                                                <input type="hidden" name="report_id" value="<?= (int)$log['id'] ?>">
                                                <label for="company-comment-<?= (int)$log['id'] ?>" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-2">Nhận xét tuần <?= (int)$log['week_number'] ?></label>
                                                <textarea id="company-comment-<?= (int)$log['id'] ?>" name="company_comment" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg px-4 py-3 text-sm text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none transition-colors mb-3" rows="3" placeholder="Nhập nhận xét của bạn về thái độ và kết quả công việc của sinh viên..."><?= htmlE($log['company_comment']) ?></textarea>
                                                <div class="flex gap-2.5">
                                                    <button type="submit" name="submit_company_feedback" class="px-4 py-2 min-h-[2.5rem] bg-slate-900 hover:bg-slate-800 text-white rounded-lg text-xs font-medium cursor-pointer transition-colors">Gửi phản hồi</button>
                                                    <button type="button" onclick="toggleFeedback(<?= (int)$log['id'] ?>)" class="px-4 py-2 min-h-[2.5rem] bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 rounded-lg text-xs font-medium cursor-pointer hover:bg-slate-50">Hủy</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function toggleFeedback(id) {
    const form = document.getElementById(`feedback-form-${id}`);
    if (form) form.classList.toggle('hidden');
}
</script>

<?php include '../includes/footer.php'; ?>
