<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
checkRoles(['dean', 'admin', 'secretary']);

$page_title = 'Duyệt Mở khóa Biên bản & Điểm';

// Xử lý Approve/Reject
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (currentRole() !== 'dean' && currentRole() !== 'admin') {
        if (file_exists(__DIR__ . '/../includes/error_page.php')) {
            require_once __DIR__ . '/../includes/error_page.php';
            render_error_page(403, 'Không có quyền phê duyệt', 'Chỉ Trưởng khoa (Dean) hoặc Quản trị viên (Admin) mới có quyền phê duyệt mở khóa.', 'unlock_requests.php');
        }
        http_response_code(403);
        exit('Unauthorized. Only Dean/Admin can approve requests.');
    }

    if (!\SmartThesis\Shared\Infrastructure\Security\CsrfManager::validateToken($_POST['csrf_token'] ?? null)) {
        setFlash('danger', 'Lỗi bảo mật: CSRF token không hợp lệ.');
        redirect('unlock_requests.php');
    }

    $request_id = (int)$_POST['request_id'];
    $reg_id = (int)$_POST['reg_id'];
    $action = $_POST['action'];

    global $conn;
    try {
        if ($action === 'approve') {
            // Mở khóa bảng điểm qua EvaluationBridge
            $res = \SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge::approveGradeUnlock($reg_id, currentUser(), [currentRole()],$request_id,(string)($_POST['reason'] ?? ''));
            if ($res->isSuccess()) {
                setFlash('success', 'Đã phê duyệt yêu cầu. Bảng điểm đã được mở khóa để Giảng viên chỉnh sửa.');
            } else {
                setFlash('danger', $res->getError());
            }
        } elseif ($action === 'reject') {
            $res = \SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge::rejectGradeUnlock(
                $reg_id, currentUser(), [currentRole()], $request_id, (string) ($_POST['reason'] ?? '')
            );
            setFlash($res->isSuccess() ? 'success' : 'danger',
                $res->isSuccess() ? 'Đã từ chối yêu cầu. Bảng điểm vẫn khóa.' : $res->getError());
        }
    } catch (Exception $e) {
        setFlash('danger', 'Lỗi: ' . $e->getMessage());
    }
    redirect('unlock_requests.php');
}

$requests = \SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge::assessmentUnlockRequests((int)currentUser(),[currentRole()]);
$history = \SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge::assessmentUnlockRequests((int)currentUser(),[currentRole()],true);

?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">
    <header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-medium text-primary mb-1.5">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">lock_open</span>
                <span>Toàn vẹn học vụ · Mở khóa biên bản &amp; điểm</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 tracking-tight font-headline m-0">Phê duyệt Mở khóa</h1>
            <p class="text-slate-500 mt-1 font-normal text-xs sm:text-sm max-w-2xl mb-0">Quản lý các yêu cầu chỉnh sửa biên bản sau khi đã ban hành.</p>
        </div>
    </header>

    <?php
    $approvedHistoryCount = count(array_filter($history, fn($h) => ($h['status'] ?? '') === 'approved'));
    $rejectedHistoryCount = count($history) - $approvedHistoryCount;
    ?>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="st-kpi-card bg-slate-900 text-white border border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head flex items-center justify-between mb-2">
                <span class="st-kpi-label text-xs font-medium text-slate-400">Chờ phê duyệt</span>
                <span class="st-kpi-icon w-9 h-9 rounded-lg bg-rose-500/20 text-rose-300 flex items-center justify-center"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">pending_actions</span></span>
            </div>
            <div class="st-kpi-value text-2xl font-semibold text-white font-headline tabular-nums"><?= (int)count($requests) ?></div>
            <p class="st-kpi-sub text-xs text-slate-400 mt-1 mb-0">Yêu cầu mở khóa đang chờ xử lý</p>
        </div>
        <div class="st-kpi-card bg-white p-5 rounded-xl border border-slate-200 shadow-sm" data-kpi-card>
            <div class="st-kpi-head flex items-center justify-between mb-2">
                <span class="st-kpi-label text-xs font-medium text-slate-500">Tổng lịch sử</span>
                <span class="st-kpi-icon w-9 h-9 rounded-lg bg-primary/10 text-primary flex items-center justify-center"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">history</span></span>
            </div>
            <div class="st-kpi-value text-2xl font-semibold text-slate-900 font-headline tabular-nums"><?= (int)count($history) ?></div>
            <p class="st-kpi-sub text-xs text-slate-500 mt-1 mb-0">Quyết định mở khóa đã ghi sổ</p>
        </div>
        <div class="st-kpi-card bg-white p-5 rounded-xl border border-slate-200 shadow-sm" data-kpi-card>
            <div class="st-kpi-head flex items-center justify-between mb-2">
                <span class="st-kpi-label text-xs font-medium text-slate-500">Đã chấp thuận</span>
                <span class="st-kpi-icon w-9 h-9 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">verified</span></span>
            </div>
            <div class="st-kpi-value text-2xl font-semibold text-emerald-600 font-headline tabular-nums"><?= (int)$approvedHistoryCount ?></div>
            <p class="st-kpi-sub text-xs text-slate-500 mt-1 mb-0">Lượt mở khóa biên bản có kiểm toán</p>
        </div>
        <div class="st-kpi-card bg-white p-5 rounded-xl border border-slate-200 shadow-sm" data-kpi-card>
            <div class="st-kpi-head flex items-center justify-between mb-2">
                <span class="st-kpi-label text-xs font-medium text-slate-500">Đã từ chối</span>
                <span class="st-kpi-icon w-9 h-9 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">block</span></span>
            </div>
            <div class="st-kpi-value text-2xl font-semibold text-slate-900 font-headline tabular-nums"><?= (int)$rejectedHistoryCount ?></div>
            <p class="st-kpi-sub text-xs text-slate-500 mt-1 mb-0">Giữ nguyên trạng thái khóa sổ điểm</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <!-- Danh sách Pending -->
        <div class="lg:col-span-2 space-y-4">
            <h2 class="text-base font-semibold text-slate-900 flex items-center gap-2 m-0">
                <span class="material-symbols-outlined text-rose-600 text-[20px]" aria-hidden="true">pending_actions</span>
                Yêu cầu đang chờ xử lý (<?= count($requests) ?>)
            </h2>

            <?php if (empty($requests)): ?>
                <div class="bg-white rounded-xl border border-dashed border-slate-200 p-10 text-center shadow-sm">
                    <span class="material-symbols-outlined text-4xl text-slate-300 mb-2 block" aria-hidden="true">task_alt</span>
                    <p class="text-slate-500 font-medium text-sm mb-0">Không có yêu cầu nào</p>
                </div>
            <?php else: ?>
                <?php foreach ($requests as $req): ?>
                    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
                        <div class="flex flex-wrap justify-between items-start gap-3 mb-4">
                            <div>
                                <p class="text-xs font-mono font-medium text-slate-500 mb-1 flex items-center gap-1 tabular-nums">
                                    <span class="material-symbols-outlined text-[14px]" aria-hidden="true">calendar_today</span>
                                    <?= date('d/m/Y H:i', strtotime($req['created_at'])) ?>
                                </p>
                                <h3 class="text-base font-semibold text-slate-900 leading-tight m-0">SV: <?= htmlE($req['student_name']) ?> (<?= htmlE($req['student_code']) ?>)</h3>
                                <p class="text-xs text-slate-600 font-normal mt-1 line-clamp-1 mb-0"><?= htmlE($req['topic_title']) ?></p>
                            </div>
                            <div class="text-right">
                                <p class="text-xs font-medium text-slate-500 mb-0">Người yêu cầu</p>
                                <p class="text-sm font-semibold text-primary mb-0"><?= htmlE($req['lecturer_name']) ?></p>
                            </div>
                        </div>

                        <div class="bg-rose-50/50 p-4 rounded-lg border border-rose-200/70 mb-4">
                            <p class="text-xs font-medium text-rose-700 mb-1.5 flex items-center gap-1">
                                <span class="material-symbols-outlined text-[14px]" aria-hidden="true">gavel</span> Lý do yêu cầu
                            </p>
                            <p class="text-slate-700 text-sm font-normal leading-relaxed whitespace-pre-wrap mb-0"><?= htmlE($req['reason']) ?></p>
                        </div>

                        <?php if (in_array(currentRole(), ['dean','admin'], true)): ?>
                        <div class="flex items-center gap-3">

                            <form method="POST" class="flex-1">
                                <input type="hidden" name="csrf_token" value="<?= \SmartThesis\Shared\Infrastructure\Security\CsrfManager::generateToken() ?>">
                                <input type="hidden" name="request_id" value="<?= $req['id'] ?>">
                                <input type="hidden" name="reg_id" value="<?= $req['registration_id'] ?>">
                                <label for="unlock-reason-<?= (int)$req['id'] ?>" class="block text-xs font-medium text-slate-700 mb-1.5">Lý do quyết định</label>
                                <textarea id="unlock-reason-<?= (int)$req['id'] ?>" name="reason" required maxlength="20000" class="w-full rounded-lg border border-slate-200 p-3 text-sm mb-3 outline-none focus:border-primary" rows="2" placeholder="Nhập lý do phê duyệt hoặc từ chối..."></textarea>
                                <button type="submit" name="action" value="approve" class="w-full py-2.5 min-h-[44px] rounded-lg font-medium text-xs text-white bg-rose-600 hover:bg-rose-700 transition-colors shadow-sm flex items-center justify-center gap-2 cursor-pointer">
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">verified</span> Phê duyệt &amp; Mở khóa
                                </button>
                                <?php if (currentRole() === 'dean'): ?>
                                    <button type="submit" name="action" value="reject" class="mt-2 w-full rounded-lg border border-slate-300 bg-white hover:bg-slate-50 py-2.5 min-h-[44px] font-medium text-xs text-slate-700 cursor-pointer transition-colors">Từ chối yêu cầu</button>
                                <?php endif; ?>
                            </form>
                        </div>
                        <?php else: ?>
                            <div class="py-2.5 px-4 bg-slate-50 text-slate-600 rounded-lg text-xs font-medium text-center border border-slate-200">
                                Chỉ Trưởng khoa có quyền phê duyệt
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Lịch sử Xử lý -->
        <div class="space-y-4">
            <h2 class="text-base font-semibold text-slate-900 flex items-center gap-2 m-0">
                <span class="material-symbols-outlined text-slate-500 text-[20px]" aria-hidden="true">history</span>
                Lịch sử quyết định
            </h2>
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-4 sm:p-5 space-y-3">
                <?php if (empty($history)): ?>
                    <p class="text-slate-500 font-medium text-xs text-center py-8 mb-0">Chưa có dữ liệu</p>
                <?php else: ?>
                    <?php foreach ($history as $h): ?>
                        <div class="p-3.5 rounded-lg <?= $h['status'] === 'approved' ? 'bg-emerald-50/60 border-emerald-200' : 'bg-slate-50 border-slate-200' ?> border">
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="text-xs font-mono font-medium text-slate-500 tabular-nums"><?= date('d/m H:i', strtotime($h['updated_at'])) ?></span>
                                <?php if ($h['status'] === 'approved'): ?>
                                    <span class="px-2 py-0.5 bg-emerald-100 text-emerald-700 rounded-md text-xs font-medium">Đã duyệt</span>
                                <?php else: ?>
                                    <span class="px-2 py-0.5 bg-slate-200 text-slate-700 rounded-md text-xs font-medium">Từ chối</span>
                                <?php endif; ?>
                            </div>
                            <p class="text-xs font-mono font-semibold text-slate-900 mb-0.5"><?= htmlE($h['student_code']) ?></p>
                            <p class="text-xs text-slate-500 font-normal mb-0">Đã xử lý bởi <span class="font-medium text-slate-700"><?= htmlE($h['lecturer_name']) ?></span></p>
                            <p class="mt-2 whitespace-pre-wrap break-words text-xs text-slate-700 mb-0"><?= htmlE($h['reason']) ?></p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
