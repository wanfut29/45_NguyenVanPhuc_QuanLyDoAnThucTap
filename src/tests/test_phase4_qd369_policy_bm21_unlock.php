<?php

declare(strict_types=1);

/**
 * Targeted Verification Suite for Unlocking 4.1 (QĐ 369/QĐ-ĐHKTCN & BM 2.5) and 4.2 (BM 2.1).
 * Excludes non-CTUT sample file; zero schema changes; runs cleanly on Host PHP and Docker container.
 */

require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/services/DocumentGeneratorService.php';

use App\Services\DocumentGeneratorService;
use SmartThesis\Modules\Evaluation\Application\ResolveGradeAppeal;
use SmartThesis\Modules\Evaluation\Application\UnifiedGradingWorkflow;
use SmartThesis\Modules\Evaluation\Domain\AssessmentAppealUnlockAuditInterface;
use SmartThesis\Modules\Evaluation\Domain\Bm25SourceContract;
use SmartThesis\Modules\Evaluation\Domain\EvaluationTransactionInterface;
use SmartThesis\Modules\Evaluation\Domain\GradeAppeal;
use SmartThesis\Modules\Evaluation\Domain\GradeAppealRepositoryInterface;
use SmartThesis\Modules\Evaluation\Domain\GradeRecord;
use SmartThesis\Modules\Evaluation\Domain\GradeRepositoryInterface;
use SmartThesis\Modules\Evaluation\Domain\GradingPolicyResolver;
use SmartThesis\Modules\Evaluation\Domain\GradingStatus;
use SmartThesis\Modules\Evaluation\Domain\OfficialGradingPolicyQd369;
use SmartThesis\Modules\Evaluation\Domain\UnifiedGradingContract;
use SmartThesis\Modules\Evaluation\Domain\UnifiedGradingRepository;
use SmartThesis\Modules\Evaluation\Presentation\UnifiedGradingController;

$passed = 0;
$failed = 0;
$total = 0;

function q369Test(string $name, callable $fn): void
{
    global $passed, $failed, $total;
    $total++;
    try {
        $fn();
        echo "  [PASS] {$name}\n";
        $passed++;
    } catch (Throwable $e) {
        echo "  [FAIL] {$name}: {$e->getMessage()}\n";
        $failed++;
    }
}

function q369Assert(bool $cond, string $msg): void
{
    if (!$cond) {
        throw new RuntimeException($msg);
    }
}

echo "============================================================\n";
echo " SMART-THESIS: QĐ 369 (4.1) & BM 2.1 (4.2) UNLOCK SUITE\n";
echo "============================================================\n\n";

q369Test('Q369-01: Official CT1 (school) and CT2 (enterprise & TTTN) formulas calculate exact QĐ 369 scores', function (): void {
    // CT1 ĐATN tại Trường: 10% TP2 + 10% TP3 + 80% TP4, TP4 = (CBHD + CBPB + Thư ký + Trưởng ban) / 4
    $ct1 = OfficialGradingPolicyQd369::calculate(false, false, null, 9.0, 5.0, [
        'supervisor' => 8.5,
        'chair' => 8.0,
        'secretary' => 8.5,
        'examiner' => 9.0,
    ]);
    // TP4 = (8.5 + 8.0 + 8.5 + 9.0) / 4 = 8.50; Final = 0.9 + 0.5 + 0.8*8.5 = 8.20
    q369Assert($ct1['formula_code'] === 'CT1' && $ct1['tp1'] === null, 'CT1 metadata mismatch');
    q369Assert($ct1['tp4'] === 8.5 && $ct1['final'] === 8.2, 'CT1 score calculation mismatch');

    // CT2 ĐATN tại doanh nghiệp: 20% TP1 + 10% TP2 + 10% TP3 + 60% TP4
    $ct2 = OfficialGradingPolicyQd369::calculate(false, true, 9.0, 8.0, 10.0, [
        'supervisor' => 8.0,
        'chair' => 8.5,
        'secretary' => 8.0,
        'examiner' => 7.5,
    ]);
    // TP4 = 8.0; Final = 1.8 + 0.8 + 1.0 + 4.8 = 8.4
    q369Assert($ct2['formula_code'] === 'CT2' && $ct2['tp4'] === 8.0 && $ct2['final'] === 8.4, 'CT2 enterprise thesis mismatch');

    // CT2 TTTN (A1): 20% TP1 + 10% TP2 + 10% TP3 + 60% TP4, TP4 = (CBHD + CBPB) / 2
    $tttn = OfficialGradingPolicyQd369::calculate(true, true, 8.5, 9.0, 5.0, [
        'supervisor' => 8.0,
        'examiner' => 9.0,
    ]);
    // TP4 = 8.5; Final = 1.7 + 0.9 + 0.5 + 5.1 = 8.2
    q369Assert($tttn['formula_code'] === 'CT2' && $tttn['tp4'] === 8.5 && $tttn['final'] === 8.2, 'CT2 TTTN mismatch');
});

q369Test('Q369-02: Discrepancy (>2.0), Điều 14 penalty (-25% / -50% / 0), BM 2.6.b conversion, and BM 2.5 TP3 max work accurately', function (): void {
    $panelFlagged = OfficialGradingPolicyQd369::calculate(false, false, null, 8.0, 5.0, [
        'supervisor' => 8.0,
        'chair' => 9.5,
        'secretary' => 7.0,
        'examiner' => 8.0,
    ]);
    q369Assert($panelFlagged['discrepancy'] === true && $panelFlagged['panel_discrepancy'] === true, 'Panel gap > 2.0 must flag');

    $entFlagged = OfficialGradingPolicyQd369::calculate(true, true, 5.5, 8.0, 0.0, [
        'supervisor' => 8.0,
        'examiner' => 8.0,
    ]);
    q369Assert($entFlagged['discrepancy'] === true && $entFlagged['enterprise_discrepancy'] === true, '|TP1 - TP4| > 2.0 must flag');

    $pen2 = OfficialGradingPolicyQd369::calculate(false, false, null, 10.0, 10.0, [
        'supervisor' => 8.0, 'chair' => 8.0, 'secretary' => 8.0, 'examiner' => 8.0,
    ], 2);
    // raw = 1 + 1 + 6.4 = 8.4; *0.75 = 6.3
    q369Assert($pen2['final'] === 6.3, 'Level 2 25% penalty mismatch');

    $pen3 = OfficialGradingPolicyQd369::calculate(false, false, null, 10.0, 10.0, [
        'supervisor' => 8.0, 'chair' => 8.0, 'secretary' => 8.0, 'examiner' => 8.0,
    ], 3);
    q369Assert($pen3['final'] === 4.2, 'Level 3 50% penalty mismatch');

    $failDisc = OfficialGradingPolicyQd369::calculate(false, false, null, 10.0, 10.0, [
        'supervisor' => 8.0, 'chair' => 8.0, 'secretary' => 8.0, 'examiner' => 8.0,
    ], 0, true);
    q369Assert($failDisc['final'] === 0.0, 'Disciplinary failure must result in 0.0');

    // BM 2.6.b: 5x Giỏi (0.30*10=3.0) + 3x Khá (0.30*8.4=2.52) + 5x TB (0.40*6.9=2.76) = 8.28
    $tp1 = OfficialGradingPolicyQd369::convertEnterpriseBm26b([
        'Giỏi', 'Giỏi', 'Giỏi', 'Giỏi', 'Giỏi',
        'Khá', 'Khá', 'Khá',
        'TB', 'TB', 'TB', 'TB', 'TB',
    ]);
    q369Assert($tp1 === 8.28, "BM 2.6.b conversion expected 8.28, got {$tp1}");

    q369Assert(OfficialGradingPolicyQd369::tp3MaxForCriterion(1) === 10.0 && OfficialGradingPolicyQd369::tp3MaxForCriterion(5) === 5.0, 'BM 2.5 TP3 max scores mismatch');
    q369Assert(Bm25SourceContract::sourceStatus()['formula'] === 'APPROVED_QD369_BM25', 'Bm25SourceContract status not updated');
});

q369Test('Q369-03: GradingPolicyResolver approves QĐ 369 by default while rejecting forged or ambiguous sources', function (): void {
    $resolver = new GradingPolicyResolver();
    $approved = $resolver->resolve(['assessment_type' => 'DATN']);
    q369Assert($approved['status'] === 'POLICY_APPROVED' && $approved['version'] === OfficialGradingPolicyQd369::VERSION, 'Default policy must be QĐ 369 approved');

    $verifiedExplicit = $resolver->resolve([], [[
        'policy_id' => OfficialGradingPolicyQd369::POLICY_ID,
        'version' => OfficialGradingPolicyQd369::VERSION,
        'source_hash' => OfficialGradingPolicyQd369::SOURCE_SHA256,
    ]]);
    q369Assert($verifiedExplicit['status'] === 'POLICY_APPROVED', 'Verified QĐ 369 candidate must resolve approved');

    $forged = $resolver->resolve([], [[
        'policy_id' => 'FAKE',
        'version' => '99',
        'source_hash' => str_repeat('a', 64),
        'OFFICIAL_CONFIRMED' => true,
    ]]);
    q369Assert($forged['status'] === 'POLICY_PENDING' && $forged['reason'] === 'BLOCKED_AUTHORITY', 'Forged candidate must still stay POLICY_PENDING');

    $ambig = $resolver->resolve([], [
        ['policy_id' => 'A', 'version' => '1', 'source_hash' => str_repeat('a', 64)],
        ['policy_id' => 'B', 'version' => '2', 'source_hash' => str_repeat('b', 64)],
    ]);
    q369Assert($ambig['status'] === 'POLICY_AMBIGUOUS', 'Conflicting candidates must fail closed as POLICY_AMBIGUOUS');
});

q369Test('Q369-04: UnifiedGradingWorkflow executes draft -> submit_score -> discrepancy block -> finalize -> lock safely', function (): void {
    $repo = new class implements UnifiedGradingRepository {
        public array $ctx = [
            'role' => 'lecturer',
            'assignment' => 'registration:1:supervisor:10',
            'title' => 'Đề tài CTUT',
            'locked' => false,
            'scope' => ['assessment_type' => 'DATN', 'source_type' => 'thesis', 'round' => 1],
        ];
        public array $rows = [];
        public array $audits = [];
        public function transaction(callable $op): mixed { return $op(); }
        public function context(int $reg, int $actor, bool $lock = false): ?array { return ($reg === 1 && $actor === 10) ? $this->ctx : null; }
        public function history(int $reg, int $actor): array { return $this->rows[$reg][$actor] ?? []; }
        public function append(int $reg, int $actor, string $assignment, array $content): array
        {
            $row = ['version' => count($this->history($reg, $actor)) + 1, 'content' => $content];
            $this->rows[$reg][$actor][] = $row;
            return $row;
        }
        public function audit(int $reg, int $actor, string $code, array $metadata): void
        {
            $this->audits[] = compact('reg', 'actor', 'code', 'metadata');
        }
    };

    $wf = new UnifiedGradingWorkflow($repo);
    $v0 = $wf->view(1, 10);
    q369Assert($v0['total'] === null && $v0['official_grading_enabled'] === true, 'Initial total must be null with official grading enabled');

    // Premature finalize rejected
    $premature = $wf->execute(1, 10, 'finalize', [
        'binding' => $v0['context']['binding'],
        'record_version' => 0,
        'request_key' => str_repeat('1', 32),
        'draft' => ['remark' => '', 'evidence_refs' => []],
    ]);
    q369Assert(!$premature['ok'] && $premature['code'] === 'SCORE_REQUIRED_BEFORE_FINALIZE', 'Finalize without score must fail');

    // Discrepancy submission blocked from finalizing unless resolved
    $flagged = $wf->execute(1, 10, 'submit_score', [
        'binding' => $v0['context']['binding'],
        'record_version' => 0,
        'request_key' => str_repeat('2', 32),
        'draft' => ['remark' => 'Có chênh lệch', 'evidence_refs' => ['BM25-01']],
        'scores' => ['tp2' => 8.0, 'tp3' => 5.0, 'supervisor' => 8.0, 'chair' => 9.5, 'secretary' => 6.0, 'examiner' => 8.0],
    ]);
    q369Assert($flagged['ok'] && $flagged['code'] === 'SCORE_FLAGGED_DISCREPANCY', 'Discrepancy flag missing');

    $blockedFinalize = $wf->execute(1, 10, 'finalize', [
        'binding' => $v0['context']['binding'],
        'record_version' => 1,
        'request_key' => str_repeat('3', 32),
        'draft' => ['remark' => '', 'evidence_refs' => []],
    ]);
    q369Assert(!$blockedFinalize['ok'] && $blockedFinalize['code'] === 'DISCREPANCY_RESOLUTION_REQUIRED', 'Flagged score must block finalize');

    // Reconciled valid CT1 score & finalize
    $scored = $wf->execute(1, 10, 'submit_score', [
        'binding' => $v0['context']['binding'],
        'record_version' => 1,
        'request_key' => str_repeat('4', 32),
        'draft' => ['remark' => 'Đã thống nhất điểm', 'evidence_refs' => ['BM25-01']],
        'scores' => ['tp2' => 9.0, 'tp3' => 5.0, 'supervisor' => 8.5, 'chair' => 8.0, 'secretary' => 8.5, 'examiner' => 9.0],
    ]);
    q369Assert($scored['ok'] && $scored['code'] === 'SCORE_SUBMITTED' && $scored['total'] === 8.2, 'Valid score submit mismatch');

    $finalized = $wf->execute(1, 10, 'finalize', [
        'binding' => $v0['context']['binding'],
        'record_version' => 2,
        'request_key' => str_repeat('5', 32),
        'draft' => ['remark' => 'Chốt sổ QĐ 369', 'evidence_refs' => []],
    ]);
    q369Assert($finalized['ok'] && $finalized['code'] === 'GRADE_FINALIZED' && $finalized['total'] === 8.2, 'Finalize failed');

    $ctrl = new UnifiedGradingController($wf);
    $badField = $ctrl->save(10, 'POST', true, [
        'reg_id' => '1', 'action' => 'save_draft', 'binding' => $v0['context']['binding'],
        'record_version' => '3', 'request_key' => str_repeat('6', 32), 'score' => '9',
    ]);
    q369Assert(!$badField['ok'] && $badField['code'] === 'UNKNOWN_FIELD' && $badField['http'] === 422, 'Legacy flat score field must still reject');
});

q369Test('Q369-05: ResolveGradeAppeal executes atomically for Dean while rejecting forged/non-Dean actors', function (): void {
    $deps = new class implements GradeRepositoryInterface, GradeAppealRepositoryInterface, AssessmentAppealUnlockAuditInterface, EvaluationTransactionInterface {
        public ?GradeAppeal $appeal = null;
        public ?GradeRecord $grade = null;
        public int $audits = 0;
        public bool $authorized = true;
        public function canResolveAppeal(int $actor, array $roles): bool { return $this->authorized && $actor === 10 && in_array('dean', $roles, true); }
        public function recordAppealUnlock(GradeAppeal $a, int $actor, string $why, GradeRecord $g): void { $this->audits++; }
        public function findByRegistrationId(int $id): ?GradeRecord { return $this->grade; }
        public function findByRegistrationIdForUpdate(int $id): ?GradeRecord { return $this->grade; }
        public function save(GradeRecord|GradeAppeal $r): int { return 1; }
        public function updateGradingStatus(int $id, GradingStatus $s): bool { return true; }
        public function getRegistrationEvaluationMetadata(int $id): ?array { return null; }
        public function findById(int $id): ?GradeAppeal { return $this->appeal; }
        public function findByIdForUpdate(int $id): ?GradeAppeal { return $this->appeal; }
        public function findLatestByRegistrationId(int $id, int $s): ?GradeAppeal { return null; }
        public function findPendingByRegistrationId(int $id): ?GradeAppeal { return null; }
        public function listPendingAppeals(): array { return []; }
        public function beginTransaction(): void {}
        public function commit(): void {}
        public function rollBack(): void {}
        public function inTransaction(): bool { return false; }
    };
    $deps->appeal = new GradeAppeal(1, 55, 100, 'Phúc khảo điểm TP4');
    $deps->grade = new GradeRecord(9, 55, 'thesis', null, 8.0, 5.0, 8.0, null, 8.0, 8.0, 8.0, 7.7, 'Đã chốt', null, 8.0, 8.0, 8.0, new GradingStatus(GradingStatus::FINALIZED));

    $useCase = new ResolveGradeAppeal($deps, $deps, $deps);
    $denied = $useCase->execute(1, 99, ['lecturer'], 'approved', 'Unauthorized');
    q369Assert(!$denied->isSuccess() && $deps->audits === 0, 'Non-dean actor must be denied');

    $ok = $useCase->execute(1, 10, ['dean'], 'approved', 'Đồng ý phúc khảo theo QĐ 369');
    q369Assert($ok->isSuccess() && $deps->audits === 1 && $deps->grade->getGradingStatus()->isPending(), 'Approved appeal must audit unlock and set grade pending');
});

q369Test('Q369-06: DocumentGeneratorService::renderCouncilListBM21Html & PDF render CTUT BM 2.1 with XSS escaping', function (): void {
    $pdoStub = new class extends PDO {
        public function __construct() {}
        public function prepare(string $query, array $options = []): PDOStatement|false
        {
            return new class($query) extends PDOStatement {
                public function __construct(private string $q) {}
                public function execute(?array $params = null): bool { return true; }
                public function fetch(int $mode = PDO::FETCH_DEFAULT, int $cursorOrientation = PDO::FETCH_ORI_NEXT, int $cursorOffset = 0): mixed
                {
                    if (str_contains($this->q, 'registration_rounds')) {
                        return ['id' => 5, 'semester' => 'HK2', 'academic_year' => '2025-2026'];
                    }
                    return false;
                }
                public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array
                {
                    if (str_contains($this->q, "t.type = 'thesis'")) {
                        return [[
                            'defense_id' => 77,
                            'student_name' => 'Nguyễn Văn <script>alert(1)</script>',
                            'student_code' => '2100001',
                            'class_name' => 'CNTT21A',
                            'department' => 'CNTT',
                            'topic_title' => 'Hệ thống Smart-Thesis',
                        ]];
                    }
                    if (str_contains($this->q, 'defense_council_members')) {
                        return [
                            ['defense_id' => 77, 'council_role' => 'Chủ tịch', 'full_name' => 'TS. Trưởng Ban'],
                            ['defense_id' => 77, 'council_role' => 'Thư ký', 'full_name' => 'ThS. Thư Ký'],
                            ['defense_id' => 77, 'council_role' => 'Phản biện', 'full_name' => 'TS. Phản Biện'],
                        ];
                    }
                    return [];
                }
            };
        }
    };

    $svc = new DocumentGeneratorService($pdoStub);
    $html = $svc->renderCouncilListBM21Html(5, ['decision_number' => '369', 'cohort' => 'K2021', 'faculty_name' => 'Công nghệ thông tin']);
    q369Assert(str_contains($html, 'BM 2.1 - Danh sách Ban chấm') && str_contains($html, '369/QĐ-ĐHKTCN'), 'BM 2.1 header mismatch');
    foreach (['STT', 'MSSV', 'Họ và tên', 'Lớp', 'Khóa', 'Tên đề tài', 'Thư ký', 'Phản biện', 'Trưởng ban'] as $col) {
        q369Assert(str_contains($html, $col), "Missing BM 2.1 column {$col}");
    }
    q369Assert(str_contains($html, 'TS. Trưởng Ban') && str_contains($html, 'ThS. Thư Ký') && str_contains($html, 'TS. Phản Biện'), 'Role mapping mismatch');
    q369Assert(!str_contains($html, '<script>alert(1)') && str_contains($html, '&lt;script&gt;'), 'XSS must be escaped in BM 2.1');
    q369Assert(!str_contains($html, 'Nguyễn Trung Việt'), 'Hardcoded personal signer name must be removed');

    $pdf = $svc->generateCouncilListBM21(5, ['decision_number' => '369']);
    q369Assert(str_starts_with($pdf, '%PDF-'), 'BM 2.1 must generate real PDF bytes');
});

q369Test('Q369-07: Export API/UI unlocked and excluded non-CTUT DOCX is never referenced in src/', function (): void {
    $bulk = (string) file_get_contents(dirname(__DIR__) . '/api/export_bulk.php');
    q369Assert(!str_contains($bulk, 'SOURCE_TEMPLATE_REQUIRED') && str_contains($bulk, 'generateCouncilListBM21'), 'api/export_bulk.php BM 2.1 not unlocked');
    q369Assert(str_contains($bulk, 'CsrfManager::validateToken') && str_contains($bulk, 'checkRoles('), 'Security guards removed in export_bulk.php');

    $center = (string) file_get_contents(dirname(__DIR__) . '/admin/export_center.php');
    q369Assert(str_contains($center, 'BM 1.1') && str_contains($center, 'name="type" value="councils"'), 'export_center.php missing BM 1.1 / BM 2.1 form');

    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__), FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
        $path = str_replace('\\', '/', $file->getPathname());
        if (!$file->isFile() || $file->getExtension() !== 'php' || str_contains($path, '/vendor/') || basename($path) === basename(__FILE__) || basename($path) === 'test_phase4_trust_interoperability.php') {
            continue;
        }
        $code = (string) file_get_contents($path);
        q369Assert(!str_contains($code, 'Bien ban cham bao cao tot nghiep') && !str_contains($code, 'NÔNG LÂM'), "Excluded non-CTUT template referenced in {$path}");
    }
});

echo "\n============================================================\n";
echo "QĐ 369 & BM 2.1 UNLOCK RESULTS: {$passed}/{$total} PASS, {$failed} FAIL\n";
echo "============================================================\n";
exit($failed === 0 ? 0 : 1);
