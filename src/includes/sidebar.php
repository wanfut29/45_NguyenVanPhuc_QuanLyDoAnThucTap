<?php
require_once __DIR__ . '/../services/NotificationService.php';

// Note: Deadline notifications run via dedicated cron container (BUG-REG-067)
if (isset($_SESSION['user_id'])) {
    $unreadNotis = NotificationService::getUnread($_SESSION['user_id']);
    $notiCount = count($unreadNotis);
} else {
    $unreadNotis = [];
    $notiCount = 0;
}

$role = currentRole();

// Định nghĩa hiển thị tên Role tiếng Việt
$role_names = [
    'admin' => 'Quản trị viên',
    'lecturer' => 'Giảng viên',
    'student' => 'Sinh viên',
    'enterprise' => 'Doanh nghiệp',
    'it_admin' => 'Quản trị Hệ thống',
    'secretary' => 'Giáo vụ Khoa',
    'dean' => 'Trưởng Khoa',
];

// User Identity Context for Header & Sidebar
$currentUserId = (int)($_SESSION['user_id'] ?? 0);
$currentFullName = $_SESSION['full_name'] ?? 'Người dùng';
$currentUsername = $_SESSION['username'] ?? '';
$currentRoleName = $role_names[$role] ?? 'Thành viên';
$currentDepartment = '';
$currentAvatarUrl = '';
$currentEmail = '';
$currentRank = '';
$currentClass = '';

if ($currentUserId > 0) {
    if (!isset($_SESSION['user_meta_cached'])) {
        try {
            $userMeta = fetchOne("SELECT department, avatar_url, email, academic_rank, class_name FROM users WHERE id = ? LIMIT 1", [$currentUserId]);
            if ($userMeta) {
                $_SESSION['user_department'] = $userMeta['department'] ?? '';
                $_SESSION['user_avatar_url'] = $userMeta['avatar_url'] ?? '';
                $_SESSION['user_email'] = $userMeta['email'] ?? '';
                $_SESSION['user_rank'] = $userMeta['academic_rank'] ?? '';
                $_SESSION['user_class'] = $userMeta['class_name'] ?? '';
                $_SESSION['user_meta_cached'] = true;
            }
        } catch (\Throwable $e) {
            // fail-closed fallback
        }
    }
    $currentDepartment = $_SESSION['user_department'] ?? '';
    $currentAvatarUrl = $_SESSION['user_avatar_url'] ?? '';
    $currentEmail = $_SESSION['user_email'] ?? '';
    $currentRank = $_SESSION['user_rank'] ?? '';
    $currentClass = $_SESSION['user_class'] ?? '';
}

if (!function_exists('getUserInitials')) {
    function getUserInitials(string $fullName): string
    {
        $words = preg_split('/\s+/u', trim($fullName));
        if (empty($words) || empty($words[0])) {
            return 'U';
        }
        if (count($words) === 1) {
            return mb_strtoupper(mb_substr($words[0], 0, 1, 'UTF-8'), 'UTF-8');
        }
        $first = mb_substr($words[0], 0, 1, 'UTF-8');
        $last = mb_substr($words[count($words) - 1], 0, 1, 'UTF-8');
        return mb_strtoupper($first . $last, 'UTF-8');
    }
}

if (!function_exists('getProfileUrl')) {
    function getProfileUrl(string $role): string
    {
        switch ($role) {
            case 'lecturer':
                return BASE_URL . '/lecturer/profile.php';
            case 'student':
                return BASE_URL . '/student/profile.php';
            case 'dean':
                return BASE_URL . '/dean/profile.php';
            case 'enterprise':
                return BASE_URL . '/enterprise/profile.php';
            case 'secretary':
            case 'it_admin':
            case 'admin':
            default:
                return BASE_URL . '/admin/profile.php';
        }
    }
}

if (!function_exists('isActive')) {
    function isActive($filename): string
    {
        return basename($_SERVER['PHP_SELF'] ?? '') === $filename ? 'sidebar-current' : '';
    }
}

// Build structured, role-isolated navigation groups (Overview/Dashboard always first)
$stSidebarGroups = [];

if ($role === 'student') {
    $locked = function_exists('isDefensePhaseLocked') && isDefensePhaseLocked();
    $stSidebarGroups[] = [
        'label' => 'Tổng quan',
        'items' => [
            ['/student/dashboard.php', 'dashboard.php', 'space_dashboard', 'Tổng quan học vụ'],
            ['/academic-documents.php', 'academic-documents.php', 'article', 'Văn bản học thuật'],
        ],
    ];
    $execItems = [];
    if (!$locked) {
        $execItems[] = ['/student/course-projects.php', 'course-projects.php', 'layers', 'Đồ án Học phần (Tín chỉ)'];
        $execItems[] = ['/student/topics.php', 'topics.php', 'search', 'Tìm đề tài'];
        $execItems[] = ['/student/propose_topic.php', 'propose_topic.php', 'lightbulb', 'Tự đề xuất đề tài'];
        $execItems[] = ['/student/my-registration.php', 'my-registration.php', 'assignment', 'Đơn đăng ký'];
        $execItems[] = ['/student/submissions.php', 'submissions.php', 'upload_file', 'Nộp báo cáo tiến độ'];
        $execItems[] = ['/student/supervision-support.php', 'supervision-support.php', 'support_agent', 'Hỗ trợ hướng dẫn'];
    }
    $execItems[] = ['/student/defense-schedule.php', 'defense-schedule.php', 'calendar_month', 'Lịch bảo vệ'];
    if (!$locked) {
        $execItems[] = ['/student/change_topic.php', 'change_topic.php', 'swap_horiz', 'Xin đổi đề tài'];
    }
    $stSidebarGroups[] = [
        'label' => 'Đồ án & Thực tập',
        'items' => $execItems,
    ];
    $personalItems = [
        ['/student/academic-credential.php', 'academic-credential.php', 'workspace_premium', 'Chứng nhận của tôi'],
    ];
    if (!$locked) {
        $personalItems[] = ['/student/recommendations.php', 'recommendations.php', 'auto_awesome', 'AI gợi ý đề tài'];
        $personalItems[] = ['/student/appeal_grade.php', 'appeal_grade.php', 'gavel', 'Khiếu nại điểm'];
    }
    $personalItems[] = ['/student/profile.php', 'profile.php', 'person', 'Hồ sơ cá nhân'];
    $stSidebarGroups[] = [
        'label' => 'Hồ sơ & Tiện ích',
        'items' => $personalItems,
    ];
} elseif ($role === 'lecturer') {
    $stSidebarGroups = [
        [
            'label' => 'Tổng quan',
            'items' => [
                ['/lecturer/dashboard.php', 'dashboard.php', 'space_dashboard', 'Bảng điều khiển'],
                ['/academic-documents.php', 'academic-documents.php', 'article', 'Văn bản học thuật'],
            ],
        ],
        [
            'label' => 'Đề tài & Đăng ký',
            'items' => [
                ['/lecturer/topics.php', 'topics.php', 'library_books', 'Đề tài của tôi'],
                ['/lecturer/course_sections.php', 'course_sections.php', 'layers', 'Lớp Đồ án Học phần'],
                ['/lecturer/registrations.php', 'registrations.php', 'fact_check', 'Duyệt đăng ký'],
                ['/lecturer/topic_requests.php', 'topic_requests.php', 'edit_note', 'Duyệt đổi tên đề tài'],
                ['/lecturer/topic_transfer_requests.php', 'topic_transfer_requests.php', 'swap_horiz', 'Duyệt chuyển nhóm'],
            ],
        ],
        [
            'label' => 'Hướng dẫn & Hội đồng',
            'items' => [
                ['/lecturer/students.php', 'students.php', 'groups', 'Sinh viên hướng dẫn'],
                ['/lecturer/submissions.php', 'submissions.php', 'edit_document', 'Tiến độ & Chấm bài'],
                ['/lecturer/council.php', 'council.php', 'gavel', 'Lịch Hội đồng'],
                ['/lecturer/support-requests.php', 'support-requests.php', 'support_agent', 'Liên hệ & Giải trình SV'],
            ],
        ],
        [
            'label' => 'Công cụ & Cá nhân',
            'items' => [
                ['/lecturer/recommendations.php', 'recommendations.php', 'psychology', 'Trợ lý AI tìm SV'],
                ['/lecturer/profile.php', 'profile.php', 'badge', 'Hồ sơ giảng viên'],
            ],
        ],
    ];
} elseif ($role === 'dean') {
    // Explicit /dean/notifications.php route preserved for Dean governance
    $stSidebarGroups = [
        [
            'label' => 'Điều hành Khoa',
            'items' => [
                ['/dean/dashboard.php', 'dashboard.php', 'space_dashboard', 'Tổng quan điều hành'],
                ['/admin/analytics.php', 'analytics.php', 'query_stats', 'Phân tích học thuật'],
                ['/academic-documents.php', 'academic-documents.php', 'article', 'Văn bản học thuật'],
            ],
        ],
        [
            'label' => 'Kế hoạch & Nhân sự',
            'items' => [
                ['/admin/registration_rounds.php', 'registration_rounds.php', 'event_repeat', 'Quản lý đợt đăng ký'],
                ['/admin/courses.php', 'courses.php', 'menu_book', 'Danh mục Học phần ĐA'],
                ['/admin/course_sections.php', 'course_sections.php', 'layers', 'Lớp Học phần Đồ án'],
                ['/dean/quotas.php', 'quotas.php', 'assignment_ind', 'Chỉ tiêu hướng dẫn'],
                ['/dean/transfer.php', 'transfer.php', 'swap_horiz', 'Điều chuyển hướng dẫn'],
                ['/admin/late_submissions.php', 'late_submissions.php', 'event_busy', 'Theo dõi trễ hạn'],
            ],
        ],
        [
            'label' => 'Phê duyệt & Doanh nghiệp',
            'items' => [
                ['/admin/approve_topics.php', 'approve_topics.php', 'playlist_add_check', 'Duyệt đề tài & Đăng ký'],
                ['/admin/approve_cancels.php', 'approve_cancels.php', 'rule', 'Duyệt hủy / Bảo lưu'],
                ['/admin/enterprises.php', 'enterprises.php', 'business_center', 'Đối tác Doanh nghiệp'],
                ['/admin/enterprise-memberships.php', 'enterprise-memberships.php', 'handshake', 'Quan hệ tài khoản DN'],
                ['/admin/internship_monitor.php', 'internship_monitor.php', 'monitoring', 'Giám sát Thực tập B2B'],
            ],
        ],
        [
            'label' => 'Chất lượng, Điểm & Chứng nhận',
            'items' => [
                ['/admin/minutes_management.php', 'minutes_management.php', 'folder_open', 'Biên bản & Kết quả'],
                ['/admin/unlock_requests.php', 'unlock_requests.php', 'lock_open', 'Duyệt mở khóa điểm'],
                ['/dean/appeals.php', 'appeals.php', 'gavel', 'Giải quyết khiếu nại'],
                ['/dean/support-cases.php', 'support-cases.php', 'support_agent', 'Hỗ trợ & Bảo vệ SV'],
                ['/admin/integrity_check.php', 'integrity_check.php', 'plagiarism', 'Kiểm định đạo văn'],
                ['/admin/academic-credentials.php', 'academic-credentials.php', 'workspace_premium', 'Chứng nhận học thuật'],
                ['/admin/export_center.php', 'export_center.php', 'package_2', 'Trung tâm xuất dữ liệu'],
                ['/admin/export_results.php', 'export_results.php', 'table_view', 'Báo cáo tổng kết KQ'],
            ],
        ],
        [
            'label' => 'Cá nhân',
            'items' => [
                ['/dean/notifications.php', 'notifications.php', 'notifications', 'Trung tâm thông báo'],
                ['/dean/profile.php', 'profile.php', 'account_circle', 'Hồ sơ cá nhân'],
            ],
        ],
    ];
} elseif ($role === 'secretary') {
    $stSidebarGroups = [
        [
            'label' => 'Điều hành Học vụ',
            'items' => [
                ['/admin/dashboard_sec.php', 'dashboard_sec.php', 'space_dashboard', 'Bàn làm việc Giáo vụ'],
                ['/admin/dashboard.php', 'dashboard.php', 'analytics', 'Trung tâm học vụ'],
                ['/admin/administration.php', 'administration.php', 'task_alt', 'Quản trị hồ sơ nộp'],
                ['/admin/registration_rounds.php', 'registration_rounds.php', 'event_repeat', 'Kế hoạch & Chỉ tiêu'],
                ['/admin/allocation.php', 'allocation.php', 'hub', 'Điều phối nguyện vọng'],
                ['/academic-documents.php', 'academic-documents.php', 'article', 'Văn bản học thuật'],
            ],
        ],
        [
            'label' => 'Danh mục & Dữ liệu',
            'items' => [
                ['/admin/students.php', 'students.php', 'school', 'Hồ sơ sinh viên'],
                ['/admin/lecturers.php', 'lecturers.php', 'co_present', 'Hồ sơ giảng viên'],
                ['/admin/users.php', 'users.php', 'manage_accounts', 'Quản trị tài khoản'],
                ['/admin/topics.php', 'topics.php', 'library_books', 'Ngân hàng đề tài'],
                ['/admin/courses.php', 'courses.php', 'menu_book', 'Danh mục Học phần ĐA'],
                ['/admin/course_sections.php', 'course_sections.php', 'layers', 'Lớp Học phần Đồ án'],
            ],
        ],
        [
            'label' => 'Doanh nghiệp & Thực tập B2B',
            'items' => [
                ['/admin/enterprises.php', 'enterprises.php', 'business_center', 'Đối tác Doanh nghiệp'],
                ['/admin/enterprise-memberships.php', 'enterprise-memberships.php', 'handshake', 'Quan hệ tài khoản DN'],
                ['/admin/audit_topics.php', 'audit_topics.php', 'fact_check', 'Thẩm định đề tài B2B'],
                ['/admin/internship_monitor.php', 'internship_monitor.php', 'monitoring', 'Giám sát Thực tập B2B'],
                ['/admin/manage-letters.php', 'manage-letters.php', 'description', 'Giấy giới thiệu'],
            ],
        ],
        [
            'label' => 'Hội đồng, Điểm & Chứng nhận',
            'items' => [
                ['/admin/defense.php', 'defense.php', 'event_available', 'Lịch bảo vệ'],
                ['/admin/council-scheduler.php', 'council-scheduler.php', 'auto_schedule', 'Tự động lập lịch'],
                ['/admin/minutes_management.php', 'minutes_management.php', 'folder_open', 'Biên bản & Điểm số'],
                ['/admin/unlock_requests.php', 'unlock_requests.php', 'lock_open', 'Duyệt mở khóa điểm'],
                ['/admin/appeals_management.php', 'appeals_management.php', 'gavel', 'Quản lý khiếu nại'],
                ['/admin/late_submissions.php', 'late_submissions.php', 'event_busy', 'Kiểm soát trễ hạn'],
                ['/admin/integrity_check.php', 'integrity_check.php', 'plagiarism', 'Kiểm tra đạo văn'],
                ['/admin/academic-credentials.php', 'academic-credentials.php', 'workspace_premium', 'Chứng nhận học thuật'],
            ],
        ],
        [
            'label' => 'Báo cáo & Hệ thống',
            'items' => [
                ['/admin/analytics.php', 'analytics.php', 'query_stats', 'Trung tâm phân tích'],
                ['/admin/export_center.php', 'export_center.php', 'package_2', 'Trung tâm xuất dữ liệu'],
                ['/admin/export_results.php', 'export_results.php', 'table_view', 'Xuất báo cáo Excel'],
                ['/admin/notifications.php', 'notifications.php', 'campaign', 'Trung tâm thông báo'],
                ['/admin/settings.php', 'settings.php', 'tune', 'Quy chế & Cấu hình'],
                ['/admin/profile.php', 'profile.php', 'account_circle', 'Hồ sơ cá nhân'],
            ],
        ],
    ];
} elseif ($role === 'enterprise') {
    $stSidebarGroups = [
        [
            'label' => 'Tổng quan',
            'items' => [
                ['/enterprise/dashboard.php', 'dashboard.php', 'space_dashboard', 'Tổng quan B2B'],
                ['/academic-documents.php', 'academic-documents.php', 'article', 'Văn bản học thuật'],
            ],
        ],
        [
            'label' => 'Tuyển chọn Thực tập',
            'items' => [
                ['/enterprise/topics.php', 'topics.php', 'business_center', 'Quản lý đề tài'],
                ['/enterprise/applications.php', 'applications.php', 'person_search', 'Hồ sơ ứng tuyển'],
                ['/enterprise/talent-hunter.php', 'talent-hunter.php', 'psychology', 'Tìm kiếm ứng viên AI'],
            ],
        ],
        [
            'label' => 'Giám sát & Đánh giá',
            'items' => [
                ['/enterprise/intern-logbooks.php', 'intern-logbooks.php', 'history_edu', 'Giám sát nhật ký'],
                ['/enterprise/evaluations.php', 'evaluations.php', 'verified_user', 'Chấm điểm & Ký số'],
                ['/enterprise/reviews.php', 'reviews.php', 'star', 'Phản hồi & Tín nhiệm'],
            ],
        ],
        [
            'label' => 'Đơn vị',
            'items' => [
                ['/enterprise/profile.php', 'profile.php', 'apartment', 'Thông tin công ty'],
            ],
        ],
    ];
} elseif ($role === 'it_admin' || $role === 'admin') {
    $overviewItems = [
        ['/admin/dashboard.php', 'dashboard.php', 'space_dashboard', 'Bảng điều khiển'],
        ['/admin/registration_rounds.php', 'registration_rounds.php', 'event_repeat', 'Đợt đăng ký & Chỉ tiêu'],
        ['/admin/courses.php', 'courses.php', 'menu_book', 'Danh mục Học phần ĐA'],
        ['/admin/course_sections.php', 'course_sections.php', 'layers', 'Lớp Học phần Đồ án'],
    ];
    if ($role === 'admin') {
        $overviewItems[] = ['/admin/council-scheduler.php', 'council-scheduler.php', 'auto_schedule', 'Lập lịch Hội đồng AI'];
        $overviewItems[] = ['/academic-documents.php', 'academic-documents.php', 'article', 'Văn bản học thuật'];
    }

    $b2bItems = [
        ['/admin/enterprises.php', 'enterprises.php', 'business_center', 'Đối tác Doanh nghiệp'],
    ];
    if ($role === 'admin') {
        $b2bItems[] = ['/admin/enterprise-memberships.php', 'enterprise-memberships.php', 'handshake', 'Quan hệ tài khoản DN'];
        $b2bItems[] = ['/admin/audit_topics.php', 'audit_topics.php', 'fact_check', 'Thẩm định đề tài B2B'];
        $b2bItems[] = ['/admin/internship_monitor.php', 'internship_monitor.php', 'monitoring', 'Giám sát Thực tập B2B'];
    }
    $b2bItems[] = ['/admin/manage-letters.php', 'manage-letters.php', 'description', 'Giấy giới thiệu'];

    $infraItems = [];
    if ($role === 'admin') {
        $infraItems[] = ['/admin/academic-credentials.php', 'academic-credentials.php', 'workspace_premium', 'Chứng nhận học thuật'];
    }
    $infraItems[] = ['/admin/users.php', 'users.php', 'manage_accounts', 'Quản lý tài khoản'];
    $infraItems[] = ['/admin/sync_erp.php', 'sync_erp.php', 'cloud_sync', 'Đồng bộ ERP'];
    $infraItems[] = ['/admin/generate_vectors.php', 'generate_vectors.php', 'model_training', 'Chỉ mục Vector AI'];
    $infraItems[] = ['/admin/system_logs.php', 'system_logs.php', 'policy', 'Nhật ký kiểm toán'];
    if ($role === 'admin') {
        $infraItems[] = ['/admin/settings.php', 'settings.php', 'tune', 'Cấu hình hệ thống'];
    }

    $stSidebarGroups = [
        ['label' => 'Tổng quan & Điều phối', 'items' => $overviewItems],
        ['label' => 'Doanh nghiệp & Thực tập', 'items' => $b2bItems],
        ['label' => 'Hạ tầng & Quản trị', 'items' => $infraItems],
        [
            'label' => 'Cá nhân',
            'items' => [
                ['/admin/profile.php', 'profile.php', 'account_circle', 'Hồ sơ cá nhân'],
            ],
        ],
    ];
}

$sidebarRound = function_exists('getCurrentRound') ? getCurrentRound() : null;
$sidebarRoundLabel = $sidebarRound
    ? (formatSemesterLabel($sidebarRound['semester'] ?? 'HK1', true) . ' • ' . ($sidebarRound['academic_year'] ?? '2026-2027'))
    : 'HK1 • 2026-2027';
?>

<?php $GLOBALS['__st_has_sidebar_shell'] = true; ?>
<div id="sidebarOverlay" aria-hidden="true" onclick="closeSidebar()"></div>

<div id="stAppShell" class="st-app-shell">
<aside id="mainSidebar" aria-labelledby="sidebar-title" data-sidebar-role="<?= htmlE($role ?? '') ?>">
    <div class="sidebar-sticky-inner">
        <div class="sidebar-brand st-sb-brand">
            <a href="<?= BASE_URL ?>/index.php" class="sidebar-brand-link st-sb-brand-link" title="Trang chủ Smart-Thesis">
                <div class="sidebar-logo-wrap st-sb-logo-wrap">
                    <img src="<?= BASE_URL ?>/assets/img/logo.png" alt="Logo CTUT" width="28" height="28" class="sidebar-logo">
                </div>
                <div class="st-sb-brand-meta min-w-0">
                    <span id="sidebar-title" class="st-sb-brand-title">Smart-Thesis</span>
                    <span class="st-sb-role-pill"><?= htmlE($currentRoleName) ?></span>
                </div>
            </a>
            <button type="button" class="sidebar-close" data-sidebar-close onclick="closeSidebar()" aria-label="Đóng menu">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
            </button>
        </div>

        <nav id="sidebarScrollArea" class="st-sb-nav" aria-label="Điều hướng chính">
            <?php foreach ($stSidebarGroups as $group): ?>
                <div class="st-sb-group">
                    <div class="st-sb-group-label"><?= htmlE($group['label']) ?></div>
                    <div class="st-sb-group-items">
                        <?php foreach ($group['items'] as [$relHref, $matchFile, $iconName, $itemLabel]):
                            $activeClass = isActive($matchFile);
                        ?>
                            <a href="<?= BASE_URL . $relHref ?>" class="st-sb-link<?= $activeClass !== '' ? ' ' . $activeClass : '' ?>" title="<?= htmlE($itemLabel) ?>"<?= $activeClass !== '' ? ' aria-current="page"' : '' ?>>
                                <span class="material-symbols-outlined st-sb-icon" aria-hidden="true"><?= htmlE($iconName) ?></span>
                                <span class="st-sb-label"><?= htmlE($itemLabel) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-actions st-sb-footer">
            <div class="sidebar-status-box st-sb-status flex items-center justify-between gap-2">
                <span class="flex items-center gap-2 min-w-0 truncate">
                    <span class="w-2 h-2 rounded-full bg-emerald-600 dark:bg-emerald-400 shrink-0" aria-hidden="true"></span>
                    <span class="truncate"><?= htmlE($sidebarRoundLabel) ?></span>
                </span>
                <span class="text-[11px] font-medium font-mono text-slate-600 dark:text-slate-300 tabular-nums shrink-0">v2.6</span>
            </div>
            <a href="<?= BASE_URL ?>/logout.php" class="st-sb-link st-sb-logout" title="Đăng xuất">
                <span class="material-symbols-outlined st-sb-icon" aria-hidden="true">logout</span>
                <span class="st-sb-label">Đăng xuất</span>
            </a>
        </div>
    </div>
</aside>

<div id="stMainColumn" class="st-main-column min-w-0">
<script src="<?= BASE_URL ?>/assets/js/sidebar.js?v=<?= (int) @filemtime(__DIR__ . '/../assets/js/sidebar.js') ?>"></script>

<header id="sharedTopbar" class="flex items-center justify-between z-30 font-body transition-colors">
    <!-- Left: Hamburger, Density & Global Command Search -->
    <div class="flex items-center gap-2 flex-1 min-w-0">
        <button type="button" class="sidebar-trigger min-w-[44px] min-h-[44px] lg:min-w-0 lg:min-h-0 p-2.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors" data-sidebar-open onclick="toggleSidebar()" aria-controls="mainSidebar" aria-expanded="false" aria-label="Mở menu">
            <span class="material-symbols-outlined text-[22px]" aria-hidden="true">menu</span>
        </button>

        <button type="button" class="sidebar-density flex items-center justify-center w-9 h-9 rounded-lg text-slate-600 dark:text-slate-300 hover:text-blue-600 hover:bg-blue-50 dark:hover:bg-slate-800 transition-colors" data-sidebar-density aria-controls="mainSidebar" aria-pressed="false" aria-label="Thu gọn sidebar" title="Thu gọn sidebar">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">left_panel_close</span>
        </button>

        <button type="button" id="mobileSearchToggle" class="sm:hidden inline-flex items-center justify-center min-w-[44px] min-h-[44px] w-11 h-11 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 transition-colors cursor-pointer shrink-0" aria-label="Mở tìm kiếm toàn cục" aria-expanded="false" aria-controls="globalSearchBox">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">search</span>
        </button>

        <div id="globalSearchBox" class="hidden sm:block relative w-full min-w-0 max-w-sm sm:max-w-md md:max-w-lg group ml-1">
            <span class="st-search-icon material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-500 dark:text-slate-400 text-[18px] transition-colors" aria-hidden="true">search</span>
            <input id="globalSearchInput" aria-label="Tìm hồ sơ, đồ án, giảng viên" class="w-full min-w-0 pl-9 pr-10 py-2 min-h-[44px] sm:min-h-0 bg-slate-100/80 dark:bg-slate-800/80 border border-slate-200/70 dark:border-slate-700/80 rounded-lg text-xs font-medium focus:bg-white dark:focus:bg-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition-colors font-body text-slate-800 dark:text-slate-100 placeholder-slate-500 dark:placeholder-slate-400" placeholder="Tìm sinh viên, đề tài, giảng viên..." type="text" autocomplete="off" />
            <kbd class="hidden sm:inline-block absolute right-2.5 top-1/2 -translate-y-1/2 text-[10px] font-semibold font-mono text-slate-600 dark:text-slate-300 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 px-1.5 py-0.5 rounded pointer-events-none">/</kbd>

            <!-- Global Search Results Overlay -->
            <div id="globalSearchOverlay" class="hidden absolute top-full left-0 right-0 mt-2 bg-white dark:bg-slate-900 rounded-xl shadow-lg border border-slate-200 dark:border-slate-800 overflow-hidden z-[100] max-h-[460px] flex flex-col">
                <div id="globalSearchResults" class="overflow-y-auto no-scrollbar p-2"></div>
                <div class="px-4 py-2.5 bg-slate-50 dark:bg-slate-800/70 border-t border-slate-100 dark:border-slate-800 flex justify-between items-center text-[11px] font-medium text-slate-600 dark:text-slate-300">
                    <span>Phím tắt: /</span>
                    <span>Nhấn Esc để đóng</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Right: Quick Actions, Theme Toggle, Notifications & User Profile -->
    <div class="flex items-center shrink-0 gap-1.5 sm:gap-2">
        <div class="hidden md:flex items-center gap-1.5 pr-1 border-r border-slate-200 dark:border-slate-800">
            <?php if ($role !== 'it_admin'): ?>
            <a href="<?= BASE_URL ?>/academic-documents.php" class="inline-flex items-center gap-1.5 px-3 py-1.5 min-h-[44px] lg:min-h-0 rounded-lg bg-slate-50 dark:bg-slate-800/80 hover:bg-blue-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 hover:text-blue-600 text-xs font-medium border border-slate-200/80 dark:border-slate-700/80 transition-colors no-underline" title="Văn bản & Biểu mẫu học thuật">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">article</span>
                <span class="hidden xl:inline">Biểu mẫu</span>
            </a>
            <?php endif; ?>
            <?php if (in_array($role, ['admin', 'dean', 'secretary', 'it_admin'], true)): ?>
                <a href="<?= BASE_URL ?>/admin/announcements.php" class="min-w-[44px] min-h-[44px] lg:min-w-0 lg:min-h-0 w-9 h-9 rounded-lg bg-slate-50 dark:bg-slate-800/80 hover:bg-blue-50 dark:hover:bg-slate-800 text-slate-600 dark:text-slate-300 hover:text-blue-600 border border-slate-200/80 dark:border-slate-700/80 transition-colors flex items-center justify-center no-underline" title="Tạo thông báo mới" aria-label="Tạo thông báo mới">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">campaign</span>
                </a>
                <?php if (in_array($role, ['admin', 'dean', 'secretary'], true)): ?>
                <a href="<?= BASE_URL ?>/admin/export_center.php" onclick="if(window.DDSSDashboard && document.querySelector('[data-ddss-tab=\'trust\']')) { event.preventDefault(); document.querySelector('[data-ddss-tab=\'trust\']').click(); }" class="min-w-[44px] min-h-[44px] lg:min-w-0 lg:min-h-0 w-9 h-9 rounded-lg bg-slate-50 dark:bg-slate-800/80 hover:bg-emerald-50 dark:hover:bg-slate-800 text-slate-600 dark:text-slate-300 hover:text-emerald-600 border border-slate-200/80 dark:border-slate-700/80 transition-colors flex items-center justify-center no-underline" title="Xuất báo cáo nhanh" aria-label="Xuất báo cáo nhanh">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">file_download</span>
                </a>
                <?php endif; ?>
            <?php elseif ($role === 'lecturer'): ?>
                <a href="<?= BASE_URL ?>/lecturer/recommendations.php" class="inline-flex items-center gap-1.5 px-3 py-1.5 min-h-[44px] lg:min-h-0 rounded-lg bg-blue-50 dark:bg-blue-950/50 hover:bg-blue-50 dark:hover:bg-slate-800 text-blue-700 dark:text-blue-300 text-xs font-medium border border-blue-200 dark:border-blue-800 transition-colors no-underline" title="Trợ lý AI tìm sinh viên">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">psychology</span>
                    <span class="hidden xl:inline">AI Tìm SV</span>
                </a>
            <?php endif; ?>
        </div>

        <!-- Theme Toggle Button -->
        <button type="button" id="themeToggle" data-st-theme-toggle class="flex items-center justify-center min-w-[44px] min-h-[44px] lg:min-w-0 lg:min-h-0 w-11 h-11 lg:w-9 lg:h-9 rounded-lg bg-slate-50 dark:bg-slate-800/80 hover:bg-blue-50 dark:hover:bg-slate-800 text-slate-600 dark:text-slate-300 hover:text-blue-600 border border-slate-200/80 dark:border-slate-700/80 transition-colors cursor-pointer" aria-label="Đổi giao diện Sáng / Tối" aria-pressed="false" title="Đổi giao diện Sáng / Tối">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">dark_mode</span>
        </button>

        <!-- Notification Center Dropdown -->
        <div class="relative" id="notiDropdown">
            <button onclick="toggleNotiPanel()" id="notiBellBtn" class="relative flex items-center justify-center min-w-[44px] min-h-[44px] lg:min-w-0 lg:min-h-0 w-11 h-11 lg:w-9 lg:h-9 rounded-lg bg-slate-50 dark:bg-slate-800/80 hover:bg-blue-50 dark:hover:bg-slate-800 text-slate-600 dark:text-slate-300 hover:text-blue-600 border border-slate-200/80 dark:border-slate-700/80 transition-colors cursor-pointer" type="button" aria-label="Thông báo" aria-expanded="false" aria-haspopup="true">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">notifications</span>
                <?php if ($notiCount > 0): ?>
                    <span id="desktopNotiBadge" class="absolute -top-1 -right-1 bg-rose-600 rounded-full border-2 border-white dark:border-slate-900 text-[10px] text-white font-semibold flex items-center justify-center h-4 min-w-4 px-1"><?= $notiCount ?></span>
                <?php else: ?>
                    <span id="desktopNotiBadge" class="hidden absolute -top-1 -right-1 bg-rose-600 rounded-full border-2 border-white dark:border-slate-900 text-[10px] text-white font-semibold flex items-center justify-center h-4 min-w-4 px-1"></span>
                <?php endif; ?>
            </button>

            <div id="notiPanel" class="hidden absolute right-0 mt-2 w-[calc(100vw-2rem)] sm:w-[400px] max-w-[400px] bg-white dark:bg-slate-900 rounded-xl shadow-lg border border-slate-200 dark:border-slate-800 overflow-hidden z-[99] origin-top-right transition-colors">
                <div class="px-5 py-3.5 border-b border-slate-100 dark:border-slate-800 flex justify-between items-center bg-slate-50/70 dark:bg-slate-800/40">
                    <div>
                        <div class="flex items-center gap-2">
                            <p class="font-semibold text-base text-slate-900 dark:text-white m-0 tracking-tight font-headline">Thông báo</p>
                            <span id="headerNotiCount" class="hidden text-[11px] bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 px-2 py-0.5 rounded-md border border-blue-200 dark:border-blue-800 font-semibold tabular-nums">0</span>
                        </div>
                        <p class="text-xs font-medium text-slate-600 dark:text-slate-300 mt-0.5 mb-0">Trung tâm điều hành nghiệp vụ</p>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <button onclick="window.notiManager.toggleSound()" id="notiSoundBtn" class="min-w-[44px] min-h-[44px] lg:min-w-0 lg:min-h-0 w-9 h-9 lg:w-8 lg:h-8 rounded-lg text-slate-600 dark:text-slate-300 hover:text-blue-600 hover:bg-blue-50 dark:hover:bg-slate-800 transition-colors flex items-center justify-center border border-transparent cursor-pointer" title="Bật/Tắt âm thanh thông báo" aria-label="Bật/Tắt âm thanh thông báo">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">volume_up</span>
                        </button>
                        <button onclick="markAllRead()" class="min-w-[44px] min-h-[44px] lg:min-w-0 lg:min-h-0 w-9 h-9 lg:w-8 lg:h-8 rounded-lg text-blue-700 dark:text-blue-300 hover:bg-blue-50 dark:hover:bg-slate-800 transition-colors flex items-center justify-center bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800 cursor-pointer" title="Đánh dấu tất cả đã đọc" aria-label="Đánh dấu tất cả đã đọc">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">done_all</span>
                        </button>
                    </div>
                </div>

                <div class="px-4 pt-3 pb-2 bg-white dark:bg-slate-900">
                    <div class="flex items-center p-1 bg-slate-100/80 dark:bg-slate-800/60 rounded-lg border border-slate-200/60 dark:border-slate-700/60">
                        <button onclick="switchNotiTab('unread')" id="tab-unread" class="noti-tab active flex-1 text-xs font-semibold py-2 min-h-[44px] lg:min-h-0 lg:py-1.5 rounded-lg transition-colors border-none outline-none bg-white dark:bg-slate-800 text-blue-700 dark:text-blue-300 shadow-sm flex items-center justify-center gap-1.5 cursor-pointer">
                            <span>Chưa đọc</span>
                            <span id="tabUnreadCount" class="text-[11px] tabular-nums">(0)</span>
                        </button>
                        <button onclick="switchNotiTab('all')" id="tab-all" class="noti-tab flex-1 text-xs font-semibold py-2 min-h-[44px] lg:min-h-0 lg:py-1.5 rounded-lg transition-colors border-none outline-none text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white flex items-center justify-center gap-1.5 cursor-pointer bg-transparent">
                            <span>Tất cả</span>
                            <span id="tabAllCount" class="text-[11px] tabular-nums">(0)</span>
                        </button>
                    </div>
                </div>

                <div id="notiList" class="max-h-[360px] overflow-y-auto no-scrollbar divide-y divide-slate-100 dark:divide-slate-800/60 bg-white dark:bg-slate-900"></div>

                <div class="p-3 bg-slate-50/80 dark:bg-slate-800/50 border-t border-slate-100 dark:border-slate-800 flex items-center justify-center">
                    <?php
                    $history_url = BASE_URL . "/$role/notifications.php";
                    if (in_array($role, ['secretary', 'it_admin', 'admin'], true)) {
                        $history_url = BASE_URL . "/admin/notifications.php";
                    }
                    ?>
                    <a href="<?= htmlE($history_url) ?>" class="min-h-[44px] lg:min-h-0 px-3 text-xs font-medium text-slate-700 dark:text-slate-200 hover:text-blue-600 transition-colors flex items-center gap-1.5 no-underline">
                        <span class="material-symbols-outlined text-[16px] text-blue-600 dark:text-blue-400" aria-hidden="true">history</span>
                        <span>Xem toàn bộ lịch sử thông báo</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- User Profile Dropdown -->
        <div class="relative" id="userProfileDropdown">
            <button onclick="toggleUserProfile()" id="userProfileBtn" class="flex items-center gap-2.5 min-w-[44px] min-h-[44px] lg:min-w-0 lg:min-h-0 pl-1.5 pr-2.5 py-1 rounded-lg bg-slate-50 dark:bg-slate-800/80 hover:bg-slate-100 dark:hover:bg-slate-800 border border-slate-200/80 dark:border-slate-700/80 transition-colors group text-left cursor-pointer" type="button" aria-expanded="false" aria-haspopup="true" aria-label="Menu tài khoản">
                <div class="relative flex-shrink-0">
                    <?php if (!empty($currentAvatarUrl)): ?>
                        <img src="<?= htmlE($currentAvatarUrl) ?>" alt="Avatar" class="w-8 h-8 rounded-lg object-cover border border-slate-200 dark:border-slate-700">
                    <?php else: ?>
                        <div class="st-user-avatar w-8 h-8 rounded-lg bg-[#0f172a] text-white font-semibold text-xs flex items-center justify-center">
                            <?= htmlE(getUserInitials($currentFullName)) ?>
                        </div>
                    <?php endif; ?>
                    <span class="absolute -bottom-0.5 -right-0.5 w-2.5 h-2.5 rounded-full bg-emerald-600 border-2 border-white dark:border-slate-900"></span>
                </div>
                <div class="hidden sm:flex flex-col min-w-0 pr-0.5">
                    <span class="text-xs font-semibold text-slate-800 dark:text-slate-100 truncate max-w-[120px] xl:max-w-[150px] leading-tight"><?= htmlE($currentFullName) ?></span>
                    <span class="text-[11px] font-medium text-slate-600 dark:text-slate-300 truncate max-w-[120px] xl:max-w-[150px] leading-tight"><?= htmlE($currentUsername) ?> · <?= htmlE($currentRoleName) ?></span>
                </div>
                <span class="material-symbols-outlined text-[18px] text-slate-500 dark:text-slate-400 group-hover:text-slate-700 dark:group-hover:text-slate-200 transition-transform" aria-hidden="true">expand_more</span>
            </button>

            <div id="userProfilePanel" class="hidden absolute right-0 mt-2 w-72 bg-white dark:bg-slate-900 rounded-xl shadow-lg border border-slate-200 dark:border-slate-800 overflow-hidden z-[99] origin-top-right transition-colors">
                <div class="st-profile-panel-head p-4 bg-slate-50 dark:bg-slate-800 border-b border-slate-200 dark:border-slate-800 flex items-center gap-3">
                    <?php if (!empty($currentAvatarUrl)): ?>
                        <img src="<?= htmlE($currentAvatarUrl) ?>" alt="Avatar" class="w-11 h-11 rounded-lg object-cover border border-slate-200 dark:border-slate-700 flex-shrink-0">
                    <?php else: ?>
                        <div class="st-user-avatar-soft w-11 h-11 rounded-lg font-semibold text-sm flex items-center justify-center flex-shrink-0">
                            <?= htmlE(getUserInitials($currentFullName)) ?>
                        </div>
                    <?php endif; ?>
                    <div class="min-w-0 flex-1">
                        <div class="font-semibold text-sm text-slate-900 dark:text-white truncate"><?= htmlE($currentFullName) ?></div>
                        <div class="text-xs font-medium text-slate-600 dark:text-slate-300 truncate"><?= htmlE($currentUsername) ?><?= !empty($currentClass) ? ' · ' . htmlE($currentClass) : '' ?></div>
                        <div class="mt-1 flex items-center gap-1.5 flex-wrap">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800"><?= htmlE($currentRoleName) ?></span>
                            <?php if (!empty($currentRank)): ?>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700"><?= htmlE($currentRank) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <?php if (!empty($currentDepartment)): ?>
                    <div class="px-4 py-2 bg-slate-50/70 dark:bg-slate-800/40 border-b border-slate-100 dark:border-slate-800 text-xs text-slate-600 dark:text-slate-300 flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[16px] text-slate-500 dark:text-slate-400" aria-hidden="true">domain</span>
                        <span class="truncate font-medium"><?= htmlE($currentDepartment) ?></span>
                    </div>
                <?php endif; ?>

                <div class="p-2 space-y-0.5">
                    <a href="<?= htmlE(getProfileUrl($role)) ?>" class="flex items-center gap-3 px-3 py-2 min-h-[44px] lg:min-h-0 rounded-lg text-xs font-medium text-slate-700 dark:text-slate-200 hover:text-blue-600 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors no-underline">
                        <span class="material-symbols-outlined text-[18px] text-slate-500 dark:text-slate-400" aria-hidden="true">person</span>
                        <span>Hồ sơ cá nhân</span>
                    </a>
                    <?php if ($role !== 'it_admin'): ?>
                    <a href="<?= BASE_URL ?>/academic-documents.php" class="flex items-center gap-3 px-3 py-2 min-h-[44px] lg:min-h-0 rounded-lg text-xs font-medium text-slate-700 dark:text-slate-200 hover:text-blue-600 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors no-underline">
                        <span class="material-symbols-outlined text-[18px] text-slate-500 dark:text-slate-400" aria-hidden="true">article</span>
                        <span>Văn bản &amp; Biểu mẫu</span>
                    </a>
                    <?php endif; ?>
                    <?php if ($role === 'student'): ?>
                        <a href="<?= BASE_URL ?>/student/academic-credential.php" class="flex items-center gap-3 px-3 py-2 min-h-[44px] lg:min-h-0 rounded-lg text-xs font-medium text-slate-700 dark:text-slate-200 hover:text-blue-600 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors no-underline">
                            <span class="material-symbols-outlined text-[18px] text-emerald-600 dark:text-emerald-400" aria-hidden="true">verified</span>
                            <span>Chứng nhận học thuật</span>
                        </a>
                    <?php endif; ?>
                </div>

                <div class="h-px bg-slate-100 dark:bg-slate-800 my-1"></div>

                <div class="p-2">
                    <a href="<?= BASE_URL ?>/logout.php" class="flex items-center gap-3 px-3 py-2 min-h-[44px] lg:min-h-0 rounded-lg text-xs font-medium text-rose-700 dark:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition-colors no-underline">
                        <span class="material-symbols-outlined text-[18px] text-rose-600 dark:text-rose-400" aria-hidden="true">logout</span>
                        <span>Đăng xuất</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</header>

<!-- Notification System Assets -->
<div id="toastContainer" class="fixed bottom-6 right-6 z-[100] flex flex-col gap-3 items-end pointer-events-none"></div>

<style>
    @keyframes bell-shake {
        0%, 100% { transform: rotate(0); }
        10% { transform: rotate(15deg); }
        20% { transform: rotate(-15deg); }
        30% { transform: rotate(10deg); }
        40% { transform: rotate(-10deg); }
        50% { transform: rotate(5deg); }
        60% { transform: rotate(-5deg); }
    }

    .bell-shaking {
        animation: bell-shake 0.8s ease-in-out;
    }

    .noti-tab {
        border: none !important;
        outline: none !important;
        background: transparent;
    }

    .noti-tab.active {
        background: #ffffff !important;
        color: #1d4ed8 !important;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.06) !important;
    }

    html.dark .noti-tab.active,
    .dark .noti-tab.active {
        background: #1d2330 !important;
        color: #60a5fa !important;
    }

    #notiPanel {
        transition: opacity 160ms cubic-bezier(0.22, 1, 0.36, 1), transform 160ms cubic-bezier(0.22, 1, 0.36, 1);
    }

    #notiPanel.hidden {
        display: none !important;
        visibility: hidden;
        opacity: 0;
        pointer-events: none;
    }

    .no-scrollbar {
        scrollbar-width: thin;
        scrollbar-color: #cbd5e1 transparent;
    }

    .no-scrollbar::-webkit-scrollbar {
        width: 5px;
    }

    .no-scrollbar::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 9999px;
    }

    @keyframes toast-in {
        from { transform: translateX(100%) scale(0.95); opacity: 0; }
        to { transform: translateX(0) scale(1); opacity: 1; }
    }

    .toast-item {
        animation: toast-in 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }
</style>

<script>
    function toggleUserProfile() {
        const userPanel = document.getElementById('userProfilePanel');
        const userBtn = document.getElementById('userProfileBtn');
        const notiPanel = document.getElementById('notiPanel');
        if (notiPanel && !notiPanel.classList.contains('hidden')) {
            notiPanel.classList.add('hidden');
        }
        if (userPanel) {
            userPanel.classList.toggle('hidden');
            const isOpen = !userPanel.classList.contains('hidden');
            userBtn?.setAttribute('aria-expanded', String(isOpen));
        }
    }

    document.addEventListener('click', function(e) {
        const userPanel = document.getElementById('userProfilePanel');
        const userDropdown = document.getElementById('userProfileDropdown');
        if (userPanel && userDropdown && !userDropdown.contains(e.target) && !userPanel.classList.contains('hidden')) {
            userPanel.classList.add('hidden');
            const userBtn = document.getElementById('userProfileBtn');
            userBtn?.setAttribute('aria-expanded', 'false');
        }
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && !e.defaultPrevented) {
            const notiPanel = document.getElementById('notiPanel');
            if (notiPanel && !notiPanel.classList.contains('hidden')) {
                toggleNotiPanel();
            }
            const userPanel = document.getElementById('userProfilePanel');
            if (userPanel && !userPanel.classList.contains('hidden')) {
                userPanel.classList.add('hidden');
                const userBtn = document.getElementById('userProfileBtn');
                userBtn?.setAttribute('aria-expanded', 'false');
            }
            if (typeof closeSidebar === 'function') {
                closeSidebar();
            }
        }
    });
</script>

<script src="<?= BASE_URL ?>/assets/js/notification-center.js"></script>
<script src="<?= BASE_URL ?>/assets/js/global-search.js"></script>
<script src="<?= BASE_URL ?>/assets/js/spa-navigation.js?v=<?= (int) @filemtime(__DIR__ . '/../assets/js/spa-navigation.js') ?>"></script>

<main id="sharedContent" class="st-compact-scope min-h-screen pb-8 flex flex-col relative min-w-0">
    <div class="flex-1 min-w-0">
