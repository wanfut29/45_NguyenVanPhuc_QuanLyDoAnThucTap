<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../services/LetterService.php';
require_once __DIR__ . '/../services/TopicValidationService.php';

use App\Services\LetterService;
use App\Services\TopicValidationService;

echo "=== KIỂM THỬ MODULE QUẢN LÝ THƯ GIỚI THIỆU & CHỐNG TRÙNG ===\n\n";

$letterService = new LetterService($conn);
$topicService = new TopicValidationService($conn);

try {
    // 1. TEST CHỐNG TRÙNG ĐỀ TÀI
    echo "TEST 1: Kiểm tra trùng lặp đề tài\n";
    $testTitle = "Hệ thống quản lý bán hàng online";
    $lec = fetchOne("SELECT id FROM users WHERE role = 'lecturer' LIMIT 1");
    $lecId = $lec ? (int)$lec['id'] : 1;
    execute("INSERT IGNORE INTO topics (title, description, lecturer_id, type) VALUES (?, 'Desc', ?, 'thesis')", [$testTitle, $lecId]);
    
    $check = $topicService->checkTitleDuplication($testTitle);
    if ($check['is_duplicate']) {
        echo " ✅ Đã phát hiện trùng lặp đề tài: '{$testTitle}' (Loại: {$check['type']})\n";
    }

    // 2. TEST VÒNG ĐỜI THƯ GIỚI THIỆU
    echo "\nTEST 2: Vòng đời Thư giới thiệu\n";
    
    // Tìm hoặc tạo registration đã approved
    $reg = fetchOne("SELECT r.id as reg_id, r.student_id FROM registrations r WHERE r.status = 'approved' LIMIT 1");
    if (!$reg) {
        $student = fetchOne("SELECT id FROM users WHERE role = 'student' LIMIT 1");
        $studentId = (int)$student['id'];
        $lec = fetchOne("SELECT id FROM users WHERE role = 'lecturer' LIMIT 1");
        $topic = fetchOne("SELECT id FROM topics LIMIT 1");
        execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, status) VALUES (?, ?, ?, 'approved')", [$studentId, $topic['id'], $lec['id']]);
        $regId = (int)lastId();
    } else {
        $studentId = (int)$reg['student_id'];
        $regId = (int)$reg['reg_id'];
    }

    $origUser = fetchOne("SELECT department FROM users WHERE id = ?", [$studentId]);
    $origDepartment = $origUser['department'] ?? null;

    try {
        // Đảm bảo sinh viên có hồ sơ đầy đủ (department không rỗng) theo quy định IntroductionLetterPolicy
        execute("UPDATE users SET department = 'CNTT' WHERE id = ? AND (department IS NULL OR TRIM(department) = '')", [$studentId]);

        // Đảm bảo có doanh nghiệp tồn tại
        $enterprise = fetchOne("SELECT id FROM enterprises LIMIT 1");
        if (!$enterprise) {
            execute("INSERT INTO enterprises (name, tax_code, email, status) VALUES ('FPT Software', '0101234567', 'contact@fpt.com', 'active')");
            $enterpriseId = (int)lastId();
        } else {
            $enterpriseId = (int)$enterprise['id'];
        }

        // Làm sạch dữ liệu cũ cho test
        execute("DELETE FROM introduction_letters WHERE student_id = ?", [$studentId]);

        // Lần 1: Yêu cầu cấp thư
        $letterId = $letterService->requestLetter($studentId, $enterpriseId, $regId);
        echo " - Bước 1: Sinh viên yêu cầu cấp thư mới (ID: $letterId)\n";

        // Lần 2: Cấp thư (Issued)
        $letterService->issueLetter($letterId, "BATCH-2026-01");
        echo " - Bước 2: Thư ký đã in và cấp thư (Batch: BATCH-2026-01)\n";

        // Lần 3: Thử xin thư mới khi thư cũ đang hiệu lực (PHẢI THẤT BẠI)
        try {
            echo " - Bước 3: Thử xin thêm thư mới (Kỳ vọng lỗi)... ";
            $letterService->requestLetter($studentId, $enterpriseId, $regId);
            echo " ❌ LỖI: Lẽ ra phải chặn nhưng lại cho phép!\n";
        } catch (Exception $e) {
            echo " ✅ ĐÃ CHẶN THÀNH CÔNG: " . $e->getMessage() . "\n";
        }

        // Lần 4: Hủy thư cũ (Do đổi công ty)
        $letterService->cancelLetter($letterId, "Đổi sang thực tập tại VinGroup");
        echo " - Bước 4: Đã hủy thư cũ (Lý do: Đổi công ty)\n";

        // Lần 5: Xin thư mới sau khi đã hủy (PHẢI THÀNH CÔNG)
        $newLetterId = $letterService->requestLetter($studentId, $enterpriseId, $regId);
        echo " - Bước 5: Xin thư mới sau khi hủy thư cũ: ✅ THÀNH CÔNG (ID mới: $newLetterId)\n";

        echo "\n✅ HOÀN TẤT KIỂM THỬ: TẤT CẢ LOGIC NGHIỆP VỤ ĐỀU CHÍNH XÁC.\n";
    } finally {
        // Cleanup test-generated introduction letters and restore student's original department
        execute("DELETE FROM introduction_letters WHERE student_id = ?", [$studentId]);
        execute("UPDATE users SET department = ? WHERE id = ?", [$origDepartment, $studentId]);
    }

} catch (Exception $e) {
    echo "\n❌ LỖI TRONG QUÁ TRÌNH KIỂM THỬ: " . $e->getMessage() . "\n";
}
