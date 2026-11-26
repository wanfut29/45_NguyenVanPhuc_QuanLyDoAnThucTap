<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

/**
 * api/bench_endpoint.php
 * 
 * CLI benchmark fixture only; direct HTTP access is explicitly denied.
 * Endpoint dành riêng cho Benchmarking chuyên nghiệp.
 * Loại bỏ session locking để đo lường khả năng xử lý song song thực tế của CPU/DB.
 */

header('Content-Type: application/json; charset=utf-8');

require_once '../config/db.php';
require_once '../services/AIMatchMaker.php';
require_once '../services/DataRedactionService.php';

// Giả lập ID sinh viên cố định để tránh overhead auth trong benchmark
$studentId = 74; 

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $limit = isset($input['limit']) ? (int)$input['limit'] : 5;
    $rawInput = $input['text'] ?? 'PHP MySQL Development';
    $type = $input['type'] ?? 'topics';

    $redactionService = new DataRedactionService();
    $matchMaker = new AIMatchMaker();

    // Xử lý logic thực tế
    $safeInput = $redactionService->redact($rawInput);
    if ($type === 'topics') {
        $suggestions = $matchMaker->suggestTopics($studentId, $safeInput, $limit);
    } else {
        $suggestions = $matchMaker->suggestLecturers($studentId, $safeInput, $limit);
    }

    echo json_encode([
        'status' => 'success',
        'count' => count($suggestions)
    ]);
} catch (Throwable $e) {
    error_log("[Bench Endpoint Error] " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Lỗi hệ thống khi thực thi benchmark.']);
}
