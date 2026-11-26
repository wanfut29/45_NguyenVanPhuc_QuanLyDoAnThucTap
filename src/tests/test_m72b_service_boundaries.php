<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../modules/Defense/Domain/CspSchedulePlanner.php';
require_once __DIR__ . '/../modules/Defense/Domain/DefenseSchedulingPolicy.php';
require_once __DIR__ . '/../modules/Registration/Domain/InternshipTransitionPolicy.php';
require_once __DIR__ . '/../modules/Registration/Domain/IntroductionLetterPolicy.php';
require_once __DIR__ . '/../modules/Evaluation/Domain/EnterpriseEvaluationSignature.php';
foreach ([
    '../modules/Registration/Domain/SupervisorTransferRepositoryInterface.php',
    '../modules/Registration/Domain/InternshipTransitionRepositoryInterface.php',
    '../modules/Registration/Domain/DisciplinaryFailureGatewayInterface.php',
    '../modules/Registration/Domain/IntroductionLetterRepositoryInterface.php',
    '../modules/Evaluation/Domain/EnterpriseEvaluationRepositoryInterface.php',
    '../modules/Registration/Application/TransferRegistrationSupervisor.php',
    '../modules/Registration/Application/ChangeInternshipEnterprise.php',
    '../modules/Registration/Application/SuspendInternship.php',
    '../modules/Registration/Application/ManageIntroductionLetters.php',
    '../modules/Evaluation/Application/SignEnterpriseEvaluation.php',
    '../modules/Evaluation/Application/VerifyEnterpriseEvaluation.php',
    '../modules/Submission/Application/RunCodeIntegrityScan.php',
    '../modules/Defense/Application/PersistScheduledDefenses.php',
] as $relativeFile) {
    require_once __DIR__ . '/' . $relativeFile;
}

use SmartThesis\Modules\Defense\Domain\CspSchedulePlanner;
use SmartThesis\Modules\Defense\Domain\DefenseSchedulingPolicy;
use SmartThesis\Modules\Evaluation\Domain\EnterpriseEvaluationSignature;
use SmartThesis\Modules\Registration\Domain\InternshipTransitionPolicy;
use SmartThesis\Modules\Registration\Domain\IntroductionLetterPolicy;

$passed = 0;
$failed = 0;
$test = static function (string $name, callable $assertion) use (&$passed, &$failed): void {
    try {
        if ($assertion() !== true) throw new RuntimeException('assertion returned false');
        echo "[PASS] {$name}\n";
        $passed++;
    } catch (Throwable $e) {
        echo "[FAIL] {$name}: {$e->getMessage()}\n";
        $failed++;
    }
};

$root = dirname(__DIR__);
$sourceWithoutComments = static function (string $file): string {
    $source = '';
    foreach (token_get_all((string)file_get_contents($file)) as $token) {
        if (is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) continue;
        $source .= is_array($token) ? $token[1] : $token;
    }
    return $source;
};
$test('Defense planner excludes every batch supervisor and uses three members', static function (): bool {
    $items = (new CspSchedulePlanner())->plan([1, 2], [10, 11, 12, 13, 14], ['A'], [1 => 10, 2 => 11], [
        'days' => ['2026-10-01'],
        'timeSlots' => ['AM' => [['08:00', '08:45'], ['09:00', '09:45']]],
    ]);
    foreach ($items as $item) {
        if (count($item['members']) !== 3 || isset($item['members'][10]) || isset($item['members'][11])) return false;
    }
    return count($items) === 2 && $items[0]['defense_date'] !== $items[1]['defense_date'];
});
$test('Defense scheduling authorization is centralized', static fn (): bool =>
    DefenseSchedulingPolicy::isAuthorized(['secretary']) && !DefenseSchedulingPolicy::isAuthorized(['student'])
);
$test('Internship change policy accepts day 21 and rejects day 22', static function (): bool {
    $now = new DateTimeImmutable('2026-10-23 00:00:00');
    InternshipTransitionPolicy::assertChangeAllowed(new DateTimeImmutable('2026-10-02 00:00:00'), $now);
    try { InternshipTransitionPolicy::assertChangeAllowed(new DateTimeImmutable('2026-10-01 00:00:00'), $now); }
    catch (DomainException) { return true; }
    return false;
});
$test('Enterprise evaluation requires exactly 13 bounded scores', static function (): bool {
    $scores = array_fill(0, 13, 8.0);
    $signature = EnterpriseEvaluationSignature::sign('SV001', EnterpriseEvaluationSignature::total($scores), '2026-10-01 08:00:00', 'secret');
    if (!EnterpriseEvaluationSignature::verify($signature, 'SV001', 8.0, '2026-10-01 08:00:00', 'secret')) return false;
    try { EnterpriseEvaluationSignature::normalizeScores(array_fill(0, 12, 8)); }
    catch (InvalidArgumentException) { return true; }
    return false;
});
$test('Introduction letter policy blocks a second active letter', static function (): bool {
    try { IntroductionLetterPolicy::assertRequestAllowed(['id' => 1], true, ['maximum' => 10, 'issued' => 1], true); }
    catch (DomainException) { return true; }
    return false;
});
$test('New canonical Application contracts load through Domain ports', static fn (): bool =>
    class_exists(\SmartThesis\Modules\Registration\Application\TransferRegistrationSupervisor::class)
    && class_exists(\SmartThesis\Modules\Registration\Application\ChangeInternshipEnterprise::class)
    && class_exists(\SmartThesis\Modules\Registration\Application\ManageIntroductionLetters::class)
    && class_exists(\SmartThesis\Modules\Evaluation\Application\SignEnterpriseEvaluation::class)
    && class_exists(\SmartThesis\Modules\Submission\Application\RunCodeIntegrityScan::class)
    && class_exists(\SmartThesis\Modules\Defense\Application\PersistScheduledDefenses::class)
);
$test('M7.2C reconciled canonical capabilities exist on module bridges', static fn (): bool =>
    method_exists(\SmartThesis\Modules\Topics\Presentation\TopicBridge::class, 'updateTopic')
    && method_exists(\SmartThesis\Modules\Academic\Presentation\AcademicBridge::class, 'deleteRound')
    && method_exists(\SmartThesis\Modules\Academic\Presentation\AcademicBridge::class, 'resolveExceptionRequest')
    && method_exists(\SmartThesis\Modules\Registration\Presentation\RegistrationBridge::class, 'onboardInternshipStudentViaQr')
    && method_exists(\SmartThesis\Modules\Submission\Presentation\SubmissionBridge::class, 'extendOutlineDeadline')
    && method_exists(\SmartThesis\Modules\Submission\Presentation\SubmissionBridge::class, 'cancelLateOutline')
    && method_exists(\SmartThesis\Modules\Identity\Presentation\IdentityBridge::class, 'updateUserProfile')
    && method_exists(\SmartThesis\Modules\Identity\Presentation\IdentityBridge::class, 'changePassword')
    && method_exists(\SmartThesis\Modules\Identity\Presentation\IdentityBridge::class, 'toggleUserStatus')
);

$thinAdapters = ['CouncilScheduler.php', 'DelegationService.php', 'IntegrityService.php', 'InternshipTransitionService.php', 'LetterService.php', 'EvaluationPKIService.php', 'AutoAssignmentService.php'];
$test('Converted legacy services contain no raw SQL mutation', static function () use ($root, $thinAdapters, $sourceWithoutComments): bool {
    foreach ($thinAdapters as $file) {
        $code = $sourceWithoutComments($root . '/services/' . $file);
        if (preg_match('/\b(?:INSERT\s+INTO|UPDATE\s+|DELETE\s+FROM)\b/i', $code)) return false;
        if (str_contains($code, '->prepare(') || str_contains($code, '->execute(')) return false;
    }
    return true;
});
$test('AutoAssignment remains a RegistrationBridge adapter', static function () use ($root): bool {
    $code = file_get_contents($root . '/services/AutoAssignmentService.php');
    return str_contains($code, 'RegistrationBridge::runAutoAllocation()') && !str_contains($code, 'beginTransaction');
});
$test('CouncilScheduler delegates canonical Defense components', static function () use ($root): bool {
    $code = file_get_contents($root . '/services/CouncilScheduler.php');
    return str_contains($code, 'CspSchedulerAdapter') && str_contains($code, 'DefenseBridge::persistScheduledDefenses');
});
$test('Dead services have no executable files or runtime references', static function () use ($root): bool {
    $dead = ['DocumentSignatureService', 'EligibilityService', 'GradingService', 'QuotaManager', 'SecurityVaultService', 'SupervisorService'];
    foreach ($dead as $name) {
        if (is_file($root . '/services/' . $name . '.php')) return false;
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            $path = str_replace('\\', '/', $file->getPathname());
            if ($file->getExtension() !== 'php' || str_contains($path, '/vendor/') || str_contains($path, '/services/') || str_ends_with($path, '/test_m72b_service_boundaries.php')) continue;
            if (str_contains((string)file_get_contents($path), $name)) return false;
        }
    }
    return true;
});
$test('Domain layer is infrastructure-pure', static function () use ($root, $sourceWithoutComments): bool {
    foreach (glob($root . '/modules/*/Domain/*.php') ?: [] as $file) {
        $code = $sourceWithoutComments($file);
        foreach (['use PDO', '$_SESSION', '$_POST', '$_GET', '$conn', 'header(', 'GoogleDriveService', 'AiService', 'Gemini'] as $needle) {
            if (str_contains($code, $needle)) return false;
        }
    }
    return true;
});
$test('Application layer has no raw Presentation dependency', static function () use ($root, $sourceWithoutComments): bool {
    foreach (glob($root . '/modules/*/Application/*.php') ?: [] as $file) {
        $code = $sourceWithoutComments($file);
        if (preg_match('/SmartThesis\\\\Modules\\\\[^\\\\]+\\\\Presentation\\\\/', $code)) {
            return false;
        }
        foreach (['$_SESSION', '$_POST', '$_GET', 'currentUser(', 'checkRole(', '/admin/', '/student/', '/lecturer/', '/api/'] as $needle) {
            if (str_contains($code, $needle)) return false;
        }
    }
    return true;
});
$test('Application layer has no concrete Infrastructure dependency', static function () use ($root, $sourceWithoutComments): bool {
    foreach (glob($root . '/modules/*/Application/*.php') ?: [] as $file) {
        $code = $sourceWithoutComments($file);
        if (preg_match('/SmartThesis\\\\Modules\\\\[^\\\\]+\\\\Infrastructure\\\\/', $code)) {
            return false;
        }
    }
    return true;
});
$test('Application layer contains no direct SQL mutations', static function () use ($root, $sourceWithoutComments): bool {
    foreach (glob($root . '/modules/*/Application/*.php') ?: [] as $file) {
        $code = $sourceWithoutComments($file);
        if (preg_match('/\b(?:INSERT\s+INTO|UPDATE\s+[a-z_][a-z0-9_]*\s+SET|DELETE\s+FROM)\b/i', $code)) {
            return false;
        }
    }
    return true;
});

echo "M7.2B: {$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
