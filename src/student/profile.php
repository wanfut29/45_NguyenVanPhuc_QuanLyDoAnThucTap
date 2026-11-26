<?php
declare(strict_types=1);

require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../vendor/autoload.php';
if (file_exists(__DIR__ . '/../includes/error_page.php')) {
    require_once __DIR__ . '/../includes/error_page.php';
}

use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

// 1. AUTH & SECURITY
checkRole('student');
$actorId = (int)currentUser();

// Do NOT accept $_GET['id']; Personal Profile belongs strictly to the authenticated student.
$studentId = $actorId;

$csrfToken = CsrfManager::generateToken();

// 2. POST HANDLERS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;
    if (!CsrfManager::validateToken($token)) {
        if (function_exists('render_error_page')) {
            render_error_page(403, 'Phiên làm việc hết hạn', 'Token bảo mật CSRF không hợp lệ hoặc đã hết hạn. Vui lòng quay lại và tải lại trang.', BASE_URL . '/student/profile.php');
        }
        http_response_code(403);
        exit('Lỗi bảo mật: Token CSRF không hợp lệ hoặc đã hết hạn.');
    }

    // 2.1 Candidate Discovery Privacy Settings
    if (isset($_POST['update_candidate_visibility'])) {
        $optin = (isset($_POST['allow_candidate_discovery']) && $_POST['allow_candidate_discovery'] === '1') ? '1' : '0';
        $settingKey = 'optin_candidate_' . $studentId;

        execute(
            "INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)",
            [$settingKey, $optin]
        );

        $optinB2B = (isset($_POST['allow_b2b_discovery']) && $_POST['allow_b2b_discovery'] === '1') ? '1' : '0';
        $settingKeyB2B = 'optin_b2b_candidate_' . $studentId;
        execute(
            "INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)",
            [$settingKeyB2B, $optinB2B]
        );

        setFlash('success', 'Đã cập nhật cài đặt quyền riêng tư và chia sẻ hồ sơ ứng viên thành công.');
        header('Location: profile.php');
        exit;
    }

    // 2.2 User-managed Personal Info & Self-Declared Skills
    if (isset($_POST['update_personal_profile'])) {
        $fullName = trim((string)($_POST['full_name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $expertise = trim((string)($_POST['expertise'] ?? ''));
        $rawSkills = trim((string)($_POST['skills'] ?? ''));

        if ($fullName === '' || mb_strlen($fullName) > 100) {
            setFlash('error', 'Họ và tên không được để trống và tối đa 100 ký tự.');
            header('Location: profile.php');
            exit;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100) {
            setFlash('error', 'Địa chỉ email cá nhân không hợp lệ.');
            header('Location: profile.php');
            exit;
        }
        if (mb_strlen($phone) > 20) {
            setFlash('error', 'Số điện thoại tối đa 20 ký tự.');
            header('Location: profile.php');
            exit;
        }

        // Normalize comma-separated self-declared skills while preserving plain string format
        $parts = array_filter(array_map(static fn(string $s): string => trim($s), preg_split('/[,;\n]+/', $rawSkills) ?: []), static fn(string $s): bool => $s !== '');
        $normalizedSkills = implode(', ', array_values(array_unique($parts)));

        execute(
            "UPDATE users SET full_name = ?, email = ?, phone = ?, expertise = ?, skills = ? WHERE id = ? AND role = 'student'",
            [$fullName, $email, $phone !== '' ? $phone : null, $expertise !== '' ? $expertise : null, $normalizedSkills !== '' ? $normalizedSkills : null, $studentId]
        );
        $_SESSION['full_name'] = $fullName;

        setFlash('success', 'Đã cập nhật thông tin cá nhân và kỹ năng tự khai báo (SELF_DECLARED).');
        header('Location: profile.php');
        exit;
    }

    // 2.3 Password Update (requires current password verification)
    if (isset($_POST['change_password'])) {
        $currentPass = (string)($_POST['current_password'] ?? '');
        $newPass = (string)($_POST['new_password'] ?? '');
        $confirmPass = (string)($_POST['confirm_password'] ?? '');

        $userRow = fetchOne("SELECT password FROM users WHERE id = ? AND is_deleted = 0", [$studentId]);
        if (!$userRow || !password_verify($currentPass, (string)$userRow['password'])) {
            setFlash('error', 'Mật khẩu hiện tại không chính xác.');
            header('Location: profile.php');
            exit;
        }
        if (mb_strlen($newPass) < 8) {
            setFlash('error', 'Mật khẩu mới phải có tối thiểu 8 ký tự.');
            header('Location: profile.php');
            exit;
        }
        if ($newPass !== $confirmPass) {
            setFlash('error', 'Xác nhận mật khẩu mới không khớp.');
            header('Location: profile.php');
            exit;
        }

        $newHash = password_hash($newPass, PASSWORD_DEFAULT);
        execute("UPDATE users SET password = ? WHERE id = ?", [$newHash, $studentId]);

        setFlash('success', 'Đã đổi mật khẩu tài khoản an toàn.');
        header('Location: profile.php');
        exit;
    }
}

// 3. LOAD USER-MANAGED PERSONAL RECORD ONLY (Never mixes Institutional Electronic Academic Profile)
$user = fetchOne(
    "SELECT id, username, full_name, email, phone, class_name, department, expertise, skills, avatar_url
     FROM users
     WHERE id = ? AND is_deleted = 0",
    [$studentId]
);

if (!$user) {
    if (function_exists('render_error_page')) {
        render_error_page(404, 'Không tìm thấy tài khoản', 'Không tìm thấy thông tin tài khoản sinh viên tương ứng với phiên đăng nhập.', BASE_URL . '/student/dashboard.php');
    }
    http_response_code(404);
    exit('Không tìm thấy thông tin tài khoản sinh viên.');
}

$optinRow = fetchOne("SELECT setting_value FROM system_settings WHERE setting_key = ?", ['optin_candidate_' . $studentId]);
$isOptedIn = ($optinRow['setting_value'] ?? '0') === '1';

$optinB2BRow = fetchOne("SELECT setting_value FROM system_settings WHERE setting_key = ?", ['optin_b2b_candidate_' . $studentId]);
$isOptedInB2B = ($optinB2BRow['setting_value'] ?? '0') === '1';

$skillsList = array_values(array_filter(array_map('trim', explode(',', (string)($user['skills'] ?? '')))));

$page_title = 'Hồ sơ Cá nhân Sinh viên';
?>
<!DOCTYPE html>
<html lang="vi" class="scroll-smooth">
<head>
    <?php include __DIR__ . '/../includes/student_header.php'; ?>
    <style>.bento-card {border-radius:0.75rem;padding:1.5rem;}</style>
</head>
<body class="text-slate-800 dark:text-slate-200 antialiased min-h-screen flex flex-col transition-colors duration-300">

    <?php include __DIR__ . '/../includes/student_navbar.php'; ?>

    <?php
    $profileInitials = function_exists('stStudentInitials')
        ? stStudentInitials((string)$user['full_name'])
        : mb_strtoupper(mb_substr((string)$user['full_name'], 0, 2, 'UTF-8'), 'UTF-8');
    ?>

    <main class="flex-1 w-full max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8 py-8 pb-28 md:pb-12 space-y-8">
        <!-- Standard Page Head -->
        <div class="st-page-head">
            <div class="space-y-1.5">
                <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400 font-medium">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">person_edit</span>
                    <span>Tài khoản</span>
                    <span class="material-symbols-outlined text-[14px]" aria-hidden="true">chevron_right</span>
                    <span class="text-blue-700 dark:text-blue-400 font-semibold">Hồ sơ cá nhân</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight m-0"><?= htmlspecialchars((string)$user['full_name']) ?></h1>
                <p class="text-sm font-medium text-slate-500 dark:text-slate-400 m-0">
                    Quản lý thông tin liên hệ, kỹ năng tự khai báo (SELF_DECLARED) và cài đặt quyền riêng tư.
                </p>
            </div>
            <div class="shrink-0">
                <a href="e-profile.php" class="inline-flex items-center justify-center gap-2 min-h-[44px] px-4 py-2.5 bg-blue-700 hover:bg-blue-600 text-white rounded-lg text-xs font-semibold transition-colors shadow-sm no-underline">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">verified</span>
                    Mở hồ sơ học thuật (e-Profile)
                </a>
            </div>
        </div>

        <!-- 1. PERSONAL IDENTITY HERO (Light & Dark Design System v3) -->
        <div class="st-hero-split">
            <div class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 flex flex-col sm:flex-row items-center sm:items-start gap-5 shadow-sm">
                <div class="w-16 h-16 rounded-xl bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800 flex items-center justify-center text-xl font-semibold shrink-0">
                    <?= htmlspecialchars($profileInitials) ?>
                </div>
                <div class="min-w-0 text-center sm:text-left">
                    <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-medium bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800 mb-2">
                        <span class="material-symbols-outlined text-[14px]" aria-hidden="true">person_edit</span>
                        Hồ sơ cá nhân · Tự quản lý
                    </div>
                    <h2 class="text-lg font-semibold text-slate-900 dark:text-white m-0"><?= htmlspecialchars((string)$user['full_name']) ?></h2>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mt-1 font-mono tabular-nums mb-0">
                        MSSV: <?= htmlspecialchars((string)$user['username']) ?>
                        <?php if (!empty($user['class_name'])): ?>
                            · Lớp <?= htmlspecialchars((string)$user['class_name']) ?>
                        <?php endif; ?>
                    </p>
                    <?php if (!empty($user['department'])): ?>
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mt-1 mb-0"><?= htmlspecialchars((string)$user['department']) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Boundary Pointer to Authoritative Institutional E-Profile -->
            <div class="st-spotlight-card flex flex-col justify-between gap-3">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <span class="text-xs font-semibold text-emerald-700 dark:text-emerald-400">Dữ liệu học vụ chính thức</span>
                        <span class="material-symbols-outlined text-[18px] text-emerald-600 dark:text-emerald-400" aria-hidden="true">verified_user</span>
                    </div>
                    <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed m-0">
                        Kết quả học tập, GPA, lịch sử đồ án/thực tập và bằng chứng toàn vẹn nằm tại <strong>Hồ sơ Học thuật Điện tử (e-Profile)</strong>.
                    </p>
                </div>
                <a href="e-profile.php" class="inline-flex items-center justify-center gap-2 w-full min-h-[44px] px-4 py-2.5 bg-slate-50 dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-semibold transition-colors no-underline">
                    <span class="material-symbols-outlined text-[16px] text-blue-700 dark:text-blue-400" aria-hidden="true">open_in_new</span>
                    Xem hồ sơ e-Profile
                </a>
            </div>
        </div>

        <?php if (hasFlash('success')): ?>
            <div class="p-4 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 rounded-xl text-sm font-medium flex items-center gap-3">
                <span class="material-symbols-outlined text-emerald-600 dark:text-emerald-400" aria-hidden="true">check_circle</span>
                <span><?= htmlspecialchars((string)getFlash('success')) ?></span>
            </div>
        <?php endif; ?>
        <?php if (hasFlash('error')): ?>
            <div class="p-4 bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 rounded-xl text-sm font-medium flex items-center gap-3">
                <span class="material-symbols-outlined text-rose-600 dark:text-rose-400" aria-hidden="true">error</span>
                <span><?= htmlspecialchars((string)getFlash('error')) ?></span>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <!-- LEFT: PERSONAL DETAILS & SELF-DECLARED SKILLS -->
            <div class="lg:col-span-7 space-y-8">
                <div class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
                    <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-4 mb-6">
                        <div class="flex items-center gap-3">
                            <span class="material-symbols-outlined text-blue-600 dark:text-blue-400" aria-hidden="true">badge</span>
                            <div>
                                <h2 class="text-lg font-semibold text-slate-900 dark:text-white">Thông tin liên hệ &amp; kỹ năng tự khai báo</h2>
                                <p class="text-xs text-slate-500 dark:text-slate-400">Sinh viên tự cập nhật để phục vụ liên hệ và gợi ý đề tài</p>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-md text-xs font-mono font-medium bg-amber-50 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800">
                            SELF_DECLARED
                        </span>
                    </div>

                    <form method="POST" action="profile.php" class="space-y-5">
                        <?= CsrfManager::getFieldHtml() ?>
                        <input type="hidden" name="update_personal_profile" value="1">

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="stu_full_name" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">Họ và tên</label>
                                <input id="stu_full_name" type="text" name="full_name" required maxlength="100" value="<?= htmlspecialchars((string)$user['full_name']) ?>" class="st-stu-control font-medium">
                            </div>
                            <div>
                                <label for="stu_phone" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">Số điện thoại</label>
                                <input id="stu_phone" type="text" name="phone" maxlength="20" value="<?= htmlspecialchars((string)($user['phone'] ?? '')) ?>" placeholder="Ví dụ: 09xx..." class="st-stu-control font-medium">
                            </div>
                        </div>

                        <div>
                            <label for="stu_email" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">Email liên hệ</label>
                            <input id="stu_email" type="email" name="email" required maxlength="100" value="<?= htmlspecialchars((string)($user['email'] ?? '')) ?>" class="st-stu-control font-medium">
                        </div>

                        <div>
                            <label for="stu_expertise" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">
                                Định hướng / Lĩnh vực quan tâm
                                <span class="text-xs font-medium text-amber-600 dark:text-amber-400 ml-1">(Tự khai báo)</span>
                            </label>
                            <input id="stu_expertise" type="text" name="expertise" value="<?= htmlspecialchars((string)($user['expertise'] ?? '')) ?>" placeholder="Ví dụ: Phát triển Web, AI ứng dụng, An toàn thông tin..." class="st-stu-control font-medium">
                        </div>

                        <div>
                            <label for="stu_skills" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">
                                Kỹ năng cá nhân (phân cách bằng dấu phẩy)
                                <span class="text-xs font-medium text-amber-600 dark:text-amber-400 ml-1">(SELF_DECLARED — không thay thế bảng điểm chính thức)</span>
                            </label>
                            <textarea id="stu_skills" name="skills" rows="3" placeholder="Ví dụ: PHP, MySQL, React, Docker, Tiếng Anh B1..." class="st-stu-control"><?= htmlspecialchars((string)($user['skills'] ?? '')) ?></textarea>

                            <?php if (!empty($skillsList)): ?>
                                <div class="flex flex-wrap gap-2 mt-3">
                                    <?php foreach ($skillsList as $skill): ?>
                                        <span class="px-2.5 py-1 rounded-md text-xs font-medium bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800">
                                            <?= htmlspecialchars($skill) ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="flex justify-end pt-2">
                            <button type="submit" class="px-5 py-2.5 min-h-[44px] bg-blue-700 hover:bg-blue-600 text-white rounded-lg text-xs font-semibold transition-colors shadow-sm flex items-center gap-2 cursor-pointer border-0">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">save</span>
                                Lưu hồ sơ cá nhân
                            </button>
                        </div>
                    </form>
                </div>

                <!-- QUYỀN RIÊNG TƯ & TÌM KIẾM ỨNG VIÊN (CANDIDATE DISCOVERY PRIVACY CONSENT) -->
                <div class="bento-card bg-white dark:bg-slate-900 border <?= $isOptedIn ? 'border-emerald-200 dark:border-emerald-800' : 'border-slate-200 dark:border-slate-800' ?> shadow-sm">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4 border-b border-slate-100 dark:border-slate-800 pb-4">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-lg <?= $isOptedIn ? 'bg-emerald-50 text-emerald-600' : 'bg-slate-100 text-slate-500' ?> flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-2xl" aria-hidden="true"><?= $isOptedIn ? 'visibility' : 'visibility_off' ?></span>
                            </div>
                            <div>
                                <h2 class="text-base font-semibold text-slate-900 dark:text-white">Quyền riêng tư &amp; Tìm kiếm Ứng viên</h2>
                                <p class="text-xs text-slate-500 dark:text-slate-400 font-normal">Kiểm soát khả năng hiển thị hồ sơ của bạn với Giảng viên trong Khoa</p>
                            </div>
                        </div>
                        <?php if ($isOptedIn): ?>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span> Đang bật chia sẻ
                            </span>
                        <?php else: ?>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                <span class="w-2 h-2 rounded-full bg-slate-400"></span> Chế độ riêng tư (tắt)
                            </span>
                        <?php endif; ?>
                    </div>

                    <form method="POST" action="profile.php" class="space-y-4">
                        <?= CsrfManager::getFieldHtml() ?>
                        <input type="hidden" name="update_candidate_visibility" value="1">

                        <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 space-y-3">
                            <label for="discover_yes" class="flex items-start gap-3 cursor-pointer group min-h-[44px]">
                                <input id="discover_yes" type="radio" name="allow_candidate_discovery" value="1" <?= $isOptedIn ? 'checked' : '' ?> class="mt-1 w-4 h-4 text-emerald-600 border-slate-300 dark:border-slate-600 focus:ring-emerald-500">
                                <div>
                                    <span class="text-sm font-semibold text-slate-800 dark:text-white transition-colors flex items-center gap-1.5">
                                        <span class="material-symbols-outlined text-[16px] text-emerald-600 dark:text-emerald-400" aria-hidden="true">group_add</span>
                                        Cho phép Giảng viên trong Khoa tra cứu hồ sơ để gửi lời mời làm đề tài
                                    </span>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-0.5">
                                        Giảng viên thuộc cùng Khoa có thể thấy thông tin định hướng và kỹ năng tự khai báo của bạn trong công cụ gợi ý nhân tài để chủ động mời bạn tham gia đề tài khóa luận / đồ án.
                                    </p>
                                </div>
                            </label>

                            <div class="border-t border-slate-200 dark:border-slate-700 my-2"></div>

                            <label for="discover_no" class="flex items-start gap-3 cursor-pointer group min-h-[44px]">
                                <input id="discover_no" type="radio" name="allow_candidate_discovery" value="0" <?= !$isOptedIn ? 'checked' : '' ?> class="mt-1 w-4 h-4 text-slate-600 border-slate-300 dark:border-slate-600 focus:ring-slate-500">
                                <div>
                                    <span class="text-sm font-semibold text-slate-800 dark:text-white transition-colors flex items-center gap-1.5">
                                        <span class="material-symbols-outlined text-[16px] text-slate-500 dark:text-slate-400" aria-hidden="true">lock</span>
                                        Tắt chia sẻ hồ sơ ứng viên (chế độ riêng tư tuyệt đối)
                                    </span>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-0.5">
                                        Giảng viên không thể tìm kiếm bạn trong công cụ gợi ý ứng viên. Bạn sẽ tự chủ động tìm kiếm và đăng ký các đề tài mở trên hệ thống.
                                    </p>
                                </div>
                            </label>

                            <div class="border-t border-slate-200 dark:border-slate-700 my-2"></div>

                            <label for="discover_b2b" class="flex items-start gap-3 cursor-pointer group min-h-[44px]">
                                <input id="discover_b2b" type="checkbox" name="allow_b2b_discovery" value="1" <?= $isOptedInB2B ? 'checked' : '' ?> class="mt-1 w-4 h-4 text-blue-600 rounded border-slate-300 dark:border-slate-600 focus:ring-blue-500">
                                <div>
                                    <span class="text-sm font-semibold text-slate-800 dark:text-white transition-colors flex items-center gap-1.5">
                                        <span class="material-symbols-outlined text-[16px] text-blue-600 dark:text-blue-400" aria-hidden="true">apartment</span>
                                        Cho phép Doanh nghiệp đối tác tuyển dụng liên kết tiếp cận hồ sơ kỹ năng
                                    </span>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-0.5">
                                        Doanh nghiệp thẩm định bởi Nhà trường có thể gửi lời mời thực tập/khóa luận qua AI Talent Hunter. Điểm GPA của bạn luôn được bảo mật tuyệt đối.
                                    </p>
                                </div>
                            </label>
                        </div>

                        <div class="flex justify-end">
                            <button type="submit" class="px-5 py-2.5 min-h-[44px] bg-blue-700 hover:bg-blue-600 text-white rounded-lg text-xs font-semibold transition-colors shadow-sm flex items-center gap-2 cursor-pointer border-0">
                                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">save</span>
                                Lưu cài đặt quyền riêng tư
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- RIGHT: IDENTITY SUMMARY & SECURITY / PASSWORD CHANGE -->
            <div class="lg:col-span-5 space-y-8">
                <div class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
                    <div class="flex items-center gap-3 border-b border-slate-100 dark:border-slate-800 pb-4 mb-4">
                        <span class="material-symbols-outlined text-blue-700 dark:text-blue-400" aria-hidden="true">assignment_ind</span>
                        <div>
                            <h2 class="text-base font-semibold text-slate-900 dark:text-white m-0">Thông tin định danh</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400 m-0">Đối chiếu trạng thái tài khoản hiện tại</p>
                        </div>
                    </div>
                    <dl class="st-dl-divide">
                        <div>
                            <dt>Mã số sinh viên</dt>
                            <dd class="font-mono tabular-nums"><?= htmlspecialchars((string)$user['username']) ?></dd>
                        </div>
                        <div>
                            <dt>Lớp hành chính</dt>
                            <dd><?= !empty($user['class_name']) ? htmlspecialchars((string)$user['class_name']) : 'Chưa cập nhật' ?></dd>
                        </div>
                        <div>
                            <dt>Khoa / Đơn vị</dt>
                            <dd><?= !empty($user['department']) ? htmlspecialchars((string)$user['department']) : 'Chưa cập nhật' ?></dd>
                        </div>
                        <div>
                            <dt>Chia sẻ GV Khoa</dt>
                            <dd><?= $isOptedIn ? 'Đang bật' : 'Riêng tư' ?></dd>
                        </div>
                        <div>
                            <dt>Kết nối Doanh nghiệp</dt>
                            <dd><?= $isOptedInB2B ? 'Đang bật' : 'Đã tắt' ?></dd>
                        </div>
                    </dl>
                </div>

                <div class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
                    <div class="flex items-center gap-3 border-b border-slate-100 dark:border-slate-800 pb-4 mb-6">
                        <span class="material-symbols-outlined text-rose-500" aria-hidden="true">security</span>
                        <div>
                            <h2 class="text-lg font-semibold text-slate-900 dark:text-white">Bảo mật tài khoản</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Đổi mật khẩu đăng nhập hệ thống Smart-Thesis</p>
                        </div>
                    </div>

                    <form method="POST" action="profile.php" class="space-y-4">
                        <?= CsrfManager::getFieldHtml() ?>
                        <input type="hidden" name="change_password" value="1">

                        <div>
                            <label for="stu_cur_pwd" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">Mật khẩu hiện tại</label>
                            <input id="stu_cur_pwd" type="password" name="current_password" required class="st-stu-control font-medium">
                        </div>

                        <div>
                            <label for="stu_new_pwd" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">Mật khẩu mới (tối thiểu 8 ký tự)</label>
                            <input id="stu_new_pwd" type="password" name="new_password" required minlength="8" class="st-stu-control font-medium">
                        </div>

                        <div>
                            <label for="stu_confirm_pwd" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">Xác nhận mật khẩu mới</label>
                            <input id="stu_confirm_pwd" type="password" name="confirm_password" required minlength="8" class="st-stu-control font-medium">
                        </div>

                        <button type="submit" class="w-full min-h-[44px] py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-lg text-xs font-semibold transition-colors shadow-sm flex items-center justify-center gap-2 cursor-pointer border-0">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">lock_reset</span>
                            Cập nhật mật khẩu
                        </button>
                    </form>
                </div>

                <div class="bento-card bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 shadow-sm">
                    <h3 class="text-sm font-semibold text-amber-900 dark:text-amber-300 mb-2 flex items-center gap-2">
                        <span class="material-symbols-outlined text-amber-600 text-[18px]" aria-hidden="true">info</span>
                        Phân tách dữ liệu hồ sơ
                    </h3>
                    <p class="text-xs text-amber-800 dark:text-amber-200 leading-relaxed">
                        Thông tin trên trang này là <strong>dữ liệu cá nhân tự khai báo (SELF_DECLARED)</strong>. Mọi điểm số, tiến độ báo cáo, kết quả hội đồng và văn bằng đều do Nhà trường quản lý độc lập tại <a href="e-profile.php" class="underline font-semibold">e-profile.php</a>.
                    </p>
                </div>
            </div>
        </div>
    </main>

    <?php include '../includes/student_footer.php'; ?>
</body>
</html>
