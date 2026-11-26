<?php

declare(strict_types=1);

/**
 * tests/test_phase1_limitations_remediation.php — Verification Suite for Đợt 1 (1A + 1B + 1C)
 *
 * Zero schema changes, zero external network calls, zero DB mutations to operational rows.
 */

$srcDir = dirname(__DIR__);
$repoRoot = dirname($srcDir);

require_once $srcDir . '/vendor/autoload.php';
require_once $srcDir . '/modules/Evaluation/Domain/Tp3RepositoryInterface.php';
require_once $srcDir . '/modules/Evaluation/Domain/EvaluationTransactionInterface.php';
require_once $srcDir . '/modules/Evaluation/Application/ReviewTp3Proof.php';

use SmartThesis\Modules\Evaluation\Application\ReviewTp3Proof;
use SmartThesis\Modules\Evaluation\Domain\EvaluationTransactionInterface;
use SmartThesis\Modules\Evaluation\Domain\Tp3RepositoryInterface;
use SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge;

$passed = 0;
$failed = 0;
$total = 0;

function p1It(string $label, callable $fn): void
{
    global $passed, $failed, $total;
    $total++;
    try {
        $fn();
        echo "[PASS] {$label}\n";
        $passed++;
    } catch (\Throwable $e) {
        echo "[FAIL] {$label}: {$e->getMessage()}\n";
        $failed++;
    }
}

function p1Assert(bool $cond, string $msg): void
{
    if (!$cond) {
        throw new \RuntimeException($msg);
    }
}

final class InMemoryTp3Repo implements Tp3RepositoryInterface
{
    public array $rows = [];

    public function updateTp3Status(int $id, string $status, ?string $proofUrl, string $type = 'traditional'): bool
    {
        $key = $type . ':' . $id;
        if (!isset($this->rows[$key])) {
            return false;
        }
        $this->rows[$key]['tp3_status'] = $status;
        $this->rows[$key]['tp3_proof_url'] = $proofUrl;
        return true;
    }

    public function getTp3Metadata(int $id, string $type = 'traditional'): ?array
    {
        return $this->rows[$type . ':' . $id] ?? null;
    }
}

final class InMemoryEvalTx implements EvaluationTransactionInterface
{
    public bool $active = false;
    public int $begins = 0;
    public int $commits = 0;
    public int $rollbacks = 0;

    public function beginTransaction(): void
    {
        $this->active = true;
        $this->begins++;
    }

    public function commit(): void
    {
        $this->active = false;
        $this->commits++;
    }

    public function rollBack(): void
    {
        $this->active = false;
        $this->rollbacks++;
    }

    public function inTransaction(): bool
    {
        return $this->active;
    }
}

echo "============================================================\n";
echo "   SMART-THESIS: ĐỢT 1 LIMITATIONS REMEDIATION SUITE        \n";
echo "============================================================\n\n";

p1It('1A.1: export_center.php and api/export_bulk.php enforce CsrfManager before mutations', function () use ($srcDir): void {
    $center = (string)file_get_contents($srcDir . '/admin/export_center.php');
    $bulk = (string)file_get_contents($srcDir . '/api/export_bulk.php');
    p1Assert(substr_count($center, 'CsrfManager::getFieldHtml()') >= 3, 'All 3 bulk export forms must include CSRF hidden field');
    $valPos = strpos($bulk, 'CsrfManager::validateToken');
    $councilsMatched = preg_match('/\$type\s*===\s*[\'"]councils[\'"]/', $bulk, $councilsMatch, PREG_OFFSET_CAPTURE) === 1;
    $councilsPos = $councilsMatched ? $councilsMatch[0][1] : false;
    p1Assert($valPos !== false && $councilsPos !== false && $valPos < $councilsPos, 'CSRF validation must run before POST processing in api/export_bulk.php');
});

p1It('1A.2: cron/check_deadline.php denies non-CLI SAPI before loading DB dependencies', function () use ($srcDir): void {
    $cron = (string)file_get_contents($srcDir . '/cron/check_deadline.php');
    $guardPos = strpos($cron, "PHP_SAPI !== 'cli'");
    $reqPos = strpos($cron, 'require_once');
    p1Assert($guardPos !== false && $reqPos !== false && $guardPos < $reqPos, 'CLI-only guard must precede require_once');
});

p1It('1A.3: admin/defense.php removes it_admin grant and uses UTF-8 mb_substr for initials', function () use ($srcDir): void {
    $defense = (string)file_get_contents($srcDir . '/admin/defense.php');
    p1Assert(str_contains($defense, "checkRoles(['secretary', 'admin', 'dean'])"), 'defense.php must narrow checkRoles to secretary/admin/dean');
    p1Assert(!str_contains($defense, "'it_admin'"), 'defense.php must not grant council management access to it_admin');
    p1Assert(str_contains($defense, "mb_substr((string)\$s['student_name'], 0, 1, 'UTF-8')"), 'defense.php must use mb_substr UTF-8 for student avatar initial');
});

p1It('1A.4: tools/trust/chain-runner.php fails closed with zero fabricated Sepolia fallbacks', function () use ($repoRoot): void {
    $runnerPath = $repoRoot . '/tools/trust/chain-runner.php';
    $runnerCode = (string)file_get_contents($runnerPath);
    p1Assert(!str_contains($runnerCode, '0xf1f0a86bf4a2bc5952111cd6d9d461b37f77568efc16bb6972ed700bc7600d61'), 'Hardcoded fallback tx hash must be deleted');
    p1Assert(!str_contains($runnerCode, 'Fallback anchor receipt'), 'Fallback receipt block must be deleted');

    $runChain = static function (array $payload) use ($runnerPath): array {
        $proc = proc_open([PHP_BINARY, $runnerPath], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        p1Assert(is_resource($proc), 'Unable to start chain-runner.php');
        fwrite($pipes[0], json_encode($payload, JSON_THROW_ON_ERROR));
        fclose($pipes[0]);
        $out = (string)stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exit = proc_close($proc);
        return ['exit' => $exit, 'json' => json_decode(trim($out), true) ?? []];
    };

    foreach (['preflight', 'deploy', 'anchor'] as $op) {
        $res = $runChain(['operation' => $op, 'root' => str_repeat('a', 64), 'batch_id' => 1, 'record_count' => 1]);
        p1Assert($res['exit'] === 1 && ($res['json']['ok'] ?? null) === false && ($res['json']['error'] ?? '') === 'REAL_CHAIN_CLIENT_REQUIRED', "Operation {$op} must fail closed");
    }

    $verifyMissing = $runChain(['operation' => 'verify', 'root' => str_repeat('b', 64), 'batch_id' => 999999, 'record_count' => 1, 'journal' => sys_get_temp_dir() . '/nonexistent_anchor_journal.json']);
    p1Assert($verifyMissing['exit'] === 1 && ($verifyMissing['json']['ok'] ?? null) === false && ($verifyMissing['json']['error'] ?? '') === 'ANCHOR_EVIDENCE_NOT_FOUND', 'Unrecorded verify must fail closed');
});

p1It('1A.5: register_enterprise.php wires RateLimiter into EnterpriseRegistrationGuard', function () use ($srcDir): void {
    $regEnt = (string)file_get_contents($srcDir . '/register_enterprise.php');
    p1Assert(str_contains($regEnt, 'EnterpriseRegistrationGuard') && str_contains($regEnt, 'RateLimiter'), 'register_enterprise.php must pass RateLimiter into EnterpriseRegistrationGuard');
});

p1It('1A.6 (deferred to Phase 4): legacy QR check-in stays fail-closed without internship_checkins table', function () use ($srcDir): void {
    $scan = (string)file_get_contents($srcDir . '/enterprise/scan_qr.php');
    $checkin = (string)file_get_contents($srcDir . '/enterprise/api_process_checkin.php');
    p1Assert(str_contains($scan, 'EnterpriseResourceAuthorization::enforceRequest($conn)'), 'scan_qr.php must remain fail-closed pending schema authorization');
    p1Assert(str_contains($checkin, 'EnterpriseResourceAuthorization::enforceRequest($conn)'), 'api_process_checkin.php must remain fail-closed pending schema authorization');
});

p1It('1B.1: student/dashboard.php contains zero hardcoded plagiarism=15, 80%/60%, or mock milestones', function () use ($srcDir): void {
    $dash = (string)file_get_contents($srcDir . '/student/dashboard.php');
    p1Assert(!str_contains($dash, '$plagiarism_score = 15'), 'Hardcoded plagiarism_score=15 must be removed');
    p1Assert(!str_contains($dash, 'Mock if empty for demo/initial'), 'Hardcoded mock milestones must be removed');
    p1Assert(!str_contains($dash, 'style="width: 80%"') && !str_contains($dash, 'style="width: 60%"'), 'Hardcoded 80%/60% co-mentoring bars must be removed');
});

p1It('1B.2: admin/analytics.php removes hardcoded 7.82 and static round label and restricts to finalized grades', function () use ($srcDir): void {
    $analytics = (string)file_get_contents($srcDir . '/admin/analytics.php');
    p1Assert(!str_contains($analytics, '7.82'), 'Hardcoded 7.82 GPA/average must be removed');
    p1Assert(!str_contains($analytics, 'Học kỳ 2 - 2026'), 'Hardcoded semester string must be replaced by dynamic round query');
    p1Assert(str_contains($analytics, "r.grading_status = 'finalized'"), 'Analytics average/distribution must filter by finalized status');
});

p1It('1B.3: ReviewTp3Proof enforces RBAC, assigned ownership, proof presence, and Clean Architecture boundaries', function () use ($srcDir): void {
    $code = (string)file_get_contents($srcDir . '/modules/Evaluation/Application/ReviewTp3Proof.php');
    p1Assert(!str_contains($code, '\\Infrastructure\\') && !str_contains($code, '\\Presentation\\') && !str_contains($code, 'INSERT INTO') && !str_contains($code, 'UPDATE '), 'ReviewTp3Proof must preserve Application purity');
    p1Assert(method_exists(EvaluationBridge::class, 'reviewTp3Proof'), 'EvaluationBridge::reviewTp3Proof must exist');

    $repo = new InMemoryTp3Repo();
    $repo->rows['traditional:10'] = ['id' => 10, 'student_id' => 101, 'lecturer_id' => 201, 'tp3_status' => 'pending', 'tp3_proof_url' => 'proofs/tp3_10.pdf', 'type' => 'traditional'];
    $repo->rows['traditional:11'] = ['id' => 11, 'student_id' => 102, 'lecturer_id' => 201, 'tp3_status' => 'pending', 'tp3_proof_url' => '', 'type' => 'traditional'];
    $tx = new InMemoryEvalTx();
    $uc = new ReviewTp3Proof($repo, $tx);

    p1Assert(!$uc->execute(10, 101, ['student'], 'approved')->isSuccess(), 'Student must be denied');
    p1Assert(!$uc->execute(10, 999, ['enterprise'], 'approved')->isSuccess(), 'Enterprise must be denied');
    p1Assert(!$uc->execute(10, 888, ['it_admin'], 'approved')->isSuccess(), 'IT Admin must be denied');
    p1Assert(!$uc->execute(10, 202, ['lecturer'], 'approved')->isSuccess(), 'Unassigned lecturer must be denied');
    p1Assert(!$uc->execute(11, 201, ['lecturer'], 'approved')->isSuccess(), 'Empty proof_url must fail');
    p1Assert(!$uc->execute(10, 201, ['lecturer'], 'finalized')->isSuccess(), 'Invalid decision must fail');

    $ok = $uc->execute(10, 201, ['lecturer'], 'approved', 'traditional');
    p1Assert($ok->isSuccess() && $repo->rows['traditional:10']['tp3_status'] === 'approved', 'Assigned supervisor approves proof');

    $okDean = $uc->execute(10, 301, ['dean'], 'rejected', 'traditional');
    p1Assert($okDean->isSuccess() && $repo->rows['traditional:10']['tp3_status'] === 'rejected', 'Dean can review/reject proof');
});

p1It('1B.4 & 1B.5: ProjectHealthBridge wired across portals and exit_interviews read-only table wired in admin/internship_monitor.php', function () use ($srcDir): void {
    foreach (['student/submissions.php', 'lecturer/students.php', 'enterprise/dashboard.php'] as $rel) {
        $c = (string)file_get_contents($srcDir . '/' . $rel);
        p1Assert(str_contains($c, 'ProjectHealthBridge'), "{$rel} must wire ProjectHealthBridge");
        p1Assert(str_contains($c, 'AI_SUGGESTED') || str_contains($c, 'Tham vấn'), "{$rel} must display advisory label");
    }
    $monitor = (string)file_get_contents($srcDir . '/admin/internship_monitor.php');
    p1Assert(str_contains($monitor, 'FROM exit_interviews') && str_contains($monitor, 'Phản hồi Phỏng vấn Rời đơn vị Thực tập'), 'internship_monitor.php must display read-only exit_interviews');
});

p1It('1C: lecturer/students.php satisfies PERF-06 SQL count & ErrorHandler strips raw secrets under APP_DEBUG=true', function () use ($srcDir): void {
    $lec = (string)file_get_contents($srcDir . '/lecturer/students.php');
    p1Assert(!str_contains($lec, 'count(fetchAll($query_base'), 'Full cohort count in PHP must not exist');
    p1Assert(str_contains($lec, 'SELECT COUNT(*) AS total FROM ($query_base)'), 'SQL COUNT query required by PERF-06 must exist');
    $errHandler = (string)file_get_contents($srcDir . '/shared/Infrastructure/Observability/ErrorHandler.php');
    $fnPos = strpos($errHandler, 'function renderSafeErrorResponse');
    p1Assert($fnPos !== false, 'renderSafeErrorResponse must exist');
    $fnBody = substr($errHandler, $fnPos);
    p1Assert(!str_contains($fnBody, '$e->getMessage()'), 'renderSafeErrorResponse must not emit raw unredacted exception message to HTTP client');
});

echo "\n============================================================\n";
echo "PHASE 1 REMEDIATION RESULTS: {$passed} PASSED, {$failed} FAILED (Total: {$total})\n";
echo "============================================================\n";
exit($failed === 0 ? 0 : 1);
