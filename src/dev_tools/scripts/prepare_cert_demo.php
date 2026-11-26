<?php
// Legacy fixture writer must never be an HTTP grading bypass.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit('Not Found'); }
require_once 'c:/xampp/htdocs/ThesisWeb/config/db.php';

try {
    $student_code = 'KTPM2300001';
    $user = fetchOne("SELECT id FROM users WHERE username = ?", [$student_code]);
    
    if (!$user) {
        die("Không tìm thấy sinh viên demo.");
    }
    
    $reg = fetchOne("SELECT id FROM registrations WHERE student_id = ? ORDER BY id DESC LIMIT 1", [$user['id']]);
    
    if (!$reg) {
        die("Sinh viên chưa có đơn đăng ký đề tài.");
    }
    
    // 1. Cập nhật trạng thái registration sang 'graded'
    execute("UPDATE registrations SET status = 'graded' WHERE id = ?", [$reg['id']]);
    
    // 2. Thêm dữ liệu điểm mẫu nếu chưa có
    $exists = fetchOne("SELECT id FROM grades WHERE registration_id = ?", [$reg['id']]);
    if (!$exists) {
        execute("INSERT INTO grades (registration_id, pre_defense_score, supervisor_score, examiner_score, council_score, final_score, council_remark) 
                 VALUES (?, 9.0, 9.5, 8.5, 9.0, 9.1, 'Đề tài có tính thực tiễn cao, áp dụng công nghệ mới xuất sắc.')", 
                 [$reg['id']]);
    } else {
        execute("UPDATE grades SET final_score = 9.1, council_remark = 'Cập nhật demo: Đề tài xuất sắc.' WHERE registration_id = ?", [$reg['id']]);
    }
    
    // 3. Thêm review để có chữ ký số
    $review_exists = fetchOne("SELECT id FROM reviews WHERE registration_id = ?", [$reg['id']]);
    if (!$review_exists) {
        $sig = hash('sha256', 'CERT_' . $reg['id'] . '_' . time());
        execute("INSERT INTO reviews (registration_id, lecturer_id, digital_signature, signed_at) 
                 VALUES (?, 1, ?, NOW())", [$reg['id'], $sig]);
    }

    echo "✅ Đã chuẩn bị dữ liệu DEMO cho sinh viên KTPM2300001 thành công!";
    
} catch (Exception $e) {
    echo "❌ Lỗi: " . $e->getMessage();
}
?>
