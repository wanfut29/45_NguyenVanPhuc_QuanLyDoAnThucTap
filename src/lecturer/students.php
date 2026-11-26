<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../services/DocumentService.php';

use SmartThesis\Shared\Infrastructure\Security\CsrfManager;
use SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge;
use SmartThesis\Modules\Identity\Domain\Role;
use SmartThesis\Modules\Identity\Domain\UserIdentity;
use SmartThesis\Modules\Intelligence\Domain\Model\ProjectHealthAssessment;
use SmartThesis\Modules\Intelligence\Presentation\ProjectHealthBridge;
use SmartThesis\Modules\Submission\Presentation\SubmissionBridge;
use SmartThesis\Modules\Registration\Presentation\RegistrationBridge;

checkRole('lecturer');
$lid = (int)currentUser();
$docService = new DocumentService();

$csrfToken = CsrfManager::generateToken();

// 1.5 XỬ LÝ CÁC HÀNH ĐỘNG PHÊ DUYỆT (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        if (file_exists(__DIR__ . '/../includes/error_page.php')) {
            require_once __DIR__ . '/../includes/error_page.php';
            render_error_page(403, 'Phiên làm việc không hợp lệ', 'Lỗi bảo mật: CSRF Token không hợp lệ hoặc phiên làm việc đã hết hạn.', 'students.php');
        }
        http_response_code(403);
        exit;
    }

    require_once __DIR__ . '/../services/NotificationService.php';
    require_once __DIR__ . '/../services/AuditService.php';

    // A0. XÁC NHẬN LIÊM CHÍNH THỦ CÔNG CHO ĐỀ CƯƠNG PENDING — SubmissionBridge [M6.1]
    if (isset($_POST['clear_outline_integrity'])) {
        $reg_id = (int)($_POST['reg_id'] ?? 0);
        $note = trim((string)($_POST['rejection_reason'] ?? ''));

        $result = SubmissionBridge::clearOutlineIntegrity($reg_id, $lid, $note, false);
        if ($result->isSuccess()) {
            setFlash('success', $result->getMessage());
        } else {
            setFlash('error', $result->getMessage());
        }
        redirect('students.php');
    }

    // A. PHÊ DUYỆT / TỪ CHỐI ĐỀ CƯƠNG — SubmissionBridge [M6.1]
    if (isset($_POST['outline_action'])) {
        $reg_id = (int)($_POST['reg_id'] ?? 0);
        $action = trim((string)($_POST['outline_action'] ?? '')); // approve | reject
        $reason = trim((string)($_POST['rejection_reason'] ?? ''));

        $result = SubmissionBridge::reviewOutline($reg_id, $lid, $action, $reason);

        if ($result->isSuccess()) {
            setFlash('success', $result->getMessage());
        } else {
            setFlash('error', $result->getMessage());
        }
        redirect('students.php');
    }

    // B. PHÊ DUYỆT / TỪ CHỐI SẢN PHẨM CUỐI KỲ — SubmissionBridge [M6.1]
    if (isset($_POST['final_product_action'])) {
        $reg_id = (int)($_POST['reg_id'] ?? 0);
        $action = trim((string)($_POST['final_product_action'] ?? ''));
        $reason = trim((string)($_POST['rejection_reason'] ?? ''));

        $result = SubmissionBridge::reviewFinalThesis($reg_id, $lid, $action, $reason);

        if ($result->isSuccess()) {
            setFlash('success', $result->getMessage());
        } else {
            setFlash('error', $result->getMessage());
        }
        redirect('students.php');
    }

    // C. HỦY QUYỀN HƯỚNG DẪN (CANCEL GUIDANCE) — RegistrationBridge [M5.3]
    if (isset($_POST['cancel_guidance'])) {
        $reg_id = (int)($_POST['reg_id'] ?? 0);

        $terminateResult = RegistrationBridge::terminateGuidance(
            $reg_id,
            $lid,
            'Giảng viên hủy quyền hướng dẫn thông qua bảng điều khiển quản lý sinh viên.'
        );

        if ($terminateResult->isSuccess()) {
            $student_id_notify = (int)($terminateResult->getData()['student_id'] ?? 0);
            if ($student_id_notify > 0) {
                NotificationService::send(
                    $student_id_notify,
                    'warning',
                    'Hủy hướng dẫn',
                    'Giảng viên đã hủy quyền hướng dẫn đề tài của bạn. Vui lòng liên hệ giáo vụ để biết thêm chi tiết.',
                    'student/topics.php'
                );
            }
            AuditService::log('CANCEL_GUIDANCE', 'registrations', $reg_id, ['status' => 'approved'], ['status' => 'cancelled']);
            setFlash('success', 'Đã hủy quyền hướng dẫn thành công. Dữ liệu học thuật được bảo toàn.');
        } else {
            setFlash('error', 'Lỗi: ' . $terminateResult->getMessage());
        }
        redirect('students.php');
    }

    // D. XÉT DUYỆT MINH CHỨNG TP3 (CHỈ DUYỆT HỒ SƠ MINH CHỨNG, KHÔNG TỰ TÍNH ĐIỂM)
    if (isset($_POST['review_tp3_action'])) {
        $reg_id = (int)($_POST['reg_id'] ?? 0);
        $decision = trim((string)($_POST['review_tp3_action'] ?? ''));
        $tp3_type = trim((string)($_POST['tp3_type'] ?? 'traditional'));

        $tp3Result = EvaluationBridge::reviewTp3Proof($reg_id, $lid, [currentRole()], $decision, $tp3_type);
        if ($tp3Result->isSuccess()) {
            AuditService::log('TP3_PROOF_REVIEWED', $tp3_type === 'b2b' ? 'enterprise_internships' : 'registrations', $reg_id, null, ['tp3_status' => $decision]);
            setFlash('success', (string)($tp3Result->getData()['message'] ?? 'Đã cập nhật trạng thái minh chứng TP3.'));
        } else {
            setFlash('error', 'Lỗi: ' . $tp3Result->getMessage());
        }
        redirect('students.php');
    }
}

// 2. XỬ LÝ PHÂN TRANG, TÌM KIẾM & BỘ LỌC
$page          = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$search        = trim((string)($_GET['search'] ?? ''));
$rawTrack      = $_GET['track'] ?? 'all';
$track_filter  = in_array($rawTrack, ['all', 'capstone', 'course_project'], true) ? (string)$rawTrack : 'all';
$rawType       = $_GET['type'] ?? '';
$type_filter   = in_array($rawType, ['thesis', 'internship', 'course_project', 'b2b'], true) ? (string)$rawType : '';   // thesis, internship, course_project, b2b
$status_filter = trim((string)($_GET['status'] ?? '')); // danger, pending, finished
$limit         = 12;
$offset        = ($page - 1) * $limit;

// 2.1 THỐNG KÊ NHANH (QUICK STATS)
$stats = [
    'total'          => 0,
    'pending_review' => 0,
    'danger'         => 0,
    'finished'       => 0,
];

// Lấy tổng số SV đang hướng dẫn (Traditional + B2B chưa liên kết để tránh đếm trùng)
$stats['total'] = (int)(fetchOne("SELECT COUNT(*) as c FROM registrations WHERE lecturer_id = ? AND section_id IS NULL AND status IN ('approved', 'in_progress')", [$lid])['c'] ?? 0) +
                  (int)(fetchOne("SELECT COUNT(DISTINCT i.id) as c FROM enterprise_internships i JOIN topic_applications ta ON (i.application_id IS NOT NULL AND ta.id = i.application_id) OR (i.application_id IS NULL AND ta.student_id = i.student_id AND ta.topic_id = i.topic_id) WHERE i.registration_id IS NULL AND ta.lecturer_id = ? AND i.status = 'ongoing'", [$lid])['c'] ?? 0);

// Đếm số lượng SV cần duyệt (Đề cương pending/submitted HOẶC Sản phẩm submitted)
$stats['pending_review'] = (int)(fetchOne("SELECT COUNT(*) as c FROM registrations WHERE lecturer_id = ? AND section_id IS NULL AND status IN ('approved', 'in_progress') AND (outline_status IN ('pending', 'submitted') OR final_submission_status = 'submitted')", [$lid])['c'] ?? 0);

// Đếm SV có nguy cơ (Check 21 ngày ko báo cáo; không áp lỗi thiếu đề cương cho thực tập)
$stats['danger'] = (int)(fetchOne("
    SELECT COUNT(*) as c FROM registrations r
    JOIN topics t ON r.topic_id = t.id
    LEFT JOIN enterprise_internships i ON i.id = (SELECT MAX(ei.id) FROM enterprise_internships ei WHERE ei.registration_id = r.id AND ei.status IN ('approved', 'ongoing', 'completed'))
    WHERE r.lecturer_id = ? AND r.section_id IS NULL AND t.type IN ('thesis', 'internship') AND r.status IN ('approved', 'in_progress')
    AND (
        (t.type = 'thesis' AND r.outline_status = 'none')
        OR (CASE WHEN i.id IS NOT NULL
            THEN (SELECT MAX(created_at) FROM enterprise_weekly_reports WHERE internship_id = i.id)
            ELSE (SELECT MAX(created_at) FROM weekly_reports WHERE registration_id = r.id)
        END) < DATE_SUB(NOW(), INTERVAL 21 DAY)
        OR (r.start_date < DATE_SUB(NOW(), INTERVAL 21 DAY) AND (CASE WHEN i.id IS NOT NULL
            THEN (SELECT COUNT(*) FROM enterprise_weekly_reports WHERE internship_id = i.id)
            ELSE (SELECT COUNT(*) FROM weekly_reports WHERE registration_id = r.id)
        END) = 0)
    )
", [$lid])['c'] ?? 0);

// Đếm SV đủ điều kiện (70 ngày + Có >= 8 báo cáo)
$stats['finished'] = (int)(fetchOne("
    SELECT COUNT(*) as c FROM registrations r
    JOIN topics t ON r.topic_id = t.id
    LEFT JOIN enterprise_internships i ON i.id = (SELECT MAX(ei.id) FROM enterprise_internships ei WHERE ei.registration_id = r.id AND ei.status IN ('approved', 'ongoing', 'completed'))
    WHERE r.lecturer_id = ? AND r.section_id IS NULL AND t.type IN ('thesis', 'internship') AND r.status IN ('approved', 'in_progress')
    AND r.start_date <= DATE_SUB(NOW(), INTERVAL 70 DAY)
    AND (CASE WHEN i.id IS NOT NULL
        THEN (SELECT COUNT(*) FROM enterprise_weekly_reports WHERE internship_id = i.id)
        ELSE (SELECT COUNT(*) FROM weekly_reports WHERE registration_id = r.id)
    END) >= 8
", [$lid])['c'] ?? 0);

// 2.2 TRUY VẤN DANH SÁCH (Hỗ trợ Search & Filter)
$search_param = "%$search%";

$subquery_sql = "
    SELECT r.id as reg_id, i.id as internship_id,
           r.section_id, r.group_id, r.parent_registration_id,
           cs.section_code, c.course_code, c.course_name, pg.group_code,
           COALESCE(cs.require_outline, 0) as require_outline,
           COALESCE(i.start_date, r.start_date, r.approved_at, i.created_at) as start_date,
           r.outline_file, r.outline_status, r.final_submission_status,
           r.plagiarism_score as outline_plag_score, r.plagiarism_status as outline_plag_status,
           CASE WHEN i.id IS NOT NULL AND i.tp3_proof_url IS NOT NULL AND i.tp3_proof_url <> '' THEN i.tp3_status ELSE r.tp3_status END as tp3_status,
           CASE WHEN i.id IS NOT NULL AND i.tp3_proof_url IS NOT NULL AND i.tp3_proof_url <> '' THEN i.tp3_proof_url ELSE r.tp3_proof_url END as tp3_proof_url,
           CASE WHEN i.id IS NOT NULL AND i.tp3_proof_url IS NOT NULL AND i.tp3_proof_url <> '' THEN i.id ELSE r.id END as tp3_target_id,
           CASE WHEN i.id IS NOT NULL AND i.tp3_proof_url IS NOT NULL AND i.tp3_proof_url <> '' THEN 'b2b' ELSE 'traditional' END as tp3_type,
           u.full_name, u.username, u.email, u.id as student_id,
           COALESCE(et.title, t.title) as topic_title,
           CASE WHEN i.id IS NOT NULL THEN 'b2b' ELSE t.type END as type,
           CASE WHEN i.id IS NOT NULL
               THEN (SELECT COUNT(*) FROM enterprise_weekly_reports ew WHERE ew.internship_id = i.id)
               ELSE (SELECT COUNT(*) FROM weekly_reports w WHERE w.registration_id = r.id)
           END as report_count,
           CASE WHEN i.id IS NOT NULL
               THEN (SELECT MAX(created_at) FROM enterprise_weekly_reports ew2 WHERE ew2.internship_id = i.id)
               ELSE (SELECT MAX(created_at) FROM weekly_reports w2 WHERE w2.registration_id = r.id)
           END as latest_report_date,
           COALESCE(sr.id, si.id) as sub_id,
           COALESCE(sr.plagiarism_score, si.plagiarism_score) as code_plag_score,
           COALESCE(sr.copyright_hash, si.copyright_hash) as copyright_hash,
           COALESCE(sr.file_path, si.file_path) as sub_file_path,
           COALESCE(sr.file_name, si.file_name) as sub_file_name,
           CASE WHEN i.id IS NOT NULL THEN 'b2b' ELSE 'traditional' END as internship_type,
           CASE WHEN i.id IS NOT NULL
               THEN (SELECT total_score FROM enterprise_evaluations ee WHERE ee.internship_id = i.id LIMIT 1)
               ELSE NULL
           END as ent_eval_score
    FROM registrations r
    JOIN users u ON r.student_id = u.id
    JOIN topics t ON r.topic_id = t.id
    LEFT JOIN course_sections cs ON r.section_id = cs.id
    LEFT JOIN courses c ON cs.course_id = c.id
    LEFT JOIN project_groups pg ON r.group_id = pg.id
    LEFT JOIN enterprise_internships i ON i.id = (
        SELECT MAX(ei.id) FROM enterprise_internships ei
        WHERE ei.registration_id = r.id AND ei.status IN ('approved', 'ongoing', 'completed')
    )
    LEFT JOIN enterprise_topics et ON et.id = i.topic_id
    LEFT JOIN (
        SELECT s1.* FROM submissions s1
        INNER JOIN (SELECT registration_id, MAX(id) as max_id FROM submissions WHERE registration_id IS NOT NULL GROUP BY registration_id) s2
        ON s1.id = s2.max_id
    ) sr ON sr.registration_id = r.id
    LEFT JOIN (
        SELECT s1.* FROM submissions s1
        INNER JOIN (SELECT internship_id, MAX(id) as max_id FROM submissions WHERE internship_id IS NOT NULL GROUP BY internship_id) s2
        ON s1.id = s2.max_id
    ) si ON si.internship_id = i.id
    WHERE r.lecturer_id = ? AND r.status IN ('approved', 'in_progress')
      AND (u.full_name LIKE ? OR u.username LIKE ? OR COALESCE(et.title, t.title) LIKE ?)

    UNION ALL

    SELECT 0 as reg_id, i.id as internship_id,
           NULL as section_id, NULL as group_id, NULL as parent_registration_id,
           NULL as section_code, NULL as course_code, NULL as course_name, NULL as group_code,
           0 as require_outline,
           COALESCE(i.start_date, i.created_at) as start_date,
           NULL as outline_file, 'approved' as outline_status,
           CASE WHEN si.id IS NOT NULL THEN (CASE WHEN si.status = 'pending' THEN 'submitted' ELSE si.status END) ELSE 'none' END as final_submission_status,
           NULL as outline_plag_score, 'passed' as outline_plag_status,
           i.tp3_status, i.tp3_proof_url, i.id as tp3_target_id, 'b2b' as tp3_type,
           u.full_name, u.username, u.email, u.id as student_id, et.title as topic_title, 'b2b' as type,
           (SELECT COUNT(*) FROM enterprise_weekly_reports ew WHERE ew.internship_id = i.id) as report_count,
           (SELECT MAX(created_at) FROM enterprise_weekly_reports ew2 WHERE ew2.internship_id = i.id) as latest_report_date,
           si.id as sub_id, si.plagiarism_score as code_plag_score, si.copyright_hash, si.file_path as sub_file_path, si.file_name as sub_file_name,
           'b2b' as internship_type, (SELECT total_score FROM enterprise_evaluations ee WHERE ee.internship_id = i.id LIMIT 1) as ent_eval_score
    FROM enterprise_internships i
    JOIN users u ON i.student_id = u.id
    JOIN enterprise_topics et ON i.topic_id = et.id
    JOIN topic_applications ta ON ta.id = (
        SELECT MAX(ta2.id) FROM topic_applications ta2
        WHERE ((i.application_id IS NOT NULL AND ta2.id = i.application_id)
            OR (i.application_id IS NULL AND ta2.student_id = i.student_id AND ta2.topic_id = i.topic_id))
          AND ta2.lecturer_id = ?
    )
    LEFT JOIN (
        SELECT s1.* FROM submissions s1
        INNER JOIN (SELECT internship_id, MAX(id) as max_id FROM submissions WHERE internship_id IS NOT NULL GROUP BY internship_id) s2
        ON s1.id = s2.max_id
    ) si ON si.internship_id = i.id
    WHERE i.registration_id IS NULL AND i.status = 'ongoing'
      AND (u.full_name LIKE ? OR u.username LIKE ? OR et.title LIKE ?)
";

$where_clauses = [];
$params = [$lid, $search_param, $search_param, $search_param, $lid, $search_param, $search_param, $search_param];

if ($track_filter === 'course_project') {
    $where_clauses[] = "(type = 'course_project' OR section_id IS NOT NULL)";
} elseif ($track_filter === 'capstone') {
    $where_clauses[] = "(type != 'course_project' AND section_id IS NULL)";
}

if ($type_filter !== '') {
    $where_clauses[] = "type = ?";
    $params[] = $type_filter;
}

if ($status_filter === 'pending') {
    $where_clauses[] = "(outline_status IN ('pending', 'submitted') OR final_submission_status = 'submitted')";
} elseif ($status_filter === 'danger') {
    $where_clauses[] = "((type = 'thesis' AND outline_status = 'none') OR latest_report_date < DATE_SUB(NOW(), INTERVAL 21 DAY))";
} elseif ($status_filter === 'finished') {
    $where_clauses[] = "(report_count >= 8 AND start_date <= DATE_SUB(NOW(), INTERVAL 70 DAY))";
}

$where_sql = !empty($where_clauses) ? ' WHERE ' . implode(' AND ', $where_clauses) : '';
$query_base = "SELECT * FROM ($subquery_sql) AS combined_students" . $where_sql;

// CSV Export Handler
if (isset($_GET['export_csv'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=danh_sach_sinh_vien_huong_dan_' . date('Ymd_His') . '.csv');
    $out = fopen('php://output', 'w');
    fputs($out, "\xEF\xBB\xBF");
    fputcsv($out, ['STT', 'MSSV', 'Họ và tên', 'Email', 'Tên đề tài', 'Loại hình', 'Tiến độ báo cáo', 'Ngày bắt đầu', 'Trạng thái Đề cương', 'Trạng thái Sản phẩm']);
    
    $exportRows = fetchAll($query_base . " ORDER BY start_date DESC", $params);
    $idx = 1;
    foreach ($exportRows as $row) {
        $typeLabel = $row['type'] === 'thesis'
            ? 'Đồ án TN'
            : ($row['type'] === 'course_project' ? 'Đồ án HP' : ($row['type'] === 'b2b' ? 'Thực tập B2B' : 'Thực tập TN'));
        fputcsv($out, [
            $idx++,
            $row['username'],
            $row['full_name'],
            $row['email'],
            $row['topic_title'],
            $typeLabel,
            (int)$row['report_count'] . '/15 tuần',
            !empty($row['start_date']) ? date('d/m/Y', strtotime((string)$row['start_date'])) : 'Chưa có',
            $row['outline_status'] ?: 'none',
            $row['final_submission_status'] ?: 'none'
        ]);
    }
    fclose($out);
    exit;
}

// Đếm tổng dòng qua SQL COUNT trước khi phân trang (PERF-06)
$countRow = fetchOne("SELECT COUNT(*) AS total FROM ($query_base) AS count_table", $params);
$totalRows = (int)($countRow['total'] ?? 0);
$totalPages = max(1, (int)ceil($totalRows / $limit));
$students = fetchAll(
    $query_base . " ORDER BY outline_status DESC, final_submission_status ASC, start_date DESC LIMIT {$limit} OFFSET {$offset}",
    $params
);

$healthBridge = null;
$lecturerIdentity = null;
try {
    $healthBridge = new ProjectHealthBridge(null, null, $conn);
    $lecturerIdentity = new UserIdentity(
        $lid,
        (string)($_SESSION['username'] ?? ''),
        Role::fromString('lecturer'),
        (string)($_SESSION['full_name'] ?? 'Giảng viên')
    );
} catch (\Throwable $e) {
    $healthBridge = null;
}
$healthStatusLabels = [
    'ON_TRACK' => 'Đúng tiến độ',
    'ATTENTION' => 'Cần lưu ý',
    'AT_RISK' => 'Rủi ro tiến độ',
    'INSUFFICIENT_DATA' => 'Chưa đủ DL',
];
$tp3StatusLabels = [
    'approved' => 'Đã duyệt',
    'rejected' => 'Từ chối',
    'pending' => 'Chờ duyệt',
];

$today = new DateTime();
$lecQuotaRow = fetchOne("SELECT max_students_quota FROM users WHERE id = ? LIMIT 1", [$lid]);
$maxCapacity = ($lecQuotaRow && (int)($lecQuotaRow['max_students_quota'] ?? 0) > 0) ? (int)$lecQuotaRow['max_students_quota'] : 15;
$capacityRatio = $maxCapacity > 0 ? min(100.0, round(($stats['total'] / $maxCapacity) * 100, 1)) : 0.0;

$page_title = 'Quản lý Sinh viên Hướng dẫn | Smart-Thesis';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">
    <!-- Header: Trung tâm điều hành & Quản lý Sinh viên hướng dẫn -->
    <header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 border-b border-slate-200 dark:border-slate-800 pb-5">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-medium text-blue-700 dark:text-blue-400 mb-1.5">
                <span class="material-symbols-outlined text-base" aria-hidden="true">school</span>
                <span>Cổng giảng viên · Điều hành &amp; giám sát học thuật</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">
                Quản lý sinh viên hướng dẫn
            </h1>
            <p class="text-slate-600 dark:text-slate-400 mt-1.5 text-sm max-w-3xl leading-relaxed mb-0">
                Theo dõi tiến độ nghiên cứu, kiểm soát nộp báo cáo 15 tuần, phê duyệt đề cương và thẩm định sản phẩm cuối kỳ theo Quy chế 339.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a id="exportCsvBtn" href="?export_csv=1<?= $type_filter ? '&type=' . urlencode($type_filter) : '' ?><?= $search ? '&search=' . urlencode($search) : '' ?>" class="min-h-[44px] lg:min-h-0 px-3.5 py-2 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-medium rounded-lg hover:bg-slate-50 dark:hover:bg-slate-700 hover:border-slate-300 dark:hover:border-slate-600 transition-colors duration-150 flex items-center gap-1.5 text-xs shadow-sm no-underline">
                <span class="material-symbols-outlined text-base" aria-hidden="true">download</span> Xuất báo cáo Excel
            </a>
            <button onclick="window.location.reload()" class="min-h-[44px] lg:min-h-0 px-4 py-2 bg-blue-700 hover:bg-blue-600 text-white font-semibold rounded-lg transition-colors duration-150 flex items-center gap-1.5 text-xs shadow-sm cursor-pointer border-none">
                <span class="material-symbols-outlined text-base" aria-hidden="true">refresh</span> Làm mới dữ liệu
            </button>
        </div>
    </header>

    <!-- Bento Stats: Thống kê 4 cột -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-5">
        <!-- Stat 1: Inverted Focal Card (#0f172a) -->
        <div class="st-kpi-card bg-slate-900 text-white p-6 rounded-xl border border-slate-800 shadow-sm" data-kpi-card>
            <div class="space-y-3.5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-300">Quy mô hướng dẫn · Định mức</span>
                    <span class="material-symbols-outlined text-blue-400 text-xl" aria-hidden="true">groups</span>
                </div>
                <div>
                    <div class="text-3xl font-semibold tracking-tight text-white font-headline tabular-nums flex items-baseline gap-2">
                        <span><?= $stats['total'] ?></span>
                        <span class="text-xs font-medium text-slate-400">/ <?= $maxCapacity ?> SV tối đa</span>
                    </div>
                    <p class="text-xs text-slate-400 mt-1 mb-0">Tổng sinh viên đang hướng dẫn (Đồ án &amp; Thực tập)</p>
                </div>
                <div class="w-full bg-slate-800 rounded-full h-1.5 overflow-hidden">
                    <div class="bg-blue-500 h-1.5 rounded-full transition-all duration-300" style="width: <?= min(100, max(5, $capacityRatio)) ?>%"></div>
                </div>
                <div class="flex items-center gap-2 text-xs font-medium text-slate-400 pt-0.5">
                    <span class="w-2 h-2 rounded-full <?= $stats['total'] <= $maxCapacity ? 'bg-emerald-400' : 'bg-rose-500' ?>" aria-hidden="true"></span>
                    <span><?= $stats['total'] <= $maxCapacity ? 'Trong định mức Quy chế 339' : 'Đã đạt giới hạn trần định mức' ?></span>
                </div>
            </div>
        </div>

        <!-- Stat 2: Cần xét duyệt (Action Queue) -->
        <div class="st-kpi-card bg-white dark:bg-slate-900 p-6 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm hover:border-slate-300 dark:hover:border-slate-700 transition-colors duration-150" data-kpi-card>
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-800 rounded-lg flex items-center justify-center">
                    <span class="material-symbols-outlined text-xl" aria-hidden="true">pending_actions</span>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-600 dark:text-slate-300 mb-0">Cần xét duyệt</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mb-0">Đề cương &amp; Sản phẩm</p>
                </div>
            </div>
            <p class="text-3xl font-semibold text-slate-900 dark:text-white tabular-nums mb-0"><?= $stats['pending_review'] ?></p>
            <div class="mt-2.5 flex items-center gap-1.5 text-xs text-amber-700 dark:text-amber-400 font-medium">
                <span class="material-symbols-outlined text-base" aria-hidden="true">rate_review</span>
                <span><?= $stats['pending_review'] > 0 ? 'Có hồ sơ chờ ký duyệt' : 'Đã hoàn tất xét duyệt' ?></span>
            </div>
        </div>

        <!-- Stat 3: Cảnh báo chậm tiến độ (Risk Sentinel) -->
        <div class="st-kpi-card bg-white dark:bg-slate-900 p-6 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm hover:border-slate-300 dark:hover:border-slate-700 transition-colors duration-150 border-b-2 border-rose-500" data-kpi-card>
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-800 rounded-lg flex items-center justify-center">
                    <span class="material-symbols-outlined text-xl" aria-hidden="true">notification_important</span>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-600 dark:text-slate-300 mb-0">Cảnh báo chậm</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mb-0">Nguy cơ học vụ</p>
                </div>
            </div>
            <p class="text-3xl font-semibold text-rose-600 dark:text-rose-400 tabular-nums mb-0"><?= $stats['danger'] ?></p>
            <div class="mt-2.5 flex items-center gap-1.5 text-xs text-rose-600 dark:text-rose-400 font-medium">
                <span class="material-symbols-outlined text-base" aria-hidden="true">warning</span>
                <span><?= $stats['danger'] > 0 ? 'Ngưng báo cáo > 21 ngày' : 'Tiến độ bình thường' ?></span>
            </div>
        </div>

        <!-- Stat 4: Đủ điều kiện bảo vệ (Defense Ready) -->
        <div class="st-kpi-card bg-white dark:bg-slate-900 p-6 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm hover:border-slate-300 dark:hover:border-slate-700 transition-colors duration-150" data-kpi-card>
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800 rounded-lg flex items-center justify-center">
                    <span class="material-symbols-outlined text-xl" aria-hidden="true">verified</span>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-600 dark:text-slate-300 mb-0">Đủ điều kiện bảo vệ</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mb-0">&ge; 70 ngày &amp; &ge; 8 BC</p>
                </div>
            </div>
            <p class="text-3xl font-semibold text-emerald-700 dark:text-emerald-400 tabular-nums mb-0"><?= $stats['finished'] ?></p>
            <div class="mt-2.5 flex items-center gap-1.5 text-xs text-emerald-700 dark:text-emerald-400 font-medium">
                <span class="material-symbols-outlined text-base" aria-hidden="true">task_alt</span>
                <span>Sẵn sàng ra hội đồng</span>
            </div>
        </div>
    </div>

    <!-- Alert Notifications -->
    <?php if (hasFlash('success')): ?>
        <div class="bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 rounded-xl p-4 flex items-center gap-3 shadow-sm">
            <span class="material-symbols-outlined text-emerald-600 dark:text-emerald-400 text-xl shrink-0" aria-hidden="true">check_circle</span>
            <span class="font-medium text-sm leading-relaxed"><?= htmlE(getFlash('success')) ?></span>
        </div>
    <?php endif; ?>

    <?php if (hasFlash('error')): ?>
        <div class="bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 rounded-xl p-4 flex items-center gap-3 shadow-sm">
            <span class="material-symbols-outlined text-rose-600 dark:text-rose-400 text-xl shrink-0" aria-hidden="true">error</span>
            <span class="font-medium text-sm leading-relaxed"><?= htmlE(getFlash('error')) ?></span>
        </div>
    <?php endif; ?>

    <?php if (hasFlash('warning')): ?>
        <div class="bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-300 rounded-xl p-4 flex items-center gap-3 shadow-sm">
            <span class="material-symbols-outlined text-amber-600 dark:text-amber-400 text-xl shrink-0" aria-hidden="true">info</span>
            <span class="font-medium text-sm leading-relaxed"><?= htmlE(getFlash('warning')) ?></span>
        </div>
    <?php endif; ?>

    <!-- Sticky Toolbar: Lọc & Tìm kiếm thời gian thực -->
    <div class="sticky top-[4.75rem] lg:top-[5.25rem] z-20 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-3 sm:p-4 rounded-xl shadow-sm flex flex-wrap items-center justify-between gap-3 min-w-0">
        <!-- Segmented Filter Switch Buttons -->
        <div class="flex items-center gap-1 p-1 bg-slate-100 dark:bg-slate-800 rounded-lg border border-slate-200 dark:border-slate-700 overflow-x-auto no-scrollbar w-full lg:w-auto lg:flex-1 max-w-full min-w-0">
            <button type="button" onclick="filterStudents('all', this)" data-filter="all"
               class="student-filter-btn min-h-[44px] lg:min-h-0 text-xs <?= ($type_filter === '' && $status_filter === '' && $track_filter === 'all') 
                   ? 'font-semibold text-blue-700 dark:text-blue-400 bg-white dark:bg-slate-900 px-3.5 py-2 rounded-md shadow-sm' 
                   : 'font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white bg-transparent py-2 px-3.5 rounded-md' ?> transition-colors duration-150 whitespace-nowrap outline-none flex items-center gap-1.5 border-none cursor-pointer">
                <span>Tất cả</span>
                <span class="text-[11px] opacity-75 tabular-nums">(<?= $stats['total'] ?>)</span>
            </button>
            <button type="button" onclick="filterStudents('thesis', this)" data-filter="thesis"
               class="student-filter-btn min-h-[44px] lg:min-h-0 text-xs <?= $type_filter === 'thesis' 
                   ? 'font-semibold text-blue-700 dark:text-blue-400 bg-white dark:bg-slate-900 px-3.5 py-2 rounded-md shadow-sm' 
                   : 'font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white bg-transparent py-2 px-3.5 rounded-md' ?> transition-colors duration-150 whitespace-nowrap outline-none flex items-center gap-1.5 border-none cursor-pointer">
                <span>Đồ án TN</span>
            </button>
            <button type="button" onclick="filterStudents('internship', this)" data-filter="internship"
               class="student-filter-btn min-h-[44px] lg:min-h-0 text-xs <?= $type_filter === 'internship' 
                   ? 'font-semibold text-blue-700 dark:text-blue-400 bg-white dark:bg-slate-900 px-3.5 py-2 rounded-md shadow-sm' 
                   : 'font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white bg-transparent py-2 px-3.5 rounded-md' ?> transition-colors duration-150 whitespace-nowrap outline-none flex items-center gap-1.5 border-none cursor-pointer">
                <span>Thực tập TN</span>
            </button>
            <button type="button" onclick="filterStudents('course_project', this)" data-filter="course_project"
               class="student-filter-btn min-h-[44px] lg:min-h-0 text-xs <?= ($type_filter === 'course_project' || $track_filter === 'course_project')
                   ? 'font-semibold text-blue-700 dark:text-blue-400 bg-white dark:bg-slate-900 px-3.5 py-2 rounded-md shadow-sm' 
                   : 'font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white bg-transparent py-2 px-3.5 rounded-md' ?> transition-colors duration-150 whitespace-nowrap outline-none flex items-center gap-1.5 border-none cursor-pointer">
                <span>Đồ án HP</span>
            </button>
            <button type="button" onclick="filterStudents('b2b', this)" data-filter="b2b"
               class="student-filter-btn min-h-[44px] lg:min-h-0 text-xs <?= $type_filter === 'b2b' 
                   ? 'font-semibold text-blue-700 dark:text-blue-400 bg-white dark:bg-slate-900 px-3.5 py-2 rounded-md shadow-sm' 
                   : 'font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white bg-transparent py-2 px-3.5 rounded-md' ?> transition-colors duration-150 whitespace-nowrap outline-none flex items-center gap-1.5 border-none cursor-pointer">
                <span>B2B Doanh nghiệp</span>
            </button>
            <button type="button" onclick="filterStudents('pending', this)" data-filter="pending"
               class="student-filter-btn min-h-[44px] lg:min-h-0 text-xs <?= $status_filter === 'pending' 
                   ? 'font-semibold text-blue-700 dark:text-blue-400 bg-white dark:bg-slate-900 px-3.5 py-2 rounded-md shadow-sm' 
                   : 'font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white bg-transparent py-2 px-3.5 rounded-md' ?> transition-colors duration-150 whitespace-nowrap outline-none flex items-center gap-1.5 border-none cursor-pointer">
                <span>Cần duyệt</span>
                <span class="text-[11px] opacity-75 tabular-nums">(<?= $stats['pending_review'] ?>)</span>
            </button>
        </div>

        <!-- Real-time Client-Side Search Bar -->
        <form onsubmit="event.preventDefault(); applyStudentFilters(); return false;" class="relative w-full lg:w-80 shrink-0 group flex items-center gap-2 min-w-0">
            <div class="relative flex-1 min-w-0">
                <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 transition-colors text-lg pointer-events-none" aria-hidden="true">search</span>
                <input type="search" id="studentSearchInput" aria-label="Tìm sinh viên theo MSSV, họ tên hoặc đề tài" value="<?= htmlE($search) ?>" placeholder="Tìm theo MSSV, họ tên hoặc đề tài…" oninput="applyStudentFilters()"
                       class="w-full min-h-[44px] lg:min-h-0 pl-10 pr-4 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-medium text-slate-800 dark:text-slate-200 outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-colors duration-150" />
            </div>
            <button type="button" onclick="clearAllFilters()" class="w-11 h-11 lg:w-9 lg:h-9 rounded-lg bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-500 hover:text-rose-600 hover:bg-slate-50 dark:hover:bg-slate-700 flex items-center justify-center shrink-0 transition-colors duration-150 cursor-pointer" title="Xóa toàn bộ bộ lọc" aria-label="Xóa toàn bộ bộ lọc">
                <span class="material-symbols-outlined text-sm" aria-hidden="true">close</span>
            </button>
        </form>
    </div>

    <!-- Student Cards Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5" id="studentCardsGrid">
        <!-- Empty State Container for dynamic filter / no results -->
        <div id="noStudentResults" class="<?= empty($students) ? '' : 'hidden' ?> col-span-1 md:col-span-2 xl:col-span-3 text-center py-14 bg-white dark:bg-slate-900 rounded-xl border border-dashed border-slate-200 dark:border-slate-800 shadow-sm p-8">
            <div class="w-16 h-16 bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-blue-800 rounded-xl flex items-center justify-center mx-auto mb-4">
                <span class="material-symbols-outlined text-3xl" aria-hidden="true">person_search</span>
            </div>
            <h2 class="text-xl font-semibold font-headline text-slate-900 dark:text-white mb-2">Không tìm thấy sinh viên phù hợp</h2>
            <p class="text-slate-500 dark:text-slate-400 max-w-md mx-auto text-sm leading-relaxed">
                Không có sinh viên nào khớp với bộ lọc hoặc từ khóa tìm kiếm hiện tại. Vui lòng thử lại với các tiêu chí khác.
            </p>
            <button type="button" onclick="clearAllFilters()" class="mt-5 inline-flex items-center gap-1.5 px-5 py-2.5 bg-blue-700 hover:bg-blue-600 text-white rounded-lg font-semibold text-xs transition-colors duration-150 shadow-sm border-none cursor-pointer">
                <span class="material-symbols-outlined text-base" aria-hidden="true">refresh</span> Đặt lại bộ lọc
            </button>
        </div>

        <?php if (!empty($students)): ?>
            <?php foreach ($students as $s): ?>
                <?php
                $isCourseProject = ($s['type'] === 'course_project' || !empty($s['section_id']));
                $requiresOutline = ($s['type'] === 'thesis') || ($isCourseProject && !empty($s['require_outline']));
                $outline_status = $s['outline_status'] ?: 'none';
                $is_pending_review = ($requiresOutline && in_array($outline_status, ['pending', 'submitted'], true));
                $is_no_outline = ($requiresOutline && $outline_status === 'none');
                $has_final_pending = ($s['final_submission_status'] === 'submitted');

                $is_danger = false;
                $danger_msg = "";
                $display_start = "Chưa có";
                $days_passed = 0;
                $can_defend = false;

                if (!$is_no_outline && !$is_pending_review) {
                    $start_date = new DateTime($s['start_date'] ?? 'now');
                    $display_start = $start_date->format('d/m/Y');
                    $days_passed = $start_date->diff($today)->days;
                    $can_defend = ($days_passed >= 70);

                    if ($s['report_count'] == 0 && $days_passed >= 21) {
                        $is_danger = true;
                        $danger_msg = "Hơn 21 ngày chưa có báo cáo đầu tiên!";
                    } elseif ($s['report_count'] > 0 && !empty($s['latest_report_date'])) {
                        $last_report = new DateTime($s['latest_report_date']);
                        $gap = $last_report->diff($today)->days;
                        if ($gap >= 21) {
                            $is_danger = true;
                            $danger_msg = "Đã ngưng báo cáo hơn 21 ngày!";
                        }
                    }
                } elseif ($is_no_outline) {
                    $is_danger = true;
                    $danger_msg = "Chưa nộp đề cương hướng dẫn!";
                }

                $reportProgress = min(100, round(($s['report_count'] / 15) * 100));
                $progColor = ($reportProgress >= 80) ? 'bg-emerald-600' : ($reportProgress >= 30 ? 'bg-blue-700' : 'bg-amber-500');
                ?>
                <div class="student-card bg-white dark:bg-slate-900 rounded-xl p-6 shadow-sm border border-slate-200 dark:border-slate-800 hover:border-slate-300 dark:hover:border-slate-700 transition-colors duration-150 flex flex-col justify-between relative overflow-hidden"
                     data-type="<?= htmlE($s['type']) ?>"
                     data-track="<?= $isCourseProject ? 'course_project' : 'capstone' ?>"
                     data-pending="<?= ($is_pending_review || $has_final_pending) ? '1' : '0' ?>"
                     data-search="<?= htmlE(mb_strtolower($s['full_name'] . ' ' . $s['username'] . ' ' . $s['topic_title'] . ' ' . ($s['course_code'] ?? '') . ' ' . ($s['section_code'] ?? '') . ' ' . ($s['group_code'] ?? ''))) ?>">
                    <!-- Progress Bar Top Accent -->
                    <div class="absolute top-0 left-0 w-full h-1 bg-slate-100 dark:bg-slate-800 overflow-hidden">
                        <div class="h-full <?= $progColor ?> transition-all duration-300" style="width: <?= $reportProgress ?>%"></div>
                    </div>

                    <div>
                        <!-- Header thẻ sinh viên: Avatar, Tên, Mã số & Loại hình -->
                        <div class="flex justify-between items-start mb-4 pt-1">
                            <div class="flex items-center gap-3">
                                <div class="w-11 h-11 rounded-lg <?= $is_danger ? 'bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-800' : 'bg-slate-900 dark:bg-slate-800 text-white' ?> flex items-center justify-center font-semibold text-base shrink-0">
                                    <?= htmlE(mb_strtoupper(mb_substr((string)$s['full_name'], 0, 1, 'UTF-8'), 'UTF-8')) ?>
                                </div>
                                <div>
                                    <h2 class="font-semibold text-slate-900 dark:text-white text-base leading-tight font-headline mb-0">
                                        <?= htmlE($s['full_name']) ?>
                                    </h2>
                                    <div class="flex items-center gap-2 mt-1">
                                        <span class="text-xs font-mono tabular-nums font-medium text-slate-500 dark:text-slate-400 bg-slate-100 dark:bg-slate-800 px-2 py-0.5 rounded-md">
                                            <?= htmlE($s['username']) ?>
                                        </span>
                                        <?php if ($is_danger): ?>
                                            <span class="w-2 h-2 rounded-full bg-rose-500" title="Cảnh báo tiến độ"></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div>
                                <?php if ($s['type'] === 'thesis'): ?>
                                    <span class="px-2.5 py-0.5 rounded-md text-xs font-medium bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-blue-800">
                                        Đồ án TN
                                    </span>
                                <?php elseif ($s['type'] === 'course_project'): ?>
                                    <span class="px-2.5 py-0.5 rounded-md text-xs font-medium bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                                        Đồ án HP
                                    </span>
                                <?php elseif ($s['type'] === 'b2b'): ?>
                                    <span class="px-2.5 py-0.5 rounded-md text-xs font-medium bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-blue-800">
                                        B2B Doanh nghiệp
                                    </span>
                                <?php else: ?>
                                    <span class="px-2.5 py-0.5 rounded-md text-xs font-medium bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">
                                        Thực tập TN
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if ($isCourseProject): ?>
                            <div class="mb-3 flex flex-wrap items-center gap-1.5">
                                <?php if (!empty($s['course_code']) || !empty($s['section_code'])): ?>
                                    <span class="px-2 py-0.5 rounded-md text-xs font-mono font-medium bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                                        <?= htmlE((string)($s['course_code'] ?? '')) ?> &middot; <?= htmlE((string)($s['section_code'] ?? '')) ?>
                                    </span>
                                <?php endif; ?>
                                <?php if (!empty($s['group_code'])): ?>
                                    <span class="px-2 py-0.5 rounded-md text-xs font-medium bg-slate-900 dark:bg-slate-700 text-white">
                                        Nhóm <?= htmlE((string)$s['group_code']) ?>
                                    </span>
                                <?php endif; ?>
                                <?php if (!empty($s['parent_registration_id'])): ?>
                                    <span class="px-2 py-0.5 rounded-md text-xs font-medium bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                                        Kế thừa #<?= (int)$s['parent_registration_id'] ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <!-- Tên đề tài -->
                        <div class="mb-4 bg-slate-50 dark:bg-slate-800/50 p-3.5 rounded-lg border border-slate-200 dark:border-slate-800">
                            <p class="text-xs font-medium text-slate-800 dark:text-slate-200 line-clamp-2 leading-relaxed min-h-[2.5rem] mb-0">
                                <?= htmlE($s['topic_title']) ?>
                            </p>
                        </div>

                        <!-- 4-Stage Milestone Tracker -->
                        <div class="mb-4 px-1">
                            <div class="flex items-center justify-between text-xs font-medium text-slate-500 dark:text-slate-400 mb-2">
                                <span>Lộ trình tiến độ</span>
                                <span class="text-blue-700 dark:text-blue-400 tabular-nums font-semibold"><?= (int)$s['report_count'] ?> / 15 tuần</span>
                            </div>
                            <div class="flex items-center justify-between relative px-2">
                                <div class="absolute left-6 right-6 top-1/2 -translate-y-1/2 h-0.5 bg-slate-200 dark:bg-slate-800"></div>

                                <!-- M1: Đề cương -->
                                <div class="relative z-10 flex flex-col items-center gap-1" title="Đề cương chi tiết">
                                    <div class="w-7 h-7 rounded-full <?= $outline_status === 'approved' ? 'bg-emerald-600 text-white' : ($is_pending_review ? 'bg-amber-500 text-white' : 'bg-white dark:bg-slate-800 text-slate-400 border border-slate-200 dark:border-slate-700') ?> flex items-center justify-center text-xs shadow-sm">
                                        <span class="material-symbols-outlined text-[14px]" aria-hidden="true">description</span>
                                    </div>
                                    <span class="text-[10px] font-medium text-slate-500">ĐC</span>
                                </div>

                                <!-- M2: Báo cáo tuần -->
                                <div class="relative z-10 flex flex-col items-center gap-1" title="Báo cáo tiến độ tuần">
                                    <div class="w-7 h-7 rounded-full <?= $s['report_count'] >= 8 ? 'bg-emerald-600 text-white' : ($s['report_count'] > 0 ? 'bg-blue-700 text-white' : 'bg-white dark:bg-slate-800 text-slate-400 border border-slate-200 dark:border-slate-700') ?> flex items-center justify-center text-xs shadow-sm">
                                        <span class="material-symbols-outlined text-[14px]" aria-hidden="true">analytics</span>
                                    </div>
                                    <span class="text-[10px] font-medium text-slate-500">BC</span>
                                </div>

                                <!-- M3: Sản phẩm cuối kỳ -->
                                <div class="relative z-10 flex flex-col items-center gap-1" title="Sản phẩm / Mã nguồn cuối kỳ">
                                    <div class="w-7 h-7 rounded-full <?= $s['final_submission_status'] === 'approved' ? 'bg-emerald-600 text-white' : ($s['final_submission_status'] === 'submitted' ? 'bg-amber-500 text-white' : 'bg-white dark:bg-slate-800 text-slate-400 border border-slate-200 dark:border-slate-700') ?> flex items-center justify-center text-xs shadow-sm">
                                        <span class="material-symbols-outlined text-[14px]" aria-hidden="true">inventory_2</span>
                                    </div>
                                    <span class="text-[10px] font-medium text-slate-500">SP</span>
                                </div>

                                <!-- M4: Đánh giá Hội đồng -->
                                <div class="relative z-10 flex flex-col items-center gap-1" title="Điểm và đánh giá hội đồng">
                                    <div class="w-7 h-7 rounded-full <?= $can_defend ? 'bg-blue-700 text-white' : 'bg-white dark:bg-slate-800 text-slate-400 border border-slate-200 dark:border-slate-700' ?> flex items-center justify-center text-xs shadow-sm">
                                        <span class="material-symbols-outlined text-[14px]" aria-hidden="true">verified</span>
                                    </div>
                                    <span class="text-[10px] font-medium text-slate-500">Điểm</span>
                                </div>
                            </div>
                        </div>

                        <!-- Thông tin Ngày bắt đầu & Báo cáo gần nhất -->
                        <div class="grid grid-cols-2 gap-2.5 mb-3">
                            <div class="bg-slate-50 dark:bg-slate-800/50 p-3 rounded-lg border border-slate-200 dark:border-slate-800">
                                <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400 block mb-0.5">Bắt đầu</span>
                                <span class="text-xs font-semibold text-slate-800 dark:text-slate-200 tabular-nums"><?= $display_start ?></span>
                            </div>
                            <div class="bg-slate-50 dark:bg-slate-800/50 p-3 rounded-lg border border-slate-200 dark:border-slate-800">
                                <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400 block mb-0.5">Báo cáo gần nhất</span>
                                <span class="text-xs font-semibold text-slate-800 dark:text-slate-200 tabular-nums">
                                    <?= !empty($s['latest_report_date']) ? date('d/m/Y', strtotime((string)$s['latest_report_date'])) : 'Chưa có' ?>
                                </span>
                            </div>
                        </div>

                        <?php
                        $healthBadgeCode = 'INSUFFICIENT_DATA';
                        if ($healthBridge !== null && $lecturerIdentity !== null) {
                            try {
                                $aiTrack = ($s['internship_type'] === 'b2b') ? ProjectHealthAssessment::TRACK_INTERNSHIP : ProjectHealthAssessment::TRACK_THESIS;
                                $aiRes = $healthBridge->analyzeProjectHealth($lecturerIdentity, (int)$s['student_id'], $aiTrack);
                                if (!empty($aiRes['success']) && !empty($aiRes['assessment']['overall_status'])) {
                                    $healthBadgeCode = (string)$aiRes['assessment']['overall_status'];
                                }
                            } catch (\Throwable $e) {
                                $healthBadgeCode = 'INSUFFICIENT_DATA';
                            }
                        }
                        $healthPillCls = $healthBadgeCode === 'ON_TRACK'
                            ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                            : ($healthBadgeCode === 'AT_RISK'
                                ? 'bg-rose-50 text-rose-700 border-rose-200'
                                : ($healthBadgeCode === 'ATTENTION' ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-slate-100 text-slate-600 border-slate-200'));
                        ?>
                        <div class="flex items-center justify-between gap-2 px-3 py-2 mb-3 rounded-lg bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700">
                            <span class="text-xs font-medium text-slate-600 dark:text-slate-300">AI04 · Tham vấn</span>
                            <span class="px-2 py-0.5 rounded-md text-xs font-medium border <?= $healthPillCls ?>">
                                <?= htmlE($healthStatusLabels[$healthBadgeCode] ?? $healthBadgeCode) ?>
                            </span>
                        </div>

                        <?php if (!empty($s['tp3_proof_url'])): ?>
                            <?php
                            $tp3St = (string)($s['tp3_status'] ?? 'pending');
                            $tp3Cls = $tp3St === 'approved'
                                ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                : ($tp3St === 'rejected' ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-amber-50 text-amber-700 border-amber-200');
                            ?>
                            <div class="p-3 mb-3 rounded-lg bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800 space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <a href="<?= htmlE($docService->getCdnUrl((string)$s['tp3_proof_url']) . '&action=view') ?>" target="_blank" class="text-xs font-medium text-blue-700 dark:text-blue-400 hover:underline flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[15px]" aria-hidden="true">military_tech</span>
                                        <span>Minh chứng TP3</span>
                                    </a>
                                    <span class="px-2 py-0.5 rounded-md text-xs font-medium border <?= $tp3Cls ?>">
                                        <?= htmlE($tp3StatusLabels[$tp3St] ?? $tp3St) ?>
                                    </span>
                                </div>
                                <?php if ($tp3St === 'pending'): ?>
                                    <form method="POST" class="flex gap-2">
                                        <input type="hidden" name="csrf_token" value="<?= htmlE($csrfToken) ?>">
                                        <input type="hidden" name="reg_id" value="<?= (int)($s['tp3_target_id'] ?? $s['reg_id']) ?>">
                                        <input type="hidden" name="tp3_type" value="<?= htmlE($s['tp3_type'] ?? $s['internship_type']) ?>">
                                        <button type="submit" name="review_tp3_action" value="approved" class="flex-1 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-md text-xs font-semibold border-none cursor-pointer">Duyệt</button>
                                        <button type="submit" name="review_tp3_action" value="rejected" class="flex-1 py-1.5 bg-white border border-rose-200 text-rose-600 hover:bg-rose-50 rounded-md text-xs font-semibold cursor-pointer">Từ chối</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Thao tác hành động -->
                    <div class="space-y-3 pt-2">
                        <?php if ($is_pending_review): ?>
                            <button type="button"
                                onclick='openOutlineModal(<?= (int)$s['reg_id'] ?>, <?= htmlspecialchars(json_encode($s['full_name']), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode($s['topic_title']), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode($docService->getCdnUrl($s['outline_file']) . "&action=view"), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode($outline_status), ENT_QUOTES, 'UTF-8') ?>)'
                                class="w-full min-h-[44px] lg:min-h-0 px-4 py-2.5 <?= $outline_status === 'pending' ? 'bg-amber-600 hover:bg-amber-700' : 'bg-blue-700 hover:bg-blue-600' ?> text-white text-xs font-semibold rounded-lg shadow-sm transition-colors duration-150 flex items-center justify-center gap-1.5 border-none cursor-pointer">
                                <span class="material-symbols-outlined text-base" aria-hidden="true"><?= $outline_status === 'pending' ? 'verified_user' : 'rate_review' ?></span>
                                <span><?= $outline_status === 'pending' ? 'Xác nhận liêm chính đề cương' : 'Phê duyệt đề cương' ?></span>
                            </button>
                        <?php elseif ($s['final_submission_status'] === 'submitted' && (int)$s['reg_id'] > 0): ?>
                            <button type="button"
                                onclick='openFinalProductModal(<?= (int)$s['reg_id'] ?>, <?= htmlspecialchars(json_encode($s['full_name']), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode($s['sub_file_name'] ?? 'san_pham_do_an.zip'), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode($docService->getCdnUrl($s['sub_file_path'] ?? '')), ENT_QUOTES, 'UTF-8') ?>, <?= (float)($s['code_plag_score'] ?? 0) ?>)'
                                class="w-full min-h-[44px] lg:min-h-0 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-lg shadow-sm transition-colors duration-150 flex items-center justify-center gap-1.5 border-none cursor-pointer">
                                <span class="material-symbols-outlined text-base" aria-hidden="true">verified_user</span>
                                <span>Xét duyệt sản phẩm cuối kỳ</span>
                            </button>
                        <?php elseif ($is_danger): ?>
                            <div class="p-3 bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 text-xs font-medium rounded-lg border border-rose-200 dark:border-rose-800 flex items-center gap-2">
                                <span class="material-symbols-outlined text-base text-rose-600 shrink-0" aria-hidden="true">warning</span>
                                <span class="truncate"><?= htmlE($danger_msg) ?></span>
                            </div>
                            <div class="flex gap-2">
                                <a href="submissions.php?student=<?= htmlE($s['username']) ?>" class="flex-1 min-h-[44px] lg:min-h-0 py-2 px-3.5 bg-blue-700 hover:bg-blue-600 text-white text-xs font-semibold rounded-lg text-center flex items-center justify-center transition-colors duration-150 shadow-sm no-underline">
                                    Kiểm tra báo cáo
                                </a>
                                <?php if ((int)$s['reg_id'] > 0): ?>
                                    <button type="button" onclick="confirmCancel(<?= (int)$s['reg_id'] ?>)" class="w-11 h-11 lg:w-10 lg:h-9 bg-white dark:bg-slate-800 border border-rose-200 dark:border-rose-800 text-rose-600 rounded-lg hover:bg-rose-50 dark:hover:bg-rose-950/40 transition-colors duration-150 flex items-center justify-center shadow-sm cursor-pointer" title="Hủy quyền hướng dẫn" aria-label="Hủy quyền hướng dẫn sinh viên <?= htmlE($s['full_name']) ?>">
                                        <span class="material-symbols-outlined text-base" aria-hidden="true">gavel</span>
                                    </button>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="flex gap-2">
                                <?php if ($isCourseProject && !empty($s['section_id'])): ?>
                                    <a href="course_sections.php?section_id=<?= (int)$s['section_id'] ?>&tab=grading" class="flex-1 min-h-[44px] lg:min-h-0 py-2 px-3.5 flex items-center justify-center bg-blue-50 dark:bg-blue-950/40 hover:bg-blue-50 text-blue-700 dark:text-blue-400 text-xs font-medium rounded-lg text-center border border-blue-200 dark:border-blue-800 transition-colors duration-150 no-underline">
                                        Lớp học phần
                                    </a>
                                <?php else: ?>
                                    <a href="submissions.php?student=<?= htmlE($s['username']) ?>" class="flex-1 min-h-[44px] lg:min-h-0 py-2 px-3.5 bg-slate-50 dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-medium rounded-lg text-center flex items-center justify-center border border-slate-200 dark:border-slate-700 transition-colors duration-150 no-underline">
                                        Chi tiết
                                    </a>
                                <?php endif; ?>
                                <?php if ((int)$s['reg_id'] > 0): ?>
                                    <a href="grading_form.php?reg_id=<?= (int)$s['reg_id'] ?>" class="flex-1 min-h-[44px] lg:min-h-0 py-2 px-3.5 bg-blue-700 hover:bg-blue-600 text-white text-xs font-semibold rounded-lg text-center transition-colors duration-150 flex items-center justify-center gap-1.5 shadow-sm no-underline">
                                        <span class="material-symbols-outlined text-base" aria-hidden="true">draw</span>
                                        <span>Chấm điểm</span>
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <!-- Link gửi email và trạng thái cập nhật -->
                        <div class="flex items-center justify-between pt-3 border-t border-slate-100 dark:border-slate-800 text-xs">
                            <a href="mailto:<?= htmlE($s['email']) ?>" class="font-medium text-slate-500 hover:text-blue-600 dark:hover:text-indigo-400 transition-colors flex items-center gap-1 no-underline">
                                <span class="material-symbols-outlined text-[14px]" aria-hidden="true">mail</span>
                                <span>Gửi email</span>
                            </a>
                            <span class="tabular-nums text-slate-500 dark:text-slate-400">
                                <?= $s['latest_report_date'] ? 'Cập nhật: ' . date('d/m', strtotime((string)$s['latest_report_date'])) : 'Chưa có BC' ?>
                            </span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Phân trang -->
    <?php if ($totalPages > 1): ?>
        <div class="flex items-center justify-center gap-2 pt-4">
            <?php if ($page > 1): ?>
                <a href="?page=<?= $page - 1 ?><?= $type_filter ? '&type=' . urlencode($type_filter) : '' ?><?= $status_filter ? '&status=' . urlencode($status_filter) : '' ?><?= $search ? '&search=' . urlencode($search) : '' ?>" class="w-10 h-10 rounded-lg flex items-center justify-center border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors duration-150 shadow-sm">
                    <span class="material-symbols-outlined" aria-hidden="true">chevron_left</span>
                </a>
            <?php endif; ?>

            <?php 
            $start = max(1, $page - 2);
            $end = min($totalPages, $page + 2);
            for ($i = $start; $i <= $end; $i++): 
            ?>
                <a href="?page=<?= $i ?><?= $type_filter ? '&type=' . urlencode($type_filter) : '' ?><?= $status_filter ? '&status=' . urlencode($status_filter) : '' ?><?= $search ? '&search=' . urlencode($search) : '' ?>" class="w-10 h-10 rounded-lg flex items-center justify-center border text-xs font-semibold tabular-nums transition-colors duration-150 <?= $i === $page ? 'bg-blue-700 text-white border-blue-700 shadow-sm pointer-events-none' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 shadow-sm' ?>">
                    <?= $i ?>
                </a>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
                <a href="?page=<?= $page + 1 ?><?= $type_filter ? '&type=' . urlencode($type_filter) : '' ?><?= $status_filter ? '&status=' . urlencode($status_filter) : '' ?><?= $search ? '&search=' . urlencode($search) : '' ?>" class="w-10 h-10 rounded-lg flex items-center justify-center border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors duration-150 shadow-sm">
                    <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<!-- FORM HỦY HƯỚNG DẪN ẨN -->
<form id="cancelGuidanceForm" method="POST" class="hidden">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
    <input type="hidden" name="reg_id" id="cancel_reg_id">
    <input type="hidden" name="cancel_guidance" value="1">
</form>

<!-- MODAL DUYỆT ĐỀ CƯƠNG -->
<div class="modal fade" id="outlineModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <form method="POST" class="modal-content rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden bg-white dark:bg-slate-900 text-slate-900 dark:text-white">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <input type="hidden" name="reg_id" id="modal_reg_id">

            <div class="border-b border-slate-200 dark:border-slate-800 px-6 py-5 bg-slate-50 dark:bg-slate-800/40 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-blue-800 flex items-center justify-center">
                        <span class="material-symbols-outlined text-xl" aria-hidden="true">rate_review</span>
                    </div>
                    <div>
                        <h2 class="text-lg font-semibold font-headline m-0">Thẩm định đề cương chi tiết</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 font-medium m-0 mt-0.5">Hồ sơ tiến độ sinh viên</p>
                    </div>
                </div>
                <button type="button" class="w-11 h-11 lg:w-9 lg:h-9 rounded-lg hover:bg-slate-200 dark:hover:bg-slate-700 transition-colors flex items-center justify-center border-none bg-transparent cursor-pointer" data-bs-dismiss="modal" aria-label="Đóng hộp thoại thẩm định đề cương">
                    <span class="material-symbols-outlined text-slate-500" aria-hidden="true">close</span>
                </button>
            </div>

            <div class="p-6 space-y-5">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="p-4 bg-slate-50 dark:bg-slate-800/50 rounded-xl border border-slate-200 dark:border-slate-800">
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400 block mb-1">Sinh viên thực hiện</span>
                        <p class="text-sm font-semibold text-slate-900 dark:text-white mb-0" id="modal_student_name"></p>
                    </div>
                    <div class="p-4 bg-slate-50 dark:bg-slate-800/50 rounded-xl border border-slate-200 dark:border-slate-800">
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400 block mb-1">Tên đề tài</span>
                        <p class="text-xs font-semibold text-slate-900 dark:text-white line-clamp-2 leading-relaxed mb-0" id="modal_topic_title"></p>
                    </div>
                </div>

                <div class="bg-blue-50 dark:bg-blue-950/40 p-4 rounded-xl border border-blue-200 dark:border-blue-800 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-white dark:bg-slate-800 rounded-lg border border-blue-200 dark:border-blue-800 flex items-center justify-center text-blue-700 dark:text-blue-400">
                            <span class="material-symbols-outlined text-xl" aria-hidden="true">picture_as_pdf</span>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-slate-900 dark:text-white block">Tài liệu đề cương chi tiết (.PDF)</span>
                            <span class="text-xs text-slate-500 dark:text-slate-400">Bản nộp chính thức của sinh viên</span>
                        </div>
                    </div>
                    <a href="" id="modal_outline_link" target="_blank" class="flex items-center gap-1.5 px-3.5 py-2 bg-white dark:bg-slate-800 border border-blue-200 dark:border-blue-800 text-blue-700 dark:text-blue-400 text-xs font-semibold rounded-lg hover:bg-blue-700 hover:text-white transition-colors duration-150 shadow-sm no-underline">
                        <span class="material-symbols-outlined text-base" aria-hidden="true">visibility</span>
                        <span>Mở tài liệu</span>
                    </a>
                </div>

                <div id="modal_pending_integrity_banner" class="hidden p-4 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-xs text-amber-800 dark:text-amber-200 leading-relaxed">
                    <span class="font-semibold block mb-1">Đề cương đang chờ kiểm tra liêm chính</span>
                    Quét tương đồng tự động chưa hoàn tất hoặc không khả dụng. Giảng viên vui lòng mở tệp đề cương để rà soát và xác nhận liêm chính thủ công trước khi phê duyệt bắt đầu đề tài.
                </div>

                <div>
                    <label for="outline_rejection_reason" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                        Ghi chú xác nhận / Nhận xét góp ý (Nếu trả lại):
                    </label>
                    <textarea id="outline_rejection_reason" name="rejection_reason" rows="3" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg p-3.5 text-xs text-slate-800 dark:text-slate-200 outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 leading-relaxed transition-colors duration-150" placeholder="Ghi chú xác nhận liêm chính hoặc nội dung cần sinh viên bổ sung trước khi phê duyệt..."></textarea>
                </div>
            </div>

            <div class="border-t border-slate-200 dark:border-slate-800 px-6 py-4 bg-slate-50 dark:bg-slate-800/40 flex gap-2.5">
                <button type="submit" name="outline_action" value="reject" class="flex-1 py-2.5 bg-white dark:bg-slate-800 text-rose-600 dark:text-rose-400 font-semibold text-xs rounded-lg border border-rose-200 dark:border-rose-800 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition-colors duration-150 flex items-center justify-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-sm" aria-hidden="true">keyboard_return</span>
                    <span>Yêu cầu sửa đổi</span>
                </button>
                <button type="submit" id="btn_clear_integrity" name="clear_outline_integrity" value="1" class="hidden flex-[2] py-2.5 bg-amber-600 hover:bg-amber-700 text-white font-semibold text-xs rounded-lg shadow-sm transition-colors duration-150 flex items-center justify-center gap-1.5 border-none cursor-pointer">
                    <span class="material-symbols-outlined text-sm" aria-hidden="true">verified_user</span>
                    <span>Xác nhận liêm chính thủ công</span>
                </button>
                <button type="submit" id="btn_approve_outline" name="outline_action" value="approve" class="flex-[2] py-2.5 bg-blue-700 hover:bg-blue-600 text-white font-semibold text-xs rounded-lg shadow-sm transition-colors duration-150 flex items-center justify-center gap-1.5 border-none cursor-pointer">
                    <span class="material-symbols-outlined text-sm" aria-hidden="true">verified</span>
                    <span>Phê duyệt đề cương</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL DUYỆT SẢN PHẨM CUỐI KỲ -->
<div class="modal fade" id="finalProductModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <form method="POST" class="modal-content rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden bg-white dark:bg-slate-900 text-slate-900 dark:text-white">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <input type="hidden" name="reg_id" id="modal_final_reg_id">

            <div class="border-b border-slate-800 px-6 py-5 bg-slate-900 text-white flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-white/10 flex items-center justify-center border border-white/10">
                        <span class="material-symbols-outlined text-xl" aria-hidden="true">verified_user</span>
                    </div>
                    <div>
                        <h2 class="text-lg font-semibold font-headline m-0">Thẩm định sản phẩm đồ án cuối kỳ</h2>
                        <p class="text-xs text-slate-400 font-medium m-0 mt-0.5">Ký duyệt đồ án tốt nghiệp</p>
                    </div>
                </div>
                <button type="button" class="w-11 h-11 lg:w-9 lg:h-9 rounded-lg hover:bg-white/10 transition-colors flex items-center justify-center border-none bg-transparent cursor-pointer" data-bs-dismiss="modal" aria-label="Đóng hộp thoại thẩm định sản phẩm">
                    <span class="material-symbols-outlined text-slate-400" aria-hidden="true">close</span>
                </button>
            </div>

            <div class="p-6 space-y-5">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="p-4 bg-slate-50 dark:bg-slate-800/50 rounded-xl border border-slate-200 dark:border-slate-800">
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400 block mb-1">Sinh viên thực hiện</span>
                        <p class="text-sm font-semibold text-slate-900 dark:text-white mb-0" id="modal_final_student_name"></p>
                    </div>
                    <div class="p-4 bg-slate-50 dark:bg-slate-800/50 rounded-xl border border-slate-200 dark:border-slate-800">
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400 block mb-1">Tỷ lệ tương đồng mã nguồn</span>
                        <p class="text-xl font-semibold text-blue-700 dark:text-blue-400 tabular-nums mb-0" id="modal_final_plag_score"></p>
                    </div>
                </div>

                <div class="bg-blue-50 dark:bg-blue-950/40 p-4 rounded-xl border border-blue-200 dark:border-blue-800 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-white dark:bg-slate-800 rounded-lg border border-blue-200 dark:border-blue-800 flex items-center justify-center text-blue-700 dark:text-blue-400">
                            <span class="material-symbols-outlined text-xl" aria-hidden="true">folder_zip</span>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-slate-900 dark:text-white block">Mã nguồn sản phẩm (.ZIP)</span>
                            <span id="modal_final_file_name" class="text-xs text-slate-500 dark:text-slate-400 truncate max-w-[260px] block"></span>
                        </div>
                    </div>
                    <a href="" id="modal_final_download_link" class="flex items-center gap-1.5 px-4 py-2 bg-blue-700 hover:bg-blue-600 text-white text-xs font-semibold rounded-lg transition-colors duration-150 shadow-sm no-underline">
                        <span class="material-symbols-outlined text-base" aria-hidden="true">download</span>
                        <span>Tải về kiểm tra</span>
                    </a>
                </div>

                <div>
                    <label for="final_product_rejection_reason" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                        Phản hồi &amp; Yêu cầu hoàn thiện (Nếu có):
                    </label>
                    <textarea id="final_product_rejection_reason" name="rejection_reason" rows="3" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg p-3.5 text-xs text-slate-800 dark:text-slate-200 outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 leading-relaxed transition-colors duration-150" placeholder="Nhập nhận xét về chất lượng sản phẩm hoặc lý do yêu cầu nộp lại..."></textarea>
                </div>
            </div>

            <div class="border-t border-slate-200 dark:border-slate-800 px-6 py-4 bg-slate-50 dark:bg-slate-800/40 flex gap-2.5">
                <button type="submit" name="final_product_action" value="reject" class="flex-1 py-2.5 bg-white dark:bg-slate-800 text-rose-600 dark:text-rose-400 font-semibold text-xs rounded-lg border border-rose-200 dark:border-rose-800 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition-colors duration-150 flex items-center justify-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-sm" aria-hidden="true">restart_alt</span>
                    <span>Yêu cầu nộp lại</span>
                </button>
                <button type="submit" name="final_product_action" value="approve" class="flex-[2] py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs rounded-lg shadow-sm transition-colors duration-150 flex items-center justify-center gap-1.5 border-none cursor-pointer">
                    <span class="material-symbols-outlined text-sm" aria-hidden="true">offline_pin</span>
                    <span>Phê duyệt sản phẩm</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL ĐÌNH CHỈ THỰC TẬP (KỶ LUẬT) -->
<div class="modal fade" id="suspendModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="suspend.php" class="modal-content rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden bg-white dark:bg-slate-900 text-slate-900 dark:text-white">
            <?= CsrfManager::getFieldHtml() ?>
            <input type="hidden" name="student_id" id="modal_suspend_student_id">

            <div class="border-b border-rose-800 px-6 py-5 bg-rose-700 text-white flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-white/15 flex items-center justify-center">
                        <span class="material-symbols-outlined text-xl" aria-hidden="true">gavel</span>
                    </div>
                    <div>
                        <h2 class="text-lg font-semibold font-headline m-0">Đình chỉ thực tập</h2>
                        <p class="text-xs text-white/80 font-medium m-0 mt-0.5">Quyết định kỷ luật học vụ</p>
                    </div>
                </div>
                <button type="button" class="w-11 h-11 lg:w-9 lg:h-9 rounded-lg hover:bg-white/10 transition-colors flex items-center justify-center border-none bg-transparent cursor-pointer" data-bs-dismiss="modal" aria-label="Đóng hộp thoại đình chỉ thực tập">
                    <span class="material-symbols-outlined text-white" aria-hidden="true">close</span>
                </button>
            </div>

            <div class="p-6 space-y-5">
                <div class="bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 p-4 rounded-xl flex gap-3">
                    <span class="material-symbols-outlined text-rose-600 text-xl shrink-0" aria-hidden="true">warning</span>
                    <div class="text-xs text-rose-800 dark:text-rose-300 leading-relaxed">
                        <strong class="font-semibold block mb-1">Cảnh báo nghiêm trọng:</strong>
                        Hành động này sẽ đình chỉ kỳ thực tập hiện tại của <strong id="modal_suspend_student_name"></strong>. 
                        Hệ thống sẽ cập nhật trạng thái kỷ luật học vụ và thông báo cho Ban Chủ nhiệm Khoa.
                    </div>
                </div>

                <div>
                    <label for="suspend_reason_input" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                        Lý do đình chỉ kỷ luật:
                    </label>
                    <textarea id="suspend_reason_input" name="reason" rows="3" required class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg p-3.5 text-xs text-slate-800 dark:text-slate-200 outline-none focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500 leading-relaxed transition-colors duration-150" placeholder="Ví dụ: Sinh viên tự ý nghỉ việc không báo cáo, vi phạm nghiêm trọng nội quy doanh nghiệp..."></textarea>
                </div>
            </div>

            <div class="border-t border-slate-200 dark:border-slate-800 px-6 py-4 bg-slate-50 dark:bg-slate-800/40 flex gap-2.5">
                <button type="button" class="flex-1 py-2.5 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-medium text-xs rounded-lg border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors duration-150 cursor-pointer" data-bs-dismiss="modal">
                    Hủy bỏ
                </button>
                <button type="submit" class="flex-[2] py-2.5 bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs rounded-lg shadow-sm transition-colors duration-150 border-none cursor-pointer">
                    Xác nhận đình chỉ
                </button>
            </div>
        </form>
    </div>
</div>

<script>
const serverPaginated = <?= ($totalPages > 1 || $type_filter !== '' || $status_filter !== '' || $track_filter !== 'all' || $search !== '') ? 'true' : 'false' ?>;
let currentStudentTab = '<?= htmlE($type_filter ? $type_filter : ($track_filter === 'course_project' ? 'course_project' : ($status_filter ? $status_filter : 'all'))) ?>';

function filterStudents(tab, btn) {
    currentStudentTab = tab;

    const url = new URL(window.location.href);
    url.searchParams.delete('page');
    url.searchParams.delete('track');
    if (tab === 'all') {
        url.searchParams.delete('type');
        url.searchParams.delete('status');
    } else if (tab === 'pending') {
        url.searchParams.delete('type');
        url.searchParams.set('status', 'pending');
    } else {
        url.searchParams.set('type', tab);
        url.searchParams.delete('status');
    }

    if (serverPaginated) {
        window.location.href = url.toString();
        return;
    }

    // 1. Cập nhật giao diện tab (Segmented Control)
    document.querySelectorAll('.student-filter-btn').forEach(b => {
        b.className = "student-filter-btn min-h-[44px] lg:min-h-0 text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white bg-transparent py-2 px-3.5 rounded-md transition-colors duration-150 whitespace-nowrap outline-none flex items-center gap-1.5 border-none cursor-pointer";
    });

    if (btn) {
        btn.className = "student-filter-btn min-h-[44px] lg:min-h-0 text-xs font-semibold text-blue-700 dark:text-blue-400 bg-white dark:bg-slate-900 px-3.5 py-2 rounded-md shadow-sm transition-colors duration-150 whitespace-nowrap outline-none flex items-center gap-1.5 border-none cursor-pointer";
    }

    // 2. Lọc danh sách thẻ sinh viên theo tab & từ khóa tìm kiếm (0ms không reload khi ở 1 trang)
    applyStudentFilters();

    // 3. Cập nhật URL trình duyệt (history.pushState) KHÔNG RELOAD trang
    window.history.pushState({}, '', url.toString());

    // Cập nhật link Export CSV nếu có
    const exportBtn = document.getElementById('exportCsvBtn');
    if (exportBtn) {
        let exportUrl = '?export_csv=1';
        if (tab === 'pending') exportUrl += '&status=pending';
        else if (tab !== 'all') exportUrl += '&type=' + encodeURIComponent(tab);
        const searchInput = document.getElementById('studentSearchInput');
        if (searchInput && searchInput.value.trim()) {
            exportUrl += '&search=' + encodeURIComponent(searchInput.value.trim());
        }
        exportBtn.href = exportUrl;
    }
}

function applyStudentFilters() {
    const searchVal = (document.getElementById('studentSearchInput')?.value || '').toLowerCase().trim();
    const cards = document.querySelectorAll('.student-card');
    let visibleCount = 0;

    cards.forEach(card => {
        const type = card.dataset.type;
        const isPending = card.dataset.pending === '1';
        const searchContent = (card.dataset.search || '').toLowerCase();

        let matchTab = false;
        if (currentStudentTab === 'all') {
            matchTab = true;
        } else if (currentStudentTab === 'pending') {
            matchTab = isPending;
        } else {
            matchTab = (type === currentStudentTab);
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

    const noResults = document.getElementById('noStudentResults');
    if (noResults) {
        if (visibleCount === 0) {
            noResults.classList.remove('hidden');
            noResults.style.display = '';
        } else {
            noResults.classList.add('hidden');
            noResults.style.display = 'none';
        }
    }
}

function clearAllFilters() {
    const searchInput = document.getElementById('studentSearchInput');
    if (searchInput) searchInput.value = '';
    const allBtn = document.querySelector('.student-filter-btn');
    if (allBtn) filterStudents('all', allBtn);
}

document.addEventListener('DOMContentLoaded', () => {
    if (currentStudentTab !== 'all') {
        applyStudentFilters();
    }
});

function confirmCancel(id) {
    if (confirm('XÁC NHẬN HỦY: Bạn chắc chắn muốn hủy quyết định hướng dẫn sinh viên này? Toàn bộ dữ liệu học thuật sẽ được lưu trữ an toàn.')) {
        document.getElementById('cancel_reg_id').value = id;
        document.getElementById('cancelGuidanceForm').submit();
    }
}

function openOutlineModal(regId, studentName, topicTitle, outlineLink, outlineStatus = 'submitted') {
    document.getElementById('modal_reg_id').value = regId;
    document.getElementById('modal_student_name').textContent = studentName;
    document.getElementById('modal_topic_title').textContent = topicTitle;
    document.getElementById('modal_outline_link').href = outlineLink;

    const isPending = outlineStatus === 'pending';
    const banner = document.getElementById('modal_pending_integrity_banner');
    const clearBtn = document.getElementById('btn_clear_integrity');
    const approveBtn = document.getElementById('btn_approve_outline');
    if (banner) banner.classList.toggle('hidden', !isPending);
    if (clearBtn) clearBtn.classList.toggle('hidden', !isPending);
    if (approveBtn) approveBtn.classList.toggle('hidden', isPending);

    const modalEl = document.getElementById('outlineModal');
    if (modalEl && typeof bootstrap !== 'undefined') {
        const modal = new bootstrap.Modal(modalEl);
        modal.show();
    }
}

function openFinalProductModal(regId, studentName, fileName, downloadLink, plagScore) {
    document.getElementById('modal_final_reg_id').value = regId;
    document.getElementById('modal_final_student_name').textContent = studentName;
    document.getElementById('modal_final_file_name').textContent = fileName;
    document.getElementById('modal_final_download_link').href = downloadLink;
    document.getElementById('modal_final_plag_score').textContent = Number(plagScore).toFixed(1) + '%';
    
    const modalEl = document.getElementById('finalProductModal');
    if (modalEl && typeof bootstrap !== 'undefined') {
        const modal = new bootstrap.Modal(modalEl);
        modal.show();
    }
}

function openSuspendModal(studentId, studentName) {
    document.getElementById('modal_suspend_student_id').value = studentId;
    document.getElementById('modal_suspend_student_name').textContent = studentName;
    
    const modalEl = document.getElementById('suspendModal');
    if (modalEl && typeof bootstrap !== 'undefined') {
        const modal = new bootstrap.Modal(modalEl);
        modal.show();
    }
}
</script>

<style>
.no-scrollbar::-webkit-scrollbar { display: none; }
.no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>
