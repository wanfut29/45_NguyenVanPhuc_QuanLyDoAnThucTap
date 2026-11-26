<?php
declare(strict_types=1);

require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/NotificationService.php';
require_once '../services/AuditService.php';
require_once '../services/DocumentService.php';

checkRole('lecturer');
$lid = (int)currentUser();

use SmartThesis\Shared\Infrastructure\Security\CsrfManager;
use SmartThesis\Modules\Submission\Presentation\SubmissionBridge;

// =========================================================================
// 1. XỬ LÝ PHÊ DUYỆT BÁO CÁO TUẦN (SUBMISSION REVIEW & PEDAGOGICAL FEEDBACK)
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['review_report'])) {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        if (file_exists(__DIR__ . '/../includes/error_page.php')) {
            require_once __DIR__ . '/../includes/error_page.php';
            render_error_page(403, 'Phiên làm việc không hợp lệ', 'Lỗi bảo mật: Token CSRF không hợp lệ hoặc đã hết hạn.', 'submissions.php');
        }
        http_response_code(403);
        exit;
    }

    $report_id = (int)($_POST['report_id'] ?? 0);
    $status = in_array($_POST['status'] ?? '', ['approved', 'revision_required'], true) ? $_POST['status'] : 'revision_required';
    $comment = trim((string)($_POST['lecturer_comment'] ?? ''));
    $type = (string)($_POST['report_type'] ?? 'traditional');

    if ($type !== 'b2b') {
        // Luồng truyền thống (Đồ án tốt nghiệp / Thực tập tốt nghiệp truyền thống) — Ủy quyền qua SubmissionBridge [M6.1]
        $result = SubmissionBridge::reviewWeeklyReport(
            $report_id,
            $lid,
            $status,
            $comment
        );

        if ($result->isSuccess()) {
            setFlash('success', $result->getMessage());
        } else {
            setFlash('error', $result->getMessage());
        }
        redirect('submissions.php');
        exit();
    }

    // Luồng Thực tập Doanh nghiệp B2B
    $verify_ownership = fetchOne("
        SELECT w.id, i.student_id, w.week_number,
               i.status AS ei_status, i.is_locked AS ei_is_locked, i.grading_status AS ei_grading_status,
               r.status AS reg_status, r.grading_status AS reg_grading_status
        FROM enterprise_weekly_reports w
        JOIN enterprise_internships i ON w.internship_id = i.id
        LEFT JOIN registrations r ON r.id = i.registration_id
        LEFT JOIN topic_applications ta ON (
            (i.application_id IS NOT NULL AND ta.id = i.application_id)
            OR (i.application_id IS NULL AND ta.student_id = i.student_id AND ta.topic_id = i.topic_id)
        ) AND ta.status = 'accepted'
        WHERE w.id = ? AND COALESCE(r.lecturer_id, ta.lecturer_id) = ?
        LIMIT 1
    ", [$report_id, $lid]);

    if (!$verify_ownership) {
        setFlash('error', 'Hành vi bị từ chối: Bạn không có thẩm quyền đánh giá báo cáo này (IDOR Protection).');
        redirect('submissions.php');
        exit();
    }

    $eiStatus = (string)($verify_ownership['ei_status'] ?? '');
    $eiLocked = (int)($verify_ownership['ei_is_locked'] ?? 0) === 1;
    $eiGradingStatus = (string)($verify_ownership['ei_grading_status'] ?? 'pending');
    $regStatus = $verify_ownership['reg_status'] ?? null;
    $regGradingStatus = (string)($verify_ownership['reg_grading_status'] ?? 'pending');
    if (
        $eiLocked
        || in_array($eiStatus, ['completed', 'suspended', 'revoked'], true)
        || $eiGradingStatus === 'finalized'
        || $regGradingStatus === 'finalized'
        || ($regStatus !== null && in_array((string)$regStatus, ['completed', 'cancelled', 'rejected'], true))
    ) {
        setFlash('error', 'Hồ sơ thực tập đã hoàn tất, bị khóa hoặc đã chốt điểm; không thể cập nhật nhận xét báo cáo tuần.');
        redirect('submissions.php');
        exit();
    }

    // Cập nhật trạng thái và nhận xét của Giảng viên
    execute("UPDATE enterprise_weekly_reports SET status = ?, lecturer_comment = ? WHERE id = ?", [$status, $comment, $report_id]);
    AuditService::log(
        'REVIEW_WEEKLY_REPORT_B2B',
        'enterprise_weekly_report',
        $report_id,
        null,
        [
            'week_number' => (int)$verify_ownership['week_number'],
            'status'      => $status,
            'comment'     => $comment,
        ],
        $lid
    );

    // Gửi thông báo đến sinh viên
    $notif_type = ($status === 'approved') ? 'success' : 'warning';
    $msg = ($status === 'approved') 
        ? "Báo cáo tuần {$verify_ownership['week_number']} của bạn ĐÃ ĐƯỢC DUYỆT ĐẠT." 
        : "Báo cáo tuần {$verify_ownership['week_number']} CẦN CHỈNH SỬA theo nhận xét của Thầy/Cô.";
    NotificationService::send((int)$verify_ownership['student_id'], $notif_type, 'Phản hồi Tiến độ từ Giảng viên', $msg, 'student/submissions.php', true);

    setFlash('success', 'Đã lưu phản hồi báo cáo tiến độ tuần thành công.');
    redirect('submissions.php');
    exit();
}

// =========================================================================
// 2. TRUY VẤN TẤT CẢ SINH VIÊN HƯỚNG DẪN & PHÂN LOẠI CHUẨN (THESIS / INTERNSHIP / B2B)
// =========================================================================
$student_filter = isset($_GET['student']) && trim((string)$_GET['student']) !== '' ? trim((string)$_GET['student']) : null;
$rawTrack = $_GET['track'] ?? 'all';
$track_filter = in_array($rawTrack, ['all', 'capstone', 'course_project'], true) ? (string)$rawTrack : 'all';

$rawTab = $_GET['tab'] ?? ($track_filter === 'course_project' ? 'course_project' : 'all');
$active_tab = in_array($rawTab, ['all', 'thesis', 'internship', 'course_project', 'b2b', 'pending'], true)
    ? (string)$rawTab
    : 'all';

$rawView = $_GET['view'] ?? 'flow';
$active_view = ($rawView === 'reports') ? 'reports' : 'flow';

$search_query = isset($_GET['search']) ? trim((string)$_GET['search']) : '';
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 10;

// A. Nguồn dữ liệu hợp nhất (Đồ án TN + Thực tập truyền thống + Đồ án Học phần + Thực tập B2B)
// Tính toán tổng hợp trong SQL để giảm tải HTML payload và TTFB (BUG-REG-031)
$baseCombinedSql = "
    SELECT
        r.id AS reg_id,
        r.student_id,
        r.topic_id,
        r.section_id,
        r.group_id,
        r.parent_registration_id,
        r.status AS reg_status,
        r.outline_status,
        r.outline_file,
        r.final_submission_status,
        r.eligible_for_defense,
        r.grading_status,
        r.plagiarism_score AS reg_plagiarism_score,
        r.registration_date,
        u.username AS student_code,
        u.full_name AS student_name,
        u.class_name,
        u.email AS student_email,
        t.title AS topic_title,
        t.type AS topic_type,
        cs.section_code,
        c.course_code,
        c.course_name,
        pg.group_code,
        'traditional' AS report_type,
        CASE
            WHEN t.type = 'internship' THEN 'internship'
            WHEN t.type = 'course_project' THEN 'course_project'
            ELSE 'thesis'
        END AS program_type,
        COALESCE(ws.approved_cnt, 0) AS approved_cnt,
        COALESCE(ws.pending_cnt, 0) AS pending_cnt,
        COALESCE(ws.revision_cnt, 0) AS revision_cnt,
        COALESCE(ws.total_cnt, 0) AS total_reports_cnt
    FROM registrations r
    JOIN users u ON r.student_id = u.id
    JOIN topics t ON r.topic_id = t.id
    LEFT JOIN course_sections cs ON r.section_id = cs.id
    LEFT JOIN courses c ON cs.course_id = c.id
    LEFT JOIN project_groups pg ON r.group_id = pg.id
    LEFT JOIN (
        SELECT registration_id,
            SUM(CASE WHEN week_number BETWEEN 1 AND 10 AND status = 'approved' THEN 1 ELSE 0 END) AS approved_cnt,
            SUM(CASE WHEN week_number BETWEEN 1 AND 10 AND status NOT IN ('approved', 'revision_required') THEN 1 ELSE 0 END) AS pending_cnt,
            SUM(CASE WHEN week_number BETWEEN 1 AND 10 AND status = 'revision_required' THEN 1 ELSE 0 END) AS revision_cnt,
            SUM(CASE WHEN week_number BETWEEN 1 AND 10 THEN 1 ELSE 0 END) AS total_cnt
        FROM weekly_reports
        GROUP BY registration_id
    ) ws ON ws.registration_id = r.id
    WHERE r.lecturer_id = ?
      AND r.status IN ('approved', 'in_progress', 'completed')
      AND NOT EXISTS (
          SELECT 1 FROM enterprise_internships ei
          WHERE ei.registration_id = r.id AND ei.status IN ('approved', 'ongoing', 'completed')
      )
      " . ($student_filter !== null ? "AND u.username = ?" : "") . "

    UNION ALL

    SELECT
        i.id AS reg_id,
        i.student_id,
        i.topic_id,
        NULL AS section_id,
        NULL AS group_id,
        NULL AS parent_registration_id,
        i.status AS reg_status,
        'approved' AS outline_status,
        NULL AS outline_file,
        COALESCE(r.final_submission_status, 'none') AS final_submission_status,
        0 AS eligible_for_defense,
        i.grading_status,
        0 AS reg_plagiarism_score,
        COALESCE(i.start_date, i.created_at) AS registration_date,
        u.username AS student_code,
        u.full_name AS student_name,
        u.class_name,
        u.email AS student_email,
        et.title AS topic_title,
        'internship' AS topic_type,
        NULL AS section_code,
        NULL AS course_code,
        NULL AS course_name,
        NULL AS group_code,
        'b2b' AS report_type,
        'b2b' AS program_type,
        COALESCE(bs.approved_cnt, 0) AS approved_cnt,
        COALESCE(bs.pending_cnt, 0) AS pending_cnt,
        COALESCE(bs.revision_cnt, 0) AS revision_cnt,
        COALESCE(bs.total_cnt, 0) AS total_reports_cnt
    FROM enterprise_internships i
    JOIN users u ON i.student_id = u.id
    JOIN enterprise_topics et ON i.topic_id = et.id
    LEFT JOIN registrations r ON r.id = i.registration_id
    LEFT JOIN topic_applications ta ON ta.id = (
        SELECT MAX(ta2.id) FROM topic_applications ta2
        WHERE ((i.application_id IS NOT NULL AND ta2.id = i.application_id)
           OR (i.application_id IS NULL AND ta2.student_id = i.student_id AND ta2.topic_id = i.topic_id))
          AND ta2.status = 'accepted'
    )
    LEFT JOIN (
        SELECT internship_id,
            SUM(CASE WHEN week_number BETWEEN 1 AND 10 AND status = 'approved' THEN 1 ELSE 0 END) AS approved_cnt,
            SUM(CASE WHEN week_number BETWEEN 1 AND 10 AND status NOT IN ('approved', 'revision_required') THEN 1 ELSE 0 END) AS pending_cnt,
            SUM(CASE WHEN week_number BETWEEN 1 AND 10 AND status = 'revision_required' THEN 1 ELSE 0 END) AS revision_cnt,
            SUM(CASE WHEN week_number BETWEEN 1 AND 10 THEN 1 ELSE 0 END) AS total_cnt
        FROM enterprise_weekly_reports
        GROUP BY internship_id
    ) bs ON bs.internship_id = i.id
    WHERE COALESCE(r.lecturer_id, ta.lecturer_id) = ?
      " . ($student_filter !== null ? "AND u.username = ?" : "") . "
";

$baseParams = $student_filter !== null ? [$lid, $student_filter, $lid, $student_filter] : [$lid, $lid];

// B. Thống kê KPI tổng hợp toàn danh sách (1 truy vấn SQL gọn nhẹ)
$kpiRow = fetchOne("
    SELECT
        COUNT(*) AS total_advisees,
        SUM(CASE WHEN program_type = 'thesis' THEN 1 ELSE 0 END) AS count_thesis,
        SUM(CASE WHEN program_type = 'internship' THEN 1 ELSE 0 END) AS count_internship,
        SUM(CASE WHEN program_type = 'course_project' THEN 1 ELSE 0 END) AS count_course_project,
        SUM(CASE WHEN program_type = 'b2b' THEN 1 ELSE 0 END) AS count_b2b,
        COALESCE(SUM(approved_cnt), 0) AS total_approved_reports,
        COALESCE(SUM(pending_cnt), 0) AS total_pending_reports,
        COALESCE(SUM(revision_cnt), 0) AS total_revision_reports,
        COALESCE(SUM(total_reports_cnt), 0) AS total_submitted_reports,
        SUM(CASE WHEN reg_status = 'completed' OR grading_status = 'finalized' THEN 1 ELSE 0 END) AS completed_advisees,
        SUM(CASE WHEN (reg_status = 'completed' OR grading_status = 'finalized') OR eligible_for_defense = 1 OR final_submission_status IN ('approved', 'submitted') OR approved_cnt >= 6 THEN 1 ELSE 0 END) AS on_track_advisees,
        SUM(CASE WHEN NOT ((reg_status = 'completed' OR grading_status = 'finalized') OR eligible_for_defense = 1 OR final_submission_status IN ('approved', 'submitted') OR approved_cnt >= 6 OR outline_status = 'submitted') AND revision_cnt > 0 THEN 1 ELSE 0 END) AS needs_attention_advisees
    FROM ($baseCombinedSql) AS kpi_base
", $baseParams);

$totalAdvisees = (int)($kpiRow['total_advisees'] ?? 0);
$countThesis = (int)($kpiRow['count_thesis'] ?? 0);
$countInternship = (int)($kpiRow['count_internship'] ?? 0);
$countCourseProject = (int)($kpiRow['count_course_project'] ?? 0);
$countB2b = (int)($kpiRow['count_b2b'] ?? 0);
$totalApprovedReports = (int)($kpiRow['total_approved_reports'] ?? 0);
$totalPendingReports = (int)($kpiRow['total_pending_reports'] ?? 0);
$totalRevisionReports = (int)($kpiRow['total_revision_reports'] ?? 0);
$totalAllSubmittedReports = (int)($kpiRow['total_submitted_reports'] ?? 0);
$completedAdviseesCount = (int)($kpiRow['completed_advisees'] ?? 0);
$onTrackAdviseesCount = (int)($kpiRow['on_track_advisees'] ?? 0);
$needsAttentionCount = (int)($kpiRow['needs_attention_advisees'] ?? 0);

// C. Phân trang SQL cho danh sách sinh viên hướng dẫn (LIMIT/OFFSET)
$filterWhere = [];
$filterParams = $baseParams;

if (in_array($active_tab, ['thesis', 'internship', 'course_project', 'b2b'], true)) {
    $filterWhere[] = "program_type = ?";
    $filterParams[] = $active_tab;
} elseif ($active_tab === 'pending') {
    $filterWhere[] = "pending_cnt > 0";
}

if ($search_query !== '') {
    $likeSearch = '%' . $search_query . '%';
    $filterWhere[] = "(student_name LIKE ? OR student_code LIKE ? OR topic_title LIKE ? OR COALESCE(class_name, '') LIKE ? OR COALESCE(course_code, '') LIKE ? OR COALESCE(section_code, '') LIKE ?)";
    array_push($filterParams, $likeSearch, $likeSearch, $likeSearch, $likeSearch, $likeSearch, $likeSearch);
}

$filterWhereSql = !empty($filterWhere) ? (' WHERE ' . implode(' AND ', $filterWhere)) : '';
$filteredBaseSql = "SELECT * FROM ($baseCombinedSql) AS filtered_advisees" . $filterWhereSql;

$filteredCountRow = fetchOne("SELECT COUNT(*) AS total FROM ($filteredBaseSql) AS cnt_tbl", $filterParams);
$totalFilteredAdvisees = (int)($filteredCountRow['total'] ?? 0);
$totalPages = max(1, (int)ceil($totalFilteredAdvisees / $limit));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $limit;

$pagedAdviseesRaw = fetchAll(
    $filteredBaseSql . " ORDER BY pending_cnt DESC, student_name ASC LIMIT {$limit} OFFSET {$offset}",
    $filterParams
);

$tradRegIds = [];
$b2bRegIds = [];
foreach ($pagedAdviseesRaw as $adv) {
    if ($adv['report_type'] === 'b2b') {
        $b2bRegIds[] = (int)$adv['reg_id'];
    } else {
        $tradRegIds[] = (int)$adv['reg_id'];
    }
}
$tradRegIds = array_values(array_unique(array_filter($tradRegIds)));
$b2bRegIds = array_values(array_unique(array_filter($b2bRegIds)));

// Chỉ truy vấn báo cáo tuần của những sinh viên thuộc trang hiện tại (<= 10 SV)
$traditionalReports = [];
if (!empty($tradRegIds)) {
    $inTrad = implode(',', array_fill(0, count($tradRegIds), '?'));
    $traditionalReports = fetchAll("
        SELECT
            w.id, w.registration_id, w.week_number, w.report_paper, w.report_product, w.file_path,
            w.status, w.lecturer_comment, w.created_at, w.plagiarism_score, w.integrity_report_url,
            t.type AS topic_type,
            'traditional' AS report_type
        FROM weekly_reports w
        JOIN registrations r ON w.registration_id = r.id
        JOIN topics t ON r.topic_id = t.id
        WHERE r.lecturer_id = ?
          AND w.registration_id IN ({$inTrad})
        ORDER BY w.week_number ASC, w.created_at ASC
    ", array_merge([$lid], $tradRegIds));
}

$b2bReports = [];
if (!empty($b2bRegIds)) {
    $inB2b = implode(',', array_fill(0, count($b2bRegIds), '?'));
    $b2bReports = fetchAll("
        SELECT
            w.id, w.internship_id AS registration_id, w.week_number, w.report_paper, w.report_product, w.file_path,
            w.status, w.lecturer_comment, w.created_at, NULL AS plagiarism_score, NULL AS integrity_report_url,
            'internship' AS topic_type,
            'b2b' AS report_type
        FROM enterprise_weekly_reports w
        JOIN enterprise_internships i ON w.internship_id = i.id
        WHERE w.internship_id IN ({$inB2b})
        ORDER BY w.week_number ASC, w.created_at ASC
    ", $b2bRegIds);
}

// Nhóm báo cáo theo [report_type][reg_id][week_number]
$reportsMap = [];
$clientReportsList = [];

foreach ($traditionalReports as $rp) {
    $regId = (int)$rp['registration_id'];
    $wn = (int)$rp['week_number'];
    $reportsMap['traditional'][$regId][$wn] = $rp;
}

foreach ($b2bReports as $rp) {
    $regId = (int)$rp['registration_id'];
    $wn = (int)$rp['week_number'];
    $reportsMap['b2b'][$regId][$wn] = $rp;
}

// D. Xây dựng cấu trúc Flow Tiến độ Sinh viên trên trang hiện tại ($studentsFlow)
$studentsFlow = [];

foreach ($pagedAdviseesRaw as $adv) {
    $regId = (int)$adv['reg_id'];
    $repType = (string)$adv['report_type'];
    $studentCode = (string)$adv['student_code'];
    $studentName = (string)$adv['student_name'];
    $className = (string)($adv['class_name'] ?? 'CNTT');
    $studentEmail = (string)($adv['student_email'] ?? '');
    $topicTitle = (string)$adv['topic_title'];
    $topicType = (string)($adv['topic_type'] ?? 'thesis');
    $sectionId = !empty($adv['section_id']) ? (int)$adv['section_id'] : null;
    $courseCode = (string)($adv['course_code'] ?? '');
    $sectionCode = (string)($adv['section_code'] ?? '');
    $groupCode = (string)($adv['group_code'] ?? '');
    $programType = (string)($adv['program_type'] ?? 'thesis');

    $studentReports = $reportsMap[$repType][$regId] ?? [];

    // Khởi tạo lộ trình 10 tuần
    $weeksData = [];
    $studentApprovedWeeks = 0;
    $studentPendingWeeks = 0;
    $studentRevisionWeeks = 0;
    $latestSubmittedWeek = 0;

    for ($w = 1; $w <= 10; $w++) {
        if (isset($studentReports[$w])) {
            $r = $studentReports[$w];
            $st = (string)($r['status'] ?? 'pending');
            if ($st === 'approved') {
                $studentApprovedWeeks++;
            } elseif ($st === 'revision_required') {
                $studentRevisionWeeks++;
            } else {
                $studentPendingWeeks++;
            }
            if ($w > $latestSubmittedWeek) {
                $latestSubmittedWeek = $w;
            }

            $reportItem = [
                'id'                   => (int)$r['id'],
                'week_number'          => $w,
                'status'               => $st,
                'report_paper'         => (string)($r['report_paper'] ?? ''),
                'report_product'       => (string)($r['report_product'] ?? ''),
                'file_path'            => (string)($r['file_path'] ?? ''),
                'lecturer_comment'     => (string)($r['lecturer_comment'] ?? ''),
                'plagiarism_score'     => $r['plagiarism_score'] !== null ? (float)$r['plagiarism_score'] : null,
                'integrity_report_url' => (string)($r['integrity_report_url'] ?? ''),
                'created_at'           => !empty($r['created_at']) ? date('d/m/Y H:i', strtotime((string)$r['created_at'])) : '',
                'report_type'          => $repType,
                'program_type'         => $programType,
                'student_code'         => $studentCode,
                'student_name'         => $studentName,
                'class_name'           => $className,
                'student_email'        => $studentEmail,
                'topic_title'          => $topicTitle,
                'course_code'          => $courseCode,
                'section_code'         => $sectionCode,
                'group_code'           => $groupCode,
            ];

            $weeksData[$w] = $reportItem;
            $clientReportsList[] = $reportItem;
        } else {
            $weeksData[$w] = [
                'id'                   => 0,
                'week_number'          => $w,
                'status'               => 'not_submitted',
                'report_paper'         => '',
                'report_product'       => '',
                'file_path'            => '',
                'lecturer_comment'     => '',
                'plagiarism_score'     => null,
                'integrity_report_url' => '',
                'created_at'           => '',
                'report_type'          => $repType,
                'program_type'         => $programType,
                'student_code'         => $studentCode,
                'student_name'         => $studentName,
                'class_name'           => $className,
                'student_email'        => $studentEmail,
                'topic_title'          => $topicTitle,
                'course_code'          => $courseCode,
                'section_code'         => $sectionCode,
                'group_code'           => $groupCode,
            ];
        }
    }

    // Tính điểm phần trăm hoàn thành tiến độ học thuật (Weighted Progress Calculation)
    $progressPoints = 0;
    $outlineStatus = (string)($adv['outline_status'] ?? 'none');
    if ($outlineStatus === 'approved') {
        $progressPoints += 15;
    } elseif (in_array($outlineStatus, ['submitted', 'pending'], true)) {
        $progressPoints += 5;
    }

    $progressPoints += ($studentApprovedWeeks * 6);
    $progressPoints += ($studentPendingWeeks * 3);

    $finalStatus = (string)($adv['final_submission_status'] ?? 'none');
    if ($finalStatus === 'approved') {
        $progressPoints += 15;
    } elseif (in_array($finalStatus, ['submitted', 'pending'], true)) {
        $progressPoints += 5;
    }

    $isEligibleDefense = ((int)($adv['eligible_for_defense'] ?? 0) === 1);
    if ($isEligibleDefense) {
        $progressPoints += 10;
    }

    $progressPercent = min(100, max(0, $progressPoints));

    // Xác định Stage & Nhãn hành trình chuẩn theo từng loại hình
    $stageLabel = "Đang thực hiện Tuần {$latestSubmittedWeek}/10";
    if ($adv['reg_status'] === 'completed' || ($adv['grading_status'] ?? '') === 'finalized') {
        $stageLabel = "Đã hoàn thành & Nghiệm thu";
    } elseif ($isEligibleDefense) {
        $stageLabel = ($programType === 'thesis') ? "Đủ ĐK Bảo vệ Hội đồng" : ($programType === 'course_project' ? "Đủ ĐK Chốt điểm ĐAHP" : "Đủ ĐK Hoàn thành Thực tập");
    } elseif ($finalStatus === 'approved' || $finalStatus === 'submitted') {
        $stageLabel = ($programType === 'thesis') ? "Giai đoạn Khóa luận Cuối kỳ" : ($programType === 'course_project' ? "Giai đoạn Sản phẩm Đồ án HP" : "Giai đoạn Báo cáo Tổng kết");
    } elseif ($studentApprovedWeeks >= 6) {
        $stageLabel = "Tiến độ Đạt chuẩn ({$studentApprovedWeeks}/10 tuần)";
    } elseif ($outlineStatus === 'submitted') {
        $stageLabel = "Chờ Giảng viên Duyệt Đề cương";
    } elseif ($studentRevisionWeeks > 0) {
        $stageLabel = "Cần chỉnh sửa {$studentRevisionWeeks} báo cáo";
    } elseif ($studentPendingWeeks > 0) {
        $stageLabel = "Có {$studentPendingWeeks} báo cáo chờ duyệt";
    }

    $studentsFlow[] = [
        'reg_id'                 => $regId,
        'student_id'             => (int)$adv['student_id'],
        'student_code'           => $studentCode,
        'student_name'           => $studentName,
        'class_name'             => $className,
        'student_email'          => $studentEmail,
        'topic_id'               => (int)$adv['topic_id'],
        'section_id'             => $sectionId,
        'course_code'            => $courseCode,
        'section_code'           => $sectionCode,
        'group_code'             => $groupCode,
        'topic_title'            => $topicTitle,
        'topic_type'             => $topicType,
        'report_type'            => $repType,
        'program_type'           => $programType,
        'reg_status'             => (string)$adv['reg_status'],
        'outline_status'         => $outlineStatus,
        'outline_file'           => (string)($adv['outline_file'] ?? ''),
        'final_submission_status'=> $finalStatus,
        'eligible_for_defense'   => $isEligibleDefense,
        'grading_status'         => (string)($adv['grading_status'] ?? 'pending'),
        'reg_plagiarism_score'   => $adv['reg_plagiarism_score'] !== null ? (float)$adv['reg_plagiarism_score'] : null,
        'registration_date'      => (string)($adv['registration_date'] ?? ''),
        'weeks'                  => $weeksData,
        'approved_weeks_count'   => $studentApprovedWeeks,
        'pending_weeks_count'    => $studentPendingWeeks,
        'revision_weeks_count'   => $studentRevisionWeeks,
        'latest_week'            => $latestSubmittedWeek,
        'progress_percent'       => $progressPercent,
        'stage_label'            => $stageLabel,
        'needs_attention'        => ($studentPendingWeeks > 0 || $studentRevisionWeeks > 0),
    ];
}

$reviewedReportsCount = $totalApprovedReports + $totalRevisionReports;
$reviewPercent = $totalAllSubmittedReports > 0 ? (int)round(($reviewedReportsCount / $totalAllSubmittedReports) * 100) : 100;
$isServerPaginated = ($totalAdvisees > $limit || $totalPages > 1 || $active_tab !== 'all' || $search_query !== '');

$buildSubPageUrl = static function (int $targetPage) use ($active_tab, $active_view, $search_query, $student_filter): string {
    $params = [];
    if ($active_tab !== 'all') {
        $params['tab'] = $active_tab;
    }
    if ($active_view === 'reports') {
        $params['view'] = 'reports';
    }
    if ($search_query !== '') {
        $params['search'] = $search_query;
    }
    if ($student_filter !== null) {
        $params['student'] = $student_filter;
    }
    if ($targetPage > 1) {
        $params['page'] = $targetPage;
    }
    return 'submissions.php' . (!empty($params) ? ('?' . http_build_query($params)) : '');
};

$page_title = 'Hành trình Tiến độ & Duyệt Báo cáo Tuần | Giảng viên';
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<!-- Client JSON Payload for Interactive Modal & Controllers -->
<script id="submissions-json-data" type="application/json">
<?= json_encode($clientReportsList, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>
</script>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">

    <!-- ===================================================================== -->
    <!-- 1. CONTEXT HEADER SECTION                                             -->
    <!-- ===================================================================== -->
    <header class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 border-b border-slate-200 dark:border-slate-800 pb-5">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2 text-xs font-medium text-blue-700 dark:text-blue-400 mb-1.5">
                <span class="inline-block w-1.5 h-1.5 rounded-full bg-blue-700 dark:bg-blue-400" aria-hidden="true"></span>
                <span>Giảng viên · Điều hành lộ trình &amp; thẩm định tiến độ</span>
                <?php if ($student_filter): ?>
                    <span class="px-2 py-0.5 bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 text-xs font-medium rounded-md border border-blue-200 dark:border-blue-800 ml-1">Lọc: <?= htmlE($student_filter) ?></span>
                <?php endif; ?>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">
                    Hành trình tiến độ &amp; duyệt báo cáo tuần
                </h1>
                <?php if ($student_filter): ?>
                    <a href="submissions.php" class="inline-flex items-center gap-1.5 px-3 py-1.5 min-h-[44px] lg:min-h-0 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 text-xs font-medium rounded-lg border border-slate-200 dark:border-slate-700 transition-colors duration-150 no-underline">
                        <span class="material-symbols-outlined text-sm" aria-hidden="true">close</span> Bỏ lọc sinh viên
                    </a>
                <?php endif; ?>
            </div>
            <p class="text-slate-600 dark:text-slate-400 mt-1.5 text-sm max-w-3xl leading-relaxed mb-0">
                Theo dõi toàn diện 4 mốc học thuật của từng sinh viên hướng dẫn: từ <strong>Đề cương chi tiết</strong>, chuỗi <strong>10 tuần tiến độ</strong>, đến <strong>Bản thảo nghiệm thu</strong> và <strong>Điều kiện bảo vệ / đánh giá</strong> theo từng hệ đào tạo.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <button type="button" onclick="location.reload()" class="px-3.5 py-2 min-h-[44px] lg:min-h-0 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 text-xs sm:text-sm font-medium shadow-sm hover:bg-slate-50 dark:hover:bg-slate-700 hover:border-slate-300 dark:hover:border-slate-600 transition-colors duration-150 flex items-center gap-1.5 cursor-pointer">
                <span class="material-symbols-outlined text-lg" aria-hidden="true">refresh</span> Làm mới dữ liệu
            </button>
            <a href="students.php" class="px-4 py-2 min-h-[44px] lg:min-h-0 rounded-lg bg-blue-700 hover:bg-blue-600 text-white text-xs sm:text-sm font-semibold shadow-sm transition-colors duration-150 flex items-center gap-1.5 no-underline">
                <span class="material-symbols-outlined text-lg" aria-hidden="true">group</span> Danh sách sinh viên
            </a>
        </div>
    </header>

    <!-- Flash Alerts -->
    <?php if (hasFlash('success')): ?>
        <div class="p-4 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-900 dark:text-emerald-200 rounded-xl flex items-center gap-3.5 shadow-sm">
            <div class="w-9 h-9 rounded-lg bg-emerald-600 text-white flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-lg" aria-hidden="true">check_circle</span>
            </div>
            <div>
                <p class="text-sm font-semibold text-emerald-950 dark:text-emerald-200 m-0">Thao tác thành công</p>
                <p class="text-xs text-emerald-800 dark:text-emerald-300 mt-0.5 mb-0"><?= htmlE(getFlash('success')) ?></p>
            </div>
        </div>
    <?php endif; ?>

    <?php if (hasFlash('error')): ?>
        <div class="p-4 bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-900 dark:text-rose-200 rounded-xl flex items-center gap-3.5 shadow-sm">
            <div class="w-9 h-9 rounded-lg bg-rose-600 text-white flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-lg" aria-hidden="true">warning</span>
            </div>
            <div>
                <p class="text-sm font-semibold text-rose-950 dark:text-rose-200 m-0">Thông báo từ hệ thống</p>
                <p class="text-xs text-rose-800 dark:text-rose-300 mt-0.5 mb-0"><?= htmlE(getFlash('error')) ?></p>
            </div>
        </div>
    <?php endif; ?>

    <!-- ===================================================================== -->
    <!-- 2. KPI METRICS DASHBOARD (4 CARDS)                                    -->
    <!-- ===================================================================== -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">

        <!-- Card 1: Focal Metric Card (Dark Slate 900) -->
        <div class="st-kpi-card bg-slate-900 text-white p-6 rounded-xl border border-slate-800 shadow-sm flex flex-col justify-between" data-kpi-card>
            <div>
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-medium text-slate-300">
                        Tiến độ thẩm định tuần
                    </span>
                    <span class="w-9 h-9 rounded-lg bg-white/10 flex items-center justify-center border border-white/10">
                        <span class="material-symbols-outlined text-lg text-blue-400" aria-hidden="true">speed</span>
                    </span>
                </div>
                <div class="flex items-baseline gap-2 mb-1.5">
                    <span class="text-3xl font-semibold font-headline tracking-tight text-white tabular-nums">
                        <?= $reviewPercent ?>%
                    </span>
                    <span class="text-xs text-slate-400 font-medium">hoàn tất</span>
                </div>
                <p class="text-xs text-slate-400 mb-0">
                    Đã thẩm định <strong><?= $reviewedReportsCount ?></strong> trên tổng số <strong><?= $totalAllSubmittedReports ?></strong> báo cáo đã nộp.
                </p>
            </div>

            <div class="mt-5 pt-4 border-t border-slate-800">
                <div class="w-full bg-slate-800 h-2 rounded-full overflow-hidden">
                    <div class="bg-blue-600 h-full rounded-full transition-all duration-300" style="width: <?= $reviewPercent ?>%"></div>
                </div>
                <div class="flex justify-between items-center text-xs text-slate-400 font-medium tabular-nums mt-2">
                    <span><?= $totalAdvisees ?> sinh viên hướng dẫn</span>
                    <span><?= $totalApprovedReports ?> đạt chuẩn</span>
                </div>
            </div>
        </div>

        <!-- Card 2: Báo cáo Chờ Giảng viên Duyệt (Pending Queue) -->
        <div class="st-kpi-card bg-white dark:bg-slate-900 p-6 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between hover:border-slate-300 dark:hover:border-slate-700 transition-colors duration-150" data-kpi-card>
            <div>
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400">
                        Báo cáo chờ duyệt
                    </span>
                    <span class="w-9 h-9 rounded-lg bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400 flex items-center justify-center border border-amber-200 dark:border-amber-800">
                        <span class="material-symbols-outlined text-lg" aria-hidden="true">pending_actions</span>
                    </span>
                </div>
                <div class="flex items-baseline gap-2 mb-1.5">
                    <span class="text-3xl font-semibold font-headline tracking-tight text-slate-900 dark:text-white tabular-nums">
                        <?= $totalPendingReports ?>
                    </span>
                    <span class="text-xs text-amber-700 dark:text-amber-400 font-medium">cần duyệt</span>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400 mb-0">
                    <?= $totalPendingReports > 0 ? 'Báo cáo tuần mới từ sinh viên đang chờ phản hồi học thuật.' : 'Không còn bài nộp nào đang chờ duyệt.' ?>
                </p>
            </div>
            <div class="mt-5 pt-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between">
                <span class="text-xs font-medium <?= $totalPendingReports > 0 ? 'text-amber-700 dark:text-amber-400' : 'text-slate-400' ?> flex items-center gap-1.5">
                    <span class="inline-block w-2 h-2 rounded-full <?= $totalPendingReports > 0 ? 'bg-amber-500' : 'bg-slate-300 dark:bg-slate-700' ?>" aria-hidden="true"></span>
                    <?= $totalPendingReports > 0 ? 'Ưu tiên phản hồi trong 48h' : 'Tiến độ đồng bộ' ?>
                </span>
                <span class="text-xs font-mono font-medium text-slate-400 tabular-nums">SLA 48h</span>
            </div>
        </div>

        <!-- Card 3: Sinh viên Đạt Tiến độ Chuẩn (On-Track) -->
        <div class="st-kpi-card bg-white dark:bg-slate-900 p-6 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between hover:border-slate-300 dark:hover:border-slate-700 transition-colors duration-150" data-kpi-card>
            <div>
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400">
                        Sinh viên đúng tiến độ
                    </span>
                    <span class="w-9 h-9 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 flex items-center justify-center border border-emerald-200 dark:border-emerald-800">
                        <span class="material-symbols-outlined text-lg" aria-hidden="true">verified</span>
                    </span>
                </div>
                <div class="flex items-baseline gap-2 mb-1.5">
                    <span class="text-3xl font-semibold font-headline tracking-tight text-slate-900 dark:text-white tabular-nums">
                        <?= $onTrackAdviseesCount ?>
                    </span>
                    <span class="text-xs text-emerald-700 dark:text-emerald-400 font-medium tabular-nums">/ <?= $totalAdvisees ?> SV</span>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400 mb-0">
                    Sinh viên duy trì nộp bài đúng hạn, đề cương đã duyệt và tiến độ ổn định.
                </p>
            </div>
            <div class="mt-5 pt-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between">
                <span class="text-xs font-medium text-emerald-700 dark:text-emerald-400 flex items-center gap-1">
                    <span class="material-symbols-outlined text-sm" aria-hidden="true">task_alt</span>
                    <?= $completedAdviseesCount ?> SV đã hoàn thành
                </span>
                <span class="text-xs font-medium tabular-nums text-slate-500"><?= $totalApprovedReports ?> tuần Đạt</span>
            </div>
        </div>

        <!-- Card 4: Sinh viên Cần Hỗ trợ / Chỉnh sửa (Needs Attention) -->
        <div class="st-kpi-card bg-white dark:bg-slate-900 p-6 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between hover:border-slate-300 dark:hover:border-slate-700 transition-colors duration-150" data-kpi-card>
            <div>
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400">
                        Cần hỗ trợ / Chỉnh sửa
                    </span>
                    <span class="w-9 h-9 rounded-lg bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 flex items-center justify-center border border-rose-200 dark:border-rose-800">
                        <span class="material-symbols-outlined text-lg" aria-hidden="true">assignment_late</span>
                    </span>
                </div>
                <div class="flex items-baseline gap-2 mb-1.5">
                    <span class="text-3xl font-semibold font-headline tracking-tight text-slate-900 dark:text-white tabular-nums">
                        <?= $totalRevisionReports ?>
                    </span>
                    <span class="text-xs text-rose-600 dark:text-rose-400 font-medium">yêu cầu sửa</span>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400 mb-0">
                    Báo cáo tuần chưa đạt yêu cầu học thuật hoặc sinh viên cần hỗ trợ kỹ thuật kịp thời.
                </p>
            </div>
            <div class="mt-5 pt-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between">
                <span class="text-xs font-medium text-rose-600 dark:text-rose-400 flex items-center gap-1">
                    <span class="material-symbols-outlined text-sm" aria-hidden="true">notification_important</span>
                    <?= $needsAttentionCount ?> SV cần lưu ý
                </span>
                <a href="support-requests.php" class="text-xs font-medium text-blue-700 dark:text-blue-400 hover:underline inline-flex items-center no-underline">Hỗ trợ hướng dẫn &rarr;</a>
            </div>
        </div>

    </div>

    <!-- ===================================================================== -->
    <!-- 3. STICKY TOOLBAR (VIEW TOGGLE & ZERO-RELOAD TABS)                    -->
    <!-- ===================================================================== -->
    <div class="sticky top-[4.75rem] lg:top-[5.25rem] z-20 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-3 sm:p-4 rounded-xl shadow-sm flex flex-col xl:flex-row items-center justify-between gap-3 min-w-0">
        
        <!-- Left: View Mode Switcher + Compact Tab Bar -->
        <div class="flex flex-wrap items-center gap-2.5 w-full xl:w-auto min-w-0">
            
            <!-- View Mode Switcher -->
            <div class="inline-flex p-1 bg-slate-100 dark:bg-slate-800 rounded-lg border border-slate-200 dark:border-slate-700 max-w-full overflow-x-auto no-scrollbar">
                <button type="button" onclick="switchViewMode('flow', this)" id="btn-view-flow" class="view-mode-btn px-3 py-1.5 min-h-[44px] lg:min-h-0 rounded-md text-xs font-semibold transition-colors duration-150 <?= $active_view === 'flow' ? 'bg-white dark:bg-slate-900 text-blue-700 dark:text-blue-400 shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white bg-transparent font-medium' ?> flex items-center gap-1.5 border-none cursor-pointer whitespace-nowrap">
                    <span class="material-symbols-outlined text-base" aria-hidden="true">route</span>
                    <span>Flow tiến độ SV</span>
                </button>
                <button type="button" onclick="switchViewMode('reports', this)" id="btn-view-reports" class="view-mode-btn px-3 py-1.5 min-h-[44px] lg:min-h-0 rounded-md text-xs transition-colors duration-150 <?= $active_view === 'reports' ? 'bg-white dark:bg-slate-900 text-blue-700 dark:text-blue-400 shadow-sm font-semibold' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white bg-transparent font-medium' ?> flex items-center gap-1.5 border-none cursor-pointer whitespace-nowrap tabular-nums">
                    <span class="material-symbols-outlined text-base" aria-hidden="true">grid_view</span>
                    <span>Lưới báo cáo (<?= $totalAllSubmittedReports ?>)</span>
                </button>
            </div>

            <!-- Filter Tabs -->
            <div class="flex flex-wrap items-center gap-1 p-1 bg-slate-100 dark:bg-slate-800 rounded-lg border border-slate-200 dark:border-slate-700 max-w-full min-w-0">
                <button type="button" onclick="filterSubmissions('all', this)" data-filter="all"
                   class="submission-filter-btn min-h-[44px] lg:min-h-0 text-xs <?= $active_tab === 'all' ? 'font-semibold text-blue-700 dark:text-blue-400 bg-white dark:bg-slate-900 px-3 py-1.5 rounded-md shadow-sm' : 'font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white py-1.5 px-3 rounded-md bg-transparent' ?> transition-colors duration-150 whitespace-nowrap outline-none flex items-center gap-1 border-none cursor-pointer">
                    <span>Tất cả</span>
                    <span class="text-[11px] opacity-75 tabular-nums">(<?= $totalAdvisees ?>)</span>
                </button>
                <button type="button" onclick="filterSubmissions('thesis', this)" data-filter="thesis"
                   class="submission-filter-btn min-h-[44px] lg:min-h-0 text-xs <?= $active_tab === 'thesis' ? 'font-semibold text-blue-700 dark:text-blue-400 bg-white dark:bg-slate-900 px-3 py-1.5 rounded-md shadow-sm' : 'font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white py-1.5 px-3 rounded-md bg-transparent' ?> transition-colors duration-150 whitespace-nowrap outline-none flex items-center gap-1 border-none cursor-pointer">
                    <span>Đồ án TN</span>
                </button>
                <button type="button" onclick="filterSubmissions('internship', this)" data-filter="internship"
                   class="submission-filter-btn min-h-[44px] lg:min-h-0 text-xs <?= $active_tab === 'internship' ? 'font-semibold text-blue-700 dark:text-blue-400 bg-white dark:bg-slate-900 px-3 py-1.5 rounded-md shadow-sm' : 'font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white py-1.5 px-3 rounded-md bg-transparent' ?> transition-colors duration-150 whitespace-nowrap outline-none flex items-center gap-1 border-none cursor-pointer">
                    <span>Thực tập TN</span>
                </button>
                <button type="button" onclick="filterSubmissions('course_project', this)" data-filter="course_project"
                   class="submission-filter-btn min-h-[44px] lg:min-h-0 text-xs <?= $active_tab === 'course_project' ? 'font-semibold text-blue-700 dark:text-blue-400 bg-white dark:bg-slate-900 px-3 py-1.5 rounded-md shadow-sm' : 'font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white py-1.5 px-3 rounded-md bg-transparent' ?> transition-colors duration-150 whitespace-nowrap outline-none flex items-center gap-1 border-none cursor-pointer">
                    <span>Đồ án HP</span>
                    <span class="text-[11px] opacity-75 tabular-nums">(<?= $countCourseProject ?>)</span>
                </button>
                <?php if ($countB2b > 0): ?>
                    <button type="button" onclick="filterSubmissions('b2b', this)" data-filter="b2b"
                       class="submission-filter-btn min-h-[44px] lg:min-h-0 text-xs <?= $active_tab === 'b2b' ? 'font-semibold text-blue-700 dark:text-blue-400 bg-white dark:bg-slate-900 px-3 py-1.5 rounded-md shadow-sm' : 'font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white py-1.5 px-3 rounded-md bg-transparent' ?> transition-colors duration-150 whitespace-nowrap outline-none flex items-center gap-1 border-none cursor-pointer">
                        <span>B2B Doanh nghiệp</span>
                    </button>
                <?php endif; ?>
                <button type="button" onclick="filterSubmissions('pending', this)" data-filter="pending"
                   class="submission-filter-btn min-h-[44px] lg:min-h-0 text-xs <?= $active_tab === 'pending' ? 'font-semibold text-blue-700 dark:text-blue-400 bg-white dark:bg-slate-900 px-3 py-1.5 rounded-md shadow-sm' : 'font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white py-1.5 px-3 rounded-md bg-transparent' ?> transition-colors duration-150 whitespace-nowrap outline-none flex items-center gap-1 border-none cursor-pointer">
                    <span>Cần duyệt</span>
                    <span class="text-[11px] opacity-75 tabular-nums">(<?= $totalPendingReports ?>)</span>
                </button>
            </div>

        </div>

        <!-- Right: Real-time Search Box with Instant Clear -->
        <form onsubmit="handleSearchSubmit(event)" class="relative w-full xl:w-80 group flex items-center gap-2 min-w-0">
            <label for="report-search-input" class="sr-only">Tìm theo tên sinh viên, MSSV hoặc đề tài</label>
            <div class="relative flex-1 min-w-0">
                <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 transition-colors text-lg pointer-events-none" aria-hidden="true">search</span>
                <input type="search" id="report-search-input" value="<?= htmlE($search_query) ?>" placeholder="Tìm theo tên SV, MSSV, đề tài..." aria-label="Tìm theo tên sinh viên, MSSV hoặc đề tài" oninput="handleSearchInput()"
                       class="w-full min-h-[44px] lg:min-h-0 pl-10 pr-4 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-medium text-slate-800 dark:text-slate-200 outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-colors duration-150" />
            </div>
            <button type="button" onclick="clearAllFilters()" class="w-11 h-11 lg:w-9 lg:h-9 rounded-lg bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-500 dark:text-slate-300 hover:text-rose-600 hover:bg-slate-50 dark:hover:bg-slate-700 flex items-center justify-center shrink-0 transition-colors duration-150 cursor-pointer" title="Xóa toàn bộ bộ lọc" aria-label="Xóa toàn bộ bộ lọc">
                <span class="material-symbols-outlined text-sm" aria-hidden="true">close</span>
            </button>
        </form>

    </div>

    <!-- ===================================================================== -->
    <!-- 4. VIEW 1: FLOW TIẾN ĐỘ CỦA SINH VIÊN (PRIMARY VIEW)                  -->
    <!-- ===================================================================== -->
    <div id="view-mode-flow" class="<?= $active_view === 'reports' ? 'hidden ' : '' ?>space-y-5">

        <?php if (empty($studentsFlow)): ?>
            <div class="bg-white dark:bg-slate-900 rounded-xl p-12 border border-slate-200 dark:border-slate-800 text-center">
                <div class="w-16 h-16 rounded-xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center mx-auto mb-4 text-slate-400">
                    <span class="material-symbols-outlined text-3xl" aria-hidden="true">person_off</span>
                </div>
                <h2 class="text-lg font-semibold text-slate-900 dark:text-white mb-2">Chưa có sinh viên nào trong danh sách phù hợp</h2>
                <p class="text-sm text-slate-500 dark:text-slate-400 max-w-md mx-auto mb-0">
                    <?= ($search_query !== '' || $active_tab !== 'all') ? 'Không tìm thấy hồ sơ khớp bộ lọc hiện tại. Vui lòng thử lại với từ khóa hoặc tab khác.' : 'Hiện tại giảng viên chưa có sinh viên nào được phân công hoặc đăng ký đề tài chính thức.' ?>
                </p>
            </div>
        <?php else: ?>

            <?php foreach ($studentsFlow as $sf): ?>
                <?php
                $hasPendingInFlow = ($sf['pending_weeks_count'] > 0);
                $hasRevisionInFlow = ($sf['revision_weeks_count'] > 0);
                $flowStatusKey = $hasPendingInFlow ? 'pending' : ($hasRevisionInFlow ? 'revision_required' : 'approved');
                $isThesis = ($sf['program_type'] === 'thesis');
                $isInternship = ($sf['program_type'] === 'internship');
                $isCourseProject = ($sf['program_type'] === 'course_project');
                $isB2b = ($sf['program_type'] === 'b2b');

                $typeNameLabel = $isThesis
                    ? 'Đồ án Tốt nghiệp'
                    : ($isCourseProject ? 'Đồ án Học phần' : ($isInternship ? 'Thực tập Tốt nghiệp' : 'Thực tập B2B'));
                $searchIndexFlow = strtolower($sf['student_name'] . ' ' . $sf['student_code'] . ' ' . $sf['class_name'] . ' ' . $sf['topic_title'] . ' ' . $sf['stage_label'] . ' ' . $typeNameLabel . ' ' . ($sf['course_code'] ?? '') . ' ' . ($sf['section_code'] ?? '') . ' ' . ($sf['group_code'] ?? ''));
                ?>
                <div class="student-flow-card bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-6 shadow-sm hover:border-slate-300 dark:hover:border-slate-700 transition-colors duration-150"
                     data-status="<?= $flowStatusKey ?>"
                     data-type="<?= htmlE($sf['program_type']) ?>"
                     data-search="<?= htmlE($searchIndexFlow) ?>">

                    <!-- Top Row: Student Identity & Overall Progress -->
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-5 border-b border-slate-100 dark:border-slate-800 min-w-0">
                        
                        <!-- Left: Student Info & Topic -->
                        <div class="flex items-start gap-3.5 min-w-0">
                            <!-- Initials Avatar -->
                            <div class="w-11 h-11 rounded-lg <?= $isThesis ? 'bg-blue-700 text-white' : ($isCourseProject ? 'bg-slate-900 text-white' : ($isInternship ? 'bg-emerald-700 text-white' : 'bg-emerald-600 text-white')) ?> flex items-center justify-center font-semibold text-base shrink-0">
                                <?= htmlE(mb_strtoupper(mb_substr((string)$sf['student_name'], 0, 1, 'UTF-8'), 'UTF-8')) ?>
                            </div>

                            <div class="space-y-1 min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-lg font-semibold font-headline text-slate-900 dark:text-white m-0">
                                        <?= htmlE($sf['student_name']) ?>
                                    </h2>
                                    <span class="px-2 py-0.5 rounded-md text-xs font-mono tabular-nums font-medium bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700">
                                        <?= htmlE($sf['student_code']) ?>
                                    </span>
                                    <span class="px-2 py-0.5 rounded-md text-xs font-medium bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-400 border border-slate-200 dark:border-slate-700">
                                        <?= htmlE($sf['class_name']) ?>
                                    </span>
                                    
                                    <!-- Program Type Badge Chính xác -->
                                    <?php if ($isThesis): ?>
                                        <span class="px-2 py-0.5 rounded-md text-xs font-medium bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-blue-800">
                                            Đồ án Tốt nghiệp
                                        </span>
                                    <?php elseif ($isCourseProject): ?>
                                        <span class="px-2 py-0.5 rounded-md text-xs font-medium bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                                            Đồ án Học phần
                                        </span>
                                        <?php if (!empty($sf['course_code']) || !empty($sf['section_code'])): ?>
                                            <span class="px-2 py-0.5 rounded-md text-xs font-mono font-medium bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">
                                                <?= htmlE((string)($sf['course_code'] ?? '')) ?> &middot; <?= htmlE((string)($sf['section_code'] ?? '')) ?>
                                            </span>
                                        <?php endif; ?>
                                        <?php if (!empty($sf['group_code'])): ?>
                                            <span class="px-2 py-0.5 rounded-md text-xs font-medium bg-slate-900 dark:bg-slate-700 text-white">
                                                Nhóm <?= htmlE((string)$sf['group_code']) ?>
                                            </span>
                                        <?php endif; ?>
                                    <?php elseif ($isInternship): ?>
                                        <span class="px-2 py-0.5 rounded-md text-xs font-medium bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">
                                            Thực tập Tốt nghiệp
                                        </span>
                                    <?php else: ?>
                                        <span class="px-2 py-0.5 rounded-md text-xs font-medium bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">
                                            Thực tập B2B
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <div class="flex items-center gap-1.5 text-xs font-medium text-slate-600 dark:text-slate-400 pt-0.5">
                                    <span class="material-symbols-outlined text-base text-blue-700 dark:text-blue-400" aria-hidden="true"><?= $isThesis ? 'menu_book' : 'business_center' ?></span>
                                    <span class="font-semibold text-slate-800 dark:text-slate-200 line-clamp-1"><?= htmlE($sf['topic_title']) ?></span>
                                </div>
                            </div>
                        </div>

                        <!-- Right: Progress Indicator & Stage Badge -->
                        <div class="flex flex-wrap items-center gap-4 lg:justify-end">
                            <div class="text-left lg:text-right">
                                <div class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">
                                    <?= $isThesis ? 'Tiến độ đồ án' : 'Tiến độ thực tập' ?>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="text-xl font-semibold font-headline text-slate-900 dark:text-white tabular-nums"><?= $sf['progress_percent'] ?>%</span>
                                    <span class="px-2.5 py-0.5 rounded-md text-xs font-medium <?= $sf['progress_percent'] >= 80 ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800' : ($sf['progress_percent'] >= 40 ? 'bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-blue-800' : 'bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-800') ?>">
                                        <?= htmlE($sf['stage_label']) ?>
                                    </span>
                                </div>
                            </div>

                            <div class="w-28 bg-slate-100 dark:bg-slate-800 h-2 rounded-full overflow-hidden hidden sm:block">
                                <div class="h-full rounded-full transition-all duration-300 <?= $sf['progress_percent'] >= 80 ? 'bg-emerald-600' : ($sf['progress_percent'] >= 40 ? 'bg-blue-700' : 'bg-amber-500') ?>" style="width: <?= $sf['progress_percent'] ?>%"></div>
                            </div>
                        </div>

                    </div>

                    <!-- Middle: The 4 Academic Milestones Journey Flow -->
                    <div class="pt-5 space-y-5">

                        <!-- Milestones Track (Grid 4 cột) -->
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">

                            <!-- Milestone 1: Đề cương chi tiết / Kế hoạch thực tập -->
                            <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 flex flex-col justify-between">
                                <div>
                                    <div class="flex items-center justify-between mb-2">
                                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400">
                                            <?= $isThesis ? 'Mốc 1 · Đề cương' : 'Mốc 1 · Kế hoạch TT' ?>
                                        </span>
                                        <?php if ($sf['outline_status'] === 'approved'): ?>
                                            <span class="w-6 h-6 rounded-md bg-emerald-100 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 flex items-center justify-center">
                                                <span class="material-symbols-outlined text-sm" aria-hidden="true">check</span>
                                            </span>
                                        <?php elseif (in_array($sf['outline_status'], ['submitted', 'pending'], true)): ?>
                                            <span class="w-6 h-6 rounded-md bg-amber-100 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400 flex items-center justify-center">
                                                <span class="material-symbols-outlined text-sm" aria-hidden="true">schedule</span>
                                            </span>
                                        <?php else: ?>
                                            <span class="w-6 h-6 rounded-md bg-slate-200 dark:bg-slate-700 text-slate-400 flex items-center justify-center">
                                                <span class="material-symbols-outlined text-sm" aria-hidden="true">remove</span>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="font-semibold text-xs text-slate-800 dark:text-slate-200">
                                        <?php if ($sf['outline_status'] === 'approved'): ?>
                                            <span class="text-emerald-700 dark:text-emerald-400 flex items-center gap-1">
                                                <span class="material-symbols-outlined text-base" aria-hidden="true">verified</span> Đã phê duyệt
                                            </span>
                                        <?php elseif (in_array($sf['outline_status'], ['submitted', 'pending'], true)): ?>
                                            <span class="text-amber-700 dark:text-amber-400 flex items-center gap-1">
                                                <span class="material-symbols-outlined text-base" aria-hidden="true">hourglass_top</span> Chờ thẩm định
                                            </span>
                                        <?php elseif ($sf['outline_status'] === 'rejected'): ?>
                                            <span class="text-rose-700 dark:text-rose-400 flex items-center gap-1">
                                                <span class="material-symbols-outlined text-base" aria-hidden="true">cancel</span> Yêu cầu sửa
                                            </span>
                                        <?php else: ?>
                                            <span class="text-slate-400"><?= $isThesis ? 'Chưa nộp đề cương' : 'Chưa nộp kế hoạch' ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="mt-3 pt-2 border-t border-slate-200 dark:border-slate-700 flex items-center justify-between text-xs">
                                    <?php if (!empty($sf['outline_file'])): ?>
                                        <?php
                                        $rawOutline = (string)$sf['outline_file'];
                                        $outlineHref = (str_starts_with($rawOutline, 'local://') || str_starts_with($rawOutline, 'gdrive://'))
                                            ? ((new DocumentService())->getCdnUrl($rawOutline) ?? ('../includes/proxy_download.php?id=' . rawurlencode($rawOutline)))
                                            : ('../' . ltrim($rawOutline, '/'));
                                        ?>
                                        <a href="<?= htmlE($outlineHref) ?>" target="_blank" class="text-blue-700 dark:text-blue-400 hover:underline font-medium flex items-center gap-1 min-h-[44px] lg:min-h-0">
                                            <span class="material-symbols-outlined text-xs" aria-hidden="true">download</span> Tải tệp đính kèm
                                        </a>
                                    <?php else: ?>
                                        <span class="text-slate-400">Không có file đính kèm</span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Milestone 2: Chuỗi Báo cáo Tiến độ 10 Tuần -->
                            <div class="p-4 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800 flex flex-col justify-between lg:col-span-2">
                                <div>
                                    <div class="flex items-center justify-between mb-1.5">
                                        <span class="text-xs font-semibold text-blue-700 dark:text-blue-300">Mốc 2 · Lộ trình 10 tuần báo cáo tiến độ</span>
                                        <span class="text-xs tabular-nums font-semibold text-blue-700 dark:text-blue-300">
                                            <?= $sf['approved_weeks_count'] ?>/10 tuần đạt
                                        </span>
                                    </div>
                                    <p class="text-xs text-slate-600 dark:text-slate-400 mb-2.5">
                                        Chọn từng tuần (W1 – W10) để xem nội dung chi tiết và phản hồi học thuật:
                                    </p>
                                </div>

                                <!-- 10-Week Interactive Micro-Tracker Bar -->
                                <div class="grid grid-cols-5 sm:grid-cols-10 gap-1.5 pt-1">
                                    <?php for ($w = 1; $w <= 10; $w++): ?>
                                        <?php 
                                        $wData = $sf['weeks'][$w];
                                        $wStatus = $wData['status'];
                                        $wRepId = (int)$wData['id'];
                                        ?>
                                        <?php if ($wStatus === 'approved'): ?>
                                            <button type="button" 
                                                    onclick='openReviewModal(<?= $wRepId ?>, <?= htmlspecialchars(json_encode($sf['report_type']), ENT_QUOTES, 'UTF-8') ?>)'
                                                    title="Tuần W<?= $w ?>: Đã duyệt đạt (Click để xem lại)"
                                                    aria-label="Xem báo cáo tuần <?= $w ?> (Đã duyệt)"
                                                    class="py-2 min-h-[44px] rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-sans tabular-nums text-[11px] font-semibold flex flex-col items-center justify-center transition-colors duration-150 shadow-sm border-none cursor-pointer">
                                                <span>W<?= $w ?></span>
                                                <span class="material-symbols-outlined text-[10px]" aria-hidden="true">check</span>
                                            </button>
                                        <?php elseif ($wStatus === 'pending'): ?>
                                            <button type="button" 
                                                    onclick='openReviewModal(<?= $wRepId ?>, <?= htmlspecialchars(json_encode($sf['report_type']), ENT_QUOTES, 'UTF-8') ?>)'
                                                    title="Tuần W<?= $w ?>: ĐANG CHỜ DUYỆT (Click để duyệt ngay)"
                                                    aria-label="Duyệt báo cáo tuần <?= $w ?> (Đang chờ)"
                                                    class="py-2 min-h-[44px] rounded-lg bg-amber-400 hover:bg-amber-500 text-slate-900 font-sans tabular-nums text-[11px] font-semibold flex flex-col items-center justify-center transition-colors duration-150 shadow-sm border-none cursor-pointer">
                                                <span>W<?= $w ?></span>
                                                <span class="material-symbols-outlined text-[10px]" aria-hidden="true">pending</span>
                                            </button>
                                        <?php elseif ($wStatus === 'revision_required'): ?>
                                            <button type="button" 
                                                    onclick='openReviewModal(<?= $wRepId ?>, <?= htmlspecialchars(json_encode($sf['report_type']), ENT_QUOTES, 'UTF-8') ?>)'
                                                    title="Tuần W<?= $w ?>: Yêu cầu chỉnh sửa (Click để xem)"
                                                    aria-label="Xem báo cáo tuần <?= $w ?> (Cần chỉnh sửa)"
                                                    class="py-2 min-h-[44px] rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-sans tabular-nums text-[11px] font-semibold flex flex-col items-center justify-center transition-colors duration-150 shadow-sm border-none cursor-pointer">
                                                <span>W<?= $w ?></span>
                                                <span class="material-symbols-outlined text-[10px]" aria-hidden="true">priority_high</span>
                                            </button>
                                        <?php else: ?>
                                            <div title="Tuần W<?= $w ?>: Chưa nộp báo cáo"
                                                 class="py-2 min-h-[44px] rounded-lg bg-white/80 dark:bg-slate-800/80 border border-dashed border-slate-300 dark:border-slate-700 text-slate-400 tabular-nums text-[11px] font-medium flex flex-col items-center justify-center cursor-not-allowed">
                                                <span>W<?= $w ?></span>
                                                <span class="material-symbols-outlined text-[10px] opacity-40" aria-hidden="true">remove</span>
                                            </div>
                                        <?php endif; ?>
                                    <?php endfor; ?>
                                </div>
                            </div>

                            <!-- Milestone 3 & 4: Khóa luận / Báo cáo TT & Điều kiện Nghiệm thu -->
                            <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 flex flex-col justify-between">
                                <div>
                                    <div class="flex items-center justify-between mb-2">
                                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400">
                                            <?= $isThesis ? 'Mốc 3 &amp; 4 · Khóa luận &amp; Bảo vệ' : ($isCourseProject ? 'Mốc 3 &amp; 4 · Sản phẩm &amp; Chốt điểm HP' : 'Mốc 3 &amp; 4 · Báo cáo &amp; Đánh giá TT') ?>
                                        </span>
                                        <?php if ($sf['eligible_for_defense']): ?>
                                            <span class="w-6 h-6 rounded-md bg-emerald-100 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 flex items-center justify-center">
                                                <span class="material-symbols-outlined text-sm" aria-hidden="true"><?= $isThesis ? 'gavel' : 'verified' ?></span>
                                            </span>
                                        <?php else: ?>
                                            <span class="w-6 h-6 rounded-md bg-slate-200 dark:bg-slate-700 text-slate-400 flex items-center justify-center">
                                                <span class="material-symbols-outlined text-sm" aria-hidden="true">schedule</span>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="space-y-1.5">
                                        <div class="text-xs font-medium text-slate-700 dark:text-slate-200 flex items-center justify-between">
                                            <span><?= $isThesis ? 'Bản thảo cuối:' : 'Báo cáo tổng kết:' ?></span>
                                            <?php if ($sf['final_submission_status'] === 'approved'): ?>
                                                <span class="text-emerald-700 dark:text-emerald-400 font-semibold">Đã duyệt</span>
                                            <?php elseif ($sf['final_submission_status'] === 'submitted'): ?>
                                                <span class="text-amber-700 dark:text-amber-400 font-semibold">Chờ duyệt</span>
                                            <?php else: ?>
                                                <span class="text-slate-400">Chưa nộp</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-xs font-medium text-slate-700 dark:text-slate-200 flex items-center justify-between">
                                            <span><?= $isThesis ? 'Điều kiện bảo vệ:' : 'Đủ ĐK nghiệm thu:' ?></span>
                                            <?php if ($sf['eligible_for_defense']): ?>
                                                <span class="text-emerald-700 dark:text-emerald-400 font-semibold flex items-center gap-0.5">
                                                    <span class="material-symbols-outlined text-xs" aria-hidden="true">verified</span> Đủ ĐK
                                                </span>
                                            <?php else: ?>
                                                <span class="text-slate-400 font-normal">Chưa xét</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="mt-3 pt-2 border-t border-slate-200 dark:border-slate-700 flex items-center justify-between text-xs">
                                    <span class="text-slate-500 dark:text-slate-400">Liêm chính học thuật:</span>
                                    <?php if ($sf['reg_plagiarism_score'] !== null): ?>
                                        <span class="tabular-nums font-semibold <?= $sf['reg_plagiarism_score'] <= 20 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' ?>">
                                            <?= $sf['reg_plagiarism_score'] ?>% trùng lặp
                                        </span>
                                    <?php else: ?>
                                        <span class="text-slate-400 font-medium">Chưa quét</span>
                                    <?php endif; ?>
                                </div>
                            </div>

                        </div>

                        <!-- Card Action Footer -->
                        <div class="pt-2 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 min-w-0">
                            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500 dark:text-slate-400 min-w-0">
                                <span class="flex items-center gap-1.5 min-w-0">
                                    <span class="material-symbols-outlined text-sm text-slate-400 shrink-0" aria-hidden="true">mail</span>
                                    <a href="mailto:<?= htmlE($sf['student_email']) ?>" class="hover:underline text-slate-700 dark:text-slate-200 font-medium break-all"><?= htmlE($sf['student_email']) ?></a>
                                </span>
                                <span>·</span>
                                <span class="tabular-nums">Đăng ký: <?= !empty($sf['registration_date']) ? date('d/m/Y', strtotime($sf['registration_date'])) : 'HK1 2026' ?></span>
                            </div>

                            <div class="flex items-center gap-2.5 w-full sm:w-auto">
                                <?php if ($sf['pending_weeks_count'] > 0): ?>
                                    <?php
                                    // Tìm tuần pending đầu tiên để mở trực tiếp
                                    $firstPendingRepId = 0;
                                    for ($w = 1; $w <= 10; $w++) {
                                        if ($sf['weeks'][$w]['status'] === 'pending') {
                                            $firstPendingRepId = (int)$sf['weeks'][$w]['id'];
                                            break;
                                        }
                                    }
                                    ?>
                                    <?php if ($firstPendingRepId > 0): ?>
                                        <button type="button" onclick='openReviewModal(<?= $firstPendingRepId ?>, <?= htmlspecialchars(json_encode($sf['report_type']), ENT_QUOTES, 'UTF-8') ?>)' class="w-full sm:w-auto min-h-[44px] lg:min-h-0 px-4 py-2 rounded-lg bg-amber-500 hover:bg-amber-600 text-slate-900 text-xs font-semibold shadow-sm transition-colors duration-150 flex items-center justify-center gap-1.5 border-none cursor-pointer">
                                            <span class="material-symbols-outlined text-base" aria-hidden="true">bolt</span> Duyệt báo cáo đang chờ (<?= $sf['pending_weeks_count'] ?> bài)
                                        </button>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <a href="support-requests.php" class="text-xs font-medium text-slate-600 dark:text-slate-300 hover:text-blue-600 dark:hover:text-indigo-400 transition-colors flex items-center gap-1 no-underline">
                                        <span class="material-symbols-outlined text-base" aria-hidden="true">chat</span> Gửi trao đổi hướng dẫn
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>

                    </div>

                </div>
            <?php endforeach; ?>

        <?php endif; ?>

        <!-- No Results Search Fallback -->
        <div id="no-flow-search-results" class="hidden bg-white dark:bg-slate-900 rounded-xl p-10 border border-slate-200 dark:border-slate-800 text-center">
            <span class="material-symbols-outlined text-slate-300 dark:text-slate-600 text-4xl mb-2" aria-hidden="true">search_off</span>
            <h2 class="text-base font-semibold text-slate-800 dark:text-white mb-1">Không tìm thấy sinh viên phù hợp</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mb-0">Vui lòng thử tìm kiếm với từ khóa khác hoặc điều chỉnh các bộ lọc đang chọn.</p>
        </div>

    </div>

    <!-- ===================================================================== -->
    <!-- 5. VIEW 2: LƯỚI BÁO CÁO TUẦN (FLAT REPORT LIST MODE)                  -->
    <!-- ===================================================================== -->
    <div id="view-mode-reports" class="<?= $active_view === 'reports' ? '' : 'hidden ' ?>space-y-5">

        <?php if (empty($clientReportsList)): ?>
            <div class="bg-white dark:bg-slate-900 rounded-xl p-12 border border-slate-200 dark:border-slate-800 text-center">
                <div class="w-16 h-16 rounded-xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center mx-auto mb-4 text-slate-400">
                    <span class="material-symbols-outlined text-3xl" aria-hidden="true">inventory_2</span>
                </div>
                <h2 class="text-lg font-semibold text-slate-900 dark:text-white mb-2">Chưa có báo cáo tiến độ tuần nào</h2>
                <p class="text-sm text-slate-500 dark:text-slate-400 max-w-md mx-auto mb-0">
                    Sinh viên ở trang hiện tại chưa nộp báo cáo định kỳ cho các tuần.
                </p>
            </div>
        <?php else: ?>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5" id="reports-grid-container">
                <?php foreach ($clientReportsList as $rp): ?>
                    <?php
                    $isPending = ($rp['status'] === 'pending');
                    $isApproved = ($rp['status'] === 'approved');
                    $isRevision = ($rp['status'] === 'revision_required');
                    $rid = (int)$rp['id'];
                    $progType = $rp['program_type'];
                    $typeNameBadge = ($progType === 'thesis')
                        ? 'Đồ án TN'
                        : (($progType === 'course_project') ? 'Đồ án HP' : (($progType === 'internship') ? 'Thực tập TN' : 'Thực tập B2B'));
                    $searchIndexReport = strtolower($rp['student_name'] . ' ' . $rp['student_code'] . ' ' . $rp['class_name'] . ' ' . $rp['topic_title'] . ' tuần ' . $rp['week_number'] . ' w' . $rp['week_number'] . ' ' . $typeNameBadge . ' ' . ($rp['course_code'] ?? '') . ' ' . ($rp['section_code'] ?? '') . ' ' . ($rp['group_code'] ?? ''));
                    ?>
                    <div class="report-card bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-6 shadow-sm hover:border-slate-300 dark:hover:border-slate-700 transition-colors duration-150 flex flex-col justify-between"
                         data-status="<?= $rp['status'] ?>"
                         data-type="<?= htmlE($progType) ?>"
                         data-search="<?= htmlE($searchIndexReport) ?>">

                        <div>
                            <!-- Card Header: Student & Week Capsule -->
                            <div class="flex items-start justify-between gap-3 mb-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 flex items-center justify-center font-semibold text-sm border border-slate-200 dark:border-slate-700 shrink-0">
                                        <?= htmlE(mb_strtoupper(mb_substr((string)$rp['student_name'], 0, 1, 'UTF-8'), 'UTF-8')) ?>
                                    </div>
                                    <div>
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <h2 class="font-semibold text-slate-900 dark:text-white text-sm leading-snug font-headline m-0">
                                                <?= htmlE($rp['student_name']) ?>
                                            </h2>
                                            <span class="px-2 py-0.5 rounded-md text-[11px] font-medium <?= $progType === 'thesis' ? 'bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-blue-800' : ($progType === 'course_project' ? 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700' : 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800') ?>">
                                                <?= $typeNameBadge ?>
                                            </span>
                                            <?php if ($progType === 'course_project' && (!empty($rp['section_code']) || !empty($rp['group_code']))): ?>
                                                <span class="px-2 py-0.5 rounded-md text-[11px] font-mono font-medium bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">
                                                    <?= htmlE((string)($rp['course_code'] ?? '')) ?> <?= htmlE((string)($rp['section_code'] ?? '')) ?><?= !empty($rp['group_code']) ? ' · ' . htmlE((string)$rp['group_code']) : '' ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 tabular-nums mt-0.5 mb-0">
                                            <?= htmlE($rp['student_code']) ?> · <?= htmlE($rp['class_name']) ?>
                                        </p>
                                    </div>
                                </div>

                                <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold font-mono tabular-nums <?= $isApproved ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800' : ($isRevision ? 'bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-400 border border-rose-200 dark:border-rose-800' : 'bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-800') ?>">
                                    W<?= $rp['week_number'] ?>
                                </span>
                            </div>

                            <!-- Topic Title -->
                            <div class="mb-3">
                                <p class="text-xs text-slate-500 dark:text-slate-400 line-clamp-2 leading-relaxed mb-0">
                                    <strong class="text-slate-700 dark:text-slate-200 font-semibold">Đề tài:</strong> <?= htmlE($rp['topic_title']) ?>
                                </p>
                            </div>

                            <!-- Report Excerpt Box -->
                            <div class="p-3.5 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700 mb-3 space-y-2">
                                <div class="flex items-center gap-1.5 text-xs font-medium text-slate-500 dark:text-slate-400">
                                    <span class="material-symbols-outlined text-xs text-blue-700 dark:text-blue-400" aria-hidden="true">description</span>
                                    <span>Nội dung thực hiện</span>
                                </div>
                                <p class="text-xs text-slate-700 dark:text-slate-300 line-clamp-3 leading-relaxed mb-0">
                                    <?= !empty($rp['report_paper']) ? htmlE($rp['report_paper']) : '<span class="text-slate-400">Chưa nhập thuyết minh chi tiết</span>' ?>
                                </p>

                                <?php if (!empty($rp['report_product'])): ?>
                                    <div class="pt-2 border-t border-slate-200 dark:border-slate-700 flex items-center gap-1.5 text-xs text-blue-700 dark:text-blue-400 font-medium">
                                        <span class="material-symbols-outlined text-xs" aria-hidden="true">link</span>
                                        <a href="<?= htmlE($rp['report_product']) ?>" target="_blank" class="hover:underline truncate max-w-[240px]">
                                            <?= htmlE($rp['report_product']) ?>
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Plagiarism / Integrity Score (if available) -->
                            <?php if ($rp['plagiarism_score'] !== null): ?>
                                <div class="flex items-center justify-between px-3 py-2 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 mb-3 text-xs font-medium">
                                    <span class="text-slate-500 dark:text-slate-400 flex items-center gap-1">
                                        <span class="material-symbols-outlined text-sm text-blue-700 dark:text-blue-400" aria-hidden="true">verified_user</span> Liêm chính học thuật:
                                    </span>
                                    <span class="tabular-nums font-semibold <?= $rp['plagiarism_score'] <= 20 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' ?>">
                                        <?= $rp['plagiarism_score'] ?>% trùng lặp
                                    </span>
                                </div>
                            <?php endif; ?>

                            <!-- Existing Feedback -->
                            <?php if (!empty($rp['lecturer_comment'])): ?>
                                <div class="p-3 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 mb-3">
                                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400 block mb-1">
                                        Nhận xét của giảng viên
                                    </span>
                                    <p class="text-xs text-slate-700 dark:text-slate-300 leading-relaxed mb-0">
                                        "<?= htmlE($rp['lecturer_comment']) ?>"
                                    </p>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div>
                            <!-- Card Footer -->
                            <div class="pt-3.5 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2.5">
                                <span class="text-xs font-mono text-slate-400 tabular-nums">
                                    <?= !empty($rp['created_at']) ? htmlE($rp['created_at']) : '' ?>
                                </span>

                                <button type="button" onclick='openReviewModal(<?= $rid ?>, <?= htmlspecialchars(json_encode($rp['report_type']), ENT_QUOTES, 'UTF-8') ?>)' class="px-4 py-2 min-h-[44px] lg:min-h-0 rounded-lg bg-blue-700 hover:bg-blue-600 text-white text-xs font-semibold transition-colors duration-150 flex items-center gap-1.5 shadow-sm border-none cursor-pointer">
                                    <span class="material-symbols-outlined text-base" aria-hidden="true">rate_review</span>
                                    <?= $isPending ? 'Đánh giá &amp; Phê duyệt' : 'Xem lại &amp; Điều chỉnh' ?>
                                </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div id="no-report-search-results" class="hidden bg-white dark:bg-slate-900 rounded-xl p-10 border border-slate-200 dark:border-slate-800 text-center">
            <span class="material-symbols-outlined text-slate-300 dark:text-slate-600 text-4xl mb-2" aria-hidden="true">search_off</span>
            <h2 class="text-base font-semibold text-slate-800 dark:text-white mb-1">Không tìm thấy báo cáo phù hợp</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mb-0">Vui lòng thử tìm kiếm với từ khóa khác hoặc bỏ các bộ lọc đang chọn.</p>
        </div>

    <?php endif; ?>

</div>

<?php if ($totalPages > 1 || $totalFilteredAdvisees > 0): ?>
    <nav aria-label="Phân trang danh sách báo cáo sinh viên" class="flex flex-wrap items-center justify-between gap-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl px-5 py-3.5 shadow-sm">
        <p class="text-xs font-medium text-slate-500 dark:text-slate-400 m-0 tabular-nums">
            Hiển thị <strong class="text-slate-900 dark:text-white font-semibold"><?= count($studentsFlow) ?></strong> / <strong class="text-slate-900 dark:text-white font-semibold"><?= $totalFilteredAdvisees ?></strong> sinh viên hướng dẫn · Trang <strong class="text-slate-900 dark:text-white font-semibold"><?= $page ?></strong>/<?= $totalPages ?>
        </p>
        <?php if ($totalPages > 1): ?>
            <div class="flex flex-wrap items-center gap-1.5">
                <?php if ($page > 1): ?>
                    <a href="<?= htmlE($buildSubPageUrl($page - 1)) ?>" class="px-3 py-1.5 min-h-[44px] lg:min-h-0 inline-flex items-center gap-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-medium hover:bg-slate-100 dark:hover:bg-slate-700 no-underline transition-colors duration-150">
                        <span class="material-symbols-outlined text-sm" aria-hidden="true">chevron_left</span> Trước
                    </a>
                <?php endif; ?>
                <?php
                $startPg = max(1, $page - 2);
                $endPg = min($totalPages, $page + 2);
                for ($pg = $startPg; $pg <= $endPg; $pg++):
                ?>
                    <a href="<?= htmlE($buildSubPageUrl($pg)) ?>" class="w-10 h-10 inline-flex items-center justify-center rounded-lg text-xs font-semibold tabular-nums no-underline transition-colors duration-150 <?= $pg === $page ? 'bg-blue-700 text-white shadow-sm' : 'border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700' ?>" <?= $pg === $page ? 'aria-current="page"' : '' ?>>
                        <?= $pg ?>
                    </a>
                <?php endfor; ?>
                <?php if ($page < $totalPages): ?>
                    <a href="<?= htmlE($buildSubPageUrl($page + 1)) ?>" class="px-3 py-1.5 min-h-[44px] lg:min-h-0 inline-flex items-center gap-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-medium hover:bg-slate-100 dark:hover:bg-slate-700 no-underline transition-colors duration-150">
                        Sau <span class="material-symbols-outlined text-sm" aria-hidden="true">chevron_right</span>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </nav>
<?php endif; ?>

</div>

<!-- ========================================================================= -->
<!-- 6. REVIEW WORKSPACE MODAL                                                 -->
<!-- ========================================================================= -->
<div class="modal fade" id="reviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="POST" class="modal-content rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden bg-white dark:bg-slate-900">
            <?= CsrfManager::getFieldHtml() ?>
            <input type="hidden" name="review_report" value="1">
            <input type="hidden" name="report_id" id="modal_report_id" value="">
            <input type="hidden" name="report_type" id="modal_report_type" value="traditional">

            <!-- Modal Header -->
            <div class="px-6 py-5 bg-slate-900 text-white flex items-start justify-between gap-4 border-b border-slate-800">
                <div>
                    <div class="flex items-center gap-2 mb-2">
                        <span id="modal_week_capsule" class="px-2.5 py-0.5 rounded-md text-xs font-mono font-semibold bg-white/10 text-white tabular-nums border border-white/20">
                            TUẦN W--
                        </span>
                        <span id="modal_type_badge" class="px-2.5 py-0.5 rounded-md text-xs font-medium bg-blue-500/20 text-blue-200 border border-blue-400/30">
                            Đồ án TN
                        </span>
                    </div>
                    <h2 class="text-xl font-semibold font-headline tracking-tight text-white leading-snug m-0">
                        Đánh giá tiến độ &amp; phản hồi học thuật
                    </h2>
                    <p class="text-xs text-slate-400 mt-1 mb-0" id="modal_student_subtitle">Sinh viên: -- (MSSV: --)</p>
                </div>
                <button type="button" class="w-11 h-11 lg:w-9 lg:h-9 rounded-lg bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-colors duration-150 shrink-0 border-none cursor-pointer" data-bs-dismiss="modal" aria-label="Đóng hộp thoại">
                    <span class="material-symbols-outlined text-lg" aria-hidden="true">close</span>
                </button>
            </div>

            <!-- Modal Body -->
            <div class="p-6 space-y-5 max-h-[75vh] overflow-y-auto">

                <!-- Topic Banner -->
                <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700">
                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400 block mb-1">Tên đề tài / Hướng đề tài</span>
                    <p class="text-sm font-semibold text-slate-800 dark:text-slate-100 leading-snug m-0" id="modal_topic_title">--</p>
                </div>

                <!-- Report Details Container -->
                <div class="space-y-4">
                    <div>
                        <p class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">
                            1. Nội dung bài viết / Thuyết minh tuần
                        </p>
                        <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 text-xs text-slate-700 dark:text-slate-200 leading-relaxed whitespace-pre-wrap" id="modal_report_paper">
                            --
                        </div>
                    </div>

                    <div id="modal_product_container">
                        <p class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">
                            2. Tiến độ sản phẩm / Mã nguồn / File đính kèm
                        </p>
                        <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-700 dark:text-slate-200 break-all" id="modal_report_product">
                            --
                        </div>
                    </div>
                </div>

                <!-- Review & Decision Controls -->
                <div class="pt-4 border-t border-slate-200 dark:border-slate-800 space-y-4">
                    <div>
                        <p class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-2.5">
                            Kết luận đánh giá của giảng viên <span class="text-rose-500">*</span>
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <label for="status_approved" class="relative flex items-center p-3.5 rounded-xl border-2 border-slate-200 dark:border-slate-700 hover:border-emerald-500 cursor-pointer transition-colors duration-150 has-[:checked]:border-emerald-600 has-[:checked]:bg-emerald-50/40 dark:has-[:checked]:bg-emerald-950/30">
                                <input type="radio" name="status" value="approved" id="status_approved" class="w-4 h-4 text-emerald-600 focus:ring-emerald-500 border-slate-300 dark:border-slate-600" required>
                                <div class="ml-3">
                                    <span class="block text-xs font-semibold text-slate-900 dark:text-white">Đạt yêu cầu (Approved)</span>
                                    <span class="block text-[11px] text-slate-500 dark:text-slate-400">Báo cáo đáp ứng đầy đủ khối lượng công việc.</span>
                                </div>
                            </label>

                            <label for="status_revision" class="relative flex items-center p-3.5 rounded-xl border-2 border-slate-200 dark:border-slate-700 hover:border-rose-500 cursor-pointer transition-colors duration-150 has-[:checked]:border-rose-600 has-[:checked]:bg-rose-50/40 dark:has-[:checked]:bg-rose-950/30">
                                <input type="radio" name="status" value="revision_required" id="status_revision" class="w-4 h-4 text-rose-600 focus:ring-rose-500 border-slate-300 dark:border-slate-600" required>
                                <div class="ml-3">
                                    <span class="block text-xs font-semibold text-slate-900 dark:text-white">Cần chỉnh sửa (Revision)</span>
                                    <span class="block text-[11px] text-slate-500 dark:text-slate-400">Yêu cầu sinh viên hoàn thiện bổ sung theo góp ý.</span>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label for="modal_comment" class="block text-xs font-medium text-slate-700 dark:text-slate-200 mb-1.5">
                            Nhận xét &amp; chỉ đạo hướng dẫn học thuật
                        </label>
                        <textarea name="lecturer_comment" id="modal_comment" rows="4" placeholder="Nhập chi tiết hướng dẫn, góp ý bài làm hoặc yêu cầu điều chỉnh cho sinh viên..." class="w-full p-3.5 rounded-lg bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs text-slate-800 dark:text-slate-100 placeholder:text-slate-400 focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-colors duration-150 leading-relaxed"></textarea>
                    </div>
                </div>

            </div>

            <!-- Modal Footer -->
            <div class="px-6 py-4 bg-slate-50 dark:bg-slate-800/60 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between gap-3">
                <button type="button" class="px-4 py-2 min-h-[44px] lg:min-h-0 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 text-xs font-medium hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors duration-150 cursor-pointer" data-bs-dismiss="modal">
                    Hủy bỏ
                </button>
                <button type="submit" class="px-5 py-2 min-h-[44px] lg:min-h-0 rounded-lg bg-blue-700 hover:bg-blue-600 text-white text-xs font-semibold transition-colors duration-150 flex items-center gap-1.5 shadow-sm border-none cursor-pointer">
                    <span class="material-symbols-outlined text-base" aria-hidden="true">task_alt</span> Xác nhận &amp; Gửi phản hồi
                </button>
            </div>

        </form>
    </div>
</div>

<!-- ========================================================================= -->
<!-- 7. CLIENT-SIDE CONTROLLERS (VIEW SWITCHING & FILTER ENGINE)               -->
<!-- ========================================================================= -->
<script>
let allReports = [];
let currentViewMode = <?= json_encode($active_view) ?>; // 'flow' | 'reports'
let currentFilterTab = <?= json_encode($active_tab) ?>;
const isServerPaginated = <?= json_encode($isServerPaginated) ?>;
let searchDebounceTimer = null;

document.addEventListener('DOMContentLoaded', function() {
    const dataEl = document.getElementById('submissions-json-data');
    if (dataEl) {
        try {
            allReports = JSON.parse(dataEl.textContent || '[]');
        } catch (e) {
            console.error('Lỗi phân tích JSON submissions:', e);
            allReports = [];
        }
    }

    const urlParams = new URLSearchParams(window.location.search);
    const initialView = urlParams.get('view') || currentViewMode || 'flow';
    if (initialView === 'reports') {
        const reportsBtn = document.getElementById('btn-view-reports');
        if (reportsBtn) switchViewMode('reports', reportsBtn, false);
    }
});

function navigateWithFilters(overrides = {}) {
    const url = new URL(window.location.href);
    const targetTab = overrides.tab !== undefined ? overrides.tab : currentFilterTab;
    const targetView = overrides.view !== undefined ? overrides.view : currentViewMode;
    const rawSearch = overrides.search !== undefined
        ? overrides.search
        : (document.getElementById('report-search-input')?.value || '').trim();

    if (!targetTab || targetTab === 'all') {
        url.searchParams.delete('tab');
    } else {
        url.searchParams.set('tab', targetTab);
    }
    url.searchParams.delete('track');

    if (targetView === 'reports') {
        url.searchParams.set('view', 'reports');
    } else {
        url.searchParams.delete('view');
    }

    if (rawSearch) {
        url.searchParams.set('search', rawSearch);
    } else {
        url.searchParams.delete('search');
    }

    url.searchParams.delete('page');
    window.location.href = url.toString();
}

function handleSearchInput() {
    applyAllFilters();
    if (isServerPaginated) {
        clearTimeout(searchDebounceTimer);
        searchDebounceTimer = setTimeout(() => {
            navigateWithFilters();
        }, 450);
    }
}

function handleSearchSubmit(e) {
    if (e) e.preventDefault();
    if (isServerPaginated) {
        clearTimeout(searchDebounceTimer);
        navigateWithFilters();
        return false;
    }
    applyAllFilters();
    return false;
}

function switchViewMode(mode, btnElement, updateHistory = true) {
    currentViewMode = mode;

    document.querySelectorAll('.view-mode-btn').forEach(b => {
        b.className = "view-mode-btn px-3 py-1.5 min-h-[44px] lg:min-h-0 rounded-md text-xs transition-colors duration-150 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-medium flex items-center gap-1.5 border-none cursor-pointer bg-transparent whitespace-nowrap tabular-nums";
    });
    if (btnElement) {
        btnElement.className = "view-mode-btn px-3 py-1.5 min-h-[44px] lg:min-h-0 rounded-md text-xs font-semibold transition-colors duration-150 bg-white dark:bg-slate-900 text-blue-700 dark:text-blue-400 shadow-sm flex items-center gap-1.5 border-none cursor-pointer whitespace-nowrap tabular-nums";
    }

    const flowView = document.getElementById('view-mode-flow');
    const reportsView = document.getElementById('view-mode-reports');

    if (mode === 'flow') {
        if (flowView) flowView.classList.remove('hidden');
        if (reportsView) reportsView.classList.add('hidden');
    } else {
        if (flowView) flowView.classList.add('hidden');
        if (reportsView) reportsView.classList.remove('hidden');
    }

    if (updateHistory) {
        const url = new URL(window.location.href);
        if (mode === 'flow') {
            url.searchParams.delete('view');
        } else {
            url.searchParams.set('view', 'reports');
        }
        window.history.pushState({}, '', url.toString());
    }

    applyAllFilters();
}

function filterSubmissions(tab, btnElement, updateHistory = true) {
    if (isServerPaginated && updateHistory) {
        navigateWithFilters({ tab: tab });
        return;
    }

    currentFilterTab = tab;

    // Reset tất cả các tab về trạng thái inactive
    document.querySelectorAll('.submission-filter-btn').forEach(b => {
        b.className = "submission-filter-btn min-h-[44px] lg:min-h-0 text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white py-1.5 px-3 rounded-md transition-colors duration-150 whitespace-nowrap outline-none flex items-center gap-1 border-none cursor-pointer bg-transparent";
    });

    // Kích hoạt tab được chọn
    if (btnElement) {
        btnElement.className = "submission-filter-btn min-h-[44px] lg:min-h-0 text-xs font-semibold text-blue-700 dark:text-blue-400 bg-white dark:bg-slate-900 px-3 py-1.5 rounded-md shadow-sm transition-colors duration-150 whitespace-nowrap outline-none flex items-center gap-1 border-none cursor-pointer";
    }

    // Lọc dữ liệu 0ms
    applyAllFilters();

    // Cập nhật URL trình duyệt (history.pushState) 0ms KHÔNG RELOAD trang
    if (updateHistory) {
        const url = new URL(window.location.href);
        if (tab === 'all') {
            url.searchParams.delete('tab');
        } else {
            url.searchParams.set('tab', tab);
        }
        window.history.pushState({}, '', url.toString());
    }
}

function clearAllFilters() {
    const searchInput = document.getElementById('report-search-input');
    if (searchInput) searchInput.value = '';
    if (isServerPaginated) {
        navigateWithFilters({ tab: 'all', search: '' });
        return;
    }
    const allBtn = document.querySelector('.submission-filter-btn[data-filter="all"]');
    if (allBtn) filterSubmissions('all', allBtn);
}

function applyAllFilters() {
    if (currentViewMode === 'flow') {
        applyFlowFilters();
    } else {
        applyReportsFilters();
    }
}

function applyFlowFilters() {
    const searchVal = (document.getElementById('report-search-input')?.value || '').toLowerCase().trim();
    const cards = document.querySelectorAll('.student-flow-card');
    let visibleCount = 0;

    cards.forEach(card => {
        const status = card.getAttribute('data-status');
        const type = card.getAttribute('data-type');
        const searchContent = (card.getAttribute('data-search') || '').toLowerCase();

        let matchTab = false;
        if (currentFilterTab === 'all') {
            matchTab = true;
        } else if (currentFilterTab === 'pending') {
            matchTab = (status === 'pending');
        } else {
            matchTab = (type === currentFilterTab);
        }

        const matchSearch = (!searchVal || searchContent.includes(searchVal));

        if (matchTab && matchSearch) {
            card.classList.remove('hidden');
            visibleCount++;
        } else {
            card.classList.add('hidden');
        }
    });

    const noResults = document.getElementById('no-flow-search-results');
    if (noResults) {
        if (visibleCount === 0 && cards.length > 0) {
            noResults.classList.remove('hidden');
        } else {
            noResults.classList.add('hidden');
        }
    }
}

function applyReportsFilters() {
    const searchVal = (document.getElementById('report-search-input')?.value || '').toLowerCase().trim();
    const cards = document.querySelectorAll('.report-card');
    let visibleCount = 0;

    cards.forEach(card => {
        const status = card.getAttribute('data-status');
        const type = card.getAttribute('data-type');
        const searchContent = (card.getAttribute('data-search') || '').toLowerCase();

        let matchTab = false;
        if (currentFilterTab === 'all') {
            matchTab = true;
        } else if (currentFilterTab === 'pending') {
            matchTab = (status === 'pending');
        } else {
            matchTab = (type === currentFilterTab);
        }

        const matchSearch = (!searchVal || searchContent.includes(searchVal));

        if (matchTab && matchSearch) {
            card.classList.remove('hidden');
            visibleCount++;
        } else {
            card.classList.add('hidden');
        }
    });

    const noResults = document.getElementById('no-report-search-results');
    if (noResults) {
        if (visibleCount === 0 && cards.length > 0) {
            noResults.classList.remove('hidden');
        } else {
            noResults.classList.add('hidden');
        }
    }
}

function openReviewModal(reportId, reportType = null) {
    const report = allReports.find(r => Number(r.id) === Number(reportId) && (!reportType || r.report_type === reportType));
    if (!report) {
        console.warn('Không tìm thấy dữ liệu báo cáo ID:', reportId);
        return;
    }

    document.getElementById('modal_report_id').value = report.id;
    document.getElementById('modal_report_type').value = report.report_type;
    document.getElementById('modal_week_capsule').textContent = 'TUẦN W' + report.week_number;
    
    // Dynamic Program Type Badge in Modal
    let typeBadgeText = 'Đồ án TN';
    let typeBadgeClass = 'bg-blue-500/20 text-blue-200 border-blue-400/30';
    if (report.program_type === 'b2b') {
        typeBadgeText = 'Thực tập B2B';
        typeBadgeClass = 'bg-emerald-500/20 text-emerald-300 border-emerald-500/30';
    } else if (report.program_type === 'course_project') {
        typeBadgeText = 'Đồ án HP';
        typeBadgeClass = 'bg-white/10 text-slate-200 border-white/20';
    } else if (report.program_type === 'internship') {
        typeBadgeText = 'Thực tập TN';
        typeBadgeClass = 'bg-emerald-500/20 text-emerald-300 border-emerald-500/30';
    }
    const modalBadge = document.getElementById('modal_type_badge');
    modalBadge.textContent = typeBadgeText;
    modalBadge.className = `px-2.5 py-0.5 rounded-md text-xs font-medium border ${typeBadgeClass}`;

    document.getElementById('modal_student_subtitle').textContent = 'Sinh viên: ' + report.student_name + ' (MSSV: ' + report.student_code + ' - ' + report.class_name + ')';
    document.getElementById('modal_topic_title').textContent = report.topic_title;
    document.getElementById('modal_report_paper').textContent = report.report_paper || '(Chưa nhập thuyết minh chi tiết)';

    // Product link / attachment
    const prodContainer = document.getElementById('modal_product_container');
    const prodEl = document.getElementById('modal_report_product');
    if (report.report_product) {
        prodContainer.classList.remove('hidden');
        prodEl.innerHTML = `<a href="${escapeHtml(report.report_product)}" target="_blank" class="text-blue-700 dark:text-blue-400 hover:underline flex items-center gap-1 font-medium">${escapeHtml(report.report_product)} <span class="material-symbols-outlined text-sm" aria-hidden="true">open_in_new</span></a>`;
    } else if (report.file_path) {
        prodContainer.classList.remove('hidden');
        const fp = String(report.file_path || '');
        const fileHref = (fp.startsWith('local://') || fp.startsWith('gdrive://'))
            ? `../includes/proxy_download.php?id=${encodeURIComponent(fp)}`
            : `../${escapeHtml(fp.replace(/^\/+/, ''))}`;
        prodEl.innerHTML = `<a href="${fileHref}" target="_blank" class="text-slate-700 dark:text-slate-200 hover:text-blue-600 flex items-center gap-1 font-medium"><span class="material-symbols-outlined text-sm" aria-hidden="true">download</span> Tải tệp đính kèm bài nộp</a>`;
    } else {
        prodContainer.classList.add('hidden');
    }

    // Set decision radio
    if (report.status === 'approved') {
        document.getElementById('status_approved').checked = true;
    } else if (report.status === 'revision_required') {
        document.getElementById('status_revision').checked = true;
    } else {
        document.getElementById('status_approved').checked = false;
        document.getElementById('status_revision').checked = false;
    }

    document.getElementById('modal_comment').value = report.lecturer_comment || '';

    // Show bootstrap modal
    const modalEl = document.getElementById('reviewModal');
    if (window.bootstrap && window.bootstrap.Modal) {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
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
