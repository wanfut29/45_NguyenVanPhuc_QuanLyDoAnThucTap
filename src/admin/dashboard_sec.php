<?php
ob_start();
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/AuditService.php';
require_once '../services/NotificationService.php';

use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

checkRoles(['admin', 'secretary', 'dean']);

// --- XỬ LÝ AJAX: GỬI CẢNH BÁO THẬT + GHI NHẬT KÝ (POST + CSRF) ---
$postAction = $_POST['action'] ?? null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($postAction, ['log_reminders', 'warn_student'], true)) {
    header('Content-Type: application/json');
    $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
    if (!CsrfManager::validateToken(is_string($csrfToken) ? $csrfToken : null)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Token CSRF không hợp lệ.']);
        exit;
    }
    try {
        if ($postAction === 'log_reminders') {
            $targets = fetchAll("
                SELECT id FROM users
                WHERE role = 'student' AND deleted_at IS NULL
                  AND id NOT IN (SELECT student_id FROM registrations WHERE status IN ('pending', 'approved', 'in_progress', 'completed'))
            ");
            $sentCount = 0;
            foreach ($targets as $t) {
                $sid = (int)($t['id'] ?? 0);
                if ($sid > 0 && NotificationService::send($sid, 'warning', 'Nhắc nhở hoàn tất đăng ký đề tài', 'Phòng Giáo vụ thông báo bạn chưa hoàn tất đăng ký đề tài. Vui lòng kiểm tra trên hệ thống.', 'student/topics.php')) {
                    $sentCount++;
                }
            }
            AuditService::log('URGENT_REMINDER', 'users', 0, "Gửi nhắc nhở thực tế tới {$sentCount} sinh viên chưa đăng ký đề tài.", "Thực hiện bởi: " . ($_SESSION['full_name'] ?? 'Giáo vụ'));
            echo json_encode(['success' => true, 'sent_count' => $sentCount]);
        } elseif ($postAction === 'warn_student') {
            $student_id = (int)($_POST['id'] ?? 0);
            $studentRow = $student_id > 0 ? fetchOne("SELECT id, full_name FROM users WHERE id = ? AND role = 'student' AND deleted_at IS NULL", [$student_id]) : null;
            if (!$studentRow) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Không tìm thấy sinh viên hợp lệ.']);
                exit;
            }
            NotificationService::send($student_id, 'warning', 'Cảnh báo tình trạng đăng ký đề tài', 'Giáo vụ ghi nhận hồ sơ của bạn chưa hoàn thành đăng ký đề tài trong đợt hiện hành.', 'student/topics.php');
            AuditService::log('INDIVIDUAL_WARNING', 'users', $student_id, "Gửi cảnh báo nhắc đăng ký tới SV: " . $studentRow['full_name'], "Hình thức: Thông báo hệ thống");
            echo json_encode(['success' => true]);
        }
        exit;
    } catch (Throwable $e) {
        error_log("[Dashboard Sec Error] " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống khi thực hiện hành động giáo vụ.']);
        exit;
    }
}
if (isset($_GET['action'])) {
    header('Content-Type: application/json');
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Yêu cầu phương thức POST kèm X-CSRF-Token.']);
    exit;
}

// --- TRUY XUẤT DỮ LIỆU THỰC TẾ ---
$stats_db = fetchOne("
    SELECT 
        (SELECT COUNT(*) FROM users WHERE role = 'student' AND deleted_at IS NULL) as total_students,
        (SELECT COUNT(*) FROM registrations WHERE status = 'approved') as assigned_students,
        (SELECT COUNT(*) FROM topics WHERE approval_status = 'pending' AND deleted_at IS NULL) as integrity_alerts,
        (SELECT COUNT(*) FROM users WHERE role = 'student' AND deleted_at IS NULL AND id NOT IN (SELECT student_id FROM registrations WHERE status IN ('pending', 'approved', 'in_progress', 'completed'))) as unassigned_count
");

$late_students = fetchAll("
    SELECT id, full_name, username as mssv, email 
    FROM users 
    WHERE role = 'student' 
    AND deleted_at IS NULL 
    AND id NOT IN (SELECT student_id FROM registrations)
    LIMIT 20
");

$real_logs = fetchAll("
    SELECT l.*, u.full_name 
    FROM audit_logs l 
    LEFT JOIN users u ON l.user_id = u.id 
    ORDER BY l.created_at DESC 
    LIMIT 6
");

$avg_progress = null;
if ($stats_db['total_students'] > 0) {
    $avg_progress = round(($stats_db['assigned_students'] / $stats_db['total_students']) * 100);
}

$page_title = 'Kiểm soát & Xử lý Ngoại lệ';
include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0 animate-entrance">
    <!-- Header -->
    <header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-medium text-rose-600 dark:text-rose-400 mb-1">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">radar</span>
                <span>Kiểm soát học vụ &amp; quản trị rủi ro</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Trung tâm kiểm soát &amp; xử lý ngoại lệ</h1>
            <p class="text-slate-500 dark:text-slate-400 mt-1 font-normal text-xs sm:text-sm mb-0">Hệ thống giám sát thực thi quy chế, phát hiện trễ hạn và xử lý rủi ro học thuật.</p>
        </div>
        <div class="flex items-center gap-3 shrink-0">
            <button type="button" onclick="sendUrgentReminders()" class="px-4 py-2 min-h-[2.5rem] bg-rose-600 hover:bg-slate-900 text-white font-medium rounded-lg flex items-center gap-2 text-xs shadow-sm transition-colors border-none cursor-pointer">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">mail</span> Nhắc nhở trễ hạn khẩn cấp
            </button>
        </div>
    </header>

    <!-- Metrics -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 sm:gap-5">
        <div class="bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col items-center justify-center text-center space-y-3">
            <div class="relative w-24 h-24">
                <svg class="w-full h-full" viewBox="0 0 36 36">
                    <path class="text-slate-100 dark:text-slate-700" stroke-width="3" stroke="currentColor" fill="none" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                    <path class="text-emerald-500" stroke-width="3" stroke-dasharray="<?= $avg_progress !== null ? (int)$avg_progress : 0 ?>, 100" stroke-linecap="round" stroke="currentColor" fill="none" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                </svg>
                <div class="absolute inset-0 flex flex-col items-center justify-center">
                    <span class="text-2xl font-semibold text-slate-900 dark:text-white leading-none tabular-nums"><?= $avg_progress !== null ? ((int)$avg_progress . '%') : 'N/A' ?></span>
                </div>
            </div>
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400 m-0"><?= $avg_progress !== null ? 'Tiến độ hoàn thành đăng ký' : 'Chưa có dữ liệu sinh viên' ?></p>
        </div>

        <div class="md:col-span-3 grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-5">
            <div class="bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 border-l-4 border-l-primary shadow-sm flex flex-col justify-between gap-4">
                <div class="w-10 h-10 rounded-lg bg-slate-100 dark:bg-slate-800 text-primary flex items-center justify-center">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">task_alt</span>
                </div>
                <div>
                    <h2 class="text-3xl font-semibold text-slate-900 dark:text-white mb-1 tabular-nums"><?= (int)$stats_db['assigned_students'] ?></h2>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400 m-0">Hồ sơ đã khớp ổn định</p>
                </div>
            </div>
            <div class="bg-white dark:bg-slate-900 p-5 rounded-xl border border-rose-200 dark:border-rose-900/40 shadow-sm flex flex-col justify-between gap-4">
                <div class="w-10 h-10 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">event_busy</span>
                </div>
                <div>
                    <h2 class="text-3xl font-semibold mb-1 text-rose-600 tabular-nums"><?= (int)$stats_db['unassigned_count'] ?></h2>
                    <p class="text-xs font-medium text-rose-600 m-0">Sinh viên chưa đăng ký</p>
                </div>
            </div>
            <div class="bg-white dark:bg-slate-900 p-5 rounded-xl border border-amber-200 dark:border-amber-900/40 shadow-sm flex flex-col justify-between gap-4">
                <div class="w-10 h-10 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">gpp_maybe</span>
                </div>
                <div>
                    <h2 class="text-3xl font-semibold mb-1 text-amber-700 tabular-nums"><?= (int)$stats_db['integrity_alerts'] ?></h2>
                    <p class="text-xs font-medium text-amber-700 m-0">Đề tài chờ thẩm định</p>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
        <!-- Danh sách SV chưa đăng ký đề tài -->
        <div class="xl:col-span-8 space-y-5">
            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between bg-slate-50/70 dark:bg-slate-800/50">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-lg bg-rose-50 text-rose-600 border border-rose-200 flex items-center justify-center"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">person_remove</span></div>
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white m-0">Danh sách sinh viên chưa đăng ký đề tài</h2>
                    </div>
                </div>
                <div class="p-4 sm:p-5">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="text-xs font-medium text-slate-500 border-b border-slate-200 dark:border-slate-800">
                                <tr>
                                    <th class="pb-3 font-medium">Sinh viên</th>
                                    <th class="pb-3 font-medium">MSSV</th>
                                    <th class="pb-3 font-medium">Email định danh</th>
                                    <th class="pb-3 text-right pr-2 font-medium">Tác vụ</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                <?php foreach ($late_students as $s): ?>
                                <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/60 transition-colors">
                                    <td class="py-3.5 font-medium text-sm text-slate-900 dark:text-white"><?= htmlE($s['full_name']) ?></td>
                                    <td class="py-3.5"><span class="text-xs font-mono font-medium text-slate-600 dark:text-slate-300 tabular-nums"><?= htmlE($s['mssv']) ?></span></td>
                                    <td class="py-3.5 text-xs text-slate-500 dark:text-slate-400"><?= htmlE($s['email']) ?></td>
                                    <td class="py-3.5 text-right pr-2">
                                        <button type="button" onclick="warnStudent(<?= (int)$s['id'] ?>, '<?= htmlE($s['full_name']) ?>')" class="px-3 py-1.5 bg-slate-900 dark:bg-slate-800 text-white rounded-lg text-xs font-medium hover:bg-rose-600 transition-colors border-none cursor-pointer">Gửi cảnh cáo</button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (count($late_students) == 0): ?>
                                <tr>
                                    <td colspan="4" class="py-12 text-center">
                                        <div class="flex flex-col items-center gap-2 text-slate-500 dark:text-slate-400">
                                            <span class="material-symbols-outlined text-4xl text-slate-400" aria-hidden="true">verified</span>
                                            <p class="text-xs font-medium m-0">Hệ thống không ghi nhận vi phạm</p>
                                        </div>
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Nhật ký Hoạt động Hệ thống -->
        <div class="xl:col-span-4 space-y-5">
            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden flex flex-col h-full">
                <div class="p-4 sm:p-5 border-b border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/50">
                    <h2 class="text-base font-semibold text-slate-900 dark:text-white flex items-center gap-2.5 m-0">
                        <span class="material-symbols-outlined text-primary text-[20px]" aria-hidden="true">history_edu</span>
                        <span>Nhật ký hệ thống</span>
                    </h2>
                </div>
                <div class="p-4 sm:p-5 space-y-4 flex-1 overflow-y-auto no-scrollbar">
                    <?php foreach ($real_logs as $log): ?>
                    <div class="flex items-start gap-3">
                        <div class="w-1 h-8 bg-slate-200 dark:bg-slate-700 rounded-md mt-0.5 shrink-0"></div>
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-slate-900 dark:text-white mb-0.5"><?= htmlE($log['action']) ?></p>
                            <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed mb-0"><?= htmlE($log['new_value'] ?? $log['old_value'] ?? '') ?></p>
                            <p class="text-[11px] text-slate-400 font-mono tabular-nums mt-1 mb-0"><?= date('H:i · d/m/Y', strtotime($log['created_at'])) ?></p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const SEC_DASH_CSRF = <?= json_encode(CsrfManager::generateToken()) ?>;
async function sendUrgentReminders() {
    const { isConfirmed } = await Swal.fire({
        title: 'Gửi nhắc nhở khẩn cấp?',
        text: "Gửi thông báo tới các sinh viên chưa đăng ký đề tài.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Xác nhận gửi',
        customClass: { popup: 'rounded-2xl p-6', confirmButton: 'rounded-lg bg-rose-600 font-medium px-4 py-2 border-none', cancelButton: 'rounded-lg font-medium px-4 py-2 border-none' }
    });

    if (isConfirmed) {
        Swal.fire({ title: 'Đang xử lý...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } });
        try {
            const body = new URLSearchParams({ action: 'log_reminders', csrf_token: SEC_DASH_CSRF });
            const res = await fetch('dashboard_sec.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-Token': SEC_DASH_CSRF },
                body
            });
            const data = await res.json();
            if (data.success) {
                Swal.fire({ title: 'Thành công', text: `Đã gửi thông báo tới ${Number(data.sent_count || 0)} sinh viên và ghi nhật ký.`, icon: 'success', customClass: { popup: 'rounded-2xl' } }).then(() => { location.reload(); });
            } else {
                Swal.fire({ title: 'Lỗi', text: data.message || 'Không thể xử lý yêu cầu.', icon: 'error' });
            }
        } catch (e) { Swal.fire({ title: 'Lỗi', text: 'Không thể kết nối máy chủ.', icon: 'error' }); }
    }
}

async function warnStudent(id, name) {
    const { isConfirmed } = await Swal.fire({
        title: 'Gửi cảnh báo cá nhân?',
        text: `Xác nhận gửi nhắc nhở đăng ký cho sinh viên: ${name}`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Gửi cảnh báo',
        customClass: { popup: 'rounded-2xl p-6', confirmButton: 'rounded-lg bg-slate-900 font-medium px-4 py-2 border-none', cancelButton: 'rounded-lg font-medium px-4 py-2 border-none' }
    });

    if (isConfirmed) {
        try {
            const body = new URLSearchParams({ action: 'warn_student', id: String(id), csrf_token: SEC_DASH_CSRF });
            const res = await fetch('dashboard_sec.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-Token': SEC_DASH_CSRF },
                body
            });
            const data = await res.json();
            if (data.success) {
                Toast.fire({ icon: 'success', title: `Đã gửi thông báo tới ${name}` });
                setTimeout(() => location.reload(), 1200);
            } else {
                Swal.fire({ title: 'Lỗi', text: data.message || 'Không thể xử lý yêu cầu.', icon: 'error' });
            }
        } catch (e) { Swal.fire({ title: 'Lỗi', text: 'Không thể xử lý yêu cầu.', icon: 'error' }); }
    }
}
</script>

<style>
    .animate-entrance { animation: entrance 0.18s cubic-bezier(0.22, 1, 0.36, 1) forwards; }
    @keyframes entrance { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
    .no-scrollbar::-webkit-scrollbar { display: none; }
</style>

<?php include '../includes/footer.php'; ?>
