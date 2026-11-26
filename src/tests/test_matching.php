<?php
/**
 * tests/test_matching.php
 * 
 * Kiểm thử thuật toán Gale-Shapley (Stable Marriage)
 */

require_once __DIR__ . '/TestAssistant.php';
require_once __DIR__ . '/../services/StableMarriageMatcher.php';

TestAssistant::section("TESTING: Gale-Shapley Algorithm");

$matcher = new StableMarriageMatcher();

// Kịch bản 1: Ma trận nguyện vọng cơ bản (3 SV, 3 GV)
$studentPrefs = [
    'SV1' => ['GV1', 'GV2', 'GV3'],
    'SV2' => ['GV2', 'GV1', 'GV3'],
    'SV3' => ['GV1', 'GV2', 'GV3'],
];

$lecturerPrefs = [
    'GV1' => ['SV2', 'SV1', 'SV3'],
    'GV2' => ['SV1', 'SV2', 'SV3'],
    'GV3' => ['SV1', 'SV2', 'SV3'],
];

$results = $matcher->match($studentPrefs, $lecturerPrefs);

TestAssistant::log("Phân công kết quả: " . json_encode($results));

// Kiểm tra tính ổn định: SV1 thích GV1 nhất, và GV1 coi SV1 là lựa chọn tốt thứ 2 (sau SV2).
// SV2 thích GV2 nhất, nhưng GV2 thích SV1 nhất.
// Kết quả Gale-Shapley phía sinh viên sẽ tối ưu cho sinh viên.

TestAssistant::assert(isset($results['SV1']) && $results['SV1'] === 'GV1', "SV1 nên được ghép với GV1 (ưu tiên số 1)");
TestAssistant::assert(isset($results['SV2']) && $results['SV2'] === 'GV2', "SV2 nên được ghép với GV2");
TestAssistant::assert(isset($results['SV3']) && $results['SV3'] === 'GV3', "SV3 nên được ghép với GV3");

// Kịch bản 2: Phân bổ Nhiều-Một theo Hạn ngạch (Hospitals/Residents - Many-to-One)
TestAssistant::section("TESTING: Many-to-One Quota Matching (Gale-Shapley)");
$studentPrefs2 = [
    'SV1' => ['GV1', 'GV2'],
    'SV2' => ['GV1', 'GV2'],
    'SV3' => ['GV1', 'GV2'],
    'SV4' => ['GV2', 'GV1'],
];
$lecturerPrefs2 = [
    'GV1' => ['SV1', 'SV3', 'SV2', 'SV4'], // GV1 thích SV1, SV3 nhất
    'GV2' => ['SV4', 'SV2', 'SV1', 'SV3'],
];
$lecturerQuotas2 = [
    'GV1' => 2, // GV1 chỉ nhận tối đa 2 sinh viên
    'GV2' => 2, // GV2 nhận tối đa 2 sinh viên
];

$results2 = $matcher->match($studentPrefs2, $lecturerPrefs2, $lecturerQuotas2);
TestAssistant::log("Phân công Quota kết quả: " . json_encode($results2));

// GV1 nhận SV1 và SV3 (đủ quota 2)
// SV2 bị từ chối ở GV1, chuyển sang GV2
// SV4 đăng ký GV2 đầu tiên, GV2 nhận SV4 và SV2
TestAssistant::assert($results2['SV1'] === 'GV1', "SV1 được nhận vào GV1");
TestAssistant::assert($results2['SV3'] === 'GV1', "SV3 được nhận vào GV1 (vượt qua SV2 vì rank cao hơn)");
TestAssistant::assert($results2['SV2'] === 'GV2', "SV2 chuyển sang nguyện vọng 2 (GV2) do GV1 hết quota");
TestAssistant::assert($results2['SV4'] === 'GV2', "SV4 được nhận vào GV2");

TestAssistant::log("Toàn bộ kiểm thử Gale-Shapley (1-1 và Many-to-One) đã thành công hoàn hảo.");

