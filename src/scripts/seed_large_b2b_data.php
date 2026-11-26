<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

/**
 * scripts/seed_large_b2b_data.php
 * Script này tạo bộ dữ liệu mẫu lớn để test toàn bộ phân hệ B2B & Enterprise Portal.
 */

require_once __DIR__ . '/../config/db.php';

require_once __DIR__ . '/../config/destructive_guard.php';
require_destructive_db_guard();


echo "🚀 Bắt đầu quá trình tạo dữ liệu mẫu (Seeding)...\n";

try {
    $conn->beginTransaction();

    // 1. Dọn dẹp dữ liệu cũ để tránh lỗi Duplicate
    execute("SET FOREIGN_KEY_CHECKS = 0");
    execute("DELETE FROM enterprise_internships");
    execute("DELETE FROM topic_applications");
    execute("DELETE FROM enterprise_topics");
    execute("DELETE FROM enterprises");
    execute("SET FOREIGN_KEY_CHECKS = 1");

    echo "🧹 Đã làm sạch dữ liệu cũ.\n";

    // 2. Tạo Doanh nghiệp (Enterprises)
    $enterprises = [
        ['FPT Software', '0101248141', 'fpt@example.com', 'Khu Công nghệ cao Hòa Lạc', 1, 4.8],
        ['Viettel Solutions', '0100109106', 'viettel@example.com', 'Số 1 Trần Hữu Dực, Mỹ Đình', 1, 4.9],
        ['VNG Corporation', '0303355489', 'vng@example.com', 'Z06, Đường số 13, Tân Thuận Đông', 1, 4.7],
        ['MISA JSC', '0100445588', 'misa@example.com', 'Tòa nhà Technosoft, Duy Tân', 1, 4.5],
        ['CMC Technology', '0100790738', 'cmc@example.com', 'CMC Tower, Duy Tân, Cầu Giấy', 0, 4.2],
        ['NashTech Vietnam', '0302145698', 'nash@example.com', 'Etown 2, Cộng Hòa, Tân Bình', 1, 4.6],
        ['KMS Technology', '0310245698', 'kms@example.com', '123 Cộng Hòa, Tân Bình', 0, 4.4]
    ];

    $entIds = [];
    foreach ($enterprises as $e) {
        execute("INSERT INTO enterprises (name, tax_code, email, address, is_verified, trust_score) VALUES (?, ?, ?, ?, ?, ?)", $e);
        $entIds[] = lastId();
    }
    echo "✅ Đã tạo " . count($entIds) . " doanh nghiệp.\n";

    // 3. Tạo Đề tài Doanh nghiệp (Enterprise Topics)
    $topics_pool = [
        ['Hệ thống quản lý chuỗi cung ứng bằng AI', 'Ứng dụng AI để dự báo tồn kho và tối ưu vận chuyển.', 'AI, Python, SQL', 15000000],
        ['Nền tảng Fintech cho thanh toán xuyên biên giới', 'Xây dựng module xử lý giao dịch realtime.', 'Java, Spring Boot, React', 20000000],
        ['Ứng dụng Mobile quản lý năng lượng thông minh', 'Theo dõi tiêu thụ điện năng qua IoT.', 'Flutter, Firebase, IoT', 10000000],
        ['Hệ thống E-Learning cá nhân hóa theo hành vi', 'Sử dụng Recommendation System.', 'Node.js, MongoDB, React', 12000000],
        ['Công cụ phát hiện xâm nhập (IDS) mạng Enterprise', 'Giám sát lưu lượng mạng bất thường.', 'Go, Kubernetes, Security', 25000000],
        ['Số hóa quy trình bệnh viện thông minh', 'Quản lý bệnh án điện tử tập trung.', 'C#, .NET Core, SQL Server', 18000000],
        ['Ứng dụng Blockchain trong truy xuất nguồn gốc nông sản', 'Xây dựng Smart Contract cho chuỗi giá trị.', 'Solidity, Web3.js, React', 30000000],
        ['Hệ thống HR Tech tuyển dụng tự động', 'Parse CV và match ứng viên bằng AI.', 'Python, NLP, React', 15000000],
        ['Smart Home Hub tích hợp điều khiển giọng nói', 'Phát triển module nhận diện tiếng Việt.', 'C++, Raspberry Pi, Python', 10000000],
        ['Nền tảng Logisitics cho chặng cuối (Last-mile)', 'Tối ưu hóa đường đi cho shipper.', 'Flutter, Google Maps API', 12000000]
    ];

    $statuses = ['pending', 'approved', 'rejected'];
    $topicIds = [];
    foreach ($entIds as $eid) {
        // Mỗi doanh nghiệp tạo 2-3 đề tài
        $num = rand(2, 3);
        for ($i = 0; $i < $num; $i++) {
            $t = $topics_pool[array_rand($topics_pool)];
            $status = $statuses[array_rand($statuses)];
            $commit_hash = hash('sha256', $eid . time() . $t[0]);
            
            execute("INSERT INTO enterprise_topics (enterprise_id, title, description, skill_requirements, budget_sponsored, audit_status, commitment_hash) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)", 
                    [$eid, $t[0], $t[1], $t[2], $t[3], $status, $commit_hash]);
            
            $topicIds[] = lastId();
        }
    }
    echo "✅ Đã tạo " . count($topicIds) . " đề tài doanh nghiệp.\n";

    // 4. Giả lập Đơn đăng ký (Topic Applications)
    // Lấy danh sách 50 sinh viên ngẫu nhiên (Giả định table users đã có data)
    $students = fetchAll("SELECT id FROM users WHERE role = 'student' LIMIT 50");
    if (count($students) < 20) {
        // Đảm bảo có ít nhất 20 sinh viên để test
        for ($i = 1; $i <= 20; $i++) {
            $username = "st_test_" . time() . "_$i";
            $email = "st_test_" . time() . "_$i@ctuet.edu.vn";
            execute("INSERT INTO users (username, password, role, full_name, email) VALUES (?, ?, 'student', ?, ?)", 
                    [$username, password_hash('123456', PASSWORD_DEFAULT), "Sinh viên Test B2B $i", $email]);
            $students[] = ['id' => lastId()];
        }
    }

    $app_statuses = ['pending', 'accepted', 'rejected'];
    $count_apps = 0;
    foreach ($topicIds as $tid) {
        // Mỗi đề tài đã duyệt sẽ có 1-3 sinh viên nộp đơn
        $topic_data = fetchOne("SELECT audit_status FROM enterprise_topics WHERE id = ?", [$tid]);
        if ($topic_data['audit_status'] === 'approved') {
            $num_apps = rand(1, 3);
            for ($j = 0; $j < $num_apps; $j++) {
                $sid = $students[array_rand($students)]['id'];
                $status = $app_statuses[array_rand($app_statuses)];
                
                // Kiểm tra xem đã nộp chưa
                $check = fetchOne("SELECT id FROM topic_applications WHERE student_id = ? AND topic_id = ?", [$sid, $tid]);
                if (!$check) {
                    execute("INSERT INTO topic_applications (topic_id, student_id, status, feedback) VALUES (?, ?, ?, ?)", 
                            [$tid, $sid, $status, "Đơn xin thực tập cho dự án " . $tid]);
                    $count_apps++;
                    
                    // Nếu đã accepted, tạo luôn internship ongoing
                    if ($status === 'accepted') {
                        execute("INSERT INTO enterprise_internships (topic_id, student_id, enterprise_id, status) 
                                VALUES (?, ?, (SELECT enterprise_id FROM enterprise_topics WHERE id = ?), 'ongoing')", 
                                [$tid, $sid, $tid]);
                    }
                }
            }
        }
    }
    echo "✅ Đã tạo $count_apps đơn đăng ký thực tập.\n";

    // 5. Cập nhật Deadline Hệ thống
    execute("INSERT INTO system_settings (setting_key, setting_value) 
            VALUES ('deadline_b2b_proposal', ?)
            ON DUPLICATE KEY UPDATE setting_value = ?", 
            [date('Y-12-31'), date('Y-12-31')]);
    
    echo "✅ Đã thiết lập Deadline B2B đến 31/12/2026.\n";

    $conn->commit();
    echo "✨ Hoàn tất! Hệ thống đã sẵn sàng với bộ dữ liệu B2B chuyên sâu.\n";

} catch (Exception $e) {
    $conn->rollBack();
    echo "❌ Lỗi: " . $e->getMessage() . "\n";
}
