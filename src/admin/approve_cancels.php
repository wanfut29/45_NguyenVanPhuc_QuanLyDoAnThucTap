<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/NotificationService.php';

checkRoles(['secretary', 'admin', 'dean']);

use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

$page_title = 'Phê duyệt Yêu cầu Hủy Đồ án';

// --- ACTIONS — Migrated to RegistrationBridge [M5.3] ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        setFlash('error', 'Lỗi bảo mật: Token CSRF không hợp lệ hoặc đã hết hạn.');
        redirect('approve_cancels.php');
    }
    $action            = $_POST['action'] ?? '';
    $cancel_request_id = (int)($_POST['cancel_request_id'] ?? 0);
    $actor_id          = currentUser();
    $actor_roles       = [currentRole()];

    if ($cancel_request_id > 0) {
        if ($action === 'approve') {
            $result = \SmartThesis\Modules\Registration\Presentation\RegistrationBridge::approveCancellation(
                $cancel_request_id,
                $actor_id,
                $actor_roles
            );

            if ($result->isSuccess()) {
                // Lấy thông tin sinh viên để gửi thông báo
                $reg_data = fetchOne("
                    SELECT r.student_id, t.title
                    FROM cancel_requests cr
                    JOIN registrations r ON cr.registration_id = r.id
                    JOIN topics t ON r.topic_id = t.id
                    WHERE cr.id = ?
                ", [$cancel_request_id]);

                if ($reg_data) {
                    NotificationService::send(
                        $reg_data['student_id'],
                        'warning',
                        'Yêu cầu Hủy đã được Duyệt',
                        "Đề tài '{$reg_data['title']}' của bạn đã chính thức được hủy theo yêu cầu.",
                        'student/my-registration.php'
                    );
                }
                setFlash('success', 'Đã phê duyệt hủy đề tài thành công.');
            } else {
                setFlash('error', 'Lỗi: ' . $result->getMessage());
            }
        } elseif ($action === 'reject') {
            $result = \SmartThesis\Modules\Registration\Presentation\RegistrationBridge::rejectCancellation(
                $cancel_request_id,
                $actor_id,
                $actor_roles
            );

            if ($result->isSuccess()) {
                $reg_data = fetchOne("
                    SELECT r.student_id, t.title
                    FROM cancel_requests cr
                    JOIN registrations r ON cr.registration_id = r.id
                    JOIN topics t ON r.topic_id = t.id
                    WHERE cr.id = ?
                ", [$cancel_request_id]);

                if ($reg_data) {
                    $note = trim($_POST['admin_note'] ?? '');
                    NotificationService::send(
                        $reg_data['student_id'],
                        'info',
                        'Yêu cầu Hủy bị Từ chối',
                        "Yêu cầu hủy đề tài của bạn không được phê duyệt." . ($note ? " Lý do: $note" : ''),
                        'student/my-registration.php'
                    );
                }
                setFlash('info', 'Đã từ chối yêu cầu hủy đề tài.');
            } else {
                setFlash('error', 'Lỗi: ' . $result->getMessage());
            }
        }
    }
    redirect('approve_cancels.php');
}

// --- DATA FETCHING — Migrated to RegistrationBridge::getPendingCancellationRequestsWithDetails() [M5.3] ---
$cancel_requests = \SmartThesis\Modules\Registration\Presentation\RegistrationBridge::getPendingCancellationRequestsWithDetails();

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">
    <!-- Header -->
    <header class="flex flex-col md:flex-row md:items-center justify-between gap-4 pt-1">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-medium text-rose-600 mb-1.5">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">cancel</span>
                <span>Quản lý sự cố &amp; thay đổi</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Phê duyệt yêu cầu hủy đồ án</h1>
            <p class="text-slate-500 dark:text-slate-400 mt-1 font-normal text-xs sm:text-sm leading-relaxed mb-0">Xem xét và quyết định các yêu cầu chấm dứt thực hiện đồ án hoặc thực tập từ sinh viên.</p>
        </div>
        
        <div class="st-kpi-card bg-slate-900 text-white p-4 rounded-xl border border-slate-800 shadow-sm flex items-center gap-3.5 min-w-[200px]" data-kpi-card>
            <div class="w-10 h-10 bg-rose-500/20 text-rose-300 rounded-lg flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined" aria-hidden="true">pending_actions</span>
            </div>
            <div>
                <span class="text-xs font-medium text-slate-400 block mb-0.5">Đang chờ xử lý</span>
                <span class="text-xl font-semibold font-headline text-white tabular-nums"><?= count($cancel_requests) ?> yêu cầu</span>
            </div>
        </div>
    </header>

    <?php if (hasFlash('success') || hasFlash('info')): ?>
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center gap-3">
             <span class="material-symbols-outlined text-emerald-600" aria-hidden="true">check_circle</span>
             <p class="font-medium text-sm mb-0"><?= htmlE(getFlash('success') ?: getFlash('info')) ?></p>
        </div>
    <?php endif; ?>

    <!-- Requests Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <?php if (empty($cancel_requests)): ?>
            <div class="col-span-full py-16 bg-white rounded-xl border border-dashed border-slate-200 text-center shadow-sm">
                <div class="w-12 h-12 bg-slate-50 text-slate-400 rounded-lg border border-slate-200 flex items-center justify-center mx-auto mb-3">
                    <span class="material-symbols-outlined text-2xl" aria-hidden="true">auto_stories</span>
                </div>
                <h2 class="text-lg font-semibold text-slate-900 mb-1 leading-tight">Không có yêu cầu hủy</h2>
                <p class="text-slate-500 font-normal text-sm mb-0">Hiện không có yêu cầu hủy đề tài nào cần phê duyệt.</p>
            </div>
        <?php else: ?>
            <?php foreach ($cancel_requests as $r): ?>
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden relative">
                <div class="p-5 sm:p-6">
                    <!-- Student Info -->
                    <div class="flex items-start justify-between gap-3 mb-4">
                        <div class="flex items-center gap-3.5 min-w-0">
                            <div class="w-11 h-11 rounded-lg bg-slate-900 text-white flex items-center justify-center font-semibold text-base shrink-0 uppercase">
                                <?= htmlE(mb_strtoupper(mb_substr((string)$r['student_name'], 0, 1, 'UTF-8'), 'UTF-8')) ?>
                            </div>
                            <div class="min-w-0">
                                <h2 class="text-base font-semibold text-slate-900 leading-tight mb-0.5 truncate"><?= htmlE($r['student_name']) ?></h2>
                                <p class="text-xs font-mono font-medium text-slate-500 tabular-nums mb-0">MSSV: <?= htmlE($r['mssv']) ?></p>
                            </div>
                        </div>
                        <span class="px-2.5 py-0.5 bg-rose-50 text-rose-700 rounded-md text-xs font-medium border border-rose-200 shrink-0">Yêu cầu mới</span>
                    </div>

                    <!-- Topic Details -->
                    <div class="bg-slate-50 rounded-xl p-4 border border-slate-200 mb-4">
                        <div class="flex items-center gap-2 mb-1.5">
                             <span class="material-symbols-outlined text-primary text-[16px]" aria-hidden="true">book</span>
                             <p class="text-xs font-medium text-slate-500 mb-0">Thông tin đồ án</p>
                        </div>
                        <h3 class="text-sm font-semibold text-slate-800 mb-3 leading-snug line-clamp-2"><?= htmlE($r['topic_title']) ?></h3>
                        <div class="flex items-center justify-between pt-3 border-t border-slate-200">
                            <div>
                                <p class="text-xs font-normal text-slate-500 mb-0.5">Giảng viên hướng dẫn</p>
                                <p class="text-xs font-medium text-slate-800 mb-0"><?= htmlE($r['lecturer_name']) ?></p>
                            </div>
                            <div class="text-right">
                                <p class="text-xs font-normal text-slate-500 mb-0.5">Ngày yêu cầu</p>
                                <p class="text-xs font-mono font-medium text-slate-800 tabular-nums mb-0"><?= $r['requested_at'] ? date('d/m/Y', strtotime($r['requested_at'])) : 'N/A' ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- Reason Box -->
                    <div class="mb-5">
                        <p class="text-xs font-medium text-rose-600 mb-1.5 flex items-center gap-1.5">
                             <span class="w-1.5 h-1.5 bg-rose-500 rounded-full"></span> Lý do xin hủy
                        </p>
                        <blockquote class="text-slate-600 text-xs sm:text-sm leading-relaxed font-normal bg-rose-50/50 p-3.5 rounded-lg border-l-4 border-rose-300 m-0">
                            <?= htmlE($r['cancel_reason'] ?: 'Không có lý do cụ thể.') ?>
                        </blockquote>
                    </div>

                    <!-- Actions Area -->
                    <div class="flex gap-2.5">
                        <button type="button" onclick="handleRequest(<?= (int)$r['cancel_request_id'] ?>, 'approve', <?= htmlE(json_encode($r['student_name'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>)" class="flex-[2] py-2.5 min-h-[44px] bg-slate-900 text-white rounded-lg font-medium text-xs hover:bg-rose-600 transition-colors cursor-pointer">Xác nhận hủy đồ án</button>
                        <button type="button" onclick="handleRequest(<?= (int)$r['cancel_request_id'] ?>, 'reject', <?= htmlE(json_encode($r['student_name'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>)" class="flex-1 py-2.5 min-h-[44px] bg-white border border-slate-200 text-slate-700 rounded-lg font-medium text-xs hover:bg-slate-50 transition-colors cursor-pointer">Từ chối</button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Action Modal -->
<div id="actionModal" class="hidden fixed inset-0 z-[100] bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl w-full max-w-lg overflow-hidden shadow-md border border-slate-200">
        <form method="POST">
            <?= CsrfManager::getFieldHtml() ?>
            <input type="hidden" name="action" id="modal_action">
            <input type="hidden" name="cancel_request_id" id="modal_reg_id">
            <div class="px-6 py-4 border-b border-slate-200 flex justify-between items-center bg-slate-50">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-slate-900 text-white rounded-lg flex items-center justify-center">
                        <span class="material-symbols-outlined text-[20px]" id="modal_icon" aria-hidden="true">gavel</span>
                    </div>
                    <h2 class="text-lg font-semibold font-headline m-0 text-slate-900 tracking-tight" id="modal_title">Phê duyệt yêu cầu</h2>
                </div>
                <button type="button" onclick="closeModal()" aria-label="Đóng hộp thoại" class="w-10 h-10 rounded-lg flex items-center justify-center text-slate-500 hover:bg-rose-50 hover:text-rose-600 transition-colors cursor-pointer">
                    <span class="material-symbols-outlined" aria-hidden="true">close</span>
                </button>
            </div>
            
            <div class="p-5 sm:p-6 space-y-4">
                <div class="p-4 bg-slate-50 rounded-xl border border-slate-200 flex items-center gap-3.5">
                     <div class="w-11 h-11 rounded-lg bg-white flex items-center justify-center text-base font-semibold text-slate-600 border border-slate-200 shrink-0" id="modal_avatar">?</div>
                     <div>
                         <p class="text-xs font-medium text-slate-500 mb-0.5" id="modal_subtitle">Xử lý cho sinh viên</p>
                         <p class="text-base font-semibold text-slate-900 mb-0" id="modal_student_name">...</p>
                     </div>
                </div>

                <div class="space-y-1.5">
                    <label for="cancel-admin-note" class="block text-xs font-medium text-slate-700">Ghi chú phê duyệt / Lý do từ chối</label>
                    <textarea id="cancel-admin-note" name="admin_note" rows="3" class="w-full bg-slate-50 border border-slate-200 rounded-lg p-3.5 text-sm font-normal text-slate-700 focus:bg-white focus:border-primary outline-none transition-colors placeholder:text-slate-400" placeholder="Nhập nội dung phản hồi cho sinh viên tại đây..."></textarea>
                </div>
            </div>
            
            <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex gap-3">
                <button type="button" onclick="closeModal()" class="flex-1 py-2.5 min-h-[44px] border border-slate-200 bg-white rounded-lg text-xs font-medium text-slate-700 hover:bg-slate-50 transition-colors cursor-pointer">Quay lại</button>
                <button type="submit" id="modal_submit_btn" class="flex-[2] py-2.5 min-h-[44px] rounded-lg text-xs font-medium text-white shadow-sm transition-colors cursor-pointer">Xác nhận thực hiện</button>
            </div>
        </form>
    </div>
</div>

<script>
    function handleRequest(id, action, name) {
        const modal = document.getElementById('actionModal');
        const title = document.getElementById('modal_title');
        const actionInput = document.getElementById('modal_action');
        const regIdInput = document.getElementById('modal_reg_id');
        const studentName = document.getElementById('modal_student_name');
        const avatar = document.getElementById('modal_avatar');
        const submitBtn = document.getElementById('modal_submit_btn');
        const icon = document.getElementById('modal_icon');

        actionInput.value = action;
        regIdInput.value = id;
        studentName.innerText = name;
        avatar.innerText = name.charAt(0).toUpperCase();

        if (action === 'approve') {
            title.innerText = 'Xác nhận hủy đồ án';
            submitBtn.innerText = 'Đồng ý hủy';
            submitBtn.className = 'flex-[2] py-2.5 min-h-[44px] bg-rose-600 text-white rounded-lg text-xs font-medium shadow-sm hover:bg-rose-700 transition-colors cursor-pointer';
            icon.innerText = 'check_circle';
        } else {
            title.innerText = 'Từ chối yêu cầu hủy';
            submitBtn.innerText = 'Xác nhận từ chối';
            submitBtn.className = 'flex-[2] py-2.5 min-h-[44px] bg-slate-900 text-white rounded-lg text-xs font-medium shadow-sm hover:bg-primary transition-colors cursor-pointer';
            icon.innerText = 'cancel';
        }

        modal.classList.remove('hidden');
    }

    function closeModal() {
        document.getElementById('actionModal').classList.add('hidden');
    }
</script>

<?php include '../includes/footer.php'; ?>
