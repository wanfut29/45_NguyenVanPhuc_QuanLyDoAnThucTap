<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

/**
 * api/ai_suggest_bench.php
 * 
 * CLI benchmark fixture only; direct HTTP access is explicitly denied.
 * Phiên bản Benchmark chuyên dụng:
 * 1. Cho phép giả lập nhiều Session ID khác nhau qua Header để tránh Session Locking.
 * 2. Giữ nguyên logic xử lý DB + AI MatchMaker của hệ thống thực.
 */

header('Content-Type: application/json; charset=utf-8');

require_once '../config/db.php';
require_once '../services/AIMatchMaker.php';
require_once '../services/DataRedactionService.php';

// Bypass session locking by using a custom header if provided
$benchSession = $_SERVER['HTTP_X_BENCH_SESSION'] ?? null;
if ($benchSession) {
    session_id($benchSession);
}
session_start();

// Mock login state for benchmark
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 74; // Demo student
}

$studentId = $_SESSION['user_id'];

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $limit = isset($input['limit']) ? (int)$input['limit'] : 5;
    $rawInput = $input['text'] ?? 'Xây dựng web PHP';
    $type = $input['type'] ?? 'topics';

    $redactionService = new DataRedactionService();
    $matchMaker = new AIMatchMaker();

    $safeInput = $redactionService->redact($rawInput);
    if ($type === 'topics') {
        $suggestions = $matchMaker->suggestTopics($studentId, $safeInput, $limit);
    } else {
        $suggestions = $matchMaker->suggestLecturers($studentId, $safeInput, $limit);
    }

    echo json_encode([
        'status' => 'success',
        'session_id' => session_id(),
        'data_count' => count($suggestions)
    ]);

} catch (Throwable $e) {
    error_log("[AI Suggest Bench Error] " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Lỗi hệ thống khi benchmark gợi ý AI.']);
}
