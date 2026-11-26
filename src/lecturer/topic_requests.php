<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/AuditService.php';
checkRole('lecturer');

use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

$page_title = 'Duyệt Đơn Xin Đổi/Điều chỉnh Đề tài';
$lecturer_id = currentUser();

// XỬ LÝ DUYỆT / TỪ CHỐI (Áp dụng PRG Pattern để chống F5 resubmit)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        if (file_exists(__DIR__ . '/../includes/error_page.php')) {
            require_once __DIR__ . '/../includes/error_page.php';
            render_error_page(403, 'Phiên làm việc không hợp lệ', 'Lỗi bảo mật: Token CSRF không hợp lệ hoặc đã hết hạn.', 'topic_requests.php');
        }
        http_response_code(403);
        exit;
    }

    $request_id = (int)$_POST['request_id'];
    $action = $_POST['action'];

    if ($action === 'approve') {
        $result = \SmartThesis\Modules\Topics\Presentation\TopicBridge::approveTopicChange($request_id, $lecturer_id);
        if ($result->isSuccess()) {
            setFlash('success', 'Đã Phê duyệt. Hệ thống đã tách Nhánh Đề tài thành công cho Sinh viên.');
        } else {
            setFlash('error', 'Lỗi xử lý hệ thống: ' . $result->getError());
        }
    } elseif ($action === 'reject') {
        $result = \SmartThesis\Modules\Topics\Presentation\TopicBridge::rejectTopicChange($request_id, $lecturer_id);
        if ($result->isSuccess()) {
            setFlash('success', 'Đã Từ chối đơn điều chỉnh tên Đề tài của Sinh viên.');
        } else {
            setFlash('error', 'Lỗi xử lý hệ thống: ' . $result->getError());
        }
    }

    redirect('topic_requests.php');
}

// Lấy danh sách yêu cầu (Ưu tiên Pending lên đầu)
$requests = fetchAll("
    SELECT tcr.*, u.full_name, u.username as student_code, t.title as old_title 
    FROM topic_change_requests tcr
    JOIN registrations r ON tcr.registration_id = r.id
    JOIN users u ON r.student_id = u.id
    JOIN topics t ON r.topic_id = t.id
    WHERE r.lecturer_id = ? 
    ORDER BY CASE WHEN tcr.status = 'pending' THEN 1 ELSE 2 END, tcr.created_at DESC
", [$lecturer_id]);

$totalRequests = count($requests);
$pendingRequests = 0;
$approvedRequests = 0;
$rejectedRequests = 0;
foreach ($requests as $reqRow) {
    $st = (string)($reqRow['status'] ?? '');
    if ($st === 'pending') {
        $pendingRequests++;
    } elseif ($st === 'approved') {
        $approvedRequests++;
    } elseif ($st === 'rejected') {
        $rejectedRequests++;
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">
    <header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1 border-b border-slate-200 dark:border-slate-800 pb-5">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-medium text-blue-700 dark:text-blue-400 mb-1.5">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">rule_folder</span>
                <span>Giảng viên · Kiểm soát rẽ nhánh và điều chỉnh đề tài</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Duyệt điều chỉnh đề tài</h1>
            <p class="text-slate-600 dark:text-slate-400 mt-1 font-normal text-xs sm:text-sm max-w-2xl mb-0">Kiểm soát rẽ nhánh tên đề tài, không làm ảnh hưởng bài của các sinh viên khác làm chung đề tài gốc.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="topics.php" class="px-4 py-2 min-h-[2.5rem] bg-blue-700 hover:bg-blue-600 text-white font-medium rounded-lg transition-colors inline-flex items-center gap-2 text-xs shadow-sm no-underline border border-blue-700">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">library_books</span>
                <span>Kho đề tài hướng dẫn</span>
            </a>
        </div>
    </header>

    <!-- 4-Column KPI Row -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="st-kpi-card bg-slate-900 text-white border border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-400">Tổng đơn điều chỉnh</span>
                <span class="st-kpi-icon bg-white/10 text-blue-400">
                    <span class="material-symbols-outlined" aria-hidden="true">rule_folder</span>
                </span>
            </div>
            <div class="st-kpi-value text-white font-headline tabular-nums"><?= $totalRequests ?></div>
            <p class="st-kpi-sub text-slate-400">Yêu cầu điều chỉnh tên đề tài từ sinh viên</p>
        </div>

        <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Đang chờ duyệt</span>
                <span class="st-kpi-icon bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400">
                    <span class="material-symbols-outlined" aria-hidden="true">hourglass_top</span>
                </span>
            </div>
            <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= $pendingRequests ?></div>
            <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Cần giảng viên hướng dẫn phê duyệt</p>
        </div>

        <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Đã chấp thuận</span>
                <span class="st-kpi-icon bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400">
                    <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
                </span>
            </div>
            <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= $approvedRequests ?></div>
            <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Đã tách nhánh đề tài thành công</p>
        </div>

        <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Đã bác bỏ</span>
                <span class="st-kpi-icon bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-400">
                    <span class="material-symbols-outlined" aria-hidden="true">cancel</span>
                </span>
            </div>
            <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= $rejectedRequests ?></div>
            <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Giữ nguyên tên đề tài ban đầu</p>
        </div>
    </div>

    <?php if (hasFlash('success')): ?>
        <div class="bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-400 rounded-lg p-4 flex items-center gap-3 shadow-sm">
            <span class="material-symbols-outlined text-emerald-600" aria-hidden="true">check_circle</span>
            <span class="font-medium text-sm"><?= htmlE(getFlash('success')) ?></span>
        </div>
    <?php endif; ?>

    <?php if (hasFlash('error')): ?>
        <div class="bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-400 rounded-lg p-4 flex items-center gap-3 shadow-sm">
            <span class="material-symbols-outlined text-rose-600" aria-hidden="true">warning</span>
            <span class="font-medium text-sm"><?= htmlE(getFlash('error')) ?></span>
        </div>
    <?php endif; ?>

    <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-4 bg-slate-50 dark:bg-slate-800">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-blue-50 dark:bg-blue-950/40 flex items-center justify-center border border-blue-200 dark:border-slate-700">
                    <span class="material-symbols-outlined text-blue-700 dark:text-blue-400 text-[20px]" aria-hidden="true">rule_folder</span>
                </div>
                <div>
                    <h2 class="font-semibold font-headline text-base text-slate-900 dark:text-white mb-0.5">Đơn xét duyệt</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-normal m-0">Tất cả các yêu cầu thay đổi tên hoặc hướng đi của đề tài.</p>
                </div>
            </div>
        </div>

        <?php if (empty($requests)): ?>
            <div class="text-center py-14 px-4 bg-slate-50 dark:bg-slate-900">
                <div class="w-16 h-16 bg-slate-100 dark:bg-slate-800 text-slate-400 rounded-xl flex items-center justify-center mx-auto mb-3 border border-slate-200 dark:border-slate-700">
                    <span class="material-symbols-outlined text-3xl" aria-hidden="true">inbox</span>
                </div>
                <h3 class="text-base font-semibold font-headline text-slate-900 dark:text-white mb-1">Chưa có yêu cầu nào</h3>
                <p class="text-slate-500 dark:text-slate-400 text-sm max-w-sm mx-auto">Chưa có sinh viên nào gửi yêu cầu điều chỉnh tên đề tài.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive overflow-x-auto no-scrollbar">
                <table class="w-full min-w-[680px] text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-800 text-slate-500 dark:text-slate-400 text-xs font-medium border-b border-slate-200 dark:border-slate-700">
                            <th class="py-3.5 px-5 w-1/4">Sinh viên / Trạng thái</th>
                            <th class="py-3.5 px-5 w-1/3">Chi tiết chuyển đổi</th>
                            <th class="py-3.5 px-5">Lý do và thời gian</th>
                            <th class="py-3.5 px-5 text-right">Hành động</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        <?php foreach ($requests as $r): ?>
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">
                                <td class="py-4 px-5">
                                    <div class="flex items-center gap-3 mb-2">
                                        <div class="w-9 h-9 rounded-lg bg-slate-900 dark:bg-slate-800 text-white flex items-center justify-center font-semibold text-xs shrink-0">
                                            <?= htmlE(mb_strtoupper(mb_substr((string)$r['full_name'], 0, 1, 'UTF-8'), 'UTF-8')) ?>
                                        </div>
                                        <div class="min-w-0">
                                            <p class="font-semibold text-sm text-slate-900 dark:text-white truncate mb-0.5"><?= htmlE($r['full_name']) ?></p>
                                            <p class="text-xs font-mono font-medium text-slate-500 dark:text-slate-400 bg-slate-100 dark:bg-slate-800 px-2 py-0.5 rounded-md border border-slate-200 dark:border-slate-700 w-fit m-0"><?= htmlE($r['student_code']) ?></p>
                                        </div>
                                    </div>
                                    <div>
                                        <?php if ($r['status'] == 'pending'): ?>
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400 text-xs font-medium border border-amber-200 dark:border-amber-800">
                                                <span class="material-symbols-outlined text-[14px]" aria-hidden="true">hourglass_top</span> Chờ duyệt
                                            </span>
                                        <?php elseif ($r['status'] == 'approved'): ?>
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 text-xs font-medium border border-emerald-200 dark:border-emerald-800">
                                                <span class="material-symbols-outlined text-[14px]" aria-hidden="true">check_circle</span> Đã đồng ý
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-400 text-xs font-medium border border-rose-200 dark:border-rose-800">
                                                <span class="material-symbols-outlined text-[14px]" aria-hidden="true">cancel</span> Từ chối
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <td class="py-4 px-5 max-w-sm">
                                    <div class="flex flex-col gap-0.5 relative">
                                        <div class="p-3 bg-slate-50 dark:bg-slate-800 rounded-t-xl border border-slate-200 dark:border-slate-700 border-b-0 opacity-80">
                                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1 flex items-center gap-1"><span class="material-symbols-outlined text-[13px]" aria-hidden="true">history</span> Tên gốc (Hủy bỏ)</p>
                                            <p class="text-xs font-normal text-slate-500 dark:text-slate-400 line-through m-0"><?= htmlE($r['old_title']) ?></p>
                                        </div>
                                        <div class="absolute top-1/2 left-3.5 -translate-y-1/2 z-10 flex items-center justify-center">
                                            <div class="w-6 h-6 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-md flex items-center justify-center shadow-sm">
                                                <span class="material-symbols-outlined text-[14px] text-slate-500" aria-hidden="true">arrow_downward</span>
                                            </div>
                                        </div>
                                        <div class="p-3 bg-blue-50 dark:bg-blue-950/40 rounded-b-xl border border-blue-200 dark:border-slate-700 relative pl-11">
                                            <p class="text-xs font-medium text-blue-700 dark:text-blue-400 mb-1 flex items-center gap-1"><span class="material-symbols-outlined text-[13px]" aria-hidden="true">new_releases</span> Đề xuất mới</p>
                                            <p class="text-xs sm:text-sm font-semibold text-slate-900 dark:text-white leading-snug m-0"><?= htmlE($r['new_title']) ?></p>
                                        </div>
                                    </div>
                                </td>

                                <td class="py-4 px-5">
                                    <div class="text-xs text-slate-700 dark:text-slate-300 bg-slate-50 dark:bg-slate-800 p-3 rounded-lg border border-slate-200 dark:border-slate-700 mb-2.5">
                                        <?= nl2br(htmlE($r['reason'])) ?>
                                    </div>
                                    <div class="inline-flex items-center gap-1.5 text-xs font-mono font-medium tabular-nums text-slate-500 dark:text-slate-400 bg-slate-50 dark:bg-slate-800 px-2.5 py-1 rounded-md border border-slate-200 dark:border-slate-700">
                                        <span class="material-symbols-outlined text-[14px]" aria-hidden="true">calendar_clock</span>
                                        <?= date('d/m/Y · H:i', strtotime($r['created_at'])) ?>
                                    </div>
                                </td>

                                <td class="py-4 px-5 text-right align-middle relative z-10">
                                    <?php if ($r['status'] === 'pending'): ?>
                                        <form method="POST" class="inline-flex flex-col gap-2 w-full max-w-[130px] float-right">
                                            <?= CsrfManager::getFieldHtml() ?>
                                            <input type="hidden" name="request_id" value="<?= $r['id'] ?>">

                                            <button type="submit" name="action" value="approve" class="min-h-[2.5rem] w-full px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-medium rounded-lg shadow-sm transition-colors flex items-center justify-center gap-1.5 border-none cursor-pointer" onclick="return confirm('Xác nhận tách nhánh đề tài mới cho sinh viên này?');">
                                                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">check</span> Chấp thuận
                                            </button>

                                            <button type="submit" name="action" value="reject" class="min-h-[2.5rem] w-full px-3.5 py-2 bg-white dark:bg-slate-800 border border-rose-200 dark:border-rose-800 hover:bg-rose-50 dark:hover:bg-rose-950/40 text-rose-700 dark:text-rose-400 text-xs font-medium rounded-lg shadow-sm transition-colors flex items-center justify-center gap-1.5 cursor-pointer" onclick="return confirm('Bạn từ chối nguyện vọng chuyển đổi tên đề tài?');">
                                                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">close</span> Bác bỏ
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="px-3 py-1.5 bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 text-xs font-medium rounded-md border border-slate-200 dark:border-slate-700 inline-block text-center">Đã xử lý</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
