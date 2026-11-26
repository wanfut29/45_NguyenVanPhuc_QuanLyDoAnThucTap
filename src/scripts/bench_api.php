<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

/**
 * scripts/bench_api.php
 * 
 * Thử nghiệm hiệu năng API nội bộ (Internal Benchmark)
 * Chạy trực tiếp qua trình duyệt hoặc CLI.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../services/AIMatchMaker.php';
require_once __DIR__ . '/../services/DataRedactionService.php';

set_time_limit(0); // Cho phép chạy lâu hơn mặc định (30s)
ini_set('memory_limit', '512M'); // Tăng bộ nhớ nếu cần

// Giả lập session sinh viên
$studentId = 74; 
$totalRequests = isset($_GET['n']) ? (int)$_GET['n'] : 100;
$limit = 5;
$inputText = "PHP MySQL Web Development";

echo "<h2>API Internal Benchmark</h2>";
echo "Testing <b>$totalRequests</b> requests to AI MatchMaker logic...<br><br>";

$matchMaker = new AIMatchMaker();
$redactionService = new DataRedactionService();

$durations = [];
$startTimeTotal = microtime(true);

for ($i = 0; $i < $totalRequests; $i++) {
    $start = microtime(true);
    
    // 1. Redact
    $safeInput = $redactionService->redact($inputText);
    
    // 2. Suggest
    $matchMaker->suggestTopics($studentId, $safeInput, $limit);
    
    $end = microtime(true);
    $durations[] = ($end - $start) * 1000; // ms
    
    if (($i + 1) % 10 == 0) {
        echo ".";
        if (($i + 1) % 500 == 0) echo " " . ($i + 1) . " requests done<br>";
        flush();
    }
}

$endTimeTotal = microtime(true);
$totalTime = $endTimeTotal - $startTimeTotal;

$avg = array_sum($durations) / count($durations);
$max = max($durations);
$min = min($durations);

echo "<br><br><b>RESULTS:</b><br>";
echo "Total Time: " . round($totalTime, 2) . " seconds<br>";
echo "Avg Response Time: " . round($avg, 2) . " ms<br>";
echo "Min Response Time: " . round($min, 2) . " ms<br>";
echo "Max Response Time: " . round($max, 2) . " ms<br>";
echo "Throughput: " . round($totalRequests / $totalTime, 2) . " req/s<br>";
