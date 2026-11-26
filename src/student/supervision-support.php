<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';

use SmartThesis\Modules\SupervisionSupport\Domain\SupervisionSupportPolicy;
use SmartThesis\Modules\SupervisionSupport\Presentation\SupervisionSupportBridge;
use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

checkRole('student');

$studentId = (int)currentUser();
$repo = SupervisionSupportBridge::repository();
$flashSuccess = null;
$flashError = null;

// Allow valid tabs: contact, support, feedback
$activeTab = isset($_GET['tab']) ? trim((string)$_GET['tab']) : 'contact';
if (!in_array($activeTab, ['contact', 'support', 'feedback'], true)) {
    $activeTab = 'contact';
}

$csrfToken = CsrfManager::generateToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        if (file_exists(__DIR__ . '/../includes/error_page.php')) {
            require_once __DIR__ . '/../includes/error_page.php';
            render_error_page(403, 'Phiên làm việc hết hạn', 'Lỗi bảo mật: Phiên làm việc không hợp lệ. Vui lòng tải lại trang.', BASE_URL . '/student/supervision-support.php');
        }
        http_response_code(403);
        exit('Lỗi bảo mật: Phiên làm việc không hợp lệ. Vui lòng tải lại trang.');
    }
    $action = trim((string)($_POST['action'] ?? ''));
    $registrationId = (int)($_POST['registration_id'] ?? 0);

    try {
        if ($action === 'submit_feedback') {
            $activeTab = 'feedback';
            $ratings = [
                'contactability'       => (int)($_POST['contactability'] ?? 0),
                'response_speed'       => (int)($_POST['response_speed'] ?? 0),
                'guidance_quality'     => (int)($_POST['guidance_quality'] ?? 0),
                'feedback_detail'      => (int)($_POST['feedback_detail'] ?? 0),
                'respect_and_attitude' => (int)($_POST['respect_and_attitude'] ?? 0),
            ];
            $comment = trim((string)($_POST['comment'] ?? ''));
            $workType = trim((string)($_POST['work_type'] ?? 'GRADUATION_PROJECT'));
            $confidential = isset($_POST['confidential_identity']) && (string)$_POST['confidential_identity'] === '1';
            $repo->submitSupervisorFeedback($studentId, $registrationId, $workType, $ratings, $comment, $confidential);
            $flashSuccess = 'Đã lưu đánh giá chất lượng hướng dẫn vào e-Profile.';
        } elseif ($action === 'create_contact_request') {
            $activeTab = 'contact';
            $topicType = trim((string)($_POST['topic_type'] ?? 'TOPIC_DIRECTION'));
            $channel = trim((string)($_POST['channel'] ?? 'SMART_THESIS_PORTAL'));
            $subject = trim((string)($_POST['subject'] ?? ''));
            $message = trim((string)($_POST['message'] ?? ''));
            $workType = trim((string)($_POST['work_type'] ?? 'GRADUATION_PROJECT'));
            $recordId = $repo->createContactRequest($studentId, $registrationId, $topicType, $channel, $subject, $message, $workType);
            $due = SupervisionSupportPolicy::calculateResponseDeadline('now', 3);
            $flashSuccess = 'Đã gửi yêu cầu trao đổi (Mã REQ-' . $recordId . '). Thời hạn phản hồi dự kiến đến ' . date('d/m/Y H:i', strtotime($due)) . ' (3 ngày làm việc).';
        } elseif ($action === 'confirm_contact_resolved') {
            $activeTab = 'contact';
            $recordId = (int)($_POST['record_id'] ?? 0);
            $repo->confirmContactRequestResolved($recordId, $studentId);
            $flashSuccess = 'Đã xác nhận hoàn tất trao đổi với giảng viên.';
        } elseif ($action === 'create_support_case') {
            $activeTab = 'support';
            $workType = trim((string)($_POST['work_type'] ?? 'GRADUATION_PROJECT'));
            $issueCategory = trim((string)($_POST['issue_category'] ?? 'UNREACHABLE_SUPERVISOR'));
            $description = trim((string)($_POST['description'] ?? ''));
            $confidential = isset($_POST['confidential_identity']) && $_POST['confidential_identity'] === '1';
            $urgentBypass = isset($_POST['urgent_bypass']) && $_POST['urgent_bypass'] === '1';
            $urgentReason = $urgentBypass ? trim((string)($_POST['urgent_reason'] ?? 'DEADLINE_WITHIN_72H')) : 'NONE';
            $evidenceSummary = trim((string)($_POST['evidence_summary'] ?? ''));
            $evidenceRef = trim((string)($_POST['evidence_ref'] ?? ''));
            $linkedContactId = !empty($_POST['linked_contact_id']) ? (int)$_POST['linked_contact_id'] : null;

            $caseId = $repo->createSupportCase(
                $studentId,
                $registrationId,
                $workType,
                $issueCategory,
                $urgentReason,
                $description,
                $evidenceSummary,
                $evidenceRef,
                $confidential,
                $linkedContactId
            );
            $flashSuccess = 'Đã gửi yêu cầu can thiệp học vụ (Mã CASE-' . $caseId . '). Cán bộ độc lập của Khoa sẽ xác minh và hỗ trợ xử lý.';
        } elseif ($action === 'appeal_support_case') {
            $activeTab = 'support';
            $caseRecordId = (int)($_POST['case_record_id'] ?? 0);
            $appealReason = trim((string)($_POST['appeal_reason'] ?? ''));
            $repo->requestCaseAppeal($caseRecordId, $studentId, 'student', $appealReason);
            $flashSuccess = 'Đã gửi yêu cầu xem xét lại kết quả xử lý lên Ban Chủ nhiệm Khoa.';
        }
    } catch (\Throwable $e) {
        $flashError = $e->getMessage();
    }
}

$assignments = SupervisionSupportBridge::studentActiveAssignments($studentId);
$records = SupervisionSupportBridge::studentRecords($studentId);
$contactRequests = $records['contact_requests'] ?? [];
$feedbacks = $records['feedbacks'] ?? [];
$supportCases = $records['support_cases'] ?? [];

$activeWorkspace = function_exists('resolveCurrentStudentWorkspace') ? resolveCurrentStudentWorkspace() : null;
$defaultRegId = (int)($assignments[0]['registration_id'] ?? 0);
$defaultInternshipId = (int)($assignments[0]['internship_id'] ?? 0);
if (!isset($_GET['registration_id']) && !isset($_GET['internship_id']) && !empty($activeWorkspace['registration_id'])) {
    $wsRegId = (int)$activeWorkspace['registration_id'];
    foreach ($assignments as $a) {
        if ((int)$a['registration_id'] === $wsRegId) {
            $defaultRegId = $wsRegId;
            $defaultInternshipId = (int)($a['internship_id'] ?? 0);
            break;
        }
    }
}
$selectedRegId = isset($_GET['registration_id']) ? (int)$_GET['registration_id'] : $defaultRegId;
$selectedInternshipId = isset($_GET['internship_id']) ? (int)$_GET['internship_id'] : $defaultInternshipId;
$selectedAssignment = null;
foreach ($assignments as $a) {
    if ($selectedRegId > 0 && (int)$a['registration_id'] === $selectedRegId) {
        $selectedAssignment = $a;
        break;
    }
    if ($selectedRegId === 0 && $selectedInternshipId > 0 && (int)($a['internship_id'] ?? 0) === $selectedInternshipId) {
        $selectedAssignment = $a;
        break;
    }
}
if (!$selectedAssignment && !empty($assignments)) {
    $selectedAssignment = $assignments[0];
    $selectedRegId = (int)($selectedAssignment['registration_id'] ?? 0);
    $selectedInternshipId = (int)($selectedAssignment['internship_id'] ?? 0);
}
$isPureB2bUnlinked = $selectedAssignment !== null && !empty($selectedAssignment['is_pure_b2b']) && (int)($selectedAssignment['registration_id'] ?? 0) <= 0;

$formatOptionLabel = static function (array $item): string {
    $wt = (string)($item['work_type'] ?? 'GRADUATION_PROJECT');
    if ($wt === 'COURSE_PROJECT') {
        $code = trim((string)($item['course_code'] ?? ''));
        $prefix = $code !== '' ? $code : 'ĐA HP';
    } elseif ($wt === 'GRADUATION_INTERNSHIP') {
        $prefix = 'TTTN';
    } else {
        $prefix = 'KLTN';
    }
    $title = trim((string)($item['topic_title'] ?? ''));
    if (function_exists('mb_strimwidth')) {
        $title = mb_strimwidth($title, 0, 56, '…', 'UTF-8');
    } elseif (strlen($title) > 56) {
        $title = substr($title, 0, 53) . '...';
    }
    return '[' . $prefix . '] ' . $title;
};

$workTypeBadgeClass = static function (string $workType): string {
    return match ($workType) {
        'COURSE_PROJECT' => 'text-blue-700 dark:text-blue-300 bg-blue-50 dark:bg-blue-950/60 border-blue-200 dark:border-blue-800',
        'GRADUATION_INTERNSHIP' => 'text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/60 border-emerald-200 dark:border-emerald-800',
        default => 'text-blue-700 dark:text-blue-300 bg-blue-50 dark:bg-blue-950/60 border-blue-200 dark:border-blue-800',
    };
};

$pendingContactCount = 0;
$overdueContactCount = 0;
foreach ($contactRequests as $cr) {
    if (($cr['status'] ?? '') === 'PENDING_RESPONSE') {
        $pendingContactCount++;
        if (!empty($cr['is_overdue'])) {
            $overdueContactCount++;
        }
    }
}
$activeCaseCount = count($supportCases);
$feedbackCount = count($feedbacks);

$page_title = 'Hỗ trợ Hướng dẫn & Đánh giá | Smart-Thesis';
?>
<!DOCTYPE html>
<html lang="vi" class="scroll-smooth">
<head>
    <?php include __DIR__ . '/../includes/student_header.php'; ?>
    <style>
        .star-rating-btn.active svg,
        .star-rating-btn.hovered svg {
            fill: #f59e0b;
            color: #f59e0b;
        }
        .star-rating-btn svg {
            fill: #e2e8f0;
            color: #cbd5e1;
            transition: fill 0.15s cubic-bezier(0.22, 1, 0.36, 1), color 0.15s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .dark .star-rating-btn svg {
            fill: #334155;
            color: #475569;
        }
    </style>
</head>
<body class="text-slate-800 dark:text-slate-200 antialiased min-h-screen flex flex-col bg-slate-50 dark:bg-slate-950 transition-colors duration-150 font-body">
<?php include __DIR__ . '/../includes/student_navbar.php'; ?>

<main class="flex-1 container mx-auto px-4 sm:px-6 py-6 pb-28 md:pb-12 max-w-[1240px] space-y-6">

    <!-- UNIFIED SYSTEM HEADER -->
    <header class="st-page-head">
        <div class="min-w-0">
            <p class="text-xs font-medium text-blue-700 dark:text-blue-400 flex items-center gap-1.5 mb-1.5">
                <span class="w-2 h-2 rounded-full bg-blue-600 dark:bg-blue-400" aria-hidden="true"></span>
                <span>Học vụ và quyền lợi sinh viên &bull; Hỗ trợ hướng dẫn</span>
            </p>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">
                Đánh giá hướng dẫn và hỗ trợ sinh viên
            </h1>
            <p class="text-slate-500 dark:text-slate-400 mt-1.5 mb-0 font-normal text-sm max-w-3xl leading-relaxed">
                Kênh chính thức bảo vệ quyền lợi học tập, theo dõi phản hồi hướng dẫn (SLA 3 ngày làm việc) và gửi yêu cầu can thiệp học vụ bảo mật.
            </p>
        </div>
        <a href="e-profile.php" class="inline-flex items-center gap-2 px-4 py-2.5 min-h-[44px] bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 rounded-lg font-semibold text-xs hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors shadow-sm no-underline shrink-0">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">account_circle</span>
            <span>Về e-Profile</span>
        </a>
    </header>

    <!-- 4-CELL STATUS SUMMARY STRIP -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5" aria-label="Tổng quan tương tác hướng dẫn">
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl px-3.5 py-2.5 shadow-sm">
            <div class="flex items-center gap-1.5 text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">
                <span class="w-1.5 h-1.5 rounded-full shrink-0 <?= $pendingContactCount > 0 ? 'bg-blue-600' : 'bg-slate-400' ?>" aria-hidden="true"></span>
                <span>1. Chờ phản hồi</span>
            </div>
            <p class="text-base font-semibold font-mono tabular-nums text-slate-900 dark:text-white m-0"><?= (int)$pendingContactCount ?></p>
        </div>
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl px-3.5 py-2.5 shadow-sm">
            <div class="flex items-center gap-1.5 text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">
                <span class="w-1.5 h-1.5 rounded-full shrink-0 <?= $overdueContactCount > 0 ? 'bg-rose-600' : 'bg-emerald-600' ?>" aria-hidden="true"></span>
                <span>2. Quá hạn SLA</span>
            </div>
            <p class="text-base font-semibold font-mono tabular-nums <?= $overdueContactCount > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-900 dark:text-white' ?> m-0"><?= (int)$overdueContactCount ?></p>
        </div>
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl px-3.5 py-2.5 shadow-sm">
            <div class="flex items-center gap-1.5 text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">
                <span class="w-1.5 h-1.5 rounded-full shrink-0 <?= $activeCaseCount > 0 ? 'bg-amber-500' : 'bg-slate-400' ?>" aria-hidden="true"></span>
                <span>3. Can thiệp học vụ</span>
            </div>
            <p class="text-base font-semibold font-mono tabular-nums text-slate-900 dark:text-white m-0"><?= (int)$activeCaseCount ?></p>
        </div>
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl px-3.5 py-2.5 shadow-sm">
            <div class="flex items-center gap-1.5 text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">
                <span class="w-1.5 h-1.5 rounded-full shrink-0 <?= $feedbackCount > 0 ? 'bg-emerald-600' : 'bg-slate-400' ?>" aria-hidden="true"></span>
                <span>4. Đánh giá định kỳ</span>
            </div>
            <p class="text-base font-semibold font-mono tabular-nums text-slate-900 dark:text-white m-0"><?= (int)$feedbackCount ?></p>
        </div>
    </div>

    <!-- ACTIVE CONTEXT BENTO BANNER -->
    <div id="supervisionContextCard" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-5 sm:p-6 shadow-sm overflow-hidden">
        <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-5 min-w-0">
            <!-- Left: Title & Topic Context -->
            <div class="min-w-0 flex-1 space-y-2.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">
                        Hồ sơ học phần đang thực hiện
                    </span>
                    <?php if ($selectedAssignment && !empty($selectedAssignment['period_label'])): ?>
                        <span class="px-2.5 py-0.5 rounded-md text-xs font-medium bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                            <?= htmlspecialchars((string)$selectedAssignment['period_label']) ?>
                        </span>
                    <?php endif; ?>
                </div>

                <?php if ($selectedAssignment): ?>
                    <?php $selWorkType = (string)($selectedAssignment['work_type'] ?? 'GRADUATION_PROJECT'); ?>
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="inline-flex items-center gap-1.5 font-semibold border px-2.5 py-1 rounded-md whitespace-nowrap shrink-0 <?= $workTypeBadgeClass($selWorkType) ?>">
                            <span class="material-symbols-outlined text-[15px]"><?= $selWorkType === 'COURSE_PROJECT' ? 'layers' : ($selWorkType === 'GRADUATION_INTERNSHIP' ? 'business_center' : 'school') ?></span>
                            <span><?= htmlspecialchars((string)$selectedAssignment['work_type_label']) ?></span>
                        </span>
                        <?php if ($selWorkType === 'COURSE_PROJECT' && (!empty($selectedAssignment['course_code']) || !empty($selectedAssignment['section_code']))): ?>
                            <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-100 border border-slate-200 dark:border-slate-700 font-mono text-xs font-semibold whitespace-nowrap shrink-0">
                                <?= htmlspecialchars(trim((string)($selectedAssignment['course_code'] ?? '') . (!empty($selectedAssignment['section_code']) ? ' · ' . (string)$selectedAssignment['section_code'] : ''), ' ·')) ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <h2 class="text-base sm:text-lg font-semibold text-slate-900 dark:text-white font-headline leading-snug break-words m-0">
                        <?= htmlspecialchars((string)$selectedAssignment['topic_title']) ?>
                    </h2>

                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5 text-xs text-slate-600 dark:text-slate-300">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[16px] text-slate-400">person</span>
                            <span>GVHD: <strong class="text-slate-900 dark:text-white"><?= htmlspecialchars((string)$selectedAssignment['supervisor_name']) ?></strong></span>
                        </span>
                        <?php if (!empty($selectedAssignment['supervisor_email'])): ?>
                            <span class="text-slate-500 text-xs break-all">(<?= htmlspecialchars((string)$selectedAssignment['supervisor_email']) ?>)</span>
                        <?php endif; ?>
                        <?php if ($selWorkType === 'COURSE_PROJECT' && !empty($selectedAssignment['section_id'])): ?>
                            <a href="course-projects.php?section_id=<?= (int)$selectedAssignment['section_id'] ?>" class="inline-flex items-center gap-1 text-xs font-semibold text-blue-700 dark:text-blue-400 hover:underline no-underline">
                                <span class="material-symbols-outlined text-[14px]">open_in_new</span>
                                <span>Mở không gian Đồ án HP</span>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Right: Bounded Topic Switcher (if multiple) -->
            <?php if (count($assignments) > 1): ?>
                <div class="w-full lg:w-[360px] xl:w-[400px] shrink-0 min-w-0">
                    <form method="get" class="bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 rounded-xl p-3 space-y-1.5 min-w-0">
                        <input type="hidden" name="tab" value="<?= htmlspecialchars($activeTab) ?>">
                        <input type="hidden" name="internship_id" id="switcherInternId" value="<?= (int)$selectedInternshipId ?>">
                        <label for="regSelect" class="flex items-center justify-between gap-2 text-xs font-semibold text-slate-600 dark:text-slate-300">
                            <span>Chuyển đề tài / học phần</span>
                            <span class="px-2 py-0.5 rounded-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 font-mono tabular-nums"><?= count($assignments) ?> hồ sơ</span>
                        </label>
                        <select id="regSelect" name="registration_id" onchange="onAssignmentSelectChange(this)" class="st-stu-control block max-w-full min-w-0 truncate text-xs font-semibold cursor-pointer">
                            <?php foreach ($assignments as $item): ?>
                                <?php
                                $itemRegId = (int)($item['registration_id'] ?? 0);
                                $itemInternId = (int)($item['internship_id'] ?? 0);
                                $isSelectedOpt = ($selectedRegId > 0 && $itemRegId === $selectedRegId)
                                    || ($selectedRegId <= 0 && $selectedInternshipId > 0 && $itemInternId === $selectedInternshipId);
                                ?>
                                <option value="<?= $itemRegId ?>" data-internship-id="<?= $itemInternId ?>" <?= $isSelectedOpt ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($formatOptionLabel($item)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>
            <?php endif; ?>
        </div>

        <!-- System Pill Badges: Core Trust Guarantees -->
        <div class="mt-4 pt-4 border-t border-slate-200 dark:border-slate-800 flex flex-wrap items-center gap-2 text-xs">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800 text-blue-700 dark:text-blue-300 font-medium">
                <span class="material-symbols-outlined text-[15px]">lock</span>
                <span>Bảo mật danh tính</span>
            </span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 font-medium">
                <span class="material-symbols-outlined text-[15px]">verified_user</span>
                <span>Không ảnh hưởng điểm số</span>
            </span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-300 font-medium">
                <span class="material-symbols-outlined text-[15px]">balance</span>
                <span>Xác minh hai chiều</span>
            </span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 font-medium">
                <span class="material-symbols-outlined text-[15px]">shield</span>
                <span>Cán bộ độc lập thụ lý</span>
            </span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 font-medium sm:ml-auto">
                <span class="material-symbols-outlined text-[15px] text-blue-600 dark:text-blue-400">schedule</span>
                <span>Thời hạn phản hồi đề xuất: 3 ngày làm việc</span>
            </span>
        </div>
    </div>

    <!-- FLASH NOTIFICATIONS -->
    <?php if ($flashSuccess): ?>
        <div class="bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 rounded-xl px-4 py-3 flex items-center gap-2.5 mb-5 text-xs font-medium">
            <span class="material-symbols-outlined text-emerald-600 text-[18px] shrink-0">check_circle</span>
            <span><?= htmlspecialchars($flashSuccess) ?></span>
        </div>
    <?php endif; ?>

    <?php if ($flashError): ?>
        <div class="bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 rounded-xl px-4 py-3 flex items-center gap-2.5 mb-5 text-xs font-medium">
            <span class="material-symbols-outlined text-rose-600 text-[18px] shrink-0">error</span>
            <span><?= htmlspecialchars($flashError) ?></span>
        </div>
    <?php endif; ?>

    <?php if (empty($assignments)): ?>
        <div class="st-empty-dashed p-8 text-center">
            <p class="text-sm font-semibold text-slate-700 dark:text-slate-300 m-0">Hiện không có phân công hướng dẫn nào đang hoạt động.</p>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 m-0">Cần có đề tài hoặc học phần thực tập đang thực hiện để gửi câu hỏi hoặc đánh giá.</p>
        </div>
    <?php elseif ($isPureB2bUnlinked): ?>
        <div class="bg-blue-50 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800 rounded-xl p-6 text-slate-700 dark:text-slate-200">
            <h2 class="text-sm font-semibold text-slate-900 dark:text-white m-0">Hồ sơ thực tập doanh nghiệp chưa gắn đăng ký học phần</h2>
            <p class="text-xs text-slate-600 dark:text-slate-300 mt-2 mb-4">Hồ sơ thực tập <?= htmlspecialchars((string)($selectedAssignment['enterprise_name'] ?? '')) ?> hiện hoạt động độc lập và chưa gắn giảng viên hướng dẫn học vụ. Vui lòng sử dụng trang Nhật ký thực tập để nộp minh chứng hoặc chọn một học phần có giảng viên hướng dẫn ở danh sách phía trên.</p>
            <a href="logbook.php" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-blue-700 hover:bg-blue-800 text-white text-xs font-semibold transition-colors">
                <span>Đi tới Nhật ký thực tập</span>
                <span class="material-symbols-outlined text-[15px]" aria-hidden="true">arrow_forward</span>
            </a>
        </div>
    <?php else: ?>

        <!-- UNIFIED SYSTEM SEGMENTED WORM TABS -->
        <div class="mb-6">
            <div class="st-worm-tabs" data-st-worm-tabs data-worm-key="supervision-support-tabs" role="tablist" aria-label="Các chức năng hỗ trợ">
                <div class="st-worm-tab-pill" aria-hidden="true"></div>
                <button type="button" onclick="switchSupportTab('contact')" id="tabBtn-contact" role="tab" aria-selected="<?= $activeTab === 'contact' ? 'true' : 'false' ?>" aria-controls="tabPanel-contact" data-worm-client-tab data-worm-value="contact" class="st-worm-tab-btn inline-flex items-center gap-2 <?= $activeTab === 'contact' ? 'is-active' : '' ?>">
                    <span class="material-symbols-outlined text-[17px]" aria-hidden="true">forum</span>
                    <span>Trao đổi với giảng viên</span>
                    <?php if ($pendingContactCount > 0): ?>
                        <span class="px-2 py-0.5 rounded-md <?= $overdueContactCount > 0 ? 'bg-rose-600 text-white' : 'bg-blue-700 text-white' ?> text-xs font-semibold tabular-nums">
                            <?= $pendingContactCount ?>
                        </span>
                    <?php endif; ?>
                </button>

                <button type="button" onclick="switchSupportTab('support')" id="tabBtn-support" role="tab" aria-selected="<?= $activeTab === 'support' ? 'true' : 'false' ?>" aria-controls="tabPanel-support" data-worm-client-tab data-worm-value="support" class="st-worm-tab-btn inline-flex items-center gap-2 <?= $activeTab === 'support' ? 'is-active' : '' ?>">
                    <span class="material-symbols-outlined text-[17px]" aria-hidden="true">support_agent</span>
                    <span>Yêu cầu can thiệp học vụ</span>
                    <?php if ($activeCaseCount > 0): ?>
                        <span class="px-2 py-0.5 rounded-md bg-amber-600 text-white text-xs font-semibold tabular-nums">
                            <?= $activeCaseCount ?>
                        </span>
                    <?php endif; ?>
                </button>

                <button type="button" onclick="switchSupportTab('feedback')" id="tabBtn-feedback" role="tab" aria-selected="<?= $activeTab === 'feedback' ? 'true' : 'false' ?>" aria-controls="tabPanel-feedback" data-worm-client-tab data-worm-value="feedback" class="st-worm-tab-btn inline-flex items-center gap-2 <?= $activeTab === 'feedback' ? 'is-active' : '' ?>">
                    <span class="material-symbols-outlined text-[17px]" aria-hidden="true">star</span>
                    <span>Đánh giá định kỳ</span>
                    <?php if ($feedbackCount > 0): ?>
                        <span class="px-2 py-0.5 rounded-md bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-300 text-xs font-semibold tabular-nums">
                            <?= $feedbackCount ?>
                        </span>
                    <?php endif; ?>
                </button>
            </div>
        </div>

        <!-- ===================================================================== -->
        <!-- TAB 1: CONTACT LOG & 3-DAY SLA (CLEAN BENTO DESIGN)                 -->
        <!-- ===================================================================== -->
        <section id="tabPanel-contact" role="tabpanel" aria-labelledby="tabBtn-contact" class="<?= $activeTab === 'contact' ? '' : 'hidden' ?>">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <!-- Form gửi câu hỏi -->
                <div class="lg:col-span-5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-6 shadow-sm">
                    <div class="border-b border-slate-200 dark:border-slate-800 pb-4 mb-5">
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white font-headline tracking-tight">Gửi yêu cầu trao đổi</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Theo dõi thời hạn phản hồi thông thường 3 ngày làm việc theo cam kết học vụ</p>
                    </div>

                    <form method="post" action="supervision-support.php?tab=contact" class="space-y-4">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        <input type="hidden" name="action" value="create_contact_request">
                        <input type="hidden" name="registration_id" value="<?= (int)$selectedRegId ?>">
                        <input type="hidden" name="work_type" value="<?= htmlspecialchars((string)($selectedAssignment['work_type'] ?? 'GRADUATION_PROJECT')) ?>">

                        <div>
                            <label for="contactTopic" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nội dung trao đổi</label>
                            <select id="contactTopic" name="topic_type" class="st-stu-control text-xs font-semibold">
                                <?php foreach (SupervisionSupportPolicy::CONTACT_TOPICS as $k => $label): ?>
                                    <option value="<?= htmlspecialchars($k) ?>"><?= htmlspecialchars($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label for="contactChannel" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Kênh trao đổi</label>
                            <select id="contactChannel" name="channel" class="st-stu-control text-xs font-semibold">
                                <?php foreach (SupervisionSupportPolicy::OFFICIAL_CHANNELS as $k => $label): ?>
                                    <option value="<?= htmlspecialchars($k) ?>"><?= htmlspecialchars($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label for="contactSubject" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Tiêu đề <span class="text-rose-500">*</span></label>
                            <input type="text" id="contactSubject" name="subject" required placeholder="VD: Xin ý kiến duyệt đề cương chương 2" class="st-stu-control text-xs font-semibold">
                        </div>

                        <div>
                            <label for="contactMessage" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Chi tiết câu hỏi / vướng mắc <span class="text-rose-500">*</span></label>
                            <textarea id="contactMessage" name="message" rows="4" required placeholder="Trình bày cụ thể nội dung cần trao đổi, tóm tắt các điểm đã làm..." class="st-stu-control text-xs leading-relaxed"></textarea>
                        </div>

                        <button type="submit" class="w-full min-h-[44px] py-2.5 px-5 rounded-lg bg-blue-700 hover:bg-blue-600 text-white text-xs font-semibold transition-colors shadow-sm">
                            Gửi yêu cầu trao đổi
                        </button>
                    </form>
                </div>

                <!-- Danh sách yêu cầu trao đổi -->
                <div class="lg:col-span-7 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-6 shadow-sm">
                    <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-4 mb-5">
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white font-headline tracking-tight">Nhật ký trao đổi và phản hồi</h2>
                        <span class="text-xs font-semibold text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-2.5 py-1 rounded-md font-mono tabular-nums"><?= count($contactRequests) ?> mục</span>
                    </div>

                    <?php if (empty($contactRequests)): ?>
                        <div class="st-empty-dashed p-8 text-xs">
                            Chưa có yêu cầu trao đổi nào. Sử dụng biểu mẫu bên cạnh để gửi câu hỏi.
                        </div>
                    <?php else: ?>
                        <div class="space-y-4">
                            <?php foreach ($contactRequests as $req): ?>
                                <?php
                                $status = (string)($req['status'] ?? 'PENDING_RESPONSE');
                                $isOverdue = !empty($req['is_overdue']);
                                ?>
                                <div class="p-5 rounded-xl border <?= $isOverdue && $status === 'PENDING_RESPONSE' ? 'border-rose-200 dark:border-rose-800 bg-rose-50 dark:bg-rose-950/40' : 'border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/40' ?> space-y-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex items-center gap-2">
                                            <span class="px-2.5 py-0.5 rounded-md text-xs font-mono font-semibold bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-100 border border-slate-200 dark:border-slate-700">
                                                <?= htmlspecialchars((string)($req['request_code'] ?? '')) ?>
                                            </span>
                                            <span class="text-xs font-semibold text-slate-800 dark:text-slate-200">
                                                <?= htmlspecialchars((string)($req['topic_label'] ?? '')) ?>
                                            </span>
                                        </div>

                                        <?php if ($status === 'STUDENT_CONFIRMED'): ?>
                                            <span class="px-2.5 py-1 rounded-md text-xs font-medium bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">Đã hoàn tất hỗ trợ</span>
                                        <?php elseif ($status === 'RESPONDED'): ?>
                                            <span class="px-2.5 py-1 rounded-md text-xs font-medium bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800">Giảng viên đã phản hồi</span>
                                        <?php elseif ($isOverdue): ?>
                                            <span class="px-2.5 py-1 rounded-md text-xs font-semibold bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800">Quá hạn 3 ngày</span>
                                        <?php else: ?>
                                            <span class="px-2.5 py-1 rounded-md text-xs font-medium bg-amber-50 dark:bg-amber-950/50 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800">Đang chờ (Hạn: <?= date('d/m H:i', strtotime((string)$req['response_due_at'])) ?>)</span>
                                        <?php endif; ?>
                                    </div>

                                    <h3 class="text-sm font-semibold text-slate-900 dark:text-white">
                                        <?= htmlspecialchars((string)($req['subject'] ?? '')) ?>
                                    </h3>
                                    <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                                        <?= nl2br(htmlspecialchars((string)($req['message'] ?? ''))) ?>
                                    </p>

                                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-slate-500">
                                        <span>Gửi: <?= htmlspecialchars((string)($req['requested_at'] ?? '')) ?></span>
                                        <span>&bull;</span>
                                        <span>Kênh: <?= htmlspecialchars((string)($req['channel_label'] ?? '')) ?></span>
                                        <?php if (!empty($req['topic_title'])): ?>
                                            <span>&bull;</span>
                                            <span class="font-semibold text-slate-600 dark:text-slate-300 truncate max-w-full">
                                                <?= !empty($req['course_code']) ? '[' . htmlspecialchars((string)$req['course_code']) . '] ' : '' ?><?= htmlspecialchars((string)$req['topic_title']) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>

                                    <?php if (!empty($req['lecturer_reply'])): ?>
                                        <div class="p-3.5 rounded-lg bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800 text-xs mt-2">
                                            <span class="font-semibold text-blue-800 dark:text-blue-300 block mb-1">Phản hồi của GVHD (<?= htmlspecialchars((string)($req['responded_at'] ?? '')) ?>):</span>
                                            <p class="text-slate-700 dark:text-slate-300 leading-relaxed"><?= nl2br(htmlspecialchars((string)$req['lecturer_reply'])) ?></p>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($status !== 'STUDENT_CONFIRMED'): ?>
                                        <div class="pt-2 border-t border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
                                            <form method="post" action="supervision-support.php?tab=contact" class="inline">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                                <input type="hidden" name="action" value="confirm_contact_resolved">
                                                <input type="hidden" name="record_id" value="<?= (int)$req['record_id'] ?>">
                                                <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition-colors shadow-sm">
                                                    Xác nhận đã được hỗ trợ
                                                </button>
                                            </form>

                                            <button type="button" data-record-id="<?= (int)$req['record_id'] ?>" data-request-code="<?= htmlspecialchars((string)($req['request_code'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" onclick="escalateFromContactBtn(this)" class="px-4 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold transition-colors inline-flex items-center gap-1.5 shadow-sm">
                                                <span>Chuyển lên Khoa can thiệp</span>
                                                <span class="material-symbols-outlined text-[15px]">arrow_forward</span>
                                            </button>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <!-- ===================================================================== -->
        <!-- TAB 2: SUPPORT CASES & INTERVENTION (CLEAN BENTO DESIGN)            -->
        <!-- ===================================================================== -->
        <section id="tabPanel-support" role="tabpanel" aria-labelledby="tabBtn-support" class="<?= $activeTab === 'support' ? '' : 'hidden' ?>">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <!-- Form can thiệp học vụ -->
                <div class="lg:col-span-6 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-6 shadow-sm">
                    <div class="border-b border-slate-200 dark:border-slate-800 pb-4 mb-5">
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white font-headline tracking-tight">Gửi yêu cầu can thiệp học vụ</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Dành cho trường hợp quá 3 ngày không phản hồi, khó liên lạc hoặc cần xác minh độc lập bảo vệ tiến độ</p>
                    </div>

                    <form method="post" action="supervision-support.php?tab=support" class="space-y-4">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        <input type="hidden" name="action" value="create_support_case">
                        <input type="hidden" name="registration_id" value="<?= (int)$selectedRegId ?>">
                        <input type="hidden" name="work_type" value="<?= htmlspecialchars((string)($selectedAssignment['work_type'] ?? 'GRADUATION_PROJECT')) ?>">

                        <div>
                            <label for="issueCategory" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Vấn đề cần hỗ trợ <span class="text-rose-500">*</span></label>
                            <select id="issueCategory" name="issue_category" class="st-stu-control text-xs font-semibold">
                                <?php foreach (SupervisionSupportPolicy::SUPPORT_ISSUE_CATEGORIES as $code => $label): ?>
                                    <option value="<?= htmlspecialchars($code) ?>"><?= htmlspecialchars($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label for="linkedContactId" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Liên kết yêu cầu liên hệ trước đó (nếu có)</label>
                            <select id="linkedContactId" name="linked_contact_id" class="st-stu-control max-w-full min-w-0 truncate text-xs font-semibold">
                                <option value="">-- Gửi trực tiếp / Không liên kết --</option>
                                <?php foreach ($contactRequests as $req): ?>
                                    <?php
                                    $reqSubjShort = (string)($req['subject'] ?? '');
                                    if (function_exists('mb_strimwidth')) {
                                        $reqSubjShort = mb_strimwidth($reqSubjShort, 0, 48, '…', 'UTF-8');
                                    }
                                    ?>
                                    <option value="<?= (int)$req['record_id'] ?>">
                                        <?= htmlspecialchars((string)$req['request_code']) ?> &bull; <?= htmlspecialchars($reqSubjShort) ?> (<?= htmlspecialchars((string)$req['requested_at']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Khẩn cấp toggle -->
                        <div class="p-4 rounded-xl bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800">
                            <label for="urgentBypassCheck" class="flex items-start gap-2.5 cursor-pointer min-h-[44px]">
                                <input type="checkbox" id="urgentBypassCheck" name="urgent_bypass" value="1" <?= !empty($selectedAssignment['deadline_within_72h']) ? 'checked' : '' ?> onchange="toggleUrgentReason()" class="mt-0.5 w-5 h-5 rounded text-amber-600 focus:ring-amber-500">
                                <span class="text-xs text-amber-900 dark:text-amber-200">
                                    <strong class="font-semibold block">Trường hợp khẩn cấp (&lt; 72 giờ trước hạn nộp)</strong>
                                    Bỏ qua thời hạn 3 ngày làm việc thông thường để Ban Chủ nhiệm Khoa hỗ trợ ngay.
                                </span>
                            </label>
                            <div id="urgentReasonBox" class="mt-3 pt-3 border-t border-amber-200 dark:border-amber-800 <?= !empty($selectedAssignment['deadline_within_72h']) ? '' : 'hidden' ?>">
                                <label for="urgentReason" class="sr-only">Lý do khẩn cấp</label>
                                <select id="urgentReason" name="urgent_reason" aria-label="Lý do khẩn cấp" class="st-stu-control text-xs font-semibold">
                                    <?php foreach (SupervisionSupportPolicy::URGENT_BYPASS_REASONS as $code => $label): ?>
                                        <option value="<?= htmlspecialchars($code) ?>"><?= htmlspecialchars($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label for="caseDescription" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Mô tả sự việc chi tiết <span class="text-rose-500">*</span></label>
                            <textarea id="caseDescription" name="description" rows="3" required placeholder="Nêu diễn biến sự việc, mốc thời gian liên hệ, khó khăn và đề nghị hỗ trợ..." class="st-stu-control text-xs leading-relaxed"></textarea>
                        </div>

                        <div>
                            <label for="evidenceSummary" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Minh chứng (Email, ảnh chụp, link Drive)</label>
                            <input type="text" id="evidenceSummary" name="evidence_summary" placeholder="VD: Ảnh chụp email ngày 10/11 không hồi đáp, link tài liệu" class="st-stu-control text-xs font-semibold">
                        </div>

                        <div class="flex items-center gap-2.5 py-1">
                            <input type="checkbox" id="confidentialCheck" name="confidential_identity" value="1" checked class="rounded text-blue-600 focus:ring-blue-500">
                            <label for="confidentialCheck" class="text-xs text-slate-700 dark:text-slate-300 cursor-pointer font-medium">
                                <strong class="font-semibold">Bảo mật danh tính</strong> với người không có thẩm quyền xử lý
                            </label>
                        </div>

                        <button type="submit" class="w-full min-h-[44px] py-2.5 px-5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold transition-colors shadow-sm">
                            Gửi yêu cầu can thiệp học vụ
                        </button>
                    </form>
                </div>

                <!-- Danh sách hồ sơ can thiệp -->
                <div class="lg:col-span-6 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-6 shadow-sm">
                    <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-4 mb-5">
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white font-headline tracking-tight">Hồ sơ đã gửi và kết quả</h2>
                        <span class="text-xs font-semibold text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-2.5 py-1 rounded-md font-mono tabular-nums"><?= count($supportCases) ?> hồ sơ</span>
                    </div>

                    <?php if (empty($supportCases)): ?>
                        <div class="st-empty-dashed p-8 text-xs">
                            Chưa có hồ sơ can thiệp nào.
                        </div>
                    <?php else: ?>
                        <div class="space-y-4">
                            <?php foreach ($supportCases as $sc): ?>
                                <?php $cStatus = (string)($sc['status'] ?? 'SUBMITTED'); ?>
                                <div class="p-5 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/40 space-y-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex items-center gap-2">
                                            <span class="px-2.5 py-0.5 rounded-md text-xs font-mono font-semibold bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-100 border border-slate-200 dark:border-slate-700">
                                                <?= htmlspecialchars((string)($sc['case_code'] ?? '')) ?>
                                            </span>
                                            <span class="text-xs font-semibold text-slate-800 dark:text-slate-200">
                                                <?= htmlspecialchars((string)($sc['issue_label'] ?? '')) ?>
                                            </span>
                                        </div>
                                        <span class="px-2.5 py-1 rounded-md text-xs font-medium <?= $cStatus === 'RESOLVED' ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800' : 'bg-amber-50 dark:bg-amber-950/50 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800' ?>">
                                            <?= htmlspecialchars((string)($sc['status_label'] ?? $cStatus)) ?>
                                        </span>
                                    </div>

                                    <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                                        <?= nl2br(htmlspecialchars((string)($sc['description'] ?? ''))) ?>
                                    </p>

                                    <div class="text-xs text-slate-500">
                                        Gửi: <?= htmlspecialchars((string)($sc['submitted_at'] ?? '')) ?>
                                        <?php if (!empty($sc['confidential_identity'])): ?>
                                            &bull; <span class="text-blue-700 dark:text-blue-400 font-semibold">Bảo mật</span>
                                        <?php endif; ?>
                                        <?php if (!empty($sc['urgent_bypass'])): ?>
                                            &bull; <span class="text-amber-700 dark:text-amber-400 font-semibold">Xử lý khẩn</span>
                                        <?php endif; ?>
                                    </div>

                                    <?php $resolvedText = trim((string)($sc['resolution_notes'] ?? ($sc['resolution']['decision_summary'] ?? ''))); ?>
                                    <?php if ($cStatus === 'RESOLVED' && $resolvedText !== ''): ?>
                                        <div class="p-3.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-xs">
                                            <strong class="text-emerald-800 dark:text-emerald-300 block mb-1">Kết quả xử lý từ cán bộ học vụ:</strong>
                                            <p class="text-emerald-700 dark:text-emerald-300 leading-relaxed"><?= nl2br(htmlspecialchars($resolvedText)) ?></p>
                                        </div>

                                        <?php if (empty($sc['appeal'])): ?>
                                            <details class="text-xs mt-1">
                                                <summary class="font-semibold text-slate-600 hover:text-blue-600 cursor-pointer">
                                                    Yêu cầu xem xét lại (Appeal lên Trưởng Khoa)
                                                </summary>
                                                <form method="post" action="supervision-support.php?tab=support" class="mt-2.5 p-4 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 space-y-3">
                                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                                    <input type="hidden" name="action" value="appeal_support_case">
                                                    <input type="hidden" name="case_record_id" value="<?= (int)$sc['record_id'] ?>">
                                                    <?php $appReasonId = 'appeal_reason_' . (int)$sc['record_id']; ?>
                                                    <label for="<?= $appReasonId ?>" class="sr-only">Lý do xem xét lại</label>
                                                    <textarea id="<?= $appReasonId ?>" name="appeal_reason" rows="2" required placeholder="Nêu lý do chưa thỏa đáng..." aria-label="Nêu lý do xem xét lại" class="st-stu-control text-xs"></textarea>
                                                    <button type="submit" class="px-4 py-2 min-h-[44px] rounded-lg bg-blue-700 hover:bg-blue-600 text-white text-xs font-semibold transition-colors">Gửi yêu cầu xem xét lại</button>
                                                </form>
                                            </details>
                                        <?php endif; ?>
                                    <?php endif; ?>

                                    <?php if (!empty($sc['appeal']['appeal_reason'])): ?>
                                        <div class="p-3 rounded-lg bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800 text-xs">
                                            <span class="font-semibold text-blue-800 dark:text-blue-300 block mb-0.5">Yêu cầu xem xét lại đã gửi:</span>
                                            <p class="text-blue-700 dark:text-blue-300 leading-relaxed"><?= nl2br(htmlspecialchars((string)$sc['appeal']['appeal_reason'])) ?></p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <!-- ===================================================================== -->
        <!-- TAB 3: PERIODIC EVALUATION (CLEAN BENTO DESIGN)                     -->
        <!-- ===================================================================== -->
        <section id="tabPanel-feedback" role="tabpanel" aria-labelledby="tabBtn-feedback" class="<?= $activeTab === 'feedback' ? '' : 'hidden' ?>">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <!-- Evaluation Form -->
                <div class="lg:col-span-8 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-6 shadow-sm">
                    <div class="border-b border-slate-200 dark:border-slate-800 pb-4 mb-5">
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white font-headline tracking-tight">Phiếu đánh giá chất lượng hướng dẫn định kỳ</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Dữ liệu ghi nhận vào e-Profile phục vụ nâng cao chất lượng đào tạo, hoàn toàn độc lập với khiếu nại và không ảnh hưởng điểm số</p>
                    </div>

                    <form method="post" action="supervision-support.php?tab=feedback" id="feedbackForm">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        <input type="hidden" name="action" value="submit_feedback">
                        <input type="hidden" name="registration_id" value="<?= (int)$selectedRegId ?>">
                        <input type="hidden" name="work_type" value="<?= htmlspecialchars((string)($selectedAssignment['work_type'] ?? 'GRADUATION_PROJECT')) ?>">

                        <div class="space-y-4">
                            <?php foreach (SupervisionSupportPolicy::FEEDBACK_CRITERIA as $criterionKey => $criterionLabel): ?>
                                <?php $criterionDesc = SupervisionSupportPolicy::FEEDBACK_CRITERIA_DESCRIPTIONS[$criterionKey] ?? ''; ?>
                                <div class="p-4 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/40 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="flex-1">
                                        <label class="text-xs font-semibold text-slate-900 dark:text-white block font-headline">
                                            <?= htmlspecialchars(is_array($criterionLabel) ? ($criterionLabel['label'] ?? $criterionKey) : (string)$criterionLabel) ?>
                                        </label>
                                        <span class="text-xs text-slate-500 dark:text-slate-400 block mt-0.5 leading-relaxed">
                                            <?= htmlspecialchars((string)$criterionDesc) ?>
                                        </span>
                                    </div>

                                    <!-- 5-Star Rating Buttons -->
                                    <div class="flex items-center gap-1 shrink-0" data-rating-group="<?= $criterionKey ?>">
                                        <input type="hidden" name="<?= $criterionKey ?>" id="input_<?= $criterionKey ?>" value="0" class="rating-value-input">
                                        <?php for ($star = 1; $star <= 5; $star++): ?>
                                            <button type="button" class="star-rating-btn p-1.5 rounded-lg transition-colors" data-val="<?= $star ?>" onclick="setStarRating('<?= $criterionKey ?>', <?= $star ?>)" onmouseenter="previewStarRating('<?= $criterionKey ?>', <?= $star ?>)" onmouseleave="restoreStarRating('<?= $criterionKey ?>')" aria-label="<?= $star ?> sao">
                                                <svg class="w-6 h-6 pointer-events-none" viewBox="0 0 24 24">
                                                    <path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/>
                                                </svg>
                                            </button>
                                        <?php endfor; ?>
                                        <span id="label_<?= $criterionKey ?>" class="text-xs font-medium text-slate-500 dark:text-slate-400 w-28 text-right pointer-events-none shrink-0">Chưa chọn</span>
                                    </div>
                                </div>
                            <?php endforeach; ?>

                            <div class="pt-2">
                                <label for="feedbackComment" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                    Góp ý thêm (không bắt buộc)
                                </label>
                                <textarea id="feedbackComment" name="comment" rows="2" placeholder="Ý kiến đóng góp giúp nâng cao chất lượng hướng dẫn..." class="st-stu-control text-xs leading-relaxed"></textarea>
                            </div>
                        </div>

                        <div class="mt-4 p-3 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                            <label for="fb_confidential_identity" class="flex items-start gap-2.5 cursor-pointer text-xs font-medium text-slate-700 dark:text-slate-200 min-h-[44px]">
                                <input id="fb_confidential_identity" type="checkbox" name="confidential_identity" value="1" checked class="mt-0.5 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                <span>Ẩn danh tính sinh viên trước giảng viên (khuyến nghị khi góp ý sớm)</span>
                            </label>
                        </div>

                        <div class="mt-5 pt-4 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between">
                            <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 font-mono tabular-nums" id="liveScoreText">Điểm TB: --</span>
                            <button type="submit" class="px-5 py-2.5 min-h-[44px] rounded-lg bg-blue-700 hover:bg-blue-600 text-white text-xs font-semibold transition-colors shadow-sm">
                                Lưu đánh giá
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Right Column: Evaluation History -->
                <div class="lg:col-span-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-6 shadow-sm">
                    <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-4 mb-5">
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white font-headline tracking-tight">Lịch sử đánh giá</h2>
                        <span class="text-xs font-semibold text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-2.5 py-1 rounded-md font-mono tabular-nums"><?= count($feedbacks) ?> phiếu</span>
                    </div>

                    <?php if (empty($feedbacks)): ?>
                        <div class="st-empty-dashed p-8 text-xs">
                            Chưa có phiếu đánh giá nào trong đợt này.
                        </div>
                    <?php else: ?>
                        <div class="space-y-3.5">
                            <?php foreach ($feedbacks as $fb): ?>
                                <div class="p-4 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/40 text-xs space-y-2">
                                    <div class="flex items-center justify-between">
                                        <span class="font-semibold text-slate-800 dark:text-slate-200"><?= htmlspecialchars((string)($fb['work_type_label'] ?? 'Đề tài')) ?></span>
                                        <span class="font-semibold font-mono text-blue-700 dark:text-blue-400 tabular-nums text-sm">
                                            <?= number_format((float)($fb['average_rating'] ?? 0), 1) ?>/5.0
                                        </span>
                                    </div>
                                    <p class="text-xs font-mono tabular-nums text-slate-500">Gửi: <?= htmlspecialchars((string)($fb['submitted_at'] ?? '')) ?></p>
                                    <?php if (!empty($fb['comment'])): ?>
                                        <p class="text-slate-600 dark:text-slate-300 bg-white dark:bg-slate-900 p-3 rounded-lg border border-slate-200 dark:border-slate-800 leading-relaxed">
                                            &ldquo;<?= htmlspecialchars((string)$fb['comment']) ?>&rdquo;
                                        </p>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>

    <?php endif; ?>
</main>

<script>
const ratingTexts = {
    0: 'Chưa chọn',
    1: '1 sao: Kém',
    2: '2 sao: Dưới kỳ vọng',
    3: '3 sao: Đạt yêu cầu',
    4: '4 sao: Tốt',
    5: '5 sao: Rất tốt'
};

function setStarRating(criterion, score) {
    const input = document.getElementById('input_' + criterion);
    if (!input) return;
    input.value = score;
    renderStarGroup(criterion, score);
    updateLiveAverage();
}

function previewStarRating(criterion, hoverScore) {
    renderStarGroup(criterion, hoverScore, true);
}

function restoreStarRating(criterion) {
    const input = document.getElementById('input_' + criterion);
    const score = input ? parseInt(input.value || '0', 10) : 0;
    renderStarGroup(criterion, score, false);
}

function renderStarGroup(criterion, activeScore, isHover = false) {
    const group = document.querySelector(`[data-rating-group="${criterion}"]`);
    if (!group) return;
    const btns = group.querySelectorAll('.star-rating-btn');
    btns.forEach(btn => {
        const val = parseInt(btn.getAttribute('data-val') || '0', 10);
        if (val <= activeScore) {
            btn.classList.add(isHover ? 'hovered' : 'active');
        } else {
            btn.classList.remove('active', 'hovered');
        }
    });
    const label = document.getElementById('label_' + criterion);
    if (label && ratingTexts[activeScore] !== undefined) {
        label.innerHTML = ratingTexts[activeScore];
        label.classList.toggle('text-amber-500', activeScore > 0);
        label.classList.toggle('text-slate-400', activeScore === 0);
    }
}

function updateLiveAverage() {
    const inputs = document.querySelectorAll('.rating-value-input');
    let sum = 0;
    let count = 0;
    inputs.forEach(inp => {
        const val = parseInt(inp.value || '0', 10);
        if (val > 0) {
            sum += val;
            count++;
        }
    });
    const liveText = document.getElementById('liveScoreText');
    if (!liveText) return;
    if (count === 0) {
        liveText.textContent = 'Điểm TB: --';
    } else {
        const avg = (sum / count).toFixed(1);
        liveText.textContent = `Điểm TB: ${avg}/5.0 (${count}/5 tiêu chí)`;
    }
}

function switchSupportTab(tabName) {
    ['contact', 'support', 'feedback'].forEach(function(t) {
        const panel = document.getElementById('tabPanel-' + t);
        const btn = document.getElementById('tabBtn-' + t);
        if (panel && btn) {
            if (t === tabName) {
                panel.classList.remove('hidden');
                btn.setAttribute('aria-selected', 'true');
                btn.classList.add('is-active');
            } else {
                panel.classList.add('hidden');
                btn.setAttribute('aria-selected', 'false');
                btn.classList.remove('is-active');
            }
        }
    });

    if (typeof window.stInitWormTabBars === 'function') {
        const wormBar = document.querySelector('[data-st-worm-tabs][data-worm-key="supervision-support-tabs"]');
        if (wormBar) {
            window.stInitWormTabBars(wormBar.parentElement || document);
        }
    }

    const url = new URL(window.location);
    url.searchParams.set('tab', tabName);
    window.history.replaceState({}, '', url);
}

function toggleUrgentReason() {
    const chk = document.getElementById('urgentBypassCheck');
    const box = document.getElementById('urgentReasonBox');
    if (chk && box) {
        box.classList.toggle('hidden', !chk.checked);
    }
}

function onAssignmentSelectChange(sel) {
    const internInput = document.getElementById('switcherInternId');
    if (internInput && sel && sel.options && sel.selectedIndex >= 0) {
        internInput.value = sel.options[sel.selectedIndex].dataset.internshipId || '0';
    }
    if (sel && sel.form) {
        sel.form.submit();
    }
}

function escalateFromContactBtn(btn) {
    if (!btn) return;
    escalateFromContact(Number(btn.dataset.recordId || 0), String(btn.dataset.requestCode || ''));
}

function escalateFromContact(recordId, code) {
    switchSupportTab('support');
    const sel = document.getElementById('linkedContactId');
    if (sel) {
        sel.value = String(recordId);
    }
    const desc = document.getElementById('caseDescription');
    if (desc && !desc.value) {
        desc.value = 'Chuyển cấp từ yêu cầu liên hệ ' + code + ' do đã quá hạn 3 ngày làm việc mà chưa nhận được hướng dẫn/phản hồi kịp thời.';
    }
    const box = document.getElementById('caseDescription');
    if (box) {
        box.scrollIntoView({ behavior: 'smooth', block: 'center' });
        box.focus();
    }
}

document.addEventListener('DOMContentLoaded', function() {
    switchSupportTab(<?= json_encode($activeTab, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>);
});
</script>
<?php include __DIR__ . '/../includes/student_footer.php'; ?>
</body>
</html>
