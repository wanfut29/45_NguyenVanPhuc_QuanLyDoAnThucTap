<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../controllers/EnterpriseController.php';

use App\Controllers\EnterpriseController;

/**
 * Demo / Verification script for B2B Portal
 */

try {
    $enterpriseController = new EnterpriseController($conn);

    echo "--- 1. Testing postTopic ---\n";
    $topicData = [
        'title' => 'Phát triển AI Chatbot cho Doanh nghiệp',
        'description' => 'Xây dựng hệ thống chatbot hỗ trợ khách hàng đa kênh.',
        'skills_required' => 'Python, NLP, React',
        'budget' => 5000000
    ];
    // Giả sử enterprise_id = 1 đã tồn tại trong DB (Cần tạo records trước khi chạy thực tế)
    // $topicId = $enterpriseController->postTopic(1, $topicData);
    // echo "Topic created with ID: $topicId\n\n";

    echo "--- 2. Testing searchTalent ---\n";
    $results = $enterpriseController->searchTalent('Python');
    echo "Found " . count($results) . " students with 'Python' skill.\n\n";

    echo "--- 3. Testing evaluateAndSign ---\n";
    // $success = $enterpriseController->evaluateAndSign(1, 9.5, 'Excellent performance', 'SECRET_PRIVATE_KEY_123');
    // if ($success) echo "Internship evaluated and signed successfully.\n";

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
