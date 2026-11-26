<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

/**
 * DEMO DATA SEEDING SCRIPT v5.0 (Schema-Verified)
 * 
 * Schema confirmed from codebase analysis:
 *
 * users: id, username, password, full_name, email, role, gpa, class_name,
 *        credits_accumulated, thesis_eligible, skills, department, expertise,
 *        academic_rank, is_active, account_status, deleted_at
 *
 * topics: id, title, description, max_slots, type, lecturer_id, creator_id,
 *         approval_status, status, source, description_vector, created_at
 *
 * registrations: id, student_id, topic_id, lecturer_id, status,
 *                outline_status, final_submission_status, registration_date
 *
 * enterprise_topics: id, enterprise_id, title, description, skill_requirements,
 *                    budget_sponsored, status, audit_status, commitment_hash
 *
 * enterprise_internships: id, student_id, enterprise_id, topic_id, status, started_at
 *
 * weekly_reports: id, registration_id, week_number, report_paper, report_product,
 *                 file_path, status, created_at
 *
 * enterprise_weekly_reports: id, internship_id, week_number, report_paper,
 *                             report_product, file_path, status, created_at
 *
 * notifications: id, user_id, title, message, link, type, is_read
 *
 * ai_feedbacks: id, student_id, lecturer_id, rating, feedback_text
 */

require_once dirname(__DIR__) . '/config/db.php';

require_once __DIR__ . '/../config/destructive_guard.php';
require_destructive_db_guard();


echo "--- Demo Data Seeding v5.0 (Schema-Verified) ---\n";

try {
    // ── 1. Giảng viên hướng dẫn ──────────────────────────────────────────────
    $lecturer = fetchOne("SELECT id FROM users WHERE role = 'lecturer' LIMIT 1");
    if (!$lecturer) {
        execute("INSERT INTO users (username, password, full_name, email, role, academic_rank, department, is_active, account_status)
                 VALUES (?, ?, ?, ?, 'lecturer', 'TS', 'Kỹ thuật Phần mềm', 1, 'active')",
            ['gv_nguyen_va', password_hash('123456', PASSWORD_DEFAULT), 'TS. Nguyễn Văn A', 'nva@ctuet.edu.vn']);
        $lecturer_id = lastId();
        echo "  Created lecturer ID: $lecturer_id\n";
    } else {
        $lecturer_id = $lecturer['id'];
        echo "  Using existing lecturer ID: $lecturer_id\n";
    }

    // ── 2. Xóa tài khoản demo cũ ─────────────────────────────────────────────
    execute("DELETE FROM users WHERE username IN ('student_phuc', 'student_thao')");

    // ── 3. Sinh viên A - Phan Văn Phúc (Đồ án - thesis_eligible=1) ───────────
    execute("INSERT INTO users (username, password, full_name, email, role, gpa, class_name,
                                credits_accumulated, thesis_eligible, skills, department, is_active, account_status)
             VALUES (?, ?, ?, ?, 'student', ?, ?, ?, 1, ?, ?, 1, 'active')",
        ['student_phuc', password_hash('123456', PASSWORD_DEFAULT),
         'Phan Văn Phúc', 'phuc.pv@student.ctuet.edu.vn',
         3.85, 'DI20V7A1', 135, 'Python, TensorFlow, ReactJS, CNN', 'Kỹ thuật Phần mềm']);
    $student_phuc_id = lastId();
    echo "  Created student_phuc ID: $student_phuc_id\n";

    // ── 4. Sinh viên B - Lê Thị Thu Thảo (Thực tập - thesis_eligible=0) ──────
    execute("INSERT INTO users (username, password, full_name, email, role, gpa, class_name,
                                credits_accumulated, thesis_eligible, skills, department, is_active, account_status)
             VALUES (?, ?, ?, ?, 'student', ?, ?, ?, 0, ?, ?, 1, 'active')",
        ['student_thao', password_hash('123456', PASSWORD_DEFAULT),
         'Lê Thị Thu Thảo', 'thao.ltt@student.ctuet.edu.vn',
         3.62, 'DI20V7A2', 115, 'Flutter, Dart, Mobile, Firebase', 'Hệ thống Thông tin']);
    $student_thao_id = lastId();
    echo "  Created student_thao ID: $student_thao_id\n";

    // ── 5. Đề tài Đồ án cho Phúc ─────────────────────────────────────────────
    execute("INSERT INTO topics (title, description, max_slots, type, lecturer_id,
                                 approval_status, status, source)
             VALUES (?, ?, 1, 'thesis', ?, 'approved', 'open', 'lecturer')",
        ['Phát hiện Deepfake bằng mạng Neuron tích chập (CNN)',
         'Phát triển hệ thống nhận diện video giả mạo sử dụng học sâu (CNN). Yêu cầu: Python, TensorFlow, ReactJS.',
         $lecturer_id]);
    $topic_phuc_id = lastId();
    echo "  Created thesis topic ID: $topic_phuc_id\n";

    // ── 6. Đăng ký cho Phúc ──────────────────────────────────────────────────
    execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, status,
                                        outline_status, final_submission_status, registration_date)
             VALUES (?, ?, ?, 'approved', 'approved', 'submitted', NOW())",
        [$student_phuc_id, $topic_phuc_id, $lecturer_id]);
    $reg_phuc_id = lastId();
    echo "  Created registration ID: $reg_phuc_id\n";

    // ── 7. Báo cáo tuần cho Phúc (5 tuần) ────────────────────────────────────
    for ($i = 1; $i <= 5; $i++) {
        execute("INSERT INTO weekly_reports (registration_id, week_number, report_paper, report_product, status)
                 VALUES (?, ?, ?, ?, 'approved')",
            [$reg_phuc_id, $i, "Báo cáo tuần $i: nghiên cứu và phân tích tài liệu",
             "Tài liệu tổng hợp và sơ đồ thiết kế hệ thống"]);
    }
    echo "  Created 5 weekly reports for student_phuc\n";

    // ── 7b. Khởi tạo 4 Trạm tiến độ (Milestones) cho Phúc ────────────────────
    $milestones = [
        ['name' => 'Bảo vệ Đề cương', 'order' => 1, 'status' => 'approved'],
        ['name' => 'Báo cáo Tiến độ', 'order' => 2, 'status' => 'pending'],
        ['name' => 'Source Code',     'order' => 3, 'status' => 'pending'],
        ['name' => 'Bản hoàn chỉnh',  'order' => 4, 'status' => 'pending']
    ];
    foreach ($milestones as $m) {
        execute("INSERT INTO thesis_milestones (student_id, reg_id, phase_name, phase_order, status, created_at)
                 VALUES (?, ?, ?, ?, ?, NOW())",
            [$student_phuc_id, $reg_phuc_id, $m['name'], $m['order'], $m['status']]);
    }
    echo "  Created 4 academic milestones for student_phuc (Trạm 2: Báo cáo Tiến độ)\n";

    // ── 8. Doanh nghiệp mẫu - dùng bảng 'enterprises' (không phải 'users') ──
    // enterprise_topics.enterprise_id FK -> enterprises.id
    $existing_ent = fetchOne("SELECT id FROM enterprises LIMIT 1");
    if ($existing_ent) {
        $ent_id = $existing_ent['id'];
        echo "  Using existing enterprise ID: $ent_id\n";
    } else {
        execute("INSERT INTO enterprises (name, tax_code, email, address, is_verified, trust_score)
                 VALUES (?, ?, ?, ?, 1, 80)",
            ['FPT Software Cần Thơ', '0101248141-DEMO', 'cantho.demo@fpt.com.vn', 'Cần Thơ']);
        $ent_id = lastId();
        echo "  Created enterprise ID: $ent_id\n";
    }

    // ── 9. Đề tài Thực tập cho Thảo (B2B) ───────────────────────────────────
    execute("INSERT INTO enterprise_topics (enterprise_id, title, description, skill_requirements, budget_sponsored, status, audit_status)
             VALUES (?, ?, ?, ?, ?, 'active', 'approved')",
        [$ent_id,
         'Thực tập Phát triển Mobile App tại FPT Software',
         'Tham gia dự án ví điện tử cho thị trường Nhật Bản. Được hỗ trợ thiết bị và lương thực tập.',
         'Flutter, Dart, Mobile, Firebase',
         5000000]);
    $ent_topic_id = lastId();
    echo "  Created enterprise topic ID: $ent_topic_id\n";

    // ── 10. Internship record cho Thảo ───────────────────────────────────────
    execute("INSERT INTO enterprise_internships (student_id, enterprise_id, topic_id, status)
             VALUES (?, ?, ?, 'ongoing')",
        [$student_thao_id, $ent_id, $ent_topic_id]);
    $internship_id = lastId();
    echo "  Created internship ID: $internship_id\n";

    // ── 11. Nhật ký thực tập cho Thảo (7 tuần, B2B) ─────────────────────────
    for ($i = 1; $i <= 7; $i++) {
        execute("INSERT INTO enterprise_weekly_reports (internship_id, week_number, report_paper, report_product, status)
                 VALUES (?, ?, ?, ?, 'approved')",
            [$internship_id, $i,
             "Tuần $i: Lập trình module ví điện tử và tích hợp API thanh toán",
             "Source code module $i đã được merge vào nhánh develop"]);
    }
    echo "  Created 7 enterprise weekly reports for student_thao\n";

    // ── 12. Thông báo cho Phúc ────────────────────────────────────────────────
    execute("INSERT INTO notifications (user_id, title, message, link, type, is_read)
             VALUES (?, ?, ?, ?, ?, 0)",
        [$student_phuc_id, 'Báo cáo được duyệt',
         'Giảng viên đã duyệt báo cáo Tuần 5 của bạn. Tiếp tục phát huy!',
         'submissions.php', 'success']);
    echo "  Created notification for student_phuc\n";

    // ── 13. AI Feedback cho Phúc (schema: student_id, topic_id, prompt_text, is_relevant) ────
    execute("INSERT INTO ai_feedbacks (student_id, topic_id, prompt_text, is_relevant)
             VALUES (?, ?, ?, 1)",
        [$student_phuc_id, $topic_phuc_id,
         'Đề tài CNN phát hiện Deepfake rất phù hợp với định hướng AI của giảng viên.']);
    echo "  Created AI feedback for student_phuc\n";

    echo "\n========================================\n";
    echo "  DONE: Demo data seeded successfully!\n";
    echo "========================================\n";
    echo "  Account 1 (Thesis/Đồ án):\n";
    echo "    Username: student_phuc\n";
    echo "    Password: 123456\n";
    echo "  Account 2 (Internship/Thực tập):\n";
    echo "    Username: student_thao\n";
    echo "    Password: 123456\n";
    echo "========================================\n";

} catch (Exception $e) {
    echo "\n  ERROR: " . $e->getMessage() . "\n";
    echo "  Trace: " . $e->getTraceAsString() . "\n";
}
