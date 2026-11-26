<?php
ob_start();
require_once '../includes/auth.php';
require_once '../config/db.php';
requirePermission('USER_MANAGE');
$managerId = (int)currentUser();
$managerRole = currentRole() ?? '';
$manager = fetchOne('SELECT role, is_active, is_deleted, account_status FROM users WHERE id = ?', [$managerId]);
if (!(new \SmartThesis\Modules\Identity\Domain\UserManagementPolicy())->canManage($managerRole)
    || !$manager || $manager['role'] !== $managerRole
    || (int)$manager['is_active'] !== 1 || (int)$manager['is_deleted'] !== 0
    || $manager['account_status'] !== 'active') {
    http_response_code(403);
    exit('Không có quyền quản lý tài khoản.');
}


// Configuration (đồng bộ theo Điều 3 & system_settings)
$cfgGpa = fetchOne("SELECT setting_value FROM system_settings WHERE setting_key = 'thesis_min_gpa'");
$cfgCredits = fetchOne("SELECT setting_value FROM system_settings WHERE setting_key = 'thesis_min_credits'");
$MIN_GPA_THESIS = max(2.8, $cfgGpa ? (float)$cfgGpa['setting_value'] : 2.8);
$MIN_CREDITS = $cfgCredits ? (int)$cfgCredits['setting_value'] : 120;
$MIN_CONDUCT = 80;

// --- AJAX API HANDLER ---
if (isset($_GET['ajax']) && $_GET['ajax'] == '1') {
    ini_set('display_errors', 0);
    while (ob_get_level() > 0) ob_end_clean();
    header('Content-Type: application/json; charset=utf-8');

    try {
        $search = trim($_GET['q'] ?? '');
        $current_tab = $_GET['tab'] ?? 'all';
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = 10;
        $offset = ($page - 1) * $limit;

        $filters = ["u.role = 'student'", "u.deleted_at IS NULL"];
        $params = [];
        if ($search) {
            $filters[] = "(u.username LIKE ? OR u.full_name LIKE ? OR u.class_name LIKE ? OR u.email LIKE ?)";
            $s = "%$search%";
            $params = array_merge($params, [$s, $s, $s, $s]);
        }

        $where_clause = "WHERE " . implode(" AND ", $filters);

        // Global counts
        $count_all = fetchOne("SELECT COUNT(*) as total FROM users u $where_clause", $params)['total'];
        $count_thesis = fetchOne("SELECT COUNT(*) as total FROM users u $where_clause AND u.thesis_eligible = 1", $params)['total'];
        $count_intern = fetchOne("SELECT COUNT(*) as total FROM users u $where_clause AND u.thesis_eligible = 0", $params)['total'];

        $tab_filter = "";
        if ($current_tab === 'thesis') $tab_filter = " AND u.thesis_eligible = 1";
        elseif ($current_tab === 'intern') $tab_filter = " AND u.thesis_eligible = 0";

        $students = fetchAll("
            SELECT u.id, u.username, u.full_name, u.email, u.phone, u.role, u.department, u.class_name,
                   u.credits_accumulated, u.total_credits_required, u.gpa, u.conduct_points, u.training_points,
                   u.thesis_eligible, u.is_active, u.account_status, u.created_at
            FROM users u
            $where_clause $tab_filter
            ORDER BY u.class_name ASC, u.full_name ASC
            LIMIT $limit OFFSET $offset
        ", $params);

        $total_records = fetchOne("SELECT COUNT(*) as total FROM users u $where_clause $tab_filter", $params)['total'];

        echo json_encode([
            'success' => true,
            'students' => $students,
            'counts' => ['all' => $count_all, 'thesis' => $count_thesis, 'intern' => $count_intern],
            'pagination' => [
                'current' => $page,
                'total_pages' => ceil($total_records / $limit),
                'total_records' => $total_records
            ]
        ]);
        exit;
    } catch (Throwable $e) {
        error_log("[Admin Students Error] " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Lỗi hệ thống khi tải danh sách sinh viên.']);
        exit;
    }
}

// POST Action (Add Single Student)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_student'])) {
    if (!\SmartThesis\Shared\Infrastructure\Security\CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        http_response_code(403);
        exit('CSRF invalid');
    }

    $mssv = trim((string)($_POST['username'] ?? ''));
    $full_name = trim((string)($_POST['full_name'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $class_name = mb_substr(trim((string)($_POST['class_name'] ?? '')), 0, 50, 'UTF-8');
    $department = mb_substr(trim((string)($_POST['department'] ?? '')), 0, 100, 'UTF-8');
    $gpaRaw = $_POST['gpa'] ?? '0';
    $creditsRaw = $_POST['credits_accumulated'] ?? '0';
    $conductRaw = $_POST['conduct_points'] ?? '80';

    if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $mssv)) {
        setFlash('danger', 'Mã số sinh viên phải từ 3–50 ký tự (chữ, số, ., _, -).');
        redirect('students.php');
    }
    if ($full_name === '' || mb_strlen($full_name, 'UTF-8') > 100) {
        setFlash('danger', 'Họ tên sinh viên không hợp lệ (1–100 ký tự).');
        redirect('students.php');
    }
    if ($email !== '' && (mb_strlen($email, 'UTF-8') > 100 || filter_var($email, FILTER_VALIDATE_EMAIL) === false)) {
        setFlash('danger', 'Địa chỉ email không hợp lệ.');
        redirect('students.php');
    }
    if (!is_numeric($gpaRaw) || (float)$gpaRaw < 0.0 || (float)$gpaRaw > 4.0) {
        setFlash('danger', 'GPA phải nằm trong khoảng 0.00 đến 4.00.');
        redirect('students.php');
    }
    if (!is_numeric($creditsRaw) || (int)$creditsRaw < 0 || (int)$creditsRaw > 300) {
        setFlash('danger', 'Số tín chỉ tích lũy phải nằm trong khoảng 0 đến 300.');
        redirect('students.php');
    }
    if (!is_numeric($conductRaw) || (int)$conductRaw < 0 || (int)$conductRaw > 100) {
        setFlash('danger', 'Điểm rèn luyện phải nằm trong khoảng 0 đến 100.');
        redirect('students.php');
    }

    $gpa = round((float)$gpaRaw, 2);
    $credits = (int)$creditsRaw;
    $conduct_points = (int)$conductRaw;
    $is_eligible = ($gpa >= $MIN_GPA_THESIS && $credits >= $MIN_CREDITS && $conduct_points >= $MIN_CONDUCT) ? 1 : 0;

    $dupUser = fetchOne('SELECT COUNT(*) AS cnt FROM users WHERE username = ?', [$mssv]);
    if ((int)($dupUser['cnt'] ?? 0) > 0) {
        setFlash('danger', 'Mã số sinh viên đã tồn tại trong hệ thống.');
        redirect('students.php');
    }
    if ($email !== '') {
        $dupEmail = fetchOne('SELECT COUNT(*) AS cnt FROM users WHERE email = ?', [$email]);
        if ((int)($dupEmail['cnt'] ?? 0) > 0) {
            setFlash('danger', 'Địa chỉ email đã được sử dụng.');
            redirect('students.php');
        }
    }

    try {
        $default_pass = password_hash($mssv, PASSWORD_DEFAULT);
        $stmtInsertOne = $conn->prepare(
            "INSERT INTO users (username, password, full_name, email, role, department, class_name, gpa, credits_accumulated, conduct_points, thesis_eligible, is_active, account_status, is_deleted)
             VALUES (?, ?, ?, ?, 'student', ?, ?, ?, ?, ?, ?, 1, 'active', 0)"
        );
        $stmtInsertOne->execute([
            $mssv,
            $default_pass,
            $full_name,
            $email !== '' ? $email : null,
            $department !== '' ? $department : null,
            $class_name !== '' ? $class_name : null,
            $gpa,
            $credits,
            $conduct_points,
            $is_eligible,
        ]);
        setFlash('success', "Đã thêm sinh viên {$full_name} ({$mssv}) thành công. Mật khẩu mặc định là MSSV.");
    } catch (Throwable $e) {
        error_log('[Admin Add Student Error] ' . $e->getMessage());
        setFlash('danger', 'Không thể thêm sinh viên mới. Vui lòng kiểm tra lại dữ liệu.');
    }
    redirect('students.php');
}

// POST Actions (Import)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['import_excel'])) {
    if (!\SmartThesis\Shared\Infrastructure\Security\CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        http_response_code(403);
        exit('CSRF invalid');
    }
    if (isset($_FILES['excel_file']) && $_FILES['excel_file']['error'] == UPLOAD_ERR_OK) {
        require_once '../services/ExcelService.php';
        try {
            $excelFile = $_FILES['excel_file'];
            $excelExt = strtolower(pathinfo($excelFile['name'] ?? '', PATHINFO_EXTENSION));
            if (!in_array($excelExt, ['xlsx', 'xls'], true)) {
                throw new RuntimeException('Chỉ chấp nhận tệp Excel .XLSX hoặc .XLS.');
            }
            if ((int)($excelFile['size'] ?? 0) <= 0 || (int)$excelFile['size'] > 10 * 1024 * 1024) {
                throw new RuntimeException('Tệp Excel phải có dung lượng từ 1 byte đến 10MB.');
            }

            $rows = ExcelService::readFromFile($_FILES['excel_file']['tmp_name']);
            $count_insert = 0; $count_update = 0;

            // Batch Select Existing
            $mssv_list = [];
            foreach ($rows as $data) {
                $m = trim($data[0] ?? '');
                if ($m !== '') $mssv_list[$m] = true;
            }

            $existing = [];
            if (!empty($mssv_list)) {
                foreach (array_chunk(array_keys($mssv_list), 500) as $mssv_batch) {
                    $placeholders = implode(',', array_fill(0, count($mssv_batch), '?'));
                    $stmt = $conn->prepare("SELECT id, username FROM users WHERE role = 'student' AND username IN ($placeholders)");
                    $stmt->execute($mssv_batch);
                    foreach ($stmt->fetchAll() as $r) {
                        $existing[$r['username']] = (int)$r['id'];
                    }
                }
            }

            $conn->beginTransaction();
            $stmtUpdate = $conn->prepare("UPDATE users SET full_name=?, class_name=?, email=?, credits_accumulated=?, gpa=?, conduct_points=?, thesis_eligible=? WHERE id=? AND role='student'");
            $stmtInsert = $conn->prepare("INSERT INTO users (username, password, full_name, class_name, email, role, credits_accumulated, gpa, conduct_points, thesis_eligible) VALUES (?, ?, ?, ?, ?, 'student', ?, ?, ?, ?)");

            foreach ($rows as $data) {
                $mssv = trim($data[0] ?? ''); if (empty($mssv)) continue;
                $full_name = trim($data[1] ?? '');
                $class_name = trim($data[2] ?? '');
                $email = strtolower(trim($data[3] ?? ''));
                $credits = (int)($data[4] ?? 0);
                $gpa = (float)($data[5] ?? 0.0);
                $conduct_points = isset($data[6]) && is_numeric($data[6]) ? (int)$data[6] : 80;
                $is_eligible = ($gpa >= $MIN_GPA_THESIS && $credits >= $MIN_CREDITS && $conduct_points >= $MIN_CONDUCT) ? 1 : 0;

                if (isset($existing[$mssv])) {
                    $stmtUpdate->execute([$full_name, $class_name, $email, $credits, $gpa, $conduct_points, $is_eligible, $existing[$mssv]]);
                    $count_update++;
                } else {
                    $default_pass = password_hash($mssv, PASSWORD_DEFAULT);
                    $stmtInsert->execute([$mssv, $default_pass, $full_name, $class_name, $email, $credits, $gpa, $conduct_points, $is_eligible]);
                    $existing[$mssv] = (int)$conn->lastInsertId();
                    $count_insert++;
                }
            }
            $conn->commit();
            setFlash('success', "Đồng bộ thành công $count_insert sinh viên mới và cập nhật $count_update hồ sơ.");
        } catch (Throwable $e) {
            if (isset($conn) && $conn->inTransaction()) $conn->rollBack();
            setFlash('danger', 'Lỗi: ' . $e->getMessage());
        }
        redirect('students.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    if (!\SmartThesis\Shared\Infrastructure\Security\CsrfManager::validateToken($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('CSRF invalid');
    }
    $studentId = (int)$_POST['delete_id'];
    if ($studentId <= 0) {
        http_response_code(400);
        exit('Invalid student ID');
    }
    execute("UPDATE users SET is_deleted = 1, is_active = 0, deleted_at = CURRENT_TIMESTAMP WHERE id = ? AND role = 'student' AND deleted_at IS NULL", [$studentId]);
    setFlash('success', 'Đã lưu trữ hồ sơ.');
    redirect('students.php');
}

$page_title = 'Quản lý Sinh viên';
include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-5 pb-12 min-w-0 animate-entrance">
    <!-- Header -->
    <header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1">
        <div class="min-w-0">
            <div class="flex items-center gap-1.5 text-xs font-medium text-primary dark:text-blue-400 mb-1">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">verified_user</span>
                <span>Quản trị học vụ · Danh mục sinh viên</span>
            </div>
            <h1 class="text-2xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Hồ sơ sinh viên</h1>
            <p class="text-slate-500 dark:text-slate-400 mt-1 text-sm max-w-2xl mb-0">Quản lý lộ trình học thuật và phân luồng tốt nghiệp.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <button type="button" onclick="openImportModal()" class="px-4 py-2 min-h-[44px] bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 font-medium rounded-lg border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors flex items-center gap-2 text-sm shadow-sm cursor-pointer">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">cloud_upload</span> Nhập Excel
            </button>
            <button type="button" onclick="openAddModal()" class="px-4 py-2 min-h-[44px] bg-primary hover:bg-blue-700 text-white font-medium rounded-lg transition-colors flex items-center gap-2 text-sm shadow-sm cursor-pointer border-0">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">person_add</span> Thêm mới
            </button>
        </div>
    </header>

    <?php if (hasFlash('success')): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl p-4 flex items-center gap-3 shadow-sm">
            <span class="material-symbols-outlined text-emerald-600" aria-hidden="true">check_circle</span>
            <span class="font-medium text-sm"><?= htmlE(getFlash('success')) ?></span>
        </div>
    <?php endif; ?>
    <?php if (hasFlash('danger')): ?>
        <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl p-4 flex items-center gap-3 shadow-sm">
            <span class="material-symbols-outlined text-rose-600" aria-hidden="true">error</span>
            <span class="font-medium text-sm"><?= htmlE(getFlash('danger')) ?></span>
        </div>
    <?php endif; ?>

    <!-- 4-Column Stat Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
        <div class="st-kpi-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 border-l-4 border-l-primary rounded-xl p-4 shadow-sm" data-kpi-card>
            <div class="st-kpi-head flex items-center justify-between mb-2">
                <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Tổng sinh viên</span>
                <span class="st-kpi-icon w-8 h-8 rounded-lg bg-primary/10 text-primary dark:text-blue-400 flex items-center justify-center"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">groups</span></span>
            </div>
            <div class="st-kpi-value text-2xl font-semibold text-slate-900 dark:text-white font-headline tabular-nums" id="stat-all">...</div>
            <p class="st-kpi-sub text-xs text-slate-500 dark:text-slate-400 mt-1 mb-0">Hồ sơ đang hoạt động toàn khoa</p>
        </div>
        <div class="st-kpi-card bg-white dark:bg-slate-900 p-4 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm" data-kpi-card>
            <div class="st-kpi-head flex items-center justify-between mb-2">
                <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Luồng đồ án</span>
                <span class="st-kpi-icon w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 flex items-center justify-center"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">school</span></span>
            </div>
            <div class="st-kpi-value text-2xl font-semibold text-slate-900 dark:text-white font-headline tabular-nums" id="stat-thesis">...</div>
            <p class="st-kpi-sub text-xs text-slate-500 dark:text-slate-400 mt-1 mb-0">Đủ điều kiện làm đồ án tốt nghiệp</p>
        </div>
        <div class="st-kpi-card bg-white dark:bg-slate-900 p-4 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm" data-kpi-card>
            <div class="st-kpi-head flex items-center justify-between mb-2">
                <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Luồng thực tập</span>
                <span class="st-kpi-icon w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">domain</span></span>
            </div>
            <div class="st-kpi-value text-2xl font-semibold text-slate-900 dark:text-white font-headline tabular-nums" id="stat-intern">...</div>
            <p class="st-kpi-sub text-xs text-slate-500 dark:text-slate-400 mt-1 mb-0">Phân luồng thực tập doanh nghiệp</p>
        </div>
        <div class="st-kpi-card bg-white dark:bg-slate-900 p-4 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm" data-kpi-card>
            <div class="st-kpi-head flex items-center justify-between mb-2">
                <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Ngưỡng Điều 3</span>
                <span class="st-kpi-icon w-8 h-8 rounded-lg bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 flex items-center justify-center"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">verified</span></span>
            </div>
            <div class="st-kpi-value text-2xl font-semibold text-slate-900 dark:text-white font-headline tabular-nums">GPA &ge; <?= number_format((float)$MIN_GPA_THESIS, 1) ?></div>
            <p class="st-kpi-sub text-xs text-slate-500 dark:text-slate-400 mt-1 mb-0">Tối thiểu <?= (int)$MIN_CREDITS ?> tín chỉ tích lũy</p>
        </div>
    </div>

    <!-- Toolbar -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-3 rounded-xl shadow-sm flex flex-col lg:flex-row flex-wrap items-center justify-between gap-3 sticky top-[4.75rem] lg:top-[5.25rem] z-20 min-w-0">
        <div class="inline-flex items-center gap-1 p-1 bg-slate-100 dark:bg-slate-800 rounded-lg border border-slate-200/80 dark:border-slate-700 overflow-x-auto no-scrollbar max-w-full">
            <button type="button" onclick="switchTab('all', this)" id="student-tab-all" class="tab-btn border-none bg-white dark:bg-slate-900 px-3.5 py-2 h-9 rounded-md text-primary dark:text-blue-400 shadow-sm text-xs font-semibold transition-colors outline-none whitespace-nowrap cursor-pointer">Toàn bộ</button>
            <button type="button" onclick="switchTab('thesis', this)" id="student-tab-thesis" class="tab-btn border-none bg-transparent px-3.5 py-2 h-9 rounded-md text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors outline-none whitespace-nowrap cursor-pointer">Đồ án</button>
            <button type="button" onclick="switchTab('intern', this)" id="student-tab-intern" class="tab-btn border-none bg-transparent px-3.5 py-2 h-9 rounded-md text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors outline-none whitespace-nowrap cursor-pointer">Thực tập</button>
        </div>
        <div class="relative flex-1 w-full lg:max-w-md group min-w-0">
            <div class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-primary transition-colors pointer-events-none"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">search</span></div>
            <input type="text" id="searchInput" aria-label="Tìm kiếm sinh viên theo tên, MSSV hoặc lớp" placeholder="Tìm tên, MSSV hoặc lớp..." class="w-full pl-10 pr-4 py-2 min-h-[44px] bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg text-sm text-slate-800 dark:text-slate-200 placeholder:text-slate-400 focus:ring-2 focus:ring-blue-500/20 focus:border-primary transition-colors outline-none shadow-sm">
        </div>
    </div>

    <!-- Table -->
    <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden min-h-[450px] flex flex-col min-w-0">
        <div class="table-responsive overflow-x-auto no-scrollbar">
            <table class="w-full min-w-[680px] text-left border-collapse">
                <thead class="bg-slate-50 dark:bg-slate-800/60">
                    <tr class="text-xs font-semibold text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800">
                        <th class="py-3 pl-5 pr-3">Mã số sinh viên</th>
                        <th class="py-3 px-4">Sinh viên</th>
                        <th class="py-3 px-4 text-center">GPA / Tín chỉ</th>
                        <th class="py-3 px-4 text-center">Luồng đào tạo</th>
                        <th class="py-3 pr-5 pl-3 text-right">Tác vụ</th>
                    </tr>
                </thead>
                <tbody id="studentsBody" class="divide-y divide-slate-100 dark:divide-slate-800"></tbody>
            </table>
        </div>
        <div id="paginationContainer" class="px-5 py-3.5 mt-auto border-t border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40 flex flex-wrap justify-between items-center gap-4"></div>
    </div>
</div>

<!-- Import Modal -->
<div id="importModal" class="hidden fixed inset-0 z-[200] bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4 sm:p-6">
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto flex flex-col shadow-md">
        <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 flex justify-between items-center">
            <div>
                <h2 class="text-lg sm:text-xl font-semibold text-slate-900 dark:text-white font-headline">Nhập dữ liệu học vụ</h2>
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mt-0.5" id="importStepText">Bước 1: Tải lên bảng điểm</p>
            </div>
            <button type="button" onclick="closeImportModal()" aria-label="Đóng cửa sổ nhập bảng điểm" class="w-10 h-10 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-500 hover:text-slate-800 dark:hover:text-white hover:bg-slate-50 flex items-center justify-center outline-none cursor-pointer transition-colors"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span></button>
        </div>
        <div class="p-6 flex-1">
            <div id="importStep1" class="space-y-4">
                <div id="dropzone" class="border-2 border-dashed border-slate-200 dark:border-slate-700 rounded-xl p-8 sm:p-10 flex flex-col items-center justify-center transition-colors hover:bg-primary/5 hover:border-primary/30 cursor-pointer relative overflow-hidden">
                    <input type="file" id="excelFileInput" aria-label="Chọn tệp Excel bảng điểm sinh viên" accept=".xlsx,.xls" class="absolute inset-0 opacity-0 cursor-pointer z-10">
                    <div class="w-14 h-14 bg-primary/10 rounded-xl flex items-center justify-center mb-3"><span class="material-symbols-outlined text-3xl text-primary" aria-hidden="true">cloud_upload</span></div>
                    <h3 class="text-base font-semibold text-slate-900 dark:text-white mb-1 text-center">Kéo thả bảng điểm vào đây</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 text-center">Hỗ trợ định dạng .xlsx, .xls</p>
                </div>
            </div>
            <div id="importStep2" class="hidden space-y-4">
                <div class="flex items-center justify-between mb-1"><p class="text-sm font-semibold text-slate-900 dark:text-white">Xem trước sinh viên (10 dòng):</p><button type="button" onclick="resetImport()" class="text-xs font-medium text-rose-600 hover:underline h-9 px-2 cursor-pointer">Chọn lại tệp</button></div>
                <div class="bg-slate-50 dark:bg-slate-800/60 rounded-xl border border-slate-200 dark:border-slate-700 overflow-hidden">
                    <div class="max-h-[300px] overflow-y-auto overflow-x-auto table-responsive">
                        <table class="w-full text-left text-xs font-medium border-collapse">
                            <thead class="bg-slate-100 dark:bg-slate-800 sticky top-0"><tr class="text-slate-500 border-b border-slate-200 dark:border-slate-700"><th class="p-3">MSSV</th><th class="p-3">Họ tên</th><th class="p-3">Lớp</th><th class="p-3">GPA</th></tr></thead>
                            <tbody id="previewBody" class="divide-y divide-slate-200 dark:divide-slate-700"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 flex gap-3">
            <button type="button" onclick="closeImportModal()" class="flex-1 py-2.5 min-h-[44px] rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-medium text-slate-600 dark:text-slate-300 hover:bg-slate-50 cursor-pointer transition-colors">Đóng</button>
            <button type="button" id="btnConfirmImport" onclick="executeImport()" class="hidden flex-[2] py-2.5 min-h-[44px] bg-primary hover:bg-blue-700 text-white rounded-lg font-medium text-sm shadow-sm border-none cursor-pointer transition-colors">Xác nhận đồng bộ</button>
        </div>
        <form id="hiddenImportForm" method="POST" enctype="multipart/form-data" class="hidden"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(\SmartThesis\Shared\Infrastructure\Security\CsrfManager::generateToken(), ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="import_excel" value="1"><input type="file" name="excel_file" id="realFileInput" aria-label="Tệp Excel bảng điểm"></form>
        <form id="hiddenArchiveForm" method="POST" class="hidden"><input type="hidden" name="csrf_token" value="<?= \SmartThesis\Shared\Infrastructure\Security\CsrfManager::generateToken() ?>"><input type="hidden" name="delete_id" id="archiveStudentId"></form>
    </div>
</div>

<!-- Modal Add Single Student -->
<div id="addModal" class="hidden fixed inset-0 z-[200] bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4 sm:p-6" onclick="if (event.target === this) closeAddModal()">
    <div class="bg-white dark:bg-slate-900 rounded-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto shadow-md border border-slate-200 dark:border-slate-800 flex flex-col">
        <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 flex justify-between items-center">
            <div>
                <h2 class="text-lg sm:text-xl font-semibold text-slate-900 dark:text-white font-headline">Thêm sinh viên mới</h2>
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mt-0.5">Tạo hồ sơ đơn lẻ và tự động đánh giá luồng Điều 3</p>
            </div>
            <button type="button" onclick="closeAddModal()" aria-label="Đóng hộp thoại thêm sinh viên" class="w-10 h-10 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-500 hover:text-slate-800 dark:hover:text-white hover:bg-slate-50 flex items-center justify-center outline-none cursor-pointer transition-colors"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span></button>
        </div>
        <form method="POST" class="p-6 space-y-4">
            <?= \SmartThesis\Shared\Infrastructure\Security\CsrfManager::getFieldHtml() ?>
            <input type="hidden" name="add_student" value="1">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="stu-add-username" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">MSSV *</label>
                    <input type="text" id="stu-add-username" name="username" required minlength="3" maxlength="50" pattern="[A-Za-z0-9._-]{3,50}" placeholder="VD: B2100099" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-sm font-mono font-medium text-slate-900 dark:text-white outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary">
                </div>
                <div>
                    <label for="stu-add-fullname" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">Họ và tên *</label>
                    <input type="text" id="stu-add-fullname" name="full_name" required maxlength="100" placeholder="VD: Nguyễn Văn A" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-sm font-medium text-slate-900 dark:text-white outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary">
                </div>
                <div>
                    <label for="stu-add-email" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">Email</label>
                    <input type="email" id="stu-add-email" name="email" maxlength="100" placeholder="sv@student.ctuet.edu.vn" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-sm text-slate-900 dark:text-white outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary">
                </div>
                <div>
                    <label for="stu-add-class" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">Lớp</label>
                    <input type="text" id="stu-add-class" name="class_name" maxlength="50" placeholder="VD: KTPM2021" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-sm font-medium text-slate-900 dark:text-white outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary">
                </div>
                <div class="sm:col-span-2">
                    <label for="stu-add-dept" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">Khoa / Ngành</label>
                    <input type="text" id="stu-add-dept" name="department" maxlength="100" placeholder="VD: Công nghệ Thông tin" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-sm font-medium text-slate-900 dark:text-white outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary">
                </div>
                <div>
                    <label for="stu-add-gpa" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">GPA (0.00–4.00)</label>
                    <input type="number" id="stu-add-gpa" name="gpa" step="0.01" min="0" max="4" placeholder="VD: 3.20" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-sm font-medium text-slate-900 dark:text-white outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary tabular-nums">
                </div>
                <div>
                    <label for="stu-add-credits" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">Tín chỉ tích lũy (0–300)</label>
                    <input type="number" id="stu-add-credits" name="credits_accumulated" min="0" max="300" placeholder="VD: 120" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-sm font-medium text-slate-900 dark:text-white outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary tabular-nums">
                </div>
                <div class="sm:col-span-2">
                    <label for="stu-add-conduct" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">Điểm rèn luyện (0–100)</label>
                    <input type="number" id="stu-add-conduct" name="conduct_points" min="0" max="100" placeholder="VD: 80" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-sm font-medium text-slate-900 dark:text-white outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary tabular-nums">
                </div>
            </div>
            <p class="text-xs font-normal text-slate-600 dark:text-slate-400 bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 rounded-xl p-3.5">Mật khẩu mặc định của tài khoản mới chính là <strong>MSSV</strong> (băm Bcrypt). Sinh viên đủ ngưỡng GPA ≥ 2.80, tín chỉ ≥ <?= (int)$MIN_CREDITS ?> và điểm rèn luyện ≥ 80 sẽ được đánh dấu đủ điều kiện đồ án.</p>
            <div class="flex gap-3 pt-3 border-t border-slate-200 dark:border-slate-800">
                <button type="button" onclick="closeAddModal()" class="flex-1 py-2.5 min-h-[44px] rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-medium text-slate-600 dark:text-slate-300 hover:bg-slate-50 cursor-pointer transition-colors">Hủy</button>
                <button type="submit" class="flex-[2] py-2.5 min-h-[44px] bg-primary hover:bg-blue-700 text-white rounded-lg font-medium text-sm shadow-sm transition-colors border-none cursor-pointer">Tạo hồ sơ sinh viên</button>
            </div>
        </form>
    </div>
</div>

<!-- Drawer -->
<div id="studentOverlay" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-[140] hidden opacity-0 transition-opacity duration-200" onclick="closeStudentDrawer()"></div>
<div id="studentDrawer" class="fixed top-4 bottom-4 inset-x-3 sm:left-auto sm:right-4 w-auto sm:w-full max-w-lg bg-white dark:bg-slate-900 rounded-2xl shadow-md z-[150] translate-x-[110%] transition-transform duration-200 ease-out border border-slate-200 dark:border-slate-800 flex flex-col overflow-hidden">
    <div class="p-5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
        <div><h2 class="text-lg font-semibold text-slate-900 dark:text-white font-headline" id="drawerName">---</h2><p class="text-xs font-mono tabular-nums text-slate-500 dark:text-slate-400 mt-0.5" id="drawerCode">---</p></div>
        <button type="button" onclick="closeStudentDrawer()" aria-label="Đóng chi tiết sinh viên" class="w-10 h-10 rounded-lg border border-slate-200 dark:border-slate-700 flex items-center justify-center text-slate-500 hover:text-slate-800 dark:hover:text-white hover:bg-slate-50 outline-none cursor-pointer transition-colors"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span></button>
    </div>
    <div id="drawerContent" class="flex-1 overflow-y-auto p-5 space-y-5 no-scrollbar"></div>
</div>

<script src="<?= BASE_URL ?>/assets/vendor/xlsx/xlsx.full.min.js"></script>
<script>
    let currentTab = 'all';
    let searchQuery = '';
    let currentPage = 1;

    async function fetchStudents() {
        const body = document.getElementById('studentsBody');
        const pagination = document.getElementById('paginationContainer');
        body.innerHTML = '<tr><td colspan="5" class="py-12 text-center"><div class="w-8 h-8 border-2 border-primary border-t-transparent rounded-full animate-spin inline-block"></div></td></tr>';
        try {
            const url = `${BASE_URL}/admin/students.php?ajax=1&tab=${currentTab}&q=${encodeURIComponent(searchQuery)}&page=${currentPage}`;
            const res = await fetch(url);
            const data = await res.json();
            document.getElementById('stat-all').innerText = data.counts.all;
            document.getElementById('stat-thesis').innerText = data.counts.thesis;
            document.getElementById('stat-intern').innerText = data.counts.intern;
            if (data.students.length === 0) { body.innerHTML = '<tr><td colspan="5" class="py-12 text-center text-slate-400 text-sm">Không có dữ liệu</td></tr>'; pagination.innerHTML = ''; return; }
            body.innerHTML = '';
            data.students.forEach((s) => {
                const row = document.createElement('tr');
                row.className = 'hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors';
                const typeBadge = s.thesis_eligible == 1 ? '<span class="inline-flex px-2.5 py-0.5 rounded-md border bg-blue-50 text-blue-700 border-blue-200 text-xs font-medium">Đồ án</span>' : '<span class="inline-flex px-2.5 py-0.5 rounded-md border bg-emerald-50 text-emerald-700 border-emerald-200 text-xs font-medium">Thực tập</span>';
                const escUsername = escapeHtml(s.username);
                const escFullName = escapeHtml(s.full_name);
                const escEmail = escapeHtml(s.email || '---');
                const escId = String(s.id);
                row.innerHTML = `<td class="py-3.5 pl-5 pr-3 whitespace-nowrap"><span class="text-xs font-mono font-semibold text-slate-700 dark:text-slate-300 tabular-nums">${escUsername}</span></td><td class="py-3.5 px-4"><div class="flex items-center gap-3"><div class="w-9 h-9 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 flex items-center justify-center font-semibold text-xs border border-slate-200 dark:border-slate-700 shrink-0">${escFullName.charAt(0)}</div><div class="min-w-0"><p class="font-semibold text-slate-900 dark:text-white text-sm leading-snug truncate">${escFullName}</p><p class="text-xs text-slate-500 dark:text-slate-400 truncate">${escEmail}</p></div></div></td><td class="py-3.5 px-4 text-center"><div class="inline-flex flex-col"><span class="text-sm font-semibold font-mono text-slate-900 dark:text-white tabular-nums">${s.gpa !== null && s.gpa !== undefined && s.gpa !== '' ? parseFloat(s.gpa).toFixed(2) : 'Chưa có'}</span><span class="text-xs text-slate-500 font-mono tabular-nums">${s.credits_accumulated !== null && s.credits_accumulated !== undefined ? escapeHtml(String(s.credits_accumulated)) + ' TC' : 'Chưa có TC'}</span></div></td><td class="py-3.5 px-4 text-center">${typeBadge}</td><td class="py-3.5 pr-5 pl-3 text-right"><div class="flex items-center justify-end gap-2"><button type="button" onclick="viewStudentDetails(${escId})" aria-label="Xem hồ sơ sinh viên ${escFullName}" title="Xem hồ sơ" class="w-11 h-11 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:text-primary hover:border-primary transition-colors flex items-center justify-center shadow-sm cursor-pointer"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">analytics</span></button><button type="button" onclick="confirmDelete('${escId}')" aria-label="Xóa hồ sơ sinh viên ${escFullName}" title="Xóa hồ sơ" class="w-11 h-11 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:text-rose-600 hover:border-rose-200 transition-colors flex items-center justify-center shadow-sm cursor-pointer"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">delete</span></button></div></td>`;
                body.appendChild(row);
            });
            renderPagination(data.pagination);
        } catch (e) { body.innerHTML = '<tr><td colspan="5" class="py-12 text-center text-rose-600 text-sm font-medium">Lỗi kết nối</td></tr>'; }
    }

    function renderPagination(p) {
        const container = document.getElementById('paginationContainer');
        if (p.total_pages <= 1) { container.innerHTML = ''; return; }
        let html = `<div><p class="text-xs font-medium text-slate-500 dark:text-slate-400 tabular-nums">Trang ${p.current} / ${p.total_pages}</p></div><div class="flex gap-2">`;
        if (p.current > 1) html += `<button type="button" onclick="goToPage(${p.current - 1})" class="px-3.5 py-2 min-h-[2.5rem] rounded-lg font-medium text-xs bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-50 cursor-pointer transition-colors">Trước</button>`;
        html += `<button type="button" class="px-3.5 py-2 min-h-[2.5rem] rounded-lg font-semibold text-xs bg-primary text-white border border-primary tabular-nums">${p.current}</button>`;
        if (p.current < p.total_pages) html += `<button type="button" onclick="goToPage(${p.current + 1})" class="px-3.5 py-2 min-h-[2.5rem] rounded-lg font-medium text-xs bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-50 cursor-pointer transition-colors">Tiếp</button>`;
        html += `</div>`; container.innerHTML = html;
    }

    function goToPage(p) { currentPage = p; fetchStudents(); window.scrollTo({top:0, behavior:'smooth'}); }
    function switchTab(tab, btn) {
        currentTab = tab; currentPage = 1;
        document.querySelectorAll('.tab-btn').forEach(b => {
            b.className = "tab-btn border-none bg-transparent px-3.5 py-2 h-9 rounded-md text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors outline-none whitespace-nowrap cursor-pointer";
        });
        btn.className = "tab-btn border-none bg-white dark:bg-slate-900 px-3.5 py-2 h-9 rounded-md text-primary dark:text-blue-400 shadow-sm text-xs font-semibold transition-colors outline-none whitespace-nowrap cursor-pointer";
        fetchStudents();
    }

    let searchTimer;
    document.getElementById('searchInput').oninput = (e) => {
        clearTimeout(searchTimer);
        searchQuery = e.target.value; currentPage = 1;
        searchTimer = setTimeout(fetchStudents, 400);
    };

    // Excel Logic
    const fileInput = document.getElementById('excelFileInput');
    const realInput = document.getElementById('realFileInput');
    fileInput.onchange = (e) => {
        const file = e.target.files[0]; if (!file) return;
        const reader = new FileReader();
        reader.onload = (ev) => {
            const data = new Uint8Array(ev.target.result);
            const workbook = XLSX.read(data, {type: 'array'});
            const firstSheet = workbook.Sheets[workbook.SheetNames[0]];
            const jsonData = XLSX.utils.sheet_to_json(firstSheet, {header: 1});
            const previewBody = document.getElementById('previewBody');
            previewBody.innerHTML = '';
            jsonData.slice(0, 10).forEach(row => {
                const tr = document.createElement('tr');
                tr.innerHTML = `<td class="p-3">${escapeHtml(String(row[0]||''))}</td><td class="p-3">${escapeHtml(String(row[1]||''))}</td><td class="p-3">${escapeHtml(String(row[2]||''))}</td><td class="p-3 tabular-nums">${escapeHtml(String(row[5]||''))}</td>`;
                previewBody.appendChild(tr);
            });
            document.getElementById('importStep1').classList.add('hidden');
            document.getElementById('importStep2').classList.remove('hidden');
            document.getElementById('btnConfirmImport').classList.remove('hidden');
            document.getElementById('importStepText').innerText = "Bước 2: Kiểm tra sinh viên";
            const dataTransfer = new DataTransfer(); dataTransfer.items.add(file); realInput.files = dataTransfer.files;
        };
        reader.readAsArrayBuffer(file);
    };

    function resetImport() {
        fileInput.value = '';
        document.getElementById('importStep1').classList.remove('hidden');
        document.getElementById('importStep2').classList.add('hidden');
        document.getElementById('btnConfirmImport').classList.add('hidden');
        document.getElementById('importStepText').innerText = "Bước 1: Tải lên bảng điểm";
    }

    function executeImport() {
        Swal.fire({
            title: 'Đồng bộ ngay?', icon: 'question', showCancelButton: true, confirmButtonColor: '#1d4ed8', confirmButtonText: 'Đồng ý', cancelButtonText: 'Hủy',
            customClass: { popup: 'rounded-2xl', confirmButton: 'rounded-lg px-5 py-2.5 text-sm font-medium', cancelButton: 'rounded-lg px-5 py-2.5 text-sm font-medium' }
        }).then((result) => { if (result.isConfirmed) document.getElementById('hiddenImportForm').submit(); });
    }

    function openImportModal() { resetImport(); document.getElementById('importModal').classList.remove('hidden'); }
    function closeImportModal() { document.getElementById('importModal').classList.add('hidden'); }
    function openAddModal() { document.getElementById('addModal').classList.remove('hidden'); }
    function closeAddModal() { document.getElementById('addModal').classList.add('hidden'); }

    async function viewStudentDetails(id) {
        const content = document.getElementById('drawerContent');
        const drawer = document.getElementById('studentDrawer');
        const overlay = document.getElementById('studentOverlay');
        content.innerHTML = `<div class="py-12 text-center"><div class="w-8 h-8 border-2 border-primary border-t-transparent rounded-full animate-spin inline-block"></div></div>`;
        overlay.classList.remove('hidden');
        setTimeout(() => { overlay.classList.add('opacity-100'); drawer.classList.remove('translate-x-[110%]'); }, 10);
        try {
            const res = await fetch(`${BASE_URL}/api/admin/get_student_history.php?id=${id}`);
            const data = await res.json();
            document.getElementById('drawerName').innerText = data.student.full_name;
            document.getElementById('drawerCode').innerText = data.student.username;
            content.innerHTML = `<div class="grid grid-cols-2 gap-3"><div class="p-4 bg-slate-50 dark:bg-slate-800/60 rounded-xl border border-slate-200 dark:border-slate-700 text-center"><p class="text-xs font-medium text-slate-500 mb-1">GPA</p><p class="text-2xl font-semibold font-mono tabular-nums text-slate-900 dark:text-white">${escapeHtml(String(data.student.gpa ?? 'Chưa có'))}</p></div><div class="p-4 bg-slate-50 dark:bg-slate-800/60 rounded-xl border border-slate-200 dark:border-slate-700 text-center"><p class="text-xs font-medium text-slate-500 mb-1">Tín chỉ</p><p class="text-2xl font-semibold font-mono tabular-nums text-slate-900 dark:text-white">${escapeHtml(String(data.student.credits_accumulated ?? 'Chưa có'))}</p></div></div><div class="p-4 bg-blue-50 border border-blue-200 rounded-xl"><h3 class="text-xs font-semibold text-blue-700 mb-2">Lịch sử đăng ký</h3>${data.registration ? `<p class="text-sm font-semibold text-slate-900 mb-1">${escapeHtml(data.registration.topic_title)}</p><p class="text-xs font-medium text-blue-700">${escapeHtml(data.registration.status)}</p>` : '<p class="text-sm text-slate-500">Chưa có đề tài.</p>'}</div>`;
        } catch (e) { content.innerHTML = `<p class="text-rose-600 text-sm font-medium">${escapeHtml(e.message)}</p>`; }
    }

    function closeStudentDrawer() {
        document.getElementById('studentOverlay').classList.add('opacity-0');
        document.getElementById('studentDrawer').classList.add('translate-x-[110%]');
        setTimeout(() => document.getElementById('studentOverlay').classList.add('hidden'), 200);
    }

    function confirmDelete(id) {
        Swal.fire({
            title: 'Xóa hồ sơ?', icon: 'warning', showCancelButton: true, confirmButtonColor: '#dc2626', confirmButtonText: 'Đồng ý', cancelButtonText: 'Hủy',
            customClass: { popup: 'rounded-2xl', confirmButton: 'rounded-lg px-5 py-2.5 text-sm font-medium', cancelButton: 'rounded-lg px-5 py-2.5 text-sm font-medium' }
        }).then((result) => { if (result.isConfirmed) { document.getElementById('archiveStudentId').value = id; document.getElementById('hiddenArchiveForm').submit(); } });
    }

    fetchStudents();
</script>

<style>
    .animate-entrance { animation: entrance 0.18s cubic-bezier(0.22, 1, 0.36, 1) forwards; }
    @keyframes entrance { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
    .no-scrollbar::-webkit-scrollbar { display: none; }
</style>

<?php include '../includes/footer.php'; ?>
