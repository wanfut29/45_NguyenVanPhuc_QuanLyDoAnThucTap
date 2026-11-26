<?php

/**
 * config/seed.php - Bộ tạo dữ liệu mẫu cho Demo (Final Fixed)
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/destructive_guard.php';

if (PHP_SAPI !== 'cli') {
    die("Chỉ chạy được từ CLI.\n");
}

require_destructive_db_guard();

echo "🌱 Bắt đầu gieo mầm dữ liệu mẫu...\n";

function generateDummyVector($dim = 768)
{
    $vec = [];
    for ($i = 0; $i < $dim; $i++) {
        $vec[] = (float)rand() / (float)getrandmax() * 2 - 1;
    }
    return $vec;
}

try {
    $conn->exec("SET FOREIGN_KEY_CHECKS = 0");

    // Xóa dữ liệu cũ
    $conn->exec("DELETE FROM users WHERE role NOT IN ('it_admin', 'admin', 'dean', 'secretary')");
    $conn->exec("TRUNCATE TABLE topics");
    $conn->exec("TRUNCATE TABLE registrations");
    $conn->exec("TRUNCATE TABLE grades");
    $conn->exec("TRUNCATE TABLE weekly_reports");

    echo "🧹 Đã dọn dẹp dữ liệu cũ.\n";

    $pw = password_hash('password123', PASSWORD_DEFAULT);

    // 0. Tạo Tài khoản Quản trị & Ban Chủ nhiệm Khoa
    $admins = [
        ['admin', 'admin@ctuet.edu.vn', $pw, 'Quản trị viên Hệ thống', 'admin'],
        ['dean01', 'dean@ctuet.edu.vn', $pw, 'PGS. TS. Trưởng Khoa CNTT', 'dean'],
        ['secretary01', 'secretary@ctuet.edu.vn', $pw, 'Giáo vụ Khoa CNTT', 'secretary'],
    ];
    $stmt_a = $conn->prepare("INSERT IGNORE INTO users (username, email, password, full_name, role, account_status) VALUES (?, ?, ?, ?, ?, 'active')");
    foreach ($admins as $adm) {
        $stmt_a->execute($adm);
    }
    echo "✅ Đã khởi tạo các tài khoản Quản trị & Trưởng khoa (admin, dean, secretary).\n";

    // 1. Tạo Giảng viên

    $lecturers = [
        ['gv01', 'nguyen.van.a@ctuet.edu.vn', $pw, 'TS. Nguyễn Văn A', 'lecturer', 'TS', 'Hệ thống thông tin, AI'],
        ['gv02', 'tran.thi.b@ctuet.edu.vn', $pw, 'ThS. Trần Thị B', 'lecturer', 'ThS', 'Phát triển Web, Mobile'],
        ['gv03', 'le.van.c@ctuet.edu.vn', $pw, 'PGS. Lê Văn C', 'lecturer', 'PGS', 'Mạng máy tính, Security'],
    ];

    $stmt_u = $conn->prepare("INSERT INTO users (username, email, password, full_name, role, academic_rank, expertise, account_status) VALUES (?, ?, ?, ?, ?, ?, ?, 'active')");
    $lec_ids = [];
    foreach ($lecturers as $l) {
        $stmt_u->execute($l);
        $lec_ids[] = $conn->lastInsertId();
    }
    echo "✅ Đã tạo " . count($lec_ids) . " giảng viên.\n";

    // 2. Tạo Sinh viên
    $students = [
        ['sv01', 'sv01@student.ctuet.edu.vn', $pw, 'Lê Anh Tuấn', 'Web (React, Node), MySQL', 3.2],
        ['sv02', 'sv02@student.ctuet.edu.vn', $pw, 'Hoàng Minh Khôi', 'AI (Python, PyTorch), Data Science', 3.6],
        ['sv03', 'sv03@student.ctuet.edu.vn', $pw, 'Nguyễn Mai Chi', 'Mobile (Swift, Flutter), UI/UX', 3.4],
        ['sv04', 'sv04@student.ctuet.edu.vn', $pw, 'Trần Bảo Nam', 'IoT, Arduino, Embedded Systems', 3.1],
        ['sv05', 'sv05@student.ctuet.edu.vn', $pw, 'Phạm Anh Đức', 'Web Design, Tailwind, Figma', 3.3],
        ['sv06', 'sv06@student.ctuet.edu.vn', $pw, 'Vũ Hải Yến', 'Cyber Security, Linux, Networking', 3.7],
    ];

    $stmt_s = $conn->prepare("INSERT INTO users (username, email, password, full_name, role, department, skills, gpa, thesis_eligible, expertise_vector, account_status) VALUES (?, ?, ?, ?, 'student', 'Khoa Công nghệ Thông tin', ?, ?, 1, ?, 'active')");

    $stu_ids = [];
    foreach ($students as $s) {
        $vec = json_encode(generateDummyVector());
        $stmt_s->execute([$s[0], $s[1], $s[2], $s[3], $s[4], $s[5], $vec]);
        $stu_ids[] = $conn->lastInsertId();
    }
    echo "✅ Đã tạo " . count($stu_ids) . " sinh viên.\n";

    // 3. Tạo Đề tài
    $topics = [
        ['Hệ thống điểm danh bằng khuôn mặt (AI)', 'Ứng dụng CNN và OpenCV để nhận diện sinh viên.', $lec_ids[0]],
        ['Xây dựng sàn thương mại điện tử Microservices', 'Sử dụng Docker, Node.js và React.', $lec_ids[1]],
        ['Hệ thống giám sát nông nghiệp thông minh IoT', 'Cảm biến độ ẩm, nhiệt độ qua LoraWan.', $lec_ids[0]],
        ['Phân tích cảm xúc mạng xã hội bằng BERT', 'NLP xử lý tiếng Việt.', $lec_ids[2]],
        ['Ứng dụng đặt lịch khám bệnh trực tuyến', 'iOS/Android app với Flutter.', $lec_ids[1]],
    ];

    $stmt_t = $conn->prepare("INSERT INTO topics (title, description, lecturer_id, status, approval_status, description_vector) VALUES (?, ?, ?, 'open', 'approved', ?)");

    $topic_ids = [];
    foreach ($topics as $t) {
        $vec = json_encode(generateDummyVector());
        $stmt_t->execute([$t[0], $t[1], $t[2], $vec]);
        $topic_ids[] = $conn->lastInsertId();
    }
    echo "✅ Đã tạo " . count($topic_ids) . " đề tài.\n";

    // 4. Tạo Đăng ký & Tiến độ
    // SV 1 -> Hoàn thành
    execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, status, registration_date) VALUES (?, ?, ?, 'approved', NOW())", [$stu_ids[0], $topic_ids[1], $lec_ids[1]]);
    $reg1 = $conn->lastInsertId();
    execute("INSERT INTO grades (registration_id, supervisor_score, final_score, council_remark) VALUES (?, 8.5, 8.5, 'Sản phẩm tốt, logic rõ ràng.')", [$reg1]);

    // SV 2 -> Đang làm
    execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, status, registration_date) VALUES (?, ?, ?, 'approved', NOW())", [$stu_ids[1], $topic_ids[0], $lec_ids[0]]);
    $reg2 = $conn->lastInsertId();
    execute("INSERT INTO weekly_reports (registration_id, week_number, report_product, status, lecturer_comment) VALUES (?, 1, 'Đã hoàn thành tìm hiểu tài liệu về CNN', 'approved', 'Tiếp tục phát huy')", [$reg2]);

    // SV 3 -> Đang chờ duyệt
    execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, status, registration_date) VALUES (?, ?, ?, 'pending', NOW())", [$stu_ids[2], $topic_ids[4], $lec_ids[1]]);

    // SV 4 -> Bị từ chối
    execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, status, registration_date) VALUES (?, ?, ?, 'rejected', NOW())", [$stu_ids[3], $topic_ids[2], $lec_ids[0]]);

    echo "✅ Đã khởi tạo chu trình đăng ký mẫu.\n";

    $conn->exec("SET FOREIGN_KEY_CHECKS = 1");
    echo "✨ Xong! Dữ liệu demo đã sẵn sàng.\n";
} catch (Exception $e) {
    echo "❌ Lỗi: " . $e->getMessage() . "\n";
    $conn->exec("SET FOREIGN_KEY_CHECKS = 1");
}
