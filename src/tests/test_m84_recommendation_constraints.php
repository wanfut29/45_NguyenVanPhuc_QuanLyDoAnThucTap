<?php

declare(strict_types=1);

/**
 * test_m84_recommendation_constraints.php — Automated Test Suite for M8.4
 * 
 * Verifies:
 * - Constraint-aware supervisor recommendation service
 * - Ablation behaviors: EXP-AI-101 through EXP-AI-105
 * - Overload penalty logic & department filtering
 * - Grounded explainability cards
 * - Research artifact integrity & empirical report presence
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Model/EmbeddingVector.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Model/SupervisorRecommendation.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Port/EmbeddingPortInterface.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Port/RecommendationRepositoryInterface.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/ReadModel/LecturerIntelligenceView.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/ReadModel/TopicIntelligenceView.php';
require_once __DIR__ . '/../modules/Intelligence/Application/SupervisorRecommendationService.php';

use SmartThesis\Modules\Intelligence\Application\SupervisorRecommendationService;
use SmartThesis\Modules\Intelligence\Domain\Model\SupervisorRecommendation;
use SmartThesis\Modules\Intelligence\Domain\Port\RecommendationRepositoryInterface;
use SmartThesis\Modules\Intelligence\Domain\ReadModel\LecturerIntelligenceView;
use SmartThesis\Modules\Intelligence\Domain\ReadModel\TopicIntelligenceView;
require_once __DIR__ . '/fixtures/intelligence_test_doubles.php';

class SkippedOptionalException extends RuntimeException {}

$passed = 0;
$failed = 0;
$skipped = 0;
$assertions = 0;

function m84test(string $name, callable $fn): void {
    $protocolPart = getenv('SMART_THESIS_SUITE_PART') ?: 'local';
    $selectedPart = str_starts_with($name, 'M8.4-06:') ? 'empirical' : 'local';
    if ($protocolPart !== $selectedPart) return;
    global $passed, $failed, $skipped;
    try {
        $fn();
        echo "  [PASS] {$name}\n";
        $passed++;
    } catch (SkippedOptionalException $e) {
        echo "  [SKIPPED_OPTIONAL] {$name}: {$e->getMessage()}\n";
        $skipped++;
    } catch (\Throwable $e) {
        echo "  [FAIL] {$name}: {$e->getMessage()}\n";
        $failed++;
    }
}

function m84assert(bool $condition, string $msg): void {
    global $assertions;
    $assertions++;
    if (!$condition) {
        throw new \RuntimeException($msg);
    }
}

echo "============================================================\n";
echo " SMART-THESIS: M8.4 RECOMMENDATION CONSTRAINT TEST SUITE\n";
echo "============================================================\n\n";

// --- Fixture Setup ---
$faculty = [
    1 => new LecturerIntelligenceView(1, "TS", "CNTT", 5, 5, ["Microservices", "Cloud", "Docker", "Phân tán"], 10, true), // OVERLOADED (5/5) - 4 matching skills
    2 => new LecturerIntelligenceView(2, "TS", "CNTT", 5, 2, ["Microservices", "DevOps"], 5, true),                         // FEASIBLE (2/5) - 1 matching skill
    3 => new LecturerIntelligenceView(3, "PGS.TS", "ATTT", 5, 1, ["Blockchain", "Security", "Crypt"], 12, true),            // OTHER DEPT
    4 => new LecturerIntelligenceView(4, "ThS", "CNTT", 4, 1, ["Web", "API"], 3, false),                                     // UNAVAILABLE
];

$proposal = new TopicIntelligenceView(
    101,
    "Nghiên cứu Microservices và kiến trúc chịu tải cao",
    "Áp dụng Microservices và Docker để xây dựng hệ thống phân tán",
    "thesis",
    "Microservices, Cloud, Docker"
);

$repo = new class($faculty) implements RecommendationRepositoryInterface {
    public function __construct(private readonly array $faculty) {}
    public function getTopicView(int $id): ?TopicIntelligenceView { return null; }
    public function getHistoricalTopicViews(int $limit = 1000, int $offset = 0): array { return []; }
    public function saveEmbeddingMetadata(\SmartThesis\Modules\Intelligence\Domain\Model\EmbeddingMetadata $m): bool { return true; }
    public function getEmbeddingMetadata(string $s, int $id, string $m, int $d): ?\SmartThesis\Modules\Intelligence\Domain\Model\EmbeddingMetadata { return null; }
    public function getLecturerViews(array $departments = []): array {
        if (empty($departments)) return array_values($this->faculty);
        return array_values(array_filter($this->faculty, fn($l) => in_array($l->getDepartment(), $departments, true)));
    }
};

$adapter = new IntelligenceTestEmbedding();
echo "EVIDENCE: UNIT / SIMULATION; fixed-basis port double, not Gemini execution.\n";
$service = new SupervisorRecommendationService($adapter, $repo);

// --- Tests ---
m84test("M8.4-01: EXP-AI-101 unconstrained recommendation ranks purely on semantic overlap", function () use ($service, $proposal): void {
    // Unconstrained: enforceQuota=false, enforceDepartment=false
    $recs = $service->recommendSupervisors($proposal, ['CNTT'], 4, 768, false, false, false);
    m84assert(count($recs) >= 3, "Must return candidates");
    
    // Lecturer 1 has highest keyword match with proposal ("Microservices", "Cloud")
    // In unconstrained mode, Lecturer 1 should be ranked #1 despite being overloaded (5/5)
    $top1 = $recs[0];
    m84assert($top1->getLecturerId() === 1, "Unconstrained mode must rank highest semantic candidate #1");
    m84assert($top1->getConstraintStatus() === SupervisorRecommendation::STATUS_OVERLOAD, "Status must correctly reflect OVERLOAD");
});

m84test("M8.4-02: EXP-AI-102 quota cap penalizes overloaded faculty and promotes feasible faculty", function () use ($service, $proposal): void {
    // Quota enforced: enforceQuota=true, enforceDepartment=false
    $recs = $service->recommendSupervisors($proposal, ['CNTT'], 4, 768, true, false, false);
    
    // Lecturer 2 (feasible 2/5) must now rank higher than Lecturer 1 (overloaded 5/5)
    $top1 = $recs[0];
    m84assert($top1->getLecturerId() === 2, "Feasible candidate 2 must outrank overloaded candidate 1");
    m84assert($top1->getConstraintStatus() === SupervisorRecommendation::STATUS_FEASIBLE, "Top candidate must be FEASIBLE");
});

m84test("M8.4-03: EXP-AI-103 department eligibility strictly excludes non-department faculty", function () use ($service, $proposal): void {
    // Department enforced: enforceQuota=false, enforceDepartment=true
    $recs = $service->recommendSupervisors($proposal, ['CNTT'], 4, 768, false, true, false);
    
    foreach ($recs as $r) {
        m84assert($r->getLecturerId() !== 3, "Out-of-department faculty (Lecturer 3 ATTT) must not appear in CNTT recommendations");
    }
});

m84test("M8.4-04: EXP-AI-104 full operational constraints ensures top candidate is both eligible and within quota", function () use ($service, $proposal): void {
    // Full constraints: enforceQuota=true, enforceDepartment=true
    $recs = $service->recommendSupervisors($proposal, ['CNTT'], 4, 768, true, true, false);
    
    $top1 = $recs[0];
    m84assert($top1->getLecturerId() === 2, "Top-1 candidate under full constraints must be Lecturer 2");
    m84assert($top1->isFeasible(), "Top candidate must be strictly feasible");
    m84assert($top1->getCurrentLoad() < $top1->getQuota(), "Current load must be strictly less than quota");
});

m84test("M8.4-05: EXP-AI-105 grounded evidence explanation cards provide concrete verifiable facts", function () use ($service, $proposal): void {
    // Evidence enabled: generateEvidence=true
    $recs = $service->recommendSupervisors($proposal, ['CNTT'], 4, 768, true, true, true);
    
    $top1 = $recs[0];
    $evidence = $top1->getEvidence();
    m84assert(!empty($evidence), "Evidence cards must not be empty");
    
    $joinedEvidence = implode(" | ", $evidence);
    m84assert(str_contains($joinedEvidence, "Matched Expertise Keywords"), "Evidence must cite matched keywords");
    m84assert(str_contains($joinedEvidence, "Microservices"), "Evidence must identify specific matched skill Microservices");
    m84assert(str_contains($joinedEvidence, "Current Supervision Load"), "Evidence must report operational load fraction");
    m84assert(str_contains($joinedEvidence, "Historical Supervised Theses"), "Evidence must cite past approved count");
});

m84test("M8.4-07: Unavailable provider propagates failure without fabricated recommendations [UNIT]", function () use ($repo,$proposal): void {
    $adapter=new IntelligenceTestEmbedding();
    $adapter->fail=true;
    try {
        (new SupervisorRecommendationService($adapter,$repo))->recommendSupervisors($proposal);
    } catch (RuntimeException $e) {
        m84assert(get_class($e)===RuntimeException::class && $e->getMessage()==='SIMULATED_EMBEDDING_UNAVAILABLE','Exact simulated provider failure propagates');
        m84assert($adapter->calls===1,'No fallback retries or pseudo-vectors');
        return;
    }
    m84assert(false,'Provider failure must not return recommendations');
});

m84test("M8.4-08: Simulation provenance, empty candidate set and unavailable status remain explicit [UNIT]", function () use ($adapter,$service,$proposal): void {
    m84assert($adapter->getProviderMetadata()['evidence_class']==='SIMULATION','No real provider claim');
    m84assert($service->recommendSupervisors($proposal,['NO_SUCH_DEPARTMENT'])===[],'No eligible department returns no candidates');
    $all=$service->recommendSupervisors($proposal,['CNTT'],4,768,false,false,false);
    $unavailable=array_values(array_filter($all,fn($r)=>$r->getLecturerId()===4));
    m84assert(count($unavailable)===1 && $unavailable[0]->getConstraintStatus()===SupervisorRecommendation::STATUS_INELIGIBLE,'Unavailable faculty never marked feasible');
    m84assert($all[count($all)-1]->getLecturerId()===4,'Unavailable faculty penalized below available candidates');
});

m84test("M8.4-06: Empirical benchmark artifacts exist and adhere to research protocol", function (): void {
    $resultsDir = dirname(__DIR__, 2) . '/research/ai/results';
    $jsonFile = $resultsDir . '/EXP_AI_RECOMMENDATION_BENCHMARK.json';
    $mdFile = $resultsDir . '/EXP_AI_RECOMMENDATION_BENCHMARK.md';

    // Container fallback
    if (!file_exists($jsonFile)) {
        $jsonFile = '/var/www/research/ai/results/EXP_AI_RECOMMENDATION_BENCHMARK.json';
        $mdFile = '/var/www/research/ai/results/EXP_AI_RECOMMENDATION_BENCHMARK.md';
    }

    if (!file_exists($jsonFile)) {
        throw new SkippedOptionalException("Empirical benchmark artifact absent (EMPIRICAL_ARTIFACT_ABSENT)");
    }

    m84assert(file_exists($jsonFile), "JSON recommendation benchmark artifact must exist");
    m84assert(file_exists($mdFile), "Markdown recommendation benchmark report must exist");

    $data = json_decode((string)file_get_contents($jsonFile), true);
    m84assert(is_array($data), "JSON must be valid array");
    m84assert(isset($data['results']['EXP-AI-101']), "EXP-AI-101 results must be recorded");
    m84assert(isset($data['results']['EXP-AI-104']), "EXP-AI-104 results must be recorded");
    m84assert(isset($data['results']['EXP-AI-105']), "EXP-AI-105 results must be recorded");
    m84assert((float)$data['results']['EXP-AI-104']['feasible_rate'] === 1.0, "EXP-AI-104 must achieve 100% feasible recommendation rate");
});

echo "\n============================================================\n";
echo "ASSERTIONS: {$assertions}\n";
echo "M8.4 RECOMMENDATION CONSTRAINT RESULTS: {$passed} PASSED, {$skipped} SKIPPED, {$failed} FAILED\n";
echo "============================================================\n";

if ($failed > 0) {
    exit(1);
}
if ($skipped > 0) {
    echo "SUITE STATUS: SKIPPED_OPTIONAL (EMPIRICAL_ARTIFACT_ABSENT)\n";
    exit(77);
}
exit(0);
