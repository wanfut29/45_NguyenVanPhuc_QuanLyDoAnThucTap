<?php
ob_start();
require_once '../includes/auth.php';
require_once '../config/db.php';
checkRoles(['secretary', 'admin', 'dean']);

// --- AJAX API HANDLER ---
if (isset($_GET['ajax']) && $_GET['ajax'] == '1') {
    ini_set('display_errors', 0);
    while (ob_get_level() > 0) ob_end_clean();
    header('Content-Type: application/json; charset=utf-8');

    try {
        $search = trim($_GET['q'] ?? '');
        $status = $_GET['status'] ?? 'all'; // all, idle, active
        $dept = $_GET['dept'] ?? 'all';
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = 10;
        $offset = ($page - 1) * $limit;

        $filters = ["u.role = 'lecturer'", "u.deleted_at IS NULL"];
        $params = [];

        if ($search) {
            $filters[] = "(u.username LIKE ? OR u.full_name LIKE ? OR u.expertise LIKE ? OR u.department LIKE ?)";
            $s = "%$search%";
            $params = array_merge($params, [$s, $s, $s, $s]);
        }

        if ($dept !== 'all') {
            if ($dept === 'other') {
                $filters[] = "(u.department IS NULL OR u.department = '')";
            } else {
                $filters[] = "u.department = ?";
                $params[] = $dept;
            }
        }

        $where_clause = "WHERE " . implode(" AND ", $filters);

        // Subquery for topic count to filter by status
        $having = "";
        if ($status === 'idle') {
            $having = "HAVING topic_count = 0";
        } elseif ($status === 'active') {
            $having = "HAVING topic_count > 0";
        }

        // Get Lecturers (chọn các trường cần thiết, loại bỏ cột nhạy cảm như password, google_id, vectors)
        $lecturers = fetchAll("
            SELECT u.id, u.username, u.full_name, u.email, u.phone, u.role, u.department, u.academic_rank,
                   u.expertise, u.skills, u.max_students_quota, u.is_active, u.account_status, u.created_at,
                   (SELECT COUNT(*) FROM topics t WHERE t.lecturer_id = u.id AND t.deleted_at IS NULL) as topic_count
            FROM users u
            $where_clause
            $having
            ORDER BY u.department ASC, u.full_name ASC
            LIMIT $limit OFFSET $offset
        ", $params);

        // Total count for pagination (needs adjustment for HAVING)
        $count_sql = "SELECT COUNT(*) as total FROM (SELECT u.id, (SELECT COUNT(*) FROM topics t WHERE t.lecturer_id = u.id AND t.deleted_at IS NULL) as topic_count FROM users u $where_clause $having) as temp";
        $total_records = fetchOne($count_sql, $params)['total'];

        // Get departments list for dropdown
        $depts_raw = fetchAll("SELECT DISTINCT department FROM users WHERE role = 'lecturer' AND deleted_at IS NULL ORDER BY department ASC");
        $departments = array_map(fn($d) => $d['department'] ?: 'Khác', $depts_raw);

        echo json_encode([
            'success' => true,
            'lecturers' => $lecturers,
            'departments' => $departments,
            'pagination' => [
                'current' => $page,
                'total_pages' => ceil($total_records / $limit),
                'total_records' => $total_records
            ]
        ]);
        exit;
    } catch (Throwable $e) {
        error_log("[Admin Lecturers Error] " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Lỗi hệ thống khi tải danh sách giảng viên.']);
        exit;
    }
}

// POST Actions (Import)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['import_excel'])) {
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
    if (!\SmartThesis\Shared\Infrastructure\Security\CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        http_response_code(403);
        exit('CSRF invalid');
    }
    if (isset($_FILES['excel_file']) && $_FILES['excel_file']['error'] == UPLOAD_ERR_OK) {
        require_once '../services/ExcelService.php';
        try {
            $rows = ExcelService::readFromFile($_FILES['excel_file']['tmp_name']);
            $parsedRows = [];
            $usernames = [];
            foreach ($rows as $data) {
                $msgv = trim((string)($data[0] ?? ''));
                if ($msgv === '') {
                    continue;
                }
                $parsedRows[] = [
                    'username'   => $msgv,
                    'full_name'  => trim((string)($data[1] ?? '')),
                    'department' => trim((string)($data[2] ?? '')),
                    'email'      => strtolower(trim((string)($data[3] ?? ''))),
                    'expertise'  => trim((string)($data[4] ?? '')),
                ];
                $usernames[$msgv] = true;
            }

            $count_insert = 0;
            $count_update = 0;
            if (!empty($parsedRows)) {
                $uniqueUsernames = array_keys($usernames);
                $existingByUsername = [];
                foreach (array_chunk($uniqueUsernames, 200) as $chunk) {
                    $placeholders = implode(',', array_fill(0, count($chunk), '?'));
                    $found = fetchAll("SELECT id, username FROM users WHERE role = 'lecturer' AND username IN ({$placeholders})", $chunk);
                    foreach ($found as $row) {
                        $existingByUsername[(string)$row['username']] = (int)$row['id'];
                    }
                }

                $conn->beginTransaction();
                $updateStmt = $conn->prepare("UPDATE users SET full_name = ?, department = ?, email = ?, expertise = ? WHERE id = ? AND role = 'lecturer'");
                $insertStmt = $conn->prepare("INSERT INTO users (username, password, full_name, department, email, role, expertise) VALUES (?, ?, ?, ?, ?, 'lecturer', ?)");

                foreach ($parsedRows as $item) {
                    $msgv = $item['username'];
                    if (isset($existingByUsername[$msgv])) {
                        $updateStmt->execute([
                            $item['full_name'],
                            $item['department'],
                            $item['email'],
                            $item['expertise'],
                            $existingByUsername[$msgv],
                        ]);
                        $count_update++;
                    } else {
                        $default_pass = password_hash($msgv, PASSWORD_DEFAULT);
                        $insertStmt->execute([
                            $msgv,
                            $default_pass,
                            $item['full_name'],
                            $item['department'],
                            $item['email'],
                            $item['expertise'],
                        ]);
                        $existingByUsername[$msgv] = (int)$conn->lastInsertId();
                        $count_insert++;
                    }
                }
                $conn->commit();
            }
            setFlash('success', "Import thành công: $count_insert mới, $count_update cập nhật.");
        } catch (Exception $e) {
            if (isset($conn) && $conn instanceof PDO && $conn->inTransaction()) {
                $conn->rollBack();
            }
            setFlash('danger', 'Lỗi: ' . $e->getMessage());
        }
        redirect('lecturers.php');
    }
}

$page_title = 'Quản lý Giảng viên';
include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-5 pb-12 min-w-0 animate-entrance">
    <!-- Header -->
    <header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1">
        <div class="min-w-0">
            <div class="flex items-center gap-1.5 text-xs font-medium text-primary dark:text-blue-400 mb-1">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">verified_user</span>
                <span>Danh mục học vụ · Đội ngũ giảng viên</span>
            </div>
            <h1 class="text-2xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Hồ sơ giảng viên</h1>
            <p class="text-slate-500 dark:text-slate-400 mt-1 text-sm mb-0">Lọc giảng viên theo trạng thái đề tài và bộ môn quản lý.</p>
        </div>
        <div class="flex items-center gap-3 shrink-0">
            <button type="button" onclick="openImportModal()" class="px-4 py-2 min-h-[44px] bg-primary hover:bg-blue-700 text-white font-medium rounded-lg transition-colors flex items-center gap-2 text-sm shadow-sm cursor-pointer border-0">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">cloud_upload</span> Nhập Excel
            </button>
        </div>
    </header>

    <!-- Unified Toolbar -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-3 rounded-xl shadow-sm flex flex-col xl:flex-row items-stretch xl:items-center justify-between gap-3 sticky top-[4.75rem] lg:top-[5.25rem] z-20">
        <!-- Status Tabs -->
        <div class="inline-flex items-center gap-1 p-1 bg-slate-100 dark:bg-slate-800 rounded-lg border border-slate-200/80 dark:border-slate-700 overflow-x-auto no-scrollbar max-w-full" id="statusTabs">
            <button type="button" onclick="switchStatus('all', this)" class="tab-btn border-none bg-white dark:bg-slate-900 px-3.5 py-2 h-9 rounded-md text-primary dark:text-blue-400 shadow-sm text-xs font-semibold transition-colors outline-none whitespace-nowrap cursor-pointer">
                Toàn bộ
            </button>
            <button type="button" onclick="switchStatus('idle', this)" class="tab-btn border-none bg-transparent px-3.5 py-2 h-9 rounded-md text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors outline-none whitespace-nowrap cursor-pointer">
                Chưa có đề tài
            </button>
            <button type="button" onclick="switchStatus('active', this)" class="tab-btn border-none bg-transparent px-3.5 py-2 h-9 rounded-md text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors outline-none whitespace-nowrap cursor-pointer">
                Đang hướng dẫn
            </button>
        </div>

        <!-- Filter & Search (Right) -->
        <div class="flex flex-wrap items-center gap-3 w-full xl:w-auto flex-1 xl:max-w-2xl">
            <!-- Dept Dropdown -->
            <div class="relative w-full sm:w-48 shrink-0">
                <select id="deptSelect" aria-label="Lọc theo bộ môn" onchange="switchDept(this.value)" class="w-full pl-4 pr-10 py-2 min-h-[44px] bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-sm font-medium text-slate-700 dark:text-slate-200 outline-none appearance-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary transition-colors cursor-pointer">
                    <option value="all">Tất cả bộ môn</option>
                    <!-- Options dynamic -->
                </select>
                <span class="material-symbols-outlined absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none text-[18px]" aria-hidden="true">expand_more</span>
            </div>

            <!-- Search -->
            <div class="relative flex-1 min-w-[200px] group">
                <div class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-primary transition-colors pointer-events-none">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">search</span>
                </div>
                <input type="text" id="searchInput" aria-label="Tìm kiếm giảng viên theo tên hoặc chuyên môn" placeholder="Tìm tên hoặc chuyên môn..." 
                    class="w-full pl-10 pr-4 py-2 min-h-[44px] bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg text-sm font-normal text-slate-800 dark:text-slate-200 placeholder:text-slate-400 focus:ring-2 focus:ring-blue-500/20 focus:border-primary transition-colors outline-none shadow-sm">
            </div>
        </div>
    </div>

    <!-- Table -->
    <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden min-h-[450px] flex flex-col">
        <div class="table-responsive overflow-x-auto">
            <table class="w-full min-w-[680px] text-left border-collapse">
                <thead class="bg-slate-50 dark:bg-slate-800/60">
                    <tr class="text-xs font-semibold text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800">
                        <th class="py-3 pl-5 pr-3">Mã số</th>
                        <th class="py-3 px-4">Giảng viên</th>
                        <th class="py-3 px-4">Bộ môn</th>
                        <th class="py-3 px-4 text-center">Khối lượng</th>
                        <th class="py-3 pr-5 pl-3 text-right">Tác vụ</th>
                    </tr>
                </thead>
                <tbody id="lecturersBody" class="divide-y divide-slate-100 dark:divide-slate-800"></tbody>
            </table>
        </div>
        <div id="paginationContainer" class="px-5 py-3.5 mt-auto border-t border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40 flex flex-wrap justify-between items-center gap-4"></div>
    </div>
</div>

<!-- Modal & Drawer -->
<div id="importModal" class="hidden fixed inset-0 z-[200] bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4 sm:p-6">
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto shadow-md p-5 sm:p-6 flex flex-col">
        <div class="flex justify-between items-center mb-5">
            <div>
                <h2 class="text-lg sm:text-xl font-semibold text-slate-900 dark:text-white">Nhập dữ liệu Excel</h2>
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mt-1" id="importStepText">Bước 1: Tải lên tệp</p>
            </div>
            <button type="button" onclick="closeImportModal()" aria-label="Đóng cửa sổ nhập Excel" class="w-10 h-10 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-500 hover:text-slate-800 dark:hover:text-white hover:bg-slate-50 dark:hover:bg-slate-800 flex items-center justify-center cursor-pointer transition-colors"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span></button>
        </div>
        <div id="importStep1" class="space-y-4">
            <div id="dropzone" class="border-2 border-dashed border-slate-200 dark:border-slate-700 rounded-xl p-8 sm:p-10 flex flex-col items-center justify-center hover:bg-primary/5 hover:border-primary/30 transition-colors cursor-pointer relative overflow-hidden">
                <input type="file" id="excelFileInput" aria-label="Chọn tệp Excel giảng viên" accept=".xlsx,.xls" class="absolute inset-0 opacity-0 cursor-pointer z-10">
                <span class="material-symbols-outlined text-3xl text-primary mb-3" aria-hidden="true">cloud_upload</span>
                <p class="text-sm sm:text-base font-semibold text-slate-900 dark:text-white">Kéo thả tệp vào đây</p>
                <p class="text-xs font-normal text-slate-500 dark:text-slate-400 mt-1">Hỗ trợ tệp .xlsx, .xls</p>
            </div>
        </div>
        <div id="importStep2" class="hidden space-y-4">
            <div class="bg-slate-50 dark:bg-slate-800/60 rounded-xl border border-slate-200 dark:border-slate-700 p-4 max-h-[300px] overflow-y-auto overflow-x-auto table-responsive"><table class="w-full text-xs font-medium"><tbody id="previewBody"></tbody></table></div>
            <button type="button" id="btnConfirmImport" onclick="executeImport()" class="w-full py-2.5 min-h-[44px] bg-primary hover:bg-blue-700 text-white rounded-lg font-medium text-sm shadow-sm border-none cursor-pointer transition-colors">Xác nhận đồng bộ</button>
        </div>
        <form id="hiddenImportForm" method="POST" enctype="multipart/form-data" class="hidden"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(\SmartThesis\Shared\Infrastructure\Security\CsrfManager::generateToken(), ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="import_excel" value="1"><input type="file" name="excel_file" id="realFileInput" aria-label="Tệp Excel giảng viên"></form>
    </div>
</div>

<div id="lecturerOverlay" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-[140] hidden opacity-0 transition-opacity duration-200" onclick="closeLecturerDrawer()"></div>
<div id="lecturerDrawer" class="fixed top-4 bottom-4 inset-x-3 sm:left-auto sm:right-4 w-auto sm:w-full max-w-lg bg-white dark:bg-slate-900 rounded-2xl shadow-md z-[150] translate-x-[110%] transition-transform duration-200 ease-out border border-slate-200 dark:border-slate-800 flex flex-col overflow-hidden">
    <div class="p-5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between"><div><h2 class="text-lg font-semibold text-slate-900 dark:text-white" id="drawerName">---</h2><p id="drawerCode" class="text-xs font-mono tabular-nums text-slate-500 dark:text-slate-400 mt-0.5"></p></div><button type="button" onclick="closeLecturerDrawer()" aria-label="Đóng thông tin giảng viên" class="w-10 h-10 rounded-lg border border-slate-200 dark:border-slate-700 flex items-center justify-center text-slate-500 hover:text-slate-800 dark:hover:text-white hover:bg-slate-50 dark:hover:bg-slate-800 outline-none cursor-pointer transition-colors"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span></button></div>
    <div id="drawerContent" class="flex-1 overflow-y-auto p-5 space-y-5 no-scrollbar"></div>
</div>

<script src="<?= BASE_URL ?>/assets/vendor/xlsx/xlsx.full.min.js"></script>
<script>
    let currentStatus = 'all';
    let currentDept = 'all';
    let searchQuery = '';
    let currentPage = 1;

    async function fetchLecturers() {
        const body = document.getElementById('lecturersBody');
        const pagination = document.getElementById('paginationContainer');
        const deptSelect = document.getElementById('deptSelect');
        body.innerHTML = '<tr><td colspan="5" class="py-24 text-center"><div class="w-12 h-12 border-4 border-primary border-t-transparent rounded-full animate-spin inline-block"></div></td></tr>';

        try {
            const url = `${BASE_URL}/admin/lecturers.php?ajax=1&status=${currentStatus}&dept=${encodeURIComponent(currentDept)}&q=${encodeURIComponent(searchQuery)}&page=${currentPage}`;
            const res = await fetch(url);
            const data = await res.json();

            // Populate Dept Select (once)
            if (deptSelect.options.length === 1) {
                data.departments.forEach(d => {
                    const opt = document.createElement('option');
                    opt.value = d; opt.innerText = d;
                    deptSelect.appendChild(opt);
                });
            }

            if (data.lecturers.length === 0) {
                body.innerHTML = '<tr><td colspan="5" class="py-12 text-center text-slate-400 text-sm">Không tìm thấy giảng viên phù hợp</td></tr>';
                pagination.innerHTML = ''; return;
            }

            body.innerHTML = '';
            data.lecturers.forEach((l) => {
                const row = document.createElement('tr');
                row.className = 'hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors';
                const escUsername = escapeHtml(l.username);
                const escFullName = escapeHtml(l.full_name);
                const escEmail = escapeHtml(l.email || '---');
                const escDept = escapeHtml(l.department || 'Khác');
                row.innerHTML = `
                    <td class="py-3.5 pl-5 pr-3 whitespace-nowrap"><span class="text-xs font-mono font-semibold text-slate-700 dark:text-slate-300 tabular-nums">${escUsername}</span></td>
                    <td class="py-3.5 px-4">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 flex items-center justify-center font-semibold text-xs border border-slate-200 dark:border-slate-700 shrink-0">${escFullName.charAt(0)}</div>
                            <div class="min-w-0"><p class="font-semibold text-slate-900 dark:text-white text-sm leading-snug truncate">${escFullName}</p><p class="text-xs text-slate-500 dark:text-slate-400 truncate">${escEmail}</p></div>
                        </div>
                    </td>
                    <td class="py-3.5 px-4"><span class="inline-flex px-2.5 py-0.5 rounded-md border bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700 text-xs font-medium">${escDept}</span></td>
                    <td class="py-3.5 px-4 text-center"><div class="inline-flex items-baseline gap-1"><span class="text-sm font-semibold font-mono tabular-nums text-slate-900 dark:text-white">${l.topic_count}</span><span class="text-xs text-slate-500 dark:text-slate-400">đề tài</span></div></td>
                    <td class="py-3.5 pr-5 pl-3 text-right">
                        <div class="flex items-center justify-end gap-2">
                            <button type="button" onclick="viewLecturerDetails(${l.id})" aria-label="Xem chi tiết giảng viên ${escFullName}" title="Xem chi tiết" class="w-11 h-11 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:text-primary hover:border-primary transition-colors flex items-center justify-center shadow-sm cursor-pointer"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">analytics</span></button>
                            <a href="?delete_id=${btoa(l.id)}" onclick="return confirm('Xóa hồ sơ?')" aria-label="Xóa hồ sơ giảng viên ${escFullName}" title="Xóa hồ sơ" class="w-11 h-11 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:text-rose-600 hover:border-rose-200 transition-colors flex items-center justify-center shadow-sm"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">delete</span></a>
                        </div>
                    </td>
                `;
                body.appendChild(row);
            });
            renderPagination(data.pagination);
        } catch (e) { body.innerHTML = '<tr><td colspan="5" class="py-12 text-center text-rose-600 text-sm font-medium">Lỗi kết nối hoặc dữ liệu không hợp lệ</td></tr>'; }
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

    function goToPage(p) { currentPage = p; fetchLecturers(); window.scrollTo({top:0, behavior:'smooth'}); }

    function switchStatus(status, btn) {
        currentStatus = status; currentPage = 1;
        document.querySelectorAll('.tab-btn').forEach(b => {
            b.className = "tab-btn border-none bg-transparent px-3.5 py-2 h-9 rounded-md text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors outline-none whitespace-nowrap cursor-pointer";
        });
        btn.className = "tab-btn border-none bg-white dark:bg-slate-900 px-3.5 py-2 h-9 rounded-md text-primary dark:text-blue-400 shadow-sm text-xs font-semibold transition-colors outline-none whitespace-nowrap cursor-pointer";
        fetchLecturers();
    }

    function switchDept(dept) { currentDept = dept; currentPage = 1; fetchLecturers(); }

    let searchTimer;
    document.getElementById('searchInput').oninput = (e) => {
        clearTimeout(searchTimer);
        searchQuery = e.target.value; currentPage = 1;
        searchTimer = setTimeout(fetchLecturers, 400);
    };

    // Excel Logic (Multi-step)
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
                tr.innerHTML = `<td class="p-2">${escapeHtml(String(row[0]||''))}</td><td class="p-2">${escapeHtml(String(row[1]||''))}</td><td class="p-2">${escapeHtml(String(row[2]||''))}</td>`;
                previewBody.appendChild(tr);
            });
            document.getElementById('importStep1').classList.add('hidden');
            document.getElementById('importStep2').classList.remove('hidden');
            const dataTransfer = new DataTransfer(); dataTransfer.items.add(file); realInput.files = dataTransfer.files;
        };
        reader.readAsArrayBuffer(file);
    };

    function executeImport() {
        if (confirm('Bắt đầu đồng bộ dữ liệu vào hệ thống?')) document.getElementById('hiddenImportForm').submit();
    }

    function openImportModal() {
        document.getElementById('importStep1').classList.remove('hidden');
        document.getElementById('importStep2').classList.add('hidden');
        document.getElementById('importModal').classList.remove('hidden');
    }
    function closeImportModal() { document.getElementById('importModal').classList.add('hidden'); }

    async function viewLecturerDetails(id) {
        const content = document.getElementById('drawerContent');
        const drawer = document.getElementById('lecturerDrawer');
        const overlay = document.getElementById('lecturerOverlay');
        content.innerHTML = `<div class="py-24 text-center"><div class="w-12 h-12 border-4 border-primary border-t-transparent rounded-full animate-spin inline-block"></div></div>`;
        overlay.classList.remove('hidden');
        setTimeout(() => { overlay.classList.add('opacity-100'); drawer.classList.remove('translate-x-[110%]'); }, 10);
        try {
            const res = await fetch(`${BASE_URL}/api/admin/get_lecturer_info.php?id=${id}`);
            const data = await res.json();
            document.getElementById('drawerName').innerText = data.lecturer.full_name;
            document.getElementById('drawerCode').innerText = data.lecturer.username;
            content.innerHTML = `
            content.innerHTML = `
                <div class="p-4 bg-slate-900 text-white rounded-xl border border-slate-800"><p class="text-xs font-medium text-slate-400 mb-1.5">Hướng nghiên cứu</p><p class="text-sm leading-relaxed">${escapeHtml(data.lecturer.expertise || '---')}</p></div>
                <div class="grid grid-cols-2 gap-3"><div class="p-4 bg-slate-50 dark:bg-slate-800/60 rounded-xl border border-slate-200 dark:border-slate-700"><p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Bộ môn</p><p class="text-sm font-semibold text-slate-900 dark:text-white">${escapeHtml(data.lecturer.department || '---')}</p></div><div class="p-4 bg-slate-50 dark:bg-slate-800/60 rounded-xl border border-slate-200 dark:border-slate-700"><p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Số đề tài</p><p class="text-2xl font-semibold font-mono tabular-nums text-slate-900 dark:text-white">${data.topics.length}</p></div></div>
                <div class="space-y-3"><h3 class="text-xs font-semibold text-slate-500 dark:text-slate-400 px-1">Đề tài phụ trách</h3>${data.topics.map(t => `<div class="p-4 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl shadow-sm border-l-4 border-l-primary"><p class="text-sm font-semibold text-slate-900 dark:text-white mb-1">${escapeHtml(t.title)}</p><p class="text-xs font-medium text-slate-500 dark:text-slate-400">${escapeHtml(t.type)}</p></div>`).join('') || '<p class="text-sm text-slate-400">Chưa có đề tài.</p>'}</div>
            `;
        } catch (e) { content.innerHTML = `<p class="text-rose-600 text-sm font-medium">${escapeHtml(e.message)}</p>`; }
    }

    function closeLecturerDrawer() {
        document.getElementById('lecturerOverlay').classList.add('opacity-0');
        document.getElementById('lecturerDrawer').classList.add('translate-x-[110%]');
        setTimeout(() => document.getElementById('lecturerOverlay').classList.add('hidden'), 200);
    }

    fetchLecturers();
</script>

<style>
    .animate-entrance { animation: entrance 0.18s cubic-bezier(0.22, 1, 0.36, 1) forwards; }
    @keyframes entrance { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
    .no-scrollbar::-webkit-scrollbar { display: none; }
</style>

<?php include '../includes/footer.php'; ?>
