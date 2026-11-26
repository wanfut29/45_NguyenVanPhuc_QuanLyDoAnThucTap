<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once 'c:/xampp/htdocs/ThesisWeb/config/db.php';

// 1. Give some registrations outline files if missing
$regs = fetchAll("SELECT id FROM registrations WHERE outline_file IS NULL OR outline_file = '' LIMIT 10");
$sample_files = ['outline_cloud_computing.pdf', 'thesis_blockchain_v1.docx', 'research_ai_ethics.pdf', 'security_iot_draft.pdf'];

foreach ($regs as $idx => $r) {
    $file = $sample_files[$idx % count($sample_files)];
    execute("UPDATE registrations SET outline_file = ? WHERE id = ?", [$file, $r['id']]);
}

// 2. Set some to PASSED (Safe)
$passed_regs = fetchAll("SELECT id FROM registrations WHERE outline_file IS NOT NULL AND outline_file != '' LIMIT 5");
foreach ($passed_regs as $r) {
    $score = rand(2, 12);
    $report = "Hệ thống AI Gemini 1.5 PRO đã phân tích toàn bộ nội dung đề cương.\n\n" .
              "**Kết quả:** Độ tương đồng cực thấp ($score%).\n" .
              "**Nhận xét:** Nội dung có tính học thuật cao, trích dẫn đúng quy chuẩn APA. Các đoạn văn bản có cấu trúc tự nhiên, không có dấu hiệu sao chép từ các nguồn công khai.\n" .
              "**Kết luận:** HỢP LỆ.";
    execute("UPDATE registrations SET plagiarism_score = ?, plagiarism_status = 'passed', plagiarism_report = ? WHERE id = ?", [$score, $report, $r['id']]);
}

// 3. Set some to FAILED (Alert)
$failed_regs = fetchAll("SELECT id FROM registrations WHERE outline_file IS NOT NULL AND outline_file != '' AND plagiarism_status IS NULL LIMIT 2");
foreach ($failed_regs as $r) {
    $score = rand(45, 85);
    $report = "CẢNH BÁO: Phát hiện trùng lặp nghiêm trọng ($score%) với các nguồn tài liệu trực tuyến.\n\n" .
              "**Các đoạn nghi vấn:**\n" .
              "- Chương 1: Trùng khớp 80% với bài báo 'Future of AI 2023' trên IEEE.\n" .
              "- Chương 2: Cấu trúc câu giống hệt một luận văn thạc sĩ tại Đại học Stanford (2021).\n" .
              "**Kết luận:** VI PHẠM TÍNH TOÀN VẸN. Cần yêu cầu sinh viên giải trình hoặc viết lại.";
    execute("UPDATE registrations SET plagiarism_score = ?, plagiarism_status = 'failed', plagiarism_report = ? WHERE id = ?", [$score, $report, $r['id']]);
}

// 4. Leave some as PENDING (for batch scan demo)
// They will naturally be pending if they have outline_file but plagiarism_status IS NULL

echo "Integrity demo data initialized.\n";
?>
