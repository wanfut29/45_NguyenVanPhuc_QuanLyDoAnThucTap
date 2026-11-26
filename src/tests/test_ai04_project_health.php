<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once __DIR__ . '/../modules/Identity/Domain/Role.php';
require_once __DIR__ . '/../modules/Identity/Domain/UserIdentity.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Model/ProjectHealthStatus.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Model/ProjectHealthSignal.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Model/StudentDevelopmentSignal.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Model/ProjectHealthAssessment.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/ReadModel/ProjectActivityReadModel.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Port/ProjectHealthSourceInterface.php';
require_once __DIR__ . '/../modules/Intelligence/Infrastructure/Persistence/SqlProjectHealthSource.php';
require_once __DIR__ . '/../modules/Intelligence/Application/AnalyzeProjectHealth.php';
require_once __DIR__ . '/../modules/Intelligence/Presentation/ProjectHealthBridge.php';

use SmartThesis\Modules\Identity\Domain\Role;
use SmartThesis\Modules\Identity\Domain\UserIdentity;
use SmartThesis\Modules\Intelligence\Domain\Model\ProjectHealthAssessment;
use SmartThesis\Modules\Intelligence\Domain\Port\ProjectHealthSourceInterface;
use SmartThesis\Modules\Intelligence\Domain\ReadModel\ProjectActivityReadModel;
use SmartThesis\Modules\Intelligence\Presentation\ProjectHealthBridge;

$passed = 0;
$failed = 0;

function ai04Test(string $name, callable $test): void
{
    global $passed, $failed;
    try {
        if ($test() !== false) {
            echo "  [PASS] {$name}\n";
            $passed++;
        } else {
            echo "  [FAIL] {$name}: assertion returned false\n";
            $failed++;
        }
    } catch (Throwable $exception) {
        echo "  [FAIL] {$name}: {$exception->getMessage()} at {$exception->getFile()}:{$exception->getLine()}\n";
        $failed++;
    }
}

final class InMemoryProjectHealthSource implements ProjectHealthSourceInterface
{
    /** @var array<int, array{THESIS_TRACK: bool, INTERNSHIP_TRACK: bool}> */
    public array $tracks = [];

    /** @var array<int, array<string, ProjectActivityReadModel>> */
    public array $activities = [];

    /** @var array<string, bool> */
    public array $supervision = [];

    /** @var array<string, bool> */
    public array $enterpriseAssignments = [];

    /** @var array<int, int> */
    public array $userToEnterprise = [];

    public function findAvailableTracks(int $studentId): ?array
    {
        return $this->tracks[$studentId] ?? null;
    }

    public function findStudentActivity(int $studentId, string $track): ?ProjectActivityReadModel
    {
        return $this->activities[$studentId][$track] ?? null;
    }

    public function isStudentSupervisedByLecturerForTrack(
        int $studentId,
        int $lecturerId,
        string $track
    ): bool {
        return $this->supervision["{$studentId}_{$lecturerId}_{$track}"] ?? false;
    }

    public function isStudentAssignedToEnterprise(int $studentId, int $enterpriseId): bool
    {
        return $this->enterpriseAssignments["{$studentId}_{$enterpriseId}"] ?? false;
    }

    public function findEnterpriseIdByUserId(int $userId): ?int
    {
        return $this->userToEnterprise[$userId] ?? null;
    }
}

function tracks(bool $thesis, bool $internship): array
{
    return [
        ProjectHealthAssessment::TRACK_THESIS => $thesis,
        ProjectHealthAssessment::TRACK_INTERNSHIP => $internship,
    ];
}

function thesisActivity(int $studentId, array $overrides = []): ProjectActivityReadModel
{
    $defaults = [
        'registration_id' => 500 + $studentId,
        'registration_status' => 'approved',
        'outline_status' => 'approved',
        'start_date' => date('Y-m-d', strtotime('-4 weeks')),
        'eligible_for_defense' => false,
        'final_submission_status' => 'none',
        'weekly_reports' => [
            ['status' => 'approved', 'has_lecturer_feedback' => 1],
            ['status' => 'approved', 'has_lecturer_feedback' => 1],
            ['status' => 'approved', 'has_lecturer_feedback' => 1],
            ['status' => 'approved', 'has_lecturer_feedback' => 1],
        ],
        'milestones' => [
            [
                'deadline_date' => date('Y-m-d', strtotime('-3 weeks')),
                'status' => 'approved',
                'submitted_at' => date('Y-m-d', strtotime('-3 weeks')),
                'has_lecturer_feedback' => 1,
            ],
            [
                'deadline_date' => date('Y-m-d', strtotime('+3 weeks')),
                'status' => 'pending',
                'submitted_at' => null,
                'has_lecturer_feedback' => 0,
            ],
        ],
        'submissions' => [],
    ];

    return new ProjectActivityReadModel($studentId, array_replace($defaults, $overrides), null);
}

function internshipActivity(int $studentId, array $overrides = []): ProjectActivityReadModel
{
    $defaults = [
        'internship_id' => 800 + $studentId,
        'internship_status' => 'ongoing',
        'created_at' => date('Y-m-d', strtotime('-6 weeks')),
        'enterprise_reports' => [
            [
                'enterprise_verified_status' => 'verified',
                'has_lecturer_feedback' => 0,
                'has_company_feedback' => 0,
                'has_enterprise_feedback' => 1,
            ],
        ],
        'submission_count' => 1,
        'evaluation_present' => false,
    ];

    return new ProjectActivityReadModel($studentId, null, array_replace($defaults, $overrides));
}

echo "============================================================\n";
echo " SMART-THESIS: AI04H PROJECT HEALTH HARDENING SUITE\n";
echo "============================================================\n\n";

$source = new InMemoryProjectHealthSource();
$bridge = new ProjectHealthBridge(null, $source);

$student101 = new UserIdentity(101, 'student101', new Role(Role::STUDENT), 'Student 101', '101@edu.vn');
$student102 = new UserIdentity(102, 'student102', new Role(Role::STUDENT), 'Student 102', '102@edu.vn');
$student106 = new UserIdentity(106, 'student106', new Role(Role::STUDENT), 'Student 106', '106@edu.vn');
$lecturer201 = new UserIdentity(201, 'lecturer201', new Role(Role::LECTURER), 'Lecturer 201', '201@edu.vn');
$lecturer202 = new UserIdentity(202, 'lecturer202', new Role(Role::LECTURER), 'Lecturer 202', '202@edu.vn');
$lecturer203 = new UserIdentity(203, 'lecturer203', new Role(Role::LECTURER), 'Lecturer 203', '203@edu.vn');
$itAdmin = new UserIdentity(301, 'it', new Role(Role::IT_ADMIN), 'IT', 'it@edu.vn');
$dean = new UserIdentity(401, 'dean', new Role(Role::DEAN), 'Dean', 'dean@edu.vn');
$secretary = new UserIdentity(501, 'secretary', new Role(Role::SECRETARY), 'Secretary', 'secretary@edu.vn');
$admin = new UserIdentity(601, 'admin', new Role(Role::ADMIN), 'Admin', 'admin@edu.vn');
$enterpriseA = new UserIdentity(701, 'enterpriseA', new Role(Role::ENTERPRISE), 'Enterprise A', 'a@corp.vn');
$enterpriseB = new UserIdentity(702, 'enterpriseB', new Role(Role::ENTERPRISE), 'Enterprise B', 'b@corp.vn');

$source->userToEnterprise = [701 => 88, 702 => 99];

// 101: healthy thesis, lecturer 201.
$source->tracks[101] = tracks(true, false);
$source->activities[101][ProjectHealthAssessment::TRACK_THESIS] = thesisActivity(101);
$source->supervision['101_201_THESIS_TRACK'] = true;

// 102: at-risk thesis.
$source->tracks[102] = tracks(true, false);
$source->activities[102][ProjectHealthAssessment::TRACK_THESIS] = thesisActivity(102, [
    'start_date' => date('Y-m-d', strtotime('-8 weeks')),
    'weekly_reports' => [['status' => 'approved', 'has_lecturer_feedback' => 1]],
    'milestones' => [[
        'deadline_date' => date('Y-m-d', strtotime('-1 week')),
        'status' => 'pending',
        'submitted_at' => null,
        'has_lecturer_feedback' => 0,
    ]],
]);
$source->supervision['102_201_THESIS_TRACK'] = true;

// 103: enterprise A internship.
$source->tracks[103] = tracks(false, true);
$source->activities[103][ProjectHealthAssessment::TRACK_INTERNSHIP] = internshipActivity(103);
$source->enterpriseAssignments['103_88'] = true;

// 104: early thesis, no schedule or expected reports.
$source->tracks[104] = tracks(true, false);
$source->activities[104][ProjectHealthAssessment::TRACK_THESIS] = thesisActivity(104, [
    'registration_status' => 'pending',
    'outline_status' => 'submitted',
    'start_date' => null,
    'weekly_reports' => [],
    'milestones' => [],
]);
$source->supervision['104_201_THESIS_TRACK'] = true;

// 105: attention thesis.
$source->tracks[105] = tracks(true, false);
$source->activities[105][ProjectHealthAssessment::TRACK_THESIS] = thesisActivity(105, [
    'start_date' => date('Y-m-d', strtotime('-3 weeks')),
    'weekly_reports' => [
        ['status' => 'approved', 'has_lecturer_feedback' => 1],
        ['status' => 'approved', 'has_lecturer_feedback' => 1],
    ],
    'milestones' => [[
        'deadline_date' => date('Y-m-d', strtotime('+3 days')),
        'status' => 'pending',
        'submitted_at' => null,
        'has_lecturer_feedback' => 0,
    ]],
]);
$source->supervision['105_201_THESIS_TRACK'] = true;

// 106: dual track; lecturer 201 thesis-only, lecturer 203 internship-only, enterprise A assigned.
$source->tracks[106] = tracks(true, true);
$source->activities[106][ProjectHealthAssessment::TRACK_THESIS] = thesisActivity(106);
$source->activities[106][ProjectHealthAssessment::TRACK_INTERNSHIP] = internshipActivity(106);
$source->supervision['106_201_THESIS_TRACK'] = true;
$source->supervision['106_203_INTERNSHIP_TRACK'] = true;
$source->enterpriseAssignments['106_88'] = true;

// 107: enterprise B internship.
$source->tracks[107] = tracks(false, true);
$source->activities[107][ProjectHealthAssessment::TRACK_INTERNSHIP] = internshipActivity(107);
$source->enterpriseAssignments['107_99'] = true;

// Completed thesis/internship.
$source->tracks[108] = tracks(true, false);
$source->activities[108][ProjectHealthAssessment::TRACK_THESIS] = thesisActivity(108, [
    'registration_status' => 'completed',
    'start_date' => date('Y-m-d', strtotime('-30 weeks')),
    'weekly_reports' => [],
    'milestones' => [],
]);
$source->supervision['108_201_THESIS_TRACK'] = true;

$source->tracks[109] = tracks(false, true);
$source->activities[109][ProjectHealthAssessment::TRACK_INTERNSHIP] = internshipActivity(109, [
    'internship_status' => 'completed',
    'enterprise_reports' => [],
    'submission_count' => 0,
]);
$source->enterpriseAssignments['109_88'] = true;

// Sparse existing internship.
$source->tracks[110] = tracks(false, true);
$source->activities[110][ProjectHealthAssessment::TRACK_INTERNSHIP] = internshipActivity(110, [
    'created_at' => null,
    'enterprise_reports' => [],
    'submission_count' => 0,
    'evaluation_present' => false,
]);
$source->enterpriseAssignments['110_88'] = true;

ai04Test('HLTH-AUTH-01 student reads own thesis', function () use ($bridge, $student101) {
    $result = $bridge->analyzeProjectHealth($student101, 101);
    return $result['success'] && $result['assessment']['track'] === ProjectHealthAssessment::TRACK_THESIS;
});

ai04Test('HLTH-AUTH-02 student cross-actor IDOR denied', function () use ($bridge, $student101) {
    return $bridge->analyzeProjectHealth($student101, 102)['code'] === 'FORBIDDEN_CROSS_ACTOR_IDOR';
});

ai04Test('HLTH-AUTH-03 lecturer exact thesis supervision allowed', function () use ($bridge, $lecturer201) {
    return $bridge->analyzeProjectHealth($lecturer201, 101, ProjectHealthAssessment::TRACK_THESIS)['success'];
});

ai04Test('HLTH-AUTH-04 unrelated lecturer denied', function () use ($bridge, $lecturer202) {
    return $bridge->analyzeProjectHealth($lecturer202, 101, ProjectHealthAssessment::TRACK_THESIS)['code']
        === 'FORBIDDEN_UNSUPERVISED_TRACK';
});

ai04Test('HLTH-AUTH-05 thesis lecturer cannot cross into internship track', function () use ($bridge, $lecturer201) {
    return $bridge->analyzeProjectHealth($lecturer201, 106, ProjectHealthAssessment::TRACK_INTERNSHIP)['code']
        === 'FORBIDDEN_UNSUPERVISED_TRACK';
});

ai04Test('HLTH-AUTH-06 internship lecturer exact track allowed', function () use ($bridge, $lecturer203) {
    return $bridge->analyzeProjectHealth($lecturer203, 106, ProjectHealthAssessment::TRACK_INTERNSHIP)['success'];
});

ai04Test('HLTH-AUTH-07 IT admin denied', function () use ($bridge, $itAdmin) {
    return $bridge->analyzeProjectHealth($itAdmin, 101)['code'] === 'UNAUTHORIZED_ROLE';
});

foreach ([['Dean', $dean], ['Secretary', $secretary], ['Admin', $admin]] as [$label, $actor]) {
    ai04Test("HLTH-AUTH-MGMT {$label} unsupported scope fails closed", function () use ($bridge, $actor) {
        return $bridge->analyzeProjectHealth($actor, 101)['code'] === 'MANAGEMENT_SCOPE_NOT_IMPLEMENTED';
    });
}

ai04Test('HLTH-ENT-01 enterprise A assigned internship allowed', function () use ($bridge, $enterpriseA) {
    $result = $bridge->analyzeProjectHealth($enterpriseA, 103);
    return $result['success'] && $result['assessment']['track'] === ProjectHealthAssessment::TRACK_INTERNSHIP;
});

ai04Test('HLTH-ENT-02 enterprise A cannot read enterprise B student', function () use ($bridge, $enterpriseA) {
    return $bridge->analyzeProjectHealth($enterpriseA, 107)['code'] === 'FORBIDDEN_UNASSIGNED_ENTERPRISE';
});

ai04Test('HLTH-ENT-03 enterprise cannot read thesis-only student', function () use ($bridge, $enterpriseA) {
    return $bridge->analyzeProjectHealth($enterpriseA, 101)['code'] === 'TRACK_NOT_AVAILABLE';
});

ai04Test('HLTH-ENT-04 enterprise explicit thesis request denied', function () use ($bridge, $enterpriseA) {
    return $bridge->analyzeProjectHealth($enterpriseA, 106, ProjectHealthAssessment::TRACK_THESIS)['code']
        === 'FORBIDDEN_ENTERPRISE_TRACK';
});

ai04Test('HLTH-ENT-05 enterprise dual-track request remains internship-bound', function () use ($bridge, $enterpriseA) {
    $result = $bridge->analyzeProjectHealth($enterpriseA, 106);
    return $result['success'] && $result['assessment']['track'] === ProjectHealthAssessment::TRACK_INTERNSHIP;
});

ai04Test('HLTH-TRACK-01 dual-track student must choose explicitly', function () use ($bridge, $student106) {
    return $bridge->analyzeProjectHealth($student106, 106)['code'] === 'AMBIGUOUS_TRACK_SELECTION';
});

ai04Test('HLTH-TRACK-02 dual-track explicit thesis succeeds', function () use ($bridge, $student106) {
    $result = $bridge->analyzeProjectHealth($student106, 106, ProjectHealthAssessment::TRACK_THESIS);
    return $result['success'] && $result['assessment']['track'] === ProjectHealthAssessment::TRACK_THESIS;
});

ai04Test('HLTH-TRACK-03 invalid track fails closed', function () use ($bridge, $student101) {
    return $bridge->analyzeProjectHealth($student101, 101, 'UNKNOWN_INPUT')['code'] === 'INVALID_TRACK';
});

ai04Test('HLTH-WORK-01 early stage is never AT_RISK', function () use ($bridge, $lecturer201) {
    $result = $bridge->analyzeProjectHealth($lecturer201, 104, ProjectHealthAssessment::TRACK_THESIS);
    return $result['assessment']['overall_status'] !== 'AT_RISK';
});

ai04Test('HLTH-WORK-02 future milestone is not negative', function () use ($bridge, $student101) {
    $result = $bridge->analyzeProjectHealth($student101, 101);
    return $result['assessment']['signals']['DEADLINE_ADHERENCE']['status'] === 'HEALTHY';
});

ai04Test('HLTH-WORK-03 completed thesis has no active-risk signals', function () use ($bridge, $lecturer201) {
    $result = $bridge->analyzeProjectHealth($lecturer201, 108, ProjectHealthAssessment::TRACK_THESIS);
    return $result['assessment']['current_phase'] === 'COMPLETED'
        && $result['assessment']['overall_status'] !== 'AT_RISK'
        && $result['assessment']['signals'] === []
        && $result['assessment']['provenance']['status_scope'] === 'FINALIZED_NOT_ACTIVE';
});

ai04Test('HLTH-WORK-04 completed internship has no active-risk signals', function () use ($bridge, $enterpriseA) {
    $result = $bridge->analyzeProjectHealth($enterpriseA, 109);
    return $result['assessment']['current_phase'] === 'COMPLETED'
        && $result['assessment']['signals'] === [];
});

ai04Test('HLTH-QUAL-01 missing record returns INSUFFICIENT_DATA for owner', function () use ($bridge) {
    $student = new UserIdentity(9999, 'missing', new Role(Role::STUDENT), 'Missing', 'missing@edu.vn');
    $result = $bridge->analyzeProjectHealth($student, 9999);
    return $result['success'] && $result['code'] === 'INSUFFICIENT_DATA';
});

ai04Test('HLTH-QUAL-02 sparse internship is INSUFFICIENT_DATA', function () use ($bridge, $enterpriseA) {
    $assessment = $bridge->analyzeProjectHealth($enterpriseA, 110)['assessment'];
    return $assessment['overall_status'] === 'INSUFFICIENT_DATA'
        && $assessment['data_completeness'] === 'INSUFFICIENT';
});

ai04Test('HLTH-QUAL-03 unknown internship dimensions are never healthy', function () use ($bridge, $enterpriseA) {
    $signals = $bridge->analyzeProjectHealth($enterpriseA, 110)['assessment']['signals'];
    foreach (['REPORT_REGULARITY', 'DEADLINE_ADHERENCE', 'SUBMISSION_PROGRESS', 'PROJECT_MILESTONE_PROGRESS'] as $key) {
        if ($signals[$key]['status'] !== 'INSUFFICIENT_DATA') return false;
    }
    return true;
});

ai04Test('HLTH-HEUR-01 circular internship expectation removed', function () use ($bridge, $enterpriseA) {
    $signal = $bridge->analyzeProjectHealth($enterpriseA, 103)['assessment']['signals']['REPORT_REGULARITY'];
    return $signal['evidence']['expected_reports'] === null
        && $signal['evidence']['missing_reports'] === null
        && $signal['heuristic_classification'] === 'NOT_AVAILABLE';
});

ai04Test('HLTH-SIG-01 healthy thesis remains ON_TRACK', function () use ($bridge, $student101) {
    return $bridge->analyzeProjectHealth($student101, 101)['assessment']['overall_status'] === 'ON_TRACK';
});

ai04Test('HLTH-SIG-02 missing reports and overdue milestone trigger AT_RISK', function () use ($bridge, $student102) {
    return $bridge->analyzeProjectHealth($student102, 102)['assessment']['overall_status'] === 'AT_RISK';
});

ai04Test('HLTH-SIG-03 mild delay triggers ATTENTION', function () use ($bridge, $lecturer201) {
    return $bridge->analyzeProjectHealth($lecturer201, 105, ProjectHealthAssessment::TRACK_THESIS)['assessment']['overall_status']
        === 'ATTENTION';
});

ai04Test('HLTH-SIG-04 thesis thresholds remain engineering heuristics', function () use ($bridge, $student101) {
    $signals = $bridge->analyzeProjectHealth($student101, 101)['assessment']['signals'];
    return $signals['REPORT_REGULARITY']['heuristic_classification'] === 'INITIAL_ENGINEERING_HEURISTIC'
        && $signals['DEADLINE_ADHERENCE']['heuristic_classification'] === 'INITIAL_ENGINEERING_HEURISTIC';
});

ai04Test('HLTH-PRIV-01 assessment exposes no raw comments or unnecessary PII', function () use ($bridge, $enterpriseA) {
    $json = json_encode($bridge->analyzeProjectHealth($enterpriseA, 103), JSON_UNESCAPED_UNICODE);
    foreach (['full_name', 'department', 'lecturer_comment', 'enterprise_comment', 'company_comment'] as $field) {
        if (str_contains($json, $field)) return false;
    }
    return true;
});

ai04Test('HLTH-PRIV-02 SQL projection removes unused student PII and raw comment output', function () {
    $source = file_get_contents(__DIR__ . '/../modules/Intelligence/Infrastructure/Persistence/SqlProjectHealthSource.php');
    return !str_contains($source, 'SELECT id, full_name')
        && !str_contains($source, "'lecturer_comment' =>")
        && !str_contains($source, "'enterprise_comment' =>")
        && !str_contains($source, "'company_comment' =>");
});

ai04Test('HLTH-PSYCH-01 no psychological or prediction claims in user-facing output', function () use ($bridge, $student101, $student102, $enterpriseA) {
    $payloads = [
        $bridge->analyzeProjectHealth($student101, 101),
        $bridge->analyzeProjectHealth($student102, 102),
        $bridge->analyzeProjectHealth($enterpriseA, 103),
    ];
    $forbidden = ['depressed', 'depression', 'lazy', 'unmotivated', 'anxiety', 'personality', 'mental disorder', 'dropout probability', 'graduation probability', 'likely to fail'];
    foreach ($payloads as $payload) {
        $json = mb_strtolower(json_encode($payload, JSON_UNESCAPED_UNICODE), 'UTF-8');
        foreach ($forbidden as $term) {
            if (str_contains($json, $term)) return false;
        }
    }
    return true;
});

ai04Test('HLTH-FAIL-01 deterministic analytics require no external AI', function () use ($bridge, $student101) {
    $first = $bridge->analyzeProjectHealth($student101, 101);
    $second = $bridge->analyzeProjectHealth($student101, 101);
    return $first['assessment']['overall_status'] === $second['assessment']['overall_status']
        && $first['assessment']['signals']['REPORT_REGULARITY']['signal_strength']
            === $second['assessment']['signals']['REPORT_REGULARITY']['signal_strength'];
});

echo "\n============================================================\n";
echo "AI04H PROJECT HEALTH RESULTS: {$passed} PASSED, {$failed} FAILED\n";
echo "============================================================\n";

exit($failed === 0 ? 0 : 1);
