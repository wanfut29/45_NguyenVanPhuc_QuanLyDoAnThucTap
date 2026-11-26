<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../services/AuditService.php';
require_once '../services/NotificationService.php';

use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

checkRoles(['dean', 'secretary', 'admin']);
$page_title = 'Giám sát Thực tập B2B';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'send_reminder') {
    header('Content-Type: application/json; charset=utf-8');
    $csrfToken = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    if (!CsrfManager::validateToken(is_string($csrfToken) ? $csrfToken : null)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'CSRF token không hợp lệ.']);
        exit;
    }
    $internshipId = (int)($_POST['internship_id'] ?? 0);
    $row = fetchOne("SELECT id, student_id FROM enterprise_internships WHERE id = ?", [$internshipId]);
    if (!$row) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Không tìm thấy hồ sơ thực tập.']);
        exit;
    }
    NotificationService::send(
        (int)$row['student_id'],
        'warning',
        'Nhắc nhở nộp báo cáo tiến độ thực tập',
        'Giáo vụ/Khoa nhắc nhở bạn cập nhật nhật ký thực tập định kỳ trên hệ thống.',
        'student/logbook.php'
    );
    AuditService::log('SEND_INTERNSHIP_REMINDER', 'enterprise_internships', $internshipId, null, ['student_id' => (int)$row['student_id']]);
    echo json_encode(['success' => true, 'message' => 'Đã gửi thông báo nhắc nhở tới sinh viên.']);
    exit;
}

// Lấy danh sách thực tập sinh với dữ liệu tuân thủ chi tiết
$internships = fetchAll("
    SELECT i.*, u.full_name as student_name, u.username as student_code, u.class_name,
           e.name as enterprise_name, t.title as topic_title,
           ta.co_mentor_name,
           (SELECT COUNT(*) FROM enterprise_weekly_reports wr 
            WHERE wr.internship_id = i.id) as report_count,
           (SELECT wr.status FROM enterprise_weekly_reports wr 
            WHERE wr.internship_id = i.id 
            ORDER BY wr.week_number DESC LIMIT 1) as latest_report_status,
           (SELECT MAX(created_at) FROM enterprise_weekly_reports wr 
            WHERE wr.internship_id = i.id) as last_submission_date
    FROM enterprise_internships i
    JOIN users u ON i.student_id = u.id
    JOIN enterprises e ON i.enterprise_id = e.id
    LEFT JOIN enterprise_topics t ON i.topic_id = t.id
    LEFT JOIN topic_applications ta ON i.application_id = ta.id AND ta.status = 'accepted'
    ORDER BY i.created_at DESC
");

// Thống kê thông minh
$stats = [
    'total' => count($internships),
    'completed' => 0,
    'risk' => 0,
    'on_track' => 0
];

foreach ($internships as &$i) {
    $st = (string)($i['status'] ?? 'ongoing');
    if ($st === 'completed') {
        $stats['completed']++;
        $i['compliance'] = 'completed';
    } elseif ($st === 'approved') {
        $i['compliance'] = 'approved';
    } elseif ($st === 'suspended') {
        $i['compliance'] = 'suspended';
    } elseif ($st === 'revoked') {
        $i['compliance'] = 'revoked';
    } else {
        $last_sub = $i['last_submission_date'] ? strtotime($i['last_submission_date']) : strtotime($i['created_at']);
        $days_diff = (time() - $last_sub) / (60 * 60 * 24);
        
        if ($days_diff > 10) {
            $i['compliance'] = 'critical';
            $stats['risk']++;
        } elseif ($days_diff > 7) {
            $i['compliance'] = 'warning';
        } else {
            $i['compliance'] = 'on_track';
            $stats['on_track']++;
        }
    }
}
unset($i);

$completionRate = $stats['total'] > 0 ? round(($stats['completed'] / $stats['total']) * 100) : null;

$exit_interviews = fetchAll("
    SELECT ei.id, ei.reason_type, ei.detail_comment, ei.created_at,
           u.full_name AS student_name, u.username AS student_code,
           e.name AS enterprise_name, t.title AS topic_title
    FROM exit_interviews ei
    JOIN users u ON ei.student_id = u.id
    JOIN enterprises e ON ei.enterprise_id = e.id
    LEFT JOIN enterprise_internships i ON ei.internship_id = i.id
    LEFT JOIN enterprise_topics t ON i.topic_id = t.id
    ORDER BY ei.created_at DESC
    LIMIT 50
");
$exitReasonLabels = [
    'NOT_MATCH_MAJOR' => 'Không phù hợp chuyên ngành',
    'TOXIC_ENVIRONMENT' => 'Môi trường chưa phù hợp',
    'PERSONAL' => 'Lý do cá nhân',
];
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0 animate-entrance">
    <!-- Header: Trung tâm điều hành -->
    <header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1">
        <div class="min-w-0">
            <div class="flex items-center gap-1.5 text-xs font-medium text-primary dark:text-blue-400 mb-1">
                <span class="material-symbols-outlined text-[16px]">hub</span>
                <span>Hệ thống giám sát thực tập toàn diện</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Quản trị thực tập B2B</h1>
            <p class="text-slate-500 dark:text-slate-400 mt-1 font-normal text-xs sm:text-sm max-w-2xl mb-0">Theo dõi lộ trình, tính tuân thủ và kết quả thực tập của sinh viên tại các đối tác doanh nghiệp.</p>
        </div>
        <div class="flex items-center gap-3">
            <button type="button" onclick="exportFullReport()" class="px-4 py-2 min-h-[2.5rem] bg-slate-900 dark:bg-slate-800 text-white font-medium rounded-lg hover:bg-primary transition-colors flex items-center gap-2 text-xs shadow-sm border-none outline-none cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">analytics</span> Xuất báo cáo tổng hợp
            </button>
        </div>
    </header>

    <!-- Bento Stats: Thống kê thông minh -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 bg-blue-50 text-primary rounded-lg flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]">groups</span>
                </div>
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 m-0">Tổng sinh viên</p>
            </div>
            <p class="text-3xl font-semibold text-slate-900 dark:text-white tabular-nums m-0"><?= $stats['total'] ?></p>
        </div>
        <div class="bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 bg-emerald-50 text-emerald-600 rounded-lg flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]">task_alt</span>
                </div>
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 m-0">Đúng tiến độ</p>
            </div>
            <p class="text-3xl font-semibold text-emerald-600 tabular-nums m-0"><?= $stats['on_track'] ?></p>
        </div>
        <div class="bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 border-l-4 shadow-sm" style="border-left-color: #f43f5e;">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 bg-rose-50 text-rose-600 rounded-lg flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]">warning</span>
                </div>
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 m-0">Cảnh báo rủi ro</p>
            </div>
            <p class="text-3xl font-semibold text-rose-600 tabular-nums m-0"><?= $stats['risk'] ?></p>
        </div>
        <div class="bg-slate-900 p-5 rounded-xl border border-slate-800 text-white shadow-sm">
            <div>
                <p class="text-xs font-medium text-slate-400 mb-2">Tỉ lệ hoàn thành</p>
                <p class="text-2xl font-semibold mb-2 tabular-nums"><?= $completionRate !== null ? ($completionRate . '%') : 'Chưa có dữ liệu' ?></p>
                <div class="w-full bg-white/10 h-1.5 rounded-md overflow-hidden">
                    <div class="h-full bg-primary" style="width: <?= $completionRate !== null ? (int)$completionRate : 0 ?>%"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Toolbar: Bộ lọc & Tìm kiếm -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-3 sm:p-4 rounded-xl shadow-sm flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3 sticky top-4 z-40">
        <div class="flex items-center gap-1 p-1 bg-slate-100 dark:bg-slate-800/70 rounded-lg border border-slate-200/80 dark:border-slate-800 overflow-x-auto no-scrollbar">
            <button type="button" onclick="filterStatus('all', this)" class="filter-btn text-xs font-semibold text-primary bg-white dark:bg-slate-800 px-3.5 py-2 rounded-lg shadow-sm transition-colors border-none outline-none whitespace-nowrap cursor-pointer">
                Tất cả
            </button>
            <button type="button" onclick="filterStatus('risk', this)" class="filter-btn text-xs font-medium text-slate-500 hover:text-slate-800 transition-colors px-3.5 py-2 rounded-lg border-none bg-transparent outline-none whitespace-nowrap cursor-pointer">
                Cần chú ý
            </button>
            <button type="button" onclick="filterStatus('completed', this)" class="filter-btn text-xs font-medium text-slate-500 hover:text-slate-800 transition-colors px-3.5 py-2 rounded-lg border-none bg-transparent outline-none whitespace-nowrap cursor-pointer">
                Hoàn thành
            </button>
            <button type="button" onclick="filterStatus('suspended', this)" class="filter-btn text-xs font-medium text-slate-500 hover:text-slate-800 transition-colors px-3.5 py-2 rounded-lg border-none bg-transparent outline-none whitespace-nowrap cursor-pointer">
                Đình chỉ
            </button>
        </div>

        <div class="relative flex-1 w-full lg:max-w-md group">
            <div class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-primary transition-colors pointer-events-none">
                <span class="material-symbols-outlined text-lg" aria-hidden="true">search</span>
            </div>
            <label for="internshipSearch" class="sr-only">Tìm kiếm tên, MSSV, lớp hoặc doanh nghiệp</label>
            <input type="text" id="internshipSearch" aria-label="Tìm kiếm tên, MSSV, lớp hoặc doanh nghiệp" placeholder="Tìm kiếm tên, MSSV, lớp hoặc doanh nghiệp..." 
                class="w-full pl-10 pr-4 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-medium text-slate-800 dark:text-slate-200 placeholder:text-slate-400 focus:ring-2 focus:ring-blue-500/20 focus:border-primary transition-colors outline-none">
        </div>
    </div>

    <!-- Table: Danh sách giám sát -->
    <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
        <div class="overflow-x-auto no-scrollbar">
            <table class="w-full min-w-[680px] text-left border-collapse">
                <thead class="bg-slate-50 dark:bg-slate-800/60">
                    <tr class="text-slate-500 text-xs font-medium border-b border-slate-200 dark:border-slate-800">
                        <th class="py-3.5 pl-5 pr-4 font-medium">Thực tập sinh</th>
                        <th class="py-3.5 px-4 font-medium">Dự án &amp; đối tác</th>
                        <th class="py-3.5 px-4 text-center font-medium">Tiến độ tuần</th>
                        <th class="py-3.5 px-4 text-center font-medium">Trạng thái tuân thủ</th>
                        <th class="py-3.5 pr-5 pl-4 text-right font-medium">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800" id="internshipBody">
                    <?php foreach ($internships as $i): ?>
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-colors"
                            data-status="<?= htmlE((string)($i['status'] ?? 'ongoing')) ?>"
                            data-compliance="<?= htmlE((string)($i['compliance'] ?? 'on_track')) ?>">
                            <td class="py-3.5 pl-5 pr-4">
                                <div class="flex items-center gap-3">
                                    <?php
                                        $sNameTrim = trim((string)($i['student_name'] ?? ''));
                                        $sAvatar = $sNameTrim !== '' ? mb_strtoupper(mb_substr($sNameTrim, 0, 1, 'UTF-8'), 'UTF-8') : '?';
                                    ?>
                                    <div class="w-9 h-9 rounded-lg bg-slate-900 text-white flex items-center justify-center font-semibold text-sm shrink-0">
                                        <?= htmlE($sAvatar) ?>
                                    </div>
                                    <div>
                                        <p class="font-semibold text-slate-900 dark:text-white text-sm mb-0.5"><?= htmlE($i['student_name']) ?></p>
                                        <div class="flex items-center gap-2">
                                            <span class="text-xs font-mono text-slate-500 tabular-nums"><?= htmlE($i['student_code']) ?></span>
                                            <span class="text-slate-300">·</span>
                                            <span class="text-xs font-medium text-primary"><?= htmlE($i['class_name'] ?? 'Chưa cập nhật') ?></span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <p class="text-sm font-medium text-slate-800 dark:text-slate-200 line-clamp-1 mb-1.5"><?= htmlE($i['topic_title'] ?: 'Chưa gắn đề tài doanh nghiệp') ?></p>
                                <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 bg-blue-50 text-primary rounded-md text-xs font-medium border border-blue-200">
                                    <span class="material-symbols-outlined text-[14px]">business</span>
                                    <?= htmlE($i['enterprise_name']) ?>
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex flex-col items-center gap-1.5">
                                    <div class="flex gap-1 p-1.5 bg-slate-50 dark:bg-slate-800 rounded-lg border border-slate-200/80 dark:border-slate-700">
                                        <?php for ($w = 1; $w <= 12; $w++): ?>
                                            <div class="w-2.5 h-4 rounded <?= $w <= $i['report_count'] ? 'bg-emerald-500' : 'bg-slate-200 dark:bg-slate-700' ?>" 
                                                 title="Tuần <?= $w ?>"></div>
                                        <?php endfor; ?>
                                    </div>
                                    <p class="text-xs font-medium text-slate-500 tabular-nums mb-0"><?= $i['report_count'] ?> / 12 báo cáo</p>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <?php
                                $statusMap = [
                                    'approved'  => ['lb' => 'Đã duyệt (Chờ bắt đầu)', 'cl' => 'bg-blue-50 text-blue-700 border-blue-200', 'ic' => 'hourglass_top'],
                                    'on_track'  => ['lb' => 'Đúng hạn', 'cl' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'ic' => 'check_circle'],
                                    'warning'   => ['lb' => 'Chậm báo cáo', 'cl' => 'bg-amber-50 text-amber-700 border-amber-200', 'ic' => 'schedule'],
                                    'critical'  => ['lb' => 'Mất kết nối', 'cl' => 'bg-rose-50 text-rose-700 border-rose-200', 'ic' => 'error_outline'],
                                    'completed' => ['lb' => 'Hoàn thành', 'cl' => 'bg-slate-900 text-white border-slate-900', 'ic' => 'verified'],
                                    'suspended' => ['lb' => 'Bị đình chỉ', 'cl' => 'bg-rose-100 text-rose-800 border-rose-300', 'ic' => 'block'],
                                    'revoked'   => ['lb' => 'Đã thu hồi', 'cl' => 'bg-slate-100 text-slate-700 border-slate-300', 'ic' => 'swap_horiz'],
                                ];
                                $compKey = (string)($i['compliance'] ?? ($i['status'] === 'completed' ? 'completed' : 'on_track'));
                                $s = $statusMap[$compKey] ?? $statusMap['on_track'];
                                ?>
                                <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md border <?= $s['cl'] ?> text-xs font-medium">
                                    <span class="material-symbols-outlined text-[15px]"><?= $s['ic'] ?></span>
                                    <?= $s['lb'] ?>
                                </div>
                            </td>
                            <td class="py-3.5 pr-5 pl-4 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <button type="button" onclick="viewStudentTimeline(<?= (int)$i['id'] ?>)" class="st-btn-icon w-9 h-9 rounded-lg bg-slate-900 text-white hover:bg-primary flex items-center justify-center transition-colors border-none outline-none cursor-pointer" title="Chi tiết timeline" aria-label="<?= htmlE('Chi tiết tiến độ thực tập của ' . ($i['student_name'] ?? '')) ?>">
                                        <span class="material-symbols-outlined text-[18px]">timeline</span>
                                    </button>
                                    <button type="button" onclick="sendReminder(<?= (int)$i['id'] ?>, <?= htmlE(json_encode($i['student_name'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>)" class="st-btn-icon w-9 h-9 rounded-lg bg-white border border-slate-200 text-slate-600 hover:text-rose-600 hover:border-rose-200 flex items-center justify-center transition-colors outline-none cursor-pointer" title="Gửi nhắc nhở" aria-label="<?= htmlE('Gửi nhắc nhở thực tập cho ' . ($i['student_name'] ?? '')) ?>">
                                        <span class="material-symbols-outlined text-[18px]">notifications_active</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Read-Only Exit Interviews Section -->
    <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-slate-50/70 dark:bg-slate-800/50">
            <div>
                <p class="text-xs font-medium text-amber-700 mb-0.5">Chỉ đọc &bull; Bảng exit_interviews</p>
                <h2 class="text-base sm:text-lg font-semibold text-slate-900 dark:text-white font-headline m-0">Phản hồi phỏng vấn rời đơn vị thực tập</h2>
            </div>
            <span class="px-3 py-1 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-md text-xs font-medium text-slate-600 dark:text-slate-300 w-fit tabular-nums">
                <?= count($exit_interviews) ?> hồ sơ ghi nhận
            </span>
        </div>
        <div class="overflow-x-auto no-scrollbar">
            <?php if (empty($exit_interviews)): ?>
                <div class="py-12 px-6 text-center">
                    <p class="text-xs sm:text-sm font-normal text-slate-500 m-0">Chưa có phản hồi phỏng vấn rời đơn vị thực tập nào được ghi nhận.</p>
                </div>
            <?php else: ?>
                <table class="w-full min-w-[680px] text-left border-collapse">
                    <thead class="bg-slate-50 dark:bg-slate-800/60">
                        <tr class="text-slate-500 text-xs font-medium border-b border-slate-200 dark:border-slate-800">
                            <th class="py-3 pl-5 pr-4 font-medium">Sinh viên</th>
                            <th class="py-3 px-4 font-medium">Doanh nghiệp &amp; đề tài</th>
                            <th class="py-3 px-4 font-medium">Nhóm lý do</th>
                            <th class="py-3 px-4 font-medium">Nhận xét chi tiết</th>
                            <th class="py-3 pr-5 pl-4 text-right font-medium">Thời điểm</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <?php foreach ($exit_interviews as $ei): ?>
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors">
                                <td class="py-3.5 pl-5 pr-4">
                                    <p class="font-medium text-slate-900 dark:text-white text-sm mb-0"><?= htmlE($ei['student_name']) ?></p>
                                    <p class="text-xs font-mono text-slate-500 mb-0"><?= htmlE($ei['student_code']) ?></p>
                                </td>
                                <td class="py-3.5 px-4">
                                    <p class="font-medium text-slate-800 dark:text-slate-200 text-xs mb-0"><?= htmlE($ei['enterprise_name']) ?></p>
                                    <p class="text-xs text-slate-500 line-clamp-1 mb-0"><?= htmlE($ei['topic_title'] ?? '—') ?></p>
                                </td>
                                <td class="py-3.5 px-4">
                                    <span class="inline-flex px-2.5 py-0.5 rounded-md bg-amber-50 border border-amber-200 text-amber-800 text-xs font-medium">
                                        <?= htmlE($exitReasonLabels[$ei['reason_type']] ?? $ei['reason_type']) ?>
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-xs text-slate-600 dark:text-slate-300 max-w-md"><?= htmlE($ei['detail_comment'] ?? '—') ?></td>
                                <td class="py-3.5 pr-5 pl-4 text-right text-xs font-mono text-slate-500 tabular-nums">
                                    <?= $ei['created_at'] ? date('d/m/Y H:i', strtotime((string)$ei['created_at'])) : '—' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Side-Drawer: Hồ sơ chi tiết -->
<div id="timelineOverlay" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-[100] hidden opacity-0 transition-opacity duration-300" onclick="closeTimelineDrawer()"></div>
<div id="timelineDrawer" class="fixed top-4 bottom-4 inset-x-3 sm:left-auto sm:right-4 w-auto sm:w-full max-w-2xl bg-white dark:bg-slate-900 rounded-2xl shadow-lg z-[101] translate-x-[110%] transition-transform duration-300 flex flex-col overflow-hidden border border-slate-200 dark:border-slate-800">
    <div class="p-5 sm:p-6 border-b border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/50 flex items-center justify-between">
        <div>
            <h2 class="text-lg font-semibold text-slate-900 dark:text-white font-headline m-0" id="drawerStudentName">---</h2>
            <p class="text-xs font-normal text-slate-500 mt-0.5 mb-0">Lịch trình thực tập &amp; báo cáo tuần</p>
        </div>
        <button type="button" onclick="closeTimelineDrawer()" aria-label="Đóng ngăn kéo tiến độ" title="Đóng ngăn kéo tiến độ" class="st-btn-icon w-9 h-9 rounded-lg hover:bg-white transition-colors text-slate-500 flex items-center justify-center border border-slate-200 bg-transparent outline-none cursor-pointer">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
        </button>
    </div>
    <div id="drawerTimelineContent" class="flex-1 overflow-y-auto p-6 space-y-6 no-scrollbar">
        <!-- Nội dung động -->
    </div>
    <div class="p-5 border-t border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/50 flex gap-3">
        <button type="button" onclick="closeTimelineDrawer()" class="flex-1 min-h-[2.5rem] py-2 text-xs font-medium text-slate-600 border border-slate-200 rounded-lg bg-white hover:bg-slate-50 outline-none cursor-pointer">Đóng ngăn kéo</button>
        <button type="button" onclick="exportStudentProfile()" class="flex-[2] min-h-[2.5rem] py-2 bg-primary hover:bg-blue-700 text-white rounded-lg font-medium text-xs shadow-sm transition-colors border-none outline-none cursor-pointer">Xuất hồ sơ thực tập</button>
    </div>
</div>

<script>
let currentInternshipId = null;

function exportFullReport() {
    Toast.fire({ icon: 'info', title: 'Hệ thống đang chuẩn bị dữ liệu báo cáo...' });
    window.location.href = 'export_internships.php';
}

async function viewStudentTimeline(id) {
    currentInternshipId = id;
    const content = document.getElementById('drawerTimelineContent');
    const drawer = document.getElementById('timelineDrawer');
    const overlay = document.getElementById('timelineOverlay');
    const nameHeader = document.getElementById('drawerStudentName');

    content.innerHTML = '<div class="py-12 text-center"><div class="w-8 h-8 border-2 border-primary border-t-transparent rounded-full animate-spin inline-block"></div></div>';
    
    overlay.classList.remove('hidden');
    setTimeout(() => {
        overlay.classList.remove('opacity-0');
        drawer.classList.remove('translate-x-[110%]');
    }, 10);

    try {
        const res = await fetch(`../api/admin/get_student_progress.php?id=${id}`);
        const data = await res.json();
        nameHeader.innerText = data.internship.student_name;

        let html = `
            <div class="p-5 bg-slate-900 text-white rounded-xl border border-slate-800 shadow-sm mb-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-medium text-slate-400 mb-1">Mentor đồng hành</p>
                        <p class="text-base font-semibold m-0">${escapeHtml((data.internship && data.internship.co_mentor_name) || 'Chưa phân công')}</p>
                    </div>
                    <span class="material-symbols-outlined text-blue-400 text-3xl">verified_user</span>
                </div>
            </div>
            <div class="relative pl-8 border-l-2 border-slate-200 space-y-6">
        `;

        if (!data.logs || data.logs.length === 0) {
            html += '<div class="py-8 text-center text-xs text-slate-500">Chưa có bản ghi báo cáo nào.</div>';
        } else {
            data.logs.forEach(log => {
                const statusCl = log.status === 'approved' ? 'text-emerald-600' : (log.status === 'revision_required' ? 'text-rose-600' : 'text-amber-600');
                const statusLb = log.status === 'approved' ? 'Đã duyệt' : (log.status === 'revision_required' ? 'Cần sửa' : 'Chờ duyệt');
                const reportText = log.report_paper || log.content || 'Chưa cập nhật nội dung báo cáo.';
                const productText = log.report_product || '';
                html += `
                    <div class="relative">
                        <div class="absolute -left-10 top-0 w-8 h-8 rounded-lg bg-white border border-slate-200 text-slate-500 flex items-center justify-center shadow-sm">
                            <span class="material-symbols-outlined text-[16px]">assignment</span>
                        </div>
                        <div class="p-4 bg-white border border-slate-200 rounded-xl shadow-sm">
                            <div class="flex justify-between items-center mb-2">
                                <h3 class="text-xs font-semibold text-slate-900 m-0">Tuần ${escapeHtml(String(log.week_number ?? ''))}</h3>
                                <span class="text-xs font-medium ${statusCl}">${statusLb}</span>
                            </div>
                            <p class="text-sm text-slate-500 leading-relaxed font-medium mb-2">"${escapeHtml(reportText)}"</p>
                            ${productText ? `<p class="text-xs text-slate-500 font-medium mb-2.5">Sản phẩm: ${escapeHtml(productText)}</p>` : ''}
                            <div class="flex items-center justify-between text-xs font-medium text-slate-400">
                                <span>${log.created_at ? new Date(log.created_at).toLocaleDateString('vi-VN') : ''}</span>
                                <span>Báo cáo tuần đã ghi nhận</span>
                            </div>
                        </div>
                    </div>
                `;
            });
        }
        html += '</div>';
        content.innerHTML = html;
    } catch (e) { content.innerHTML = '<p class="text-rose-500 font-bold text-center">Lỗi tải dữ liệu.</p>'; }
}

function exportStudentProfile() {
    if (!currentInternshipId) return;
    Toast.fire({ icon: 'info', title: 'Đang kết xuất hồ sơ PDF...' });
    window.location.href = `export_student_profile.php?id=${currentInternshipId}`;
}

function closeTimelineDrawer() {
    document.getElementById('timelineOverlay').classList.add('opacity-0');
    document.getElementById('timelineDrawer').classList.add('translate-x-[110%]');
    setTimeout(() => document.getElementById('timelineOverlay').classList.add('hidden'), 500);
}

function filterStatus(status, btn) {
    document.querySelectorAll('.filter-btn').forEach(b => {
        b.className = "filter-btn text-xs font-medium text-slate-500 hover:text-slate-800 transition-colors px-3.5 py-2 rounded-lg border-none bg-transparent outline-none whitespace-nowrap cursor-pointer";
    });
    btn.className = "filter-btn text-xs font-semibold text-primary bg-white dark:bg-slate-800 px-3.5 py-2 rounded-lg shadow-sm transition-colors border-none outline-none whitespace-nowrap cursor-pointer";

    const rows = document.querySelectorAll('#internshipBody tr');
    rows.forEach(row => {
        const st = row.dataset.status || '';
        const comp = row.dataset.compliance || '';
        if (status === 'all') {
            row.style.display = '';
        } else if (status === 'risk') {
            row.style.display = (comp === 'warning' || comp === 'critical') ? '' : 'none';
        } else if (status === 'completed') {
            row.style.display = (st === 'completed') ? '' : 'none';
        } else if (status === 'suspended') {
            row.style.display = (st === 'suspended' || st === 'revoked') ? '' : 'none';
        }
    });
}

const INTERNSHIP_CSRF_TOKEN = <?= json_encode(CsrfManager::generateToken()) ?>;

async function sendReminder(id, name) {
    const result = await Swal.fire({
        title: 'Gửi nhắc nhở?',
        text: `Hệ thống sẽ gửi thông báo tới sinh viên ${name} về việc cập nhật báo cáo.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        confirmButtonText: 'Gửi ngay',
        cancelButtonText: 'Hủy',
        customClass: {
            popup: 'rounded-2xl',
            confirmButton: 'rounded-lg px-4 py-2 text-xs font-medium',
            cancelButton: 'rounded-lg px-4 py-2 text-xs font-medium'
        }
    });
    if (result.isConfirmed) {
        const fd = new FormData();
        fd.append('action', 'send_reminder');
        fd.append('internship_id', String(id));
        fd.append('csrf_token', INTERNSHIP_CSRF_TOKEN);
        try {
            const res = await fetch('internship_monitor.php', { method: 'POST', body: fd });
            const d = await res.json();
            if (d.success) {
                Toast.fire({ icon: 'success', title: d.message || 'Đã gửi nhắc nhở thành công!' });
            } else {
                Swal.fire('Lỗi', d.message || 'Không thể gửi nhắc nhở.', 'error');
            }
        } catch (err) {
            Swal.fire('Lỗi', 'Lỗi kết nối máy chủ.', 'error');
        }
    }
}

document.getElementById('internshipSearch').oninput = (e) => {
    const q = e.target.value.toLowerCase();
    document.querySelectorAll('#internshipBody tr').forEach(row => {
        row.style.display = row.innerText.toLowerCase().includes(q) ? '' : 'none';
    });
};
</script>

<style>
    .animate-entrance { animation: entrance 0.18s cubic-bezier(0.22, 1, 0.36, 1) forwards; }
    @keyframes entrance { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
    .no-scrollbar::-webkit-scrollbar { display: none; }
</style>

<?php include '../includes/footer.php'; ?>