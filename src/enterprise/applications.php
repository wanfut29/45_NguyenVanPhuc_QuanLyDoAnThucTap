<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../services/NotificationService.php';
require_once '../controllers/EnterpriseTopicController.php';

checkRole(['enterprise']);

require_once __DIR__ . '/../services/EnterpriseResourceAuthorization.php';
$enterpriseContext = EnterpriseResourceAuthorization::context($conn);

use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

$enterpriseId = $enterpriseContext->enterpriseId;
$page_title = 'Quản lý Ứng tuyển B2B';
$topicController = new EnterpriseTopicController($conn);

// 1. Xử lý Phê duyệt/Từ chối qua POST để hỗ trợ feedback
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_type'])) {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        setFlash('error', 'Lỗi bảo mật: Token CSRF không hợp lệ hoặc đã hết hạn.');
        redirect('applications.php');
    }
    $id = (int)$_POST['application_id'];
    $status = ($_POST['action_type'] === 'approve') ? 'approved' : 'rejected';
    $feedback = $_POST['feedback'] ?? '';

    try {
        (new \SmartThesis\Modules\Registration\Infrastructure\SqlEnterpriseInternshipWorkflow($conn))->decide($enterpriseContext->accountId, $id, $status, $feedback);
        setFlash('success', 'Đã cập nhật trạng thái ứng tuyển và gửi thông báo.');
    } catch (Exception $e) {
        setFlash('error', $e->getMessage());
    }
    redirect('applications.php');
}

// 2. Bộ lọc & Tìm kiếm
$topic_filter = $_GET['topic_id'] ?? '';
$search_query = $_GET['search'] ?? '';

$params = [$enterpriseId];
$where_clauses = ["t.enterprise_id = ?"];

if ($topic_filter) {
    $where_clauses[] = "t.id = ?";
    $params[] = $topic_filter;
}

if ($search_query) {
    $where_clauses[] = "(u.full_name LIKE ? OR u.username LIKE ?)";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
}

$where_sql = implode(" AND ", $where_clauses);

// 3. Lấy danh sách ứng tuyển (không trả về GPA học vụ nội bộ cho doanh nghiệp bên ngoài)
$applications = fetchAll("
    SELECT ta.*, t.title as topic_title, u.full_name as student_name, u.email as student_email, u.username as student_code,
           u.class_name as student_class, l.full_name as lecturer_name, u.skills as student_skills
    FROM topic_applications ta
    JOIN enterprise_topics t ON ta.topic_id = t.id
    JOIN users u ON ta.student_id = u.id
    LEFT JOIN users l ON ta.lecturer_id = l.id
    WHERE $where_sql
    ORDER BY ta.application_date DESC
", $params);

// Lấy danh sách đề tài để làm bộ lọc
$my_topics = fetchAll("SELECT id, title FROM enterprise_topics WHERE enterprise_id = ?", [$enterpriseId]);

$totalAppsCount = count($applications);
$pendingAppsCount = 0;
$approvedAppsCount = 0;
$rejectedAppsCount = 0;
foreach ($applications as $appRow) {
    $st = (string)($appRow['enterprise_status'] ?? 'pending');
    if ($st === 'approved') {
        $approvedAppsCount++;
    } elseif ($st === 'rejected') {
        $rejectedAppsCount++;
    } else {
        $pendingAppsCount++;
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">
        <header class="flex flex-col md:items-end justify-between gap-4 pt-1 md:flex-row">
            <div class="min-w-0">
                <div class="flex items-center gap-2 text-xs font-medium text-blue-700 dark:text-blue-400 mb-1.5">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">person_search</span>
                    <span>Tiếp nhận ứng viên · <?= (int)$totalAppsCount ?> hồ sơ</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Quản lý nguyện vọng ứng tuyển</h1>
                <p class="text-slate-600 dark:text-slate-400 mt-1 font-normal text-xs sm:text-sm max-w-2xl mb-0">Đánh giá năng lực và xét duyệt sinh viên ứng tuyển vào các dự án doanh nghiệp.</p>
            </div>
        </header>

        <!-- 4-Column KPI Row -->
        <div class="st-kpi-grid st-kpi-grid-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
                <div class="st-kpi-head">
                    <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Tổng ứng tuyển</span>
                    <span class="st-kpi-icon bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400">
                        <span class="material-symbols-outlined" aria-hidden="true">folder_shared</span>
                    </span>
                </div>
                <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= (int)$totalAppsCount ?></div>
                <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Hồ sơ ứng tuyển B2B đã nộp</p>
            </div>

            <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
                <div class="st-kpi-head">
                    <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Đã tiếp nhận</span>
                    <span class="st-kpi-icon bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400">
                        <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
                    </span>
                </div>
                <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= (int)$approvedAppsCount ?></div>
                <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Ứng viên đã được doanh nghiệp duyệt</p>
            </div>

            <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
                <div class="st-kpi-head">
                    <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Từ chối</span>
                    <span class="st-kpi-icon bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-400">
                        <span class="material-symbols-outlined" aria-hidden="true">cancel</span>
                    </span>
                </div>
                <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= (int)$rejectedAppsCount ?></div>
                <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Hồ sơ chưa phù hợp vị trí</p>
            </div>

            <div class="st-kpi-card bg-slate-900 text-white border border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
                <div class="st-kpi-head">
                    <span class="st-kpi-label text-xs font-medium text-slate-400">Chờ phê duyệt</span>
                    <span class="st-kpi-icon bg-white/10 text-blue-400">
                        <span class="material-symbols-outlined" aria-hidden="true">pending_actions</span>
                    </span>
                </div>
                <div class="st-kpi-value text-white font-headline tabular-nums"><?= (int)$pendingAppsCount ?></div>
                <p class="st-kpi-sub text-slate-400">Hồ sơ ứng viên cần phản hồi</p>
            </div>
        </div>

        <!-- Filters Bar -->
        <div class="bg-white dark:bg-slate-900 p-4 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800 flex flex-wrap items-center gap-3">
            <form action="" method="GET" class="flex flex-wrap items-center gap-3 w-full">
                <div class="flex-1 min-w-[240px] relative">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-[20px]" aria-hidden="true">search</span>
                    <label for="appSearchInput" class="sr-only">Tìm tên sinh viên hoặc mã số</label>
                    <input id="appSearchInput" type="text" name="search" value="<?= htmlE($search_query) ?>" aria-label="Tìm tên sinh viên hoặc mã số" placeholder="Tìm tên sinh viên hoặc mã số..." class="w-full pl-11 pr-4 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 text-sm font-medium text-slate-900 dark:text-slate-100">
                </div>
                <div class="min-w-[220px] w-full sm:w-auto">
                    <label for="appTopicFilter" class="sr-only">Lọc theo đề tài</label>
                    <select id="appTopicFilter" name="topic_id" aria-label="Lọc theo đề tài" class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 text-sm font-medium text-slate-900 dark:text-slate-100">
                        <option value="">Tất cả đề tài</option>
                        <?php foreach($my_topics as $t): ?>
                            <option value="<?= $t['id'] ?>" <?= $topic_filter == $t['id'] ? 'selected' : '' ?>><?= htmlE($t['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="min-h-[2.5rem] px-5 py-2.5 bg-blue-700 hover:bg-blue-600 text-white rounded-lg font-medium text-xs transition-colors shadow-sm border border-blue-700">
                    Lọc dữ liệu
                </button>
                <?php if($search_query || $topic_filter): ?>
                    <a href="applications.php" class="min-h-[2.5rem] inline-flex items-center px-4 py-2 text-slate-500 dark:text-slate-400 font-medium text-xs hover:text-slate-900 dark:hover:text-white transition-colors no-underline">Xóa lọc</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[680px] text-left table-auto">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-xs font-medium text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-700">
                        <tr>
                            <th class="px-6 py-3.5">Ứng viên và năng lực</th>
                            <th class="px-6 py-3.5">Đề tài và GVHD</th>
                            <th class="px-6 py-3.5 text-center">AI Match</th>
                            <th class="px-6 py-3.5">Trạng thái</th>
                            <th class="px-6 py-3.5 text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        <?php foreach ($applications as $app):
                            $status_cfg = [
                                'pending' => ['label' => 'Đang chờ', 'class' => 'bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400 border-amber-200 dark:border-amber-800', 'dot' => 'bg-amber-500'],
                                'approved' => ['label' => 'Đã duyệt', 'class' => 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border-emerald-200 dark:border-emerald-800', 'dot' => 'bg-emerald-600'],
                                'rejected' => ['label' => 'Từ chối', 'class' => 'bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-400 border-rose-200 dark:border-rose-800', 'dot' => 'bg-rose-600']
                            ][$app['enterprise_status']];
                        ?>
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3.5">
                                    <div class="w-10 h-10 rounded-lg bg-slate-900 dark:bg-slate-800 text-white flex items-center justify-center font-semibold text-sm border border-slate-800 dark:border-slate-700 shrink-0">
                                        <?= htmlE(mb_strtoupper(mb_substr(trim((string)($app['student_name'] ?? 'S')), 0, 1, 'UTF-8'), 'UTF-8')) ?>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-semibold text-slate-900 dark:text-white text-sm mb-1 truncate"><?= htmlE($app['student_name']) ?></p>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="px-2 py-0.5 bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 rounded-md text-xs font-medium border border-blue-200 dark:border-slate-700"><?= htmlE($app['student_class'] ?: 'Ứng viên') ?></span>
                                            <span class="text-xs font-mono text-slate-500 dark:text-slate-400 tabular-nums"><?= htmlE($app['student_code']) ?></span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <p class="text-sm font-medium text-slate-900 dark:text-white mb-1 leading-snug"><?= htmlE($app['topic_title']) ?></p>
                                <div class="flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400">
                                    <span class="material-symbols-outlined text-[15px]" aria-hidden="true">person_outline</span>
                                    <span>GVHD: <?= htmlE($app['lecturer_name'] ?? 'N/A') ?></span>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex flex-col items-center">
                                    <div class="w-14 h-14 relative flex items-center justify-center">
                                        <svg class="w-full h-full -rotate-90" viewBox="0 0 64 64">
                                            <circle cx="32" cy="32" r="26" fill="transparent" stroke="currentColor" stroke-width="4" class="text-slate-100 dark:text-slate-700" />
                                            <circle cx="32" cy="32" r="26" fill="transparent" stroke="currentColor" stroke-width="4" stroke-dasharray="<?= (2 * 3.14 * 26) ?>" stroke-dashoffset="<?= (2 * 3.14 * 26) * (1 - $app['match_score']/100) ?>" class="text-blue-700 dark:text-blue-400" stroke-linecap="round" />
                                        </svg>
                                        <span class="absolute text-xs font-mono font-semibold text-slate-900 dark:text-white tabular-nums"><?= (int)$app['match_score'] ?>%</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md text-xs font-medium border <?= $status_cfg['class'] ?>">
                                    <span class="w-1.5 h-1.5 rounded-full <?= $status_cfg['dot'] ?>"></span>
                                    <?= $status_cfg['label'] ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="flex justify-end gap-2">
                                    <button type="button" data-app-profile="<?= htmlE(json_encode($app, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE)) ?>" aria-label="Xem hồ sơ chi tiết của <?= htmlE($app['student_name']) ?>" class="btn-show-profile w-10 h-10 rounded-lg bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-900 hover:text-white transition-colors flex items-center justify-center border border-slate-200 dark:border-slate-700" title="Xem hồ sơ chi tiết">
                                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">visibility</span>
                                    </button>
                                    <?php if ($app['enterprise_status'] === 'pending'): ?>
                                        <button type="button" data-app-id="<?= (int)$app['id'] ?>" data-action-type="approve" data-student-name="<?= htmlE($app['student_name']) ?>" aria-label="Phê duyệt ứng viên <?= htmlE($app['student_name']) ?>" class="btn-decision-modal w-10 h-10 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 hover:bg-emerald-600 hover:text-white transition-colors flex items-center justify-center border border-emerald-200 dark:border-emerald-800" title="Phê duyệt ứng viên">
                                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">check_circle</span>
                                        </button>
                                        <button type="button" data-app-id="<?= (int)$app['id'] ?>" data-action-type="reject" data-student-name="<?= htmlE($app['student_name']) ?>" aria-label="Từ chối ứng viên <?= htmlE($app['student_name']) ?>" class="btn-decision-modal w-10 h-10 rounded-lg bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-400 hover:bg-rose-600 hover:text-white transition-colors flex items-center justify-center border border-rose-200 dark:border-rose-800" title="Từ chối ứng viên">
                                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">cancel</span>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>

                        <?php if (empty($applications)): ?>
                            <tr>
                                <td colspan="5" class="px-6 py-16 text-center">
                                    <div class="flex flex-col items-center">
                                        <span class="material-symbols-outlined text-5xl text-slate-300 dark:text-slate-600 mb-3" aria-hidden="true">person_search</span>
                                        <p class="text-base font-semibold text-slate-700 dark:text-slate-200">Không tìm thấy hồ sơ nào</p>
                                        <p class="text-slate-500 dark:text-slate-400 text-xs font-normal mt-1">Vui lòng điều chỉnh bộ lọc hoặc từ khóa tìm kiếm.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
</div>

<!-- Modal: Decision with Feedback -->
<div id="decisionModal" class="fixed inset-0 bg-slate-900/60 z-[200] hidden items-center justify-center p-4 sm:p-6 transition-opacity duration-200">
    <div class="bg-white dark:bg-slate-900 w-full max-w-xl rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
        <form method="POST" id="decisionForm">
            <?= CsrfManager::getFieldHtml() ?>
            <input type="hidden" name="application_id" id="modalAppId">
            <input type="hidden" name="action_type" id="modalActionType">

            <div class="px-6 py-5 border-b border-slate-200 dark:border-slate-800">
                <div class="flex items-center gap-3.5">
                    <div id="modalIconBox" class="w-11 h-11 rounded-lg flex items-center justify-center border border-slate-200 dark:border-slate-700">
                        <span class="material-symbols-outlined text-2xl" id="modalIcon" aria-hidden="true"></span>
                    </div>
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900 dark:text-white" id="modalTitle"></h2>
                        <p class="text-slate-500 dark:text-slate-400 font-medium text-xs mt-0.5" id="modalSubTitle"></p>
                    </div>
                </div>
            </div>

            <div class="p-6 space-y-4">
                <div>
                    <label for="decisionFeedbackInput" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-2">Phản hồi của doanh nghiệp (gửi đến sinh viên)</label>
                    <textarea id="decisionFeedbackInput" name="feedback" rows="4" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 text-sm text-slate-900 dark:text-slate-100 resize-none" placeholder="Nhập lý do hoặc lời nhắn tiếp nhận..."></textarea>
                </div>
                <div class="p-4 bg-blue-50 dark:bg-blue-950/40 rounded-lg border border-blue-200 dark:border-slate-700 flex gap-3">
                    <span class="material-symbols-outlined text-blue-700 dark:text-blue-400 shrink-0" aria-hidden="true">info</span>
                    <p class="text-xs text-blue-700 dark:text-blue-400 font-normal leading-relaxed">Sau khi xác nhận, hệ thống sẽ gửi thông báo đến sinh viên và chuyển giảng viên hướng dẫn phê duyệt bước cuối.</p>
                </div>
            </div>

            <div class="px-6 py-4 bg-slate-50 dark:bg-slate-800 border-t border-slate-200 dark:border-slate-700 flex justify-end gap-3">
                <button type="button" onclick="closeDecisionModal()" class="min-h-[2.5rem] px-4 py-2 text-slate-600 dark:text-slate-300 font-medium text-xs hover:text-slate-900 dark:hover:text-white transition-colors rounded-lg">Hủy bỏ</button>
                <button type="submit" id="submitBtn" class="min-h-[2.5rem] px-5 py-2 rounded-lg text-white font-medium text-xs transition-colors shadow-sm"></button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Student Profile (Compact) -->
<div id="profileModal" class="fixed inset-0 bg-slate-900/60 z-[200] hidden items-center justify-center p-4 sm:p-6 transition-opacity duration-200">
    <div class="bg-white dark:bg-slate-900 w-full max-w-3xl rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden flex flex-col max-h-[90vh]">
        <div class="relative h-24 bg-slate-900 border-b border-slate-800">
            <button type="button" onclick="closeProfileModal()" aria-label="Đóng hồ sơ ứng viên" class="absolute right-4 top-4 w-10 h-10 rounded-lg bg-white/10 text-white hover:bg-white/20 transition-colors flex items-center justify-center border border-white/10">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
            </button>
        </div>

        <div class="px-6 sm:px-8 -mt-10 relative z-10 flex-1 overflow-y-auto pb-8">
            <div class="flex flex-col gap-5 items-start sm:items-end mb-8 sm:flex-row">
                <div class="w-20 h-20 rounded-xl border-4 border-white dark:border-slate-900 bg-slate-900 dark:bg-slate-800 text-white shadow-sm overflow-hidden flex items-center justify-center shrink-0">
                    <span id="profImg" class="text-2xl font-semibold font-headline">SV</span>
                </div>
                <div class="flex-1 min-w-0 pb-1">
                    <h2 id="profName" class="text-2xl font-semibold text-slate-900 dark:text-white mb-2 truncate"></h2>
                    <div class="flex flex-wrap gap-2">
                        <span id="profCode" class="px-2.5 py-1 bg-slate-900 dark:bg-slate-800 text-white rounded-md text-xs font-mono font-medium"></span>
                        <span id="profClass" class="px-2.5 py-1 bg-blue-700 text-white rounded-md text-xs font-medium"></span>
                        <span id="profEmail" class="px-2.5 py-1 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 rounded-md text-xs font-normal lowercase"></span>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="space-y-6">
                    <div>
                        <h3 class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-3">Năng lực kỹ thuật</h3>
                        <div id="profSkills" class="flex flex-wrap gap-1.5"></div>
                    </div>
                    <div>
                        <h3 class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-3">Độ phù hợp với đề tài</h3>
                        <div class="p-4 bg-slate-50 dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700">
                            <div class="flex justify-between items-baseline mb-2">
                                <span class="text-2xl font-semibold font-mono text-blue-700 dark:text-blue-400 tabular-nums" id="profMatchScore"></span>
                                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Tham khảo AI</span>
                            </div>
                            <div class="h-1.5 w-full bg-slate-200 dark:bg-slate-700 rounded-full overflow-hidden">
                                <div id="profMatchBar" class="h-full bg-blue-700 transition-colors" style="width: 0%"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div>
                    <h3 class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-3">Trạng thái hiện tại</h3>
                    <div id="profStatusBox" class="p-6 rounded-xl border flex flex-col items-center justify-center text-center space-y-3">
                        <span id="profStatusIcon" class="material-symbols-outlined text-4xl" aria-hidden="true"></span>
                        <p id="profStatusLabel" class="text-sm font-medium"></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('click', function (e) {
    const profBtn = e.target.closest('.btn-show-profile');
    if (profBtn) {
        try {
            const payload = JSON.parse(profBtn.getAttribute('data-app-profile') || '{}');
            showProfile(payload);
        } catch (_) {}
        return;
    }
    const decBtn = e.target.closest('.btn-decision-modal');
    if (decBtn) {
        openDecisionModal(
            parseInt(decBtn.getAttribute('data-app-id') || '0', 10) || 0,
            decBtn.getAttribute('data-action-type') || 'reject',
            decBtn.getAttribute('data-student-name') || ''
        );
    }
});

function openDecisionModal(appId, type, studentName) {
    const modal = document.getElementById('decisionModal');
    const title = document.getElementById('modalTitle');
    const subTitle = document.getElementById('modalSubTitle');
    const icon = document.getElementById('modalIcon');
    const iconBox = document.getElementById('modalIconBox');
    const submitBtn = document.getElementById('submitBtn');

    document.getElementById('modalAppId').value = appId;
    document.getElementById('modalActionType').value = type;

    if (type === 'approve') {
        title.innerText = 'Phê duyệt ứng viên';
        subTitle.innerText = studentName;
        icon.innerText = 'check_circle';
        icon.className = 'material-symbols-outlined text-2xl text-emerald-600';
        iconBox.className = 'w-11 h-11 rounded-lg flex items-center justify-center border border-emerald-200 bg-emerald-50';
        submitBtn.innerText = 'Xác nhận phê duyệt';
        submitBtn.className = 'min-h-[40px] px-5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-medium text-xs shadow-sm transition-colors';
    } else {
        title.innerText = 'Từ chối ứng viên';
        subTitle.innerText = studentName;
        icon.innerText = 'cancel';
        icon.className = 'material-symbols-outlined text-2xl text-rose-600';
        iconBox.className = 'w-11 h-11 rounded-lg flex items-center justify-center border border-rose-200 bg-rose-50';
        submitBtn.innerText = 'Xác nhận từ chối';
        submitBtn.className = 'min-h-[40px] px-5 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-medium text-xs shadow-sm transition-colors';
    }

    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeDecisionModal() {
    const modal = document.getElementById('decisionModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function showProfile(app) {
    if (!app || typeof app !== 'object') return;
    document.getElementById('profName').innerText = app.student_name || '';
    document.getElementById('profCode').innerText = app.student_code || '';
    document.getElementById('profClass').innerText = app.student_class || 'Sinh viên';
    document.getElementById('profEmail').innerText = app.student_email || '';
    document.getElementById('profImg').innerText = String(app.student_name || 'SV').trim().charAt(0).toUpperCase();
    document.getElementById('profMatchScore').innerText = parseInt(app.match_score || 0) + '%';
    document.getElementById('profMatchBar').style.width = parseInt(app.match_score || 0) + '%';

    // Skills
    const skillBox = document.getElementById('profSkills');
    skillBox.innerHTML = '';
    if (app.student_skills) {
        String(app.student_skills).split(',').map(s => s.trim()).filter(Boolean).forEach(skill => {
            const span = document.createElement('span');
            span.className = 'px-2.5 py-1 bg-slate-100 text-slate-700 rounded-md text-xs font-medium border border-slate-200';
            span.innerText = skill;
            skillBox.appendChild(span);
        });
    }

    // Status
    const statusBox = document.getElementById('profStatusBox');
    const statusIcon = document.getElementById('profStatusIcon');
    const statusLabel = document.getElementById('profStatusLabel');

    if (app.enterprise_status === 'pending') {
        statusBox.className = 'p-6 rounded-xl border border-amber-200 bg-amber-50 flex flex-col items-center justify-center text-center space-y-3 text-amber-700';
        statusIcon.innerText = 'hourglass_empty';
        statusLabel.innerText = 'Đang chờ xét duyệt';
    } else if (app.enterprise_status === 'approved') {
        statusBox.className = 'p-6 rounded-xl border border-emerald-200 bg-emerald-50 flex flex-col items-center justify-center text-center space-y-3 text-emerald-700';
        statusIcon.innerText = 'verified_user';
        statusLabel.innerText = 'Hồ sơ đã được bạn chấp nhận';
    } else {
        statusBox.className = 'p-6 rounded-xl border border-rose-200 bg-rose-50 flex flex-col items-center justify-center text-center space-y-3 text-rose-700';
        statusIcon.innerText = 'report';
        statusLabel.innerText = 'Hồ sơ đã bị từ chối';
    }

    document.getElementById('profileModal').classList.remove('hidden');
    document.getElementById('profileModal').classList.add('flex');
}

function closeProfileModal() {
    document.getElementById('profileModal').classList.add('hidden');
    document.getElementById('profileModal').classList.remove('flex');
}

// Background click to close
window.onclick = function(event) {
    if (event.target.id === 'decisionModal') closeDecisionModal();
    if (event.target.id === 'profileModal') closeProfileModal();
}
</script>

<?php include '../includes/footer.php'; ?>
