<?php
declare(strict_types=1);

require_once '../includes/auth.php';
require_once '../config/db.php';

checkRole('lecturer');
$lid = (int)currentUser();
$page_title = 'Lịch Hội đồng Bảo vệ & Đánh giá Học vụ | Giảng viên';

use SmartThesis\Modules\Defense\Presentation\DefenseBridge;
use SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge;

// =========================================================================
// 1. TRUY VẤN DANH SÁCH HỘI ĐỒNG BẢO VỆ (DEFENSE SCHEDULES)
// =========================================================================
$renderCouncilAccessError = static function (int $code, string $title, string $message): never {
    if (file_exists(__DIR__ . '/../includes/error_page.php')) {
        require_once __DIR__ . '/../includes/error_page.php';
        if (function_exists('render_error_page')) {
            render_error_page($code, $title, $message, 'dashboard.php');
        }
    }
    http_response_code($code);
    $safeTitle = htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safeMsg = htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    echo '<!DOCTYPE html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . $safeTitle . '</title>'
        . '<style>body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#0f172a;color:#e2e8f0;font-family:system-ui,-apple-system,sans-serif;padding:1.5rem}.card{max-width:32rem;width:100%;background:#1e293b;border:1px solid #334155;border-radius:1.5rem;padding:2rem;box-shadow:0 20px 50px rgba(0,0,0,.35)}.code{font-size:.75rem;font-weight:800;letter-spacing:.15em;color:#f87171;text-transform:uppercase}.title{margin:.5rem 0 .75rem;font-size:1.35rem;font-weight:800;color:#fff}.msg{margin:0 0 1.5rem;color:#cbd5e1;line-height:1.6}.btn{display:inline-flex;align-items:center;padding:.7rem 1.25rem;border-radius:.85rem;background:#4f46e5;color:#fff;font-weight:700;text-decoration:none;font-size:.875rem}</style>'
        . '</head><body><main class="card"><div class="code">HTTP ' . $code . '</div><h1 class="title">' . $safeTitle . '</h1><p class="msg">' . $safeMsg . '</p><a class="btn" href="dashboard.php">Quay lại Bảng điều khiển</a></main></body></html>';
    exit;
};

try {
    $schedules = DefenseBridge::getLecturerDefenseSchedule($lid, true);

    // 2. TRUY VẤN DANH SÁCH ĐÁNH GIÁ PHẢN BIỆN THỰC TẬP (INTERNSHIP ASSESSMENTS)
    $internshipAssessments = EvaluationBridge::assignedInternshipAssessments($lid, [currentRole() ?? '']);
} catch (\DomainException $e) {
    $renderCouncilAccessError(
        403,
        'Không có quyền truy cập Hội đồng',
        $e->getMessage() ?: 'Vai trò hoặc tài khoản hiện tại không có thẩm quyền truy cập phân công Hội đồng & Đánh giá.'
    );
}

// =========================================================================
// 3. TRUY VẤN DANH SÁCH THÀNH VIÊN HỘI ĐỒNG (FELLOW COUNCIL MEMBERS)
// =========================================================================
$defenseIds = array_values(array_unique(array_filter(array_column($schedules, 'defense_id'))));
$councilMembersMap = [];
if (!empty($defenseIds)) {
    $placeholders = implode(',', array_fill(0, count($defenseIds), '?'));
    $stmt = $conn->prepare("
        SELECT 
            dcm.defense_id, 
            dcm.council_role, 
            dcm.lecturer_id, 
            u.full_name, 
            u.academic_rank, 
            u.username
        FROM defense_council_members dcm
        JOIN users u ON dcm.lecturer_id = u.id
        WHERE dcm.defense_id IN ($placeholders)
        ORDER BY FIELD(dcm.council_role, 'Chủ tịch', 'Phản biện', 'Thư ký', 'Ủy viên'), dcm.lecturer_id ASC
    ");
    $stmt->execute($defenseIds);
    $membersRaw = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($membersRaw as $m) {
        $councilMembersMap[(int)$m['defense_id']][] = $m;
    }
}

// =========================================================================
// 4. TRUY VẤN CHI TIẾT ĐỀ TÀI & GIẢNG VIÊN HƯỚNG DẪN (TOPIC & SUPERVISOR INFO)
// =========================================================================
$regIds = array_values(array_unique(array_filter(array_column($schedules, 'reg_id'))));
$topicDetailsMap = [];
if (!empty($regIds)) {
    $placeholders = implode(',', array_fill(0, count($regIds), '?'));
    $stmt = $conn->prepare("
        SELECT 
            r.id as reg_id, 
            t.description, 
            sup.full_name as supervisor_name, 
            sup.academic_rank as supervisor_rank
        FROM registrations r
        JOIN topics t ON r.topic_id = t.id
        LEFT JOIN users sup ON COALESCE(r.lecturer_id, t.lecturer_id) = sup.id
        WHERE r.id IN ($placeholders)
    ");
    $stmt->execute($regIds);
    $topicDetailsRaw = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($topicDetailsRaw as $td) {
        $topicDetailsMap[(int)$td['reg_id']] = $td;
    }
}

// =========================================================================
// 5. TÍNH TOÁN CÁC CHỈ SỐ BENTO METRICS & PHÂN LOẠI
// =========================================================================
$totalDefenses = count($schedules);
$totalInternships = count($internshipAssessments);
$totalAssessments = $totalDefenses + $totalInternships;

$countChair = 0;
$countSecretary = 0;
$countReviewer = 0;
$countMember = 0;
$countGraded = 0;
$countPending = 0;

foreach ($schedules as $s) {
    $role = (string)($s['role'] ?? '');
    if ($role === 'Chủ tịch') $countChair++;
    elseif ($role === 'Thư ký') $countSecretary++;
    elseif ($role === 'Phản biện') $countReviewer++;
    else $countMember++;

    if (($s['grading_status'] ?? '') === 'finalized') {
        $countGraded++;
    } else {
        $countPending++;
    }
}

$internshipFinalized = 0;
$internshipPending = 0;
foreach ($internshipAssessments as $ia) {
    if (($ia['grading_status'] ?? '') === 'finalized') {
        $internshipFinalized++;
        $countGraded++;
    } else {
        $internshipPending++;
        $countPending++;
    }
}

// Xác định phiên bảo vệ trọng tâm (North Star Focus)
$focalDefense = !empty($schedules) ? $schedules[0] : null;
$focalTopicDetail = ($focalDefense && isset($topicDetailsMap[(int)$focalDefense['reg_id']])) 
    ? $topicDetailsMap[(int)$focalDefense['reg_id']] 
    : null;
$focalMembers = ($focalDefense && isset($councilMembersMap[(int)$focalDefense['defense_id']])) 
    ? $councilMembersMap[(int)$focalDefense['defense_id']] 
    : [];

// Chuẩn bị Payload JSON cho client modal
$clientDefensesPayload = [];
foreach ($schedules as $s) {
    $defId = (int)$s['defense_id'];
    $regId = (int)$s['reg_id'];
    $td = $topicDetailsMap[$regId] ?? [];
    $members = $councilMembersMap[$defId] ?? [];
    $isDefenseFinalized = (($s['grading_status'] ?? '') === 'finalized');

    $clientDefensesPayload[$defId] = [
        'defense_id'       => $defId,
        'reg_id'           => $regId,
        'student_name'     => (string)$s['student_name'],
        'student_code'     => (string)$s['student_code'],
        'topic_title'      => (string)$s['topic_title'],
        'type'             => (string)$s['type'],
        'role'             => (string)$s['role'],
        'defense_date'     => date('H:i - d/m/Y', strtotime((string)$s['defense_date'])),
        'defense_date_raw' => (string)$s['defense_date'],
        'room'             => (string)$s['room'],
        'defense_status'   => (string)$s['defense_status'],
        'grading_status'   => (string)($s['grading_status'] ?? 'pending'),
        'is_finalized'     => $isDefenseFinalized,
        'is_signed'        => $isDefenseFinalized ? 1 : 0,
        'has_draft_grade'  => (int)($s['has_draft_grade'] ?? 0),
        'supervisor_name'  => !empty($td['supervisor_name']) ? formatAcademicName($td['supervisor_rank'] ?? null, (string)$td['supervisor_name']) : 'Chưa xác định',
        'description'      => (string)($td['description'] ?? 'Chưa có tóm tắt đề tài.'),
        'members'          => $members,
    ];
}
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<!-- Client JSON Payload for Detail Modals -->
<script id="council-defenses-data" type="application/json">
<?= json_encode($clientDefensesPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>
</script>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">

    <!-- ===================================================================== -->
    <!-- 1. CONTEXT HEADER (INSTITUTIONAL INK V3)                              -->
    <!-- ===================================================================== -->
    <header class="flex flex-col lg:flex-row justify-between items-start lg:items-end gap-4 border-b border-slate-200 dark:border-slate-800 pb-5">
        <div class="min-w-0">
            <!-- Kicker / Super-header -->
            <div class="flex items-center gap-2 text-xs font-medium text-blue-700 dark:text-blue-400 mb-1.5">
                <span class="material-symbols-outlined text-base" aria-hidden="true">gavel</span>
                <span>Hội đồng bảo vệ &amp; thẩm định học thuật</span>
            </div>
            <!-- Main Headline -->
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Hội đồng bảo vệ &amp; đánh giá</h1>
            <!-- Description Subtitle -->
            <p class="text-slate-600 dark:text-slate-400 mt-1.5 text-sm max-w-2xl leading-relaxed mb-0">
                Lịch công tác các hội đồng bảo vệ đồ án tốt nghiệp, phân công phản biện độc lập và thẩm định điểm chính thức.
            </p>
        </div>

        <!-- Header Actions -->
        <div class="flex items-center gap-2.5 flex-wrap shrink-0">
            <button type="button" onclick="location.reload()" class="min-h-[44px] lg:min-h-0 px-3.5 py-2 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-medium text-xs rounded-lg shadow-sm hover:bg-slate-50 dark:hover:bg-slate-700 hover:border-slate-300 dark:hover:border-slate-600 transition-colors duration-150 flex items-center gap-1.5 cursor-pointer">
                <span class="material-symbols-outlined text-base" aria-hidden="true">refresh</span> Làm mới
            </button>
            <a href="/academic-documents.php" class="min-h-[44px] lg:min-h-0 px-3.5 py-2 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-medium text-xs rounded-lg shadow-sm hover:bg-slate-50 dark:hover:bg-slate-700 hover:border-slate-300 dark:hover:border-slate-600 transition-colors duration-150 flex items-center gap-1.5 no-underline">
                <span class="material-symbols-outlined text-base" aria-hidden="true">article</span> Biểu mẫu BM2.x
            </a>
            <a href="submissions.php" class="min-h-[44px] lg:min-h-0 px-4 py-2 bg-blue-700 hover:bg-blue-600 text-white font-semibold text-xs rounded-lg shadow-sm transition-colors duration-150 flex items-center gap-1.5 no-underline">
                <span class="material-symbols-outlined text-base" aria-hidden="true">edit_document</span>
                Tiến độ hướng dẫn
            </a>
        </div>
    </header>

    <!-- ===================================================================== -->
    <!-- 2. KPI STATS DASHBOARD                                                -->
    <!-- ===================================================================== -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-5">

        <!-- A. Focal Card (#0f172a, col-span-2) -->
        <div class="st-kpi-card md:col-span-2 bg-slate-900 p-6 rounded-xl border border-slate-800 shadow-sm text-white flex flex-col justify-between min-w-0" data-kpi-card>
            <div>
                <div class="flex items-center justify-between gap-3 mb-3">
                    <span class="inline-flex items-center gap-2 px-2.5 py-1 rounded-md bg-white/10 text-white text-xs font-medium border border-white/10">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400" aria-hidden="true"></span>
                        Phiên bảo vệ kế tiếp
                    </span>
                    <?php if ($focalDefense): ?>
                        <span class="text-xs font-medium text-blue-300 bg-blue-500/20 px-2.5 py-1 rounded-md border border-blue-400/30">
                            Vai trò: <?= htmlE($focalDefense['role']) ?>
                        </span>
                    <?php endif; ?>
                </div>

                <?php if ($focalDefense): ?>
                    <h2 class="text-xl font-semibold font-headline mb-2.5 line-clamp-2 leading-snug text-white" title="<?= htmlE($focalDefense['topic_title']) ?>">
                        <?= htmlE($focalDefense['topic_title']) ?>
                    </h2>
                    <div class="flex flex-wrap items-center gap-y-1.5 gap-x-3 text-xs text-slate-300 mb-5">
                        <span class="flex items-center gap-1.5 text-white font-medium">
                            <span class="material-symbols-outlined text-base text-blue-400" aria-hidden="true">person</span>
                            <?= htmlE($focalDefense['student_name']) ?> (<span class="font-mono tabular-nums"><?= htmlE($focalDefense['student_code']) ?></span>)
                        </span>
                        <span class="text-slate-600">·</span>
                        <span class="flex items-center gap-1.5 tabular-nums">
                            <span class="material-symbols-outlined text-base text-amber-400" aria-hidden="true">calendar_clock</span>
                            <?= date('H:i - d/m/Y', strtotime((string)$focalDefense['defense_date'])) ?>
                        </span>
                        <span class="text-slate-600">·</span>
                        <span class="flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-base text-rose-400" aria-hidden="true">location_on</span>
                            <?= htmlE($focalDefense['room']) ?>
                        </span>
                    </div>
                <?php else: ?>
                    <h2 class="text-xl font-semibold font-headline mb-1.5 text-white">Chưa có lịch hội đồng sắp tới</h2>
                    <p class="text-slate-400 text-sm max-w-sm mb-5">Hiện tại giảng viên chưa được phân công phiên bảo vệ nào trong thời gian tới.</p>
                <?php endif; ?>
            </div>

            <div class="pt-4 border-t border-slate-800 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <span class="text-xs text-slate-400 font-medium">Tình trạng:</span>
                    <?php if ($focalDefense): ?>
                        <?php $focalFinalized = (($focalDefense['grading_status'] ?? '') === 'finalized'); ?>
                        <?php if ($focalFinalized): ?>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md bg-emerald-600 text-white text-xs font-medium">
                                <span class="w-1.5 h-1.5 rounded-full bg-white" aria-hidden="true"></span> Đã chốt điểm
                            </span>
                        <?php elseif ((int)$focalDefense['has_draft_grade'] > 0): ?>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md bg-blue-600 text-white text-xs font-medium">
                                <span class="w-1.5 h-1.5 rounded-full bg-white" aria-hidden="true"></span> Đang chấm dở
                            </span>
                        <?php else: ?>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md bg-amber-500 text-slate-900 text-xs font-semibold">
                                <span class="w-1.5 h-1.5 rounded-full bg-slate-900" aria-hidden="true"></span> Chưa chấm
                            </span>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="text-xs text-slate-500 font-medium">Không có dữ liệu</span>
                    <?php endif; ?>
                </div>

                <?php if ($focalDefense): ?>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" onclick="openCouncilModal(<?= (int)$focalDefense['defense_id'] ?>)" class="min-h-[44px] lg:min-h-0 px-3.5 py-2 bg-white/10 border border-white/10 rounded-lg font-medium text-xs hover:bg-white hover:text-slate-900 transition-colors duration-150 flex items-center gap-1.5 cursor-pointer">
                            <span class="material-symbols-outlined text-sm" aria-hidden="true">info</span> Chi tiết
                        </button>
                        <a href="grading_form.php?reg_id=<?= (int)$focalDefense['reg_id'] ?>" class="min-h-[44px] lg:min-h-0 px-3.5 py-2 bg-white text-slate-900 rounded-lg font-semibold text-xs hover:bg-blue-50 transition-colors duration-150 flex items-center gap-1.5 shadow-sm no-underline">
                            <span class="material-symbols-outlined text-sm" aria-hidden="true">edit_document</span>
                            <?= (($focalDefense['grading_status'] ?? '') === 'finalized') ? 'Xem phiếu chấm' : 'Vào chấm điểm' ?>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- B. Metric 1: Tổng Hội đồng tham gia -->
        <div class="st-kpi-card bg-white dark:bg-slate-900 p-6 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm hover:border-slate-300 dark:hover:border-slate-700 transition-colors duration-150 flex flex-col justify-between min-w-0" data-kpi-card>
            <div>
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs text-slate-500 dark:text-slate-400 font-medium">Hội đồng đồ án</span>
                    <div class="w-9 h-9 bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-blue-800 rounded-lg flex items-center justify-center">
                        <span class="material-symbols-outlined text-lg" aria-hidden="true">gavel</span>
                    </div>
                </div>
                <p class="text-3xl font-semibold text-slate-900 dark:text-white leading-none mb-1.5 tabular-nums"><?= $totalDefenses ?></p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mb-0">Phân công vai trò hội đồng</p>
            </div>
            <div class="pt-4 mt-4 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-1 text-xs text-slate-600 dark:text-slate-400 font-medium tabular-nums">
                <span title="Chủ tịch">CT: <strong class="text-slate-900 dark:text-white font-semibold"><?= $countChair ?></strong></span>
                <span class="text-slate-300 dark:text-slate-600">·</span>
                <span title="Thư ký">TK: <strong class="text-slate-900 dark:text-white font-semibold"><?= $countSecretary ?></strong></span>
                <span class="text-slate-300 dark:text-slate-600">·</span>
                <span title="Phản biện">PB: <strong class="text-slate-900 dark:text-white font-semibold"><?= $countReviewer ?></strong></span>
                <span class="text-slate-300 dark:text-slate-600">·</span>
                <span title="Ủy viên">UV: <strong class="text-slate-900 dark:text-white font-semibold"><?= $countMember ?></strong></span>
            </div>
        </div>

        <!-- C. Metric 2: Đánh giá Phản biện Thực tập -->
        <div class="st-kpi-card bg-white dark:bg-slate-900 p-6 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm hover:border-slate-300 dark:hover:border-slate-700 transition-colors duration-150 flex flex-col justify-between min-w-0" data-kpi-card>
            <div>
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs text-slate-500 dark:text-slate-400 font-medium">Phản biện thực tập</span>
                    <div class="w-9 h-9 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800 rounded-lg flex items-center justify-center">
                        <span class="material-symbols-outlined text-lg" aria-hidden="true">domain</span>
                    </div>
                </div>
                <p class="text-3xl font-semibold text-slate-900 dark:text-white leading-none mb-1.5 tabular-nums"><?= $totalInternships ?></p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mb-0">Hồ sơ phản biện độc lập</p>
            </div>
            <div class="pt-4 mt-4 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600 dark:text-slate-400 font-medium tabular-nums">
                <span>Đã chốt: <strong class="text-emerald-700 dark:text-emerald-400 font-semibold"><?= $internshipFinalized ?></strong></span>
                <span>Chờ chấm: <strong class="text-amber-700 dark:text-amber-400 font-semibold"><?= $internshipPending ?></strong></span>
            </div>
        </div>

    </div>

    <!-- ===================================================================== -->
    <!-- 3. SEGMENTED TOOLBAR                                                  -->
    <!-- ===================================================================== -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-3 sm:p-4 rounded-xl shadow-sm flex flex-wrap items-center justify-between gap-3 sticky top-[4.75rem] lg:top-[5.25rem] z-20 min-w-0">
        
        <!-- Segmented Control Buttons (Left) -->
        <div class="flex items-center gap-1 p-1 bg-slate-100 dark:bg-slate-800 rounded-lg border border-slate-200 dark:border-slate-700 overflow-x-auto no-scrollbar w-full lg:w-auto lg:flex-1 max-w-full min-w-0">
            <button type="button" onclick="filterCouncil('all', this)" data-tab="all" class="council-filter-btn min-h-[44px] lg:min-h-0 border-none bg-white dark:bg-slate-900 px-3.5 py-2 rounded-md text-blue-700 dark:text-blue-400 shadow-sm text-xs font-semibold transition-colors duration-150 outline-none whitespace-nowrap shrink-0 cursor-pointer tabular-nums">
                Tất cả (<?= $totalAssessments ?>)
            </button>
            <button type="button" onclick="filterCouncil('thesis', this)" data-tab="thesis" class="council-filter-btn min-h-[44px] lg:min-h-0 border-none bg-transparent px-3.5 py-2 rounded-md text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors duration-150 outline-none whitespace-nowrap shrink-0 cursor-pointer tabular-nums">
                Đồ án TN (<?= $totalDefenses ?>)
            </button>
            <button type="button" onclick="filterCouncil('pending', this)" data-tab="pending" class="council-filter-btn min-h-[44px] lg:min-h-0 border-none bg-transparent px-3.5 py-2 rounded-md text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors duration-150 outline-none whitespace-nowrap shrink-0 cursor-pointer tabular-nums">
                Cần chấm (<?= $countPending ?>)
            </button>
            <button type="button" onclick="filterCouncil('completed', this)" data-tab="completed" class="council-filter-btn min-h-[44px] lg:min-h-0 border-none bg-transparent px-3.5 py-2 rounded-md text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors duration-150 outline-none whitespace-nowrap shrink-0 cursor-pointer tabular-nums">
                Đã chốt điểm (<?= $countGraded ?>)
            </button>
            <button type="button" onclick="filterCouncil('internship', this)" data-tab="internship" class="council-filter-btn min-h-[44px] lg:min-h-0 border-none bg-transparent px-3.5 py-2 rounded-md text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors duration-150 outline-none whitespace-nowrap shrink-0 cursor-pointer tabular-nums">
                Phản biện TT (<?= $totalInternships ?>)
            </button>
        </div>

        <!-- Search Bar & Role Filter (Right) -->
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 w-full lg:w-auto xl:max-w-xl shrink-0 min-w-0">
            <div class="relative flex-1 group min-w-0">
                <div class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                    <span class="material-symbols-outlined text-lg" aria-hidden="true">search</span>
                </div>
                <input 
                    type="text" 
                    id="councilSearch" 
                    aria-label="Tìm kiếm sinh viên, MSSV, đề tài, phòng"
                    placeholder="Tìm kiếm sinh viên, MSSV, đề tài, phòng..." 
                    class="w-full min-h-[44px] lg:min-h-0 pl-10 pr-4 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs sm:text-sm font-medium text-slate-800 dark:text-slate-100 placeholder:text-slate-400 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-colors duration-150 outline-none"
                />
            </div>

            <select 
                id="councilRoleFilter" 
                aria-label="Lọc theo vai trò hội đồng"
                onchange="applyCouncilFilters()" 
                class="min-h-[44px] lg:min-h-0 py-2 px-3.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-medium text-slate-700 dark:text-slate-100 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-colors duration-150 outline-none cursor-pointer shrink-0"
            >
                <option value="">Tất cả vai trò</option>
                <option value="Chủ tịch">Chủ tịch</option>
                <option value="Thư ký">Thư ký</option>
                <option value="Phản biện">Phản biện</option>
                <option value="Ủy viên">Ủy viên</option>
            </select>
        </div>

    </div>

    <!-- ===================================================================== -->
    <!-- 4. COUNCIL & ASSESSMENT CARDS GRID (REGISTRATION_ROUNDS STANDARD)     -->
    <!-- ===================================================================== -->
    <div id="councilGrid" class="grid grid-cols-1 xl:grid-cols-2 gap-6">

        <!-- THESIS DEFENSE CARDS -->
        <?php foreach ($schedules as $s): ?>
            <?php 
                $defId = (int)$s['defense_id'];
                $regId = (int)$s['reg_id'];
                $td = $topicDetailsMap[$regId] ?? [];
                $members = $councilMembersMap[$defId] ?? [];
                $isSigned = (($s['grading_status'] ?? '') === 'finalized');
                $hasDraft = (int)($s['has_draft_grade'] ?? 0) > 0;
                $statusTab = $isSigned ? 'completed' : 'pending';
                $roleName = (string)$s['role'];

                // Semantic solid styling by role (No gradients)
                $rolePillClass = match($roleName) {
                    'Chủ tịch'  => 'bg-purple-100 text-purple-800 border-purple-200',
                    'Thư ký'    => 'bg-blue-100 text-blue-800 border-blue-200',
                    'Phản biện' => 'bg-amber-100 text-amber-800 border-amber-200',
                    default     => 'bg-slate-100 text-slate-800 border-slate-200',
                };
            ?>
            <div 
                class="council-card bg-white dark:bg-slate-900 rounded-xl p-6 border border-slate-200 dark:border-slate-800 shadow-sm hover:border-slate-300 dark:hover:border-slate-700 transition-colors duration-150 flex flex-col justify-between min-w-0"
                data-type="thesis"
                data-status="<?= $statusTab ?>"
                data-role="<?= htmlE($roleName) ?>"
                data-search="<?= htmlE(mb_strtolower($s['student_name'] . ' ' . $s['student_code'] . ' ' . $s['topic_title'] . ' ' . $s['room'], 'UTF-8')) ?>"
            >
                <div class="min-w-0">
                    <!-- Top Status Chips -->
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 text-xs font-medium border border-blue-200 dark:border-blue-800">
                                <span class="material-symbols-outlined text-xs" aria-hidden="true">school</span> Đồ án TN
                            </span>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-medium border <?= $rolePillClass ?>">
                                <span class="material-symbols-outlined text-xs" aria-hidden="true">gavel</span> <?= htmlE($roleName) ?>
                            </span>
                        </div>

                        <?php if ($isSigned): ?>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-slate-900 text-white text-xs font-medium shadow-sm">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400" aria-hidden="true"></span> Đã chốt điểm
                            </span>
                        <?php elseif ($hasDraft): ?>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 text-xs font-medium border border-blue-200 dark:border-blue-800">
                                <span class="w-1.5 h-1.5 rounded-full bg-blue-500" aria-hidden="true"></span> Đang chấm
                            </span>
                        <?php else: ?>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400 text-xs font-medium border border-amber-200 dark:border-amber-800">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500" aria-hidden="true"></span> Sắp diễn ra
                            </span>
                        <?php endif; ?>
                    </div>

                    <!-- Candidate Student Box -->
                    <div class="flex items-center gap-3.5 p-3.5 bg-slate-50 dark:bg-slate-800/60 rounded-xl border border-slate-200/70 dark:border-slate-700 mb-4 min-w-0">
                        <div class="w-11 h-11 rounded-lg bg-slate-900 text-white font-semibold flex items-center justify-center text-base shrink-0">
                            <?= mb_substr(htmlE($s['student_name']), 0, 1, 'UTF-8') ?>
                        </div>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-base font-semibold text-slate-900 dark:text-white font-headline leading-tight truncate mb-0"><?= htmlE($s['student_name']) ?></h3>
                            <p class="text-xs font-mono font-medium text-slate-500 dark:text-slate-400 tabular-nums mt-0.5 mb-0"><?= htmlE($s['student_code']) ?></p>
                        </div>
                    </div>

                    <!-- Topic Title & Supervisor Details -->
                    <div class="mb-4">
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Đề tài bảo vệ</p>
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white font-headline leading-snug mb-1.5 line-clamp-2" title="<?= htmlE($s['topic_title']) ?>">
                            <?= htmlE($s['topic_title']) ?>
                        </h2>
                        <?php if (!empty($td['supervisor_name'])): ?>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mb-0">
                                GVHD: <strong class="text-slate-800 dark:text-slate-200 font-semibold"><?= htmlE(formatAcademicName($td['supervisor_rank'] ?? null, (string)$td['supervisor_name'])) ?></strong>
                            </p>
                        <?php endif; ?>
                    </div>

                    <!-- Council Member Team Strip -->
                    <?php if (!empty($members)): ?>
                        <div class="bg-slate-50 dark:bg-slate-800/50 rounded-xl p-3.5 mb-5 border border-slate-200/70 dark:border-slate-700">
                            <span class="text-xs font-medium text-slate-500 dark:text-slate-400 block mb-2.5">Thành viên hội đồng đánh giá:</span>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <?php foreach ($members as $m): ?>
                                    <?php 
                                        $isSelf = ((int)$m['lecturer_id'] === $lid);
                                        $mClass = $isSelf ? 'bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border-blue-200 dark:border-blue-800 font-semibold' : 'bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 font-medium';
                                    ?>
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 text-xs rounded-md border <?= $mClass ?>" title="<?= htmlE($m['council_role'] . ': ' . formatAcademicName($m['academic_rank'] ?? null, $m['full_name'] ?? '')) ?>">
                                        <strong class="text-[11px] font-semibold text-slate-500"><?= htmlE(mb_substr($m['council_role'], 0, 2, 'UTF-8')) ?>:</strong>
                                        <span><?= htmlE($m['full_name']) ?></span>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Schedule & Actions Bar -->
                <div class="pt-4 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-col gap-1 text-xs font-medium text-slate-600 dark:text-slate-300">
                        <div class="flex items-center gap-1.5 tabular-nums">
                            <span class="material-symbols-outlined text-base text-blue-700 dark:text-blue-400" aria-hidden="true">calendar_clock</span>
                            <?= date('H:i - d/m/Y', strtotime((string)$s['defense_date'])) ?>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-base text-rose-500" aria-hidden="true">location_on</span>
                            <?= htmlE($s['room']) ?>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" onclick="openCouncilModal(<?= $defId ?>)" class="min-h-[44px] lg:min-h-0 px-3.5 py-2 rounded-lg bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-medium text-xs transition-colors duration-150 flex items-center gap-1.5 cursor-pointer">
                            <span class="material-symbols-outlined text-base" aria-hidden="true">visibility</span> Chi tiết
                        </button>
                        <?php if ($isSigned): ?>
                            <a href="grading_form.php?reg_id=<?= $regId ?>" class="min-h-[44px] lg:min-h-0 px-4 py-2 bg-slate-900 text-white font-semibold text-xs rounded-lg shadow-sm hover:bg-slate-800 transition-colors duration-150 flex items-center gap-1.5 no-underline">
                                <span class="material-symbols-outlined text-base" aria-hidden="true">description</span> Xem phiếu
                            </a>
                        <?php else: ?>
                            <a href="grading_form.php?reg_id=<?= $regId ?>" class="min-h-[44px] lg:min-h-0 px-4 py-2 bg-blue-700 hover:bg-blue-600 text-white font-semibold text-xs rounded-lg shadow-sm transition-colors duration-150 flex items-center gap-1.5 no-underline">
                                <span class="material-symbols-outlined text-base" aria-hidden="true">edit_document</span>
                                <?= $hasDraft ? 'Tiếp tục chấm' : 'Chấm điểm' ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>

        <!-- INTERNSHIP INDEPENDENT REVIEW CARDS -->
        <?php foreach ($internshipAssessments as $assignment): ?>
            <?php 
                $isFinalized = (($assignment['grading_status'] ?? '') === 'finalized');
                $evalTimestamp = (int)($assignment['evaluation_at'] ?? 0);
                $evalDateStr = $evalTimestamp > 0 
                    ? (new DateTimeImmutable('@'.$evalTimestamp))->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'))->format('H:i - d/m/Y')
                    : 'Chưa xếp lịch';
                $statusTab = $isFinalized ? 'completed' : 'pending';
                $regId = (int)$assignment['registration_id'];
            ?>
            <div 
                class="council-card bg-white dark:bg-slate-900 rounded-xl p-6 border border-slate-200 dark:border-slate-800 shadow-sm hover:border-slate-300 dark:hover:border-slate-700 transition-colors duration-150 flex flex-col justify-between min-w-0"
                data-type="internship"
                data-status="<?= $statusTab ?>"
                data-role="Phản biện"
                data-search="<?= htmlE(mb_strtolower($assignment['student_name'] . ' ' . $assignment['title'] . ' thực tập tốt nghiệp', 'UTF-8')) ?>"
            >
                <div class="min-w-0">
                    <!-- Top Status Chips -->
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 text-xs font-medium border border-emerald-200 dark:border-emerald-800">
                                <span class="material-symbols-outlined text-xs" aria-hidden="true">domain</span> Thực tập TN
                            </span>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400 text-xs font-medium border border-amber-200 dark:border-amber-800">
                                <span class="material-symbols-outlined text-xs" aria-hidden="true">rate_review</span> Phản biện độc lập
                            </span>
                        </div>

                        <?php if ($isFinalized): ?>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-slate-900 text-white text-xs font-medium shadow-sm">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400" aria-hidden="true"></span> Đã chốt điểm
                            </span>
                        <?php else: ?>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 text-xs font-medium border border-blue-200 dark:border-blue-800">
                                <span class="w-1.5 h-1.5 rounded-full bg-blue-500" aria-hidden="true"></span> Đang xử lý
                            </span>
                        <?php endif; ?>
                    </div>

                    <!-- Candidate Student Box -->
                    <div class="flex items-center gap-3.5 p-3.5 bg-slate-50 dark:bg-slate-800/60 rounded-xl border border-slate-200/70 dark:border-slate-700 mb-4 min-w-0">
                        <div class="w-11 h-11 rounded-lg bg-emerald-700 text-white font-semibold flex items-center justify-center text-base shrink-0">
                            <?= mb_substr(htmlE($assignment['student_name']), 0, 1, 'UTF-8') ?>
                        </div>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-base font-semibold text-slate-900 dark:text-white font-headline leading-tight truncate mb-0"><?= htmlE($assignment['student_name']) ?></h3>
                            <p class="text-xs font-mono font-medium text-slate-500 dark:text-slate-400 tabular-nums mt-0.5 mb-0">Hồ sơ đăng ký #<?= $regId ?></p>
                        </div>
                    </div>

                    <!-- Topic Title & Regulation Note -->
                    <div class="mb-4">
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Nội dung thực tập</p>
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white font-headline leading-snug mb-1.5 line-clamp-2" title="<?= htmlE($assignment['title']) ?>">
                            <?= htmlE($assignment['title']) ?>
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1.5 mb-0">
                            <span class="material-symbols-outlined text-sm text-emerald-600 align-middle" aria-hidden="true">info</span>
                            Đánh giá bởi GVHD và phản biện độc lập, không tổ chức hội đồng bảo vệ.
                        </p>
                    </div>
                </div>

                <!-- Schedule & Actions Bar -->
                <div class="pt-4 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-1.5 text-xs font-medium text-slate-600 dark:text-slate-300 tabular-nums">
                        <span class="material-symbols-outlined text-base text-emerald-600" aria-hidden="true">calendar_clock</span>
                        Lịch thẩm định: <?= htmlE($evalDateStr) ?>
                    </div>

                    <!-- Retains data-internship-assessment for Test Contract Compatibility -->
                    <a 
                        data-internship-assessment="<?= $regId ?>" 
                        href="grading_form.php?reg_id=<?= $regId ?>" 
                        class="min-h-[44px] lg:min-h-0 px-4 py-2 bg-emerald-700 hover:bg-emerald-600 text-white font-semibold text-xs rounded-lg shadow-sm transition-colors duration-150 flex items-center gap-1.5 no-underline"
                    >
                        <span class="material-symbols-outlined text-base" aria-hidden="true">edit_document</span> Mở phiếu chấm thực tập
                    </a>
                </div>
            </div>
        <?php endforeach; ?>

    </div>

    <!-- Empty State for Filters / Zero Records -->
    <div id="councilEmptyState" class="<?= $totalAssessments === 0 ? '' : 'hidden' ?> text-center py-14 bg-white dark:bg-slate-900 rounded-xl border border-dashed border-slate-200 dark:border-slate-800 shadow-sm p-8">
        <div class="w-16 h-16 rounded-xl bg-slate-50 dark:bg-slate-800 text-slate-400 flex items-center justify-center mx-auto mb-4 border border-slate-200 dark:border-slate-700">
            <span class="material-symbols-outlined text-3xl" aria-hidden="true">event_busy</span>
        </div>
        <h2 class="text-xl font-semibold font-headline text-slate-900 dark:text-white mb-2">Không tìm thấy hội đồng phù hợp</h2>
        <p class="text-slate-500 dark:text-slate-400 max-w-md mx-auto text-sm leading-relaxed">
            Hiện tại không có phiên bảo vệ hoặc hồ sơ đánh giá nào khớp với tiêu chí tìm kiếm hoặc bộ lọc được chọn.
        </p>
        <button type="button" onclick="resetCouncilFilters()" class="min-h-[44px] mt-5 px-5 py-2.5 bg-blue-700 hover:bg-blue-600 text-white font-semibold text-xs rounded-lg shadow-sm transition-colors duration-150 border-none cursor-pointer">
            Khôi phục bộ lọc ban đầu
        </button>
    </div>

</div>

<!-- ========================================================================= -->
<!-- 5. INTERACTIVE COUNCIL DETAIL MODAL                                       -->
<!-- ========================================================================= -->
<div id="councilModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4 bg-slate-900/60" onclick="if(event.target === this) closeCouncilModal()">
    <div class="bg-white dark:bg-slate-900 rounded-2xl max-w-3xl w-full shadow-sm border border-slate-200 dark:border-slate-800 overflow-hidden flex flex-col max-h-[90vh]">

        <!-- Modal Header -->
        <div class="p-6 bg-slate-900 text-white flex items-start justify-between border-b border-slate-800">
            <div>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-white/10 text-slate-200 text-xs font-medium mb-2.5 border border-white/10">
                    <span class="material-symbols-outlined text-sm" aria-hidden="true">gavel</span> Chi tiết phiên bảo vệ hội đồng
                </span>
                <h2 id="modalTopicTitle" class="text-xl font-semibold font-headline text-white leading-snug mb-0">
                    Tên đề tài
                </h2>
            </div>
            <button type="button" onclick="closeCouncilModal()" aria-label="Đóng chi tiết hội đồng" class="w-11 h-11 lg:w-9 lg:h-9 rounded-lg bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-colors duration-150 shrink-0 ml-4 border-none cursor-pointer">
                <span class="material-symbols-outlined text-lg" aria-hidden="true">close</span>
            </button>
        </div>

        <!-- Step Tabs within Modal -->
        <div class="flex px-6 border-b border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
            <button type="button" onclick="switchModalTab('overview')" class="modal-tab-btn active px-5 py-3.5 text-xs font-semibold border-0 border-b-2 transition-colors duration-150 bg-transparent cursor-pointer" id="btn-modaltab-overview">
                1. Thông tin chung &amp; Đề tài
            </button>
            <button type="button" onclick="switchModalTab('members')" class="modal-tab-btn px-5 py-3.5 text-xs font-medium border-0 border-b-2 border-transparent text-slate-500 hover:text-slate-900 dark:hover:text-white transition-colors duration-150 bg-transparent cursor-pointer" id="btn-modaltab-members">
                2. Hội đồng &amp; Thẩm định
            </button>
        </div>

        <!-- Modal Scrollable Content -->
        <div class="p-6 overflow-y-auto flex-1 custom-scrollbar space-y-6">

            <!-- TAB 1: OVERVIEW -->
            <div id="modaltab-overview" class="modal-tab-pane space-y-5">
                <!-- Student & Supervisor Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="p-4 bg-slate-50 dark:bg-slate-800/60 rounded-xl border border-slate-200 dark:border-slate-700">
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400 block mb-1.5">Sinh viên bảo vệ</span>
                        <h3 id="modalStudentName" class="text-base font-semibold text-slate-900 dark:text-white font-headline mb-0">--</h3>
                        <p id="modalStudentCode" class="text-xs font-mono tabular-nums font-medium text-slate-500 dark:text-slate-400 mt-1 mb-0">--</p>
                    </div>
                    <div class="p-4 bg-slate-50 dark:bg-slate-800/60 rounded-xl border border-slate-200 dark:border-slate-700">
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400 block mb-1.5">Giảng viên hướng dẫn</span>
                        <h3 id="modalSupervisorName" class="text-base font-semibold text-slate-900 dark:text-white font-headline mb-0">--</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 mb-0">Khoa Công nghệ Thông tin</p>
                    </div>
                </div>

                <!-- Schedule & Location Box -->
                <div class="p-4 bg-slate-50 dark:bg-slate-800/60 rounded-xl border border-slate-200 dark:border-slate-700 flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-blue-800 flex items-center justify-center">
                            <span class="material-symbols-outlined text-lg" aria-hidden="true">calendar_clock</span>
                        </div>
                        <div>
                            <span class="text-xs font-medium text-slate-500 dark:text-slate-400 block">Thời gian bảo vệ</span>
                            <span id="modalDefenseDate" class="text-sm font-semibold text-slate-900 dark:text-white font-headline tabular-nums">--</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-400 border border-rose-200 dark:border-rose-800 flex items-center justify-center">
                            <span class="material-symbols-outlined text-lg" aria-hidden="true">location_on</span>
                        </div>
                        <div>
                            <span class="text-xs font-medium text-slate-500 dark:text-slate-400 block">Địa điểm / Phòng</span>
                            <span id="modalRoom" class="text-sm font-semibold text-slate-900 dark:text-white font-headline">--</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700 flex items-center justify-center">
                            <span class="material-symbols-outlined text-lg" aria-hidden="true">badge</span>
                        </div>
                        <div>
                            <span class="text-xs font-medium text-slate-500 dark:text-slate-400 block">Vai trò trong HĐ</span>
                            <span id="modalRole" class="text-sm font-semibold text-blue-700 dark:text-blue-400 font-headline">--</span>
                        </div>
                    </div>
                </div>

                <!-- Topic Abstract -->
                <div>
                    <h3 class="text-xs font-semibold text-slate-600 dark:text-slate-300 mb-2 flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-base text-blue-700 dark:text-blue-400" aria-hidden="true">subject</span> Tóm tắt đề tài &amp; mục tiêu nghiên cứu
                    </h3>
                    <div id="modalDescription" class="p-4 bg-slate-50 dark:bg-slate-800/60 rounded-xl border border-slate-200 dark:border-slate-700 text-xs text-slate-700 dark:text-slate-300 leading-relaxed max-h-56 overflow-y-auto">
                        --
                    </div>
                </div>
            </div>

            <!-- TAB 2: MEMBERS & REGULATIONS -->
            <div id="modaltab-members" class="modal-tab-pane hidden space-y-5">
                <!-- Council Members Board -->
                <div>
                    <h3 class="text-xs font-semibold text-slate-600 dark:text-slate-300 mb-2.5 flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-base text-blue-700 dark:text-blue-400" aria-hidden="true">groups</span> Thành viên hội đồng đánh giá
                    </h3>
                    <div id="modalMembersList" class="space-y-2.5">
                        <!-- Populated via Javascript -->
                    </div>
                </div>

                <!-- Inviolable Academic Invariant Reminder -->
                <div class="p-4 bg-blue-50 dark:bg-blue-950/40 rounded-xl border border-blue-200 dark:border-blue-800 text-xs text-slate-700 dark:text-slate-200 leading-relaxed">
                    <strong class="font-semibold text-slate-900 dark:text-white block mb-1 text-xs">Quy định đánh giá học vụ (BM2.5):</strong>
                    Điểm cuối = 30% TP1 (Chuyên cần/Thái độ do GVHD chấm) + 10% TP2 (Thành tích NC do GVHD chấm) + 60% TP3 (Điểm trung bình các thành viên hội đồng). Giảng viên hướng dẫn không tham gia bỏ phiếu trong Hội đồng bảo vệ của sinh viên.
                </div>
            </div>

        </div>

        <!-- Modal Footer Actions -->
        <div class="p-5 bg-slate-50 dark:bg-slate-800/60 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between gap-3">
            <button type="button" onclick="closeCouncilModal()" class="px-5 py-2.5 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-medium text-xs hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors duration-150 cursor-pointer">
                Đóng
            </button>
            <a id="modalGradingLink" href="#" class="px-5 py-2.5 rounded-lg bg-blue-700 hover:bg-blue-600 text-white font-semibold text-xs shadow-sm transition-colors duration-150 flex items-center gap-1.5 no-underline">
                <span class="material-symbols-outlined text-base" aria-hidden="true">edit_document</span> Vào phiếu chấm điểm
            </a>
        </div>

    </div>
</div>

<!-- ========================================================================= -->
<!-- 6. CLIENT SCRIPT (FILTER & INTERACTION LOGIC)                             -->
<!-- ========================================================================= -->
<script>
let currentCouncilFilter = 'all';
let defensesData = {};

try {
    const raw = document.getElementById('council-defenses-data').textContent;
    defensesData = JSON.parse(raw);
} catch (e) {
    console.warn('Cannot parse defenses JSON payload:', e);
}

function filterCouncil(type, btn) {
    currentCouncilFilter = type;

    // 1. Cập nhật giao diện Segmented Control
    document.querySelectorAll('.council-filter-btn').forEach(b => {
        b.className = "council-filter-btn min-h-[44px] lg:min-h-0 border-none bg-transparent px-3.5 py-2 rounded-md text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors duration-150 outline-none whitespace-nowrap shrink-0 cursor-pointer tabular-nums";
    });

    btn.className = "council-filter-btn min-h-[44px] lg:min-h-0 border-none bg-white dark:bg-slate-900 px-3.5 py-2 rounded-md text-blue-700 dark:text-blue-400 shadow-sm text-xs font-semibold transition-colors duration-150 outline-none whitespace-nowrap shrink-0 cursor-pointer tabular-nums";

    // 2. Đồng bộ URL không reload trang
    const url = new URL(window.location);
    url.searchParams.set('tab', type);
    window.history.pushState({}, '', url);

    applyCouncilFilters();
}

function applyCouncilFilters() {
    const searchVal = (document.getElementById('councilSearch').value || '').trim().toLowerCase();
    const roleVal = document.getElementById('councilRoleFilter').value;
    const cards = document.querySelectorAll('.council-card');
    let visibleCount = 0;

    cards.forEach(card => {
        const cardType = card.getAttribute('data-type');
        const cardStatus = card.getAttribute('data-status');
        const cardRole = card.getAttribute('data-role');
        const cardSearch = card.getAttribute('data-search') || '';

        // Tab condition
        let matchTab = true;
        if (currentCouncilFilter === 'thesis') {
            matchTab = (cardType === 'thesis');
        } else if (currentCouncilFilter === 'internship') {
            matchTab = (cardType === 'internship');
        } else if (currentCouncilFilter === 'pending') {
            matchTab = (cardStatus === 'pending');
        } else if (currentCouncilFilter === 'completed') {
            matchTab = (cardStatus === 'completed');
        }

        // Role condition
        let matchRole = true;
        if (roleVal && roleVal !== '') {
            matchRole = (cardRole === roleVal);
        }

        // Search query
        let matchSearch = true;
        if (searchVal !== '') {
            matchSearch = cardSearch.includes(searchVal);
        }

        if (matchTab && matchRole && matchSearch) {
            card.style.display = '';
            visibleCount++;
        } else {
            card.style.display = 'none';
        }
    });

    const emptyState = document.getElementById('councilEmptyState');
    if (emptyState) {
        if (visibleCount === 0) {
            emptyState.classList.remove('hidden');
        } else {
            emptyState.classList.add('hidden');
        }
    }
}

document.getElementById('councilSearch').oninput = applyCouncilFilters;

function resetCouncilFilters() {
    document.getElementById('councilSearch').value = '';
    document.getElementById('councilRoleFilter').value = '';
    const firstTabBtn = document.querySelector('.council-filter-btn');
    if (firstTabBtn) {
        filterCouncil('all', firstTabBtn);
    }
}

function openCouncilModal(defenseId) {
    const item = defensesData[defenseId];
    if (!item) return;

    switchModalTab('overview');

    document.getElementById('modalTopicTitle').textContent = item.topic_title;
    document.getElementById('modalStudentName').textContent = item.student_name;
    document.getElementById('modalStudentCode').textContent = item.student_code;
    document.getElementById('modalSupervisorName').textContent = item.supervisor_name;
    document.getElementById('modalDefenseDate').textContent = item.defense_date;
    document.getElementById('modalRoom').textContent = item.room;
    document.getElementById('modalRole').textContent = item.role;
    document.getElementById('modalDescription').textContent = item.description;

    const gradingLink = document.getElementById('modalGradingLink');
    gradingLink.href = 'grading_form.php?reg_id=' + item.reg_id;
    gradingLink.innerHTML = (item.is_finalized || item.is_signed > 0)
        ? '<span class="material-symbols-outlined text-base" aria-hidden="true">description</span> Xem phiếu chấm'
        : '<span class="material-symbols-outlined text-base" aria-hidden="true">edit_document</span> Vào phiếu chấm điểm';

    const listContainer = document.getElementById('modalMembersList');
    listContainer.innerHTML = '';
    if (item.members && item.members.length > 0) {
        item.members.forEach(m => {
            const isCurrent = (Number(m.lecturer_id) === <?= (int)$lid ?> || String(m.username ?? '') === '<?= htmlE((string)($_SESSION['username'] ?? '')) ?>');
            const row = document.createElement('div');
            row.className = 'flex items-center justify-between p-3.5 rounded-xl border ' + 
                (isCurrent ? 'bg-blue-50 dark:bg-blue-950/40 border-blue-200 dark:border-blue-800' : 'bg-slate-50 dark:bg-slate-800/60 border-slate-200 dark:border-slate-700');
            const fn = String(m.full_name || '').trim();
            const rk = String(m.academic_rank || '').trim().replace(/\.$/, '');
            const displayMemberName = (rk && !fn.toLowerCase().startsWith(rk.toLowerCase()) && !/^(GS|PGS|TS|ThS|CN|KS|GV)\b/i.test(fn)) ? `${rk}. ${fn}` : fn;
            row.innerHTML = `
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-lg bg-slate-900 text-white font-semibold flex items-center justify-center text-sm">
                        ${escapeHtml((m.full_name || 'G').charAt(0))}
                    </div>
                    <div>
                        <h4 class="text-sm font-semibold text-slate-900 dark:text-white font-headline mb-0">${escapeHtml(displayMemberName)} ${isCurrent ? '<span class="text-xs text-blue-700 dark:text-blue-400 font-medium">(Bạn)</span>' : ''}</h4>
                        <p class="text-xs font-mono text-slate-500 font-medium mb-0">${escapeHtml(m.username || '')}</p>
                    </div>
                </div>
                <span class="px-2.5 py-1 text-xs font-medium rounded-md ${
                    m.council_role === 'Chủ tịch' ? 'bg-purple-100 text-purple-800 border border-purple-200' :
                    (m.council_role === 'Thư ký' ? 'bg-blue-100 text-blue-800 border border-blue-200' :
                    (m.council_role === 'Phản biện' ? 'bg-amber-100 text-amber-800 border border-amber-200' : 'bg-slate-100 text-slate-700 border border-slate-200'))
                }">
                    ${escapeHtml(m.council_role || '')}
                </span>
            `;
            listContainer.appendChild(row);
        });
    } else {
        listContainer.innerHTML = '<p class="text-xs text-slate-500 dark:text-slate-400 mb-0">Chưa có danh sách thành viên chi tiết.</p>';
    }

    const modal = document.getElementById('councilModal');
    modal.classList.remove('hidden');
}

function switchModalTab(tabId) {
    document.querySelectorAll('.modal-tab-pane').forEach(pane => pane.classList.add('hidden'));
    document.getElementById('modaltab-' + tabId).classList.remove('hidden');

    document.querySelectorAll('.modal-tab-btn').forEach(btn => {
        btn.className = 'modal-tab-btn px-5 py-3.5 text-xs font-medium border-0 border-b-2 border-transparent text-slate-500 hover:text-slate-900 dark:hover:text-white transition-colors duration-150 bg-transparent cursor-pointer';
    });

    const activeBtn = document.getElementById('btn-modaltab-' + tabId);
    if (activeBtn) {
        activeBtn.className = 'modal-tab-btn active px-5 py-3.5 text-xs font-semibold border-0 border-b-2 transition-colors duration-150 bg-transparent cursor-pointer';
    }
}

function closeCouncilModal() {
    const modal = document.getElementById('councilModal');
    modal.classList.add('hidden');
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeCouncilModal();
    }
});

// Sync initial URL tab
(function() {
    const urlParams = new URLSearchParams(window.location.search);
    const initialTab = urlParams.get('tab');
    if (initialTab && ['all', 'thesis', 'internship', 'pending', 'completed'].includes(initialTab)) {
        const btn = Array.from(document.querySelectorAll('.council-filter-btn')).find(b => b.dataset.tab === initialTab || b.innerText.toLowerCase().includes(initialTab));
        if (btn) filterCouncil(initialTab, btn);
    }
})();
</script>

<style>
    .modal-tab-btn.active { border-color: #1d4ed8; color: #1d4ed8; }
    .dark .modal-tab-btn.active { border-color: #60a5fa; color: #60a5fa; }
    .custom-scrollbar::-webkit-scrollbar { width: 4px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 6px; }
</style>

<?php include '../includes/footer.php'; ?>
