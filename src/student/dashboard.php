<?php

/**
 * student/dashboard.php - SMART-THESIS 5-STATE INTELLIGENT DASHBOARD
 * Version: 2.0.0 (Contextual Experience)
 */

require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/SimpleQR.php';
require_once '../services/DocumentVerificationReference.php';

// 1. AUTH & SECURITY
checkRole('student');
$sid = currentUser();

// 2. DATA FETCHING (Workspace-Aware Dashboard Query)
$studentUser = fetchOne("
    SELECT id, full_name, username as student_code, class_name, department, gpa, conduct_points, skills,
           credits_accumulated, total_credits_required
    FROM users
    WHERE id = ?
    LIMIT 1
", [$sid]);

// Safety check: if student record not found, force logout to clear invalid session
if (!$studentUser) {
    header("Location: ../logout.php");
    exit;
}

$allWorkspaces = getStudentWorkspaces();
$activeWorkspace = resolveCurrentStudentWorkspace();

$regRow = null;
if ($activeWorkspace && !empty($activeWorkspace['registration_id'])) {
    $regRow = fetchOne("
        SELECT
            r.id as reg_id, r.status as reg_status, r.registration_date, r.topic_id, t.type as reg_type,
            r.plagiarism_score, r.plagiarism_status, r.section_id, r.group_id,
            cs.section_code, cs.grading_mode, cs.require_outline,
            c.course_code, c.course_name,
            pg.group_code, pg.group_name,
            CASE WHEN r.grading_status='finalized' AND r.status='completed' THEN g.final_score ELSE NULL END as final_score,
            CASE WHEN r.grading_status='finalized' AND r.status='completed' THEN g.supervisor_score ELSE NULL END as supervisor_score,
            CASE WHEN r.grading_status='finalized' AND r.status='completed' THEN g.examiner_score ELSE NULL END as examiner_score,
            CASE WHEN r.grading_status='finalized' AND r.status='completed' THEN g.council_score ELSE NULL END as council_score,
            CASE WHEN r.grading_status='finalized' AND r.status='completed' THEN g.council_remark ELSE NULL END as council_remark,
            t.title as topic_title, t.description as topic_desc,
            l.id as lecturer_id, l.full_name as lecturer_name, l.email as lecturer_email
        FROM registrations r
        JOIN topics t ON r.topic_id = t.id
        JOIN users l ON r.lecturer_id = l.id
        LEFT JOIN course_sections cs ON r.section_id = cs.id
        LEFT JOIN courses c ON cs.course_id = c.id
        LEFT JOIN project_groups pg ON r.group_id = pg.id
        LEFT JOIN grades g ON r.id = g.registration_id
        WHERE r.id = ? AND r.student_id = ? AND r.status IN ('pending', 'approved', 'in_progress', 'completed')
        LIMIT 1
    ", [(int)$activeWorkspace['registration_id'], $sid]);
} elseif (!$activeWorkspace || ($activeWorkspace['track_type'] ?? '') !== 'course_project') {
    $regRow = fetchOne("
        SELECT
            r.id as reg_id, r.status as reg_status, r.registration_date, r.topic_id, t.type as reg_type,
            r.plagiarism_score, r.plagiarism_status, r.section_id, r.group_id,
            NULL as section_code, NULL as grading_mode, 1 as require_outline,
            NULL as course_code, NULL as course_name,
            NULL as group_code, NULL as group_name,
            CASE WHEN r.grading_status='finalized' AND r.status='completed' THEN g.final_score ELSE NULL END as final_score,
            CASE WHEN r.grading_status='finalized' AND r.status='completed' THEN g.supervisor_score ELSE NULL END as supervisor_score,
            CASE WHEN r.grading_status='finalized' AND r.status='completed' THEN g.examiner_score ELSE NULL END as examiner_score,
            CASE WHEN r.grading_status='finalized' AND r.status='completed' THEN g.council_score ELSE NULL END as council_score,
            CASE WHEN r.grading_status='finalized' AND r.status='completed' THEN g.council_remark ELSE NULL END as council_remark,
            t.title as topic_title, t.description as topic_desc,
            l.id as lecturer_id, l.full_name as lecturer_name, l.email as lecturer_email
        FROM registrations r
        JOIN topics t ON r.topic_id = t.id
        JOIN users l ON r.lecturer_id = l.id
        LEFT JOIN grades g ON r.id = g.registration_id
        WHERE r.student_id = ? AND r.section_id IS NULL AND r.status IN ('pending', 'approved', 'in_progress', 'completed')
        ORDER BY r.id DESC LIMIT 1
    ", [$sid]);
}

$activeSectionCtx = ($activeWorkspace && ($activeWorkspace['track_type'] ?? '') === 'course_project' && !empty($activeWorkspace['section_id']))
    ? \SmartThesis\Modules\Academic\Presentation\AcademicBridge::getSectionContext((int)$activeWorkspace['section_id'])
    : null;

$letterRow = null;
if (($regRow['reg_type'] ?? '') !== 'course_project' && (($activeWorkspace['track_type'] ?? '') !== 'course_project')) {
    $letterRow = fetchOne("
        SELECT il.id as letter_id, il.onboarded_status, il.onboarded_at, il.acceptance_form_pdf, il.qr_token,
               e.name as enterprise_name
        FROM introduction_letters il
        LEFT JOIN enterprises e ON il.enterprise_id = e.id
        WHERE il.student_id = ?
        ORDER BY il.id DESC LIMIT 1
    ", [$sid]);
}

$data = array_merge(
    $studentUser,
    [
        'reg_id' => null,
        'reg_status' => null,
        'registration_date' => null,
        'topic_id' => null,
        'reg_type' => null,
        'plagiarism_score' => null,
        'plagiarism_status' => null,
        'section_id' => null,
        'group_id' => null,
        'section_code' => null,
        'grading_mode' => null,
        'require_outline' => null,
        'course_code' => null,
        'course_name' => null,
        'group_code' => null,
        'group_name' => null,
        'final_score' => null,
        'supervisor_score' => null,
        'examiner_score' => null,
        'council_score' => null,
        'council_remark' => null,
        'topic_title' => null,
        'topic_desc' => null,
        'lecturer_id' => null,
        'lecturer_name' => null,
        'lecturer_email' => null,
        'letter_id' => null,
        'onboarded_status' => null,
        'onboarded_at' => null,
        'acceptance_form_pdf' => null,
        'qr_token' => null,
        'enterprise_name' => null,
    ],
    $regRow ?: [],
    $letterRow ?: []
);

// 2.1 Calculate academic percentage (null if curriculum target unconfigured)
$pct = (($data['total_credits_required'] ?? 0) > 0) ? min(100, round(($data['credits_accumulated'] / $data['total_credits_required']) * 100)) : null;

// 3. NOTIFICATIONS (Top unread)
$unread_count = fetchOne("SELECT COUNT(*) as c FROM notifications WHERE user_id = ? AND is_read = 0", [$sid])['c'];
$top_notifications = fetchAll("SELECT * FROM notifications WHERE user_id = ? AND is_read = 0 ORDER BY created_at DESC LIMIT 2", [$sid]);

// 4. STATE CALCULATION
// States: 1 (Empty), 2 (Pending), 3A (Internship), 3B (Thesis / Course Project), 4 (Finished), 5 (Graded)
$step = '1';
if ($data['reg_id']) {
    if (isset($data['final_score']) && $data['final_score'] !== null) {
        $step = '5';
    } elseif ($data['reg_status'] === 'pending') {
        $step = '2';
    } elseif (in_array($data['reg_status'], ['approved', 'in_progress'], true) || $data['onboarded_status'] === 'onboarded') {
        $step = ($data['reg_type'] === 'internship') ? '3A' : '3B';
    } elseif ($data['reg_status'] === 'completed') {
        $step = '4';
    }
}

// 21-Day Countdown Logic
$show21DayWarning = false;
$daysLeft21 = 0;
if ($step === '3A' && $data['onboarded_status'] === 'onboarded' && !empty($data['onboarded_at'])) {
    $onboardDate = new DateTime($data['onboarded_at']);
    $now = new DateTime();
    $diff = $onboardDate->diff($now);
    $daysElapsed = (int)$diff->format('%a');
    if ($daysElapsed <= 21) {
        $show21DayWarning = true;
        $daysLeft21 = 21 - $daysElapsed;
    }
}

// Milestone Data for Thesis Path
$milestones = [];
if ($step === '3B') {
    $milestones = fetchAll("SELECT * FROM thesis_milestones WHERE student_id = ? AND reg_id = ? ORDER BY phase_order ASC", [$sid, $data['reg_id']]);
}

// Plagiarism metric derived strictly from database (NULL = chưa kiểm tra)
$plagiarism_score = ($data['plagiarism_score'] !== null) ? (float)$data['plagiarism_score'] : null;
$plagiarism_status = (string)($data['plagiarism_status'] ?? '');

// Latest TSA / Copyright submission ID (supports group members in course projects)
$latestCopyrightSubId = 0;
if (!empty($data['reg_id'])) {
    $subRegIds = [(int)$data['reg_id']];
    if (!empty($data['group_id'])) {
        $grpRows = fetchAll("SELECT id FROM registrations WHERE group_id = ?", [(int)$data['group_id']]);
        foreach ($grpRows as $gr) {
            $subRegIds[] = (int)$gr['id'];
        }
        $subRegIds = array_values(array_unique(array_filter($subRegIds)));
    }
    $inSubIds = implode(',', array_fill(0, count($subRegIds), '?'));
    $subIdRow = fetchOne("SELECT id FROM submissions WHERE registration_id IN ({$inSubIds}) ORDER BY id DESC LIMIT 1", $subRegIds);
    $latestCopyrightSubId = (int)($subIdRow['id'] ?? 0);
}

// Co-Mentoring Status (Step 3A) derived strictly from database records
$coMentorStats = ['total' => 0, 'enterprise_pct' => null, 'lecturer_pct' => null, 'has_data' => false];
if ($step === '3A') {
    $entIntern = fetchOne("SELECT id FROM enterprise_internships WHERE student_id = ? AND status IN ('ongoing', 'completed') ORDER BY id DESC LIMIT 1", [$sid]);
    if ($entIntern) {
        $ewStats = fetchOne("
            SELECT COUNT(*) AS total_cnt,
                   SUM(CASE WHEN enterprise_verified_status = 'verified' THEN 1 ELSE 0 END) AS ent_ok,
                   SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) AS lec_ok
            FROM enterprise_weekly_reports WHERE internship_id = ?
        ", [$entIntern['id']]);
        $tCnt = (int)($ewStats['total_cnt'] ?? 0);
        if ($tCnt > 0) {
            $coMentorStats = [
                'total' => $tCnt,
                'enterprise_pct' => (int)round(((int)$ewStats['ent_ok'] / $tCnt) * 100),
                'lecturer_pct' => (int)round(((int)$ewStats['lec_ok'] / $tCnt) * 100),
                'has_data' => true,
            ];
        }
    } elseif (!empty($data['reg_id'])) {
        $wrStats = fetchOne("
            SELECT COUNT(*) AS total_cnt,
                   SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) AS lec_ok
            FROM weekly_reports WHERE registration_id = ?
        ", [$data['reg_id']]);
        $tCnt = (int)($wrStats['total_cnt'] ?? 0);
        if ($tCnt > 0) {
            $coMentorStats = [
                'total' => $tCnt,
                'enterprise_pct' => null,
                'lecturer_pct' => (int)round(((int)$wrStats['lec_ok'] / $tCnt) * 100),
                'has_data' => true,
            ];
        }
    }
}

// Active workspace & contextual academic headline + narrative (Design System v3)
$isCourseWs = ($activeWorkspace && ($activeWorkspace['track_type'] ?? '') === 'course_project')
    || (($data['reg_type'] ?? '') === 'course_project');
$finalScoreVal = ($data['final_score'] !== null) ? (float)$data['final_score'] : null;
$gradeRankLabel = '';
if ($finalScoreVal !== null) {
    if ($finalScoreVal >= 9.0) {
        $gradeRankLabel = 'Xuất sắc';
    } elseif ($finalScoreVal >= 8.0) {
        $gradeRankLabel = 'Giỏi';
    } elseif ($finalScoreVal >= 7.0) {
        $gradeRankLabel = 'Khá';
    } elseif ($finalScoreVal >= 5.0) {
        $gradeRankLabel = 'Đạt yêu cầu';
    } else {
        $gradeRankLabel = 'Chưa đạt';
    }
}

if ($step === '5') {
    if ($isCourseWs) {
        $workspaceHeadline = 'Hoàn tất đánh giá Đồ án Học phần';
        $workspaceNarrative = 'Điểm học phần đã được khóa sổ chính thức và lưu trữ nguyên vẹn kèm bằng chứng dấu thời gian.';
    } elseif (($data['reg_type'] ?? '') === 'internship') {
        $workspaceHeadline = ($finalScoreVal !== null && $finalScoreVal >= 8.0)
            ? 'Hoàn thành xuất sắc Thực tập Tốt nghiệp'
            : 'Hoàn thành chương trình Thực tập Tốt nghiệp';
        $workspaceNarrative = 'Kết quả đánh giá thực tập doanh nghiệp và học thuật đã chốt chính thức trên hệ thống học vụ.';
    } else {
        $workspaceHeadline = ($finalScoreVal !== null && $finalScoreVal >= 8.0)
            ? 'Bảo vệ thành công Khóa luận Tốt nghiệp'
            : 'Hoàn tất đánh giá Khóa luận Tốt nghiệp';
        $workspaceNarrative = 'Biên bản Hội đồng đã khóa sổ chính thức và đồng bộ sang Hồ sơ học thuật điện tử (e-Profile).';
    }
} elseif ($step === '4') {
    $workspaceHeadline = 'Đã hoàn tất nộp hồ sơ — Chờ công bố kết quả';
    $workspaceNarrative = 'Hồ sơ cuối kỳ đã được ghi nhận và đang trong giai đoạn tổng hợp điểm chính thức từ Hội đồng.';
} elseif ($step === '3A') {
    $workspaceHeadline = 'Hành trình Thực tập Doanh nghiệp đang diễn ra';
    $workspaceNarrative = 'Ghi nhận nhật ký hàng tuần và đối soát phản hồi đồng hướng dẫn giữa Giảng viên và Doanh nghiệp.';
} elseif ($step === '3B' && $isCourseWs) {
    $workspaceHeadline = 'Không gian triển khai Đồ án Học phần';
    $workspaceNarrative = 'Phối hợp nhóm thực hiện tiến độ chuyên môn và bảo chứng thời điểm nộp sản phẩm học phần.';
} elseif ($step === '3B') {
    $workspaceHeadline = 'Tiến trình nghiên cứu Khóa luận Tốt nghiệp';
    $workspaceNarrative = 'Bám sát các mốc đề cương, báo cáo định kỳ và chuẩn bị hồ sơ bảo vệ trước Hội đồng Khoa.';
} elseif ($step === '2') {
    $workspaceHeadline = 'Nguyện vọng đề tài đang chờ phê duyệt';
    $workspaceNarrative = 'Hồ sơ đăng ký đã gửi tới Giảng viên hướng dẫn và Khoa để xét duyệt phân bổ chính thức.';
} else {
    $workspaceHeadline = $isCourseWs ? 'Khởi động không gian Đồ án Học phần' : 'Khởi tạo lộ trình Đồ án & Thực tập CTUT';
    $workspaceNarrative = 'Chọn đề tài khóa luận, chương trình thực tập doanh nghiệp B2B hoặc lập nhóm đồ án học phần để bắt đầu.';
}

function h($text)
{
    return htmlspecialchars((string)($text ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="vi" class="scroll-smooth">

<head>
    <?php 
    $page_title = 'Bảng điều khiển';
    include '../includes/student_header.php'; 
    ?>
    <script src="<?= BASE_URL ?>/assets/vendor/chartjs/chart.umd.min.js"></script>
    <style>
        .bento-card {
            border-radius: 0.75rem;
            transition: border-color 160ms cubic-bezier(0.22, 1, 0.36, 1), background-color 160ms cubic-bezier(0.22, 1, 0.36, 1), box-shadow 160ms cubic-bezier(0.22, 1, 0.36, 1);
        }

        .bento-card:hover {
            border-color: #cbd5e1;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.06);
        }

        html.dark .bento-card:hover {
            border-color: #334155;
        }

        @keyframes bentoEntrance {
            0% {
                opacity: 0;
                transform: translateY(10px);
            }
            100% {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .motion-stagger {
            opacity: 0;
            animation: bentoEntrance 0.35s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        }

        .motion-delay-1 { animation-delay: 40ms; }
        .motion-delay-2 { animation-delay: 80ms; }
        .motion-delay-3 { animation-delay: 120ms; }
        .motion-delay-4 { animation-delay: 160ms; }
        .motion-delay-5 { animation-delay: 200ms; }
        .motion-delay-6 { animation-delay: 240ms; }

        .glass-gradient {
            background: #ffffff;
            border: 1px solid #e2e8f0;
        }

        .dark .glass-gradient {
            background: #151922;
            border: 1px solid #262e3d;
        }

        .step-node {
            width: 3rem;
            height: 3rem;
            border-radius: 0.75rem;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background-color 160ms cubic-bezier(0.22, 1, 0.36, 1), border-color 160ms cubic-bezier(0.22, 1, 0.36, 1);
            position: relative;
            z-index: 10;
        }

        .step-active {
            background: #1d4ed8;
            color: #ffffff;
        }

        .apple-btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.375rem;
            background: #1d4ed8;
            color: #ffffff;
            padding: 0.65rem 1.25rem;
            border-radius: 0.5rem;
            font-weight: 600;
            font-size: 0.75rem;
            transition: background-color 160ms cubic-bezier(0.22, 1, 0.36, 1);
        }

        .apple-btn-primary:hover {
            background: #1e40af;
        }

        .apple-btn-secondary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.375rem;
            padding: var(--btn-py-lg, 0.55rem) var(--btn-px-lg, 1.1rem);
            border-radius: 0.5rem;
            font-size: var(--btn-font-scale, 0.75rem);
            font-weight: 600;
            line-height: 1.25;
            background: #f1f5f9;
            color: #0f172a;
            border: 1px solid #cbd5e1;
            transition: background-color 160ms cubic-bezier(0.22, 1, 0.36, 1), border-color 160ms cubic-bezier(0.22, 1, 0.36, 1), color 160ms cubic-bezier(0.22, 1, 0.36, 1);
        }

        .apple-btn-secondary:hover {
            background: #e2e8f0;
            border-color: #94a3b8;
            color: #020617;
        }

        html.dark .apple-btn-secondary {
            background: #1e293b;
            color: #f1f5f9;
            border-color: #334155;
        }

        html.dark .apple-btn-secondary:hover {
            background: #334155;
            border-color: #475569;
            color: #ffffff;
        }

        /* Mobile Smooth Scroll Utilities */
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        .scroll-touch { -webkit-overflow-scrolling: touch; }
        
        @media (max-width: 768px) {
            .mobile-snap-container {
                display: flex;
                overflow-x: auto;
                scroll-snap-type: x mandatory;
                scroll-behavior: smooth;
                -webkit-overflow-scrolling: touch;
                padding-bottom: 1rem;
                margin-left: -1rem;
                margin-right: -1rem;
                padding-left: 1rem;
                padding-right: 1rem;
            }
            .mobile-snap-card {
                scroll-snap-align: center;
                flex-shrink: 0;
                width: 85%;
                margin-right: 1rem;
            }
        }
    </style>
</head>

<body class="text-slate-800 dark:text-slate-200 antialiased min-h-screen flex flex-col transition-colors duration-300">

    <!-- Navbar (direct child of body for shell persistence) -->
    <?php include '../includes/student_navbar.php'; ?>

    <main class="flex-1 w-full max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8 py-8 pb-24 space-y-6">

            <?php
            $status_badge_classes = [
                '1' => 'bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border-blue-200 dark:border-blue-800',
                '2' => 'bg-amber-50 dark:bg-amber-950/50 text-amber-800 dark:text-amber-300 border-amber-200 dark:border-amber-800',
                '3A' => 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800',
                '3B' => 'bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border-blue-200 dark:border-blue-800',
                '4' => 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700',
                '5' => 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800',
            ];
            $status_dot_classes = [
                '1' => 'bg-blue-600',
                '2' => 'bg-amber-600',
                '3A' => 'bg-emerald-600',
                '3B' => 'bg-blue-600',
                '4' => 'bg-slate-500',
                '5' => 'bg-emerald-600',
            ];
            $status_labels = [
                '1' => ($activeWorkspace && ($activeWorkspace['track_type'] ?? '') === 'course_project' ? 'Đồ án học phần' : 'Khởi tạo'),
                '2' => 'Xét duyệt hồ sơ',
                '3A' => 'Thực tập sinh',
                '3B' => ($data['reg_type'] === 'course_project' ? 'Đồ án học phần' : 'Nghiên cứu đồ án'),
                '4' => 'Hoàn tất học kỳ',
                '5' => 'Kết quả cuối cùng',
            ];
            $heroBadgeClass = $status_badge_classes[$step] ?? $status_badge_classes['1'];
            $heroDotClass = $status_dot_classes[$step] ?? $status_dot_classes['1'];
            $heroLabel = $status_labels[$step] ?? 'Không gian sinh viên';
            $isActiveCourseWs = $activeWorkspace && (($activeWorkspace['track_type'] ?? '') === 'course_project' || ($data['reg_type'] ?? '') === 'course_project');

            if ($step === '1' && $isActiveCourseWs && !empty($activeWorkspace['section_id'])) {
                $heroPrimaryHref = 'course-projects.php?section_id=' . (int)$activeWorkspace['section_id'];
                $heroPrimaryLabel = 'Lập nhóm & đăng ký đề tài';
            } elseif ($step === '1') {
                $heroPrimaryHref = 'topics.php';
                $heroPrimaryLabel = 'Khám phá đề tài';
            } elseif ($step === '2') {
                $heroPrimaryHref = 'my-registration.php' . (!empty($data['reg_id']) ? '?reg_id=' . (int)$data['reg_id'] : '');
                $heroPrimaryLabel = 'Chi tiết hồ sơ';
            } elseif ($step === '3A') {
                $heroPrimaryHref = 'logbook.php';
                $heroPrimaryLabel = 'Ghi nhật ký tuần';
            } elseif ($step === '3B' && $isActiveCourseWs) {
                $heroPrimaryHref = 'course-projects.php?section_id=' . (int)($data['section_id'] ?? ($activeWorkspace['section_id'] ?? 0));
                $heroPrimaryLabel = 'Lớp học phần & nhóm';
            } elseif ($step === '3B') {
                $heroPrimaryHref = 'submissions.php?reg_id=' . (int)($data['reg_id'] ?? 0);
                $heroPrimaryLabel = 'Gửi báo cáo tuần';
            } elseif ($step === '4') {
                $heroPrimaryHref = $isActiveCourseWs ? ('course-projects.php?section_id=' . (int)($data['section_id'] ?? 0) . '#final-submit') : 'final-submission.php';
                $heroPrimaryLabel = 'Nộp sản phẩm cuối kỳ';
            } else {
                $heroPrimaryHref = 'results.php' . (!empty($data['reg_id']) ? '?reg_id=' . (int)$data['reg_id'] : '');
                $heroPrimaryLabel = 'Xem bảng điểm';
            }

            $circumference = 201.06;
            $safePct = $pct !== null ? max(0, min(100, (int)$pct)) : 0;
            $donutOffset = $pct !== null ? number_format($circumference * (1 - $safePct / 100), 2, '.', '') : '201.06';

            // Hero telemetry dial & 4-stage lifecycle rail (100% derived from live DB state)
            $heroTrackChip = $isActiveCourseWs
                ? 'Đồ án học phần'
                : ((($data['reg_type'] ?? '') === 'internship') ? 'Thực tập tốt nghiệp' : 'Khóa luận tốt nghiệp');
            $stageCountDone = match ($step) {
                '5' => 4,
                '4' => 3,
                '3A', '3B' => 2,
                '2' => 1,
                default => 0,
            };
            $railPct = match ($step) {
                '5' => 100,
                '4' => 82,
                '3A', '3B' => 58,
                '2' => 28,
                default => 8,
            };
            $dialCircumference = 276.46; // 2 * pi * 44
            if ($step === '5' && $finalScoreVal !== null) {
                $dialRatio = max(0.0, min(1.0, $finalScoreVal / 10.0));
                $dialSubLabel = $gradeRankLabel !== '' ? $gradeRankLabel : 'Đã khóa sổ';
            } else {
                $dialRatio = $railPct / 100.0;
                $dialSubLabel = $stageCountDone . '/4 giai đoạn';
            }
            $dialOffset = number_format($dialCircumference * (1.0 - $dialRatio), 2, '.', '');
            $isStepFive = ($step === '5');
            $stage2Label = (($data['reg_type'] ?? '') === 'internship') ? 'Tiếp nhận DN' : ($isActiveCourseWs ? 'Lập nhóm' : 'Duyệt đề cương');
            $stage3Label = (($data['reg_type'] ?? '') === 'internship') ? 'Nhật ký tuần' : 'Thực hiện';
            $lifecycleNodes = [
                ['label' => 'Đăng ký', 'done' => $stageCountDone >= 1, 'active' => $step === '2'],
                ['label' => $stage2Label, 'done' => $stageCountDone >= 2, 'active' => false],
                ['label' => $stage3Label, 'done' => $stageCountDone >= 3, 'active' => in_array($step, ['3A', '3B'], true)],
                ['label' => 'Chốt điểm', 'done' => $stageCountDone >= 4, 'active' => $step === '4'],
            ];
            ?>

            <!-- HERO SPLIT (Animated Workstation Command + Spotlight Card) -->
            <header class="st-hero-split pb-5 border-b border-slate-200 dark:border-slate-800">
                <div class="st-hero-command flex flex-col justify-between">
                    <div class="st-hero-main-grid relative z-10">
                        <div class="space-y-3 min-w-0">
                            <div class="st-hero-kicker flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center gap-2 px-2.5 py-1 rounded-md border text-xs font-semibold <?= h($heroBadgeClass) ?>">
                                    <span class="st-live-dot <?= h($heroDotClass) ?>" aria-hidden="true"></span>
                                    <?= h($heroLabel) ?>
                                </span>
                                <?php if (!empty($data['reg_id'])): ?>
                                    <span class="px-2.5 py-1 rounded-md bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-mono tabular-nums text-slate-700 dark:text-slate-300">
                                        #REG-<?= str_pad((string)((int)$data['reg_id']), 5, '0', STR_PAD_LEFT) ?>
                                    </span>
                                    <span class="px-2.5 py-1 rounded-md bg-blue-50/80 dark:bg-blue-950/40 border border-blue-200/80 dark:border-blue-800/70 text-xs font-medium text-blue-700 dark:text-blue-300">
                                        <?= h($heroTrackChip) ?>
                                    </span>
                                <?php endif; ?>
                                <?php if ($unread_count > 0): ?>
                                    <a href="notifications.php" class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 rounded-md text-xs font-semibold border border-rose-200 dark:border-rose-800 hover:bg-rose-100 transition-colors no-underline tabular-nums">
                                        <span class="material-symbols-outlined text-[15px]" aria-hidden="true">notifications_active</span>
                                        <?= (int)$unread_count ?> chưa đọc
                                    </a>
                                <?php endif; ?>
                            </div>

                            <h1 class="st-hero-title m-0">
                                <?= h($workspaceHeadline) ?>
                            </h1>

                            <div class="st-hero-subcopy space-y-1.5">
                                <p class="text-slate-700 dark:text-slate-300 font-medium text-sm m-0 flex flex-wrap items-center gap-x-2 gap-y-1">
                                    <span>Sinh viên: <strong class="font-semibold text-slate-900 dark:text-white"><?= h($data['full_name']) ?></strong></span>
                                    <?php if (!empty($_SESSION['username'])): ?>
                                        <span class="text-slate-300 dark:text-slate-600" aria-hidden="true">·</span>
                                        <span class="font-mono tabular-nums text-xs px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">MSSV <?= h((string)$_SESSION['username']) ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($data['class_name'])): ?>
                                        <span class="font-mono tabular-nums text-xs text-slate-500 dark:text-slate-400">Lớp <?= h($data['class_name']) ?></span>
                                    <?php endif; ?>
                                </p>
                                <p class="text-xs sm:text-[13px] text-slate-500 dark:text-slate-400 leading-relaxed m-0 max-w-xl">
                                    <?= h($workspaceNarrative) ?>
                                </p>
                            </div>

                            <div class="st-hero-actions flex flex-wrap items-center gap-2.5 pt-1">
                                <a href="<?= h($heroPrimaryHref) ?>" class="apple-btn-primary min-h-[42px] no-underline">
                                    <span><?= h($heroPrimaryLabel) ?></span>
                                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_forward</span>
                                </a>
                                <a href="e-profile.php" class="apple-btn-secondary min-h-[42px] no-underline">
                                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">verified_user</span>
                                    <span>Hồ sơ e-Profile</span>
                                </a>
                                <?php if ($isStepFive && !$isActiveCourseWs): ?>
                                    <a href="completion-certificate.php" class="apple-btn-secondary min-h-[42px] no-underline">
                                        <span class="material-symbols-outlined text-[16px] text-emerald-700 dark:text-emerald-400" aria-hidden="true">workspace_premium</span>
                                        <span>Chứng nhận số</span>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Right Visual Telemetry Dial (eliminates dead whitespace with real academic metric) -->
                        <div class="st-hero-dial" aria-label="Chỉ số tiến độ và kết quả hồ sơ">
                            <div class="relative w-[124px] h-[124px] flex items-center justify-center">
                                <span class="st-dial-orbit" aria-hidden="true"></span>
                                <svg width="104" height="104" viewBox="0 0 104 104" class="-rotate-90 relative z-10" aria-hidden="true">
                                    <circle cx="52" cy="52" r="44" fill="none" stroke-width="6.5" class="st-dial-track" />
                                    <circle cx="52" cy="52" r="44" fill="none" stroke-width="6.5" stroke-linecap="round"
                                            class="st-dial-arc <?= $isStepFive ? 'is-emerald' : '' ?>"
                                            stroke-dasharray="276.46"
                                            stroke-dashoffset="<?= h($dialOffset) ?>" />
                                </svg>
                                <div class="absolute inset-0 flex flex-col items-center justify-center text-center z-20">
                                    <?php if ($isStepFive && $finalScoreVal !== null): ?>
                                        <span class="text-[10px] font-medium text-slate-500 dark:text-slate-400 leading-none mb-0.5">Điểm chốt</span>
                                        <span class="text-xl font-bold font-mono tabular-nums text-slate-900 dark:text-white leading-tight js-counter" data-target="<?= (float)$finalScoreVal ?>" data-decimals="2"><?= number_format($finalScoreVal, 2) ?></span>
                                        <span class="text-[10px] font-mono text-emerald-700 dark:text-emerald-400 font-semibold">/ 10.0</span>
                                    <?php else: ?>
                                        <span class="text-[10px] font-medium text-slate-500 dark:text-slate-400 leading-none mb-0.5">Tiến độ</span>
                                        <span class="text-xl font-bold font-mono tabular-nums text-slate-900 dark:text-white leading-tight"><?= (int)$railPct ?>%</span>
                                        <span class="text-[10px] font-mono text-blue-700 dark:text-blue-400 font-semibold">Học kỳ</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <span class="mt-2 inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-[11px] font-semibold <?= $isStepFive ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800' : 'bg-blue-50 dark:bg-blue-950/50 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800' ?>">
                                <span class="material-symbols-outlined text-[13px]" aria-hidden="true"><?= $isStepFive ? 'verified' : 'timeline' ?></span>
                                <?= h($dialSubLabel) ?>
                            </span>
                        </div>
                    </div>

                    <!-- Animated 4-Stage Academic Lifecycle Rail -->
                    <div class="st-hero-rail relative z-10">
                        <div class="st-rail-bar" aria-hidden="true">
                            <div class="st-rail-fill <?= $isStepFive ? 'is-emerald' : '' ?>" style="width: <?= (int)$railPct ?>%;"></div>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                            <?php foreach ($lifecycleNodes as $nodeIdx => $node): ?>
                                <div class="flex items-center gap-1.5 min-w-0">
                                    <span class="w-4 h-4 rounded-full flex items-center justify-center text-[10px] font-mono font-semibold shrink-0 <?= $node['done'] ? ($isStepFive ? 'bg-emerald-600 text-white' : 'bg-blue-700 text-white') : ($node['active'] ? 'bg-amber-500 text-white' : 'bg-slate-200 dark:bg-slate-800 text-slate-500 dark:text-slate-400') ?>">
                                        <?= $node['done'] ? '✓' : (int)($nodeIdx + 1) ?>
                                    </span>
                                    <span class="text-xs truncate <?= ($node['done'] || $node['active']) ? 'font-semibold text-slate-800 dark:text-slate-200' : 'font-medium text-slate-400 dark:text-slate-500' ?>">
                                        <?= h($node['label']) ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Right Spotlight Card (Light & Dark Design System v3) -->
                <div class="st-spotlight-card flex flex-col justify-between gap-4">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-blue-700 dark:text-blue-400">
                                <span class="material-symbols-outlined text-[15px]" aria-hidden="true">auto_awesome_motion</span>
                                Tiêu điểm không gian
                            </span>
                            <span class="text-xs font-mono tabular-nums text-slate-500 dark:text-slate-400"><?= date('H:i · d/m/Y') ?></span>
                        </div>
                        <h2 class="st-spotlight-title text-base sm:text-[17px] font-semibold text-slate-900 dark:text-white leading-snug m-0"
                            title="<?= h((string)($data['topic_title'] ?? ($activeWorkspace['label'] ?? ''))) ?>">
                            <?php if (!empty($data['topic_title'])): ?>
                                <?= h($data['topic_title']) ?>
                            <?php elseif ($activeWorkspace && !empty($activeWorkspace['label'])): ?>
                                <?= h($activeWorkspace['label']) ?>
                            <?php else: ?>
                                Chưa có đề tài đăng ký trong học kỳ
                            <?php endif; ?>
                        </h2>
                        <div class="space-y-1.5 pt-1 text-xs text-slate-600 dark:text-slate-400">
                            <?php if (!empty($data['course_code'])): ?>
                                <p class="m-0 font-mono font-medium text-slate-700 dark:text-slate-300">
                                    <?= h($data['course_code'] . (!empty($data['section_code']) ? ' · ' . $data['section_code'] : '')) ?>
                                    <?php if (!empty($data['group_code'])): ?> · Nhóm <?= h($data['group_code']) ?><?php endif; ?>
                                </p>
                            <?php endif; ?>
                            <?php if (!empty($data['lecturer_name'])): ?>
                                <div class="flex items-center gap-2">
                                    <span class="material-symbols-outlined text-[15px] text-slate-400 shrink-0" aria-hidden="true">person_book</span>
                                    <p class="m-0 truncate">GVHD: <span class="font-semibold text-slate-800 dark:text-slate-200"><?= h($data['lecturer_name']) ?></span></p>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($data['enterprise_name'])): ?>
                                <div class="flex items-center gap-2">
                                    <span class="material-symbols-outlined text-[15px] text-slate-400 shrink-0" aria-hidden="true">apartment</span>
                                    <p class="m-0 truncate">Đơn vị thực tập: <span class="font-semibold text-slate-800 dark:text-slate-200"><?= h($data['enterprise_name']) ?></span></p>
                                </div>
                            <?php endif; ?>
                            <?php if (empty($data['topic_title']) && empty($data['lecturer_name']) && empty($data['enterprise_name'])): ?>
                                <p class="m-0">Chọn lộ trình khóa luận, thực tập doanh nghiệp hoặc lớp đồ án học phần để bắt đầu.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3">
                        <span class="text-xs font-mono tabular-nums text-slate-500 dark:text-slate-400">
                            <?php if ($step === '5' && $data['final_score'] !== null): ?>
                                Điểm chốt: <strong class="text-emerald-700 dark:text-emerald-400"><?= number_format((float)$data['final_score'], 2) ?></strong>
                                <?php if ($gradeRankLabel !== ''): ?> · <span class="text-slate-600 dark:text-slate-300 font-sans font-medium"><?= h($gradeRankLabel) ?></span><?php endif; ?>
                            <?php elseif (!empty($data['registration_date'])): ?>
                                ĐK: <?= date('d/m/Y', strtotime((string)$data['registration_date'])) ?>
                            <?php else: ?>
                                <?= count($allWorkspaces) ?> không gian khả dụng
                            <?php endif; ?>
                        </span>
                        <a href="<?= h(!empty($data['reg_id']) ? ('my-registration.php?reg_id=' . (int)$data['reg_id']) : ($isActiveCourseWs ? 'course-projects.php' : 'topics.php')) ?>" class="st-spotlight-cta text-xs font-semibold text-blue-700 dark:text-blue-400 hover:underline no-underline">
                            <span>Xem chi tiết</span>
                            <span class="st-cta-arrow" aria-hidden="true">&rarr;</span>
                        </a>
                    </div>
                </div>
            </header>

            <!-- COMPACT ATTENTION ROW (Notifications & 21-Day Guard) -->
            <?php if (!empty($top_notifications) || $show21DayWarning): ?>
                <div class="space-y-2.5">
                    <?php if ($show21DayWarning): ?>
                        <div class="st-attention-row is-warning">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="material-symbols-outlined text-[18px] shrink-0" aria-hidden="true">alarm</span>
                                <p class="text-xs sm:text-sm font-medium m-0">
                                    <strong>Trạm 21 ngày:</strong> Còn <span class="font-mono font-semibold tabular-nums"><?= (int)$daysLeft21 ?></span> ngày để quyết định đổi đơn vị thực tập.
                                </p>
                            </div>
                            <a href="change_company.php" class="px-3 py-1.5 rounded-lg bg-white dark:bg-slate-900 border border-amber-300 dark:border-amber-700 text-amber-900 dark:text-amber-200 text-xs font-semibold hover:bg-amber-100 transition-colors no-underline shrink-0">
                                Yêu cầu đổi đơn vị
                            </a>
                        </div>
                    <?php endif; ?>
                    <?php foreach ($top_notifications as $notif): ?>
                        <div class="st-attention-row <?= $notif['type'] === 'error' ? 'is-danger' : 'is-warning' ?>">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="material-symbols-outlined text-[18px] shrink-0" aria-hidden="true"><?= $notif['type'] === 'error' ? 'priority_high' : 'campaign' ?></span>
                                <p class="text-xs sm:text-sm font-medium m-0"><?= h($notif['message']) ?></p>
                            </div>
                            <a href="notifications.php" class="px-3 py-1.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 text-xs font-semibold hover:bg-slate-50 transition-colors no-underline shrink-0">Chi tiết</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- TELEMETRY STRIP (GPA + Conduct/Workspaces + SVG Credit Donut) -->
            <section class="st-telemetry-grid" aria-label="Chỉ số học vụ tổng hợp">
                <div class="st-kpi-tile">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Điểm trung bình (GPA)</span>
                        <span class="material-symbols-outlined text-[18px] text-blue-700 dark:text-blue-400" aria-hidden="true">analytics</span>
                    </div>
                    <?php $hasGpa = is_numeric($data['gpa'] ?? null); ?>
                    <p class="<?= $hasGpa ? 'text-2xl js-counter' : 'text-lg' ?> font-semibold text-blue-700 dark:text-blue-400 font-mono tabular-nums m-0"<?= $hasGpa ? ' data-target="' . (float)$data['gpa'] . '" data-decimals="2"' : '' ?>><?= $hasGpa ? number_format((float)$data['gpa'], 2) : 'Chưa cập nhật' ?></p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 m-0">Hệ thống học vụ CTUT</p>
                </div>

                <div class="st-kpi-tile">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Điểm rèn luyện</span>
                        <span class="material-symbols-outlined text-[18px] text-emerald-700 dark:text-emerald-400" aria-hidden="true">award_star</span>
                    </div>
                    <?php $hasConduct = is_numeric($data['conduct_points'] ?? null); ?>
                    <p class="<?= $hasConduct ? 'text-2xl js-counter' : 'text-lg' ?> font-semibold text-emerald-700 dark:text-emerald-400 font-mono tabular-nums m-0"<?= $hasConduct ? ' data-target="' . (float)$data['conduct_points'] . '" data-decimals="0"' : '' ?>><?= $hasConduct ? (int)$data['conduct_points'] : 'Chưa cập nhật' ?></p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 m-0 tabular-nums"><?= count($allWorkspaces) > 0 ? (count($allWorkspaces) . ' không gian học tập') : 'Hồ sơ rèn luyện' ?></p>
                </div>

                <div class="st-donut-card">
                    <div class="min-w-0 space-y-1">
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400 block">Tín chỉ tích lũy</span>
                        <p class="text-xl font-semibold text-slate-900 dark:text-white font-mono tabular-nums m-0">
                            <?= (int)($data['credits_accumulated'] ?? 0) ?>
                            <span class="text-xs font-medium text-slate-500 dark:text-slate-400">
                                <?= !empty($data['total_credits_required']) ? ('/ ' . (int)$data['total_credits_required'] . ' TC') : 'TC' ?>
                            </span>
                        </p>
                        <p class="text-xs text-slate-500 dark:text-slate-400 m-0">
                            <?= $pct !== null ? 'Hoàn thành chương trình' : 'Chưa cấu hình mục tiêu' ?>
                        </p>
                    </div>
                    <div class="relative w-16 h-16 flex items-center justify-center shrink-0">
                        <svg width="64" height="64" viewBox="0 0 80 80" class="-rotate-90" aria-hidden="true">
                            <circle cx="40" cy="40" r="32" fill="none" stroke-width="7" class="st-donut-track" />
                            <circle cx="40" cy="40" r="32" fill="none" stroke-width="7" stroke-linecap="round"
                                    class="st-donut-fill"
                                    stroke-dasharray="201.06"
                                    stroke-dashoffset="<?= $donutOffset ?>" />
                        </svg>
                        <span class="absolute text-xs font-mono font-semibold text-slate-900 dark:text-white tabular-nums">
                            <?= $pct !== null ? ((int)$pct . '%') : '—' ?>
                        </span>
                    </div>
                </div>
            </section>

            <!-- MULTI-PROJECT WORKSPACE SWITCHER / OVERVIEW STRIP -->
            <?php if (count($allWorkspaces) > 1 || ($activeWorkspace && ($activeWorkspace['track_type'] ?? '') === 'course_project')): ?>
                <section class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 rounded-xl shadow-sm">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-lg bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-400 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">workspaces</span>
                            </span>
                            <div>
                                <h3 class="text-sm font-semibold text-slate-900 dark:text-white m-0">Không gian học tập song song</h3>
                                <p class="text-xs font-normal text-slate-500 dark:text-slate-400 m-0">Chuyển đổi nhanh giữa Đồ án học phần (Đồ án 1/2/3) và Khóa luận / Thực tập tốt nghiệp</p>
                            </div>
                        </div>
                        <a href="course-projects.php" class="text-xs font-semibold text-blue-700 dark:text-blue-400 hover:underline no-underline shrink-0">
                            Quản lý đồ án học phần &rarr;
                        </a>
                    </div>
                    <div class="st-ws-strip-grid">
                        <?php foreach ($allWorkspaces as $wsItem):
                            $isCurr = $activeWorkspace && ($wsItem['workspace_key'] ?? '') === ($activeWorkspace['workspace_key'] ?? '');
                            $wsItemTrack = (string)($wsItem['track_type'] ?? 'thesis');
                            $isCourseWs = $wsItemTrack === 'course_project';
                            $wsTrackVi = $isCourseWs
                                ? 'Đồ án HP'
                                : ($wsItemTrack === 'internship' ? 'Thực tập TN' : ($wsItemTrack === 'b2b' ? 'Thực tập DN' : 'Khóa luận TN'));
                        ?>
                        <div class="st-ws-pill-card justify-between <?= $isCurr ? 'is-current' : '' ?>">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2 mb-1">
                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-medium <?= $isCourseWs ? 'bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300' : ($wsItemTrack === 'internship' || $wsItemTrack === 'b2b' ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300' : 'bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300') ?>">
                                        <?= htmlE($wsTrackVi) ?>
                                    </span>
                                    <?php if (!empty($wsItem['group_code'])): ?>
                                        <span class="text-[11px] font-mono font-medium text-emerald-700 dark:text-emerald-400">
                                            Nhóm <?= htmlE($wsItem['group_code']) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <p class="text-xs font-semibold text-slate-900 dark:text-white truncate m-0"><?= htmlE($wsItem['label'] ?? '') ?></p>
                                <p class="text-[11px] font-normal truncate m-0 text-slate-500 dark:text-slate-400">
                                    <?= htmlE($wsItem['subtitle'] ?? ($wsItem['semester_label'] ?? '')) ?>
                                </p>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <?php if ($isCurr): ?>
                                    <span class="px-2.5 py-1 rounded-md bg-blue-700 text-white text-[11px] font-semibold">Đang mở</span>
                                <?php else: ?>
                                    <button type="button"
                                            class="dash-ws-switch px-3 py-1.5 min-h-[44px] rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-white text-xs font-semibold cursor-pointer hover:bg-blue-50"
                                            data-ws-key="<?= htmlE($wsItem['workspace_key'] ?? '') ?>"
                                            data-reg-id="<?= (int)($wsItem['registration_id'] ?? 0) ?>"
                                            data-section-id="<?= (int)($wsItem['section_id'] ?? 0) ?>">
                                        Mở
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

                <!-- MAIN CONTENT AREA (Contextual Rendering) -->
                <div class="lg:col-span-8 space-y-8">

                    <?php if ($step === '1'): ?>
                        <!-- STATE 1: INITIAL / PATH SELECTION -->
                        <div class="space-y-8">
                            <?php if ($activeWorkspace && ($activeWorkspace['track_type'] ?? '') === 'course_project' && !empty($activeWorkspace['section_id'])): ?>
                                <div class="st-spotlight-card flex flex-col md:flex-row md:items-center justify-between gap-6">
                                    <div class="space-y-2">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800 text-blue-700 dark:text-blue-300 text-xs font-medium">
                                            <span class="material-symbols-outlined text-[14px]" aria-hidden="true">layers</span> Lớp đồ án học phần đang chọn
                                        </span>
                                        <h3 class="text-xl font-semibold text-slate-900 dark:text-white m-0"><?= htmlE($activeWorkspace['label'] ?? 'Đồ án học phần') ?></h3>
                                        <p class="text-xs text-slate-600 dark:text-slate-400 m-0 tabular-nums">
                                            <?= htmlE($activeWorkspace['subtitle'] ?? '') ?>
                                            <?= $activeSectionCtx ? ' · Quy mô nhóm ' . (int)$activeSectionCtx['min_team_size'] . '–' . (int)$activeSectionCtx['max_team_size'] . ' SV' : '' ?>
                                        </p>
                                    </div>
                                    <a href="course-projects.php?section_id=<?= (int)$activeWorkspace['section_id'] ?>" class="px-5 py-3 min-h-[44px] inline-flex items-center bg-blue-700 hover:bg-blue-600 text-white rounded-lg text-xs font-semibold no-underline shrink-0 shadow-sm transition-colors">
                                        Lập nhóm &amp; đăng ký đề tài
                                    </a>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Track Selection Header -->
                            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-6 sm:p-7 shadow-sm space-y-2">
                                <span class="inline-flex items-center gap-2 px-2.5 py-1 bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800 rounded-md text-xs font-medium">
                                    <span class="w-1.5 h-1.5 rounded-full bg-blue-600"></span>
                                    Cổng đăng ký học kỳ đang mở
                                </span>
                                <h2 class="text-2xl font-semibold tracking-tight text-slate-900 dark:text-white m-0">
                                    Chọn lộ trình học thuật
                                </h2>
                                <p class="text-slate-600 dark:text-slate-400 font-normal text-sm leading-relaxed m-0">
                                    Lựa chọn lộ trình phù hợp với kế hoạch đào tạo của bạn để hệ thống mở khóa quy trình đăng ký tương ứng.
                                </p>
                            </div>

                            <!-- Path Selection: The Big Choice -->
                            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                                <!-- Thesis Path Card -->
                                <div class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-7 h-full flex flex-col justify-between shadow-sm">
                                    <div>
                                        <div class="w-12 h-12 bg-blue-700 text-white rounded-lg flex items-center justify-center mb-5 shadow-sm">
                                            <span class="material-symbols-outlined text-2xl" aria-hidden="true">history_edu</span>
                                        </div>
                                        <h3 class="text-xl font-semibold text-slate-900 dark:text-white mb-2 tracking-tight">Lộ trình nghiên cứu khóa luận</h3>
                                        <p class="text-slate-600 dark:text-slate-400 text-sm font-normal leading-relaxed mb-6">Dành cho sinh viên thực hiện nghiên cứu chuyên sâu, giải quyết bài toán học thuật hoặc phát triển hệ thống theo chuẩn khóa luận.</p>
                                        
                                        <ul class="space-y-3 mb-7 list-none p-0">
                                            <li class="flex items-center gap-2.5 text-sm font-medium text-slate-700 dark:text-slate-300">
                                                <span class="w-5 h-5 rounded-md bg-blue-50 dark:bg-blue-500/15 text-blue-700 dark:text-blue-400 flex items-center justify-center shrink-0"><span class="material-symbols-outlined text-sm" aria-hidden="true">check</span></span>
                                                Hướng dẫn trực tiếp bởi Giảng viên
                                            </li>
                                            <li class="flex items-center gap-2.5 text-sm font-medium text-slate-700 dark:text-slate-300">
                                                <span class="w-5 h-5 rounded-md bg-blue-50 dark:bg-blue-500/15 text-blue-700 dark:text-blue-400 flex items-center justify-center shrink-0"><span class="material-symbols-outlined text-sm" aria-hidden="true">check</span></span>
                                                Kiểm tra tương đồng tài liệu trước bảo vệ
                                            </li>
                                            <li class="flex items-center gap-2.5 text-sm font-medium text-slate-700 dark:text-slate-300">
                                                <span class="w-5 h-5 rounded-md bg-blue-50 dark:bg-blue-500/15 text-blue-700 dark:text-blue-400 flex items-center justify-center shrink-0"><span class="material-symbols-outlined text-sm" aria-hidden="true">check</span></span>
                                                Dấu thời gian RFC 3161 TSA bảo vệ bản quyền
                                            </li>
                                        </ul>
                                    </div>
                                    
                                    <a href="topics.php?type=thesis" class="w-full min-h-[44px] py-2.5 bg-blue-700 hover:bg-blue-600 text-white rounded-lg font-semibold text-xs text-center transition-colors flex items-center justify-center no-underline">
                                        Khám phá đề tài khóa luận
                                    </a>
                                </div>

                                <!-- Internship Path Card -->
                                <div class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-7 h-full flex flex-col justify-between shadow-sm">
                                    <div>
                                        <div class="w-12 h-12 bg-emerald-600 text-white rounded-lg flex items-center justify-center mb-5 shadow-sm">
                                            <span class="material-symbols-outlined text-2xl" aria-hidden="true">work</span>
                                        </div>
                                        <h3 class="text-xl font-semibold text-slate-900 dark:text-white mb-2 tracking-tight">Lộ trình thực tập doanh nghiệp</h3>
                                        <p class="text-slate-600 dark:text-slate-400 text-sm font-normal leading-relaxed mb-6">Dành cho sinh viên trải nghiệm môi trường doanh nghiệp thực tế, ghi nhật ký tuần và đánh giá phối hợp cùng đơn vị tiếp nhận.</p>
                                        
                                        <ul class="space-y-3 mb-7 list-none p-0">
                                            <li class="flex items-center gap-2.5 text-sm font-medium text-slate-700 dark:text-slate-300">
                                                <span class="w-5 h-5 rounded-md bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-400 flex items-center justify-center shrink-0"><span class="material-symbols-outlined text-sm" aria-hidden="true">check</span></span>
                                                Làm việc trực tiếp tại doanh nghiệp đối tác
                                            </li>
                                            <li class="flex items-center gap-2.5 text-sm font-medium text-slate-700 dark:text-slate-300">
                                                <span class="w-5 h-5 rounded-md bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-400 flex items-center justify-center shrink-0"><span class="material-symbols-outlined text-sm" aria-hidden="true">check</span></span>
                                                Theo dõi nhật ký cùng Mentor doanh nghiệp
                                            </li>
                                            <li class="flex items-center gap-2.5 text-sm font-medium text-slate-700 dark:text-slate-300">
                                                <span class="w-5 h-5 rounded-md bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-400 flex items-center justify-center shrink-0"><span class="material-symbols-outlined text-sm" aria-hidden="true">check</span></span>
                                                Cơ hội tiếp nhận nhân sự sau thực tập
                                            </li>
                                        </ul>
                                    </div>
                                    
                                    <a href="topics.php?type=internship" class="w-full min-h-[44px] py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg font-semibold text-xs text-center transition-colors flex items-center justify-center no-underline">
                                        Tìm kiếm đơn vị thực tập
                                    </a>
                                </div>
                            </div>

                            <!-- AI Advisory Gateway Section -->
                            <div class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-sm p-6 sm:p-7 flex flex-col lg:flex-row items-center justify-between gap-6">
                                <div class="space-y-2.5 flex-1 text-center lg:text-left">
                                    <div class="flex items-center justify-center lg:justify-start gap-2">
                                        <span class="material-symbols-outlined text-blue-700 dark:text-blue-400 text-[18px]" aria-hidden="true">auto_awesome</span>
                                        <span class="text-blue-700 dark:text-blue-400 font-semibold text-xs">Công cụ hỗ trợ gợi ý (tham khảo)</span>
                                    </div>
                                    <h3 class="text-xl font-semibold text-slate-900 dark:text-white tracking-tight m-0">Đối chiếu kỹ năng với kho đề tài</h3>
                                    <p class="text-slate-600 dark:text-slate-400 font-normal text-sm max-w-md leading-relaxed m-0">Hệ thống sử dụng từ khóa kỹ năng tự khai báo để gợi ý danh sách đề tài tham khảo phù hợp.</p>
                                </div>

                                <div class="w-full lg:w-1/2 bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 rounded-xl p-4 sm:p-5 space-y-3.5">
                                    <div class="space-y-1.5">
                                        <label for="dash_ai_skills" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Kỹ năng của bạn (tự khai báo)</label>
                                        <input id="dash_ai_skills" type="text" value="<?= h($data['skills'] ?? '') ?>" placeholder="Ví dụ: ReactJS, Python, UX Design..." class="st-stu-control font-medium">
                                    </div>
                                    <a href="topics.php" class="w-full min-h-[44px] py-2.5 bg-blue-700 hover:bg-blue-600 text-white rounded-lg font-semibold text-xs text-center flex items-center justify-center gap-2 transition-colors no-underline">
                                        Xem gợi ý đề tài <span class="material-symbols-outlined text-sm" aria-hidden="true">bolt</span>
                                    </a>
                                </div>
                            </div>

                            <!-- Quick Help / Guidelines -->
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                <div class="bento-card p-6 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl flex flex-col gap-3 shadow-sm">
                                    <span class="material-symbols-outlined text-slate-400" aria-hidden="true">info</span>
                                    <h3 class="font-semibold text-slate-900 dark:text-white text-sm m-0">Quy định chung</h3>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 font-normal leading-relaxed m-0">Đảm bảo tích lũy đủ số tín chỉ quy định trước khi đăng ký khóa luận.</p>
                                </div>
                                <div class="bento-card p-6 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl flex flex-col gap-3 shadow-sm">
                                    <span class="material-symbols-outlined text-slate-400" aria-hidden="true">schedule</span>
                                    <h3 class="font-semibold text-slate-900 dark:text-white text-sm m-0">Hạn chót đăng ký</h3>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 font-normal leading-relaxed m-0">Cổng đăng ký đóng theo lịch học vụ của Khoa; kiểm tra kỹ thông tin trước khi nộp.</p>
                                </div>
                                <div class="bento-card p-6 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl flex flex-col gap-3 shadow-sm">
                                    <span class="material-symbols-outlined text-slate-400" aria-hidden="true">contact_support</span>
                                    <h5 class="font-semibold text-slate-900 dark:text-white text-sm m-0">Hỗ trợ học vụ</h5>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 font-normal leading-relaxed m-0">Liên hệ văn phòng Giáo vụ Khoa khi cần hỗ trợ kỹ thuật hoặc điều chỉnh hồ sơ.</p>
                                </div>
                            </div>
                        </div>

                    <?php elseif ($step === '2'): ?>
                        <!-- STATE 2: PENDING / UNDER REVIEW -->
                        <div class="max-w-4xl mx-auto space-y-6">
                            
                            <!-- Main Status Card -->
                            <div class="bento-card p-8 sm:p-10 text-center bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm">
                                <div class="flex flex-col items-center">
                                    <div class="w-16 h-16 mb-6 rounded-xl bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800 flex items-center justify-center text-amber-600 dark:text-amber-300">
                                        <span class="material-symbols-outlined text-3xl" aria-hidden="true">fact_check</span>
                                    </div>

                                    <h2 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white mb-3 tracking-tight">Hồ sơ đang được thẩm định</h2>
                                    <p class="text-slate-600 dark:text-slate-400 text-sm font-normal max-w-md leading-relaxed mb-8">
                                        Đề tài của bạn đã được chuyển đến Hội đồng chuyên môn và Giảng viên hướng dẫn để xét duyệt tính khả thi.
                                    </p>

                                    <!-- Micro-Timeline -->
                                    <div class="w-full max-w-lg grid grid-cols-3 gap-3 mb-8">
                                        <div class="space-y-2 text-left">
                                            <div class="h-2 bg-emerald-600 rounded-md"></div>
                                            <p class="text-xs font-medium text-emerald-700 dark:text-emerald-300 m-0">Đã tiếp nhận</p>
                                        </div>
                                        <div class="space-y-2 text-center">
                                            <div class="h-2 bg-amber-500 rounded-md"></div>
                                            <p class="text-xs font-medium text-amber-700 dark:text-amber-300 m-0">Đang xét duyệt</p>
                                        </div>
                                        <div class="space-y-2 text-right">
                                            <div class="h-2 bg-slate-200 dark:bg-slate-700 rounded-md"></div>
                                            <p class="text-xs font-medium text-slate-400 m-0">Hoàn tất</p>
                                        </div>
                                    </div>

                                    <!-- Topic Preview Card -->
                                    <div class="w-full bg-slate-50 dark:bg-slate-800/60 rounded-xl p-6 sm:p-8 border border-slate-200 dark:border-slate-700 text-left">
                                        <div class="flex items-start justify-between gap-4 mb-5">
                                            <div class="space-y-1">
                                                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 m-0">Chi tiết đề tài đã nộp</p>
                                                <h3 class="text-lg font-semibold text-slate-900 dark:text-white leading-tight m-0"><?= h($data['topic_title']) ?></h3>
                                            </div>
                                            <div class="px-2.5 py-1 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-md text-xs font-mono tabular-nums text-slate-600 dark:text-slate-300 shrink-0">
                                                #REG-<?= str_pad((string)($data['reg_id'] ?? 0), 5, '0', STR_PAD_LEFT) ?>
                                            </div>
                                        </div>
                                        
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 border-t border-slate-200 dark:border-slate-700 pt-5">
                                            <div>
                                                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Giảng viên hướng dẫn</p>
                                                <p class="text-sm font-semibold text-slate-800 dark:text-slate-200 m-0"><?= h($data['lecturer_name'] ?? 'Chưa chỉ định') ?></p>
                                            </div>
                                            <div>
                                                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Thời gian nộp</p>
                                                <p class="text-sm font-semibold text-slate-800 dark:text-slate-200 font-mono tabular-nums m-0"><?= !empty($data['registration_date']) ? date('d/m/Y H:i', strtotime((string)$data['registration_date'])) : 'Chưa ghi nhận' ?></p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Proactive Actions while waiting -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="bento-card p-6 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl flex items-center gap-4 shadow-sm">
                                    <div class="w-12 h-12 bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 rounded-lg flex items-center justify-center shrink-0">
                                        <span class="material-symbols-outlined text-2xl" aria-hidden="true">menu_book</span>
                                    </div>
                                    <div>
                                        <h4 class="text-sm font-semibold text-slate-900 dark:text-white m-0">Đọc quy chế đồ án</h4>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 font-normal m-0">Chuẩn bị kiến thức nền tảng trong lúc chờ xét duyệt</p>
                                    </div>
                                </div>
                                <a href="my-registration.php" class="bento-card p-6 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 rounded-xl flex items-center gap-4 border border-amber-200 dark:border-amber-800 shadow-sm no-underline transition-colors">
                                    <div class="w-12 h-12 bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-300 rounded-lg flex items-center justify-center shrink-0">
                                        <span class="material-symbols-outlined text-2xl" aria-hidden="true">edit_document</span>
                                    </div>
                                    <div>
                                        <h4 class="text-sm font-semibold text-slate-900 dark:text-white m-0">Chỉnh sửa hồ sơ</h4>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 font-normal m-0">Cập nhật tài liệu nếu cần bổ sung thông tin</p>
                                    </div>
                                </a>
                            </div>
                        </div>

                    <?php elseif ($step === '3A'): ?>
                        <!-- STATE 3A: INTERNSHIP PATH -->
                        <div class="space-y-8">
                            <!-- Gate Status Card -->
                            <div class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-7 sm:p-8 flex flex-col md:flex-row justify-between items-center gap-8 shadow-sm">
                                <div class="flex-1 space-y-5">
                                    <div class="space-y-1.5">
                                        <p class="text-xs font-medium text-blue-700 dark:text-blue-400 m-0">Đơn vị tiếp nhận thực tập</p>
                                        <h2 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight leading-tight m-0"><?= h($data['enterprise_name']) ?></h2>
                                    </div>
                                    <div class="flex flex-wrap gap-2.5">
                                        <a href="internship-letter.php" class="px-5 py-2.5 min-h-[44px] bg-blue-700 hover:bg-blue-600 text-white rounded-lg font-semibold text-xs shadow-sm flex items-center gap-2 no-underline transition-colors">
                                            <span class="material-symbols-outlined text-sm" aria-hidden="true">file_download</span> Tải giấy giới thiệu
                                        </a>
                                        <a href="review-company.php" class="px-5 py-2.5 min-h-[44px] bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 rounded-lg font-semibold text-xs border border-emerald-200 dark:border-emerald-800 hover:bg-emerald-100 transition-colors flex items-center gap-2 no-underline">
                                            <span class="material-symbols-outlined text-sm" aria-hidden="true">rate_review</span> Đánh giá DN
                                        </a>
                                        <a href="change_company.php" class="px-5 py-2.5 min-h-[44px] bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 rounded-lg font-semibold text-xs hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors inline-flex items-center no-underline">Đổi đơn vị</a>
                                    </div>
                                </div>
                                <!-- QR Check-in (tạo offline, không dùng HTTP_HOST hay API QR bên thứ ba) -->
                                <?php
                                $qrCheckinImage = null;
                                if (!empty($data['qr_token'])) {
                                    $basePrefix = defined('BASE_URL') && BASE_URL !== '' ? BASE_URL : '';
                                    $qrCheckinUrl = \App\Services\DocumentVerificationReference::safeOrigin($basePrefix)
                                        . '/verify_qr.php?token=' . rawurlencode((string)$data['qr_token']);
                                    $qrCheckinImage = SimpleQR::getBase64($qrCheckinUrl);
                                }
                                ?>
                                <div class="bg-slate-50 dark:bg-slate-800/60 p-5 rounded-xl border border-slate-200 dark:border-slate-700 text-center">
                                    <div class="w-32 h-32 bg-white p-2 rounded-lg border border-slate-300 dark:border-slate-700 mx-auto mb-3 flex items-center justify-center">
                                        <?php if ($qrCheckinImage !== null): ?>
                                            <img src="<?= htmlE($qrCheckinImage) ?>" alt="QR Code Check-in" class="w-full h-full object-contain">
                                        <?php else: ?>
                                            <span class="text-xs font-medium text-slate-400 px-2">Chưa cấp mã</span>
                                        <?php endif; ?>
                                    </div>
                                    <p class="text-xs font-mono font-medium text-slate-500 dark:text-slate-400 m-0">QR Check-in</p>
                                </div>
                            </div>

                            <!-- Digital Logbook Preview -->
                            <div class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-7 sm:p-8 shadow-sm">
                                <div class="flex flex-col md:flex-row md:items-center justify-between mb-6 gap-4">
                                    <div class="flex items-center gap-3.5">
                                        <div class="w-12 h-12 bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-400 rounded-lg flex items-center justify-center">
                                            <span class="material-symbols-outlined text-2xl" aria-hidden="true">edit_note</span>
                                        </div>
                                        <div>
                                            <h2 class="text-lg font-semibold text-slate-900 dark:text-white m-0">Nhật ký thực tập</h2>
                                            <p class="text-xs font-normal text-slate-500 dark:text-slate-400 mt-0.5 m-0">Digital Internship Logbook</p>
                                        </div>
                                    </div>
                                    <a href="logbook.php" class="inline-flex items-center gap-2 px-4 py-2 min-h-[44px] bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 rounded-lg text-xs font-semibold transition-colors no-underline">
                                        Xem toàn bộ <span class="material-symbols-outlined text-sm" aria-hidden="true">arrow_forward</span>
                                    </a>
                                </div>
                                <div class="space-y-4">
                                    <div class="p-6 bg-slate-50 dark:bg-slate-800/60 rounded-xl border border-slate-200 dark:border-slate-700 flex flex-col md:flex-row items-center justify-between gap-5">
                                        <div class="flex items-center gap-5">
                                            <div class="w-14 h-14 bg-white dark:bg-slate-900 rounded-lg flex flex-col items-center justify-center shadow-sm border border-slate-200 dark:border-slate-700">
                                                <span class="text-[11px] font-medium text-slate-500">Tuần</span>
                                                <span class="text-xl font-semibold text-emerald-700 dark:text-emerald-400 leading-none tabular-nums"><?= date('W') - 1 ?></span>
                                            </div>
                                            <div>
                                                <p class="text-base font-semibold text-slate-900 dark:text-white m-0">Nhiệm vụ tuần hiện tại</p>
                                                <div class="flex items-center gap-3 mt-1">
                                                    <span class="flex items-center gap-1 text-xs font-medium text-slate-500 dark:text-slate-400">
                                                        <span class="material-symbols-outlined text-[14px]" aria-hidden="true">event</span> Hạn nộp: Chủ nhật
                                                    </span>
                                                    <span class="px-2 py-0.5 bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 text-xs font-medium rounded-md">Mới nhất</span>
                                                </div>
                                            </div>
                                        </div>
                                        <a href="logbook.php" class="apple-btn-primary min-h-[44px] inline-flex items-center no-underline">Ghi nhật ký</a>
                                    </div>
                                </div>
                            </div>
                        </div>

                    <?php elseif ($step === '3B'): ?>
                        <!-- STATE 3B: THESIS / COURSE PROJECT PATH -->
                        <div class="space-y-8">
                            <?php if (($data['reg_type'] ?? '') === 'course_project'): ?>
                                <div class="st-spotlight-card">
                                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-5">
                                        <div class="space-y-2">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="px-2.5 py-1 rounded-md bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800 text-blue-700 dark:text-blue-300 text-xs font-mono font-medium">
                                                    <?= htmlE(($data['course_code'] ?? 'ĐA') . ' · ' . ($data['section_code'] ?? '')) ?>
                                                </span>
                                                <?php if (!empty($data['group_code'])): ?>
                                                    <span class="px-2.5 py-1 rounded-md bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 text-xs font-mono font-medium">
                                                        Nhóm <?= htmlE($data['group_code']) ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            <h3 class="text-lg sm:text-xl font-semibold text-slate-900 dark:text-white m-0"><?= htmlE($data['topic_title'] ?? '') ?></h3>
                                            <p class="text-xs text-slate-600 dark:text-slate-400 m-0">
                                                GVHD: <?= htmlE($data['lecturer_name'] ?? '') ?> · <?= !empty($data['require_outline']) ? 'Yêu cầu duyệt đề cương' : 'Không bắt buộc đề cương' ?>
                                            </p>
                                        </div>
                                        <div class="flex flex-wrap gap-2.5 shrink-0">
                                            <a href="course-projects.php?section_id=<?= (int)($data['section_id'] ?? 0) ?>" class="px-4 py-2.5 min-h-[44px] inline-flex items-center bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 rounded-lg text-xs font-semibold no-underline">Lớp HP &amp; nhóm</a>
                                            <a href="course-projects.php?section_id=<?= (int)($data['section_id'] ?? 0) ?>#final-submit" class="px-4 py-2.5 min-h-[44px] inline-flex items-center bg-blue-700 hover:bg-blue-600 text-white rounded-lg text-xs font-semibold no-underline">Nộp cuối kỳ</a>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <!-- Milestone Vertical Stepper -->
                            <div class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-7 sm:p-8 shadow-sm">
                                <h3 class="text-lg font-semibold text-slate-900 dark:text-white mb-6 flex items-center gap-2.5 m-0">
                                    <span class="material-symbols-outlined text-blue-700 dark:text-blue-400" aria-hidden="true">list_alt</span> Bảng tiến độ milestone
                                </h3>
                                <?php if (empty($milestones)): ?>
                                    <div class="p-6 bg-slate-50 dark:bg-slate-800/40 rounded-xl border border-dashed border-slate-200 dark:border-slate-700 text-center">
                                        <p class="text-sm font-medium text-slate-500 dark:text-slate-400 m-0">Chưa có mốc tiến độ (milestone) nào được thiết lập cho đề tài này.</p>
                                    </div>
                                <?php else: ?>
                                <div class="space-y-0 pl-4 relative">
                                    <div class="absolute left-6 top-0 bottom-0 w-0.5 bg-slate-200 dark:bg-slate-700"></div>
                                    <?php foreach ($milestones as $m):
                                        $m_active = ($m['status'] === 'approved' || $m['status'] === 'submitted');
                                        $m_curr = ($m['status'] === 'pending' && (!isset($found_curr)));
                                        if ($m_curr) $found_curr = true;
                                    ?>
                                        <div class="relative pl-12 pb-8 last:pb-0">
                                            <div class="absolute left-0 top-0 w-4 h-4 rounded-full border-2 border-white dark:border-slate-900 z-10 <?= $m_curr ? 'bg-blue-700' : ($m_active ? 'bg-emerald-600' : 'bg-slate-300 dark:bg-slate-700') ?>"></div>
                                            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-3">
                                                <div>
                                                    <p class="text-sm font-semibold <?= $m_active || $m_curr ? 'text-slate-900 dark:text-white' : 'text-slate-500 dark:text-slate-400' ?> m-0"><?= h($m['phase_name']) ?></p>
                                                    <p class="text-xs font-mono text-slate-500 dark:text-slate-400 m-0 mt-0.5 tabular-nums">Mốc thời gian: <?= h($m['deadline_date'] ?? 'Theo kế hoạch') ?></p>
                                                </div>
                                                <?php if ($m_curr): ?>
                                                    <a href="<?= ($data['reg_type'] ?? '') === 'course_project' ? ('course-projects.php?section_id=' . (int)($data['section_id'] ?? 0) . '#final-submit') : 'final-submission.php' ?>" class="px-4 py-2 min-h-[44px] inline-flex items-center bg-blue-700 hover:bg-blue-600 text-white rounded-lg text-xs font-semibold shadow-sm no-underline transition-colors">Tải tài liệu</a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php endif; ?>
                            </div>

                            <!-- Action Cards Zone -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <!-- Weekly Progress Report -->
                                <?php
                                $last_sub = fetchOne("SELECT submitted_at FROM submissions WHERE registration_id = ? ORDER BY submitted_at DESC LIMIT 1", [$data['reg_id']]);
                                $last_sub_date = $last_sub ? date('d/m/Y', strtotime($last_sub['submitted_at'])) : 'Chưa có dữ liệu';
                                ?>
                                <div class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-6 flex flex-col gap-5 h-full shadow-sm">
                                    <div class="flex items-start justify-between">
                                        <div class="w-11 h-11 bg-blue-50 dark:bg-blue-950/60 rounded-lg flex items-center justify-center text-blue-700 dark:text-blue-300">
                                            <span class="material-symbols-outlined text-2xl" aria-hidden="true">pending_actions</span>
                                        </div>
                                        <span class="px-2.5 py-1 bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 text-xs font-medium rounded-md">Tuần này</span>
                                    </div>
                                    <div class="space-y-1">
                                        <h4 class="text-base font-semibold text-slate-900 dark:text-white tracking-tight m-0">Báo cáo tiến độ tuần</h4>
                                        <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed m-0">Cập nhật kết quả làm việc để Giảng viên theo sát tiến độ.</p>
                                    </div>
                                    <div class="flex items-center justify-between gap-3 mt-auto pt-4 border-t border-slate-100 dark:border-slate-800">
                                        <span class="text-xs font-mono font-medium text-slate-500 dark:text-slate-400 tabular-nums">Lần nộp: <?= htmlE($last_sub_date) ?></span>
                                        <a href="submissions.php?reg_id=<?= (int)$data['reg_id'] ?>" class="apple-btn-primary min-h-[44px] shrink-0 no-underline">Gửi báo cáo</a>
                                    </div>
                                </div>

                                <!-- Contact Supervisor -->
                                <div class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-6 flex flex-col gap-5 h-full shadow-sm">
                                    <div class="flex items-start justify-between">
                                        <div class="w-11 h-11 bg-blue-50 dark:bg-blue-950/60 rounded-lg flex items-center justify-center text-blue-700 dark:text-blue-300">
                                            <span class="material-symbols-outlined text-2xl" aria-hidden="true">support_agent</span>
                                        </div>
                                        <span class="px-2.5 py-1 bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 text-xs font-medium rounded-md">Trực tuyến</span>
                                    </div>
                                    <div class="space-y-1">
                                        <h4 class="text-base font-semibold text-slate-900 dark:text-white tracking-tight m-0">Trao đổi với giảng viên</h4>
                                        <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed m-0">Kết nối trực tiếp để nhận tư vấn chuyên môn từ Giảng viên hướng dẫn.</p>
                                    </div>
                                    <div class="flex items-center justify-between gap-3 mt-auto pt-4 border-t border-slate-100 dark:border-slate-800">
                                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Kênh trao đổi học vụ</span>
                                        <a href="supervision-support.php" class="apple-btn-secondary min-h-[44px] shrink-0 no-underline">Xem thông tin</a>
                                    </div>
                                </div>
                            </div>
                        </div>

                    <?php elseif ($step === '4'): ?>
                        <!-- STATE 4: FINISH LINE -->
                        <div class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-8 sm:p-10 text-center shadow-sm">
                            <div class="w-16 h-16 bg-blue-700 text-white rounded-xl flex items-center justify-center mx-auto mb-6 shadow-sm">
                                <span class="material-symbols-outlined text-4xl" aria-hidden="true">workspace_premium</span>
                            </div>
                            <h2 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white mb-3 tracking-tight leading-tight">Hoàn thành giai đoạn thực hiện</h2>
                            <p class="text-slate-600 dark:text-slate-400 text-sm font-normal max-w-lg mx-auto mb-8">Học kỳ này đã hoàn tất. Bạn có thể nộp bản cuối hoặc theo dõi kết quả chấm điểm được cập nhật trên hệ thống.</p>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 max-w-2xl mx-auto">
                                <a href="<?= ($data['reg_type'] ?? '') === 'course_project' ? ('course-projects.php?section_id=' . (int)($data['section_id'] ?? 0) . '#final-submit') : 'final-submission.php' ?>" class="p-6 bento-card bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 rounded-xl flex flex-col items-center gap-3 no-underline">
                                    <div class="w-11 h-11 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg flex items-center justify-center text-slate-600 dark:text-slate-300">
                                        <span class="material-symbols-outlined text-2xl" aria-hidden="true">upload_file</span>
                                    </div>
                                    <p class="text-xs font-semibold text-slate-700 dark:text-slate-200 m-0">Nộp báo cáo / mã nguồn cuối</p>
                                </a>
                                <?php if ($latestCopyrightSubId > 0): ?>
                                <a href="copyright-certificate.php?id=<?= $latestCopyrightSubId ?>" class="p-6 bento-card bg-blue-50 dark:bg-blue-950/40 text-blue-900 dark:text-blue-300 border border-blue-200 dark:border-blue-800 rounded-xl flex flex-col items-center gap-3 no-underline">
                                    <div class="w-11 h-11 bg-white dark:bg-slate-900 border border-blue-200 dark:border-blue-800 rounded-lg flex items-center justify-center text-blue-700 dark:text-blue-300">
                                        <span class="material-symbols-outlined text-2xl" aria-hidden="true">verified</span>
                                    </div>
                                    <p class="text-xs font-semibold text-blue-800 dark:text-blue-300 m-0">Chứng chỉ TSA / SHA-256</p>
                                </a>
                                <?php else: ?>
                                <a href="<?= ($data['reg_type'] ?? '') === 'course_project' ? ('course-projects.php?section_id=' . (int)($data['section_id'] ?? 0) . '#final-submit') : 'final-submission.php' ?>" class="p-6 bento-card bg-slate-50 dark:bg-slate-800/60 text-slate-800 dark:text-slate-100 border border-slate-200 dark:border-slate-700 rounded-xl flex flex-col items-center gap-3 no-underline">
                                    <div class="w-11 h-11 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg flex items-center justify-center text-slate-600 dark:text-slate-300">
                                        <span class="material-symbols-outlined text-2xl" aria-hidden="true">pending_actions</span>
                                    </div>
                                    <p class="text-xs font-semibold text-slate-700 dark:text-slate-200 m-0">Nộp bản cuối để cấp TSA</p>
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>

                    <?php elseif ($step === '5'): ?>
                        <!-- STATE 5: GRADED / FINAL SUCCESS -->
                        <div class="space-y-8">
                            <!-- Hero Completion Summary Card (Design System v3 Light/Dark) -->
                            <div class="bento-card p-6 sm:p-8 rounded-xl bg-white dark:bg-slate-900 text-slate-900 dark:text-white shadow-sm border border-slate-200 dark:border-slate-800">
                                <div class="flex flex-col lg:flex-row items-center justify-between gap-8">
                                    <div class="text-center lg:text-left space-y-4 flex-1">
                                        <div class="inline-flex items-center gap-2 px-3 py-1 bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800 rounded-md">
                                            <span class="material-symbols-outlined text-blue-700 dark:text-blue-400 text-sm" aria-hidden="true">verified</span>
                                            <span class="text-xs font-medium text-blue-700 dark:text-blue-300">Kết quả đã khóa sổ học vụ</span>
                                        </div>
                                        <h2 class="text-2xl sm:text-3xl font-semibold tracking-tight leading-tight text-slate-900 dark:text-white m-0">
                                            Hoàn tất đánh giá học thuật
                                        </h2>
                                        <p class="text-slate-600 dark:text-slate-400 font-normal max-w-md leading-relaxed text-sm m-0">Kết quả học kỳ đã được hội đồng phê duyệt và ghi nhận chính thức vào hồ sơ học thuật số.</p>
                                        
                                        <div class="flex flex-wrap justify-center lg:justify-start gap-2.5 pt-1">
                                            <a href="completion-certificate.php" class="px-4 py-2.5 min-h-[44px] bg-blue-700 hover:bg-blue-600 text-white rounded-lg font-semibold text-xs transition-colors flex items-center gap-2 no-underline">
                                                <span class="material-symbols-outlined text-sm" aria-hidden="true">workspace_premium</span>
                                                Chứng nhận tốt nghiệp
                                            </a>
                                            <a href="e-profile.php" class="px-4 py-2.5 min-h-[44px] bg-slate-50 dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 rounded-lg font-semibold text-xs transition-colors border border-slate-200 dark:border-slate-700 flex items-center gap-2 no-underline">
                                                <span class="material-symbols-outlined text-sm" aria-hidden="true">verified_user</span>
                                                Hồ sơ học thuật số
                                            </a>
                                            <a href="results.php" class="px-4 py-2.5 min-h-[44px] bg-slate-50 dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 rounded-lg font-semibold text-xs transition-colors border border-slate-200 dark:border-slate-700 flex items-center gap-2 no-underline">
                                                <span class="material-symbols-outlined text-sm" aria-hidden="true">fact_check</span>
                                                Bảng điểm &amp; quyết định
                                            </a>
                                        </div>
                                    </div>

                                    <!-- Focal Score Readout -->
                                    <div class="flex flex-col items-center shrink-0 bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 rounded-xl px-8 py-6">
                                        <span class="text-5xl md:text-6xl font-semibold tracking-tight text-blue-700 dark:text-blue-400 font-mono tabular-nums js-counter" data-target="<?= (float)$data['final_score'] ?>" data-decimals="1"><?= number_format($data['final_score'], 1) ?></span>
                                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400 mt-1.5">Điểm cuối cùng</span>
                                        <div class="mt-4 px-4 py-1.5 bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 rounded-md text-xs font-semibold flex items-center gap-1.5">
                                            <span class="material-symbols-outlined text-sm" aria-hidden="true">check_circle</span>
                                            Kết quả: Đạt
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Detailed Grades Breakdown -->
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 motion-card motion-delay-2">
                                <div class="bento-card bento-card-preserve-palette p-6 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-sm">
                                    <div class="flex items-center gap-3 mb-4">
                                        <div class="w-10 h-10 bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-400 rounded-lg flex items-center justify-center">
                                            <span class="material-symbols-outlined text-xl" aria-hidden="true">person_pin</span>
                                        </div>
                                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400 m-0">GV hướng dẫn</p>
                                    </div>
                                    <div class="flex items-baseline gap-1">
                                        <p data-score-kind="supervisor_score" class="<?= $data['supervisor_score'] === null ? 'text-lg' : 'text-4xl' ?> font-semibold text-slate-900 dark:text-white tabular-nums <?= is_numeric($data['supervisor_score']) ? 'js-counter' : '' ?> m-0" data-target="<?= (float)($data['supervisor_score'] ?? 0) ?>" data-decimals="1"><?= $data['supervisor_score'] === null ? 'Chưa có dữ liệu' : number_format((float)$data['supervisor_score'], 1) ?></p>
                                        <?php if (!($data['supervisor_score'] === null)): ?><span class="text-slate-400 font-semibold">/10</span><?php endif; ?>
                                    </div>
                                    <?php if (!($data['supervisor_score'] === null)): ?><div class="mt-5 h-1.5 bg-slate-100 dark:bg-slate-800 rounded-md overflow-hidden">
                                        <div class="h-full bg-blue-600 rounded-md transition-all duration-700" style="width: <?= ($data['supervisor_score'] ?? 0) * 10 ?>%"></div>
                                    </div><?php endif; ?>
                                </div>

                                <div class="bento-card bento-card-preserve-palette p-6 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-sm">
                                    <div class="flex items-center gap-3 mb-4">
                                        <div class="w-10 h-10 bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 rounded-lg flex items-center justify-center">
                                            <span class="material-symbols-outlined text-xl" aria-hidden="true">rate_review</span>
                                        </div>
                                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400 m-0">GV phản biện</p>
                                    </div>
                                    <div class="flex items-baseline gap-1">
                                        <p data-score-kind="examiner_score" class="<?= $data['examiner_score'] === null ? 'text-lg' : 'text-4xl' ?> font-semibold text-slate-900 dark:text-white tabular-nums <?= is_numeric($data['examiner_score']) ? 'js-counter' : '' ?> m-0" data-target="<?= (float)($data['examiner_score'] ?? 0) ?>" data-decimals="1"><?= $data['examiner_score'] === null ? 'Chưa có dữ liệu' : number_format((float)$data['examiner_score'], 1) ?></p>
                                        <?php if (!($data['examiner_score'] === null)): ?><span class="text-slate-400 font-semibold">/10</span><?php endif; ?>
                                    </div>
                                    <?php if (!($data['examiner_score'] === null)): ?><div class="mt-5 h-1.5 bg-slate-100 dark:bg-slate-800 rounded-md overflow-hidden">
                                        <div class="h-full bg-slate-700 dark:bg-slate-600 rounded-md transition-all duration-700" style="width: <?= ($data['examiner_score'] ?? 0) * 10 ?>%"></div>
                                    </div><?php endif; ?>
                                </div>

                                <div class="bento-card bento-card-preserve-palette p-6 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-sm">
                                    <div class="flex items-center gap-3 mb-4">
                                        <div class="w-10 h-10 bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-300 rounded-lg flex items-center justify-center">
                                            <span class="material-symbols-outlined text-xl" aria-hidden="true">groups</span>
                                        </div>
                                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400 m-0">Hội đồng</p>
                                    </div>
                                    <div class="flex items-baseline gap-1">
                                        <p data-score-kind="council_score" class="<?= $data['council_score'] === null ? 'text-lg' : 'text-4xl' ?> font-semibold text-slate-900 dark:text-white tabular-nums <?= is_numeric($data['council_score']) ? 'js-counter' : '' ?> m-0" data-target="<?= (float)($data['council_score'] ?? 0) ?>" data-decimals="1"><?= in_array($data['reg_type'], ['internship', 'course_project'], true) ? 'Không áp dụng' : ($data['council_score'] === null ? 'Chưa có dữ liệu' : number_format((float)$data['council_score'], 1)) ?></p>
                                        <?php if (!(in_array($data['reg_type'], ['internship', 'course_project'], true) || $data['council_score'] === null)): ?><span class="text-slate-400 font-semibold">/10</span><?php endif; ?>
                                    </div>
                                    <?php if (!(in_array($data['reg_type'], ['internship', 'course_project'], true) || $data['council_score'] === null)): ?><div class="mt-5 h-1.5 bg-slate-100 dark:bg-slate-800 rounded-md overflow-hidden">
                                        <div class="h-full bg-amber-500 rounded-md transition-all duration-700" style="width: <?= ($data['council_score'] ?? 0) * 10 ?>%"></div>
                                    </div><?php endif; ?>
                                </div>
                            </div>

                            <!-- Council Remark Section -->
                            <div class="bento-card bento-card-preserve-palette motion-card motion-delay-3 p-6 sm:p-8 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-sm">
                                <h3 class="text-base font-semibold text-slate-900 dark:text-white mb-4 flex items-center gap-2.5 m-0">
                                    <span class="material-symbols-outlined text-blue-700 dark:text-blue-400" aria-hidden="true">comment_bank</span>
                                    Nhận xét từ hội đồng đánh giá
                                </h3>
                                <div class="p-5 sm:p-6 bg-white dark:bg-slate-800/60 rounded-xl border border-slate-200 dark:border-slate-700">
                                    <p class="text-sm sm:text-base font-normal text-slate-700 dark:text-slate-200 leading-relaxed m-0">
                                        <?= !empty($data['council_remark']) ? ('"' . htmlE($data['council_remark']) . '"') : 'Chưa có nhận xét được ghi nhận trong biên bản.' ?>
                                    </p>
                                    <div class="mt-5 pt-4 border-t border-slate-100 dark:border-slate-700 flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-lg bg-blue-50 dark:bg-blue-950/60 flex items-center justify-center text-blue-700 dark:text-blue-300 font-mono font-semibold text-xs border border-blue-200 dark:border-blue-800">CTUT</div>
                                        <div>
                                            <p class="text-xs font-semibold text-slate-900 dark:text-white m-0">Hội đồng chấm khóa luận</p>
                                            <p class="text-[11px] font-normal text-slate-500 dark:text-slate-400 m-0">Xác thực bởi Smart-Thesis TSA System</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                </div>

                <!-- RIGHT SIDEBAR (Shared Logic / Contextual Widgets) -->
                <div class="lg:col-span-4 space-y-6">

                    <!-- Widget 1: Contextual Action (Countdown or Quick Stats) -->
                    <div class="bento-card p-6 rounded-xl shadow-sm <?= $show21DayWarning ? 'bg-amber-50 border border-amber-200' : 'glass-gradient' ?>">
                        <?php if ($show21DayWarning): ?>
                            <div class="flex items-center gap-3.5 mb-5">
                                <div class="w-10 h-10 bg-amber-100 text-amber-700 rounded-lg flex items-center justify-center">
                                    <span class="material-symbols-outlined text-xl" aria-hidden="true">alarm</span>
                                </div>
                                <div>
                                    <h3 class="text-sm font-semibold text-amber-900 m-0">Trạm 21 ngày</h3>
                                    <p class="text-xs font-medium text-amber-700 m-0">Hạn cuối quyết định đổi đơn vị</p>
                                </div>
                            </div>
                            <div class="text-center py-6 bg-white rounded-xl border border-amber-200 mb-5 tabular-nums">
                                <span class="text-5xl font-semibold text-amber-900"><?= $daysLeft21 ?></span>
                                <span class="text-sm font-semibold text-amber-800 ml-1.5">ngày</span>
                            </div>
                            <p class="text-xs text-center text-amber-800 font-normal leading-relaxed mb-5 px-2">Khoảng thời gian theo quy chế để đánh giá mức độ phù hợp tại doanh nghiệp.</p>
                            <a href="change_company.php" class="w-full min-h-[44px] py-2.5 bg-amber-600 hover:bg-amber-700 text-white rounded-lg text-xs font-semibold flex items-center justify-center no-underline transition-colors">Yêu cầu đổi đơn vị</a>
                        <?php else: ?>
                            <div class="flex items-center gap-3.5 mb-4">
                                <div class="w-10 h-10 bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-400 rounded-lg flex items-center justify-center">
                                    <span class="material-symbols-outlined text-xl" aria-hidden="true">fact_check</span>
                                </div>
                                <div>
                                    <h3 class="text-sm font-semibold text-slate-900 dark:text-white m-0">Thông tin học vụ</h3>
                                    <p class="text-xs font-normal text-slate-500 dark:text-slate-400 m-0">Tổng hợp dữ liệu hiện tại</p>
                                </div>
                            </div>
                            <dl class="st-dl-divide">
                                <div>
                                    <dt>Giai đoạn</dt>
                                    <dd><?= h($heroLabel) ?></dd>
                                </div>
                                <div>
                                    <dt>Tiến độ tín chỉ</dt>
                                    <dd class="font-mono tabular-nums"><?= $pct !== null ? ((int)$pct . '% (' . (int)($data['credits_accumulated'] ?? 0) . '/' . (int)$data['total_credits_required'] . ')') : 'Chưa cập nhật' ?></dd>
                                </div>
                                <div>
                                    <dt>Ngày đăng ký</dt>
                                    <dd class="font-mono tabular-nums"><?= !empty($data['registration_date']) ? date('d/m/Y', strtotime((string)$data['registration_date'])) : 'Chưa có' ?></dd>
                                </div>
                                <div>
                                    <dt>Không gian</dt>
                                    <dd class="font-mono tabular-nums"><?= count($allWorkspaces) ?></dd>
                                </div>
                            </dl>
                        <?php endif; ?>
                    </div>

                    <!-- Widget 2: Radar Liêm chính (For Thesis Path) -->
                    <?php if ($step === '3B'): ?>
                        <div class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-6 flex flex-col items-center gap-4 shadow-sm">
                            <div class="flex items-center justify-between w-full">
                                <h2 class="text-xs font-semibold text-slate-500 dark:text-slate-400 m-0">Chỉ số tương đồng tài liệu</h2>
                                <span class="material-symbols-outlined text-blue-700 dark:text-blue-400 text-base" aria-hidden="true">security</span>
                            </div>

                            <div class="relative w-36 h-36 my-2 flex items-center justify-center">
                                <?php if ($plagiarism_score === null): ?>
                                    <div class="absolute inset-0 rounded-full border-[10px] border-slate-100 dark:border-slate-800 pointer-events-none" aria-hidden="true"></div>
                                <?php endif; ?>
                                <canvas id="plagiarismChart"></canvas>
                                <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none px-3 text-center">
                                    <?php if ($plagiarism_score !== null): ?>
                                        <span class="text-2xl font-semibold text-slate-900 dark:text-white tabular-nums"><?= number_format($plagiarism_score, 1) ?>%</span>
                                        <span class="text-[11px] font-medium text-slate-500 mt-0.5"><?= h($plagiarism_status ?: 'Tương đồng') ?></span>
                                    <?php else: ?>
                                        <span class="material-symbols-outlined text-slate-300 dark:text-slate-600 text-3xl mb-1" aria-hidden="true">cloud_upload</span>
                                        <span class="text-[11px] font-medium text-slate-400 leading-tight">Chưa kiểm tra</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <p class="text-xs text-center text-slate-500 dark:text-slate-400 font-normal leading-relaxed px-2 m-0">
                                <?= $plagiarism_score !== null ? 'Chỉ số tham khảo từ hồ sơ kiểm tra trong hệ thống (không phải kết luận đạo văn).' : 'Chưa có dữ liệu kiểm tra tương đồng trong hệ thống.' ?>
                            </p>
                        </div>
                    <?php endif; ?>

                    <!-- Widget 3: Co-Mentoring Status (For Internship) -->
                    <?php if ($step === '3A'): ?>
                        <div class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-6 shadow-sm">
                            <h3 class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-5 m-0">Trạng thái duyệt nhật ký</h3>
                            <?php if (!$coMentorStats['has_data']): ?>
                                <p class="text-xs font-medium text-slate-400 text-center py-4 m-0">Chưa có báo cáo tuần nào được ghi nhận.</p>
                            <?php else: ?>
                            <div class="space-y-4">
                                <?php if ($coMentorStats['enterprise_pct'] !== null): ?>
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center gap-2.5">
                                            <div class="w-8 h-8 bg-emerald-50 text-emerald-600 rounded-lg flex items-center justify-center"><span class="material-symbols-outlined text-sm" aria-hidden="true">verified</span></div>
                                            <span class="text-xs font-medium text-slate-700 dark:text-slate-300">Mentor duyệt</span>
                                        </div>
                                        <span class="text-xs font-semibold text-emerald-600 tabular-nums"><?= (int)$coMentorStats['enterprise_pct'] ?>%</span>
                                    </div>
                                    <div class="w-full h-1.5 bg-slate-100 dark:bg-slate-800 rounded-md overflow-hidden">
                                        <div class="h-full bg-emerald-500" style="width: <?= (int)$coMentorStats['enterprise_pct'] ?>%"></div>
                                    </div>
                                <?php endif; ?>
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-8 h-8 bg-blue-50 text-blue-700 rounded-lg flex items-center justify-center"><span class="material-symbols-outlined text-sm" aria-hidden="true">school</span></div>
                                        <span class="text-xs font-medium text-slate-700 dark:text-slate-300 tabular-nums">Giảng viên duyệt (<?= (int)$coMentorStats['total'] ?> BC)</span>
                                    </div>
                                    <span class="text-xs font-semibold text-blue-700 dark:text-blue-400 tabular-nums"><?= (int)$coMentorStats['lecturer_pct'] ?>%</span>
                                </div>
                                <div class="w-full h-1.5 bg-slate-100 dark:bg-slate-800 rounded-md overflow-hidden">
                                    <div class="h-full bg-blue-600" style="width: <?= (int)$coMentorStats['lecturer_pct'] ?>%"></div>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Quick Actions Shortcuts -->
                    <div class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm space-y-2.5">
                        <h3 class="text-xs font-semibold text-slate-500 dark:text-slate-400 m-0 pb-1">Truy cập nhanh</h3>
                        <a href="profile.php" class="st-shortcut-link">
                            <span class="flex items-center gap-2.5">
                                <span class="material-symbols-outlined text-[18px] text-blue-700 dark:text-blue-400" aria-hidden="true">person</span>
                                <span>Hồ sơ cá nhân</span>
                            </span>
                            <span class="material-symbols-outlined text-[16px] text-slate-400" aria-hidden="true">chevron_right</span>
                        </a>
                        <a href="results.php" class="st-shortcut-link">
                            <span class="flex items-center gap-2.5">
                                <span class="material-symbols-outlined text-[18px] text-emerald-700 dark:text-emerald-400" aria-hidden="true">verified</span>
                                <span>Kết quả &amp; bảng điểm</span>
                            </span>
                            <span class="material-symbols-outlined text-[16px] text-slate-400" aria-hidden="true">chevron_right</span>
                        </a>
                        <a href="notifications.php" class="st-shortcut-link">
                            <span class="flex items-center gap-2.5">
                                <span class="material-symbols-outlined text-[18px] text-amber-600 dark:text-amber-400" aria-hidden="true">notifications</span>
                                <span>Trung tâm thông báo</span>
                            </span>
                            <span class="material-symbols-outlined text-[16px] text-slate-400" aria-hidden="true">chevron_right</span>
                        </a>
                        <a href="e-profile.php" class="st-shortcut-link">
                            <span class="flex items-center gap-2.5">
                                <span class="material-symbols-outlined text-[18px] text-blue-700 dark:text-blue-400" aria-hidden="true">badge</span>
                                <span>Hồ sơ học thuật điện tử</span>
                            </span>
                            <span class="material-symbols-outlined text-[16px] text-slate-400" aria-hidden="true">chevron_right</span>
                        </a>
                    </div>

                </div>

            </div>

        </main>

    <!-- SCRIPTS -->
    <script>
        <?php if ($step === '3B'): ?>
            // Radar Chart (Plagiarism - strictly DB-backed)
            const plagiarismCanvas = document.getElementById('plagiarismChart');
            if (plagiarismCanvas && typeof Chart !== 'undefined') {
                const ctx = plagiarismCanvas.getContext('2d');
                const isDarkTheme = document.documentElement.classList.contains('dark');
                const trackColor = isDarkTheme ? '#1e293b' : '#e2e8f0';
                new Chart(ctx, {
                    type: 'doughnut',
                    data: {
                        datasets: [{
                            data: <?= $plagiarism_score !== null ? '[' . round($plagiarism_score, 1) . ', ' . max(0, 100 - round($plagiarism_score, 1)) . ']' : '[0, 100]' ?>,
                            backgroundColor: <?= $plagiarism_score !== null ? "['#0ea5e9', trackColor]" : "['rgba(0,0,0,0)', trackColor]" ?>,
                            borderWidth: 0,
                            circumference: 360,
                            rotation: 0,
                            cutout: '85%',
                            borderRadius: <?= $plagiarism_score !== null ? '10' : '0' ?>
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                enabled: false
                            }
                        }
                    }
                });
            }
        <?php endif; ?>

        // Smooth Counter & Interactive Motion Initialization
        document.addEventListener('DOMContentLoaded', () => {
            const counters = document.querySelectorAll('.js-counter');
            counters.forEach((el) => {
                const target = parseFloat(el.getAttribute('data-target'));
                const decimals = parseInt(el.getAttribute('data-decimals') || '1', 10);
                if (isNaN(target)) return;
                
                let start = 0;
                const duration = 1200;
                const startTime = performance.now();

                function step(currentTime) {
                    const elapsed = currentTime - startTime;
                    const progress = Math.min(elapsed / duration, 1);
                    const ease = 1 - Math.pow(1 - progress, 3);
                    const current = start + (target - start) * ease;
                    el.textContent = current.toFixed(decimals);
                    if (progress < 1) {
                        requestAnimationFrame(step);
                    } else {
                        el.textContent = target.toFixed(decimals);
                    }
                }
                requestAnimationFrame(step);
            });

            const dashWsCsrf = <?= json_encode(\SmartThesis\Shared\Infrastructure\Security\CsrfManager::generateToken(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
            document.querySelectorAll('.dash-ws-switch').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    const wsKey = btn.getAttribute('data-ws-key') || '';
                    const regId = parseInt(btn.getAttribute('data-reg-id') || '0', 10);
                    const secId = parseInt(btn.getAttribute('data-section-id') || '0', 10);
                    if (typeof window.stSwitchStudentWorkspace === 'function') {
                        await window.stSwitchStudentWorkspace({
                            button: btn,
                            workspaceKey: wsKey,
                            registrationId: regId,
                            sectionId: secId
                        });
                        return;
                    }
                    const body = new URLSearchParams();
                    body.append('csrf_token', dashWsCsrf);
                    if (wsKey) body.append('workspace_key', wsKey);
                    if (regId > 0) body.append('registration_id', String(regId));
                    if (secId > 0) body.append('section_id', String(secId));
                    try {
                        const res = await fetch('../api/student/workspace_switch.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: body.toString()
                        });
                        const json = await res.json();
                        if (res.ok && json && json.success) {
                            window.location.reload();
                        }
                    } catch (err) {
                        console.error('Workspace switch error:', err);
                    }
                });
            });
        });
    </script>

    <?php include '../includes/student_footer.php'; ?>
</body>
</html>