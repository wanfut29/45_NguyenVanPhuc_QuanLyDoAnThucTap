<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
checkRole('student');
checkDefensePhaseLock();

$page_title = 'Nộp Đơn Điều chỉnh Đề tài';
$student_id = (int)currentUser();

$activeWorkspace = resolveCurrentStudentWorkspace();
$requestedRegId = isset($_GET['reg_id']) && ctype_digit((string)$_GET['reg_id'])
    ? (int)$_GET['reg_id']
    : (isset($_POST['reg_id']) && ctype_digit((string)$_POST['reg_id']) ? (int)$_POST['reg_id'] : null);

// Lấy danh sách đăng ký đã được phê duyệt của sinh viên (hỗ trợ cả Đồ án học phần & KLTN/TTTN)
$approvedRegs = fetchAll("
    SELECT r.id, t.title AS old_title, t.type AS topic_type, r.section_id,
           c.course_code, c.course_name, cs.section_code
    FROM registrations r
    JOIN topics t ON r.topic_id = t.id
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

$success_msg = '';
$error_msg = '';

if ($_SERVER["REQUEST_METHOD"] == "POST" && $reg) {
    if (!\SmartThesis\Shared\Infrastructure\Security\CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        if (file_exists(__DIR__ . '/../includes/error_page.php')) {
            require_once __DIR__ . '/../includes/error_page.php';
            render_error_page(403, 'Phiên làm việc hết hạn', 'Token bảo mật CSRF không hợp lệ hoặc đã hết hạn.', BASE_URL . '/student/change_topic.php');
        }
        http_response_code(403);
        exit('CSRF token không hợp lệ.');
    }

    $new_title = trim($_POST['new_title'] ?? '');
    $reason = trim($_POST['reason'] ?? '');

    if (empty($new_title) || empty($reason)) {
        $error_msg = "Vui lòng nhập liệu hợp lệ.";
    } else {
        $changeResult = \SmartThesis\Modules\Topics\Presentation\TopicBridge::requestTopicChange((int)$reg['id'], $new_title, $reason);
        if ($changeResult->isSuccess()) {
            $success_msg = "Đã gửi đơn báo cáo điều chỉnh thành công! Vui lòng chờ Cố vấn xác nhận.";
        } else {
            $error_msg = $changeResult->getError();
        }
    }
}

// Lấy danh sách lịch sử đơn của sinh viên này
$history = [];
if ($reg) {
    $stmt_hist = $conn->prepare("SELECT * FROM topic_change_requests WHERE registration_id = ? ORDER BY created_at DESC");
    $stmt_hist->execute([$reg['id']]);
    $history = $stmt_hist->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?php 
    $page_title = 'Nộp Đơn Điều chỉnh Đề tài';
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
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">edit_square</span>
                    <span>Hồ sơ &amp; Điều chỉnh</span>
                </p>
                <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Yêu cầu điều chỉnh tên đề tài</h1>
                <p class="text-slate-500 dark:text-slate-400 mt-1.5 mb-0 text-sm">Đổi tên hoặc thu hẹp phạm vi đề tài theo yêu cầu của Giảng viên hướng dẫn.</p>
            </div>
            <div class="flex items-center gap-2.5 shrink-0">
                <a href="my-registration.php" class="px-4 py-2.5 min-h-[44px] inline-flex items-center gap-1.5 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold rounded-lg shadow-sm transition-colors no-underline">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_back</span>
                    <span>Hồ sơ đăng ký</span>
                </a>
            </div>
        </header>

        <?php if (count($approvedRegs) > 1): ?>
            <div class="mb-8 flex flex-wrap items-center gap-2">
                <span class="text-xs font-medium text-slate-500 dark:text-slate-400 mr-1">Chọn đề tài đang thực hiện:</span>
                <?php foreach ($approvedRegs as $item):
                    $isSel = $reg && (int)$item['id'] === (int)$reg['id'];
                    $itemIsCp = (($item['topic_type'] ?? '') === 'course_project') || !empty($item['section_id']);
                    $pillLabel = $itemIsCp
                        ? (!empty($item['course_code']) ? (string)$item['course_code'] : 'Đồ án HP') . ' — ' . (string)$item['old_title']
                        : (($item['topic_type'] ?? '') === 'internship' ? 'TTTN' : 'KLTN') . ' — ' . (string)$item['old_title'];
                ?>
                    <a href="change_topic.php?reg_id=<?= (int)$item['id'] ?>"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 min-h-[44px] rounded-lg border text-xs font-semibold transition-colors no-underline <?= htmlE($isSel ? 'bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border-blue-200 dark:border-blue-800 shadow-sm' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800') ?>">
                        <span class="max-w-[260px] truncate"><?= htmlE($pillLabel) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($success_msg): ?>
            <div class="bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 rounded-xl p-4 flex items-center gap-3 mb-8 shadow-sm">
                <span class="material-symbols-outlined text-emerald-600 dark:text-emerald-400" aria-hidden="true">check_circle</span>
                <span class="font-medium text-sm"><?= htmlE($success_msg) ?></span>
            </div>
        <?php endif; ?>
        <?php if ($error_msg): ?>
            <div class="bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 rounded-xl p-4 flex items-center gap-3 mb-8 shadow-sm">
                <span class="material-symbols-outlined text-rose-600" aria-hidden="true">warning</span>
                <span class="font-medium text-sm"><?= htmlE($error_msg) ?></span>
            </div>
        <?php endif; ?>

        <?php if (!$reg): ?>
            <div class="st-empty-dashed p-10 text-center flex flex-col items-center justify-center">
                <div class="w-16 h-16 rounded-xl bg-white dark:bg-slate-900 flex items-center justify-center border border-slate-200 dark:border-slate-700 mb-4">
                    <span class="material-symbols-outlined text-slate-400 dark:text-slate-500 text-3xl" aria-hidden="true">folder_off</span>
                </div>
                <h2 class="text-lg font-semibold font-headline text-slate-900 dark:text-white mb-2">Chưa khả dụng</h2>
                <p class="text-slate-500 dark:text-slate-400 max-w-md text-sm leading-relaxed m-0">
                    Bạn chưa có đề tài nào được duyệt chính thức để xin điều chỉnh.
                </p>
            </div>
        <?php else: ?>
            <div class="flex flex-col lg:flex-row gap-8 items-start">
                <!-- Form Cập nhật -->
                <div class="w-full lg:w-5/12 shrink-0">
                    <div class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800 overflow-hidden sticky top-8">
                        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/60">
                            <h2 class="text-base font-semibold font-headline flex items-center gap-2.5 text-slate-900 dark:text-white m-0">
                                <span class="material-symbols-outlined text-blue-700 bg-blue-50 p-1.5 rounded-lg border border-blue-200" aria-hidden="true">edit_document</span>
                                Đơn xin hiệu đính
                            </h2>
                        </div>
                        <div class="p-6">
                            <form method="POST" action="change_topic.php?reg_id=<?= (int)$reg['id'] ?>">
                                <?= \SmartThesis\Shared\Infrastructure\Security\CsrfManager::getFieldHtml() ?>
                                <input type="hidden" name="reg_id" value="<?= (int)$reg['id'] ?>">
                                <div class="mb-5">
                                    <p class="block text-xs font-medium text-slate-500 dark:text-slate-400 mb-1.5">Đề tài đang thực hiện</p>
                                    <div class="p-3.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-sm font-semibold text-slate-700 dark:text-slate-300 leading-snug">
                                        <?= htmlE($reg['old_title']) ?>
                                    </div>
                                </div>
                                <div class="mb-5">
                                    <label for="change_new_title" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">Tên mới cập nhật <span class="text-rose-500">*</span></label>
                                    <input id="change_new_title" type="text" name="new_title" class="st-stu-control font-medium placeholder:text-slate-400" placeholder="Nhập tên chính xác sau chỉnh sửa..." required>
                                </div>
                                <div class="mb-6">
                                    <label for="change_reason" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">Lý do xin đổi <span class="text-rose-500">*</span></label>
                                    <textarea id="change_reason" name="reason" class="st-stu-control placeholder:text-slate-400" rows="4" placeholder="Ví dụ: Giảng viên yêu cầu thu hẹp phạm vi từ toàn quốc xuống cấp Thành phố..." required></textarea>
                                </div>
                                <button type="submit" class="w-full min-h-[44px] px-5 py-2.5 bg-blue-700 hover:bg-blue-600 text-white text-xs font-semibold rounded-lg shadow-sm transition-colors flex items-center justify-center gap-2 cursor-pointer border-0">
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">send</span> Nộp đơn chờ duyệt
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Lịch sử -->
                <div class="w-full lg:w-7/12">
                    <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden mb-12">
                        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between bg-slate-50 dark:bg-slate-800/60">
                            <h4 class="text-base font-semibold font-headline flex items-center gap-2.5 text-slate-900 dark:text-white m-0">
                                <span class="material-symbols-outlined text-emerald-600 bg-emerald-50 p-1.5 rounded-lg border border-emerald-200" aria-hidden="true">history</span>
                                Lịch sử yêu cầu
                            </h4>
                            <span class="px-2.5 py-1 bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-xs font-mono font-medium rounded-md border border-slate-200 dark:border-slate-700 tabular-nums">
                                Tổng cộng: <?= count($history) ?>
                            </span>
                        </div>

                        <?php if (empty($history)): ?>
                            <div class="p-6">
                                <div class="st-empty-dashed">
                                    <span class="material-symbols-outlined text-4xl text-slate-400 mb-2 block" aria-hidden="true">receipt_long</span>
                                    <p class="font-normal text-sm m-0">Chưa có lịch sử gửi đơn.</p>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="overflow-x-auto">
                                <table class="w-full min-w-[680px] text-left border-collapse">
                                    <thead>
                                        <tr class="bg-slate-50 dark:bg-slate-800/40 text-slate-500 dark:text-slate-400 text-xs font-semibold">
                                            <th class="py-3.5 pl-6 pr-4 border-b border-slate-100 dark:border-slate-800 w-1/4">Ngày nộp</th>
                                            <th class="py-3.5 px-4 border-b border-slate-100 dark:border-slate-800 w-1/2">Nội dung điều chỉnh</th>
                                            <th class="py-3.5 pr-6 pl-4 border-b border-slate-100 dark:border-slate-800 text-right">Trạng thái</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                        <?php foreach ($history as $h): ?>
                                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">
                                                <td class="py-4 pl-6 pr-4 text-xs font-mono tabular-nums font-medium text-slate-500">
                                                    <?= date('H:i - d/m/Y', strtotime($h['created_at'])) ?>
                                                </td>
                                                <td class="py-4 px-4">
                                                    <div class="font-semibold text-sm text-slate-900 dark:text-white mb-1 leading-snug"><?= htmlE($h['new_title']) ?></div>
                                                    <div class="text-xs font-normal text-slate-600 dark:text-slate-300 bg-slate-50 dark:bg-slate-800 p-2.5 rounded-lg border border-slate-200 dark:border-slate-700 leading-relaxed">
                                                        "<?= htmlE($h['reason']) ?>"
                                                    </div>
                                                </td>
                                                <td class="py-4 pr-6 pl-4 text-right">
                                                    <?php if ($h['status'] === 'approved'): ?>
                                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-50 text-emerald-700 font-medium text-xs rounded-md border border-emerald-200">
                                                            <span class="material-symbols-outlined text-[14px]" aria-hidden="true">verified</span> Đã duyệt
                                                        </span>
                                                    <?php elseif ($h['status'] === 'rejected'): ?>
                                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-rose-50 text-rose-700 font-medium text-xs rounded-md border border-rose-200">
                                                            <span class="material-symbols-outlined text-[14px]" aria-hidden="true">cancel</span> Bị từ chối
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-amber-50 text-amber-800 font-medium text-xs rounded-md border border-amber-200">
                                                            <span class="material-symbols-outlined text-[14px]" aria-hidden="true">hourglass_empty</span> Chờ duyệt
                                                        </span>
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
            </div>
        <?php endif; ?>
    </main>

    <?php include '../includes/student_footer.php'; ?>
</body>

</html>
