<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
checkRole('dean');

use SmartThesis\Shared\Infrastructure\Security\CsrfManager;
$uid = currentUser();
$role = currentRole();
$page_title = 'Hồ sơ Trưởng Khoa';

// Lấy thông tin người dùng hiện tại
$me = fetchOne("SELECT * FROM users WHERE id = ?", [$uid]);

// Xử lý đổi Email / Thông tin cơ bản
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        setFlash('error', 'Lỗi bảo mật: Token CSRF không hợp lệ hoặc đã hết hạn.');
        redirect('profile.php');
    }
    $email = trim($_POST['email']);
    $full_name = trim($_POST['full_name']);

    execute("UPDATE users SET email = ?, full_name = ? WHERE id = ?", [$email, $full_name, $uid]);

    $_SESSION['full_name'] = $full_name;

    setFlash('success', 'Đã cập nhật thông tin hồ sơ lãnh đạo.');
    redirect('profile.php');
}

// Xử lý đổi mật khẩu
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        setFlash('error', 'Lỗi bảo mật: Token CSRF không hợp lệ hoặc đã hết hạn.');
        redirect('profile.php');
    }
    $current_pass = (string)($_POST['current_password'] ?? '');
    $new_pass = (string)($_POST['new_password'] ?? '');
    $confirm_pass = (string)($_POST['confirm_password'] ?? '');
    if ($current_pass === '' || !password_verify($current_pass, (string)($me['password'] ?? ''))) {
        setFlash('error', 'Mật khẩu hiện tại không chính xác.');
        redirect('profile.php');
    }
    if (strlen($new_pass) < 8) {
        setFlash('error', 'Mật khẩu mới phải có ít nhất 8 ký tự.');
        redirect('profile.php');
    }
    if ($new_pass !== $confirm_pass) {
        setFlash('error', 'Xác nhận mật khẩu mới không khớp.');
        redirect('profile.php');
    }
    $hash = password_hash($new_pass, PASSWORD_DEFAULT);
    execute("UPDATE users SET password = ? WHERE id = ?", [$hash, $uid]);
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
    setFlash('success', 'Mật khẩu đã được thay đổi an toàn.');
    redirect('profile.php');
}
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0 animate-entrance">
<!-- Header -->
<header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1 border-b border-slate-200 dark:border-slate-800 pb-4">
    <div class="min-w-0">
        <div class="flex items-center gap-2 text-xs font-medium text-primary dark:text-blue-400 mb-1">
            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">verified_user</span>
            <span>Hệ thống quản trị lãnh đạo</span>
        </div>
        <h1 class="text-2xl sm:text-3xl font-semibold font-headline text-slate-900 dark:text-white tracking-tight m-0">Hồ sơ lãnh đạo</h1>
        <p class="text-slate-500 dark:text-slate-400 text-xs sm:text-sm font-normal mt-1 max-w-2xl mb-0">Trung tâm quản lý định danh, bảo mật và quyền hạn điều hành của Ban chủ nhiệm Khoa.</p>
    </div>
    
    <div class="flex items-center gap-3 shrink-0 bg-white dark:bg-slate-900 px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm">
        <div class="px-3 py-1 text-center border-r border-slate-200 dark:border-slate-800">
            <div class="text-xs font-normal text-slate-500 mb-0.5">Trạng thái</div>
            <div class="flex items-center gap-1.5 justify-center">
                <span class="w-2 h-2 rounded-md bg-emerald-500"></span>
                <span class="text-xs font-semibold text-slate-900 dark:text-white">Trực tuyến</span>
            </div>
        </div>
        <div class="px-3 py-1 text-center">
            <div class="text-xs font-normal text-slate-500 mb-0.5">Vai trò hệ thống</div>
            <div class="text-xs font-semibold text-primary">Trưởng khoa</div>
        </div>
    </div>
</header>

<?php if (hasFlash('error')): ?>
    <div class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 flex items-center gap-3">
        <span class="material-symbols-outlined text-rose-600">error</span>
        <p class="text-xs sm:text-sm font-medium m-0"><?= htmlE(getFlash('error')) ?></p>
    </div>
<?php endif; ?>
<?php if (hasFlash('success')): ?>
    <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center gap-3 shadow-sm">
        <span class="material-symbols-outlined text-emerald-600 text-2xl">task_alt</span>
        <div>
            <p class="font-semibold text-xs sm:text-sm mb-0.5">Thao tác thành công</p>
            <p class="text-xs font-normal mb-0"><?= htmlE(getFlash('success')) ?></p>
        </div>
    </div>
<?php endif; ?>

<div class="flex flex-col xl:flex-row gap-6 items-start">

    <!-- Left: Identity Card -->
    <div class="w-full xl:w-96 shrink-0">
        <div class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800 overflow-hidden">
            <!-- Header Band -->
            <div class="h-28 bg-slate-900 relative overflow-hidden">
                <div class="absolute right-4 bottom-4 opacity-10">
                    <span class="material-symbols-outlined text-6xl text-white" aria-hidden="true">verified_user</span>
                </div>
            </div>

            <div class="px-6 pb-6 text-center -mt-10 relative z-10">
                <div class="w-24 h-24 mx-auto rounded-xl border-4 border-white dark:border-slate-900 shadow-sm bg-slate-900 flex items-center justify-center mb-4 text-white text-3xl font-semibold">
                    <?= htmlE(mb_strtoupper(mb_substr(trim((string)($me['full_name'] ?? 'D')), 0, 1, 'UTF-8'), 'UTF-8')) ?>
                </div>

                <h2 class="text-xl font-semibold font-headline text-slate-900 dark:text-white mb-2 leading-tight"><?= htmlE($me['full_name']) ?></h2>
                <div class="flex items-center justify-center gap-2 mb-6 flex-wrap">
                    <span class="px-2.5 py-1 bg-blue-50 text-primary rounded-md text-xs font-medium border border-blue-200">Trưởng khoa</span>
                    <span class="px-2.5 py-1 bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 rounded-md text-xs font-mono font-medium border border-slate-200 dark:border-slate-700">ID: <?= htmlE($me['username']) ?></span>
                </div>

                <div class="space-y-3 text-left">
                    <div class="p-4 bg-slate-50 dark:bg-slate-800/60 rounded-xl border border-slate-200/80 dark:border-slate-800">
                        <div class="flex items-center gap-3 mb-3">
                            <div class="w-9 h-9 rounded-lg bg-blue-50 text-primary flex items-center justify-center border border-blue-200 shrink-0">
                                <span class="material-symbols-outlined text-[18px]">shield_person</span>
                            </div>
                            <div>
                                <p class="text-xs font-normal text-slate-500 mb-0">Phân quyền đặc biệt</p>
                                <p class="text-sm font-semibold text-slate-900 dark:text-white m-0">Toàn quyền điều hành khoa</p>
                            </div>
                        </div>
                        <div class="h-1.5 bg-slate-200 dark:bg-slate-700 rounded-md overflow-hidden">
                            <div class="h-full bg-primary rounded-md w-full"></div>
                        </div>
                    </div>

                    <div class="p-4 bg-amber-50/80 rounded-xl border border-amber-200 flex gap-3">
                        <span class="material-symbols-outlined text-amber-600 text-[18px] mt-0.5 shrink-0">verified</span>
                        <p class="text-xs font-normal text-amber-900 leading-relaxed m-0">Hồ sơ đã được xác thực mã hóa TSA. Mọi thay đổi sẽ được ghi nhận vào nhật ký bảo mật hệ thống.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Right: Settings Panel -->
    <div class="flex-1 flex flex-col gap-6 min-w-0 w-full">
        
        <!-- Profile Form -->
        <div class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800 overflow-hidden flex flex-col">
            <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40">
                <h2 class="text-base font-semibold font-headline text-slate-900 dark:text-white flex items-center gap-3 m-0">
                    <span class="material-symbols-outlined text-xl text-primary bg-white dark:bg-slate-900 p-2 rounded-lg border border-slate-200 dark:border-slate-700" aria-hidden="true">contact_mail</span> 
                    Thông tin định danh
                </h2>
            </div>

            <div class="p-6">
                <form method="POST" class="space-y-5">
                <?= CsrfManager::getFieldHtml() ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div class="space-y-1.5">
                            <label for="dean-profile-fullname" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Họ và tên đầy đủ</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-[18px]" aria-hidden="true">person</span>
                                <input id="dean-profile-fullname" type="text" name="full_name" class="w-full pl-10 pr-4 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-sm font-medium text-slate-900 dark:text-white focus:bg-white focus:ring-2 focus:ring-blue-500/20 focus:border-primary outline-none transition-colors" value="<?= htmlE($me['full_name']) ?>" required>
                            </div>
                        </div>
                        <div class="space-y-1.5">
                            <label for="dean-profile-email" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Email lãnh đạo</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-[18px]" aria-hidden="true">alternate_email</span>
                                <input id="dean-profile-email" type="email" name="email" class="w-full pl-10 pr-4 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-sm font-normal text-slate-700 dark:text-slate-200 focus:bg-white focus:ring-2 focus:ring-blue-500/20 focus:border-primary outline-none transition-colors" value="<?= htmlE($me['email']) ?>" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="flex justify-end pt-2">
                        <input type="hidden" name="update_profile" value="1">
                        <button type="submit" class="min-h-[2.5rem] px-4 py-2 bg-primary text-white text-xs font-medium rounded-lg shadow-sm hover:bg-blue-700 transition-colors flex items-center gap-2 border-none cursor-pointer">
                            <span class="material-symbols-outlined text-[17px]" aria-hidden="true">save</span>
                            Lưu bản ghi định danh
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Security Form -->
        <div class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800 overflow-hidden flex flex-col">
            <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 bg-rose-50/50 dark:bg-rose-950/30">
                <h2 class="text-base font-semibold font-headline text-rose-700 dark:text-rose-400 flex items-center gap-3 m-0">
                    <span class="material-symbols-outlined text-xl text-rose-600 bg-white dark:bg-slate-900 p-2 rounded-lg border border-rose-200 dark:border-rose-800" aria-hidden="true">lock_reset</span> 
                    Bảo mật tài khoản
                </h2>
            </div>

            <div class="p-6">
                <form method="POST" class="space-y-5">
                <?= CsrfManager::getFieldHtml() ?>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="space-y-1.5">
                            <label for="dean-current-password" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Mật khẩu hiện tại</label>
                            <input id="dean-current-password" type="password" name="current_password" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-sm font-medium text-slate-900 dark:text-white focus:bg-white focus:ring-2 focus:ring-blue-500/20 focus:border-primary outline-none transition-colors" placeholder="Nhập mật khẩu hiện tại..." required>
                        </div>
                        <div class="space-y-1.5">
                            <label for="dean-new-password" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Mật khẩu mới (tối thiểu 8 ký tự)</label>
                            <input id="dean-new-password" type="password" name="new_password" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-sm font-medium text-slate-900 dark:text-white focus:bg-white focus:ring-2 focus:ring-blue-500/20 focus:border-primary outline-none transition-colors" minlength="8" placeholder="Nhập mật khẩu mới an toàn..." required>
                        </div>
                        <div class="space-y-1.5">
                            <label for="dean-confirm-password" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Xác nhận mật khẩu mới</label>
                            <input id="dean-confirm-password" type="password" name="confirm_password" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-sm font-medium text-slate-900 dark:text-white focus:bg-white focus:ring-2 focus:ring-blue-500/20 focus:border-primary outline-none transition-colors" minlength="8" placeholder="Nhập lại mật khẩu mới..." required>
                        </div>
                    </div>
                    <div class="flex justify-end">
                        <input type="hidden" name="change_password" value="1">
                        <button type="submit" class="min-h-[2.5rem] px-4 py-2 bg-rose-600 text-white text-xs font-medium rounded-lg shadow-sm hover:bg-rose-700 transition-colors flex items-center justify-center gap-2 border-none cursor-pointer">
                            <span class="material-symbols-outlined text-[17px]" aria-hidden="true">vpn_key</span>
                            Cập nhật mật khẩu
                        </button>
                    </div>
                </form>
                <div class="mt-5 p-4 bg-slate-50 dark:bg-slate-800/60 rounded-lg border border-slate-200 dark:border-slate-800 flex items-center gap-3">
                    <span class="material-symbols-outlined text-slate-400 text-[18px]">info</span>
                    <p class="text-xs font-normal text-slate-500 m-0">Hệ thống khuyến nghị thay đổi mật khẩu định kỳ 90 ngày một lần để đảm bảo an toàn cho dữ liệu lãnh đạo.</p>
                </div>
            </div>
        </div>

    </div>
</div>
</div>

<style>
@keyframes entrance {
    from { opacity: 0; transform: translateY(8px); }
    to { opacity: 1; transform: translateY(0); }
}
.animate-entrance { animation: entrance 0.18s cubic-bezier(0.22, 1, 0.36, 1) forwards; }
</style>

<?php include '../includes/footer.php'; ?>
