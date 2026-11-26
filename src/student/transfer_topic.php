<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
checkRole('student');
checkDefensePhaseLock();

$page_title = 'Xin chuyển Đề tài / Đổi GVHD';
$student_id = (int)currentUser();

$activeWorkspace = resolveCurrentStudentWorkspace();
$requestedRegId = isset($_GET['reg_id']) && ctype_digit((string)$_GET['reg_id'])
    ? (int)$_GET['reg_id']
    : (isset($_POST['reg_id']) && ctype_digit((string)$_POST['reg_id']) ? (int)$_POST['reg_id'] : null);

// 1. Lấy tất cả đơn Approved hiện hành của sinh viên
$approvedRegs = fetchAll("
    SELECT r.*, t.title AS old_title, u.full_name AS old_lecturer_name, t.type,
           c.course_code, c.course_name, cs.section_code
    FROM registrations r
    JOIN topics t ON r.topic_id = t.id
    JOIN users u ON r.lecturer_id = u.id
    LEFT JOIN course_sections cs ON r.section_id = cs.id
    LEFT JOIN courses c ON cs.course_id = c.id
    WHERE r.student_id = ? AND r.status = 'approved'
    ORDER BY (r.section_id IS NULL) DESC, r.id DESC
", [$student_id]);

$reg = null;
if ($requestedRegId !== null && $requestedRegId > 0) {
    foreach ($approvedRegs as $item) {
        if ((int)$item['id'] === $requestedRegId) {
            $reg = $item;
            break;
        }
    }
} elseif ($activeWorkspace !== null) {
    if (!empty($activeWorkspace['registration_id'])) {
        $wsRegId = (int)$activeWorkspace['registration_id'];
        foreach ($approvedRegs as $item) {
            if ((int)$item['id'] === $wsRegId) {
                $reg = $item;
                break;
            }
        }
    }
} elseif (!empty($approvedRegs)) {
    $reg = $approvedRegs[0];
}

$error_msg = '';
$success_msg = '';
$can_transfer = false;

// Kiểm tra thời hạn 28 ngày
if ($reg) {
    if (!empty($reg['start_date'])) {
        $s_dt = new DateTime($reg['start_date']);
        $t_dt = new DateTime();
        if ($t_dt >= $s_dt) {
            $days_since_start = $s_dt->diff($t_dt)->days;
            $can_transfer = ($days_since_start <= 28);
        } else {
            $can_transfer = true;
        }
    } else {
        $can_transfer = true;
    }
}

// Nếu POST submit
if ($_SERVER["REQUEST_METHOD"] == "POST" && $reg && $can_transfer) {
    if (!\SmartThesis\Shared\Infrastructure\Security\CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        if (file_exists(__DIR__ . '/../includes/error_page.php')) {
            require_once __DIR__ . '/../includes/error_page.php';
            render_error_page(403, 'Phiên làm việc hết hạn', 'Token bảo mật CSRF không hợp lệ hoặc đã hết hạn.', BASE_URL . '/student/transfer_topic.php');
        }
        http_response_code(403);
        exit('CSRF token không hợp lệ.');
    }

    $new_topic_id = (int)($_POST['new_topic_id'] ?? 0);
    $reason = trim($_POST['reason'] ?? '');

    if (!$new_topic_id || empty($reason)) {
        $error_msg = "Vui lòng chọn đề tài mới và nhập lý do.";
    } else {
        $transferResult = \SmartThesis\Modules\Topics\Presentation\TopicBridge::requestTopicTransfer((int)$reg['id'], $new_topic_id, $reason);
        if ($transferResult->isSuccess()) {
            require_once '../services/NotificationService.php';
            $student_name = $_SESSION['full_name'] ?? 'Sinh viên';
            NotificationService::send($reg['lecturer_id'], 'warning', 'Đơn xin đổi GVHD / Đề tài', "Sinh viên $student_name xin phép rời nhóm để chuyển sang đề tài khác.", 'lecturer/topic_transfer_requests.php', true);

            $success_msg = "Đã gửi đơn xin chuyển đề tài thành công! Vui lòng chờ GVHD hiện tại giải quyết (Bước 1).";
        } else {
            $error_msg = $transferResult->getError();
        }
    }
}

// 2. Lấy danh sách Đề tài Mở để chọn (theo đúng phạm vi học phần hoặc tốt nghiệp)
$open_topics = [];
if ($reg && $can_transfer) {
    if (!empty($reg['section_id'])) {
        $open_topics = fetchAll("
            SELECT t.id, t.title, u.full_name as lecturer_name 
            FROM topics t
            JOIN users u ON t.lecturer_id = u.id
            WHERE t.status = 'open' AND t.approval_status = 'approved' AND t.id != ? AND t.deleted_at IS NULL AND t.type = ? AND t.section_id = ?
            ORDER BY t.created_at DESC
        ", [$reg['topic_id'], $reg['type'], (int)$reg['section_id']]);
    } else {
        $open_topics = fetchAll("
            SELECT t.id, t.title, u.full_name as lecturer_name 
            FROM topics t
            JOIN users u ON t.lecturer_id = u.id
            WHERE t.status = 'open' AND t.approval_status = 'approved' AND t.id != ? AND t.deleted_at IS NULL AND t.type = ? AND t.section_id IS NULL
            ORDER BY t.created_at DESC
        ", [$reg['topic_id'], $reg['type']]);
    }
}

// 3. Lịch sử xin chuyển
$history = [];
if ($reg) {
    $history = fetchAll("
        SELECT ttr.*, t_new.title as new_title, u_new.full_name as new_lecturer_name, t_old.title as old_title
        FROM topic_transfer_requests ttr
        JOIN topics t_new ON ttr.new_topic_id = t_new.id
        JOIN topics t_old ON ttr.old_topic_id = t_old.id
        JOIN users u_new ON ttr.new_lecturer_id = u_new.id
        WHERE ttr.registration_id = ?
        ORDER BY ttr.created_at DESC
    ", [$reg['id']]);
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?php 
    $page_title = 'Xin chuyển Đề tài / Đổi GVHD';
    include '../includes/student_header.php'; 
    ?>
</head>


<body class="text-slate-800 dark:text-slate-200 antialiased min-h-screen flex flex-col transition-colors duration-300">

    <!-- Navbar Glassmorphism -->
    <?php include '../includes/student_navbar.php'; ?>

    <!-- Main Content -->
    <main class="flex-1 container mx-auto px-4 sm:px-6 py-10 pb-28 md:pb-12 max-w-[1200px]">

        <header class="st-page-head">
            <div class="min-w-0">
                <p class="text-xs font-medium text-blue-700 dark:text-blue-400 flex items-center gap-1.5 mb-1.5">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">swap_horiz</span>
                    <span>Khóa luận &amp; Điều chỉnh</span>
                </p>
                <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Chuyển đề tài / GVHD</h1>
                <p class="text-slate-500 dark:text-slate-400 mt-1.5 mb-0 text-sm font-normal">Yêu cầu rút khỏi đề tài hiện hành và xin chuyển sang đề tài khác.</p>
            </div>
            <div class="flex items-center gap-2.5 shrink-0">
                <a href="my-registration.php" class="px-4 py-2.5 min-h-[44px] inline-flex items-center gap-1.5 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold rounded-lg shadow-sm transition-colors no-underline">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_back</span>
                    <span>Hồ sơ đăng ký</span>
                </a>
            </div>
        </header>

        <?php if (count($approvedRegs) > 1): ?>
            <div class="mb-6 flex flex-wrap items-center gap-2">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 mr-1">Chọn đề tài đang thực hiện:</span>
                <?php foreach ($approvedRegs as $item):
                    $isSel = $reg && (int)$item['id'] === (int)$reg['id'];
                    $itemIsCp = (($item['type'] ?? '') === 'course_project') || !empty($item['section_id']);
                    $pillLabel = $itemIsCp
                        ? (!empty($item['course_code']) ? (string)$item['course_code'] : 'Đồ án HP') . ' — ' . (string)$item['old_title']
                        : (($item['type'] ?? '') === 'internship' ? 'TTTN' : 'KLTN') . ' — ' . (string)$item['old_title'];
                ?>
                    <a href="transfer_topic.php?reg_id=<?= (int)$item['id'] ?>"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 min-h-[44px] rounded-lg border text-xs font-semibold transition-colors no-underline <?= htmlE($isSel ? 'bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border-blue-200 dark:border-blue-800 shadow-sm' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800') ?>">
                        <span class="max-w-[260px] truncate"><?= htmlE($pillLabel) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($success_msg): ?>
            <div class="bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 rounded-xl p-4 flex items-center gap-3 mb-6 shadow-sm">
                <span class="material-symbols-outlined text-emerald-600 dark:text-emerald-400 bg-white dark:bg-slate-900 p-1 rounded-lg">check_circle</span>
                <span class="font-semibold text-sm"><?= htmlE($success_msg) ?></span>
            </div>
        <?php endif; ?>
        <?php if ($error_msg): ?>
            <div class="bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 rounded-xl p-4 flex items-center gap-3 mb-6 shadow-sm">
                <span class="material-symbols-outlined text-rose-600 dark:text-rose-400 bg-white dark:bg-slate-900 p-1 rounded-lg">warning</span>
                <span class="font-semibold text-sm"><?= htmlE($error_msg) ?></span>
            </div>
        <?php endif; ?>

        <?php if (!$reg): ?>
            <div class="st-empty-dashed p-10 text-center flex flex-col items-center justify-center">
                <div class="w-16 h-16 rounded-xl bg-white dark:bg-slate-900 flex items-center justify-center border border-slate-200 dark:border-slate-700 mb-5">
                    <span class="material-symbols-outlined text-slate-400 text-3xl" aria-hidden="true">folder_off</span>
                </div>
                <h3 class="text-lg font-semibold font-headline text-slate-900 dark:text-white mb-2">Chưa có đề cương chính thức</h3>
                <p class="text-slate-500 dark:text-slate-400 text-sm max-w-md leading-relaxed m-0">
                    Bạn cần có ít nhất 1 đợt đăng ký Đề tài được chấp thuận để có thể xin chuyển đổi.
                </p>
            </div>
        <?php elseif (!$can_transfer): ?>
            <div class="bg-rose-50 dark:bg-rose-950/40 rounded-xl border border-rose-200 dark:border-rose-800 p-12 text-center flex flex-col items-center justify-center">
                <span class="material-symbols-outlined text-[44px] text-rose-600 dark:text-rose-400 mb-3" aria-hidden="true">gavel</span>
                <h3 class="text-lg font-semibold font-headline text-rose-700 dark:text-rose-300 mb-2">Đã hết thời hạn</h3>
                <p class="text-rose-700 dark:text-rose-300 text-sm max-w-md leading-relaxed">
                    Bạn đã vượt qua hạn mức 4 tuần (28 ngày) kể từ ngày xác lập Quyết định Bắt đầu Khóa luận. Căn cứ quy chế Đào tạo, bạn không còn quyền chuyển đổi đề tài/GVHD.
                </p>
                <a href="my-registration.php" class="mt-6 px-5 py-2.5 min-h-[44px] inline-flex items-center bg-blue-700 hover:bg-blue-600 text-white rounded-lg shadow-sm font-semibold text-sm transition-colors no-underline">Quay lại</a>
            </div>
        <?php else: ?>
            <div class="flex flex-col lg:flex-row gap-6 items-start">
                <!-- Form Chuyển đổi -->
                <div class="w-full lg:w-5/12 shrink-0">
                    <div class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800 overflow-hidden sticky top-24">
                        <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 bg-amber-50 dark:bg-amber-950/40">
                            <h2 class="text-base font-semibold font-headline flex items-center gap-2.5 text-amber-800 dark:text-amber-300 m-0">
                                <span class="material-symbols-outlined text-amber-600 dark:text-amber-400" aria-hidden="true">move_up</span>
                                Tạo yêu cầu chuyển
                            </h2>
                        </div>
                        <div class="p-6">
                          <form method="POST" action="transfer_topic.php?reg_id=<?= (int)$reg['id'] ?>">
                              <?= \SmartThesis\Shared\Infrastructure\Security\CsrfManager::getFieldHtml() ?>
                              <input type="hidden" name="reg_id" value="<?= (int)$reg['id'] ?>">
                                <div class="mb-5">
                                    <p class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-2">Đang thực hiện</p>
                                    <div class="p-4 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-sm">
                                        <p class="font-semibold text-slate-900 dark:text-white mb-1 leading-snug"><?= htmlE($reg['old_title']) ?></p>
                                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400 m-0">GVHD: <?= htmlE($reg['old_lecturer_name']) ?></p>
                                    </div>
                                </div>

                                <div class="mb-5 relative">
                                    <label for="transfer_new_topic_id" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-2">Chuyển sang đề tài mới <span class="text-rose-600">*</span></label>
                                    <div class="relative">
                                        <select id="transfer_new_topic_id" name="new_topic_id" class="st-stu-control block appearance-none font-medium" style="padding-right: 2.5rem;" required>
                                            <option value="" disabled selected>-- Chọn đề tài đang mở --</option>
                                            <?php foreach ($open_topics as $opt): ?>
                                                <option value="<?= (int)$opt['id'] ?>"><?= htmlE($opt['title']) ?> (GV: <?= htmlE($opt['lecturer_name']) ?>)</option>
                                            <?php endforeach; ?>
                                        </select>
                                        <span class="material-symbols-outlined text-[20px] absolute right-4 top-1/2 -translate-y-1/2 pointer-events-none text-slate-400" aria-hidden="true">keyboard_arrow_down</span>
                                    </div>
                                </div>

                                <div class="mb-6">
                                    <label for="transfer_reason" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-2">Lý do trình bày <span class="text-rose-600">*</span></label>
                                    <textarea id="transfer_reason" name="reason" class="st-stu-control placeholder:text-slate-400" rows="4" placeholder="Kính gửi Thầy/Cô, do định hướng nghiên cứu..." required></textarea>
                                </div>
                                <button type="submit" class="w-full min-h-[44px] px-5 py-3 bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors flex items-center justify-center gap-2">
                                    Gửi cho GVHD hiện tại phê duyệt
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Lịch sử -->
                <div class="w-full lg:w-7/12">
                    <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden mb-10">
                        <div class="p-5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between bg-slate-50 dark:bg-slate-800/40">
                            <h4 class="text-base font-semibold font-headline flex items-center gap-2.5 text-slate-900 dark:text-white m-0">
                                <span class="material-symbols-outlined text-slate-600 dark:text-slate-300 bg-white dark:bg-slate-800 p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-[20px]">history</span>
                                Các yêu cầu trước đây
                            </h4>
                        </div>

                        <?php if (empty($history)): ?>
                            <div class="p-6">
                                <div class="st-empty-dashed">
                                    <span class="material-symbols-outlined text-4xl text-slate-400 mb-2 block" aria-hidden="true">receipt_long</span>
                                    <p class="font-medium text-sm m-0">Chưa có lịch sử gửi đơn.</p>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="overflow-x-auto">
                                <table class="w-full min-w-[680px] text-left border-collapse">
                                    <thead>
                                        <tr class="bg-slate-50 dark:bg-slate-800 text-slate-500 dark:text-slate-400 text-xs font-semibold">
                                            <th class="py-3.5 px-6 border-b border-slate-200 dark:border-slate-700">Tiến trình</th>
                                            <th class="py-3.5 px-4 border-b border-slate-200 dark:border-slate-700">Trạng thái kép</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                        <?php foreach ($history as $h): ?>
                                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors">
                                                <td class="py-4 px-6">
                                                    <div class="text-xs font-mono tabular-nums font-medium text-slate-500 dark:text-slate-400 mb-2"><?= date('H:i - d/m/Y', strtotime($h['created_at'])) ?></div>
                                                    <div class="bg-rose-50 dark:bg-rose-950/40 p-2 rounded-lg border border-rose-200 dark:border-rose-800 mb-2">
                                                        <p class="text-xs text-rose-700 dark:text-rose-300 font-semibold m-0 line-through">Rời: <?= htmlE($h['old_title']) ?></p>
                                                    </div>
                                                    <div class="bg-emerald-50 dark:bg-emerald-950/60 p-2 rounded-lg border border-emerald-200 dark:border-emerald-800">
                                                        <p class="text-xs text-emerald-700 dark:text-emerald-300 font-semibold m-0">Tới: <?= htmlE($h['new_title']) ?> (<?= htmlE($h['new_lecturer_name']) ?>)</p>
                                                    </div>
                                                </td>
                                                <td class="py-4 px-4 max-w-[200px]">
                                                    <div class="space-y-2">
                                                        <!-- GV Cũ -->
                                                        <div class="flex items-center justify-between text-xs font-semibold p-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-md">
                                                            <span class="text-slate-500 dark:text-slate-400">GV cũ</span>
                                                            <?php if ($h['old_lecturer_status'] === 'approved'): ?>
                                                                <span class="text-emerald-600 dark:text-emerald-400"><span class="material-symbols-outlined text-[14px] align-middle">check</span> Đã đồng ý</span>
                                                            <?php elseif ($h['old_lecturer_status'] === 'rejected'): ?>
                                                                <span class="text-rose-600 dark:text-rose-400"><span class="material-symbols-outlined text-[14px] align-middle">close</span> Từ chối</span>
                                                            <?php else: ?>
                                                                <span class="text-amber-600 dark:text-amber-400"><span class="material-symbols-outlined text-[14px] align-middle">hourglass_empty</span> Chờ</span>
                                                            <?php endif; ?>
                                                        </div>
                                                        <!-- GV Mới -->
                                                        <div class="flex items-center justify-between text-xs font-semibold p-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-md">
                                                            <span class="text-slate-500 dark:text-slate-400">GV mới</span>
                                                            <?php if ($h['new_lecturer_status'] === 'approved'): ?>
                                                                <span class="text-emerald-600 dark:text-emerald-400"><span class="material-symbols-outlined text-[14px] align-middle">check</span> Đã nhận</span>
                                                            <?php elseif ($h['new_lecturer_status'] === 'rejected'): ?>
                                                                <span class="text-rose-600 dark:text-rose-400"><span class="material-symbols-outlined text-[14px] align-middle">close</span> Không nhận</span>
                                                            <?php else: ?>
                                                                <span class="text-amber-600 dark:text-amber-400"><span class="material-symbols-outlined text-[14px] align-middle">hourglass_empty</span> Chờ</span>
                                                            <?php endif; ?>
                                                        </div>
                                                        <!-- Chung cuộc -->
                                                        <?php if ($h['final_status'] === 'approved'): ?>
                                                            <div class="text-center text-xs font-semibold text-emerald-700 dark:text-emerald-300 mt-2 bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 py-1 rounded-md">Chuyển thành công</div>
                                                        <?php elseif ($h['final_status'] === 'rejected'): ?>
                                                            <div class="text-center text-xs font-semibold text-rose-700 dark:text-rose-300 mt-2 bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 py-1 rounded-md">Không thành công</div>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <?php include '../includes/student_footer.php'; ?>
</body>

</html>
