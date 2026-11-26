<?php
// dean/quotas.php
require_once '../includes/auth.php';
require_once '../config/db.php';

checkRole('dean');

use SmartThesis\Shared\Infrastructure\Security\CsrfManager;
$page_title = 'Quản lý Chỉ tiêu Hướng dẫn';

// Xử lý cập nhật chỉ tiêu qua AcademicBridge
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_quota'])) {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        setFlash('error', 'Lỗi bảo mật: Token CSRF không hợp lệ hoặc đã hết hạn.');
        redirect('quotas.php');
    }
    $lecturer_id = (int)$_POST['lecturer_id'];
    $new_quota = (int)$_POST['max_quota'];
    $track = isset($_POST['track']) && in_array($_POST['track'], ['thesis', 'internship'], true) ? (string)$_POST['track'] : 'thesis';
    $round_id = isset($_POST['round_id']) && (int)$_POST['round_id'] > 0 ? (int)$_POST['round_id'] : null;

    $result = \SmartThesis\Modules\Academic\Presentation\AcademicBridge::updateLecturerQuota($lecturer_id, $new_quota, $track, $round_id, true);
    if ($result->isSuccess()) {
        setFlash('success', 'Đã cập nhật chỉ tiêu hướng dẫn cho giảng viên thành công.');
    } else {
        setFlash('error', $result->getError() ?? 'Không thể cập nhật chỉ tiêu.');
    }
    redirect('quotas.php');
}

// Cấu hình Phân trang & Giới hạn hiển thị
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
$allowed_limits = [10, 20, 50, 100];
if (!in_array($limit, $allowed_limits)) $limit = 10;
$offset = ($page - 1) * $limit;

// Đếm tổng số giảng viên qua AcademicBridge
$total_records = \SmartThesis\Modules\Academic\Presentation\AcademicBridge::getTotalLecturersCount();
$total_pages = ceil($total_records / $limit);

// Lấy danh sách giảng viên và số lượng sinh viên đang hướng dẫn qua AcademicBridge
$selectedRoundId = isset($_GET['round_id']) && (int)$_GET['round_id'] > 0
    ? (int)$_GET['round_id']
    : \SmartThesis\Modules\Academic\Presentation\AcademicBridge::getCurrentRound()?->getId();
$lecturers = \SmartThesis\Modules\Academic\Presentation\AcademicBridge::getLecturersWithQuotaStats($limit, $offset, null);
$quotaRounds = \SmartThesis\Modules\Academic\Presentation\AcademicBridge::getAllRounds();

$quotaFullCount = 0;
$quotaTotalCurrent = 0;
$quotaTotalMax = 0;
foreach ($lecturers as &$qLec) {
    $qLecId = (int)$qLec['id'];
    $thesisMax = \SmartThesis\Modules\Academic\Presentation\AcademicBridge::getLecturerQuotaForRound($qLecId, 'thesis', $selectedRoundId);
    $internMax = \SmartThesis\Modules\Academic\Presentation\AcademicBridge::getLecturerQuotaForRound($qLecId, 'internship', $selectedRoundId);
    $effectiveMax = ($thesisMax !== null || $internMax !== null)
        ? (($thesisMax ?? 0) + ($internMax ?? 0))
        : (int)($qLec['max_students_quota'] ?? 0);
    $qLec['effective_thesis_quota'] = $thesisMax ?? (int)($qLec['max_students_quota'] ?? 0);
    $qLec['effective_internship_quota'] = $internMax ?? (int)($qLec['max_students_quota'] ?? 0);
    $qLec['effective_max_quota'] = $effectiveMax;

    $qCur = (int)($qLec['current_students'] ?? 0);
    $quotaTotalCurrent += $qCur;
    $quotaTotalMax += $effectiveMax;
    if ($effectiveMax > 0 && $qCur >= $effectiveMax) {
        $quotaFullCount++;
    }
}
unset($qLec);
$quotaFillPct = $quotaTotalMax > 0 ? round(($quotaTotalCurrent / $quotaTotalMax) * 100, 1) : null;

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0 animate-entrance">
<!-- Header -->
<header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1 border-b border-slate-200 dark:border-slate-800 pb-4">
    <div class="min-w-0">
        <div class="flex items-center gap-2 text-xs font-medium text-primary dark:text-blue-400 mb-1">
            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">engineering</span>
            <span>Quản trị nguồn lực khoa</span>
        </div>
        <h1 class="text-2xl sm:text-3xl font-semibold font-headline text-slate-900 dark:text-white tracking-tight m-0">Chỉ tiêu hướng dẫn</h1>
        <p class="text-slate-500 dark:text-slate-400 text-xs sm:text-sm font-normal mt-1 max-w-2xl mb-0">Cân bằng tải trọng giảng viên bằng cách thiết lập giới hạn sinh viên hướng dẫn tối đa trong mỗi học kỳ.</p>
    </div>
</header>

<!-- 4-Column KPI Row -->
<div class="st-kpi-grid st-kpi-grid-4">
    <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
        <div class="st-kpi-head">
            <span class="st-kpi-label text-xs font-medium text-slate-500">Tổng giảng viên</span>
            <span class="st-kpi-icon rounded-lg bg-blue-50 text-primary"><span class="material-symbols-outlined">groups</span></span>
        </div>
        <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= (int)$total_records ?></div>
        <p class="st-kpi-sub text-slate-500">Giảng viên cơ hữu tham gia hướng dẫn</p>
    </div>
    <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
        <div class="st-kpi-head">
            <span class="st-kpi-label text-xs font-medium text-slate-500">Đang hướng dẫn (trang)</span>
            <span class="st-kpi-icon rounded-lg bg-emerald-50 text-emerald-600"><span class="material-symbols-outlined">school</span></span>
        </div>
        <div class="st-kpi-value text-emerald-600 font-headline tabular-nums"><?= (int)$quotaTotalCurrent ?></div>
        <p class="st-kpi-sub text-slate-500">Sinh viên đã phân công trên trang hiện tại</p>
    </div>
    <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
        <div class="st-kpi-head">
            <span class="st-kpi-label text-xs font-medium text-slate-500">Đầy định mức</span>
            <span class="st-kpi-icon rounded-lg bg-rose-50 text-rose-600"><span class="material-symbols-outlined">warning</span></span>
        </div>
        <div class="st-kpi-value text-rose-600 font-headline tabular-nums"><?= (int)$quotaFullCount ?></div>
        <p class="st-kpi-sub text-slate-500">Giảng viên đã chạm trần chỉ tiêu</p>
    </div>
    <div class="st-kpi-card bg-slate-900 text-white border border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
        <div class="st-kpi-head">
            <span class="st-kpi-label text-xs font-medium text-slate-400">Tỷ lệ lấp đầy (trang)</span>
            <span class="st-kpi-icon rounded-lg bg-white/10 text-blue-300"><span class="material-symbols-outlined">verified</span></span>
        </div>
        <div class="st-kpi-value text-white font-headline tabular-nums"><?= $quotaFillPct !== null ? htmlE($quotaFillPct . '%') : 'Chưa có dữ liệu' ?></div>
        <p class="st-kpi-sub text-slate-400">Tổng hạn mức trang: <?= (int)$quotaTotalMax ?> chỉ tiêu</p>
    </div>
</div>

<?php if (hasFlash('success')): ?>
    <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center gap-3 shadow-sm">
        <span class="material-symbols-outlined text-emerald-600 text-xl">task_alt</span>
        <p class="font-medium text-xs sm:text-sm m-0"><?= htmlE(getFlash('success')) ?></p>
    </div>
<?php endif; ?>
<?php if (hasFlash('error')): ?>
    <div class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 flex items-center gap-3 shadow-sm">
        <span class="material-symbols-outlined text-rose-600 text-xl">error</span>
        <p class="font-medium text-xs sm:text-sm m-0"><?= htmlE(getFlash('error')) ?></p>
    </div>
<?php endif; ?>

    <!-- Quotas Intelligence Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
        <?php foreach ($lecturers as $l):
            $lEffectiveMax = (int)($l['effective_max_quota'] ?? $l['max_students_quota'] ?? 0);
            $lThesisMax = (int)($l['effective_thesis_quota'] ?? $l['max_students_quota'] ?? 0);
            $lInternMax = (int)($l['effective_internship_quota'] ?? $l['max_students_quota'] ?? 0);
            $lThesisCur = (int)($l['thesis_students'] ?? 0);
            $lInternCur = (int)($l['internship_students'] ?? 0);
            $percent = $lEffectiveMax > 0 ? round(($l['current_students'] / $lEffectiveMax) * 100) : 100;
            $isFull = $percent >= 100;
            $themeKey = $isFull ? 'rose' : ($percent >= 80 ? 'amber' : 'emerald');
            $statusLabel = $isFull ? 'Đầy định mức' : ($percent >= 80 ? 'Cận định mức' : 'Còn chỉ tiêu');
            $quotaStyles = match ($themeKey) {
                'rose' => [
                    'ring' => 'text-rose-500',
                    'badge' => 'bg-rose-50 text-rose-700 border-rose-200',
                ],
                'amber' => [
                    'ring' => 'text-amber-500',
                    'badge' => 'bg-amber-50 text-amber-700 border-amber-200',
                ],
                default => [
                    'ring' => 'text-emerald-500',
                    'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                ],
            };
        ?>
        <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden flex flex-col justify-between">
            <div class="p-5 sm:p-6">
                <!-- Header: Profile & Quick Tune -->
                <div class="flex justify-between items-start gap-3 mb-5">
                    <div class="flex items-center gap-3 min-w-0">
                        <?php
                            $lNameTrim = trim((string)($l['full_name'] ?? ''));
                            $lAvatar = $lNameTrim !== '' ? mb_strtoupper(mb_substr($lNameTrim, 0, 1, 'UTF-8'), 'UTF-8') : '?';
                        ?>
                        <div class="w-10 h-10 shrink-0 rounded-lg bg-slate-900 text-white flex items-center justify-center font-semibold text-base">
                             <?= htmlE($lAvatar) ?>
                        </div>
                        <div class="min-w-0">
                            <h2 class="text-base font-semibold font-headline text-slate-900 dark:text-white leading-snug mb-1 m-0 truncate"><?= htmlE($l['full_name']) ?></h2>
                            <span class="inline-block px-2 py-0.5 bg-blue-50 text-primary rounded-md text-xs font-medium border border-blue-200"><?= htmlE($l['academic_rank'] ?: 'Giảng viên') ?></span>
                        </div>
                    </div>
                    <button type="button" onclick="openQuotaModal(<?= (int)$l['id'] ?>, <?= htmlE(json_encode($l['full_name'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>, <?= $lThesisMax ?>)" aria-label="<?= htmlE('Điều chỉnh hạn mức hướng dẫn của ' . $l['full_name']) ?>" title="Điều chỉnh hạn mức" class="st-btn-icon w-9 h-9 shrink-0 bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 rounded-lg flex items-center justify-center hover:bg-primary hover:text-white transition-colors border border-slate-200 dark:border-slate-700 cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">tune</span>
                    </button>
                </div>

                <!-- Usage Visualization -->
                <div class="flex items-center gap-5 mb-5">
                    <!-- Radial Mini Indicator -->
                    <div class="w-16 h-16 relative shrink-0">
                        <svg class="w-full h-full transform -rotate-90" viewBox="0 0 80 80">
                            <circle cx="40" cy="40" r="34" stroke="currentColor" stroke-width="7" fill="transparent" class="text-slate-100 dark:text-slate-700"/>
                            <circle cx="40" cy="40" r="34" stroke="currentColor" stroke-width="7" fill="transparent" stroke-dasharray="213" stroke-dashoffset="<?= 213 - (213 * min(100, $percent) / 100) ?>" class="<?= $quotaStyles['ring'] ?> transition-all"/>
                        </svg>
                        <div class="absolute inset-0 flex items-center justify-center">
                            <span class="text-xs font-semibold text-slate-900 dark:text-white tabular-nums"><?= $percent ?>%</span>
                        </div>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-medium text-slate-500 mb-1.5">Trạng thái lấp đầy</p>
                        <span class="inline-block px-2.5 py-1 <?= $quotaStyles['badge'] ?> rounded-md text-xs font-medium border"><?= $statusLabel ?></span>
                    </div>
                </div>

                <!-- Stats Grid -->
                <div class="grid grid-cols-2 gap-3 pt-4 border-t border-slate-100 dark:border-slate-800">
                    <div class="bg-slate-50 dark:bg-slate-800/60 p-3 rounded-lg text-center border border-slate-200/70 dark:border-slate-800">
                        <p class="text-xs font-medium text-slate-500 mb-0.5">Hiện tại</p>
                        <p class="text-xl font-semibold text-slate-900 dark:text-white tabular-nums mb-0"><?= (int)$l['current_students'] ?></p>
                        <p class="text-xs font-normal text-slate-400 m-0 tabular-nums">ĐATN <?= $lThesisCur ?> · TTTN <?= $lInternCur ?></p>
                    </div>
                    <div class="bg-slate-50 dark:bg-slate-800/60 p-3 rounded-lg text-center border border-slate-200/70 dark:border-slate-800">
                        <p class="text-xs font-medium text-slate-500 mb-0.5">Hạn mức</p>
                        <p class="text-xl font-semibold text-primary tabular-nums mb-0"><?= $lEffectiveMax ?></p>
                        <p class="text-xs font-normal text-slate-400 m-0 tabular-nums">ĐATN <?= $lThesisMax ?> · TTTN <?= $lInternMax ?></p>
                    </div>
                </div>

                <!-- Action Message -->
                <?php if($isFull): ?>
                    <div class="mt-3 flex items-center gap-1.5 text-xs font-medium text-rose-600">
                        <span class="material-symbols-outlined text-[16px]">warning</span> Cần nới lỏng hoặc điều chuyển
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Footer: Pagination & Settings -->
    <div class="px-5 py-4 bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 flex flex-col md:flex-row items-center justify-between gap-4 shadow-sm">
        <div class="flex items-center gap-4">
            <div class="flex items-center gap-2 bg-slate-50 dark:bg-slate-800 px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700">
                <label for="quota-limit-select" class="text-xs font-medium text-slate-500">Hiển thị</label>
                <?php
                $query_params = $_GET;
                unset($query_params['limit'], $query_params['page']);
                $base_url = '?' . http_build_query($query_params);
                ?>
                <select id="quota-limit-select" aria-label="Số bản ghi mỗi trang" onchange="window.location.href='<?= htmlE($base_url) ?>&page=1&limit=' + this.value" class="bg-transparent border-none text-xs font-semibold text-slate-900 dark:text-white outline-none cursor-pointer p-0">
                    <?php foreach ($allowed_limits as $al): ?>
                        <option value="<?= $al ?>" <?= $limit == $al ? 'selected' : '' ?>><?= $al ?> bản ghi</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="text-xs font-medium text-slate-500 tabular-nums">
                Bản ghi <?= $offset + 1 ?> – <?= min($offset + $limit, $total_records) ?> trên tổng <?= $total_records ?>
            </div>
        </div>

        <?php if ($total_pages > 1): ?>
            <div class="flex items-center gap-1.5">
                <?php
                $pagination_url = '?' . htmlE(http_build_query(array_merge($_GET, ['limit' => $limit])));
                ?>
                <?php if ($page > 1): ?>
                    <a href="<?= $pagination_url ?>&amp;page=<?= (int)($page - 1) ?>" aria-label="Trang trước" class="w-9 h-9 rounded-lg flex items-center justify-center bg-white border border-slate-200 text-slate-600 hover:bg-primary hover:text-white transition-colors no-underline">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">chevron_left</span>
                    </a>
                <?php endif; ?>

                <?php
                $start = max(1, $page - 1);
                $end = min($total_pages, $page + 1);
                for ($i = $start; $i <= $end; $i++):
                ?>
                    <a href="<?= $pagination_url ?>&amp;page=<?= (int)$i ?>" class="w-9 h-9 rounded-lg flex items-center justify-center border font-medium text-xs transition-colors no-underline tabular-nums <?= $i == $page ? 'bg-primary text-white border-primary shadow-sm' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50 shadow-sm' ?>">
                        <?= (int)$i ?>
                    </a>
                <?php endfor; ?>

                <?php if ($page < $total_pages): ?>
                    <a href="<?= $pagination_url ?>&amp;page=<?= (int)($page + 1) ?>" aria-label="Trang sau" class="w-9 h-9 rounded-lg flex items-center justify-center bg-white border border-slate-200 text-slate-600 hover:bg-primary hover:text-white transition-colors no-underline">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">chevron_right</span>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
@keyframes entrance {
    from { opacity: 0; transform: translateY(8px); }
    to { opacity: 1; transform: translateY(0); }
}
.animate-entrance { animation: entrance 0.18s cubic-bezier(0.22, 1, 0.36, 1) forwards; }
</style>

<!-- Modal Cập nhật -->
<div id="quotaModal" class="hidden fixed inset-0 z-[100] bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4 sm:p-6">
    <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-lg w-full max-w-xl overflow-hidden border border-slate-200 dark:border-slate-800">
        <form method="POST">
                    <?= CsrfManager::getFieldHtml() ?>
            <input type="hidden" name="lecturer_id" id="modal_lecturer_id">
            <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex justify-between items-center bg-slate-50/70 dark:bg-slate-800/40">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 bg-primary text-white rounded-lg flex items-center justify-center">
                        <span class="material-symbols-outlined text-[20px]">tune</span>
                    </div>
                    <h2 class="text-base font-semibold font-headline m-0 text-slate-900 dark:text-white">Cấu hình chỉ tiêu</h2>
                </div>
                <button type="button" onclick="closeQuotaModal()" aria-label="Đóng hộp thoại cấu hình chỉ tiêu" class="w-9 h-9 rounded-lg flex items-center justify-center text-slate-500 hover:bg-rose-50 hover:text-rose-600 border border-slate-200 bg-white transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
                </button>
            </div>
            
            <div class="p-6 space-y-5">
                <div class="flex items-center gap-4 p-4 bg-slate-50 dark:bg-slate-800/60 rounded-xl border border-slate-200 dark:border-slate-800">
                    <div class="w-11 h-11 rounded-lg bg-white dark:bg-slate-900 flex items-center justify-center text-lg font-semibold text-slate-700 border border-slate-200 dark:border-slate-700 shrink-0" id="modal_lecturer_avatar">
                        ?
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-slate-500 mb-0.5">Đang điều chỉnh cho</p>
                        <p class="text-base font-semibold text-slate-900 dark:text-white leading-tight m-0 truncate" id="modal_lecturer_name">...</p>
                    </div>
                </div>

                <div class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="quota-track-select" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">Loại hướng dẫn (Điều 5)</label>
                            <select id="quota-track-select" name="track" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2 text-xs font-medium text-slate-800 dark:text-slate-200 outline-none">
                                <option value="thesis">Đồ án tốt nghiệp (GS:9 / PGS,TS:6 / ThS:3)</option>
                                <option value="internship">Thực tập tốt nghiệp (GS:18 / PGS,TS:12 / ThS:6)</option>
                            </select>
                        </div>
                        <div>
                            <label for="quota-round-select" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">Đợt học vụ áp dụng</label>
                            <select id="quota-round-select" name="round_id" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2 text-xs font-medium text-slate-800 dark:text-slate-200 outline-none">
                                <option value="">Mặc định toàn hệ thống</option>
                                <?php foreach ($quotaRounds as $qr): ?>
                                    <option value="<?= (int)$qr->getId() ?>"><?= htmlE(formatSemesterLabel($qr->getSemester()->getValue(), true)) ?> (<?= htmlE($qr->getAcademicYear()->getValue()) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="modal_quota_input" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">Số lượng sinh viên tối đa</label>
                        <div class="relative">
                            <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-primary text-xl" aria-hidden="true">groups</span>
                            <input type="number" name="max_quota" id="modal_quota_input" min="0" max="50" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg pl-12 pr-4 py-3 text-2xl font-semibold text-primary tabular-nums focus:bg-white focus:border-primary outline-none transition-colors" required>
                        </div>
                    </div>
                    <p class="text-xs text-slate-500 leading-relaxed m-0">
                        <span class="material-symbols-outlined text-[14px] align-middle mr-1" aria-hidden="true">info</span> 
                        Điều 5 Quy chế: Trần chỉ tiêu được kiểm soát tự động theo học hàm/học vị và loại hướng dẫn.
                    </p>
                </div>
            </div>
            
            <div class="px-6 py-4 bg-slate-50/70 dark:bg-slate-800/40 border-t border-slate-200 dark:border-slate-800 flex gap-3 justify-end">
                <button type="button" onclick="closeQuotaModal()" class="px-4 py-2 border border-slate-200 rounded-lg text-xs font-medium text-slate-700 bg-white hover:bg-slate-50 transition-colors cursor-pointer">Hủy bỏ</button>
                <button type="submit" name="update_quota" class="px-5 py-2 bg-primary text-white rounded-lg text-xs font-medium shadow-sm hover:bg-blue-700 transition-colors border-none cursor-pointer">Xác nhận lưu</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openQuotaModal(id, name, current) {
        document.getElementById('modal_lecturer_id').value = id;
        document.getElementById('modal_lecturer_name').innerText = name;
        document.getElementById('modal_lecturer_avatar').innerText = name.charAt(0).toUpperCase();
        document.getElementById('modal_quota_input').value = current;
        document.getElementById('quotaModal').classList.remove('hidden');
    }

    function closeQuotaModal() {
        document.getElementById('quotaModal').classList.add('hidden');
    }
</script>

<?php include '../includes/footer.php'; ?>