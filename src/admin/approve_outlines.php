<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/DocumentService.php';

checkRoles(['dean']);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !\SmartThesis\Shared\Infrastructure\Security\CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
    http_response_code(403);
    exit('CSRF token không hợp lệ.');
}
$docService = new DocumentService();
$page_title = 'Duyệt Đề cương & Ra Quyết định';

// Xử lý Duyệt / Xác nhận liêm chính / Yêu cầu nộp lại — Migrated to SubmissionBridge [M6.1]
if (isset($_POST['action'])) {
    $reg_id = (int)$_POST['reg_id'];
    $deanId = currentUser();
    $reason = trim($_POST['rejection_reason'] ?? '');
    $postAction = (string)$_POST['action'];

    if ($postAction === 'clear_integrity') {
        $result = \SmartThesis\Modules\Submission\Presentation\SubmissionBridge::clearOutlineIntegrity(
            $reg_id,
            $deanId,
            $reason,
            true // Dean override
        );
        if ($result->isSuccess()) {
            setFlash('success', $result->getMessage());
        } else {
            setFlash('error', $result->getMessage());
        }
        redirect('approve_outlines.php');
    }

    $result = \SmartThesis\Modules\Submission\Presentation\SubmissionBridge::reviewOutline(
        $reg_id,
        $deanId,
        $postAction,
        $reason,
        true // Dean override
    );

    if ($result->isSuccess()) {
        if ($postAction === 'approve') {
            setFlash('success', 'Đã lưu Biên bản Duyệt! Mốc 10 tuần thực hiện bắt đầu tính từ hôm nay.');
        } else {
            setFlash('warning', 'Yêu cầu từ chối đề cương đã được ghi nhận. Hệ thống đang chờ SV nộp lại.');
        }
    } else {
        setFlash('error', $result->getMessage());
    }

    redirect('approve_outlines.php');
}

// Danh sách đề cương (bao gồm cả pending chờ xác nhận liêm chính thủ công và submitted sẵn sàng phê chuẩn)
$outlines = fetchAll("
    SELECT r.id, r.outline_file, r.outline_status, r.plagiarism_status, r.plagiarism_score,
           s.full_name as student_name, s.username as student_code, 
           l.full_name as lecturer_name, t.title as topic_title
    FROM registrations r
    JOIN users s ON r.student_id = s.id
    JOIN users l ON r.lecturer_id = l.id
    JOIN topics t ON r.topic_id = t.id
    WHERE r.status = 'approved' AND r.outline_status IN ('pending', 'submitted')
    ORDER BY r.id DESC
");

// Thống kê nhanh cho Trưởng khoa
$count_pending = count($outlines);
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">

    <!-- Title & Stats Row -->
    <header class="flex flex-col xl:flex-row xl:items-center justify-between gap-4 pt-1">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-medium text-primary dark:text-blue-400 mb-1.5">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">shield_person</span>
                <span>Cổng trưởng khoa · Phê duyệt đề cương</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Hộp quản trị đề cương</h1>
            <p class="text-slate-500 dark:text-slate-400 mt-1 text-xs sm:text-sm font-normal mb-0">Phê chuẩn tài liệu và kích hoạt chu kỳ 10 tuần thực hiện.</p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <div class="st-kpi-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 px-4 py-3 rounded-xl shadow-sm flex-row items-center gap-3" data-kpi-card>
                <div class="w-10 h-10 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">pending_actions</span>
                </div>
                <div>
                    <div class="text-xl font-semibold font-headline text-slate-900 dark:text-white leading-none tabular-nums"><?= $count_pending ?></div>
                    <div class="text-xs font-medium text-slate-500 mt-1">Đang chờ duyệt</div>
                </div>
            </div>
            <div class="st-kpi-card bg-slate-900 text-white border border-slate-800 px-4 py-3 rounded-xl shadow-sm flex-row items-center gap-3" data-kpi-card>
                <div class="w-10 h-10 rounded-lg bg-white/10 text-blue-300 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">calendar_month</span>
                </div>
                <div>
                    <div class="text-xl font-semibold font-headline text-white leading-none tabular-nums">10 tuần</div>
                    <div class="text-xs font-medium text-slate-400 mt-1">Chu kỳ quy định</div>
                </div>
            </div>
        </div>
    </header>

    <?php if (hasFlash('success')): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl p-3.5 flex items-center gap-3 mb-4 shadow-sm">
            <span class="material-symbols-outlined text-emerald-600 text-[20px]" aria-hidden="true">check_circle</span>
            <span class="font-medium text-sm"><?= htmlE(getFlash('success')) ?></span>
        </div>
    <?php endif; ?>
    <?php if (hasFlash('warning')): ?>
        <div class="bg-amber-50 border border-amber-200 text-amber-800 rounded-xl p-3.5 flex items-center gap-3 mb-4 shadow-sm">
            <span class="material-symbols-outlined text-amber-600 text-[20px]" aria-hidden="true">gavel</span>
            <span class="font-medium text-sm"><?= htmlE(getFlash('warning')) ?></span>
        </div>
    <?php endif; ?>

    <div class="space-y-4">
        <?php if (empty($outlines)): ?>
            <div class="p-12 bg-white border border-dashed border-slate-200 rounded-xl shadow-sm flex flex-col items-center justify-center text-center">
                <div class="w-12 h-12 rounded-lg bg-primary/10 text-primary flex items-center justify-center mb-3 border border-primary/20">
                    <span class="material-symbols-outlined text-[26px]" aria-hidden="true">task_alt</span>
                </div>
                <h2 class="text-lg font-semibold font-headline text-slate-900 mb-1">Không có đề cương chờ duyệt</h2>
                <p class="text-slate-500 max-w-md text-sm mb-0">Toàn bộ đề cương đã được xử lý trong danh sách hiện tại.</p>
            </div>
        <?php else: ?>
            <?php foreach ($outlines as $o): ?>
                <?php
                $start_preview = date('d/m/Y');
                $end_preview = date('d/m/Y', strtotime('+10 weeks'));
                ?>
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 border-l-4 border-l-primary rounded-xl p-5 sm:p-6 shadow-sm">
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-center">
                        <div class="lg:col-span-3">
                            <div class="flex items-center gap-3.5">
                                <div class="w-11 h-11 rounded-lg bg-slate-900 text-white font-semibold text-base flex items-center justify-center shrink-0">
                                    <?= htmlE(strtoupper(substr($o['student_name'], 0, 1))) ?>
                                </div>
                                <div class="min-w-0">
                                    <h2 class="text-base font-semibold text-slate-900 dark:text-white truncate mb-1"><?= htmlE($o['student_name']) ?></h2>
                                    <span class="inline-flex px-2 py-0.5 bg-slate-100 text-slate-600 font-mono font-medium text-xs rounded-md border border-slate-200 tabular-nums">
                                        <?= htmlE($o['student_code']) ?>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="lg:col-span-5">
                            <div class="pl-4 border-l-2 border-slate-200">
                                <h3 class="text-xs font-semibold text-primary mb-1.5 flex flex-wrap items-center gap-2 m-0">
                                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">history_edu</span>
                                    <span>Đề tài đăng ký</span>
                                    <?php if (($o['outline_status'] ?? '') === 'pending'): ?>
                                        <span class="ml-auto px-2 py-0.5 rounded-md text-xs font-medium bg-amber-50 text-amber-800 border border-amber-200">
                                            Chờ xác nhận liêm chính
                                        </span>
                                    <?php endif; ?>
                                </h3>
                                <p class="text-sm font-semibold text-slate-900 dark:text-white leading-snug mb-3"><?= htmlE($o['topic_title']) ?></p>

                                <div class="flex items-center gap-3 bg-primary/5 p-3 rounded-lg border border-primary/20">
                                    <div class="flex flex-col">
                                        <span class="text-xs font-medium text-slate-500">Dự kiến bắt đầu</span>
                                        <span class="text-sm font-mono font-semibold text-primary tabular-nums"><?= $start_preview ?></span>
                                    </div>
                                    <div class="h-7 w-px bg-primary/20"></div>
                                    <div class="flex grow flex-col">
                                        <span class="text-xs font-medium text-slate-500">Dự kiến kết thúc (10 tuần)</span>
                                        <span class="text-sm font-mono font-semibold text-primary tabular-nums"><?= $end_preview ?></span>
                                    </div>
                                    <div class="bg-primary text-white w-8 h-8 rounded-lg flex items-center justify-center shrink-0">
                                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">bolt</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="lg:col-span-4 justify-self-end w-full max-w-sm">
                            <form method="POST" class="space-y-2.5">
                            <?= \SmartThesis\Shared\Infrastructure\Security\CsrfManager::getFieldHtml() ?>
                                <input type="hidden" name="reg_id" value="<?= (int)$o['id'] ?>">

                                <div class="relative">
                                    <label for="outline-note-<?= (int)$o['id'] ?>" class="sr-only">Nhận xét đề cương</label>
                                    <textarea id="outline-note-<?= (int)$o['id'] ?>" name="rejection_reason" aria-label="Nhận xét đề cương của <?= htmlE($o['student_name']) ?>" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3.5 py-2.5 pr-12 text-sm font-normal focus:bg-white focus:ring-2 focus:ring-blue-500/20 focus:border-primary outline-none transition-colors placeholder:text-slate-400" rows="1" placeholder="Nhận xét (nếu từ chối)..."></textarea>
                                    <a href="<?= htmlE($docService->getCdnUrl($o['outline_file'])) ?>" target="_blank" aria-label="Xem đề cương của <?= htmlE($o['student_name']) ?>" class="absolute right-2 top-1/2 -translate-y-1/2 min-w-[44px] min-h-[44px] lg:w-8 lg:h-8 lg:min-w-0 lg:min-h-0 bg-white border border-slate-200 text-slate-600 rounded-lg flex items-center justify-center hover:bg-primary hover:text-white hover:border-primary transition-colors shadow-sm" title="Xem đề cương">
                                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">visibility</span>
                                    </a>
                                </div>

                                <div class="flex gap-2">
                                    <button type="submit" name="action" value="reject" class="flex-1 min-h-[44px] py-2 bg-white text-rose-600 font-medium text-xs rounded-lg border border-rose-200 hover:bg-rose-50 transition-colors outline-none cursor-pointer" onclick="return confirm('Yêu cầu nộp lại đề cương?');">
                                        Trả lại
                                    </button>
                                    <?php if (($o['outline_status'] ?? '') === 'pending'): ?>
                                        <button type="submit" name="action" value="clear_integrity" class="flex-[2] min-h-[44px] py-2 bg-amber-600 text-white font-medium text-xs rounded-lg shadow-sm hover:bg-amber-700 transition-colors flex items-center justify-center gap-1.5 cursor-pointer" onclick="return confirm('Xác nhận đã kiểm tra liêm chính thủ công cho đề cương này?');">
                                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">verified_user</span> Xác nhận liêm chính
                                        </button>
                                    <?php else: ?>
                                        <button type="submit" name="action" value="approve" class="flex-[2] min-h-[44px] py-2 bg-primary text-white font-medium text-xs rounded-lg shadow-sm hover:bg-blue-700 transition-colors flex items-center justify-center gap-1.5 cursor-pointer" onclick="return confirm('Mốc Start Time sẽ được kích hoạt từ thời điểm này. Xác nhận phê chuẩn?');">
                                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">verified</span> Ký phê chuẩn
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>