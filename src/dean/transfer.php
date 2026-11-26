<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/DelegationService.php';

checkRole('dean');

use SmartThesis\Shared\Infrastructure\Security\CsrfManager;
$page_title = 'Điều chuyển Giảng viên HD';

$delegationService = new DelegationService();

// Fetch Toàn bộ giảng viên hiện hành để Lọc & Cấp
$stmt_l = $conn->prepare("SELECT id, username, full_name, academic_rank FROM users WHERE role = 'lecturer' AND account_status = 'active'");
$stmt_l->execute();
$lecturers = $stmt_l->fetchAll();

$success_msg = '';
$error_msg = '';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'transfer') {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        setFlash('error', 'Lỗi bảo mật: Token CSRF không hợp lệ hoặc đã hết hạn.');
        redirect('transfer.php');
    }
    $target_lecturer_id = $_POST['target_lecturer_id'];
    $force_quota = isset($_POST['force_quota']) ? true : false;
    $selected_registrations = $_POST['reg_ids'] ?? [];

    if (empty($selected_registrations) || empty($target_lecturer_id)) {
        $error_msg = "Vui lòng chọn Giảng viên đích và ít nhất 1 sinh viên để thuyên chuyển!";
    } else {
        $successCount = 0;
        foreach ($selected_registrations as $reg_id) {
            try {
                // Delegation Engine Core
                $delegationService->transferRegistration($reg_id, $target_lecturer_id, $force_quota);
                $successCount++;
            } catch (Exception $e) {
                $error_msg .= "Lỗi ở đơn #{$reg_id}: " . $e->getMessage() . "<br>";
            }
        }
        if ($successCount > 0) {
            $success_msg = "Chuyển giao thành công cho <strong>{$successCount} sinh viên</strong> sang Cố vấn mới.";
        }
    }
}

// Logic: Khi lấy ID giảng viên nguồn từ URL (AJAX giả nạp)
$source_lecturer_id = $_GET['source_id'] ?? '';
$source_students = [];

if ($source_lecturer_id) {
    $stmt_st = $conn->prepare("
        SELECT r.id as reg_id, u.full_name as student_name, u.username as student_code, t.title as topic_title
        FROM registrations r
        JOIN users u ON r.student_id = u.id
        JOIN topics t ON r.topic_id = t.id
        WHERE r.lecturer_id = ?
          AND r.section_id IS NULL
          AND r.status IN ('approved', 'in_progress')
          AND t.type IN ('thesis', 'internship')
    ");
    $stmt_st->execute([$source_lecturer_id]);
    $source_students = $stmt_st->fetchAll();
}

$transferStats = fetchOne("
    SELECT COUNT(*) AS total_transfers,
           SUM(CASE WHEN final_status = 'approved' THEN 1 ELSE 0 END) AS approved_transfers,
           SUM(CASE WHEN final_status = 'pending' THEN 1 ELSE 0 END) AS pending_transfers
    FROM topic_transfer_requests
") ?: ['total_transfers' => 0, 'approved_transfers' => 0, 'pending_transfers' => 0];
$activeApprovedRegsCount = (int)(fetchOne("
    SELECT COUNT(*) AS n
    FROM registrations r
    JOIN topics t ON r.topic_id = t.id
    WHERE r.section_id IS NULL
      AND r.status IN ('approved', 'in_progress')
      AND t.type IN ('thesis', 'internship')
")['n'] ?? 0);

include '../includes/header.php';
include '../includes/sidebar.php'; 
?>
<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0 animate-entrance">
<!-- Header -->
<header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1 border-b border-slate-200 dark:border-slate-800 pb-4">
    <div class="min-w-0">
        <div class="flex items-center gap-2 text-xs font-medium text-primary dark:text-blue-400 mb-1">
            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">shuffle</span>
            <span>Xử lý ngoại lệ nhân sự · Điều phối hướng dẫn</span>
        </div>
        <h1 class="text-2xl sm:text-3xl font-semibold font-headline text-slate-900 dark:text-white tracking-tight m-0">Thuyên chuyển giảng viên</h1>
        <p class="text-slate-500 dark:text-slate-400 text-xs sm:text-sm font-normal mt-1 max-w-2xl mb-0">Điều chuyển sinh viên sang giảng viên hướng dẫn mới trong các trường hợp khẩn cấp (nghỉ thai sản, công tác đột xuất, sự cố cá nhân).</p>
    </div>
</header>

<!-- 4-Column KPI Row -->
<div class="st-kpi-grid st-kpi-grid-4">
    <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
        <div class="st-kpi-head">
            <span class="st-kpi-label text-xs font-medium text-slate-500">Giảng viên hoạt động</span>
            <span class="st-kpi-icon rounded-lg bg-blue-50 text-primary"><span class="material-symbols-outlined">groups</span></span>
        </div>
        <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= count($lecturers) ?></div>
        <p class="st-kpi-sub text-slate-500">Đủ điều kiện nhận bàn giao hướng dẫn</p>
    </div>
    <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
        <div class="st-kpi-head">
            <span class="st-kpi-label text-xs font-medium text-slate-500">Hồ sơ đang hướng dẫn</span>
            <span class="st-kpi-icon rounded-lg bg-emerald-50 text-emerald-600"><span class="material-symbols-outlined">school</span></span>
        </div>
        <div class="st-kpi-value text-emerald-600 font-headline tabular-nums"><?= (int)$activeApprovedRegsCount ?></div>
        <p class="st-kpi-sub text-slate-500">Đề tài đang thực hiện trong học kỳ</p>
    </div>
    <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
        <div class="st-kpi-head">
            <span class="st-kpi-label text-xs font-medium text-slate-500">Đơn chờ thuyên chuyển</span>
            <span class="st-kpi-icon rounded-lg bg-amber-50 text-amber-600"><span class="material-symbols-outlined">swap_horiz</span></span>
        </div>
        <div class="st-kpi-value text-amber-600 font-headline tabular-nums"><?= (int)($transferStats['pending_transfers'] ?? 0) ?></div>
        <p class="st-kpi-sub text-slate-500">Yêu cầu điều chuyển đang chờ duyệt</p>
    </div>
    <div class="st-kpi-card bg-slate-900 text-white border border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
        <div class="st-kpi-head">
            <span class="st-kpi-label text-xs font-medium text-slate-400">Sinh viên nguồn đã chọn</span>
            <span class="st-kpi-icon rounded-lg bg-white/10 text-blue-300"><span class="material-symbols-outlined">sync_alt</span></span>
        </div>
        <div class="st-kpi-value text-white font-headline tabular-nums"><?= count($source_students) ?></div>
        <p class="st-kpi-sub text-slate-400">Tổng lượt điều chuyển hệ thống: <?= (int)($transferStats['total_transfers'] ?? 0) ?></p>
    </div>
</div>

<?php if ($success_msg): ?>
    <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center gap-3 shadow-sm">
        <span class="material-symbols-outlined text-emerald-600 text-2xl">check_circle</span>
        <div class="text-xs sm:text-sm font-medium"><?= htmlE($success_msg) ?></div>
    </div>
<?php endif; ?>

<?php if ($error_msg): ?>
    <div class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 flex items-center gap-3 shadow-sm">
        <span class="material-symbols-outlined text-rose-600 text-2xl">report</span>
        <div class="text-xs sm:text-sm font-medium"><?= htmlE($error_msg) ?></div>
    </div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <!-- STEP 1: CHỌN NGUỒN -->
    <div class="lg:col-span-5">
        <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden flex flex-col">
            <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 flex items-center gap-3">
                <div class="w-8 h-8 bg-slate-900 text-white rounded-lg flex items-center justify-center font-semibold text-sm">1</div>
                <h2 class="text-base font-semibold text-slate-900 dark:text-white m-0">Giảng viên nguồn</h2>
            </div>
            <div class="p-5 sm:p-6 space-y-5">
                <form method="GET" class="space-y-4">
                    <div class="space-y-1.5">
                        <label for="transfer-source-lecturer" class="text-xs font-medium text-slate-600 dark:text-slate-300 block">Tìm giảng viên cần bàn giao</label>
                        <div>
                            <select id="transfer-source-lecturer" name="source_id" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 text-xs sm:text-sm font-medium text-slate-900 dark:text-white outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary transition-colors cursor-pointer">
                                <option value="">-- Chọn giảng viên nguồn --</option>
                                <?php foreach ($lecturers as $l): ?>
                                    <option value="<?= $l['id'] ?>" <?= ($source_lecturer_id == $l['id']) ? 'selected' : '' ?>>
                                        <?= htmlE(formatAcademicName($l['academic_rank'] ?? null, $l['full_name'] ?? '')) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="w-full min-h-[2.5rem] py-2 px-4 bg-primary text-white text-xs font-medium rounded-lg hover:bg-blue-700 transition-colors flex items-center justify-center gap-2 shadow-sm border-none cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">search</span> Truy xuất danh sách
                    </button>
                </form>

                <div class="pt-5 border-t border-slate-100 dark:border-slate-800">
                    <?php if ($source_lecturer_id): ?>
                        <?php if (empty($source_students)): ?>
                            <div class="py-10 text-center text-slate-500">
                                <span class="material-symbols-outlined text-4xl mb-2 text-slate-400">person_off</span>
                                <p class="text-xs font-medium m-0">Không có sinh viên nào đang hướng dẫn.</p>
                            </div>
                        <?php else: ?>
                            <div class="flex items-center justify-between mb-3">
                                <p class="text-xs font-medium text-slate-600 dark:text-slate-300 m-0">Danh sách trực thuộc (<?= count($source_students) ?>)</p>
                                <span class="px-2.5 py-0.5 bg-blue-50 text-primary text-xs font-medium rounded-md border border-blue-200">Cần thuyên chuyển</span>
                            </div>
                            <p class="text-xs text-slate-600 dark:text-slate-300 font-normal leading-relaxed mb-0 bg-slate-50 dark:bg-slate-800/60 p-3.5 rounded-lg border border-slate-200 dark:border-slate-800">Vui lòng tích chọn các sinh viên ở cột bên phải để thực hiện phân công lại.</p>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="py-10 text-center text-slate-500">
                            <span class="material-symbols-outlined text-4xl mb-2 text-slate-400">manage_search</span>
                            <p class="text-xs font-medium m-0">Hãy chọn giảng viên phía trên.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- STEP 2: CHỌN ĐÍCH ĐẾN -->
    <div class="lg:col-span-7">
        <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden flex flex-col">
            <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 bg-emerald-50/40 dark:bg-emerald-950/20 flex items-center gap-3">
                <div class="w-8 h-8 bg-emerald-600 text-white rounded-lg flex items-center justify-center font-semibold text-sm">2</div>
                <h2 class="text-base font-semibold text-emerald-900 dark:text-emerald-300 m-0">Phân công lại &amp; thực thi</h2>
            </div>
            <div class="p-5 sm:p-6">
                <?php if (empty($source_students)): ?>
                    <div class="py-16 text-center text-slate-500">
                        <span class="material-symbols-outlined text-4xl mb-2 text-slate-400" aria-hidden="true">double_arrow</span>
                        <p class="text-sm font-medium m-0">Vui lòng thực hiện Bước 1 trước</p>
                    </div>
                <?php else: ?>
                    <form method="POST" action="transfer.php?source_id=<?= (int)$source_lecturer_id ?>" class="space-y-6">
                        <?= CsrfManager::getFieldHtml() ?>
                        <input type="hidden" name="action" value="transfer">

                        <!-- Target Lecturer Select -->
                        <div class="p-4 sm:p-5 bg-emerald-50/70 rounded-xl border border-emerald-200 space-y-4">
                            <label for="transfer-target-lecturer" class="text-xs font-semibold text-emerald-800 flex items-center gap-2">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">person_add</span> Giảng viên tiếp nhận (đích)
                            </label>
                            <div>
                                <select id="transfer-target-lecturer" name="target_lecturer_id" class="w-full bg-white border border-emerald-200 rounded-lg px-3.5 py-2.5 text-sm font-medium text-slate-900 outline-none focus:ring-2 focus:ring-emerald-500/30 transition-colors cursor-pointer" required>
                                    <option value="">-- Chọn giảng viên tiếp nhận --</option>
                                    <?php foreach ($lecturers as $l): ?>
                                        <?php if ($l['id'] != $source_lecturer_id): ?>
                                            <option value="<?= $l['id'] ?>"><?= htmlE(formatAcademicName($l['academic_rank'] ?? null, $l['full_name'] ?? '')) ?></option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="flex items-start gap-3 p-3.5 bg-white rounded-lg border border-emerald-200/80">
                                <div class="relative inline-flex cursor-pointer select-none items-center mt-0.5">
                                    <input type="checkbox" id="forceQuota" name="force_quota" value="1" class="sr-only peer">
                                    <div class="h-6 w-11 rounded-full bg-slate-200 after:absolute after:top-[2px] after:left-[2px] after:h-5 after:w-5 after:rounded-full after:bg-white after:transition-all after:content-[''] peer-checked:bg-rose-500 peer-checked:after:translate-x-full"></div>
                                </div>
                                <div class="flex-1">
                                    <label for="forceQuota" class="text-xs font-semibold text-slate-800 cursor-pointer mb-0.5 block">Cho phép vượt định mức tạm thời (trường hợp khẩn cấp)</label>
                                    <p class="text-xs text-rose-600 font-normal leading-relaxed m-0">Kích hoạt nếu giảng viên đích đã đầy tải nhưng cần nhận thêm ca khẩn cấp.</p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Student Checklist -->
                        <div class="space-y-3">
                            <h3 class="text-xs font-semibold text-slate-600 dark:text-slate-300 m-0">Danh sách sinh viên bàn giao</h3>
                            <div class="max-h-[400px] overflow-y-auto space-y-2.5 pr-1 custom-scrollbar">
                                <?php foreach ($source_students as $s): ?>
                                    <label class="flex items-start gap-3.5 p-3.5 bg-white dark:bg-slate-800/40 border border-slate-200 dark:border-slate-800 rounded-xl hover:border-primary/30 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors cursor-pointer">
                                        <div class="relative flex items-center pt-0.5">
                                            <input type="checkbox" name="reg_ids[]" value="<?= $s['reg_id'] ?>" id="chk_<?= $s['reg_id'] ?>" class="w-4 h-4 rounded border-slate-300 text-primary focus:ring-blue-500/20 cursor-pointer">
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <div class="flex items-center gap-2 mb-0.5 flex-wrap">
                                                <span class="text-sm font-semibold text-slate-900 dark:text-white"><?= htmlE($s['student_name']) ?></span>
                                                <span class="text-xs font-mono font-medium text-primary px-2 py-0.5 bg-blue-50 rounded-md border border-blue-200"><?= htmlE($s['student_code']) ?></span>
                                            </div>
                                            <p class="text-xs text-slate-600 dark:text-slate-300 font-normal truncate m-0"><?= htmlE($s['topic_title']) ?></p>
                                        </div>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-slate-200 dark:border-slate-800">
                            <button type="submit" class="w-full min-h-[2.5rem] py-2.5 px-5 bg-primary text-white text-xs font-medium rounded-lg shadow-sm hover:bg-blue-700 transition-colors flex items-center justify-center gap-2 border-none cursor-pointer" onclick="return confirm('XÁC NHẬN: Bạn sẽ thực hiện thuyên chuyển các sinh viên đã chọn sang Giảng viên mới? Hành động này không thể hoàn tác tự động.');">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">sync_alt</span>
                                Tiến hành thuyên chuyển hệ thống
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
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
.custom-scrollbar::-webkit-scrollbar { width: 4px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
.custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #cbd5e1; }
</style>
</div>
<?php include '../includes/footer.php'; ?>
