<?php

/**
 * Smart-Thesis: Điều phối Hội đồng AI (Phiên bản Việt hóa)
 * Chức năng: Tự động lập lịch bảo vệ đồ án, tuân thủ quy chế đào tạo.
 */
require_once '../includes/auth.php';
require_once '../config/db.php';

checkRoles(['secretary', 'admin']);

$messages = [];

// --- LOGIC THUẬT TOÁN CSP LẬP LỊCH HỘI ĐỒNG VÀ THÔNG BÁO ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!\SmartThesis\Shared\Infrastructure\Security\CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        $messages[] = ['type' => 'error', 'text' => 'Lỗi bảo mật: CSRF token không hợp lệ hoặc đã hết hạn.'];
    } else {
        if (isset($_POST['action']) && $_POST['action'] === 'auto_schedule') {
            $result = \SmartThesis\Modules\Defense\Presentation\DefenseBridge::batchAutoSchedule(
                currentUser(),
                [currentRole()]
            );
            if ($result->isSuccess()) {
                $count = $result->getData()['scheduled_count'] ?? 0;
                $messages[] = ['type' => 'success', 'text' => "Động cơ CSP: Đã lập lịch thành công cho {$count} sinh viên!"];
            } else {
                $messages[] = ['type' => 'error', 'text' => $result->getError()];
            }
        }

        // --- XỬ LÝ GỬI THÔNG BÁO ---
        if (isset($_POST['action']) && $_POST['action'] === 'send_notifications') {
            try {
                require_once '../services/NotificationService.php';

                $schedules = fetchAll("
                    SELECT d.*, r.student_id, u.full_name as student_name
                    FROM defenses d
                    JOIN registrations r ON d.registration_id = r.id
                    JOIN users u ON r.student_id = u.id
                    WHERE d.deleted_at IS NULL
                      AND d.status != 'cancelled'
                      AND d.dean_approval_status = 'approved'
                ");

                $count = 0;
                foreach ($schedules as $s) {
                    $title = "THÔNG BÁO: Lịch bảo vệ Khóa luận tốt nghiệp";
                    $message = "Chào " . $s['student_name'] . ", bạn đã được xếp lịch bảo vệ tại " . $s['location'] . " vào lúc " . date('H:i', strtotime($s['defense_date'])) . " ngày " . date('d/m/Y', strtotime($s['defense_date'])) . ". Vui lòng có mặt đúng giờ.";

                    NotificationService::send((int)$s['student_id'], 'info', $title, $message, '/student/defense-schedule.php');
                    $count++;
                }
                if ($count > 0) {
                    $messages[] = ['type' => 'success', 'text' => "Đã gửi thông báo đa kênh cho $count sinh viên thành công!"];
                } else {
                    $messages[] = ['type' => 'error', 'text' => 'Chưa có lịch bảo vệ nào đã được Trưởng khoa phê duyệt để gửi thông báo.'];
                }
            } catch (Exception $e) {
                $messages[] = ['type' => 'error', 'text' => "Lỗi gửi thông báo: " . $e->getMessage()];
            }
        }
    }
}

// Lấy danh sách để hiển thị (Nhóm theo ngày và địa điểm)
$defense_list = fetchAll("
    SELECT d.*, u.full_name as student_name, COALESCE(r.lecturer_id, t.lecturer_id) as advisor_id
    FROM defenses d
    JOIN registrations r ON d.registration_id = r.id
    JOIN topics t ON r.topic_id = t.id
    JOIN users u ON r.student_id = u.id
    WHERE d.deleted_at IS NULL
      AND d.status != 'cancelled'
    ORDER BY d.defense_date ASC, d.location ASC
");

$councils = [];
foreach ($defense_list as $d) {
    $key = date('Y-m-d_H_i', strtotime($d['defense_date'])) . '_' . $d['location'];
    // Chúng ta nhóm theo khung giờ tương đối (Sáng/Chiều) và Phòng
    $hour = (int)date('H', strtotime($d['defense_date']));
    $session_key = ($hour < 12 ? 'Sáng' : 'Chiều') . '_' . date('Y-m-d', strtotime($d['defense_date'])) . '_' . $d['location'];
    
    if (!isset($councils[$session_key])) {
        $councils[$session_key] = [
            'defense_date' => $d['defense_date'],
            'location' => $d['location'],
            'session' => $hour < 12 ? 'Sáng' : 'Chiều',
            'defenses' => []
        ];
    }
    $councils[$session_key]['defenses'][] = $d;
}
$page_title = "Điều phối Hội đồng AI";
include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">
    <header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-medium text-primary dark:text-blue-400 mb-1.5">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">auto_schedule</span>
                <span>Điều phối hội đồng · Thuật toán tối ưu ràng buộc</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Điều phối Hội đồng AI</h1>
            <p class="text-slate-500 dark:text-slate-400 mt-1 text-xs sm:text-sm font-normal mb-0">Phân bổ hội đồng bảo vệ thông minh, tuân thủ 100% quy chế đào tạo.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
        <form method="POST">
            <?= \SmartThesis\Shared\Infrastructure\Security\CsrfManager::getFieldHtml() ?>
            <input type="hidden" name="action" value="auto_schedule">
            <button type="submit" class="min-h-[44px] px-4 py-2 bg-slate-900 hover:bg-primary text-white font-medium text-xs rounded-lg shadow-sm transition-colors flex items-center gap-2 cursor-pointer border-none">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">bolt</span>
                Kích hoạt lập lịch tự động
            </button>
        </form>

        <?php if (!empty($councils)): ?>
            <form method="POST">
                <?= \SmartThesis\Shared\Infrastructure\Security\CsrfManager::getFieldHtml() ?>
                <input type="hidden" name="action" value="send_notifications">
                <button type="submit" class="min-h-[44px] px-4 py-2 bg-white border border-slate-200 text-slate-800 font-medium text-xs rounded-lg hover:bg-slate-50 transition-colors flex items-center gap-2 cursor-pointer shadow-sm">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">send</span>
                    Gửi thông báo cho sinh viên
                </button>
            </form>
        <?php endif; ?>
        </div>
    </header>

    <?php foreach ($messages as $msg): ?>
        <div class="p-4 rounded-xl border flex items-center gap-3 <?= $msg['type'] === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800' ?>">
            <span class="material-symbols-outlined text-xl" aria-hidden="true"><?= $msg['type'] === 'success' ? 'verified' : 'report' ?></span>
            <p class="font-medium text-sm mb-0"><?= htmlE($msg['text']) ?></p>
        </div>
    <?php endforeach; ?>

    <!-- Lưới Hội đồng -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
        <?php foreach ($councils as $key => $c):
            $councilDefIds = array_values(array_unique(array_filter(array_map(static fn (array $df): int => (int)($df['id'] ?? 0), $c['defenses']))));
            $allCouncilMembers = [];
            if ($councilDefIds !== []) {
                $defPh = implode(',', array_fill(0, count($councilDefIds), '?'));
                $allCouncilMembers = fetchAll("
                    SELECT dcm.*, u.full_name
                    FROM defense_council_members dcm
                    JOIN users u ON dcm.lecturer_id = u.id
                    WHERE dcm.defense_id IN ({$defPh})
                    ORDER BY FIELD(dcm.council_role, 'Chủ tịch', 'Thư ký', 'Phản biện', 'Ủy viên')
                ", $councilDefIds);
            }

            $membersByDefenseId = [];
            $uniqueMembers = [];
            foreach ($allCouncilMembers as $cm) {
                $membersByDefenseId[(int)$cm['defense_id']][] = $cm;
                $uniqueKey = (int)$cm['lecturer_id'] . '|' . (string)$cm['council_role'];
                if (!isset($uniqueMembers[$uniqueKey])) {
                    $uniqueMembers[$uniqueKey] = $cm;
                }
            }
            $members = array_values($uniqueMembers);

            $isConflict = false;
            foreach ($c['defenses'] as $df) {
                $dfMembers = $membersByDefenseId[(int)($df['id'] ?? 0)] ?? [];
                foreach ($dfMembers as $m) {
                    if ((int)$m['lecturer_id'] === (int)($df['advisor_id'] ?? 0)) {
                        $isConflict = true;
                        break 2;
                    }
                }
            }
        ?>
            <div class="bg-white dark:bg-slate-900 rounded-xl border <?= $isConflict ? 'border-rose-300' : 'border-slate-200 dark:border-slate-800' ?> shadow-sm overflow-hidden">
                <div class="p-5 bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800">
                    <div class="flex flex-wrap justify-between items-center gap-2 mb-3">
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-0.5 bg-primary text-white rounded-md text-xs font-medium">
                                <?= htmlE($c['session']) ?>
                            </span>
                            <?php if ($isConflict): ?>
                                <span class="px-2 py-0.5 bg-rose-600 text-white text-xs font-medium rounded-md">
                                    Xung đột quy chế
                                </span>
                            <?php endif; ?>
                        </div>
                        <span class="text-xs font-mono font-medium text-slate-500 tabular-nums"><?= date('d/m/Y', strtotime($c['defense_date'])) ?></span>
                    </div>
                    <h2 class="text-lg font-semibold text-slate-900 dark:text-white m-0"><?= htmlE($c['location'] ?? 'Chưa xác định') ?></h2>
                    <p class="text-xs text-slate-500 font-normal mt-0.5 mb-0">Hội đồng bảo vệ</p>
                </div>

                <div class="p-5 space-y-5">
                    <div>
                        <p class="text-xs font-medium text-slate-500 mb-2.5">Thành viên hội đồng</p>
                        <div class="space-y-2">
                            <?php foreach ($members as $m): ?>
                                <div class="flex justify-between items-center bg-slate-50/70 p-2.5 rounded-lg border border-slate-200/80">
                                    <span class="text-xs font-medium text-slate-800"><?= htmlE($m['full_name']) ?></span>
                                    <span class="text-xs font-medium px-2 py-0.5 rounded-md border <?= $m['council_role'] === 'Chủ tịch' ? 'bg-amber-50 border-amber-200 text-amber-700' : 'bg-white border-slate-200 text-slate-600' ?>">
                                        <?= htmlE($m['council_role']) ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-200">
                        <p class="text-xs font-medium text-slate-500 mb-2.5">Sinh viên bảo vệ</p>
                        <div class="space-y-2">
                            <?php foreach ($c['defenses'] as $df): ?>
                                <div class="flex items-center gap-3">
                                    <span class="text-xs font-mono font-semibold text-primary w-12 tabular-nums"><?= date('H:i', strtotime($df['defense_date'])) ?></span>
                                    <span class="text-xs font-medium text-slate-800"><?= htmlE($df['student_name']) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>