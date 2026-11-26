<?php
require_once '../config/db.php';

require_once __DIR__ . '/../../config/destructive_guard.php';
require_destructive_db_guard();


// Tăng thời gian thực thi cho script
set_time_limit(600);

echo "<style>
    body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; line-height: 1.6; color: #333; max-width: 800px; margin: 20px auto; padding: 20px; background: #f4f7f6; }
    h2 { color: #2c3e50; border-bottom: 2px solid #3498db; padding-bottom: 10px; }
    .success { color: #27ae60; font-weight: bold; }
    .info { color: #3498db; }
    .card { background: white; padding: 15px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); margin-bottom: 10px; }
    b { color: #e67e22; }
</style>";

echo "<h2>🚀 SMART-THESIS: KHỞI TẠO HỆ SINH THÁI DỮ LIỆU CHUYÊN NGHIỆP</h2>";

try {
    // 0. DỌN DẸP DỮ LIỆU XUNG ĐỘT (Để demo trơn tru)
    execute("SET FOREIGN_KEY_CHECKS = 0");
    
    $demo_usernames = ['GV001', 'GV002', 'GV003', 'GV004', 'FPT', 'VIETTEL', 'VNG', 'KTPM2300001'];
    $demo_emails = [
        'thanh.nv@ctut.edu.vn', 'tuan.dm@ctut.edu.vn', 'nhung.lth@ctut.edu.vn', 'anh.ph@ctut.edu.vn',
        'hr@fpt.com.vn', 'contact@viettel.com.vn', 'recruitment@vng.com.vn', 'vanphuc.ktpm@student.ctut.edu.vn'
    ];

    foreach ($demo_usernames as $un) {
        $u = fetchOne("SELECT id FROM users WHERE username = ?", [$un]);
        if ($u) {
            execute("DELETE FROM weekly_reports WHERE registration_id IN (SELECT id FROM registrations WHERE student_id = ?)", [$u['id']]);
            execute("DELETE FROM registrations WHERE student_id = ?", [$u['id']]);
            execute("DELETE FROM enterprise_topics WHERE enterprise_id = ?", [$u['id']]);
            execute("DELETE FROM enterprises WHERE id = ?", [$u['id']]);
            execute("DELETE FROM users WHERE id = ?", [$u['id']]);
        }
    }
    foreach ($demo_emails as $em) {
        $u = fetchOne("SELECT id FROM users WHERE email = ?", [$em]);
        if ($u) {
            execute("DELETE FROM weekly_reports WHERE registration_id IN (SELECT id FROM registrations WHERE student_id = ?)", [$u['id']]);
            execute("DELETE FROM registrations WHERE student_id = ?", [$u['id']]);
            execute("DELETE FROM enterprise_topics WHERE enterprise_id = ?", [$u['id']]);
            execute("DELETE FROM enterprises WHERE id = ?", [$u['id']]);
            execute("DELETE FROM users WHERE id = ?", [$u['id']]);
        }
        execute("DELETE FROM enterprises WHERE email = ?", [$em]);
    }
    
    execute("SET FOREIGN_KEY_CHECKS = 1");
    echo "<div class='card info'>🧹 Đã dọn dẹp dữ liệu cũ để tránh xung đột email/tài khoản (FK checks bypassed).</div>";

    // 1. KHỞI TẠO GIẢNG VIÊN (LECTURERS) - Chuyên gia đầu ngành
    $lecturers_data = [
        ['name' => 'PGS.TS. Nguyễn Văn Thành', 'code' => 'GV001', 'email' => 'thanh.nv@ctut.edu.vn', 'dept' => 'Khoa CNTT'],
        ['name' => 'TS. Đặng Minh Tuấn', 'code' => 'GV002', 'email' => 'tuan.dm@ctut.edu.vn', 'dept' => 'Bộ môn KTPM'],
        ['name' => 'ThS. Lê Thị Hồng Nhung', 'code' => 'GV003', 'email' => 'nhung.lth@ctut.edu.vn', 'dept' => 'Bộ môn HTTT'],
        ['name' => 'TS. Phạm Hoàng Anh', 'code' => 'GV004', 'email' => 'anh.ph@ctut.edu.vn', 'dept' => 'Bộ môn KHMT']
    ];

    $lecturer_ids = [];
    foreach ($lecturers_data as $l) {
        $user = fetchOne("SELECT id FROM users WHERE username = ? OR email = ?", [$l['code'], $l['email']]);
        if (!$user) {
            execute("INSERT INTO users (username, password, full_name, email, role, class_name) 
                     VALUES (?, ?, ?, ?, 'lecturer', ?)", 
                     [$l['code'], password_hash('123456', PASSWORD_DEFAULT), $l['name'], $l['email'], $l['dept']]);
            $lecturer_ids[] = lastId();
        } else {
            // Cập nhật thông tin nếu đã tồn tại
            execute("UPDATE users SET full_name = ?, role = 'lecturer', class_name = ? WHERE id = ?", [$l['name'], $l['dept'], $user['id']]);
            $lecturer_ids[] = $user['id'];
        }
    }
    echo "<div class='card info'>✅ Đã cấu hình 4 Giảng viên hướng dẫn chuyên trách.</div>";

    // 2. KHỞI TẠO DOANH NGHIỆP (ENTERPRISES) - Đối tác chiến lược B2B
    $enterprises_data = [
        ['name' => 'FPT Software Cần Thơ', 'code' => 'FPT', 'email' => 'hr@fpt.com.vn', 'address' => 'Võ Văn Kiệt, Cần Thơ'],
        ['name' => 'Viettel AI Solutions', 'code' => 'VIETTEL', 'email' => 'contact@viettel.com.vn', 'address' => 'Hà Nội'],
        ['name' => 'VNG Corporation', 'code' => 'VNG', 'email' => 'recruitment@vng.com.vn', 'address' => 'TP.HCM']
    ];

    $enterprise_ids = [];
    foreach ($enterprises_data as $e) {
        $user = fetchOne("SELECT id FROM users WHERE username = ? OR email = ?", [$e['code'], $e['email']]);
        if (!$user) {
            execute("INSERT INTO users (username, password, full_name, email, role, class_name) 
                     VALUES (?, ?, ?, ?, 'enterprise', ?)", 
                     [$e['code'], password_hash('123456', PASSWORD_DEFAULT), $e['name'], $e['email'], $e['address']]);
            $eid = lastId();
            $enterprise_ids[] = $eid;
        } else {
            execute("UPDATE users SET full_name = ?, role = 'enterprise', class_name = ? WHERE id = ?", [$e['name'], $e['address'], $user['id']]);
            $eid = $user['id'];
            $enterprise_ids[] = $eid;
        }
        
        // Luôn đảm bảo record trong enterprises tồn tại và khớp ID
        execute("DELETE FROM enterprises WHERE id = ?", [$eid]);
        execute("INSERT INTO enterprises (id, name, tax_code, email, address, is_verified, status, trust_score) 
                 VALUES (?, ?, ?, ?, ?, 1, 'active', 5.0)", 
                 [$eid, $e['name'], 'MST-'.rand(100000, 999999), $e['email'], $e['address']]);
    }
    echo "<div class='card info'>✅ Đã thiết lập mạng lưới 3 Doanh nghiệp đối tác B2B (Sync: users & enterprises).</div>";

    // 3. SINH VIÊN "HERO" - LÊ VĂN PHÚC (Demo chính)
    $vp_code = 'KTPM2300001';
    $vp_email = 'vanphuc.ktpm@student.ctut.edu.vn';
    $vp = fetchOne("SELECT id FROM users WHERE username = ? OR email = ?", [$vp_code, $vp_email]);
    
    $hero_skills = 'ReactJS, Node.js, Python, TensorFlow, Blockchain, Solidity';
    $hero_exp = 'Phát triển hệ thống phân tán và ứng dụng AI trong quản lý giáo dục';
    $mock_hero_v = json_encode(array_fill(0, 5, 0.95)); // Vector chất lượng cao cho Hero

    if (!$vp) {
        execute("INSERT INTO users (username, password, full_name, email, role, class_name, thesis_eligible, gpa, conduct_points, credits_accumulated, total_credits_required, skills, expertise, expertise_vector) 
                 VALUES (?, ?, 'Lê Văn Phúc', ?, 'student', 'KTPM-K23', 1, 3.85, 95, 142, 150, ?, ?, ?)", 
                 [$vp_code, password_hash('123456', PASSWORD_DEFAULT), $vp_email, $hero_skills, $hero_exp, $mock_hero_v]);
        $vp_id = lastId();
    } else {
        execute("UPDATE users SET full_name = 'Lê Văn Phúc', role = 'student', thesis_eligible = 1, gpa = 3.85, conduct_points = 95, credits_accumulated = 142, skills = ?, expertise = ?, expertise_vector = ? WHERE id = ?", 
                [$hero_skills, $hero_exp, $mock_hero_v, $vp['id']]);
        $vp_id = $vp['id'];
    }

    // 4. ĐỀ TÀI & ĐĂNG KÝ (Traditional Thesis)
    $topic_title = "Phát triển Hệ sinh thái Smart-Thesis tích hợp AI và Blockchain";
    $old_topic = fetchOne("SELECT id FROM topics WHERE title = ?", [$topic_title]);
    if (!$old_topic) {
        $mock_v = json_encode(array_fill(0, 5, 0.5));
        execute("INSERT INTO topics (title, description, lecturer_id, type, status, max_slots, description_vector) 
                 VALUES (?, 'Hệ thống quản lý khóa luận hiện đại tích hợp AI Matchmaking, TSA và Gale-Shapley', ?, 'thesis', 'approved', 1, ?)", 
                 [$topic_title, $lecturer_ids[0], $mock_v]);
        $topic_id = lastId();
    } else {
        $topic_id = $old_topic['id'];
    }

    $old_reg = fetchOne("SELECT id FROM registrations WHERE student_id = ? AND topic_id = ?", [$vp_id, $topic_id]);
    if (!$old_reg) {
        execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, status, start_date) 
                 VALUES (?, ?, ?, 'approved', DATE_SUB(NOW(), INTERVAL 30 DAY))", 
                 [$vp_id, $topic_id, $lecturer_ids[0]]);
        $reg_id = lastId();
    } else {
        $reg_id = $old_reg['id'];
    }

    // 5. NHẬT KÝ TIẾN ĐỘ (Weekly Reports) - Thay cho logbook
    $reports = [
        [1, 'Nghiên cứu tổng quan đề tài và phân tích yêu cầu.', 'Bản đặc tả yêu cầu (SRS) sơ bộ.'],
        [2, 'Thiết kế kiến trúc hệ thống và cơ sở dữ liệu.', 'Sơ đồ ERD và bản vẽ kiến trúc Microservices.'],
        [3, 'Xây dựng module Auth và phân quyền M3 Design.', 'Giao diện Login/Dashboard chuyên nghiệp.'],
        [4, 'Tích hợp thuật toán Gale-Shapley cho phân bổ đề tài.', 'Script Python xử lý Matchmaking.'],
    ];

    execute("DELETE FROM weekly_reports WHERE registration_id = ?", [$reg_id]);
    foreach ($reports as $r) {
        execute("INSERT INTO weekly_reports (registration_id, week_number, report_paper, report_product, status, lecturer_comment) 
                 VALUES (?, ?, ?, ?, 'approved', 'Tốt, tiếp tục phát huy tiến độ này.')", 
                 [$reg_id, $r[0], $r[1], $r[2]]);
    }
    echo "<div class='card success'>✅ Sinh viên <b>Lê Văn Phúc</b> đã được gán đề tài và có 4 tuần báo cáo tiến độ.</div>";

    // 6. ĐỀ TÀI DOANH NGHIỆP (B2B Topics)
    $b2b_topics = [
        ['title' => 'Ứng dụng Computer Vision trong kiểm thử phần mềm tự động', 'ent_id' => $enterprise_ids[0], 'skills' => 'Python, OpenCV, AI'],
        ['title' => 'Xây dựng Large Language Model (LLM) cho dịch vụ khách hàng', 'ent_id' => $enterprise_ids[1], 'skills' => 'Python, PyTorch, NLP'],
    ];

    foreach ($b2b_topics as $bt) {
        $exists = fetchOne("SELECT id FROM enterprise_topics WHERE title = ?", [$bt['title']]);
        if (!$exists) {
            $mock_vector = json_encode(['ai' => 1.0, 'python' => 1.0]);
            execute("INSERT INTO enterprise_topics (enterprise_id, title, description, skill_requirements, budget_sponsored, status, skills_vector, audit_status) 
                     VALUES (?, ?, 'Nghiên cứu và triển khai giải pháp thực tế tại doanh nghiệp.', ?, 5000000, 'active', ?, 'approved')", 
                     [$bt['ent_id'], $bt['title'], $bt['skills'], $mock_vector]);
        }
    }

    // 6.5 TẠO THÊM MỘT SỐ ĐỀ TÀI ĐỂ PHÂN BỔ
    $extra_topics = [
        "Xây dựng ứng dụng đặt xe công nghệ tối ưu hóa lộ trình",
        "Hệ thống quản lý chuỗi cung ứng nông sản bằng IoT",
        "Phát triển nền tảng E-Learning tích hợp AI Mentor"
    ];
    $extra_topic_ids = [$topic_id]; // Bao gồm cả đề tài Hero
    foreach ($extra_topics as $et_title) {
        $exists = fetchOne("SELECT id FROM topics WHERE title = ?", [$et_title]);
        if (!$exists) {
            execute("INSERT INTO topics (title, description, lecturer_id, type, status, max_slots, description_vector) 
                     VALUES (?, 'Mô tả đề tài mẫu dành cho sinh viên đại trà.', ?, 'thesis', 'approved', 10, ?)", 
                     [$et_title, $lecturer_ids[array_rand($lecturer_ids)], $mock_v]);
            $extra_topic_ids[] = lastId();
        } else {
            $extra_topic_ids[] = $exists['id'];
        }
    }

    // 7. TẠO DỮ LIỆU ĐÁM ĐÔNG (50 SINH VIÊN)
    $names = ['Nguyễn', 'Trần', 'Lê', 'Phạm', 'Hoàng', 'Phan', 'Vũ', 'Đặng', 'Bùi', 'Đỗ'];
    $middles = ['Văn', 'Thị', 'Minh', 'Đình', 'Hoàng', 'Thanh', 'Ngọc', 'Hữu'];
    $lasts = ['Anh', 'Bình', 'Chi', 'Dũng', 'Em', 'Giang', 'Hùng', 'Kiên', 'Linh', 'Nam', 'Phúc', 'Quân', 'Sơn', 'Tâm', 'Việt'];
    
    $skills_pool = [
        'ReactJS, Node.js, TypeScript, Docker',
        'Python, TensorFlow, Scikit-learn, Data Analysis',
        'Flutter, Firebase, UI/UX Design, Figma',
        'Java Spring Boot, MySQL, Microservices, AWS',
        'PHP Laravel, Vue.js, RESTful API, Redis',
        'C++, Embedded Systems, RTOS, IoT',
        'Unity, C#, Game Design, VR/AR'
    ];
    
    $expertise_pool = [
        'Web Development', 'Mobile Development', 'Artificial Intelligence', 
        'Cyber Security', 'Data Science', 'Cloud Computing', 'IoT Solutions'
    ];

    echo "Đang giả lập 50 sinh viên thực hiện quy trình & AI Profiles...<br>";
    for ($i = 2; $i <= 51; $i++) {
        $s_code = 'KTPM23' . str_pad($i, 5, '0', STR_PAD_LEFT);
        $full_name = $names[array_rand($names)] . ' ' . $middles[array_rand($middles)] . ' ' . $lasts[array_rand($lasts)];
        
        $s_user = fetchOne("SELECT id FROM users WHERE username = ?", [$s_code]);
        if (!$s_user) {
            $gpa = rand(250, 395) / 100;
            $cp = rand(70, 95);
            $creds = rand(120, 145);
            $skills = $skills_pool[array_rand($skills_pool)];
            $expertise = $expertise_pool[array_rand($expertise_pool)];
            $mock_ev = json_encode(array_fill(0, 5, rand(0, 100) / 100));

            execute("INSERT INTO users (username, password, full_name, email, role, class_name, thesis_eligible, gpa, conduct_points, credits_accumulated, total_credits_required, skills, expertise, expertise_vector) 
                     VALUES (?, ?, ?, ?, 'student', 'KTPM-K23', 1, ?, ?, ?, 150, ?, ?, ?)", 
                     [$s_code, password_hash('123456', PASSWORD_DEFAULT), $full_name, strtolower($s_code).'@student.ctut.edu.vn', $gpa, $cp, $creds, $skills, $expertise, $mock_ev]);
            $s_id = lastId();
            
            // Phân bổ trạng thái ngẫu nhiên để demo Dashboard
            $rand = rand(1, 10);
            $tid = $extra_topic_ids[array_rand($extra_topic_ids)];
            $lid = $lecturer_ids[array_rand($lecturer_ids)];

            if ($rand <= 4) { // 40% đã có đề tài
                execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, status, start_date) 
                         VALUES (?, ?, ?, 'approved', NOW())", [$s_id, $tid, $lid]);
            } elseif ($rand <= 7) { // 30% đang chờ duyệt
                execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, status) 
                         VALUES (?, ?, ?, 'pending')", [$s_id, $tid, $lid]);
            }
        }
    }

    // 8. AUDIT LOGS - Lịch sử hệ thống
    execute("INSERT INTO audit_logs (user_id, action, entity_type, entity_id, new_value) 
             VALUES (?, 'BATCH_SEEDING', 'system', 0, 'Khởi tạo dữ liệu chuyên nghiệp cho video demo')", 
             [$lecturer_ids[0]]);

    echo "<div class='card success'>
        <h3>🎯 HOÀN TẤT KHỞI TẠO</h3>
        <p>Hệ thống đã sẵn sàng cho Video Demo chuyên nghiệp:</p>
        <ul>
            <li>Tài khoản Sinh viên: <b>$vp_code / 123456</b></li>
            <li>Tài khoản Giảng viên: <b>GV001 / 123456</b></li>
            <li>Tài khoản Doanh nghiệp: <b>FPT / 123456</b></li>
            <li>Dữ liệu: 50 SV, 4 GV, 3 DN, 2 Đề tài B2B, Báo cáo tuần đầy đủ.</li>
        </ul>
        <p class='info'>Vui lòng đăng nhập để kiểm tra các tính năng AI Matchmaking và Giám sát tiến độ.</p>
    </div>";

} catch (Exception $e) {
    echo "<div class='card' style='border-left: 5px solid red;'>
        <b style='color:red;'>❌ LỖI HỆ THỐNG:</b><br>" . $e->getMessage() . "
    </div>";
}
?>

