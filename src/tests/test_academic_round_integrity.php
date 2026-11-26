<?php
declare(strict_types=1);

require __DIR__.'/../config/db.php';
require __DIR__.'/fixtures/unified_grading_test_fixture.php';

use SmartThesis\Modules\Academic\Domain\Semester;
use SmartThesis\Modules\Academic\Domain\AcademicYear;
use SmartThesis\Modules\Academic\Domain\AcademicRound;
use SmartThesis\Modules\Academic\Infrastructure\SqlAcademicRoundRepository;

UnifiedGradingTestFixture::environmentGuard();

$passed = 0;
$failed = 0;

function verifyCase(bool $ok, string $label): void {
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . PHP_EOL;
}

echo "=== REGRESSION: ACADEMIC ROUND & SEMESTER INTEGRITY ===" . PHP_EOL;

// 1. ValueObject Semester validity checks
try {
    $sem1 = new Semester('HK1');
    verifyCase($sem1->getValue() === 'HK1', 'Semester HK1 accepted');
} catch (Throwable $e) {
    verifyCase(false, 'Semester HK1 accepted: ' . $e->getMessage());
}

try {
    $sem2 = new Semester('HK2');
    verifyCase($sem2->getValue() === 'HK2', 'Semester HK2 accepted');
} catch (Throwable $e) {
    verifyCase(false, 'Semester HK2 accepted: ' . $e->getMessage());
}

try {
    $sem3 = new Semester('HK_HE');
    verifyCase($sem3->getValue() === 'HK_HE', 'Semester HK_HE accepted');
} catch (Throwable $e) {
    verifyCase(false, 'Semester HK_HE accepted: ' . $e->getMessage());
}

// 2. ValueObject Semester rejection of invalid values
$invalidRejected = false;
try {
    new Semester('SYNTHETIC');
} catch (InvalidArgumentException $e) {
    $invalidRejected = true;
}
verifyCase($invalidRejected, 'Semester SYNTHETIC strictly rejected by domain ValueObject');

$emptyRejected = false;
try {
    new Semester('');
} catch (InvalidArgumentException $e) {
    $emptyRejected = true;
}
verifyCase($emptyRejected, 'Empty semester strictly rejected by domain ValueObject');

// 3. Database repository retrieval of valid current round
$repo = new SqlAcademicRoundRepository();
try {
    $current = $repo->findCurrentOpen();
    verifyCase($current !== null && in_array($current->getSemester()->getValue(), ['HK1', 'HK2', 'HK3', 'HK_HE'], true), 'findCurrentOpen returns valid academic semester');
} catch (Throwable $e) {
    verifyCase(false, 'findCurrentOpen failed: ' . $e->getMessage());
}

// 4. Teardown & isolation verification: ensure no SYNTHETIC rounds exist in registration_rounds
$syntheticCount = (int)fetchOne("SELECT COUNT(*) AS n FROM registration_rounds WHERE semester = 'SYNTHETIC'")['n'];
verifyCase($syntheticCount === 0, 'Zero persistent SYNTHETIC records in registration_rounds');

echo "ACADEMIC ROUND INTEGRITY: $passed/" . ($passed + $failed) . " PASSED" . PHP_EOL;
exit($failed > 0 ? 1 : 0);
