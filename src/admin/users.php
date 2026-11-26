<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/AuditService.php';

use SmartThesis\Modules\Identity\Domain\UserManagementPolicy;
use SmartThesis\Modules\Identity\Infrastructure\UserManagementGuard;
use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

requirePermission('USER_MANAGE');

$managementPolicy = new UserManagementPolicy();
$managementGuard = new UserManagementGuard($managementPolicy);
$managementActorId = (int)currentUser();
$managementActorRole = currentRole() ?? '';
$liveActor = fetchOne(
    "SELECT role, is_active, is_deleted, account_status FROM users WHERE id = ?",
    [$managementActorId]
);
if (!$managementPolicy->canManage($managementActorRole) || $managementActorId <= 0
    || !$liveActor || $liveActor['role'] !== $managementActorRole
    || (int)$liveActor['is_active'] !== 1 || (int)$liveActor['is_deleted'] !== 0
    || $liveActor['account_status'] !== 'active') {
    http_response_code(403);
    exit('Không có quyền quản lý tài khoản.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $csrfToken = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    if (!CsrfManager::validateToken(is_string($csrfToken) ? $csrfToken : null)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'CSRF token không hợp lệ.']);
        exit;
    }

    try {
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'add') {
            $username = trim((string)($_POST['username'] ?? ''));
            $fullName = trim((string)($_POST['full_name'] ?? ''));
            $email = trim((string)($_POST['email'] ?? ''));
            $role = trim((string)($_POST['role'] ?? ''));
            if ($username === '' || $fullName === '' || !$managementPolicy->canAssignRole($managementActorRole, $role)) {
                throw new DomainException('Không được tạo tài khoản với vai trò này.');
            }
            if (fetchOne('SELECT id FROM users WHERE username = ?', [$username])) {
                echo json_encode(['success' => false, 'message' => 'Username/Mã số đã tồn tại!']);
                exit;
            }
            $password = password_hash('123456', PASSWORD_DEFAULT);
            execute('INSERT INTO users (username, password, full_name, email, role, is_active, is_deleted) VALUES (?, ?, ?, ?, ?, 1, 0)',
                [$username, $password, $fullName, $email, $role]);
            AuditService::log('ADD_USER', 'users', lastId(), null, ['username' => $username, 'role' => $role]);
            echo json_encode(['success' => true, 'message' => 'Thêm định danh thành công!']);
            exit;
        }
        if ($action === 'import_csv') {
            if (!isset($_FILES['csv_file']) || ($_FILES['csv_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                throw new DomainException('Vui lòng chọn tệp CSV hợp lệ để nhập.');
            }
            $origName = (string)($_FILES['csv_file']['name'] ?? '');
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            if ($ext !== 'csv') {
                throw new DomainException('Chỉ hỗ trợ tệp định dạng .csv (UTF-8).');
            }
            $handle = fopen($_FILES['csv_file']['tmp_name'], 'r');
            if (!$handle) {
                throw new RuntimeException('Không đọc được tệp tải lên.');
            }
            $candidates = [];
            $lineNo = 0;
            $errors = [];
            while (($cols = fgetcsv($handle, 4096, ',')) !== false) {
                $lineNo++;
                if ($lineNo === 1 && isset($cols[0])) {
                    $cols[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string)$cols[0]);
                    if (in_array(strtolower(trim((string)$cols[0])), ['username', 'mssv', 'ma_so', 'mã số'], true)) {
                        continue;
                    }
                }
                $uName = trim((string)($cols[0] ?? ''));
                $uFull = trim((string)($cols[1] ?? ''));
                $uEmail = strtolower(trim((string)($cols[2] ?? '')));
                $uRole = strtolower(trim((string)($cols[3] ?? 'student')));
                if ($uName === '' && $uFull === '') {
                    continue;
                }
                if ($uName === '' || $uFull === '') {
                    $errors[] = "Dòng {$lineNo}: thiếu mã số hoặc họ tên.";
                    continue;
                }
                if (!$managementPolicy->canAssignRole($managementActorRole, $uRole)) {
                    $errors[] = "Dòng {$lineNo}: không có quyền gán vai trò '{$uRole}'.";
                    continue;
                }
                $candidates[$uName] = ['username' => $uName, 'full_name' => $uFull, 'email' => $uEmail, 'role' => $uRole];
            }
            fclose($handle);

            if (empty($candidates)) {
                throw new DomainException(!empty($errors) ? implode(' ', array_slice($errors, 0, 3)) : 'Tệp CSV không có dòng dữ liệu hợp lệ.');
            }

            $usernames = array_keys($candidates);
            $existingMap = [];
            foreach (array_chunk($usernames, 200) as $chunk) {
                $placeholders = implode(',', array_fill(0, count($chunk), '?'));
                foreach (fetchAll("SELECT username FROM users WHERE username IN ({$placeholders})", $chunk) as $exRow) {
                    $existingMap[(string)$exRow['username']] = true;
                }
            }

            $inserted = 0;
            $skipped = 0;
            $conn->beginTransaction();
            $insStmt = $conn->prepare('INSERT INTO users (username, password, full_name, email, role, is_active, is_deleted) VALUES (?, ?, ?, ?, ?, 1, 0)');
            $defaultPass = password_hash('123456', PASSWORD_DEFAULT);
            foreach ($candidates as $uName => $item) {
                if (isset($existingMap[$uName])) {
                    $skipped++;
                    continue;
                }
                $insStmt->execute([$item['username'], $defaultPass, $item['full_name'], $item['email'], $item['role']]);
                $inserted++;
            }
            $conn->commit();
            AuditService::log('IMPORT_USERS_CSV', 'users', null, null, ['inserted' => $inserted, 'skipped' => $skipped]);
            echo json_encode([
                'success' => true,
                'inserted' => $inserted,
                'skipped' => $skipped,
                'errors' => $errors,
                'message' => "Đã thêm {$inserted} tài khoản mới" . ($skipped > 0 ? ", bỏ qua {$skipped} mã đã tồn tại" : '') . '.',
            ]);
            exit;
        }

        $id = (int)($_POST['id'] ?? 0);
        $conn->beginTransaction();
        if ($action === 'edit') {
            $role = trim((string)($_POST['role'] ?? ''));
            $old = $managementGuard->lockTarget($conn, $managementActorId, $managementActorRole, $id, 'edit', $role);
            $fullName = trim((string)($_POST['full_name'] ?? ''));
            $email = trim((string)($_POST['email'] ?? ''));
            execute('UPDATE users SET full_name = ?, email = ?, role = ? WHERE id = ? AND role = ? AND is_deleted = 0',
                [$fullName, $email, $role, $id, $old['role']]);
            $conn->commit();
            AuditService::log('UPDATE_USER', 'users', $id, $old, ['full_name' => $fullName, 'email' => $email, 'role' => $role]);
            echo json_encode(['success' => true, 'message' => 'Cập nhật thành công!']);
            exit;
        }
        if ($action === 'delete') {
            $old = $managementGuard->lockTarget($conn, $managementActorId, $managementActorRole, $id, 'delete');
            execute("UPDATE users SET is_deleted = 1, is_active = 0, deleted_at = CURRENT_TIMESTAMP WHERE id = ? AND is_deleted = 0", [$id]);
            $conn->commit();
            AuditService::log('DELETE_USER', 'users', $id, $old, ['is_deleted' => 1, 'is_active' => 0]);
            echo json_encode(['success' => true, 'message' => 'Đã xóa người dùng.']);
            exit;
        }
        if ($action === 'toggle_active') {
            $old = $managementGuard->lockTarget($conn, $managementActorId, $managementActorRole, $id, 'toggle');
            $active = (int)$old['is_active'] === 1 ? 0 : 1;
            execute('UPDATE users SET is_active = ? WHERE id = ? AND is_deleted = 0', [$active, $id]);
            $conn->commit();
            AuditService::log('TOGGLE_USER_ACTIVE', 'users', $id, $old, ['is_active' => $active]);
            echo json_encode(['success' => true, 'message' => $active ? 'Đã mở khóa.' : 'Đã khóa tài khoản.', 'is_active' => $active]);
            exit;
        }
        if ($action === 'reset_password_mail' || $action === 'reset_pass') {
            $old = $managementGuard->lockTarget($conn, $managementActorId, $managementActorRole, $id, 'reset');
            $user = fetchOne('SELECT full_name, email, username FROM users WHERE id = ?', [$id]);
            if (!$user || empty($user['email'])) {
                throw new DomainException('Người dùng không có email để nhận mật khẩu.');
            }
            $tempPassword = bin2hex(random_bytes(8));
            $hash = password_hash($tempPassword, PASSWORD_DEFAULT);
            execute('UPDATE users SET password = ? WHERE id = ? AND is_deleted = 0', [$hash, $id]);
            require_once '../services/MailService.php';
            $subject = 'Khôi phục mật khẩu Smart-Thesis';
            $body = '<p>Mật khẩu tạm thời: ' . htmlspecialchars($tempPassword, ENT_QUOTES, 'UTF-8') . '</p><p>Vui lòng đổi mật khẩu sau khi đăng nhập.</p>';
            if (!MailService::send($user['email'], $subject, $body)) {
                throw new RuntimeException('Không gửi được email đặt lại mật khẩu.');
            }
            $conn->commit();
            AuditService::log('RESET_USER_PASSWORD', 'users', $id, null, ['reset' => true]);
            echo json_encode(['success' => true, 'message' => 'Đã gửi mật khẩu mới tới email của người dùng.']);
            exit;
        }
        throw new DomainException('Hành động không hợp lệ.');
    } catch (DomainException $e) {
        if ($conn->inTransaction()) $conn->rollBack();
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    } catch (Throwable $e) {
        if ($conn->inTransaction()) $conn->rollBack();
        error_log('[Admin Users Error] ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống khi cập nhật người dùng.']);
        exit;
    }
}

// CSV Template Download
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'import_template') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="mau_nhap_tai_khoan.csv"');
    echo "\xEF\xBB\xBFusername,full_name,email,role\n";
    echo "B2109901,Nguyen Van An,an.b2109901@student.ctuet.edu.vn,student\n";
    echo "GV_CNTT099,Tran Thi Binh,binh.tt@ctuet.edu.vn,lecturer\n";
    exit;
}

// AJAX List Fetching
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'list') {
    header('Content-Type: application/json');
    $search = trim($_GET['q'] ?? '');
    $role_filter = $_GET['role'] ?? 'all';
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = 12;
    $offset = ($page - 1) * $limit;
    
    $where = ["is_deleted = 0"];
    $params = [];
    if ($search !== '') {
        $where[] = "(username LIKE ? OR full_name LIKE ? OR email LIKE ?)";
        $params = array_merge($params, ["%$search%", "%$search%", "%$search%"]);
    }
    if ($role_filter !== 'all') { 
        if ($role_filter === 'staff') { $where[] = "role IN ('secretary', 'dean', 'it_admin')"; }
        else { $where[] = "role = ?"; $params[] = $role_filter; }
    }
    
    $where_sql = "WHERE " . implode(" AND ", $where);
    $total = fetchOne("SELECT COUNT(*) as total FROM users $where_sql", $params)['total'];
    $users = fetchAll("SELECT id, username, full_name, email, role, is_active, created_at FROM users $where_sql ORDER BY role ASC, id DESC LIMIT $limit OFFSET $offset", $params);
    
    echo json_encode(['users' => $users, 'total_pages' => ceil($total / $limit), 'current_page' => $page, 'total' => $total]);
    exit;
}

$page_title = "Quản lý Tài khoản Hệ thống";
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-5 pb-12 min-w-0 animate-entrance">
    <!-- Institutional Header Area -->
    <header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1">
        <div class="min-w-0">
            <div class="flex items-center gap-1.5 text-xs font-medium text-primary dark:text-blue-400 mb-1">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">verified_user</span>
                <span>Quản trị định danh · Trung tâm IAM</span>
            </div>
            <h1 class="text-2xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Quản lý tài khoản</h1>
            <p class="text-slate-500 dark:text-slate-400 mt-1 text-sm mb-0">Hệ thống quản trị định danh, phân quyền và bảo mật tập trung.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <button type="button" onclick="openImportModal()" class="px-4 py-2 min-h-[44px] bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 font-medium rounded-lg border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors flex items-center gap-2 text-sm shadow-sm cursor-pointer">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">upload_file</span> Nhập Excel
            </button>
            <button type="button" onclick="openDrawer('add')" class="px-4 py-2 min-h-[44px] bg-primary hover:bg-blue-700 text-white font-medium rounded-lg transition-colors flex items-center gap-2 text-sm shadow-sm cursor-pointer border-0">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">person_add</span> Thêm mới
            </button>
        </div>
    </header>

    <!-- Quick Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
        <?php
        $counts = fetchOne("SELECT 
            COUNT(*) as total, 
            SUM(CASE WHEN role='student' THEN 1 ELSE 0 END) as students,
            SUM(CASE WHEN role='lecturer' THEN 1 ELSE 0 END) as lecturers,
            SUM(CASE WHEN is_active=0 THEN 1 ELSE 0 END) as locked
            FROM users WHERE is_deleted=0");
        ?>
        <div class="st-kpi-card bg-white dark:bg-slate-900 p-4 rounded-xl border border-slate-200 dark:border-slate-800 border-l-4 border-l-primary shadow-sm flex items-center gap-3.5" data-kpi-card>
            <div class="w-10 h-10 rounded-lg bg-primary/10 text-primary dark:text-blue-400 flex items-center justify-center shrink-0"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">group</span></div>
            <div><p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-0.5">Tổng tài khoản</p><p class="text-2xl font-semibold text-slate-900 dark:text-white font-headline tabular-nums"><?= (int)$counts['total'] ?></p></div>
        </div>
        <div class="st-kpi-card bg-white dark:bg-slate-900 p-4 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex items-center gap-3.5" data-kpi-card>
            <div class="w-10 h-10 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 flex items-center justify-center shrink-0"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">school</span></div>
            <div><p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-0.5">Sinh viên</p><p class="text-2xl font-semibold text-slate-900 dark:text-white font-headline tabular-nums"><?= (int)$counts['students'] ?></p></div>
        </div>
        <div class="st-kpi-card bg-white dark:bg-slate-900 p-4 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex items-center gap-3.5" data-kpi-card>
            <div class="w-10 h-10 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">person_pin</span></div>
            <div><p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-0.5">Giảng viên</p><p class="text-2xl font-semibold text-slate-900 dark:text-white font-headline tabular-nums"><?= (int)$counts['lecturers'] ?></p></div>
        </div>
        <div class="st-kpi-card bg-white dark:bg-slate-900 p-4 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex items-center gap-3.5" data-kpi-card>
            <div class="w-10 h-10 rounded-lg bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">lock</span></div>
            <div><p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-0.5">Đã khóa</p><p class="text-2xl font-semibold text-rose-600 dark:text-rose-400 font-headline tabular-nums"><?= (int)$counts['locked'] ?></p></div>
        </div>
    </div>

    <!-- Toolbar -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-3 rounded-xl shadow-sm flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3 sticky top-[4.75rem] lg:top-[5.25rem] z-20 min-w-0">
        <!-- Segmented Control (Left) -->
        <div class="inline-flex items-center gap-1 p-1 bg-slate-100 dark:bg-slate-800 rounded-lg border border-slate-200/80 dark:border-slate-700 overflow-x-auto no-scrollbar max-w-full min-w-0">
            <button type="button" onclick="switchTab('all')" id="user-tab-all" class="tab-btn border-none bg-white dark:bg-slate-900 px-3.5 py-2 h-9 rounded-md text-primary dark:text-blue-400 shadow-sm text-xs font-semibold transition-colors outline-none whitespace-nowrap cursor-pointer">
                Tất cả
            </button>
            <button type="button" onclick="switchTab('student')" id="user-tab-student" class="tab-btn border-none bg-transparent px-3.5 py-2 h-9 rounded-md text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors outline-none whitespace-nowrap cursor-pointer">
                Sinh viên
            </button>
            <button type="button" onclick="switchTab('lecturer')" id="user-tab-lecturer" class="tab-btn border-none bg-transparent px-3.5 py-2 h-9 rounded-md text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors outline-none whitespace-nowrap cursor-pointer">
                Giảng viên
            </button>
            <button type="button" onclick="switchTab('enterprise')" id="user-tab-enterprise" class="tab-btn border-none bg-transparent px-3.5 py-2 h-9 rounded-md text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors outline-none whitespace-nowrap cursor-pointer">
                Doanh nghiệp
            </button>
            <button type="button" onclick="switchTab('staff')" id="user-tab-staff" class="tab-btn border-none bg-transparent px-3.5 py-2 h-9 rounded-md text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors outline-none whitespace-nowrap cursor-pointer">
                Cán bộ
            </button>
        </div>

        <!-- Search Bar (Right) -->
        <div class="relative flex-1 w-full lg:max-w-md group min-w-0">
            <div class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-primary transition-colors pointer-events-none">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">search</span>
            </div>
            <input type="text" id="searchInput" aria-label="Tìm kiếm tên, MSSV hoặc email" placeholder="Tìm kiếm tên, MSSV hoặc email..." 
                class="w-full pl-10 pr-4 py-2 min-h-[44px] bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg text-sm text-slate-800 dark:text-slate-200 placeholder:text-slate-400 focus:ring-2 focus:ring-blue-500/20 focus:border-primary transition-colors outline-none shadow-sm">
        </div>
    </div>

    <!-- Data Table -->
    <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden min-h-[450px] flex flex-col min-w-0">
        <div class="table-responsive overflow-x-auto no-scrollbar">
            <table class="w-full min-w-[680px] text-left border-collapse">
                <thead class="bg-slate-50 dark:bg-slate-800/60">
                    <tr class="text-xs font-semibold text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800">
                        <th class="py-3 pl-5 pr-3">Mã số (ID)</th>
                        <th class="py-3 px-4">Họ tên &amp; định danh</th>
                        <th class="py-3 px-4 text-center">Vai trò</th>
                        <th class="py-3 px-4 text-center">Trạng thái</th>
                        <th class="py-3 pr-5 pl-3 text-right">Tác vụ</th>
                    </tr>
                </thead>
                <tbody id="usersBody" class="divide-y divide-slate-100 dark:divide-slate-800">
                    <!-- Dynamic Rows -->
                </tbody>
            </table>
        </div>
        
        <!-- Pagination Area -->
        <div class="px-5 py-3.5 mt-auto border-t border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40 flex flex-col sm:flex-row justify-between items-center gap-4" id="paginationBar">
            <!-- Dynamic Pagination -->
        </div>
    </div>
</div>

<!-- Right Drawer for Add/Edit -->
<div id="drawerOverlay" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-[100] hidden opacity-0 transition-opacity duration-200" onclick="closeDrawer()"></div>
<div id="userDrawer" class="fixed top-4 bottom-4 inset-x-3 sm:left-auto sm:right-4 w-auto sm:w-full max-w-lg bg-white dark:bg-slate-900 rounded-2xl shadow-md z-[101] translate-x-[110%] transition-transform duration-200 ease-out flex flex-col overflow-hidden border border-slate-200 dark:border-slate-800">
    <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 flex items-center justify-between">
        <div>
            <h2 class="text-lg font-semibold text-slate-900 dark:text-white font-headline" id="drawerTitle">Thêm định danh</h2>
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mt-0.5">Cập nhật thông tin vào hệ thống Smart-Thesis</p>
        </div>
        <button type="button" onclick="closeDrawer()" aria-label="Đóng bảng thêm định danh" class="w-10 h-10 rounded-lg hover:bg-white dark:hover:bg-slate-800 transition-colors text-slate-500 flex items-center justify-center border border-slate-200 dark:border-slate-700 cursor-pointer">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
        </button>
    </div>
    
    <form id="userForm" class="flex-1 overflow-y-auto p-6 space-y-4 no-scrollbar">
            <?= CsrfManager::getFieldHtml() ?>
        <input type="hidden" name="action" id="formAction" value="add">
        <input type="hidden" name="id" id="userId" value="">
        
        <div class="space-y-1.5">
            <label for="field-username" class="text-xs font-medium text-slate-600 dark:text-slate-400 block">Mã số (MSSV / MSGV / MST)</label>
            <input type="text" name="username" id="field-username" required class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 text-sm font-mono font-medium text-slate-900 dark:text-white focus:ring-2 focus:ring-blue-500/20 focus:border-primary outline-none transition-colors">
        </div>
        
        <div class="space-y-1.5">
            <label for="field-full_name" class="text-xs font-medium text-slate-600 dark:text-slate-400 block">Họ và tên đầy đủ</label>
            <input type="text" name="full_name" id="field-full_name" required class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 text-sm font-medium text-slate-900 dark:text-white focus:ring-2 focus:ring-blue-500/20 focus:border-primary outline-none transition-colors">
        </div>
        
        <div class="space-y-1.5">
            <label for="field-email" class="text-xs font-medium text-slate-600 dark:text-slate-400 block">Email liên hệ</label>
            <input type="email" name="email" id="field-email" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 text-sm text-slate-900 dark:text-white focus:ring-2 focus:ring-blue-500/20 focus:border-primary outline-none transition-colors">
        </div>
        
        <div class="space-y-1.5">
            <label for="field-role" class="text-xs font-medium text-slate-600 dark:text-slate-400 block">Phân quyền vai trò</label>
            <select name="role" id="field-role" required class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 text-sm font-medium text-slate-900 dark:text-white focus:ring-2 focus:ring-blue-500/20 focus:border-primary outline-none transition-colors">
                <option value="student">Sinh viên (Student)</option>
                <option value="lecturer">Giảng viên (Lecturer)</option>
                <option value="enterprise">Doanh nghiệp (Enterprise)</option>
                <option value="secretary">Giáo vụ Khoa (Secretary)</option>
                <option value="dean">Trưởng khoa (Dean)</option>
                <option value="it_admin">Quản trị Hệ thống (IT Admin)</option>
            </select>
        </div>
        
        <div class="p-3.5 bg-blue-50 rounded-xl border border-blue-200">
            <div class="flex gap-3 items-start">
                <span class="material-symbols-outlined text-primary text-[18px] mt-0.5" aria-hidden="true">info</span>
                <p class="text-xs text-slate-700 leading-relaxed">Mật khẩu mặc định khi tạo mới là <b class="text-primary font-mono font-semibold">123456</b>. Người dùng có thể đổi sau khi đăng nhập.</p>
            </div>
        </div>
    </form>
    
    <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 flex gap-3">
        <button type="button" onclick="closeDrawer()" class="flex-1 py-2.5 min-h-[44px] rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-medium text-slate-600 dark:text-slate-300 hover:bg-slate-50 cursor-pointer transition-colors">Hủy bỏ</button>
        <button type="submit" form="userForm" class="flex-[2] py-2.5 min-h-[44px] bg-primary hover:bg-blue-700 text-white rounded-lg font-medium text-sm shadow-sm transition-colors cursor-pointer border-0">Lưu định danh</button>
    </div>
</div>

<!-- Modal Import CSV (Working Batch Import) -->
<div id="importModal" class="hidden fixed inset-0 z-[200] bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4 sm:p-6">
    <div class="bg-white dark:bg-slate-900 rounded-2xl w-full max-w-xl overflow-hidden flex flex-col shadow-md border border-slate-200 dark:border-slate-800">
        <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 flex justify-between items-center">
            <h2 class="text-lg font-semibold text-slate-900 dark:text-white font-headline">Nhập tài khoản (CSV)</h2>
            <button type="button" onclick="closeImportModal()" aria-label="Đóng hộp thoại nhập tài khoản" class="w-10 h-10 rounded-lg hover:bg-slate-50 transition-colors text-slate-500 flex items-center justify-center border border-slate-200 cursor-pointer"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span></button>
        </div>
        <div class="p-6 space-y-4 text-center">
            <label for="importCsvInput" class="block border-2 border-dashed border-slate-200 dark:border-slate-700 rounded-xl p-8 hover:border-primary/30 hover:bg-primary/5 transition-colors cursor-pointer relative overflow-hidden">
                <span class="material-symbols-outlined text-4xl text-primary mb-3 block" aria-hidden="true">cloud_upload</span>
                <span id="importFileLabel" class="block text-sm font-semibold text-slate-900 dark:text-white mb-1">Chọn tệp .csv danh sách tài khoản</span>
                <span class="block text-xs text-slate-500">Định dạng cột: <span class="font-mono">username, full_name, email, role</span></span>
                <input type="file" id="importCsvInput" aria-label="Chọn tệp CSV danh sách tài khoản" accept=".csv,text/csv" class="sr-only" onchange="handleUserCsvSelect(this)">
            </label>
            <div class="flex items-center justify-center gap-3">
                <a href="users.php?action=import_template" class="px-4 py-2 min-h-[44px] bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium rounded-lg text-xs transition-colors flex items-center gap-2 no-underline">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">download</span> Tải tệp mẫu .csv
                </a>
            </div>
        </div>
        <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 flex gap-3">
            <button type="button" onclick="closeImportModal()" class="flex-1 py-2.5 min-h-[44px] rounded-lg border border-slate-200 bg-white text-xs font-medium text-slate-600 hover:bg-slate-50 cursor-pointer transition-colors">Đóng lại</button>
            <button type="button" id="btnStartUserImport" onclick="submitUserImport()" class="flex-[2] py-2.5 min-h-[44px] bg-primary hover:bg-blue-700 text-white rounded-lg font-medium text-sm shadow-sm transition-colors cursor-pointer border-0">Bắt đầu nhập</button>
        </div>
    </div>
</div>

<script>
let currentRole = 'all';
let searchQuery = '';
let currentPage = 1;

async function fetchUsers() {
    const body = document.getElementById('usersBody');
    body.innerHTML = '<tr><td colspan="5" class="py-12 text-center"><div class="w-8 h-8 border-2 border-primary border-t-transparent rounded-full animate-spin inline-block"></div></td></tr>';
    
    try {
        const r = await fetch(`users.php?action=list&role=${currentRole}&q=${encodeURIComponent(searchQuery)}&page=${currentPage}`);
        const d = await r.json();
        
        body.innerHTML = (d.users && d.users.length) ? '' : '<tr><td colspan="5" class="py-12 text-center text-slate-400 text-sm">Không tìm thấy bản ghi phù hợp</td></tr>';
        
        if (d.users) {
            const rolesMap = {
                'student': { lb: 'Sinh viên', cl: 'bg-blue-50 text-blue-700 border-blue-200' },
                'lecturer': { lb: 'Giảng viên', cl: 'bg-emerald-50 text-emerald-700 border-emerald-200' },
                'enterprise': { lb: 'Doanh nghiệp', cl: 'bg-slate-900 text-white border-slate-900' },
                'secretary': { lb: 'Giáo vụ Khoa', cl: 'bg-amber-50 text-amber-700 border-amber-200' },
                'dean': { lb: 'Trưởng khoa', cl: 'bg-slate-100 text-slate-700 border-slate-200' },
                'it_admin': { lb: 'IT Admin', cl: 'bg-slate-900 text-white border-slate-900' }
            };

            d.users.forEach((u) => {
                const role = rolesMap[u.role] || { lb: u.role, cl: 'bg-slate-100 text-slate-600 border-slate-200' };
                const row = document.createElement('tr');
                row.className = 'hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors';
                row.innerHTML = `
                    <td class="py-3.5 pl-5 pr-3 whitespace-nowrap">
                        <span class="text-xs font-mono font-semibold text-slate-800 dark:text-slate-200 tabular-nums">${escapeHtml(u.username)}</span>
                    </td>
                    <td class="py-3.5 px-4">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 flex items-center justify-center font-semibold text-xs border border-slate-200 dark:border-slate-700 shrink-0">${escapeHtml((u.full_name||'?').charAt(0))}</div>
                            <div class="min-w-0">
                                <p class="font-semibold text-slate-900 dark:text-white text-sm leading-snug truncate mb-0.5">${escapeHtml(u.full_name)}</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400 lowercase truncate">${escapeHtml(u.email || 'no-email@ctuet.edu.vn')}</p>
                            </div>
                        </div>
                    </td>
                    <td class="py-3.5 px-4 text-center whitespace-nowrap">
                        <span class="inline-flex px-2.5 py-0.5 rounded-md border ${role.cl} text-xs font-medium">${escapeHtml(role.lb)}</span>
                    </td>
                    <td class="py-3.5 px-4 text-center">
                        <div class="flex items-center justify-center gap-2">
                            <button type="button" onclick="toggleActive(${u.id})" aria-label="${u.is_active ? 'Khóa tài khoản' : 'Mở khóa tài khoản'} ${escapeHtml(u.username)}" aria-pressed="${u.is_active ? 'true' : 'false'}" class="w-12 h-11 flex items-center justify-center rounded-lg transition-colors cursor-pointer">
                                <span class="w-11 h-6 rounded-full relative inline-block transition-colors duration-200 ${u.is_active ? 'bg-emerald-600' : 'bg-slate-300'}">
                                    <span class="absolute top-1 left-1 w-4 h-4 bg-white rounded-full transition-transform ${u.is_active ? 'translate-x-5' : ''}"></span>
                                </span>
                            </button>
                        </div>
                    </td>
                    <td class="py-3.5 pr-5 pl-3 text-right">
                        <div class="flex items-center justify-end gap-2">
                            <button type="button" onclick='editUser(${JSON.stringify(u).replace(/'/g, "&apos;")})' aria-label="Sửa tài khoản ${escapeHtml(u.username)}" class="w-11 h-11 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:text-primary hover:border-primary transition-colors flex items-center justify-center shadow-sm cursor-pointer" title="Sửa"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">edit</span></button>
                            <button type="button" onclick="resetPassMail(${u.id})" aria-label="Cấp lại mật khẩu qua Email cho ${escapeHtml(u.username)}" class="w-11 h-11 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:text-amber-600 hover:border-amber-200 transition-colors flex items-center justify-center shadow-sm cursor-pointer" title="Cấp lại mật khẩu qua Email"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">mail</span></button>
                            <button type="button" onclick="deleteUser(${u.id})" aria-label="Xóa tài khoản ${escapeHtml(u.username)}" class="w-11 h-11 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:text-rose-600 hover:border-rose-200 transition-colors flex items-center justify-center shadow-sm cursor-pointer" title="Xóa"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">delete</span></button>
                        </div>
                    </td>
                `;
                body.appendChild(row);
            });
        }
        renderPagination(d.total_pages || 1);
    } catch (e) { body.innerHTML = '<tr><td colspan="5" class="py-12 text-center text-rose-600 text-sm font-medium">Lỗi hệ thống hoặc phiên làm việc hết hạn</td></tr>'; }
}

function renderPagination(total) {
    const bar = document.getElementById('paginationBar');
    bar.innerHTML = `<div><p class="text-xs font-medium text-slate-500 dark:text-slate-400 tabular-nums">Trang ${escapeHtml(String(currentPage))} / ${escapeHtml(String(total))}</p></div>`;
    const btns = document.createElement('div');
    btns.className = 'flex gap-2';
    
    const baseBtn = "px-3.5 py-2 min-h-[40px] rounded-lg font-medium text-xs transition-colors border shadow-sm cursor-pointer tabular-nums ";
    if (currentPage > 1) btns.innerHTML += `<button type="button" onclick="currentPage--; fetchUsers()" class="${baseBtn} bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700 hover:bg-slate-50">Trước</button>`;
    
    let start = Math.max(1, currentPage - 1);
    let end = Math.min(total, currentPage + 1);
    for(let i=start; i<=end; i++) {
        btns.innerHTML += `<button type="button" onclick="currentPage=${i}; fetchUsers()" class="${baseBtn} ${i === currentPage ? 'bg-primary text-white border-primary font-semibold' : 'bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700 hover:bg-slate-50'}">${i}</button>`;
    }

    if (currentPage < total) btns.innerHTML += `<button type="button" onclick="currentPage++; fetchUsers()" class="${baseBtn} bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700 hover:bg-slate-50">Tiếp</button>`;
    bar.appendChild(btns);
}

function switchTab(role) {
    currentRole = role;
    currentPage = 1;
    
    // Update UI
    document.querySelectorAll('.tab-btn').forEach(b => {
        b.className = "tab-btn border-none bg-transparent px-3.5 py-2 h-9 rounded-md text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors outline-none whitespace-nowrap cursor-pointer";
    });

    const activeBtn = document.getElementById('user-tab-' + role);
    if (activeBtn) {
        activeBtn.className = "tab-btn border-none bg-white dark:bg-slate-900 px-3.5 py-2 h-9 rounded-md text-primary dark:text-blue-400 shadow-sm text-xs font-semibold transition-colors outline-none whitespace-nowrap cursor-pointer";
    }

    fetchUsers();
}

let searchTimer;
document.getElementById('searchInput').oninput = (e) => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => { searchQuery = e.target.value; currentPage = 1; fetchUsers(); }, 400);
};

function openDrawer(mode = 'add') {
    document.getElementById('formAction').value = mode;
    document.getElementById('drawerTitle').innerText = mode === 'add' ? 'Thêm định danh' : 'Cập nhật thông tin';
    document.getElementById('field-username').disabled = mode === 'edit';
    if (mode === 'add') document.getElementById('userForm').reset();
    
    document.getElementById('drawerOverlay').classList.remove('hidden');
    setTimeout(() => {
        document.getElementById('drawerOverlay').classList.remove('opacity-0');
        document.getElementById('userDrawer').classList.remove('translate-x-[110%]');
    }, 10);
}

function closeDrawer() {
    document.getElementById('drawerOverlay').classList.add('opacity-0');
    document.getElementById('userDrawer').classList.add('translate-x-[110%]');
    setTimeout(() => document.getElementById('drawerOverlay').classList.add('hidden'), 200);
}

function editUser(u) {
    openDrawer('edit');
    document.getElementById('userId').value = u.id;
    document.getElementById('field-username').value = u.username;
    document.getElementById('field-full_name').value = u.full_name;
    document.getElementById('field-email').value = u.email;
    document.getElementById('field-role').value = u.role;
}

document.getElementById('userForm').onsubmit = async (e) => {
    e.preventDefault();
    const fd = new FormData(e.target);
    const r = await fetch('users.php', { method: 'POST', body: fd });
    const d = await r.json();
    if (d.success) { 
        Toast.fire({ icon: 'success', title: d.message });
        closeDrawer(); fetchUsers(); 
    } else Swal.fire('Lỗi', d.message, 'error');
};

const USER_CSRF_TOKEN = <?= json_encode(CsrfManager::generateToken()) ?>;

async function toggleActive(id) {
    const fd = new FormData();
    fd.append('action', 'toggle_active');
    fd.append('id', id);
    fd.append('csrf_token', USER_CSRF_TOKEN);
    const r = await fetch('users.php', { method: 'POST', body: fd });
    const d = await r.json();
    if (d.success) {
        Toast.fire({ icon: 'success', title: d.message });
        fetchUsers();
    } else {
        Swal.fire('Lỗi', d.message || 'Không thể cập nhật trạng thái.', 'error');
    }
}

async function resetPassMail(id) {
    const result = await Swal.fire({
        title: 'Xác nhận cấp lại mật khẩu?',
        text: "Hệ thống sẽ tạo mật khẩu ngẫu nhiên và gửi qua email người dùng.",
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#1d4ed8',
        confirmButtonText: 'Xác nhận và gửi mail',
        cancelButtonText: 'Hủy',
        customClass: {
            container: 'premium-swal-container',
            popup: 'rounded-2xl',
            confirmButton: 'px-5 py-2.5 rounded-lg font-medium text-sm',
            cancelButton: 'px-5 py-2.5 rounded-lg font-medium text-sm'
        }
    });
    
    if (result.isConfirmed) {
        Swal.fire({ 
            title: 'Đang xử lý...', 
            html: '<div class="py-4 text-slate-500 text-sm">Hệ thống đang mã hóa mật khẩu và khởi tạo luồng gửi email...</div>',
            allowOutsideClick: false, 
            didOpen: () => { Swal.showLoading(); } 
        });
        
        const fd = new FormData();
        fd.append('action', 'reset_password_mail');
        fd.append('id', id);
        fd.append('csrf_token', USER_CSRF_TOKEN);
        const r = await fetch('users.php', { method: 'POST', body: fd });
        const d = await r.json();
        
        Swal.close();
        
        if (d.success) {
            Swal.fire({
                title: 'Cấp lại thành công',
                html: `<div class="py-3 text-slate-600 text-sm">${escapeHtml(d.message || 'Đã gửi mật khẩu mới tới email của người dùng.')}</div>`,
                icon: 'success',
                confirmButtonColor: '#1d4ed8',
                confirmButtonText: 'Đóng',
                customClass: {
                    popup: 'rounded-2xl p-6',
                    confirmButton: 'w-full py-2.5 rounded-lg font-medium text-sm'
                }
            });
        } else {
            Swal.fire('Thất bại', d.message || 'Không thể cấp lại mật khẩu.', 'error');
        }
    }
}

function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        Toast.fire({ icon: 'success', title: 'Đã sao chép mật khẩu!' });
    });
}

async function deleteUser(id) {
    const result = await Swal.fire({
        title: 'Xóa tài khoản?',
        text: "Dữ liệu sẽ được lưu trữ trong 30 ngày trước khi xóa vĩnh viễn.",
        icon: 'error',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        confirmButtonText: 'Đồng ý xóa',
        cancelButtonText: 'Hủy',
        customClass: {
            popup: 'rounded-2xl',
            confirmButton: 'px-5 py-2.5 rounded-lg font-medium text-sm',
            cancelButton: 'px-5 py-2.5 rounded-lg font-medium text-sm'
        }
    });
    if (result.isConfirmed) {
        const fd = new FormData();
        fd.append('action', 'delete');
        fd.append('id', id);
        fd.append('csrf_token', USER_CSRF_TOKEN);
        const r = await fetch('users.php', { method: 'POST', body: fd });
        const d = await r.json();
        if (d.success) {
            Toast.fire({ icon: 'success', title: d.message });
            fetchUsers();
        } else {
            Swal.fire('Lỗi', d.message || 'Không thể xóa tài khoản.', 'error');
        }
    }
}

function handleUserCsvSelect(input) {
    const label = document.getElementById('importFileLabel');
    if (input.files && input.files[0]) {
        label.textContent = 'Đã chọn: ' + input.files[0].name;
    } else {
        label.textContent = 'Chọn tệp .csv danh sách tài khoản';
    }
}

async function submitUserImport() {
    const input = document.getElementById('importCsvInput');
    if (!input || !input.files || !input.files[0]) {
        Swal.fire('Thiếu tệp', 'Vui lòng chọn tệp .csv trước khi nhập.', 'warning');
        return;
    }
    const btn = document.getElementById('btnStartUserImport');
    btn.disabled = true;
    try {
        const fd = new FormData();
        fd.append('action', 'import_csv');
        fd.append('csrf_token', USER_CSRF_TOKEN);
        fd.append('csv_file', input.files[0]);
        const r = await fetch('users.php', { method: 'POST', body: fd });
        const d = await r.json();
        if (d.success) {
            Toast.fire({ icon: 'success', title: d.message });
            closeImportModal();
            input.value = '';
            document.getElementById('importFileLabel').textContent = 'Chọn tệp .csv danh sách tài khoản';
            fetchUsers();
        } else {
            Swal.fire('Nhập thất bại', d.message || 'Không thể nhập dữ liệu.', 'error');
        }
    } catch (e) {
        Swal.fire('Lỗi kết nối', 'Không thể gửi tệp lên máy chủ.', 'error');
    } finally {
        btn.disabled = false;
    }
}

function openImportModal() { document.getElementById('importModal').classList.remove('hidden'); }
function closeImportModal() { document.getElementById('importModal').classList.add('hidden'); }

fetchUsers();
</script>

<style>
    .animate-entrance { animation: entrance 0.18s cubic-bezier(0.22, 1, 0.36, 1) forwards; }
    @keyframes entrance { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
    .no-scrollbar::-webkit-scrollbar { display: none; }
</style>

<?php include '../includes/footer.php'; ?>
