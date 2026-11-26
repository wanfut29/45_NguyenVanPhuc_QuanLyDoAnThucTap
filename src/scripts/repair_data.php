<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once __DIR__ . '/../config/db.php';

echo "REPAIRING DATA...\n";

// 1. Tìm các đăng ký Pending có giảng viên không tồn tại
$invalid_regs = fetchAll("
    SELECT r.id, r.lecturer_id, r.topic_id 
    FROM registrations r 
    WHERE r.status = 'pending' 
      AND NOT EXISTS (SELECT 1 FROM users u WHERE u.id = r.lecturer_id)
");

echo "Found " . count($invalid_regs) . " invalid registrations.\n";

$valid_lecs = [10, 11, 12, 13, 14, 15]; // Các ID giảng viên hợp lệ đã tìm thấy

$i = 0;
foreach ($invalid_regs as $r) {
    $newLecId = $valid_lecs[$i % count($valid_lecs)];
    
    // Cập nhật Registration
    execute("UPDATE registrations SET lecturer_id = ? WHERE id = ?", [$newLecId, $r['id']]);
    
    // Cập nhật Topic tương ứng (nếu Topic cũng sai lecturer_id)
    execute("UPDATE topics SET lecturer_id = ? WHERE id = ?", [$newLecId, $r['topic_id']]);
    
    echo "Updated Reg {$r['id']} to Lecturer $newLecId\n";
    $i++;
}

echo "REPAIR COMPLETE.\n";
