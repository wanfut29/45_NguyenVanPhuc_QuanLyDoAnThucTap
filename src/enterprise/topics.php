<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../classes/CsrfManager.php';
require_once '../controllers/EnterpriseTopicController.php';

checkRole(['enterprise']);

require_once __DIR__ . '/../services/EnterpriseResourceAuthorization.php';
$enterpriseContext = EnterpriseResourceAuthorization::context($conn);
$enterpriseId = $enterpriseContext->enterpriseId;
$page_title = 'Quản lý Đề tài';

$topics = fetchAll("
    SELECT et.*, 
           (SELECT COUNT(*) FROM topic_applications WHERE topic_id = et.id) as applicant_count
    FROM enterprise_topics et 
    WHERE et.enterprise_id = ? 
    ORDER BY et.created_at DESC
", [$enterpriseId]);

$slotRows = fetchAll("SELECT setting_key, setting_value FROM system_settings WHERE setting_key LIKE 'ent_topic_max_slots_%'");
$slotMap = [];
foreach ($slotRows as $sr) {
    $slotMap[(string)$sr['setting_key']] = (int)$sr['setting_value'];
}
foreach ($topics as &$tRow) {
    $slotKey = 'ent_topic_max_slots_' . (int)$tRow['id'];
    $tRow['max_slots'] = (isset($slotMap[$slotKey]) && $slotMap[$slotKey] >= 1 && $slotMap[$slotKey] <= 20)
        ? $slotMap[$slotKey]
        : 2;
}
unset($tRow);
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<?php
$deadline = fetchOne("SELECT setting_value FROM system_settings WHERE setting_key = 'deadline_b2b_proposal'")['setting_value'] ?? '2026-12-31';
$is_expired = time() > strtotime($deadline);

$totalTopicsCount = count($topics);
$activeTopicsCount = 0;
$totalSlotsCount = 0;
$totalApplicantsCount = 0;
foreach ($topics as $tpRow) {
    if (($tpRow['status'] ?? '') === 'active') {
        $activeTopicsCount++;
    }
    $totalSlotsCount += (int)($tpRow['max_slots'] ?? 2);
    $totalApplicantsCount += (int)($tpRow['applicant_count'] ?? 0);
}
?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">
    <header class="flex flex-col md:items-end justify-between gap-4 pt-1 md:flex-row">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-medium text-blue-700 dark:text-blue-400 mb-1.5">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">campaign</span>
                <span>Đề tài thực tập và tuyển dụng B2B</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold font-headline tracking-tight text-slate-900 dark:text-white m-0">Quản lý đề tài thực tập và tuyển dụng</h1>
            <p class="text-slate-600 dark:text-slate-400 text-xs sm:text-sm font-normal mt-1 mb-0">Đăng tuyển và quản lý các đề tài thực tập, dự án hợp tác doanh nghiệp của đơn vị.</p>
            <?php if ($is_expired): ?>
                <p class="text-rose-700 dark:text-rose-400 text-xs font-medium mt-3 flex items-center gap-2 bg-rose-50 dark:bg-rose-950/40 px-3.5 py-2 rounded-lg border border-rose-200 dark:border-rose-800 w-fit">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">lock_clock</span>
                    Hệ thống đã đóng cổng đăng ký đề tài (Hạn chót: <span class="font-mono tabular-nums"><?= date('d/m/Y', strtotime($deadline)) ?></span>)
                </p>
            <?php endif; ?>
        </div>
        <?php if (!$is_expired): ?>
            <button type="button" onclick="openCreateModal()" class="min-h-[2.5rem] px-4 py-2 bg-blue-700 hover:bg-blue-600 text-white rounded-lg font-medium text-xs flex items-center gap-2 transition-colors shadow-sm border border-blue-700 cursor-pointer shrink-0">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span> Đăng đề tài mới
            </button>
        <?php endif; ?>
    </header>

    <div class="st-kpi-grid st-kpi-grid-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="st-kpi-card bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Tổng đề tài</span>
                <span class="st-kpi-icon bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400">
                    <span class="material-symbols-outlined" aria-hidden="true">inventory_2</span>
                </span>
            </div>
            <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= (int)$totalTopicsCount ?></div>
            <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Đề tài doanh nghiệp đã khởi tạo</p>
        </div>

        <div class="st-kpi-card bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Đang mở tuyển</span>
                <span class="st-kpi-icon bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400">
                    <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
                </span>
            </div>
            <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= (int)$activeTopicsCount ?></div>
            <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Đề tài đang nhận hồ sơ sinh viên</p>
        </div>

        <div class="st-kpi-card bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Tổng chỉ tiêu</span>
                <span class="st-kpi-icon bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400">
                    <span class="material-symbols-outlined" aria-hidden="true">groups</span>
                </span>
            </div>
            <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= (int)$totalSlotsCount ?></div>
            <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Tổng số vị trí tiếp nhận thực tập</p>
        </div>

        <div class="st-kpi-card bg-slate-900 text-white border border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-400">Lượt ứng tuyển</span>
                <span class="st-kpi-icon bg-white/10 text-blue-400">
                    <span class="material-symbols-outlined" aria-hidden="true">person_add</span>
                </span>
            </div>
            <div class="st-kpi-value text-white font-headline tabular-nums"><?= (int)$totalApplicantsCount ?></div>
            <p class="st-kpi-sub text-slate-400">Tổng hồ sơ sinh viên đăng ký</p>
        </div>
    </div>

    <div class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800 overflow-hidden p-5">
        <div class="table-responsive overflow-x-auto no-scrollbar">
            <table class="w-full min-w-[680px] text-left table-auto">
                <thead class="bg-slate-50 dark:bg-slate-800 text-xs font-medium text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-700">
                    <tr>
                        <th class="px-6 py-3.5">Thông tin đề tài</th>
                        <th class="px-6 py-3.5">Kỹ năng yêu cầu</th>
                        <th class="px-6 py-3.5 whitespace-nowrap">Ngân sách</th>
                        <th class="px-6 py-3.5 text-center whitespace-nowrap">Ứng tuyển / Chỉ tiêu</th>
                        <th class="px-6 py-3.5 whitespace-nowrap">Trạng thái</th>
                        <th class="px-6 py-3.5 text-right whitespace-nowrap">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                    <?php if (empty($topics)): ?>
                        <tr>
                            <td colspan="6" class="px-6 py-16 text-center">
                                <div class="flex flex-col items-center text-slate-400 dark:text-slate-500">
                                    <span class="material-symbols-outlined text-5xl mb-3" aria-hidden="true">inventory_2</span>
                                    <p class="text-base font-medium text-slate-600 dark:text-slate-300">Kho đề tài đang trống</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach($topics as $topic): ?>
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">
                            <td class="px-6 py-4">
                                <p class="font-semibold text-slate-900 dark:text-white text-sm mb-1"><?= htmlE($topic['title']) ?></p>
                                <p class="text-xs text-slate-500 dark:text-slate-400 font-normal line-clamp-2 max-w-md leading-relaxed"><?= htmlE($topic['description']) ?></p>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex flex-wrap gap-1.5 max-w-[200px]">
                                    <?php
                                    $skills = explode(',', $topic['skill_requirements'] ?? '');
                                    foreach($skills as $s): if(trim($s)):
                                    ?>
                                        <span class="px-2 py-0.5 bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 rounded-md text-xs font-medium border border-slate-200 dark:border-slate-700"><?= htmlE(trim($s)) ?></span>
                                    <?php endif; endforeach; ?>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="px-3 py-1 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 rounded-md font-mono font-medium text-xs border border-emerald-200 dark:border-emerald-800 w-fit whitespace-nowrap tabular-nums">
                                    <?= number_format((float)$topic['budget_sponsored'], 0, ',', '.') ?>đ
                                </div>
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                <a href="applications.php?topic_id=<?= $topic['id'] ?>" class="inline-flex flex-col items-center no-underline group">
                                    <span class="text-lg font-mono font-semibold text-slate-900 dark:text-white group-hover:text-blue-600 transition-colors tabular-nums"><?= (int)$topic['applicant_count'] ?> <span class="text-xs font-normal text-slate-500">/ <?= (int)($topic['max_slots'] ?? 2) ?></span></span>
                                    <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Hồ sơ / Chỉ tiêu</span>
                                </a>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md text-xs font-medium whitespace-nowrap <?= $topic['status'] === 'active' ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700' ?>">
                                    <span class="w-1.5 h-1.5 rounded-full <?= $topic['status'] === 'active' ? 'bg-emerald-600' : 'bg-slate-400' ?>"></span>
                                    <?= $topic['status'] === 'active' ? 'Đang mở' : ($topic['status'] === 'pending' ? 'Chờ duyệt' : 'Đã đóng') ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="flex justify-end gap-2">
                                    <button type="button" onclick='editTopic(<?= htmlE(json_encode($topic, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>)' aria-label="Chỉnh sửa đề tài: <?= htmlE($topic['title']) ?>" title="Chỉnh sửa đề tài" class="w-10 min-h-[2.5rem] rounded-lg bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-amber-50 hover:text-amber-700 transition-colors flex items-center justify-center border border-slate-200 dark:border-slate-700">
                                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">edit_square</span>
                                    </button>
                                    <button type="button" onclick="deleteTopic(<?= (int)$topic['id'] ?>)" aria-label="Xóa đề tài: <?= htmlE($topic['title']) ?>" title="Xóa đề tài" class="w-10 min-h-[2.5rem] rounded-lg bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-rose-50 hover:text-rose-700 transition-colors flex items-center justify-center border border-slate-200 dark:border-slate-700">
                                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">delete</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Đăng/Sửa đề tài -->
<div id="topicModal" class="fixed inset-0 bg-slate-900/50 z-[100] hidden items-center justify-center p-4">
    <div class="bg-white dark:bg-slate-900 w-full max-w-2xl rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex justify-between items-center">
            <h2 id="modalTitle" class="text-lg font-semibold text-slate-900 dark:text-white">Đăng đề tài mới</h2>
            <button type="button" onclick="closeModal()" aria-label="Đóng hộp thoại đề tài" class="w-10 min-h-[2.5rem] flex items-center justify-center rounded-lg text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors">
                <span class="material-symbols-outlined" aria-hidden="true">close</span>
            </button>
        </div>
        <form id="topicForm" class="p-6 space-y-4">
                    <?= CsrfManager::getFieldHtml() ?>
            <input type="hidden" name="action" id="formAction" value="create">
            <input type="hidden" name="id" id="topicId">

            <div>
                <label for="formTitle" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Tên đề tài</label>
                <input type="text" name="title" id="formTitle" required class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 text-sm font-medium text-slate-900 dark:text-slate-100" placeholder="VD: Ứng dụng AI trong Logistics">
            </div>
            <div>
                <label for="formDescription" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Mô tả chi tiết</label>
                <textarea name="description" id="formDescription" rows="3" required class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 text-sm font-normal text-slate-900 dark:text-slate-100" placeholder="Mô tả công việc và mục tiêu..."></textarea>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="formSkills" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Kỹ năng yêu cầu</label>
                    <input type="text" name="skills" id="formSkills" required class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 text-xs font-medium text-slate-900 dark:text-slate-100" placeholder="Java, SQL, Git...">
                </div>
                <div>
                    <label for="formBudget" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Ngân sách (VNĐ)</label>
                    <input type="number" name="budget" id="formBudget" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 text-xs font-mono font-medium tabular-nums text-slate-900 dark:text-slate-100" placeholder="5000000">
                </div>
                <div>
                    <label for="formMaxSlots" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Chỉ tiêu (1 - 20 SV)</label>
                    <input type="number" name="max_slots" id="formMaxSlots" min="1" max="20" value="2" required class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 text-xs font-mono font-medium tabular-nums text-slate-900 dark:text-slate-100">
                </div>
            </div>

            <div id="statusField" class="hidden">
                <label for="formStatus" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Trạng thái</label>
                <select name="status" id="formStatus" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 text-sm font-medium text-slate-900 dark:text-slate-100">
                    <option value="active">Active (Công khai)</option>
                    <option value="pending">Pending (Chờ kích hoạt)</option>
                    <option value="closed">Closed (Đã đóng)</option>
                </select>
            </div>

            <div id="commitmentSection" class="pt-4 border-t border-slate-200 dark:border-slate-800">
                <h3 class="text-xs font-semibold text-blue-700 dark:text-blue-400 mb-2.5">Cam kết số (Digital Commitment)</h3>
                <div class="space-y-2">
                    <label class="flex items-center gap-3 p-2.5 bg-slate-50 dark:bg-slate-800 rounded-lg border border-slate-200 dark:border-slate-700 cursor-pointer hover:bg-blue-50 transition-colors">
                        <input type="checkbox" name="commit_personnel" required class="w-4 h-4 accent-blue-600">
                        <span class="text-xs font-normal text-slate-700 dark:text-slate-300 leading-tight">Cam kết phân công nhân sự hướng dẫn trực tiếp.</span>
                    </label>
                    <label class="flex items-center gap-3 p-2.5 bg-slate-50 dark:bg-slate-800 rounded-lg border border-slate-200 dark:border-slate-700 cursor-pointer hover:bg-blue-50 transition-colors">
                        <input type="checkbox" name="commit_facilities" required class="w-4 h-4 accent-blue-600">
                        <span class="text-xs font-normal text-slate-700 dark:text-slate-300 leading-tight">Hỗ trợ đầy đủ trang thiết bị và môi trường làm việc.</span>
                    </label>
                </div>
                <input type="hidden" name="commitment_hash" id="commitmentHash">
            </div>

            <div class="pt-2">
                <button type="submit" class="w-full min-h-[2.5rem] py-2.5 bg-blue-700 hover:bg-blue-600 text-white rounded-lg font-medium text-sm transition-colors shadow-sm">
                    Xác nhận
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleCommitmentRequired(isRequired) {
    document.querySelectorAll('#commitmentSection input[type="checkbox"]').forEach(cb => {
        cb.required = isRequired;
    });
}

function openCreateModal() {
    document.getElementById('formAction').value = 'create';
    document.getElementById('modalTitle').innerText = 'Đăng đề tài mới';
    document.getElementById('topicForm').reset();
    document.getElementById('formMaxSlots').value = 2;
    document.getElementById('statusField').classList.add('hidden');
    document.getElementById('commitmentSection').classList.remove('hidden');
    toggleCommitmentRequired(true);

    document.getElementById('topicModal').classList.remove('hidden');
    document.getElementById('topicModal').classList.add('flex');
}

function editTopic(topic) {
    document.getElementById('formAction').value = 'update';
    document.getElementById('topicId').value = topic.id;
    document.getElementById('modalTitle').innerText = 'Chỉnh sửa đề tài';
    
    document.getElementById('formTitle').value = topic.title;
    document.getElementById('formDescription').value = topic.description;
    document.getElementById('formSkills').value = topic.skill_requirements;
    document.getElementById('formBudget').value = topic.budget_sponsored;
    document.getElementById('formMaxSlots').value = topic.max_slots || 2;
    document.getElementById('formStatus').value = ['pending', 'active', 'closed'].includes(topic.status) ? topic.status : 'active';
    
    document.getElementById('statusField').classList.remove('hidden');
    document.getElementById('commitmentSection').classList.add('hidden'); // Edit doesn't need re-commitment
    toggleCommitmentRequired(false);
    
    document.getElementById('topicModal').classList.remove('hidden');
    document.getElementById('topicModal').classList.add('flex');
}

function closeModal() {
    document.getElementById('topicModal').classList.add('hidden');
    document.getElementById('topicModal').classList.remove('flex');
}

document.getElementById('topicForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    // Simulate digital signature for new topics
    if(document.getElementById('formAction').value === 'create') {
        const hashSource = Date.now() + Math.random().toString(36);
        document.getElementById('commitmentHash').value = 'SHA256-' + btoa(hashSource).substring(0, 32).toUpperCase();
    }

    const formData = new FormData(this);
    
    try {
        const response = await fetch('../api/enterprise/topics.php', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();
        
        if (result.success) {
            Swal.fire({
                icon: 'success',
                title: 'Thành công!',
                text: result.message,
                timer: 1500,
                showConfirmButton: false
            }).then(() => location.reload());
        } else {
            Swal.fire('Lỗi!', result.message, 'error');
        }
    } catch (error) {
        Swal.fire('Lỗi!', 'Không thể kết nối đến máy chủ.', 'error');
    }
});

async function deleteTopic(id) {
    const result = await Swal.fire({
        title: 'Xác nhận xóa?',
        text: 'Đề tài này sẽ bị gỡ bỏ vĩnh viễn khỏi hệ thống.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        confirmButtonText: 'XÓA NGAY',
        cancelButtonText: 'HỦY'
    });

    if (result.isConfirmed) {
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', id);
        formData.append('csrf_token', <?= json_encode(CsrfManager::generateToken()) ?>);

        try {
            const response = await fetch('../api/enterprise/topics.php', {
                method: 'POST',
                body: formData
            });
            const res = await response.json();
            if(res.success) {
                Swal.fire('Đã xóa!', res.message, 'success').then(() => location.reload());
            } else {
                Swal.fire('Lỗi!', res.message, 'error');
            }
        } catch (e) {
            Swal.fire('Lỗi!', 'Không thể kết nối đến máy chủ.', 'error');
        }
    }
}
</script>

<?php include '../includes/footer.php'; ?>
