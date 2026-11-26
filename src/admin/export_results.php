<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/ExcelService.php';

use SmartThesis\Modules\Defense\Domain\DefenseSchedulingPolicy;

checkRoles(['dean', 'secretary', 'admin', 'it_admin']);

$deptWhereSql = '';
$deptParams = [];
if (currentRole() === 'dean') {
    $deanRow = fetchOne("SELECT department FROM users WHERE id = ? LIMIT 1", [(int)currentUser()]);
    if (!$deanRow) {
        http_response_code(403);
        exit('Forbidden');
    }
    $allowedDepts = DefenseSchedulingPolicy::allowedDepartmentVariants((string)($deanRow['department'] ?? ''));
    if ($allowedDepts !== null) {
        $deptPh = implode(',', array_fill(0, count($allowedDepts), '?'));
        $deptWhereSql = " AND LOWER(TRIM(COALESCE(u.department, ''))) IN ({$deptPh})";
        $deptParams = $allowedDepts;
    }
}

$type = $_GET['type'] ?? 'results';
$track = in_array($_GET['track'] ?? 'all', ['all', 'capstone', 'course_project'], true)
    ? (string)$_GET['track']
    : 'all';

$trackWhere = "WHERE r.status != 'cancelled'";
if ($track === 'capstone') {
    $trackWhere = "WHERE r.status != 'cancelled' AND t.type IN ('thesis', 'internship') AND r.section_id IS NULL";
} elseif ($track === 'course_project') {
    $trackWhere = "WHERE r.status != 'cancelled' AND (t.type = 'course_project' OR r.section_id IS NOT NULL)";
}

if ($type === 'integrity') {
    $integrityScope = $trackWhere . ($track === 'all' ? ' AND r.section_id IS NULL' : '') . $deptWhereSql;
    $data = fetchAll("
        SELECT
            u.username        AS mssv,
            u.full_name       AS ho_ten,
            u.class_name      AS lop,
            t.title           AS de_tai,
            l.full_name       AS gvhd,
            r.plagiarism_score   AS dao_van,
            r.plagiarism_status  AS dao_van_status,
            r.plagiarism_report  AS bao_cao_ai
        FROM registrations r
        JOIN users u ON r.student_id = u.id
        JOIN topics t ON r.topic_id = t.id
        JOIN users l ON r.lecturer_id = l.id
        {$integrityScope}
          AND r.outline_file IS NOT NULL
          AND r.outline_file != ''
        ORDER BY r.plagiarism_score DESC
    ", $deptParams);

    $headers = ['STT', 'MSSV', 'Họ tên', 'Lớp', 'Đề tài', 'Giảng viên HD', '% Đạo văn', 'Trạng thái', 'Phân tích AI'];
    $widths = [5, 15, 25, 12, 40, 25, 15, 15, 60];
    $rows = [];
    $stt = 1;
    foreach ($data as $r) {
        $rows[] = [
            $stt++,
            $r['mssv'],
            $r['ho_ten'],
            $r['lop'],
            $r['de_tai'],
            $r['gvhd'],
            $r['dao_van'] !== null ? $r['dao_van'] . '%' : 'N/A',
            $r['dao_van_status'] === 'passed' ? 'SAFE' : ($r['dao_van_status'] === 'failed' ? 'ALERT' : 'PENDING'),
            $r['bao_cao_ai'] ?? 'Không có dữ liệu'
        ];
    }

    $excel = new ExcelService('Nhật ký Kiểm định Đạo văn');
    $excel->addSheet('Integrity Audit Log', $headers, $rows, $widths);
    $excel->download('Integrity_Audit_Log_' . date('d-m-Y_His'));
    exit;
}

// ── 1. Lấy dữ liệu tổng hợp ─────────────────────────────────────────────────
$data = fetchAll("
    SELECT
        u.username        AS mssv,
        u.full_name       AS ho_ten,
        u.class_name      AS lop,
        u.gpa             AS gpa_sv,
        u.credits_accumulated AS tin_chi,
        t.title           AS de_tai,
        t.type            AS loai,
        l.full_name       AS gvhd,
        g.pre_defense_score  AS diem_tien_bv,
        g.supervisor_score   AS diem_hd,
        g.examiner_score     AS diem_pb,
        g.council_score      AS diem_hdong,
        g.group_base_score   AS diem_nen_nhom,
        g.individual_adjustment AS dieu_chinh_cn,
        g.grading_mode       AS che_do_cham,
        g.final_score        AS diem_cuoi,
        g.council_remark     AS nhan_xet,
        c.course_code        AS ma_hp,
        cs.section_code      AS ma_lhp,
        pg.group_code        AS ma_nhom,
        r.plagiarism_score   AS dao_van,
        r.plagiarism_status  AS dao_van_status,
        r.status             AS trang_thai_dk,
        r.grading_status     AS grading_status,
        r.section_id         AS section_id,
        r.start_date         AS ngay_bat_dau
    FROM registrations r
    JOIN users u ON r.student_id = u.id
    JOIN topics t ON r.topic_id = t.id
    JOIN users l ON r.lecturer_id = l.id
    LEFT JOIN course_sections cs ON r.section_id = cs.id
    LEFT JOIN courses c ON cs.course_id = c.id
    LEFT JOIN project_groups pg ON r.group_id = pg.id
    LEFT JOIN grades g ON r.id = g.registration_id
    {$trackWhere}{$deptWhereSql}
    ORDER BY t.type ASC, c.course_code ASC, cs.section_code ASC, u.class_name ASC, u.username ASC
", $deptParams);

// ── 2. Phân luồng: Khóa luận, Thực tập & Đồ án Học phần ────────────────────
$thesis         = array_filter($data, fn($r) => $r['loai'] === 'thesis' && empty($r['section_id']));
$intern         = array_filter($data, fn($r) => $r['loai'] === 'internship' && empty($r['section_id']));
$courseProjects = array_filter($data, fn($r) => $r['loai'] === 'course_project' || !empty($r['section_id']));

// ── 3. Hàm tính xếp loại theo thang 10 ──────────────────────────────────────
$getGrade = function(?float $score): string {
    if ($score === null) return 'Chưa có';
    if ($score >= 9.0) return 'Xuất sắc';
    if ($score >= 8.0) return 'Giỏi';
    if ($score >= 7.0) return 'Khá';
    if ($score >= 5.0) return 'Trung bình';
    return 'Không đạt';
};

// ── 4. Chuẩn bị dữ liệu Sheet 1: Khóa luận ──────────────────────────────────
$headers_kl = [
    'STT', 'MSSV', 'Họ và Tên', 'Lớp', 'GPA',
    'Tên Đề tài', 'Giảng viên HD',
    'Điểm Tiền BV', 'Điểm HD', 'Điểm Phản biện', 'Điểm HĐ', 'Điểm Cuối',
    'Xếp loại', 'Nhận xét HĐ', '% Đạo văn', 'KQ Đạo văn', 'Kết quả'
];
$widths_kl = [5, 16, 28, 12, 8, 45, 30, 14, 10, 16, 10, 12, 14, 30, 14, 14, 14];

$rows_kl = [];
$stt = 1;
foreach ($thesis as $r) {
    // Publish only the persisted academic result after server-side finalization.
    // Partial assessor scores must never be averaged into an official result here.
    $final = $r['grading_status'] === 'finalized' && $r['diem_cuoi'] !== null
        ? (float)$r['diem_cuoi'] : null;

    $ket_qua = $final !== null ? ($final >= 5.0 ? 'ĐẠT' : 'KHÔNG ĐẠT') : 'Chưa chốt điểm';

    $rows_kl[] = [
        $stt++,
        $r['mssv'],
        $r['ho_ten'],
        $r['lop'] ?? 'N/A',
        number_format((float)($r['gpa_sv'] ?? 0), 2),
        $r['de_tai'],
        $r['gvhd'],
        $r['diem_tien_bv'] ?? '-',
        $r['diem_hd']    ?? '-',
        $r['diem_pb']    ?? '-',
        $r['diem_hdong'] ?? '-',
        $final !== null ? number_format($final, 2) : '-',
        $final !== null ? $getGrade($final) : '-',
        $r['nhan_xet'] ?? '-',
        $r['dao_van'] !== null ? number_format((float)$r['dao_van'], 1) . '%' : 'Chưa kiểm tra',
        $r['dao_van_status'] === 'passed' ? 'Hợp lệ' : ($r['dao_van_status'] === 'failed' ? 'Cảnh báo' : '-'),
        $ket_qua,
    ];
}

// ── 5. Sheet 2: Thực tập ─────────────────────────────────────────────────────
$headers_tt = [
    'STT', 'MSSV', 'Họ và Tên', 'Lớp', 'GPA',
    'Tên Đề tài / Nơi Thực tập', 'Giảng viên HD',
    'Điểm Tiền BV', 'Điểm GT (HD)', 'Điểm PB', 'Điểm HĐ', 'Điểm Cuối',
    'Xếp loại', 'Nhận xét HĐ', 'Kết quả'
];
$widths_tt = [5, 16, 28, 12, 8, 48, 30, 14, 14, 14, 10, 12, 14, 30, 14];

$rows_tt = [];
$stt = 1;
foreach ($intern as $r) {
    // Publish only the persisted academic result after server-side finalization.
    // Partial assessor scores must never be averaged into an official result here.
    $final = $r['grading_status'] === 'finalized' && $r['diem_cuoi'] !== null
        ? (float)$r['diem_cuoi'] : null;

    $ket_qua = $final !== null ? ($final >= 5.0 ? 'ĐẠT' : 'KHÔNG ĐẠT') : 'Chưa chốt điểm';

    $rows_tt[] = [
        $stt++,
        $r['mssv'],
        $r['ho_ten'],
        $r['lop'] ?? 'N/A',
        number_format((float)($r['gpa_sv'] ?? 0), 2),
        $r['de_tai'],
        $r['gvhd'],
        $r['diem_tien_bv'] ?? '-',
        $r['diem_hd']    ?? '-',
        $r['diem_pb']    ?? '-',
        $r['diem_hdong'] ?? '-',
        $final !== null ? number_format($final, 2) : '-',
        $final !== null ? $getGrade($final) : '-',
        $r['nhan_xet'] ?? '-',
        $ket_qua,
    ];
}

// ── 5b. Sheet 3: Đồ án Học phần Tín chỉ ──────────────────────────────────────
$headers_cp = [
    'STT', 'MSSV', 'Họ và Tên', 'Lớp', 'Mã HP', 'Lớp HP', 'Nhóm',
    'Tên Đề tài', 'Giảng viên HD', 'Chế độ chấm', 'Điểm GVHD', 'Điểm Vấn đáp',
    'Điểm Nền Nhóm', 'Điều chỉnh CN', 'Điểm Cuối', 'Xếp loại', 'Nhận xét', 'Kết quả'
];
$widths_cp = [5, 15, 26, 12, 12, 12, 12, 38, 25, 16, 12, 13, 14, 14, 12, 14, 28, 14];

$rows_cp = [];
$stt = 1;
foreach ($courseProjects as $r) {
    // Publish only the persisted academic result after server-side finalization.
    $final = $r['grading_status'] === 'finalized' && $r['diem_cuoi'] !== null
        ? (float)$r['diem_cuoi'] : null;

    $ket_qua = $final !== null ? ($final >= 5.0 ? 'ĐẠT' : 'KHÔNG ĐẠT') : 'Chưa chốt điểm';

    $rows_cp[] = [
        $stt++,
        $r['mssv'],
        $r['ho_ten'],
        $r['lop'] ?? 'N/A',
        $r['ma_hp'] ?? '-',
        $r['ma_lhp'] ?? '-',
        $r['ma_nhom'] ?? 'Cá nhân',
        $r['de_tai'],
        $r['gvhd'],
        $r['che_do_cham'] ?? '-',
        $r['diem_hd'] ?? '-',
        $r['diem_pb'] ?? '-',
        $r['diem_nen_nhom'] ?? '-',
        $r['dieu_chinh_cn'] !== null ? number_format((float)$r['dieu_chinh_cn'], 2) : '-',
        $final !== null ? number_format($final, 2) : '-',
        $final !== null ? $getGrade($final) : '-',
        $r['nhan_xet'] ?? '-',
        $ket_qua,
    ];
}

// ── 6. Sheet 4: Tổng hợp toàn khoa ──────────────────────────────────────────
$headers_th = [
    'STT', 'MSSV', 'Họ và Tên', 'Lớp', 'Loại hình', 'Mã HP', 'Lớp HP', 'Nhóm',
    'Chế độ chấm', 'Điểm Nền Nhóm', 'Điều chỉnh CN', 'Điểm Cuối', 'Xếp loại', 'Kết quả'
];
$widths_th = [5, 15, 26, 12, 22, 12, 12, 12, 16, 14, 14, 12, 15, 14];

$rows_th = [];
$stt = 1;
foreach ($data as $r) {
    $final = $r['grading_status'] === 'finalized' && $r['diem_cuoi'] !== null ? (float)$r['diem_cuoi'] : null;
    $loai  = $r['loai'] === 'thesis'
        ? 'Đồ án tốt nghiệp'
        : ($r['loai'] === 'course_project' ? 'Đồ án học phần' : 'Thực tập tốt nghiệp');
    $rows_th[] = [
        $stt++,
        $r['mssv'],
        $r['ho_ten'],
        $r['lop'] ?? 'N/A',
        $loai,
        $r['ma_hp'] ?? '-',
        $r['ma_lhp'] ?? '-',
        $r['ma_nhom'] ?? '-',
        $r['che_do_cham'] ?? '-',
        $r['diem_nen_nhom'] ?? '-',
        $r['dieu_chinh_cn'] !== null ? number_format((float)$r['dieu_chinh_cn'], 2) : '-',
        $final !== null ? number_format($final, 2) : '-',
        $final !== null ? $getGrade($final) : '-',
        $final !== null ? ($final >= 5.0 ? 'ĐẠT' : 'KHÔNG ĐẠT') : 'Chưa chốt điểm',
    ];
}

// ── 7. Xuất file ─────────────────────────────────────────────────────────────
$excel = new ExcelService('Kết quả Bảo vệ & Đồ án - CTUT');
if ($track === 'all' || $track === 'capstone') {
    $excel->addSheet('Kết quả Khóa luận',  $headers_kl, $rows_kl, $widths_kl);
    $excel->addSheet('Kết quả Thực tập',   $headers_tt, $rows_tt, $widths_tt);
}
if ($track === 'all' || $track === 'course_project') {
    $excel->addSheet('Kết quả Đồ án Học phần', $headers_cp, $rows_cp, $widths_cp);
}
$excel->addSheet('Tổng hợp Toàn khoa', $headers_th, $rows_th, $widths_th);

$filename = ($track === 'course_project' ? 'KetQua_DoAnHocPhan_' : 'KetQua_BaoVe_KhoaLuan_') . date('d-m-Y_His');
$excel->download($filename);
