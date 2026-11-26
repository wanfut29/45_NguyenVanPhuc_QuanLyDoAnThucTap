<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/StudentTopicIntelligence.php';
checkRole('student');

use SmartThesis\Shared\Infrastructure\Security\CsrfManager;
checkDefensePhaseLock();
$student_id = currentUser();
$page_title = 'Tìm Đề tài';

// 1. KIỂM TRA ĐẶC QUYỀN CỦA SINH VIÊN (Ủy quyền qua AcademicBridge)
$me = fetchOne("SELECT gpa, conduct_points FROM users WHERE id = ?", [$student_id]);
$is_eligible = \SmartThesis\Modules\Academic\Presentation\AcademicBridge::isStudentEligibleForThesis($student_id) ? 1 : 0;
$has_active = hasActiveProject();
$active_project = getActiveProject();
$approved_internship_reg = fetchOne("
    SELECT r.id, r.lecturer_id, r.status, t.title, u.full_name AS lecturer_name
    FROM registrations r
    JOIN topics t ON r.topic_id = t.id
    JOIN users u ON r.lecturer_id = u.id
    WHERE r.student_id = ? AND r.section_id IS NULL AND r.status IN ('approved', 'in_progress') AND r.grading_status <> 'finalized' AND t.type = 'internship'
    ORDER BY r.id DESC LIMIT 1
", [$student_id]);
$existing_b2b_app = fetchOne("
    SELECT id, topic_id, status FROM topic_applications WHERE student_id = ? AND status IN ('pending', 'accepted') ORDER BY id DESC LIMIT 1
", [$student_id]);
$enrolled_course_sections = \SmartThesis\Modules\Academic\Presentation\AcademicBridge::listStudentEnrolledSections($student_id);

$is_grad_check = fetchOne("
    SELECT r.id, r.status, r.grading_status, g.final_score
    FROM registrations r
    JOIN topics t ON r.topic_id = t.id
    LEFT JOIN grades g ON r.id = g.registration_id
    WHERE r.student_id = ? AND t.type IN ('thesis', 'internship') AND r.section_id IS NULL AND (r.status = 'completed' OR r.grading_status = 'finalized' OR (g.final_score IS NOT NULL AND g.final_score >= 5.0))
    ORDER BY r.id DESC LIMIT 1
", [$student_id]);
$is_graduated = ($is_grad_check && ($is_grad_check['status'] === 'completed' || $is_grad_check['grading_status'] === 'finalized' || ($is_grad_check['final_score'] !== null && (float)$is_grad_check['final_score'] >= 5.0)));


// Override nếu có đặc cách (exception_requests đã duyệt)
$has_exception = fetchOne("SELECT id FROM exception_requests WHERE student_id = ? AND status = 'approved' LIMIT 1", [$student_id]);
if ($has_exception) $is_eligible = 1;

$exist_request = fetchOne("SELECT status FROM exception_requests WHERE student_id = ? ORDER BY id DESC LIMIT 1", [$student_id]);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_exception'])) {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        setFlash('error', 'Lỗi bảo mật: Token CSRF không hợp lệ hoặc đã hết hạn.');
        redirect('topics.php');
    }
    $reason = trim((string)($_POST['reason'] ?? ''));
    if ($reason === '') {
        setFlash('error', 'Vui lòng nhập lý do xin đặc cách học vụ.');
        redirect('topics.php');
    }
    if (isset($_FILES['proof_file']) && $_FILES['proof_file']['error'] === UPLOAD_ERR_OK) {
        $secCheck = ['ok' => true, 'error' => null];
        if (file_exists(__DIR__ . '/../services/UploadSecurityValidator.php')) {
            require_once __DIR__ . '/../services/UploadSecurityValidator.php';
            $secCheck = UploadSecurityValidator::validateFile(
                $_FILES['proof_file'],
                ['pdf', 'png', 'jpg', 'jpeg'],
                ['application/pdf', 'image/png', 'image/jpeg'],
                5 * 1024 * 1024
            );
        }
        if (!$secCheck['ok']) {
            setFlash('error', (string)($secCheck['error'] ?? 'Tệp minh chứng không hợp lệ hoặc không an toàn.'));
            redirect('topics.php');
        }
        $tmpName = (string)$_FILES['proof_file']['tmp_name'];
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mimeType = (string)($finfo->file($tmpName) ?: 'application/octet-stream');
        $originalName = (string)($_FILES['proof_file']['name'] ?? 'evidence.pdf');

        try {
            require_once '../services/DocumentService.php';
            $docService = new DocumentService();
            $storageUri = $docService->uploadToCloudStorage($tmpName, $originalName, $mimeType, 'exceptions', $student_id);
            if (!empty($storageUri)) {
                execute("INSERT INTO exception_requests (student_id, reason, proof_file, status) VALUES (?, ?, ?, 'pending')", [$student_id, $reason, $storageUri]);
                setFlash('success', 'Đã nộp đơn xin đặc cách thành công! Vui lòng chờ phản hồi từ Lãnh đạo Khoa.');
                redirect('topics.php');
            } else {
                setFlash('error', 'Không thể lưu tệp minh chứng. Vui lòng thử lại sau.');
            }
        } catch (Throwable $e) {
            setFlash('error', 'Không thể xử lý đơn xin đặc cách: ' . $e->getMessage());
        }
    } else {
        setFlash('error', 'Vui lòng chọn một file minh chứng hợp lệ (PDF, PNG, JPG tối đa 5MB).');
    }
}

// 2. XỬ LÝ TÌM KIẾM VÀ BỘ LỌC + PHÂN TRANG
$search = is_string($_GET['q'] ?? null) ? $_GET['q'] : '';
$aiMode = is_string($_GET['mode'] ?? null) ? $_GET['mode'] : 'HYBRID';
$aiProvenance = null;
if (mb_strlen($search) > 2000) { http_response_code(400); exit('Yêu cầu tìm kiếm không hợp lệ.'); }
if (isset($_GET['mode'])) {
    try { StudentTopicIntelligence::mode($aiMode); }
    catch (InvalidArgumentException $e) { http_response_code(400); exit('Yêu cầu tìm kiếm không hợp lệ.'); }
}
$filter_type = $_GET['type'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 6;
$offset = ($page - 1) * $limit;

// LOGIC CỐT LÕI: Nếu không đủ ĐK làm Đồ án, ép cứng chỉ hiển thị Thực tập
if ($is_eligible == 0) {
    $filter_type = 'internship';
}

$params = [];
$source = $_GET['source'] ?? 'internal'; // 'internal', 'b2b', hoặc 'ai'

if ($source === 'ai') {
    $productAI = new StudentTopicIntelligence($conn);
    $aiResult = $productAI->recommend($search,12,$aiMode,$filter_type ? ['type'=>$filter_type] : []);
    $topics = $aiResult['data'];
    $aiProvenance = $aiResult['provenance'];
    $total = count($topics);
    $total_pages = 1;
} elseif ($source === 'b2b') {
    $where_sql = "WHERE t.audit_status = 'approved' AND t.status = 'active' AND e.status = 'active' AND e.is_verified = 1";
    if ($search) {
        $where_sql .= " AND (t.title LIKE ? OR e.name LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    $total = fetchOne("SELECT COUNT(*) as total FROM enterprise_topics t JOIN enterprises e ON t.enterprise_id = e.id $where_sql", $params)['total'] ?? 0;
    $total_pages = ceil($total / $limit);

    $topics = fetchAll("
        SELECT t.*, e.name as enterprise_name, 'internship' as type,
        (SELECT COUNT(*) FROM enterprise_internships ei WHERE ei.topic_id = t.id AND ei.status IN ('approved', 'ongoing', 'completed')) as used_slots,
        COALESCE(CAST(ss.setting_value AS UNSIGNED), 2) as max_slots
        FROM enterprise_topics t
        JOIN enterprises e ON t.enterprise_id = e.id
        LEFT JOIN system_settings ss ON ss.setting_key = CONCAT('ent_topic_max_slots_', t.id)
        $where_sql
        ORDER BY t.id DESC
        LIMIT $limit OFFSET $offset
    ", $params);
} else {
    $where = ["t.status = 'open'", "t.approval_status = 'approved'", "t.deleted_at IS NULL", "t.section_id IS NULL", "t.type IN ('thesis', 'internship')"];
    if ($search) {
        $where[] = "(t.title LIKE ? OR u.full_name LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    if ($filter_type) {
        $where[] = "t.type = ?";
        $params[] = $filter_type;
    }
    $where_sql = "WHERE " . implode(" AND ", $where);
    
    $total = fetchOne("SELECT COUNT(*) as total FROM topics t JOIN users u ON t.lecturer_id = u.id $where_sql", $params)['total'] ?? 0;
    $total_pages = ceil($total / $limit);

    // DEBT-M4-03 CLOSED: Subquery on registrations removed from SQL.
    // Slot count is now delegated to RegistrationBridge (Registration Module boundary).
    $topics = fetchAll("
        SELECT t.*, u.full_name as lecturer_name
        FROM topics t
        JOIN users u ON t.lecturer_id = u.id
        $where_sql
        ORDER BY t.id DESC
        LIMIT $limit OFFSET $offset
    ", $params);

    foreach ($topics as &$topic) {
        $topic['used_slots'] = \SmartThesis\Modules\Registration\Presentation\RegistrationBridge::getTopicOccupiedSlots(
            (int)$topic['id']
        );
    }
    unset($topic);
}

$current_round = getCurrentRound();
$lecturers = fetchAll("SELECT id, full_name, expertise, (max_students_quota - (SELECT COUNT(*) FROM registrations WHERE lecturer_id = users.id AND section_id IS NULL AND status IN ('pending', 'approved', 'in_progress'))) as remaining FROM users WHERE role = 'lecturer' AND is_active = 1 AND account_status = 'active' AND deleted_at IS NULL");
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?php 
    $page_title = 'Danh sách Đề tài';
    include '../includes/student_header.php'; 
    ?>
</head>
<body class="text-slate-800 dark:text-slate-200 antialiased min-h-screen flex flex-col transition-colors duration-300">

    <!-- Navbar Glassmorphism -->
    <?php include '../includes/student_navbar.php'; ?>

    <!-- Main Content -->
    <main class="flex-1 container mx-auto px-4 sm:px-6 py-8 max-w-[1400px]">
        
        <!-- Header Section -->
        <header class="st-page-head">
            <div class="min-w-0">
                <p class="text-xs font-medium text-blue-700 dark:text-blue-400 flex items-center gap-1.5 mb-1.5">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">explore</span>
                    <span>Kho đề tài hệ thống</span>
                </p>
                <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight m-0">Khám phá đề tài</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1.5 mb-0 flex flex-wrap items-center gap-2">
                    <?php if ($current_round): ?>
                        <span class="font-medium text-blue-700 dark:text-blue-400 font-mono tabular-nums inline-flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-blue-600 dark:bg-blue-400" aria-hidden="true"></span>
                            <?= htmlE(formatSemesterLabel($current_round['semester'] ?? '')) ?> | Năm học <?= htmlE($current_round['academic_year']) ?>
                        </span>
                    <?php else: ?>
                        <span>Tra cứu đề tài đồ án, thực tập doanh nghiệp và gợi ý tham khảo.</span>
                    <?php endif; ?>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <div class="bg-white dark:bg-slate-900 px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 flex items-center gap-3 shadow-sm">
                    <div class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 <?= $is_eligible ? 'bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300' : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' ?>">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true"><?= $is_eligible ? 'workspace_premium' : 'verified_user' ?></span>
                    </div>
                    <div>
                        <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400 m-0">Phân loại đào tạo</p>
                        <p class="font-semibold text-slate-900 dark:text-white text-xs sm:text-sm m-0"><?= $is_eligible ? 'Đồ án hoặc thực tập' : 'Chỉ đi thực tập (TTTN)' ?></p>
                    </div>
                </div>
                <a href="propose_topic.php" class="px-4 py-2.5 min-h-[44px] inline-flex items-center gap-1.5 bg-blue-700 hover:bg-blue-600 text-white text-xs font-semibold rounded-lg shadow-sm transition-colors no-underline shrink-0">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">add_circle</span>
                    <span>Tự đề xuất đề tài</span>
                </a>
            </div>
        </header>

        <!-- Source Worm Tabs (Internal / B2B / AI) -->
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <div class="st-worm-tabs" data-st-worm-tabs data-worm-key="topics-source" role="navigation" aria-label="Nguồn đề tài">
                <div class="st-worm-tab-pill" aria-hidden="true"></div>
                <a href="?source=internal" data-worm-value="internal" class="st-worm-tab-btn no-underline <?= $source === 'internal' ? 'is-active' : '' ?>" <?= $source === 'internal' ? 'aria-current="page"' : '' ?>>
                    Học thuật &amp; nội bộ
                </a>
                <a href="?source=b2b" data-worm-value="b2b" class="st-worm-tab-btn no-underline inline-flex items-center gap-1.5 <?= $source === 'b2b' ? 'is-active' : '' ?>" <?= $source === 'b2b' ? 'aria-current="page"' : '' ?>>
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">business_center</span>
                    <span>Thực tập doanh nghiệp</span>
                </a>
                <a href="?source=ai" data-worm-value="ai" class="st-worm-tab-btn no-underline inline-flex items-center gap-1.5 <?= $source === 'ai' ? 'is-active' : '' ?>" <?= $source === 'ai' ? 'aria-current="page"' : '' ?>>
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">auto_awesome</span>
                    <span>Gợi ý từ AI</span>
                </a>
            </div>
        </div>

        <?php if (!$current_round || $current_round['status'] !== 'open'): ?>
            <div class="mb-8 p-5 bg-amber-50 border border-amber-200 rounded-xl flex items-center gap-4 shadow-sm">
                <div class="w-11 h-11 rounded-lg bg-amber-100 flex items-center justify-center text-amber-700 shrink-0 border border-amber-200">
                    <span class="material-symbols-outlined text-xl" aria-hidden="true">lock_clock</span>
                </div>
                <div class="flex-1">
                    <h4 class="text-base font-semibold text-amber-900 mb-0.5">Cổng đăng ký đang tạm khóa</h4>
                    <p class="text-sm text-amber-800 font-normal m-0">Bạn vẫn có thể xem danh sách đề tài nhưng chưa thể thực hiện thao tác đăng ký lúc này.</p>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($is_graduated)): ?>
            <div class="mb-8 p-6 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 rounded-xl flex flex-col md:flex-row items-start md:items-center justify-between gap-5 shadow-sm">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 rounded-lg bg-emerald-600 text-white flex items-center justify-center shrink-0 shadow-sm">
                        <span class="material-symbols-outlined text-2xl" aria-hidden="true">school</span>
                    </div>
                    <div>
                        <h4 class="text-base font-semibold text-emerald-900 dark:text-emerald-200 flex items-center gap-2 m-0">
                            Bạn đã hoàn thành tốt nghiệp chương trình học thuật
                            <span class="px-2.5 py-0.5 rounded-md text-xs bg-emerald-100 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 font-semibold">Đã tốt nghiệp</span>
                        </h4>
                        <p class="text-sm text-emerald-700 dark:text-emerald-400 font-normal mt-1 m-0">Cổng đăng ký đề tài của bạn đã khép lại. Dữ liệu đề tài dưới đây chỉ phục vụ mục đích tra cứu tham khảo học thuật.</p>
                    </div>
                </div>
                <div class="flex items-center gap-2.5 shrink-0">
                    <a href="e-profile.php" class="px-4 py-2.5 min-h-[44px] bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold transition-colors flex items-center gap-2 no-underline">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">verified_user</span>
                        Xem E-Profile
                    </a>
                    <a href="results.php" class="px-4 py-2.5 min-h-[44px] inline-flex items-center bg-white dark:bg-slate-800 hover:bg-slate-100 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 rounded-lg text-xs font-semibold transition-colors no-underline">
                        Kết quả
                    </a>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($is_eligible == 0 && empty($is_graduated)): ?>
            <div class="mb-8 p-5 bg-amber-50 border border-amber-200 rounded-xl flex flex-col md:flex-row items-start md:items-center justify-between gap-4 shadow-sm">
                <div class="flex items-start gap-4">
                    <div class="w-11 h-11 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center shrink-0 border border-amber-200">
                        <span class="material-symbols-outlined text-xl" aria-hidden="true">gavel</span>
                    </div>
                    <div>
                        <h4 class="text-base font-semibold text-amber-900 m-0">Chưa đủ điều kiện mặc định làm đồ án tốt nghiệp</h4>
                        <p class="text-xs text-amber-800 font-normal mt-1 m-0">
                            Hiện hệ thống chỉ mở danh mục <strong>Thực tập tốt nghiệp (TTTN)</strong>.
                            <?php if ($exist_request): ?>
                                Trạng thái đơn đặc cách gần nhất: <strong class="font-mono"><?= htmlE((string)$exist_request['status']) ?></strong>.
                            <?php else: ?>
                                Nếu có minh chứng hoàn cảnh/học vụ hợp lệ, bạn có thể gửi đơn xin cứu xét để Lãnh đạo Khoa thẩm định.
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
                <?php if (!$exist_request || ($exist_request['status'] ?? '') === 'rejected'): ?>
                    <button type="button" onclick="document.getElementById('exceptionRequestModal').classList.remove('hidden')" class="px-4 py-2.5 min-h-[44px] bg-blue-700 hover:bg-blue-600 text-white rounded-lg text-xs font-semibold transition-colors shadow-sm shrink-0 cursor-pointer flex items-center gap-2 border-0">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">post_add</span>
                        Gửi đơn xin đặc cách
                    </button>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($enrolled_course_sections)): ?>
            <div class="mb-8 p-6 bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800 rounded-xl flex flex-col md:flex-row items-start md:items-center justify-between gap-5 shadow-sm">
                <div class="flex items-start gap-4">
                    <div class="w-12 h-12 rounded-lg bg-blue-700 text-white flex items-center justify-center shrink-0 shadow-sm">
                        <span class="material-symbols-outlined text-2xl" aria-hidden="true">layers</span>
                    </div>
                    <div>
                        <div class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-md bg-blue-100 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 text-xs font-medium mb-1.5 tabular-nums">
                            <?= count($enrolled_course_sections) ?> lớp học phần đã ghi danh
                        </div>
                        <h4 class="text-base font-semibold text-slate-900 dark:text-white m-0">Bạn đang tham gia đồ án học phần tín chỉ</h4>
                        <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 font-normal mt-1 mb-0">
                            Đồ án học phần (Đồ án 1, 2, 3...) <strong>không yêu cầu điều kiện Khóa luận (thesis_eligible = 1)</strong> và cho phép lập nhóm 1–4 sinh viên độc lập với KLTN/TTTN.
                        </p>
                    </div>
                </div>
                <a href="course-projects.php" class="px-5 py-2.5 min-h-[44px] bg-blue-700 hover:bg-blue-600 text-white text-xs font-semibold rounded-lg shadow-sm transition-colors shrink-0 no-underline flex items-center gap-2">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
                    Mở đồ án học phần
                </a>
            </div>
        <?php endif; ?>

        <?php if ($has_active): ?>
            <div class="mb-8 p-6 bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800 rounded-xl flex flex-col md:flex-row items-center gap-6 shadow-sm">
                <div class="w-12 h-12 rounded-lg bg-blue-100 dark:bg-blue-950/60 flex items-center justify-center text-blue-700 dark:text-blue-300 shrink-0 border border-blue-200 dark:border-blue-800">
                    <span class="material-symbols-outlined text-2xl" aria-hidden="true">lock_person</span>
                </div>
                <div class="flex-1">
                    <h4 class="text-base font-semibold text-slate-900 dark:text-white mb-1">Đăng ký mới đang tạm khóa</h4>
                    <p class="text-sm text-slate-600 dark:text-slate-300 font-normal m-0">Bạn hiện đang có một dự án <strong><?= $active_project['type'] == 'thesis' ? 'Khóa luận' : 'Thực tập' ?></strong> (<?= $active_project['status'] == 'pending' ? 'đang chờ duyệt' : 'đã được duyệt' ?>): "<?= htmlE($active_project['title']) ?>". Bạn không thể đăng ký thêm đề tài khác.</p>
                </div>
                <a href="my-registration.php" class="px-5 py-2.5 min-h-[44px] inline-flex items-center bg-blue-700 hover:bg-blue-600 text-white text-xs font-semibold rounded-lg shadow-sm transition-colors shrink-0 no-underline">Xem tiến độ</a>
            </div>
        <?php endif; ?>


        <?php if (hasFlash('success')): ?>
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl p-4 flex items-center gap-3 mb-8 shadow-sm">
                <span class="material-symbols-outlined text-emerald-600" aria-hidden="true">check_circle</span>
                <span class="font-medium text-sm"><?= htmlE(getFlash('success')) ?></span>
            </div>
        <?php endif; ?>

        <?php if (hasFlash('error')): ?>
            <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl p-4 flex items-center gap-3 mb-8 shadow-sm">
                <span class="material-symbols-outlined text-rose-600" aria-hidden="true">error</span>
                <span class="font-medium text-sm"><?= htmlE(getFlash('error')) ?></span>
            </div>
        <?php endif; ?>

        <!-- TOOLBAR -->
        <?php if ($source !== 'ai'): ?>
        <div class="sticky top-24 z-40 mb-8" id="main-toolbar">
            <div class="bg-white dark:bg-slate-900 rounded-xl p-3 shadow-sm border border-slate-200 dark:border-slate-800 flex flex-col lg:flex-row items-center gap-3">
                
                <!-- Search Input Group -->
                <form method="GET" class="flex-1 w-full flex items-center gap-3">
                    <input type="hidden" name="source" value="<?= htmlE($source) ?>">
                    <div class="relative flex-1 group">
                        <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none" aria-hidden="true">search</span>
                        <input type="text" name="q" aria-label="Tìm kiếm đề tài hoặc giảng viên"
                            class="st-stu-control font-medium placeholder:text-slate-400"
                            style="padding-left: 2.75rem; padding-right: 4.5rem;"
                            placeholder="Tìm kiếm đề tài hoặc giảng viên..." 
                            value="<?= htmlE($search) ?>">
                        <div class="absolute right-4 top-1/2 -translate-y-1/2 hidden md:flex items-center gap-1 px-2 py-0.5 bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-md pointer-events-none">
                            <span class="text-[11px] font-mono font-medium text-slate-500 dark:text-slate-400">Enter</span>
                        </div>
                    </div>
                    <button type="submit" class="hidden">Tìm</button>
                </form>

                <!-- Filter Segments (Loại hình) -->
                <?php if ($is_eligible == 1 && $source === 'internal'): ?>
                <div class="st-worm-tabs shrink-0" data-st-worm-tabs data-worm-key="topics-type" role="navigation" aria-label="Lọc loại đề tài">
                    <div class="st-worm-tab-pill" aria-hidden="true"></div>
                    <a href="?source=internal&q=<?= htmlE(urlencode($search)) ?>&type=" data-worm-value="all"
                        class="st-worm-tab-btn no-underline <?= $filter_type === '' ? 'is-active' : '' ?>" <?= $filter_type === '' ? 'aria-current="page"' : '' ?>>
                        Tất cả
                    </a>
                    <a href="?source=internal&q=<?= htmlE(urlencode($search)) ?>&type=thesis" data-worm-value="thesis"
                        class="st-worm-tab-btn no-underline whitespace-nowrap <?= $filter_type === 'thesis' ? 'is-active' : '' ?>" <?= $filter_type === 'thesis' ? 'aria-current="page"' : '' ?>>
                        Đồ án TN
                    </a>
                    <a href="?source=internal&q=<?= htmlE(urlencode($search)) ?>&type=internship" data-worm-value="internship"
                        class="st-worm-tab-btn no-underline whitespace-nowrap <?= $filter_type === 'internship' ? 'is-active' : '' ?>" <?= $filter_type === 'internship' ? 'aria-current="page"' : '' ?>>
                        Thực tập
                    </a>
                </div>
                <?php endif; ?>

                <!-- Refresh Button -->
                <div class="shrink-0 hidden lg:block">
                    <button type="button" onclick="window.location.reload()" aria-label="Làm mới danh sách đề tài" title="Làm mới" class="w-11 h-11 min-w-[44px] min-h-[44px] flex items-center justify-center bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 rounded-lg transition-colors shadow-sm cursor-pointer">
                        <span class="material-symbols-outlined" aria-hidden="true">refresh</span>
                    </button>
                </div>
            </div>
        </div>
        <?php else:
            $provMode = strtoupper((string)($aiProvenance['actual_mode'] ?? 'LEXICAL'));
            $provRaw = strtoupper((string)($aiProvenance['retrieval_mode'] ?? ''));
            $provIsSemantic = in_array($provMode, ['SEMANTIC', 'HYBRID'], true);
            $provBadge = match($provMode) {
                'SEMANTIC' => 'Gợi ý Ngữ nghĩa (' . htmlE($provRaw ?: 'SEMANTIC_REAL') . ')',
                'HYBRID'   => 'Gợi ý Kết hợp Ngữ nghĩa + BM25 (' . htmlE($provRaw ?: 'HYBRID_REAL') . ')',
                'LEXICAL'  => 'Chế độ Dự phòng Từ khóa BM25 (' . htmlE($provRaw ?: 'LEXICAL_BM25') . ')',
                default    => 'Gợi ý AI tạm không khả dụng',
            };
        ?>
        <div class="mb-8 p-6 bg-blue-50 dark:bg-blue-950/40 rounded-xl border border-blue-200 dark:border-blue-800 flex flex-col md:flex-row items-center justify-between gap-6 shadow-sm">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-lg bg-white dark:bg-slate-800 shadow-sm flex items-center justify-center text-blue-700 dark:text-blue-400 shrink-0 border border-slate-200 dark:border-slate-700">
                    <span class="material-symbols-outlined text-2xl" aria-hidden="true">psychology</span>
                </div>
                <div>
                    <h4 class="text-base font-semibold text-slate-900 dark:text-white mb-1">Gợi ý đề tài tham khảo</h4>
                    <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 font-normal max-w-lg m-0">Gợi ý từ tín hiệu tìm kiếm và các điều kiện được hỗ trợ. Kỹ năng tự khai giữ nhãn SELF_DECLARED; gợi ý không thay thế phê duyệt học vụ.</p>
                </div>
            </div>
            <div class="flex flex-col items-end gap-2">
                <div class="inline-flex items-center gap-2 bg-white dark:bg-slate-900 px-3 py-1.5 rounded-md border border-slate-200 dark:border-slate-700" data-ai-provenance-mode="<?= htmlE($provMode) ?>">
                    <span class="flex h-2 w-2 relative">
                        <span class="relative inline-flex rounded-full h-2 w-2 <?= $provIsSemantic ? 'bg-emerald-500' : 'bg-amber-500' ?>"></span>
                    </span>
                    <span class="text-xs font-mono font-medium <?= $provIsSemantic ? 'text-emerald-700 dark:text-emerald-400' : 'text-amber-700 dark:text-amber-300' ?>"><?= $provBadge ?></span>
                </div>
                <?php if (!empty($aiProvenance['fallback_reason'])): ?>
                    <span class="text-xs font-medium text-amber-700 dark:text-amber-300">Lý do dự phòng: <?= htmlE($aiProvenance['fallback_reason']) ?></span>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Topics Grid (Bento Cards) -->
        <?php if (empty($topics)): ?>
            <div class="bg-white dark:bg-slate-900 rounded-xl p-12 shadow-sm border border-slate-200 dark:border-slate-800 text-center flex flex-col items-center justify-center">
                <div class="w-16 h-16 rounded-xl bg-slate-100 dark:bg-slate-800 mb-4 flex items-center justify-center border border-slate-200 dark:border-slate-700">
                    <span class="material-symbols-outlined text-slate-400 text-[32px]" aria-hidden="true">search_off</span>
                </div>
                <h2 class="text-xl font-semibold text-slate-900 dark:text-white mb-2">Không tìm thấy đề tài</h2>
                <p class="text-slate-500 dark:text-slate-400 max-w-md text-sm">Thử thay đổi từ khóa tìm kiếm hoặc đợi các Giảng viên mở thêm đợt đăng ký mới.</p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 lg:grid-cols-2 xl:grid-cols-3 gap-6 mb-12">
                <?php foreach ($topics as $t): ?>
                    <?php if ($source === 'ai'): ?>
                        <!-- AI RECOMMENDED CARD -->
                        <?php 
                        $score = (float)$t['score'];
                        if ($score >= 0.85) {
                            $ringClass = 'text-emerald-600 dark:text-emerald-400';
                        } elseif ($score >= 0.70) {
                            $ringClass = 'text-blue-600 dark:text-blue-400';
                        } else {
                            $ringClass = 'text-amber-600 dark:text-amber-400';
                        }
                        ?>
                        <div class="bento-card p-6 flex flex-col h-full bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm">
                            <div class="flex justify-between items-start mb-5">
                                <div class="flex items-center gap-3">
                                    <div class="relative w-14 h-14 shrink-0">
                                        <svg class="w-full h-full transform -rotate-90" aria-hidden="true">
                                            <circle cx="28" cy="28" r="24" stroke-width="3" fill="transparent" class="st-donut-track" />
                                            <circle cx="28" cy="28" r="24" stroke="currentColor" stroke-width="4" fill="transparent" 
                                                 stroke-dasharray="<?= max(0,min(1,(float)$score)) * 150 ?> 150"
                                                class="<?= $ringClass ?> transition-colors" />
                                        </svg>
                                        <div class="absolute inset-0 flex flex-col items-center justify-center">
                                            <span class="text-xs font-mono font-semibold text-slate-900 dark:text-white tabular-nums"><?= number_format((float)$score,3) ?></span>
                                        </div>
                                    </div>
                                    <div class="flex flex-col">
                                        <span class="text-xs font-medium text-blue-700 dark:text-blue-400">Gợi ý đề tài</span>
                                        <span class="text-xs font-semibold text-slate-900 dark:text-white">Điểm liên quan</span>
                                    </div>
                                </div>
                                
                                <div class="flex flex-col items-end gap-1.5">
                                    <span class="px-2.5 py-0.5 rounded-md bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 text-xs font-medium border border-blue-200 dark:border-blue-800">Tham khảo</span>
                                    <span class="px-2.5 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-xs font-medium border border-slate-200 dark:border-slate-700"><?= $t['type'] === 'thesis' ? 'Khóa luận' : 'Thực tập' ?></span>
                                </div>
                            </div>

                            <h4 class="font-semibold text-lg text-slate-900 dark:text-white leading-tight mb-3 line-clamp-2"><?= htmlE($t['title']) ?></h4>
                            
                            <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 mb-6">
                                <div class="flex gap-2.5">
                                    <span class="material-symbols-outlined text-blue-700 dark:text-blue-400 text-lg shrink-0" aria-hidden="true">auto_awesome</span>
                                    <p class="text-xs font-normal text-slate-600 dark:text-slate-300 leading-relaxed m-0">
                                        <?= htmlE($t['reason']) ?>
                                    </p>
                                </div>
                            </div>

                            <div class="mt-auto pt-5 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 flex items-center justify-center font-semibold text-xs border border-slate-200 dark:border-slate-700">
                                        <?= strtoupper(substr(htmlE($t['lecturer']), 0, 1)) ?>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400 m-0">Giảng viên</p>
                                        <p class="text-sm font-semibold text-slate-900 dark:text-white truncate max-w-[120px] m-0"><?= htmlE($t['lecturer']) ?></p>
                                    </div>
                                </div>
                                
                                <?php if (!empty($is_graduated)): ?>
                                    <span class="px-4 py-2 bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-400 text-xs font-semibold rounded-lg border border-emerald-200 dark:border-emerald-800 cursor-not-allowed flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[14px]" aria-hidden="true">school</span> Đã tốt nghiệp
                                    </span>
                                <?php else: ?>
                                    <form action="my-registration.php" method="POST">
                                        <?= CsrfManager::getFieldHtml() ?>
                                        <input type="hidden" name="topic_id" value="<?= htmlE($t['id']) ?>">
                                        <button type="submit" <?= empty($t['is_actionable']) ? 'disabled aria-disabled="true"' : '' ?> class="px-4 py-2.5 min-h-[44px] bg-blue-700 hover:bg-blue-600 text-white text-xs font-semibold rounded-lg transition-colors cursor-pointer border-0">
                                            Đăng ký ngay
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- STANDARD CARD (INTERNAL/B2B) -->
                        <div class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-6 flex flex-col h-full shadow-sm">
                            <?php 
                            $badge_class = 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700';
                            $badge_label = 'Nội bộ';
                            $badge_icon = 'school';
                            if ($source === 'b2b') {
                                $badge_class = 'bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border-blue-200 dark:border-blue-800';
                                $badge_icon = 'business';
                                $badge_label = 'Doanh nghiệp';
                            } elseif ($is_recommended ?? false) {
                                $badge_class = 'bg-amber-50 text-amber-800 border-amber-200';
                                $badge_icon = 'auto_awesome';
                                $badge_label = 'Gợi ý cho bạn';
                            } else {
                                if ($t['type'] === 'thesis') {
                                    $badge_class = 'bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border-blue-200 dark:border-blue-800';
                                    $badge_label = 'Đồ án TN';
                                    $badge_icon = 'library_books';
                                } else {
                                    $badge_class = 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800';
                                    $badge_label = 'Thực tập nội bộ';
                                    $badge_icon = 'school';
                                }
                            }
                            ?>
                            <div class="flex justify-between items-start mb-4">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 <?= $badge_class ?> text-xs font-medium rounded-md border">
                                    <span class="material-symbols-outlined text-[14px]" aria-hidden="true"><?= $badge_icon ?></span>
                                    <?= $badge_label ?>
                                </span>
                                <span class="text-xs font-mono font-medium text-slate-600 dark:text-slate-300 bg-slate-50 dark:bg-slate-800 px-2.5 py-1 rounded-md flex items-center gap-1.5 border border-slate-200 dark:border-slate-700 tabular-nums">
                                    <span class="material-symbols-outlined text-[14px]" aria-hidden="true">group</span> <?= $t['used_slots'] ?>/<?= $t['max_slots'] ?>
                                </span>
                            </div>

                            <h2 class="font-semibold text-slate-900 dark:text-white leading-snug mb-2 text-base line-clamp-2"><?= htmlE($t['title']) ?></h2>
                            <p class="text-sm text-slate-500 dark:text-slate-400 flex-grow line-clamp-3 leading-relaxed mb-5"><?= nl2br(htmlE($t['description'])) ?></p>

                            <div class="mt-auto pt-4 border-t border-slate-100 dark:border-slate-800 flex justify-between items-center">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 flex items-center justify-center font-semibold text-xs">
                                        <?= strtoupper(substr(htmlE($t['enterprise_name'] ?? $t['lecturer_name']), 0, 1)) ?>
                                    </div>
                                    <div>
                                        <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-0.5"><?= isset($t['enterprise_name']) ? 'Doanh nghiệp' : 'Giảng viên' ?></p>
                                        <p class="text-sm font-semibold text-slate-800 dark:text-slate-200 leading-none truncate max-w-[120px]"><?= htmlE($t['enterprise_name'] ?? $t['lecturer_name']) ?></p>
                                    </div>
                                </div>

                                <?php if ($t['used_slots'] >= $t['max_slots']): ?>
                                    <span class="px-3.5 py-2 bg-slate-100 dark:bg-slate-800 text-slate-400 text-xs font-semibold rounded-lg border border-slate-200 dark:border-slate-700 cursor-not-allowed">Đã đầy</span>
                                <?php elseif (!empty($is_graduated)): ?>
                                    <span class="px-3.5 py-2 bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400 text-xs font-semibold rounded-lg border border-emerald-200 dark:border-emerald-800 cursor-not-allowed flex items-center gap-1.5">
                                        <span class="material-symbols-outlined text-[16px] text-emerald-600" aria-hidden="true">school</span> Đã tốt nghiệp
                                    </span>
                                <?php elseif ($source === 'b2b'): ?>
                                    <?php if (!empty($existing_b2b_app)): ?>
                                        <span class="px-3.5 py-2 bg-blue-50 text-blue-700 text-xs font-semibold rounded-lg border border-blue-200 cursor-not-allowed flex items-center gap-1">
                                            <span class="material-symbols-outlined text-[14px]" aria-hidden="true">check_circle</span> Đã ứng tuyển B2B
                                        </span>
                                    <?php else: ?>
                                        <button type="button" onclick="openB2BApplyModal(<?= (int)$t['id'] ?>, <?= htmlE(json_encode($t['title'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>)" class="px-4 py-2.5 min-h-[44px] bg-blue-700 hover:bg-blue-600 text-white text-xs font-semibold rounded-lg shadow-sm transition-colors flex items-center gap-1.5 cursor-pointer border-0">
                                            Ứng tuyển <span class="material-symbols-outlined text-[16px]" aria-hidden="true">how_to_reg</span>
                                        </button>
                                    <?php endif; ?>
                                <?php elseif ($has_active): ?>
                                    <span class="px-3.5 py-2 bg-slate-100 text-slate-400 text-xs font-semibold rounded-lg border border-slate-200 cursor-not-allowed flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[14px]" aria-hidden="true">lock</span> Đã đăng ký
                                    </span>
                                <?php else: ?>
                                    <form action="my-registration.php" method="POST">
                                        <?= CsrfManager::getFieldHtml() ?>
                                        <input type="hidden" name="topic_id" value="<?= htmlE($t['id']) ?>">
                                        <button type="submit" class="px-4 py-2.5 min-h-[44px] bg-blue-700 hover:bg-blue-600 text-white text-xs font-semibold rounded-lg shadow-sm transition-colors flex items-center gap-1.5 cursor-pointer border-0">
                                            Đăng ký <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_forward</span>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="flex items-center justify-center gap-2 mb-12">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?= (int)($page - 1) ?>&q=<?= htmlE(urlencode($search)) ?>&type=<?= htmlE($filter_type) ?>&source=<?= htmlE($source) ?>" class="w-10 h-10 rounded-lg flex items-center justify-center border border-slate-200 dark:border-slate-700 text-slate-500 hover:bg-slate-100 transition-colors">
                            <span class="material-symbols-outlined" aria-hidden="true">chevron_left</span>
                        </a>
                    <?php endif; ?>

                    <?php
                    $start = max(1, $page - 2);
                    $end = min($total_pages, $page + 2);
                    for ($i = $start; $i <= $end; $i++):
                    ?>
                        <a href="?page=<?= (int)$i ?>&q=<?= htmlE(urlencode($search)) ?>&type=<?= htmlE($filter_type) ?>&source=<?= htmlE($source) ?>" class="w-10 h-10 rounded-lg flex items-center justify-center border font-semibold text-xs tabular-nums transition-colors no-underline <?= $i == $page ? 'bg-blue-700 text-white border-blue-700 shadow-sm' : 'border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100' ?>">
                            <?= (int)$i ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?= (int)($page + 1) ?>&q=<?= htmlE(urlencode($search)) ?>&type=<?= htmlE($filter_type) ?>&source=<?= htmlE($source) ?>" class="w-10 h-10 rounded-lg flex items-center justify-center border border-slate-200 dark:border-slate-700 text-slate-500 hover:bg-slate-100 transition-colors">
                            <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </main>

    <!-- AI MatchMaker Modal -->
    <div id="aiSuggestModal" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[100] flex items-center justify-center p-4">
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm w-full max-w-3xl overflow-hidden flex flex-col max-h-[90vh] transition-transform scale-95 opacity-0" id="aiModalContent" style="transition: all 0.2s cubic-bezier(0.22, 1, 0.36, 1);">
            
            <!-- Modal Header -->
            <div class="px-6 py-5 border-b border-slate-100 dark:border-slate-800 flex justify-between items-center bg-slate-50 dark:bg-slate-800/60">
                <div class="flex items-center gap-3.5">
                    <div class="w-10 h-10 rounded-lg bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-400 flex items-center justify-center">
                        <span class="material-symbols-outlined text-[22px]" aria-hidden="true">psychology</span>
                    </div>
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900 dark:text-white m-0">AI MatchMaker</h2>
                        <p class="text-xs font-normal text-slate-500 dark:text-slate-400 mt-0.5 m-0">Phân tích đối chiếu bằng thuật toán Vector Similarity</p>
                    </div>
                </div>
                <button type="button" onclick="closeAISuggestModal()" aria-label="Đóng hộp thoại AI MatchMaker" class="w-11 h-11 min-w-[44px] min-h-[44px] rounded-lg text-slate-400 hover:text-slate-800 dark:hover:text-white hover:bg-slate-200 dark:hover:bg-slate-700 transition-colors flex items-center justify-center cursor-pointer border-0 bg-transparent">
                    <span class="material-symbols-outlined" aria-hidden="true">close</span>
                </button>
            </div>

            <!-- Modal Body -->
            <div id="ai-content" class="p-6 overflow-y-auto custom-scrollbar flex-grow bg-slate-50 dark:bg-slate-950/40">
                
                <!-- Loading State (Spinner) -->
                <div id="ai-loading" class="py-14 flex flex-col items-center justify-center text-center">
                    <div class="relative w-14 h-14 mb-5">
                        <div class="absolute inset-0 border-4 border-blue-100 rounded-full"></div>
                        <div class="absolute inset-0 border-4 border-blue-600 border-t-transparent rounded-full animate-spin"></div>
                    </div>
                    <h3 class="font-semibold text-lg text-slate-800 dark:text-white mb-1.5">Đang xử lý dữ liệu...</h3>
                    <p class="text-sm font-normal text-slate-500 dark:text-slate-400 max-w-xs">Hệ thống đang đọc hồ sơ kỹ năng của bạn và đối chiếu các đề tài tham khảo.</p>
                </div>

                <!-- Results Container -->
                <div id="ai-results" class="hidden space-y-4">
                    <!-- Javascript will inject cards here -->
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="px-6 py-4 border-t border-slate-100 dark:border-slate-800 bg-white dark:bg-slate-900 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-slate-300 dark:bg-slate-600"></span>
                    <span id="ai-runtime-status" role="status" aria-live="polite" class="text-xs font-medium text-slate-500 dark:text-slate-400">Chế độ chưa được xác minh</span>
                </div>
                <button type="button" onclick="closeAISuggestModal()" class="px-5 py-2.5 min-h-[44px] bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-700 font-semibold text-xs rounded-lg transition-colors cursor-pointer border-0">Đóng</button>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script>
        // AI Modal Logic
        const modal = document.getElementById('aiSuggestModal');
        const modalContent = document.getElementById('aiModalContent');
        const loading = document.getElementById('ai-loading');
        const results = document.getElementById('ai-results');

        function updateAiRuntimeStatus(provenance, failed = false) {
            const labels = {LEXICAL: 'Tìm kiếm từ khóa BM25', SEMANTIC: 'Tìm kiếm ngữ nghĩa Gemini', HYBRID: 'Kết hợp BM25 + Gemini', UNAVAILABLE: 'Gợi ý hiện chưa khả dụng'};
            const mode = String(provenance?.actual_mode || '').toUpperCase();
            document.getElementById('ai-runtime-status').textContent = failed ? labels.UNAVAILABLE : ((labels[mode] || 'Chế độ chưa được xác minh') + (provenance?.fallback_reason ? ' — chế độ dự phòng' : ''));
        }

        function openAISuggestModal() {
            modal.classList.remove('hidden');
            setTimeout(() => {
                modalContent.classList.remove('scale-95', 'opacity-0');
                modalContent.classList.add('scale-100', 'opacity-100');
            }, 10);
            
            loading.classList.remove('hidden');
            document.getElementById('ai-runtime-status').textContent = 'Đang kiểm tra chế độ…';
            results.classList.add('hidden');
            document.body.style.overflow = 'hidden';

            fetch('../api/ai_suggest.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': <?= json_encode(CsrfManager::generateToken()) ?>
                },
                body: JSON.stringify({ limit: 5 })
            })
            .then(res => res.json())
            .then(data => {
                updateAiRuntimeStatus(data.provenance);
                if (data.status === 'success') {
                    renderAIResults(data.data);
                    if (data.provenance?.fallback_reason) { results.insertAdjacentHTML('afterbegin','<p class="p-3 text-amber-700">Gemini chưa khả dụng; đang dùng tìm kiếm từ khóa BM25.</p>'); }
                } else {
                    throw new Error(data.message || 'Lỗi xử lý AI.');
                }
            })
            .catch(err => {
                updateAiRuntimeStatus(null, true);
                results.innerHTML = `<div class="p-4 bg-rose-50 text-rose-700 rounded-xl text-sm font-medium text-center border border-rose-200">${escHtml(err.message || 'Lỗi kết nối hệ thống AI.')}</div>`;
                results.classList.remove('hidden');
            })
            .finally(() => {
                loading.classList.add('hidden');
            });
        }

        function closeAISuggestModal() {
            modalContent.classList.remove('scale-100', 'opacity-100');
            modalContent.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                modal.classList.add('hidden');
                document.body.style.overflow = 'auto';
            }, 200);
        }

        function renderAIResults(items) {
            results.innerHTML = '';
            
            if (!items || items.length === 0) {
                results.innerHTML = '<div class="text-center py-12 text-slate-500 font-medium text-sm">Chưa tìm thấy đề tài phù hợp với truy vấn hiện tại.</div>';
            } else {
                items.forEach((item, index) => {
                    const score = item.score;
                    let strokeClass = 'text-slate-500';
                    let badgeToneClass = 'text-slate-700 bg-slate-100 border border-slate-200 dark:text-slate-300 dark:bg-slate-800 dark:border-slate-700';
                    let borderClass = 'border-slate-200 dark:border-slate-800';
                    
                    if (score >= 0.9) {
                        strokeClass = 'text-emerald-600';
                        badgeToneClass = 'text-emerald-700 bg-emerald-50 border border-emerald-200 dark:text-emerald-300 dark:bg-emerald-950/50 dark:border-emerald-800';
                        borderClass = 'border-emerald-200 bg-emerald-50/40 dark:border-emerald-800 dark:bg-emerald-950/20';
                    } else if (score >= 0.75) {
                        strokeClass = 'text-blue-600';
                        badgeToneClass = 'text-blue-700 bg-blue-50 border border-blue-200 dark:text-blue-300 dark:bg-blue-950/50 dark:border-blue-800';
                        borderClass = 'border-blue-200 bg-blue-50/40 dark:border-blue-800 dark:bg-blue-950/20';
                    }

                    const tagsHtml = (item.tags || []).map(tag => 
                        `<span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-xs font-medium">${escHtml(tag)}</span>`
                    ).join('');

                    const card = `
                        <div class="bg-white dark:bg-slate-900 border p-5 rounded-xl shadow-sm flex flex-col md:flex-row items-start gap-5 ${borderClass}">
                            <div class="relative shrink-0">
                                <svg class="w-16 h-16 transform -rotate-90" aria-hidden="true">
                                    <circle cx="32" cy="32" r="28" stroke-width="4" fill="transparent" class="st-donut-track" />
                                    <circle cx="32" cy="32" r="28" stroke="currentColor" stroke-width="4" fill="transparent" 
                                        stroke-dasharray="${Math.max(0,Math.min(1,score)) * 175} 175"
                                        class="${strokeClass} transition-colors" />
                                </svg>
                                <div class="absolute inset-0 flex flex-col items-center justify-center">
                                    <span class="text-xs font-mono font-semibold text-slate-800 dark:text-slate-100 tabular-nums">${escHtml(Number(score).toFixed(3))}</span>
                                    <span class="text-[10px] font-medium text-slate-500 dark:text-slate-400">Điểm liên quan</span>
                                </div>
                            </div>

                            <div class="flex-grow min-w-0">
                                <div class="flex flex-wrap items-center gap-2 mb-2">
                                    ${tagsHtml}
                                    <span class="text-xs font-medium ${badgeToneClass} px-2 py-0.5 rounded-md">Phù hợp cao</span>
                                </div>
                                <h5 class="text-base font-semibold text-slate-900 dark:text-white mb-2 leading-snug">${escHtml(item.title)}</h5>
                                
                                <div class="p-3 bg-slate-50 dark:bg-slate-800/60 rounded-lg border border-slate-200 dark:border-slate-700 mb-4">
                                    <p class="text-xs font-normal text-slate-600 dark:text-slate-300 flex items-center gap-2 m-0">
                                        <span class="material-symbols-outlined text-[14px] text-blue-600 dark:text-blue-400" aria-hidden="true">lightbulb</span>
                                         ${escHtml(item.reason)}
                                    </p>
                                </div>

                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                    <div class="flex items-center gap-4">
                                        <p class="text-xs font-medium text-slate-500 flex items-center gap-1.5 m-0">
                                            <span class="material-symbols-outlined text-[16px]">person</span> ${escHtml(item.lecturer)}
                                        </p>
                                        <p class="text-xs font-medium text-slate-500 flex items-center gap-1.5 m-0">
                                            <span class="material-symbols-outlined text-[16px]">${item.type === 'thesis' ? 'history_edu' : 'corporate_fare'}</span> 
                                            ${item.type === 'thesis' ? 'Đồ án' : 'Thực tập'}
                                        </p>
                                    </div>
                                    <form action="my-registration.php" method="POST">
                                    <?= CsrfManager::getFieldHtml() ?>
                                        <input type="hidden" name="topic_id" value="${escHtml(String(item.id))}">
                                        <button type="submit" ${item.is_actionable === false ? 'disabled aria-disabled="true"' : ''} class="px-4 py-2 min-h-[44px] bg-blue-700 hover:bg-blue-600 text-white rounded-lg text-xs font-semibold transition-colors flex items-center gap-2 cursor-pointer border-0">
                                            Đăng ký ngay <span class="material-symbols-outlined text-[16px]">rocket_launch</span>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    `;
                    results.innerHTML += card;
                });
            }
            results.classList.remove('hidden');
        }
    </script>

    <!-- Exception Request Modal -->
    <?php if ($is_eligible == 0 && empty($is_graduated)): ?>
    <div id="exceptionRequestModal" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[110] flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="excModalTitle">
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm w-full max-w-xl overflow-hidden flex flex-col">
            <div class="px-6 py-5 border-b border-slate-100 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/60 flex justify-between items-center">
                <div>
                    <h2 id="excModalTitle" class="text-lg font-semibold text-slate-900 dark:text-white m-0">Nộp đơn xin đặc cách làm đồ án</h2>
                    <p class="text-xs font-normal text-slate-500 dark:text-slate-400 mt-0.5 m-0">Kèm minh chứng học vụ gửi Lãnh đạo Khoa</p>
                </div>
                <button type="button" onclick="document.getElementById('exceptionRequestModal').classList.add('hidden')" aria-label="Đóng hộp thoại xin đặc cách" class="w-11 h-11 min-w-[44px] min-h-[44px] flex items-center justify-center rounded-lg text-slate-400 hover:text-slate-800 dark:hover:text-white hover:bg-slate-200 dark:hover:bg-slate-700 transition-colors cursor-pointer bg-transparent border-0">
                    <span class="material-symbols-outlined" aria-hidden="true">close</span>
                </button>
            </div>
            <form method="POST" enctype="multipart/form-data" class="p-6 space-y-5">
                <?= CsrfManager::getFieldHtml() ?>
                <input type="hidden" name="submit_exception" value="1">
                <div>
                    <label for="exc_reason" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">Lý do xin đặc cách / cứu xét (*)</label>
                    <textarea id="exc_reason" name="reason" rows="4" required maxlength="2000" placeholder="Trình bày cụ thể lý do và cam kết hoàn thành đồ án..." class="st-stu-control"></textarea>
                </div>
                <div>
                    <label for="exc_proof_file" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">Tệp minh chứng PDF / Hình ảnh (*)</label>
                    <input id="exc_proof_file" type="file" name="proof_file" accept=".pdf,.png,.jpg,.jpeg" required class="st-stu-control text-xs font-medium">
                </div>
                <div class="flex gap-3 pt-2">
                    <button type="button" onclick="document.getElementById('exceptionRequestModal').classList.add('hidden')" class="flex-1 min-h-[44px] py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 font-semibold text-xs cursor-pointer bg-white dark:bg-slate-800">Hủy</button>
                    <button type="submit" class="flex-[2] min-h-[44px] py-2.5 rounded-lg bg-blue-700 hover:bg-blue-600 text-white font-semibold text-xs shadow-sm cursor-pointer border-0">Gửi đơn đặc cách</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- B2B Apply Modal -->
    <div id="b2bApplyModal" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[110] flex items-center justify-center p-4">
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm w-full max-w-xl overflow-hidden flex flex-col">
            <div class="px-6 py-5 border-b border-slate-100 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/60 flex justify-between items-center">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900 dark:text-white m-0">Ứng tuyển B2B</h2>
                    <p class="text-xs font-normal text-slate-500 dark:text-slate-400 mt-0.5 m-0">Xác nhận liên kết hồ sơ thực tập học thuật đã duyệt</p>
                </div>
                <button type="button" onclick="closeB2BApplyModal()" aria-label="Đóng hộp thoại ứng tuyển B2B" class="w-11 h-11 min-w-[44px] min-h-[44px] flex items-center justify-center rounded-lg text-slate-400 hover:text-slate-800 dark:hover:text-white hover:bg-slate-200 dark:hover:bg-slate-700 transition-colors cursor-pointer bg-transparent border-0"><span class="material-symbols-outlined" aria-hidden="true">close</span></button>
            </div>
            <form id="b2bApplyForm" class="p-6 space-y-5">
                <input type="hidden" name="topic_id" id="modal_topic_id">
                <input type="hidden" name="registration_id" id="modal_b2b_registration_id" value="<?= (int)($approved_internship_reg['id'] ?? 0) ?>">
                
                <div class="p-4 bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800 rounded-xl">
                    <p class="text-xs font-medium text-blue-700 dark:text-blue-300 mb-1">Đề tài đã chọn</p>
                    <p id="modal_topic_title" class="font-semibold text-slate-900 dark:text-slate-100 text-sm leading-tight m-0"></p>
                </div>

                <?php if (!empty($approved_internship_reg)): ?>
                <div class="p-4 bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 rounded-xl flex items-center justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold text-emerald-700 dark:text-emerald-400 font-mono tabular-nums m-0">Hồ sơ thực tập học thuật liên kết (#<?= (int)$approved_internship_reg['id'] ?>)</p>
                        <p class="text-xs font-medium text-slate-800 dark:text-slate-100 mt-0.5 m-0"><?= htmlE($approved_internship_reg['title']) ?> — GVHD: <?= htmlE($approved_internship_reg['lecturer_name']) ?></p>
                    </div>
                    <span class="material-symbols-outlined text-emerald-600 dark:text-emerald-400" aria-hidden="true">verified</span>
                </div>
                <?php else: ?>
                <div class="p-4 bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800 rounded-xl text-xs font-medium text-amber-800 dark:text-amber-300">
                    Lưu ý: Bạn cần có hồ sơ Thực tập học thuật đã được GVHD phê duyệt trước khi gửi đơn ứng tuyển B2B.
                </div>
                <?php endif; ?>

                <button type="submit" <?= empty($approved_internship_reg) ? 'disabled' : '' ?> class="w-full min-h-[44px] py-2.5 bg-blue-700 hover:bg-blue-600 disabled:opacity-50 disabled:cursor-not-allowed text-white rounded-lg font-semibold text-xs transition-colors shadow-sm cursor-pointer border-0">Xác nhận ứng tuyển</button>
            </form>
        </div>
    </div>

    <script>
        const b2bModal = document.getElementById('b2bApplyModal');
        function openB2BApplyModal(topicId, topicTitle) {
            document.getElementById('modal_topic_id').value = topicId;
            document.getElementById('modal_topic_title').innerText = topicTitle;
            b2bModal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }
        function closeB2BApplyModal() {
            b2bModal.classList.add('hidden');
            document.body.style.overflow = 'auto';
        }
        document.getElementById('b2bApplyForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const formData = new FormData(this);
                formData.append('csrf_token', <?= json_encode(CsrfManager::generateToken()) ?>);
            try {
                const response = await fetch('../api/student/apply_b2b.php', { method: 'POST', body: formData });
                const result = await response.json();
                if (result.success) {
                    Swal.fire('Thành công!', result.message, 'success').then(() => { window.location.href = 'my-registration.php'; });
                } else { Swal.fire('Lỗi!', result.message, 'error'); }
            } catch (error) { Swal.fire('Lỗi!', 'Lỗi kết nối hệ thống.', 'error'); }
        });
    </script>
    <script src="<?= BASE_URL ?>/assets/vendor/sweetalert2/sweetalert2.all.min.js"></script>
    <script>
        // Đóng khi click ra ngoài
        window.onclick = function(event) {
            if (event.target == modal) closeAISuggestModal();
            if (event.target == b2bModal) closeB2BApplyModal();
        }

        function escHtml(s) {
            if (!s) return '';
            return s.toString().replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
        }
    </script>
    <?php include '../includes/student_footer.php'; ?>
</body>
</html>
