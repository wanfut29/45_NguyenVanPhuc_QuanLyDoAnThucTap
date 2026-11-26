<?php

declare(strict_types=1);

require_once '../includes/auth.php';
require_once '../config/db.php';

use SmartThesis\Modules\Academic\Presentation\AcademicBridge;
use SmartThesis\Modules\Evaluation\Domain\CourseProjectGradingPolicy;
use SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge;
use SmartThesis\Modules\Registration\Presentation\RegistrationBridge;
use SmartThesis\Modules\Submission\Presentation\SubmissionBridge;
use SmartThesis\Modules\Topics\Presentation\TopicBridge;
use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

checkRole('lecturer');

$lid = (int)currentUser();
$activeRole = (string)(currentRole() ?? 'lecturer');

$sections = AcademicBridge::listCourseSections(null, $lid);
$sectionMap = [];
foreach ($sections as $sec) {
    $sectionMap[(int)$sec['id']] = $sec;
}

$requestedSectionId = (int)($_POST['section_id'] ?? ($_GET['section_id'] ?? 0));

// ─────────────────────────────────────────────────────────────────────────────
// POST HANDLERS (Auth -> CSRF -> IDOR / Section Ownership -> Bridge Mutation)
// ─────────────────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $redirectSec = isset($sectionMap[$requestedSectionId]) ? '?section_id=' . $requestedSectionId : '';

    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        setFlash('danger', 'Lỗi bảo mật: Token CSRF không hợp lệ hoặc đã hết hạn.');
        redirect('course_sections.php' . $redirectSec);
    }

    // Action 1: Thêm đề tài đồ án học phần gắn với lớp học phần
    if (isset($_POST['add_section_topic'])) {
        if ($requestedSectionId <= 0 || !isset($sectionMap[$requestedSectionId])) {
            setFlash('danger', 'Lớp học phần không tồn tại hoặc bạn không có quyền truy cập.');
            redirect('course_sections.php');
        }

        $secCtx = AcademicBridge::getSectionContext($requestedSectionId);
        if (!$secCtx || (int)($secCtx['lecturer_id'] ?? 0) !== $lid) {
            setFlash('danger', 'Chỉ giảng viên hướng dẫn phụ trách lớp học phần mới được thêm đề tài.');
            redirect('course_sections.php?section_id=' . $requestedSectionId . '&tab=topics');
        }

        $title = trim((string)($_POST['title'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $maxSlots = max(1, min(50, (int)($_POST['max_slots'] ?? 4)));

        if ($title === '' || $description === '') {
            setFlash('danger', 'Vui lòng nhập đầy đủ tên đề tài và mô tả yêu cầu đồ án học phần.');
            redirect('course_sections.php?section_id=' . $requestedSectionId . '&tab=topics');
        }

        $createRes = TopicBridge::createTopic([
            'title' => $title,
            'description' => $description,
            'max_slots' => $maxSlots,
            'type' => 'course_project',
            'course_id' => (int)$secCtx['course_id'],
            'section_id' => $requestedSectionId,
            'check_duplicate' => false,
        ], $lid);

        if ($createRes->isSuccess()) {
            $newTopicId = (int)($createRes->getData()['id'] ?? 0);
            $roundId = (int)($secCtx['round_id'] ?? 0);
            if ($newTopicId > 0 && $roundId > 0) {
                execute(
                    "INSERT IGNORE INTO topic_offerings (topic_id, round_id) VALUES (?, ?)",
                    [$newTopicId, $roundId]
                );
            }
            setFlash('success', 'Đã thêm đề tài đồ án học phần cho lớp ' . (string)$secCtx['section_code'] . '.');
        } else {
            setFlash('danger', $createRes->getErrorMessage() ?: 'Không thể thêm đề tài cho lớp học phần.');
        }

        redirect('course_sections.php?section_id=' . $requestedSectionId . '&tab=topics');
    }

    // Action 2: Duyệt / Từ chối đăng ký nhóm hoặc sinh viên trong lớp học phần
    if (isset($_POST['reg_action'], $_POST['reg_id'])) {
        $regId = (int)$_POST['reg_id'];
        $regAction = trim((string)$_POST['reg_action']);
        $rejectReason = trim((string)($_POST['reject_reason'] ?? ''));

        $regRow = fetchOne(
            "SELECT r.id, r.lecturer_id, r.section_id, r.status, t.type AS topic_type
             FROM registrations r
             JOIN topics t ON r.topic_id = t.id
             WHERE r.id = ?",
            [$regId]
        );

        if (
            !$regRow
            || ($regRow['topic_type'] ?? '') !== 'course_project'
            || empty($regRow['section_id'])
            || (int)$regRow['lecturer_id'] !== $lid
        ) {
            setFlash('danger', 'Hồ sơ đăng ký không hợp lệ hoặc không thuộc quyền duyệt của bạn.');
            redirect('course_sections.php' . $redirectSec);
        }

        $targetSecId = (int)$regRow['section_id'];

        if ($regAction === 'approve') {
            $res = RegistrationBridge::approveRegistration($regId, $lid);
            if ($res->isSuccess()) {
                $resData = $res->getData() ?? [];
                $memberIds = array_merge([$regId], (array)($resData['approved_member_ids'] ?? []));
                $uniqueIds = array_values(array_unique(array_filter(array_map('intval', $memberIds), static fn (int $id): bool => $id > 0)));
                foreach ($uniqueIds as $approvedRegId) {
                    SubmissionBridge::initializeWeeklyReports($approvedRegId, $lid);
                }
                setFlash('success', 'Đã phê duyệt đăng ký và đồng bộ thành viên nhóm đồ án học phần.');
            } else {
                setFlash('danger', $res->getErrorMessage() ?: 'Không thể phê duyệt đăng ký.');
            }
        } elseif ($regAction === 'reject') {
            if ($rejectReason === '') {
                $rejectReason = 'Giảng viên từ chối hồ sơ đăng ký đồ án học phần.';
            }
            $res = RegistrationBridge::rejectRegistration($regId, $lid, $rejectReason);
            if ($res->isSuccess()) {
                setFlash('success', 'Đã từ chối đăng ký đồ án học phần.');
            } else {
                setFlash('danger', $res->getErrorMessage() ?: 'Không thể từ chối đăng ký.');
            }
        }

        redirect('course_sections.php?section_id=' . $targetSecId . '&tab=groups');
    }

    redirect('course_sections.php' . $redirectSec);
}

// ─────────────────────────────────────────────────────────────────────────────
// GET DATA LOADING
// ─────────────────────────────────────────────────────────────────────────────
$activeSectionId = isset($sectionMap[$requestedSectionId])
    ? $requestedSectionId
    : (!empty($sections) ? (int)$sections[0]['id'] : 0);

$activeSection = $activeSectionId > 0 ? ($sectionMap[$activeSectionId] ?? null) : null;

$allowedTabs = ['topics', 'groups', 'progress', 'grading'];
$requestedTab = trim((string)($_GET['tab'] ?? ''));
$isExaminerOnlyActive = $activeSection
    && (int)$activeSection['lecturer_id'] !== $lid
    && (int)($activeSection['examiner_id'] ?? 0) === $lid;

$activeTab = in_array($requestedTab, $allowedTabs, true)
    ? $requestedTab
    : ($isExaminerOnlyActive ? 'grading' : 'topics');

$sectionTopics = [];
$sectionGroups = [];
$pendingRegs = [];
$progressRows = [];
$gradingGroups = [];
$gradingPerms = [];

if ($activeSection) {
    $secId = (int)$activeSection['id'];

    $sectionTopics = fetchAll(
        "SELECT t.id, t.title, t.description, t.max_slots, t.source, t.status, t.approval_status,
                t.lecturer_id, t.created_at,
                (SELECT COUNT(*) FROM registrations r WHERE r.topic_id = t.id AND r.status IN ('approved','in_progress','completed')) AS approved_slots,
                (SELECT COUNT(*) FROM registrations r WHERE r.topic_id = t.id AND r.status = 'pending') AS pending_slots
         FROM topics t
         WHERE t.section_id = ? AND t.type = 'course_project' AND t.deleted_at IS NULL
         ORDER BY t.id DESC",
        [$secId]
    );

    $sectionGroups = RegistrationBridge::listSectionGroups($secId);

    $pendingRegs = fetchAll(
        "SELECT r.id, r.student_id, r.topic_id, r.group_id, r.parent_registration_id, r.registration_date,
                u.full_name, u.username AS student_code, u.class_name, u.gpa,
                t.title AS topic_title,
                pg.group_code, pg.group_name,
                pt.title AS parent_topic_title
         FROM registrations r
         JOIN users u ON r.student_id = u.id
         JOIN topics t ON r.topic_id = t.id
         LEFT JOIN project_groups pg ON r.group_id = pg.id
         LEFT JOIN registrations pr ON r.parent_registration_id = pr.id
         LEFT JOIN topics pt ON pr.topic_id = pt.id
         WHERE r.section_id = ? AND r.lecturer_id = ? AND r.status = 'pending' AND t.type = 'course_project'
         ORDER BY r.registration_date ASC",
        [$secId, $lid]
    );

    $progressRows = fetchAll(
        "SELECT r.id AS registration_id, r.student_id, r.status AS reg_status, r.grading_status,
                r.outline_status, r.final_submission_status,
                r.parent_registration_id, r.group_id,
                u.full_name AS student_name, u.username AS student_code, u.class_name,
                t.title AS topic_title,
                pg.group_code, pg.group_name,
                pgm.role AS group_role,
                pt.title AS parent_topic_title,
                g.final_score,
                COUNT(wr.id) AS total_reports,
                SUM(CASE WHEN wr.status IN ('submitted','approved','revision_required') THEN 1 ELSE 0 END) AS submitted_reports,
                SUM(CASE WHEN wr.status = 'approved' THEN 1 ELSE 0 END) AS approved_reports
         FROM registrations r
         JOIN users u ON r.student_id = u.id
         JOIN topics t ON r.topic_id = t.id
         LEFT JOIN project_groups pg ON r.group_id = pg.id
         LEFT JOIN project_group_members pgm ON pgm.group_id = r.group_id AND pgm.student_id = r.student_id AND pgm.status = 'active'
         LEFT JOIN registrations pr ON r.parent_registration_id = pr.id
         LEFT JOIN topics pt ON pr.topic_id = pt.id
         LEFT JOIN grades g ON g.registration_id = r.id
         LEFT JOIN weekly_reports wr ON wr.registration_id = r.id
         WHERE r.section_id = ? AND r.status IN ('approved','in_progress','completed') AND t.type = 'course_project'
         GROUP BY r.id, r.student_id, r.status, r.grading_status, r.outline_status, r.final_submission_status,
                  r.parent_registration_id, r.group_id, u.full_name, u.username,
                  u.class_name, t.title, pg.group_code, pg.group_name, pgm.role, pt.title, g.final_score
         ORDER BY COALESCE(pg.group_code, 'ZZZ') ASC, (CASE WHEN pgm.role = 'leader' THEN 0 ELSE 1 END) ASC, u.username ASC",
        [$secId]
    );

    $rosterRes = EvaluationBridge::getCourseSectionGradingRoster($secId, $lid, [$activeRole]);
    if ($rosterRes->isSuccess()) {
        $rosterData = $rosterRes->getData() ?? [];
        $gradingGroups = (array)($rosterData['groups'] ?? []);
        $gradingPerms = (array)($rosterData['permissions'] ?? []);
    }
}

$finalizedCount = 0;
foreach ($progressRows as $prRow) {
    if (($prRow['grading_status'] ?? '') === 'finalized' || ($prRow['reg_status'] ?? '') === 'completed') {
        $finalizedCount++;
    }
}

$csrfToken = CsrfManager::generateToken();
$jsConfig = [
    'csrfToken' => $csrfToken,
    'activeSectionId' => $activeSectionId,
    'gradingMode' => (string)($activeSection['grading_mode'] ?? CourseProjectGradingPolicy::MODE_SUPERVISOR_ONLY),
    'supervisorWeight' => (float)($activeSection['supervisor_weight'] ?? 1.00),
    'examinerWeight' => (float)($activeSection['examiner_weight'] ?? 0.00),
];

$page_title = 'Lớp Đồ án Học phần';
include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="p-4 sm:p-6 md:p-8 max-w-7xl mx-auto">
    <!-- Top Section Switcher -->
    <header class="mb-6 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 shadow-sm space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs font-medium text-blue-700 dark:text-blue-400 mb-1">Không gian học phần tín chỉ</p>
                <h1 class="text-2xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Quản lý lớp đồ án học phần</h1>
            </div>
            <?php if (!empty($sections)): ?>
                <span class="inline-flex items-center gap-1.5 self-start sm:self-auto px-3 py-1 rounded-md bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-700 dark:text-slate-200 whitespace-nowrap shrink-0 tabular-nums">
                    <span class="material-symbols-outlined text-[16px] text-blue-700 dark:text-blue-400" aria-hidden="true">layers</span>
                    <span><?= count($sections) ?> lớp được phân công</span>
                </span>
            <?php endif; ?>
        </div>

        <?php if (!empty($sections)): ?>
        <nav id="lecturerSectionSwitcher" aria-label="Chuyển đổi lớp học phần" class="flex flex-wrap items-center gap-2 pt-3 border-t border-slate-200 dark:border-slate-800">
            <?php foreach ($sections as $sec): ?>
                <?php
                $secIdItem = (int)$sec['id'];
                $isActive = ($secIdItem === $activeSectionId);
                $isSecExamOnly = ((int)$sec['lecturer_id'] !== $lid && (int)($sec['examiner_id'] ?? 0) === $lid);
                ?>
                <a href="course_sections.php?section_id=<?= (int)$secIdItem ?>&tab=<?= htmlE($activeTab) ?>"
                   class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-xs font-medium transition-colors border no-underline max-w-full <?= $isActive ? 'bg-blue-700 text-white border-blue-700 shadow-sm' : 'bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700 hover:border-slate-300 hover:bg-white dark:hover:bg-slate-700' ?>">
                    <span class="truncate font-mono"><?= htmlE((string)$sec['course_code']) ?> · <?= htmlE((string)$sec['section_code']) ?></span>
                    <span class="shrink-0 text-[11px] px-1.5 py-0.5 rounded-md <?= $isActive ? 'bg-white/20 text-white' : ($isSecExamOnly ? 'bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400' : 'bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400') ?>">
                        <?= $isSecExamOnly ? 'Vấn đáp' : 'GVHD' ?>
                    </span>
                </a>
            <?php endforeach; ?>
        </nav>
        <?php endif; ?>
    </header>

    <?php if (empty($sections) || !$activeSection): ?>
        <div class="rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-10 text-center shadow-sm">
            <span class="material-symbols-outlined text-4xl text-slate-400 mb-3" aria-hidden="true">school</span>
            <h2 class="text-lg font-semibold text-slate-900 dark:text-white mb-2">Chưa có lớp đồ án học phần được phân công</h2>
            <p class="text-sm text-slate-500 dark:text-slate-400 max-w-xl mx-auto">Khi Phòng Đào tạo hoặc Ban Chủ nhiệm phân công bạn làm giảng viên hướng dẫn hoặc giảng viên vấn đáp lớp học phần, lớp sẽ hiển thị tại đây.</p>
        </div>
    <?php else: ?>
        <?php
        $mode = (string)($activeSection['grading_mode'] ?? CourseProjectGradingPolicy::MODE_SUPERVISOR_ONLY);
        $supW = (int)round(((float)($activeSection['supervisor_weight'] ?? 1.0)) * 100);
        $examW = (int)round(((float)($activeSection['examiner_weight'] ?? 0.0)) * 100);
        ?>

        <!-- Institutional Section Summary Card -->
        <div class="rounded-xl bg-slate-900 text-white p-6 mb-6 shadow-sm border border-slate-800">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
                <div class="lg:col-span-7 space-y-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-md text-xs font-mono font-medium bg-white/10 text-blue-400 border border-white/10">
                            <?= htmlE((string)$activeSection['course_code']) ?> · <?= htmlE((string)$activeSection['section_code']) ?>
                        </span>
                        <span class="px-2.5 py-0.5 rounded-md text-xs font-medium bg-slate-800 text-slate-200 border border-slate-700">
                            <?= (int)($activeSection['credits'] ?? 0) ?> tín chỉ · <?= htmlE(trim(formatSemesterLabel((string)($activeSection['semester'] ?? ''), true) . ' · ' . (string)($activeSection['academic_year'] ?? ''), ' ·')) ?>
                        </span>
                        <span class="px-2.5 py-0.5 rounded-md text-xs font-medium <?= $mode === CourseProjectGradingPolicy::MODE_DUAL_EXAMINER ? 'bg-amber-500/20 text-amber-300 border border-amber-400/30' : 'bg-emerald-500/20 text-emerald-300 border border-emerald-400/30' ?>">
                            <?= $mode === CourseProjectGradingPolicy::MODE_DUAL_EXAMINER ? "2 GV chấm ({$supW}% HD + {$examW}% VĐ)" : '1 GVHD chấm (100%)' ?>
                        </span>
                    </div>

                    <h2 class="text-xl sm:text-2xl font-semibold tracking-tight text-white">
                        <?= htmlE((string)$activeSection['course_name']) ?>
                    </h2>

                    <div class="flex flex-wrap gap-6 text-xs text-slate-300">
                        <div>
                            <span class="text-slate-400 block text-xs font-normal">GV hướng dẫn</span>
                            <span class="font-medium text-white"><?= htmlE((string)($activeSection['lecturer_name'] ?? '—')) ?></span>
                        </div>
                        <?php if (!empty($activeSection['examiner_name'])): ?>
                        <div>
                            <span class="text-slate-400 block text-xs font-normal">GV vấn đáp</span>
                            <span class="font-medium text-amber-300"><?= htmlE((string)$activeSection['examiner_name']) ?></span>
                        </div>
                        <?php endif; ?>
                        <div>
                            <span class="text-slate-400 block text-xs font-normal">Cấu hình nhóm</span>
                            <span class="font-medium text-white tabular-nums"><?= (int)($activeSection['min_team_size'] ?? 1) ?>–<?= (int)($activeSection['max_team_size'] ?? 4) ?> sinh viên / nhóm</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-xs font-normal">Đề cương</span>
                            <span class="font-medium text-white"><?= !empty($activeSection['require_outline']) ? 'Bắt buộc nộp đề cương' : 'Không yêu cầu đề cương' ?></span>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-5 grid grid-cols-2 gap-3">
                    <div class="rounded-lg bg-white/5 border border-white/10 p-3.5">
                        <p class="text-xs font-medium text-slate-400">Sinh viên lớp</p>
                        <p class="text-2xl font-semibold text-white mt-1 tabular-nums"><?= count($progressRows) ?><span class="text-xs text-slate-400 font-normal"> / <?= (int)($activeSection['max_students'] ?? 0) ?></span></p>
                    </div>
                    <div class="rounded-lg bg-white/5 border border-white/10 p-3.5">
                        <p class="text-xs font-medium text-slate-400">Nhóm đồ án</p>
                        <p class="text-2xl font-semibold text-blue-400 mt-1 tabular-nums"><?= count($sectionGroups) ?><span class="text-xs text-slate-400 font-normal"> / <?= (int)($activeSection['max_groups'] ?? 0) ?></span></p>
                    </div>
                    <div class="rounded-lg bg-white/5 border border-white/10 p-3.5">
                        <p class="text-xs font-medium text-slate-400">Chờ duyệt đăng ký</p>
                        <p class="text-2xl font-semibold text-amber-300 mt-1 tabular-nums"><?= count($pendingRegs) ?></p>
                    </div>
                    <div class="rounded-lg bg-white/5 border border-white/10 p-3.5">
                        <p class="text-xs font-medium text-slate-400">Đã chốt điểm</p>
                        <p class="text-2xl font-semibold text-emerald-300 mt-1 tabular-nums"><?= (int)$finalizedCount ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sticky Zero-Reload Tab Toolbar -->
        <div class="sticky top-3 z-20 mb-6 p-1.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm flex flex-wrap items-center gap-1.5">
            <?php
            $tabsMeta = [
                'topics' => ['label' => 'Đề tài học phần', 'count' => count($sectionTopics)],
                'groups' => ['label' => 'Nhóm và chờ duyệt', 'count' => count($pendingRegs)],
                'progress' => ['label' => 'Tiến độ và sản phẩm', 'count' => count($progressRows)],
                'grading' => ['label' => 'Chấm điểm phân hóa', 'count' => count($gradingGroups)],
            ];
            foreach ($tabsMeta as $tabKey => $tabInfo):
                $isTabActive = ($activeTab === $tabKey);
            ?>
                <button type="button"
                        data-section-tab="<?= htmlE($tabKey) ?>"
                        class="section-tab-btn px-4 py-2 rounded-lg text-xs font-medium transition-colors flex items-center gap-2 <?= $isTabActive ? 'bg-slate-900 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' ?>">
                    <span><?= htmlE($tabInfo['label']) ?></span>
                    <span class="px-2 py-0.5 rounded-md text-xs tabular-nums bg-slate-200 text-slate-800">
                        <?= (int)$tabInfo['count'] ?>
                    </span>
                </button>
            <?php endforeach; ?>
        </div>

        <!-- TAB 1: TOPICS -->
        <section id="tab-panel-topics" class="section-tab-panel <?= $activeTab === 'topics' ? '' : 'hidden' ?> space-y-6">
            <?php if (!$isExaminerOnlyActive): ?>
                <div class="rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 shadow-sm">
                    <div class="flex items-center justify-between gap-4 mb-4">
                        <div>
                            <h3 class="text-base font-semibold text-slate-900 dark:text-white">Thêm đề tài cho lớp <?= htmlE((string)$activeSection['section_code']) ?></h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Đề tài được gắn cố định với mã học phần <?= htmlE((string)$activeSection['course_code']) ?> và mở cho sinh viên trong lớp đăng ký.</p>
                        </div>
                    </div>
                    <form method="POST" class="grid grid-cols-1 md:grid-cols-12 gap-4">
                        <?= CsrfManager::getFieldHtml() ?>
                        <input type="hidden" name="section_id" value="<?= (int)$activeSectionId ?>">
                        <input type="hidden" name="add_section_topic" value="1">
                        <div class="md:col-span-9">
                            <label for="add-section-topic-title" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Tên đề tài đồ án học phần</label>
                            <input id="add-section-topic-title" type="text" name="title" required maxlength="255" placeholder="VD: Xây dựng module quản lý đơn hàng RESTful API..."
                                   class="w-full px-3.5 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100 text-sm font-medium focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                        </div>
                        <div class="md:col-span-3">
                            <label for="add-section-topic-slots" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Số nhóm tối đa</label>
                            <input id="add-section-topic-slots" type="number" name="max_slots" min="1" max="50" value="4"
                                   class="w-full px-3.5 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100 text-sm font-mono font-medium tabular-nums focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                        </div>
                        <div class="md:col-span-12">
                            <label for="add-section-topic-description" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Mô tả phạm vi và chuẩn đầu ra sản phẩm</label>
                            <textarea id="add-section-topic-description" name="description" rows="2" required placeholder="Mô tả yêu cầu kỹ thuật, công nghệ gợi ý và sản phẩm bàn giao cuối học phần..."
                                      class="w-full px-3.5 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100 text-sm focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"></textarea>
                        </div>
                        <div class="md:col-span-12 flex justify-end">
                            <button type="submit" class="min-h-[2.5rem] w-full sm:w-auto py-2 px-5 rounded-lg bg-blue-700 hover:bg-blue-600 text-white text-xs font-medium shadow-sm transition-colors">
                                Tạo đề tài học phần
                            </button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <?php if (empty($sectionTopics)): ?>
                    <div class="md:col-span-2 rounded-xl bg-white dark:bg-slate-900 border border-dashed border-slate-300 dark:border-slate-700 p-10 text-center text-sm text-slate-500 dark:text-slate-400">
                        Chưa có đề tài nào được gắn với lớp học phần này.
                    </div>
                <?php else: ?>
                    <?php foreach ($sectionTopics as $tp): ?>
                        <div class="rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 shadow-sm flex flex-col justify-between gap-4">
                            <div>
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                                    <span class="px-2.5 py-0.5 rounded-md text-xs font-medium bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-slate-700">
                                        <?= ($tp['source'] ?? 'lecturer') === 'student' ? 'Sinh viên đề xuất' : 'Giảng viên đề xuất' ?>
                                    </span>
                                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400 tabular-nums">
                                        Đã duyệt: <?= (int)$tp['approved_slots'] ?> / <?= (int)$tp['max_slots'] ?> slot
                                        <?php if ((int)$tp['pending_slots'] > 0): ?>
                                            · <span class="text-amber-600 dark:text-amber-400"><?= (int)$tp['pending_slots'] ?> chờ</span>
                                        <?php endif; ?>
                                    </span>
                                </div>
                                <h4 class="text-base font-semibold text-slate-900 dark:text-white mb-1.5"><?= htmlE((string)$tp['title']) ?></h4>
                                <p class="text-xs text-slate-600 dark:text-slate-300 line-clamp-3"><?= htmlE((string)($tp['description'] ?? '')) ?></p>
                            </div>
                            <div class="flex items-center justify-between pt-3 border-t border-slate-200 dark:border-slate-800 text-xs font-medium text-slate-500 dark:text-slate-400">
                                <?php
                                $tpSt = (string)($tp['approval_status'] ?? 'approved');
                                $tpStVi = ['approved' => 'Đã duyệt', 'pending' => 'Chờ duyệt', 'rejected' => 'Từ chối'][$tpSt] ?? $tpSt;
                                ?>
                                <span>Trạng thái: <?= htmlE($tpStVi) ?></span>
                                <span class="font-mono tabular-nums">#<?= (int)$tp['id'] ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>

        <!-- TAB 2: GROUPS & PENDING REGISTRATIONS -->
        <section id="tab-panel-groups" class="section-tab-panel <?= $activeTab === 'groups' ? '' : 'hidden' ?> space-y-6">
            <div class="rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 shadow-sm">
                <h3 class="text-base font-semibold text-slate-900 dark:text-white mb-4 tabular-nums">Hồ sơ đăng ký chờ phê duyệt (<?= count($pendingRegs) ?>)</h3>
                <?php if (empty($pendingRegs)): ?>
                    <p class="text-sm text-slate-500 dark:text-slate-400">Không có hồ sơ chờ duyệt trong lớp học phần này.</p>
                <?php else: ?>
                    <div class="space-y-3">
                        <?php foreach ($pendingRegs as $pr): ?>
                            <div class="rounded-xl border border-slate-200 dark:border-slate-700 p-4 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 bg-slate-50 dark:bg-slate-800">
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-semibold text-sm text-slate-900 dark:text-white"><?= htmlE((string)$pr['full_name']) ?></span>
                                        <span class="text-xs font-mono text-slate-500 dark:text-slate-400"><?= htmlE((string)$pr['student_code']) ?></span>
                                        <?php if (!empty($pr['group_code'])): ?>
                                            <span class="px-2 py-0.5 rounded-md text-xs font-medium bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-slate-700">
                                                Nhóm <?= htmlE((string)$pr['group_code']) ?>
                                            </span>
                                        <?php endif; ?>
                                        <?php if (!empty($pr['parent_registration_id'])): ?>
                                            <span class="px-2 py-0.5 rounded-md text-xs font-medium bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200">
                                                Kế thừa từ #<?= (int)$pr['parent_registration_id'] ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <p class="text-xs font-medium text-slate-700 dark:text-slate-300">Đề tài: <?= htmlE((string)$pr['topic_title']) ?></p>
                                    <?php if (!empty($pr['parent_topic_title'])): ?>
                                        <p class="text-xs text-blue-700 dark:text-blue-400">Đề tài gốc: <?= htmlE((string)$pr['parent_topic_title']) ?></p>
                                    <?php endif; ?>
                                </div>
                                <?php if (!$isExaminerOnlyActive): ?>
                                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                                        <form method="POST" class="inline-flex">
                                            <?= CsrfManager::getFieldHtml() ?>
                                            <input type="hidden" name="section_id" value="<?= (int)$activeSectionId ?>">
                                            <input type="hidden" name="reg_id" value="<?= (int)$pr['id'] ?>">
                                            <input type="hidden" name="reg_action" value="approve">
                                            <button type="submit" class="min-h-[2.5rem] px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-medium transition-colors">
                                                Duyệt nhóm/SV
                                            </button>
                                        </form>
                                        <form method="POST" class="inline-flex items-center gap-2">
                                            <?= CsrfManager::getFieldHtml() ?>
                                            <input type="hidden" name="section_id" value="<?= (int)$activeSectionId ?>">
                                            <input type="hidden" name="reg_id" value="<?= (int)$pr['id'] ?>">
                                            <input type="hidden" name="reg_action" value="reject">
                                            <input type="text" name="reject_reason" aria-label="Lý do từ chối đăng ký của <?= htmlE((string)$pr['full_name']) ?>" placeholder="Lý do từ chối..." class="px-3 py-2 min-h-[2.5rem] rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs w-44">
                                            <button type="submit" class="min-h-[2.5rem] px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-medium transition-colors">
                                                Từ chối
                                            </button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <?php if (empty($sectionGroups)): ?>
                    <div class="md:col-span-2 rounded-xl bg-white dark:bg-slate-900 border border-dashed border-slate-300 dark:border-slate-700 p-10 text-center text-sm text-slate-500 dark:text-slate-400">
                        Chưa có nhóm đồ án nào được thành lập trong lớp học phần này.
                    </div>
                <?php else: ?>
                    <?php foreach ($sectionGroups as $grp): ?>
                        <div class="rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 shadow-sm space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="px-2.5 py-0.5 rounded-md text-xs font-mono font-medium bg-slate-900 dark:bg-slate-800 text-white shrink-0"><?= htmlE((string)$grp['group_code']) ?></span>
                                    <span class="font-semibold text-sm text-slate-900 dark:text-white truncate"><?= htmlE((string)($grp['group_name'] ?? 'Nhóm đồ án')) ?></span>
                                </div>
                                <span class="text-xs font-medium text-slate-500 dark:text-slate-400 tabular-nums shrink-0"><?= (int)($grp['member_count'] ?? 0) ?> / <?= (int)($grp['max_members'] ?? 0) ?> SV</span>
                            </div>
                            <p class="text-xs font-medium text-blue-700 dark:text-blue-400">
                                <?= !empty($grp['topic_title']) ? htmlE((string)$grp['topic_title']) : 'Chưa gán đề tài' ?>
                            </p>
                            <div class="text-xs text-slate-600 dark:text-slate-300 space-y-1">
                                <p class="font-medium">Nhóm trưởng: <?= htmlE((string)($grp['leader_name'] ?? '—')) ?> (<span class="font-mono"><?= htmlE((string)($grp['leader_code'] ?? '—')) ?></span>)</p>
                                <?php foreach ((array)($grp['members'] ?? []) as $gm): ?>
                                    <div class="flex items-center justify-between py-1.5 border-t border-slate-200 dark:border-slate-800">
                                        <span><?= htmlE((string)($gm['full_name'] ?? '')) ?> (<span class="font-mono"><?= htmlE((string)($gm['username'] ?? '')) ?></span>)</span>
                                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400"><?= ($gm['role'] ?? '') === 'leader' ? 'Nhóm trưởng' : 'Thành viên' ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>

        <!-- TAB 3: PROGRESS & DELIVERABLES -->
        <section id="tab-panel-progress" class="section-tab-panel <?= $activeTab === 'progress' ? '' : 'hidden' ?>">
            <div class="rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 shadow-sm overflow-x-auto">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                    <h3 class="text-base font-semibold text-slate-900 dark:text-white">Theo dõi tiến độ và sản phẩm bàn giao</h3>
                    <a href="submissions.php?track=course_project" class="px-3.5 py-2 rounded-lg bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-blue-50 hover:text-blue-600 transition-colors no-underline">
                        Mở trang duyệt báo cáo tuần
                    </a>
                </div>
                <?php if (empty($progressRows)): ?>
                    <p class="text-sm text-slate-500 dark:text-slate-400">Chưa có sinh viên nào được duyệt thực hiện đồ án trong lớp này.</p>
                <?php else: ?>
                    <div class="overflow-x-auto">
                    <table class="w-full min-w-[680px] text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-500 dark:text-slate-400">
                                <th class="py-3 px-3">Sinh viên / Nhóm</th>
                                <th class="py-3 px-3">Đề tài và kế thừa</th>
                                <th class="py-3 px-3">Báo cáo tuần</th>
                                <th class="py-3 px-3">Sản phẩm cuối</th>
                                <th class="py-3 px-3">Điểm / Trạng thái</th>
                                <th class="py-3 px-3 text-right">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                            <?php foreach ($progressRows as $row): ?>
                                <tr>
                                    <td class="py-3.5 px-3">
                                        <p class="font-semibold text-slate-900 dark:text-white"><?= htmlE((string)$row['student_name']) ?></p>
                                        <p class="text-xs font-mono text-slate-500 dark:text-slate-400"><?= htmlE((string)$row['student_code']) ?> · <?= htmlE((string)($row['class_name'] ?? '')) ?></p>
                                        <?php if (!empty($row['group_code'])): ?>
                                            <span class="inline-block mt-1 px-2 py-0.5 rounded-md bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-slate-700 text-[11px] font-medium">
                                                <?= htmlE((string)$row['group_code']) ?> (<?= ($row['group_role'] ?? '') === 'leader' ? 'Trưởng nhóm' : 'Thành viên' ?>)
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3.5 px-3 max-w-xs">
                                        <p class="font-medium text-slate-800 dark:text-slate-200"><?= htmlE((string)$row['topic_title']) ?></p>
                                        <?php if (!empty($row['parent_registration_id'])): ?>
                                            <p class="text-xs text-blue-700 dark:text-blue-400 mt-0.5">
                                                Kế thừa #<?= (int)$row['parent_registration_id'] ?>: <?= htmlE((string)($row['parent_topic_title'] ?? '')) ?>
                                            </p>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3.5 px-3 tabular-nums">
                                        <span class="font-semibold text-slate-900 dark:text-white"><?= (int)$row['approved_reports'] ?></span>
                                        <span class="text-slate-500 dark:text-slate-400">/ <?= (int)$row['submitted_reports'] ?> nộp (<?= (int)$row['total_reports'] ?> mốc)</span>
                                    </td>
                                    <td class="py-3.5 px-3">
                                        <?php
                                        $fsCode = (string)($row['final_submission_status'] ?? 'none');
                                        $fsViMap = ['submitted' => 'Đã nộp', 'approved' => 'Đã duyệt', 'pending' => 'Chờ duyệt', 'rejected' => 'Cần nộp lại'];
                                        ?>
                                        <?php if ($fsCode !== 'none'): ?>
                                            <span class="px-2.5 py-0.5 rounded-md text-xs font-medium <?= $fsCode === 'approved' ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800' : 'bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-slate-700' ?>">
                                                <?= htmlE($fsViMap[$fsCode] ?? $fsCode) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-slate-400">Chưa nộp</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3.5 px-3">
                                        <?php
                                        $gsCode = (string)($row['grading_status'] ?? 'pending');
                                        $gsViMap = ['pending' => 'Chưa chấm', 'in_progress' => 'Đang chấm', 'finalized' => 'Đã chốt'];
                                        ?>
                                        <?php if ($gsCode === 'finalized' && $row['final_score'] !== null): ?>
                                            <span class="px-2.5 py-0.5 rounded-md text-xs font-mono font-medium bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800 tabular-nums">
                                                <?= number_format((float)$row['final_score'], 2) ?> (Đã chốt)
                                            </span>
                                        <?php elseif ($row['final_score'] !== null): ?>
                                            <span class="px-2.5 py-0.5 rounded-md text-xs font-mono font-medium bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-800 tabular-nums">
                                                Nháp: <?= number_format((float)$row['final_score'], 2) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-slate-500 dark:text-slate-400"><?= htmlE($gsViMap[$gsCode] ?? $gsCode) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3.5 px-3 text-right">
                                        <a href="grading_form.php?reg_id=<?= (int)$row['registration_id'] ?>"
                                           class="inline-flex items-center px-3 py-2 min-h-[2.5rem] rounded-lg bg-blue-700 hover:bg-blue-600 text-white text-xs font-medium transition-colors no-underline">
                                            Mở phiếu chấm
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- TAB 4: DIFFERENTIATED GROUP + INDIVIDUAL GRADING ROSTER -->
        <section id="tab-panel-grading" class="section-tab-panel <?= $activeTab === 'grading' ? '' : 'hidden' ?> space-y-6">
            <div id="grading-toast" class="hidden rounded-lg px-4 py-3 text-xs font-medium border"></div>

            <?php if (empty($gradingGroups)): ?>
                <div class="rounded-xl bg-white dark:bg-slate-900 border border-dashed border-slate-300 dark:border-slate-700 p-10 text-center text-sm text-slate-500 dark:text-slate-400">
                    Chưa có nhóm hoặc sinh viên nào trong bảng điểm của lớp học phần này.
                </div>
            <?php else: ?>
                <?php foreach ($gradingGroups as $grp): ?>
                    <?php
                    $isFinalizedGrp = !empty($grp['all_finalized']);
                    $canEditSup = !empty($gradingPerms['can_edit_supervisor_score']) && !$isFinalizedGrp;
                    $canEditExam = !empty($gradingPerms['can_edit_examiner_score']) && !$isFinalizedGrp;
                    $canAdjust = !empty($gradingPerms['can_adjust_individuals']) && !$isFinalizedGrp;
                    $canFinalize = !empty($gradingPerms['can_finalize']) && !$isFinalizedGrp;
                    $primaryRegId = (int)$grp['primary_registration_id'];
                    ?>
                    <div class="cp-grade-card rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 shadow-sm space-y-5"
                         data-reg-id="<?= (int)$primaryRegId ?>">
                        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 pb-4 border-b border-slate-200 dark:border-slate-800">
                            <div>
                                <div class="flex flex-wrap items-center gap-2 mb-1">
                                    <span class="px-2.5 py-0.5 rounded-md text-xs font-mono font-medium bg-slate-900 dark:bg-slate-800 text-white">
                                        <?= !empty($grp['group_code']) ? 'Nhóm ' . htmlE((string)$grp['group_code']) : 'Cá nhân #' . (int)$primaryRegId ?>
                                    </span>
                                    <?php if (!empty($grp['group_name'])): ?>
                                        <span class="font-semibold text-sm text-slate-900 dark:text-white"><?= htmlE((string)$grp['group_name']) ?></span>
                                    <?php endif; ?>
                                    <span class="cp-status-badge px-2.5 py-0.5 rounded-md text-xs font-medium <?= $isFinalizedGrp ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800' : (!empty($grp['is_flagged']) ? 'bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-400 border border-rose-200 dark:border-rose-800' : 'bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-800') ?>">
                                        <?= $isFinalizedGrp ? 'Đã chốt sổ' : (!empty($grp['is_flagged']) ? 'Lệch điểm > 2.0' : 'Chưa chốt') ?>
                                    </span>
                                </div>
                                <p class="text-xs font-normal text-slate-600 dark:text-slate-300">Đề tài: <?= htmlE((string)$grp['topic_title']) ?></p>
                            </div>
                            <a href="grading_form.php?reg_id=<?= (int)$primaryRegId ?>"
                               class="px-3.5 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs font-medium text-slate-700 dark:text-slate-200 hover:border-slate-300 dark:hover:border-slate-600 transition-colors no-underline">
                                Phiếu chấm chi tiết
                            </a>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
                            <div class="md:col-span-3">
                                <label for="cp-sup-score-<?= (int)$primaryRegId ?>" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                    Điểm GV hướng dẫn (0–10)
                                </label>
                                <input id="cp-sup-score-<?= (int)$primaryRegId ?>" type="number" step="0.01" min="0" max="10"
                                       class="cp-sup-score w-full px-3.5 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100 font-mono font-medium text-sm tabular-nums focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
                                       value="<?= $grp['supervisor_score'] !== null ? number_format((float)$grp['supervisor_score'], 2, '.', '') : '' ?>"
                                       <?= $canEditSup ? '' : 'readonly disabled' ?>>
                            </div>

                            <?php if ($mode === CourseProjectGradingPolicy::MODE_DUAL_EXAMINER): ?>
                                <div class="md:col-span-3">
                                    <label for="cp-exam-score-<?= (int)$primaryRegId ?>" class="block text-xs font-medium text-amber-700 dark:text-amber-400 mb-1.5">
                                        Điểm GV vấn đáp (0–10)
                                    </label>
                                    <input id="cp-exam-score-<?= (int)$primaryRegId ?>" type="number" step="0.01" min="0" max="10"
                                           class="cp-exam-score w-full px-3.5 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100 font-mono font-medium text-sm tabular-nums focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
                                           value="<?= $grp['examiner_score'] !== null ? number_format((float)$grp['examiner_score'], 2, '.', '') : '' ?>"
                                           <?= $canEditExam ? '' : 'readonly disabled' ?>>
                                </div>
                            <?php endif; ?>

                            <div class="md:col-span-3">
                                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1.5">Điểm nền nhóm</p>
                                <div class="px-3.5 py-2 rounded-lg bg-slate-900 text-white font-mono font-semibold text-base tabular-nums cp-group-base-display">
                                    <?= $grp['group_base_score'] !== null ? number_format((float)$grp['group_base_score'], 2) : '—' ?>
                                </div>
                            </div>

                            <div class="md:col-span-<?= $mode === CourseProjectGradingPolicy::MODE_DUAL_EXAMINER ? '3' : '6' ?>">
                                <label for="cp-remark-<?= (int)$primaryRegId ?>" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                    Nhận xét / giải trình chênh lệch
                                </label>
                                <input id="cp-remark-<?= (int)$primaryRegId ?>" type="text"
                                       class="cp-remark-input w-full px-3.5 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100 text-xs font-normal transition-colors focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
                                       value="<?= htmlE((string)($grp['council_remark'] ?? '')) ?>"
                                       placeholder="Bắt buộc nếu |GVHD - Vấn đáp| > 2.0"
                                       <?= ($canEditSup || $canEditExam) ? '' : 'readonly disabled' ?>>
                                <p class="cp-divergence-hint hidden mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400 m-0"></p>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[680px] text-left border-collapse text-xs">
                                <thead>
                                    <tr class="border-b border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-500 dark:text-slate-400">
                                        <th class="py-2.5 px-3">Sinh viên</th>
                                        <th class="py-2.5 px-3">Vai trò</th>
                                        <th class="py-2.5 px-3">Điều chỉnh (-3.00 .. +3.00)</th>
                                        <th class="py-2.5 px-3">Điểm tổng kết cá nhân</th>
                                        <th class="py-2.5 px-3">Trạng thái</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                    <?php foreach ((array)($grp['members'] ?? []) as $mem): ?>
                                        <tr class="cp-member-row" data-member-reg-id="<?= (int)$mem['registration_id'] ?>">
                                            <td class="py-3 px-3">
                                                <span class="font-semibold text-slate-900 dark:text-white"><?= htmlE((string)$mem['student_name']) ?></span>
                                                <span class="ml-1.5 font-mono text-xs text-slate-500 dark:text-slate-400"><?= htmlE((string)$mem['student_code']) ?></span>
                                            </td>
                                            <td class="py-3 px-3">
                                                <span class="text-xs font-medium text-slate-600 dark:text-slate-300">
                                                    <?= ($mem['group_role'] ?? '') === 'leader' ? 'Nhóm trưởng' : 'Thành viên' ?>
                                                </span>
                                            </td>
                                            <td class="py-3 px-3">
                                                <input type="number" step="0.25" min="-3" max="3"
                                                       aria-label="Điều chỉnh điểm cá nhân cho <?= htmlE((string)$mem['student_name']) ?>"
                                                       class="cp-adj-input w-28 px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100 font-mono font-medium text-xs tabular-nums focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
                                                       data-member-reg-id="<?= (int)$mem['registration_id'] ?>"
                                                       value="<?= number_format((float)($mem['individual_adjustment'] ?? 0.0), 2, '.', '') ?>"
                                                       <?= $canAdjust ? '' : 'readonly disabled' ?>>
                                            </td>
                                            <td class="py-3 px-3 font-mono font-semibold text-sm text-blue-700 dark:text-blue-400 tabular-nums cp-member-final">
                                                <?= $mem['final_score'] !== null ? number_format((float)$mem['final_score'], 2) : '—' ?>
                                            </td>
                                            <td class="py-3 px-3 cp-member-status">
                                                <?php
                                                $mGs = (string)($mem['grading_status'] ?? 'pending');
                                                $mGsVi = ['pending' => 'Chờ chấm', 'in_progress' => 'Đang chấm', 'finalized' => 'Đã chốt'][$mGs] ?? $mGs;
                                                ?>
                                                <?php if (!empty($mem['is_finalized'])): ?>
                                                    <span class="px-2.5 py-0.5 rounded-md text-xs font-medium bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">Đã chốt sổ</span>
                                                <?php else: ?>
                                                    <span class="px-2.5 py-0.5 rounded-md text-xs font-medium bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200"><?= htmlE($mGsVi) ?></span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php if ($canEditSup || $canEditExam): ?>
                            <div class="flex flex-wrap items-center justify-end gap-3 pt-2">
                                <button type="button"
                                        class="cp-save-btn px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-medium transition-colors"
                                        data-finalize="0">
                                    Lưu điểm nháp
                                </button>
                                <?php if ($canFinalize): ?>
                                    <button type="button"
                                            class="cp-save-btn px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-medium transition-colors"
                                            data-finalize="1">
                                        Chốt điểm học phần
                                    </button>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</div>

<script>
(() => {
    const cfg = <?= json_encode($jsConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    // 1. Zero-reload tab switcher
    const tabBtns = document.querySelectorAll('.section-tab-btn');
    const tabPanels = document.querySelectorAll('.section-tab-panel');
    tabBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = btn.getAttribute('data-section-tab') || 'topics';
            tabBtns.forEach((b) => {
                const isMe = b === btn;
                b.classList.toggle('bg-slate-900', isMe);
                b.classList.toggle('text-white', isMe);
                b.classList.toggle('shadow-sm', isMe);
                b.classList.toggle('text-slate-600', !isMe);
            });
            tabPanels.forEach((p) => {
                p.classList.toggle('hidden', p.id !== 'tab-panel-' + target);
            });
            const url = new URL(window.location.href);
            url.searchParams.set('tab', target);
            window.history.pushState({}, '', url.toString());
        });
    });

    // 2. Live score calculator & AJAX save/finalize
    const toast = document.getElementById('grading-toast');
    function showToast(isOk, message) {
        if (!toast) return;
        toast.textContent = message;
        toast.className = 'rounded-lg px-4 py-3 text-xs font-medium border mb-4 ' + (
            isOk
                ? 'bg-emerald-50 text-emerald-800 border-emerald-200'
                : 'bg-rose-50 text-rose-800 border-rose-200'
        );
        toast.classList.remove('hidden');
        toast.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function computeBase(supVal, examVal) {
        if (cfg.gradingMode === 'DUAL_EXAMINER') {
            if (Number.isNaN(supVal) || Number.isNaN(examVal)) return null;
            return Math.round((supVal * cfg.supervisorWeight + examVal * cfg.examinerWeight) * 100) / 100;
        }
        if (Number.isNaN(supVal)) return null;
        return Math.round(supVal * 100) / 100;
    }

    function recomputeCard(card) {
        const supEl = card.querySelector('.cp-sup-score');
        const examEl = card.querySelector('.cp-exam-score');
        const baseEl = card.querySelector('.cp-group-base-display');

        const supRaw = supEl ? supEl.value.trim() : '';
        const examRaw = examEl ? examEl.value.trim() : '';
        const supVal = supRaw === '' ? NaN : parseFloat(supRaw);
        const examVal = examRaw === '' ? NaN : parseFloat(examRaw);
        const base = computeBase(supVal, examVal);
        const remarkEl = card.querySelector('.cp-remark-input');
        const divHintEl = card.querySelector('.cp-divergence-hint');

        if (baseEl) {
            baseEl.textContent = base !== null ? base.toFixed(2) : '—';
        }

        if (divHintEl && remarkEl) {
            if (cfg.gradingMode === 'DUAL_EXAMINER' && !Number.isNaN(supVal) && !Number.isNaN(examVal)) {
                const delta = Math.abs(supVal - examVal);
                if (delta > 2.0) {
                    divHintEl.textContent = `Chênh lệch ${delta.toFixed(2)} điểm (> 2.0) — bắt buộc nhập giải trình!`;
                    divHintEl.classList.remove('hidden');
                    remarkEl.classList.add('border-rose-400', 'ring-2', 'ring-rose-500/20');
                } else {
                    divHintEl.classList.add('hidden');
                    remarkEl.classList.remove('border-rose-400', 'ring-2', 'ring-rose-500/20');
                }
            } else {
                divHintEl.classList.add('hidden');
                remarkEl.classList.remove('border-rose-400', 'ring-2', 'ring-rose-500/20');
            }
        }

        card.querySelectorAll('.cp-member-row').forEach((row) => {
            const adjEl = row.querySelector('.cp-adj-input');
            const finalEl = row.querySelector('.cp-member-final');
            if (!adjEl || !finalEl) return;
            const adj = parseFloat(adjEl.value.trim() || '0');
            if (base === null || Number.isNaN(adj)) {
                finalEl.textContent = '—';
                return;
            }
            const clamped = Math.max(0, Math.min(10, Math.round((base + adj) * 100) / 100));
            finalEl.textContent = clamped.toFixed(2);
        });
    }

    document.querySelectorAll('.cp-grade-card').forEach((card) => {
        card.querySelectorAll('.cp-sup-score, .cp-exam-score, .cp-adj-input').forEach((inp) => {
            inp.addEventListener('input', () => recomputeCard(card));
        });

        card.querySelectorAll('.cp-save-btn').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const finalize = btn.getAttribute('data-finalize') === '1';
                if (finalize && !window.confirm('Xác nhận chốt điểm học phần cho nhóm/sinh viên này? Sau khi chốt sẽ không thể sửa trực tiếp.')) {
                    return;
                }

                const regId = parseInt(card.getAttribute('data-reg-id') || '0', 10);
                const supEl = card.querySelector('.cp-sup-score');
                const examEl = card.querySelector('.cp-exam-score');
                const remarkEl = card.querySelector('.cp-remark-input');

                const adjustments = {};
                card.querySelectorAll('.cp-adj-input').forEach((adjEl) => {
                    if (!adjEl.disabled) {
                        const mRegId = adjEl.getAttribute('data-member-reg-id');
                        if (mRegId) {
                            adjustments[mRegId] = adjEl.value.trim() === '' ? '0' : adjEl.value.trim();
                        }
                    }
                });

                const payload = {
                    csrf_token: cfg.csrfToken,
                    registration_id: regId,
                    finalize: finalize,
                    remark: remarkEl ? remarkEl.value.trim() : '',
                };

                if (supEl && !supEl.disabled && supEl.value.trim() !== '') {
                    payload.supervisor_score = supEl.value.trim();
                }
                if (examEl && !examEl.disabled && examEl.value.trim() !== '') {
                    payload.examiner_score = examEl.value.trim();
                }
                if (Object.keys(adjustments).length > 0) {
                    payload.individual_adjustments = adjustments;
                }

                btn.disabled = true;
                try {
                    const resp = await fetch('../api/lecturer/course_grade.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': cfg.csrfToken,
                        },
                        body: JSON.stringify(payload),
                    });
                    const resJson = await resp.json();
                    if (resp.ok && resJson.ok) {
                        showToast(true, resJson.message || 'Đã lưu điểm đồ án học phần.');
                        if (finalize) {
                            window.setTimeout(() => window.location.reload(), 650);
                        } else {
                            recomputeCard(card);
                        }
                    } else {
                        showToast(false, resJson.message || 'Không thể lưu điểm.');
                    }
                } catch (err) {
                    showToast(false, 'Lỗi kết nối khi gửi bảng điểm.');
                } finally {
                    btn.disabled = false;
                }
            });
        });
    });
})();
</script>

<style>
.no-scrollbar::-webkit-scrollbar { display: none; }
.no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
</style>

<?php include '../includes/footer.php'; ?>
