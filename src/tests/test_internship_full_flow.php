<?php
// Tự động phát hiện môi trường (Browser vs CLI)
$is_browser = php_sapi_name() !== 'cli';
if ($is_browser) echo "<pre style='background:#1a1a1a; color:#00ff00; padding:20px; border-radius:10px; line-height:1.6;'>";

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../services/EligibilityChecker.php';
require_once __DIR__ . '/../controllers/EnterpriseController.php';
require_once __DIR__ . '/../services/GradeCalculator.php';
require_once __DIR__ . '/../services/ComplianceFinalChecker.php';

use App\Services\EligibilityChecker;
use App\Controllers\EnterpriseController;
use App\Services\GradeCalculator;
use App\Services\ComplianceFinalChecker;

echo "=== HỆ THỐNG KIỂM THỬ LUỒNG THỰC TẬP TỐT NGHIỆP (TTTN) ===\n\n";

$exitCode = 0;
$createdStudentId = 0;
$createdTopicId = 0;
$createdEntTopicId = 0;
$createdRegId = 0;
$createdIntId = 0;
$createdEnt = false;
try {
    // 1. CHUẨN BỊ DỮ LIỆU GIẢ LẬP
    $student = fetchOne("SELECT * FROM users WHERE username = 'student_thao'");
    if (!$student) {
        $pw = password_hash('SyntheticStudent@2026', PASSWORD_DEFAULT);
        execute(
            "INSERT INTO users (username, password, full_name, email, role, gpa, conduct_points, credits_accumulated, thesis_eligible, is_active, is_deleted, account_status) VALUES ('student_thao', ?, 'Nguyễn Thị Thảo (Synthetic)', 'student_thao_syn@student.ctuet.edu.vn', 'student', 3.20, 88, 130, 1, 1, 0, 'active')",
            [$pw]
        );
        $createdStudentId = (int)$conn->lastInsertId();
        $student = fetchOne("SELECT * FROM users WHERE id = ?", [$createdStudentId]);
    }
    $lecturerRow = fetchOne("SELECT id FROM users WHERE role = 'lecturer' AND is_deleted = 0 ORDER BY id ASC LIMIT 1");
    $lecturerId = (int)($lecturerRow['id'] ?? 1);

    // Tạo một doanh nghiệp mẫu nếu chưa có
    $existingEnt = fetchOne("SELECT id FROM enterprises WHERE tax_code = '0101248141'");
    if (!$existingEnt) {
        execute("INSERT INTO enterprises (name, tax_code, email, status) VALUES (?, ?, ?, ?)", 
                ['FPT Software', '0101248141', 'hr@fpt.com.vn', 'active']);
        $createdEnt = true;
        $existingEnt = fetchOne("SELECT id FROM enterprises WHERE tax_code = '0101248141'");
    }
    $enterpriseId = $existingEnt['id'];

    echo "BƯỚC 1: KIỂM TRA ĐIỀU KIỆN TIÊN QUYẾT\n";
    $checker = new EligibilityChecker();
    $gpa = (float)$student['gpa'];
    $conduct = (int)($student['conduct_points'] ?? 85); // Mặc định 85 nếu chưa có
    
    $allowedType = $checker->checkRegistrationType($gpa, $conduct);
    echo " - Sinh viên: {$student['full_name']} (GPA: $gpa, RL: $conduct)\n";
    echo " - Loại hình cho phép: " . strtoupper($allowedType) . "\n";

    if ($allowedType === 'none') {
        throw new Exception("Sinh viên không đủ điều kiện thực tập.");
    }

    echo "\nBƯỚC 2: DOANH NGHIỆP ĐĂNG ĐỀ TÀI & SINH VIÊN ĐĂNG KÝ\n";
    $controller = new EnterpriseController($conn);
    $entTopicId = (int)$controller->postTopic((int)$enterpriseId, [
        'title' => 'Phát triển Module AI cho Smart-Thesis',
        'description' => 'Ứng dụng NLP để phân tích đề tài khóa luận.',
        'skills_required' => 'Python, PHP, MySQL',
        'budget' => 2000000
    ]);
    $createdEntTopicId = $entTopicId;
    execute(
        "INSERT INTO topics (title, description, lecturer_id, type, status, approval_status) VALUES (?, ?, ?, 'internship', 'open', 'approved')",
        ['Phát triển Module AI cho Smart-Thesis', 'Ứng dụng NLP để phân tích đề tài khóa luận.', $lecturerId]
    );
    $topicId = (int)$conn->lastInsertId();
    $createdTopicId = $topicId;
    echo " - Đã tạo đề tài doanh nghiệp ID: $entTopicId (Academic Topic ID: $topicId)\n";

    // Giả lập đăng ký (Thêm vào bảng registrations)
    execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, status, registration_date) VALUES (?, ?, ?, 'approved', NOW())", 
            [$student['id'], $topicId, $lecturerId]);
    $createdRegId = (int)$conn->lastInsertId();
    $registrationId = $createdRegId;
    echo " - Sinh viên đã đăng ký thành công. Registration ID: $registrationId\n";

    echo "\nBƯỚC 3: QUÁ TRÌNH THỰC TẬP (BÁO CÁO HÀNG TUẦN)\n";
    for ($i = 1; $i <= 2; $i++) {
        execute("INSERT INTO weekly_reports (registration_id, week_number, report_product, status) VALUES (?, ?, ?, 'approved')", 
                [$registrationId, $i, "Hoàn thành báo cáo tuần $i"]);
        echo " - Đã nộp báo cáo tuần $i.\n";
    }

    echo "\nBƯỚC 4: DOANH NGHIỆP CHẤM ĐIỂM & KÝ SỐ\n";
    // Tạo bản ghi thực tập trong enterprise_internships
    execute("INSERT INTO enterprise_internships (student_id, enterprise_id, topic_id) VALUES (?, ?, ?)", 
            [$student['id'], $enterpriseId, $entTopicId]);
    $internshipId = $conn->lastInsertId();
    $createdIntId = (int)$internshipId;

    $score = 9.0;
    $comment = "Sinh viên năng động, kỹ năng lập trình tốt.";
    $privateKey = "ENTERPRISE_SECURE_KEY_2026";
    
    $success = $controller->evaluateAndSign((int)$internshipId, $score, $comment, $privateKey);
    if ($success) {
        $signedRecord = fetchOne("SELECT digital_signature_hash FROM enterprise_internships WHERE id = ?", [$internshipId]);
        echo " - Doanh nghiệp đã chấm điểm: $score\n";
        echo " - Chữ ký số bảo mật: " . substr($signedRecord['digital_signature_hash'], 0, 20) . "...\n";
    }

    echo "\nBƯỚC 5: KIỂM ĐỊNH CUỐI CÙNG (COMPLIANCE)\n";
    $finalChecker = new ComplianceFinalChecker($conn);
    
    // Giả lập kiểm tra đạo văn 15% (Hợp lệ)
    echo " - Đang quét đạo văn...\n";
    $finalChecker->processPlagiarismResult((int)$registrationId, 0.15);
    
    $finalStatus = fetchOne("SELECT status FROM registrations WHERE id = ?", [$registrationId])['status'];
    echo " - Trạng thái hồ sơ cuối cùng: " . strtoupper($finalStatus) . "\n";

    echo "\n✅ KẾT THÚC KIỂM THỬ: LUỒNG THỰC TẬP HOÀN TẤT THÀNH CÔNG.\n";

} catch (Exception $e) {
    $exitCode = 1;
    echo "\n❌ LỖI KIỂM THỬ: " . $e->getMessage() . "\n";
} finally {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    if ($createdIntId > 0) {
        try { execute("DELETE FROM enterprise_weekly_reports WHERE internship_id = ?", [$createdIntId]); } catch (Throwable $e) {}
        try { execute("DELETE FROM enterprise_evaluations WHERE internship_id = ?", [$createdIntId]); } catch (Throwable $e) {}
        try { execute("DELETE FROM enterprise_internships WHERE id = ?", [$createdIntId]); } catch (Throwable $e) {}
    }
    if ($createdRegId > 0) {
        try { execute("DELETE FROM weekly_reports WHERE registration_id = ?", [$createdRegId]); } catch (Throwable $e) {}
        try { execute("DELETE FROM audit_logs WHERE entity_id = ?", [$createdRegId]); } catch (Throwable $e) {}
        try { execute("DELETE FROM registrations WHERE id = ?", [$createdRegId]); } catch (Throwable $e) {}
    }
    if ($createdTopicId > 0) {
        try { execute("DELETE FROM topic_offerings WHERE topic_id = ?", [$createdTopicId]); } catch (Throwable $e) {}
        try { execute("DELETE FROM topics WHERE id = ?", [$createdTopicId]); } catch (Throwable $e) {}
    }
    if ($createdEntTopicId > 0) {
        try { execute("DELETE FROM enterprise_topics WHERE id = ?", [$createdEntTopicId]); } catch (Throwable $e) {}
    }
    if ($createdEnt) {
        try { execute("DELETE FROM enterprises WHERE tax_code = '0101248141'"); } catch (Throwable $e) {}
    }
    if ($createdStudentId > 0) {
        try { execute("DELETE FROM notifications WHERE user_id = ?", [$createdStudentId]); } catch (Throwable $e) {}
        try { execute("DELETE FROM users WHERE id = ?", [$createdStudentId]); } catch (Throwable $e) {}
    }
}
if ($is_browser) echo "</pre>";
exit($exitCode);
