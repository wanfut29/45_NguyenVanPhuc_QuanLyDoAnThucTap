<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Not Found');
}

require_once __DIR__ . '/bootstrap.php';
require_once 'config/db.php';
try {
    // 1. Tạo bảng phản hồi AI nếu chưa có
    $conn->exec("CREATE TABLE IF NOT EXISTS ai_feedbacks (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        topic_id INT NOT NULL,
        is_relevant TINYINT(1) DEFAULT 1,
        feedback_text TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (student_id),
        INDEX (topic_id)
    )");

    // 2. Tạo bảng ứng tuyển B2B nếu chưa có
    $conn->exec("CREATE TABLE IF NOT EXISTS topic_applications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        topic_id INT NOT NULL,
        lecturer_id INT NOT NULL,
        status ENUM('pending', 'accepted', 'rejected') DEFAULT 'pending',
        application_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (student_id),
        INDEX (topic_id),
        INDEX (lecturer_id)
    )");
    echo "Tables are ready.\n";

    // 3. Đảm bảo có ít nhất một vài đề tài 'open' và 'approved' để AI gợi ý
    $check = fetchOne("SELECT COUNT(*) as c FROM topics WHERE approval_status = 'approved' AND status = 'open'");
    if ($check['c'] == 0) {
        $lec = fetchOne("SELECT id FROM users WHERE role = 'lecturer' LIMIT 1");
        if ($lec) {
            execute("INSERT INTO topics (lecturer_id, title, description, type, approval_status, status) VALUES 
                (?, 'Hệ thống Quản lý Đồ án AI-Driven', 'Phát triển ứng dụng web hỗ trợ quản lý đồ án bằng AI.', 'thesis', 'approved', 'open'),
                (?, 'Xây dựng hạ tầng Cloud với Terraform', 'Nghiên cứu và triển khai IaC cho doanh nghiệp.', 'internship', 'approved', 'open')", 
                [$lec['id'], $lec['id']]
            );
            echo "Inserted sample topics for testing.\n";
        }
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
