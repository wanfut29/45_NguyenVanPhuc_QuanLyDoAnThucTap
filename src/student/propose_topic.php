<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
checkRole('student');
checkDefensePhaseLock();
$student_id = currentUser();
$page_title = 'Tự đề xuất Đề tài';

$activeWorkspace = resolveCurrentStudentWorkspace();
$explicitSectionParam = array_key_exists('section_id', $_GET)
    ? (int)$_GET['section_id']
    : (array_key_exists('section_id', $_POST) ? (int)$_POST['section_id'] : null);

$sectionId = null;
if ($explicitSectionParam !== null) {
    $sectionId = $explicitSectionParam > 0 ? $explicitSectionParam : null;
} elseif ($activeWorkspace !== null && ($activeWorkspace['track_type'] ?? '') === 'course_project' && !empty($activeWorkspace['section_id'])) {
    $sectionId = (int)$activeWorkspace['section_id'];
}

$enrolledSections = \SmartThesis\Modules\Academic\Presentation\AcademicBridge::listStudentEnrolledSections((int)$student_id);
$sectionCtx = null;
$isCourseProjectMode = false;

if ($sectionId !== null) {
    $isEnrolled = \SmartThesis\Modules\Academic\Presentation\AcademicBridge::isStudentEnrolledInSection((int)$student_id, $sectionId);
    $sectionCtx = \SmartThesis\Modules\Academic\Presentation\AcademicBridge::getSectionContext($sectionId);
    if (!$isEnrolled || !$sectionCtx) {
        if ($explicitSectionParam !== null && $explicitSectionParam > 0) {
            setFlash('error', 'Bạn chưa được ghi danh vào lớp học phần này hoặc lớp học phần không tồn tại.');
            redirect('course-projects.php');
        }
        $sectionId = null;
        $sectionCtx = null;
    } else {
        $isCourseProjectMode = true;
    }
}

if ($isCourseProjectMode) {
    $is_eligible = 1;
    $activeSectionReg = \SmartThesis\Modules\Registration\Presentation\RegistrationBridge::getActiveRegistrationByStudentId((int)$student_id, $sectionId);
    $has_active = $activeSectionReg !== null;
    $active_project = $activeSectionReg
        ? ['type' => 'course_project', 'status' => $activeSectionReg->getStatus()->getValue()]
        : null;
} else {
    // 1. KIỂM TRA ĐẶC QUYỀN (Ủy quyền qua AcademicBridge)
    $is_eligible = \SmartThesis\Modules\Academic\Presentation\AcademicBridge::isStudentEligibleForThesis($student_id) ? 1 : 0;
    $is_internship_eligible = \SmartThesis\Modules\Academic\Presentation\AcademicBridge::isStudentEligibleForInternship($student_id) ? 1 : 0;
    $has_active = hasActiveProject();
    $active_project = getActiveProject();
}


// Xử lý gửi đề xuất
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['propose_topic'])) {
    if (!\SmartThesis\Shared\Infrastructure\Security\CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        http_response_code(403);
        exit('Lỗi bảo mật.');
    }

    $title = trim($_POST['title']);
    $desc = trim($_POST['description']);
    $lecturer_id = (int)($_POST['lecturer_id'] ?? 0);

    if ($isCourseProjectMode) {
        if ($lecturer_id <= 0 && !empty($sectionCtx['lecturer_id'])) {
            $lecturer_id = (int)$sectionCtx['lecturer_id'];
        }
        $proposeResult = \SmartThesis\Modules\Topics\Presentation\TopicBridge::proposeCourseTopic((int)$student_id, (int)$sectionId, [
            'title'       => $title,
            'description' => $desc,
            'lecturer_id' => $lecturer_id,
        ]);

        if (!$proposeResult->isSuccess()) {
            setFlash('error', $proposeResult->getError());
            redirect('propose_topic.php?section_id=' . (int)$sectionId);
        }

        setFlash('success', 'Đã gửi đề xuất đề tài đồ án học phần thành công! Vui lòng chờ Giảng viên xem xét và phê duyệt.');
        redirect('course-projects.php?section_id=' . (int)$sectionId);
    }

    // Ủy quyền cho TopicsBridge::proposeTopic (M4 Architecture)
    $proposeResult = \SmartThesis\Modules\Topics\Presentation\TopicBridge::proposeTopic([
        'title'       => $title,
        'description' => $desc,
        'lecturer_id' => $lecturer_id,
        'type'        => $_POST['type'] ?? 'thesis',
    ], $student_id);

    if (!$proposeResult->isSuccess()) {
        setFlash('error', $proposeResult->getError());
        redirect('propose_topic.php');
    }

    setFlash('success', 'Đã gửi đề xuất thành công! Vui lòng chờ Giảng viên xem xét và phê duyệt.');
    redirect('my-registration.php');
}

// Lấy danh sách GV đang hoạt động để sinh viên chọn
$lecturers = fetchAll("SELECT id, full_name, academic_rank FROM users WHERE role = 'lecturer' AND is_active = 1 AND account_status = 'active' AND is_deleted = 0 AND deleted_at IS NULL ORDER BY full_name ASC");
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <?php 
    $page_title = 'Tự đề xuất Đề tài';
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
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">psychology</span>
                    <span>Đề xuất đề tài</span>
                </p>
                <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight m-0">Tự đề xuất đề tài</h1>
                <p class="text-slate-500 dark:text-slate-400 text-sm font-normal leading-relaxed max-w-2xl mt-1.5 mb-0">Khởi tạo chủ đề cá nhân và gửi trực tiếp đến giảng viên để xét duyệt.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a href="<?= $isCourseProjectMode ? ('course-projects.php?section_id=' . (int)$sectionId) : 'topics.php' ?>" class="px-4 py-2.5 min-h-[44px] inline-flex items-center gap-1.5 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold rounded-lg shadow-sm transition-colors no-underline">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_back</span>
                    <span><?= $isCourseProjectMode ? 'Quay lại lớp học phần' : 'Kho đề tài' ?></span>
                </a>
            </div>
        </header>

        <?php if (!empty($enrolledSections)): ?>
        <nav class="st-switcher mb-6" aria-label="Phạm vi đề xuất đề tài">
            <div class="st-switcher-head">
                <span class="text-xs font-semibold text-slate-600 dark:text-slate-300">Phạm vi đề xuất đề tài</span>
                <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-[11px] font-mono font-semibold text-slate-700 dark:text-slate-200 tabular-nums"><?= count($enrolledSections) + 1 ?> phạm vi</span>
            </div>
            <div class="st-switcher-grid">
                <a href="propose_topic.php?section_id=0"
                   class="st-switcher-card <?= !$isCourseProjectMode ? 'is-active' : '' ?>"
                   <?= !$isCourseProjectMode ? 'aria-current="page"' : '' ?>
                   title="Khóa luận / Thực tập TN">
                    <div class="st-switcher-card-body">
                        <div class="st-switcher-card-top">
                            <span class="st-switcher-code is-capstone">Tốt nghiệp</span>
                        </div>
                        <span class="st-switcher-title">Khóa luận / Thực tập TN</span>
                    </div>
                </a>
                <?php foreach ($enrolledSections as $sec):
                    $secIdVal = (int)($sec['section_id'] ?? $sec['id'] ?? 0);
                    $isActiveSec = $isCourseProjectMode && $secIdVal === (int)$sectionId;
                    $secCodePill = trim((string)($sec['course_code'] ?? '') . (!empty($sec['section_code']) ? ' · ' . (string)$sec['section_code'] : ''));
                    $secNameTitle = !empty($sec['course_name']) ? (string)$sec['course_name'] : 'Đồ án học phần';
                ?>
                <a href="propose_topic.php?section_id=<?= $secIdVal ?>"
                   class="st-switcher-card <?= $isActiveSec ? 'is-active' : '' ?>"
                   <?= $isActiveSec ? 'aria-current="page"' : '' ?>
                   title="<?= htmlE($secCodePill . ' — ' . $secNameTitle) ?>">
                    <div class="st-switcher-card-body">
                        <div class="st-switcher-card-top">
                            <span class="st-switcher-code"><?= htmlE($secCodePill !== '' ? $secCodePill : 'Đồ án HP') ?></span>
                        </div>
                        <span class="st-switcher-title"><?= htmlE($secNameTitle) ?></span>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </nav>
        <?php endif; ?>

        <?php if (hasFlash('success')): ?>
            <div class="bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 rounded-xl p-4 flex items-center gap-3 mb-6 shadow-sm">
                <span class="material-symbols-outlined text-emerald-600 dark:text-emerald-400 bg-white dark:bg-slate-800 p-1 rounded-lg" aria-hidden="true">check_circle</span>
                <span class="font-semibold text-sm"><?= htmlE(getFlash('success')) ?></span>
            </div>
        <?php endif; ?>
        <?php if (hasFlash('error')): ?>
            <div class="bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 rounded-xl p-4 flex items-center gap-3 mb-6 shadow-sm">
                <span class="material-symbols-outlined text-rose-600 dark:text-rose-400 bg-white dark:bg-slate-800 p-1 rounded-lg" aria-hidden="true">error</span>
                <span class="font-semibold text-sm"><?= htmlE(getFlash('error')) ?></span>
            </div>
        <?php endif; ?>

        <div class="flex flex-col lg:flex-row gap-8 items-start mb-10">
            <div class="w-full lg:w-8/12 bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-6 md:p-8">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900 dark:text-white mb-6 flex items-center gap-3">
                        <span class="w-10 h-10 rounded-lg bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 flex items-center justify-center border border-blue-200 dark:border-blue-800 shrink-0">
                            <span class="material-symbols-outlined text-[22px]" aria-hidden="true">edit_document</span>
                        </span>
                        Biểu mẫu đề xuất
                    </h2>

                    <?php if ($isCourseProjectMode && $sectionCtx): ?>
                        <div class="mb-6 p-4 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800 text-slate-900 dark:text-slate-100 flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p class="text-xs font-semibold text-blue-700 dark:text-blue-400 m-0">Lớp học phần Đồ án tín chỉ</p>
                                <p class="text-sm font-semibold m-0 mt-0.5"><?= htmlE((string)($sectionCtx['course_code'] ?? '') . ' — ' . (string)($sectionCtx['course_name'] ?? '') . ' (' . (string)($sectionCtx['section_code'] ?? '') . ')') ?></p>
                            </div>
                            <span class="px-3 py-1 rounded-md bg-white dark:bg-slate-800 border border-blue-200 dark:border-blue-800 text-xs font-semibold text-blue-700 dark:text-blue-300">Không yêu cầu điều kiện KLTN</span>
                        </div>
                    <?php endif; ?>

                    <?php if ($has_active): ?>
                        <div class="p-8 bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800 rounded-xl text-center mb-6">
                            <span class="material-symbols-outlined text-blue-700 dark:text-blue-400 text-[44px] mb-3 block" aria-hidden="true">lock_person</span>
                            <h3 class="text-lg font-semibold text-slate-900 dark:text-white mb-2 tracking-tight">Tính năng đã được khóa</h3>
                            <p class="text-sm font-medium text-slate-600 dark:text-slate-300 max-w-md mx-auto mb-6">Bạn hiện đang có một dự án <strong><?= $isCourseProjectMode ? 'Đồ án Học phần' : ($active_project['type'] == 'thesis' ? 'Khóa luận' : 'Thực tập') ?></strong> (<?= $active_project['status'] == 'pending' ? 'đang chờ duyệt' : 'đã được duyệt' ?>). Bạn không thể đề xuất thêm đề tài khác.</p>
                            <a href="<?= $isCourseProjectMode ? ('course-projects.php?section_id=' . (int)$sectionId) : 'my-registration.php' ?>" class="inline-flex items-center gap-2 px-5 py-2.5 min-h-[44px] bg-blue-700 hover:bg-blue-600 text-white font-semibold rounded-lg shadow-sm transition-colors text-sm">Xem chi tiết tiến độ</a>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="<?= $isCourseProjectMode ? ('propose_topic.php?section_id=' . (int)$sectionId) : 'propose_topic.php' ?>" class="<?= $has_active ? 'opacity-40 pointer-events-none' : '' ?>">
                        <?= \SmartThesis\Shared\Infrastructure\Security\CsrfManager::getFieldHtml() ?>
                        <?php if ($isCourseProjectMode): ?>
                            <input type="hidden" name="section_id" value="<?= (int)$sectionId ?>">
                        <?php endif; ?>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                            <div>
                                <label for="propose_lecturer_id" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-2 flex items-center gap-1.5">
                                    <span class="material-symbols-outlined text-[15px]" aria-hidden="true">person</span> Giảng viên nhận đề xuất
                                </label>
                                <select id="propose_lecturer_id" name="lecturer_id" class="st-stu-control font-medium cursor-pointer" required>
                                    <option value="">-- Chọn giảng viên --</option>
                                    <?php foreach ($lecturers as $gv): ?>
                                        <option value="<?= (int)$gv['id'] ?>" <?= ($isCourseProjectMode && !empty($sectionCtx['lecturer_id']) && (int)$gv['id'] === (int)$sectionCtx['lecturer_id']) ? 'selected' : '' ?>><?= htmlE(formatAcademicName($gv['academic_rank'] ?? null, $gv['full_name'] ?? '')) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div>
                                <label for="propose_topic_type" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-2 flex items-center gap-1.5">
                                    <span class="material-symbols-outlined text-[15px]" aria-hidden="true">category</span> Loại hình đào tạo
                                </label>
                                <select id="propose_topic_type" name="type" class="st-stu-control font-medium cursor-pointer <?= ($isCourseProjectMode || $is_eligible) ? '' : 'pointer-events-none opacity-60' ?>" required>
                                    <?php if ($isCourseProjectMode): ?>
                                        <option value="course_project" selected>Đồ án Học phần (Tín chỉ)</option>
                                    <?php elseif ($is_eligible == 1): ?>
                                        <option value="thesis">Đồ án Tốt nghiệp (ĐATN)</option>
                                        <option value="internship">Thực tập Tốt nghiệp (TTTN)</option>
                                    <?php else: ?>
                                        <option value="internship" selected>Thực tập Tốt nghiệp (TTTN) - Bắt buộc</option>
                                    <?php endif; ?>
                                </select>
                            </div>
                        </div>

                        <div class="mb-6">
                            <label for="propose_topic_title" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-2 flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[15px]" aria-hidden="true">title</span> Tên đề tài đề xuất
                            </label>
                            <input id="propose_topic_title" type="text" name="title" class="st-stu-control font-medium placeholder:text-slate-400" required placeholder="VD: Xây dựng hệ thống quản lý học vụ thông minh...">
                        </div>

                        <div class="mb-8">
                            <label for="propose_topic_desc" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-2 flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[15px]" aria-hidden="true">description</span> Mô tả và mục tiêu dự kiến
                            </label>
                            <textarea id="propose_topic_desc" name="description" class="st-stu-control placeholder:text-slate-400 resize-none" rows="6" required placeholder="Cung cấp tóm tắt về công nghệ, kết quả dự kiến đạt được để giảng viên có cơ sở phê duyệt..."></textarea>
                        </div>

                        <div class="border-t border-slate-200 dark:border-slate-800 pt-6 flex justify-end">
                            <input type="hidden" name="propose_topic" value="1">
                            <button type="submit" class="w-full sm:w-auto min-h-[44px] px-6 py-3 bg-blue-700 hover:bg-blue-600 text-white font-semibold rounded-lg shadow-sm transition-colors outline-none flex items-center justify-center gap-2 text-sm">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">send</span> Gửi đề xuất đến giảng viên
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="w-full lg:w-4/12 flex flex-col gap-6">
                <div class="bento-card bg-white dark:bg-slate-900 rounded-xl p-6 text-slate-900 dark:text-slate-100 shadow-sm border border-slate-200 dark:border-slate-800">
                    <div class="flex items-center gap-3 mb-5">
                        <div class="w-10 h-10 rounded-lg bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-blue-800 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">lightbulb</span>
                        </div>
                        <h2 class="font-semibold text-lg text-slate-900 dark:text-white m-0">Quy trình xử lý</h2>
                    </div>
                    <ul class="space-y-4">
                        <li class="flex items-start gap-3">
                            <span class="flex items-center justify-center w-7 h-7 rounded-lg bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 text-xs font-mono font-semibold tabular-nums shrink-0 mt-0.5 border border-blue-200 dark:border-blue-800">1</span>
                            <p class="text-sm font-normal text-slate-600 dark:text-slate-300 leading-relaxed m-0">Sinh viên chuẩn bị kỹ tên đề tài và liên hệ trao đổi trước với giảng viên mục tiêu.</p>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="flex items-center justify-center w-7 h-7 rounded-lg bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 text-xs font-mono font-semibold tabular-nums shrink-0 mt-0.5 border border-blue-200 dark:border-blue-800">2</span>
                            <p class="text-sm font-normal text-slate-600 dark:text-slate-300 leading-relaxed m-0">Sau khi điền form, hệ thống sẽ ẩn đề tài này khỏi kho chung và gửi trực tiếp cho Giảng viên.</p>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="flex items-center justify-center w-7 h-7 rounded-lg bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 text-xs font-mono font-semibold tabular-nums shrink-0 mt-0.5 border border-blue-200 dark:border-blue-800">3</span>
                            <p class="text-sm font-normal text-slate-600 dark:text-slate-300 leading-relaxed m-0">Nếu Giảng viên từ chối, sinh viên phải quay lại bước chọn đề tài có sẵn hoặc đề xuất lại.</p>
                        </li>
                    </ul>

                    <?php if ($is_eligible == 0): ?>
                        <div class="mt-6 bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 p-4 rounded-xl flex items-start gap-3">
                            <span class="material-symbols-outlined shrink-0 text-amber-600 dark:text-amber-400" aria-hidden="true">info</span>
                            <p class="text-xs font-medium leading-relaxed m-0 text-amber-800 dark:text-amber-200">GPA / Tín chỉ của bạn hiện chưa đủ để làm ĐATN. Tính năng đã bị giới hạn chỉ dành cho <strong>Thực tập Tốt nghiệp</strong>.</p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="bento-card p-6 rounded-xl border border-slate-200 dark:border-slate-800">
                    <h5 class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-3 flex items-center gap-2">
                        <span class="material-symbols-outlined text-[16px] text-blue-700 dark:text-blue-400">verified_user</span> Lưu ý bảo mật
                    </h5>
                    <p class="text-xs text-slate-600 dark:text-slate-400 font-medium leading-relaxed">Hệ thống áp dụng cơ chế xác thực <strong class="text-slate-800 dark:text-slate-200">Anti-Duplicate AST</strong> để tránh việc trùng lặp ý tưởng với các niên khóa trước.</p>
                </div>
            </div>
        </div>
    </main>

    <?php include '../includes/student_footer.php'; ?>
</body>
</html>
