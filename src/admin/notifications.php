<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/NotificationService.php';

checkRoles(['it_admin', 'admin', 'secretary']);

use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

$page_title = 'Trung tâm Thông báo & Truyền thông';

// --- ACTION HANDLER ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        setFlash('error', 'Lỗi bảo mật: Token CSRF không hợp lệ hoặc đã hết hạn.');
        redirect('notifications.php');
    }
    if (isset($_POST['send_broadcast'])) {
        try {
            $target_role = $_POST['target_role'] ?? 'all';
            $title       = trim($_POST['title']);
            $message     = trim($_POST['message']);
            $link        = trim($_POST['link'] ?? '');
            $type        = $_POST['type'] ?? 'info';
            $send_email  = isset($_POST['send_email']);

            if (empty($title) || empty($message)) throw new Exception('Tiêu đề và nội dung không được để trống.');

            // Lấy danh sách user theo role
            $sql = "SELECT id FROM users WHERE deleted_at IS NULL";
            $params = [];
            if ($target_role !== 'all') {
                $sql .= " AND role = ?";
                $params[] = $target_role;
            }
            $users = fetchAll($sql, $params);

            $count = 0;
            foreach ($users as $u) {
                NotificationService::send($u['id'], $type, $title, $message, $link, $send_email);
                $count++;
            }

            setFlash('success', "Đã phát thông báo thành công tới $count người dùng!");
            redirect('notifications.php');
        } catch (Exception $e) {
            setFlash('error', $e->getMessage());
        }
    }

    if (isset($_POST['mark_all_read'])) {
        NotificationService::markAllAsRead($_SESSION['user_id']);
        setFlash('success', 'Đã đánh dấu tất cả là đã đọc.');
        redirect('notifications.php');
    }
}

// --- DATA FETCHING ---
$allNotis = NotificationService::getAll($_SESSION['user_id'], 50);
$stats = fetchOne("
    SELECT 
        COUNT(*) as total_sent,
        SUM(CASE WHEN created_at >= CURDATE() THEN 1 ELSE 0 END) as sent_today,
        (SELECT COUNT(*) FROM users WHERE deleted_at IS NULL) as total_users
    FROM notifications
");

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-5 pb-12 min-w-0">

    <!-- Institutional Header & KPI Summary -->
    <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1">
        <div class="min-w-0">
            <div class="flex items-center gap-1.5 text-xs font-medium text-primary dark:text-blue-400 mb-1">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">campaign</span>
                <span>Hành chính học vụ · Truyền thông nội bộ</span>
            </div>
            <h1 class="text-2xl font-semibold font-headline tracking-tight text-slate-900 dark:text-white m-0">Trung tâm thông báo &amp; truyền thông</h1>
            <p class="text-slate-500 dark:text-slate-400 max-w-xl text-sm mt-1 mb-0">Phát sóng thông báo học vụ và theo dõi nhật ký gửi tới sinh viên, giảng viên và đối tác.</p>
        </div>

        <div class="grid grid-cols-2 gap-3 w-full lg:w-auto shrink-0">
            <div class="st-kpi-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 border-l-4 border-l-primary rounded-xl px-4 py-3.5 shadow-sm flex flex-col gap-1 min-w-[130px]" data-kpi-card>
                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Tổng lượt gửi</span>
                <span class="text-2xl font-semibold text-slate-900 dark:text-white leading-none font-headline tabular-nums"><?= number_format((int)($stats['total_sent'] ?? 0)) ?></span>
            </div>
            <div class="st-kpi-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl px-4 py-3.5 shadow-sm flex flex-col gap-1 min-w-[130px]" data-kpi-card>
                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Gửi hôm nay</span>
                <span class="text-2xl font-semibold text-emerald-600 dark:text-emerald-400 leading-none font-headline tabular-nums"><?= number_format((int)($stats['sent_today'] ?? 0)) ?></span>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <!-- Send Broadcast Form -->
        <div class="lg:col-span-1 space-y-5">
            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden sticky top-24">
                <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40">
                    <h2 class="text-base font-semibold text-slate-900 dark:text-white flex items-center gap-2.5 m-0">
                        <span class="w-8 h-8 rounded-lg bg-primary/10 text-primary dark:text-blue-400 flex items-center justify-center">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">send</span>
                        </span>
                        Phát thông báo
                    </h2>
                </div>
                
                <form method="POST" class="p-5 space-y-4">
                <?= CsrfManager::getFieldHtml() ?>
                    <div>
                        <label for="noti-target-role" class="text-xs font-medium text-slate-600 dark:text-slate-400 block mb-1.5">Đối tượng nhận *</label>
                        <select id="noti-target-role" name="target_role" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-sm font-medium text-slate-800 dark:text-slate-200 focus:ring-2 focus:ring-blue-500/20 focus:border-primary outline-none transition-colors">
                            <option value="all">Tất cả người dùng (<?= $stats['total_users'] ?>)</option>
                            <option value="student">Chỉ Sinh viên</option>
                            <option value="lecturer">Chỉ Giảng viên</option>
                            <option value="enterprise">Chỉ Doanh nghiệp</option>
                        </select>
                    </div>

                    <div>
                        <p class="text-xs font-medium text-slate-600 dark:text-slate-400 block mb-1.5">Phân loại &amp; mức độ</p>
                        <div class="grid grid-cols-4 gap-2" role="radiogroup" aria-label="Phân loại thông báo">
                            <label aria-label="Thông tin" class="relative cursor-pointer">
                                <input type="radio" name="type" value="info" checked aria-label="Thông tin" class="peer sr-only">
                                <div class="w-full py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-500 text-center peer-checked:bg-blue-500 peer-checked:text-white transition-colors">
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">info</span>
                                </div>
                            </label>
                            <label aria-label="Thành công" class="relative cursor-pointer">
                                <input type="radio" name="type" value="success" aria-label="Thành công" class="peer sr-only">
                                <div class="w-full py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-500 text-center peer-checked:bg-emerald-500 peer-checked:text-white transition-colors">
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">check_circle</span>
                                </div>
                            </label>
                            <label aria-label="Cảnh báo" class="relative cursor-pointer">
                                <input type="radio" name="type" value="warning" aria-label="Cảnh báo" class="peer sr-only">
                                <div class="w-full py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-500 text-center peer-checked:bg-amber-500 peer-checked:text-white transition-colors">
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">warning</span>
                                </div>
                            </label>
                            <label aria-label="Khẩn cấp / Lỗi" class="relative cursor-pointer">
                                <input type="radio" name="type" value="error" aria-label="Khẩn cấp hoặc lỗi" class="peer sr-only">
                                <div class="w-full py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-500 text-center peer-checked:bg-rose-500 peer-checked:text-white transition-colors">
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">report</span>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label for="noti-title-input" class="text-xs font-medium text-slate-600 dark:text-slate-400 block mb-1.5">Tiêu đề thông báo *</label>
                        <input id="noti-title-input" type="text" name="title" required placeholder="VD: Thông báo nghỉ lễ, Nhắc nộp bài..." class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-sm text-slate-900 dark:text-white focus:ring-2 focus:ring-blue-500/20 focus:border-primary outline-none transition-colors">
                    </div>

                    <div>
                        <label for="noti-message-input" class="text-xs font-medium text-slate-600 dark:text-slate-400 block mb-1.5">Nội dung chi tiết *</label>
                        <textarea id="noti-message-input" name="message" rows="4" required placeholder="Nội dung thông báo hiển thị tới người dùng..." class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-sm text-slate-900 dark:text-white focus:ring-2 focus:ring-blue-500/20 focus:border-primary outline-none transition-colors resize-none"></textarea>
                    </div>

                    <div>
                        <label for="noti-link-input" class="text-xs font-medium text-slate-600 dark:text-slate-400 block mb-1.5">Đường dẫn đính kèm</label>
                        <input id="noti-link-input" type="text" name="link" placeholder="VD: student/submissions.php (Tùy chọn)" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-sm text-slate-900 dark:text-white focus:ring-2 focus:ring-blue-500/20 focus:border-primary outline-none transition-colors">
                    </div>

                    <div class="flex items-center gap-2.5 p-3 bg-slate-50 dark:bg-slate-800/60 rounded-lg border border-slate-200 dark:border-slate-700">
                        <input type="checkbox" name="send_email" id="send_email" class="w-4 h-4 rounded border-slate-300 text-primary focus:ring-blue-500/20 transition-colors cursor-pointer">
                        <label for="send_email" class="text-xs font-medium text-slate-700 dark:text-slate-300 cursor-pointer select-none">Đồng thời gửi email thông báo</label>
                    </div>

                    <button type="submit" name="send_broadcast" class="w-full min-h-[44px] py-2.5 px-4 bg-primary hover:bg-blue-700 text-white rounded-lg font-medium text-sm transition-colors shadow-sm flex items-center justify-center gap-2 cursor-pointer border-0">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">podcasts</span> Gửi thông báo
                    </button>
                </form>
            </div>
        </div>

        <!-- Notification History -->
        <div class="lg:col-span-2 space-y-5">
            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden flex flex-col h-full min-h-[700px]">
                <!-- Tab Navigation -->
                <div class="px-5 pt-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/40">
                    <div class="flex items-center gap-6">
                        <button type="button" onclick="switchTab('personal')" id="tab-personal" class="pb-3 px-2 text-sm font-semibold border-0 border-b-2 border-primary text-primary dark:text-blue-400 bg-transparent transition-colors outline-none cursor-pointer">
                            Hộp thư Admin
                        </button>
                        <button type="button" onclick="switchTab('audit')" id="tab-audit" class="pb-3 px-2 text-sm font-medium border-0 border-b-2 border-transparent text-slate-500 hover:text-slate-800 dark:hover:text-white bg-transparent transition-colors outline-none cursor-pointer">
                            Nhật ký hệ thống
                        </button>
                    </div>
                </div>

                <!-- Personal Feed Content -->
                <div id="content-personal" class="flex-1 flex flex-col">
                    <div class="px-5 py-3 border-b border-slate-100 dark:border-slate-800 flex justify-between items-center bg-slate-50/30 dark:bg-slate-800/20">
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Thông báo dành riêng cho bạn</p>
                        <form method="POST">
                <?= CsrfManager::getFieldHtml() ?>
                            <button type="submit" name="mark_all_read" class="text-xs font-medium text-primary hover:underline bg-transparent border-0 outline-none p-0 cursor-pointer">
                                Đánh dấu đã đọc
                            </button>
                        </form>
                    </div>
                    
                    <div class="flex-1 overflow-y-auto no-scrollbar">
                        <?php if (empty($allNotis)): ?>
                            <div class="py-24 text-center">
                                <div class="w-14 h-14 bg-slate-100 dark:bg-slate-800 rounded-xl flex items-center justify-center mx-auto mb-3 text-slate-400">
                                    <span class="material-symbols-outlined text-[28px]" aria-hidden="true">notifications_off</span>
                                </div>
                                <p class="text-slate-500 text-sm font-medium">Hộp thư đang trống</p>
                            </div>
                        <?php else: ?>
                            <div class="divide-y divide-slate-100 dark:divide-slate-800">
                                <?php foreach ($allNotis as $n): 
                                    $typeColor = [
                                        'info'    => 'bg-blue-50 text-blue-600 border-blue-200',
                                        'success' => 'bg-emerald-50 text-emerald-600 border-emerald-200',
                                        'warning' => 'bg-amber-50 text-amber-600 border-amber-200',
                                        'error'   => 'bg-rose-50 text-rose-600 border-rose-200'
                                    ][$n['type']] ?? 'bg-slate-50 text-slate-500 border-slate-200';
                                ?>
                                    <div class="px-5 py-4 hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors flex items-start gap-4 <?= $n['is_read'] ? 'opacity-60' : '' ?>">
                                        <div class="w-10 h-10 rounded-lg <?= $typeColor ?> flex items-center justify-center border shrink-0">
                                            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">
                                                <?php 
                                                echo match($n['type']) {
                                                    'success' => 'check_circle',
                                                    'warning' => 'warning',
                                                    'error'   => 'report',
                                                    default   => 'info'
                                                };
                                                ?>
                                            </span>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <div class="flex items-center gap-2 mb-1">
                                                <h3 class="text-sm font-semibold text-slate-900 dark:text-white truncate"><?= htmlE($n['title']) ?></h3>
                                                <?php if (!$n['is_read']): ?>
                                                    <span class="w-2 h-2 rounded-full bg-primary shrink-0"></span>
                                                <?php endif; ?>
                                            </div>
                                            <p class="text-sm text-slate-600 dark:text-slate-400 leading-relaxed mb-2"><?= htmlE($n['message']) ?></p>
                                            
                                            <div class="flex items-center justify-between">
                                                <div class="flex items-center gap-4 text-xs text-slate-400 font-mono tabular-nums">
                                                    <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[15px]" aria-hidden="true">schedule</span> <?= date('d/m/Y H:i', strtotime($n['created_at'])) ?></span>
                                                    <?php if ($n['link']): ?>
                                                        <a href="<?= BASE_URL . '/' . htmlE(ltrim($n['link'], '/')) ?>" class="text-primary font-sans font-medium flex items-center gap-1 hover:underline">
                                                            <span class="material-symbols-outlined text-[15px]" aria-hidden="true">open_in_new</span> Truy cập liên kết
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Audit Log Content -->
                <div id="content-audit" class="hidden flex-1 flex flex-col">
                    <div class="px-5 py-3 border-b border-slate-100 dark:border-slate-800 bg-slate-50/30 dark:bg-slate-800/20 flex justify-between items-center">
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Nhật ký phát tán thông báo toàn hệ thống</p>
                        <button type="button" onclick="loadAuditLogs(1)" aria-label="Làm mới nhật ký phát tán thông báo" title="Làm mới" class="min-w-[44px] min-h-[44px] lg:w-9 lg:h-9 lg:min-w-0 lg:min-h-0 flex items-center justify-center rounded-lg text-slate-500 hover:text-primary hover:bg-slate-100 transition-colors bg-transparent border-0 outline-none p-0 cursor-pointer"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">refresh</span></button>
                    </div>

                    <div class="flex-1 overflow-x-auto">
                        <table class="w-full min-w-[640px] text-left border-collapse">
                            <thead class="bg-slate-50 dark:bg-slate-800/60">
                                <tr class="border-b border-slate-200 dark:border-slate-800 text-xs font-semibold text-slate-500 dark:text-slate-400">
                                    <th class="px-5 py-3">Người nhận</th>
                                    <th class="px-4 py-3">Nội dung</th>
                                    <th class="px-4 py-3">Phân loại</th>
                                    <th class="px-5 py-3 text-right">Thời gian</th>
                                </tr>
                            </thead>
                            <tbody id="audit-table-body" class="divide-y divide-slate-100 dark:divide-slate-800">
                                <!-- Loaded via AJAX -->
                            </tbody>
                        </table>
                        <div id="audit-loading" class="py-12 text-center hidden">
                            <div class="inline-block w-6 h-6 border-2 border-primary/20 border-t-primary-500 rounded-full animate-spin"></div>
                        </div>
                    </div>

                    <!-- Audit Pagination -->
                    <div id="audit-pagination" class="px-5 py-3.5 border-t border-slate-200 dark:border-slate-800 flex items-center justify-center gap-2">
                        <!-- Loaded via AJAX -->
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function switchTab(tab) {
    const pTab = document.getElementById('tab-personal');
    const aTab = document.getElementById('tab-audit');
    const pCont = document.getElementById('content-personal');
    const aCont = document.getElementById('content-audit');

    if (tab === 'personal') {
        pTab.classList.add('border-primary', 'text-primary', 'font-semibold');
        pTab.classList.remove('border-transparent', 'text-slate-500', 'font-medium');
        aTab.classList.add('border-transparent', 'text-slate-500', 'font-medium');
        aTab.classList.remove('border-primary', 'text-primary', 'font-semibold');
        pCont.classList.remove('hidden');
        aCont.classList.add('hidden');
    } else {
        aTab.classList.add('border-primary', 'text-primary', 'font-semibold');
        aTab.classList.remove('border-transparent', 'text-slate-500', 'font-medium');
        pTab.classList.add('border-transparent', 'text-slate-500', 'font-medium');
        pTab.classList.remove('border-primary', 'text-primary', 'font-semibold');
        aCont.classList.remove('hidden');
        pCont.classList.add('hidden');
        loadAuditLogs(1);
    }
}

async function loadAuditLogs(page) {
    const tbody = document.getElementById('audit-table-body');
    const loading = document.getElementById('audit-loading');
    const pagination = document.getElementById('audit-pagination');

    tbody.innerHTML = '';
    loading.classList.remove('hidden');

    try {
        const resp = await fetch(`../api/notifications_audit.php?page=${page}`);
        const result = await resp.json();
        loading.classList.add('hidden');

        if (result.success) {
            result.data.forEach(item => {
                const tr = document.createElement('tr');
                tr.className = 'hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors';
                
                const typeColors = {
                    success: 'text-emerald-700 bg-emerald-50 border border-emerald-200',
                    warning: 'text-amber-700 bg-amber-50 border border-amber-200',
                    error: 'text-rose-700 bg-rose-50 border border-rose-200',
                    info: 'text-blue-700 bg-blue-50 border border-blue-200'
                };
                const badgeClass = typeColors[item.type] || 'text-slate-600 bg-slate-100 border border-slate-200';

                tr.innerHTML = `
                    <td class="px-5 py-3.5">
                        <div class="flex flex-col">
                            <span class="text-sm font-semibold text-slate-900 dark:text-white">${escapeHtml(item.recipient_name)}</span>
                            <span class="text-xs text-slate-500">${escapeHtml(item.recipient_role)}</span>
                        </div>
                    </td>
                    <td class="px-4 py-3.5">
                        <div class="max-w-md">
                            <p class="text-sm font-medium text-slate-900 dark:text-white mb-0.5">${escapeHtml(item.title)}</p>
                            <p class="text-xs text-slate-500 line-clamp-1">${escapeHtml(item.message)}</p>
                        </div>
                    </td>
                    <td class="px-4 py-3.5">
                        <span class="inline-flex px-2.5 py-0.5 rounded-md text-xs font-medium ${badgeClass}">${escapeHtml(item.type)}</span>
                    </td>
                    <td class="px-5 py-3.5 text-right">
                        <span class="text-xs font-mono text-slate-500 tabular-nums">${escapeHtml(item.created_at)}</span>
                    </td>
                `;
                tbody.appendChild(tr);
            });

            // Pagination logic
            pagination.innerHTML = '';
            if (result.pagination.totalPages > 1) {
                for (let i = 1; i <= result.pagination.totalPages; i++) {
                    const btn = document.createElement('button');
                    btn.className = `w-8 h-8 rounded-lg text-xs font-medium transition-colors tabular-nums cursor-pointer ${i === result.pagination.currentPage ? 'bg-primary text-white border border-primary' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50'}`;
                    btn.innerText = i;
                    btn.onclick = () => loadAuditLogs(i);
                    pagination.appendChild(btn);
                }
            }
        }
    } catch (err) {
        loading.innerHTML = '<p class="text-rose-600 text-sm font-medium p-6">Lỗi khi tải dữ liệu nhật ký.</p>';
    }
}

async function deleteNoti(id) {
    if (!confirm('Xóa thông báo này?')) return;
    location.reload(); 
}
</script>

<?php include '../includes/footer.php'; ?>
