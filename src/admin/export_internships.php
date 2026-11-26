<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../services/ExcelService.php';

checkRoles(['dean', 'secretary', 'admin']);

try {
    // Fetch detailed internship data for export
    $data = fetchAll("
        SELECT 
            u.username as student_code,
            u.full_name as student_name,
            e.name as enterprise_name,
            t.title as topic_title,
            ta.co_mentor_name as mentor,
            (SELECT COUNT(*) FROM enterprise_weekly_reports wr WHERE wr.internship_id = i.id) as report_count,
            i.status,
            (SELECT MAX(created_at) FROM enterprise_weekly_reports wr WHERE wr.internship_id = i.id) as last_report
        FROM enterprise_internships i
        JOIN users u ON i.student_id = u.id
        JOIN enterprises e ON i.enterprise_id = e.id
        LEFT JOIN enterprise_topics t ON i.topic_id = t.id
        LEFT JOIN topic_applications ta ON i.application_id = ta.id AND ta.status = 'accepted'
        ORDER BY i.created_at DESC
    ");

    $statusLabels = [
        'approved'  => 'Đã duyệt (Chờ bắt đầu)',
        'ongoing'   => 'Đang thực tập',
        'completed' => 'Hoàn thành',
        'suspended' => 'Bị đình chỉ',
        'revoked'   => 'Đã thu hồi',
    ];

    $rows = [];
    foreach ($data as $row) {
        $last_sub = $row['last_report'] ? strtotime($row['last_report']) : null;
        $statusVal = (string)($row['status'] ?? 'ongoing');
        if ($statusVal === 'completed') {
            $compliance = 'Đã hoàn thành';
        } elseif ($statusVal === 'approved') {
            $compliance = 'Chờ tiếp nhận / bắt đầu';
        } elseif ($statusVal === 'suspended') {
            $compliance = 'Đã đình chỉ';
        } elseif ($statusVal === 'revoked') {
            $compliance = 'Đã thu hồi / Chuyển đơn vị';
        } else {
            $compliance = 'Đúng hạn';
            if (!$last_sub || (time() - $last_sub) > (10 * 24 * 60 * 60)) {
                $compliance = 'Mất kết nối (CRITICAL)';
            } elseif ((time() - $last_sub) > (7 * 24 * 60 * 60)) {
                $compliance = 'Chậm báo cáo (WARNING)';
            }
        }

        $rows[] = [
            $row['student_code'],
            $row['student_name'],
            $row['enterprise_name'],
            $row['topic_title'] ?? 'Chưa gắn đề tài',
            $row['mentor'] ?? 'Chưa phân công',
            $row['report_count'] . '/12',
            $compliance,
            $statusLabels[$statusVal] ?? $statusVal,
            $row['last_report'] ? date('d/m/Y H:i', strtotime($row['last_report'])) : 'Chưa có'
        ];
    }

    $headers = [
        'MSSV', 
        'Họ tên Sinh viên', 
        'Doanh nghiệp tiếp nhận', 
        'Đề tài thực tập', 
        'Cán bộ hướng dẫn (Mentor)', 
        'Số báo cáo tuần', 
        'Tình trạng tuân thủ', 
        'Trạng thái',
        'Ngày báo cáo cuối'
    ];

    $widths = [15, 25, 30, 40, 25, 15, 25, 15, 20];

    $excel = new ExcelService("Bao_cao_Thuc_tap_B2B_" . date('Ymd'));
    $excel->addSheet("Danh sách thực tập", $headers, $rows, $widths);
    $excel->download("Bao_cao_Thuc_tap_B2B_" . date('d_m_Y'));

} catch (Throwable $e) {
    error_log("[Export Internships Error] " . $e->getMessage());
    if (file_exists(__DIR__ . '/../includes/error_page.php')) {
        require_once __DIR__ . '/../includes/error_page.php';
        render_error_page(500, 'Lỗi xuất báo cáo thực tập', 'Không thể tạo tệp báo cáo thực tập. Vui lòng thử lại sau.', 'internship_monitor.php');
    }
    http_response_code(500);
    exit("Lỗi xuất báo cáo: Không thể tạo tệp báo cáo thực tập. Vui lòng thử lại sau.");
}
