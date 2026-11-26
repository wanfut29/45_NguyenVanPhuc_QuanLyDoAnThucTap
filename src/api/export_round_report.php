<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/ExcelService.php';

use SmartThesis\Modules\Defense\Domain\DefenseSchedulingPolicy;

if (!\SmartThesis\Modules\Identity\Presentation\IdentityBridge::verifyActiveSession()) {
    http_response_code(401);
    die('Unauthorized');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    die('Method Not Allowed');
}

if (!hasRole(['admin', 'secretary', 'dean'])) {
    http_response_code(403);
    die('Forbidden');
}

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) {
    http_response_code(400);
    die('Missing or invalid ID');
}
$id = (int)$id;

$round = fetchOne("SELECT * FROM registration_rounds WHERE id = ?", [$id]);
if (!$round) {
    http_response_code(404);
    die('Round not found');
}

$deptWhereSql = '1=1';
$deptParams = [];
if (currentRole() === 'dean') {
    $deanRow = fetchOne("SELECT department FROM users WHERE id = ? LIMIT 1", [(int)currentUser()]);
    if (!$deanRow) {
        http_response_code(403);
        die('Forbidden');
    }
    $allowedDepts = DefenseSchedulingPolicy::allowedDepartmentVariants((string)($deanRow['department'] ?? ''));
    if ($allowedDepts !== null) {
        $deptPh = implode(',', array_fill(0, count($allowedDepts), '?'));
        $deptWhereSql = "LOWER(TRIM(COALESCE(u.department, ''))) IN ({$deptPh})";
        $deptParams = $allowedDepts;
    }
}

// 1. Get Data strictly scoped by round_id and standalone capstone registrations (section_id IS NULL)
$registrations = fetchAll("
    SELECT r.registration_date, u.full_name, u.username as mssv, u.class_name, 
           t.title as topic_title, l.full_name as lecturer_name
    FROM registrations r
    JOIN users u ON r.student_id = u.id
    JOIN users l ON r.lecturer_id = l.id
    JOIN topics t ON r.topic_id = t.id
    WHERE r.round_id = ?
      AND r.section_id IS NULL
      AND r.status != 'cancelled'
      AND {$deptWhereSql}
    ORDER BY r.registration_date DESC
", array_merge([$id], $deptParams));

$missing = fetchAll("
    SELECT u.username as mssv, u.full_name, u.class_name, u.email
    FROM users u
    WHERE u.role = 'student' 
      AND u.thesis_eligible = 1 
      AND u.is_active = 1
      AND u.is_deleted = 0
      AND u.deleted_at IS NULL
      AND u.account_status = 'active'
      AND {$deptWhereSql}
      AND u.id NOT IN (
          SELECT r2.student_id
          FROM registrations r2
          WHERE r2.round_id = ?
            AND r2.section_id IS NULL
            AND r2.status != 'cancelled'
      )
    ORDER BY u.username ASC
", array_merge($deptParams, [$id]));

$excel = new ExcelService("Báo cáo Tổng kết HK{$round['semester']}_{$round['academic_year']}");

// --- SHEET 1: TỔNG HỢP ---
$h1 = ['Thông số', 'Giá trị'];
$r1 = [
    ['Đợt đăng ký', "Học kỳ {$round['semester']} - Năm học {$round['academic_year']}"],
    ['Thời gian bắt đầu', $round['start_date']],
    ['Thời gian kết thúc', $round['end_date']],
    ['Tổng số sinh viên đã đăng ký', count($registrations)],
    ['Số sinh viên đủ ĐK nhưng chưa đăng ký', count($missing)],
    ['Chỉ tiêu thiết lập', $round['quotas'] ?: 'Không giới hạn'],
    ['Ngày xuất báo cáo', date('d/m/Y H:i:s')]
];
$excel->addSheet('Tổng hợp', $h1, $r1, [30, 50]);

// --- SHEET 2: DANH SÁCH ĐÃ ĐĂNG KÝ ---
$h2 = ['STT', 'Ngày đăng ký', 'MSSV', 'Họ và Tên', 'Lớp', 'Đề tài', 'Giảng viên hướng dẫn'];
$w2 = [5, 20, 15, 30, 15, 50, 30];
$r2 = []; $stt = 1;
foreach ($registrations as $reg) {
    $r2[] = [
        $stt++,
        date('d/m/Y H:i', strtotime($reg['registration_date'])),
        $reg['mssv'],
        $reg['full_name'],
        $reg['class_name'],
        $reg['topic_title'],
        $reg['lecturer_name']
    ];
}
$excel->addSheet('Đã đăng ký', $h2, $r2, $w2);

// --- SHEET 3: CHƯA ĐĂNG KÝ ---
$h3 = ['STT', 'MSSV', 'Họ và Tên', 'Lớp', 'Email'];
$w3 = [5, 15, 30, 15, 35];
$r3 = []; $stt = 1;
foreach ($missing as $m) {
    $r3[] = [$stt++, $m['mssv'], $m['full_name'], $m['class_name'], $m['email']];
}
$excel->addSheet('Chưa đăng ký', $h3, $r3, $w3);

$filename = "BaoCao_DotDangKy_HK{$round['semester']}_{$round['academic_year']}_" . date('Ymd');
$excel->download($filename);
