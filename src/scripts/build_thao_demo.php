<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once 'c:/xampp/htdocs/ThesisWeb/config/db.php';
$user = fetchOne("SELECT id FROM users WHERE username = 'student_thao'");
if (!$user) {
    echo "User student_thao NOT FOUND. Creating...\n";
    execute("INSERT INTO users (username, password, full_name, email, role, class_name, thesis_eligible, gpa, is_active) 
            VALUES ('student_thao', ?, 'Lê Thị Thu Thảo', 'thao.le@student.edu.vn', 'student', 'KTPM-K23', 1, 3.85, 1)", 
            [password_hash('123456', PASSWORD_DEFAULT)]);
    $userId = $conn->lastInsertId();
} else {
    $userId = $user['id'];
    echo "User student_thao found (ID: $userId). Updating profile...\n";
    execute("UPDATE users SET gpa = 3.85, thesis_eligible = 1, is_active = 1 WHERE id = ?", [$userId]);
}

// Check Topic
$topic = fetchOne("SELECT id FROM topics WHERE title LIKE '%Hệ thống Quản lý Đồ án%' LIMIT 1");
if (!$topic) {
    echo "Creating demo topic...\n";
    $lecturer = fetchOne("SELECT id FROM users WHERE role = 'lecturer' LIMIT 1");
    execute("INSERT INTO topics (title, description, type, difficulty, status, lecturer_id) 
            VALUES ('Hệ thống Quản lý Đồ án Tốt nghiệp Thông minh tích hợp AI', 'Phát triển nền tảng quản lý đồ án sử dụng LLM để hỗ trợ kiểm định và so khớp.', 'thesis', 'hard', 'approved', ?)", 
            [$lecturer['id']]);
    $topicId = $conn->lastInsertId();
    $lecturerId = $lecturer['id'];
} else {
    $topicId = $topic['id'];
    $topic_data = fetchOne("SELECT lecturer_id FROM topics WHERE id = ?", [$topicId]);
    $lecturerId = $topic_data['lecturer_id'];
}

// Check Registration
$reg = fetchOne("SELECT id FROM registrations WHERE student_id = ?", [$userId]);
if (!$reg) {
    echo "Creating registration...\n";
    execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, status, registration_date) 
            VALUES (?, ?, ?, 'approved', '2026-01-15 10:00:00')", 
            [$userId, $topicId, $lecturerId]);
    $regId = $conn->lastInsertId();
} else {
    $regId = $reg['id'];
    execute("UPDATE registrations SET status = 'approved', topic_id = ?, lecturer_id = ? WHERE id = ?", [$topicId, $lecturerId, $regId]);
}

// Update Registration with Demo Progress
execute("UPDATE registrations SET 
    outline_file = 'outline_thao_ai_thesis.pdf',
    plagiarism_score = 12.5,
    plagiarism_status = 'passed',
    plagiarism_report = 'Báo cáo kiểm định AI: Độ tương đồng 12.5%. Các nguồn trích dẫn hợp lệ.',
    final_file = 'thao_le_final_project.zip',
    thesis_file = 'thao_le_thesis_report.pdf',
    status = 'completed'
    WHERE id = ?", [$regId]);

// Add Weekly Reports
execute("DELETE FROM weekly_reports WHERE registration_id = ?", [$regId]);
$reports = [
    [1, 'Nghiên cứu cơ sở lý thuyết và các thuật toán AI.', 'Tài liệu tổng hợp 50 trang.'],
    [2, 'Thiết kế kiến trúc hệ thống và cơ sở dữ liệu.', 'Sơ đồ ERD và Class Diagram.'],
    [3, 'Xây dựng giao diện người dùng và API cơ bản.', 'Bản demo UI hoàn chỉnh.'],
    [4, 'Tích hợp module AI Gemini 1.5 PRO.', 'Hệ thống đã có khả năng phân tích văn bản.'],
    [5, 'Xử lý logic điều phối và quản lý định mức.', 'Thuật toán Gale-Shapley hoạt động.'],
    [6, 'Hoàn thiện chức năng thông báo và xuất báo cáo.', 'Hỗ trợ PDF/Excel export.'],
    [7, 'Kiểm thử hệ thống và fix bug.', 'Báo cáo kiểm thử đạt 95% pass rate.'],
    [8, 'Viết báo cáo luận văn và chuẩn bị slide bảo vệ.', 'Bản nháp luận văn hoàn chỉnh.']
];
foreach ($reports as $r) {
    execute("INSERT INTO weekly_reports (registration_id, week_number, report_paper, report_product, status) 
            VALUES (?, ?, ?, ?, 'approved')", 
            [$regId, $r[0], $r[1], $r[2]]);
}

// Council & Grading
$council = fetchOne("SELECT id FROM councils LIMIT 1");
if ($council) {
    execute("DELETE FROM council_members WHERE council_id = ? AND student_id = ?", [$council['id'], $userId]); // If there was a schema where it's per student
    // Actually council_members usually links lecturer to council. 
    // We need council_assignments or similar if it exists.
}

// Grades
execute("DELETE FROM grades WHERE registration_id = ?", [$regId]);
execute("INSERT INTO grades (registration_id, instructor_grade, reviewer_grade, council_grade, final_grade, feedback) 
        VALUES (?, 9.0, 8.5, 9.2, 8.9, 'Sinh viên xuất sắc, làm việc độc lập và sáng tạo.')", 
        [$regId]);

echo "COMPLETED: Full demo data for student_thao has been initialized.\n";
?>
