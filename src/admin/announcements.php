<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
checkRoles(['secretary', 'admin', 'it_admin', 'dean']);

require_once '../services/MailService.php';
$page_title = 'Trung tâm Tin tức & Thông báo';

use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        if (file_exists(__DIR__ . '/../includes/error_page.php')) {
            require_once __DIR__ . '/../includes/error_page.php';
            render_error_page(403, 'Lỗi bảo mật CSRF', 'Token CSRF không hợp lệ hoặc đã hết hạn. Vui lòng quay lại và thử lại.', 'announcements.php');
        }
        http_response_code(403);
        exit('Lỗi bảo mật: Token CSRF không hợp lệ hoặc đã hết hạn.');
    }

    // Add Announcement
    if (isset($_POST['add_announcement'])) {
        $title = trim((string)($_POST['title'] ?? ''));
        $content = trim((string)($_POST['content'] ?? ''));
        $category = (string)($_POST['category'] ?? 'General');
        $is_urgent = isset($_POST['is_urgent']) ? 1 : 0;
        $targetRole = (string)($_POST['target_role'] ?? 'all');
        $targetDept = trim((string)($_POST['target_department'] ?? ''));
        $targetRoundId = (int)($_POST['target_round_id'] ?? 0);

        if ($title !== '' && $content !== '') {
            $scopeTags = [];
            if ($targetRole === 'student') $scopeTags[] = 'Sinh viên';
            elseif ($targetRole === 'lecturer') $scopeTags[] = 'Giảng viên';
            if ($targetDept !== '') $scopeTags[] = $targetDept;
            if ($targetRoundId > 0) $scopeTags[] = 'Đợt #' . $targetRoundId;
            $scopePrefix = !empty($scopeTags) ? ('[' . implode(' • ', $scopeTags) . '] ') : '';

            $final_title = ($is_urgent ? "[KHẨN] " : "") . "[$category] " . $scopePrefix . $title;
            execute("INSERT INTO announcements (title, content) VALUES (?, ?)", [$final_title, $content]);

            $notiType = $is_urgent ? 'warning' : 'info';
            $shortMsg = mb_substr(strip_tags($content), 0, 100) . '...';

            $userConds = ["account_status = 'active'", "deleted_at IS NULL"];
            $userParams = [];
            if ($targetRole === 'student') {
                $userConds[] = "role = 'student'";
            } elseif ($targetRole === 'lecturer') {
                $userConds[] = "role = 'lecturer'";
            } else {
                $userConds[] = "role IN ('student', 'lecturer')";
            }
            if ($targetDept !== '') {
                $userConds[] = "department = ?";
                $userParams[] = $targetDept;
            }
            if ($targetRoundId > 0) {
                $userConds[] = "(EXISTS (SELECT 1 FROM registrations r WHERE r.student_id = users.id AND r.round_id = ?) OR EXISTS (SELECT 1 FROM registrations r WHERE r.lecturer_id = users.id AND r.round_id = ?))";
                $userParams[] = $targetRoundId;
                $userParams[] = $targetRoundId;
            }
            $userWhereSql = implode(' AND ', $userConds);

            execute(
                "INSERT INTO notifications (user_id, title, message, link, type, is_read)
                 SELECT id, ?, ?, CONCAT(role, '/dashboard.php'), ?, 0
                 FROM users WHERE {$userWhereSql}",
                array_merge(["📣 Tin mới: $title", $shortMsg, $notiType], $userParams)
            );

            if (isset($_POST['send_email'])) {
                $users = fetchAll("SELECT email FROM users WHERE {$userWhereSql}", $userParams);
                $mailSubject = "📣 [CTUT] " . ($is_urgent ? "KHẨN: " : "") . $title;
                $emailBody = "<p><strong>" . htmlE($title) . "</strong></p><p>" . nl2br(htmlE($content)) . "</p><br><a href='" . htmlE(BASE_URL) . "'>Xem chi tiết</a>";
                foreach ($users as $user) { if (!empty($user['email'])) MailService::queue($user['email'], $mailSubject, $emailBody); }
                setFlash('success', 'Thông báo đã được gửi đúng phạm vi qua hệ thống và email.');
            } else {
                setFlash('success', 'Thông báo đã được phát hành đúng phạm vi đối tượng.');
            }
            redirect('announcements.php');
        }
    }

    // Soft-delete Announcement (POST + CSRF only)
    if (isset($_POST['delete_announcement']) && isset($_POST['delete_id'])) {
        $id = decodeId((string)$_POST['delete_id']);
        if ($id) {
            execute("UPDATE announcements SET deleted_at = CURRENT_TIMESTAMP WHERE id = ?", [$id]);
            setFlash('warning', 'Đã gỡ thông báo.');
        }
        redirect('announcements.php');
    }
}

$announcements = fetchAll("SELECT * FROM announcements WHERE deleted_at IS NULL ORDER BY created_at DESC");
$rounds = fetchAll("SELECT id, semester, academic_year FROM registration_rounds ORDER BY id DESC");
$departments = fetchAll("SELECT DISTINCT department FROM users WHERE department IS NOT NULL AND TRIM(department) <> '' ORDER BY department ASC");
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0 animate-entrance">
    <!-- Header -->
    <header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-medium text-primary dark:text-blue-400 mb-1.5">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">campaign</span>
                <span>Trung tâm truyền thông học vụ</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Tin tức &amp; Thông báo</h1>
            <p class="text-slate-500 dark:text-slate-400 mt-1 font-normal text-xs sm:text-sm max-w-2xl mb-0">Phát hành các hướng dẫn, lịch trình và tin tức quan trọng đến toàn bộ Khoa.</p>
        </div>
        <button type="button" onclick="document.getElementById('addModal').classList.remove('hidden')" class="min-h-[44px] px-4 py-2 bg-slate-900 dark:bg-primary-600 text-white font-medium rounded-lg shadow-sm hover:bg-primary transition-colors flex items-center gap-2 text-xs cursor-pointer border-none">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add_comment</span>
            Đăng tin mới
        </button>
    </header>

    <!-- News Feed -->
    <div class="grid grid-cols-1 gap-4">
        <?php if (empty($announcements)): ?>
            <div class="py-14 flex flex-col items-center justify-center bg-white rounded-xl border border-dashed border-slate-200 shadow-sm">
                <div class="w-12 h-12 bg-slate-50 text-slate-400 rounded-lg border border-slate-200 flex items-center justify-center mb-3">
                    <span class="material-symbols-outlined text-2xl" aria-hidden="true">drafts</span>
                </div>
                <p class="text-slate-600 font-medium text-sm mb-0">Bảng tin đang trống</p>
            </div>
        <?php else: ?>
            <?php foreach ($announcements as $idx => $a): 
                $isUrgent = str_contains($a['title'], '[KHẨN]');
                preg_match('/\[(.*?)\]/', $a['title'], $matches, 0, $isUrgent ? 7 : 0);
                $category = $matches[1] ?? 'General';
                $cleanTitle = trim(preg_replace('/\[.*?\]/', '', $a['title']));
            ?>
                <article class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden flex flex-col md:flex-row">
                    <div class="w-1.5 <?= $isUrgent ? 'bg-rose-500' : 'bg-primary' ?> shrink-0"></div>
                    <div class="p-5 sm:p-6 flex-1 flex flex-col lg:flex-row gap-5">
                        <div class="flex-1 space-y-2.5 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-md bg-slate-100 text-slate-700 text-xs font-medium border border-slate-200"><?= htmlE($category) ?></span>
                                <?php if($isUrgent): ?>
                                    <span class="px-2.5 py-0.5 rounded-md bg-rose-50 text-rose-700 text-xs font-medium border border-rose-200">Khẩn cấp</span>
                                <?php endif; ?>
                                <span class="text-xs font-mono text-slate-500 ml-auto tabular-nums"><?= date('d/m/Y · H:i', strtotime($a['created_at'])) ?></span>
                            </div>
                            <h2 class="text-lg sm:text-xl font-semibold text-slate-900 dark:text-white font-headline leading-snug m-0"><?= htmlE($cleanTitle) ?></h2>
                            <div class="text-slate-600 dark:text-slate-300 text-sm font-normal leading-relaxed whitespace-pre-line">
                                <?= htmlE($a['content']) ?>
                            </div>
                        </div>
                        <div class="shrink-0 flex flex-row lg:flex-col justify-end lg:justify-start items-center border-t lg:border-t-0 lg:border-l border-slate-100 dark:border-slate-800 pt-3 lg:pt-0 md:pl-4">
                            <form method="POST" onsubmit="return confirm('Bạn có chắc muốn gỡ thông báo này?')" class="m-0">
                                <?= CsrfManager::getFieldHtml() ?>
                                <input type="hidden" name="delete_announcement" value="1">
                                <input type="hidden" name="delete_id" value="<?= htmlE(encodeId($a['id'])) ?>">
                                <button type="submit" aria-label="Gỡ thông báo: <?= htmlE($cleanTitle) ?>" class="w-10 h-10 rounded-lg bg-slate-50 border border-slate-200 text-slate-500 hover:text-rose-600 hover:bg-rose-50 hover:border-rose-200 transition-colors flex items-center justify-center cursor-pointer" title="Gỡ thông báo">
                                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">delete_sweep</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Modal -->
<div id="addModal" class="hidden fixed inset-0 z-[100] bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <form method="POST" class="bg-white rounded-2xl w-full max-w-3xl overflow-hidden flex flex-col shadow-md border border-slate-200">
        <?= CsrfManager::getFieldHtml() ?>
        <input type="hidden" name="add_announcement" value="1">
        <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex justify-between items-center">
            <h2 class="text-lg font-semibold text-slate-900 font-headline flex items-center gap-2.5 m-0">
                <span class="material-symbols-outlined text-primary text-xl" aria-hidden="true">edit_note</span>
                Soạn thảo thông báo
            </h2>
            <button type="button" onclick="document.getElementById('addModal').classList.add('hidden')" aria-label="Đóng hộp thoại soạn thông báo" class="w-9 h-9 rounded-lg hover:bg-white border border-transparent hover:border-slate-200 transition-colors text-slate-500 flex items-center justify-center cursor-pointer"><span class="material-symbols-outlined" aria-hidden="true">close</span></button>
        </div>
        <div class="p-5 sm:p-6 space-y-5 max-h-[75vh] overflow-y-auto custom-scrollbar">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="md:col-span-2">
                    <label for="ann-title-input" class="block text-xs font-medium text-slate-700 mb-1.5">Tiêu đề bản tin</label>
                    <input id="ann-title-input" type="text" name="title" required class="w-full bg-white border border-slate-200 rounded-lg px-3.5 py-2.5 text-sm font-medium outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary transition-colors" placeholder="Nhập tiêu đề ngắn gọn, rõ ràng...">
                </div>
                <div>
                    <label for="ann-category-select" class="block text-xs font-medium text-slate-700 mb-1.5">Chuyên mục</label>
                    <select id="ann-category-select" name="category" class="w-full bg-white border border-slate-200 rounded-lg px-3.5 py-2.5 text-sm font-medium outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary transition-colors">
                        <option value="General">Chung</option>
                        <option value="Academic">Học vụ</option>
                        <option value="Exam">Lịch thi/Bảo vệ</option>
                        <option value="System">Hệ thống</option>
                        <option value="Urgent">Khẩn cấp</option>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label for="ann-target-role" class="block text-xs font-medium text-slate-700 mb-1.5">Đối tượng nhận tin</label>
                    <select id="ann-target-role" name="target_role" class="w-full bg-white border border-slate-200 rounded-lg px-3 py-2.5 text-xs font-medium outline-none focus:border-primary">
                        <option value="all">Tất cả (Sinh viên &amp; Giảng viên)</option>
                        <option value="student">Chỉ Sinh viên</option>
                        <option value="lecturer">Chỉ Giảng viên</option>
                    </select>
                </div>
                <div>
                    <label for="ann-target-dept" class="block text-xs font-medium text-slate-700 mb-1.5">Khoa / Đơn vị</label>
                    <select id="ann-target-dept" name="target_department" class="w-full bg-white border border-slate-200 rounded-lg px-3 py-2.5 text-xs font-medium outline-none focus:border-primary">
                        <option value="">Toàn trường</option>
                        <?php foreach ($departments as $dept): ?>
                            <option value="<?= htmlE($dept['department']) ?>"><?= htmlE($dept['department']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="ann-target-round" class="block text-xs font-medium text-slate-700 mb-1.5">Phạm vi đợt</label>
                    <select id="ann-target-round" name="target_round_id" class="w-full bg-white border border-slate-200 rounded-lg px-3 py-2.5 text-xs font-medium outline-none focus:border-primary">
                        <option value="0">Tất cả các đợt</option>
                        <?php foreach ($rounds as $rnd): ?>
                            <option value="<?= (int)$rnd['id'] ?>">Đợt #<?= (int)$rnd['id'] ?> (HK<?= htmlE($rnd['semester']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div>
                <label for="ann-content-input" class="block text-xs font-medium text-slate-700 mb-1.5">Nội dung chi tiết</label>
                <textarea id="ann-content-input" name="content" rows="6" required class="w-full bg-white border border-slate-200 rounded-lg px-4 py-3 text-sm font-normal outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary transition-colors resize-none" placeholder="Viết thông điệp bạn muốn truyền tải..."></textarea>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <label for="ann-is-urgent" class="flex items-center gap-3.5 p-4 bg-slate-50 rounded-xl border border-slate-200 cursor-pointer hover:bg-white transition-colors group">
                    <div class="relative flex items-center justify-center shrink-0">
                        <input id="ann-is-urgent" type="checkbox" name="is_urgent" class="peer sr-only">
                        <div class="w-6 h-6 bg-white border-2 border-slate-300 rounded-md peer-checked:bg-rose-500 peer-checked:border-rose-500 transition-colors"></div>
                        <span class="material-symbols-outlined absolute text-white text-[16px] opacity-0 peer-checked:opacity-100 transition-opacity font-semibold" aria-hidden="true">priority_high</span>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-slate-900 group-hover:text-rose-600 transition-colors mb-0.5">Đánh dấu khẩn cấp</p>
                        <p class="text-xs font-normal text-slate-500 mb-0">Hiển thị cảnh báo nổi bật trên Dashboard sinh viên</p>
                    </div>
                </label>
                <label for="ann-send-email" class="flex items-center gap-3.5 p-4 bg-slate-50 rounded-xl border border-slate-200 cursor-pointer hover:bg-white transition-colors group">
                    <div class="relative flex items-center justify-center shrink-0">
                        <input id="ann-send-email" type="checkbox" name="send_email" class="peer sr-only" checked>
                        <div class="w-6 h-6 bg-white border-2 border-slate-300 rounded-md peer-checked:bg-primary peer-checked:border-primary transition-colors"></div>
                        <span class="material-symbols-outlined absolute text-white text-[16px] opacity-0 peer-checked:opacity-100 transition-opacity font-semibold" aria-hidden="true">mail</span>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-slate-900 group-hover:text-primary transition-colors mb-0.5">Gửi email thông báo</p>
                        <p class="text-xs font-normal text-slate-500 mb-0">Gửi bản sao trực tiếp đến hòm thư SV/GV</p>
                    </div>
                </label>
            </div>
        </div>
        <div class="px-6 py-4 border-t border-slate-200 bg-slate-50 flex justify-end gap-3">
            <button type="button" onclick="document.getElementById('addModal').classList.add('hidden')" class="min-h-[44px] px-4 py-2 rounded-lg border border-slate-200 bg-white text-slate-700 font-medium text-xs hover:bg-slate-50 cursor-pointer transition-colors">Hủy bỏ</button>
            <button type="submit" name="add_announcement" value="1" class="min-h-[44px] px-5 py-2 bg-slate-900 hover:bg-primary text-white rounded-lg font-medium text-xs shadow-sm transition-colors flex items-center justify-center gap-2 cursor-pointer">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">send</span> Phát hành thông báo
            </button>
        </div>
    </form>
</div>

<style>
    .animate-entrance { animation: entrance 0.18s cubic-bezier(0.22, 1, 0.36, 1) forwards; }
    @keyframes entrance { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
    .custom-scrollbar::-webkit-scrollbar { width: 4px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
</style>

<?php include '../includes/footer.php'; ?>
