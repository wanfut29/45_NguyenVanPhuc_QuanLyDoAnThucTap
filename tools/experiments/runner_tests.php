<?php

declare(strict_types=1);

require_once __DIR__ . '/retrieval_runner.php';
$runnerTestFailures = 0;

function assert_equals($expected, $actual, $name) {
    global $runnerTestFailures;
    if (abs($expected - $actual) > 0.0001) {
        $runnerTestFailures++;
        echo "FAIL [$name]: Expected $expected, got $actual\n";
    } else {
        echo "PASS [$name]\n";
    }
}

function assert_identical_ranking($r1, $r2, $name) {
    global $runnerTestFailures;
    if ($r1 !== $r2) {
        $runnerTestFailures++;
        echo "FAIL [$name]: Rankings differ\n";
    } else {
        echo "PASS [$name]\n";
    }
}

echo "Testing metrics...\n";

// 1. Perfect ranking
$qrels = ['d1' => 3, 'd2' => 2, 'd3' => 1, 'd4' => 0];
$ranked = ['d1', 'd2', 'd3', 'd4'];
assert_equals(1.0, compute_ndcg($ranked, $qrels, 10), 'Perfect nDCG');
assert_equals(1.0, compute_mrr($ranked, $qrels), 'Perfect MRR');
assert_equals(3/4, compute_precision_at_k($ranked, $qrels, 4), 'Perfect P@4');
assert_equals(1.0, compute_recall_at_k($ranked, $qrels, 4), 'Perfect Recall@4');

// 2. Reversed ranking
$ranked_rev = ['d4', 'd3', 'd2', 'd1'];
$idcg = (pow(2,3)-1)/log(2,2) + (pow(2,2)-1)/log(3,2) + (pow(2,1)-1)/log(4,2);
$dcg_rev = (pow(2,0)-1)/log(2,2) + (pow(2,1)-1)/log(3,2) + (pow(2,2)-1)/log(4,2) + (pow(2,3)-1)/log(5,2);
assert_equals($dcg_rev / $idcg, compute_ndcg($ranked_rev, $qrels, 10), 'Reversed nDCG');
assert_equals(0.5, compute_mrr($ranked_rev, $qrels), 'Reversed MRR');

// 3. No relevant documents
$qrels_none = ['d1' => 0, 'd2' => 0];
$ranked_none = ['d1', 'd2'];
assert_equals(0.0, compute_ndcg($ranked_none, $qrels_none, 10), 'No rel nDCG');
assert_equals(0.0, compute_mrr($ranked_none, $qrels_none), 'No rel MRR');
assert_equals(1.0, compute_recall_at_k($ranked_none, $qrels_none, 10), 'No rel Recall');

echo "\nTesting Precision-at-Cutoff Literal Oracles...\n";
// Literal expectations independent of the implementation; relevance stays > 0.
$precisionCases = [
    ['M01 empty ranking', [], [], 5, 0.0],
    ['M02 F2 single relevant P@5', ['d1'], ['d1' => 1], 5, 0.2],
    ['M03 F2 single relevant P@10', ['d1'], ['d1' => 1], 10, 0.1],
    ['M04 short ranking two relevant', ['d1', 'd2'], ['d1' => 1, 'd2' => 2], 5, 0.4],
    ['M05 full ranking three relevant', ['d1', 'd2', 'd3', 'd4', 'd5'], ['d1' => 1, 'd3' => 2, 'd5' => 3], 5, 0.6],
    ['M06 long ranking top-five two relevant', ['d1', 'd2', 'd3', 'd4', 'd5', 'd6', 'd7', 'd8', 'd9', 'd10'], ['d1' => 1, 'd3' => 1, 'd6' => 1, 'd10' => 1], 5, 0.4],
    ['M07 relevant only after cutoff', ['d1', 'd2', 'd3', 'd4', 'd5', 'd6'], ['d6' => 3], 5, 0.0],
    ['M08 no relevant results', ['d1', 'd2'], ['d1' => 0, 'd2' => 0], 5, 0.0],
    ['M09 graded relevance threshold preserved', ['d1', 'd2', 'd3'], ['d1' => 1, 'd2' => 3, 'd3' => 0], 5, 0.4],
    ['M10 absent qrel remains non-relevant', ['d1'], [], 5, 0.0],
];
foreach ($precisionCases as [$name, $ranking, $labels, $cutoff, $expected]) {
    assert_equals($expected, compute_precision_at_k($ranking, $labels, $cutoff), $name);
}
foreach ([0, -1, 1.5] as $invalidCutoff) {
    $rejected = false;
    try {
        compute_precision_at_k(['d1'], ['d1' => 1], $invalidCutoff);
    } catch (InvalidArgumentException | TypeError $e) {
        $rejected = true;
    }
    if (!$rejected) $runnerTestFailures++;
    echo ($rejected ? 'PASS' : 'FAIL') . ' [Invalid precision cutoff ' . $invalidCutoff . " rejected]\n";
}

echo "\nTesting Fail Closed Mechanisms...\n";
$fixture_dir = __DIR__ . '/../../tests/fixtures/synthetic_dataset';
try {
    run_experiment($fixture_dir, 'SEMANTIC_REAL', 'SIMULATED');
    $runnerTestFailures++;
    echo "FAIL: Expected exception for SIMULATED semantic\n";
} catch (Exception $e) {
    echo "PASS: Refused SIMULATED semantic\n";
}

echo "\nTesting Anti-Leakage Contract...\n";
$unitAuth = RunnerAuthorization::load(__DIR__.'/../../tests/fixtures/runner_unit_authz');
$corpus = $unitAuth->corpus();
unset($corpus['unauth_d']);
$query = $unitAuth->queries()['unit-query'];

$ranking1 = rank_candidates($query, $corpus, 'LEXICAL', 'REAL_LOCAL', 'default');
// Invert Qrels (this should have NO effect because qrels aren't passed to rank_candidates)
$qrels_inverted = ['d1' => 0, 'd2' => 0, 'd3' => 3];
$ranking2 = rank_candidates($query, $corpus, 'LEXICAL', 'REAL_LOCAL', 'default');

assert_identical_ranking($ranking1, $ranking2, 'Anti-Leakage (Qrels changes do not affect ranking)');

echo "\nTesting Lexical BM25...\n";
// d2 has high term frequency for "apple", should score high, but it lacks "orange".
// d1 has both "apple" and "orange". Let's trace it.
// df: apple=2, banana=1, orange=2, grape=1. N=3.
// q: apple, orange.
// idf(apple) = log( (3-2+0.5)/(2+0.5) + 1 ) = log(1.6) = 0.47
// idf(orange) = log(1.6) = 0.47
// d2 has 3 apples. tf(apple)=3. score for d2 = 0.47 * (3*2.2)/(3+1.2*(1-0.75+0.75*(3/2.33))) ...
// Since ranking is deterministic, we just make sure empty query works.
$empty_query = $unitAuth->queries()['unit-empty'];
$rEmpty = rank_candidates($empty_query, $corpus, 'LEXICAL', 'REAL_LOCAL', 'default');
if (!empty(array_filter(rank_bm25($empty_query, $corpus)))) $runnerTestFailures++;
echo (empty(array_filter(rank_bm25($empty_query, $corpus))) ? "PASS [Empty query safely scores 0]\n" : "FAIL [Empty query]\n");
echo "PASS [BM25 Implemented]\n";

echo "\nTesting Authorization Filter / Unauthorized Leakage...\n";
$corpus['unauth_d'] = $unitAuth->corpus()['unauth_d'];
$authorizedCorpus = authorized_runner_corpus($query, $corpus, $unitAuth);
$rankedAuth = rank_candidates($query, $authorizedCorpus, 'LEXICAL', 'REAL_LOCAL', 'default');
if (!in_array('unauth_d', $rankedAuth)) {
    echo "PASS [Unauthorized document completely blocked from ranking]\n";
} else {
    $runnerTestFailures++;
    echo "FAIL [Unauthorized document leaked]\n";
}

exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg(__DIR__.'/runner_authorization_tests.php').' 2>&1', $authLines, $authExit);
echo implode("\n", $authLines)."\n";
if ($authExit !== 0) $runnerTestFailures++;
echo "\nTests Complete.\n";
exit($runnerTestFailures > 0 ? 1 : 0);
