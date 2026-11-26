<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/AuditService.php';
requirePermission('USER_MANAGE');

if (!isset($_GET['id'])) {
    redirect('students.php');
}

$user_id = decodeId($_GET['id'] ?? '');

if (!$user_id) {
    redirect('students.php');
}

$user = fetchOne("SELECT * FROM users WHERE id = ?", [$user_id]);

if (!$user) {

    setFlash('danger', 'Không tìm thấy người dùng!');
    redirect('students.php');
}

// This legacy editor is limited to non-privileged targets. Privileged
// identities are managed only through the guarded users.php transaction.
$actorRole = currentRole() ?? '';
$actorId = (int)currentUser();
$liveActor = fetchOne('SELECT role, is_active, is_deleted, account_status FROM users WHERE id = ?', [$actorId]);
if (!$liveActor || $liveActor['role'] !== $actorRole
    || (int)$liveActor['is_active'] !== 1 || (int)$liveActor['is_deleted'] !== 0
    || $liveActor['account_status'] !== 'active') {
    http_response_code(403);
    exit('Tài khoản quản lý không còn hợp lệ.');
}

$managementPolicy = new \SmartThesis\Modules\Identity\Domain\UserManagementPolicy();
if (!$managementPolicy->canManageTarget($actorRole, (string)$user['role'])
    || $managementPolicy->isPrivileged((string)$user['role'])) {
    http_response_code(403);
    exit('Không có quyền cập nhật tài khoản này.');
}

// Xử lý cập nhật
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!\SmartThesis\Shared\Infrastructure\Security\CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        http_response_code(403);
        exit('Lỗi bảo mật: Phiên làm việc (CSRF) không hợp lệ.');
    }

    $full_name = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $account_status = (string)($_POST['account_status'] ?? 'active');
    if (!in_array($account_status, ['active', 'suspended', 'graduated', 'retired'], true)
        || ($actorId === (int)$user_id && $account_status !== (string)$user['account_status'])) {
        http_response_code(403);
        exit('Không có quyền thay đổi trạng thái tài khoản.');
    }

    if ($user['role'] === 'student') {
        $gpa = isset($_POST['gpa']) ? (float)$_POST['gpa'] : 0.00;
        $credits = isset($_POST['credits_accumulated']) ? (int)$_POST['credits_accumulated'] : 0;
        $total_credits = isset($_POST['total_credits_required']) ? (int)$_POST['total_credits_required'] : 150;

        execute(
            "UPDATE users SET full_name = ?, email = ?, gpa = ?, credits_accumulated = ?, total_credits_required = ?, account_status = ? WHERE id = ?",
            [$full_name, $email, $gpa, $credits, $total_credits, $account_status, $user_id]
        );
        AuditService::log(
            'UPDATE_USER',
            'users',
            $user_id,
            [
                'full_name' => $user['full_name'],
                'email' => $user['email'],
                'gpa' => $user['gpa'],
                'credits_accumulated' => $user['credits_accumulated'],
                'account_status' => $user['account_status'],
            ],
            [
                'full_name' => $full_name,
                'email' => $email,
                'gpa' => $gpa,
                'credits_accumulated' => $credits,
                'account_status' => $account_status,
            ]
        );
    } else {
        // Lecturer & Admin
        $department = trim($_POST['department'] ?? '');
        $academic_rank = trim($_POST['academic_rank'] ?? '');
        $expertise = trim($_POST['expertise'] ?? '');

        execute(
            "UPDATE users SET full_name = ?, email = ?, department = ?, academic_rank = ?, expertise = ?, account_status = ? WHERE id = ?",
            [$full_name, $email, $department, $academic_rank, $expertise, $account_status, $user_id]
        );
        AuditService::log(
            'UPDATE_USER',
            'users',
            $user_id,
            [
                'full_name' => $user['full_name'],
                'email' => $user['email'],
                'department' => $user['department'],
                'academic_rank' => $user['academic_rank'],
                'account_status' => $user['account_status'],
            ],
            [
                'full_name' => $full_name,
                'email' => $email,
                'department' => $department,
                'academic_rank' => $academic_rank,
                'account_status' => $account_status,
            ]
        );
    }

    setFlash('success', 'Bản ghi User Data được lưu trữ thành công trên DB.');
    redirect('edit_user.php?id=' . encodeId($user_id));
}

$back_url = $user['role'] === 'student' ? 'students.php' : 'lecturers.php';
if ($user['role'] === 'admin') $back_url = 'dashboard.php';
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">

    <header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-medium text-primary dark:text-blue-400 mb-1.5">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">manage_accounts</span>
                <span>Quản trị định danh · Hồ sơ tài khoản</span>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Chi tiết tài khoản: <?= htmlE($user['full_name']) ?></h1>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 <?= $user['role'] === 'student' ? 'bg-primary/10 text-primary border-primary/20' : 'bg-emerald-50 text-emerald-700 border-emerald-200' ?> border rounded-md text-xs font-medium">
                    <?= htmlE($user['role']) ?>
                </span>
            </div>
            <p class="text-slate-500 dark:text-slate-400 mt-1 text-xs sm:text-sm font-normal mb-0">Xem và cập nhật thông tin định danh, trạng thái tài khoản và hồ sơ học vụ.</p>
        </div>
        <a href="<?= htmlE($back_url) ?>" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 transition-colors no-underline shadow-sm">
            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_back</span> Quay lại danh sách
        </a>
    </header>

    <?php if (hasFlash('success')): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl p-3.5 flex items-center gap-3 mb-4 shadow-sm">
            <span class="material-symbols-outlined text-emerald-600 text-[20px]" aria-hidden="true">check_circle</span>
            <span class="font-medium text-sm"><?= htmlE(getFlash('success')) ?></span>
        </div>
    <?php endif; ?>

    <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden max-w-4xl">
        <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/60">
            <h2 class="text-base font-semibold font-headline text-slate-900 dark:text-white flex items-center gap-2 m-0">
                <span class="material-symbols-outlined text-slate-500 text-[20px]" aria-hidden="true">admin_panel_settings</span>
                Thông tin điều chỉnh hệ thống
            </h2>
        </div>

        <div class="p-5 sm:p-6">
            <form method="POST">
                <?= \SmartThesis\Shared\Infrastructure\Security\CsrfManager::getFieldHtml() ?>

                <h3 class="text-xs font-semibold text-slate-500 mb-3 m-0">Dữ liệu định danh</h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                    <!-- Code -->
                    <div>
                        <label for="edit-user-username" class="block text-xs font-medium text-slate-600 mb-1.5">Mã định danh (Khóa)</label>
                        <input id="edit-user-username" type="text" class="w-full bg-slate-100 border border-slate-200 rounded-lg px-3.5 py-2.5 text-sm font-mono font-medium text-slate-600 cursor-not-allowed tabular-nums" value="<?= htmlE($user['username']) ?>" readonly>
                    </div>
                    <!-- Name -->
                    <div>
                        <label for="edit-user-fullname" class="block text-xs font-medium text-slate-600 mb-1.5">Họ và tên hiển thị</label>
                        <input id="edit-user-fullname" type="text" name="full_name" class="w-full bg-white border border-slate-200 rounded-lg px-3.5 py-2.5 text-sm font-medium text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary transition-colors" value="<?= htmlE($user['full_name']) ?>" required>
                    </div>
                    <!-- Status & Lifecycle -->
                    <div class="md:col-span-1">
                        <label for="edit-user-status" class="block text-xs font-medium text-slate-600 mb-1.5">Vòng đời tài khoản</label>
                        <select id="edit-user-status" name="account_status" class="w-full bg-white border border-slate-200 rounded-lg px-3.5 py-2.5 text-sm font-medium text-slate-900 focus:ring-2 focus:ring-blue-500/20 focus:border-primary outline-none">
                            <option value="active" <?= $user['account_status'] === 'active' ? 'selected' : '' ?>>Đang hoạt động (Active)</option>
                            <option value="suspended" <?= $user['account_status'] === 'suspended' ? 'selected' : '' ?>>Tạm khóa (Suspended)</option>
                            <option value="graduated" <?= $user['account_status'] === 'graduated' ? 'selected' : '' ?>>Đã tốt nghiệp (Graduated)</option>
                            <option value="retired" <?= $user['account_status'] === 'retired' ? 'selected' : '' ?>>Đã nghỉ hưu (Retired)</option>
                        </select>
                    </div>
                    <!-- Last Login -->
                    <div class="md:col-span-1">
                        <span class="block text-xs font-medium text-slate-600 mb-1.5">Truy cập cuối</span>
                        <div class="px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-lg text-sm font-mono font-medium text-slate-600 flex items-center gap-2 tabular-nums">
                            <span class="material-symbols-outlined text-[18px] text-slate-400" aria-hidden="true">history</span>
                            <?= $user['last_login_at'] ? date('d/m/Y H:i', strtotime($user['last_login_at'])) : 'Chưa từng đăng nhập' ?>
                        </div>
                    </div>
                </div>

                <?php if ($user['role'] === 'student'): ?>
                    <div class="w-full h-px bg-slate-200 mb-5 mt-2"></div>
                    <div class="flex items-center gap-2 mb-3">
                        <h3 class="text-xs font-semibold text-slate-500 m-0">Metadata học thuật</h3>
                        <span class="bg-primary/10 text-primary border border-primary/20 text-xs font-medium px-2 py-0.5 rounded-md">Cho phép ghi đè</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                        <div>
                            <label for="edit-user-gpa" class="block text-xs font-medium text-slate-600 mb-1.5">GPA</label>
                            <input id="edit-user-gpa" type="number" step="0.01" name="gpa" class="w-full bg-white border border-slate-200 rounded-lg px-3.5 py-2.5 text-base font-mono font-semibold text-primary text-center tabular-nums focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary transition-colors" value="<?= htmlE($user['gpa'] ?? '0.00') ?>" required>
                        </div>
                        <div>
                            <label for="edit-user-credits" class="block text-xs font-medium text-slate-600 mb-1.5">Tín chỉ tích lũy</label>
                            <input id="edit-user-credits" type="number" name="credits_accumulated" class="w-full bg-white border border-slate-200 rounded-lg px-3.5 py-2.5 text-base font-mono font-semibold text-emerald-600 text-center tabular-nums focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary transition-colors" value="<?= htmlE($user['credits_accumulated'] ?? '0') ?>" required>
                        </div>
                        <div>
                            <label for="edit-user-total-credits" class="block text-xs font-medium text-slate-600 mb-1.5">Khung chương trình</label>
                            <input id="edit-user-total-credits" type="number" name="total_credits_required" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3.5 py-2.5 text-base font-mono font-semibold text-slate-600 text-center tabular-nums" value="<?= htmlE($user['total_credits_required'] ?? '150') ?>" required>
                        </div>
                    </div>
                <?php elseif ($user['role'] === 'lecturer'): ?>
                    <div class="w-full h-px bg-slate-200 mb-5 mt-2"></div>
                    <div class="flex items-center gap-2 mb-3">
                        <h4 class="text-xs font-semibold text-slate-500 m-0">Metadata giảng viên</h4>
                        <span class="bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-medium px-2 py-0.5 rounded-md">Hồ sơ học thuật</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label for="edit-user-rank" class="block text-xs font-medium text-slate-600 mb-1.5">Học hàm / Học vị</label>
                            <input id="edit-user-rank" type="text" name="academic_rank" class="w-full bg-white border border-slate-200 rounded-lg px-3.5 py-2.5 text-sm font-medium text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary transition-colors" value="<?= htmlE($user['academic_rank'] ?? '') ?>" placeholder="VD: ThS, TS, PGS.TS">
                        </div>
                        <div>
                            <label for="edit-user-dept" class="block text-xs font-medium text-slate-600 mb-1.5">Bộ môn / Khoa</label>
                            <input id="edit-user-dept" type="text" name="department" class="w-full bg-white border border-slate-200 rounded-lg px-3.5 py-2.5 text-sm font-medium text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary transition-colors" value="<?= htmlE($user['department'] ?? '') ?>" placeholder="VD: Bộ môn CNTT">
                        </div>
                    </div>

                    <div class="mb-6">
                        <label for="edit-user-expertise" class="block text-xs font-medium text-slate-600 mb-1.5">Lĩnh vực chuyên môn / Hướng nghiên cứu</label>
                        <textarea id="edit-user-expertise" name="expertise" rows="4" class="w-full bg-white border border-slate-200 rounded-lg px-3.5 py-2.5 text-sm font-normal text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary transition-colors" placeholder="Liệt kê các lĩnh vực nghiên cứu..."><?= htmlE($user['expertise'] ?? '') ?></textarea>
                    </div>
                <?php endif; ?>

                <div class="border-t border-slate-200 pt-5 flex justify-end">
                    <button type="submit" class="px-5 py-2.5 min-h-[44px] bg-slate-900 hover:bg-primary text-white text-xs font-medium rounded-lg shadow-sm transition-colors outline-none border-none inline-flex items-center gap-2 cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">verified</span> Lưu thay đổi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>