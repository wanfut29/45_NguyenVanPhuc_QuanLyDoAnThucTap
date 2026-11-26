<?php
require_once '../includes/auth.php';
require_once '../config/db.php';

checkRole('student');
$student_id = currentUser();
$page_title = 'Lịch Bảo vệ & Hội đồng';

$activeWorkspace = resolveCurrentStudentWorkspace();
$forceCapstone = ($_GET['track'] ?? '') === 'thesis';
$isCourseWorkspace = !$forceCapstone && $activeWorkspace !== null && ($activeWorkspace['track_type'] ?? '') === 'course_project';

$courseSectionCtx = null;
$capstoneThesisReg = fetchOne("
    SELECT r.id
    FROM registrations r
    JOIN topics t ON r.topic_id = t.id
    WHERE r.student_id = ? AND r.status IN ('approved', 'in_progress', 'completed') AND r.section_id IS NULL AND t.type = 'thesis'
    ORDER BY r.id DESC LIMIT 1
", [$student_id]);

$reg = null;
$defense = null;
$council = [];

if ($isCourseWorkspace) {
    if (!empty($activeWorkspace['section_id'])) {
        $courseSectionCtx = \SmartThesis\Modules\Academic\Presentation\AcademicBridge::getSectionContext((int)$activeWorkspace['section_id']);
    }
} else {
    $wsRegId = ($activeWorkspace !== null && !empty($activeWorkspace['registration_id']) && in_array($activeWorkspace['track_type'] ?? '', ['thesis', 'internship'], true))
        ? (int)$activeWorkspace['registration_id']
        : null;

    if ($wsRegId !== null) {
        $reg = fetchOne("
            SELECT r.id as reg_id, t.title as topic_title, u.full_name as supervisor_name, u.academic_rank as supervisor_rank
            FROM registrations r 
            JOIN topics t ON r.topic_id = t.id 
            JOIN users u ON r.lecturer_id = u.id
            WHERE r.id = ? AND r.student_id = ? AND r.status IN ('approved', 'in_progress', 'completed') AND r.section_id IS NULL
            LIMIT 1
        ", [$wsRegId, $student_id]);
    } else {
        $reg = fetchOne("
            SELECT r.id as reg_id, t.title as topic_title, u.full_name as supervisor_name, u.academic_rank as supervisor_rank
            FROM registrations r 
            JOIN topics t ON r.topic_id = t.id 
            JOIN users u ON r.lecturer_id = u.id
            WHERE r.student_id = ? AND r.status IN ('approved', 'in_progress', 'completed') AND r.section_id IS NULL
            ORDER BY r.id DESC LIMIT 1
        ", [$student_id]);
    }

    if ($reg) {
        $defense = fetchOne("
            SELECT id, defense_date, location, dean_approval_status 
            FROM defenses 
            WHERE registration_id = ? AND deleted_at IS NULL AND status != 'cancelled' AND dean_approval_status = 'approved' 
            LIMIT 1
        ", [$reg['reg_id']]);

        if ($defense) {
            $council = fetchAll("
                SELECT u.full_name, u.academic_rank, dcm.council_role 
                FROM defense_council_members dcm 
                JOIN users u ON dcm.lecturer_id = u.id 
                WHERE dcm.defense_id = ?
                ORDER BY FIELD(dcm.council_role, 'Chủ tịch', 'Thư ký', 'Phản biện', 'Ủy viên')
            ", [$defense['id']]);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?php 
    $page_title = 'Lịch Bảo vệ & Hội đồng';
    include '../includes/student_header.php'; 
    ?>
</head>
<body class="text-slate-800 dark:text-slate-200 antialiased min-h-screen flex flex-col transition-colors duration-300">

    <!-- Navbar Glassmorphism -->
    <?php include '../includes/student_navbar.php'; ?>

    <!-- Main Content -->
    <main class="flex-1 w-full container mx-auto px-4 sm:px-6 py-10 pb-28 md:pb-12 max-w-[1200px]">
        
        <!-- Standard Page Head -->
        <div class="st-page-head">
            <div class="space-y-1.5">
                <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400 font-medium">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">school</span>
                    <span>Hành trình tốt nghiệp</span>
                    <span class="material-symbols-outlined text-[14px]" aria-hidden="true">chevron_right</span>
                    <span class="text-blue-700 dark:text-blue-400 font-semibold">Lịch bảo vệ</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight m-0">Lịch bảo vệ và hội đồng</h1>
                <p class="text-slate-500 dark:text-slate-400 text-sm max-w-2xl leading-relaxed font-medium m-0">Thông tin chi tiết về thời gian, địa điểm và các thành viên hội đồng đánh giá sản phẩm của bạn.</p>
            </div>
            <?php if ($reg): ?>
            <div class="shrink-0">
                <a href="results.php?reg_id=<?= (int)$reg['reg_id'] ?>" class="inline-flex items-center gap-2 px-4 py-2.5 min-h-[44px] bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-semibold rounded-lg hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors text-xs no-underline shadow-sm">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">verified</span> Xem kết quả
                </a>
            </div>
            <?php endif; ?>
        </div>

        <?php if ($isCourseWorkspace): ?>
            <?php
            $cpMode = (string)($courseSectionCtx['grading_mode'] ?? 'SUPERVISOR_ONLY');
            $cpCourseHref = 'course-projects.php' . (!empty($activeWorkspace['section_id']) ? '?section_id=' . (int)$activeWorkspace['section_id'] : '');
            $cpResultsHref = 'results.php' . (!empty($activeWorkspace['registration_id']) ? '?reg_id=' . (int)$activeWorkspace['registration_id'] : '');
            ?>
            <div class="bento-card p-6 sm:p-8 rounded-xl shadow-sm space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                    <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center border border-blue-200 shrink-0">
                        <span class="material-symbols-outlined text-[24px]">layers</span>
                    </div>
                    <div>
                        <span class="inline-block px-2.5 py-1 rounded-md bg-blue-50 text-blue-700 text-xs font-medium border border-blue-200 mb-1.5">
                            Đồ án Học phần Tín chỉ • <?= htmlE($cpMode) ?>
                        </span>
                        <h4 class="text-xl font-semibold text-slate-900 dark:text-white m-0">Không áp dụng Hội đồng Bảo vệ QĐ 339</h4>
                    </div>
                </div>
                <p class="text-slate-600 dark:text-slate-300 text-sm leading-relaxed font-medium max-w-3xl m-0">
                    Workspace hiện tại (<strong><?= htmlE($activeWorkspace['label'] ?? 'Đồ án học phần') ?></strong>) thuộc chương trình Đồ án học phần tín chỉ.
                    Kết quả được đánh giá trực tiếp bởi Giảng viên phụ trách lớp học phần hoặc Hội đồng 2 giảng viên vấn đáp theo chế độ <strong>SUPERVISOR_ONLY / DUAL_EXAMINER</strong>, không tổ chức lịch bảo vệ Hội đồng Tốt nghiệp theo QĐ 339.
                </p>
                <div class="flex flex-wrap items-center gap-3 pt-2">
                    <a href="<?= htmlE($cpCourseHref) ?>" class="inline-flex items-center gap-2 px-4 py-2.5 min-h-[44px] bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 font-semibold rounded-lg hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors text-xs no-underline">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">layers</span> Không gian đồ án học phần
                    </a>
                    <a href="<?= htmlE($cpResultsHref) ?>" class="inline-flex items-center gap-2 px-4 py-2.5 min-h-[44px] bg-blue-700 text-white font-semibold rounded-lg hover:bg-blue-600 transition-colors text-xs no-underline">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">verified</span> Xem kết quả điểm
                    </a>
                    <?php if ($capstoneThesisReg): ?>
                    <a href="defense-schedule.php?reg_id=<?= (int)$capstoneThesisReg['id'] ?>&amp;track=thesis" class="inline-flex items-center gap-2 px-4 py-2.5 min-h-[44px] bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-semibold rounded-lg hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors text-xs no-underline">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">school</span> Xem lịch bảo vệ KLTN
                    </a>
                    <?php endif; ?>
                </div>
            </div>

        <?php elseif (!$reg): ?>
            <!-- No Registration State -->
            <div class="bento-card p-12 rounded-xl text-center shadow-sm">
                <div class="w-20 h-20 bg-slate-50 dark:bg-slate-800 rounded-xl flex items-center justify-center mx-auto mb-6 border border-slate-200 dark:border-slate-700">
                    <span class="material-symbols-outlined text-[40px] text-slate-400">event_busy</span>
                </div>
                <h4 class="text-xl font-semibold text-slate-900 dark:text-white mb-2">Chưa có thông tin đề tài</h4>
                <p class="text-slate-500 dark:text-slate-400 text-sm font-medium max-w-md mx-auto mb-8">Bạn cần được duyệt đăng ký đề tài trước khi hệ thống có thể xếp lịch bảo vệ.</p>
                <a href="topics.php" class="inline-flex items-center gap-2 px-5 py-2.5 min-h-[44px] bg-blue-700 hover:bg-blue-600 text-white font-semibold rounded-lg shadow-sm transition-colors text-sm">
                    <span class="material-symbols-outlined text-[18px]">explore</span> Khám phá đề tài
                </a>
            </div>

        <?php elseif (!$defense): ?>
            <!-- No Defense Schedule State -->
            <div class="bento-card p-12 rounded-xl text-center shadow-sm">
                <div class="w-20 h-20 bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800 rounded-xl flex items-center justify-center mx-auto mb-6">
                    <span class="material-symbols-outlined text-[40px] text-amber-600 dark:text-amber-400">schedule</span>
                </div>
                <h4 class="text-xl font-semibold text-slate-900 dark:text-white mb-3">Đang đợi xếp lịch hội đồng</h4>
                <p class="text-slate-500 dark:text-slate-400 max-w-md mx-auto mb-6 text-sm font-medium leading-relaxed">
                    Khi bạn hoàn tất nộp sản phẩm cuối kỳ, Giáo vụ khoa sẽ tiến hành thành lập Hội đồng và xếp lịch bảo vệ cho bạn. 
                </p>
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-lg bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800 text-xs font-medium text-amber-800 dark:text-amber-300">
                    <span class="w-2 h-2 rounded-full bg-amber-600"></span>
                    <span>Bạn sẽ nhận được thông báo ngay khi có lịch chính thức.</span>
                </div>
            </div>

        <?php else: ?>
            <!-- Defense Scheduled State -->
            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
                
                <!-- Left Column: Detailed Info -->
                <div class="xl:col-span-2 space-y-6">
                    
                    <!-- Main Schedule Card (Light & Dark Design System v3) -->
                    <div class="bento-card bg-white dark:bg-slate-900 rounded-xl p-6 sm:p-7 text-slate-900 dark:text-white shadow-sm border border-slate-200 dark:border-slate-800">
                        <div>
                            <div class="flex flex-wrap items-center gap-2.5 mb-6">
                                <?php if ($defense['dean_approval_status'] === 'approved'): ?>
                                    <span class="px-3 py-1 bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 text-xs font-semibold rounded-md flex items-center gap-1.5">
                                        <span class="material-symbols-outlined text-[14px]" aria-hidden="true">verified</span> Chính thức
                                    </span>
                                <?php else: ?>
                                    <span class="px-3 py-1 bg-amber-50 dark:bg-amber-950/50 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800 text-xs font-semibold rounded-md flex items-center gap-1.5">
                                        <span class="material-symbols-outlined text-[14px]" aria-hidden="true">pending</span> Chờ duyệt lịch
                                    </span>
                                <?php endif; ?>
                                <span class="px-3 py-1 bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-mono font-medium rounded-md border border-slate-200 dark:border-slate-700">DEF-<?= $defense['id'] ?></span>
                            </div>

                            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-end">
                                <div>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 font-medium mb-2 m-0">Thời gian bảo vệ</p>
                                    <div class="flex items-baseline gap-4 mb-1.5">
                                        <p class="text-4xl sm:text-5xl font-semibold font-mono tabular-nums tracking-tight text-blue-700 dark:text-blue-400 m-0"><?= date('H:i', strtotime($defense['defense_date'])) ?></p>
                                    </div>
                                    <div class="text-base font-semibold text-slate-700 dark:text-slate-200 font-mono tabular-nums">
                                        <?= date('l, d/m/Y', strtotime($defense['defense_date'])) ?>
                                    </div>
                                    
                                    <div class="mt-5 p-4 bg-slate-50 dark:bg-slate-800/60 rounded-xl border border-slate-200 dark:border-slate-700 flex items-center gap-3.5">
                                        <div class="w-11 h-11 bg-blue-700 rounded-lg flex items-center justify-center shrink-0">
                                            <span class="material-symbols-outlined text-white text-[22px]" aria-hidden="true">map</span>
                                        </div>
                                        <div>
                                            <p class="text-xs text-slate-500 dark:text-slate-400 font-medium mb-0.5 m-0">Địa điểm (phòng)</p>
                                            <p class="text-base font-semibold text-slate-900 dark:text-white m-0"><?= htmlE($defense['location']) ?></p>
                                        </div>
                                    </div>
                                </div>

                                <div>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 font-medium mb-2 m-0">Ghi chú quan trọng</p>
                                    <p class="text-sm text-slate-700 dark:text-slate-200 leading-relaxed font-medium bg-slate-50 dark:bg-slate-800/60 p-4 rounded-xl border border-slate-200 dark:border-slate-700 text-left m-0">
                                        Vui lòng có mặt trước ít nhất 15 phút tại <strong class="text-slate-900 dark:text-white"><?= htmlE($defense['location']) ?></strong> để làm thủ tục chuẩn bị. Thời lượng thuyết trình dự kiến 15–20 phút/sinh viên.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Council Section -->
                    <div class="bento-card p-6 sm:p-8 rounded-xl">
                        <h3 class="text-lg font-semibold text-slate-900 dark:text-white mb-6 flex items-center gap-3">
                            <span class="w-9 h-9 bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 rounded-lg flex items-center justify-center border border-blue-200 dark:border-blue-800">
                                <span class="material-symbols-outlined text-[20px]">groups</span>
                            </span>
                            Hội đồng đánh giá
                        </h3>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <?php 
                            $role_icons = [
                                'Chủ tịch' => 'workspace_premium',
                                'Thư ký' => 'history_edu',
                                'Phản biện' => 'gavel',
                                'Ủy viên' => 'person_check'
                            ];
                            $role_colors = [
                                'Chủ tịch' => 'bg-blue-700',
                                'Thư ký' => 'bg-slate-700',
                                'Phản biện' => 'bg-amber-600',
                                'Ủy viên' => 'bg-emerald-600'
                            ];
                            foreach ($council as $m): 
                                $roleColor = $role_colors[$m['council_role']] ?? 'bg-slate-600';
                                $roleIcon = $role_icons[$m['council_role']] ?? 'person';
                            ?>
                                <div class="bg-slate-50 dark:bg-slate-800 p-5 rounded-xl border border-slate-200 dark:border-slate-700 shadow-sm">
                                    <div class="flex items-center gap-3.5">
                                        <div class="w-11 h-11 rounded-lg <?= $roleColor ?> text-white flex items-center justify-center shrink-0">
                                            <span class="material-symbols-outlined text-[22px]"><?= $roleIcon ?></span>
                                        </div>
                                        <div>
                                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-0.5"><?= htmlE($m['council_role']) ?></p>
                                            <h4 class="text-sm font-semibold text-slate-900 dark:text-white leading-tight">
                                                <?= htmlE(formatAcademicName($m['academic_rank'] ?? null, $m['full_name'] ?? '')) ?>
                                            </h4>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Context/Recommendations -->
                <div class="space-y-6">
                    
                    <!-- Topic Card -->
                    <div class="bento-card p-6 rounded-xl">
                        <h5 class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-3 flex items-center gap-2">
                            <span class="material-symbols-outlined text-[16px] text-blue-700 dark:text-blue-400">sell</span> Đề tài của bạn
                        </h5>
                        
                        <h2 class="text-lg font-semibold text-slate-900 dark:text-white leading-snug mb-6">
                            <?= htmlE($reg['topic_title']) ?>
                        </h2>

                        <div class="p-4 bg-slate-50 dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700">
                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-2.5">Giảng viên hướng dẫn</p>
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-lg bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 flex items-center justify-center font-semibold border border-blue-200 dark:border-blue-800">
                                    <?= htmlE(mb_strtoupper(mb_substr((string)$reg['supervisor_name'], 0, 1, 'UTF-8'), 'UTF-8')) ?>
                                </div>
                                <div>
                                    <p class="text-sm font-semibold text-slate-900 dark:text-white leading-none mb-1">
                                        <?= htmlE($reg['supervisor_rank'] ? $reg['supervisor_rank'] . '. ' : '') ?><?= htmlE($reg['supervisor_name']) ?>
                                    </p>
                                    <p class="text-xs font-medium text-blue-700 dark:text-blue-400">Giảng viên hướng dẫn</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Preparation Checklist -->
                    <div class="bento-card p-6 rounded-xl">
                        <h5 class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-4 flex items-center gap-2">
                            <span class="material-symbols-outlined text-[16px]">fact_check</span> Danh mục chuẩn bị
                        </h5>
                        
                        <div class="space-y-3">
                            <div class="flex items-start gap-3 p-2.5 hover:bg-slate-50 dark:hover:bg-slate-800 rounded-lg transition-colors">
                                <div class="w-6 h-6 rounded-md bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0 border border-emerald-200 mt-0.5">
                                    <span class="material-symbols-outlined text-[16px]">check</span>
                                </div>
                                <p class="text-sm font-medium text-slate-700 dark:text-slate-200 leading-snug">Slide thuyết trình chuyên nghiệp (PPT/PDF)</p>
                            </div>
                            <div class="flex items-start gap-3 p-2.5 hover:bg-slate-50 dark:hover:bg-slate-800 rounded-lg transition-colors">
                                <div class="w-6 h-6 rounded-md bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0 border border-emerald-200 mt-0.5">
                                    <span class="material-symbols-outlined text-[16px]">check</span>
                                </div>
                                <p class="text-sm font-medium text-slate-700 dark:text-slate-200 leading-snug">Sản phẩm demo hoạt động ổn định trên laptop</p>
                            </div>
                            <div class="flex items-start gap-3 p-2.5 hover:bg-slate-50 dark:hover:bg-slate-800 rounded-lg transition-colors">
                                <div class="w-6 h-6 rounded-md bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0 border border-emerald-200 mt-0.5">
                                    <span class="material-symbols-outlined text-[16px]">check</span>
                                </div>
                                <p class="text-sm font-medium text-slate-700 dark:text-slate-200 leading-snug">Trang phục lịch sự, chỉnh tề (Đồng phục/Sơ mi)</p>
                            </div>
                            <div class="flex items-start gap-3 p-2.5 hover:bg-slate-50 dark:hover:bg-slate-800 rounded-lg transition-colors">
                                <div class="w-6 h-6 rounded-md bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0 border border-emerald-200 mt-0.5">
                                    <span class="material-symbols-outlined text-[16px]">check</span>
                                </div>
                                <p class="text-sm font-medium text-slate-700 dark:text-slate-200 leading-snug">Có mặt sớm 15–30 phút để kiểm tra thiết bị kết nối</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <?php include '../includes/student_footer.php'; ?>
</body>
</html>
