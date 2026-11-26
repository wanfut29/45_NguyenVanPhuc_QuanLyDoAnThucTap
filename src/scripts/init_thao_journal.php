<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once 'c:/xampp/htdocs/ThesisWeb/config/db.php';
$user = fetchOne("SELECT id FROM users WHERE username = 'student_thao'");
if ($user) {
    $reg = fetchOne("SELECT id FROM registrations WHERE student_id = ? ORDER BY id DESC LIMIT 1", [$user['id']]);
    if ($reg) {
        echo "Registration ID for student_thao: " . $reg['id'] . "\n";
        
        // Add some demo reports
        $reports = [
            [1, 'Nghiên cứu tổng quan về hệ thống và các công nghệ sử dụng.', 'Bản vẽ sơ đồ kiến trúc hệ thống sơ bộ.'],
            [2, 'Phân tích yêu cầu người dùng và đặc tả chức năng.', 'Tài liệu SRS và danh sách tính năng.'],
            [3, 'Thiết kế cơ sở dữ liệu và giao diện người dùng (UI/UX).', 'Sơ đồ ERD và bản vẽ Mockup trên Figma.'],
            [4, 'Cài đặt môi trường phát triển và xây dựng cấu trúc project.', 'Source code khởi tạo và các module cơ bản.']
        ];
        
        foreach ($reports as $r) {
            execute("INSERT INTO weekly_reports (registration_id, week_number, report_paper, report_product, status, created_at) 
                    VALUES (?, ?, ?, ?, 'approved', DATE_SUB(NOW(), INTERVAL (5 - ?) WEEK))", 
                    [$reg['id'], $r[0], $r[1], $r[2], $r[0]]);
        }
        echo "Successfully added 4 demo reports for student_thao.\n";
    } else {
        echo "No registration found for student_thao.\n";
    }
} else {
    echo "User student_thao not found.\n";
}
?>
