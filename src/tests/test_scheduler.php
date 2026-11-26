<?php
/**
 * tests/test_scheduler.php
 * 
 * Kiểm thử thuật toán Hội đồng (CouncilScheduler - CSP)
 */

require_once __DIR__ . '/TestAssistant.php';

// Mock DB cho Testing (Phải định nghĩa TRƯỚC khi load service)
if (!function_exists('fetchOne')) {
    function fetchOne($sql, $params = []) {
        // Giả lập trả về Giảng viên hướng dẫn là 101 cho mọi case
        return ['lecturer_id' => 101]; 
    }
}

require_once __DIR__ . '/../services/CouncilScheduler.php';

TestAssistant::section("TESTING: Council Scheduling (CSP)");

$scheduler = new CouncilScheduler();

$registrationIds = [1, 2];
$allLecturers = [101, 102, 103, 104, 105]; // 101 là GVHD
$rooms = ['Phòng A1', 'Phòng B2'];

$results = $scheduler->schedule($registrationIds, $allLecturers, $rooms);

TestAssistant::log("Kết quả xếp lịch: " . json_encode($results, JSON_PRETTY_PRINT));

foreach ($results as $res) {
    $regId = $res['registration_id'];
    $members = $res['council_members'];

    // Ràng buộc 1: Không được chứa GVHD (101)
    $hasSupervisor = in_array(101, $members);
    TestAssistant::assert($hasSupervisor === false, "Hội đồng cho SV $regId KHÔNG ĐƯỢC chứa GV hướng dẫn (101).");

    // Ràng buộc 2: Phải có đúng 3 thành viên
    TestAssistant::assert(count($members) === 3, "Hội đồng cho SV $regId phải có đúng 3 người.");

    // Ràng buộc 3: Phòng và thời gian
    TestAssistant::assert(!empty($res['room']), "Phải có phòng được gán.");
    TestAssistant::assert(!empty($res['scheduled_at']), "Phải có thời gian được gán.");
}

// Kiểm tra xung đột: Hai hội đồng không được trùng cả phòng và thời gian
if (count($results) >= 2) {
    $c1 = $results[0];
    $c2 = $results[1];
    $sameSlot = ($c1['room'] === $c2['room'] && $c1['scheduled_at'] === $c2['scheduled_at']);
    TestAssistant::assert($sameSlot === false, "Hai hội đồng khác nhau không được trùng Phòng + Thời gian.");
}

TestAssistant::log("Council Scheduling testing completed.");
