<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once '../config/db.php';

require_once __DIR__ . '/../config/destructive_guard.php';
require_destructive_db_guard();


// Đảm bảo không ai có thể chạy bừa bãi (tùy chọn bảo mật)
// if ($_SERVER['REMOTE_ADDR'] !== '127.0.0.1') die('Access Denied');

// Mật khẩu mặc định: 123456
$password = password_hash('123456', PASSWORD_DEFAULT);

// 1. Tạo Users
$students = [
    ['test_step1', 'Sinh Viên Bước 1 (Khởi tạo)'],
    ['test_step2', 'Sinh Viên Bước 2 (Chờ duyệt)'],
    ['test_step3a', 'Sinh Viên Bước 3A (Thực tập)'],
    ['test_step3b', 'Sinh Viên Bước 3B (Đồ án)'],
    ['test_step4', 'Sinh Viên Bước 4 (Hoàn tất)'],
    ['test_step5', 'Sinh Viên Bước 5 (Có điểm)']
];

echo "<h3>Bắt đầu khởi tạo dữ liệu mẫu...</h3>";

foreach ($students as $s) {
    // Xóa dữ liệu cũ nếu có để tránh trùng lặp
    $old_user = fetchOne("SELECT id FROM users WHERE username=?", [$s[0]]);
    if ($old_user) {
        execute("DELETE FROM grades WHERE registration_id IN (SELECT id FROM registrations WHERE student_id=?)", [$old_user['id']]);
        execute("DELETE FROM introduction_letters WHERE student_id=?", [$old_user['id']]);
        execute("DELETE FROM registrations WHERE student_id=?", [$old_user['id']]);
        execute("DELETE FROM users WHERE id=?", [$old_user['id']]);
    }

    execute("INSERT INTO users (username, password, full_name, role, is_active, gpa, conduct_points, credits_accumulated, total_credits_required, skills) 
             VALUES (?, ?, ?, 'student', 1, 3.5, 95, 142, 150, 'PHP, MySQL, TailwindCSS')", [$s[0], $password, $s[1]]);
    echo "<li>Đã tạo user: {$s[0]}</li>";
}

// Lấy ID vừa tạo
$u1 = fetchOne("SELECT id FROM users WHERE username='test_step1'")['id'];
$u2 = fetchOne("SELECT id FROM users WHERE username='test_step2'")['id'];
$u3a = fetchOne("SELECT id FROM users WHERE username='test_step3a'")['id'];
$u3b = fetchOne("SELECT id FROM users WHERE username='test_step3b'")['id'];
$u4 = fetchOne("SELECT id FROM users WHERE username='test_step4'")['id'];
$u5 = fetchOne("SELECT id FROM users WHERE username='test_step5'")['id'];

// Lấy dữ liệu hỗ trợ
$lecturer = fetchOne("SELECT id FROM users WHERE role='lecturer' LIMIT 1")['id'];
if (!$lecturer) die("Lỗi: Không tìm thấy giảng viên nào trong hệ thống.");

$t_thesis = fetchOne("SELECT id FROM topics WHERE type='thesis' LIMIT 1")['id'];
$t_intern = fetchOne("SELECT id FROM topics WHERE type='internship' LIMIT 1")['id'];
if (!$t_thesis || !$t_intern) die("Lỗi: Cần có ít nhất 1 đề tài Khóa luận và 1 đề tài Thực tập trong bảng topics.");

$enterprise = fetchOne("SELECT id FROM enterprises LIMIT 1")['id'];
if (!$enterprise) die("Lỗi: Cần có ít nhất 1 doanh nghiệp trong bảng enterprises.");

// 2. Tạo Registrations cho từng giai đoạn
// Step 2: Pending
execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, status) VALUES (?, ?, ?, 'pending')", [$u2, $t_thesis, $lecturer]);

// Step 3A: Internship Approved
execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, status) VALUES (?, ?, ?, 'approved')", [$u3a, $t_intern, $lecturer]);
execute("INSERT INTO introduction_letters (student_id, enterprise_id, onboarded_status, onboarded_at) VALUES (?, ?, 'onboarded', NOW())", [$u3a, $enterprise]);

// Step 3B: Thesis Approved
execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, status) VALUES (?, ?, ?, 'approved')", [$u3b, $t_thesis, $lecturer]);

// Step 4: Completed
execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, status) VALUES (?, ?, ?, 'completed')", [$u4, $t_thesis, $lecturer]);

// Step 5: Graded
execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, status) VALUES (?, ?, ?, 'completed')", [$u5, $t_thesis, $lecturer]);
$reg5 = fetchOne("SELECT id FROM registrations WHERE student_id=?", [$u5])['id'];
execute("INSERT INTO grades (registration_id, final_score, supervisor_score, examiner_score, council_score, council_remark) 
         VALUES (?, 9.5, 9.0, 9.2, 9.8, 'Sinh viên có kết quả nghiên cứu và thực nghiệm cực kỳ xuất sắc. Đề tài có tính mới và khả năng ứng dụng thực tế rất cao.')", [$reg5]);

echo "<h3 style='color: green;'>Hoàn tất! Bạn có thể dùng các tài khoản trên (MK: 123456) để kiểm tra giao diện.</h3>";
