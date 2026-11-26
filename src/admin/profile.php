<?php
ob_start();
require_once '../includes/auth.php';
require_once '../config/db.php';
checkRoles(['secretary', 'it_admin', 'admin', 'dean']);

use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

$uid = currentUser();
$role = currentRole();
$page_title = 'Hồ sơ Quản trị';

// Fetch user data
$me = fetchOne("SELECT * FROM users WHERE id = ?", [$uid]);

// POST Actions (Strict CSRF + password verification)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        if (file_exists(__DIR__ . '/../includes/error_page.php')) {
            require_once __DIR__ . '/../includes/error_page.php';
            render_error_page(403, 'Lỗi bảo mật CSRF', 'Token CSRF không hợp lệ hoặc đã hết hạn. Vui lòng quay lại và tải lại trang.', 'profile.php');
        }
        http_response_code(403);
        exit('Lỗi bảo mật: Token CSRF không hợp lệ hoặc đã hết hạn.');
    }

    if (isset($_POST['update_profile'])) {
        $email = trim((string)($_POST['email'] ?? ''));
        $full_name = trim((string)($_POST['full_name'] ?? ''));
        if ($full_name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            setFlash('error', 'Họ tên hoặc địa chỉ email không hợp lệ.');
            redirect('profile.php');
        }
        execute("UPDATE users SET email = ?, full_name = ? WHERE id = ?", [$email, $full_name, $uid]);
        $_SESSION['full_name'] = $full_name;
        setFlash('success', 'Đã cập nhật thông tin hồ sơ hệ thống.');
        redirect('profile.php');
    }

    if (isset($_POST['change_password'])) {
        $current_pass = (string)($_POST['current_password'] ?? '');
        $new_pass = (string)($_POST['new_password'] ?? '');
        $confirm_pass = (string)($_POST['confirm_password'] ?? '');
        if (!$me || !password_verify($current_pass, (string)($me['password'] ?? ''))) {
            setFlash('error', 'Mật khẩu hiện tại không chính xác.');
            redirect('profile.php');
        }
        if (mb_strlen($new_pass) < 8) {
            setFlash('error', 'Mật khẩu mới phải có ít nhất 8 ký tự.');
            redirect('profile.php');
        }
        if ($new_pass !== $confirm_pass) {
            setFlash('error', 'Xác nhận mật khẩu mới không khớp.');
            redirect('profile.php');
        }
        $hash = password_hash($new_pass, PASSWORD_DEFAULT);
        execute("UPDATE users SET password = ? WHERE id = ?", [$hash, $uid]);
        setFlash('success', 'Mật khẩu đã được thay đổi an toàn.');
        redirect('profile.php');
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0 animate-entrance">
    <!-- Header -->
    <header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-medium text-primary mb-1.5">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">verified_user</span>
                <span>Định danh &amp; Bảo mật quản trị</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 tracking-tight font-headline m-0">Thiết lập tài khoản</h1>
            <p class="text-slate-500 mt-1 font-normal text-xs sm:text-sm max-w-2xl mb-0">Quản lý định danh và bảo mật cho nhân sự quản trị hệ thống.</p>
        </div>
    </header>

    <?php if (hasFlash('success')): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl p-3.5 flex items-center gap-3 shadow-sm">
            <span class="material-symbols-outlined text-emerald-600 text-[20px]" aria-hidden="true">check_circle</span>
            <span class="font-medium text-sm"><?= htmlE(getFlash('success')) ?></span>
        </div>
    <?php endif; ?>
    <?php if (hasFlash('error')): ?>
        <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl p-3.5 flex items-center gap-3 shadow-sm">
            <span class="material-symbols-outlined text-rose-600 text-[20px]" aria-hidden="true">error</span>
            <span class="font-medium text-sm"><?= htmlE(getFlash('error')) ?></span>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
        
        <!-- Left: Identity Card -->
        <div class="xl:col-span-4 space-y-5">
            <div class="st-kpi-card bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden" data-kpi-card>
                <!-- Cover Image -->
                <div class="h-24 bg-slate-900 text-white"></div>

                <div class="px-5 pb-6 text-center -mt-10 relative z-10">
                    <div class="w-20 h-20 mx-auto rounded-xl bg-white shadow-sm flex items-center justify-center overflow-hidden mb-3 border-4 border-white">
                        <div class="w-full h-full bg-primary/10 flex items-center justify-center text-primary text-2xl font-semibold font-headline">
                             <?= htmlE(mb_strtoupper(mb_substr((string)($me['full_name'] ?? 'A'), 0, 1, 'UTF-8'), 'UTF-8')) ?>
                        </div>
                    </div>

                    <h2 class="text-lg font-semibold text-slate-900 font-headline mb-1 m-0"><?= htmlE($me['full_name']) ?></h2>
                    <p class="text-xs font-medium text-slate-500 mb-5 flex items-center justify-center gap-1.5">
                        <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full"></span>
                        Quyền hạn: <span class="text-primary font-semibold"><?= htmlE($role) ?></span>
                    </p>

                    <div class="space-y-2.5 text-left">
                        <div class="p-3.5 bg-slate-50 rounded-lg border border-slate-200 flex items-center justify-between gap-2">
                            <span class="text-xs font-medium text-slate-500">Tên đăng nhập</span>
                            <span class="text-xs font-mono font-semibold text-slate-900"><?= htmlE($me['username']) ?></span>
                        </div>
                        <div class="p-3.5 bg-slate-50 rounded-lg border border-slate-200 flex items-center justify-between gap-2">
                            <span class="text-xs font-medium text-slate-500">Trạng thái</span>
                            <span class="px-2.5 py-0.5 bg-emerald-50 text-emerald-700 rounded-md text-xs font-medium border border-emerald-200">Đang hoạt động</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="p-4 bg-primary/5 border border-primary/20 rounded-xl flex items-start gap-3">
                <span class="material-symbols-outlined text-primary text-[18px] mt-0.5 shrink-0" aria-hidden="true">info</span>
                <p class="text-xs font-normal text-slate-700 leading-relaxed mb-0">Đây là tài khoản có đặc quyền quản trị. Mọi thay đổi quan trọng đều được lưu lại trong nhật ký hệ thống.</p>
            </div>
        </div>

        <!-- Right: Settings Form -->
        <div class="xl:col-span-8 space-y-5">
            <!-- Account Info -->
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 flex items-center gap-3 bg-slate-50">
                    <div class="w-9 h-9 rounded-lg bg-white border border-slate-200 shadow-sm flex items-center justify-center text-slate-600"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">badge</span></div>
                    <h2 class="text-base font-semibold text-slate-900 font-headline m-0">Thông tin định danh</h2>
                </div>
                <div class="p-5 sm:p-6">
                    <form method="POST" class="space-y-4">
                        <?= CsrfManager::getFieldHtml() ?>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="space-y-1.5">
                                <label for="admin-prof-fullname" class="text-xs font-medium text-slate-700 block">Họ và tên công tác</label>
                                <input id="admin-prof-fullname" type="text" name="full_name" value="<?= htmlE($me['full_name']) ?>" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3.5 py-2.5 text-sm font-medium outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary focus:bg-white transition-colors" required>
                            </div>
                            <div class="space-y-1.5">
                                <label for="admin-prof-email" class="text-xs font-medium text-slate-700 block">Email liên hệ</label>
                                <input id="admin-prof-email" type="email" name="email" value="<?= htmlE($me['email']) ?>" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3.5 py-2.5 text-sm font-medium outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary focus:bg-white transition-colors" required>
                            </div>
                        </div>
                        <div class="flex justify-end pt-2">
                            <input type="hidden" name="update_profile" value="1">
                            <button type="submit" class="min-h-[44px] px-5 py-2 bg-slate-900 hover:bg-primary text-white rounded-lg font-medium text-xs shadow-sm transition-colors border-none cursor-pointer">
                                Lưu thay đổi
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Security Section -->
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 flex items-center gap-3 bg-rose-50/50">
                    <div class="w-9 h-9 rounded-lg bg-white border border-rose-200 shadow-sm flex items-center justify-center text-rose-600"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">security</span></div>
                    <h2 class="text-base font-semibold text-slate-900 font-headline m-0">Bảo mật tài khoản</h2>
                </div>
                <div class="p-5 sm:p-6">
                    <form method="POST" class="space-y-4">
                        <?= CsrfManager::getFieldHtml() ?>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                            <div class="space-y-1.5">
                                <label for="admin-prof-curpwd" class="text-xs font-medium text-slate-700 block">Mật khẩu hiện tại</label>
                                <div class="relative group">
                                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-rose-500 transition-colors text-[18px]" aria-hidden="true">lock</span>
                                    <input id="admin-prof-curpwd" type="password" name="current_password" placeholder="Nhập mật khẩu hiện tại..." class="w-full bg-slate-50 border border-slate-200 rounded-lg pl-9 pr-4 py-2.5 text-sm font-medium outline-none focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500 focus:bg-white transition-colors" required>
                                </div>
                            </div>
                            <div class="space-y-1.5">
                                <label for="admin-prof-newpwd" class="text-xs font-medium text-slate-700 block">Mật khẩu mới</label>
                                <div class="relative group">
                                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-rose-500 transition-colors text-[18px]" aria-hidden="true">key</span>
                                    <input id="admin-prof-newpwd" type="password" name="new_password" placeholder="Tối thiểu 8 ký tự..." class="w-full bg-slate-50 border border-slate-200 rounded-lg pl-9 pr-4 py-2.5 text-sm font-medium outline-none focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500 focus:bg-white transition-colors" required minlength="8">
                                </div>
                            </div>
                            <div class="space-y-1.5">
                                <label for="admin-prof-confpwd" class="text-xs font-medium text-slate-700 block">Xác nhận mật khẩu mới</label>
                                <div class="relative group">
                                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-rose-500 transition-colors text-[18px]" aria-hidden="true">verified</span>
                                    <input id="admin-prof-confpwd" type="password" name="confirm_password" placeholder="Nhập lại mật khẩu mới..." class="w-full bg-slate-50 border border-slate-200 rounded-lg pl-9 pr-4 py-2.5 text-sm font-medium outline-none focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500 focus:bg-white transition-colors" required minlength="8">
                                </div>
                            </div>
                        </div>
                        <div class="flex justify-end pt-2">
                            <input type="hidden" name="change_password" value="1">
                            <button type="submit" class="min-h-[44px] px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-lg font-medium text-xs shadow-sm transition-colors border-none cursor-pointer">
                                Cập nhật mật khẩu
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </div>
</div>

<style>
    .animate-entrance { animation: entrance 0.18s cubic-bezier(0.22, 1, 0.36, 1) forwards; }
    @keyframes entrance { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
</style>

<?php include '../includes/footer.php'; ?>
