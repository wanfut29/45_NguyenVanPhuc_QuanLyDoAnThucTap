<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/AuditService.php';

checkRoles(['dean', 'secretary', 'it_admin', 'admin']);

use SmartThesis\Shared\Infrastructure\Security\CsrfManager;
$page_title = 'Quản lý Đề tài';

// --- AJAX HANDLER (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $csrfToken = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    if (!CsrfManager::validateToken(is_string($csrfToken) ? $csrfToken : null)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Lỗi bảo mật CSRF: Token không hợp lệ hoặc đã hết hạn.']);
        exit;
    }
    try {
        $action = $_POST['action'] ?? '';
        if ($action === 'add') {
            $lecturerId = (int)($_POST['lecturer_id'] ?? 0);
            $createResult = \SmartThesis\Modules\Topics\Presentation\TopicBridge::createTopic([
                'title'       => trim($_POST['title'] ?? ''),
                'description' => trim($_POST['description'] ?? ''),
                'max_slots'   => (int)($_POST['max_slots'] ?? 1),
                'type'        => $_POST['type'] ?? 'thesis',
                'check_duplicate' => false,
            ], $lecturerId);

            if ($createResult->isSuccess()) {
                AuditService::log('ADD_TOPIC', 'topics', $createResult->getData()['id'] ?? null, null, $_POST['title']);
                echo json_encode(['success' => true, 'message' => 'Đã tạo đề tài mới!']);
            } else {
                echo json_encode(['success' => false, 'message' => $createResult->getError()]);
            }
            exit;
        }
        if ($action === 'edit') {
            // RESOLVED-BY-M7.2C (formerly BLOCKED-BY-M7.2B): Delegated to TopicBridge::updateTopic()
            $id = (int)$_POST['id'];
            $updateResult = \SmartThesis\Modules\Topics\Presentation\TopicBridge::updateTopic($id, [
                'title'       => trim($_POST['title'] ?? ''),
                'description' => trim($_POST['description'] ?? ''),
                'max_slots'   => (int)($_POST['max_slots'] ?? 1),
                'type'        => $_POST['type'] ?? 'thesis',
                'lecturer_id' => (int)($_POST['lecturer_id'] ?? 0),
            ]);
            if ($updateResult->isSuccess()) {
                AuditService::log('UPDATE_TOPIC', 'topics', $id, 'manual', 'updated');
                echo json_encode(['success' => true, 'message' => 'Đã cập nhật đề tài!']);
            } else {
                echo json_encode(['success' => false, 'message' => $updateResult->getError()]);
            }
            exit;
        }
        if ($action === 'delete') {
            $id = (int)$_POST['id'];
            $ok = \SmartThesis\Modules\Topics\Presentation\TopicBridge::softDeleteTopic($id, null);
            if ($ok) {
                AuditService::log('DELETE_TOPIC', 'topics', $id, 'active', 'deleted');
                echo json_encode(['success' => true, 'message' => 'Đã xóa đề tài!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Không thể xóa đề tài.']);
            }
            exit;
        }
    } catch (Throwable $e) { 
        error_log("[Admin Topics POST Error] " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống khi cập nhật đề tài.']); 
    }
    exit;
}

// --- AJAX LIST (GET) ---
if (isset($_GET['action']) && $_GET['action'] === 'list') {
    header('Content-Type: application/json');
    try {
        $search = trim($_GET['q'] ?? '');
        $type = $_GET['type'] ?? 'all'; // thesis, internship
        $status = $_GET['status'] ?? 'all';
        $source = $_GET['source'] ?? 'all';
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = 10;
        $offset = ($page - 1) * $limit;

        if ($source === 'enterprise') {
            $where = ["1=1"]; $params = [];
            if ($search) { $where[] = "(et.title LIKE ? OR e.name LIKE ?)"; array_push($params, "%$search%", "%$search%"); }
            if ($status !== 'all') { $where[] = "et.status = ?"; $params[] = $status; }
            // Enterprise topics are always 'internship'
            if ($type === 'thesis') { 
                echo json_encode(['success' => true, 'topics' => [], 'total' => 0, 'total_pages' => 1, 'current_page' => 1]); 
                exit; 
            }
            $sql_where = "WHERE " . implode(' AND ', $where);
            $total = fetchOne("SELECT COUNT(*) as c FROM enterprise_topics et JOIN enterprises e ON et.enterprise_id = e.id $sql_where", $params)['c'] ?? 0;
            $topics = fetchAll("SELECT et.id, et.title, et.description, et.status, 'internship' as type, 'enterprise' as source, e.name as owner_name, 'approved' as approval_status, et.created_at FROM enterprise_topics et JOIN enterprises e ON et.enterprise_id = e.id $sql_where ORDER BY et.created_at DESC LIMIT $limit OFFSET $offset", $params);
        } else {
            $where = ["t.deleted_at IS NULL"]; $params = [];
            if ($search) { $where[] = "(t.title LIKE ? OR u.full_name LIKE ?)"; array_push($params, "%$search%", "%$search%"); }
            if ($type !== 'all') { $where[] = "t.type = ?"; $params[] = $type; }
            if ($status !== 'all') { $where[] = "t.status = ?"; $params[] = $status; }
            if ($source !== 'all') { $where[] = "t.source = ?"; $params[] = $source; }
            $sql_where = "WHERE " . implode(' AND ', $where);
            $total = fetchOne("SELECT COUNT(*) as c FROM topics t LEFT JOIN users u ON t.lecturer_id = u.id $sql_where", $params)['c'] ?? 0;
            $topics = fetchAll("SELECT t.*, u.full_name as owner_name FROM topics t LEFT JOIN users u ON t.lecturer_id = u.id $sql_where ORDER BY t.created_at DESC LIMIT $limit OFFSET $offset", $params);
        }
        echo json_encode(['success' => true, 'topics' => $topics, 'total' => $total, 'total_pages' => max(1, ceil($total / $limit)), 'current_page' => $page]);
    } catch (Throwable $e) { 
        error_log("[Admin Topics GET Error] " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống khi tải danh sách đề tài.']); 
    }
    exit;
}

// Stats
$stats_int = fetchOne("SELECT COUNT(*) as total, SUM(CASE WHEN type = 'thesis' THEN 1 ELSE 0 END) as thesis_count, SUM(CASE WHEN source = 'student' THEN 1 ELSE 0 END) as student_count FROM topics WHERE deleted_at IS NULL");
$stats_ent = fetchOne("SELECT COUNT(*) as total FROM enterprise_topics");
$lecturers = fetchAll("SELECT id, full_name FROM users WHERE role = 'lecturer' AND deleted_at IS NULL ORDER BY full_name");

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-5 pb-12 min-w-0 animate-entrance">
    <!-- Header -->
    <header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1">
        <div class="min-w-0">
            <div class="flex items-center gap-1.5 text-xs font-medium text-primary dark:text-blue-400 mb-1">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">database</span>
                <span>Quản trị học vụ · Ngân hàng đề tài</span>
            </div>
            <h1 class="text-2xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Quản lý đề tài</h1>
            <p class="text-slate-500 dark:text-slate-400 mt-1 text-sm mb-0">Lưu trữ và điều phối đề tài khóa luận và thực tập toàn khoa.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <button type="button" onclick="exportTopics()" class="px-4 py-2 min-h-[44px] bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 font-medium rounded-lg border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors flex items-center gap-2 text-sm shadow-sm cursor-pointer">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">download</span> Xuất Excel
            </button>
            <button type="button" onclick="openAddModal()" class="px-4 py-2 min-h-[44px] bg-primary hover:bg-blue-700 text-white font-medium rounded-lg transition-colors flex items-center gap-2 text-sm shadow-sm cursor-pointer border-0">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span> Thêm mới
            </button>
        </div>
    </header>

    <!-- Stat Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
        <div class="st-kpi-card bg-white dark:bg-slate-900 p-4 rounded-xl border border-slate-200 dark:border-slate-800 border-l-4 border-l-primary shadow-sm flex items-center gap-3.5" data-kpi-card>
            <div class="w-10 h-10 rounded-lg bg-primary/10 text-primary dark:text-blue-400 flex items-center justify-center shrink-0"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">database</span></div>
            <div><p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-0.5">Tổng đề tài</p><p class="text-2xl font-semibold text-slate-900 dark:text-white font-headline tabular-nums"><?= (int)$stats_int['total'] + (int)$stats_ent['total'] ?></p></div>
        </div>
        <div class="st-kpi-card bg-white dark:bg-slate-900 p-4 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex items-center gap-3.5" data-kpi-card>
            <div class="w-10 h-10 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 flex items-center justify-center shrink-0"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">school</span></div>
            <div><p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-0.5">Khóa luận</p><p class="text-2xl font-semibold text-slate-900 dark:text-white font-headline tabular-nums"><?= (int)$stats_int['thesis_count'] ?></p></div>
        </div>
        <div class="st-kpi-card bg-white dark:bg-slate-900 p-4 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex items-center gap-3.5" data-kpi-card>
            <div class="w-10 h-10 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">apartment</span></div>
            <div><p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-0.5">Doanh nghiệp</p><p class="text-2xl font-semibold text-slate-900 dark:text-white font-headline tabular-nums"><?= (int)$stats_ent['total'] ?></p></div>
        </div>
        <div class="st-kpi-card bg-white dark:bg-slate-900 p-4 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex items-center gap-3.5" data-kpi-card>
            <div class="w-10 h-10 rounded-lg bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">person_add</span></div>
            <div><p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-0.5">SV đề xuất</p><p class="text-2xl font-semibold text-slate-900 dark:text-white font-headline tabular-nums"><?= (int)$stats_int['student_count'] ?></p></div>
        </div>
    </div>

    <!-- Toolbar -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-3 rounded-xl shadow-sm flex flex-wrap items-center justify-between gap-3 sticky top-[4.75rem] lg:top-[5.25rem] z-20 min-w-0">
        <!-- Type Tabs (Main Filter) -->
        <div class="inline-flex items-center gap-1 p-1 bg-slate-100 dark:bg-slate-800 rounded-lg border border-slate-200/80 dark:border-slate-700 overflow-x-auto no-scrollbar max-w-full min-w-0" id="typeTabs">
            <button type="button" onclick="switchType('all', this)" class="tab-btn border-none bg-white dark:bg-slate-900 px-3.5 py-2 h-9 rounded-md text-primary dark:text-blue-400 shadow-sm text-xs font-semibold transition-colors outline-none whitespace-nowrap cursor-pointer">
                Toàn bộ
            </button>
            <button type="button" onclick="switchType('thesis', this)" class="tab-btn border-none bg-transparent px-3.5 py-2 h-9 rounded-md text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors outline-none whitespace-nowrap cursor-pointer">
                Khóa luận tốt nghiệp
            </button>
            <button type="button" onclick="switchType('internship', this)" class="tab-btn border-none bg-transparent px-3.5 py-2 h-9 rounded-md text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors outline-none whitespace-nowrap cursor-pointer">
                Thực tập cơ sở/TN
            </button>
        </div>

        <!-- Secondary Filters (Source & Search) -->
        <div class="flex flex-wrap items-center gap-3 w-full xl:w-auto flex-1 xl:max-w-2xl">
            <!-- Source Filter -->
            <div class="relative w-full sm:w-44 shrink-0">
                <label for="sourceSelect" class="sr-only">Lọc theo nguồn đề tài</label>
                <select id="sourceSelect" aria-label="Lọc theo nguồn đề tài" onchange="switchSource(this.value)" class="w-full pl-4 pr-10 py-2 min-h-[44px] bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-sm font-medium text-slate-700 dark:text-slate-200 outline-none appearance-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary transition-colors cursor-pointer">
                    <option value="all">Tất cả nguồn</option>
                    <option value="lecturer">Giảng viên</option>
                    <option value="student">Sinh viên</option>
                    <option value="enterprise">Doanh nghiệp</option>
                </select>
                <span class="material-symbols-outlined absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none text-[18px]" aria-hidden="true">expand_more</span>
            </div>

            <!-- Search Bar -->
            <div class="relative flex-1 min-w-[200px] group">
                <div class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-primary transition-colors pointer-events-none">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">search</span>
                </div>
                <label for="searchInput" class="sr-only">Tìm tiêu đề hoặc giảng viên</label>
                <input type="text" id="searchInput" aria-label="Tìm tiêu đề hoặc giảng viên" placeholder="Tìm tiêu đề, giảng viên..." 
                    class="w-full pl-10 pr-4 py-2 min-h-[44px] bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg text-sm font-normal text-slate-800 dark:text-slate-200 placeholder:text-slate-400 focus:ring-2 focus:ring-blue-500/20 focus:border-primary transition-colors outline-none shadow-sm">
            </div>
        </div>
    </div>

    <!-- Topics Table -->
    <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden min-h-[450px] flex flex-col">
        <div class="table-responsive overflow-x-auto">
            <table class="w-full min-w-[680px] text-left border-collapse">
                <thead class="bg-slate-50 dark:bg-slate-800/60">
                    <tr class="text-xs font-semibold text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800">
                        <th class="py-3 pl-5 pr-3">Đề tài</th>
                        <th class="py-3 px-4">Người hướng dẫn</th>
                        <th class="py-3 px-4 text-center">Trạng thái</th>
                        <th class="py-3 px-4 text-center">Chỉ tiêu</th>
                        <th class="py-3 pr-5 pl-3 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody id="topicsTableBody" class="divide-y divide-slate-100 dark:divide-slate-800">
                    <!-- Data -->
                </tbody>
            </table>
        </div>
        <div class="px-5 py-3.5 mt-auto border-t border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40 flex flex-wrap justify-between items-center gap-4">
            <p id="pageInfo" class="text-xs font-medium text-slate-500 dark:text-slate-400 tabular-nums">Trang 1 / 1</p>
            <div id="pageControls" class="flex gap-2"></div>
        </div>
    </div>
</div>

<!-- Modal -->
<div id="topicModal" class="hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4 sm:p-6">
    <form id="topicForm" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl w-full max-w-2xl overflow-hidden flex flex-col shadow-md">
            <?= CsrfManager::getFieldHtml() ?>
        <input type="hidden" name="action" id="modalAction" value="add">
        <input type="hidden" name="id" id="topicId">
        <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 flex justify-between items-center">
            <h2 class="text-lg font-semibold text-slate-900 dark:text-white font-headline" id="modalTitle">Thêm đề tài</h2>
            <button type="button" onclick="closeModal()" aria-label="Đóng hộp thoại đề tài" class="w-10 h-10 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-500 hover:text-slate-800 dark:hover:text-white hover:bg-slate-50 dark:hover:bg-slate-800 flex items-center justify-center outline-none cursor-pointer transition-colors"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span></button>
        </div>
        <div class="p-6 space-y-4 max-h-[65vh] overflow-y-auto no-scrollbar">
            <div><label for="topicTitle" class="text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5 block">Tiêu đề đề tài</label><input type="text" name="title" id="topicTitle" required class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 text-sm font-medium text-slate-900 dark:text-white outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary focus:bg-white transition-colors"></div>
            <div><label for="topicDesc" class="text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5 block">Mô tả nội dung</label><textarea name="description" id="topicDesc" rows="4" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 text-sm text-slate-900 dark:text-white outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary focus:bg-white transition-colors resize-none"></textarea></div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div><label for="topicType" class="text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5 block">Loại đề tài</label><select name="type" id="topicType" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 text-sm font-medium text-slate-900 dark:text-white outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary"><option value="thesis">Khóa luận</option><option value="internship">Thực tập</option></select></div>
                <div><label for="topicSlots" class="text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5 block">Chỉ tiêu sinh viên</label><input type="number" name="max_slots" id="topicSlots" min="1" max="10" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 text-sm font-medium text-slate-900 dark:text-white outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary tabular-nums"></div>
            </div>
            <div><label for="topicLecturer" class="text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5 block">Giảng viên phụ trách</label><select name="lecturer_id" id="topicLecturer" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 text-sm font-medium text-slate-900 dark:text-white outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary"><?php foreach ($lecturers as $l): ?><option value="<?= $l['id'] ?>"><?= htmlE($l['full_name']) ?></option><?php endforeach; ?></select></div>
        </div>
        <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 flex gap-3">
            <button type="button" onclick="closeModal()" class="flex-1 min-h-[44px] py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-medium text-slate-600 dark:text-slate-300 hover:bg-slate-50 cursor-pointer transition-colors">Hủy bỏ</button>
            <button type="submit" class="flex-[2] min-h-[44px] py-2.5 bg-primary hover:bg-blue-700 text-white rounded-lg font-medium text-sm shadow-sm border-none cursor-pointer transition-colors">Lưu đề tài</button>
        </div>
    </form>
</div>

<script>
let currentPage = 1, currentSource = 'all', currentType = 'all', debounceTimer = null;

document.addEventListener('DOMContentLoaded', () => {
    loadTopics(1);
    document.getElementById('searchInput').oninput = () => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => loadTopics(1), 400);
    };
    document.getElementById('topicForm').onsubmit = submitForm;
});

function loadTopics(page = 1) {
    currentPage = page;
    const q = document.getElementById('searchInput').value;
    const tbody = document.getElementById('topicsTableBody');
    tbody.innerHTML = '<tr><td colspan="5" class="py-12 text-center"><div class="w-8 h-8 border-2 border-primary border-t-transparent rounded-full animate-spin inline-block"></div></td></tr>';

    fetch(`topics.php?action=list&page=${page}&q=${encodeURIComponent(q)}&type=${currentType}&status=all&source=${currentSource}`)
        .then(r => r.json()).then(data => {
            if (!data.success) return;
            renderTable(data.topics);
            document.getElementById('pageInfo').innerText = `Trang ${data.current_page} / ${data.total_pages}`;
            renderPagination(data.current_page, data.total_pages);
        });
}

function renderTable(topics) {
    const tbody = document.getElementById('topicsTableBody');
    if (!topics.length) { tbody.innerHTML = '<tr><td colspan="5" class="py-12 text-center text-slate-400 text-sm">Không có dữ liệu đề tài</td></tr>'; return; }
    const sourceLabels = { lecturer: 'Giảng viên', student: 'SV đề xuất', enterprise: 'Doanh nghiệp' };
    const typeLabels = { thesis: 'Khóa luận', internship: 'Thực tập' };
    const statusLabels = { open: 'Đang mở', closed: 'Đã đóng' };
    
    tbody.innerHTML = topics.map((t) => {
        const srcText = sourceLabels[t.source] || t.source;
        const typeText = typeLabels[t.type] || t.type;
        const stText = statusLabels[t.status] || t.status;
        return `
        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors">
            <td class="py-3.5 pl-5 pr-3">
                <p class="font-semibold text-slate-900 dark:text-white text-sm leading-snug mb-1">${escapeHtml(t.title)}</p>
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-xs font-medium rounded-md border border-slate-200 dark:border-slate-700 shrink-0">${escapeHtml(srcText)}</span>
                    <p class="text-xs text-slate-500 dark:text-slate-400 line-clamp-1">${escapeHtml(t.description || 'Không có mô tả chi tiết')}</p>
                </div>
            </td>
            <td class="py-3.5 px-4">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 flex items-center justify-center font-semibold text-xs border border-slate-200 dark:border-slate-700 shrink-0">${escapeHtml((t.owner_name||'?').charAt(0))}</div>
                    <span class="text-sm font-medium text-slate-700 dark:text-slate-200">${escapeHtml(t.owner_name)}</span>
                </div>
            </td>
            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                <div class="flex flex-col items-center gap-1">
                    <span class="inline-flex px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-medium border border-slate-200 dark:border-slate-700">${escapeHtml(typeText)}</span>
                    <span class="inline-flex px-2 py-0.5 rounded-md ${t.status==='open'?'bg-emerald-50 text-emerald-700 border-emerald-200':'bg-rose-50 text-rose-700 border-rose-200'} text-xs font-medium border">${escapeHtml(stText)}</span>
                </div>
            </td>
            <td class="py-3.5 px-4 text-center">
                <div class="inline-flex items-baseline gap-1"><span class="text-sm font-semibold font-mono text-slate-900 dark:text-white tabular-nums">${t.max_slots}</span><span class="text-xs text-slate-500">SV</span></div>
            </td>
            <td class="py-3.5 pr-5 pl-3 text-right">
                <div class="flex items-center justify-end gap-2">
                    <button type="button" onclick='viewDetails(${JSON.stringify(t).replace(/'/g, "&apos;").replace(/"/g, "&quot;")})' aria-label="Xem chi tiết đề tài: ${escapeHtml(t.title)}" title="Xem chi tiết đề tài" class="min-w-[44px] min-h-[44px] lg:w-9 lg:h-9 lg:min-w-0 lg:min-h-0 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:text-primary hover:border-primary transition-colors flex items-center justify-center shadow-sm cursor-pointer"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">visibility</span></button>
                    ${t.source!=='enterprise' ? `<button type="button" onclick='openEditModal(${JSON.stringify(t).replace(/'/g, "&apos;").replace(/"/g, "&quot;")})' aria-label="Chỉnh sửa đề tài: ${escapeHtml(t.title)}" title="Chỉnh sửa đề tài" class="min-w-[44px] min-h-[44px] lg:w-9 lg:h-9 lg:min-w-0 lg:min-h-0 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:text-amber-600 transition-colors flex items-center justify-center shadow-sm cursor-pointer"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">edit</span></button>` : ''}
                </div>
            </td>
        </tr>
    `}).join('');
}

function renderPagination(cur, total) {
    let html = '';
    if (cur > 1) html += `<button type="button" onclick="loadTopics(${cur-1})" class="px-3.5 py-2 min-h-[2.5rem] rounded-lg font-medium text-xs bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-50 cursor-pointer transition-colors">Trước</button>`;
    html += `<button type="button" class="px-3.5 py-2 min-h-[2.5rem] rounded-lg font-semibold text-xs bg-primary text-white border border-primary tabular-nums">${cur}</button>`;
    if (cur < total) html += `<button type="button" onclick="loadTopics(${cur+1})" class="px-3.5 py-2 min-h-[2.5rem] rounded-lg font-medium text-xs bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-50 cursor-pointer transition-colors">Tiếp</button>`;
    document.getElementById('pageControls').innerHTML = html;
}

function switchType(type, btn) {
    currentType = type; currentPage = 1;
    document.querySelectorAll('.tab-btn').forEach(b => {
        b.className = "tab-btn border-none bg-transparent px-3.5 py-2 h-9 rounded-md text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors outline-none whitespace-nowrap cursor-pointer";
    });
    btn.className = "tab-btn border-none bg-white dark:bg-slate-900 px-3.5 py-2 h-9 rounded-md text-primary dark:text-blue-400 shadow-sm text-xs font-semibold transition-colors outline-none whitespace-nowrap cursor-pointer";
    loadTopics(1);
}

function switchSource(source) { currentSource = source; currentPage = 1; loadTopics(1); }

function openAddModal() {
    document.getElementById('topicId').value = ''; document.getElementById('topicTitle').value = ''; document.getElementById('topicDesc').value = '';
    document.getElementById('modalAction').value = 'add'; document.getElementById('modalTitle').innerText = 'Thêm đề tài';
    document.getElementById('topicModal').classList.remove('hidden');
}

function openEditModal(t) {
    document.getElementById('topicId').value = t.id; document.getElementById('topicTitle').value = t.title; document.getElementById('topicDesc').value = t.description;
    document.getElementById('topicType').value = t.type; document.getElementById('topicSlots').value = t.max_slots; document.getElementById('topicLecturer').value = t.lecturer_id;
    document.getElementById('modalAction').value = 'edit'; document.getElementById('modalTitle').innerText = 'Hiệu chỉnh đề tài';
    document.getElementById('topicModal').classList.remove('hidden');
}

function closeModal() { document.getElementById('topicModal').classList.add('hidden'); }

function submitForm(e) {
    e.preventDefault();
    fetch('topics.php', { method: 'POST', body: new FormData(this) })
        .then(r => r.json()).then(data => {
            closeModal();
            if (data.success) { Toast.fire({ icon: 'success', title: data.message }); loadTopics(currentPage); }
            else Toast.fire({ icon: 'error', title: data.message });
        });
}

function viewDetails(t) {
    Swal.fire({
        title: `<div class="text-left font-semibold text-lg font-headline text-slate-900">${escapeHtml(t.title)}</div>`,
        html: `<div class="text-left py-2 space-y-3"><div class="bg-slate-50 p-4 rounded-xl border border-slate-200"><p class="text-xs font-medium text-slate-500 mb-1.5">Mô tả nội dung</p><p class="text-sm leading-relaxed text-slate-700">${escapeHtml(t.description || 'Không có mô tả')}</p></div><div class="grid grid-cols-2 gap-3"><div class="p-3.5 bg-slate-50 rounded-xl border border-slate-200"><p class="text-xs font-medium text-slate-500 mb-0.5">Người hướng dẫn</p><p class="text-sm font-semibold text-slate-900">${escapeHtml(t.owner_name)}</p></div><div class="p-3.5 bg-slate-50 rounded-xl border border-slate-200"><p class="text-xs font-medium text-slate-500 mb-0.5">Nguồn</p><p class="text-sm font-semibold text-slate-900">${escapeHtml(t.source)}</p></div></div></div>`,
        confirmButtonText: 'Đóng', confirmButtonColor: '#1d4ed8', customClass: { popup: 'rounded-2xl', confirmButton: 'rounded-lg px-6 py-2.5 text-sm font-medium' }
    });
}

function exportTopics() { window.location.href = `export_topics.php?q=${encodeURIComponent(document.getElementById('searchInput').value)}&type=${currentType}&status=all&source=${currentSource}`; }
</script>

<style>
    .animate-entrance { animation: entrance 0.18s cubic-bezier(0.22, 1, 0.36, 1) forwards; }
    @keyframes entrance { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
    .no-scrollbar::-webkit-scrollbar { display: none; }
</style>

<?php include '../includes/footer.php'; ?>
