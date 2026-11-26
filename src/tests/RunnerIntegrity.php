<?php
declare(strict_types=1);

// Harness-only protocol: exit 77 = declared skip; exit 78 = blocked prerequisite.
// Both must occur before any assertion output. Runtime never changes criticality.
function runnerStatus(string $criticality, int $exit, string $output, ?string $completionPattern = null): string
{
    if (!in_array($criticality, ['MANDATORY', 'OPTIONAL'], true)) return 'RUNNER_ERROR';
    $failure = $criticality === 'MANDATORY' ? 'FAILED' : 'FAILED_OPTIONAL';
    $assertionFailed = preg_match('/^\s*(?:❌\s*)?(?:\[(?:FAIL|FAILED)\]|FAIL\s)/mu', $output) === 1;
    if ($exit === 77 || $exit === 78) {
        // Declared prerequisites must stop before assertions start.
        if (preg_match('/^\s*(?:\[(?:PASS|FAIL)\]|(?:PASS|FAIL)\s)/m', $output)) return $failure;
        return ($exit === 77 ? 'SKIPPED_' : 'BLOCKED_') . $criticality;
    }
    if ($exit !== 0 || $assertionFailed
        || preg_match('/^\s*(?:PHP )?(?:Fatal error:|Parse error:|Uncaught |SQLSTATE\[)|^\[EXCEPTION\]|^RUNNER_STATE=FAILED/m', $output)) {
        return $failure;
    }
    // The runner supplies a suite-specific completion contract. Generic calls still
    // require a recognized, successful summary; silence or a startup banner fails.
    $completionPattern ??= '/^(?:TEST_SUMMARY passed=[1-9]\d* failed=0|All [1-9]\d* tests passed\.)\s*$/m';
    return preg_match($completionPattern, $output) === 1 ? 'PASSED' : $failure;
}

function runnerRegistryValid(array $registry): bool
{
    $ids = [];
    foreach ($registry as $file => $meta) {
        if (!isset($meta['id'], $meta['criticality']) || isset($ids[$meta['id']]) || !in_array($meta['criticality'], ['MANDATORY', 'OPTIONAL'], true)) return false;
        $ids[$meta['id']] = true;
    }
    return true;
}

function runnerSummary(array $registry, array $results): array
{
    $counts = [];
    foreach (['MANDATORY', 'OPTIONAL'] as $c) $counts[$c] = ['total'=>0,'passed'=>0,'failed'=>0,'blocked'=>0,'skipped'=>0];
    $error = !runnerRegistryValid($registry) || count($registry) !== count($results);
    foreach ($registry as $file => $meta) {
        $c = $meta['criticality'] ?? '';
        if (!isset($counts[$c])) { $error = true; continue; }
        $counts[$c]['total']++;
        $status = $results[$file]['status'] ?? 'RUNNER_ERROR';
        $map = ['PASSED'=>'passed', ($c === 'MANDATORY' ? 'FAILED' : 'FAILED_OPTIONAL')=>'failed', 'BLOCKED_'.$c=>'blocked', 'SKIPPED_'.$c=>'skipped'];
        if (!isset($map[$status])) { $error = true; continue; }
        $counts[$c][$map[$status]]++;
    }
    foreach ($counts as $row) if ($row['total'] !== $row['passed']+$row['failed']+$row['blocked']+$row['skipped']) $error=true;
    $m=$counts['MANDATORY'];
    $clean= !$error && $m['passed']===$m['total'] && $m['failed']===0 && $m['blocked']===0 && $m['skipped']===0;
    return ['counts'=>$counts,'registered_total'=>count($registry),'runner_error'=>$error,'exit_code'=>$clean ? 0 : 1];
}
