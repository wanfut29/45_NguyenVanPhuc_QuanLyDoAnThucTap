<?php
/**
 * admin/export_topics.php
 * Xuất danh sách đề tài ra file Excel (.xlsx)
 */

require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/ExcelService.php';

// Bảo mật: Chỉ quản trị viên và lãnh đạo được xuất file
checkRoles(['dean', 'secretary', 'admin', 'it_admin']);

// 1. Nhận tham số lọc từ URL (nếu có)
$search  = trim($_GET['q'] ?? '');
$type    = $_GET['type'] ?? '';
$status  = $_GET['status'] ?? '';
$source  = $_GET['source'] ?? '';

// 2. Xây dựng câu truy vấn SQL
$where = ["t.deleted_at IS NULL"];
$params = [];

if ($search) {
    $where[] = "(t.title LIKE ? OR u.full_name LIKE ?)";
    array_push($params, "%$search%", "%$search%");
}
if ($type)   { $where[] = "t.type = ?";   $params[] = $type; }
if ($status) { $where[] = "t.status = ?"; $params[] = $status; }
if ($source) { $where[] = "t.source = ?"; $params[] = $source; }

$sql_where = "WHERE " . implode(' AND ', $where);

// Lấy danh sách đề tài kèm tên giảng viên
$topics = fetchAll("
    SELECT t.*, u.full_name as lecturer_name 
    FROM topics t 
    JOIN users u ON t.lecturer_id = u.id 
    $sql_where 
    ORDER BY t.created_at DESC
", $params);

// 3. Chuẩn bị dữ liệu cho ExcelService
$headers = [
    'STT', 
    'Mã Đề tài', 
    'Tiêu đề Đề tài', 
    'Mô tả',
    'Giảng viên Hướng dẫn', 
    'Loại hình', 
    'Số SV Tối đa', 
    'Đăng ký',
    'Duyệt',
    'Lý do từ chối',
    'Nguồn', 
    'Ngày tạo'
];

// Độ rộng cột (ước tính)
$widths = [5, 12, 40, 40, 25, 15, 12, 12, 12, 25, 12, 18];

$rows = [];
$stt = 1;
foreach ($topics as $t) {
    $approval_map = [
        'pending'  => 'Chờ duyệt',
        'approved' => 'Đã duyệt',
        'rejected' => 'Từ chối'
    ];
    $rows[] = [
        $stt++,
        'DT-' . str_pad($t['id'], 4, '0', STR_PAD_LEFT),
        $t['title'],
        $t['description'],
        $t['lecturer_name'],
        $t['type'] === 'thesis' ? 'Khóa luận' : 'Thực tập',
        $t['max_slots'],
        $t['status'] === 'open' ? 'Đang mở' : 'Đã đóng',
        $approval_map[$t['approval_status']] ?? $t['approval_status'],
        $t['rejection_reason'] ?? '-',
        $t['source'] === 'lecturer' ? 'Giảng viên' : 'Sinh viên',
        date('d/m/Y H:i', strtotime($t['created_at']))
    ];
}

// 4. Tạo file và tải về
$excel = new ExcelService('Danh sách Đề tài - CTUT');
$excel->addSheet('Danh sách Đề tài', $headers, $rows, $widths);

$filename = 'DanhSachDetai_' . date('d-m-Y_His');
$excel->download($filename);
exit;
