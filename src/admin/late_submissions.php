<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/AuditService.php';
require_once '../services/NotificationService.php';

checkRoles(['secretary', 'admin', 'dean']);

use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

$page_title = 'Xử lý Trễ hạn Đề cương';

// --- ACTIONS ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        setFlash('error', 'Lỗi bảo mật: Token CSRF không hợp lệ hoặc đã hết hạn.');
        redirect('late_submissions.php');
    }
    $action = $_POST['action'] ?? '';
    $reg_id = (int)($_POST['reg_id'] ?? 0);

    if ($action === 'extend' && $reg_id) {
        $new_deadline = $_POST['new_deadline'] . " 23:59:59";
        $extendResult = \SmartThesis\Modules\Submission\Presentation\SubmissionBridge::extendOutlineDeadline(
            $reg_id,
            $new_deadline,
            currentUser(),
            [$_SESSION['role'] ?? 'admin']
        );
        
        if ($extendResult->isSuccess()) {
            $reg = (array)$extendResult->getData();
            NotificationService::send($reg['student_id'], 'info', 'Gia hạn nộp Đề cương', "Giáo vụ đã gia hạn thời gian nộp đề cương cho bạn đến ngày " . date('d/m/Y', strtotime($new_deadline)), 'student/my-registration.php');
            setFlash('success', 'Đã gia hạn thành công cho sinh viên.');
        } else {
            setFlash('error', $extendResult->getMessage());
        }
    }

    if ($action === 'cancel' && $reg_id) {
        $cancelResult = \SmartThesis\Modules\Submission\Presentation\SubmissionBridge::cancelLateOutline(
            $reg_id,
            currentUser(),
            [$_SESSION['role'] ?? 'admin']
        );
        
        if ($cancelResult->isSuccess()) {
            $reg = (array)$cancelResult->getData();
            NotificationService::send($reg['student_id'], 'error', 'Hủy tư cách Đồ án', "Do quá hạn nộp đề cương quy định, đơn đăng ký đề tài '{$reg['title']}' của bạn đã bị hủy.", 'student/my-registration.php');
            setFlash('warning', 'Đã hủy đăng ký của sinh viên do trễ hạn.');
        } else {
            setFlash('error', $cancelResult->getMessage());
        }
    } elseif (($_POST['action'] ?? '') === 'reject_extension') {
        require_once __DIR__ . '/../services/AuditService.php';
        require_once __DIR__ . '/../services/NotificationService.php';
        $targetRegId = (int)($_POST['reg_id'] ?? 0);
        $reason = trim((string)($_POST['reject_reason'] ?? ''));
        if ($targetRegId <= 0 || $reason === '') {
            setFlash('error', 'Vui lòng nhập đầy đủ lý do từ chối gia hạn đề cương.');
        } else {
            $regInfo = fetchOne("SELECT id, student_id, status FROM registrations WHERE id = ?", [$targetRegId]);
            if (!$regInfo) {
                setFlash('error', 'Không tìm thấy hồ sơ đăng ký hợp lệ.');
            } else {
                $settingKey = 'outline_extension_rejected_reg_' . $targetRegId;
                $payloadJson = json_encode([
                    'reason' => $reason,
                    'rejected_by' => (int)currentUser(),
                    'rejected_at' => date('Y-m-d H:i:s'),
                ], JSON_UNESCAPED_UNICODE);
                $existingKey = fetchOne("SELECT setting_key FROM system_settings WHERE setting_key = ?", [$settingKey]);
                if ($existingKey) {
                    execute("UPDATE system_settings SET setting_value = ? WHERE setting_key = ?", [$payloadJson, $settingKey]);
                } else {
                    execute("INSERT INTO system_settings (setting_key, setting_value, description) VALUES (?, ?, ?)", [$settingKey, $payloadJson, 'Từ chối gia hạn đề cương']);
                }
                AuditService::log('REJECT_OUTLINE_EXTENSION', 'registrations', $targetRegId, ['status' => $regInfo['status']], ['reason' => $reason]);
                NotificationService::send(
                    (int)$regInfo['student_id'],
                    'warning',
                    'Yêu cầu gia hạn đề cương bị từ chối',
                    "Yêu cầu gia hạn nộp đề cương cho hồ sơ #{$targetRegId} chưa được chấp thuận. Lý do: {$reason}",
                    '/student/topics.php'
                );
                setFlash('warning', 'Đã ghi nhận từ chối gia hạn đề cương và gửi thông báo cho sinh viên (hồ sơ đăng ký được giữ nguyên).');
            }
        }
    }
    
    redirect('late_submissions.php');
}

// --- DATA FETCHING ---
// Lấy Deadlines của hệ thống (không tự bịa mốc +14 ngày nếu chưa cấu hình)
$deadline_thesis_row = fetchOne("SELECT setting_value FROM system_settings WHERE setting_key = 'deadline_thesis'");
$deadline_internship_row = fetchOne("SELECT setting_value FROM system_settings WHERE setting_key = 'deadline_internship'");

$deadline_thesis = !empty($deadline_thesis_row['setting_value']) ? $deadline_thesis_row['setting_value'] : null;
$deadline_internship = !empty($deadline_internship_row['setting_value']) ? $deadline_internship_row['setting_value'] : null;

$now = date('Y-m-d H:i:s');

// Lấy danh sách SV chưa nộp đề cương (hoặc đang chờ liêm chính) và đã quá hạn
$late_students = fetchAll("
    SELECT r.id, r.registration_date, r.outline_status,
           ss.setting_value AS outline_deadline,
           s.full_name as student_name, s.username as mssv, s.email,
           l.full_name as lecturer_name, t.title, t.type as topic_type
    FROM registrations r
    JOIN users s ON r.student_id = s.id
    JOIN users l ON r.lecturer_id = l.id
    JOIN topics t ON r.topic_id = t.id
    LEFT JOIN system_settings ss ON ss.setting_key = CONCAT('outline_deadline_reg_', r.id)
    WHERE r.section_id IS NULL
      AND t.type IN ('thesis', 'internship')
      AND r.outline_status IN ('none', 'pending')
      AND r.status = 'approved'
    ORDER BY r.registration_date ASC
");

// Lọc lại những SV thực sự trễ hạn theo hạn cá nhân hoặc cấu hình hệ thống
$overdue_list = array_filter($late_students, function($r) use ($now, $deadline_thesis, $deadline_internship) {
    $deadline = !empty($r['outline_deadline'])
        ? $r['outline_deadline']
        : (($r['topic_type'] === 'thesis') ? $deadline_thesis : $deadline_internship);
    if (empty($deadline)) {
        return false;
    }
    return $now > $deadline;
});

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-5 pb-12 min-w-0">
    <header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1">
        <div class="min-w-0">
            <div class="flex items-center gap-1.5 text-xs font-medium text-primary dark:text-blue-400 mb-1">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">emergency</span>
                <span>Hành chính &amp; Kỷ luật Học vụ</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline leading-tight m-0">Xử lý trễ hạn đề cương</h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1 font-normal mb-0">Giám sát sinh viên đã quá hạn nộp tài liệu giai đoạn 1.</p>
        </div>
    </header>

    <!-- Compact KPI Bento Grid -->
    <div class="st-kpi-grid" data-kpi-grid>
        <div class="st-kpi-card bg-slate-900 text-white border border-slate-800 relative overflow-hidden shadow-sm" data-kpi-card="overdue_count">
            <div class="st-kpi-metric-row relative z-10">
                <div class="st-kpi-icon bg-rose-500/20 text-rose-300">
                    <span class="material-symbols-outlined" aria-hidden="true">emergency</span>
                </div>
                <div class="min-w-0">
                    <h2 class="st-kpi-value text-white tabular-nums"><?= count($overdue_list) ?></h2>
                    <p class="st-kpi-label text-slate-400 mt-1">Ca trễ hạn cần xử lý</p>
                </div>
            </div>
        </div>

        <div class="st-kpi-card bg-white border border-slate-200" data-kpi-card="deadline_thesis">
            <div class="st-kpi-metric-row">
                <div class="st-kpi-icon bg-blue-50 text-blue-600">
                    <span class="material-symbols-outlined" aria-hidden="true">history_edu</span>
                </div>
                <div class="min-w-0">
                    <h2 class="st-kpi-value text-slate-900 tabular-nums"><?= $deadline_thesis ? date('d/m/Y', strtotime($deadline_thesis)) : 'Chưa cấu hình' ?></h2>
                    <p class="st-kpi-label text-slate-500 mt-1">Deadline Đồ án mặc định</p>
                </div>
            </div>
        </div>

        <div class="st-kpi-card bg-white border border-slate-200" data-kpi-card="deadline_internship">
            <div class="st-kpi-metric-row">
                <div class="st-kpi-icon bg-emerald-50 text-emerald-600">
                    <span class="material-symbols-outlined" aria-hidden="true">corporate_fare</span>
                </div>
                <div class="min-w-0">
                    <h3 class="st-kpi-value text-slate-900 tabular-nums"><?= $deadline_internship ? date('d/m/Y', strtotime($deadline_internship)) : 'Chưa cấu hình' ?></h3>
                    <p class="st-kpi-label text-slate-500 mt-1">Deadline Thực tập mặc định</p>
                </div>
            </div>
        </div>
    </div>

    <?php if (hasFlash('success')): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl p-3 flex items-center gap-2.5 mb-4">
            <span class="material-symbols-outlined text-emerald-600 text-[20px]" aria-hidden="true">check_circle</span>
            <span class="font-medium text-sm"><?= htmlE(getFlash('success')) ?></span>
        </div>
    <?php endif; ?>
    <?php if (hasFlash('warning')): ?>
        <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl p-3 flex items-center gap-2.5 mb-4">
            <span class="material-symbols-outlined text-rose-600 text-[20px]" aria-hidden="true">report</span>
            <span class="font-medium text-sm"><?= htmlE(getFlash('warning')) ?></span>
        </div>
    <?php endif; ?>
    <?php if (hasFlash('error')): ?>
        <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl p-3 flex items-center gap-2.5 mb-4">
            <span class="material-symbols-outlined text-rose-600 text-[20px]" aria-hidden="true">error</span>
            <span class="font-medium text-sm"><?= htmlE(getFlash('error')) ?></span>
        </div>
    <?php endif; ?>

    <?php
    $lateCounts = ['all' => count($overdue_list), 'thesis' => 0, 'internship' => 0, 'severe' => 0, 'custom' => 0];
    foreach ($overdue_list as $cntItem) {
        if (($cntItem['topic_type'] ?? '') === 'internship') {
            $lateCounts['internship']++;
        } else {
            $lateCounts['thesis']++;
        }
        $dl = !empty($cntItem['outline_deadline'])
            ? $cntItem['outline_deadline']
            : ((($cntItem['topic_type'] ?? '') === 'thesis') ? $deadline_thesis : $deadline_internship);
        $dDays = max(0, (int) floor((time() - strtotime((string)$dl)) / 86400));
        if ($dDays >= 7) {
            $lateCounts['severe']++;
        }
        if (!empty($cntItem['outline_deadline'])) {
            $lateCounts['custom']++;
        }
    }
    ?>

    <?php if (!empty($overdue_list)): ?>
    <!-- Sticky Filter & Search Toolbar -->
    <div class="sticky top-4 z-40 bg-white/95 backdrop-blur-sm p-2.5 rounded-xl border border-slate-200 shadow-sm flex flex-col xl:flex-row items-center justify-between gap-2.5 mb-4 min-w-0 max-w-full">
        <div class="flex items-center gap-1 p-1 bg-slate-100 rounded-lg border border-slate-200 overflow-x-auto no-scrollbar w-full xl:w-auto xl:shrink-0 max-w-full">
            <button type="button" onclick="window.setLateFilter('all')" id="late-tab-all" class="late-seg-btn px-3 py-1.5 rounded-md text-xs font-medium bg-white text-slate-900 shadow-sm transition-colors whitespace-nowrap border-none cursor-pointer">
                Tất cả (<?= (int)$lateCounts['all'] ?>)
            </button>
            <button type="button" onclick="window.setLateFilter('thesis')" id="late-tab-thesis" class="late-seg-btn px-3 py-1.5 rounded-md text-xs font-medium text-slate-500 hover:text-slate-900 bg-transparent transition-colors whitespace-nowrap border-none cursor-pointer">
                Đồ án (<?= (int)$lateCounts['thesis'] ?>)
            </button>
            <button type="button" onclick="window.setLateFilter('internship')" id="late-tab-internship" class="late-seg-btn px-3 py-1.5 rounded-md text-xs font-medium text-slate-500 hover:text-slate-900 bg-transparent transition-colors whitespace-nowrap border-none cursor-pointer">
                Thực tập (<?= (int)$lateCounts['internship'] ?>)
            </button>
            <button type="button" onclick="window.setLateFilter('severe')" id="late-tab-severe" class="late-seg-btn px-3 py-1.5 rounded-md text-xs font-medium text-slate-500 hover:text-slate-900 bg-transparent transition-colors whitespace-nowrap border-none cursor-pointer">
                Trễ &ge; 7 ngày (<?= (int)$lateCounts['severe'] ?>)
            </button>
            <button type="button" onclick="window.setLateFilter('custom')" id="late-tab-custom" class="late-seg-btn px-3 py-1.5 rounded-md text-xs font-medium text-slate-500 hover:text-slate-900 bg-transparent transition-colors whitespace-nowrap border-none cursor-pointer">
                Gia hạn riêng (<?= (int)$lateCounts['custom'] ?>)
            </button>
        </div>

        <input type="hidden" id="lateFilterInput" value="all">

        <div class="flex items-center gap-2 w-full xl:w-auto xl:flex-1 min-w-0 justify-end">
            <div class="relative flex-1 min-w-0 xl:max-w-sm">
                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-[17px] pointer-events-none" aria-hidden="true">search</span>
                <input type="search" id="lateSearchInput" oninput="window.filterLateCards()" aria-label="Tìm kiếm sinh viên, MSSV, đề tài hoặc GVHD" placeholder="Tìm tên SV, MSSV, đề tài, GVHD..."
                       class="w-full pl-9 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-xs font-medium text-slate-800 outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary transition-colors">
            </div>
            <button type="button" onclick="window.resetLateFilters()" aria-label="Đặt lại bộ lọc" title="Đặt lại bộ lọc" class="w-9 h-9 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 hover:text-slate-900 flex items-center justify-center shrink-0 border border-slate-200 cursor-pointer transition-colors">
                <span class="material-symbols-outlined text-[17px]" aria-hidden="true">refresh</span>
            </button>
        </div>
    </div>
    <?php endif; ?>

    <!-- Compact Late Submissions Grid -->
    <div class="st-record-grid" data-record-grid>
        <?php if (empty($overdue_list)): ?>
            <div class="st-empty-state col-span-full bg-white border border-dashed border-slate-200 rounded-xl text-center shadow-sm">
                <div class="w-11 h-11 bg-emerald-50 text-emerald-600 rounded-lg border border-emerald-200 flex items-center justify-center mx-auto mb-3">
                    <span class="material-symbols-outlined text-[24px]" aria-hidden="true">verified_user</span>
                </div>
                <h3 class="text-lg font-semibold text-slate-900 mb-1 leading-tight">Không có hồ sơ trễ hạn</h3>
                <p class="text-sm text-slate-500 font-normal mb-0">Chưa ghi nhận sinh viên nào đang quá hạn nộp đề cương theo mốc cấu hình hiện hành.</p>
            </div>
        <?php else: ?>
            <?php
            $severityStyles = [
                'rose' => ['bar' => 'bg-rose-500', 'badge' => 'bg-rose-50 text-rose-700 border border-rose-200'],
                'amber' => ['bar' => 'bg-amber-500', 'badge' => 'bg-amber-50 text-amber-800 border border-amber-200'],
                'orange' => ['bar' => 'bg-orange-500', 'badge' => 'bg-orange-50 text-orange-700 border border-orange-200'],
            ];
            foreach ($overdue_list as $o):
                $deadline = !empty($o['outline_deadline']) ? $o['outline_deadline'] : (($o['topic_type'] === 'thesis') ? $deadline_thesis : $deadline_internship);
                $overdue_days = max(0, (int) floor((time() - strtotime($deadline)) / 86400));
                $severityKey = $overdue_days >= 7 ? 'rose' : ($overdue_days >= 3 ? 'amber' : 'orange');
                $sev = $severityStyles[$severityKey];
                $rawName = trim((string)($o['student_name'] ?? ''));
                $avatarChar = $rawName !== '' ? mb_strtoupper(mb_substr($rawName, 0, 1, 'UTF-8'), 'UTF-8') : '?';
                $rawTitle = (string)($o['title'] ?? '');
                $isLongTitle = mb_strlen($rawTitle, 'UTF-8') > 75;
                $titleDomId = 'topic-title-' . (int)$o['id'];
                $cancelAria = 'Hủy đăng ký do trễ hạn của ' . $rawName;
                $searchBlob = mb_strtolower($rawName . ' ' . ($o['mssv'] ?? '') . ' ' . $rawTitle . ' ' . ($o['lecturer_name'] ?? ''), 'UTF-8');
            ?>
            <article class="st-record-card relative overflow-hidden"
                     data-record-card
                     data-reg-id="<?= (int)$o['id'] ?>"
                     data-track="<?= htmlE((string)($o['topic_type'] ?? 'thesis')) ?>"
                     data-days="<?= (int)$overdue_days ?>"
                     data-source="<?= !empty($o['outline_deadline']) ? 'custom' : 'default' ?>"
                     data-search="<?= htmlE($searchBlob) ?>">
                <div class="absolute top-0 left-0 h-1 w-full <?= $sev['bar'] ?>" aria-hidden="true"></div>

                <!-- Header: Identity cluster + lateness badge -->
                <div class="st-record-head">
                    <div class="st-identity-cluster">
                        <div class="st-avatar bg-slate-900 text-white" aria-hidden="true">
                            <?= htmlE($avatarChar) ?>
                        </div>
                        <div class="st-identity-meta">
                            <h4 class="st-identity-name"><?= htmlE($o['student_name']) ?></h4>
                            <p class="st-identity-sub">MSSV: <?= htmlE($o['mssv']) ?></p>
                        </div>
                    </div>
                    <span class="st-status-badge <?= $sev['badge'] ?>">
                        Trễ <?= (int)$overdue_days ?> ngày
                    </span>
                </div>

                <!-- Nested Topic Block -->
                <div class="st-topic-block">
                    <div class="st-topic-kicker-row">
                        <span class="st-topic-kicker">Đề tài · <?= ($o['topic_type'] ?? '') === 'internship' ? 'Thực tập' : 'Đồ án' ?></span>
                    </div>
                    <h5 id="<?= htmlE($titleDomId) ?>" class="st-topic-title<?= $isLongTitle ? ' is-clamped' : '' ?>"><?= htmlE($rawTitle) ?></h5>
                    <?php if ($isLongTitle): ?>
                        <button type="button" class="st-topic-toggle" aria-expanded="false" aria-controls="<?= htmlE($titleDomId) ?>" onclick="window.toggleTopicTitle(this)">Xem toàn văn</button>
                    <?php endif; ?>
                    <p class="st-topic-advisor">GVHD: <?= htmlE($o['lecturer_name']) ?></p>
                </div>

                <!-- Deadline & Source Row -->
                <div class="st-deadline-row">
                    <span class="st-deadline-value">
                        <span class="material-symbols-outlined text-[15px] text-slate-400" aria-hidden="true">event</span>
                        Hạn nộp: <?= date('d/m/Y', strtotime($deadline)) ?>
                    </span>
                    <span class="st-deadline-source px-2 py-0.5 rounded-md border <?= !empty($o['outline_deadline']) ? 'bg-purple-50 text-purple-700 border-purple-200' : 'bg-slate-50 text-slate-600 border-slate-200' ?>">
                        <?= !empty($o['outline_deadline']) ? 'Gia hạn riêng' : 'Mặc định hệ thống' ?>
                    </span>
                </div>

                <!-- Actions -->
                <div class="st-action-bar">
                    <button type="button"
                            data-student-name="<?= htmlE($o['student_name']) ?>"
                            onclick="window.openExtendModal(<?= (int)$o['id'] ?>, this.getAttribute('data-student-name'))"
                            class="inline-flex items-center justify-center gap-1.5 min-h-[44px] lg:min-h-[2.375rem] px-3.5 py-2 rounded-lg text-xs font-medium bg-slate-900 text-white hover:bg-primary transition-colors shadow-sm flex-1 sm:flex-initial border-none cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">more_time</span>
                        <span>Gia hạn đặc cách</span>
                    </button>
                    <button type="button"
                            data-student-name="<?= htmlE($o['student_name']) ?>"
                            onclick="window.openRejectExtendModal(<?= (int)$o['id'] ?>, this.getAttribute('data-student-name'))"
                            class="st-btn-ghost min-h-[44px] lg:min-h-0 bg-amber-50 text-amber-800 border border-amber-200 hover:bg-amber-100 transition-colors flex-none">
                        <span class="material-symbols-outlined" aria-hidden="true">event_busy</span>
                        <span>Từ chối gia hạn</span>
                    </button>
                    <form method="POST" onsubmit="return confirm('Xác nhận hủy đăng ký của sinh viên này?');" class="flex-none m-0">
                        <?= CsrfManager::getFieldHtml() ?>
                        <input type="hidden" name="action" value="cancel">
                        <input type="hidden" name="reg_id" value="<?= (int)$o['id'] ?>">
                        <button type="submit"
                                aria-label="<?= htmlE($cancelAria) ?>"
                                title="<?= htmlE($cancelAria) ?>"
                                class="st-btn-icon min-w-[44px] min-h-[44px] lg:min-w-0 lg:min-h-0 bg-white border border-slate-200 text-rose-600 hover:bg-rose-500 hover:text-white hover:border-rose-500 transition-colors">
                            <span class="material-symbols-outlined" aria-hidden="true">person_remove</span>
                        </button>
                    </form>
                </div>
            </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php if (!empty($overdue_list)): ?>
    <div id="lateEmptyFilter" style="display: none;" class="st-empty-state bg-white border border-dashed border-slate-200 rounded-xl text-center shadow-sm mt-4">
        <span class="material-symbols-outlined text-4xl text-slate-300 block mx-auto mb-2" aria-hidden="true">filter_alt_off</span>
        <h2 class="text-base font-semibold text-slate-700 mb-1">Không tìm thấy hồ sơ trễ hạn khớp bộ lọc</h2>
        <button type="button" onclick="window.resetLateFilters()" class="mt-2 px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-medium border border-slate-200 cursor-pointer transition-colors">
            Đặt lại bộ lọc
        </button>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 px-4 py-3 mt-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-slate-500 shadow-sm">
        <div class="flex flex-wrap items-center gap-3">
            <span>
                Hiển thị <strong id="lateVisibleCount" class="text-slate-900 tabular-nums">0</strong> / <strong id="lateTotalCount" class="text-slate-900 tabular-nums"><?= count($overdue_list) ?></strong> ca trễ hạn
            </span>
            <label class="inline-flex items-center gap-1.5 font-medium">
                <span>Mỗi trang:</span>
                <select id="latePageSize" aria-label="Số ca trễ hạn mỗi trang" onchange="window.changeLatePageSize(this.value)" class="px-2 py-1 bg-slate-50 border border-slate-200 rounded-lg text-xs font-medium text-slate-700 cursor-pointer">
                    <option value="18" selected>18</option>
                    <option value="24">24</option>
                    <option value="48">48</option>
                    <option value="all">Tất cả</option>
                </select>
            </label>
        </div>
        <div id="latePagination" class="flex flex-wrap items-center gap-1"></div>
    </div>
    <?php endif; ?>
</div>

<!-- Compact Extend Modal -->
<div id="extendModal" role="dialog" aria-modal="true" aria-labelledby="extendModalTitle" class="hidden fixed inset-0 z-[100] bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl w-full max-w-lg overflow-hidden shadow-md border border-slate-200">
        <div class="px-5 py-4 border-b border-slate-200 flex justify-between items-center bg-slate-50">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 bg-primary text-white rounded-lg flex items-center justify-center">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">event_available</span>
                </div>
                <h3 id="extendModalTitle" class="text-base font-semibold font-headline m-0 text-slate-900 tracking-tight">Gia hạn đặc cách</h3>
            </div>
            <button type="button" onclick="window.closeExtendModal()" aria-label="Đóng hộp thoại gia hạn" title="Đóng hộp thoại" class="st-btn-icon rounded-lg text-slate-500 hover:bg-rose-50 hover:text-rose-600 transition-colors">
                <span class="material-symbols-outlined" aria-hidden="true">close</span>
            </button>
        </div>

        <form method="POST" class="p-5 sm:p-6 space-y-4">
            <?= CsrfManager::getFieldHtml() ?>
            <input type="hidden" name="action" value="extend">
            <input type="hidden" name="reg_id" id="extend_reg_id">

            <div class="flex items-center gap-3 p-3.5 bg-slate-50 rounded-lg border border-slate-200">
                <div class="w-10 h-10 rounded-lg bg-white flex items-center justify-center text-sm font-semibold text-primary border border-slate-200 shrink-0" id="modal_student_avatar">?</div>
                <div class="min-w-0">
                    <p class="text-xs font-medium text-slate-500 mb-0.5">Đặc cách gia hạn cho</p>
                    <p class="text-sm font-semibold text-slate-900 leading-tight break-words mb-0" id="extend_student_name">...</p>
                </div>
            </div>

            <div class="space-y-2">
                <label for="extend_new_deadline" class="block text-xs font-medium text-slate-700">Thời hạn nộp mới (Giai đoạn 1)</label>
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-primary text-[18px]" aria-hidden="true">calendar_today</span>
                    <input id="extend_new_deadline" type="date" name="new_deadline" class="w-full bg-slate-50 border border-slate-200 rounded-lg pl-10 pr-4 py-2.5 text-base font-semibold font-mono tabular-nums text-primary focus:bg-white focus:border-primary outline-none transition-colors" required>
                </div>
                <p class="text-xs text-slate-500 leading-relaxed flex items-start gap-1.5 pt-1 mb-0">
                    <span class="material-symbols-outlined text-[15px] mt-0.5 shrink-0" aria-hidden="true">info</span>
                    <span>Thời gian gia hạn này sẽ được thông báo ngay lập tức đến sinh viên qua Dashboard và thông báo hệ thống.</span>
                </p>
            </div>

            <div class="flex gap-2.5 pt-2">
                <button type="button" onclick="window.closeExtendModal()" class="inline-flex items-center justify-center gap-1.5 min-h-[2.375rem] px-3.5 py-2 rounded-lg text-xs font-medium border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 flex-1 cursor-pointer transition-colors">Hủy bỏ</button>
                <button type="submit" class="inline-flex items-center justify-center gap-1.5 min-h-[2.375rem] px-3.5 py-2 rounded-lg text-xs font-medium bg-slate-900 text-white hover:bg-primary flex-[2] border-none cursor-pointer transition-colors">Xác nhận gia hạn</button>
            </div>
        </form>
    </div>
</div>

<script>
(() => {
    let currentPage = 1;
    let pageSize = 18;

    function renderPagination(totalFiltered, totalPages) {
        const container = document.getElementById('latePagination');
        if (!container) return;
        while (container.firstChild) container.removeChild(container.firstChild);
        if (totalFiltered === 0 || pageSize <= 0 || totalPages <= 1) return;

        const addBtn = (label, target, active = false, disabled = false) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.textContent = label;
            btn.disabled = disabled;
            btn.className = active
                ? 'px-2.5 py-1 rounded-lg text-xs font-medium bg-slate-900 text-white border-none cursor-pointer'
                : 'px-2.5 py-1 rounded-lg text-xs font-medium bg-white text-slate-600 border border-slate-200 hover:bg-slate-100 disabled:opacity-40 cursor-pointer';
            if (!disabled && !active) btn.onclick = () => window.goToLatePage(target);
            container.appendChild(btn);
        };

        addBtn('‹', currentPage - 1, false, currentPage <= 1);
        const start = Math.max(1, currentPage - 2);
        const end = Math.min(totalPages, currentPage + 2);
        if (start > 1) {
            addBtn('1', 1);
            if (start > 2) {
                const dots = document.createElement('span');
                dots.textContent = '…';
                dots.className = 'px-1 text-slate-400';
                container.appendChild(dots);
            }
        }
        for (let p = start; p <= end; p++) {
            addBtn(String(p), p, p === currentPage, false);
        }
        if (end < totalPages) {
            if (end < totalPages - 1) {
                const dots = document.createElement('span');
                dots.textContent = '…';
                dots.className = 'px-1 text-slate-400';
                container.appendChild(dots);
            }
            addBtn(String(totalPages), totalPages);
        }
        addBtn('›', currentPage + 1, false, currentPage >= totalPages);
    }

    function applyFilterAndPaginate(resetToFirst = false) {
        if (resetToFirst) currentPage = 1;
        const filterVal = document.getElementById('lateFilterInput')?.value || 'all';
        const q = (document.getElementById('lateSearchInput')?.value || '').toLowerCase().trim();
        const cards = Array.from(document.querySelectorAll('[data-record-card]'));
        const matched = [];

        cards.forEach(card => {
            const track = card.getAttribute('data-track') || 'thesis';
            const days = parseInt(card.getAttribute('data-days') || '0', 10);
            const source = card.getAttribute('data-source') || 'default';
            const hay = card.getAttribute('data-search') || '';

            const matchSearch = q === '' || hay.includes(q);
            let matchFilter = true;
            if (filterVal === 'thesis') matchFilter = track === 'thesis';
            else if (filterVal === 'internship') matchFilter = track === 'internship';
            else if (filterVal === 'severe') matchFilter = days >= 7;
            else if (filterVal === 'custom') matchFilter = source === 'custom';

            if (matchSearch && matchFilter) matched.push(card);
            else card.style.display = 'none';
        });

        const totalFiltered = matched.length;
        const effectiveSize = pageSize > 0 ? pageSize : Math.max(1, totalFiltered);
        const totalPages = Math.max(1, Math.ceil(totalFiltered / effectiveSize));
        if (currentPage > totalPages) currentPage = totalPages;

        const startIdx = (currentPage - 1) * effectiveSize;
        const endIdx = startIdx + effectiveSize;
        let visibleCount = 0;

        matched.forEach((card, idx) => {
            if (idx >= startIdx && idx < endIdx) {
                card.style.display = '';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });

        const emptyBox = document.getElementById('lateEmptyFilter');
        const gridEl = document.querySelector('[data-record-grid]');
        if (emptyBox) emptyBox.style.display = totalFiltered === 0 ? '' : 'none';
        if (gridEl && cards.length > 0) gridEl.style.display = totalFiltered === 0 ? 'none' : '';

        const visEl = document.getElementById('lateVisibleCount');
        const totEl = document.getElementById('lateTotalCount');
        if (visEl) visEl.textContent = totalFiltered === 0 ? '0' : `${startIdx + 1}–${startIdx + visibleCount}`;
        if (totEl) totEl.textContent = String(totalFiltered);

        renderPagination(totalFiltered, totalPages);
    }

    function setLateFilter(val) {
        const inp = document.getElementById('lateFilterInput');
        if (inp) inp.value = val;
        document.querySelectorAll('.late-seg-btn').forEach(b => {
            b.classList.remove('bg-white', 'text-slate-900', 'shadow-sm');
            b.classList.add('text-slate-500', 'bg-transparent');
        });
        const activeBtn = document.getElementById('late-tab-' + val);
        if (activeBtn) {
            activeBtn.classList.remove('text-slate-500', 'bg-transparent');
            activeBtn.classList.add('bg-white', 'text-slate-900', 'shadow-sm');
        }
        applyFilterAndPaginate(true);
    }

    function filterLateCards() {
        applyFilterAndPaginate(true);
    }

    function resetLateFilters() {
        const s = document.getElementById('lateSearchInput');
        if (s) s.value = '';
        setLateFilter('all');
    }

    function goToLatePage(p) {
        currentPage = Math.max(1, Number(p) || 1);
        applyFilterAndPaginate(false);
    }

    function changeLatePageSize(val) {
        pageSize = val === 'all' ? 0 : Math.max(1, parseInt(val, 10) || 18);
        applyFilterAndPaginate(true);
    }

    function toggleTopicTitle(btn) {
        const targetId = btn.getAttribute('aria-controls');
        const titleEl = targetId ? document.getElementById(targetId) : null;
        if (!titleEl) return;
        const expanded = btn.getAttribute('aria-expanded') === 'true';
        titleEl.classList.toggle('is-clamped', expanded);
        btn.setAttribute('aria-expanded', expanded ? 'false' : 'true');
        btn.textContent = expanded ? 'Xem toàn văn' : 'Thu gọn';
    }

    function openExtendModal(id, name) {
        document.getElementById('extend_reg_id').value = id;
        document.getElementById('extend_student_name').innerText = name;
        document.getElementById('modal_student_avatar').innerText = (name || '?').trim().charAt(0).toUpperCase();
        const modal = document.getElementById('extendModal');
        modal.classList.remove('hidden');
        const dateInput = document.getElementById('extend_new_deadline');
        if (dateInput) setTimeout(() => dateInput.focus(), 20);
    }

    function closeExtendModal() {
        document.getElementById('extendModal').classList.add('hidden');
    }

    function openRejectExtendModal(id, name) {
        document.getElementById('reject_extend_reg_id').value = id;
        document.getElementById('reject_extend_student_name').innerText = name || '';
        document.getElementById('reject_extend_reason').value = '';
        document.getElementById('rejectExtendModal').classList.remove('hidden');
        setTimeout(() => document.getElementById('reject_extend_reason').focus(), 20);
    }

    function closeRejectExtendModal() {
        document.getElementById('rejectExtendModal').classList.add('hidden');
    }

    window.toggleTopicTitle = toggleTopicTitle;
    window.openExtendModal = openExtendModal;
    window.closeExtendModal = closeExtendModal;
    window.openRejectExtendModal = openRejectExtendModal;
    window.closeRejectExtendModal = closeRejectExtendModal;
    window.setLateFilter = setLateFilter;
    window.filterLateCards = filterLateCards;
    window.resetLateFilters = resetLateFilters;
    window.goToLatePage = goToLatePage;
    window.changeLatePageSize = changeLatePageSize;

    if (!window._lateEscBound) {
        window._lateEscBound = true;
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                const modal = document.getElementById('extendModal');
                if (modal && !modal.classList.contains('hidden')) closeExtendModal();
                const rejectModal = document.getElementById('rejectExtendModal');
                if (rejectModal && !rejectModal.classList.contains('hidden')) closeRejectExtendModal();
            }
        });
    }

    applyFilterAndPaginate(true);
})();
</script>

<!-- Reject Extension Modal -->
<div id="rejectExtendModal" role="dialog" aria-modal="true" aria-labelledby="rejectExtendModalTitle" class="hidden fixed inset-0 z-[105] bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <form method="POST" class="bg-white rounded-2xl w-full max-w-lg overflow-hidden shadow-md border border-slate-200">
        <?= CsrfManager::getFieldHtml() ?>
        <input type="hidden" name="action" value="reject_extension">
        <input type="hidden" name="reg_id" id="reject_extend_reg_id" value="0">
        <div class="p-5 border-b border-amber-200/70 bg-amber-50 flex items-center justify-between">
            <div>
                <h3 id="rejectExtendModalTitle" class="text-base font-semibold text-slate-900 m-0">Từ chối gia hạn nộp đề cương</h3>
                <p class="text-xs text-slate-600 mt-0.5 mb-0">Sinh viên: <strong id="reject_extend_student_name"></strong></p>
            </div>
            <button type="button" onclick="window.closeRejectExtendModal()" aria-label="Đóng hộp thoại từ chối gia hạn" class="w-10 h-10 rounded-lg hover:bg-white text-slate-500 flex items-center justify-center cursor-pointer transition-colors"><span class="material-symbols-outlined text-base" aria-hidden="true">close</span></button>
        </div>
        <div class="p-5 space-y-4">
            <p class="text-xs text-slate-600 leading-relaxed bg-slate-50 p-3 rounded-lg border border-slate-200 mb-0">Hành động này chỉ từ chối cấp gia hạn đặc cách và gửi thông báo nhắc nhở sinh viên; trạng thái đăng ký hiện tại vẫn được bảo toàn.</p>
            <div>
                <label for="reject_extend_reason" class="block text-xs font-medium text-slate-700 mb-1.5">Lý do từ chối (*)</label>
                <textarea name="reject_reason" id="reject_extend_reason" rows="3" required placeholder="Nhập lý do cụ thể..." class="w-full px-3.5 py-2.5 rounded-lg border border-slate-200 text-sm outline-none focus:border-amber-500"></textarea>
            </div>
        </div>
        <div class="p-4 bg-slate-50 border-t border-slate-200 flex justify-end gap-2.5">
            <button type="button" onclick="window.closeRejectExtendModal()" class="px-4 py-2 min-h-[2.5rem] rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-medium cursor-pointer transition-colors">Đóng</button>
            <button type="submit" class="px-4 py-2 min-h-[2.5rem] rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-medium cursor-pointer transition-colors">Xác nhận từ chối</button>
        </div>
    </form>
</div>

<?php include '../includes/footer.php'; ?>
