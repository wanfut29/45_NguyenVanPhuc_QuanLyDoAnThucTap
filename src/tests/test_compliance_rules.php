<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../services/EligibilityChecker.php';
require_once __DIR__ . '/../services/GradeCalculator.php';
require_once __DIR__ . '/../services/RequestChangeValidator.php';
require_once __DIR__ . '/../services/ComplianceFinalChecker.php';

echo "--- KIỂM TRA COMPLIANCE (QUYẾT ĐỊNH 339/QĐ-ĐHKTCN) ---\n\n";

// 1. Test Eligibility
$checker = new \App\Services\EligibilityChecker();
echo "1. Kiểm tra phân luồng (Eligibility):\n";
$tests = [
    ['gpa' => 3.5, 'conduct' => 90, 'desc' => 'GPA cao, Rèn luyện tốt'],
    ['gpa' => 2.5, 'conduct' => 70, 'desc' => 'GPA trung bình, Rèn luyện khá'],
    ['gpa' => 2.0, 'conduct' => 60, 'desc' => 'Không đủ điều kiện'],
];

foreach ($tests as $t) {
    $type = $checker->checkRegistrationType($t['gpa'], $t['conduct']);
    echo " - [{$t['desc']}]: GPA={$t['gpa']}, RL={$t['conduct']} => Kết quả: $type\n";
}

// 2. Test Grading & Anomaly
$calculator = new \App\Services\GradeCalculator();
echo "\n2. Kiểm tra chấm điểm & Độ lệch (Grading & Anomaly):\n";

try {
    echo " - Trường hợp hợp lệ:\n";
    $tp3 = [8.5, 9.0, 8.0, 8.5]; 
    $score = $calculator->calculateFinalGrade(9.0, 8.5, $tp3);
    echo "   => Điểm cuối cùng: $score\n";

    echo " - Trường hợp sai lệch (Lệch > 2.0):\n";
    $tp3_bad = [9.5, 7.0, 8.5, 8.0]; 
    $calculator->calculateFinalGrade(9.0, 8.5, $tp3_bad);
} catch (Exception $e) {
    echo "   => Chặn thành công: " . $e->getMessage() . "\n";
}

// 3. Test Deadline (Điều 6)
$deadlineValidator = new \App\Services\RequestChangeValidator();
echo "\n3. Kiểm tra thời hạn đổi đề tài (Deadline):\n";

try {
    echo " - Trường hợp trong hạn (5 ngày):\n";
    $approvedAt = date('Y-m-d H:i:s', strtotime('-5 days'));
    $deadlineValidator->validateChangeDeadline($approvedAt);
    echo "   => Hợp lệ.\n";

    echo " - Trường hợp quá hạn (25 ngày):\n";
    $oldApprovedAt = date('Y-m-d H:i:s', strtotime('-25 days'));
    $deadlineValidator->validateChangeDeadline($oldApprovedAt);
} catch (Exception $e) {
    echo "   => Chặn thành công: " . $e->getMessage() . "\n";
}

// 4. Test Final Compliance (Điều 14 & Phụ lục III)
$finalChecker = new \App\Services\ComplianceFinalChecker($conn);
echo "\n4. Kiểm tra định dạng & Đạo văn (Final Compliance):\n";

try {
    echo " - Kiểm tra định dạng (Sai Font):\n";
    $finalChecker->validateDocumentFormat(['font_name' => 'Arial', 'page_size' => 'A4']);
} catch (Exception $e) {
    echo "   => Chặn thành công: " . $e->getMessage() . "\n";
}

echo " - Kiểm tra đạo văn (Giả lập 35%):\n";
$finalChecker->processPlagiarismResult(1, 0.35);
echo "   => Đã xử lý logic đạo văn (Database update).\n";
