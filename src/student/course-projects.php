<?php

declare(strict_types=1);

require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/AuditService.php';
require_once '../services/NotificationService.php';

use SmartThesis\Modules\Academic\Presentation\AcademicBridge;
use SmartThesis\Modules\Registration\Presentation\RegistrationBridge;
use SmartThesis\Modules\Submission\Presentation\SubmissionBridge;
use SmartThesis\Modules\Topics\Presentation\TopicBridge;
use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

checkRole('student');
// Intentionally do NOT call checkDefensePhaseLock() here so students locked for KLTN defense can manage course projects.

$student_id = (int)currentUser();
$page_title = 'Đồ án Học phần & Nhóm';

$sections = AcademicBridge::listStudentEnrolledSections($student_id);
$requestedSectionId = isset($_POST['section_id'])
    ? (int)$_POST['section_id']
    : (isset($_GET['section_id']) ? (int)$_GET['section_id'] : 0);

$selectedSection = null;
if ($requestedSectionId > 0) {
    foreach ($sections as $sec) {
        if ((int)$sec['id'] === $requestedSectionId) {
            $selectedSection = $sec;
            break;
        }
    }
}

$activeWorkspace = resolveCurrentStudentWorkspace(
    null,
    $selectedSection ? (int)$selectedSection['id'] : null
);

if ($selectedSection === null && !empty($activeWorkspace['section_id'])) {
    $wsSecId = (int)$activeWorkspace['section_id'];
    foreach ($sections as $sec) {
        if ((int)$sec['id'] === $wsSecId) {
            $selectedSection = $sec;
            break;
        }
    }
}

if ($selectedSection === null && !empty($sections)) {
    $selectedSection = $sections[0];
}

$selectedSectionId = $selectedSection ? (int)$selectedSection['id'] : 0;

// -----------------------------------------------------------------------------
// POST 1: Đăng ký Đề tài Đồ án Học phần
// -----------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register_course_topic'])) {
    $csrfToken = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;
    if (!CsrfManager::validateToken($csrfToken)) {
        http_response_code(403);
        exit('Lỗi bảo mật: CSRF token không hợp lệ.');
    }

    $postSectionId = (int)($_POST['section_id'] ?? 0);
    $topicId = (int)($_POST['topic_id'] ?? 0);
    $groupId = (int)($_POST['group_id'] ?? 0);
    $parentRegId = (int)($_POST['parent_registration_id'] ?? 0);

    $result = RegistrationBridge::registerTopic(
        $student_id,
        $topicId,
        $postSectionId > 0 ? $postSectionId : null,
        $groupId > 0 ? $groupId : null,
        $parentRegId > 0 ? $parentRegId : null
    );

    if ($result->isSuccess()) {
        $regData = $result->getData() ?? [];
        $newRegId = (int)($regData['registration_id'] ?? 0);
        $lecturerId = (int)($regData['lecturer_id'] ?? 0);

        if (class_exists('AuditService')) {
            AuditService::log(
                'REGISTER_COURSE_TOPIC',
                'registrations',
                $newRegId,
                null,
                [
                    'topic_id' => $topicId,
                    'section_id' => $postSectionId,
                    'group_id' => $groupId > 0 ? $groupId : null,
                    'parent_registration_id' => $parentRegId > 0 ? $parentRegId : null,
                ],
                $student_id
            );
        }

        if ($lecturerId > 0 && class_exists('NotificationService')) {
            try {
                $topicInfo = TopicBridge::getTopicArray($topicId);
                $topicTitle = (string)($topicInfo['title'] ?? 'Đồ án học phần');
                $studentName = (string)($_SESSION['full_name'] ?? 'Sinh viên');
                NotificationService::send(
                    $lecturerId,
                    'info',
                    'Đăng ký đề tài Đồ án học phần mới',
                    "Sinh viên {$studentName} vừa gửi đăng ký đề tài '{$topicTitle}'.",
                    'lecturer/registrations.php',
                    true
                );
            } catch (\Throwable) {
                // Non-blocking notification failure
            }
        }

        setFlash('success', 'Đăng ký đề tài đồ án học phần thành công! Vui lòng chờ Giảng viên phê duyệt.');
    } else {
        setFlash('error', $result->getMessage());
    }

    redirect('course-projects.php' . ($postSectionId > 0 ? '?section_id=' . $postSectionId : ''));
}

// -----------------------------------------------------------------------------
// POST 2: Nộp Sản phẩm Cuối kỳ Đồ án Học phần (#final-submit)
// -----------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_course_final'])) {
    $csrfToken = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;
    if (!CsrfManager::validateToken($csrfToken)) {
        http_response_code(403);
        exit('Lỗi bảo mật: CSRF token không hợp lệ.');
    }

    $postSectionId = (int)($_POST['section_id'] ?? 0);
    $postRegId = (int)($_POST['registration_id'] ?? 0);
    $redirectTarget = 'course-projects.php' . ($postSectionId > 0 ? '?section_id=' . $postSectionId : '') . '#final-submit';

    $targetReg = fetchOne(
        "SELECT r.id, r.student_id, r.section_id, r.status, r.grading_status,
                r.outline_status, r.final_submission_status,
                COALESCE(cs.require_outline, 0) AS require_outline
         FROM registrations r
         JOIN topics t ON t.id = r.topic_id
         LEFT JOIN course_sections cs ON cs.id = r.section_id
         WHERE r.id = ? AND r.student_id = ? AND r.section_id = ? AND t.type = 'course_project'
         LIMIT 1",
        [$postRegId, $student_id, $postSectionId]
    );

    if (!$targetReg) {
        setFlash('error', 'Không tìm thấy hồ sơ đồ án học phần hợp lệ thuộc quyền của bạn.');
        redirect($redirectTarget);
    }

    if ($targetReg['status'] === 'completed' || ($targetReg['grading_status'] ?? '') === 'finalized') {
        setFlash('error', 'Hồ sơ đồ án học phần đã hoàn tất hoặc chốt điểm; không thể nộp lại.');
        redirect($redirectTarget);
    }

    if (!in_array((string)$targetReg['status'], ['approved', 'in_progress'], true)) {
        setFlash('error', 'Hồ sơ đăng ký đề tài cần được Giảng viên phê duyệt trước khi nộp sản phẩm cuối kỳ.');
        redirect($redirectTarget);
    }

    if ((int)$targetReg['require_outline'] === 1 && ($targetReg['outline_status'] ?? '') !== 'approved') {
        setFlash('error', 'Lớp học phần này yêu cầu Giảng viên duyệt Đề cương trước khi nộp sản phẩm cuối kỳ.');
        redirect($redirectTarget);
    }

    if (!isset($_FILES['final_zip']) || (int)($_FILES['final_zip']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        setFlash('error', 'Vui lòng chọn tệp nén .ZIP hợp lệ để nộp cuối kỳ.');
        redirect($redirectTarget);
    }

    if (file_exists(__DIR__ . '/../services/UploadSecurityValidator.php')) {
        require_once __DIR__ . '/../services/UploadSecurityValidator.php';
        $secCheck = UploadSecurityValidator::validateFile(
            $_FILES['final_zip'],
            ['zip'],
            ['application/zip', 'application/x-zip-compressed', 'application/x-zip', 'application/octet-stream'],
            50 * 1024 * 1024
        );
        if (!$secCheck['ok']) {
            setFlash('error', (string)($secCheck['error'] ?? 'Tệp .ZIP tải lên không hợp lệ hoặc không an toàn.'));
            redirect($redirectTarget);
        }
    }

    $note = isset($_POST['note']) ? trim((string)$_POST['note']) : null;
    $submitResult = SubmissionBridge::submitFinalThesis(
        $student_id,
        (int)$targetReg['id'],
        $_FILES['final_zip'],
        $note
    );

    if ($submitResult->isSuccess()) {
        setFlash('success', $submitResult->getMessage());
    } else {
        setFlash('error', $submitResult->getMessage());
    }

    redirect($redirectTarget);
}

// -----------------------------------------------------------------------------
// GET: Load selected section details, group, topics, lineage & submissions
// -----------------------------------------------------------------------------
$allWorkspaces = getStudentWorkspaces();
$sectionContext = $selectedSectionId > 0 ? AcademicBridge::getSectionContext($selectedSectionId) : null;
$activeGroup = $selectedSectionId > 0 ? RegistrationBridge::getStudentGroupInSection($student_id, $selectedSectionId) : null;
$sectionTopics = $selectedSectionId > 0 ? TopicBridge::listTopicsBySection($selectedSectionId, true) : [];
$lineageCandidates = ($sectionContext && !empty($sectionContext['allow_lineage_inheritance']))
    ? RegistrationBridge::getCompletedLineageCandidates($student_id)
    : [];

$topicLecturers = [];
if (!empty($sectionTopics)) {
    $lecturerIds = array_values(array_unique(array_map(static fn ($t): int => $t->getLecturerId(), $sectionTopics)));
    $placeholders = implode(',', array_fill(0, count($lecturerIds), '?'));
    $lecRows = fetchAll("SELECT id, full_name, academic_rank FROM users WHERE id IN ({$placeholders})", $lecturerIds);
    foreach ($lecRows as $lr) {
        $topicLecturers[(int)$lr['id']] = formatAcademicName($lr['academic_rank'] ?? null, $lr['full_name'] ?? '');
    }
}

$sectionReg = null;
if ($selectedSectionId > 0) {
    $sectionReg = fetchOne(
        "SELECT r.*, t.title AS topic_title, t.type AS topic_type, t.description AS topic_description,
                u.full_name AS lecturer_name, u.academic_rank AS lecturer_rank,
                COALESCE(cs.require_outline, 0) AS require_outline, cs.grading_mode,
                cs.supervisor_weight, cs.examiner_weight, cs.section_code,
                pg.group_code, pg.group_name,
                g.final_score, g.supervisor_score, g.examiner_score, g.group_base_score, g.individual_adjustment
         FROM registrations r
         JOIN topics t ON t.id = r.topic_id
         JOIN users u ON u.id = r.lecturer_id
         LEFT JOIN course_sections cs ON cs.id = r.section_id
         LEFT JOIN project_groups pg ON pg.id = r.group_id
         LEFT JOIN grades g ON g.registration_id = r.id
         WHERE r.student_id = ? AND r.section_id = ? AND r.status != 'cancelled'
         ORDER BY CASE
             WHEN r.status IN ('approved', 'in_progress', 'completed') THEN 0
             WHEN r.status = 'pending' THEN 1
             ELSE 2
         END, r.id DESC
         LIMIT 1",
        [$student_id, $selectedSectionId]
    );
}

$hasActiveRegInSection = $sectionReg && in_array((string)$sectionReg['status'], ['pending', 'approved', 'in_progress', 'completed'], true);
$lineageChain = ($sectionReg && !empty($sectionReg['parent_registration_id']))
    ? RegistrationBridge::getLineageChain((int)$sectionReg['id'])
    : [];

$groupSubmissions = [];
$groupTeammates = [];
$isFinalReadOnly = false;
$outlineBlocksFinal = false;

if ($sectionReg && in_array((string)$sectionReg['status'], ['approved', 'in_progress', 'completed'], true)) {
    $isFinalReadOnly = ($sectionReg['status'] === 'completed') || (($sectionReg['grading_status'] ?? '') === 'finalized');
    $outlineBlocksFinal = ((int)($sectionReg['require_outline'] ?? 0) === 1) && (($sectionReg['outline_status'] ?? '') !== 'approved');

    $subRegIds = [(int)$sectionReg['id']];
    if (!empty($sectionReg['group_id'])) {
        $groupTeammates = RegistrationBridge::getGroupMembers((int)$sectionReg['group_id']);
        $mateRegRows = fetchAll(
            "SELECT id FROM registrations WHERE group_id = ? AND topic_id = ? AND status IN ('approved', 'in_progress', 'completed')",
            [(int)$sectionReg['group_id'], (int)$sectionReg['topic_id']]
        );
        foreach ($mateRegRows as $mr) {
            $subRegIds[] = (int)$mr['id'];
        }
        $subRegIds = array_values(array_unique($subRegIds));
    }

    if (!empty($subRegIds)) {
        $subPlaceholders = implode(',', array_fill(0, count($subRegIds), '?'));
        $groupSubmissions = fetchAll(
            "SELECT s.*, u.full_name AS submitter_name, u.username AS submitter_code
             FROM submissions s
             JOIN registrations r ON r.id = s.registration_id
             JOIN users u ON u.id = r.student_id
             WHERE s.registration_id IN ({$subPlaceholders})
             ORDER BY s.submitted_at DESC, s.id DESC",
            $subRegIds
        );
    }
}

$minTeam = $sectionContext ? max(1, (int)($sectionContext['min_team_size'] ?? 1)) : 1;
$maxTeam = $sectionContext ? min(4, max($minTeam, (int)($sectionContext['max_team_size'] ?? 4))) : 4;
$isInGroup = is_array($activeGroup);
$isGroupLeader = $isInGroup && ((int)($activeGroup['leader_student_id'] ?? 0) === $student_id);
$groupMembersList = $isInGroup ? ($activeGroup['members'] ?? []) : [];
$groupMemberCount = count($groupMembersList);
$groupStatus = $isInGroup ? (string)($activeGroup['status'] ?? 'forming') : '';

$canRegisterTopic = !$hasActiveRegInSection
    && $sectionContext !== null
    && in_array((string)($sectionContext['status'] ?? ''), ['open', 'in_progress'], true);

$registerBlockerReason = '';
if ($hasActiveRegInSection) {
    $registerBlockerReason = 'Bạn đã có hồ sơ đăng ký trong lớp học phần này.';
} elseif ($sectionContext && !in_array((string)($sectionContext['status'] ?? ''), ['open', 'in_progress'], true)) {
    $registerBlockerReason = 'Lớp học phần hiện không ở trạng thái mở đăng ký.';
} elseif ($isInGroup) {
    if (!$isGroupLeader) {
        $canRegisterTopic = false;
        $registerBlockerReason = 'Chỉ Nhóm trưởng mới có quyền gửi đăng ký đề tài cho cả nhóm.';
    } elseif ($groupStatus !== 'forming') {
        $canRegisterTopic = false;
        $registerBlockerReason = 'Nhóm đã chốt đề tài hoặc khóa danh sách thành viên.';
    } elseif ($groupMemberCount < $minTeam || $groupMemberCount > $maxTeam) {
        $canRegisterTopic = false;
        $registerBlockerReason = 'Sĩ số nhóm hiện tại (' . $groupMemberCount . ') chưa đạt chuẩn ' . $minTeam . '–' . $maxTeam . ' sinh viên.';
    }
} elseif ($minTeam > 1) {
    $canRegisterTopic = false;
    $registerBlockerReason = 'Lớp học phần yêu cầu nhóm tối thiểu ' . $minTeam . ' sinh viên. Hãy tạo hoặc tham gia nhóm trước.';
}

$csrfJsonToken = CsrfManager::generateToken();

$regStatusLabelMap = [
    'pending' => 'Chờ duyệt ĐK',
    'approved' => 'Đã duyệt',
    'in_progress' => 'Đang thực hiện',
    'completed' => 'Hoàn thành',
    'rejected' => 'Từ chối',
    'cancelled' => 'Đã hủy',
];
$outlineStatusLabelMap = [
    'none' => 'Chưa nộp',
    'pending' => 'Chờ duyệt',
    'submitted' => 'Chờ duyệt',
    'approved' => 'Đã duyệt',
    'rejected' => 'Cần chỉnh sửa',
];
$finalStatusLabelMap = [
    'none' => 'Chưa nộp',
    'pending' => 'Chờ duyệt',
    'submitted' => 'Đã nộp (Chờ duyệt)',
    'approved' => 'Đã phê duyệt',
    'rejected' => 'Cần nộp lại',
];
$groupStatusLabelMap = [
    'forming' => 'Đang lập nhóm',
    'locked' => 'Đã khóa nhóm',
    'active' => 'Đang thực hiện',
    'completed' => 'Hoàn tất',
];

$step1Done = $sectionContext !== null;
$step2Done = ($isInGroup && $groupMemberCount >= $minTeam) || ($minTeam <= 1 && $hasActiveRegInSection);
$step3Done = $sectionReg !== null
    && in_array((string)$sectionReg['status'], ['approved', 'in_progress', 'completed'], true)
    && !$outlineBlocksFinal;
$step4Done = $sectionReg !== null && (
    $isFinalReadOnly
    || in_array((string)($sectionReg['final_submission_status'] ?? ''), ['submitted', 'approved'], true)
);
$workflowSteps = [
    [
        'num' => 1,
        'title' => 'Ghi danh Lớp HP',
        'sub' => $step1Done ? ((string)($sectionContext['section_code'] ?? 'Đã ghi danh')) : 'Chưa ghi danh',
        'state' => $step1Done ? 'done' : 'pending',
    ],
    [
        'num' => 2,
        'title' => 'Thành lập Nhóm',
        'sub' => $isInGroup
            ? (($activeGroup['group_code'] ?? 'Nhóm') . ' · ' . $groupMemberCount . '/' . $maxTeam . ' SV')
            : ($minTeam <= 1 ? 'Cá nhân hoặc lập nhóm' : ('Cần tối thiểu ' . $minTeam . ' SV')),
        'state' => $step2Done ? 'done' : ($step1Done ? 'active' : 'pending'),
    ],
    [
        'num' => 3,
        'title' => 'Đề tài & Đề cương',
        'sub' => !$sectionReg
            ? 'Chọn đề tài bên dưới'
            : ($outlineBlocksFinal
                ? 'Cần duyệt đề cương'
                : ($regStatusLabelMap[(string)$sectionReg['status']] ?? (string)$sectionReg['status'])),
        'state' => $step3Done ? 'done' : (($sectionReg || $step2Done) ? 'active' : 'pending'),
    ],
    [
        'num' => 4,
        'title' => 'Nộp Cuối kỳ & TSA',
        'sub' => $isFinalReadOnly
            ? 'Đã chốt sổ điểm'
            : ($finalStatusLabelMap[(string)($sectionReg['final_submission_status'] ?? 'none')] ?? 'Chưa nộp'),
        'state' => $step4Done ? 'done' : ($step3Done ? 'active' : 'pending'),
    ],
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include '../includes/student_header.php'; ?>
</head>
<body class="text-slate-800 dark:text-slate-200 antialiased min-h-screen flex flex-col transition-colors duration-300">
    <?php include '../includes/student_navbar.php'; ?>

    <main class="flex-1 w-full container mx-auto px-4 sm:px-6 py-8 max-w-[1400px] space-y-8 pb-24">

        <!-- Hero & Spotlight Card -->
        <section class="st-hero-split">
            <div class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 sm:p-7 rounded-xl flex flex-col justify-between relative shadow-sm">
                <div class="space-y-3">
                    <div class="inline-flex items-center gap-2 px-3 py-1 bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800 rounded-md text-xs font-medium">
                        <span class="material-symbols-outlined text-[15px]" aria-hidden="true">layers</span>
                        Đồ án học phần tín chỉ
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">
                        Không gian đồ án học phần &amp; nhóm
                    </h1>
                    <p class="text-sm text-slate-600 dark:text-slate-400 font-normal max-w-2xl leading-relaxed m-0">
                        Quản lý đồng thời nhiều học phần Đồ án (Đồ án 1, 2, 3...) độc lập với điều kiện Khóa luận tốt nghiệp. Hỗ trợ lập nhóm 1–4 sinh viên, kế thừa đề tài liên học kỳ và nộp sản phẩm có chứng thực TSA.
                    </p>
                </div>

                <?php if (!empty($sections)): ?>
                <div class="mt-6 pt-5 border-t border-slate-100 dark:border-slate-800">
                    <nav class="st-switcher" aria-label="Chọn lớp học phần">
                        <div class="st-switcher-head">
                            <span class="text-xs font-semibold text-slate-600 dark:text-slate-300">Lớp học phần đã ghi danh</span>
                            <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-[11px] font-mono font-semibold text-slate-700 dark:text-slate-200 tabular-nums"><?= count($sections) ?> lớp</span>
                        </div>
                        <div class="st-switcher-grid st-switcher-grid--2col">
                            <?php foreach ($sections as $sec):
                                $secId = (int)$sec['id'];
                                $isSelected = $secId === $selectedSectionId;
                                $secCodeLabel = (string)$sec['course_code'] . ' · ' . (string)$sec['section_code'];
                                $secCourseName = !empty($sec['course_name']) ? (string)$sec['course_name'] : 'Đồ án học phần';
                            ?>
                            <a href="course-projects.php?section_id=<?= $secId ?>"
                               class="st-switcher-card <?= $isSelected ? 'is-active' : '' ?>"
                               <?= $isSelected ? 'aria-current="page"' : '' ?>
                               title="<?= htmlE($secCodeLabel . ' — ' . $secCourseName) ?>">
                                <div class="st-switcher-card-body">
                                    <div class="st-switcher-card-top">
                                        <span class="st-switcher-code"><?= htmlE($secCodeLabel) ?></span>
                                        <?php if (!empty($sec['group_code'])): ?>
                                            <span class="text-[11px] font-mono text-slate-500 dark:text-slate-400 tabular-nums">(<?= htmlE((string)$sec['group_code']) ?>)</span>
                                        <?php endif; ?>
                                    </div>
                                    <span class="st-switcher-title"><?= htmlE($secCourseName) ?></span>
                                </div>
                                <span class="st-switcher-score"><?= !empty($sec['credits']) ? ((int)$sec['credits'] . ' TC') : 'HP' ?></span>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </nav>
                </div>
                <?php endif; ?>
            </div>

            <!-- Spotlight Workspace Status Card (Light & Dark Design System v3) -->
            <div class="st-spotlight-card flex flex-col justify-between gap-4">
                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-blue-700 dark:text-blue-400">Trạng thái không gian</span>
                        <span class="material-symbols-outlined text-blue-700 dark:text-blue-400 text-xl" aria-hidden="true">hub</span>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 rounded-xl p-3.5">
                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Học phần ghi danh</p>
                            <p class="text-2xl font-semibold text-slate-900 dark:text-white m-0 font-headline tabular-nums"><?= count($sections) ?></p>
                        </div>
                        <div class="bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 rounded-xl p-3.5">
                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Trạng thái nhóm</p>
                            <p class="text-sm font-semibold text-emerald-700 dark:text-emerald-300 m-0 truncate tabular-nums">
                                <?= $isInGroup ? htmlE(($activeGroup['group_code'] ?? '') . ' (' . $groupMemberCount . ' SV)') : 'Chưa vào nhóm' ?>
                            </p>
                        </div>
                    </div>

                    <div class="bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 rounded-xl p-3.5">
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Không gian đang hoạt động</p>
                        <p class="text-xs font-semibold text-slate-900 dark:text-white truncate m-0">
                            <?= $activeWorkspace ? htmlE($activeWorkspace['label'] ?? 'Chưa xác định') : 'Chưa kích hoạt không gian' ?>
                        </p>
                        <?php if ($activeWorkspace && !empty($activeWorkspace['subtitle'])): ?>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate mt-0.5 mb-0"><?= htmlE($activeWorkspace['subtitle']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($selectedSectionId > 0): ?>
                <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex flex-wrap gap-2.5">
                    <button type="button"
                            id="openWorkspaceBtn"
                            data-reg-id="<?= (int)($sectionReg['id'] ?? 0) ?>"
                            data-section-id="<?= (int)$selectedSectionId ?>"
                            class="w-full min-h-[44px] py-2.5 px-4 bg-blue-700 hover:bg-blue-600 text-white rounded-lg text-xs font-semibold shadow-sm transition-colors cursor-pointer flex items-center justify-center gap-2 border-0">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">open_in_new</span>
                        Mở không gian làm việc
                    </button>
                </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- Flash Banners -->
        <?php if (hasFlash('success')): ?>
            <div class="bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 rounded-xl p-4 flex items-center gap-3 shadow-sm">
                <span class="material-symbols-outlined text-emerald-600" aria-hidden="true">check_circle</span>
                <span class="font-medium text-sm"><?= htmlE(getFlash('success')) ?></span>
            </div>
        <?php endif; ?>
        <?php if (hasFlash('error')): ?>
            <div class="bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 rounded-xl p-4 flex items-center gap-3 shadow-sm">
                <span class="material-symbols-outlined text-rose-600" aria-hidden="true">error</span>
                <span class="font-medium text-sm"><?= htmlE(getFlash('error')) ?></span>
            </div>
        <?php endif; ?>
        <?php if (hasFlash('warning')): ?>
            <div class="bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-300 rounded-xl p-4 flex items-center gap-3 shadow-sm">
                <span class="material-symbols-outlined text-amber-600" aria-hidden="true">warning</span>
                <span class="font-medium text-sm"><?= htmlE(getFlash('warning')) ?></span>
            </div>
        <?php endif; ?>

        <?php if (empty($sections) || !$sectionContext): ?>
            <section class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-10 sm:p-14 rounded-2xl text-center flex flex-col items-center justify-center shadow-sm">
                <div class="w-16 h-16 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-400 flex items-center justify-center mb-5">
                    <span class="material-symbols-outlined text-4xl" aria-hidden="true">layers_clear</span>
                </div>
                <h2 class="text-xl font-semibold text-slate-900 dark:text-white mb-2 font-headline">Bạn chưa ghi danh lớp đồ án học phần nào</h2>
                <p class="text-sm text-slate-500 dark:text-slate-400 max-w-md mb-6 font-normal">
                    Khi Giáo vụ hoặc Khoa ghi danh bạn vào các lớp học phần Đồ án 1, 2, 3, thông tin lớp, nhóm và kho đề tài sẽ hiển thị tại đây.
                </p>
                <div class="flex flex-wrap justify-center gap-3">
                    <a href="dashboard.php" class="px-5 py-2.5 min-h-[44px] inline-flex items-center bg-blue-700 hover:bg-blue-600 text-white rounded-lg text-xs font-semibold no-underline">Về tổng quan</a>
                    <a href="topics.php" class="px-5 py-2.5 min-h-[44px] inline-flex items-center bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 rounded-lg text-xs font-semibold no-underline">Khám phá khóa luận / thực tập</a>
                </div>
            </section>
        <?php else: ?>

            <!-- Section Parameters Strip -->
            <section class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 sm:p-7 rounded-xl shadow-sm">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5 mb-6 pb-5 border-b border-slate-100 dark:border-slate-800">
                    <div>
                        <div class="flex flex-wrap items-center gap-2 mb-2">
                            <span class="px-2.5 py-1 rounded-md bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 text-xs font-mono font-semibold border border-blue-200 dark:border-blue-800">
                                <?= htmlE($sectionContext['course_code']) ?>
                            </span>
                            <span class="px-2.5 py-1 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-mono font-medium">
                                Lớp: <?= htmlE($sectionContext['section_code']) ?>
                            </span>
                            <span class="px-2.5 py-1 rounded-md bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 text-xs font-medium border border-emerald-200 dark:border-emerald-800 tabular-nums">
                                <?= (int)($sectionContext['credits'] ?? 3) ?> tín chỉ · <?= htmlE(formatSemesterLabel($sectionContext['semester'] ?? '', true) . ' ' . ($sectionContext['academic_year'] ?? '')) ?>
                            </span>
                        </div>
                        <h2 class="text-xl sm:text-2xl font-semibold text-slate-900 dark:text-white font-headline m-0">
                            <?= htmlE($sectionContext['course_name']) ?>
                        </h2>
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mt-1 mb-0">
                            GV phụ trách: <strong class="text-slate-800 dark:text-slate-200 font-semibold"><?= htmlE($sectionContext['lecturer_name'] ?? 'Chưa phân công') ?></strong>
                            <?php if (!empty($sectionContext['examiner_name'])): ?>
                                · GV vấn đáp: <strong class="text-slate-800 dark:text-slate-200 font-semibold"><?= htmlE($sectionContext['examiner_name']) ?></strong>
                            <?php endif; ?>
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <a href="propose_topic.php?section_id=<?= (int)$selectedSectionId ?>"
                           class="inline-flex items-center gap-2 px-4 py-2.5 min-h-[44px] bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-semibold shadow-sm no-underline transition-colors">
                            <span class="material-symbols-outlined text-[18px] text-amber-500" aria-hidden="true">lightbulb</span>
                            Tự đề xuất đề tài cho lớp học phần
                        </a>
                        <?php if ($sectionReg && in_array((string)$sectionReg['status'], ['approved', 'in_progress', 'completed'], true)): ?>
                            <a href="submissions.php?reg_id=<?= (int)$sectionReg['id'] ?>"
                               class="inline-flex items-center gap-2 px-4 py-2.5 min-h-[44px] bg-blue-700 hover:bg-blue-600 text-white rounded-lg text-xs font-semibold shadow-sm no-underline transition-colors">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">timeline</span>
                                Báo cáo tiến độ
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-800">
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Quy mô nhóm</p>
                        <p class="text-sm font-semibold text-slate-900 dark:text-white m-0 tabular-nums">
                            <?= (int)$minTeam ?> – <?= (int)$maxTeam ?> sinh viên
                        </p>
                    </div>
                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-800">
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Cơ chế chấm điểm</p>
                        <p class="text-sm font-semibold text-slate-900 dark:text-white m-0 tabular-nums">
                            <?= ($sectionContext['grading_mode'] ?? 'SUPERVISOR_ONLY') === 'DUAL_EXAMINER'
                                ? '2 GV (GVHD ' . number_format((float)($sectionContext['supervisor_weight'] ?? 0.6) * 100, 0) . '% / VĐ ' . number_format((float)($sectionContext['examiner_weight'] ?? 0.4) * 100, 0) . '%)'
                                : 'GVHD chấm 100%' ?>
                        </p>
                    </div>
                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-800">
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Duyệt đề cương</p>
                        <p class="text-sm font-semibold <?= !empty($sectionContext['require_outline']) ? 'text-amber-700 dark:text-amber-300' : 'text-emerald-700 dark:text-emerald-300' ?> m-0">
                            <?= !empty($sectionContext['require_outline']) ? 'Bắt buộc trước nộp cuối' : 'Không bắt buộc (tùy chọn)' ?>
                        </p>
                    </div>
                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-800">
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Kế thừa liên học kỳ</p>
                        <p class="text-sm font-semibold text-slate-900 dark:text-white m-0">
                            <?= !empty($sectionContext['allow_lineage_inheritance']) ? 'Cho phép kế thừa ĐA cũ' : 'Độc lập trong kỳ' ?>
                        </p>
                    </div>
                </div>

                <!-- 4-Step Guided Progress Stepper -->
                <div class="mt-6 pt-5 border-t border-slate-100 dark:border-slate-800">
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400 m-0">Lộ trình thực hiện đồ án học phần</p>
                        <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 tabular-nums">
                            <?= count(array_filter($workflowSteps, static fn(array $st): bool => $st['state'] === 'done')) ?>/4 bước hoàn tất
                        </span>
                    </div>
                    <ol class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 list-none p-0 m-0">
                        <?php foreach ($workflowSteps as $st):
                            $isDone = $st['state'] === 'done';
                            $isActive = $st['state'] === 'active';
                        ?>
                        <li class="p-3.5 rounded-xl border flex items-center gap-3 min-w-0 <?= $isDone
                            ? 'bg-emerald-50 dark:bg-emerald-950/30 border-emerald-200 dark:border-emerald-800'
                            : ($isActive
                                ? 'bg-blue-50 dark:bg-blue-950/40 border-blue-200 dark:border-blue-800'
                                : 'bg-slate-50 dark:bg-slate-800/40 border-slate-200 dark:border-slate-800') ?>">
                            <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 text-xs font-semibold tabular-nums <?= $isDone
                                ? 'bg-emerald-600 text-white'
                                : ($isActive
                                    ? 'bg-blue-700 text-white'
                                    : 'bg-slate-200 dark:bg-slate-700 text-slate-600 dark:text-slate-300') ?>">
                                <?php if ($isDone): ?>
                                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">check</span>
                                <?php else: ?>
                                    <?= (int)$st['num'] ?>
                                <?php endif; ?>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-semibold text-slate-900 dark:text-white truncate m-0"><?= htmlE($st['title']) ?></p>
                                <p class="text-[11px] font-medium truncate m-0 <?= $isDone
                                    ? 'text-emerald-700 dark:text-emerald-300'
                                    : ($isActive ? 'text-blue-700 dark:text-blue-300' : 'text-slate-500 dark:text-slate-400') ?>">
                                    <?= htmlE($st['sub']) ?>
                                </p>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ol>
                </div>
            </section>

            <!-- Active Registration Banner (if student already registered in this section) -->
            <?php if ($sectionReg): ?>
            <section class="bento-card bg-white dark:bg-slate-900 p-6 sm:p-7 rounded-xl border border-blue-200 dark:border-blue-800 shadow-sm">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5">
                    <div class="space-y-2 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-1 rounded-md text-xs font-semibold <?= $sectionReg['status'] === 'approved' || $sectionReg['status'] === 'completed' || $sectionReg['status'] === 'in_progress'
                                ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                                : ($sectionReg['status'] === 'pending'
                                    ? 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300'
                                    : 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300') ?>">
                                <?= htmlE($regStatusLabelMap[(string)$sectionReg['status']] ?? (string)$sectionReg['status']) ?>
                            </span>
                            <?php if (!empty($sectionReg['group_code'])): ?>
                                <span class="px-2.5 py-1 rounded-md text-xs font-medium bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300 border border-blue-200 dark:border-blue-800">
                                    Nhóm <?= htmlE($sectionReg['group_code'] . ' — ' . ($sectionReg['group_name'] ?? '')) ?>
                                </span>
                            <?php endif; ?>
                            <?php if ($sectionReg['grading_status'] === 'finalized' && $sectionReg['final_score'] !== null): ?>
                                <span class="px-2.5 py-1 rounded-md text-xs font-semibold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 tabular-nums">
                                    Điểm chốt: <?= number_format((float)$sectionReg['final_score'], 2) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <h4 class="text-lg sm:text-xl font-semibold text-slate-900 dark:text-white font-headline m-0 break-words">
                            <?= htmlE($sectionReg['topic_title']) ?>
                        </h4>
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400 m-0">
                            GVHD: <?= htmlE(formatAcademicName($sectionReg['lecturer_rank'] ?? null, $sectionReg['lecturer_name'] ?? '')) ?>
                            · Đề cương: <strong class="text-slate-700 dark:text-slate-200 font-semibold"><?= htmlE($outlineStatusLabelMap[(string)($sectionReg['outline_status'] ?? 'none')] ?? (string)($sectionReg['outline_status'] ?? 'Chưa nộp')) ?></strong>
                            · Cuối kỳ: <strong class="text-slate-700 dark:text-slate-200 font-semibold"><?= htmlE($finalStatusLabelMap[(string)($sectionReg['final_submission_status'] ?? 'none')] ?? (string)$sectionReg['final_submission_status'] ?? 'Chưa nộp') ?></strong>
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                        <a href="my-registration.php?reg_id=<?= (int)$sectionReg['id'] ?>"
                           class="px-4 py-2.5 min-h-[44px] inline-flex items-center bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-semibold no-underline transition-colors">
                            Chi tiết hồ sơ #<?= (int)$sectionReg['id'] ?>
                        </a>
                        <a href="supervision-support.php?registration_id=<?= (int)$sectionReg['id'] ?>"
                           class="inline-flex items-center gap-1.5 px-4 py-2.5 min-h-[44px] bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-semibold no-underline transition-colors">
                            <span class="material-symbols-outlined text-[16px] text-blue-600 dark:text-blue-400" aria-hidden="true">support_agent</span>
                            <span>Hỗ trợ GVHD</span>
                        </a>
                        <?php if ($sectionReg['grading_status'] === 'finalized'): ?>
                            <a href="results.php?reg_id=<?= (int)$sectionReg['id'] ?>"
                               class="inline-flex items-center gap-1.5 px-4 py-2.5 min-h-[44px] bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold no-underline transition-colors">
                                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">verified</span>
                                <span>Xem bảng điểm</span>
                            </a>
                        <?php elseif (in_array((string)$sectionReg['status'], ['approved', 'in_progress', 'completed'], true)): ?>
                            <a href="#final-submit"
                               class="px-4 py-2.5 min-h-[44px] inline-flex items-center bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold no-underline transition-colors">
                                Nộp cuối kỳ
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if (count($lineageChain) > 1): ?>
                <div class="mt-5 pt-5 border-t border-slate-100 dark:border-slate-800">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-3">Chuỗi kế thừa liên học kỳ</p>
                    <div class="flex flex-wrap items-center gap-2">
                        <?php foreach ($lineageChain as $idx => $node): ?>
                            <?php if ($idx > 0): ?>
                                <span class="material-symbols-outlined text-slate-400 text-[18px]" aria-hidden="true">arrow_forward</span>
                            <?php endif; ?>
                            <div class="px-3.5 py-2 rounded-lg border text-xs <?= (int)$node['registration_id'] === (int)$sectionReg['id']
                                ? 'bg-blue-50 dark:bg-blue-950/60 border-blue-300 dark:border-blue-800 text-blue-800 dark:text-blue-300 font-semibold'
                                : 'bg-slate-50 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 font-medium' ?>">
                                <span><?= htmlE(($node['course_code'] ?? strtoupper((string)$node['topic_type'])) . ' · ' . ($node['topic_title'] ?? '')) ?></span>
                                <span class="text-[11px] opacity-75 ml-1">(<?= htmlE($node['round_name'] ?? '') ?>)</span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </section>
            <?php endif; ?>

            <!-- Team Management & Topics Split -->
            <div class="grid grid-cols-1 xl:grid-cols-12 gap-8 items-start">

                <!-- Left: Team Management Panel (5 cols) -->
                <section class="xl:col-span-5 bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 sm:p-7 rounded-xl shadow-sm space-y-5">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-medium text-blue-700 dark:text-blue-400 mb-1">Quản lý nhóm sinh viên</p>
                            <h3 class="text-lg sm:text-xl font-semibold text-slate-900 dark:text-white font-headline m-0">
                                <?= $isInGroup ? htmlE(($activeGroup['group_code'] ?? '') . ' — ' . ($activeGroup['group_name'] ?? '')) : 'Lập hoặc tham gia nhóm' ?>
                            </h3>
                        </div>
                        <span class="w-10 h-10 rounded-lg bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined" aria-hidden="true">groups</span>
                        </span>
                    </div>

                    <p id="groupActionFeedback" role="status" aria-live="polite" class="hidden text-xs font-medium p-3.5 rounded-lg border m-0"></p>

                    <?php if (!$isInGroup): ?>
                        <!-- Create Group Form -->
                        <form id="createGroupForm" class="p-5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 space-y-4">
                            <h4 class="text-sm font-semibold text-slate-900 dark:text-white m-0 flex items-center gap-2">
                                <span class="material-symbols-outlined text-[18px] text-blue-600" aria-hidden="true">group_add</span>
                                Tạo nhóm mới (làm nhóm trưởng)
                            </h4>
                            <div>
                                <label for="groupNameInput" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">Tên nhóm đồ án</label>
                                <input id="groupNameInput" name="group_name" type="text" required maxlength="150"
                                       placeholder="VD: Nhóm Alpha - Hệ thống Web"
                                       class="st-stu-control font-medium">
                            </div>
                            <div>
                                <label for="maxMembersInput" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">Số thành viên tối đa (<span class="tabular-nums"><?= (int)$minTeam ?>–<?= (int)$maxTeam ?></span>)</label>
                                <select id="maxMembersInput" name="max_members"
                                        class="st-stu-control font-medium">
                                    <?php for ($sz = $minTeam; $sz <= $maxTeam; $sz++): ?>
                                        <option value="<?= (int)$sz ?>" <?= $sz === $maxTeam ? 'selected' : '' ?>><?= (int)$sz ?> sinh viên</option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <button type="submit" class="w-full min-h-[44px] py-2.5 px-4 bg-blue-700 hover:bg-blue-600 text-white rounded-lg text-xs font-semibold cursor-pointer transition-colors border-0">
                                Tạo nhóm &amp; lấy mã mời
                            </button>
                        </form>

                        <!-- Join Group Form -->
                        <form id="joinGroupForm" class="p-5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 space-y-4">
                            <h4 class="text-sm font-semibold text-slate-900 dark:text-white m-0 flex items-center gap-2">
                                <span class="material-symbols-outlined text-[18px] text-emerald-600" aria-hidden="true">login</span>
                                Tham gia nhóm bằng mã mời
                            </h4>
                            <div>
                                <label for="joinCodeInput" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">Mã mời nhóm</label>
                                <input id="joinCodeInput" name="join_code" type="text" required maxlength="16"
                                       placeholder="VD: AB12CD"
                                       class="st-stu-control font-mono font-semibold uppercase">
                            </div>
                            <button type="submit" class="w-full min-h-[44px] py-2.5 px-4 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold cursor-pointer transition-colors border-0">
                                Tham gia nhóm
                            </button>
                        </form>
                    <?php else: ?>
                        <!-- Group Summary & Copy Join Code Pill (Light & Dark Design System v3) -->
                        <div class="p-5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Mã nhóm / Sĩ số</p>
                                    <p class="text-base font-semibold text-slate-900 dark:text-white m-0 tabular-nums">
                                        <span class="font-mono"><?= htmlE($activeGroup['group_code'] ?? '') ?></span> · <?= (int)$groupMemberCount ?>/<?= (int)($activeGroup['max_members'] ?? $maxTeam) ?> thành viên
                                    </p>
                                </div>
                                <span class="px-2.5 py-1 rounded-md text-xs font-medium border <?= $groupStatus === 'forming' ? 'bg-amber-50 dark:bg-amber-950/50 text-amber-800 dark:text-amber-300 border-amber-200 dark:border-amber-800' : 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800' ?>">
                                    <?= htmlE($groupStatusLabelMap[$groupStatus] ?? $groupStatus) ?>
                                </span>
                            </div>

                            <div class="flex items-center justify-between gap-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg px-4 py-3">
                                <div class="min-w-0">
                                    <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-0.5">Mã mời bạn cùng lớp</p>
                                    <p id="groupJoinCodeValue" class="text-sm font-mono font-semibold text-blue-700 dark:text-blue-400 m-0"><?= htmlE($activeGroup['join_code'] ?? '') ?></p>
                                </div>
                                <button type="button"
                                        id="copyJoinCodeBtn"
                                        data-join-code="<?= htmlE($activeGroup['join_code'] ?? '') ?>"
                                        class="px-3.5 py-2 min-h-[44px] bg-blue-700 hover:bg-blue-600 text-white rounded-lg text-xs font-semibold cursor-pointer border-0 flex items-center gap-1.5 shrink-0">
                                    <span class="material-symbols-outlined text-[15px]" aria-hidden="true">content_copy</span>
                                    <span id="copyJoinCodeLabel">Sao chép</span>
                                </button>
                            </div>
                        </div>

                        <!-- Active Members Table -->
                        <div class="overflow-x-auto no-scrollbar rounded-xl border border-slate-200 dark:border-slate-800">
                            <table class="w-full min-w-[680px] text-left border-collapse text-xs">
                                <thead>
                                    <tr class="border-b border-slate-100 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/40 text-xs font-semibold text-slate-500 dark:text-slate-400">
                                        <th class="py-3 px-4">Thành viên</th>
                                        <th class="py-3 px-4">MSSV</th>
                                        <th class="py-3 px-4 text-right">Vai trò</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                    <?php foreach ($groupMembersList as $member): ?>
                                    <tr>
                                        <td class="py-3.5 px-4 font-semibold text-slate-900 dark:text-white">
                                            <?= htmlE($member['full_name'] ?? '') ?>
                                        </td>
                                        <td class="py-3.5 px-4 font-mono tabular-nums text-slate-500 dark:text-slate-400">
                                            <?= htmlE($member['username'] ?? '') ?>
                                        </td>
                                        <td class="py-3.5 px-4 text-right">
                                            <?php if (($member['role'] ?? '') === 'leader'): ?>
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 text-xs font-medium">
                                                    <span class="material-symbols-outlined text-[13px]" aria-hidden="true">star</span> Nhóm trưởng
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-xs font-medium">
                                                    Thành viên
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php if ($groupStatus === 'forming'): ?>
                            <button type="button" id="leaveGroupBtn"
                                    class="w-full min-h-[44px] py-2.5 bg-rose-50 dark:bg-rose-950/40 hover:bg-rose-100 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800 rounded-lg text-xs font-semibold cursor-pointer transition-colors">
                                Rời nhóm hiện tại
                            </button>
                        <?php endif; ?>
                    <?php endif; ?>
                </section>

                <!-- Right: Topics List for Section (7 cols) -->
                <section class="xl:col-span-7 space-y-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-medium text-blue-700 dark:text-blue-400 mb-1">Kho đề tài lớp học phần</p>
                            <h3 class="text-lg sm:text-xl font-semibold text-slate-900 dark:text-white font-headline m-0 tabular-nums">
                                Danh sách đề tài mở (<?= count($sectionTopics) ?>)
                            </h3>
                        </div>
                        <?php if ($registerBlockerReason !== ''): ?>
                            <span class="px-3.5 py-2 rounded-lg bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-300 text-xs font-medium">
                                <?= htmlE($registerBlockerReason) ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <?php if (empty($sectionTopics)): ?>
                        <div class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-10 rounded-xl text-center shadow-sm">
                            <span class="material-symbols-outlined text-4xl text-slate-400 mb-3" aria-hidden="true">topic</span>
                            <h4 class="text-base font-semibold text-slate-800 dark:text-white mb-2">Chưa có đề tài mở trong lớp học phần</h4>
                            <p class="text-sm text-slate-500 dark:text-slate-400 mb-6">Bạn có thể đợi Giảng viên mở đề tài hoặc tự đề xuất đề tài cho lớp học phần này.</p>
                            <a href="propose_topic.php?section_id=<?= (int)$selectedSectionId ?>" class="inline-flex items-center gap-2 px-5 py-2.5 min-h-[44px] bg-blue-700 hover:bg-blue-600 text-white rounded-lg text-xs font-semibold no-underline">
                                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">lightbulb</span> Tự đề xuất đề tài
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <?php foreach ($sectionTopics as $topic):
                                $tId = (int)$topic->getId();
                                $usedSlots = RegistrationBridge::getTopicOccupiedSlots($tId);
                                $maxSlots = $topic->getMaxSlots();
                                $isFull = $usedSlots >= $maxSlots;
                                $lecName = $topicLecturers[$topic->getLecturerId()] ?? 'Giảng viên';
                            ?>
                            <article class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-xl shadow-sm flex flex-col justify-between gap-5">
                                <div class="space-y-3">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="px-2.5 py-1 rounded-md bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800 text-xs font-medium">
                                            Đồ án học phần
                                        </span>
                                        <span class="px-2.5 py-1 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-medium tabular-nums">
                                            <?= (int)$usedSlots ?>/<?= (int)$maxSlots ?> nhóm/SV
                                        </span>
                                    </div>
                                    <h4 class="text-base font-semibold text-slate-900 dark:text-white leading-snug m-0">
                                        <?= htmlE($topic->getTitle()) ?>
                                    </h4>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed line-clamp-3 m-0">
                                        <?= nl2br(htmlE($topic->getDescription())) ?>
                                    </p>
                                    <p class="text-xs font-medium text-slate-700 dark:text-slate-300 m-0">
                                        GVHD: <?= htmlE($lecName) ?>
                                    </p>
                                </div>

                                <form method="POST" action="course-projects.php?section_id=<?= (int)$selectedSectionId ?>" class="pt-4 border-t border-slate-100 dark:border-slate-800 space-y-3">
                                    <?= CsrfManager::getFieldHtml() ?>
                                    <input type="hidden" name="register_course_topic" value="1">
                                    <input type="hidden" name="section_id" value="<?= (int)$selectedSectionId ?>">
                                    <input type="hidden" name="topic_id" value="<?= (int)$tId ?>">
                                    <input type="hidden" name="group_id" value="<?= $isInGroup ? (int)$activeGroup['id'] : 0 ?>">

                                    <?php if (!empty($sectionContext['allow_lineage_inheritance']) && !empty($lineageCandidates)): ?>
                                    <div class="min-w-0">
                                        <?php $parentSelectId = 'parent_reg_' . (int)$tId; ?>
                                        <label for="<?= $parentSelectId ?>" class="block text-xs font-medium text-slate-500 dark:text-slate-400 mb-1.5">
                                            Kế thừa từ đồ án đã hoàn tất (tùy chọn)
                                        </label>
                                        <select id="<?= $parentSelectId ?>" name="parent_registration_id" class="st-stu-control truncate font-medium">
                                            <option value="0">-- Đề tài độc lập (Không kế thừa) --</option>
                                            <?php foreach ($lineageCandidates as $cand): ?>
                                                <?php
                                                $candTitle = (string)($cand['topic_title'] ?? '');
                                                if (function_exists('mb_strimwidth')) {
                                                    $candTitle = mb_strimwidth($candTitle, 0, 50, '…', 'UTF-8');
                                                }
                                                ?>
                                                <option value="<?= (int)$cand['registration_id'] ?>">
                                                    <?= htmlE(($cand['course_code'] ?? strtoupper((string)$cand['topic_type'])) . ' · ' . $candTitle . ' (' . ($cand['round_name'] ?? '') . ')') ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <?php endif; ?>

                                    <button type="submit"
                                            <?= (!$canRegisterTopic || $isFull) ? 'disabled' : '' ?>
                                            class="w-full min-h-[44px] py-2.5 rounded-lg text-xs font-semibold transition-colors border-0 <?= ($canRegisterTopic && !$isFull)
                                                ? 'bg-blue-700 hover:bg-blue-600 text-white cursor-pointer shadow-sm'
                                                : 'bg-slate-100 dark:bg-slate-800 text-slate-400 cursor-not-allowed' ?>">
                                        <?= $isFull ? 'Đã hết chỉ tiêu' : 'Đăng ký đề tài' ?>
                                    </button>
                                </form>
                            </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
            </div>

            <!-- Final Submission Section (#final-submit) for Approved Course Project -->
            <?php if ($sectionReg && in_array((string)$sectionReg['status'], ['approved', 'in_progress', 'completed'], true)): ?>
            <section id="final-submit" class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 sm:p-8 rounded-2xl shadow-sm space-y-6">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-5">
                    <div>
                        <p class="text-xs font-medium text-emerald-700 dark:text-emerald-300 mb-1">Nghiệm thu cuối kỳ học phần</p>
                        <h3 class="text-xl font-semibold text-slate-900 dark:text-white font-headline m-0">
                            Nộp sản phẩm cuối kỳ &amp; chứng thực TSA
                        </h3>
                        <p class="text-xs font-normal text-slate-500 dark:text-slate-400 mt-1 mb-0">
                            <?= (int)$sectionReg['require_outline'] === 1
                                ? 'Lớp học phần này yêu cầu Đề cương được duyệt trước khi nộp bài cuối kỳ.'
                                : 'Lớp học phần này không bắt buộc duyệt Đề cương; bạn có thể nộp thẳng sản phẩm cuối kỳ (.ZIP).' ?>
                        </p>
                    </div>
                    <?php if (!empty($groupTeammates)): ?>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Nhóm thực hiện:</span>
                        <?php foreach ($groupTeammates as $mate): ?>
                            <span class="px-2.5 py-1 rounded-md bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800 text-xs font-medium">
                                <?= htmlE(($mate['full_name'] ?? '') . ' (' . ($mate['username'] ?? '') . ')') ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                    <!-- Upload Form / Gate Status (6 cols) -->
                    <div class="lg:col-span-6">
                        <?php if ($isFinalReadOnly): ?>
                            <div class="p-6 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 text-center space-y-2">
                                <span class="material-symbols-outlined text-3xl text-emerald-600" aria-hidden="true">verified</span>
                                <h4 class="text-base font-semibold text-emerald-900 dark:text-emerald-200 m-0">Hồ sơ đã hoàn tất / chốt điểm</h4>
                                <p class="text-xs font-normal text-emerald-700 dark:text-emerald-400 m-0">Chỉ được xem lịch sử bản nộp; không thể nộp lại.</p>
                            </div>
                        <?php elseif ($outlineBlocksFinal): ?>
                            <div class="p-6 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 space-y-4">
                                <div class="flex items-center gap-3">
                                    <span class="material-symbols-outlined text-2xl text-amber-600" aria-hidden="true">lock_clock</span>
                                    <div>
                                        <h4 class="text-base font-semibold text-amber-900 dark:text-amber-200 m-0">Cần duyệt đề cương trước khi nộp</h4>
                                        <p class="text-xs text-amber-700 dark:text-amber-400 m-0">Trạng thái đề cương hiện tại: <strong><?= htmlE($outlineStatusLabelMap[(string)($sectionReg['outline_status'] ?? 'none')] ?? (string)($sectionReg['outline_status'] ?? 'Chưa nộp')) ?></strong></p>
                                    </div>
                                </div>
                                <a href="my-registration.php?reg_id=<?= (int)$sectionReg['id'] ?>" class="inline-flex items-center gap-2 px-4 py-2.5 min-h-[44px] bg-amber-600 hover:bg-amber-700 text-white rounded-lg text-xs font-semibold no-underline">
                                    Đi tới trang nộp đề cương
                                </a>
                            </div>
                        <?php elseif (in_array((string)($sectionReg['final_submission_status'] ?? ''), ['submitted', 'approved'], true)): ?>
                            <div class="p-6 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 text-center space-y-3">
                                <span class="material-symbols-outlined text-4xl <?= $sectionReg['final_submission_status'] === 'approved' ? 'text-emerald-500' : 'text-amber-500' ?>" aria-hidden="true">
                                    <?= $sectionReg['final_submission_status'] === 'approved' ? 'task_alt' : 'hourglass_top' ?>
                                </span>
                                <h4 class="text-base font-semibold text-slate-900 dark:text-white m-0">
                                    <?= $sectionReg['final_submission_status'] === 'approved' ? 'Sản phẩm cuối kỳ đã được phê duyệt' : 'Sản phẩm cuối kỳ đang chờ Giảng viên duyệt' ?>
                                </h4>
                                <p class="text-xs font-normal text-slate-500 dark:text-slate-400 m-0">
                                    Trạng thái: <strong><?= htmlE($finalStatusLabelMap[(string)($sectionReg['final_submission_status'] ?? 'none')] ?? (string)$sectionReg['final_submission_status']) ?></strong>
                                </p>
                            </div>
                        <?php else: ?>
                            <form method="POST" action="course-projects.php?section_id=<?= (int)$selectedSectionId ?>#final-submit" enctype="multipart/form-data" class="space-y-4">
                                <?= CsrfManager::getFieldHtml() ?>
                                <input type="hidden" name="submit_course_final" value="1">
                                <input type="hidden" name="section_id" value="<?= (int)$selectedSectionId ?>">
                                <input type="hidden" name="registration_id" value="<?= (int)$sectionReg['id'] ?>">

                                <div>
                                    <label for="courseFinalZip" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-2">
                                        Tệp sản phẩm &amp; báo cáo (.ZIP, tối đa 50MB)
                                    </label>
                                    <div class="relative group">
                                        <input id="courseFinalZip" type="file" name="final_zip" accept=".zip" required
                                               class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10">
                                        <div class="border-2 border-dashed border-slate-300 dark:border-slate-700 rounded-xl p-7 text-center bg-slate-50 dark:bg-slate-800/40 transition-colors">
                                            <span class="material-symbols-outlined text-3xl text-slate-400 group-hover:text-blue-600 mb-2" aria-hidden="true">cloud_upload</span>
                                            <p id="courseFinalFileLabel" class="text-sm font-semibold text-slate-700 dark:text-slate-200 m-0">Kéo thả hoặc nhấn để chọn tệp .ZIP</p>
                                            <p class="text-xs font-normal text-slate-500 dark:text-slate-400 mt-1 mb-0">Bắt buộc có báo cáo PDF + mã nguồn</p>
                                        </div>
                                    </div>
                                </div>

                                <div>
                                    <label for="courseFinalNote" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-2">
                                        Ghi chú sản phẩm
                                    </label>
                                    <textarea id="courseFinalNote" name="note" rows="3"
                                              placeholder="Mô tả ngắn gọn tính năng đã hoàn thành hoặc hướng dẫn chạy..."
                                              class="st-stu-control"></textarea>
                                </div>

                                <button type="submit" class="w-full min-h-[44px] py-3 bg-blue-700 hover:bg-blue-600 text-white rounded-lg text-xs font-semibold cursor-pointer transition-colors border-0 flex items-center justify-center gap-2 shadow-sm">
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">gavel</span>
                                    Xác thực TSA &amp; nộp cuối kỳ
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <!-- Submission History & TSA / Winnowing Metadata (6 cols) -->
                    <div class="lg:col-span-6 space-y-4">
                        <h4 class="text-xs font-semibold text-slate-500 dark:text-slate-400 m-0 tabular-nums">
                            Lịch sử bản nộp cuối kỳ (<?= count($groupSubmissions) ?>)
                        </h4>

                        <?php if (empty($groupSubmissions)): ?>
                            <div class="st-empty-dashed">
                                <p class="text-sm font-medium m-0">Chưa có bản nộp cuối kỳ nào cho hồ sơ/nhóm này.</p>
                            </div>
                        <?php else: ?>
                            <div class="space-y-4">
                                <?php foreach ($groupSubmissions as $sub): ?>
                                <div class="p-5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 space-y-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <p class="text-sm font-semibold text-slate-900 dark:text-white truncate m-0">
                                                <?= htmlE($sub['file_name'] ?? 'final_submission.zip') ?>
                                            </p>
                                            <p class="text-xs font-normal text-slate-500 dark:text-slate-400 m-0 tabular-nums">
                                                Người nộp: <?= htmlE(($sub['submitter_name'] ?? '') . ' (' . ($sub['submitter_code'] ?? '') . ')') ?> · <?= htmlE(date('H:i d/m/Y', strtotime((string)$sub['submitted_at']))) ?>
                                            </p>
                                        </div>
                                        <span class="px-2.5 py-1 rounded-md text-xs font-medium bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200">
                                            <?= htmlE($finalStatusLabelMap[(string)($sub['status'] ?? 'pending')] ?? (string)($sub['status'] ?? 'Chờ duyệt')) ?>
                                        </span>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-xs">
                                        <div class="p-3 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
                                            <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">SHA-256 / Hash</p>
                                            <p class="font-mono text-[11px] font-medium text-slate-700 dark:text-slate-300 break-all m-0">
                                                <?= !empty($sub['copyright_hash']) ? htmlE($sub['copyright_hash']) : 'Chưa ghi nhận' ?>
                                            </p>
                                        </div>
                                        <div class="p-3 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
                                            <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">TSA Serial</p>
                                            <p class="font-mono text-[11px] font-medium text-blue-700 dark:text-blue-400 break-all m-0">
                                                <?= !empty($sub['tsa_serial']) ? htmlE($sub['tsa_serial']) : 'Chưa cấp' ?>
                                            </p>
                                        </div>
                                        <div class="p-3 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
                                            <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Winnowing</p>
                                            <p class="text-sm font-semibold tabular-nums <?= $sub['plagiarism_score'] === null ? 'text-slate-500' : ((float)$sub['plagiarism_score'] > 30 ? 'text-rose-600' : 'text-emerald-600') ?> m-0">
                                                <?= $sub['plagiarism_score'] !== null ? number_format((float)$sub['plagiarism_score'], 2) . '%' : 'Chưa quét' ?>
                                            </p>
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap items-center justify-end gap-2">
                                        <a href="copyright-certificate.php?id=<?= (int)$sub['id'] ?>" target="_blank"
                                           class="inline-flex items-center gap-1.5 px-3.5 py-2 min-h-[44px] bg-blue-700 hover:bg-blue-600 text-white rounded-lg text-xs font-semibold no-underline">
                                            <span class="material-symbols-outlined text-[15px]" aria-hidden="true">military_tech</span>
                                            Chứng chỉ bản quyền
                                        </a>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </section>
            <?php endif; ?>

        <?php endif; ?>
    </main>

    <?php include '../includes/student_footer.php'; ?>

    <script>
    (function () {
        const csrfToken = <?= json_encode($csrfJsonToken, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const selectedSectionId = <?= (int)$selectedSectionId ?>;
        const feedbackEl = document.getElementById('groupActionFeedback');

        function showFeedback(message, isSuccess) {
            if (!feedbackEl) return;
            feedbackEl.textContent = message;
            feedbackEl.className = isSuccess
                ? 'text-xs font-medium p-3.5 rounded-lg border bg-emerald-50 border-emerald-200 text-emerald-800 m-0'
                : 'text-xs font-medium p-3.5 rounded-lg border bg-rose-50 border-rose-200 text-rose-800 m-0';
            feedbackEl.classList.remove('hidden');
        }

        async function postGroupAction(params) {
            const body = new URLSearchParams();
            body.append('csrf_token', csrfToken);
            body.append('section_id', String(selectedSectionId));
            Object.keys(params).forEach(function (key) {
                if (params[key] !== null && params[key] !== undefined) {
                    body.append(key, String(params[key]));
                }
            });

            const res = await fetch('../api/student/project_group.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: body.toString()
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                throw new Error((data && data.message) ? data.message : 'Không thể xử lý yêu cầu nhóm.');
            }
            return data;
        }

        const createForm = document.getElementById('createGroupForm');
        if (createForm) {
            createForm.addEventListener('submit', async function (event) {
                event.preventDefault();
                const groupName = document.getElementById('groupNameInput')?.value || '';
                const maxMembers = document.getElementById('maxMembersInput')?.value || '';
                try {
                    const data = await postGroupAction({
                        action: 'create',
                        group_name: groupName,
                        max_members: maxMembers
                    });
                    showFeedback(data.message || 'Tạo nhóm thành công.', true);
                    window.location.reload();
                } catch (err) {
                    showFeedback(err.message || 'Lỗi tạo nhóm.', false);
                }
            });
        }

        const joinForm = document.getElementById('joinGroupForm');
        if (joinForm) {
            joinForm.addEventListener('submit', async function (event) {
                event.preventDefault();
                const joinCode = document.getElementById('joinCodeInput')?.value || '';
                try {
                    const data = await postGroupAction({
                        action: 'join',
                        join_code: joinCode
                    });
                    showFeedback(data.message || 'Tham gia nhóm thành công.', true);
                    window.location.reload();
                } catch (err) {
                    showFeedback(err.message || 'Lỗi tham gia nhóm.', false);
                }
            });
        }

        const leaveBtn = document.getElementById('leaveGroupBtn');
        if (leaveBtn) {
            leaveBtn.addEventListener('click', async function () {
                if (!window.confirm('Bạn có chắc chắn muốn rời nhóm đồ án hiện tại không?')) {
                    return;
                }
                try {
                    const data = await postGroupAction({ action: 'leave' });
                    showFeedback(data.message || 'Đã rời nhóm.', true);
                    window.location.reload();
                } catch (err) {
                    showFeedback(err.message || 'Không thể rời nhóm.', false);
                }
            });
        }

        const copyBtn = document.getElementById('copyJoinCodeBtn');
        const copyLabel = document.getElementById('copyJoinCodeLabel');
        if (copyBtn && copyLabel) {
            copyBtn.addEventListener('click', async function () {
                const code = copyBtn.getAttribute('data-join-code') || '';
                if (!code) return;
                try {
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        await navigator.clipboard.writeText(code);
                    }
                    copyLabel.textContent = 'Đã sao chép';
                    setTimeout(function () {
                        copyLabel.textContent = 'Sao chép';
                    }, 1800);
                } catch (e) {
                    copyLabel.textContent = code;
                }
            });
        }

        const openWsBtn = document.getElementById('openWorkspaceBtn');
        if (openWsBtn) {
            openWsBtn.addEventListener('click', async function () {
                const regId = parseInt(openWsBtn.getAttribute('data-reg-id') || '0', 10);
                const secId = parseInt(openWsBtn.getAttribute('data-section-id') || '0', 10);
                const body = new URLSearchParams();
                body.append('csrf_token', csrfToken);
                if (regId > 0) body.append('registration_id', String(regId));
                if (secId > 0) body.append('section_id', String(secId));

                try {
                    const res = await fetch('../api/student/workspace_switch.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: body.toString()
                    });
                    const data = await res.json();
                    if (res.ok && data && data.success) {
                        window.location.href = regId > 0
                            ? ('my-registration.php?reg_id=' + encodeURIComponent(String(regId)))
                            : 'my-registration.php';
                    } else {
                        showFeedback((data && data.message) ? data.message : 'Không thể chuyển workspace.', false);
                    }
                } catch (err) {
                    showFeedback('Lỗi kết nối khi chuyển không gian làm việc.', false);
                }
            });
        }

        const finalZipInput = document.getElementById('courseFinalZip');
        const finalFileLabel = document.getElementById('courseFinalFileLabel');
        if (finalZipInput && finalFileLabel) {
            finalZipInput.addEventListener('change', function () {
                const f = finalZipInput.files && finalZipInput.files[0];
                finalFileLabel.textContent = f ? f.name : 'Kéo thả hoặc nhấn để chọn tệp .ZIP';
            });
        }
    })();
    </script>
</body>
</html>
