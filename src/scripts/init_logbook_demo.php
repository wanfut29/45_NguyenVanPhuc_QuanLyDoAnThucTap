<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once 'c:/xampp/htdocs/ThesisWeb/config/db.php';

// 1. Create Internship Student
$username = 'student_thao_intern';
$user = fetchOne("SELECT id FROM users WHERE username = ?", [$username]);
if (!$user) {
    execute("INSERT INTO users (username, password, full_name, email, role, class_name, thesis_eligible, is_active) 
            VALUES (?, ?, 'Lê Thị Thu Thảo (Thực tập)', 'thao.intern@student.edu.vn', 'student', 'KTPM-K23', 1, 1)", 
            [$username, password_hash('123456', PASSWORD_DEFAULT)]);
    $userId = $conn->lastInsertId();
} else {
    $userId = $user['id'];
}

// 2. Create Internship Topic
$topicTitle = 'Thực tập tại Công ty Công nghệ Cao (AI & Big Data)';
$topic = fetchOne("SELECT id FROM topics WHERE title = ?", [$topicTitle]);
if (!$topic) {
    $lecturer = fetchOne("SELECT id FROM users WHERE role = 'lecturer' LIMIT 1");
    execute("INSERT INTO topics (title, description, type, status, lecturer_id) 
            VALUES (?, 'Thực tập lập trình và xử lý dữ liệu lớn tại doanh nghiệp.', 'internship', 'approved', ?)", 
            [$topicTitle, $lecturer['id']]);
    $topicId = $conn->lastInsertId();
    $lecturerId = $lecturer['id'];
} else {
    $topicId = $topic['id'];
    $topic_data = fetchOne("SELECT lecturer_id FROM topics WHERE id = ?", [$topicId]);
    $lecturerId = $topic_data['lecturer_id'];
}

// 3. Create Registration
execute("DELETE FROM registrations WHERE student_id = ?", [$userId]);
execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, status, registration_date) 
        VALUES (?, ?, ?, 'approved', NOW())", 
        [$userId, $topicId, $lecturerId]);
$regId = $conn->lastInsertId();

// 4. Add Logbook Entries (Weekly Reports)
execute("DELETE FROM weekly_reports WHERE registration_id = ?", [$regId]);
$logs = [
    [1, 'Làm quen với quy trình làm việc tại công ty, tìm hiểu stack công nghệ.', 'Báo cáo tuần 1: Đã cài đặt xong môi trường.'],
    [2, 'Tham gia training về Git và Docker cho dự án thực tế.', 'Nắm vững quy chuẩn commit và CI/CD.'],
    [3, 'Bắt đầu tìm hiểu module xử lý ngôn ngữ tự nhiên (NLP).', 'Viết mã script tiền xử lý dữ liệu văn bản.'],
    [4, 'Thực hiện crawl dữ liệu từ các trang báo điện tử.', 'Dataset gồm 10,000 bài báo đã được gán nhãn.']
];

foreach ($logs as $l) {
    execute("INSERT INTO weekly_reports (registration_id, week_number, report_paper, report_product, status) 
            VALUES (?, ?, ?, ?, 'approved')", 
            [$regId, $l[0], $l[1], $l[2]]);
}

echo "Demo Logbook for $username initialized.\n";
?>
