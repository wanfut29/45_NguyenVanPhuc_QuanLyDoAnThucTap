<?php
require_once '../includes/auth.php';
require_once '../config/db.php';

checkRoles(['secretary', 'admin', 'dean']);
$page_title = 'Trung tâm Quản trị Hành chính';

// --- ACTIONS ---
if (isset($_POST['ajax_action'])) {
    header('Content-Type: application/json');
    if (!\SmartThesis\Shared\Infrastructure\Security\CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Lỗi bảo mật: CSRF token không hợp lệ hoặc đã hết hạn.']);
        exit;
    }
    $id = (int)($_POST['id'] ?? 0);
    $actorId = currentUser();
    $roles = [currentRole()];
    
    if ($_POST['ajax_action'] === 'toggle_soft') {
        $current = $_POST['current_status'] ?? 'pending';
        $result = \SmartThesis\Modules\Defense\Presentation\DefenseBridge::toggleSoftCopyStatus($id, $actorId, $roles, $current);
        if ($result->isSuccess()) {
            echo json_encode(['success' => true, 'new_status' => $result->getData()['final_soft_copy_status']]);
        } else {
            echo json_encode(['success' => false, 'message' => $result->getError()]);
        }
        exit;
    }
    
    if ($_POST['ajax_action'] === 'toggle_hard') {
        $current = (int)($_POST['current_count'] ?? 0);
        $result = \SmartThesis\Modules\Defense\Presentation\DefenseBridge::toggleHardCopyCount($id, $actorId, $roles, $current);
        if ($result->isSuccess()) {
            echo json_encode(['success' => true, 'new_count' => $result->getData()['final_hard_copy_count']]);
        } else {
            echo json_encode(['success' => false, 'message' => $result->getError()]);
        }
        exit;
    }

    if ($_POST['ajax_action'] === 'toggle_post_defense') {
        $result = \SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge::togglePostDefenseStatus(
            $id,
            $actorId,
            $roles,
            $_POST['current_status'] ?? ''
        );
        if ($result->isSuccess()) {
            echo json_encode(['success' => true, 'new_status' => $result->getData()['post_defense_status']]);
        } else {
            echo json_encode(['success' => false, 'message' => $result->getError()]);
        }
        exit;
    }
    
    if ($_POST['ajax_action'] === 'batch_verify_soft') {
        $ids = $_POST['ids'] ?? [];
        $result = \SmartThesis\Modules\Defense\Presentation\DefenseBridge::batchVerifySoftCopy($ids, $actorId, $roles);
        echo json_encode(['success' => $result->isSuccess(), 'verified_count' => $result->getData()['verified_count'] ?? 0]);
        exit;
    }
}

/**
 * Kiểm tra và tự động nâng cấp trạng thái Đủ điều kiện bảo vệ (Legacy Facade Wrapper).
 */
function checkAndElevateEligibility($regId) {
    $actorId = currentUser() > 0 ? currentUser() : 1;
    $roles = function_exists('currentRole') ? [currentRole()] : ['secretary'];
    \SmartThesis\Modules\Defense\Presentation\DefenseBridge::reviewAdministrativeEligibility($regId, $actorId, $roles);
}

// --- GET DATA ---
$view_mode = $_GET['mode'] ?? 'pre_defense'; // pre_defense or post_defense
$filter_class = $_GET['class'] ?? '';
$filter_semester = trim((string)($_GET['semester'] ?? ''));
$search = $_GET['q'] ?? '';

$where = "WHERE t.type IN ('thesis', 'internship') AND r.section_id IS NULL";
if ($view_mode === 'post_defense') {
    $where .= " AND r.eligible_for_defense = 1";
}
$params = [];

if ($filter_class) {
    $where .= " AND u.class_name = ?";
    $params[] = $filter_class;
}
if ($filter_semester !== '') {
    $where .= " AND (CONCAT(rr.semester, '_', REPLACE(rr.academic_year, '-', '_')) = ? OR rr.semester = ? OR CAST(r.round_id AS CHAR) = ?)";
    $params[] = $filter_semester;
    $params[] = $filter_semester;
    $params[] = $filter_semester;
}
if ($search) {
    $where .= " AND (u.full_name LIKE ? OR u.username LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$list = fetchAll("
    SELECT r.*, u.full_name as student_name, u.username as student_code, u.class_name,
           t.title as topic_title,
           (SELECT final_score FROM grades g WHERE g.registration_id = r.id LIMIT 1) as defense_grade
    FROM registrations r
    JOIN users u ON r.student_id = u.id
    JOIN topics t ON r.topic_id = t.id
    LEFT JOIN registration_rounds rr ON r.round_id = rr.id
    $where
    ORDER BY u.class_name ASC, u.username ASC
", $params);

$classes = fetchAll("SELECT DISTINCT class_name FROM users WHERE role = 'student' ORDER BY class_name");
$rounds = fetchAll("SELECT id, semester, academic_year FROM registration_rounds ORDER BY id DESC");

$stats = fetchOne("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN r.final_soft_copy_status = 'verified' THEN 1 ELSE 0 END) as soft_done,
        SUM(CASE WHEN r.final_hard_copy_count >= 2 THEN 1 ELSE 0 END) as hard_done,
        SUM(CASE WHEN r.post_defense_status = 'verified' THEN 1 ELSE 0 END) as post_done
    FROM registrations r
    JOIN users u ON r.student_id = u.id
    JOIN topics t ON r.topic_id = t.id
    LEFT JOIN registration_rounds rr ON r.round_id = rr.id
    $where
", $params);
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">
        
        <!-- Header Section -->
        <header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1">
            <div class="min-w-0">
                <div class="flex items-center gap-2 text-xs font-medium text-primary dark:text-blue-400 mb-1.5">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">domain_verification</span>
                    <span>Điều hành học vụ · Thẩm định hồ sơ nộp</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">
                    Trung tâm quản trị hồ sơ nộp
                </h1>
                <p class="text-slate-500 dark:text-slate-400 font-normal mt-1 text-xs sm:text-sm mb-0">Quản lý và thẩm định hồ sơ nộp bản mềm &amp; bản cứng toàn khoa.</p>
            </div>
            
            <div class="flex items-center gap-3 shrink-0">
                <?php if ($view_mode === 'pre_defense'): ?>
                    <button type="button" onclick="batchVerifySoft()" class="px-4 py-2 min-h-[44px] bg-emerald-600 text-white rounded-lg font-medium text-xs hover:bg-emerald-700 shadow-sm transition-colors flex items-center gap-2 cursor-pointer border-none">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">done_all</span> Duyệt hàng loạt bản mềm
                    </button>
                <?php endif; ?>
            </div>
        </header>

        <!-- Mode Tabs -->
        <div class="flex gap-1 p-1 bg-slate-100 dark:bg-slate-800/80 rounded-xl border border-slate-200 dark:border-slate-700 w-fit max-w-full overflow-x-auto no-scrollbar">
            <a href="?mode=pre_defense" class="px-4 py-2 rounded-lg text-xs font-medium transition-colors whitespace-nowrap <?= $view_mode === 'pre_defense' ? 'bg-white dark:bg-slate-900 shadow-sm text-primary dark:text-blue-400' : 'text-slate-600 hover:text-slate-900 dark:hover:text-white' ?>">
                Xác nhận trước bảo vệ
            </a>
            <a href="?mode=post_defense" class="px-4 py-2 rounded-lg text-xs font-medium transition-colors whitespace-nowrap <?= $view_mode === 'post_defense' ? 'bg-white dark:bg-slate-900 shadow-sm text-primary dark:text-blue-400' : 'text-slate-600 hover:text-slate-900 dark:hover:text-white' ?>">
                Hoàn thiện sau bảo vệ
            </a>
        </div>

        <!-- Quick Stats Grid -->
        <div class="st-kpi-grid">
            <div class="st-kpi-card relative overflow-hidden bg-slate-900 text-white p-5 rounded-xl border border-slate-800 shadow-sm flex flex-col justify-between" data-kpi-card>
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <p class="text-xs font-medium text-slate-400 m-0">Tổng hồ sơ đăng ký</p>
                        <div class="w-9 h-9 rounded-lg bg-white/10 text-blue-300 flex items-center justify-center">
                            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">description</span>
                        </div>
                    </div>
                    <h2 class="text-2xl font-semibold font-headline text-white mt-1 tabular-nums m-0"><?= $stats['total'] ?></h2>
                </div>
            </div>

            <div class="st-kpi-card bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm relative overflow-hidden" data-kpi-card>
                <div class="relative z-10">
                    <div class="flex items-center justify-between mb-2">
                        <p class="text-xs font-medium text-slate-500 m-0">Tỷ lệ duyệt file mềm</p>
                        <div class="w-9 h-9 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">cloud_done</span>
                        </div>
                    </div>
                    <div class="flex items-end gap-2 mt-1">
                        <h2 class="text-2xl font-semibold font-headline text-slate-900 dark:text-white tabular-nums m-0"><?= round(($stats['soft_done'] / max(1, $stats['total'])) * 100) ?>%</h2>
                        <span class="text-xs font-medium text-slate-500 mb-0.5 tabular-nums">(<?= $stats['soft_done'] ?>/<?= $stats['total'] ?>)</span>
                    </div>
                </div>
                <div class="absolute bottom-0 left-0 h-1 bg-emerald-500 transition-all" style="width: <?= ($stats['soft_done'] / max(1, $stats['total'])) * 100 ?>%"></div>
            </div>

            <div class="st-kpi-card bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm relative overflow-hidden" data-kpi-card>
                <div class="relative z-10">
                    <div class="flex items-center justify-between mb-2">
                        <p class="text-xs font-medium text-slate-500 m-0">Tỷ lệ thu bản cứng</p>
                        <div class="w-9 h-9 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">inventory_2</span>
                        </div>
                    </div>
                    <div class="flex items-end gap-2 mt-1">
                        <h2 class="text-2xl font-semibold font-headline text-slate-900 dark:text-white tabular-nums m-0"><?= round(($stats['hard_done'] / max(1, $stats['total'])) * 100) ?>%</h2>
                        <span class="text-xs font-medium text-slate-500 mb-0.5 tabular-nums">(<?= $stats['hard_done'] ?>/<?= $stats['total'] ?>)</span>
                    </div>
                </div>
                <div class="absolute bottom-0 left-0 h-1 bg-amber-500 transition-all" style="width: <?= ($stats['hard_done'] / max(1, $stats['total'])) * 100 ?>%"></div>
            </div>
        </div>

        <!-- Filters Hub -->
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm mb-6 flex flex-wrap items-center gap-3">
            <div class="w-full sm:flex-1 min-w-0 sm:min-w-[260px]">
                <form method="GET" class="relative group m-0">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-primary transition-colors text-[18px]" aria-hidden="true">search</span>
                    <label for="admin-search-q" class="sr-only">Tìm sinh viên hoặc MSSV</label>
                    <input id="admin-search-q" type="text" name="q" value="<?= htmlE($search) ?>" aria-label="Tìm sinh viên hoặc MSSV" placeholder="Tìm sinh viên, MSSV..." class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg text-sm font-medium focus:bg-white focus:border-primary outline-none transition-colors">
                </form>
            </div>
            
            <form method="GET" class="flex flex-wrap items-center gap-2.5 m-0">
                <input type="hidden" name="mode" value="<?= htmlE($view_mode) ?>">
                <input type="hidden" name="q" value="<?= htmlE($search) ?>">
                <label for="admin-filter-class" class="sr-only">Lọc theo lớp</label>
                <select id="admin-filter-class" name="class" aria-label="Lọc theo lớp" onchange="this.form.submit()" class="min-h-[44px] px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-lg text-xs font-medium outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary">
                    <option value="">Tất cả lớp</option>
                    <?php foreach ($classes as $c): ?>
                        <option value="<?= htmlE($c['class_name']) ?>" <?= $filter_class === $c['class_name'] ? 'selected' : '' ?>><?= htmlE($c['class_name']) ?></option>
                    <?php endforeach; ?>
                </select>
                
                <label for="admin-filter-semester" class="sr-only">Lọc theo đợt học kỳ</label>
                <select id="admin-filter-semester" name="semester" aria-label="Lọc theo đợt học kỳ" onchange="this.form.submit()" class="min-h-[44px] px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-lg text-xs font-medium outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary">
                    <option value="">Tất cả đợt / học kỳ</option>
                    <?php
                    $seenSemKeys = [];
                    foreach ($rounds as $rnd):
                        $semVal = $rnd['semester'] . '_' . str_replace('-', '_', (string)$rnd['academic_year']);
                        if (isset($seenSemKeys[$semVal])) continue;
                        $seenSemKeys[$semVal] = true;
                    ?>
                        <option value="<?= htmlE($semVal) ?>" <?= $filter_semester === $semVal ? 'selected' : '' ?>><?= htmlE($rnd['semester']) ?> (<?= htmlE($rnd['academic_year']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        <!-- Management List -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="table-responsive overflow-x-auto">
                <table class="w-full min-w-[680px] text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200">
                        <th class="py-3.5 px-5 w-12">
                            <input type="checkbox" id="selectAll" aria-label="Chọn tất cả hồ sơ sinh viên" class="w-4 h-4 rounded border-slate-300 text-primary focus:ring-primary/20">
                        </th>
                        <th class="py-3.5 px-4 text-xs font-medium text-slate-500">Sinh viên</th>
                        <th class="py-3.5 px-4 text-xs font-medium text-slate-500">Lớp</th>
                        <?php if ($view_mode === 'pre_defense'): ?>
                            <th class="py-3.5 px-4 text-xs font-medium text-slate-500">File mềm (Cloud)</th>
                            <th class="py-3.5 px-4 text-xs font-medium text-slate-500">Bản cứng (2 bản)</th>
                        <?php else: ?>
                            <th class="py-3.5 px-4 text-xs font-medium text-slate-500">Điểm hội đồng</th>
                            <th class="py-3.5 px-4 text-xs font-medium text-slate-500">Bản sửa sau bảo vệ</th>
                        <?php endif; ?>
                        <th class="py-3.5 px-5 text-right text-xs font-medium text-slate-500">Trạng thái</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($list)): ?>
                        <tr>
                            <td colspan="6" class="py-12 text-center">
                                <div class="flex flex-col items-center text-slate-500">
                                    <span class="material-symbols-outlined text-4xl text-slate-300 mb-2" aria-hidden="true">folder_managed</span>
                                    <p class="text-sm font-semibold text-slate-700 mb-0">Không có dữ liệu phù hợp</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($list as $r): 
                            $soft_verified = ($r['final_soft_copy_status'] === 'verified');
                            $hard_done = ($r['final_hard_copy_count'] >= 2);
                        ?>
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3.5 px-5">
                                <input type="checkbox" name="reg_ids[]" value="<?= (int)$r['id'] ?>" aria-label="Chọn hồ sơ sinh viên <?= htmlE($r['student_name']) ?>" class="reg-checkbox w-4 h-4 rounded border-slate-300 text-primary focus:ring-primary/20">
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-lg bg-primary/10 text-primary flex items-center justify-center font-semibold text-xs shrink-0">
                                        <?= htmlE(mb_strtoupper(mb_substr((string)$r['student_name'], 0, 1, 'UTF-8'), 'UTF-8')) ?>
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold text-slate-900 leading-none mb-1"><?= htmlE($r['student_name']) ?></p>
                                        <p class="text-xs font-mono font-normal text-slate-500 tabular-nums mb-0"><?= htmlE($r['student_code']) ?></p>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="text-xs font-medium text-slate-700 bg-slate-100 px-2.5 py-0.5 rounded-md border border-slate-200"><?= htmlE($r['class_name']) ?></span>
                            </td>
                            <?php if ($view_mode === 'pre_defense'): ?>
                                <td class="py-3.5 px-4">
                                    <button type="button" onclick="toggleSoftCopy(<?= (int)$r['id'] ?>, <?= htmlE(json_encode($r['final_soft_copy_status'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>)" 
                                            class="px-3 py-1.5 rounded-lg border font-medium text-xs transition-colors flex items-center gap-1.5 cursor-pointer <?= $soft_verified ? 'bg-emerald-50 text-emerald-700 border-emerald-200 shadow-sm' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' ?>">
                                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true"><?= $soft_verified ? 'task_alt' : 'cloud_upload' ?></span>
                                        <?= $soft_verified ? 'Đã thẩm định' : 'Chờ xác nhận' ?>
                                    </button>
                                </td>
                                <td class="py-3.5 px-4">
                                    <button type="button" onclick="toggleHardCopy(<?= (int)$r['id'] ?>, <?= (int)$r['final_hard_copy_count'] ?>)" 
                                            class="px-3 py-1.5 rounded-lg border font-medium text-xs transition-colors flex items-center gap-1.5 cursor-pointer <?= $hard_done ? 'bg-primary text-white border-primary shadow-sm' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' ?>">
                                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true"><?= $hard_done ? 'inventory_2' : 'inventory' ?></span>
                                        <?= $hard_done ? 'Đã nhận đủ' : 'Chưa nộp' ?>
                                    </button>
                                </td>
                            <?php else: ?>
                                <td class="py-3.5 px-4">
                                    <span class="text-base font-semibold font-mono text-primary tabular-nums"><?= $r['defense_grade'] ?? '---' ?></span>
                                </td>
                                <td class="py-3.5 px-4">
                                    <?php if ($r['post_defense_status'] === 'not_required'): ?>
                                        <?php if (($r['status'] ?? '') !== 'completed' && ($r['grading_status'] ?? '') === 'finalized'): ?>
                                            <button type="button" onclick="togglePostDefense(<?= (int)$r['id'] ?>, 'not_required')"
                                                    class="px-3 py-1.5 min-h-[2.5rem] rounded-lg border border-primary/20 bg-primary/5 text-primary hover:bg-primary hover:text-white font-medium text-xs transition-colors flex items-center gap-1.5 cursor-pointer">
                                                <span class="material-symbols-outlined text-[15px]" aria-hidden="true">edit_note</span> Yêu cầu chỉnh sửa
                                            </button>
                                        <?php else: ?>
                                            <span class="text-xs font-medium text-slate-500">Không yêu cầu</span>
                                        <?php endif; ?>
                                    <?php elseif ($r['post_defense_status'] === 'verified' && ($r['status'] ?? '') === 'completed'): ?>
                                        <span class="px-3 py-1.5 min-h-[2.5rem] rounded-lg border border-primary bg-primary text-white font-medium text-xs inline-flex items-center gap-1.5 shadow-sm">
                                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">verified</span> Đã duyệt &amp; Hoàn tất
                                        </span>
                                    <?php else: ?>
                                        <button type="button" onclick="togglePostDefense(<?= (int)$r['id'] ?>, <?= htmlE(json_encode($r['post_defense_status'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>)" 
                                                class="px-3 py-1.5 min-h-[2.5rem] rounded-lg border font-medium text-xs transition-colors flex items-center gap-1.5 cursor-pointer <?= $r['post_defense_status'] === 'verified' ? 'bg-primary text-white border-primary shadow-sm' : ($r['post_defense_status'] === 'submitted' ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50') ?>">
                                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true"><?= $r['post_defense_status'] === 'verified' ? 'verified' : ($r['post_defense_status'] === 'submitted' ? 'description' : 'pending_actions') ?></span>
                                            <?= $r['post_defense_status'] === 'verified' ? 'Đã duyệt chỉnh sửa' : ($r['post_defense_status'] === 'submitted' ? 'Đã nộp bản sửa' : 'Chờ nộp lại') ?>
                                        </button>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                            <td class="py-3.5 px-5 text-right">
                                <?php if ($view_mode === 'pre_defense'): ?>
                                    <?php if ($soft_verified && $hard_done): ?>
                                        <span class="text-xs font-medium text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-md border border-emerald-200">Hoàn tất</span>
                                    <?php else: ?>
                                        <span class="text-xs font-medium text-slate-600 bg-slate-50 px-2.5 py-0.5 rounded-md border border-slate-200">Đang chờ</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <?php if ($r['post_defense_status'] === 'verified'): ?>
                                        <span class="text-xs font-medium text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-md border border-emerald-200">Đã chốt điểm</span>
                                    <?php else: ?>
                                        <span class="text-xs font-medium text-amber-700 bg-amber-50 px-2.5 py-0.5 rounded-md border border-amber-200">Đang xử lý</span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
            </div>
        </div>
</div>

<script>
const CSRF_TOKEN = <?= json_encode(\SmartThesis\Shared\Infrastructure\Security\CsrfManager::generateToken()) ?>;

document.getElementById('selectAll').addEventListener('change', function() {
    const checkboxes = document.querySelectorAll('.reg-checkbox');
    checkboxes.forEach(cb => cb.checked = this.checked);
});

async function toggleSoftCopy(id, current) {
    const formData = new FormData();
    formData.append('ajax_action', 'toggle_soft');
    formData.append('csrf_token', CSRF_TOKEN);
    formData.append('id', id);
    formData.append('current_status', current);

    try {
        const res = await fetch('', { method: 'POST', body: formData });
        const data = await res.json();
        if (data.success) location.reload();
    } catch (e) {
        showToast('Lỗi kết nối', 'error');
    }
}

async function toggleHardCopy(id, current) {
    const formData = new FormData();
    formData.append('ajax_action', 'toggle_hard');
    formData.append('csrf_token', CSRF_TOKEN);
    formData.append('id', id);
    formData.append('current_count', current);

    try {
        const res = await fetch('', { method: 'POST', body: formData });
        const data = await res.json();
        if (data.success) location.reload();
    } catch (e) {
        showToast('Lỗi kết nối', 'error');
    }
}

async function batchVerifySoft() {
    const selected = Array.from(document.querySelectorAll('.reg-checkbox:checked')).map(cb => cb.value);
    if (selected.length === 0) {
        showToast('Vui lòng chọn ít nhất một hồ sơ', 'info');
        return;
    }

    if (!confirm(`Xác nhận duyệt file mềm cho ${selected.length} sinh viên đã chọn?`)) return;

    const formData = new FormData();
    formData.append('ajax_action', 'batch_verify_soft');
    formData.append('csrf_token', CSRF_TOKEN);
    selected.forEach(id => formData.append('ids[]', id));

    try {
        const res = await fetch('', { method: 'POST', body: formData });
        const data = await res.json();
        if (data.success) {
            showToast(`Đã duyệt ${selected.length} hồ sơ`, 'success');
            setTimeout(() => location.reload(), 1000);
        }
    } catch (e) {
        showToast('Lỗi xử lý hàng loạt', 'error');
    }
}

async function togglePostDefense(id, current) {
    const formData = new FormData();
    formData.append('ajax_action', 'toggle_post_defense');
    formData.append('csrf_token', CSRF_TOKEN);
    formData.append('id', id);
    formData.append('current_status', current);

    try {
        const res = await fetch('', { method: 'POST', body: formData });
        const data = await res.json();
        if (data.success) {
            showToast('Đã cập nhật trạng thái bản sửa!', 'success');
            setTimeout(() => location.reload(), 1000);
        }
    } catch (e) {
        showToast('Lỗi kết nối', 'error');
    }
}

function showToast(msg, type = 'info') {
    // Simple alert if toast container doesn't exist
    alert(msg);
}
</script>

<?php include '../includes/footer.php'; ?>
