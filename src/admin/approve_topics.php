<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/AiService.php';
require_once '../services/DataRedactionService.php';
checkRoles(['dean', 'admin', 'it_admin', 'secretary']);

use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

$page_title = 'Trung tâm Phê duyệt - Administrator';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        setFlash('error', 'Lỗi bảo mật: Token CSRF không hợp lệ hoặc đã hết hạn.');
        redirect('approve_topics.php');
    }
}

// --- XỬ LÝ DUYỆT ĐỀ TÀI (Tab 1) ---
if (isset($_POST['action']) && isset($_POST['topic_id'])) {
    $topic_id = (int)$_POST['topic_id'];
    $student_id = (int)$_POST['student_id'];
    $lecturer_id = (int)$_POST['lecturer_id'];

    if ($_POST['action'] === 'approve') {
        $approveResult = \SmartThesis\Modules\Topics\Presentation\TopicBridge::approveTopic(
            $topic_id,
            currentUser(),
            $student_id,
            $lecturer_id
        );

        if ($approveResult->isSuccess()) {
            $topic_info = fetchOne("SELECT title, description FROM topics WHERE id = ?", [$topic_id]);
            
            // Generate embedding for AI matching later
            try {
                AiExternalProcessingPolicy::requireAllowed('topic_embedding');
                $ai = new AiService();
                $context = $topic_info['title'] . ". " . $topic_info['description'];
                $redactor = new DataRedactionService();
                $safeContext = $redactor->redact($context);
                $vector = $ai->getEmbedding($safeContext);
                if ($vector) {
                    execute("UPDATE topics SET description_vector = ? WHERE id = ?", [json_encode($vector), $topic_id]);
                }
            } catch (Exception $e) {
                error_log("AI Embedding error: " . $e->getMessage());
            }

            require_once '../services/NotificationService.php';
            NotificationService::send($student_id, 'success', '🎉 Chúc mừng: Đề tài đã được duyệt!', "Ý tưởng '{$topic_info['title']}' đã được thông qua. Đơn đã gửi đến giảng viên hướng dẫn.", 'student/my-registration.php', true);
            NotificationService::send($lecturer_id, 'info', '📬 Đơn đăng ký mới', "Có sinh viên vừa đăng ký đề tài '{$topic_info['title']}' do bạn hướng dẫn.", 'lecturer/registrations.php', true);
            setFlash('success', 'Đã phê duyệt đề tài ý tưởng thành công!');
        } else {
            setFlash('error', $approveResult->getError());
        }
    } else {
        $reason = trim($_POST['rejection_reason'] ?? '');
        $rejectResult = \SmartThesis\Modules\Topics\Presentation\TopicBridge::rejectTopic(
            $topic_id,
            $reason,
            currentUser()
        );

        if ($rejectResult->isSuccess()) {
            require_once '../services/NotificationService.php';
            $topic_info = fetchOne("SELECT title FROM topics WHERE id = ?", [$topic_id]);
            NotificationService::send($student_id, 'error', '⚠️ Đề tài bị từ chối', "Đề tài '{$topic_info['title']}' không được phê duyệt. Lý do: $reason", 'student/propose_topic.php', true);
            setFlash('success', 'Đã từ chối ý tưởng của sinh viên.');
        } else {
            setFlash('error', $rejectResult->getError());
        }
    }
    redirect('approve_topics.php?tab=topics');
}

// --- XỬ LÝ DUYỆT ĐĂNG KÝ (Tab 2) ---
if (isset($_POST['reg_action']) && isset($_POST['reg_id'])) {
    $reg_id = (int)$_POST['reg_id'];
    $admin_id = currentUser();
    if ($_POST['reg_action'] === 'approve') {
        $regResult = \SmartThesis\Modules\Registration\Presentation\RegistrationBridge::approveRegistration($reg_id, $admin_id, true);
        if ($regResult->isSuccess()) {
            AuditService::log('APPROVE_REGISTRATION', 'registrations', $reg_id, 'pending', 'approved');
            setFlash('success', 'Đã phê duyệt đơn đăng ký đề tài!');
        } else {
            setFlash('error', $regResult->getError());
        }
    } else {
        $reason = trim($_POST['reason'] ?? 'Quản trị viên từ chối đơn đăng ký.');
        if ($reason === '') {
            $reason = 'Quản trị viên từ chối đơn đăng ký.';
        }
        $regResult = \SmartThesis\Modules\Registration\Presentation\RegistrationBridge::rejectRegistration($reg_id, $admin_id, $reason, true);
        if ($regResult->isSuccess()) {
            AuditService::log('REJECT_REGISTRATION', 'registrations', $reg_id, 'pending', 'rejected');
            setFlash('warning', 'Đã từ chối đơn đăng ký.');
        } else {
            setFlash('error', $regResult->getError());
        }
    }
    redirect('approve_topics.php?tab=registrations');
}

// Data fetching
$pending_topics = fetchAll("
    SELECT t.*, s.full_name as student_name, s.username as student_code, l.full_name as lecturer_name 
    FROM topics t
    LEFT JOIN users s ON t.creator_id = s.id
    LEFT JOIN users l ON t.lecturer_id = l.id
    WHERE t.approval_status = 'pending' AND t.source = 'student' AND t.deleted_at IS NULL
    ORDER BY t.created_at ASC
");

$pending_registrations = fetchAll("
    SELECT r.id, r.registration_date, r.status, s.full_name as student_name, s.username as student_code, 
           l.full_name as lecturer_name, t.title as topic_title
    FROM registrations r
    JOIN users s ON r.student_id = s.id
    JOIN users l ON r.lecturer_id = l.id
    JOIN topics t ON r.topic_id = t.id
    WHERE r.status = 'pending'
    ORDER BY r.registration_date ASC
");

$active_tab = $_GET['tab'] ?? 'topics';
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0 animate-entrance">
    <!-- Header Section -->
    <header class="flex flex-col md:flex-row md:items-center justify-between gap-4 pt-1">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-medium text-primary dark:text-blue-400 mb-1">
                <span class="material-symbols-outlined text-[16px]">verified_user</span>
                <span>Trung tâm phê duyệt đề tài &amp; đăng ký</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Trung tâm phê duyệt</h1>
            <p class="text-slate-500 dark:text-slate-400 mt-1 font-normal text-xs sm:text-sm mb-0">Hệ thống quản lý tập trung các đề xuất ý tưởng từ sinh viên và đơn đăng ký đề tài chính thức.</p>
        </div>
        <div class="flex gap-3 shrink-0">
            <div class="st-kpi-card bg-slate-900 text-white px-4 py-3 rounded-xl border border-slate-800 shadow-sm flex-row items-center gap-3" data-kpi-card>
                <div class="w-9 h-9 rounded-lg bg-white/10 text-blue-300 flex items-center justify-center">
                    <span class="material-symbols-outlined text-[18px]">pending_actions</span>
                </div>
                <div>
                    <div class="text-xs font-medium text-slate-400 leading-none mb-1">Chờ xử lý</div>
                    <div class="text-xl font-semibold font-headline text-white leading-none tabular-nums"><?= count($pending_topics) + count($pending_registrations) ?></div>
                </div>
            </div>
        </div>
    </header>

    <!-- Tab Navigation -->
    <div class="sticky top-[4.75rem] lg:top-[5.25rem] z-20 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-1 rounded-lg shadow-sm w-fit max-w-full">
        <div class="flex items-center gap-1 flex-wrap">
            <a href="?tab=topics" class="flex items-center gap-2 px-3.5 py-2 rounded-lg text-xs transition-colors no-underline <?= $active_tab == 'topics' ? 'bg-primary text-white font-semibold shadow-sm' : 'text-slate-600 dark:text-slate-300 font-medium hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900' ?>">
                <span class="material-symbols-outlined text-[16px]">lightbulb</span>
                <span>Ý tưởng mới</span>
                <span class="<?= $active_tab == 'topics' ? 'bg-white/20 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300' ?> px-2 py-0.5 rounded-md text-xs font-medium tabular-nums ml-0.5"><?= count($pending_topics) ?></span>
            </a>
            <a href="?tab=registrations" class="flex items-center gap-2 px-3.5 py-2 rounded-lg text-xs transition-colors no-underline <?= $active_tab == 'registrations' ? 'bg-primary text-white font-semibold shadow-sm' : 'text-slate-600 dark:text-slate-300 font-medium hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900' ?>">
                <span class="material-symbols-outlined text-[16px]">how_to_reg</span>
                <span>Đơn đăng ký</span>
                <span class="<?= $active_tab == 'registrations' ? 'bg-white/20 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300' ?> px-2 py-0.5 rounded-md text-xs font-medium tabular-nums ml-0.5"><?= count($pending_registrations) ?></span>
            </a>
        </div>
    </div>

    <!-- Tab Content: Topic Proposals -->
    <?php if ($active_tab == 'topics'): ?>
        <?php if (empty($pending_topics)): ?>
            <div class="bg-white dark:bg-slate-900 rounded-xl p-10 sm:p-12 shadow-sm border border-slate-200 dark:border-slate-800 text-center">
                <div class="w-14 h-14 rounded-xl bg-slate-100 dark:bg-slate-800 mx-auto mb-4 flex items-center justify-center">
                    <span class="material-symbols-outlined text-slate-400 text-3xl">inbox_customize</span>
                </div>
                <h2 class="text-lg font-semibold text-slate-900 dark:text-white mb-1">Hộp thư trống</h2>
                <p class="text-xs sm:text-sm text-slate-500 font-normal max-w-md mx-auto mb-0">Tất cả đề xuất ý tưởng từ sinh viên đã được phê duyệt hoặc phản hồi.</p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 gap-5">
                <?php foreach ($pending_topics as $index => $t): ?>
                    <div class="bg-white dark:bg-slate-900 rounded-xl p-5 sm:p-6 border border-slate-200 dark:border-slate-800 shadow-sm relative overflow-hidden">
                        <div class="flex flex-col lg:flex-row gap-6">
                            <!-- Left: Student Info -->
                            <div class="lg:w-1/4 space-y-4">
                                <div>
                                    <span class="px-2.5 py-1 bg-blue-50 text-primary rounded-md text-xs font-medium font-mono border border-blue-200 inline-block mb-3"><?= htmlE(strtoupper($t['type'] ?? 'PROJECT')) ?></span>
                                    <div class="flex items-center gap-3">
                                        <div class="w-11 h-11 rounded-lg bg-slate-900 text-white flex items-center justify-center font-semibold text-base shrink-0">
                                            <?= htmlE(strtoupper(substr($t['student_name'], 0, 1))) ?>
                                        </div>
                                        <div class="min-w-0">
                                            <h2 class="text-base font-semibold text-slate-900 dark:text-white leading-tight m-0 truncate"><?= htmlE($t['student_name']) ?></h2>
                                            <p class="text-xs font-mono text-slate-500 mt-0.5 mb-0"><?= htmlE($t['student_code']) ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="p-3.5 bg-slate-50 dark:bg-slate-800/60 rounded-lg border border-slate-200/80 dark:border-slate-800">
                                    <div class="text-xs font-medium text-slate-500 mb-1.5 leading-none">Giảng viên mong muốn</div>
                                    <div class="flex items-center gap-2">
                                        <div class="w-7 h-7 rounded-lg bg-white dark:bg-slate-900 flex items-center justify-center text-primary border border-slate-200 dark:border-slate-700">
                                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">school</span>
                                        </div>
                                        <span class="text-xs font-semibold text-slate-800 dark:text-slate-200"><?= htmlE($t['lecturer_name'] ?? 'Tự do') ?></span>
                                    </div>
                                </div>
                                <div>
                                    <button type="button" onclick="analyzeWithAI(<?= (int)$t['id'] ?>)" class="w-full min-h-[2.5rem] flex items-center justify-center gap-2 px-4 py-2 bg-slate-900 dark:bg-slate-800 text-white rounded-lg font-medium text-xs hover:bg-primary transition-colors border-none cursor-pointer">
                                        <span class="material-symbols-outlined text-[17px]" aria-hidden="true">bolt</span>
                                        <span>Gemini AI Insight</span>
                                    </button>
                                </div>
                            </div>

                            <!-- Middle: Content -->
                            <div class="flex-1 min-w-0">
                                <h3 class="text-lg sm:text-xl font-semibold text-slate-900 dark:text-white mb-3 leading-snug"><?= htmlE($t['title']) ?></h3>
                                <div class="text-slate-600 dark:text-slate-300 text-sm leading-relaxed font-normal bg-slate-50 dark:bg-slate-800/50 p-4 rounded-xl border border-slate-200 dark:border-slate-800 border-l-4 border-l-primary">
                                    <?= nl2br(htmlE($t['description'])) ?>
                                </div>
                                <div id="ai-insight-<?= $t['id'] ?>" class="hidden mt-4 p-4 sm:p-5 bg-blue-50/60 dark:bg-slate-800 border border-blue-200 dark:border-slate-700 rounded-xl">
                                    <!-- AI Response -->
                                </div>
                            </div>

                            <!-- Right: Actions -->
                            <div class="lg:w-1/4 lg:border-l border-slate-200 dark:border-slate-800 md:pl-4 flex flex-col justify-center">
                                <form method="POST" class="space-y-4">
                                    <?= CsrfManager::getFieldHtml() ?>
                                    <input type="hidden" name="topic_id" value="<?= $t['id'] ?>">
                                    <input type="hidden" name="student_id" value="<?= $t['creator_id'] ?>">
                                    <input type="hidden" name="lecturer_id" value="<?= $t['lecturer_id'] ?>">
                                    
                                    <div>
                                        <label for="reject-reason-<?= (int)$t['id'] ?>" class="text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5 block">Phản hồi nếu từ chối</label>
                                        <textarea id="reject-reason-<?= (int)$t['id'] ?>" name="rejection_reason" rows="3" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2 text-xs font-normal focus:ring-2 focus:ring-blue-500/20 focus:border-primary outline-none transition-colors placeholder:text-slate-400" placeholder="Lý do không duyệt ý tưởng này..."></textarea>
                                    </div>

                                    <div class="flex gap-2.5">
                                        <button type="submit" name="action" value="reject" class="flex-1 min-h-[2.5rem] px-3.5 py-2 bg-rose-50 text-rose-700 font-medium text-xs rounded-lg border border-rose-200 hover:bg-rose-600 hover:text-white transition-colors cursor-pointer">Từ chối</button>
                                        <button type="submit" name="action" value="approve" class="flex-[1.4] min-h-[2.5rem] px-4 py-2 bg-primary text-white font-medium text-xs rounded-lg shadow-sm hover:bg-blue-700 transition-colors border-none cursor-pointer">Duyệt ngay</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    <!-- Tab Content: Registrations -->
    <?php elseif ($active_tab == 'registrations'): ?>
        <?php if (empty($pending_registrations)): ?>
            <div class="bg-white dark:bg-slate-900 rounded-xl p-10 sm:p-12 shadow-sm border border-slate-200 dark:border-slate-800 text-center">
                <div class="w-14 h-14 rounded-xl bg-emerald-50 mx-auto mb-4 flex items-center justify-center">
                    <span class="material-symbols-outlined text-emerald-600 text-3xl">verified</span>
                </div>
                <h2 class="text-lg font-semibold text-slate-900 dark:text-white mb-1">Đã hoàn tất</h2>
                <p class="text-xs sm:text-sm text-slate-500 font-normal max-w-md mx-auto mb-0">Tất cả đơn đăng ký đề tài đã được xử lý xong.</p>
            </div>
        <?php else: ?>
            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[680px] text-left border-collapse">
                        <thead class="bg-slate-50 dark:bg-slate-800/60">
                            <tr class="text-slate-500 text-xs font-medium border-b border-slate-200 dark:border-slate-800">
                                <th class="py-3.5 pl-5 pr-4 font-medium">Thông tin sinh viên</th>
                                <th class="py-3.5 px-4 font-medium">Đề tài đề xuất</th>
                                <th class="py-3.5 px-4 font-medium">Giảng viên hướng dẫn</th>
                                <th class="py-3.5 px-4 font-medium">Ngày đăng ký</th>
                                <th class="py-3.5 pr-5 pl-4 text-right font-medium">Quyết định</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <?php foreach ($pending_registrations as $r): ?>
                                <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-colors">
                                    <td class="py-3.5 pl-5 pr-4">
                                        <div class="flex items-center gap-3">
                                            <div class="w-9 h-9 rounded-lg bg-slate-900 text-white flex items-center justify-center font-semibold text-xs shrink-0">
                                                <?= htmlE(strtoupper(substr($r['student_name'], 0, 1))) ?>
                                            </div>
                                            <div>
                                                <div class="font-semibold text-slate-900 dark:text-white text-sm"><?= htmlE($r['student_name']) ?></div>
                                                <div class="text-xs text-slate-500 font-mono tabular-nums"><?= htmlE($r['student_code']) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4 max-w-[350px]">
                                        <div class="text-sm font-medium text-slate-800 dark:text-slate-200 line-clamp-1"><?= htmlE($r['topic_title']) ?></div>
                                        <div class="text-xs text-slate-400 mt-0.5">Đăng ký chính thức</div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="flex items-center gap-2.5">
                                            <div class="w-7 h-7 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-slate-500">
                                                <span class="material-symbols-outlined text-[16px]">person</span>
                                            </div>
                                            <span class="text-xs font-medium text-slate-800 dark:text-slate-200"><?= htmlE($r['lecturer_name']) ?></span>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4 text-xs font-mono text-slate-500 tabular-nums"><?= date('d/m/Y', strtotime($r['registration_date'])) ?></td>
                                    <td class="py-3.5 pr-5 pl-4 text-right">
                                        <form method="POST" class="flex gap-2 justify-end">
                                            <?= CsrfManager::getFieldHtml() ?>
                                            <input type="hidden" name="reg_id" value="<?= $r['id'] ?>">
                                            <button type="submit" name="reg_action" value="reject" aria-label="Từ chối đăng ký của <?= htmlE($r['student_name']) ?>" class="w-9 h-9 rounded-lg bg-rose-50 text-rose-600 border border-rose-200 flex items-center justify-center hover:bg-rose-600 hover:text-white transition-colors cursor-pointer" title="Từ chối">
                                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">close</span>
                                            </button>
                                            <button type="submit" name="reg_action" value="approve" aria-label="Phê duyệt đăng ký của <?= htmlE($r['student_name']) ?>" class="w-9 h-9 rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-200 flex items-center justify-center hover:bg-emerald-600 hover:text-white transition-colors cursor-pointer" title="Phê duyệt">
                                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">done_all</span>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<!-- Side Drawer for Detailed Review -->
<div id="reviewOverlay" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-[140] hidden opacity-0 transition-opacity duration-300" onclick="closeReviewDrawer()"></div>
<div id="reviewDrawer" class="fixed inset-y-0 right-0 w-full max-w-full sm:max-w-xl bg-white dark:bg-slate-900 shadow-lg z-[150] translate-x-full transition-transform duration-300 border-l border-slate-200 dark:border-slate-800 flex flex-col">
    <div class="p-5 sm:p-6 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
        <h2 class="text-lg font-semibold text-slate-900 dark:text-white font-headline m-0">Chi tiết đề xuất</h2>
        <button type="button" onclick="closeReviewDrawer()" aria-label="Đóng chi tiết đề xuất" class="w-9 h-9 flex items-center justify-center bg-slate-100 dark:bg-slate-800 text-slate-600 rounded-lg hover:bg-slate-200 transition-colors border-none cursor-pointer">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
        </button>
    </div>
    <div id="drawerContent" class="flex-1 overflow-y-auto p-6">
        <!-- Content dynamic -->
    </div>
</div>

<script>
    async function analyzeWithAI(topicId) {
        const insightBox = document.getElementById(`ai-insight-${topicId}`);
        insightBox.classList.remove('hidden');
        insightBox.innerHTML = `
            <div class="flex items-center gap-3 text-primary font-medium text-xs">
                <div class="w-5 h-5 border-2 border-primary border-t-transparent rounded-full animate-spin"></div>
                Đang phân tích ý tưởng bằng Gemini AI...
            </div>
        `;

        try {
            const fd = new FormData();
            fd.append('csrf_token', <?= json_encode(CsrfManager::generateToken()) ?>);
            fd.append('topic_id', topicId);
            const res = await fetch('../api/admin/analyze_topic.php', { method: 'POST', body: fd });
            const data = await res.json();

            if (data.success) {
                const rawEscaped = escapeHtml(data.analysis).replace(/\n/g, '<br>');
                const formattedInsight = rawEscaped
                    .replace(/(?:^|<br>)\s*#{1,6}\s+([^<]+)/g, '<div class="font-semibold text-slate-900 text-xs mt-3 mb-1">$1</div>')
                    .replace(/\*\*([\s\S]*?)\*\*/g, '<strong class="text-slate-900">$1</strong>')
                    .replace(/(?:^|<br>)\s*[*-]\s+/g, '<br>• ')
                    .replace(/^(<br>\s*)+/, '');
                insightBox.innerHTML = `
                    <div class="flex items-center gap-2.5 mb-3 text-primary">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">auto_awesome</span>
                        <h3 class="font-semibold text-xs m-0">Gemini AI Insights (Chỉ mang tính tham khảo)</h3>
                    </div>
                    <div class="prose prose-sm max-w-none text-slate-700 font-normal leading-relaxed text-[13px] space-y-1">
                        ${formattedInsight}
                    </div>
                `;
            } else {
                insightBox.innerHTML = `<div class="text-rose-600 font-medium text-xs">Lỗi: ${escapeHtml(data.message || data.error || 'Chức năng phân tích AI đang tắt theo chính sách.')}</div>`;
            }
        } catch (e) {
            insightBox.innerHTML = `<div class="text-rose-600 font-medium text-xs">Lỗi kết nối AI.</div>`;
        }
    }

    function openReviewDrawer(data) {
        const content = document.getElementById('drawerContent');
        const drawer = document.getElementById('reviewDrawer');
        const overlay = document.getElementById('reviewOverlay');

        content.innerHTML = `
            <div class="space-y-6">
                <div>
                    <h4 class="text-xl font-semibold text-slate-900 leading-tight mb-2">${escapeHtml(data.title)}</h4>
                    <span class="px-2.5 py-1 bg-slate-100 text-slate-600 rounded-md text-xs font-mono font-medium">${escapeHtml(data.type || 'PROJECT')}</span>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div class="p-4 bg-slate-50 rounded-xl border border-slate-200">
                        <p class="text-xs font-medium text-slate-500 mb-1.5">Người đề xuất</p>
                        <div class="font-semibold text-slate-900 text-sm">${escapeHtml(data.student_name)}</div>
                        <div class="text-xs font-mono text-slate-500 mt-0.5">${escapeHtml(data.student_code)}</div>
                    </div>
                    <div class="p-4 bg-slate-50 rounded-xl border border-slate-200">
                        <p class="text-xs font-medium text-slate-500 mb-1.5">Giảng viên hướng dẫn</p>
                        <div class="font-semibold text-slate-900 text-sm">${escapeHtml(data.lecturer_name) || 'Tự do'}</div>
                    </div>
                </div>

                <div>
                    <label class="text-xs font-medium text-slate-600 mb-2 block">Nội dung đề tài</label>
                    <div class="text-sm text-slate-700 leading-relaxed font-normal bg-white border border-slate-200 p-4 rounded-xl">
                        ${escapeHtml(data.description)}
                    </div>
                </div>

                <div class="p-5 bg-primary/5 rounded-xl border border-primary/10">
                    <div class="flex items-center gap-2.5 mb-2">
                        <span class="material-symbols-outlined text-primary text-[18px]">info</span>
                        <h4 class="font-semibold text-primary text-xs m-0">Hướng dẫn phê duyệt</h4>
                    </div>
                    <p class="text-xs text-slate-600 font-normal leading-relaxed m-0">
                        Hãy xem xét tính khả thi và độ phức tạp của đề tài đối với trình độ của sinh viên. 
                        Nếu đề tài có liên quan đến doanh nghiệp B2B, hãy đảm bảo đã có sự xác nhận từ phía đối tác.
                    </p>
                </div>
            </div>
        `;

        overlay.classList.remove('hidden');
        setTimeout(() => {
            overlay.classList.add('opacity-100');
            drawer.classList.remove('translate-x-full');
        }, 10);
    }

    function closeReviewDrawer() {
        const drawer = document.getElementById('reviewDrawer');
        const overlay = document.getElementById('reviewOverlay');
        
        drawer.classList.add('translate-x-full');
        overlay.classList.remove('opacity-100');
        setTimeout(() => {
            overlay.classList.add('hidden');
        }, 300);
    }
</script>

<style>
    .animate-entrance {
        animation: entrance 0.18s cubic-bezier(0.22, 1, 0.36, 1) forwards;
    }
    @keyframes entrance {
        from { opacity: 0; transform: translateY(8px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .prose p { margin-bottom: 1em; }
</style>

<?php include '../includes/footer.php'; ?>
