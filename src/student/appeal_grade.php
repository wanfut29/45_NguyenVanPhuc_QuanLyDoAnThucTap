<?php
// student/appeal_grade.php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/NotificationService.php';

checkRole('student');
$student_id = currentUser();
$page_title = 'Khiếu nại điểm số';

$activeWorkspace = resolveCurrentStudentWorkspace();
$requestedRegId = isset($_GET['reg_id']) && ctype_digit((string)$_GET['reg_id'])
    ? (int)$_GET['reg_id']
    : (isset($_POST['reg_id']) && ctype_digit((string)$_POST['reg_id']) ? (int)$_POST['reg_id'] : null);

// Lấy toàn bộ hồ sơ đã chốt điểm của sinh viên (bao gồm KLTN, TTTN và Đồ án học phần)
$finalizedGrades = fetchAll("
    SELECT g.*, t.title AS topic_title, t.type AS topic_type,
           r.id AS registration_id, r.section_id,
           c.course_code, c.course_name, cs.section_code
    FROM grades g
    JOIN registrations r ON g.registration_id = r.id
    JOIN topics t ON r.topic_id = t.id
    LEFT JOIN course_sections cs ON r.section_id = cs.id
    LEFT JOIN courses c ON cs.course_id = c.id
    WHERE r.student_id = ? AND r.grading_status = 'finalized'
    ORDER BY g.id DESC
", [$student_id]);

$grade = null;
if ($requestedRegId !== null && $requestedRegId > 0) {
    foreach ($finalizedGrades as $item) {
        if ((int)$item['registration_id'] === $requestedRegId) {
            $grade = $item;
            break;
        }
    }
}
if ($grade === null && $activeWorkspace !== null && !empty($activeWorkspace['registration_id'])) {
    $wsRegId = (int)$activeWorkspace['registration_id'];
    foreach ($finalizedGrades as $item) {
        if ((int)$item['registration_id'] === $wsRegId) {
            $grade = $item;
            break;
        }
    }
}
if ($grade === null && !empty($finalizedGrades)) {
    $grade = $finalizedGrades[0];
}

if (!$grade) {
    checkDefensePhaseLock();
    setFlash('error', 'Bạn chưa có điểm số nào để khiếu nại.');
    redirect('dashboard.php');
}

$isCourseProject = (($grade['topic_type'] ?? '') === 'course_project')
    || !empty($grade['section_id'])
    || (($grade['type'] ?? '') === 'course_project');

// Kiểm tra xem đã khiếu nại chưa
$existing_appeal = \SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge::getStudentLatestAppeal((int)$grade['registration_id'], $student_id);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_appeal'])) {
    if (!\SmartThesis\Shared\Infrastructure\Security\CsrfManager::validateToken($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Lỗi bảo mật: CSRF token không hợp lệ hoặc đã hết hạn.');
        redirect('appeal_grade.php?reg_id=' . (int)$grade['registration_id']);
    }

    $reason = trim($_POST['reason'] ?? '');
    $res = \SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge::submitGradeAppeal((int)$grade['registration_id'], $student_id, $reason);

    if ($res->isSuccess()) {
        setFlash('success', 'Đã nộp đơn khiếu nại thành công. Vui lòng chờ Trưởng khoa xem xét.');
    } else {
        setFlash('error', $res->getError());
    }
    redirect('appeal_grade.php?reg_id=' . (int)$grade['registration_id']);
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <?php
    $page_title = 'Khiếu nại điểm số';
    include '../includes/student_header.php';
    ?>
</head>

<body class="text-slate-800 dark:text-slate-200 antialiased min-h-screen flex flex-col transition-colors duration-300">
    <?php include '../includes/student_navbar.php'; ?>

    <main class="flex-1 w-full max-w-[1400px] mx-auto px-4 md:px-8 py-10 pb-28 md:pb-12">

        <!-- Standard Page Head -->
        <div class="st-page-head">
            <div class="space-y-1.5">
                <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400 font-medium">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">verified</span>
                    <span>Học vụ</span>
                    <span class="material-symbols-outlined text-[14px]" aria-hidden="true">chevron_right</span>
                    <span class="text-blue-700 dark:text-blue-400 font-semibold">Khiếu nại điểm</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight m-0">Phúc khảo và khiếu nại</h1>
                <p class="text-slate-500 dark:text-slate-400 text-sm font-medium m-0">Yêu cầu xem xét lại kết quả nếu phát hiện sai sót trong quá trình đánh giá.</p>
            </div>
            <div class="shrink-0">
                <a href="results.php?reg_id=<?= (int)$grade['registration_id'] ?>" class="inline-flex items-center gap-2 px-4 py-2.5 min-h-[44px] bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-semibold rounded-lg hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors text-xs no-underline shadow-sm">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span> Về bảng điểm
                </a>
            </div>
        </div>

        <?php if (count($finalizedGrades) > 1): ?>
            <form method="GET" action="appeal_grade.php" id="appealWorkspaceSelectForm" class="mb-6 bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 flex flex-wrap items-center justify-between gap-4 shadow-sm">
                <label for="appealRegSelect" class="text-xs font-semibold text-slate-600 dark:text-slate-300 flex items-center gap-2">
                    <span class="material-symbols-outlined text-[18px] text-blue-700 dark:text-blue-400" aria-hidden="true">swap_horiz</span>
                    Chọn hồ sơ đã chốt điểm
                </label>
                <div class="flex items-center gap-2 flex-1 max-w-xl">
                    <select name="reg_id" id="appealRegSelect" class="st-stu-control font-semibold">
                        <?php foreach ($finalizedGrades as $item):
                            $itemIsCp = (($item['topic_type'] ?? '') === 'course_project') || !empty($item['section_id']);
                            $itemPrefix = $itemIsCp
                                ? (!empty($item['course_code']) ? (string)$item['course_code'] : 'Đồ án HP')
                                : (($item['topic_type'] ?? '') === 'internship' ? 'Thực tập TN' : 'Khóa luận TN');
                            $optionLabel = $itemPrefix . ' — ' . (string)$item['topic_title'] . ' (' . number_format((float)$item['final_score'], 2) . ')';
                        ?>
                            <option value="<?= (int)$item['registration_id'] ?>" <?= (int)$item['registration_id'] === (int)$grade['registration_id'] ? 'selected' : '' ?>>
                                <?= htmlE($optionLabel) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <noscript>
                        <button type="submit" class="px-4 py-2.5 min-h-[44px] bg-blue-700 hover:bg-blue-600 text-white rounded-lg text-xs font-semibold">Chọn</button>
                    </noscript>
                </div>
            </form>
        <?php endif; ?>

        <?php if (hasFlash('success')): ?>
            <div class="mb-6 p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 flex items-center gap-3 shadow-sm">
                <span class="material-symbols-outlined text-2xl">check_circle</span>
                <p class="font-semibold text-sm"><?= htmlE(getFlash('success')) ?></p>
            </div>
        <?php endif; ?>
        <?php if (hasFlash('error')): ?>
            <div class="mb-6 p-4 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 flex items-center gap-3 shadow-sm">
                <span class="material-symbols-outlined text-2xl">error</span>
                <p class="font-semibold text-sm"><?= htmlE(getFlash('error')) ?></p>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <!-- Current Score Bento Card (Light & Dark Design System v3) -->
            <div class="lg:col-span-4 space-y-6">
                <div class="bento-card bg-white dark:bg-slate-900 rounded-xl p-6 sm:p-7 text-slate-900 dark:text-white shadow-sm border border-slate-200 dark:border-slate-800 h-full flex flex-col">
                    <p class="text-xs font-semibold text-blue-700 dark:text-blue-400 mb-2.5 m-0">
                        <?= $isCourseProject ? 'Kết quả đồ án học phần' : 'Kết quả bảo vệ' ?>
                    </p>
                    <?php if ($isCourseProject && !empty($grade['course_code'])): ?>
                        <span class="inline-block w-fit px-2.5 py-1 rounded-md bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800 text-blue-700 dark:text-blue-300 text-xs font-mono font-semibold mb-3">
                            <?= htmlE((string)$grade['course_code'] . (!empty($grade['section_code']) ? ' · ' . (string)$grade['section_code'] : '')) ?>
                        </span>
                    <?php endif; ?>
                    <h3 class="text-lg font-semibold mb-6 leading-snug text-slate-900 dark:text-white m-0"><?= htmlE($grade['topic_title']) ?></h3>

                    <div class="space-y-3 flex-1">
                        <?php if ($isCourseProject): ?>
                            <div class="flex justify-between items-center bg-slate-50 dark:bg-slate-800/60 p-4 rounded-xl border border-slate-200 dark:border-slate-700">
                                <span class="text-sm font-medium text-slate-600 dark:text-slate-300">Điểm nền nhóm</span>
                                <span class="text-lg font-semibold font-mono tabular-nums text-slate-900 dark:text-white"><?= $grade['group_base_score'] === null ? '---' : number_format((float)$grade['group_base_score'], 2) ?></span>
                            </div>
                            <div class="flex justify-between items-center bg-slate-50 dark:bg-slate-800/60 p-4 rounded-xl border border-slate-200 dark:border-slate-700">
                                <span class="text-sm font-medium text-slate-600 dark:text-slate-300">Giảng viên hướng dẫn</span>
                                <span class="text-lg font-semibold font-mono tabular-nums text-slate-900 dark:text-white"><?= $grade['supervisor_score'] === null ? 'Chưa có' : number_format((float)$grade['supervisor_score'], 2) ?></span>
                            </div>
                            <?php if ($grade['examiner_score'] !== null): ?>
                            <div class="flex justify-between items-center bg-slate-50 dark:bg-slate-800/60 p-4 rounded-xl border border-slate-200 dark:border-slate-700">
                                <span class="text-sm font-medium text-slate-600 dark:text-slate-300">Giảng viên vấn đáp</span>
                                <span class="text-lg font-semibold font-mono tabular-nums text-slate-900 dark:text-white"><?= number_format((float)$grade['examiner_score'], 2) ?></span>
                            </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="flex justify-between items-center bg-slate-50 dark:bg-slate-800/60 p-4 rounded-xl border border-slate-200 dark:border-slate-700">
                                <span class="text-sm font-medium text-slate-600 dark:text-slate-300">Giảng viên hướng dẫn</span>
                                <span class="text-lg font-semibold font-mono tabular-nums text-slate-900 dark:text-white"><?= $grade['supervisor_score'] === null ? 'Chưa có' : number_format((float)$grade['supervisor_score'], 1) ?></span>
                            </div>
                            <div class="flex justify-between items-center bg-slate-50 dark:bg-slate-800/60 p-4 rounded-xl border border-slate-200 dark:border-slate-700">
                                <span class="text-sm font-medium text-slate-600 dark:text-slate-300">Giảng viên phản biện</span>
                                <span class="text-lg font-semibold font-mono tabular-nums text-slate-900 dark:text-white"><?= $grade['examiner_score'] === null ? 'Chưa có' : number_format((float)$grade['examiner_score'], 1) ?></span>
                            </div>
                            <div class="flex justify-between items-center bg-slate-50 dark:bg-slate-800/60 p-4 rounded-xl border border-slate-200 dark:border-slate-700">
                                <span class="text-sm font-medium text-slate-600 dark:text-slate-300">Hội đồng bảo vệ</span>
                                <span class="text-lg font-semibold font-mono tabular-nums text-slate-900 dark:text-white"><?= $grade['council_score'] === null ? 'Chưa có' : number_format((float)$grade['council_score'], 1) ?></span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="pt-6 border-t border-slate-100 dark:border-slate-800 mt-6 flex items-baseline justify-between">
                        <span class="text-xs font-semibold text-blue-700 dark:text-blue-400">Điểm tổng kết</span>
                        <span class="text-4xl sm:text-5xl font-semibold font-mono tabular-nums text-blue-700 dark:text-blue-400"><?= $grade['final_score'] === null ? 'Chưa có' : number_format((float)$grade['final_score'], 1) ?></span>
                    </div>
                </div>
            </div>

            <!-- Appeal Section -->
            <div class="lg:col-span-8 space-y-6">
                <?php if ($existing_appeal): ?>
                    <?php
                    $status_meta = [
                        'pending' => [
                            'icon' => 'schedule',
                            'text' => 'Đang chờ xử lý',
                            'iconClass' => 'text-amber-600 dark:text-amber-400',
                            'badgeClass' => 'bg-amber-50 dark:bg-amber-950/50 text-amber-800 dark:text-amber-300 border-amber-200 dark:border-amber-800'
                        ],
                        'approved' => [
                            'icon' => 'verified',
                            'text' => 'Đã chấp nhận',
                            'iconClass' => 'text-emerald-600 dark:text-emerald-400',
                            'badgeClass' => 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800'
                        ],
                        'rejected' => [
                            'icon' => 'cancel',
                            'text' => 'Không được chấp thuận',
                            'iconClass' => 'text-rose-600 dark:text-rose-400',
                            'badgeClass' => 'bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-800'
                        ]
                    ];
                    $s = $status_meta[$existing_appeal['status']] ?? $status_meta['pending'];
                    ?>

                    <div class="bg-white dark:bg-slate-900 rounded-xl p-6 sm:p-8 border border-slate-200 dark:border-slate-800 shadow-sm">
                        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-6">
                            <h2 class="text-xl font-semibold text-slate-900 dark:text-white m-0 flex items-center gap-2.5">
                                <span class="material-symbols-outlined <?= $s['iconClass'] ?>" aria-hidden="true"><?= htmlE($s['icon']) ?></span>
                                Lịch sử khiếu nại
                            </h2>
                            <span class="px-3 py-1.5 <?= $s['badgeClass'] ?> text-xs font-medium rounded-md border">
                                <?= htmlE($s['text']) ?>
                            </span>
                        </div>

                        <div class="bg-slate-50 dark:bg-slate-800/70 rounded-xl p-6 border border-slate-200 dark:border-slate-700 mb-6">
                            <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-2">Lý do của bạn</p>
                            <p class="text-sm text-slate-700 dark:text-slate-200 font-medium leading-relaxed">
                                "<?= htmlE($existing_appeal['reason']) ?>"
                            </p>
                            <p class="text-xs font-mono tabular-nums text-slate-500 dark:text-slate-400 mt-4 text-right font-medium">Gửi lúc: <?= date('d/m/Y H:i', strtotime($existing_appeal['created_at'])) ?></p>
                        </div>

                        <?php if ($existing_appeal['dean_comment']): ?>
                            <div class="bg-blue-50 dark:bg-blue-950/40 rounded-xl p-6 border border-blue-200 dark:border-blue-800 flex gap-4 items-start">
                                <div class="w-11 h-11 bg-white dark:bg-slate-800 rounded-lg flex items-center justify-center border border-blue-200 dark:border-blue-800 shrink-0 shadow-sm">
                                    <span class="material-symbols-outlined text-blue-700 dark:text-blue-400 text-2xl" aria-hidden="true">account_balance</span>
                                </div>
                                <div>
                                    <p class="text-xs font-semibold text-blue-700 dark:text-blue-400 mb-1.5">Phản hồi từ Trưởng khoa</p>
                                    <p class="text-sm text-slate-800 dark:text-slate-100 font-medium leading-relaxed"><?= htmlE($existing_appeal['dean_comment']) ?></p>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php $canSubmitNewAppeal = EvaluationBridge::canStudentAppeal((int)$grade['registration_id'], $student_id); ?>
                        <?php if ($canSubmitNewAppeal): ?>
                            <button type="button" id="toggleAppealFormBtn" class="mt-6 min-h-[44px] text-blue-700 dark:text-blue-400 font-semibold text-sm hover:underline flex items-center gap-2 cursor-pointer">
                                Gửi khiếu nại mới <span class="material-symbols-outlined text-sm" aria-hidden="true">arrow_forward</span>
                            </button>
                        <?php elseif ($existing_appeal['status'] !== 'pending'): ?>
                            <p class="mt-6 text-xs text-slate-500 dark:text-slate-400 font-medium">Mỗi phiên bản chốt điểm chỉ được khiếu nại một lần. Khiếu nại tiếp theo chỉ mở lại sau khi bảng điểm được mở khóa và chốt lại.</p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php $canSubmitAppealForm = EvaluationBridge::canStudentAppeal((int)$grade['registration_id'], $student_id); ?>
                <div id="appealForm" class="<?= (!$canSubmitAppealForm || ($existing_appeal && $existing_appeal['status'] === 'pending')) ? 'hidden' : '' ?> bg-white dark:bg-slate-900 rounded-xl p-6 sm:p-8 border border-slate-200 dark:border-slate-800 shadow-sm">
                    <div>
                        <h2 class="text-xl font-semibold text-slate-900 dark:text-white mb-6 tracking-tight">Tạo đơn khiếu nại mới</h2>
                        <form method="POST" action="appeal_grade.php?reg_id=<?= (int)$grade['registration_id'] ?>" class="space-y-6">
                            <input type="hidden" name="csrf_token" value="<?= \SmartThesis\Shared\Infrastructure\Security\CsrfManager::generateToken() ?>">
                            <input type="hidden" name="reg_id" value="<?= (int)$grade['registration_id'] ?>">
                            <div>
                                <label for="appeal_reason" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-3 flex items-center gap-2">
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">edit_square</span>
                                    Chi tiết lý do phúc khảo
                                </label>
                                <textarea id="appeal_reason" name="reason" class="st-stu-control font-medium min-h-[140px]" placeholder="Hãy mô tả chi tiết lý do bạn muốn phúc khảo (VD: Sai sót trong việc cộng điểm, nhận xét không khớp với điểm số thực tế...)" required></textarea>
                            </div>

                            <div class="p-5 bg-amber-50 dark:bg-amber-950/50 rounded-xl border border-amber-200 dark:border-amber-800 flex items-start gap-4">
                                <div class="w-10 h-10 bg-white dark:bg-slate-800 rounded-lg flex items-center justify-center border border-amber-200 dark:border-amber-700 shrink-0 shadow-sm">
                                    <span class="material-symbols-outlined text-amber-600 dark:text-amber-400" aria-hidden="true">warning</span>
                                </div>
                                <div class="text-xs text-amber-800 dark:text-amber-200 font-medium leading-relaxed">
                                    <span class="block text-amber-800 dark:text-amber-300 font-semibold mb-1">Lưu ý quan trọng</span>
                                    Đơn khiếu nại sẽ được chuyển trực tiếp tới Trưởng khoa. Vui lòng đảm bảo các thông tin bạn cung cấp là chính xác và có căn cứ rõ ràng.
                                </div>
                            </div>

                            <button type="submit" name="submit_appeal" class="w-full sm:w-auto min-h-[44px] px-6 py-3 bg-blue-700 hover:bg-blue-600 text-white font-semibold rounded-lg shadow-sm transition-colors text-sm flex items-center justify-center gap-2">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">send</span>
                                Gửi yêu cầu phúc khảo
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php include '../includes/student_footer.php'; ?>
    <script>
    (function () {
        const regSelect = document.getElementById('appealRegSelect');
        const selectForm = document.getElementById('appealWorkspaceSelectForm');
        if (regSelect && selectForm) {
            regSelect.addEventListener('change', function () {
                selectForm.submit();
            });
        }
        const toggleBtn = document.getElementById('toggleAppealFormBtn');
        const appealForm = document.getElementById('appealForm');
        if (toggleBtn && appealForm) {
            toggleBtn.addEventListener('click', function () {
                appealForm.classList.toggle('hidden');
            });
        }
    })();
    </script>
</body>

</html>