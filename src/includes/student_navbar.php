<?php
$current_page = basename($_SERVER['PHP_SELF']);

$student_id = (int)($_SESSION['user_id'] ?? 0);
$nav_reg_type = null;
$has_graduated_capstone = false;
$nav_workspaces = [];
$nav_active_workspace = null;

if ($student_id > 0) {
    // 1. Kiểm tra tốt nghiệp CHỈ áp dụng cho KLTN / Thực tập tốt nghiệp (t.type IN ('thesis', 'internship'))
    $grad_reg = fetchOne("
        SELECT r.id, r.status, r.grading_status, g.final_score, t.type as prog_type
        FROM registrations r
        LEFT JOIN grades g ON r.id = g.registration_id
        LEFT JOIN topics t ON r.topic_id = t.id
        WHERE r.student_id = ?
          AND t.type IN ('thesis', 'internship')
          AND r.section_id IS NULL
          AND (r.status = 'completed' OR r.grading_status = 'finalized' OR (g.final_score IS NOT NULL AND g.final_score >= 5.0))
        ORDER BY r.id DESC LIMIT 1
    ", [$student_id]);

    $grad_fallback_type = null;
    if ($grad_reg && ($grad_reg['status'] === 'completed' || $grad_reg['grading_status'] === 'finalized' || ($grad_reg['final_score'] !== null && (float)$grad_reg['final_score'] >= 5.0))) {
        $has_graduated_capstone = true;
        $grad_fallback_type = $grad_reg['prog_type'] ?? 'thesis';
    } else {
        $b2b_done = fetchOne("
            SELECT 'internship' as type, status, grading_status
            FROM enterprise_internships
            WHERE student_id = ? AND (status = 'completed' OR grading_status = 'finalized')
            ORDER BY id DESC LIMIT 1
        ", [$student_id]);
        if ($b2b_done) {
            $has_graduated_capstone = true;
            $grad_fallback_type = 'internship';
        }
    }

    if (function_exists('getStudentWorkspaces')) {
        $nav_workspaces = getStudentWorkspaces();
    }
    if (function_exists('resolveCurrentStudentWorkspace')) {
        $nav_active_workspace = resolveCurrentStudentWorkspace();
    }

    if ($nav_active_workspace !== null) {
        $rawTrack = (string)($nav_active_workspace['track_type'] ?? '');
        $nav_reg_type = $rawTrack === 'b2b' ? 'internship' : ($rawTrack !== '' ? $rawTrack : null);
    } elseif ($has_graduated_capstone) {
        $nav_reg_type = $grad_fallback_type;
    } elseif (!isset($_SESSION['nav_reg_type']) || isset($_GET['refresh_nav'])) {
        $nav_reg_data = fetchOne("
            SELECT t.type
            FROM registrations r
            JOIN topics t ON r.topic_id = t.id
            WHERE r.student_id = ? AND r.status IN ('approved', 'in_progress')
            ORDER BY (r.section_id IS NULL) DESC, r.id DESC
            LIMIT 1
        ", [$student_id]);

        if ($nav_reg_data) {
            $_SESSION['nav_reg_type'] = $nav_reg_data['type'];
        } else {
            $b2b = fetchOne("
                SELECT 'internship' as type
                FROM enterprise_internships
                WHERE student_id = ? AND status IN ('ongoing', 'completed')
                LIMIT 1
            ", [$student_id]);
            $_SESSION['nav_reg_type'] = $b2b ? 'internship' : null;
        }
        $nav_reg_type = $_SESSION['nav_reg_type'] ?? null;
    } else {
        $nav_reg_type = $_SESSION['nav_reg_type'] ?? null;
    }
}

$active_ws_status = (string)($nav_active_workspace['status'] ?? '');
$active_ws_grading = (string)($nav_active_workspace['grading_status'] ?? '');
$active_ws_is_completed = ($active_ws_status === 'completed' || $active_ws_grading === 'finalized');

// Xác định chế độ hiển thị Header theo ĐÚNG workspace đang chọn (không khóa cứng Cựu SV nếu đang mở ĐAHP)
if ($nav_active_workspace !== null && ($nav_active_workspace['track_type'] ?? '') === 'course_project') {
    $nav_mode = $active_ws_is_completed ? 'course_project_completed' : 'course_project';
} elseif (
    ($nav_active_workspace !== null && $active_ws_is_completed && in_array($nav_reg_type, ['thesis', 'internship'], true))
    || ($nav_active_workspace === null && $has_graduated_capstone)
) {
    $nav_mode = 'alumni';
} elseif ($nav_reg_type === 'internship') {
    $nav_mode = 'internship';
} else {
    $nav_mode = 'thesis';
}

// Giữ biến tương thích ngược cho ngữ cảnh tổng quát của chế độ hiện tại
$is_graduated = ($nav_mode === 'alumni');

$rootBase = (defined('BASE_URL') ? rtrim((string)BASE_URL, '/') : '') . '/';
$stuBase = $rootBase . 'student/';
$csrfToken = class_exists(\CsrfManager::class) ? \CsrfManager::generateToken() : '';

// Nhãn và màu ngữ cảnh cho Brand / Workspace Trigger
$modeMetaMap = [
    'course_project' => [
        'kicker' => 'Đồ án học phần',
        'short_pill' => 'ĐA HP',
        'icon' => 'layers',
    ],
    'course_project_completed' => [
        'kicker' => 'Đồ án học phần · Đã hoàn thành',
        'short_pill' => 'Hoàn thành HP',
        'icon' => 'task_alt',
    ],
    'internship' => [
        'kicker' => (($nav_active_workspace['track_type'] ?? '') === 'b2b') ? 'Thực tập doanh nghiệp' : 'Thực tập tốt nghiệp',
        'short_pill' => (($nav_active_workspace['track_type'] ?? '') === 'b2b') ? 'B2B' : 'TTTN',
        'icon' => 'business_center',
    ],
    'alumni' => [
        'kicker' => 'Cổng cựu sinh viên',
        'short_pill' => 'Đã tốt nghiệp',
        'icon' => 'verified_user',
    ],
    'thesis' => [
        'kicker' => $nav_reg_type === 'thesis' ? 'Khóa luận tốt nghiệp' : 'Cổng sinh viên',
        'short_pill' => 'KLTN',
        'icon' => 'school',
    ],
];
$modeMeta = $modeMetaMap[$nav_mode] ?? $modeMetaMap['thesis'];

// Rút gọn nhãn Workspace trên thanh Header để tránh cắt cụt khó đọc
$wsPillShort = 'Workspace';
$wsPillTrack = $modeMeta['short_pill'];
$wsGroupBadge = '';
if ($nav_active_workspace !== null) {
    $rawTrackWs = (string)($nav_active_workspace['track_type'] ?? '');
    $rawLabelWs = trim((string)($nav_active_workspace['label'] ?? ''));
    $rawSubWs = trim((string)($nav_active_workspace['subtitle'] ?? ''));
    if ($rawTrackWs === 'course_project') {
        $wsPillTrack = 'ĐA HP';
        if (preg_match('/^([A-Z]{2,}[0-9]{3,})/i', $rawLabelWs, $mCode)) {
            $wsPillShort = strtoupper($mCode[1]);
        } else {
            $wsPillShort = $rawLabelWs !== '' ? $rawLabelWs : 'Đồ án HP';
        }
        if (!empty($nav_active_workspace['group_code'])) {
            $wsGroupBadge = (string)$nav_active_workspace['group_code'];
        }
    } elseif ($rawTrackWs === 'b2b') {
        $wsPillTrack = 'TT DN';
        $wsPillShort = $rawSubWs !== '' ? $rawSubWs : 'Thực tập B2B';
    } elseif ($rawTrackWs === 'internship') {
        $wsPillTrack = 'TTTN';
        $wsPillShort = 'Thực tập TN';
    } else {
        $wsPillTrack = 'KLTN';
        $wsPillShort = 'Khóa luận TN';
    }
}

// Active tab mapping: ĐẢM BẢO mỗi route chỉ làm sáng TỐI ĐA 1 tab cấp 1 trong mỗi mode
$cpSectionParam = ($nav_active_workspace && !empty($nav_active_workspace['section_id']))
    ? ('?section_id=' . (int)$nav_active_workspace['section_id'])
    : '';

if ($nav_mode === 'course_project') {
    $is_tab_overview = ($current_page === 'dashboard.php');
    $is_tab_cp_space = ($current_page === 'course-projects.php');
    $is_tab_cp_work = in_array($current_page, ['my-registration.php', 'submissions.php', 'propose_topic.php', 'supervision-support.php', 'change_topic.php', 'transfer_topic.php', 'research-achievements.php'], true);
    $is_tab_cp_eval = in_array($current_page, ['results.php', 'e-profile.php', 'academic-credential.php', 'appeal_grade.php', 'final-submission.php'], true);
} elseif ($nav_mode === 'course_project_completed') {
    $is_tab_overview = ($current_page === 'dashboard.php');
    $is_tab_cp_space = ($current_page === 'course-projects.php');
    $is_tab_results = ($current_page === 'results.php' || $current_page === 'appeal_grade.php');
    $is_tab_eprof = ($current_page === 'e-profile.php' || $current_page === 'academic-credential.php');
    $is_tab_cp_archive = in_array($current_page, ['my-registration.php', 'submissions.php', 'supervision-support.php', 'research-achievements.php'], true);
} elseif ($nav_mode === 'alumni') {
    $is_tab_overview = ($current_page === 'dashboard.php');
    $is_tab_eprof = ($current_page === 'e-profile.php' || $current_page === 'academic-credential.php');
    $is_tab_results = ($current_page === 'results.php' || $current_page === 'appeal_grade.php');
    $is_tab_cert = ($current_page === 'completion-certificate.php');
    $is_tab_archive = in_array($current_page, ['my-registration.php', 'course-projects.php', 'submissions.php', 'logbook.php', 'internship-letter.php', 'supervision-support.php', 'final-submission.php', 'internship-final-submission.php', 'defense-schedule.php', 'copyright-certificate.php'], true);
} elseif ($nav_mode === 'internship') {
    $is_tab_overview = ($current_page === 'dashboard.php');
    $is_tab_topics = in_array($current_page, ['topics.php', 'recommendations.php', 'change_company.php', 'course-projects.php', 'propose_topic.php'], true);
    $is_tab_progress = in_array($current_page, ['logbook.php', 'internship-letter.php', 'my-registration.php', 'supervision-support.php', 'review-company.php', 'submissions.php'], true);
    $is_tab_grad = in_array($current_page, ['internship-final-submission.php', 'defense-schedule.php', 'results.php', 'completion-certificate.php', 'appeal_grade.php', 'final-submission.php'], true);
} else {
    // thesis mode (Đảm bảo course-projects.php chỉ thuộc tab Đề tài, KHÔNG trùng tab Thực hiện)
    $is_tab_overview = ($current_page === 'dashboard.php');
    $is_tab_topics = in_array($current_page, ['topics.php', 'course-projects.php', 'recommendations.php', 'propose_topic.php'], true);
    $is_tab_progress = in_array($current_page, ['my-registration.php', 'submissions.php', 'supervision-support.php', 'change_topic.php', 'transfer_topic.php', 'research-achievements.php', 'logbook.php'], true);
    $is_tab_grad = in_array($current_page, ['final-submission.php', 'defense-schedule.php', 'results.php', 'completion-certificate.php', 'copyright-certificate.php', 'appeal_grade.php', 'internship-final-submission.php'], true);
}

if (!function_exists('stStudentInitials')) {
    function stStudentInitials(string $name): string
    {
        $clean = trim((string)preg_replace('/\s+/u', ' ', $name));
        if ($clean === '') {
            return 'SV';
        }
        $parts = preg_split('/\s+/u', $clean, -1, PREG_SPLIT_NO_EMPTY);
        if (!$parts) {
            return 'SV';
        }
        if (count($parts) === 1) {
            return mb_strtoupper(mb_substr($parts[0], 0, 2, 'UTF-8'), 'UTF-8');
        }
        $secondLast = $parts[count($parts) - 2];
        $last = $parts[count($parts) - 1];
        $initials = mb_substr($secondLast, 0, 1, 'UTF-8') . mb_substr($last, 0, 1, 'UTF-8');
        return $initials !== '' ? mb_strtoupper($initials, 'UTF-8') : 'SV';
    }
}

$studentFullName = trim((string)($_SESSION['full_name'] ?? 'Sinh viên'));
if ($studentFullName === '') {
    $studentFullName = 'Sinh viên';
}
$studentUsername = trim((string)($_SESSION['username'] ?? 'STUDENT'));
if ($studentUsername === '') {
    $studentUsername = 'STUDENT';
}
$studentInitials = stStudentInitials($studentFullName);

$unread = 0;
$recent_notifs = [];
if ($student_id > 0) {
    $unread = (int)(fetchOne("SELECT COUNT(*) as c FROM notifications WHERE user_id = ? AND is_read = 0", [$student_id])['c'] ?? 0);
    if (function_exists('fetchAll')) {
        try {
            $recent_notifs = fetchAll(
                "SELECT id, title, message, type, link, is_read, created_at FROM notifications WHERE user_id = ? ORDER BY is_read ASC, created_at DESC LIMIT 4",
                [$student_id]
            );
        } catch (\Throwable $e) {
            $recent_notifs = [];
        }
    }
}
?>
<a href="#mainContent" class="st-skip-link">Chuyển đến nội dung chính</a>
<!-- Context-Aware Floating Student Header -->
<nav id="studentNavbar"
     aria-label="Điều hướng sinh viên"
     data-nav-mode="<?= htmlE($nav_mode) ?>"
     data-ws-key="<?= htmlE($nav_active_workspace['workspace_key'] ?? '') ?>"
     data-csrf="<?= htmlE($csrfToken) ?>"
     data-switch-url="<?= htmlE($rootBase . 'api/student/workspace_switch.php') ?>"
     class="apple-floating-nav sticky top-3 sm:top-5 z-[100] mx-auto w-[calc(100%-1.5rem)] max-w-[1400px] px-3 sm:px-5 xl:px-6 flex items-center justify-between gap-2 transition-colors border rounded-xl">

    <!-- Left: Brand Identity + Live Context Mode -->
    <div class="flex items-center gap-2 shrink-0 min-w-0">
        <a href="<?= htmlE($stuBase . 'dashboard.php') ?>" class="flex items-center gap-2.5 group shrink-0 no-underline">
            <div class="student-logo-tile w-9 h-9 xl:w-11 xl:h-11 bg-white dark:bg-slate-800 rounded-lg flex items-center justify-center shadow-sm shrink-0 overflow-hidden transition-colors border border-slate-200 dark:border-slate-700">
                <img src="<?= htmlE($rootBase . 'assets/img/logo.png') ?>" alt="CTUT Logo" class="w-7 h-7 xl:w-9 xl:h-9 object-contain">
            </div>
            <div class="hidden md:block min-w-0">
                <div class="flex items-center gap-1.5">
                    <span class="text-sm xl:text-base font-semibold tracking-tight brand-text leading-none whitespace-nowrap text-slate-900 dark:text-white m-0 font-headline">Smart-Thesis</span>
                    <?php if ($nav_mode === 'alumni'): ?>
                        <span class="st-2xl-inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-medium bg-emerald-50 text-emerald-800 dark:bg-emerald-950/90 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-700 whitespace-nowrap">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span> Đã tốt nghiệp
                        </span>
                    <?php elseif ($nav_mode === 'course_project_completed'): ?>
                        <span class="st-2xl-inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-medium border whitespace-nowrap st-completed-hp-pill">
                            <span class="w-1.5 h-1.5 rounded-full bg-blue-600 dark:bg-blue-400" aria-hidden="true"></span> Hoàn thành học phần
                        </span>
                    <?php endif; ?>
                </div>
                <p class="st-nav-kicker text-[11px] font-medium whitespace-nowrap mt-0.5 mb-0 flex items-center gap-1.5">
                    <span class="st-nav-dot w-1.5 h-1.5 rounded-full shrink-0" aria-hidden="true"></span>
                    <span><?= htmlE($modeMeta['kicker']) ?></span>
                </p>
            </div>
        </a>
    </div>

    <!-- Center: Context-Aware Segmented Navigation Bar -->
    <div class="hidden lg:flex items-center justify-center flex-1 min-w-0 px-1.5 xl:px-3">
        <div class="st-nav-capsule flex items-center p-1 rounded-lg gap-0.5 xl:gap-1">
            <div id="stNavWormPill" class="st-nav-worm-pill" aria-hidden="true"></div>

            <?php if ($nav_mode === 'course_project'): ?>
                <a href="<?= htmlE($stuBase . 'dashboard.php') ?>" class="st-nav-link px-3 xl:px-3.5 rounded-lg text-xs xl:text-sm font-semibold whitespace-nowrap inline-flex items-center gap-1.5 no-underline <?= $is_tab_overview ? 'is-active' : '' ?>" <?= $is_tab_overview ? 'aria-current="page"' : '' ?>>
                    Tổng quan
                </a>

                <a href="<?= htmlE($stuBase . 'course-projects.php' . $cpSectionParam) ?>" class="st-nav-link px-3 xl:px-3.5 rounded-lg text-xs xl:text-sm font-semibold whitespace-nowrap inline-flex items-center gap-1.5 no-underline <?= $is_tab_cp_space ? 'is-active' : '' ?>" <?= $is_tab_cp_space ? 'aria-current="page"' : '' ?>>
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">layers</span>
                    Lớp HP &amp; Nhóm
                </a>

                <div class="relative" data-st-dropdown="cp-work">
                    <button type="button" data-st-dropdown-trigger aria-expanded="false" aria-haspopup="true" class="st-nav-link px-3 xl:px-3.5 rounded-lg text-xs xl:text-sm font-semibold whitespace-nowrap inline-flex items-center gap-1.5 border-0 cursor-pointer <?= $is_tab_cp_work ? 'is-active' : '' ?>">
                        Thực hiện <span class="st-nav-chevron material-symbols-outlined text-[17px] transition-transform duration-200" aria-hidden="true">expand_more</span>
                    </button>
                    <div class="st-nav-dropdown-menu absolute top-full left-1/2 -translate-x-1/2 pt-2 w-72 z-50">
                        <div class="bg-white dark:bg-slate-900 rounded-xl shadow-lg border border-slate-200 dark:border-slate-800 p-2 space-y-1">
                            <a href="<?= htmlE($stuBase . 'my-registration.php') ?>" class="st-nav-subitem flex items-center gap-3 px-3 py-2 rounded-lg border border-transparent transition-colors no-underline text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 <?= $current_page === 'my-registration.php' ? 'is-active' : '' ?>">
                                <div class="st-nav-subitem-icon w-9 h-9 rounded-lg flex items-center justify-center transition-colors shrink-0">
                                    <span class="material-symbols-outlined text-[19px]" aria-hidden="true">folder_managed</span>
                                </div>
                                <div class="flex flex-col min-w-0 flex-1">
                                    <span class="text-xs font-semibold truncate">Hồ sơ &amp; Đề cương</span>
                                    <span class="text-[11px] text-slate-600 dark:text-slate-300 font-normal truncate">Đề tài &amp; thành viên nhóm</span>
                                </div>
                            </a>
                            <a href="<?= htmlE($stuBase . 'submissions.php') ?>" class="st-nav-subitem flex items-center gap-3 px-3 py-2 rounded-lg border border-transparent transition-colors no-underline text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 <?= $current_page === 'submissions.php' ? 'is-active' : '' ?>">
                                <div class="st-nav-subitem-icon w-9 h-9 rounded-lg flex items-center justify-center transition-colors shrink-0">
                                    <span class="material-symbols-outlined text-[19px]" aria-hidden="true">timeline</span>
                                </div>
                                <div class="flex flex-col min-w-0 flex-1">
                                    <span class="text-xs font-semibold truncate">Báo cáo tiến độ</span>
                                    <span class="text-[11px] text-slate-600 dark:text-slate-300 font-normal truncate">Cập nhật theo tuần học phần</span>
                                </div>
                            </a>
                            <a href="<?= htmlE($stuBase . 'propose_topic.php') ?>" class="st-nav-subitem flex items-center gap-3 px-3 py-2 rounded-lg border border-transparent transition-colors no-underline text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 <?= $current_page === 'propose_topic.php' ? 'is-active' : '' ?>">
                                <div class="st-nav-subitem-icon w-9 h-9 rounded-lg flex items-center justify-center transition-colors shrink-0">
                                    <span class="material-symbols-outlined text-[19px]" aria-hidden="true">lightbulb</span>
                                </div>
                                <div class="flex flex-col min-w-0 flex-1">
                                    <span class="text-xs font-semibold truncate">Đề xuất đề tài lớp HP</span>
                                    <span class="text-[11px] text-slate-600 dark:text-slate-300 font-normal truncate">Đề xuất theo học phần đang học</span>
                                </div>
                            </a>
                            <a href="<?= htmlE($stuBase . 'supervision-support.php') ?>" class="st-nav-subitem flex items-center gap-3 px-3 py-2 rounded-lg border border-transparent transition-colors no-underline text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 <?= $current_page === 'supervision-support.php' ? 'is-active' : '' ?>">
                                <div class="st-nav-subitem-icon w-9 h-9 rounded-lg flex items-center justify-center transition-colors shrink-0">
                                    <span class="material-symbols-outlined text-[19px]" aria-hidden="true">support_agent</span>
                                </div>
                                <div class="flex flex-col min-w-0 flex-1">
                                    <span class="text-xs font-semibold truncate">Trao đổi &amp; Hỗ trợ GVHD</span>
                                    <span class="text-[11px] text-slate-600 dark:text-slate-300 font-normal truncate">Phản hồi học thuật trực tuyến</span>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>

                <div class="relative" data-st-dropdown="cp-eval">
                    <button type="button" data-st-dropdown-trigger aria-expanded="false" aria-haspopup="true" class="st-nav-link px-3 xl:px-3.5 rounded-lg text-xs xl:text-sm font-semibold whitespace-nowrap inline-flex items-center gap-1.5 border-0 cursor-pointer <?= $is_tab_cp_eval ? 'is-active' : '' ?>">
                        Nghiệm thu <span class="st-nav-chevron material-symbols-outlined text-[17px] transition-transform duration-200" aria-hidden="true">expand_more</span>
                    </button>
                    <div class="st-nav-dropdown-menu absolute top-full left-1/2 -translate-x-1/2 pt-2 w-72 z-50">
                        <div class="bg-white dark:bg-slate-900 rounded-xl shadow-lg border border-slate-200 dark:border-slate-800 p-2 space-y-1">
                            <a href="<?= htmlE($stuBase . 'course-projects.php' . $cpSectionParam . '#final-submit') ?>" class="st-nav-subitem flex items-center gap-3 px-3 py-2 rounded-lg border border-transparent transition-colors no-underline text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800">
                                <div class="st-nav-subitem-icon w-9 h-9 rounded-lg flex items-center justify-center transition-colors shrink-0">
                                    <span class="material-symbols-outlined text-[19px]" aria-hidden="true">archive</span>
                                </div>
                                <div class="flex flex-col min-w-0 flex-1">
                                    <span class="text-xs font-semibold truncate">Nộp cuối kỳ &amp; Dấu TSA</span>
                                    <span class="text-[11px] text-slate-600 dark:text-slate-300 font-normal truncate">Đóng gói .ZIP và chứng thực RFC 3161</span>
                                </div>
                            </a>
                            <a href="<?= htmlE($stuBase . 'results.php') ?>" class="st-nav-subitem flex items-center gap-3 px-3 py-2 rounded-lg border border-transparent transition-colors no-underline text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 <?= $current_page === 'results.php' ? 'is-active' : '' ?>">
                                <div class="st-nav-subitem-icon w-9 h-9 rounded-lg flex items-center justify-center transition-colors shrink-0">
                                    <span class="material-symbols-outlined text-[19px]" aria-hidden="true">verified</span>
                                </div>
                                <div class="flex flex-col min-w-0 flex-1">
                                    <span class="text-xs font-semibold truncate">Điểm đồ án học phần</span>
                                    <span class="text-[11px] text-slate-600 dark:text-slate-300 font-normal truncate">Điểm GVHD / Vấn đáp</span>
                                </div>
                            </a>
                            <a href="<?= htmlE($stuBase . 'e-profile.php') ?>" class="st-nav-subitem flex items-center gap-3 px-3 py-2 rounded-lg border border-transparent transition-colors no-underline text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 <?= $current_page === 'e-profile.php' ? 'is-active' : '' ?>">
                                <div class="st-nav-subitem-icon w-9 h-9 rounded-lg flex items-center justify-center transition-colors shrink-0">
                                    <span class="material-symbols-outlined text-[19px]" aria-hidden="true">badge</span>
                                </div>
                                <div class="flex flex-col min-w-0 flex-1">
                                    <span class="text-xs font-semibold truncate">Hồ sơ học thuật số</span>
                                    <span class="text-[11px] text-slate-600 dark:text-slate-300 font-normal truncate">Chuỗi kế thừa đồ án HP</span>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>

            <?php elseif ($nav_mode === 'course_project_completed'): ?>
                <a href="<?= htmlE($stuBase . 'dashboard.php') ?>" class="st-nav-link px-3 xl:px-3.5 rounded-lg text-xs xl:text-sm font-semibold whitespace-nowrap inline-flex items-center gap-1.5 no-underline <?= $is_tab_overview ? 'is-active' : '' ?>" <?= $is_tab_overview ? 'aria-current="page"' : '' ?>>
                    Tổng quan
                </a>

                <a href="<?= htmlE($stuBase . 'course-projects.php' . $cpSectionParam) ?>" class="st-nav-link px-3 xl:px-3.5 rounded-lg text-xs xl:text-sm font-semibold whitespace-nowrap inline-flex items-center gap-1.5 no-underline <?= $is_tab_cp_space ? 'is-active' : '' ?>" <?= $is_tab_cp_space ? 'aria-current="page"' : '' ?>>
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">layers</span>
                    Lớp HP
                </a>

                <a href="<?= htmlE($stuBase . 'results.php') ?>" class="st-nav-link px-3 xl:px-3.5 rounded-lg text-xs xl:text-sm font-semibold whitespace-nowrap inline-flex items-center gap-1.5 no-underline <?= $is_tab_results ? 'is-active' : '' ?>" <?= $is_tab_results ? 'aria-current="page"' : '' ?>>
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">verified</span>
                    Kết quả
                </a>

                <a href="<?= htmlE($stuBase . 'e-profile.php') ?>" class="st-nav-link px-3 xl:px-3.5 rounded-lg text-xs xl:text-sm font-semibold whitespace-nowrap inline-flex items-center gap-1.5 no-underline <?= $is_tab_eprof ? 'is-active' : '' ?>" <?= $is_tab_eprof ? 'aria-current="page"' : '' ?>>
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">badge</span>
                    Hồ sơ số
                </a>

                <div class="relative" data-st-dropdown="cp-archive">
                    <button type="button" data-st-dropdown-trigger aria-expanded="false" aria-haspopup="true" class="st-nav-link px-3 xl:px-3.5 rounded-lg text-xs xl:text-sm font-semibold whitespace-nowrap inline-flex items-center gap-1.5 border-0 cursor-pointer <?= $is_tab_cp_archive ? 'is-active' : '' ?>">
                        Lưu trữ HP <span class="st-nav-chevron material-symbols-outlined text-[16px] transition-transform duration-200" aria-hidden="true">expand_more</span>
                    </button>
                    <div class="st-nav-dropdown-menu absolute top-full left-1/2 -translate-x-1/2 pt-2 w-72 z-50">
                        <div class="bg-white dark:bg-slate-900 rounded-xl shadow-lg border border-slate-200 dark:border-slate-800 p-2 space-y-1">
                            <a href="<?= htmlE($stuBase . 'my-registration.php') ?>" class="st-nav-subitem flex items-center gap-3 px-3 py-2 rounded-lg border border-transparent transition-colors no-underline text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 <?= $current_page === 'my-registration.php' ? 'is-active' : '' ?>">
                                <div class="st-nav-subitem-icon w-9 h-9 rounded-lg flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[19px]" aria-hidden="true">folder_open</span>
                                </div>
                                <div class="flex flex-col min-w-0 flex-1">
                                    <span class="text-xs font-semibold truncate">Hồ sơ đề tài HP</span>
                                    <span class="text-[11px] text-slate-600 dark:text-slate-300 font-normal truncate">Toàn văn &amp; Nhóm thực hiện</span>
                                </div>
                            </a>
                            <a href="<?= htmlE($stuBase . 'submissions.php') ?>" class="st-nav-subitem flex items-center gap-3 px-3 py-2 rounded-lg border border-transparent transition-colors no-underline text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 <?= $current_page === 'submissions.php' ? 'is-active' : '' ?>">
                                <div class="st-nav-subitem-icon w-9 h-9 rounded-lg flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[19px]" aria-hidden="true">history_edu</span>
                                </div>
                                <div class="flex flex-col min-w-0 flex-1">
                                    <span class="text-xs font-semibold truncate">Nhật ký tiến độ</span>
                                    <span class="text-[11px] text-slate-600 dark:text-slate-300 font-normal truncate">Lịch sử phản hồi GVHD</span>
                                </div>
                            </a>
                            <a href="<?= htmlE($stuBase . 'supervision-support.php') ?>" class="st-nav-subitem flex items-center gap-3 px-3 py-2 rounded-lg border border-transparent transition-colors no-underline text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 <?= $current_page === 'supervision-support.php' ? 'is-active' : '' ?>">
                                <div class="st-nav-subitem-icon w-9 h-9 rounded-lg flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[19px]" aria-hidden="true">support_agent</span>
                                </div>
                                <div class="flex flex-col min-w-0 flex-1">
                                    <span class="text-xs font-semibold truncate">Đánh giá &amp; Hỗ trợ HD</span>
                                    <span class="text-[11px] text-slate-600 dark:text-slate-300 font-normal truncate">Biên bản tương tác học kỳ</span>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>

            <?php elseif ($nav_mode === 'alumni'): ?>
                <a href="<?= htmlE($stuBase . 'dashboard.php') ?>" class="st-nav-link px-3 xl:px-3.5 rounded-lg text-xs xl:text-sm font-semibold whitespace-nowrap inline-flex items-center gap-1.5 no-underline <?= $is_tab_overview ? 'is-active' : '' ?>" <?= $is_tab_overview ? 'aria-current="page"' : '' ?>>
                    Tổng quan
                </a>

                <a href="<?= htmlE($stuBase . 'e-profile.php') ?>" class="st-nav-link px-3 xl:px-3.5 rounded-lg text-xs xl:text-sm font-semibold whitespace-nowrap inline-flex items-center gap-1.5 no-underline <?= $is_tab_eprof ? 'is-active' : '' ?>" <?= $is_tab_eprof ? 'aria-current="page"' : '' ?>>
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">verified_user</span>
                    Hồ sơ số
                </a>

                <a href="<?= htmlE($stuBase . 'results.php') ?>" class="st-nav-link px-3 xl:px-3.5 rounded-lg text-xs xl:text-sm font-semibold whitespace-nowrap inline-flex items-center gap-1.5 no-underline <?= $is_tab_results ? 'is-active' : '' ?>" <?= $is_tab_results ? 'aria-current="page"' : '' ?>>
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">verified</span>
                    Kết quả
                </a>

                <a href="<?= htmlE($stuBase . 'completion-certificate.php') ?>" class="st-nav-link px-3 xl:px-3.5 rounded-lg text-xs xl:text-sm font-semibold whitespace-nowrap inline-flex items-center gap-1.5 no-underline <?= $is_tab_cert ? 'is-active' : '' ?>" <?= $is_tab_cert ? 'aria-current="page"' : '' ?>>
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">workspace_premium</span>
                    Chứng nhận
                </a>

                <div class="relative" data-st-dropdown="alumni-archive">
                    <button type="button" data-st-dropdown-trigger aria-expanded="false" aria-haspopup="true" class="st-nav-link px-3 xl:px-3.5 rounded-lg text-xs xl:text-sm font-semibold whitespace-nowrap inline-flex items-center gap-1.5 border-0 cursor-pointer <?= $is_tab_archive ? 'is-active' : '' ?>">
                        Lưu trữ <span class="st-nav-chevron material-symbols-outlined text-[16px] transition-transform duration-200" aria-hidden="true">expand_more</span>
                    </button>
                    <div class="st-nav-dropdown-menu absolute top-full left-1/2 -translate-x-1/2 pt-2 w-72 z-50">
                        <div class="bg-white dark:bg-slate-900 rounded-xl shadow-lg border border-slate-200 dark:border-slate-800 p-2 space-y-1">
                            <a href="<?= htmlE($stuBase . 'my-registration.php') ?>" class="st-nav-subitem flex items-center gap-3 px-3 py-2 rounded-lg border border-transparent transition-colors no-underline text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 <?= $current_page === 'my-registration.php' ? 'is-active' : '' ?>">
                                <div class="st-nav-subitem-icon w-9 h-9 rounded-lg flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[19px]" aria-hidden="true">folder_open</span>
                                </div>
                                <div class="flex flex-col min-w-0 flex-1">
                                    <span class="text-xs font-semibold truncate">Hồ sơ đề tài</span>
                                    <span class="text-[11px] text-slate-600 dark:text-slate-300 font-normal truncate">Toàn văn &amp; Đề cương</span>
                                </div>
                            </a>
                            <a href="<?= htmlE($stuBase . 'course-projects.php') ?>" class="st-nav-subitem flex items-center gap-3 px-3 py-2 rounded-lg border border-transparent transition-colors no-underline text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 <?= $current_page === 'course-projects.php' ? 'is-active' : '' ?>">
                                <div class="st-nav-subitem-icon w-9 h-9 rounded-lg flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[19px]" aria-hidden="true">layers</span>
                                </div>
                                <div class="flex flex-col min-w-0 flex-1">
                                    <span class="text-xs font-semibold truncate">Đồ án học phần đã học</span>
                                    <span class="text-[11px] text-slate-600 dark:text-slate-300 font-normal truncate">Lịch sử lớp HP &amp; nhóm</span>
                                </div>
                            </a>
                            <a href="<?= htmlE($stuBase . ($nav_reg_type === 'internship' ? 'logbook.php' : 'submissions.php')) ?>" class="st-nav-subitem flex items-center gap-3 px-3 py-2 rounded-lg border border-transparent transition-colors no-underline text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 <?= in_array($current_page, ['submissions.php', 'logbook.php'], true) ? 'is-active' : '' ?>">
                                <div class="st-nav-subitem-icon w-9 h-9 rounded-lg flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[19px]" aria-hidden="true">history_edu</span>
                                </div>
                                <div class="flex flex-col min-w-0 flex-1">
                                    <span class="text-xs font-semibold truncate"><?= $nav_reg_type === 'internship' ? 'Nhật ký thực tập' : 'Tiến độ 10 tuần' ?></span>
                                    <span class="text-[11px] text-slate-600 dark:text-slate-300 font-normal truncate">Lịch sử đánh giá</span>
                                </div>
                            </a>
                            <?php if ($nav_reg_type === 'internship'): ?>
                            <a href="<?= htmlE($stuBase . 'internship-letter.php') ?>" class="st-nav-subitem flex items-center gap-3 px-3 py-2 rounded-lg border border-transparent transition-colors no-underline text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 <?= $current_page === 'internship-letter.php' ? 'is-active' : '' ?>">
                                <div class="st-nav-subitem-icon w-9 h-9 rounded-lg flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[19px]" aria-hidden="true">description</span>
                                </div>
                                <div class="flex flex-col min-w-0 flex-1">
                                    <span class="text-xs font-semibold truncate">Giấy giới thiệu &amp; Tiếp nhận</span>
                                    <span class="text-[11px] text-slate-600 dark:text-slate-300 font-normal truncate">Hồ sơ giới thiệu &amp; phiếu BM12</span>
                                </div>
                            </a>
                            <?php endif; ?>
                            <a href="<?= htmlE($stuBase . 'supervision-support.php') ?>" class="st-nav-subitem flex items-center gap-3 px-3 py-2 rounded-lg border border-transparent transition-colors no-underline text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 <?= $current_page === 'supervision-support.php' ? 'is-active' : '' ?>">
                                <div class="st-nav-subitem-icon w-9 h-9 rounded-lg flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[19px]" aria-hidden="true">support_agent</span>
                                </div>
                                <div class="flex flex-col min-w-0 flex-1">
                                    <span class="text-xs font-semibold truncate">Đánh giá &amp; Hỗ trợ HD</span>
                                    <span class="text-[11px] text-slate-600 dark:text-slate-300 font-normal truncate">Quyền lợi học tập</span>
                                </div>
                            </a>
                            <a href="<?= htmlE($stuBase . ($nav_reg_type === 'internship' ? 'internship-final-submission.php' : 'final-submission.php')) ?>" class="st-nav-subitem flex items-center gap-3 px-3 py-2 rounded-lg border border-transparent transition-colors no-underline text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 <?= in_array($current_page, ['final-submission.php', 'internship-final-submission.php'], true) ? 'is-active' : '' ?>">
                                <div class="st-nav-subitem-icon w-9 h-9 rounded-lg flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[19px]" aria-hidden="true">task_alt</span>
                                </div>
                                <div class="flex flex-col min-w-0 flex-1">
                                    <span class="text-xs font-semibold truncate">Bản nộp &amp; TSA</span>
                                    <span class="text-[11px] text-slate-600 dark:text-slate-300 font-normal truncate">Chứng chỉ bản quyền</span>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>

            <?php elseif ($nav_mode === 'internship'): ?>
                <a href="<?= htmlE($stuBase . 'dashboard.php') ?>" class="st-nav-link px-3 xl:px-3.5 rounded-lg text-xs xl:text-sm font-semibold whitespace-nowrap inline-flex items-center gap-1.5 no-underline <?= $is_tab_overview ? 'is-active' : '' ?>" <?= $is_tab_overview ? 'aria-current="page"' : '' ?>>
                    Tổng quan
                </a>

                <div class="relative" data-st-dropdown="intern-topics">
                    <button type="button" data-st-dropdown-trigger aria-expanded="false" aria-haspopup="true" class="st-nav-link px-3 xl:px-3.5 rounded-lg text-xs xl:text-sm font-semibold whitespace-nowrap inline-flex items-center gap-1.5 border-0 cursor-pointer <?= $is_tab_topics ? 'is-active' : '' ?>">
                        Đề tài &amp; DN <span class="st-nav-chevron material-symbols-outlined text-[17px] transition-transform duration-200" aria-hidden="true">expand_more</span>
                    </button>
                    <div class="st-nav-dropdown-menu absolute top-full left-1/2 -translate-x-1/2 pt-2 w-72 z-50">
                        <div class="bg-white dark:bg-slate-900 rounded-xl shadow-lg border border-slate-200 dark:border-slate-800 p-2 space-y-1">
                            <a href="<?= htmlE($stuBase . 'topics.php') ?>" class="st-nav-subitem flex items-center gap-3 px-3 py-2 rounded-lg border border-transparent transition-colors no-underline text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 <?= $current_page === 'topics.php' ? 'is-active' : '' ?>">
                                <div class="st-nav-subitem-icon w-9 h-9 rounded-lg flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[19px]" aria-hidden="true">explore</span>
                                </div>
                                <div class="flex flex-col min-w-0 flex-1">
                                    <span class="text-xs font-semibold truncate">Vị trí &amp; Đề tài thực tập</span>
                                    <span class="text-[11px] text-slate-600 dark:text-slate-300 font-normal truncate">Kho đề tài Khoa &amp; Doanh nghiệp</span>
                                </div>
                            </a>
                            <a href="<?= htmlE($stuBase . 'recommendations.php') ?>" class="st-nav-subitem flex items-center gap-3 px-3 py-2 rounded-lg border border-transparent transition-colors no-underline text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 <?= $current_page === 'recommendations.php' ? 'is-active' : '' ?>">
                                <div class="st-nav-subitem-icon w-9 h-9 rounded-lg flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[19px]" aria-hidden="true">psychology</span>
                                </div>
                                <div class="flex flex-col min-w-0 flex-1">
                                    <span class="text-xs font-semibold truncate">AI gợi ý phù hợp</span>
                                    <span class="text-[11px] text-slate-600 dark:text-slate-300 font-normal truncate">Đối khớp năng lực hồ sơ</span>
                                </div>
                            </a>
                            <a href="<?= htmlE($stuBase . 'change_company.php') ?>" class="st-nav-subitem flex items-center gap-3 px-3 py-2 rounded-lg border border-transparent transition-colors no-underline text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 <?= $current_page === 'change_company.php' ? 'is-active' : '' ?>">
                                <div class="st-nav-subitem-icon w-9 h-9 rounded-lg flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[19px]" aria-hidden="true">swap_horizontal_circle</span>
                                </div>
                                <div class="flex flex-col min-w-0 flex-1">
                                    <span class="text-xs font-semibold truncate">Đổi đơn vị thực tập</span>
                                    <span class="text-[11px] text-slate-600 dark:text-slate-300 font-normal truncate">Yêu cầu điều chỉnh doanh nghiệp</span>
                                </div>
                            </a>
                            <a href="<?= htmlE($stuBase . 'course-projects.php') ?>" class="st-nav-subitem flex items-center gap-3 px-3 py-2 rounded-lg border border-transparent transition-colors no-underline text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 <?= $current_page === 'course-projects.php' ? 'is-active' : '' ?>">
                                <div class="st-nav-subitem-icon w-9 h-9 rounded-lg flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[19px]" aria-hidden="true">layers</span>
                                </div>
                                <div class="flex flex-col min-w-0 flex-1">
                                    <span class="text-xs font-semibold truncate">Đồ án học phần</span>
                                    <span class="text-[11px] text-slate-600 dark:text-slate-300 font-normal truncate">Lớp HP &amp; Nhóm 1–4 SV</span>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>

                <div class="relative" data-st-dropdown="intern-progress">
                    <button type="button" data-st-dropdown-trigger aria-expanded="false" aria-haspopup="true" class="st-nav-link px-3 xl:px-3.5 rounded-lg text-xs xl:text-sm font-semibold whitespace-nowrap inline-flex items-center gap-1.5 border-0 cursor-pointer <?= $is_tab_progress ? 'is-active' : '' ?>">
                        Thực tập <span class="st-nav-chevron material-symbols-outlined text-[17px] transition-transform duration-200" aria-hidden="true">expand_more</span>
                    </button>
                    <div class="st-nav-dropdown-menu absolute top-full left-1/2 -translate-x-1/2 pt-2 w-72 z-50">
                        <div class="bg-white dark:bg-slate-900 rounded-xl shadow-lg border border-slate-200 dark:border-slate-800 p-2 space-y-1">
                            <a href="<?= htmlE($stuBase . 'logbook.php') ?>" class="st-nav-subitem flex items-center gap-3 px-3 py-2 rounded-lg border border-transparent transition-colors no-underline text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 <?= $current_page === 'logbook.php' ? 'is-active' : '' ?>">
                                <div class="st-nav-subitem-icon w-9 h-9 rounded-lg flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[19px]" aria-hidden="true">timeline</span>
                                </div>
                                <div class="flex flex-col min-w-0 flex-1">
                                    <span class="text-xs font-semibold truncate">Nhật ký thực tập</span>
                                    <span class="text-[11px] text-slate-600 dark:text-slate-300 font-normal truncate">Ghi chép công việc hàng tuần</span>
                                </div>
                            </a>
                            <a href="<?= htmlE($stuBase . 'internship-letter.php') ?>" class="st-nav-subitem flex items-center gap-3 px-3 py-2 rounded-lg border border-transparent transition-colors no-underline text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 <?= $current_page === 'internship-letter.php' ? 'is-active' : '' ?>">
                                <div class="st-nav-subitem-icon w-9 h-9 rounded-lg flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[19px]" aria-hidden="true">description</span>
                                </div>
                                <div class="flex flex-col min-w-0 flex-1">
                                    <span class="text-xs font-semibold truncate">Giấy giới thiệu &amp; QR</span>
                                    <span class="text-[11px] text-slate-600 dark:text-slate-300 font-normal truncate">Yêu cầu, mã QR &amp; phiếu BM12</span>
                                </div>
                            </a>
                            <a href="<?= htmlE($stuBase . 'my-registration.php') ?>" class="st-nav-subitem flex items-center gap-3 px-3 py-2 rounded-lg border border-transparent transition-colors no-underline text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 <?= $current_page === 'my-registration.php' ? 'is-active' : '' ?>">
                                <div class="st-nav-subitem-icon w-9 h-9 rounded-lg flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[19px]" aria-hidden="true">folder_managed</span>
                                </div>
                                <div class="flex flex-col min-w-0 flex-1">
                                    <span class="text-xs font-semibold truncate">Hồ sơ thực tập</span>
                                    <span class="text-[11px] text-slate-600 dark:text-slate-300 font-normal truncate">Trạng thái &amp; Giảng viên hướng dẫn</span>
                                </div>
                            </a>
                            <a href="<?= htmlE($stuBase . 'supervision-support.php') ?>" class="st-nav-subitem flex items-center gap-3 px-3 py-2 rounded-lg border border-transparent transition-colors no-underline text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 <?= $current_page === 'supervision-support.php' ? 'is-active' : '' ?>">
                                <div class="st-nav-subitem-icon w-9 h-9 rounded-lg flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[19px]" aria-hidden="true">support_agent</span>
                                </div>
                                <div class="flex flex-col min-w-0 flex-1">
                                    <span class="text-xs font-semibold truncate">Hỗ trợ hướng dẫn</span>
                                    <span class="text-[11px] text-slate-600 dark:text-slate-300 font-normal truncate">Liên hệ GVHD &amp; Khoa</span>
                                </div>
                            </a>
                            <a href="<?= htmlE($stuBase . 'review-company.php') ?>" class="st-nav-subitem flex items-center gap-3 px-3 py-2 rounded-lg border border-transparent transition-colors no-underline text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 <?= $current_page === 'review-company.php' ? 'is-active' : '' ?>">
                                <div class="st-nav-subitem-icon w-9 h-9 rounded-lg flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[19px]" aria-hidden="true">rate_review</span>
                                </div>
                                <div class="flex flex-col min-w-0 flex-1">
                                    <span class="text-xs font-semibold truncate">Đánh giá doanh nghiệp</span>
                                    <span class="text-[11px] text-slate-600 dark:text-slate-300 font-normal truncate">Khảo sát chất lượng nơi thực tập</span>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>

                <div class="relative" data-st-dropdown="intern-grad">
                    <button type="button" data-st-dropdown-trigger aria-expanded="false" aria-haspopup="true" class="st-nav-link px-3 xl:px-3.5 rounded-lg text-xs xl:text-sm font-semibold whitespace-nowrap inline-flex items-center gap-1.5 border-0 cursor-pointer <?= $is_tab_grad ? 'is-active' : '' ?>">
                        Báo cáo &amp; Điểm <span class="st-nav-chevron material-symbols-outlined text-[17px] transition-transform duration-200" aria-hidden="true">expand_more</span>
                    </button>
                    <div class="st-nav-dropdown-menu absolute top-full left-1/2 -translate-x-1/2 pt-2 w-72 z-50">
                        <div class="bg-white dark:bg-slate-900 rounded-xl shadow-lg border border-slate-200 dark:border-slate-800 p-2 space-y-1">
                            <a href="<?= htmlE($stuBase . 'internship-final-submission.php') ?>" class="st-nav-subitem flex items-center gap-3 px-3 py-2 rounded-lg border border-transparent transition-colors no-underline text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 <?= $current_page === 'internship-final-submission.php' ? 'is-active' : '' ?>">
                                <div class="st-nav-subitem-icon w-9 h-9 rounded-lg flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[19px]" aria-hidden="true">task_alt</span>
                                </div>
                                <div class="flex flex-col min-w-0 flex-1">
                                    <span class="text-xs font-semibold truncate">Nộp báo cáo cuối kỳ</span>
                                    <span class="text-[11px] text-slate-600 dark:text-slate-300 font-normal truncate">Báo cáo tổng kết &amp; nhận xét DN</span>
                                </div>
                            </a>
                            <a href="<?= htmlE($stuBase . 'defense-schedule.php') ?>" class="st-nav-subitem flex items-center gap-3 px-3 py-2 rounded-lg border border-transparent transition-colors no-underline text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 <?= $current_page === 'defense-schedule.php' ? 'is-active' : '' ?>">
                                <div class="st-nav-subitem-icon w-9 h-9 rounded-lg flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[19px]" aria-hidden="true">event_available</span>
                                </div>
                                <div class="flex flex-col min-w-0 flex-1">
                                    <span class="text-xs font-semibold truncate">Lịch đánh giá</span>
                                    <span class="text-[11px] text-slate-600 dark:text-slate-300 font-normal truncate">Lịch vấn đáp / hội đồng Khoa</span>
                                </div>
                            </a>
                            <a href="<?= htmlE($stuBase . 'results.php') ?>" class="st-nav-subitem flex items-center gap-3 px-3 py-2 rounded-lg border border-transparent transition-colors no-underline text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 <?= $current_page === 'results.php' ? 'is-active' : '' ?>">
                                <div class="st-nav-subitem-icon w-9 h-9 rounded-lg flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[19px]" aria-hidden="true">verified</span>
                                </div>
                                <div class="flex flex-col min-w-0 flex-1">
                                    <span class="text-xs font-semibold truncate">Kết quả thực tập</span>
                                    <span class="text-[11px] text-slate-600 dark:text-slate-300 font-normal truncate">Điểm đánh giá &amp; xếp loại</span>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>

            <?php else: ?>
                <!-- Active Thesis / General Mode -->
                <a href="<?= htmlE($stuBase . 'dashboard.php') ?>" class="st-nav-link px-3 xl:px-3.5 rounded-lg text-xs xl:text-sm font-semibold whitespace-nowrap inline-flex items-center gap-1.5 no-underline <?= $is_tab_overview ? 'is-active' : '' ?>" <?= $is_tab_overview ? 'aria-current="page"' : '' ?>>
                    Tổng quan
                </a>

                <div class="relative" data-st-dropdown="thesis-topics">
                    <button type="button" data-st-dropdown-trigger aria-expanded="false" aria-haspopup="true" class="st-nav-link px-3 xl:px-3.5 rounded-lg text-xs xl:text-sm font-semibold whitespace-nowrap inline-flex items-center gap-1.5 border-0 cursor-pointer <?= $is_tab_topics ? 'is-active' : '' ?>">
                        Đề tài <span class="st-nav-chevron material-symbols-outlined text-[17px] transition-transform duration-200" aria-hidden="true">expand_more</span>
                    </button>
                    <div class="st-nav-dropdown-menu absolute top-full left-1/2 -translate-x-1/2 pt-2 w-72 z-50">
                        <div class="bg-white dark:bg-slate-900 rounded-xl shadow-lg border border-slate-200 dark:border-slate-800 p-2 space-y-1">
                            <a href="<?= htmlE($stuBase . 'topics.php') ?>" class="st-nav-subitem flex items-center gap-3 px-3 py-2 rounded-lg border border-transparent transition-colors no-underline text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 <?= $current_page === 'topics.php' ? 'is-active' : '' ?>">
                                <div class="st-nav-subitem-icon w-9 h-9 rounded-lg flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[19px]" aria-hidden="true">explore</span>
                                </div>
                                <div class="flex flex-col min-w-0 flex-1">
                                    <span class="text-xs font-semibold truncate">Khám phá đề tài</span>
                                    <span class="text-[11px] text-slate-600 dark:text-slate-300 font-normal truncate">Thị trường đề tài</span>
                                </div>
                            </a>
                            <a href="<?= htmlE($stuBase . 'course-projects.php') ?>" class="st-nav-subitem flex items-center gap-3 px-3 py-2 rounded-lg border border-transparent transition-colors no-underline text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 <?= $current_page === 'course-projects.php' ? 'is-active' : '' ?>">
                                <div class="st-nav-subitem-icon w-9 h-9 rounded-lg flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[19px]" aria-hidden="true">layers</span>
                                </div>
                                <div class="flex flex-col min-w-0 flex-1">
                                    <span class="text-xs font-semibold truncate">Đồ án học phần</span>
                                    <span class="text-[11px] text-slate-600 dark:text-slate-300 font-normal truncate">Lớp HP &amp; Nhóm 1–4 SV</span>
                                </div>
                            </a>
                            <a href="<?= htmlE($stuBase . 'recommendations.php') ?>" class="st-nav-subitem flex items-center gap-3 px-3 py-2 rounded-lg border border-transparent transition-colors no-underline text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 <?= $current_page === 'recommendations.php' ? 'is-active' : '' ?>">
                                <div class="st-nav-subitem-icon w-9 h-9 rounded-lg flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[19px]" aria-hidden="true">psychology</span>
                                </div>
                                <div class="flex flex-col min-w-0 flex-1">
                                    <span class="text-xs font-semibold truncate">AI gợi ý thông minh</span>
                                    <span class="text-[11px] text-slate-600 dark:text-slate-300 font-normal truncate">Phân tích hồ sơ cá nhân</span>
                                </div>
                            </a>
                            <a href="<?= htmlE($stuBase . 'propose_topic.php') ?>" class="st-nav-subitem flex items-center gap-3 px-3 py-2 rounded-lg border border-transparent transition-colors no-underline text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 <?= $current_page === 'propose_topic.php' ? 'is-active' : '' ?>">
                                <div class="st-nav-subitem-icon w-9 h-9 rounded-lg flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[19px]" aria-hidden="true">lightbulb</span>
                                </div>
                                <div class="flex flex-col min-w-0 flex-1">
                                    <span class="text-xs font-semibold truncate">Tự đề xuất đề tài</span>
                                    <span class="text-[11px] text-slate-600 dark:text-slate-300 font-normal truncate">Ý tưởng sinh viên</span>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>

                <div class="relative" data-st-dropdown="thesis-progress">
                    <button type="button" data-st-dropdown-trigger aria-expanded="false" aria-haspopup="true" class="st-nav-link px-3 xl:px-3.5 rounded-lg text-xs xl:text-sm font-semibold whitespace-nowrap inline-flex items-center gap-1.5 border-0 cursor-pointer <?= $is_tab_progress ? 'is-active' : '' ?>">
                        Thực hiện <span class="st-nav-chevron material-symbols-outlined text-[17px] transition-transform duration-200" aria-hidden="true">expand_more</span>
                    </button>
                    <div class="st-nav-dropdown-menu absolute top-full left-1/2 -translate-x-1/2 pt-2 w-72 z-50">
                        <div class="bg-white dark:bg-slate-900 rounded-xl shadow-lg border border-slate-200 dark:border-slate-800 p-2 space-y-1">
                            <a href="<?= htmlE($stuBase . 'my-registration.php') ?>" class="st-nav-subitem flex items-center gap-3 px-3 py-2 rounded-lg border border-transparent transition-colors no-underline text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 <?= $current_page === 'my-registration.php' ? 'is-active' : '' ?>">
                                <div class="st-nav-subitem-icon w-9 h-9 rounded-lg flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[19px]" aria-hidden="true">folder_managed</span>
                                </div>
                                <div class="flex flex-col min-w-0 flex-1">
                                    <span class="text-xs font-semibold truncate">Hồ sơ &amp; Đề cương</span>
                                    <span class="text-[11px] text-slate-600 dark:text-slate-300 font-normal truncate">Quản lý tiến trình</span>
                                </div>
                            </a>
                            <a href="<?= htmlE($stuBase . 'submissions.php') ?>" class="st-nav-subitem flex items-center gap-3 px-3 py-2 rounded-lg border border-transparent transition-colors no-underline text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 <?= $current_page === 'submissions.php' ? 'is-active' : '' ?>">
                                <div class="st-nav-subitem-icon w-9 h-9 rounded-lg flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[19px]" aria-hidden="true">timeline</span>
                                </div>
                                <div class="flex flex-col min-w-0 flex-1">
                                    <span class="text-xs font-semibold truncate">Báo cáo tiến độ</span>
                                    <span class="text-[11px] text-slate-600 dark:text-slate-300 font-normal truncate">Theo dõi định kỳ</span>
                                </div>
                            </a>
                            <a href="<?= htmlE($stuBase . 'supervision-support.php') ?>" class="st-nav-subitem flex items-center gap-3 px-3 py-2 rounded-lg border border-transparent transition-colors no-underline text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 <?= $current_page === 'supervision-support.php' ? 'is-active' : '' ?>">
                                <div class="st-nav-subitem-icon w-9 h-9 rounded-lg flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[19px]" aria-hidden="true">support_agent</span>
                                </div>
                                <div class="flex flex-col min-w-0 flex-1">
                                    <span class="text-xs font-semibold truncate">Đánh giá &amp; Hỗ trợ HD</span>
                                    <span class="text-[11px] text-slate-600 dark:text-slate-300 font-normal truncate">Quyền lợi học tập</span>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>

                <div class="relative" data-st-dropdown="thesis-grad">
                    <button type="button" data-st-dropdown-trigger aria-expanded="false" aria-haspopup="true" class="st-nav-link px-3 xl:px-3.5 rounded-lg text-xs xl:text-sm font-semibold whitespace-nowrap inline-flex items-center gap-1.5 border-0 cursor-pointer <?= $is_tab_grad ? 'is-active' : '' ?>">
                        Tốt nghiệp <span class="st-nav-chevron material-symbols-outlined text-[17px] transition-transform duration-200" aria-hidden="true">expand_more</span>
                    </button>
                    <div class="st-nav-dropdown-menu absolute top-full left-1/2 -translate-x-1/2 pt-2 w-72 z-50">
                        <div class="bg-white dark:bg-slate-900 rounded-xl shadow-lg border border-slate-200 dark:border-slate-800 p-2 space-y-1">
                            <a href="<?= htmlE($stuBase . 'final-submission.php') ?>" class="st-nav-subitem flex items-center gap-3 px-3 py-2 rounded-lg border border-transparent transition-colors no-underline text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 <?= $current_page === 'final-submission.php' ? 'is-active' : '' ?>">
                                <div class="st-nav-subitem-icon w-9 h-9 rounded-lg flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[19px]" aria-hidden="true">task_alt</span>
                                </div>
                                <div class="flex flex-col min-w-0 flex-1">
                                    <span class="text-xs font-semibold truncate">Nộp sản phẩm</span>
                                    <span class="text-[11px] text-slate-600 dark:text-slate-300 font-normal truncate">Đồ án &amp; Bản quyền</span>
                                </div>
                            </a>
                            <a href="<?= htmlE($stuBase . 'defense-schedule.php') ?>" class="st-nav-subitem flex items-center gap-3 px-3 py-2 rounded-lg border border-transparent transition-colors no-underline text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 <?= $current_page === 'defense-schedule.php' ? 'is-active' : '' ?>">
                                <div class="st-nav-subitem-icon w-9 h-9 rounded-lg flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[19px]" aria-hidden="true">event_available</span>
                                </div>
                                <div class="flex flex-col min-w-0 flex-1">
                                    <span class="text-xs font-semibold truncate">Lịch bảo vệ</span>
                                    <span class="text-[11px] text-slate-600 dark:text-slate-300 font-normal truncate">Hội đồng chấm</span>
                                </div>
                            </a>
                            <a href="<?= htmlE($stuBase . 'results.php') ?>" class="st-nav-subitem flex items-center gap-3 px-3 py-2 rounded-lg border border-transparent transition-colors no-underline text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 <?= $current_page === 'results.php' ? 'is-active' : '' ?>">
                                <div class="st-nav-subitem-icon w-9 h-9 rounded-lg flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[19px]" aria-hidden="true">verified</span>
                                </div>
                                <div class="flex flex-col min-w-0 flex-1">
                                    <span class="text-xs font-semibold truncate">Kết quả đánh giá</span>
                                    <span class="text-[11px] text-slate-600 dark:text-slate-300 font-normal truncate">Bảng điểm &amp; Xếp loại</span>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Right: Workspace Switcher (Desktop + Mobile Trigger) & Utilities -->
    <div class="flex items-center gap-1 sm:gap-2.5 shrink-0 min-w-0 justify-end">
        <?php if (!empty($nav_workspaces)): ?>
        <!-- Mobile Workspace Switcher Trigger -->
        <button id="stWorkspaceMobileBtn"
                type="button"
                aria-haspopup="dialog"
                aria-expanded="false"
                aria-controls="stWorkspaceSheet"
                aria-label="Chuyển không gian học tập"
                class="st-ws-mobile-trigger md:hidden rounded-lg flex items-center text-xs font-semibold cursor-pointer shrink-0">
            <span class="st-nav-dot w-2 h-2 rounded-full shrink-0" aria-hidden="true"></span>
            <span class="st-ws-mobile-label truncate"><?= htmlE($wsPillShort) ?></span>
            <?php if (count($nav_workspaces) > 1): ?>
                <span class="px-1.5 py-0.5 rounded-md text-[10px] font-semibold tabular-nums st-ws-badge-chip leading-none"><?= count($nav_workspaces) ?></span>
            <?php endif; ?>
            <span class="material-symbols-outlined text-[15px]" aria-hidden="true">unfold_more</span>
        </button>

        <!-- Desktop / Tablet Workspace Switcher Popover -->
        <div class="relative shrink-0 hidden md:block" data-st-dropdown="workspace-switcher">
            <button id="stWorkspaceSwitcherBtn"
                    type="button"
                    data-st-dropdown-trigger
                    aria-haspopup="dialog"
                    aria-expanded="false"
                    aria-controls="stWorkspacePopover"
                    aria-label="Chuyển đổi không gian học tập"
                    class="st-ws-trigger h-10 px-2.5 xl:px-3 rounded-lg flex items-center gap-2 text-xs font-semibold cursor-pointer">
                <span class="st-ws-badge-chip px-1.5 py-0.5 rounded-md text-[10px] font-semibold shrink-0"><?= htmlE($wsPillTrack) ?></span>
                <span class="st-ws-label truncate"><?= htmlE($wsPillShort) ?></span>
                <?php if ($wsGroupBadge !== ''): ?>
                    <span class="st-ws-group-chip st-xl-inline-flex px-1.5 py-0.5 rounded-md text-[10px] font-semibold font-mono shrink-0"><?= htmlE($wsGroupBadge) ?></span>
                <?php endif; ?>
                <?php if (count($nav_workspaces) > 1): ?>
                    <span class="st-ws-count hidden sm:inline-flex items-center justify-center rounded-md text-[11px] font-semibold tabular-nums" title="Số không gian học tập"><?= count($nav_workspaces) ?></span>
                <?php endif; ?>
                <span class="st-nav-chevron material-symbols-outlined text-[16px] transition-transform duration-200" aria-hidden="true">expand_more</span>
            </button>

            <div id="stWorkspacePopover" class="st-nav-dropdown-menu absolute top-full right-0 pt-2 w-80 sm:w-96 z-50">
                <div class="bg-white dark:bg-slate-900 rounded-xl shadow-lg border border-slate-200 dark:border-slate-800 p-2.5 space-y-1.5">
                    <div class="px-3 py-2 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-slate-800 dark:text-slate-100 m-0">Không gian học tập</p>
                            <p class="text-[11px] font-normal text-slate-500 dark:text-slate-400 m-0 truncate">Menu &amp; nhãn tự đồng bộ khi chuyển</p>
                        </div>
                        <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-[11px] font-medium text-slate-700 dark:text-slate-200 tabular-nums shrink-0"><?= count($nav_workspaces) ?> mục</span>
                    </div>
                    <div class="st-ws-scroll-list custom-scrollbar space-y-1 pr-0.5">
                        <?php foreach ($nav_workspaces as $ws):
                            $wsKey = (string)($ws['workspace_key'] ?? '');
                            $isCurrWs = $nav_active_workspace && $wsKey !== '' && $wsKey === (string)($nav_active_workspace['workspace_key'] ?? '');
                            $wsTrack = (string)($ws['track_type'] ?? '');
                            $wsIsDone = (($ws['status'] ?? '') === 'completed' || ($ws['grading_status'] ?? '') === 'finalized');
                            $wsTrackLabel = $wsTrack === 'course_project' ? 'ĐA HP' : ($wsTrack === 'internship' ? 'TTTN' : ($wsTrack === 'b2b' ? 'TT DN' : 'KLTN'));
                            $wsIcon = $wsTrack === 'course_project' ? 'layers' : (($wsTrack === 'internship' || $wsTrack === 'b2b') ? 'business_center' : 'school');
                            $wsStatusText = $wsIsDone
                                ? 'Hoàn thành'
                                : ((($ws['status'] ?? '') === 'pending') ? 'Chờ duyệt' : ((($ws['status'] ?? '') === 'enrolled') ? 'Đã ghi danh' : 'Đang thực hiện'));
                            $wsBadgeCls = ($wsTrack === 'internship' || $wsTrack === 'b2b')
                                ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800'
                                : 'bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300 border-blue-200 dark:border-blue-800';
                        ?>
                        <button type="button"
                                class="st-ws-switch-btn st-ws-card w-full text-left flex items-center gap-3 px-3 py-2.5 rounded-lg cursor-pointer <?= $isCurrWs ? 'is-current' : '' ?>"
                                data-ws-key="<?= htmlE($wsKey) ?>"
                                data-reg-id="<?= (int)($ws['registration_id'] ?? 0) ?>"
                                data-section-id="<?= (int)($ws['section_id'] ?? 0) ?>"
                                data-track-type="<?= htmlE($wsTrack) ?>">
                            <div class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 border <?= $wsBadgeCls ?>">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true"><?= $wsIcon ?></span>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-1.5 flex-wrap mb-0.5">
                                    <span class="px-1.5 py-0.5 rounded-md border text-[10px] font-semibold shrink-0 <?= $wsBadgeCls ?>"><?= $wsTrackLabel ?></span>
                                    <span class="text-[10px] font-medium px-1.5 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300"><?= $wsStatusText ?></span>
                                    <?php if (!empty($ws['group_code'])): ?>
                                        <span class="text-[10px] font-semibold font-mono text-emerald-700 dark:text-emerald-300">Nhóm <?= htmlE($ws['group_code']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <p class="text-xs font-semibold truncate m-0"><?= htmlE($ws['label'] ?? '') ?></p>
                                <p class="text-[11px] font-normal text-slate-600 dark:text-slate-300 truncate mt-0.5 mb-0"><?= htmlE(trim(($ws['subtitle'] ?? '') . (!empty($ws['semester_label']) ? ' · ' . $ws['semester_label'] : ''), ' ·')) ?></p>
                            </div>
                            <span class="st-ws-action-slot shrink-0 flex items-center justify-center w-6 h-6">
                                <?php if ($isCurrWs): ?>
                                    <span class="material-symbols-outlined text-[18px]" title="Đang chọn" aria-hidden="true">check_circle</span>
                                <?php else: ?>
                                    <span class="material-symbols-outlined text-[16px] text-slate-400" aria-hidden="true">arrow_forward</span>
                                <?php endif; ?>
                            </span>
                        </button>
                        <?php endforeach; ?>
                    </div>
                    <div class="pt-1.5 mt-1 border-t border-slate-100 dark:border-slate-800">
                        <a href="<?= htmlE($stuBase . 'course-projects.php') ?>" class="flex items-center justify-between px-3 py-2 rounded-lg text-xs font-semibold text-blue-700 dark:text-blue-300 hover:bg-blue-50 dark:hover:bg-slate-800 transition-colors no-underline">
                            <span>Quản lý tất cả đồ án học phần</span>
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_forward</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!in_array($nav_mode, ['alumni', 'course_project_completed'], true)): ?>
        <a href="<?= htmlE($stuBase . 'e-profile.php') ?>"
           class="st-mtool-btn hidden sm:inline-flex <?= $current_page === 'e-profile.php' ? 'is-active' : '' ?>"
           aria-label="Hồ sơ học thuật điện tử"
           title="Hồ sơ học thuật điện tử (E-Profile)">
            <span class="material-symbols-outlined" aria-hidden="true">badge</span>
        </a>
        <?php endif; ?>

        <button id="themeToggle"
                type="button"
                aria-label="Chuyển chế độ giao diện"
                aria-pressed="false"
                class="st-mtool-btn"
                title="Đổi giao diện Sáng / Tối">
            <span class="material-symbols-outlined sun-icon" aria-hidden="true">light_mode</span>
            <span class="material-symbols-outlined moon-icon hidden" aria-hidden="true">dark_mode</span>
        </button>

        <!-- Dropdown: Recent Notifications Popover -->
        <div class="relative shrink-0" data-st-dropdown="notifications" data-st-click-only="true">
            <button id="stNotifBtn"
                    type="button"
                    data-st-dropdown-trigger
                    aria-expanded="false"
                    aria-haspopup="true"
                    aria-controls="stNotifPopover"
                    aria-label="Thông báo<?= $unread > 0 ? ' (' . $unread . ' chưa đọc)' : '' ?>"
                    title="Thông báo"
                    class="st-mtool-btn <?= $current_page === 'notifications.php' ? 'is-active' : '' ?>">
                <span class="material-symbols-outlined" aria-hidden="true">notifications</span>
                <?php if ($unread > 0): ?>
                    <span class="st-notif-badge"><?= $unread > 99 ? '99+' : $unread ?></span>
                <?php endif; ?>
            </button>

            <div id="stNotifPopover" class="st-nav-dropdown-menu absolute top-full right-0 pt-2 w-80 sm:w-96 z-50">
                <div class="st-notif-popover p-2.5 space-y-2">
                    <div class="px-2 py-1.5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-slate-900 dark:text-white m-0">Thông báo mới nhất</p>
                            <p class="text-[11px] font-normal text-slate-500 dark:text-slate-400 m-0 tabular-nums"><?= $unread ?> thông báo chưa đọc</p>
                        </div>
                        <a href="<?= htmlE($stuBase . 'notifications.php') ?>" class="text-[11px] font-semibold text-blue-700 dark:text-blue-400 no-underline whitespace-nowrap shrink-0">Xem tất cả</a>
                    </div>
                    <?php if (empty($recent_notifs)): ?>
                        <div class="px-3 py-6 text-center text-xs text-slate-500 dark:text-slate-400">
                            Chưa có thông báo nào.
                        </div>
                    <?php else: ?>
                        <div class="space-y-1 max-h-72 overflow-y-auto custom-scrollbar">
                            <?php foreach ($recent_notifs as $nf):
                                $nfUnread = empty($nf['is_read']);
                                $nfTitle = trim((string)($nf['title'] ?? 'Thông báo'));
                                $nfMsg = trim((string)($nf['message'] ?? ''));
                                $nfRawLink = trim((string)($nf['link'] ?? ''));
                                if ($nfRawLink === '' || preg_match('#^(?:javascript|data|vbscript):#i', $nfRawLink)) {
                                    $nfHref = $stuBase . 'notifications.php';
                                } elseif (str_starts_with($nfRawLink, '/') || preg_match('#^https?://#i', $nfRawLink)) {
                                    $nfHref = $nfRawLink;
                                } elseif (str_starts_with($nfRawLink, 'student/')) {
                                    $nfHref = $rootBase . $nfRawLink;
                                } else {
                                    $nfHref = $stuBase . ltrim($nfRawLink, './');
                                }
                                $nfTime = !empty($nf['created_at']) ? date('d/m H:i', strtotime((string)$nf['created_at'])) : '';
                            ?>
                            <a href="<?= htmlE($nfHref) ?>" class="st-notif-item <?= $nfUnread ? 'is-unread' : '' ?>">
                                <span class="w-2 h-2 rounded-full mt-1.5 shrink-0 <?= $nfUnread ? 'bg-blue-600 dark:bg-blue-400' : 'bg-slate-300 dark:bg-slate-600' ?>" aria-hidden="true"></span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="text-xs font-semibold text-slate-900 dark:text-slate-100 truncate m-0"><?= htmlE($nfTitle) ?></p>
                                        <?php if ($nfTime !== ''): ?>
                                            <span class="text-[10px] text-slate-400 dark:text-slate-500 tabular-nums shrink-0"><?= htmlE($nfTime) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($nfMsg !== ''): ?>
                                        <p class="text-[11px] font-normal text-slate-600 dark:text-slate-300 truncate mt-0.5 mb-0"><?= htmlE($nfMsg) ?></p>
                                    <?php endif; ?>
                                </div>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <div class="pt-1.5 border-t border-slate-100 dark:border-slate-800">
                        <a href="<?= htmlE($stuBase . 'notifications.php') ?>" class="flex items-center justify-between px-3 py-2 rounded-lg text-xs font-semibold text-blue-700 dark:text-blue-400 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors no-underline">
                            <span>Xem tất cả thông báo</span>
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_forward</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="h-6 w-px bg-slate-200 dark:bg-slate-800 hidden sm:block shrink-0 mx-0.5"></div>

        <!-- Dropdown: User Profile -->
        <div class="relative shrink-0" data-st-dropdown="user-profile">
            <button type="button" data-st-dropdown-trigger aria-expanded="false" aria-haspopup="true" class="flex items-center gap-2.5 cursor-pointer min-w-[44px] min-h-[44px] lg:min-w-0 lg:min-h-0 justify-center rounded-lg bg-transparent border-0 p-0" aria-label="Menu tài khoản sinh viên">
                <div class="text-right hidden xl:block min-w-0">
                    <p class="text-[11px] font-medium font-mono text-slate-500 dark:text-slate-400 leading-none mb-0.5 whitespace-nowrap"><?= htmlE($studentUsername) ?></p>
                    <p class="text-xs xl:text-sm font-semibold text-slate-900 dark:text-white leading-tight whitespace-nowrap truncate max-w-[160px] m-0"><?= htmlE($studentFullName) ?></p>
                </div>
                <div class="st-nav-avatar relative w-9 h-9 xl:w-10 xl:h-10 rounded-lg bg-[#0f172a] text-white flex items-center justify-center font-semibold text-xs shrink-0">
                    <span><?= htmlE($studentInitials) ?></span>
                    <span class="st-avatar-status" aria-hidden="true"></span>
                </div>
            </button>

            <div class="st-nav-dropdown-menu absolute top-full right-0 pt-2 w-64 z-50">
                <div class="bg-white dark:bg-slate-900 rounded-xl shadow-lg border border-slate-200 dark:border-slate-800 p-2 space-y-1">
                    <div class="px-3 py-2.5 border-b border-slate-100 dark:border-slate-800 mb-1">
                        <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-0.5">Đang đăng nhập</p>
                        <p class="text-xs font-semibold text-slate-900 dark:text-slate-100 truncate mb-0"><?= htmlE($studentFullName) ?></p>
                        <p class="text-[11px] font-mono font-medium text-slate-600 dark:text-slate-300 truncate mb-0"><?= htmlE($studentUsername) ?></p>
                    </div>
                    <a href="<?= htmlE($stuBase . 'profile.php') ?>" class="flex items-center gap-3 px-3 py-2 min-h-[44px] lg:min-h-0 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors text-slate-700 dark:text-slate-200 no-underline text-xs font-medium">
                        <span class="material-symbols-outlined text-[18px] text-slate-500 dark:text-slate-300" aria-hidden="true">account_circle</span>
                        <span>Hồ sơ cá nhân</span>
                    </a>
                    <a href="<?= htmlE($stuBase . 'e-profile.php') ?>" class="flex items-center gap-3 px-3 py-2 min-h-[44px] lg:min-h-0 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors text-slate-700 dark:text-slate-200 no-underline text-xs font-medium">
                        <span class="material-symbols-outlined text-[18px] text-slate-500 dark:text-slate-300" aria-hidden="true">badge</span>
                        <span>Hồ sơ học thuật số</span>
                    </a>
                    <?php if ($has_graduated_capstone && $nav_mode !== 'alumni'): ?>
                    <a href="<?= htmlE($stuBase . 'completion-certificate.php') ?>" data-no-spa class="st-cert-menu-link flex items-center gap-3 px-3 py-2 min-h-[44px] lg:min-h-0 rounded-lg transition-colors no-underline text-xs font-medium">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">workspace_premium</span>
                        <span>Chứng nhận tốt nghiệp</span>
                    </a>
                    <?php endif; ?>
                    <a href="<?= htmlE($rootBase . 'academic-documents.php') ?>" class="flex items-center gap-3 px-3 py-2 min-h-[44px] lg:min-h-0 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors text-slate-700 dark:text-slate-200 no-underline text-xs font-medium">
                        <span class="material-symbols-outlined text-[18px] text-slate-500 dark:text-slate-300" aria-hidden="true">article</span>
                        <span>Văn bản học thuật</span>
                    </a>
                    <div class="h-px bg-slate-100 dark:bg-slate-800 my-1 mx-2"></div>
                    <a href="<?= htmlE($rootBase . 'logout.php') ?>" data-no-spa class="flex items-center gap-3 px-3 py-2 min-h-[44px] lg:min-h-0 rounded-lg hover:bg-rose-50 dark:hover:bg-rose-950/30 transition-colors text-rose-700 dark:text-rose-300 no-underline text-xs font-medium">
                        <span class="material-symbols-outlined text-[18px] text-rose-600 dark:text-rose-400" aria-hidden="true">logout</span>
                        <span>Đăng xuất</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</nav>

<?php
$mob_active_slot = 0;
if ($nav_mode === 'alumni') {
    if ($is_tab_overview) $mob_active_slot = 1;
    elseif ($is_tab_eprof) $mob_active_slot = 2;
    elseif ($is_tab_cert) $mob_active_slot = 3;
    elseif ($is_tab_results) $mob_active_slot = 4;
    else $mob_active_slot = 5;
} elseif ($nav_mode === 'course_project' || $nav_mode === 'course_project_completed') {
    if ($is_tab_overview) $mob_active_slot = 1;
    elseif ($current_page === 'course-projects.php') $mob_active_slot = 2;
    elseif (in_array($current_page, ['submissions.php', 'my-registration.php', 'supervision-support.php', 'propose_topic.php'], true)) $mob_active_slot = 3;
    elseif (in_array($current_page, ['results.php', 'appeal_grade.php'], true)) $mob_active_slot = 4;
    else $mob_active_slot = 5;
} elseif ($nav_mode === 'internship') {
    if ($is_tab_overview) $mob_active_slot = 1;
    elseif ($is_tab_topics) $mob_active_slot = 2;
    elseif (in_array($current_page, ['logbook.php', 'internship-letter.php', 'my-registration.php', 'review-company.php'], true)) $mob_active_slot = 3;
    elseif (in_array($current_page, ['internship-final-submission.php', 'defense-schedule.php', 'results.php', 'appeal_grade.php'], true)) $mob_active_slot = 4;
    else $mob_active_slot = 5;
} else {
    if ($is_tab_overview) $mob_active_slot = 1;
    elseif (in_array($current_page, ['topics.php', 'recommendations.php', 'propose_topic.php'], true)) $mob_active_slot = 2;
    elseif (in_array($current_page, ['my-registration.php', 'submissions.php', 'change_topic.php', 'transfer_topic.php'], true)) $mob_active_slot = 3;
    elseif (in_array($current_page, ['final-submission.php', 'defense-schedule.php', 'results.php', 'appeal_grade.php'], true)) $mob_active_slot = 4;
    else $mob_active_slot = 5;
}
?>
<!-- Mobile Floating Capsule Dock (5-column labeled + monochrome worm pill) -->
<nav id="studentMobileNav" data-nav-mode="<?= htmlE($nav_mode) ?>" aria-label="Điều hướng di động" class="st-mob-dock lg:hidden fixed bottom-4 inset-x-3 z-50 px-4 sm:px-8 grid grid-cols-5 items-center">
    <div id="stMobWormPill" class="st-mob-worm-pill" aria-hidden="true"></div>
    <?php if ($nav_mode === 'alumni'): ?>
        <a href="<?= htmlE($stuBase . 'dashboard.php') ?>" class="st-mob-link <?= $mob_active_slot === 1 ? 'is-active' : '' ?>" <?= $mob_active_slot === 1 ? 'aria-current="page"' : '' ?>>
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">dashboard</span>
            <span class="st-mob-link-label">Tổng quan</span>
        </a>
        <a href="<?= htmlE($stuBase . 'e-profile.php') ?>" class="st-mob-link <?= $mob_active_slot === 2 ? 'is-active' : '' ?>" <?= $mob_active_slot === 2 ? 'aria-current="page"' : '' ?>>
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">verified_user</span>
            <span class="st-mob-link-label">Hồ sơ số</span>
        </a>
        <a href="<?= htmlE($stuBase . 'completion-certificate.php') ?>" data-no-spa class="st-mob-link st-mob-primary-slot <?= $mob_active_slot === 3 ? 'is-active' : '' ?>" <?= $mob_active_slot === 3 ? 'aria-current="page"' : '' ?>>
            <span class="material-symbols-outlined text-[22px]" aria-hidden="true">workspace_premium</span>
            <span class="st-mob-link-label">Chứng nhận</span>
        </a>
        <a href="<?= htmlE($stuBase . 'results.php') ?>" class="st-mob-link <?= $mob_active_slot === 4 ? 'is-active' : '' ?>" <?= $mob_active_slot === 4 ? 'aria-current="page"' : '' ?>>
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">verified</span>
            <span class="st-mob-link-label">Kết quả</span>
        </a>
    <?php elseif ($nav_mode === 'course_project' || $nav_mode === 'course_project_completed'): ?>
        <a href="<?= htmlE($stuBase . 'dashboard.php') ?>" class="st-mob-link <?= $mob_active_slot === 1 ? 'is-active' : '' ?>" <?= $mob_active_slot === 1 ? 'aria-current="page"' : '' ?>>
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">dashboard</span>
            <span class="st-mob-link-label">Tổng quan</span>
        </a>
        <a href="<?= htmlE($stuBase . 'course-projects.php' . $cpSectionParam) ?>" class="st-mob-link <?= $mob_active_slot === 2 ? 'is-active' : '' ?>" <?= $mob_active_slot === 2 ? 'aria-current="page"' : '' ?>>
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">layers</span>
            <span class="st-mob-link-label">Lớp HP</span>
        </a>
        <a href="<?= htmlE($stuBase . 'submissions.php') ?>" class="st-mob-link st-mob-primary-slot <?= $mob_active_slot === 3 ? 'is-active' : '' ?>" <?= $mob_active_slot === 3 ? 'aria-current="page"' : '' ?>>
            <span class="material-symbols-outlined text-[22px]" aria-hidden="true">history_edu</span>
            <span class="st-mob-link-label">Tiến độ</span>
        </a>
        <a href="<?= htmlE($stuBase . 'results.php') ?>" class="st-mob-link <?= $mob_active_slot === 4 ? 'is-active' : '' ?>" <?= $mob_active_slot === 4 ? 'aria-current="page"' : '' ?>>
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">verified</span>
            <span class="st-mob-link-label">Kết quả</span>
        </a>
    <?php elseif ($nav_mode === 'internship'): ?>
        <a href="<?= htmlE($stuBase . 'dashboard.php') ?>" class="st-mob-link <?= $mob_active_slot === 1 ? 'is-active' : '' ?>" <?= $mob_active_slot === 1 ? 'aria-current="page"' : '' ?>>
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">dashboard</span>
            <span class="st-mob-link-label">Tổng quan</span>
        </a>
        <a href="<?= htmlE($stuBase . 'topics.php') ?>" class="st-mob-link <?= $mob_active_slot === 2 ? 'is-active' : '' ?>" <?= $mob_active_slot === 2 ? 'aria-current="page"' : '' ?>>
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">explore</span>
            <span class="st-mob-link-label">Đề tài</span>
        </a>
        <a href="<?= htmlE($stuBase . 'logbook.php') ?>" class="st-mob-link st-mob-primary-slot <?= $mob_active_slot === 3 ? 'is-active' : '' ?>" <?= $mob_active_slot === 3 ? 'aria-current="page"' : '' ?>>
            <span class="material-symbols-outlined text-[22px]" aria-hidden="true">history_edu</span>
            <span class="st-mob-link-label">Nhật ký</span>
        </a>
        <a href="<?= htmlE($stuBase . 'internship-final-submission.php') ?>" class="st-mob-link <?= $mob_active_slot === 4 ? 'is-active' : '' ?>" <?= $mob_active_slot === 4 ? 'aria-current="page"' : '' ?>>
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">business_center</span>
            <span class="st-mob-link-label">Nộp bài</span>
        </a>
    <?php else: ?>
        <a href="<?= htmlE($stuBase . 'dashboard.php') ?>" class="st-mob-link <?= $mob_active_slot === 1 ? 'is-active' : '' ?>" <?= $mob_active_slot === 1 ? 'aria-current="page"' : '' ?>>
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">dashboard</span>
            <span class="st-mob-link-label">Tổng quan</span>
        </a>
        <a href="<?= htmlE($stuBase . 'topics.php') ?>" class="st-mob-link <?= $mob_active_slot === 2 ? 'is-active' : '' ?>" <?= $mob_active_slot === 2 ? 'aria-current="page"' : '' ?>>
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">explore</span>
            <span class="st-mob-link-label">Đề tài</span>
        </a>
        <a href="<?= htmlE($stuBase . 'my-registration.php') ?>" class="st-mob-link st-mob-primary-slot <?= $mob_active_slot === 3 ? 'is-active' : '' ?>" <?= $mob_active_slot === 3 ? 'aria-current="page"' : '' ?>>
            <span class="material-symbols-outlined text-[22px]" aria-hidden="true">history_edu</span>
            <span class="st-mob-link-label">Thực hiện</span>
        </a>
        <a href="<?= htmlE($stuBase . 'final-submission.php') ?>" class="st-mob-link <?= $mob_active_slot === 4 ? 'is-active' : '' ?>" <?= $mob_active_slot === 4 ? 'aria-current="page"' : '' ?>>
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">school</span>
            <span class="st-mob-link-label">Nộp bài</span>
        </a>
    <?php endif; ?>
    <button type="button" id="stMoreSheetBtn" class="st-mob-link <?= $mob_active_slot === 5 ? 'is-active' : '' ?>" aria-haspopup="dialog" aria-expanded="false" aria-controls="stStudentMoreSheet">
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">apps</span>
        <span class="st-mob-link-label">Thêm</span>
    </button>
</nav>

<!-- Mobile More Bottom Sheet -->
<div id="stMoreBackdrop" class="st-more-backdrop lg:hidden" aria-hidden="true"></div>
<div id="stStudentMoreSheet" class="st-more-sheet lg:hidden flex flex-col gap-3" role="dialog" aria-modal="true" aria-labelledby="stMoreSheetTitle" aria-hidden="true">
    <div class="st-sheet-grab" aria-hidden="true"></div>
    <div class="flex items-center justify-between gap-3 pb-2.5 border-b border-slate-100 dark:border-slate-800">
        <div class="flex items-center gap-3 min-w-0">
            <div class="st-nav-avatar relative w-11 h-11 rounded-lg bg-[#0f172a] text-white flex items-center justify-center font-semibold text-sm shrink-0">
                <span><?= htmlE($studentInitials) ?></span>
                <span class="st-avatar-status" aria-hidden="true"></span>
            </div>
            <div class="min-w-0">
                <h2 id="stMoreSheetTitle" class="text-sm font-semibold text-slate-900 dark:text-white truncate m-0 font-headline"><?= htmlE($studentFullName) ?></h2>
                <p class="text-[11px] font-mono text-slate-500 dark:text-slate-400 truncate m-0"><?= htmlE($studentUsername) ?> · <?= htmlE($modeMeta['kicker']) ?></p>
            </div>
        </div>
        <button id="stMoreSheetClose" type="button" aria-label="Đóng bảng tiện ích sinh viên" class="w-11 h-11 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 border-0 flex items-center justify-center cursor-pointer shrink-0">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
        </button>
    </div>

    <div class="grid grid-cols-2 gap-2">
        <a href="<?= htmlE($stuBase . 'profile.php') ?>" class="st-sheet-tile <?= $current_page === 'profile.php' ? 'is-active' : '' ?>">
            <span class="material-symbols-outlined text-[19px] shrink-0" aria-hidden="true">account_circle</span>
            <span class="text-xs font-semibold truncate">Hồ sơ cá nhân</span>
        </a>
        <a href="<?= htmlE($stuBase . 'e-profile.php') ?>" class="st-sheet-tile <?= $current_page === 'e-profile.php' ? 'is-active' : '' ?>">
            <span class="material-symbols-outlined text-[19px] shrink-0" aria-hidden="true">badge</span>
            <span class="text-xs font-semibold truncate">Hồ sơ số</span>
        </a>
        <a href="<?= htmlE($stuBase . 'course-projects.php' . $cpSectionParam) ?>" class="st-sheet-tile <?= $current_page === 'course-projects.php' ? 'is-active' : '' ?>">
            <span class="material-symbols-outlined text-[19px] shrink-0" aria-hidden="true">layers</span>
            <span class="text-xs font-semibold truncate">Đồ án học phần</span>
        </a>
        <a href="<?= htmlE($stuBase . 'recommendations.php') ?>" class="st-sheet-tile <?= $current_page === 'recommendations.php' ? 'is-active' : '' ?>">
            <span class="material-symbols-outlined text-[19px] shrink-0" aria-hidden="true">psychology</span>
            <span class="text-xs font-semibold truncate">AI gợi ý</span>
        </a>
        <a href="<?= htmlE($stuBase . 'propose_topic.php') ?>" class="st-sheet-tile <?= $current_page === 'propose_topic.php' ? 'is-active' : '' ?>">
            <span class="material-symbols-outlined text-[19px] shrink-0" aria-hidden="true">lightbulb</span>
            <span class="text-xs font-semibold truncate">Tự đề xuất</span>
        </a>
        <a href="<?= htmlE($stuBase . 'supervision-support.php') ?>" class="st-sheet-tile <?= $current_page === 'supervision-support.php' ? 'is-active' : '' ?>">
            <span class="material-symbols-outlined text-[19px] shrink-0" aria-hidden="true">support_agent</span>
            <span class="text-xs font-semibold truncate">Hỗ trợ GVHD</span>
        </a>
        <?php if ($nav_reg_type === 'internship'): ?>
        <a href="<?= htmlE($stuBase . 'internship-letter.php') ?>" class="st-sheet-tile <?= $current_page === 'internship-letter.php' ? 'is-active' : '' ?>">
            <span class="material-symbols-outlined text-[19px] shrink-0" aria-hidden="true">description</span>
            <span class="text-xs font-semibold truncate">Giấy giới thiệu</span>
        </a>
        <?php endif; ?>
        <a href="<?= htmlE($stuBase . 'notifications.php') ?>" class="st-sheet-tile justify-between <?= $current_page === 'notifications.php' ? 'is-active' : '' ?>">
            <span class="flex items-center gap-2 min-w-0">
                <span class="material-symbols-outlined text-[19px] shrink-0" aria-hidden="true">notifications</span>
                <span class="text-xs font-semibold truncate">Thông báo</span>
            </span>
            <?php if ($unread > 0): ?>
                <span class="px-1.5 py-0.5 rounded-full bg-rose-600 text-white text-[10px] font-semibold tabular-nums shrink-0"><?= $unread > 99 ? '99+' : $unread ?></span>
            <?php endif; ?>
        </a>
        <a href="<?= htmlE($rootBase . 'academic-documents.php') ?>" class="st-sheet-tile">
            <span class="material-symbols-outlined text-[19px] shrink-0" aria-hidden="true">article</span>
            <span class="text-xs font-semibold truncate">Văn bản học thuật</span>
        </a>
    </div>

    <?php if (count($nav_workspaces) > 1): ?>
    <button type="button" id="stMoreSwitchWsBtn" class="st-sheet-tile w-full justify-between">
        <span class="flex items-center gap-2.5 min-w-0">
            <span class="material-symbols-outlined text-[19px] text-blue-700 dark:text-blue-400 shrink-0" aria-hidden="true">swap_horiz</span>
            <span class="text-xs font-semibold truncate">Chuyển không gian học tập (<?= count($nav_workspaces) ?>)</span>
        </span>
        <span class="material-symbols-outlined text-[18px] text-slate-400 shrink-0" aria-hidden="true">chevron_right</span>
    </button>
    <?php endif; ?>

    <div class="grid grid-cols-2 gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
        <button type="button" id="stSheetThemeBtn" aria-pressed="false" class="st-sheet-tile justify-center">
            <span data-st-sheet-theme-icon class="material-symbols-outlined text-[18px] shrink-0" aria-hidden="true">light_mode</span>
            <span data-st-sheet-theme-label class="text-xs font-semibold truncate">Giao diện: Sáng</span>
        </button>
        <a href="<?= htmlE($rootBase . 'logout.php') ?>" data-no-spa class="min-h-[44px] flex items-center justify-center gap-2 px-3 py-2.5 rounded-lg bg-rose-50 dark:bg-rose-950/30 text-rose-700 dark:text-rose-300 text-xs font-semibold no-underline">
            <span class="material-symbols-outlined text-[18px] shrink-0" aria-hidden="true">logout</span>
            <span>Đăng xuất</span>
        </a>
    </div>
</div>

<?php if (!empty($nav_workspaces)): ?>
<!-- Mobile Workspace Bottom Sheet -->
<div id="stWorkspaceBackdrop" class="st-ws-backdrop md:hidden" aria-hidden="true"></div>
<div id="stWorkspaceSheet" class="st-ws-sheet md:hidden p-4 pb-8 flex flex-col gap-3" role="dialog" aria-modal="true" aria-labelledby="stWsSheetTitle" aria-hidden="true">
    <div class="st-sheet-grab" aria-hidden="true"></div>
    <div class="flex items-center justify-between gap-3 pb-2 border-b border-slate-100 dark:border-slate-800">
        <div class="min-w-0">
            <h2 id="stWsSheetTitle" class="text-sm font-semibold text-slate-900 dark:text-white m-0 font-headline">Chuyển không gian học tập</h2>
            <p class="text-[11px] font-normal text-slate-500 dark:text-slate-400 m-0">Menu và trạng thái tự đồng bộ theo học phần / đề tài</p>
        </div>
        <button id="stWorkspaceSheetClose" type="button" aria-label="Đóng bảng chuyển workspace" class="w-11 h-11 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 border-0 flex items-center justify-center cursor-pointer shrink-0">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
        </button>
    </div>
    <div class="overflow-y-auto custom-scrollbar space-y-1.5 flex-1 pr-0.5">
        <?php foreach ($nav_workspaces as $ws):
            $wsKey = (string)($ws['workspace_key'] ?? '');
            $isCurrWs = $nav_active_workspace && $wsKey !== '' && $wsKey === (string)($nav_active_workspace['workspace_key'] ?? '');
            $wsTrack = (string)($ws['track_type'] ?? '');
            $wsIsDone = (($ws['status'] ?? '') === 'completed' || ($ws['grading_status'] ?? '') === 'finalized');
            $wsTrackLabel = $wsTrack === 'course_project' ? 'ĐA HP' : ($wsTrack === 'internship' ? 'TTTN' : ($wsTrack === 'b2b' ? 'TT DN' : 'KLTN'));
            $wsIcon = $wsTrack === 'course_project' ? 'layers' : (($wsTrack === 'internship' || $wsTrack === 'b2b') ? 'business_center' : 'school');
            $wsStatusText = $wsIsDone
                ? 'Hoàn thành'
                : ((($ws['status'] ?? '') === 'pending') ? 'Chờ duyệt' : ((($ws['status'] ?? '') === 'enrolled') ? 'Đã ghi danh' : 'Đang thực hiện'));
            $wsBadgeCls = ($wsTrack === 'internship' || $wsTrack === 'b2b')
                ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800'
                : 'bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300 border-blue-200 dark:border-blue-800';
        ?>
        <button type="button"
                class="st-ws-switch-btn st-ws-card w-full min-h-[44px] text-left flex items-center gap-3 px-3 py-2.5 rounded-lg cursor-pointer <?= $isCurrWs ? 'is-current' : '' ?>"
                data-ws-key="<?= htmlE($wsKey) ?>"
                data-reg-id="<?= (int)($ws['registration_id'] ?? 0) ?>"
                data-section-id="<?= (int)($ws['section_id'] ?? 0) ?>"
                data-track-type="<?= htmlE($wsTrack) ?>">
            <div class="w-10 h-10 rounded-lg flex items-center justify-center shrink-0 border <?= $wsBadgeCls ?>">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true"><?= $wsIcon ?></span>
            </div>
            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-1.5 flex-wrap mb-0.5">
                    <span class="px-1.5 py-0.5 rounded-md border text-[10px] font-semibold shrink-0 <?= $wsBadgeCls ?>"><?= $wsTrackLabel ?></span>
                    <span class="text-[10px] font-medium px-1.5 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300"><?= $wsStatusText ?></span>
                    <?php if (!empty($ws['group_code'])): ?>
                        <span class="text-[10px] font-semibold font-mono text-emerald-700 dark:text-emerald-300">Nhóm <?= htmlE($ws['group_code']) ?></span>
                    <?php endif; ?>
                </div>
                <p class="text-xs font-semibold truncate m-0"><?= htmlE($ws['label'] ?? '') ?></p>
                <p class="text-[11px] font-normal text-slate-600 dark:text-slate-300 truncate mt-0.5 mb-0"><?= htmlE(trim(($ws['subtitle'] ?? '') . (!empty($ws['semester_label']) ? ' · ' . $ws['semester_label'] : ''), ' ·')) ?></p>
            </div>
            <span class="st-ws-action-slot shrink-0 flex items-center justify-center w-6 h-6">
                <?php if ($isCurrWs): ?>
                    <span class="material-symbols-outlined text-[20px]" title="Đang chọn" aria-hidden="true">check_circle</span>
                <?php else: ?>
                    <span class="material-symbols-outlined text-[18px] text-slate-400" aria-hidden="true">arrow_forward</span>
                <?php endif; ?>
            </span>
        </button>
        <?php endforeach; ?>
    </div>
    <a href="<?= htmlE($stuBase . 'course-projects.php') ?>" class="min-h-[44px] flex items-center justify-between px-4 py-2.5 rounded-lg bg-blue-50 dark:bg-blue-950/60 text-xs font-semibold text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800 no-underline">
        <span>Quản lý tất cả đồ án học phần</span>
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
    </a>
</div>
<?php endif; ?>
