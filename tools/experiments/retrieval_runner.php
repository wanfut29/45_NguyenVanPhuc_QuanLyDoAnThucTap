<?php

declare(strict_types=1);

/**
 * EXP-RUNNER-01H: Reproducible Retrieval Experiment Runner
 * Remediated to isolate qrels from retrieval.
 */

// Avoid the HTTP exception handler: research CLI failures must have nonzero exits.
require_once __DIR__ . '/../../src/vendor/autoload.php';
require_once __DIR__ . '/../../src/config/env.php';
require_once __DIR__ . '/CertifiedEmbeddingClient.php';
require_once __DIR__ . '/RunnerAuthorization.php';
if (file_exists(__DIR__ . '/../../vendor/autoload.php')) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}

// ---------------------------------------------------------
// PHASE D: EVALUATION HELPERS
// ---------------------------------------------------------

function compute_ndcg(array $ranked_doc_ids, array $qrels, int $k = 10): float {
    $dcg = 0.0;
    $idcg = 0.0;

    // DCG
    $count = 0;
    foreach ($ranked_doc_ids as $doc_id) {
        if ($count >= $k) break;
        $rel = $qrels[$doc_id] ?? 0;
        $dcg += (pow(2, $rel) - 1) / log($count + 2, 2);
        $count++;
    }

    // IDCG
    $ideal_rels = array_values($qrels);
    rsort($ideal_rels);
    $count = 0;
    foreach ($ideal_rels as $rel) {
        if ($count >= $k) break;
        $idcg += (pow(2, $rel) - 1) / log($count + 2, 2);
        $count++;
    }

    return $idcg > 0 ? $dcg / $idcg : 0.0;
}

function compute_mrr(array $ranked_doc_ids, array $qrels): float {
    $rank = 1;
    foreach ($ranked_doc_ids as $doc_id) {
        if (($qrels[$doc_id] ?? 0) > 0) {
            return 1.0 / $rank;
        }
        $rank++;
    }
    return 0.0;
}

function compute_precision_at_k(array $ranked_doc_ids, array $qrels, int $k): float {
    if ($k <= 0) {
        throw new InvalidArgumentException('Precision cutoff must be a positive integer.');
    }
    $relevant_count = 0;
    $count = 0;
    foreach ($ranked_doc_ids as $doc_id) {
        if ($count >= $k) break;
        if (($qrels[$doc_id] ?? 0) > 0) $relevant_count++;
        $count++;
    }
    // Missing ranked positions are non-relevant; the cutoff denominator stays K.
    return $relevant_count / $k;
}

function compute_recall_at_k(array $ranked_doc_ids, array $qrels, int $k): float {
    $total_relevant = count(array_filter($qrels, fn($r) => $r > 0));
    if ($total_relevant === 0) return 1.0;

    $relevant_count = 0;
    $count = 0;
    foreach ($ranked_doc_ids as $doc_id) {
        if ($count >= $k) break;
        if (($qrels[$doc_id] ?? 0) > 0) $relevant_count++;
        $count++;
    }
    return $relevant_count / $total_relevant;
}

// ---------------------------------------------------------
// PHASE C: RETRIEVAL HELPERS
// ---------------------------------------------------------

function tokenize_simple(string $text): array {
    $text = mb_strtolower($text, 'UTF-8');
    $text = preg_replace('/[^\p{L}\p{N}\s]/u', '', $text);
    return array_values(array_filter(explode(' ', $text), fn($t) => trim($t) !== ''));
}

function rank_bm25(array $query, array $authorizedCorpus, float $k1 = 1.2, float $b = 0.75): array {
    $N = count($authorizedCorpus);
    if ($N === 0) return [];

    $docLengths = [];
    $totalLen = 0;
    $docTokens = [];
    $df = [];

    foreach ($authorizedCorpus as $docId => $doc) {
        $tokens = tokenize_simple($doc['text'] ?? '');
        $docTokens[$docId] = $tokens;
        $len = count($tokens);
        $docLengths[$docId] = $len;
        $totalLen += $len;

        $uniqueTokens = array_unique($tokens);
        foreach ($uniqueTokens as $t) {
            $df[$t] = ($df[$t] ?? 0) + 1;
        }
    }
    $avgdl = $N > 0 ? $totalLen / $N : 1;
    if ($avgdl == 0) $avgdl = 1;

    $qTokens = tokenize_simple($query['text'] ?? '');

    $scores = [];
    foreach ($authorizedCorpus as $docId => $doc) {
        $score = 0.0;
        $tokens = $docTokens[$docId];
        $tfMap = array_count_values($tokens);
        $dl = $docLengths[$docId];

        foreach ($qTokens as $qt) {
            if (!isset($df[$qt])) continue;

            // IDF using standard formula: log( (N - df + 0.5) / (df + 0.5) + 1 )
            $idf = log( ($N - $df[$qt] + 0.5) / ($df[$qt] + 0.5) + 1.0 );

            $tf = $tfMap[$qt] ?? 0;
            $num = $tf * ($k1 + 1);
            $den = $tf + $k1 * (1 - $b + $b * ($dl / $avgdl));

            $score += $idf * ($num / $den);
        }
        $scores[$docId] = $score;
    }

    return $scores; // return associative array of docId => score
}

function cosine_similarity(array $u, array $v): float {
    $dot = 0.0;
    $normU = 0.0;
    $normV = 0.0;
    for ($i = 0; $i < count($u); $i++) {
        $dot += $u[$i] * $v[$i];
        $normU += $u[$i] * $u[$i];
        $normV += $v[$i] * $v[$i];
    }
    if ($normU == 0 || $normV == 0) return 0.0;
    return $dot / (sqrt($normU) * sqrt($normV));
}

function rank_semantic(array $query, array $authorizedCorpus, string $model_id, ?CertifiedEmbeddingClient $client = null): array {
    if ($model_id !== \SmartThesis\Modules\Intelligence\Infrastructure\Adapter\LocalEmbeddingAdapter::DEFAULT_MODEL) {
        throw new RuntimeException('Runner requires certified multilingual-e5-small.');
    }
    if (empty($authorizedCorpus)) return [];
    $client ??= new CertifiedEmbeddingClient();
    $queryVector = $client->embed($query['text'] ?? '', 'query');
    $scores = [];
    foreach ($authorizedCorpus as $docId => $doc) {
        $passageVector = $client->embed($doc['text'] ?? '', 'passage');
        $scores[$docId] = cosine_similarity($queryVector, $passageVector);
    }
    return $scores;
}

function normalize_min_max(array $scores): array {
    if (empty($scores)) return [];
    $max = max($scores);
    $min = min($scores);

    $res = [];
    foreach ($scores as $id => $s) {
        if ($max == $min) {
            $res[$id] = 0.0;
        } else {
            $res[$id] = ($s - $min) / ($max - $min);
        }
    }
    return $res;
}

function authorized_runner_corpus(array $query, array $corpus, ?RunnerAuthorization $authorization = null): array {
    $authorization ??= RunnerAuthorization::forQuery($query);
    return $authorization->filter($query, $corpus);
}

function rank_candidates(array $query, array $authorizedCorpus, string $mode, string $embedding_provenance, string $model_id, float $alpha = 0.5, ?CertifiedEmbeddingClient $client = null, ?RunnerAuthorization $authorization = null): array {
    if (!in_array($mode, ['LEXICAL', 'SEMANTIC_REAL', 'HYBRID'], true)) {
        throw new InvalidArgumentException('Unknown retrieval mode.');
    }
    if (!is_finite($alpha) || $alpha < 0 || $alpha > 1) {
        throw new InvalidArgumentException('Hybrid alpha must be finite and within [0,1].');
    }
    if ($mode !== 'LEXICAL' && $embedding_provenance !== 'REAL_LOCAL_MODEL') {
        throw new RuntimeException('Caller provenance cannot bypass the certified provider contract.');
    }
    $authorizedCorpus = authorized_runner_corpus($query, $authorizedCorpus, $authorization);
    $scores = [];
    if ($mode === 'LEXICAL') {
        $scores = rank_bm25($query, $authorizedCorpus);
    } elseif ($mode === 'SEMANTIC_REAL') {
        $scores = rank_semantic($query, $authorizedCorpus, $model_id, $client);
    } elseif ($mode === 'HYBRID') {
        $lexScores = rank_bm25($query, $authorizedCorpus);
        $semScores = rank_semantic($query, $authorizedCorpus, $model_id, $client);

        $normLex = normalize_min_max($lexScores);
        $normSem = normalize_min_max($semScores);

        foreach ($authorizedCorpus as $did => $doc) {
            $scores[$did] = $alpha * ($normLex[$did] ?? 0.0) + (1 - $alpha) * ($normSem[$did] ?? 0.0);
        }
    } else {
        throw new RuntimeException("Unknown mode: $mode");
    }

    // Sort descending by score, tie-break ascending by docId for determinism
    uksort($scores, function($a, $b) use ($scores) {
        if (abs($scores[$a] - $scores[$b]) < 0.000001) {
            return strcmp($a, $b); // Ascending tie-break
        }
        return $scores[$b] <=> $scores[$a];
    });

    return array_keys($scores);
}

// ---------------------------------------------------------
// MAIN RUNNER
// ---------------------------------------------------------

function run_experiment($dataset_dir, $mode, $embedding_provenance, $model_id = 'intfloat/multilingual-e5-small', $hybrid_alpha = 0.5, ?CertifiedEmbeddingClient $client = null) {
    // PHASE A - INPUT VALIDATION
    $manifest_file = $dataset_dir . '/dataset_manifest.json';
    if (!file_exists($manifest_file)) throw new RuntimeException("Manifest missing.");

    $manifestObject = RunnerStrictJson::decode(file_get_contents($manifest_file));
    if (!$manifestObject instanceof stdClass) throw new RuntimeException('Invalid dataset manifest.');
    $manifest = get_object_vars($manifestObject);
    if (!($manifest['hashes'] ?? null) instanceof stdClass) throw new RuntimeException('Invalid artifact hashes.');
    $manifest['hashes'] = get_object_vars($manifest['hashes']);
    foreach (['corpus.jsonl','queries.jsonl','qrels.csv'] as $requiredFile) {
        if (!isset($manifest['hashes'][$requiredFile])) throw new RuntimeException('Missing required artifact digest.');
    }
    if (($manifest['source_classification'] ?? null) !== 'SYNTHETIC') throw new RuntimeException('This baseline runner gate accepts synthetic engineering data only.');
    if (!isset($manifest['dataset_version'])) throw new RuntimeException("Unknown dataset version.");

    foreach ($manifest['hashes'] as $filename => $expected_hash) {
        $path = $dataset_dir . '/' . $filename;
        if (!file_exists($path)) throw new RuntimeException("Missing artifact: " . $filename);
        if (hash_file('sha256', $path) !== $expected_hash) {
            throw new RuntimeException("Hash mismatch for " . $filename);
        }
    }

    if (in_array($mode, ['SEMANTIC_REAL', 'HYBRID'])) {
        if (!in_array($embedding_provenance, ['REAL_LOCAL_MODEL'])) {
            throw new RuntimeException("Semantic/Hybrid mode requires valid real embedding provenance.");
        }
    }

    // Complete AUTHZ-1 batch preflight before candidate construction or provider creation.
    $authorization = RunnerAuthorization::load($dataset_dir);
    $queries = $authorization->queries();
    $corpus = $authorization->corpus();
    if ($mode !== 'LEXICAL') {
        if ($model_id !== 'intfloat/multilingual-e5-small') throw new RuntimeException('Uncertified embedding model.');
        $client ??= new CertifiedEmbeddingClient();
    }
    if (!in_array($mode, ['LEXICAL', 'SEMANTIC_REAL', 'HYBRID'], true)) throw new RuntimeException('Unknown retrieval mode.');

    $qrels = [];
    if (($handle = fopen($dataset_dir . '/qrels.csv', 'r')) !== false) {
        $header = fgetcsv($handle);
        while (($data = fgetcsv($handle)) !== false) {
            list($qid, $did, $ann, $rel) = $data;
            if (!isset($queries[$qid])) throw new RuntimeException("Qrels reference invalid query: " . $qid);
            if (!isset($corpus[$did])) throw new RuntimeException("Qrels reference invalid doc: " . $did);
            $qrels[$qid][$did] = (int)$rel;
        }
        fclose($handle);
    }
    if (empty($qrels)) throw new RuntimeException("Missing qrels data.");

    $metrics = [
        'ndcg@10' => [], 'mrr' => [], 'p@5' => [], 'p@10' => [], 'recall@10' => []
    ];
    $unauthorized_leakage = 0;
    $total_latency = 0;
    $rankings = [];

    foreach ($queries as $qid => $q) {
        $start = microtime(true);

        // PHASE B - AUTHORIZED CANDIDATE CONSTRUCTION
        $authorizedCorpus = authorized_runner_corpus($q, $corpus, $authorization);

        // PHASE C - RETRIEVAL (NO QRELS PASSED)
        $ranked = rank_candidates($q, $authorizedCorpus, $mode, $embedding_provenance, $model_id, $hybrid_alpha, $client, $authorization);

        $rankings[$qid] = $ranked;

        // Security check - just to ensure unauthorized didn't slip through
        foreach ($ranked as $did) {
            if (!isset($authorizedCorpus[$did])) {
                $unauthorized_leakage++;
            }
        }

        $total_latency += microtime(true) - $start;

        // PHASE D - EVALUATION
        $metrics['ndcg@10'][] = compute_ndcg($ranked, $qrels[$qid] ?? [], 10);
        $metrics['mrr'][] = compute_mrr($ranked, $qrels[$qid] ?? []);
        $metrics['p@5'][] = compute_precision_at_k($ranked, $qrels[$qid] ?? [], 5);
        $metrics['p@10'][] = compute_precision_at_k($ranked, $qrels[$qid] ?? [], 10);
        $metrics['recall@10'][] = compute_recall_at_k($ranked, $qrels[$qid] ?? [], 10);
    }

    $avg_metrics = [];
    foreach ($metrics as $k => $arr) {
        $avg_metrics[$k] = count($arr) > 0 ? array_sum($arr) / count($arr) : 0.0;
    }

    $output = [
        'authorization_snapshot' => $authorization->provenance(),
        'dataset_version' => $manifest['dataset_version'],
        'dataset_hashes' => $manifest['hashes'],
        'runner_version' => '2.0-certified-e5-binding',
        'git_sha' => trim(shell_exec('git rev-parse HEAD 2>/dev/null') ?? 'unknown'),
        'retrieval_mode' => $mode,
        'embedding_provenance' => $mode === 'LEXICAL' ? 'REAL_LEXICAL' : ($client->metadata()['evidence_class'] ?? 'UNAVAILABLE'),
        'provider_metadata' => $mode === 'LEXICAL' ? null : $client->metadata(),
        'model_id' => $mode === 'LEXICAL' ? 'bm25-k1.2-b0.75' : ($client->metadata()['model_id'] ?? null),
        'query_count' => count($queries),
        'rankings' => $rankings,
        'metrics' => $avg_metrics,
        'latency_total_s' => $total_latency,
        'latency_per_query_ms' => ($total_latency / count($queries)) * 1000,
        'unauthorized_leakage_count' => $unauthorized_leakage,
        'timestamp' => date('c'),
        'evidence_class' => 'SYNTHETIC',
        'retrieval_parameters' => [
            'LEXICAL' => ['algorithm' => 'BM25', 'k1' => 1.2, 'b' => 0.75, 'tokenization' => 'SIMPLE_BASELINE'],
            'SEMANTIC' => ['model_id' => 'intfloat/multilingual-e5-small', 'revision' => 'fd1525a9fd15316a2d503bf26ab031a61d056e98', 'dimension' => 384, 'pooling' => 'mean_attention_mask', 'normalization' => 'L2', 'query_prefix' => 'query: ', 'passage_prefix' => 'passage: ', 'similarity' => 'cosine'],
            'HYBRID' => ['alpha' => $hybrid_alpha, 'weight_classification' => 'DESIGN_HEURISTIC', 'normalization' => 'min_max']
        ]
    ];

    return $output;
}

if (php_sapi_name() === 'cli' && basename(__FILE__) === basename($_SERVER['PHP_SELF'])) {
    $options = getopt('', ['dataset:', 'mode:', 'provenance:', 'model:', 'hybrid_alpha:']);

    if (!isset($options['dataset']) || !isset($options['mode']) || !isset($options['provenance'])) {
        echo "Usage: php retrieval_runner.php --dataset=<path> --mode=<LEXICAL|SEMANTIC_REAL|HYBRID> --provenance=<REAL_LOCAL_MODEL (provider validation required)> [--model=<model_id>] [--hybrid_alpha=<float>]\n";
        exit(1);
    }

    try {
        $result = run_experiment(
            $options['dataset'],
            $options['mode'],
            $options['provenance'],
            $options['model'] ?? 'intfloat/multilingual-e5-small',
            isset($options['hybrid_alpha']) ? (float)$options['hybrid_alpha'] : 0.5
        );
        echo json_encode($result, JSON_PRETTY_PRINT) . "\n";
    } catch (Throwable $e) {
        echo "FAIL: " . $e->getMessage() . "\n";
        exit(1);
    }
}
