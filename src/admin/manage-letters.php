<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/LetterService.php';
require_once '../services/NotificationService.php';

use App\Services\LetterService;
use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

checkRoles(['it_admin', 'admin', 'secretary', 'dean']);

$letterService = new LetterService($conn);

// AJAX Actions
if (isset($_GET['action']) && $_GET['action'] === 'batch_issue') {
    header('Content-Type: application/json');
    $csrfToken = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    if (!CsrfManager::validateToken(is_string($csrfToken) ? $csrfToken : null)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Lỗi bảo mật CSRF: Token không hợp lệ hoặc đã hết hạn.']);
        exit;
    }
    try {
        $ids = $_POST['ids'] ?? [];
        if (!is_array($ids) || empty($ids)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Chưa chọn yêu cầu nào.']);
            exit;
        }
        $batchNumber = 'B-' . date('ymd') . '-' . strtoupper(substr(uniqid(), -4));
        foreach ($ids as $id) {
            $letterService->issueLetter((int)$id, $batchNumber);
        }
        echo json_encode(['success' => true, 'batch' => $batchNumber, 'count' => count($ids)]);
    } catch (Throwable $e) {
        error_log("[Manage Letters Error] " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống khi phát hành thư giới thiệu.']);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_GET['action'])) {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        setFlash('error', 'Lỗi bảo mật: Token CSRF không hợp lệ hoặc đã hết hạn.');
        redirect('manage-letters.php');
    }
    if (isset($_POST['acknowledge_lost'])) {
        $letterId = (int)($_POST['letter_id'] ?? 0);
        try {
            $letterService->cancelLetter($letterId, "Quản trị viên đã xác nhận thu hồi giấy báo mất.");
            setFlash('success', 'Đã xác nhận thu hồi mã thư #' . $letterId);
        } catch (Throwable $e) {
            setFlash('error', $e->getMessage());
        }
    }
    redirect('manage-letters.php');
}

$auditStats = $letterService->getAuditStats();
$pendingLetters = $letterService->searchLetters(['status' => 'pending'], 100);
$issuedLetters  = $letterService->searchLetters(['status' => 'issued'], 100);
$alertLetters   = $letterService->searchLetters(['status' => ['lost', 'canceled']], 100);

$issuedCountTotal = (int)($auditStats['issued'] ?? count($issuedLetters));
$pendingCountTotal = (int)($auditStats['pending'] ?? count($pendingLetters));
$alertCountTotal = (int)(($auditStats['lost'] ?? 0) + ($auditStats['canceled'] ?? 0));
$totalLettersCount = (int)($auditStats['total'] ?? ($issuedCountTotal + $pendingCountTotal + $alertCountTotal));

$page_title = 'Quản lý Giấy giới thiệu';
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0 animate-entrance">
    <!-- Header -->
    <header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-medium text-blue-700 dark:text-blue-400 mb-1.5">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">verified</span>
                <span>Hành chính thực tập · Cấp phát giấy giới thiệu</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Giấy giới thiệu Thực tập</h1>
            <p class="text-slate-500 dark:text-slate-400 mt-1 font-normal text-xs sm:text-sm max-w-2xl mb-0">Trung tâm điều hành và cấp phát hồ sơ pháp lý thực tập doanh nghiệp.</p>
        </div>
    </header>

    <?php if (hasFlash('success')): ?>
        <div class="bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 rounded-xl p-4 flex items-center gap-3 shadow-sm">
            <span class="material-symbols-outlined text-emerald-600 dark:text-emerald-400" aria-hidden="true">check_circle</span>
            <span class="font-medium text-sm"><?= htmlE(getFlash('success')) ?></span>
        </div>
    <?php endif; ?>
    <?php if (hasFlash('error')): ?>
        <div class="bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 rounded-xl p-4 flex items-center gap-3 shadow-sm">
            <span class="material-symbols-outlined text-rose-600 dark:text-rose-400" aria-hidden="true">error</span>
            <span class="font-medium text-sm"><?= htmlE(getFlash('error')) ?></span>
        </div>
    <?php endif; ?>

    <!-- 4-Column Executive Bento KPI Row -->
    <div class="st-kpi-grid st-kpi-grid-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head flex items-center justify-between mb-2">
                <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Đã phát hành</span>
                <span class="st-kpi-icon w-9 h-9 rounded-lg bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 flex items-center justify-center"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">fact_check</span></span>
            </div>
            <div class="st-kpi-value text-2xl font-semibold text-slate-900 dark:text-white font-headline tabular-nums"><?= $issuedCountTotal ?></div>
            <p class="st-kpi-sub text-xs text-slate-500 dark:text-slate-400 mt-1 mb-0">Giấy giới thiệu hợp lệ có mã QR</p>
        </div>
        <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head flex items-center justify-between mb-2">
                <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Chờ duyệt</span>
                <span class="st-kpi-icon w-9 h-9 rounded-lg bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400 flex items-center justify-center"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">pending_actions</span></span>
            </div>
            <div class="st-kpi-value text-2xl font-semibold text-slate-900 dark:text-white font-headline tabular-nums"><?= $pendingCountTotal ?></div>
            <p class="st-kpi-sub text-xs text-slate-500 dark:text-slate-400 mt-1 mb-0">Yêu cầu đang chờ ghép đợt in</p>
        </div>
        <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head flex items-center justify-between mb-2">
                <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Báo mất / Hủy</span>
                <span class="st-kpi-icon w-9 h-9 rounded-lg bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-400 flex items-center justify-center"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">report_problem</span></span>
            </div>
            <div class="st-kpi-value text-2xl font-semibold text-rose-600 dark:text-rose-400 font-headline tabular-nums"><?= $alertCountTotal ?></div>
            <p class="st-kpi-sub text-xs text-slate-500 dark:text-slate-400 mt-1 mb-0">Sự cố cần theo dõi và thu hồi</p>
        </div>
        <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head flex items-center justify-between mb-2">
                <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Tổng hồ sơ</span>
                <span class="st-kpi-icon w-9 h-9 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 flex items-center justify-center"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">description</span></span>
            </div>
            <div class="st-kpi-value text-2xl font-semibold text-slate-900 dark:text-white font-headline tabular-nums"><?= $totalLettersCount ?></div>
            <p class="st-kpi-sub text-xs text-slate-500 dark:text-slate-400 mt-1 mb-0">Tổng số giấy giới thiệu toàn kỳ</p>
        </div>
    </div>

    <!-- Operations Center -->
    <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden flex flex-col min-h-[400px] min-w-0">

        <!-- Toolbar -->
        <div class="px-4 sm:px-5 py-3 border-b border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3 bg-white dark:bg-slate-900 min-w-0">
            <div class="flex items-center gap-1 p-1 bg-slate-100 dark:bg-slate-800 rounded-lg border border-slate-200 dark:border-slate-700 overflow-x-auto no-scrollbar max-w-full">
                <button type="button" onclick="switchTab('pending')" id="btn-pending" class="tab-btn border-none bg-white dark:bg-slate-900 px-3.5 py-1.5 rounded-md text-blue-700 dark:text-blue-400 shadow-sm text-xs font-medium transition-colors outline-none whitespace-nowrap flex items-center gap-1.5 cursor-pointer">
                    Chờ xử lý
                </button>
                <button type="button" onclick="switchTab('issued')" id="btn-issued" class="tab-btn border-none bg-transparent px-3.5 py-1.5 rounded-md text-xs font-medium text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white transition-colors outline-none whitespace-nowrap flex items-center gap-1.5 cursor-pointer">
                    Lưu trữ
                </button>
                <button type="button" onclick="switchTab('alerts')" id="btn-alerts" class="tab-btn border-none bg-transparent px-3.5 py-1.5 rounded-md text-xs font-medium text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white transition-colors outline-none whitespace-nowrap flex items-center gap-1.5 cursor-pointer">
                    Sự cố <?= (int)($auditStats['lost'] ?? 0) > 0 ? '<span class="w-2 h-2 rounded-full bg-rose-500"></span>' : '' ?>
                </button>
            </div>

            <div id="batch-action-panel" class="flex items-center gap-3">
                <div class="hidden md:flex flex-col items-end px-3 border-r border-slate-200 dark:border-slate-700">
                    <span id="selectedCount" class="text-base font-semibold text-blue-700 dark:text-blue-400 leading-none tabular-nums">0</span>
                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400 mt-0.5">Đã chọn</span>
                </div>
                <button type="button" onclick="issueBatch()" id="issueBtn" disabled class="px-4 py-2 min-h-[44px] bg-blue-700 hover:bg-blue-600 text-white rounded-lg text-xs font-medium transition-colors flex items-center gap-1.5 shadow-sm border-0 disabled:bg-slate-100 dark:disabled:bg-slate-800 disabled:text-slate-500 dark:disabled:text-slate-400 disabled:pointer-events-none cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">verified</span> Phê duyệt đợt in
                </button>
            </div>
        </div>

        <!-- Tables Hub -->
        <div class="flex-1 table-responsive overflow-x-auto no-scrollbar">
            <!-- Pending Tab -->
            <div id="tab-pending" class="tab-pane">
                <table class="w-full min-w-[700px] text-left border-collapse">
                    <thead class="bg-slate-50 dark:bg-slate-800/60">
                        <tr class="text-xs font-medium text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800">
                            <th class="py-3.5 pl-5 pr-3 w-10">
                                <input type="checkbox" id="checkAll" aria-label="Chọn tất cả giấy giới thiệu chờ duyệt" class="w-4 h-4 rounded border-slate-300 dark:border-slate-600 text-blue-700 cursor-pointer">
                            </th>
                            <th class="py-3.5 px-4">Sinh viên</th>
                            <th class="py-3.5 px-4 text-center">Điều kiện</th>
                            <th class="py-3.5 px-4">Cơ quan thực tập</th>
                            <th class="py-3.5 px-4">Hạn xử lý (SLA)</th>
                            <th class="py-3.5 pr-5 pl-4 text-right">Chi tiết</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <?php if (empty($pendingLetters)): ?>
                            <tr><td colspan="6" class="py-14 text-center"><p class="text-slate-500 dark:text-slate-400 font-medium text-sm mb-0">Hệ thống đang trống</p></td></tr>
                        <?php else: ?>
                            <?php foreach ($pendingLetters as $idx => $l):
                                $isEligible = !empty($l['is_eligible']);
                                $isB2b = (($l['source_type'] ?? 'INTERNAL') === 'B2B');
                                $overdue = !empty($l['sla_deadline']) && strtotime((string)$l['sla_deadline']) < time();
                            ?>
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/50 transition-colors">
                                    <td class="py-3.5 pl-5 pr-3">
                                        <input type="checkbox" name="ids[]" value="<?= (int)$l['id'] ?>" aria-label="Chọn giấy giới thiệu của <?= htmlE($l['student_name']) ?>" class="letter-checkbox w-4 h-4 rounded border-slate-300 dark:border-slate-600 text-blue-700 cursor-pointer">
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="flex items-center gap-3">
                                            <div class="w-9 h-9 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 flex items-center justify-center font-semibold text-xs border border-slate-200 dark:border-slate-700 shrink-0"><?= htmlE(mb_substr((string)$l['student_name'], 0, 1, 'UTF-8')) ?></div>
                                            <div>
                                                <p class="font-semibold text-slate-900 dark:text-white text-sm leading-tight mb-0.5"><?= htmlE($l['student_name']) ?></p>
                                                <p class="text-xs font-mono font-normal text-slate-500 dark:text-slate-400 tabular-nums mb-0"><?= htmlE($l['student_code']) ?></p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        <?php if ($isEligible): ?>
                                            <span class="inline-flex px-2.5 py-0.5 rounded-md bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 text-xs font-medium border border-emerald-200 dark:border-emerald-800">Đủ điều kiện</span>
                                        <?php else: ?>
                                            <span class="inline-flex px-2.5 py-0.5 rounded-md bg-amber-50 dark:bg-amber-950/50 text-amber-800 dark:text-amber-300 text-xs font-medium border border-amber-200 dark:border-amber-800">Chưa đủ điều kiện</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <p class="text-sm font-semibold text-slate-800 dark:text-slate-100 mb-0"><?= htmlE($l['enterprise_name']) ?></p>
                                        <p class="text-xs font-medium mt-0.5 mb-0 <?= $isB2b ? 'text-blue-700 dark:text-blue-400' : 'text-slate-500 dark:text-slate-400' ?>">
                                            <?= $isB2b ? 'Doanh nghiệp B2B' : 'Thực tập Khoa (Nội bộ)' ?>
                                        </p>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <?php if (!empty($l['sla_deadline'])): ?>
                                            <p class="text-sm font-mono font-semibold tabular-nums mb-0 <?= $overdue ? 'text-rose-600 dark:text-rose-400' : 'text-slate-800 dark:text-slate-200' ?>"><?= date('d/m/Y', strtotime((string)$l['sla_deadline'])) ?></p>
                                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mt-0.5 mb-0"><?= $overdue ? 'Quá hạn' : 'Trong hạn' ?></p>
                                        <?php else: ?>
                                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-0">Chưa cấu hình</p>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3.5 pr-5 pl-4 text-right">
                                        <button type="button" onclick="viewLetterDetail(<?= (int)$l['id'] ?>)" aria-label="Xem chi tiết giấy giới thiệu của <?= htmlE($l['student_name']) ?>" title="Xem chi tiết" class="min-w-[44px] min-h-[2.5rem] rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-500 dark:text-slate-300 hover:text-blue-700 dark:hover:text-blue-400 hover:border-blue-700 transition-colors inline-flex items-center justify-center shadow-sm cursor-pointer"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">visibility</span></button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Issued Tab -->
            <div id="tab-issued" class="tab-pane hidden table-responsive overflow-x-auto">
                <table class="w-full min-w-[780px] text-left border-collapse">
                    <thead class="bg-slate-50 dark:bg-slate-800/60">
                        <tr class="text-xs font-medium text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800">
                            <th class="py-3.5 pl-5 pr-4">Mã số hiệu</th>
                            <th class="py-3.5 px-4">Sinh viên</th>
                            <th class="py-3.5 px-4 text-center">Đợt in</th>
                            <th class="py-3.5 px-4">Ngày cấp</th>
                            <th class="py-3.5 px-4">Tiếp nhận</th>
                            <th class="py-3.5 pr-5 pl-4 text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <?php if (empty($issuedLetters)): ?>
                            <tr><td colspan="6" class="py-14 text-center"><p class="text-slate-500 dark:text-slate-400 font-medium text-sm mb-0">Chưa có giấy giới thiệu nào được phát hành</p></td></tr>
                        <?php else: ?>
                            <?php foreach ($issuedLetters as $l):
                                $isOnboarded = (($l['onboarded_status'] ?? 'pending') === 'onboarded');
                            ?>
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/50 transition-colors">
                                    <td class="py-3.5 pl-5 pr-4 whitespace-nowrap"><span class="text-sm font-mono font-semibold text-slate-900 dark:text-white tabular-nums">#L-<?= str_pad((string)(int)$l['id'], 5, '0', STR_PAD_LEFT) ?></span></td>
                                    <td class="py-3.5 px-4">
                                        <p class="font-semibold text-slate-900 dark:text-white text-sm mb-0"><?= htmlE($l['student_name']) ?></p>
                                        <p class="text-xs font-mono font-normal text-slate-500 dark:text-slate-400 tabular-nums mb-0"><?= htmlE($l['student_code']) ?></p>
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        <span class="st-stamp"><?= htmlE((string)$l['batch_number']) ?></span>
                                    </td>
                                    <td class="py-3.5 px-4 text-sm font-mono font-medium text-slate-600 dark:text-slate-300 tabular-nums"><?= !empty($l['issued_at']) ? date('d/m/Y', strtotime((string)$l['issued_at'])) : '—' ?></td>
                                    <td class="py-3.5 px-4">
                                        <?php if ($isOnboarded): ?>
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 text-xs font-medium">
                                                    Đã tiếp nhận<?= !empty($l['onboarded_at']) ? ' · ' . date('d/m/Y', strtotime((string)$l['onboarded_at'])) : '' ?>
                                                </span>
                                                <a href="../api/download-letter.php?id=<?= (int)$l['id'] ?>&amp;doc=acceptance" target="_blank" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800 text-xs font-semibold hover:bg-blue-100 transition-colors no-underline">
                                                    BM12
                                                </a>
                                            </div>
                                        <?php else: ?>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 text-xs font-medium">
                                                Chờ tiếp nhận
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3.5 pr-5 pl-4 text-right">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <button type="button" onclick="viewLetterDetail(<?= (int)$l['id'] ?>)" aria-label="Thông tin giấy giới thiệu #L-<?= str_pad((string)(int)$l['id'], 5, '0', STR_PAD_LEFT) ?>" title="Chi tiết" class="min-w-[44px] min-h-[2.5rem] rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-500 dark:text-slate-300 hover:text-blue-700 dark:hover:text-blue-400 transition-colors flex items-center justify-center cursor-pointer"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">info</span></button>
                                            <a href="../api/download-letter.php?id=<?= (int)$l['id'] ?>" target="_blank" aria-label="Tải xuống giấy giới thiệu #L-<?= str_pad((string)(int)$l['id'], 5, '0', STR_PAD_LEFT) ?>" title="Tải xuống" class="min-w-[44px] min-h-[2.5rem] rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-500 dark:text-slate-300 hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors flex items-center justify-center"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">download</span></a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Alerts Tab -->
            <div id="tab-alerts" class="tab-pane hidden table-responsive overflow-x-auto">
                <table class="w-full min-w-[680px] text-left border-collapse">
                    <thead class="bg-rose-50/50 dark:bg-rose-950/40">
                        <tr class="text-xs font-medium text-rose-700 dark:text-rose-300 border-b border-rose-100 dark:border-rose-900">
                            <th class="py-3.5 pl-5 pr-4">Sự cố</th>
                            <th class="py-3.5 px-4">Sinh viên</th>
                            <th class="py-3.5 px-4">Lý do báo cáo</th>
                            <th class="py-3.5 px-4">Cập nhật</th>
                            <th class="py-3.5 pr-5 pl-4 text-right">Xử lý</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <?php if (empty($alertLetters)): ?>
                            <tr><td colspan="5" class="py-14 text-center"><p class="text-slate-500 dark:text-slate-400 font-medium text-sm mb-0">Không có sự cố báo mất hoặc hủy giấy nào</p></td></tr>
                        <?php else: ?>
                            <?php foreach ($alertLetters as $l):
                                $rawSt = (string)($l['status'] ?? '');
                                $stLabel = match ($rawSt) {
                                    'lost' => 'Báo mất',
                                    'canceled', 'cancelled' => 'Đã hủy',
                                    default => $rawSt,
                                };
                            ?>
                                <tr class="hover:bg-rose-50/60 dark:hover:bg-rose-950/20 transition-colors">
                                    <td class="py-3.5 pl-5 pr-4"><span class="px-2.5 py-0.5 bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 rounded-md text-xs font-medium border border-rose-200 dark:border-rose-800"><?= htmlE($stLabel) ?></span></td>
                                    <td class="py-3.5 px-4">
                                        <p class="font-semibold text-slate-900 dark:text-white text-sm mb-0"><?= htmlE($l['student_name']) ?></p>
                                        <p class="text-xs font-mono font-normal text-slate-500 dark:text-slate-400 tabular-nums mb-0"><?= htmlE($l['student_code']) ?></p>
                                    </td>
                                    <td class="py-3.5 px-4 max-w-xs text-xs font-normal text-slate-600 dark:text-slate-300"><?= htmlE($l['reason_for_status'] ?: 'Chưa ghi nhận lý do') ?></td>
                                    <td class="py-3.5 px-4 text-xs font-mono font-medium text-slate-500 dark:text-slate-400 tabular-nums"><?= date('d/m H:i', strtotime((string)$l['updated_at'])) ?></td>
                                    <td class="py-3.5 pr-5 pl-4 text-right">
                                        <?php if ($rawSt === 'lost'): ?>
                                            <form method="POST" onsubmit="return confirm('Xác nhận thu hồi giấy giới thiệu báo mất này?')" class="m-0">
                                                <?= CsrfManager::getFieldHtml() ?>
                                                <input type="hidden" name="letter_id" value="<?= (int)$l['id'] ?>">
                                                <button type="submit" name="acknowledge_lost" class="px-4 py-2 min-h-[44px] bg-rose-600 text-white text-xs font-medium rounded-lg hover:bg-rose-700 transition-colors shadow-sm border-0 cursor-pointer">Xác nhận thu hồi</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 text-xs font-medium">
                                                <span class="material-symbols-outlined text-[14px]" aria-hidden="true">check_circle</span>
                                                Đã thu hồi / Hủy
                                            </span>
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
</div>

<!-- Modal -->
<div id="detailModal" role="dialog" aria-modal="true" aria-labelledby="detailModalTitle" class="hidden fixed inset-0 z-[100] bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-md w-full max-w-2xl overflow-hidden flex flex-col border border-slate-200 dark:border-slate-800">
        <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800 flex justify-between items-center">
            <h2 id="detailModalTitle" class="text-lg font-semibold text-slate-900 dark:text-white font-headline flex items-center gap-2.5 m-0">
                <span class="material-symbols-outlined text-blue-700 dark:text-blue-400 text-xl" aria-hidden="true">analytics</span>
                Chi tiết Giấy giới thiệu
            </h2>
            <button type="button" onclick="closeModal()" aria-label="Đóng hộp thoại chi tiết giấy giới thiệu" class="w-10 h-10 rounded-lg hover:bg-white dark:hover:bg-slate-700 transition-colors text-slate-500 dark:text-slate-300 border-0 bg-transparent flex items-center justify-center cursor-pointer"><span class="material-symbols-outlined" aria-hidden="true">close</span></button>
        </div>
        <div id="modalContent" class="p-5 sm:p-6 space-y-4 overflow-y-auto max-h-[70vh] custom-scrollbar">
            <!-- Injected by JS -->
        </div>
        <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800 flex flex-wrap gap-2.5 justify-end">
            <button type="button" onclick="closeModal()" class="min-h-[2.5rem] px-4 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 font-medium text-xs hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer">Đóng cửa sổ</button>
            <div id="modalActions" class="flex flex-wrap gap-2"></div>
        </div>
    </div>
</div>

<script>
function switchTab(tab) {
    document.querySelectorAll('.tab-pane').forEach(p => p.classList.add('hidden'));
    document.getElementById('tab-' + tab).classList.remove('hidden');

    document.querySelectorAll('.tab-btn').forEach(b => {
        b.className = "tab-btn border-none bg-transparent px-3.5 py-1.5 rounded-md text-xs font-medium text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white transition-colors outline-none whitespace-nowrap flex items-center gap-1.5 cursor-pointer";
    });

    const activeBtn = document.getElementById('btn-' + tab);
    activeBtn.className = "tab-btn border-none bg-white dark:bg-slate-900 px-3.5 py-1.5 rounded-md text-blue-700 dark:text-blue-400 shadow-sm text-xs font-medium transition-colors outline-none whitespace-nowrap flex items-center gap-1.5 cursor-pointer";

    document.getElementById('batch-action-panel').classList.toggle('hidden', tab !== 'pending');
}

const checkAll = document.getElementById('checkAll');
const checkboxes = document.querySelectorAll('.letter-checkbox');
const issueBtn = document.getElementById('issueBtn');
const countLabel = document.getElementById('selectedCount');

function updateSelection() {
    const checked = Array.from(checkboxes).filter(cb => cb.checked);
    countLabel.innerText = checked.length;
    issueBtn.disabled = checked.length === 0;
}

checkAll?.addEventListener('change', function() {
    checkboxes.forEach(cb => {
        cb.checked = this.checked;
        const row = cb.closest('tr');
        if (row) {
            row.classList.toggle('bg-blue-50', this.checked);
            row.classList.toggle('dark:bg-blue-950/40', this.checked);
        }
    });
    updateSelection();
});

checkboxes.forEach(cb => {
    cb.addEventListener('change', function() {
        const row = this.closest('tr');
        if (row) {
            row.classList.toggle('bg-blue-50', this.checked);
            row.classList.toggle('dark:bg-blue-950/40', this.checked);
        }
        updateSelection();
        if (checkAll) {
            checkAll.checked = Array.from(checkboxes).every(c => c.checked);
        }
    });
});

async function issueBatch() {
    const ids = Array.from(checkboxes).filter(cb => cb.checked).map(cb => cb.value);
    if (!ids.length || !confirm(`Xác nhận phê duyệt đợt in cho ${ids.length} hồ sơ?`)) return;
    const fd = new FormData(); ids.forEach(id => fd.append('ids[]', id));
    fd.append('csrf_token', <?= json_encode(CsrfManager::generateToken()) ?>);
    issueBtn.disabled = true;
    try {
        const r = await fetch('manage-letters.php?action=batch_issue', { method: 'POST', body: fd });
        const d = await r.json();
        if (d.success) Swal.fire({ title: 'Thành công!', text: `Đã tạo Đợt in [${d.batch}]`, icon: 'success' }).then(() => location.reload());
        else throw new Error(d.message);
    } catch (e) { Swal.fire('Lỗi!', e.message, 'error'); updateSelection(); }
}

async function viewLetterDetail(id) {
    const content = document.getElementById('modalContent');
    const actions = document.getElementById('modalActions');
    actions.innerHTML = '';
    content.innerHTML = '<div class="py-16 text-center"><div class="w-10 h-10 border-4 border-blue-700 border-t-transparent rounded-full animate-spin inline-block"></div></div>';
    document.getElementById('detailModal').classList.remove('hidden');
    try {
        const r = await fetch(`../api/get_letter_detail.php?id=${id}`);
        const json = await r.json();
        if (!json.success) throw new Error(json.message);
        const l = json.data;
        const sourceText = l.source_type === 'B2B' ? 'Doanh nghiệp B2B' : 'Thực tập Khoa (Nội bộ)';
        const onboardText = l.onboarded_status === 'onboarded' ? 'Đã tiếp nhận' : 'Chờ tiếp nhận';
        const eligibleBoxCls = l.is_eligible
            ? 'bg-emerald-50 dark:bg-emerald-950/50 border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200'
            : 'bg-amber-50 dark:bg-amber-950/50 border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-200';
        content.innerHTML = `
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="p-4 bg-slate-50 dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Thông tin sinh viên</p>
                    <h3 class="text-base font-semibold text-slate-900 dark:text-white m-0">${escapeHtml(l.student_name)}</h3>
                    <p class="text-xs font-mono font-medium text-slate-600 dark:text-slate-300 mt-1 mb-0">${escapeHtml(l.student_code)} · ${escapeHtml(l.class_name || '')}</p>
                </div>
                <div class="p-4 bg-slate-50 dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Cơ quan tiếp nhận (${escapeHtml(sourceText)})</p>
                    <h3 class="text-base font-semibold text-slate-900 dark:text-white m-0">${escapeHtml(l.enterprise_name)}</h3>
                    <p class="text-xs font-normal text-slate-500 dark:text-slate-400 mt-1 mb-0">${escapeHtml(l.enterprise_address || 'Chưa cập nhật địa chỉ')}</p>
                </div>
                <div class="p-4 rounded-xl border ${eligibleBoxCls} sm:col-span-2 flex items-center justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium mb-0.5">Kiểm tra điều kiện học vụ (Rule Check)</p>
                        <p class="text-sm font-semibold mb-0">${l.is_eligible ? 'Hồ sơ hợp lệ' : 'Cần kiểm tra lại điều kiện'} · Tiếp nhận: ${escapeHtml(onboardText)}</p>
                    </div>
                    <span class="material-symbols-outlined text-2xl shrink-0" aria-hidden="true">verified_user</span>
                </div>
            </div>
        `;
        if (l.status === 'issued') {
            actions.innerHTML = `<a href="../api/download-letter.php?id=${escapeHtml(String(l.id))}" target="_blank" class="px-5 py-2 min-h-[2.5rem] inline-flex items-center bg-blue-700 hover:bg-blue-600 text-white rounded-lg text-xs font-medium shadow-sm transition-colors no-underline">Tải bản PDF</a>`;
            if (l.onboarded_status === 'onboarded') {
                actions.innerHTML += `<a href="../api/download-letter.php?id=${escapeHtml(String(l.id))}&amp;doc=acceptance" target="_blank" class="px-4 py-2 min-h-[2.5rem] inline-flex items-center bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 rounded-lg text-xs font-medium transition-colors no-underline">Tải phiếu BM12</a>`;
            }
        }
    } catch (e) { content.innerHTML = `<p class="py-12 text-center text-rose-600 dark:text-rose-400 font-medium text-sm">${escapeHtml(e.message)}</p>`; }
}
function closeModal() { document.getElementById('detailModal').classList.add('hidden'); }
switchTab('pending');
</script>

<style>
    .animate-entrance { animation: entrance 0.18s cubic-bezier(0.22, 1, 0.36, 1) forwards; }
    @keyframes entrance { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
    .custom-scrollbar::-webkit-scrollbar { width: 4px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
</style>

<?php include '../includes/footer.php'; ?>
