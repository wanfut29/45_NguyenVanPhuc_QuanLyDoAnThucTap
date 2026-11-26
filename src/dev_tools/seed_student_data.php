<?php
require_once 'config/db.php';

$student_code = 'KTPM2300001';

try {
    // 1. Lấy ID sinh viên
    $student = fetchOne("SELECT id FROM users WHERE username = ?", [$student_code]);
    if (!$student) {
        die("Không tìm thấy sinh viên có mã $student_code");
    }
    $sid = $student['id'];

    // 2. Tạo Giảng viên hướng dẫn (nếu chưa có)
    $lecturer = fetchOne("SELECT id FROM users WHERE role = 'lecturer' LIMIT 1");
    $lid = $lecturer['id'] ?? 1;

    // 3. Tạo Đề tài mẫu (Thesis)
    execute("INSERT INTO topics (title, description, lecturer_id, type, status) 
             VALUES ('Hệ thống phân tích mã nguồn và phát hiện đạo văn sử dụng AI', 
                     'Đề tài nghiên cứu chuyên sâu về AST và Winnowing algorithm', ?, 'thesis', 'approved')", [$lid]);
    $topic_id = lastId();

    // 4. Tạo Đăng ký Đề tài (Status: approved)
    execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, status) 
             VALUES (?, ?, ?, 'approved')", [$sid, $topic_id, $lid]);
    $reg_id = lastId();

    // 5. Thêm 4 Milestone (Trạm tiến độ)
    $phases = [
        ['phase_name' => 'Bảo vệ Đề cương', 'order' => 1, 'status' => 'approved', 'deadline' => date('Y-m-d', strtotime('+7 days'))],
        ['phase_name' => 'Báo cáo Tiến độ', 'order' => 2, 'status' => 'pending', 'deadline' => date('Y-m-d', strtotime('+14 days'))],
        ['phase_name' => 'Source Code', 'order' => 3, 'status' => 'pending', 'deadline' => date('Y-m-d', strtotime('+30 days'))],
        ['phase_name' => 'Bản hoàn chỉnh', 'order' => 4, 'status' => 'pending', 'deadline' => date('Y-m-d', strtotime('+45 days'))]
    ];

    foreach ($phases as $p) {
        execute("INSERT INTO thesis_milestones (student_id, reg_id, phase_name, phase_order, deadline_date, status) 
                 VALUES (?, ?, ?, ?, ?, ?)", 
                 [$sid, $reg_id, $p['phase_name'], $p['order'], $p['deadline'], $p['status']]);
    }

    // 6. Thêm thông báo mẫu
    execute("INSERT INTO notifications (user_id, title, message, type, is_read) 
             VALUES (?, 'Hồ sơ đã được duyệt', 'Chúc mừng! Đề tài nghiên cứu của bạn đã được Giảng viên phê duyệt.', 'success', 0)", [$sid]);
    execute("INSERT INTO notifications (user_id, title, message, type, is_read) 
             VALUES (?, 'Lưu ý Milestone 2', 'Bạn chỉ còn 14 ngày để hoàn thành Báo cáo Tiến độ của đồ án.', 'warning', 0)", [$sid]);

    echo "<h3>Dữ liệu cho sinh viên $student_code đã được cập nhật thành công!</h3>";
    echo "<ul>
            <li>Đã gán đề tài: 'Hệ thống phân tích mã nguồn...'</li>
            <li>Đã khởi tạo 4 trạm Milestone.</li>
            <li>Đã thêm 2 thông báo mới.</li>
          </ul>";
    echo "<a href='student/dashboard.php'>Truy cập Dashboard để xem kết quả</a>";

} catch (Exception $e) {
    echo "Lỗi: " . $e->getMessage();
}
