<?php
declare(strict_types=1);

require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/AiService.php';
require_once '../services/DataRedactionService.php';

checkRole('lecturer');
$lid = (int)currentUser();

use SmartThesis\Modules\Topics\Presentation\TopicBridge;
use SmartThesis\Shared\Infrastructure\Security\CsrfManager;
use SmartThesis\Modules\Registration\Presentation\RegistrationBridge;

// XỬ LÝ THÊM ĐỀ TÀI (Ủy quyền qua TopicBridge - M4.1)
if (isset($_POST['add_topic'])) {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        setFlash('error', 'Lỗi bảo mật: Token CSRF không hợp lệ hoặc đã hết hạn.');
        redirect('topics.php');
    }
    $title = trim((string)($_POST['title'] ?? ''));
    $desc = trim((string)($_POST['description'] ?? ''));
    $slots = max(1, min(15, (int)($_POST['max_slots'] ?? 1)));
    $type = in_array($_POST['type'] ?? '', ['thesis', 'internship', 'course_project'], true) ? $_POST['type'] : 'thesis';
    $courseId = null;
    $sectionId = null;
    $sectionRoundId = 0;

    if ($type === 'course_project') {
        $sectionId = (int)($_POST['section_id'] ?? 0);
        $secRow = $sectionId > 0
            ? fetchOne("SELECT id, course_id, round_id, lecturer_id FROM course_sections WHERE id = ?", [$sectionId])
            : null;
        if (!$secRow || (int)$secRow['lecturer_id'] !== (int)$lid) {
            setFlash('error', 'Vui lòng chọn lớp học phần hợp lệ do bạn phụ trách hướng dẫn.');
            redirect('topics.php');
        }
        $courseId = (int)$secRow['course_id'];
        $sectionRoundId = (int)$secRow['round_id'];
    }

    // Gọi AI tạo Vector
    $vector_json = null;
    try {
        AiExternalProcessingPolicy::requireAllowed('topic_embedding');
        $ai = new AiService();
        $context = $title . ". " . $desc;
        $redactor = new DataRedactionService();
        $safeContext = $redactor->redact($context);
        $vector = $ai->getEmbedding($safeContext);
        $vector_json = $vector ? json_encode($vector) : null;
    } catch (\Throwable $e) {
        error_log("AI Embedding Error: " . $e->getMessage());
    }

    // Tạo đề tài thông qua TopicBridge (M4.1 Architecture)
    $createResult = TopicBridge::createTopic([
        'title'              => $title,
        'description'        => $desc,
        'max_slots'          => $slots,
        'type'               => $type,
        'course_id'          => $courseId,
        'section_id'         => $sectionId,
        'description_vector' => $vector_json,
        'check_duplicate'    => ($type !== 'course_project'),
    ], $lid);

    if ($createResult->isSuccess()) {
        $newTopicId = (int)($createResult->getData()['id'] ?? 0);
        $roundId = (int)($_POST['round_id'] ?? 0);
        if ($roundId <= 0 && $sectionRoundId > 0) {
            $roundId = $sectionRoundId;
        }
        if ($newTopicId > 0 && $roundId > 0) {
            execute("INSERT IGNORE INTO topic_offerings (topic_id, round_id) VALUES (?, ?)", [$newTopicId, $roundId]);
        }
        setFlash('success', 'Đã thêm đề tài mới thành công!');
    } else {
        setFlash('error', $createResult->getError());
    }
    redirect('topics.php');
}

// XỬ LÝ CHỈNH SỬA ĐỀ TÀI (Ủy quyền qua TopicBridge)
if (isset($_POST['edit_topic'])) {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        setFlash('error', 'Lỗi bảo mật: Token CSRF không hợp lệ hoặc đã hết hạn.');
        redirect('topics.php');
    }
    $tid = (int)($_POST['tid'] ?? 0);
    $ownedTopic = fetchOne("SELECT id FROM topics WHERE id = ? AND lecturer_id = ? AND deleted_at IS NULL", [$tid, $lid]);
    if (!$ownedTopic) {
        setFlash('error', 'Bạn không có quyền chỉnh sửa đề tài này hoặc đề tài không tồn tại.');
        redirect('topics.php');
    }

    $title = trim((string)($_POST['title'] ?? ''));
    $desc = trim((string)($_POST['description'] ?? ''));
    $slots = max(1, min(15, (int)($_POST['max_slots'] ?? 1)));
    $type = in_array($_POST['type'] ?? '', ['thesis', 'internship', 'course_project'], true) ? (string)$_POST['type'] : 'thesis';
    $occupiedCount = RegistrationBridge::getTopicOccupiedSlots($tid);
    if ($slots < $occupiedCount) {
        setFlash('error', "Số chỉ tiêu mới ({$slots}) không được nhỏ hơn số sinh viên đã nhận ({$occupiedCount}).");
        redirect('topics.php');
    }

    $updateResult = TopicBridge::updateTopic($tid, [
        'title' => $title,
        'description' => $desc,
        'max_slots' => $slots,
        'type' => $type,
    ]);

    if ($updateResult->isSuccess()) {
        $roundId = (int)($_POST['round_id'] ?? 0);
        if ($roundId > 0) {
            execute(
                "DELETE FROM topic_offerings
                 WHERE topic_id = ?
                   AND round_id <> ?
                   AND NOT EXISTS (
                       SELECT 1 FROM registrations r
                       WHERE r.topic_id = topic_offerings.topic_id
                         AND r.round_id = topic_offerings.round_id
                   )",
                [$tid, $roundId]
            );
            execute("INSERT IGNORE INTO topic_offerings (topic_id, round_id) VALUES (?, ?)", [$tid, $roundId]);
        }
        setFlash('success', 'Đã cập nhật thông tin đề tài thành công.');
    } else {
        setFlash('error', $updateResult->getError());
    }
    redirect('topics.php');
}

// XỬ LÝ XÓA ĐỀ TÀI (Ủy quyền qua TopicBridge - M4.1)
if (isset($_POST['delete_topic'])) {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        setFlash('error', 'Lỗi bảo mật: Token CSRF không hợp lệ hoặc đã hết hạn.');
        redirect('topics.php');
    }
    $tid = (int)($_POST['tid'] ?? 0);

    // KIỂM TRA NGHIỆP VỤ HỌC VỤ: NGĂN CHẶN XÓA NẾU ĐỀ TÀI CÓ SINH VIÊN
    $activeCount = TopicBridge::countActiveStudents($tid);
    if ($activeCount > 0) {
        setFlash('error', "Không thể xóa đề tài! Đề tài hiện đang có {$activeCount} sinh viên tham gia hướng dẫn. Vui lòng chuyển sinh viên hoặc hoàn tất hướng dẫn trước khi xóa.");
        redirect('topics.php');
    }

    // Xóa đề tài thông qua TopicBridge (DeleteTopic usecase)
    $deleteResult = TopicBridge::deleteTopic($tid, $lid);

    if ($deleteResult->isSuccess()) {
        setFlash('success', 'Đã xóa đề tài khỏi danh mục thành công.');
    } else {
        setFlash('error', $deleteResult->getError());
    }
    redirect('topics.php');
}

// LẤY DANH SÁCH ĐỢT & ĐỀ TÀI CỦA GIẢNG VIÊN
$rounds = fetchAll("SELECT id, semester, academic_year, status FROM registration_rounds ORDER BY id DESC");
$offeringRows = fetchAll("
    SELECT toff.topic_id, toff.round_id, rr.semester, rr.academic_year
    FROM topic_offerings toff
    JOIN registration_rounds rr ON toff.round_id = rr.id
    JOIN topics t ON toff.topic_id = t.id
    WHERE t.lecturer_id = ?
", [$lid]);
$offeringMap = [];
foreach ($offeringRows as $off) {
    $offeringMap[(int)$off['topic_id']] = [
        'round_id' => (int)$off['round_id'],
        'label' => trim(formatSemesterLabel((string)($off['semester'] ?? ''), true) . ' - ' . (string)$off['academic_year'], ' -'),
    ];
}

$topics = fetchAll("
    SELECT t.id, t.title, t.description, t.max_slots, t.lecturer_id, t.creator_id, 
           t.source, t.status, t.approval_status, t.rejection_reason, t.type, t.course_id, t.section_id, t.created_at,
           cs.section_code, c.course_code, c.course_name
    FROM topics t
    LEFT JOIN course_sections cs ON t.section_id = cs.id
    LEFT JOIN courses c ON COALESCE(t.course_id, cs.course_id) = c.id
    WHERE t.lecturer_id = ? AND t.deleted_at IS NULL 
    ORDER BY t.id DESC
", [$lid]);

$lecturerOwnedSections = fetchAll("
    SELECT cs.id, cs.section_code, cs.round_id, c.course_code, c.course_name
    FROM course_sections cs
    JOIN courses c ON cs.course_id = c.id
    WHERE cs.lecturer_id = ? AND cs.status != 'archived'
    ORDER BY cs.id DESC
", [$lid]);

// LẤY TOÀN BỘ SINH VIÊN ĐĂNG KÝ / ĐƯỢC PHÂN BỔ VÀO ĐỀ TÀI CỦA GIẢNG VIÊN NÀY
$registrations = fetchAll("
    SELECT 
        r.id AS registration_id,
        r.topic_id,
        r.student_id,
        r.status AS registration_status,
        r.outline_status,
        r.outline_file,
        r.registration_date,
        r.start_date,
        r.final_submission_status,
        r.grading_status,
        u.username AS student_code,
        u.full_name AS student_name,
        u.email AS student_email,
        u.phone AS student_phone,
        u.class_name,
        u.gpa,
        u.avatar_url
    FROM registrations r
    JOIN users u ON r.student_id = u.id
    JOIN topics t ON r.topic_id = t.id
    WHERE t.lecturer_id = ? 
      AND t.deleted_at IS NULL
      AND r.status IN ('pending', 'approved', 'in_progress', 'completed')
    ORDER BY r.id DESC
", [$lid]);

// Nhóm sinh viên theo topic_id
$studentsByTopic = [];
foreach ($registrations as $reg) {
    $studentsByTopic[(int)$reg['topic_id']][] = [
        'registration_id'         => (int)$reg['registration_id'],
        'student_id'              => (int)$reg['student_id'],
        'student_code'            => (string)($reg['student_code'] ?? ''),
        'student_name'            => (string)($reg['student_name'] ?? ''),
        'student_email'           => (string)($reg['student_email'] ?? ''),
        'student_phone'           => (string)($reg['student_phone'] ?? ''),
        'class_name'              => (string)($reg['class_name'] ?? 'Chưa cập nhật'),
        'gpa'                     => $reg['gpa'] !== null ? number_format((float)$reg['gpa'], 2) : 'N/A',
        'avatar_url'              => (string)($reg['avatar_url'] ?? ''),
        'registration_status'     => (string)($reg['registration_status'] ?? 'pending'),
        'outline_status'          => (string)($reg['outline_status'] ?? 'none'),
        'outline_file'            => (string)($reg['outline_file'] ?? ''),
        'registration_date'       => !empty($reg['registration_date']) ? date('d/m/Y', strtotime((string)$reg['registration_date'])) : '',
        'final_submission_status' => (string)($reg['final_submission_status'] ?? 'none'),
        'grading_status'          => (string)($reg['grading_status'] ?? 'pending'),
    ];
}

// Thống kê KPIs
$totalTopics = count($topics);
$thesisTopicsCount = 0;
$internshipTopicsCount = 0;
$courseProjectTopicsCount = 0;
$totalCapacity = 0;
$totalOccupied = 0;
$assignedTopicsCount = 0;

$clientTopics = [];

foreach ($topics as &$t) {
    $tid = (int)$t['id'];
    $assignedStudents = $studentsByTopic[$tid] ?? [];
    $t['students'] = $assignedStudents;
    
    // Số slot occupied thực tế theo RegistrationBridge
    $occupiedCount = RegistrationBridge::getTopicOccupiedSlots($tid);
    $t['used_slots'] = $occupiedCount;
    
    $totalCapacity += (int)$t['max_slots'];
    $totalOccupied += $occupiedCount;

    if ($occupiedCount > 0 || count($assignedStudents) > 0) {
        $assignedTopicsCount++;
    }

    if ($t['type'] === 'thesis') {
        $thesisTopicsCount++;
    } elseif ($t['type'] === 'course_project') {
        $courseProjectTopicsCount++;
    } else {
        $internshipTopicsCount++;
    }

    // Client representation (loại bỏ description_vector để tối ưu tải trang)
    $clientTopics[] = [
        'id'               => $tid,
        'title'            => (string)$t['title'],
        'description'      => (string)$t['description'],
        'type'             => (string)$t['type'],
        'status'           => (string)$t['status'],
        'approval_status'  => (string)$t['approval_status'],
        'max_slots'        => (int)$t['max_slots'],
        'used_slots'       => $occupiedCount,
        'round_id'         => $offeringMap[$tid]['round_id'] ?? 0,
        'round_label'      => $offeringMap[$tid]['label'] ?? '',
        'created_at'       => !empty($t['created_at']) ? date('d/m/Y', strtotime((string)$t['created_at'])) : '',
        'students'         => $assignedStudents,
    ];
}
unset($t);

$remainingSlots = max(0, $totalCapacity - $totalOccupied);
$utilizationRate = $totalCapacity > 0 ? (int)round(($totalOccupied / $totalCapacity) * 100) : 0;
$activeStudentsCount = count($registrations);

$page_title = 'Quản lý Đề tài Hướng dẫn | Giảng viên';
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<!-- Dữ liệu Topics cho Client Interactive Controller -->
<script id="topics-json-data" type="application/json">
<?= json_encode($clientTopics, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>
</script>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">

    <!-- 1. CONTEXT HEADER SECTION -->
    <header class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 border-b border-slate-200 dark:border-slate-800 pb-5">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-medium text-blue-700 dark:text-blue-400 mb-1.5">
                <span class="inline-block w-1.5 h-1.5 rounded-full bg-blue-700 dark:bg-blue-400" aria-hidden="true"></span>
                <span>Giảng viên · Quản lý đề tài &amp; hướng dẫn</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">
                Quản lý đề tài hướng dẫn
            </h1>
            <p class="text-slate-600 dark:text-slate-400 mt-1.5 text-sm max-w-2xl leading-relaxed mb-0">
                Theo dõi danh mục đề tài, số lượng sinh viên đã nhận, thông tin chi tiết và tiến độ đề cương của từng sinh viên đang hướng dẫn.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <button type="button" onclick="location.reload()" class="min-h-[44px] lg:min-h-0 px-4 py-2.5 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 text-xs sm:text-sm font-medium shadow-sm hover:bg-slate-50 dark:hover:bg-slate-700 hover:border-slate-300 dark:hover:border-slate-600 transition-colors duration-150 flex items-center gap-2 cursor-pointer">
                <span class="material-symbols-outlined text-lg" aria-hidden="true">refresh</span> Làm mới
            </button>
            <button type="button" data-bs-toggle="modal" data-bs-target="#addTopicModal" class="min-h-[44px] lg:min-h-0 px-5 py-2.5 bg-blue-700 hover:bg-blue-600 text-white text-xs sm:text-sm font-semibold rounded-lg shadow-sm transition-colors duration-150 flex items-center gap-2 border-none cursor-pointer">
                <span class="material-symbols-outlined text-lg" aria-hidden="true">add</span> Khởi tạo đề tài mới
            </button>
        </div>
    </header>

    <!-- FLASH MESSAGES -->
    <?php if (hasFlash('success')): ?>
        <div class="bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 rounded-xl p-4 flex items-center gap-3 shadow-sm">
            <span class="material-symbols-outlined text-emerald-600 dark:text-emerald-400 bg-white dark:bg-slate-900 rounded-lg p-1" aria-hidden="true">check_circle</span>
            <span class="font-medium text-sm"><?= htmlE(getFlash('success')) ?></span>
        </div>
    <?php endif; ?>

    <?php if (hasFlash('error')): ?>
        <div class="bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 rounded-xl p-4 flex items-center gap-3 shadow-sm">
            <span class="material-symbols-outlined text-rose-600 dark:text-rose-400 bg-white dark:bg-slate-900 rounded-lg p-1" aria-hidden="true">error</span>
            <span class="font-medium text-sm"><?= htmlE(getFlash('error')) ?></span>
        </div>
    <?php endif; ?>

    <!-- 2. EXECUTIVE KPI STATS -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">

        <!-- Card 1: Focal Metric (Dark Slate Card) -->
        <div class="st-kpi-card bg-slate-900 text-white rounded-xl p-6 border border-slate-800 shadow-sm flex flex-col justify-between" data-kpi-card>
            <div>
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-medium text-slate-300">
                        Tỷ lệ tiếp nhận hướng dẫn
                    </span>
                    <span class="w-9 h-9 rounded-lg bg-white/10 flex items-center justify-center text-blue-400 border border-white/10">
                        <span class="material-symbols-outlined text-lg" aria-hidden="true">groups</span>
                    </span>
                </div>
                <div class="flex items-baseline gap-2 mb-1.5">
                    <span class="text-3xl font-semibold font-headline tracking-tight text-white tabular-nums"><?= $totalOccupied ?></span>
                    <span class="text-slate-400 font-medium text-xs tabular-nums">/ <?= $totalCapacity ?> chỉ tiêu</span>
                </div>
                <p class="text-xs text-slate-300 mb-0">Sinh viên chính thức đang hướng dẫn</p>
            </div>

            <div class="mt-5 pt-4 border-t border-white/10">
                <div class="flex justify-between items-center text-xs font-medium mb-2">
                    <span class="text-slate-400">Công suất lấp đầy</span>
                    <span class="text-emerald-400 tabular-nums"><?= $utilizationRate ?>%</span>
                </div>
                <div class="w-full bg-white/10 rounded-full h-2 overflow-hidden">
                    <div class="bg-blue-600 h-2 rounded-full transition-all duration-300" style="width: <?= min(100, $utilizationRate) ?>%"></div>
                </div>
            </div>
        </div>

        <!-- Card 2: Tổng Quy mô Đề tài -->
        <div class="st-kpi-card bg-white dark:bg-slate-900 rounded-xl p-6 border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between hover:border-slate-300 dark:hover:border-slate-700 transition-colors duration-150" data-kpi-card>
            <div>
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Danh mục đề tài</span>
                    <span class="w-9 h-9 rounded-lg bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 flex items-center justify-center border border-blue-200 dark:border-blue-800">
                        <span class="material-symbols-outlined text-lg" aria-hidden="true">library_books</span>
                    </span>
                </div>
                <div class="flex items-baseline gap-2 mb-1">
                    <span class="text-3xl font-semibold font-headline tracking-tight text-slate-900 dark:text-white tabular-nums"><?= $totalTopics ?></span>
                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400">đề tài</span>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400 mb-0">Đang quản lý trong học kỳ</p>
            </div>
            <div class="mt-5 pt-4 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center gap-2 text-xs font-medium tabular-nums">
                <span class="px-2 py-0.5 rounded-md bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-blue-800">
                    <?= $thesisTopicsCount ?> ĐATN
                </span>
                <span class="px-2 py-0.5 rounded-md bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">
                    <?= $internshipTopicsCount ?> TTTN
                </span>
                <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                    <?= $courseProjectTopicsCount ?> ĐAHP
                </span>
            </div>
        </div>

        <!-- Card 3: Đề tài đã phân bổ -->
        <div class="st-kpi-card bg-white dark:bg-slate-900 rounded-xl p-6 border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between hover:border-slate-300 dark:hover:border-slate-700 transition-colors duration-150" data-kpi-card>
            <div>
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Đề tài đã có sinh viên</span>
                    <span class="w-9 h-9 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 flex items-center justify-center border border-emerald-200 dark:border-emerald-800">
                        <span class="material-symbols-outlined text-lg" aria-hidden="true">task_alt</span>
                    </span>
                </div>
                <div class="flex items-baseline gap-2 mb-1">
                    <span class="text-3xl font-semibold font-headline tracking-tight text-slate-900 dark:text-white tabular-nums"><?= $assignedTopicsCount ?></span>
                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400 tabular-nums">/ <?= max(1, $totalTopics) ?> đề tài</span>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400 mb-0">Có ít nhất 1 sinh viên đăng ký</p>
            </div>
            <div class="mt-5 pt-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between text-xs">
                <span class="text-slate-500 dark:text-slate-400 font-medium">Tỷ lệ bao phủ</span>
                <span class="font-semibold text-emerald-700 dark:text-emerald-400 tabular-nums">
                    <?= $totalTopics > 0 ? round(($assignedTopicsCount / $totalTopics) * 100) : 0 ?>%
                </span>
            </div>
        </div>

        <!-- Card 4: Chỉ tiêu còn trống -->
        <div class="st-kpi-card bg-white dark:bg-slate-900 rounded-xl p-6 border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between hover:border-slate-300 dark:hover:border-slate-700 transition-colors duration-150" data-kpi-card>
            <div>
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Chỉ tiêu còn lại</span>
                    <span class="w-9 h-9 rounded-lg <?= $remainingSlots > 0 ? 'bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-800' : 'bg-slate-100 dark:bg-slate-800 text-slate-500 border border-slate-200 dark:border-slate-700' ?> flex items-center justify-center">
                        <span class="material-symbols-outlined text-lg" aria-hidden="true">person_add</span>
                    </span>
                </div>
                <div class="flex items-baseline gap-2 mb-1">
                    <span class="text-3xl font-semibold font-headline tracking-tight tabular-nums <?= $remainingSlots > 0 ? 'text-amber-700 dark:text-amber-400' : 'text-slate-400' ?>"><?= $remainingSlots ?></span>
                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400">suất trống</span>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400 mb-0">Khả năng tiếp nhận thêm sinh viên</p>
            </div>
            <div class="mt-5 pt-4 border-t border-slate-100 dark:border-slate-800 flex items-center gap-2 text-xs font-medium">
                <span class="inline-block w-2 h-2 rounded-full <?= $remainingSlots > 0 ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600' ?>" aria-hidden="true"></span>
                <span class="<?= $remainingSlots > 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400' ?>">
                    <?= $remainingSlots > 0 ? 'Đang mở nhận sinh viên' : 'Đã đạt hạn ngạch tối đa' ?>
                </span>
            </div>
        </div>

    </div>

    <!-- 3. STICKY CONTROLS TOOLBAR (Zero-Reload Tabs) -->
    <div class="sticky top-[4.75rem] lg:top-[5.25rem] z-20 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-3 sm:p-4 rounded-xl shadow-sm flex flex-wrap items-center justify-between gap-3 min-w-0">
        
        <!-- Segmented Filter Switch Buttons -->
        <div class="flex items-center gap-1 p-1 bg-slate-100 dark:bg-slate-800 rounded-lg border border-slate-200 dark:border-slate-700 overflow-x-auto no-scrollbar w-full xl:w-auto xl:flex-1 max-w-full min-w-0">
            <button type="button" onclick="filterTopics('all', this)" data-tab="all"
               class="topic-filter-btn min-h-[44px] lg:min-h-0 text-xs font-semibold text-blue-700 dark:text-blue-400 bg-white dark:bg-slate-900 px-3.5 py-2 rounded-md shadow-sm transition-colors duration-150 whitespace-nowrap shrink-0 outline-none flex items-center gap-1.5 border-none cursor-pointer">
                <span>Tất cả</span>
                <span class="text-[11px] opacity-75 tabular-nums">(<?= $totalTopics ?>)</span>
            </button>
            <button type="button" onclick="filterTopics('thesis', this)" data-tab="thesis"
               class="topic-filter-btn min-h-[44px] lg:min-h-0 text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white bg-transparent px-3.5 py-2 rounded-md transition-colors duration-150 whitespace-nowrap shrink-0 outline-none flex items-center gap-1.5 border-none cursor-pointer">
                <span>Đồ án TN</span>
                <span class="text-[11px] opacity-75 tabular-nums">(<?= $thesisTopicsCount ?>)</span>
            </button>
            <button type="button" onclick="filterTopics('internship', this)" data-tab="internship"
               class="topic-filter-btn min-h-[44px] lg:min-h-0 text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white bg-transparent px-3.5 py-2 rounded-md transition-colors duration-150 whitespace-nowrap shrink-0 outline-none flex items-center gap-1.5 border-none cursor-pointer">
                <span>Thực tập TN</span>
                <span class="text-[11px] opacity-75 tabular-nums">(<?= $internshipTopicsCount ?>)</span>
            </button>
            <button type="button" onclick="filterTopics('course_project', this)" data-tab="course_project"
               class="topic-filter-btn min-h-[44px] lg:min-h-0 text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white bg-transparent px-3.5 py-2 rounded-md transition-colors duration-150 whitespace-nowrap shrink-0 outline-none flex items-center gap-1.5 border-none cursor-pointer">
                <span>Đồ án HP</span>
                <span class="text-[11px] opacity-75 tabular-nums">(<?= $courseProjectTopicsCount ?>)</span>
            </button>
            <button type="button" onclick="filterTopics('has_students', this)" data-tab="has_students"
               class="topic-filter-btn min-h-[44px] lg:min-h-0 text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white bg-transparent px-3.5 py-2 rounded-md transition-colors duration-150 whitespace-nowrap shrink-0 outline-none flex items-center gap-1.5 border-none cursor-pointer">
                <span>Đã có SV</span>
                <span class="text-[11px] opacity-75 tabular-nums">(<?= $assignedTopicsCount ?>)</span>
            </button>
            <button type="button" onclick="filterTopics('empty', this)" data-tab="empty"
               class="topic-filter-btn min-h-[44px] lg:min-h-0 text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white bg-transparent px-3.5 py-2 rounded-md transition-colors duration-150 whitespace-nowrap shrink-0 outline-none flex items-center gap-1.5 border-none cursor-pointer">
                <span>Chưa có SV</span>
                <span class="text-[11px] opacity-75 tabular-nums">(<?= max(0, $totalTopics - $assignedTopicsCount) ?>)</span>
            </button>
        </div>

        <!-- Real-time Search Input -->
        <form onsubmit="event.preventDefault(); applyTopicFilters(); return false;" class="relative w-full xl:w-80 shrink-0 group flex items-center gap-2 min-w-0">
            <div class="relative flex-1 min-w-0">
                <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 transition-colors text-lg pointer-events-none" aria-hidden="true">search</span>
                <input type="search" id="topicSearchInput" aria-label="Tìm đề tài, mã số sinh viên hoặc tên sinh viên" placeholder="Tìm đề tài, MSSV, tên SV..." oninput="applyTopicFilters()"
                       class="w-full min-h-[44px] lg:min-h-0 pl-10 pr-4 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-medium text-slate-800 dark:text-slate-200 outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-colors duration-150" />
            </div>
            <button type="button" onclick="clearAllTopicFilters()" class="w-11 h-11 lg:w-9 lg:h-9 rounded-lg bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-500 hover:text-rose-600 hover:bg-slate-50 dark:hover:bg-slate-700 flex items-center justify-center shrink-0 transition-colors duration-150 cursor-pointer" title="Xóa bộ lọc" aria-label="Xóa bộ lọc đề tài">
                <span class="material-symbols-outlined text-sm" aria-hidden="true">close</span>
            </button>
        </form>

    </div>

    <!-- 4. TOPIC CARDS GRID -->
    <?php if (empty($topics)): ?>
        <div class="bg-white dark:bg-slate-900 rounded-xl p-12 border border-slate-200 dark:border-slate-800 shadow-sm text-center flex flex-col items-center justify-center">
            <div class="w-16 h-16 rounded-xl bg-slate-50 dark:bg-slate-800 mb-5 flex items-center justify-center border border-slate-200 dark:border-slate-700 text-slate-400">
                <span class="material-symbols-outlined text-3xl" aria-hidden="true">library_books</span>
            </div>
            <h2 class="text-xl font-semibold font-headline text-slate-900 dark:text-white mb-2">Chưa có đề tài hướng dẫn</h2>
            <p class="text-slate-500 dark:text-slate-400 max-w-md mb-6 text-sm leading-relaxed">
                Bạn chưa khởi tạo đề tài nào trong học kỳ này. Hãy bổ sung đề tài để hệ thống hỗ trợ ghép nối và cho phép sinh viên đăng ký.
            </p>
            <button type="button" data-bs-toggle="modal" data-bs-target="#addTopicModal" class="min-h-[44px] px-5 py-2.5 bg-blue-700 hover:bg-blue-600 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors duration-150 flex items-center gap-2 border-none cursor-pointer">
                <span class="material-symbols-outlined text-lg" aria-hidden="true">add</span> Khởi tạo đề tài ngay
            </button>
        </div>
    <?php else: ?>

        <div id="topics-grid-container" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            <?php foreach ($topics as $t): 
                $tid = (int)$t['id'];
                $isThesis = $t['type'] === 'thesis';
                $isCourseProject = $t['type'] === 'course_project';
                $occupied = (int)$t['used_slots'];
                $maxSlots = (int)$t['max_slots'];
                $students = $t['students'];
                $hasStudents = count($students) > 0;
                $badgeCls = $isCourseProject
                    ? 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700'
                    : ($isThesis ? 'bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-blue-800' : 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800');
                $badgeIcon = $isCourseProject ? 'school' : ($isThesis ? 'local_library' : 'domain');
                $badgeText = $isCourseProject
                    ? ('Đồ án HP' . (!empty($t['section_code']) ? ' · ' . (string)$t['course_code'] . ' (' . (string)$t['section_code'] . ')' : ''))
                    : ($isThesis ? 'Đồ án TN' : 'Thực tập TN');
            ?>
                <div class="topic-card bg-white dark:bg-slate-900 rounded-xl p-6 border border-slate-200 dark:border-slate-800 shadow-sm hover:border-slate-300 dark:hover:border-slate-700 transition-colors duration-150 flex flex-col justify-between group"
                     data-id="<?= $tid ?>"
                     data-type="<?= htmlE($t['type']) ?>"
                     data-status="<?= $hasStudents ? 'has_students' : 'empty' ?>"
                     data-slots="<?= $occupied < $maxSlots ? 'available' : 'full' ?>"
                     data-search="<?= htmlE(mb_strtolower($t['title'] . ' ' . $t['description'] . ' ' . (string)($t['course_code'] ?? '') . ' ' . (string)($t['section_code'] ?? '') . ' ' . implode(' ', array_column($students, 'student_name')) . ' ' . implode(' ', array_column($students, 'student_code')))) ?>">

                    <div>
                        <!-- Card Header Badges -->
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-medium rounded-md <?= $badgeCls ?>">
                                <span class="material-symbols-outlined text-sm" aria-hidden="true"><?= $badgeIcon ?></span>
                                <?= htmlE($badgeText) ?>
                            </span>

                            <div class="flex items-center gap-1.5 shrink-0">
                                <span class="text-xs font-mono font-medium text-slate-400 tabular-nums">#TOPIC-<?= $tid ?></span>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium <?= $t['status'] === 'open' ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700' ?>">
                                    <?= $t['status'] === 'open' ? 'Đang mở' : 'Đã đóng' ?>
                                </span>
                            </div>
                        </div>

                        <!-- Topic Title (Clickable) -->
                        <h2 class="text-base font-semibold font-headline text-slate-900 dark:text-white group-hover:text-blue-600 transition-colors leading-snug mb-2.5">
                            <button type="button" onclick="showTopicDetail(<?= $tid ?>)" class="text-left bg-transparent border-none p-0 font-semibold font-headline text-inherit cursor-pointer hover:underline">
                                <?= htmlE($t['title']) ?>
                            </button>
                        </h2>

                        <!-- Topic Description Preview -->
                        <p class="text-xs text-slate-600 dark:text-slate-400 line-clamp-3 leading-relaxed mb-5">
                            <?= htmlE($t['description']) ?>
                        </p>
                    </div>

                    <div>
                        <!-- Section: Sinh viên đang hướng dẫn (Live Preview) -->
                        <div class="pt-4 border-t border-slate-100 dark:border-slate-800 mb-4">
                            <div class="flex items-center justify-between mb-2.5">
                                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">
                                    Sinh viên hướng dẫn (<?= count($students) ?>)
                                </span>
                                <span class="text-xs font-semibold tabular-nums <?= $occupied >= $maxSlots ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-700 dark:text-emerald-400' ?>">
                                    <?= $occupied ?>/<?= $maxSlots ?> suất
                                </span>
                            </div>

                            <?php if ($hasStudents): ?>
                                <div class="space-y-2">
                                    <?php foreach (array_slice($students, 0, 2) as $s): ?>
                                        <div class="flex items-center justify-between gap-3 p-2.5 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700">
                                            <div class="flex items-center gap-2.5 min-w-0">
                                                <div class="w-7 h-7 rounded-md bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-blue-800 font-semibold text-xs flex items-center justify-center shrink-0">
                                                    <?= htmlE(mb_substr($s['student_name'], 0, 1)) ?>
                                                </div>
                                                <div class="min-w-0">
                                                    <p class="text-xs font-semibold text-slate-900 dark:text-white truncate mb-0"><?= htmlE($s['student_name']) ?></p>
                                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums mb-0"><?= htmlE($s['student_code']) ?> · <?= htmlE($s['class_name']) ?></p>
                                                </div>
                                            </div>
                                            <span class="shrink-0 text-[11px] font-medium px-2 py-0.5 rounded-md <?= $s['outline_status'] === 'approved' ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800' : ($s['outline_status'] === 'submitted' ? 'bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-blue-800' : 'bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-600') ?>">
                                                <?= $s['outline_status'] === 'approved' ? 'Đề cương Đạt' : ($s['outline_status'] === 'submitted' ? 'Đã nộp ĐC' : 'Chờ ĐC') ?>
                                            </span>
                                        </div>
                                    <?php endforeach; ?>

                                    <?php if (count($students) > 2): ?>
                                        <div class="text-center">
                                            <button type="button" onclick="showTopicDetail(<?= $tid ?>)" class="text-xs font-medium text-blue-700 dark:text-blue-400 hover:underline bg-transparent border-none cursor-pointer">
                                                + Xem thêm <?= count($students) - 2 ?> sinh viên khác
                                            </button>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <div class="p-3 rounded-lg bg-slate-50 dark:bg-slate-800/40 border border-dashed border-slate-200 dark:border-slate-700 text-center">
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mb-0.5">Chưa có sinh viên đăng ký</p>
                                    <span class="text-[11px] text-blue-700 dark:text-blue-400 font-medium">Sẵn sàng tiếp nhận hồ sơ</span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Card Action Footer -->
                        <div class="flex items-center justify-between gap-2 pt-4 border-t border-slate-100 dark:border-slate-800">
                            <button type="button" onclick="showTopicDetail(<?= $tid ?>)" class="min-h-[44px] lg:min-h-0 flex-1 px-3.5 py-2 rounded-lg bg-blue-700 hover:bg-blue-600 text-white text-xs font-semibold transition-colors duration-150 flex items-center justify-center gap-1.5 border-none cursor-pointer">
                                <span class="material-symbols-outlined text-base" aria-hidden="true">visibility</span>
                                Xem chi tiết &amp; sinh viên
                            </button>

                            <button type="button" onclick="showEditTopicModal(<?= $tid ?>)" class="w-11 h-11 lg:w-9 lg:h-9 rounded-lg bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:text-blue-600 hover:bg-blue-50 hover:border-slate-300 transition-colors duration-150 flex items-center justify-center shrink-0 cursor-pointer" title="Chỉnh sửa đề tài" aria-label="Chỉnh sửa đề tài #<?= $tid ?>">
                                <span class="material-symbols-outlined text-lg" aria-hidden="true">edit</span>
                            </button>

                            <?php if ($hasStudents || $occupied > 0): ?>
                                <!-- Nút Xóa bị khóa khi đề tài đã có sinh viên -->
                                <button type="button" onclick="showCannotDeleteModal(<?= $tid ?>)" class="w-11 h-11 lg:w-9 lg:h-9 rounded-lg bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-500 hover:text-amber-700 hover:bg-amber-50 hover:border-slate-300 transition-colors duration-150 flex items-center justify-center shrink-0 cursor-pointer" title="Không thể xóa — Đang có <?= count($students) ?> sinh viên" aria-label="Không thể xóa đề tài #<?= $tid ?> đang có sinh viên">
                                    <span class="material-symbols-outlined text-lg" aria-hidden="true">lock</span>
                                </button>
                            <?php else: ?>
                                <!-- Nút Xóa mở Modal xác nhận xóa -->
                                <button type="button" onclick="showDeleteConfirmModal(<?= $tid ?>)" class="w-11 h-11 lg:w-9 lg:h-9 rounded-lg bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-500 hover:text-rose-700 hover:bg-rose-50 hover:border-slate-300 transition-colors duration-150 flex items-center justify-center shrink-0 cursor-pointer" title="Xóa đề tài" aria-label="Xóa đề tài #<?= $tid ?>">
                                    <span class="material-symbols-outlined text-lg" aria-hidden="true">delete</span>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div id="no-search-results" class="hidden bg-white dark:bg-slate-900 rounded-xl p-10 border border-slate-200 dark:border-slate-800 text-center">
            <span class="material-symbols-outlined text-slate-300 dark:text-slate-600 text-4xl mb-2" aria-hidden="true">search_off</span>
            <h2 class="text-base font-semibold text-slate-800 dark:text-white mb-1">Không tìm thấy đề tài phù hợp</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">Vui lòng thử tìm kiếm với từ khóa khác hoặc bỏ các bộ lọc đang chọn.</p>
        </div>

    <?php endif; ?>

</div>

<!-- 5. DETAIL MODAL (Xem chi tiết Đề tài & Sinh viên) -->
<div class="modal fade" id="topicDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden bg-white dark:bg-slate-900">
            
            <!-- Modal Header -->
            <div class="px-6 py-5 bg-slate-900 text-white flex items-start justify-between gap-4 border-b border-slate-800">
                <div>
                    <div class="flex items-center gap-2 mb-2">
                        <span id="modal-topic-type-badge" class="px-2.5 py-0.5 rounded-md text-xs font-medium bg-white/10 text-white border border-white/20">
                            Loại đề tài
                        </span>
                        <span id="modal-topic-id" class="text-xs font-mono tabular-nums font-medium text-slate-400">#TOPIC-ID</span>
                        <span id="modal-topic-status-badge" class="px-2 py-0.5 rounded-md text-xs font-medium bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                            Đang mở
                        </span>
                    </div>
                    <h2 id="modal-topic-title" class="text-xl font-semibold font-headline tracking-tight text-white leading-snug">
                        Tiêu đề đề tài
                    </h2>
                </div>
                <button type="button" class="w-11 h-11 lg:w-9 lg:h-9 rounded-lg bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-colors duration-150 shrink-0 border-none cursor-pointer" data-bs-dismiss="modal" aria-label="Đóng">
                    <span class="material-symbols-outlined text-lg" aria-hidden="true">close</span>
                </button>
            </div>

            <!-- Modal Body -->
            <div class="p-6 space-y-6 max-h-[75vh] overflow-y-auto">

                <!-- Meta Chips -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700">
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400 block mb-1">Chỉ tiêu sinh viên</span>
                        <span id="modal-topic-slots" class="text-lg font-semibold text-slate-900 dark:text-white tabular-nums">0/0</span>
                    </div>
                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700">
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400 block mb-1">Phê duyệt Khoa</span>
                        <span id="modal-topic-approval" class="text-sm font-semibold text-emerald-700 dark:text-emerald-400">Đã phê duyệt</span>
                    </div>
                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700">
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400 block mb-1">Ngày tạo</span>
                        <span id="modal-topic-created" class="text-sm font-semibold text-slate-700 dark:text-slate-200 tabular-nums">--/--/----</span>
                    </div>
                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700">
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400 block mb-1">Số SV thực tế</span>
                        <span id="modal-topic-students-count" class="text-lg font-semibold text-blue-700 dark:text-blue-400 tabular-nums">0</span>
                    </div>
                </div>

                <!-- Topic Description Box -->
                <div class="p-5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                    <h3 class="text-xs font-semibold text-slate-600 dark:text-slate-300 mb-2.5 flex items-center gap-2">
                        <span class="material-symbols-outlined text-base text-blue-700 dark:text-blue-400" aria-hidden="true">description</span>
                        Mô tả nghiên cứu &amp; định hướng kỹ thuật
                    </h3>
                    <p id="modal-topic-description" class="text-sm text-slate-700 dark:text-slate-300 leading-relaxed whitespace-pre-line font-normal mb-0">
                        Nội dung mô tả đề tài...
                    </p>
                </div>

                <!-- Assigned Students Section -->
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="text-base font-semibold font-headline text-slate-900 dark:text-white flex items-center gap-2">
                            <span class="material-symbols-outlined text-blue-700 dark:text-blue-400 text-lg" aria-hidden="true">school</span>
                            Danh sách sinh viên đang hướng dẫn
                        </h3>
                        <span id="modal-students-summary" class="text-xs font-medium text-slate-500 dark:text-slate-400">
                            0 sinh viên
                        </span>
                    </div>

                    <!-- Students Container -->
                    <div id="modal-students-list" class="space-y-3">
                        <!-- Sẽ được điền động bằng JavaScript -->
                    </div>
                </div>

            </div>

            <!-- Modal Footer -->
            <div class="px-6 py-4 bg-slate-50 dark:bg-slate-800/60 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between">
                <div id="modal-topic-actions">
                    <!-- Nút thao tác xóa hoặc thông báo khóa xóa -->
                </div>
                <button type="button" class="px-5 py-2 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 text-xs font-medium hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors duration-150 cursor-pointer" data-bs-dismiss="modal">
                    Đóng cửa sổ
                </button>
            </div>

        </div>
    </div>
</div>

<!-- 6. MODAL CẢNH BÁO: KHÔNG ĐƯỢC PHÉP XÓA ĐỀ TÀI ĐANG CÓ SINH VIÊN -->
<div class="modal fade" id="cannotDeleteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden bg-white dark:bg-slate-900">
            <div class="p-5 bg-amber-50 dark:bg-amber-950/40 border-b border-amber-200 dark:border-amber-800 flex items-center gap-3">
                <span class="w-10 h-10 rounded-lg bg-white dark:bg-slate-900 text-amber-700 dark:text-amber-400 flex items-center justify-center shrink-0 border border-amber-200 dark:border-amber-800">
                    <span class="material-symbols-outlined text-xl" aria-hidden="true">gpp_maybe</span>
                </span>
                <div>
                    <span class="text-xs font-medium text-amber-700 dark:text-amber-400">Ràng buộc quy chế học vụ</span>
                    <h2 class="text-base font-semibold font-headline text-slate-900 dark:text-white mb-0">Không thể xóa đề tài này</h2>
                </div>
            </div>
            <div class="p-6 space-y-4">
                <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-medium mb-1">Đề tài được chọn</p>
                    <h3 id="cannot-delete-topic-title" class="text-sm font-semibold text-slate-900 dark:text-white leading-snug mb-1"></h3>
                    <span id="cannot-delete-topic-id" class="text-xs font-mono tabular-nums font-medium text-slate-500 inline-block"></span>
                </div>
                <div class="flex items-start gap-3 p-4 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-xs leading-relaxed">
                    <span class="material-symbols-outlined text-rose-600 dark:text-rose-400 text-lg shrink-0 mt-0.5" aria-hidden="true">error</span>
                    <div>
                        Đề tài hiện đang có <strong id="cannot-delete-student-count" class="font-semibold text-rose-700 dark:text-rose-300">0</strong> sinh viên tham gia hướng dẫn.
                        <br><br>
                        Theo Điều 14 Quy chế Khóa luận &amp; Thực tập, <strong>tuyệt đối không được xóa đề tài</strong> khi sinh viên đang thực hiện nhằm bảo vệ tính toàn vẹn dữ liệu học vụ, tiến độ nộp đề cương và lịch bảo vệ của sinh viên.
                    </div>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed mb-0">
                    Nếu cần thay đổi đề tài hoặc không tiếp tục hướng dẫn, Giảng viên cần hoàn tất việc chuyển sinh viên sang đề tài khác trước khi thực hiện xóa.
                </p>
            </div>
            <div class="px-6 py-4 bg-slate-50 dark:bg-slate-800/60 border-t border-slate-200 dark:border-slate-800 flex justify-end">
                <button type="button" class="px-5 py-2 rounded-lg bg-blue-700 hover:bg-blue-600 text-white text-xs font-semibold transition-colors duration-150 shadow-sm border-none cursor-pointer" data-bs-dismiss="modal">
                    Đã hiểu &amp; Đóng
                </button>
            </div>
        </div>
    </div>
</div>

<!-- 7. MODAL XÁC NHẬN XÓA ĐỀ TÀI (KHI KHÔNG CÓ SINH VIÊN) -->
<div class="modal fade" id="deleteTopicConfirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden bg-white dark:bg-slate-900">
            <?= CsrfManager::getFieldHtml() ?>
            <input type="hidden" name="delete_topic" value="1">
            <input type="hidden" name="tid" id="delete-confirm-topic-id-input" value="0">
            
            <div class="p-5 bg-rose-50 dark:bg-rose-950/40 border-b border-rose-200 dark:border-rose-800 flex items-center gap-3">
                <span class="w-10 h-10 rounded-lg bg-white dark:bg-slate-900 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0 border border-rose-200 dark:border-rose-800">
                    <span class="material-symbols-outlined text-xl" aria-hidden="true">delete_forever</span>
                </span>
                <div>
                    <span class="text-xs font-medium text-rose-700 dark:text-rose-400">Xác nhận thao tác</span>
                    <h2 class="text-base font-semibold font-headline text-slate-900 dark:text-white mb-0">Xác nhận xóa đề tài</h2>
                </div>
            </div>

            <div class="p-6 space-y-4">
                <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-medium mb-1">Đề tài sẽ bị gỡ bỏ</p>
                    <h3 id="delete-confirm-topic-title" class="text-sm font-semibold text-slate-900 dark:text-white leading-snug mb-1"></h3>
                    <span id="delete-confirm-topic-id-text" class="text-xs font-mono tabular-nums font-medium text-slate-500 inline-block"></span>
                </div>
                <div class="p-4 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-amber-900 dark:text-amber-200 text-xs leading-relaxed">
                    <p class="mb-1">Đề tài này hiện <strong>chưa có sinh viên nào đăng ký</strong> nên có thể gỡ bỏ an toàn.</p>
                    <p class="mb-0 text-slate-600 dark:text-slate-400">Sau khi xác nhận, đề tài sẽ được xóa khỏi kho hiển thị và sinh viên sẽ không thể đăng ký đề tài này nữa.</p>
                </div>
            </div>

            <div class="px-6 py-4 bg-slate-50 dark:bg-slate-800/60 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-2.5">
                <button type="button" class="px-4 py-2 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 text-xs font-medium hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors duration-150 cursor-pointer" data-bs-dismiss="modal">
                    Hủy bỏ
                </button>
                <button type="submit" class="px-5 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold shadow-sm transition-colors duration-150 flex items-center gap-1.5 border-none cursor-pointer">
                    <span class="material-symbols-outlined text-base" aria-hidden="true">delete</span>
                    Xác nhận xóa đề tài
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 8. MODAL KHỞI TẠO ĐỀ TÀI MỚI -->
<div class="modal fade" id="addTopicModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="POST" class="modal-content rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden bg-white dark:bg-slate-900">
            <?= CsrfManager::getFieldHtml() ?>
            <div class="px-6 py-5 bg-slate-900 text-white flex items-center justify-between border-b border-slate-800">
                <div class="flex items-center gap-3">
                    <span class="w-9 h-9 rounded-lg bg-white/10 text-blue-400 flex items-center justify-center border border-white/10">
                        <span class="material-symbols-outlined text-lg" aria-hidden="true">post_add</span>
                    </span>
                    <div>
                        <h2 class="text-lg font-semibold font-headline text-white mb-0">Khởi tạo đề tài mới</h2>
                        <p class="text-xs text-slate-400 mb-0">Đề tài sẽ được lưu và tạo vector ngữ nghĩa phục vụ ghép nối</p>
                    </div>
                </div>
                <button type="button" class="w-11 h-11 lg:w-9 lg:h-9 rounded-lg bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-colors duration-150 border-none cursor-pointer" data-bs-dismiss="modal" aria-label="Đóng">
                    <span class="material-symbols-outlined text-lg" aria-hidden="true">close</span>
                </button>
            </div>

            <div class="p-6 space-y-5">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="md:col-span-2">
                        <label for="add-topic-type-select" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">Loại đề tài</label>
                        <select name="type" id="add-topic-type-select" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 text-sm font-medium text-slate-800 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-800 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none transition-colors duration-150" required>
                            <option value="thesis">Đồ án Tốt nghiệp (ĐATN)</option>
                            <option value="internship">Thực tập Tốt nghiệp (TTTN)</option>
                            <?php if (!empty($lecturerOwnedSections)): ?>
                                <option value="course_project">Đồ án Học phần (Tín chỉ)</option>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div>
                        <label for="add-topic-slots" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">Giới hạn SV (Suất)</label>
                        <div class="relative">
                            <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-lg" aria-hidden="true">group</span>
                            <input id="add-topic-slots" type="number" name="max_slots" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg pl-10 pr-3 py-2.5 text-sm font-medium tabular-nums text-slate-800 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-800 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none transition-colors duration-150" value="1" min="1" max="15" required>
                        </div>
                    </div>
                </div>

                <?php if (!empty($lecturerOwnedSections)): ?>
                <div id="add-topic-section-wrapper" class="hidden">
                    <label for="add-topic-section-select" class="block text-xs font-medium text-blue-700 dark:text-blue-400 mb-1.5">Lớp Đồ án Học phần áp dụng</label>
                    <select name="section_id" id="add-topic-section-select" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 text-sm font-medium text-slate-800 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-800 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none transition-colors duration-150">
                        <option value="0">-- Chọn lớp học phần --</option>
                        <?php foreach ($lecturerOwnedSections as $secOpt): ?>
                            <option value="<?= (int)$secOpt['id'] ?>">
                                <?= htmlE((string)$secOpt['course_code']) ?> · <?= htmlE((string)$secOpt['section_code']) ?> — <?= htmlE((string)$secOpt['course_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>

                <div>
                    <label for="add-topic-round-select" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">Áp dụng cho đợt đăng ký</label>
                    <select id="add-topic-round-select" name="round_id" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 text-sm font-medium text-slate-800 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-800 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none transition-colors duration-150">
                        <option value="0">-- Toàn bộ đợt / Mặc định --</option>
                        <?php foreach ($rounds as $rOpt): ?>
                            <option value="<?= (int)$rOpt['id'] ?>" <?= ($rOpt['status'] ?? '') === 'open' ? 'selected' : '' ?>>
                                <?= htmlE(formatSemesterLabel($rOpt['semester'] ?? '', true) . ' • ' . ($rOpt['academic_year'] ?? '')) ?> (<?= ($rOpt['status'] ?? '') === 'open' ? 'Đang mở' : 'Đã đóng' ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="add-topic-title-input" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">Tên đề tài</label>
                    <input id="add-topic-title-input" type="text" name="title" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 text-sm font-medium text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-800 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none transition-colors duration-150 font-headline placeholder:text-slate-400" required placeholder="VD: Xây dựng hệ thống quản lý lịch khám và chăm sóc sức khỏe...">
                </div>

                <div>
                    <label for="add-topic-desc-input" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">Mô tả chuyên sâu (Phục vụ ghép nối AI &amp; thẩm định)</label>
                    <textarea id="add-topic-desc-input" name="description" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg p-3.5 text-sm text-slate-800 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-800 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none transition-colors duration-150 placeholder:text-slate-400 resize-none" rows="6" required placeholder="Nêu rõ bối cảnh bài toán, công nghệ áp dụng, mục tiêu đầu ra và tiêu chí đánh giá..."></textarea>
                </div>
            </div>

            <div class="px-6 py-4 bg-slate-50 dark:bg-slate-800/60 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-2.5">
                <button type="button" class="px-4 py-2 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 text-xs font-medium hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors duration-150 cursor-pointer" data-bs-dismiss="modal">
                    Hủy bỏ
                </button>
                <button type="submit" name="add_topic" class="px-5 py-2 rounded-lg bg-blue-700 hover:bg-blue-600 text-white text-xs font-semibold shadow-sm transition-colors duration-150 flex items-center gap-1.5 border-none cursor-pointer">
                    <span class="material-symbols-outlined text-base" aria-hidden="true">save</span>
                    Lưu &amp; Khởi tạo Vector
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 9. MODAL CHỈNH SỬA ĐỀ TÀI -->
<div class="modal fade" id="editTopicModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="POST" class="modal-content rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden bg-white dark:bg-slate-900">
            <?= CsrfManager::getFieldHtml() ?>
            <input type="hidden" name="edit_topic" value="1">
            <input type="hidden" name="tid" id="edit-topic-id-input" value="0">
            <div class="px-6 py-5 bg-slate-900 text-white flex items-center justify-between border-b border-slate-800">
                <div>
                    <h2 class="text-lg font-semibold font-headline text-white mb-0">Chỉnh sửa đề tài hướng dẫn</h2>
                    <p class="text-xs font-mono text-slate-400 mb-0" id="edit-topic-id-label">#TOPIC-0</p>
                </div>
                <button type="button" class="w-11 h-11 lg:w-9 lg:h-9 rounded-lg bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-colors duration-150 border-none cursor-pointer" data-bs-dismiss="modal" aria-label="Đóng">
                    <span class="material-symbols-outlined text-lg" aria-hidden="true">close</span>
                </button>
            </div>

            <div class="p-6 space-y-5">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label for="edit-topic-type" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">Loại đề tài</label>
                        <select name="type" id="edit-topic-type" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 text-sm font-medium text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none" required>
                            <option value="thesis">Đồ án Tốt nghiệp (ĐATN)</option>
                            <option value="internship">Thực tập Tốt nghiệp (TTTN)</option>
                            <option value="course_project">Đồ án Học phần (Tín chỉ)</option>
                        </select>
                    </div>
                    <div>
                        <label for="edit-topic-slots" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">Giới hạn SV (Suất)</label>
                        <input type="number" name="max_slots" id="edit-topic-slots" min="1" max="15" required class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 text-sm font-medium tabular-nums text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none">
                    </div>
                    <div>
                        <label for="edit-topic-round" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">Đợt đăng ký</label>
                        <select name="round_id" id="edit-topic-round" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 text-sm font-medium text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none">
                            <option value="0">-- Toàn bộ đợt --</option>
                            <?php foreach ($rounds as $rOpt): ?>
                                <option value="<?= (int)$rOpt['id'] ?>"><?= htmlE(formatSemesterLabel($rOpt['semester'] ?? '', true) . ' • ' . ($rOpt['academic_year'] ?? '')) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="edit-topic-title" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">Tên đề tài</label>
                    <input type="text" name="title" id="edit-topic-title" required class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 text-sm font-medium text-slate-900 dark:text-white focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none font-headline">
                </div>

                <div>
                    <label for="edit-topic-description" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">Mô tả đề tài</label>
                    <textarea name="description" id="edit-topic-description" rows="5" required class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg p-3.5 text-sm text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none resize-none"></textarea>
                </div>
            </div>

            <div class="px-6 py-4 bg-slate-50 dark:bg-slate-800/60 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-2.5">
                <button type="button" class="px-4 py-2 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 text-xs font-medium hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors duration-150 cursor-pointer" data-bs-dismiss="modal">Hủy bỏ</button>
                <button type="submit" class="px-5 py-2 rounded-lg bg-blue-700 hover:bg-blue-600 text-white text-xs font-semibold transition-colors duration-150 flex items-center gap-1.5 border-none cursor-pointer">
                    <span class="material-symbols-outlined text-base" aria-hidden="true">save</span> Lưu thay đổi
                </button>
            </div>
        </form>
    </div>
</div>

<!-- CLIENT JAVASCRIPT CONTROLLER (Chuẩn Zero-Reload Tabs) -->
<script>
let allTopics = [];
let currentTopicTab = 'all';

document.addEventListener('DOMContentLoaded', function() {
    const rawData = document.getElementById('topics-json-data');
    if (rawData) {
        try {
            allTopics = JSON.parse(rawData.textContent || '[]');
        } catch (e) {
            console.error('Lỗi phân tích JSON đề tài:', e);
            allTopics = [];
        }
    }

    // Khởi tạo tab từ tham số URL nếu có
    const params = new URLSearchParams(window.location.search);
    const initialTab = params.get('tab') || params.get('type') || 'all';
    if (initialTab !== 'all') {
        const targetBtn = Array.from(document.querySelectorAll('.topic-filter-btn')).find(b => b.dataset.tab === initialTab);
        if (targetBtn) {
            filterTopics(initialTab, targetBtn);
        } else {
            currentTopicTab = initialTab;
            applyTopicFilters();
        }
    }

    const addTypeSelect = document.getElementById('add-topic-type-select');
    const addSectionWrapper = document.getElementById('add-topic-section-wrapper');
    const addSectionSelect = document.getElementById('add-topic-section-select');
    if (addTypeSelect && addSectionWrapper) {
        const syncSectionPicker = () => {
            const isCourseProject = addTypeSelect.value === 'course_project';
            addSectionWrapper.classList.toggle('hidden', !isCourseProject);
            if (addSectionSelect) {
                addSectionSelect.required = isCourseProject;
            }
        };
        addTypeSelect.addEventListener('change', syncSectionPicker);
        syncSectionPicker();
    }
});

function filterTopics(tab, btn) {
    currentTopicTab = tab;

    // 1. Cập nhật giao diện tab (Segmented v3 Control)
    document.querySelectorAll('.topic-filter-btn').forEach(b => {
        b.className = "topic-filter-btn min-h-[44px] lg:min-h-0 text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white bg-transparent px-3.5 py-2 rounded-md transition-colors duration-150 whitespace-nowrap shrink-0 outline-none flex items-center gap-1.5 border-none cursor-pointer";
    });

    if (btn) {
        btn.className = "topic-filter-btn min-h-[44px] lg:min-h-0 text-xs font-semibold text-blue-700 dark:text-blue-400 bg-white dark:bg-slate-900 px-3.5 py-2 rounded-md shadow-sm transition-colors duration-150 whitespace-nowrap shrink-0 outline-none flex items-center gap-1.5 border-none cursor-pointer";
    }

    // 2. Lọc danh sách thẻ đề tài thời gian thực (0ms Zero Reload)
    applyTopicFilters();

    // 3. Cập nhật URL (History API) không reload trang
    const url = new URL(window.location.href);
    if (tab === 'all') {
        url.searchParams.delete('tab');
        url.searchParams.delete('type');
    } else {
        url.searchParams.set('tab', tab);
        url.searchParams.delete('type');
    }
    window.history.pushState({}, '', url.toString());
}

function applyTopicFilters() {
    const searchVal = (document.getElementById('topicSearchInput')?.value || '').toLowerCase().trim();
    const cards = document.querySelectorAll('.topic-card');
    let visibleCount = 0;

    cards.forEach(card => {
        const type = card.getAttribute('data-type');
        const status = card.getAttribute('data-status');
        const searchContent = (card.getAttribute('data-search') || '').toLowerCase();

        let matchTab = false;
        if (currentTopicTab === 'all') {
            matchTab = true;
        } else if (currentTopicTab === 'thesis' || currentTopicTab === 'internship' || currentTopicTab === 'course_project') {
            matchTab = (type === currentTopicTab);
        } else if (currentTopicTab === 'has_students') {
            matchTab = (status === 'has_students');
        } else if (currentTopicTab === 'empty') {
            matchTab = (status === 'empty');
        }

        const matchSearch = (!searchVal || searchContent.includes(searchVal));

        if (matchTab && matchSearch) {
            card.classList.remove('hidden');
            card.style.display = '';
            visibleCount++;
        } else {
            card.classList.add('hidden');
            card.style.display = 'none';
        }
    });

    const noResults = document.getElementById('no-search-results');
    if (noResults) {
        if (visibleCount === 0 && cards.length > 0) {
            noResults.classList.remove('hidden');
            noResults.style.display = '';
        } else {
            noResults.classList.add('hidden');
            noResults.style.display = 'none';
        }
    }
}

function clearAllTopicFilters() {
    const searchInput = document.getElementById('topicSearchInput');
    if (searchInput) searchInput.value = '';
    const allBtn = document.querySelector('.topic-filter-btn');
    if (allBtn) filterTopics('all', allBtn);
}

function showTopicDetail(topicId) {
    const topic = allTopics.find(t => Number(t.id) === Number(topicId));
    if (!topic) return;

    // Điền thông tin Đề tài
    document.getElementById('modal-topic-id').textContent = '#TOPIC-' + topic.id;
    document.getElementById('modal-topic-title').textContent = topic.title;
    document.getElementById('modal-topic-description').textContent = topic.description || 'Chưa có mô tả chi tiết.';
    document.getElementById('modal-topic-slots').textContent = topic.used_slots + ' / ' + topic.max_slots;
    document.getElementById('modal-topic-created').textContent = topic.created_at || 'Không xác định';
    document.getElementById('modal-topic-students-count').textContent = topic.students ? topic.students.length : 0;

    // Type Badge
    const typeBadge = document.getElementById('modal-topic-type-badge');
    if (topic.type === 'thesis') {
        typeBadge.textContent = 'Đồ án Tốt nghiệp';
        typeBadge.className = 'px-2.5 py-0.5 rounded-md text-xs font-medium bg-blue-500/20 text-blue-200 border border-blue-400/30';
    } else if (topic.type === 'course_project') {
        typeBadge.textContent = 'Đồ án Học phần';
        typeBadge.className = 'px-2.5 py-0.5 rounded-md text-xs font-medium bg-white/10 text-slate-200 border border-white/20';
    } else {
        typeBadge.textContent = 'Thực tập Tốt nghiệp';
        typeBadge.className = 'px-2.5 py-0.5 rounded-md text-xs font-medium bg-emerald-500/20 text-emerald-200 border border-emerald-400/30';
    }

    // Status Badge
    const statusBadge = document.getElementById('modal-topic-status-badge');
    statusBadge.textContent = String(topic.status || 'open').toLowerCase() === 'open' ? 'Đang mở' : 'Đã đóng';

    // Approval Badge
    const approvalEl = document.getElementById('modal-topic-approval');
    if (topic.approval_status === 'approved') {
        approvalEl.textContent = 'Đã phê duyệt';
        approvalEl.className = 'text-sm font-semibold text-emerald-700 dark:text-emerald-400';
    } else if (topic.approval_status === 'rejected') {
        approvalEl.textContent = 'Bị từ chối';
        approvalEl.className = 'text-sm font-semibold text-rose-600 dark:text-rose-400';
    } else {
        approvalEl.textContent = 'Chờ duyệt';
        approvalEl.className = 'text-sm font-semibold text-amber-600 dark:text-amber-400';
    }

    // Điền danh sách Sinh viên
    const studentsContainer = document.getElementById('modal-students-list');
    const studentsSummary = document.getElementById('modal-students-summary');
    studentsContainer.innerHTML = '';

    const students = topic.students || [];
    studentsSummary.textContent = students.length + ' sinh viên đang làm đề tài này';

    if (students.length === 0) {
        studentsContainer.innerHTML = `
            <div class="p-6 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-dashed border-slate-200 dark:border-slate-700 text-center">
                <span class="material-symbols-outlined text-slate-300 dark:text-slate-600 text-3xl mb-2" aria-hidden="true">person_search</span>
                <p class="text-sm font-semibold text-slate-700 dark:text-slate-200 mb-1">Chưa có sinh viên đăng ký đề tài này</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mb-0">Đề tài đang ở trạng thái sẵn sàng tiếp nhận sinh viên trong kỳ phân bổ.</p>
            </div>
        `;
    } else {
        students.forEach((s, idx) => {
            const card = document.createElement('div');
            card.className = 'p-4 rounded-xl bg-white dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 shadow-sm hover:border-slate-300 dark:hover:border-slate-600 transition-colors duration-150 flex flex-col md:flex-row md:items-center justify-between gap-4';

            // Outline status badge
            let outlineBadge = '';
            if (s.outline_status === 'approved') {
                outlineBadge = '<span class="px-2.5 py-1 rounded-md text-xs font-medium bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800 flex items-center gap-1"><span class="material-symbols-outlined text-sm" aria-hidden="true">check_circle</span> Đề cương Đạt</span>';
            } else if (s.outline_status === 'submitted') {
                outlineBadge = '<span class="px-2.5 py-1 rounded-md text-xs font-medium bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-blue-800 flex items-center gap-1"><span class="material-symbols-outlined text-sm" aria-hidden="true">schedule</span> Đã nộp đề cương</span>';
            } else {
                outlineBadge = '<span class="px-2.5 py-1 rounded-md text-xs font-medium bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-600 flex items-center gap-1"><span class="material-symbols-outlined text-sm" aria-hidden="true">pending</span> Chưa nộp đề cương</span>';
            }

            // Outline file action button
            let outlineFileLink = '';
            if (s.outline_file) {
                outlineFileLink = `
                    <a href="../${escapeHtml(s.outline_file)}" target="_blank" class="px-3 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-medium hover:bg-blue-700 hover:text-white transition-colors duration-150 inline-flex items-center gap-1.5 no-underline">
                        <span class="material-symbols-outlined text-sm" aria-hidden="true">description</span> Xem đề cương
                    </a>
                `;
            }

            card.innerHTML = `
                <div class="flex items-center gap-3.5">
                    <div class="w-10 h-10 rounded-lg bg-slate-900 text-white font-semibold text-sm flex items-center justify-center shrink-0">
                        ${escapeHtml(s.student_name.charAt(0) || 'S')}
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h4 class="text-sm font-semibold text-slate-900 dark:text-white mb-0">${escapeHtml(s.student_name)}</h4>
                            <span class="text-xs font-mono tabular-nums font-medium text-slate-500">(${escapeHtml(s.student_code)})</span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2.5 mt-1 text-xs text-slate-500 dark:text-slate-400">
                            <span>Lớp: <strong class="text-slate-700 dark:text-slate-200 font-medium">${escapeHtml(s.class_name)}</strong></span>
                            <span>·</span>
                            <span>GPA: <strong class="text-slate-700 dark:text-slate-200 font-medium tabular-nums">${escapeHtml(s.gpa)}</strong></span>
                            <span>·</span>
                            <span>Email: <strong class="text-slate-700 dark:text-slate-200 font-medium">${escapeHtml(s.student_email)}</strong></span>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0 pt-3 md:pt-0 border-t md:border-t-0 border-slate-100 dark:border-slate-700">
                    ${outlineBadge}
                    ${outlineFileLink}
                    ${s.student_email ? `
                        <a href="mailto:${escapeHtml(s.student_email)}" class="w-11 h-11 lg:w-9 lg:h-9 p-2 rounded-lg bg-slate-50 dark:bg-slate-700 hover:bg-slate-100 text-slate-600 dark:text-slate-200 border border-slate-200 dark:border-slate-600 transition-colors duration-150 inline-flex items-center justify-center" title="Gửi email cho sinh viên" aria-label="Gửi email cho ${escapeHtml(s.student_name)}">
                            <span class="material-symbols-outlined text-base" aria-hidden="true">mail</span>
                        </a>
                    ` : ''}
                </div>
            `;
            studentsContainer.appendChild(card);
        });
    }

    // Cập nhật Action Button trong Modal Footer
    const actionsContainer = document.getElementById('modal-topic-actions');
    if (students.length > 0 || topic.used_slots > 0) {
        actionsContainer.innerHTML = `
            <button type="button" onclick="showCannotDeleteModal(${topic.id})" class="px-3.5 py-2 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-xs font-medium hover:bg-amber-50 hover:text-amber-700 border border-slate-200 dark:border-slate-700 transition-colors duration-150 inline-flex items-center gap-1.5 cursor-pointer">
                <span class="material-symbols-outlined text-base" aria-hidden="true">lock</span> Không thể xóa (Đang có ${students.length} sinh viên)
            </button>
        `;
    } else {
        actionsContainer.innerHTML = `
            <button type="button" onclick="showDeleteConfirmModal(${topic.id})" class="px-3.5 py-2 rounded-lg bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-400 hover:bg-rose-100 border border-rose-200 dark:border-rose-800 text-xs font-medium transition-colors duration-150 inline-flex items-center gap-1.5 cursor-pointer">
                <span class="material-symbols-outlined text-base" aria-hidden="true">delete</span> Xóa đề tài này
            </button>
        `;
    }

    // Mở Bootstrap modal
    const modalEl = document.getElementById('topicDetailModal');
    if (window.bootstrap && window.bootstrap.Modal) {
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
    } else {
        modalEl.classList.add('show');
        modalEl.style.display = 'block';
    }
}

function showCannotDeleteModal(topicId) {
    const topic = allTopics.find(t => Number(t.id) === Number(topicId));
    if (!topic) return;

    // Đóng topicDetailModal nếu đang mở
    const detailModal = document.getElementById('topicDetailModal');
    if (detailModal && window.bootstrap && window.bootstrap.Modal) {
        const inst = bootstrap.Modal.getInstance(detailModal);
        if (inst) inst.hide();
    }

    document.getElementById('cannot-delete-topic-title').textContent = topic.title;
    document.getElementById('cannot-delete-topic-id').textContent = '#TOPIC-' + topic.id;
    const count = (topic.students && topic.students.length) || topic.used_slots || 0;
    document.getElementById('cannot-delete-student-count').textContent = count;

    const modalEl = document.getElementById('cannotDeleteModal');
    if (window.bootstrap && window.bootstrap.Modal) {
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
    } else {
        modalEl.classList.add('show');
        modalEl.style.display = 'block';
    }
}

function showDeleteConfirmModal(topicId) {
    const topic = allTopics.find(t => Number(t.id) === Number(topicId));
    if (!topic) return;

    const count = (topic.students && topic.students.length) || topic.used_slots || 0;
    if (count > 0) {
        showCannotDeleteModal(topicId);
        return;
    }

    // Đóng topicDetailModal nếu đang mở
    const detailModal = document.getElementById('topicDetailModal');
    if (detailModal && window.bootstrap && window.bootstrap.Modal) {
        const inst = bootstrap.Modal.getInstance(detailModal);
        if (inst) inst.hide();
    }

    document.getElementById('delete-confirm-topic-title').textContent = topic.title;
    document.getElementById('delete-confirm-topic-id-text').textContent = '#TOPIC-' + topic.id;
    document.getElementById('delete-confirm-topic-id-input').value = topic.id;

    const modalEl = document.getElementById('deleteTopicConfirmModal');
    if (window.bootstrap && window.bootstrap.Modal) {
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
    } else {
        modalEl.classList.add('show');
        modalEl.style.display = 'block';
    }
}

function showEditTopicModal(topicId) {
    const topic = allTopics.find(t => Number(t.id) === Number(topicId));
    if (!topic) return;

    document.getElementById('edit-topic-id-input').value = topic.id;
    document.getElementById('edit-topic-id-label').textContent = '#TOPIC-' + topic.id;
    document.getElementById('edit-topic-type').value = topic.type || 'thesis';
    document.getElementById('edit-topic-slots').value = topic.max_slots || 1;
    document.getElementById('edit-topic-slots').min = Math.max(1, Number(topic.used_slots || 0));
    document.getElementById('edit-topic-round').value = String(topic.round_id || 0);
    document.getElementById('edit-topic-title').value = topic.title || '';
    document.getElementById('edit-topic-description').value = topic.description || '';

    const modalEl = document.getElementById('editTopicModal');
    if (window.bootstrap && window.bootstrap.Modal) {
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
    } else {
        modalEl.classList.add('show');
        modalEl.style.display = 'block';
    }
}

function escapeHtml(text) {
    if (!text) return '';
    return String(text)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}
</script>

<style>
.no-scrollbar::-webkit-scrollbar { display: none; }
.no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
</style>

<?php include '../includes/footer.php'; ?>
