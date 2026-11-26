<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
checkRoles(['secretary', 'admin', 'dean']);

use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

$page_title = 'Điều hành Hội đồng Bảo vệ';

$failDefense = static function (int $statusCode, string $title, string $message): never {
    if (file_exists(__DIR__ . '/../includes/error_page.php')) {
        require_once __DIR__ . '/../includes/error_page.php';
        render_error_page($statusCode, $title, $message, 'defense.php');
    }
    http_response_code($statusCode);
    exit($message);
};

// Handle Add Defense
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['schedule_defense'])) {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        $failDefense(403, 'Lỗi bảo mật (CSRF)', 'Phiên thao tác đã hết hạn hoặc CSRF token không hợp lệ.');
    }

    $members = [
        ['lecturer_id' => (int)($_POST['president_id'] ?? 0), 'role' => 'Chủ tịch'],
        ['lecturer_id' => (int)($_POST['secretary_id'] ?? 0), 'role' => 'Thư ký'],
        ['lecturer_id' => (int)($_POST['examiner_id'] ?? 0), 'role' => 'Phản biện'],
    ];
    if (!empty($_POST['member_id'])) {
        $members[] = ['lecturer_id' => (int)$_POST['member_id'], 'role' => 'Ủy viên'];
    }
    if (!empty($_POST['vice_president_id'])) {
        $members[] = ['lecturer_id' => (int)$_POST['vice_president_id'], 'role' => 'Ủy viên'];
    }

    $rawDate = str_replace('T', ' ', trim((string)($_POST['defense_date'] ?? '')));
    if (strlen($rawDate) === 16) {
        $rawDate .= ':00';
    }
    $location = trim((string)($_POST['location'] ?? ''));
    $regId = (int)($_POST['registration_id'] ?? 0);

    $startedTx = false;
    try {
        if (!$conn->inTransaction()) {
            $conn->beginTransaction();
            $startedTx = true;
        }

        $councilId = !empty($_POST['council_id']) ? (int)$_POST['council_id'] : null;
        if ($councilId === null || $councilId <= 0) {
            $regRow = fetchOne(
                "SELECT r.round_id
                 FROM registrations r
                 JOIN topics t ON r.topic_id = t.id
                 WHERE r.id = ? AND r.section_id IS NULL AND r.status IN ('approved', 'in_progress') AND t.type = 'thesis'
                 LIMIT 1 FOR UPDATE",
                [$regId]
            );
            $roundId = ($regRow && !empty($regRow['round_id'])) ? (int)$regRow['round_id'] : null;
            $dateOnly = substr($rawDate, 0, 10) ?: date('Y-m-d');
            $existingCouncil = fetchOne(
                "SELECT id FROM defense_councils
                 WHERE status != 'cancelled'
                   AND (round_id = ? OR (? IS NULL AND round_id IS NULL))
                   AND room = ?
                   AND DATE(defense_date) = DATE(?)
                 ORDER BY id DESC LIMIT 1 FOR UPDATE",
                [$roundId, $roundId, $location, $dateOnly]
            );
            if ($existingCouncil && !empty($existingCouncil['id'])) {
                $councilId = (int)$existingCouncil['id'];
            } else {
                execute(
                    "INSERT INTO defense_councils (round_id, council_name, program_type, defense_date, session, time_slot, room, status) VALUES (?, ?, 'standard', ?, 'morning', '08:00-11:30', ?, 'scheduled')",
                    [$roundId, 'Hội đồng Bảo vệ ' . ($location ?: $dateOnly), $dateOnly, $location ?: 'P.Hội đồng']
                );
                $councilId = (int)$conn->lastInsertId();
            }
        }

        $result = \SmartThesis\Modules\Defense\Presentation\DefenseBridge::scheduleDefense([
            'registration_id' => $regId,
            'defense_date' => $rawDate,
            'location' => $location,
            'council_id' => $councilId,
            'members' => $members,
        ], currentUser(), [currentRole()]);

        if ($result->isSuccess()) {
            if ($conn->inTransaction()) {
                $conn->commit();
            }
            setFlash('success', 'Đã thiết lập Hội đồng thành công! Đang chờ Trưởng khoa phê duyệt.');
        } else {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            setFlash('danger', $result->getError());
        }
    } catch (\Throwable $e) {
        if ($startedTx && $conn->inTransaction()) {
            $conn->rollBack();
        }
        setFlash('danger', 'Lỗi thiết lập hội đồng: ' . $e->getMessage());
    }
    redirect('defense.php');
}

// Handle Dean Approval
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_approval'])) {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        $failDefense(403, 'Lỗi bảo mật (CSRF)', 'Phiên thao tác đã hết hạn hoặc CSRF token không hợp lệ.');
    }
    if (currentRole() !== 'dean') {
        $failDefense(403, 'Không đủ thẩm quyền', 'Chỉ Trưởng khoa (Dean) mới được phép phê duyệt nghị quyết hội đồng.');
    }

    $defense_id = (int)$_POST['defense_id'];
    $status = $_POST['status']; // 'approved' or 'rejected'
    
    $result = \SmartThesis\Modules\Defense\Presentation\DefenseBridge::approveDefenseResolution(
        $defense_id,
        currentUser(),
        [currentRole()],
        $status === 'approved' ? 'approve' : 'reject'
    );

    if ($result->isSuccess()) {
        setFlash($status === 'approved' ? 'success' : 'warning', 'Đã cập nhật trạng thái phê duyệt Hội đồng.');
    } else {
        setFlash('danger', $result->getError());
    }
    redirect('defense.php');
}

// Handle Update Pending Defense
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_defense'])) {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        $failDefense(403, 'Lỗi bảo mật (CSRF)', 'Phiên thao tác đã hết hạn hoặc CSRF token không hợp lệ.');
    }

    $defenseId = (int)($_POST['defense_id'] ?? 0);
    $rawDate = str_replace('T', ' ', trim((string)($_POST['defense_date'] ?? '')));
    if (strlen($rawDate) === 16) {
        $rawDate .= ':00';
    }
    $location = trim((string)($_POST['location'] ?? ''));

    $members = [
        ['lecturer_id' => (int)($_POST['president_id'] ?? 0), 'role' => 'Chủ tịch'],
        ['lecturer_id' => (int)($_POST['secretary_id'] ?? 0), 'role' => 'Thư ký'],
        ['lecturer_id' => (int)($_POST['examiner_id'] ?? 0), 'role' => 'Phản biện'],
    ];
    if (!empty($_POST['member_id'])) {
        $members[] = ['lecturer_id' => (int)$_POST['member_id'], 'role' => 'Ủy viên'];
    }
    if (!empty($_POST['vice_president_id'])) {
        $members[] = ['lecturer_id' => (int)$_POST['vice_president_id'], 'role' => 'Ủy viên'];
    }

    $result = \SmartThesis\Modules\Defense\Presentation\DefenseBridge::updateDefense(
        $defenseId,
        [
            'defense_date' => $rawDate,
            'location' => $location,
            'members' => $members,
        ],
        currentUser(),
        [currentRole()]
    );

    if ($result->isSuccess()) {
        setFlash('success', 'Đã cập nhật lịch bảo vệ và danh sách hội đồng thành công.');
    } else {
        setFlash('danger', $result->getError());
    }
    redirect('defense.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        $failDefense(403, 'Lỗi bảo mật (CSRF)', 'Phiên thao tác đã hết hạn hoặc CSRF token không hợp lệ.');
    }
    $rawDeleteId = (string)$_POST['delete_id'];
    $decodedDeleteId = decodeId($rawDeleteId);
    $id = $decodedDeleteId !== null ? (int)$decodedDeleteId : (filter_var($rawDeleteId, FILTER_VALIDATE_INT) ?: 0);
    $result = \SmartThesis\Modules\Defense\Presentation\DefenseBridge::cancelDefense(
        $id,
        currentUser(),
        [currentRole()]
    );
    if ($result->isSuccess()) {
        setFlash('warning', 'Đã hủy lịch bảo vệ.');
    } else {
        setFlash('danger', $result->getError());
    }
    redirect('defense.php');
}

// Pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;
$total_records = fetchOne("SELECT COUNT(*) as total FROM defenses WHERE deleted_at IS NULL")['total'];
$total_pages = ceil($total_records / $limit);

$schedules = fetchAll("
    SELECT d.*, s.full_name as student_name, s.username as student_code, t.title as topic_title
    FROM defenses d
    JOIN registrations r ON d.registration_id = r.id
    JOIN users s ON r.student_id = s.id
    JOIN topics t ON r.topic_id = t.id
    WHERE d.deleted_at IS NULL
    ORDER BY d.defense_date ASC
    LIMIT $limit OFFSET $offset
");

if (!empty($schedules)) {
    $defense_ids = array_column($schedules, 'id');
    $placeholders = implode(',', array_fill(0, count($defense_ids), '?'));
    $all_members = fetchAll("
        SELECT u.full_name, u.academic_rank, dcm.council_role, dcm.defense_id, dcm.lecturer_id
        FROM defense_council_members dcm 
        JOIN users u ON dcm.lecturer_id = u.id 
        WHERE dcm.defense_id IN ($placeholders)
        ORDER BY FIELD(dcm.council_role, 'Chủ tịch', 'Thư ký', 'Phản biện', 'Ủy viên')
    ", $defense_ids);
    $members_by_defense = [];
    foreach ($all_members as $mem) { $members_by_defense[$mem['defense_id']][] = $mem; }
    foreach ($schedules as &$sch) { $sch['council'] = $members_by_defense[$sch['id']] ?? []; }
}

$candidates = fetchAll("
    SELECT r.id, s.full_name, s.username as student_code, t.title, r.lecturer_id
    FROM registrations r
    JOIN users s ON r.student_id = s.id
    JOIN topics t ON r.topic_id = t.id
    WHERE r.section_id IS NULL
      AND r.status IN ('approved', 'in_progress')
      AND t.type = 'thesis'
      AND t.deleted_at IS NULL
      AND r.eligible_for_defense = 1
      AND r.id NOT IN (
          SELECT registration_id
          FROM defenses
          WHERE deleted_at IS NULL
            AND status != 'cancelled'
            AND COALESCE(dean_approval_status, 'pending') != 'rejected'
      )
    ORDER BY r.id ASC
");
$gradedRegsRows = fetchAll("SELECT DISTINCT registration_id FROM grades");
$gradedRegistrationMap = array_flip(array_map('intval', array_column($gradedRegsRows, 'registration_id')));
$lecturers = fetchAll("
    SELECT id, full_name, academic_rank
    FROM users
    WHERE role = 'lecturer'
      AND is_active = 1
      AND is_deleted = 0
      AND deleted_at IS NULL
      AND account_status = 'active'
    ORDER BY full_name ASC
");
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0 animate-entrance">
    <!-- Header -->
    <header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-medium text-primary dark:text-blue-400 mb-1.5">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">gavel</span>
                <span>Điều hành hội đồng &amp; Lịch bảo vệ</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Điều hành Hội đồng Bảo vệ</h1>
            <p class="text-slate-500 dark:text-slate-400 mt-1 font-normal text-xs sm:text-sm max-w-2xl mb-0">Quản lý lịch trình, phân bổ hội đồng và theo dõi phê duyệt cấp Khoa.</p>
        </div>
        <button type="button" onclick="document.getElementById('addModal').classList.remove('hidden')" class="min-h-[44px] px-4 py-2 bg-slate-900 dark:bg-primary-600 text-white font-medium rounded-lg shadow-sm hover:bg-primary transition-colors flex items-center gap-2 text-xs cursor-pointer border-none">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">calendar_add_on</span>
            Xếp lịch mới
        </button>
    </header>

    <?php if (hasFlash('success')): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl p-3.5 flex items-center gap-3 shadow-sm" role="status">
            <span class="material-symbols-outlined text-emerald-600 text-[20px]" aria-hidden="true">check_circle</span>
            <span class="font-medium text-sm"><?= htmlE(getFlash('success')) ?></span>
        </div>
    <?php endif; ?>
    <?php if (hasFlash('warning')): ?>
        <div class="bg-amber-50 border border-amber-200 text-amber-800 rounded-xl p-3.5 flex items-center gap-3 shadow-sm" role="status">
            <span class="material-symbols-outlined text-amber-600 text-[20px]" aria-hidden="true">warning</span>
            <span class="font-medium text-sm"><?= htmlE(getFlash('warning')) ?></span>
        </div>
    <?php endif; ?>
    <?php if (hasFlash('danger') || hasFlash('error')): ?>
        <?php $errMsg = hasFlash('danger') ? getFlash('danger') : getFlash('error'); ?>
        <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl p-3.5 flex items-center gap-3 shadow-sm" role="alert">
            <span class="material-symbols-outlined text-rose-600 text-[20px]" aria-hidden="true">error</span>
            <span class="font-medium text-sm"><?= htmlE($errMsg) ?></span>
        </div>
    <?php endif; ?>

    <!-- Content Card -->
    <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50 dark:bg-slate-800/60">
                    <tr class="text-xs font-medium text-slate-500 border-b border-slate-200 dark:border-slate-800">
                        <th class="py-3.5 px-5">Thời gian &amp; Địa điểm</th>
                        <th class="py-3.5 px-5">Sinh viên &amp; Đề tài</th>
                        <th class="py-3.5 px-5">Hội đồng đánh giá</th>
                        <th class="py-3.5 px-5 text-right">Tác vụ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    <?php if (empty($schedules)): ?>
                        <tr><td colspan="4" class="py-12 text-center"><p class="text-slate-500 font-medium text-sm mb-0">Chưa có lịch bảo vệ</p></td></tr>
                    <?php else: ?>
                        <?php foreach ($schedules as $idx => $s): ?>
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-4 px-5">
                                    <div class="space-y-1.5">
                                        <p class="text-lg font-mono font-semibold text-primary leading-none tabular-nums mb-0"><?= date('H:i', strtotime($s['defense_date'])) ?></p>
                                        <p class="text-xs font-mono font-medium text-slate-500 tabular-nums mb-0"><?= date('d/m/Y', strtotime($s['defense_date'])) ?></p>
                                        <div class="flex items-center gap-1.5 px-2.5 py-0.5 bg-slate-100 rounded-md text-xs font-medium text-slate-600 w-fit border border-slate-200">
                                            <span class="material-symbols-outlined text-[14px]" aria-hidden="true">map</span> <?= htmlE($s['location']) ?>
                                        </div>
                                        <?php 
                                        $status_map = [
                                            'pending' => ['label' => 'Chờ duyệt', 'class' => 'bg-amber-50 text-amber-700 border-amber-200'],
                                            'approved' => ['label' => 'Đã duyệt', 'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
                                            'rejected' => ['label' => 'Từ chối', 'class' => 'bg-rose-50 text-rose-700 border-rose-200']
                                        ];
                                        $st = $status_map[$s['dean_approval_status']] ?? $status_map['pending'];
                                        ?>
                                        <span class="inline-flex px-2.5 py-0.5 rounded-md border <?= $st['class'] ?> text-xs font-medium"><?= $st['label'] ?></span>
                                    </div>
                                </td>
                                <td class="py-4 px-5">
                                    <div class="max-w-md">
                                        <div class="flex items-center gap-3 mb-2">
                                            <div class="w-9 h-9 rounded-lg bg-primary/10 text-primary flex items-center justify-center font-semibold text-xs shrink-0"><?= htmlE(mb_strtoupper(mb_substr((string)$s['student_name'], 0, 1, 'UTF-8'), 'UTF-8')) ?></div>
                                            <div>
                                                <p class="font-semibold text-sm text-slate-900 dark:text-white leading-tight mb-0.5"><?= htmlE($s['student_name']) ?></p>
                                                <p class="text-xs font-mono text-slate-500 tabular-nums mb-0"><?= htmlE($s['student_code']) ?></p>
                                            </div>
                                        </div>
                                        <p class="text-xs font-normal text-slate-600 leading-relaxed line-clamp-2 mb-0"><?= htmlE($s['topic_title']) ?></p>
                                    </div>
                                </td>
                                <td class="py-4 px-5">
                                    <div class="grid grid-cols-2 gap-2 min-w-[300px]">
                                        <?php 
                                        $role_icons = [
                                            'Chủ tịch'  => 'stars',
                                            'Phản biện' => 'gavel',
                                            'Thư ký'    => 'history_edu',
                                            'Ủy viên'   => 'person_check',
                                        ];
                                        foreach ($s['council'] as $mem): 
                                        ?>
                                            <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200">
                                                <div class="flex items-center gap-1.5 mb-0.5">
                                                    <span class="material-symbols-outlined text-[14px] text-primary" aria-hidden="true"><?= $role_icons[$mem['council_role']] ?? 'person' ?></span>
                                                    <span class="text-[11px] font-medium text-slate-500"><?= htmlE($mem['council_role']) ?></span>
                                                </div>
                                                <p class="text-xs font-semibold text-slate-800 truncate mb-0"><?= htmlE(formatAcademicName($mem['academic_rank'] ?? null, $mem['full_name'] ?? '')) ?></p>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </td>
                                <td class="py-4 px-5 text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                    <?php if (currentRole() === 'dean' && $s['dean_approval_status'] === 'pending'): ?>
                                        <form method="POST" class="inline">
                                            <?= CsrfManager::getFieldHtml() ?>
                                            <input type="hidden" name="update_approval" value="1">
                                            <input type="hidden" name="defense_id" value="<?= (int)$s['id'] ?>">
                                            <button type="submit" name="status" value="approved" aria-label="Phê duyệt lịch bảo vệ của <?= htmlE($s['student_name']) ?>" class="min-w-[44px] min-h-[44px] rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 hover:bg-emerald-600 hover:text-white transition-colors flex items-center justify-center shadow-sm cursor-pointer" title="Phê duyệt">
                                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">done_all</span>
                                            </button>
                                        </form>
                                        <form method="POST" class="inline">
                                            <?= CsrfManager::getFieldHtml() ?>
                                            <input type="hidden" name="update_approval" value="1">
                                            <input type="hidden" name="defense_id" value="<?= (int)$s['id'] ?>">
                                            <button type="submit" name="status" value="rejected" aria-label="Từ chối lịch bảo vệ của <?= htmlE($s['student_name']) ?>" class="min-w-[44px] min-h-[44px] rounded-lg bg-rose-50 border border-rose-200 text-rose-700 hover:bg-rose-600 hover:text-white transition-colors flex items-center justify-center shadow-sm cursor-pointer" title="Từ chối">
                                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">close</span>
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if (in_array(currentRole(),['secretary','admin','dean'],true)): ?>
                                        <a href="../lecturer/assessment_document.php?reg_id=<?= (int)$s['registration_id'] ?>" aria-label="Xem hoặc in biên bản đã lưu của <?= htmlE($s['student_name']) ?>" class="min-w-[44px] min-h-[44px] rounded-lg bg-primary/10 border border-primary/20 text-primary hover:bg-primary hover:text-white transition-colors flex items-center justify-center" title="Xem / in biên bản đã lưu"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">description</span></a>
                                    <?php endif; ?>
                                    
                                    <?php
                                    $canModifyDefense = in_array(currentRole(), ['secretary', 'admin'], true)
                                        && ($s['dean_approval_status'] ?? 'pending') !== 'approved'
                                        && ($s['status'] ?? '') !== 'completed'
                                        && ($s['status'] ?? '') !== 'cancelled'
                                        && !isset($gradedRegistrationMap[(int)$s['registration_id']]);
                                    if ($canModifyDefense):
                                        $editPayload = json_encode([
                                            'id' => (int)$s['id'],
                                            'student_name' => (string)$s['student_name'],
                                            'defense_date' => date('Y-m-d\TH:i', strtotime((string)$s['defense_date'])),
                                            'location' => (string)$s['location'],
                                            'members' => array_map(static fn($m) => ['lecturer_id' => (int)($m['lecturer_id'] ?? 0), 'role' => (string)($m['council_role'] ?? '')], $s['council'] ?? []),
                                        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
                                    ?>
                                    <button type="button" data-defense="<?= htmlE($editPayload) ?>" onclick="openEditDefenseModal(this)" aria-label="Chỉnh sửa lịch và hội đồng của <?= htmlE($s['student_name']) ?>" class="min-w-[44px] min-h-[44px] rounded-lg bg-white border border-slate-200 text-slate-600 hover:text-primary hover:bg-primary/5 transition-colors flex items-center justify-center shadow-sm cursor-pointer" title="Chỉnh sửa lịch & hội đồng">
                                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">edit_calendar</span>
                                    </button>
                                    <form method="POST" class="inline" onsubmit="return confirm('Hủy lịch bảo vệ này?')">
                                        <?= CsrfManager::getFieldHtml() ?>
                                        <input type="hidden" name="delete_id" value="<?= htmlE(encodeId($s['id'])) ?>">
                                        <button type="submit" aria-label="Hủy lịch bảo vệ của <?= htmlE($s['student_name']) ?>" class="min-w-[44px] min-h-[44px] rounded-lg bg-white border border-slate-200 text-slate-500 hover:text-rose-600 hover:bg-rose-50 transition-colors flex items-center justify-center shadow-sm cursor-pointer" title="Hủy lịch">
                                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">delete_sweep</span>
                                        </button>
                                    </form>
                                    <?php endif; ?>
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

<!-- Minutes Viewer Modal -->
<div id="minutesModal" class="hidden fixed inset-0 z-[110] bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl w-full max-w-2xl overflow-hidden flex flex-col shadow-md border border-slate-200">
        <div class="p-5 border-b border-slate-200 bg-slate-50 flex justify-between items-center">
            <h2 class="text-lg font-semibold text-slate-900 font-headline flex items-center gap-2.5 m-0">
                <span class="material-symbols-outlined text-primary text-xl" aria-hidden="true">history_edu</span>
                Biên bản Hội đồng: <span id="modalStudentName" class="text-primary"></span>
            </h2>
            <button type="button" onclick="document.getElementById('minutesModal').classList.add('hidden')" aria-label="Đóng cửa sổ biên bản" class="w-10 h-10 rounded-lg hover:bg-white transition-colors text-slate-500 flex items-center justify-center cursor-pointer"><span class="material-symbols-outlined" aria-hidden="true">close</span></button>
        </div>
        <div class="p-5 sm:p-6 bg-white">
            <div id="minutesContent" class="p-4 sm:p-5 bg-slate-50 rounded-xl border border-slate-200 text-slate-700 font-normal text-sm leading-relaxed whitespace-pre-wrap min-h-[260px] max-h-[60vh] overflow-y-auto">
                <!-- Content injected via JS -->
            </div>
        </div>
        <div class="p-4 border-t border-slate-200 bg-slate-50 text-right">
            <button type="button" onclick="document.getElementById('minutesModal').classList.add('hidden')" class="px-5 py-2 min-h-[44px] bg-slate-900 text-white rounded-lg font-medium text-xs hover:bg-primary transition-colors cursor-pointer">Đóng</button>
        </div>
    </div>
</div>

<script>
    function viewMinutes(name, minutes) {
        document.getElementById('modalStudentName').textContent = name;
        document.getElementById('minutesContent').textContent = minutes;
        document.getElementById('minutesModal').classList.remove('hidden');
    }
</script>

<!-- Modal -->
<div id="addModal" class="hidden fixed inset-0 z-[100] bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <form method="POST" class="bg-white rounded-2xl w-full max-w-4xl overflow-hidden flex flex-col shadow-md border border-slate-200">
        <?= CsrfManager::getFieldHtml() ?>
        <input type="hidden" name="schedule_defense" value="1">
        <div class="p-5 sm:p-6 border-b border-slate-200 bg-slate-50 flex justify-between items-center">
            <h2 class="text-lg font-semibold text-slate-900 font-headline flex items-center gap-2.5 m-0">
                <span class="material-symbols-outlined text-primary text-xl" aria-hidden="true">gavel</span>
                Thiết lập Hội đồng Bảo vệ
            </h2>
            <button type="button" onclick="document.getElementById('addModal').classList.add('hidden')" aria-label="Đóng cửa sổ thiết lập hội đồng" class="w-10 h-10 rounded-lg hover:bg-white transition-colors text-slate-500 flex items-center justify-center cursor-pointer"><span class="material-symbols-outlined" aria-hidden="true">close</span></button>
        </div>
        <div class="p-5 sm:p-6 space-y-5 max-h-[75vh] overflow-y-auto custom-scrollbar">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="space-y-4">
                    <div>
                        <label for="def-add-reg" class="block text-xs font-medium text-slate-700 mb-1.5">Sinh viên &amp; Đề tài ứng viên</label>
                        <select id="def-add-reg" name="registration_id" required class="w-full min-h-[44px] bg-white border border-slate-200 rounded-lg px-3.5 py-2.5 text-sm font-medium outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary transition-colors">
                            <option value="" disabled selected>-- Chọn sinh viên --</option>
                            <?php foreach ($candidates as $c): ?>
                                <option value="<?= $c['id'] ?>"><?= htmlE($c['student_code']) ?> - <?= htmlE($c['full_name']) ?> (<?= htmlE(substr($c['title'], 0, 40)) ?>...)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="def-add-date" class="block text-xs font-medium text-slate-700 mb-1.5">Thời gian</label>
                            <input id="def-add-date" type="datetime-local" name="defense_date" required class="w-full min-h-[44px] bg-white border border-slate-200 rounded-lg px-3.5 py-2.5 text-sm font-mono font-medium outline-none focus:border-primary">
                        </div>
                        <div>
                            <label for="def-add-loc" class="block text-xs font-medium text-slate-700 mb-1.5">Địa điểm</label>
                            <input id="def-add-loc" type="text" name="location" required value="Phòng Hội thảo Khoa" class="w-full min-h-[44px] bg-white border border-slate-200 rounded-lg px-3.5 py-2.5 text-sm font-medium outline-none focus:border-primary" placeholder="P.102, Trạm...">
                        </div>
                    </div>
                    <div class="p-4 bg-blue-50/60 rounded-xl border border-blue-200 flex items-start gap-3">
                        <span class="material-symbols-outlined text-primary text-[18px] mt-0.5 shrink-0" aria-hidden="true">info</span>
                        <div class="text-xs font-medium text-slate-700 leading-relaxed">
                            Hệ thống sẽ tự động kiểm tra quy chế: <br>
                            1. Không trùng lặp thành viên. <br>
                            2. Giảng viên hướng dẫn không được tham gia.
                        </div>
                    </div>
                </div>

                <!-- Council Designer -->
                <div class="bg-slate-900 rounded-xl p-5 text-white space-y-4">
                    <p class="text-xs font-semibold text-slate-300 m-0">Cấu hình thành viên hội đồng</p>
                    <div class="grid grid-cols-1 gap-3.5">
                        <div class="space-y-1">
                            <label for="def-add-pres" class="text-xs font-medium text-blue-300 block">01. Chủ tịch Hội đồng (*)</label>
                            <select id="def-add-pres" name="president_id" required class="w-full min-h-[44px] bg-white/10 border border-white/15 rounded-lg px-3.5 py-2 text-sm font-medium outline-none focus:border-primary transition-colors">
                                <option value="" disabled selected class="text-slate-900">-- Chọn Giảng viên --</option>
                                <?php foreach ($lecturers as $l): ?>
                                    <option value="<?= $l['id'] ?>" class="text-slate-900"><?= htmlE(formatAcademicName($l['academic_rank'] ?? null, $l['full_name'] ?? '')) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="space-y-1">
                            <label for="def-add-sec" class="text-xs font-medium text-emerald-300 block">02. Thư ký Hội đồng (*)</label>
                            <select id="def-add-sec" name="secretary_id" required class="w-full min-h-[44px] bg-white/10 border border-white/15 rounded-lg px-3.5 py-2 text-sm font-medium outline-none focus:border-primary transition-colors">
                                <option value="" disabled selected class="text-slate-900">-- Chọn Giảng viên --</option>
                                <?php foreach ($lecturers as $l): ?>
                                    <option value="<?= $l['id'] ?>" class="text-slate-900"><?= htmlE(formatAcademicName($l['academic_rank'] ?? null, $l['full_name'] ?? '')) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="space-y-1">
                            <label for="def-add-exam" class="text-xs font-medium text-amber-300 block">03. Ủy viên Phản biện (*)</label>
                            <select id="def-add-exam" name="examiner_id" required class="w-full min-h-[44px] bg-white/10 border border-white/15 rounded-lg px-3.5 py-2 text-sm font-medium outline-none focus:border-primary transition-colors">
                                <option value="" disabled selected class="text-slate-900">-- Chọn Giảng viên --</option>
                                <?php foreach ($lecturers as $l): ?>
                                    <option value="<?= $l['id'] ?>" class="text-slate-900"><?= htmlE(formatAcademicName($l['academic_rank'] ?? null, $l['full_name'] ?? '')) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="space-y-1">
                            <label for="def-add-mem" class="text-xs font-medium text-slate-300 block">04. Ủy viên Hội đồng (Tùy chọn)</label>
                            <select id="def-add-mem" name="member_id" class="w-full min-h-[44px] bg-white/10 border border-white/15 rounded-lg px-3.5 py-2 text-sm font-medium outline-none focus:border-primary transition-colors">
                                <option value="" selected class="text-slate-900">-- Không chọn (Hội đồng 3 thành viên) --</option>
                                <?php foreach ($lecturers as $l): ?>
                                    <option value="<?= $l['id'] ?>" class="text-slate-900"><?= htmlE(formatAcademicName($l['academic_rank'] ?? null, $l['full_name'] ?? '')) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="space-y-1">
                            <label for="def-add-vp" class="text-xs font-medium text-slate-300 block">05. Ủy viên 2 (Tùy chọn)</label>
                            <select id="def-add-vp" name="vice_president_id" class="w-full min-h-[44px] bg-white/10 border border-white/15 rounded-lg px-3.5 py-2 text-sm font-medium outline-none focus:border-primary transition-colors">
                                <option value="" selected class="text-slate-900">-- Không chọn --</option>
                                <?php foreach ($lecturers as $l): ?>
                                    <option value="<?= $l['id'] ?>" class="text-slate-900"><?= htmlE(formatAcademicName($l['academic_rank'] ?? null, $l['full_name'] ?? '')) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="px-6 py-4 border-t border-slate-200 bg-slate-50 flex justify-end gap-3">
            <button type="button" onclick="document.getElementById('addModal').classList.add('hidden')" class="px-4 py-2 min-h-[44px] rounded-lg border border-slate-200 bg-white text-slate-700 font-medium text-xs hover:bg-slate-50 cursor-pointer transition-colors">Hủy bỏ</button>
            <button type="submit" class="px-5 py-2 min-h-[44px] bg-slate-900 hover:bg-primary text-white rounded-lg font-medium text-xs shadow-sm transition-colors flex items-center justify-center gap-2 cursor-pointer">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">verified</span> Lưu &amp; Gửi duyệt
            </button>
        </div>
    </form>
</div>

<script>
    const candidateAdvisors = <?= json_encode(array_column($candidates, 'lecturer_id', 'id')) ?>;
    document.querySelector('#addModal form').onsubmit = function(e) {
        const studentId = document.getElementsByName('registration_id')[0].value;
        const advisorId = candidateAdvisors[studentId];
        const roles = ['president_id', 'secretary_id', 'examiner_id', 'member_id', 'vice_president_id'];
        const selectedIds = roles
            .map(name => (document.getElementsByName(name)[0] ? document.getElementsByName(name)[0].value : ""))
            .filter(id => id !== "");

        if (new Set(selectedIds).size !== selectedIds.length) {
            alert('Lỗi: Một Giảng viên không thể kiêm nhiệm nhiều vai trò!');
            e.preventDefault(); return false;
        }
        if (advisorId !== undefined && advisorId !== null && selectedIds.includes(advisorId.toString())) {
            alert('Vi phạm quy chế: Giảng viên hướng dẫn không được phép tham gia Hội đồng này.');
            e.preventDefault(); return false;
        }
        return true;
    };

    function openEditDefenseModal(btn) {
        const payload = JSON.parse(btn.getAttribute('data-defense') || '{}');
        if (!payload.id) return;
        document.getElementById('edit_defense_id').value = payload.id;
        document.getElementById('edit_defense_student').textContent = payload.student_name || '';
        document.getElementById('edit_defense_date').value = payload.defense_date || '';
        document.getElementById('edit_defense_location').value = payload.location || '';

        const setSelect = (id, val) => {
            const el = document.getElementById(id);
            if (el) el.value = val ? String(val) : '';
        };
        setSelect('edit_president_id', '');
        setSelect('edit_secretary_id', '');
        setSelect('edit_examiner_id', '');
        setSelect('edit_member_id', '');
        setSelect('edit_vice_president_id', '');

        const extras = [];
        (payload.members || []).forEach(m => {
            if (m.role === 'Chủ tịch') setSelect('edit_president_id', m.lecturer_id);
            else if (m.role === 'Thư ký') setSelect('edit_secretary_id', m.lecturer_id);
            else if (m.role === 'Phản biện') setSelect('edit_examiner_id', m.lecturer_id);
            else extras.push(m.lecturer_id);
        });
        if (extras[0]) setSelect('edit_member_id', extras[0]);
        if (extras[1]) setSelect('edit_vice_president_id', extras[1]);

        document.getElementById('editDefenseModal').classList.remove('hidden');
    }

    const editForm = document.getElementById('editDefenseForm');
    if (editForm) {
        editForm.onsubmit = function(e) {
            const ids = ['edit_president_id', 'edit_secretary_id', 'edit_examiner_id', 'edit_member_id', 'edit_vice_president_id']
                .map(id => document.getElementById(id)?.value || '')
                .filter(v => v !== '');
            if (new Set(ids).size !== ids.length) {
                alert('Lỗi: Một Giảng viên không thể kiêm nhiệm nhiều vai trò!');
                e.preventDefault();
                return false;
            }
            return true;
        };
    }
</script>

<!-- Edit Pending Defense Modal -->
<div id="editDefenseModal" class="hidden fixed inset-0 z-[105] bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <form method="POST" id="editDefenseForm" class="bg-white rounded-2xl w-full max-w-3xl overflow-hidden flex flex-col shadow-md border border-slate-200">
        <?= CsrfManager::getFieldHtml() ?>
        <input type="hidden" name="update_defense" value="1">
        <input type="hidden" name="defense_id" id="edit_defense_id" value="0">
        <div class="p-5 border-b border-slate-200 bg-slate-50 flex justify-between items-center">
            <div>
                <h2 class="text-lg font-semibold text-slate-900 font-headline m-0">Cập nhật Lịch &amp; Hội đồng Bảo vệ</h2>
                <p class="text-xs text-slate-500 mt-0.5 mb-0">Sinh viên: <strong id="edit_defense_student" class="text-slate-800"></strong> (Chỉ cho phép chỉnh sửa khi lịch đang chờ duyệt)</p>
            </div>
            <button type="button" onclick="document.getElementById('editDefenseModal').classList.add('hidden')" aria-label="Đóng cửa sổ cập nhật lịch bảo vệ" class="w-10 h-10 rounded-lg hover:bg-white text-slate-500 flex items-center justify-center cursor-pointer transition-colors"><span class="material-symbols-outlined" aria-hidden="true">close</span></button>
        </div>
        <div class="p-5 sm:p-6 space-y-5 max-h-[70vh] overflow-y-auto">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="edit_defense_date" class="block text-xs font-medium text-slate-700 mb-1.5">Thời gian bảo vệ</label>
                    <input type="datetime-local" name="defense_date" id="edit_defense_date" required class="w-full min-h-[44px] bg-slate-50 border border-slate-200 rounded-lg px-3.5 py-2 text-sm font-mono font-medium outline-none focus:border-primary">
                </div>
                <div>
                    <label for="edit_defense_location" class="block text-xs font-medium text-slate-700 mb-1.5">Địa điểm / Phòng</label>
                    <input type="text" name="location" id="edit_defense_location" required class="w-full min-h-[44px] bg-slate-50 border border-slate-200 rounded-lg px-3.5 py-2 text-sm font-medium outline-none focus:border-primary">
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5 bg-slate-900 text-white p-5 rounded-xl">
                <div>
                    <label for="edit_president_id" class="text-xs font-medium text-blue-300 block mb-1">Chủ tịch Hội đồng (*)</label>
                    <select name="president_id" id="edit_president_id" required class="w-full min-h-[44px] bg-white/10 border border-white/15 rounded-lg px-3.5 py-2 text-sm font-medium">
                        <option value="" class="text-slate-900">-- Chọn Giảng viên --</option>
                        <?php foreach ($lecturers as $l): ?>
                            <option value="<?= $l['id'] ?>" class="text-slate-900"><?= htmlE(formatAcademicName($l['academic_rank'] ?? null, $l['full_name'] ?? '')) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="edit_secretary_id" class="text-xs font-medium text-emerald-300 block mb-1">Thư ký Hội đồng (*)</label>
                    <select name="secretary_id" id="edit_secretary_id" required class="w-full min-h-[44px] bg-white/10 border border-white/15 rounded-lg px-3.5 py-2 text-sm font-medium">
                        <option value="" class="text-slate-900">-- Chọn Giảng viên --</option>
                        <?php foreach ($lecturers as $l): ?>
                            <option value="<?= $l['id'] ?>" class="text-slate-900"><?= htmlE(formatAcademicName($l['academic_rank'] ?? null, $l['full_name'] ?? '')) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="edit_examiner_id" class="text-xs font-medium text-amber-300 block mb-1">Ủy viên Phản biện (*)</label>
                    <select name="examiner_id" id="edit_examiner_id" required class="w-full min-h-[44px] bg-white/10 border border-white/15 rounded-lg px-3.5 py-2 text-sm font-medium">
                        <option value="" class="text-slate-900">-- Chọn Giảng viên --</option>
                        <?php foreach ($lecturers as $l): ?>
                            <option value="<?= $l['id'] ?>" class="text-slate-900"><?= htmlE(formatAcademicName($l['academic_rank'] ?? null, $l['full_name'] ?? '')) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="edit_member_id" class="text-xs font-medium text-slate-300 block mb-1">Ủy viên (Tùy chọn)</label>
                    <select name="member_id" id="edit_member_id" class="w-full min-h-[44px] bg-white/10 border border-white/15 rounded-lg px-3.5 py-2 text-sm font-medium">
                        <option value="" class="text-slate-900">-- Không chọn --</option>
                        <?php foreach ($lecturers as $l): ?>
                            <option value="<?= $l['id'] ?>" class="text-slate-900"><?= htmlE(formatAcademicName($l['academic_rank'] ?? null, $l['full_name'] ?? '')) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label for="edit_vice_president_id" class="text-xs font-medium text-slate-300 block mb-1">Ủy viên 2 (Tùy chọn)</label>
                    <select name="vice_president_id" id="edit_vice_president_id" class="w-full min-h-[44px] bg-white/10 border border-white/15 rounded-lg px-3.5 py-2 text-sm font-medium">
                        <option value="" class="text-slate-900">-- Không chọn --</option>
                        <?php foreach ($lecturers as $l): ?>
                            <option value="<?= $l['id'] ?>" class="text-slate-900"><?= htmlE(formatAcademicName($l['academic_rank'] ?? null, $l['full_name'] ?? '')) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>
        <div class="px-6 py-4 border-t border-slate-200 bg-slate-50 flex justify-end gap-3">
            <button type="button" onclick="document.getElementById('editDefenseModal').classList.add('hidden')" class="px-4 py-2 min-h-[44px] rounded-lg border border-slate-200 bg-white text-slate-700 font-medium text-xs hover:bg-slate-50 cursor-pointer transition-colors">Hủy</button>
            <button type="submit" class="px-5 py-2 min-h-[44px] bg-slate-900 hover:bg-primary text-white rounded-lg font-medium text-xs transition-colors cursor-pointer">Lưu thay đổi</button>
        </div>
    </form>
</div>

<style>
    .animate-entrance { animation: entrance 0.18s cubic-bezier(0.22, 1, 0.36, 1) forwards; }
    @keyframes entrance { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
    .custom-scrollbar::-webkit-scrollbar { width: 4px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
</style>

<?php include '../includes/footer.php'; ?>
